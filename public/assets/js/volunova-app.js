/* VOLUNOVA - skrip bersama untuk halaman setelah login */
(function () {
  'use strict';

  var sessionToken = '';
  var accountRole = null;

  async function request(url, options) {
    options = options || {};
    var headers = Object.assign({}, options.headers);
    if (options.method === 'POST') headers['X-CSRF-Token'] = sessionToken;
    var response;
    try { response = await fetch(url, Object.assign({ credentials: 'same-origin' }, options, { headers: headers })); }
    catch (networkError) { throw new Error('Tidak dapat terhubung ke server. Silakan coba lagi.'); }
    if (response.status === 401) goLogin();
    var data;
    try { data = await response.json(); }
    catch (error) { throw new Error('Respons server tidak dapat dibaca. Silakan coba lagi.'); }
    if (!response.ok || !data || data.ok !== true) {
      var failure = new Error((data && data.message) || 'Permintaan gagal. Silakan coba lagi.');
      if (data && data.code === 'ROLE_REQUIRED') window.location.replace('peran.php');
      failure.code = data && data.code; failure.data = data; failure.status = response.status;
      throw failure;
    }
    return data;
  }

  function registrationLabel(registration) {
    return { pending: 'Menunggu verifikasi', accepted: 'Diterima', rejected: 'Ditolak' }[registration.status] || 'Status belum diketahui';
  }

  // ---- Ikon ----
  var SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
  var ICON = {
    profile: SVG + '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>',
    history: SVG + '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    activities: SVG + '<path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg>',
    logout: SVG + '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>'
  };

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  // ---- Toast ----
  var toastTimer;
  var toastFrame;
  function createToast() {
    var t = document.getElementById('toast');
    if (!t) {
      t = el('div', 'toast'); t.id = 'toast';
      t.setAttribute('role', 'status'); t.setAttribute('aria-atomic', 'true');
      document.body.appendChild(t);
    }
    return t;
  }
  function toast(msg) {
    var t = createToast();
    t.textContent = '';
    cancelAnimationFrame(toastFrame);
    toastFrame = requestAnimationFrame(function () { t.textContent = msg; t.classList.add('show'); });
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.remove('show'); }, 5000);
  }

  // ---- Sidebar ----
  function initSidebar(nav) {
    if (!nav.dataset.soonReady) {
      nav.dataset.soonReady = 'true';
      nav.addEventListener('click', function (e) {
        var soon = e.target.closest('[data-soon]');
        if (soon) { e.preventDefault(); toast('Halaman ' + soon.getAttribute('data-soon') + ' akan segera tersedia.'); }
      });
    }
    nav.querySelectorAll('[data-nav-group]').forEach(function (group) {
      if (group.dataset.ready) return;
      group.dataset.ready = 'true';
      var trigger = group.querySelector('[data-nav-toggle]');
      var submenu = group.querySelector('.nav-submenu');
      var fallback = group.querySelector('[data-nav-static]');
      if (fallback) fallback.remove();
      function setExpanded(expanded) {
        trigger.setAttribute('aria-expanded', String(expanded));
        submenu.hidden = !expanded;
        group.classList.toggle('is-open', expanded);
      }
      setExpanded(false);
      trigger.hidden = false;
      trigger.addEventListener('click', function () {
        setExpanded(trigger.getAttribute('aria-expanded') !== 'true');
      });
    });
  }

  function renderSidebar(active) {
    var nav = el('nav', 'sidebar');
    nav.setAttribute('aria-label', 'Menu utama');
    var html =
      '<a class="logo-btn' + (active === 'home' ? ' active' : '') + '" href="volunova-home.html" aria-label="Beranda"' + (active === 'home' ? ' aria-current="page"' : '') + '>' +
      '<svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="18" fill="#fff"/>' +
      '<path d="M10 12l8 14 8-14" fill="none" stroke="#1f8a4c" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>';
    var items = [['profile', 'Profil', 'volunova-profile.html']];
    if (accountRole === 'volunteer') items.push(['history', 'Riwayat', 'riwayat-kegiatan.php']);
    if (accountRole === 'volunteer') { ICON.recommendations = ICON.activities; items.push(['recommendations', 'Rekomendasi', 'rekomendasi-kegiatan.php']); }
    if (accountRole === 'organizer') items.push(['activities', 'Kegiatan Saya']);
    items.forEach(function (it) {
      if (it[0] === 'activities') {
        html += '<div class="nav-group" data-nav-group>' +
          '<button type="button" class="nav-item nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="organizer-submenu">' +
          ICON.activities + '<span>Kegiatan Saya <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m2 4 4 4 4-4"/></svg></span></button>' +
          '<ul class="nav-submenu" id="organizer-submenu" hidden><li><a class="nav-subitem" href="tambah-kegiatan.php">Tambah Kegiatan</a></li></ul></div>';
        return;
      }
      var tag = it[2] ? 'a' : 'button';
      var target = it[2] ? 'href="' + it[2] + '"' : 'type="button" data-soon="' + it[1] + '"';
      html += '<' + tag + ' class="nav-item' + (active === it[0] ? ' active' : '') + '" ' + target + (active === it[0] ? ' aria-current="page"' : '') + '>' + ICON[it[0]] + '<span>' + it[1] + '</span></' + tag + '>';
    });
    html += '<span class="spacer"></span>' +
      '<form class="sidebar-logout" action="logout.php" method="post" aria-label="Keluar akun">' +
      '<input type="hidden" name="csrf_token">' +
      '<button type="submit" class="nav-item" id="logoutBtn">' + ICON.logout + '<span>Keluar</span></button></form>';
    nav.innerHTML = html; // isi statis, tanpa data pengguna
    nav.querySelector('.sidebar-logout input[name="csrf_token"]').value = sessionToken;
    document.body.insertBefore(nav, document.querySelector('main'));
    initSidebar(nav);

  }

  // ---- Penjaga akses + inisialisasi halaman ----
  function goLogin() { window.location.replace('volunova-login.html'); }

  function init(opts) {
    opts = opts || {};
    createToast();
    var loading = el('p', 'page-loading', 'Memuat halaman...');
    loading.setAttribute('role', 'status');
    document.body.insertBefore(loading, document.querySelector('main'));
    function loadSession() {
      loading.textContent = 'Memuat halaman...';
      fetch('check_session.php', { credentials: 'same-origin' })
      .then(function (r) {
        if (r.status === 401) return { loggedIn: false };
        if (!r.ok) throw new Error('Session unavailable');
        return r.json();
      })
      .then(function (d) {
        if (!d || !d.loggedIn) { goLogin(); return; }
        if (d.role === 'admin') { window.location.replace('admin.php'); return; }
        if (!['volunteer', 'organizer'].includes(d.role)) { window.location.replace('peran.php'); return; }
        sessionToken = d.csrfToken || '';
        accountRole = d.role;
        renderSidebar(opts.active);
        loading.remove();
        document.body.classList.remove('pending');
        if (opts.onReady) opts.onReady(d);
      }, function () {
        loading.textContent = 'Data akun belum dapat dimuat. ';
        var retry = el('button', 'btn btn-outline', 'Coba lagi'); retry.type = 'button';
        retry.addEventListener('click', loadSession); loading.appendChild(retry);
      });
    }
    loadSession();
  }

  window.Volunova = { init: init, el: el, request: request, role: function () { return accountRole; }, csrfToken: function () { return sessionToken; }, registrationLabel: registrationLabel, toast: toast };
  // Server-rendered account pages initialize navigation without another session fetch.
  document.querySelectorAll('.sidebar').forEach(initSidebar);
})();
