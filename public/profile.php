<?php
require_once __DIR__ . '/../app/controllers/PermintaanProfil.php';
// Titik masuk rute: lihat dan simpan profil
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/models/Domain.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/support/csrf.php';

requireAccountRole($conn);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    out(false, 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', ['code' => 'CSRF_INVALID'], 403);
}

handle_profile($conn, $_SERVER['REQUEST_METHOD'], input());
