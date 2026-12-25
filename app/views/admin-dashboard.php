<?php
$activity = $result['activity'] ?? null;
$isPublicationPage = ($activeAdminPage ?? ($activity ? 'publication' : 'home')) === 'publication';
$pageTitle = $activity ? 'Tinjau Publikasi Kegiatan' : ($isPublicationPage ? 'Publikasi Kegiatan' : 'Beranda Admin');
$publicationLabels = ['draft' => 'Belum diajukan', 'pending' => 'Menunggu Admin', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $pageTitle ?> | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-organizer.css">
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-publication.js" defer></script>
  <script src="assets/js/volunova-activity-search.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="eyebrow">Admin</p>
    <h1 id="main-content" tabindex="-1"><?= $pageTitle ?></h1>
    <p class="lead"><?= $isPublicationPage ? 'Tinjau pengajuan Organizer sebelum kegiatan ditampilkan untuk Volunteer.' : 'Halo, ' . escapeHtml($account['nama']) . '. Pantau ringkasan aplikasi dan tinjau pengajuan kegiatan.' ?></p>
    <?php if ($feedback): ?><p id="publicationFeedback" class="<?= $feedback['ok'] ? 'note' : 'alert' ?>" role="<?= $feedback['ok'] ? 'status' : 'alert' ?>"><?= escapeHtml($feedback['message']) ?></p><?php endif; ?>
    <?php if (!$result['ok']): ?>
      <p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p>
      <a class="btn btn-outline" href="admin.php">Kembali ke Beranda</a>
    <?php elseif ($activity): ?>
      <section class="card detail" aria-labelledby="reviewTitle">
        <h2 id="reviewTitle"><?= escapeHtml($activity['judul']) ?></h2>
        <dl class="info">
        <?php foreach (['Kategori' => $activity['category_label'], 'Status kegiatan' => ActivityStatus::LABELS[$activity['status']], 'Publikasi' => $publicationLabels[$activity['publication_status']], 'Organizer' => $activity['organizer'], 'Tanggal' => $activity['tanggal_label'], 'Waktu' => $activity['waktu_label'], 'Lokasi' => $activity['lokasi'], 'Kuota peserta' => (string) $activity['kuota'], 'Batas pendaftaran' => $activity['batas_pendaftaran_label']] as $label => $value): ?>
          <dt><?= $label ?></dt><dd><?= escapeHtml($value) ?></dd>
        <?php endforeach; ?>
        </dl>
        <h3>Ringkasan</h3><p><?= escapeHtml($activity['ringkas']) ?></p>
        <h3>Deskripsi</h3><p class="preserve-lines"><?= escapeHtml($activity['deskripsi']) ?></p>
        <?php if ($activity['reviewed_at']): ?><p>Ditinjau oleh <?= escapeHtml($activity['reviewer_name'] ?? '') ?> pada <?= escapeHtml($activity['reviewed_at']) ?> WIB.</p><?php endif; ?>
        <?php if ($activity['rejection_reason']): ?><h3>Alasan penolakan</h3><p class="preserve-lines"><?= escapeHtml($activity['rejection_reason']) ?></p><?php endif; ?>
      </section>
      <?php if ($activity['publication_status'] === 'pending'): ?>
      <section class="card" aria-labelledby="decisionTitle">
        <h2 id="decisionTitle">Keputusan publikasi</h2>
        <p>Pengajuan dengan jadwal atau batas pendaftaran yang sudah lewat tidak dapat disetujui.</p>
        <?php $publicationAction = 'approved'; require __DIR__ . '/publication-form.php'; ?>
        <?php $publicationAction = 'rejected'; require __DIR__ . '/publication-form.php'; ?>
      </section>
      <?php else: ?><p class="note">Pengajuan ini tidak sedang menunggu keputusan. Status yang tersimpan ditampilkan di atas.</p><?php endif; ?>
      <a class="btn btn-outline" href="admin.php?filter=pending">Kembali ke publikasi</a>
    <?php else: ?>
      <?php if (!$isPublicationPage): ?>
      <div class="actions"><a class="btn btn-outline" href="admin-pengguna.php">Manajemen Pengguna</a><a class="btn btn-outline" href="admin-monitoring.php">Monitoring Kegiatan</a></div>
      <dl class="admin-stats" aria-label="Ringkasan aplikasi">
        <?php foreach (['users' => 'Total akun', 'activities' => 'Total kegiatan', 'pending' => 'Menunggu Admin', 'active' => 'Kegiatan aktif', 'completed' => 'Kegiatan selesai'] as $key => $label): ?><div><dt><?= $label ?></dt><dd><?= $result['stats'][$key] ?></dd></div><?php endforeach; ?>
      </dl>
      <?php endif; ?>
      <section aria-labelledby="reviewQueue" id="queueSection">
        <h2 id="reviewQueue">Pengajuan publikasi</h2>
        <search aria-label="Filter publikasi"><form class="admin-filter" action="admin.php" method="get" data-search-overlay="Filter publikasi" data-search-default-filter="pending">
          <label for="publicationFilter">Status publikasi</label>
          <select id="publicationFilter" name="filter"><?php foreach ($publicationLabels as $key => $label): ?><option value="<?= $key ?>"<?= $result['filter'] === $key ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select>
          <button class="btn btn-outline" type="submit">Tampilkan</button>
        </form></search>
        <p><?= $result['total'] ?> kegiatan pada filter ini. Halaman <?= $result['page'] ?> dari <?= $result['pages'] ?>.</p>
        <?php if (!$result['activities']): ?><p class="note"><?= $result['filter'] === 'pending' ? 'Belum ada pengajuan yang menunggu Admin. Organizer perlu membuka Kegiatan Saya, lalu memilih Ajukan publikasi pada draft kegiatannya.' : 'Belum ada kegiatan pada status ini.' ?></p><?php endif; ?>
        <ul class="activity-list"><?php foreach ($result['activities'] as $item): ?>
          <li><article class="card"><h3><?= escapeHtml($item['judul']) ?></h3>
            <p>Organizer: <?= escapeHtml($item['organizer']) ?> · <?= escapeHtml($item['tanggal_label']) ?></p>
            <p>Publikasi: <?= $publicationLabels[$item['publication_status']] ?></p>
            <p>Status kegiatan: <?= ActivityStatus::LABELS[$item['status']] ?></p>
            <p><?= escapeHtml($item['ringkas']) ?></p>
            <a class="btn btn-green" href="admin.php?id=<?= $item['id'] ?>" aria-label="Tinjau kegiatan: <?= escapeHtml($item['judul']) ?>">Tinjau kegiatan</a>
          </article></li>
        <?php endforeach; ?></ul>
        <div class="actions">
          <?php if ($result['page'] > 1): ?><a class="btn btn-outline" href="admin.php?filter=<?= $result['filter'] ?>&amp;page=<?= $result['page'] - 1 ?>">Halaman sebelumnya</a><?php endif; ?>
          <?php if ($result['page'] < $result['pages']): ?><a class="btn btn-outline" href="admin.php?filter=<?= $result['filter'] ?>&amp;page=<?= $result['page'] + 1 ?>">Halaman berikutnya</a><?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </div></main>
</body>
</html>
