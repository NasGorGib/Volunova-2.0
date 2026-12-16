<?php
// Every mutation is limited to the token-owned disposable database for this run.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_attendance_[a-z0-9_]+$/', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
require __DIR__ . '/../../app/models/Activity.php';
require __DIR__ . '/../../app/models/ActivityAttendance.php';
require __DIR__ . '/../../app/controllers/AttendanceController.php';
require __DIR__ . '/../../app/support/csrf.php';
$mode = $argv[1] ?? 'inspect';
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    foreach ([11 => ['orgone01', 'organizer'], 12 => ['orgtwo02', 'organizer'], 13 => ['adminone01', 'admin'], 14 => ['norole01', null]] as $id => [$name, $role]) {
        $email = $name . '@example.test';
        $statement = $conn->prepare('INSERT INTO users (id, nama, email, password, role) VALUES (?, ?, ?, ?, ?)');
        $statement->bind_param('issss', $id, $name, $email, $hash, $role); $statement->execute();
    }
    $conn->query("UPDATE activities SET organizer_id = 11, organizer = 'orgone01'");
    $conn->query('UPDATE activities SET organizer_id = 12 WHERE id = 7');
    $conn->query('UPDATE activities SET organizer_id = NULL WHERE id = 8');
    $conn->query('UPDATE activities SET kuota = 50 WHERE id = 1');
    $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES
        (1,1,'accepted'),(1,2,'accepted'),(1,3,'accepted'),(1,4,'accepted'),(1,5,'accepted'),(1,6,'accepted'),(1,7,'accepted'),(1,8,'accepted'),
        (1,9,'pending'),(1,10,'rejected'),(3,1,'accepted'),(4,1,'accepted'),(5,1,'accepted'),(6,1,'accepted'),(7,1,'accepted'),(8,1,'accepted'),
        (10,1,'accepted'),(11,1,'accepted'),(12,1,'accepted'),(13,1,'accepted')");
    $conn->query("UPDATE activities SET mulai_at = DATE_SUB(NOW(),INTERVAL 2 DAY), selesai_at = DATE_SUB(NOW(),INTERVAL 1 DAY), batas_pendaftaran_at = NULL WHERE id IN (1,3,5,6,7,8,10,11,12)");
    $conn->query('UPDATE activities SET selesai_at = NULL WHERE id = 11');
    $conn->query("UPDATE activities SET publication_status = 'pending' WHERE id = 12");
    $conn->query("UPDATE profiles SET nama_lengkap = '<img src=x onerror=window.injected=true>' WHERE user_id = 8");
    echo 'Attendance fixtures ready.'; exit;
}
if ($mode === 'legacy') {
    $conn->query('DROP TABLE activity_attendance_changes');
    $conn->query('ALTER TABLE activity_registrations DROP FOREIGN KEY fk_attendance_recorder, DROP COLUMN attendance_status, DROP COLUMN attendance_version, DROP COLUMN attendance_recorded_at, DROP COLUMN attendance_recorded_by'); exit;
}
if ($mode === 'bulk') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    for ($id = 30; $id < 53; $id++) {
        $name = 'bulkuser' . $id; $email = $name . '@example.test';
        $statement = $conn->prepare("INSERT INTO users (id,nama,email,password,role) VALUES (?,?,?,?,'volunteer')");
        $statement->bind_param('isss', $id, $name, $email, $hash); $statement->execute();
        $conn->query("INSERT INTO activity_registrations (activity_id,user_id,status) VALUES (1,$id,'accepted')");
    }
    exit;
}
if ($mode === 'fail-audit') {
    $conn->query("CREATE TRIGGER fail_attendance_audit BEFORE INSERT ON activity_attendance_changes FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Simulated audit failure'"); exit;
}
if ($mode === 'restore-audit') { $conn->query('DROP TRIGGER fail_attendance_audit'); exit; }
if ($mode === 'hold-end') {
    $conn->begin_transaction();
    $conn->query('UPDATE activities SET mulai_at = DATE_SUB(NOW(), INTERVAL 1 DAY), selesai_at = DATE_ADD(NOW(), INTERVAL 1 SECOND), batas_pendaftaran_at = NULL WHERE id = 13');
    echo "locked\n"; fflush(STDOUT); usleep(2200000); $conn->commit(); exit;
}
if ($mode === 'worker') {
    $_SESSION = ['csrf_token' => str_repeat('a',64)];
    echo json_encode((new AttendanceController(new ActivityAttendance($conn)))->record((int) $argv[2], json_decode($argv[3],true), $_SESSION['csrf_token'])); exit;
}
if ($mode === 'many-corrections') {
    $id = (int) $conn->query('SELECT id FROM activity_registrations WHERE activity_id = 1 AND user_id = 6')->fetch_assoc()['id'];
    $model = new ActivityAttendance($conn);
    for ($version = 0; $version < 23; $version++) $model->record(11,1,$id,$version,$version % 2 === 0 ? 'present' : 'absent');
    exit;
}
echo json_encode([
    'registrations' => $conn->query('SELECT * FROM activity_registrations ORDER BY id')->fetch_all(MYSQLI_ASSOC),
    'history' => $conn->query('SELECT * FROM activity_attendance_changes ORDER BY id')->fetch_all(MYSQLI_ASSOC)
]);
