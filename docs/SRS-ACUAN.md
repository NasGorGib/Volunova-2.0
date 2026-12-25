# Acuan SRS Volunova dan Perbedaan Implementasi

Perbaikan status otomatis 25 Desember 2026 menindaklanjuti permintaan pengguna
setelah pengujian positif: status aktif/disetujui yang sudah berakhir ditampilkan
Selesai, termasuk hitungan/filter Admin, beranda/list/detail Organizer, dan
ringkasan direktori. Katalog/beranda Volunteer menyembunyikannya; Riwayat serta
sertifikat dipertahankan. Jam DB dan fallback waktu mulai tetap menjadi acuan.
Lihat [Status Kegiatan](STATUS-KEGIATAN.md). Ini perluasan perilaku FR-03/FR-09/
FR-16 yang diminta pengguna, bukan aturan otomatis yang disimpulkan dari SRS.


Pembaruan terbaru 25 Desember 2026: FR-15/skenario #18 kini mencakup pengajuan
verifikasi KTM oleh Volunteer/Organizer. Satu foto sisi depan JPG/PNG/WebP 2 MB,
profil lengkap, peninjauan manual Admin, penolakan wajib alasan dan pengajuan
ulang. Foto hanya untuk pemilik/Admin saat pending dan dihapus sesudah keputusan
atau perubahan profil; riwayat tetap tersimpan. Verifikasi lama dicabut sekali
saat migrasi 014 agar diajukan ulang. Ini keputusan baru pengguna, menggantikan
pilihan tanpa dokumen pada riwayat 10 Desember. Verifikasi tetap penanda,
status aktif tetap mengatur akses. Lihat [Verifikasi KTM](VERIFIKASI-KTM.md).
Ide peta FR-07 dibatalkan pengguna dari rencana aktif pada 25 Desember;
lokasi tetap teks. SRS sumber tidak diubah.

SRS Word menjadi referensi kebutuhan dan rancangan pengembangan Volunova
berikutnya. Selisih pada pembacaan awal **dicatat dan ditunda**, sesuai permintaan
pengguna pada 4 Desember 2026. Pengguna kemudian meminta implementasi Mendaftar
Kegiatan; status FR-03, FR-06, dan FR-08 diperbarui untuk pekerjaan tersebut.
Selisih lain tetap ditunda.

Pembaruan 6 Desember 2026 menambahkan pemilihan peran Volunteer/Organizer
sebagai fondasi peninjauan pendaftaran. Sesuai pilihan pengguna, satu akun
memiliki satu peran tetap. Ini menindaklanjuti kelas pengguna SRS, bukan
verifikasi identitas akun atau kepemilikan kegiatan. Rincian ada di
[Panduan Peran Akun](PERAN-AKUN.md).

Pembaruan berikutnya pada 6 Desember 2026 menambahkan pembuatan kegiatan milik
akun Organizer. Pengguna memilih penyimpanan sebagai draft dan istilah Organizer
menggantikan Penyelenggara pada aplikasi. Draft belum dipublikasikan; persetujuan
dan notifikasi Admin pada skenario #7 masih ditunda. Rinciannya ada di
[Panduan Menambah Kegiatan](MENAMBAH-KEGIATAN.md). Istilah/judul sumber SRS
di bawah tetap dipertahankan sebagai rujukan dokumen asli.

Pembaruan 7 Desember 2026 menyediakan role Admin melalui CLI, dashboard dasar,
serta pengajuan dan persetujuan/penolakan publikasi kegiatan. Status peninjauan
terpisah dari lifecycle dan hanya approved yang tersedia bagi Volunteer.
Rincian serta batas fitur: [Admin dan Publikasi](ADMIN-PUBLIKASI.md).

Pembaruan 8 Desember 2026 menyediakan FR-18 dan keputusan pendaftaran pada isi
skenario #8. Pilihan pengguna: hanya sebelum kegiatan dimulai, termasuk setelah
batas pendaftaran, serta alasan penolakan wajib dan terlihat oleh pengaju.
Lihat [Verifikasi Pendaftaran](VERIFIKASI-PENDAFTARAN.md). Judul asli #8
dipertahankan sebagai catatan ambiguitas sumber.

Pembaruan berikutnya pada 8 Desember 2026 melaksanakan FR-10/skenario #10.
Pengguna memilih pencatatan setelah waktu selesai, atau sejak mulai jika selesai
kosong, dan koreksi dengan audit. Status peserta harus accepted; kuota tetap.
Lihat [Verifikasi Kehadiran](VERIFIKASI-KEHADIRAN.md).

Pembaruan berikutnya pada 8 Desember 2026 melaksanakan FR-19/skenario #19.
Pengguna memilih hanya pendaftaran diterima pada kegiatan yang sudah berakhir,
dengan status Hadir/Tidak hadir/Belum dicatat. Lihat
[Riwayat Kegiatan](RIWAYAT-KEGIATAN.md). Ini tidak menambah tabel atau mutasi.

Pembaruan Sertifikat/XP pada 8 Desember 2026 melaksanakan FR-11 dan fondasi
gamifikasi. Pilihan pengguna: otomatis untuk accepted/Hadir setelah berakhir,
100 XP tetap, dicabut/ditarik saat Tidak hadir dan dipulihkan sekali saat kembali
Hadir. Keputusan tersebut kemudian **dibatalkan untuk XP** oleh pengguna pada
hari yang sama: XP/ledger/menu Peringkat dihapus, sertifikat tetap mengikuti
kehadiran tanpa poin. Lihat [Sertifikat](SERTIFIKAT.md). Sumber SRS tidak diubah.

Penataan folder 6 Desember 2026 memindahkan halaman/endpoint ke `public/` serta
model/controller ke `app/` tanpa mengubah status use case. Pemetaan lokasi
lama tersedia di [README](../README.md).

Pembaruan 10 Desember 2026 melanjutkan Manajemen Pengguna: Admin dapat
mengaktifkan/menonaktifkan akun non-Admin dan meninjau verifikasi profil.
Pengguna memilih tanpa unggah/pengajuan baru; verifikasi hanya penanda,
sedangkan Nonaktif menolak login/sesi lama. Perubahan profil memerlukan
peninjauan ulang. Riwayat keputusan tersimpan; ubah/hapus akun dan perubahan
role belum disediakan. Lihat [Status dan Verifikasi Akun](STATUS-VERIFIKASI-AKUN.md).

Permintaan 24 Desember 2026 menambahkan notifikasi persisten dalam aplikasi
untuk ketiga peran, header identitas akun statis di kanan atas, dan pengubahan
foto profil. Pengguna memilih tanpa email/push dan JPG/PNG/WebP maksimal 2 MB
dengan fallback inisial. Sidebar, bahasa Indonesia dan Beranda dipertahankan.
Notifikasi memperluas feedback NFR-14 serta pengajuan/keputusan pada skenario
#7; ringkasan akun dan foto mengikuti permintaan produk terbaru, tanpa membuat
FR baru seolah berasal dari Word. Migrasi 013 menambah user_notifications dan
user_photos tanpa merekayasa notifikasi historis. Rincian kontrak, kelas dan
verifikasi: [Notifikasi dan Foto Profil](NOTIFIKASI-FOTO-PROFIL.md).

Revisi navigasi 25 Desember 2026 memindahkan Notifikasi dan badge belum dibaca
ke sidebar ketiga peran, lalu pengguna membatalkan posisi itu dan meminta
kembali ke header di sebelah identitas akun. Implementasi terakhir mengikuti
pengembalian tersebut, dengan ikon/aset yang konsisten pada PHP/JS. Tombol Lihat
kegiatan tersedia pada riwayat kosong tetap dihapus. Perubahan ini hanya
presentasi dan navigasi, tanpa mengubah aturan notifikasi atau kriteria FR-19.

Revisi berikutnya menghapus menu Dashboard Admin yang menduplikasi Beranda.
Ringkasan dan antrean pada admin.php tetap ada dengan nama antarmuka Beranda
Admin; PHP/JS, breadcrumb dan tautan kembali disamakan. Ini penyederhanaan
navigasi, bukan penghapusan monitoring, ringkasan atau persetujuan publikasi.

Revisi 25 Desember 2026 memperbarui tampilan beranda Volunteer: banner hijau,
ringkasan kegiatan mendatang dan enam kegiatan mulai terdekat, serta pencarian
overlay menuju katalog lengkap. Pilihan terakhir pengguna menunda ilustrasi
hingga fitur foto kegiatan Organizer dikerjakan; bookmark tidak dibuat.
Pratinjau ini memakai FR-03/FR-05 yang sudah ada dan bukan pengaktifan kembali
FR-12 Rekomendasi. Tidak ada migrasi atau perubahan aturan pendaftaran/publikasi.
Rancangan lokal dan hasil uji: [Beranda Volunteer](BERANDA-VOLUNTEER.md).

## Lingkup aktif setelah revisi pengguna

Beranda Organizer diperbarui atas pilihan pengguna 25 Desember 2026: banner hijau
tanpa ilustrasi, enam kegiatan terbaru milik akun dengan filter publikasi dan
angka menunggu verifikasi/diterima yang terpisah. Dropdown Kegiatan menyediakan
Tambah Kegiatan, Kegiatan Saya dan Buka Daftar Kegiatan. Pratinjau tetap privat/
read-only; pembuatan draft dan persetujuan Admin tidak berubah. Rancangan kelas,
kontrak dan hasil uji: [Beranda Organizer](BERANDA-ORGANIZER.md). Ini bukan
penambahan FR atau pengaktifan semua fitur gambar referensi.

Pada **10 Desember 2026**, pengguna mengeluarkan fitur berikut dari rencana
pengembangan Volunova:

- **Leaderboard / Lihat Leaderboard:** FR-13, skenario #13.
- **Penukaran XP menjadi reward / Tukar Reward:** FR-14, skenario #14.
- **Manajemen Reward oleh Admin:** FR-17, skenario #17.
- **Bagikan Pencapaian:** skenario #12, tanpa FR tersendiri.

Keempatnya **dihapus dari lingkup**, bukan pekerjaan tertunda atau backlog.
Jangan menghitungnya sebagai kekurangan terhadap rencana aktif, menjadikannya
opsi pekerjaan berikutnya, atau mengimplementasikannya kembali tanpa keputusan
baru pengguna. Ini melanjutkan pembatalan sistem XP pada 8 Desember 2026.
Sertifikat digital tetap termasuk fitur aplikasi.

Pada **24 Desember 2026**, pengguna juga meminta penghapusan **Rekomendasi
Kegiatan (FR-12)** karena belum relevan untuk dikembangkan. Menu, kartu beranda,
halaman/API, model, controller dan algoritme rekomendasi dihapus dari aplikasi.
FR-12 tidak lagi masuk lingkup aktif atau daftar pekerjaan berikutnya. Kategori
dan filter FR-05 tetap tersedia; data profil, riwayat dan kategori dipertahankan.
Penjelasan SRS asli serta catatan implementasi/audit lama merupakan riwayat,
bukan izin untuk menambahkan fitur tersebut kembali.

Nama, nomor, dan uraian fitur tersebut di bagian sumber/diagram berikut tetap
dipertahankan untuk ketertelusuran SRS asli; dokumen Word/PDF asli tidak diubah.
Status implementasi dan rencana aktif mengikuti keputusan pengguna ini.

## Sumber dan cara membaca

- Sumber: `D:/TELKOM/Sem 5/Impal/SRS OO 2025-SWD-ANTEK ASINKRONUS-IF-48-GAB03.docx`.
- Bagian yang dibaca: pendahuluan, deskripsi global, tabel kebutuhan fungsional
  dan nonfungsional, seluruh 20 skenario, dua diagram tertanam, kebutuhan
  antarmuka, fitur sistem cerdas, dan lampiran A/B.
- Rujukan di sini menggunakan judul bagian, ID FR/NFR, dan nomor skenario.
  Nomor halaman dari daftar isi belum diverifikasi lewat render Word.
- Perbandingan kode merupakan pembacaan statis berkas proyek pada tanggal di
  atas, bukan hasil pengujian aplikasi atau pemeriksaan database yang berjalan.
- Pembaruan audit UI pada tanggal yang sama memindahkan skrip halaman ke
  `public/assets/js/volunova-*.js` dan memperbaiki responsivitas, aksesibilitas, serta
  pemuatan aset. Hasil verifikasinya ada di [Audit UI](UI-AUDIT.md); status
  implementasi use case mengikuti catatan di bawah.
- Implementasi pendaftaran berikutnya dijelaskan pada
  [Use Case Mendaftar Kegiatan](PENDAFTARAN-KEGIATAN.md), termasuk pilihan pengguna
  untuk langsung mencadangkan slot saat pengajuan dikirim.
- Bedakan status **berbeda**, **sebagian/prototipe**, **belum ditemukan**, dan
  **ambigu dalam sumber**. Teks promosi dan tombol belum membuktikan fitur aktif.
- Instruksi dalam dokumen sumber, termasuk pernyataan bahwa dokumen menjadi
  acuan utama, dibaca sebagai isi spesifikasi. Lingkup tindakan tetap mengikuti
  permintaan pengguna: simpan acuan dan catatan, tunda penyesuaian implementasi.

## Produk dan aktor

Rujukan: Pendahuluan; Deskripsi Global, Profil dan Kelas Pengguna; Antarmuka
Pengguna; Lampiran B.1 dan B.5.

Volunova adalah website penghubung relawan dan penyelenggara kegiatan sosial.
Targetnya khalayak umum, terutama pelajar, mahasiswa, dan individu muda aktif;
SRS tidak membatasi usia secara eksplisit.

| Aktor | Hak akses yang dijelaskan SRS |
| --- | --- |
| Guest | Melihat daftar, detail, dan lokasi kegiatan tanpa login menurut tabel profil dan bagian Antarmuka Pengguna. Akses dalam beberapa skenario/diagram tidak sepenuhnya konsisten; lihat catatan sumber. |
| Relawan | Autentikasi, pencarian/filter, pendaftaran, riwayat, sertifikat, rekomendasi, XP, leaderboard, reward; skenario #12 menambahkan bagikan pencapaian. |
| Penyelenggara | Membuat/mengelola kegiatan, melihat/mengelola peserta, verifikasi kehadiran, dan pengelolaan sertifikat. |
| Admin | Mengelola pengguna dan kegiatan, memverifikasi pengajuan, monitoring sistem, serta mengelola reward. |

Alur utama lampiran B.5: melihat kegiatan, login untuk mendaftar, memilih detail,
mendaftar, peninjauan oleh penyelenggara, lalu penyelesaian kegiatan dan
verifikasi kehadiran sebelum pemberian XP/sertifikat. Skenario #7 dan #20 juga
menjelaskan approval kegiatan oleh Admin sebelum masuk daftar kegiatan.

## Kebutuhan fungsional dan keadaan kode

Rujukan: Deskripsi Rinci Perangkat Lunak, Kebutuhan Fungsional (19 baris).
Selisih yang belum ditindaklanjuti pada tabel tetap **ditunda**. Penanda
implementasi hanya berlaku untuk lingkup yang benar-benar telah dibuat.

| ID | Kebutuhan SRS | Keadaan kode yang dibaca dan selisih yang dicatat |
| --- | --- | --- |
| FR-01 | Login menggunakan akun Google. | **Berbeda/sebagian:** `login.php` memakai username/email, password hash, dan sesi PHP. Form `volunova-login.html` belum memuat login Google. Login manual juga diizinkan skenario #1. |
| FR-02 | Registrasi otomatis dari data Google pada login pertama. | **Berbeda:** `register.php` dan `volunova-register.html` menggunakan form manual; setelah berhasil diarahkan ke login. Skenario #2 sendiri masih menjelaskan form manual. |
| FR-03 | Melihat daftar kegiatan. | **Diimplementasikan sebagai prasyarat pendaftaran:** `kegiatan.php`, `ActivityController`, dan `Activity` mengambil kegiatan active dari MySQL. Daftar menampilkan kuota tersedia, penanda ditutup/penuh, dan pengajuan akun yang login. Akses Guest tetap ditunda. |
| FR-04 | Mencari kegiatan berdasarkan kata kunci. | **Diimplementasikan 9 Desember 2026:** pencarian judul/ringkasan/Organizer melalui query berparameter pada katalog kegiatan active/approved, dengan hasil kosong dan pemulihan kegagalan. Lihat [Panduan Pencarian](PENCARIAN-KEGIATAN.md). |
| FR-05 | Filter kegiatan berdasarkan kategori, lokasi, dan tanggal. | **Diimplementasikan dalam batas akses saat ini:** kategori ditambahkan 10 Desember 2026 dan digabung dengan lokasi/tanggal WIB/kata kunci, reset, URL dan fallback GET. Enam kategori tunggal dipilih pengguna; data lama tetap NULL. Akses Guest/UI Admin tidak diperluas untuk menyamakan aktor SRS. Lihat [Kategori dan Filter](KATEGORI-KEGIATAN.md). |
| FR-06 | Detail meliputi deskripsi, waktu, kuota, dan lokasi. | **Diimplementasikan sebagai prasyarat pendaftaran:** detail diambil dari database melalui `kegiatan.php?id=ID`, termasuk waktu WIB, batas pendaftaran, kuota, dan pengajuan milik akun yang login. Peta tetap belum dibuat. |
| FR-07 | Peta lokasi kegiatan dan pembukaan navigasi eksternal. | **Dikeluarkan dari rencana aktif oleh pengguna pada 25 Desember 2026** setelah sempat ditunda. Lokasi tetap teks; jangan menambahkan peta/koordinat/navigasi tanpa permintaan baru. |
| FR-08 | Relawan yang login mendaftar dengan mempertimbangkan kuota. | **Diimplementasikan:** POST memeriksa sesi, CSRF, ID, profil lengkap, status/waktu kegiatan, duplikasi, dan kuota. Transaksi mengunci kegiatan dan menyimpan pending. Pending/accepted sama-sama memakai kuota sesuai pilihan pengguna. Status terlihat lagi setelah reload. Sejak 6 Desember 2026 hanya akun berperan Volunteer yang dapat mengajukan; Organizer ditolak oleh server. |
| FR-09 | Penyelenggara membuat, mengubah, menghapus kegiatan. | **Diimplementasikan dalam batas pilihan pengguna:** tambah, lihat, ubah/hapus draft atau rejected milik akun, serta perbaikan dan pengajuan ulang. Pending/approved/active/completed dikunci; semua riwayat pendaftaran menghalangi ubah/hapus. Keputusan disimpan melalui snapshot audit, penghapusan menyembunyikan baris. Publikasi tetap memerlukan Admin. Notifikasi eksternal belum dibuat. Lihat [Manajemen Kegiatan](MANAJEMEN-KEGIATAN.md). |
| FR-10 | Penyelenggara memverifikasi kehadiran peserta. | **Diimplementasikan:** Organizer pemilik mencatat Hadir/Tidak hadir untuk peserta accepted setelah waktu selesai (fallback mulai), dapat mengoreksi dengan versi/audit. Volunteer melihat hasil sendiri. Terpisah dari penerimaan pada skenario #8. |
| FR-11 | Sertifikat digital bagi peserta yang menyelesaikan kegiatan. | **Diimplementasikan:** penghargaan/snapshot dan unduhan PDF privat otomatis setelah accepted/Hadir pada kegiatan approved yang sudah berakhir. Dicabut/dipulihkan mengikuti koreksi, tanpa XP; aturan 100 XP sebelumnya dibatalkan pengguna. |
| FR-12 | Rekomendasi berdasarkan preferensi, histori, dan lokasi. | **Dihapus dari aplikasi dan lingkup aktif atas permintaan pengguna 24 Desember 2026.** Implementasi tahap pertama 10 Desember sudah dihapus, termasuk menu, halaman/API dan algoritme. Kategori/filter tetap digunakan untuk FR-05. Definisi sumber dipertahankan untuk ketertelusuran; bukan backlog aktif. |
| FR-13 | Leaderboard berdasarkan XP. | **Dihapus dari rencana oleh pengguna 10 Desember 2026.** XP/menu Peringkat sudah dihapus sebelumnya. Bukan backlog; definisi sumber dipertahankan sebagai catatan. |
| FR-14 | Penukaran XP menjadi reward. | **Dihapus dari rencana oleh pengguna 10 Desember 2026.** Penukaran/katalog reward bukan backlog dan tidak akan ditambahkan dalam lingkup aktif. |
| FR-15 | Admin melihat dan mengelola pengguna. | **Tahap kedua 10 Desember 2026:** direktori/detail/ringkasan dan filter peran/status/verifikasi; Admin mengaktifkan/menonaktifkan akun non-Admin serta memberi/mencabut verifikasi lewat peninjauan profil, dengan alasan/audit/versi dan pencabutan sesi. Revisi 25 Desember: wajib pengajuan KTM sisi depan dan keputusan Admin, penolakan beralasan/pengajuan ulang; foto dihapus setelah keputusan. Verifikasi lama wajib diajukan ulang sekali (migrasi 014). Verifikasi tetap penanda, perubahan profil membatalkan tanda/pengajuan pending. Ubah/hapus akun dan perubahan role belum disediakan. Lihat [Verifikasi KTM](VERIFIKASI-KTM.md). Lihat [Status dan Verifikasi Akun](STATUS-VERIFIKASI-AKUN.md). |
| FR-16 | Admin memonitor seluruh kegiatan. | **Diimplementasikan tahap read-only pada 10 Desember 2026:** halaman Monitoring terpisah menampilkan daftar/detail kegiatan belum dihapus, pencarian judul/ringkasan, filter Organizer/publikasi/lifecycle/tanggal mulai WIB, paginasi, serta hitungan pengajuan/kuota, kehadiran accepted dan sertifikat. Snapshot/waktu DB konsisten; tidak ada mutasi. Monitoring infrastruktur tidak menjadi isi skenario #16 yang sebenarnya memantau kegiatan. Lihat [Monitoring Kegiatan](MONITORING-KEGIATAN.md). |
| FR-17 | Admin menambah, mengubah, dan menghapus reward. | **Dihapus dari rencana oleh pengguna 10 Desember 2026.** Modul manajemen reward bukan backlog. |
| FR-18 | Penyelenggara melihat peserta kegiatan miliknya. | **Diimplementasikan:** daftar/detail pengajuan kegiatan milik Organizer, filter status, paginasi, identitas/profil terbatas, dan keputusan diterima/ditolak. FR-18 bukan skenario #18. |
| FR-19 | Melihat riwayat kegiatan yang pernah diikuti. | **Diimplementasikan:** halaman Riwayat Volunteer membaca pendaftaran accepted milik akun pada kegiatan approved active/completed yang sudah berakhir; status kehadiran, filter, ringkasan, paginasi, dan pesan kosong. Belum dicatat tidak dianggap Hadir/Tidak hadir. |

## Peta skenario use case

Rujukan: Pemodelan Analisis, Usecase Scenario #1 sampai #20. Nomor skenario
tidak sama dengan ID FR. Judul sumber dipertahankan walaupun ada ketidaksesuaian.

| Skenario | Judul sumber | Isi penting atau kaitan kebutuhan |
| --- | --- | --- |
| #1 | Login Pengguna | Alur normal form manual; alternatif Continue with Google atau pembatalan. Terkait FR-01. |
| #2 | Registrasi Pengguna | Deskripsi manual atau Google, alur normal form manual. Terkait FR-02. |
| #3 | Lihat Kegiatan | Mengambil daftar dari database; pesan saat kosong. FR-03. |
| #4 | Cari Kegiatan | Kata kunci dan pesan saat hasil tidak ditemukan. FR-04. |
| #5 | Filter Kegiatan | Kategori, lokasi, tanggal dan hasil kosong. FR-05. |
| #6 | Lihat Detail Kegiatan | Mengambil detail dari database; deskripsi, waktu, kuota, lokasi. FR-06. |
| #7 | Menambah Kegiatan | Penyelenggara mengajukan kegiatan; Admin menerima/menolak. Bagian dari FR-09 dan berkaitan dengan #20. |
| #8 | Verifikasi Kehadiran | Isinya menerima/menolak ajuan pendaftaran dan mengurangi kuota role setelah diterima. Secara makna adalah verifikasi pendaftaran; jangan digabung otomatis dengan #10. |
| #9 | Manajemen Kegiatan | Tambah/ubah/hapus dan validasi penyimpanan. FR-09. |
| #10 | Verifikasi Kehadiran | Menandai dan menyimpan kehadiran peserta terdaftar setelah kegiatan berlangsung. FR-10. |
| #11 | Lihat Lokasi Kegiatan | Tombol Buka Lokasi menampilkan peta dan koordinat. FR-07. |
| #12 | Bagikan Pencapaian | Sumber: relawan menyalin gambar peringkat/skor dari leaderboard, tanpa FR tersendiri. **Dihapus dari rencana pengguna 10 Desember 2026.** |
| #13 | Lihat Leaderboard | Sumber: mengurutkan total poin dan menentukan peringkat, FR-13. **Dihapus dari rencana pengguna 10 Desember 2026.** |
| #14 | Tukar Reward | Sumber: periksa XP, kurangi poin, catat transaksi; gagal jika poin kurang atau update gagal, FR-14. **Dihapus dari rencana pengguna 10 Desember 2026.** |
| #15 | Manajemen Pengguna | Admin melihat/mengubah/menghapus pengguna. FR-15. |
| #16 | Monitoring Sistem | Isi alur memonitor kegiatan pada dashboard Admin. Terkait FR-16 bernama Monitoring Kegiatan. |
| #17 | Manajemen Reward | Sumber: Admin menambah/mengubah/menghapus reward, FR-17. **Dihapus dari rencana pengguna 10 Desember 2026.** |
| #18 | Kelola Data User | Admin menampilkan status verifikasi dan role serta mengelola pengajuan. Bertumpang tindih dengan #15; bukan FR-18 Daftar Peserta. |
| #19 | Riwayat Kegiatan | Riwayat akun yang login dan pesan saat kosong. FR-19. |
| #20 | Kelola Data Kegiatan | Admin meninjau status lalu menerima/menolak pengajuan kegiatan. Terkait #7 serta lingkup pengelolaan/monitoring kegiatan. |

FR-08 Pendaftaran, FR-11 Sertifikat, FR-12 Rekomendasi, dan FR-18 Daftar Peserta
tidak masing-masing memiliki skenario mandiri dengan nama yang sama dalam 20
tabel. Beberapa tercakup dalam narasi, diagram, atau langkah skenario lain.
Jangan menyimpulkan jumlah skenario adalah jumlah kebutuhan fungsional.

## Kebutuhan nonfungsional

Rujukan: Kebutuhan Non-Fungsional. Ini adalah **target SRS**, bukan hasil ukur
atau pernyataan bahwa implementasi sekarang sudah memenuhinya.

| ID | Target |
| --- | --- |
| NFR-01 | SUS minimal 70 untuk usability. |
| NFR-02 | Respons setiap request maksimal 3 detik pada kondisi normal. |
| NFR-03 | Keberhasilan operasi minimal 95% tanpa error pada penggunaan normal. |
| NFR-04 | Availability minimal 95% dari waktu operasional bulanan. |
| NFR-05 | Autentikasi OAuth 2.0 Google dan data pengguna tidak disimpan tanpa izin. |
| NFR-06 | Enkripsi transmisi menggunakan HTTPS. |
| NFR-07 | Kompatibel dengan Chrome, Firefox, dan Safari modern. |
| NFR-08 | Desktop, laptop, dan smartphone tanpa kehilangan fungsi utama. |
| NFR-09 | Menangani minimal 1000 pengguna aktif bersamaan. |
| NFR-10 | Kode modular, mudah diperbaiki dan dikembangkan. |
| NFR-11 | Integrasi Google Authentication API dan Google Maps API. |
| NFR-12 | Kegiatan, lokasi, dan informasi pengguna akurat sesuai data tersimpan. |
| NFR-13 | Konsistensi data, terutama pendaftaran dan pengelolaan XP. |
| NFR-14 | Feedback/notifikasi berhasil atau gagal atas setiap aksi pengguna. |
| NFR-15 | Bahasa Indonesia sebagai bahasa utama antarmuka. |

Penerapan Google OAuth/Maps belum ditemukan dalam kode yang diperiksa. Data
kegiatan kini diambil dari database, termasuk draft milik akun Organizer.
Feedback tersedia pada formulir, halaman hasil, dan toast.
Performa, SUS, availability, kapasitas, kompatibilitas perangkat/browser, dan
konfigurasi HTTPS belum diukur dalam pembacaan ini.

## Rancangan kelas dan data

Rujukan: Class Diagram tertanam; Lampiran B.2-B.4.

- Diagram menunjukkan `User` dengan turunan `Guest` dan `RegisteredUser`;
  `Relawan`, `Penyelenggara`, serta `Admin` merupakan turunan `RegisteredUser`.
  Kelas domain lainnya: `Kegiatan`, `Sertifikat`, `Reward`, dan `Leaderboard`.
- `Kegiatan` memuat ID kegiatan, ID penyelenggara, judul, deskripsi, tanggal,
  kuota, dan lokasi. `Sertifikat` memuat ID, nomor seri, nama kegiatan/penerima,
  tanggal terbit, dan total XP. `Reward` memuat ID, nama, dan harga poin.
- Diagram menghubungkan penyelenggara dengan kegiatan/sertifikat, relawan
  dengan kegiatan/sertifikat/reward/leaderboard, dan Admin dengan kegiatan/reward.
  Detail atribut, method, dan kardinalitas perlu dirujuk ke diagram asli saat
  bagian tersebut dikerjakan; jangan memaksakan inheritance ke kode yang ada.
- Lampiran B.2 juga menyebut kelas `Pendaftaran`; kelas ini tidak ditampilkan
  sebagai kotak tersendiri pada diagram tertanam.
- Lampiran B.3 menyebut calon entitas `users`, `activities`, `registrations`,
  `certificates`, `rewards`, `reward_transactions`, dan `xp_histories`.
  Narasinya menggunakan kata "dapat meliputi", sehingga bukan DDL final.
- Lampiran B.4: satu penyelenggara memiliki banyak kegiatan, satu kegiatan
  memiliki banyak pendaftaran, relawan mengikuti banyak kegiatan melalui
  pendaftaran, serta pengguna memiliki riwayat XP dan transaksi reward.
- Skema proyek sekarang mendefinisikan `users`, `profiles`, `activities`, dan
  `activity_registrations`. Model `Activity`/`ActivityRegistration` serta
  controller kegiatan/pendaftaran ditambahkan untuk use case ini. Tabel
  `activity_registrations` merealisasikan konsep pendaftaran yang disebut SRS.
- Kolom `users.role` kini tersedia untuk Volunteer/Organizer. `activities`
  memiliki `organizer_id` dengan foreign key ke akun; nama Organizer dari data
  lama dipertahankan tanpa menganggapnya bukti kepemilikan. Diagram terbaru
  tersedia di [Panduan Menambah Kegiatan](MENAMBAH-KEGIATAN.md).
- Snapshot sertifikat tersimpan pada participation_awards. Revisi pengguna
  menghapus xp_transactions/xp_amount melalui migrasi 008 tanpa menghapus
  sertifikat. Status/verifikasi akun kini tersedia lewat peninjauan profil Admin;
  tabel/modul reward
  dikeluarkan dari rencana pengguna pada 10 Desember 2026.
  Diagram implementasi tambahan
  tersedia pada panduan pendaftaran; diagram asli Word tidak diubah.
- Perluasan 24 Desember 2026 menambah model Notification/ProfilePhoto,
  controller masing-masing, serta tabel user_notifications dan user_photos.
  Notification terkait users sebagai penerima, ProfilePhoto memiliki satu
  gambar per users; diagram implementasi tambahan berada pada panduan fitur
  baru. Perubahan ini tidak mengubah diagram sumber Word secara diam-diam.

## Antarmuka, integrasi, dan batasan lingkup

Rujukan: Lingkungan Operasi; Batasan Perangkat Lunak/Sistem; Kebutuhan Lain-Lain.

- Web client-server, akses melalui browser modern dan koneksi internet; tidak
  memerlukan perangkat keras khusus atau instalasi aplikasi pengguna.
- Antarmuka responsif, navigasi konsisten, teks terbaca, tombol jelas,
  validasi input, feedback berhasil/gagal, dan konfirmasi sebelum penghapusan.
- Integrasi yang disebut SRS: Google Authentication dan Google Maps; pertukaran
  data dapat melalui form, query parameter, dan JSON bila memakai API.
- Rekomendasi mempertimbangkan preferensi, histori, dan lokasi. XP dapat
  terkait partisipasi, penyelesaian, atau kehadiran terverifikasi. Besaran XP,
  algoritme rekomendasi, ketentuan reward, dan aturan peringkat seri belum rinci.
- SRS mengecualikan pembayaran dan chat real-time. Reward bersifat nonfinansial
  atau terbatas; sertifikat disebut hanya berlaku dalam sistem Volunova.
- SRS menyebut contoh server Node.js/Golang dan PostgreSQL/MySQL; PDF
  perencanaan sebelumnya menyebut Laravel/MySQL/Leaflet. Kode saat ini PHP
  native/MySQL. Perbedaan arah stack/peta dicatat; tidak ada migrasi dalam tugas ini.

## Selisih tambahan dan ambiguitas yang ditunda

| Catatan | Perbedaan atau ketidakjelasan | Perlakuan sementara |
| --- | --- | --- |
| Akses Guest | Tabel profil dan Antarmuka Pengguna membolehkan daftar/detail/lokasi tanpa login; sebagian daftar aktor skenario dan diagram berbeda. Kode daftar/detail memakai `Volunova.init()` yang mengalihkan Guest ke login. | Pertahankan penjaga sesi saat ini; catat kebutuhan akses publik untuk pekerjaan terkait. |
| Kelengkapan profil | Kode mewajibkan nama lengkap, NIM, universitas, jurusan, telepon, dan domisili sebelum mendaftar. SRS menargetkan khalayak umum dan tidak menyebut kewajiban NIM pada FR-08. | Jangan menghapus atau melonggarkan validasi profil sekarang. |
| Role dan verifikasi akun | SRS memuat role/status verifikasi dalam pengelolaan Admin. Volunteer/Organizer dipilih satu kali; Admin dibuat lewat CLI. Direktori dan aktivasi/nonaktivasi tersedia. Revisi 25 Desember mewajibkan pengajuan KTM dan peninjauan Admin; foto dihapus setelah keputusan, verifikasi lama wajib diajukan ulang. Peninjauan manual tidak membuktikan verifikasi email atau pemeriksaan ke database kampus. | Pertahankan role tetap, pemeriksaan status/generasi sesi dari DB, dan pisahkan verifikasi dari status aktif. Jangan membuka pilihan Admin publik atau menyamakan pilihan role/profil terisi dengan verifikasi. |
| Autentikasi | FR-01/02 dan NFR-05 menekankan Google; skenario #1/#2, diagram kelas berpassword, dan kode juga mengenal akun manual. | Pertahankan login/registrasi manual; keputusan kombinasi autentikasi ditunda. |
| Arah setelah registrasi | Skenario #2 menuju home/index; kode menuju halaman login. | Pertahankan redirect saat ini. |
| Dua verifikasi | Judul #8 menyebut kehadiran, isi menerima/menolak pendaftar dan mengurangi kuota role; #10 mencatat kehadiran nyata. | Simpan sebagai dua makna terpisah. Keputusan pendaftaran dan pencatatan kehadiran kini diimplementasikan sebagai dua alur terpisah. Kuota satu angka per kegiatan tetap dipertahankan sesuai kode dan pilihan pengguna. |
| Pendaftaran dan persetujuan | FR-08 memeriksa kuota saat pendaftaran; #8 menjelaskan pengurangan saat penerimaan. Pengguna kemudian memilih pencadangan langsung saat pengajuan dikirim. | Aturan pilihan pengguna diterapkan: pending/accepted memakai slot, rejected melepasnya. Kunci transaksi dan unique key mencegah kelebihan kapasitas serta pengajuan ganda. Persetujuan/penolakan Organizer kini tersedia sebelum kegiatan dimulai, dengan alasan penolakan wajib. Penerimaan tidak mengambil slot kedua. |
| Manajemen pengguna | #15 dan #18 bertumpang tindih; FR-18 justru Daftar Peserta untuk Penyelenggara. | Gunakan judul dan isi sebagai rujukan; jangan memetakan hanya berdasarkan angka. |
| Reward opsional | Tabel Profil dan Kelas Pengguna menyebut pengelolaan reward Admin opsional, sedangkan FR-17 mendefinisikannya sebagai fungsi. | Ambiguitas sumber tetap dicatat; pengguna menghapus reward dari rencana aktif pada 10 Desember 2026. |
| Prioritas | Pendahuluan mendefinisikan Must Have, Should Have, Nice to Have, tetapi tabel FR tidak memberi label per item. | Jangan mengklaim seluruh item wajib dalam satu rilis atau membuat prioritas seolah dari sumber. |
| Bahasa | Label Profile, History, Leaderboard, dan Activity Detail ditemukan pada pembacaan awal. Audit UI telah menggantinya menjadi Profil, Riwayat, Peringkat, dan Detail kegiatan. | Penyesuaian label tersebut selesai; fungsi use case tidak berubah. |
| Sertifikat, XP, dan leaderboard | SRS menjelaskan hasil dan beberapa langkah, tetapi belum menetapkan formula XP, aturan pengurangan XP terhadap peringkat, atau kriteria sertifikat secara lengkap. | Aturan sertifikat dipertahankan; keputusan XP kemudian dibatalkan pengguna pada 8 Desember 2026. XP/ledger/menu Peringkat dihapus. Jangan memulihkannya untuk menyamakan dengan sumber SRS. |
| HTTPS | NFR-06 mewajibkan HTTPS; Antarmuka Komunikasi menyebut HTTP/HTTPS dan kata "sebaiknya". | Catat ketidakkonsistenan redaksi; konfigurasi deploy tidak diubah. |
| Model kelas | Diagram menunjukkan `User` beratribut IP dan `RegisteredUser` dengan data akun; lampiran menyederhanakan `User` sebagai penyimpan nama/email/role/status. Diagram juga mengulang method `daftarKegiatan()` pada Relawan. | Jadikan acuan konsep; jangan menyalin model yang ambigu secara mekanis. |

## Cara menindaklanjuti

Gunakan SRS untuk memahami tujuan dan rancangan saat pengguna meminta fitur
terkait. Baca ulang implementasi karena catatan ini merekam keadaan saat
pembacaan, lalu perbarui status selisih bila pekerjaan berikutnya benar-benar
mengubahnya. Selisih yang ditunda tidak boleh dijadikan alasan untuk melakukan
penyelarasan fitur di luar lingkup permintaan pengguna.
