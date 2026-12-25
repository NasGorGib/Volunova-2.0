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
const out = path.join(root, 'tmp/role-tests');
fs.mkdirSync(path.join(out, 'sessions'), { recursive: true });
const php = process.env.VOLUNOVA_PHP_BINARY || (fs.existsSync('D:/PHP/php.exe') ? 'D:/PHP/php.exe' : 'php');
const phpArgs = ['-d', `session.save_path=${path.join(out, 'sessions')}`];
if (execFileSync(php, ['-r', 'echo extension_loaded("mysqli") ? "1" : "0";'], { encoding: 'utf8' }).trim() !== '1' && fs.existsSync(path.join(path.dirname(php), 'ext/php_mysqli.dll'))) {
  phpArgs.push('-d', `extension_dir=${path.join(path.dirname(php), 'ext')}`, '-d', 'extension=mysqli');
}
const database = 'volunova_test_roles_' + Date.now().toString(36);
const env = { ...process.env, VOLUNOVA_DB_NAME: database, VOLUNOVA_TEST_RUN_TOKEN: crypto.randomUUID() };
const legacyEnv = { ...env, VOLUNOVA_DB_NAME: database + '_legacy' };
const fixture = path.join(root, 'tests/backend/roles.php');
const runPhp = (args, useEnv = env) => execFileSync(php, [...phpArgs, fixture, ...args], { env: useEnv, encoding: 'utf8' });
const inspect = (useEnv = env) => JSON.parse(runPhp(['inspect'], useEnv));
const migrate = useEnv => execFileSync(php, [...phpArgs, path.join(root, 'scripts/migrate.php')], { env: useEnv, encoding: 'utf8' });
const checks = [];
const clients = [];
let server, browser, setup = false, legacySetup = false;

(async () => {
  runPhp(['setup-legacy'], legacyEnv); legacySetup = true;
  migrate(legacyEnv); const legacyBefore = inspect(legacyEnv); migrate(legacyEnv);
  assert.equal(legacyBefore.users.length, 10);
  assert(legacyBefore.users.every(user => user.role === null));
  assert.equal(legacyBefore.profiles.length, 1); assert.equal(legacyBefore.registrations.length, 1);
  assert.deepEqual(inspect(legacyEnv), legacyBefore);
  checks.push('Repeatable migration preserves legacy accounts, profiles, and reservations; all old accounts start unselected');
  runPhp(['setup']); setup = true;
  migrate(env); migrate(env);
  assert.equal(inspect().users.find(u => Number(u.id) === 3).role, 'volunteer');
  assert.equal(inspect().users.find(u => Number(u.id) === 4).role, 'organizer');
  checks.push('Fresh schema and repeated migrations preserve previously selected roles');
  const workers = await Promise.all(Array.from({ length: 8 }, (_, i) => promisify(execFile)(php, [...phpArgs, fixture, 'choose', '6', i % 2 ? 'volunteer' : 'organizer'], { env, encoding: 'utf8' })));
  const results = workers.map(w => JSON.parse(w.stdout));
  const winner = inspect().users.find(u => Number(u.id) === 6).role;
  assert.equal(results.filter(r => r.ok).length, 4);
  assert(results.filter(r => r.ok).every(r => r.role === winner));
  assert(results.filter(r => !r.ok).every(r => r.code === 'ROLE_ALREADY_SELECTED'));
  checks.push('Eight concurrent choices commit one permanent role; same-role retries succeed and conflicting choices fail');

  const portFinder = net.createServer();
  await new Promise(resolve => portFinder.listen(0, '127.0.0.1', resolve));
  const port = portFinder.address().port;
  await new Promise(resolve => portFinder.close(resolve));
  const origin = `http://127.0.0.1:${port}`;
  server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'public')], { env, stdio: ['ignore', 'ignore', 'pipe'] });
  let log = ''; server.stderr.on('data', data => { log += data; });
  const anonymous = await request.newContext({ baseURL: origin }); clients.push(anonymous);
  for (let i = 0; i < 40; i++) {
    try { await anonymous.get('/check_session.php', { timeout: 1000 }); break; }
    catch { await new Promise(resolve => setTimeout(resolve, 100)); }
  }
  async function login(id) {
    const client = await request.newContext({ baseURL: origin }); clients.push(client);
    const response = await client.post('/login.php', { data: { login: `roletest${String(id).padStart(2, '0')}`, password: 'Valid123!' } });
    assert.equal(response.status(), 200);
    const session = await (await client.get('/check_session.php')).json();
    return { client, session };
  }
  const one = await login(1), two = await login(2), three = await login(3), four = await login(4);
  const choose = (account, role, extra = {}) => account.client.post('/peran.php', { headers: { 'X-CSRF-Token': account.session.csrfToken }, data: { role, ...extra } });
  assert.equal((await anonymous.get('/peran.php', { maxRedirects: 0 })).status(), 303);
  assert.equal((await anonymous.post('/peran.php', { data: { role: 'organizer' } })).status(), 401);
  assert.equal((await one.client.put('/peran.php', { data: {} })).status(), 405);
  for (const account of [one, two]) {
    assert.equal(account.session.role, null); assert.equal(account.session.roleSelectionRequired, true);
    for (const endpoint of ['/profile.php', '/kegiatan.php']) {
      assert.equal((await (await account.client.get(endpoint)).json()).code, 'ROLE_REQUIRED');
    }
    assert.equal((await (await account.client.post('/daftar_kegiatan.php', { data: { activity_id: 1 } })).json()).code, 'ROLE_REQUIRED');
  }
  assert.equal((await one.client.post('/peran.php', { data: { role: 'volunteer' } })).status(), 403);
  assert.equal((await two.client.post('/peran.php', { headers: { 'X-CSRF-Token': one.session.csrfToken }, data: { role: 'organizer' } })).status(), 403);
  for (const role of [undefined, null, '', 'admin', 'Volunteer', ['organizer'], {}, true, 1, "organizer' OR 1=1"]) assert.equal((await choose(one, role)).status(), 422);
  assert.equal((await one.client.post('/peran.php', { headers: { 'X-CSRF-Token': one.session.csrfToken, 'Content-Type': 'application/json' }, data: '{' })).status(), 422);
  assert.equal(inspect().users.find(u => Number(u.id) === 1).role, null);
  checks.push('API enforces authentication, selected-role gates, allowed methods, CSRF, strict role allowlist, and invalid JSON rejection');
  assert.equal((await choose(two, 'organizer', { user_id: 1 })).status(), 200);
  assert.equal(inspect().users.find(u => Number(u.id) === 1).role, null);
  assert.equal((await choose(two, 'organizer')).status(), 200);
  assert.equal((await choose(two, 'volunteer')).status(), 409);
  assert.equal((await (await two.client.get('/check_session.php')).json()).role, 'organizer');
  assert.equal((await two.client.get('/peran.php', { maxRedirects: 0 })).headers().location, 'volunova-home.html');
  const reservations = inspect().registrations;
  for (const account of [two, four]) {
    const response = await account.client.post('/daftar_kegiatan.php', { headers: { 'X-CSRF-Token': account.session.csrfToken }, data: { activity_id: 1, role: 'volunteer' } });
    assert.equal(response.status(), 403); assert.equal((await response.json()).code, 'ROLE_FORBIDDEN');
    assert.equal((await account.client.get('/kegiatan.php?id=1')).status(), 200);
  }
  assert.deepEqual(inspect().registrations, reservations);
  checks.push('Role selection uses the session owner, is idempotent, cannot be changed, and blocks Organizer registration without changing quota');
  const existingProfile = inspect().profiles[0]; delete existingProfile.user_id; delete existingProfile.updated_at;
  await three.client.post('/profile.php', { data: { ...existingProfile, nim: '103012400003', role: 'organizer' } });
  assert.equal(inspect().users.find(u => Number(u.id) === 3).role, 'volunteer');
  runPhp(['clear-role']);
  assert.equal((await (await three.client.get('/check_session.php')).json()).role, null);
  assert.equal((await (await three.client.get('/kegiatan.php')).json()).code, 'ROLE_REQUIRED');
  checks.push('Unrelated profile fields cannot change permissions; existing sessions re-read role from the database');
  const signUp = await anonymous.post('/register.php', { data: { name: 'newroleaccount', email: 'newrole@example.test', password: 'Valid123!', password_confirmation: 'Valid123!', role: 'organizer' } });
  assert.equal(signUp.status(), 200);
  const signIn = await anonymous.post('/login.php', { data: { login: 'newroleaccount', password: 'Valid123!' } });
  assert.equal((await signIn.json()).roleSelectionRequired, true);
  assert.equal((await (await anonymous.get('/check_session.php')).json()).role, null);
  checks.push('New manual registration starts unselected even when a client submits a forged role field');

  const edge = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
  browser = await chromium.launch({ executablePath: process.env.VOLUNOVA_BROWSER_PATH || (fs.existsSync(edge) ? edge : undefined), headless: true });
  const context = await browser.newContext({ storageState: await one.client.storageState() });
  const page = await context.newPage(); const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(origin + '/volunova-home.html'); await page.waitForURL('**/peran.php');
  async function axe(label, target = page) {
    const result = await new AxeBuilder({ page: target }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
    assert.deepEqual(result.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) })), [], label);
    checks.push('axe: ' + label);
  }
  for (const width of [320, 390, 768, 1280]) {
    await page.setViewportSize({ width, height: 844 });
    await page.evaluate(() => document.fonts.ready);
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  }
  for (const width of [320, 1280]) {
    await page.setViewportSize({ width, height: 844 });
    const style = await page.addStyleTag({ content: 'html { font-size: 200%; }' });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); await style.evaluate(el => el.remove());
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await axe('Role selection');
  await page.screenshot({ path: path.join(out, 'role-mobile.png'), fullPage: true });
  await page.getByRole('button', { name: 'Simpan peran dan lanjutkan' }).click();
  assert.equal(await page.locator('#roleVolunteer').evaluate(el => el === document.activeElement), true);
  assert.equal(await page.locator('#roleVolunteer').getAttribute('aria-invalid'), 'true');
  await axe('Role required error');
  await page.keyboard.press('Space');
  await page.keyboard.press('ArrowDown');
  assert.equal(await page.locator('#roleOrganizer').isChecked(), true);
  await page.keyboard.press('ArrowUp');
  assert.equal(await page.locator('#roleVolunteer').isChecked(), true);
  assert.equal(await page.locator('#roleError').isVisible(), false);
  await page.keyboard.press('Tab'); await page.keyboard.press('Enter');
  await page.waitForURL('**/volunova-home.html');
  await page.getByText('Peran akun: Volunteer', { exact: true }).waitFor();
  await page.goto(origin + '/volunova-profile.html'); await page.locator('#badges').getByText('Volunteer', { exact: true }).waitFor();
  const loginAgain = await login(1); assert.equal(loginAgain.session.role, 'volunteer');
  checks.push('Unselected home redirects to role selection; keyboard choice persists across reload/login and appears on the profile');

  const newContext = await browser.newContext();
  const newPage = await newContext.newPage();
  await newPage.goto(origin + '/volunova-login.html');
  await newPage.locator('#login').fill('newroleaccount');
  await newPage.locator('#password').fill('Valid123!');
  await newPage.getByRole('button', { name: 'Masuk', exact: true }).click();
  await newPage.waitForURL('**/peran.php');
  await newPage.locator('#roleOrganizer').check();
  await newPage.locator('#saveRole').click();
  await newPage.waitForURL('**/volunova-home.html');
  await newPage.getByText('Peran akun: Organizer', { exact: true }).waitFor();
  checks.push('The real login form directs a new account through Organizer selection to its home');

  const organizerContext = await browser.newContext({ storageState: await two.client.storageState() });
  const organizerPage = await organizerContext.newPage();
  await organizerPage.goto(origin + '/volunova-home.html'); await organizerPage.getByRole('heading', { name: 'Kelola kegiatan relawan Anda.' }).waitFor();
  await axe('Organizer home', organizerPage);
  assert.equal(await organizerPage.getByRole('button', { name: 'Riwayat', exact: true }).count(), 0);
  await organizerPage.setViewportSize({ width: 390, height: 844 });
  await organizerPage.goto(origin + '/volunova-kegiatan-detail.html?id=1');
  await organizerPage.getByText('Pendaftaran kegiatan hanya tersedia untuk akun Volunteer.', { exact: false }).waitFor();
  assert.equal(await organizerPage.locator('#registrationForm').count(), 0);
  await axe('Organizer read-only detail', organizerPage);
  await organizerPage.screenshot({ path: path.join(out, 'organizer-detail-mobile.png'), fullPage: true });
  checks.push('Organizer sees a truthful welcome and read-only activity details without Volunteer registration controls');
  await organizerPage.route('**/check_session.php', route => route.fulfill({ status: 500, contentType: 'application/json', body: JSON.stringify({ ok: false }) }));
  await organizerPage.goto(origin + '/volunova-home.html');
  await organizerPage.getByRole('button', { name: 'Coba lagi', exact: true }).waitFor();
  assert(organizerPage.url().endsWith('/volunova-home.html'));
  await organizerPage.unroute('**/check_session.php');
  await organizerPage.getByRole('button', { name: 'Coba lagi', exact: true }).click();
  await organizerPage.getByRole('heading', { name: 'Kelola kegiatan relawan Anda.' }).waitFor();
  assert.equal(await organizerPage.locator('nav.sidebar').count(), 1);
  await organizerPage.route('**/check_session.php', route => route.fulfill({ status: 401, contentType: 'application/json', body: JSON.stringify({ ok: false }) }));
  await organizerPage.goto(origin + '/volunova-home.html');
  await organizerPage.waitForURL('**/volunova-login.html');
  await organizerPage.unroute('**/check_session.php');
  checks.push('A session lookup failure offers retry without redirect loops or duplicate navigation');

  const nativeAccount = await login(7);
  const nativeContext = await browser.newContext({ javaScriptEnabled: false, storageState: await nativeAccount.client.storageState() });
  const nativePage = await nativeContext.newPage();
  await nativePage.goto(origin + '/peran.php');
  await nativePage.locator('#roleOrganizer').check();
  await nativePage.getByRole('button', { name: 'Simpan peran dan lanjutkan' }).click();
  await nativePage.waitForURL('**/volunova-home.html');
  assert.equal(inspect().users.find(u => Number(u.id) === 7).role, 'organizer');
  const invalidNative = await login(10);
  const invalidResponse = await invalidNative.client.post('/peran.php', { form: { role: 'admin', csrf_token: invalidNative.session.csrfToken } });
  assert.equal(invalidResponse.status(), 422);
  const invalidHtml = await invalidResponse.text();
  assert(invalidHtml.includes('Pilih Volunteer atau Organizer')); assert(invalidHtml.includes('aria-invalid="true"'));
  checks.push('Native form POST works without JavaScript and renders server validation errors as HTML');

  const retryAccount = await login(8);
  const retryContext = await browser.newContext({ storageState: await retryAccount.client.storageState() });
  const retryPage = await retryContext.newPage();
  await retryPage.goto(origin + '/peran.php');
  await retryPage.locator('#roleOrganizer').check();
  let sent = 0;
  await retryPage.route('**/peran.php', async route => {
    if (route.request().method() !== 'POST') return route.continue();
    sent++;
    await route.fetch(); await route.abort('failed');
  });
  await retryPage.locator('#saveRole').click();
  await retryPage.locator('#roleError').waitFor();
  assert.equal(inspect().users.find(u => Number(u.id) === 8).role, 'organizer');
  assert.equal(await retryPage.locator('#roleOrganizer').isChecked(), true);
  assert.equal(await retryPage.locator('#saveRole').isEnabled(), true);
  assert.equal(await retryPage.locator('#roleError').evaluate(el => el === document.activeElement), true);
  await axe('Lost response recovery', retryPage);
  await retryPage.unroute('**/peran.php');
  await retryPage.locator('#saveRole').click(); await retryPage.waitForURL('**/volunova-home.html');
  assert.equal(sent, 1);
  checks.push('A lost success response preserves the choice, restores controls/focus, and retries safely');
  assert.deepEqual(errors, []);
  fs.writeFileSync(path.join(out, 'php-server.log'), log);
  fs.writeFileSync(path.join(out, 'results.json'), JSON.stringify({ browser: browser.version(), checks }, null, 2));
  console.log(JSON.stringify({ passed: checks.length, checks }, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => {
  await browser?.close();
  await Promise.all(clients.map(client => client.dispose()));
  if (server && server.exitCode === null) { server.kill(); await once(server, 'close'); }
  if (setup) runPhp(['cleanup']);
  if (legacySetup) runPhp(['cleanup'], legacyEnv);
});
