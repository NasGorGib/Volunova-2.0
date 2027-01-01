/* Formulir multipart tetap berfungsi tanpa JavaScript. Memilih berkas saja tidak langsung mengunggahnya. */
(function () {
  'use strict';
  var decision = document.querySelector('.ktm-decision');
  if (decision) {
    var reason = document.getElementById('ktmDecisionReason');
    decision.addEventListener('change', function () {
      reason.required = document.getElementById('ktmReject').checked;
    });
  }
  var form = document.getElementById('ktmForm');
  if (!form) return;
  var input = document.getElementById('ktmInput'), preview = document.getElementById('ktmPreview');
  var cancel = document.getElementById('cancelKtm'), message = document.getElementById('ktmMessage'), url;
  function clear() {
    if (url) URL.revokeObjectURL(url);
    url = null; preview.removeAttribute('src'); preview.hidden = true; cancel.hidden = true;
  }
  input.addEventListener('change', function () {
    clear(); input.setCustomValidity(''); input.removeAttribute('aria-invalid'); message.textContent = '';
    var file = input.files[0];
    if (!file) return;
    if (file.size > 2097152 || (file.type && !['image/jpeg','image/png','image/webp'].includes(file.type))) {
      message.textContent = 'Pilih foto JPG, PNG, atau WebP maksimal 2 MB.';
      input.setCustomValidity(message.textContent); input.setAttribute('aria-invalid', 'true'); return;
    }
    url = URL.createObjectURL(file); preview.src = url; preview.hidden = false; cancel.hidden = false;
  });
  input.addEventListener('invalid', function () { input.setAttribute('aria-invalid', 'true'); });
  cancel.addEventListener('click', function () { input.value = ''; input.setCustomValidity(''); input.removeAttribute('aria-invalid'); message.textContent = ''; clear(); input.focus(); });
  form.addEventListener('submit', function () { form.querySelector('[type="submit"]').disabled = true; form.setAttribute('aria-busy', 'true'); });
  window.addEventListener('pagehide', clear);
  window.addEventListener('pageshow', function () { form.querySelector('[type="submit"]').disabled = false; form.removeAttribute('aria-busy'); });
}());
