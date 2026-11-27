<?php
/*
 * REST resource: /api/tasks.php  - full CRUD
 *   GET            -> Read:   Student: tasks assigned to me (with my submission status)
 *                             Officer: all tasks of my organization
 *   POST           -> Create: {title, description, due_date, estimated_hours,
 *                     skill_multiplier, impact_multiplier}                [Officer]
 *                     assigned to every active student of the officer's organization
 *   PUT    ?id=N   -> Update: any of the same fields                      [Officer]
 *                     hours / multipliers are locked once a submission was approved,
 *                     because points were already awarded from them.
 *   DELETE ?id=N   -> Delete: LOGICAL delete (hidden, kept in database)    [Officer]
 *                     Points already earned stay with the students.
 */
require __DIR__ . '/bootstrap.php';
$pdo = db();

function format_task(array $t): array {
    $t['task_id'] = (int) $t['task_id'];
    $t['estimated_hours'] = (float) $t['estimated_hours'];
    $t['skill_multiplier'] = (float) $t['skill_multiplier'];
    $t['impact_multiplier'] = (float) $t['impact_multiplier'];
    $t['points'] = task_points($t['estimated_hours'], $t['skill_multiplier'], $t['impact_multiplier']);
    return $t;
}

/** Validates task fields (merging over $base for updates). Stops with a 400 on bad input. */
function clean_task(array $in, array $base): array {
    $f = $base;
    if (array_key_exists('title', $in)) $f['title'] = trim((string) $in['title']);
    if (array_key_exists('description', $in)) $f['description'] = trim((string) $in['description']);
    if (array_key_exists('due_date', $in)) $f['due_date'] = (string) $in['due_date'];
    if (array_key_exists('estimated_hours', $in)) $f['estimated_hours'] = (float) $in['estimated_hours'];
    if (array_key_exists('skill_multiplier', $in)) $f['skill_multiplier'] = (float) $in['skill_multiplier'];
    if (array_key_exists('impact_multiplier', $in)) $f['impact_multiplier'] = (float) $in['impact_multiplier'];

    if ($f['title'] === '' || mb_strlen($f['title']) > 150) fail('Please enter a task title (max 150 characters).');
    $d = DateTime::createFromFormat('Y-m-d', (string) $f['due_date']);
    if (!$d || $d->format('Y-m-d') !== (string) $f['due_date']) fail('Please choose a valid due date.');
    if ($f['estimated_hours'] <= 0 || $f['estimated_hours'] > 100) fail('Estimated hours must be between 0 and 100.');
    $allowed = [1.0, 1.25, 1.5];
    if (!in_array((float) $f['skill_multiplier'], $allowed, true)) fail('Skill multiplier must be 1.0, 1.25, or 1.5.');
    if (!in_array((float) $f['impact_multiplier'], $allowed, true)) fail('Impact multiplier must be 1.0, 1.25, or 1.5.');
    return $f;
}

/** Loads an undeleted task that belongs to the officer's organization, or stops with 404. */
function own_task(PDO $pdo, int $id, array $user): array {
    $st = $pdo->prepare('SELECT * FROM tasks WHERE task_id = ? AND org_id = ? AND deleted_at IS NULL');
    $st->execute([$id, $user['org_id']]);
    $t = $st->fetch();
    if (!$t) fail('Task not found.', 404);
    return $t;
}

switch (method()) {
    case 'GET':
        $user = require_user(['Student', 'Officer']);
        if ($user['role'] === 'Student') {
            $st = $pdo->prepare(
                'SELECT t.task_id, t.title, t.description, t.due_date, t.estimated_hours,
                        t.skill_multiplier, t.impact_multiplier,
                        s.submission_id, s.submission_status, s.points_awarded
                 FROM task_assignments a
                 JOIN tasks t ON t.task_id = a.task_id AND t.deleted_at IS NULL
                 LEFT JOIN submissions s ON s.task_id = t.task_id AND s.user_id = a.user_id AND s.deleted_at IS NULL
                 WHERE a.user_id = ?
                 ORDER BY t.due_date ASC'
            );
            $st->execute([$user['user_id']]);
        } else {
            $st = $pdo->prepare(
                "SELECT t.task_id, t.title, t.description, t.due_date, t.estimated_hours,
                        t.skill_multiplier, t.impact_multiplier,
                        (SELECT COUNT(*) FROM task_assignments a WHERE a.task_id = t.task_id) AS assigned,
                        (SELECT COUNT(*) FROM submissions s WHERE s.task_id = t.task_id AND s.submission_status = 'Approved' AND s.deleted_at IS NULL) AS approved
                 FROM tasks t WHERE t.org_id = ? AND t.deleted_at IS NULL ORDER BY t.due_date DESC"
            );
            $st->execute([$user['org_id']]);
        }
        respond(['tasks' => array_map('format_task', $st->fetchAll())]);

    case 'POST':
        $user = require_user(['Officer']);
        $f = clean_task(input(), ['title' => '', 'description' => '', 'due_date' => '', 'estimated_hours' => 0, 'skill_multiplier' => 0, 'impact_multiplier' => 0]);

        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO tasks (org_id, title, description, due_date, estimated_hours, skill_multiplier, impact_multiplier)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$user['org_id'], $f['title'], $f['description'], $f['due_date'], $f['estimated_hours'], $f['skill_multiplier'], $f['impact_multiplier']]);
        $taskId = (int) $pdo->lastInsertId();

        $students = $pdo->prepare("SELECT user_id FROM users WHERE org_id = ? AND role = 'Student' AND status = 'Active' AND deleted_at IS NULL");
        $students->execute([$user['org_id']]);
        $assign = $pdo->prepare('INSERT INTO task_assignments (task_id, user_id, assigned_by) VALUES (?, ?, ?)');
        $points = task_points($f['estimated_hours'], $f['skill_multiplier'], $f['impact_multiplier']);
        foreach ($students->fetchAll() as $s) {
            $assign->execute([$taskId, $s['user_id'], $user['user_id']]);
            notify($pdo, (int) $s['user_id'], 'New task assigned: ' . $f['title'] . " ($points pts), due " . $f['due_date']);
        }
        audit($pdo, $user['user_id'], 'CREATE_TASK', "task_id=$taskId");
        $pdo->commit();
        respond(['ok' => true, 'task_id' => $taskId, 'points' => $points], 201);

    case 'PUT':
        $user = require_user(['Officer']);
        $id = int_param('id');
        $task = own_task($pdo, $id, $user);
        $in = input();

        $pointFieldsChanged = array_intersect(['estimated_hours', 'skill_multiplier', 'impact_multiplier'], array_keys($in));
        if ($pointFieldsChanged) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE task_id = ? AND submission_status = 'Approved' AND deleted_at IS NULL");
            $st->execute([$id]);
            if ((int) $st->fetchColumn() > 0) {
                fail('Hours and multipliers are locked because points were already awarded for this task.', 409);
            }
        }
        $f = clean_task($in, $task);
        $pdo->prepare(
            'UPDATE tasks SET title = ?, description = ?, due_date = ?, estimated_hours = ?, skill_multiplier = ?, impact_multiplier = ? WHERE task_id = ?'
        )->execute([$f['title'], $f['description'], $f['due_date'], $f['estimated_hours'], $f['skill_multiplier'], $f['impact_multiplier'], $id]);
        audit($pdo, $user['user_id'], 'UPDATE_TASK', "task_id=$id");
        respond(['ok' => true, 'points' => task_points((float) $f['estimated_hours'], (float) $f['skill_multiplier'], (float) $f['impact_multiplier'])]);

    case 'DELETE':
        $user = require_user(['Officer']);
        $id = int_param('id');
        own_task($pdo, $id, $user);
        soft_delete($pdo, 'tasks', 'task_id', $id);
        audit($pdo, $user['user_id'], 'DELETE_TASK', "task_id=$id (logical)");
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
