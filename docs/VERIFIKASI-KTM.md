# Pengajuan Verifikasi Akun dengan KTM

Perubahan 25 Desember 2026 mengikuti keputusan pengguna 1A, 2B, 3A, 4A.
Ini memperluas Manajemen Pengguna FR-15/skenario #18, bukan fitur baru yang
dianggap sudah diwajibkan oleh SRS asli. Aturan lama peninjauan profil tanpa
dokumen digantikan untuk pengajuan berikutnya. Aktivasi akun tetap terpisah.

## Alur pengguna

1. Volunteer atau Organizer melengkapi dan menyimpan enam kolom profil.
2. Pada **Profil**, pilih **Kelola verifikasi akun**.
3. Pilih satu foto sisi depan KTM, JPG/PNG/WebP maksimal 2 MiB (label UI 2 MB).
   Nama, NIM, dan kampus harus terbaca dan sesuai profil. Maksimal dimensi input
   4096 piksel per sisi dan 8 juta piksel keseluruhan.
4. Pratinjau belum mengunggah. Batal memilih foto menghapus pilihan lokal.
5. Centang konfirmasi kepemilikan/keterbacaan dan penggunaan untuk peninjauan;
   tekan **Ajukan verifikasi**. Satu akun hanya mempunyai satu pengajuan pending.
6. Status **Menunggu Admin** muncul, dengan riwayat maksimal 20 pengajuan terbaru.
7. Keputusan menghasilkan notifikasi privat. Penolakan wajib beralasan dan boleh
   diajukan kembali dengan unggahan baru. Persetujuan memberi tanda Terverifikasi.

Perubahan nyata pada salah satu enam kolom profil membatalkan pengajuan pending
menjadi superseded dan menghapus fotonya dalam transaksi yang sama. Pengguna
diminta mengajukan kembali. Menyimpan nilai identik mempertahankan pengajuan.
Perubahan profil setelah persetujuan tetap mencabut tanda seperti aturan lama.
Foto profil terpisah dan tidak memengaruhi KTM maupun verifikasi akun.

Akun aktif yang belum terverifikasi tetap dapat menggunakan fitur sesuai peran.
Admin tidak mengajukan KTM untuk dirinya sendiri. Pemeriksaan dilakukan manual,
tanpa OCR, pengenalan wajah, verifikasi email atau koneksi database kampus.

## Alur Admin

1. Buka **Pengguna → Cari pengguna**, pilih verifikasi **Menunggu peninjauan KTM**.
   Notifikasi pengajuan baru juga menuju detail pengguna yang bersangkutan.
2. Buka detail. Bagian Verifikasi akun memuat foto serta nama, NIM, dan kampus
   profil untuk dibandingkan. NIM merupakan pengecualian terbatas pada peninjauan
   pending; tidak ditambahkan ke daftar umum, ringkasan atau riwayat keputusan.
   Telepon, password, hash, token dan generasi sesi tetap tidak ditampilkan.
3. Pilih **Setujui verifikasi** atau **Tolak pengajuan**. Alasan penolakan wajib,
   maksimal 1000 karakter; catatan persetujuan opsional. Centang konfirmasi.
4. Tekan **Simpan keputusan verifikasi**. Akun target harus aktif dan profil
   lengkap; formulir usang harus dimuat ulang. Admin tidak dapat melewati KTM
   menggunakan endpoint verifikasi lama tanpa request_id yang pending.
5. Foto dihapus segera setelah keputusan disimpan, termasuk keputusan ditolak.
   Status, tanggal, alasan dan pelaku keputusan tetap tersimpan. Pencabutan tanda
   memerlukan alasan seperti sebelumnya, lalu pengguna dapat mengajukan ulang.

Nonaktivasi tidak memutuskan pengajuan secara otomatis. Akun Nonaktif tidak bisa
mengakses fotonya atau mengajukan; Admin dapat mengaktifkan kembali akun sebelum
meninjau pengajuan yang masih pending. Ketentuan ini tidak mengubah kegiatan,
kuota, penerimaan, kehadiran atau sertifikat.

## Penyimpanan dan endpoint

- `account_verification_requests`: metadata pengajuan dan PNG privat selama pending;
  status pending/approved/rejected/superseded. Generated unique pending_user_id
  membatasi satu pending per pemilik; token unik per pengguna menjaga retry.
- `account_verification_policy_resets`: audit sistem untuk verifikasi lama yang
  dicabut saat kebijakan KTM pertama diterapkan; metadata keputusan lama disimpan.
- `schema_migrations`: marker satu kali agar migrasi ulang tidak mencabut tanda
  yang kemudian sudah diperoleh melalui KTM.
- `GET verifikasi-akun.php`: halaman native atau JSON metadata milik sesi saja.
  GET tidak mengubah status atau menandai notifikasi dibaca.
- `POST verifikasi-akun.php`: multipart `ktm`, `version`, `submission_token`,
  `confirmed=1`, CSRF. User/role/status diambil dari sesi/database.
- `GET ktm.php?id=...`: PNG hanya ketika pending dan peminta adalah pemilik atau
  Admin aktif. ID akun dari query tidak menentukan pemilik. no-store, nosniff,
  same-origin resource policy. Setelah final/superseded, pemilik/Admin mendapat 404.
- `POST kelola-akun.php`: verify/reject_verification memakai request_id, versi akun,
  token operasi, alasan dan konfirmasi. unverify/activate/deactivate tetap tersedia.
- Direktori Admin menerima filter verification=pending, tetapi verification_status
  akun tetap unverified/verified. Status pengajuan bukan status aktif akun.

Validasi server memeriksa unggahan nyata, ekstensi, MIME dari isi, decoding,
ukuran dan dimensi. Gambar ditulis ulang dengan GD ke PNG maksimal 1600 piksel,
mempertahankan rasio dan memperbaiki orientasi JPEG sebelum membuang metadata.
Normalizer bersama tetap memakai 512 piksel untuk foto profil. Data asli, nama
berkas, EXIF, dan salinan publik tidak disimpan. Prinsip validasi berlapis dan
akses terotorisasi merujuk [OWASP File Upload](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html).

Transaksi mengunci akun sebelum pengajuan. Pengajuan mengikat fingerprint enam
field profil; keputusan memeriksa profil yang sama, versi terbaru dan pengajuan
pending yang tepat. UPDATE akun/pengajuan, penghapusan byte foto, audit serta
INSERT notifikasi atomik. Replay diperiksa sebelum versi/status: tidak menulis
ulang waktu/pelaku/alasan dan tidak memulihkan gambar atau mengganti keputusan.
Admin memakai serialisasi token lintas audit status/verifikasi seperti sebelumnya.

Penghapusan berarti byte gambar pada database aplikasi menjadi NULL. Ini tidak
dapat menarik salinan yang sudah dilihat/disimpan pemilik/Admin, respons yang
sudah terkirim, maupun cadangan lama. Cadangan yang mengandung KTM pending
harus diperlakukan sebagai data privat dan mengikuti kebijakan retensi cadangan.
Tidak ada pengiriman dokumen ke layanan eksternal.

```mermaid
classDiagram
    AccountVerificationController --> AccountVerificationRequest
    AccountVerificationController --> ProfilePhoto : normalisasi gambar
    AdminAccountController --> AdminAccountManagement
    AdminAccountManagement --> AccountVerificationRequest : tinjau pengajuan
    AdminUserDirectory --> AccountVerificationRequest : metadata riwayat
    Profile --> AccountVerificationRequest : batalkan saat berubah
    AccountVerificationRequest --> Notification
    AccountVerificationRequest --> User
    class AccountVerificationRequest {
        +read(userId) array
        +history(userId) array
        +submit(userId, version, token, bytes) array
        +image(actorId, role, id) string
        +invalidateLocked(conn, userId) void
    }
```

## Migrasi dan pengujian

Migrasi **014_ktm_verification.sql** diperlukan untuk database lama; skema fresh
memuat struktur dan marker yang sama. Sesuai pilihan 2B, penerapan pertama
mereset tanda verified pada Volunteer/Organizer lama menjadi unverified,
mengosongkan metadata tanda saat ini, menaikkan account_version dan menambah
audit sistem/notifikasi. Akun Admin, role, status aktif, generasi sesi dan data
domain tidak diubah. Audit lama dipertahankan. Migrasi kedua menjadi no-op data.
Backup dan verifikasi pemulihan dilakukan sebelum penerapan lokal.

```powershell
& "D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe" scripts/migrate.php
npm.cmd --prefix tests/ui run verification
```

Suite memakai database uji bertoken terpisah, gambar sintetis dan Edge headless.
Mencakup upgrade/repeat/reset, kontrol akses/metode/CSRF, validasi file, replay,
privasi, antrean Admin, persetujuan/penolakan, pengajuan ulang, perubahan profil,
penghapusan gambar, rollback audit/notifikasi, keputusan bersamaan dan GET
read-only. UI diperiksa dengan axe, 320/390/768/1280 piksel, teks 200%,
pratinjau/batal, formulir native tanpa JS dan sidebar/header lintas peran.
Bukti otomatis: `tmp/ktm-verification-tests/`. Hasil ini tidak meluluskan
pengujian manual yang sedang dijeda; foto kartu asli tidak digunakan dalam tes.


Hasil 25 Desember 2026: verification 8, accounts 14, notifications 8,
sidebar 20 (35 halaman/keadaan), users 17, registration 25: **92 kelompok lulus**.
Sintaks 20 file PHP dan 6 file JavaScript terkait serta whitespace diperiksa.
Pemeriksaan users pertama menemukan assertion label Dashboard yang usang dari
revisi sebelumnya; diselaraskan ke Beranda lalu 17 kelompok lulus. Tidak ada
perubahan aplikasi yang mengembalikan menu Dashboard.

Migrasi lokal selesai setelah cadangan dipulihkan ke database sementara dan
hasilnya dibandingkan. Database utama: 1 akun lama direset; database manual
volunova_manual_20261224_e3dbea61: 0 akun direset. Sebelas tabel lama diverifikasi;
seluruh data domain dan riwayat lama tetap sama, selain reset verifikasi/notifikasi
yang memang diminta. Pengulangan migrasi terverifikasi tidak mengubah data.
Bukti privat: tmp/backups/ktm-verification-20261225-172801-a1f90dd5/preservation.json
(utama), tmp/backups/ktm-verification-20261225-172811-fe02e00d/preservation.json
(manual). Backup pertama yang gagal diuji pemulihan tidak digunakan; penyebabnya
literal binary pada kolom JSON, diperbaiki dengan konversi teks UTF-8 sebelum
backup berikutnya berhasil diverifikasi. Saat kegagalan itu belum ada migrasi
pada database utama. Server manual tidak dijalankan dan keputusan UAT tidak diubah.
