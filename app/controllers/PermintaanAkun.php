<?php
/** Menghubungkan permintaan HTTP dengan operasi Akun. */
require_once __DIR__ . '/../models/Domain.php';

function choose_account_role(mysqli $conn, int $userId, array $data, $token): array
{
    $akun = new Akun($conn);
    if (!validCsrfToken($token)) {
        return failure_account_role('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
    }
    $role = $data['role'] ?? null;
    if (!Akun::isSelectableRole($role)) {
        return failure_account_role('Pilih Volunteer atau Organizer untuk melanjutkan.', 'INVALID_ROLE', 422);
    }
    try {
        $account = $akun->pilihPeran($userId, $role);
        if (!$account) {
            return failure_account_role('Akun tidak ditemukan. Silakan login kembali.', 'AUTH_REQUIRED', 401);
        }
        if ($account['role'] !== $role) {
            return failure_account_role('Peran akun sudah ditetapkan dan tidak dapat diubah. Lanjutkan ke beranda untuk melihat peran Anda.', 'ROLE_ALREADY_SELECTED', 409);
        }
        // Pilihan peran yang sama dapat dikirim ulang dengan aman jika respons sebelumnya tidak diterima.
        return ['ok' => true, 'message' => 'Peran akun berhasil disimpan.', 'role' => $account['role'], 'status' => 200];
    } catch (Throwable $error) {
        error_log('Volunova role selection: ' . $error->getMessage());
        return failure_account_role('Peran belum dapat disimpan. Silakan coba lagi.', 'ROLE_SAVE_FAILED', 500);
    }
}

function failure_account_role(string $message, string $code, int $status): array
{
    return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
}
