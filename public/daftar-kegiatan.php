<?php
require_once __DIR__ . '/../app/controllers/PermintaanKatalogKegiatan.php';
// Katalog kegiatan tetap dapat dibuka melalui GET biasa saat JavaScript tidak tersedia.
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/support/view.php';
require_once __DIR__ . '/../app/models/Domain.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
if (!isset($_SESSION['user_id'])) {
    header('Location: volunova-login.html', true, 303);
    exit;
}
$account = requireAccountRole($conn);
if ($account['role'] === Akun::ROLE_ADMIN) {
    header('Location: admin.php', true, 303);
    exit;
}
// Rute ini selalu menampilkan katalog. Detail kegiatan dilayani oleh kegiatan.php.
unset($_GET['id']);
$result = read_activity($conn, (int) $account['id'], $_GET);
http_response_code($result['status']);
header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/../app/views/activity-list.php';
