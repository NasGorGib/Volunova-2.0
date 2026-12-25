<?php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: ''; $guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_homepage_[a-z0-9_]+$/D', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone = '+07:00'");
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([5=>['adminone01','admin'],6=>['emptyorg06','organizer'],7=>['volunteer07','volunteer'],8=>['volunteer08','volunteer']] as $id=>[$name,$role]) {
        $email=$name.'@example.test'; $st=$conn->prepare('INSERT INTO users(id,nama,email,password,role) VALUES(?,?,?,?,?)');
        $st->bind_param('issss',$id,$name,$email,$hash,$role);$st->execute();
    }
    foreach ([10=>'draft',11=>'pending',12=>'approved',13=>'rejected',14=>'draft',15=>'pending',16=>'approved',17=>'rejected',18=>'draft',19=>'pending',20=>'approved'] as $id=>$publication) {
        $title=$id===20?'Kegiatan <img src=x onerror=window.injected=1>':'Kegiatan milik akun '.$id;
        $status=$publication==='approved'?'active':'draft';
        $st=$conn->prepare("INSERT INTO activities(id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,kuota,publication_status,status,category,created_at)
            VALUES(?,?,'Ringkasan kegiatan.','Deskripsi detail.','orgone01',1,'Bandung',DATE_ADD(NOW(),INTERVAL 4 DAY),10,?,?,'environment',IF(?<14,DATE_SUB(NOW(),INTERVAL 10 DAY),NOW()))");
        $st->bind_param('isssi',$id,$title,$publication,$status,$id);$st->execute();
    }
    $conn->query("UPDATE activities SET category=NULL WHERE id=18");
    $conn->query("UPDATE activities SET mulai_at=DATE_SUB(NOW(),INTERVAL 2 DAY) WHERE id=16");
    $conn->query("UPDATE activities SET mulai_at=DATE_SUB(NOW(),INTERVAL 1 HOUR),selesai_at=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE id=19");
    $conn->query("INSERT INTO activities(id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,kuota,publication_status,status)
        VALUES(30,'Other owner','Other','Other','orgtwo02',2,'Bandung',DATE_ADD(NOW(),INTERVAL 1 DAY),10,'pending','draft'),
        (31,'Deleted owner activity','Deleted','Deleted','orgone01',1,'Bandung',DATE_ADD(NOW(),INTERVAL 1 DAY),10,'draft','draft')");
    $conn->query("UPDATE activities SET deleted_at=NOW(),deleted_by=1 WHERE id=31");
    $conn->query("INSERT INTO activity_registrations(activity_id,user_id,status) VALUES
        (20,3,'pending'),(20,7,'accepted'),(20,8,'rejected'),(19,3,'accepted'),(19,7,'accepted'),(19,8,'pending'),(16,3,'rejected')");
    exit;
}
if ($mode==='empty') { $conn->query('UPDATE activities SET deleted_at=NOW(),deleted_by=1 WHERE organizer_id=1');exit; }
if ($mode==='inactive') { $conn->query("UPDATE users SET account_status='inactive',session_generation=session_generation+1 WHERE id=6");exit; }
$snapshot=[];
foreach (['users','profiles','activities','activity_registrations','activity_attendance_changes','participation_awards','activity_management_changes','account_status_changes','account_verification_changes','user_notifications','user_photos'] as $table) {
    $key=in_array($table,['profiles','user_photos'],true)?'user_id':'id';
    $snapshot[$table]=$conn->query("SELECT * FROM $table ORDER BY $key")->fetch_all(MYSQLI_ASSOC);
}
echo json_encode($snapshot);
