# Pemilihan Peran Akun

Fitur ini menyediakan fondasi akun Volunteer dan Organizer sebelum pembuatan
kepemilikan kegiatan dan verifikasi pendaftaran oleh Organizer.

Pembaruan setelah tahap peran: [Menambah Kegiatan](MENAMBAH-KEGIATAN.md) kini
menyediakan draft dengan pemilik akun dan Kegiatan Saya. Keterangan tahap awal
di bawah dibaca bersama pembaruan tersebut. Verifikasi pendaftar kini tersedia
di [Panduan Verifikasi Pendaftaran](VERIFIKASI-PENDAFTARAN.md).

Sejak 7 Desember 2026 [Admin dan Publikasi](ADMIN-PUBLIKASI.md) juga tersedia.
Admin dibuat melalui CLI dan menggunakan login biasa; pilihan peran publik
tetap hanya Volunteer/Organizer, terpisah dari daftar role tersimpan.

## Aturan

- Pilihan pengguna pada 6 Desember 2026: **satu akun memilih satu peran tetap**;
  perubahan peran belum disediakan.
- Akun baru dan akun lama yang belum memiliki peran memilih sendiri setelah
  login. Tidak ada pilihan otomatis atau akun yang otomatis menjadi Organizer.
- Nilai database: `volunteer`, `organizer`, `admin`, atau `NULL` sebelum memilih. Hanya
  dua nilai peran tersebut yang diterima endpoint; `admin` tidak dapat dipilih.
- Pemilihan memakai ID akun dari sesi dan token CSRF. Field seperti `user_id`
  pada body tidak dapat menentukan akun yang diperbarui.
- Penyimpanan memakai `UPDATE ... WHERE id = ? AND role IS NULL`. Dua pilihan
  bersamaan hanya menetapkan satu peran. Mengirim ulang pilihan yang sama
  berhasil; mencoba peran berbeda sesudah tersimpan menghasilkan HTTP 409.
- Pemilihan peran tidak memverifikasi identitas akun dan tidak mengganti status
  verifikasi. Memilih Organizer tidak mengambil alih kegiatan lama; kegiatan
  baru yang dibuat melalui formulir memakai ID akun pembuat sebagai pemilik.
- Sejak 10 Desember 2026, status Aktif/Nonaktif dan verifikasi profil dikelola
  terpisah oleh Admin. Akun Nonaktif tidak dapat login/memakai sesi lama;
  verifikasi hanya penanda dan tidak mengubah peran atau hak fitur akun aktif.
  Lihat [Status dan Verifikasi Akun](STATUS-VERIFIKASI-AKUN.md).

## Alur pengguna

1. Daftar akun manual, kemudian masuk seperti sebelumnya.
2. Jika peran belum dipilih, sistem menampilkan `peran.php`.
3. Baca keterangan dan peringatan bahwa peran tidak dapat diubah.
4. Pilih Volunteer atau Organizer, lalu tekan **Simpan peran dan lanjutkan**.
5. Beranda dan profil menampilkan peran yang tersimpan. Saat masuk kembali,
   pengguna langsung menuju beranda sesuai perannya.

Tombol **Keluar** juga tersedia sejak 11 Desember 2026 dan
mengakhiri sesi melalui POST/CSRF, bukan sekadar membuka halaman login.

Pemilihan peran dapat digunakan tanpa JavaScript: halaman PHP menyediakan
form POST dan token CSRF dari server. JavaScript menambahkan pesan langsung,
fokus validasi, pencegahan pengiriman berulang, dan pemulihan saat jaringan gagal.
Jika hasil penyimpanan tidak terbaca, kirim ulang pilihan yang sama atau buka
beranda untuk memeriksa hasil tersimpan.

## Hak akses saat ini

| Kondisi akun | Akses yang tersedia |
| --- | --- |
| Belum login | Landing, masuk, dan daftar akun; akses akun memerlukan login. |
| Login, belum memilih peran | Halaman pemilihan peran. API profil/kegiatan/pendaftaran menolak dengan `ROLE_REQUIRED`. |
| Volunteer | Beranda, profil, daftar/detail kegiatan, pengajuan pendaftaran setelah profil lengkap, dan Riwayat kegiatan diterima yang sudah berakhir. |
| Organizer | Beranda, profil, daftar/detail umum, tambah kegiatan draft, Kegiatan Saya, serta daftar/keputusan pendaftar miliknya. Pengajuan pendaftaran kegiatan ditolak oleh server. |

Menu Riwayat tersedia untuk Volunteer. Rekomendasi Kegiatan dihapus atas
permintaan pengguna 24 Desember 2026. Peringkat telah
dihapus bersama XP; leaderboard, reward, dan Bagikan Pencapaian dikeluarkan
dari rencana pengguna pada 10 Desember 2026. Ruang Organizer menyediakan Tambah Kegiatan dan
Kegiatan Saya. Publikasi kini diajukan dari detail kegiatan untuk ditinjau Admin.
Organizer pemilik kini dapat melihat dan memutuskan pengajuan sebelum kegiatan
dimulai, dengan alasan wajib untuk penolakan.

Struktur dan validasi profil lama tetap digunakan untuk kedua peran, termasuk
kolom NIM/universitas/jurusan. Penyesuaian profil khusus Organizer belum termasuk
tahap ini; memilih peran Organizer tidak mensyaratkan profil lengkap.

Pemeriksaan izin dilakukan dari database pada setiap permintaan API, bukan
dari peran yang dikirim browser atau disimpan dalam localStorage. Menyembunyikan
tombol pendaftaran Organizer dilengkapi penolakan pada endpoint server.

## Struktur dan kontrak

| Berkas | Tanggung jawab |
| --- | --- |
| `public/peran.php` | GET halaman pemilihan, POST JSON/native, dan redirect. |
| `app/views/account-role.php` | Presentasi HTML formulir; data dinamis di-escape. |
| `app/controllers/AccountRoleController.php` | Validasi CSRF/peran dan hasil penyimpanan. |
| `app/models/User.php` | Data akun serta penetapan peran pertama secara atomik. |
| `app/support/auth.php` | Pembacaan akun dari sesi/database dan pembatasan peran API. |
| `public/assets/css/volunova-role.css` | Tampilan responsif pilihan peran. |
| `public/assets/js/volunova-role.js` | Peningkatan formulir tanpa menghilangkan POST native. |

```mermaid
classDiagram
    class User {
        +ROLE_VOLUNTEER
        +ROLE_ORGANIZER
        +findById(id) array
        +isValidRole(role) bool
        +chooseRole(userId, role) array
    }
    class AccountRoleController {
        +choose(userId, data, token) array
    }
    AccountRoleController --> User
```

`POST peran.php` menerima JSON `role` dengan header `X-CSRF-Token`, atau form
`role` dan `csrf_token`. JSON menghasilkan `ok`, `message`, serta `role` saat
berhasil atau `code` saat gagal. Form native yang berhasil diarahkan ke beranda
dengan HTTP 303; kesalahan ditampilkan kembali pada halaman.

| HTTP | Makna |
| --- | --- |
| 200 | Peran tersimpan, termasuk pengulangan pilihan yang sama. |
| 401 | Akun/sesi tidak tersedia. |
| 403 | Token CSRF tidak valid. Pada API akun lain juga dipakai untuk `ROLE_REQUIRED`/`ROLE_FORBIDDEN`. |
| 405 | Metode selain GET/POST pada halaman peran. |
| 409 | Peran sudah ditetapkan ke pilihan berbeda. |
| 422 | Peran tidak valid atau belum dipilih. |
| 500 | Data akun atau penyimpanan tidak dapat diproses. |

`login.php` menambahkan `role` dan `roleSelectionRequired` pada respons berhasil.
`check_session.php` mempertahankan `loggedIn`, `nama`, dan `csrfToken`, serta
menambahkan kedua field tersebut. Endpoint sesi kini memerlukan koneksi database
agar peran selalu mengikuti data akun terkini. Gangguan pembacaan sesi pada
halaman akun menampilkan tombol coba lagi.

## Migrasi dan data lama

Aktifkan MySQL, lalu jalankan dari direktori proyek dengan PHP yang memiliki
ekstensi mysqli:

```powershell
php scripts/migrate.php
```

Jika terminal memakai PHP default yang belum memuat mysqli pada komputer ini:

```powershell
& 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe' scripts/migrate.php
```

Skrip menjalankan migrasi 001–008. Migrasi
`database/migrations/002_account_roles.sql` hanya menambahkan kolom `users.role`
bila belum ada; menjalankannya ulang tidak mereset peran. Instalasi baru sudah
memuat kolom tersebut dalam `database/volunova.sql`.

Migrasi tidak mengubah akun, profil, status pengajuan, atau cadangan kuota lama.
Akun yang pernah mengajukan pendaftaran tetap dapat memilih peran pertamanya;
jika memilih Organizer, pengajuan historisnya dipertahankan dan terlihat sebagai
informasi pada detail, tetapi tidak dapat mengirim pengajuan baru. Tidak ada
pengalihan kepemilikan kegiatan berdasarkan nama penyelenggara yang berupa teks.

MySQL aplikasi pada port 3306 tidak aktif ketika fitur ini dikerjakan. Migrasi
belum diterapkan pada database aplikasi pengguna; pengujian menggunakan
instance MySQL sementara pada port 13308 dan database uji terpisah.

## Verifikasi 6 Desember 2026

```powershell
npm.cmd --prefix tests/ui run roles
npm.cmd --prefix tests/ui run registration
npm.cmd --prefix tests/ui run audit
```

Tes roles memerlukan MySQL dan hak membuat database uji. Ia membuat database
`volunova_test_roles_...` dengan token pemilik run dan hanya membersihkan
database milik run tersebut. `VOLUNOVA_DB_*`, `VOLUNOVA_PHP_BINARY`, dan
`VOLUNOVA_BROWSER_PATH` mengikuti pengaturan pengujian pendaftaran.

Pemeriksaan mencakup migrasi database lama/baru, pilihan bersamaan, pemalsuan
identitas/peran, CSRF, perubahan izin pada sesi aktif, login dan pilihan melalui
browser, POST tanpa JavaScript, peran pada profil, serta pemulihan respons hilang.
Form diperiksa pada lebar 320, 390, 768, dan 1280 px serta teks 200% pada 320/1280
px. Axe memeriksa formulir, error wajib pilih, beranda/detail Organizer, dan
keadaan pemulihan jaringan. Hasil berada di `tmp/role-tests/`.

Pengujian menggunakan PHP 8.5.11, MySQL 8.0.30, dan Edge lokal. Pengujian layar
nyata, pembaca layar, Firefox/Safari, dan target NFR produksi belum dilakukan.

Hasil: **18 kelompok pemeriksaan peran lulus**, termasuk lima keadaan yang
diperiksa axe tanpa pelanggaran otomatis. Seluruh **25 kelompok pemeriksaan
pendaftaran lama** dan audit UI umum juga lulus. Browser yang digunakan adalah
Edge 158.0.4370.61. Pemeriksaan sintaks PHP/JavaScript lulus.
Smoke test Apache dengan PHP Laragon 8.1 juga memverifikasi alamat lama
`/Volunova/peran.php`, aset, POST native, redirect, dan akses kegiatan setelah
memilih peran. Konfigurasi Apache uji dibuat terpisah dari konfigurasi Laragon.

## Langkah berikutnya

Kepemilikan kegiatan baru kini tersedia melalui fitur Menambah Kegiatan.
Alur publikasi Admin serta daftar pendaftar dan keputusan Organizer tersedia.
Pencatatan kehadiran tersedia terpisah di
[Panduan Verifikasi Kehadiran](VERIFIKASI-KEHADIRAN.md). Aturan kuota tetap:
pending/accepted memakai satu slot; rejected melepas slot; penerimaan tidak
mengambil slot kedua, dan perubahan status harus memakai kunci baris kegiatan.
