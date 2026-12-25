<?php
$labels = ['all' => 'Semua', 'present' => 'Hadir', 'absent' => 'Tidak hadir', 'unmarked' => 'Belum dicatat'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Riwayat Kegiatan | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <link rel="stylesheet" href="assets/css/volunova-history.css">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-activity-search.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/volunteer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; Riwayat Kegiatan</p>
    <h1 id="main-content" tabindex="-1">Riwayat Kegiatan</h1>
    <p class="lead">Kegiatan yang pendaftarannya diterima dan waktunya sudah berakhir.</p>
    <?php if (!$result['ok']): ?>
      <p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p>
      <a class="btn btn-outline" href="riwayat-kegiatan.php"><?= ($result['code'] ?? '') === 'INVALID_HISTORY_FILTER' ? 'Atur ulang filter' : 'Coba muat ulang' ?></a>
    <?php else: ?>
      <p class="note">Status kehadiran mengikuti pencatatan terbaru Organizer. Belum dicatat berarti Organizer belum menyimpan hasil kehadiran.</p>
      <p>Jika waktu selesai kegiatan tidak diisi, waktu mulai dipakai sebagai batas riwayat.</p>
      <dl class="admin-stats" aria-label="Ringkasan riwayat">
        <?php foreach (['total' => 'Total kegiatan', 'present' => 'Hadir', 'absent' => 'Tidak hadir', 'unmarked' => 'Belum dicatat'] as $key => $label): ?><div><dt><?= $label ?></dt><dd><?= $result['stats'][$key] ?></dd></div><?php endforeach; ?>
      </dl>
      <p class="note">Sertifikat diberikan otomatis setelah kehadiran Hadir. Koreksi menjadi Tidak hadir mencabut sertifikat; kembali Hadir mengaktifkan sertifikat yang sama.</p>
      <search aria-label="Filter riwayat kegiatan">
        <form action="riwayat-kegiatan.php" method="get" class="history-filter" data-search-overlay="Filter riwayat">
          <fieldset><legend>Filter kehadiran</legend><div class="history-options">
            <?php foreach ($labels as $key => $label): ?><div class="history-option"><input type="radio" name="filter" id="history-<?= $key ?>" value="<?= $key ?>"<?= $result['filter'] === $key ? ' checked' : '' ?>><label for="history-<?= $key ?>"><?= $label ?></label></div><?php endforeach; ?>
          </div></fieldset>
          <button class="btn btn-outline" type="submit">Tampilkan riwayat</button>
        </form>
      </search>
      <p><?= $result['total'] ?> kegiatan pada filter ini. Halaman <?= $result['page'] ?> dari <?= $result['pages'] ?>.</p>
      <?php if (!$result['activities']): ?>
        <p class="note"><?= $result['stats']['total'] === 0 ? 'Belum ada riwayat kegiatan.' : 'Tidak ada riwayat dengan status kehadiran ini.' ?></p>
        <?php if ($result['stats']['total'] > 0): ?><a class="btn btn-outline" href="riwayat-kegiatan.php">Tampilkan semua riwayat</a><?php endif; ?>
      <?php endif; ?>
      <ul class="activity-list" role="list"><?php foreach ($result['activities'] as $activity): ?><li><article class="card">
        <h2><?= escapeHtml($activity['judul']) ?></h2>
        <p class="registration-status">Kehadiran: <?= $labels[$activity['pendaftaran']['attendance_status']] ?></p>
        <dl class="info">
          <dt>Waktu kegiatan</dt><dd><?= escapeHtml($activity['waktu_label']) ?></dd>
          <dt>Organizer</dt><dd><?= escapeHtml($activity['organizer']) ?></dd>
          <dt>Lokasi</dt><dd><?= escapeHtml($activity['lokasi']) ?></dd>
          <dt>Tanggal pendaftaran</dt><dd><?= escapeHtml($activity['pendaftaran']['created_at_label']) ?></dd>
          <?php if ($activity['pendaftaran']['attendance_recorded_at_label']): ?><dt>Pencatatan kehadiran terakhir</dt><dd><?= escapeHtml($activity['pendaftaran']['attendance_recorded_at_label']) ?></dd><?php endif; ?>
        </dl>
        <p><?= escapeHtml($activity['ringkas']) ?></p>
        <?php if ($activity['award'] && $activity['award']['status'] === 'active'): ?>
          <p>Sertifikat aktif.</p>
          <p><a class="btn btn-outline" href="sertifikat.php?id=<?= $activity['award']['id'] ?>" aria-label="Unduh sertifikat PDF: <?= escapeHtml($activity['judul']) ?>">Unduh sertifikat PDF</a></p>
        <?php elseif ($activity['award']): ?><p class="note">Sertifikat dicabut karena kehadiran tidak lagi dinyatakan Hadir.</p>
        <?php else: ?><p><?= $activity['pendaftaran']['attendance_status'] === 'present' ? 'Sertifikat belum diterbitkan.' : 'Sertifikat tersedia setelah kehadiran dinyatakan Hadir.' ?></p><?php endif; ?>
        <a class="btn btn-green" href="volunova-kegiatan-detail.html?id=<?= $activity['id'] ?>" aria-label="Detail kegiatan: <?= escapeHtml($activity['judul']) ?>">Detail kegiatan</a>
      </article></li><?php endforeach; ?></ul>
      <nav class="actions" aria-label="Halaman riwayat">
        <?php if ($result['page'] > 1): ?><a class="btn btn-outline" href="riwayat-kegiatan.php?filter=<?= $result['filter'] ?>&amp;page=<?= $result['page'] - 1 ?>">Halaman sebelumnya</a><?php endif; ?>
        <?php if ($result['page'] < $result['pages']): ?><a class="btn btn-outline" href="riwayat-kegiatan.php?filter=<?= $result['filter'] ?>&amp;page=<?= $result['page'] + 1 ?>">Halaman berikutnya</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </div></main>
</body>
</html>
