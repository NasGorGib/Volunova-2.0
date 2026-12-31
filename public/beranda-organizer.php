<?php
require_once __DIR__ . '/../app/controllers/PermintaanKatalogKegiatan.php';
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/models/Domain.php';
$account = requireAccountRole($conn, Akun::ROLE_ORGANIZER);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET'); out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$result = read_organizer_home($conn, (int) $account['id'], $_GET);
$status = $result['status']; unset($result['status']);
out($result['ok'], $result['message'], $result, $status);
