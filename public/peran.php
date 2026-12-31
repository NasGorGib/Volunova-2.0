<?php
require_once __DIR__ . '/../app/controllers/PermintaanAkun.php';
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/support/csrf.php';
require_once __DIR__ . '/../app/models/Domain.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
if ($method === 'GET' && !isset($_SESSION['user_id'])) {
    header('Location: volunova-login.html', true, 303);
    exit;
}
$account = currentAccount($conn);
$result = null;
$selectedRole = null;
if ($method === 'POST') {
    $isJson = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
    $data = $isJson ? input() : $_POST;
    $selectedRole = Akun::isSelectableRole($data['role'] ?? null) ? $data['role'] : null;
    $result = choose_account_role($conn,
        (int) $account['id'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null)
    );
    if ($isJson) {
        $status = $result['status'];
        unset($result['status']);
        out($result['ok'], $result['message'], $result, $status);
    }
    if (!$result['ok']) {
        http_response_code($result['status']);
    }
}
if (($result && $result['ok']) || ($method === 'GET' && Akun::isValidRole($account['role']))) {
    header('Location: ' . ($account['role'] === Akun::ROLE_ADMIN ? 'admin.php' : 'volunova-home.html'), true, 303);
    exit;
}
header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/../app/views/account-role.php';
