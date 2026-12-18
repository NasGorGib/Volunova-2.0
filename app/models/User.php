<?php
// ENTITY: User (mewakili tabel `users`)
class User
{
    public const ROLE_VOLUNTEER = 'volunteer';
    public const ROLE_ORGANIZER = 'organizer';
    public const ROLE_ADMIN = 'admin';

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Cek apakah username atau email sudah dipakai
    public function isExist(string $nama, string $email): bool
    {
        $st = $this->conn->prepare('SELECT id FROM users WHERE nama = ? OR email = ? LIMIT 1');
        $st->bind_param('ss', $nama, $email);
        $st->execute();
        return $st->get_result()->num_rows > 0;
    }

    // Simpan akun baru (kata sandi sudah dalam bentuk hash)
    public function save(string $nama, string $email, string $passwordHash): bool
    {
        try {
            $st = $this->conn->prepare('INSERT INTO users (nama, email, password) VALUES (?, ?, ?)');
            $st->bind_param('sss', $nama, $email, $passwordHash);
            $st->execute();
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    // Ambil username dan email berdasarkan id akun
    public function findById(int $id): ?array
    {
        $st = $this->conn->prepare('SELECT id, nama, email, role, account_status, session_generation, account_version, verification_status, verified_at FROM users WHERE id = ? LIMIT 1');
        $st->bind_param('i', $id);
        $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }

    public static function isValidRole($role): bool
    {
        return in_array($role, [self::ROLE_VOLUNTEER, self::ROLE_ORGANIZER, self::ROLE_ADMIN], true);
    }

    public static function isSelectableRole($role): bool
    {
        return in_array($role, [self::ROLE_VOLUNTEER, self::ROLE_ORGANIZER], true);
    }

    // Called after a locking read in every user mutation, including requests waiting on locks.
    public static function canAct(?array $account, ?string $role = null): bool
    {
        if (!$account || $account['account_status'] !== 'active' || ($role !== null && $account['role'] !== $role)) return false;
        return !isset($_SESSION['user_id']) || (int) $_SESSION['user_id'] !== (int) $account['id']
            || (int) ($_SESSION['session_generation'] ?? 0) === (int) $account['session_generation'];
    }

    public static function lockForAction(mysqli $conn, int $id, bool $exclusive = false): ?array
    {
        $statement = $conn->prepare('SELECT id, role, account_status, session_generation FROM users WHERE id = ?' . ($exclusive ? ' FOR UPDATE' : ' FOR SHARE'));
        $statement->bind_param('i', $id);
        $statement->execute();
        return $statement->get_result()->fetch_assoc() ?: null;
    }

    // Conditional UPDATE makes the first choice permanent, including concurrent requests.
    public function chooseRole(int $userId, string $role): ?array
    {
        if (!self::isSelectableRole($role)) {
            throw new InvalidArgumentException('Peran tidak valid.');
        }
        $this->conn->begin_transaction();
        try {
            if (!self::canAct(self::lockForAction($this->conn, $userId, true))) throw new RuntimeException('Akun tidak aktif atau sesi telah berakhir.');
            $statement = $this->conn->prepare('UPDATE users SET role = ?, account_version = account_version + 1 WHERE id = ? AND role IS NULL');
            $statement->bind_param('si', $role, $userId);
            $statement->execute();
            $account = $this->findById($userId);
            $this->conn->commit();
            return $account;
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }
}
