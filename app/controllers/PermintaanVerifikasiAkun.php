<?php
/** Menghubungkan permintaan HTTP dengan operasi VerifikasiAkun. */
require_once __DIR__ . '/../models/Domain.php';

function submit_account_verification(mysqli $conn, int $userId, array $data, array $file, $csrf): array
{
    $verifikasiAkun = new VerifikasiAkun($conn);
    if (!validCsrfToken($csrf)) return failure_account_verification('CSRF_INVALID', 'Sesi formulir tidak valid. Muat ulang halaman.', 403);
    $version = is_string($data['version'] ?? null) || is_int($data['version'] ?? null)
        ? filter_var($data['version'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]) : false;
    $token = $data['submission_token'] ?? null;
    if ($version === false || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return failure_account_verification('INVALID_REQUEST', 'Formulir tidak valid. Muat ulang pengajuan.', 422);
    if (($data['confirmed'] ?? null) !== '1') return failure_account_verification('CONFIRMATION_REQUIRED', 'Konfirmasikan bahwa KTM merupakan milik Anda dan datanya terbaca.', 422);
    try {
        $bytes = Profil::normalize($file, 1600);
        return ['ok' => true, 'message' => 'Pengajuan verifikasi dikirim. Tunggu keputusan Admin.', 'status' => 200]
            + $verifikasiAkun->ajukanKtm($userId, $version, $token, $bytes);
    } catch (VerificationRequestException $error) {
        return failure_account_verification($error->reason, $error->getMessage(), $error->getCode());
    } catch (InvalidArgumentException $error) {
        return failure_account_verification('INVALID_KTM', $error->getMessage(), 422);
    } catch (Throwable $error) {
        error_log('Volunova KTM submit: ' . $error->getMessage());
        return failure_account_verification('VERIFICATION_FAILED', 'Pengajuan belum dapat disimpan. Silakan coba lagi.', 500);
    }
}

function failure_account_verification(string $code, string $message, int $status): array
{
    return ['ok' => false, 'code' => $code, 'message' => $message, 'status' => $status];
}
