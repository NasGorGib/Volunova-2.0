<?php
// CONTROLLER: pendaftaran kegiatan oleh Volunteer
class ActivityRegistrationController
{
    private Profile $profile;
    private ActivityRegistration $registration;
    private Activity $activity;

    public function __construct(Profile $profile, ActivityRegistration $registration, Activity $activity)
    {
        $this->profile = $profile;
        $this->registration = $registration;
        $this->activity = $activity;
    }

    public function register(string $method, array $data, $token): void
    {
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
        if (!$this->profile->isComplete((int) $userId)) {
            out(false, 'Profil Anda belum lengkap. Lengkapi profil terlebih dahulu sebelum mendaftar kegiatan.', ['code' => 'PROFILE_INCOMPLETE'], 422);
        }

        try {
            $registration = $this->registration->submit((int) $userId, $activityId);
            out(true, 'Pengajuan pendaftaran berhasil dikirim. Menunggu verifikasi Organizer.', [
                'registration' => $registration,
                'activity' => $this->snapshot($activityId, (int) $userId),
            ], 201);
        } catch (ActivityRegistrationException $error) {
            out(false, $error->getMessage(), [
                'code' => $error->reason,
                'activity' => $this->snapshot($activityId, (int) $userId),
            ], $error->getCode());
        } catch (Throwable $error) {
            error_log('Volunova registration: ' . $error->getMessage());
            out(false, 'Pendaftaran belum dapat diproses. Silakan coba lagi.', ['code' => 'REGISTRATION_FAILED'], 500);
        }
    }

    private function snapshot(int $activityId, int $userId): ?array
    {
        try {
            return $this->activity->findForUser($activityId, $userId);
        } catch (Throwable $error) {
            error_log('Volunova registration snapshot: ' . $error->getMessage());
            return null;
        }
    }
}
