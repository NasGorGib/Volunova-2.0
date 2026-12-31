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
    profile: SVG + '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/></svg>',
    history: SVG + '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    activities: SVG + '<path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg>',
    notifications: SVG + '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>',
    logout: SVG + '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>'
  };

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  // ---- Notifikasi singkat ----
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

  // ---- Bilah samping ----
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
    nav.setAttribute('aria-label', accountRole === 'admin' ? 'Menu Admin' : 'Menu utama');
    var html =
      '<a class="logo-btn' + (active === 'home' ? ' active' : '') + '" href="' + (accountRole === 'admin' ? 'admin.php' : 'volunova-home.html') + '"' + (active === 'home' ? ' aria-current="page"' : '') + '>' +
      '<svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="18" fill="#fff"/>' +
      '<path d="M10 12l8 14 8-14" fill="none" stroke="#1f8a4c" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Beranda</span></a>';
    var items = [['profile', 'Profil', 'volunova-profile.html']];
    if (accountRole === 'admin') {
      ICON.publication = ICON.activities; ICON.users = ICON.profile;
      ICON.monitoring = SVG + '<path d="M3 3v18h18M7 16v-4M12 16V7M17 16v-7"/></svg>';
      items = [['profile', 'Profil', 'volunova-profile.html'],
        ['publication', 'Publikasi', 'admin.php?filter=pending'], ['users', 'Pengguna', 'admin-pengguna.php'], ['monitoring', 'Monitoring', 'admin-monitoring.php']];
    }
    if (accountRole === 'volunteer') items.push(['activities', 'Kegiatan', 'volunova-kegiatan.html'], ['history', 'Riwayat', 'riwayat-kegiatan.php']);
    if (accountRole === 'organizer') items.push(['activities', 'Kegiatan']);
    items.forEach(function (it) {
      if (it[0] === 'activities' && accountRole === 'organizer') {
        html += '<div class="nav-group" data-nav-group>' +
          '<button type="button" class="nav-item nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="organizer-submenu">' +
          ICON.activities + '<span>Kegiatan <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m2 4 4 4 4-4"/></svg></span></button>' +
          '<ul class="nav-submenu" id="organizer-submenu" hidden><li><a class="nav-subitem" href="tambah-kegiatan.php">Tambah Kegiatan</a></li>' +
          '<li><a class="nav-subitem" href="kegiatan-saya.php">Kegiatan Saya</a></li>' +
          '<li><a class="nav-subitem" href="volunova-kegiatan.html"' + (window.location.pathname.endsWith('/volunova-kegiatan.html') ? ' aria-current="page"' : '') + '>Daftar kegiatan</a></li></ul></div>';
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

  function renderAccountHeader(session) {
    var display = session.display || { username: session.nama || '', roleLabel: { volunteer: 'Volunteer', organizer: 'Organizer', admin: 'Admin' }[session.role] || 'Belum memilih peran', unreadCount: null };
    var header = document.querySelector('[data-account-header]');
    var existingHeader = !!header;
    if (!header) {
      header = el('header', 'account-header'); header.dataset.accountHeader = '';
      var identity = el('div', 'current-account');
      var avatar = el('span', 'account-avatar'); avatar.setAttribute('aria-hidden', 'true'); identity.appendChild(avatar);
      var info = el('div', 'account-identity'); info.appendChild(el('strong', 'account-username')); info.appendChild(el('span', 'account-role'));
      identity.appendChild(info); header.appendChild(identity);
      document.body.insertBefore(header, document.querySelector('main'));
    }
    // Pertahankan tautan yang sama di halaman PHP dan JavaScript saat dimuat ulang, termasuk saat versi tersimpan hanya memuat identitas akun.
    var link = header.querySelector('.notification-link');
    if (!link) {
      link = el('a', 'notification-link'); link.href = 'notifikasi.php';
      link.setAttribute('aria-label', 'Notifikasi, jumlah belum dapat dimuat');
      var icon = el('span', 'notification-icon'); icon.setAttribute('aria-hidden', 'true'); icon.innerHTML = ICON.notifications;
      var badge = el('span', 'notification-badge'); badge.hidden = true; icon.appendChild(badge);
      link.appendChild(icon); link.appendChild(el('span', '', 'Notifikasi')); header.prepend(link);
    }
    if (window.location.pathname.split('/').pop() === 'notifikasi.php') link.setAttribute('aria-current', 'page');
    else link.removeAttribute('aria-current');
    if (existingHeader && display.unavailable) return;
    var countKnown = Number.isInteger(display.unreadCount) && display.unreadCount >= 0;
    var count = countKnown ? display.unreadCount : 0;
    link.setAttribute('aria-label', countKnown ? 'Notifikasi, ' + count + ' belum dibaca' : 'Notifikasi, jumlah belum dapat dimuat');
    var counter = link.querySelector('.notification-badge'); counter.textContent = countKnown && count > 0 ? String(count) : ''; counter.hidden = !countKnown || count === 0;
    header.querySelector('.account-username').textContent = display.username;
    header.querySelector('.account-role').textContent = display.roleLabel;
    var avatar = header.querySelector('.account-avatar');
    if (display.photoUrl && /^foto-profil\.php\?v=\d+$/.test(display.photoUrl)) {
      var currentPhoto = avatar.querySelector('img');
      if (!currentPhoto || currentPhoto.getAttribute('src') !== display.photoUrl) {
        var photo = el('img'); photo.src = display.photoUrl; photo.alt = ''; photo.width = 44; photo.height = 44; avatar.replaceChildren(photo);
      }
    } else avatar.textContent = Array.from(display.username || '?')[0].toUpperCase();
  }

  var accountRefreshSequence = 0;
  async function refreshAccountHeader() {
    if (document.hidden) return;
    var refreshSequence = ++accountRefreshSequence;
    try {
      var response = await fetch('check_session.php', { credentials: 'same-origin', cache: 'no-store' });
      if (refreshSequence !== accountRefreshSequence) return;
      if (response.status === 401) { goLogin(); return; }
      if (!response.ok) return;
      var session = await response.json();
      if (refreshSequence !== accountRefreshSequence) return;
      if (!session.loggedIn) { goLogin(); return; }
      var currentName = document.querySelector('[data-account-header] .account-username');
      if (currentName && currentName.textContent !== session.nama) { window.location.reload(); return; }
      sessionToken = session.csrfToken || sessionToken;
      renderAccountHeader(session);
    } catch (error) { /* Pertahankan identitas dan jumlah notifikasi terakhir yang berhasil dimuat jika koneksi gagal. */ }
  }
  var accountUpdatesStarted = false;
  function startAccountUpdates() {
    if (accountUpdatesStarted) return;
    accountUpdatesStarted = true;
    window.addEventListener('focus', refreshAccountHeader);
    window.addEventListener('pageshow', function (event) { if (event.persisted) refreshAccountHeader(); });
    document.addEventListener('visibilitychange', refreshAccountHeader);
    setInterval(refreshAccountHeader, 30000);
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
        if (d.role === 'admin' && !opts.allowAdmin) { window.location.replace('admin.php'); return; }
        if (!['volunteer', 'organizer', 'admin'].includes(d.role)) { window.location.replace('peran.php'); return; }
        sessionToken = d.csrfToken || '';
        accountRole = d.role;
        renderSidebar(opts.active);
        renderAccountHeader(d); startAccountUpdates();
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

  window.Volunova = { init: init, el: el, request: request, role: function () { return accountRole; }, csrfToken: function () { return sessionToken; }, registrationLabel: registrationLabel, toast: toast, refreshAccountHeader: refreshAccountHeader };
  // Halaman akun yang dirender server menyiapkan navigasi tanpa permintaan sesi tambahan.
  document.querySelectorAll('.sidebar').forEach(initSidebar);
  if (document.querySelector('[data-account-header]')) startAccountUpdates();
})();
