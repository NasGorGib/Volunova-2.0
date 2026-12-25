<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
<nav class="sidebar" aria-label="Menu utama">
  <a class="logo-btn" href="volunova-home.html"><svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="18" fill="#fff"/><path d="M10 12l8 14 8-14" fill="none" stroke="#1f8a4c" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Beranda</span></a>
  <a class="nav-item<?= ($activeOrganizerPage ?? '') === 'profile' ? ' active' : '' ?>" href="volunova-profile.html"<?= ($activeOrganizerPage ?? '') === 'profile' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/></svg><span>Profil</span></a>
  <div class="nav-group" data-nav-group>
    <span class="nav-item" data-nav-static>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg>
      <span>Kegiatan <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m2 4 4 4 4-4"/></svg></span>
    </span>
    <button type="button" class="nav-item nav-toggle" data-nav-toggle aria-expanded="true" aria-controls="organizer-submenu" hidden>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg>
      <span>Kegiatan <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m2 4 4 4 4-4"/></svg></span>
    </button>
    <ul class="nav-submenu" id="organizer-submenu">
      <li><a class="nav-subitem" href="tambah-kegiatan.php"<?= ($activeOrganizerPage ?? '') === 'new' ? ' aria-current="page"' : '' ?>>Tambah Kegiatan</a></li>
      <li><a class="nav-subitem" href="kegiatan-saya.php"<?= ($activeOrganizerPage ?? '') === 'mine' ? ' aria-current="page"' : '' ?>>Kegiatan Saya</a></li>
      <li><a class="nav-subitem" href="volunova-kegiatan.html"<?= ($activeOrganizerPage ?? '') === 'catalogue' ? ' aria-current="page"' : '' ?>>Buka Daftar Kegiatan</a></li>
    </ul>
  </div>
  <?php require __DIR__ . '/sidebar-logout.php'; ?>
</nav>
<?php require __DIR__ . '/account-header.php'; ?>
