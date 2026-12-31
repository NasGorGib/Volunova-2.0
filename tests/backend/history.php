<?php
// Perubahan hanya boleh dilakukan pada basis data sementara dengan token milik pengujian ini.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_history_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
require_once __DIR__ . '/../../app/models/Domain.php';
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([11 => ['orgone01','organizer'],12 => ['adminone01','admin'],13 => ['norole01',null]] as $id => [$name,$role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users (id,nama,email,password,role) VALUES (?,?,?,?,?)');
        $statement->bind_param('issss',$id,$name,$email,$hash,$role); $statement->execute();
    }
    $conn->query("UPDATE activities SET organizer_id = 11, organizer = 'orgone01', kuota = 100");
    $conn->query('UPDATE activities SET mulai_at = DATE_SUB(NOW(),INTERVAL 2 DAY), selesai_at = DATE_SUB(NOW(),INTERVAL 1 DAY), batas_pendaftaran_at = NULL WHERE id IN (1,2,3,5,7,8,9,10,11,13)');
    $conn->query("UPDATE activities SET status = 'completed' WHERE id = 2");
    $conn->query('UPDATE activities SET selesai_at = NULL, organizer_id = NULL WHERE id = 3');
    $conn->query("UPDATE activities SET publication_status = 'pending' WHERE id = 7");
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES
        (1,1,'accepted'),(2,1,'accepted'),(3,1,'accepted'),(4,1,'accepted'),(5,1,'accepted'),(6,1,'accepted'),
        (7,1,'accepted'),(8,2,'accepted'),(10,1,'accepted'),(11,1,'pending'),(12,1,'accepted'),(13,1,'accepted')");
    $model = new Kehadiran($conn);
    foreach ([1 => 'present',2 => 'absent'] as $activity => $status) {
        $id = (int) $conn->query("SELECT id FROM activity_registrations WHERE activity_id = $activity AND user_id = 1")->fetch_assoc()['id'];
        $model->catat(11,$activity,$id,0,$status);
    }
    echo 'History fixtures ready.'; exit;
}
if ($mode === 'bulk') {
    for ($id = 100; $id < 124; $id++) {
        $conn->query("INSERT INTO activities (id,organizer_id,organizer,judul,ringkas,deskripsi,lokasi,mulai_at,selesai_at,kuota,status,publication_status)
            VALUES ($id,11,'orgone01','Riwayat Uji $id','Ringkasan riwayat.','Deskripsi riwayat.','Bandung',DATE_SUB(NOW(),INTERVAL 10 DAY),DATE_SUB(NOW(),INTERVAL 9 DAY),30,'active','approved')");
        $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES ($id,1,'accepted')");
    }
    exit;
}
if ($mode === 'correct') {
    $id = (int) $conn->query('SELECT id FROM activity_registrations WHERE activity_id = 1 AND user_id = 1')->fetch_assoc()['id'];
    echo json_encode((new Kehadiran($conn))->catat(11,1,$id,1,'absent')); exit;
}
if ($mode === 'future-end') {
    $conn->query('UPDATE activities SET selesai_at = DATE_ADD(NOW(),INTERVAL 2 SECOND) WHERE id = 13'); exit;
}
if ($mode === 'fail-read') { $conn->query('ALTER TABLE activities RENAME COLUMN ringkas TO ringkas_test_hidden'); exit; }
if ($mode === 'restore-read') { $conn->query('ALTER TABLE activities RENAME COLUMN ringkas_test_hidden TO ringkas'); exit; }
$summary = [];
foreach (['users','profiles','activities','activity_registrations','activity_attendance_changes'] as $table) {
    $rows = $conn->query('SELECT * FROM ' . $table . ' ORDER BY ' . ($table === 'profiles' ? 'user_id' : 'id'))->fetch_all(MYSQLI_ASSOC);
    $summary[$table] = ['count' => count($rows), 'digest' => hash('sha256', json_encode($rows))];
}
echo json_encode($summary);
