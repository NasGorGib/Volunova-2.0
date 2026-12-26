# Volunova

Volunova mempertemukan Volunteer dengan Organizer kegiatan kerelawanan.
Aplikasi menggunakan **PHP native, MySQL, HTML, CSS, dan JavaScript**.

| Peran | Fitur utama |
| --- | --- |
| Volunteer | Mencari/filter kegiatan, mendaftar, melihat kehadiran dan riwayat, serta mengunduh sertifikat. |
| Organizer | Membuat/mengelola draft, mengajukan publikasi, meninjau pendaftar, dan mencatat kehadiran. |
| Admin | Menyetujui publikasi, meninjau verifikasi KTM, mengelola status akun, dan memantau kegiatan. |

Semua peran memiliki profil, foto profil, dan notifikasi dalam aplikasi.
Repositori menyertakan struktur database; **data akun, foto, KTM, kegiatan,
dan pendaftaran dari komputer pengembang tidak disertakan**. Tidak ada akun
atau kata sandi Admin bawaan.

## Persiapan

Panduan ini menggunakan **Windows dan Laragon dengan Apache**. Lingkungan yang
telah digunakan adalah PHP 8.1 dan MySQL 8.0; versi lain belum diuji menyeluruh.

Siapkan:

- [Laragon](https://laragon.org/download) dengan Apache, PHP, dan MySQL.
- phpMyAdmin, browser modern, dan editor teks seperti Visual Studio Code.
- Ekstensi PHP `mysqli`, `mbstring`, `fileinfo`, dan `gd`. Ekstensi `exif`
  disarankan untuk membaca orientasi foto JPG.

Node.js, npm, dan Composer tidak diperlukan untuk menjalankan aplikasi.
Node.js/npm hanya diperlukan untuk pengujian otomatis.

Contoh lokasi instalasi di bawah adalah `D:\laragon`. Jika Laragon Anda berada
di `C:\laragon`, sesuaikan lokasinya. **Semua perintah terminal menggunakan
PowerShell. Jalankan setiap perintah pada baris terpisah.**

## 1. Unduh dan ekstrak ZIP

1. Buka [repositori Volunova](https://github.com/NasGorGib/Volunova-2.0), pilih
   cabang **main**, lalu tekan **Code → Download ZIP**.
2. Klik kanan ZIP → **Extract All / Ekstrak Semua**.
3. Pindahkan folder hasil ekstrak ke `D:\laragon\www\`.
4. Ubah nama folder menjadi **Volunova**.

Pastikan susunannya seperti ini:

```text
D:\laragon\www\Volunova\
├── README.md
├── index.php
├── app\
├── config\
├── database\
├── public\
└── scripts\
```

`index.php` harus langsung berada di dalam `Volunova`, bukan di folder tambahan
seperti `Volunova\Volunova-2.0-main\`.

## 2. Aktifkan Laragon dan periksa PHP

1. Buka Laragon → **Start All**. Pastikan **Apache** dan **MySQL** berjalan.
   Gunakan Apache jika tersedia pilihan Apache/Nginx.
2. Buka PowerShell dan masuk ke folder proyek:

```powershell
cd "D:\laragon\www\Volunova"
```

3. Periksa PHP terminal:

```powershell
php -v
php --ini
php -m
```

Pastikan `php -m` menampilkan `mysqli`, `mbstring`, `fileinfo`, dan `gd`.
Jika `php` tidak dikenali atau ekstensi tidak tersedia, lihat **Kendala umum**.

## 3. Impor database melalui phpMyAdmin

Langkah ini untuk **instalasi baru**. Database dari versi sebelumnya mengikuti
bagian **Memperbarui instalasi lama**.

1. Buka phpMyAdmin melalui menu Laragon atau
   [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/).
2. Jika belum terpasang, gunakan menu Laragon
   **Tools → Quick add → phpmyadmin**. Paket/menu dapat berbeda menurut versi
   PHP/Laragon; lihat [panduan resmi Laragon](https://laragon.org/docs/operations).
3. Jika diminta login, gunakan akun **MySQL** Anda. Pada banyak instalasi lokal
   Laragon, username-nya `root` dengan kata sandi kosong. Gunakan nilai aktual
   jika sudah diubah; ini berbeda dari akun aplikasi Volunova.
4. Dari halaman utama phpMyAdmin, pilih **Import / Impor**.
5. Tekan **Choose File / Pilih Berkas**, lalu pilih
   `D:\laragon\www\Volunova\database\volunova.sql`.
6. Biarkan format **SQL**, tekan **Import / Go / Kirim**, lalu tunggu pesan berhasil.
7. Segarkan panel kiri → pilih database **volunova**. Pastikan tabel seperti
   `users`, `profiles`, `activities`, dan `activity_registrations` sudah tersedia.

Berkas SQL sudah membuat dan memilih database `volunova`. Jika phpMyAdmin Anda
mengharuskan memilih database dahulu, buat database bernama `volunova` dengan
kolasi `utf8mb4_unicode_ci`, pilih database itu, lalu impor berkas yang sama.
Akun MySQL harus memiliki izin membuat database/tabel sesuai langkah tersebut.

**Hasil:** tabel tersedia, akun dan kegiatan masih kosong. Skema ini sudah
mencakup migrasi 001–014, sehingga instalasi baru tidak perlu menjalankan
migrasi lagi.

## 4. Atur koneksi database

Buka `config/bootstrap.php` menggunakan editor teks.

| Pengaturan | Nilai bawaan | Variabel lingkungan |
| --- | --- | --- |
| Host | `127.0.0.1` | `VOLUNOVA_DB_HOST` |
| Port | `3306` | `VOLUNOVA_DB_PORT` |
| Nama database | `volunova` | `VOLUNOVA_DB_NAME` |
| Username MySQL | `root` | `VOLUNOVA_DB_USER` |
| Kata sandi MySQL | Kosong | `VOLUNOVA_DB_PASSWORD` |

Jika pengaturan Anda sama, file tidak perlu diubah. Jika berbeda, cari blok
`$DB_HOST` sampai `$DB_PORT`, lalu ubah **nilai bawaan paling kanan** sesuai
MySQL Anda. Pertahankan pemanggilan `getenv()`.

Contoh jika MySQL memiliki kata sandi, sesuaikan baris `$DB_PASS`:

```php
$DB_PASS = getenv('VOLUNOVA_DB_PASSWORD') !== false ? getenv('VOLUNOVA_DB_PASSWORD') : 'ISI_KATA_SANDI_MYSQL_ANDA';
```

Ganti placeholder dengan kata sandi MySQL lokal Anda. Jika port-nya `3307`,
ubah angka bawaan `3306` pada `$DB_PORT` menjadi `3307`. Simpan file dan muat
ulang aplikasi. Jangan unggah konfigurasi berisi kata sandi pribadi ke GitHub.

Variabel lingkungan yang sudah diatur memiliki prioritas atas nilai bawaan.
Aplikasi **tidak membaca berkas `.env` secara otomatis**.

## 5. Jalankan Volunova

Dengan Apache/MySQL berjalan, buka
**[http://localhost/Volunova/](http://localhost/Volunova/)**.

Landing page menampilkan tombol **Masuk** dan **Daftar**. Gunakan alamat browser
tersebut; jangan membuka HTML langsung atau memakai ekstensi Live Server.
Pada penggunaan berikutnya, cukup aktifkan Laragon dan buka alamat yang sama.
Database tidak perlu diimpor ulang.

### Alternatif server PHP

MySQL tetap harus aktif. Dari PowerShell di folder proyek, jalankan:

```powershell
php -S 127.0.0.1:8000 -t public
```

Buka **[http://127.0.0.1:8000/](http://127.0.0.1:8000/)**. Biarkan terminal
terbuka selama digunakan; **Ctrl+C** menghentikan server. Apache tidak diperlukan
untuk alternatif ini. Gunakan satu alamat server selama satu sesi agar login
tetap konsisten.

## 6. Buat akun Volunteer dan Organizer

1. Tekan **Daftar**. Isi username, email, kata sandi, dan konfirmasi, lalu kirim.
2. Username memakai 6–30 karakter huruf, angka, atau garis bawah. Kata sandi
   minimal 8 karakter, tanpa spasi, mengandung huruf kapital dan karakter spesial.
3. Masuk dengan akun baru → pilih **Volunteer** atau **Organizer** → simpan.
   Satu akun memakai satu peran tetap; buat akun berbeda untuk mencoba kedua peran.
4. Lengkapi data pada **Profil**. Volunteer membutuhkan profil lengkap sebelum
   mendaftar kegiatan.
5. Untuk verifikasi, buka **Kelola verifikasi akun**, unggah foto sisi depan KTM
   JPG/PNG/WebP maksimal 2 MB, lalu ajukan untuk ditinjau Admin. Verifikasi menjadi
   penanda; fitur sesuai peran tetap tersedia bagi akun aktif.

## 7. Buat akun Admin

Admin dibuat dari terminal. Pastikan database sudah diimpor dan MySQL aktif.

1. Buka PowerShell di folder proyek, lalu jalankan perintah berikut satu per satu:

```powershell
cd "D:\laragon\www\Volunova"
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/create-admin.ps1
```

2. Isi username Admin baru (6–30 karakter huruf/angka/garis bawah), email valid,
   kata sandi, dan konfirmasi. Username/email harus belum digunakan.
3. Kata sandi harus 8–72 byte, tanpa spasi, mengandung huruf kapital dan karakter
   spesial. Kata sandi tidak terlihat saat diketik; itu normal.
4. Tunggu pesan **Akun Admin baru berhasil dibuat**.
5. Buka Volunova → **Masuk** dengan akun tersebut. Tekan **Keluar** dahulu jika
   masih memakai akun lain. Setelah login, tersedia **Beranda Admin** dan menu
   **Publikasi**, **Pengguna**, serta **Monitoring**.

Opsi `ExecutionPolicy Bypass` hanya berlaku pada proses perintah tersebut.
Jika PHP terminal berbeda dari PHP Laragon, tentukan lokasi PHP secara langsung:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File scripts/create-admin.ps1 -PhpBinary "D:\laragon\bin\php\NAMA_FOLDER_PHP_ANDA\php.exe"
```

Ganti `NAMA_FOLDER_PHP_ANDA` dengan nama folder yang benar-benar ada di
`D:\laragon\bin\php\`; jangan jalankan placeholder tanpa menggantinya.
Skrip membuat akun baru dan tidak mengubah akun Volunteer/Organizer menjadi Admin.

## Coba alur utama

Gunakan akun berbeda untuk setiap peran:

1. **Organizer:** **Kegiatan → Tambah Kegiatan** → isi jadwal mendatang →
   simpan draft → buka detail → **Ajukan publikasi**.
2. **Admin:** buka **Publikasi**, tinjau, lalu setujui kegiatan.
3. **Volunteer:** buka **Kegiatan**, lihat detail, lalu daftar selama batas
   pendaftaran dan kuota masih tersedia.
4. **Organizer:** buka **Daftar Pendaftar**, lalu terima peserta sebelum mulai.
5. Setelah kegiatan berakhir, **Organizer** membuka **Kehadiran Peserta**
   dan mencatat **Hadir** untuk peserta yang diterima.
6. **Volunteer:** buka **Riwayat**, periksa kehadiran, lalu unduh sertifikat.

Jadwal memakai WIB. Kegiatan disetujui otomatis berstatus **Selesai** setelah
waktu akhirnya; sertifikat tetap memerlukan pencatatan Hadir oleh Organizer.

Daftar kegiatan kosong pada pemasangan baru adalah kondisi normal. Buat kegiatan
sendiri untuk mencoba alur lengkap. Data contoh opsional tersedia melalui
`php scripts/migrate.php --seed-demo` jika tabel kegiatan kosong. Kegiatan contoh
tidak memiliki akun Organizer pemilik dan hanya untuk mencoba katalog/pendaftaran,
bukan seluruh alur sampai sertifikat.

## Kendala umum

| Kendala | Cara memeriksa/mengatasi |
| --- | --- |
| Alamat aplikasi tidak terbuka | Pastikan Apache aktif, nama folder `Volunova` langsung di `www`, dan port HTTP sesuai Laragon. |
| phpMyAdmin 404 | Pasang/aktifkan phpMyAdmin melalui menu Laragon; lihat langkah 3. |
| `php` tidak dikenali | Gunakan **Tools → Path → Add Laragon to Path** bila tersedia, lalu buka ulang terminal/VS Code; atau gunakan lokasi lengkap PHP seperti contoh di bawah. |
| `Call to undefined function mysqli_report()` | Periksa `php --ini` dan `php -m`; gunakan PHP Laragon dengan `mysqli` aktif. Untuk Admin gunakan `-PhpBinary`. |
| Ekstensi PHP belum aktif | Pada `php.ini` yang benar, hapus `;` di awal baris `extension=...` terkait bila ada, simpan, lalu mulai ulang Apache. Periksa versi PHP terminal dan Apache. |
| `Tidak dapat terhubung ke database` / `Access denied` | Periksa MySQL aktif, hasil impor, serta host, port, username, dan kata sandi pada langkah 4. |
| Impor gagal / tabel tidak ditemukan | Gunakan MySQL 8.0 dan berkas `database/volunova.sql` yang benar. Periksa pesan impor; jangan menimpa database berisi data untuk mencoba ulang. |
| `Could not open input file` / lokasi tidak ditemukan | Jalankan `cd` ke folder proyek dahulu, lalu perintah skrip pada baris berikutnya. Pastikan folder `scripts` ada. |
| PowerShell menolak skrip Admin | Gunakan perintah lengkap `powershell -NoProfile -ExecutionPolicy Bypass -File scripts/create-admin.ps1`. |
| Username/email Admin sudah digunakan | Gunakan identitas baru; skrip tidak menimpa akun lama. |
| Halaman/aset 404 pada Apache | Pastikan `.htaccess` ikut diekstrak, `mod_rewrite` aktif, dan `AllowOverride All` diizinkan untuk folder proyek; atau gunakan alternatif server PHP. |
| Unggah foto / unduh PDF gagal | Periksa `fileinfo` dan `gd` untuk foto, `mbstring` untuk PDF, serta format JPG/PNG/WebP dan batas foto 2 MB. |

Contoh lokasi lengkap PHP di PowerShell (ganti placeholder folder dahulu):

```powershell
& "D:\laragon\bin\php\NAMA_FOLDER_PHP_ANDA\php.exe" -m
& "D:\laragon\bin\php\NAMA_FOLDER_PHP_ANDA\php.exe" -S 127.0.0.1:8000 -t public
```

Jika port 8000 sudah digunakan, ganti dengan 8001 pada perintah server dan alamat
browser. Untuk menu/PATH Laragon, lihat juga
[dokumentasi resmi Laragon](https://laragon.org/download).

## Memperbarui instalasi lama

1. Simpan backup database (ekspor phpMyAdmin) dan kode lama.
2. Pasang kode baru, lalu sesuaikan koneksi dengan database tujuan.
3. Dari folder proyek, jalankan:

```powershell
php scripts/migrate.php
```

Migrasi memperbarui skema hingga 014. Verifikasi KTM meminta Volunteer/Organizer
yang sebelumnya terverifikasi untuk mengajukan ulang dengan KTM satu kali.
Periksa kembali aplikasi setelah migrasi. Untuk menyelaraskan sertifikat dari
kehadiran lama yang memenuhi syarat, tersedia perintah pemeliharaan:

```powershell
php scripts/sync-participation-awards.php
```

## Struktur dan dokumentasi lanjutan

```text
app/        Controller, model, pendukung, dan template tampilan
config/     Konfigurasi dan koneksi database
public/     Halaman, endpoint PHP, CSS, JavaScript, dan font
database/   Skema instalasi baru dan migrasi
scripts/    Pembuatan Admin, migrasi, dan pemeliharaan
tests/      Pengujian otomatis
docs/       Panduan teknis dan laporan pengujian
```

Untuk konfigurasi server baru, arahkan **DocumentRoot ke `public/`**. Akses
subfolder Laragon pada panduan di atas didukung oleh `.htaccess` proyek.

- [Peran akun](docs/PERAN-AKUN.md)
- [Admin dan publikasi](docs/ADMIN-PUBLIKASI.md)
- [Verifikasi KTM](docs/VERIFIKASI-KTM.md)
- [Status kegiatan](docs/STATUS-KEGIATAN.md)
- [Sertifikat](docs/SERTIFIKAT.md)
- [Panduan dan batas pengujian](docs/UI-AUDIT.md)

Pengujian otomatis bersifat opsional. Baca prasyarat pada dokumentasi pengujian;
daftar perintah tersedia di `tests/ui/package.json`. Launcher
`scripts/start-manual-testing.ps1` memerlukan data persiapan lokal dan tidak
digunakan untuk pemasangan ZIP. Folder kerja `tmp/`, hasil tugas `output/`,
kredensial lokal, serta `node_modules/` tidak disertakan di GitHub.
