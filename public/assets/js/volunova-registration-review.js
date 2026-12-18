(function () {
  'use strict';
  const forms = Array.from(document.querySelectorAll('[data-registration-review-form]'));
  let busy = false;
  forms.forEach(form => {
    form.noValidate = true;
    const error = form.querySelector('.publication-error');
    const status = form.querySelector('.publication-status');
    const reason = form.elements.reason;
    function showError(message, invalidReason) {
      error.replaceChildren();
      const text = document.createElement('p');
      text.textContent = message;
      error.appendChild(text);
      const reload = document.createElement('a');
      reload.href = window.location.href;
      reload.textContent = 'Muat ulang detail untuk melihat hasil tersimpan';
      error.appendChild(reload);
      error.hidden = false;
      if (invalidReason && reason) {
        reason.setAttribute('aria-invalid', 'true');
        reason.focus();
      } else {
        error.focus();
      }
    }
    if (reason) reason.addEventListener('input', () => {
      if (reason.value.trim() && reason.validity.valid) {
        reason.removeAttribute('aria-invalid');
        error.hidden = true;
      }
    });
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (busy) return;
      error.hidden = true;
      status.textContent = '';
      if (reason && (!reason.value.trim() || !reason.validity.valid)) {
        showError('Alasan penolakan wajib diisi, maksimal 1000 karakter.', true);
        return;
      }
      const data = Object.fromEntries(new FormData(form));
      const setDisabled = disabled => forms.forEach(other => other.querySelectorAll('button, textarea').forEach(control => { control.disabled = disabled; }));
      busy = true;
      setDisabled(true);
      form.setAttribute('aria-busy', 'true');
      status.textContent = 'Menyimpan keputusan...';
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
          showError(result.message || 'Keputusan belum dapat disimpan.', result.code === 'INVALID_REASON');
          return;
        }
        saved = true;
        status.textContent = result.message;
        window.location.replace('pendaftar-kegiatan.php?activity_id=' + encodeURIComponent(result.registration.activity_id) + '&registration_id=' + encodeURIComponent(result.registration.id));
      } catch (failure) {
        status.textContent = '';
        showError('Hasil belum dapat dibaca. Kirim ulang keputusan yang sama atau muat ulang detail untuk memeriksa hasil.', false);
      } finally {
        form.removeAttribute('aria-busy');
        if (!saved) {
          busy = false;
          setDisabled(false);
        }
      }
    });
  });
})();
