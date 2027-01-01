/* Peningkatan bertahap untuk formulir GET pencarian dan filter pada semua peran. */
(function () {
  'use strict';

  if (!window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) return;
  document.querySelectorAll('form[data-search-overlay], form.activity-filters').forEach(enhance);

  function enhance(form, index) {
    if (form.method.toLowerCase() !== 'get' || form.searchOverlay) return;
    var search = form.closest('search');
    if (!search) return;
    var catalogue = form.classList.contains('activity-filters');
    var label = form.dataset.searchOverlay || 'Cari kegiatan';
    var prefix = catalogue ? 'activitySearch' : 'searchOverlay' + index;
    var dialogId = prefix + 'Dialog';
    var headingId = catalogue ? 'searchDialogTitle' : prefix + 'Title';

    var controls = document.createElement('div'); controls.className = 'activity-search-controls';
    var open = document.createElement('button'); open.type = 'button'; open.id = catalogue ? 'openActivitySearch' : prefix + 'Open';
    open.className = 'btn btn-green'; open.textContent = label;
    open.setAttribute('aria-haspopup', 'dialog'); open.setAttribute('aria-controls', dialogId);
    var summary = document.createElement('p'); summary.id = catalogue ? 'searchSummary' : prefix + 'Summary'; summary.className = 'filter-help';
    controls.append(open, summary);

    var dialog = document.createElement('dialog'); dialog.id = dialogId;
    dialog.className = 'activity-search-dialog'; dialog.setAttribute('closedby', 'any');
    dialog.setAttribute('aria-labelledby', headingId);
    var header = document.createElement('div'); header.className = 'activity-search-header';
    var title = document.createElement('h1'); title.id = headingId; title.textContent = label;
    var closeForm = document.createElement('form'); closeForm.method = 'dialog'; closeForm.setAttribute('aria-label', 'Tutup ' + label.toLowerCase());
    var close = document.createElement('button'); close.type = 'submit'; close.value = 'dismiss';
    close.className = 'btn btn-outline'; close.textContent = 'Tutup';
    closeForm.appendChild(close); header.append(title, closeForm); dialog.appendChild(header);

    search.before(controls); search.replaceWith(dialog); dialog.appendChild(search);
    form.classList.add('search-overlay-form');
    if (!form.hasAttribute('aria-labelledby') && !form.hasAttribute('aria-label')) form.setAttribute('aria-labelledby', headingId);
    if (catalogue) form.querySelector('[type="submit"]').textContent = 'Tampilkan hasil';
    var keyword = form.elements.q;
    if (keyword) {
      // Kolom pencarian bawaan memakai Escape untuk menghapus teks sebelum dialog dapat ditutup.
      // Pertahankan makna kolom pencarian dan petunjuk papan ketik sambil membiarkan dialog bawaan menangani Escape.
      keyword.type = 'text'; keyword.setAttribute('role', 'searchbox');
      keyword.setAttribute('inputmode', 'search'); keyword.setAttribute('autofocus', '');
    }
    var primary = keyword || form.querySelector('select') || form.querySelector('input:checked')
      || form.querySelector('input:not([type="hidden"]), button[type="submit"]');
    if (primary) primary.setAttribute('autofocus', '');

    function show() { if (!dialog.open) dialog.showModal(); }
    function hide() { if (dialog.open) dialog.close(); }
    function updateSummary() {
      var active = false;
      var query = new URLSearchParams(window.location.search);
      Array.from(form.elements).forEach(function (field) {
        if (!field.name || field.type === 'hidden' || field.type === 'submit') return;
        var value = query.get(field.name);
        var defaultValue = field.type === 'radio' || field.tagName === 'SELECT' ? 'all' : '';
        if (field.name === 'filter') defaultValue = form.dataset.searchDefaultFilter || 'all';
        if (value && value.trim() && value !== defaultValue) active = true;
      });
      summary.textContent = active ? 'Pencarian atau filter aktif. Buka ' + label + ' untuk mengubahnya.'
        : (catalogue ? 'Cari berdasarkan kata kunci, kategori, lokasi, atau tanggal.' : 'Buka ' + label + ' untuk mengatur pencarian atau filter.');
    }
    open.addEventListener('click', show);
    dialog.addEventListener('close', function () { dialog.returnValue = ''; });
    window.addEventListener('popstate', updateSummary);
    window.addEventListener('pageshow', updateSummary);
    form.searchOverlay = { show: show, hide: hide, isOpen: function () { return dialog.open; }, updateSummary: updateSummary };
    updateSummary();
    // Pesan kesalahan validasi GET tetap terlihat setelah server merender respons.
    var invalid = form.querySelector('[aria-invalid="true"]');
    if (invalid) { show(); invalid.focus(); }
  }
})();
