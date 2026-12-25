const checkSearchOverlay = require('./search-overlay.cjs');
const { chromium, request } = require('playwright');
const { default: AxeBuilder } = require('@axe-core/playwright');
const { execFileSync, execFile, spawn } = require('node:child_process');
const { promisify } = require('node:util');
const { once } = require('node:events');
const fs = require('node:fs');
const path = require('node:path');
const net = require('node:net');
const crypto = require('node:crypto');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const out = path.join(root, 'tmp/publication-tests');
fs.mkdirSync(path.join(out, 'sessions'), { recursive: true });
const php = process.env.VOLUNOVA_PHP_BINARY || (fs.existsSync('D:/PHP/php.exe') ? 'D:/PHP/php.exe' : 'php');
const phpArgs = ['-d', `session.save_path=${path.join(out, 'sessions')}`];
if (execFileSync(php, ['-r', 'echo extension_loaded("mysqli") ? "1" : "0";'], { encoding: 'utf8' }).trim() !== '1' && fs.existsSync(path.join(path.dirname(php), 'ext/php_mysqli.dll'))) phpArgs.push('-d', `extension_dir=${path.join(path.dirname(php), 'ext')}`, '-d', 'extension=mysqli');
const database = 'volunova_test_organizer_publication_' + Date.now().toString(36);
const env = { ...process.env, VOLUNOVA_DB_NAME: database, VOLUNOVA_TEST_RUN_TOKEN: crypto.randomUUID() };
const fixture = path.join(root, 'tests/backend/publication.php');
const baseFixture = path.join(root, 'tests/backend/organizer.php');
const runPhp = (args, source = fixture) => execFileSync(php, [...phpArgs, source, ...args], { env, encoding: 'utf8' });
const inspect = () => JSON.parse(runPhp(['inspect']));
const row = id => inspect().activities.find(a => Number(a.id) === id);
const migrate = () => execFileSync(php, [...phpArgs, path.join(root, 'scripts/migrate.php')], { env, encoding: 'utf8' });
const password = 'Publication123!';
const createAdmin = (name, email, input = password) => execFileSync(php, [...phpArgs, path.join(root, 'scripts/create-admin.php'), '--username=' + name, '--email=' + email, '--password-stdin'], { env, input: input + '\n', encoding: 'utf8', stdio: ['pipe', 'pipe', 'pipe'] });
const checks = [], clients = [];
let setup = false, server, browser;
(async () => {
  runPhp(['setup'], baseFixture); setup = true;
  runPhp(['legacy']);
  const before = inspect(); migrate(); const migrated = inspect(); migrate();
  assert.deepEqual(inspect(), migrated); assert.deepEqual(migrated.users, before.users); assert.deepEqual(migrated.registrations, before.registrations);
  assert.equal(row(1).publication_status, 'approved'); assert.equal(row(1).reviewed_by, null); assert.equal(row(2).publication_status, 'draft');
  checks.push('Migration from pre-Admin schema is repeatable, preserves roles/reservations/public activities, and fabricates no review');
  createAdmin('adminone01', 'adminone@example.test'); createAdmin('admintwo02', 'admintwo@example.test');
  const laragonPhp = 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
  execFileSync('powershell.exe', ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-Command', `
    $script:promptNumber = 0
    function Read-Host {
      param([string]$Prompt, [switch]$AsSecureString)
      if ($AsSecureString) { return (ConvertTo-SecureString 'Publication123!' -AsPlainText -Force) }
      $script:promptNumber++
      if ($script:promptNumber -eq 1) { return 'wrapperadmin' }
      return 'wrapper@example.test'
    }
    & $env:VOLUNOVA_WRAPPER_SCRIPT -PhpBinary $env:VOLUNOVA_WRAPPER_PHP
  `], { env: { ...env, VOLUNOVA_WRAPPER_SCRIPT: path.join(root, 'scripts/create-admin.ps1'), VOLUNOVA_WRAPPER_PHP: fs.existsSync(laragonPhp) ? laragonPhp : php }, encoding: 'utf8' });
  const adminId = Number(inspect().users.find(u => u.nama === 'adminone01').id);
  const secondAdminId = Number(inspect().users.find(u => u.nama === 'admintwo02').id);
  for (const [name, email, pw] of [['orgone01', 'duplicate@example.test', password], ['weakadmin', 'weak@example.test', 'weak'], ['invalid-name', 'invalid@example.test', password]]) {
    let failed = false; try { createAdmin(name, email, pw); } catch { failed = true; } assert(failed);
  }
  assert.equal(inspect().users.length, 7); assert.equal(inspect().users.find(u => u.nama === 'orgone01').role, 'organizer');
  checks.push('CLI creates hashed Admin credentials; duplicate/invalid attempts do not promote or overwrite existing users');

  const finder = net.createServer(); await new Promise(resolve => finder.listen(0, '127.0.0.1', resolve));
  const port = finder.address().port; await new Promise(resolve => finder.close(resolve));
  const origin = `http://127.0.0.1:${port}`;
  server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', 'pipe'] });
  let log = ''; server.stderr.on('data', b => { log += b; });
  const anonymous = await request.newContext({ baseURL: origin }); clients.push(anonymous);
  for (let i = 0; i < 40; i++) { try { await anonymous.get('/check_session.php', { timeout: 1000 }); break; } catch { await new Promise(r => setTimeout(r, 100)); } }
  async function login(name, pw = 'Valid123!') {
    const client = await request.newContext({ baseURL: origin }); clients.push(client);
    const result = await client.post('/login.php', { data: { login: name, password: pw } }); assert.equal(result.status(), 200);
    return { client, session: await (await client.get('/check_session.php')).json() };
  }
  const one = await login('orgone01'), two = await login('orgtwo02'), volunteer = await login('volunteer03'), none = await login('norole04');
  const admin = await login('adminone01', password), adminTwo = await login('admintwo02', password);
  assert.equal((await login('wrapperadmin', password)).session.role, 'admin');
  checks.push('PowerShell secure-prompt wrapper passes the password through stdin and creates a working Admin login');
  const post = (account, endpoint, data, token = account.session.csrfToken) => account.client.post(endpoint, { headers: { 'X-CSRF-Token': token }, data });
  const getAdmin = query => admin.client.get('/admin.php' + query, { headers: { Accept: 'application/json' } });
  const emptyQueue = await admin.client.get('/admin.php?filter=pending');
  assert.equal(emptyQueue.status(), 200);
  const emptyHtml = await emptyQueue.text();
  assert(emptyHtml.includes('<h1 id="main-content" tabindex="-1">Publikasi Kegiatan</h1>'));
  assert(emptyHtml.includes('Belum ada pengajuan yang menunggu Admin.'));
  assert(emptyHtml.includes('class="nav-item active" href="admin.php?filter=pending" aria-current="page"'));
  checks.push('An empty publication page is distinct from Dashboard, marks Publikasi current and explains Organizer submission without publishing drafts');
  const date = n => new Date(Date.now() + n * 86400000).toISOString().slice(0, 10);
  async function draft(account = one, title = 'Pengajuan publikasi uji') {
    const response = await post(account, '/tambah-kegiatan.php', { judul: title, ringkas: 'Ringkasan uji publikasi.', deskripsi: 'Deskripsi lengkap kegiatan.', lokasi: 'Bandung', mulai_at: date(30) + 'T08:00', kuota: 5, creation_token: crypto.randomBytes(32).toString('hex') });
    assert.equal(response.status(), 201, await response.text()); return (await response.json()).activity.id;
  }
  const submit = (account, id, version = 0) => post(account, '/ajukan-publikasi.php', { activity_id: id, publication_version: version });
  const review = (account, id, decision, reason = '', version = 1) => post(account, '/tinjau-publikasi.php', { activity_id: id, publication_version: version, decision, reason, admin_id: 999 });
  assert.equal(admin.session.role, 'admin'); assert.equal(admin.session.roleSelectionRequired, false);
  assert.equal((await admin.client.get('/peran.php', { maxRedirects: 0 })).headers().location, 'admin.php');
  assert.equal((await anonymous.get('/admin.php', { headers: { Accept: 'application/json' } })).status(), 401);
  for (const account of [one, volunteer, none]) assert.equal((await account.client.get('/admin.php', { headers: { Accept: 'application/json' } })).status(), 403);
  for (const account of [none, one, volunteer, admin]) assert.equal((await post(account, '/peran.php', { role: 'admin' })).status(), 422);
  assert.equal((await post(admin, '/tambah-kegiatan.php', {})).status(), 403);
  assert.equal((await post(one, '/tinjau-publikasi.php', {})).status(), 403);
  assert.equal((await post(admin, '/ajukan-publikasi.php', {})).status(), 403);
  const forgedSignup = await anonymous.post('/register.php', { data: { name: 'forgedadmin', email: 'forged@example.test', password: 'Valid123!', password_confirmation: 'Valid123!', role: 'admin' } });
  assert.equal(forgedSignup.status(), 200);
  assert.equal((await login('forgedadmin')).session.role, null);
  assert.equal((await anonymous.post('/login.php', { data: { login: [], password: {} } })).status(), 422);
  assert.equal((await anonymous.post('/register.php', { data: { name: [], email: {}, password: [], password_confirmation: false, role: 'admin' } })).status(), 422);
  assert.equal((await anonymous.get('/scripts/create-admin.php')).status(), 404);
  assert.equal((await one.client.get('/ajukan-publikasi.php')).status(), 405);
  assert.equal((await admin.client.get('/tinjau-publikasi.php')).status(), 405);
  assert.equal((await admin.client.post('/admin.php', { data: {} })).status(), 405);
  checks.push('Admin login/redirect works; self-selection, Organizer/Volunteer access, web CLI invocation and wrong methods cannot bypass permissions');
  const id = await draft();
  assert.equal((await submit(two, id)).status(), 404);
  assert.equal((await one.client.post('/ajukan-publikasi.php', { data: { activity_id: id, publication_version: 0 } })).status(), 403);
  assert.equal((await post(one, '/ajukan-publikasi.php', { activity_id: id, publication_version: 0 }, two.session.csrfToken)).status(), 403);
  for (const body of [{ activity_id: true, publication_version: 0 }, { activity_id: id, publication_version: -1 }, { activity_id: [], publication_version: 0 }]) assert.equal((await post(one, '/ajukan-publikasi.php', body)).status(), 422);
  assert.equal((await post(admin, '/tinjau-publikasi.php', { activity_id: id, publication_version: 0, decision: 'active' })).status(), 422);
  assert.equal((await review(admin, id, 'rejected', '')).status(), 422);
  assert.equal((await review(admin, id, 'rejected', 'a'.repeat(1001))).status(), 422);
  assert.equal((await admin.client.post('/tinjau-publikasi.php', { headers: { 'X-CSRF-Token': admin.session.csrfToken, 'Content-Type': 'application/json' }, data: '{' })).status(), 422);
  checks.push('Publication rejects cross-owner access, missing/cross-session CSRF, invalid IDs/versions/decisions/reasons and malformed JSON');

  const workers = await Promise.all(Array.from({ length: 6 }, () => promisify(execFile)(php, [...phpArgs, fixture, 'worker', '1', JSON.stringify({ activity_id: id, publication_version: 0 })], { env, encoding: 'utf8' })));
  assert(workers.every(w => JSON.parse(w.stdout).ok)); assert.equal(Number(row(id).publication_version), 1);
  const pendingSnapshot = row(id); assert.equal(pendingSnapshot.status, 'draft'); assert.equal(pendingSnapshot.publication_status, 'pending');
  assert.equal((await volunteer.client.get('/kegiatan.php?id=' + id)).status(), 404);
  assert.equal((await submit(one, id)).status(), 200); assert.equal(row(id).submitted_at, pendingSnapshot.submitted_at);
  assert.equal((await getAdmin('?filter=pending')).status(), 200);
  assert((await (await getAdmin('?filter=pending')).json()).activities.some(a => a.id === id));
  assert.equal((await review(admin, id, 'approved', '', 0)).status(), 409);
  assert.equal((await post(admin, '/tinjau-publikasi.php', { activity_id: id, publication_version: 1, decision: 'approved' }, adminTwo.session.csrfToken)).status(), 403);
  runPhp(['fail-updates']); const failed = await review(admin, id, 'approved'); runPhp(['restore-updates']);
  assert.equal(failed.status(), 500); assert.deepEqual(row(id), pendingSnapshot);
  assert.equal((await review(admin, id, 'approved')).status(), 200);
  const approvedSnapshot = row(id);
  assert.equal(approvedSnapshot.status, 'active'); assert.equal(Number(approvedSnapshot.reviewed_by), adminId); assert.equal(Number(approvedSnapshot.publication_version), 2);
  assert.equal((await review(adminTwo, id, 'approved')).status(), 200); assert.deepEqual(row(id), approvedSnapshot);
  assert.equal((await review(adminTwo, id, 'rejected', 'Conflicting review')).status(), 409);
  assert.equal((await (await volunteer.client.get('/kegiatan.php?id=' + id)).json()).activity.pendaftaran_dibuka, true);
  checks.push('Concurrent submit is idempotent; pending drafts stay private; failed writes roll back; approval publishes once and conflicting/stale decisions cannot overwrite audit metadata');
  await post(volunteer, '/profile.php', { nama_lengkap: 'Relawan Uji', nim: '103012400003', universitas: 'Telkom University', jurusan: 'Informatika', telepon: '081234567890', domisili: 'Bandung' });
  assert.equal((await post(volunteer, '/daftar_kegiatan.php', { activity_id: id })).status(), 201);
  assert.equal((await (await volunteer.client.get('/kegiatan.php?id=' + id)).json()).activity.sisa_kuota, 4);
  assert.equal((await review(admin, id, 'approved')).status(), 200);
  assert.equal((await (await volunteer.client.get('/kegiatan.php?id=' + id)).json()).activity.sisa_kuota, 4);
  checks.push('A Volunteer can register after approval; publication/retries never consume or reset reserved quota');
  const inconsistentId = await draft(one, 'Aktif tetapi belum disetujui');
  runPhp(['inconsistent-active', String(inconsistentId)]);
  assert.equal((await volunteer.client.get('/kegiatan.php?id=' + inconsistentId)).status(), 404);
  assert.equal((await post(volunteer, '/daftar_kegiatan.php', { activity_id: inconsistentId })).status(), 404);
  assert(!(await (await volunteer.client.get('/kegiatan.php')).json()).activities.some(a => a.id === inconsistentId));
  migrate(); assert.equal(row(inconsistentId).publication_status, 'draft');
  checks.push('List, detail and registration require publication approval even if inconsistent data says active');
  const rejectedId = await draft(one, 'Pengajuan ditolak'); await submit(one, rejectedId);
  const rejection = '<img src=x onerror="window.injected=true"> Perjelas informasi kegiatan.';
  assert.equal((await review(adminTwo, rejectedId, 'rejected', rejection)).status(), 200);
  assert.equal(row(rejectedId).status, 'draft'); assert.equal(row(rejectedId).rejection_reason, rejection);
  assert.equal(Number(row(rejectedId).reviewed_by), secondAdminId);
  assert.equal((await submit(one, rejectedId, 2)).status(), 409);
  assert.equal((await volunteer.client.get('/kegiatan.php?id=' + rejectedId)).status(), 404);
  checks.push('Rejection preserves the original reason/reviewer, remains private and cannot be republished by resending a draft form');
  const raceId = await draft(one, 'Dua Admin bersamaan'); await submit(one, raceId);
  const reviewWorkers = await Promise.all([[adminId, 'approved'], [secondAdminId, 'rejected']].map(([actor, decision]) => promisify(execFile)(php, [...phpArgs, fixture, 'worker', String(actor), JSON.stringify({ activity_id: raceId, publication_version: 1, decision, reason: 'Alasan uji' }), 'review'], { env, encoding: 'utf8' })));
  const raceResults = reviewWorkers.map(w => JSON.parse(w.stdout));
  assert.equal(raceResults.filter(r => r.ok).length, 1); assert.equal(raceResults.filter(r => r.code === 'PUBLICATION_CONFLICT').length, 1);
  assert.equal(Number(row(raceId).publication_version), 2);
  checks.push('Two Admins racing approve/reject commit one final decision');
  const expiryId = await draft(one, 'Menunggu kunci sampai jadwal lewat'); await submit(one, expiryId);
  const holder = spawn(php, [...phpArgs, fixture, 'hold-expiry', String(expiryId)], { env, stdio: ['ignore', 'pipe', 'pipe'] }); const holderDone = once(holder, 'close');
  await once(holder.stdout, 'data');
  const expiredWorker = await promisify(execFile)(php, [...phpArgs, fixture, 'worker', String(adminId), JSON.stringify({ activity_id: expiryId, publication_version: 1, decision: 'approved' }), 'review'], { env, encoding: 'utf8' });
  await holderDone; assert.equal(JSON.parse(expiredWorker.stdout).code, 'SCHEDULE_EXPIRED'); assert.equal(row(expiryId).status, 'draft');
  assert.equal((await review(admin, expiryId, 'rejected', 'Jadwal sudah lewat')).status(), 200);
  checks.push('Approval rechecks schedule after waiting for the row lock; expired submissions can still be rejected');

  runPhp(['bulk-queue']);
  const firstPage = await (await getAdmin('?filter=pending')).json();
  const secondPage = await (await getAdmin('?filter=pending&page=2')).json();
  assert.equal(firstPage.activities.length, 20); assert(secondPage.activities.length > 0);
  assert(firstPage.activities.every(a => !secondPage.activities.some(b => b.id === a.id)));
  assert.equal((await getAdmin('?filter=unknown')).status(), 422); assert.equal((await getAdmin('?page[]=1')).status(), 422);
  assert.equal(firstPage.stats.users, inspect().users.length); assert.equal(firstPage.stats.activities, inspect().activities.length);
  checks.push('Dashboard counts, status filters and pagination reflect stored data without omitting later queue pages');

  const edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
  browser = await chromium.launch({ executablePath: process.env.VOLUNOVA_BROWSER_PATH || (fs.existsSync(edge) ? edge : undefined), headless: true });
  const context = await browser.newContext(); const page = await context.newPage(); const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  await page.goto(origin + '/volunova-login.html'); await page.locator('#login').fill('adminone01'); await page.locator('#password').fill(password);
  await page.getByRole('button', { name: 'Masuk', exact: true }).click(); await page.waitForURL('**/admin.php');
  await page.getByRole('heading', { name: 'Beranda Admin', exact: true }).waitFor();
  assert.equal(await page.getByRole('link', { name: 'Dashboard', exact: true }).count(),0);
  assert.equal(await page.locator('.sidebar').getByRole('link', { name: 'Beranda', exact: true }).getAttribute('aria-current'),'page');
  await page.goto(origin + '/volunova-home.html'); await page.waitForURL('**/admin.php');
  async function axe(label, target = page) {
    const result = await new AxeBuilder({ page: target }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
    assert.deepEqual(result.violations.map(v => ({ id: v.id, targets: v.nodes.map(n => n.target) })), [], label); checks.push('axe: ' + label);
  }
  for (const width of [320, 390, 768, 1280]) { await page.setViewportSize({ width, height: 844 }); assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); }
  for (const width of [320, 1280]) {
    await page.setViewportSize({ width, height: 844 }); const style = await page.addStyleTag({ content: 'html { font-size: 200%; }' });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); await style.evaluate(el => el.remove());
  }
  await page.setViewportSize({ width: 390, height: 844 }); await axe('Admin dashboard');
  await page.screenshot({ path: path.join(out, 'admin-mobile.png') });
  const beforeNavigation = inspect();
  await page.getByRole('link', { name: 'Publikasi', exact: true }).focus(); await page.keyboard.press('Enter');
  await page.getByRole('heading', { name: 'Publikasi Kegiatan', exact: true }).waitFor();
  assert.equal(new URL(page.url()).searchParams.get('filter'), 'pending'); assert.equal(new URL(page.url()).hash, '');
  assert.equal(await page.getByRole('link', { name: 'Publikasi', exact: true }).getAttribute('aria-current'), 'page');
  assert.equal(await page.locator('.sidebar').getByRole('link', { name: 'Beranda', exact: true }).getAttribute('aria-current'), null);
  assert.equal(await page.locator('.sidebar [aria-current="page"]').count(), 1);
  assert.equal(await page.getByRole('definition').count(), 0);
  await axe('Publication navigation and queue');
  await checkSearchOverlay(page, 'Filter publikasi', out); checks.push('Shared publication filter overlay: keyboard, native GET, context and mobile/200%');
  await page.screenshot({ path: path.join(out, 'publication-navigation-mobile.png') });
  await page.getByRole('link', { name: /^Tinjau kegiatan:/ }).first().click();
  await page.getByRole('heading', { name: 'Tinjau Publikasi Kegiatan', exact: true }).waitFor();
  assert.equal(await page.getByRole('link', { name: 'Publikasi', exact: true }).getAttribute('aria-current'), 'page');
  await page.getByRole('link', { name: 'Kembali ke publikasi', exact: true }).click();
  await page.locator('.sidebar').getByRole('link', { name: 'Beranda', exact: true }).click(); await page.getByRole('heading', { name: 'Beranda Admin', exact: true }).waitFor();
  await page.goto(origin + '/admin-pengguna.php'); await page.getByRole('link', { name: 'Publikasi', exact: true }).click();
  await page.getByRole('heading', { name: 'Publikasi Kegiatan', exact: true }).waitFor(); assert.deepEqual(inspect(), beforeNavigation);
  checks.push('Keyboard/sidebar navigation from Dashboard or Pengguna opens publication view; active state, detail/back, mobile layout and GET read-only behavior stay correct');
  const browserId = await draft(one, 'Pengajuan dari browser');
  const organizerContext = await browser.newContext({ storageState: await one.client.storageState() }); const organizerPage = await organizerContext.newPage();
  await organizerPage.goto(origin + '/kegiatan-saya.php?id=' + browserId);
  await organizerPage.getByRole('button', { name: 'Ajukan publikasi', exact: true }).click(); await organizerPage.getByRole('heading', { name: 'Publikasi: Menunggu Admin', exact: true }).waitFor();
  await axe('Organizer pending status', organizerPage);
  await page.goto(origin + '/admin.php?id=' + browserId); await axe('Admin pending detail');
  await page.screenshot({ path: path.join(out, 'review-mobile.png'), fullPage: true });
  for (const width of [320, 1280]) {
    await page.setViewportSize({ width, height: 844 }); const style = await page.addStyleTag({ content: 'html { font-size: 200%; }' });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); await style.evaluate(el => el.remove());
  }
  await page.setViewportSize({ width: 1280, height: 844 }); await page.screenshot({ path: path.join(out, 'review-desktop.png'), fullPage: true });
  await page.setViewportSize({ width: 390, height: 844 });
  await page.getByRole('button', { name: 'Tolak pengajuan', exact: true }).click();
  assert.equal(await page.locator('#publicationReason').evaluate(el => el === document.activeElement), true);
  assert.equal(row(browserId).publication_status, 'pending'); await axe('Admin required reason error');
  await page.getByRole('button', { name: 'Setujui publikasi', exact: true }).click();
  await page.getByText('Pengajuan ini tidak sedang menunggu keputusan. Status yang tersimpan ditampilkan di atas.', { exact: true }).waitFor();
  await organizerPage.reload(); await organizerPage.getByRole('heading', { name: 'Publikasi: Disetujui', exact: true }).waitFor();
  checks.push('Real Admin login redirects correctly; Organizer submits in browser; reason validation blocks empty rejection; approval persists on both sides');
  const nativeId = await draft(two, 'Penolakan native'); await submit(two, nativeId);
  const nativeContext = await browser.newContext({ javaScriptEnabled: false, storageState: await adminTwo.client.storageState() }); const native = await nativeContext.newPage();
  await native.goto(origin + '/admin.php?id=' + nativeId); await native.locator('#publicationReason').fill(rejection);
  await native.getByRole('button', { name: 'Tolak pengajuan', exact: true }).click(); await native.getByText('Pengajuan ini tidak sedang menunggu keputusan. Status yang tersimpan ditampilkan di atas.', { exact: true }).waitFor();
  await organizerPage.goto(origin + '/kegiatan-saya.php?id=' + rejectedId); await organizerPage.getByText(rejection, { exact: true }).waitFor();
  assert.equal(await organizerPage.evaluate(() => window.injected), undefined); assert.equal(await organizerPage.locator('main img').count(), 0);
  await axe('Organizer rejected reason', organizerPage);
  const nativeSubmitId = await draft(two, 'Pengajuan native');
  const nativeOrgContext = await browser.newContext({ javaScriptEnabled: false, storageState: await two.client.storageState() }); const nativeOrg = await nativeOrgContext.newPage();
  await nativeOrg.goto(origin + '/kegiatan-saya.php?id=' + nativeSubmitId); await nativeOrg.getByRole('button', { name: 'Ajukan publikasi', exact: true }).click();
  await nativeOrg.getByRole('heading', { name: 'Publikasi: Menunggu Admin', exact: true }).waitFor();
  checks.push('Native Organizer submission and Admin rejection work without JavaScript; stored rejection markup is escaped');
  const lostId = await draft(one, 'Respons keputusan hilang'); await submit(one, lostId); await page.goto(origin + '/admin.php?id=' + lostId);
  let posts = 0;
  await page.route('**/tinjau-publikasi.php', async route => { posts++; await route.fetch(); await route.abort('failed'); });
  await page.getByRole('button', { name: 'Setujui publikasi', exact: true }).click(); await page.locator('#publication-approved .publication-error').waitFor();
  assert.equal(row(lostId).publication_status, 'approved'); assert.equal(posts, 1);
  await axe('Admin lost response recovery'); await page.unroute('**/tinjau-publikasi.php');
  await page.getByRole('button', { name: 'Setujui publikasi', exact: true }).click();
  await page.getByText('Pengajuan ini tidak sedang menunggu keputusan. Status yang tersimpan ditampilkan di atas.', { exact: true }).waitFor();
  assert.equal(Number(row(lostId).publication_version), 2);
  assert.equal((await admin.client.post('/logout.php', { form: { csrf_token: 'wrong' } })).status(), 403);
  const logout = await admin.client.post('/logout.php', { form: { csrf_token: admin.session.csrfToken }, maxRedirects: 0 }); assert.equal(logout.status(), 303);
  assert.equal((await admin.client.get('/admin.php', { headers: { Accept: 'application/json' } })).status(), 401);
  checks.push('Lost decision responses retry safely; native Admin logout enforces CSRF and removes access');
  assert.deepEqual(errors, []);
  fs.writeFileSync(path.join(out, 'results.json'), JSON.stringify({ browser: browser.version(), checks }, null, 2)); fs.writeFileSync(path.join(out, 'php-server.log'), log);
  console.log(JSON.stringify({ passed: checks.length, checks }, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => {
  await browser?.close(); await Promise.all(clients.map(c => c.dispose()));
  if (server && server.exitCode === null) { server.kill(); await once(server, 'close'); }
  if (setup) runPhp(['cleanup'], baseFixture);
});
