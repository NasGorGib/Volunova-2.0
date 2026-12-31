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
const out = path.join(root, 'tmp/organizer-tests');
fs.mkdirSync(path.join(out, 'sessions'), { recursive: true });
const php = process.env.VOLUNOVA_PHP_BINARY || (fs.existsSync('D:/PHP/php.exe') ? 'D:/PHP/php.exe' : 'php');
const phpArgs = ['-d', `session.save_path=${path.join(out, 'sessions')}`];
if (execFileSync(php, ['-r', 'echo extension_loaded("mysqli") ? "1" : "0";'], { encoding: 'utf8' }).trim() !== '1' && fs.existsSync(path.join(path.dirname(php), 'ext/php_mysqli.dll'))) phpArgs.push('-d', `extension_dir=${path.join(path.dirname(php), 'ext')}`, '-d', 'extension=mysqli');
const database = 'volunova_test_organizer_' + Date.now().toString(36);
const env = { ...process.env, VOLUNOVA_DB_NAME: database, VOLUNOVA_TEST_RUN_TOKEN: crypto.randomUUID() };
const legacyEnv = { ...env, VOLUNOVA_DB_NAME: database + '_legacy' };
const fixture = path.join(root, 'tests/backend/organizer.php');
const runPhp = (args, useEnv = env) => execFileSync(php, [...phpArgs, fixture, ...args], { env: useEnv, encoding: 'utf8' });
const inspect = (useEnv = env) => JSON.parse(runPhp(['inspect'], useEnv));
const migrate = useEnv => execFileSync(php, [...phpArgs, path.join(root, 'scripts/migrate.php')], { env: useEnv, encoding: 'utf8' });
const token = () => crypto.randomBytes(32).toString('hex');
const date = days => new Date(Date.now() + days * 86400000).toISOString().slice(0, 10);
const valid = () => ({ judul: 'Aksi sosial uji', ringkas: 'Ringkasan kegiatan uji.', deskripsi: 'Deskripsi kegiatan uji.\n\nPersiapan relawan.', lokasi: 'Taman kota, Bandung', kuota: 10, mulai_at: date(30) + 'T08:00', selesai_at: date(30) + 'T12:00', batas_pendaftaran_at: date(29) + 'T08:00', creation_token: token() });
const checks = [], clients = [];
let setup = false, legacySetup = false, server, browser;
(async () => {
  runPhp(['setup-legacy'], legacyEnv); legacySetup = true;
  const before = inspect(legacyEnv);
  assert(before.activities.every(a => Object.hasOwn(a, 'penyelenggara')));
  migrate(legacyEnv); const after = inspect(legacyEnv); migrate(legacyEnv);
  assert.deepEqual(inspect(legacyEnv), after);
  assert.deepEqual(after.registrations, before.registrations);
  for (let i = 0; i < before.activities.length; i++) {
    assert.equal(after.activities[i].organizer, before.activities[i].penyelenggara);
    assert.equal(after.activities[i].organizer_id, null); assert.equal(after.activities[i].creation_token, null);
    assert.equal(after.activities[i].status, before.activities[i].status);
    assert(!Object.hasOwn(after.activities[i], 'penyelenggara'));
  }
  checks.push('Repeatable legacy migration renames organizer without losing names/status/reservations or inferring owners from matching usernames');
  runPhp(['setup']); setup = true; migrate(env); migrate(env);
  const parallelData = valid();
  const workers = await Promise.all(Array.from({ length: 6 }, () => promisify(execFile)(php, [...phpArgs, fixture, 'worker', '1', JSON.stringify(parallelData)], { env, encoding: 'utf8' })));
  const parallelResults = workers.map(w => JSON.parse(w.stdout));
  assert(parallelResults.every(r => r.ok), JSON.stringify(parallelResults));
  assert.equal(parallelResults.filter(r => r.status === 201).length, 1);
  assert.equal(new Set(parallelResults.map(r => r.activity.id)).size, 1);
  runPhp(['constraints']);
  checks.push('Six concurrent creates share one draft; foreign key prevents deletion of its owner');

  const finder = net.createServer(); await new Promise(resolve => finder.listen(0, '127.0.0.1', resolve));
  const port = finder.address().port; await new Promise(resolve => finder.close(resolve));
  const origin = `http://127.0.0.1:${port}`;
  server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', 'pipe'] });
  let serverLog = ''; server.stderr.on('data', chunk => { serverLog += chunk; });
  const anonymous = await request.newContext({ baseURL: origin }); clients.push(anonymous);
  for (let i = 0; i < 40; i++) {
    try { await anonymous.get('/check_session.php', { timeout: 1000 }); break; }
    catch { await new Promise(resolve => setTimeout(resolve, 100)); }
  }
  async function login(name) {
    const client = await request.newContext({ baseURL: origin }); clients.push(client);
    assert.equal((await client.post('/login.php', { data: { login: name, password: 'Valid123!' } })).status(), 200);
    const session = await (await client.get('/check_session.php')).json();
    return { client, token: session.csrfToken };
  }
  const one = await login('orgone01'), two = await login('orgtwo02'), volunteer = await login('volunteer03'), unselected = await login('norole04');
  const create = (account, data) => account.client.post('/tambah-kegiatan.php', { headers: { 'X-CSRF-Token': account.token }, data });
  const mine = (account, id) => account.client.get('/kegiatan-saya.php' + (id === undefined ? '' : '?id=' + encodeURIComponent(id)), { headers: { Accept: 'application/json' } });
  assert.equal((await anonymous.get('/tambah-kegiatan.php', { maxRedirects: 0 })).status(), 303);
  assert.equal((await anonymous.post('/tambah-kegiatan.php', { data: valid() })).status(), 401);
  assert.equal((await create(volunteer, valid())).status(), 403);
  assert.equal((await (await create(unselected, valid())).json()).code, 'ROLE_REQUIRED');
  assert.equal((await mine(volunteer)).status(), 403);
  assert.equal((await one.client.put('/tambah-kegiatan.php', { data: {} })).status(), 405);
  assert.equal((await one.client.post('/kegiatan-saya.php', { data: {} })).status(), 405);
  assert.equal((await one.client.post('/tambah-kegiatan.php', { data: valid() })).status(), 403);
  assert.equal((await one.client.post('/tambah-kegiatan.php', { headers: { 'X-CSRF-Token': two.token }, data: valid() })).status(), 403);
  assert.equal((await mine(one, '1 OR 1=1')).status(), 422);
  assert.equal((await mine(one, 1)).status(), 404);
  assert.equal((await (await mine(two)).json()).activities.length, 0);
  checks.push('Routes enforce authentication, Organizer role, methods, CSRF, valid IDs and owner-only reads; old unowned drafts remain inaccessible');

  const countBefore = inspect().activities.length;
  for (const [field, value] of [
    ['judul', ''], ['judul', 'a'.repeat(181)], ['ringkas', []], ['ringkas', 'a'.repeat(301)],
    ['deskripsi', 'a'.repeat(10001)], ['lokasi', ' '.repeat(3)], ['kuota', 0], ['kuota', -1], ['kuota', 1.5], ['kuota', true], ['kuota', 4294967296],
    ['mulai_at', '2027-02-30T08:00'], ['mulai_at', '2020-01-01T08:00'], ['mulai_at', '2027-01-01T08:00Z'], ['mulai_at', '2027-01-01T08:00\0'],
    ['selesai_at', date(29) + 'T08:00'], ['batas_pendaftaran_at', date(31) + 'T08:00'], ['batas_pendaftaran_at', '2020-01-01T08:00'],
    ['creation_token', ''], ['creation_token', []], ['creation_token', 'x'.repeat(64)]
  ]) {
    const response = await create(one, { ...valid(), [field]: value });
    assert.equal(response.status(), 422, field + ': ' + JSON.stringify(value) + ' => ' + await response.text());
  }
  assert.equal((await one.client.post('/tambah-kegiatan.php', { headers: { 'X-CSRF-Token': one.token, 'Content-Type': 'application/json' }, data: '{' })).status(), 422);
  assert.equal(inspect().activities.length, countBefore);
  checks.push('Server rejects missing/long text, invalid quotas, impossible/past dates, invalid WIB formats, reversed schedules, invalid form keys and malformed JSON without inserts');
  const draftData = { ...valid(), judul: '<img src=x onerror="window.injected=true">', organizer: 'forged', organizer_id: 2, status: 'active', user_id: 2 };
  const created = await create(one, draftData); assert.equal(created.status(), 201, await created.text());
  const activity = (await created.json()).activity;
  const stored = inspect().activities.find(row => Number(row.id) === activity.id);
  assert.equal(Number(stored.organizer_id), 1); assert.equal(stored.organizer, 'orgone01'); assert.equal(stored.status, 'draft');
  assert.equal(stored.mulai_at, draftData.mulai_at.replace('T', ' ') + ':00');
  assert.equal(activity.organizer, 'orgone01'); assert.equal(activity.pendaftaran_dibuka, false);
  assert(!Object.hasOwn(activity, 'creation_token')); assert(!Object.hasOwn(activity, 'penyelenggara'));
  assert.equal((await mine(two, activity.id)).status(), 404);
  assert.equal((await (await mine(one, activity.id)).json()).activity.id, activity.id);
  assert.equal((await volunteer.client.get('/kegiatan.php?id=' + activity.id)).status(), 404);
  assert(!(await (await volunteer.client.get('/kegiatan.php')).json()).activities.some(a => a.id === activity.id));
  assert.equal((await volunteer.client.post('/daftar_kegiatan.php', { headers: { 'X-CSRF-Token': volunteer.token }, data: { activity_id: activity.id } })).status(), 422); // Profil belum lengkap. Pendaftaran pada draft tidak mencadangkan kuota.
  assert.equal(inspect().registrations.length, 1);
  const repeat = await create(one, { ...draftData, judul: 'Attempted overwrite' });
  assert.equal(repeat.status(), 200); assert.equal((await repeat.json()).activity.judul, draftData.judul);
  const secondOwner = await create(two, draftData); assert.equal(secondOwner.status(), 201);
  assert.equal((await secondOwner.json()).activity.organizer, 'orgtwo02');
  const optional = await create(one, { ...valid(), selesai_at: '', batas_pendaftaran_at: '' });
  assert.equal(optional.status(), 201);
  const optionalActivity = (await optional.json()).activity;
  assert.equal(optionalActivity.selesai, null); assert.equal(optionalActivity.batas_pendaftaran, optionalActivity.mulai);
  checks.push('Drafts store session ownership and WIB dates, ignore forged owner/name/status, remain private, preserve content on retry and support optional end/deadline');
  runPhp(['publish', String(optionalActivity.id)]);
  assert.equal((await (await volunteer.client.get('/kegiatan.php?id=' + optionalActivity.id)).json()).activity.organizer, 'orgone01');
  checks.push('A published test fixture exposes the renamed organizer field while legacy active activities still load');

  const edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
  browser = await chromium.launch({ executablePath: process.env.VOLUNOVA_BROWSER_PATH || (fs.existsSync(edge) ? edge : undefined), headless: true });
  const context = await browser.newContext({ storageState: await one.client.storageState(), timezoneId: 'America/New_York' });
  const page = await context.newPage(); const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(origin + '/volunova-home.html'); await page.getByRole('heading', { name: 'Kelola kegiatan relawan Anda.' }).waitFor();
  const disclosure = page.locator('.sidebar').getByRole('button', { name: 'Kegiatan', exact: true });
  const submenuLink = page.locator('#organizer-submenu').getByRole('link', { name: 'Tambah Kegiatan', exact: true });
  assert.equal(await disclosure.getAttribute('aria-expanded'), 'false');
  assert.equal(await submenuLink.isVisible(), false);
  const homeUrl = page.url();
  await disclosure.focus(); await page.keyboard.press('Enter');
  assert.equal(await disclosure.getAttribute('aria-expanded'), 'true');
  assert.equal(page.url(), homeUrl);
  assert.equal(await page.locator('#organizer-submenu a').count(), 3);
  await page.keyboard.press('Tab');
  assert.equal(await submenuLink.evaluate(el => el === document.activeElement), true);
  await disclosure.focus(); await page.keyboard.press('Space');
  assert.equal(await disclosure.getAttribute('aria-expanded'), 'false');
  assert.equal(await submenuLink.isVisible(), false);
  await disclosure.click(); await submenuLink.click(); await page.waitForURL('**/tambah-kegiatan.php');
  checks.push('Sidebar Kegiatan toggles three native links without navigation; Enter/Space and Tab work');
  async function axe(label, target = page) {
    const report = await new AxeBuilder({ page: target }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
    assert.deepEqual(report.violations.map(v => ({ id: v.id, targets: v.nodes.map(n => n.target) })), [], label);
    checks.push('axe: ' + label);
  }
  async function fill(data, target = page) {
    for (const field of ['judul', 'ringkas', 'deskripsi', 'lokasi', 'kuota', 'mulai_at', 'selesai_at', 'batas_pendaftaran_at']) await target.locator('#f_' + field).fill(String(data[field]));
  }
  for (const width of [320, 390, 768, 1280]) {
    await page.setViewportSize({ width, height: 844 }); await page.evaluate(() => document.fonts.ready);
    const trigger = page.locator('.sidebar [data-nav-toggle]');
    if (await trigger.getAttribute('aria-expanded') === 'false') await trigger.click();
    const link = page.locator('#organizer-submenu').getByRole('link',{name:'Tambah Kegiatan',exact:true});
    assert.equal(await link.getAttribute('aria-current'), 'page');
    assert(await link.evaluate(el => {
      const box = el.getBoundingClientRect();
      const trigger = document.querySelector('[data-nav-toggle]').getBoundingClientRect();
        const placed = innerWidth <= 720 ? box.bottom <= trigger.top : box.top >= trigger.bottom - 1;
        return placed && box.top >= 0 && box.bottom <= innerHeight && box.left >= 0 && box.right <= innerWidth;
      }), 'expanded submenu must stay above the mobile bar or below the desktop trigger, inside viewport at ' + width);
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'form overflow ' + width);
    assert(await page.locator('.activity-form .field').evaluateAll(fields => fields.every(field => {
      const control = field.querySelector('input, textarea, select').getBoundingClientRect();
      const box = field.getBoundingClientRect();
      return control.left >= box.left - 1 && control.right <= box.right + 1;
    })), 'form controls exceed their fields at ' + width);
    await trigger.click();
  }
  for (const width of [320, 1280]) {
    await page.setViewportSize({ width, height: 844 }); const style = await page.addStyleTag({ content: 'html { font-size: 200%; }' });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '200% text overflow'); await style.evaluate(el => el.remove());
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await page.locator('.sidebar [data-nav-toggle]').click();
  await axe('Expanded Organizer sidebar');
  await page.screenshot({ path: path.join(out, 'sidebar-mobile-expanded.png') });
  await page.setViewportSize({ width: 1280, height: 844 });
  await page.screenshot({ path: path.join(out, 'sidebar-desktop-expanded.png') });
  await page.locator('.sidebar [data-nav-toggle]').click();
  await page.setViewportSize({ width: 390, height: 844 });
  await axe('Create draft form'); await page.screenshot({ path: path.join(out, 'create-mobile.png'), fullPage: true });
  await page.locator('#saveActivity').click();
  assert.equal(await page.locator('#f_judul').evaluate(el => el === document.activeElement), true);
  assert(await page.locator('#f_judul').evaluate(el => {
    const field = el.getBoundingClientRect(); const nav = document.querySelector('.sidebar').getBoundingClientRect();
    return field.top >= 0 && field.bottom <= nav.top;
  }), 'validation focus must remain above the mobile navigation');
  await axe('Create form validation errors');
  const browserData = { ...valid(), judul: 'Draft browser lintas zona waktu' };
  await fill(browserData); await page.locator('#saveActivity').click(); await page.waitForURL('**/kegiatan-saya.php?id=*');
  await page.getByRole('heading', { name: browserData.judul, exact: true }).waitFor();
  assert((await page.locator('dl').textContent()).includes('08:00'));
  await axe('Owner draft detail');
  await page.screenshot({ path: path.join(out, 'draft-mobile.png'), fullPage: true });
  await page.goto(origin + '/kegiatan-saya.php'); await axe('Owner activity list');
  assert((await page.locator('main').textContent()).includes(browserData.judul));
  await page.goto(origin + '/kegiatan-saya.php?id=' + activity.id);
  assert.equal(await page.evaluate(() => window.injected), undefined); assert.equal(await page.locator('main img').count(), 0);
  await page.getByRole('heading', { name: draftData.judul, exact: true }).waitFor();
  checks.push('Browser creates and reloads a private draft, preserves WIB under a US browser zone, and renders stored markup as text');

  const nativeContext = await browser.newContext({ javaScriptEnabled: false, storageState: await two.client.storageState() });
  const native = await nativeContext.newPage(); await native.goto(origin + '/tambah-kegiatan.php');
  assert.equal(await native.locator('.sidebar [data-nav-toggle]').isVisible(), false);
  assert.equal(await native.locator('#organizer-submenu a').count(), 3);
  assert.equal(await native.locator('#organizer-submenu').getByRole('link',{name:'Tambah Kegiatan',exact:true}).isVisible(), true);
  await fill({ ...valid(), judul: 'Draft tanpa JavaScript' }, native);
  await native.locator('#saveActivity').click(); await native.waitForURL('**/kegiatan-saya.php?id=*');
  await native.getByRole('heading', { name: 'Draft tanpa JavaScript', exact: true }).waitFor();
  const nativeForm = await two.client.get('/tambah-kegiatan.php');
  const key = /name="creation_token" value="([a-f0-9]+)"/.exec(await nativeForm.text())[1];
  const badNative = await two.client.post('/tambah-kegiatan.php', { form: { ...valid(), creation_token: key, csrf_token: two.token, mulai_at: '2020-01-01T08:00', judul: 'Tetap tersimpan di formulir' } });
  assert.equal(badNative.status(), 422); const badHtml = await badNative.text();
  assert(badHtml.includes('Tetap tersimpan di formulir')); assert(badHtml.includes('aria-invalid="true"'));
  checks.push('Native POST works without JavaScript, redirects after saving, and retains values and accessible errors on invalid input');

  await page.goto(origin + '/tambah-kegiatan.php');
  const lostData = { ...valid(), judul: 'Draft respons hilang' }; await fill(lostData);
  const lostKey = await page.locator('[name="creation_token"]').inputValue();
  let posts = 0;
  await page.route('**/tambah-kegiatan.php', async route => {
    if (route.request().method() !== 'POST') return route.continue();
    posts++; await new Promise(resolve => setTimeout(resolve, 250)); await route.fetch(); await route.abort('failed');
  });
  await page.locator('#saveActivity').evaluate(button => { button.click(); button.click(); });
  await page.locator('#activityError').waitFor();
  assert.equal(posts, 1);
  assert.equal(await page.locator('#f_judul').inputValue(), lostData.judul);
  assert.equal(await page.locator('#saveActivity').isEnabled(), true);
  await axe('Create draft lost-response recovery');
  await page.unroute('**/tambah-kegiatan.php'); await page.locator('#saveActivity').click(); await page.waitForURL('**/kegiatan-saya.php?id=*');
  assert.equal(inspect().activities.filter(a => a.creation_token === lostKey && Number(a.organizer_id) === 1).length, 1);
  checks.push('Double-click sends one POST; lost-success retry returns the same persisted draft with no duplicate');
  assert.deepEqual(errors, []);
  fs.writeFileSync(path.join(out, 'results.json'), JSON.stringify({ browser: browser.version(), checks }, null, 2));
  fs.writeFileSync(path.join(out, 'php-server.log'), serverLog);
  console.log(JSON.stringify({ passed: checks.length, checks }, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => {
  await browser?.close(); await Promise.all(clients.map(client => client.dispose()));
  if (server && server.exitCode === null) { server.kill(); await once(server, 'close'); }
  if (setup) runPhp(['cleanup']); if (legacySetup) runPhp(['cleanup'], legacyEnv);
});
