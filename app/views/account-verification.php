<?php
$latest = $verification['history'][0] ?? null;
$pending = ($latest['status'] ?? '') === 'pending';
$labels = ['pending' => 'Menunggu Admin', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'superseded' => 'Dibatalkan karena profil berubah'];
$dateLabel = static fn (string $date) => (new DateTimeImmutable($date, new DateTimeZone('Asia/Jakarta')))->format('d/m/Y H:i') . ' WIB';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Verifikasi Akun | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <link rel="stylesheet" href="assets/css/volunova-verification.css?v=20261225-ktm">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-verification.js?v=20261225-ktm" defer></script>
</head>
<body class="app-page">
  <?php if ($account['role'] === 'organizer') { $activeOrganizerPage = 'profile'; require __DIR__ . '/organizer-navigation.php'; }
  else { $activeVolunteerPage = 'profile'; require __DIR__ . '/volunteer-navigation.php'; } ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; <a href="volunova-profile.html">Profil</a> &rsaquo; Verifikasi akun</p>
    <h1 id="main-content" tabindex="-1">Verifikasi akun</h1>
    <p class="lead">Ajukan peninjauan profil dan kartu tanda mahasiswa (KTM) kepada Admin.</p>
    <?php if ($verificationNotice): ?><p class="note" role="status"><?= escapeHtml($verificationNotice) ?></p><?php endif; ?>
    <?php if ($actionResult): ?><p class="alert" role="alert" id="verificationError" tabindex="-1" autofocus><?= escapeHtml($actionResult['message']) ?> Berkas tidak disimpan. Pilih foto kembali untuk mencoba lagi.</p><?php endif; ?>
    <?php if (!$verification): ?><p class="alert" role="alert">Data verifikasi belum dapat dimuat. <a href="verifikasi-akun.php">Coba lagi</a>.</p>
    <?php else: ?>
      <section class="card" aria-labelledby="verificationState">
        <h2 id="verificationState">Status verifikasi</h2>
        <p><strong><?= $verification['verification_status'] === 'verified' ? 'Terverifikasi' : 'Belum terverifikasi' ?></strong></p>
        <?php if ($pending): ?><p>Pengajuan Anda <strong>Menunggu Admin</strong>. Perubahan data profil akan membatalkan pengajuan ini.</p><img class="ktm-image" src="<?= escapeHtml($latest['image_url']) ?>" alt="Foto KTM pada pengajuan Anda yang sedang menunggu Admin" loading="lazy" decoding="async">
        <?php elseif ($verification['verification_status'] !== 'verified' && $verification['policy_reset']): ?><p>Persyaratan verifikasi telah diperbarui. Akun yang sebelumnya terverifikasi perlu mengajukan ulang dengan foto KTM.</p><?php endif; ?>
        <p>Status ini merupakan hasil peninjauan manual Admin. Akun aktif tetap dapat memakai fitur sesuai perannya.</p>
      </section>
      <?php if (!$pending && $verification['verification_status'] !== 'verified'): ?>
        <section class="card" aria-labelledby="verificationSubmit">
          <h2 id="verificationSubmit">Ajukan verifikasi KTM</h2>
          <?php if (!$verification['complete']): ?><p class="note">Lengkapi dan simpan profil terlebih dahulu. <a href="volunova-profile.html">Lengkapi profil</a>.</p>
          <?php else: ?>
            <form id="ktmForm" action="verifikasi-akun.php" method="post" enctype="multipart/form-data" aria-labelledby="verificationSubmit">
              <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
              <input type="hidden" name="version" value="<?= $verification['account_version'] ?>">
              <input type="hidden" name="submission_token" value="<?= bin2hex(random_bytes(32)) ?>">
              <div class="field"><label for="ktmInput">Foto sisi depan KTM (wajib)</label>
                <input id="ktmInput" name="ktm" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="ktmHelp ktmMessage">
                <p id="ktmHelp">JPG, PNG, atau WebP maksimal 2 MB. Pastikan nama, NIM, dan kampus terbaca dan sesuai profil. Foto hanya dapat diakses Anda dan Admin selama pengajuan menunggu; foto dihapus setelah keputusan atau perubahan profil.</p>
                <p id="ktmMessage" class="error" role="status"></p>
              </div>
              <img id="ktmPreview" class="ktm-image" alt="Pratinjau foto KTM yang belum diajukan" hidden>
              <button class="btn btn-outline" id="cancelKtm" type="button" hidden>Batal memilih foto</button>
              <div class="account-confirm"><input id="ktmConfirm" type="checkbox" name="confirmed" value="1" required><label for="ktmConfirm">KTM ini milik saya, data terlihat jelas dan sesuai profil. Saya memahami penggunaan foto untuk peninjauan verifikasi.</label></div>
              <button class="btn btn-green" type="submit">Ajukan verifikasi</button>
            </form>
          <?php endif; ?>
        </section>
      <?php endif; ?>
      <section class="card" aria-labelledby="verificationHistory"><h2 id="verificationHistory">Riwayat pengajuan</h2><p>Menampilkan maksimal 20 pengajuan terbaru. Riwayat keputusan tetap tersimpan setelah foto dihapus.</p>
        <?php if (!$verification['history']): ?><p>Belum ada pengajuan verifikasi KTM.</p><?php else: ?><ol class="ktm-history">
          <?php foreach ($verification['history'] as $item): ?><li><p><strong><?= $labels[$item['status']] ?></strong> — <?= escapeHtml($dateLabel($item['created_at'])) ?></p>
            <?php if ($item['resolved_at']): ?><p>Diproses: <?= escapeHtml($dateLabel($item['resolved_at'])) ?>. Foto KTM sudah dihapus.</p><?php endif; ?>
            <?php if ($item['reason']): ?><p class="ktm-reason"><?= escapeHtml($item['reason']) ?></p><?php endif; ?>
          </li><?php endforeach; ?></ol><?php endif; ?>
      </section>
    <?php endif; ?>
    <a class="btn btn-outline" href="volunova-profile.html">Kembali ke profil</a>
  </div></main>
</body>
</html>
