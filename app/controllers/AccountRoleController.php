<?php
class AccountRoleController
{
    private User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function choose(int $userId, array $data, $token): array
    {
        if (!validCsrfToken($token)) {
            return $this->failure('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
        }
        $role = $data['role'] ?? null;
        if (!User::isSelectableRole($role)) {
            return $this->failure('Pilih Volunteer atau Organizer untuk melanjutkan.', 'INVALID_ROLE', 422);
        }
        try {
            $account = $this->user->chooseRole($userId, $role);
            if (!$account) {
                return $this->failure('Akun tidak ditemukan. Silakan login kembali.', 'AUTH_REQUIRED', 401);
            }
            if ($account['role'] !== $role) {
                return $this->failure('Peran akun sudah ditetapkan dan tidak dapat diubah. Lanjutkan ke beranda untuk melihat peran Anda.', 'ROLE_ALREADY_SELECTED', 409);
            }
            // Retrying the same choice after a lost response is safe.
            return ['ok' => true, 'message' => 'Peran akun berhasil disimpan.', 'role' => $account['role'], 'status' => 200];
        } catch (Throwable $error) {
            error_log('Volunova role selection: ' . $error->getMessage());
            return $this->failure('Peran belum dapat disimpan. Silakan coba lagi.', 'ROLE_SAVE_FAILED', 500);
        }
    }

    private function failure(string $message, string $code, int $status): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
    }
}
