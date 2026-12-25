<?php
if (PHP_SAPI !== 'cli') exit(1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_ktm_[a-z0-9_]+$/D', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone='+07:00'");
date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([[5,'adminone01','admin'],[6,'admintwo02','admin'],[7,'volunteertwo07','volunteer']] as [$id,$name,$role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users(id,nama,email,password,role) VALUES(?,?,?,?,?)');
        $statement->bind_param('issss', $id, $name, $email, $hash, $role); $statement->execute();
    }
    $conn->query("INSERT INTO profiles(user_id,nama_lengkap,nim,universitas,jurusan,telepon,domisili) VALUES
        (1,'Organizer Uji','990000000001','Universitas Contoh','Informatika','080000000001','Bandung'),
        (3,'Volunteer Uji','990000000003','Universitas Contoh','Informatika','080000000003','Bandung'),
        (7,'Volunteer Kedua','990000000007','Universitas Contoh','Informatika','080000000007','Bandung')");
    $conn->query("UPDATE users SET verification_status='verified',verified_at=NOW(),verified_by=5,account_version=2 WHERE id IN (1,3,5)");
    $conn->query("DELETE FROM schema_migrations WHERE name='014_ktm_verification'");
    exit;
}
if (in_array($mode, ['png','jpg','webp','wide'], true)) {
    $image = imagecreatetruecolor($mode === 'wide' ? 4097 : 1200, 800);
    imagefill($image,0,0,imagecolorallocate($image,245,250,245));
    $color = imagecolorallocate($image,20,80,45);
    foreach (['KTM UJI - DATA SINTETIS','Volunteer Uji','990000000003','Universitas Contoh'] as $i => $text) imagestring($image,5,40,40+$i*60,$text,$color);
    if ($mode === 'jpg') imagejpeg($image); elseif ($mode === 'webp') imagewebp($image); else imagepng($image);
    imagedestroy($image); exit;
}
if (in_array($mode, ['fail-audit','fail-notification'], true)) {
    $table = $mode === 'fail-audit' ? 'account_verification_changes' : 'user_notifications';
    $conn->query("CREATE TRIGGER ktm_test_failure BEFORE INSERT ON $table FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Test storage unavailable'"); exit;
}
if ($mode === 'restore') { $conn->query('DROP TRIGGER ktm_test_failure'); exit; }
if ($mode === 'worker') {
    require __DIR__ . '/../../app/support/csrf.php';
    require __DIR__ . '/../../app/models/AdminAccountManagement.php';
    require __DIR__ . '/../../app/controllers/AdminAccountController.php';
    $_SESSION = ['csrf_token' => $guard];
    echo json_encode((new AdminAccountController(new AdminAccountManagement($conn)))->change((int) $argv[2], json_decode($argv[3], true), $guard)); exit;
}
if ($mode === 'protected') {
    $result = [];
    foreach (['profiles','activities','activity_registrations','activity_attendance_changes','participation_awards','activity_management_changes','user_photos'] as $table) {
        $result[$table] = hash('sha256', serialize($conn->query("SELECT * FROM $table ORDER BY 1")->fetch_all(MYSQLI_ASSOC)));
    }
    $result['identities'] = hash('sha256', serialize($conn->query('SELECT id,nama,email,password,role,created_at,account_status,session_generation FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC)));
    echo json_encode($result); exit;
}
echo json_encode([
    'users' => $conn->query('SELECT id,verification_status,verified_at,verified_by,account_version,account_status,session_generation FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'requests' => $conn->query('SELECT id,user_id,status,OCTET_LENGTH(image_data) AS bytes,reviewed_by,reason,created_at,resolved_at FROM account_verification_requests ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'resets' => $conn->query('SELECT * FROM account_verification_policy_resets ORDER BY user_id')->fetch_all(MYSQLI_ASSOC),
    'audit' => $conn->query('SELECT * FROM account_verification_changes ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'notifications' => $conn->query('SELECT id,user_id,event_key,title,body,destination,read_at FROM user_notifications ORDER BY id')->fetch_all(MYSQLI_ASSOC),
]);
