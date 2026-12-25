<?php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_home_[a-z0-9_]+$/D', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone = '+07:00'");
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([5 => ['adminone01', 'admin'], 6 => ['volunteer06', 'volunteer']] as $id => [$name, $role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users (id,nama,email,password,role) VALUES (?,?,?,?,?)');
        $statement->bind_param('issss', $id, $name, $email, $hash, $role); $statement->execute();
    }
    foreach (range(10, 17) as $id) {
        $days = max(1, $id - 9);
        if ($id === 11) $days = 1;
        $title = $id === 10 ? 'Gotong Royong <img src=x onerror=window.injected=1>' : 'Kegiatan terdekat ' . $id;
        $location = $id === 14 ? str_repeat('LokasiPanjang', 19) : 'Bandung';
        $statement = $conn->prepare("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,selesai_at,kuota,status,publication_status,category)
            VALUES (?,?,'Ringkasan kegiatan relawan.','Deskripsi privat detail.','orgone01',1,?,DATE_ADD(DATE_ADD(CURDATE(),INTERVAL ? DAY),INTERVAL 8 HOUR),NULL,10,'active','approved','environment')");
        $statement->bind_param('issi', $id, $title, $location, $days); $statement->execute();
    }
    $conn->query("UPDATE activities SET kuota=2 WHERE id=11");
    $conn->query("UPDATE activities SET batas_pendaftaran_at=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE id=13");
    $conn->query("UPDATE activities SET category=NULL WHERE id=15");
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES
        (11,3,'accepted'),(11,6,'pending'),(12,3,'pending'),(12,6,'pending'),(13,6,'rejected'),(14,3,'rejected')");
    foreach (range(30, 36) as $id) {
        $conn->query("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,kuota,status,publication_status)
            VALUES ($id,'Hidden $id','Hidden','Hidden','orgone01',1,'Bandung',DATE_ADD(NOW(),INTERVAL 1 HOUR),10,'draft','draft')");
    }
    $conn->query("UPDATE activities SET publication_status='pending' WHERE id=31");
    $conn->query("UPDATE activities SET publication_status='rejected' WHERE id=32");
    $conn->query("UPDATE activities SET status='active',publication_status='approved' WHERE id>=33");
    $conn->query("UPDATE activities SET deleted_at=NOW(),deleted_by=1 WHERE id=33");
    $conn->query("UPDATE activities SET mulai_at=DATE_SUB(NOW(),INTERVAL 1 HOUR) WHERE id=34");
    $conn->query("UPDATE activities SET mulai_at=NOW() WHERE id=35");
    $conn->query("UPDATE activities SET status='completed' WHERE id=36");
    exit;
}
if ($mode === 'empty') {
    $conn->query("UPDATE activities SET status='completed' WHERE status='active' AND publication_status='approved'"); exit;
}
if ($mode === 'inactive') {
    $conn->query("UPDATE users SET account_status='inactive', session_generation=session_generation+1 WHERE id=6"); exit;
}
$snapshot = [];
foreach (['users','profiles','activities','activity_registrations','activity_attendance_changes','participation_awards','activity_management_changes','account_status_changes','account_verification_changes','user_notifications','user_photos'] as $table) {
    $key = in_array($table, ['profiles','user_photos'], true) ? 'user_id' : 'id';
    $snapshot[$table] = $conn->query("SELECT * FROM $table ORDER BY $key")->fetch_all(MYSQLI_ASSOC);
}
echo json_encode($snapshot);
