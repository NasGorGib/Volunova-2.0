# Acuan Pengembangan Volunova

## Tujuan dan kedudukan acuan

Pengguna meminta tiga PDF dan dokumen SRS Word di bawah dijadikan landasan
pengembangan aplikasi. Dokumen ini merangkum acuan tersebut untuk pekerjaan
berikutnya di repositori ini. Rincian SRS dan catatan perbandingan dengan kode
tersimpan di [Acuan SRS dan Perbedaan Implementasi](docs/SRS-ACUAN.md).
Hasil audit responsivitas, aksesibilitas, dan pemuatan aset serta batas
verifikasinya tersedia di [Audit UI](docs/UI-AUDIT.md).
Implementasi dan aturan terbaru Mendaftar Kegiatan tersedia di
[Panduan Pendaftaran](docs/PENDAFTARAN-KEGIATAN.md).
Pemilihan peran dan batas akses terbaru dijelaskan di
[Panduan Peran Akun](docs/PERAN-AKUN.md).
Penambahan kegiatan Organizer, kepemilikan, dan migrasi nama dijelaskan di
[Panduan Menambah Kegiatan](docs/MENAMBAH-KEGIATAN.md).
Fondasi Admin dan publikasi tersedia di
[Panduan Admin dan Publikasi](docs/ADMIN-PUBLIKASI.md).
Daftar pendaftar serta keputusan Organizer tersedia di
[Panduan Verifikasi Pendaftaran](docs/VERIFIKASI-PENDAFTARAN.md).
Pencatatan dan koreksi kehadiran dijelaskan di
[Panduan Verifikasi Kehadiran](docs/VERIFIKASI-KEHADIRAN.md).
Riwayat kegiatan Volunteer dijelaskan di
[Panduan Riwayat Kegiatan](docs/RIWAYAT-KEGIATAN.md).
Sertifikat PDF dan koreksi penerbitannya dijelaskan di
[Panduan Sertifikat](docs/SERTIFIKAT.md).
Pencarian kata kunci dan filter lokasi/tanggal dijelaskan di
[Panduan Pencarian Kegiatan](docs/PENCARIAN-KEGIATAN.md).
Perubahan, penghapusan, dan perbaikan pengajuan ditolak dijelaskan di
[Panduan Manajemen Kegiatan](docs/MANAJEMEN-KEGIATAN.md).
Direktori dan ringkasan pengguna untuk Admin dijelaskan di
[Panduan Manajemen Pengguna](docs/MANAJEMEN-PENGGUNA.md).
Pemantauan kegiatan dan ringkasan peserta/sertifikat untuk Admin dijelaskan di
[Panduan Monitoring Kegiatan](docs/MONITORING-KEGIATAN.md).
Kategori/filter kegiatan dijelaskan di
[Panduan Kategori dan Filter](docs/KATEGORI-KEGIATAN.md).
Aktivasi/nonaktivasi dan peninjauan verifikasi akun dijelaskan di
[Panduan Status dan Verifikasi Akun](docs/STATUS-VERIFIKASI-AKUN.md).
Notifikasi privat, identitas akun kanan atas dan foto profil dijelaskan di
[Panduan Notifikasi dan Foto Profil](docs/NOTIFIKASI-FOTO-PROFIL.md).
Beranda Volunteer dan pratinjau enam kegiatan dijelaskan di
[Panduan Beranda Volunteer](docs/BERANDA-VOLUNTEER.md).
Beranda Organizer, filter ringkasan dan tiga tautan submenu Kegiatan dijelaskan
di [Panduan Beranda Organizer](docs/BERANDA-ORGANIZER.md).

- Isi dokumen sumber adalah bahan referensi kebutuhan dan praktik pengembangan, bukan
  instruksi langsung untuk menjalankan tugas kuliah atau semua perubahan yang
  dicontohkan di dalamnya.
- Permintaan terbaru pengguna menentukan lingkup pekerjaan. Membaca referensi
  tidak dengan sendirinya mengizinkan penambahan semua fitur atau migrasi stack.
- Bedakan kebutuhan yang direncanakan, perilaku yang sudah diimplementasikan,
  dan usulan teknis. Verifikasi kode sebelum menyatakan fitur sudah tersedia.
- Rencana use case pada PDF perencanaan (sumber 1) dinyatakan sementara dan
  dapat berubah.
- SRS Word menjadi acuan kebutuhan dan rancangan untuk pekerjaan berikutnya.
  Sesuai instruksi pengguna, jika use case SRS berbeda dari kode saat ini,
  catat perbedaannya dan abaikan dahulu untuk implementasi. Jangan mengubah
  fitur, alur, hak akses, skema, atau stack hanya untuk menyamakan dengan SRS.
  Tindak lanjuti selisih ketika pengguna meminta pekerjaan terkait.
- Jika SRS, PDF, diagram, atau bagian-bagian SRS saling berbeda, pertahankan
  catatannya. Jangan memilih satu versi secara diam-diam atau menyimpulkan
  dokumen memberi izin migrasi/perubahan yang belum diminta pengguna.

## Klarifikasi sebelum pengerjaan

- Aturan pengguna 25 Desember 2026: jika ada pertanyaan yang diperlukan,
  sampaikan di awal sebelum memulai implementasi. Periksa konteks dan kode
  terkait terlebih dahulu agar pertanyaannya lengkap dan tidak mengulang
  keputusan yang sudah diberikan pengguna.
- Kumpulkan pertanyaan penting dalam satu kesempatan dan tunggu jawaban yang
  diperlukan sebelum mengerjakan bagian yang bergantung pada keputusan itu.
  Setelah jawabannya lengkap, lanjutkan coding dan verifikasi secara mandiri.
- Putuskan rincian teknis rutin sesuai lingkup dan kebiasaan proyek tanpa
  menyela pengguna. Jika ditemukan hambatan baru yang benar-benar memerlukan
  keputusan pengguna, jelaskan temuan dan alasan pertanyaan tambahan secara
  singkat; jangan menebak perubahan lingkup atau tindakan yang tidak diizinkan.

## Sumber

1. `D:/TELKOM/Sem 5/Impal/Pdf/TUGAS #1 - MEMBUAT PERENCANAAN KONSTRUKSI PL_KELOMPOK.pdf`
   (4 halaman): identitas produk, stack rencana, deskripsi, dan 14 use case.
2. `D:/TELKOM/Sem 5/Impal/# CAK3BAB3 #10 - CODE STANDARD USER MANUAL.pdf`
   (23 halaman): standar kode, komentar, dokumentasi sistem dan pengguna.
3. `D:/TELKOM/Sem 5/Impal/# CAK3BAB3 #11 - CODE REVIEW  REFACTORING.pdf`
   (54 halaman): code review, refactoring, pengujian regresi, dan pembaruan model.
4. `D:/TELKOM/Sem 5/Impal/SRS OO 2025-SWD-ANTEK ASINKRONUS-IF-48-GAB03.docx`:
   kebutuhan FR-01 sampai FR-19, NFR-01 sampai NFR-15, 20 skenario use case,
   use case diagram, class diagram, antarmuka, dan model analisis tambahan.

Nomor halaman berikut mengacu pada urutan halaman PDF. Ringkasan ini bukan
salinan lengkap materi. Jika ada ambiguitas, baca bagian sumber terkait.
Untuk Word, gunakan judul bagian, ID FR/NFR, dan nomor skenario; nomor halaman
daftar isi belum diverifikasi terhadap hasil render.

## Menggunakan SRS untuk pekerjaan berikutnya

- Perbaikan pengguna 25 Desember 2026: kegiatan active/approved menjadi Selesai
  efektif saat COALESCE(selesai_at,mulai_at) <= waktu DB WIB. Gunakan ekspresi
  bersama ActivityStatus pada SELECT, hitungan dan filter, termasuk Monitoring/
  Beranda Admin, ringkasan Organizer di direktori, beranda/detail/list Organizer
  dan DTO Activity. Draft/pending/rejected tidak otomatis selesai; completed
  tersimpan tidak diaktifkan kembali. Katalog/search/PHP Volunteer mengecualikan
  kegiatan berakhir; detail lama/Riwayat/sertifikat tetap tersedia. Beranda
  Volunteer tetap enam kegiatan mendatang. Status dihitung setiap pembacaan,
  tanpa UPDATE GET/cron/migrasi; status dasar dan versi/replay/audit tetap utuh.
  Tidak ada otomatisasi Hadir atau penerbitan sertifikat dari waktu semata.
  Panduan terkini [Status Kegiatan](docs/STATUS-KEGIATAN.md), menggantikan makna
  hitungan lifecycle tersimpan dalam catatan Monitoring lama. Tes activity-status,
  monitoring, users, home, organizer-home, search serta regresi domain terkait.

- Revisi pengguna 25 Desember 2026: sidebar Volunteer berurutan Beranda, Profil,
  Kegiatan, Riwayat, Keluar. Kegiatan adalah tautan langsung ke katalog
  volunova-kegiatan.html, bukan dropdown Organizer. PHP volunteer-navigation
  dan renderer JS harus sama pada seluruh halaman, termasuk Profil/verifikasi,
  riwayat, katalog, detail dan notifikasi. Katalog/detail memberi penanda aktif
  activities, aria-current=page dan garis bawah; katalog PHP memakai penanda
  yang sama. Versi aset bersama terbaru 20261225-volunteer-nav. Pertahankan
  posisi/ukuran ikon, logout POST/CSRF dan Notifikasi pada header. Tidak ada
  migrasi atau perluasan akses. Tes sidebar/home/categories.

- Pilihan pengguna 25 Desember 2026: verifikasi akun Volunteer/Organizer wajib
  melalui pengajuan foto sisi depan KTM JPG/PNG/WebP maksimal 2 MiB; profil
  lengkap dahulu. Pengajuan eksplisit dari Profil, pending sampai keputusan
  Admin; penolakan wajib alasan dan boleh diajukan ulang. Verifikasi tetap
  penanda, tidak membatasi fitur akun aktif. Hanya pemilik/Admin boleh membaca
  foto pending; NIM hanya ditampilkan ke Admin pada peninjauan pending ini,
  bukan direktori/riwayat. Normalisasi PNG privat maksimal 1600 piksel.
  Foto dihapus atomik setelah approved/rejected atau profil berubah
  (superseded), dengan metadata keputusan tetap tersimpan. Simpan profil sama
  tidak membatalkan. Foto profil tetap terpisah, maksimal 512 piksel.
  Pertahankan account lock sebelum request, profil fingerprint, versi, CSRF,
  token/replay dan audit/notifikasi atomik; endpoint verify lama tidak boleh
  melewati pengajuan pending yang tepat. Pilihan 2B mencabut verifikasi lama
  Volunteer/Organizer sekali saat migrasi 014, dengan audit sistem/notifikasi;
  marker schema_migrations mencegah pencabutan ulang sesudah persetujuan KTM.
  Admin, role, status aktif/generasi, data domain dan audit lama dipertahankan.
  Panduan terbaru: [Verifikasi KTM](docs/VERIFIKASI-KTM.md); menggantikan aturan
  tanpa dokumen pada catatan historis 10 Desember di bawah. Tes:
  npm.cmd --prefix tests/ui run verification.
  Migrasi 014 telah diterapkan ke utama/manual setelah backup terverifikasi
  restore 25 Desember; utama reset 1 akun, manual 0. Data domain lama utuh,
  ulang migrasi tidak berubah, hasil UAT tetap dijeda. Enam suite terkait
  verification/accounts/notifications/sidebar/users/registration lulus 92 kelompok.
- Keputusan pengguna 25 Desember 2026: ide peta dibatalkan dari rencana aktif;
  lokasi kegiatan tetap teks. Jangan mengaktifkan FR-07 tanpa permintaan baru.

- Pilihan pengguna 25 Desember 2026: beranda Organizer hijau tanpa ilustrasi,
  enam kegiatan terbaru dibuat pada filter Semua/Draft/Menunggu Admin/Disetujui/
  Ditolak, pending dan accepted ditampilkan terpisah. OrganizerHome membaca
  snapshot read-only dan waktu DB; hanya organizer_id sesi, deleted_at NULL,
  filter sebelum LIMIT 6, created_at/id DESC. Agregasi pengajuan hanya enam ID
  hasil, tidak membocorkan peserta. Status jadwal bukan mutasi lifecycle.
  Draft tetap dibuat dahulu; jangan menampilkan pesan menunggu Admin buatan.
  Unggah foto kegiatan tetap pekerjaan berikutnya. GET beranda-organizer.php
  hanya Organizer aktif, no-store; pertahankan counter gagal tidak menjadi nol,
  filter URL/Back/Forward dan respons usang. Tidak ada migrasi. Tes:
  npm.cmd --prefix tests/ui run organizer-home.
- Pilihan pengguna 25 Desember 2026: beranda Volunteer hijau dengan banner,
  ringkasan dan enam kegiatan berjadwal terdekat; tanpa ilustrasi/foto kegiatan
  dan tanpa bookmark saat ini. Unggah foto kegiatan oleh Organizer direncanakan
  untuk pekerjaan berikutnya, tidak termasuk implementasi ini. Jangan menambah
  kembali rekomendasi personal. GET beranda-volunteer.php hanya Volunteer aktif,
  dengan snapshot read-only, waktu DB, whitelist dan status pengajuan milik sesi.
  Hitung seluruh active/approved/belum dihapus/mulai_at > waktu DB; pilih enam
  mulai_at/id ASC. Kegiatan penuh/deadline tertutup/punya pengajuan tetap dapat
  masuk dan harus berlabel jujur. Total kegiatan mendatang bukan jumlah yang
  masih bisa didaftarkan. Kuota pending+accepted, rejected tidak memakai slot.
  Pencarian memakai overlay bersama; hasil menuju katalog lengkap. Sidebar,
  header/notifikasi, beranda Organizer dan ringkasan Beranda Admin dipertahankan.
  Tidak ada migrasi/mutasi data. Tes: npm.cmd --prefix tests/ui run home.
- Pilihan pengguna 24 Desember 2026: notifikasi dalam aplikasi untuk pengajuan/
  keputusan publikasi dan pendaftaran, kehadiran/sertifikat, serta status/verifikasi
  akun; tanpa email atau push. Pertahankan INSERT notifikasi dalam transaksi
  sumber sesudah penjaga replay, event_key unik per pemilik dan whitelist tujuan
  internal. GET tidak menandai dibaca; POST ber-CSRF memeriksa pemilik sesi dan
  akun aktif/generasi setelah kunci. Notifikasi historis tidak direkayasa.
- Semua halaman akun Volunteer/Organizer/Admin memiliki header foto/inisial,
  username dan role, yang statis/tidak bisa ditekan. Revisi 25 Desember 2026:
  setelah percobaan sidebar, pengguna meminta Notifikasi dan badge merah
  dikembalikan ke header di sebelah identitas akun untuk ketiga peran.
  Jangan menampilkan salinan pada sidebar. Partial account-header.php dan
  renderer JS harus setara; status aktif memakai aria-current dan garis bawah.
  Link/ikon dipertahankan ketika count berubah atau refresh gagal; jika markup
  header hanya berisi identitas, refresh dapat memulihkan link yang hilang.
  Pembaruan Back/Forward cache memakai pageshow persisted. Versi aset CSS/JS
  bersama harus sama pada seluruh HTML/template; HTML akun Apache memakai
  no-store melalui public/.htaccess, sedangkan PHP sudah no-store. Tes sidebar
  memeriksa ikon seluruh menu, header, versi aset dan transisi antarhalaman
  untuk semua peran, termasuk native tanpa JS. Tetap gunakan sidebar dan
  Beranda dalam bahasa Indonesia. PHP dan JS harus konsisten. Refresh hanya
  pada tab terlihat/fokus/30 detik, respons usang diabaikan dan pergantian akun
  memuat ulang halaman. Tidak ada leaderboard atau rekomendasi.
- Foto diubah melalui Profil, termasuk Admin yang kini memiliki menu Profil.
  Tekan foto/inisial pada ringkasan akun untuk memilih gambar; jangan membuat
  kartu unggahan terpisah. Pratinjau ada pada avatar; Simpan foto/Batal memilih
  foto hanya muncul sesudah pilihan valid. Batal memulihkan foto/inisial lama,
  tidak mengunggah. Input native tetap berlabel, dapat difokuskan dan dibuka
  dengan keyboard; identitas pada header kanan atas tetap statis.
  Revisi terakhir 25 Desember 2026 menghapus menu Dashboard yang menduplikasi
  Beranda pada PHP dan JavaScript. Urutan Admin: Beranda, Profil, Publikasi,
  Pengguna, Monitoring, Keluar. Ringkasan tetap pada admin.php, berjudul Beranda
  Admin; judul, breadcrumb dan tautan kembali memakai Beranda. Logo Beranda
  memakai aria-current saat admin.php tanpa id/filter dibuka. Jangan membuat
  menu Dashboard kembali saat membuka Profil atau halaman lain. Ikon Monitoring
  PHP/JS harus sama. Notifikasi tetap di header, bilah mobile memuat enam menu.
  JPG/PNG/WebP maksimal 2 MiB, MIME/ekstensi/dimensi diperiksa server, GD menulis
  ulang PNG maksimal 512 piksel dan menyimpan privat pada user_photos. GET gambar
  hanya identitas sesi, nosniff/no-store; input user_id tidak memilih pemilik.
  Foto tidak membuat profil lengkap, tidak mengubah account_version/verifikasi
  atau mengubah enam field profil lama. Pertahankan akun aktif/generasi, CSRF,
  kunci akun dan penggantian atomik. Gunakan fallback inisial tanpa foto.
- Migrasi 013_notifications_photos.sql menambah user_notifications/user_photos.
  Sudah diterapkan ke DB utama dan DB manual dijeda setelah backup/restore serta
  verifikasi sembilan tabel lama sama pada 24 Desember 2026. Tidak ada perubahan
  hasil/keputusan pengujian manual. Tes: npm.cmd --prefix tests/ui run notifications.

- Akun kini memiliki `users.role`: NULL sebelum memilih, `volunteer`, `organizer`,
  atau `admin`. Admin dibuat lewat CLI khusus, tidak lewat registrasi/pemilihan
  publik. Bedakan `User::isValidRole` (role tersimpan) dan
  `User::isSelectableRole` (hanya Volunteer/Organizer).
  Pilihan eksplisit pengguna pada 6 Desember 2026: satu peran tetap;
  perubahan peran belum disediakan. Pertahankan pemilihan atomik dan idempoten,
  CSRF, serta izin berdasarkan database melalui `app/support/auth.php`.
- Akun belum memilih peran diarahkan ke `peran.php`. Hanya Volunteer boleh
  mendaftar kegiatan. Organizer dapat membuat draft dan melihat daftar/detail
  kegiatannya melalui `tambah-kegiatan.php` dan `kegiatan-saya.php`.
- Pilihan pengguna pada 6 Desember 2026: kegiatan baru selalu draft, belum
  tampil untuk Volunteer. Pemilik `organizer_id` dan nama `organizer` berasal
  dari akun login; jangan percaya nilai pemilik/status dari body. Label dan
  field aplikasi yang dahulu `penyelenggara` kini `organizer` (migrasi 003).
  Kegiatan lama/demo tetap tanpa pemilik; jangan menebak kepemilikan dari nama.
- Pertahankan idempotensi create melalui token formulir dan unique key
  `(organizer_id, creation_token)`. Publikasi kini lewat pengajuan Organizer
  dan persetujuan/penolakan Admin dengan alasan. Edit/hapus draft dan ditolak
  kini tersedia; verifikasi akun melalui peninjauan profil Admin juga tersedia.
  Penerimaan/penolakan pendaftar
  serta pencatatan kehadiran tersedia.
- Pilihan pengguna 9 Desember 2026 untuk Manajemen Kegiatan: Organizer pemilik
  hanya mengubah/menghapus draft atau rejected, dengan lifecycle draft. Pending/
  approved/active/completed dikunci; keberadaan pendaftaran apa pun menghalangi
  kedua tindakan. Perbaikan rejected menjadi draft untuk diajukan ulang, dengan
  keputusan sebelum reset disimpan atomik dalam snapshot audit. Penghapusan
  memakai deleted_at/deleted_by dan tidak menghapus baris/audit/creation token.
  Tidak ada pemulihan. Pertahankan CSRF, role locking read, kunci kegiatan lalu
  pendaftaran, waktu DB setelah kunci, content_version dan publication_version,
  operation token/hash unik, serta replay yang tidak menimpa perubahan baru.
  Jangan mengaktifkan kembali kegiatan terhapus melalui replay create/publikasi.
  Migrasi 009 telah diterapkan ke DB utama sesudah backup 9 Desember 2026 dan
  data lama diverifikasi sama. Tes: `npm.cmd --prefix tests/ui run management`.
- `publication_status` terpisah dari lifecycle: draft/pending/rejected tetap
  `status=draft`, approved menjadi active. Daftar/detail umum dan pendaftaran
  wajib memeriksa approved. Pertahankan kunci kegiatan, versi formulir, role
  locking read, dan pengecekan waktu DB sesudah kunci dalam transaksi publikasi.
  Pengiriman ulang keputusan sama tidak mengganti reviewer/waktu/alasan.
- Migrasi 004 menambah Admin/metadata publikasi tanpa membuat Admin otomatis.
  Akun baru melalui `scripts/create-admin.ps1`: SecureString ke stdin PHP.
  Jangan menambahkan password default, promosi lewat web, atau menimpa akun
  lama. Tes: `npm.cmd --prefix tests/ui run publication`.
- Navigasi Publikasi Admin (15 Desember 2026): `admin.php` tanpa filter adalah
  Dashboard; query filter/id menandai Publikasi aktif. Menu menuju
  `admin.php?filter=pending` dengan judul Publikasi Kegiatan, bukan fragmen
  Dashboard yang tampak tidak bereaksi. Pertahankan aria-current/garis bawah,
  tombol kembali ke publikasi, pesan kosong yang meminta pengajuan Organizer,
  serta alur keputusan/izin/versioning yang sama. Tidak ada publikasi otomatis
  atas draft yang belum diajukan. Tes publication mencakup navigasi ini.
- Manajemen Pengguna tahap pertama (9 Desember 2026) memakai GET
  `admin-pengguna.php`, `AdminUserController`, dan `AdminUserDirectory`.
  Hanya Admin dari DB; daftar mencakup Volunteer/Organizer/role NULL, di luar
  akun Admin. Pencarian username/email literal, filter peran dan paginasi 20;
  detail berisi profil terbatas serta ringkasan keterlibatan sesuai peran.
  Pertahankan transaksi read-only, snapshot konsisten, prepared statements,
  no-store, field whitelist dan form GET native tanpa JavaScript. Jangan
  menampilkan password/hash, NIM, telepon, token, nomor sertifikat atau audit
  teknis mentah. Tahap kedua mengizinkan riwayat status akun terbatas untuk Admin.
  Diterima tidak sama dengan Hadir; kepemilikan tidak ditebak dari nama; kegiatan
  terhapus tidak dihitung sebagai milik Organizer aktif. Tidak ada mutasi akun,
  perubahan role, aktivasi/nonaktivasi atau verifikasi identitas pada tahap ini.
  Tidak ada migrasi baru. Tes: `npm.cmd --prefix tests/ui run users`.
  Pengguna meminta peta FR-07 ditunda sementara sebelum tahap ini.
- Manajemen Pengguna tahap kedua dan Verifikasi Akun dibuat 10 Desember 2026.
  `kelola-akun.php` POST, AdminAccountController/Management, CSRF dan konfirmasi;
  target hanya Volunteer/Organizer/NULL, tidak termasuk Admin sendiri/Admin lain.
  Nonaktivasi dan pencabutan verifikasi wajib alasan maksimal 1000 karakter.
  Pilihan eksplisit pengguna: peninjauan profil yang ada, tanpa unggah/pengajuan
  baru; verifikasi hanya penanda, bukan syarat akses. Jangan menyebutnya bukti
  verifikasi email/dokumen identitas. Verifikasi baru memerlukan akun aktif,
  role terpilih dan profil lengkap; pencabutan boleh pada akun Nonaktif.
  Status aktif dan verifikasi terpisah. Nonaktivasi tidak membatalkan publikasi,
  pendaftaran/kuota, kehadiran atau sertifikat dan tidak mengubah role.
  account_version dipakai bersama oleh tindakan Admin, perubahan profil dan
  pemilihan role. Perubahan profil membatalkan verifikasi atomik dengan audit;
  simpan ulang profil sama mempertahankan tanda. Pertahankan kunci akun sebelum
  kegiatan/pendaftaran, DB time setelah kunci, audit atomik, token/hash operasi
  per Admin yang diserialisasi lintas kedua tabel audit, serta replay aman.
  session_generation berubah pada aktivasi/nonaktivasi; login menyimpan generasi,
  currentAccount memeriksa status/generasi dari DB di setiap request privat.
  Sesi lama tetap ditolak setelah reaktivasi. Mutasi memeriksa ulang akun aktif/
  generasi dengan locking read, termasuk profil dan pemilihan peran.
  Profil POST kini memakai CSRF. Direktori GET tetap read-only dengan filter
  status/verifikasi, penanda dan riwayat 20 terbaru. Jangan menampilkan token,
  hash, generasi sesi, NIM/telepon/password pada direktori/riwayat Admin.
  Migrasi 011–012 diterapkan ke DB lokal sesudah backup 10 Desember 2026;
  kolom/data lama tujuh tabel terverifikasi sama. Akun lama active/unverified,
  tanpa reviewer/riwayat buatan. Tes: `npm.cmd --prefix tests/ui run accounts`.
- Monitoring Admin tahap read-only dibuat 10 Desember 2026 melalui GET
  `admin-monitoring.php`, `ActivityMonitoringController` dan `ActivityMonitoring`.
  Semua status publikasi/lifecycle dapat dipantau, kecuali kegiatan terhapus.
  Filter q judul/ringkasan, nama Organizer literal, status publikasi/lifecycle,
  dan rentang tanggal mulai WIB inklusif; paginasi 20, urutan mulai_at/id DESC.
  Pencarian nama bukan penetapan kepemilikan; data lama tetap tanpa owner.
  Pertahankan snapshot read-only, waktu DB, whitelist respons, prepared queries,
  no-store dan GET native. Agregasi pengajuan/kehadiran/sertifikat hanya untuk
  ID halaman, tanpa menggandakan pendaftar. Pending+accepted memakai slot,
  rejected melepasnya; hanya accepted masuk hitungan kehadiran. Sertifikat
  mengikuti status tersimpan, tetap tanpa nomor/unduhan dan tanpa data pribadi
  pendaftar. GET tidak mengubah lifecycle, penerimaan, kehadiran atau sertifikat.
  Tidak ada migrasi baru. Tes: `npm.cmd --prefix tests/ui run monitoring`.
- Migrasi 002 menambah kolom peran tanpa menetapkan peran akun lama atau
  mengubah pendaftaran historis. Jalankan `scripts/migrate.php` sebelum
  menggunakan kode ini dengan database lama. Tes peran tersedia lewat
  `npm.cmd --prefix tests/ui run roles` dengan database uji terpisah.
- Migrasi 003 menambah kepemilikan dan mengganti nama kolom Organizer.
  Tes fitur baru: `npm.cmd --prefix tests/ui run organizer`.
- Sidebar Organizer kini memakai tombol Kegiatan, dengan tiga submenu berurutan:
  Tambah Kegiatan, Kegiatan Saya, Buka Daftar Kegiatan. Terapkan pola yang sama
  pada volunova-app.js dan organizer-navigation.php, termasuk fallback native.
  Lihat semua kegiatan saya di beranda menuju daftar milik akun, sedangkan
  Buka Daftar Kegiatan menuju katalog umum yang sudah disetujui.
- Perbaikan posisi sidebar 15 Desember 2026: urutan Organizer pada HTML/JS
  dan partial PHP harus Beranda, Profil, Kegiatan, Keluar (label terbaru).
  Jangan memakai
  CSS order untuk menutupi urutan DOM yang berbeda. Submenu tetap di bawah
  pemicu pada desktop, tetapi mengambang di atas bilah bawah mobile agar
  tombol utama tidak terdorong saat dibuka. Fallback tanpa JS tetap terlihat
  dan memakai ikon/ukuran pemicu yang sama. Suite sidebar membandingkan urutan,
  koordinat dan ukuran seluruh tombol lintas halaman/peran, teks 200%,
  buka/tutup submenu dan fallback native; pertahankan pemeriksaan ini.
  Area grup desktop memakai ruang fleksibel, submenu dapat digulir pada layar
  pendek agar Keluar tetap di posisinya. Hasil: sidebar 17 kelompok/31 keadaan,
  organizer 16 dan audit bersama tujuh halaman lulus di Edge headless.
- Sejak 11 Desember 2026, semua sidebar PHP memakai partial
  `app/views/sidebar-logout.php`, termasuk Organizer. Sidebar JS memakai form
  POST native dengan CSRF yang setara; jangan mengembalikan fetch GET yang
  mengalihkan meski logout gagal. Gaya `.sidebar-logout` ada di CSS aplikasi
  bersama, tidak boleh bergantung pada stylesheet publikasi. Pertahankan tombol
  terlihat/dapat difokuskan pada mobile, submenu terbuka dan viewport pendek.
  Halaman Pilih Peran juga menyediakan Keluar native. Tes navigasi/logout
  lintas peran: `npm.cmd --prefix tests/ui run sidebar` (DB uji terpisah).

- Pengguna telah meminta implementasi Mendaftar Kegiatan. Use case tersebut
  kini memakai `activities` dan `activity_registrations` di MySQL, dengan daftar
  dan detail melalui `kegiatan.php`. Jangan kembalikan ke data statis/stub 501.
- Pencarian dan filter dibuat pada 9 Desember 2026 melalui katalog yang sama.
  Parameter `q` mencari judul/ringkasan/Organizer (maksimal 100 karakter), `lokasi`
  mencocokkan sebagian lokasi (255), dan `tanggal_dari`/`tanggal_sampai` membatasi
  tanggal mulai dalam WIB, inklusif. Kategori kini tersedia sesuai pembaruan berikut.
  Pertahankan validasi server, query berparameter dengan LIKE escape literal,
  active/approved, kuota dan pengajuan sesi, serta GET read-only. API tanpa query
  dan detail tetap kompatibel. URL/Kembali/Maju, pembatalan respons lama, dan
  reset di versi interaktif harus selaras dengan fallback `daftar-kegiatan.php`
  dan template `activity-list.php`. Akses Guest/UI Admin tidak diperluas.
  Tidak ada migrasi. Tes: `npm.cmd --prefix tests/ui run search`.
- Sejak 15 Desember 2026, Cari kegiatan membuka overlay melalui peningkatan
  bersama `volunova-activity-search.js` pada HTML/PHP. Gunakan dialog native
  showModal, judul/close/autofocus, containment scroll dialog+backdrop dan
  fallback form GET inline ketika JS/dialog tidak tersedia. Jangan mengganti
  dengan focus trap/Esc handler/inert buatan atau overflow:hidden pada root.
  Kirim melalui Tampilkan hasil; reset/pengiriman menutup panel, validasi
  membuka kembali kolom salah. Tutup/Esc tidak mengirim dan mempertahankan draft
  isian; URL tetap mewakili filter yang diterapkan. Pertahankan urutan skrip,
  query, API, batas akses, respons usang dan browser Back/Forward. Input kata
  kunci di overlay memakai text+role searchbox agar Esc native menutup panel
  tanpa diambil alih perilaku clear pada type=search. Tidak ada migrasi baru.
- Peningkatan overlay 15 Desember 2026 kini meliputi seluruh GET pencarian/filter:
  katalog, pengguna, monitoring, publikasi (juga Dashboard), riwayat, pendaftar,
  dan kehadiran. Skrip bersama tetap volunova-activity-search.js; gaya dialog
  kini di volunova-app.css. Form baru dibungkus search dan diberi
  data-search-overlay, dengan data-search-default-filter=pending pada publikasi/
  pendaftar. Jangan memindahkan form POST. Pertahankan hidden activity_id,
  parameter/GET native, fallback inline, nilai awal dan query/paginasi. Panduan:
  docs/OVERLAY-PENCARIAN.md. Helper regresi: tests/ui/search-overlay.cjs dipakai
  oleh suite users/monitoring/publication/history/review/attendance; katalog
  tetap dicakup search/categories.
- Pilihan pengguna 10 Desember 2026: satu kategori per kegiatan, enam pilihan
  environment/education/health/humanitarian/community/other dengan label pada
  ActivityCategory::OPTIONS. Kategori opsional/NULL berarti Belum dikategorikan;
  jangan menebak kategori kegiatan lama. Tambah/edit memakai validasi whitelist,
  kepemilikan, versi, audit dan publikasi yang sama. Omit category pada edit lama
  mempertahankan kategori/hash operasi; explicit kosong membersihkan kategori.
  Filter category menerima all/uncategorized/enam kode dan bisa digabungkan
  dengan filter lama. Label dan pilihan HTML statis/PHP harus tetap selaras.
- Pilihan pengguna 24 Desember 2026: hapus fitur Rekomendasi Kegiatan (FR-12)
  dari aplikasi dan lingkup aktif karena belum relevan. Menu sidebar/kartu
  beranda, endpoint, view, controller, model dan method recommendedForUser
  dihapus. Jangan menambahkan atau mengusulkannya kembali tanpa permintaan
  pengguna. Kategori/filter FR-05 tetap tersedia, termasuk migrasi 010 dan
  enam pilihan kategori. Tidak ada migrasi baru atau penghapusan data profil,
  kegiatan, pendaftaran, kehadiran maupun sertifikat. Tes categories kini
  memeriksa kategori/filter dan penghapusan navigasi/endpoint rekomendasi.
  Migrasi 010 sudah diterapkan ke DB utama setelah backup pada 10 Desember 2026.
  Tes: `npm.cmd --prefix tests/ui run categories`.
- Pilihan eksplisit pengguna: kuota langsung dicadangkan saat pengajuan dikirim.
  Pending dan accepted memakai satu slot, rejected melepas slot. Penerimaan
  pending menjadi accepted tidak mengambil slot kedua. Pertahankan transaksi
  dengan kunci baris kegiatan dan unique key pengguna/kegiatan. Fitur peninjauan
  Organizer mengikuti kunci serta aturan yang sama.
- Peninjauan melalui `pendaftar-kegiatan.php` dan `verifikasi-pendaftaran.php` hanya
  untuk Organizer pemilik. Pilihan pengguna 8 Desember 2026: keputusan baru hanya
  sebelum mulai kegiatan, termasuk setelah deadline pendaftaran; penolakan wajib
  beralasan maksimal 1000 karakter dan dapat dilihat Volunteer pengaju.
  Kegiatan harus active/approved. Keputusan final belum bisa diubah.
  Pertahankan kunci kegiatan lalu pengajuan, role locking read, waktu DB setelah
  kunci, versi formulir, dan idempotensi yang tidak mengganti metadata.
  Migrasi 005 menambah metadata tanpa merekayasa keputusan historis. Pengguna
  telah menerapkannya ke DB utama, kemudian diverifikasi saat migrasi 006.
  Tes: `npm.cmd --prefix tests/ui run review` (database uji terpisah).
- Kehadiran memakai `ActivityAttendance`, `AttendanceController`,
  `kehadiran-kegiatan.php`, dan `verifikasi-kehadiran.php`. Pilihan pengguna
  8 Desember 2026: setelah selesai_at, atau sejak mulai_at jika selesai kosong.
  Hanya Organizer pemilik, peserta accepted, dan kegiatan approved active/completed.
  Koreksi Hadir/Tidak hadir diperbolehkan dengan audit lengkap; awal unmarked.
  Pertahankan versi, idempotensi, kunci kegiatan lalu pendaftaran, waktu DB
  setelah kunci, serta UPDATE dan audit INSERT atomik. Jangan mengubah kuota,
  status penerimaan atau lifecycle sebagai efek kehadiran. Sertifikat kini
  diselaraskan secara atomik sesuai aturan berikut.
  Migrasi 006 sudah diterapkan ke DB utama setelah backup pada 8 Desember 2026.
  Tes: `npm.cmd --prefix tests/ui run attendance`.
- Riwayat Volunteer melalui `riwayat-kegiatan.php`, `ActivityHistory`, dan
  `ActivityHistoryController`. Pilihan pengguna 8 Desember 2026: hanya accepted
  dan waktu berakhir sudah lewat (selesai_at, fallback mulai_at), approved,
  active/completed. Jangan menyamakan accepted dengan bukti Hadir.
  Filter all/present/absent/unmarked, ringkasan, paginasi 20 terbaru. Identitas
  selalu sesi; tidak ada migrasi atau mutasi. Pertahankan snapshot read-only,
  waktu DB, privasi, dan fallback form native. Tautan sidebar Volunteer kini
  menuju Riwayat. Menu Peringkat telah dihapus setelah XP dibatalkan.
  Revisi 25 Desember 2026 menghapus tautan Lihat kegiatan tersedia ketika
  riwayat kosong; pertahankan pesan kosong serta Tampilkan semua riwayat ketika
  hanya filter yang kosong. Penghapusan ini tidak mengubah data atau kriteria.
  Tes: `npm.cmd --prefix tests/ui run history`.
- Revisi terbaru pengguna 8 Desember 2026: hapus sistem XP, pertahankan sertifikat.
  Ini menggantikan keputusan 100 XP sebelumnya. Jangan menambahkan kembali saldo,
  ledger, poin, Peringkat, atau XP pada API/PDF/UI hanya karena SRS menyebutnya.
  Sertifikat tetap otomatis setelah accepted, approved, berakhir, dan Hadir oleh
  Organizer pemilik. Tidak hadir mencabut, kembali Hadir mengaktifkan nomor dan
  snapshot awal yang sama. ParticipationAward::syncLocked tetap atomik dengan
  kehadiran/audit dan memakai kunci kegiatan lalu pendaftaran serta versi sumber.
  Pertahankan unique registration award, akses privat pemilik, dan GET read-only.
  Migrasi 008 sudah diterapkan ke DB utama sesudah backup pada 8 Desember 2026:
  hanya xp_transactions, xp_amount, dan constraint XP dihapus. Sertifikat lama
  dan semua data lain dipertahankan. Migrasi 007 tetap sebagai riwayat skema;
  hasil akhir migrasi ulang/fresh schema harus tanpa XP. CLI sinkronisasi tetap
  bernama sync-participation-awards.php untuk kompatibilitas, kini hanya sertifikat.
  PDF memakai tFPDF lokal beserta lisensi/font; PHP memerlukan mbstring.
  Tes: npm.cmd --prefix tests/ui run awards, termasuk upgrade dari data XP lama.
- Keputusan pengguna 10 Desember 2026: keluarkan leaderboard (FR-13),
  penukaran XP/reward (FR-14), manajemen reward (FR-17), dan Bagikan Pencapaian
  (skenario #12) dari rencana pengembangan. Ini penghapusan lingkup, bukan
  penundaan atau backlog. Jangan mengusulkan/mengimplementasikannya kembali
  kecuali pengguna mengubah keputusan. SRS/PDF asli tetap menjadi catatan sumber;
  sertifikat tetap dipertahankan. Lihat bagian Lingkup aktif di docs/SRS-ACUAN.md.
- Pertahankan pemeriksaan CSRF dan akun dari sesi pada POST pendaftaran.
  Pengujian integrasi tersedia lewat `npm.cmd --prefix tests/ui run registration`
  dan menggunakan database uji terpisah, bukan data pengguna.

- Baca bagian relevan di `docs/SRS-ACUAN.md` dan sumber Word sebelum mengerjakan
  fitur terkait. Bedakan ID FR dari nomor skenario karena keduanya tidak selalu
  menunjuk fungsi yang sama.
- SRS mengenal Guest, Relawan, Penyelenggara, dan Admin; mencakup kegiatan,
  pendaftaran/kuota, verifikasi peserta dan kehadiran, sertifikat, rekomendasi,
  XP/leaderboard, reward, dan pengelolaan/monitoring oleh Admin.
- Login Google dan registrasi otomatis tertulis pada FR-01/FR-02, tetapi
  skenario #1/#2 juga memuat akun manual. Kode saat ini memakai akun manual;
  pertahankan dahulu dan jangan menganggap salah satu opsi telah diputuskan.
- Skenario #8 berjudul Verifikasi Kehadiran tetapi alurnya menerima/menolak
  pendaftar; #10 benar-benar mencatat kehadiran. Pisahkan maknanya dalam analisis
  dan jangan mengganti judul sumber atau menggabungkan implementasi otomatis.
- Angka NFR merupakan target SRS, bukan bukti kemampuan aplikasi saat ini.
  Misalnya SUS minimal 70, respons maksimal 3 detik pada kondisi normal,
  keberhasilan operasi dan availability minimal 95%, serta 1000 pengguna aktif
  bersamaan memerlukan pengukuran saat lingkup pekerjaan mencakup validasinya.

## Landasan produk

Sumber 1, halaman 2-4:

- Volunova adalah website yang mempertemukan relawan dan penyelenggara kegiatan
  volunteering secara terpusat dan terstruktur.
- Aktor dalam tabel: User, Unverified User, Volunteer, dan Organizer. Deskripsi
  produk juga menyebut Admin untuk verifikasi akun, approval kegiatan, dan
  pemantauan aktivitas utama.
- Empat belas use case rencana: login; registrasi; verifikasi akun dan pemilihan
  role; melihat kegiatan; mencari dan memfilter kegiatan; melihat detail;
  menambah kegiatan; verifikasi kehadiran; manajemen kegiatan berstatus active,
  draft, atau completed; mendaftar kegiatan; melihat lokasi di peta;
  leaderboard berdasarkan point; riwayat kegiatan; serta verifikasi pendaftaran
  oleh Organizer berupa peninjauan, penerimaan, atau penolakan.
- Informasi sertifikat disebut dalam deskripsi produk, tetapi bukan use case
  tersendiri dalam tabel. Jangan mengarang mekanisme penerbitannya.
- Jangan mengasumsikan aturan point, kriteria verifikasi, kapasitas kegiatan,
  atau transisi status yang tidak dijelaskan sumber. Tentukan dari kebutuhan
  pengguna dan implementasi terkait saat fitur dikerjakan.

## Arsitektur dan kondisi awal

- Struktur saat ini: `app/models/`, `app/controllers/`, dan `app/support/`
  untuk kode aplikasi, serta `app/views/` untuk template PHP; `config/bootstrap.php` untuk bootstrap; `public/` untuk
  HTML, endpoint PHP, dan aset; `database/` untuk skema/migrasi. Dokumentasi
  berada di `docs/`, perintah CLI di `scripts/`, pengujian di `tests/`, serta
  dokumen hasil tugas di `output/documents/`. Lihat `README.md` untuk pemetaan
  lokasi lama dan cara menjalankan aplikasi. Gunakan `public/` sebagai
  DocumentRoot pada konfigurasi server baru.

- Stack rencana pada sumber 1, halaman 2: PHP/Laravel, MySQL pada Laragon,
  migration dan Eloquent ORM; HTML, CSS, JavaScript, Leaflet.js, serta Figma
  sebagai alat desain.
- Pada pembacaan awal, proyek berupa PHP native dengan folder `models/` dan
  `controllers/`, halaman HTML, JavaScript, dan skema MySQL `volunova.sql`.
  Pernyataan ini adalah observasi kode, bukan isi PDF; periksa kembali bila
  struktur proyek berubah.
- Gunakan struktur yang ada sesuai lingkup tugas. Migrasi Laravel merupakan
  perubahan arsitektur tersendiri yang perlu diminta atau disepakati pengguna.
- Terapkan pemisahan tanggung jawab: presentasi untuk antarmuka, controller
  untuk koordinasi alur, dan model untuk data/domain. Hindari menumpuk aturan
  bisnis dan akses database di kode tampilan.

## Standar penulisan kode

Halaman web memakai token warna/font dan utilitas aksesibilitas di
`public/assets/css/volunova-base.css`; gunakan kembali fondasi ini. Gaya dan skrip khusus
halaman disimpan di `public/assets/css/` dan `public/assets/js/`, dengan skrip `defer` dalam urutan dependensinya.
Font Plus Jakarta Sans disajikan lokal bersama lisensinya di `public/assets/fonts/`.

Adaptasi sumber 2, halaman 4-17, untuk bahasa dan gaya proyek:

- Utamakan konsistensi gaya lokal, penamaan bermakna, indentasi, kurung kurawal,
  spasi operator, baris kosong, serta satu statement per baris.
- Gunakan PascalCase untuk class, camelCase untuk method dan variabel PHP/JS,
  serta UPPER_SNAKE_CASE untuk konstanta baru bila sesuai gaya modul. Pertahankan
  nama field database dan kontrak yang sudah dipakai saat perubahan tidak
  memerlukan penggantian nama.
- Kode PHP yang diperiksa memakai indentasi empat spasi. Contoh tiga spasi dan
  aturan khusus Java dalam slide bukan ketentuan sintaks PHP/JavaScript.
- Pilih nama yang menjelaskan tujuan; gunakan konstanta bernama untuk nilai
  bermakna yang berulang. Buat alur kontrol dan urutan operasi mudah dipahami.
- Letakkan properti class secara teratur dan batasi tanggung jawab method.
- Komentar menjelaskan tujuan, alasan, batasan, atau kontrak yang tidak jelas
  dari kode. Gunakan format dokumentasi sesuai bahasa bila berguna; Javadoc
  dalam materi merupakan contoh Java.
- Tangani exception pada batas operasi yang masuk akal, dengan konteks yang
  jelas. Hindari membungkus setiap statement dalam try/catch.

## Review, refactoring, dan verifikasi

Adaptasi sumber 3, halaman 4-10, 15-32, dan 37-53:

- Pahami konteks kebutuhan dan dampak perubahan sebelum meninjau kode. Review
  mendukung pencarian cacat, keterbacaan, pemahaman tim, dan perbaikan solusi.
- Review perubahan secara rutin. Pemeriksaan mandiri dapat membantu persiapan,
  tetapi jangan mengklaimnya sebagai peer review oleh pengembang lain.
- Cari duplikasi, method/class terlalu besar, parameter berlebihan, conditional
  rumit, serta tanggung jawab yang berada di tempat yang salah. Code smell
  adalah petunjuk untuk dinilai, bukan perintah otomatis membuat abstraksi.
- Refactoring memperbaiki struktur internal dengan mempertahankan perilaku
  eksternal. Penambahan fitur dan perbaikan perilaku bug perlu dijelaskan
  sebagai perubahan perilaku, bukan disebut refactoring murni.
- Lakukan perubahan kecil dan terarah, misalnya rename, extract/move method,
  named constant, atau guard clause, sesuai masalah yang ditemukan.
- Untuk perubahan logika dan refactoring berisiko, tentukan perilaku awal dan
  verifikasi skenario terkait sesudah perubahan. Sertakan alur berhasil, input
  tidak valid, dan batas/akses yang relevan. Sesuaikan pengujian dengan risiko.
- Perhatikan regresi pada kontrak antarmuka dan skema database. Jelaskan
  dampak kompatibilitas atau migrasi jika kontrak tersebut berubah.
- Laporkan pemeriksaan yang benar-benar dijalankan dan keterbatasannya.
  Jangan menyatakan pengujian, review, atau validasi berhasil tanpa bukti.

## Dokumentasi yang mengikuti aplikasi

Sumber 2, halaman 18-22, dan sumber 3, halaman 48:

- Perbarui dokumentasi relevan seiring perkembangan produk: kebutuhan,
  arsitektur/desain, kontrak kode, rencana dan hasil pengujian, serta known bugs.
- Jika model UML/class diagram tersedia, sesuaikan ketika method, tanggung
  jawab class, inheritance, atau pemisahan domain dan presentasi berubah.
- Bedakan dokumentasi sistem yang menjelaskan cara kerja sistem dari panduan
  pengguna yang menjelaskan cara mengoperasikannya.
- Sesuaikan panduan dengan audiens dan role. Untuk rilis formal, cakup deskripsi
  fungsi, instalasi, panduan awal, referensi penggunaan, dan panduan administrator.
  Topik tersebut tidak harus menjadi lima dokumen terpisah.
- Finalisasi user manual berdasarkan perilaku aplikasi yang telah diverifikasi;
  jelaskan fitur yang belum tersedia secara jujur.
