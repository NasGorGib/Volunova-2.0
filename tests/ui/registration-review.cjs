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
const out = path.join(root, 'tmp/registration-review-tests');
fs.mkdirSync(path.join(out, 'sessions'), { recursive: true });
const php = process.env.VOLUNOVA_PHP_BINARY || 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
const phpArgs = ['-d', `session.save_path=${path.join(out, 'sessions')}`];
const database = 'volunova_test_registration_review_' + Date.now().toString(36);
const env = { ...process.env, VOLUNOVA_DB_NAME: database, VOLUNOVA_TEST_RUN_TOKEN: crypto.randomUUID() };
const fixture = path.join(root, 'tests/backend/registration-review.php');
const baseFixture = path.join(root, 'tests/backend/registration.php');
const runPhp = (args, source = fixture) => execFileSync(php, [...phpArgs, source, ...args], { env, encoding: 'utf8' });
const inspect = () => JSON.parse(runPhp(['inspect']));
const row = (activity, user = 1) => inspect().registrations.find(r => Number(r.activity_id) === activity && Number(r.user_id) === user);
const payload = (activity, user, decision = 'accepted', reason = '') => ({ activity_id: activity, registration_id: Number(row(activity, user).id), review_version: 0, decision, reason });
const worker = data => promisify(execFile)(php, [...phpArgs, fixture, 'worker', '11', JSON.stringify(data)], { env, encoding: 'utf8' }).then(r => JSON.parse(r.stdout));
const checks = [], clients = [];
let setup = false, server, browser, log = '';
(async () => {
  runPhp(['setup'], baseFixture); setup = true; runPhp(['configure']);
  const before = inspect().registrations.map(({ id, activity_id, user_id, status }) => ({ id, activity_id, user_id, status }));
  runPhp(['legacy']);
  const migrate = () => runPhp([], path.join(root, 'scripts/migrate.php'));
  migrate(); const migrated = inspect(); migrate(); assert.deepEqual(inspect(), migrated);
  assert.deepEqual(migrated.registrations.map(({ id, activity_id, user_id, status }) => ({ id, activity_id, user_id, status })), before);
  assert(migrated.registrations.every(r => Number(r.review_version) === 0 && r.reviewed_at === null && r.reviewed_by === null && r.rejection_reason === null));
  checks.push('Migration 005 is repeatable and preserves legacy decisions without inventing review metadata');
  const finder = net.createServer(); await new Promise(r => finder.listen(0, '127.0.0.1', r));
  const port = finder.address().port; await new Promise(r => finder.close(r)); const origin = `http://127.0.0.1:${port}`;
  server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', 'pipe'] });
  server.stderr.on('data', b => { log += b; });
  const anonymous = await request.newContext({ baseURL: origin }); clients.push(anonymous);
  for (let i = 0; i < 40; i++) { try { await anonymous.get('/check_session.php', { timeout: 1000 }); break; } catch { await new Promise(r => setTimeout(r, 100)); } }
  async function login(name) {
    const client = await request.newContext({ baseURL: origin }); clients.push(client);
    const response = await client.post('/login.php', { data: { login: name, password: 'Valid123!' } }); assert.equal(response.status(), 200);
    return { client, session: await (await client.get('/check_session.php')).json() };
  }
  const one = await login('orgone01'), two = await login('orgtwo02'), volunteer = await login('volunteer01'), admin = await login('adminone01'), none = await login('norole01');
  const get = (account, query = '?activity_id=1') => account.client.get('/pendaftar-kegiatan.php' + query, { headers: { Accept: 'application/json' } });
  const post = (account, data, token = account.session.csrfToken) => account.client.post('/verifikasi-pendaftaran.php', { data, headers: { 'X-CSRF-Token': token } });
  assert.equal((await anonymous.get('/pendaftar-kegiatan.php?activity_id=1', { headers: { Accept: 'application/json' } })).status(), 401);
  assert.equal((await anonymous.get('/pendaftar-kegiatan.php?activity_id=1', { maxRedirects: 0 })).headers().location, 'volunova-login.html');
  assert.equal((await anonymous.post('/verifikasi-pendaftaran.php', { data: {} })).status(), 401);
  for (const account of [volunteer, admin, none]) { assert.equal((await get(account)).status(), 403); assert.equal((await post(account, payload(1, 1))).status(), 403); }
  for (const activity of [1, 8, 999]) assert.equal((await get(two, '?activity_id=' + activity)).status(), 404);
  assert.equal((await post(two, payload(1, 1))).status(), 404);
  assert.equal((await get(one, '?activity_id=7&registration_id=' + row(1).id)).status(), 404);
  assert.equal((await get(one, '?activity_id=1&registration_id=' + row(3).id)).status(), 404);
  assert.equal((await post(one, { ...payload(1, 1), registration_id: Number(row(3).id) })).status(), 404);
  assert.equal((await one.client.get('/verifikasi-pendaftaran.php')).status(), 405);
  assert.equal((await one.client.post('/pendaftar-kegiatan.php', { data: {} })).status(), 405);
  checks.push('Authentication, role, ownership, unowned legacy activities, cross-event IDs and HTTP methods protect applicant data and decisions');
  for (const token of ['', two.session.csrfToken]) assert.equal((await post(one, payload(1, 1), token)).status(), 403);
  for (const data of [
    { activity_id: [] }, { registration_id: true }, { review_version: -1 }, { decision: ['accepted'] },
    { decision: 'approved' }, { decision: 'rejected', reason: '   ' }, { decision: 'rejected', reason: [] }, { decision: 'rejected', reason: 'é'.repeat(1001) }
  ]) assert.equal((await post(one, { ...payload(1, 1), ...data })).status(), 422);
  assert.equal((await one.client.post('/verifikasi-pendaftaran.php', { data: '{', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': one.session.csrfToken } })).status(), 422);
  for (const query of ['?activity_id[]=1', '?activity_id=1&filter[]=all', '?activity_id=1&page=-1', '?activity_id=1&registration_id=0']) assert.equal((await get(one, query)).status(), 422);
  const applicant = (await (await get(one, '?activity_id=1&registration_id=' + row(1).id)).json()).registration;
  for (const privateField of ['email', 'password', 'nim', 'telepon', 'user_id']) assert.equal(applicant[privateField], undefined);
  checks.push('CSRF, strict IDs/versions, malformed input and mandatory rejection reasons are enforced; profile output excludes private contact/credential fields');
  assert.equal((await post(one, { ...payload(1, 1), organizer_id: 12, reviewed_by: 12, user_id: 10 })).status(), 200);
  const accepted = row(1); assert.equal(accepted.status, 'accepted'); assert.equal(Number(accepted.reviewed_by), 11); assert.equal(Number(accepted.review_version), 1);
  assert.equal((await post(one, payload(1, 1))).status(), 200); assert.deepEqual(row(1), accepted);
  assert.equal((await post(one, payload(1, 1, 'rejected', 'Beda keputusan'))).status(), 409);
  assert.equal((await post(one, { ...payload(1, 1), review_version: 1 })).status(), 409);
  assert.equal((await post(one, payload(2, 2))).status(), 409);
  checks.push('Acceptance records the session actor once; exact retries preserve metadata and final/legacy decisions cannot be overwritten');
  assert.equal((await post(one, payload(3, 1))).status(), 200);
  const reviewedBeforeStart = row(3); runPhp(['close-reviewed']);
  assert.equal((await post(one, payload(3, 1))).status(), 200); assert.deepEqual(row(3), reviewedBeforeStart);
  for (const id of [4, 5, 6]) assert.equal((await post(one, payload(id, 1, 'rejected', 'Uji batas waktu'))).status(), 409);
  const holder = spawn(php, [...phpArgs, fixture, 'hold-start'], { env, stdio: ['ignore', 'pipe', 'pipe'] }); const closed = once(holder, 'close');
  await once(holder.stdout, 'data'); const expired = await worker(payload(13, 1)); await closed;
  assert.equal(expired.code, 'REVIEW_CLOSED'); assert.equal(row(13).status, 'pending');
  checks.push('Review remains open after the registration deadline, closes at start, and checks DB time after waiting for the activity lock');
  const same = await Promise.all(Array.from({ length: 6 }, () => worker(payload(1, 4))));
  assert(same.every(r => r.ok)); assert.equal(Number(row(1, 4).review_version), 1);
  const opposite = await Promise.all(['accepted', 'rejected'].map(decision => worker(payload(1, 5, decision, 'Alasan serentak'))));
  assert.equal(opposite.filter(r => r.ok).length, 1); assert.equal(opposite.filter(r => r.code === 'REVIEW_CONFLICT').length, 1);
  checks.push('Concurrent identical decisions are idempotent; competing accept/reject requests commit one immutable decision');
  runPhp(['fail-update']); assert.equal((await post(one, payload(1, 6))).status(), 500); assert.equal(row(1, 6).status, 'pending'); assert.equal(row(1, 6).reviewed_at, null);
  runPhp(['restore-update']); assert.equal((await post(one, payload(1, 6))).status(), 200);
  checks.push('A database failure rolls back status and metadata; the connection can subsequently save a decision');
  const submit = async (account, activity) => account.client.post('/daftar_kegiatan.php', { headers: { 'X-CSRF-Token': account.session.csrfToken }, data: { activity_id: activity } });
  assert.equal((await submit(volunteer, 11)).status(), 201);
  const capacity = async id => (await (await volunteer.client.get('/kegiatan.php?id=' + id)).json()).activity.sisa_kuota;
  assert.equal(await capacity(11), 0); assert.equal((await post(one, payload(11, 1))).status(), 200); assert.equal(await capacity(11), 0);
  assert.equal((await submit(volunteer, 12)).status(), 201);
  const seatRace = await Promise.all([worker(payload(12, 1, 'rejected', 'Tidak memenuhi kriteria')), promisify(execFile)(php, [...phpArgs, fixture, 'submit', '2', '12'], { env, encoding: 'utf8' }).then(r => JSON.parse(r.stdout))]);
  assert(seatRace[0].ok); if (!seatRace[1].ok) { assert.equal(seatRace[1].code, 'ACTIVITY_FULL'); assert(JSON.parse(runPhp(['submit', '2', '12'])).ok); }
  assert.equal(await capacity(12), 0); assert.equal(inspect().registrations.filter(r => Number(r.activity_id) === 12 && r.status !== 'rejected').length, 1);
  checks.push('Acceptance uses no second seat; rejection and a racing new registration respect the same single-seat capacity');
  const reason = '<img src=x onerror="window.injected=true">\nBelum memenuhi kriteria kegiatan.';
  assert.equal((await post(one, payload(10, 1, 'rejected', reason))).status(), 200);
  assert.equal((await (await volunteer.client.get('/kegiatan.php?id=10')).json()).activity.pendaftaran.rejection_reason, reason);
  const secondVolunteer = await login('volunteer02'); assert.equal((await (await secondVolunteer.client.get('/kegiatan.php?id=10')).json()).activity.pendaftaran, null);
  runPhp(['bulk']);
  const first = await (await get(one, '?activity_id=1&filter=all')).json(), second = await (await get(one, '?activity_id=1&filter=all&page=2')).json();
  assert.equal(first.registrations.length, 20); assert(second.registrations.length > 0); assert(first.registrations.every(a => !second.registrations.some(b => b.id === a.id)));
  assert.equal(first.stats.total, 31); assert.equal((await (await get(one, '?activity_id=1&page=999')).json()).registrations.length, 0);
  checks.push('Reasons are visible only on the applicant’s own status; counts, filters and pagination include later pages');
  const edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
  browser = await chromium.launch({ executablePath: process.env.VOLUNOVA_BROWSER_PATH || (fs.existsSync(edge) ? edge : undefined), headless: true });
  const context = await browser.newContext({ storageState: await one.client.storageState() }); const page = await context.newPage(); const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  async function axe(label, target = page) {
    const result = await new AxeBuilder({ page: target }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
    assert.deepEqual(result.violations.map(v => ({ id: v.id, targets: v.nodes.map(n => n.target) })), [], label); checks.push('axe: ' + label);
  }
  async function layout(label) {
    for (const width of [320, 390, 768, 1280]) { await page.setViewportSize({ width, height: 844 }); assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), label + ' ' + width); }
    for (const width of [320, 1280]) { await page.setViewportSize({ width, height: 844 }); const style = await page.addStyleTag({ content: 'html { font-size: 200%; }' }); assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), label + ' 200% ' + width); await style.evaluate(el => el.remove()); }
    await page.setViewportSize({ width: 390, height: 844 }); await page.screenshot({ path: path.join(out, label + '.png'), fullPage: true });
  }
  await page.goto(origin + '/kegiatan-saya.php?id=1'); await page.getByRole('link', { name: 'Daftar Pendaftar', exact: true }).click();
  await page.getByRole('heading', { name: 'Daftar Pendaftar', exact: true }).waitFor(); await layout('applicants-mobile'); await axe('Organizer applicant list');
  await checkSearchOverlay(page, 'Filter pendaftar', out); checks.push('Shared applicant filter overlay: keyboard, native GET, activity context and mobile/200%');
  await page.goto(origin + '/pendaftar-kegiatan.php?activity_id=1&registration_id=' + row(1, 2).id);
  await layout('review-mobile'); await axe('Pending decision form');
  await page.getByRole('button', { name: 'Tolak pendaftaran', exact: true }).click();
  assert.equal(await page.locator('#registrationReason').getAttribute('aria-invalid'), 'true'); assert(await page.locator('#registrationReason').evaluate(el => document.activeElement === el));
  await axe('Required reason error and focus');
  await page.locator('#registrationReason').fill('Profil belum sesuai kebutuhan.'); await page.keyboard.press('Tab');
  const focusedButton = page.getByRole('button', { name: 'Tolak pendaftaran', exact: true });
  assert(await focusedButton.evaluate(el => el === document.activeElement));
  const focusBox = await focusedButton.boundingBox(), navBox = await page.locator('.sidebar').boundingBox();
  assert(focusBox.y >= 0 && focusBox.y + focusBox.height <= navBox.y, 'Keyboard focus must stay above the mobile navigation');
  await page.keyboard.press('Enter');
  await page.getByText('Pengajuan ini sudah diputuskan. Keputusan tidak dapat diubah pada tahap ini.', { exact: true }).waitFor();
  assert.equal(row(1, 2).status, 'rejected'); await axe('Final rejected applicant');
  await page.goto(origin + '/pendaftar-kegiatan.php?activity_id=1&registration_id=' + row(1, 3).id);
  await page.getByRole('heading', { name: 'volunteer03', exact: true }).waitFor();
  let posts = 0;
  await page.route('**/verifikasi-pendaftaran.php', async route => { posts++; await route.fetch(); await route.abort('failed'); });
  await page.getByRole('button', { name: 'Terima pendaftaran', exact: true }).click(); await page.locator('#registration-accepted .publication-error').waitFor();
  const lost = row(1, 3); assert.equal(lost.status, 'accepted'); assert.equal(posts, 1); await axe('Lost response recovery');
  await page.unroute('**/verifikasi-pendaftaran.php'); await page.getByRole('button', { name: 'Terima pendaftaran', exact: true }).click();
  await page.getByText('Pengajuan ini sudah diputuskan. Keputusan tidak dapat diubah pada tahap ini.', { exact: true }).waitFor(); assert.deepEqual(row(1, 3), lost);
  checks.push('Organizer navigation, missing-profile fallback, required-field focus and lost-response retry work in the browser');
  const nativeContext = await browser.newContext({ javaScriptEnabled: false, storageState: await one.client.storageState() }); const native = await nativeContext.newPage();
  const nativeUrl = origin + '/pendaftar-kegiatan.php?activity_id=1&registration_id=' + row(1, 7).id;
  await native.goto(nativeUrl);
  const invalidNative = await one.client.post('/verifikasi-pendaftaran.php', { form: { ...payload(1, 7, 'rejected', ' '), csrf_token: one.session.csrfToken }, maxRedirects: 0 }); assert.equal(invalidNative.status(), 303);
  await native.goto(nativeUrl); assert.equal(await native.locator('#registrationReason').getAttribute('aria-invalid'), 'true');
  await native.locator('#registrationReason').fill('Alasan melalui formulir native.'); await native.getByRole('button', { name: 'Tolak pendaftaran', exact: true }).click();
  await native.getByText('Alasan melalui formulir native.', { exact: true }).waitFor(); assert.equal(row(1, 7).status, 'rejected');
  checks.push('Native POST/303 forms work without JavaScript, including server validation and rejection');
  await page.goto(origin + '/pendaftar-kegiatan.php?activity_id=1&registration_id=' + row(1, 8).id);
  await page.getByRole('button', { name: 'Terima pendaftaran', exact: true }).evaluate(el => { el.click(); el.click(); });
  await page.getByText('Pengajuan ini sudah diputuskan. Keputusan tidak dapat diubah pada tahap ini.', { exact: true }).waitFor(); assert.equal(Number(row(1, 8).review_version), 1);
  await page.goto(origin + '/pendaftar-kegiatan.php?activity_id=4&registration_id=' + row(4).id); assert.equal(await page.locator('[data-registration-review-form]').count(), 0); await axe('Closed review');
  const vc = await browser.newContext({ storageState: await volunteer.client.storageState(), viewport: { width: 390, height: 844 } }); const vp = await vc.newPage();
  await vp.goto(origin + '/volunova-kegiatan-detail.html?id=10'); await vp.getByText('Alasan penolakan: ' + reason, { exact: true }).waitFor();
  assert.equal(await vp.locator('main img').count(), 0); assert.equal(await vp.evaluate(() => window.injected), undefined); await axe('Volunteer rejected status', vp);
  await vp.screenshot({ path: path.join(out, 'volunteer-rejected.png'), fullPage: true });
  await vp.goto(origin + '/volunova-kegiatan-detail.html?id=11'); await vp.locator('#registrationStatus').filter({ hasText: 'Diterima' }).waitFor();
  checks.push('Double clicks save once; closed reviews hide actions; Volunteer sees persisted decisions and escaped rejection reasons');
  const current = inspect(); migrate(); assert.deepEqual(inspect(), current); assert.deepEqual(errors, []);
  checks.push('Re-running all migrations preserves new decisions and review metadata');
  fs.writeFileSync(path.join(out, 'results.json'), JSON.stringify({ browser: browser.version(), checks }, null, 2));
  console.log(JSON.stringify({ passed: checks.length, checks }, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => {
  fs.writeFileSync(path.join(out, 'php-server.log'), log);
  await browser?.close(); await Promise.all(clients.map(c => c.dispose()));
  if (server && server.exitCode === null) { server.kill(); await once(server, 'close'); }
  if (setup) runPhp(['cleanup'], baseFixture);
});
