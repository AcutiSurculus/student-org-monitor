<?php
/*
 * BACKEND (BE) - shared helpers for every REST endpoint.
 * Connects to MySQL with PDO (point-to-point integration), starts the PHP
 * session, and provides small helper functions used by all endpoints.
 */
declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const DB_HOST = 'localhost';
const DB_NAME = 'mcc_org_monitor';
const DB_USER = 'root';   // default XAMPP user
const DB_PASS = '';       // default XAMPP password is empty

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function respond($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(string $message, int $code = 400): void {
    respond(['error' => $message], $code);
}

// Any uncaught error becomes a clean JSON 500 (details go to the PHP error log only).
set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    fail('Server error', 500);
});

/** Request body: JSON (application/json) or form fields (multipart / urlencoded). */
function input(): array {
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * LOGICAL DELETION helper. Never runs DELETE FROM: it only stamps deleted_at,
 * so the row stays in the database as a backup but disappears from the system
 * (every query filters on deleted_at IS NULL). $table / $idColumn are fixed names
 * written in our own code, never user input. Returns how many rows were hidden.
 */
function soft_delete(PDO $pdo, string $table, string $idColumn, int $id, ?string $stamp = null): int {
    $st = $pdo->prepare("UPDATE `$table` SET deleted_at = ? WHERE `$idColumn` = ? AND deleted_at IS NULL");
    $st->execute([$stamp ?? date('Y-m-d H:i:s'), $id]);
    return $st->rowCount();
}

/** Stops with 401/403 unless a user is logged in (and has one of $roles, if given). */
function require_user(array $roles = []): array {
    $user = current_user();
    if ($user === null) {
        fail('Please log in first.', 401);
    }
    // Re-check the database on every request: a deleted or deactivated account is logged out immediately.
    $st = db()->prepare("SELECT 1 FROM users WHERE user_id = ? AND deleted_at IS NULL AND status = 'Active'");
    $st->execute([$user['user_id']]);
    if (!$st->fetch()) {
        $_SESSION = [];
        fail('Your account is no longer active.', 401);
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        fail('You are not allowed to do this.', 403);
    }
    return $user;
}

/** Points formula from PointsBasis.txt, rounded UP to the next multiple of 5 (46.875 -> 50). */
function task_points(float $hours, float $skill, float $impact): int {
    $raw = round($hours * 10 * $skill * $impact, 4);
    return (int) (ceil($raw / 5) * 5);
}

function recompute_ranks(PDO $pdo): void {
    $rows = $pdo->query('SELECT org_id FROM organizations WHERE deleted_at IS NULL ORDER BY total_points DESC, org_name ASC')->fetchAll();
    $st = $pdo->prepare('UPDATE organizations SET campus_rank = ? WHERE org_id = ?');
    $rank = 1;
    foreach ($rows as $row) {
        $st->execute([$rank++, $row['org_id']]);
    }
}

function notify(PDO $pdo, int $userId, string $message): void {
    $pdo->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)')
        ->execute([$userId, mb_substr($message, 0, 255)]);
}

function audit(PDO $pdo, ?int $userId, string $action, ?string $details = null): void {
    $pdo->prepare('INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)')
        ->execute([$userId, $action, $details !== null ? mb_substr($details, 0, 255) : null]);
}

function method(): string {
    return $_SERVER['REQUEST_METHOD'];
}

function int_param(string $name): int {
    return isset($_GET[$name]) ? (int) $_GET[$name] : 0;
}
