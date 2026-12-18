# Manajemen Pengguna oleh Admin — tahap pertama

Implementasi 9 Desember 2026 menjalankan tahap pertama yang ditawarkan dan
diterima pengguna: daftar akun, pencarian username/email, filter peran, detail,
serta ringkasan keterlibatan. Acuan: FR-15, skenario #15 Manajemen Pengguna dan
#18 Kelola Data User dalam SRS Word. Nomor skenario #18 berbeda dari FR-18
Daftar Peserta oleh Organizer.

Tahap pertama pada dokumen ini memakai GET read-only. Pembaruan 10 Desember
2026 menambahkan aktivasi/nonaktivasi dan peninjauan verifikasi profil melalui
POST terpisah; lihat [Status dan Verifikasi Akun](STATUS-VERIFIKASI-AKUN.md).
Direktori kini juga memiliki filter status akun/verifikasi dan riwayat perubahan
terbatas untuk Admin. Ubah/hapus data akun, perubahan peran, reset password,
promosi Admin, serta pembuktian identitas melalui dokumen tetap belum disediakan.
Keputusan satu akun satu peran tetap berlaku. Peta FR-07 ditunda sementara
atas permintaan pengguna; pekerjaan ini tidak menambahkan peta atau XP.

## Panduan penggunaan

1. Login memakai akun Admin yang sudah dibuat melalui CLI khusus.
2. Buka **Pengguna** pada sidebar atau **Manajemen Pengguna** di dashboard.
3. Ringkasan menunjukkan jumlah Volunteer, Organizer, dan akun yang belum
   memilih peran. Akun Admin berada di luar direktori ini, sehingga totalnya
   berbeda dari Total akun pada dashboard yang mencakup semua akun.
4. Isi sebagian username/email dan pilih peran, lalu tekan **Cari pengguna**.
   Mengubah radio peran tidak langsung mengirim formulir. **Atur ulang filter**
   mengembalikan daftar lengkap. Filter/pencarian digabungkan.
5. Daftar berisi maksimal 20 pengguna terbaru per halaman. Gunakan gulir pada
   tabel serta tautan halaman berikutnya/sebelumnya untuk melihat yang lain.
6. Pilih **Lihat detail**. Identitas akun, profil terbatas, dan ringkasan sesuai
   peran ditampilkan. **Kembali ke daftar pengguna** mempertahankan kata kunci,
   filter dan halaman asal.

Seluruh alur memakai HTML server dan GET native, sehingga bekerja tanpa
JavaScript. Pada layar sempit, tabel tersusun menjadi kartu dengan label kolom.
Wilayah gulir memiliki nama dan dapat difokuskan untuk navigasi keyboard.
Logout tetap memakai POST dan CSRF yang sudah tersedia.

## Makna detail dan ringkasan

Identitas berisi username, email, peran, dan waktu bergabung dalam WIB. Jika
profil tersimpan, nama lengkap, universitas, jurusan, serta domisili ditampilkan.
Profil tersimpan tidak berarti identitas telah diverifikasi. Profil yang belum
ada ditampilkan sebagai Belum diisi, tanpa mengisi nilai palsu.

Ringkasan Volunteer:

- Seluruh pengajuan milik akun, dipisahkan pending/accepted/rejected.
- Riwayat hanya accepted pada kegiatan approved, active/completed, belum
  dihapus, dan sudah berakhir menurut waktu DB. Batasnya selesai_at, fallback
  mulai_at bila waktu selesai kosong. Hadir/Tidak hadir/Belum dicatat tetap
  dibedakan; diterima tidak otomatis dianggap Hadir.
- Jumlah sertifikat active/revoked yang tersimpan untuk akun. Membuka detail
  tidak menerbitkan, mencabut, menyinkronkan, atau mengunduh sertifikat.

Ringkasan Organizer:

- Jumlah kegiatan milik `organizer_id` akun yang belum dihapus, dipisahkan
  berdasarkan status publikasi. Kegiatan ditandai selesai dihitung terpisah
  sebagai bagian dari kegiatan tersebut, bukan ditambahkan ke total.
- Jumlah pengajuan pada kegiatan miliknya, dipisahkan pending/accepted/rejected.
  Ini jumlah pengajuan, bukan jumlah orang unik lintas kegiatan.
- Kegiatan lama tanpa pemilik tidak dicocokkan berdasarkan nama Organizer.

Akun belum memilih peran memiliki summary null. Sistem tidak menyimpulkan
bahwa akun tersebut tidak pernah memiliki pendaftaran historis. Peran dan
semua data lama tetap dipertahankan.

## Kontrak HTTP dan batas data

`GET admin-pengguna.php` menyajikan HTML. Header `Accept: application/json`
memilih JSON, dengan status sukses 200. Semua metode selain GET ditolak 405.
Daftar dan detail memerlukan role Admin terbaru dari database melalui
`requireAccountRole`; parameter `admin_id`, `user_id`, atau role sesi lama
tidak menggantikan pemeriksaan tersebut. Akun Admin tidak dapat dibuka sebagai
target direktori; target Admin/tidak ditemukan sama-sama menghasilkan 404.

| Parameter | Aturan |
| --- | --- |
| `q` | Opsional, UTF-8 valid, maksimal 100 karakter; sebagian username atau email. Spasi tepi dibuang; karakter kontrol ditolak. |
| `role` | `all` (default), `volunteer`, `organizer`, atau `unselected`. Nilai terakhir berarti role NULL. |
| `page` | Integer 1–1.000.000; default 1; melampaui hasil terakhir dikembalikan ke halaman terakhir. |
| `id` | Opsional, integer positif maksimal 4.294.967.295; membuka detail. Filter/page yang menyertainya menjadi konteks tautan kembali. |

Array dan parameter tidak valid menghasilkan 422 `INVALID_USER_FILTER`.
Kata kunci memakai prepared statements dan `LIKE ... ESCAPE '!'`, sehingga
persen, underscore, tanda seru, backslash, dan teks SQL tidak menjadi pola/
perintah dari pengguna. Pencocokan huruf mengikuti kolasi database.

JSON daftar berisi `users`, `stats`, `filters`, `total`, `page`, dan `pages`.
Stats mencakup seluruh direktori, sedangkan total/page mengikuti pencarian.
Urutan stabil menggunakan `created_at DESC, id DESC`. Detail berisi `user`,
`summary`, `filters`, dan page asal. Daftar mengambil hanya kolom identitas;
detail memilih kolom profil yang disebutkan di atas secara eksplisit.

Password/hash, NIM, nomor telepon, nomor/file sertifikat, token, dan snapshot
audit tidak masuk respons data pengguna. Semua konten ditampilkan dengan
escape HTML, bukan disisipkan sebagai HTML mentah. Respons tetap `no-store`.
Tahap pertama tidak menyediakan ekspor atau mutasi melalui endpoint GET ini.
POST `kelola-akun.php` untuk status/verifikasi ditambahkan pada tahap kedua;
lihat [Status dan Verifikasi Akun](STATUS-VERIFIKASI-AKUN.md).

Query daftar/statistik/detail/ringkasan berjalan dalam transaksi read-only
dengan isolasi REPEATABLE READ. Snapshot menjaga konsistensi hitungan; waktu DB
menjadi acuan riwayat. Kegagalan di-rollback dan dilaporkan sebagai 500
`USER_DIRECTORY_FAILED`, tanpa membocorkan pesan SQL. Tautan pemuatan ulang
mempertahankan konteks URL. Tidak ada query ringkasan per baris pada daftar.

## Struktur dan model

| Berkas | Tanggung jawab |
| --- | --- |
| `public/admin-pengguna.php` | Metode, autentikasi/otorisasi Admin, negosiasi HTML/JSON. |
| `app/controllers/AdminUserController.php` | Koordinasi baca dan pemetaan kesalahan. |
| `app/models/AdminUserDirectory.php` | Validasi query, snapshot, pencarian/paginasi dan ringkasan sesuai peran. |
| `app/views/admin-users.php` | Daftar/detail, form, tabel, ringkasan, keadaan kosong/gagal. |
| `app/views/admin-navigation.php` | Tautan Pengguna dan penanda halaman aktif. |
| `public/assets/css/volunova-admin-users.css` | Form, region gulir, header sticky dan tabel bertumpuk melalui container query. |

```mermaid
classDiagram
    AdminUserController --> AdminUserDirectory
    class AdminUserController {
        +read(query) array
    }
    class AdminUserDirectory {
        +read(query) array
        -validate(query) array
        -volunteerSummary(userId, asOf) array
        -organizerSummary(userId) array
    }
```

Tidak ada migrasi, dependensi baru, atau perubahan data database utama.
Gunakan skema/migrasi sampai 009 yang telah tersedia untuk proyek ini.

## Verifikasi 9 Desember 2026

```powershell
npm.cmd --prefix tests/ui run users
```

**16 kelompok pemeriksaan lulus**, termasuk sembilan keadaan axe: daftar,
detail Organizer, detail Volunteer, akun belum memilih peran, hasil pencarian
kosong, query tidak valid, pengguna tidak ditemukan, kegagalan DB, dan tidak
ada pengguna non-Admin. Pemeriksaan PHP/MySQL mencakup role terbaru, larangan
mutasi, penyaringan target Admin, validasi, SQL/LIKE literal, paging, privasi,
ketepatan ringkasan, pemilikan kegiatan dan penghapusan, serta snapshot tujuh
tabel tetap sama sebelum/sesudah rangkaian GET.

Browser menguji keyboard, fokus di atas navigasi mobile, region gulir,
URL/detail/kembali/paginasi, pencarian dan detail tanpa JavaScript, serta
logout native ber-CSRF. Layout diperiksa pada 320/390/768/1280 px dengan teks
normal dan 200%, termasuk email 100 karakter, input di dalam panel, dan lebar
caption. Screenshot mobile diperiksa secara visual; caption yang semula
terpecah per huruf diperbaiki dengan display block pada mode bertumpuk.

Regresi lulus: publikasi 21, Manajemen Kegiatan 15, peran 18 kelompok,
serta audit UI tujuh halaman. Sintaks PHP/JS dan alias HTTP Apache untuk
halaman/CSS baru diperiksa. Semua uji memakai database bertoken milik run
yang terpisah pada server MySQL sementara port 13308. Hasil dan screenshot
tersimpan di `tmp/admin-users-tests/`.

Browser yang diuji adalah Edge headless, termasuk zona America/Los_Angeles
untuk memastikan label WIB. Firefox/Safari, pembaca layar, perangkat nyata,
uji bersama pengguna, dan beban NFR belum diuji. Axe tidak membuktikan
kepatuhan WCAG penuh. Tabel tetap dapat digulir jika container query tidak
tersedia; tidak ada polyfill atau JavaScript baru.
