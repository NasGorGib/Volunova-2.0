# Verifikasi Kehadiran Peserta oleh Organizer

Fitur ini melaksanakan FR-10 dan skenario #10 SRS: Organizer memilih peserta
dan menyimpan kehadirannya. Ini terpisah dari keputusan pendaftaran pada isi
skenario #8 yang berjudul sama dalam sumber. Acuan Word menyebut prasyarat
“Kegiatan telah berlangsung dan peserta telah terdaftar”; batas waktunya
diperjelas melalui pilihan pengguna, tanpa mengubah judul sumber SRS.

## Panduan penggunaan

1. Login sebagai Organizer pemilik kegiatan.
2. Buka **Kegiatan Saya** melalui tombol beranda, lalu **Lihat detail**.
3. Pilih **Kehadiran Peserta**, kemudian **Lihat kehadiran** pada peserta.
   Tautan langsung juga ada pada kartu kegiatan dan detail pengajuan Diterima.
4. Pilih **Hadir** atau **Tidak hadir**, lalu **Simpan kehadiran**.
5. Untuk koreksi, buka kembali peserta, pilih status baru, dan simpan.
   Riwayat mencatat status lama/baru, versi, waktu WIB, dan akun pencatat.
6. Volunteer membuka detail kegiatan untuk melihat status kehadiran miliknya.

Halaman hanya berisi peserta dengan pendaftaran Diterima. Filter Semua,
Belum dicatat, Hadir, dan Tidak hadir disertai ringkasan serta paginasi
20 peserta per halaman. Profil yang ditampilkan mengikuti data terkini:
username, nama lengkap, universitas, jurusan, dan domisili. Profil yang tidak
tersedia memakai username. Email, NIM, telepon, dan password tidak dikirim.

## Aturan yang disepakati pada 8 Desember 2026

- Pencatatan dibuka **setelah waktu selesai** kegiatan. Bila selesai_at kosong,
  pencatatan dibuka **sejak waktu mulai**. Perbandingan menggunakan waktu
  database WIB, termasuk tepat pada waktu batas tersebut.
- Kegiatan harus approved dengan lifecycle active atau completed. Tidak perlu
  mengubah lifecycle menjadi completed terlebih dahulu; fitur ini tidak
  menyediakan atau menjalankan perubahan lifecycle otomatis.
- Hanya Organizer pemilik dan peserta yang pendaftarannya accepted. Pending,
  rejected, kegiatan tanpa pemilik, Organizer lain, Admin, Volunteer, dan akun
  tanpa peran tidak dapat menggunakan endpoint pencatatan Organizer ini.
- **Koreksi diperbolehkan**, dengan riwayat perubahan tersimpan. Status awal
  adalah unmarked (Belum dicatat), bukan otomatis Tidak hadir.
- Tidak ada aksi mengembalikan ke Belum dicatat pada tahap ini. Pengiriman
  status yang tidak berubah tidak membuat versi/riwayat baru.
- Kehadiran terpisah dari penerimaan pendaftaran. Hadir maupun Tidak hadir
  tidak mengubah status accepted atau kuota. Pending/accepted tetap memakai
  slot sesuai aturan pendaftaran sebelumnya.
- Volunteer hanya melihat status kehadiran pengajuannya sendiri pada detail
  kegiatan. [Sertifikat](SERTIFIKAT.md) mengikuti Hadir/Tidak hadir secara atomik:
  diterbitkan saat Hadir, dicabut saat Tidak hadir, diaktifkan kembali saat Hadir.
  Sistem XP dibatalkan oleh pengguna; tidak ada pemberian atau penarikan poin.
  Notifikasi eksternal belum ditambahkan.
  [Riwayat Kegiatan](RIWAYAT-KEGIATAN.md) kini tersedia untuk Volunteer;
  riwayat pencatatan pada halaman kehadiran tetap merupakan audit Organizer.

## Model, transaksi, dan koreksi bersamaan

`AttendanceController` memvalidasi CSRF dan input, lalu memetakan hasil/error.
`ActivityAttendance` membaca daftar/detail dan menyimpan perubahan. Identitas
aktor selalu dari sesi; body organizer_id/user_id/recorded_by tidak dipercaya.

Saat menyimpan, model membaca role dengan FOR SHARE, mengunci kegiatan dengan
FOR UPDATE, lalu pengajuan dengan FOR UPDATE. Urutan ini mengikuti pendaftaran
dan peninjauan Organizer. Waktu DB diperiksa setelah kunci didapat agar waktu
yang berubah selama menunggu transaksi lain tidak memakai snapshot lama.

Form membawa attendance_version. Perubahan memerlukan versi terkini dan
menaikkan versi satu kali. Status, versi, waktu, pencatat, dan satu baris audit
disimpan atomik. Jika INSERT audit gagal, UPDATE kehadiran ikut di-rollback.
Keputusan berbeda dari formulir usang menghasilkan ATTENDANCE_CONFLICT (409).
Organizer harus memuat ulang sebelum mengoreksi.

Pengulangan pilihan yang baru tersimpan dengan versi asal, atau penyimpanan
status yang tidak berubah dengan versi terkini, mengembalikan hasil tanpa
mengganti waktu/pencatat dan tanpa audit tambahan. Pengiriman formulir lama
setelah koreksi berikutnya ditolak. Jika respons terputus, kirim ulang pilihan
yang sama atau muat ulang detail sebelum memilih koreksi berbeda.

```mermaid
stateDiagram-v2
    [*] --> BelumDicatat
    BelumDicatat --> Hadir: Pemilik mencatat setelah waktu pencatatan
    BelumDicatat --> TidakHadir: Pemilik mencatat setelah waktu pencatatan
    Hadir --> TidakHadir: Koreksi versi terkini dan simpan audit
    TidakHadir --> Hadir: Koreksi versi terkini dan simpan audit
```

```mermaid
classDiagram
    AttendanceController --> ActivityAttendance
    ActivityAttendance --> Activity : membaca kegiatan milik akun
    ActivityAttendance ..> AttendanceException : throws
    class AttendanceController {
        +read(organizerId, query) array
        +record(organizerId, data, token) array
    }
    class ActivityAttendance {
        +read(organizerId, activityId, query) array
        +record(organizerId, activityId, registrationId, version, attendance) array
    }
```

```mermaid
erDiagram
    activities ||--o{ activity_registrations : memiliki
    users ||--o{ activity_registrations : mendaftar
    activity_registrations ||--o{ activity_attendance_changes : mencatat_perubahan
    users ||--o{ activity_attendance_changes : pencatat
```

Audit disimpan lengkap di database. Detail Organizer menampilkan hingga
20 perubahan terbaru untuk membatasi ukuran respons. Riwayat lebih lama tidak
dihapus. Penghapusan peserta/akun dan ekspor audit belum disediakan.

## Migrasi dan kontrak

Migrasi **006_activity_attendance.sql** menambah attendance_status,
attendance_version, attendance_recorded_at, attendance_recorded_by pada
activity_registrations, serta tabel activity_attendance_changes dengan unique
key (registration_id, version) dan foreign key peserta/pencatat. Skema baru
database/volunova.sql juga memuat struktur tersebut. Migrasi tidak menebak
kehadiran historis dan tidak mengganti metadata peninjauan pendaftaran.

Migrasi 006 **sudah diterapkan pada database utama lokal pada 8 Desember 2026**,
setelah backup privat tmp/backups/volunova-before-attendance-20261208-151344.sql.
Digest data akun/profil/kegiatan serta seluruh kolom pendaftaran yang sudah
ada dibandingkan sebelum/sesudah dan tetap sama. Kehadiran lama unmarked,
versi 0, tanpa waktu/pencatat; audit masih kosong. Tidak ada kehadiran nyata
yang ditandai oleh pengujian. Pengguna sebelumnya juga telah menjalankan
migrasi 001–005 dengan sukses.

Untuk instalasi lain, dari folder proyek dengan MySQL aktif:

```powershell
& "D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe" scripts/migrate.php
```

PHP default D:/PHP/php.exe pada komputer ini belum memuat mysqli; contoh di
atas memakai PHP Laragon secara langsung.

| Endpoint | Fungsi |
| --- | --- |
| GET kehadiran-kegiatan.php?activity_id=ID | Daftar diterima, ringkasan, filter all/unmarked/present/absent dan page. |
| GET kehadiran-kegiatan.php?activity_id=ID&registration_id=ID | Detail kehadiran dan 20 audit terbaru milik Organizer. |
| POST verifikasi-kehadiran.php | activity_id, registration_id, attendance_version, attendance_status present/absent. |

GET menyediakan HTML atau JSON dengan Accept: application/json. POST menerima
JSON atau form native; CSRF via X-CSRF-Token atau csrf_token. Sukses JSON 200,
native POST 303 dengan feedback. Error: 401 sesi, 403 role/CSRF, 404 kepemilikan
atau bukan peserta diterima, 405 metode, 409 waktu/status/versi, 422 input,
500 gangguan proses. Respons tidak di-cache.

Activity menambahkan attendance_status dan attendance_recorded_at di dalam
pendaftaran milik akun pada kegiatan.php. Tidak ada pengiriman audit atau
profil peserta lain pada endpoint Volunteer tersebut.

## Antarmuka dan pemeriksaan

Modern Web Guidance forms diterapkan: dua pilihan radio native dalam fieldset
dengan legend, label yang dapat diklik, validasi saat submit, fokus error,
CSRF POST, status penyimpanan, dan form tetap bekerja tanpa JavaScript.
Filter GET memakai search dan tombol eksplisit. Skrip defer, font lokal, token
CSS, serta CSS bersama digunakan kembali; tidak ada library UI baru.

```powershell
npm.cmd --prefix tests/ui run attendance
```

Suite membuat database volunova_test_attendance_... ber-token dan memverifikasi
pemiliknya sebelum mutasi/cleanup. Tidak memakai database utama. Konfigurasi
VOLUNOVA_DB_PORT, VOLUNOVA_PHP_BINARY, dan VOLUNOVA_BROWSER_PATH dapat diberikan;
default PHP suite adalah PHP Laragon 8.1.10/mysqli. Hasil/log/screenshot tersimpan
di tmp/attendance-tests/.

**20 kelompok kehadiran lulus**, termasuk migrasi lama/ulang, izin/privasi,
pending/rejected, waktu selesai/fallback mulai, waktu setelah menunggu kunci,
koreksi versi, enam kiriman identik bersamaan, dua pilihan berlawanan, rollback
bila audit gagal, kuota tetap, paginasi, audit lengkap dengan tampilan terbatas,
keyboard, native POST/303, klik ganda, XSS, respons terputus, dan status Volunteer.

Daftar/detail diperiksa pada lebar 320/390/768/1280 px dan teks 200% pada
320/1280 px. Delapan keadaan axe lulus tanpa pelanggaran otomatis; fokus tombol
keyboard berada di atas navigasi mobile. Runtime: PHP 8.1.10, MySQL 8.0.30,
Edge 158.0.4370.61. Semua sintaks PHP dan JavaScript yang diubah lulus.
Smoke test Apache/PHP 8.1 pada port 18080 juga lulus untuk URL alias Laragon,
alias DocumentRoot public, aset, daftar/detail milik akun, native POST/303,
hasil beserta audit, dan penolakan akses sumber privat. Database tetap terpisah.

Regresi 25 kelompok pendaftaran, 18 peran, 16 Organizer, 21 publikasi, dan
20 peninjauan pendaftaran juga lulus, serta audit UI umum. Total **120 kelompok
fitur** di luar audit umum. Pemeriksaan ini belum mencakup Firefox/Safari,
perangkat nyata, pembaca layar, atau pengukuran NFR produksi. Ini pemeriksaan
mandiri, bukan peer review.
