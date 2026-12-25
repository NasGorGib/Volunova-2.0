<?php
require_once __DIR__ . '/../support/ActivityStatus.php';
class AdminDashboard
{
    private mysqli $conn;

    public function __construct(mysqli $conn) { $this->conn = $conn; }

    public function read(array $query): array
    {
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            $result = $this->readSnapshot($query, ActivityStatus::sql('a', $asOf));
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
        // Reuse the public/owner presentation for dates; no reservation data is changed.
        return Activity::present($row + ['accepted' => 0, 'pending' => 0, 'reserved' => 0,
            'registration_id' => null, 'registration_status' => null, 'registered_at' => null, 'registration_open' => false])
            + ['reviewer_name' => $row['reviewer_name']];
    }
}
