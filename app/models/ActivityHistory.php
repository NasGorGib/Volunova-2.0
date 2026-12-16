<?php
class ActivityHistoryException extends RuntimeException
{
}

class ActivityHistory
{
    private mysqli $conn;
    private const PAGE_SIZE = 20;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function read(int $userId, array $query): array
    {
        $filter = $query['filter'] ?? 'all';
        $rawPage = $query['page'] ?? 1;
        $page = is_int($rawPage) || is_string($rawPage)
            ? filter_var($rawPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) : false;
        if (!in_array($filter, ['all', 'present', 'absent', 'unmarked'], true) || $page === false) {
            throw new ActivityHistoryException('Filter atau halaman riwayat tidak valid.', 422);
        }
        // One read-only snapshot keeps counts and cards consistent during attendance corrections.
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
            $activities = array_map([$this, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC));
            $this->conn->commit();
            return ['activities' => $activities, 'stats' => $stats, 'filter' => $filter, 'page' => $page, 'pages' => $pages, 'total' => $total];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    private function present(array $row): array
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
}
