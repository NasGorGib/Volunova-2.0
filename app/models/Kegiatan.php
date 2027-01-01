<?php
/**
 * @project Volunova
 * Mengelola operasi Kegiatan pada Volunova.
 */
class Kegiatan
{
    public const LABELS = ['draft' => 'Draft', 'active' => 'Aktif', 'completed' => 'Selesai'];
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function allForOrganizer(int $organizerId): array
    {
        $statement = $this->conn->prepare(KatalogKegiatan::queryRingkasanKegiatan() . ' WHERE a.organizer_id = ? AND a.deleted_at IS NULL ORDER BY a.created_at DESC, a.id DESC');
        $statement->bind_param('ii', $organizerId, $organizerId);
        $statement->execute();
        return array_map([self::class, 'present'], $statement->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    public function findForOrganizer(int $activityId, int $organizerId): ?array
    {
        $statement = $this->conn->prepare(KatalogKegiatan::queryRingkasanKegiatan() . ' WHERE a.id = ? AND a.organizer_id = ? AND a.deleted_at IS NULL LIMIT 1');
        $statement->bind_param('iii', $organizerId, $activityId, $organizerId);
        $statement->execute();
        $activity = $statement->get_result()->fetch_assoc();
        return $activity ? self::present($activity) : null;
    }

    public function findCreatedByToken(int $organizerId, string $token): ?array
    {
        $statement = $this->conn->prepare(KatalogKegiatan::queryRingkasanKegiatan() . ' WHERE a.organizer_id = ? AND a.creation_token = ? LIMIT 1');
        $statement->bind_param('iis', $organizerId, $organizerId, $token);
        $statement->execute();
        $activity = $statement->get_result()->fetch_assoc();
        return $activity ? self::present($activity) : null;
    }

    /** Membuat draft milik Organizer atau mengembalikan hasil dari token pembuatan yang sama. */
    public function buatDraft(int $organizerId, array $data, string $token): array
    {
        $this->conn->begin_transaction();
        try {
            if (!Akun::canAct(Akun::lockForAction($this->conn, $organizerId), 'organizer')) {
                throw new RuntimeException('Akun Organizer tidak aktif atau sesi telah berakhir.');
            }
            $category = $data['category'] ?? null;
            // Akun menentukan pemilik dan nama yang ditampilkan. Isian dari klien tidak dapat menerbitkan draft.
            // Token unik per formulir menjaga pengiriman ulang tetap aman meski respons pertama tidak diterima.
            $statement = $this->conn->prepare("INSERT INTO activities
                    (organizer_id, organizer, judul, ringkas, deskripsi, lokasi, mulai_at, selesai_at,
                     batas_pendaftaran_at, kuota, creation_token, category, status)
                SELECT users.id, users.nama, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft'
                FROM users WHERE id = ? AND role = 'organizer'
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(activities.id)");
            $statement->bind_param('sssssssissi', $data['judul'], $data['ringkas'], $data['deskripsi'], $data['lokasi'],
                $data['mulai_at'], $data['selesai_at'], $data['batas_pendaftaran_at'], $data['kuota'], $token, $category, $organizerId);
            $statement->execute();
            $created = $statement->affected_rows === 1;
            $activity = $this->findCreatedByToken($organizerId, $token);
            if (!$activity) {
                throw new RuntimeException('Akun Organizer tidak tersedia.');
            }
            $this->conn->commit();
            return ['activity' => $activity, 'created' => $created];
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    public static function present(array $row): array
    {
        $zone = new DateTimeZone('Asia/Jakarta');
        $start = new DateTimeImmutable($row['mulai_at'], $zone);
        $end = $row['selesai_at'] ? new DateTimeImmutable($row['selesai_at'], $zone) : null;
        $deadline = new DateTimeImmutable($row['batas_pendaftaran_at'] ?: $row['mulai_at'], $zone);
        $accepted = (int) $row['accepted'];
        $reserved = (int) $row['reserved'];
        $remaining = max(0, (int) $row['kuota'] - $reserved);
        return [
            'id' => (int) $row['id'], 'judul' => $row['judul'], 'ringkas' => $row['ringkas'],
            'category' => $row['category'] ?? null, 'category_label' => KatalogKegiatan::label($row['category'] ?? null),
            'content_version' => (int) ($row['content_version'] ?? 0), 'deleted' => ($row['deleted_at'] ?? null) !== null,
            'deskripsi' => $row['deskripsi'], 'organizer' => $row['organizer'], 'lokasi' => $row['lokasi'],
            'mulai' => $start->format(DATE_ATOM), 'selesai' => $end ? $end->format(DATE_ATOM) : null,
            'tanggal_label' => $start->format('d/m/Y'),
            'waktu_label' => $start->format('H:i') . ($end ? ' - ' . $end->format($start->format('Y-m-d') === $end->format('Y-m-d') ? 'H:i' : 'd/m/Y H:i') : '') . ' WIB',
            'batas_pendaftaran' => $deadline->format(DATE_ATOM),
            'batas_pendaftaran_diisi' => $row['batas_pendaftaran_at'] !== null,
            'batas_pendaftaran_label' => $deadline->format('d/m/Y H:i') . ' WIB',
            'kuota' => (int) $row['kuota'], 'peserta_diterima' => $accepted,
            'pengajuan_menunggu' => (int) $row['pending'], 'kuota_terpakai' => $reserved, 'sisa_kuota' => $remaining,
            'status' => $row['effective_status'] ?? $row['status'], 'pendaftaran_dibuka' => (bool) $row['registration_open'] && $remaining > 0,
            'publication_status' => $row['publication_status'], 'publication_version' => (int) $row['publication_version'],
            'submitted_at' => $row['submitted_at'], 'reviewed_at' => $row['reviewed_at'],
            'rejection_reason' => $row['rejection_reason'],
            'pendaftaran' => $row['registration_id'] ? [
                'id' => (int) $row['registration_id'], 'status' => $row['registration_status'],
                'created_at' => (new DateTimeImmutable($row['registered_at'], $zone))->format(DATE_ATOM),
                'reviewed_at' => $row['registration_reviewed_at'], 'rejection_reason' => $row['registration_rejection_reason'],
                'attendance_status' => $row['attendance_status'], 'attendance_recorded_at' => $row['attendance_recorded_at'],
            ] : null,
        ];
    }

    public function change(int $organizerId, int $activityId, int $version, int $publicationVersion, string $token, string $action, array $values): array
    {
        if (!in_array($action, ['edit', 'delete'], true)) throw new InvalidArgumentException('Unknown activity action.');
        $hash = hash('sha256', json_encode([$action, $version, $publicationVersion, $values], JSON_THROW_ON_ERROR));
        $this->conn->begin_transaction();
        try {
            if (!Akun::canAct(Akun::lockForAction($this->conn, $organizerId), 'organizer')) {
                throw new ActivityManagementException('ROLE_FORBIDDEN', 'Tindakan ini hanya tersedia untuk Organizer.', 403);
            }
            $statement = $this->conn->prepare('SELECT * FROM activities WHERE id = ? FOR UPDATE');
            $statement->bind_param('i', $activityId); $statement->execute();
            $row = $statement->get_result()->fetch_assoc();
            if (!$row || (int) $row['organizer_id'] !== $organizerId) {
                throw new ActivityManagementException('ACTIVITY_NOT_FOUND', 'Kegiatan tidak ditemukan pada akun Anda.', 404);
            }
            $statement = $this->conn->prepare('SELECT * FROM activity_management_changes WHERE activity_id = ? AND operation_token = ?');
            $statement->bind_param('is', $activityId, $token); $statement->execute();
            $previous = $statement->get_result()->fetch_assoc();
            if ($previous) {
                if (!hash_equals($previous['request_hash'], $hash)) {
                    throw new ActivityManagementException('OPERATION_CONFLICT', 'Formulir ini sudah diproses dengan isi berbeda. Muat ulang detail kegiatan.', 409);
                }
                $this->conn->commit();
                return $this->result(json_decode($previous['after_snapshot'], true, 512, JSON_THROW_ON_ERROR), true);
            }
            if ($row['deleted_at'] !== null) throw new ActivityManagementException('ACTIVITY_NOT_FOUND', 'Kegiatan sudah dihapus.', 404);
            if ((int) $row['content_version'] !== $version || (int) $row['publication_version'] !== $publicationVersion) {
                throw new ActivityManagementException('ACTIVITY_CONFLICT', 'Isi kegiatan sudah berubah. Buka kembali detail untuk memuat versi terbaru sebelum mencoba lagi.', 409);
            }
            if ($row['status'] !== 'draft' || !in_array($row['publication_status'], ['draft', 'rejected'], true)) {
                throw new ActivityManagementException('ACTIVITY_LOCKED', 'Hanya kegiatan draft atau ditolak yang boleh diubah atau dihapus.', 409);
            }
            // Semua operasi yang menulis pendaftaran mengunci kegiatan ini terlebih dahulu. Pembacaan dengan kunci melihat
            // peserta yang tersimpan ketika transaksi ini menunggu kunci kegiatan.
            $statement = $this->conn->prepare('SELECT id FROM activity_registrations WHERE activity_id = ? LIMIT 1 FOR UPDATE');
            $statement->bind_param('i', $activityId); $statement->execute();
            if ($statement->get_result()->fetch_assoc()) {
                throw new ActivityManagementException('ACTIVITY_HAS_REGISTRATIONS', 'Kegiatan memiliki riwayat pendaftaran sehingga tidak dapat diubah atau dihapus.', 409);
            }
            if ($action === 'edit') {
                $category = array_key_exists('category', $values) ? $values['category'] : $row['category'];
                $now = $this->conn->query('SELECT NOW() AS db_now')->fetch_assoc()['db_now'];
                if ($values['mulai_at'] <= $now || ($values['batas_pendaftaran_at'] !== null && $values['batas_pendaftaran_at'] <= $now)) {
                    throw new ActivityManagementException('SCHEDULE_EXPIRED', 'Waktu mulai dan batas pendaftaran harus masih di masa depan (WIB). Perbarui jadwal lalu simpan kembali.', 409);
                }
                $statement = $this->conn->prepare("UPDATE activities SET judul=?, ringkas=?, deskripsi=?, lokasi=?, kuota=?, mulai_at=?, selesai_at=?, batas_pendaftaran_at=?, category=?,
                    publication_status='draft', submitted_at=NULL, reviewed_at=NULL, reviewed_by=NULL, rejection_reason=NULL,
                    content_version=content_version+1, publication_version=publication_version+1 WHERE id=?");
                $statement->bind_param('ssssissssi', $values['judul'], $values['ringkas'], $values['deskripsi'], $values['lokasi'],
                    $values['kuota'], $values['mulai_at'], $values['selesai_at'], $values['batas_pendaftaran_at'], $category, $activityId);
            } else {
                // Simpan baris, riwayat audit, dan token pembuatan agar pengiriman ulang tidak memulihkan kegiatan yang sudah dihapus.
                $statement = $this->conn->prepare('UPDATE activities SET deleted_at=NOW(), deleted_by=?, content_version=content_version+1, publication_version=publication_version+1 WHERE id=?');
                $statement->bind_param('ii', $organizerId, $activityId);
            }
            $statement->execute();
            $statement = $this->conn->prepare('SELECT * FROM activities WHERE id = ?');
            $statement->bind_param('i', $activityId); $statement->execute();
            $updated = $statement->get_result()->fetch_assoc();
            $before = json_encode($row, JSON_THROW_ON_ERROR);
            $after = json_encode($updated, JSON_THROW_ON_ERROR);
            $resultVersion = (int) $updated['content_version'];
            $statement = $this->conn->prepare('INSERT INTO activity_management_changes
                (activity_id, recorded_by, operation_token, request_hash, action, source_version, result_version, before_snapshot, after_snapshot, recorded_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            $statement->bind_param('iisssiiss', $activityId, $organizerId, $token, $hash, $action, $version, $resultVersion, $before, $after);
            $statement->execute();
            $this->conn->commit();
            return $this->result($updated, false);
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    private function result(array $row, bool $replayed): array
    {
        return ['activity' => ['id' => (int) $row['id'], 'content_version' => (int) $row['content_version'],
            'publication_status' => $row['publication_status'], 'deleted' => $row['deleted_at'] !== null], 'replayed' => $replayed];
    }

    public static function validate(array $data, bool $checkFuture = true): array
    {
        $values = $errors = [];
        // Pertahankan perilaku penyuntingan dan pengiriman ulang bagi klien lama yang tidak mengirim isian ini.
        if (array_key_exists('category', $data)) {
            $category = $data['category'];
            if ($category === '' || $category === null) $category = null;
            elseif (!KatalogKegiatan::isValid($category)) $errors['category'] = 'Pilih kategori kegiatan yang valid.';
            $values['category'] = $category;
        }
        foreach (['judul' => ['Judul', 180], 'ringkas' => ['Ringkasan', 300],
            'deskripsi' => ['Deskripsi', 10000], 'lokasi' => ['Lokasi', 255]] as $field => [$label, $limit]) {
            $value = is_string($data[$field] ?? null) ? trim($data[$field]) : '';
            $values[$field] = $value;
            $length = preg_match_all('/./us', $value);
            if ($length === false || $length === 0) {
                $errors[$field] = $label . ' wajib diisi dengan teks yang valid.';
            } elseif ($length > $limit) {
                $errors[$field] = $label . ' maksimal ' . $limit . ' karakter.';
            }
        }
        $rawQuota = $data['kuota'] ?? null;
        $quota = is_int($rawQuota) || is_string($rawQuota)
            ? filter_var($rawQuota, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) : false;
        if ($quota === false) $errors['kuota'] = 'Kuota harus berupa bilangan bulat antara 1 dan 4294967295 peserta.';
        $values['kuota'] = $quota;

        $zone = new DateTimeZone('Asia/Jakarta');
        $now = new DateTimeImmutable('now', $zone);
        $dates = [];
        foreach (['mulai_at', 'selesai_at', 'batas_pendaftaran_at'] as $field) {
            $raw = $data[$field] ?? '';
            $date = null;
            if ($raw !== '' && $raw !== null) {
                $date = is_string($raw) && strpos($raw, "\0") === false
                    ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw, $zone) : false;
                if (!$date || $date->format('Y-m-d\TH:i') !== $raw || (int) $date->format('Y') < 1000) {
                    $errors[$field] = 'Gunakan tanggal dan waktu yang valid dalam WIB.';
                    $date = null;
                }
            }
            $dates[$field] = $date;
            $values[$field] = $date ? $date->format('Y-m-d H:i:s') : null;
        }
        $start = $dates['mulai_at'];
        if (!isset($errors['mulai_at']) && (!$start || ($checkFuture && $start <= $now))) $errors['mulai_at'] = 'Waktu mulai wajib diisi dan harus di masa depan (WIB).';
        if ($dates['selesai_at'] && $start && $dates['selesai_at'] < $start) $errors['selesai_at'] = 'Waktu selesai tidak boleh lebih awal dari waktu mulai.';
        $deadline = $dates['batas_pendaftaran_at'];
        if ($deadline && (($checkFuture && $deadline <= $now) || ($start && $deadline > $start))) $errors['batas_pendaftaran_at'] = 'Batas pendaftaran harus di masa depan dan tidak melewati waktu mulai.';
        return [$values, $errors];
    }

    /** Menyusun ekspresi SQL status kegiatan pada waktu database yang digunakan pembaca. */
    public static function hitungStatusEfektif(string $alias = 'a', ?string $asOf = null): string
    {
        if (!preg_match('/^[a-z_]+$/D', $alias)
            || ($asOf !== null && !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $asOf))) {
            throw new InvalidArgumentException('Invalid internal status expression.');
        }
        $time = $asOf === null ? 'NOW()' : "'$asOf'";
        return "(CASE WHEN $alias.status='active' AND $alias.publication_status='approved'
            AND COALESCE($alias.selesai_at,$alias.mulai_at)<=$time THEN 'completed' ELSE $alias.status END)";
    }

    /** Menyimpan perubahan pada draft atau memperbaiki kegiatan yang ditolak. */
    public function ubah(int $organizerId, int $id, int $version, int $publicationVersion, string $token, array $values): array
    {
        return $this->change($organizerId, $id, $version, $publicationVersion, $token, 'edit', $values);
    }

    /** Menandai draft sebagai terhapus sambil mempertahankan riwayat dan token pembuatan. */
    public function hapus(int $organizerId, int $id, int $version, int $publicationVersion, string $token, array $values): array
    {
        return $this->change($organizerId, $id, $version, $publicationVersion, $token, 'delete', $values);
    }
}
