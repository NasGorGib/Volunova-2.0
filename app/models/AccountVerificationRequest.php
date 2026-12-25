<?php
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Notification.php';

class VerificationRequestException extends RuntimeException
{
    public string $reason;
    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class AccountVerificationRequest
{
    private mysqli $conn;
    public function __construct(mysqli $conn) { $this->conn = $conn; }

    public static function profileHash(array $profile): string
    {
        $values = [];
        foreach (['nama_lengkap','nim','universitas','jurusan','telepon','domisili'] as $key) $values[] = $profile[$key] ?? '';
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    // May also be called inside the directory's read-only snapshot. Never selects image bytes or tokens.
    public function history(int $userId): array
    {
        $statement = $this->conn->prepare('SELECT id,status,reason,created_at,resolved_at FROM account_verification_requests WHERE user_id=? ORDER BY id DESC LIMIT 20');
        $statement->bind_param('i', $userId); $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['image_url'] = $row['status'] === 'pending' ? 'ktm.php?id=' . $row['id'] : null;
        }
        return $rows;
    }

    public function read(int $userId): array
    {
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $user = (new User($this->conn))->findById($userId);
            $statement = $this->conn->prepare('SELECT nama_lengkap,nim,universitas,jurusan,telepon,domisili FROM profiles WHERE user_id=?');
            $statement->bind_param('i', $userId); $statement->execute();
            $profile = $statement->get_result()->fetch_assoc();
            $history = $this->history($userId);
            $statement = $this->conn->prepare('SELECT COUNT(*) FROM account_verification_policy_resets WHERE user_id=?');
            $statement->bind_param('i', $userId); $statement->execute();
            $reset = (bool) $statement->get_result()->fetch_row()[0];
            $this->conn->commit();
            return ['verification_status' => $user['verification_status'], 'account_version' => (int) $user['account_version'],
                'complete' => $profile && !in_array('', array_map('trim', $profile), true),
                'policy_reset' => $reset, 'history' => $history];
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }

    public function submit(int $userId, int $version, string $token, string $bytes): array
    {
        $hash = hash('sha256', $version . ':' . $bytes);
        $this->conn->begin_transaction();
        try {
            $locked = User::lockForAction($this->conn, $userId, true);
            if (!User::canAct($locked) || !User::isSelectableRole($locked['role'] ?? null)) {
                throw new VerificationRequestException('ROLE_FORBIDDEN', 'Pengajuan hanya tersedia untuk Volunteer atau Organizer aktif.', 403);
            }
            $statement = $this->conn->prepare('SELECT id,request_hash FROM account_verification_requests WHERE user_id=? AND submission_token=?');
            $statement->bind_param('is', $userId, $token); $statement->execute();
            $previous = $statement->get_result()->fetch_assoc();
            if ($previous) {
                if (!hash_equals($previous['request_hash'], $hash)) throw new VerificationRequestException('OPERATION_CONFLICT', 'Formulir sudah digunakan dengan isi berbeda. Muat ulang pengajuan.', 409);
                $this->conn->commit();
                return ['id' => (int) $previous['id'], 'replayed' => true];
            }
            $user = (new User($this->conn))->findById($userId);
            if ((int) $user['account_version'] !== $version) throw new VerificationRequestException('ACCOUNT_CONFLICT', 'Profil atau status akun berubah. Muat ulang sebelum mengajukan.', 409);
            if ($user['verification_status'] === 'verified') throw new VerificationRequestException('ALREADY_VERIFIED', 'Akun sudah terverifikasi.', 409);
            $statement = $this->conn->prepare("SELECT id FROM account_verification_requests WHERE user_id=? AND status='pending'");
            $statement->bind_param('i', $userId); $statement->execute();
            if ($statement->get_result()->fetch_assoc()) throw new VerificationRequestException('REQUEST_PENDING', 'Pengajuan sebelumnya masih menunggu Admin.', 409);
            $statement = $this->conn->prepare('SELECT nama_lengkap,nim,universitas,jurusan,telepon,domisili FROM profiles WHERE user_id=? FOR UPDATE');
            $statement->bind_param('i', $userId); $statement->execute();
            $profile = $statement->get_result()->fetch_assoc();
            if (!$profile || in_array('', array_map('trim', $profile), true)) throw new VerificationRequestException('PROFILE_REQUIRED', 'Lengkapi dan simpan profil sebelum mengajukan verifikasi.', 409);
            $fingerprint = self::profileHash($profile);
            $statement = $this->conn->prepare('INSERT INTO account_verification_requests(user_id,image_data,profile_hash,submission_token,request_hash,created_at) VALUES(?,?,?,?,?,NOW())');
            $statement->bind_param('issss', $userId, $bytes, $fingerprint, $token, $hash); $statement->execute();
            $id = (int) $this->conn->insert_id;
            $statement = $this->conn->prepare('UPDATE users SET account_version=account_version+1 WHERE id=?');
            $statement->bind_param('i', $userId); $statement->execute();
            Notification::forAdmins($this->conn, 'ktm-request:' . $id, 'Pengajuan verifikasi KTM',
                'Ada pengajuan verifikasi akun yang perlu ditinjau.', 'admin-pengguna.php?id=' . $userId);
            $this->conn->commit();
            return ['id' => $id, 'replayed' => false];
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }

    // Caller owns the user's exclusive lock. Profile changes invalidate the pending review and erase its image.
    public static function invalidateLocked(mysqli $conn, int $userId): void
    {
        $statement = $conn->prepare("UPDATE account_verification_requests SET status='superseded',image_data=NULL,resolved_at=NOW(),reason='Profil berubah. Unggah KTM dan ajukan verifikasi kembali.' WHERE user_id=? AND status='pending'");
        $statement->bind_param('i', $userId); $statement->execute();
        if ($statement->affected_rows) Notification::record($conn, $userId, 'ktm-profile:' . $userId . ':' . (new User($conn))->findById($userId)['account_version'],
            'Pengajuan verifikasi perlu diperbarui', 'Profil berubah. Foto KTM pengajuan lama dihapus; ajukan kembali dengan data terbaru.', 'volunova-profile.html');
    }

    public function image(int $actorId, string $role, int $id): ?string
    {
        // Include ownership and pending state in the same query, never trust a user_id from the URL.
        $statement = $this->conn->prepare("SELECT image_data FROM account_verification_requests WHERE id=? AND status='pending' AND (user_id=? OR ?='admin')");
        $statement->bind_param('iis', $id, $actorId, $role); $statement->execute();
        return $statement->get_result()->fetch_assoc()['image_data'] ?? null;
    }
}
