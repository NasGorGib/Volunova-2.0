# Tombol dan overlay pencarian/filter

Pembaruan 15 Desember 2026 menyeragamkan seluruh formulir pencarian dan filter
daftar yang tersedia. Tekan tombol berikut untuk membuka panel, isi kriteria,
lalu tekan tombol pengiriman di dalam panel.

| Halaman | Tombol pembuka |
| --- | --- |
| Daftar Kegiatan, HTML interaktif dan PHP | Cari kegiatan |
| Pengguna Admin | Cari pengguna |
| Monitoring Kegiatan Admin | Cari kegiatan |
| Dashboard/Publikasi Admin | Filter publikasi |
| Riwayat Kegiatan Volunteer | Filter riwayat |
| Daftar Pendaftar Organizer | Filter pendaftar |
| Kehadiran Peserta Organizer | Filter kehadiran |

**Tutup**, **Esc**, atau klik latar pada browser yang mendukungnya menutup panel
tanpa mengirim. Isian yang belum diterapkan tetap ada selama halaman yang sama
masih terbuka. Mengganti radio/pilihan tidak langsung mengirim formulir.
Keterangan di bawah tombol menunjukkan apakah URL memakai pencarian/filter
selain nilai awal. Hasil, tautan detail, dan paginasi berada di halaman utama.

Formulir PHP tetap mengirim GET native. Pengiriman atau tautan Atur ulang filter
memuat halaman hasil; parameter seperti `activity_id` tetap terbawa. Riwayat
browser dan tautan kembali mengikuti URL yang sudah diterapkan. Katalog
interaktif mempertahankan fetch, validasi, pembatalan respons lama, reset dan
pemulihan kegagalan yang sudah ada. Tidak ada backend, hak akses, skema atau
aturan domain yang diubah.

## Implementasi bersama

`public/assets/js/volunova-activity-search.js` kini dipakai lintas peran; nama
berkas dan antarmuka `form.searchOverlay` dipertahankan agar kompatibel dengan
katalog. Form GET baru diberi `data-search-overlay="Label tombol"` dan dibungkus
`<search>`. Nilai awal `filter` selain `all` ditulis melalui
`data-search-default-filter`, misalnya `pending` pada publikasi dan pendaftar.
ID katalog lama tetap tersedia. ID overlay lain dibuat per instance formulir.

Skrip memindahkan formulir asli ke dialog, tanpa menduplikasi input atau menyalin
data pribadi ke tombol/ringkasan. Gaya dialog dipusatkan di
`public/assets/css/volunova-app.css`. Halaman cukup memuat skrip dengan `defer`;
katalog tetap memuatnya sebelum skrip kegiatan. Form POST keputusan, kehadiran,
pengelolaan akun dan Keluar tidak dipindahkan atau diubah.

Dialog memakai `showModal()`, judul bernama, autofocus pada kata kunci/pilihan
utama, dan tombol Tutup native `method=dialog`. Fokus, Esc, dan latar inert
ditangani browser. `closedby=any` merupakan peningkatan opsional; Tutup/Esc
tetap tersedia bila klik luar belum didukung. Kata kunci yang ditingkatkan
memakai text+role searchbox dan hint keyboard search agar Esc menutup dialog
tanpa lebih dahulu menghapus teks. Label, bantuan, radio, validasi dan nama
parameter formulir tetap dipertahankan.

Scroll berada di panel, dengan containment pada dialog dan backdrop. Tidak ada
penguncian overflow/position pada root. Browser yang belum mendukung containment
pada backdrop mungkin masih menggulir latar. Jika JavaScript, pemuatan skrip,
atau `showModal` tidak tersedia, formulir GET tetap tampil langsung di halaman.

## Verifikasi

Pengujian memakai Edge headless dan database uji terpisah di MySQL sementara
port 13308. Cakupan meliputi panel awal tertutup, fokus keyboard, Esc/Tutup/klik
luar, draft isian, pengiriman eksplisit, GET tanpa JavaScript, filter dan hidden
activity_id, reload/Kembali/Maju, validasi, serta axe pada panel terbuka.
Panel diperiksa pada lebar 320/390/768/1280 px, tinggi pendek 480 px, dan teks
200%. Screenshot mobile diperiksa secara visual.

Hasil akhir suite dan keterbatasan platform dicatat di [Audit UI](UI-AUDIT.md).
Firefox, Safari, perangkat nyata dan pembaca layar belum diuji. Pemeriksaan axe
bukan pernyataan kepatuhan WCAG penuh. Database utama tidak diubah.
