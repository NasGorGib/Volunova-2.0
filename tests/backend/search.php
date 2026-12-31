<?php
// Perubahan dibatasi pada basis data sementara dengan token milik pengujian ini.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_search_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([11 => ['orgone01', 'organizer'], 12 => ['norole01', null]] as $id => [$name, $role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users (id,nama,email,password,role) VALUES (?,?,?,?,?)');
        $statement->bind_param('issss', $id, $name, $email, $hash, $role); $statement->execute();
    }
    $conn->query("UPDATE activities SET mulai_at = '2028-02-04 12:00:00', selesai_at = '2028-02-05 12:00:00', batas_pendaftaran_at = NULL");
    $rows = [
        1 => ['Bersih Pantai', 'Relawan merawat pesisir.', 'Aksi Hijau', 'Bandung', '2028-02-01 00:00:00'],
        2 => ['Bersih Sungai', 'Merawat sungai.', 'Aksi Hijau', 'Bandung Utara', '2028-02-01 23:59:59'],
        3 => ['Donor Darah', 'Donasi untuk sesama.', 'Aksi Sehat', 'Jakarta', '2028-02-02 00:00:00'],
        4 => ['Tanam Pohon', 'Bersih dan hijau bersama.', 'Komunitas Hutan', 'Bandung', '2028-02-03 09:00:00'],
        5 => ['Bersih Pantai Draft', 'Relawan merawat pesisir.', 'Aksi Hijau', 'Bandung', '2028-02-01 00:00:00'],
        6 => ['Bersih Pantai Selesai', 'Relawan merawat pesisir.', 'Aksi Hijau', 'Bandung', '2028-02-01 00:00:00'],
        9 => ['Belajar Bersama', 'Kelas relawan.', 'Aksi Pendidikan', 'Surabaya', '2028-02-04 12:00:00'],
        11 => ['Diskon 100% Relawan', 'Kegiatan tanda baca.', 'Tanda!A', 'Banda_Aceh', '2028-02-04 12:00:00'],
        12 => ['Diskon 100X Relawan', 'Kegiatan tanda baca.', 'TandaXA', 'BandaXAceh', '2028-02-04 12:00:00'],
        13 => ['Bantu \\ Pesisir', 'Relawan café Indonesia.', 'Komunitas Nusantara', 'Yogyakarta', '2028-02-04 12:00:00'],
    ];
    foreach ($rows as $id => [$title, $summary, $organizer, $location, $start]) {
        $statement = $conn->prepare('UPDATE activities SET judul=?, ringkas=?, organizer=?, lokasi=?, mulai_at=? WHERE id=?');
        $statement->bind_param('sssssi', $title, $summary, $organizer, $location, $start, $id); $statement->execute();
    }
    $conn->query("UPDATE activities SET status='draft', publication_status='pending' WHERE id=7");
    $conn->query("UPDATE activities SET status='draft', publication_status='rejected' WHERE id=8");
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES (1,1,'pending')");
    echo 'Search fixtures ready.';
    exit;
}
if ($mode === 'fail-read') { $conn->query('RENAME TABLE activities TO activities_unavailable'); exit; }
if ($mode === 'restore-read') { $conn->query('RENAME TABLE activities_unavailable TO activities'); exit; }
if ($mode === 'sql-mode') {
    require_once __DIR__ . '/../../app/models/Domain.php';
    $conn->query("SET SESSION sql_mode = 'NO_BACKSLASH_ESCAPES,STRICT_TRANS_TABLES'");
    echo json_encode(array_column((new KatalogKegiatan($conn))->cariDanFilter(1, ['q' => '%']), 'id')); exit;
}
$snapshot = [];
foreach (['users', 'profiles', 'activities', 'activity_registrations', 'activity_attendance_changes', 'participation_awards'] as $table) {
    $key = $table === 'profiles' ? 'user_id' : 'id';
    $snapshot[$table] = hash('sha256', json_encode($conn->query("SELECT * FROM $table ORDER BY $key")->fetch_all(MYSQLI_ASSOC)));
}
echo json_encode($snapshot);
