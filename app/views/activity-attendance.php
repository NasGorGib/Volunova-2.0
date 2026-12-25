<?php
$activity = $result['activity'] ?? null;
$registration = $result['registration'] ?? null;
$labels = ['all' => 'Semua', 'unmarked' => 'Belum dicatat', 'present' => 'Hadir', 'absent' => 'Tidak hadir'];
$baseUrl = $activity ? 'kehadiran-kegiatan.php?activity_id=' . $activity['id'] : 'kegiatan-saya.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Kehadiran Peserta | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-organizer.css">
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <link rel="stylesheet" href="assets/css/volunova-attendance.css">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-activity-search.js" defer></script>
  <script src="assets/js/volunova-attendance.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/organizer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; <a href="kegiatan-saya.php">Kegiatan Saya</a> &rsaquo; Kehadiran</p>
    <h1 id="main-content" tabindex="-1"><?= $registration ? 'Catat Kehadiran' : 'Kehadiran Peserta' ?></h1>
    <?php if ($feedback): ?><p id="attendanceFeedback" class="<?= $feedback['ok'] ? 'note' : 'alert' ?>" role="<?= $feedback['ok'] ? 'status' : 'alert' ?>"><?= escapeHtml($feedback['message']) ?></p><?php endif; ?>
    <?php if (!$result['ok']): ?><p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p><a class="btn btn-outline" href="kegiatan-saya.php">Kembali ke Kegiatan Saya</a>
    <?php else: ?>
      <p class="lead"><?= escapeHtml($activity['judul']) ?> &middot; <?= escapeHtml($activity['tanggal_label']) ?> &middot; <?= escapeHtml($activity['waktu_label']) ?></p>
      <p class="note">Hanya peserta dengan pendaftaran Diterima. Kehadiran tidak mengubah status pendaftaran atau kuota.</p>
      <p>Kehadiran dapat dicatat setelah waktu selesai kegiatan. Jika waktu selesai tidak diisi, pencatatan dibuka sejak waktu mulai. Hasil dapat dikoreksi dan setiap perubahan disimpan dalam riwayat.</p>
      <?php if (!$result['attendance_open']): ?><p class="note">Pencatatan belum dibuka. Kegiatan harus disetujui, berstatus aktif/selesai, dan telah melewati waktu pencatatan.</p><?php endif; ?>
      <?php if ($registration): ?>
        <section class="card" aria-labelledby="participantName">
          <h2 id="participantName"><?= escapeHtml($registration['nama_lengkap'] ?: $registration['username']) ?></h2>
          <dl class="info">
            <?php foreach (['Username' => $registration['username'], 'Status kehadiran' => $labels[$registration['attendance_status']], 'Universitas' => $registration['universitas'] ?: '-', 'Jurusan' => $registration['jurusan'] ?: '-', 'Domisili' => $registration['domisili'] ?: '-'] as $label => $value): ?>
              <dt><?= $label ?></dt><dd><?= escapeHtml($value) ?></dd>
            <?php endforeach; ?>
          </dl>
          <?php if ($registration['attendance_recorded_at']): ?><p>Dicatat oleh <?= escapeHtml($registration['recorder_name'] ?? '') ?> pada <?= escapeHtml($registration['attendance_recorded_at']) ?> WIB.</p><?php endif; ?>
        </section>
        <?php if ($result['attendance_open']): ?>
          <section class="card" aria-labelledby="attendanceFormTitle">
            <h2 id="attendanceFormTitle"><?= $registration['attendance_status'] === 'unmarked' ? 'Verifikasi kehadiran' : 'Koreksi kehadiran' ?></h2>
            <form id="attendanceForm" class="publication-form" action="verifikasi-kehadiran.php" method="post" aria-labelledby="attendanceFormTitle">
              <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
              <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
              <input type="hidden" name="registration_id" value="<?= $registration['id'] ?>">
              <input type="hidden" name="attendance_version" value="<?= $registration['attendance_version'] ?>">
              <fieldset class="attendance-options" aria-describedby="attendanceHelp<?= ($feedback['code'] ?? '') === 'INVALID_ATTENDANCE' ? ' attendanceFeedback' : '' ?>">
                <legend>Status kehadiran (wajib)</legend>
                <?php foreach (['present', 'absent'] as $option): ?>
                  <div class="attendance-option"><input id="attendance-<?= $option ?>" type="radio" name="attendance_status" value="<?= $option ?>" required aria-describedby="attendanceHelp attendanceError"<?= $registration['attendance_status'] === $option ? ' checked' : '' ?><?= ($feedback['code'] ?? '') === 'INVALID_ATTENDANCE' ? ' aria-invalid="true"' : '' ?>><label for="attendance-<?= $option ?>"><?= $labels[$option] ?></label></div>
                <?php endforeach; ?>
              </fieldset>
              <p id="attendanceHelp" class="field-hint">Pilih satu status, kemudian simpan. Hadir menerbitkan sertifikat. Tidak hadir mencabut sertifikat yang sudah diterbitkan; kembali Hadir mengaktifkan sertifikat yang sama. Koreksi tetap tersimpan dalam riwayat.</p>
              <div id="attendanceError" class="alert publication-error" role="alert" tabindex="-1" hidden></div>
              <button class="btn btn-green" type="submit">Simpan kehadiran</button>
              <p class="publication-status" role="status" aria-atomic="true"></p>
            </form>
          </section>
        <?php endif; ?>
        <section class="card" aria-labelledby="attendanceHistoryTitle"><h2 id="attendanceHistoryTitle">Riwayat pencatatan</h2>
          <p>Menampilkan hingga 20 perubahan terbaru.</p>
          <?php if (!$result['history']): ?><p>Belum ada pencatatan kehadiran.</p><?php else: ?>
            <ol class="attendance-history"><?php foreach ($result['history'] as $change): ?><li>Versi <?= (int) $change['version'] ?>: <?= $labels[$change['from_status']] ?> menjadi <?= $labels[$change['to_status']] ?>. Oleh <?= escapeHtml($change['recorder_name']) ?>, <?= escapeHtml($change['recorded_at']) ?> WIB.</li><?php endforeach; ?></ol>
          <?php endif; ?>
        </section>
        <a class="btn btn-outline" href="<?= escapeHtml($baseUrl) ?>">Kembali ke daftar kehadiran</a>
      <?php else: ?>
        <dl class="admin-stats" aria-label="Ringkasan kehadiran">
          <?php foreach (['total' => 'Peserta diterima', 'unmarked' => 'Belum dicatat', 'present' => 'Hadir', 'absent' => 'Tidak hadir'] as $key => $label): ?><div><dt><?= $label ?></dt><dd><?= $result['stats'][$key] ?></dd></div><?php endforeach; ?>
        </dl>
        <search aria-label="Filter kehadiran"><form class="admin-filter" action="kehadiran-kegiatan.php" method="get" data-search-overlay="Filter kehadiran">
          <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
          <label for="attendanceFilter">Status kehadiran</label>
          <select id="attendanceFilter" name="filter"><?php foreach ($labels as $key => $label): ?><option value="<?= $key ?>"<?= $result['filter'] === $key ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select>
          <button class="btn btn-outline" type="submit">Tampilkan</button>
        </form></search>
        <p><?= $result['total'] ?> peserta pada filter ini. Halaman <?= $result['page'] ?> dari <?= $result['pages'] ?>.</p>
        <?php if (!$result['registrations']): ?><p class="note">Tidak ada peserta pada filter ini.</p><?php endif; ?>
        <ul class="activity-list"><?php foreach ($result['registrations'] as $item): ?><li><article class="card">
          <h2><?= escapeHtml($item['nama_lengkap'] ?: $item['username']) ?></h2>
          <p>Username: <?= escapeHtml($item['username']) ?> &middot; Kehadiran: <?= $labels[$item['attendance_status']] ?></p>
          <a class="btn btn-outline" href="<?= escapeHtml($baseUrl) ?>&amp;registration_id=<?= $item['id'] ?>" aria-label="Lihat kehadiran: <?= escapeHtml($item['nama_lengkap'] ?: $item['username']) ?>">Lihat kehadiran</a>
        </article></li><?php endforeach; ?></ul>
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
