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
const root = path.resolve(__dirname, '../..'), out = path.join(root, 'tmp/management-tests');
fs.mkdirSync(path.join(out, 'sessions'), { recursive: true });
const php = process.env.VOLUNOVA_PHP_BINARY || 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
const phpArgs = ['-d', `session.save_path=${path.join(out, 'sessions')}`];
const env = { ...process.env, VOLUNOVA_DB_NAME: 'volunova_test_organizer_management_' + Date.now().toString(36), VOLUNOVA_TEST_RUN_TOKEN: crypto.randomUUID() };
const fixture = path.join(root, 'tests/backend/management.php'), baseFixture = path.join(root, 'tests/backend/organizer.php');
const runPhp = (args, source = fixture) => execFileSync(php, [...phpArgs, source, ...args], { env, encoding: 'utf8' });
const inspect = () => JSON.parse(runPhp(['inspect']));
const token = () => crypto.randomBytes(32).toString('hex');
const date = days => new Date(Date.now() + days * 86400000).toISOString().slice(0, 10);
const valid = () => ({ judul: 'Kegiatan kelola uji', ringkas: 'Ringkasan kegiatan.', deskripsi: 'Deskripsi kegiatan.', lokasi: 'Bandung', kuota: 10,
  mulai_at: date(30) + 'T08:00', selesai_at: date(30) + 'T12:00', batas_pendaftaran_at: date(29) + 'T08:00', creation_token: token() });
const editData = (activity, extra = {}) => ({ ...valid(), activity_id: activity.id, content_version: activity.content_version,
  publication_version: activity.publication_version, operation_token: token(), ...extra });
const clients = [], checks = [];
let server, browser, setup = false, log = '';
(async () => {
  runPhp(['setup'], baseFixture); setup = true; runPhp(['configure']);
  runPhp(['legacy']); const old = JSON.parse(runPhp(['legacy-inspect']));
  const migrate = () => execFileSync(php, [...phpArgs, path.join(root, 'scripts/migrate.php')], { env, encoding: 'utf8' });
  migrate(); const migrated = inspect(); migrate(); assert.deepEqual(inspect(), migrated);
  for (const row of migrated.activities) { const { content_version, deleted_at, deleted_by, ...rest } = row; assert.deepEqual(rest, old.activities.find(a => a.id === row.id)); assert.equal(Number(content_version), 0); assert.equal(deleted_at, null); }
  assert.deepEqual(migrated.activity_registrations, old.activity_registrations); assert.deepEqual(migrated.activity_management_changes, []);
  checks.push('Migration 009 upgrades existing data without invented audit events, is repeatable, and preserves activity decisions, registrations and certificates');
  const finder = net.createServer(); await new Promise(r => finder.listen(0, '127.0.0.1', r)); const port = finder.address().port;
  await new Promise(r => finder.close(r)); const origin = `http://127.0.0.1:${port}`;
  server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', 'pipe'] }); server.stderr.on('data', b => { log += b; });
  const anonymous = await request.newContext({ baseURL: origin }); clients.push(anonymous);
  for (let i = 0; i < 40; i++) { try { await anonymous.get('/check_session.php', { timeout: 1000 }); break; } catch { await new Promise(r => setTimeout(r, 100)); } }
  async function login(name) {
    const client = await request.newContext({ baseURL: origin }); clients.push(client);
    assert.equal((await client.post('/login.php', { data: { login: name, password: 'Valid123!' } })).status(), 200);
    return { client, token: (await (await client.get('/check_session.php')).json()).csrfToken };
  }
  const one = await login('orgone01'), two = await login('orgtwo02'), volunteer = await login('volunteer03'), admin = await login('adminone01'), none = await login('norole04');
  const post = (account, route, body) => account.client.post('/' + route, { headers: { 'X-CSRF-Token': account.token }, data: body });
  async function success(response) { const r = await response; assert.equal(r.status(), 200, await r.text()); return r.json(); }
  const mine = async id => (await success(one.client.get('/kegiatan-saya.php?id=' + id, { headers: { Accept: 'application/json' } })));
  async function create(extra = {}) { const r = await post(one, 'tambah-kegiatan.php', { ...valid(), ...extra }); assert.equal(r.status(), 201, await r.text()); return (await r.json()).activity; }
  const first = await create();
  for (const route of ['ubah-kegiatan.php', 'hapus-kegiatan.php']) {
    assert.equal((await anonymous.get('/' + route + '?id=' + first.id, { maxRedirects: 0 })).status(), 303);
    assert.equal((await anonymous.post('/' + route, { data: {} })).status(), 401);
    for (const account of [volunteer, admin, none]) assert.equal((await post(account, route, editData(first))).status(), 403);
    assert.equal((await one.client.put('/' + route)).status(), 405);
    assert.equal((await one.client.get('/' + route + '?id=2')).status(), 404);
    assert.equal((await two.client.get('/' + route + '?id=' + first.id)).status(), 404);
    assert.equal((await one.client.post('/' + route, { data: editData(first) })).status(), 403);
    assert.equal((await one.client.post('/' + route, { headers: { 'X-CSRF-Token': two.token }, data: editData(first) })).status(), 403);
    assert.equal((await post(two, route, editData(first, { confirm_delete: 'yes' }))).status(), 404);
  }
  checks.push('Edit/delete enforce current database role, owner-only access including legacy unowned rows, CSRF, methods and login');
  for (const [key, value] of [['activity_id', []], ['content_version', -1], ['publication_version', true], ['operation_token', 'bad'], ['judul', ''], ['judul', 'x'.repeat(181)], ['kuota', 0], ['mulai_at', '2027-02-30T08:00'], ['selesai_at', '2020-01-01T08:00']]) {
    assert.equal((await post(one, 'ubah-kegiatan.php', editData(first, { [key]: value }))).status(), 422, key);
  }
  assert.equal((await post(one, 'ubah-kegiatan.php', editData(first, { mulai_at: '2020-01-01T08:00', selesai_at: '', batas_pendaftaran_at: '' }))).status(), 409);
  assert.equal((await post(one, 'hapus-kegiatan.php', editData(first))).status(), 422);
  const beforeInvalid = inspect(); await one.client.get('/hapus-kegiatan.php?id=' + first.id); assert.deepEqual(inspect(), beforeInvalid);
  checks.push('Strict IDs/versions/tokens, calendar/range/length/quota validation and server-side deletion confirmation reject invalid data; GET confirmation is read-only');
  const payload = editData(first, { judul: '<img src=x onerror="window.injected=true">', organizer_id: 2, organizer: 'forged', status: 'active', publication_status: 'approved' });
  const saved = await success(post(one, 'ubah-kegiatan.php', payload)); assert.equal(saved.activity.content_version, 1);
  const current = (await mine(first.id)).activity; assert.equal(current.publication_status, 'draft'); assert.equal(current.publication_version, 1); assert.equal(current.organizer, 'orgone01');
  const afterSave = inspect(); assert.equal((await success(post(one, 'ubah-kegiatan.php', payload))).replayed, true); assert.deepEqual(inspect(), afterSave);
  assert.equal((await post(one, 'ubah-kegiatan.php', { ...payload, judul: 'different' })).status(), 409);
  assert.equal((await post(one, 'ubah-kegiatan.php', editData(first))).status(), 409);
  assert.equal((await post(one, 'ajukan-publikasi.php', { activity_id: first.id, publication_version: 0 })).status(), 409);
  checks.push('Edits preserve account ownership and draft visibility, advance content/publication versions, replay once without duplicate audits and reject stale/conflicting forms');
  await success(post(one, 'ajukan-publikasi.php', { activity_id: first.id, publication_version: current.publication_version }));
  let pending = (await mine(first.id)).activity;
  assert.equal((await post(one, 'ubah-kegiatan.php', editData(pending))).status(), 409);
  const reason = 'Perbaiki lokasi <script>window.injected=true</script>';
  await success(post(admin, 'tinjau-publikasi.php', { activity_id: first.id, publication_version: pending.publication_version, decision: 'rejected', reason }));
  const rejected = (await mine(first.id)).activity;
  const corrected = await success(post(one, 'ubah-kegiatan.php', editData(rejected, { judul: 'Kegiatan diperbaiki' })));
  let detail = await mine(first.id); assert.equal(detail.activity.publication_status, 'draft'); assert.equal(detail.activity.reviewed_at, null); assert.equal(detail.activity.rejection_reason, null);
  assert.equal(detail.publication_history.length, 1); assert.equal(detail.publication_history[0].rejection_reason, reason); assert.equal(detail.publication_history[0].reviewed_at, rejected.reviewed_at);
  assert.equal((await post(admin, 'tinjau-publikasi.php', { activity_id: first.id, publication_version: pending.publication_version, decision: 'rejected', reason })).status(), 409);
  await success(post(one, 'ajukan-publikasi.php', { activity_id: first.id, publication_version: detail.activity.publication_version }));
  pending = (await mine(first.id)).activity;
  await success(post(admin, 'tinjau-publikasi.php', { activity_id: first.id, publication_version: pending.publication_version, decision: 'approved' }));
  const approved = (await mine(first.id)).activity;
  const afterApproval = inspect();
  assert.equal((await success(post(one, 'ubah-kegiatan.php', payload))).replayed, true);
  assert.deepEqual(inspect(), afterApproval, 'Old committed edits must not undo newer changes or approval');
  for (const route of ['ubah-kegiatan.php', 'hapus-kegiatan.php']) assert.equal((await post(one, route, editData(approved, { confirm_delete: 'yes' }))).status(), 409);
  assert.equal((await mine(first.id)).publication_history.length, 1); assert.equal(corrected.activity.deleted, false);
  checks.push('Rejected activities return to draft with original decision snapshot retained; resubmission needs current version and Admin approval, while pending/approved remain locked');
  const blocked = await create(); runPhp(['with-registration', String(blocked.id)]);
  const participants = inspect().activity_registrations;
  for (const route of ['ubah-kegiatan.php', 'hapus-kegiatan.php']) assert.equal((await post(one, route, editData(blocked, { confirm_delete: 'yes' }))).status(), 409);
  const rollback = await create(), snapshot = inspect(); runPhp(['fail-audit']);
  const retryPayload = editData(rollback);
  for (const route of ['ubah-kegiatan.php', 'hapus-kegiatan.php']) assert.equal((await post(one, route, { ...retryPayload, confirm_delete: 'yes' })).status(), 500);
  assert.deepEqual(inspect(), snapshot); runPhp(['restore-audit']); await success(post(one, 'ubah-kegiatan.php', retryPayload));
  checks.push('Even rejected registrations prevent management; failed audit inserts roll back both edit and deletion atomically, and the original form can retry');
  const doomedToken = token(), doomed = await create({ creation_token: doomedToken });
  const deletion = editData(doomed, { confirm_delete: 'yes' }); await success(post(one, 'hapus-kegiatan.php', deletion));
  const deletedState = inspect(); assert.equal((await success(post(one, 'hapus-kegiatan.php', deletion))).replayed, true); assert.deepEqual(inspect(), deletedState);
  assert.equal((await one.client.get('/kegiatan-saya.php?id=' + doomed.id, { headers: { Accept: 'application/json' } })).status(), 404);
  assert(!(await success(one.client.get('/kegiatan-saya.php', { headers: { Accept: 'application/json' } }))).activities.some(a => a.id === doomed.id));
  assert.equal((await post(one, 'ajukan-publikasi.php', { activity_id: doomed.id, publication_version: doomed.publication_version })).status(), 404);
  assert.equal((await admin.client.get('/admin.php?id=' + doomed.id, { headers: { Accept: 'application/json' } })).status(), 404);
  assert.equal((await post(one, 'tambah-kegiatan.php', { ...valid(), creation_token: doomedToken })).status(), 410);
  checks.push('Deletion hides the activity, retains snapshots and creation token, is idempotent and cannot be undone by creation/publication replay or accessed in Admin/owner detail');
  const worker = args => promisify(execFile)(php, [...phpArgs, fixture, ...args], { env, encoding: 'utf8' }).then(r => JSON.parse(r.stdout));
  const concurrent = await create(), concurrentPayload = editData(concurrent);
  const same = await Promise.all(Array.from({ length: 4 }, () => worker(['worker', '1', 'edit', JSON.stringify(concurrentPayload)])));
  assert(same.every(r => r.ok)); assert.equal(same.filter(r => !r.replayed).length, 1);
  const racing = await create();
  const competing = await Promise.all(['edit', 'delete'].map(action => worker(['worker', '1', action, JSON.stringify(editData(racing, { confirm_delete: 'yes' }))])));
  assert.equal(competing.filter(r => r.ok).length, 1); assert(competing.filter(r => !r.ok).every(r => ['ACTIVITY_CONFLICT', 'ACTIVITY_NOT_FOUND'].includes(r.code)));
  const publishing = await create();
  const publicationRace = await Promise.all([worker(['worker', '1', 'edit', JSON.stringify(editData(publishing))]), worker(['submit', String(publishing.id), '0'])]);
  assert.equal(publicationRace.filter(r => r.ok).length, 1);
  const expiring = await create();
  const holder = spawn(php, [...phpArgs, fixture, 'hold', String(expiring.id)], { env, stdio: ['ignore', 'pipe', 'pipe'] });
  const heldClosed = once(holder, 'close'); await once(holder.stdout, 'data');
  const soon = runPhp(['soon']);
  const raw = { id: expiring.id, token: token(), values: { judul: 'Expired lock test', ringkas: 'Ringkasan', deskripsi: 'Deskripsi', lokasi: 'Bandung', kuota: 10, mulai_at: soon, selesai_at: null, batas_pendaftaran_at: null } };
  const expired = await worker(['raw-worker', JSON.stringify(raw)]); await heldClosed;
  assert.equal(expired.code, 'SCHEDULE_EXPIRED');
  checks.push('Concurrent identical edits commit once; edit/delete and edit/publication races serialize through the same activity lock and cannot overwrite each other');
  const edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
  browser = await chromium.launch({ executablePath: process.env.VOLUNOVA_BROWSER_PATH || (fs.existsSync(edge) ? edge : undefined), headless: true });
  const context = await browser.newContext({ storageState: await one.client.storageState(), timezoneId: 'America/Los_Angeles' });
  const page = await context.newPage(), errors = []; page.on('pageerror', e => errors.push(e.message));
  async function axe(label) { const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze(); assert.deepEqual(r.violations.map(v => v.id), [], label); checks.push('axe: ' + label); }
  const optional = await create({ selesai_at: '', batas_pendaftaran_at: '' });
  await page.goto(origin + '/ubah-kegiatan.php?id=' + optional.id);
  assert.equal(await page.locator('#f_selesai_at').inputValue(), ''); assert.equal(await page.locator('#f_batas_pendaftaran_at').inputValue(), '');
  const browserDraft = await create(); await page.goto(origin + '/kegiatan-saya.php?id=' + browserDraft.id);
  await page.getByRole('link', { name: 'Ubah kegiatan', exact: true }).click(); await page.getByRole('heading', { name: 'Ubah Kegiatan', exact: true }).waitFor(); await axe('Prefilled edit');
  assert.equal(await page.locator('#f_mulai_at').inputValue(), valid().mulai_at);
  async function layout() {
    for (const width of [320, 390, 768, 1280]) { await page.setViewportSize({ width, height: 844 }); for (const zoom of [false, true]) {
      const style = zoom ? await page.addStyleTag({ content: 'html {font-size:200%;}' }) : null;
      assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'overflow ' + width);
      assert(await page.locator('.activity-form input:not([type=hidden]), .activity-form textarea').evaluateAll(inputs => inputs.every(input => { const b = input.getBoundingClientRect(), p = input.closest('.field').getBoundingClientRect(); return b.left >= p.left && b.right <= p.right; })));
      if (style) await style.evaluate(el => el.remove());
    } } await page.setViewportSize({ width: 390, height: 844 });
  }
  await layout(); await page.screenshot({ path: path.join(out, 'edit-mobile.png'), fullPage: true });
  await page.locator('#f_judul').fill(''); await page.getByRole('button', { name: 'Simpan perubahan sebagai draft' }).click(); assert.equal(await page.locator(':focus').getAttribute('id'), 'f_judul'); await axe('Edit validation');
  await page.locator('#f_judul').fill('Judul diperbarui dari browser');
  let postCount = 0, release; const hold = new Promise(r => { release = r; });
  await page.route('**/ubah-kegiatan.php', async route => { if (route.request().method() === 'POST') { postCount++; await hold; } await route.continue(); });
  const saveButton = page.getByRole('button', { name: 'Simpan perubahan sebagai draft' }); await saveButton.focus(); await page.keyboard.press('Enter');
  await page.waitForFunction(() => document.getElementById('saveActivity').disabled); assert.equal(postCount, 1); release();
  await page.waitForURL('**/kegiatan-saya.php?id=' + browserDraft.id); await page.unroute('**/ubah-kegiatan.php');
  assert.equal((await mine(browserDraft.id)).activity.judul, 'Judul diperbarui dari browser');
  const lost = await create(); await page.goto(origin + '/ubah-kegiatan.php?id=' + lost.id);
  await page.route('**/ubah-kegiatan.php', async route => { await route.fetch(); await route.abort(); });
  await page.getByRole('button', { name: 'Simpan perubahan sebagai draft' }).click(); await page.locator('#activityError').filter({ hasText: 'Hasil perubahan belum dapat dibaca' }).waitFor();
  const afterLost = inspect(); await page.unroute('**/ubah-kegiatan.php'); await page.getByRole('button', { name: 'Simpan perubahan sebagai draft' }).click(); await page.waitForURL('**/kegiatan-saya.php?id=' + lost.id); assert.deepEqual(inspect(), afterLost);
  checks.push('Edit is prefilled in WIB at another browser timezone, fits 320–1280px and 200% text, supports keyboard/error focus, prevents double submit and safely retries a lost committed response');
  await page.goto(origin + '/kegiatan-saya.php?id=' + first.id); await page.getByRole('heading', { name: 'Riwayat penolakan sebelum perbaikan' }).waitFor(); assert.equal(await page.locator('main script').count(), 0); assert.equal(await page.evaluate(() => window.injected), undefined); await axe('Retained decision history');
  const toDelete = await create({ judul: '<img src=x onerror="window.injected=true">' });
  await page.goto(origin + '/hapus-kegiatan.php?id=' + toDelete.id); await layout(); await axe('Deletion confirmation');
  await page.screenshot({ path: path.join(out, 'delete-mobile.png'), fullPage: true }); assert.equal(await page.locator('main img').count(), 0);
  await page.getByRole('link', { name: 'Batal, kembali ke detail' }).click(); assert.equal((await mine(toDelete.id)).activity.deleted, false);
  const native = await browser.newContext({ javaScriptEnabled: false, storageState: await one.client.storageState() }), np = await native.newPage();
  await np.goto(origin + '/ubah-kegiatan.php?id=' + toDelete.id); await np.locator('#f_judul').fill('Perubahan native'); await np.getByRole('button', { name: 'Simpan perubahan sebagai draft' }).click(); await np.waitForURL('**/kegiatan-saya.php?id=' + toDelete.id);
  await np.getByRole('link', { name: 'Hapus kegiatan', exact: true }).click(); await np.getByRole('checkbox').check(); await np.getByRole('button', { name: 'Hapus kegiatan ini' }).click(); await np.waitForURL('**/kegiatan-saya.php');
  assert.equal((await one.client.get('/kegiatan-saya.php?id=' + toDelete.id, { headers: { Accept: 'application/json' } })).status(), 404);
  await page.goto(origin + '/ubah-kegiatan.php?id=' + first.id); await axe('Locked activity'); assert.equal(await page.locator('#activityForm').count(), 0);
  const beforeRepeat = inspect(); migrate(); assert.deepEqual(inspect(), beforeRepeat, 'Repeated full migration must preserve edited/deleted activities and their audit');
  assert.deepEqual(inspect().activity_registrations, participants); assert.deepEqual(inspect().participation_awards, migrated.participation_awards); assert.deepEqual(errors, []);
  checks.push('Decision/HTML snapshots remain escaped, cancellation changes nothing, native edit/delete with explicit confirmation works without JavaScript, locked UI has no form, and participants/certificates stay unchanged');
  fs.writeFileSync(path.join(out, 'results.json'), JSON.stringify({ browser: browser.version(), checks }, null, 2)); console.log(JSON.stringify({ passed: checks.length, checks }, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => {
  fs.writeFileSync(path.join(out, 'php-server.log'), log); await browser?.close(); await Promise.all(clients.map(c => c.dispose()));
  if (server && server.exitCode === null) { server.kill(); await once(server, 'close'); }
  if (setup) runPhp(['cleanup'], baseFixture);
});
