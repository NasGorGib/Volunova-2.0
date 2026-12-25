<?php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_accounts_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', 'root', '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone='+07:00'");
date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([5 => 'adminone01', 6 => 'admintwo02'] as $id => $name) {
        $email = $name . '@example.test';
        $statement = $conn->prepare("INSERT INTO users (id,nama,email,password,role) VALUES (?,?,?,?,'admin')");
        $statement->bind_param('isss', $id, $name, $email, $hash); $statement->execute();
    }
    $conn->query("INSERT INTO profiles (user_id,nama_lengkap,nim,universitas,jurusan,telepon,domisili) VALUES
        (1,'Tim Organizer','103012400001','Telkom University','Informatika','081234567890','Bandung'),
        (3,'Budi Santoso','103012400003','Telkom University','Informatika','081234567891','Bandung')");
    $conn->query("INSERT INTO activities (id,organizer_id,organizer,judul,ringkas,deskripsi,lokasi,mulai_at,kuota,status,publication_status)
        VALUES (3,1,'orgone01','Terbuka','Ringkas','Deskripsi','Bandung',DATE_ADD(NOW(),INTERVAL 30 DAY),20,'active','approved')");
    exit;
}
if ($mode === 'legacy') {
    $conn->query('DROP TABLE account_verification_changes,account_status_changes');
    $conn->query('ALTER TABLE users DROP FOREIGN KEY fk_user_verifier, DROP COLUMN verified_by, DROP COLUMN verified_at, DROP COLUMN verification_status, DROP COLUMN account_status, DROP COLUMN session_generation, DROP COLUMN account_version'); exit;
}
// Isolated prerequisite for the pre-existing account regression suite. HTTP upload is covered by verification.
if ($mode === 'ensure-ktm') {
    require __DIR__ . '/../../app/models/AccountVerificationRequest.php';
    $id = (int) ($argv[2] ?? 0);
    $user = (new User($conn))->findById($id);
    $statement = $conn->prepare('SELECT user_id FROM profiles WHERE user_id=?');
    $statement->bind_param('i', $id); $statement->execute();
    if (!$user || $user['account_status'] !== 'active' || $user['verification_status'] === 'verified' || !$statement->get_result()->fetch_assoc()) { echo 'null'; exit; }
    $requests = new AccountVerificationRequest($conn);
    $latest = $requests->history($id)[0] ?? null;
    if (($latest['status'] ?? '') === 'pending') { echo $latest['id']; exit; }
    $image = imagecreatetruecolor(1200,800); ob_start(); imagepng($image); $bytes = ob_get_clean(); imagedestroy($image);
    echo $requests->submit($id, (int) $user['account_version'], bin2hex(random_bytes(32)), $bytes)['id']; exit;
}
if ($mode === 'protected') {
    $snapshot = [];
    foreach (['activities','activity_registrations','activity_attendance_changes','participation_awards','activity_management_changes'] as $table) {
        $snapshot[$table] = hash('sha256', json_encode($conn->query("SELECT * FROM $table ORDER BY id")->fetch_all(MYSQLI_ASSOC)));
    }
    $snapshot['identities'] = hash('sha256', json_encode($conn->query('SELECT id,nama,email,password,role,created_at FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC)));
    echo json_encode($snapshot); exit;
}
if ($mode === 'worker') {
    require __DIR__ . '/../../app/support/csrf.php';
    require __DIR__ . '/../../app/models/AdminAccountManagement.php';
    require __DIR__ . '/../../app/controllers/AdminAccountController.php';
    $_SESSION = ['csrf_token' => $guard];
    echo json_encode((new AdminAccountController(new AdminAccountManagement($conn)))->change((int) $argv[2], json_decode($argv[3], true), $guard)); exit;
}
if ($mode === 'fail-audit') {
    $conn->query("CREATE TRIGGER reject_test_status BEFORE INSERT ON account_status_changes FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Test audit unavailable'");
    $conn->query("CREATE TRIGGER reject_test_verification BEFORE INSERT ON account_verification_changes FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Test audit unavailable'"); exit;
}
if ($mode === 'restore-audit') { $conn->query('DROP TRIGGER reject_test_status'); $conn->query('DROP TRIGGER reject_test_verification'); exit; }
if ($mode === 'hold-deactivate') {
    $id = (int) $argv[2];
    $conn->begin_transaction();
    $conn->query("SELECT id FROM users WHERE id=$id FOR UPDATE")->fetch_assoc();
    echo "LOCKED\n"; fflush(STDOUT); usleep(1800000);
    $conn->query("UPDATE users SET account_status='inactive',session_generation=session_generation+1,account_version=account_version+1 WHERE id=$id");
    $conn->commit(); exit;
}
if ($mode === 'registration-worker') {
    require __DIR__ . '/../../app/models/ActivityRegistration.php';
    try { echo json_encode((new ActivityRegistration($conn))->submit(3,3)); }
    catch (ActivityRegistrationException $error) { echo json_encode(['code' => $error->reason]); } exit;
}
if ($mode === 'activate-test-volunteer') { $conn->query("UPDATE users SET account_status='active' WHERE id=3"); exit; }
if ($mode === 'inspect') {
    $result = [];
    foreach (['users','account_status_changes','account_verification_changes'] as $table) {
        $columns = $table === 'users' ? 'id,role,account_status,account_version,session_generation,verification_status,verified_at,verified_by' : '*';
        $result[$table] = $conn->query("SELECT $columns FROM $table ORDER BY id")->fetch_all(MYSQLI_ASSOC);
    }
    echo json_encode($result); exit;
}
throw new RuntimeException('Unknown test mode');
