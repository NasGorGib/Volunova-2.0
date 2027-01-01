<?php
/**
 * @project Volunova
 * Mengelola operasi Akun pada Volunova.
 */
class Akun
{
    public const ROLE_VOLUNTEER = 'volunteer';
    public const ROLE_ORGANIZER = 'organizer';
    public const ROLE_ADMIN = 'admin';
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function isExist(string $nama, string $email): bool
    {
        $st = $this->conn->prepare('SELECT id FROM users WHERE nama = ? OR email = ? LIMIT 1');
        $st->bind_param('ss', $nama, $email);
        $st->execute();
        return $st->get_result()->num_rows > 0;
    }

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

    /** Menetapkan peran sekali untuk akun aktif, termasuk saat permintaan yang sama dikirim ulang. */
    public function pilihPeran(int $userId, string $role): ?array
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

    /** Memproses data formulir dan mengirim hasil autentikasi. */
    public function registrasi(array $d): void
    {
        $nama  = is_string($d['name'] ?? null) ? trim($d['name']) : '';
        $email = is_string($d['email'] ?? null) ? trim($d['email']) : '';
        $pw    = is_string($d['password'] ?? null) ? $d['password'] : '';
        $cf    = is_string($d['password_confirmation'] ?? null) ? $d['password_confirmation'] : '';

        // Validasi pada server mengikuti aturan di formulir.
        if (!preg_match('/^[A-Za-z0-9_]{6,30}$/', $nama))
            out(false, 'Username harus 6-30 karakter: huruf, angka, underscore.', [], 422);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100)
            out(false, 'Format email tidak valid.', [], 422);
        if (strlen($pw) < 8 || preg_match('/\s/', $pw) || !preg_match('/[A-Z]/', $pw) || !preg_match('/[^A-Za-z0-9\s]/', $pw))
            out(false, 'Kata sandi minimal 8 karakter, tanpa spasi, ada huruf kapital dan karakter spesial.', [], 422);
        if ($pw !== $cf)
            out(false, 'Konfirmasi kata sandi tidak cocok.', [], 422);

        try {
            // Periksa apakah nama pengguna atau alamat surel sudah dipakai.
            $st = $this->conn->prepare('SELECT id FROM users WHERE nama = ? OR email = ? LIMIT 1');
            $st->bind_param('ss', $nama, $email);
            $st->execute();
            if ($st->get_result()->num_rows > 0)
                out(false, 'Username atau email sudah terdaftar.', [], 409);

            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $st = $this->conn->prepare('INSERT INTO users (nama, email, password) VALUES (?, ?, ?)');
            $st->bind_param('sss', $nama, $email, $hash);
            $st->execute();
            out(true, 'Pendaftaran berhasil! Mengalihkan ke halaman login...');
        } catch (Throwable $e) {
            out(false, 'Gagal menyimpan akun.', [], 500);
        }
    }

    /** Memproses data formulir dan mengirim hasil autentikasi. */
    public function login(array $d): void
    {
        $id = is_string($d['login'] ?? null) ? trim($d['login']) : '';
        $pw = is_string($d['password'] ?? null) ? $d['password'] : '';
        if ($id === '' || $pw === '') out(false, 'Username/email dan kata sandi wajib diisi.', [], 422);

        try {
            $this->conn->begin_transaction();
            $st = $this->conn->prepare('SELECT id, nama, password, role, account_status, session_generation FROM users WHERE nama = ? OR email = ? LIMIT 1 FOR SHARE');
            $st->bind_param('ss', $id, $id);
            $st->execute();
            $u = $st->get_result()->fetch_assoc();

            if (!$u || !password_verify($pw, $u['password'])) {
                $this->conn->rollback();
                out(false, 'Username/email atau kata sandi salah.', [], 401);
            }
            if ($u['account_status'] !== 'active') {
                $this->conn->rollback();
                out(false, 'Akun Anda dinonaktifkan. Hubungi Admin untuk informasi lebih lanjut.', ['code' => 'ACCOUNT_INACTIVE'], 403);
            }

            session_regenerate_id(true);
            $_SESSION = ['user_id' => $u['id'], 'nama' => $u['nama'], 'session_generation' => (int) $u['session_generation']];
            $this->conn->commit();
            out(true, 'Berhasil masuk.', ['role' => $u['role'], 'roleSelectionRequired' => $u['role'] === null]);
        } catch (Throwable $e) {
            $this->conn->rollback();
            out(false, 'Terjadi kesalahan server.', [], 500);
        }
    }

    /** Mengakhiri sesi akun pada perangkat ini. */
    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
