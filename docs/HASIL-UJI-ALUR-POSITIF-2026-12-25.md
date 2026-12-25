# Hasil Pengujian Alur Positif Volunova

Tanggal: 25 Desember 2026 (WIB).
Pencatatan akhir: 21.38 WIB.

**Kesimpulan: alur berhasil dari registrasi sampai unduhan sertifikat dinyatakan
lulus berdasarkan konfirmasi pengguna pada setiap langkah.** Pengguna menjalankan
antarmuka secara manual; asisten memberikan panduan dan menyiapkan data pendukung.

## Lingkungan dan lingkup

- Aplikasi lokal: PHP native/MySQL, kode setelah penambahan verifikasi KTM dan
  menu Kegiatan pada sidebar Volunteer, dengan migrasi sampai 014.
- Server pengujian: `http://127.0.0.1:8001/`.
- Database: `volunova_manual_20261224_e3dbea61`, terpisah dari database utama.
- Launcher: `scripts/start-manual-testing.ps1`; dijalankan melalui PowerShell
  dengan ExecutionPolicy Bypass pada proses tersebut setelah eksekusi langsung
  diblokir kebijakan Windows.
- Sesi ini khusus alur positif. Skenario negatif, koreksi/penolakan, keamanan,
  beban, kompatibilitas lintas browser dan seluruh target NFR tidak diuji dalam
  sesi manual ini. Hasil otomatis terdahulu merupakan bukti terpisah.
- Akun Organizer/Volunteer didaftarkan melalui antarmuka. Akun Admin khusus uji
  dibuat melalui CLI resmi pada database manual, tanpa mengubah Admin lama.

## Data uji

| Data | Nilai |
| --- | --- |
| Organizer | `e2eorganizer01` / Organizer Testing |
| Volunteer | `e2evolunteer01` / Volunteer Testing |
| Admin | `e2eadmin01` |
| Kegiatan | E2E Bersih Taman Volunova |
| ID kegiatan pada database manual | 3 |
| Kategori | Lingkungan |
| Lokasi | Taman Uji Volunova, Bandung |
| Jadwal | 25 Desember 2026, 21.30–21.35 WIB |
| Kuota | 5 peserta |
| Batas pendaftaran | Kosong, mengikuti waktu mulai |
| Dokumen verifikasi | Dua gambar KTM sintetis, berlabel DATA UJI — BUKAN KARTU MAHASISWA RESMI |

Kata sandi tidak disalin ke laporan. Gambar dummy berada pada
`tmp/testing-preparation/e2e-positive/ktm-organizer-testing.png` dan
`tmp/testing-preparation/e2e-positive/ktm-volunteer-testing.png`.

## Hasil langkah manual

Semua status Lulus di bawah berasal dari konfirmasi pengguna setelah panduan
menyebutkan hasil yang diharapkan. Ini bukan klaim bahwa asisten mengoperasikan
seluruh langkah atau memeriksa berkas PDF akhir secara langsung.

| Langkah | Pemeriksaan | Hasil yang dikonfirmasi | Status |
| --- | --- | --- | --- |
| 1 | Lingkungan pengujian | Server berjalan dan landing page dapat dibuka. | Lulus |
| 2 | Registrasi Organizer | Akun berhasil dibuat dan diarahkan ke halaman masuk. | Lulus |
| 3 | Login dan peran Organizer | Akun masuk, memilih Organizer, dan membuka berandanya. | Lulus |
| 4 | Profil Organizer | Data profil lengkap disimpan dan tetap tampil setelah muat ulang. | Lulus |
| 5 | Pengajuan KTM Organizer | Foto dummy dan pengajuan tersimpan dengan status Menunggu Admin. | Lulus |
| 6 | Persetujuan KTM Organizer | Admin menyetujui; status Terverifikasi, riwayat Disetujui, foto pengajuan dihapus. | Lulus |
| 7 | Registrasi Volunteer | Akun berhasil dibuat dan diarahkan ke halaman masuk. | Lulus |
| 8 | Login dan peran Volunteer | Akun masuk sebagai Volunteer dan menampilkan navigasi yang sesuai. | Lulus |
| 9 | Profil Volunteer | Volunteer Testing tersimpan sebagai profil lengkap. | Lulus |
| 10 | Pengajuan KTM Volunteer | Foto dummy dan pengajuan tersimpan dengan status Menunggu Admin. | Lulus |
| 11 | Persetujuan KTM Volunteer | Admin menyetujui dan Profil Volunteer menampilkan Terverifikasi. | Lulus |
| 12 | Pembuatan kegiatan | Organizer menyimpan kegiatan miliknya sebagai draft dengan jadwal dan kuota uji. | Lulus |
| 13 | Pengajuan publikasi | Publikasi berubah menjadi Menunggu Admin. | Lulus |
| 14 | Persetujuan publikasi | Admin menyetujui; kegiatan menjadi Disetujui/Aktif dan tersedia untuk Volunteer. | Lulus |
| 15 | Pendaftaran kegiatan | Volunteer mengirim pengajuan; status Menunggu verifikasi, sisa kuota 4 dari 5. | Lulus |
| 16 | Penerimaan pendaftar | Organizer menerima Volunteer; status Diterima dan sisa kuota tetap 4 dari 5. | Lulus |
| 17 | Hasil penerimaan di Volunteer | Detail kegiatan menampilkan Diterima dan kehadiran Belum dicatat. | Lulus |
| 18 | Pencatatan kehadiran | Setelah waktu selesai, Organizer menyimpan Hadir dengan riwayat pencatatan. | Lulus |
| 19 | Riwayat dan sertifikat | Volunteer membuka Riwayat dan mengunduh PDF; isi sertifikat dinyatakan sesuai. | Lulus |

Pada langkah 19, pemeriksaan yang diminta mencakup nama penerima Volunteer
Testing, judul kegiatan, Organizer `e2eorganizer01`, tanggal 25 Desember 2026,
nomor sertifikat terisi, serta tulisan/tata letak terbaca dan tidak terpotong.
Pengguna mengonfirmasi: **“Sertifikat berhasil diunduh dan sesuai.”**

## Bukti dan kedudukan hasil

- Bukti utama adalah konfirmasi pengguna dalam percakapan pada masing-masing
  langkah; screenshot/PDF akhir tidak dilampirkan untuk pemeriksaan asisten.
- Pemeriksaan read-only asisten menemukan kegiatan ID 3, jadwal 21.30–21.35 WIB,
  dan publikasi approved/status active pada database manual. Ini mendukung
  konteks jadwal, bukan pengganti konfirmasi manual untuk semua langkah.
- Tidak ada percepatan waktu atau perubahan tanggal melalui database oleh
  asisten pada alur ini. Panduan meminta pencatatan Hadir sesudah 21.35 WIB.
- Dokumen ini terpisah dari test case dan sesi sebelumnya yang dijeda; hasil
  TC-REV-04 dan hasil lama tidak ditimpa atau dinyatakan selesai oleh sesi ini.
- Hasil ini menyatakan keberhasilan alur positif yang dipilih, bukan kelulusan
  seluruh fungsi atau seluruh persyaratan kualitas Volunova.

Server dapat dihentikan dengan Ctrl+C pada terminal launcher setelah pengujian
selesai. Menghentikan server tidak menghapus database maupun PDF yang diunduh.

## Temuan tambahan setelah alur utama

Pengguna melaporkan ringkasan Monitoring Admin masih menampilkan Selesai 0
meskipun kegiatan uji sudah berakhir dan sertifikat telah diunduh. Pemeriksaan
read-only pada 25 Desember 2026 pukul 21.40 WIB menemukan kegiatan ID 3 berakhir
21.35 WIB, tetapi lifecycle tersimpan masih active, dengan publikasi approved.
ActivityMonitoring menghitung Selesai dari status=completed; pencatatan Hadir
dan penerbitan sertifikat mengikuti batas waktu dan tidak mengubah lifecycle.
Belum ada alur otomatis untuk menuntaskan lifecycle kegiatan. Akibatnya,
ringkasan status tersimpan tidak mewakili jadwal yang sudah berakhir.

Temuan ini merupakan kekurangan konsistensi status/tampilan yang belum
diperbaiki, terpisah dari keberhasilan alur sertifikat di atas. Tidak ada status
database yang diubah untuk membuat angka ringkasan tampak lulus. Aturan serta
implementasi perubahan status perlu ditindaklanjuti pada pekerjaan terkait.


### Tindak lanjut perbaikan 25 Desember 2026

Temuan ringkasan Selesai 0 di atas telah diperbaiki melalui aturan status
berdasarkan jadwal saat data dimuat. Pemeriksaan otomatis/read-only pada data
E2E menghasilkan Selesai 1, kartu/detail Organizer Selesai, kegiatan keluar dari
katalog/beranda Volunteer, serta Riwayat/sertifikat active tetap tersedia.
Data database utama dan manual tidak berubah. Lihat [Status Kegiatan](STATUS-KEGIATAN.md)
untuk bukti 211 kelompok regresi/batas waktu dan batas implementasi. Ini hasil
verifikasi perbaikan oleh asisten, bukan konfirmasi pengujian ulang antarmuka
oleh pengguna. Hasil 19 langkah manual sebelumnya tetap dipertahankan.

### Konfirmasi pemeriksaan ulang manual

Setelah server pengujian dinyalakan kembali dan pengguna diberikan panduan
pemeriksaan tiga peran, pengguna mengonfirmasi **“Sudah aman”**. Pemeriksaan
ulang berikut dicatat Lulus berdasarkan konfirmasi tersebut:

- Admin: kegiatan uji masuk Selesai; ringkasan tanpa filter Draft 1, Aktif 1,
  Selesai 1.
- Organizer: E2E Bersih Taman Volunova berstatus Selesai di Kegiatan Saya.
- Volunteer: kegiatan tidak lagi muncul di Beranda/Kegiatan, tetapi Riwayat
  serta unduhan sertifikat tetap tersedia.

Temuan konsistensi status dinyatakan selesai pada lingkup pemeriksaan ini.
Konfirmasi manual ini melengkapi verifikasi otomatis di bagian sebelumnya;
tidak menyatakan seluruh skenario aplikasi telah diuji.
