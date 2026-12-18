<?php
if (PHP_SAPI !== 'cli') {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
 
function out($ok, $message, $extra = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit(PHP_SAPI === 'cli' && !$ok ? 1 : 0);
}
 
$DEBUG = getenv('VOLUNOVA_DEBUG') === '1';
 
// Pengaturan koneksi: sesuaikan dengan MySQL Anda
$DB_HOST = getenv('VOLUNOVA_DB_HOST') ?: '127.0.0.1';
$DB_USER = getenv('VOLUNOVA_DB_USER') ?: 'root';
$DB_PASS = getenv('VOLUNOVA_DB_PASSWORD') !== false ? getenv('VOLUNOVA_DB_PASSWORD') : '';
$DB_NAME = getenv('VOLUNOVA_DB_NAME') ?: 'volunova';
$DB_PORT = (int) (getenv('VOLUNOVA_DB_PORT') ?: 3306);
date_default_timezone_set('Asia/Jakarta');
 
try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
} catch (Throwable $e) {
    error_log('Volunova database connection: ' . $e->getMessage());
    out(false, 'Tidak dapat terhubung ke database.' . ($DEBUG ? ' [' . $e->getMessage() . ']' : ''), [], 500);
}
 
function input(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
