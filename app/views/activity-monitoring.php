<?php
$activity = $result['activity'] ?? null;
$filters = $result['filters'] ?? ['q'=>'','organizer'=>'','tanggal_dari'=>'','tanggal_sampai'=>'','publication_status'=>'all','status'=>'all'];
$publicationLabels = ['all'=>'Semua publikasi','draft'=>'Belum diajukan','pending'=>'Menunggu Admin','approved'=>'Disetujui','rejected'=>'Ditolak'];
$statusLabels = ['all'=>'Semua status','draft'=>'Draft','active'=>'Aktif','completed'=>'Selesai'];
$parameters = $filters + ['page' => $result['page'] ?? 1];
$monitorUrl = static fn (array $overrides = []) => 'admin-monitoring.php?' . http_build_query(array_replace($parameters, $overrides));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $activity ? 'Detail Monitoring Kegiatan' : 'Monitoring Kegiatan' ?> | VOLUNOVA</title>
  <link rel="preload" href="assets/fonts/plus-jakarta-sans-latin-variable.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/volunova-base.css">
  <link rel="stylesheet" href="assets/css/volunova-app.css?v=20261225-volunteer-nav">
  <script src="assets/js/volunova-app.js?v=20261225-volunteer-nav" defer></script>
  <link rel="stylesheet" href="assets/css/volunova-publication.css">
  <link rel="stylesheet" href="assets/css/volunova-monitoring.css">
  <script src="assets/js/volunova-activity-search.js" defer></script>
</head>
<body class="app-page">
  <?php require __DIR__ . '/admin-navigation.php'; ?>
  <main class="main"><div class="container">
    <p class="crumb"><a href="admin.php">Beranda Admin</a> &rsaquo; <?= $activity ? '<a href="' . escapeHtml($monitorUrl()) . '">Monitoring Kegiatan</a> &rsaquo; Detail' : 'Monitoring Kegiatan' ?></p>
    <h1 id="main-content" tabindex="-1"><?= $activity ? 'Detail Monitoring Kegiatan' : 'Monitoring Kegiatan' ?></h1>
    <?php if (!$result['ok']): ?>
      <p class="alert" role="alert"><?= escapeHtml($result['message']) ?></p>
      <div class="actions"><a class="btn btn-outline" href="admin-monitoring.php">Kembali ke monitoring</a>
        <?php if (($result['code'] ?? '') === 'MONITORING_FAILED'): ?><a class="btn btn-outline" href="<?= escapeHtml('admin-monitoring.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?>">Coba muat ulang</a><?php endif; ?>
      </div>
    <?php else: ?>
      <p class="lead">Pantau kegiatan, kuota, pendaftaran, kehadiran, dan sertifikat.</p>
      <p class="monitor-note">Data per <?= escapeHtml($result['as_of_label']) ?>. <a href="<?= escapeHtml($monitorUrl($activity ? ['id'=>$activity['id']] : [])) ?>">Perbarui data</a>.</p>
      <?php if ($activity): ?>
        <section class="card" aria-labelledby="monitorIdentity">
          <h2 id="monitorIdentity"><?= escapeHtml($activity['judul']) ?></h2>
          <dl class="info">
            <?php foreach (['Kategori'=>$activity['category_label'],'Organizer'=>$activity['organizer'], 'Akun pemilik'=>$activity['owner'] ? $activity['owner']['username'] : 'Tanpa akun pemilik (data lama)',
                'Status kegiatan'=>$statusLabels[$activity['status']], 'Publikasi'=>$publicationLabels[$activity['publication_status']],
                'Lokasi'=>$activity['lokasi'], 'Mulai'=>$activity['mulai_label'], 'Selesai'=>$activity['selesai_label'] ?? 'Tidak diisi; batas kehadiran mengikuti waktu mulai.',
                'Batas pendaftaran'=>$activity['batas_pendaftaran_label']] as $label=>$value): ?><dt><?= $label ?></dt><dd><?= escapeHtml($value) ?></dd><?php endforeach; ?>
          </dl>
          <h3>Ringkasan</h3><p><?= escapeHtml($activity['ringkas']) ?></p>
          <h3>Deskripsi</h3><p class="preserve-lines"><?= escapeHtml($activity['deskripsi']) ?></p>
        </section>
        <?php
        $groups = [
            ['Pendaftaran','registrations',['total'=>'Total pengajuan','pending'=>'Menunggu verifikasi','accepted'=>'Diterima','rejected'=>'Ditolak']],
            ['Kuota','quota',['capacity'=>'Kapasitas','reserved'=>'Dicadangkan','remaining'=>'Sisa kuota']],
            ['Kehadiran peserta diterima','attendance',['total'=>'Peserta diterima','present'=>'Hadir','absent'=>'Tidak hadir','unmarked'=>'Belum dicatat']],
            ['Sertifikat','certificates',['active'=>'Aktif','revoked'=>'Dicabut']],
        ];
        ?>
        <?php foreach ($groups as $index=>[$heading,$key,$labels]): ?>
          <section aria-labelledby="monitorSummary<?= $index ?>"><h2 id="monitorSummary<?= $index ?>"><?= $heading ?></h2>
            <?php if ($key==='quota'): ?><p>Pengajuan menunggu dan diterima memakai kuota. Penolakan melepas kuota; penerimaan tidak mengambil slot kedua.</p>
            <?php elseif ($key==='attendance'): ?><p>Diterima tidak sama dengan Hadir. Belum dicatat juga mencakup peserta pada kegiatan yang belum berakhir. Organizer pemilik mencatat setelah waktu selesai, atau sejak waktu mulai bila waktu selesai kosong.</p>
            <?php elseif ($key==='certificates'): ?><p>Jumlah mengikuti status sertifikat yang tersimpan.</p><?php endif; ?>
            <dl class="admin-stats" aria-label="<?= $heading ?>"><?php foreach ($labels as $count=>$label): ?><div><dt><?= $label ?></dt><dd><?= $activity[$key][$count] ?></dd></div><?php endforeach; ?></dl>
          </section>
        <?php endforeach; ?>
        <a class="btn btn-outline" href="<?= escapeHtml($monitorUrl()) ?>">Kembali ke monitoring</a>
      <?php else: ?>
        <search aria-label="Cari dan filter monitoring kegiatan">
          <form class="monitor-filter" action="admin-monitoring.php" method="get" aria-labelledby="monitorFilterTitle" data-search-overlay="Cari kegiatan">
            <h2 id="monitorFilterTitle">Temukan kegiatan</h2>
            <?php foreach (['q'=>['Kata kunci kegiatan',100,'Cari sebagian judul atau ringkasan. Maksimal 100 karakter.'],
                'organizer'=>['Nama Organizer',150,'Isi sebagian nama Organizer pada kegiatan. Maksimal 150 karakter.']] as $key=>[$label,$max,$help]): ?>
              <div class="field"><label for="monitor-<?= $key ?>"><?= $label ?></label><input id="monitor-<?= $key ?>" name="<?= $key ?>" type="<?= $key==='q' ? 'search' : 'text' ?>" maxlength="<?= $max ?>" value="<?= escapeHtml($filters[$key]) ?>" aria-describedby="help-<?= $key ?>" enterkeyhint="search" autocorrect="off" autocapitalize="none" spellcheck="false"><p id="help-<?= $key ?>" class="monitor-help"><?= $help ?></p></div>
            <?php endforeach; ?>
            <?php foreach (['publication_status'=>['Publikasi',$publicationLabels], 'status'=>['Status kegiatan',$statusLabels]] as $key=>[$legend,$options]): ?>
              <fieldset><legend><?= $legend ?></legend><div class="monitor-options">
                <?php foreach ($options as $value=>$label): ?><div><input type="radio" id="monitor-<?= $key ?>-<?= $value ?>" name="<?= $key ?>" value="<?= $value ?>"<?= $filters[$key]===$value ? ' checked' : '' ?>><label for="monitor-<?= $key ?>-<?= $value ?>"><?= $label ?></label></div><?php endforeach; ?>
              </div></fieldset>
            <?php endforeach; ?>
            <fieldset><legend>Tanggal mulai kegiatan (WIB)</legend><p class="monitor-help" id="monitorDateHelp">Isi salah satu atau kedua tanggal. Tanggal sampai mencakup seluruh hari.</p>
              <?php foreach (['tanggal_dari'=>'Dari tanggal','tanggal_sampai'=>'Sampai tanggal'] as $key=>$label): ?><div class="field"><label for="monitor-<?= $key ?>"><?= $label ?></label><input type="date" id="monitor-<?= $key ?>" name="<?= $key ?>" min="1000-01-01" max="9999-12-31" value="<?= escapeHtml($filters[$key]) ?>" aria-describedby="monitorDateHelp"></div><?php endforeach; ?>
            </fieldset>
            <div class="actions"><button type="submit" class="btn btn-green">Tampilkan monitoring</button><a class="btn btn-outline" href="admin-monitoring.php">Atur ulang filter</a></div>
          </form>
        </search>
        <h2>Ringkasan hasil filter</h2>
        <dl class="admin-stats" aria-label="Ringkasan hasil filter"><?php foreach (['total'=>'Total kegiatan','draft'=>'Draft','active'=>'Aktif','completed'=>'Selesai'] as $key=>$label): ?><div><dt><?= $label ?></dt><dd><?= $result['stats'][$key] ?></dd></div><?php endforeach; ?></dl>
        <p><?= $result['total'] ?> kegiatan. Halaman <?= $result['page'] ?> dari <?= $result['pages'] ?>.</p>
        <?php if (!$result['activities']): ?><p class="note">Tidak ada kegiatan yang sesuai pencarian atau filter ini.</p>
        <?php else: ?>
          <p id="monitorTableHelp" class="monitor-note">Maksimal 20 kegiatan per halaman, diurutkan dari waktu mulai terbaru. Gulir tabel untuk melihat seluruh kolom dan kegiatan.</p>
          <div class="monitor-table-scroll" role="region" tabindex="0" aria-labelledby="monitorCaption" aria-describedby="monitorTableHelp">
            <table class="monitor-table" role="table"><caption id="monitorCaption">Daftar monitoring kegiatan</caption>
              <thead role="rowgroup"><tr role="row"><?php foreach (['Kegiatan','Organizer','Mulai (WIB)','Pengajuan','Kuota','Tindakan'] as $label): ?><th scope="col" role="columnheader"><?= $label ?></th><?php endforeach; ?></tr></thead>
              <tbody role="rowgroup"><?php foreach ($result['activities'] as $item): ?><tr role="row">
                <th scope="row" role="rowheader"><?= escapeHtml($item['judul']) ?><span class="monitor-subtext"><?= $statusLabels[$item['status']] ?> · <?= $publicationLabels[$item['publication_status']] ?></span></th>
                <td role="cell" data-label="Organizer"><?= escapeHtml($item['organizer']) ?><?php if (!$item['owner']): ?><span class="monitor-subtext">Tanpa akun pemilik</span><?php endif; ?></td>
                <td role="cell" data-label="Mulai"><?= escapeHtml($item['mulai_label']) ?></td>
                <td role="cell" data-label="Pengajuan"><span>Total: <?= $item['registrations']['total'] ?></span><span class="monitor-subtext">Menunggu: <?= $item['registrations']['pending'] ?> · Diterima: <?= $item['registrations']['accepted'] ?> · Ditolak: <?= $item['registrations']['rejected'] ?></span></td>
                <td role="cell" data-label="Kuota">Sisa: <?= $item['quota']['remaining'] ?> dari <?= $item['quota']['capacity'] ?><span class="monitor-subtext">Dicadangkan: <?= $item['quota']['reserved'] ?></span></td>
                <td role="cell" data-label="Tindakan"><a class="btn btn-outline" href="<?= escapeHtml($monitorUrl(['id'=>$item['id']])) ?>" aria-label="Pantau kegiatan: <?= escapeHtml($item['judul']) ?>">Lihat ringkasan</a></td>
              </tr><?php endforeach; ?></tbody>
            </table>
          </div>
        <?php endif; ?>
        <nav class="actions monitor-pagination" aria-label="Halaman monitoring">
          <?php if ($result['page']>1): ?><a class="btn btn-outline" href="<?= escapeHtml($monitorUrl(['page'=>$result['page']-1])) ?>">Halaman sebelumnya</a><?php endif; ?>
          <?php if ($result['page']<$result['pages']): ?><a class="btn btn-outline" href="<?= escapeHtml($monitorUrl(['page'=>$result['page']+1])) ?>">Halaman berikutnya</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div></main>
</body>
</html>
