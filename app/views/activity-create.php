<?php
$isEditing = $isEditing ?? false;
$pageTitle = $isEditing ? 'Ubah Kegiatan' : 'Tambah Kegiatan';
$saveLabel = $isEditing ? 'Simpan perubahan sebagai draft' : 'Simpan sebagai draft';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $pageTitle ?> | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <link rel="stylesheet" href="assets/css/volunova-organizer.css">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <script src="assets/js/volunova-activity-create.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/organizer-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="volunova-home.html">Beranda</a> &rsaquo; <a href="kegiatan-saya.php">Kegiatan Saya</a> &rsaquo; <?= $isEditing ? 'Ubah' : 'Tambah' ?></p>
    <h1 id="main-content" tabindex="-1"><?= $pageTitle ?></h1>
    <p class="lead">Siapkan kegiatan sosial untuk relawan Anda.</p>
    <p class="note" id="draftHelp">Kegiatan disimpan sebagai draft dan belum tampil untuk Volunteer. Setelah disimpan, ajukan publikasi dari detail Kegiatan Saya untuk ditinjau Admin.</p>
    <section class="card" aria-labelledby="activityFormTitle">
      <h2 id="activityFormTitle"><?= $isEditing ? 'Perbaiki informasi kegiatan' : 'Informasi kegiatan baru' ?></h2>
      <?php if ($isEditing && $activity['publication_status'] === 'rejected'): ?><p class="note">Perubahan akan mengembalikan kegiatan menjadi draft. Alasan penolakan sebelumnya tetap tersedia pada riwayat; setelah diperbaiki, ajukan kembali kepada Admin.</p><?php endif; ?>
      <p>Organizer: <strong><?= escapeHtml($account['nama']) ?></strong>. Nama dan kepemilikan diambil dari akun Anda.</p>
      <p>Kolom bertanda “wajib” harus diisi. Semua jadwal menggunakan WIB (UTC+07:00).</p>
      <div id="activityError" class="alert" role="alert" tabindex="-1"<?= !$result ? ' hidden' : '' ?>>
        <p id="activityErrorMessage"><?= escapeHtml($result['message'] ?? '') ?></p>
        <ul id="activityErrorList"><?php foreach ($errors as $field => $message): ?><li><a href="#f_<?= escapeHtml($field) ?>"><?= escapeHtml($message) ?></a></li><?php endforeach; ?></ul>
      </div>
      <form id="activityForm" class="activity-form" action="<?= $isEditing ? 'ubah-kegiatan.php' : 'tambah-kegiatan.php' ?>" data-mode="<?= $isEditing ? 'edit' : 'create' ?>" method="post" aria-labelledby="activityFormTitle" aria-describedby="draftHelp">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
        <?php if ($isEditing): ?>
        <input type="hidden" name="activity_id" value="<?= $activity['id'] ?>">
        <input type="hidden" name="content_version" value="<?= escapeHtml($contentVersion) ?>">
        <input type="hidden" name="publication_version" value="<?= escapeHtml($publicationVersion) ?>">
        <input type="hidden" name="operation_token" value="<?= escapeHtml($operationToken) ?>">
        <?php else: ?>
        <input type="hidden" name="creation_token" value="<?= escapeHtml($creationToken) ?>">
        <?php endif; ?>
        <fieldset><legend>Isi kegiatan</legend>
          <div class="field">
            <label for="f_category">Kategori kegiatan (opsional)</label>
            <select id="f_category" name="category" aria-describedby="h_category e_category"<?= isset($errors['category']) ? ' aria-invalid="true"' : '' ?>>
              <option value="">Belum dikategorikan</option>
              <?php foreach (ActivityCategory::OPTIONS as $code => $label): ?><option value="<?= $code ?>"<?= ($formValues['category'] ?? '') === $code ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
            </select>
            <p class="field-hint" id="h_category">Pilih satu kategori yang paling sesuai dengan kegiatan.</p>
            <p class="error" id="e_category"><?= escapeHtml($errors['category'] ?? '') ?></p>
          </div>
          <?php foreach (['judul' => ['Judul kegiatan', 180, false], 'ringkas' => ['Ringkasan', 300, true], 'deskripsi' => ['Deskripsi lengkap', 10000, true], 'lokasi' => ['Lokasi kegiatan', 255, false]] as $field => [$label, $limit, $multiline]): ?>
          <div class="field">
            <label for="f_<?= $field ?>"><?= $label ?> (wajib)</label>
            <p class="field-hint" id="h_<?= $field ?>">Maksimal <?= $limit ?> karakter.<?= $field === 'lokasi' ? ' Isi nama tempat dan alamatnya.' : '' ?></p>
            <?php if ($multiline): ?>
            <textarea id="f_<?= $field ?>" name="<?= $field ?>" rows="<?= $field === 'deskripsi' ? '6' : '3' ?>" required maxlength="<?= $limit ?>" aria-describedby="h_<?= $field ?> e_<?= $field ?>"<?= isset($errors[$field]) ? ' aria-invalid="true"' : '' ?>><?= escapeHtml($formValues[$field] ?? '') ?></textarea>
            <?php else: ?>
            <input id="f_<?= $field ?>" name="<?= $field ?>" type="text" required maxlength="<?= $limit ?>" value="<?= escapeHtml($formValues[$field] ?? '') ?>" aria-describedby="h_<?= $field ?> e_<?= $field ?>"<?= isset($errors[$field]) ? ' aria-invalid="true"' : '' ?>>
            <?php endif; ?>
            <p class="error" id="e_<?= $field ?>"><?= escapeHtml($errors[$field] ?? '') ?></p>
          </div>
          <?php endforeach; ?>
          <div class="field">
            <label for="f_kuota">Kuota peserta (wajib)</label>
            <input id="f_kuota" name="kuota" type="number" min="1" max="4294967295" step="1" required value="<?= escapeHtml($formValues['kuota'] ?? '') ?>" aria-describedby="h_kuota e_kuota"<?= isset($errors['kuota']) ? ' aria-invalid="true"' : '' ?>>
            <p class="field-hint" id="h_kuota">Jumlah peserta yang dapat mengikuti kegiatan, minimal 1.</p>
            <p class="error" id="e_kuota"><?= escapeHtml($errors['kuota'] ?? '') ?></p>
          </div>
        </fieldset>
        <fieldset><legend>Jadwal kegiatan — WIB</legend>
          <?php foreach (['mulai_at' => ['Waktu mulai (wajib)', 'Pilih waktu di masa depan.'], 'selesai_at' => ['Waktu selesai (opsional)', 'Tidak boleh lebih awal dari waktu mulai.'], 'batas_pendaftaran_at' => ['Batas pendaftaran (opsional)', 'Harus di masa depan dan tidak melewati waktu mulai. Jika kosong, pendaftaran ditutup saat kegiatan dimulai.']] as $field => [$label, $hint]): ?>
          <div class="field">
            <label for="f_<?= $field ?>"><?= $label ?></label>
            <input id="f_<?= $field ?>" name="<?= $field ?>" type="datetime-local" step="60"<?= $field === 'mulai_at' ? ' required min="' . escapeHtml($minStart) . '"' : '' ?> value="<?= escapeHtml($formValues[$field] ?? '') ?>" aria-describedby="h_<?= $field ?> e_<?= $field ?>"<?= isset($errors[$field]) ? ' aria-invalid="true"' : '' ?>>
            <p class="field-hint" id="h_<?= $field ?>"><?= $hint ?></p>
            <p class="error" id="e_<?= $field ?>"><?= escapeHtml($errors[$field] ?? '') ?></p>
          </div>
          <?php endforeach; ?>
        </fieldset>
        <div class="actions"><button id="saveActivity" class="btn btn-green" type="submit"><?= $saveLabel ?></button><a class="btn btn-outline" href="kegiatan-saya.php<?= $isEditing ? '?id=' . $activity['id'] : '' ?>"><?= $isEditing ? 'Batal, kembali ke detail' : 'Kembali ke Kegiatan Saya' ?></a></div>
        <p id="activityStatus" role="status" aria-atomic="true"></p>
      </form>
    </section>
  </div></main>
</body>
</html>
