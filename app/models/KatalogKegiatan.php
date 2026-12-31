<?php
/**
 * @project Volunova
 * Mengelola operasi KatalogKegiatan pada Volunova.
 */
class KatalogKegiatan
{
    public const FILTERS = ['all', 'draft', 'pending', 'approved', 'rejected'];
    public const OPTIONS = [
        'environment' => 'Lingkungan',
        'education' => 'Pendidikan',
        'health' => 'Kesehatan',
        'humanitarian' => 'Sosial dan Kemanusiaan',
        'community' => 'Pengembangan Komunitas',
        'other' => 'Lainnya',
    ];
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Mengambil kegiatan terbit yang memenuhi filter beserta kuota dan pendaftaran akun. */
    public function cariDanFilter(int $userId, array $filters = []): array
    {
        $conditions = ["a.status = 'active'", Kegiatan::hitungStatusEfektif() . " = 'active'", "a.publication_status = 'approved'", 'a.deleted_at IS NULL'];
        $parameters = [$userId];
        $types = 'i';
        if (($filters['category'] ?? 'all') === 'uncategorized') {
            $conditions[] = 'a.category IS NULL';
        } elseif (($filters['category'] ?? 'all') !== 'all') {
            $conditions[] = 'a.category = ?'; $parameters[] = $filters['category']; $types .= 's';
        }
        // Perlakukan karakter khusus LIKE sebagai teks literal terlepas dari mode SQL pada koneksi.
        foreach (['q' => ['judul', 'ringkas', 'organizer'], 'lokasi' => ['lokasi']] as $key => $columns) {
            if (($filters[$key] ?? '') === '') continue;
            $pattern = '%' . strtr($filters[$key], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $matches = [];
            foreach ($columns as $column) {
                $matches[] = "a.$column LIKE ? ESCAPE '!'";
                $parameters[] = $pattern;
                $types .= 's';
            }
            $conditions[] = '(' . implode(' OR ', $matches) . ')';
        }
        // Kolom DATETIME akurat hingga detik. Sertakan seluruh hari terakhir dalam WIB.
        foreach (['tanggal_dari' => ['>=', '00:00:00'], 'tanggal_sampai' => ['<=', '23:59:59']] as $key => [$operator, $time]) {
            if (($filters[$key] ?? '') === '') continue;
            $conditions[] = "a.mulai_at $operator ?";
            $parameters[] = $filters[$key] . ' ' . $time;
            $types .= 's';
        }
        $statement = $this->conn->prepare(KatalogKegiatan::queryRingkasanKegiatan() . ' WHERE ' . implode(' AND ', $conditions) . ' ORDER BY a.mulai_at, a.id');
        $statement->bind_param($types, ...$parameters);
        $statement->execute();
        return array_map([Kegiatan::class, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    /** Mengambil kegiatan terbit dan status pendaftaran pengguna, atau null jika tidak tersedia. */
    public function lihatDetail(int $activityId, int $userId): ?array
    {
        $statement = $this->conn->prepare(KatalogKegiatan::queryRingkasanKegiatan() . " WHERE a.id = ? AND a.deleted_at IS NULL AND a.status IN ('active', 'completed') AND a.publication_status = 'approved' LIMIT 1");
        $statement->bind_param('ii', $userId, $activityId);
        $statement->execute();
        $activity = $statement->get_result()->fetch_assoc();
        return $activity ? Kegiatan::present($activity) : null;
    }

    /** Menghitung kegiatan mendatang dan membaca enam jadwal terdekat. */
    public function ringkasanVolunteer(int $userId): array
    {
        // Ambil ringkasan dan enam kegiatan terdekat dengan satu pembacaan konsisten dan acuan waktu basis data yang sama.
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            $where = " WHERE a.status = 'active' AND a.publication_status = 'approved'
                AND a.deleted_at IS NULL AND a.mulai_at > ? AND " . Kegiatan::hitungStatusEfektif('a', $asOf) . "='active'";
            $statement = $this->conn->prepare('SELECT COUNT(*) AS total FROM activities a' . $where);
            $statement->bind_param('s', $asOf);
            $statement->execute();
            $total = (int) $statement->get_result()->fetch_assoc()['total'];
            $statement = $this->conn->prepare(KatalogKegiatan::queryRingkasanKegiatan($asOf) . $where . ' ORDER BY a.mulai_at, a.id LIMIT 6');
            $statement->bind_param('is', $userId, $asOf);
            $statement->execute();
            $activities = [];
            foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $row['registration_open'] = $row['mulai_at'] > $asOf
                    && ($row['batas_pendaftaran_at'] === null || $row['batas_pendaftaran_at'] > $asOf);
                $activity = Kegiatan::present($row);
                $card = array_intersect_key($activity, array_flip(['id', 'judul', 'ringkas', 'category_label',
                    'organizer', 'lokasi', 'mulai', 'tanggal_label', 'waktu_label', 'kuota', 'kuota_terpakai',
                    'sisa_kuota', 'pendaftaran_dibuka']));
                $card['pendaftaran'] = $activity['pendaftaran'] ? ['status' => $activity['pendaftaran']['status']] : null;
                $activities[] = $card;
            }
            $this->conn->commit();
            return ['activities' => $activities, 'total' => $total];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    public static function queryRingkasanKegiatan(?string $asOf = null): string
    {
        $status = Kegiatan::hitungStatusEfektif('a', $asOf);
        return "SELECT a.*, $status AS effective_status, COALESCE(seats.accepted, 0) AS accepted,
                    COALESCE(seats.pending, 0) AS pending, COALESCE(seats.reserved, 0) AS reserved,
                    mine.id AS registration_id, mine.status AS registration_status,
                    mine.created_at AS registered_at,
                    mine.reviewed_at AS registration_reviewed_at, mine.rejection_reason AS registration_rejection_reason,
                    mine.attendance_status, mine.attendance_recorded_at,
                    (a.status = 'active' AND a.publication_status = 'approved' AND a.mulai_at > NOW()
                      AND (a.batas_pendaftaran_at IS NULL OR a.batas_pendaftaran_at > NOW())) AS registration_open
                FROM activities a
                LEFT JOIN (SELECT activity_id, COUNT(*) AS reserved, SUM(status = 'accepted') AS accepted,
                                  SUM(status = 'pending') AS pending FROM activity_registrations
                           WHERE status IN ('pending', 'accepted') GROUP BY activity_id) seats ON seats.activity_id = a.id
                LEFT JOIN activity_registrations mine ON mine.activity_id = a.id AND mine.user_id = ?";
    }

    /** Membaca jumlah kegiatan dan enam kegiatan terbaru milik Organizer sesuai filter. */
    public function ringkasanOrganizer(int $organizerId, string $filter): array
    {
        $this->conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        try {
            $asOf = $this->conn->query('SELECT NOW() AS as_of')->fetch_assoc()['as_of'];
            $stats = array_fill_keys(self::FILTERS, 0);
            $statement = $this->conn->prepare('SELECT publication_status, COUNT(*) AS total FROM activities
                WHERE organizer_id = ? AND deleted_at IS NULL GROUP BY publication_status');
            $statement->bind_param('i', $organizerId); $statement->execute();
            foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $stats[$row['publication_status']] = (int) $row['total'];
                $stats['all'] += (int) $row['total'];
            }
            $status = Kegiatan::hitungStatusEfektif('a', $asOf);
            $statement = $this->conn->prepare("SELECT id, judul, ringkas, lokasi, mulai_at, selesai_at,
                    category, kuota, publication_status, $status AS status FROM activities a
                WHERE organizer_id = ? AND deleted_at IS NULL AND (? = 'all' OR publication_status = ?)
                ORDER BY created_at DESC, id DESC LIMIT 6");
            $statement->bind_param('iss', $organizerId, $filter, $filter); $statement->execute();
            $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            $counts = [];
            if ($rows) {
                // Hitung ringkasan hanya untuk enam ID yang dipilih dan jangan sertakan identitas peserta.
                $ids = array_column($rows, 'id');
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $statement = $this->conn->prepare("SELECT activity_id, SUM(status = 'pending') AS pending,
                    SUM(status = 'accepted') AS accepted FROM activity_registrations
                    WHERE activity_id IN ($placeholders) AND status IN ('pending', 'accepted') GROUP BY activity_id");
                $statement->bind_param(str_repeat('i', count($ids)), ...$ids); $statement->execute();
                foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $count) $counts[(int) $count['activity_id']] = $count;
            }
            $zone = new DateTimeZone('Asia/Jakarta');
            $activities = [];
            foreach ($rows as $row) {
                $start = new DateTimeImmutable($row['mulai_at'], $zone);
                $end = $row['selesai_at'] ? new DateTimeImmutable($row['selesai_at'], $zone) : null;
                $schedule = $row['status'] === 'completed' ? 'Selesai' : ($row['mulai_at'] > $asOf ? 'Belum dimulai'
                    : (($row['selesai_at'] ?? $row['mulai_at']) <= $asOf ? 'Waktu telah berakhir' : 'Sedang berlangsung'));
                $count = $counts[(int) $row['id']] ?? [];
                $activities[] = ['id' => (int) $row['id'], 'judul' => $row['judul'], 'ringkas' => $row['ringkas'],
                    'lokasi' => $row['lokasi'], 'category_label' => KatalogKegiatan::label($row['category']),
                    'mulai' => $start->format(DATE_ATOM), 'tanggal_label' => $start->format('d/m/Y'),
                    'waktu_label' => $start->format('H:i') . ($end ? ' - ' . $end->format($start->format('Y-m-d') === $end->format('Y-m-d') ? 'H:i' : 'd/m/Y H:i') : '') . ' WIB',
                    'kuota' => (int) $row['kuota'], 'pengajuan_menunggu' => (int) ($count['pending'] ?? 0),
                    'peserta_diterima' => (int) ($count['accepted'] ?? 0), 'publication_status' => $row['publication_status'],
                    'status' => $row['status'], 'jadwal_label' => $schedule];
            }
            $this->conn->commit();
            return ['activities' => $activities, 'stats' => $stats, 'filter' => $filter, 'total' => $stats[$filter]];
        } catch (Throwable $error) {
            $this->conn->rollback(); throw $error;
        }
    }

    public static function isValid($value): bool
    {
        return is_string($value) && array_key_exists($value, self::OPTIONS);
    }

    public static function label(?string $value): string
    {
        return self::OPTIONS[$value ?? ''] ?? 'Belum dikategorikan';
    }
}
