<?php
/** Menghubungkan permintaan HTTP dengan operasi ManajemenPengguna. */
require_once __DIR__ . '/../models/Domain.php';

function change_admin_account(mysqli $conn, int $adminId, array $data, $csrf): array
{
    $manajemenPengguna = new ManajemenPengguna($conn);
    if (!validCsrfToken($csrf)) return failure_admin_account('CSRF_INVALID', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 403);
    if (($data['confirmed'] ?? null) !== '1') return failure_admin_account('CONFIRMATION_REQUIRED', 'Centang konfirmasi tindakan untuk akun ini.', 422);
    $id = integer_admin_account($data['user_id'] ?? null, 1);
    $version = integer_admin_account($data['version'] ?? null, 0);
    $action = $data['action'] ?? null;
    $token = $data['operation_token'] ?? null;
    $requestId = array_key_exists('request_id', $data) ? integer_admin_account($data['request_id'], 1) : null;
    if ($id === false || $version === false || $requestId === false || !in_array($action, ['activate','deactivate','verify','unverify','reject_verification'], true)
        || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        return failure_admin_account('INVALID_ACTION', 'Data tindakan tidak valid. Buka kembali detail pengguna.', 422);
    }
    $reason = $data['reason'] ?? '';
    if (!is_string($reason) || preg_match('//u', $reason) !== 1 || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $reason)) {
        return failure_admin_account('INVALID_REASON', 'Alasan harus berupa teks yang valid.', 422);
    }
    $reason = trim($reason);
    if (preg_match_all('/./us', $reason) > 1000 || (in_array($action, ['deactivate','unverify','reject_verification'], true) && $reason === '')) {
        return failure_admin_account('INVALID_REASON', 'Alasan nonaktivasi, pencabutan verifikasi, atau penolakan wajib diisi; maksimal 1000 karakter.', 422);
    }
    try {
        return ['ok' => true, 'message' => 'Tindakan telah diproses. Status terbaru tersedia pada detail pengguna.', 'status' => 200]
            + match ($action) {
                'activate' => $manajemenPengguna->aktifkan($adminId, $id, $version, $reason === '' ? null : $reason, $token, $requestId),
                'deactivate' => $manajemenPengguna->nonaktifkan($adminId, $id, $version, $reason, $token, $requestId),
                default => $manajemenPengguna->tinjauVerifikasi($adminId, $id, $version, $action, $reason === '' ? null : $reason, $token, $requestId),
            };
    } catch (AdminAccountException $error) {
        return failure_admin_account($error->reason, $error->getMessage(), $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova account management: ' . $error->getMessage());
        return failure_admin_account('ACCOUNT_CHANGE_FAILED', 'Perubahan akun belum dapat disimpan. Silakan coba lagi.', 500);
    }
}

function integer_admin_account($value, int $min)
{
    return is_string($value) || is_int($value)
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 4294967295]]) : false;
}

function failure_admin_account(string $code, string $message, int $status): array
{
    return ['ok' => false, 'code' => $code, 'message' => $message, 'status' => $status];
}

function read_admin_user(mysqli $conn, array $query): array
{
    $manajemenPengguna = new ManajemenPengguna($conn);
    try {
        return ['ok' => true, 'message' => '', 'status' => 200] + (array_key_exists('id', $query) ? $manajemenPengguna->lihatDetail($query) : $manajemenPengguna->lihatDaftar($query));
    } catch (AdminUserDirectoryException $error) {
        return ['ok' => false, 'message' => $error->getMessage(), 'status' => $error->getCode(),
            'code' => $error->getCode() === 404 ? 'USER_NOT_FOUND' : 'INVALID_USER_FILTER'];
    } catch (Throwable $error) {
        error_log('Volunova admin users: ' . $error->getMessage());
        return ['ok' => false, 'message' => 'Data pengguna belum dapat dimuat. Silakan coba lagi.', 'code' => 'USER_DIRECTORY_FAILED', 'status' => 500];
    }
}
