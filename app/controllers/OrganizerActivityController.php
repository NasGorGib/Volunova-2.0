<?php
require_once __DIR__ . '/../support/ActivityInput.php';
class OrganizerActivityController
{
    private Activity $activity;

    public function __construct(Activity $activity)
    {
        $this->activity = $activity;
    }

    public function create(int $organizerId, array $data, $csrfToken): array
    {
        if (!validCsrfToken($csrfToken)) {
            return $this->failure('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
        }
        $token = $data['creation_token'] ?? null;
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return $this->failure('Identitas formulir tidak valid. Muat ulang halaman untuk membuat formulir baru.', 'INVALID_CREATION_TOKEN', 422);
        }
        try {
            $existing = $this->activity->findCreatedByToken($organizerId, $token);
            if ($existing) {
                if ($existing['deleted']) return $this->failure('Draft dari formulir ini sudah dihapus. Buka formulir Tambah Kegiatan yang baru.', 'ACTIVITY_REMOVED', 410);
                return ['ok' => true, 'message' => 'Draft sudah tersimpan sebelumnya.', 'activity' => $existing, 'status' => 200];
            }
            [$values, $errors] = ActivityInput::validate($data);
            if ($errors) {
                return $this->failure('Data kegiatan belum valid. Periksa kolom yang ditandai.', 'VALIDATION_FAILED', 422) + ['errors' => $errors];
            }
            $result = $this->activity->createDraft($organizerId, $values, $token);
            return ['ok' => true, 'message' => 'Kegiatan berhasil disimpan sebagai draft.',
                'activity' => $result['activity'], 'status' => $result['created'] ? 201 : 200];
        } catch (Throwable $error) {
            error_log('Volunova create activity: ' . $error->getMessage());
            return $this->failure('Kegiatan belum dapat disimpan. Silakan coba lagi dengan formulir yang sama.', 'ACTIVITY_SAVE_FAILED', 500);
        }
    }

    public function read(int $organizerId, array $query): array
    {
        try {
            if (array_key_exists('id', $query)) {
                $id = is_string($query['id']) ? filter_var($query['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
                if ($id === false) return $this->failure('ID kegiatan tidak valid.', 'INVALID_ACTIVITY', 422);
                $activity = $this->activity->findForOrganizer($id, $organizerId);
                if (!$activity) return $this->failure('Kegiatan tidak ditemukan pada akun Anda.', 'ACTIVITY_NOT_FOUND', 404);
                return ['ok' => true, 'message' => '', 'activity' => $activity,
                    'publication_history' => $this->activity->publicationHistoryForOrganizer($id, $organizerId), 'status' => 200];
            }
            return ['ok' => true, 'message' => '', 'activities' => $this->activity->allForOrganizer($organizerId), 'status' => 200];
        } catch (Throwable $error) {
            error_log('Volunova organizer activities: ' . $error->getMessage());
            return $this->failure('Kegiatan belum dapat dimuat. Silakan coba lagi.', 'ACTIVITY_LOAD_FAILED', 500);
        }
    }

    private function failure(string $message, string $code, int $status): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
    }
}
