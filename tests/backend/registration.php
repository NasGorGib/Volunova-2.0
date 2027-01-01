<?php
// Data awal dan pemeriksaan integrasi hanya memakai basis data yang dibuat untuk pengujian ini.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/models/Domain.php';
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_[a-z0-9_]+$/', $database) || strlen($guard) < 16) {
    fwrite(STDERR, "Database uji dan token pemilik run wajib diberikan.\n");
    exit(1);
}
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', '', (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
date_default_timezone_set('Asia/Jakarta');
$mode = $argv[1] ?? 'checks';
function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
function importSql(mysqli $conn, string $sql): void
{
    $conn->multi_query($sql);
    do { if ($result = $conn->store_result()) $result->free(); }
    while ($conn->more_results() && $conn->next_result());
}
if ($mode === 'setup' || $mode === 'setup-empty') {
    // CREATE tanpa IF NOT EXISTS mencegah pemakaian ulang basis data milik pengujian lain.
    $conn->query("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($database);
    $conn->query('CREATE TABLE test_run_guard (token VARCHAR(100) NOT NULL)');
    $statement = $conn->prepare('INSERT INTO test_run_guard VALUES (?)'); $statement->bind_param('s', $guard); $statement->execute();
    $schema = file_get_contents(__DIR__ . '/../../database/volunova.sql');
    $schema = preg_replace('/^(CREATE DATABASE[^\n]+|USE volunova;)\s*$/m', '', $schema);
    importSql($conn, $schema);
    if ($mode === 'setup-empty') { echo "Empty isolated database ready.\n"; exit; }
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    for ($i = 1; $i <= 10; $i++) {
        $username = 'volunteer' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $email = $username . '@example.test';
        $statement = $conn->prepare("INSERT INTO users (id, nama, email, password, role) VALUES (?, ?, ?, ?, 'volunteer')");
        $statement->bind_param('isss', $i, $username, $email, $hash); $statement->execute();
        if ($i !== 3) {
            $nim = (string) (103012400000 + $i);
            $statement = $conn->prepare("INSERT INTO profiles (user_id, nama_lengkap, nim, universitas, jurusan, telepon, domisili)
                VALUES (?, 'Budi Santoso', ?, 'Telkom University', 'Informatika', '081234567890', 'Bandung')");
            $statement->bind_param('is', $i, $nim); $statement->execute();
        }
    }
    for ($i = 1; $i <= 13; $i++) {
        $title = $i === 10 ? '<img src=x onerror="window.injected=true">' : 'Kegiatan Uji ' . $i;
        $statement = $conn->prepare("INSERT INTO activities (id, judul, ringkas, deskripsi, organizer, lokasi,
            mulai_at, selesai_at, batas_pendaftaran_at, kuota, status)
            VALUES (?, ?, 'Ringkasan kegiatan uji.', 'Deskripsi kegiatan uji.\n\nParagraf berikutnya.', 'Organizer Uji', 'Bandung',
            DATE_ADD(NOW(), INTERVAL 30 DAY), DATE_ADD(NOW(), INTERVAL 31 DAY), DATE_ADD(NOW(), INTERVAL 29 DAY), 2, 'active')");
        $statement->bind_param('is', $i, $title); $statement->execute();
    }
    $conn->query("UPDATE activities SET kuota = 1 WHERE id = 2");
    $conn->query("UPDATE activities SET kuota = 1 WHERE id IN (11, 12)");
    $conn->query("UPDATE activities SET kuota = 10 WHERE id = 1");
    $conn->query("INSERT INTO activity_registrations (activity_id, user_id, status) VALUES (2, 2, 'accepted'), (9, 1, 'rejected')");
    $conn->query("UPDATE activities SET batas_pendaftaran_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id = 3");
    $conn->query("UPDATE activities SET mulai_at = DATE_SUB(NOW(), INTERVAL 1 DAY), batas_pendaftaran_at = NULL WHERE id = 4");
    $conn->query("UPDATE activities SET status = 'draft' WHERE id = 5");
    $conn->query("UPDATE activities SET status = 'completed' WHERE id = 6");
    $conn->query("UPDATE activities SET publication_status = 'approved' WHERE status IN ('active', 'completed')");
    echo "Fixtures ready.\n";
    exit;
}
$conn->select_db($database);
$storedGuard = $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'];
check(hash_equals($guard, $storedGuard), 'Database does not belong to this test run.');
if ($mode === 'cleanup') {
    $conn->query("DROP DATABASE `$database`");
    echo "Owned test database removed.\n";
    exit;
}
if ($mode === 'inspect') {
    echo json_encode($conn->query('SELECT activity_id, user_id, status FROM activity_registrations ORDER BY id')->fetch_all(MYSQLI_ASSOC));
    exit;
}
if ($mode === 'seed-count') {
    echo $conn->query('SELECT COUNT(*) AS total FROM activities')->fetch_assoc()['total'];
    exit;
}
if ($mode === 'fill-last-activity') {
    $conn->query("INSERT INTO activity_registrations (activity_id, user_id, status) VALUES (10, 8, 'accepted')");
    echo "Last activity filled by accepted participants.\n";
    exit;
}
if ($mode === 'hold-deadline') {
    $conn->begin_transaction();
    $conn->query("UPDATE activities SET batas_pendaftaran_at = DATE_ADD(NOW(), INTERVAL 1 SECOND) WHERE id = 13");
    echo "locked\n"; fflush(STDOUT);
    usleep(2200000);
    $conn->commit();
    exit;
}
$registrations = new PendaftaranKegiatan($conn);
$activities = new Kegiatan($conn);
if (in_array($mode, ['worker', 'worker-last-seat', 'worker-deadline'], true)) {
    $userId = $mode === 'worker' ? 5 : (int) ($argv[2] ?? 0);
    $activityId = $mode === 'worker' ? 7 : ($mode === 'worker-last-seat' ? 11 : 13);
    try { echo json_encode(['ok' => true, 'registration' => $registrations->daftar($userId, $activityId)]); }
    catch (ActivityRegistrationException $error) { echo json_encode(['ok' => false, 'code' => $error->reason]); }
    exit;
}
$checks = [];
$first = $registrations->daftar(1, 1);
check($first['status'] === 'pending', 'New registration must be pending.');
check((new KatalogKegiatan($conn))->lihatDetail(1, 1)['sisa_kuota'] === 9, 'Pending applications must reserve a seat immediately.');
check((new KatalogKegiatan($conn))->lihatDetail(1, 1)['pengajuan_menunggu'] === 1, 'Pending count must match stored applications.');
check((new KatalogKegiatan($conn))->lihatDetail(1, 2)['pendaftaran'] === null, 'Another user must not see the registration.');
$checks[] = 'Persist pending registration, reserve quota immediately, and scope status to its owner';
foreach ([1 => 'ALREADY_REGISTERED', 2 => 'ACTIVITY_FULL', 3 => 'REGISTRATION_CLOSED', 4 => 'REGISTRATION_CLOSED',
    5 => 'ACTIVITY_NOT_FOUND', 6 => 'REGISTRATION_CLOSED', 9 => 'ALREADY_REGISTERED', 999 => 'ACTIVITY_NOT_FOUND'] as $id => $reason) {
    try { $registrations->daftar(1, $id); throw new RuntimeException('Expected conflict for ' . $id); }
    catch (ActivityRegistrationException $error) { check($error->reason === $reason, 'Wrong conflict for ' . $id); }
}
$checks[] = 'Duplicate, full, expired, started, draft, completed, rejected, and unknown activity guards';
try {
    $conn->query("INSERT INTO activity_registrations (activity_id, user_id) VALUES (1, 1)");
    throw new RuntimeException('Unique index did not reject duplicate.');
} catch (mysqli_sql_exception $error) { check($error->getCode() === 1062, 'Expected duplicate-key failure.'); }
$checks[] = 'Database unique constraint prevents direct duplicate inserts';
try { $registrations->daftar(999999, 8); throw new RuntimeException('Unknown account was allowed.'); }
catch (ActivityRegistrationException $error) { check($error->reason === 'ROLE_FORBIDDEN', 'Expected account authorization failure.'); }
$conn->query("CREATE TRIGGER reject_test_registration BEFORE INSERT ON activity_registrations FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Test storage unavailable'");
try { $registrations->daftar(10, 8); throw new RuntimeException('Insert should fail.'); }
catch (mysqli_sql_exception $error) { check($error->getCode() === 1644, 'Expected storage failure.'); }
$conn->query('DROP TRIGGER reject_test_registration');
check((int) $conn->query('SELECT COUNT(*) AS total FROM activity_registrations WHERE activity_id = 8')->fetch_assoc()['total'] === 0, 'Failed operation left a row.');
$registrations->daftar(10, 8);
$checks[] = 'Failed insert rolls back and the connection remains usable';
$conn->query("INSERT INTO activity_registrations (activity_id, user_id, status) VALUES (1, 2, 'accepted')");
check((new KatalogKegiatan($conn))->lihatDetail(1, 1)['sisa_kuota'] === 8, 'Pending and accepted participants must both consume a seat.');
check((new KatalogKegiatan($conn))->lihatDetail(5, 1) === null, 'Draft details must not be exposed.');
check((new KatalogKegiatan($conn))->lihatDetail(1, 1)['mulai'] !== '' && str_ends_with((new KatalogKegiatan($conn))->lihatDetail(1, 1)['mulai'], '+07:00'), 'Expected explicit Jakarta offset.');
$checks[] = 'Pending/accepted seat count, draft visibility, and explicit date offset';
$registrations->daftar(1, 12);
check((new KatalogKegiatan($conn))->lihatDetail(12, 1)['sisa_kuota'] === 0, 'Last pending application must fill capacity.');
$conn->query("UPDATE activity_registrations SET status = 'rejected' WHERE activity_id = 12 AND user_id = 1");
check((new KatalogKegiatan($conn))->lihatDetail(12, 1)['sisa_kuota'] === 1, 'Rejected applications must release their reservation.');
$registrations->daftar(2, 12);
$conn->query("UPDATE activity_registrations SET status = 'accepted' WHERE activity_id = 12 AND user_id = 2");
check((new KatalogKegiatan($conn))->lihatDetail(12, 2)['sisa_kuota'] === 0, 'Acceptance must not consume a second seat.');
$checks[] = 'Rejected status releases quota; pending-to-accepted status does not consume a second seat';
echo json_encode($checks, JSON_PRETTY_PRINT);
