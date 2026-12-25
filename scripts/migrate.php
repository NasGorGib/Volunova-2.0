<?php
// Jalankan dari CLI. Tidak menimpa tabel atau akun yang sudah ada.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../config/bootstrap.php';

try {
    foreach (['001_activity_registration.sql', '002_account_roles.sql', '003_organizer_activities.sql', '004_admin_publication.sql', '005_registration_review.sql', '006_activity_attendance.sql', '007_participation_awards.sql', '008_remove_xp.sql', '009_activity_management.sql', '010_activity_categories.sql', '011_account_activation.sql', '012_account_verification.sql', '013_notifications_photos.sql', '014_ktm_verification.sql'] as $migration) {
        $sql = file_get_contents(__DIR__ . '/../database/migrations/' . $migration);
        $conn->multi_query($sql);
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->more_results() && $conn->next_result());
        echo 'Migrasi ' . $migration . " selesai.\n";
    }

    if (in_array('--seed-demo', $argv, true)) {
        $count = (int) $conn->query('SELECT COUNT(*) AS total FROM activities')->fetch_assoc()['total'];
        if ($count > 0) {
            echo "Data kegiatan sudah ada. Seed contoh dilewati.\n";
            exit;
        }
        $start = (new DateTimeImmutable('+30 days'))->setTime(8, 0);
        $end = $start->modify('+4 hours');
        $deadline = $start->modify('-1 day');
        $title = '[Contoh] Aksi Bersih Taman';
        $summary = 'Data contoh untuk mencoba pendaftaran kegiatan di Volunova.';
        $description = "Kegiatan ini adalah data demonstrasi, bukan acara yang benar-benar dipublikasikan.\n\nGunakan kegiatan ini untuk mencoba alur melihat detail dan mengajukan pendaftaran.";
        $organizer = 'Tim Demo Volunova';
        $location = 'Lokasi contoh, Bandung';
        $startsAt = $start->format('Y-m-d H:i:s');
        $endsAt = $end->format('Y-m-d H:i:s');
        $closesAt = $deadline->format('Y-m-d H:i:s');
        $quota = 30;
        $statement = $conn->prepare("INSERT INTO activities
            (judul, ringkas, deskripsi, organizer, lokasi, mulai_at, selesai_at, batas_pendaftaran_at, kuota, status, publication_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 'approved')");
        $statement->bind_param('ssssssssi', $title, $summary, $description, $organizer, $location, $startsAt, $endsAt, $closesAt, $quota);
        $statement->execute();
        echo "Satu kegiatan contoh ditambahkan.\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, "Migrasi gagal: " . $error->getMessage() . "\nPastikan database dan tabel users telah dibuat dari database/volunova.sql.\n");
    exit(1);
}
