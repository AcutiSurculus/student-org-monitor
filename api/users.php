<?php
/*
 * REST resource: /api/users.php   (accounts)  - full CRUD
 *   POST             -> Create: register a new account (starts Pending)      [public]
 *   GET              -> Read:   pending accounts (default) or ?scope=all     [Admin]
 *   PUT    ?id=N     -> Update: {full_name?, role?, org_id?, status?}       [Admin]
 *                       (approving an account = PUT {status: "Active"})
 *   DELETE ?id=N     -> Delete: LOGICAL delete (hidden, kept in database)    [Admin]
 */
require __DIR__ . '/bootstrap.php';
$pdo = db();

function active_org_exists(PDO $pdo, int $orgId): bool {
    $st = $pdo->prepare("SELECT 1 FROM organizations WHERE org_id = ? AND status = 'Active' AND deleted_at IS NULL");
    $st->execute([$orgId]);
    return (bool) $st->fetch();
}

switch (method()) {
    case 'POST':
        $in = input();
        $name = trim((string) ($in['full_name'] ?? ''));
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        $password = (string) ($in['password'] ?? '');
        $role = (string) ($in['role'] ?? '');
        $orgId = (int) ($in['org_id'] ?? 0);

        if ($name === '' || mb_strlen($name) > 100) fail('Please enter your full name.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) fail('Please enter a valid email address.');
        if (strlen($password) < 8) fail('Password must be at least 8 characters.');
        if (!in_array($role, ['Student', 'Officer'], true)) fail('Invalid role.');
        if (!active_org_exists($pdo, $orgId)) fail('Please choose an active organization.');

        $st = $pdo->prepare('SELECT deleted_at FROM users WHERE email = ?');
        $st->execute([$email]);
        $existing = $st->fetch();
        if ($existing) {
            fail($existing['deleted_at'] !== null
                ? 'That email belongs to a removed account. Ask the administrator to restore it.'
                : 'That email is already registered.', 409);
        }

        $pdo->prepare("INSERT INTO users (org_id, full_name, email, password, role, status) VALUES (?, ?, ?, ?, ?, 'Pending')")
            ->execute([$orgId, $name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);

        foreach ($pdo->query("SELECT user_id FROM users WHERE role = 'Admin' AND status = 'Active' AND deleted_at IS NULL")->fetchAll() as $a) {
            notify($pdo, (int) $a['user_id'], "New $role registration pending approval: $name");
        }
        respond(['ok' => true, 'message' => 'Registration submitted. Wait for administrator approval.'], 201);

    case 'GET':
        require_user(['Admin']);
        $where = ($_GET['scope'] ?? 'pending') === 'all'
            ? 'u.deleted_at IS NULL'
            : "u.deleted_at IS NULL AND u.status = 'Pending'";
        $rows = $pdo->query(
            "SELECT u.user_id, u.full_name, u.email, u.role, u.status, u.org_id, o.org_name
             FROM users u LEFT JOIN organizations o ON o.org_id = u.org_id
             WHERE $where ORDER BY u.role, u.full_name"
        )->fetchAll();
        respond(['pending' => $rows, 'users' => $rows]);

    case 'PUT':
        $admin = require_user(['Admin']);
        $id = int_param('id');
        $st = $pdo->prepare('SELECT user_id, role FROM users WHERE user_id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) fail('Account not found.', 404);

        $in = input();
        $sets = [];
        $vals = [];
        if (array_key_exists('full_name', $in)) {
            $name = trim((string) $in['full_name']);
            if ($name === '' || mb_strlen($name) > 100) fail('Please enter a valid name.');
            $sets[] = 'full_name = ?'; $vals[] = $name;
        }
        if (array_key_exists('role', $in)) {
            if ($id === $admin['user_id'] || $target['role'] === 'Admin') fail('Administrator roles cannot be changed here.', 403);
            if (!in_array($in['role'], ['Student', 'Officer'], true)) fail('Invalid role.');
            $sets[] = 'role = ?'; $vals[] = $in['role'];
        }
        if (array_key_exists('org_id', $in)) {
            if (!active_org_exists($pdo, (int) $in['org_id'])) fail('Please choose an active organization.');
            $sets[] = 'org_id = ?'; $vals[] = (int) $in['org_id'];
        }
        if (array_key_exists('status', $in)) {
            if ($id === $admin['user_id']) fail('You cannot change your own status.', 403);
            if (!in_array($in['status'], ['Pending', 'Active'], true)) fail('Invalid status.');
            $sets[] = 'status = ?'; $vals[] = $in['status'];
        }
        if (!$sets) fail('Nothing to update.');
        $vals[] = $id;
        $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE user_id = ?')->execute($vals);
        audit($pdo, $admin['user_id'], 'UPDATE_USER', "user_id=$id fields=" . implode(',', array_keys($in)));
        respond(['ok' => true]);

    case 'DELETE':
        $admin = require_user(['Admin']);
        $id = int_param('id');
        if ($id === $admin['user_id']) fail('You cannot delete your own account.', 403);
        if (soft_delete($pdo, 'users', 'user_id', $id) === 0) fail('Account not found.', 404);
        audit($pdo, $admin['user_id'], 'DELETE_USER', "user_id=$id (logical)");
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
