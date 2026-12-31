const { chromium, request } = require('playwright');
const { default: AxeBuilder } = require('@axe-core/playwright');
const { execFileSync, spawn } = require('node:child_process');
const { once } = require('node:events');
const fs = require('node:fs');
const path = require('node:path');
const net = require('node:net');
const crypto = require('node:crypto');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const out = path.join(root, 'tmp/search-tests');
fs.mkdirSync(path.join(out, 'sessions'), { recursive: true });
const php = process.env.VOLUNOVA_PHP_BINARY || 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
const phpArgs = ['-d', `session.save_path=${path.join(out, 'sessions')}`];
const env = { ...process.env, VOLUNOVA_DB_NAME: 'volunova_test_search_' + Date.now().toString(36), VOLUNOVA_TEST_RUN_TOKEN: crypto.randomUUID() };
const fixture = path.join(root, 'tests/backend/search.php');
const baseFixture = path.join(root, 'tests/backend/registration.php');
const runPhp = (mode, source = fixture) => execFileSync(php, [...phpArgs, source, mode], { env, encoding: 'utf8' });
const inspect = () => JSON.parse(runPhp('inspect'));
const clients = [], checks = [];
let setup = false, server, browser, log = '', failedTable = false;
(async () => {
  runPhp('setup', baseFixture); setup = true; runPhp('configure'); const before = inspect();
  const finder = net.createServer(); await new Promise(r => finder.listen(0, '127.0.0.1', r));
  const port = finder.address().port; await new Promise(r => finder.close(r)); const origin = `http://127.0.0.1:${port}`;
  server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', 'pipe'] });
  server.stderr.on('data', b => { log += b; });
  const anonymous = await request.newContext({ baseURL: origin }); clients.push(anonymous);
  for (let i = 0; i < 40; i++) { try { await anonymous.get('/check_session.php', { timeout: 1000 }); break; } catch { await new Promise(r => setTimeout(r, 100)); } }
  async function login(name) {
    const client = await request.newContext({ baseURL: origin }); clients.push(client);
    assert.equal((await client.post('/login.php', { data: { login: name, password: 'Valid123!' } })).status(), 200); return client;
  }
  const one = await login('volunteer01'), two = await login('volunteer02'), organizer = await login('orgone01'), none = await login('norole01');
  async function data(query = '', client = one) {
    const response = await client.get('/kegiatan.php' + query); assert.equal(response.status(), 200, await response.text()); return response.json();
  }
  const ids = async query => (await data(query)).activities.map(a => a.id);
  assert.equal((await anonymous.get('/kegiatan.php?q=Bersih')).status(), 401);
  assert.equal((await none.get('/kegiatan.php?q=Bersih')).status(), 403);
  assert.equal((await one.post('/kegiatan.php', { data: { q: 'Bersih' } })).status(), 405);
  assert.equal((await anonymous.get('/daftar-kegiatan.php', { maxRedirects: 0 })).headers().location, 'volunova-login.html');
  assert.equal((await organizer.get('/daftar-kegiatan.php')).status(), 200);
  assert.deepEqual(await ids(''), [1, 2, 3, 4, 9, 10, 11, 12, 13]);
  assert.deepEqual(await ids('?q=bersih'), [1, 2, 4]);
  assert.deepEqual(await ids('?q=AKSI%20HIJAU'), [1, 2]);
  assert.deepEqual(await ids('?q=' + encodeURIComponent('café')), [13]);
  assert.deepEqual(await ids('?lokasi=bandung'), [1, 2, 4, 10]);
  assert.deepEqual(await ids('?q=bersih&lokasi=Bandung&tanggal_dari=2028-02-01&tanggal_sampai=2028-02-01'), [1, 2]);
  assert.deepEqual(await ids('?tanggal_sampai=2028-02-01'), [1, 2]);
  assert.deepEqual(await ids('?tanggal_dari=2028-02-02&tanggal_sampai=2028-02-02'), [3]);
  assert.deepEqual(await ids('?tanggal_dari=9999-12-31&tanggal_sampai=9999-12-31'), []);
  assert.deepEqual(await ids('?tanggal_dari=2028-02-29&tanggal_sampai=2028-02-29'), []);
  assert.deepEqual(await ids('?q=%20%20&lokasi=%20%20'), await ids(''));
  checks.push('Authenticated search matches title, summary and Organizer; location, combined and one-sided date filters use inclusive WIB start dates and exclude unpublished/completed activities');
  assert.deepEqual(await ids('?q=%25'), [11]); assert.deepEqual(await ids('?lokasi=_'), [11]);
  assert.deepEqual(await ids('?q=!'), [11]); assert.deepEqual(await ids('?q=%5C'), [13]);
  assert.deepEqual(JSON.parse(runPhp('sql-mode')), [11]);
  assert.deepEqual(await ids('?q=' + encodeURIComponent("' OR 1=1 --")), []);
  assert.deepEqual(await ids('?q=' + encodeURIComponent('<img src=x onerror="window.injected=true">')), [10]);
  checks.push('SQL injection stays literal; percent, underscore, escape character and backslash match literally, including NO_BACKSLASH_ESCAPES');
  for (const query of ['?q[]=a', '?lokasi[x]=a', '?tanggal_dari[]=2028-01-01', '?tanggal_sampai[]=a', '?q=' + 'x'.repeat(101), '?lokasi=' + 'x'.repeat(256), '?q=%FF', '?q=a%00b', '?q=a%0Ab', '?tanggal_dari=2028-02-30', '?tanggal_dari=2027-02-29', '?tanggal_dari=0999-01-01', '?tanggal_dari=2028-2-01', '?tanggal_dari=2028-02-03&tanggal_sampai=2028-02-01']) {
    const response = await one.get('/kegiatan.php' + query); assert.equal(response.status(), 422, query); assert.equal((await response.json()).code, 'INVALID_ACTIVITY_FILTER');
  }
  checks.push('Array-shaped, oversized, invalid UTF-8/control characters, invalid calendar dates and reversed ranges return actionable HTTP 422 errors');
  const pending = (await data('?q=Bersih%20Pantai')).activities[0];
  assert.equal(pending.pendaftaran.status, 'pending'); assert.equal(pending.sisa_kuota, 9);
  const full = (await data('?q=Bersih%20Sungai', two)).activities[0];
  assert.equal(full.pendaftaran.status, 'accepted'); assert.equal(full.sisa_kuota, 0);
  const another = (await data('?q=Bersih%20Sungai')).activities[0]; assert.equal(another.pendaftaran, null);
  assert.equal((await data('?q=Belajar')).activities[0].pendaftaran.status, 'rejected');
  assert.deepEqual((await data('?q=bersih&user_id=2&organizer_id=11&status=draft')).activities, (await data('?q=bersih')).activities);
  assert.equal((await one.get('/kegiatan.php?q=bersih')).headers()['cache-control'], 'no-store');
  assert.deepEqual(inspect(), before);
  checks.push('Quota reservations, full/closed activities and own pending/accepted/rejected status survive filtering; forged identity/status is ignored and all reads remain read-only');
  const edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
  browser = await chromium.launch({ executablePath: process.env.VOLUNOVA_BROWSER_PATH || (fs.existsSync(edge) ? edge : undefined), headless: true });
  const context = await browser.newContext({ storageState: await one.storageState(), timezoneId: 'America/Los_Angeles' });
  const page = await context.newPage(), errors = []; page.on('pageerror', e => errors.push(e.message));
  async function axe(label, target = page) {
    const result = await new AxeBuilder({ page: target }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
    assert.deepEqual(result.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) })), [], label); checks.push('axe: ' + label);
  }
  async function loaded(text = 'kegiatan ditampilkan') { await page.locator('#activityFeedback').filter({ hasText: text }).waitFor(); }
  async function openSearch(target = page) {
    if (!await target.locator('#activitySearchDialog').isVisible()) await target.getByRole('button', { name: 'Cari kegiatan', exact: true }).click();
  }
  async function applySearch() { await page.getByRole('button', { name: 'Tampilkan hasil', exact: true }).click(); }
  async function containedInputs() {
    assert(await page.locator('.activity-filters input').evaluateAll(inputs => inputs.every(input => {
      const box = input.getBoundingClientRect(), parent = input.closest('form').getBoundingClientRect();
      return box.left >= parent.left && box.right <= parent.right;
    })), 'Every input must stay inside the filter panel');
  }
  await page.goto(origin + '/volunova-kegiatan.html'); await loaded(); await axe('Collapsed search and initial results');
  assert.equal(await page.locator('#activitySearchDialog').isVisible(), false);
  await page.getByRole('button', { name: 'Cari kegiatan', exact: true }).focus(); await page.keyboard.press('Enter');
  assert.equal(await page.locator(':focus').getAttribute('id'), 'q');
  const initialUrl = page.url(); await page.locator('#q').fill('Belum dikirim');
  await page.keyboard.press('Escape'); await page.locator('#activitySearchDialog').waitFor({state:'hidden'});
  assert.equal(await page.locator(':focus').getAttribute('id'), 'openActivitySearch'); assert.equal(page.url(), initialUrl);
  await openSearch(); assert.equal(await page.locator('#q').inputValue(), 'Belum dikirim'); await page.locator('#q').fill('');
  await page.getByRole('button', { name: 'Tutup', exact: true }).click(); assert.equal(await page.locator(':focus').getAttribute('id'), 'openActivitySearch');
  await openSearch(); await axe('Search overlay');
  for (let i = 0; i < 16; i++) {
    await page.keyboard.press('Tab');
    assert(await page.evaluate(() => document.activeElement === document.body || !!document.activeElement.closest('#activitySearchDialog')), 'Tab must not reach background controls; browser chrome may receive focus');
  }
  await page.mouse.click(2, 2); await page.locator('#activitySearchDialog').waitFor({state:'hidden'});
  await openSearch();
  checks.push('Search starts collapsed; keyboard opening focuses the keyword, Escape/Tutup return focus, and dismissing preserves unsent values without changing the URL');
  for (const width of [320, 390, 768, 1280]) {
    await page.setViewportSize({ width, height: 844 }); assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'overflow ' + width); await containedInputs();
    const style = await page.addStyleTag({ content: 'html { font-size: 200%; }' });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), '200% overflow ' + width); await containedInputs(); await style.evaluate(el => el.remove());
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({ path: path.join(out, 'search-overlay-mobile.png') });
  assert.equal(await page.locator('#activitySearchDialog').evaluate(el => getComputedStyle(el).overscrollBehaviorY), 'contain');
  assert.equal(await page.locator('#activitySearchDialog').evaluate(el => getComputedStyle(el, '::backdrop').overflowY), 'hidden');
  await page.getByLabel('Kata kunci', { exact: true }).fill('Bersih');
  await page.getByLabel('Lokasi', { exact: true }).fill('Bandung');
  assert.equal(await page.locator('#list article').count(), 9, 'Typing must not submit');
  await page.getByLabel('Dari tanggal', { exact: true }).fill('2028-02-01');
  await page.getByLabel('Sampai tanggal', { exact: true }).fill('2028-02-01');
  await page.getByRole('button', { name: 'Tampilkan hasil', exact: true }).focus();
  assert(await page.getByRole('button', { name: 'Tampilkan hasil', exact: true }).evaluate(el => { const r = el.getBoundingClientRect(); return r.y >= 0 && r.bottom <= innerHeight && el.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2)); }), 'Modal submit must stay visible and above the sidebar');
  await page.keyboard.press('Enter'); await loaded('2 kegiatan');
  assert(page.url().includes('tanggal_sampai=2028-02-01')); assert.equal(await page.locator('#list article').count(), 2);
  await page.screenshot({ path: path.join(out, 'search-mobile.png'), fullPage: true }); await axe('Combined filters');
  await page.reload(); await loaded('2 kegiatan'); assert.equal(await page.locator('#q').inputValue(), 'Bersih');
  await page.getByRole('link', { name: 'Detail kegiatan: Bersih Pantai', exact: true }).click();
  await page.locator('#registrationStatus').filter({ hasText: 'Menunggu verifikasi' }).waitFor();
  await page.goBack(); await loaded('2 kegiatan');
  await openSearch();
  await page.getByRole('button', { name: 'Atur ulang filter', exact: true }).click(); await loaded('9 kegiatan'); assert.equal(new URL(page.url()).search, '');
  await page.goBack(); await loaded('2 kegiatan'); assert.equal(await page.locator('#tanggal_dari').inputValue(), '2028-02-01');
  await page.goForward(); await loaded('9 kegiatan');
  checks.push('Explicit keyboard submission in the top-layer dialog, 320–1280px and 200% text, URL reload, detail/back, reset and browser Back/Forward retain correct state without timezone shifts');
  await openSearch(); await page.locator('#tanggal_dari').fill('2028-02-03'); await page.locator('#tanggal_sampai').fill('2028-02-01');
  await applySearch();
  assert.equal(await page.locator('#tanggal_sampai').evaluate(el => el.validity.customError), true);
  await page.locator('#tanggal_dari').fill('2028-02-01'); await applySearch(); await loaded('2 kegiatan');
  await page.goto(origin + '/volunova-kegiatan.html?q[]=bad'); await loaded('Filter belum valid'); await axe('Invalid URL filter');
  assert.equal(await page.locator('#q').getAttribute('aria-invalid'), 'true');
  await page.getByRole('button', { name: 'Atur ulang filter', exact: true }).click(); await loaded('9 kegiatan');
  await openSearch(); await page.locator('#q').fill('tidak-ada-hasil'); await applySearch(); await loaded('Kegiatan tidak ditemukan');
  assert.equal(await page.locator('#list article').count(), 0); await axe('No search results');
  await openSearch(); await page.locator('#q').fill('<img src=x onerror="window.injected=true">'); await applySearch(); await loaded('1 kegiatan');
  assert.equal(await page.locator('main img').count(), 0); assert.equal(await page.evaluate(() => window.injected), undefined);
  checks.push('Reversed dates can be corrected from either field; malformed deep links, empty results and hostile HTML show safe and truthful feedback');
  let release, intercepted;
  const held = new Promise(r => { release = r; }), started = new Promise(r => { intercepted = r; });
  await page.route('**/kegiatan.php?*', async route => {
    if (new URL(route.request().url()).searchParams.get('q') === 'slow') {
      intercepted(); await held; try { await route.fulfill({ json: { ok: true, activities: [] } }); } catch {}
    } else await route.continue();
  });
  await openSearch(); await page.locator('#q').fill('slow'); await applySearch(); await started;
  await openSearch(); await page.locator('#q').fill('Donor'); await applySearch(); await loaded('1 kegiatan');
  release(); await page.unroute('**/kegiatan.php?*');
  assert.equal(await page.locator('#list article h2').innerText(), 'Donor Darah');
  await page.route('**/kegiatan.php?*', route => route.abort()); await page.reload();
  await page.locator('#retryActivities:not([hidden])').waitFor(); assert.equal(await page.locator('#list article').count(), 0); await axe('Network failure');
  await page.unroute('**/kegiatan.php?*'); await page.locator('#retryActivities').click(); await loaded('1 kegiatan');
  assert.equal(await page.locator('#q').inputValue(), 'Donor'); assert.equal(await page.locator(':focus').getAttribute('id'), 'resultsHeading');
  checks.push('Late responses cannot replace newer results; failed requests clear stale cards and retry the applied filters with accessible focus recovery');
  const native = await browser.newContext({ javaScriptEnabled: false, storageState: await one.storageState() });
  const np = await native.newPage(); await np.goto(origin + '/volunova-kegiatan.html');
  await np.getByRole('link', { name: 'Gunakan pencarian versi sederhana' }).click();
  await np.getByLabel('Kata kunci', { exact: true }).fill('bersih'); await np.getByLabel('Lokasi', { exact: true }).fill('bandung');
  await np.getByRole('button', { name: 'Cari kegiatan', exact: true }).click(); assert.equal(await np.locator('article').count(), 3);
  const brokenScripts = await browser.newContext({ storageState: await one.storageState() });
  const bp = await brokenScripts.newPage();
  await bp.route('**/assets/js/*.js', route => route.abort());
  await bp.goto(origin + '/volunova-kegiatan.html');
  await bp.getByRole('link', { name: 'Gunakan pencarian versi sederhana' }).click();
  await bp.getByLabel('Kata kunci', { exact: true }).fill('Donor');
  await bp.getByRole('button', { name: 'Cari kegiatan', exact: true }).click();
  assert.equal(await bp.locator('article').count(), 1);
  assert.equal(await np.getByRole('link', { name: 'Riwayat', exact: true }).getAttribute('aria-current'), null);
  // axe menyisipkan JavaScript. Periksa HTML hasil render server yang sama dalam konteks yang mengizinkan skrip.
  await page.goto(np.url()); await openSearch(); await containedInputs(); await axe('Server-rendered GET search');
  await page.getByLabel('Kata kunci', { exact: true }).fill('Donor');
  await page.getByLabel('Lokasi', { exact: true }).fill('');
  await page.getByRole('button', { name: 'Tampilkan hasil', exact: true }).click();
  assert.equal(await page.locator('#activitySearchDialog').isVisible(), false); assert.equal(await page.locator('article').count(), 1);
  const noDialog = await browser.newContext({ storageState: await one.storageState() });
  await noDialog.addInitScript(() => { Object.defineProperty(window, 'HTMLDialogElement', { value: undefined }); });
  const oldPage = await noDialog.newPage(); await oldPage.goto(origin + '/daftar-kegiatan.php');
  assert.equal(await oldPage.locator('#activitySearchDialog').count(), 0);
  await oldPage.getByLabel('Kata kunci', { exact: true }).fill('Donor'); await oldPage.getByRole('button', { name: 'Cari kegiatan', exact: true }).click();
  assert.equal(await oldPage.locator('article').count(), 1); await noDialog.close();
  checks.push('Native GET submission also works inside the enhanced PHP overlay; browsers without dialog support keep the original inline form');
  await np.goto(origin + '/daftar-kegiatan.php?lokasi=Jakarta&tanggal_dari=2028-02-30');
  await page.goto(np.url()); await axe('Server-rendered validation');
  assert.equal(await np.locator('#tanggal_dari').getAttribute('aria-invalid'), 'true');
  await np.goto(origin + '/daftar-kegiatan.php?q=' + encodeURIComponent('<img src=x onerror="window.injected=true">'));
  assert.equal(await np.locator('main img').count(), 0); assert.equal(await np.locator('article').count(), 1);
  runPhp('fail-read'); failedTable = true;
  assert.equal((await one.get('/kegiatan.php?q=Donor')).status(), 500);
  const failedPage = await np.goto(origin + '/daftar-kegiatan.php?q=Donor'); assert.equal(failedPage.status(), 500);
  assert((await np.getByRole('link', { name: 'Coba muat ulang', exact: true }).getAttribute('href')).includes('q=Donor'));
  runPhp('restore-read'); failedTable = false; await np.getByRole('link', { name: 'Coba muat ulang', exact: true }).click(); assert.equal(await np.locator('article').count(), 1);
  checks.push('Native GET fallback works without JavaScript or when script downloads fail, escapes HTML, reports validation and preserves filters on database-failure recovery');
  assert.deepEqual(inspect(), before); assert.deepEqual(errors, []);
  fs.writeFileSync(path.join(out, 'results.json'), JSON.stringify({ browser: browser.version(), checks }, null, 2));
  console.log(JSON.stringify({ passed: checks.length, checks }, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => {
  fs.writeFileSync(path.join(out, 'php-server.log'), log);
  await browser?.close(); await Promise.all(clients.map(c => c.dispose()));
  if (server && server.exitCode === null) { server.kill(); await once(server, 'close'); }
  if (failedTable) runPhp('restore-read');
  if (setup) runPhp('cleanup', baseFixture);
});
