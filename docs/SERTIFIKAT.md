# Sertifikat Partisipasi

Sertifikat melaksanakan FR-11 SRS. Pengguna membatalkan sistem XP pada
**8 Desember 2026** dan mempertahankan sertifikat. Keputusan terbaru menggantikan
aturan 100 XP sebelumnya; isi SRS tentang XP tetap dicatat sebagai referensi,
bukan perilaku aplikasi saat ini.

## Cara menggunakan

1. Volunteer mendaftar dan pengajuannya diterima Organizer sebelum kegiatan mulai.
2. Setelah waktu selesai (atau sejak waktu mulai jika selesai kosong), Organizer
   membuka Kehadiran Peserta dan menyimpan **Hadir**.
3. Sertifikat diterbitkan otomatis. Volunteer membuka **Riwayat**, lalu memilih
   **Unduh sertifikat PDF**.
4. Koreksi menjadi **Tidak hadir** mencabut sertifikat dan menolak unduhan baru.
5. Kembali **Hadir** mengaktifkan sertifikat yang sama: ID, nomor, nama penerima,
   snapshot kegiatan, dan waktu penerbitan awal tetap.

Tidak ada pemberian/penarikan XP, saldo poin, atau menu Peringkat. Profil,
Riwayat, keterangan kehadiran, landing page, API, dan PDF tidak mencantumkan XP.
Mengunduh atau mengirim ulang form tidak membuat sertifikat kedua.

## Syarat, akses, dan konsistensi

- Penerima adalah Volunteer dengan pendaftaran accepted; kegiatan approved dan
  active/completed yang waktunya telah berakhir. Batas berakhir menggunakan
  selesai_at atau mulai_at jika selesai kosong, dengan waktu database WIB.
- Kehadiran present memiliki versi, waktu, dan pencatat Organizer pemilik.
  Data lama tanpa bukti kehadiran tidak dianggap Hadir. Kepemilikan kegiatan
  tidak ditebak dari kemiripan nama Organizer.
- Hanya Volunteer pemilik dapat mengunduh. Organizer, Admin, akun tanpa peran,
  serta Volunteer lain ditolak. Nomor sertifikat bukan pengganti izin.
- Nama peserta, judul, Organizer, dan jadwal disalin saat penerbitan pertama.
  Perubahan profil berikutnya tidak mengubah sertifikat; profil historis yang
  hilang memakai username sebagai nama penerima.
- PDF merupakan sertifikat partisipasi dalam sistem Volunova, tanpa tanda
  tangan kriptografis atau verifikasi publik/QR. Pencabutan menolak unduhan
  baru; file yang sudah diunduh tidak dapat dihapus dari perangkat. Unduhan
  ulang dari server memakai format baru tanpa XP.

ParticipationAward tetap menjadi model sertifikat untuk menjaga kompatibilitas
data participation_awards. Tidak ada metode totalXp atau pencatatan ledger.
ActivityAttendance memanggil syncLocked dalam transaksi yang sama, sesudah
kunci kegiatan dan pendaftaran. Simpan kehadiran, audit kehadiran, dan perubahan
sertifikat harus berhasil bersama; kegagalan sertifikat membatalkan semuanya.
Unique registration_id dan versi sumber mencegah duplikasi saat retry/paralel.
Audit koreksi tetap tersimpan pada activity_attendance_changes. GET tetap
read-only dan memeriksa status/versi sumber sebelum mengizinkan unduhan.

```mermaid
stateDiagram-v2
    [*] --> BelumTerbit
    BelumTerbit --> Aktif: Hadir memenuhi syarat
    Aktif --> Dicabut: Koreksi Tidak hadir
    Dicabut --> Aktif: Koreksi Hadir, nomor tetap
```

```mermaid
classDiagram
    ActivityAttendance --> ParticipationAward : syncLocked sebelum commit
    ActivityHistory --> ParticipationAward : membaca metadata sertifikat
    CertificatePdf ..> ParticipationAward : snapshot yang diotorisasi
    class ParticipationAward {
        +syncLocked(registrationId) void
        +syncExisting() array
        +certificateForUser(userId, id) array
    }
    class CertificatePdf {
        +render(certificate) string
    }
```

## Migrasi dan data lama

Migrasi **008_remove_xp.sql** menghapus tabel xp_transactions, constraint
chk_award_xp, dan kolom xp_amount. **Data XP lama dihapus dari database aplikasi**;
seluruh identitas, nomor, status, snapshot, dan tanggal sertifikat dipertahankan,
beserta akun, kegiatan, pendaftaran, dan audit kehadiran. Backup diperlukan
sebelum migrasi jika data XP lama perlu dipulihkan. Migrasi 007 tetap menjadi
riwayat skema; setelah seluruh migrasi diulang, struktur akhir tetap tanpa XP.
Skema instalasi baru database/volunova.sql juga langsung tanpa XP.

Migrasi 008 **sudah diterapkan ke database utama lokal pada 8 Desember 2026**,
setelah backup privat
tmp/backups/volunova-before-remove-xp-20261208-160453.sql. Digest seluruh tabel
aplikasi dan semua kolom sertifikat selain XP tetap sama sebelum/sesudah.
Pemeriksaan metadata memastikan tabel/kolom XP tidak ada. Pengujian migrasi
memakai sertifikat aktif dan dicabut dengan data XP lama, bukan database kosong.

Untuk instalasi lain, sesudah backup, dari folder proyek dengan MySQL aktif:

```powershell
& "D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe" scripts/migrate.php
```

scripts/sync-participation-awards.php tetap tersedia untuk menyelaraskan
sertifikat dari bukti kehadiran lama, tanpa membuat XP. Aman diulang, memakai
batch 100 dan transaksi per pendaftaran; tidak dijalankan melalui GET.

## Endpoint, PDF, dan tampilan

| Endpoint | Perilaku |
| --- | --- |
| GET sertifikat.php?id=ID | Attachment PDF privat untuk sertifikat aktif milik Volunteer. |
| GET riwayat-kegiatan.php dengan JSON | award: id, certificate_number, status; tanpa xp_total/xp_amount. |
| GET profile.php | Data akun/profil, tanpa xp_total. |
| POST verifikasi-kehadiran.php | Kontrak sebelumnya; sertifikat diselaraskan tanpa XP. |

Unduhan: 200 application/pdf dengan no-store, attachment dan nosniff. Error:
401 sesi, 403 peran, 404 kepemilikan/dicabut/versi, 405 metode, 422 ID, 500 PDF.
Tidak ada endpoint klaim poin atau peringkat.

PDF A4 landscape memakai tFPDF 1.34 dan font DejaVu lokal beserta lisensinya
di app/vendor/. PHP memerlukan mbstring/zlib selain mysqli. Composer, Python,
dan internet tidak dibutuhkan saat aplikasi berjalan. Nama/judul panjang
dibungkus dengan font sebenarnya; PDF tidak memuat XP.

Modern Web Guidance accessibility diterapkan pada tautan unduhan native,
nama unduhan yang membedakan kegiatan, skip link dan keyboard, serta status
aktif/dicabut yang terbaca. Menu Peringkat dan promosi poin dihapus dari DOM.

## Verifikasi 8 Desember 2026

```powershell
npm.cmd --prefix tests/ui run awards
```

Suite awards kini menguji sertifikat tanpa XP dan migrasi dari skema lama.
Database ber-token terpisah; hasil/log/screenshot/PDF di tmp/awards-tests/.
13 kelompok lulus: migrasi 008 dengan sertifikat aktif/dicabut dan XP lama,
ulang migrasi/sinkronisasi, akses unduhan, penerbitan, retry/no-op, pencabutan/
pemulihan nomor yang sama, rollback kegagalan sertifikat, paralel, syarat waktu/
status/role, snapshot profil, browser/native download, dan XP yang tidak ada
pada API/skema/UI. Empat keadaan axe lulus. PDF biasa dan judul panjang tetap
satu halaman landscape tanpa XP setelah ekstraksi, render, dan inspeksi visual.

Regresi 25 kelompok pendaftaran, 18 peran, 16 Organizer, 21 publikasi,
20 peninjauan, 20 kehadiran, dan 13 riwayat juga lulus; total **146 kelompok
fitur** termasuk 13 sertifikat, ditambah audit UI umum. Smoke test Apache/PHP
8.1 memeriksa native attendance, unduhan melalui alias URL lama/public,
pencabutan, dan penolakan akses sumber privat. Sintaks PHP/JavaScript lulus.

Pemeriksaan mandiri ini bukan peer review; perangkat nyata, pembaca layar,
Firefox/Safari, dan NFR produksi belum diverifikasi.
