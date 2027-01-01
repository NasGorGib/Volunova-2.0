var FIELDS = [
  { k: 'nama_lengkap', l: 'Nama lengkap', t: 'text', p: 'Contoh: Budi Santoso', a: 'name' },
  { k: 'nim', l: 'NIM', t: 'text', p: 'Contoh: 103012400095', a: 'off' },
  { k: 'universitas', l: 'Universitas', t: 'text', p: 'Contoh: Telkom University', a: 'organization' },
  { k: 'jurusan', l: 'Jurusan', t: 'text', p: 'Contoh: Informatika', a: 'off' },
  { k: 'telepon', l: 'Nomor telepon', t: 'tel', p: 'Contoh: 081234567890', a: 'tel' },
  { k: 'domisili', l: 'Domisili', t: 'text', p: 'Contoh: Bandung', a: 'address-level2' }
];

// Ikuti aturan validasi profil pada server (PermintaanProfil.php).
function validate(v) {
  var e = {}, n;
  if (!v.nama_lengkap) e.nama_lengkap = 'Nama lengkap wajib diisi.';
  else if (!/^[A-Za-z .'\-]{3,50}$/.test(v.nama_lengkap)) e.nama_lengkap = 'Nama lengkap 3-50 karakter dan hanya berisi huruf, spasi, titik, apostrof, atau tanda hubung.';
  if (!v.nim) e.nim = 'NIM wajib diisi.';
  else if (!/^[0-9]{8,15}$/.test(v.nim)) e.nim = 'NIM harus berupa 8-15 angka.';
  [['universitas', 'Universitas'], ['jurusan', 'Jurusan']].forEach(function (x) {
    n = v[x[0]].length;
    if (n === 0) e[x[0]] = x[1] + ' wajib diisi.';
    else if (n < 3 || n > 60) e[x[0]] = x[1] + ' harus 3-60 karakter.';
  });
  if (!v.telepon) e.telepon = 'Nomor telepon wajib diisi.';
  else if (!/^08[0-9]{8,11}$/.test(v.telepon)) e.telepon = 'Nomor telepon harus diawali 08 dan terdiri dari 10-13 angka.';
  n = v.domisili.length;
  if (n === 0) e.domisili = 'Domisili wajib diisi.';
  else if (n < 3 || n > 50) e.domisili = 'Domisili harus 3-50 karakter.';
  return e;
}

Volunova.init({
  active: 'profile',
  allowAdmin: true,
  onReady: function (session) {
    var el = Volunova.el, $ = function (id) { return document.getElementById(id); };
    var form = $('form'), fields = $('fields'), notice = $('notice'), state = { profile: null, account: {} };
    var photoUrl = session.display && session.display.photoUrl;
    $('verificationCard').hidden = Volunova.role() === 'admin';
    $('photoToken').value = Volunova.csrfToken();
    if (Volunova.role() === 'admin') {
      $('personalProfileCard').hidden = true;
      document.querySelector('.lead').textContent = 'Kelola foto profil dan periksa informasi akun Anda.';
      document.querySelector('.crumb a').href = 'admin.php';
    }

    // Siapkan kolom formulir satu kali.
    FIELDS.forEach(function (f) {
      var box = el('div', 'field');
      var lab = el('label', '', f.l); lab.setAttribute('for', 'f_' + f.k);
      var inp = el('input'); inp.id = 'f_' + f.k; inp.name = f.k; inp.type = f.t; inp.placeholder = f.p; inp.autocomplete = f.a;
      inp.required = true;
      inp.setAttribute('aria-describedby', 'e_' + f.k);
      if (f.k === 'nim') { inp.inputMode = 'numeric'; inp.spellcheck = false; }
      var err = el('p', 'error'); err.id = 'e_' + f.k;
      box.appendChild(lab); box.appendChild(inp); box.appendChild(err); fields.appendChild(box);
    });

    function setErrors(errs) {
      FIELDS.forEach(function (f) {
        var inp = $('f_' + f.k), msg = errs[f.k] || '';
        $('e_' + f.k).textContent = msg;
        if (msg) inp.setAttribute('aria-invalid', 'true'); else inp.removeAttribute('aria-invalid');
      });
    }
    function values() {
      var v = {};
      FIELDS.forEach(function (f) { v[f.k] = $('f_' + f.k).value.trim(); });
      return v;
    }
    function showNotice(msg) { notice.textContent = msg || ''; notice.hidden = !msg; }

    function renderHead() {
      var p = state.profile, name = (p && p.nama_lengkap) || state.account.username || '';
      $('pName').textContent = name;
      $('pEmail').textContent = state.account.email || '';
      $('avatar').textContent = name.split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase() || '?';
      var displayedPhoto = previewUrl || photoUrl;
      if (displayedPhoto) { var photo = el('img'); photo.src = displayedPhoto; photo.alt = ''; photo.width = 80; photo.height = 80; $('avatar').replaceChildren(photo); }
      $('accEmail').textContent = state.account.email || '';
      $('accUser').textContent = state.account.username || '';
      var b = $('badges'); b.textContent = '';
      var verified = state.account.verification_status === 'verified';
      var badges = Volunova.role() === 'admin' ? [['Admin', 'ok']] : [[p ? 'Profil lengkap' : 'Profil belum lengkap', p ? 'ok' : 'warn'], [verified ? 'Terverifikasi' : 'Belum terverifikasi', verified ? 'ok' : ''], [Volunova.role() === 'organizer' ? 'Organizer' : 'Volunteer', 'ok']];
      badges.forEach(function (x) {
        b.appendChild(el('span', 'badge ' + x[1], x[0]));
      });
    }
    function renderView() {
      var view = $('view'), p = state.profile; view.textContent = '';
      if (p) FIELDS.forEach(function (f) {
        var row = el('div', 'row'); row.appendChild(el('dt', '', f.l)); row.appendChild(el('dd', '', p[f.k] || '-')); view.appendChild(row);
      });
      $('empty').hidden = !!p;
    }
    function openForm(moveFocus) {
      var p = state.profile || {};
      FIELDS.forEach(function (f) { $('f_' + f.k).value = p[f.k] || ''; });
      setErrors({});
      form.hidden = false; $('view').hidden = true; $('empty').hidden = true; $('editBtn').hidden = true;
      $('cancelBtn').hidden = !state.profile;
      if (moveFocus) $('f_nama_lengkap').focus();
    }
    function closeForm() {
      form.hidden = true; $('view').hidden = false; $('editBtn').hidden = false; $('empty').hidden = !!state.profile;
    }
    function render() {
      renderHead(); renderView();
      if (Volunova.role() === 'admin') { showNotice(''); closeForm(); return; }
      showNotice(state.profile ? '' : 'Profil Anda belum lengkap. Isi semua kolom di bawah ini lalu tekan Simpan.');
      if (state.profile) closeForm(); else openForm();
    }

    $('editBtn').addEventListener('click', function () { openForm(true); });
    $('cancelBtn').addEventListener('click', function () { closeForm(); $('editBtn').focus(); });
    form.addEventListener('input', function (event) {
      var key = event.target.name;
      if (FIELDS.some(function (f) { return f.k === key; }) && !validate(values())[key]) {
        $('e_' + key).textContent = ''; event.target.removeAttribute('aria-invalid');
      }
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = values(), errs = validate(v);
      setErrors(errs);
      if (Object.keys(errs).length) {
        showNotice('Data profil belum valid. Periksa kolom yang ditandai.');
        form.querySelector('[aria-invalid="true"]').focus(); return;
      }
      showNotice('');
      var btn = $('saveBtn'); btn.disabled = true; btn.textContent = 'Menyimpan...';
      form.setAttribute('aria-busy', 'true');
      fetch('profile.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': Volunova.csrfToken() }, body: JSON.stringify(v) })
        .then(function (r) { if (r.status === 401) window.location.replace('volunova-login.html'); return r.json(); })
        .then(function (d) {
          if (d && d.ok) { state.profile = d.profile; state.account.verification_status = d.verification_status; state.account.verified_at = d.verified_at; render(); $('editBtn').focus(); Volunova.toast(d.message); return; }
          if (d && d.errors) {
            setErrors(d.errors);
            var invalid = form.querySelector('[aria-invalid="true"]');
            if (invalid) invalid.focus();
          }
          showNotice((d && d.message) || 'Gagal menyimpan profil.');
        }, function () { showNotice('Tidak dapat terhubung ke server.'); })
        .then(function () { form.removeAttribute('aria-busy'); btn.disabled = false; btn.textContent = 'Simpan'; });
    });

    var previewUrl;
    function clearPhotoSelection() {
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = null; $('photoSelection').hidden = true; $('photoFilename').textContent = '';
      renderHead();
    }
    $('photoInput').addEventListener('change', function () {
      this.setCustomValidity('');
      clearPhotoSelection(); $('photoMessage').textContent = ''; $('photoInput').removeAttribute('aria-invalid');
      var file = this.files[0];
      if (!file) return;
      if (file.size > 2097152 || (file.type && !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
        $('photoMessage').textContent = 'Pilih foto JPG, PNG, atau WebP maksimal 2 MB.';
        this.value = ''; this.setAttribute('aria-invalid', 'true'); return;
      }
      previewUrl = URL.createObjectURL(file); renderHead(); $('photoFilename').textContent = file.name; $('photoSelection').hidden = false;
      $('photoMessage').textContent = 'Pratinjau foto ditampilkan. Tekan Simpan foto untuk menyimpan, atau Batal memilih foto.';
    });
    $('photoInput').addEventListener('invalid', function () {
      this.setCustomValidity('Pilih foto profil terlebih dahulu.');
      this.setAttribute('aria-invalid', 'true'); $('photoMessage').textContent = 'Pilih foto profil terlebih dahulu.';
    });
    $('cancelPhotoBtn').addEventListener('click', function () {
      $('photoInput').value = ''; $('photoInput').setCustomValidity(''); clearPhotoSelection(); $('photoInput').removeAttribute('aria-invalid'); $('photoMessage').textContent = ''; $('photoInput').focus();
    });
    $('photoForm').addEventListener('submit', async function (event) {
      event.preventDefault(); var button = $('savePhotoBtn');
      if (button.disabled) return;
      var selectedPhoto = $('photoInput').files[0];
      if (!selectedPhoto || selectedPhoto.size > 2097152 || (selectedPhoto.type && !['image/jpeg', 'image/png', 'image/webp'].includes(selectedPhoto.type))) {
        $('photoMessage').textContent = 'Pilih foto JPG, PNG, atau WebP maksimal 2 MB.';
        $('photoInput').setAttribute('aria-invalid', 'true'); $('photoInput').focus(); return;
      }
      var uploadFailed = false;
      var photoData = new FormData($('photoForm'));
      button.disabled = true; $('photoInput').disabled = true; $('cancelPhotoBtn').disabled = true;
      $('photoForm').setAttribute('aria-busy', 'true'); $('photoMessage').textContent = 'Menyimpan foto...';
      try {
        var response = await fetch('foto-profil.php', { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-Token': Volunova.csrfToken() }, body: photoData });
        if (response.status === 401) { window.location.replace('volunova-login.html'); return; }
        var data;
        try { data = await response.json(); } catch (error) { throw new Error('Respons server tidak dapat dibaca. Silakan coba lagi.'); }
        if (!response.ok || !data.ok) throw new Error(data.message || 'Foto belum dapat disimpan.');
        photoUrl = data.photoUrl; $('photoInput').value = ''; clearPhotoSelection();
        $('photoMessage').textContent = data.message; $('photoInput').removeAttribute('aria-invalid');
        await Volunova.refreshAccountHeader();
      } catch (error) { uploadFailed = true; $('photoMessage').textContent = error.message || 'Tidak dapat terhubung ke server.'; $('photoInput').setAttribute('aria-invalid', 'true'); }
      finally {
        button.disabled = false; $('photoInput').disabled = false; $('cancelPhotoBtn').disabled = false; $('photoForm').removeAttribute('aria-busy');
        if (uploadFailed || !previewUrl) $('photoInput').focus();
      }
    });
    window.addEventListener('pagehide', clearPhotoSelection);

    // Muat data profil.
    fetch('profile.php', { credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401) window.location.replace('volunova-login.html'); return r.json(); })
      .then(function (d) {
        if (!d || !d.ok) { showNotice((d && d.message) || 'Gagal memuat profil.'); return; }
        state.account = d.account || {}; state.profile = d.profile || null; photoUrl = state.account.photoUrl || photoUrl; render();
      }, function () { showNotice('Tidak dapat terhubung ke server.'); });
  }
});
