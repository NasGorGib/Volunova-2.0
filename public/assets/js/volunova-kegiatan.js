Volunova.init({
  active: 'activities',
  onReady: function () {
    var el = Volunova.el, list = document.getElementById('list');
    var feedback = document.getElementById('activityFeedback');
    var retry = document.getElementById('retryActivities');
    var form = document.getElementById('activityFilters');
    var overlay = form.searchOverlay;
    var fields = ['category', 'q', 'lokasi', 'tanggal_dari', 'tanggal_sampai'];
    var sequence = 0, pending;

    function clearError(field) {
      form.elements[field].removeAttribute('aria-invalid');
      form.elements[field].setCustomValidity('');
      document.getElementById(field + 'Error').hidden = true;
    }

    function queryFromLocation(restore) {
      var query = new URLSearchParams();
      var source = new URLSearchParams(window.location.search);
      source.forEach(function (value, key) {
        if (fields.some(function (field) { return key === field || key.startsWith(field + '['); })) query.append(key, value);
      });
      if (restore) fields.forEach(function (field) {
        var values = source.getAll(field);
        form.elements[field].value = values.length ? values[values.length - 1] : (field === 'category' ? 'all' : '');
        clearError(field);
      });
      return query;
    }

    function updateLocation(query) {
      var url = window.location.pathname + (query.toString() ? '?' + query : '');
      if (url !== window.location.pathname + window.location.search) window.history.pushState(null, '', url);
    }

    async function load(focusErrors) {
      var requestId = ++sequence;
      if (pending) pending.abort();
      pending = new AbortController();
      var fromRetry = document.activeElement === retry;
      retry.disabled = true;
      retry.hidden = true;
      list.replaceChildren();
      feedback.textContent = 'Memuat daftar kegiatan...';
      fields.forEach(clearError);
      list.setAttribute('aria-busy', 'true');
      try {
        var query = queryFromLocation(false);
        var data = await Volunova.request('kegiatan.php' + (query.toString() ? '?' + query : ''), { signal: pending.signal });
        if (requestId !== sequence) return;
        var fragment = document.createDocumentFragment();
        data.activities.forEach(function (activity) {
          var card = el('article', 'card');
          card.appendChild(el('h2', '', activity.judul));
          var chips = el('div', 'chips');
          ['Kategori: ' + (activity.category_label || 'Belum dikategorikan'), 'Tanggal: ' + activity.tanggal_label, 'Lokasi: ' + activity.lokasi, 'Organizer: ' + activity.organizer,
            'Kuota tersedia: ' + activity.sisa_kuota + ' dari ' + activity.kuota].forEach(function (text) {
            chips.appendChild(el('span', 'chip', text));
          });
          if (activity.pendaftaran) {
            var badgeClass = activity.pendaftaran.status === 'accepted' ? 'ok' : activity.pendaftaran.status === 'pending' ? 'warn' : '';
            chips.appendChild(el('span', 'badge ' + badgeClass, 'Pengajuan: ' + Volunova.registrationLabel(activity.pendaftaran)));
          } else if (!activity.pendaftaran_dibuka) {
            chips.appendChild(el('span', 'badge', activity.sisa_kuota === 0 ? 'Kuota penuh' : 'Pendaftaran ditutup'));
          }
          card.appendChild(chips);
          card.appendChild(el('p', '', activity.ringkas));
          var link = el('a', 'btn btn-green', 'Detail kegiatan');
          link.setAttribute('aria-label', 'Detail kegiatan: ' + activity.judul);
          link.href = 'volunova-kegiatan-detail.html?id=' + encodeURIComponent(activity.id);
          card.appendChild(link);
          var item = el('li'); item.appendChild(card); fragment.appendChild(item);
        });
        list.replaceChildren(fragment);
        var filtered = fields.some(function (field) { var value = (data.filters ? data.filters[field] : query.get(field)) || ''; return value.trim() !== '' && !(field === 'category' && value === 'all'); });
        feedback.textContent = data.activities.length ? data.activities.length + ' kegiatan ditampilkan' + (filtered ? ' sesuai pencarian dan filter.' : '.')
          : filtered ? 'Kegiatan tidak ditemukan. Ubah kata kunci atau filter, lalu cari kembali.' : 'Kegiatan belum tersedia.';
        retry.hidden = true;
        if (fromRetry && !(overlay && overlay.isOpen())) document.getElementById('resultsHeading').focus();
      } catch (error) {
        if (requestId !== sequence) return;
        feedback.textContent = error.message || 'Tidak dapat terhubung ke server. Silakan coba lagi.';
        var errors = error.data && error.data.errors;
        if (errors) {
          fields.forEach(function (field) {
            if (!errors[field]) return;
            form.elements[field].setAttribute('aria-invalid', 'true');
            var message = document.getElementById(field + 'Error');
            message.textContent = errors[field]; message.hidden = false;
          });
          if (overlay) overlay.show();
          if (focusErrors) {
            var invalid = form.querySelector('[aria-invalid="true"]');
            if (invalid) invalid.focus();
          } else if (overlay) {
            var firstError = form.querySelector('[aria-invalid="true"]');
            if (firstError) firstError.focus();
          }
        } else retry.hidden = false;
      } finally {
        if (requestId === sequence) {
          retry.disabled = false;
          list.removeAttribute('aria-busy');
        }
      }
    }
    fields.forEach(function (field) {
      form.elements[field].addEventListener('input', function () {
        clearError(field);
        if (field === 'tanggal_dari' || field === 'tanggal_sampai') {
          clearError('tanggal_dari'); clearError('tanggal_sampai');
        }
      });
    });
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var from = form.elements.tanggal_dari, to = form.elements.tanggal_sampai;
      if (from.value && to.value && from.value > to.value) {
        to.setCustomValidity('Tanggal sampai tidak boleh lebih awal dari tanggal dari.');
        to.setAttribute('aria-invalid', 'true'); to.reportValidity(); return;
      }
      var query = new URLSearchParams();
      fields.forEach(function (field) {
        var value = form.elements[field].value.trim();
        if (value && !(field === 'category' && value === 'all')) query.set(field, value);
      });
      updateLocation(query);
      if (overlay) { overlay.updateSummary(); overlay.hide(); document.getElementById('resultsHeading').focus(); }
      load(true);
    });
    document.getElementById('resetFilters').addEventListener('click', function () {
      fields.forEach(function (field) { form.elements[field].value = field === 'category' ? 'all' : ''; clearError(field); });
      updateLocation(new URLSearchParams());
      if (overlay) { overlay.updateSummary(); overlay.hide(); document.getElementById('resultsHeading').focus(); }
      load(false);
    });
    retry.addEventListener('click', function () { load(true); });
    window.addEventListener('popstate', function () { queryFromLocation(true); load(false); });
    window.addEventListener('pageshow', function (event) { if (event.persisted) { queryFromLocation(true); load(false); } });
    queryFromLocation(true); load(false);
  }
});
