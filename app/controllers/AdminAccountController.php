<?php
class AdminAccountController
{
    private AdminAccountManagement $management;
    public function __construct(AdminAccountManagement $management) { $this->management = $management; }

    public function change(int $adminId, array $data, $csrf): array
    {
        if (!validCsrfToken($csrf)) return $this->failure('CSRF_INVALID', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 403);
        if (($data['confirmed'] ?? null) !== '1') return $this->failure('CONFIRMATION_REQUIRED', 'Centang konfirmasi tindakan untuk akun ini.', 422);
        $id = $this->integer($data['user_id'] ?? null, 1);
        $version = $this->integer($data['version'] ?? null, 0);
        $action = $data['action'] ?? null;
        $token = $data['operation_token'] ?? null;
        $requestId = array_key_exists('request_id', $data) ? $this->integer($data['request_id'], 1) : null;
        if ($id === false || $version === false || $requestId === false || !in_array($action, ['activate','deactivate','verify','unverify','reject_verification'], true)
            || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return $this->failure('INVALID_ACTION', 'Data tindakan tidak valid. Buka kembali detail pengguna.', 422);
        }
        $reason = $data['reason'] ?? '';
        if (!is_string($reason) || preg_match('//u', $reason) !== 1 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $reason)) {
            return $this->failure('INVALID_REASON', 'Alasan harus berupa teks yang valid.', 422);
        }
        $reason = trim($reason);
        if (preg_match_all('/./us', $reason) > 1000 || (in_array($action, ['deactivate','unverify','reject_verification'], true) && $reason === '')) {
            return $this->failure('INVALID_REASON', 'Alasan nonaktivasi, pencabutan verifikasi, atau penolakan wajib diisi; maksimal 1000 karakter.', 422);
        }
        try {
            return ['ok' => true, 'message' => 'Tindakan telah diproses. Status terbaru tersedia pada detail pengguna.', 'status' => 200]
                + $this->management->change($adminId, $id, $version, $action, $reason === '' ? null : $reason, $token, $requestId);
        } catch (AdminAccountException $error) {
            return $this->failure($error->reason, $error->getMessage(), $error->getCode());
        } catch (Throwable $error) {
            error_log('Volunova account management: ' . $error->getMessage());
            return $this->failure('ACCOUNT_CHANGE_FAILED', 'Perubahan akun belum dapat disimpan. Silakan coba lagi.', 500);
        }
    }

    private function integer($value, int $min)
    {
        return is_string($value) || is_int($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 4294967295]]) : false;
    }
    private function failure(string $code, string $message, int $status): array
    {
        return ['ok' => false, 'code' => $code, 'message' => $message, 'status' => $status];
    }
}
