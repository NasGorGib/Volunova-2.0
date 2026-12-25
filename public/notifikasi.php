<?php
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/support/csrf.php';
require_once __DIR__ . '/../app/support/view.php';
require_once __DIR__ . '/../app/models/Notification.php';
require_once __DIR__ . '/../app/controllers/NotificationController.php';

$json = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
    || str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
if (!$json && !isset($_SESSION['user_id'])) { header('Location: volunova-login.html', true, 303); exit; }
$account = requireAccountRole($conn);
$notifications = new Notification($conn);
$controller = new NotificationController($notifications);
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST'); out(false, 'Metode permintaan tidak didukung.', [], 405);
}
if ($method === 'POST') {
    $data = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') ? input() : $_POST;
    $result = $controller->markRead((int) $account['id'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null));
    $status = $result['status']; unset($result['status']);
    if (!$result['ok'] || $json) { unset($result['destination']); out($result['ok'], $result['message'], $result, $status); }
    header('Location: ' . $result['destination'], true, 303); exit;
}
$feed = $controller->read((int) $account['id'], $_GET);
$status = $feed['status']; unset($feed['status']);
if (!$feed['ok'] || $json) out($feed['ok'], $feed['message'], $feed, $status);
header('Content-Type: text/html; charset=utf-8');
$activeVolunteerPage = $activeOrganizerPage = $activeAdminPage = 'notifications';
require __DIR__ . '/../app/views/notifications.php';
