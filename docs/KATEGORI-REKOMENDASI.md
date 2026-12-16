# Kategori, Filter, dan Rekomendasi Kegiatan

Implementasi 10 Desember 2026 melanjutkan FR-05 dan tahap pertama FR-12 SRS.
Pengguna memilih satu kategori per kegiatan dengan enam pilihan awal. Untuk
rekomendasi, pengguna memilih **domisili dan riwayat Hadir dahulu, tanpa
preferensi baru**. Preferensi/minat eksplisit pada FR-12 tetap ditunda.

## Kategori dan panduan Organizer

| Kode | Label |
| --- | --- |
| `environment` | Lingkungan |
| `education` | Pendidikan |
| `health` | Kesehatan |
| `humanitarian` | Sosial dan Kemanusiaan |
| `community` | Pengembangan Komunitas |
| `other` | Lainnya |
| NULL | Belum dikategorikan |

Organizer memilih **Kategori kegiatan (opsional)** saat menambah kegiatan atau
mengubah draft/ditolak. Satu kegiatan menyimpan paling banyak satu kode.
Mengosongkan pilihan berarti Belum dikategorikan; tidak otomatis menjadi Lainnya.
Pilihan tersimpan bersama draft. Aturan kepemilikan, CSRF, versi, audit,
pengajuan ulang dan persetujuan Admin tetap berlaku.

Kegiatan lama tetap NULL. Tidak ada tebakan kategori dari judul/deskripsi,
penetapan pemilik, atau perubahan status publikasi pada migrasi. Kegiatan lama
yang sudah disetujui tetap mengikuti penguncian edit yang sudah berlaku;
fitur ini tidak membuka jalur baru untuk mengubahnya tanpa persetujuan.

Label kategori tampil pada katalog/detail umum, detail Organizer, peninjauan
Admin, dan detail Monitoring. Sumber label PHP bersama berada pada
`ActivityCategory::OPTIONS`; ENUM database membatasi nilai tersimpan.
Kategori belum memiliki modul CRUD Admin tersendiri.

## Filter untuk Volunteer

Pada **Daftar Kegiatan**, tekan **Cari kegiatan** untuk membuka overlay,
pilih kategori, lalu tekan **Tampilkan hasil**. Tanpa JavaScript atau dukungan
dialog, formulir tetap tampil langsung dan dikirim melalui **Cari kegiatan**.
Pilihan **Semua kategori** dan **Belum dikategorikan** tersedia di samping enam
kategori. Filter dapat digabungkan dengan kata kunci, lokasi, dan tanggal mulai
WIB. Mengubah select tidak otomatis mengirim formulir.

URL, reload, Back/Forward, reset, keadaan kosong/error dan fallback
`daftar-kegiatan.php` mempertahankan perilaku pencarian sebelumnya. PHP native
dan halaman HTML interaktif memakai pilihan kategori yang sama. Kontrol HTML
statis perlu diperbarui bersama konstanta PHP jika katalog kategori kelak berubah;
pengujian memeriksa kesamaan pilihan tersebut.

Kontrak tambahan:

- `GET kegiatan.php?category=all` (default tanpa parameter) tidak membatasi kategori.
- `category=uncategorized` mencocokkan NULL; kode lain harus salah satu dari enam pilihan.
- Kode salah/array ditolak 422 dengan kesalahan kolom kategori.
- POST tambah/edit menerima kode, `''`, atau NULL. Request lama tanpa field
  category tetap didukung: create menyimpan NULL, edit mempertahankan kategori
  saat ini. Field yang dihilangkan tidak ditambahkan ke normalisasi hash operasi
  lama, sehingga replay tidak dipatahkan oleh penambahan field baru.
- DTO kegiatan menambah `category` dan `category_label`; field lama tetap ada.

## Rekomendasi untuk Volunteer

Login Volunteer, lalu buka **Rekomendasi** pada sidebar atau **Temukan
rekomendasi** di beranda. Halaman ini menampilkan maksimal 12 kegiatan dan
alasan pada setiap kartu. **Perbarui rekomendasi** mengambil data terbaru;
**Buka semua kegiatan** menuju katalog. Halaman rekomendasi dirender PHP dan
berfungsi tanpa JavaScript; halaman detail kegiatan yang sudah ada tetap memakai
alur JavaScript-nya sendiri.

Kandidat harus memenuhi seluruh syarat:

1. Belum dihapus, active, dan approved.
2. Waktu mulai serta batas pendaftaran masih terbuka menurut waktu DB.
3. Kuota masih tersedia setelah pending + accepted dihitung.
4. Akun belum pernah mengajukan pada kegiatan tersebut, termasuk pengajuan
   rejected. Pengajuan akun lain tidak menyembunyikan kegiatan bila masih ada slot.

Urutan deterministik:

1. Lokasi kegiatan memuat teks domisili profil akun.
2. Kategori cocok dengan kategori riwayat Hadir yang memenuhi syarat.
3. Waktu mulai terdekat, lalu ID terkecil untuk jadwal sama.

Pencocokan domisili menggunakan teks literal yang di-trim dan kolasi database;
`%`, `_`, `!`, dan backslash pada profil tidak menjadi wildcard. Ini bukan
pengukuran jarak, koordinat, geocoding, atau perkiraan waktu perjalanan.
Kategori NULL dapat direkomendasikan, tetapi tidak dianggap cocok dengan suatu
kategori riwayat. Jumlah keikutsertaan tidak menjadi saldo/poin pengguna.

Riwayat yang dipakai harus accepted, Hadir, approved active/completed, belum
dihapus dan sudah berakhir (selesai_at, fallback mulai_at). Kegiatan mempunyai
pemilik dan pencatat kehadiran yang tersimpan harus sama dengan pemilik tersebut.
Pending/rejected, Belum dicatat, Tidak hadir, kegiatan belum berakhir, data
tanpa pencatat/pemilik, serta riwayat akun lain tidak menjadi dasar kecocokan.
Koreksi Hadir menjadi Tidak hadir langsung menghilangkan dasar kategori itu
pada pengambilan rekomendasi berikutnya, jika tidak ada riwayat valid lain.

Jika profil/domisili atau kategori riwayat belum tersedia, halaman menjelaskan
keterbatasannya dan tetap menampilkan kandidat sesuai data yang tersedia. Jika
tidak ada kecocokan personal, urutan mengikuti jadwal. Alasan fallback tidak
mengklaim adanya kecocokan pribadi. Jika semua kandidat penuh/ditutup atau
tidak tersedia, tampilkan keadaan kosong, bukan kegiatan yang tidak memenuhi syarat.

## Akses, konsistensi, dan arsitektur

`GET rekomendasi-kegiatan.php` memilih HTML; header `Accept: application/json`
memilih JSON. Hanya Volunteer dari database boleh membaca; identitas berasal
dari sesi. Query `user_id`, role, atau limit tidak memilih pengguna lain atau
menambah batas 12. Metode selain GET ditolak 405. Respons tetap no-store.

JSON berisi `activities` (DTO kegiatan ditambah `reasons`), `basis` dengan flag
has_location/has_history, dan waktu pembacaan WIB. Tidak ada data pribadi akun
lain, password, NIM, telepon, identitas pencatat, saldo/XP, atau skor peringkat.
Tidak ada preferensi baru yang dikumpulkan atau disimpan.

`ActivityRecommendation` mengoordinasikan profil, kategori riwayat dan kandidat
dalam satu transaksi read-only REPEATABLE READ. `Activity::recommendedForUser`
memakai proyeksi/kuota yang sama dengan katalog dan query berparameter. Status
pendaftaran terbuka diperiksa kembali pada statement kandidat. GET tidak
mendaftarkan akun, mengubah lifecycle, menyinkronkan sertifikat atau menulis
profil/riwayat. Pendaftaran tetap memeriksa kuota/waktu ulang dalam transaksinya.

`ActivityRecommendationController` memetakan kesalahan server menjadi 500
RECOMMENDATION_FAILED tanpa membocorkan SQL; halaman memberi pemuatan ulang.
`ActivityCategory` dipakai validasi, model, dan template. Kategori diedit dalam
transaksi `ActivityManagement` yang sama dengan snapshot audit dan kenaikan versi.

```mermaid
classDiagram
    ActivityRecommendationController --> ActivityRecommendation
    ActivityRecommendation --> Activity
    Activity --> ActivityCategory
    ActivityInput --> ActivityCategory
    class ActivityRecommendation {
        +read(userId) array
    }
    class Activity {
        +recommendedForUser(userId, domisili, historyCategories, asOf) array
        +allForUser(userId, filters) array
    }
    class ActivityCategory {
        +OPTIONS
        +isValid(value) bool
        +label(value) string
    }
```

## Migrasi dan verifikasi

Migrasi **010_activity_categories.sql** menambah category ENUM nullable dan
index kategori/status/publikasi/waktu mulai. Skema awal serta CLI migrasi sudah
diperbarui. Migrasi aman diulang dan tidak mengisi kategori historis.

Migrasi 010 diterapkan ke database lokal utama pada 10 Desember 2026 sesudah
backup privat `tmp/backups/volunova-before-categories-20261210-155333.sql`.
Hash semua kolom/data lama pada tujuh tabel sama sebelum/sesudah; bukti berada
di `tmp/categories-tests/main-preservation.json`. Instalasi lama lain perlu
backup dan menjalankan `scripts/migrate.php` dengan PHP mysqli yang aktif.

```powershell
npm.cmd --prefix tests/ui run categories
```

**10 kelompok pemeriksaan fitur baru lulus**, termasuk empat keadaan axe:
filter kategori, rekomendasi, kegagalan pemuatan dan rekomendasi kosong.
Cakupan: upgrade/fresh/repeat migrasi, data lama NULL, validasi kategori,
create/edit/publikasi, kompatibilitas field dihilangkan dan hash replay,
filter gabungan, urutan personal/fallback/literal domisili, riwayat valid/tidak
valid, privasi, ketersediaan, kuota yang berubah, koreksi Hadir, GET read-only,
native no-JS, URL/reset/Back, serta teks berbahaya sebagai teks.

Layout diperiksa pada 320/390/768/1280 px dan teks 200%, termasuk containment
select dan screenshot yang diperiksa secara visual. Uji regresi Organizer
diperbarui untuk memeriksa select bersama input/textarea, bukan melewatkan field
baru. Seluruh 207 kelompok regresi yang sudah ada juga lulus: registration,
roles, organizer, publication, review, attendance, history, awards, search,
management, users, monitoring; ditambah audit UI tujuh halaman. Total 217 kelompok.
Sintaks PHP/JS dan alias Apache rekomendasi diperiksa.

Semua integrasi berjalan pada database unik bertoken di MySQL sementara port
13308, bukan data utama. Hasil/screenshot di `tmp/categories-tests/`. Browser:
Edge headless, termasuk zona America/Los_Angeles. Firefox/Safari, perangkat
nyata, pembaca layar, uji bersama pengguna dan beban NFR belum diuji; axe bukan
bukti kepatuhan WCAG penuh. Rekomendasi berbasis aturan ini belum dievaluasi
dengan metrik relevansi atau eksperimen pengguna.
