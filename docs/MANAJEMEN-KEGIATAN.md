# Manajemen Kegiatan oleh Organizer

Pembaruan 9 Desember 2026 melengkapi bagian ubah/hapus pada FR-09 dan skenario
#9 SRS Word. Tambah kegiatan dan publikasi tetap mengikuti
[Menambah Kegiatan](MENAMBAH-KEGIATAN.md) dan [Admin/Publikasi](ADMIN-PUBLIKASI.md).

## Aturan pilihan pengguna

- Hanya Organizer pemilik yang boleh mengubah atau menghapus kegiatan
  `status=draft` dengan publikasi `draft` atau `rejected`.
- Kegiatan `pending`, `approved`, active, atau completed dikunci. Ini bukan
  fitur pembatalan kegiatan atau perubahan kegiatan yang sudah dipublikasikan.
- Menyimpan perbaikan kegiatan ditolak mengembalikannya ke draft. Organizer
  harus mengajukan lagi; keputusan Admin sebelumnya tidak hilang.
- Kegiatan dengan **riwayat pendaftaran apa pun**, termasuk rejected, ditolak
  server untuk kedua tindakan. Kuota, penerimaan, kehadiran, dan sertifikat
  tidak diubah oleh fitur ini.
- Kegiatan lama/demo tanpa pemilik tetap tidak dapat dikelola berdasarkan nama.

Penghapusan menyembunyikan kegiatan dari daftar/detail Organizer, katalog
umum, dan dashboard Admin. Baris aslinya tetap disimpan dengan `deleted_at` dan
`deleted_by`, bersama audit. Pengajuan ulang, pendaftaran publik, dan replay
formulir tambah tidak dapat mengaktifkannya kembali. Pemulihan tidak disediakan.

## Cara menggunakan

1. Login sebagai Organizer, lalu buka **Kegiatan Saya** dari beranda.
2. Buka detail kegiatan draft atau ditolak.
3. Pilih **Ubah kegiatan**. Form berisi data saat ini, termasuk jadwal dalam
   WIB. Waktu selesai atau batas pendaftaran yang sebelumnya kosong tetap kosong.
4. Simpan dengan **Simpan perubahan sebagai draft**. Bila siap, gunakan
   **Ajukan publikasi** pada detail untuk masuk antrean Admin.
5. Untuk menghapus, pilih **Hapus kegiatan**. Halaman konfirmasi menampilkan
   judul/lokasi/tanggal dan dampak tindakan. Centang persetujuan, lalu tekan
   **Hapus kegiatan ini**; tombol Batal kembali ke detail tanpa mutasi.

Formulir edit dan konfirmasi hapus tetap berjalan tanpa JavaScript. Edit memakai
peningkatan AJAX dengan fokus kesalahan dan tombol sibuk setelah validasi.
Konfirmasi hapus merupakan halaman tersendiri dengan POST native, tanpa modal
atau dependensi tambahan. GET tidak menghapus atau mengubah data.

Pada detail, **Riwayat penolakan sebelum perbaikan** menampilkan maksimal 50
penolakan terdahulu: judul saat keputusan, versi publikasi, waktu, dan alasan.
Keputusan saat ini masih ditampilkan di bagian Publikasi. Audit lengkap,
termasuk identitas reviewer asli dan snapshot sebelum/sesudah, tetap berada di
database privat. Penghapusan tidak membuka halaman riwayat kegiatan terhapus.

## Kontrak HTTP dan konsistensi

| Permintaan | Perilaku |
| --- | --- |
| `GET ubah-kegiatan.php?id=ID` | Form data kegiatan milik Organizer, atau pesan terkunci/tidak ditemukan. |
| `POST ubah-kegiatan.php` | JSON atau form berisi field kegiatan seperti saat tambah, ID, versi, token operasi, dan CSRF. |
| `GET hapus-kegiatan.php?id=ID` | Konfirmasi read-only. |
| `POST hapus-kegiatan.php` | JSON atau form berisi ID, versi, token, CSRF, dan `confirm_delete=yes`. |

Kedua POST memerlukan `activity_id`, `content_version`, `publication_version`,
`operation_token` acak 64 digit heksadesimal, serta CSRF dari header
`X-CSRF-Token` atau kolom `csrf_token`. Versi berupa integer unsigned; array
atau nilai tidak valid ditolak. Nama/ID Organizer, role, lifecycle, dan status
publikasi dari body tidak digunakan. Batas field dan tanggal mengikuti form tambah.

JSON sukses memakai HTTP 200, `activity` ringkas (ID, content_version, status
publikasi, penanda deleted), dan `replayed`. Form native sukses mengarahkan
HTTP 303 ke detail setelah edit atau daftar setelah hapus.

Kesalahan: 401 sesi, 403 role/CSRF, 404 kegiatan bukan milik akun/telah dihapus,
405 metode, 422 field atau konfirmasi, 409 status/versi/isi token berbeda/
pendaftar/jadwal kedaluwarsa, dan 500 kegagalan penyimpanan. Mengirim ulang
creation token draft yang sudah dihapus ditolak HTTP 410 `ACTIVITY_REMOVED`.

Transaksi mengambil role melalui `FOR SHARE`, lalu kegiatan `FOR UPDATE`, lalu
memeriksa pendaftaran dengan locking read. Semua penulis pendaftaran/publikasi
memakai kunci kegiatan yang sama. Waktu DB dibaca setelah mendapatkan kunci;
waktu mulai/deadline edit harus masih di masa depan. Pemeriksaan format/rentang
di controller tidak menjadi satu-satunya pemeriksaan waktu.

Edit/hapus menaikkan `content_version` dan `publication_version`. Ini mencegah
form edit/hapus maupun pengajuan publikasi lama menimpa data terbaru. Edit
mengosongkan metadata publikasi saat ini **dalam transaksi yang sama** dengan
penyimpanan snapshot sebelumnya; riwayat tidak direkayasa atau dihapus.

Token operasi unik per kegiatan dan hash request menjadikan pengiriman ulang
idempoten. Replay yang identik tidak menulis audit lagi, tidak memeriksa ulang
kelayakan waktu hasil lama, dan tidak membatalkan perubahan yang lebih baru.
Token sama dengan isi berbeda ditolak. Jika respons hilang, kirim ulang
formulir yang sama atau periksa detail terkini. Form gagal mempertahankan versi
asal; server tidak diam-diam menggantinya dengan versi terbaru.

## Struktur dan model

- `ActivityInput` berbagi validasi tambah/edit; perbandingan waktu masa depan
  edit dilakukan model setelah kunci.
- `ActivityManagementController` memeriksa CSRF, identitas/versi/token, konfirmasi,
  serta input; `ActivityManagement` menangani transaksi, izin, versi, dan audit.
- `activity-management-page.php` menyatukan penanganan GET/POST HTML/JSON untuk
  dua endpoint. Form tambah digunakan kembali untuk edit dengan mode berbeda.
- `Activity` menyembunyikan kegiatan terhapus dan menyediakan riwayat penolakan
  khusus pemilik. Metadata `batas_pendaftaran_diisi` membedakan deadline opsional
  kosong dari fallback waktu mulai pada DTO yang sudah ada.
- `ActivityPublication` menolak baris terhapus sebelum pemeriksaan replay.
  `AdminDashboard` tidak memasukkan kegiatan terhapus dalam daftar/count.

```mermaid
classDiagram
    ActivityManagementController --> ActivityInput
    OrganizerActivityController --> ActivityInput
    ActivityManagementController --> ActivityManagement
    OrganizerActivityController --> Activity
    class ActivityManagement {
        +change(organizerId, activityId, version, publicationVersion, token, action, values) array
    }
    class ActivityInput {
        +validate(data, checkFuture) array
    }
    class Activity {
        +publicationHistoryForOrganizer(activityId, organizerId) array
    }
```

## Migrasi dan verifikasi

Migrasi **009_activity_management.sql** menambah tiga kolom kegiatan dan tabel
`activity_management_changes` dengan snapshot JSON, token/hash operasi unik,
versi, pelaku, serta waktu. Tidak ada backfill audit yang menciptakan peristiwa
palsu. Skema awal dan `scripts/migrate.php` telah diperbarui. Database lama lain
perlu backup lalu menjalankan migrasi menggunakan PHP dengan mysqli:

```powershell
& 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe' scripts/migrate.php
```

Migrasi 009 sudah diterapkan ke database lokal utama pada 9 Desember 2026,
sesudah backup privat `tmp/backups/volunova-before-management-20261209-143818.sql`.
Perbandingan hash seluruh kolom/data lama pada enam tabel aplikasi cocok
sebelum/sesudah. Bukti ringkas berada di `tmp/management-tests/main-preservation.json`.
Tidak perlu menjalankan ulang migrasi untuk database lokal ini.

`npm.cmd --prefix tests/ui run management` lulus **15 kelompok pemeriksaan**:
upgrade/repeat migrasi, data keputusan lama, role/owner/CSRF, validasi,
idempotensi, form usang, reset draft dan pengajuan ulang, snapshot keputusan,
perlindungan seluruh pendaftar, rollback audit, soft deletion/replay create,
empat proses identik, perlombaan edit/hapus dan edit/publikasi, waktu DB setelah
menunggu kunci, WIB pada browser zona Amerika, deadline opsional, error/fokus,
respons hilang, POST tanpa JavaScript, dan HTML berbahaya sebagai teks.
Migrasi ulang penuh juga mempertahankan kegiatan yang diedit/dihapus dan auditnya.

Lima keadaan lulus axe: form edit, validasi edit, riwayat keputusan, konfirmasi
hapus, dan kegiatan terkunci. Layout/input diperiksa pada lebar
320/390/768/1280 px, teks 200%, serta screenshot mobile diperiksa secara visual.
Pengujian ini memakai database ber-token terpisah pada MySQL sementara port
13308; data peserta dan sertifikat tidak berubah.

Regresi lulus: Organizer 16, publikasi 21, pendaftaran 25, pencarian 15,
sertifikat 13 kelompok, ditambah audit UI bersama tujuh halaman. Sintaks PHP/JS
dan alias Apache kedua endpoint diperiksa. Hasil disimpan di
`tmp/management-tests/`. Browser yang diuji adalah Edge headless; belum ada
pengujian Firefox/Safari, perangkat nyata, pembaca layar, pengguna, atau beban NFR.
