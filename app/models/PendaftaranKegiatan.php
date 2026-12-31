<?php
/**
 * @project Volunova
 * Mengelola operasi PendaftaranKegiatan pada Volunova.
 */
class PendaftaranKegiatan
{
    private const PAGE_SIZE = 20;
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Membaca kegiatan yang telah berakhir dan pendaftarannya diterima untuk satu Volunteer. */
    public function lihatRiwayat(int $userId, array $query): array
    {
        $filter = $query['filter'] ?? 'all';
        $rawPage = $query['page'] ?? 1;
        $page = is_int($rawPage) || is_string($rawPage)
            ? filter_var($rawPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) : false;
        if (!in_array($filter, ['all', 'present', 'absent', 'unmarked'], true) || $page === false) {
            throw new ActivityHistoryException('Filter atau halaman riwayat tidak valid.', 422);
        }
        // Ambil hitungan dan kartu dalam satu pembacaan konsisten tanpa penulisan saat kehadiran dikoreksi.
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            $joins = ' FROM activity_registrations r JOIN activities a ON a.id = r.activity_id';
            $where = " WHERE r.user_id = ? AND r.status = 'accepted' AND a.publication_status = 'approved'
                AND a.status IN ('active', 'completed') AND COALESCE(a.selesai_at, a.mulai_at) <= ?";
            $statement = $this->conn->prepare("SELECT COUNT(*) AS total,
                COALESCE(SUM(r.attendance_status = 'present'), 0) AS present,
                COALESCE(SUM(r.attendance_status = 'absent'), 0) AS absent,
                COALESCE(SUM(r.attendance_status = 'unmarked'), 0) AS unmarked" . $joins . $where);
            $statement->bind_param('is', $userId, $asOf);
            $statement->execute();
            $stats = array_map('intval', $statement->get_result()->fetch_assoc());
            $total = $filter === 'all' ? $stats['total'] : $stats[$filter];
            $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
            $page = min($page, $pages);
            $offset = ($page - 1) * self::PAGE_SIZE;
            $statement = $this->conn->prepare('SELECT a.id, a.judul, a.ringkas, a.organizer, a.lokasi, a.mulai_at, a.selesai_at,
                r.created_at, r.attendance_status, r.attendance_recorded_at, w.id AS award_id, w.certificate_number,
                w.status AS award_status' . $joins . ' LEFT JOIN participation_awards w ON w.registration_id = r.id AND w.user_id = r.user_id' . $where . "
                AND (? = 'all' OR r.attendance_status = ?)
                ORDER BY COALESCE(a.selesai_at, a.mulai_at) DESC, a.id DESC LIMIT 20 OFFSET ?");
            $statement->bind_param('isssi', $userId, $asOf, $filter, $filter, $offset);
            $statement->execute();
            $activities = array_map([$this, 'formatRiwayat'], $statement->get_result()->fetch_all(MYSQLI_ASSOC));
            $this->conn->commit();
            return ['activities' => $activities, 'stats' => $stats, 'filter' => $filter, 'page' => $page, 'pages' => $pages, 'total' => $total];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    private function formatRiwayat(array $row): array
    {
        $zone = new DateTimeZone('Asia/Jakarta');
        $start = new DateTimeImmutable($row['mulai_at'], $zone);
        $end = $row['selesai_at'] ? new DateTimeImmutable($row['selesai_at'], $zone) : null;
        $registered = new DateTimeImmutable($row['created_at'], $zone);
        $recorded = $row['attendance_recorded_at'] ? new DateTimeImmutable($row['attendance_recorded_at'], $zone) : null;
        return [
            'id' => (int) $row['id'], 'judul' => $row['judul'], 'ringkas' => $row['ringkas'],
            'organizer' => $row['organizer'], 'lokasi' => $row['lokasi'],
            'mulai' => $start->format(DATE_ATOM), 'selesai' => $end ? $end->format(DATE_ATOM) : null,
            'berakhir' => ($end ?? $start)->format(DATE_ATOM),
            'waktu_label' => $start->format('d/m/Y H:i') . ($end ? ' - ' . $end->format('d/m/Y H:i') : '') . ' WIB',
            'award' => $row['award_id'] ? ['id' => (int) $row['award_id'], 'certificate_number' => $row['certificate_number'],
                'status' => $row['award_status']] : null,
            'pendaftaran' => ['status' => 'accepted', 'created_at' => $registered->format(DATE_ATOM),
                'created_at_label' => $registered->format('d/m/Y H:i') . ' WIB',
                'attendance_status' => $row['attendance_status'],
                'attendance_recorded_at' => $recorded ? $recorded->format(DATE_ATOM) : null,
                'attendance_recorded_at_label' => $recorded ? $recorded->format('d/m/Y H:i') . ' WIB' : null],
        ];
    }

    /** Mengajukan pendaftaran dan mencadangkan satu slot dengan mengunci kegiatan. */
    public function daftar(int $userId, int $activityId): array
    {
        $this->conn->begin_transaction();
        try {
            if (!Akun::canAct(Akun::lockForAction($this->conn, $userId), 'volunteer')) {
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
            Notifikasi::buat($this->conn, (int) $activity['organizer_id'], 'registration:' . $registrationId, 'Pendaftar baru',
                'Ada pengajuan pendaftaran baru pada kegiatan: ' . $activity['judul'], 'pendaftar-kegiatan.php?activity_id=' . $activityId . '&registration_id=' . $registrationId);
            $this->conn->commit();
            return ['id' => $registrationId, 'status' => 'pending'];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    /** Membaca pendaftar untuk kegiatan milik Organizer dan filter yang dipilih. */
    public function lihatPendaftar(int $organizerId, int $activityId, array $query): array
    {
        $activity = (new Kegiatan($this->conn))->findForOrganizer($activityId, $organizerId);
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

    /** Menyimpan penerimaan atau penolakan sebelum kegiatan dimulai. */
    public function putuskanPendaftaran(int $organizerId, int $activityId, int $registrationId, int $version, string $decision, ?string $reason): array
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
            // Baca peran dengan penguncian agar nilai yang digunakan tetap mutakhir sebelum menunggu kunci kegiatan.
            if (!Akun::canAct(Akun::lockForAction($this->conn, $organizerId), 'organizer')) {
                throw new RegistrationReviewException('ROLE_FORBIDDEN', 'Tindakan hanya tersedia untuk Organizer.', 403);
            }
            // Pengajuan, peninjauan, dan publikasi memperoleh kunci kegiatan yang sama sebelum melakukan perubahan.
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
            Notifikasi::buat($this->conn, (int) $registration['user_id'], 'review:' . $registrationId . ':' . ($version + 1),
                $decision === 'accepted' ? 'Pendaftaran diterima' : 'Pendaftaran ditolak',
                'Organizer telah meninjau pendaftaran Anda pada kegiatan: ' . $activity['judul'] . '. Buka detail untuk melihat keputusan dan keterangannya.', 'volunova-kegiatan-detail.html?id=' . $activityId);
            $this->conn->commit();
            // Pendaftaran menunggu atau diterima memakai satu slot, sedangkan penolakan melepaskannya. Hitungan ditentukan dari status.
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
