# Notifikasi, Identitas Akun, dan Foto Profil

Permintaan pengguna 24 Desember 2026 menambahkan tiga fitur untuk Volunteer,
Organizer dan Admin. Sidebar dan istilah Beranda tetap digunakan. Identitas akun
di kanan atas tidak menjadi tombol atau menu. Leaderboard, XP, reward dan
Rekomendasi tetap berada di luar lingkup aktif.

Pilihan pengguna: notifikasi hanya di dalam aplikasi, tanpa email/push; unggahan
foto menerima JPG/PNG/WebP maksimal 2 MB dan memakai inisial jika belum ada foto.
Ini perluasan produk atas permintaan pengguna, bukan implementasi otomatis
seluruh fitur pada gambar referensi. SRS asli menyebut notifikasi pengajuan/
penolakan publikasi serta feedback; foto dan ringkasan akun mengikuti permintaan ini.

## Panduan penggunaan

- Di kanan atas setiap halaman akun terlihat foto/inisial, username dan peran.
  Bagian tersebut statis. Untuk mengubah akun, gunakan **Profil** pada sidebar;
  Admin kini juga memiliki menu Profil.
- Sesuai revisi terakhir 25 Desember 2026, tekan **Notifikasi** pada header kanan
  atas di sebelah identitas akun, untuk Volunteer, Organizer dan Admin. Percobaan
  menaruhnya pada sidebar dibatalkan pengguna. Tidak ada salinan di sidebar.
  Tautan aktif ditandai aria-current, latar dan garis bawah.
  Lingkaran merah menampilkan
  jumlah tepat notifikasi belum dibaca, termasuk jumlah di atas 99; badge
  disembunyikan jika nol. Nama aksesibel tautan juga menyebut jumlahnya.
- Daftar berisi 20 notifikasi per halaman, terbaru dahulu. Teks Belum dibaca/
  Sudah dibaca membedakan status selain warna. **Baca notifikasi** menandainya
  dibaca melalui POST lalu membuka halaman terkait. Membuka daftar atau GET
  tidak mengubah status baca. Membuka kembali notifikasi tidak mengganti read_at.
- Perbarui halaman untuk mengambil perubahan terbaru. Pada halaman dengan
  JavaScript, ringkasan juga diperbarui ketika tab difokuskan/dibuka kembali dan
  setiap 30 detik saat terlihat. Respons lama tidak boleh menimpa respons baru.
  Pergantian akun pada tab lain memuat ulang halaman agar data dan identitas selaras.
  Foto yang URL versinya tetap sama dipertahankan pada DOM, sehingga refresh
  jumlah notifikasi tidak mengunduh ulang gambar setiap 30 detik.
- Di **Profil**, tekan foto/inisial pada ringkasan akun (berlabel **Ubah foto**)
  untuk membuka pemilih berkas. Pratinjau menggantikan avatar sementara; opsi
  **Simpan foto** dan **Batal memilih foto** baru muncul setelah foto valid dipilih.
  Tidak ada kartu Foto profil terpisah. Pemilihan/pratinjau belum mengunggah atau
  mengubah foto tersimpan maupun identitas kanan atas. **Batal memilih foto**
  mengembalikan foto/inisial sebelumnya dan menyembunyikan kedua opsi.
  Sesudah simpan berhasil, kedua opsi juga disembunyikan; foto tersimpan muncul
  pada profil dan identitas kanan atas, serta tetap terlihat setelah reload/login
  ulang. Input native tetap dapat dicapai melalui Tab dan dibuka dengan keyboard,
  dengan fokus terlihat pada avatar/label. Saat unggahan berlangsung, pemilihan
  dan pembatalan dikunci sampai respons selesai agar pilihan tidak tertukar.
- Foto tidak mengisi informasi pribadi secara otomatis dan tidak membuat profil
  dianggap lengkap. Mengganti foto juga tidak membatalkan tanda verifikasi;
  perubahan enam kolom informasi pribadi tetap mengikuti aturan verifikasi lama.
  Admin mengelola foto/informasi akun tanpa diwajibkan mengisi NIM untuk foto.

## Kejadian dan penerima

| Kejadian baru | Penerima | Halaman tujuan |
| --- | --- | --- |
| Organizer mengajukan publikasi | Setiap Admin aktif | Detail peninjauan Admin |
| Admin menyetujui/menolak publikasi | Organizer pemilik | Detail Kegiatan Saya, termasuk draft ditolak |
| Volunteer mengajukan pendaftaran | Organizer pemilik | Detail pengajuan peserta |
| Organizer menerima/menolak pendaftaran | Volunteer pengaju | Detail umum kegiatan dan status miliknya |
| Organizer mencatat/mengoreksi Hadir/Tidak hadir | Volunteer peserta | Riwayat kegiatan |
| Sertifikat terbit, dicabut atau dipulihkan | Volunteer pemilik | Riwayat/sertifikat |
| Admin mengaktifkan/menonaktifkan atau memberi/mencabut verifikasi | Akun target | Profil |
| Informasi pribadi berubah sehingga verifikasi dibatalkan otomatis | Akun pemilik | Profil |

Notifikasi mulai dicatat dari tindakan baru setelah migrasi; tidak ada
notifikasi historis buatan. Kegiatan lama tanpa pemilik tidak diberi pemilik
berdasarkan nama untuk mengirim notifikasi. Akun Nonaktif tetap tidak dapat
login/membaca notifikasi; riwayat statusnya dapat dibaca setelah diaktifkan dan
login kembali. Notifikasi tidak melewati izin halaman tujuan; tautan ke data
yang kemudian dihapus dapat menghasilkan pesan tidak tersedia yang sudah ada.

## Penyimpanan dan konsistensi

Migrasi **013_notifications_photos.sql** menambah dua tabel tanpa mengubah baris
atau kolom lama:

- `user_notifications`: pemilik, event_key unik per pemilik, judul, pesan,
  tujuan internal, waktu dibuat dan read_at nullable. Indeks mendukung hitungan
  belum dibaca dan daftar terbaru per akun. Event_key tidak ditampilkan pada API.
- `user_photos`: satu gambar PNG hasil pemrosesan per akun, versi dan waktu
  perubahan. Data biner disimpan privat di database, tanpa berkas executable
  atau direktori unggahan pada DocumentRoot.

Notifikasi INSERT berada dalam transaksi mutasi sumber yang sama, sesudah
penjaga replay dan sebelum commit. Bila INSERT gagal, perubahan sumber ikut
rollback. Kunci kegiatan lalu pengajuan, pemeriksaan waktu DB, versi, audit
dan idempotensi fitur lama dipertahankan. event_key unik menjadi pengaman
tambahan; pengiriman ulang tidak membuat notifikasi kedua atau mereset read_at.
Broadcast Admin mengikuti daftar Admin aktif, tanpa mempromosikan peran.

Pembacaan daftar memakai transaksi read-only untuk count/paginasi yang konsisten.
Mark-read hanya untuk identitas sesi dan notifikasi pemilik, dengan CSRF serta
pemeriksaan ulang akun aktif/generasi sesi setelah kunci akun. Gambar juga
dibaca/ditulis berdasarkan akun sesi; user_id dari body/query tidak memilih akun lain.

## Validasi foto

Server memeriksa hasil upload PHP, ukuran aktual maksimal 2 MiB, ekstensi yang
diizinkan, MIME hasil fileinfo dan dimensi gambar. Format SVG/berkas rusak,
ketidaksesuaian isi/ekstensi, sisi di atas 4096 piksel atau total di atas 8 juta
piksel ditolak. Foto diproses GD dan ditulis ulang sebagai PNG maksimal 512
piksel pada sisi terpanjang, dengan metadata/payload asli dibuang. PHP perlu
ekstensi **fileinfo dan GD**; WebP memerlukan decoder WebP pada GD.
Jika ekstensi Exif tersedia, orientasi JPEG kamera diterapkan pada gambar kecil
sebelum metadata dibuang; fixture JPEG berorientasi 90 derajat ikut diuji.

Endpoint foto mengirim image/png, nosniff dan no-store; hasil tidak dapat dipilih
melalui ID akun lain. Simpan gagal tidak menimpa foto lama. Tujuan notifikasi
dibatasi ke pola URL internal yang ditetapkan aplikasi. Teks judul/pesan/nama
di-escape pada PHP atau memakai textContent pada JavaScript.
Praktik unggah mengacu pada [OWASP File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html).

## Kontrak dan lokasi

| Endpoint | Fungsi |
| --- | --- |
| `GET notifikasi.php` | Daftar HTML; Accept application/json memilih JSON privat, page maksimal 100000 lalu dijepit ke halaman yang tersedia. |
| `POST notifikasi.php` | notification_id dan CSRF; JSON menandai dibaca dan mengembalikan unreadCount, formulir native memakai redirect 303 ke detail. |
| `GET foto-profil.php` | Gambar PNG milik sesi atau 404 bila belum ada foto. |
| `POST foto-profil.php` | Multipart field photo, CSRF header/field; Accept application/json untuk hasil AJAX, native berhasil redirect 303 ke Profil. |
| `GET check_session.php` | Tambahan display: username, roleLabel, photoUrl dan unreadCount; status/generasi akun tetap diperiksa. |

Model: Notification dan ProfilePhoto. Controller: NotificationController dan
ProfilePhotoController; ProfileController menampilkan URL foto akun sendiri.
Partial account-header.php dipakai navigasi PHP ketiga peran; volunova-app.js
menyajikan versi setara pada HTML interaktif. account-display.php menyiapkan
ringkasan whitelist. Shared CSS dan skrip diberi versi aset agar browser mengambil
perubahan struktur akun yang baru.

Revisi terakhir memakai `app/views/account-header.php` untuk tautan Notifikasi,
badge dan identitas akun di seluruh navigasi PHP; renderer JavaScript menyajikan
struktur yang sama pada HTML. Partial sidebar-notifications.php sudah dihapus.
Refresh mempertahankan elemen link/gambar yang sama, tanpa kehilangan fokus
atau mengunduh ulang foto yang versinya tetap. Kegagalan metadata mempertahankan
tampilan terkonfirmasi; markup header lama yang hanya memuat identitas dapat
dipulihkan link-nya oleh refresh. pageshow persisted memperbarui header setelah
Back/Forward cache. Identitas tetap tidak interaktif. Revisi berikutnya menghapus
duplikasi Dashboard/Beranda: sidebar Admin kini enam menu, Beranda/Profil/
Publikasi/Pengguna/Monitoring/Keluar, dengan ikon Monitoring yang sama pada PHP/JS.

Seluruh 15 HTML/template akun memakai versi CSS/JS bersama 20261225-organizer.
public/.htaccess menetapkan Cache-Control no-store untuk empat shell HTML privat
pada Apache dengan mod_headers; PHP telah mengirim no-store melalui bootstrap.
Halaman yang sudah terbuka dari versi sebelumnya perlu dimuat ulang sekali.
Aset CSS/JS/font tidak diberi no-store oleh aturan HTML ini. Server selain Apache
memerlukan aturan cache HTML setara pada konfigurasinya sendiri; server PHP
bawaan untuk suite otomatis tidak membaca .htaccess.

```mermaid
classDiagram
    NotificationController --> Notification
    ProfilePhotoController --> ProfilePhoto
    ProfileController --> ProfilePhoto
    ActivityPublication --> Notification
    ActivityRegistration --> Notification
    RegistrationReview --> Notification
    ActivityAttendance --> Notification
    ParticipationAward --> Notification
    AdminAccountManagement --> Notification
    Profile --> Notification
    User "1" --> "0..*" Notification : menerima
    User "1" --> "0..1" ProfilePhoto : memiliki
```

## Migrasi lokal dan hasil verifikasi

Migrasi 013 diterapkan ke database utama lokal dan database manual yang sedang
dijeda pada 24 Desember 2026, masing-masing setelah backup SQL privat dan uji
restore ke database sementara. Hash/count seluruh sembilan tabel lama sama
sebelum/sesudah; kedua tabel baru kosong. Bukti privat berada di
tmp/backups/notifications-photos-20261224-212412-23b17b3a/ untuk utama dan
tmp/backups/notifications-photos-20261224-214047-3996fea3/ untuk manual.
Sesi pengujian manual tetap dijeda pada TC-REV-04; migrasi tidak meluluskan kasus itu.
Instalasi lain menjalankan scripts/migrate.php sesudah backup dengan PHP mysqli.

```powershell
npm.cmd --prefix tests/ui run notifications
```

Suite baru lulus delapan kelompok integrasi: migrasi ulang tanpa backfill,
kejadian/replay lintas peran, isolasi pemilik/CSRF/read-only/timestamp baca,
kehadiran/sertifikat, seluruh format/penolakan unggahan dan akses privat, status
akun/verifikasi, rollback transaksi saat penyimpanan notifikasi gagal, serta UI
ketiga peran. Cakupan tambahan: foto tidak melengkapi profil/mengubah verifikasi,
upload native, badge di atas 99, respons refresh usang, paginasi dan escaping.
Perubahan pemilih avatar juga diuji pada ketiga peran: klik foto dan Enter pada
input native membuka pemilih; preview/batal/berkas ditolak tidak mengirim POST,
batal memulihkan foto/inisial, simpan satu kali menyembunyikan opsi, fokus kembali
ke pemilih, dan keadaan dengan foto terpilih tetap muat pada teks 200%.
Axe lulus pada Profil tiap peran; layout 320/390/1280 px dengan teks 200% serta
form notifikasi native tanpa JavaScript diuji di Edge 159.0.4402.78.
Axe juga memeriksa daftar Notifikasi tiap peran serta keadaan kosong; daftar
Notifikasi diuji pada ukuran/teks yang sama. Formulir per notifikasi memiliki
nama aksesibel berbeda berdasarkan urutannya. Kegagalan ringkasan tambahan
tidak mematikan halaman akun atau mengarang jumlah nol: nilai gagal adalah
unknown/null, dan refresh JS mempertahankan tampilan terakhir yang terkonfirmasi.
Hasil/screenshot di tmp/notifications-tests/. Semua suite memakai database
otomatis unik bertoken, terpisah dari data pengguna. Firefox/Safari, pembaca
layar, perangkat nyata dan beban NFR belum diverifikasi; hasil axe bukan
pernyataan kepatuhan WCAG menyeluruh.

Sesudah pengembalian ke header 25 Desember, suite notifications kembali lulus
8 kelompok, termasuk header tanpa salinan sidebar, active/current, fokus/ukuran,
fallback PHP, kegagalan refresh yang tidak menghapus ikon serta pemulihan markup
identitas saja. Suite sidebar diperluas menjadi 20 kelompok pada 33 keadaan,
mencakup ikon semua menu dan header pada ketiga peran, satu versi aset, navigasi
Beranda/Profil/Notifikasi, Back/Forward/reload dan tanpa JavaScript. Riwayat 14,
beranda 6 dan kategori 8 kelompok juga lulus; total revisi terakhir 56 kelompok
pada lima suite. Delapan URL shell HTML Apache dari route root/public diperiksa
no-store. Lihat rincian dan batas verifikasi pada UI-AUDIT.md.
