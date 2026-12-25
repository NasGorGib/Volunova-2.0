# Monitoring Kegiatan oleh Admin

**Pembaruan 25 Desember 2026:** status Selesai kini dihitung otomatis dari
jadwal pada setiap pembacaan untuk kegiatan yang sudah disetujui. Ringkasan,
filter dan daftar lintas peran diselaraskan; kegiatan berakhir keluar dari
katalog/beranda Volunteer, dengan Riwayat/sertifikat tetap tersedia.
Lihat [Status Kegiatan](STATUS-KEGIATAN.md) untuk aturan terbaru. Tidak ada
migrasi atau penulisan data dari GET; catatan hitungan status tersimpan pada
versi lama di bawah dibaca sebagai riwayat implementasi.


Implementasi 10 Desember 2026 mengacu pada FR-16 dan skenario #16 SRS Word.
Judul skenario sumber adalah Monitoring Sistem, tetapi alurnya memantau data
kegiatan. Fitur ini menjalankan tahap read-only yang dipilih pengguna:
pencarian/filter, ringkasan pendaftaran/kuota, kehadiran, dan sertifikat.
Dashboard publikasi serta Manajemen Pengguna tetap menjadi modul terpisah.

## Cara menggunakan

1. Login sebagai Admin, lalu pilih **Monitoring** pada sidebar atau
   **Monitoring Kegiatan** di dashboard.
2. Isi kata kunci judul/ringkasan, nama Organizer, status publikasi, status
   kegiatan, dan/atau rentang tanggal mulai. Semua filter yang diisi digabungkan.
3. Tekan **Tampilkan monitoring**. Radio tidak mengirim formulir secara otomatis.
   **Atur ulang filter** mengembalikan seluruh kegiatan yang masih tersedia.
4. Ringkasan hasil filter menunjukkan jumlah kegiatan menurut status draft,
   active, dan completed. Angka mencakup semua hasil, bukan hanya halaman ini.
5. Daftar berisi 20 kegiatan per halaman, dari waktu mulai terbaru. Gulir tabel
   untuk melihat seluruh kolom/baris, atau gunakan tautan halaman berikutnya.
6. Pilih **Lihat ringkasan** untuk informasi kegiatan dan seluruh ringkasan.
   **Kembali ke monitoring** mempertahankan filter dan halaman asal.
7. Waktu **Data per ... WIB** menunjukkan waktu pengambilan snapshot. Gunakan
   **Perbarui data** untuk mengambil keadaan terbaru. Ini bukan pembaruan realtime.

Formulir GET, navigasi daftar/detail, refresh, dan logout native tetap bekerja
tanpa JavaScript. Tabel menjadi kartu berlabel pada container sempit; tanpa
dukungan container query, tabel tetap dapat digulir dan difokuskan dengan keyboard.

## Lingkup dan makna hitungan

- Semua status publikasi/lifecycle dapat dipantau, termasuk draft dan ditolak.
  Kegiatan dengan deleted_at terisi tetap disembunyikan dari daftar/detail,
  sesuai aturan penghapusan yang sudah berlaku.
- Data lama tanpa pemilik tetap ditampilkan dengan penanda Tanpa akun pemilik.
  Filter Nama Organizer mencocokkan teks `activities.organizer`, bukan
  menetapkan/menebak pemilik berdasarkan kecocokan nama. Akun pemilik pada detail
  berasal dari organizer_id yang benar-benar tersimpan.
- Status lifecycle dan publikasi ditampilkan terpisah. Waktu yang sudah lewat
  tidak otomatis mengubah status menjadi completed ketika halaman dibaca.
- **Pendaftaran:** total pengajuan serta pending/accepted/rejected. Pengajuan
  pending dan accepted masing-masing memakai satu slot; rejected melepas slot.
  Kuota dicadangkan adalah pending + accepted, dengan sisa `max(0, kuota - dicadangkan)`.
- **Kehadiran:** hanya pendaftaran accepted yang dihitung dalam Hadir/Tidak
  hadir/Belum dicatat. Diterima tidak berarti Hadir. Belum dicatat juga mencakup
  peserta pada kegiatan yang belum berakhir. Kewenangan dan waktu pencatatan
  tetap mengikuti [Verifikasi Kehadiran](VERIFIKASI-KEHADIRAN.md).
- **Sertifikat:** jumlah active/revoked yang tersimpan pada pendaftaran kegiatan,
  dengan kecocokan pemilik sertifikat dan pemilik pendaftaran. Join sertifikat
  memakai unique registration award agar tidak menggandakan hitungan pengajuan.

Membuka monitoring tidak menyimpan keputusan, menulis kehadiran, menerbitkan/
menyinkronkan sertifikat, mengubah kuota, atau mengubah lifecycle. Perubahan
kehadiran yang dilakukan Organizer melalui alur yang sah terlihat pada refresh,
termasuk pencabutan/pemulihan sertifikat yang menyertainya.

Data yang ditampilkan merupakan informasi kegiatan dan jumlah agregat.
Tidak ada identitas individu pendaftar, password/hash, NIM, telepon, email,
nomor/file sertifikat, token pembuatan/operasi, atau snapshot audit di respons.
Unduhan sertifikat tetap privat untuk Volunteer pemilik. Tidak ada ekspor,
mutasi peserta, pengaturan akun, atau monitoring infrastruktur/uptime pada tahap ini.

## Kontrak HTTP

`GET admin-monitoring.php` menampilkan HTML; `Accept: application/json` memilih
JSON. Role Admin diperiksa dari database melalui `requireAccountRole`, bukan
parameter atau role sesi lama. Respons privat memakai `Cache-Control: no-store`.

| Parameter | Aturan |
| --- | --- |
| `q` | Opsional, UTF-8 valid maksimal 100 karakter; sebagian judul/ringkasan. |
| `organizer` | Opsional, teks valid maksimal 150 karakter; sebagian nama pada kegiatan. |
| `publication_status` | `all` (default), `draft`, `pending`, `approved`, `rejected`. |
| `status` | `all` (default), `draft`, `active`, `completed`. |
| `tanggal_dari`, `tanggal_sampai` | Opsional, tanggal kalender valid `YYYY-MM-DD`, tahun 1000–9999; awal tidak melewati akhir. |
| `page` | Integer 1–1.000.000; default 1; melampaui hasil terakhir dikembalikan ke halaman terakhir. |
| `id` | Opsional, integer positif maksimal 4.294.967.295 untuk detail. Filter/page menjadi konteks tautan kembali. |

Spasi tepi teks dibuang; array, UTF-8 tidak valid, karakter kontrol, status,
tanggal, dan angka tidak valid ditolak. Tanggal membatasi **waktu mulai dalam
WIB**, dari 00:00:00 hingga 23:59:59 inklusif, sesuai presisi DATETIME skema.
Pencarian memakai prepared statements dan `LIKE ... ESCAPE '!'`; `%`, `_`,
`!`, backslash dan teks SQL diperlakukan literal. Perbandingan tanggal langsung
pada kolom, tanpa membungkusnya dengan DATE().

JSON daftar berisi `activities`, `stats`, `filters`, `total`, `page`, `pages`,
`as_of`, dan `as_of_label`. Detail memakai `activity` beserta konteks filter/page
dan waktu snapshot. Setiap kegiatan memiliki informasi yang dipilih eksplisit
serta `registrations`, `quota`, `attendance`, dan `certificates`.
Urutan stabil adalah mulai_at DESC, id DESC.

Sukses 200. Kesalahan: 401 sesi, 403 role, 404 kegiatan tidak ada/terhapus,
405 metode selain GET, 422 `INVALID_MONITORING_FILTER`, dan 500
`MONITORING_FAILED`. Pesan SQL hanya dicatat pada log server. Error input
menyediakan tautan kembali/reset; error server menyediakan retry yang membawa
konteks query/detail semula.

## Struktur dan konsistensi

| Berkas | Tanggung jawab |
| --- | --- |
| `public/admin-monitoring.php` | Metode, autentikasi/otorisasi, HTML/JSON. |
| `app/controllers/ActivityMonitoringController.php` | Koordinasi baca dan pemetaan kesalahan. |
| `app/models/ActivityMonitoring.php` | Validasi, filter, paginasi, snapshot read-only, DTO dan hitungan. |
| `app/views/activity-monitoring.php` | Form, daftar/detail, ringkasan dan keadaan gagal/kosong. |
| `public/assets/css/volunova-monitoring.css` | Form dan tabel responsif dengan header sticky/region gulir. |
| `app/views/admin-navigation.php`, `admin-dashboard.php` | Titik masuk dan halaman aktif. |

Model memakai transaksi read-only dengan REPEATABLE READ untuk menjaga
konsistensi metadata, hitungan, serta halaman. NOW() database menyediakan waktu
snapshot; setiap kegagalan di-rollback. Agregasi peserta/sertifikat dibatasi ke
ID kegiatan pada halaman (maksimal 20), melalui satu query GROUP BY, sehingga
tidak ada query ringkasan per baris dan tidak perlu mengagregasi seluruh
pendaftaran untuk setiap halaman. Nilai ditampilkan melalui escape HTML.

```mermaid
classDiagram
    ActivityMonitoringController --> ActivityMonitoring
    class ActivityMonitoringController {
        +read(query) array
    }
    class ActivityMonitoring {
        +read(query) array
        -validate(query) array
        -conditions(filters) array
        -withSummaries(rows) array
    }
```

Tidak ada migrasi, dependensi frontend baru, atau perubahan database utama.
Fitur menggunakan skema sampai migrasi 009 yang sudah tersedia.

## Verifikasi 10 Desember 2026

```powershell
npm.cmd --prefix tests/ui run monitoring
```

**15 kelompok pemeriksaan lulus**, termasuk delapan keadaan axe: daftar,
filter gabungan, detail ringkasan, hasil kosong, query invalid, kegiatan terhapus,
kegagalan DB, dan tidak ada kegiatan yang bisa dipantau. Integrasi memeriksa
role/sesi/metode, privasi, semua status, data lama, soft deletion, literal
SQL/LIKE, tanggal inklusif sampai tengah malam, validasi, paginasi stabil,
angka tanpa duplikasi akibat sertifikat, dan hash tujuh tabel tetap sama
selama rangkaian GET. Koreksi kehadiran memakai model Organizer yang nyata
dan mencabut sertifikat; monitoring berikutnya mencerminkan hasil tanpa mutasi.

Browser menguji keyboard, fokus submit di atas navigasi mobile, label menu
Admin yang tetap di dalam tombol, input/caption, region gulir, URL/detail/
kembali/paginasi, konten berbahaya dan Organizer 150 karakter, alur tanpa
JavaScript dan logout ber-CSRF. Layout diperiksa pada 320/390/768/1280 px
dengan teks normal/200%; screenshot mobile diperiksa secara visual.

Regresi lulus: publikasi 21, Manajemen Pengguna 16, kehadiran 20, sertifikat 13
kelompok, ditambah audit UI bersama tujuh halaman. Sintaks PHP/JS dan alias
Apache halaman/CSS diperiksa. Semua pengujian integrasi memakai database unik
bertoken pada MySQL sementara port 13308; hasil dan screenshot berada di
`tmp/monitoring-tests/`.

Browser yang diuji adalah Edge headless dengan zona America/Los_Angeles untuk
memeriksa label WIB. Firefox/Safari, perangkat nyata, pembaca layar, uji bersama
pengguna, dan beban/target NFR belum diuji. Axe bukan bukti kepatuhan WCAG penuh.
