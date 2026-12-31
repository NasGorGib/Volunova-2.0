<?php
/**
 * @project Volunova
 * Menangani pengajuan dan keputusan verifikasi akun Volunova.
 */
class VerifikasiAkun
{

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public static function profileHash(array $profile): string
    {
        $values = [];
        foreach (['nama_lengkap','nim','universitas','jurusan','telepon','domisili'] as $key) $values[] = $profile[$key] ?? '';
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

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

    /** Membaca status akun, kelengkapan profil, dan riwayat pengajuan dalam satu pembacaan konsisten. */
    public function lihatStatus(int $userId): array
    {
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $user = (new Akun($this->conn))->findById($userId);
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

    /** Mencatat pengajuan KTM dan memberitahu Admin dalam satu transaksi. */
    public function ajukanKtm(int $userId, int $version, string $token, string $bytes): array
    {
        $hash = hash('sha256', $version . ':' . $bytes);
        $this->conn->begin_transaction();
        try {
            $locked = Akun::lockForAction($this->conn, $userId, true);
            if (!Akun::canAct($locked) || !Akun::isSelectableRole($locked['role'] ?? null)) {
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
            $user = (new Akun($this->conn))->findById($userId);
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
            Notifikasi::forAdmins($this->conn, 'ktm-request:' . $id, 'Pengajuan verifikasi KTM',
                'Ada pengajuan verifikasi akun yang perlu ditinjau.', 'admin-pengguna.php?id=' . $userId);
            $this->conn->commit();
            return ['id' => $id, 'replayed' => false];
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }

    public static function invalidateLocked(mysqli $conn, int $userId): void
    {
        $statement = $conn->prepare("UPDATE account_verification_requests SET status='superseded',image_data=NULL,resolved_at=NOW(),reason='Profil berubah. Unggah KTM dan ajukan verifikasi kembali.' WHERE user_id=? AND status='pending'");
        $statement->bind_param('i', $userId); $statement->execute();
        if ($statement->affected_rows) Notifikasi::buat($conn, $userId, 'ktm-profile:' . $userId . ':' . (new Akun($conn))->findById($userId)['account_version'],
            'Pengajuan verifikasi perlu diperbarui', 'Profil berubah. Foto KTM pengajuan lama dihapus; ajukan kembali dengan data terbaru.', 'volunova-profile.html');
    }

    public function image(int $actorId, string $role, int $id): ?string
    {
        // Periksa kepemilikan dan status pengajuan yang masih menunggu dalam kueri yang sama. Abaikan user_id dari URL.
        $statement = $this->conn->prepare("SELECT image_data FROM account_verification_requests WHERE id=? AND status='pending' AND (user_id=? OR ?='admin')");
        $statement->bind_param('iis', $id, $actorId, $role); $statement->execute();
        return $statement->get_result()->fetch_assoc()['image_data'] ?? null;
    }

    /** Memutuskan pengajuan KTM dalam transaksi Admin yang telah mengunci akun. */
    public function setujui(array $user, int $adminId, int $userId, ?int $requestId, ?string $reason): void
    {
        $this->putuskanKtm($user, $adminId, $userId, $requestId, $reason, 'verify');
    }

    /** Memutuskan pengajuan KTM dalam transaksi Admin yang telah mengunci akun. */
    public function tolak(array $user, int $adminId, int $userId, ?int $requestId, ?string $reason): void
    {
        $this->putuskanKtm($user, $adminId, $userId, $requestId, $reason, 'reject_verification');
    }

    private function putuskanKtm(array $user, int $adminId, int $userId, ?int $requestId, ?string $reason, string $action): void
    {
        if ($user['account_status'] !== 'active' || !Akun::isSelectableRole($user['role'])) throw new AdminAccountException('VERIFICATION_UNAVAILABLE', 'Verifikasi hanya tersedia untuk akun aktif yang sudah memilih peran dan mengisi profil.', 409);
        $statement = $this->conn->prepare('SELECT nama_lengkap, nim, universitas, jurusan, telepon, domisili FROM profiles WHERE user_id=? FOR UPDATE');
        $statement->bind_param('i', $userId); $statement->execute();
        $profile = $statement->get_result()->fetch_assoc();
        if (!$profile || in_array('', array_map('trim', $profile), true)) throw new AdminAccountException('PROFILE_REQUIRED', 'Profil lengkap diperlukan sebelum akun dapat diverifikasi.', 409);
        if ($requestId === null) throw new AdminAccountException('KTM_REQUEST_REQUIRED', 'Pengajuan dengan foto KTM wajib ditinjau sebelum keputusan verifikasi.', 409);
        $statement = $this->conn->prepare('SELECT status,profile_hash,image_data IS NOT NULL AS has_image FROM account_verification_requests WHERE id=? AND user_id=? FOR UPDATE');
        $statement->bind_param('ii', $requestId, $userId); $statement->execute();
        $request = $statement->get_result()->fetch_assoc();
        if (!$request || !$request['has_image'] || $request['status'] !== 'pending' || !hash_equals($request['profile_hash'], VerifikasiAkun::profileHash($profile))) {
            throw new AdminAccountException('REQUEST_CONFLICT', 'Pengajuan tidak lagi menunggu atau profil telah berubah. Muat ulang detail pengguna.', 409);
        }
        if ($action === 'reject_verification' && trim($reason ?? '') === '') throw new AdminAccountException('INVALID_REASON', 'Alasan penolakan wajib diisi.', 422);
        $requestStatus = $action === 'verify' ? 'approved' : 'rejected';
        $statement = $this->conn->prepare('UPDATE account_verification_requests SET status=?,image_data=NULL,reviewed_by=?,reason=?,resolved_at=NOW() WHERE id=?');
        $statement->bind_param('sisi', $requestStatus, $adminId, $reason, $requestId); $statement->execute();
    }
}
