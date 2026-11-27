<?php
/*
 * REST resource: /api/awards.php  - full CRUD for award types, plus student progress
 *   GET            -> Student: my award progress (Leadership / Service) + skills breakdown
 *                     Admin:   list of award types
 *   POST           -> Create an award type {award_name, description, required_points}  [Admin]
 *   PUT    ?id=N   -> Update an award type                                               [Admin]
 *   DELETE ?id=N   -> LOGICAL delete of an award type                                    [Admin]
 *
 * predict_award() is the single "seam" where the Python machine learning
 * service will plug in later (REST call). Until then a simple rule-based
 * estimate is used and saved to the award_predictions table.
 */
require __DIR__ . '/bootstrap.php';
$pdo = db();

function predict_award(int $totalPoints, int $requiredPoints): array {
    $progress = $requiredPoints > 0 ? min(100.0, round($totalPoints / $requiredPoints * 100, 1)) : 0.0;
    $status = $progress >= 100 ? 'Qualified' : ($progress >= 75 ? 'On Track' : 'In Progress');
    $reason = "Rule-based estimate: $totalPoints of $requiredPoints required points earned.";
    return [$progress, $status, $reason];
}

function clean_award(array $in, array $base): array {
    $f = $base;
    if (array_key_exists('award_name', $in)) $f['award_name'] = trim((string) $in['award_name']);
    if (array_key_exists('description', $in)) $f['description'] = trim((string) $in['description']);
    if (array_key_exists('required_points', $in)) $f['required_points'] = (int) $in['required_points'];
    if ($f['award_name'] === '' || mb_strlen($f['award_name']) > 100) fail('Please enter an award name.');
    if ($f['required_points'] < 1 || $f['required_points'] > 100000) fail('Required points must be between 1 and 100000.');
    return $f;
}

switch (method()) {
    case 'GET':
        $user = require_user(['Student', 'Admin']);
        if ($user['role'] === 'Admin') {
            $rows = $pdo->query('SELECT award_id, award_name, description, required_points FROM awards WHERE deleted_at IS NULL ORDER BY required_points DESC')->fetchAll();
            respond(['awards' => $rows]);
        }

        $st = $pdo->prepare("SELECT COALESCE(SUM(points_awarded), 0) FROM submissions WHERE user_id = ? AND submission_status = 'Approved' AND deleted_at IS NULL");
        $st->execute([$user['user_id']]);
        $total = (int) $st->fetchColumn();

        $save = $pdo->prepare(
            'INSERT INTO award_predictions (user_id, award_id, progress_percentage, status, ai_reasoning)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE progress_percentage = VALUES(progress_percentage), status = VALUES(status), ai_reasoning = VALUES(ai_reasoning)'
        );
        $predictions = [];
        foreach ($pdo->query('SELECT award_id, award_name, description, required_points FROM awards WHERE deleted_at IS NULL ORDER BY required_points DESC')->fetchAll() as $a) {
            [$progress, $status, $reason] = predict_award($total, (int) $a['required_points']);
            $save->execute([$user['user_id'], $a['award_id'], $progress, $status, $reason]);
            $predictions[] = [
                'award_name' => $a['award_name'],
                'description' => $a['description'],
                'required_points' => (int) $a['required_points'],
                'progress' => $progress,
                'status' => $status,
                'reasoning' => $reason,
            ];
        }

        // Skills breakdown: share of my approved tasks by multiplier.
        $st = $pdo->prepare(
            "SELECT COUNT(*) AS n,
                    SUM(t.skill_multiplier >= 1.25) AS technical,
                    SUM(t.skill_multiplier >= 1.5)  AS leadership,
                    SUM(t.impact_multiplier >= 1.5) AS campus
             FROM submissions s JOIN tasks t ON t.task_id = s.task_id
             WHERE s.user_id = ? AND s.submission_status = 'Approved' AND s.deleted_at IS NULL"
        );
        $st->execute([$user['user_id']]);
        $m = $st->fetch();
        $n = (int) $m['n'];
        $pct = fn($v) => $n > 0 ? (int) round(((int) $v) / $n * 100) : 0;

        respond([
            'total_points' => $total,
            'predictions' => $predictions,
            'metrics' => [
                'approved_tasks' => $n,
                'technical' => $pct($m['technical']),
                'leadership' => $pct($m['leadership']),
                'campus' => $pct($m['campus']),
            ],
        ]);

    case 'POST':
        $admin = require_user(['Admin']);
        $f = clean_award(input(), ['award_name' => '', 'description' => '', 'required_points' => 0]);
        $st = $pdo->prepare('SELECT deleted_at FROM awards WHERE award_name = ?');
        $st->execute([$f['award_name']]);
        $existing = $st->fetch();
        if ($existing) fail($existing['deleted_at'] !== null ? 'That award is in the recycle bin. Restore it instead.' : 'That award already exists.', 409);
        $pdo->prepare('INSERT INTO awards (award_name, description, required_points) VALUES (?, ?, ?)')
            ->execute([$f['award_name'], $f['description'], $f['required_points']]);
        audit($pdo, $admin['user_id'], 'CREATE_AWARD', $f['award_name']);
        respond(['ok' => true], 201);

    case 'PUT':
        $admin = require_user(['Admin']);
        $id = int_param('id');
        $st = $pdo->prepare('SELECT award_name, description, required_points FROM awards WHERE award_id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        $base = $st->fetch();
        if (!$base) fail('Award not found.', 404);
        $f = clean_award(input(), $base);
        $dup = $pdo->prepare('SELECT 1 FROM awards WHERE award_name = ? AND award_id <> ?');
        $dup->execute([$f['award_name'], $id]);
        if ($dup->fetch()) fail('Another award already uses that name.', 409);
        $pdo->prepare('UPDATE awards SET award_name = ?, description = ?, required_points = ? WHERE award_id = ?')
            ->execute([$f['award_name'], $f['description'], $f['required_points'], $id]);
        audit($pdo, $admin['user_id'], 'UPDATE_AWARD', "award_id=$id");
        respond(['ok' => true]);

    case 'DELETE':
        $admin = require_user(['Admin']);
        $id = int_param('id');
        if (soft_delete($pdo, 'awards', 'award_id', $id) === 0) fail('Award not found.', 404);
        audit($pdo, $admin['user_id'], 'DELETE_AWARD', "award_id=$id (logical)");
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
