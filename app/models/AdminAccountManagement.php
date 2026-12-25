<?php
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/AccountVerificationRequest.php';

class AdminAccountException extends RuntimeException
{
    public string $reason;
    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class AdminAccountManagement
{
    private mysqli $conn;
    public function __construct(mysqli $conn) { $this->conn = $conn; }

    public function change(int $adminId, int $userId, int $version, string $action, ?string $reason, string $token, ?int $requestId = null): array
    {
        if (!in_array($action, ['activate','deactivate','verify','unverify','reject_verification'], true)) throw new InvalidArgumentException('Unknown account action.');
        $verification = in_array($action, ['verify','unverify','reject_verification'], true);
        $historyTable = $verification ? 'account_verification_changes' : 'account_status_changes';
        $hash = hash('sha256', json_encode([$userId, $version, $action, $reason], JSON_THROW_ON_ERROR));
        if ($requestId !== null) $hash = hash('sha256', $hash . ':' . $requestId);
        $this->conn->begin_transaction();
        try {
            // Serialize an actor's tokens across both audit tables; managed targets never include Admins.
            if (!User::canAct(User::lockForAction($this->conn, $adminId, true), User::ROLE_ADMIN)) {
                throw new AdminAccountException('ROLE_FORBIDDEN', 'Tindakan hanya tersedia untuk Admin aktif.', 403);
            }
            $statement = $this->conn->prepare('SELECT id, role, account_version, account_status, verification_status FROM users WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $userId); $statement->execute();
            $user = $statement->get_result()->fetch_assoc();
            if (!$user || $user['role'] === User::ROLE_ADMIN || $userId === $adminId) {
                throw new AdminAccountException('USER_NOT_FOUND', 'Pengguna tidak ditemukan atau tidak dapat dikelola.', 404);
            }
            $statement = $this->conn->prepare('SELECT request_hash FROM account_status_changes WHERE actor_id = ? AND operation_token = ? UNION ALL SELECT request_hash FROM account_verification_changes WHERE actor_id = ? AND operation_token = ?');
            $statement->bind_param('isis', $adminId, $token, $adminId, $token); $statement->execute();
            $previous = $statement->get_result()->fetch_assoc();
            if ($previous) {
                if (!hash_equals($previous['request_hash'], $hash)) throw new AdminAccountException('OPERATION_CONFLICT', 'Formulir sudah dipakai dengan isi berbeda. Buka kembali detail pengguna.', 409);
                $this->conn->commit();
                return ['id' => $userId, 'replayed' => true];
            }
            if ((int) $user['account_version'] !== $version) {
                throw new AdminAccountException('ACCOUNT_CONFLICT', 'Data akun sudah berubah. Buka kembali detail pengguna sebelum mencoba lagi.', 409);
            }
            $before = $user[$verification ? 'verification_status' : 'account_status'];
            $target = $verification ? ($action === 'verify' ? 'verified' : 'unverified') : ($action === 'deactivate' ? 'inactive' : 'active');
            if ($before === $target && $action !== 'reject_verification') {
                throw new AdminAccountException('ACCOUNT_UNCHANGED', 'Status akun sudah sesuai. Tidak ada perubahan yang disimpan.', 409);
            }
            if ($verification) {
                if (in_array($action, ['verify','reject_verification'], true)) {
                    if ($user['account_status'] !== 'active' || !User::isSelectableRole($user['role'])) throw new AdminAccountException('VERIFICATION_UNAVAILABLE', 'Verifikasi hanya tersedia untuk akun aktif yang sudah memilih peran dan mengisi profil.', 409);
                    $statement = $this->conn->prepare('SELECT nama_lengkap, nim, universitas, jurusan, telepon, domisili FROM profiles WHERE user_id=? FOR UPDATE');
                    $statement->bind_param('i', $userId); $statement->execute();
                    $profile = $statement->get_result()->fetch_assoc();
                    if (!$profile || in_array('', array_map('trim', $profile), true)) throw new AdminAccountException('PROFILE_REQUIRED', 'Profil lengkap diperlukan sebelum akun dapat diverifikasi.', 409);
                    if ($requestId === null) throw new AdminAccountException('KTM_REQUEST_REQUIRED', 'Pengajuan dengan foto KTM wajib ditinjau sebelum keputusan verifikasi.', 409);
                    $statement = $this->conn->prepare('SELECT status,profile_hash,image_data IS NOT NULL AS has_image FROM account_verification_requests WHERE id=? AND user_id=? FOR UPDATE');
                    $statement->bind_param('ii', $requestId, $userId); $statement->execute();
                    $request = $statement->get_result()->fetch_assoc();
                    if (!$request || !$request['has_image'] || $request['status'] !== 'pending' || !hash_equals($request['profile_hash'], AccountVerificationRequest::profileHash($profile))) {
                        throw new AdminAccountException('REQUEST_CONFLICT', 'Pengajuan tidak lagi menunggu atau profil telah berubah. Muat ulang detail pengguna.', 409);
                    }
                    if ($action === 'reject_verification' && trim($reason ?? '') === '') throw new AdminAccountException('INVALID_REASON', 'Alasan penolakan wajib diisi.', 422);
                    $requestStatus = $action === 'verify' ? 'approved' : 'rejected';
                    $statement = $this->conn->prepare('UPDATE account_verification_requests SET status=?,image_data=NULL,reviewed_by=?,reason=?,resolved_at=NOW() WHERE id=?');
                    $statement->bind_param('sisi', $requestStatus, $adminId, $reason, $requestId); $statement->execute();
                }
                $verifier = $action === 'verify' ? $adminId : null;
                $statement = $this->conn->prepare('UPDATE users SET verification_status=?, verified_by=?, verified_at=IF(? IS NULL,NULL,NOW()), account_version=account_version+1 WHERE id=?');
                $statement->bind_param('siii', $target, $verifier, $verifier, $userId); $statement->execute();
            } else {
                $statement = $this->conn->prepare('UPDATE users SET account_status = ?, session_generation = session_generation + 1, account_version = account_version + 1 WHERE id = ?');
                $statement->bind_param('si', $target, $userId); $statement->execute();
            }
            $next = $version + 1;
            $statement = $this->conn->prepare('INSERT INTO ' . $historyTable . ' (user_id, actor_id, action, before_status, after_status, resulting_version, reason, operation_token, request_hash) VALUES (?,?,?,?,?,?,?,?,?)');
            $statement->bind_param('iisssisss', $userId, $adminId, $action, $before, $target, $next, $reason, $token, $hash);
            $statement->execute();
            $titles = ['activate' => 'Akun diaktifkan', 'deactivate' => 'Akun dinonaktifkan', 'verify' => 'Akun terverifikasi', 'unverify' => 'Verifikasi akun dicabut', 'reject_verification' => 'Pengajuan verifikasi ditolak'];
            Notification::record($this->conn, $userId, 'account:' . $userId . ':' . $next, $titles[$action],
                'Admin memperbarui status akun Anda. ' . ($reason ?: 'Lihat status terbaru pada profil.'), 'volunova-profile.html');
            $this->conn->commit();
            return ['id' => $userId, 'replayed' => false];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }
}
