<?php
/** Menghubungkan permintaan HTTP dengan operasi Kehadiran. */
require_once __DIR__ . '/../models/Domain.php';

function read_attendance(mysqli $conn, int $organizerId, array $query): array
{
    $kehadiran = new Kehadiran($conn);
    $activityId = Kehadiran::integer($query['activity_id'] ?? null, 1);
    if ($activityId === false) {
        return failure_attendance('ID kegiatan tidak valid.', 'INVALID_ACTIVITY', 422);
    }
    try {
        return ['ok' => true, 'message' => '', 'status' => 200] + $kehadiran->lihatPeserta($organizerId, $activityId, $query);
    } catch (AttendanceException $error) {
        return failure_attendance($error->getMessage(), $error->reason, $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova attendance list: ' . $error->getMessage());
        return failure_attendance('Daftar kehadiran belum dapat dimuat. Silakan coba lagi.', 'ATTENDANCE_LOAD_FAILED', 500);
    }
}

function record_attendance(mysqli $conn, int $organizerId, array $data, $token): array
{
    $kehadiran = new Kehadiran($conn);
    if (!validCsrfToken($token)) {
        return failure_attendance('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
    }
    $activityId = Kehadiran::integer($data['activity_id'] ?? null, 1);
    $id = Kehadiran::integer($data['registration_id'] ?? null, 1);
    $version = Kehadiran::integer($data['attendance_version'] ?? null, 0);
    if ($activityId === false || $id === false || $version === false) {
        return failure_attendance('ID atau versi kehadiran tidak valid.', 'INVALID_ATTENDANCE_FORM', 422);
    }
    $attendance = $data['attendance_status'] ?? null;
    if (!in_array($attendance, ['present', 'absent'], true)) {
        return failure_attendance('Pilih Hadir atau Tidak hadir.', 'INVALID_ATTENDANCE', 422);
    }
    try {
        $registration = $version > 0
            ? $kehadiran->koreksi($organizerId, $activityId, $id, $version, $attendance)
            : $kehadiran->catat($organizerId, $activityId, $id, $version, $attendance);
        return ['ok' => true, 'message' => 'Kehadiran tersimpan. Status pendaftaran dan kuota tetap.', 'status' => 200, 'registration' => $registration];
    } catch (AttendanceException $error) {
        return failure_attendance($error->getMessage(), $error->reason, $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova attendance save: ' . $error->getMessage());
        return failure_attendance('Hasil belum dapat diproses. Kirim ulang pilihan yang sama atau muat ulang detail.', 'ATTENDANCE_SAVE_FAILED', 500);
    }
}

function failure_attendance(string $message, string $code, int $status): array
{
    return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
}
