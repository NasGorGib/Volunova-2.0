<?php
if (PHP_SAPI !== 'cli') exit(1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../../app/models/Notification.php';
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_notifications_[a-z0-9_]+$/D', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone='+07:00'");
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([[5,'adminone01','admin'], [6,'admintwo02','admin'], [7,'volunteertwo07','volunteer'], [8,'volunteerempty08','volunteer']] as [$id,$name,$role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users(id,nama,email,password,role) VALUES(?,?,?,?,?)');
        $statement->bind_param('issss', $id, $name, $email, $hash, $role); $statement->execute();
    }
    $conn->query("INSERT INTO profiles(user_id,nama_lengkap,nim,universitas,jurusan,telepon,domisili) VALUES
        (1,'Organizer Uji','990000000001','Universitas Contoh','Informatika','080000000001','Bandung'),
        (3,'Volunteer Uji','990000000003','Universitas Contoh','Informatika','080000000003','Bandung'),
        (7,'Volunteer Kedua','990000000007','Universitas Contoh','Informatika','080000000007','Bandung')");
    exit;
}
if (in_array($mode, ['png','jpg','webp','wide','oriented'], true)) {
    $image = imagecreatetruecolor($mode === 'wide' ? 4097 : 32, 24);
    imagefill($image, 0, 0, imagecolorallocate($image, $mode === 'jpg' ? 210 : 25, 130, 70));
    if ($mode === 'oriented') {
        ob_start(); imagejpeg($image); $jpeg = ob_get_clean();
        $exif = "Exif\0\0II" . pack('vVv', 42, 8, 1) . pack('vvVv', 274, 3, 1, 6) . "\0\0" . pack('V', 0);
        echo substr($jpeg, 0, 2) . "\xff\xe1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2);
    } elseif ($mode === 'jpg') imagejpeg($image); elseif ($mode === 'webp') imagewebp($image); else imagepng($image);
    imagedestroy($image); exit;
}
if ($mode === 'end') {
    $id = (int) ($argv[2] ?? 0);
    $statement = $conn->prepare('UPDATE activities SET mulai_at=DATE_SUB(NOW(),INTERVAL 2 DAY),selesai_at=DATE_SUB(NOW(),INTERVAL 1 DAY),batas_pendaftaran_at=NULL WHERE id=?');
    $statement->bind_param('i', $id); $statement->execute(); exit;
}
if ($mode === 'fail') { $conn->query('RENAME TABLE user_notifications TO notifications_unavailable'); exit; }
if ($mode === 'restore') { $conn->query('RENAME TABLE notifications_unavailable TO user_notifications'); exit; }
if ($mode === 'many') {
    for ($i = 0; $i < 101; $i++) Notification::record($conn, 3, 'fixture:' . $i, $i === 100 ? '<img src=x onerror=window.injected=1>' : 'Pemberitahuan ' . $i, 'Pesan uji untuk paginasi.', 'volunova-profile.html');
    exit;
}
$notifications = $conn->query('SELECT id,user_id,event_key,title,body,destination,created_at,read_at FROM user_notifications ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$photos = $conn->query('SELECT user_id,version,OCTET_LENGTH(image_data) AS bytes FROM user_photos ORDER BY user_id')->fetch_all(MYSQLI_ASSOC);
$users = $conn->query('SELECT id,account_version,verification_status,account_status,session_generation FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC);
echo json_encode(['notifications' => $notifications, 'photos' => $photos, 'users' => $users]);
