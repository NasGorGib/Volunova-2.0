<?php
/** Menghubungkan permintaan HTTP dengan operasi Kegiatan. */
require_once __DIR__ . '/../models/Domain.php';

function handle_activity_management(mysqli $conn, int $organizerId, array $data, $csrfToken, string $action): array
{
    $kegiatan = new Kegiatan($conn);
    if (!validCsrfToken($csrfToken)) return failure_activity_management('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
    $id = integer_activity_management($data['activity_id'] ?? null, 1);
    $version = integer_activity_management($data['content_version'] ?? null, 0);
    $publicationVersion = integer_activity_management($data['publication_version'] ?? null, 0);
    $token = $data['operation_token'] ?? null;
    if ($id === false || $version === false || $publicationVersion === false || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        return failure_activity_management('Identitas atau versi formulir tidak valid. Buka kembali detail kegiatan.', 'INVALID_ACTIVITY_FORM', 422);
    }
    if ($action === 'delete' && ($data['confirm_delete'] ?? null) !== 'yes') {
        return failure_activity_management('Centang konfirmasi penghapusan sebelum melanjutkan.', 'DELETE_CONFIRMATION_REQUIRED', 422);
    }
    $values = [];
    if ($action === 'edit') {
        [$values, $errors] = Kegiatan::validate($data, false);
        if ($errors) return failure_activity_management('Data kegiatan belum valid. Periksa kolom yang ditandai.', 'VALIDATION_FAILED', 422) + ['errors' => $errors];
    }
    try {
        $result = match ($action) {
            'edit' => $kegiatan->ubah($organizerId, $id, $version, $publicationVersion, $token, $values),
            'delete' => $kegiatan->hapus($organizerId, $id, $version, $publicationVersion, $token, $values),
        };
        return ['ok' => true, 'message' => $result['replayed'] ? 'Permintaan ini sudah diproses. Periksa data terbaru di Kegiatan Saya.'
            : ($action === 'delete' ? 'Kegiatan berhasil dihapus dari daftar.' : 'Perubahan disimpan sebagai draft. Ajukan publikasi untuk ditinjau Admin.'), 'status' => 200] + $result;
    } catch (ActivityManagementException $error) {
        return failure_activity_management($error->getMessage(), $error->reason, $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova activity management: ' . $error->getMessage());
        return failure_activity_management('Hasil perubahan belum dapat dipastikan. Coba kirim kembali formulir yang sama atau periksa Kegiatan Saya.', 'ACTIVITY_CHANGE_FAILED', 500);
    }
}

function integer_activity_management($value, int $minimum)
{
    return is_int($value) || is_string($value)
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => 4294967295]]) : false;
}

function failure_activity_management(string $message, string $code, int $status): array
{
    return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
}

function create_organizer_activity(mysqli $conn, int $organizerId, array $data, $csrfToken): array
{
    $kegiatan = new Kegiatan($conn);
    if (!validCsrfToken($csrfToken)) {
        return failure_organizer_activity('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
    }
    $token = $data['creation_token'] ?? null;
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        return failure_organizer_activity('Identitas formulir tidak valid. Muat ulang halaman untuk membuat formulir baru.', 'INVALID_CREATION_TOKEN', 422);
    }
    try {
        $existing = $kegiatan->findCreatedByToken($organizerId, $token);
        if ($existing) {
            if ($existing['deleted']) return failure_organizer_activity('Draft dari formulir ini sudah dihapus. Buka formulir Tambah Kegiatan yang baru.', 'ACTIVITY_REMOVED', 410);
            return ['ok' => true, 'message' => 'Draft sudah tersimpan sebelumnya.', 'activity' => $existing, 'status' => 200];
        }
        [$values, $errors] = Kegiatan::validate($data);
        if ($errors) {
            return failure_organizer_activity('Data kegiatan belum valid. Periksa kolom yang ditandai.', 'VALIDATION_FAILED', 422) + ['errors' => $errors];
        }
        $result = $kegiatan->buatDraft($organizerId, $values, $token);
        return ['ok' => true, 'message' => 'Kegiatan berhasil disimpan sebagai draft.',
            'activity' => $result['activity'], 'status' => $result['created'] ? 201 : 200];
    } catch (Throwable $error) {
        error_log('Volunova create activity: ' . $error->getMessage());
        return failure_organizer_activity('Kegiatan belum dapat disimpan. Silakan coba lagi dengan formulir yang sama.', 'ACTIVITY_SAVE_FAILED', 500);
    }
}

function read_organizer_activity(mysqli $conn, int $organizerId, array $query): array
{
    $kegiatan = new Kegiatan($conn);
    try {
        if (array_key_exists('id', $query)) {
            $id = is_string($query['id']) ? filter_var($query['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
            if ($id === false) return failure_organizer_activity('ID kegiatan tidak valid.', 'INVALID_ACTIVITY', 422);
            $activity = $kegiatan->findForOrganizer($id, $organizerId);
            if (!$activity) return failure_organizer_activity('Kegiatan tidak ditemukan pada akun Anda.', 'ACTIVITY_NOT_FOUND', 404);
            return ['ok' => true, 'message' => '', 'activity' => $activity,
                'publication_history' => (new PublikasiKegiatan($conn))->publicationHistoryForOrganizer($id, $organizerId), 'status' => 200];
        }
        return ['ok' => true, 'message' => '', 'activities' => $kegiatan->allForOrganizer($organizerId), 'status' => 200];
    } catch (Throwable $error) {
        error_log('Volunova organizer activities: ' . $error->getMessage());
        return failure_organizer_activity('Kegiatan belum dapat dimuat. Silakan coba lagi.', 'ACTIVITY_LOAD_FAILED', 500);
    }
}

function failure_organizer_activity(string $message, string $code, int $status): array
{
    return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
}
