# Acuan Refactor Volunova — 12 Kelas DPPL

Status: Tahap 1 (pemetaan) dan Tahap 2 (cadangan/pengujian awal) saja. Implementasi refactor belum diizinkan pada pekerjaan ini.

## Batas pekerjaan

- Target kelak tepat 12 kelas utama buatan proyek. Kelas penanganan kesalahan dan pustaka pihak ketiga dikecualikan.
- Semua tampilan, halaman, endpoint, format permintaan/respons, pesan, navigasi dan alur Guest/Volunteer/Organizer/Admin dipertahankan.
- Tidak ada perubahan tabel, migrasi database utama, penghapusan data atau perubahan aturan bisnis dalam refactor.
- Bukan sekadar class_alias/facade di atas 40 kelas lama. Tanggung jawab controller/model/support digabung atau dibagi sesuai pemetaan.
- Endpoint tetap menjadi batas HTTP; template tetap menangani presentasi. Jangan memindahkan SQL/aturan bisnis ke template.
- DUPL menunggu template pengguna. DPPL final dan sampul tidak diubah.

## Kondisi kode yang diperiksa

- HEAD awal: `f511a7a6272660de0e041c64b56d92ef3d0b0686`; branch awal `main`.
- Inventaris: 40 kelas utama (18 model, 18 controller, 4 support) dan 10 exception RuntimeException.
- Sumber utama: app/models, app/controllers, app/support, endpoint public, database/volunova.sql, serta rancangan 12 kelas DPPL lokal.
- Banyak perubahan lokal belum di-commit. Cadangan Tahap 2 menyertakan isi aktual, file baru dan catatan penghapusan; HEAD saja bukan cadangan lengkap.

## Pemetaan tanggung jawab

| No. | Tujuan | Sumber yang digabung/dibagi |
|---|---|---|
| 1 | Akun | User; AccountRoleController; logika public/register.php, login.php, logout.php dan pemeriksaan akun/sesi pada support/auth.php. |
| 2 | Profil | Profile; ProfilePhoto; ProfileController; ProfilePhotoController. |
| 3 | VerifikasiAkun | AccountVerificationRequest; AccountVerificationController; cabang verify, reject_verification dan unverify dari AdminAccountManagement serta validasi terkait pada AdminAccountController. |
| 4 | Kegiatan | Activity (pembuatan draft, daftar/detail milik Organizer, presentasi data bersama); ActivityManagement; ActivityInput; ActivityStatus; OrganizerActivityController; ActivityManagementController. |
| 5 | KatalogKegiatan | Activity (allForUser, findForUser, homePreviewForUser dan query pendukung katalog); ActivityController; VolunteerHomeController; OrganizerHome; OrganizerHomeController; ActivityCategory. |
| 6 | PublikasiKegiatan | ActivityPublication; PublicationController; AdminDashboard; Activity::publicationHistoryForOrganizer(). |
| 7 | PendaftaranKegiatan | ActivityRegistration; RegistrationReview; ActivityHistory; ActivityRegistrationController; RegistrationReviewController; ActivityHistoryController. |
| 8 | Kehadiran | ActivityAttendance; AttendanceController. |
| 9 | Sertifikat | ParticipationAward; CertificatePdf; koordinasi unduhan pada public/sertifikat.php. tFPDF/TTFontFile tetap pustaka pihak ketiga. |
| 10 | Notifikasi | Notification; NotificationController. |
| 11 | ManajemenPengguna | AdminUserDirectory; AdminUserController; cabang activate/deactivate dan koordinasi audit bersama pada AdminAccountManagement; validasi terkait pada AdminAccountController. |
| 12 | MonitoringKegiatan | ActivityMonitoring; ActivityMonitoringController. |

Activity serta AdminAccountManagement/AdminAccountController menyumbang bagian tanggung jawab ke lebih dari satu tujuan. Nama yang berulang berarti pembagian operasi, bukan kelas lama tambahan.

## Atribut dan method utama

Atribut berasal dari diagram DPPL yang telah disetujui. Dalam kode sekarang sebagian besar masih berupa kolom database/array hasil query; model umumnya menyimpan properti koneksi mysqli. Atribut domain, parameter filter, dan properti teknis harus dibedakan saat implementasi. Tanda ? berarti opsional; /statusEfektif adalah nilai turunan, bukan kolom baru.

Semua operasi berikut merangkum perilaku yang sudah ada. Method yang dipecah dari satu method lama harus berbagi implementasi inti dan tidak membuat aturan/transaksi ganda.

### 1. Akun

**Atribut DPPL:** `id: Integer`; `username: String`; `email: String`; `passwordHash: String`; `peran: Enum?`; `statusAkun: Enum`; `statusVerifikasi: Enum`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `registrasi()` | public/register.php + User::isExist()/save(); satukan perilaku yang sekarang ada tanpa mengubah validasi/respons. |
| `login()` | public/login.php; pemeriksaan kredensial, akun aktif dan generasi sesi. |
| `logout()` | public/logout.php; pertahankan perilaku sesi serta kontrak HTTP sekarang. |
| `pilihPeran()` | AccountRoleController::choose() + User::chooseRole(). |

**Kemampuan pendukung yang tetap dipertahankan:** findById, isValidRole, isSelectableRole, canAct, lockForAction; account_version dan session_generation tetap dipakai. Peran tetap atribut, bukan subclass.

### 2. Profil

**Atribut DPPL:** `idAkun: Integer`; `namaLengkap: String`; `nim: String`; `universitas: String`; `jurusan: String`; `telepon: String`; `domisili: String`; `fotoProfil: Binary?`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `lihatProfil()` | Profile::findByUser() + ProfileController::show(). |
| `simpanProfil()` | Profile::save() + validasi ProfileController::update()/validate(). |
| `ubahFoto()` | ProfilePhoto::normalize()/save() + ProfilePhotoController::upload(). |
| `cekKelengkapan()` | Profile::isComplete(); aturan pengajuan KTM yang memeriksa enam isian tetap dipertahankan. |

**Kemampuan pendukung yang tetap dipertahankan:** isNimTaken; akses url/image foto privat; normalisasi gambar; pembatalan verifikasi hanya ketika profil berubah. Foto profil maksimal 512 piksel; KTM terpisah maksimal 1600 piksel.

### 3. VerifikasiAkun

**Atribut DPPL:** `id: Integer`; `idAkun: Integer`; `status: Enum`; `fotoKtm: Binary?`; `diajukanPada: DateTime`; `diselesaikanPada: DateTime?`; `idAdminPeninjau: Integer?`; `alasan: String?`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `ajukanKtm()` | AccountVerificationController::submit() + AccountVerificationRequest::submit(). |
| `lihatStatus()` | AccountVerificationRequest::read(); riwayat tetap tersedia melalui history(). |
| `setujui()` | AdminAccountManagement::change(), action verify; operasi yang sudah ada diberi nama khusus. |
| `tolak()` | AdminAccountManagement::change(), action reject_verification; alasan tetap wajib. |

**Kemampuan pendukung yang tetap dipertahankan:** profileHash, history, image, invalidateLocked serta pencabutan verifikasi (unverify). Foto KTM hanya dapat dibaca pemilik/Admin dan dihapus atomik sesudah keputusan atau perubahan profil.

### 4. Kegiatan

**Atribut DPPL:** `id: Integer`; `idOrganizer: Integer?`; `namaOrganizer: String`; `judul: String`; `ringkasan: String`; `deskripsi: String`; `lokasi: String`; `kategori: Enum?`; `mulaiPada: DateTime`; `selesaiPada: DateTime?`; `batasPendaftaran: DateTime?`; `kuota: Integer`; `statusDasar: Enum`; `/statusEfektif: Enum`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `buatDraft()` | OrganizerActivityController::create() + Activity::createDraft(). |
| `ubah()` | ActivityManagementController::handle() + ActivityManagement::change(), action edit. |
| `hapus()` | ActivityManagementController::handle() + ActivityManagement::change(), action delete; tetap soft delete. |
| `hitungStatusEfektif()` | ActivityStatus::sql(); pertahankan satu ekspresi status bersama pada SELECT/filter/hitungan, bukan UPDATE saat GET. |

**Kemampuan pendukung yang tetap dipertahankan:** validasi ActivityInput; findCreatedByToken; allForOrganizer/findForOrganizer; formatter present; versi konten/publikasi, creation_token, soft delete dan snapshot audit. Data lama tanpa organizer_id tetap demikian.

### 5. KatalogKegiatan

**Atribut DPPL:** `kataKunci: String`; `lokasi: String`; `kategori: String?`; `tanggalDari: Date?`; `tanggalSampai: Date?`; `filterPublikasi: String?`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `cariDanFilter()` | ActivityController::read() + Activity::allForUser(). |
| `lihatDetail()` | Activity::findForUser() + jalur detail pada ActivityController. |
| `ringkasanVolunteer()` | VolunteerHomeController::handle() + Activity::homePreviewForUser(). |
| `ringkasanOrganizer()` | OrganizerHomeController::read() + OrganizerHome::read(). |

**Kemampuan pendukung yang tetap dipertahankan:** Daftar kategori/label/validasi ActivityCategory; filter OrganizerHome; query katalog; penanganan respons dan filter yang sekarang ada. Beranda Volunteer tetap enam kegiatan mendatang; rekomendasi tidak ditambahkan.

### 6. PublikasiKegiatan

**Atribut DPPL:** `idKegiatan: Integer`; `status: Enum`; `versi: Integer`; `diajukanPada: DateTime?`; `ditinjauPada: DateTime?`; `idAdminPeninjau: Integer?`; `alasanPenolakan: String?`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `ajukan()` | ActivityPublication::submit() + PublicationController::handle(), jalur pengajuan. |
| `setujui()` | ActivityPublication::review(), decision approved. |
| `tolak()` | ActivityPublication::review(), decision rejected; alasan wajib. |

**Kemampuan pendukung yang tetap dipertahankan:** AdminDashboard::read()/readSnapshot()/present() untuk daftar/detail publikasi dan ringkasan Beranda Admin; riwayat publikasi Organizer; versioning keputusan. Ini tidak menambah menu Dashboard.

### 7. PendaftaranKegiatan

**Atribut DPPL:** `id: Integer`; `idKegiatan: Integer`; `idVolunteer: Integer`; `status: Enum`; `didaftarkanPada: DateTime`; `ditinjauPada: DateTime?`; `idPeninjau: Integer?`; `alasanPenolakan: String?`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `daftar()` | ActivityRegistrationController::register() + ActivityRegistration::submit(). |
| `lihatPendaftar()` | RegistrationReviewController::read() + RegistrationReview::read(). |
| `putuskanPendaftaran()` | RegistrationReviewController::decide() + RegistrationReview::decide(). |
| `lihatRiwayat()` | ActivityHistoryController::read() + ActivityHistory::read(). |

**Kemampuan pendukung yang tetap dipertahankan:** Validasi ID; ringkasan/filter/paginasi; alasan penolakan; pembacaan snapshot. Pending+accepted memakai kuota; rejected melepaskan kuota; review hanya sebelum waktu mulai.

### 8. Kehadiran

**Atribut DPPL:** `idPendaftaran: Integer`; `status: Enum`; `versi: Integer`; `dicatatPada: DateTime?`; `idPencatat: Integer?`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `lihatPeserta()` | AttendanceController::read() + ActivityAttendance::read(). |
| `catat()` | AttendanceController::record() + ActivityAttendance::record(). |
| `koreksi()` | Jalur koreksi pada ActivityAttendance::record(); gunakan proses atomik yang sama, bukan aturan baru. |

**Kemampuan pendukung yang tetap dipertahankan:** Validasi, filter, ringkasan, audit perubahan dan versi. Catat/koreksi hanya untuk peserta accepted setelah waktu akhir atau fallback waktu mulai; tidak mengubah kuota/penerimaan.

### 9. Sertifikat

**Atribut DPPL:** `id: Integer`; `idPendaftaran: Integer`; `nomor: String`; `status: Enum`; `namaPeserta: String`; `judulKegiatan: String`; `namaOrganizer: String`; `diterbitkanPada: DateTime`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `selaraskanStatus()` | ParticipationAward::syncLocked(); tetap di transaksi kehadiran pemanggil. |
| `lihat()` | ParticipationAward::certificateForUser(). |
| `unduhPdf()` | public/sertifikat.php + CertificatePdf::render(); pustaka PDF tetap digunakan. |

**Kemampuan pendukung yang tetap dipertahankan:** syncExisting untuk CLI; formatter PDF block/wrap; pemeriksaan akses dan status; nomor/snapshot awal tetap sama ketika sertifikat dipulihkan. Tidak ada XP.

### 10. Notifikasi

**Atribut DPPL:** `id: Integer`; `idPenerima: Integer`; `judul: String`; `pesan: String`; `tujuan: String`; `dibuatPada: DateTime`; `dibacaPada: DateTime?`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `buat()` | Notification::record(); forAdmins() tetap menjadi kemampuan pendukung. |
| `lihatDaftar()` | NotificationController::read() + Notification::read(). |
| `hitungBelumDibaca()` | Notification::unreadCount(). |
| `tandaiDibaca()` | NotificationController::markRead() + Notification::markRead(). |

**Kemampuan pendukung yang tetap dipertahankan:** forAdmins, event_key unik, whitelist tujuan, akun aktif dan kepemilikan. GET tidak menandai dibaca; pembuatan mengikuti transaksi kejadian sumber.

### 11. ManajemenPengguna

**Atribut DPPL:** `kataKunci: String`; `filterPeran: String?`; `filterStatus: String?`; `filterVerifikasi: String?`; `halaman: Integer`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `lihatDaftar()` | AdminUserController::read() + AdminUserDirectory::read(), jalur daftar. |
| `lihatDetail()` | AdminUserDirectory::read(), jalur query id. |
| `aktifkan()` | AdminAccountManagement::change(), action activate. |
| `nonaktifkan()` | AdminAccountManagement::change(), action deactivate. |
| `tinjauVerifikasi()` | Koordinasi tindakan Admin menuju VerifikasiAkun; tidak menduplikasi keputusan/aturan KTM. |

**Kemampuan pendukung yang tetap dipertahankan:** Validasi filter/paginasi, volunteerSummary/organizerSummary, audit aktivasi dan verifikasi serta generasi sesi. Target Admin tidak dapat dikelola melalui fitur ini.

### 12. MonitoringKegiatan

**Atribut DPPL:** `kataKunci: String`; `namaOrganizer: String`; `filterPublikasi: String?`; `filterStatus: String?`; `tanggalDari: Date?`; `tanggalSampai: Date?`; `halaman: Integer`.

| Method tujuan | Sumber/perilaku saat ini |
|---|---|
| `lihatRingkasan()` | Bagian agregasi ActivityMonitoring::read(); tetap dalam snapshot pembacaan yang konsisten. |
| `pantauKegiatan()` | ActivityMonitoringController::read() + ActivityMonitoring::read(), jalur daftar/filter. |
| `lihatDetail()` | ActivityMonitoring::read(), jalur query id. |

**Kemampuan pendukung yang tetap dipertahankan:** validate, integer, conditions, withSummaries; tetap read-only dengan agregasi hanya untuk ID kegiatan hasil halaman dan tanpa membocorkan data privat peserta.

## Relationship struktural

| Hubungan | Jenis | Kardinalitas | Makna |
|---|---|---|---|
| Akun — Profil | Composition, pemilik Akun | 1 — 0..1 | Profil melekat pada satu akun; akun baru dapat belum memiliki profil. |
| Akun — VerifikasiAkun | Association | 1 — 0..* | Setiap pengajuan milik satu akun; akun dapat mempunyai beberapa riwayat pengajuan. |
| Akun — Kegiatan | Association, peran Organizer | 0..1 — 0..* | Satu kegiatan memiliki paling banyak satu pemilik; data lama bisa tanpa pemilik. |
| Kegiatan — PublikasiKegiatan | Composition, pemilik Kegiatan | 1 — 1 | Keadaan publikasi melekat pada kegiatan; riwayat keputusan tetap disimpan. |
| Akun — PendaftaranKegiatan | Association, peran Volunteer | 1 — 0..* | Setiap pendaftaran milik satu Volunteer. |
| Kegiatan — PendaftaranKegiatan | Association | 1 — 0..* | Setiap pendaftaran menunjuk satu kegiatan. |
| PendaftaranKegiatan — Kehadiran | Composition, pemilik PendaftaranKegiatan | 1 — 1 | Keadaan kehadiran awal unmarked tersimpan pada pendaftaran; bukan tabel baru. |
| PendaftaranKegiatan — Sertifikat | Association | 1 — 0..1 | Sertifikat diterbitkan jika memenuhi syarat; revoked tetap sertifikat yang sama. |
| Akun — Notifikasi | Association, peran penerima | 1 — 0..* | Notifikasi privat milik satu penerima. |

Komposisi menyatakan kepemilikan bagian data, bukan izin menghapus fisik data atau menambahkan cascade delete. Tidak ada inheritance peran atau aggregation buatan: Volunteer/Organizer/Admin tetap nilai peran Akun.

## Dependency

| Sumber | Tujuan | Keperluan |
|---|---|---|
| KatalogKegiatan | Kegiatan | Membaca informasi dan status efektif. |
| VerifikasiAkun | Profil | Memeriksa kelengkapan dan kecocokan profil. |
| Profil | VerifikasiAkun | Membatalkan pengajuan/verifikasi ketika profil berubah. |
| PendaftaranKegiatan | Profil | Memeriksa profil sebelum pendaftaran. |
| Kehadiran | Sertifikat | Menyelaraskan sertifikat di transaksi kehadiran yang sama. |
| ManajemenPengguna | Akun, VerifikasiAkun | Mengelola akun dan mengoordinasikan peninjauan verifikasi. |
| MonitoringKegiatan | Kegiatan, PendaftaranKegiatan, Kehadiran, Sertifikat | Membaca agregasi tanpa mutasi. |
| VerifikasiAkun, Profil, PublikasiKegiatan, PendaftaranKegiatan, Kehadiran, Sertifikat, ManajemenPengguna | Notifikasi | Pemberitahuan kejadian yang sudah diimplementasikan. |

Dependency domain tidak selalu berarti pemanggilan objek langsung. Query gabungan read-only boleh tetap dipakai untuk menjaga snapshot, privasi dan kinerja.

## Titik yang harus dijaga ketika kelak refactor

1. Pisahkan Activity pada batas operasi: pengelolaan ke Kegiatan, katalog/beranda ke KatalogKegiatan, riwayat publikasi ke PublikasiKegiatan. Formatter dan ekspresi status tetap satu sumber.
2. Keputusan KTM dipindahkan sebagai tanggung jawab VerifikasiAkun; ManajemenPengguna mengoordinasikan peninjauan tanpa menggandakan aturan. Token lintas kedua audit, lock Admin/target, versi akun, penghapusan foto dan notifikasi harus tetap satu transaksi. Jangan membuat nested transaction.
3. Simpan kehadiran dan selaraskan sertifikat dalam transaksi yang sama. Sertifikat tidak memulai/commit transaksi baru dari operasi selaraskanStatus().
4. Baca status selesai dari waktu database WIB dengan aturan bersama. Draft/pending/rejected tidak otomatis selesai; GET tidak mengubah lifecycle atau menerbitkan sertifikat.
5. Penggunaan id akun harus tetap berasal dari sesi/izin database; CSRF, role locking, session_generation, whitelist respons, privasi foto dan alasan keputusan tetap dipertahankan.
6. Jangan mengubah nama kolom database, parameter JSON/GET/POST atau URL hanya karena nama kelas/metode dinormalisasi ke Indonesia.
7. Tidak menambah rekomendasi, XP, leaderboard, reward, QR atau peta.

## Catatan keselarasan DPPL — belum diubah

- Rancangan 12 kelas yang disetujui awalnya merupakan penyederhanaan dokumentasi atas 40 komponen implementasi. Refactor berikutnya baru akan menyamakan jumlah kelas implementasi.
- Pemetaan pengerjaan terbaru memperjelas bahwa operasi Activity dibagi, keputusan verifikasi dipisahkan dari aktivasi, ActivityCategory dikelompokkan pada KatalogKegiatan, dan AdminDashboard pada PublikasiKegiatan. Ini berbeda dari pengelompokan tunggal pada rancangan dokumentasi lama; bukan perubahan fitur.
- Setelah refactor disetujui dan selesai, nama komponen lama pada sequence diagram, bagian 3.3, serta nama kelas/operasi algoritma perlu diperiksa terhadap kode akhir. Jangan mengubah DPPL atau sampul tanpa instruksi pengguna.

## Inventaris sumber sebelum refactor

| Kelas | Berkas | Kategori |
|---|---|---|
| `AccountRoleController` | [app/controllers/AccountRoleController.php](../app/controllers/AccountRoleController.php) | Utama |
| `AccountVerificationController` | [app/controllers/AccountVerificationController.php](../app/controllers/AccountVerificationController.php) | Utama |
| `ActivityController` | [app/controllers/ActivityController.php](../app/controllers/ActivityController.php) | Utama |
| `ActivityHistoryController` | [app/controllers/ActivityHistoryController.php](../app/controllers/ActivityHistoryController.php) | Utama |
| `ActivityManagementController` | [app/controllers/ActivityManagementController.php](../app/controllers/ActivityManagementController.php) | Utama |
| `ActivityMonitoringController` | [app/controllers/ActivityMonitoringController.php](../app/controllers/ActivityMonitoringController.php) | Utama |
| `ActivityRegistrationController` | [app/controllers/ActivityRegistrationController.php](../app/controllers/ActivityRegistrationController.php) | Utama |
| `AdminAccountController` | [app/controllers/AdminAccountController.php](../app/controllers/AdminAccountController.php) | Utama |
| `AdminUserController` | [app/controllers/AdminUserController.php](../app/controllers/AdminUserController.php) | Utama |
| `AttendanceController` | [app/controllers/AttendanceController.php](../app/controllers/AttendanceController.php) | Utama |
| `NotificationController` | [app/controllers/NotificationController.php](../app/controllers/NotificationController.php) | Utama |
| `OrganizerActivityController` | [app/controllers/OrganizerActivityController.php](../app/controllers/OrganizerActivityController.php) | Utama |
| `OrganizerHomeController` | [app/controllers/OrganizerHomeController.php](../app/controllers/OrganizerHomeController.php) | Utama |
| `ProfileController` | [app/controllers/ProfileController.php](../app/controllers/ProfileController.php) | Utama |
| `ProfilePhotoController` | [app/controllers/ProfilePhotoController.php](../app/controllers/ProfilePhotoController.php) | Utama |
| `PublicationController` | [app/controllers/PublicationController.php](../app/controllers/PublicationController.php) | Utama |
| `RegistrationReviewController` | [app/controllers/RegistrationReviewController.php](../app/controllers/RegistrationReviewController.php) | Utama |
| `VolunteerHomeController` | [app/controllers/VolunteerHomeController.php](../app/controllers/VolunteerHomeController.php) | Utama |
| `AccountVerificationRequest` | [app/models/AccountVerificationRequest.php](../app/models/AccountVerificationRequest.php) | Utama |
| `Activity` | [app/models/Activity.php](../app/models/Activity.php) | Utama |
| `ActivityAttendance` | [app/models/ActivityAttendance.php](../app/models/ActivityAttendance.php) | Utama |
| `ActivityHistory` | [app/models/ActivityHistory.php](../app/models/ActivityHistory.php) | Utama |
| `ActivityManagement` | [app/models/ActivityManagement.php](../app/models/ActivityManagement.php) | Utama |
| `ActivityMonitoring` | [app/models/ActivityMonitoring.php](../app/models/ActivityMonitoring.php) | Utama |
| `ActivityPublication` | [app/models/ActivityPublication.php](../app/models/ActivityPublication.php) | Utama |
| `ActivityRegistration` | [app/models/ActivityRegistration.php](../app/models/ActivityRegistration.php) | Utama |
| `AdminAccountManagement` | [app/models/AdminAccountManagement.php](../app/models/AdminAccountManagement.php) | Utama |
| `AdminDashboard` | [app/models/AdminDashboard.php](../app/models/AdminDashboard.php) | Utama |
| `AdminUserDirectory` | [app/models/AdminUserDirectory.php](../app/models/AdminUserDirectory.php) | Utama |
| `Notification` | [app/models/Notification.php](../app/models/Notification.php) | Utama |
| `OrganizerHome` | [app/models/OrganizerHome.php](../app/models/OrganizerHome.php) | Utama |
| `ParticipationAward` | [app/models/ParticipationAward.php](../app/models/ParticipationAward.php) | Utama |
| `Profile` | [app/models/Profile.php](../app/models/Profile.php) | Utama |
| `ProfilePhoto` | [app/models/ProfilePhoto.php](../app/models/ProfilePhoto.php) | Utama |
| `RegistrationReview` | [app/models/RegistrationReview.php](../app/models/RegistrationReview.php) | Utama |
| `User` | [app/models/User.php](../app/models/User.php) | Utama |
| `ActivityCategory` | [app/support/ActivityCategory.php](../app/support/ActivityCategory.php) | Utama |
| `ActivityInput` | [app/support/ActivityInput.php](../app/support/ActivityInput.php) | Utama |
| `ActivityStatus` | [app/support/ActivityStatus.php](../app/support/ActivityStatus.php) | Utama |
| `CertificatePdf` | [app/support/CertificatePdf.php](../app/support/CertificatePdf.php) | Utama |
| `VerificationRequestException` | [app/models/AccountVerificationRequest.php](../app/models/AccountVerificationRequest.php) | Exception (dikecualikan) |
| `AttendanceException` | [app/models/ActivityAttendance.php](../app/models/ActivityAttendance.php) | Exception (dikecualikan) |
| `ActivityHistoryException` | [app/models/ActivityHistory.php](../app/models/ActivityHistory.php) | Exception (dikecualikan) |
| `ActivityManagementException` | [app/models/ActivityManagement.php](../app/models/ActivityManagement.php) | Exception (dikecualikan) |
| `ActivityMonitoringException` | [app/models/ActivityMonitoring.php](../app/models/ActivityMonitoring.php) | Exception (dikecualikan) |
| `PublicationException` | [app/models/ActivityPublication.php](../app/models/ActivityPublication.php) | Exception (dikecualikan) |
| `ActivityRegistrationException` | [app/models/ActivityRegistration.php](../app/models/ActivityRegistration.php) | Exception (dikecualikan) |
| `AdminAccountException` | [app/models/AdminAccountManagement.php](../app/models/AdminAccountManagement.php) | Exception (dikecualikan) |
| `AdminUserDirectoryException` | [app/models/AdminUserDirectory.php](../app/models/AdminUserDirectory.php) | Exception (dikecualikan) |
| `RegistrationReviewException` | [app/models/RegistrationReview.php](../app/models/RegistrationReview.php) | Exception (dikecualikan) |

## Batas pelaksanaan tahap ini

Tahap 1 menghasilkan pemetaan tertulis ini. Tahap 2 membuat branch/cadangan dan merekam baseline pengujian. Menggabungkan, memindahkan, mengganti nama atau menghapus kelas baru dilakukan pada tahap implementasi setelah instruksi berikutnya.

Hasil baseline dan cara memakai cadangan dicatat terpisah dalam `BASELINE-REFACTOR-12-KELAS.md`.
