<?php
require_once __DIR__ . '/../vendor/tfpdf/font/unifont/ttfonts.php';
require_once __DIR__ . '/../vendor/tfpdf/tfpdf.php';

class CertificatePdf
{
    public function render(array $certificate): string
    {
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
        // Measure and wrap the actual embedded font; long names/titles are never clipped or abbreviated.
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
