<?php
$latestRequest = $user['verification_requests'][0] ?? null;
$pendingRequest = ($latestRequest['status'] ?? '') === 'pending' ? $latestRequest : null;
$requestLabels = ['pending' => 'Menunggu Admin', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'superseded' => 'Dibatalkan karena profil berubah'];
?>
<section class="card account-actions" aria-labelledby="verificationHeading">
  <h2 id="verificationHeading"><?= $verificationLabel ?></h2>
  <p>Verifikasi diberikan setelah profil dan KTM ditinjau. Akun aktif yang belum terverifikasi tetap dapat memakai fitur sesuai perannya.</p>
  <?php if ($pendingRequest): ?>
    <p><strong>Pengajuan menunggu Admin</strong> — <?= escapeHtml($pendingRequest['created_at']) ?> WIB</p>
    <dl class="info"><?php foreach (['nama_lengkap' => 'Nama pada profil', 'nim' => 'NIM pada profil', 'universitas' => 'Kampus pada profil'] as $key => $label): ?><dt><?= $label ?></dt><dd><?= escapeHtml($user['ktm_profile'][$key] ?? '') ?></dd><?php endforeach; ?></dl>
    <img class="ktm-image" src="<?= escapeHtml($pendingRequest['image_url']) ?>" alt="Foto KTM pengajuan <?= escapeHtml($user['username']) ?> untuk ditinjau" loading="lazy" decoding="async">
    <p>Bandingkan nama, NIM, dan kampus dengan foto. Foto dihapus ketika keputusan disimpan. Jangan menyetujui jika foto tidak terbaca atau tidak sesuai.</p>
    <?php if ($canVerify): ?>
      <form class="ktm-decision" action="kelola-akun.php" method="post" aria-labelledby="verificationHeading">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
        <input type="hidden" name="version" value="<?= $user['account_version'] ?>">
        <input type="hidden" name="request_id" value="<?= $pendingRequest['id'] ?>">
        <input type="hidden" name="operation_token" value="<?= bin2hex(random_bytes(32)) ?>">
        <fieldset><legend>Keputusan verifikasi</legend>
          <div><input type="radio" name="action" id="ktmApprove" value="verify" required><label for="ktmApprove">Setujui verifikasi</label></div>
          <div><input type="radio" name="action" id="ktmReject" value="reject_verification" required><label for="ktmReject">Tolak pengajuan</label></div>
        </fieldset>
        <div class="field"><label for="ktmDecisionReason">Alasan keputusan (wajib jika menolak)</label>
          <textarea name="reason" id="ktmDecisionReason" rows="3" maxlength="1000" aria-describedby="ktmDecisionHelp<?= ($actionResult['code'] ?? '') === 'INVALID_REASON' ? ' actionError' : '' ?>"<?= ($actionResult['code'] ?? '') === 'INVALID_REASON' ? ' aria-invalid="true"' : '' ?>><?= escapeHtml(in_array($actionValues['action'] ?? '', ['verify','reject_verification'], true) && is_string($actionValues['reason'] ?? null) ? $actionValues['reason'] : '') ?></textarea>
          <p id="ktmDecisionHelp">Maksimal 1000 karakter. Pengguna dapat membaca alasan dan mengajukan ulang jika ditolak.</p>
        </div>
        <div class="account-confirm"><input id="ktmDecisionConfirm" name="confirmed" type="checkbox" value="1" required><label for="ktmDecisionConfirm">Saya telah meninjau profil dan foto KTM akun <?= escapeHtml($user['username']) ?> serta mengonfirmasi keputusan ini.</label></div>
        <button class="btn btn-green" type="submit">Simpan keputusan verifikasi</button>
      </form>
    <?php else: ?><p class="note">Keputusan tersedia setelah akun aktif dan profil lengkap. Pengajuan tetap tersimpan saat akun Nonaktif.</p><?php endif; ?>
  <?php elseif ($verificationAction === 'unverify'): ?>
    <form action="kelola-akun.php" method="post" aria-labelledby="verificationHeading">
      <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
      <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
      <input type="hidden" name="version" value="<?= $user['account_version'] ?>">
      <input type="hidden" name="action" value="unverify">
      <input type="hidden" name="operation_token" value="<?= bin2hex(random_bytes(32)) ?>">
      <div class="field"><label for="verificationReason">Alasan (wajib)</label><textarea id="verificationReason" name="reason" required rows="3" maxlength="1000" aria-describedby="verificationHelp"><?= escapeHtml(($actionValues['action'] ?? '') === 'unverify' && is_string($actionValues['reason'] ?? null) ? $actionValues['reason'] : '') ?></textarea><p id="verificationHelp">Maksimal 1000 karakter. Pencabutan tidak menonaktifkan akun; pengguna harus mengajukan ulang dengan KTM.</p></div>
      <div class="account-confirm"><input id="verificationConfirm" name="confirmed" type="checkbox" value="1" required><label for="verificationConfirm">Saya mengonfirmasi pencabutan verifikasi akun <?= escapeHtml($user['username']) ?>.</label></div>
      <button class="btn btn-green" type="submit">Cabut verifikasi</button>
    </form>
  <?php else: ?><p class="note">Belum ada pengajuan KTM yang menunggu. Pengguna perlu melengkapi profil dan mengajukan verifikasi dari halaman Profil.</p><?php endif; ?>
  <h3>Riwayat pengajuan KTM</h3>
  <?php if (!$user['verification_requests']): ?><p>Belum ada pengajuan verifikasi KTM.</p><?php else: ?><ol class="ktm-history">
    <?php foreach ($user['verification_requests'] as $request): ?><li><p><strong><?= $requestLabels[$request['status']] ?></strong> — <?= escapeHtml($request['created_at']) ?> WIB</p>
      <?php if ($request['resolved_at']): ?><p>Diproses: <?= escapeHtml($request['resolved_at']) ?> WIB. Foto KTM sudah dihapus.</p><?php endif; ?>
      <?php if ($request['reason']): ?><p class="ktm-reason"><?= escapeHtml($request['reason']) ?></p><?php endif; ?>
    </li><?php endforeach; ?></ol><?php endif; ?>
</section>
