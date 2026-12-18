<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/support/view.php';
require __DIR__ . '/../app/models/Activity.php';
require __DIR__ . '/../app/models/ActivityPublication.php';
require __DIR__ . '/../app/models/AdminDashboard.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET'); out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$isJson = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
if (!$isJson && !isset($_SESSION['user_id'])) { header('Location: volunova-login.html', true, 303); exit; }
$account = requireAccountRole($conn, User::ROLE_ADMIN);
try {
    $result = ['ok' => true, 'message' => ''] + (new AdminDashboard($conn))->read($_GET);
    $status = 200;
} catch (PublicationException $error) {
    $result = ['ok' => false, 'message' => $error->getMessage(), 'code' => $error->reason]; $status = $error->getCode();
} catch (Throwable $error) {
    error_log('Volunova admin dashboard: ' . $error->getMessage());
    $result = ['ok' => false, 'message' => 'Dashboard belum dapat dimuat. Silakan coba lagi.', 'code' => 'DASHBOARD_FAILED']; $status = 500;
}
if ($isJson) out($result['ok'], $result['message'], $result, $status);
http_response_code($status); header('Content-Type: text/html; charset=utf-8');
$feedback = $_SESSION['publication_feedback'] ?? null;
$previousReason = $_SESSION['publication_reason'] ?? '';
unset($_SESSION['publication_feedback'], $_SESSION['publication_reason']);
$activeAdminPage = array_key_exists('id', $_GET) || array_key_exists('filter', $_GET) ? 'publication' : 'dashboard';
require __DIR__ . '/../app/views/admin-dashboard.php';
