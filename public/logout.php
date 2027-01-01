<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/../app/support/csrf.php';
    if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Sesi formulir tidak valid.']);
        exit;
    }
}
require_once __DIR__ . '/../app/models/Domain.php';
Akun::logout();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: volunova-login.html', true, 303);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => true]);
