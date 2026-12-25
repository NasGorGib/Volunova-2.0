# Test Case Manual Volunova

**Status sesi: dijeda atas permintaan pengguna pada 24 Desember 2026 untuk
perubahan kode.** Titik lanjut: finalisasi tampilan TC-REV-04, masih Dalam
pengujian. Data terakhir diperiksa read-only: dua pengajuan kegiatan utama ID 2
sama-sama accepted (ujidaftar01 dan ujivol01), kuota tersedia 0 dari 2,
kehadiran unmarked, sertifikat 0. Tidak ada reset data atau perubahan status
test case menjadi Lulus akibat jeda. Pengguna mengonfirmasi Ctrl+C pada terminal
launcher; pemeriksaan Get-NetTCPConnection sesudahnya tidak menemukan listener
pada port 8001, sehingga server manual tidak lagi menerima koneksi di port tersebut.
Saat melanjutkan, periksa perubahan kode/skema dan jadwal/deadline; hasil lama
tetap bukti untuk versi yang diuji sebelumnya dan tidak otomatis berlaku bagi
kode sesudah perubahan. Lihat checkpoint pada PERSIAPAN-PENGUJIAN.md.

Revisi berikutnya selama jeda: Rekomendasi Kegiatan (FR-12/LP-07) dihapus atas
permintaan pengguna 24 Desember 2026. Navigasi Volunteer saat ini Beranda,
Profil, Riwayat, Keluar; kategori/filter tetap tersedia. Catatan hasil lama
yang menyebut menu Rekomendasi merupakan bukti versi sebelum penghapusan,
bukan perilaku yang diharapkan pada versi terbaru. Tidak ada kelulusan manual
tambahan akibat perubahan lingkup ini.

Perubahan besar selanjutnya pada tanggal yang sama menambahkan notifikasi,
header identitas akun statis dan foto profil untuk ketiga peran. LP-21/22 ada
pada rencana terbaru; kasus manualnya belum disusun/dijalankan. Migrasi 013
sudah diterapkan ke database manual setelah backup dan uji restore, dengan
hash/count sembilan tabel lama sama. Dua tabel baru awalnya kosong; keputusan
peserta dan hasil manual lama tidak diubah. Tetap lanjutkan dari konfirmasi
TC-REV-04 setelah pengguna meminta melanjutkan, disertai regresi akun/navigasi.

## Lingkungan dan pencatatan

- Acuan lingkup: [Persiapan Pengujian](PERSIAPAN-PENGUJIAN.md).
- Alamat pengujian: `http://127.0.0.1:8001/`. Jika launcher memakai port lain,
  ganti port pada seluruh alamat di dokumen ini.
- Database: `volunova_manual_20261224_e3dbea61`.
- Akun dan kata sandi: [berkas akun dummy privat](../tmp/testing-preparation/manual-20261224_e3dbea61/AKUN-UJI.md).
- Tanggal pelaksanaan, browser/versi, dan nama penguji: diisi saat pelaksanaan.
- Status awal: seluruh test case **Belum diuji**. Pemeriksaan lingkungan dan
  penyiapan fixture tidak menjadi bukti kelulusan test case di bawah.

Dokumen ini memuat pengujian akun dasar, pemilihan peran, profil, pembuatan
draft kegiatan, alur pengajuan dan persetujuan publikasi, pendaftaran kegiatan,
serta peninjauan pendaftar oleh Organizer. Penolakan publikasi, kehadiran,
sertifikat, manajemen akun, dan monitoring akan dirinci
pada batch berikutnya. Kasus yang sudah disusun
belum mewakili seluruh cakupan LP-01 sampai LP-20.

Gunakan status **Lulus** jika seluruh hasil yang diharapkan pada kasus tersebut
teramati; **Gagal** jika ada perbedaan perilaku; **Terhambat** jika prasyarat
belum tersedia; dan **Belum diuji** jika kasus belum dijalankan. Catat sumber
bukti sebagai laporan pengguna, screenshot, atau hasil alat, sesuai kenyataannya.
Hasil dari laporan pengguna tidak disebut sebagai pengujian otomatis.

Gunakan **Menunggu klarifikasi** jika hasil yang dilaporkan dan keadaan data
belum dapat disimpulkan karena urutan tindakan belum jelas. Catat keduanya
sebelum menentukan hasil akhir atau melanjutkan kasus yang bergantung padanya.
Gunakan **Dalam pengujian** jika langkah sudah dilakukan atau sebagian bukti
tersedia, tetapi seluruh hasil yang diharapkan belum dikonfirmasi.

## Batch 1 — Akun dan akses dasar

Prasyarat umum: server manual berjalan, JavaScript aktif, dan akun dummy masih
dalam kondisi awalnya. Kecuali kasus logout, mulai setiap kasus dari keadaan
belum login pada browser pengujian; logout akun sebelumnya terlebih dahulu.
Pertahankan sesi Admin sesudah TC-AUTH-01 untuk menjalankan TC-AUTH-02.

| ID | Lingkup | Skenario dan data | Langkah pokok | Hasil yang diharapkan |
| --- | --- | --- | --- | --- |
| TC-AUTH-01 | LP-02 | Login Admin, `ujiadmin01`, kata sandi dummy yang benar | Isi formulir Masuk dan kirim. | Berpindah ke `admin.php`; judul Dashboard Admin, sapaan `ujiadmin01`, serta navigasi Dashboard/Publikasi/Pengguna/Monitoring/Keluar terlihat. Tidak muncul pesan kegagalan login atau server. |
| TC-AUTH-02 | LP-04 | Logout Admin dari sesi TC-AUTH-01 | Tekan Keluar pada sidebar. | Berpindah ke halaman login dan sesi Admin berakhir; perlindungan akses sesudahnya diperiksa pada TC-AUTH-03. |
| TC-AUTH-03 | LP-04 | Guest mencoba halaman Admin | Setelah logout, ketik alamat `/admin.php` secara langsung di browser. | Dialihkan ke login; data Dashboard Admin tidak ditampilkan sebagai respons baru kepada Guest. |
| TC-AUTH-04 | LP-02 | Login dengan kata sandi salah | Gunakan `ujiadmin01` dengan kata sandi dummy salah `SalahUji!2026`, lalu tekan Masuk. | Pesan username/email atau kata sandi salah tampil; tetap pada halaman login dan tidak memperoleh sesi Admin. |
| TC-AUTH-05 | LP-02 | Formulir login kosong | Kosongkan kedua kolom lalu tekan Masuk. | Kolom wajib ditandai dengan pesan yang dapat dibaca; fokus menuju kolom pertama yang tidak valid; tidak masuk aplikasi. |
| TC-AUTH-06 | LP-02 | Login Organizer, `ujiorg01` | Masuk dengan kata sandi dummy yang benar. | Berpindah ke beranda dengan navigasi Organizer; bukan Dashboard Admin. |
| TC-AUTH-07 | LP-02 | Login Volunteer, `ujivol01` | Masuk dengan kata sandi dummy yang benar. | Berpindah ke beranda dengan navigasi Volunteer; bukan Dashboard Admin. |
| TC-AUTH-08 | LP-02 | Login akun belum memilih peran, `ujiperan01` | Masuk dengan kata sandi dummy yang benar. | Membuka `peran.php`, menampilkan pilihan Volunteer/Organizer dan Keluar; Admin tidak menjadi pilihan publik. Pemilihan peran belum dilakukan dalam kasus ini. |
| TC-AUTH-09 | LP-01 | Registrasi akun baru `ujidaftar01`, email `ujidaftar01@example.test` | Pastikan username/email belum digunakan; isi registrasi dengan kata sandi dummy dan konfirmasi yang sama, lalu kirim. | Registrasi berhasil dan diarahkan ke login. Akun belum otomatis menjadi Admin/Organizer/Volunteer. Pemilihan peran diuji tersendiri sesudah login. |
| TC-AUTH-10 | LP-01 | Registrasi memakai username/email yang sudah digunakan | Sesudah TC-AUTH-09, kirim ulang registrasi menggunakan data akun tersebut dan isian lain yang valid. | Pendaftaran ditolak dengan pesan akun sudah terdaftar; tidak membuat akun duplikat. |

Untuk mengulang TC-AUTH-09, pilih username/email baru dan catat data yang
digunakan; jangan menganggap penolakan duplikat pada pengulangan sebagai
kegagalan registrasi akun baru. Pemilihan peran tetap, validasi registrasi lain,
profil, dan batas akses lintas peran memerlukan test case lanjutan.

## Kasus yang dijalankan pertama — TC-AUTH-01

Tujuan: membuktikan akun Admin dummy dapat login dan mencapai Dashboard Admin.

1. Buka `http://127.0.0.1:8001/volunova-login.html`.
2. Isi **Username atau email** dengan `ujiadmin01`.
3. Isi **Kata sandi** dari berkas akun dummy privat.
4. Tekan **Masuk** satu kali dan amati perpindahan halaman.
5. Cocokkan hasil dengan semua poin berikut:
   - Alamat berubah ke `http://127.0.0.1:8001/admin.php`.
   - Judul **Dashboard Admin** tampil dan sapaan menyebut `ujiadmin01`.
   - Navigasi **Dashboard**, **Publikasi**, **Pengguna**, **Monitoring**, dan
     **Keluar** terlihat. Pada layar kecil, navigasi dapat tampil di bilah bawah.
   - Tidak ada pesan kegagalan login, kegagalan memuat dashboard, atau error PHP.
6. Catat hasil aktual, status, browser/versi, tanggal, dan bukti. Jika ada
   perbedaan, catat yang benar-benar muncul sebelum mencoba kasus berikutnya.

Pada data awal, kegiatan dan pengajuan publikasi masih kosong. Angka nol atau
pesan belum ada pengajuan bukan kegagalan kasus login selama halaman tampil
dengan benar. Kasus ini tidak membuktikan seluruh menu Admin berfungsi;
fungsi masing-masing menu diuji tersendiri.

Kondisi akhir jika berhasil: Admin masih login, siap untuk TC-AUTH-02.

## Lembar hasil batch 1

Penguji: pengguna (nama belum dicatat). Browser/versi: belum diinformasikan.

| ID | Tanggal | Hasil aktual | Status | Bukti / ID temuan |
| --- | --- | --- | --- | --- |
| TC-AUTH-01 | 24 Desember 2026 | Pengguna mengonfirmasi hasil login Admin sesuai kriteria TC-AUTH-01. | Lulus | Konfirmasi pengguna di chat: "TC-AUTH-01: Lulus"; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-02 | 24 Desember 2026 | Pengguna menandai hasil Logout Admin sebagai Lulus, sesuai instruksi perpindahan ke formulir login. | Lulus | Penandaan pengguna pada teks "TC-AUTH-02: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-03 | 24 Desember 2026 | Pengguna menandai akses langsung admin.php setelah logout sebagai Lulus, sesuai kriteria pengalihan ke halaman login. | Lulus | Penandaan pengguna pada teks "TC-AUTH-03: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-04 | 24 Desember 2026 | Pengguna menandai login dengan kata sandi salah sebagai Lulus, sesuai kriteria pesan penolakan dan tetap pada halaman login. | Lulus | Penandaan pengguna pada teks "TC-AUTH-04: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-05 | 24 Desember 2026 | Pengguna menandai pengiriman formulir login kosong sebagai Lulus, sesuai kriteria pesan wajib isi, fokus pada kolom pertama, dan tetap pada halaman login. | Lulus | Penandaan pengguna pada teks "TC-AUTH-05: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-06 | 24 Desember 2026 | Pengguna menandai login Organizer sebagai Lulus, sesuai kriteria beranda dan navigasi Organizer tanpa pesan error. | Lulus | Penandaan pengguna pada teks "TC-AUTH-06: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-07 | 24 Desember 2026 | Pengguna menandai login Volunteer sebagai Lulus, sesuai kriteria beranda dan navigasi Volunteer tanpa pesan error. | Lulus | Penandaan pengguna pada teks "TC-AUTH-07: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-08 | 24 Desember 2026 | Pengguna menandai login akun belum memilih peran sebagai Lulus, sesuai kriteria halaman peran dengan pilihan Volunteer/Organizer dan Keluar, tanpa pilihan Admin. | Lulus | Penandaan pengguna pada teks "TC-AUTH-08: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-AUTH-09 | 24 Desember 2026 | Pengguna menandai registrasi ujidaftar01 sebagai Lulus sesuai pesan berhasil dan pengalihan ke login. Pemeriksaan database uji menemukan tepat satu akun dengan username/email tersebut, role NULL, dan status aktif. | Lulus | Penandaan "TC-AUTH-09: Lulus" di chat dan query SELECT read-only pada database manual; snapshot privat registration-duplicate-baseline.json. Browser/versi dan screenshot belum diberikan. |
| TC-AUTH-10 | 24 Desember 2026 | Pengguna menandai registrasi duplikat sebagai Lulus sesuai pesan penolakan dan tetap pada halaman registrasi. Query read-only mengonfirmasi akun ujidaftar01 tetap satu; ID, username, email, role, dan status sama dengan snapshot sebelum percobaan. | Lulus | Penandaan "TC-AUTH-10: Lulus" di chat dan perbandingan registration-duplicate-baseline.json dengan registration-duplicate-after.json pada folder run privat. Browser/versi dan screenshot belum diberikan. |

## Pencatatan temuan

Untuk setiap kegagalan, catat ID temuan, ID test case, langkah dan data untuk
mengulangnya, hasil yang diharapkan, hasil aktual, dampak, browser/versi, serta
bukti yang relevan. Screenshot tidak perlu menampilkan kata sandi. Setelah
perbaikan, simpan hasil uji ulang terpisah agar kegagalan awal tetap terlacak.

Ringkasan batch 1: 10 kasus Lulus berdasarkan laporan pengguna; tidak ada kasus
Belum diuji pada batch ini. Ini bukan hasil pengujian seluruh aplikasi.
TC-AUTH-01 sampai TC-AUTH-08 belum diverifikasi ulang melalui alat atau
screenshot pada sesi ini. TC-AUTH-03 hanya mencatat pemeriksaan halaman Admin
yang disebutkan, bukan seluruh URL privat atau seluruh aturan akses aplikasi.
TC-AUTH-08 mencatat tampilan pilihan peran, bukan penyimpanan atau ketetapan
peran. TC-AUTH-09 juga diperiksa melalui query SELECT read-only: terdapat satu
akun ujidaftar01 (ID 8), role NULL, status aktif. Interaksi UI TC-AUTH-09 tetap
berdasarkan laporan pengguna. Snapshot awal untuk pemeriksaan duplikat disimpan
di tmp/testing-preparation/manual-20261224_e3dbea61/registration-duplicate-baseline.json.
TC-AUTH-10 juga diperiksa melalui SELECT read-only dan dibandingkan dengan
snapshot tersebut; akun tetap satu dan identitas/perannya tidak berubah.
Kasus ini belum membuktikan penolakan username dan email secara terpisah;
variasi itu memerlukan kasus tambahan.

## Batch 2 — Pemilihan dan penyimpanan peran

Acuan: LP-02. Akun ujidaftar01 sudah terdaftar melalui UI dan masih memiliki
role NULL setelah batch 1. Akun ujiperan01 tetap dipertahankan tanpa peran untuk
menguji validasi dan pilihan Organizer. Pemilihan peran mengubah kondisi data
uji secara tetap; tidak dilakukan reset akun untuk mengulang kasus.

| ID | Prasyarat dan data | Langkah pokok | Hasil yang diharapkan |
| --- | --- | --- | --- |
| TC-ROLE-01 | Belum login; ujidaftar01 masih belum memilih peran | Login ujidaftar01, pilih Volunteer di peran.php, lalu tekan Simpan peran dan lanjutkan. | Menuju volunova-home.html dengan navigasi Volunteer: Profil, Riwayat, Rekomendasi, Keluar. Tidak muncul pesan gagal. Role akun di database menjadi volunteer; diperiksa read-only setelah laporan UI. |
| TC-ROLE-02 | TC-ROLE-01 selesai; ujidaftar01 sudah Volunteer | Logout lalu login lagi menggunakan akun yang sama. | Langsung membuka beranda Volunteer tanpa diminta memilih peran lagi. |
| TC-ROLE-03 | Ujidaftar01 sedang login sebagai Volunteer | Ketik alamat peran.php langsung pada browser. | Kembali ke beranda tanpa menampilkan pemilihan peran baru. Ini pemeriksaan UI; penolakan perubahan peran melalui POST tetap memerlukan pemeriksaan tersendiri. |
| TC-ROLE-04 | Belum login; ujiperan01 masih belum memilih peran | Login ujiperan01, biarkan kedua pilihan tidak dipilih, lalu tekan Simpan peran dan lanjutkan. | Pesan Pilih Volunteer atau Organizer untuk melanjutkan. tampil, tetap di halaman peran, dan akun belum mendapat peran. |
| TC-ROLE-05 | Ujiperan01 masih pada halaman peran dan belum memilih peran | Pilih Organizer lalu tekan Simpan peran dan lanjutkan. | Menuju beranda dengan navigasi Organizer: Profil, Kegiatan Saya, Keluar. Role akun di database menjadi organizer; diperiksa read-only setelah laporan UI. |

Batch 2 selesai. Pada akhir batch ini, ujidaftar01 memiliki peran Volunteer dan
ujiperan01 memiliki peran Organizer. Keduanya tidak direset ke kondisi tanpa peran.

| ID | Tanggal | Hasil aktual | Status | Bukti / ID temuan |
| --- | --- | --- | --- | --- |
| TC-ROLE-01 | 24 Desember 2026 | Pengguna menandai penyimpanan peran Volunteer sebagai Lulus sesuai perpindahan ke beranda dan navigasi Volunteer. SELECT read-only mengonfirmasi akun ujidaftar01 (ID 8) memiliki role volunteer dan status aktif. | Lulus | Penandaan "TC-ROLE-01: Lulus" di chat dan pemeriksaan database manual melalui check-registration-fixture.php; screenshot dan browser/versi belum diberikan. |
| TC-ROLE-02 | 24 Desember 2026 | Pengguna menandai login ulang sebagai Lulus: langsung menuju beranda Volunteer tanpa memilih peran lagi, dengan navigasi Volunteer dan tanpa pesan error. | Lulus | Penandaan "TC-ROLE-02: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-ROLE-03 | 24 Desember 2026 | Pengguna menandai akses langsung peran.php sebagai Lulus: kembali ke beranda Volunteer tanpa pilihan peran baru. | Lulus | Penandaan "TC-ROLE-03: Lulus" di chat; screenshot dan browser/versi belum diberikan. |
| TC-ROLE-04 | 24 Desember 2026 | Pengguna menandai pengiriman tanpa pilihan peran sebagai Lulus sesuai pesan wajib memilih dan tetap pada halaman peran. SELECT read-only memastikan ujiperan01 (ID 7) masih memiliki role NULL dan status aktif. | Lulus | Penandaan "TC-ROLE-04: Lulus" di chat dan pemeriksaan database manual melalui check-registration-fixture.php --username=ujiperan01; screenshot dan browser/versi belum diberikan. |
| TC-ROLE-05 | 24 Desember 2026 | Pengguna menandai penyimpanan peran Organizer sebagai Lulus sesuai perpindahan ke beranda dan navigasi Organizer. SELECT read-only mengonfirmasi ujiperan01 (ID 7) memiliki role organizer, status aktif, dan belum mempunyai profil. | Lulus | Penandaan "TC-ROLE-05: Lulus" di chat dan pemeriksaan database manual melalui check-registration-fixture.php --username=ujiperan01 --profile-summary; screenshot dan browser/versi belum diberikan. |

Ringkasan batch 2: 5 kasus Lulus berdasarkan laporan pengguna, dengan pemeriksaan
read-only database tambahan pada TC-ROLE-01, TC-ROLE-04, dan TC-ROLE-05. TC-ROLE-02
mencatat peran tetap digunakan setelah login ulang. TC-ROLE-03 memeriksa
pengalihan halaman pemilihan peran; penolakan perubahan peran melalui POST
belum diverifikasi oleh kasus manual ini.

## Batch 3 — Melengkapi dan mengubah profil

Acuan: LP-03. Pada awal batch, ujiperan01 sedang login sebagai Organizer dan
belum memiliki profil (diperiksa read-only). Ujidaftar01 adalah Volunteer baru
yang juga belum melengkapi profil. Semua data berikut adalah data dummy.

Data valid untuk Organizer ujiperan01:

| Kolom | Nilai |
| --- | --- |
| Nama lengkap | Organizer Uji Peran |
| NIM | 990000000007 |
| Universitas | Universitas Contoh |
| Jurusan | Informatika |
| Nomor telepon | 080000000007 |
| Domisili | Bandung |

Data valid untuk Volunteer ujidaftar01 pada TC-PROFILE-07/08: nama lengkap
Volunteer Uji Baru, NIM 990000000008, Universitas Contoh, jurusan Informatika,
nomor telepon 080000000008, dan domisili Bandung.

| ID | Prasyarat dan langkah pokok | Hasil yang diharapkan |
| --- | --- | --- |
| TC-PROFILE-01 | Ujiperan01 login sebagai Organizer tanpa profil. Buka Profil, kosongkan keenam kolom termasuk autofill browser, lalu tekan Simpan. | Pesan Data profil belum valid. Periksa kolom yang ditandai. tampil, keenam kolom menunjukkan pesan wajib diisi, fokus ke Nama lengkap, dan tetap pada formulir. Tidak ada profil yang tersimpan. |
| TC-PROFILE-02 | Isi semua kolom menggunakan data Organizer di atas, tetapi NIM diisi ABC123, lalu Simpan. | Pesan NIM harus berupa 8-15 angka. tampil; data tidak disimpan dan masukan lain tetap tersedia untuk diperbaiki. |
| TC-PROFILE-03 | Gunakan data Organizer dengan NIM yang benar, tetapi nomor telepon diisi 12345, lalu Simpan. | Pesan Nomor telepon harus diawali 08 dan terdiri dari 10-13 angka. tampil; data tidak disimpan. |
| TC-PROFILE-04 | Perbaiki nomor telepon dan gunakan seluruh data valid Organizer, lalu Simpan. | Profil berhasil disimpan, badge Profil lengkap tampil, enam nilai muncul pada tampilan informasi pribadi, dan data tersimpan pada akun ujiperan01. |
| TC-PROFILE-05 | Sesudah TC-PROFILE-04, muat ulang halaman Profil. | Keenam nilai dan badge Profil lengkap tetap tampil; username/email tetap milik ujiperan01. |
| TC-PROFILE-06 | Sesudah TC-PROFILE-05, tekan Ubah, ganti Domisili menjadi Jakarta, lalu tekan Batal. | Kembali ke tampilan profil dengan domisili Bandung; perubahan yang dibatalkan tidak tersimpan, termasuk setelah muat ulang. |
| TC-PROFILE-07 | Keluar dari Organizer, login ujidaftar01, lalu buka Profil. Isi data Volunteer di atas tetapi pakai NIM Organizer 990000000007, lalu Simpan. | Pesan NIM sudah dipakai akun lain. tampil; profil Volunteer tidak tersimpan dan profil Organizer tetap tidak berubah. |
| TC-PROFILE-08 | Perbaiki NIM Volunteer menjadi 990000000008, biarkan kolom lain sesuai data valid Volunteer, lalu Simpan dan muat ulang. | Profil Volunteer tersimpan dan tetap tampil sesudah muat ulang; badge Profil lengkap tampil, username/email milik ujidaftar01, dan profil Organizer tetap terpisah. |

Pada pemeriksaan awal, cukup simpan hasil aktual setiap kasus. Pemeriksaan
read-only database dilakukan setelah laporan pengguna ketika diperlukan untuk
membuktikan data tersimpan atau tetap tidak berubah. Pengaruh perubahan profil
terhadap verifikasi akun akan diuji setelah akun diberi verifikasi oleh Admin;
belum menjadi hasil dari batch ini. Pengujian tampering identitas akun juga
memerlukan kasus/skrip tersendiri.

Batch 3 selesai. Profil Volunteer ujidaftar01 tersimpan dengan NIM 990000000008,
terpisah dari profil Organizer ujiperan01 dengan NIM 990000000007.
Snapshot read-only profil sesudah penyimpanan disimpan dalam folder run privat
sebagai profile-ujiperan01-baseline.json untuk perbandingan muat ulang/Batal.

| ID | Tanggal | Hasil aktual | Status | Bukti / ID temuan |
| --- | --- | --- | --- | --- |
| TC-PROFILE-01 | 24 Desember 2026 | Pengguna menandai profil kosong sebagai Lulus sesuai pesan validasi, keenam pesan wajib isi, dan fokus Nama lengkap. SELECT read-only memastikan ujiperan01 belum memiliki baris profil setelah percobaan. | Lulus | Penandaan "TC-PROFILE-01: Lulus" di chat dan pemeriksaan database manual melalui check-registration-fixture.php --username=ujiperan01 --profile-summary; screenshot dan browser/versi belum diberikan. |
| TC-PROFILE-02 | 24 Desember 2026 | Pengguna menandai NIM tidak valid sebagai Lulus sesuai pesan format NIM, formulir tetap terbuka, dan isian lain tetap tersedia. SELECT read-only memastikan profil ujiperan01 belum tersimpan. | Lulus | Penandaan "TC-PROFILE-02: Lulus" di chat dan pemeriksaan database manual melalui check-registration-fixture.php --username=ujiperan01 --profile-summary; screenshot dan browser/versi belum diberikan. |
| TC-PROFILE-03 | 24 Desember 2026 | Pengguna melaporkan pesan penolakan nomor telepon tidak valid dan mengklarifikasi bahwa nomor kemudian diperbaiki serta disimpan lagi. Profil valid yang teramati merupakan keadaan setelah koreksi, bukan bukti bahwa 12345 tersimpan. | Lulus | Penandaan "TC-PROFILE-03: Lulus" dan klarifikasi urutan tindakan di chat. Query read-only sesudah koreksi tidak merekam keadaan database tepat ketika nilai tidak valid dicoba; validasi UI berdasarkan laporan pengguna. |
| TC-PROFILE-04 | 24 Desember 2026 | Pengguna menandai hasil penyimpanan profil valid sebagai Lulus: badge Profil lengkap dan enam nilai pada informasi pribadi sesuai. SELECT read-only memastikan seluruh nilai tersimpan pada akun ujiperan01. | Lulus | Penandaan "TC-PROFILE-04: Lulus", klarifikasi tindakan penyimpanan, dan snapshot read-only profile-ujiperan01-baseline.json pada folder run privat; screenshot dan browser/versi belum diberikan. |
| TC-PROFILE-05 | 24 Desember 2026 | Pengguna menandai muat ulang profil sebagai Lulus: enam nilai, badge Profil lengkap, serta identitas akun tetap sesuai. Query read-only mengonfirmasi data profil dan updated_at tidak berubah dari snapshot sesudah penyimpanan. | Lulus | Penandaan "TC-PROFILE-05: Lulus" di chat dan perbandingan read-only dengan profile-ujiperan01-baseline.json; hasil profileUnchangedFromBaseline=true. Screenshot dan browser/versi belum diberikan. |
| TC-PROFILE-06 | 24 Desember 2026 | Pengguna menandai pembatalan perubahan sebagai Lulus: setelah Batal dan muat ulang, domisili tetap Bandung dan profil lengkap. SELECT read-only mengonfirmasi seluruh profil serta updated_at sama dengan snapshot sebelum perubahan. | Lulus | Penandaan "TC-PROFILE-06: Lulus" di chat dan perbandingan read-only dengan profile-ujiperan01-baseline.json; hasil profileUnchangedFromBaseline=true. Screenshot dan browser/versi belum diberikan. |
| TC-PROFILE-07 | 24 Desember 2026 | Pengguna menandai NIM duplikat sebagai Lulus sesuai pesan NIM sudah dipakai akun lain dan formulir tetap terbuka. SELECT read-only memastikan ujidaftar01 belum mempunyai profil, sedangkan profil serta updated_at Organizer ujiperan01 tetap sama dengan snapshot. | Lulus | Penandaan "TC-PROFILE-07: Lulus" di chat; pemeriksaan read-only profil Volunteer dan perbandingan profil Organizer dengan profile-ujiperan01-baseline.json. Screenshot dan browser/versi belum diberikan. |
| TC-PROFILE-08 | 24 Desember 2026 | Pengguna menandai penyimpanan dan muat ulang profil Volunteer sebagai Lulus sesuai badge Profil lengkap, enam nilai, dan identitas ujidaftar01. SELECT read-only memastikan data Volunteer sesuai rencana dengan NIM unik 990000000008; profil Organizer tetap sama dengan snapshot sebelumnya. | Lulus | Penandaan "TC-PROFILE-08: Lulus" di chat, snapshot read-only profile-ujidaftar01-baseline.json, dan perbandingan profil Organizer dengan baseline. Screenshot dan browser/versi belum diberikan. |

Ringkasan batch 3: 8 kasus Lulus. Bukti dibedakan
antara laporan UI pengguna dan pembacaan database.

## Batch 4 — Tambah kegiatan, draft, dan batas pembacaan

Acuan utama: LP-11, dengan pemeriksaan kepemilikan dan pembacaan terkait LP-05.
Pada awal batch, SELECT read-only memastikan tabel activities pada database
manual masih kosong. Snapshot disimpan sebagai activities-before-batch4.json
dalam folder run privat. Organizer pemilik yang digunakan adalah ujiperan01
(ID 7); ujiorg02 dipakai untuk pemeriksaan akun Organizer lain.

Data kegiatan valid yang akan digunakan pada TC-ACT-03 sampai TC-ACT-06:

| Kolom | Nilai |
| --- | --- |
| Kategori | Lingkungan |
| Judul kegiatan | [UJI] Bersih Taman Bandung |
| Ringkasan | Membersihkan taman bersama relawan untuk pengujian Volunova. |
| Deskripsi lengkap | Kegiatan dummy untuk menguji alur draft, publikasi, pendaftaran, dan kehadiran. Tidak untuk kegiatan nyata. |
| Lokasi kegiatan | Taman Contoh, Bandung |
| Kuota peserta | 2 |
| Waktu mulai | 31 Desember 2026, 09.00 WIB |
| Waktu selesai | 31 Desember 2026, 12.00 WIB |
| Batas pendaftaran | 30 Desember 2026, 18.00 WIB |

Jadwal tersebut disiapkan pada 24 Desember 2026. Jika kasus baru dijalankan
sesudah jadwal tidak memenuhi syarat masa depan, pilih tanggal mulai tujuh
hari setelah tanggal pelaksanaan, selesai pada hari yang sama, dan batas
pendaftaran sehari sebelumnya; catat jadwal penggantinya. Semua nilai waktu
formulir ditafsirkan sebagai WIB. Pengujian kehadiran/sertifikat yang memerlukan
waktu berakhir akan memakai kondisi uji terpisah pada tahap terkait.

| ID | Prasyarat dan langkah pokok | Hasil yang diharapkan |
| --- | --- | --- |
| TC-ACT-01 | Keluar dari Volunteer, login ujiperan01 sebagai Organizer. Pada sidebar tekan Kegiatan Saya lalu Tambah Kegiatan. | Membuka tambah-kegiatan.php dengan judul Tambah Kegiatan, label Organizer: ujiperan01, penjelasan draft belum tampil untuk Volunteer, dan tombol Simpan sebagai draft. Navigasi Organizer serta Keluar tetap terlihat; tidak ada pesan kegagalan memuat halaman. |
| TC-ACT-02 | Pada formulir baru, kosongkan semua kolom wajib lalu tekan Simpan sebagai draft. | Muncul Data kegiatan belum valid. Periksa kolom yang ditandai.; kolom wajib ditandai, fokus ke kolom pertama yang tidak valid, dan tidak ada kegiatan tersimpan. Kategori, waktu selesai, dan batas pendaftaran adalah opsional. |
| TC-ACT-03 | Isi data kegiatan valid di atas, tetapi kuota diisi 0, lalu simpan. | Kuota ditolak karena minimal 1; tetap pada formulir dan kegiatan belum tersimpan. |
| TC-ACT-04 | Perbaiki kuota menjadi 2, tetapi waktu selesai diisi 31 Desember 2026 pukul 08.00, lebih awal dari mulai 09.00, lalu simpan. | Pesan Waktu selesai tidak boleh lebih awal dari waktu mulai. tampil; tidak ada kegiatan tersimpan. Jika jadwal diganti, pertahankan hubungan selesai lebih awal dari mulai pada kasus ini. |
| TC-ACT-05 | Perbaiki waktu selesai menjadi 12.00, tetapi batas pendaftaran diisi 31 Desember 2026 pukul 10.00, sesudah mulai 09.00, lalu simpan. | Batas pendaftaran ditolak karena melewati waktu mulai; pengiriman invalid tidak menambah kegiatan. Jika jadwal diganti, pertahankan hubungan batas pendaftaran sesudah mulai pada kasus ini. Perbedaan kondisi data saat pelaksanaan dijelaskan di catatan batch. |
| TC-ACT-06 | Buka formulir Tambah Kegiatan yang baru. Gunakan judul [UJI] Bersih Taman Bandung - Utama, kuota 2, batas pendaftaran 30 Desember 2026 pukul 18.00, dan kolom lain sesuai data valid batch, lalu Simpan sebagai draft. | Membuka kegiatan-saya.php?id=ID_BARU dengan data sesuai, Status Draft dan Publikasi Belum diajukan. SELECT read-only memeriksa tepat satu draft dengan judul utama, organizer_id=7, organizer=ujiperan01, status/publication_status=draft, dan jumlah total naik satu dari snapshot sebelum create. Catat ID baru untuk kasus berikutnya. |
| TC-ACT-07 | Sesudah TC-ACT-06, muat ulang detail lalu buka daftar Kegiatan Saya melalui tautan beranda atau Kembali ke Kegiatan Saya. | Data tetap sesuai dan draft utama tampil satu kali pada daftar. Fixture tambahan ID 1 juga tetap ada; tidak muncul kegiatan tambahan akibat muat ulang. Ini tidak menguji replay POST; pengiriman ulang request diuji tersendiri. |
| TC-ACT-08 | Keluar, login sebagai ujiorg02. Buka daftar Kegiatan Saya dari beranda lalu ketik kegiatan-saya.php?id=ID_BARU milik ujiperan01 secara langsung. | Kegiatan ujiperan01 tidak masuk daftar milik ujiorg02; detail menampilkan penolakan/tidak ditemukan tanpa isi draft akun lain. |
| TC-ACT-09 | Keluar dari Organizer lain, login ujidaftar01. Buka daftar kegiatan dan coba alamat detail umum volunova-kegiatan-detail.html?id=ID_BARU. | Draft tidak tampil pada katalog Volunteer dan detail umum tidak menampilkan isi draft. Kegiatan tidak berubah menjadi published/approved hanya karena dibuka. |

Publikasi dan perubahan/penghapusan kegiatan belum dinyatakan diuji oleh batch
ini. Draft utama dipertahankan untuk alur pengajuan publikasi berikutnya.

Catatan pelaksanaan: sebelum TC-ACT-05 difinalisasi, sudah terdapat draft ID 1
berjudul [UJI] Bersih Taman Bandung milik ujiperan01, kuota 1, mulai 31 Desember
2026 pukul 09.00, selesai pukul 12.00, dan batas pendaftaran 30 Desember pukul
10.00. Pengguna menjelaskan bahwa awalnya tanggal belum diubah, kemudian pada
pengecekan ulang muncul pesan batas pendaftaran tidak boleh melewati waktu mulai.
Laporan UI pengulangan tersebut menjadi dasar hasil TC-ACT-05. Draft ID 1
dipertahankan sebagai fixture tambahan; tidak dianggap sebagai pelaksanaan
terkontrol TC-ACT-06.

Penyesuaian TC-ACT-06 sebelum pelaksanaan: buka formulir baru dan gunakan judul
**[UJI] Bersih Taman Bandung - Utama**, kuota **2**, serta batas pendaftaran
**30 Desember 2026 pukul 18.00 WIB**. Kolom lain memakai data valid pada tabel.
Snapshot sebelum pembuatan baru tersimpan sebagai activities-before-valid-create.json
dengan jumlah kegiatan satu. Pengujian berikutnya memakai ID draft baru ini.
Jika berhasil, jumlah kegiatan menjadi dua (fixture tambahan dan draft utama);
keberadaan draft tambahan bukan duplikasi dari formulir TC-ACT-06.

Draft utama yang dibuat pada TC-ACT-06 adalah **ID 2**, judul
**[UJI] Bersih Taman Bandung - Utama**. Pemeriksaan read-only memastikan semua
kolom sesuai rencana, pemilik ujiperan01, status/publication_status=draft,
jumlah kegiatan naik dari satu menjadi dua, dan fixture tambahan ID 1 tidak
berubah. Snapshot sesudah create disimpan sebagai activities-after-valid-create.json
dalam folder run privat.

Batch 4 selesai berdasarkan laporan pengguna. Kasus berikutnya adalah
**TC-PUB-01** pada batch 5: pengajuan draft utama ID 2 oleh pemilik ujiperan01.

| ID | Tanggal | Hasil aktual | Status | Bukti / ID temuan |
| --- | --- | --- | --- | --- |
| TC-ACT-01 | 24 Desember 2026 | Pengguna menandai pembukaan formulir melalui submenu sebagai Lulus sesuai judul, label Organizer ujiperan01, penjelasan draft, tombol simpan, dan navigasi Organizer/Keluar. SELECT read-only memastikan kegiatan masih berjumlah nol setelah membuka formulir. | Lulus | Penandaan "TC-ACT-01: Lulus" di chat dan pemeriksaan database manual melalui check-manual-activities.php; screenshot dan browser/versi belum diberikan. |
| TC-ACT-02 | 24 Desember 2026 | Pengguna menandai formulir kegiatan kosong sebagai Lulus sesuai pesan validasi, keenam kolom wajib ditandai, fokus ke judul, dan formulir tetap terbuka. SELECT read-only memastikan kegiatan masih berjumlah nol setelah percobaan. | Lulus | Penandaan "TC-ACT-02: Lulus" di chat dan pemeriksaan database manual melalui check-manual-activities.php; screenshot dan browser/versi belum diberikan. |
| TC-ACT-03 | 24 Desember 2026 | Pengguna menandai kuota nol sebagai Lulus sesuai pesan kuota di luar rentang dan formulir tetap terbuka. SELECT read-only memastikan kegiatan masih berjumlah nol setelah percobaan. | Lulus | Penandaan "TC-ACT-03: Lulus" di chat dan pemeriksaan database manual melalui check-manual-activities.php; screenshot dan browser/versi belum diberikan. |
| TC-ACT-04 | 24 Desember 2026 | Pengguna menandai waktu selesai sebelum waktu mulai sebagai Lulus sesuai pesan penolakan dan formulir tetap terbuka. SELECT read-only memastikan kegiatan masih berjumlah nol setelah percobaan. | Lulus | Penandaan "TC-ACT-04: Lulus" di chat dan pemeriksaan database manual melalui check-manual-activities.php; screenshot dan browser/versi belum diberikan. |
| TC-ACT-05 | 24 Desember 2026 | Pengguna mengklarifikasi awalnya lupa mengubah tanggal, lalu pada pengecekan ulang muncul pesan Batas pendaftaran tidak boleh melewati waktu mulai. Validasi UI pengulangan dinyatakan sesuai. Draft ID 1 dengan batas valid sudah ada; pemeriksaan read-only sebelum/sesudah klarifikasi tetap menemukan satu draft, tanpa merekam keadaan tepat saat pengiriman invalid. | Lulus | Penandaan "TC-ACT-05: Lulus", klarifikasi pengguna, dan pembacaan database manual. Kelulusan validasi UI berdasarkan laporan pengguna; fixture tambahan dan perubahan rencana TC-ACT-06 dicatat terpisah. |
| TC-ACT-06 | 24 Desember 2026 | Pengguna menandai pembuatan draft valid sebagai Lulus sesuai detail, data, Status Draft, dan Publikasi Belum diajukan. Verifikasi read-only memastikan draft utama baru ID 2 milik ujiperan01, seluruh data sesuai rencana, jumlah kegiatan naik satu, dan fixture ID 1 tetap sama. | Lulus | Penandaan "TC-ACT-06: Lulus" di chat dan perbandingan activities-before-valid-create.json dengan activities-after-valid-create.json, creationVerified=true; screenshot dan browser/versi belum diberikan. |
| TC-ACT-07 | 24 Desember 2026 | Pengguna menandai muat ulang detail dan daftar sebagai Lulus: draft utama tetap sesuai dan muncul sekali, bersama fixture tambahan. Perbandingan read-only memastikan kedua kegiatan sama dengan snapshot sesudah create, tanpa kegiatan tambahan. | Lulus | Penandaan "TC-ACT-07: Lulus" di chat dan perbandingan activities-after-valid-create.json; unchangedFromValidCreate=true. Screenshot dan browser/versi belum diberikan. |
| TC-ACT-08 | 24 Desember 2026 | Pengguna menandai pembatasan kepemilikan sebagai Lulus: draft utama tidak terlihat di daftar ujiorg02 dan detail langsung tidak menampilkan isinya. Perbandingan read-only memastikan kedua kegiatan tetap sama dengan snapshot sesudah create. | Lulus | Penandaan "TC-ACT-08: Lulus" di chat dan activities-valid-create-comparison-latest.json, unchangedFromValidCreate=true. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-ACT-09 | 24 Desember 2026 | Pengguna menandai pembatasan draft dari Volunteer sebagai Lulus: draft utama tidak tampil di katalog dan detail umum menampilkan Kegiatan tidak ditemukan tanpa isi draft atau tombol pendaftaran. Perbandingan read-only memastikan kedua kegiatan tetap sama dengan snapshot sesudah create. | Lulus | Penandaan "TC-ACT-09: Lulus" di chat dan activities-valid-create-comparison-latest.json, unchangedFromValidCreate=true. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |

Ringkasan batch 4: 9 kasus Lulus berdasarkan laporan pengguna, dilengkapi
pemeriksaan read-only sesuai catatan tiap kasus. Batch ini belum membuktikan
pengiriman ulang POST, pengujian serentak, atau manipulasi pemilik melalui request.

## Batch 5 — Pengajuan dan persetujuan publikasi

Acuan perilaku: [Admin dan Publikasi](ADMIN-PUBLIKASI.md),
app/views/organizer-activities.php, app/views/publication-form.php,
PublicationController, dan ActivityPublication. Prasyarat: server manual yang
sama tetap berjalan; jadwal/deadline belum lewat. Gunakan kegiatan utama
**ID 2, [UJI] Bersih Taman Bandung - Utama**, pemilik **ujiperan01**, kuota 2.
Fixture tambahan ID 1 tetap draft dan belum diajukan dalam batch ini.
Awal batch diverifikasi read-only: kedua kegiatan sama dengan snapshot sesudah
create, publication_status/status=draft. Akun uji tetap memakai kredensial privat.

Jalankan berurutan. Berhenti setelah kasus yang sedang dipandu dan laporkan
hasilnya sebelum melanjutkan. Belum ada pendaftaran peserta dalam batch ini.

| ID | Lingkup | Skenario dan data | Langkah pokok | Hasil yang diharapkan |
| --- | --- | --- | --- | --- |
| TC-PUB-01 | LP-13 | Pemilik mengajukan draft utama | Keluar dari ujidaftar01, login ujiperan01; buka kegiatan-saya.php?id=2, periksa judul lalu tekan Ajukan publikasi satu kali. | Publikasi berubah menjadi Menunggu Admin, Status tetap Draft; penjelasan antrean muncul, tombol Ajukan publikasi tidak tersedia lagi. Ubah/hapus dikunci. Database pending/draft; data kegiatan dan fixture ID 1 tetap sama. |
| TC-PUB-02 | LP-13 | Status pengajuan bertahan setelah refresh | Muat ulang detail utama lalu buka daftar kegiatan milik pemilik. | Status tetap Menunggu Admin, kegiatan utama muncul sekali; tidak ada draft baru atau perubahan data. Refresh GET tidak dianggap pengujian replay POST. |
| TC-PUB-03 | LP-13, LP-05 | Kegiatan pending belum tersedia untuk Volunteer | Keluar, login ujidaftar01; buka katalog dan volunova-kegiatan-detail.html?id=2. | Kegiatan utama tidak tampil; detail umum menampilkan Kegiatan tidak ditemukan tanpa isi atau tombol pendaftaran. Status pending tetap sama. |
| TC-PUB-04 | LP-16 | Admin membuka antrean dan detail publikasi | Keluar, login ujiadmin01; tekan Publikasi pada sidebar dan buka kegiatan utama. | Halaman Publikasi Kegiatan dengan menu aktif terbuka; kegiatan utama pending dapat ditinjau lengkap sesuai data dan pemiliknya. Fixture ID 1 yang belum diajukan tidak muncul dalam filter pending. Tombol Setujui publikasi dan Tolak pengajuan tersedia; membuka halaman tidak mengubah status. |
| TC-PUB-05 | LP-16 | Admin menyetujui kegiatan utama | Pada detail utama ID 2 tekan Setujui publikasi satu kali. | Keputusan berhasil, publikasi Disetujui dan lifecycle Aktif; reviewer serta waktu keputusan tersimpan. Kegiatan utama tidak lagi berada di antrean pending dan fixture ID 1 tetap draft. |
| TC-PUB-06 | LP-16 | Keputusan persetujuan bertahan | Muat ulang detail Admin dan buka kembali antrean pending. | Detail tetap disetujui; kegiatan utama tidak ada di antrean pending. Reviewer, waktu, versi keputusan dan data kegiatan tidak berubah akibat GET. |
| TC-PUB-07 | LP-05, LP-16 | Volunteer melihat kegiatan yang disetujui | Keluar, login ujidaftar01; buka katalog dan detail umum ID 2. Jangan menekan tombol daftar. | Kegiatan utama tampil sekali, detail sesuai data, kuota tersedia 2 dan pendaftaran ditawarkan karena jadwal/deadline masih terbuka serta profil lengkap. Fixture ID 1 tetap tersembunyi. Belum ada pendaftaran tersimpan. |
| TC-PUB-08 | LP-13 | Pemilik melihat hasil persetujuan | Keluar, login ujiperan01; buka kegiatan-saya.php?id=2. | Publikasi Disetujui dan Status Aktif; Ubah/hapus dikunci, pengajuan ulang tidak ditawarkan. Data kegiatan dan hasil keputusan tetap sama. |

| ID | Tanggal | Hasil aktual | Status | Bukti / ID temuan |
| --- | --- | --- | --- | --- |
| TC-PUB-01 | 24 Desember 2026 | Pengguna menandai pengajuan draft utama sebagai Lulus: Publikasi Menunggu Admin, Status Draft, penjelasan antrean, pengajuan ulang tidak tersedia dan ubah/hapus dikunci. SELECT read-only memverifikasi ID 2 pending/draft, publication_version=1, submitted_at terisi, tanpa reviewer/keputusan; seluruh data kegiatan lain dan fixture ID 1 tetap sama. Jumlah kegiatan 2, pendaftaran 0. | Lulus | Penandaan "TC-PUB-01: Lulus" di chat; check-manual-publication.php --save-submitted menghasilkan submissionVerified=true dan snapshot privat activities-after-publication-submit.json. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-PUB-02 | 24 Desember 2026 | Pengguna menandai muat ulang detail dan daftar sebagai Lulus: Publikasi tetap Menunggu Admin, Status Draft, kegiatan utama muncul sekali dan data tetap sesuai. Perbandingan read-only memastikan seluruh data kedua kegiatan, versi/waktu pengajuan dan jumlah pendaftaran sama dengan snapshot setelah pengajuan. Jumlah kegiatan 2, pendaftaran 0. | Lulus | Penandaan "TC-PUB-02: Lulus" di chat; check-manual-publication.php --compare-submitted menghasilkan unchangedFromSubmission=true, disimpan dalam publication-submitted-comparison-latest.json. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-PUB-03 | 24 Desember 2026 | Pengguna menandai pembatasan kegiatan pending dari Volunteer sebagai Lulus: kegiatan utama tidak tampil di katalog; detail umum menampilkan Kegiatan tidak ditemukan tanpa isi atau tombol pendaftaran. Perbandingan read-only memastikan kedua kegiatan dan metadata pengajuan tetap sama dengan snapshot sesudah pengajuan; jumlah kegiatan 2, pendaftaran 0. | Lulus | Penandaan "TC-PUB-03: Lulus" di chat; check-manual-publication.php --compare-submitted menghasilkan unchangedFromSubmission=true, disimpan dalam publication-submitted-comparison-latest.json. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-PUB-04 | 24 Desember 2026 | Pengguna menandai pembukaan antrean dan detail Admin sebagai Lulus: halaman Publikasi Kegiatan/menu aktif, kegiatan utama menunggu Admin, fixture ID 1 tidak tampil pada antrean pending, detail dan Organizer sesuai serta kedua tombol keputusan tersedia. Perbandingan read-only memastikan kedua kegiatan, metadata pengajuan dan jumlah pendaftaran tetap sama dengan snapshot setelah pengajuan; belum ada keputusan. | Lulus | Penandaan "TC-PUB-04: Lulus" di chat; check-manual-publication.php --compare-submitted menghasilkan unchangedFromSubmission=true, jumlah kegiatan 2 dan pendaftaran 0. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-PUB-05 | 24 Desember 2026 | Pengguna menandai persetujuan publikasi sebagai Lulus: Publikasi Disetujui, pencatat ujiadmin01 dan waktu keputusan terlihat, tombol keputusan tidak tersedia lagi serta kegiatan utama keluar dari antrean pending. SELECT read-only memverifikasi ID 2 approved/active, publication_version=2, reviewed_by=1 (akun ujiadmin01), reviewed_at terisi dan alasan penolakan null. Waktu pengajuan serta kolom kegiatan lainnya tetap sama; fixture ID 1 tetap draft tanpa pengajuan/keputusan. Jumlah kegiatan 2, pendaftaran 0. | Lulus | Penandaan "TC-PUB-05: Lulus" di chat; check-manual-publication.php --save-approved menghasilkan approvalVerified=true dan snapshot privat activities-after-publication-approval.json. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-PUB-06 | 24 Desember 2026 | Pengguna menandai ketahanan keputusan setelah refresh sebagai Lulus: Publikasi tetap Disetujui, nama peninjau/waktu sama, tombol keputusan tidak kembali dan kegiatan utama tetap tidak ada pada antrean pending. Perbandingan read-only memastikan status, versi, pencatat/waktu keputusan dan seluruh data kedua kegiatan sama dengan snapshot setelah persetujuan; jumlah kegiatan 2, pendaftaran 0. | Lulus | Penandaan "TC-PUB-06: Lulus" di chat; check-manual-publication.php --compare-approved menghasilkan unchangedFromApproval=true, disimpan dalam publication-approved-comparison-latest.json. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-PUB-07 | 24 Desember 2026 | Pengguna menandai ketersediaan kegiatan disetujui untuk Volunteer sebagai Lulus: kegiatan utama tampil sekali, detail sesuai, kuota tersedia 2 dari 2 dan tombol Daftar Kegiatan Ini tersedia; fixture ID 1 tetap tersembunyi. Perbandingan read-only memastikan kedua kegiatan dan metadata keputusan tetap sama dengan snapshot persetujuan serta belum ada pendaftaran. | Lulus | Penandaan "TC-PUB-07: Lulus" di chat; check-manual-publication.php --compare-approved menghasilkan unchangedFromApproval=true, jumlah kegiatan 2 dan pendaftaran 0. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-PUB-08 | 24 Desember 2026 | Pengguna menandai hasil persetujuan pada detail Organizer sebagai Lulus: judul/data sesuai, Publikasi Disetujui, Status Aktif, ubah/hapus dikunci dan tombol pengajuan tidak tersedia lagi. Perbandingan read-only memastikan kedua kegiatan dan metadata keputusan tetap sama dengan snapshot persetujuan; jumlah kegiatan 2, pendaftaran 0. | Lulus | Penandaan "TC-PUB-08: Lulus" di chat; check-manual-publication.php --compare-approved menghasilkan unchangedFromApproval=true. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |

Ringkasan batch 5: 8 kasus **Lulus** berdasarkan laporan pengguna dan pemeriksaan
read-only sesuai catatan. Batch pengajuan/persetujuan selesai; berikutnya TC-REG-01
memeriksa pembatasan pendaftaran pada detail umum dari sesi Organizer ujiperan01.
Snapshot setelah persetujuan dipakai untuk memastikan GET tidak
mengubah status, versi, pencatat/waktu keputusan, data kegiatan atau jumlah pendaftaran.

Penolakan dengan/tanpa alasan,
perbaikan pengajuan ditolak, batas jadwal, replay POST, versi usang, CSRF,
dan akses mutasi oleh akun lain masih memerlukan kasus lanjutan; keberhasilan
alur persetujuan tidak membuktikan seluruh cakupan LP-13/LP-16.

## Batch 6 — Pendaftaran kegiatan dan pencadangan kuota

Acuan: [Pendaftaran Kegiatan](PENDAFTARAN-KEGIATAN.md), FR-08 pada
SRS-ACUAN.md, ActivityRegistrationController, ActivityRegistration dan
volunova-kegiatan-detail.js. Gunakan kegiatan utama ID 2 yang sudah approved/active,
kuota 2, mulai 31 Desember 2026 pukul 09.00 WIB, batas pendaftaran 30 Desember
2026 pukul 18.00 WIB. Hentikan dan sesuaikan rencana jika jadwal/deadline sudah lewat.
Awal batch: kegiatan tetap sama dengan snapshot persetujuan, belum ada pendaftaran.
Fixture ID 1 tetap draft. Kredensial memakai berkas privat; jangan mengisi profil
ujiprofil01 sebelum kasus profil kosong selesai. Pemeriksaan read-only memastikan
ujiprofil01 Volunteer aktif tanpa profil; ujivol01 dan ujivol02 Volunteer aktif
dengan baris profil bawaan. Kelengkapan profil ujidaftar01 telah diuji pada batch 3.

Jalankan satu kasus sesuai panduan chat, berurutan. Pending langsung memakai
satu slot; belum berarti diterima atau hadir. Keputusan Organizer diuji pada
batch berikutnya, sesudah keadaan penuh berhasil diperiksa.

| ID | Lingkup | Skenario dan data | Langkah pokok | Hasil yang diharapkan |
| --- | --- | --- | --- | --- |
| TC-REG-01 | LP-08 | Organizer membuka pendaftaran kegiatan | Tetap login ujiperan01; buka volunova-kegiatan-detail.html?id=2. | Detail kegiatan disetujui dapat dilihat, kuota 2 dari 2; panel menjelaskan pendaftaran hanya untuk Volunteer dan peran akun Organizer. Tombol Daftar Kegiatan Ini tidak ditawarkan. Tidak ada pendaftaran atau perubahan kegiatan. Ini pemeriksaan UI, belum membuktikan penolakan POST buatan. |
| TC-REG-02 | LP-08 | Volunteer tanpa profil mencoba mendaftar | Keluar, login ujiprofil01; buka detail umum ID 2 dan tekan Daftar Kegiatan Ini sekali. Jangan melengkapi profil. | Pesan profil belum lengkap dan tautan Lengkapi profil sekarang muncul; tidak ada pendaftaran, kuota tetap 2 dari 2. Profil ujiprofil01 tetap belum dibuat. |
| TC-REG-03 | LP-08 | Volunteer dengan profil lengkap mengajukan | Keluar, login ujidaftar01; buka detail ID 2 dan tekan Daftar Kegiatan Ini sekali. | Pengajuan berhasil, status Menunggu verifikasi, satu tempat dicadangkan sehingga tersedia 1 dari 2. Database menyimpan satu pending milik ujidaftar01; kegiatan/keputusan publikasi tidak berubah. |
| TC-REG-04 | LP-08 | Pengajuan bertahan dan pendaftaran ganda tidak ditawarkan | Tetap ujidaftar01; refresh detail, buka katalog lalu kembali ke detail. | Pengajuan sendiri tetap Menunggu verifikasi, kuota 1 dari 2 dan tombol berlabel Pengajuan sudah dikirim tidak dapat mengirim ulang. Baris pendaftaran tetap satu. Ini pemeriksaan UI/GET, belum menguji replay atau POST buatan. |
| TC-REG-05 | LP-08 | Volunteer kedua mengisi slot terakhir | Keluar, login ujivol01; buka detail ID 2, pastikan kuota 1 dari 2 lalu tekan Daftar Kegiatan Ini sekali. | Pengajuan kedua Menunggu verifikasi; tersedia 0 dari 2. Tepat dua pending tersimpan, masing-masing ujidaftar01 dan ujivol01. Kuota kegiatan tetap 2, tidak ada penerimaan otomatis. |
| TC-REG-06 | LP-08 | Volunteer ketiga melihat kegiatan penuh | Keluar, login ujivol02; buka katalog/detail ID 2. | Kuota 0 dari 2, pesan Kuota kegiatan sudah penuh dan tombol Pendaftaran tidak tersedia yang tidak dapat mengirim. Akun ini tidak ditampilkan seolah sudah mengajukan. Pendaftaran tetap dua, tanpa baris ujivol02. Ini pemeriksaan keadaan penuh pada UI; request usang/serentak diuji terpisah. |

| ID | Tanggal | Hasil aktual | Status | Bukti / ID temuan |
| --- | --- | --- | --- | --- |
| TC-REG-01 | 24 Desember 2026 | Pengguna menandai pembatasan UI pendaftaran bagi Organizer sebagai Lulus: detail terlihat, kuota 2 dari 2, penjelasan hanya Volunteer/peran Organizer muncul dan tombol daftar tidak tersedia. Perbandingan read-only memastikan kedua kegiatan/metadata publikasi sama dengan snapshot persetujuan dan pendaftaran tetap 0. | Lulus | Penandaan "TC-REG-01: Lulus" di chat; check-manual-publication.php --compare-approved menghasilkan unchangedFromApproval=true. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. Penolakan POST buatan belum diuji oleh kasus ini. |
| TC-REG-02 | 24 Desember 2026 | Pengguna menandai percobaan pendaftaran Volunteer tanpa profil sebagai Lulus: pesan profil belum lengkap dan tautan Lengkapi profil sekarang muncul, kuota tetap 2 dari 2 dan pengajuan tidak berhasil. SELECT read-only memastikan ujiprofil01 masih tanpa profil dan pendaftaran tetap 0. Kedua kegiatan/metadata publikasi tetap sama dengan snapshot persetujuan. | Lulus | Penandaan "TC-REG-02: Lulus" di chat; check-manual-publication.php --compare-approved menghasilkan unchangedFromApproval=true; check-registration-fixture.php --username=ujiprofil01 --profile-summary menghasilkan profileExists=false. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-REG-03 | 24 Desember 2026 | Pengguna menandai pengajuan valid ujidaftar01 sebagai Lulus: status Menunggu verifikasi, kuota 1 dari 2 dan tombol Pengajuan sudah dikirim tidak dapat mengirim ulang. Pemeriksaan read-only memverifikasi tepat satu pengajuan ID 1 pada kegiatan ID 2, user_id=8, status pending, versi peninjauan 0, tanpa keputusan dan kehadiran unmarked. Perhitungan pending/accepted menyisakan satu slot dari kuota 2. Kedua kegiatan/metadata publikasi tetap sama dengan snapshot persetujuan. | Lulus | Penandaan "TC-REG-03: Lulus" di chat; check-manual-publication.php --save-first-registration menghasilkan firstRegistrationVerified=true, remainingSlots=1; snapshot privat activities-after-first-registration.json. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-REG-04 | 24 Desember 2026 | Pengguna menandai persistensi pengajuan setelah refresh dan navigasi katalog/detail sebagai Lulus: status tetap Menunggu verifikasi, kuota 1 dari 2 dan tombol Pengajuan sudah dikirim tidak dapat mengirim ulang. Perbandingan read-only memastikan satu pengajuan beserta data kedua kegiatan/metadata publikasi tetap sama dengan snapshot pengajuan pertama. | Lulus | Penandaan "TC-REG-04: Lulus" di chat; check-manual-publication.php --compare-first-registration menghasilkan unchangedFromFirstRegistration=true, jumlah kegiatan 2 dan pendaftaran 1. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. Replay atau POST duplikat buatan belum diuji. |
| TC-REG-05 | 24 Desember 2026 | Pengguna menandai pengisian slot terakhir oleh ujivol01 sebagai Lulus: pengajuan Menunggu verifikasi, kuota tersedia 0 dari 2 dan tombol Pengajuan sudah dikirim tidak dapat mengirim ulang. Pemeriksaan read-only memverifikasi satu pengajuan baru ID 2 milik user_id=4 pada kegiatan ID 2, pending tanpa keputusan dan kehadiran unmarked; pengajuan pertama milik ujidaftar01 tetap sama. Tepat dua pending memakai kuota 2, sisa slot 0; kedua kegiatan/metadata publikasi tidak berubah. | Lulus | Penandaan "TC-REG-05: Lulus" di chat; check-manual-publication.php --save-full-registration menghasilkan fullRegistrationVerified=true, remainingSlots=0; snapshot privat activities-after-full-registration.json. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-REG-06 | 24 Desember 2026 | Pengguna menandai kondisi penuh bagi ujivol02 sebagai Lulus: kuota 0 dari 2, pesan Kuota kegiatan sudah penuh, tombol Pendaftaran tidak tersedia tidak dapat mengirim dan akun tidak ditampilkan seolah sudah mendaftar. Perbandingan read-only memastikan tepat dua pengajuan tetap sama dengan snapshot kondisi penuh, tanpa pengajuan ujivol02; kedua kegiatan/metadata publikasi tetap sama. | Lulus | Penandaan "TC-REG-06: Lulus" di chat; check-manual-publication.php --compare-full-registration menghasilkan unchangedFromFullRegistration=true, jumlah kegiatan 2 dan pendaftaran 2. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. Request usang/serentak belum diuji. |

Ringkasan batch 6: 6 kasus **Lulus** berdasarkan laporan pengguna dan pemeriksaan
read-only sesuai catatan. Batch pendaftaran/kuota selesai. Berikutnya TC-REV-01:
keluar dari ujivol02 lalu login ujiperan01 untuk membaca daftar pendaftar utama.

Batas deadline/mulai, ID invalid,
CSRF, sesi usang, POST lintas peran, pendaftaran duplikat melalui POST dan
pengajuan serentak belum dibuktikan oleh batch ini. Penerimaan/penolakan,
pelepasan slot dan privasi daftar peserta memerlukan kasus lanjutan.

## Batch 7 — Daftar pendaftar dan keputusan Organizer

Acuan: [Verifikasi Pendaftaran](VERIFIKASI-PENDAFTARAN.md), FR-18/isi skenario
#8 pada SRS-ACUAN.md, RegistrationReview/Controller serta template
registration-applicants.php dan registration-decision-form.php. Ini peninjauan
pendaftaran, terpisah dari verifikasi kehadiran.

Prasyarat: kegiatan utama ID 2 tetap approved/active, pemilik ujiperan01, belum
mulai (31 Desember 2026 pukul 09.00 WIB). Tepat dua pengajuan pending:
**ID 1, ujidaftar01 (user_id=8)** dan **ID 2, ujivol01 (user_id=4)**; kuota
tersedia 0 dari 2. Pengajuan peserta ID 2 dan kegiatan ID 2 merupakan ID pada
tabel berbeda. Akun ujivol02 belum memiliki pengajuan. Awal batch diverifikasi
read-only sama dengan snapshot activities-after-full-registration.json.

Gunakan alasan penolakan dummy berikut persis untuk memeriksa hasil:
**[UJI] Jadwal peserta tidak sesuai kebutuhan kegiatan.**
Keputusan final tidak dapat diubah; ikuti urutan dan target akun pada tiap kasus.
Tidak ada mutasi melalui alat saat menyusun kasus ini.

Penyesuaian setelah pelaksanaan TC-REV-04: pemeriksaan pertama menemukan
ujivol01 sudah accepted sementara target ujidaftar01 masih pending. Pengguna
kemudian menjelaskan tombol target belum ditekan dan kini sudah ditekan.
Pemeriksaan berikutnya memverifikasi keduanya accepted oleh ujiperan01, versi 1,
kuota tetap 0 dari 2, tanpa kehadiran/sertifikat. Snapshot
activities-after-both-acceptances.json memverifikasi hanya target ujidaftar01
berubah sejak observasi sebelumnya; keputusan ujivol01 dan kedua kegiatan tetap.
Konfirmasi tampilan sesudah tindakan terbaru masih diperlukan untuk TC-REV-04.
Asal tindakan penerimaan ujivol01 belum dijelaskan, sehingga tidak disimpulkan
sebagai bug atau dibatalkan melalui database.

Rencana awal TC-REV-05/07/09 memakai ujivol01 sebagai target penolakan pada
kegiatan utama. Rencana tersebut diganti: pertahankan kedua accepted di ID 2;
siapkan kegiatan tambahan ID 1 melalui pengajuan dan persetujuan publikasi,
lalu pengajuan baru oleh ujivol02 untuk skenario penolakan. ID 1 saat ini masih
draft; persiapan itu belum dilakukan. Kuota kegiatan tambahan 1. Kasus penolakan
ditandai Terhambat karena prasyarat belum tersedia; ini kondisi data uji, bukan
kegagalan fitur. ID pengajuan baru ditentukan sesudah benar-benar dibuat.

| ID | Lingkup | Skenario dan data | Langkah pokok | Hasil yang diharapkan |
| --- | --- | --- | --- | --- |
| TC-REV-01 | LP-14 | Pemilik membuka daftar dan detail pendaftar | Keluar dari ujivol02, login ujiperan01; buka detail kegiatan ID 2 lalu Daftar Pendaftar. Pilih Lihat pengajuan pada username ujidaftar01 tanpa menekan keputusan. | Ringkasan total 2, menunggu 2, diterima 0, ditolak 0; kuota 0 dari 2. Daftar memuat ujidaftar01 dan ujivol01. Detail ujidaftar01 memuat profil terbatas yang sesuai serta tombol Terima pendaftaran/Tolak pendaftaran. Email, password, NIM dan telepon tidak ditampilkan. Membuka halaman tidak mengubah pengajuan. |
| TC-REV-02 | LP-14 | Organizer lain mencoba daftar/detail milik pemilik | Keluar, login ujiorg02; buka pendaftar-kegiatan.php?activity_id=2 dan tambahkan &registration_id=1 untuk detail. | Pesan Kegiatan tidak ditemukan pada akun Anda; identitas/profil pendaftar dan formulir keputusan tidak tampil. Dua pengajuan/kegiatan tetap sama. Kasus ini memeriksa akses GET, belum POST lintas pemilik. |
| TC-REV-03 | LP-14 | Penolakan tanpa alasan | Keluar, login ujiperan01; buka pendaftar-kegiatan.php?activity_id=2&registration_id=2, pastikan username ujivol01; kosongkan alasan dan tekan Tolak pendaftaran. | Pesan alasan wajib diisi, kolom ditandai/difokuskan, tidak ada keputusan; dua pending dan kuota 0 dari 2 tetap sama. |
| TC-REV-04 | LP-14 | Menerima ujidaftar01 tanpa mengambil slot kedua | Buka pengajuan registration_id=1 pada kegiatan ID 2, pastikan username ujidaftar01 lalu tekan Terima pendaftaran sekali. | Status Diterima, pencatat ujiperan01/waktu tersimpan, versi peninjauan 1; keputusan tidak ditawarkan lagi. Pengajuan ujivol01 tetap pending; kuota tetap 0 dari 2. Diterima tidak otomatis menjadi Hadir atau menerbitkan sertifikat. |
| TC-REV-05 | LP-14 | Menolak ujivol02 dengan alasan dan melepas slot pada kegiatan tambahan | Setelah ID 1 disetujui dan ujivol02 memiliki pending, pemilik membuka pengajuan baru tersebut; isi alasan dummy dan tekan Tolak pendaftaran sekali. | Status Ditolak, alasan persis tersimpan, pencatat/waktu terisi dan versi 1. Kuota kegiatan tambahan kembali 1 dari 1. Kedua accepted pada kegiatan utama tetap sama; keputusan penolakan tidak ditawarkan lagi. |
| TC-REV-06 | LP-14 | Keputusan penerimaan bertahan dan filter status sesuai | Pada kegiatan utama ID 2 refresh kedua detail; buka daftar, lalu tombol Filter pendaftar untuk memilih Semua, Diterima, Ditolak dan Menunggu verifikasi secara bergantian. | Detail/pencatat/waktu tetap. Ringkasan total 2, menunggu 0, diterima 2, ditolak 0; Semua dan Diterima berisi dua akun, Ditolak dan Menunggu kosong. Kuota 0 dari 2. Membaca/filter tidak mengubah keputusan. |
| TC-REV-07 | LP-08, LP-14 | Volunteer ditolak membaca alasan sendiri pada kegiatan tambahan | Setelah TC-REV-05, login ujivol02 dan buka detail umum kegiatan ID 1. | Status Ditolak dan alasan dummy persis tampil, kuota 1 dari 1; tombol Pengajuan ditolak tidak dapat mendaftar ulang walaupun slot tersedia. Tidak menampilkan profil/keputusan peserta lain. |
| TC-REV-08 | LP-08, LP-14 | Volunteer diterima membaca status sendiri | Keluar, login ujidaftar01; buka detail umum kegiatan ID 2. | Status Diterima, kuota 0 dari 2; tombol Pengajuan diterima tidak dapat mengirim ulang. Tidak menampilkan profil/keputusan peserta lain. Belum dianggap Hadir dan tidak ada sertifikat dari penerimaan saja. |
| TC-REV-09 | LP-08, LP-14 | Slot yang dilepas pada kegiatan tambahan dapat diisi Volunteer lain | Setelah TC-REV-05/07, login ujivol01; buka detail ID 1, pastikan tersedia 1 dari 1 lalu tekan Daftar Kegiatan Ini sekali. | Pengajuan baru pending milik ujivol01 pada ID 1, kuota kembali 0 dari 1. Pada ID 1 ada dua baris: rejected ujivol02 dan pending ujivol01. Kedua accepted dan kuota kegiatan utama ID 2 tetap sama. |

| ID | Tanggal | Hasil aktual | Status | Bukti / ID temuan |
| --- | --- | --- | --- | --- |
| TC-REV-01 | 24 Desember 2026 | Pengguna menandai pembukaan daftar/detail pendaftar oleh pemilik sebagai Lulus: total 2, menunggu 2, diterima 0, ditolak 0 dan kuota 0 dari 2; daftar berisi ujidaftar01/ujivol01. Detail ujidaftar01 menampilkan profil terbatas serta kedua tombol keputusan, tanpa email/password/NIM/telepon pada tampilan. Perbandingan read-only memastikan kedua pengajuan dan data kegiatan/metadata publikasi tetap sama dengan snapshot kondisi penuh, tanpa keputusan. | Lulus | Penandaan "TC-REV-01: Lulus" di chat; check-manual-publication.php --compare-full-registration menghasilkan unchangedFromFullRegistration=true, jumlah kegiatan 2 dan pendaftaran 2. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. Ketiadaan field privat pada seluruh respons API belum diuji. |
| TC-REV-02 | 24 Desember 2026 | Pengguna menandai pembatasan GET Organizer lain sebagai Lulus: daftar kegiatan ID 2 dan detail pengajuan ID 1 pada sesi ujiorg02 menampilkan Kegiatan tidak ditemukan pada akun Anda, tanpa identitas/profil pendaftar atau formulir keputusan. Perbandingan read-only memastikan dua pengajuan dan kedua kegiatan/metadata publikasi tetap sama dengan snapshot kondisi penuh. | Lulus | Penandaan "TC-REV-02: Lulus" di chat; check-manual-publication.php --compare-full-registration menghasilkan unchangedFromFullRegistration=true, jumlah kegiatan 2 dan pendaftaran 2. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. POST lintas pemilik belum diuji oleh kasus ini. |
| TC-REV-03 | 24 Desember 2026 | Pengguna menandai penolakan tanpa alasan sebagai Lulus: pesan alasan wajib diisi muncul, fokus ke kolom alasan, pengajuan ujivol01 tetap Menunggu verifikasi dan kuota 0 dari 2. Perbandingan read-only memastikan kedua pengajuan tetap pending tanpa keputusan serta data kedua kegiatan/metadata publikasi sama dengan snapshot kondisi penuh. | Lulus | Penandaan "TC-REV-03: Lulus" di chat; check-manual-publication.php --compare-full-registration menghasilkan unchangedFromFullRegistration=true, jumlah kegiatan 2 dan pendaftaran 2. Hasil UI berdasarkan laporan pengguna; screenshot dan browser/versi belum diberikan. |
| TC-REV-04 | 24 Desember 2026 | Konfirmasi Lulus pertama mendahului tindakan pada target: pengguna kemudian menjelaskan tombol belum ditekan dan kini sudah ditekan. SELECT read-only berikutnya memverifikasi ujidaftar01 accepted oleh ujiperan01, versi 1, waktu keputusan terisi dan tanpa alasan penolakan. Ujivol01 sudah accepted pada observasi sebelumnya dan tetap sama. Kuota 0 dari 2, kedua kehadiran unmarked dan sertifikat 0. Konfirmasi tampilan status/pencatat/waktu serta ketiadaan tombol sesudah tindakan terbaru masih diperlukan. | Dalam pengujian | Penandaan awal di chat, klarifikasi pengguna dan snapshot activities-rev04-observed.json serta activities-after-both-acceptances.json; --save-both-acceptances menghasilkan bothAcceptancesVerified=true, remainingSlots=0. Riwayat observasi berbeda target dipertahankan; data database tidak diubah oleh alat. |
| TC-REV-05 | Belum diisi | Target awal sudah accepted; skenario dipindah ke kegiatan tambahan ID 1 yang masih draft, tanpa pengajuan ujivol02. | Terhambat | Prasyarat publikasi dan pengajuan peserta baru belum tersedia; bukan kegagalan fitur. |
| TC-REV-06 | Belum diisi | Belum dicatat | Belum diuji | Belum tersedia |
| TC-REV-07 | Belum diisi | Menunggu pengajuan ujivol02 pada kegiatan tambahan dan penolakan TC-REV-05. | Terhambat | Prasyarat belum tersedia. |
| TC-REV-08 | Belum diisi | Belum dicatat | Belum diuji | Belum tersedia |
| TC-REV-09 | Belum diisi | Menunggu pengujian pelepasan slot pada kegiatan tambahan ID 1. | Terhambat | Prasyarat belum tersedia. |

Ringkasan batch 7: 3 kasus **Lulus** berdasarkan laporan pengguna dan pemeriksaan
read-only sesuai catatan; 1 kasus **Dalam pengujian** (TC-REV-04),
3 kasus **Terhambat** (TC-REV-05/07/09), 2 kasus **Belum diuji** (TC-REV-06/08).
Langkah aktif: konfirmasi tampilan sesudah penerimaan ujidaftar01; kedua
pengajuan kini accepted. Pertahankan keputusan final dan lanjutkan pemeriksaan
persistensi/filter pada kegiatan utama sebelum menyiapkan fixture penolakan.

Batas waktu mulai, keputusan setelah
deadline tetapi sebelum mulai, panjang alasan maksimal, manipulasi POST/CSRF,
versi usang, replay dan keputusan serentak memerlukan pengujian lanjutan.
Pemeriksaan tampilan tidak membuktikan ketiadaan field privat pada seluruh API.
