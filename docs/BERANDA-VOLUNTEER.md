# Beranda Volunteer

**Pembaruan 25 Desember 2026:** status Selesai kini dihitung otomatis dari
jadwal pada setiap pembacaan untuk kegiatan yang sudah disetujui. Ringkasan,
filter dan daftar lintas peran diselaraskan; kegiatan berakhir keluar dari
katalog/beranda Volunteer, dengan Riwayat/sertifikat tetap tersedia.
Lihat [Status Kegiatan](STATUS-KEGIATAN.md) untuk aturan terbaru. Tidak ada
migrasi atau penulisan data dari GET; catatan hitungan status tersimpan pada
versi lama di bawah dibaca sebagai riwayat implementasi.


Revisi 25 Desember 2026 mengikuti inspirasi tata letak dari gambar pengguna:
banner sambutan, ringkasan kegiatan, pencarian dan kartu informasi kegiatan.
Keputusan akhir pengguna: hijau khas Volunova; enam kegiatan berjadwal terdekat;
**tanpa ilustrasi/foto untuk saat ini**; tidak membuat bookmark. Unggah foto
kegiatan oleh Organizer adalah rencana pekerjaan berikutnya, belum tersedia.

## Menggunakan beranda

- Login sebagai Volunteer lalu pilih **Beranda** pada sidebar.
- Banner menampilkan username akun dan ajakan berkontribusi. Identitas akun di
  kanan atas, notifikasi serta navigasi Profil/Riwayat/Keluar tetap digunakan.
- Ringkasan **kegiatan mendatang** menghitung kegiatan active, approved, belum
  dihapus dan waktu mulai setelah waktu database dalam WIB. Jumlah ini bukan
  jumlah kegiatan yang masih menerima pendaftaran: kegiatan penuh, deadline
  tertutup atau yang sudah diajukan sendiri tetap bisa masuk jika belum dimulai.
- Enam kartu pertama diurutkan mulai_at ASC lalu id ASC. Tidak ada pemeringkatan
  berdasarkan profil, domisili atau riwayat; ini bukan Rekomendasi Kegiatan.
- Kartu berisi kategori, judul, Organizer, ringkasan, lokasi, tanggal dan waktu
  WIB, kuota terpakai, persentase, sisa slot dan status pengajuan sendiri atau
  ketersediaan pendaftaran. Pending dan accepted memakai slot; rejected tidak.
  Status Diterima tidak berarti peserta sudah Hadir.
- **Lihat detail** membuka halaman detail dan alur pendaftaran yang sudah ada.
  **Lihat semua kegiatan** menuju katalog lengkap, yang perilakunya dipertahankan.
- **Cari kegiatan** membuka overlay bersama: kategori, kata kunci, lokasi dan
  rentang tanggal. **Tampilkan hasil** membuka katalog lengkap dengan parameter
  GET yang sesuai. Hasil pencarian tidak dibatasi enam kartu pratinjau beranda.
  Tutup/Esc tidak mengirim dan mempertahankan isian; reset mengosongkan form dan
  menutup panel. Rentang tanggal terbalik tetap di panel dengan pesan validasi.
- Selama memuat atau ketika gagal, jumlah ditampilkan sebagai tanda pisah,
  bukan nol buatan. Kegagalan menyediakan **Coba muat ulang**. Nilai nol hanya
  ditampilkan setelah server berhasil memastikan tidak ada kegiatan mendatang.

Organizer tetap memakai sambutan dan tombol draft/kegiatannya yang lama, tanpa
meminta endpoint Volunteer. Admin tetap diarahkan ke dashboard Admin.
Tanpa dukungan dialog, form pencarian tampil inline. Tanpa JavaScript, pesan
noscript menyediakan tautan katalog PHP yang dapat digunakan tanpa JavaScript.

## Implementasi dan batas data

- `public/volunova-home.html`: struktur beranda bersama; bagian Volunteer
  diaktifkan setelah peran dari sesi/database dikonfirmasi.
- `public/assets/css/volunova-home.css`: gaya terpisah, grid banner, kartu tanpa
  kolom media kosong, flex-wrap, container query dan meter kuota native.
- `public/assets/js/volunova-home.js`: render dengan textContent, pencarian,
  retry dan pembaruan setelah pemulihan halaman melalui Back/Forward cache.
- `public/beranda-volunteer.php`: GET JSON privat, Cache-Control no-store;
  sesi akun aktif dan role Volunteer diperiksa. Guest ditolak 401, peran lain
  ditolak 403, mutasi POST ditolak 405. Identitas selalu dari sesi, bukan query.
  Aturan kompatibilitas `.htaccess` juga menyediakan endpoint dari root Laragon.
- `VolunteerHomeController::handle`: koordinasi respons, metode dan error aman.
- `Activity::homePreviewForUser`: transaksi read-only, satu snapshot konsisten
  untuk count dan enam kartu, waktu database setelah transaksi dimulai, prepared
  queries dan whitelist data. Respons hanya memuat status pengajuan sendiri;
  tidak memuat daftar peserta, kontak, alasan review atau deskripsi panjang.

```mermaid
classDiagram
    class VolunteerHomeController {
        +handle(method, userId) void
    }
    class Activity {
        +homePreviewForUser(userId) array
    }
    VolunteerHomeController --> Activity : membaca pratinjau
```

Tidak ada migrasi, backfill, perubahan lifecycle, keputusan peserta, notifikasi,
kehadiran atau sertifikat sebagai efek GET. Katalog/detail lama serta izin
pendaftaran tetap dipakai; server pendaftaran memeriksa ulang ketersediaan
karena ringkasan beranda dapat berubah sesudah dibaca. FR-03/FR-05 dan navigasi
konsisten SRS menjadi acuan; desain terbaru mengikuti keputusan produk pengguna.

## Verifikasi

```powershell
npm.cmd --prefix tests/ui run home
npm.cmd --prefix tests/ui run categories
npm.cmd --prefix tests/ui run sidebar
```

Hasil 25 Desember 2026 di Edge 159.0.4402.78: home **6 kelompok**, categories
**8 kelompok**, sidebar **17 kelompok/30 halaman atau keadaan** lulus. Semuanya
memakai database otomatis terpisah dan token pemilik, dibersihkan oleh suite.

Suite home memeriksa urutan/batas enam, total sembilan fixture, penolakan
draft/pending/rejected/terhapus/sudah mulai/completed, status milik sesi, kuota
pending+accepted, no-store, metode/role/sesi Nonaktif dan GET yang mempertahankan
seluruh sebelas tabel. UI memeriksa escaping, overlay/draft/Esc/reset/rentang
tanggal, hasil di katalog, detail, Back, fallback tanpa dialog/tanpa JavaScript,
error/retry/kosong serta tampilan Organizer. Axe lulus pada beranda normal,
overlay, gagal dan kosong; ukuran 320/390/768/1280 px dan teks 200% diuji,
termasuk tautan detail dan tombol hasil yang dapat digunakan di atas sidebar.

Screenshot desktop/mobile diperiksa visual; artefak di
`tmp/volunteer-home-tests/`. Fixture judul mengandung teks HTML berbahaya yang
sengaja tampil sebagai teks untuk menguji escaping, bukan isi kegiatan pengguna.
Sintaks PHP/JS dan diff juga diperiksa. Pemeriksaan route root Apache tanpa
sesi menghasilkan 401 JSON, bukan 404. Tidak ada hasil manual/UAT yang
diluluskan oleh otomatisasi ini. Firefox/Safari, pembaca layar, perangkat nyata
dan beban NFR belum diuji; axe bukan pernyataan kepatuhan WCAG menyeluruh.
