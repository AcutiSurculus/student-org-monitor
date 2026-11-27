<?php
/*
 * REST resource: /api/stats.php
 *   GET -> numbers for the dashboards, depending on the logged-in role.
 */
require __DIR__ . '/bootstrap.php';
$user = require_user();
if (method() !== 'GET') fail('Method not allowed', 405);
$pdo = db();

function org_info(PDO $pdo, ?int $orgId): ?array {
    if (!$orgId) return null;
    $st = $pdo->prepare(
        "SELECT o.org_id, o.org_name, o.campus_rank, o.total_points,
                (SELECT COUNT(*) FROM users u WHERE u.org_id = o.org_id AND u.status = 'Active' AND u.deleted_at IS NULL) AS members
         FROM organizations o WHERE o.org_id = ? AND o.deleted_at IS NULL"
    );
    $st->execute([$orgId]);
    $o = $st->fetch();
    if (!$o) return null;
    foreach (['org_id', 'campus_rank', 'total_points', 'members'] as $k) $o[$k] = (int) $o[$k];
    return $o;
}

if ($user['role'] === 'Student') {
    $st = $pdo->prepare("SELECT COALESCE(SUM(points_awarded), 0) FROM submissions WHERE user_id = ? AND submission_status = 'Approved' AND deleted_at IS NULL");
    $st->execute([$user['user_id']]);
    $total = (int) $st->fetchColumn();

    // cumulative points per month
    $st = $pdo->prepare(
        "SELECT DATE_FORMAT(date_submitted, '%Y-%m') AS ym, SUM(points_awarded) AS pts
         FROM submissions WHERE user_id = ? AND submission_status = 'Approved' AND deleted_at IS NULL
         GROUP BY ym ORDER BY ym"
    );
    $st->execute([$user['user_id']]);
    $labels = [];
    $values = [];
    $run = 0;
    foreach ($st->fetchAll() as $r) {
        $run += (int) $r['pts'];
        $labels[] = date('M Y', strtotime($r['ym'] . '-01'));
        $values[] = $run;
    }
    respond([
        'role' => 'Student',
        'total_points' => $total,
        'history' => ['labels' => $labels, 'values' => $values],
        'org' => org_info($pdo, $user['org_id']),
    ]);
}

if ($user['role'] === 'Officer') {
    $st = $pdo->prepare(
        "SELECT s.submission_status AS status, COUNT(*) AS n
         FROM submissions s JOIN tasks t ON t.task_id = s.task_id AND t.deleted_at IS NULL
         WHERE t.org_id = ? AND s.deleted_at IS NULL GROUP BY s.submission_status"
    );
    $st->execute([$user['org_id']]);
    $counts = ['Approved' => 0, 'Pending' => 0, 'Rejected' => 0];
    foreach ($st->fetchAll() as $r) $counts[$r['status']] = (int) $r['n'];
    respond(['role' => 'Officer', 'org' => org_info($pdo, $user['org_id']), 'submission_counts' => $counts]);
}

// Admin
respond([
    'role' => 'Admin',
    'active_students' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Student' AND status = 'Active' AND deleted_at IS NULL")->fetchColumn(),
    'organizations' => (int) $pdo->query('SELECT COUNT(*) FROM organizations WHERE deleted_at IS NULL')->fetchColumn(),
    'tasks_done' => (int) $pdo->query("SELECT COUNT(*) FROM submissions WHERE submission_status = 'Approved' AND deleted_at IS NULL")->fetchColumn(),
    'pending_users' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'Pending' AND deleted_at IS NULL")->fetchColumn(),
]);
