<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
<nav class="sidebar" aria-label="Menu utama">
  <a class="logo-btn" href="volunova-home.html"><svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="18" fill="#fff"/><path d="M10 12l8 14 8-14" fill="none" stroke="#1f8a4c" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Beranda</span></a>
  <a class="nav-item<?= ($activeVolunteerPage ?? '') === 'profile' ? ' active' : '' ?>" href="volunova-profile.html"<?= ($activeVolunteerPage ?? '') === 'profile' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/></svg><span>Profil</span></a>
  <a class="nav-item<?= ($activeVolunteerPage ?? '') === 'activities' ? ' active' : '' ?>" href="volunova-kegiatan.html"<?= ($activeVolunteerPage ?? '') === 'activities' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg><span>Kegiatan</span></a>
  <a class="nav-item<?= ($activeVolunteerPage ?? 'history') === 'history' ? ' active' : '' ?>" href="riwayat-kegiatan.php"<?= ($activeVolunteerPage ?? 'history') === 'history' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span>Riwayat</span></a>
  <?php require __DIR__ . '/sidebar-logout.php'; ?>
</nav>
<?php require __DIR__ . '/account-header.php'; ?>
