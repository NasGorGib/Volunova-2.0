# Beranda Organizer dan Menu Kegiatan

**Pembaruan 25 Desember 2026:** status Selesai kini dihitung otomatis dari
jadwal pada setiap pembacaan untuk kegiatan yang sudah disetujui. Ringkasan,
filter dan daftar lintas peran diselaraskan; kegiatan berakhir keluar dari
katalog/beranda Volunteer, dengan Riwayat/sertifikat tetap tersedia.
Lihat [Status Kegiatan](STATUS-KEGIATAN.md) untuk aturan terbaru. Tidak ada
migrasi atau penulisan data dari GET; catatan hitungan status tersimpan pada
versi lama di bawah dibaca sebagai riwayat implementasi.


Pilihan pengguna 25 Desember 2026: hijau khas Volunova, tanpa ilustrasi/foto pada
tahap ini; enam kegiatan terbaru dibuat; filter Semua, Draft, Menunggu Admin,
Disetujui dan Ditolak; jumlah Menunggu verifikasi dan Peserta diterima terpisah.
Unggah foto kegiatan tetap pekerjaan berikutnya. Alur publikasi tidak berubah.

## Penggunaan

1. Login sebagai Organizer lalu buka Beranda. Banner **Kelola kegiatan relawan
   Anda.** menyediakan **Tambah Kegiatan** dan penjelasan bahwa kegiatan baru
   disimpan sebagai draft. Tidak ada pesan sukses atau menunggu Admin buatan.
2. **Kegiatan yang sudah dibuat** menunjukkan total kegiatan milik akun yang
   belum dihapus. Pilih satu dari lima tombol publikasi. Status terpilih memakai
   aria-pressed, warna dan garis bawah. Ini filter satu daftar, bukan tab panel.
3. Maksimal enam kegiatan terbaru pada filter terpilih ditampilkan, urutan
   created_at DESC lalu id DESC. Filter diterapkan sebelum LIMIT, sehingga
   kegiatan ditolak yang lebih lama tetap ditemukan saat memilih Ditolak.
4. Kartu memuat kategori, publikasi, status waktu/jadwal, judul, ringkasan,
   lokasi, tanggal/jam WIB, pending/Menunggu verifikasi dan accepted/Peserta
   diterima dibanding kuota. Rejected tidak masuk kedua angka; accepted tidak
   berarti Hadir. Status jadwal dihitung dari waktu DB tanpa mengubah lifecycle.
   Bila selesai_at kosong, mulai_at dipakai sebagai batas waktu berakhir.
5. **Detail** membuka kegiatan-saya.php?id=... untuk pengelolaan yang sudah ada.
   **Lihat semua kegiatan saya** membuka daftar milik akun tanpa limit pratinjau.
6. Tombol sidebar **Kegiatan** membuka **Tambah Kegiatan → Kegiatan Saya → Buka
   Daftar Kegiatan**. Tautan terakhir menuju katalog umum yang sudah dipublikasikan.

Enter/Space membuka pemicu dan Tab menelusuri tiga tautan native. Urutan utama
tetap Beranda, Profil, Kegiatan, Keluar. Desktop menaruh submenu di bawah pemicu;
mobile mengambangkannya di atas bilah bawah agar tombol utama tidak terdorong.
Submenu dapat digulir pada layar pendek. PHP/JS memakai urutan yang sama. Tanpa
JavaScript, tautan submenu PHP tetap terlihat; noscript beranda menyediakan
Kegiatan Saya. Header Notifikasi/identitas dan beranda Volunteer/Admin tetap ada.

Filter memakai query filter; reload, Kembali/Maju dan pemulihan cache halaman
memuat data yang sesuai. Respons lama dibatalkan/diabaikan memakai AbortController
dan nomor permintaan. Parameter berulang memakai nilai terakhir seperti PHP.
Filter salah menyediakan reset; gagal koneksi menyediakan Coba muat ulang.
Hitungan gagal adalah tanda pisah, bukan nol. Akun kosong dan filter kosong
memiliki pesan berbeda. Memilih/pratinjau/filter tidak mengubah data.

## Kontrak dan struktur

- GET beranda-organizer.php?filter=all|draft|pending|approved|rejected: privat,
  no-store, Organizer aktif/generasi sesi dari DB. Guest 401, peran lain/belum
  terpilih 403, POST 405, filter salah/array 422.
- Respons: activities maksimal enam, stats per status/all, filter dan total
  sesuai filter. organizer_id/user_id/limit dari query tidak memilih pemilik
  atau memperbesar limit. Data tanpa pemilik dan kegiatan terhapus dikecualikan;
  nama Organizer tidak dipakai menebak kepemilikan.
- OrganizerHome::read memakai satu snapshot read-only dan satu waktu DB untuk
  ringkasan/kartu/count. Prepared queries; agregasi pending/accepted hanya untuk
  enam ID hasil. Tidak ada daftar peserta, kontak, token, audit atau alasan
  penolakan dalam pratinjau. OrganizerHomeController::read memvalidasi whitelist
  dan mengembalikan error aman.
- volunova-organizer-home.js diinisialisasi dari satu Volunova.init beranda,
  tanpa menggandakan sidebar/header. Render memakai textContent.
- volunova-home.css memakai kartu article/header/content/footer, flex-wrap dan
  ukuran fleksibel tanpa kolom media kosong. Tidak ada gambar.
- organizer-navigation.php dan volunova-app.js memakai tiga tautan submenu sama.
  Aset bersama/home diberi versi 20261225-organizer.

```mermaid
classDiagram
    class OrganizerHome {
        +read(organizerId, filter) array
    }
    class OrganizerHomeController {
        +read(organizerId, query) array
    }
    OrganizerHomeController --> OrganizerHome
```

Tidak ada migrasi atau mutasi GET. Draft, pengajuan publikasi, keputusan, kuota,
audit, kehadiran dan sertifikat tetap mengikuti aturan sebelumnya. SRS UC Menambah
Kegiatan dan navigasi konsisten menjadi acuan; keputusan terbaru pengguna
menentukan tampilan, bukan implementasi otomatis semua fitur gambar referensi.

## Verifikasi

```powershell
npm.cmd --prefix tests/ui run organizer-home
npm.cmd --prefix tests/ui run organizer
npm.cmd --prefix tests/ui run sidebar
npm.cmd --prefix tests/ui run home
npm.cmd --prefix tests/ui run roles
```

Edge 159.0.4402.78: organizer-home 4, organizer 16, sidebar 20 pada 33 keadaan,
home 6 dan roles 18 kelompok lulus: **64 kelompok pada lima suite**. Database
otomatis unik bertoken terpisah dari data utama/manual dan dibersihkan suite.

Suite baru memeriksa izin/metode/filter, pemilik/deleted/legacy, urutan/limit,
filter sebelum LIMIT, count/status WIB/whitelist, no-store dan sebelas tabel
tidak berubah setelah GET. UI mencakup escaping, URL/reload/Back/Forward,
parameter berulang, tiga tujuan submenu, native tanpa JS, respons filter usang,
retry serta invalid/akun kosong/filter kosong. Axe lulus untuk normal, invalid,
gagal dan kedua kondisi kosong. Layout 320/390/768/1280 px dan teks 200% diuji;
suite sidebar memeriksa fokus semua tautan pada layar pendek, bukan hanya pertama.

Screenshot desktop/mobile diperiksa visual di tmp/organizer-home-tests/.
Judul berisi markup berbahaya pada gambar adalah fixture escaping, bukan data
pengguna. Route root Apache tanpa sesi menghasilkan 401 JSON. Sintaks PHP/JS
dan diff diperiksa. UAT manual tetap dijeda. Firefox/Safari, pembaca layar,
perangkat nyata dan beban NFR belum diuji; axe bukan klaim kepatuhan WCAG penuh.
