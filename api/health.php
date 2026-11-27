<?php
/*
 * REST resource: /api/health.php   (localhost only)
 *   GET -> proves the backend is connected to MySQL and the soft-delete columns exist.
 */
require __DIR__ . '/bootstrap.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) fail('Local use only.', 403);

$pdo = db();
$tables = $pdo->query('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() ORDER BY table_name')->fetchAll(PDO::FETCH_COLUMN);
$soft = $pdo->query("SELECT table_name AS t FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = 'deleted_at' ORDER BY table_name")->fetchAll(PDO::FETCH_COLUMN);
$need = ['announcements', 'awards', 'notifications', 'organizations', 'submissions', 'tasks', 'users'];
respond([
    'database' => 'connected',
    'name' => DB_NAME,
    'table_count' => count($tables),
    'tables' => $tables,
    'soft_delete_tables' => $soft,
    'soft_delete_ready' => count(array_diff($need, $soft)) === 0,
]);
