<?php
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/support/csrf.php';
require_once __DIR__ . '/../app/models/ProfilePhoto.php';
require_once __DIR__ . '/../app/controllers/ProfilePhotoController.php';

$account = requireAccountRole($conn);
$method = $_SERVER['REQUEST_METHOD'];
$photo = new ProfilePhoto($conn);
if ($method === 'GET') {
    $bytes = $photo->image((int) $account['id']);
    if ($bytes === null) { http_response_code(404); exit; }
    header('Content-Type: image/png');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="foto-profil.png"');
    header('Content-Length: ' . strlen($bytes));
    echo $bytes; exit;
}
if ($method !== 'POST') {
    header('Allow: GET, POST'); out(false, 'Metode permintaan tidak didukung.', [], 405);
}
$json = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$result = (new ProfilePhotoController($photo))->upload((int) $account['id'], $_FILES['photo'] ?? [], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null));
$status = $result['status']; unset($result['status']);
if ($json) out($result['ok'], $result['message'], $result, $status);
if ($result['ok']) { header('Location: volunova-profile.html', true, 303); exit; }
http_response_code($status); header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Foto belum tersimpan | Volunova</title><h1>Foto belum tersimpan</h1><p>' . htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8') . '</p><a href="volunova-profile.html">Kembali ke profil</a></html>';
