<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/support/view.php';
require __DIR__ . '/../app/models/AdminUserDirectory.php';
require __DIR__ . '/../app/controllers/AdminUserController.php';
require __DIR__ . '/../app/models/AdminAccountManagement.php';
require __DIR__ . '/../app/controllers/AdminAccountController.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST'); out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$account = requireAccountRole($conn, User::ROLE_ADMIN);
$isJson = str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$data = $isJson ? input() : $_POST;
$result = (new AdminAccountController(new AdminAccountManagement($conn)))->change((int) $account['id'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null));
$status = $result['status']; unset($result['status']);
if ($isJson) out($result['ok'], $result['message'], $result, $status);
if ($result['ok']) {
    $_SESSION['account_notice'] = $result['message'];
    header('Location: admin-pengguna.php?' . http_build_query(['id' => $result['id']]), true, 303); exit;
}
$actionResult = $result;
$actionValues = $data;
$query = ['id' => $data['user_id'] ?? ''];
$result = (new AdminUserController(new AdminUserDirectory($conn)))->read($query);
http_response_code($status);
header('Content-Type: text/html; charset=utf-8');
header('Referrer-Policy: same-origin');
$activeAdminPage = 'users';
require __DIR__ . '/../app/views/admin-users.php';
