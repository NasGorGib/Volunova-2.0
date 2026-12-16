<?php
require_once __DIR__ . '/ActivityCategory.php';
class ActivityInput
{
    public static function validate(array $data, bool $checkFuture = true): array
    {
        $values = $errors = [];
        // Omitted fields from existing clients preserve the old edit/replay contract.
        if (array_key_exists('category', $data)) {
            $category = $data['category'];
            if ($category === '' || $category === null) $category = null;
            elseif (!ActivityCategory::isValid($category)) $errors['category'] = 'Pilih kategori kegiatan yang valid.';
            $values['category'] = $category;
        }
        foreach (['judul' => ['Judul', 180], 'ringkas' => ['Ringkasan', 300],
            'deskripsi' => ['Deskripsi', 10000], 'lokasi' => ['Lokasi', 255]] as $field => [$label, $limit]) {
            $value = is_string($data[$field] ?? null) ? trim($data[$field]) : '';
            $values[$field] = $value;
            $length = preg_match_all('/./us', $value);
            if ($length === false || $length === 0) {
                $errors[$field] = $label . ' wajib diisi dengan teks yang valid.';
            } elseif ($length > $limit) {
                $errors[$field] = $label . ' maksimal ' . $limit . ' karakter.';
            }
        }
        $rawQuota = $data['kuota'] ?? null;
        $quota = is_int($rawQuota) || is_string($rawQuota)
            ? filter_var($rawQuota, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) : false;
        if ($quota === false) $errors['kuota'] = 'Kuota harus berupa bilangan bulat antara 1 dan 4294967295 peserta.';
        $values['kuota'] = $quota;

        $zone = new DateTimeZone('Asia/Jakarta');
        $now = new DateTimeImmutable('now', $zone);
        $dates = [];
        foreach (['mulai_at', 'selesai_at', 'batas_pendaftaran_at'] as $field) {
            $raw = $data[$field] ?? '';
            $date = null;
            if ($raw !== '' && $raw !== null) {
                $date = is_string($raw) && strpos($raw, "\0") === false
                    ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw, $zone) : false;
                if (!$date || $date->format('Y-m-d\TH:i') !== $raw || (int) $date->format('Y') < 1000) {
                    $errors[$field] = 'Gunakan tanggal dan waktu yang valid dalam WIB.';
                    $date = null;
                }
            }
            $dates[$field] = $date;
            $values[$field] = $date ? $date->format('Y-m-d H:i:s') : null;
        }
        $start = $dates['mulai_at'];
        if (!isset($errors['mulai_at']) && (!$start || ($checkFuture && $start <= $now))) $errors['mulai_at'] = 'Waktu mulai wajib diisi dan harus di masa depan (WIB).';
        if ($dates['selesai_at'] && $start && $dates['selesai_at'] < $start) $errors['selesai_at'] = 'Waktu selesai tidak boleh lebih awal dari waktu mulai.';
        $deadline = $dates['batas_pendaftaran_at'];
        if ($deadline && (($checkFuture && $deadline <= $now) || ($start && $deadline > $start))) $errors['batas_pendaftaran_at'] = 'Batas pendaftaran harus di masa depan dan tidak melewati waktu mulai.';
        return [$values, $errors];
    }

}
