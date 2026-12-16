const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');
const { default: AxeBuilder } = require('@axe-core/playwright');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const publicRoot = path.join(root, 'public');
const phase = process.argv[2] || 'before';
const out = path.join(root, 'tmp/web-audit', phase);
let auditBrowser;
fs.mkdirSync(out, { recursive: true });
const pages = ['landing', 'login', 'register', 'home', 'kegiatan', 'kegiatan-detail', 'profile'];
const profile = { nama_lengkap: 'Budi Santoso', nim: '103012400095', universitas: 'Telkom University', jurusan: 'Informatika', telepon: '081234567890', domisili: 'Bandung' };
const account = { username: 'budi_santoso', email: 'budi@example.test' };
const activity = {
  id: 1, judul: 'Kegiatan Contoh Volunova', ringkas: 'Ringkasan kegiatan volunteering.',
  deskripsi: 'Deskripsi kegiatan volunteering.\n\nInformasi untuk peserta.',
  tanggal_label: '15/01/2027', waktu_label: '08:00 - 12:00 WIB', lokasi: 'Bandung',
  organizer: 'Organizer Contoh', batas_pendaftaran_label: '14/01/2027 08:00 WIB',
  kuota: 30, sisa_kuota: 30, pendaftaran_dibuka: true, pendaftaran: null
};
const server = http.createServer((req, res) => {
  const url = new URL(req.url, 'http://localhost');
  const file = path.resolve(publicRoot, '.' + decodeURIComponent(url.pathname));
  const ext = path.extname(file);
  if (!file.startsWith(publicRoot + path.sep) || !['.html', '.css', '.js', '.woff2'].includes(ext) || !fs.existsSync(file)) {
    res.writeHead(404); res.end(); return;
  }
  res.setHeader('Content-Type', { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.woff2': 'font/woff2' }[ext]);
  res.end(fs.readFileSync(file));
});

(async () => {
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const origin = `http://127.0.0.1:${server.address().port}`;
  const edgePath = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
  const executablePath = process.env.VOLUNOVA_BROWSER_PATH || (fs.existsSync(edgePath) ? edgePath : undefined);
  const browser = auditBrowser = await chromium.launch({ executablePath, headless: true });
  fs.writeFileSync(path.join(out, 'run-info.json'), JSON.stringify({ browser: browser.version(), mockedBackend: true }, null, 2));
  const context = await browser.newContext();
  await context.route('**/*', async route => {
    const req = route.request(), url = new URL(req.url());
    if (url.origin !== origin) { await route.abort(); return; }
    if (url.pathname.endsWith('.php')) {
      let data;
      let status = 200;
      if (url.pathname.endsWith('check_session.php')) data = { loggedIn: true, nama: account.username, role: 'volunteer', roleSelectionRequired: false, csrfToken: 'a'.repeat(64) };
      else if (url.pathname.endsWith('profile.php')) data = req.method() === 'POST' ? { ok: true, profile: req.postDataJSON(), message: 'Profil berhasil disimpan.' } : { ok: true, account, profile, complete: true };
      else if (url.pathname.endsWith('daftar_kegiatan.php')) {
        activity.pendaftaran = { id: 1, status: 'pending' };
        data = { ok: true, message: 'Pengajuan pendaftaran berhasil dikirim. Menunggu verifikasi Organizer.', activity, registration: activity.pendaftaran };
        status = 201;
      }
      else if (url.pathname.endsWith('kegiatan.php')) {
        if (url.searchParams.has('id') && url.searchParams.get('id') !== '1') {
          data = { ok: false, message: 'Kegiatan tidak ditemukan.', code: 'ACTIVITY_NOT_FOUND' }; status = 404;
        } else data = url.searchParams.has('id') ? { ok: true, activity } : { ok: true, activities: [activity] };
      }
      else if (url.pathname.endsWith('logout.php')) data = { ok: true };
      else data = { ok: false, message: 'Contoh respons gagal untuk pengujian antarmuka.' };
      await route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(data) }); return;
    }
    await route.continue();
  });
  const results = [];
  for (const name of pages) {
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    for (const width of [320, 390, 768, 1280]) {
      await page.setViewportSize({ width, height: width === 1280 ? 720 : 844 });
      await page.goto(`${origin}/volunova-${name}.html${name === 'kegiatan-detail' ? '?id=1' : ''}`);
      if (name === 'profile') await page.locator('#pName').filter({ hasText: 'Budi' }).waitFor();
      if (!['landing', 'login', 'register'].includes(name)) await page.locator('body:not(.pending)').waitFor();
      if (name === 'kegiatan') await page.locator('#list article').waitFor();
      if (name === 'kegiatan-detail') await page.locator('#registrationForm').waitFor();
      await page.evaluate(() => document.fonts.ready);
      const layout = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        viewport: innerWidth,
        top: document.querySelector('main, .card').getBoundingClientRect().top + scrollY,
        overflowing: [...document.querySelectorAll('body *')].filter(el => {
          const r = el.getBoundingClientRect();
          return r.width && getComputedStyle(el).position !== 'fixed' && (r.right > innerWidth + 1 || r.left < -1);
        }).slice(0, 8).map(el => el.tagName + '.' + el.className),
        externalResources: performance.getEntriesByType('resource').filter(r => !r.name.startsWith(location.origin)).map(r => r.name),
      }));
      const result = { name, width, ...layout, errors };
      if (width === 390 || width === 1280) {
        const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
        result.violations = axe.violations.map(v => ({ id: v.id, impact: v.impact, count: v.nodes.length, examples: v.nodes.slice(0, 3).map(n => ({ target: n.target, summary: n.failureSummary })) }));
        await page.screenshot({ path: path.join(out, `${name}-${width === 390 ? 'mobile' : 'desktop'}.png`), fullPage: true });
      }
      results.push(result);
    }
    if (name === 'register') {
      await page.setViewportSize({ width: 667, height: 375 });
      await page.reload();
      await page.screenshot({ path: path.join(out, 'register-landscape.png'), fullPage: true });
      results.push({ name, landscapeTop: await page.locator('main, .card').first().evaluate(el => el.getBoundingClientRect().top + scrollY) });
    }
    await page.close();
  }
  fs.writeFileSync(path.join(out, 'results.json'), JSON.stringify(results, null, 2));
  console.log(JSON.stringify(results.filter(r => r.width === 390 || r.scrollWidth > r.viewport || r.landscapeTop !== undefined), null, 2));
  if (phase === 'after') {
    assert(results.every(r => !r.width || r.scrollWidth <= r.viewport), 'Horizontal overflow');
    assert(results.every(r => !r.errors?.length), 'JavaScript error');
    assert(results.every(r => !r.violations?.length), 'axe violation');
    const checks = [];
    const page = await context.newPage();
    const goto = async name => {
      await page.goto(`${origin}/volunova-${name}.html${name === 'kegiatan-detail' ? '?id=1' : ''}`);
      if (!['landing', 'login', 'register'].includes(name)) await page.locator('body:not(.pending)').waitFor();
      if (name === 'profile') await page.locator('#pName').filter({ hasText: 'Budi' }).waitFor();
      if (name === 'kegiatan') await page.locator('#list article').waitFor();
      if (name === 'kegiatan-detail') await page.locator('#registrationForm').waitFor();
      await page.evaluate(() => document.fonts.ready);
    };
    for (const name of pages) {
      for (const width of [320, 1280]) {
        await page.setViewportSize({ width, height: width === 320 ? 568 : 720 });
        await goto(name);
        await page.addStyleTag({ content: 'html { font-size: 200%; }' });
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${name}: overflow at 200% text/${width}px`);
      }
      checks.push(`${name}: no horizontal overflow with 200% text at 320px/1280px`);
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await goto('home');
    await page.keyboard.press('Tab');
    assert.equal(await page.locator(':focus').getAttribute('class'), 'skip-link');
    await page.keyboard.press('Enter');
    assert.equal(await page.locator(':focus').getAttribute('id'), 'main-content');
    assert.equal(await page.locator('.logo-btn').getAttribute('aria-current'), 'page');
    await page.getByRole('link', { name: 'Riwayat', exact: true }).focus();
    assert.equal(await page.locator(':focus').getAttribute('href'), 'riwayat-kegiatan.php');
    assert.equal(await page.getByRole('button', { name: 'Peringkat', exact: true }).count(), 0);
    checks.push('Skip link, current page, and history keyboard focus work without a ranking menu');

    await goto('login');
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    assert.equal(await page.locator(':focus').getAttribute('id'), 'login');
    assert.equal(await page.locator('#login').getAttribute('aria-invalid'), 'true');
    assert.equal(await page.locator('#login').getAttribute('aria-describedby'), 'loginError');
    await page.locator('#login').fill('budi_santoso');
    assert.equal(await page.locator('#login').getAttribute('aria-invalid'), null);
    await page.locator('#toggle').focus();
    await page.keyboard.press('Space');
    assert.equal(await page.locator('#password').getAttribute('type'), 'text');
    assert.equal(await page.locator('#toggle').getAttribute('aria-pressed'), 'true');
    await page.keyboard.press('Space');
    assert.equal(await page.locator('#password').getAttribute('type'), 'password');
    await page.locator('#password').fill('Valid123!');
    const loginRequest = page.waitForRequest(r => r.url().endsWith('/login.php'));
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
    assert.deepEqual((await loginRequest).postDataJSON(), { login: 'budi_santoso', password: 'Valid123!' });
    await page.locator('#status.fail').waitFor();
    assert.equal(await page.locator('#submitBtn').isEnabled(), true);
    checks.push('Login validation focus, description, error clearing, password toggle, JSON payload, and failed-submit recovery');

    await goto('register');
    await page.locator('#submitBtn').click();
    assert.equal(await page.locator(':focus').getAttribute('id'), 'name');
    await page.locator('#name').fill('budi_santoso');
    await page.locator('#email').fill('budi@example.test');
    await page.locator('#password').fill('Valid123!');
    await page.locator('#password_confirmation').fill('Different123!');
    await page.locator('#submitBtn').click();
    assert.equal(await page.locator(':focus').getAttribute('id'), 'password_confirmation');
    await page.locator('#password_confirmation').fill('Valid123!');
    const registrationRequest = page.waitForRequest(r => r.url().endsWith('/register.php'));
    await page.locator('#submitBtn').click();
    assert.deepEqual((await registrationRequest).postDataJSON(), { name: 'budi_santoso', email: 'budi@example.test', password: 'Valid123!', password_confirmation: 'Valid123!' });
    await page.locator('#status.fail').waitFor();
    checks.push('Registration validation, confirmation focus and unchanged JSON payload');

    await goto('profile');
    await page.locator('#editBtn').click();
    assert.equal(await page.locator(':focus').getAttribute('id'), 'f_nama_lengkap');
    await page.locator('#f_nim').fill('');
    await page.locator('#saveBtn').click();
    assert.equal(await page.locator(':focus').getAttribute('id'), 'f_nim');
    assert.equal(await page.locator('#f_nim').getAttribute('inputmode'), 'numeric');
    const unobscured = await page.locator('#f_nim').evaluate(el => {
      const r = el.getBoundingClientRect(), nav = document.querySelector('.sidebar').getBoundingClientRect();
      return r.top >= 0 && r.bottom < nav.top;
    });
    assert(unobscured, 'Focused NIM is hidden behind the fixed mobile navigation');
    const profileAxe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
    assert.equal(profileAxe.violations.length, 0, JSON.stringify(profileAxe.violations.map(v => v.id)));
    await page.locator('#cancelBtn').click();
    assert.equal(await page.locator(':focus').getAttribute('id'), 'editBtn');
    await page.locator('#editBtn').click();
    await page.locator('#f_domisili').fill('Jakarta');
    await page.locator('#saveBtn').click();
    await page.locator('#form[hidden]').waitFor({ state: 'attached' });
    assert.equal(await page.locator(':focus').getAttribute('id'), 'editBtn');
    await page.getByRole('status').filter({ hasText: 'Profil berhasil disimpan.' }).waitFor();
    checks.push('Profile edit, validation, unobscured focus, cancel/save focus return, and axe in invalid edit state');

    await page.route('**/profile.php', route => route.fulfill({ contentType: 'application/json', body: JSON.stringify({ ok: true, account, profile: null, complete: false }) }));
    await goto('profile');
    assert.equal(await page.locator('#form').isVisible(), true);
    assert.equal(await page.locator('#cancelBtn').isVisible(), false);
    assert.equal(await page.locator('input[required]').count(), 6);
    checks.push('Incomplete profile still opens required form with the existing rules');
    await page.unroute('**/profile.php');

    await goto('kegiatan-detail');
    await page.getByRole('button', { name: 'Daftar Kegiatan Ini' }).click();
    await page.locator('#registrationStatus').filter({ hasText: 'berhasil dikirim' }).waitFor();
    await page.reload();
    await page.locator('#registrationStatus').filter({ hasText: 'Menunggu verifikasi' }).waitFor();
    await page.goto(`${origin}/volunova-kegiatan-detail.html?id=999`);
    await page.getByRole('heading', { name: 'Kegiatan tidak ditemukan' }).waitFor();
    checks.push('Registration status persists on reload; invalid activity displays the existing fallback');

    await page.route('**/check_session.php', route => route.fulfill({ contentType: 'application/json', body: JSON.stringify({ loggedIn: false }) }));
    await page.goto(`${origin}/volunova-home.html`);
    await page.waitForURL('**/volunova-login.html');
    checks.push('Existing unauthenticated redirect preserved');
    await page.unroute('**/check_session.php');

    await page.emulateMedia({ reducedMotion: 'reduce' });
    await goto('home');
    assert.equal(await page.evaluate(() => getComputedStyle(document.documentElement).scrollBehavior), 'auto');
    assert.equal(await page.locator('#toast').evaluate(el => getComputedStyle(el).transitionDuration), '0s');
    await page.emulateMedia({ forcedColors: 'active' });
    await page.locator('.logo-btn').focus();
    assert.notEqual(await page.locator('.logo-btn').evaluate(el => getComputedStyle(el).outlineStyle), 'none');
    checks.push('Reduced motion and forced-colors focus support');

    fs.writeFileSync(path.join(out, 'interaction-checks.json'), JSON.stringify(checks, null, 2));
    console.log('Additional checks passed:', JSON.stringify(checks, null, 2));
    await page.close();
  }
  await browser.close();
})().catch(e => { console.error(e); process.exitCode = 1; }).finally(async () => { await auditBrowser?.close(); server.close(); });
