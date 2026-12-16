<?php
require_once __DIR__ . '/User.php';
class ActivityManagementException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class ActivityManagement
{
    private mysqli $conn;

    public function __construct(mysqli $conn) { $this->conn = $conn; }

    // The controller supplies normalized fields only, never ownership or publication state.
    public function change(int $organizerId, int $activityId, int $version, int $publicationVersion, string $token, string $action, array $values): array
    {
        if (!in_array($action, ['edit', 'delete'], true)) throw new InvalidArgumentException('Unknown activity action.');
        $hash = hash('sha256', json_encode([$action, $version, $publicationVersion, $values], JSON_THROW_ON_ERROR));
        $this->conn->begin_transaction();
        try {
            if (!User::canAct(User::lockForAction($this->conn, $organizerId), 'organizer')) {
                throw new ActivityManagementException('ROLE_FORBIDDEN', 'Tindakan ini hanya tersedia untuk Organizer.', 403);
            }
            $statement = $this->conn->prepare('SELECT * FROM activities WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $activityId); $statement->execute();
            $row = $statement->get_result()->fetch_assoc();
            if (!$row || (int) $row['organizer_id'] !== $organizerId) {
                throw new ActivityManagementException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akun Anda.', 404);
            }
            $statement = $this->conn->prepare('SELECT * FROM activity_management_changes WHERE activity_id = ? AND operation_token = ?');
            $statement->bind_param('is', $activityId, $token); $statement->execute();
            $previous = $statement->get_result()->fetch_assoc();
            if ($previous) {
                if (!hash_equals($previous['request_hash'], $hash)) {
                    throw new ActivityManagementException('OPERATION_CONFLICT', 'Formulir ini sudah diproses dengan isi berbeda. Muat ulang detail kegiatan.', 409);
                }
                $this->conn->commit();
                return $this->result(json_decode($previous['after_snapshot'], true, 512, JSON_THROW_ON_ERROR), true);
            }
            if ($row['deleted_at'] !== null) throw new ActivityManagementException('ACTIVITY_NOT_FOUND', 'Kegiatan sudah dihapus.', 404);
            if ((int) $row['content_version'] !== $version || (int) $row['publication_version'] !== $publicationVersion) {
                throw new ActivityManagementException('ACTIVITY_CONFLICT', 'Isi kegiatan sudah berubah. Buka kembali detail untuk memuat versi terbaru sebelum mencoba lagi.', 409);
            }
            if ($row['status'] !== 'draft' || !in_array($row['publication_status'], ['draft', 'rejected'], true)) {
                throw new ActivityManagementException('ACTIVITY_LOCKED', 'Hanya kegiatan draft atau ditolak yang boleh diubah atau dihapus.', 409);
            }
            // All registration writers lock this same activity first. A locking read sees
            // participants committed while this transaction was waiting for the activity.
            $statement = $this->conn->prepare('SELECT id FROM activity_registrations WHERE activity_id = ? LIMIT 1 FOR UPDATE');
            $statement->bind_param('i', $activityId); $statement->execute();
            if ($statement->get_result()->fetch_assoc()) {
                throw new ActivityManagementException('ACTIVITY_HAS_REGISTRATIONS', 'Kegiatan memiliki riwayat pendaftaran sehingga tidak dapat diubah atau dihapus.', 409);
            }
            if ($action === 'edit') {
                $category = array_key_exists('category', $values) ? $values['category'] : $row['category'];
                $now = $this->conn->query('SELECT NOW() AS db_now')->fetch_assoc()['db_now'];
                if ($values['mulai_at'] <= $now || ($values['batas_pendaftaran_at'] !== null && $values['batas_pendaftaran_at'] <= $now)) {
                    throw new ActivityManagementException('SCHEDULE_EXPIRED', 'Waktu mulai dan batas pendaftaran harus masih di masa depan (WIB). Perbarui jadwal lalu simpan kembali.', 409);
                }
                $statement = $this->conn->prepare("UPDATE activities SET judul=?, ringkas=?, deskripsi=?, lokasi=?, kuota=?, mulai_at=?, selesai_at=?, batas_pendaftaran_at=?, category=?,
                    publication_status='draft', submitted_at=NULL, reviewed_at=NULL, reviewed_by=NULL, rejection_reason=NULL,
                    content_version=content_version+1, publication_version=publication_version+1 WHERE id=?");
                $statement->bind_param('ssssissssi', $values['judul'], $values['ringkas'], $values['deskripsi'], $values['lokasi'],
                    $values['kuota'], $values['mulai_at'], $values['selesai_at'], $values['batas_pendaftaran_at'], $category, $activityId);
            } else {
                // Keep the row and its audit/creation token so retries never resurrect it.
                $statement = $this->conn->prepare('UPDATE activities SET deleted_at=NOW(), deleted_by=?, content_version=content_version+1, publication_version=publication_version+1 WHERE id=?');
                $statement->bind_param('ii', $organizerId, $activityId);
            }
            $statement->execute();
            $statement = $this->conn->prepare('SELECT * FROM activities WHERE id = ?');
            $statement->bind_param('i', $activityId); $statement->execute();
            $updated = $statement->get_result()->fetch_assoc();
            $before = json_encode($row, JSON_THROW_ON_ERROR);
            $after = json_encode($updated, JSON_THROW_ON_ERROR);
            $resultVersion = (int) $updated['content_version'];
            $statement = $this->conn->prepare('INSERT INTO activity_management_changes
                (activity_id, recorded_by, operation_token, request_hash, action, source_version, result_version, before_snapshot, after_snapshot, recorded_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            $statement->bind_param('iisssiiss', $activityId, $organizerId, $token, $hash, $action, $version, $resultVersion, $before, $after);
            $statement->execute();
            $this->conn->commit();
            return $this->result($updated, false);
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    private function result(array $row, bool $replayed): array
    {
        return ['activity' => ['id' => (int) $row['id'], 'content_version' => (int) $row['content_version'],
            'publication_status' => $row['publication_status'], 'deleted' => $row['deleted_at'] !== null], 'replayed' => $replayed];
    }
}
