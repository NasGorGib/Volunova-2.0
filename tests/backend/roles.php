<?php
require_once __DIR__ . '/../../app/controllers/PermintaanAkun.php';
// Data uji peran terisolasi. Jangan gunakan basis data utama aplikasi.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/models/Domain.php';
require __DIR__ . '/../../app/support/csrf.php';
require_once __DIR__ . '/../../app/models/Domain.php';
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_roles_[a-z0-9_]+$/', $database) || strlen($guard) < 16) {
    throw new RuntimeException('An isolated role test database and owner token are required.');
}
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', '', (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
$mode = $argv[1] ?? '';
if (in_array($mode, ['setup', 'setup-legacy'], true)) {
    $conn->query("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($database);
    $conn->query('CREATE TABLE test_run_guard (token VARCHAR(100) NOT NULL)');
    $statement = $conn->prepare('INSERT INTO test_run_guard VALUES (?)');
    $statement->bind_param('s', $guard); $statement->execute();
    $schema = file_get_contents(__DIR__ . '/../../database/volunova.sql');
    $schema = preg_replace('/^(CREATE DATABASE[^\n]+|USE volunova;)\s*$/m', '', $schema);
    $conn->multi_query($schema);
    do { if ($result = $conn->store_result()) $result->free(); }
    while ($conn->more_results() && $conn->next_result());
    // Siapkan data uji versi lama setelah inisialisasi skema versi saat ini selesai.
    if ($mode === 'setup-legacy') {
        $conn->query('ALTER TABLE users DROP COLUMN role');
    }
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    for ($i = 1; $i <= 10; $i++) {
        $name = 'roletest' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users (id, nama, email, password) VALUES (?, ?, ?, ?)');
        $statement->bind_param('isss', $i, $name, $email, $hash); $statement->execute();
    }
    if ($mode === 'setup') {
        $conn->query("UPDATE users SET role = 'volunteer' WHERE id = 3");
        $conn->query("UPDATE users SET role = 'organizer' WHERE id = 4");
    }
    $conn->query("INSERT INTO profiles VALUES (1, 'Nama Lama', '103012400001', 'Telkom University', 'Informatika', '081234567890', 'Bandung', NOW())");
    $conn->query("INSERT INTO activities (id, judul, ringkas, deskripsi, organizer, lokasi, mulai_at, kuota, status)
        VALUES (1, 'Kegiatan uji peran', 'Ringkasan uji.', 'Deskripsi uji.', 'Tim Uji', 'Bandung', DATE_ADD(NOW(), INTERVAL 30 DAY), 3, 'active')");
    $conn->query("INSERT INTO activity_registrations (activity_id, user_id) VALUES (1, 1)");
    $conn->query("UPDATE activities SET publication_status = 'approved' WHERE status IN ('active', 'completed')");
    echo "Owned test database ready.\n";
    exit;
}
$conn->select_db($database);
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) {
    throw new RuntimeException('Database owner token mismatch.');
}
if ($mode === 'cleanup') {
    $conn->query("DROP DATABASE `$database`");
    exit;
}
if ($mode === 'inspect') {
    echo json_encode([
        'users' => $conn->query('SELECT id, nama, role FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC),
        'profiles' => $conn->query('SELECT * FROM profiles')->fetch_all(MYSQLI_ASSOC),
        'registrations' => $conn->query('SELECT * FROM activity_registrations')->fetch_all(MYSQLI_ASSOC),
    ]);
    exit;
}
if ($mode === 'choose') {
    $_SESSION = ['csrf_token' => $guard];
    echo json_encode(choose_account_role($conn, (int) $argv[2], ['role' => $argv[3]], $guard));
    exit;
}
if ($mode === 'clear-role') {
    // Simulasikan perubahan akun pada server saat peramban masih memakai sesi lama.
    $conn->query('UPDATE users SET role = NULL WHERE id = 3');
    exit;
}
throw new RuntimeException('Unknown test mode.');
