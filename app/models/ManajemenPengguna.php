<?php
/**
 * @project Volunova
 * Mengelola operasi ManajemenPengguna pada Volunova.
 */
class ManajemenPengguna
{
    private const PAGE_SIZE = 20;
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function change(int $adminId, int $userId, int $version, string $action, ?string $reason, string $token, ?int $requestId = null): array
    {
        if (!in_array($action, ['activate','deactivate','verify','unverify','reject_verification'], true)) throw new InvalidArgumentException('Unknown account action.');
        $verification = in_array($action, ['verify','unverify','reject_verification'], true);
        $historyTable = $verification ? 'account_verification_changes' : 'account_status_changes';
        $hash = hash('sha256', json_encode([$userId, $version, $action, $reason], JSON_THROW_ON_ERROR));
        if ($requestId !== null) $hash = hash('sha256', $hash . ':' . $requestId);
        $this->conn->begin_transaction();
        try {
            // Proses token untuk satu pelaku secara berurutan di kedua tabel audit. Akun Admin dikecualikan dari pengelolaan ini.
            if (!Akun::canAct(Akun::lockForAction($this->conn, $adminId, true), Akun::ROLE_ADMIN)) {
                throw new AdminAccountException('ROLE_FORBIDDEN', 'Tindakan hanya tersedia untuk Admin aktif.', 403);
            }
            $statement = $this->conn->prepare('SELECT id, role, account_version, account_status, verification_status FROM users WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $userId); $statement->execute();
            $user = $statement->get_result()->fetch_assoc();
            if (!$user || $user['role'] === Akun::ROLE_ADMIN || $userId === $adminId) {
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
                $pengajuan = new VerifikasiAkun($this->conn);
                if ($action === 'verify') {
                    $pengajuan->setujui($user, $adminId, $userId, $requestId, $reason);
                } elseif ($action === 'reject_verification') {
                    $pengajuan->tolak($user, $adminId, $userId, $requestId, $reason);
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
            Notifikasi::buat($this->conn, $userId, 'account:' . $userId . ':' . $next, $titles[$action],
                'Admin memperbarui status akun Anda. ' . ($reason ?: 'Lihat status terbaru pada profil.'), 'volunova-profile.html');
            $this->conn->commit();
            return ['id' => $userId, 'replayed' => false];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    /** Membaca direktori pengguna dengan filter dan paginasi Admin. */
    public function lihatDaftar(array $query): array
    {
        [$filters, $page, $id] = $this->validate($query);
        // Hitungan, baris halaman, dan ringkasan keterlibatan dibaca dari keadaan basis data yang sama.
        $this->conn->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            if ($id !== null) {
                $statement = $this->conn->prepare("SELECT u.id, u.nama, u.email, u.role, u.created_at, u.account_status, u.account_version, u.verification_status, u.verified_at,
                    p.user_id AS profile_id, p.nama_lengkap, p.nim, p.universitas, p.jurusan, p.domisili
                    FROM users u LEFT JOIN profiles p ON p.user_id = u.id
                    WHERE u.id = ? AND (u.role IS NULL OR u.role IN ('volunteer', 'organizer'))");
                $statement->bind_param('i', $id); $statement->execute();
                $row = $statement->get_result()->fetch_assoc();
                if (!$row) throw new AdminUserDirectoryException('Pengguna tidak ditemukan.', 404);
                $user = $this->present($row);
                $user['profile'] = $row['profile_id'] === null ? null : [
                    'nama_lengkap' => $row['nama_lengkap'], 'universitas' => $row['universitas'],
                    'jurusan' => $row['jurusan'], 'domisili' => $row['domisili'],
                ];
                $summary = $row['role'] === 'volunteer' ? $this->volunteerSummary($id, $asOf)
                    : ($row['role'] === 'organizer' ? $this->organizerSummary($id, $asOf) : null);
                $requests = (new VerifikasiAkun($this->conn))->history($id);
                $user['verification_requests'] = $requests;
                $user['ktm_profile'] = ($requests[0]['status'] ?? '') === 'pending' ? [
                    'nama_lengkap' => $row['nama_lengkap'], 'nim' => $row['nim'], 'universitas' => $row['universitas'],
                ] : null;
                $statement = $this->conn->prepare('SELECT c.action, c.before_status, c.after_status, c.reason, c.created_at, COALESCE(u.nama,\'Sistem\') AS actor_name FROM
                    (SELECT action,before_status,after_status,reason,created_at,actor_id,resulting_version FROM account_status_changes WHERE user_id=?
                     UNION ALL SELECT action,before_status,after_status,reason,created_at,actor_id,resulting_version FROM account_verification_changes WHERE user_id=?
                     UNION ALL SELECT \'policy_reset\',\'verified\',\'unverified\',\'Persyaratan KTM berlaku; pengguna perlu mengajukan verifikasi ulang.\',created_at,NULL,resulting_version FROM account_verification_policy_resets WHERE user_id=?) c
                    LEFT JOIN users u ON u.id=c.actor_id ORDER BY c.resulting_version DESC LIMIT 20');
                $statement->bind_param('iii', $id, $id, $id); $statement->execute();
                $history = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
                $this->conn->commit();
                return ['user' => $user, 'summary' => $summary, 'history' => $history, 'filters' => $filters, 'page' => $page];
            }
            $stats = $this->conn->query("SELECT COUNT(*) AS total,
                COALESCE(SUM(role = 'volunteer'), 0) AS volunteer,
                COALESCE(SUM(role = 'organizer'), 0) AS organizer,
                COALESCE(SUM(role IS NULL), 0) AS unselected
                FROM users WHERE role IS NULL OR role IN ('volunteer', 'organizer')")->fetch_assoc();
            $stats = array_map('intval', $stats);
            $where = " WHERE (role IS NULL OR role IN ('volunteer', 'organizer'))";
            $parameters = []; $types = '';
            if ($filters['q'] !== '') {
                $pattern = '%' . strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $where .= " AND (nama LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
                $parameters = [$pattern, $pattern]; $types = 'ss';
            }
            if ($filters['role'] === 'unselected') $where .= ' AND role IS NULL';
            elseif ($filters['role'] !== 'all') {
                $where .= ' AND role = ?'; $parameters[] = $filters['role']; $types .= 's';
            }
            if ($filters['status'] !== 'all') {
                $where .= ' AND account_status = ?'; $parameters[] = $filters['status']; $types .= 's';
            }
            if ($filters['verification'] === 'pending') {
                $where .= " AND EXISTS (SELECT 1 FROM account_verification_requests v WHERE v.user_id=users.id AND v.status='pending')";
            } elseif ($filters['verification'] !== 'all') {
                $where .= ' AND verification_status = ?'; $parameters[] = $filters['verification']; $types .= 's';
            }
            $statement = $this->conn->prepare('SELECT COUNT(*) AS total FROM users' . $where);
            if ($parameters) $statement->bind_param($types, ...$parameters);
            $statement->execute();
            $total = (int) $statement->get_result()->fetch_assoc()['total'];
            $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
            $page = min($page, $pages); $offset = ($page - 1) * self::PAGE_SIZE;
            $statement = $this->conn->prepare('SELECT id, nama, email, role, created_at, account_status, account_version, verification_status, verified_at FROM users' . $where . ' ORDER BY created_at DESC, id DESC LIMIT 20 OFFSET ?');
            $parameters[] = $offset; $types .= 'i';
            $statement->bind_param($types, ...$parameters); $statement->execute();
            $users = array_map([$this, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC));
            $this->conn->commit();
            return ['users' => $users, 'stats' => $stats, 'filters' => $filters,
                'total' => $total, 'page' => $page, 'pages' => $pages];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    private function validate(array $query): array
    {
        $raw = $query['q'] ?? '';
        if (!is_string($raw) || preg_match('//u', $raw) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $raw)) {
            throw new AdminUserDirectoryException('Kata kunci harus berupa teks yang valid.', 422);
        }
        $q = trim($raw);
        if (preg_match_all('/./us', $q) > 100) throw new AdminUserDirectoryException('Kata kunci maksimal 100 karakter.', 422);
        $role = $query['role'] ?? 'all';
        if (!in_array($role, ['all', 'volunteer', 'organizer', 'unselected'], true)) {
            throw new AdminUserDirectoryException('Filter peran tidak valid.', 422);
        }
        $page = $this->integer($query['page'] ?? 1, 1, 1000000);
        $status = $query['status'] ?? 'all';
        if (!in_array($status, ['all','active','inactive'], true)) throw new AdminUserDirectoryException('Filter status akun tidak valid.', 422);
        $verification = $query['verification'] ?? 'all';
        if (!in_array($verification, ['all','unverified','verified','pending'], true)) throw new AdminUserDirectoryException('Filter verifikasi tidak valid.', 422);
        $id = array_key_exists('id', $query) ? $this->integer($query['id'], 1, 4294967295) : null;
        if ($page === false || $id === false) throw new AdminUserDirectoryException('ID pengguna atau halaman tidak valid.', 422);
        return [['q' => $q, 'role' => $role, 'status' => $status, 'verification' => $verification], $page, $id];
    }

    private function integer($value, int $min, int $max)
    {
        return is_int($value) || is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) : false;
    }

    private function present(array $row): array
    {
        $created = new DateTimeImmutable($row['created_at'], new DateTimeZone('Asia/Jakarta'));
        return ['id' => (int) $row['id'], 'username' => $row['nama'], 'email' => $row['email'], 'role' => $row['role'],
            'account_status' => $row['account_status'], 'account_version' => (int) $row['account_version'],
            'verification_status' => $row['verification_status'], 'verified_at' => $row['verified_at'],
            'created_at' => $created->format(DATE_ATOM), 'created_at_label' => $created->format('d/m/Y H:i') . ' WIB'];
    }

    private function volunteerSummary(int $userId, string $asOf): array
    {
        $statement = $this->conn->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM(r.status='pending'),0) AS pending, COALESCE(SUM(r.status='accepted'),0) AS accepted,
            COALESCE(SUM(r.status='rejected'),0) AS rejected FROM activity_registrations r WHERE r.user_id=?");
        $statement->bind_param('i', $userId); $statement->execute();
        $registrations = array_map('intval', $statement->get_result()->fetch_assoc());
        // Status Diterima berbeda dari Hadir. Ikuti aturan waktu dan publikasi yang dipakai oleh Riwayat.
        $statement = $this->conn->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM(r.attendance_status='present'),0) AS present, COALESCE(SUM(r.attendance_status='absent'),0) AS absent,
            COALESCE(SUM(r.attendance_status='unmarked'),0) AS unmarked FROM activity_registrations r
            JOIN activities a ON a.id=r.activity_id WHERE r.user_id=? AND r.status='accepted'
            AND a.deleted_at IS NULL AND a.publication_status='approved' AND a.status IN ('active','completed')
            AND COALESCE(a.selesai_at,a.mulai_at)<=?");
        $statement->bind_param('is', $userId, $asOf); $statement->execute();
        $history = array_map('intval', $statement->get_result()->fetch_assoc());
        $statement = $this->conn->prepare("SELECT COALESCE(SUM(status='active'),0) AS active,
            COALESCE(SUM(status='revoked'),0) AS revoked FROM participation_awards WHERE user_id=?");
        $statement->bind_param('i', $userId); $statement->execute();
        return ['registrations' => $registrations, 'history' => $history,
            'certificates' => array_map('intval', $statement->get_result()->fetch_assoc())];
    }

    private function organizerSummary(int $userId, string $asOf): array
    {
        $status = Kegiatan::hitungStatusEfektif('activities', $asOf);
        $statement = $this->conn->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM(publication_status='draft'),0) AS draft, COALESCE(SUM(publication_status='pending'),0) AS pending,
            COALESCE(SUM(publication_status='approved'),0) AS approved, COALESCE(SUM(publication_status='rejected'),0) AS rejected,
            COALESCE(SUM($status='completed'),0) AS completed FROM activities WHERE organizer_id=? AND deleted_at IS NULL");
        $statement->bind_param('i', $userId); $statement->execute();
        $activities = array_map('intval', $statement->get_result()->fetch_assoc());
        $statement = $this->conn->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM(r.status='pending'),0) AS pending, COALESCE(SUM(r.status='accepted'),0) AS accepted,
            COALESCE(SUM(r.status='rejected'),0) AS rejected FROM activity_registrations r
            JOIN activities a ON a.id=r.activity_id WHERE a.organizer_id=? AND a.deleted_at IS NULL");
        $statement->bind_param('i', $userId); $statement->execute();
        return ['activities' => $activities, 'registrations' => array_map('intval', $statement->get_result()->fetch_assoc())];
    }

    /** Mengaktifkan akun melalui transaksi keputusan Admin dan memperbarui generasi sesi. */
    public function aktifkan(int $adminId, int $id, int $version, ?string $reason, string $token, ?int $requestId): array
    {
        return $this->change($adminId, $id, $version, 'activate', $reason, $token, $requestId);
    }

    /** Menonaktifkan akun dengan alasan dan mencabut sesi yang sedang berlaku. */
    public function nonaktifkan(int $adminId, int $id, int $version, ?string $reason, string $token, ?int $requestId): array
    {
        return $this->change($adminId, $id, $version, 'deactivate', $reason, $token, $requestId);
    }

    /** Menjalankan keputusan verifikasi di bawah penguncian dan audit tindakan Admin. */
    public function tinjauVerifikasi(int $adminId, int $id, int $version, string $action, ?string $reason, string $token, ?int $requestId): array
    {
        return $this->change($adminId, $id, $version, $action, $reason, $token, $requestId);
    }

    /** Membaca profil terbatas dan ringkasan keterlibatan pengguna yang dipilih Admin. */
    public function lihatDetail(array $query): array
    {
        return $this->lihatDaftar($query);
    }
}
