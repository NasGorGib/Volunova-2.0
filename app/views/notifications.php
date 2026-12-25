<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Notifikasi | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
</head>
<body class="app-page">
  <?php if ($account['role'] === 'admin') require __DIR__ . '/admin-navigation.php';
  elseif ($account['role'] === 'organizer') require __DIR__ . '/organizer-navigation.php';
  else require __DIR__ . '/volunteer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="eyebrow">Pembaruan akun</p>
    <h1 id="main-content" tabindex="-1">Notifikasi</h1>
    <p class="lead"><?= $feed['unread'] ?> belum dibaca dari <?= $feed['total'] ?> notifikasi. Membuka daftar ini tidak menandainya sebagai dibaca.</p>
    <?php if (!$feed['items']): ?><section class="card notification-empty"><h2>Belum ada notifikasi</h2><p>Pengajuan dan keputusan baru yang berkaitan dengan akun Anda akan muncul di sini.</p></section><?php endif; ?>
    <?php if ($feed['items']): ?><ul class="notification-list" role="list">
      <?php foreach ($feed['items'] as $notificationIndex => $notification): ?>
      <li><article class="card notification-card<?= $notification['read_at'] === null ? ' is-unread' : '' ?>">
        <div class="notification-meta"><span class="badge<?= $notification['read_at'] === null ? ' warn' : '' ?>"><?= $notification['read_at'] === null ? 'Belum dibaca' : 'Sudah dibaca' ?></span><time><?= escapeHtml($notification['created_at']) ?> WIB</time></div>
        <h2><?= escapeHtml($notification['title']) ?></h2>
        <p><?= escapeHtml($notification['body']) ?></p>
        <form action="notifikasi.php" method="post" aria-label="Tindakan notifikasi ke-<?= ($feed['page'] - 1) * 20 + $notificationIndex + 1 ?>">
          <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
          <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
          <button class="btn btn-outline" type="submit"><?= $notification['read_at'] === null ? 'Baca notifikasi' : 'Lihat detail' ?></button>
        </form>
      </article></li>
      <?php endforeach; ?>
    </ul><?php endif; ?>
    <?php if ($feed['pages'] > 1): ?><nav class="actions" aria-label="Halaman notifikasi">
      <?php if ($feed['page'] > 1): ?><a class="btn btn-outline" href="notifikasi.php?page=<?= $feed['page'] - 1 ?>">Halaman sebelumnya</a><?php endif; ?>
      <?php if ($feed['page'] < $feed['pages']): ?><a class="btn btn-outline" href="notifikasi.php?page=<?= $feed['page'] + 1 ?>">Halaman berikutnya</a><?php endif; ?>
    </nav><?php endif; ?>
  </div></main>
</body>
</html>
