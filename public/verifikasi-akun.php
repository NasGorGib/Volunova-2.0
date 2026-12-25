<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/support/view.php';
require __DIR__ . '/../app/models/AccountVerificationRequest.php';
require __DIR__ . '/../app/controllers/AccountVerificationController.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST'); out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$json = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
if (!$json && !isset($_SESSION['user_id'])) { header('Location: volunova-login.html', true, 303); exit; }
$account = requireAccountRole($conn);
if (!User::isSelectableRole($account['role'])) out(false, 'Pengajuan KTM hanya tersedia untuk Volunteer dan Organizer.', ['code' => 'ROLE_FORBIDDEN'], 403);
$requests = new AccountVerificationRequest($conn);
$actionResult = null;
if ($method === 'POST') {
    $actionResult = (new AccountVerificationController($requests))->submit((int) $account['id'], $_POST, $_FILES['ktm'] ?? [], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null));
    $status = $actionResult['status']; unset($actionResult['status']);
    if ($json) out($actionResult['ok'], $actionResult['message'], $actionResult, $status);
    if ($actionResult['ok']) { $_SESSION['verification_notice'] = $actionResult['message']; header('Location: verifikasi-akun.php', true, 303); exit; }
    http_response_code($status);
}
try {
    $verification = $requests->read((int) $account['id']);
} catch (Throwable $error) {
    error_log('Volunova KTM read: ' . $error->getMessage());
    if ($json) out(false, 'Data verifikasi belum dapat dimuat.', ['code' => 'VERIFICATION_LOAD_FAILED'], 500);
    $verification = null; http_response_code(500);
}
if ($json) out(true, '', $verification);
$verificationNotice = $_SESSION['verification_notice'] ?? null;
unset($_SESSION['verification_notice']);
header('Content-Type: text/html; charset=utf-8');
header('Referrer-Policy: same-origin');
require __DIR__ . '/../app/views/account-verification.php';
