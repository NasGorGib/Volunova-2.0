# Progres refactor Volunova

Branch lokal: `refactor/12-kelas-dppl`. Pemetaan sebelum refactor ada di [acuan 12 kelas](REFACTOR-12-KELAS.md). Cadangan dan hasil pengujian sebelum perubahan ada di [laporan kondisi awal](BASELINE-REFACTOR-12-KELAS.md).

## Implementasi tahap 3–5

| Tahap | Kelas domain hasil penggabungan |
|---|---|
| 3 | Notifikasi, Profil, Akun |
| 4 | VerifikasiAkun, ManajemenPengguna |
| 5 | Kegiatan, KatalogKegiatan, PublikasiKegiatan, PendaftaranKegiatan, Kehadiran, Sertifikat, MonitoringKegiatan |

Kelas berada di `app/models/<NamaKelas>.php`. Domain.php memuat model dan Exceptions.php memuat sepuluh kelas kesalahan. Fungsi penghubung HTTP berada di `app/controllers/Permintaan*.php`. Halaman publik dan skrip CLI menggunakan implementasi ini. Template, status database, dan parameter HTTP tetap mengikuti kontrak sebelum refactor.

Perubahan web memakai fungsi controller dengan nama snake_case, berkas dan kelas PascalCase, serta konstanta UPPER_SNAKE_CASE. Operasi domain memakai camelCase sesuai nama yang sudah disetujui di DPPL. Tipe masukan dan keluaran dinyatakan pada deklarasi yang mendukungnya. Parameter formulir yang dapat menerima nilai tidak valid tetap diperiksa sebelum digunakan. Contoh PDF dosen dipakai sebagai referensi PHP. Perubahan nama tabel dan migrasi framework berada di luar refactor ini.

ManajemenPengguna mengunci akun dan memulai transaksi keputusan Admin. VerifikasiAkun memeriksa dan memutus pengajuan KTM di transaksi tersebut. Kehadiran menyimpan keputusan dan memanggil Sertifikat sebelum commit. Kegiatan menghitung status efektif dari waktu database. KatalogKegiatan menyediakan query informasi kegiatan yang juga dipakai untuk membaca kegiatan milik Organizer.

## Pengujian dan kelanjutan

Data uji peran versi lama disiapkan dengan menjalankan inisialisasi skema terlebih dahulu, kemudian menghapus kolom peran pada database uji legacy sebelum menjalankan migrasi. Assertion suite tetap dijalankan. Baseline awal memiliki satu kegagalan pada penyiapan data ini.

Pengujian regresi akhir menggunakan database uji terpisah. Ringkasan tiap suite disimpan di `tmp/refactor-final-20270101/results/results.json`. Pengujian manual dan pengisian DUPL menunggu pengguna.

## Hasil akhir pengujian otomatis

Pada 1 Januari 2027, semua 20 suite fitur dan audit antarmuka lulus. Server MySQL sementara sudah dihentikan. Pemeriksaan sintaks lulus untuk 108 berkas PHP dan semua 45 operasi publik DPPL tersedia pada 12 kelas utama. Sepuluh kelas exception dicatat terpisah.

Seluruh 15 berkas PNG pada audit tujuh halaman identik byte demi byte dengan cadangan sebelum refactor. Audit visual menggunakan data simulasi yang sama. Suite fitur menggunakan database uji dan mencakup publikasi, pendaftaran, kehadiran, sertifikat, peran serta navigasi. Verifikasi manual berikutnya menggunakan alur Organizer membuat draft, Admin menyetujui publikasi, Volunteer mendaftar, Organizer menerima dan mencatat Hadir setelah kegiatan berakhir, lalu Volunteer mengunduh sertifikat melalui Riwayat.
