<span class="spacer"></span>
<form class="sidebar-logout" action="logout.php" method="post" aria-label="Keluar akun">
  <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
  <button type="submit" class="nav-item"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg><span>Keluar</span></button>
</form>
