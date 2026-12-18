<?php
require_once __DIR__ . '/../support/ActivityInput.php';

class ActivityManagementController
{
    private ActivityManagement $management;

    public function __construct(ActivityManagement $management) { $this->management = $management; }

    public function handle(int $organizerId, array $data, $csrfToken, string $action): array
    {
        if (!validCsrfToken($csrfToken)) return $this->failure('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
        $id = $this->integer($data['activity_id'] ?? null, 1);
        $version = $this->integer($data['content_version'] ?? null, 0);
        $publicationVersion = $this->integer($data['publication_version'] ?? null, 0);
        $token = $data['operation_token'] ?? null;
        if ($id === false || $version === false || $publicationVersion === false || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return $this->failure('Identitas atau versi formulir tidak valid. Buka kembali detail kegiatan.', 'INVALID_ACTIVITY_FORM', 422);
        }
        if ($action === 'delete' && ($data['confirm_delete'] ?? null) !== 'yes') {
            return $this->failure('Centang konfirmasi penghapusan sebelum melanjutkan.', 'DELETE_CONFIRMATION_REQUIRED', 422);
        }
        $values = [];
        if ($action === 'edit') {
            [$values, $errors] = ActivityInput::validate($data, false);
            if ($errors) return $this->failure('Data kegiatan belum valid. Periksa kolom yang ditandai.', 'VALIDATION_FAILED', 422) + ['errors' => $errors];
        }
        try {
            $result = $this->management->change($organizerId, $id, $version, $publicationVersion, $token, $action, $values);
            return ['ok' => true, 'message' => $result['replayed'] ? 'Permintaan ini sudah diproses. Periksa data terbaru di Kegiatan Saya.'
                : ($action === 'delete' ? 'Kegiatan berhasil dihapus dari daftar.' : 'Perubahan disimpan sebagai draft. Ajukan publikasi untuk ditinjau Admin.'), 'status' => 200] + $result;
        } catch (ActivityManagementException $error) {
            return $this->failure($error->getMessage(), $error->reason, $error->getCode());
        } catch (Throwable $error) {
            error_log('Volunova activity management: ' . $error->getMessage());
            return $this->failure('Hasil perubahan belum dapat dipastikan. Coba kirim kembali formulir yang sama atau periksa Kegiatan Saya.', 'ACTIVITY_CHANGE_FAILED', 500);
        }
    }

    private function integer($value, int $minimum)
    {
        return is_int($value) || is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => 4294967295]]) : false;
    }

    private function failure(string $message, string $code, int $status): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
    }
}
