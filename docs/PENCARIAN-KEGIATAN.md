# Mencari dan Memfilter Kegiatan

Revisi navigasi 25 Desember 2026: Volunteer dapat membuka katalog melalui menu
**Kegiatan** pada sidebar/bilah bawah. Urutannya Beranda, Profil, Kegiatan,
Riwayat, Keluar. Menu berupa tautan langsung; tetap aktif pada katalog dan
detail kegiatan, termasuk katalog PHP versi sederhana. Pencarian/filter
menggunakan overlay yang sudah tersedia. Tidak ada perubahan API, izin atau
skema database.


Implementasi 9 Desember 2026 mengacu pada FR-04, FR-05, skenario #4 Cari Kegiatan,
dan #5 Filter Kegiatan dalam SRS Word. Sejak 10 Desember 2026, kategori tersedia
dan dapat digabungkan dengan filter lama; lihat [Kategori dan Filter](KATEGORI-KEGIATAN.md).
Akses Guest dan akses katalog melalui UI Admin juga tetap mengikuti batas lama.

## Panduan pengguna

1. Login sebagai Volunteer atau Organizer, lalu buka **Daftar Kegiatan**.
   Sejak 15 Desember 2026, tekan tombol **Cari kegiatan** untuk membuka panel
   overlay berisi formulir pencarian dan filter.
2. Isi kata kunci untuk mencari pada judul, ringkasan, atau nama Organizer.
   Pencarian berupa potongan frasa, mengikuti kolasi database yang tidak
   membedakan huruf besar dan kecil. Kolom boleh dikosongkan.
3. Isi lokasi, misalnya `Bandung`, untuk mencocokkan sebagian teks lokasi.
4. Opsional: isi tanggal dari, sampai, atau keduanya. Tanggal mengacu pada
   **waktu mulai kegiatan dalam WIB**. Tanggal sampai mencakup seluruh hari.
5. Tekan **Tampilkan hasil** atau Enter pada formulir. Mengubah kolom tidak
   langsung mengirim permintaan. Semua kriteria yang diisi harus cocok.
6. Gunakan **Atur ulang filter** untuk menampilkan semua kegiatan yang tersedia.

Tombol **Tutup**, Esc, atau klik area luar pada browser yang mendukungnya
menutup overlay tanpa mengirim pencarian. Isian yang belum dikirim tetap ada
saat panel dibuka kembali; URL dan hasil baru berubah saat pencarian diterapkan.
Fokus awal berada di kata kunci, dan penutupan biasa mengembalikannya ke tombol
pembuka. Setelah pengiriman/reset pada katalog interaktif, fokus menuju judul
hasil. Kesalahan validasi dari server membuka panel dan memfokuskan kolom salah;
kesalahan jaringan tetap menyediakan pemuatan ulang hasil.

Hasil kosong menampilkan pesan kegiatan tidak ditemukan. Kegiatan penuh dan
pendaftaran ditutup tetap dapat ditemukan, dengan penandanya masing-masing.
Kuota serta pengajuan milik akun yang login tetap terlihat pada kartu kegiatan.
Kegiatan harus `active` dan `approved`; draft, pending, rejected, dan completed
tidak masuk katalog. Filter tidak mengubah lifecycle atau data pendaftaran.

Filter tersimpan di URL sehingga reload serta Kembali/Maju mengembalikan
keadaan pencarian. Tombol Kembali browser dari detail mempertahankan filter;
tautan **Kembali ke Daftar Kegiatan** yang sudah ada membuka katalog tanpa filter.

Jika JavaScript tidak tersedia atau halaman gagal terbuka, gunakan tautan
**Gunakan pencarian versi sederhana**. `daftar-kegiatan.php` menyajikan formulir
GET, hasil, validasi, dan pemuatan ulang melalui PHP, tanpa bergantung pada
JavaScript. Pada halaman PHP, overlay juga tersedia bila JavaScript/dialog
didukung; pengiriman tetap GET native. Tanpa dukungan tersebut, formulir biasa
tetap tampil dengan tombol **Cari kegiatan**. Tautan detail tetap memakai
halaman detail aplikasi yang sudah ada.

## Implementasi overlay — 15 Desember 2026

`volunova-activity-search.js` meningkatkan formulir yang sama menjadi dialog
native melalui `showModal()`. Skrip dimuat setelah skrip aplikasi bersama dan
sebelum `volunova-kegiatan.js`; halaman PHP juga memuat peningkatan yang sama.
Tidak ada duplikasi formulir, query/backend baru, perubahan role atau migrasi.
Ketika dialog tidak tersedia, peningkatan berhenti sebelum memindahkan form.

Dialog memiliki nama dari judul, autofocus, tombol tutup native method=dialog,
serta closedby=any sebagai peningkatan opsional. Tidak ada focus trap/Esc
handler buatan atau toggle inert/aria-modal. Pada overlay, kata kunci memakai
input teks berperan searchbox dengan hint keyboard pencarian: input search
bawaan menangkap Esc untuk menghapus isian sebelum dialog dapat ditutup.
Formulir tanpa peningkatan tetap memakai type=search.

Scroll dibatasi di dialog dan backdrop melalui overscroll-behavior; backdrop
menjadi scroll container dengan overflow:hidden. Overflow/position pada root
tidak diubah. Panel dibatasi lebar/tingginya dan dapat digulir pada layar kecil.
Browser yang belum menerapkan containment pada backdrop tetap memperoleh
modal/fokus native; containment tidak dipaksakan lewat penguncian root.

Verifikasi: **18 kelompok search**, **10 kelompok categories**, **11 kelompok
sidebar** (31 halaman/keadaan) dan audit UI bersama tujuh halaman lulus.
Cakupan baru: kondisi awal tertutup, fokus keyboard/Esc/Tutup/klik luar, isian
yang belum diterapkan, validasi, GET native di overlay PHP, fallback tanpa
dialog/JS, 320/390/768/1280 px, teks 200%, serta axe. Sintaks PHP/JS juga lulus.
Screenshot overlay mobile diperiksa secara visual; hasil di tmp/search-tests/.
Integrasi memakai database uji terpisah pada MySQL sementara port 13308;
database utama tidak diubah. Edge headless digunakan; Safari/Firefox, perangkat
nyata dan pembaca layar belum diuji. Axe bukan bukti kepatuhan WCAG penuh.

## Kontrak dan pemisahan tanggung jawab

Peningkatan bersama ini juga dipakai pada seluruh pencarian/filter daftar
lintas peran sejak 15 Desember 2026. Gaya dialog kini berada di CSS aplikasi
bersama. Lihat [Overlay Pencarian](OVERLAY-PENCARIAN.md) untuk daftar tombol,
atribut formulir dan cakupan pengujian terbaru.

`GET kegiatan.php` mempertahankan respons JSON `activities`; tambahan `filters`
berisi nilai yang telah dinormalisasi. Panggilan tanpa query tetap bekerja.
`GET kegiatan.php?id=ID` mempertahankan perilaku detail sebelumnya.

| Parameter daftar | Aturan |
| --- | --- |
| `q` | Opsional; teks UTF-8, maksimal 100 karakter; judul/ringkasan/Organizer. |
| `lokasi` | Opsional; teks UTF-8, maksimal 255 karakter; sebagian lokasi. |
| `tanggal_dari` | Opsional; `YYYY-MM-DD`, kalender valid, tahun 1000–9999. Batas bawah pukul 00:00:00 WIB. |
| `tanggal_sampai` | Aturan tanggal sama; batas atas pukul 23:59:59 WIB, sesuai presisi DATETIME skema saat ini. Tidak boleh sebelum tanggal dari. |

Spasi tepi dibuang; nilai kosong tidak membatasi hasil. Array, UTF-8 tidak valid,
karakter kontrol internal, batas panjang, dan tanggal tidak valid menghasilkan
HTTP 422, `INVALID_ACTIVITY_FILTER`, serta pesan per kolom pada `errors`.
Identitas dan role tetap berasal dari sesi/database, bukan parameter pencarian.
Metode selain GET ditolak; respons privat tetap `no-store`.

`ActivityController::read(userId, query)` mengoordinasikan normalisasi, validasi,
dan respons; `handle(method, query)` mempertahankan endpoint JSON sebelumnya.
`Activity::allForUser(userId, filters = [])` menjalankan query berparameter dan
tetap kompatibel dengan pemanggil lama tanpa filter. Kondisi kata kunci memakai
OR pada tiga kolom, lalu AND dengan lokasi/tanggal serta syarat publikasi.
`LIKE ... ESCAPE '!'` memperlakukan `%`, `_`, `!`, dan backslash dari pengguna
sebagai teks literal, termasuk dengan SQL mode `NO_BACKSLASH_ESCAPES`.
Tanggal dibandingkan langsung dengan kolom, tanpa `DATE(a.mulai_at)`.

```mermaid
classDiagram
    class ActivityController {
        +handle(method, query) void
        +read(userId, query) array
        -validateFilters(query) array
    }
    class Activity {
        +allForUser(userId, filters) array
        +findForUser(activityId, userId) array
    }
    ActivityController --> Activity
```

`public/volunova-kegiatan.html` dan `volunova-kegiatan.js` memberikan versi
interaktif; `public/daftar-kegiatan.php` memakai controller yang sama dengan
`app/views/activity-list.php` untuk fallback native. CSS khusus berada di
`volunova-kegiatan.css`; token, font lokal, sidebar, dan utilitas fokus dipakai
kembali. Nilai dari data/query ditampilkan melalui `textContent` atau
`escapeHtml`, tidak disisipkan sebagai HTML. HTML formulir versi interaktif dan
template fallback harus dijaga selaras bila label atau batas kolom berubah.

Versi interaktif mengabaikan respons lama dengan nomor permintaan dan
membatalkan fetch sebelumnya. Hasil lama dibersihkan selama pemuatan atau
kegagalan agar tidak dianggap hasil filter baru. Coba muat ulang memakai filter
di URL yang terakhir diterapkan. Kesalahan kolom dikaitkan melalui
`aria-describedby`/`aria-invalid`; jumlah hasil diumumkan melalui `role=status`.

## Verifikasi

Tidak ada migrasi atau perubahan data utama untuk fitur ini. Pengujian memakai
database sementara dengan nama unik, token kepemilikan, serta server MySQL
terpisah pada port 13308; database uji dihapus setelah selesai.

```powershell
npm.cmd --prefix tests/ui run search
```

Hasil pada 9 Desember 2026: **15 kelompok pemeriksaan lulus**, mencakup query
kombinasi/tunggal, batas tengah malam WIB, tanggal kabisat dan tidak valid,
injeksi SQL/HTML, wildcard literal, kuota, status privat, snapshot data tetap,
respons terlambat, kegagalan jaringan/database dan pemulihan, URL/reload/
Kembali/Maju, serta fallback GET tanpa JavaScript. Tujuh keadaan halaman
diperiksa dengan axe tanpa pelanggaran yang terdeteksi. Karena axe menyuntikkan
JavaScript, markup fallback diaudit pada konteks browser dengan JavaScript aktif;
alur native sendiri diuji terpisah dengan JavaScript dinonaktifkan.

Layout diperiksa pada lebar 320, 390, 768, dan 1280 px dengan teks normal/200%,
termasuk batas input di dalam panel serta fokus tombol di atas navigasi bawah.
Screenshot mobile juga diperiksa secara visual. Pengujian browser memakai Edge
headless dan zona waktu America/Los_Angeles untuk memeriksa tanggal WIB.
Hasil dan screenshot tersimpan di `tmp/search-tests/`.

Regresi terkait lulus: pendaftaran **25**, publikasi **21**, riwayat **13**
kelompok, serta audit UI bersama tujuh halaman. Alias Apache Laragon untuk
halaman fallback dan CSS baru juga diperiksa melalui HTTP.

Hasil ini bukan pengukuran beban atau bukti target NFR tiga detik/1000 pengguna,
dan bukan pernyataan kepatuhan WCAG penuh. Firefox, Safari, pembaca layar,
perangkat mobile nyata, serta pengujian bersama pengguna belum dijalankan.
