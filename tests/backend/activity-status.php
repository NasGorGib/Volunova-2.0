<?php
if (PHP_SAPI !== 'cli') exit(1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = getenv('VOLUNOVA_DB_NAME') ?: '';
$guard = getenv('VOLUNOVA_TEST_RUN_TOKEN') ?: '';
if (!preg_match('/^volunova_test_organizer_status_[a-z0-9_]+$/D', $database) || strlen($guard) < 16) exit(1);
$conn = new mysqli(getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1', getenv('VOLUNOVA_DB_USER') ?: 'root', getenv('VOLUNOVA_DB_PASSWORD') ?: '', $database, (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306));
$conn->set_charset('utf8mb4'); $conn->query("SET time_zone='+07:00'");
date_default_timezone_set('Asia/Jakarta');
if (!hash_equals($guard, $conn->query('SELECT token FROM test_run_guard')->fetch_assoc()['token'])) exit(1);
require_once __DIR__ . '/../../app/models/Activity.php';
require_once __DIR__ . '/../../app/models/ActivityPublication.php';
require_once __DIR__ . '/../../app/models/ActivityMonitoring.php';
require_once __DIR__ . '/../../app/models/OrganizerHome.php';
require_once __DIR__ . '/../../app/models/AdminDashboard.php';
require_once __DIR__ . '/../../app/models/AdminUserDirectory.php';
$mode = $argv[1] ?? '';
function statusSnapshot(mysqli $conn): string {
    $rows = [];
    foreach ($conn->query('SHOW TABLES')->fetch_all(MYSQLI_NUM) as [$table]) {
        if (!preg_match('/^[a-z0-9_]+$/D', $table)) throw new RuntimeException('Unexpected test table.');
        $rows[$table] = $conn->query("SELECT * FROM `$table` ORDER BY 1")->fetch_all(MYSQLI_ASSOC);
    }
    return hash('sha256', serialize($rows));
}
if ($mode === 'configure') {
    $hash = password_hash('Valid123!', PASSWORD_DEFAULT);
    $conn->query("UPDATE activities SET deleted_at=NOW() WHERE id IN (1,2)");
    $statement = $conn->prepare("INSERT INTO users(id,nama,email,password,role) VALUES(5,'adminone01','admin@example.test',?,'admin')");
    $statement->bind_param('s', $hash); $statement->execute();
    foreach ([10=>['active','approved'],11=>['active','approved'],12=>['active','approved'],13=>['active','approved'],14=>['draft','draft'],15=>['draft','pending'],16=>['draft','rejected'],17=>['completed','approved'],18=>['active','approved'],19=>['active','approved'],20=>['active','approved']] as $id=>[$status,$publication]) {
        $owner = $id===20 ? null : ($id===19 ? 2 : 1);
        $title = 'Status uji ' . $id;
        $statement = $conn->prepare("INSERT INTO activities(id,judul,ringkas,deskripsi,organizer,organizer_id,lokasi,mulai_at,selesai_at,kuota,status,publication_status)
            VALUES(?,?,'Ringkasan uji','Deskripsi uji','orgone01',?,'Bandung','2031-01-01 11:00:00','2031-01-01 12:00:00',5,?,?)");
        $statement->bind_param('isiss', $id, $title, $owner, $status, $publication); $statement->execute();
    }
    $conn->query("UPDATE activities SET mulai_at='2031-01-01 13:00:00',selesai_at='2031-01-01 14:00:00' WHERE id IN(10,17)");
    $conn->query("UPDATE activities SET selesai_at='2031-01-01 12:10:00' WHERE id=11");
    $conn->query("UPDATE activities SET mulai_at='2031-01-01 12:00:00',selesai_at=NULL WHERE id=13");
    $conn->query('UPDATE activities SET deleted_at=NOW() WHERE id=18');
    exit;
}
if ($mode === 'boundary') {
    $before = statusSnapshot($conn);
    $monitoring = new ActivityMonitoring($conn); $activity = new Activity($conn);
    foreach (['2031-01-01 11:59:59','2031-01-01 12:00:00','2031-01-01 12:00:01'] as $index => $time) {
        $conn->query("SET timestamp=UNIX_TIMESTAMP('$time')");
        $list = $monitoring->read([]);
        $byId = array_column($list['activities'], null, 'id');
        assert($byId[10]['status'] === 'active'); assert($byId[11]['status'] === 'active');
        assert($byId[12]['status'] === ($index===0 ? 'active' : 'completed'));
        assert($byId[13]['status'] === ($index===0 ? 'active' : 'completed'));
        foreach ([14,15,16] as $id) assert($byId[$id]['status'] === 'draft');
        assert($byId[17]['status'] === 'completed'); assert(!isset($byId[18]));
        foreach (['active','completed','draft'] as $status) {
            $filtered = $monitoring->read(['status'=>$status]);
            assert($filtered['total'] === $list['stats'][$status]);
            assert(count(array_filter($filtered['activities'], static fn ($row) => $row['status'] !== $status)) === 0);
        }
        $public = array_column($activity->allForUser(3), 'id');
        assert(in_array(11, $public, true)); assert(in_array(12, $public, true) === ($index===0));
        assert(in_array(13, $public, true) === ($index===0));
        assert($activity->findForUser(12,3)['status'] === ($index===0 ? 'active' : 'completed'));
        assert($activity->findForOrganizer(12,1)['status'] === ($index===0 ? 'active' : 'completed'));
        $home = $activity->homePreviewForUser(3); assert(array_column($home['activities'],'id') === ($index===0 ? [13,10] : [10]));
        $org = (new OrganizerHome($conn))->read(1,'approved');
        foreach ($org['activities'] as $row) if ($row['id']===12) assert($row['jadwal_label'] === ($index===0 ? 'Sedang berlangsung' : 'Selesai'));
        $admin = (new AdminDashboard($conn))->read([]);
        assert($admin['stats']['active'] === $list['stats']['active']); assert($admin['stats']['completed'] === $list['stats']['completed']);
        $directory = (new AdminUserDirectory($conn))->read(['id'=>'1']);
        assert($directory['summary']['activities']['completed'] === ($index===0 ? 1 : 3));
        assert(statusSnapshot($conn) === $before);
    }
    echo json_encode(['passed'=>3,'checks'=>['Before, exactly at, and after end/no-end fallback agree across counts, filters and statuses',
        'Draft/pending/rejected/deleted/other-owner/legacy-completed guards remain consistent; ongoing activities stay discoverable',
        'Public list/home exclude ended events while history detail remains accessible; all fourteen tables remain unchanged']]); exit;
}
if ($mode === 'http') {
    // Real-time fixtures for cross-page browser checks; original timestamps are not used outside this test DB.
    $conn->query("UPDATE activities SET mulai_at=DATE_SUB(NOW(),INTERVAL 1 DAY),selesai_at=DATE_SUB(NOW(),INTERVAL 1 HOUR) WHERE id>=10");
    $conn->query("UPDATE activities SET mulai_at=DATE_ADD(NOW(),INTERVAL 1 DAY),selesai_at=DATE_ADD(NOW(),INTERVAL 2 DAY) WHERE id IN(10,17)");
    $conn->query("UPDATE activities SET selesai_at=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE id=11");
    $conn->query('UPDATE activities SET selesai_at=NULL WHERE id=13'); exit;
}
if ($mode === 'inspect') { echo statusSnapshot($conn); exit; }
throw new RuntimeException('Unknown test mode.');
