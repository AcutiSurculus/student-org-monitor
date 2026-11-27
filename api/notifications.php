<?php
/*
 * REST resource: /api/notifications.php  - your own notifications
 *   GET            -> Read:   latest notifications + unread count
 *   PUT            -> Update: mark all as read
 *   DELETE         -> Delete: LOGICAL delete of one (?id=N) or all of your notifications
 */
require __DIR__ . '/bootstrap.php';
$user = require_user();
$pdo = db();

switch (method()) {
    case 'GET':
        $st = $pdo->prepare('SELECT notification_id, message, is_read, created_at FROM notifications WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC, notification_id DESC LIMIT 20');
        $st->execute([$user['user_id']]);
        $items = $st->fetchAll();
        $unread = 0;
        foreach ($items as $i) if (!(int) $i['is_read']) $unread++;
        respond(['unread' => $unread, 'notifications' => $items]);

    case 'PUT':
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND deleted_at IS NULL')->execute([$user['user_id']]);
        respond(['ok' => true]);

    case 'DELETE':
        $id = int_param('id');
        if ($id > 0) {
            $st = $pdo->prepare('UPDATE notifications SET deleted_at = NOW() WHERE notification_id = ? AND user_id = ? AND deleted_at IS NULL');
            $st->execute([$id, $user['user_id']]);
            if ($st->rowCount() === 0) fail('Notification not found.', 404);
        } else {
            $pdo->prepare('UPDATE notifications SET deleted_at = NOW() WHERE user_id = ? AND deleted_at IS NULL')->execute([$user['user_id']]);
        }
        respond(['ok' => true]);

    default:
        fail('Method not allowed', 405);
}
