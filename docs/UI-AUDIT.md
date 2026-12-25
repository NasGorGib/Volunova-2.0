# Audit UI Volunova

Catatan penataan 6 Desember 2026: halaman kini berada di `public/`, CSS di
`public/assets/css/`, dan JavaScript di `public/assets/js/`. Audit otomatis
dijalankan ulang dan lulus setelah perpindahan; angka perbandingan sebelum/
sesudah di bawah tetap merupakan catatan audit awal 4 Desember 2026.

Fitur Menambah Kegiatan menambahkan formulir dan daftar/detail privat Organizer
yang dirender server. Audit UI umum tujuh halaman tetap lulus; pengujian
tambahan responsivitas, validasi, fokus, dan lima keadaan axe tersedia dalam
[Panduan Menambah Kegiatan](MENAMBAH-KEGIATAN.md).

Pembaruan 7 Desember 2026 menambahkan dashboard Admin dan formulir publikasi
dengan POST native/AJAX, validasi alasan, serta status hasil persisten. Enam
keadaan axe dan pemeriksaan responsif/teks 200% tambahan dijelaskan pada
[Admin dan Publikasi](ADMIN-PUBLIKASI.md). Audit umum tujuh halaman tetap lulus.

Audit 4 Desember 2026 memperbaiki responsivitas, aksesibilitas, dan pemuatan aset
pada ketujuh halaman Volunova. Seluruh pemeriksaan otomatis akhir lulus pada
Microsoft Edge 158.0.4370.45 menggunakan Playwright dan axe-core. Respons API
disimulasikan; tidak ada pengujian yang menulis ke database aplikasi.

Laporan ini merekam tahap audit UI sebelum implementasi Mendaftar Kegiatan.
Pembaruan use case berikutnya memakai data kegiatan database, token CSRF, dan
pendaftaran tersimpan. Rinciannya serta pengujian PHP/MySQL nyata ada di
[Panduan Pendaftaran](PENDAFTARAN-KEGIATAN.md). Skrip audit UI umum telah
disesuaikan untuk API kegiatan dan status pengajuan yang baru.

## Perubahan

- **Responsif:** kartu formulir memakai tinggi minimum viewport dinamis dengan
  fallback `vh` dan margin otomatis sehingga dapat digulir pada layar pendek.
  Input dan tombol tampilkan sandi memiliki ruang terpisah dan dapat membungkus.
  Grid memakai kolom yang boleh menyusut, teks panjang dapat membungkus, dan
  header kartu mengikuti ukuran kontainernya. Tombol Masuk pada landing page
  tetap tersedia di layar kecil.
- **Aksesibilitas:** warna hijau dan indikator fokus diperjelas; dekorasi latar
  tidak mengurangi keterbacaan teks putih. Form masuk/daftar memiliki landmark
  `main`, bantuan dan error terhubung melalui `aria-describedby`, serta fokus
  berpindah ke kolom pertama yang salah. Kontrol sandi memiliki target input
  dan status toggle. Profil mengembalikan fokus setelah batal/simpan.
- **Navigasi:** skip link tersedia pada halaman dengan navigasi berulang;
  urutan DOM navigasi mendahului konten dan halaman aktif memakai `aria-current`.
  Menu Riwayat kini merupakan tautan native; menu Peringkat telah dihapus.
  Padding gulir menjaga kolom terfokus tetap terlihat di atas bilah bawah.
  Daftar kegiatan memakai struktur list. Notifikasi status disiapkan sebelum
  diperbarui agar lebih mudah diumumkan pembaca layar.
- **Preferensi pengguna:** ukuran teks memakai satuan relatif, outline tetap
  terlihat pada forced colors, dan transisi mengikuti reduced motion.
  Smooth scrolling hanya diterapkan pada landing page agar fokus validasi
  formulir langsung terlihat.
- **Pemuatan aset:** satu font Latin variabel WOFF2 lokal berukuran 27.348 byte
  menggantikan stylesheet Google Fonts eksternal. Font memiliki `font-display:
  swap`, preload dengan `crossorigin`, dan lisensi SIL OFL di `public/assets/fonts/`.
  Gaya dasar/formulir dan skrip halaman menjadi berkas bersama/terpisah di
  `public/assets/css/` dan `public/assets/js/`; skrip memakai `defer` dalam urutan dependensinya.

Pada tahap audit UI awal, login manual, validasi bisnis, kelengkapan profil,
penjaga sesi, dan status fitur yang belum tersedia dipertahankan.
Hash seluruh berkas PHP dan SQL pada tahap tersebut dibandingkan
dengan keadaan sebelum audit dan tidak berubah. Formulir akun tetap memerlukan
JavaScript karena endpoint saat ini hanya membaca JSON; pesan tanpa JavaScript
menjelaskan kebutuhan tersebut.

## Hasil verifikasi

| Pemeriksaan | Hasil |
| --- | --- |
| Ketujuh halaman pada lebar 320, 390, 768, dan 1280 px | 28 kombinasi tanpa overflow horizontal atau error JavaScript. Baseline juga tidak menunjukkan overflow pada ukuran standar ini. |
| Ukuran teks 200% pada lebar 320 dan 1280 px | 14 kombinasi tambahan tanpa overflow horizontal. Ini pembesaran font root, bukan simulasi lengkap zoom browser. |
| Form daftar pada viewport 667 x 375 px | Awal formulir tetap terlihat dan seluruh isi dapat digulir. |
| axe pada lebar 390 dan 1280 px | 14 audit halaman tanpa pelanggaran pada tag WCAG 2 A/AA, 2.1 AA, 2.2 AA, dan best practice yang diperiksa. |
| axe pada profil dalam keadaan edit dan error validasi | Lulus tanpa pelanggaran otomatis. |
| Perbandingan axe mobile sebelum/sesudah | 11 kelompok pelanggaran yang melibatkan 47 node menjadi 0. Baseline meliputi kontras, landmark utama, dan konten di luar landmark. |
| Keyboard dan fokus | Skip link, tombol pemberitahuan, toggle sandi, fokus error login/daftar/profil, dan kembali ke tombol Ubah setelah batal/simpan lulus. |
| Profil | Form profil belum lengkap tetap terbuka; enam kolom required; input NIM numerik tetap bertipe teks; fokus NIM tidak tertutup navigasi bawah. |
| Kontrak antarmuka | Payload JSON login/registrasi sesuai alur sebelumnya; respons gagal memulihkan tombol submit; sesi tidak aktif tetap menuju login. |
| Kegiatan | Pada audit awal, pendaftaran masih HTTP 501. Implementasi berikutnya telah menggantinya dengan penyimpanan pengajuan dan status persisten; audit regresi memeriksa status setelah reload serta fallback ID tidak ditemukan. |
| Preferensi visual | Reduced motion mematikan transisi toast; outline fokus tersedia pada forced colors. |
| Struktur dan sintaks | Satu main per halaman, ID unik, target ARIA dan aset statis tersedia, semua skrip eksternal memakai defer; `node --check` lulus untuk seluruh skrip aplikasi. |
| Dependensi eksternal saat halaman dimuat | Tidak ada request aset eksternal pada halaman yang diperiksa. |

Pada audit awal, total isi HTML turun dari 46.600 menjadi 18.833 byte (59,6%) karena CSS/JS
dipindahkan ke aset yang dapat digunakan ulang. Angka ini **bukan** pengurangan
total transfer jaringan atau hasil ukur percepatan halaman. Pengukuran LCP,
INP, CLS, jaringan perangkat nyata, dan cache server produksi belum dilakukan.
`content-visibility`, service worker, dan pustaka UI tambahan tidak diperlukan
untuk ukuran halaman saat ini.

## Menjalankan ulang

Alat pengujian berada di `tests/ui/` dan terpisah dari runtime PHP aplikasi.
Dari direktori proyek, jalankan:

```powershell
npm.cmd --prefix tests/ui ci
npm.cmd --prefix tests/ui run audit
```

Skrip menggunakan Edge lokal bila tersedia pada lokasi standar Windows. Untuk
browser Chromium lain, set `VOLUNOVA_BROWSER_PATH` ke lokasi executable sebelum
menjalankan audit. Jika tidak ada executable lokal yang dipilih, Playwright
memerlukan browser bawaannya yang dapat dipasang dengan perintah berikut:

```powershell
npm.cmd --prefix tests/ui exec -- playwright install chromium
```

Skrip membuat server statis lokal sementara, memalsukan respons PHP, memblokir
request keluar, lalu menutup browser/server. JSON hasil audit dan screenshot
disimpan ke `tmp/web-audit/after/`, yang diabaikan oleh Git.

## Panduan yang digunakan

Modern Web Guidance diakses melalui CLI `modern-web-guidance@latest`, dengan
pencarian terarah dan pembacaan panduan `responsive-design`, `accessibility`,
`performance`, `forms`, dan `css`. Penerapannya meliputi viewport dinamis,
semantik native dan fokus, defer/font lokal, deskripsi/validasi formulir, serta
token CSS bersama. Contoh yang tidak relevan tidak ditambahkan ke aplikasi.

## Pembaruan Riwayat Kegiatan ? 8 Desember 2026

Menu Riwayat Volunteer kini berupa tautan ke `riwayat-kegiatan.php`.
Pemeriksaan keyboard memastikan fokus tautan Riwayat dan ketiadaan menu
Peringkat setelah XP dihapus.
Halaman riwayat mempunyai pemeriksaan PHP/MySQL, layout, keyboard, native form,
dan enam keadaan axe tersendiri; lihat [Riwayat Kegiatan](RIWAYAT-KEGIATAN.md).

## Pembaruan Pencarian Kegiatan — 9 Desember 2026

Formulir pencarian memakai landmark `search`, label terlihat, kelompok tanggal
dengan legend, submit eksplisit, validasi server dan penanda kesalahan per kolom.
Status hasil diumumkan tanpa memindahkan fokus saat pengguna mengetik. Versi
GET melalui PHP tersedia saat JavaScript gagal/tidak tersedia. Modern Web
Guidance `forms` dipakai untuk keputusan tersebut dan input native.

Tujuh keadaan baru lulus axe. Layout diperiksa pada 320/390/768/1280 px dengan
teks 200%, termasuk containment input terhadap panel dan fokus di atas navigasi
bawah. Screenshot mobile diperiksa dan overflow input panel diperbaiki dengan
box sizing pada form/fieldset. Tidak ada dependensi frontend baru atau aset
eksternal. Respons lama tidak boleh menggantikan hasil filter terbaru.
Integrasi PHP/MySQL, GET tanpa JavaScript, dan batas pemeriksaan dijelaskan di
[Panduan Pencarian Kegiatan](PENCARIAN-KEGIATAN.md). Audit UI bersama tujuh
halaman juga dijalankan kembali; batas NFR tetap memerlukan pengukuran tersendiri.

## Pembaruan Manajemen Kegiatan — 9 Desember 2026

Form tambah dipakai kembali untuk edit dengan label, nilai awal, pesan kesalahan,
dan fokus yang konsisten. Konfirmasi hapus memakai halaman server tersendiri,
ringkasan kegiatan, checkbox wajib, tombol Batal dan POST eksplisit. Kedua alur
berfungsi tanpa JavaScript, sesuai Modern Web Guidance `forms`.
Tidak ada pustaka frontend atau aset eksternal baru.

Lima keadaan axe lulus; form/konfirmasi diperiksa pada 320/390/768/1280 px dan
teks 200%, serta screenshot diperiksa secara visual. Audit UI bersama tujuh
halaman juga lulus. Uji integrasi, data, serta batasnya tersedia dalam
[Panduan Manajemen Kegiatan](MANAJEMEN-KEGIATAN.md).

## Pembaruan Manajemen Pengguna Admin — 9 Desember 2026

Direktori menggunakan form GET native dengan label/radio peran dan submit
eksplisit, tabel semantik dengan caption/header, region gulir yang bisa
difokuskan, sticky headers dan container query untuk tampilan bertumpuk.
Form/detail/tautan kembali serta logout berfungsi tanpa JavaScript.
Modern Web Guidance `forms` dan `responsive-table` dipakai; tidak ada pustaka
atau aset eksternal baru.

Sembilan keadaan baru lulus axe. Layout diperiksa pada 320/390/768/1280 px
dengan teks 200%, termasuk email 100 karakter, containment input, lebar
caption, dan fokus filter di atas navigasi mobile. Screenshot diperiksa dan
caption sempit diperbaiki. Audit UI bersama tujuh halaman juga lulus.
Hasil integrasi, privasi, dan batas pemeriksaan ada pada
[Panduan Manajemen Pengguna](MANAJEMEN-PENGGUNA.md).

## Pembaruan Monitoring Kegiatan Admin — 10 Desember 2026

Form GET native memakai label, kelompok radio, tanggal native dan submit
eksplisit. Tabel semantik mempunyai caption, header sticky, region gulir dengan
nama/fokus keyboard, dan container query untuk susunan kartu berlabel.
Daftar/detail dan refresh berjalan tanpa JavaScript. Modern Web Guidance
`forms` dan `responsive-table` digunakan; tidak ada library/aset eksternal baru.

Delapan keadaan baru lulus axe. Layout/input/caption serta label enam item
navigasi Admin diperiksa pada 320/390/768/1280 px dengan teks 200%, termasuk
nama Organizer 150 karakter dan teks berbahaya. Fokus filter berada di atas
navigasi mobile; screenshot diperiksa secara visual. Audit UI bersama tujuh
halaman juga lulus. Detail data, konsistensi, serta batas pengujian tersedia pada
[Monitoring Kegiatan](MONITORING-KEGIATAN.md).

## Pembaruan Kategori dan Rekomendasi — 10 Desember 2026

Kategori menggunakan select native dengan label, bantuan, penanda kesalahan,
ukuran teks minimal 1rem, fokus terlihat dan submit eksplisit, sesuai Modern
Web Guidance `forms`. PHP native tetap berfungsi tanpa JavaScript. Rekomendasi
dirender server dengan alasan pada kartu dan halaman kosong/gagal yang jujur;
menu Volunteer pada HTML/PHP dan beranda mendapat titik masuk yang konsisten.

Empat keadaan axe baru lulus. Layout/select diuji 320/390/768/1280 px dengan teks
200% dan screenshot diperiksa. Uji Organizer kini mencakup select dalam
pemeriksaan containment field; seluruh regresi dan audit UI bersama juga lulus.
Bagian ini merupakan catatan audit saat fitur tersebut masih tersedia.
Rekomendasi kemudian dihapus atas permintaan pengguna pada 24 Desember 2026;
panduan aktif sekarang [Kategori dan Filter](KATEGORI-KEGIATAN.md).

## Pembaruan 10 Desember 2026 — Status dan Verifikasi Akun

Detail pengguna Admin menambah formulir POST native yang terpisah untuk
aktivasi/nonaktivasi dan verifikasi/pencabutannya. Modern Web Guidance `forms`
diterapkan: nama formulir dari judul, label textarea, required/maxlength,
konfirmasi checkbox, submit eksplisit, CSRF, kesalahan server terhubung dengan
aria-describedby/aria-invalid dan ringkasan fokus, serta fallback tanpa JS.
Status menggunakan teks, bukan warna saja. Profil menampilkan status verifikasi
database dan menyelaraskannya setelah perubahan profil. Tidak ada library baru.

Suite `accounts` lulus 14 kelompok, termasuk tiga keadaan axe (formulir/riwayat,
akun Nonaktif, dan kesalahan server), keyboard/native/no-JS, escaping alasan,
layout 320/390/768/1280 px dan teks 200%. Screenshot diperiksa secara visual.
Suite direktori `users` juga lulus setelah ekspektasi DTO dan urutan keyboard
disesuaikan untuk filter baru. Audit bersama tujuh halaman lulus kembali.
Panduan dan batas integrasi: [Status dan Verifikasi Akun](STATUS-VERIFIKASI-AKUN.md).

## Pembaruan 11 Desember 2026 — Tombol Keluar pada semua halaman akun

Penyebab tombol hilang: `organizer-navigation.php` tidak memiliki tombol Keluar,
sedangkan sidebar JavaScript memilikinya. Selain itu, gaya form sidebar native
sebelumnya hanya tersedia pada CSS publikasi, sehingga halaman yang tidak
memuat stylesheet itu tidak mendapat pengaturan yang sama.

Ketiga navigasi PHP kini memakai partial `sidebar-logout.php`. Sidebar
JavaScript juga membuat form POST native dengan token CSRF sesi, menggantikan
fetch GET yang dahulu mengalihkan ke login meski request gagal. Redirect login
kini mengikuti keberhasilan logout server. Tidak ada perubahan kontrak endpoint
GET lama. Gaya form, ukuran fleksibel mobile, dan ruang scroll/fokus layar pendek
berada pada CSS aplikasi bersama. Pilih Peran juga mempunyai tombol Keluar
native agar akun tanpa peran tidak hanya kembali ke login dengan sesi aktif.

Modern Web Guidance `forms` diterapkan: form bernama, tombol submit nyata,
POST/CSRF dan fallback tanpa JavaScript. Tidak ada dependensi atau migrasi baru.

`npm.cmd --prefix tests/ui run sidebar` lulus **11 kelompok pemeriksaan**:
**31 halaman/keadaan** (8 Volunteer, 15 Organizer, 8 Admin), termasuk daftar,
detail, tambah/edit/hapus, pendaftar/kehadiran, publikasi, direktori, monitoring,
rekomendasi dan keadaan error. Satu kasus tambahan menguji akun belum memilih
peran. Pemeriksaan mencakup satu tombol per halaman, token/form yang benar,
desktop/mobile, viewport 320 px dan desktop setinggi 360 px, teks 200%, keyboard,
submenu terbuka, perpindahan melalui tautan nyata, logout yang mengakhiri sesi,
serta halaman PHP tanpa JS. Axe halaman tambah dengan submenu terbuka lulus;
screenshot diperiksa secara visual. Data domain uji tidak berubah akibat
penelusuran halaman/logout. Hasil: `tmp/sidebar-tests/results.json`.

Regresi Organizer (16), Peran (18), Pengguna (16), Riwayat (13) dan audit UI
bersama tujuh halaman juga lulus. Integrasi memakai Edge headless, PHP/MySQL nyata dan database uji
bertoken terpisah di port 13308; database utama tidak dimutasi. Safari/Firefox,
perangkat nyata dan pembaca layar belum diuji.

## Pembaruan 15 Desember 2026 — Overlay Cari Kegiatan

Formulir katalog kini dibuka lewat tombol Cari kegiatan pada overlay dialog
native, menggunakan peningkatan yang sama pada HTML interaktif dan PHP.
Form, GET, filter dan fallback tidak digandakan. Modern Web Guidance dialog,
forms dan prevent-page-scroll-under-modal-dialog diterapkan: nama/autofocus,
close/Esc/fokus native, POST tidak ditambahkan pada pencarian read-only,
serta containment dialog/backdrop tanpa penguncian overflow root. Esc tidak
menghapus draft kata kunci karena input di overlay memakai text+role searchbox.

Search lulus 18 kelompok, kategori/rekomendasi 10, sidebar 11 (31 keadaan),
dan audit bersama tujuh halaman. Cakupan meliputi keyboard, penutupan tanpa
submit, fokus, input/error/GET native, browser Back/Forward, fallback tanpa
dialog/JS, 320–1280 px, teks 200%, serta axe. Screenshot mobile diperiksa.
Query dan data utama tidak berubah. Batas platform/integrasi ada di
[Panduan Pencarian](PENCARIAN-KEGIATAN.md#implementasi-overlay--15-desember-2026).

## Pembaruan 15 Desember 2026 — Navigasi Publikasi Admin

Menu Publikasi kini membuka judul/tampilan Publikasi Kegiatan dan menandai
tautan aktif melalui aria-current=page, kelas aktif, serta garis bawah teks.
Dashboard tetap terpisah pada admin.php tanpa query filter; daftar/detail/filter
publikasi menggunakan jalur yang sudah ada. Pesan antrean kosong menjelaskan
pengajuan Organizer. Modern Web Guidance navbar dipakai untuk tautan native dan
penanda halaman aktif; tidak ada perubahan menjadi application menu.

Suite publication lulus 24 kelompok, termasuk navigasi keyboard dari Dashboard/
Pengguna, antrean/detail/kembali, satu menu aktif, keadaan kosong, GET read-only,
axe serta alur keputusan. Screenshot mobile diperiksa; sintaks lulus. Database
utama hanya dibaca untuk diagnosis, tidak dimutasi. Integrasi memakai database
uji terpisah di MySQL sementara port 13308. Panduan: [Admin dan Publikasi](ADMIN-PUBLIKASI.md).

## Pembaruan 15 Desember 2026 — Overlay seluruh pencarian/filter

Seluruh tujuh area pencarian/filter daftar kini memakai tombol pembuka dan
dialog bersama: katalog HTML/PHP, Pengguna, Monitoring, Publikasi/Dashboard,
Riwayat, Pendaftar, dan Kehadiran. Gaya dipindahkan ke CSS aplikasi bersama.
Form GET asli, label, parameter, hidden activity_id dan batas akses tetap sama;
form POST tindakan tidak dipindahkan. Rincian penggunaan dan implementasi ada di
[Panduan Overlay Pencarian](OVERLAY-PENCARIAN.md).

Suite search 18, categories 10, users 17, monitoring 16, publication 25, history
14, review 21, attendance 21, dan sidebar 11 lulus: **153 kelompok**, dengan
31 halaman/keadaan pada sidebar. Audit UI bersama tujuh halaman juga lulus.
Pemeriksaan baru mencakup keyboard dan fokus modal, Esc/Tutup/klik luar, draft
isian, axe saat panel terbuka, GET tanpa JavaScript pada setiap formulir PHP,
pengiriman filter select beserta konteks kegiatan, reload/Kembali/Maju,
320/390/768/1280 px, tinggi 480 px dan teks 200%. Pengiriman kombinasi filter
pengguna, monitoring dan riwayat juga diverifikasi di dalam overlay. Sintaks
PHP/JS lulus. Screenshot mobile Pengguna, Monitoring, Kehadiran dan Publikasi
diperiksa secara visual.

Integrasi memakai database uji terpisah di MySQL sementara port 13308; database
utama tidak dimutasi. Edge headless digunakan, dengan batas platform seperti
di bawah. Tidak ada dependensi, query backend atau migrasi baru.

## Pembaruan 15 Desember 2026 — Posisi sidebar konsisten

Penyebab pertukaran tombol ditemukan pada dua urutan DOM: sidebar JavaScript
menaruh Profil sebelum Kegiatan Saya, sedangkan partial Organizer PHP menaruh
Kegiatan Saya lebih dahulu. Partial PHP kini mengikuti urutan tetap **Beranda →
Profil → Kegiatan Saya → Keluar**, termasuk pada halaman tambah/edit/hapus,
daftar/detail, pendaftar dan kehadiran. Tidak ada CSS order yang memisahkan
urutan visual dari fokus keyboard. Fallback PHP memakai label/ikon berukuran
sama dengan tombol yang ditingkatkan oleh JavaScript.

Pada mobile, submenu diposisikan di atas bilah bawah tanpa menambah tinggi
bilah. Pada desktop, area Kegiatan Saya memakai ruang fleksibel yang sudah
tersedia dan submenu dapat digulir pada layar pendek; membuka submenu tidak
mendorong Profil atau Keluar. Tautan dan tombol native, aria-expanded/controls,
indikator halaman aktif dan POST/CSRF logout tetap dipertahankan.

Suite sidebar lulus **17 kelompok** pada **31 halaman/keadaan**: 8 Volunteer,
15 Organizer, 8 Admin. Pemeriksaan baru membandingkan urutan, koordinat dan
ukuran setiap tombol dengan toleransi satu piksel antarhalaman dan saat submenu
dibuka/ditutup. Semua tautan sidebar utama diklik; perpindahan Profil → Tambah
Kegiatan juga dibandingkan langsung. Cakupan viewport: 1280×844, 390×844,
320×568, 320×844 dengan teks 200%, dan 1280×360. Halaman PHP tanpa JavaScript
dibandingkan dengan posisi versi interaktif pada ukuran yang sama. Logout,
aksesibilitas keyboard, axe pada submenu terbuka dan data yang tidak berubah
tetap diverifikasi.

Suite Organizer **16 kelompok** dan audit UI bersama **tujuh halaman** juga
lulus; sintaks PHP/JS lulus dan screenshot mobile/desktop diperiksa visual.
Hasil tersedia di tmp/sidebar-tests/, tmp/organizer-tests/ dan
tmp/web-audit/after/. Integrasi memakai database uji di MySQL sementara port
13308; database utama tidak diubah. Batas platform di bawah tetap berlaku.

## Label Beranda pada logo sidebar — 24 Desember 2026

Logo sidebar kini memiliki teks Beranda yang terlihat di bawah ikon, dengan
font/warna label yang sama seperti menu lain. Teks berada di dalam tautan logo
pada renderer JavaScript serta partial PHP Volunteer, Organizer dan Admin;
nama aksesibel berasal dari teks tersebut, sementara SVG tetap dekoratif.
Logo Admin tetap menuju Dashboard Admin. Tidak ada tautan atau tab stop tambahan.

Gaya bersama memakai susunan kolom dan min-block-size agar area tautan dapat
bertambah mengikuti teks; pada mobile tautan berbagi ruang fleksibel dengan
menu lain. Urutan DOM dan perilaku submenu tetap sama di seluruh halaman.
Modern Web Guidance navbar/accessibility ditinjau; perubahan menerapkan label
nyata di DOM, tautan native dan ukuran minimum yang mengikuti isi.

Verifikasi sesudah perubahan: npm.cmd --prefix tests/ui run sidebar lulus
17 kelompok pada 31 halaman/keadaan di Edge 159.0.4402.78. Cakupan mencakup
Volunteer/Organizer/Admin, perpindahan melalui tautan, koordinat/ukuran tombol
lintas halaman, submenu buka/tutup, viewport 320/390/1280 px, teks 200%, layar
pendek dan fallback PHP tanpa JavaScript. Logout POST/CSRF tetap lulus; axe
pada halaman tambah kegiatan dengan submenu terbuka lulus. Screenshot mobile
Organizer diperiksa visual dan label Beranda terbaca di bawah logo.
Sintaks ketiga partial PHP dan volunova-app.js lulus. Pemeriksaan diff memakai
core.whitespace=cr-at-eol untuk mempertahankan CRLF yang sudah tersimpan pada
sebagian berkas, tanpa konversi baris menyeluruh.

Suite membuat/menghapus database otomatis tersendiri dengan nama unik
volunova_test_organizer_adminusers_sidebar_*, bukan database pengujian manual.
Pengujian manual tetap dijeda; perubahan ini tidak meluluskan TC-REV-04 atau
kasus manual lain. Firefox/Safari, perangkat nyata dan pembaca layar belum
diverifikasi untuk perubahan label ini.

## Penghapusan Rekomendasi Kegiatan — 24 Desember 2026

Atas permintaan pengguna, menu Rekomendasi di sidebar interaktif/PHP dan kartu
beranda Volunteer dihapus bersama endpoint, view, controller, model khusus dan
Activity::recommendedForUser. Alias Apache endpoint lama juga dihapus. Halaman
lama tidak lagi melayani rekomendasi; akses langsung menghasilkan 404. Navigasi
Volunteer kini Beranda, Profil, Riwayat, Keluar, dalam satu nav dengan tautan
native dan urutan fokus sesuai DOM. Label Beranda yang baru tetap tersedia.
Modern Web Guidance navbar/accessibility yang sudah dibaca dipakai sebagai
acuan; penghapusan dilakukan pada DOM, bukan menyembunyikan fitur lewat CSS.

Kategori/filter FR-05, profil, pendaftaran, riwayat kehadiran dan sertifikat
tetap tersedia. Tidak ada perubahan skema, migrasi baru atau mutasi data pengguna.
Panduan kategori, acuan SRS, AGENTS.md, README dan lingkup testing diperbarui.
Definisi sumber SRS dan hasil uji historis tetap ditandai sebagai riwayat.

Verifikasi: suite categories lulus **8 kelompok**, termasuk beranda tanpa
rekomendasi, endpoint lama 404, kategori/filter API dan native, create/edit/
publikasi, migrasi ulang, axe pada beranda dan overlay filter, serta layout
320/390/768/1280 px dengan teks 200%. Suite sidebar lulus **17 kelompok pada
30 halaman/keadaan** (7 Volunteer, 15 Organizer, 8 Admin), meliputi posisi
tombol, submenu, native tanpa JavaScript dan logout. Kedua suite memakai DB
otomatis unik bertoken; pengujian manual tetap dijeda. Hasil berada di
tmp/categories-tests/ dan tmp/sidebar-tests/. Batas browser di bawah tetap berlaku.
Pemeriksaan HTTP Apache juga memastikan URL lama melalui localhost/Volunova,
localhost/Volunova/public dan volunova.test menghasilkan 404; HTML beranda tidak
lagi memuat kartu rekomendasi. Screenshot beranda Volunteer mobile diperiksa.
Perbandingan read-only database manual dengan snapshot kedua penerimaan
memastikan kegiatan, metadata publikasi dan pendaftaran tetap sama; sertifikat 0.

## Notifikasi, identitas akun dan foto profil — 24 Desember 2026

Ketiga peran memakai header bersama di kanan atas: foto/inisial, username dan
role tanpa tombol/tab stop pada ringkasan identitas. Tautan Notifikasi memakai
SVG dekoratif, label aksesibel dengan hitungan lengkap dan badge merah; badge
nol disembunyikan. Daftar membedakan Belum/Sudah dibaca dengan teks dan warna.
Notifikasi dibaca melalui formulir POST native lalu redirect, bukan mutasi GET.
Formulir per pesan memiliki nama aksesibel berbeda berdasarkan urutan agar
notifikasi dengan judul sama tidak membuat landmark identik.

PHP dan renderer JavaScript memakai struktur/gaya setara, termasuk menu Profil
Admin. Sidebar/Beranda dipertahankan. Halaman Profil menyediakan file input
native berlabel Indonesia, fokus terlihat meski input tersembunyi visual,
pratinjau object URL yang dibersihkan, batal, validasi dan tombol simpan. Foto
dinormalisasi di server sebelum disimpan privat. Foto tidak membuat profil
lengkap atau mengubah tanda verifikasi. Header mengambil pembaruan setiap
30 detik hanya saat terlihat, saat fokus/tab kembali, dan setelah simpan foto.
Respons usang diabaikan; pergantian akun memuat ulang halaman. Kegagalan count
tidak dianggap nol atau mematikan halaman akun. Versi URL aset diperbarui untuk
menghindari struktur DOM baru dipasangkan dengan cache skrip lama.

Modern Web Guidance forms, icons dan accessibility digunakan. Foto menerima
JPG/PNG/WebP 2 MiB; isi/ekstensi/dimensi diverifikasi, ditulis ulang PNG kecil,
dan JPEG kamera diperbaiki orientasinya bila Exif tersedia. Detail ancaman,
kontrak dan sumber OWASP ada pada NOTIFIKASI-FOTO-PROFIL.md.

Suite notifications lulus **8 kelompok**: kejadian/replay, hitungan dan isolasi
penerima, GET read-only/CSRF/mark-read, kehadiran/sertifikat, unggahan valid dan
invalid beserta pemiliknya, status akun/verifikasi, rollback sumber ketika
INSERT notifikasi gagal, serta UI/native ketiga peran. Juga diperiksa: count
di atas 99, respons refresh terbalik, profil kosong tidak menjadi lengkap,
upload native, orientasi JPEG, paginasi, escaping, serta recovery ringkasan
ketika penyimpanan tidak tersedia. Axe lulus pada Profil dan Notifikasi tiap
peran serta notifikasi kosong; layout diperiksa 320/390/1280 px dan teks 200%.
Screenshot desktop Profil serta mobile Notifikasi diperiksa secara visual.

Revisi pemilih foto pada hari yang sama menyatukan unggahan dengan avatar di
ringkasan akun. Label avatar membuka input file native yang hanya disembunyikan
secara visual, dengan indikator fokus pada label. Simpan/Batal memakai hidden
sebelum pilihan valid serta sesudah batal/sukses; pratinjau belum mengunggah atau
mengubah identitas kanan atas. Suite notifications memeriksa klik avatar,
keyboard Enter, pembatalan ke inisial/foto tersimpan, penolakan format/ukuran,
tidak ada POST sebelum simpan, dan tampilan opsi terpilih pada ketiga peran.
Pemeriksaan otomatis memakai viewport 320/390/1280 px, teks 200%, serta axe
dalam keadaan foto terpilih maupun tersimpan. Hasil revisi ini berasal dari
suite notifications, bukan pengulangan seluruh 199 kelompok regresi di bawah.

Regresi yang dijalankan pada pekerjaan ini: sidebar 17 kelompok/30 keadaan,
publication 25, accounts 14, registration 25, review 21, attendance 21, awards
13, history 14, categories 8, users 17, monitoring 16; bersama suite baru
berjumlah **199 kelompok pemeriksaan**, tanpa menghitung ulang percobaan gagal
sebelum perbaikan. Ini hasil otomatis di database unik bertoken, bukan kelulusan
UAT manual. Sintaks PHP/JS dan diff diperiksa. Migrasi 013 diterapkan ke DB
utama/manual sesudah backup, uji restore dan pemeriksaan sembilan tabel lama
tetap sama. Database otomatis dibersihkan oleh suite; sesi manual tetap dijeda.
Rincian kelas, kontrak dan bukti privat ada pada
[Notifikasi dan Foto Profil](NOTIFIKASI-FOTO-PROFIL.md). Batas platform di bawah
tetap berlaku; tidak ada klaim beban/NFR, email atau push.

## Beranda Volunteer — 25 Desember 2026

Tampilan beranda Volunteer kini memakai banner hijau dan ringkasan kegiatan
mendatang, pencarian melalui overlay yang sama, serta enam kartu tanpa media.
Kartu memakai article/header/content/footer, tautan detail native bernama unik,
meter kuota dan teks status selain warna. Tidak ada kolom ilustrasi kosong atau
bookmark. Grid/flex-wrap/min-inline-size menjaga urutan DOM dan konten panjang;
container query menyusun tombol detail pada kartu sempit. Header/notifikasi
dan sidebar tetap memakai implementasi bersama.

Suite home lulus 6 kelompok: API read-only/izin, enam terdekat+count+kuota+
privasi, layout/escaping, dialog/pencarian/navigasi, fallback/Organizer, serta
error/retry/kosong/sesi Nonaktif. Axe lulus untuk normal, overlay, gagal, kosong.
Ukuran 320/390/768/1280 px dan teks 200% diuji, termasuk fokus/tombol di atas
sidebar. Screenshot desktop/mobile diperiksa visual. Regresi categories 8
kelompok dan sidebar 17 kelompok/30 keadaan juga lulus, sehingga perubahan
ini mencakup 31 kelompok pada 3 suite; bukan pengulangan seluruh suite historis.
Seluruh database otomatis terpisah dari data utama/manual dan dibersihkan.
API pada route kompatibilitas root Apache tanpa sesi mengembalikan 401.
Rincian, batas data, desain kelas dan lokasi artefak:
[Beranda Volunteer](BERANDA-VOLUNTEER.md). Tidak ada migrasi atau mutasi
data pengguna; pengujian manual tetap dijeda. Batas platform berikut tetap berlaku.

## Notifikasi pada sidebar dan riwayat kosong — 25 Desember 2026 (riwayat revisi)

Permintaan berikutnya memindahkan Notifikasi dari header ke sidebar Volunteer,
Organizer dan Admin. Badge merah tetap menampilkan jumlah tepat, disembunyikan
saat nol, dan memakai nama aksesibel pada tautan; ikon/badge dekoratif tidak
dibaca dua kali. Menu aktif memakai aria-current, latar dan garis bawah.
Header hanya memuat foto/inisial, username dan role statis. Partial PHP dan
renderer JavaScript memakai urutan yang sama; refresh count tidak membuat ulang
menu atau mengunduh ulang foto yang versinya sama. Display disiapkan sekali
pada navigasi PHP dan dipakai kembali oleh header, tanpa query tambahan.

Penambahan menu kedelapan membuat label Admin terlalu sempit pada mobile dengan
teks 200%. Bilah Admin kini memakai grid dua baris/empat kolom, tetap mengikuti
urutan DOM, dengan ruang gulir untuk fokus di atas bilah. Sidebar desktop tetap
dapat digulir pada layar pendek. Volunteer/Organizer mempertahankan bilah satu
baris dan submenu Organizer tetap mengambang sehingga tombol tidak terdorong.
Ikon lonceng memakai ukuran yang sama dengan ikon sidebar lain. Tidak ada
role menu/menubar atau pengambilalihan tombol panah pada tautan navigasi.

Pada riwayat kosong, tombol Lihat kegiatan tersedia dihapus. Pesan kosong tetap
ada; ketika hanya filter yang kosong, Tampilkan semua riwayat tetap tersedia.
Data, kriteria, filter, sertifikat dan mutasi notifikasi tidak berubah.

Verifikasi: notifications **8**, history **14**, sidebar **17**, home **6** dan
categories **8** kelompok lulus (53 kelompok pada 5 suite). Suite sidebar kini
mencakup **33 halaman/keadaan**: 8 Volunteer, 16 Organizer dan 9 Admin, termasuk
halaman Notifikasi pada semua peran. Pemeriksaan membandingkan urutan, koordinat
dan ukuran seluruh tombol pada PHP/JS, tanpa JavaScript, teks 200%, viewport
320/390/1280 px dan desktop pendek, termasuk klik tautan, submenu dan Keluar.
Suite notifikasi memeriksa badge di sidebar, tidak ada salinan pada header,
active/current, angka di atas 99, fokus, batas viewport, native tanpa JS, refresh
dan respons usang. Screenshot mobile Volunteer/Admin diperiksa visual; axe
lulus dalam suite terkait. Sintaks PHP/JS serta diff juga diperiksa. Tidak ada
migrasi atau perubahan data utama/manual; seluruh suite memakai database uji
terpisah. Hasil otomatis tidak mengubah hasil UAT manual yang sedang dijeda.

## Notifikasi kembali ke header — revisi terakhir 25 Desember 2026

Pengguna membatalkan penempatan Notifikasi pada sidebar setelah melaporkan posisi
Organizer dekat Keluar dan perbedaan saat membuka Profil. Penyebab posisi bawah
adalah nav-group Organizer yang memakai ruang fleksibel sebelum item baru.
Kondisi kode diperbaiki dengan menghapus item/partial sidebar Notifikasi dan
mengembalikannya ke account-header.php serta renderer JS untuk ketiga peran.
Admin kembali tujuh item pada satu bilah mobile. Riwayat kosong tetap tanpa
tombol Lihat kegiatan tersedia, sesuai perubahan sebelumnya.

Header selalu memiliki satu tautan Notifikasi di sebelah identitas statis, satu
SVG lonceng dan badge. Count nol hanya menyembunyikan badge, tidak menghilangkan
ikon/link. Refresh mempertahankan node yang sama dan fokus, serta mempertahankan
header saat koneksi gagal. Jika markup lama hanya berisi identitas, refresh
memulihkan link. pageshow persisted menangani pemulihan Back/Forward cache.
Ikon Profil/Dashboard/Monitoring renderer JavaScript disamakan dengan PHP;
sebelumnya Dashboard/Monitoring pada Profil Admin memakai ikon daftar/jam.

Versi CSS/JS bersama disamakan menjadi 20261225-header pada 15 HTML/template.
Pemeriksaan HTTP awal shell HTML Apache belum memiliki Cache-Control; sekarang
public/.htaccess memberi no-store pada home/profile/kegiatan/kegiatan-detail.
PHP sudah no-store melalui bootstrap. Delapan URL root/public masing-masing
menghasilkan 200/no-store; metadata bukti di
tmp/sidebar-tests/apache-cache-headers.json. Aturan tidak menonaktifkan cache
aset CSS/JS/font. Halaman yang sudah terbuka sebelum revisi perlu dimuat ulang
sekali untuk menjalankan kode baru. Ini mengurangi penggunaan HTML dengan versi
aset lama; cache browser pengguna pada screenshot tidak diperiksa langsung,
sehingga penyebab perbedaan screenshot tidak diklaim terbukti hanya cache.

Hasil terbaru: sidebar **20 kelompok/33 halaman-keadaan** (8 Volunteer,
16 Organizer, 9 Admin), notifications **8**, history **14**, home **6** dan
categories **8** lulus: **56 kelompok pada 5 suite**, tanpa menghitung ulang
percobaan sebelumnya. Sidebar kini memeriksa keberadaan/ukuran ikon semua menu,
satu header/link/SVG/badge, versi aset identik pada setiap halaman PHP/JS,
perpindahan Beranda → Profil → Notifikasi → Back/Forward/reload, serta menu
tanpa JavaScript. Urutan/koordinat/ukuran tombol, submenu, Keluar dan tampilan
320/390/1280 px, teks 200% dan desktop pendek tetap diperiksa. Notifications
menguji angka di atas 99, fokus, native, kegagalan refresh yang tidak menghapus
ikon serta pemulihan link yang dihapus sebagai simulasi markup lama.
Sintaks PHP/JS dan diff lulus. Tidak ada migrasi/perubahan data utama atau manual;
seluruh fixture otomatis terpisah dan dibersihkan. Hasil UAT manual tetap dijeda.

## Satu Beranda Admin tanpa menu Dashboard — 25 Desember 2026

Permintaan berikutnya menghapus menu Dashboard yang menduplikasi logo Beranda.
Penghapusan diterapkan pada admin-navigation.php dan renderer volunova-app.js
agar menu tidak muncul kembali saat membuka Profil. Enam menu Admin sekarang
Beranda, Profil, Publikasi, Pengguna, Monitoring dan Keluar. Logo Beranda menjadi
satu-satunya tautan sidebar ke admin.php dan memakai active/aria-current saat
halaman ringkasan dibuka. Judul, breadcrumb, tautan kembali dan pesan gagal kini
memakai Beranda Admin/Beranda. Ringkasan data, antrean dan aturan publikasi tetap
dipertahankan; nama internal class/berkas lama tidak perlu dimigrasikan.

Versi aset bersama diperbarui seragam menjadi 20261225-admin-home pada 15
HTML/template. No-store HTML/PHP dari revisi sebelumnya tetap berlaku. Suite
sidebar lulus 20 kelompok/33 halaman-keadaan, termasuk semua tujuan menu Admin,
Profil JavaScript, halaman PHP, Notifikasi, native tanpa JS, Back/Forward/reload,
viewport 320/390/1280 px dan teks 200%. Setiap pemeriksaan Admin menegaskan
urutan enam menu, tidak ada Dashboard dan hanya satu tautan sidebar ke admin.php.
Suite publication lulus 25 kelompok, termasuk Beranda aktif, antrean Publikasi
terpisah, tautan kembali, axe dan keputusan publikasi. Total revisi ini 45
kelompok pada dua suite, tanpa mengklaim pengulangan seluruh suite historis.
Sintaks PHP/JS serta diff diperiksa; data utama/manual dan hasil UAT tidak diubah.

## Beranda Organizer dan tiga submenu Kegiatan — 25 Desember 2026

Pilihan pengguna diterapkan sebagai banner hijau tanpa media, enam kegiatan
terbaru dibuat, lima filter publikasi dan angka pending/accepted terpisah.
Tidak ada pesan sukses/menunggu persetujuan buatan. Jadwal memakai waktu DB
tanpa mengubah lifecycle. Kartu article memakai header/content/footer, teks
di-escape dan tanpa kolom gambar. Filter menggunakan tombol native aria-pressed
serta garis bawah, memperbarui URL; snapshot read-only memfilter sebelum LIMIT
dan mengagregasi hanya enam ID milik sesi. Error/akun kosong/filter kosong
dibedakan; retry tidak memalsukan angka nol.

Sidebar PHP/JS menampilkan Kegiatan dengan Tambah Kegiatan, Kegiatan Saya dan
Buka Daftar Kegiatan dalam urutan DOM yang sama. Tiga link native dapat
difokuskan; submenu mengambang di atas bilah mobile dan scroll pada layar
pendek tanpa menggeser tombol utama/Keluar. Header/notifikasi serta enam menu
Admin tetap ada. Versi aset menjadi 20261225-organizer.

Lima suite lulus: organizer-home 4, organizer 16, sidebar 20/33 keadaan, home 6,
roles 18 = 64 kelompok. Suite baru memeriksa izin/metode/validasi/filter,
kepemilikan/legacy/deleted, urutan/limit, count/status WIB/whitelist, sebelas
tabel tidak berubah sesudah GET, URL/reload/Back/Forward, respons usang,
parameter berulang, native, tiga tujuan link, retry dan keadaan kosong/gagal.
Axe lulus pada normal, invalid, gagal, akun kosong serta filter kosong. Layout
320/390/768/1280 px dan teks 200% diuji. Suite sidebar memeriksa fokus seluruh
submenu pada tiap viewport/halaman, bukan hanya tautan pertama. Screenshot
desktop/mobile diperiksa visual; bukti di tmp/organizer-home-tests/. Route root
Apache tanpa sesi menghasilkan 401 JSON. Sintaks PHP/JS dan diff diperiksa.
Tidak ada migrasi/perubahan data utama/manual atau hasil UAT.
Rincian dan model kelas: [Beranda Organizer](BERANDA-ORGANIZER.md).

## Verifikasi KTM ? 25 Desember 2026

Profil Volunteer/Organizer menyediakan tautan Kelola verifikasi akun menuju
formulir multipart native. Input berlabel/help/required, konfirmasi kepemilikan,
pratinjau lokal dengan object URL yang dibebaskan dan tombol batal; tidak ada
unggahan saat memilih foto. Simpan mengunci tombol setelah submit valid.
Tanpa JS, pengajuan dan keputusan Admin tetap dapat dikirim. Alasan penolakan
wajib di server; peningkatan JS menambahkan required ketika memilih Tolak.

Admin melihat foto pending dan nama/NIM/kampus terbatas untuk peninjauan.
Pemilik/Admin tidak dapat mengambil gambar setelah approved/rejected atau
superseded; foto dihapus atomik dengan audit/notifikasi. GET tetap read-only.
Perubahan profil nyata membatalkan pending; tanda verifikasi tetap tidak
membatasi akses fitur akun aktif. Migrasi 014 mereset verifikasi lama sekali.

Enam suite lulus, total 92 kelompok: verification 8, accounts 14, notifications 8,
sidebar 20/35 keadaan, users 17, registration 25. Axe serta 320/390/768/1280 px,
teks 200%, no-JS, preview/batal, form Admin dan urutan/posisi sidebar lintas
halaman diuji. Screenshot diperiksa; KTM sintetis berhasil didekode oleh browser.
20 file PHP dan 6 file JS terkait lulus sintaks. Bukti fitur baru berada pada
tmp/ktm-verification-tests/. Kegagalan awal assertion test tipe angka string
diperbaiki pada fixture, lalu suite lulus. Assertion Dashboard lama pada users
juga diselaraskan ke Beranda sesuai UI terbaru; run ulang lulus.

Migrasi utama/manual dilakukan setelah backup terverifikasi restore; seluruh
data domain lama dipertahankan. Utama mereset 1 akun verified Volunteer/Organizer,
manual 0. Ulang migrasi tidak berubah. Hasil UAT/sesi manual tetap dijeda.
Rincian arsitektur, privasi dan batas penghapusan: [Verifikasi KTM](VERIFIKASI-KTM.md).

## Menu Kegiatan Volunteer ? 25 Desember 2026

Sidebar Volunteer PHP/JS kini berurutan Beranda, Profil, Kegiatan, Riwayat,
Keluar. Kegiatan menuju katalog langsung, tanpa dropdown. Katalog interaktif,
detail dan katalog PHP menandai Kegiatan dengan aria-current=page serta garis
bawah. Pohon navigasi tetap satu untuk desktop dan bilah bawah; ikon memakai
aset SVG yang sudah ada. Versi aset bersama 20261225-volunteer-nav konsisten
pada seluruh shell HTML/template PHP agar renderer lama tidak mengembalikan
menu sebelumnya saat pindah halaman.

Sidebar 20 kelompok/35 keadaan, home 6, categories 8: 34 kelompok lulus di
Edge headless. Meliputi urutan/tujuan/penanda aktif, posisi/ukuran ikon lintas
halaman/peran, 320/390/1280 piksel, layar pendek dan teks 200%, klik setiap menu,
fallback PHP tanpa JS, notifikasi/header dan logout. Beranda/katalog juga
melewati axe dan pemeriksaan kategori/pencarian. Sintaks PHP/JS dan whitespace
lulus. Tidak ada migrasi, perubahan data utama/manual atau hasil UAT.

## Penyelarasan status selesai ? 25 Desember 2026

ActivityStatus menjadi satu aturan pembacaan untuk kegiatan aktif/disetujui
pada batas COALESCE(selesai_at,mulai_at) <= waktu DB. Monitoring memakai ekspresi
sama untuk kartu ringkasan, daftar/detail dan filter sebelum paginasi. Beranda
Admin menambah hitungan Kegiatan selesai dan mengurangi Aktif yang sudah berakhir.
Organizer menampilkan Selesai pada beranda/list/detail; katalog/search/PHP
Volunteer tidak lagi mencantumkan kegiatan berakhir. Detail arsip tetap dapat
dibuka dari Riwayat, dengan status Selesai dan sertifikat yang masih aktif.
Status ditulis sebagai teks, dengan dl/dt/dd untuk informasi/ringkasan.

14 suite lulus, total 211 kelompok. Suite activity-status baru (7 kelompok)
memeriksa batas waktu sebelum/tepat/sesudah, fallback tanpa selesai, status
publikasi, completed historis, deleted, pemilik/legacy, konsistensi count/filter,
14 tabel tetap sama dan tampilan tiga peran. Regresi monitoring/users/home/
organizer-home/search/registration/awards/attendance/categories/history/publication/
review/organizer lulus. Axe, mobile, teks 200% dan native tanpa JS tercakup pada
suite terkait. Screenshot diperiksa; sintaks 9 PHP/5 JS dan whitespace lulus.
Pemeriksaan data manual E2E kini menghasilkan Total 3/Draft 1/Aktif 1/Selesai 1,
Organizer Selesai, tidak ada di katalog/beranda Volunteer dan sertifikat active
pada Riwayat. Seluruh data utama/manual tetap sama sebelum/sesudah pembacaan.
Tidak ada migrasi atau perubahan hasil UAT terdahulu. Server manual tetap mati.
Panduan: [Status Kegiatan](STATUS-KEGIATAN.md).

## Batas verifikasi

Hasil ini mencakup Edge desktop dengan viewport yang diubah dan respons API
simulasi. Firefox, Safari, perangkat mobile nyata, pembaca layar, dan aksesibilitas
bersama pengguna belum diuji. Hasil axe tidak menyatakan kepatuhan WCAG penuh.
Integrasi PHP/MySQL dan target NFR SRS memerlukan pemeriksaan tersendiri ketika
lingkup pekerjaan mencakupnya. Selisih use case yang telah ditunda tetap dicatat
dalam [Acuan SRS](SRS-ACUAN.md).
