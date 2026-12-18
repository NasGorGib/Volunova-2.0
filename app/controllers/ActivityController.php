<?php
class ActivityController
{
    private Activity $activity;

    public function __construct(Activity $activity)
    {
        $this->activity = $activity;
    }

    public function handle(string $method, array $query): void
    {
        if ($method !== 'GET') {
            header('Allow: GET');
            out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
        }
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$userId) {
            out(false, 'Silakan login terlebih dahulu.', ['code' => 'AUTH_REQUIRED'], 401);
        }
        $result = $this->read($userId, $query);
        $status = $result['status'];
        unset($result['status']);
        out($result['ok'], $result['message'], $result, $status);
    }

    public function read(int $userId, array $query): array
    {
        try {
            if (array_key_exists('id', $query)) {
                $id = filter_var($query['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false) {
                    return ['ok' => false, 'message' => 'Kegiatan tidak valid.', 'code' => 'INVALID_ACTIVITY', 'status' => 422];
                }
                $activity = $this->activity->findForUser($id, $userId);
                if (!$activity) {
                    return ['ok' => false, 'message' => 'Kegiatan tidak ditemukan.', 'code' => 'ACTIVITY_NOT_FOUND', 'status' => 404];
                }
                return ['ok' => true, 'message' => '', 'activity' => $activity, 'status' => 200];
            }
            [$filters, $errors] = $this->validateFilters($query);
            if ($errors) {
                return ['ok' => false, 'message' => 'Filter belum valid. Periksa kolom yang ditandai.',
                    'code' => 'INVALID_ACTIVITY_FILTER', 'status' => 422, 'filters' => $filters, 'errors' => $errors];
            }
            return ['ok' => true, 'message' => '', 'activities' => $this->activity->allForUser($userId, $filters),
                'filters' => $filters, 'status' => 200];
        } catch (Throwable $error) {
            error_log('Volunova activities: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Data kegiatan tidak dapat dimuat. Silakan coba lagi.',
                'code' => 'ACTIVITY_LOAD_FAILED', 'status' => 500, 'filters' => $filters ?? []];
        }
    }

    private function validateFilters(array $query): array
    {
        $filters = $errors = [];
        $filters['category'] = $query['category'] ?? 'all';
        if (!in_array($filters['category'], ['all','uncategorized'], true) && !ActivityCategory::isValid($filters['category'])) {
            $errors['category'] = 'Pilih filter kategori yang valid.';
            $filters['category'] = 'all';
        }
        foreach (['q' => ['Kata kunci', 100], 'lokasi' => ['Lokasi', 255],
            'tanggal_dari' => ['Tanggal mulai dari', 10], 'tanggal_sampai' => ['Tanggal mulai sampai', 10]] as $key => [$label, $limit]) {
            $raw = $query[$key] ?? '';
            $filters[$key] = is_string($raw) ? trim($raw) : '';
            $length = preg_match_all('/./us', $filters[$key]);
            if ($length === false) $filters[$key] = '';
            if (!is_string($raw) || $length === false || $length > $limit || preg_match('/[\x00-\x1f\x7f]/', $filters[$key])) {
                $errors[$key] = $label . ' harus berupa teks valid, maksimal ' . $limit . ' karakter.';
            }
        }
        foreach (['tanggal_dari', 'tanggal_sampai'] as $key) {
            $date = $filters[$key];
            if ($date === '' || isset($errors[$key])) continue;
            if (!preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
                || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                $errors[$key] = 'Gunakan tanggal kalender yang valid (YYYY-MM-DD), tahun 1000–9999.';
            }
        }
        if (!$errors && $filters['tanggal_dari'] !== '' && $filters['tanggal_sampai'] !== ''
            && $filters['tanggal_dari'] > $filters['tanggal_sampai']) {
            $errors['tanggal_sampai'] = 'Tanggal sampai tidak boleh lebih awal dari tanggal dari.';
        }
        return [$filters, $errors];
    }
}
