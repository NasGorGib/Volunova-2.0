# Menambah Kegiatan oleh Organizer

Implementasi sebagian FR-09 dan skenario #7 SRS: akun Organizer membuat kegiatan
dengan kepemilikan berdasarkan akun, menyimpannya, dan melihat kembali kegiatan
miliknya. Label aplikasi dan nama data yang sebelumnya `penyelenggara` kini
menggunakan **Organizer** / `organizer`, sesuai permintaan pengguna.

Pembaruan 7 Desember 2026: [Admin dan Publikasi](ADMIN-PUBLIKASI.md) kini
memungkinkan Organizer mengajukan draft dari detail Kegiatan Saya. Admin
menyetujui/menolak; kegiatan tampil untuk Volunteer setelah disetujui. Catatan
tahap awal di bawah dibaca bersama pembaruan tersebut.

Pembaruan 9 Desember 2026: [Manajemen Kegiatan](MANAJEMEN-KEGIATAN.md)
menambah ubah/hapus draft atau ditolak milik akun dan pengajuan ulang dengan
riwayat keputusan tersimpan. Catatan batas tahap awal berikut bersifat historis.

## Aturan dan batas tahap ini

- Pilihan pengguna pada 6 Desember 2026: kegiatan baru selalu **draft** dan belum
  tampil untuk Volunteer. Menyimpan draft belum mengajukannya; Organizer harus
  menekan Ajukan publikasi pada detail untuk masuk antrean Admin.
- Hanya akun berperan `organizer` dari database yang dapat menambah kegiatan
  atau membuka Kegiatan Saya. Profil lengkap tidak menjadi syarat membuat draft.
- `organizer_id` dan nama `organizer` diambil dari ID/username akun yang login.
  Nilai pemilik, nama Organizer, dan status pada body permintaan tidak digunakan.
- Akun hanya dapat membaca daftar/detail kegiatan miliknya, termasuk draft.
  Kegiatan akun lain dan kegiatan lama yang belum memiliki pemilik menghasilkan
  HTTP 404 saat diminta melalui detail Kegiatan Saya.
- Daftar/detail umum tetap menyembunyikan draft; model pendaftaran tetap menolak
  draft. Kegiatan active/completed lama dan pengajuannya tetap dipertahankan.
- Fitur mengubah dan menghapus kini tersedia untuk draft/ditolak sesuai panduan
  Manajemen Kegiatan di atas. Kehadiran tersedia terpisah
  di [Verifikasi Kehadiran](VERIFIKASI-KEHADIRAN.md).
  Daftar pendaftar dan menerima/menolak
  pendaftaran kini tersedia; lihat [Verifikasi Pendaftaran](VERIFIKASI-PENDAFTARAN.md).

## Cara menggunakan

1. Login menggunakan akun yang sudah memilih peran Organizer.
2. Dari banner Organizer di beranda, pilih **Tambah Kegiatan**, atau buka
   **Kegiatan Saya** lalu pilih tombol tambah.
   Pada sidebar, tombol **Kegiatan** membuka **Tambah Kegiatan**, **Kegiatan Saya**
   dan **Buka Daftar Kegiatan**. Yang terakhir menuju katalog umum, sedangkan
   **Lihat semua kegiatan saya** di beranda menuju daftar milik akun. Lihat
   [Beranda Organizer](BERANDA-ORGANIZER.md).
3. Isi judul, ringkasan, deskripsi, lokasi, kuota, dan waktu mulai. Waktu selesai
   serta batas pendaftaran bersifat opsional.
4. Tekan **Simpan sebagai draft**. Setelah berhasil, detail draft milik akun
   ditampilkan. Muat ulang atau buka Kegiatan Saya untuk melihat data tersimpan.
5. Bila siap, tekan **Ajukan publikasi** dan tunggu keputusan Admin.

Halaman baru dirender oleh PHP dan tetap berfungsi tanpa JavaScript. Skrip
formulir menambahkan validasi, fokus error, status pengiriman, dan pencegahan
klik ganda. Form yang gagal tetap mempertahankan nilai yang diisi.

## Validasi

| Field | Aturan |
| --- | --- |
| `judul` | Wajib, maksimal 180 karakter. |
| `ringkas` | Wajib, maksimal 300 karakter. |
| `deskripsi` | Wajib, maksimal 10.000 karakter. |
| `lokasi` | Wajib, maksimal 255 karakter; nama tempat/alamat, tanpa peta pada tahap ini. |
| `kuota` | Bilangan bulat 1–4.294.967.295, sesuai kapasitas kolom MySQL unsigned. |
| `mulai_at` | Wajib, tanggal/waktu valid dan berada di masa depan. |
| `selesai_at` | Opsional; tidak boleh lebih awal dari waktu mulai. |
| `batas_pendaftaran_at` | Opsional; harus di masa depan dan tidak melewati waktu mulai. |

Semua waktu ditafsirkan sebagai **Asia/Jakarta (WIB, UTC+07:00)**. Format input
`YYYY-MM-DDTHH:mm`, tanpa offset atau akhiran Z, dan disimpan sebagai DATETIME
WIB. Browser dengan zona waktu lain tidak mengubah jam yang diisi. Server
memvalidasi tanggal secara ketat, termasuk menolak tanggal kalender yang tidak
ada. Jika batas pendaftaran kosong, aturan yang sudah ada memakai waktu mulai.

Setiap formulir membawa `creation_token` acak 64 digit heksadesimal, terpisah
dari token CSRF. Unique key `(organizer_id, creation_token)` memastikan percobaan
ulang formulir yang sama mengembalikan kegiatan yang sudah disimpan. Isinya
tidak ditimpa oleh body percobaan ulang. Dua formulir berbeda tetap boleh membuat
kegiatan dengan judul sama. Token yang sama pada akun berbeda tidak membuka
atau mengambil alih kegiatan akun pertama.

Jika koneksi terputus setelah penyimpanan, kirim kembali formulir yang sama
atau periksa Kegiatan Saya. Sistem tidak perlu mengandalkan klaim berhasil
dari browser untuk mengetahui apakah kegiatan sudah tersimpan.

## Struktur dan model

| Berkas | Fungsi |
| --- | --- |
| `public/tambah-kegiatan.php` | GET formulir dan POST JSON/native. |
| `public/kegiatan-saya.php` | GET daftar/detail milik akun, HTML atau JSON. |
| `app/controllers/OrganizerActivityController.php` | Validasi CSRF, field, waktu, hasil create/read. |
| `app/models/Activity.php` | Penyimpanan draft atomik, pencarian token, daftar/detail dengan filter pemilik. |
| `app/views/activity-create.php` | Formulir server dengan label, bantuan, dan pesan kesalahan. |
| `app/views/organizer-activities.php` | Daftar/detail pribadi Organizer. |
| `app/views/organizer-navigation.php` | Navigasi server yang tetap berfungsi tanpa JavaScript. |
| `public/assets/js/volunova-activity-create.js` | Peningkatan AJAX dan pemulihan formulir. |
| `public/assets/css/volunova-organizer.css` | Gaya formulir, textarea, dan detail. |

```mermaid
classDiagram
    OrganizerActivityController --> Activity
    OrganizerActivityController --> ActivityInput
    class OrganizerActivityController {
        +create(organizerId, data, csrfToken) array
        +read(organizerId, query) array
    }
    class Activity {
        +createDraft(organizerId, data, token) array
        +findCreatedByToken(organizerId, token) array
        +allForOrganizer(organizerId) array
        +findForOrganizer(activityId, organizerId) array
        +allForUser(userId, filters) array
        +findForUser(activityId, userId) array
    }
```

```mermaid
erDiagram
    users o|--o{ activities : organizer_id
    activities ||--o{ activity_registrations : activity_id
    users ||--o{ activity_registrations : user_id
```

Relasi ke pemilik nullable hanya untuk kompatibilitas kegiatan lama/demo. Semua
kegiatan yang dibuat melalui formulir baru memiliki pemilik. Foreign key
mencegah penghapusan akun pemilik selama kegiatannya masih ada.

## Kontrak HTTP

- `GET tambah-kegiatan.php`: formulir HTML Organizer dengan token CSRF dan
  creation token dari server.
- `POST tambah-kegiatan.php`: JSON atau form berisi field di atas beserta
  `creation_token`; CSRF dari header `X-CSRF-Token` atau field `csrf_token`.
- Berhasil JSON: HTTP 201 untuk draft baru, HTTP 200 untuk pengulangan, beserta
  `activity`. Berhasil form native: HTTP 303 menuju `kegiatan-saya.php?id=ID`.
- `GET kegiatan-saya.php`: semua kegiatan milik akun. `?id=ID` mengambil satu
  kegiatan milik akun. Header `Accept: application/json` memilih respons JSON;
  tanpa header tersebut halaman HTML ditampilkan.
- Kesalahan: 401 belum login, 403 peran/CSRF tidak sesuai, 404 kegiatan bukan
  milik akun/tidak ada, 405 metode salah, 422 field tidak valid, 500 proses gagal.
  API validasi menyediakan `errors` per field. Konten database ditampilkan
  melalui escape HTML atau textContent.

## Migrasi dan perubahan nama

Aktifkan MySQL lalu jalankan dari direktori proyek menggunakan terminal Laragon:

```powershell
php scripts/migrate.php
```

Jika PHP default belum memuat mysqli, gunakan PHP Laragon:

```powershell
& 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe' scripts/migrate.php
```

Migrasi 003 mengganti nama kolom `activities.penyelenggara` menjadi
`activities.organizer`, kemudian menambah `organizer_id`, `creation_token`,
foreign key pemilik, dan unique key pengiriman. Migrasi dapat dijalankan ulang
tanpa mereset nama, status, pemilik, atau pengajuan. Instalasi baru sudah memakai
skema terbaru dalam `database/volunova.sql`. Migrasi 001 tetap disimpan sebagai
riwayat skema awal, sehingga masih menyebut nama kolom lama.

**Kontrak respons kegiatan berubah:** field JSON `penyelenggara` kini bernama
`organizer`. Seluruh pemakai dalam aplikasi dan fixture pengujian diperbarui.
Nama kegiatan lama dipertahankan; pemiliknya tetap NULL dan tidak dicocokkan
berdasarkan nama. Seed demo juga tidak otomatis dimiliki akun mana pun.

MySQL aplikasi pada port 3306 tidak aktif saat pengerjaan. Migrasi belum
diterapkan pada database utama pengguna. Pemeriksaan memakai MySQL sementara
port 13308 dengan database uji ber-token yang terpisah dari data aplikasi.

## Verifikasi 6 Desember 2026

```powershell
npm.cmd --prefix tests/ui run organizer
npm.cmd --prefix tests/ui run registration
npm.cmd --prefix tests/ui run roles
npm.cmd --prefix tests/ui run audit
```

Tes organizer membuat database `volunova_test_organizer_...` dengan token
pemilik run dan hanya membersihkan database miliknya. Pengaturan koneksi/PHP/
browser mengikuti tes pendaftaran dan peran. Hasil/screenshot/log disimpan di
`tmp/organizer-tests/`.

**14 kelompok pemeriksaan fitur baru lulus** pada PHP 8.5.11, MySQL 8.0.30,
dan Edge 158.0.4370.61. Cakupan: migrasi nama dan data lama, enam proses
bersamaan menghasilkan satu draft, CSRF/peran/kepemilikan, validasi batas,
status draft yang tidak dapat dipalsukan, XSS sebagai teks, tanggal WIB pada
browser zona Amerika, POST tanpa JavaScript, klik ganda, dan respons hilang.
Lima keadaan axe lulus tanpa pelanggaran otomatis. Form diperiksa pada lebar
320/390/768/1280 px, teks 200% pada 320/1280 px, batas input di dalam field,
serta fokus error di atas navigasi mobile.

Seluruh 25 kelompok pengujian pendaftaran, 18 kelompok peran, audit UI umum,
serta pemeriksaan sintaks PHP/JavaScript juga lulus. Pengujian ini belum mencakup
perangkat nyata, pembaca layar, Firefox/Safari, atau target NFR produksi.

Smoke test Apache/PHP Laragon 8.1 juga lulus untuk alamat root proyek
`/Volunova/tambah-kegiatan.php` dan `/Volunova/kegiatan-saya.php`, pemuatan aset,
POST native/redirect, daftar JSON privat, serta label Organizer. Server dan
database uji bersifat sementara; konfigurasi Laragon utama tidak diubah.

Pembaruan sidebar 7 Desember 2026: navigasi Organizer pada halaman HTML dan
PHP memakai disclosure dengan tombol `aria-expanded`/`aria-controls` serta
tautan submenu biasa. Submenu dimulai tertutup dan tetap berada di bawah
pemicunya pada desktop maupun bilah bawah mobile. Tanpa JavaScript, tautan
submenu pada halaman PHP tetap terlihat. Tes Organizer kini mencakup **16
kelompok pemeriksaan yang lulus**, termasuk Enter/Space/Tab, posisi submenu
pada 320/390/768/1280 px, halaman aktif, dan axe saat submenu terbuka. Audit UI
umum juga lulus. Hasil ini tidak menggantikan pemeriksaan pembaca layar nyata.

Pembaruan posisi sidebar 15 Desember 2026 menggantikan penempatan mobile di
atas: urutan Organizer kini selalu **Beranda → Profil → Kegiatan Saya → Keluar**
pada halaman HTML maupun PHP. Profil tidak lagi bertukar tempat ketika membuka
Tambah Kegiatan. Di desktop submenu tetap turun di bawah Kegiatan Saya; di
mobile submenu mengambang di atas bilah bawah agar tombol utama tidak bergeser.
Pemicu dan tautan tetap dapat dijangkau melalui Enter/Space/Tab. Fallback tanpa
JavaScript pada PHP tetap menampilkan tautan dan memakai ukuran label/ikon
yang sama. Lihat [Audit UI](UI-AUDIT.md) untuk hasil regresi terbaru.
