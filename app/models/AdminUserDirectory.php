<?php
require_once __DIR__ . '/AccountVerificationRequest.php';
require_once __DIR__ . '/../support/ActivityStatus.php';
class AdminUserDirectoryException extends RuntimeException
{
}

class AdminUserDirectory
{
    private const PAGE_SIZE = 20;
    private mysqli $conn;

    public function __construct(mysqli $conn) { $this->conn = $conn; }

    public function read(array $query): array
    {
        [$filters, $page, $id] = $this->validate($query);
        // Counts, page rows and involvement summaries describe the same database snapshot.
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
                $requests = (new AccountVerificationRequest($this->conn))->history($id);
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
        // Accepted is not attendance. Mirror the existing history time/publication rules.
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
        $status = ActivityStatus::sql('activities', $asOf);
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
}
