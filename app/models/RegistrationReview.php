<?php
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Notification.php';
class RegistrationReviewException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class RegistrationReview
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function read(int $organizerId, int $activityId, array $query): array
    {
        $activity = (new Activity($this->conn))->findForOrganizer($activityId, $organizerId);
        if (!$activity) {
            throw new RegistrationReviewException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akun Anda.', 404);
        }
        $statement = $this->conn->prepare("SELECT (status = 'active' AND publication_status = 'approved' AND mulai_at > NOW()) AS review_open FROM activities WHERE id = ? AND organizer_id = ?");
        $statement->bind_param('ii', $activityId, $organizerId);
        $statement->execute();
        $reviewOpen = (bool) ($statement->get_result()->fetch_assoc()['review_open'] ?? false);
        $statement = $this->conn->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'pending'), 0) AS pending,
            COALESCE(SUM(status = 'accepted'), 0) AS accepted, COALESCE(SUM(status = 'rejected'), 0) AS rejected
            FROM activity_registrations WHERE activity_id = ?");
        $statement->bind_param('i', $activityId);
        $statement->execute();
        $stats = array_map('intval', $statement->get_result()->fetch_assoc());
        $base = 'SELECT r.id, r.activity_id, r.status, r.created_at, r.review_version, r.reviewed_at, r.rejection_reason,
                u.nama AS username, p.nama_lengkap, p.universitas, p.jurusan, p.domisili, reviewer.nama AS reviewer_name
            FROM activity_registrations r JOIN users u ON u.id = r.user_id
            LEFT JOIN profiles p ON p.user_id = r.user_id LEFT JOIN users reviewer ON reviewer.id = r.reviewed_by';
        $result = ['activity' => $activity, 'stats' => $stats, 'review_open' => $reviewOpen];
        if (array_key_exists('registration_id', $query)) {
            $id = self::integer($query['registration_id'], 1);
            if ($id === false) {
                throw new RegistrationReviewException('INVALID_REGISTRATION', 'ID pengajuan tidak valid.', 422);
            }
            $statement = $this->conn->prepare($base . ' WHERE r.activity_id = ? AND r.id = ?');
            $statement->bind_param('ii', $activityId, $id);
            $statement->execute();
            $row = $statement->get_result()->fetch_assoc();
            if (!$row) {
                throw new RegistrationReviewException('REGISTRATION_NOT_FOUND', 'Pengajuan tidak ditemukan pada kegiatan ini.', 404);
            }
            return $result + ['registration' => $this->present($row)];
        }
        $filter = $query['filter'] ?? 'pending';
        if (!in_array($filter, ['all', 'pending', 'accepted', 'rejected'], true)) {
            throw new RegistrationReviewException('INVALID_FILTER', 'Filter pendaftar tidak valid.', 422);
        }
        $page = self::integer($query['page'] ?? '1', 1);
        if ($page === false || $page > 1000000) {
            throw new RegistrationReviewException('INVALID_PAGE', 'Nomor halaman tidak valid.', 422);
        }
        $total = $filter === 'all' ? $stats['total'] : $stats[$filter];
        $offset = ($page - 1) * 20;
        $statement = $this->conn->prepare($base . " WHERE r.activity_id = ? AND (? = 'all' OR r.status = ?) ORDER BY r.created_at, r.id LIMIT 20 OFFSET ?");
        $statement->bind_param('issi', $activityId, $filter, $filter, $offset);
        $statement->execute();
        return $result + ['registrations' => array_map([$this, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC)),
            'filter' => $filter, 'page' => $page, 'pages' => max(1, (int) ceil($total / 20)), 'total' => $total];
    }

    public function decide(int $organizerId, int $activityId, int $registrationId, int $version, string $decision, ?string $reason): array
    {
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            throw new RegistrationReviewException('INVALID_DECISION', 'Keputusan tidak valid.', 422);
        }
        if ($decision === 'rejected') {
            $length = is_string($reason) ? preg_match_all('/./us', trim($reason)) : 0;
            if (!$length || $length > 1000) {
                throw new RegistrationReviewException('INVALID_REASON', 'Alasan penolakan wajib diisi, maksimal 1000 karakter.', 422);
            }
            $reason = trim($reason);
        } else {
            $reason = null;
        }
        $this->conn->begin_transaction();
        try {
            // Locking role read avoids a stale repeatable-read snapshot before waiting for the activity.
            if (!User::canAct(User::lockForAction($this->conn, $organizerId), 'organizer')) {
                throw new RegistrationReviewException('ROLE_FORBIDDEN', 'Tindakan hanya tersedia untuk Organizer.', 403);
            }
            // All submit/review/publication mutations use the same activity lock first.
            $statement = $this->conn->prepare('SELECT organizer_id, status, publication_status, judul FROM activities WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $activityId);
            $statement->execute();
            $activity = $statement->get_result()->fetch_assoc();
            if (!$activity || (int) $activity['organizer_id'] !== $organizerId) {
                throw new RegistrationReviewException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akun Anda.', 404);
            }
            $statement = $this->conn->prepare('SELECT id, activity_id, user_id, status, review_version, reviewed_at, reviewed_by, rejection_reason FROM activity_registrations WHERE id = ? AND activity_id = ? FOR UPDATE');
            $statement->bind_param('ii', $registrationId, $activityId);
            $statement->execute();
            $registration = $statement->get_result()->fetch_assoc();
            if (!$registration) {
                throw new RegistrationReviewException('REGISTRATION_NOT_FOUND', 'Pengajuan tidak ditemukan pada kegiatan ini.', 404);
            }
            if ($registration['status'] === $decision && (int) $registration['review_version'] === $version + 1) {
                $this->conn->commit();
                return $this->decisionSnapshot($registration);
            }
            if ($registration['status'] !== 'pending' || (int) $registration['review_version'] !== $version) {
                throw new RegistrationReviewException('REVIEW_CONFLICT', 'Pengajuan sudah diputuskan atau versi formulir berubah. Muat ulang detail untuk melihat hasil terbaru.', 409);
            }
            $statement = $this->conn->prepare('SELECT (mulai_at > NOW()) AS before_start FROM activities WHERE id = ?');
            $statement->bind_param('i', $activityId);
            $statement->execute();
            $beforeStart = (bool) $statement->get_result()->fetch_assoc()['before_start'];
            if ($activity['status'] !== 'active' || $activity['publication_status'] !== 'approved' || !$beforeStart) {
                throw new RegistrationReviewException('REVIEW_CLOSED', 'Peninjauan hanya tersedia untuk kegiatan aktif yang disetujui dan belum dimulai.', 409);
            }
            $statement = $this->conn->prepare('UPDATE activity_registrations SET status = ?, review_version = review_version + 1, reviewed_at = NOW(), reviewed_by = ?, rejection_reason = ? WHERE id = ? AND activity_id = ?');
            $statement->bind_param('sisii', $decision, $organizerId, $reason, $registrationId, $activityId);
            $statement->execute();
            $statement = $this->conn->prepare('SELECT id, activity_id, status, review_version, reviewed_at, reviewed_by, rejection_reason FROM activity_registrations WHERE id = ?');
            $statement->bind_param('i', $registrationId);
            $statement->execute();
            $updated = $statement->get_result()->fetch_assoc();
            Notification::record($this->conn, (int) $registration['user_id'], 'review:' . $registrationId . ':' . ($version + 1),
                $decision === 'accepted' ? 'Pendaftaran diterima' : 'Pendaftaran ditolak',
                'Organizer telah meninjau pendaftaran Anda pada kegiatan: ' . $activity['judul'] . '. Buka detail untuk melihat keputusan dan keterangannya.', 'volunova-kegiatan-detail.html?id=' . $activityId);
            $this->conn->commit();
            // No counter is decremented: pending/accepted reserve one seat; rejected releases it.
            return $this->decisionSnapshot($updated);
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    public static function integer($raw, int $min)
    {
        return is_string($raw) || is_int($raw) ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 4294967295]]) : false;
    }

    private function present(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['activity_id'] = (int) $row['activity_id'];
        $row['review_version'] = (int) $row['review_version'];
        return $row;
    }

    private function decisionSnapshot(array $row): array
    {
        return ['id' => (int) $row['id'], 'activity_id' => (int) $row['activity_id'], 'status' => $row['status'],
            'review_version' => (int) $row['review_version'], 'reviewed_at' => $row['reviewed_at'], 'rejection_reason' => $row['rejection_reason']];
    }
}
