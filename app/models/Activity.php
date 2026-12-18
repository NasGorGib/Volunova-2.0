<?php
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/../support/ActivityCategory.php';
// ENTITY: kegiatan dan ringkasan pendaftaran milik pengguna yang sedang login.
class Activity
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function allForUser(int $userId, array $filters = []): array
    {
        $conditions = ["a.status = 'active'", "a.publication_status = 'approved'", 'a.deleted_at IS NULL'];
        $parameters = [$userId];
        $types = 'i';
        if (($filters['category'] ?? 'all') === 'uncategorized') {
            $conditions[] = 'a.category IS NULL';
        } elseif (($filters['category'] ?? 'all') !== 'all') {
            $conditions[] = 'a.category = ?'; $parameters[] = $filters['category']; $types .= 's';
        }
        // Escape LIKE metacharacters independently of the connection's SQL mode.
        foreach (['q' => ['judul', 'ringkas', 'organizer'], 'lokasi' => ['lokasi']] as $key => $columns) {
            if (($filters[$key] ?? '') === '') continue;
            $pattern = '%' . strtr($filters[$key], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $matches = [];
            foreach ($columns as $column) {
                $matches[] = "a.$column LIKE ? ESCAPE '!'";
                $parameters[] = $pattern;
                $types .= 's';
            }
            $conditions[] = '(' . implode(' OR ', $matches) . ')';
        }
        // DATETIME columns have second precision; include the entire final day in WIB.
        foreach (['tanggal_dari' => ['>=', '00:00:00'], 'tanggal_sampai' => ['<=', '23:59:59']] as $key => [$operator, $time]) {
            if (($filters[$key] ?? '') === '') continue;
            $conditions[] = "a.mulai_at $operator ?";
            $parameters[] = $filters[$key] . ' ' . $time;
            $types .= 's';
        }
        $statement = $this->conn->prepare($this->selectForUser() . ' WHERE ' . implode(' AND ', $conditions) . ' ORDER BY a.mulai_at, a.id');
        $statement->bind_param($types, ...$parameters);
        $statement->execute();
        return array_map([self::class, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    public function recommendedForUser(int $userId, string $domisili, array $historyCategories, string $asOf): array
    {
        $pattern = '%' . strtr($domisili, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $historyExpression = $historyCategories ? 'candidate.category IN (' . implode(',', array_fill(0, count($historyCategories), '?')) . ')' : '0';
        $sql = "SELECT candidate.*, (candidate.lokasi LIKE ? ESCAPE '!' AND ? <> '') AS location_match,
            COALESCE($historyExpression,0) AS history_match FROM (" . $this->selectForUser() . "
            WHERE a.deleted_at IS NULL AND a.status='active' AND a.publication_status='approved'
            AND a.mulai_at>? AND (a.batas_pendaftaran_at IS NULL OR a.batas_pendaftaran_at>?)
            AND mine.id IS NULL AND a.kuota>COALESCE(seats.reserved,0)) candidate
            WHERE candidate.registration_open=1 ORDER BY location_match DESC,history_match DESC,candidate.mulai_at,candidate.id LIMIT 12";
        $parameters = array_merge([$pattern, $domisili], $historyCategories, [$userId, $asOf, $asOf]);
        $types = 'ss' . str_repeat('s', count($historyCategories)) . 'iss';
        $statement = $this->conn->prepare($sql); $statement->bind_param($types, ...$parameters); $statement->execute();
        $activities = [];
        foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $reasons = [];
            if ($row['location_match']) $reasons[] = 'Lokasi memuat domisili pada profil Anda.';
            if ($row['history_match']) $reasons[] = 'Kategori ini pernah Anda ikuti dengan status Hadir.';
            if (!$reasons) $reasons[] = 'Masih membuka pendaftaran; diurutkan menurut jadwal terdekat.';
            $activities[] = self::present($row) + ['reasons' => $reasons];
        }
        return $activities;
    }

    public function findForUser(int $activityId, int $userId): ?array
    {
        $statement = $this->conn->prepare($this->selectForUser() . " WHERE a.id = ? AND a.deleted_at IS NULL AND a.status IN ('active', 'completed') AND a.publication_status = 'approved' LIMIT 1");
        $statement->bind_param('ii', $userId, $activityId);
        $statement->execute();
        $activity = $statement->get_result()->fetch_assoc();
        return $activity ? self::present($activity) : null;
    }

    public function allForOrganizer(int $organizerId): array
    {
        $statement = $this->conn->prepare($this->selectForUser() . ' WHERE a.organizer_id = ? AND a.deleted_at IS NULL ORDER BY a.created_at DESC, a.id DESC');
        $statement->bind_param('ii', $organizerId, $organizerId);
        $statement->execute();
        return array_map([self::class, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    public function findForOrganizer(int $activityId, int $organizerId): ?array
    {
        $statement = $this->conn->prepare($this->selectForUser() . ' WHERE a.id = ? AND a.organizer_id = ? AND a.deleted_at IS NULL LIMIT 1');
        $statement->bind_param('iii', $organizerId, $activityId, $organizerId);
        $statement->execute();
        $activity = $statement->get_result()->fetch_assoc();
        return $activity ? self::present($activity) : null;
    }

    public function findCreatedByToken(int $organizerId, string $token): ?array
    {
        $statement = $this->conn->prepare($this->selectForUser() . ' WHERE a.organizer_id = ? AND a.creation_token = ? LIMIT 1');
        $statement->bind_param('iis', $organizerId, $organizerId, $token);
        $statement->execute();
        $activity = $statement->get_result()->fetch_assoc();
        return $activity ? self::present($activity) : null;
    }

    public function createDraft(int $organizerId, array $data, string $token): array
    {
        $this->conn->begin_transaction();
        try {
            if (!User::canAct(User::lockForAction($this->conn, $organizerId), 'organizer')) {
                throw new RuntimeException('Akun Organizer tidak aktif atau sesi telah berakhir.');
            }
            $category = $data['category'] ?? null;
            // The account supplies both ownership and display name. Client fields cannot publish a draft.
            // A per-form unique token makes retries safe, even when the first response was lost.
            $statement = $this->conn->prepare("INSERT INTO activities
                    (organizer_id, organizer, judul, ringkas, deskripsi, lokasi, mulai_at, selesai_at,
                     batas_pendaftaran_at, kuota, creation_token, category, status)
                SELECT users.id, users.nama, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft'
                FROM users WHERE id = ? AND role = 'organizer'
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(activities.id)");
            $statement->bind_param('sssssssissi', $data['judul'], $data['ringkas'], $data['deskripsi'], $data['lokasi'],
                $data['mulai_at'], $data['selesai_at'], $data['batas_pendaftaran_at'], $data['kuota'], $token, $category, $organizerId);
            $statement->execute();
            $created = $statement->affected_rows === 1;
            $activity = $this->findCreatedByToken($organizerId, $token);
            if (!$activity) {
                throw new RuntimeException('Akun Organizer tidak tersedia.');
            }
            $this->conn->commit();
            return ['activity' => $activity, 'created' => $created];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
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

    private function selectForUser(): string
    {
        return "SELECT a.*, COALESCE(seats.accepted, 0) AS accepted,
                    COALESCE(seats.pending, 0) AS pending, COALESCE(seats.reserved, 0) AS reserved,
                    mine.id AS registration_id, mine.status AS registration_status,
                    mine.created_at AS registered_at,
                    mine.reviewed_at AS registration_reviewed_at, mine.rejection_reason AS registration_rejection_reason,
                    mine.attendance_status, mine.attendance_recorded_at,
                    (a.status = 'active' AND a.publication_status = 'approved' AND a.mulai_at > NOW()
                      AND (a.batas_pendaftaran_at IS NULL OR a.batas_pendaftaran_at > NOW())) AS registration_open
                FROM activities a
                LEFT JOIN (SELECT activity_id, COUNT(*) AS reserved, SUM(status = 'accepted') AS accepted,
                                  SUM(status = 'pending') AS pending FROM activity_registrations
                           WHERE status IN ('pending', 'accepted') GROUP BY activity_id) seats ON seats.activity_id = a.id
                LEFT JOIN activity_registrations mine ON mine.activity_id = a.id AND mine.user_id = ?";
    }

    public static function present(array $row): array
    {
        $zone = new DateTimeZone('Asia/Jakarta');
        $start = new DateTimeImmutable($row['mulai_at'], $zone);
        $end = $row['selesai_at'] ? new DateTimeImmutable($row['selesai_at'], $zone) : null;
        $deadline = new DateTimeImmutable($row['batas_pendaftaran_at'] ?: $row['mulai_at'], $zone);
        $accepted = (int) $row['accepted'];
        $reserved = (int) $row['reserved'];
        $remaining = max(0, (int) $row['kuota'] - $reserved);
        return [
            'id' => (int) $row['id'], 'judul' => $row['judul'], 'ringkas' => $row['ringkas'],
            'category' => $row['category'] ?? null, 'category_label' => ActivityCategory::label($row['category'] ?? null),
            'content_version' => (int) ($row['content_version'] ?? 0), 'deleted' => ($row['deleted_at'] ?? null) !== null,
            'deskripsi' => $row['deskripsi'], 'organizer' => $row['organizer'], 'lokasi' => $row['lokasi'],
            'mulai' => $start->format(DATE_ATOM), 'selesai' => $end ? $end->format(DATE_ATOM) : null,
            'tanggal_label' => $start->format('d/m/Y'),
            'waktu_label' => $start->format('H:i') . ($end ? ' - ' . $end->format($start->format('Y-m-d') === $end->format('Y-m-d') ? 'H:i' : 'd/m/Y H:i') : '') . ' WIB',
            'batas_pendaftaran' => $deadline->format(DATE_ATOM),
            'batas_pendaftaran_diisi' => $row['batas_pendaftaran_at'] !== null,
            'batas_pendaftaran_label' => $deadline->format('d/m/Y H:i') . ' WIB',
            'kuota' => (int) $row['kuota'], 'peserta_diterima' => $accepted,
            'pengajuan_menunggu' => (int) $row['pending'], 'kuota_terpakai' => $reserved, 'sisa_kuota' => $remaining,
            'status' => $row['status'], 'pendaftaran_dibuka' => (bool) $row['registration_open'] && $remaining > 0,
            'publication_status' => $row['publication_status'], 'publication_version' => (int) $row['publication_version'],
            'submitted_at' => $row['submitted_at'], 'reviewed_at' => $row['reviewed_at'],
            'rejection_reason' => $row['rejection_reason'],
            'pendaftaran' => $row['registration_id'] ? [
                'id' => (int) $row['registration_id'], 'status' => $row['registration_status'],
                'created_at' => (new DateTimeImmutable($row['registered_at'], $zone))->format(DATE_ATOM),
                'reviewed_at' => $row['registration_reviewed_at'], 'rejection_reason' => $row['registration_rejection_reason'],
                'attendance_status' => $row['attendance_status'], 'attendance_recorded_at' => $row['attendance_recorded_at'],
            ] : null,
        ];
    }
}
