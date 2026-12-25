# Admin dan Persetujuan Publikasi Kegiatan

**Pembaruan 25 Desember 2026:** status Selesai kini dihitung otomatis dari
jadwal pada setiap pembacaan untuk kegiatan yang sudah disetujui. Ringkasan,
filter dan daftar lintas peran diselaraskan; kegiatan berakhir keluar dari
katalog/beranda Volunteer, dengan Riwayat/sertifikat tetap tersedia.
Lihat [Status Kegiatan](STATUS-KEGIATAN.md) untuk aturan terbaru. Tidak ada
migrasi atau penulisan data dari GET; catatan hitungan status tersimpan pada
versi lama di bawah dibaca sebagai riwayat implementasi.


Fondasi role Admin, dashboard dasar, dan alur publikasi melengkapi skenario SRS
#7/#20: Organizer membuat draft, mengajukan, lalu Admin menyetujui atau menolak
dengan alasan. Verifikasi pendaftaran peserta oleh Organizer kini tersedia
melalui [Panduan Verifikasi Pendaftaran](VERIFIKASI-PENDAFTARAN.md).

Revisi navigasi terakhir 25 Desember 2026 menghapus menu **Dashboard** yang
menduplikasi **Beranda**, baik pada template PHP maupun renderer JavaScript
untuk Profil Admin. Enam menu tetap: Beranda, Profil, Publikasi, Pengguna,
Monitoring dan Keluar. Ringkasan akun/kegiatan dan antrean tetap tersedia pada
`admin.php`, dengan judul **Beranda Admin**. Logo Beranda menjadi satu-satunya
tautan sidebar ke halaman ini dan diberi aria-current saat aktif. Breadcrumb,
tautan kembali serta pesan gagal memakai istilah Beranda; nama class/berkas
internal AdminDashboard tetap dipertahankan untuk kompatibilitas. Penyebutan
Dashboard pada catatan versi lama di bawah merupakan riwayat implementasi.

## Membuat akun Admin

Admin memakai halaman login yang sama. Admin tidak tersedia pada registrasi atau
pilihan peran publik. CLI membuat akun baru; username/email yang sudah digunakan
ditolak tanpa mengubah akun maupun password lama. Tidak ada kredensial default
atau promosi akun otomatis pada migrasi.

Dari terminal di `D:\laragon\www\Volunova`, jalankan satu perintah:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/create-admin.ps1
```

Prompt meminta username, email, password, dan konfirmasi. Password memakai
SecureString dan dikirim ke PHP melalui stdin, tanpa masuk argumen command line
atau file konfigurasi. Password 8–72 byte, tanpa spasi, dengan huruf kapital dan
karakter spesial. Batas 72 byte mencegah pemotongan oleh bcrypt PHP saat ini.

Jika PHP pada PATH belum memuat mysqli, gunakan PHP Laragon yang diperiksa:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/create-admin.ps1 -PhpBinary "D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe"
```

ExecutionPolicy Bypass hanya berlaku pada proses itu. Skrip inti
`scripts/create-admin.php` bersifat CLI-only dan memerlukan `--username`,
`--email`, serta `--password-stdin`. Integrasi otomatis harus mengirim password
melalui stdin. Setelah dibuat, login akan mengarahkan Admin ke `admin.php`.
Login juga mengganti data sesi lama sehingga token/feedback tidak terbawa
antarakun. Logout native Admin memakai POST dengan CSRF.

## Hak akses dan penggunaan

- `User::isValidRole()` mengenali Volunteer/Organizer/Admin pada data akun.
  `User::isSelectableRole()` membatasi pemilihan publik pada Volunteer/Organizer.
  Controller pemilihan dan `chooseRole()` menggunakan daftar terbatas ini.
- Dashboard/keputusan hanya untuk Admin. Pengajuan hanya untuk Organizer pemilik
  kegiatan. Izin berasal dari sesi dan database, bukan `role`, `admin_id`, atau
  `organizer_id` pada body. Pendaftaran tetap hanya untuk Volunteer.
- Dashboard menyediakan jumlah akun/kegiatan, pengajuan menunggu, dan kegiatan
  aktif yang sudah disetujui. Daftar memakai filter status dan paginasi 20 item.
- Perbaikan 15 Desember 2026: menu sidebar **Publikasi** membuka tampilan
  **Publikasi Kegiatan** melalui `admin.php?filter=pending`, dengan penanda aktif
  dan aria-current yang terpisah dari Dashboard. Detail tetap menandai Publikasi
  aktif; **Kembali ke publikasi** menuju antrean. Filter/paginasi tetap tersedia.
  `admin.php` tanpa filter tetap Dashboard, termasuk ringkasan dan antrean awal.
  Sebelumnya menu hanya menautkan fragmen antrean di Dashboard tanpa penanda
  aktif sehingga klik dapat terlihat tidak bereaksi. Antrean pending kosong
  kini menjelaskan bahwa Organizer harus menekan **Ajukan publikasi** pada
  draft; Admin tidak memublikasikan draft yang belum diajukan secara otomatis.
- Sejak 10 Desember 2026, menu **Monitoring** menyediakan pencarian/filter dan
  ringkasan pendaftaran, kuota, kehadiran, serta sertifikat secara read-only.
  Lihat [Monitoring Kegiatan](MONITORING-KEGIATAN.md). Pengambilan keputusan
  publikasi tetap melalui antrean/detail peninjauan yang sudah ada.
- Organizer membuka detail di Kegiatan Saya lalu menekan **Ajukan publikasi**.
  Admin membaca detail, lalu memilih **Setujui publikasi** atau mengisi alasan
  dan menekan **Tolak pengajuan**. Alasan wajib, maksimal 1000 karakter.
- Status menunggu dan alasan penolakan tersimpan pada detail Organizer.
  Notifikasi berupa antrean/count dashboard, feedback, dan status halaman;
  tidak ada email, push, atau pembaruan realtime.
- Sejak 9 Desember 2026, pengajuan ditolak bisa diperbaiki menjadi draft dan
  diajukan ulang; riwayat keputusan tersimpan dalam snapshot audit. Ubah/hapus
  hanya untuk draft/ditolak tanpa riwayat pendaftar. Lihat [Manajemen Kegiatan](MANAJEMEN-KEGIATAN.md).
  Direktori dan ringkasan pengguna kini tersedia read-only melalui menu Pengguna;
  lihat [Manajemen Pengguna](MANAJEMEN-PENGGUNA.md). Aktivasi/nonaktivasi dan
  verifikasi melalui peninjauan profil kini tersedia; lihat
  [Status dan Verifikasi Akun](STATUS-VERIFIKASI-AKUN.md). Promosi role melalui
  web, penarikan/pembatalan persetujuan dan pembuktian identitas lewat dokumen
  belum dibuat. Manajemen reward dikeluarkan dari
  rencana pengguna pada 10 Desember 2026. Keputusan pendaftaran peserta
  dan [pencatatan kehadiran](VERIFIKASI-KEHADIRAN.md) tersedia terpisah pada fitur Organizer.

## Status dan konsistensi

Perbaikan navigasi tersebut lulus **24 kelompok pemeriksaan publication**,
termasuk klik/Enter dari Dashboard dan Pengguna, judul/penanda aktif pada daftar
dan detail, kembali ke antrean, pesan kosong, GET read-only, axe, serta alur
persetujuan/penolakan yang sudah ada. Screenshot mobile diperiksa. Sintaks PHP/JS
lulus; integrasi berjalan di database uji terpisah pada port 13308. Tidak ada
migrasi atau perubahan data utama. Firefox/Safari dan pembaca layar belum diuji.

| Tindakan | `publication_status` | `activities.status` |
| --- | --- | --- |
| Simpan kegiatan | `draft` | `draft` |
| Ajukan publikasi | `pending` | `draft` |
| Admin menyetujui | `approved` | `active` |
| Admin menolak | `rejected` | `draft` |

Versi publikasi bermula 0, menjadi 1 saat pengajuan dan 2 saat keputusan.
Form membawa `publication_version`. Status/versi usang ditolak HTTP 409;
pengulangan tindakan sama dengan versi asal tepat mengembalikan hasil tersimpan
tanpa mengganti reviewer, waktu, atau alasan. Keputusan final tidak ditimpa Admin
lain. Kegagalan UPDATE di-rollback.

Pada siklus perbaikan berikutnya, edit juga menaikkan versi publikasi dan
mengembalikan status menjadi draft; versi tidak direset ke nol. Pengajuan serta
keputusan sesudahnya memakai versi terbaru. Replay keputusan sebelum perbaikan
tidak dapat mengganti hasil yang lebih baru; snapshot keputusan awal tetap disimpan.

Transaksi mengunci baris kegiatan dengan `SELECT ... FOR UPDATE`, sama seperti
pendaftaran. Peran dalam transaksi memakai locking read agar tidak membentuk
snapshot lama sebelum menunggu. Waktu mulai/deadline diperiksa menggunakan NOW()
database setelah kunci didapat. Jadwal lewat tidak bisa diajukan/disetujui;
pengajuan menunggu yang kedaluwarsa masih bisa ditolak.

Pengajuan mencatat `submitted_at`; keputusan mencatat `reviewed_by`,
`reviewed_at`, dan `rejection_reason` saat ditolak. Publikasi tidak mengubah
pendaftaran atau kuota: pending/accepted peserta tetap satu slot, rejected
peserta melepasnya. Daftar/detail umum dan model pendaftaran juga mensyaratkan
`approved`, sehingga data `active` yang belum disetujui tetap tidak tersedia.

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> MenungguAdmin: Organizer pemilik mengajukan
    MenungguAdmin --> Disetujui: Admin menyetujui
    MenungguAdmin --> Ditolak: Admin menolak dengan alasan
    Ditolak --> Draft: Organizer memperbaiki dengan audit
```

```mermaid
classDiagram
    PublicationController --> ActivityPublication
    AdminDashboard --> Activity
    class ActivityPublication {
        +submit(organizerId, activityId, version) array
        +review(adminId, activityId, version, decision, reason) array
    }
    class AdminDashboard {
        +read(query) array
    }
    class User {
        +ROLE_ADMIN
        +isValidRole(role) bool
        +isSelectableRole(role) bool
    }
```

## Kontrak dan lokasi

| Endpoint | Fungsi |
| --- | --- |
| `GET admin.php` | Dashboard HTML; `Accept: application/json` memilih JSON. |
| `GET admin.php?id=ID` | Detail peninjauan, termasuk draft bagi Admin. |
| `GET admin.php?filter=pending&page=2` | Filter draft/pending/approved/rejected dan paginasi. |
| `POST ajukan-publikasi.php` | Organizer mengajukan ID kegiatan dan versi miliknya. |
| `POST tinjau-publikasi.php` | Admin mengirim ID, versi, decision approved/rejected, dan reason untuk penolakan. |

POST menerima JSON atau form native. CSRF melalui `X-CSRF-Token` atau field
`csrf_token`. JSON berhasil HTTP 200; native memakai redirect 303 dengan
feedback pada detail. Kesalahan JSON: 401 sesi, 403 izin/CSRF, 404 kegiatan,
405 metode, 409 status/versi/jadwal, 422 input, dan 500 proses gagal.

View: `admin-dashboard.php`, `admin-navigation.php`, `publication-form.php`
di `app/views/`. Model: `ActivityPublication.php` dan `AdminDashboard.php`.
Controller: `PublicationController.php`. Skrip `volunova-publication.js`
menambahkan AJAX, status, fokus error, pencegahan klik ganda dan pemulihan hasil
hilang; form server tetap bekerja tanpa JavaScript. Teks kegiatan/alasan
di-escape atau dimasukkan melalui textContent. GET logout JSON lama masih
dipertahankan untuk antarmuka sebelumnya; logout native baru memakai POST/CSRF.

## Migrasi dan data lokal

Migrasi 004 memperluas enum role dan menambah metadata publikasi, indeks antrean,
serta foreign key reviewer. Saat kolom pertama ditambahkan, kegiatan publik
active/completed lama dipertahankan sebagai approved tanpa merekayasa reviewer
atau tanggal tinjau. Migrasi ulang tidak memublikasikan data baru yang belum
disetujui. Kepemilikan lama tetap NULL. Seed demo baru secara eksplisit approved,
berlabel contoh dan tanpa pemilik. Skema instalasi baru di `database/volunova.sql`.

Migrasi 004 **sudah diterapkan pada database utama lokal pada 7 Desember 2026**
setelah backup `tmp/backups/volunova-before-admin-20261207.sql`. Jumlah akun,
kegiatan, dan pendaftaran tetap sama. Tidak ada Admin utama yang dibuat;
pengguna menentukan kredensial melalui prompt CLI. Backup mengandung data
aplikasi dan disimpan di folder privat yang diabaikan Git.

Untuk instalasi lain, jalankan `php scripts/migrate.php` dari folder proyek
dengan PHP Laragon/mysqli aktif sebelum memakai kode baru.

## Pengujian 7 Desember 2026

```powershell
npm.cmd --prefix tests/ui run publication
npm.cmd --prefix tests/ui run registration
npm.cmd --prefix tests/ui run roles
npm.cmd --prefix tests/ui run organizer
npm.cmd --prefix tests/ui run audit
```

Tes publication membuat database ber-token
`volunova_test_organizer_publication_...`, terpisah dari data pengguna. Token
diperiksa sebelum mutasi/cleanup. Kredensial contoh hanya untuk database uji.
Hasil/log/screenshot berada di `tmp/publication-tests/`.

**21 kelompok pengujian Admin/publikasi lulus**, termasuk migrasi/ulang, CLI PHP
dan wrapper PowerShell dengan prompt SecureString disimulasikan, eskalasi peran,
CSRF, enam pengajuan bersamaan, dua Admin berlomba, rollback, jadwal setelah
menunggu kunci, publikasi sampai Volunteer mendaftar, penolakan, paginasi,
respons hilang, dan POST native. Data aktif tanpa persetujuan tetap diblokir,
termasuk sesudah migrasi dijalankan ulang.

Enam keadaan axe lulus. Dashboard diperiksa pada 320/390/768/1280 px; dashboard
dan detail pada teks 200% di 320/1280 px. Seluruh 25 kelompok pendaftaran,
18 kelompok peran, 16 kelompok Organizer, dan audit UI umum juga lulus.
Total 80 kelompok pemeriksaan fitur lulus, di luar rangkaian audit UI umum.
Runtime: PHP 8.5.11, MySQL 8.0.30, Edge 158.0.4370.61. Smoke test Apache/PHP 8.1
memeriksa URL Laragon, login Admin, native submission, keputusan, detail publik,
serta penolakan akses HTTP ke skrip CLI. Perangkat nyata, Firefox/Safari,
pembaca layar, dan NFR produksi belum diverifikasi.
