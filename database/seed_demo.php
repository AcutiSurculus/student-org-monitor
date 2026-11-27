<?php
/*
 * DEMO accounts script. Open http://localhost/student-org-monitor/database/seed_demo.php in your browser.
 * It is safe to run more than once: it creates the demo accounts, or RESETS them
 * (password, role, active, not deleted) if they already exist.
 * Password for every demo account: Password123
 * Delete this file when you are done.
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local use only.'); }
header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=mcc_org_monitor;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    exit("CHECK 1 FAILED - cannot connect to the database mcc_org_monitor.\nIs MySQL running in XAMPP, and did you import mcc_org_monitor.sql?\n\n" . $e->getMessage() . "\n");
}
echo "CHECK 1 OK - connected to mcc_org_monitor\n";

$hasCol = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'deleted_at'")->fetchColumn();
if (!$hasCol) {
    exit("CHECK 2 FAILED - the users table has no deleted_at column.\nRun database/migration_soft_delete.sql in phpMyAdmin (SQL tab), then reload this page.\n");
}
echo "CHECK 2 OK - soft delete column exists\n";

$org = (int) $pdo->query("SELECT org_id FROM organizations WHERE org_name = 'MCC Artisans Multimedia'")->fetchColumn();
if (!$org) {
    exit("CHECK 3 FAILED - organization 'MCC Artisans Multimedia' not found.\nImport mcc_org_monitor.sql first (it creates the organizations).\n");
}
echo "CHECK 3 OK - organization found (org_id $org)\n\n";

$hash = password_hash('Password123', PASSWORD_DEFAULT);
$accounts = [
    [null, 'System Admin',           'admin@mandauecitycollege.com',   'Admin'],
    [$org, 'Dave D. Mariquit',       'adviser@mandauecitycollege.com', 'Officer'],
    [$org, 'Mike C. Bentoy',         'mike@mandauecitycollege.com',    'Student'],
    [$org, 'Roselyn L. Baybay',      'roselyn@mandauecitycollege.com', 'Student'],
    [$org, 'Shella A. Bangcale',     'shella@mandauecitycollege.com',  'Student'],
    [$org, 'Glex Zion E. Añosa',     'glex@mandauecitycollege.com',    'Student'],
    [$org, 'Brent Laurence M. Ramos', 'brent@mandauecitycollege.com',  'Student'],
];
$st = $pdo->prepare(
    "INSERT INTO users (org_id, full_name, email, password, role, status) VALUES (?, ?, ?, ?, ?, 'Active')
     ON DUPLICATE KEY UPDATE org_id = VALUES(org_id), full_name = VALUES(full_name), password = VALUES(password),
                             role = VALUES(role), status = 'Active', deleted_at = NULL"
);
foreach ($accounts as $a) {
    $st->execute([$a[0], $a[1], $a[2], $hash, $a[3]]);
    echo str_pad($a[2], 36) . $a[3] . "\n";
}
echo "\nDone. Log in with any account above. Password: Password123\n";
echo "On the login page, choose the matching 'Login As' role:\n";
echo "  Admin = System Administrator | Officer = President or Adviser | Student = Student Member\n";
echo "\nDelete database/seed_demo.php when finished.\n";
