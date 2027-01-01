<?php
// Kata sandi dibaca dari stdin agar tidak muncul pada argumen atau riwayat baris perintah.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$options = getopt('', ['username:', 'email:', 'password-stdin']);
if (!isset($options['username'], $options['email']) || !array_key_exists('password-stdin', $options)) {
    fwrite(STDERR, "Gunakan scripts/create-admin.ps1 untuk membuat akun Admin melalui prompt aman.\n");
    exit(1);
}
$username = is_string($options['username']) ? trim($options['username']) : '';
$email = is_string($options['email']) ? trim($options['email']) : '';
$password = rtrim(stream_get_contents(STDIN), "\r\n");
if (!preg_match('/^[A-Za-z0-9_]{6,30}$/D', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    fwrite(STDERR, "Username 6–30 karakter huruf/angka/underscore dan email valid wajib diberikan.\n"); exit(1);
}
if (strlen($password) < 8 || strlen($password) > 72 || preg_match('/\s/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[^A-Za-z0-9\s]/', $password)) {
    fwrite(STDERR, "Kata sandi 8–72 byte, tanpa spasi, dengan huruf kapital dan karakter spesial.\n"); exit(1);
}
if (!extension_loaded('mysqli')) { fwrite(STDERR, "Ekstensi mysqli belum aktif. Gunakan PHP Laragon.\n"); exit(1); }
require __DIR__ . '/../config/bootstrap.php';
try {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    unset($password);
    $statement = $conn->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'admin')");
    $statement->bind_param('sss', $username, $email, $hash);
    $statement->execute();
    echo "Akun Admin baru berhasil dibuat. Silakan masuk melalui halaman login Volunova.\n";
} catch (mysqli_sql_exception $error) {
    fwrite(STDERR, $error->getCode() === 1062 ? "Username/email sudah digunakan. Akun lama tidak diubah.\n" : "Pembuatan Admin gagal. Pastikan migrasi terbaru sudah dijalankan.\n");
    exit(1);
}
