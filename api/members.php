<?php
/*
 * REST resource: /api/members.php
 *   GET -> members of the logged-in user's OWN organization, with their points.
 * Privacy: individual scores are only visible inside the member's own organization.
 */
require __DIR__ . '/bootstrap.php';
$user = require_user(['Student', 'Officer']);
if (method() !== 'GET') fail('Method not allowed', 405);

$st = db()->prepare(
    "SELECT u.user_id, u.full_name, u.role,
            COALESCE(SUM(CASE WHEN s.submission_status = 'Approved' THEN s.points_awarded END), 0) AS points
     FROM users u LEFT JOIN submissions s ON s.user_id = u.user_id AND s.deleted_at IS NULL
     WHERE u.org_id = ? AND u.status = 'Active' AND u.deleted_at IS NULL
     GROUP BY u.user_id, u.full_name, u.role
     ORDER BY points DESC, u.full_name ASC"
);
$st->execute([$user['org_id']]);
$rows = $st->fetchAll();
foreach ($rows as &$r) {
    $r['user_id'] = (int) $r['user_id'];
    $r['points'] = (int) $r['points'];
}
respond(['members' => $rows]);
