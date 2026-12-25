<?php
require_once __DIR__ . '/../support/view.php';
require_once __DIR__ . '/../support/account-display.php';
$headerDisplay = accountDisplay($conn, $account);
$headerUnread = $headerDisplay['unreadCount'];
$headerCountKnown = is_int($headerUnread);
$headerNotificationsActive = ($activeVolunteerPage ?? $activeOrganizerPage ?? $activeAdminPage ?? '') === 'notifications';
preg_match('/^./us', $headerDisplay['username'], $headerInitialMatch);
$headerInitial = strtoupper($headerInitialMatch[0] ?? '?');
?>
<header class="account-header" data-account-header>
  <a class="notification-link" href="notifikasi.php" aria-label="<?= $headerCountKnown ? 'Notifikasi, ' . $headerUnread . ' belum dibaca' : 'Notifikasi, jumlah belum dapat dimuat' ?>"<?= $headerNotificationsActive ? ' aria-current="page"' : '' ?>>
    <span class="notification-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span class="notification-badge"<?= !$headerCountKnown || $headerUnread === 0 ? ' hidden' : '' ?>><?= $headerCountKnown && $headerUnread > 0 ? $headerUnread : '' ?></span></span>
    <span>Notifikasi</span>
  </a>
  <div class="current-account">
    <span class="account-avatar" aria-hidden="true"><?php if ($headerDisplay['photoUrl']): ?><img src="<?= escapeHtml($headerDisplay['photoUrl']) ?>" width="44" height="44" alt=""><?php else: ?><?= escapeHtml($headerInitial) ?><?php endif; ?></span>
    <div class="account-identity"><strong class="account-username"><?= escapeHtml($headerDisplay['username']) ?></strong><span class="account-role"><?= escapeHtml($headerDisplay['roleLabel']) ?></span></div>
  </div>
</header>
