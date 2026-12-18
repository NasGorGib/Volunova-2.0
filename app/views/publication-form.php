<?php
$isReview = $publicationAction !== 'submit';
$formId = 'publication-' . $publicationAction;
$label = ['submit' => 'Ajukan publikasi', 'approved' => 'Setujui publikasi', 'rejected' => 'Tolak pengajuan'][$publicationAction];
?>
<form class="publication-form" id="<?= $formId ?>" action="<?= $isReview ? 'tinjau-publikasi.php' : 'ajukan-publikasi.php' ?>" method="post" data-publication-form aria-labelledby="<?= $formId ?>-title">
  <h3 id="<?= $formId ?>-title"><?= $label ?></h3>
  <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
  <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
  <input type="hidden" name="publication_version" value="<?= $activity['publication_version'] ?>">
  <?php if ($isReview): ?><input type="hidden" name="decision" value="<?= $publicationAction ?>"><?php endif; ?>
  <?php if ($publicationAction === 'rejected'): ?>
    <div class="field">
      <label for="publicationReason">Alasan penolakan (wajib)</label>
      <textarea id="publicationReason" name="reason" rows="4" required maxlength="1000" aria-describedby="publicationReasonHelp<?= ($feedback['code'] ?? '') === 'INVALID_REASON' ? ' publicationFeedback' : '' ?>"<?= ($feedback['code'] ?? '') === 'INVALID_REASON' ? ' aria-invalid="true"' : '' ?>><?= escapeHtml($previousReason ?? '') ?></textarea>
      <p class="field-hint" id="publicationReasonHelp">Maksimal 1000 karakter. Alasan ini ditampilkan kepada Organizer.</p>
    </div>
  <?php else: ?>
    <p><?= $isReview ? 'Dengan menyetujui, kegiatan akan tampil pada daftar kegiatan Volunteer.' : 'Kirim draft ini ke antrean peninjauan Admin. Kegiatan belum tampil untuk Volunteer selama menunggu keputusan.' ?></p>
  <?php endif; ?>
  <div class="alert publication-error" role="alert" tabindex="-1" hidden></div>
  <button class="btn <?= $publicationAction === 'rejected' ? 'btn-outline' : 'btn-green' ?>" type="submit"><?= $label ?></button>
  <p class="publication-status" role="status" aria-atomic="true"></p>
</form>
