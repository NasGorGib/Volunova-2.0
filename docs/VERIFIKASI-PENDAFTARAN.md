# Daftar Pendaftar dan Verifikasi Pendaftaran oleh Organizer

Fitur ini menindaklanjuti FR-18 (daftar peserta milik Organizer) dan isi skenario
#8 SRS (menerima/menolak pengajuan). Judul asli skenario #8 adalah **Verifikasi
Kehadiran**, tetapi fitur ini memutuskan pendaftaran; pencatatan kehadiran pada
skenario #10/FR-10 kini tersedia terpisah di
[Verifikasi Kehadiran](VERIFIKASI-KEHADIRAN.md). Ringkasan perbedaan sumber tersimpan di
[Acuan SRS](SRS-ACUAN.md).

## Cara menggunakan

1. Login sebagai Organizer yang membuat kegiatan.
2. Buka **Kegiatan Saya** melalui tombol beranda, lalu **Lihat detail** kegiatan.
   Sidebar Kegiatan Saya tetap membuka submenu Tambah Kegiatan.
3. Pilih **Daftar Pendaftar**. Ringkasan menampilkan total, menunggu, diterima,
   dan ditolak. Filter awal Menunggu verifikasi; daftar dibagi 20 pengajuan per halaman.
4. Pilih **Lihat pengajuan** untuk membaca identitas/profil pendaftar.
5. Pilih **Terima pendaftaran**, atau isi **Alasan penolakan** lalu pilih
   **Tolak pendaftaran**. Hasil tersimpan dan tetap terlihat setelah reload.
6. Volunteer membuka kembali detail kegiatan untuk melihat Diterima/Ditolak.
   Alasan penolakan tampil pada pengajuan miliknya sendiri.

Data yang ditampilkan kepada pemilik kegiatan: username, nama lengkap bila ada,
universitas, jurusan, domisili, tanggal pengajuan, status, serta hasil peninjauan.
Data profil merupakan profil terkini, bukan salinan saat mendaftar. Profil lama
yang tidak tersedia memakai username sebagai pengganti. Email, password, NIM,
dan telepon tidak disertakan dalam respons daftar/detail pendaftar.

## Aturan keputusan

- Pilihan pengguna pada **8 Desember 2026**: keputusan baru hanya sebelum waktu
  mulai kegiatan, termasuk setelah batas pendaftaran Volunteer berakhir.
  Kegiatan harus active dan publication_status approved. Draft, publikasi
  menunggu/ditolak, kegiatan completed, atau kegiatan yang sudah mulai hanya
  dapat dibaca oleh pemiliknya; aksi keputusan tidak tersedia.
- Penolakan wajib memiliki alasan nonkosong, maksimal 1000 karakter, yang dapat
  dibaca Volunteer pemilik pengajuan. Teks ditampilkan dengan escaping/textContent.
- Hanya `pending` yang dapat diputuskan. Keputusan final belum dapat diubah;
  pembatalan, pengajuan ulang, dan notifikasi email/realtime belum dibuat.
  Pencatatan kehadiran tersedia sebagai alur terpisah setelah penerimaan.
- Pending dan accepted memakai satu slot. Penerimaan tidak mengambil slot kedua;
  penolakan melepas cadangan melalui perhitungan status yang sudah ada. Kuota
  tetap satu angka per kegiatan, tanpa memperkenalkan kuota menurut jenis peran.
- Organizer lain, Admin, Volunteer, dan akun tanpa peran tidak memperoleh akses
  peninjauan Organizer ini. Kegiatan lama/demo tanpa organizer_id tetap tidak
  mempunyai pemilik; nama Organizer tidak dipakai untuk menebak kepemilikan.

## Struktur dan konsistensi data

`RegistrationReviewController` menangani validasi input/CSRF dan pemetaan error;
`RegistrationReview` menangani daftar/detail dan transaksi keputusan. Endpoint
memeriksa sesi serta peran dari database. Model membaca role dengan `FOR SHARE`,
mengunci kegiatan `FOR UPDATE`, kemudian pengajuan `FOR UPDATE`. Urutan kunci
kegiatan ini sama dengan pendaftaran Volunteer dan publikasi.

Waktu DB `NOW()` diperiksa setelah kunci diperoleh. Jika jadwal mulai terlewati
saat menunggu transaksi lain, keputusan baru ditolak. Status, versi, waktu,
reviewer, dan alasan disimpan dalam satu transaksi; kegagalan di-rollback.

Form membawa `review_version=0`; keputusan baru menaikkannya menjadi 1.
Pengiriman ulang keputusan sama dengan versi asal mengembalikan hasil tersimpan
tanpa mengganti waktu/reviewer/alasan, termasuk setelah kegiatan dimulai.
Pengulangan ini tidak membuat keputusan baru. Keputusan berbeda atau formulir
usang ditolak 409. Jika respons hilang, kirim ulang keputusan yang sama atau
muat ulang detail. Kuota dihitung dari status pending/accepted, bukan counter
kedua yang berisiko berubah dua kali.

```mermaid
stateDiagram-v2
    [*] --> Pending: Volunteer mengajukan dan mencadangkan slot
    Pending --> Accepted: Pemilik menerima sebelum mulai
    Pending --> Rejected: Pemilik menolak sebelum mulai dengan alasan
    Accepted --> [*]: Cadangan tetap satu slot
    Rejected --> [*]: Cadangan dilepas
```

```mermaid
classDiagram
    RegistrationReviewController --> RegistrationReview
    RegistrationReview --> Activity : membaca kegiatan milik akun
    RegistrationReview ..> RegistrationReviewException : throws
    ActivityRegistration --> Activity : reservasi dan pembacaan kuota
    class RegistrationReview {
        +read(organizerId, activityId, query) array
        +decide(organizerId, activityId, registrationId, version, decision, reason) array
    }
    class RegistrationReviewController {
        +read(organizerId, query) array
        +decide(organizerId, data, token) array
    }
```

Tabel activity_registrations tetap berhubungan ke users sebagai pendaftar dan
activities sebagai kegiatan; foreign key reviewed_by kini menunjuk users sebagai
reviewer. Metadata publikasi pada activities tetap terpisah dari metadata peserta.

## Migrasi dan API

Dari folder proyek, dengan MySQL Laragon aktif dan ekstensi mysqli:

```powershell
php scripts/migrate.php
```

Migrasi **005_registration_review.sql** menambah review_version, reviewed_at,
reviewed_by, rejection_reason, dan foreign key reviewer. Data historis dipertahankan
tanpa merekayasa tanggal/reviewer/alasan; versi awalnya 0. Pengulangan migrasi
tidak mereset keputusan. Skema instalasi baru juga memuat kolom tersebut.

Pada pemeriksaan awal MySQL utama tidak aktif. Pengguna kemudian telah
menjalankan migrasi 001 sampai 005 dengan sukses. Pembaruan kehadiran pada
8 Desember 2026 menerapkan migrasi 006 setelah backup dan memverifikasi data
utama tetap sama. Pengujian fitur tetap memakai database terpisah port 13308.

| Endpoint | Fungsi |
| --- | --- |
| GET pendaftar-kegiatan.php?activity_id=ID | Daftar milik Organizer; filter pending/accepted/rejected/all dan page. |
| GET pendaftar-kegiatan.php?activity_id=ID&registration_id=ID | Detail pengajuan pada kegiatan milik akun tersebut. |
| POST verifikasi-pendaftaran.php | activity_id, registration_id, review_version, decision accepted/rejected, reason untuk penolakan. |

GET mengembalikan HTML atau JSON bila Accept: application/json. POST menerima
JSON atau form native. Token CSRF melalui X-CSRF-Token atau csrf_token. Identitas
aktor selalu dari sesi; organizer_id/user_id/reviewed_by dalam body diabaikan.
JSON berhasil HTTP 200; native POST redirect 303 dengan feedback. Error: 401 sesi,
403 peran/CSRF, 404 kepemilikan/pengajuan, 405 metode, 409 keputusan/waktu/status,
422 input, dan 500 gangguan proses. Respons tidak di-cache.

Tampilan memakai template registration-applicants.php dan partial
registration-decision-form.php. JavaScript khusus memperbaiki pengalaman form
native: validasi saat submit, fokus field/error, indikator penyimpanan, dan
pencegahan klik bersamaan. CSS bersama, font lokal, dan skrip defer digunakan
kembali. Tidak ada library UI atau permintaan data pihak ketiga baru.

## Verifikasi 8 Desember 2026

```powershell
npm.cmd --prefix tests/ui run review
```

Tes memerlukan MySQL dan membuat database ber-token
volunova_test_registration_review_...; token diverifikasi sebelum mutasi/cleanup.
VOLUNOVA_DB_PORT dapat menunjuk instance uji terpisah. VOLUNOVA_PHP_BINARY dan
VOLUNOVA_BROWSER_PATH dapat menyesuaikan executable. Default PHP suite ini
adalah PHP Laragon 8.1.10 yang sudah memuat mysqli.

**20 kelompok pemeriksaan lulus** pada PHP 8.1.10, MySQL 8.0.30, dan Edge.
Mencakup migrasi lama/ulang, hak akses dan privasi, validasi/CSRF, peninjauan
setelah deadline, waktu setelah menunggu kunci, enam keputusan identik paralel,
dua keputusan berlawanan, rollback, perebutan slot bersamaan dengan penolakan,
paginasi, respons hilang, klik ganda, navigasi keyboard, alasan sebagai teks,
serta form tanpa JavaScript.

Daftar/detail diperiksa pada lebar 320/390/768/1280 px dan teks 200% pada
320/1280 px. Tujuh keadaan axe tidak menunjukkan pelanggaran otomatis.
Fokus tombol setelah mengisi alasan diperiksa berada di atas navigasi mobile.
Hasil, screenshot, dan log berada di tmp/registration-review-tests/.

Regresi juga lulus: 25 kelompok pendaftaran, 18 peran, 16 Organizer, 21 publikasi,
serta audit UI umum. Total **100 kelompok fitur** di luar audit UI umum.
Smoke test Apache port 18080 dengan PHP 8.1 juga lulus untuk alias URL Laragon,
alias DocumentRoot public, aset, daftar/detail, keputusan native dengan redirect
303, dan penolakan akses HTTP ke sumber pengujian privat. Database tetap terpisah.
Pengujian otomatis belum mencakup Firefox/Safari, perangkat nyata, pembaca layar,
atau pengukuran NFR produksi. Ini pemeriksaan mandiri, bukan peer review.
