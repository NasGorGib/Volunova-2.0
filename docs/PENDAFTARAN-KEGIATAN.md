# Use Case Mendaftar Kegiatan

Implementasi FR-08 memungkinkan akun yang sudah login dan melengkapi profil
mengajukan pendaftaran pada kegiatan yang tersedia. Data kegiatan dan pengajuan
tersimpan di MySQL, dan status pengajuan tetap terlihat setelah halaman dimuat
ulang, termasuk pada daftar kegiatan.

## Aturan yang diterapkan

- **Pilihan pengguna pada 4 Desember 2026:** satu slot langsung dicadangkan saat
  pengajuan dikirim. Status `pending` dan `accepted` sama-sama memakai kuota;
  `rejected` tidak memakai kuota. Ini menyesuaikan skenario SRS yang sebelumnya
  menjelaskan pengurangan kuota saat penerimaan peserta.
- Pengajuan baru berstatus `pending` (Menunggu verifikasi). Mengubah status dari
  pending menjadi accepted tidak mengambil slot kedua. Penolakan melepas
  cadangan karena kuota dihitung langsung dari status baris yang tersimpan.
- Satu pengguna hanya memiliki satu pengajuan per kegiatan, termasuk jika
  pengajuan tersebut sudah diterima atau ditolak. Pengajuan ulang/pembatalan
  belum disediakan. Antarmuka peninjauan Organizer kini tersedia; lihat
  [Verifikasi Pendaftaran](VERIFIKASI-PENDAFTARAN.md).
- Pengguna harus login dan memiliki profil lengkap sesuai validasi yang sudah
  ada. Sejak fitur [Pemilihan Peran Akun](PERAN-AKUN.md) pada 6 Desember 2026,
  endpoint juga mensyaratkan peran Volunteer dari database. Akun yang belum
  memilih peran diarahkan ke pemilihan; Organizer tidak dapat mengajukan.
- Kegiatan harus berstatus active, belum dimulai, belum melewati batas
  pendaftaran, dan memiliki slot kosong. Jika batas pendaftaran tidak diisi,
  waktu mulai kegiatan menjadi batasnya. Perbandingan menggunakan waktu server
  dengan zona Asia/Jakarta; tanggal yang disimpan berupa waktu lokal WIB.
- Draft tidak ditampilkan pada daftar/detail. Kegiatan completed dapat dilihat
  melalui detail, tetapi tidak menerima pengajuan baru. Daftar menampilkan
  kegiatan active, dengan penanda jika penuh atau sudah ditutup.

```mermaid
flowchart LR
    A[Login dan lengkapi profil] --> B[Lihat kegiatan dari database]
    B --> C[Kirim pengajuan]
    C --> D{Valid dan masih ada kuota?}
    D -->|Ya| E[Simpan pending dan cadangkan satu slot]
    E --> F[Tampilkan Menunggu verifikasi]
    D -->|Tidak| G[Tampilkan alasan dan langkah pemulihan]
```

## Struktur implementasi

Halaman dan endpoint berada di `public/`; controller di `app/controllers/`,
model di `app/models/`, serta helper CSRF di `app/support/csrf.php`.
Konfigurasi koneksi dimuat dari `config/bootstrap.php`.

- `kegiatan.php` dan `ActivityController`: daftar/detail bagi akun yang login,
  dengan status pengajuan milik akun tersebut saja.
- `Activity`: query kegiatan, perhitungan slot dari pending/accepted, dan
  pemformatan informasi tanggal/WIB untuk antarmuka.
- `daftar_kegiatan.php` dan `ActivityRegistrationController`: batas HTTP,
  autentikasi, token CSRF, ID, profil, serta hasil pendaftaran.
- `ActivityRegistration`: transaksi, pengecekan status/waktu/kuota, dan insert.
  Baris kegiatan dikunci dengan `SELECT ... FOR UPDATE` sebelum memeriksa slot.
  Semua proses pendaftaran kegiatan yang sama melewati kunci yang sama.
- `activity_registrations` memiliki unique key `(activity_id, user_id)` sebagai
  perlindungan tambahan terhadap pengajuan ganda. Foreign key menjaga hubungan
  dengan pengguna dan kegiatan. Kuota tidak dipercaya dari input browser.
- `check_session.php` menyediakan token acak terikat sesi. POST pendaftaran
  memvalidasi token melalui header `X-CSRF-Token`, atau field `csrf_token` untuk
  pengiriman form native. Token dan data pengguna tidak ditempatkan pada URL.
- Skrip detail memakai form POST native dengan peningkatan AJAX, progress,
  pencegahan submit berulang, pesan hasil persisten, fokus error, dan tautan
  pemulihan. Konten database dimasukkan sebagai teks, bukan HTML.

```mermaid
classDiagram
    ActivityController --> Activity
    ActivityRegistrationController --> Profile
    ActivityRegistrationController --> ActivityRegistration
    ActivityRegistrationController --> Activity
    ActivityRegistration ..> ActivityRegistrationException : throws
```

```mermaid
erDiagram
    users ||--o| profiles : memiliki
    users ||--o{ activity_registrations : mengajukan
    activities ||--o{ activity_registrations : menerima
```

Peninjauan Organizer kini tersedia. Perubahan status memakai
kunci baris kegiatan yang sama. Jangan mengurangi kuota lagi ketika pending
berubah menjadi accepted. Kuota tersedia adalah `kuota - COUNT(pending, accepted)`.

## Menyiapkan database

Aktifkan MySQL di Laragon. Untuk instalasi baru, impor `database/volunova.sql` terlebih
dahulu. Untuk database Volunova yang sudah memiliki users/profiles, jalankan
migrasi berikut melalui terminal Laragon dengan ekstensi mysqli aktif:

```powershell
php scripts/migrate.php
```

Opsional, untuk mencoba aplikasi tanpa data kegiatan sendiri:

```powershell
php scripts/migrate.php --seed-demo
```

Migrasi 001 hanya membuat tabel tambahan bila belum ada. Akun/profil tidak ditimpa.
Skrip kini juga menjalankan migrasi 002 untuk menambahkan kolom peran akun;
peran lama yang sudah dipilih tidak direset. Akun tanpa peran memilih setelah
login. Lihat [Panduan Peran Akun](PERAN-AKUN.md).
Migrasi 003 kemudian mengganti kolom nama menjadi `organizer` dan menambahkan
kepemilikan kegiatan. Field JSON kegiatan juga menjadi `organizer`; rincian
ada di [Panduan Menambah Kegiatan](MENAMBAH-KEGIATAN.md).
Migrasi 004 menambah Admin dan alur publikasi. Daftar/detail serta model
pendaftaran kini juga mensyaratkan `publication_status=approved`; draft,
menunggu, atau ditolak tidak dapat didaftari meskipun lifecycle tidak konsisten.
Alur ini dijelaskan di [Admin dan Publikasi](ADMIN-PUBLIKASI.md).
Migrasi 005 menambah metadata keputusan pendaftaran; alasan penolakan kini
disertakan dalam `pendaftaran` milik akun yang login pada detail kegiatan.
Migrasi 006 menambah kehadiran terpisah dari status penerimaan; hasil milik akun
juga tersedia pada detail. Lihat [Verifikasi Kehadiran](VERIFIKASI-KEHADIRAN.md).
Seed hanya menambahkan satu kegiatan berlabel `[Contoh]` jika tabel kegiatan
masih kosong, dengan waktu 30 hari ke depan. Data contoh tidak menyatakan ada
acara nyata dan tidak diterapkan otomatis saat halaman dibuka.

PHP CLI default pada komputer ini berada di `D:/PHP/php.exe` dan belum memuat
mysqli secara default. PHP Laragon yang diperiksa sudah memuat mysqli. Bila
terminal biasa masih memakai PHP CLI tersebut, contoh perintah yang sesuai:

```powershell
& 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe' scripts/migrate.php --seed-demo
```

Koneksi tetap memakai default lama (`127.0.0.1:3306`, database `volunova`).
Konfigurasi dapat diberikan melalui `VOLUNOVA_DB_HOST`, `VOLUNOVA_DB_PORT`,
`VOLUNOVA_DB_NAME`, `VOLUNOVA_DB_USER`, dan `VOLUNOVA_DB_PASSWORD` tanpa mengedit
kode. Detail error database dicatat pada log server; debug respons hanya aktif
bila `VOLUNOVA_DEBUG=1`.

Pada pengerjaan ini MySQL aplikasi di port 3306 tidak aktif. Migrasi dan use case
diuji pada instance MySQL terpisah di port 13308, dengan database disposable;
data Laragon pengguna tidak dimigrasikan atau ditulis oleh pengujian.

## Kontrak API

| Endpoint | Fungsi |
| --- | --- |
| `GET kegiatan.php` | Kegiatan active dengan ketersediaan dan status pengajuan akun yang login. |
| `GET kegiatan.php?id=ID` | Detail kegiatan active/completed, batas pendaftaran, kuota, dan status pengajuan akun tersebut. |
| `POST daftar_kegiatan.php` | JSON `activity_id` dan header CSRF, atau form POST dengan field token. Berhasil: HTTP 201 dan status pending. |

Respons konflik menyediakan snapshot kegiatan bila dapat dibaca, agar kuota dan
status di layar diperbarui. API tidak menerima identitas pendaftar dari body;
identitas selalu berasal dari sesi.

| HTTP | Alasan |
| --- | --- |
| 401 | Belum login. |
| 403 | Token CSRF tidak valid, peran belum dipilih, atau peran bukan Volunteer. |
| 404 | Kegiatan tidak ditemukan atau masih draft. |
| 405 | Metode HTTP tidak didukung. |
| 409 | Sudah mengajukan, kuota penuh, atau pendaftaran ditutup. |
| 422 | ID tidak valid atau profil belum lengkap. |
| 500 | Gangguan database/proses; pengajuan tidak diklaim berhasil. |

Jika koneksi terputus setelah server menyimpan data, muat ulang detail untuk
melihat status tersimpan. Unique key dan transaksi mencegah percobaan ulang
membuat pengajuan kedua.

## Menjalankan pemeriksaan

```powershell
npm.cmd --prefix tests/ui ci
npm.cmd --prefix tests/ui run audit
npm.cmd --prefix tests/ui run registration
```

Pemeriksaan registration memerlukan MySQL aktif pada koneksi yang dikonfigurasi.
Ia membuat database bernama `volunova_test_registration_...`, menandainya dengan
token pemilik run, dan hanya menghapus database bertanda tersebut. Tidak memakai
database `volunova`. Pengujian mencakup model, API PHP nyata, transaksi paralel,
browser, dan axe. `VOLUNOVA_PHP_BINARY` dapat menunjuk executable PHP; konfigurasi
browser mengikuti panduan di [Audit UI](UI-AUDIT.md).

Hasil otomatis disimpan ke `tmp/registration-tests/results.json`; screenshot dan
log sementara berada pada direktori yang sama. Hasil audit umum berada di
`tmp/web-audit/after/`. Pengujian ini belum menggantikan pemeriksaan pembaca layar,
Firefox/Safari, perangkat mobile nyata, atau pengukuran NFR produksi.

Verifikasi pada 4 Desember 2026: **25 kelompok pemeriksaan integrasi lulus**
pada PHP 8.5.11 dan MySQL 8.0.30, dengan browser Edge 158.0.4370.45. Enam proses
untuk pasangan pengguna/kegiatan yang sama hanya membuat satu pengajuan; lima
pengguna berbeda yang berebut satu slot hanya menghasilkan satu reservasi.
Penolakan melepas cadangan dan perubahan pending menjadi accepted tidak
mengambil slot kedua. Tujuh keadaan fitur yang diperiksa dengan axe tidak
menunjukkan pelanggaran otomatis. Alur koneksi terputus sesudah penyimpanan
juga pulih ke status tersimpan setelah reload. Batas pendaftaran diperiksa
kembali setelah menunggu kunci transaksi, sehingga pengajuan yang terlambat
selama menunggu tidak lolos menggunakan waktu pemeriksaan yang lama.
