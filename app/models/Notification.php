<?php
require_once __DIR__ . '/User.php';

class Notification
{
    private mysqli $conn;
    public function __construct(mysqli $conn) { $this->conn = $conn; }

    // Called inside the source transaction, after the operation's replay guard.
    public static function record(mysqli $conn, int $userId, string $key, string $title, string $body, string $destination): void
    {
        if ($userId < 1) return; // Legacy/demo activities have no guessed owner.
        if (!preg_match('/^(?:(?:admin|admin-pengguna|kegiatan-saya)\.php\?id=\d+|pendaftar-kegiatan\.php\?activity_id=\d+(?:&registration_id=\d+)?|volunova-kegiatan-detail\.html\?id=\d+|riwayat-kegiatan\.php|volunova-profile\.html|peran\.php)$/D', $destination)) {
            throw new InvalidArgumentException('Invalid notification destination.');
        }
        $statement = $conn->prepare('INSERT INTO user_notifications (user_id,event_key,title,body,destination) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id');
        $statement->bind_param('issss', $userId, $key, $title, $body, $destination);
        $statement->execute();
    }

    public static function forAdmins(mysqli $conn, string $key, string $title, string $body, string $destination): void
    {
        $rows = $conn->query("SELECT id FROM users WHERE role='admin' AND account_status='active' ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $row) self::record($conn, (int) $row['id'], $key, $title, $body, $destination);
    }

    public function unreadCount(int $userId): int
    {
        $statement = $this->conn->prepare('SELECT COUNT(*) FROM user_notifications WHERE user_id=? AND read_at IS NULL');
        $statement->bind_param('i', $userId); $statement->execute();
        return (int) $statement->get_result()->fetch_row()[0];
    }

    public function read(int $userId, int $page = 1): array
    {
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $statement = $this->conn->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(read_at IS NULL),0) AS unread FROM user_notifications WHERE user_id=?');
            $statement->bind_param('i', $userId); $statement->execute();
            $stats = $statement->get_result()->fetch_assoc();
            $pages = max(1, (int) ceil((int) $stats['total'] / 20));
            $page = min(max(1, $page), $pages); $offset = ($page - 1) * 20;
            $statement = $this->conn->prepare('SELECT id,title,body,destination,created_at,read_at FROM user_notifications WHERE user_id=? ORDER BY id DESC LIMIT 20 OFFSET ?');
            $statement->bind_param('ii', $userId, $offset); $statement->execute();
            $items = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            $this->conn->commit();
            return ['items' => $items, 'unread' => (int) $stats['unread'], 'total' => (int) $stats['total'], 'page' => $page, 'pages' => $pages];
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }

    public function markRead(int $userId, int $id): ?string
    {
        $this->conn->begin_transaction();
        try {
            if (!User::canAct(User::lockForAction($this->conn, $userId))) throw new RuntimeException('Sesi akun sudah berakhir.', 401);
            $statement = $this->conn->prepare('SELECT destination FROM user_notifications WHERE id=? AND user_id=? FOR UPDATE');
            $statement->bind_param('ii', $id, $userId); $statement->execute();
            $row = $statement->get_result()->fetch_assoc();
            if ($row) {
                $statement = $this->conn->prepare('UPDATE user_notifications SET read_at=NOW() WHERE id=? AND user_id=? AND read_at IS NULL');
                $statement->bind_param('ii', $id, $userId); $statement->execute();
            }
            $this->conn->commit();
            return $row['destination'] ?? null;
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }
}
