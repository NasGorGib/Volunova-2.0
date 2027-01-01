/* Formulir POST berfungsi tanpa JavaScript. AJAX menambahkan umpan balik langsung dan pengiriman ulang yang aman. */
(function () {
  'use strict';
  const form = document.getElementById('roleForm');
  const choices = document.getElementById('roleChoices');
  const radios = Array.from(form.querySelectorAll('[name="role"]'));
  const button = document.getElementById('saveRole');
  const error = document.getElementById('roleError');
  const status = document.getElementById('roleStatus');
  const recovery = document.getElementById('roleRecovery');
  form.noValidate = true;

  function clearError() {
    error.hidden = true; error.textContent = ''; recovery.hidden = true;
    radios.forEach(input => input.removeAttribute('aria-invalid'));
  }

  function showError(message, invalidChoice) {
    error.textContent = message; error.hidden = false;
    if (invalidChoice) {
      choices.disabled = false;
      radios.forEach(input => input.setAttribute('aria-invalid', 'true'));
      radios[0].focus();
    } else error.focus();
  }

  form.addEventListener('change', clearError);
  if (!error.hidden) error.focus();
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (button.disabled) return;
    clearError(); status.textContent = '';
    const selected = form.querySelector('[name="role"]:checked');
    if (!selected) {
      showError('Pilih Volunteer atau Organizer untuk melanjutkan.', true); return;
    }
    const role = selected.value;
    button.disabled = true; choices.disabled = true;
    button.textContent = 'Menyimpan...'; form.setAttribute('aria-busy', 'true');
    let saved = false;
    try {
      const response = await fetch(form.action, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': form.elements.csrf_token.value },
        body: JSON.stringify({ role: role })
      });
      if (response.status === 401) { window.location.replace('volunova-login.html'); return; }
      const data = await response.json();
      if (!response.ok || !data.ok) {
        recovery.hidden = data.code !== 'ROLE_ALREADY_SELECTED';
        showError(data.message || 'Peran belum dapat disimpan. Silakan coba lagi.', data.code === 'INVALID_ROLE');
        return;
      }
      saved = true;
      status.textContent = 'Peran akun tersimpan. Mengalihkan ke beranda...';
      window.location.replace('volunova-home.html');
    } catch (failure) {
      showError('Tidak dapat membaca hasil penyimpanan. Coba simpan kembali pilihan yang sama, atau buka beranda untuk memeriksa peran akun.', false);
      recovery.hidden = false;
    } finally {
      form.removeAttribute('aria-busy');
      if (!saved) {
        button.disabled = false; choices.disabled = false; button.textContent = 'Simpan peran dan lanjutkan';
      }
    }
  });
})();
