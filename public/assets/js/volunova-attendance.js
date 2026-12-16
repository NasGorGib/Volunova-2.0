(function () {
  'use strict';
  const form = document.getElementById('attendanceForm');
  if (!form) return;
  form.noValidate = true;
  const options = Array.from(form.querySelectorAll('[name="attendance_status"]'));
  const error = document.getElementById('attendanceError');
  const status = form.querySelector('[role="status"]');
  const button = form.querySelector('button[type="submit"]');
  let busy = false;
  function showError(message, invalid) {
    error.replaceChildren();
    const text = document.createElement('p');
    text.textContent = message;
    error.appendChild(text);
    const reload = document.createElement('a');
    reload.href = window.location.href;
    reload.textContent = 'Muat ulang detail untuk melihat hasil tersimpan';
    error.appendChild(reload);
    error.hidden = false;
    if (invalid) {
      options.forEach(option => option.setAttribute('aria-invalid', 'true'));
      options[0].focus();
    } else {
      error.focus();
    }
  }
  options.forEach(option => option.addEventListener('change', () => {
    options.forEach(input => input.removeAttribute('aria-invalid'));
    error.hidden = true;
  }));
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy) return;
    error.hidden = true;
    status.textContent = '';
    if (!form.checkValidity()) {
      showError('Pilih Hadir atau Tidak hadir.', true);
      return;
    }
    const data = Object.fromEntries(new FormData(form));
    const setDisabled = disabled => {
      button.disabled = disabled;
      options.forEach(option => { option.disabled = disabled; });
    };
    busy = true;
    setDisabled(true);
    form.setAttribute('aria-busy', 'true');
    status.textContent = 'Menyimpan kehadiran...';
    let saved = false;
    try {
      const response = await fetch(form.action, { method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': data.csrf_token }, body: JSON.stringify(data) });
      if (response.status === 401) {
        window.location.replace('volunova-login.html');
        return;
      }
      const result = await response.json();
      setDisabled(false);
      if (!response.ok || !result.ok) {
        status.textContent = '';
        showError(result.message || 'Kehadiran belum dapat disimpan.', result.code === 'INVALID_ATTENDANCE');
        return;
      }
      saved = true;
      status.textContent = result.message;
      window.location.replace('kehadiran-kegiatan.php?activity_id=' + encodeURIComponent(result.registration.activity_id) + '&registration_id=' + encodeURIComponent(result.registration.id));
    } catch (failure) {
      status.textContent = '';
      setDisabled(false);
      showError('Hasil belum dapat dibaca. Kirim ulang pilihan yang sama atau muat ulang detail sebelum mengoreksi.', false);
    } finally {
      form.removeAttribute('aria-busy');
      if (!saved) {
        busy = false;
        setDisabled(false);
      }
    }
  });
})();
