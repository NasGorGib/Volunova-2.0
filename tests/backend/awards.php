<?php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_attendance_awards_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1',getenv('VOLUNOVA_DB_USER') ?: 'root',getenv('VOLUNOVA_DB_PASSWORD') ?: '',$database,(int)(getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');$conn->query("SET time_zone = '+07:00'");date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard,$conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
require __DIR__ . '/../../app/models/ActivityAttendance.php';
require __DIR__ . '/../../app/controllers/AttendanceController.php';
require __DIR__ . '/../../app/support/csrf.php';
$mode = $argv[1] ?? 'inspect';
if ($mode === 'legacy') {
    $id=(int)$conn->query('SELECT id FROM activity_registrations WHERE activity_id=3 AND user_id=1')->fetch_assoc()['id'];
    (new ActivityAttendance($conn))->record(11,3,$id,0,'present');
    $id=(int)$conn->query('SELECT id FROM activity_registrations WHERE activity_id=11 AND user_id=1')->fetch_assoc()['id'];
    (new ActivityAttendance($conn))->record(11,11,$id,0,'present');
    (new ActivityAttendance($conn))->record(11,11,$id,1,'absent');
    // Reconstruct a real pre-removal XP schema with both active and revoked certificates.
    $conn->query('ALTER TABLE participation_awards ADD COLUMN xp_amount INT UNSIGNED NOT NULL DEFAULT 100, ADD CONSTRAINT chk_award_xp CHECK (xp_amount > 0)');
    $conn->multi_query(file_get_contents(__DIR__ . '/../../database/migrations/007_participation_awards.sql'));
    do { if ($result=$conn->store_result()) $result->free(); } while ($conn->more_results() && $conn->next_result());
    $conn->query("INSERT INTO xp_transactions (award_id,attendance_version,kind,delta,created_at)
        SELECT id,1,'award',100,issued_at FROM participation_awards");
    $conn->query("INSERT INTO xp_transactions (award_id,attendance_version,kind,delta,created_at)
        SELECT id,2,'revoke',-100,revoked_at FROM participation_awards WHERE status='revoked'");
    exit;
}
if ($mode === 'fail-certificate') {
    $conn->query("CREATE TRIGGER fail_certificate_insert BEFORE INSERT ON participation_awards FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Simulated certificate insert failure'");
    $conn->query("CREATE TRIGGER fail_certificate_update BEFORE UPDATE ON participation_awards FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Simulated certificate update failure'");exit;
}
if ($mode === 'restore-certificate') {$conn->query('DROP TRIGGER fail_certificate_insert');$conn->query('DROP TRIGGER fail_certificate_update');exit;}
if ($mode === 'rename-profile') {$conn->query("UPDATE profiles SET nama_lengkap='Nama Baru Setelah Terbit' WHERE user_id=1");exit;}
if ($mode === 'long-title') {
    $title='Aksi Bersama untuk Lingkungan Berkelanjutan — Relawan, Komunitas Lokal, dan Masyarakat dalam Pemulihan Kawasan Hijau serta Edukasi Pengelolaan Sampah Terpadu di Bandung';
    $statement=$conn->prepare('UPDATE activities SET judul=? WHERE id=10');$statement->bind_param('s',$title);$statement->execute();exit;
}
if ($mode === 'recipient-organizer') {$conn->query("UPDATE users SET role='organizer' WHERE id=7");exit;}
if ($mode === 'worker') {
    $_SESSION=['csrf_token'=>str_repeat('a',64)];
    echo json_encode((new AttendanceController(new ActivityAttendance($conn)))->record(11,json_decode($argv[2],true),$_SESSION['csrf_token']));exit;
}
echo json_encode([
    'registrations'=>$conn->query('SELECT * FROM activity_registrations ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'history'=>$conn->query('SELECT * FROM activity_attendance_changes ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'awards'=>$conn->query('SELECT * FROM participation_awards ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'xp_tables'=>(int)$conn->query("SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='xp_transactions'")->fetch_assoc()['n'],
    'xp_columns'=>(int)$conn->query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='participation_awards' AND COLUMN_NAME='xp_amount'")->fetch_assoc()['n']
]);
