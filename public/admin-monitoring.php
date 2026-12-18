<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/support/view.php';
require __DIR__ . '/../app/models/ActivityMonitoring.php';
require __DIR__ . '/../app/controllers/ActivityMonitoringController.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET'); out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$isJson = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
if (!$isJson && !isset($_SESSION['user_id'])) {
    header('Location: volunova-login.html', true, 303); exit;
}
$account = requireAccountRole($conn, User::ROLE_ADMIN);
$result = (new ActivityMonitoringController(new ActivityMonitoring($conn)))->read($_GET);
$status = $result['status']; unset($result['status']);
if ($isJson) out($result['ok'], $result['message'], $result, $status);
http_response_code($status);
header('Content-Type: text/html; charset=utf-8');
header('Referrer-Policy: same-origin');
$activeAdminPage = 'monitoring';
require __DIR__ . '/../app/views/activity-monitoring.php';
