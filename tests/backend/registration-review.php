<?php
// Only the isolated, token-owned test database may be changed by this fixture.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_registration_review_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
require __DIR__ . '/../../app/models/Activity.php';
require __DIR__ . '/../../app/models/ActivityRegistration.php';
require __DIR__ . '/../../app/models/RegistrationReview.php';
require __DIR__ . '/../../app/controllers/RegistrationReviewController.php';
require __DIR__ . '/../../app/support/csrf.php';
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([11 => ['orgone01', 'organizer'], 12 => ['orgtwo02', 'organizer'], 13 => ['adminone01', 'admin'], 14 => ['norole01', null]] as $id => [$name, $role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users (id, nama, email, password, role) VALUES (?, ?, ?, ?, ?)');
        $statement->bind_param('issss', $id, $name, $email, $hash, $role); $statement->execute();
    }
    $conn->query("UPDATE activities SET organizer_id = 11, organizer = 'orgone01'");
    $conn->query('UPDATE activities SET organizer_id = 12 WHERE id = 7');
    $conn->query('UPDATE activities SET organizer_id = NULL WHERE id = 8');
    $conn->query('UPDATE activities SET kuota = 50 WHERE id = 1');
    $conn->query("INSERT INTO activity_registrations (activity_id, user_id) VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(10,1),(13,1)");
    echo 'Configured'; exit;
}
if ($mode === 'legacy') {
    $conn->query('ALTER TABLE activity_registrations DROP FOREIGN KEY fk_registration_reviewer, DROP COLUMN review_version, DROP COLUMN reviewed_at, DROP COLUMN reviewed_by, DROP COLUMN rejection_reason');
    exit;
}
if ($mode === 'bulk') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    for ($id = 30; $id < 53; $id++) {
        $name = 'bulkuser' . $id; $email = $name . '@example.test';
        $statement = $conn->prepare("INSERT INTO users (id, nama, email, password, role) VALUES (?, ?, ?, ?, 'volunteer')");
        $statement->bind_param('isss', $id, $name, $email, $hash); $statement->execute();
        $conn->query("INSERT INTO activity_registrations (activity_id, user_id) VALUES (1, $id)");
    }
    exit;
}
if ($mode === 'fail-update') {
    $conn->query("CREATE TRIGGER fail_review BEFORE UPDATE ON activity_registrations FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Simulated review failure'"); exit;
}
if ($mode === 'restore-update') { $conn->query('DROP TRIGGER fail_review'); exit; }
if ($mode === 'hold-start') {
    $conn->begin_transaction();
    $conn->query('UPDATE activities SET mulai_at = DATE_ADD(NOW(), INTERVAL 1 SECOND), selesai_at = NULL, batas_pendaftaran_at = NULL WHERE id = 13');
    echo "locked\n"; fflush(STDOUT); usleep(2200000); $conn->commit(); exit;
}
if ($mode === 'close-reviewed') {
    $conn->query('UPDATE activities SET mulai_at = DATE_SUB(NOW(), INTERVAL 1 SECOND), selesai_at = NULL, batas_pendaftaran_at = NULL WHERE id = 3'); exit;
}
if ($mode === 'worker') {
    $_SESSION = ['csrf_token' => str_repeat('a', 64)];
    $result = (new RegistrationReviewController(new RegistrationReview($conn)))->decide((int) $argv[2], json_decode($argv[3], true), $_SESSION['csrf_token']);
    echo json_encode($result); exit;
}
if ($mode === 'submit') {
    try { echo json_encode(['ok' => true, 'registration' => (new ActivityRegistration($conn))->submit((int) $argv[2], (int) $argv[3])]); }
    catch (ActivityRegistrationException $error) { echo json_encode(['ok' => false, 'code' => $error->reason]); }
    exit;
}
echo json_encode([
    'registrations' => $conn->query('SELECT * FROM activity_registrations ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'activities' => $conn->query('SELECT id, organizer_id, kuota FROM activities ORDER BY id')->fetch_all(MYSQLI_ASSOC)
]);
