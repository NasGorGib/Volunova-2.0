<?php
require_once __DIR__ . '/../models/Domain.php';

// Periksa izin dari basis data pada setiap permintaan. Abaikan izin yang dikirim oleh klien.
function currentAccount(mysqli $conn): array
{
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if (!$userId) {
        out(false, 'Silakan login terlebih dahulu.', ['code' => 'AUTH_REQUIRED'], 401);
    }
    try {
        $account = (new Akun($conn))->findById($userId);
    } catch (Throwable $error) {
        error_log('Volunova account: ' . $error->getMessage());
        out(false, 'Data akun tidak dapat dimuat. Silakan coba lagi.', ['code' => 'ACCOUNT_LOAD_FAILED'], 500);
    }
    if (!$account) {
        $_SESSION = [];
        out(false, 'Akun tidak ditemukan. Silakan login kembali.', ['code' => 'AUTH_REQUIRED'], 401);
    }
    if ($account['account_status'] !== 'active') {
        $_SESSION = [];
        out(false, 'Akun Anda dinonaktifkan. Hubungi Admin untuk informasi lebih lanjut.', ['code' => 'ACCOUNT_INACTIVE'], 401);
    }
    if ((int) ($_SESSION['session_generation'] ?? 0) !== (int) $account['session_generation']) {
        $_SESSION = [];
        out(false, 'Sesi Anda telah berakhir. Silakan login kembali.', ['code' => 'SESSION_REVOKED'], 401);
    }
    return $account;
}

function requireAccountRole(mysqli $conn, ?string $requiredRole = null): array
{
    $account = currentAccount($conn);
    if (!Akun::isValidRole($account['role'])) {
        out(false, 'Pilih peran akun terlebih dahulu.', ['code' => 'ROLE_REQUIRED'], 403);
    }
    if ($requiredRole !== null && $account['role'] !== $requiredRole) {
        $message = $requiredRole === Akun::ROLE_ADMIN ? 'Fitur ini hanya tersedia untuk akun Admin.'
            : ($requiredRole === Akun::ROLE_ORGANIZER ? 'Fitur ini hanya tersedia untuk akun Organizer.'
            : 'Pendaftaran kegiatan hanya tersedia untuk akun Volunteer.');
        out(false, $message, ['code' => 'ROLE_FORBIDDEN'], 403);
    }
    return $account;
}
