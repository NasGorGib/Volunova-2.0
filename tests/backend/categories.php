<?php
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database=getenv('VOLUNOVA_DB_NAME')?:''; $guard=getenv('VOLUNOVA_TEST_RUN_TOKEN')?:'';
if (!preg_match('/^volunova_test_organizer_categories_[a-z0-9_]+$/',$database)||strlen($guard)<16) exit(1);
$conn=new mysqli(getenv('VOLUNOVA_DB_HOST')?:'127.0.0.1',getenv('VOLUNOVA_DB_USER')?:'root',getenv('VOLUNOVA_DB_PASSWORD')?:'',$database,(int)(getenv('VOLUNOVA_DB_PORT')?:3306));
$conn->set_charset('utf8mb4');$conn->query("SET time_zone='+07:00'");date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard,$conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode=$argv[1]??'inspect';
if ($mode==='legacy') { $conn->query('ALTER TABLE activities DROP INDEX idx_activity_category,DROP COLUMN category'); exit; }
if ($mode==='configure') {
    $hash=password_hash('Valid123!',PASSWORD_DEFAULT);
    foreach ([5=>['adminone01','admin'],6=>['volunteer06','volunteer'],7=>['volunteer07','volunteer']] as $id=>[$name,$role]) {
        $email=$name.'@example.test';$st=$conn->prepare('INSERT INTO users (id,nama,email,password,role) VALUES (?,?,?,?,?)');$st->bind_param('issss',$id,$name,$email,$hash,$role);$st->execute();
    }
    $conn->query("INSERT INTO profiles (user_id,nama_lengkap,nim,universitas,jurusan,telepon,domisili) VALUES
        (3,'Budi Santoso','103012400003','Telkom University','Informatika','081234567890','Bandung'),
        (7,'Nadia Uji','103012400007','Telkom University','Informatika','081234567891','Band%')");
    foreach ([10=>'education',11=>'environment',12=>'health',13=>'community',14=>'humanitarian',15=>'health',16=>'health'] as $id=>$category) {
        $owner=$id===13?null:1;$title='Riwayat '.$id;
        $st=$conn->prepare("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,selesai_at,kuota,status,publication_status,category)
            VALUES (?,?,'Ringkasan','Deskripsi','orgone01',?,'Bandung',DATE_SUB(NOW(),INTERVAL 3 DAY),DATE_SUB(NOW(),INTERVAL 2 DAY),30,'active','approved',?)");
        $st->bind_param('isis',$id,$title,$owner,$category);$st->execute();
    }
    $conn->query('UPDATE activities SET mulai_at=DATE_ADD(NOW(),INTERVAL 5 DAY),selesai_at=NULL WHERE id=14');
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status,attendance_status,attendance_recorded_by,attendance_recorded_at) VALUES
        (10,3,'accepted','present',1,NOW()),(11,3,'accepted','unmarked',NULL,NULL),(12,7,'accepted','present',1,NOW()),
        (13,3,'accepted','present',NULL,NOW()),(14,3,'accepted','present',1,NOW()),(15,3,'pending','present',1,NOW()),(16,3,'rejected','present',1,NOW())");
    foreach ([
        20=>['environment','Bandung',10],21=>['education','Bandung Utara',20],22=>['education','Jakarta',5],23=>['health','Jakarta',1],
        24=>[null,'Bandung',2],25=>['education','Bandung',1],26=>['education','Bandung',1],27=>['education','Bandung',1],
        28=>['education','Bandung',1],29=>['education','Bandung',1],30=>['education','Bandung',1],31=>['education','Bandung',1],
        32=>['education','Bandung',1],33=>['education','Bandung',1],34=>['education','Bandung',1],35=>['education','Bandung',1],
        36=>['education','Bandung',1],37=>['environment','BandX',1],38=>['other','Band% Utara',1],39=>['education','Bandung',30],
    ] as $id=>[$category,$location,$days]) {
        $title=$id===38?'<svg onload=window.pwned=1>':'Pilihan '.$id;
        $st=$conn->prepare("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,selesai_at,kuota,status,publication_status,category)
            VALUES (?,?,'Ringkasan','Deskripsi','orgone01',1,?,DATE_ADD(DATE_ADD(CURDATE(),INTERVAL ? DAY),INTERVAL 8 HOUR),NULL,10,'active','approved',?)");
        $st->bind_param('issis',$id,$title,$location,$days,$category);$st->execute();
    }
    $conn->query("UPDATE activities SET kuota=1 WHERE id=25");
    $conn->query("UPDATE activities SET batas_pendaftaran_at=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE id=26");
    $conn->query("UPDATE activities SET status='draft',publication_status='draft' WHERE id=27");
    $conn->query("UPDATE activities SET status='draft',publication_status='pending' WHERE id=28");
    $conn->query("UPDATE activities SET publication_status='rejected' WHERE id=29");
    $conn->query("UPDATE activities SET deleted_at=NOW(),deleted_by=1 WHERE id=30");
    $conn->query("UPDATE activities SET mulai_at=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE id=31");
    $conn->query("UPDATE activities SET status='completed' WHERE id=32");
    $conn->query("UPDATE activities SET batas_pendaftaran_at=NOW() WHERE id=36");
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES (25,7,'pending'),(33,3,'pending'),(34,3,'rejected'),(35,3,'accepted')");
    exit;
}
if ($mode==='bulk') {
    for($id=100;$id<120;$id++)$conn->query("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,kuota,status,publication_status,category)
        VALUES ($id,'Tambahan $id','Ringkasan','Deskripsi','orgone01',1,'Jakarta',DATE_ADD(NOW(),INTERVAL 60 DAY),10,'active','approved','other')");exit;
}
if ($mode==='fill') { $conn->query('UPDATE activities SET kuota=1 WHERE id=39');$conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES (39,7,'pending')");exit; }
if ($mode==='correct-history') {
    require __DIR__.'/../../app/models/Activity.php';require __DIR__.'/../../app/models/ActivityAttendance.php';
    $id=(int)$conn->query('SELECT id FROM activity_registrations WHERE activity_id=10 AND user_id=3')->fetch_assoc()['id'];
    (new ActivityAttendance($conn))->record(1,10,$id,0,'absent');exit;
}
if ($mode==='fail-read') { $conn->query('RENAME TABLE profiles TO profiles_unavailable');exit; }
if ($mode==='restore-read') { $conn->query('RENAME TABLE profiles_unavailable TO profiles');exit; }
if ($mode==='close-all') { $conn->query("UPDATE activities SET publication_status='rejected'");exit; }
$snapshot=[];
foreach(['users','profiles','activities','activity_registrations','activity_attendance_changes','participation_awards','activity_management_changes'] as $table) {
    $key=$table==='profiles'?'user_id':'id';$snapshot[$table]=$conn->query("SELECT * FROM $table ORDER BY $key")->fetch_all(MYSQLI_ASSOC);
}
echo json_encode($snapshot);
