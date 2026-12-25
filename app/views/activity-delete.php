<?php $pageTitle = $managementAction === 'delete' ? 'Hapus Kegiatan' : 'Ubah Kegiatan'; ?>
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
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/organizer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; <a href="kegiatan-saya.php">Kegiatan Saya</a> &rsaquo; <?= $pageTitle ?></p>
    <h1 id="main-content" tabindex="-1"><?= $pageTitle ?></h1>
    <?php if ($result): ?><p class="alert" role="alert" id="deleteError"><?= escapeHtml($result['message']) ?></p><?php endif; ?>
    <?php if ($activity && $canManage && $managementAction === 'delete'): ?>
      <section class="card" aria-labelledby="deleteTitle">
        <h2 id="deleteTitle">Konfirmasi penghapusan kegiatan</h2>
        <p><strong><?= escapeHtml($activity['judul']) ?></strong></p>
        <p>Lokasi: <?= escapeHtml($activity['lokasi']) ?>. Tanggal: <?= escapeHtml($activity['tanggal_label']) ?>.</p>
        <p id="deleteHelp">Kegiatan akan dihapus dari daftar dan tidak dapat diajukan atau dipulihkan melalui aplikasi. Riwayat perubahan dan keputusan Admin tetap disimpan. Kegiatan yang memiliki pendaftar tidak dapat dihapus.</p>
        <form action="hapus-kegiatan.php" method="post" aria-labelledby="deleteTitle" aria-describedby="deleteHelp<?= $result ? ' deleteError' : '' ?>">
          <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
          <input type="hidden" name="content_version" value="<?= escapeHtml($contentVersion) ?>">
          <input type="hidden" name="publication_version" value="<?= escapeHtml($publicationVersion) ?>">
          <input type="hidden" name="operation_token" value="<?= escapeHtml($operationToken) ?>">
          <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
          <div class="delete-confirm"><input type="checkbox" id="confirmDelete" name="confirm_delete" value="yes" required><label for="confirmDelete">Saya memahami dan ingin menghapus kegiatan ini (wajib).</label></div>
          <div class="actions"><a class="btn btn-outline" href="kegiatan-saya.php?id=<?= $activity['id'] ?>">Batal, kembali ke detail</a><button type="submit" class="btn btn-danger">Hapus kegiatan ini</button></div>
        </form>
      </section>
    <?php else: ?>
      <p><a class="btn btn-outline" href="kegiatan-saya.php">Kembali ke Kegiatan Saya</a></p>
    <?php endif; ?>
  </div></main>
</body>
</html>
