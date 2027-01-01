<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/models/Domain.php';
try {
    $result = (new Sertifikat($conn))->syncExisting();
    echo 'Sinkronisasi Sertifikat: ' . $result['processed'] . ' pengajuan diperiksa; ' . $result['failed'] . " gagal.\n";
    exit($result['failed'] ? 1 : 0);
} catch (Throwable $error) {
    fwrite(STDERR, "Sinkronisasi belum dapat dilakukan. Jalankan migrasi terbaru dan periksa log server.\n");
    error_log('Volunova awards CLI: ' . $error->getMessage());
    exit(1);
}
