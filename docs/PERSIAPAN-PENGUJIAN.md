# Persiapan Pengujian Volunova

## Langkah 1 — Menetapkan lingkup

Tanggal penyusunan: 24 Desember 2026.
Versi awal acuan: branch `main`, commit `f511a7a`.
Working tree bersih saat pemeriksaan awal, sebelum dokumen ini ditambahkan.
Perubahan kode berikutnya perlu dicatat agar hasil uji dapat ditelusuri.

Status: **lingkup, lingkungan, cadangan, dan data awal pengujian manual sudah disiapkan; pengujian fitur belum dijalankan**.
Keberadaan halaman, model, controller, atau skrip uji bukan bukti fitur lulus.

Acuan: kode aplikasi saat ini, [README](../README.md),
[lingkup SRS yang aktif](SRS-ACUAN.md#lingkup-aktif-setelah-revisi-pengguna),
panduan fitur di `docs/`, dan `tests/ui/package.json`.
SKPL terbaru menjadi acuan dokumen; selisih dengan implementasi dicatat,
bukan diselesaikan dengan menambahkan fitur saat menguji.

Kode LP di bawah adalah ID kelompok lingkup pengujian, bukan nomor FR atau
nomor skenario pada SRS/SKPL. Setiap kelompok akan dijabarkan menjadi beberapa
test case pada tahap penyusunan kasus uji. Hasil awal seluruh kelompok adalah
**Belum diuji**, bukan Gagal.

Revisi lingkup 24 Desember 2026 selama jeda: pengguna menghapus Rekomendasi
Kegiatan (FR-12). LP-07 dikeluarkan dari tabel aktif dan tidak dihitung sebagai
fitur belum diuji. ID kelompok lain dipertahankan agar bukti sebelumnya tetap
dapat ditelusuri; saat penghapusan itu ada 19 kelompok aktif. Penambahan
notifikasi/foto profil kemudian menambah LP-21/22, sehingga kini 21 kelompok
aktif tanpa menomori ulang bukti lama. Hasil pengujian sebelum revisi
tetap merupakan catatan versi lama, termasuk menu rekomendasi yang dahulu ada.

Revisi tampilan 25 Desember 2026 menambahkan pratinjau beranda Volunteer pada
LP-05: jumlah kegiatan mendatang, enam jadwal terdekat, kuota/status dan tautan
detail; LP-06 juga mencakup overlay beranda yang mengirim hasil ke katalog.
Tidak ada kelompok baru atau perubahan hasil uji manual. Suite otomatis home,
categories dan sidebar lulus terpisah; ini tidak meluluskan UAT manual yang dijeda.
Lihat [Beranda Volunteer](BERANDA-VOLUNTEER.md).

Revisi navigasi berikutnya pada 25 Desember sempat menaruh LP-21 pada sidebar,
lalu dibatalkan pengguna. Kondisi terakhir: Notifikasi dan badge berada pada
header di sebelah identitas LP-22, untuk semua peran. LP-09 tetap tanpa tombol
Lihat kegiatan tersedia saat riwayat kosong. Pemeriksaan ikon/aset dan navigasi
Beranda/Profil/Notifikasi/Kembali/Maju/muat ulang diperluas pada ketiga peran.
Hasil manual dipertahankan; lima suite otomatis terbaru dicatat pada UI-AUDIT.md.

Penyederhanaan Admin berikutnya menghapus menu Dashboard yang duplikat dan
memakai Beranda Admin pada judul/breadcrumb. Ringkasan serta alur publikasi LP-16
tetap tersedia melalui Beranda. Hasil manual sebelumnya tetap menjadi bukti
versinya; label menu pada pemeriksaan ulang mengikuti enam menu Admin terbaru.

Revisi beranda Organizer menambahkan enam kegiatan terbaru milik akun, lima
filter publikasi dan angka pengajuan/diterima terpisah, serta tiga tujuan
dropdown Kegiatan. Ini masuk LP-11/13/14 dan navigasi lintas fitur, tanpa
mengubah ID/kelulusan manual. Bukti otomatis terbaru berada pada
BERANDA-ORGANIZER.md dan UI-AUDIT.md; sesi manual tetap dijeda.

Revisi verifikasi 25 Desember menambah pengajuan KTM dan keputusan Admin pada
LP-19, serta pembatalan pending saat profil berubah pada LP-03. Pilihan 2B
mengharuskan akun lama diverifikasi ulang; setelah migrasi 014, kasus verifikasi
lama perlu diuji ulang menggunakan KTM. File uji harus sintetis. Hasil lama tetap
bukti versinya; TC-REV-04 dan sesi manual tetap dijeda. Lihat VERIFIKASI-KTM.md.

| ID | Aktor | Kelompok fitur | Perilaku penting yang perlu diuji | Hasil awal |
| --- | --- | --- | --- | --- |
| LP-01 | Guest | Registrasi manual | Akun baru, validasi isian, dan penolakan data akun yang duplikat. | Belum diuji |
| LP-02 | Guest, akun aktif | Login dan pemilihan peran | Login benar/salah, akun belum memilih peran, pilihan Volunteer/Organizer satu kali, dan pengalihan sesuai peran. Admin tidak dipilih lewat registrasi publik. | Belum diuji |
| LP-03 | Volunteer, Organizer | Profil | Melengkapi dan menyimpan profil, validasi, serta perubahan profil yang membatalkan tanda verifikasi; simpan identik mempertahankannya. | Belum diuji |
| LP-04 | Guest, semua peran | Landing page, sesi, dan logout | Tautan masuk/daftar, penolakan akses privat tanpa sesi, tombol Keluar lintas halaman, dan sesi setelah logout. | Belum diuji |
| LP-05 | Volunteer | Daftar dan detail kegiatan | Informasi kegiatan, status publikasi, kuota, serta kondisi data kosong dan ID tidak ditemukan. | Belum diuji |
| LP-06 | Volunteer | Pencarian dan filter kegiatan | Kata kunci, kategori, lokasi, rentang tanggal WIB, kombinasi filter, reset, hasil kosong, dan URL Kembali/Maju. | Belum diuji |
| LP-08 | Volunteer | Pendaftaran kegiatan | Profil lengkap, kuota dicadangkan saat pengajuan, pendaftaran ganda, kuota terakhir, deadline, dan kegiatan yang belum disetujui. | Belum diuji |
| LP-09 | Volunteer | Riwayat kegiatan | Hanya pendaftaran diterima pada kegiatan yang sudah berakhir; filter Hadir/Tidak hadir/Belum dicatat dan paginasi. | Belum diuji |
| LP-10 | Volunteer, Organizer | Sertifikat | Terbit setelah syarat terpenuhi, unduhan milik sendiri, pencabutan saat Tidak hadir, dan pemulihan sertifikat yang sama saat kembali Hadir. | Belum diuji |
| LP-11 | Organizer | Tambah kegiatan | Draft baru, validasi formulir, satu kategori, pemilik dari akun login, serta pengiriman ulang tanpa draft ganda. | Belum diuji |
| LP-12 | Organizer | Ubah dan hapus kegiatan | Hanya milik sendiri, draft/ditolak, tidak memiliki pendaftaran; perbaikan yang ditolak kembali menjadi draft dan penghapusan dicatat. | Belum diuji |
| LP-13 | Organizer | Pengajuan publikasi | Pengajuan draft, status menunggu persetujuan, kegiatan yang belum disetujui tidak tampil pada katalog Volunteer, dan pengiriman ulang. | Belum diuji |
| LP-14 | Organizer | Daftar dan verifikasi pendaftar | Hanya pemilik, keputusan sebelum mulai kegiatan, alasan penolakan wajib, pelepasan kuota saat ditolak, dan keputusan final. | Belum diuji |
| LP-15 | Organizer | Kehadiran peserta | Hanya peserta diterima, batas waktu pencatatan, koreksi Hadir/Tidak hadir, riwayat perubahan, dan penyelarasan sertifikat. | Belum diuji |
| LP-16 | Admin | Dashboard dan publikasi | Navigasi Publikasi, antrean/detail, persetujuan, penolakan beralasan, dan kegiatan yang disetujui tampil bagi Volunteer. | Belum diuji |
| LP-17 | Admin | Direktori pengguna | Pencarian, filter, paginasi, detail/ringkasan sesuai peran, serta batas data yang ditampilkan. | Belum diuji |
| LP-18 | Admin | Aktivasi dan nonaktivasi | Target yang diizinkan, alasan nonaktivasi, riwayat, penolakan login/sesi akun Nonaktif, serta login ulang setelah reaktivasi. | Belum diuji |
| LP-19 | Volunteer, Organizer, Admin | Verifikasi akun dengan KTM | Unggah/pengajuan, validasi dan privasi foto, pending, persetujuan/penolakan beralasan, pengajuan ulang, purge foto, migrasi ulang akun lama, pembatalan saat profil berubah, dan status aktif terpisah. | Belum diuji |
| LP-20 | Admin | Monitoring kegiatan | Pencarian/filter, ringkasan pendaftaran, kehadiran, sertifikat, dan pembacaan yang tidak mengubah data domain. | Belum diuji |
| LP-21 | Volunteer, Organizer, Admin | Notifikasi privat | Kejadian baru lintas peran, hitungan belum dibaca, mark-read POST/CSRF, isolasi penerima, replay/rollback dan paginasi; tanpa backfill historis. | Belum diuji manual |
| LP-22 | Volunteer, Organizer, Admin | Identitas akun dan foto profil | Header statis username/role/foto, akses Profil termasuk Admin, unggah JPG/PNG/WebP 2 MB, validasi server, pratinjau/batal dan persistensi tanpa mengubah kelengkapan/verifikasi. | Belum diuji manual |

## Pemeriksaan lintas fitur

- Hak akses: gunakan lebih dari satu Organizer dan Volunteer untuk memeriksa
  kepemilikan dan pembatasan data, termasuk akses langsung ke URL/endpoint.
- Alur lengkap: Organizer membuat draft, Admin menyetujui, Volunteer mendaftar,
  Organizer menerima dan mencatat Hadir, lalu Volunteer memperoleh sertifikat.
- Masukan dan pengiriman: data tidak valid, konfirmasi, CSRF, pengiriman ulang,
  formulir lama, dan keputusan yang sudah berubah.
- Antarmuka: layar desktop/mobile, keyboard, fokus dialog pencarian, Esc,
  teks diperbesar, posisi sidebar, dan tombol Keluar.
- Fallback tanpa JavaScript pada halaman/form yang memang menyediakannya.
- Performa diukur dengan kondisi, data, beban, dan hasil yang dicatat. Audit
  otomatis atau pengujian satu pengguna tidak membuktikan semua target NFR.

## Di luar lingkup pengujian fitur aktif

| Kelompok | Kedudukan |
| --- | --- |
| XP, leaderboard, penukaran XP, manajemen reward, dan Bagikan Pencapaian | Sudah dikeluarkan dari lingkup produk. Sertifikat tetap diuji. |
| Login Google dan peta lokasi | Belum diimplementasikan; dicatat sebagai selisih kebutuhan, bukan fitur aktif yang diberi hasil Gagal. |
| Perubahan peran akun, hapus akun, unggah dokumen verifikasi | Tidak tersedia dalam lingkup implementasi saat ini. |
| Migrasi ke Laravel | Bukan bagian testing; aplikasi saat ini memakai PHP native dan MySQL. |

## Bukti kesiapan yang tersedia

`tests/ui/package.json` menyediakan 16 perintah: `audit`, `registration`,
`roles`, `organizer`, `publication`, `review`, `attendance`, `history`,
`awards`, `search`, `management`, `users`, `monitoring`, `categories`,
`accounts`, dan `sidebar`.

Daftar tersebut adalah inventaris pengujian yang tersedia. Cakupan tiap skrip
dan hasil eksekusi perlu diperiksa ketika pengujian dijalankan. Audit UI memakai
respons API simulasi; pengujian fitur berbasis database memakai database uji
terpisah. Pengujian manual lintas peran dan UAT tetap diperlukan.

## Hasil yang diharapkan dari langkah 1

- [x] Versi kode awal dicatat.
- [x] Kelompok fitur dan aktor yang akan diuji dicatat.
- [x] Lingkup yang dikeluarkan atau belum tersedia dibedakan.
- [x] Status awal tidak disamakan dengan hasil pengujian.
- [x] Prasyarat lingkungan dan izin database uji diperiksa pada langkah 2.

Pada akhir langkah 2, database uji belum dibuat. Database manual telah disiapkan
pada langkah 3. Skrip otomatis tetap membuat database uji tersendiri ketika
dijalankan, terpisah dari database manual maupun database utama.

## Langkah 2 — Memeriksa lingkungan pengujian

Pemeriksaan dilakukan pada 24 Desember 2026. Hasil berikut merupakan bukti
kesiapan lingkungan, bukan hasil lulus/gagal LP-01 sampai LP-20.

| Komponen | Hasil pemeriksaan | Status |
| --- | --- | --- |
| Apache / landing page | `http://localhost/Volunova/` mengarah ke landing page dan merespons HTTP 200. | Siap |
| Endpoint PHP | GET anonim `check_session.php` merespons HTTP 200 dengan JSON yang dapat dibaca. | Siap untuk pemeriksaan selanjutnya |
| MySQL | Versi 8.0.30, port 3306, koneksi dengan konfigurasi aplikasi berhasil. | Siap |
| Skema `volunova` | Sembilan tabel; seluruh nama kolom yang diharapkan dan 20 target foreign key ditemukan. Tabel/kolom XP tidak ditemukan. | Pemeriksaan struktur dasar sesuai |
| Waktu koneksi aplikasi | Zona waktu sesi MySQL dapat disetel ke `+07:00` sesuai aplikasi. | Siap |
| Izin database uji | Izin global CREATE dan DROP terdeteksi dari metadata hak akses akun koneksi; tidak ada database yang dibuat/dihapus pada tahap ini. | Prasyarat tersedia |
| PHP dari perintah `php` biasa | `D:/PHP/php.exe`, versi 8.5.11, tanpa php.ini yang dimuat; `mysqli` dan `mbstring` tidak aktif. | Gunakan PHP Laragon untuk pengujian |
| PHP Laragon | Versi 8.1.10; php.ini dimuat; `mysqli`, `mbstring`, JSON, dan session aktif. | Siap |
| Node.js / npm | Node.js v26.13.1 dan npm 11.20.0 dapat dijalankan. | Siap |
| Dependensi pengujian | Playwright 1.65.2 dan axe 4.14.1 sudah tersedia di `tests/ui/node_modules`. | Siap |
| Browser otomatis | Edge 159.0.4402.78 berhasil dibuka tanpa jendela melalui Playwright lalu ditutup. | Siap |

Pemeriksaan skema di atas membandingkan nama tabel/kolom serta target foreign
key dengan `database/volunova.sql`. Ini belum membandingkan seluruh tipe kolom,
default, indeks, CHECK constraint, maupun isi data dan bukan bukti bahwa semua
migrasi telah diuji ulang. PHP yang diperiksa ekstensinya adalah PHP CLI;
perilaku sertifikat melalui server web tetap diperiksa pada tahap pengujian fitur.

### Yang dilakukan pada terminal pengujian

Gunakan PowerShell di folder proyek, lalu pilih PHP Laragon untuk skrip uji:

```powershell
cd D:\laragon\www\Volunova
$env:VOLUNOVA_PHP_BINARY = 'D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe'
& $env:VOLUNOVA_PHP_BINARY -m | Select-String 'mysqli|mbstring'
```

Hasil yang diharapkan memuat dua baris: `mbstring` dan `mysqli`.
Variabel tersebut berlaku pada sesi terminal saat ini dan diwarisi perintah
pengujian npm yang dijalankan dari terminal itu. Ini tidak mengganti PHP pada
PATH secara global. Jika memanggil PHP CLI secara langsung pada tahap berikutnya,
gunakan `& $env:VOLUNOVA_PHP_BINARY`, bukan `php` biasa.

Buka `http://localhost/Volunova/` di browser dan pastikan landing page tampil.
Tidak perlu mengimpor ulang skema atau menjalankan migrasi pada database utama
hanya untuk menyelesaikan tahap pemeriksaan ini.

### Hasil yang diharapkan dari langkah 2

- [x] Layanan web dan koneksi database diperiksa.
- [x] PHP CLI yang memuat ekstensi yang diperlukan ditemukan.
- [x] Dependensi dan kemampuan menjalankan browser otomatis diperiksa.
- [x] Prasyarat izin pembuatan/pembersihan database uji diperiksa melalui metadata.
- [x] Pengguna menyatakan siap setelah instruksi pemilihan PHP Laragon dan pembukaan landing page pada langkah 2.

## Langkah 3 — Cadangan dan database pengujian manual

Disiapkan pada 24 Desember 2026 pukul 15.46 WIB.

### Cadangan database utama

- Sumber: `volunova` pada MySQL lokal.
- Cadangan privat: `tmp/backups/testing-20261224_e3dbea61/volunova-before-testing.sql`.
- Ukuran: 20.169 byte. Nilai pemeriksaan berkas dan ringkasan proses tersimpan
  dalam `tmp/testing-preparation/manual-20261224_e3dbea61/report.json`.
- Cadangan benar-benar diimpor ke database sementara yang baru dibuat. Struktur
  tabel, metadata kolom, jumlah baris, dan checksum sembilan tabel dibandingkan.
  Penulisan ulang `CHARACTER SET` yang redundan pada SHOW CREATE TABLE
  dinormalisasi; charset dan collation tetap dibandingkan melalui metadata kolom.
- Database sementara untuk verifikasi pemulihan telah dihapus setelah pemeriksaan.
- Struktur, jumlah baris, dan checksum database utama dibandingkan lagi sesudah
  penyiapan; hasilnya sama. Data utama tidak digunakan sebagai data dummy.
- Berkas cadangan dan kata sandi fixture berada di `tmp/`, diabaikan Git dan
  diblokir dari akses melalui rute Apache proyek. Simpan cadangan secara privat.

### Database manual yang disiapkan

Nama: `volunova_manual_20261224_e3dbea61`.

Skema dibuat dari `database/volunova.sql`, lalu migrasi 001–012 dijalankan pada
database manual tersebut. Penyiapan memakai nama database baru dan tidak
menimpa database lama. Nama database manual tidak memakai awalan yang diterima
fixture pembersihan pengujian otomatis (`volunova_test_`).

Kondisi awal:

| Data | Jumlah / kondisi |
| --- | --- |
| Tabel aplikasi | 9 |
| Akun | 7, semuanya aktif dan belum terverifikasi |
| Profil | 4 profil dummy lengkap |
| Kegiatan, pendaftaran, sertifikat | Kosong |
| Riwayat audit | Kosong |

| Username | Peran | Kegunaan |
| --- | --- | --- |
| `ujiadmin01` | Admin | Publikasi, direktori pengguna, status/verifikasi akun, monitoring |
| `ujiorg01` | Organizer | Membuat dan mengelola kegiatan milik Organizer pertama |
| `ujiorg02` | Organizer | Memeriksa pembatasan kepemilikan antar-Organizer |
| `ujivol01` | Volunteer | Profil lengkap; alur pendaftaran dan sertifikat |
| `ujivol02` | Volunteer | Profil lengkap; akun kedua untuk kuota dan pembatasan data |
| `ujiprofil01` | Volunteer | Profil belum lengkap |
| `ujiperan01` | Belum dipilih | Pemilihan peran akun |

Admin dibuat melalui CLI Admin yang sudah tersedia. Akun non-Admin dan profil
disiapkan sebagai fixture awal; penyiapan ini bukan hasil lulus pengujian
registrasi/profil. Akun baru untuk menguji registrasi nanti dibuat melalui UI.
Kegiatan akan dibuat melalui alur aplikasi saat skenario dijalankan.

Kata sandi dummy dibuat acak untuk run ini dan tersedia bersama daftar akun di
[Akun Uji](../tmp/testing-preparation/manual-20261224_e3dbea61/AKUN-UJI.md).
Kata sandi tersebut tidak ditulis dalam kode atau dokumen yang dilacak Git.

### Membuka aplikasi untuk pengujian manual

Jalankan dari terminal PowerShell:

```powershell
cd D:\laragon\www\Volunova
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start-manual-testing.ps1
```

Biarkan terminal terbuka, lalu buka **http://127.0.0.1:8001/**.
Terminal menampilkan nama database `volunova_manual_20261224_e3dbea61`.
Jika port 8001 sudah dipakai, hentikan percobaan ini dan gunakan parameter
`-Port 8002`, lalu buka port tersebut pada browser.

Launcher membaca manifest privat `tmp/testing-preparation/manual-current.json`,
memilih PHP Laragon, mengarahkan server ke database manual, memakai DocumentRoot
`public/`, dan membuat nama cookie serta direktori sesi terpisah. Server hanya
mendengarkan pada `127.0.0.1`. Pemilihan database berlaku selama server berjalan;
variabel proses dikembalikan setelah server dihentikan. Tekan Ctrl+C untuk
menghentikan server. Apache/Laragon utama tidak diubah.

Server sementara dengan konfigurasi yang sama telah diperiksa: landing page
HTTP 200, endpoint sesi HTTP 200/JSON, dan cookie memakai nama sesi manual.
Server sementara itu sudah ditutup. Pengguna menjalankan server di atas untuk
melanjutkan pengujian bersama. Login akun fixture belum diuji melalui UI.

### Hasil yang diharapkan dari langkah 3

- [x] Cadangan utama dibuat dan diuji melalui pemulihan terpisah.
- [x] Data utama diperiksa kembali dan tetap sama.
- [x] Database manual baru, tujuh akun dummy, dan empat profil disiapkan.
- [x] Konfigurasi server/sesi terpisah serta respons dasar diperiksa.
- [x] Pengguna menyatakan siap melanjutkan sesudah instruksi membuka akun dummy, menjalankan server manual, dan membuka landing page pada langkah 3.

## Langkah 4 — Test case dan pemeriksaan dasar

Batch awal berisi sepuluh test case beserta prasyarat, langkah, hasil yang
diharapkan, dan lembar pencatatan di [Test Case Manual](TEST-CASE-MANUAL.md).
Batch awal mencakup login, logout, akses Guest, dan registrasi dasar; rincian
fitur lain menyusul sesuai urutan pengujian. Ini belum menjadi test case lengkap
seluruh aplikasi.

Pengguna telah melaporkan **TC-AUTH-01: Login Admin** menggunakan `ujiadmin01`
sebagai **Lulus** pada 24 Desember 2026. Bukti berupa konfirmasi di chat;
browser/versi dan screenshot belum diberikan. Pengguna juga menandai
**TC-AUTH-02: Logout Admin** dan **TC-AUTH-03: Akses langsung halaman Admin
sebagai Guest**, serta **TC-AUTH-04: Login dengan kata sandi salah** sebagai
**Lulus**. **TC-AUTH-05: Formulir login kosong** juga ditandai **Lulus**.
**TC-AUTH-06: Login Organizer** dan **TC-AUTH-07: Login Volunteer** juga ditandai
**Lulus**. **TC-AUTH-08: Login akun belum memilih peran** juga ditandai **Lulus**.
**TC-AUTH-09: Registrasi akun baru** juga ditandai **Lulus**. Query SELECT
read-only mengonfirmasi satu akun ujidaftar01 dengan role NULL dan status aktif
pada database manual. **TC-AUTH-10: Registrasi duplikat** juga dilaporkan
**Lulus**; perbandingan read-only sesudah percobaan memastikan akun tersebut
tetap satu dan tidak berubah dari snapshot awal. Batch 1 selesai dengan 10
kasus Lulus berdasarkan laporan pengguna, dilengkapi pemeriksaan database pada
registrasi. Ini bukan kelulusan seluruh aplikasi. Penyimpanan peran belum diuji.
Keberhasilan login satu peran tidak dianggap membuktikan semua
peran, menu Admin, atau fitur lainnya lulus.

- [x] Lembar test case dan hasil awal disiapkan.
- [x] Pengguna menjalankan TC-AUTH-01 dan melaporkan Lulus.
- [x] Hasil TC-AUTH-01 dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-02: Logout Admin sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-03 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-04 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-05 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-06 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-07 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-08 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-AUTH-09 sebagai Lulus; hasil dan sumber buktinya dicatat. Akun baru juga diperiksa read-only pada database manual.
- [x] Pengguna menandai TC-AUTH-10 sebagai Lulus; sumber bukti dicatat dan tidak ada akun duplikat pada hasil pemeriksaan read-only.

Batch 2 pada lembar test case menambahkan lima kasus pemilihan dan penyimpanan
peran. Pengguna menandai TC-ROLE-01 sebagai **Lulus**; SELECT read-only
mengonfirmasi akun ujidaftar01 memiliki role volunteer dan status aktif.
Ujiperan01 masih disiapkan untuk validasi pilihan kosong dan pemilihan Organizer.
TC-ROLE-02 juga dilaporkan **Lulus**: peran tetap digunakan setelah logout dan
login ulang. TC-ROLE-03 juga ditandai **Lulus** untuk pengalihan halaman
pemilihan peran ke beranda. TC-ROLE-04 ditandai **Lulus** untuk validasi
pilihan kosong; SELECT read-only mengonfirmasi ujiperan01 tetap memiliki role
NULL pada tahap tersebut. TC-ROLE-05 kini dilaporkan **Lulus**; SELECT read-only
mengonfirmasi ujiperan01 memiliki role organizer dan belum mempunyai profil.
Batch 2 selesai dengan lima kasus Lulus; pemeriksaan POST untuk menolak
perubahan peran masih memerlukan pengujian tersendiri.

- [x] Test case batch 2 dan prasyarat kondisi akunnya disiapkan.
- [x] Pengguna menandai TC-ROLE-01 sebagai Lulus; laporan UI dicatat dan role volunteer diperiksa read-only pada database manual.
- [x] Pengguna menandai TC-ROLE-02 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-ROLE-03 sebagai Lulus; hasil dan sumber buktinya dicatat.
- [x] Pengguna menandai TC-ROLE-04 sebagai Lulus; laporan UI dicatat dan role NULL diperiksa read-only pada database manual.
- [x] Pengguna menandai TC-ROLE-05 sebagai Lulus; laporan UI dicatat dan role organizer diperiksa read-only pada database manual.

Batch 3 menambahkan delapan kasus profil untuk Organizer dan Volunteer,
mencakup isian kosong, format NIM/telepon, penyimpanan, muat ulang, Batal,
dan NIM duplikat. TC-PROFILE-01 dilaporkan **Lulus**; SELECT read-only
memastikan profil ujiperan01 tidak tersimpan sesudah pengiriman isian kosong.
TC-PROFILE-02 juga dilaporkan **Lulus** untuk penolakan format NIM; SELECT
read-only memastikan profil tetap belum tersimpan pada tahap tersebut.
TC-PROFILE-03 ditetapkan **Lulus berdasarkan laporan UI** setelah pengguna
mengklarifikasi bahwa nomor diperbaiki lalu disimpan lagi sesudah pesan validasi.
Keadaan profil valid setelah koreksi dipakai untuk TC-PROFILE-04, yang kini
dilaporkan **Lulus**. SELECT read-only mengonfirmasi keenam nilai tersimpan
sesuai data dummy; pengguna juga mengonfirmasi badge Profil lengkap dan nilai
pada informasi pribadi. Snapshot profil disimpan untuk perbandingan berikutnya.
TC-PROFILE-05 juga ditandai **Lulus** setelah muat ulang; perbandingan read-only
memastikan nilai profil dan updated_at tetap sama dengan snapshot sebelumnya.
TC-PROFILE-06 juga ditandai **Lulus** setelah perubahan dibatalkan dan halaman
dimuat ulang; SELECT read-only memastikan profil dan updated_at tidak berubah.
TC-PROFILE-07 ditandai **Lulus** untuk penolakan NIM duplikat. SELECT read-only
memastikan ujidaftar01 tetap belum mempunyai profil dan profil Organizer
ujiperan01 tetap sama dengan snapshot. TC-PROFILE-08 juga ditandai **Lulus**
sesudah perbaikan NIM menjadi 990000000008, penyimpanan, dan muat ulang.
SELECT read-only mengonfirmasi enam nilai profil Volunteer sesuai data dummy
dan profil Organizer tidak berubah. Batch 3 selesai dengan delapan kasus Lulus.

- [x] Test case batch 3 dan data profil dummy disiapkan.
- [x] Pengguna menandai TC-PROFILE-01 sebagai Lulus; laporan UI dicatat dan ketiadaan profil diperiksa read-only pada database manual.
- [x] Pengguna menandai TC-PROFILE-02 sebagai Lulus; laporan UI dicatat dan ketiadaan profil diperiksa read-only pada database manual.
- [x] TC-PROFILE-03 difinalisasi berdasarkan laporan UI dan klarifikasi tindakan koreksi/penyimpanan berikutnya.
- [x] Pengguna menandai TC-PROFILE-04 sebagai Lulus; laporan UI dan snapshot read-only profil dicatat.
- [x] Pengguna menandai TC-PROFILE-05 sebagai Lulus; laporan UI dicatat dan data dibandingkan read-only dengan snapshot profil.
- [x] Pengguna menandai TC-PROFILE-06 sebagai Lulus; laporan UI dicatat dan data dibandingkan read-only dengan snapshot profil.
- [x] Pengguna menandai TC-PROFILE-07 sebagai Lulus; laporan UI dicatat, ketiadaan profil Volunteer dan keutuhan profil Organizer diperiksa read-only.
- [x] Pengguna menandai TC-PROFILE-08 sebagai Lulus; laporan UI dicatat, profil Volunteer dan keutuhan profil Organizer diperiksa read-only.

Batch 4 pada lembar test case menambahkan sembilan kasus pembuatan dan pembacaan
draft kegiatan. Database manual masih memiliki nol kegiatan saat persiapan;
snapshot awal disimpan secara privat. Organizer ujiperan01 menjadi pemilik
kegiatan uji. TC-ACT-01 dilaporkan **Lulus** untuk pembukaan formulir melalui
submenu sidebar; SELECT read-only memastikan kegiatan masih berjumlah nol.
TC-ACT-02 juga ditandai **Lulus** untuk validasi kolom wajib kosong;
SELECT read-only memastikan kegiatan masih berjumlah nol sesudah percobaan.
TC-ACT-03 juga ditandai **Lulus** untuk penolakan kuota nol; SELECT read-only
memastikan kegiatan belum tersimpan. TC-ACT-04 juga ditandai **Lulus** untuk
penolakan waktu selesai sebelum waktu mulai; jumlah kegiatan tetap nol pada
pemeriksaan read-only. TC-ACT-05 difinalisasi **Lulus berdasarkan pengujian
ulang yang dilaporkan pengguna**: awalnya tanggal belum diubah, lalu pada
pengecekan ulang muncul pesan penolakan yang sesuai. Draft ID 1 yang sudah ada
(kuota 1, batas pendaftaran 30 Desember pukul 10.00) dipertahankan sebagai fixture
tambahan. Empat kasus berikutnya tetap **Belum diuji**.

Untuk menjaga TC-ACT-06 sebagai pengujian pembuatan baru, pengguna membuka
formulir baru dan memakai judul [UJI] Bersih Taman Bandung - Utama, kuota 2,
serta batas pendaftaran 30 Desember 2026 pukul 18.00. Snapshot sebelum create
berjumlah satu kegiatan telah disimpan. ID draft utama yang baru akan dipakai
pada alur publikasi/pendaftaran berikutnya; draft tambahan tidak dihapus.

TC-ACT-06 kini dilaporkan **Lulus**. Draft utama memiliki **ID 2** dan seluruh
data sesuai rencana, termasuk kuota 2 dan batas pendaftaran 30 Desember pukul
18.00. SELECT read-only serta perbandingan snapshot membuktikan satu kegiatan
baru ditambahkan; fixture ID 1 tetap sama. Snapshot sesudah create tersimpan
secara privat. TC-ACT-07 juga dilaporkan **Lulus**; pemeriksaan read-only
memastikan kedua draft tetap sama dengan snapshot sesudah create dan tidak
ada kegiatan tambahan. TC-ACT-08 dilaporkan **Lulus**: Organizer lain tidak
dapat membaca draft pemilik melalui daftar maupun detail langsung. Perbandingan
read-only memastikan kedua draft tetap sama dengan snapshot sesudah create.
TC-ACT-09 juga dilaporkan **Lulus**: Volunteer tidak melihat draft utama di
katalog dan detail umum tidak menampilkan isinya atau tombol pendaftaran.
Pemeriksaan read-only memastikan kedua draft tetap sama. Batch 4 selesai dengan
sembilan kasus Lulus berdasarkan laporan pengguna, dengan batas bukti tiap kasus.

- [x] Test case batch 4, data kegiatan, dan snapshot awal kosong disiapkan.
- [x] Pengguna menandai TC-ACT-01 sebagai Lulus; laporan UI dicatat dan jumlah kegiatan diperiksa read-only.
- [x] Pengguna menandai TC-ACT-02 sebagai Lulus; laporan UI dicatat dan jumlah kegiatan diperiksa read-only.
- [x] Pengguna menandai TC-ACT-03 sebagai Lulus; laporan UI dicatat dan jumlah kegiatan diperiksa read-only.
- [x] Pengguna menandai TC-ACT-04 sebagai Lulus; laporan UI dicatat dan jumlah kegiatan diperiksa read-only.
- [x] TC-ACT-05 difinalisasi berdasarkan laporan pengecekan ulang; perbedaan kondisi awal dan fixture tambahan dicatat.
- [x] Pengguna menandai TC-ACT-06 sebagai Lulus; laporan UI dicatat dan data/ID/pemilik/jumlah kegiatan diverifikasi read-only.
- [x] Pengguna menandai TC-ACT-07 sebagai Lulus; laporan UI dicatat dan data dibandingkan read-only dengan snapshot sesudah create.
- [x] Pengguna menandai TC-ACT-08 sebagai Lulus; pembatasan kepemilikan dilaporkan sesuai dan kedua draft tetap sama pada pemeriksaan read-only.
- [x] Pengguna menandai TC-ACT-09 sebagai Lulus; pembatasan draft dari Volunteer dilaporkan sesuai dan kedua draft tetap sama pada pemeriksaan read-only.

### Batch 5 — Pengajuan dan persetujuan publikasi

Delapan kasus TC-PUB-01 sampai TC-PUB-08 telah disiapkan di lembar test case.
Alurnya memakai kegiatan utama ID 2: Organizer mengajukan, status pending
bertahan dan tetap tersembunyi dari Volunteer, Admin meninjau dan menyetujui,
lalu Volunteer dan pemilik melihat hasilnya. Fixture ID 1 tetap belum diajukan.
TC-PUB-01 dilaporkan **Lulus**. Pemeriksaan read-only memverifikasi kegiatan
utama pending/draft, versi publikasi 1 dan waktu pengajuan terisi, tanpa
reviewer atau keputusan. Seluruh kolom lain dan fixture ID 1 tetap sama;
jumlah kegiatan 2 dan pendaftaran 0. Snapshot privat sesudah pengajuan disimpan
sebagai activities-after-publication-submit.json. TC-PUB-02 juga dilaporkan
**Lulus**: status pengajuan bertahan setelah muat ulang detail dan daftar.
Perbandingan read-only memastikan kedua kegiatan, metadata pengajuan serta
jumlah pendaftaran sama dengan snapshot tersebut, unchangedFromSubmission=true.
TC-PUB-03 juga dilaporkan **Lulus**: kegiatan pending tidak terlihat di katalog
Volunteer dan detail umum tidak menampilkan isi atau tombol pendaftaran.
Perbandingan read-only memastikan data/metadata pengajuan tetap sama,
unchangedFromSubmission=true; jumlah kegiatan 2 dan pendaftaran 0.
TC-PUB-04 juga dilaporkan **Lulus**: navigasi Publikasi, antrean pending dan
detail peninjauan Admin sesuai, tanpa mengambil keputusan. Perbandingan
read-only memastikan data/metadata pengajuan tetap sama dengan snapshot,
unchangedFromSubmission=true; jumlah kegiatan 2 dan pendaftaran 0.
TC-PUB-05 juga dilaporkan **Lulus**: persetujuan oleh Admin berhasil dan kegiatan
utama keluar dari antrean pending. Pemeriksaan read-only memverifikasi ID 2
approved/active, versi publikasi 2, reviewer akun ujiadmin01 dan waktu keputusan
terisi, tanpa alasan penolakan. Waktu pengajuan/data kegiatan lain dan fixture
ID 1 tetap sama; jumlah kegiatan 2 dan pendaftaran 0. Snapshot privat keputusan
tersimpan sebagai activities-after-publication-approval.json, approvalVerified=true.
TC-PUB-06 juga dilaporkan **Lulus**: hasil persetujuan, peninjau/waktu keputusan
dan ketiadaan kegiatan utama di antrean pending bertahan setelah muat ulang.
Perbandingan read-only memastikan kedua kegiatan dan metadata keputusan tetap
sama dengan snapshot persetujuan, unchangedFromApproval=true; pendaftaran 0.
TC-PUB-07 juga dilaporkan **Lulus**: kegiatan disetujui tampil sekali untuk
Volunteer, detail sesuai, kuota tersedia 2 dari 2 dan tombol daftar tersedia;
draft tambahan tetap tersembunyi. Perbandingan read-only memastikan data dan
metadata keputusan tetap sama, unchangedFromApproval=true; pendaftaran 0.
TC-PUB-08 juga dilaporkan **Lulus**: pemilik melihat Publikasi Disetujui dan
Status Aktif, data sesuai, ubah/hapus dikunci serta pengajuan ulang tidak tersedia.
Perbandingan read-only memastikan kedua kegiatan/metadata keputusan tetap sama,
unchangedFromApproval=true; pendaftaran 0. Batch 5 selesai dengan delapan kasus
Lulus berdasarkan laporan pengguna, disertai bukti read-only sesuai tiap kasus.
Penolakan publikasi dan batas akses/versi/replay akan
memerlukan kasus lanjutan. Tidak ada mutasi database dari penyusunan kasus
atau pemeriksaan read-only ini.

- [x] Kasus batch 5 disusun sesuai panduan dan kode publikasi saat ini.
- [x] Pengguna menandai TC-PUB-01 sebagai Lulus; status, versi/waktu pengajuan dan keutuhan data diverifikasi read-only.
- [x] Pengguna menandai TC-PUB-02 sebagai Lulus; laporan UI dicatat dan data/metadata pengajuan dibandingkan read-only dengan snapshot setelah pengajuan.
- [x] Pengguna menandai TC-PUB-03 sebagai Lulus; pembatasan pending dari Volunteer dilaporkan sesuai dan data tetap sama pada pemeriksaan read-only.
- [x] Pengguna menandai TC-PUB-04 sebagai Lulus; navigasi/antrean/detail dilaporkan sesuai dan pembacaan tidak mengubah pengajuan pada pemeriksaan read-only.
- [x] Pengguna menandai TC-PUB-05 sebagai Lulus; transisi approved/active, pencatat/waktu keputusan dan keutuhan data diverifikasi read-only, lalu snapshot keputusan disimpan.
- [x] Pengguna menandai TC-PUB-06 sebagai Lulus; ketahanan keputusan dilaporkan sesuai dan data/metadata keputusan tetap sama pada pemeriksaan read-only.
- [x] Pengguna menandai TC-PUB-07 sebagai Lulus; katalog/detail Volunteer dilaporkan sesuai dan data tetap sama tanpa pendaftaran pada pemeriksaan read-only.
- [x] Pengguna menandai TC-PUB-08 sebagai Lulus; hasil pada detail pemilik dilaporkan sesuai dan data/keputusan tetap sama pada pemeriksaan read-only.

### Batch 6 — Pendaftaran kegiatan dan pencadangan kuota

Enam kasus TC-REG-01 sampai TC-REG-06 disiapkan pada lembar test case: pembatasan
UI Organizer, penolakan Volunteer tanpa profil, pengajuan valid dan ketahanan
status, pengisian slot terakhir serta keadaan penuh bagi Volunteer ketiga.
Kegiatan utama ID 2 tetap approved/active dengan kuota 2 dan pendaftaran 0 pada
awal batch. Akun ujiprofil01 aktif tanpa profil; ujivol01/ujivol02 aktif dan
memiliki profil bawaan, diperiksa read-only. TC-REG-01 dilaporkan **Lulus**:
Organizer melihat pembatasan pendaftaran dan tidak ditawarkan tombol daftar.
Perbandingan read-only memastikan kedua kegiatan/metadata keputusan tetap sama,
unchangedFromApproval=true; pendaftaran tetap 0. TC-REG-02 juga dilaporkan
**Lulus**: pendaftaran tanpa profil ditolak dengan pesan dan tautan melengkapi
profil yang sesuai. Pemeriksaan read-only memastikan ujiprofil01 masih tanpa
profil, pendaftaran tetap 0 serta kedua kegiatan/metadata keputusan tetap sama.
Prasyarat TC-REG-03 diperiksa read-only:
ujidaftar01 Volunteer aktif dan profil valid tetap sama dengan snapshot batch 3,
profileUnchangedFromBaseline=true.
TC-REG-03 kemudian dilaporkan **Lulus**: pengajuan ujidaftar01 berhasil dan
kuota tersedia menjadi 1 dari 2. Pemeriksaan read-only memverifikasi tepat satu
pengajuan ID 1 pada kegiatan ID 2 milik user_id=8, pending, versi peninjauan 0,
tanpa keputusan dan kehadiran unmarked; satu slot tersisa. Kedua kegiatan serta
metadata publikasi tetap sama. Snapshot privat activities-after-first-registration.json
disimpan dengan firstRegistrationVerified=true. TC-REG-04 juga dilaporkan
**Lulus**: status/kuota bertahan setelah refresh dan navigasi katalog/detail,
serta tombol tidak dapat mengirim ulang. Perbandingan read-only memastikan
pendaftaran tetap satu dan data sama dengan snapshot pengajuan pertama,
unchangedFromFirstRegistration=true. TC-REG-05 juga dilaporkan **Lulus**:
ujivol01 mengisi slot terakhir dan kuota tersedia menjadi 0 dari 2. Pemeriksaan
read-only memverifikasi pengajuan baru ID 2 milik user_id=4, pending tanpa
keputusan dan kehadiran unmarked; pengajuan pertama tetap sama. Tepat dua pending
memakai kuota 2, sisa slot 0; kedua kegiatan/metadata publikasi tidak berubah.
Snapshot privat activities-after-full-registration.json disimpan dengan
fullRegistrationVerified=true. TC-REG-06 juga dilaporkan **Lulus**: ujivol02
melihat kondisi penuh tanpa dapat mengajukan atau ditampilkan seolah terdaftar.
Perbandingan read-only memastikan tepat dua pengajuan dan data kedua kegiatan
tetap sama, unchangedFromFullRegistration=true; tidak ada pengajuan ketiga.
Batch 6 selesai dengan enam kasus Lulus berdasarkan laporan pengguna dan
pemeriksaan read-only sesuai catatan tiap kasus.
Pengujian ini tidak memutasi database lewat alat; pendaftaran akan dilakukan
pengguna melalui aplikasi sesuai langkah. Jangan memakai perbandingan jumlah
pendaftaran dengan snapshot persetujuan sebagai pemeriksaan kesamaan sesudah
pengajuan valid; gunakan snapshot pengajuan peserta yang baru.

- [x] Kasus batch 6 dan prasyarat akun disiapkan sesuai kode/panduan pendaftaran.
- [x] Pengguna menandai TC-REG-01 sebagai Lulus; pembatasan UI dilaporkan sesuai dan belum ada pendaftaran pada pemeriksaan read-only.
- [x] Pengguna menandai TC-REG-02 sebagai Lulus; penolakan tanpa profil dilaporkan sesuai, profil masih kosong dan tidak ada pendaftaran pada pemeriksaan read-only.
- [x] Pengguna menandai TC-REG-03 sebagai Lulus; pengajuan pending tunggal, identitas pengaju, sisa slot dan keutuhan kegiatan diverifikasi read-only, lalu snapshot peserta disimpan.
- [x] Pengguna menandai TC-REG-04 sebagai Lulus; persistensi dan pencegahan pengiriman ulang pada UI dilaporkan sesuai, pengajuan tetap satu dan data tidak berubah pada pemeriksaan read-only.
- [x] Pengguna menandai TC-REG-05 sebagai Lulus; dua pending, identitas pengaju, sisa slot 0 dan keutuhan data diverifikasi read-only, lalu snapshot kondisi penuh disimpan.
- [x] Pengguna menandai TC-REG-06 sebagai Lulus; kondisi penuh dilaporkan sesuai dan tidak ada pengajuan ketiga pada pemeriksaan read-only.

### Batch 7 — Daftar pendaftar dan keputusan Organizer

Sembilan kasus TC-REV-01 sampai TC-REV-09 disusun sesuai panduan dan kode.
Kegiatan utama ID 2 masih approved/active dan belum mulai; dua pengajuan pending
milik ujidaftar01 (registration_id=1) dan ujivol01 (registration_id=2) memakai
seluruh kuota 2. Alur berikutnya memeriksa daftar/detail pemilik, pembatasan GET
Organizer lain, alasan wajib, penerimaan tanpa slot ganda, penolakan dengan
pelepasan slot, persistensi/filter, status Volunteer dan pengisian slot kembali
oleh ujivol02. TC-REV-01 dilaporkan **Lulus**: daftar/detail pemilik, ringkasan
dua pending, profil terbatas dan tombol keputusan sesuai; field privat tidak
ditampilkan menurut laporan pengguna. Perbandingan read-only memastikan data
kedua kegiatan dan dua pengajuan tetap sama, unchangedFromFullRegistration=true,
tanpa keputusan. TC-REV-02 juga dilaporkan **Lulus**: akses daftar/detail
melalui Organizer lain ditolak tanpa menampilkan pendaftar atau formulir keputusan.
Perbandingan read-only memastikan kedua kegiatan dan dua pengajuan tetap sama,
unchangedFromFullRegistration=true. TC-REV-03 juga dilaporkan **Lulus**:
penolakan tanpa alasan ditahan dengan pesan dan fokus kolom yang sesuai,
status tetap Menunggu verifikasi dan kuota 0 dari 2. Perbandingan read-only
memastikan kedua pengajuan/kegiatan tetap sama dengan snapshot kondisi penuh,
unchangedFromFullRegistration=true; belum ada keputusan. TC-REV-04 kini
**Menunggu klarifikasi**: pengguna menandai Lulus, tetapi pemeriksaan read-only
menemukan ujivol01 (pengajuan ID 2) accepted oleh ujiperan01, versi 1, dan
ujidaftar01 (ID 1, target rencana) tetap pending versi 0. Kedua kehadiran masih
unmarked, sertifikat 0; pending+accepted tetap memakai dua slot sehingga tersedia
0 dari 2. Validasi snapshot penerimaan target rencana berhenti tanpa menyimpan
snapshot terverifikasi. Kondisi aktual disimpan sebagai activities-rev04-observed.json.
Pengguna kemudian menjelaskan tombol target belum ditekan dan kini sudah
ditekan. Pemeriksaan read-only berikutnya memverifikasi ujidaftar01 kini accepted
oleh ujiperan01, versi 1, waktu keputusan terisi; ujivol01 tetap accepted dengan
metadata sama seperti observasi pertama. Kuota tetap 0 dari 2, kehadiran keduanya
unmarked, sertifikat 0. Snapshot activities-after-both-acceptances.json disimpan,
bothAcceptancesVerified=true. TC-REV-04 menjadi **Dalam pengujian**, menunggu
konfirmasi tampilan sesudah tindakan terbaru. Asal penerimaan ujivol01 belum
dijelaskan dan tidak disimpulkan sebagai bug.
Rencana lanjutan disesuaikan: TC-REV-06/08 memeriksa kedua accepted pada kegiatan
utama; TC-REV-05/07/09 dipindah ke kegiatan tambahan ID 1 setelah publikasi dan
pengajuan baru ujivol02. Ketiga kasus itu **Terhambat** karena prasyarat belum
tersedia; bukan kegagalan fitur. Kegiatan tambahan masih draft dan belum diubah.
Tidak ada perubahan database oleh alat untuk menyamakan kondisi dengan rencana.
Tidak ada mutasi database dari
penyusunan kasus ini. Keputusan mengubah snapshot peserta yang diharapkan;
simpan snapshot baru setelah keputusan untuk kasus pembacaan berikutnya.

- [x] Kasus batch 7 disiapkan berdasarkan aturan pendaftaran dan kode peninjauan.
- [x] Pengguna menandai TC-REV-01 sebagai Lulus; daftar/detail dan ringkasan dilaporkan sesuai serta pengajuan/kegiatan tetap sama pada pemeriksaan read-only.
- [x] Pengguna menandai TC-REV-02 sebagai Lulus; pembatasan GET lintas pemilik dilaporkan sesuai dan data tidak berubah pada pemeriksaan read-only.
- [x] Pengguna menandai TC-REV-03 sebagai Lulus; validasi alasan dilaporkan sesuai dan tidak ada keputusan/perubahan data pada pemeriksaan read-only.
- [ ] Finalisasi TC-REV-04: target ujidaftar01 kini accepted menurut database; konfirmasi tampilan sesudah tombol benar-benar ditekan.
- [ ] Setelah pemeriksaan kegiatan utama, siapkan publikasi/pengajuan kegiatan tambahan ID 1 untuk skenario penolakan dan pelepasan slot; pertahankan kedua keputusan final pada ID 2.

### Jeda pengujian — 24 Desember 2026

Pengguna meminta menjeda testing untuk mengubah kode. Pemanduan kasus dihentikan
pada finalisasi TC-REV-04 (Dalam pengujian), bukan diluluskan otomatis.
Pemeriksaan read-only saat jeda memastikan database manual
volunova_manual_20261224_e3dbea61 berisi dua pengajuan kegiatan utama ID 2,
keduanya accepted: ujidaftar01 dan ujivol01; kuota tersedia 0 dari 2, kehadiran
unmarked, sertifikat 0. Snapshot activities-after-both-acceptances.json dan
observasi sebelumnya tetap dipertahankan. Fixture tambahan ID 1 masih draft.

Untuk menghentikan server, pengguna menekan Ctrl+C pada terminal yang menjalankan
scripts/start-manual-testing.ps1 dan menunggu prompt kembali. Tidak perlu
menghapus database, menjalankan ulang penyiapan fixture, atau mematikan MySQL
untuk menjeda server ini. Pengguna kemudian mengonfirmasi Ctrl+C sudah ditekan.
Pemeriksaan Get-NetTCPConnection sesudah konfirmasi tidak menemukan listener
pada port 8001; server manual tidak lagi menerima koneksi di port tersebut.

Untuk menjalankan kembali server yang sama dari root proyek:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start-manual-testing.ps1
```

Saat pengguna meminta melanjutkan testing, periksa dampak perubahan kode/skema
dan waktu kegiatan/deadline terlebih dahulu. Hasil pengujian sebelumnya tetap
catatan versi lama; uji ulang bagian yang terpengaruh sebelum menyatakan versi
baru lulus. Jika jadwal sudah lewat, siapkan penyesuaian fixture terkontrol dan
catat rencananya sebelum melanjutkan kasus yang bergantung pada waktu.

Perubahan kode pertama selama jeda: label Beranda ditampilkan di bawah logo
sidebar untuk Volunteer, Organizer dan Admin. Suite otomatis sidebar di database
unik terpisah lulus 17 kelompok/31 halaman-keadaan; sintaks PHP/JS lulus dan
screenshot mobile diperiksa. Ini verifikasi perubahan navigasi, bukan kelanjutan
atau kelulusan tambahan pada pengujian manual. Lihat catatan 24 Desember pada
UI-AUDIT.md untuk cakupan dan batasnya.

Perubahan kode berikutnya selama jeda: pengguna meminta penghapusan Rekomendasi
Kegiatan. Menu/kartu beranda dan seluruh kode/endpoint khusus dihapus; kategori
dan filter tetap tersedia, tanpa migrasi. Lingkup FR-12/LP-07 dikeluarkan dari
pengujian aktif, tanpa mengubah hasil manual lama. Suite otomatis categories
lulus 8 kelompok dan sidebar 17 kelompok/30 halaman-keadaan pada database unik
terpisah. Pengujian manual tetap dijeda pada TC-REV-04.

Perubahan besar berikutnya: Notifikasi, identitas akun kanan atas dan foto
profil untuk ketiga peran, sesuai pilihan pengguna. Sidebar/Beranda tetap;
notifikasi hanya dalam aplikasi dan foto JPG/PNG/WebP maksimal 2 MB. Rincian
tersedia di NOTIFIKASI-FOTO-PROFIL.md. Migrasi 013 menambah dua tabel pada DB
utama dan DB manual, masing-masing sesudah backup SQL, uji restore ke database
sementara dan verifikasi hash/count sembilan tabel lama tetap sama. Tidak ada
notifikasi historis buatan, reset profil, atau perubahan kedua keputusan accepted
yang sudah tersimpan pada kegiatan manual ID 2. Snapshot/akun lama dipertahankan.
Cadangan manual sebelum migrasi berada di
tmp/backups/notifications-photos-20261224-214047-3996fea3/.

Suite otomatis baru notifications lulus 8 kelompok; LP-21/22 tetap **Belum diuji
manual**. Pengujian manual masih dijeda pada TC-REV-04. Saat dilanjutkan, uji
ulang bagian akun/navigasi yang berubah dan susun kasus manual LP-21/22 sebelum
menyatakan fitur baru diterima pengguna. Server manual tidak dinyalakan oleh
penyiapan/migrasi ini.
