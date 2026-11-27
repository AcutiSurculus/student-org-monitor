<?php
/*
 * REST resource: /api/organizations.php  - full CRUD
 *   GET            -> Read:   public leaderboard / list (deleted ones are hidden)  [public]
 *   POST           -> Create: {org_name}                                           [Admin]
 *   PUT    ?id=N   -> Update: {org_name?, status?}  status: Active | Suspended      [Admin]
 *   DELETE ?id=N   -> Delete: LOGICAL delete. The organization AND its members,
 *                     tasks and announcements are hidden together (restorable).    [Admin]
 */
require __DIR__ . '/bootstrap.php';
$pdo = db();

switch (method()) {
    case 'GET':
        $rows = $pdo->query(
            "SELECT o.org_id, o.org_name, o.campus_rank, o.total_points, o.status,
                    (SELECT COUNT(*) FROM users u WHERE u.org_id = o.org_id AND u.status = 'Active' AND u.deleted_at IS NULL) AS members
             FROM organizations o WHERE o.deleted_at IS NULL
             ORDER BY o.total_points DESC, o.org_name ASC"
        )->fetchAll();
        foreach ($rows as &$r) {
            $r['org_id'] = (int) $r['org_id'];
            $r['campus_rank'] = (int) $r['campus_rank'];
            $r['total_points'] = (int) $r['total_points'];
            $r['members'] = (int) $r['members'];
        }
        respond(['organizations' => $rows]);

    case 'POST':
        $admin = require_user(['Admin']);
        $name = trim((string) (input()['org_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) fail('Please enter an organization name.');
        $st = $pdo->prepare('SELECT deleted_at FROM organizations WHERE org_name = ?');
        $st->execute([$name]);
        $existing = $st->fetch();
        if ($existing) {
            fail($existing['deleted_at'] !== null
                ? 'That organization is in the recycle bin. Restore it instead.'
                : 'That organization already exists.', 409);
        }
        $pdo->prepare('INSERT INTO organizations (org_name) VALUES (?)')->execute([$name]);
        recompute_ranks($pdo);
        audit($pdo, $admin['user_id'], 'CREATE_ORG', $name);
        respond(['ok' => true], 201);

    case 'PUT':
        $admin = require_user(['Admin']);
        $id = int_param('id');
        $st = $pdo->prepare('SELECT org_id FROM organizations WHERE org_id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        if (!$st->fetch()) fail('Organization not found.', 404);

        $in = input();
        $sets = [];
        $vals = [];
        if (array_key_exists('org_name', $in)) {
            $name = trim((string) $in['org_name']);
            if ($name === '' || mb_strlen($name) > 100) fail('Please enter an organization name.');
            $dup = $pdo->prepare('SELECT 1 FROM organizations WHERE org_name = ? AND org_id <> ?');
            $dup->execute([$name, $id]);
            if ($dup->fetch()) fail('Another organization already uses that name.', 409);
            $sets[] = 'org_name = ?'; $vals[] = $name;
        }
        if (array_key_exists('status', $in)) {
            if (!in_array($in['status'], ['Active', 'Suspended'], true)) fail('Invalid status.');
            $sets[] = 'status = ?'; $vals[] = $in['status'];
        }
        if (!$sets) fail('Nothing to update.');
        $vals[] = $id;
        $pdo->prepare('UPDATE organizations SET ' . implode(', ', $sets) . ' WHERE org_id = ?')->execute($vals);
        audit($pdo, $admin['user_id'], 'UPDATE_ORG', "org_id=$id");
        respond(['ok' => true]);

    case 'DELETE':
        $admin = require_user(['Admin']);
        $id = int_param('id');
        $stamp = date('Y-m-d H:i:s');   // the same stamp on every hidden row lets "restore" bring back exactly this group
        $pdo->beginTransaction();
        if (soft_delete($pdo, 'organizations', 'org_id', $id, $stamp) === 0) {
            $pdo->rollBack();
            fail('Organization not found.', 404);
        }
        $pdo->prepare("UPDATE users SET deleted_at = ? WHERE org_id = ? AND role <> 'Admin' AND deleted_at IS NULL")->execute([$stamp, $id]);
        $pdo->prepare('UPDATE tasks SET deleted_at = ? WHERE org_id = ? AND deleted_at IS NULL')->execute([$stamp, $id]);
        $pdo->prepare('UPDATE announcements SET deleted_at = ? WHERE org_id = ? AND deleted_at IS NULL')->execute([$stamp, $id]);
        recompute_ranks($pdo);
        audit($pdo, $admin['user_id'], 'DELETE_ORG', "org_id=$id (logical, with members and tasks)");
        $pdo->commit();
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
