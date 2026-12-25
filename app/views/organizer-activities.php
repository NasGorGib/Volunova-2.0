<?php
$activity = $result['activity'] ?? null;
$statusLabels = ['draft' => 'Draft', 'active' => 'Aktif', 'completed' => 'Selesai'];
$publicationLabels = ['draft' => 'Belum diajukan', 'pending' => 'Menunggu Admin', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $activity ? escapeHtml($activity['judul']) : 'Kegiatan Saya' ?> | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-organizer.css">
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-publication.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/organizer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; <a href="kegiatan-saya.php">Kegiatan Saya</a><?= $activity ? ' &rsaquo; Detail' : '' ?></p>
    <h1 id="main-content" tabindex="-1"><?= $activity ? escapeHtml($activity['judul']) : 'Kegiatan Saya' ?></h1>
    <?php if ($feedback): ?><p class="<?= $feedback['ok'] ? 'note' : 'alert' ?>" role="<?= $feedback['ok'] ? 'status' : 'alert' ?>"><?= escapeHtml($feedback['message']) ?></p><?php endif; ?>
    <?php if (!$result['ok']): ?>
      <div class="alert" role="alert"><?= escapeHtml($result['message']) ?></div>
      <a class="btn btn-outline" href="kegiatan-saya.php">Kembali ke Kegiatan Saya</a>
    <?php elseif ($activity): ?>
      <p class="lead">Detail kegiatan milik akun Anda.</p>
      <?php if ($activity['status'] === 'draft' && in_array($activity['publication_status'], ['draft', 'rejected'], true)): ?>
        <div class="actions management-actions"><a class="btn btn-outline" href="ubah-kegiatan.php?id=<?= $activity['id'] ?>">Ubah kegiatan</a><a class="btn btn-outline" href="hapus-kegiatan.php?id=<?= $activity['id'] ?>">Hapus kegiatan</a></div>
      <?php else: ?><p class="note">Perubahan dan penghapusan dikunci untuk kegiatan yang menunggu persetujuan, disetujui, atau selesai.</p><?php endif; ?>
      <section class="card detail" aria-labelledby="ownActivityInfo">
        <h2 id="ownActivityInfo">Informasi kegiatan</h2>
        <dl class="info">
          <?php foreach (['Kategori' => $activity['category_label'], 'Status' => $statusLabels[$activity['status']], 'Organizer' => $activity['organizer'], 'Tanggal' => $activity['tanggal_label'], 'Waktu' => $activity['waktu_label'], 'Lokasi' => $activity['lokasi'], 'Kuota peserta' => (string) $activity['kuota'], 'Batas pendaftaran' => $activity['batas_pendaftaran_label']] as $label => $value): ?>
          <dt><?= $label ?></dt><dd><?= escapeHtml($value) ?></dd>
          <?php endforeach; ?>
        </dl>
        <h2>Ringkasan</h2><p><?= escapeHtml($activity['ringkas']) ?></p>
        <h2>Deskripsi</h2><p class="preserve-lines"><?= escapeHtml($activity['deskripsi']) ?></p>
      </section>
      <section class="card" aria-labelledby="publicationTitle">
        <h2 id="publicationTitle">Publikasi: <?= $publicationLabels[$activity['publication_status']] ?></h2>
        <?php if ($activity['publication_status'] === 'draft' && $activity['status'] === 'draft'): ?>
          <?php $publicationAction = 'submit'; require __DIR__ . '/publication-form.php'; ?>
        <?php elseif ($activity['publication_status'] === 'pending'): ?><p>Pengajuan sudah masuk ke antrean Admin. Kegiatan belum tampil untuk Volunteer.</p>
        <?php elseif ($activity['publication_status'] === 'rejected'): ?><h3>Alasan penolakan</h3><p class="preserve-lines"><?= escapeHtml($activity['rejection_reason'] ?? '') ?></p><p>Perbaiki melalui Ubah kegiatan, lalu ajukan kembali sebagai draft. Riwayat keputusan tetap disimpan.</p>
        <?php elseif ($activity['publication_status'] === 'approved'): ?><p>Publikasi kegiatan disetujui atau berasal dari kegiatan publik sebelum alur peninjauan tersedia.</p><a class="btn btn-outline" href="volunova-kegiatan-detail.html?id=<?= $activity['id'] ?>">Lihat halaman kegiatan</a>
        <?php else: ?><p>Status kegiatan tidak mendukung pengajuan publikasi saat ini.</p><?php endif; ?>
      </section>
      <?php if (!empty($result['publication_history'])): ?>
        <section class="card" aria-labelledby="publicationHistory"><h2 id="publicationHistory">Riwayat penolakan sebelum perbaikan</h2><p>Menampilkan maksimal 50 keputusan terbaru sebelum kegiatan diperbaiki.</p>
          <ol><?php foreach ($result['publication_history'] as $decision): ?><li><p><strong><?= escapeHtml($decision['judul']) ?></strong> — Ditolak (versi publikasi <?= $decision['publication_version'] ?>).</p><p><?= escapeHtml($decision['reviewed_at'] ? $decision['reviewed_at'] . ' WIB' : 'Waktu keputusan historis tidak tersedia.') ?></p><p class="preserve-lines"><?= escapeHtml($decision['rejection_reason'] ?? 'Alasan historis tidak tersedia.') ?></p></li><?php endforeach; ?></ol>
        </section>
      <?php endif; ?>
      <div class="actions"><a class="btn btn-green" href="pendaftar-kegiatan.php?activity_id=<?= $activity['id'] ?>">Daftar Pendaftar</a><a class="btn btn-outline" href="kehadiran-kegiatan.php?activity_id=<?= $activity['id'] ?>">Kehadiran Peserta</a><a class="btn btn-outline" href="kegiatan-saya.php">Kembali ke Kegiatan Saya</a><a class="btn btn-outline" href="tambah-kegiatan.php">Tambah kegiatan lain</a></div>
    <?php else: ?>
      <p class="lead">Kegiatan yang dibuat melalui akun Organizer Anda.</p>
      <p><a class="btn btn-green" href="tambah-kegiatan.php">Tambah Kegiatan</a></p>
      <?php if (!$result['activities']): ?><p class="note">Anda belum membuat kegiatan. Mulai dengan menambahkan kegiatan pertama Anda.</p><?php endif; ?>
      <ul class="activity-list">
        <?php foreach ($result['activities'] as $item): ?>
        <li><article class="card">
          <h2><?= escapeHtml($item['judul']) ?></h2>
          <div class="chips"><span class="chip">Status: <?= $statusLabels[$item['status']] ?></span><span class="chip">Publikasi: <?= $publicationLabels[$item['publication_status']] ?></span><span class="chip">Tanggal: <?= escapeHtml($item['tanggal_label']) ?></span><span class="chip">Kuota: <?= $item['kuota'] ?> peserta</span></div>
          <p><?= escapeHtml($item['ringkas']) ?></p>
          <a class="btn btn-outline" href="kegiatan-saya.php?id=<?= $item['id'] ?>" aria-label="Lihat detail: <?= escapeHtml($item['judul']) ?>">Lihat detail</a>
          <a class="btn btn-outline" href="pendaftar-kegiatan.php?activity_id=<?= $item['id'] ?>" aria-label="Daftar pendaftar: <?= escapeHtml($item['judul']) ?>">Daftar Pendaftar</a>
          <a class="btn btn-outline" href="kehadiran-kegiatan.php?activity_id=<?= $item['id'] ?>" aria-label="Kehadiran peserta: <?= escapeHtml($item['judul']) ?>">Kehadiran Peserta</a>
        </article></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div></main>
</body>
</html>
