<?php
require_once __DIR__ . '/Notification.php';
class ParticipationAward
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Caller must hold the activity lock, then the registration lock, in an open transaction.
    // Keeping certificates in the attendance transaction prevents partially saved attendance/certificates.
    public function syncLocked(int $registrationId): void
    {
        $statement = $this->conn->prepare("SELECT r.id, r.user_id, r.status, r.attendance_status, r.attendance_version,
            r.attendance_recorded_at, r.attendance_recorded_by, a.organizer_id, a.organizer, a.judul, a.mulai_at, a.selesai_at,
            (a.publication_status = 'approved' AND a.status IN ('active', 'completed') AND COALESCE(a.selesai_at,a.mulai_at) <= NOW()) AS ended,
            NOW() AS now_at FROM activity_registrations r JOIN activities a ON a.id = r.activity_id WHERE r.id = ?");
        $statement->bind_param('i', $registrationId);
        $statement->execute();
        $source = $statement->get_result()->fetch_assoc();
        if (!$source) {
            throw new RuntimeException('Award source registration not found.');
        }
        $userId = (int) $source['user_id'];
        $statement = $this->conn->prepare('SELECT role, nama FROM users WHERE id = ? FOR SHARE');
        $statement->bind_param('i', $userId);
        $statement->execute();
        $user = $statement->get_result()->fetch_assoc();
        $statement = $this->conn->prepare('SELECT * FROM participation_awards WHERE registration_id = ? FOR UPDATE');
        $statement->bind_param('i', $registrationId);
        $statement->execute();
        $award = $statement->get_result()->fetch_assoc();
        $eligible = $user && $user['role'] === 'volunteer' && $source['status'] === 'accepted'
            && $source['attendance_status'] === 'present' && (bool) $source['ended']
            && (int) $source['attendance_version'] > 0 && $source['attendance_recorded_at'] !== null
            && $source['organizer_id'] !== null && (int) $source['attendance_recorded_by'] === (int) $source['organizer_id'];
        $version = (int) $source['attendance_version'];
        $now = $source['now_at'];
        if (!$award && !$eligible) {
            return;
        }
        if (!$award) {
            $statement = $this->conn->prepare('SELECT nama_lengkap FROM profiles WHERE user_id = ?');
            $statement->bind_param('i', $userId);
            $statement->execute();
            $name = $statement->get_result()->fetch_assoc()['nama_lengkap'] ?? $user['nama'];
            $number = 'VOL-' . substr($now, 0, 4) . '-' . strtoupper(bin2hex(random_bytes(16)));
            $issuer = (int) $source['attendance_recorded_by'];
            $statement = $this->conn->prepare("INSERT INTO participation_awards
                (registration_id,user_id,certificate_number,status,source_attendance_version,participant_name,
                 activity_title,organizer_name,activity_started_at,activity_ended_at,issued_at,issued_by,updated_at)
                VALUES (?,?,?,'active',?,?,?,?,?,?,?,?,?)");
            $statement->bind_param('iisissssssis', $registrationId, $userId, $number, $version, $name,
                $source['judul'], $source['organizer'], $source['mulai_at'], $source['selesai_at'], $now, $issuer, $now);
            $statement->execute();
        } else {
            $target = $eligible ? 'active' : 'revoked';
            if ($award['status'] === $target) {
                return;
            }
            if ($version <= (int) $award['source_attendance_version']) {
                throw new RuntimeException('Award source version did not advance.');
            }
            $awardId = (int) $award['id'];
            $revokedAt = $eligible ? null : $now;
            $statement = $this->conn->prepare('UPDATE participation_awards SET status = ?, source_attendance_version = ?,
                updated_at = ?, revoked_at = ? WHERE id = ?');
            $statement->bind_param('sissi', $target, $version, $now, $revokedAt, $awardId);
            $statement->execute();
        }
        Notification::record($this->conn, $userId, 'certificate:' . $registrationId . ':' . $version,
            $eligible ? ($award ? 'Sertifikat dipulihkan' : 'Sertifikat tersedia') : 'Sertifikat dicabut',
            'Status sertifikat Anda berubah mengikuti hasil kehadiran kegiatan: ' . $source['judul'], 'riwayat-kegiatan.php');
    }

    public function certificateForUser(int $userId, int $id): ?array
    {
        // A stale/revoked award cannot be downloaded even if an external change bypassed the normal attendance flow.
        $statement = $this->conn->prepare("SELECT w.* FROM participation_awards w
            JOIN activity_registrations r ON r.id = w.registration_id JOIN activities a ON a.id = r.activity_id
            WHERE w.id = ? AND w.user_id = ? AND r.user_id = ? AND w.status = 'active'
            AND r.status = 'accepted' AND r.attendance_status = 'present'
            AND r.attendance_version = w.source_attendance_version
            AND a.publication_status = 'approved' AND a.status IN ('active','completed')
            AND COALESCE(a.selesai_at,a.mulai_at) <= NOW()");
        $statement->bind_param('iii', $id, $userId, $userId);
        $statement->execute();
        return $statement->get_result()->fetch_assoc() ?: null;
    }

    // Explicit CLI reconciliation for attendance recorded before this feature; never called by GET pages.
    public function syncExisting(): array
    {
        $counts = ['processed' => 0, 'failed' => 0];
        $afterId = 0;
        do {
            $statement = $this->conn->prepare('SELECT r.id,r.activity_id,a.organizer_id FROM activity_registrations r
                JOIN activities a ON a.id = r.activity_id WHERE r.id > ? AND r.attendance_version > 0 ORDER BY r.id LIMIT 100');
            $statement->bind_param('i', $afterId);
            $statement->execute();
            $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            foreach ($rows as $row) {
                $afterId = (int) $row['id'];
                $activityId = (int) $row['activity_id'];
                $ownerId = (int) $row['organizer_id'];
                $this->conn->begin_transaction();
                try {
                    $statement = $this->conn->prepare('SELECT role FROM users WHERE id = ? FOR SHARE');
                    $statement->bind_param('i', $ownerId);
                    $statement->execute();
                    $owner = $statement->get_result()->fetch_assoc();
                    if (!$owner || $owner['role'] !== 'organizer') {
                        $this->conn->rollback();
                        continue;
                    }
                    $statement = $this->conn->prepare('SELECT organizer_id FROM activities WHERE id = ? FOR UPDATE');
                    $statement->bind_param('i', $activityId);
                    $statement->execute();
                    $lockedActivity = $statement->get_result()->fetch_assoc();
                    if (!$lockedActivity || (int) $lockedActivity['organizer_id'] !== $ownerId) {
                        $this->conn->rollback();
                        continue;
                    }
                    $statement = $this->conn->prepare('SELECT id FROM activity_registrations WHERE id = ? AND activity_id = ? FOR UPDATE');
                    $statement->bind_param('ii', $afterId, $activityId);
                    $statement->execute();
                    $statement->get_result()->fetch_assoc();
                    $this->syncLocked($afterId);
                    $this->conn->commit();
                    $counts['processed']++;
                } catch (Throwable $error) {
                    $this->conn->rollback();
                    error_log('Volunova award reconciliation: ' . $error->getMessage());
                    $counts['failed']++;
                }
            }
        } while (count($rows) === 100);
        return $counts;
    }
}
