<?php
$activationAction = $user['account_status'] === 'active' ? 'deactivate' : 'activate';
$activationLabel = $activationAction === 'deactivate' ? 'Nonaktifkan akun' : 'Aktifkan kembali akun';
$actionLabels = ['deactivate' => 'Nonaktivasi', 'activate' => 'Aktivasi', 'verify' => 'Verifikasi', 'unverify' => 'Pencabutan verifikasi', 'profile_changed' => 'Profil berubah', 'reject_verification' => 'Pengajuan KTM ditolak', 'policy_reset' => 'Persyaratan KTM diperbarui'];
$verificationAction = $user['verification_status'] === 'verified' ? 'unverify' : 'verify';
$verificationLabel = $verificationAction === 'verify' ? 'Verifikasi akun' : 'Cabut verifikasi';
$canVerify = $user['account_status'] === 'active' && $user['role'] !== null && $user['profile'] !== null;
?>
<section class="card account-actions" aria-labelledby="activationHeading">
  <h2 id="activationHeading"><?= $activationLabel ?></h2>
  <p><?= $activationAction === 'deactivate' ? 'Akun tidak dapat login atau memakai sesi lama setelah dinonaktifkan. Kegiatan, pendaftaran, kuota, kehadiran, dan sertifikat tetap tersimpan.' : 'Pengguna dapat login kembali. Sesi sebelum nonaktivasi tetap tidak berlaku.' ?></p>
  <form action="kelola-akun.php" method="post" aria-labelledby="activationHeading">
    <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
    <input type="hidden" name="version" value="<?= $user['account_version'] ?>">
    <input type="hidden" name="action" value="<?= $activationAction ?>">
    <input type="hidden" name="operation_token" value="<?= bin2hex(random_bytes(32)) ?>">
    <div class="field"><label for="activationReason">Alasan <?= $activationAction === 'deactivate' ? '(wajib)' : '(opsional)' ?></label>
      <textarea id="activationReason" name="reason" rows="3" maxlength="1000"<?= $activationAction === 'deactivate' ? ' required' : '' ?> aria-describedby="activationHelp<?= ($actionResult['code'] ?? '') === 'INVALID_REASON' && ($actionValues['action'] ?? '') === $activationAction ? ' actionError' : '' ?>"<?= ($actionResult['code'] ?? '') === 'INVALID_REASON' && ($actionValues['action'] ?? '') === $activationAction ? ' aria-invalid="true"' : '' ?>><?= escapeHtml(($actionValues['action'] ?? '') === $activationAction && is_string($actionValues['reason'] ?? null) ? $actionValues['reason'] : '') ?></textarea>
      <p id="activationHelp">Maksimal 1000 karakter. Alasan tersimpan pada riwayat tindakan Admin.</p>
    </div>
    <div class="account-confirm"><input id="activationConfirm" type="checkbox" name="confirmed" value="1" required><label for="activationConfirm">Saya mengonfirmasi tindakan ini untuk akun <?= escapeHtml($user['username']) ?>.</label></div>
    <button type="submit" class="btn <?= $activationAction === 'deactivate' ? 'btn-outline' : 'btn-green' ?>"><?= $activationLabel ?></button>
  </form>
</section>
<?php require __DIR__ . '/admin-ktm-review.php'; ?>
<section class="card" aria-labelledby="accountHistoryHeading">
  <h2 id="accountHistoryHeading">Riwayat status akun</h2>
  <p>Menampilkan maksimal 20 perubahan terbaru.</p>
  <?php if (!$result['history']): ?><p>Belum ada perubahan status akun.</p><?php else: ?>
    <ol class="account-history"><?php foreach ($result['history'] as $change): ?><li>
      <p><strong><?= $actionLabels[$change['action']] ?></strong> oleh <?= escapeHtml($change['actor_name']) ?> — <?= escapeHtml((new DateTimeImmutable($change['created_at'], new DateTimeZone('Asia/Jakarta')))->format('d/m/Y H:i:s')) ?> WIB</p>
      <p><?= escapeHtml(($statusLabels + $verificationLabels)[$change['before_status']]) ?> → <?= escapeHtml(($statusLabels + $verificationLabels)[$change['after_status']]) ?></p>
      <?php if ($change['reason'] !== null): ?><p class="account-reason"><?= escapeHtml($change['reason']) ?></p><?php endif; ?>
    </li><?php endforeach; ?></ol>
  <?php endif; ?>
</section>
