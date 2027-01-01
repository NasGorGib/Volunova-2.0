<?php
require_once __DIR__ . '/../../app/controllers/PermintaanKegiatan.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/models/Domain.php';
require __DIR__ . '/../../app/support/csrf.php';
require_once __DIR__ . '/../../app/models/Domain.php';
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_[a-z0-9_]+$/', $database) || strlen($guard) < 16) throw new RuntimeException('Owned test database required.');
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', '', (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone = '+07:00'");
date_default_timezone_set('Asia/Jakarta');
$mode = $argv[1] ?? '';
if (in_array($mode, ['setup', 'setup-legacy'], true)) {
    $conn->query("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($database);
    $conn->query('CREATE TABLE test_run_guard (token VARCHAR(100) NOT NULL)');
    $statement = $conn->prepare('INSERT INTO test_run_guard VALUES (?)'); $statement->bind_param('s', $guard); $statement->execute();
    $schema = file_get_contents(__DIR__ . '/../../database/volunova.sql');
    $schema = preg_replace('/^(CREATE DATABASE[^\n]+|USE volunova;)\s*$/m', '', $schema);
    if ($mode === 'setup-legacy') {
        $schema = preg_replace('/^  (organizer_id\s|creation_token\s|UNIQUE KEY uq_activity_creation |CONSTRAINT fk_activity_organizer )[^\n]*\r?\n/m', '', $schema);
        $schema = preg_replace('/^  organizer\s+VARCHAR/m', '  penyelenggara         VARCHAR', $schema);
    }
    $conn->multi_query($schema);
    do { if ($result = $conn->store_result()) $result->free(); }
    while ($conn->more_results() && $conn->next_result());
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([[1, 'orgone01', 'organizer'], [2, 'orgtwo02', 'organizer'], [3, 'volunteer03', 'volunteer'], [4, 'norole04', null]] as [$id, $name, $role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users (id, nama, email, password, role) VALUES (?, ?, ?, ?, ?)');
        $statement->bind_param('issss', $id, $name, $email, $hash, $role); $statement->execute();
    }
    $nameColumn = $mode === 'setup-legacy' ? 'penyelenggara' : 'organizer';
    $conn->query("INSERT INTO activities (id, judul, ringkas, deskripsi, `$nameColumn`, lokasi, mulai_at, kuota, status)
        VALUES (1, 'Kegiatan lama', 'Ringkasan lama.', 'Deskripsi lama.', 'orgone01', 'Bandung', DATE_ADD(NOW(), INTERVAL 40 DAY), 5, 'active'),
        (2, 'Draft lama', 'Ringkasan lama.', 'Deskripsi lama.', 'orgtwo02', 'Bandung', DATE_ADD(NOW(), INTERVAL 40 DAY), 5, 'draft')");
    $conn->query("INSERT INTO activity_registrations (activity_id, user_id) VALUES (1, 3)");
    $conn->query("UPDATE activities SET publication_status = 'approved' WHERE status IN ('active', 'completed')");
    echo "Isolated organizer fixtures ready.\n"; exit;
}
$conn->select_db($database);
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) throw new RuntimeException('Owner token mismatch.');
if ($mode === 'cleanup') { $conn->query("DROP DATABASE `$database`"); exit; }
if ($mode === 'inspect') {
    echo json_encode(['activities' => $conn->query('SELECT * FROM activities ORDER BY id')->fetch_all(MYSQLI_ASSOC),
        'registrations' => $conn->query('SELECT * FROM activity_registrations ORDER BY id')->fetch_all(MYSQLI_ASSOC)]); exit;
}
if ($mode === 'worker') {
    $_SESSION = ['csrf_token' => $guard];
    $data = json_decode($argv[3], true);
    echo json_encode(create_organizer_activity($conn, (int) $argv[2], $data, $guard)); exit;
}
if ($mode === 'publish') {
    // Transisi langsung ini khusus untuk menyiapkan data uji.
    $id = (int) $argv[2]; $conn->query("UPDATE activities SET status = 'active', publication_status = 'approved' WHERE id = $id"); exit;
}
if ($mode === 'constraints') {
    try { $conn->query('DELETE FROM users WHERE id = 1'); throw new RuntimeException('Owner FK failed.'); }
    catch (mysqli_sql_exception $error) { if ($error->getCode() !== 1451) throw $error; }
    echo "Owner foreign key protects existing activities.\n"; exit;
}
throw new RuntimeException('Unknown test mode.');
