<?php
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Notification.php';
class ActivityRegistrationException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $httpStatus)
    {
        parent::__construct($message, $httpStatus);
        $this->reason = $reason;
    }
}

// ENTITY: satu pengajuan per pengguna/kegiatan, dengan transaksi dan unique key.
class ActivityRegistration
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function submit(int $userId, int $activityId): array
    {
        $this->conn->begin_transaction();
        try {
            if (!User::canAct(User::lockForAction($this->conn, $userId), 'volunteer')) {
                throw new ActivityRegistrationException('ROLE_FORBIDDEN', 'Akun Volunteer tidak aktif atau sesi telah berakhir.', 403);
            }
            // Peninjauan Organizer memakai kunci kegiatan yang sama.
            $statement = $this->conn->prepare(
                'SELECT id, kuota, status, publication_status, organizer_id, judul FROM activities WHERE id = ? FOR UPDATE'
            );
            $statement->bind_param('i', $activityId);
            $statement->execute();
            $activity = $statement->get_result()->fetch_assoc();
            if (!$activity || $activity['status'] === 'draft' || $activity['publication_status'] !== 'approved') {
                throw new ActivityRegistrationException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan.', 404);
            }

            $statement = $this->conn->prepare('SELECT id, status, created_at FROM activity_registrations WHERE activity_id = ? AND user_id = ?');
            $statement->bind_param('ii', $activityId, $userId);
            $statement->execute();
            $existing = $statement->get_result()->fetch_assoc();
            if ($existing) {
                throw new ActivityRegistrationException('ALREADY_REGISTERED', 'Anda sudah mengajukan pendaftaran pada kegiatan ini.', 409);
            }
            if ($activity['status'] !== 'active') {
                throw new ActivityRegistrationException('REGISTRATION_CLOSED', 'Pendaftaran kegiatan ini sudah ditutup.', 409);
            }
            // Evaluasi waktu setelah kunci didapat, termasuk jika sempat menunggu transaksi lain.
            $statement = $this->conn->prepare("SELECT (a.mulai_at > NOW() AND
                    (a.batas_pendaftaran_at IS NULL OR a.batas_pendaftaran_at > NOW())) AS registration_open,
                    (SELECT COUNT(*) FROM activity_registrations r
                     WHERE r.activity_id = a.id AND r.status IN ('pending', 'accepted')) AS reserved
                FROM activities a WHERE a.id = ?");
            $statement->bind_param('i', $activityId);
            $statement->execute();
            $availability = $statement->get_result()->fetch_assoc();
            if (!$availability['registration_open']) {
                throw new ActivityRegistrationException('REGISTRATION_CLOSED', 'Pendaftaran kegiatan ini sudah ditutup.', 409);
            }
            $reserved = (int) $availability['reserved'];
            if ($reserved >= (int) $activity['kuota']) {
                throw new ActivityRegistrationException('ACTIVITY_FULL', 'Kuota kegiatan sudah penuh.', 409);
            }

            $statement = $this->conn->prepare("INSERT INTO activity_registrations (activity_id, user_id, status) VALUES (?, ?, 'pending')");
            $statement->bind_param('ii', $activityId, $userId);
            $statement->execute();
            $registrationId = (int) $this->conn->insert_id;
            Notification::record($this->conn, (int) $activity['organizer_id'], 'registration:' . $registrationId, 'Pendaftar baru',
                'Ada pengajuan pendaftaran baru pada kegiatan: ' . $activity['judul'], 'pendaftar-kegiatan.php?activity_id=' . $activityId . '&registration_id=' . $registrationId);
            $this->conn->commit();
            return ['id' => $registrationId, 'status' => 'pending'];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }
}
