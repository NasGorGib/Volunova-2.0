/* Validasi akun dengan bantuan keyboard dan deskripsi untuk pembaca layar. */
(function () {
  'use strict';

  const byId = (id) => document.getElementById(id);
  const isRegistration = Boolean(byId('regForm'));
  const form = byId(isRegistration ? 'regForm' : 'loginForm');
  const status = byId('status');
  const button = byId('submitBtn');

  document.querySelectorAll('.toggle').forEach((toggle) => {
    const input = byId(toggle.getAttribute('aria-controls'));
    toggle.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
      const description = input.id === 'password_confirmation' ? 'konfirmasi kata sandi' : 'kata sandi';
      toggle.setAttribute('aria-label', (show ? 'Sembunyikan ' : 'Tampilkan ') + description);
      toggle.setAttribute('aria-pressed', String(show));
    });
  });

  const errorIds = isRegistration
    ? { name: 'nameError', email: 'emailError', password: 'passwordError', password_confirmation: 'confirmError' }
    : { login: 'loginError', password: 'passwordError' };

  function errorsForValues() {
    const errors = {};
    const password = byId('password').value;
    if (isRegistration) {
      const name = byId('name').value.trim();
      const email = byId('email').value.trim();
      if (!name) errors.name = 'Username wajib diisi.';
      else if (name.length < 6) errors.name = 'Username minimal 6 karakter.';
      else if (name.length > 30) errors.name = 'Username maksimal 30 karakter.';
      else if (!/^[A-Za-z0-9_]+$/.test(name)) errors.name = 'Gunakan hanya huruf, angka, dan underscore.';
      if (!email) errors.email = 'Email wajib diisi.';
      else if (!/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/.test(email)) errors.email = 'Format email tidak valid.';
      const confirmation = byId('password_confirmation').value;
      if (!confirmation) errors.password_confirmation = 'Konfirmasi kata sandi wajib diisi.';
      else if (confirmation !== password) errors.password_confirmation = 'Konfirmasi kata sandi tidak cocok.';
    } else if (!byId('login').value.trim()) {
      errors.login = 'Username atau email wajib diisi.';
    }
    if (!password) errors.password = 'Kata sandi wajib diisi.';
    else if (password.length < 8) errors.password = 'Kata sandi minimal 8 karakter.';
    else if (isRegistration && (/\s/.test(password) || !/[A-Z]/.test(password) || !/[^A-Za-z0-9\s]/.test(password))) {
      errors.password = 'Kata sandi tidak boleh berisi spasi, harus ada huruf kapital dan karakter spesial.';
    }
    return errors;
  }

  function setError(id, message) {
    byId(errorIds[id]).textContent = message || '';
    if (message) byId(id).setAttribute('aria-invalid', 'true');
    else byId(id).removeAttribute('aria-invalid');
  }

  form.addEventListener('input', () => {
    const errors = errorsForValues();
    Object.keys(errorIds).forEach((id) => {
      if (byId(id).hasAttribute('aria-invalid') && !errors[id]) setError(id, '');
    });
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;
    status.textContent = '';
    status.className = 'status';
    const errors = errorsForValues();
    Object.keys(errorIds).forEach((id) => setError(id, errors[id]));
    const firstInvalid = form.querySelector('[aria-invalid="true"]');
    if (firstInvalid) { firstInvalid.focus(); return; }

    button.disabled = true;
    button.textContent = 'Memproses...';
    form.setAttribute('aria-busy', 'true');
    const payload = isRegistration ? {
      name: byId('name').value.trim(), email: byId('email').value.trim(),
      password: byId('password').value, password_confirmation: byId('password_confirmation').value
    } : { login: byId('login').value.trim(), password: byId('password').value };
    let ok = false;
    let role = null;
    let message = isRegistration ? 'Gagal mendaftar.' : 'Username/email atau kata sandi salah.';
    try {
      const response = await fetch(form.getAttribute('action'), {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
      });
      const data = await response.json();
      ok = data.ok;
      role = data.role;
      if (data.message) message = data.message;
    } catch (error) {
      message = 'Tidak dapat terhubung ke server.';
    }
    form.removeAttribute('aria-busy');
    status.textContent = ok && !isRegistration ? 'Berhasil masuk. Mengalihkan...' : message;
    status.classList.add(ok ? 'ok' : 'fail');
    if (ok) {
      if (isRegistration) setTimeout(() => { window.location.href = 'volunova-login.html'; }, 1500);
      else window.location.href = role === 'admin' ? 'admin.php' : ['volunteer', 'organizer'].includes(role) ? 'volunova-home.html' : 'peran.php';
      return;
    }
    button.disabled = false;
    button.textContent = isRegistration ? 'Daftar' : 'Masuk';
  });
})();
