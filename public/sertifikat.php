<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/models/ParticipationAward.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$account = requireAccountRole($conn, User::ROLE_VOLUNTEER);
$rawId = $_GET['id'] ?? null;
$id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) : false;
if ($id === false) {
    out(false, 'ID sertifikat tidak valid.', ['code' => 'INVALID_CERTIFICATE'], 422);
}
try {
    $certificate = (new ParticipationAward($conn))->certificateForUser((int) $account['id'], $id);
    if (!$certificate) {
        out(false, 'Sertifikat aktif tidak ditemukan pada akun Anda.', ['code' => 'CERTIFICATE_NOT_FOUND'], 404);
    }
    require __DIR__ . '/../app/support/CertificatePdf.php';
    $pdf = (new CertificatePdf())->render($certificate);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $certificate['certificate_number'] . '.pdf"');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
} catch (Throwable $error) {
    error_log('Volunova certificate PDF: ' . $error->getMessage());
    out(false, 'Sertifikat belum dapat diunduh. Silakan coba lagi.', ['code' => 'CERTIFICATE_DOWNLOAD_FAILED'], 500);
}
