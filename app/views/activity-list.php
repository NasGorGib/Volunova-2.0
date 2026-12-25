<?php
$filters = $result['filters'] ?? [];
$errors = $result['errors'] ?? [];
$filtered = (bool) array_filter($filters, static fn ($value) => $value !== '' && $value !== 'all');
$activeVolunteerPage = 'activities';
$activeOrganizerPage = 'catalogue';
$registrationLabels = ['pending' => 'Menunggu verifikasi', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>VOLUNOVA | Daftar Kegiatan</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-kegiatan.css">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-activity-search.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . ($account['role'] === User::ROLE_ORGANIZER ? '/organizer-navigation.php' : '/volunteer-navigation.php'); ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; Daftar Kegiatan</p>
    <h1 id="main-content" tabindex="-1">Daftar Kegiatan</h1>
    <p class="lead">Kegiatan volunteering yang tersedia untuk kamu.</p>
    <?php if (!$result['ok']): ?><p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p><?php endif; ?>
    <search aria-label="Cari dan filter kegiatan">
      <form action="daftar-kegiatan.php" method="get" class="activity-filters" aria-labelledby="filterHeading">
        <h2 id="filterHeading">Temukan kegiatan</h2>
        <div class="field"><label for="category">Kategori kegiatan</label><select id="category" name="category" aria-describedby="categoryError"<?= isset($errors['category']) ? ' aria-invalid="true"' : '' ?>>
          <?php foreach (['all'=>'Semua kategori','uncategorized'=>'Belum dikategorikan'] + ActivityCategory::OPTIONS as $code=>$label): ?><option value="<?= $code ?>"<?= ($filters['category'] ?? 'all') === $code ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
        </select><p id="categoryError" class="filter-error"<?= isset($errors['category']) ? '' : ' hidden' ?>><?= escapeHtml($errors['category'] ?? '') ?></p></div>
        <?php foreach (['q' => ['Kata kunci', 'search', 100], 'lokasi' => ['Lokasi', 'text', 255]] as $key => [$label, $type, $limit]): ?>
          <div class="field">
            <label for="<?= $key ?>"><?= $label ?></label>
            <input id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" maxlength="<?= $limit ?>" value="<?= escapeHtml($filters[$key] ?? '') ?>" aria-describedby="<?= $key ?>Help <?= $key ?>Error"<?= isset($errors[$key]) ? ' aria-invalid="true"' : '' ?><?= $key === 'q' ? ' enterkeyhint="search" autocorrect="off" autocapitalize="none" spellcheck="false"' : '' ?>>
            <p id="<?= $key ?>Help" class="filter-help"><?= $key === 'q' ? 'Cari pada judul, ringkasan, atau nama Organizer. Maksimal 100 karakter.' : 'Contoh: Bandung. Maksimal 255 karakter.' ?></p>
            <p id="<?= $key ?>Error" class="filter-error"<?= isset($errors[$key]) ? '' : ' hidden' ?>><?= escapeHtml($errors[$key] ?? '') ?></p>
          </div>
        <?php endforeach; ?>
        <fieldset>
          <legend>Tanggal mulai kegiatan (WIB)</legend>
          <p id="dateHelp" class="filter-help">Isi salah satu atau kedua tanggal. Tanggal sampai mencakup seluruh hari.</p>
          <?php foreach (['tanggal_dari' => 'Dari tanggal', 'tanggal_sampai' => 'Sampai tanggal'] as $key => $label): ?>
            <div class="field">
              <label for="<?= $key ?>"><?= $label ?></label>
              <input id="<?= $key ?>" name="<?= $key ?>" type="date" min="1000-01-01" max="9999-12-31" value="<?= escapeHtml($filters[$key] ?? '') ?>" aria-describedby="dateHelp <?= $key ?>Error"<?= isset($errors[$key]) ? ' aria-invalid="true"' : '' ?>>
              <p id="<?= $key ?>Error" class="filter-error"<?= isset($errors[$key]) ? '' : ' hidden' ?>><?= escapeHtml($errors[$key] ?? '') ?></p>
            </div>
          <?php endforeach; ?>
        </fieldset>
        <div class="actions">
          <button type="submit" class="btn btn-green">Cari kegiatan</button>
          <a class="btn btn-outline" href="daftar-kegiatan.php">Atur ulang filter</a>
        </div>
      </form>
    </search>
    <h2>Hasil kegiatan</h2>
    <?php if ($result['ok']): ?>
      <p><?= $result['activities'] ? count($result['activities']) . ' kegiatan ditampilkan' . ($filtered ? ' sesuai pencarian dan filter.' : '.') : ($filtered ? 'Kegiatan tidak ditemukan. Ubah kata kunci atau filter, lalu cari kembali.' : 'Kegiatan belum tersedia.') ?></p>
      <ul class="activity-list" role="list">
        <?php foreach ($result['activities'] as $activity): ?><li><article class="card">
          <h2><?= escapeHtml($activity['judul']) ?></h2>
          <div class="chips">
            <?php foreach (['Kategori: ' . $activity['category_label'], 'Tanggal: ' . $activity['tanggal_label'], 'Lokasi: ' . $activity['lokasi'], 'Organizer: ' . $activity['organizer'], 'Kuota tersedia: ' . $activity['sisa_kuota'] . ' dari ' . $activity['kuota']] as $label): ?><span class="chip"><?= escapeHtml($label) ?></span><?php endforeach; ?>
            <?php if ($activity['pendaftaran']): ?><span class="badge">Pengajuan: <?= $registrationLabels[$activity['pendaftaran']['status']] ?></span>
            <?php elseif (!$activity['pendaftaran_dibuka']): ?><span class="badge"><?= $activity['sisa_kuota'] === 0 ? 'Kuota penuh' : 'Pendaftaran ditutup' ?></span><?php endif; ?>
          </div>
          <p><?= escapeHtml($activity['ringkas']) ?></p>
          <a class="btn btn-green" href="volunova-kegiatan-detail.html?id=<?= $activity['id'] ?>" aria-label="Detail kegiatan: <?= escapeHtml($activity['judul']) ?>">Detail kegiatan</a>
        </article></li><?php endforeach; ?>
      </ul>
    <?php elseif (($result['code'] ?? '') !== 'INVALID_ACTIVITY_FILTER'): ?>
      <a class="btn btn-outline" href="<?= escapeHtml('daftar-kegiatan.php?' . http_build_query(array_filter($filters, static fn ($value) => $value !== ''))) ?>">Coba muat ulang</a>
    <?php endif; ?>
  </div></main>
</body>
</html>
