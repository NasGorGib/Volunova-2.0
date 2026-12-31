<?php
require_once __DIR__ . '/../app/controllers/PermintaanKatalogKegiatan.php';
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/models/Domain.php';
require_once __DIR__ . '/../app/support/auth.php';

$account = requireAccountRole($conn);
if ($account['role'] !== Akun::ROLE_VOLUNTEER) {
    out(false, 'Beranda ini hanya tersedia untuk akun Volunteer.', ['code' => 'ROLE_FORBIDDEN'], 403);
}
handle_volunteer_home($conn, $_SERVER['REQUEST_METHOD'], (int) $account['id']);
