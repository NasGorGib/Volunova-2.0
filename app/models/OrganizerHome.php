<?php
require_once __DIR__ . '/../support/ActivityCategory.php';
require_once __DIR__ . '/../support/ActivityStatus.php';

class OrganizerHome
{
    public const FILTERS = ['all', 'draft', 'pending', 'approved', 'rejected'];
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function read(int $organizerId, string $filter): array
    {
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            $stats = array_fill_keys(self::FILTERS, 0);
            $statement = $this->conn->prepare('SELECT publication_status, COUNT(*) AS total FROM activities
                WHERE organizer_id = ? AND deleted_at IS NULL GROUP BY publication_status');
            $statement->bind_param('i', $organizerId); $statement->execute();
            foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $stats[$row['publication_status']] = (int) $row['total'];
                $stats['all'] += (int) $row['total'];
            }
            $status = ActivityStatus::sql('a', $asOf);
            $statement = $this->conn->prepare("SELECT id, judul, ringkas, lokasi, mulai_at, selesai_at,
                    category, kuota, publication_status, $status AS status FROM activities a
                WHERE organizer_id = ? AND deleted_at IS NULL AND (? = 'all' OR publication_status = ?)
                ORDER BY created_at DESC, id DESC LIMIT 6");
            $statement->bind_param('iss', $organizerId, $filter, $filter); $statement->execute();
            $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            $counts = [];
            if ($rows) {
                // Aggregate only the six selected IDs; never return participant identities.
                $ids = array_column($rows, 'id');
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $statement = $this->conn->prepare("SELECT activity_id, SUM(status = 'pending') AS pending,
                    SUM(status = 'accepted') AS accepted FROM activity_registrations
                    WHERE activity_id IN ($placeholders) AND status IN ('pending', 'accepted') GROUP BY activity_id");
                $statement->bind_param(str_repeat('i', count($ids)), ...$ids); $statement->execute();
                foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $count) $counts[(int) $count['activity_id']] = $count;
            }
            $zone = new DateTimeZone('Asia/Jakarta');
            $activities = [];
            foreach ($rows as $row) {
                $start = new DateTimeImmutable($row['mulai_at'], $zone);
                $end = $row['selesai_at'] ? new DateTimeImmutable($row['selesai_at'], $zone) : null;
                $schedule = $row['status'] === 'completed' ? 'Selesai' : ($row['mulai_at'] > $asOf ? 'Belum dimulai'
                    : (($row['selesai_at'] ?? $row['mulai_at']) <= $asOf ? 'Waktu telah berakhir' : 'Sedang berlangsung'));
                $count = $counts[(int) $row['id']] ?? [];
                $activities[] = ['id' => (int) $row['id'], 'judul' => $row['judul'], 'ringkas' => $row['ringkas'],
                    'lokasi' => $row['lokasi'], 'category_label' => ActivityCategory::label($row['category']),
                    'mulai' => $start->format(DATE_ATOM), 'tanggal_label' => $start->format('d/m/Y'),
                    'waktu_label' => $start->format('H:i') . ($end ? ' - ' . $end->format($start->format('Y-m-d') === $end->format('Y-m-d') ? 'H:i' : 'd/m/Y H:i') : '') . ' WIB',
                    'kuota' => (int) $row['kuota'], 'pengajuan_menunggu' => (int) ($count['pending'] ?? 0),
                    'peserta_diterima' => (int) ($count['accepted'] ?? 0), 'publication_status' => $row['publication_status'],
                    'status' => $row['status'], 'jadwal_label' => $schedule];
            }
            $this->conn->commit();
            return ['activities' => $activities, 'stats' => $stats, 'filter' => $filter, 'total' => $stats[$filter]];
        } catch (Throwable $error) {
            $this->conn->rollback(); throw $error;
        }
    }
}
