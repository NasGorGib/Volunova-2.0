const { chromium, request } = require('playwright');
const { default: AxeBuilder } = require('@axe-core/playwright');
const { execFileSync, spawn } = require('node:child_process');
const { once } = require('node:events');
const fs = require('node:fs'), path = require('node:path'), net = require('node:net'), crypto = require('node:crypto');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..'), out = path.join(root, 'tmp/sidebar-tests');
fs.mkdirSync(path.join(out, 'sessions'), { recursive: true });
const php = process.env.VOLUNOVA_PHP_BINARY || 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
const phpArgs = ['-d', `session.save_path=${path.join(out, 'sessions')}`];
const env = { ...process.env, VOLUNOVA_DB_NAME: 'volunova_test_organizer_adminusers_sidebar_' + Date.now().toString(36), VOLUNOVA_TEST_RUN_TOKEN: crypto.randomUUID() };
const base = path.join(root, 'tests/backend/organizer.php'), fixture = path.join(root, 'tests/backend/admin-users.php');
const run = (mode, source = fixture) => execFileSync(php, [...phpArgs, source, mode], { env, encoding: 'utf8' });
let setup = false, server, browser, log = '';
const clients = [], checks = [], visited = [], errors = [];
(async () => {
  run('setup', base); setup = true; run('configure');
  const finder = net.createServer(); await new Promise(r => finder.listen(0, '127.0.0.1', r)); const port = finder.address().port; await new Promise(r => finder.close(r));
  const origin = `http://127.0.0.1:${port}`;
  server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'public')], { env, stdio: ['ignore','ignore','pipe'] }); server.stderr.on('data', b => { log += b; });
  const anonymous = await request.newContext({ baseURL: origin }); clients.push(anonymous);
  for (let i = 0; i < 40; i++) { try { await anonymous.get('/check_session.php', { timeout: 1000 }); break; } catch { await new Promise(r => setTimeout(r, 100)); } }
  async function login(name) {
    const client = await request.newContext({ baseURL: origin }); clients.push(client);
    assert.equal((await client.post('/login.php', { data: { login: name, password: 'Valid123!' } })).status(), 200);
    return client;
  }
  const organizer = await login('orgone01');
  const csrf = (await (await organizer.get('/check_session.php')).json()).csrfToken;
  const date = new Date(Date.now() + 30 * 86400000).toISOString().slice(0,10);
  const draft = await organizer.post('/tambah-kegiatan.php', { headers: { 'X-CSRF-Token': csrf }, data: { judul: 'Sidebar draft', ringkas: 'Ringkasan uji.', deskripsi: 'Deskripsi kegiatan uji.', lokasi: 'Bandung', kuota: 10, mulai_at: date + 'T08:00', creation_token: crypto.randomBytes(32).toString('hex') } });
  assert.equal(draft.status(), 201, await draft.text()); const draftId = (await draft.json()).activity.id;
  const unchanged = run('inspect');
  browser = await chromium.launch({ executablePath: process.env.VOLUNOVA_BROWSER_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', headless: true });
  const matrix = {
    volunteer03: ['volunova-home.html','volunova-profile.html','verifikasi-akun.php','volunova-kegiatan.html','volunova-kegiatan-detail.html?id=13','daftar-kegiatan.php','riwayat-kegiatan.php','riwayat-kegiatan.php?filter=invalid','notifikasi.php'],
    orgone01: ['volunova-home.html','volunova-profile.html','verifikasi-akun.php','volunova-kegiatan.html','volunova-kegiatan-detail.html?id=13','daftar-kegiatan.php','kegiatan-saya.php',`kegiatan-saya.php?id=${draftId}`,'tambah-kegiatan.php',`ubah-kegiatan.php?id=${draftId}`,`hapus-kegiatan.php?id=${draftId}`,'pendaftar-kegiatan.php?activity_id=10','pendaftar-kegiatan.php?activity_id=10&registration_id=2','kehadiran-kegiatan.php?activity_id=10','kehadiran-kegiatan.php?activity_id=10&registration_id=2','kegiatan-saya.php?id=999999','notifikasi.php'],
    adminone01: ['admin.php','admin.php?filter=pending','admin.php?id=15','admin-pengguna.php','admin-pengguna.php?id=3','admin-monitoring.php','admin-monitoring.php?id=10','admin-pengguna.php?id=999999','notifikasi.php']
  };
  async function visibleLogout(page) {
    const button = page.getByRole('button', { name:'Keluar', exact:true }); await button.waitFor({state:'visible'}); assert.equal(await button.count(), 1, page.url());
    const form = button.locator('..'); assert.equal(await form.getAttribute('method'), 'post'); assert.equal(await form.getAttribute('action'), 'logout.php');
    assert.match(await form.locator('[name=csrf_token]').inputValue(), /^[a-f0-9]{64}$/);
    await button.evaluate(el=>el.blur()); await button.focus();
    const geometry=await button.evaluate(el => { const r=el.getBoundingClientRect(), hit=document.elementFromPoint(r.x+r.width/2,r.y+r.height/2); return {x:r.x,y:r.y,width:r.width,height:r.height,right:r.right,bottom:r.bottom,viewport:[innerWidth,innerHeight],hit:hit?.outerHTML,visible:r.width>=32 && r.height>=48 && r.x>=0 && r.right<=innerWidth+1 && r.y>=0 && r.bottom<=innerHeight+1 && el.contains(hit)}; });
    if(!geometry.visible) await page.screenshot({path:path.join(out,'clipped-debug.png'),fullPage:true});
    assert(geometry.visible, page.url()+' logout clipped/covered '+JSON.stringify(geometry));
  }
  const navSelectors = '.sidebar > .logo-btn, .sidebar > .nav-item, .sidebar > .nav-group > :is([data-nav-toggle],[data-nav-static]):not([hidden]), .sidebar > .sidebar-logout > button';
  async function navSnapshot(page, native = false) {
    // Navigasi PHP bawaan sudah dimuat. Hindari menjadwalkan pemeriksaan berulang
    // di peramban saat JavaScript dinonaktifkan pada konteks uji ini.
    if (!native) await page.waitForFunction(() => document.fonts.status === 'loaded', null, {timeout:10000});
    const snapshot=await page.locator(navSelectors).evaluateAll(items => items.map(el => {
      const r = el.getBoundingClientRect();
      const icon=el.querySelector('svg'),iconRect=icon?.getBoundingClientRect();
      const iconVisible=!!iconRect&&iconRect.width>=16&&iconRect.height>=16&&getComputedStyle(icon).visibility!=='hidden'&&getComputedStyle(icon).display!=='none';
      return { label: el.getAttribute('aria-label') || el.textContent.trim().replace(/\s+/g, ' '), rect: [r.x,r.y,r.width,r.height],iconVisible };
    }));
    assert(snapshot.every(item=>item.iconVisible),'Sidebar icon disappeared on '+page.url()+': '+JSON.stringify(snapshot));
    return snapshot;
  }
  function sameNavigation(actual, expected, label) {
    assert.deepEqual(actual.map(item=>item.label),expected.map(item=>item.label),label+' navigation order');
    actual.forEach((item,index)=>item.rect.forEach((value,axis)=>assert(Math.abs(value-expected[index].rect[axis])<=1,label+' '+item.label+' position/size '+axis+': '+JSON.stringify({actual:item.rect,expected:expected[index].rect}))));
  }
  const viewports = [{width:1280,height:844},{width:390,height:844},{width:320,height:568},{width:320,height:844,zoom:true},{width:1280,height:360}];
  async function visibleHeader(page) {
    const header=page.locator('[data-account-header]'), link=header.locator('a[href="notifikasi.php"]');
    assert.equal(await header.count(),1);assert.equal(await link.count(),1);assert.equal(await page.locator('.sidebar a[href="notifikasi.php"]').count(),0);
    assert(await link.isVisible());assert.equal(await link.locator('svg').count(),1);assert.equal(await header.locator('.notification-badge').count(),1);
    assert.equal(await header.locator('.current-account a,.current-account button,.current-account [tabindex]').count(),0);
    if(await header.locator('.account-role').innerText()==='Volunteer') {
      assert.deepEqual(await page.locator('.sidebar a,.sidebar button').allTextContents(),['Beranda','Profil','Kegiatan','Riwayat','Keluar'],'Volunteer navigation order on '+page.url());
      const activityLink=page.locator('.sidebar').getByRole('link',{name:'Kegiatan',exact:true});
      assert.equal(await activityLink.getAttribute('href'),'volunova-kegiatan.html');
      assert.equal(await page.locator('.sidebar [data-nav-toggle]').count(),0,'Volunteer Kegiatan is a direct link');
      if(['/volunova-kegiatan.html','/volunova-kegiatan-detail.html','/daftar-kegiatan.php'].some(p=>new URL(page.url()).pathname.endsWith(p)))assert.equal(await activityLink.getAttribute('aria-current'),'page');
    }
    if(await header.locator('.account-role').innerText()==='Admin') {
      assert.deepEqual(await page.locator('.sidebar a,.sidebar button').allTextContents(),['Beranda','Profil','Publikasi','Pengguna','Monitoring','Keluar'],'Admin menu must not regain Dashboard: '+page.url());
      assert.equal(await page.locator('.sidebar a[href="admin.php"]').count(),1);
      const currentUrl=new URL(page.url());
      if(currentUrl.pathname.endsWith('/admin.php')&&!currentUrl.searchParams.has('id')&&!currentUrl.searchParams.has('filter'))assert.equal(await page.locator('.sidebar .logo-btn').getAttribute('aria-current'),'page');
    }
    assert(await link.locator('svg').evaluate(el=>{const r=el.getBoundingClientRect();return r.width>=16&&r.height>=16&&getComputedStyle(el).visibility!=='hidden';}),'Notification icon disappears on '+page.url());
    if(new URL(page.url()).pathname.endsWith('/notifikasi.php'))assert.equal(await link.getAttribute('aria-current'),'page');
    for(const selector of ['link[href*="css/volunova-app.css"]','script[src*="js/volunova-app.js"]']) {
      assert.equal(await page.locator(selector).count(),1);const attribute=selector.startsWith('link')?'href':'src';
      assert.equal(new URL(await page.locator(selector).getAttribute(attribute),page.url()).searchParams.get('v'),'20270101-organizer-ui','Mixed asset version on '+page.url());
    }
  }
  for (const [name, routes] of Object.entries(matrix)) {
    const client = name === 'orgone01' ? organizer : await login(name);
    const context = await browser.newContext({ storageState: await client.storageState() }), page = await context.newPage(); page.on('pageerror', e => errors.push(name+': '+e.message));
    const reference = [];
    for (const route of routes) {
      console.log('Sidebar geometry:',name,route);
      await page.goto(origin+'/'+route); await visibleLogout(page); assert.equal(await page.locator('.sidebar').count(),1);
      await visibleHeader(page);
      for (const [index, viewport] of viewports.entries()) {
        await page.setViewportSize({width:viewport.width,height:viewport.height});
        const zoom=viewport.zoom ? await page.addStyleTag({content:'html{font-size:200%}'}) : null;
        await visibleLogout(page);
        await visibleHeader(page);
        const before = await navSnapshot(page);
        if (!reference[index]) reference[index]=before;
        sameNavigation(before,reference[index],name+' '+route+' '+JSON.stringify(viewport));
        const trigger=page.locator('.sidebar [data-nav-toggle]');
        if(await trigger.count()) {
          await trigger.click();
          sameNavigation(await navSnapshot(page),before,'Opening submenu on '+route+' '+JSON.stringify(viewport));
          assert.deepEqual(await page.locator('#organizer-submenu a').allTextContents(),['Tambah Kegiatan','Kegiatan Saya','Daftar kegiatan']);
          for(const link of await page.locator('#organizer-submenu a').all()) {
            await link.focus();
            assert(await link.evaluate(el=>{const r=el.getBoundingClientRect();return r.top>=0&&r.bottom<=innerHeight&&r.left>=0&&r.right<=innerWidth&&el.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2));}),'Submenu link fits and remains clickable');
          }
          await trigger.click();
          sameNavigation(await navSnapshot(page),before,'Closing submenu on '+route+' '+JSON.stringify(viewport));
        }
        if(zoom) await zoom.evaluate(el=>el.remove());
      }
      await page.setViewportSize({width:1280,height:844}); visited.push(name+': '+route);
    }
    checks.push(name+': one functional POST/CSRF logout across '+routes.length+' pages/states on desktop and mobile');
    checks.push(name+': every main sidebar control keeps its order, coordinates and size across all routes, 320/390/1280px, 200% text and submenu open/close');
    for(const viewport of [{width:320,height:568},{width:1280,height:360}]) { await page.setViewportSize(viewport); await visibleLogout(page); }
    await page.setViewportSize({width:320,height:844}); const zoom=await page.addStyleTag({content:'html{font-size:200%}'}); await visibleLogout(page); assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)); await zoom.evaluate(el=>el.remove());
    await page.setViewportSize({width:390,height:844});
    for(let index=0;index<await page.locator('.sidebar > a').count();index++) {
      await page.locator('.sidebar > a').nth(index).click(); await visibleLogout(page);
      await visibleHeader(page);
      sameNavigation(await navSnapshot(page),reference[1],name+' actual sidebar link '+index);
    }
    checks.push(name+': clicking every main sidebar link preserves the same control positions on the destination page');
    await page.goto(origin+'/'+routes[0]);await visibleLogout(page);await visibleHeader(page);
    await page.locator('.sidebar a[href="volunova-profile.html"]').click();await visibleLogout(page);await visibleHeader(page);
    await page.locator('[data-account-header] a[href="notifikasi.php"]').click();await visibleLogout(page);await visibleHeader(page);
    await page.goBack();await visibleLogout(page);await visibleHeader(page);await page.goForward();await visibleLogout(page);await visibleHeader(page);
    await page.reload();await visibleLogout(page);await visibleHeader(page);
    checks.push(name+': header bell/badge survives home → profile → notifications → Back/Forward/reload with one current asset version and no sidebar copy');
    if(name==='orgone01') {
      await page.goto(origin+'/volunova-home.html'); await page.locator('main a[href="kegiatan-saya.php"]').click(); await visibleLogout(page);
      await page.locator('.sidebar').getByRole('link',{name:'Profil',exact:true}).click(); await visibleLogout(page);
      const beforeAdd=await navSnapshot(page);
      await page.getByRole('button',{name:'Kegiatan',exact:true}).click(); sameNavigation(await navSnapshot(page),beforeAdd,'Profile submenu opening');
      await page.getByRole('link',{name:'Tambah Kegiatan',exact:true}).click(); await visibleLogout(page);
      sameNavigation(await navSnapshot(page),beforeAdd,'Profile → Add Activity');
      await page.getByRole('button',{name:'Kegiatan',exact:true}).click(); await visibleLogout(page);
      const result=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa','best-practice']).analyze(); assert.deepEqual(result.violations.map(v=>v.id),[]);
      await page.screenshot({path:path.join(out,'organizer-mobile.png'),fullPage:true});
      checks.push('Real Organizer home → own list → profile → add activity transitions and expanded submenu keep logout visible; axe passes');
    }
    await page.goto(origin+'/'+routes[0]); const logoutRequest=page.waitForRequest(r=>r.url().endsWith('/logout.php'));
    await page.getByRole('button',{name:'Keluar',exact:true}).click(); await page.waitForURL('**/volunova-login.html'); assert.equal((await logoutRequest).method(),'POST'); assert.equal((await (await context.request.get(origin+'/check_session.php')).json()).loggedIn,false);
    checks.push(name+': clicking logout destroys the session and redirects to login');
    const nativeClient=await login(name), native=await browser.newContext({javaScriptEnabled:false,storageState:await nativeClient.storageState()}), np=await native.newPage();
    for(const route of routes.filter(r=>r.includes('.php'))) {
      console.log('Native sidebar geometry:',name,route);
      await np.goto(origin+'/'+route); await visibleLogout(np);
      await visibleHeader(np);
      for(const [index,viewport] of viewports.entries()) {
        await np.setViewportSize({width:viewport.width,height:viewport.height});
        // addStyleTag menunggu peristiwa onload yang tidak dipicu ketika skrip dinonaktifkan.
        if(viewport.zoom) await np.locator('html').evaluate(el=>{el.style.fontSize='200%';});
        await visibleLogout(np);await visibleHeader(np);sameNavigation(await navSnapshot(np,true),reference[index],name+' native '+route+' '+JSON.stringify(viewport));
        if(viewport.zoom) await np.locator('html').evaluate(el=>{el.style.removeProperty('font-size');});
      }
    }
    await np.getByRole('button',{name:'Keluar',exact:true}).click(); await np.waitForURL('**/volunova-login.html'); assert.equal((await (await native.request.get(origin+'/check_session.php')).json()).loggedIn,false);
    checks.push(name+': native PHP pages retain logout without JavaScript and destroy the session');
    await context.close(); await native.close();
  }
  const none=await login('norole04'), nc=await browser.newContext({javaScriptEnabled:false,storageState:await none.storageState()}), np=await nc.newPage();
  await np.goto(origin+'/peran.php'); await visibleLogout(np); await np.getByRole('button',{name:'Keluar',exact:true}).click(); await np.waitForURL('**/volunova-login.html'); assert.equal((await (await nc.request.get(origin+'/check_session.php')).json()).loggedIn,false); await nc.close();
  checks.push('Unselected-role account has a working native logout on role selection');
  assert.deepEqual(errors,[]); assert.equal(run('inspect'),unchanged);
  fs.writeFileSync(path.join(out,'results.json'),JSON.stringify({browser:browser.version(),pages:visited.length,visited,checks},null,2)); console.log(JSON.stringify({pages:visited.length,passed:checks.length,checks},null,2));
})().catch(e=>{console.error(e);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'php-server.log'),log);await browser?.close();await Promise.all(clients.map(c=>c.dispose()));if(server&&server.exitCode===null){server.kill();await once(server,'close');}if(setup)run('cleanup',base);});
