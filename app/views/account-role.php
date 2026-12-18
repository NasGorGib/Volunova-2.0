<?php
$errorMessage = $result['message'] ?? '';
$roleInvalid = ($result['code'] ?? '') === 'INVALID_ROLE';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Pilih Peran Akun | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-auth.css">
  <link rel="stylesheet" href="assets/css/volunova-role.css">
  <script src="assets/js/volunova-role.js" defer></script>
</head>
<body class="auth-page">
  <div class="side left" aria-hidden="true"></div>
  <div class="side right" aria-hidden="true"></div>
  <main class="auth-card wide">
    <a class="brand" href="volunova-landing.html" aria-label="Volunova, beranda publik"><span>VOLUNOVA</span></a>
    <h1 id="roleTitle">Pilih peran akun Anda</h1>
    <p class="sub">Halo, <?= htmlspecialchars($account['nama'], ENT_QUOTES, 'UTF-8') ?>. Bagaimana Anda ingin berkontribusi?</p>
    <p id="roleHelp" class="role-notice">Satu akun memiliki satu peran. Setelah disimpan, peran tidak dapat diubah. Pastikan pilihan Anda sudah sesuai.</p>

    <form id="roleForm" action="peran.php" method="post" aria-labelledby="roleTitle" aria-describedby="roleHelp">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
      <fieldset id="roleChoices" class="role-choices">
        <legend>Peran akun (wajib dipilih)</legend>
        <div class="role-choice">
          <input id="roleVolunteer" type="radio" name="role" value="volunteer" required aria-describedby="volunteerHelp roleError"<?= $selectedRole === 'volunteer' ? ' checked' : '' ?><?= $roleInvalid ? ' aria-invalid="true"' : '' ?>>
          <label for="roleVolunteer"><strong>Volunteer</strong><span id="volunteerHelp">Temukan kegiatan sosial dan ajukan diri untuk menjadi relawan.</span></label>
        </div>
        <div class="role-choice">
          <input id="roleOrganizer" type="radio" name="role" value="organizer" required aria-describedby="organizerHelp roleError"<?= $selectedRole === 'organizer' ? ' checked' : '' ?><?= $roleInvalid ? ' aria-invalid="true"' : '' ?>>
          <label for="roleOrganizer"><strong>Organizer</strong><span id="organizerHelp">Menjadi Organizer kegiatan dan mengoordinasikan relawan.</span></label>
        </div>
      </fieldset>
      <p id="roleError" class="error" role="alert" tabindex="-1"<?= $errorMessage === '' ? ' hidden' : '' ?>><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
      <p id="roleRecovery"<?= ($result['code'] ?? '') !== 'ROLE_ALREADY_SELECTED' ? ' hidden' : '' ?>><a href="volunova-home.html">Lanjut ke beranda</a></p>
      <button id="saveRole" class="submit" type="submit">Simpan peran dan lanjutkan</button>
      <p id="roleStatus" class="status" role="status" aria-atomic="true"></p>
    </form>
    <form class="foot role-logout" action="logout.php" method="post" aria-label="Keluar akun">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
      <button type="submit">Keluar</button>
    </form>
  </main>
</body>
</html>
