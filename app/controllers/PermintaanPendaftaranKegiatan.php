<?php
/** Menghubungkan permintaan HTTP dengan operasi PendaftaranKegiatan. */
require_once __DIR__ . '/../models/Domain.php';

function read_activity_history(mysqli $conn, int $userId, array $query): array
{
    $pendaftaranKegiatan = new PendaftaranKegiatan($conn);
    try {
        return ['ok' => true, 'message' => '', 'status' => 200] + $pendaftaranKegiatan->lihatRiwayat($userId, $query);
    } catch (ActivityHistoryException $error) {
        return ['ok' => false, 'message' => $error->getMessage(), 'code' => 'INVALID_HISTORY_FILTER', 'status' => $error->getCode()];
    } catch (Throwable $error) {
        error_log('Volunova activity history: ' . $error->getMessage());
        return ['ok' => false, 'message' => 'Riwayat kegiatan belum dapat dimuat. Silakan coba lagi.', 'code' => 'HISTORY_LOAD_FAILED', 'status' => 500];
    }
}

function register_activity_registration(mysqli $conn, string $method, array $data, $token): void
{
    $pendaftaranKegiatan = new PendaftaranKegiatan($conn);
    if ($method !== 'POST') {
        header('Allow: POST');
        out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
    }
    // 1. Harus sudah login
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        out(false, 'Silakan login terlebih dahulu.', ['code' => 'AUTH_REQUIRED'], 401);
    }
    if (!validCsrfToken($token)) {
        out(false, 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', ['code' => 'CSRF_INVALID'], 403);
    }

    // 2. ID kegiatan harus bilangan bulat >= 1
    $rawId = $data['activity_id'] ?? null;
    $activityId = is_int($rawId) || is_string($rawId)
        ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    if ($activityId === false) {
        out(false, 'Kegiatan tidak valid.', ['code' => 'INVALID_ACTIVITY'], 422);
    }

    // 3. Profil harus sudah lengkap
    if (!(new Profil($conn))->cekKelengkapan((int) $userId)) {
        out(false, 'Profil Anda belum lengkap. Lengkapi profil terlebih dahulu sebelum mendaftar kegiatan.', ['code' => 'PROFILE_INCOMPLETE'], 422);
    }

    try {
        $registration = $pendaftaranKegiatan->daftar((int) $userId, $activityId);
        out(true, 'Pengajuan pendaftaran berhasil dikirim. Menunggu verifikasi Organizer.', [
            'registration' => $registration,
            'activity' => snapshot_activity_registration($conn, $activityId, (int) $userId),
        ], 201);
    } catch (ActivityRegistrationException $error) {
        out(false, $error->getMessage(), [
            'code' => $error->reason,
            'activity' => snapshot_activity_registration($conn, $activityId, (int) $userId),
        ], $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova registration: ' . $error->getMessage());
        out(false, 'Pendaftaran belum dapat diproses. Silakan coba lagi.', ['code' => 'REGISTRATION_FAILED'], 500);
    }
}

function snapshot_activity_registration(mysqli $conn, int $activityId, int $userId): ?array
{
    try {
        return (new KatalogKegiatan($conn))->lihatDetail($activityId, $userId);
    } catch (Throwable $error) {
        error_log('Volunova registration snapshot: ' . $error->getMessage());
        return null;
    }
}

function read_registration_review(mysqli $conn, int $organizerId, array $query): array
{
    $pendaftaranKegiatan = new PendaftaranKegiatan($conn);
    $activityId = PendaftaranKegiatan::integer($query['activity_id'] ?? null, 1);
    if ($activityId === false) {
        return failure_registration_review('ID kegiatan tidak valid.', 'INVALID_ACTIVITY', 422);
    }
    try {
        return ['ok' => true, 'message' => '', 'status' => 200] + $pendaftaranKegiatan->lihatPendaftar($organizerId, $activityId, $query);
    } catch (RegistrationReviewException $error) {
        return failure_registration_review($error->getMessage(), $error->reason, $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova applicants: ' . $error->getMessage());
        return failure_registration_review('Daftar pendaftar belum dapat dimuat. Silakan coba lagi.', 'APPLICANTS_LOAD_FAILED', 500);
    }
}

function decide_registration_review(mysqli $conn, int $organizerId, array $data, $token): array
{
    $pendaftaranKegiatan = new PendaftaranKegiatan($conn);
    if (!validCsrfToken($token)) {
        return failure_registration_review('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
    }
    $activityId = PendaftaranKegiatan::integer($data['activity_id'] ?? null, 1);
    $id = PendaftaranKegiatan::integer($data['registration_id'] ?? null, 1);
    $version = PendaftaranKegiatan::integer($data['review_version'] ?? null, 0);
    if ($activityId === false || $id === false || $version === false) {
        return failure_registration_review('ID atau versi pengajuan tidak valid. Muat ulang detail pengajuan.', 'INVALID_REVIEW', 422);
    }
    $decision = $data['decision'] ?? null;
    if (!in_array($decision, ['accepted', 'rejected'], true)) {
        return failure_registration_review('Keputusan pendaftaran tidak valid.', 'INVALID_DECISION', 422);
    }
    $reason = is_string($data['reason'] ?? null) ? trim($data['reason']) : null;
    try {
        $registration = $pendaftaranKegiatan->putuskanPendaftaran($organizerId, $activityId, $id, $version, $decision, $reason);
        return ['ok' => true, 'message' => $decision === 'accepted' ? 'Pendaftaran diterima. Cadangan kuota tetap satu slot.' : 'Pendaftaran ditolak. Cadangan kuota telah dilepas.',
            'registration' => $registration, 'status' => 200];
    } catch (RegistrationReviewException $error) {
        return failure_registration_review($error->getMessage(), $error->reason, $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova registration review: ' . $error->getMessage());
        return failure_registration_review('Hasil peninjauan belum dapat diproses. Kirim ulang keputusan yang sama atau muat ulang detail.', 'REVIEW_FAILED', 500);
    }
}

function failure_registration_review(string $message, string $code, int $status): array
{
    return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
}
