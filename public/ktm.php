<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/models/AccountVerificationRequest.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { header('Allow: GET'); out(false, 'Metode permintaan tidak didukung.', [], 405); }
$account = requireAccountRole($conn);
$id = is_string($_GET['id'] ?? null) ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
if ($id === false) { http_response_code(404); exit; }
try {
    $bytes = (new AccountVerificationRequest($conn))->image((int) $account['id'], $account['role'], $id);
} catch (Throwable $error) {
    error_log('Volunova KTM image: ' . $error->getMessage());
    http_response_code(500); exit;
}
if ($bytes === null) { http_response_code(404); exit; }
header('Content-Type: image/png');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: no-referrer');
header('Content-Disposition: inline; filename="ktm.png"');
header('Content-Length: ' . strlen($bytes));
echo $bytes;
