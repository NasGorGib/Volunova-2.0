<?php
/**
 * @project Volunova
 * Mengelola operasi Kehadiran pada Volunova.
 */
class Kehadiran
{
    private const PAGE_SIZE = 20;
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Mengambil peserta yang pendaftarannya diterima beserta status kehadiran. */
    public function lihatPeserta(int $organizerId, int $activityId, array $query): array
    {
        $activity = (new Kegiatan($this->conn))->findForOrganizer($activityId, $organizerId);
        if (!$activity) {
            throw new AttendanceException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akun Anda.', 404);
        }
        $statement = $this->conn->prepare("SELECT (publication_status = 'approved' AND status IN ('active', 'completed')
            AND COALESCE(selesai_at, mulai_at) <= NOW()) AS attendance_open FROM activities WHERE id = ?");
        $statement->bind_param('i', $activityId);
        $statement->execute();
        $open = (bool) $statement->get_result()->fetch_assoc()['attendance_open'];
        $statement = $this->conn->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(attendance_status = 'unmarked'), 0) AS unmarked,
            COALESCE(SUM(attendance_status = 'present'), 0) AS present, COALESCE(SUM(attendance_status = 'absent'), 0) AS absent
            FROM activity_registrations WHERE activity_id = ? AND status = 'accepted'");
        $statement->bind_param('i', $activityId);
        $statement->execute();
        $stats = array_map('intval', $statement->get_result()->fetch_assoc());
        $base = "SELECT r.id, r.activity_id, r.attendance_status, r.attendance_version, r.attendance_recorded_at,
            u.nama AS username, p.nama_lengkap, p.universitas, p.jurusan, p.domisili, recorder.nama AS recorder_name
            FROM activity_registrations r JOIN users u ON u.id = r.user_id
            LEFT JOIN profiles p ON p.user_id = r.user_id LEFT JOIN users recorder ON recorder.id = r.attendance_recorded_by
            WHERE r.activity_id = ? AND r.status = 'accepted'";
        $result = ['activity' => $activity, 'stats' => $stats, 'attendance_open' => $open];
        if (array_key_exists('registration_id', $query)) {
            $id = self::integer($query['registration_id'], 1);
            if ($id === false) {
                throw new AttendanceException('INVALID_REGISTRATION', 'ID peserta tidak valid.', 422);
            }
            $statement = $this->conn->prepare($base . ' AND r.id = ?');
            $statement->bind_param('ii', $activityId, $id);
            $statement->execute();
            $registration = $statement->get_result()->fetch_assoc();
            if (!$registration) {
                throw new AttendanceException('PARTICIPANT_NOT_FOUND', 'Peserta diterima tidak ditemukan pada kegiatan ini.', 404);
            }
            $statement = $this->conn->prepare('SELECT c.version, c.from_status, c.to_status, c.recorded_at, u.nama AS recorder_name
                FROM activity_attendance_changes c JOIN users u ON u.id = c.recorded_by
                WHERE c.registration_id = ? ORDER BY c.version DESC LIMIT 20');
            $statement->bind_param('i', $id);
            $statement->execute();
            return $result + ['registration' => $this->present($registration), 'history' => $statement->get_result()->fetch_all(MYSQLI_ASSOC)];
        }
        $filter = $query['filter'] ?? 'all';
        $page = self::integer($query['page'] ?? 1, 1);
        if (!in_array($filter, ['all', 'unmarked', 'present', 'absent'], true) || $page === false || $page > 1000000) {
            throw new AttendanceException('INVALID_FILTER', 'Filter atau halaman peserta tidak valid.', 422);
        }
        $total = $filter === 'all' ? $stats['total'] : $stats[$filter];
        $offset = ($page - 1) * self::PAGE_SIZE;
        $statement = $this->conn->prepare($base . " AND (? = 'all' OR r.attendance_status = ?) ORDER BY u.nama, r.id LIMIT 20 OFFSET ?");
        $statement->bind_param('issi', $activityId, $filter, $filter, $offset);
        $statement->execute();
        return $result + ['registrations' => array_map([$this, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC)),
            'filter' => $filter, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PAGE_SIZE)), 'total' => $total];
    }

    /** Mencatat kehadiran, audit perubahan dan status sertifikat dalam transaksi yang sama. */
    public function catat(int $organizerId, int $activityId, int $registrationId, int $version, string $attendance): array
    {
        if (!in_array($attendance, ['present', 'absent'], true)) {
            throw new AttendanceException('INVALID_ATTENDANCE', 'Pilih Hadir atau Tidak hadir.', 422);
        }
        $this->conn->begin_transaction();
        try {
            if (!Akun::canAct(Akun::lockForAction($this->conn, $organizerId), 'organizer')) {
                throw new AttendanceException('ROLE_FORBIDDEN', 'Pencatatan kehadiran hanya untuk Organizer.', 403);
            }
            // Pertahankan urutan kunci yang sama dengan penerimaan dan publikasi: kegiatan terlebih dahulu, lalu pendaftaran.
            $statement = $this->conn->prepare('SELECT organizer_id, status, publication_status, judul FROM activities WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $activityId);
            $statement->execute();
            $activity = $statement->get_result()->fetch_assoc();
            if (!$activity || (int) $activity['organizer_id'] !== $organizerId) {
                throw new AttendanceException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akun Anda.', 404);
            }
            $statement = $this->conn->prepare('SELECT id, activity_id, user_id, status, attendance_status, attendance_version,
                attendance_recorded_at FROM activity_registrations WHERE id = ? AND activity_id = ? FOR UPDATE');
            $statement->bind_param('ii', $registrationId, $activityId);
            $statement->execute();
            $registration = $statement->get_result()->fetch_assoc();
            if (!$registration || $registration['status'] !== 'accepted') {
                throw new AttendanceException('PARTICIPANT_NOT_FOUND', 'Peserta diterima tidak ditemukan pada kegiatan ini.', 404);
            }
            $storedVersion = (int) $registration['attendance_version'];
            // Pengiriman ulang formulir awal atau penyimpanan tanpa perubahan tidak menambah entri riwayat.
            if ($registration['attendance_status'] === $attendance && ($storedVersion === $version + 1 || $storedVersion === $version)) {
                (new Sertifikat($this->conn))->selaraskanStatus($registrationId);
                $this->conn->commit();
                return $this->snapshot($registration);
            }
            if ($storedVersion !== $version) {
                throw new AttendanceException('ATTENDANCE_CONFLICT', 'Kehadiran telah berubah. Muat ulang detail sebelum menyimpan koreksi.', 409);
            }
            // Baca waktu basis data setelah kedua kunci diperoleh. Jam peramban tidak digunakan.
            $statement = $this->conn->prepare('SELECT (COALESCE(selesai_at, mulai_at) <= NOW()) AS ready FROM activities WHERE id = ?');
            $statement->bind_param('i', $activityId);
            $statement->execute();
            $ready = (bool) $statement->get_result()->fetch_assoc()['ready'];
            if ($activity['publication_status'] !== 'approved' || !in_array($activity['status'], ['active', 'completed'], true) || !$ready) {
                throw new AttendanceException('ATTENDANCE_CLOSED', 'Kehadiran dapat dicatat setelah waktu selesai kegiatan; jika kosong, sejak waktu mulai.', 409);
            }
            $statement = $this->conn->prepare('UPDATE activity_registrations SET attendance_status = ?, attendance_version = attendance_version + 1,
                attendance_recorded_at = NOW(), attendance_recorded_by = ? WHERE id = ? AND activity_id = ?');
            $statement->bind_param('siii', $attendance, $organizerId, $registrationId, $activityId);
            $statement->execute();
            $from = $registration['attendance_status'];
            $statement = $this->conn->prepare('INSERT INTO activity_attendance_changes
                (registration_id, version, from_status, to_status, recorded_at, recorded_by)
                SELECT id, attendance_version, ?, attendance_status, attendance_recorded_at, attendance_recorded_by
                FROM activity_registrations WHERE id = ?');
            $statement->bind_param('si', $from, $registrationId);
            $statement->execute();
            $statement = $this->conn->prepare('SELECT id, activity_id, attendance_status, attendance_version, attendance_recorded_at
                FROM activity_registrations WHERE id = ?');
            $statement->bind_param('i', $registrationId);
            $statement->execute();
            $updated = $statement->get_result()->fetch_assoc();
            Notifikasi::buat($this->conn, (int) $registration['user_id'], 'attendance:' . $registrationId . ':' . (int) $updated['attendance_version'],
                'Kehadiran diperbarui', 'Organizer mencatat kehadiran Anda sebagai ' . ($attendance === 'present' ? 'Hadir' : 'Tidak hadir') . ' pada kegiatan: ' . $activity['judul'], 'riwayat-kegiatan.php');
            (new Sertifikat($this->conn))->selaraskanStatus($registrationId);
            $this->conn->commit();
            return $this->snapshot($updated);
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
        $row['attendance_version'] = (int) $row['attendance_version'];
        return $row;
    }

    private function snapshot(array $row): array
    {
        return ['id' => (int) $row['id'], 'activity_id' => (int) $row['activity_id'], 'attendance_status' => $row['attendance_status'],
            'attendance_version' => (int) $row['attendance_version'], 'attendance_recorded_at' => $row['attendance_recorded_at']];
    }

    /** Memperbarui keputusan kehadiran berdasarkan versi terakhir yang dilihat Organizer. */
    public function koreksi(int $organizerId, int $activityId, int $id, int $version, string $attendance): array
    {
        return $this->catat($organizerId, $activityId, $id, $version, $attendance);
    }
}
