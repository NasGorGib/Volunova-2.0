<?php
// Titik masuk (route): lihat dan simpan profil
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/models/User.php';
require __DIR__ . '/../app/models/Profile.php';
require __DIR__ . '/../app/controllers/ProfileController.php';
require_once __DIR__ . '/../app/models/ProfilePhoto.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/support/csrf.php';

requireAccountRole($conn);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    out(false, 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', ['code' => 'CSRF_INVALID'], 403);
}

$controller = new ProfileController(new Profile($conn), new User($conn), new ProfilePhoto($conn));
$controller->handle($_SERVER['REQUEST_METHOD'], input());
