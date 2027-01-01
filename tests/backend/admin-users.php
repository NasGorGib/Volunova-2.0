<?php
// Setiap perubahan dibatasi pada basis data sementara milik suite ini, dengan kepemilikan yang diperiksa lewat token.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_adminusers_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone = '+07:00'");
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([5 => ['adminone01','admin','admin@example.test'],6 => ['admintwo02','admin','otheradmin@example.test'],
        7 => ['<svg onload=window.pwned=1>','volunteer','literal%_!@example.test'],
        8 => ['literalXname','volunteer','literalx@example.test'],9 => ['literal_name','volunteer','literal9@example.test'],
        10 => ['slashuser10','volunteer','slash\\account@example.test']] as $id => [$name,$role,$email]) {
        $statement = $conn->prepare('INSERT INTO users (id,nama,email,password,role) VALUES (?,?,?,?,?)');
        $statement->bind_param('issss',$id,$name,$email,$hash,$role); $statement->execute();
    }
    $conn->query("UPDATE users SET created_at='2026-01-01 00:00:00'");
    $longEmail = str_repeat('x',87) . '@example.test';
    $statement = $conn->prepare('UPDATE users SET email=? WHERE id=8');
    $statement->bind_param('s',$longEmail); $statement->execute();
    $conn->query("INSERT INTO profiles (user_id,nama_lengkap,nim,universitas,jurusan,telepon,domisili)
        VALUES (3,'Budi Santoso','103012400003','Telkom University','Informatika','081234567890','Bandung')");
    foreach ([10 => ['active','approved',1],11 => ['completed','approved',1],12 => ['active','approved',1],
        13 => ['active','approved',1],14 => ['draft','draft',1],15 => ['draft','pending',1],
        16 => ['draft','rejected',1],17 => ['draft','draft',1],18 => ['active','approved',null]] as $id => [$status,$publication,$owner]) {
        $title = 'Kegiatan direktori ' . $id;
        $statement = $conn->prepare("INSERT INTO activities (id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,selesai_at,kuota,status,publication_status)
            VALUES (?,?,'Ringkasan','Deskripsi','orgone01',?,'Bandung',DATE_SUB(NOW(),INTERVAL 3 DAY),DATE_SUB(NOW(),INTERVAL 2 DAY),10,?,?)");
        $statement->bind_param('isiss',$id,$title,$owner,$status,$publication); $statement->execute();
    }
    $conn->query('UPDATE activities SET selesai_at=NULL WHERE id=11');
    $conn->query('UPDATE activities SET mulai_at=DATE_ADD(NOW(),INTERVAL 2 DAY),selesai_at=DATE_ADD(NOW(),INTERVAL 3 DAY) WHERE id=13');
    $conn->query('UPDATE activities SET deleted_at=NOW(),deleted_by=1 WHERE id=17');
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status,attendance_status,attendance_version) VALUES
        (10,3,'accepted','present',1),(11,3,'accepted','absent',1),(12,3,'accepted','unmarked',0),
        (13,3,'accepted','unmarked',0),(14,3,'pending','unmarked',0),(15,3,'rejected','unmarked',0),
        (18,3,'accepted','present',1),(13,4,'pending','unmarked',0)");
    foreach ([10 => ['active','A'],11 => ['revoked','B']] as $id => [$status,$letter]) {
        $number = 'VLN-' . str_repeat($letter,37);
        $statement = $conn->prepare("INSERT INTO participation_awards (registration_id,user_id,certificate_number,status,source_attendance_version,
            participant_name,activity_title,organizer_name,activity_started_at,activity_ended_at,issued_at,issued_by,updated_at,revoked_at)
            SELECT r.id,3,?,?,1,'Budi Santoso',a.judul,a.organizer,a.mulai_at,a.selesai_at,NOW(),1,NOW(),IF(?='revoked',NOW(),NULL)
            FROM activity_registrations r JOIN activities a ON a.id=r.activity_id WHERE r.activity_id=? AND r.user_id=3");
        $statement->bind_param('sssi',$number,$status,$status,$id); $statement->execute();
    }
    exit;
}
if ($mode === 'bulk') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    for ($id=100;$id<124;$id++) {
        $name='bulkuser'.$id; $email=$name.'@example.test';
        $statement=$conn->prepare("INSERT INTO users (id,nama,email,password,role,created_at) VALUES (?,?,?,?,'volunteer','2026-01-02 00:00:00')");
        $statement->bind_param('isss',$id,$name,$email,$hash); $statement->execute();
    }
    exit;
}
if ($mode === 'fail-read') { $conn->query('RENAME TABLE profiles TO profiles_unavailable'); exit; }
if ($mode === 'restore-read') { $conn->query('RENAME TABLE profiles_unavailable TO profiles'); exit; }
if ($mode === 'demote-test-admin') { $conn->query("UPDATE users SET role='volunteer' WHERE id=6"); exit; }
if ($mode === 'only-admins') { $conn->query("UPDATE users SET role='admin'"); exit; }
if ($mode === 'sql-mode') {
    require_once __DIR__ . '/../../app/models/Domain.php';
    $conn->query("SET SESSION sql_mode='NO_BACKSLASH_ESCAPES,STRICT_TRANS_TABLES'");
    echo json_encode(array_column((new ManajemenPengguna($conn))->lihatDaftar(['q'=>'%'])['users'],'id')); exit;
}
$snapshot=[];
foreach (['users','profiles','activities','activity_registrations','activity_attendance_changes','participation_awards','activity_management_changes'] as $table) {
    $key=$table==='profiles'?'user_id':'id';
    $snapshot[$table]=hash('sha256',json_encode($conn->query("SELECT * FROM $table ORDER BY $key")->fetch_all(MYSQLI_ASSOC)));
}
echo json_encode($snapshot);
