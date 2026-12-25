<?php
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Notification.php';
class PublicationException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class ActivityPublication
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function submit(int $organizerId, int $activityId, int $version): array
    {
        return $this->transition($organizerId, $activityId, $version, 'pending', null);
    }

    public function review(int $adminId, int $activityId, int $version, string $decision, ?string $reason): array
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new PublicationException('INVALID_DECISION', 'Keputusan tidak valid.', 422);
        }
        return $this->transition($adminId, $activityId, $version, $decision, $reason);
    }

    private function transition(int $actorId, int $activityId, int $version, string $next, ?string $reason): array
    {
        $this->conn->begin_transaction();
        try {
            $this->assertRole($actorId, $next === 'pending' ? 'organizer' : 'admin');
            // Same activity lock as registration: publishing never races a seat reservation.
            $statement = $this->conn->prepare('SELECT * FROM activities WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $activityId); $statement->execute();
            $row = $statement->get_result()->fetch_assoc();
            if (!$row || ($row['deleted_at'] ?? null) !== null || ($next === 'pending' && (int) $row['organizer_id'] !== $actorId)) {
                throw new PublicationException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akses akun Anda.', 404);
            }
            $storedVersion = (int) $row['publication_version'];
            if ($row['publication_status'] === $next && $storedVersion === $version + 1) {
                $this->conn->commit();
                return $this->snapshot($row); // Safe replay, including a lost success response.
            }
            $expected = $next === 'pending' ? 'draft' : 'pending';
            if ($row['publication_status'] !== $expected || $row['status'] !== 'draft' || $storedVersion !== $version) {
                throw new PublicationException('PUBLICATION_CONFLICT', 'Status kegiatan sudah berubah. Muat ulang detail untuk melihat hasil terbaru.', 409);
            }
            if ($next !== 'rejected') {
                $this->assertRole((int) $row['organizer_id'], 'organizer');
                // Check current DB time after obtaining the lock, not the time before waiting.
                $statement = $this->conn->prepare('SELECT (mulai_at > NOW() AND (batas_pendaftaran_at IS NULL OR batas_pendaftaran_at > NOW())) AS valid_schedule FROM activities WHERE id = ?');
                $statement->bind_param('i', $activityId); $statement->execute();
                if (!$statement->get_result()->fetch_assoc()['valid_schedule']) {
                    throw new PublicationException('SCHEDULE_EXPIRED', 'Waktu mulai atau batas pendaftaran sudah lewat. Kegiatan tidak dapat diajukan atau dipublikasikan.', 409);
                }
            }
            if ($next === 'pending') {
                $statement = $this->conn->prepare("UPDATE activities SET publication_status = 'pending', publication_version = publication_version + 1, submitted_at = NOW() WHERE id = ?");
                $statement->bind_param('i', $activityId);
            } else {
                $lifecycle = $next === 'approved' ? 'active' : 'draft';
                $reason = $next === 'rejected' ? $reason : null;
                $statement = $this->conn->prepare('UPDATE activities SET publication_status = ?, status = ?, publication_version = publication_version + 1, reviewed_at = NOW(), reviewed_by = ?, rejection_reason = ? WHERE id = ?');
                $statement->bind_param('ssisi', $next, $lifecycle, $actorId, $reason, $activityId);
            }
            $statement->execute();
            $statement = $this->conn->prepare('SELECT * FROM activities WHERE id = ?');
            $statement->bind_param('i', $activityId); $statement->execute();
            $updated = $statement->get_result()->fetch_assoc();
            $event = 'publication:' . $activityId . ':' . (int) $updated['publication_version'];
            if ($next === 'pending') {
                Notification::forAdmins($this->conn, $event, 'Pengajuan publikasi baru', 'Organizer mengajukan kegiatan untuk ditinjau: ' . $updated['judul'], 'admin.php?id=' . $activityId);
            } else {
                Notification::record($this->conn, (int) $updated['organizer_id'], $event, $next === 'approved' ? 'Publikasi disetujui' : 'Pengajuan publikasi ditolak',
                    'Keputusan Admin untuk kegiatan: ' . $updated['judul'] . '. Buka detail untuk melihat hasil peninjauan.', 'kegiatan-saya.php?id=' . $activityId);
            }
            $this->conn->commit();
            return $this->snapshot($updated);
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    private function assertRole(int $id, string $role): void
    {
        if (!User::canAct(User::lockForAction($this->conn, $id), $role)) {
            throw new PublicationException('ROLE_FORBIDDEN', 'Akun tidak memiliki peran yang diperlukan untuk tindakan ini.', 403);
        }
    }

    private function snapshot(array $row): array
    {
        return ['id' => (int) $row['id'], 'status' => $row['status'], 'publication_status' => $row['publication_status'],
            'publication_version' => (int) $row['publication_version']];
    }
}
