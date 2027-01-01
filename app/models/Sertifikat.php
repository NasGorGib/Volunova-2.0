<?php
/**
 * @project Volunova
 * Mengelola operasi Sertifikat pada Volunova.
 */
class Sertifikat
{

    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Menerbitkan, mencabut atau memulihkan sertifikat. Pemanggil memegang kunci kegiatan dan pendaftaran dalam satu transaksi. */
    public function selaraskanStatus(int $registrationId): void
    {
        $statement = $this->conn->prepare("SELECT r.id, r.user_id, r.status, r.attendance_status, r.attendance_version,
            r.attendance_recorded_at, r.attendance_recorded_by, a.organizer_id, a.organizer, a.judul, a.mulai_at, a.selesai_at,
            (a.publication_status = 'approved' AND a.status IN ('active', 'completed') AND COALESCE(a.selesai_at,a.mulai_at) <= NOW()) AS ended,
            NOW() AS now_at FROM activity_registrations r JOIN activities a ON a.id = r.activity_id WHERE r.id = ?");
        $statement->bind_param('i', $registrationId);
        $statement->execute();
        $source = $statement->get_result()->fetch_assoc();
        if (!$source) {
            throw new RuntimeException('Award source registration not found.');
        }
        $userId = (int) $source['user_id'];
        $statement = $this->conn->prepare('SELECT role, nama FROM users WHERE id = ? FOR SHARE');
        $statement->bind_param('i', $userId);
        $statement->execute();
        $user = $statement->get_result()->fetch_assoc();
        $statement = $this->conn->prepare('SELECT * FROM participation_awards WHERE registration_id = ? FOR UPDATE');
        $statement->bind_param('i', $registrationId);
        $statement->execute();
        $award = $statement->get_result()->fetch_assoc();
        $eligible = $user && $user['role'] === 'volunteer' && $source['status'] === 'accepted'
            && $source['attendance_status'] === 'present' && (bool) $source['ended']
            && (int) $source['attendance_version'] > 0 && $source['attendance_recorded_at'] !== null
            && $source['organizer_id'] !== null && (int) $source['attendance_recorded_by'] === (int) $source['organizer_id'];
        $version = (int) $source['attendance_version'];
        $now = $source['now_at'];
        if (!$award && !$eligible) {
            return;
        }
        if (!$award) {
            $statement = $this->conn->prepare('SELECT nama_lengkap FROM profiles WHERE user_id = ?');
            $statement->bind_param('i', $userId);
            $statement->execute();
            $name = $statement->get_result()->fetch_assoc()['nama_lengkap'] ?? $user['nama'];
            $number = 'VOL-' . substr($now, 0, 4) . '-' . strtoupper(bin2hex(random_bytes(16)));
            $issuer = (int) $source['attendance_recorded_by'];
            $statement = $this->conn->prepare("INSERT INTO participation_awards
                (registration_id,user_id,certificate_number,status,source_attendance_version,participant_name,
                 activity_title,organizer_name,activity_started_at,activity_ended_at,issued_at,issued_by,updated_at)
                VALUES (?,?,?,'active',?,?,?,?,?,?,?,?,?)");
            $statement->bind_param('iisissssssis', $registrationId, $userId, $number, $version, $name,
                $source['judul'], $source['organizer'], $source['mulai_at'], $source['selesai_at'], $now, $issuer, $now);
            $statement->execute();
        } else {
            $target = $eligible ? 'active' : 'revoked';
            if ($award['status'] === $target) {
                return;
            }
            if ($version <= (int) $award['source_attendance_version']) {
                throw new RuntimeException('Award source version did not advance.');
            }
            $awardId = (int) $award['id'];
            $revokedAt = $eligible ? null : $now;
            $statement = $this->conn->prepare('UPDATE participation_awards SET status = ?, source_attendance_version = ?,
                updated_at = ?, revoked_at = ? WHERE id = ?');
            $statement->bind_param('sissi', $target, $version, $now, $revokedAt, $awardId);
            $statement->execute();
        }
        Notifikasi::buat($this->conn, $userId, 'certificate:' . $registrationId . ':' . $version,
            $eligible ? ($award ? 'Sertifikat dipulihkan' : 'Sertifikat tersedia') : 'Sertifikat dicabut',
            'Status sertifikat Anda berubah mengikuti hasil kehadiran kegiatan: ' . $source['judul'], 'riwayat-kegiatan.php');
    }

    /** Mengambil sertifikat aktif milik pengguna, atau null bila tidak tersedia. */
    public function lihat(int $userId, int $id): ?array
    {
        // Sertifikat yang statusnya tidak sesuai dengan kehadiran atau telah dicabut tidak dapat diunduh, termasuk jika kehadiran diubah di luar alur biasa.
        $statement = $this->conn->prepare("SELECT w.* FROM participation_awards w
            JOIN activity_registrations r ON r.id = w.registration_id JOIN activities a ON a.id = r.activity_id
            WHERE w.id = ? AND w.user_id = ? AND r.user_id = ? AND w.status = 'active'
            AND r.status = 'accepted' AND r.attendance_status = 'present'
            AND r.attendance_version = w.source_attendance_version
            AND a.publication_status = 'approved' AND a.status IN ('active','completed')
            AND COALESCE(a.selesai_at,a.mulai_at) <= NOW()");
        $statement->bind_param('iii', $id, $userId, $userId);
        $statement->execute();
        return $statement->get_result()->fetch_assoc() ?: null;
    }

    public function syncExisting(): array
    {
        $counts = ['processed' => 0, 'failed' => 0];
        $afterId = 0;
        do {
            $statement = $this->conn->prepare('SELECT r.id,r.activity_id,a.organizer_id FROM activity_registrations r
                JOIN activities a ON a.id = r.activity_id WHERE r.id > ? AND r.attendance_version > 0 ORDER BY r.id LIMIT 100');
            $statement->bind_param('i', $afterId);
            $statement->execute();
            $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            foreach ($rows as $row) {
                $afterId = (int) $row['id'];
                $activityId = (int) $row['activity_id'];
                $ownerId = (int) $row['organizer_id'];
                $this->conn->begin_transaction();
                try {
                    $statement = $this->conn->prepare('SELECT role FROM users WHERE id = ? FOR SHARE');
                    $statement->bind_param('i', $ownerId);
                    $statement->execute();
                    $owner = $statement->get_result()->fetch_assoc();
                    if (!$owner || $owner['role'] !== 'organizer') {
                        $this->conn->rollback();
                        continue;
                    }
                    $statement = $this->conn->prepare('SELECT organizer_id FROM activities WHERE id = ? FOR UPDATE');
                    $statement->bind_param('i', $activityId);
                    $statement->execute();
                    $lockedActivity = $statement->get_result()->fetch_assoc();
                    if (!$lockedActivity || (int) $lockedActivity['organizer_id'] !== $ownerId) {
                        $this->conn->rollback();
                        continue;
                    }
                    $statement = $this->conn->prepare('SELECT id FROM activity_registrations WHERE id = ? AND activity_id = ? FOR UPDATE');
                    $statement->bind_param('ii', $afterId, $activityId);
                    $statement->execute();
                    $statement->get_result()->fetch_assoc();
                    $this->selaraskanStatus($afterId);
                    $this->conn->commit();
                    $counts['processed']++;
                } catch (Throwable $error) {
                    $this->conn->rollback();
                    error_log('Volunova award reconciliation: ' . $error->getMessage());
                    $counts['failed']++;
                }
            }
        } while (count($rows) === 100);
        return $counts;
    }

    /** Membuat PDF dari salinan data yang disimpan saat sertifikat diterbitkan. */
    public function unduhPdf(array $certificate): string
    {
        require_once __DIR__ . '/../vendor/tfpdf/font/unifont/ttfonts.php';
        require_once __DIR__ . '/../vendor/tfpdf/tfpdf.php';
        if (!extension_loaded('mbstring')) {
            throw new RuntimeException('Certificate PDFs require the mbstring extension.');
        }
        $pdf = new tFPDF('L', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(24, 16, 24);
        $pdf->AddFont('DejaVu', '', 'DejaVuSansCondensed.ttf', true);
        $pdf->AddFont('DejaVu', 'B', 'DejaVuSansCondensed-Bold.ttf', true);
        $pdf->SetTitle('Sertifikat Partisipasi - Volunova', true);
        $pdf->SetAuthor('Volunova', true);
        $pdf->SetCreator('Volunova');
        $pdf->AddPage();
        $pdf->SetFillColor(247, 251, 248);
        $pdf->Rect(0, 0, 297, 210, 'F');
        $pdf->SetDrawColor(24, 122, 66);
        $pdf->SetLineWidth(1);
        $pdf->Rect(10, 10, 277, 190);
        $pdf->SetLineWidth(.3);
        $pdf->Rect(13, 13, 271, 184);
        $pdf->SetTextColor(24, 122, 66);
        $this->block($pdf, 'VOLUNOVA', 20, 15, 9, 17, 17, 'B');
        $this->block($pdf, 'SERTIFIKAT PARTISIPASI', 35, 18, 12, 28, 24, 'B');
        $pdf->SetTextColor(70, 90, 77);
        $this->block($pdf, 'Nomor: ' . $certificate['certificate_number'], 53, 9, 6, 9, 8);
        $this->block($pdf, 'Diberikan kepada', 69, 8, 6, 12, 12);
        $pdf->SetTextColor(20, 68, 40);
        $this->block($pdf, $certificate['participant_name'], 80, 23, 10, 26, 17, 'B');
        $pdf->SetDrawColor(165, 194, 175);
        $pdf->Line(75, 104, 222, 104);
        $pdf->SetTextColor(70, 90, 77);
        $this->block($pdf, 'Atas partisipasi sebagai relawan yang telah diverifikasi Hadir pada kegiatan', 108, 9, 6, 11, 10);
        $pdf->SetTextColor(20, 68, 40);
        $this->block($pdf, $certificate['activity_title'], 119, 28, 7, 19, 12, 'B');
        $pdf->SetTextColor(70, 90, 77);
        $this->block($pdf, 'Organizer: ' . $certificate['organizer_name'], 149, 16, 6, 11, 9);
        $zone = new DateTimeZone('Asia/Jakarta');
        $start = new DateTimeImmutable($certificate['activity_started_at'], $zone);
        $end = $certificate['activity_ended_at'] ? new DateTimeImmutable($certificate['activity_ended_at'], $zone) : null;
        $period = $start->format('d/m/Y H:i') . ($end ? ' - ' . $end->format('d/m/Y H:i') : '') . ' WIB';
        $this->block($pdf, $period, 168, 8, 5, 10, 9);
        $issued = new DateTimeImmutable($certificate['issued_at'], $zone);
        $this->block($pdf, 'Diterbitkan pada ' . $issued->format('d/m/Y H:i') . ' WIB', 180, 7, 5, 10, 9);
        $this->block($pdf, 'Diterbitkan secara elektronik berdasarkan verifikasi Organizer. Berlaku dalam sistem Volunova.', 189, 6, 4, 8, 8);
        return $pdf->Output('S');
    }

    private function block(tFPDF $pdf, string $text, float $top, float $height, float $lineHeight, float $fontSize, float $minSize, string $style = ''): void
    {
        // Ukur teks dengan fon yang disematkan dan pecah menjadi beberapa baris agar nama atau judul panjang tampil utuh.
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        do {
            $pdf->SetFont('DejaVu', $style, $fontSize);
            $lines = $this->wrap($pdf, $text, 243);
            if (count($lines) * $lineHeight <= $height) break;
            $fontSize -= .5;
        } while ($fontSize >= $minSize);
        if (count($lines) * $lineHeight > $height) {
            throw new RuntimeException('Certificate text does not fit the printable area.');
        }
        foreach ($lines as $index => $line) {
            $pdf->SetXY(27, $top + $index * $lineHeight);
            $pdf->Cell(243, $lineHeight, $line, 0, 0, 'C');
        }
    }

    private function wrap(tFPDF $pdf, string $text, float $width): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', $text) as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if ($pdf->GetStringWidth($candidate) <= $width) {
                $line = $candidate;
                continue;
            }
            if ($line !== '') {
                $lines[] = $line;
            }
            $line = '';
            foreach (preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) as $character) {
                if ($line !== '' && $pdf->GetStringWidth($line . $character) > $width) {
                    $lines[] = $line;
                    $line = '';
                }
                $line .= $character;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }
        return $lines ?: [''];
    }
}
