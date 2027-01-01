<?php
require_once __DIR__ . '/../app/controllers/PermintaanPublikasiKegiatan.php';
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require_once __DIR__ . '/../app/models/Domain.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST'); out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$account = requireAccountRole($conn, Akun::ROLE_ADMIN);
$isJson = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$data = $isJson ? input() : $_POST;
$result = handle_publication($conn, (int) $account['id'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null), true);
if ($isJson) {
    $status = $result['status']; unset($result['status']); out($result['ok'], $result['message'], $result, $status);
}
$_SESSION['publication_feedback'] = ['ok' => $result['ok'], 'message' => $result['message'], 'code' => $result['code'] ?? null];
if (!$result['ok'] && $result['code'] === 'INVALID_REASON') $_SESSION['publication_reason'] = is_string($data['reason'] ?? null) ? substr($data['reason'], 0, 4000) : '';
$id = filter_var($data['activity_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
header('Location: admin.php' . ($id ? '?id=' . $id : ''), true, 303);
