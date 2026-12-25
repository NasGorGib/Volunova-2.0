<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/models/Activity.php';
require __DIR__ . '/../app/controllers/VolunteerHomeController.php';
require_once __DIR__ . '/../app/support/auth.php';

$account = requireAccountRole($conn);
if ($account['role'] !== User::ROLE_VOLUNTEER) {
    out(false, 'Beranda ini hanya tersedia untuk akun Volunteer.', ['code' => 'ROLE_FORBIDDEN'], 403);
}
(new VolunteerHomeController(new Activity($conn)))->handle($_SERVER['REQUEST_METHOD'], (int) $account['id']);
