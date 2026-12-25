<?php $activeAdminPage = $activeAdminPage ?? (!isset($result['activity']) ? 'home' : 'publication'); ?>
<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
<nav class="sidebar" aria-label="Menu Admin">
  <a class="logo-btn<?= $activeAdminPage === 'home' ? ' active' : '' ?>" href="admin.php"<?= $activeAdminPage === 'home' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="18" fill="#fff"/><path d="M10 12l8 14 8-14" fill="none" stroke="#1f8a4c" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Beranda</span></a>
  <a class="nav-item" href="volunova-profile.html"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/></svg><span>Profil</span></a>
  <a class="nav-item<?= $activeAdminPage === 'publication' ? ' active' : '' ?>" href="admin.php?filter=pending"<?= $activeAdminPage === 'publication' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg><span>Publikasi</span></a>
  <a class="nav-item<?= $activeAdminPage === 'users' ? ' active' : '' ?>" href="admin-pengguna.php"<?= $activeAdminPage === 'users' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/></svg><span>Pengguna</span></a>
  <a class="nav-item<?= $activeAdminPage === 'monitoring' ? ' active' : '' ?>" href="admin-monitoring.php"<?= $activeAdminPage === 'monitoring' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18M7 16v-4M12 16V7M17 16v-7"/></svg><span>Monitoring</span></a>
  <?php require __DIR__ . '/sidebar-logout.php'; ?>
</nav>
<?php require __DIR__ . '/account-header.php'; ?>
