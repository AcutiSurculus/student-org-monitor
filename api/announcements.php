<?php
/*
 * REST resource: /api/announcements.php  - full CRUD (organization announcements)
 *   GET            -> Read:   my organization's announcements, newest first   [Student, Officer]
 *   POST           -> Create: {title, content}                                [Officer]
 *   PUT    ?id=N   -> Update: {title?, content?}                              [Officer]
 *   DELETE ?id=N   -> Delete: LOGICAL delete (hidden, kept in database)       [Officer]
 */
require __DIR__ . '/bootstrap.php';
$pdo = db();

function clean_announcement(array $in, array $base): array {
    $f = $base;
    if (array_key_exists('title', $in)) $f['title'] = trim((string) $in['title']);
    if (array_key_exists('content', $in)) $f['content'] = trim((string) $in['content']);
    if ($f['title'] === '' || mb_strlen($f['title']) > 150) fail('Please enter a title (max 150 characters).');
    if ($f['content'] === '' || mb_strlen($f['content']) > 5000) fail('Please enter the announcement text (max 5000 characters).');
    return $f;
}

function own_announcement(PDO $pdo, int $id, array $user): array {
    $st = $pdo->prepare('SELECT title, content FROM announcements WHERE announcement_id = ? AND org_id = ? AND deleted_at IS NULL');
    $st->execute([$id, $user['org_id']]);
    $a = $st->fetch();
    if (!$a) fail('Announcement not found.', 404);
    return $a;
}

switch (method()) {
    case 'GET':
        $user = require_user(['Student', 'Officer']);
        $st = $pdo->prepare(
            'SELECT a.announcement_id, a.title, a.content, a.date_posted, u.full_name AS posted_by
             FROM announcements a JOIN users u ON u.user_id = a.posted_by
             WHERE a.org_id = ? AND a.deleted_at IS NULL ORDER BY a.date_posted DESC, a.announcement_id DESC LIMIT 50'
        );
        $st->execute([$user['org_id']]);
        respond(['announcements' => $st->fetchAll()]);

    case 'POST':
        $user = require_user(['Officer']);
        $f = clean_announcement(input(), ['title' => '', 'content' => '']);
        $pdo->prepare('INSERT INTO announcements (org_id, posted_by, title, content) VALUES (?, ?, ?, ?)')
            ->execute([$user['org_id'], $user['user_id'], $f['title'], $f['content']]);
        audit($pdo, $user['user_id'], 'CREATE_ANNOUNCEMENT', $f['title']);
        respond(['ok' => true], 201);

    case 'PUT':
        $user = require_user(['Officer']);
        $id = int_param('id');
        $f = clean_announcement(input(), own_announcement($pdo, $id, $user));
        $pdo->prepare('UPDATE announcements SET title = ?, content = ? WHERE announcement_id = ?')->execute([$f['title'], $f['content'], $id]);
        audit($pdo, $user['user_id'], 'UPDATE_ANNOUNCEMENT', "announcement_id=$id");
        respond(['ok' => true]);

    case 'DELETE':
        $user = require_user(['Officer']);
        $id = int_param('id');
        own_announcement($pdo, $id, $user);
        soft_delete($pdo, 'announcements', 'announcement_id', $id);
        audit($pdo, $user['user_id'], 'DELETE_ANNOUNCEMENT', "announcement_id=$id (logical)");
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
