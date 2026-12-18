<?php
class ActivityRecommendation
{
    private mysqli $conn;

    public function __construct(mysqli $conn) { $this->conn = $conn; }

    public function read(int $userId): array
    {
        $this->conn->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            $statement = $this->conn->prepare('SELECT domisili FROM profiles WHERE user_id=?');
            $statement->bind_param('i', $userId); $statement->execute();
            $domisili = trim($statement->get_result()->fetch_assoc()['domisili'] ?? '');
            $statement = $this->conn->prepare("SELECT DISTINCT a.category FROM activity_registrations r
                JOIN activities a ON a.id=r.activity_id WHERE r.user_id=? AND r.status='accepted'
                AND r.attendance_status='present' AND a.organizer_id IS NOT NULL AND r.attendance_recorded_by=a.organizer_id
                AND a.deleted_at IS NULL AND a.publication_status='approved' AND a.status IN ('active','completed')
                AND COALESCE(a.selesai_at,a.mulai_at)<=? AND a.category IS NOT NULL ORDER BY a.category");
            $statement->bind_param('is', $userId, $asOf); $statement->execute();
            $categories = array_column($statement->get_result()->fetch_all(MYSQLI_ASSOC), 'category');
            $activities = (new Activity($this->conn))->recommendedForUser($userId, $domisili, $categories, $asOf);
            $this->conn->commit();
            return ['activities' => $activities, 'basis' => ['has_location' => $domisili !== '', 'has_history' => (bool) $categories],
                'as_of_label' => (new DateTimeImmutable($asOf, new DateTimeZone('Asia/Jakarta')))->format('d/m/Y H:i:s') . ' WIB'];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }
}
