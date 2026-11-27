<?php
/*
 * REST resource: /api/recycle.php   (Admin only) - the "recycle bin" for logical deletion
 *   GET                       -> everything that was deleted (still stored in the database)
 *   PUT ?type=users&id=N      -> restore it (sets deleted_at back to NULL)
 * type = users | organizations | tasks | announcements | awards | submissions
 * Nothing is ever permanently erased through the system: deleted rows stay as a backup.
 */
require __DIR__ . '/bootstrap.php';
$admin = require_user(['Admin']);
$pdo = db();

// Fixed list of tables: [table, id column, label SQL]. Only these names are ever put into SQL.
const BIN = [
    'users'         => ['users', 'user_id', 'full_name'],
    'organizations' => ['organizations', 'org_id', 'org_name'],
    'tasks'         => ['tasks', 'task_id', 'title'],
    'announcements' => ['announcements', 'announcement_id', 'title'],
    'awards'        => ['awards', 'award_id', 'award_name'],
    'submissions'   => ['submissions', 'submission_id', "CONCAT('Submission #', submission_id)"],
];

switch (method()) {
    case 'GET':
        $out = [];
        foreach (BIN as $type => [$table, $idCol, $label]) {
            $out[$type] = $pdo->query("SELECT `$idCol` AS id, $label AS label, deleted_at FROM `$table` WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC LIMIT 100")->fetchAll();
        }
        respond(['deleted' => $out]);

    case 'PUT':
        $type = (string) ($_GET['type'] ?? '');
        $id = int_param('id');
        if (!isset(BIN[$type])) fail('Unknown type.');
        [$table, $idCol] = BIN[$type];

        $st = $pdo->prepare("SELECT * FROM `$table` WHERE `$idCol` = ? AND deleted_at IS NOT NULL");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) fail('Nothing to restore.', 404);

        // A child can only come back if its parent is visible.
        $parentDeleted = function (string $pTable, string $pCol, $pId) use ($pdo): bool {
            if ($pId === null) return false;
            $q = $pdo->prepare("SELECT deleted_at FROM `$pTable` WHERE `$pCol` = ?");
            $q->execute([$pId]);
            $r = $q->fetch();
            return $r && $r['deleted_at'] !== null;
        };
        if (in_array($type, ['users', 'tasks', 'announcements'], true) && $parentDeleted('organizations', 'org_id', $row['org_id'])) {
            fail('Restore the organization first.', 409);
        }
        if ($type === 'submissions' && ($parentDeleted('tasks', 'task_id', $row['task_id']) || $parentDeleted('users', 'user_id', $row['user_id']))) {
            fail('Restore the task and the student first.', 409);
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE `$table` SET deleted_at = NULL WHERE `$idCol` = ?")->execute([$id]);
        if ($type === 'organizations') {
            // Bring back the members, tasks and announcements that were hidden together with it (same timestamp).
            $stamp = $row['deleted_at'];
            foreach (['users', 'tasks', 'announcements'] as $child) {
                $pdo->prepare("UPDATE `$child` SET deleted_at = NULL WHERE org_id = ? AND deleted_at = ?")->execute([$id, $stamp]);
            }
            recompute_ranks($pdo);
        }
        audit($pdo, $admin['user_id'], 'RESTORE', "$type id=$id");
        $pdo->commit();
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
