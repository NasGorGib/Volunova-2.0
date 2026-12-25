# Aktivasi, Nonaktivasi, dan Verifikasi Akun oleh Admin

**Pembaruan 25 Desember 2026:** verifikasi kini memerlukan pengajuan foto KTM,
peninjauan Admin dan alasan penolakan. Foto dihapus setelah keputusan.
Verifikasi lama Volunteer/Organizer wajib diajukan ulang sesuai pilihan pengguna.
Lihat [Verifikasi KTM](VERIFIKASI-KTM.md) untuk aturan terkini. Uraian 10 Desember
di bawah merupakan riwayat fondasi awal; aktivasi/nonaktivasi tetap berlaku.

Implementasi 10 Desember 2026 melanjutkan Manajemen Pengguna FR-15 serta
skenario #15 dan #18 SRS. Sumber membahas pengelolaan pengguna dan status
verifikasi, tetapi belum merinci aturan nonaktivasi atau bukti identitas.
Pilihan pengguna: Admin meninjau profil yang sudah ada, tanpa pengajuan/unggah
dokumen baru; pencabutan verifikasi wajib beralasan. Verifikasi hanya penanda,
sedangkan Nonaktif membatasi login dan sesi lama.

## Panduan Admin

1. Login Admin, buka **Pengguna**, lalu **Lihat detail** pada akun tujuan.
2. Pada akun Aktif, isi alasan wajib (maksimal 1000 karakter), centang
   konfirmasi akun tujuan, lalu tekan **Nonaktifkan akun**.
3. Pada akun Nonaktif, centang konfirmasi dan tekan **Aktifkan kembali akun**.
   Alasan aktivasi opsional. Pengguna harus login ulang.
4. Untuk verifikasi, tinjau profil yang ditampilkan, centang pernyataan
   peninjauan, lalu tekan **Verifikasi akun**. Catatan opsional.
5. Untuk membatalkan, isi alasan wajib, centang konfirmasi, lalu tekan
   **Cabut verifikasi**. Tindakan ini tidak menonaktifkan akun.
6. Lihat **Riwayat status akun** untuk maksimal 20 perubahan terbaru,
   termasuk jenis tindakan, status sebelum/sesudah, pelaku, waktu WIB dan alasan.

Pencarian direktori dapat digabung dengan peran, Aktif/Nonaktif, dan
Terverifikasi/Belum terverifikasi. Radio baru dikirim saat **Cari pengguna**
ditekan. Formulir tindakan memakai POST dan redirect 303; semuanya bekerja
tanpa JavaScript. Kesalahan server mempertahankan alasan dan menyediakan
tautan untuk memuat ulang detail. Konfirmasi perlu dicentang kembali.

## Dua status yang terpisah

| Status | Dampak |
| --- | --- |
| Aktif + Belum terverifikasi | Fitur sesuai peran tetap tersedia. |
| Aktif + Terverifikasi | Fitur sama; profil menampilkan penanda Terverifikasi. |
| Nonaktif, dengan verifikasi apa pun | Login ditolak; permintaan privat dengan sesi lama ditolak. |

Nonaktivasi/aktivasi dapat dilakukan untuk Volunteer, Organizer, dan akun yang
belum memilih peran. Akun Admin, termasuk akun Admin sendiri, tidak menjadi
target tindakan. Perubahan role, hapus akun, promosi Admin atau reset password
tidak disediakan oleh fitur ini.

Verifikasi baru memerlukan akun aktif, role Volunteer/Organizer, dan profil
lengkap tersimpan. Tidak ada verifikasi otomatis dari role, email, atau profil
lama. Admin dapat mencabut verifikasi yang sudah ada meski akun Nonaktif.
Nonaktivasi tidak otomatis mencabut penanda verifikasi; keduanya dikelola terpisah.

Verifikasi berarti profil telah ditinjau Admin, bukan bukti verifikasi email,
identitas pemerintah atau keaslian dokumen. Data yang ditampilkan kepada Admin
tetap dibatasi seperti direktori awal: tidak membuka NIM/telepon/password/hash.
Tanda sebenarnya terlihat pada halaman Profil pengguna, bukan badge statis.

Jika salah satu dari enam field profil berubah, status kembali Belum
terverifikasi dan metadata verifikasi saat ini dikosongkan, dengan audit
`profile_changed` pada transaksi penyimpanan yang sama. Menyimpan ulang nilai
yang identik mempertahankan tanda dan metadata. Profil baru/berubah serta
pilihan peran menaikkan versi akun untuk menggagalkan formulir Admin yang
meninjau data lama. Riwayat verifikasi terdahulu tetap tersimpan.

Nonaktivasi tidak menghapus atau membatalkan kegiatan, publikasi, pendaftaran,
cadangan kuota, kehadiran, atau sertifikat. Kegiatan yang sudah dipublikasikan
tetap mengikuti aturan katalog yang ada; akun Organizer Nonaktif tidak dapat
mengelolanya sampai diaktifkan kembali. Nonaktivasi tidak menyamakan peserta
dengan Ditolak atau Tidak hadir.

## Login, sesi dan transaksi

- `users.account_status`: active/inactive, default active.
- `session_generation`: berubah setiap aktivasi/nonaktivasi. Login menyimpan
  generasi saat ini dalam sesi; setiap akses privat membandingkan database.
  Sesi lama dengan generasi berbeda tetap ditolak setelah aktivasi kembali.
  Sesi sebelum migrasi tanpa field generasi dibaca sebagai 0 untuk akun lama
  yang belum pernah dinonaktifkan.
- Akun Nonaktif dengan kredensial benar ditolak login dengan 403
  `ACCOUNT_INACTIVE`. Kredensial salah tetap 401 generik. Sesi privat Nonaktif
  ditolak 401 dan dibersihkan; sesi generasi lama mengembalikan `SESSION_REVOKED`.
  Pencabutan berlaku pada permintaan berikutnya, bukan penghapusan DOM halaman
  yang sudah terbuka atau pemutusan browser secara push.
- `account_version` menjaga konflik antara Admin, perubahan profil, dan peran.
  Formulir usang mendapat 409, tanpa menimpa keputusan yang lebih baru.
- Transaksi Admin mengunci akun pelaku lalu akun target. Akun target tidak
  boleh Admin, sehingga tidak menciptakan siklus kunci antar akun Admin.
  UPDATE status dan INSERT audit atomik. Jam perubahan berasal dari DB setelah
  kunci. Kegagalan audit membatalkan status/generasi/versi.
- Token operasi acak dan hash request menjadikan retry tepat aman. Token
  berlaku per pelaku, diperiksa pada kedua tabel audit, dengan kunci pelaku
  eksklusif agar penggunaan lintas target/jenis tindakan tetap berkonflik.
  Replay tidak mengubah reviewer, waktu, alasan, atau status terbaru.
- Mutasi kegiatan, publikasi, pendaftaran, keputusan pendaftar, kehadiran,
  profil dan pemilihan peran memeriksa akun aktif/generasi sesi kembali dalam
  transaksi. Kunci akun diambil sebelum kunci kegiatan/pendaftaran; transaksi
  yang menunggu tidak memakai hasil autentikasi lama untuk menulis.
- Sertifikat tetap mengikuti kehadiran. Pembacaan/sinkronisasi historis tidak
  menganggap akun Nonaktif kehilangan bukti partisipasi.

## Endpoint dan arsitektur

`admin-pengguna.php` tetap GET read-only. DTO daftar menambah account_status,
account_version, verification_status dan verified_at. Detail menambah riwayat
status yang dibatasi; ini pengecualian terarah terhadap audit teknis yang
sebelumnya tidak ditampilkan. Hash/token operasi, generasi sesi, ID verifier,
password, NIM, telepon, dan snapshot audit mentah tetap tidak diekspos.

`POST kelola-akun.php` menerima user_id, version, action
(activate/deactivate/verify/unverify), reason, operation_token, confirmed=`1`,
serta CSRF terikat sesi. Identitas Admin selalu sesi/database. JSON memakai
Content-Type application/json; formulir native memakai form POST. Respons
no-store; GET/PUT/PATCH/DELETE ditolak 405, target Admin/tidak ada ditolak 404.

Controller memvalidasi bentuk input, CSRF, konfirmasi dan alasan UTF-8 maksimal
1000 karakter. Model mengoordinasikan aturan, kunci dan audit. Error server
tidak membocorkan SQL. Penyimpanan profil kini juga memakai CSRF.

```mermaid
classDiagram
    AdminAccountController --> AdminAccountManagement
    AdminAccountManagement --> User
    AdminUserController --> AdminUserDirectory
    Profile --> User
    class AdminAccountManagement {
        +change(adminId, userId, version, action, reason, token) array
    }
    class User {
        +canAct(account, role) bool
        +lockForAction(conn, id, exclusive) array
        +findById(id) array
    }
```

## Migrasi dan verifikasi

Migrasi **011_account_activation.sql** menambah status, generasi sesi, versi
akun dan tabel `account_status_changes`. Migrasi **012_account_verification.sql**
menambah penanda/metadata verifikasi dan `account_verification_changes`.
Skema instalasi awal dan `scripts/migrate.php` mengikuti hasil akhir yang sama.
Keduanya aman diulang. Akun lama tetap Aktif dan Belum terverifikasi, tanpa
rekayasa reviewer, alasan atau riwayat.

Migrasi 011–012 sudah diterapkan ke database lokal utama pada 10 Desember 2026
setelah backup privat `tmp/backups/volunova-before-account-management-20261210-162349.sql`.
Hash semua kolom/data lama pada tujuh tabel cocok sebelum/sesudah. Bukti:
`tmp/account-management-tests/main-preservation.json`. Tidak ada tindakan Admin
atau verifikasi buatan yang ditambahkan ke data utama. Instalasi lain perlu
backup lalu menjalankan `scripts/migrate.php` dengan PHP mysqli aktif.

```powershell
npm.cmd --prefix tests/ui run accounts
```

Pengujian fitur mencakup upgrade/repeat, kontrol akses/metode/CSRF/konfirmasi,
input salah, sesi sebelum/sesudah aktivasi, integritas data domain, verifikasi
dan pembatalan, perubahan profil, audit gagal setelah UPDATE, konkurensi token/
versi, pendaftaran yang menunggu nonaktivasi, filter dan privasi, serta GET
read-only. Browser memeriksa formulir native/keyboard/no-JS, teks tersimpan
berbahaya, status profil, layout 320/390/768/1280 px dan teks 200%, serta axe.
Hasil dan screenshot berada di `tmp/account-management-tests/`.

**14 kelompok pemeriksaan fitur baru lulus**, termasuk tiga keadaan axe.
Seluruh **217 kelompok regresi** sebelumnya juga lulus: registration, roles,
organizer, publication, review, attendance, history, awards, search, management,
users, monitoring dan categories. Total **231 kelompok**, ditambah audit UI
tujuh halaman dan pemeriksaan sintaks PHP/JS. Alias Apache check_session,
kelola-akun dan admin-pengguna juga diperiksa tanpa login ke akun utama.

Tes lama diperbarui untuk field DTO status/verifikasi, urutan keyboard pada
dua grup filter tambahan, dan guard akun tidak dikenal sebelum INSERT.
Rollback pendaftaran tetap diuji melalui kegagalan INSERT nyata pada database
uji. Satu run awal publication gagal saat login akun wrapper PowerShell;
run ulang lulus tanpa perubahan kode wrapper. Penyebab kegagalan sesaat
tersebut belum diisolasi; hasil suite final dicatat terpisah dari kegagalan awal.

Integrasi menggunakan database unik bertoken pada MySQL sementara port 13308.
Browser: Edge headless, termasuk zona America/Los_Angeles. Pengujian perangkat
nyata, Safari/Firefox, pembaca layar, beban NFR dan verifikasi identitas lewat
dokumen tidak dilakukan. Axe bukan bukti kepatuhan WCAG penuh.
