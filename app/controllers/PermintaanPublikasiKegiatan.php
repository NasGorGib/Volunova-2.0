<?php
/** Menghubungkan permintaan HTTP dengan operasi PublikasiKegiatan. */
require_once __DIR__ . '/../models/Domain.php';

function handle_publication(mysqli $conn, int $actorId, array $data, $csrfToken, bool $review): array
{
    $publikasiKegiatan = new PublikasiKegiatan($conn);
    if (!validCsrfToken($csrfToken)) return failure_publication('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
    $id = integer_publication($data['activity_id'] ?? null, 1);
    $version = integer_publication($data['publication_version'] ?? null, 0);
    if ($id === false || $version === false) return failure_publication('ID kegiatan atau versi formulir tidak valid. Muat ulang detail kegiatan.', 'INVALID_PUBLICATION', 422);
    $decision = $data['decision'] ?? null;
    $reason = is_string($data['reason'] ?? null) ? trim($data['reason']) : '';
    if ($review && !in_array($decision, ['approved', 'rejected'], true)) return failure_publication('Pilih keputusan yang valid.', 'INVALID_DECISION', 422);
    if ($review && $decision === 'rejected') {
        $length = preg_match_all('/./us', $reason);
        if (!$length || $length > 1000) return failure_publication('Alasan penolakan wajib diisi, maksimal 1000 karakter.', 'INVALID_REASON', 422);
    }
    try {
        $activity = $review ? ($decision === 'approved' ? $publikasiKegiatan->setujui($actorId, $id, $version, $reason) : $publikasiKegiatan->tolak($actorId, $id, $version, $reason))
            : $publikasiKegiatan->ajukan($actorId, $id, $version);
        $message = !$review ? 'Pengajuan publikasi tersimpan. Menunggu peninjauan Admin.'
            : ($decision === 'approved' ? 'Publikasi disetujui. Kegiatan kini tampil untuk Volunteer.' : 'Pengajuan ditolak. Alasan penolakan tersedia pada detail Organizer.');
        return ['ok' => true, 'message' => $message, 'activity' => $activity, 'status' => 200];
    } catch (PublicationException $error) {
        return failure_publication($error->getMessage(), $error->reason, $error->getCode());
    } catch (Throwable $error) {
        error_log('Volunova publication: ' . $error->getMessage());
        return failure_publication('Hasil belum dapat diproses. Coba kembali dengan formulir yang sama atau muat ulang detail.', 'PUBLICATION_FAILED', 500);
    }
}

function integer_publication($raw, int $min)
{
    return is_int($raw) || is_string($raw) ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 4294967295]]) : false;
}

function failure_publication(string $message, string $code, int $status): array
{
    return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
}
