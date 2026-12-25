Volunova.init({
  active: 'home',
  onReady: function (user) {
    document.getElementById('userName').textContent = user.nama || '';
    document.getElementById('accountRole').textContent = 'Peran akun: ' + (user.role === 'organizer' ? 'Organizer' : 'Volunteer');
    document.getElementById('organizerWelcome').hidden = user.role !== 'organizer';
    if (user.role === 'organizer') { VolunovaOrganizerHome.init(); return; }
    if (user.role !== 'volunteer') return;

    document.body.classList.add('volunteer-home');
    ['volunteerSummary', 'volunteerActivities', 'volunteerTagline'].forEach(function (id) { document.getElementById(id).hidden = false; });
    document.getElementById('catalogueShortcut').hidden = true;
    document.getElementById('homeLead').textContent = 'Temukan kegiatan yang sesuai dengan waktumu, kenali Organizer, dan mulai berkontribusi bersama relawan lainnya.';

    var el = Volunova.el, list = document.getElementById('homeActivityList');
    var feedback = document.getElementById('homeActivityFeedback'), retry = document.getElementById('retryHomeActivities');
    var total = document.getElementById('homeActivityTotal'), sequence = 0;
    var form = document.getElementById('homeActivityFilters');
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var from = form.elements.tanggal_dari, to = form.elements.tanggal_sampai;
      if (from.value && to.value && from.value > to.value) {
        to.setCustomValidity('Tanggal sampai tidak boleh lebih awal dari tanggal dari.');
        document.getElementById('homeFilterMessage').textContent = 'Tanggal sampai tidak boleh lebih awal dari tanggal dari.';
        to.setAttribute('aria-invalid', 'true'); to.reportValidity(); return;
      }
      var query = new URLSearchParams();
      ['category', 'q', 'lokasi', 'tanggal_dari', 'tanggal_sampai'].forEach(function (field) {
        var value = form.elements[field].value.trim();
        if (value && !(field === 'category' && value === 'all')) query.set(field, value);
      });
      window.location.assign('volunova-kegiatan.html' + (query.size ? '?' + query : ''));
    });
    function clearDateError() {
      form.elements.tanggal_sampai.setCustomValidity(''); form.elements.tanggal_sampai.removeAttribute('aria-invalid');
      document.getElementById('homeFilterMessage').textContent = '';
    }
    form.addEventListener('input', clearDateError);
    form.addEventListener('reset', function () {
      clearDateError();
      if (form.searchOverlay) form.searchOverlay.hide();
    });

    function renderCard(activity) {
      var card = el('article', 'home-activity-card'), header = el('header');
      header.appendChild(el('span', 'home-category', activity.category_label));
      header.appendChild(el('h3', '', activity.judul));
      header.appendChild(el('p', 'home-organizer', 'Organizer: ' + activity.organizer));
      card.appendChild(header);
      var content = el('div', 'home-card-content');
      content.appendChild(el('p', '', activity.ringkas));
      var meta = el('dl', 'home-card-meta');
      [['Lokasi', activity.lokasi], ['Tanggal', activity.tanggal_label], ['Waktu', activity.waktu_label]].forEach(function (field) {
        var row = el('div'); row.appendChild(el('dt', '', field[0]));
        var value = el('dd', '', field[1]); row.appendChild(value); meta.appendChild(row);
      });
      content.appendChild(meta); card.appendChild(content);
      var footer = el('footer'), capacity = el('div', 'home-capacity');
      var used = activity.kuota_terpakai, quota = activity.kuota;
      var percent = Math.round(Math.min(100, Math.max(0, used / quota * 100)));
      var counts = el('div', 'home-capacity-text');
      counts.appendChild(el('strong', '', used + ' dari ' + quota + ' slot terpakai'));
      counts.appendChild(el('span', '', percent + '% kuota terisi')); capacity.appendChild(counts);
      var meter = el('meter'); meter.min = 0; meter.max = quota; meter.value = Math.min(used, quota);
      meter.setAttribute('aria-label', 'Kuota terpakai: ' + activity.judul); meter.textContent = used + ' dari ' + quota;
      capacity.appendChild(meter);
      capacity.appendChild(el('span', 'home-capacity-text', 'Sisa ' + activity.sisa_kuota + ' slot'));
      var status = activity.pendaftaran ? 'Pengajuan Anda: ' + Volunova.registrationLabel(activity.pendaftaran)
        : !activity.sisa_kuota ? 'Kuota penuh' : activity.pendaftaran_dibuka ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup';
      var badgeClass = activity.pendaftaran ? (activity.pendaftaran.status === 'pending' ? ' warn' : activity.pendaftaran.status === 'accepted' ? ' ok' : '') : activity.pendaftaran_dibuka ? ' ok' : '';
      capacity.appendChild(el('p', 'home-registration badge' + badgeClass, status));
      footer.appendChild(capacity);
      var detail = el('a', 'btn btn-green', 'Lihat detail');
      detail.href = 'volunova-kegiatan-detail.html?id=' + encodeURIComponent(activity.id);
      detail.setAttribute('aria-label', 'Lihat detail: ' + activity.judul); footer.appendChild(detail); card.appendChild(footer);
      var item = el('li'); item.appendChild(card); return item;
    }

    async function loadActivities() {
      var requestId = ++sequence, fromRetry = document.activeElement === retry;
      retry.hidden = true; retry.disabled = true; total.textContent = '—';
      feedback.textContent = 'Memuat kegiatan mendatang...'; list.replaceChildren(); list.setAttribute('aria-busy', 'true');
      try {
        var data = await Volunova.request('beranda-volunteer.php');
        if (requestId !== sequence) return;
        var fragment = document.createDocumentFragment();
        data.activities.forEach(function (activity) { fragment.appendChild(renderCard(activity)); });
        if (!data.activities.length) {
          var empty = el('li'), card = el('div', 'home-empty');
          card.appendChild(el('h3', '', 'Belum ada kegiatan mendatang'));
          card.appendChild(el('p', '', 'Kegiatan yang telah dipublikasikan dan belum dimulai akan muncul di sini. Anda tetap dapat menjelajahi katalog kegiatan.'));
          empty.appendChild(card); fragment.appendChild(empty);
        }
        list.replaceChildren(fragment); total.textContent = data.total;
        feedback.textContent = data.activities.length ? 'Menampilkan ' + data.activities.length + ' dari ' + data.total + ' kegiatan mendatang, diurutkan dari jadwal mulai terdekat.' : 'Belum ada kegiatan mendatang yang tersedia.';
        if (fromRetry && !(form.searchOverlay && form.searchOverlay.isOpen())) document.getElementById('homeActivitiesTitle').focus();
      } catch (error) {
        if (requestId !== sequence) return;
        feedback.textContent = error.message || 'Kegiatan belum dapat dimuat. Silakan coba lagi.';
        retry.hidden = false;
      } finally {
        if (requestId === sequence) { retry.disabled = false; list.removeAttribute('aria-busy'); }
      }
    }
    retry.addEventListener('click', loadActivities);
    window.addEventListener('pageshow', function (event) { if (event.persisted) loadActivities(); });
    loadActivities();
  }
});
