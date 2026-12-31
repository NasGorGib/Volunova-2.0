<?php
/**
 * @project Volunova
 * Mengelola operasi MonitoringKegiatan pada Volunova.
 */
class MonitoringKegiatan
{
    private const PAGE_SIZE = 20;
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Membaca kegiatan, peserta, kehadiran, dan sertifikat berdasarkan filter Admin. */
    public function pantauKegiatan(array $query): array
    {
        [$filters, $page, $id] = $this->validate($query);
        $this->conn->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $now = new DateTimeImmutable($this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'], new DateTimeZone('Asia/Jakarta'));
            $status = Kegiatan::hitungStatusEfektif('a', $now->format('Y-m-d H:i:s'));
            $base = 'SELECT a.id,a.judul,a.ringkas,a.deskripsi,a.organizer,a.organizer_id,a.lokasi,a.category,
                a.mulai_at,a.selesai_at,a.batas_pendaftaran_at,a.kuota,' . $status . ' AS status,a.publication_status,
                owner.nama AS owner_username FROM activities a LEFT JOIN users owner ON owner.id=a.organizer_id';
            $result = ['filters' => $filters, 'page' => $page, 'as_of' => $now->format(DATE_ATOM),
                'as_of_label' => $now->format('d/m/Y H:i:s') . ' WIB'];
            if ($id !== null) {
                $statement = $this->conn->prepare($base . ' WHERE a.id=? AND a.deleted_at IS NULL');
                $statement->bind_param('i', $id); $statement->execute();
                $row = $statement->get_result()->fetch_assoc();
                if (!$row) throw new ActivityMonitoringException('Kegiatan tidak ditemukan.', 404);
                $activities = $this->withSummaries([$row]);
                $this->conn->commit();
                return $result + ['activity' => $activities[0]];
            }
            [$where, $types, $parameters] = $this->conditions($filters, $status);
            $stats = $this->hitungRingkasanTerfilter($status, $where, $types, $parameters);
            $total = $stats['total']; $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
            $page = min($page, $pages); $offset = ($page - 1) * self::PAGE_SIZE;
            $statement = $this->conn->prepare($base . $where . ' ORDER BY a.mulai_at DESC,a.id DESC LIMIT 20 OFFSET ?');
            $types .= 'i'; $parameters[] = $offset;
            $statement->bind_param($types, ...$parameters); $statement->execute();
            $activities = $this->withSummaries($statement->get_result()->fetch_all(MYSQLI_ASSOC));
            $this->conn->commit();
            return array_replace($result, ['activities' => $activities, 'stats' => $stats, 'total' => $total,
                'page' => $page, 'pages' => $pages]);
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    private function validate(array $query): array
    {
        $filters = [];
        foreach (['q' => 100, 'organizer' => 150, 'tanggal_dari' => 10, 'tanggal_sampai' => 10] as $key => $limit) {
            $raw = $query[$key] ?? '';
            if (!is_string($raw) || preg_match('//u', $raw) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $raw)) {
                throw new ActivityMonitoringException('Filter harus berupa teks yang valid.', 422);
            }
            $filters[$key] = trim($raw);
            if (preg_match_all('/./us', $filters[$key]) > $limit) throw new ActivityMonitoringException('Filter melebihi batas panjang yang diperbolehkan.', 422);
        }
        foreach (['tanggal_dari', 'tanggal_sampai'] as $key) {
            if ($filters[$key] === '') continue;
            if (!preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $filters[$key], $parts)
                || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                throw new ActivityMonitoringException('Gunakan tanggal kalender valid (YYYY-MM-DD), tahun 1000–9999.', 422);
            }
        }
        if ($filters['tanggal_dari'] !== '' && $filters['tanggal_sampai'] !== '' && $filters['tanggal_dari'] > $filters['tanggal_sampai']) {
            throw new ActivityMonitoringException('Tanggal sampai tidak boleh lebih awal dari tanggal dari.', 422);
        }
        $filters['publication_status'] = $query['publication_status'] ?? 'all';
        $filters['status'] = $query['status'] ?? 'all';
        if (!in_array($filters['publication_status'], ['all', 'draft', 'pending', 'approved', 'rejected'], true)
            || !in_array($filters['status'], ['all', 'draft', 'active', 'completed'], true)) {
            throw new ActivityMonitoringException('Filter status kegiatan atau publikasi tidak valid.', 422);
        }
        $page = $this->integer($query['page'] ?? 1, 1, 1000000);
        $id = array_key_exists('id', $query) ? $this->integer($query['id'], 1, 4294967295) : null;
        if ($page === false || $id === false) throw new ActivityMonitoringException('ID kegiatan atau halaman tidak valid.', 422);
        return [$filters, $page, $id];
    }

    private function integer($value, int $min, int $max)
    {
        return is_string($value) || is_int($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) : false;
    }

    private function conditions(array $filters, string $status): array
    {
        $where = ' WHERE a.deleted_at IS NULL'; $types = ''; $parameters = [];
        foreach (['q' => ['judul', 'ringkas'], 'organizer' => ['organizer']] as $key => $columns) {
            if ($filters[$key] === '') continue;
            $pattern = '%' . strtr($filters[$key], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $matches = [];
            foreach ($columns as $column) { $matches[] = "a.$column LIKE ? ESCAPE '!'"; $types .= 's'; $parameters[] = $pattern; }
            $where .= ' AND (' . implode(' OR ', $matches) . ')';
        }
        foreach (['publication_status', 'status'] as $key) {
            if ($filters[$key] === 'all') continue;
            $column = $key === 'status' ? $status : 'a.publication_status';
            $where .= " AND $column=?"; $types .= 's'; $parameters[] = $filters[$key];
        }
        foreach (['tanggal_dari' => ['>=', '00:00:00'], 'tanggal_sampai' => ['<=', '23:59:59']] as $key => [$operator, $time]) {
            if ($filters[$key] === '') continue;
            $where .= " AND a.mulai_at $operator ?"; $types .= 's'; $parameters[] = $filters[$key] . ' ' . $time;
        }
        return [$where, $types, $parameters];
    }

    private function withSummaries(array $rows): array
    {
        if (!$rows) return [];
        // Hitung ringkasan hanya untuk ID kegiatan pada halaman ini. Kunci unik pendaftaran pada sertifikat menjaga
        // relasi gabungan tetap satu banding satu sehingga sertifikat tidak menggandakan jumlah pendaftaran.
        $ids = array_map('intval', array_column($rows, 'id'));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->conn->prepare("SELECT r.activity_id,COUNT(*) AS total,
            SUM(r.status='pending') AS pending,SUM(r.status='accepted') AS accepted,SUM(r.status='rejected') AS rejected,
            SUM(r.status='accepted' AND r.attendance_status='present') AS present,
            SUM(r.status='accepted' AND r.attendance_status='absent') AS absent,
            SUM(r.status='accepted' AND r.attendance_status='unmarked') AS unmarked,
            COALESCE(SUM(w.status='active'),0) AS certificates_active,COALESCE(SUM(w.status='revoked'),0) AS certificates_revoked
            FROM activity_registrations r LEFT JOIN participation_awards w ON w.registration_id=r.id AND w.user_id=r.user_id
            WHERE r.activity_id IN ($placeholders) GROUP BY r.activity_id");
        $statement->bind_param(str_repeat('i', count($ids)), ...$ids); $statement->execute();
        $summaries = [];
        foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $summary) $summaries[(int) $summary['activity_id']] = array_map('intval', $summary);
        $activities = [];
        foreach ($rows as $row) {
            $s = $summaries[(int) $row['id']] ?? array_fill_keys(['total','pending','accepted','rejected','present','absent','unmarked','certificates_active','certificates_revoked'], 0);
            $start = new DateTimeImmutable($row['mulai_at'], new DateTimeZone('Asia/Jakarta'));
            $end = $row['selesai_at'] ? new DateTimeImmutable($row['selesai_at'], new DateTimeZone('Asia/Jakarta')) : null;
            $deadline = new DateTimeImmutable($row['batas_pendaftaran_at'] ?: $row['mulai_at'], new DateTimeZone('Asia/Jakarta'));
            $reserved = $s['pending'] + $s['accepted'];
            $activities[] = [
                'id' => (int) $row['id'], 'judul' => $row['judul'], 'ringkas' => $row['ringkas'], 'deskripsi' => $row['deskripsi'],
                'category' => $row['category'], 'category_label' => KatalogKegiatan::label($row['category']),
                'organizer' => $row['organizer'], 'owner' => $row['organizer_id'] === null ? null
                    : ['id' => (int) $row['organizer_id'], 'username' => $row['owner_username']],
                'lokasi' => $row['lokasi'], 'status' => $row['status'], 'publication_status' => $row['publication_status'],
                'mulai' => $start->format(DATE_ATOM), 'selesai' => $end ? $end->format(DATE_ATOM) : null,
                'mulai_label' => $start->format('d/m/Y H:i') . ' WIB', 'selesai_label' => $end ? $end->format('d/m/Y H:i') . ' WIB' : null,
                'batas_pendaftaran_label' => $deadline->format('d/m/Y H:i') . ' WIB',
                'registrations' => array_intersect_key($s, array_flip(['total','pending','accepted','rejected'])),
                'quota' => ['capacity' => (int) $row['kuota'], 'reserved' => $reserved, 'remaining' => max(0, (int) $row['kuota'] - $reserved)],
                'attendance' => ['total' => $s['accepted'], 'present' => $s['present'], 'absent' => $s['absent'], 'unmarked' => $s['unmarked']],
                'certificates' => ['active' => $s['certificates_active'], 'revoked' => $s['certificates_revoked']],
            ];
        }
        return $activities;
    }

    /** Mengambil jumlah kegiatan per status sesuai filter pencarian Admin. */
    public function lihatRingkasan(array $query): array
    {
        [$filters] = $this->validate($query);
        $status = Kegiatan::hitungStatusEfektif();
        [$where, $types, $parameters] = $this->conditions($filters, $status);
        return $this->hitungRingkasanTerfilter($status, $where, $types, $parameters);
    }

    /** Menghitung total per status untuk filter yang telah divalidasi dalam satu pembacaan yang konsisten. */
    private function hitungRingkasanTerfilter(string $status, string $where, string $types, array $parameters): array
    {
        $statement = $this->conn->prepare("SELECT COUNT(*) AS total,
            COALESCE(SUM($status='draft'),0) AS draft, COALESCE(SUM($status='active'),0) AS active,
            COALESCE(SUM($status='completed'),0) AS completed FROM activities a" . $where);
        if ($parameters) $statement->bind_param($types, ...$parameters);
        $statement->execute(); $stats = array_map('intval', $statement->get_result()->fetch_assoc());
        return $stats;
    }

    /** Membaca rincian pemantauan untuk ID kegiatan yang dipilih. */
    public function lihatDetail(array $query): array
    {
        return $this->pantauKegiatan($query);
    }
}
