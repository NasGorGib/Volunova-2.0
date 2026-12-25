<?php
$activity = $result['activity'] ?? null;
$registration = $result['registration'] ?? null;
$statusLabels = ['all' => 'Semua', 'pending' => 'Menunggu verifikasi', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'];
$baseUrl = $activity ? 'pendaftar-kegiatan.php?activity_id=' . $activity['id'] : 'kegiatan-saya.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $registration ? 'Tinjau Pendaftaran' : 'Daftar Pendaftar' ?> | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-organizer.css">
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-activity-search.js" defer></script>
  <script src="assets/js/volunova-registration-review.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/organizer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; <a href="kegiatan-saya.php">Kegiatan Saya</a> &rsaquo; Pendaftar</p>
    <h1 id="main-content" tabindex="-1"><?= $registration ? 'Tinjau Pendaftaran' : 'Daftar Pendaftar' ?></h1>
    <?php if ($feedback): ?><p id="reviewFeedback" class="<?= $feedback['ok'] ? 'note' : 'alert' ?>" role="<?= $feedback['ok'] ? 'status' : 'alert' ?>"><?= escapeHtml($feedback['message']) ?></p><?php endif; ?>
    <?php if (!$result['ok']): ?><p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p><a class="btn btn-outline" href="kegiatan-saya.php">Kembali ke Kegiatan Saya</a>
    <?php else: ?>
      <p class="lead"><?= escapeHtml($activity['judul']) ?> · <?= escapeHtml($activity['tanggal_label']) ?> · <?= escapeHtml($activity['waktu_label']) ?></p>
      <p class="note">Kuota tersedia: <?= $activity['sisa_kuota'] ?> dari <?= $activity['kuota'] ?>. Pengajuan menunggu dan diterima memakai satu slot; penolakan melepas cadangan.</p>
      <p>Keputusan hanya dapat dibuat sebelum kegiatan dimulai, termasuk sesudah batas pendaftaran ditutup.</p>
      <?php if ($registration): ?>
        <section class="card" aria-labelledby="applicantName">
          <h2 id="applicantName"><?= escapeHtml($registration['nama_lengkap'] ?: $registration['username']) ?></h2>
          <dl class="info">
          <?php foreach (['Username' => $registration['username'], 'Status pengajuan' => $statusLabels[$registration['status']], 'Tanggal pengajuan (WIB)' => $registration['created_at'], 'Universitas' => $registration['universitas'] ?: '-', 'Jurusan' => $registration['jurusan'] ?: '-', 'Domisili' => $registration['domisili'] ?: '-'] as $label => $value): ?>
            <dt><?= $label ?></dt><dd><?= escapeHtml($value) ?></dd>
          <?php endforeach; ?>
          </dl>
          <?php if ($registration['reviewed_at']): ?><p>Ditinjau oleh <?= escapeHtml($registration['reviewer_name'] ?? '') ?> pada <?= escapeHtml($registration['reviewed_at']) ?> WIB.</p><?php endif; ?>
          <?php if ($registration['rejection_reason']): ?><h3>Alasan penolakan</h3><p class="preserve-lines"><?= escapeHtml($registration['rejection_reason']) ?></p><?php endif; ?>
        </section>
        <?php if ($registration['status'] === 'accepted'): ?><p><a class="btn btn-outline" href="kehadiran-kegiatan.php?activity_id=<?= $activity['id'] ?>&amp;registration_id=<?= $registration['id'] ?>">Lihat kehadiran peserta</a></p><?php endif; ?>
        <?php if ($registration['status'] === 'pending' && $result['review_open']): ?>
          <section class="card" aria-labelledby="registrationDecisionTitle"><h2 id="registrationDecisionTitle">Keputusan pendaftaran</h2>
            <?php $registrationDecision = 'accepted'; require __DIR__ . '/registration-decision-form.php'; ?>
            <?php $registrationDecision = 'rejected'; require __DIR__ . '/registration-decision-form.php'; ?>
          </section>
        <?php else: ?><p class="note"><?= $registration['status'] === 'pending' ? 'Peninjauan ditutup. Kegiatan harus aktif, disetujui, dan belum dimulai.' : 'Pengajuan ini sudah diputuskan. Keputusan tidak dapat diubah pada tahap ini.' ?></p><?php endif; ?>
        <a class="btn btn-outline" href="<?= escapeHtml($baseUrl) ?>">Kembali ke daftar pendaftar</a>
      <?php else: ?>
        <dl class="admin-stats" aria-label="Ringkasan pendaftar">
          <?php foreach (['total' => 'Total pengajuan', 'pending' => 'Menunggu', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'] as $key => $label): ?><div><dt><?= $label ?></dt><dd><?= $result['stats'][$key] ?></dd></div><?php endforeach; ?>
        </dl>
        <search aria-label="Filter pendaftar"><form class="admin-filter" action="pendaftar-kegiatan.php" method="get" data-search-overlay="Filter pendaftar" data-search-default-filter="pending">
          <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
          <label for="registrationFilter">Status pendaftar</label>
          <select id="registrationFilter" name="filter"><?php foreach ($statusLabels as $key => $label): ?><option value="<?= $key ?>"<?= $result['filter'] === $key ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select>
          <button class="btn btn-outline" type="submit">Tampilkan</button>
        </form></search>
        <p><?= $result['total'] ?> pengajuan pada filter ini. Halaman <?= $result['page'] ?> dari <?= $result['pages'] ?>.</p>
        <?php if (!$result['registrations']): ?><p class="note">Belum ada pendaftar pada status ini.</p><?php endif; ?>
        <ul class="activity-list"><?php foreach ($result['registrations'] as $item): ?>
          <li><article class="card"><h2><?= escapeHtml($item['nama_lengkap'] ?: $item['username']) ?></h2>
            <p>Username: <?= escapeHtml($item['username']) ?> · Status: <?= $statusLabels[$item['status']] ?></p>
            <p>Diajukan pada <?= escapeHtml($item['created_at']) ?> WIB.</p>
            <a class="btn btn-outline" href="<?= escapeHtml($baseUrl) ?>&amp;registration_id=<?= $item['id'] ?>" aria-label="Lihat pengajuan: <?= escapeHtml($item['nama_lengkap'] ?: $item['username']) ?>">Lihat pengajuan</a>
          </article></li>
        <?php endforeach; ?></ul>
        <div class="actions">
          <?php if ($result['page'] > 1): ?><a class="btn btn-outline" href="<?= escapeHtml($baseUrl) ?>&amp;filter=<?= $result['filter'] ?>&amp;page=<?= $result['page'] - 1 ?>">Halaman sebelumnya</a><?php endif; ?>
          <?php if ($result['page'] < $result['pages']): ?><a class="btn btn-outline" href="<?= escapeHtml($baseUrl) ?>&amp;filter=<?= $result['filter'] ?>&amp;page=<?= $result['page'] + 1 ?>">Halaman berikutnya</a><?php endif; ?>
        </div>
      <?php endif; ?>
      <p><a class="btn btn-outline" href="kegiatan-saya.php?id=<?= $activity['id'] ?>">Kembali ke detail kegiatan</a></p>
    <?php endif; ?>
  </div></main>
</body>
</html>
