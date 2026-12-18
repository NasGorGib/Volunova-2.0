<?php
class AttendanceController
{
    private ActivityAttendance $attendance;

    public function __construct(ActivityAttendance $attendance)
    {
        $this->attendance = $attendance;
    }

    public function read(int $organizerId, array $query): array
    {
        $activityId = ActivityAttendance::integer($query['activity_id'] ?? null, 1);
        if ($activityId === false) {
            return $this->failure('ID kegiatan tidak valid.', 'INVALID_ACTIVITY', 422);
        }
        try {
            return ['ok' => true, 'message' => '', 'status' => 200] + $this->attendance->read($organizerId, $activityId, $query);
        } catch (AttendanceException $error) {
            return $this->failure($error->getMessage(), $error->reason, $error->getCode());
        } catch (Throwable $error) {
            error_log('Volunova attendance list: ' . $error->getMessage());
            return $this->failure('Daftar kehadiran belum dapat dimuat. Silakan coba lagi.', 'ATTENDANCE_LOAD_FAILED', 500);
        }
    }

    public function record(int $organizerId, array $data, $token): array
    {
        if (!validCsrfToken($token)) {
            return $this->failure('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
        }
        $activityId = ActivityAttendance::integer($data['activity_id'] ?? null, 1);
        $id = ActivityAttendance::integer($data['registration_id'] ?? null, 1);
        $version = ActivityAttendance::integer($data['attendance_version'] ?? null, 0);
        if ($activityId === false || $id === false || $version === false) {
            return $this->failure('ID atau versi kehadiran tidak valid.', 'INVALID_ATTENDANCE_FORM', 422);
        }
        $attendance = $data['attendance_status'] ?? null;
        if (!in_array($attendance, ['present', 'absent'], true)) {
            return $this->failure('Pilih Hadir atau Tidak hadir.', 'INVALID_ATTENDANCE', 422);
        }
        try {
            $registration = $this->attendance->record($organizerId, $activityId, $id, $version, $attendance);
            return ['ok' => true, 'message' => 'Kehadiran tersimpan. Status pendaftaran dan kuota tetap.', 'status' => 200, 'registration' => $registration];
        } catch (AttendanceException $error) {
            return $this->failure($error->getMessage(), $error->reason, $error->getCode());
        } catch (Throwable $error) {
            error_log('Volunova attendance save: ' . $error->getMessage());
            return $this->failure('Hasil belum dapat diproses. Kirim ulang pilihan yang sama atau muat ulang detail.', 'ATTENDANCE_SAVE_FAILED', 500);
        }
    }

    private function failure(string $message, string $code, int $status): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
    }
}
