<?php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_management_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone = '+07:00'");
date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
require __DIR__ . '/../../app/models/ActivityManagement.php';
require __DIR__ . '/../../app/controllers/ActivityManagementController.php';
require __DIR__ . '/../../app/models/ActivityPublication.php';
require __DIR__ . '/../../app/support/csrf.php';
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    $statement = $conn->prepare("INSERT INTO users (id,nama,email,password,role) VALUES (5,'adminone01','admin@example.test',?,'admin')");
    $statement->bind_param('s', $hash); $statement->execute();
    $conn->query("UPDATE activities SET publication_status='rejected', publication_version=2, submitted_at=NOW(), reviewed_at=NOW(), reviewed_by=5, rejection_reason='Keputusan sebelum migrasi' WHERE id=2"); exit;
}
if ($mode === 'worker') {
    $_SESSION = ['csrf_token' => $guard];
    echo json_encode((new ActivityManagementController(new ActivityManagement($conn)))->handle((int) $argv[2], json_decode($argv[4], true), $guard, $argv[3])); exit;
}
if ($mode === 'submit') {
    try { echo json_encode(['ok' => true] + (new ActivityPublication($conn))->submit(1, (int) $argv[2], (int) $argv[3])); }
    catch (PublicationException $error) { echo json_encode(['ok' => false, 'code' => $error->reason]); } exit;
}
if ($mode === 'hold') {
    $id = (int) $argv[2]; $conn->begin_transaction();
    $conn->query("SELECT id FROM activities WHERE id=$id FOR UPDATE");
    echo "locked\n"; fflush(STDOUT); usleep(2200000); $conn->commit(); exit;
}
if ($mode === 'soon') {
    echo $conn->query('SELECT DATE_ADD(NOW(), INTERVAL 1 SECOND) AS expiry')->fetch_assoc()['expiry']; exit;
}
if ($mode === 'raw-worker') {
    $data = json_decode($argv[2], true);
    try { echo json_encode(['ok' => true] + (new ActivityManagement($conn))->change(1, $data['id'], 0, 0, $data['token'], 'edit', $data['values'])); }
    catch (ActivityManagementException $error) { echo json_encode(['ok' => false, 'code' => $error->reason]); } exit;
}
if ($mode === 'with-registration') {
    $id = (int) $argv[2];
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES ($id,3,'rejected')"); exit;
}
if ($mode === 'fail-audit') {
    $conn->query("CREATE TRIGGER test_fail_management BEFORE INSERT ON activity_management_changes FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Isolated audit failure'"); exit;
}
if ($mode === 'restore-audit') { $conn->query('DROP TRIGGER IF EXISTS test_fail_management'); exit; }
if ($mode === 'legacy') {
    $conn->query('DROP TABLE activity_management_changes');
    $conn->query('ALTER TABLE activities DROP FOREIGN KEY fk_activity_deleter, DROP COLUMN content_version, DROP COLUMN deleted_at, DROP COLUMN deleted_by'); exit;
}
$snapshot = [];
foreach (['activities', 'activity_registrations', 'activity_management_changes', 'participation_awards'] as $table) {
    if ($mode === 'legacy-inspect' && $table === 'activity_management_changes') continue;
    $snapshot[$table] = $conn->query("SELECT * FROM $table ORDER BY id")->fetch_all(MYSQLI_ASSOC);
}
echo json_encode($snapshot);
