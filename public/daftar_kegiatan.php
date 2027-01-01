<?php
require_once __DIR__ . '/../app/controllers/PermintaanPendaftaranKegiatan.php';
// Titik masuk rute: pendaftaran kegiatan
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/models/Domain.php';
require __DIR__ . '/../app/support/csrf.php';
require_once __DIR__ . '/../app/models/Domain.php';
require_once __DIR__ . '/../app/support/auth.php';

requireAccountRole($conn, Akun::ROLE_VOLUNTEER);

$isJson = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$data = $isJson ? input() : $_POST;
register_activity_registration($conn, $_SERVER['REQUEST_METHOD'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null));
