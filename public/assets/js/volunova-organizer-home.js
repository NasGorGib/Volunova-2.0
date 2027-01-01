(function () {
  'use strict';
  window.VolunovaOrganizerHome = { init: function () {
    var el = Volunova.el, get = function (id) { return document.getElementById(id); };
    document.body.classList.add('organizer-home');
    get('homeWelcomeText').textContent = 'Kelola kegiatan relawan Anda.'; get('userName').hidden = true;
    get('homeEyebrow').textContent = 'Ruang Organizer';
    get('homeLead').textContent = 'Buat kegiatan, ajukan publikasi, dan kelola pendaftar dalam satu tempat.';
    get('catalogueShortcut').hidden = true; get('organizerActivities').hidden = false;
    var list = get('organizerActivityList'), feedback = get('organizerActivityFeedback'), total = get('organizerActivityTotal');
    var retry = get('retryOrganizerActivities'), filters = get('organizerFilters'), sequence = 0, pending;
    var labels = { all: 'Semua', draft: 'Draft', pending: 'Menunggu Admin', approved: 'Disetujui', rejected: 'Ditolak' };
    function showFilter() {
      var values = new URLSearchParams(location.search).getAll('filter');
      var selected = values.length ? values[values.length - 1] : 'all';
      filters.querySelectorAll('button').forEach(function (button) { button.setAttribute('aria-pressed', String(button.value === selected)); });
    }
    filters.addEventListener('submit', function (event) {
      event.preventDefault();
      var selected = event.submitter ? event.submitter.value : 'all';
      var url = location.pathname + (selected === 'all' ? '' : '?filter=' + encodeURIComponent(selected));
      if (url !== location.pathname + location.search) history.pushState(null, '', url);
      load();
    });
    function card(activity) {
      var item = el('li'), article = el('article', 'home-activity-card organizer-activity-card'), header = el('header');
      var badges = el('div', 'chips');
      badges.appendChild(el('span', 'home-category', activity.category_label));
      badges.appendChild(el('span', 'badge' + (activity.publication_status === 'pending' ? ' warn' : activity.publication_status === 'approved' ? ' ok' : ''), labels[activity.publication_status]));
      badges.appendChild(el('span', 'badge', activity.jadwal_label)); header.appendChild(badges);
      header.appendChild(el('h3', '', activity.judul)); article.appendChild(header);
      var content = el('div', 'home-card-content'); content.appendChild(el('p', '', activity.ringkas));
      var metadata = el('dl', 'home-card-meta');
      [['Lokasi', activity.lokasi], ['Tanggal', activity.tanggal_label], ['Waktu', activity.waktu_label],
        ['Menunggu verifikasi', String(activity.pengajuan_menunggu)]].forEach(function (field) {
        var row = el('div'); row.appendChild(el('dt', '', field[0])); row.appendChild(el('dd', '', field[1])); metadata.appendChild(row);
      });
      content.appendChild(metadata); article.appendChild(content);
      var footer = el('footer'), capacity = el('div', 'home-capacity');
      var accepted = activity.peserta_diterima, quota = activity.kuota;
      var counts = el('div', 'home-capacity-text');
      counts.appendChild(el('strong', '', 'Peserta diterima: ' + accepted + ' dari ' + quota));
      var meter = el('meter');
      meter.max = Math.max(quota, 1);
      meter.value = Math.min(accepted, quota);
      meter.setAttribute('aria-label', 'Peserta diterima dari kuota: ' + activity.judul);
      meter.textContent = accepted + ' dari ' + quota;
      counts.appendChild(el('span', '', Math.round(meter.value / meter.max * 100) + '%'));
      capacity.appendChild(counts);
      capacity.appendChild(meter);
      footer.appendChild(capacity);
      var link = el('a', 'btn btn-outline', 'Detail');
      link.href = 'kegiatan-saya.php?id=' + encodeURIComponent(activity.id); link.setAttribute('aria-label', 'Detail: ' + activity.judul);
      footer.appendChild(link); article.appendChild(footer); item.appendChild(article); return item;
    }
    async function load() {
      var requestId = ++sequence, fromRetry = document.activeElement === retry;
      if (pending) pending.abort(); pending = new AbortController(); showFilter();
      list.replaceChildren(); list.setAttribute('aria-busy', 'true'); total.textContent = '—';
      feedback.textContent = 'Memuat kegiatan Anda...'; retry.hidden = true; retry.disabled = true; get('resetOrganizerFilter').hidden = true;
      try {
        var data = await Volunova.request('beranda-organizer.php' + location.search, { signal: pending.signal });
        if (requestId !== sequence) return;
        var fragment = document.createDocumentFragment(); data.activities.forEach(function (activity) { fragment.appendChild(card(activity)); });
        if (!data.activities.length) {
          var empty = el('li', 'home-empty');
          empty.appendChild(el('h3', '', data.stats.all === 0 ? 'Anda belum membuat kegiatan' : 'Tidak ada kegiatan pada status ini'));
          empty.appendChild(el('p', '', data.stats.all === 0 ? 'Mulai dengan menambahkan kegiatan pertama Anda sebagai draft.' : 'Pilih status publikasi lain untuk melihat kegiatan Anda.'));
          fragment.appendChild(empty);
        }
        list.replaceChildren(fragment); total.textContent = data.stats.all;
        feedback.textContent = 'Menampilkan ' + data.activities.length + ' dari ' + data.total + ' kegiatan pada filter ' + labels[data.filter] + ', diurutkan dari yang terbaru dibuat.';
        if (fromRetry) get('organizerActivitiesTitle').focus();
      } catch (error) {
        if (requestId !== sequence) return;
        feedback.textContent = error.message || 'Kegiatan Anda belum dapat dimuat. Silakan coba lagi.';
        if (error.status === 422) get('resetOrganizerFilter').hidden = false; else retry.hidden = false;
      } finally {
        if (requestId === sequence) { retry.disabled = false; list.removeAttribute('aria-busy'); }
      }
    }
    retry.addEventListener('click', load); window.addEventListener('popstate', load);
    window.addEventListener('pageshow', function (event) { if (event.persisted) load(); }); load();
  } };
})();
