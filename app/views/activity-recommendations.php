<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Rekomendasi Kegiatan | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css">
  <script src="assets/js/volunova-app.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/volunteer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; Rekomendasi Kegiatan</p>
    <h1 id="main-content" tabindex="-1">Rekomendasi Kegiatan</h1>
    <p class="lead">Kegiatan yang masih membuka pendaftaran dan memiliki tempat tersedia.</p>
    <?php if (!$result['ok']): ?><p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p><a class="btn btn-outline" href="rekomendasi-kegiatan.php">Coba muat ulang</a>
    <?php else: ?>
      <p class="note">Urutan mengutamakan kecocokan domisili, lalu kategori dari riwayat Hadir, kemudian jadwal terdekat. Kecocokan lokasi memakai teks alamat, bukan jarak perjalanan.</p>
      <p>Data per <?= escapeHtml($result['as_of_label']) ?> WIB. Menampilkan maksimal 12 kegiatan. <a class="profile-link" href="rekomendasi-kegiatan.php">Perbarui rekomendasi</a></p>
      <?php if (!$result['basis']['has_location']): ?><p>Domisili belum tersedia pada profil. <a class="profile-link" href="volunova-profile.html">Lengkapi profil</a> agar lokasi dapat dipertimbangkan.</p><?php endif; ?>
      <?php if (!$result['basis']['has_history']): ?><p>Belum ada kategori riwayat Hadir yang memenuhi syarat. Kegiatan lain yang masih tersedia tetap ditampilkan.</p><?php endif; ?>
      <?php if (!$result['activities']): ?><p class="note">Belum ada kegiatan yang dapat direkomendasikan. Periksa kembali ketika kegiatan baru tersedia.</p><?php endif; ?>
      <ul class="activity-list" role="list"><?php foreach ($result['activities'] as $activity): ?><li><article class="card">
        <h2><?= escapeHtml($activity['judul']) ?></h2>
        <div class="chips"><?php foreach (['Kategori: '.$activity['category_label'],'Lokasi: '.$activity['lokasi'],'Tanggal: '.$activity['tanggal_label'],'Kuota tersedia: '.$activity['sisa_kuota'].' dari '.$activity['kuota']] as $label): ?><span class="chip"><?= escapeHtml($label) ?></span><?php endforeach; ?></div>
        <p><?= escapeHtml($activity['ringkas']) ?></p>
        <p><strong>Alasan rekomendasi</strong></p><ul><?php foreach ($activity['reasons'] as $reason): ?><li><?= escapeHtml($reason) ?></li><?php endforeach; ?></ul>
        <p><a class="btn btn-green" href="volunova-kegiatan-detail.html?id=<?= $activity['id'] ?>" aria-label="Detail kegiatan: <?= escapeHtml($activity['judul']) ?>">Detail kegiatan</a></p>
      </article></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <a class="btn btn-outline" href="daftar-kegiatan.php">Buka semua kegiatan</a>
  </div></main>
</body>
</html>
