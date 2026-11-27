<?php
/*
 * REST resource: /api/session.php   (authentication)
 *   GET    -> who is logged in?
 *   POST   -> log in   {email, password, role}
 *   DELETE -> log out
 */
require __DIR__ . '/bootstrap.php';

switch (method()) {
    case 'GET':
        $user = require_user();
        respond(['user' => $user]);

    case 'POST':
        $in = input();
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        $password = (string) ($in['password'] ?? '');
        $role = (string) ($in['role'] ?? '');
        if ($email === '' || $password === '') {
            fail('Email and password are required.');
        }
        $st = db()->prepare(
            'SELECT u.user_id, u.org_id, u.full_name, u.email, u.password, u.role, u.status, o.org_name
             FROM users u LEFT JOIN organizations o ON o.org_id = u.org_id AND o.deleted_at IS NULL
             WHERE u.email = ? AND u.deleted_at IS NULL'
        );
        $st->execute([$email]);
        $u = $st->fetch();
        // Same message for wrong email, wrong password, wrong role, or a deleted account.
        if (!$u || !password_verify($password, $u['password']) || ($role !== '' && strcasecmp($role, $u['role']) !== 0)) {
            fail('Invalid email, password, or login role.', 401);
        }
        if ($u['status'] !== 'Active') {
            fail('Your account is still pending approval from the System Administrator.', 403);
        }
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id'   => (int) $u['user_id'],
            'org_id'    => $u['org_id'] !== null ? (int) $u['org_id'] : null,
            'full_name' => $u['full_name'],
            'email'     => $u['email'],
            'role'      => $u['role'],
            'org_name'  => $u['org_name'],
        ];
        audit(db(), (int) $u['user_id'], 'LOGIN', null);
        respond(['user' => $_SESSION['user']]);

    case 'DELETE':
        $_SESSION = [];
        session_destroy();
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
