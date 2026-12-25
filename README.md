# Volunova

Aplikasi volunteering berbasis PHP native dan MySQL. Struktur proyek dipisahkan
menurut tanggung jawab agar halaman, logika aplikasi, konfigurasi, dan data mudah
ditemukan.

## Instalasi singkat untuk pemeriksa

1. Unduh/clone repositori, lalu aktifkan Apache dan MySQL di Laragon.
2. Gunakan PHP dengan ekstensi `mysqli`, `mbstring`, `fileinfo`, `gd`, dan `exif`.
   Pengujian lokal menggunakan PHP 8.1 dan MySQL 8.
3. Untuk instalasi baru, impor `database/volunova.sql` ke MySQL. Skema ini membuat
   database `volunova` tanpa akun, foto KTM, atau data pengguna lokal.
4. Sesuaikan variabel lingkungan koneksi database yang dijelaskan di bawah.
5. Buka `http://localhost/Volunova/`, atau jalankan server PHP dari folder proyek
   dengan `php -S 127.0.0.1:8000 -t public` dan buka `http://127.0.0.1:8000/`.
6. Daftarkan akun Volunteer dan Organizer melalui aplikasi. Buat akun Admin
   melalui CLI pada bagian **Admin**; tidak ada akun/password Admin bawaan.

Untuk database lama, simpan backup dahulu lalu jalankan `php scripts/migrate.php`
menggunakan koneksi database tujuan. Migrasi 014 meminta akun Volunteer/Organizer
yang sebelumnya terverifikasi untuk mengajukan verifikasi ulang dengan KTM.

`tmp/`, dokumen hasil tugas pada `output/`, kredensial lokal, sesi, dan
`node_modules/` tidak disertakan di GitHub. Launcher pengujian manual memerlukan
manifest lokal yang telah disiapkan, sehingga bukan langkah instalasi baru.

Revisi lingkup 10 Desember 2026: leaderboard, penukaran XP, manajemen reward,
dan Bagikan Pencapaian **dikeluarkan dari rencana pengembangan**, bukan ditunda.
Sertifikat tetap dipertahankan. Rincian dan pemetaan ke SRS asli tersedia pada
[Lingkup aktif](docs/SRS-ACUAN.md#lingkup-aktif-setelah-revisi-pengguna).

Beranda Volunteer diperbarui 25 Desember 2026: banner sambutan hijau, jumlah
kegiatan mendatang, enam kegiatan berjadwal terdekat, indikator kuota dan
pencarian overlay menuju katalog lengkap. Tahap ini tanpa ilustrasi/bookmark
dan tanpa migrasi baru. Lihat [Beranda Volunteer](docs/BERANDA-VOLUNTEER.md).

Beranda Organizer kini menampilkan banner hijau tanpa ilustrasi dan enam
kegiatan terbaru milik akun, dengan lima filter status serta angka menunggu
verifikasi/diterima terpisah. Sidebar **Kegiatan** membuka **Tambah Kegiatan**,
**Kegiatan Saya** dan **Buka Daftar Kegiatan**. Lihat
[Beranda Organizer](docs/BERANDA-ORGANIZER.md). Tidak perlu migrasi baru.

```text
Volunova/
├── app/
│   ├── controllers/       Koordinasi alur aplikasi
│   ├── models/            Akses data dan aturan domain
│   ├── support/           Fungsi pendukung, CSRF, dan akses akun
│   └── views/             Template tampilan PHP
├── config/bootstrap.php   Sesi, koneksi database, dan helper respons
├── public/                Halaman HTML dan endpoint PHP
│   └── assets/
│       ├── css/
│       ├── js/
│       └── fonts/
├── database/
│   ├── volunova.sql       Skema instalasi awal
│   └── migrations/        Perubahan skema bertahap
├── scripts/               Perintah CLI, termasuk migrasi
├── tests/
│   ├── backend/           Fixture/pemeriksaan PHP
│   └── ui/                Playwright dan axe
├── docs/                  Acuan SRS, panduan fitur, dan audit
├── output/documents/      Dokumen Word hasil tugas
└── tmp/                   Hasil uji dan berkas kerja sementara (diabaikan Git)
```

## Membuka aplikasi

Status kegiatan kini mengikuti jadwal secara otomatis saat data dimuat:
Admin/Organizer menampilkan **Selesai** sesudah waktu akhir, dan katalog/beranda
Volunteer menyembunyikan kegiatan tersebut. Riwayat serta sertifikat tetap
tersedia. Tidak perlu migrasi; lihat [Status Kegiatan](docs/STATUS-KEGIATAN.md).

Sidebar Volunteer kini menyediakan **Kegiatan** untuk membuka daftar kegiatan,
berurutan **Beranda, Profil, Kegiatan, Riwayat, Keluar**. Menu konsisten pada
halaman interaktif dan PHP; Notifikasi tetap di header kanan atas.

Aktifkan Apache dan MySQL melalui Laragon, lalu buka
**http://localhost/Volunova/**. Halaman awal otomatis menuju landing page.
Jika virtual host Laragon aktif, **http://volunova.test/** juga dapat digunakan.

Pada instalasi Laragon yang menyajikan direktori proyek, `.htaccess` mempertahankan
alamat lama seperti `http://localhost/Volunova/volunova-landing.html` dan endpoint
PHP lama. Apache harus mengaktifkan `mod_rewrite` dan `AllowOverride All` untuk
direktori ini. Konfigurasi Laragon lokal yang diperiksa sudah menyediakan keduanya.

Untuk virtual host/deployment baru, arahkan **DocumentRoot ke `public/`** sehingga
hanya halaman, endpoint, dan aset web yang disajikan. Root `index.php` dan aturan
kompatibilitas di `.htaccess` dipakai saat DocumentRoot masih direktori proyek.
Halaman/endpoint di `public/` mempertahankan nama sebelumnya agar tautan dan
permintaan relatif tetap konsisten.

Alternatif server pengembangan dari terminal di direktori proyek:

```powershell
php -S 127.0.0.1:8000 -t public
```

Buka http://127.0.0.1:8000/. Gunakan PHP dengan ekstensi `mysqli` aktif.

## Database

Pembaruan 25 Desember 2026: verifikasi Volunteer/Organizer kini melalui foto KTM
sisi depan (JPG/PNG/WebP maksimal 2 MB), pengajuan eksplisit dan keputusan Admin.
Buka **Profil → Kelola verifikasi akun**; Admin meninjau melalui **Pengguna**
dengan filter **Menunggu peninjauan KTM**. Foto privat dihapus setelah keputusan;
riwayat tetap tersimpan. Migrasi **014** diperlukan dan sengaja mencabut tanda
verifikasi lama Volunteer/Organizer sekali untuk pengajuan ulang. Lihat
[Verifikasi KTM](docs/VERIFIKASI-KTM.md). Status aktif dan fitur sesuai peran tetap
terpisah dari penanda verifikasi. Tes: `npm.cmd --prefix tests/ui run verification`.

Pembaruan 24 Desember 2026 menambahkan **Notifikasi**, identitas akun statis di
kanan atas dan unggah foto melalui **Profil** untuk Volunteer/Organizer/Admin.
Foto menerima JPG/PNG/WebP maksimal 2 MB; PHP memerlukan fileinfo dan GD.
Migrasi 013 menambah tabel notifikasi/foto tanpa mengubah data lama; pada lokal
utama dan database manual sudah diterapkan sesudah backup dan verifikasi restore.
Instalasi lain perlu menjalankan migrasi sebelum memakai fitur baru.
Lihat [Notifikasi dan Foto Profil](docs/NOTIFIKASI-FOTO-PROFIL.md).

Revisi terakhir 25 Desember 2026 mengembalikan Notifikasi dan badge belum dibaca
ke kanan atas, di sebelah identitas akun, untuk semua peran. Sidebar tetap tanpa
Notifikasi. Versi aset disamakan di seluruh halaman; shell HTML akun Apache
memakai no-store agar halaman baru mengambil versi aset terkini. Tombol Lihat
kegiatan tersedia pada riwayat kosong tetap dihapus. Tidak perlu migrasi.

Menu Dashboard Admin yang menduplikasi Beranda juga dihapus dari PHP/JavaScript.
Gunakan **Beranda** untuk membuka ringkasan pada `admin.php`; judul dan breadcrumb
kini **Beranda Admin**. Sidebar berisi Beranda, Profil, Publikasi, Pengguna,
Monitoring dan Keluar, termasuk ketika berpindah ke Profil atau Notifikasi.

Untuk instalasi baru, impor `database/volunova.sql`. Untuk database lama, baca
[Panduan Pendaftaran](docs/PENDAFTARAN-KEGIATAN.md) dan
[Panduan Peran Akun](docs/PERAN-AKUN.md) sebelum menjalankan:

```powershell
php scripts/migrate.php
# Opsional: isi satu kegiatan contoh bila tabel kegiatan kosong.
php scripts/migrate.php --seed-demo
```

Konfigurasi koneksi berada di `config/bootstrap.php`. Variabel lingkungan yang
didukung: `VOLUNOVA_DB_HOST`, `VOLUNOVA_DB_PORT`, `VOLUNOVA_DB_NAME`,
`VOLUNOVA_DB_USER`, dan `VOLUNOVA_DB_PASSWORD`.

Migrasi sekarang mencakup kegiatan/pendaftaran (001), peran akun (002), serta
kepemilikan kegiatan dan nama Organizer (003), Admin/publikasi (004), serta
peninjauan pendaftaran Organizer (005), kehadiran peserta (006), sertifikat (007),
penghapusan XP (008), manajemen kegiatan (009), kategori (010), serta aktivasi
akun (011), verifikasi akun (012), notifikasi/foto profil (013), serta pengajuan
verifikasi KTM (014).
Jalankan migrasi sebelum memakai kode baru pada database lama. Setelah login,
akun tanpa peran memilih Volunteer atau Organizer satu kali. Peran tersimpan
bersifat tetap; hanya Volunteer dapat mengajukan pendaftaran kegiatan.
Organizer dapat membuka **Tambah Kegiatan** dan **Kegiatan Saya** dari beranda.
Kegiatan baru selalu draft dan belum tampil untuk Volunteer. Nama Organizer
diambil dari akun; kegiatan lama tidak otomatis diberikan kepada akun mana pun.
Organizer mengajukan publikasi melalui detail kegiatan. Admin menyetujui atau
menolak dengan alasan; hanya kegiatan yang disetujui tampil untuk Volunteer.
Organizer pemilik kini dapat membuka **Daftar Pendaftar** pada kegiatan, lalu
menerima/menolak sebelum kegiatan dimulai. Penolakan wajib beralasan dan dapat
dilihat Volunteer pada detail kegiatannya. Rincian tersedia di
[Panduan Verifikasi Pendaftaran](docs/VERIFIKASI-PENDAFTARAN.md),
[Panduan Verifikasi Kehadiran](docs/VERIFIKASI-KEHADIRAN.md),
[Panduan Menambah Kegiatan](docs/MENAMBAH-KEGIATAN.md) dan
[Panduan Admin dan Publikasi](docs/ADMIN-PUBLIKASI.md).

## Admin

Admin memakai login biasa dan diarahkan ke `admin.php`. Dari folder proyek,
jalankan satu perintah berikut, lalu isi username, email, dan password:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/create-admin.ps1
```

Jika PHP default belum memuat mysqli, gunakan `-PhpBinary` sesuai contoh pada
[Panduan Admin](docs/ADMIN-PUBLIKASI.md). Tidak ada akun/password Admin default.
Migrasi 004 sudah diterapkan pada database lokal pada 7 Desember 2026 setelah
backup; akun yang ada tidak diubah.

## Pemeriksaan

```powershell
npm.cmd --prefix tests/ui ci
npm.cmd --prefix tests/ui run audit
npm.cmd --prefix tests/ui run registration
npm.cmd --prefix tests/ui run roles
npm.cmd --prefix tests/ui run organizer
npm.cmd --prefix tests/ui run publication
npm.cmd --prefix tests/ui run review
npm.cmd --prefix tests/ui run attendance
npm.cmd --prefix tests/ui run history
npm.cmd --prefix tests/ui run awards
npm.cmd --prefix tests/ui run search
npm.cmd --prefix tests/ui run management
npm.cmd --prefix tests/ui run users
npm.cmd --prefix tests/ui run monitoring
npm.cmd --prefix tests/ui run categories
npm.cmd --prefix tests/ui run accounts
npm.cmd --prefix tests/ui run sidebar
npm.cmd --prefix tests/ui run notifications
npm.cmd --prefix tests/ui run home
npm.cmd --prefix tests/ui run organizer-home
npm.cmd --prefix tests/ui run verification
npm.cmd --prefix tests/ui run activity-status
```

Pada **Daftar Kegiatan**, tekan **Cari kegiatan** untuk membuka overlay. Isi
kata kunci, kategori, lokasi, atau rentang tanggal mulai (WIB), lalu tekan
**Tampilkan hasil**. Filter tersimpan di URL dan bisa diatur
ulang; versi sederhana tersedia melalui `daftar-kegiatan.php` tanpa JavaScript.
Pembaruan 10 Desember 2026 menambahkan kategori dan migrasi 010. Rincian:
[Panduan Pencarian Kegiatan](docs/PENCARIAN-KEGIATAN.md).

Seluruh pencarian/filter daftar kini dibuka melalui tombol overlay, termasuk
**Cari pengguna**, **Cari kegiatan** pada Monitoring, **Filter publikasi**,
**Filter riwayat**, **Filter pendaftar**, dan **Filter kehadiran**. Isi kriteria
di panel lalu kirim; **Tutup/Esc** menutup tanpa menerapkan isian. Formulir biasa
tetap tersedia jika JavaScript/dialog tidak berjalan.
[Panduan Overlay Pencarian](docs/OVERLAY-PENCARIAN.md).

Admin membuka **Pengguna** pada sidebar/Beranda Admin untuk daftar akun,
pencarian username/email, filter peran/status/verifikasi, detail profil terbatas,
dan ringkasan keterlibatan. GET tetap read-only. Pada detail, Admin dapat
mengaktifkan/menonaktifkan akun non-Admin, meninjau pengajuan KTM yang masih
menunggu keputusan, serta mencabut tanda verifikasi melalui POST native dengan
konfirmasi dan riwayat. Penolakan KTM, nonaktivasi, serta pencabutan verifikasi
wajib alasan. Akun Nonaktif ditolak login dan sesi lama; reaktivasi memerlukan
login ulang. Verifikasi tetap penanda dan tidak membatasi fitur akun aktif.
Perubahan data profil membatalkan verifikasi/pengajuan terkait agar ditinjau
ulang; menyimpan profil yang sama mempertahankannya. Lihat
[Status dan Verifikasi Akun](docs/STATUS-VERIFIKASI-AKUN.md) dan aturan terbaru
[Verifikasi KTM](docs/VERIFIKASI-KTM.md).

Menu **Monitoring** untuk Admin menyediakan pencarian/filter kegiatan serta
ringkasan pendaftaran/kuota, kehadiran, dan sertifikat. Gunakan **Lihat ringkasan**
untuk detail dan **Perbarui data** untuk mengambil kondisi terbaru. Tahap ini
read-only, bekerja tanpa JavaScript, dan tidak memerlukan migrasi baru.
[Panduan Monitoring Kegiatan](docs/MONITORING-KEGIATAN.md).

Kategori dapat dipilih Organizer saat tambah/edit draft dan dipakai sebagai
filter pada Daftar Kegiatan. Migrasi 010 sudah diterapkan ke database utama lokal
sesudah backup dan verifikasi data lama. Pada 24 Desember 2026, pengguna meminta
penghapusan Rekomendasi Kegiatan (FR-12) dari aplikasi dan lingkup aktif. Menu,
kartu beranda, halaman/API dan logika rekomendasi telah dihapus; kategori/filter
tetap tersedia. Tidak ada migrasi atau perubahan data untuk penghapusan ini.
[Panduan Kategori dan Filter](docs/KATEGORI-KEGIATAN.md).

Migrasi 001 sampai 008 sudah diterapkan ke database utama lokal setelah backup.
Migrasi 009 untuk Manajemen Kegiatan juga sudah diterapkan pada 9 Desember 2026
sesudah backup, dengan data lama terverifikasi sama. Organizer membuka detail
di Kegiatan Saya untuk **Ubah kegiatan** atau **Hapus kegiatan** pada draft/
ditolak. Perbaikan kembali menjadi draft dan perlu diajukan ulang; riwayat
keputusan tetap tersimpan. [Panduan Manajemen Kegiatan](docs/MANAJEMEN-KEGIATAN.md).
Revisi 8 Desember 2026 menghapus XP sambil mempertahankan sertifikat dan semua
data akun, kegiatan, pendaftaran, serta kehadiran. Data XP lama dihapus oleh 008;
backup disimpan privat. Untuk database lama lain, backup dahulu sebelum migrasi.
Organizer membuka **Kehadiran Peserta** pada detail kegiatan, lalu memilih Hadir
atau Tidak hadir untuk peserta diterima. Pencatatan dibuka setelah waktu selesai
atau sejak mulai bila waktu selesai kosong; koreksi tersimpan dalam audit.
Volunteer melihat hasil pada detail kegiatannya. Menu **Riwayat** menampilkan
pendaftaran diterima yang kegiatan disetujuinya sudah berakhir, disertai filter
kehadiran dan paginasi. Tidak ada migrasi tambahan untuk riwayat. Rincian:
[Panduan Riwayat Kegiatan](docs/RIWAYAT-KEGIATAN.md).

Kehadiran Hadir yang memenuhi syarat otomatis menerbitkan sertifikat PDF.
Koreksi Tidak hadir mencabutnya; kembali Hadir mengaktifkan sertifikat yang sama.
Unduhan ada pada Riwayat. Sistem XP dan menu Peringkat telah dihapus.
PHP server membutuhkan mbstring (sudah aktif di PHP Laragon 8.1).
Untuk instalasi lain, jalankan migrasi lalu `scripts/sync-participation-awards.php`
dengan PHP CLI Laragon untuk menyelaraskan kehadiran lama yang sah.
Rincian: [Sertifikat](docs/SERTIFIKAT.md).

Audit UI menggunakan respons API simulasi. Pemeriksaan fitur lainnya memerlukan
MySQL dan membuat database uji tersendiri. Rincian prasyarat dan batas pengujian
tersedia di [Audit UI](docs/UI-AUDIT.md) dan
[Panduan Pendaftaran](docs/PENDAFTARAN-KEGIATAN.md), serta
[Panduan Peran Akun](docs/PERAN-AKUN.md) dan
[Panduan Menambah Kegiatan](docs/MENAMBAH-KEGIATAN.md).

## Pemetaan lokasi lama

| Sebelumnya | Sekarang |
| --- | --- |
| `models/` | `app/models/` |
| `controllers/` | `app/controllers/` |
| `lib/` | `app/support/` |
| `config.php` | `config/bootstrap.php` |
| HTML dan endpoint PHP di root | `public/` |
| `assets/*.css` dan `assets/*.js` | `public/assets/css/` dan `public/assets/js/` |
| `assets/fonts/` | `public/assets/fonts/` |
| `volunova.sql` | `database/volunova.sql` |

Dokumen Word yang sudah dibuat tetap berada di `output/documents/`. Referensi
path di dalam dokumen tersebut merekam lokasi saat dokumen dibuat; gunakan tabel
ini untuk menemukan fungsi pada struktur sekarang.

## Verifikasi penataan folder — 6 Desember 2026

- Seluruh 36 berkas sumber awal ditemukan pada lokasi baru. Model, controller,
  helper CSRF, bootstrap, skema SQL, dan JavaScript tetap identik byte per byte.
- Pemeriksaan sintaks PHP dan JavaScript lulus.
- Audit UI lulus pada tujuh halaman: 28 kombinasi ukuran viewport, pembesaran
  teks 200%, pemeriksaan keyboard, dan axe, dengan API simulasi.
- Seluruh 25 kelompok pemeriksaan pendaftaran lulus menggunakan PHP/MySQL
  nyata pada database uji terpisah di port 13308.
- Apache lokal sementara memverifikasi landing page, ketujuh halaman, aset,
  dan endpoint sesi, baik melalui alamat lama maupun saat melayani `public/`.
  Akses HTTP ke folder privat dan berkas konfigurasi/SQL ditolak.

Pengujian tidak mengubah database aplikasi pengguna atau konfigurasi Laragon.
Penataan ini mempertahankan perilaku fitur; cakupan pengujian browser dan
batas aksesibilitas tetap mengikuti laporan audit yang dirujuk di atas.
