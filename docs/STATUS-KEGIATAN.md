# Status Kegiatan Berdasarkan Jadwal

Perbaikan 25 Desember 2026 menindaklanjuti temuan pengujian positif: kegiatan
E2E sudah berakhir dan sertifikat telah diterbitkan, tetapi Monitoring Admin
masih menghitungnya sebagai Aktif. Pengguna meminta penyelarasan Admin,
Organizer, dan daftar kegiatan Volunteer secara otomatis.

## Aturan terkini

| Kondisi | Status yang ditampilkan dan dihitung |
| --- | --- |
| Draft atau publikasi belum disetujui | Mengikuti status alur yang tersimpan; waktu lewat tidak menyetujui atau menuntaskan draft. |
| Aktif dan publikasi disetujui; waktu akhir masih di depan | Aktif, baik belum mulai maupun sedang berlangsung. |
| Aktif dan publikasi disetujui; waktu akhir telah tercapai | Selesai (`completed`). |
| Sudah tersimpan completed dari alur/data lama | Tetap Selesai, tidak diaktifkan kembali. |

Waktu akhir adalah `selesai_at`, dengan fallback `mulai_at` bila kosong. Tepat
pada batas (`<=`) sudah Selesai. Jam database dalam WIB menjadi acuan; jam atau
zona waktu browser tidak menentukan keputusan. Ini mengikuti batas kehadiran,
riwayat, dan sertifikat yang sudah disepakati pengguna.

Status dihitung otomatis **ketika data dimuat**; tidak memerlukan tombol
penyelesaian Organizer atau proses terjadwal. Halaman yang sudah terbuka
mengambil status terbaru ketika dibuka/dimuat ulang. Fitur ini tidak menambah
polling status berkala atau mengubah jam komputer/database.

## Konsistensi antarmuka

- Monitoring Admin: angka Draft/Aktif/Selesai, filter status, tabel dan detail
  memakai ekspresi waktu yang sama, pada satu snapshot dan waktu DB.
- Beranda Admin: Kegiatan aktif tidak lagi mencakup kegiatan berakhir; Kegiatan
  selesai ditambahkan. Daftar/detail publikasi juga menampilkan status kegiatan.
- Detail pengguna Organizer pada Admin: ringkasan Kegiatan selesai mengikuti
  aturan jadwal, terpisah dari hitungan status publikasi Disetujui.
- Organizer: kartu beranda, Kegiatan Saya, detail, serta konteks peninjauan
  peserta/kehadiran mendapatkan status Selesai yang sama. Publikasi tetap
  Disetujui; filter publikasi tetap lima pilihan yang telah disepakati.
- Volunteer: beranda tetap hanya enam kegiatan mendatang. Katalog interaktif,
  hasil pencarian/filter dan katalog PHP menyembunyikan kegiatan berakhir.
  Kegiatan yang sedang berlangsung dan belum berakhir masih dapat ditemukan;
  aturan pendaftaran sebelum mulai/deadline tetap berlaku.
- Detail kegiatan berakhir tetap tersedia melalui tautan lama/Riwayat, dengan
  label Selesai. Riwayat dan unduhan sertifikat milik peserta dipertahankan.

## Implementasi

`app/support/ActivityStatus.php` menyediakan ekspresi status tunggal:
CASE active + approved + COALESCE(selesai_at,mulai_at) <= waktu DB → completed,
selain itu status tersimpan. Alias/waktu literal internal divalidasi.

Activity memakai ekspresi pada SELECT sebagai effective_status untuk DTO status,
dan menyaring katalog sebelum mengembalikan hasil. Predicate status active asli
tetap ada untuk membantu pemilihan indeks. Home Volunteer memakai satu waktu
snapshot untuk count/kartu/penyaringan. OrganizerHome memakai ekspresi yang sama
dan label jadwal Selesai. ActivityMonitoring memakai status sama dalam SELECT,
SUM dan WHERE filter sebelum paginasi; semua hasil filter dihitung, bukan hanya
baris halaman. AdminDashboard membaca snapshot read-only untuk ringkasan dan
daftar/detail. AdminUserDirectory memakai waktu snapshot direktori yang sama.

Ini **status efektif pada pembacaan**, bukan UPDATE saat GET. Status dasar
database dipertahankan untuk kontrak publikasi, versioning, token, replay dan
audit yang sudah ada. Tidak ada migrasi, backfill atau cron. Membuka halaman
tidak menulis kegiatan, menerima pendaftar, mencatat Hadir, menerbitkan sertifikat,
menghapus audit, mengubah kuota atau membuka kembali hak edit/hapus.

Penyelesaian waktu tidak menyamakan peserta Diterima dengan Hadir. Sertifikat
tetap hanya diterbitkan oleh pencatatan Hadir yang sah, dan dapat dicabut atau
dipulihkan melalui koreksi yang sudah tersedia.

```mermaid
classDiagram
    Activity --> ActivityStatus
    ActivityMonitoring --> ActivityStatus
    OrganizerHome --> ActivityStatus
    AdminDashboard --> ActivityStatus
    AdminUserDirectory --> ActivityStatus
    class ActivityStatus {
        +LABELS
        +sql(alias, asOf) string
    }
```

## Pengujian

`npm.cmd --prefix tests/ui run activity-status` memakai database uji bertoken
terpisah. Batas sebelum, tepat saat dan sesudah waktu akhir diuji dengan waktu
sesi MySQL pada koneksi fixture; jam sistem dan database utama tidak diubah.
Mencakup fallback tanpa waktu selesai, ongoing, draft/pending/rejected,
completed lama, pemilik lain, tanpa pemilik dan deleted. Hitungan/filter/detail
lintas model dibandingkan; snapshot seluruh 14 tabel tetap sama setelah GET.

Browser Edge menguji halaman Admin, Organizer, dan Volunteer pada zona
America/Los_Angeles, 320/1280 px, axe dan fallback PHP tanpa JavaScript.
Bukti berada pada `tmp/activity-status-tests/`.

Pemeriksaan read-only pada data manual E2E yang sudah ada menghasilkan:
Monitoring Total 3, Draft 1, Aktif 1, Selesai 1; ID kegiatan 3 masuk Selesai.
Kartu/detail Organizer Selesai; ID 3 tidak ada pada katalog/beranda Volunteer,
tetap ada pada Riwayat dengan sertifikat active. Hash seluruh data utama dan
manual dibandingkan sebelum/sesudah dan tetap sama. Bukti privat:
`tmp/testing-preparation/e2e-positive/status-fix-verification.json`.

Hasil otomatis perbaikan ini terpisah dari konfirmasi manual 19 langkah
sebelumnya. Server manual tetap dihentikan sampai pengguna menyalakannya kembali.


Hasil otomatis akhir 25 Desember 2026: **211 kelompok pada 14 suite lulus**:
activity-status 7, monitoring 16, users 17, organizer-home 4, home 6, search 18,
registration 25, awards 13, attendance 21, categories 8, history 14, publication 25,
review 21, organizer 16. Pemeriksaan sintaks 9 file PHP/5 file JS terkait dan
whitespace lulus. Log terkait tidak memuat PHP Warning/Notice/Deprecated/Fatal.
Screenshot Admin/Organizer/Volunteer diperiksa visual. Tes Monitoring mula-mula
masih mengharapkan jumlah dan urutan status lama; assertion diperbarui mengikuti
aturan baru dan urutan waktu mulai DESC yang dipertahankan, lalu suite lulus.
Tidak ada data uji utama/manual yang ditulis ulang untuk meluluskan pemeriksaan.
