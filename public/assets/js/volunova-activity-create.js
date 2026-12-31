/* Formulir yang dirender server juga berfungsi tanpa JavaScript. */
(function () {
  'use strict';
  const form = document.getElementById('activityForm');
  const button = document.getElementById('saveActivity');
  const saveLabel = button.textContent;
  const isEditing = form.dataset.mode === 'edit';
  const errorBox = document.getElementById('activityError');
  const errorMessage = document.getElementById('activityErrorMessage');
  const errorList = document.getElementById('activityErrorList');
  const status = document.getElementById('activityStatus');
  const fields = ['category', 'judul', 'ringkas', 'deskripsi', 'lokasi', 'kuota', 'mulai_at', 'selesai_at', 'batas_pendaftaran_at'];
  form.noValidate = true;

  function validationErrors() {
    const errors = {};
    fields.forEach(name => {
      const input = form.elements[name];
      if (input.validity.valueMissing || (input.required && !input.value.trim())) errors[name] = 'Kolom ini wajib diisi.';
      else if (!input.validity.valid) errors[name] = name === 'kuota'
        ? 'Kuota harus berupa bilangan bulat antara 1 dan 4294967295.'
        : 'Periksa format, panjang, atau batas nilai kolom ini.';
    });
    // Bandingkan isian waktu setempat secara langsung karena semuanya menggunakan WIB,
    // terlepas dari zona waktu peramban. Validasi server menentukan hasil akhir.
    const start = form.elements.mulai_at.value;
    const end = form.elements.selesai_at.value;
    const deadline = form.elements.batas_pendaftaran_at.value;
    if (start && end && end < start) errors.selesai_at = 'Waktu selesai tidak boleh lebih awal dari waktu mulai.';
    if (start && deadline && deadline > start) errors.batas_pendaftaran_at = 'Batas pendaftaran tidak boleh melewati waktu mulai.';
    return errors;
  }

  function setErrors(errors, message) {
    errorList.replaceChildren();
    fields.forEach(name => {
      const input = form.elements[name];
      document.getElementById('e_' + name).textContent = errors[name] || '';
      if (errors[name]) {
        input.setAttribute('aria-invalid', 'true');
        const li = document.createElement('li');
        const link = document.createElement('a'); link.href = '#f_' + name;
        link.textContent = document.querySelector('label[for="f_' + name + '"]').textContent + ': ' + errors[name];
        li.appendChild(link); errorList.appendChild(li);
      } else input.removeAttribute('aria-invalid');
    });
    errorMessage.textContent = message || '';
    errorBox.hidden = !message && !Object.keys(errors).length;
  }

  function focusError() {
    const first = form.querySelector('[aria-invalid="true"]');
    if (first) first.focus(); else errorBox.focus();
  }

  form.addEventListener('input', event => {
    const name = event.target.name;
    if (fields.includes(name) && !validationErrors()[name]) {
      event.target.removeAttribute('aria-invalid');
      document.getElementById('e_' + name).textContent = '';
      const stale = errorList.querySelector('a[href="#f_' + name + '"]');
      if (stale) stale.parentElement.remove();
      if (!errorList.children.length) errorBox.hidden = true;
    }
  });
  if (!errorBox.hidden) focusError();

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (button.disabled) return;
    status.textContent = '';
    const errors = validationErrors();
    setErrors(errors, Object.keys(errors).length ? 'Data kegiatan belum valid. Periksa kolom yang ditandai.' : '');
    if (Object.keys(errors).length) { focusError(); return; }
    const data = Object.fromEntries(new FormData(form));
    button.disabled = true; button.textContent = 'Menyimpan...';
    form.setAttribute('aria-busy', 'true');
    form.querySelectorAll('fieldset').forEach(fieldset => { fieldset.disabled = true; });
    let saved = false;
    function enableFields() { form.querySelectorAll('fieldset').forEach(fieldset => { fieldset.disabled = false; }); }
    try {
      const response = await fetch(form.action, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': data.csrf_token }, body: JSON.stringify(data)
      });
      if (response.status === 401) { window.location.replace('volunova-login.html'); return; }
      const result = await response.json();
      if (!response.ok || !result.ok) {
        enableFields();
        setErrors(result.errors || {}, result.message || 'Kegiatan belum dapat disimpan. Silakan coba lagi.'); focusError();
        return;
      }
      saved = true;
      status.textContent = result.message;
      window.location.assign('kegiatan-saya.php?id=' + encodeURIComponent(result.activity.id));
    } catch (failure) {
      setErrors({}, isEditing
        ? 'Hasil perubahan belum dapat dibaca. Coba simpan kembali formulir yang sama atau periksa detail terbaru di Kegiatan Saya. Pengiriman ulang tidak menimpa perubahan berikutnya.'
        : 'Hasil penyimpanan belum dapat dibaca. Coba simpan kembali formulir yang sama; pengiriman ulang tidak membuat draft ganda. Anda juga dapat memeriksa Kegiatan Saya.');
      errorBox.focus();
    } finally {
      form.removeAttribute('aria-busy');
      if (!saved) { enableFields(); button.disabled = false; button.textContent = saveLabel; }
    }
  });
})();
