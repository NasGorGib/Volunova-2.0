# Baseline sebelum Refactor 12 Kelas Volunova

Waktu penyelesaian: 2026-12-31T23:55:54.688245+07:00.

## Status tahap

Tahap 1 selesai sebagai pemetaan tertulis; Tahap 2 selesai sebagai cadangan, branch lokal, pemeriksaan sintaks dan pencatatan hasil uji awal. Refactor aplikasi belum dimulai. Baseline pengujian belum seluruhnya hijau: satu suite peran gagal pada setup fixture legacy.

## Cadangan dan branch

- Branch awal: `main`. Branch kerja sekarang: `refactor/12-kelas-dppl`.
- HEAD awal dan sekarang tetap `f511a7a6272660de0e041c64b56d92ef3d0b0686`. Belum ada commit atau push baru.
- Perubahan lama yang belum di-commit dan file baru tetap ada. Pindah branch tidak otomatis menyimpan perubahan tersebut menjadi commit atau mengisolasinya seperti checkout terpisah.
- Lokasi cadangan lokal: `output/refactor-baseline/20261231-234950` (diabaikan Git).
- ZIP `Volunova-sebelum-refactor.zip` memuat 262 file sumber aktual, termasuk file baru yang belum dilacak. Entri ZIP serta SHA-256 setiap file telah dibandingkan dengan sumber.
- SHA-256 ZIP: `e10da0d0956470edd7d72dee4065b7eef5a9de0e1b45c0d952e4256e4c69e325`.
- `history.bundle` menyimpan riwayat yang dapat dijangkau dari HEAD dan sudah lolos git bundle verify; `working-tree.patch` mencatat perbedaan tracked terhadap HEAD termasuk penghapusan, `staged.patch` menyimpan perubahan yang sebelumnya sudah staged, dan `git-status-before.txt` mencatat status awal.
- `manifest.json` menyimpan hash/ukuran file dan `class-inventory.json` menyimpan inventaris kelas sebelum refactor. `git-index-before.bin` disimpan sebagai bukti cadangan index, bukan untuk ditimpa ke proyek secara sembarang.
- Cadangan ini adalah sumber aplikasi, bukan salinan database akun. Tidak mencakup database utama/manual, folder data MySQL, node_modules, tmp, output, .env atau konfigurasi lokal yang diabaikan Git. Pustaka/aset yang dilacak Git ikut dicadangkan.

## Hasil pengujian awal

Pengujian menggunakan PHP 8.1.10, MySQL 8.0.30 lokal pada 127.0.0.1:34297 dan direktori data khusus di tmp/refactor-stage-1-2-20261231/mysql-data. Setiap suite fitur memakai database volunova_test_* dan token pemiliknya sendiri. Tidak memakai database utama maupun database manual pengguna. Proses MySQL khusus tahap ini telah dihentikan setelah pengujian.

| Suite | Hasil | Durasi (detik) |
|---|---|---|
| roles | Gagal saat setup fixture legacy | 1 |
| organizer | Lulus | 13 |
| registration | Lulus | 14 |
| review | Lulus | 20 |
| publication | Lulus | 22 |
| history | Lulus | 14 |
| attendance | Lulus | 33 |
| awards | Lulus | 20 |
| search | Lulus | 13 |
| management | Lulus | 15 |
| users | Lulus | 16 |
| monitoring | Lulus | 17 |
| categories | Lulus | 9 |
| accounts | Lulus | 15 |
| notifications | Lulus | 19 |
| home | Lulus | 10 |
| sidebar | Lulus | 49 |
| organizer-home | Lulus | 10 |
| activity-status | Lulus | 8 |
| verification | Lulus | 15 |
| audit | Lulus | 15 |

- Suite fitur: 19 lulus dari 20; roles gagal. Audit antarmuka tambahan: lulus. Total 20 proses lulus dari 21 yang dijalankan.
- Sidebar memeriksa 35 kunjungan halaman lintas akun/peran; hasil dan daftar kunjungannya tersimpan pada artefak sidebar.
- Audit tambahan merekam 29 keadaan viewport/halaman dan 15 screenshot. Audit ini memakai respons backend tiruan (mockedBackend=true); bukti backend nyata berasal dari suite fitur, bukan audit tiruan ini.
- Total screenshot pembanding yang diarsipkan: 72. Ini baseline baru, belum perbandingan sebelum/sesudah refactor.

## Temuan awal: suite roles

Suite berhenti pada tests/backend/roles.php:31 saat mode setup-legacy. Fixture membuat skema lama dengan menghapus definisi kolom users.role, tetapi bagian penyesuaian kebijakan KTM pada database/volunova.sql masih menjalankan query dengan syarat role. MySQL mengembalikan `Unknown column 'role' in 'where clause'`.

Ini ditemukan sebelum refactor. Suite roles tidak dianggap lulus dan pemeriksaan di dalam suite yang belum dijalankan tidak diklaim berhasil. Hasil ini menunjukkan ketidakcocokan setup fixture legacy dengan skema terkini; bukan bukti bahwa alur pilih peran di website gagal. Suite fitur lain yang memakai peran tetap diuji, tetapi tidak menggantikan cakupan lengkap roles.

Tidak ada fixture, skema atau aplikasi yang diperbaiki pada Tahap 1–2. Temuan ini perlu diselesaikan sebagai pekerjaan pengujian terpisah sebelum menetapkan baseline hijau untuk implementasi refactor; jangan menonaktifkan assertion atau melewati tesnya.

## Pemeriksaan keutuhan

- 262 file awal diperiksa kembali: tidak ada perubahan isi atau file hilang.
- 142 file PHP diperiksa dengan php -l: semuanya valid.
- HEAD serta index Git tetap sama. Berkas DPPL final DOCX dan PDF mempunyai hash yang sama dengan awal.
- File aplikasi, HTML/CSS/JavaScript, template, skema dan fixture pengujian tidak diubah. Penambahan yang masuk daftar perubahan Git pada pekerjaan ini hanya dua dokumen persiapan.

## Cara meninjau dan menggunakan cadangan

1. Tinjau REFACTOR-12-KELAS.md untuk pemetaan atribut/method/relationship dan titik transaksi yang harus dipertahankan.
2. Untuk memeriksa cadangan, ekstrak ZIP ke folder baru di luar direktori proyek aktif; cocokkan berkas dengan manifest.json. Jangan menimpa direktori aktif untuk sekadar meninjau.
3. Ketika kelak perlu pemulihan, gunakan sumber ZIP sebagai kondisi working tree awal, sedangkan bundle/patch/status membantu memulihkan konteks Git. Jangan memakai reset --hard atau clean pada perubahan pengguna tanpa instruksi.
4. Hasil uji mentah ada pada test-logs; JSON/screenshot pembanding ada pada test-artifacts di folder cadangan. Beberapa suite yang gagal mungkin meninggalkan database di direktori server uji yang sudah berhenti; tidak ada penghapusan otomatis terhadap database utama.
5. Dokumen persiapan ini bukan DUPL dan tidak mengubah DPPL yang telah disetujui. Lanjut ke perubahan kode hanya setelah instruksi pengguna.
