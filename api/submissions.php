<?php
/*
 * REST resource: /api/submissions.php  - full CRUD
 *   GET             -> Read:   Student: my submissions
 *                              Officer: my organization's submissions (?status=Pending default)
 *   POST            -> Create: submit work for a task {task_id, drive_link?, file?}   [Student]
 *                      (JSON or multipart/form-data with an optional .psd/.png file)
 *   PUT    ?id=N    -> Update: Officer {action: "approve" | "reject"}
 *                              Student {action: "edit", drive_link}  (only while Pending)
 *   DELETE ?id=N    -> Delete: LOGICAL delete. Student withdraws own Pending/Rejected
 *                      submission; Officer may remove Pending/Rejected ones of the org.
 *                      Approved submissions are permanent (points were awarded).
 */
require __DIR__ . '/bootstrap.php';
$pdo = db();

function valid_link(string $link): bool {
    return (bool) preg_match('#^https://#i', $link) && filter_var($link, FILTER_VALIDATE_URL) && strlen($link) <= 255;
}

switch (method()) {
    case 'GET':
        $user = require_user(['Student', 'Officer']);
        if ($user['role'] === 'Student') {
            $st = $pdo->prepare(
                'SELECT s.submission_id, s.task_id, t.title, s.file_url, s.submission_status, s.points_awarded, s.date_submitted
                 FROM submissions s JOIN tasks t ON t.task_id = s.task_id AND t.deleted_at IS NULL
                 WHERE s.user_id = ? AND s.deleted_at IS NULL ORDER BY s.date_submitted DESC'
            );
            $st->execute([$user['user_id']]);
        } else {
            $status = $_GET['status'] ?? 'Pending';
            if (!in_array($status, ['Pending', 'Approved', 'Rejected'], true)) fail('Invalid status filter.');
            $st = $pdo->prepare(
                'SELECT s.submission_id, s.task_id, t.title, t.estimated_hours, t.skill_multiplier, t.impact_multiplier,
                        u.full_name, s.file_url, s.submission_status, s.points_awarded, s.date_submitted
                 FROM submissions s
                 JOIN tasks t ON t.task_id = s.task_id AND t.deleted_at IS NULL
                 JOIN users u ON u.user_id = s.user_id AND u.deleted_at IS NULL
                 WHERE t.org_id = ? AND s.submission_status = ? AND s.deleted_at IS NULL
                 ORDER BY s.date_submitted ASC'
            );
            $st->execute([$user['org_id'], $status]);
        }
        $rows = $st->fetchAll();
        foreach ($rows as &$r) {
            if (isset($r['estimated_hours'])) {
                $r['points'] = task_points((float) $r['estimated_hours'], (float) $r['skill_multiplier'], (float) $r['impact_multiplier']);
            }
        }
        respond(['submissions' => $rows]);

    case 'POST':
        $user = require_user(['Student']);
        $in = input();
        $taskId = (int) ($in['task_id'] ?? 0);
        $link = trim((string) ($in['drive_link'] ?? ''));

        // The task must be assigned to this student and not deleted.
        $st = $pdo->prepare(
            'SELECT t.title FROM task_assignments a JOIN tasks t ON t.task_id = a.task_id AND t.deleted_at IS NULL
             WHERE a.task_id = ? AND a.user_id = ?'
        );
        $st->execute([$taskId, $user['user_id']]);
        $task = $st->fetch();
        if (!$task) fail('That task is not assigned to you.', 403);

        $fileUrl = null;
        if (!empty($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['file'];
            if ($f['error'] !== UPLOAD_ERR_OK) fail('The file upload failed.');
            if ($f['size'] > 10 * 1024 * 1024) fail('File is too large (max 10 MB).', 413);
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['psd', 'png'], true)) fail('Only .psd and .png files are allowed.', 415);
            $dir = __DIR__ . '/../uploads';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = bin2hex(random_bytes(12)) . '.' . $ext;   // random name, never the user's filename
            if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) fail('Could not save the file.', 500);
            $fileUrl = 'uploads/' . $name;
        }
        if ($fileUrl === null && $link !== '') {
            if (!valid_link($link)) fail('Please paste a valid https:// link.');
            $fileUrl = $link;
        }
        if ($fileUrl === null) fail('Attach a file or paste a link as proof of your work.');

        // A (task, student) pair is unique, so a withdrawn or rejected submission is revived instead of duplicated.
        $st = $pdo->prepare('SELECT submission_id, submission_status, deleted_at FROM submissions WHERE task_id = ? AND user_id = ?');
        $st->execute([$taskId, $user['user_id']]);
        $existing = $st->fetch();
        if ($existing && $existing['deleted_at'] === null && $existing['submission_status'] !== 'Rejected') {
            fail('You already submitted this task.', 409);
        }
        if ($existing) {
            $pdo->prepare("UPDATE submissions SET file_url = ?, submission_status = 'Pending', points_awarded = 0, date_submitted = NOW(), deleted_at = NULL WHERE submission_id = ?")
                ->execute([$fileUrl, $existing['submission_id']]);
        } else {
            $pdo->prepare('INSERT INTO submissions (task_id, user_id, file_url) VALUES (?, ?, ?)')
                ->execute([$taskId, $user['user_id'], $fileUrl]);
        }

        $officers = $pdo->prepare("SELECT user_id FROM users WHERE org_id = ? AND role = 'Officer' AND status = 'Active' AND deleted_at IS NULL");
        $officers->execute([$user['org_id']]);
        foreach ($officers->fetchAll() as $o) {
            notify($pdo, (int) $o['user_id'], $user['full_name'] . ' submitted "' . $task['title'] . '" for approval.');
        }
        respond(['ok' => true, 'message' => 'Submitted for adviser review.'], 201);

    case 'PUT':
        $user = require_user(['Student', 'Officer']);
        $id = int_param('id');
        $in = input();
        $action = (string) ($in['action'] ?? '');

        // ---- Student edits the link of their own Pending submission ----
        if ($user['role'] === 'Student') {
            if ($action !== 'edit') fail('Action must be edit.');
            $link = trim((string) ($in['drive_link'] ?? ''));
            if (!valid_link($link)) fail('Please paste a valid https:// link.');
            $st = $pdo->prepare("UPDATE submissions SET file_url = ?, date_submitted = NOW() WHERE submission_id = ? AND user_id = ? AND submission_status = 'Pending' AND deleted_at IS NULL");
            $st->execute([$link, $id, $user['user_id']]);
            if ($st->rowCount() === 0) fail('Only your own pending submissions can be edited.', 404);
            respond(['ok' => true]);
        }

        // ---- Officer approves / rejects ----
        if (!in_array($action, ['approve', 'reject'], true)) fail('Action must be approve or reject.');
        $pdo->beginTransaction();
        $st = $pdo->prepare(
            'SELECT s.submission_id, s.user_id, s.submission_status, t.org_id, t.title,
                    t.estimated_hours, t.skill_multiplier, t.impact_multiplier
             FROM submissions s JOIN tasks t ON t.task_id = s.task_id AND t.deleted_at IS NULL
             WHERE s.submission_id = ? AND s.deleted_at IS NULL FOR UPDATE'
        );
        $st->execute([$id]);
        $s = $st->fetch();
        if (!$s || (int) $s['org_id'] !== $user['org_id']) {
            $pdo->rollBack();
            fail('Submission not found.', 404);
        }
        if ($s['submission_status'] !== 'Pending') {
            $pdo->rollBack();
            fail('This submission was already reviewed.', 409);
        }

        if ($action === 'approve') {
            $points = task_points((float) $s['estimated_hours'], (float) $s['skill_multiplier'], (float) $s['impact_multiplier']);
            $pdo->prepare("UPDATE submissions SET submission_status = 'Approved', points_awarded = ? WHERE submission_id = ?")
                ->execute([$points, $id]);
            $pdo->prepare('UPDATE organizations SET total_points = total_points + ? WHERE org_id = ?')
                ->execute([$points, $s['org_id']]);
            recompute_ranks($pdo);
            notify($pdo, (int) $s['user_id'], 'Approved: "' . $s['title'] . "\" (+$points points)");
            audit($pdo, $user['user_id'], 'APPROVE_SUBMISSION', "submission_id=$id points=$points");
            $pdo->commit();
            respond(['ok' => true, 'points_awarded' => $points]);
        }

        $pdo->prepare("UPDATE submissions SET submission_status = 'Rejected', points_awarded = 0 WHERE submission_id = ?")->execute([$id]);
        notify($pdo, (int) $s['user_id'], 'Rejected: "' . $s['title'] . '". You may resubmit.');
        audit($pdo, $user['user_id'], 'REJECT_SUBMISSION', "submission_id=$id");
        $pdo->commit();
        respond(['ok' => true]);

    case 'DELETE':
        $user = require_user(['Student', 'Officer']);
        $id = int_param('id');
        if ($user['role'] === 'Student') {
            $st = $pdo->prepare("SELECT submission_id FROM submissions WHERE submission_id = ? AND user_id = ? AND submission_status <> 'Approved' AND deleted_at IS NULL");
            $st->execute([$id, $user['user_id']]);
        } else {
            $st = $pdo->prepare(
                "SELECT s.submission_id FROM submissions s JOIN tasks t ON t.task_id = s.task_id
                 WHERE s.submission_id = ? AND t.org_id = ? AND s.submission_status <> 'Approved' AND s.deleted_at IS NULL"
            );
            $st->execute([$id, $user['org_id']]);
        }
        if (!$st->fetch()) fail('Submission not found, or it is already approved (approved submissions cannot be deleted).', 404);
        soft_delete($pdo, 'submissions', 'submission_id', $id);
        audit($pdo, $user['user_id'], 'DELETE_SUBMISSION', "submission_id=$id (logical)");
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
