# Riwayat Kegiatan Volunteer

Fitur ini melaksanakan FR-19 dan skenario #19 SRS (Lihat Riwayat): Volunteer
membuka riwayat akun yang login, dan sistem menampilkan kegiatan atau pesan
“Belum ada riwayat kegiatan”. Ini berbeda dari riwayat perubahan kehadiran
yang digunakan Organizer untuk audit koreksi.

## Menggunakan riwayat

1. Login sebagai Volunteer, lalu pilih **Riwayat** pada sidebar/bilah bawah.
2. Lihat kegiatan, waktu WIB, Organizer, lokasi, tanggal pendaftaran, status
   kehadiran, dan waktu pencatatan terakhir jika sudah tersedia.
3. Pilih Semua, Hadir, Tidak hadir, atau Belum dicatat, kemudian tekan
   **Tampilkan riwayat**. Mengganti pilihan tidak langsung memindahkan halaman.
4. Gunakan Halaman berikutnya/sebelumnya bila ada lebih dari 20 kegiatan.
5. Pilih **Detail kegiatan** untuk melihat informasi kegiatan dan kehadiran
   milik akun yang sama.

Revisi pengguna 25 Desember 2026: riwayat kosong hanya menampilkan pesan kosong;
tombol **Lihat kegiatan tersedia** dihapus. Jika filter tidak memiliki hasil
namun akun memiliki riwayat lain, tersedia tautan menampilkan semua riwayat.
Filter tidak valid dapat
direset; gangguan pemuatan menyediakan tautan coba muat ulang. Halaman, filter,
paginasi, dan logout dapat digunakan tanpa JavaScript.

## Lingkup yang dipilih pengguna pada 8 Desember 2026

- Hanya pendaftaran **accepted/Diterima** yang waktunya sudah berakhir.
  Pending, rejected, kegiatan mendatang, dan kegiatan yang masih berlangsung
  tidak termasuk. Ini memperjelas istilah “pernah diikuti” dalam SRS; riwayat
  tidak menyatakan semua peserta diterima pasti hadir.
- Batas berakhir adalah selesai_at, atau mulai_at jika selesai tidak diisi,
  konsisten dengan fallback waktu pada pencatatan kehadiran. Perbandingan
  memakai waktu database WIB, termasuk tepat pada waktu batas.
- Kegiatan harus approved dan lifecycle active atau completed. Active dengan
  waktu lampau tetap masuk; tidak perlu mengubah lifecycle otomatis. Completed
  yang waktunya masih di masa depan tetap belum masuk.
- Kehadiran ditampilkan terpisah sebagai **Hadir**, **Tidak hadir**, atau
  **Belum dicatat**. Belum dicatat tidak diubah otomatis menjadi Tidak hadir.
- Koreksi Organizer tampil saat halaman dimuat ulang. Tidak ada salinan
  riwayat baru yang perlu disinkronkan dengan status kehadiran.
- Kegiatan lama/demo tanpa Organizer pemilik dapat masuk bila pengajuan akun
  diterima dan kriteria lain terpenuhi; kepemilikan tidak ditebak dari nama.
- [Sertifikat](SERTIFIKAT.md) menyediakan unduhan PDF privat serta penanda
  aktif/dicabut. XP dan menu Peringkat dihapus sesuai revisi pengguna.
  Notifikasi eksternal belum ditambahkan.

## Struktur, privasi, dan kontrak

Tidak ada migrasi atau tabel tambahan. Riwayat membaca activities dan
activity_registrations yang sudah tersedia hingga migrasi 006. Pembaruan
Sertifikat memakai tabel migrasi 007; kolom/tabel XP dihapus oleh 008. Riwayat
tetap membaca tanpa mutasi.
`ActivityHistory` menggabungkan data yang dibutuhkan dan memformat waktu;
`ActivityHistoryController` memetakan hasil/error; endpoint memeriksa sesi,
peran dari database, dan metode HTTP; template hanya menyajikan hasil.

Identitas akun berasal dari sesi. Parameter user_id/organizer_id/role tidak
mengubah akun yang dibaca. Organizer, Admin, dan akun tanpa peran tidak dapat
mengakses endpoint ini. Respons hanya menyertakan informasi kegiatan serta
pendaftaran/kehadiran sendiri, tanpa email, password, NIM, telepon, profil
peserta lain, identitas pencatat internal, atau audit Organizer. Respons
memakai Cache-Control: no-store.

Model memakai transaksi read-only untuk snapshot ringkasan dan kartu,
serta satu waktu acuan NOW() dari database. Nilai filter dan halaman divalidasi;
semua parameter SQL di-bind. Pengurutan berdasarkan waktu berakhir menurun,
kemudian ID menurun agar urutan stabil pada waktu yang sama. Halaman berisi
maksimal 20 kegiatan. Page valid yang melampaui halaman terakhir diarahkan ke
halaman terakhir pada hasil, dan perubahan filter mulai dari halaman pertama.
Ringkasan menghitung keseluruhan riwayat akun, bukan hanya halaman/filter aktif.

```mermaid
classDiagram
    ActivityHistoryController --> ActivityHistory
    ActivityHistory ..> ActivityHistoryException : throws
    class ActivityHistoryController {
        +read(userId, query) array
    }
    class ActivityHistory {
        +read(userId, query) array
    }
```

```mermaid
flowchart LR
    A[Volunteer membuka Riwayat] --> B[Validasi sesi dan peran]
    B --> C[Baca pendaftaran diterima milik akun]
    C --> D[Pilih kegiatan disetujui yang telah berakhir]
    D --> E[Ringkasan, filter kehadiran, dan paginasi]
    E --> F[Tampilkan kegiatan atau pesan kosong]
```

| Endpoint | Hasil |
| --- | --- |
| GET riwayat-kegiatan.php | Halaman HTML riwayat. |
| GET riwayat-kegiatan.php?filter=absent&page=2 | Filter all/present/absent/unmarked; page integer 1–1000000. |
| GET dengan Accept: application/json | activities, stats, filter, page, pages, total, ok, message. |

Metadata award berisi id, certificate_number, dan status pada kegiatan yang
sudah memiliki sertifikat. Tidak ada xp_total atau xp_amount pada API.
Pengunduhan hanya untuk pemilik dan sertifikat aktif.

JSON sukses 200; anonim JSON 401 dan HTML redirect 303 ke login; role tidak
sesuai 403; metode selain GET 405; input tidak valid 422; gangguan proses 500
dengan pesan pemulihan tanpa detail SQL. Waktu JSON berformat ISO dengan
offset +07:00. Fitur ini tidak mengubah kuota, status kegiatan, pendaftaran,
kehadiran, versi, atau audit.

Template memakai volunteer-navigation.php dan activity-history.php. Skrip
bersama volunova-app.js kini menyediakan tautan Riwayat nyata untuk Volunteer
dengan sidebar PHP/dinamis yang tetap dapat digunakan dengan keyboard. Menu
Peringkat dihapus. Sidebar Organizer tetap memakai disclosure Kegiatan Saya.

Modern Web Guidance forms diterapkan melalui filter GET native dalam search,
empat radio berlabel dalam fieldset/legend, tombol submit eksplisit, target
sentuh label 48px, fokus terlihat, dan fungsi utama tanpa JavaScript. Font lokal,
CSS bersama, serta skrip defer dipakai kembali; tidak ada dependensi UI baru
atau pemuatan seluruh riwayat sekaligus ke browser.

## Verifikasi 8 Desember 2026

```powershell
npm.cmd --prefix tests/ui run history
```

Pengujian memakai database volunova_test_history_... ber-token, memverifikasi
pemilik run sebelum perubahan fixture/cleanup, dan tidak memakai data utama.
VOLUNOVA_DB_PORT, VOLUNOVA_PHP_BINARY, dan VOLUNOVA_BROWSER_PATH dapat
disesuaikan. Default PHP suite adalah PHP Laragon 8.1.10/mysqli.
Hasil/log/screenshot berada di tmp/history-tests/.

**13 kelompok pemeriksaan lulus**, termasuk kriteria diterima/berakhir,
fallback waktu, completed/future, pending/rejected, draft/unapproved, akun lain,
peran, metode HTTP, input tidak valid, filter, ringkasan, paginasi, urutan stabil,
koreksi kehadiran, batas waktu DB, XSS, riwayat kosong, gangguan database dan
pemulihan, navigasi keyboard, WIB meski zona browser Amerika, detail kegiatan,
serta penggunaan tanpa JavaScript dan logout POST/CSRF. Digest seluruh tabel
aplikasi dibandingkan untuk memastikan pembacaan tidak melakukan mutasi.

Enam keadaan axe lulus tanpa pelanggaran otomatis. Layout diperiksa pada
320/390/768/1280 px dan teks 200% di 320/1280 px; fokus tombol filter berada di
atas navigasi mobile. Smoke test Apache port 18080/PHP 8.1 juga lulus untuk
alias URL Laragon, alias DocumentRoot public, aset, filter native, akses sumber
privat, dan data yang tidak berubah. Runtime MySQL 8.0.30 dan Edge 158.0.4370.61.

Regresi 25 kelompok pendaftaran, 18 peran, 16 Organizer, 21 publikasi,
20 peninjauan, dan 20 kehadiran juga lulus, serta audit UI umum. Total
**133 kelompok fitur** di luar audit umum. Seluruh sintaks PHP dan JavaScript
yang diubah lulus. Ini pemeriksaan mandiri, bukan peer review; perangkat nyata,
Firefox/Safari, pembaca layar, dan NFR produksi belum diuji.
