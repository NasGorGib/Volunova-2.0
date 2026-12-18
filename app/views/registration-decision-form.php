<?php
$formId = 'registration-' . $registrationDecision;
$label = $registrationDecision === 'accepted' ? 'Terima pendaftaran' : 'Tolak pendaftaran';
?>
<form id="<?= $formId ?>" class="publication-form" action="verifikasi-pendaftaran.php" method="post" data-registration-review-form aria-labelledby="<?= $formId ?>-title">
  <h3 id="<?= $formId ?>-title"><?= $label ?></h3>
  <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
  <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
  <input type="hidden" name="registration_id" value="<?= $registration['id'] ?>">
  <input type="hidden" name="review_version" value="<?= $registration['review_version'] ?>">
  <input type="hidden" name="decision" value="<?= $registrationDecision ?>">
  <?php if ($registrationDecision === 'rejected'): ?>
    <div class="field">
      <label for="registrationReason">Alasan penolakan (wajib)</label>
      <textarea id="registrationReason" name="reason" rows="4" required maxlength="1000" aria-describedby="registrationReasonHelp registration-rejected-error<?= ($feedback['code'] ?? '') === 'INVALID_REASON' ? ' reviewFeedback' : '' ?>"<?= ($feedback['code'] ?? '') === 'INVALID_REASON' ? ' aria-invalid="true"' : '' ?>><?= escapeHtml($previousReason) ?></textarea>
      <p class="field-hint" id="registrationReasonHelp">Maksimal 1000 karakter. Alasan ini dapat dilihat oleh Volunteer yang mengajukan.</p>
    </div>
  <?php else: ?><p>Terima sebagai peserta kegiatan. Cadangan kuota tetap satu slot.</p><?php endif; ?>
  <div id="<?= $formId ?>-error" class="alert publication-error" role="alert" tabindex="-1" hidden></div>
  <button class="btn <?= $registrationDecision === 'accepted' ? 'btn-green' : 'btn-outline' ?>" type="submit"><?= $label ?></button>
  <p class="publication-status" role="status" aria-atomic="true"></p>
</form>
