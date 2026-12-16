<?php
// Native GET fallback for the JavaScript-enhanced activity catalogue.
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/support/view.php';
require __DIR__ . '/../app/models/Activity.php';
require __DIR__ . '/../app/controllers/ActivityController.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
if (!isset($_SESSION['user_id'])) {
    header('Location: volunova-login.html', true, 303);
    exit;
}
$account = requireAccountRole($conn);
if ($account['role'] === User::ROLE_ADMIN) {
    header('Location: admin.php', true, 303);
    exit;
}
// This route always renders the catalogue; detail lookup stays on kegiatan.php.
unset($_GET['id']);
$result = (new ActivityController(new Activity($conn)))->read((int) $account['id'], $_GET);
http_response_code($result['status']);
header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/../app/views/activity-list.php';
