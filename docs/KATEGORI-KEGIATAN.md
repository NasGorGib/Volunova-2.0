# Kategori dan Filter Kegiatan

Kategori kegiatan melengkapi FR-05. Organizer memilih satu kategori per kegiatan
dari enam pilihan berikut. Pada 24 Desember 2026, pengguna meminta penghapusan
Rekomendasi Kegiatan (FR-12) dari aplikasi dan lingkup aktif. Kategori/filter
tetap digunakan; penghapusan tersebut tidak memerlukan migrasi database.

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

## Migrasi dan verifikasi

Migrasi **010_activity_categories.sql** menambah category ENUM nullable dan
index kategori/status/publikasi/waktu mulai. Skema awal serta CLI migrasi sudah
diperbarui. Migrasi aman diulang dan tidak mengisi kategori historis.
Migrasi 010 diterapkan ke database lokal utama pada 10 Desember 2026 sesudah
backup dan verifikasi data lama. Riwayat tersebut tetap dipertahankan; penghapusan
rekomendasi tidak menghapus kategori, profil, pendaftaran atau riwayat Hadir.

```powershell
npm.cmd --prefix tests/ui run categories
```

Sesudah penghapusan FR-12, suite categories pada 24 Desember 2026 lulus **8
kelompok pemeriksaan**: upgrade/fresh/repeat migrasi dan data lama, filter
gabungan/validasi/read-only, tambah/edit/publikasi dan replay kategori, beranda
Volunteer tanpa rekomendasi, endpoint lama 404, kesesuaian katalog interaktif/
native, detail kategori, URL/Back/reset, serta create/edit native Organizer.
Axe lulus pada beranda Volunteer dan overlay filter kategori. Layout diperiksa
pada 320/390/768/1280 px dan teks 200%. Hasil berada di tmp/categories-tests/.
Integrasi memakai database otomatis unik bertoken, terpisah dari database utama
dan pengujian manual. Firefox/Safari, perangkat nyata, pembaca layar, uji bersama
pengguna dan beban NFR belum diuji; axe bukan bukti kepatuhan WCAG penuh.
