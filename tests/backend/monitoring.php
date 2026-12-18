<?php
// Shares representative fixtures with the Admin directory, still guarded per run.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_adminusers_monitoring_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone = '+07:00'"); date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? '';
if ($mode === 'configure') {
    $conn->query("UPDATE activities SET mulai_at='2026-02-01 00:00:00',selesai_at='2026-02-01 12:00:00',kuota=4 WHERE id=10");
    $conn->query("UPDATE activities SET mulai_at='2026-02-01 23:59:59' WHERE id=11");
    $conn->query("UPDATE activities SET mulai_at='2026-02-02 00:00:00',selesai_at='2026-02-02 12:00:00' WHERE id=12");
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status,attendance_status) VALUES
        (10,4,'pending','unmarked'),(10,7,'accepted','absent'),(10,8,'accepted','unmarked'),(10,9,'rejected','present')");
    $number='VLN-'.str_repeat('C',37);
    $statement=$conn->prepare("INSERT INTO participation_awards (registration_id,user_id,certificate_number,status,source_attendance_version,
        participant_name,activity_title,organizer_name,activity_started_at,activity_ended_at,issued_at,issued_by,updated_at,revoked_at)
        SELECT r.id,7,?,'revoked',0,'Peserta Uji',a.judul,a.organizer,a.mulai_at,a.selesai_at,NOW(),1,NOW(),NOW()
        FROM activity_registrations r JOIN activities a ON a.id=r.activity_id WHERE r.activity_id=10 AND r.user_id=7");
    $statement->bind_param('s',$number); $statement->execute();
    foreach ([19=>['Promo 100%_! Relawan','Tanda!A'],20=>['Promo 100XxA \\ Relawan','TandaXA'],21=>['<svg onload=window.pwned=1>',str_repeat('Z',150)]] as $id=>[$title,$organizer]) {
        $owner=$id===21?null:2;
        $statement=$conn->prepare("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,selesai_at,kuota,status,publication_status)
            VALUES (?,?,'Ringkasan monitor','Deskripsi monitor',?,?,'Bandung','2026-02-03 12:00:00','2026-02-03 16:00:00',5,'active','approved')");
        $statement->bind_param('issi',$id,$title,$organizer,$owner); $statement->execute();
    }
    exit;
}
if ($mode==='bulk') {
    for ($id=100;$id<124;$id++) $conn->query("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,kuota,status,publication_status)
        VALUES ($id,'Monitoring tambahan $id','Ringkasan monitor','Deskripsi monitor','orgone01',1,'Bandung','2028-06-01 08:00:00',10,'draft','draft')");
    exit;
}
if ($mode==='correct') {
    require __DIR__.'/../../app/models/Activity.php';
    require __DIR__.'/../../app/models/ActivityAttendance.php';
    $id=(int)$conn->query('SELECT id FROM activity_registrations WHERE activity_id=10 AND user_id=3')->fetch_assoc()['id'];
    (new ActivityAttendance($conn))->record(1,10,$id,1,'absent'); exit;
}
if ($mode==='fail-read') { $conn->query('RENAME TABLE participation_awards TO awards_unavailable'); exit; }
if ($mode==='restore-read') { $conn->query('RENAME TABLE awards_unavailable TO participation_awards'); exit; }
if ($mode==='only-deleted') { $conn->query('UPDATE activities SET deleted_at=NOW(),deleted_by=1'); exit; }
if ($mode==='sql-mode') {
    require __DIR__.'/../../app/models/ActivityMonitoring.php';
    $conn->query("SET SESSION sql_mode='NO_BACKSLASH_ESCAPES,STRICT_TRANS_TABLES'");
    echo json_encode(array_column((new ActivityMonitoring($conn))->read(['q'=>'%'])['activities'],'id')); exit;
}
throw new RuntimeException('Unknown monitoring fixture mode.');
