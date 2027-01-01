<?php
/**
 * @project Volunova
 * Mengelola operasi PublikasiKegiatan pada Volunova.
 */
class PublikasiKegiatan
{

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function publicationHistoryForOrganizer(int $activityId, int $organizerId): array
    {
        $statement = $this->conn->prepare("SELECT c.before_snapshot FROM activity_management_changes c
            JOIN activities a ON a.id = c.activity_id WHERE a.id = ? AND a.organizer_id = ? AND a.deleted_at IS NULL
            AND c.action = 'edit' AND JSON_UNQUOTE(JSON_EXTRACT(c.before_snapshot, '$.publication_status')) = 'rejected'
            ORDER BY c.id DESC LIMIT 50");
        $statement->bind_param('ii', $activityId, $organizerId); $statement->execute();
        $history = [];
        foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $item) {
            $row = json_decode($item['before_snapshot'], true, 512, JSON_THROW_ON_ERROR);
            $history[] = ['judul' => $row['judul'], 'publication_version' => (int) $row['publication_version'],
                'reviewed_at' => $row['reviewed_at'], 'rejection_reason' => $row['rejection_reason']];
        }
        return $history;
    }

    /** Mengirim draft milik Organizer untuk ditinjau Admin. */
    public function ajukan(int $organizerId, int $activityId, int $version): array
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
            // Publikasi memakai kunci kegiatan yang sama dengan pendaftaran agar prosesnya tidak bertabrakan dengan pencadangan kuota.
            $statement = $this->conn->prepare('SELECT * FROM activities WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $activityId); $statement->execute();
            $row = $statement->get_result()->fetch_assoc();
            if (!$row || ($row['deleted_at'] ?? null) !== null || ($next === 'pending' && (int) $row['organizer_id'] !== $actorId)) {
                throw new PublicationException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akses akun Anda.', 404);
            }
            $storedVersion = (int) $row['publication_version'];
            if ($row['publication_status'] === $next && $storedVersion === $version + 1) {
                $this->conn->commit();
                return $this->snapshot($row); // Pengiriman ulang tetap aman jika respons sukses sebelumnya tidak diterima.
            }
            $expected = $next === 'pending' ? 'draft' : 'pending';
            if ($row['publication_status'] !== $expected || $row['status'] !== 'draft' || $storedVersion !== $version) {
                throw new PublicationException('PUBLICATION_CONFLICT', 'Status kegiatan sudah berubah. Muat ulang detail untuk melihat hasil terbaru.', 409);
            }
            if ($next !== 'rejected') {
                $this->assertRole((int) $row['organizer_id'], 'organizer');
                // Periksa waktu basis data setelah kunci diperoleh agar waktu yang dipakai tetap akurat setelah menunggu.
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
                Notifikasi::forAdmins($this->conn, $event, 'Pengajuan publikasi baru', 'Organizer mengajukan kegiatan untuk ditinjau: ' . $updated['judul'], 'admin.php?id=' . $activityId);
            } else {
                Notifikasi::buat($this->conn, (int) $updated['organizer_id'], $event, $next === 'approved' ? 'Publikasi disetujui' : 'Pengajuan publikasi ditolak',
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
        if (!Akun::canAct(Akun::lockForAction($this->conn, $id), $role)) {
            throw new PublicationException('ROLE_FORBIDDEN', 'Akun tidak memiliki peran yang diperlukan untuk tindakan ini.', 403);
        }
    }

    private function snapshot(array $row): array
    {
        return ['id' => (int) $row['id'], 'status' => $row['status'], 'publication_status' => $row['publication_status'],
            'publication_version' => (int) $row['publication_version']];
    }

    public function daftarPublikasi(array $query): array
    {
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            $result = $this->readSnapshot($query, Kegiatan::hitungStatusEfektif('a', $asOf));
            $this->conn->commit();
            return $result;
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }

    private function readSnapshot(array $query, string $status): array
    {
        $stats = $this->conn->query("SELECT (SELECT COUNT(*) FROM users) AS users,
            COUNT(*) AS activities, COALESCE(SUM(publication_status = 'pending'), 0) AS pending,
            COALESCE(SUM($status = 'active' AND publication_status = 'approved'), 0) AS active,
            COALESCE(SUM($status = 'completed'), 0) AS completed FROM activities a WHERE deleted_at IS NULL")->fetch_assoc();
        $stats = array_map('intval', $stats);
        $base = 'SELECT a.*, ' . $status . ' AS effective_status, reviewer.nama AS reviewer_name FROM activities a LEFT JOIN users reviewer ON reviewer.id = a.reviewed_by';
        if (array_key_exists('id', $query)) {
            $id = is_string($query['id']) ? filter_var($query['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
            if ($id === false) throw new PublicationException('INVALID_ACTIVITY', 'ID kegiatan tidak valid.', 422);
            $statement = $this->conn->prepare($base . ' WHERE a.id = ? AND a.deleted_at IS NULL');
            $statement->bind_param('i', $id); $statement->execute();
            $activity = $statement->get_result()->fetch_assoc();
            if (!$activity) throw new PublicationException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan.', 404);
            return ['stats' => $stats, 'activity' => $this->present($activity)];
        }
        $filter = $query['filter'] ?? 'pending';
        if (!in_array($filter, ['pending', 'approved', 'rejected', 'draft'], true)) throw new PublicationException('INVALID_FILTER', 'Filter publikasi tidak valid.', 422);
        $page = filter_var($query['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        if ($page === false) throw new PublicationException('INVALID_PAGE', 'Nomor halaman tidak valid.', 422);
        $statement = $this->conn->prepare('SELECT COUNT(*) AS total FROM activities WHERE publication_status = ? AND deleted_at IS NULL');
        $statement->bind_param('s', $filter); $statement->execute();
        $total = (int) $statement->get_result()->fetch_assoc()['total'];
        $offset = ($page - 1) * 20;
        $statement = $this->conn->prepare($base . ' WHERE a.publication_status = ? AND a.deleted_at IS NULL ORDER BY a.submitted_at, a.id LIMIT 20 OFFSET ?');
        $statement->bind_param('si', $filter, $offset); $statement->execute();
        return ['stats' => $stats, 'activities' => array_map([$this, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC)),
            'filter' => $filter, 'page' => $page, 'pages' => max(1, (int) ceil($total / 20)), 'total' => $total];
    }

    private function present(array $row): array
    {
        // Gunakan format tanggal yang sama dengan katalog dan detail milik Organizer. Data kuota tetap utuh.
        return Kegiatan::present($row + ['accepted' => 0, 'pending' => 0, 'reserved' => 0,
            'registration_id' => null, 'registration_status' => null, 'registered_at' => null, 'registration_open' => false])
            + ['reviewer_name' => $row['reviewer_name']];
    }

    /** Menerbitkan kegiatan setelah keputusan Admin dengan versi pengajuan yang sesuai. */
    public function setujui(int $adminId, int $id, int $version, ?string $reason): array
    {
        return $this->review($adminId, $id, $version, 'approved', $reason);
    }

    /** Menyimpan keputusan penolakan publikasi beserta alasan Admin. */
    public function tolak(int $adminId, int $id, int $version, ?string $reason): array
    {
        return $this->review($adminId, $id, $version, 'rejected', $reason);
    }
}
