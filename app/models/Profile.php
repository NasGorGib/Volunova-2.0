<?php
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/AccountVerificationRequest.php';
// ENTITY: Profile (mewakili tabel `profiles`, satu baris per akun)
class Profile
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    // Ambil profil milik akun, atau null jika belum pernah diisi
    public function findByUser(int $userId): ?array
    {
        $st = $this->conn->prepare('SELECT nama_lengkap, nim, universitas, jurusan, telepon, domisili FROM profiles WHERE user_id = ? LIMIT 1');
        $st->bind_param('i', $userId);
        $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }

    // Profil dianggap lengkap jika sudah tersimpan (data hanya tersimpan jika valid)
    public function isComplete(int $userId): bool
    {
        try {
            return $this->findByUser($userId) !== null;
        } catch (Throwable $e) {
            return false;
        }
    }

    // Cek apakah NIM sudah dipakai akun lain
    public function isNimTaken(string $nim, int $userId): bool
    {
        $st = $this->conn->prepare('SELECT user_id FROM profiles WHERE nim = ? AND user_id <> ? LIMIT 1');
        $st->bind_param('si', $nim, $userId);
        $st->execute();
        return $st->get_result()->num_rows > 0;
    }

    // Simpan profil baru atau perbarui yang sudah ada
    public function save(int $userId, array $d): bool
    {
        $this->conn->begin_transaction();
        try {
            if (!User::canAct(User::lockForAction($this->conn, $userId, true))) {
                throw new RuntimeException('Akun tidak aktif atau sesi telah berakhir.');
            }
            $before = $this->findByUser($userId);
            $changed = $before === null;
            foreach (['nama_lengkap','nim','universitas','jurusan','telepon','domisili'] as $field) {
                if (($before[$field] ?? null) !== $d[$field]) $changed = true;
            }
            $st = $this->conn->prepare(
                'INSERT INTO profiles (user_id, nama_lengkap, nim, universitas, jurusan, telepon, domisili) VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap), nim = VALUES(nim), universitas = VALUES(universitas),
                 jurusan = VALUES(jurusan), telepon = VALUES(telepon), domisili = VALUES(domisili)'
            );
            $st->bind_param('issssss', $userId, $d['nama_lengkap'], $d['nim'], $d['universitas'], $d['jurusan'], $d['telepon'], $d['domisili']);
            $st->execute();
            if ($changed) {
                $st = $this->conn->prepare('SELECT verification_status, account_version FROM users WHERE id=?');
                $st->bind_param('i', $userId); $st->execute();
                $account = $st->get_result()->fetch_assoc();
                $st = $this->conn->prepare("UPDATE users SET verification_status='unverified', verified_at=NULL, verified_by=NULL, account_version=account_version+1 WHERE id=?");
                $st->bind_param('i', $userId); $st->execute();
                AccountVerificationRequest::invalidateLocked($this->conn, $userId);
                if ($account['verification_status'] === 'verified') {
                    $version = (int) $account['account_version'] + 1;
                    $token = bin2hex(random_bytes(32));
                    $hash = hash('sha256', $token);
                    $st = $this->conn->prepare("INSERT INTO account_verification_changes (user_id,actor_id,action,before_status,after_status,resulting_version,reason,operation_token,request_hash)
                        VALUES (?,?,'profile_changed','verified','unverified',?,'Profil berubah; perlu ditinjau ulang oleh Admin.',?,?)");
                    $st->bind_param('iiiss', $userId, $userId, $version, $token, $hash); $st->execute();
                    Notification::record($this->conn, $userId, 'profile-verification:' . $userId . ':' . $version,
                        'Profil perlu ditinjau ulang', 'Perubahan informasi pribadi membatalkan tanda verifikasi akun sebelumnya.', 'volunova-profile.html');
                }
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            return false;
        }
    }
}
