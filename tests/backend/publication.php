<?php
// Only operates on a guarded database provisioned by organizer.php for this suite.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../../app/models/ActivityPublication.php';
require __DIR__ . '/../../app/controllers/PublicationController.php';
require __DIR__ . '/../../app/support/csrf.php';
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_publication_[a-z0-9_]+$/', $database) || strlen($guard) < 16) throw new RuntimeException('Owned publication test database required.');
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone = '+07:00'");
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) throw new RuntimeException('Owner token mismatch.');
$mode = $argv[1] ?? '';
if ($mode === 'inspect') {
    echo json_encode(['users' => $conn->query('SELECT id, nama, email, role FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC),
        'activities' => $conn->query('SELECT * FROM activities ORDER BY id')->fetch_all(MYSQLI_ASSOC),
        'registrations' => $conn->query('SELECT * FROM activity_registrations ORDER BY id')->fetch_all(MYSQLI_ASSOC)]); exit;
}
if ($mode === 'legacy') {
    $conn->query('ALTER TABLE activities DROP FOREIGN KEY fk_publication_reviewer, DROP INDEX idx_publication_queue,
        DROP COLUMN publication_status, DROP COLUMN publication_version, DROP COLUMN submitted_at,
        DROP COLUMN reviewed_at, DROP COLUMN reviewed_by, DROP COLUMN rejection_reason');
    $conn->query("ALTER TABLE users MODIFY role ENUM('volunteer','organizer') NULL DEFAULT NULL");
    exit;
}
if ($mode === 'worker') {
    $_SESSION = ['csrf_token' => $guard];
    echo json_encode((new PublicationController(new ActivityPublication($conn)))->handle((int) $argv[2], json_decode($argv[3], true), $guard, ($argv[4] ?? '') === 'review'));
    exit;
}
if ($mode === 'hold-expiry') {
    $id = (int) $argv[2];
    $conn->begin_transaction();
    $conn->query("UPDATE activities SET mulai_at = DATE_ADD(NOW(), INTERVAL 1 SECOND), selesai_at = NULL, batas_pendaftaran_at = NULL WHERE id = $id");
    echo "locked\n"; fflush(STDOUT); usleep(2200000); $conn->commit(); exit;
}
if ($mode === 'fail-updates') {
    $conn->query("CREATE TRIGGER test_fail_publication BEFORE UPDATE ON activities FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Isolated test failure'"); exit;
}
if ($mode === 'restore-updates') { $conn->query('DROP TRIGGER IF EXISTS test_fail_publication'); exit; }
if ($mode === 'inconsistent-active') {
    $id = (int) $argv[2];
    $conn->query("UPDATE activities SET status = 'active' WHERE id = $id"); exit;
}
if ($mode === 'bulk-queue') {
    $conn->query("INSERT INTO activities (judul, ringkas, deskripsi, organizer, organizer_id, lokasi, mulai_at, kuota, status, publication_status, publication_version, submitted_at)
        VALUES ('Antrean tambahan', 'Ringkasan', 'Deskripsi', 'orgone01', 1, 'Bandung', DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 'draft', 'pending', 1, NOW())");
    for ($i = 0; $i < 22; $i++) $conn->query("INSERT INTO activities (judul, ringkas, deskripsi, organizer, organizer_id, lokasi, mulai_at, kuota, status, publication_status, publication_version, submitted_at)
        VALUES ('Antrean halaman berikutnya', 'Ringkasan', 'Deskripsi', 'orgone01', 1, 'Bandung', DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 'draft', 'pending', 1, NOW())");
    exit;
}
throw new RuntimeException('Unknown publication test mode.');
