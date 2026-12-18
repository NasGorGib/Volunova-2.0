<?php
// Titik masuk (route): pendaftaran kegiatan
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/models/Profile.php';
require __DIR__ . '/../app/models/Activity.php';
require __DIR__ . '/../app/models/ActivityRegistration.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/controllers/ActivityRegistrationController.php';
require_once __DIR__ . '/../app/support/auth.php';

requireAccountRole($conn, User::ROLE_VOLUNTEER);

$controller = new ActivityRegistrationController(new Profile($conn), new ActivityRegistration($conn), new Activity($conn));
$isJson = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$data = $isJson ? input() : $_POST;
$controller->register($_SERVER['REQUEST_METHOD'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null));
