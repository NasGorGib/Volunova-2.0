<?php
$user = $result['user'] ?? null;
$filters = $result['filters'] ?? ['q' => '', 'role' => 'all', 'status' => 'all', 'verification' => 'all'];
$statusLabels = ['all' => 'Semua status', 'active' => 'Aktif', 'inactive' => 'Nonaktif'];
$verificationLabels = ['all' => 'Semua verifikasi', 'unverified' => 'Belum terverifikasi', 'verified' => 'Terverifikasi', 'pending' => 'Menunggu peninjauan KTM'];
$roleLabels = ['all' => 'Semua peran', 'volunteer' => 'Volunteer', 'organizer' => 'Organizer', 'unselected' => 'Belum memilih peran'];
$listParameters = ['q' => $filters['q'], 'role' => $filters['role'], 'status' => $filters['status'], 'verification' => $filters['verification'], 'page' => $result['page'] ?? 1];
$directoryUrl = static fn (array $overrides = []) => 'admin-pengguna.php?' . http_build_query(array_replace($listParameters, $overrides));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $user ? 'Detail Pengguna' : 'Manajemen Pengguna' ?> | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <link rel="stylesheet" href="assets/css/volunova-admin-users.css">
  <link rel="stylesheet" href="assets/css/volunova-verification.css?v=20261225-ktm">
  <script src="assets/js/volunova-verification.js?v=20261225-ktm" defer></script>
  <script src="assets/js/volunova-activity-search.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="admin.php">Beranda Admin</a> &rsaquo; <?= $user ? '<a href="' . escapeHtml($directoryUrl()) . '">Manajemen Pengguna</a> &rsaquo; Detail' : 'Manajemen Pengguna' ?></p>
    <h1 id="main-content" tabindex="-1"><?= $user ? 'Detail Pengguna' : 'Manajemen Pengguna' ?></h1>
    <?php if (!empty($accountNotice)): ?><p class="note" role="status"><?= escapeHtml($accountNotice) ?></p><?php endif; ?>
    <?php if (isset($actionResult)): ?><p class="alert" role="alert" id="actionError" tabindex="-1" autofocus><?= escapeHtml($actionResult['message']) ?> <a href="<?= escapeHtml($directoryUrl(['id' => $user['id'] ?? ''])) ?>">Muat ulang detail pengguna</a></p><?php endif; ?>
    <?php if (!$result['ok']): ?>
      <p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p>
      <div class="actions">
        <a class="btn btn-outline" href="admin-pengguna.php">Kembali ke daftar pengguna</a>
        <?php if (($result['code'] ?? '') === 'USER_DIRECTORY_FAILED'): ?><a class="btn btn-outline" href="<?= escapeHtml('admin-pengguna.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>">Coba muat ulang</a><?php endif; ?>
      </div>
    <?php elseif ($user): ?>
      <p class="lead">Identitas akun dan ringkasan keterlibatan pengguna.</p>
      <section class="card" aria-labelledby="userIdentity">
        <h2 id="userIdentity"><?= escapeHtml($user['username']) ?></h2>
        <dl class="info">
          <dt>Email</dt><dd><?= escapeHtml($user['email']) ?></dd>
          <dt>Peran akun</dt><dd><?= $roleLabels[$user['role'] ?? 'unselected'] ?></dd>
          <dt>Status akun</dt><dd><?= $statusLabels[$user['account_status']] ?></dd>
          <dt>Verifikasi akun</dt><dd><?= $verificationLabels[$user['verification_status']] ?></dd>
          <dt>Bergabung</dt><dd><?= escapeHtml($user['created_at_label']) ?></dd>
          <dt>Profil</dt><dd><?= $user['profile'] ? 'Tersimpan' : 'Belum diisi' ?></dd>
          <?php if ($user['profile']): ?>
            <?php foreach (['nama_lengkap' => 'Nama lengkap', 'universitas' => 'Universitas', 'jurusan' => 'Jurusan', 'domisili' => 'Domisili'] as $key => $label): ?><dt><?= $label ?></dt><dd><?= escapeHtml($user['profile'][$key]) ?></dd><?php endforeach; ?>
          <?php endif; ?>
        </dl>
        <p class="users-note">Verifikasi memerlukan peninjauan profil dan foto KTM oleh Admin. Perubahan profil memerlukan pengajuan ulang. Peninjauan ini dilakukan manual, tanpa pemeriksaan otomatis ke kampus.</p>
      </section>
      <?php require __DIR__ . '/admin-account-actions.php'; ?>
      <?php
      $summaryGroups = [];
      if ($user['role'] === 'volunteer') {
          $summaryGroups = [
              ['Pengajuan pendaftaran', $result['summary']['registrations'], ['total' => 'Total pengajuan', 'pending' => 'Menunggu verifikasi', 'accepted' => 'Diterima', 'rejected' => 'Ditolak']],
              ['Riwayat kegiatan', $result['summary']['history'], ['total' => 'Kegiatan berakhir', 'present' => 'Hadir', 'absent' => 'Tidak hadir', 'unmarked' => 'Belum dicatat']],
              ['Sertifikat', $result['summary']['certificates'], ['active' => 'Sertifikat aktif', 'revoked' => 'Sertifikat dicabut']],
          ];
      } elseif ($user['role'] === 'organizer') {
          $summaryGroups = [
              ['Publikasi kegiatan', $result['summary']['activities'], ['total' => 'Total kegiatan', 'draft' => 'Draft', 'pending' => 'Menunggu Admin', 'approved' => 'Disetujui', 'rejected' => 'Ditolak']],
              ['Pengajuan pada kegiatan Organizer', $result['summary']['registrations'], ['total' => 'Total pengajuan', 'pending' => 'Menunggu verifikasi', 'accepted' => 'Diterima', 'rejected' => 'Ditolak']],
          ];
      }
      ?>
      <?php foreach ($summaryGroups as $index => [$heading, $counts, $labels]): ?>
        <section aria-labelledby="userSummary<?= $index ?>"><h2 id="userSummary<?= $index ?>"><?= $heading ?></h2>
          <?php if ($heading === 'Riwayat kegiatan'): ?><p>Hanya pendaftaran diterima pada kegiatan disetujui yang waktunya sudah berakhir. Diterima tidak selalu berarti Hadir.</p><?php endif; ?>
          <dl class="admin-stats" aria-label="<?= $heading ?>"><?php foreach ($labels as $key => $label): ?><div><dt><?= $label ?></dt><dd><?= $counts[$key] ?></dd></div><?php endforeach; ?></dl>
        </section>
      <?php endforeach; ?>
      <?php if ($user['role'] === 'organizer'): ?><p>Kegiatan selesai: <?= $result['summary']['activities']['completed'] ?>. Ringkasan hanya mencakup kegiatan milik akun yang belum dihapus.</p>
      <?php elseif ($user['role'] === null): ?><p class="note">Akun belum memilih peran. Ringkasan keterlibatan ditampilkan setelah peran dipilih.</p><?php endif; ?>
      <a class="btn btn-outline" href="<?= escapeHtml($directoryUrl()) ?>">Kembali ke daftar pengguna</a>
    <?php else: ?>
      <p class="lead">Daftar akun Volunteer, Organizer, dan akun yang belum memilih peran.</p>
      <dl class="admin-stats" aria-label="Ringkasan seluruh pengguna">
        <?php foreach (['total' => 'Total pengguna', 'volunteer' => 'Volunteer', 'organizer' => 'Organizer', 'unselected' => 'Belum memilih peran'] as $key => $label): ?><div><dt><?= $label ?></dt><dd><?= $result['stats'][$key] ?></dd></div><?php endforeach; ?>
      </dl>
      <search aria-label="Cari dan filter pengguna">
        <form class="users-filter" action="admin-pengguna.php" method="get" aria-labelledby="userFilters" data-search-overlay="Cari pengguna">
          <h2 id="userFilters">Temukan pengguna</h2>
          <div class="field"><label for="userQuery">Username atau email</label><input id="userQuery" name="q" type="search" maxlength="100" enterkeyhint="search" autocorrect="off" autocapitalize="none" spellcheck="false" value="<?= escapeHtml($filters['q']) ?>" aria-describedby="queryHelp"><p id="queryHelp">Cari sebagian username atau email. Maksimal 100 karakter.</p></div>
          <fieldset><legend>Peran akun</legend><div class="users-role-options">
            <?php foreach ($roleLabels as $key => $label): ?><div><input type="radio" id="role-<?= $key ?>" name="role" value="<?= $key ?>"<?= $filters['role'] === $key ? ' checked' : '' ?>><label for="role-<?= $key ?>"><?= $label ?></label></div><?php endforeach; ?>
          </div></fieldset>
          <fieldset><legend>Status akun</legend><div class="users-role-options">
            <?php foreach ($statusLabels as $key => $label): ?><div><input type="radio" id="status-<?= $key ?>" name="status" value="<?= $key ?>"<?= $filters['status'] === $key ? ' checked' : '' ?>><label for="status-<?= $key ?>"><?= $label ?></label></div><?php endforeach; ?>
          </div></fieldset>
          <fieldset><legend>Verifikasi akun</legend><div class="users-role-options">
            <?php foreach ($verificationLabels as $key => $label): ?><div><input type="radio" id="verification-<?= $key ?>" name="verification" value="<?= $key ?>"<?= $filters['verification'] === $key ? ' checked' : '' ?>><label for="verification-<?= $key ?>"><?= $label ?></label></div><?php endforeach; ?>
          </div></fieldset>
          <div class="actions"><button class="btn btn-green" type="submit">Cari pengguna</button><a class="btn btn-outline" href="admin-pengguna.php">Atur ulang filter</a></div>
        </form>
      </search>
      <h2 id="userResults">Hasil pengguna</h2>
      <p><?= $result['total'] ?> pengguna pada pencarian dan filter ini. Halaman <?= $result['page'] ?> dari <?= $result['pages'] ?>.</p>
      <?php if (!$result['users']): ?><p class="note"><?= $result['stats']['total'] === 0 ? 'Belum ada pengguna yang dapat ditampilkan.' : 'Tidak ada pengguna yang sesuai pencarian atau filter ini.' ?></p>
      <?php else: ?>
        <p class="users-note" id="tableHelp">Daftar menampilkan maksimal 20 pengguna terbaru per halaman. Gulir daftar untuk melihat pengguna lainnya.</p>
        <div class="users-table-scroll" tabindex="0" role="region" aria-labelledby="usersCaption" aria-describedby="tableHelp">
          <table class="users-table" role="table"><caption id="usersCaption">Daftar pengguna</caption>
            <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Akun</th><th scope="col" role="columnheader">Peran</th><th scope="col" role="columnheader">Bergabung</th><th scope="col" role="columnheader">Tindakan</th></tr></thead>
            <tbody role="rowgroup"><?php foreach ($result['users'] as $item): ?><tr role="row">
              <th scope="row" role="rowheader"><span><?= escapeHtml($item['username']) ?></span><span class="user-email"><?= escapeHtml($item['email']) ?></span></th>
              <td role="cell" data-label="Peran"><?= $roleLabels[$item['role'] ?? 'unselected'] ?><span class="user-email">Akun <?= $statusLabels[$item['account_status']] ?></span><span class="user-email"><?= $verificationLabels[$item['verification_status']] ?></span></td>
              <td role="cell" data-label="Bergabung"><?= escapeHtml($item['created_at_label']) ?></td>
              <td role="cell" data-label="Tindakan"><a class="btn btn-outline" href="<?= escapeHtml($directoryUrl(['id' => $item['id']])) ?>" aria-label="Lihat pengguna: <?= escapeHtml($item['username']) ?>">Lihat detail</a></td>
            </tr><?php endforeach; ?></tbody>
          </table>
        </div>
      <?php endif; ?>
      <nav class="actions users-pagination" aria-label="Halaman daftar pengguna">
        <?php if ($result['page'] > 1): ?><a class="btn btn-outline" href="<?= escapeHtml($directoryUrl(['page' => $result['page'] - 1])) ?>">Halaman sebelumnya</a><?php endif; ?>
        <?php if ($result['page'] < $result['pages']): ?><a class="btn btn-outline" href="<?= escapeHtml($directoryUrl(['page' => $result['page'] + 1])) ?>">Halaman berikutnya</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </div></main>
</body>
</html>
