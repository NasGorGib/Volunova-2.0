Volunova.init({
  active: 'activities',
  onReady: function () {
    var el = Volunova.el, box = document.getElementById('detail');
    var heading = document.getElementById('main-content');
    var feedback = document.getElementById('detailFeedback');
    var retry = document.getElementById('retryActivity');
    var id = new URLSearchParams(window.location.search).get('id');
    var activity;

    function render() {
      box.replaceChildren();
      heading.textContent = activity.judul;
      document.title = activity.judul + ' | VOLUNOVA';
      var card = el('section', 'card detail');
      card.appendChild(el('h2', '', 'Informasi kegiatan'));
      var info = el('dl', 'info');
      var quotaValue;
      [['Kategori', activity.category_label || 'Belum dikategorikan'], ['Status kegiatan', { draft: 'Draft', active: 'Aktif', completed: 'Selesai' }[activity.status]], ['Tanggal', activity.tanggal_label], ['Waktu', activity.waktu_label], ['Lokasi', activity.lokasi],
        ['Kuota tersedia', activity.sisa_kuota + ' dari ' + activity.kuota + ' peserta'],
        ['Organizer', activity.organizer], ['Batas pendaftaran', activity.batas_pendaftaran_label]].forEach(function (row) {
        info.appendChild(el('dt', '', row[0]));
        var value = el('dd', '', row[1]);
        if (row[0] === 'Kuota tersedia') quotaValue = value;
        info.appendChild(value);
      });
      card.appendChild(info);
      card.appendChild(el('h2', '', 'Deskripsi'));
      activity.deskripsi.split(/\n\s*\n/).forEach(function (paragraph) { card.appendChild(el('p', '', paragraph)); });
      box.appendChild(card);

      var panel = el('section', 'card registration-panel');
      var title = el('h2', '', 'Pendaftaran kegiatan'); title.id = 'registrationTitle'; panel.appendChild(title);
      var status = el('p', 'registration-status'); status.id = 'registrationStatus';
      status.setAttribute('role', 'status'); status.setAttribute('aria-atomic', 'true'); panel.appendChild(status);
      var help = el('p', '', 'Saat pengajuan dikirim, satu tempat dicadangkan untuk Anda. Pengajuan tetap menunggu verifikasi Organizer.');
      help.id = 'registrationHelp'; panel.appendChild(help);
      var rejection = el('p', 'preserve-lines'); rejection.hidden = true; panel.appendChild(rejection);
      var attendance = el('p'); attendance.id = 'attendanceStatus'; attendance.hidden = true; panel.appendChild(attendance);
      if (Volunova.role() === 'organizer') {
        help.textContent = 'Pendaftaran kegiatan hanya tersedia untuk akun Volunteer. Peran akun Anda adalah Organizer.';
        if (activity.pendaftaran) status.textContent = 'Pengajuan sebelumnya: ' + Volunova.registrationLabel(activity.pendaftaran) + '.';
        box.appendChild(panel);
        var organizerBack = el('a', 'btn btn-outline', 'Kembali ke Daftar Kegiatan'); organizerBack.href = 'volunova-kegiatan.html'; box.appendChild(organizerBack);
        return;
      }
      var form = el('form'); form.id = 'registrationForm'; form.method = 'post'; form.action = 'daftar_kegiatan.php';
      form.setAttribute('aria-labelledby', title.id); form.setAttribute('aria-describedby', help.id);
      var activityInput = el('input'); activityInput.type = 'hidden'; activityInput.name = 'activity_id'; activityInput.value = activity.id; form.appendChild(activityInput);
      var tokenInput = el('input'); tokenInput.type = 'hidden'; tokenInput.name = 'csrf_token'; tokenInput.value = Volunova.csrfToken(); form.appendChild(tokenInput);
      var submit = el('button', 'btn btn-green', 'Daftar Kegiatan Ini'); submit.type = 'submit';
      form.appendChild(submit);
      var progress = el('progress'); progress.hidden = true; progress.setAttribute('aria-label', 'Mengirim pengajuan pendaftaran'); form.appendChild(progress);
      panel.appendChild(form);
      var errorBox = el('div', 'alert registration-error'); errorBox.id = 'registrationError';
      errorBox.tabIndex = -1;
      errorBox.setAttribute('role', 'alert'); errorBox.hidden = true; panel.appendChild(errorBox);
      var profile = el('a', 'profile-link', 'Lihat atau lengkapi profil'); profile.href = 'volunova-profile.html'; panel.appendChild(profile);
      box.appendChild(panel);
      var back = el('a', 'btn btn-outline', 'Kembali ke Daftar Kegiatan'); back.href = 'volunova-kegiatan.html'; box.appendChild(back);

      function updateStatus() {
        var acceptedRegistration = activity.pendaftaran && activity.pendaftaran.status === 'accepted';
        attendance.hidden = !acceptedRegistration;
        attendance.textContent = acceptedRegistration ? 'Kehadiran: ' + ({ present: 'Hadir', absent: 'Tidak hadir', unmarked: 'Belum dicatat' }[activity.pendaftaran.attendance_status] || 'Belum dicatat') + '.' : '';
        var reason = activity.pendaftaran && activity.pendaftaran.status === 'rejected' && activity.pendaftaran.rejection_reason;
        rejection.textContent = reason ? 'Alasan penolakan: ' + reason : ''; rejection.hidden = !reason;
        quotaValue.textContent = activity.sisa_kuota + ' dari ' + activity.kuota + ' peserta';
        submit.disabled = false;
        if (activity.pendaftaran) {
          status.textContent = 'Status pengajuan: ' + Volunova.registrationLabel(activity.pendaftaran) + '.';
          submit.textContent = { pending: 'Pengajuan sudah dikirim', accepted: 'Pengajuan diterima', rejected: 'Pengajuan ditolak' }[activity.pendaftaran.status] || 'Pengajuan sudah dikirim';
          submit.setAttribute('aria-disabled', 'true');
        } else if (!activity.pendaftaran_dibuka) {
          status.textContent = activity.sisa_kuota === 0 ? 'Kuota kegiatan sudah penuh.' : 'Pendaftaran kegiatan ini sudah ditutup.';
          submit.textContent = 'Pendaftaran tidak tersedia'; submit.setAttribute('aria-disabled', 'true');
        } else {
          status.textContent = 'Anda belum mengajukan pendaftaran pada kegiatan ini.';
          submit.textContent = 'Daftar Kegiatan Ini'; submit.removeAttribute('aria-disabled');
        }
      }

      form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (submit.disabled || submit.getAttribute('aria-disabled') === 'true') return;
        var hadFocus = form.contains(document.activeElement);
        errorBox.hidden = true; errorBox.replaceChildren();
        submit.disabled = true; submit.textContent = 'Mengirim...'; progress.hidden = false; form.setAttribute('aria-busy', 'true');
        try {
          var data = await Volunova.request('daftar_kegiatan.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ activity_id: activity.id })
          });
          if (data.activity) activity = data.activity;
          else activity.pendaftaran = data.registration;
          updateStatus();
          status.textContent = data.message || 'Pengajuan pendaftaran berhasil dikirim. Menunggu verifikasi Organizer.';
        } catch (error) {
          if (error.data && error.data.activity) activity = error.data.activity;
          if (error.code === 'ALREADY_REGISTERED' && !activity.pendaftaran) {
            try { activity = (await Volunova.request('kegiatan.php?id=' + encodeURIComponent(activity.id))).activity; }
            catch (refreshError) { /* Pesan kesalahan di bawah tetap menyediakan cara untuk mencoba lagi. */ }
          }
          updateStatus();
          errorBox.appendChild(el('p', '', error.message || 'Tidak dapat terhubung ke server. Muat ulang halaman untuk memeriksa status pengajuan.'));
          if (error.code === 'PROFILE_INCOMPLETE') {
            var complete = el('a', '', 'Lengkapi profil sekarang'); complete.href = 'volunova-profile.html'; errorBox.appendChild(complete);
          } else {
            var reload = el('a', '', 'Muat ulang halaman untuk memeriksa status pengajuan'); reload.href = window.location.href; errorBox.appendChild(reload);
          }
          errorBox.hidden = false;
          errorBox.focus();
        } finally {
          form.removeAttribute('aria-busy'); progress.hidden = true; submit.disabled = false;
          if (hadFocus && errorBox.hidden) submit.focus();
        }
      });
      updateStatus();
    }

    async function load() {
      var fromRetry = document.activeElement === retry;
      retry.disabled = true;
      try {
        var data = await Volunova.request('kegiatan.php?id=' + encodeURIComponent(id || ''));
        activity = data.activity;
        render(); feedback.textContent = ''; retry.hidden = true;
        if (fromRetry) heading.focus();
      } catch (error) {
        box.replaceChildren();
        heading.textContent = error.status === 404 || error.code === 'INVALID_ACTIVITY' ? 'Kegiatan tidak ditemukan' : 'Detail kegiatan belum dapat dimuat';
        feedback.textContent = error.message || 'Tidak dapat terhubung ke server. Silakan coba lagi.';
        retry.hidden = error.status === 404 || error.code === 'INVALID_ACTIVITY';
        var back = el('a', 'btn btn-outline', 'Kembali ke Daftar Kegiatan'); back.href = 'volunova-kegiatan.html'; box.appendChild(back);
      } finally { retry.disabled = false; }
    }
    retry.addEventListener('click', load);
    window.addEventListener('pageshow', function (event) { if (event.persisted) load(); });
    load();
  }
});
