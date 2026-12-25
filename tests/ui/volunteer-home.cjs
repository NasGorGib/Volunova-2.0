const {chromium,request}=require('playwright');
const {default:AxeBuilder}=require('@axe-core/playwright');
const {execFileSync,spawn}=require('node:child_process');
const {once}=require('node:events');
const fs=require('node:fs'),path=require('node:path'),net=require('node:net'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..'),out=path.join(root,'tmp/volunteer-home-tests');
fs.mkdirSync(path.join(out,'sessions'),{recursive:true});
const php=process.env.VOLUNOVA_PHP_BINARY||'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
const args=['-d',`session.save_path=${path.join(out,'sessions')}`];
const env={...process.env,VOLUNOVA_DB_NAME:'volunova_test_organizer_home_'+Date.now().toString(36),VOLUNOVA_TEST_RUN_TOKEN:crypto.randomUUID()};
const fixture=path.join(root,'tests/backend/volunteer-home.php'),base=path.join(root,'tests/backend/organizer.php');
const run=(mode,source=fixture)=>execFileSync(php,[...args,source,mode],{env,encoding:'utf8'}),inspect=()=>JSON.parse(run('inspect'));
const clients=[],checks=[];let setup=false,server,browser,log='';
(async()=>{
  run('setup',base);setup=true;run('configure');const baseline=inspect();
  const finder=net.createServer();await new Promise(resolve=>finder.listen(0,'127.0.0.1',resolve));const port=finder.address().port;await new Promise(resolve=>finder.close(resolve));
  const origin=`http://127.0.0.1:${port}`;
  server=spawn(php,[...args,'-S',`127.0.0.1:${port}`,'-t',path.join(root,'public')],{env,stdio:['ignore','ignore','pipe']});server.stderr.on('data',data=>log+=data);
  const guest=await request.newContext({baseURL:origin});clients.push(guest);
  for(let i=0;i<40;i++){try{await guest.get('/check_session.php',{timeout:1000});break;}catch{await new Promise(resolve=>setTimeout(resolve,100));}}
  async function login(name){const client=await request.newContext({baseURL:origin});clients.push(client);assert.equal((await client.post('/login.php',{data:{login:name,password:'Valid123!'}})).status(),200);return client;}
  const volunteer=await login('volunteer03'),other=await login('volunteer06'),organizer=await login('orgone01'),admin=await login('adminone01'),norole=await login('norole04');
  async function preview(client=volunteer,suffix=''){const response=await client.get('/beranda-volunteer.php'+suffix);assert.equal(response.status(),200);assert.match(response.headers()['cache-control'],/no-store/);return response.json();}
  assert.equal((await guest.get('/beranda-volunteer.php')).status(),401);
  for(const client of [organizer,admin,norole])assert.equal((await client.get('/beranda-volunteer.php')).status(),403);
  const post=await volunteer.post('/beranda-volunteer.php');assert.equal(post.status(),405);assert.equal(post.headers().allow,'GET');
  checks.push('Preview is GET/no-store and permits only an active Volunteer with a selected role');
  const home=await preview();assert.equal(home.total,9);assert.deepEqual(home.activities.map(a=>a.id),[10,11,12,13,14,15]);
  assert(!JSON.stringify(home).includes('Hidden'));assert(!JSON.stringify(home).includes('Deskripsi privat detail.'));
  assert.equal(home.activities[1].kuota_terpakai,2);assert.equal(home.activities[1].sisa_kuota,0);assert.equal(home.activities[1].pendaftaran_dibuka,false);
  assert.deepEqual(home.activities[1].pendaftaran,{status:'accepted'});assert.deepEqual(home.activities[2].pendaftaran,{status:'pending'});
  assert.deepEqual(home.activities[4].pendaftaran,{status:'rejected'});assert.equal(home.activities[2].kuota_terpakai,2);
  assert.equal(home.activities[3].kuota_terpakai,0);assert.equal(home.activities[3].pendaftaran_dibuka,false);
  assert.equal(home.activities[5].category_label,'Belum dikategorikan');
  assert.deepEqual(await preview(volunteer,'?user_id=6&limit=99'),home);assert.deepEqual((await preview(other)).activities[1].pendaftaran,{status:'pending'});
  assert.deepEqual(inspect(),baseline);
  checks.push('Six nearest approved/active/non-deleted/future activities use a deterministic time/id order; total covers all nine, quota counts pending+accepted, closed/full states and only the signed-in registration stay correct; all reads preserve every table');
  browser=await chromium.launch({executablePath:process.env.VOLUNOVA_BROWSER_PATH||'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
  const context=await browser.newContext({storageState:await volunteer.storageState(),timezoneId:'America/Los_Angeles'}),page=await context.newPage(),errors=[];page.on('pageerror',error=>errors.push(error.message));
  async function loaded(){await page.locator('#homeActivityFeedback').filter({hasText:'Menampilkan 6 dari 9'}).waitFor();}
  async function axe(label){const result=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa','best-practice']).analyze();assert.deepEqual(result.violations.map(v=>({id:v.id,targets:v.nodes.map(n=>n.target)})),[],label);}
  await page.goto(origin+'/volunova-home.html');await loaded();
  assert.equal(await page.locator('#homeActivityList article').count(),6);assert.equal(await page.locator('#homeActivityTotal').innerText(),'9');
  assert.deepEqual(await page.locator('.sidebar a,.sidebar button').allTextContents(),['Beranda','Profil','Kegiatan','Riwayat','Keluar']);
  assert.equal(await page.locator('.current-account a,.current-account button,.current-account [tabindex]').count(),0);
  assert.equal(await page.locator('main img:visible, main svg:visible, [href*=rekomendasi], [href*=leaderboard]').count(),0);
  assert.equal(await page.evaluate(()=>window.injected),undefined);assert((await page.locator('#homeActivityList').innerText()).includes('<img src=x onerror=window.injected=1>'));
  const cards=page.locator('#homeActivityList article');assert((await cards.nth(1).innerText()).includes('Pengajuan Anda: Diterima'));
  assert.equal(await cards.nth(1).locator('meter').getAttribute('value'),'2');assert((await cards.nth(3).innerText()).includes('Pendaftaran ditutup'));
  assert((await cards.nth(4).innerText()).includes('Pengajuan Anda: Ditolak'));
  for(const width of [320,390,768,1280]){
    await page.setViewportSize({width,height:844});
    for(const zoom of [false,true]){const style=zoom?await page.addStyleTag({content:'html{font-size:200%}'}):null;
      assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'home overflow '+width+' '+zoom);
      const detail=cards.first().getByRole('link',{name:/^Lihat detail:/});await detail.focus();await detail.scrollIntoViewIfNeeded();
      assert(await detail.evaluate(el=>{const r=el.getBoundingClientRect();return el.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2));}),'detail obscured '+width+' '+zoom);
      if(style)await style.evaluate(el=>el.remove());
    }
  }
  await page.setViewportSize({width:1280,height:900});await page.evaluate(()=>scrollTo(0,0));await axe('home');await page.screenshot({path:path.join(out,'home-desktop.png'),fullPage:true});
  await page.setViewportSize({width:390,height:844});await page.screenshot({path:path.join(out,'home-mobile.png'),fullPage:true});
  checks.push('Text-only green home shows the real six cards, escaped text, static account header and unchanged Volunteer sidebar; content fits 320–1280px and 200% text with operable detail links and axe checks');
  const opener=page.getByRole('button',{name:'Cari kegiatan',exact:true}),dialog=page.getByRole('dialog',{name:'Cari kegiatan',exact:true});
  await opener.focus();await page.keyboard.press('Enter');await dialog.waitFor();assert.equal(await page.locator('#homeKeyword').evaluate(el=>el===document.activeElement),true);
  await page.locator('#homeKeyword').fill('Belum dikirim');await page.keyboard.press('Escape');assert.equal(page.url(),origin+'/volunova-home.html');assert(await opener.evaluate(el=>el===document.activeElement));
  await opener.click();assert.equal(await page.locator('#homeKeyword').inputValue(),'Belum dikirim');await axe('search overlay');
  for(const width of [320,390,1280]){await page.setViewportSize({width,height:480});const style=await page.addStyleTag({content:'html{font-size:200%}'});
    assert(await dialog.evaluate(el=>{const r=el.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth&&r.top>=0&&r.bottom<=innerHeight;}));
    const submit=dialog.getByRole('button',{name:'Tampilkan hasil',exact:true});await submit.focus();await submit.scrollIntoViewIfNeeded();
    assert(await submit.evaluate(el=>{const r=el.getBoundingClientRect();return el.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2));}));await style.evaluate(el=>el.remove());}
  await page.setViewportSize({width:390,height:844});await dialog.getByRole('button',{name:'Atur ulang filter',exact:true}).click();assert.equal(await dialog.isVisible(),false);
  await opener.click();assert.equal(await page.locator('#homeKeyword').inputValue(),'');
  await page.locator('#homeDateFrom').fill('2099-02-02');await page.locator('#homeDateTo').fill('2099-01-01');await dialog.getByRole('button',{name:'Tampilkan hasil',exact:true}).click();
  assert.equal(page.url(),origin+'/volunova-home.html');assert.equal(await page.locator('#homeDateTo').getAttribute('aria-invalid'),'true');
  await page.locator('#homeDateFrom').fill('');await page.locator('#homeDateTo').fill('');await page.locator('#homeKeyword').fill('Gotong');await page.locator('#homeCategory').selectOption('environment');await page.locator('#homeLocation').fill('Bandung');
  await dialog.getByRole('button',{name:'Tampilkan hasil',exact:true}).click();await page.waitForURL('**/volunova-kegiatan.html?*');await page.locator('#list article').first().waitFor();
  assert.equal(new URL(page.url()).searchParams.get('q'),'Gotong');assert.equal(new URL(page.url()).searchParams.get('category'),'environment');assert.equal(new URL(page.url()).searchParams.get('lokasi'),'Bandung');
  await page.goBack();await loaded();await cards.first().getByRole('link',{name:/^Lihat detail:/}).click();await page.waitForURL('**/volunova-kegiatan-detail.html?id=10');await page.getByRole('heading',{name:home.activities[0].judul,exact:true}).waitFor();
  checks.push('Native search dialog supports keyboard focus/Esc, unsent drafts, reset, invalid date correction, 200% text, and transfers filters to the existing full catalogue; Back and card details preserve navigation');
  const fallback=await browser.newContext({storageState:await volunteer.storageState()});await fallback.addInitScript(()=>{HTMLDialogElement.prototype.showModal=undefined;});
  const fp=await fallback.newPage();await fp.goto(origin+'/volunova-home.html');await fp.locator('#homeActivityList article').first().waitFor();assert(await fp.locator('#homeActivityFilters').isVisible());await fp.locator('#homeKeyword').fill('Gotong');await fp.locator('#homeActivityFilters button[type=submit]').click();await fp.waitForURL('**/volunova-kegiatan.html?q=Gotong');await fallback.close();
  const native=await browser.newContext({storageState:await volunteer.storageState(),javaScriptEnabled:false}),np=await native.newPage();await np.goto(origin+'/volunova-home.html');await np.getByRole('link',{name:'membuka daftar kegiatan versi sederhana'}).click();await np.waitForURL('**/daftar-kegiatan.php');await np.locator('main article').first().waitFor();await native.close();
  const orgContext=await browser.newContext({storageState:await organizer.storageState()}),op=await orgContext.newPage();let orgPreviewCalls=0;op.on('request',req=>{if(req.url().includes('beranda-volunteer.php'))orgPreviewCalls++;});
  await op.goto(origin+'/volunova-home.html');await op.getByRole('heading',{name:'Kelola kegiatan relawan Anda.'}).waitFor();assert(await op.getByRole('link',{name:'Tambah Kegiatan',exact:true}).isVisible());await op.getByRole('button',{name:'Kegiatan',exact:true}).click();assert(await op.locator('#organizer-submenu').getByRole('link',{name:'Buka Daftar Kegiatan',exact:true}).isVisible());assert.equal(await op.locator('#volunteerActivities').isVisible(),false);assert.equal(orgPreviewCalls,0);await orgContext.close();
  checks.push('Missing dialog falls back to an inline GET form; no-JS users can reach the native catalogue; Organizer retains its welcome/actions without requesting Volunteer data');
  await page.goto(origin+'/volunova-home.html');await loaded();
  await page.route('**/beranda-volunteer.php',route=>route.fulfill({status:500,json:{ok:false,message:'Kegiatan belum dapat dimuat. Silakan coba lagi.'}}));
  await page.reload();await page.getByRole('button',{name:'Coba muat ulang'}).waitFor();assert.equal(await page.locator('#homeActivityTotal').innerText(),'—');assert.equal(await cards.count(),0);await axe('failed load');
  await page.unroute('**/beranda-volunteer.php');await page.getByRole('button',{name:'Coba muat ulang'}).click();await loaded();
  assert.deepEqual(inspect(),baseline);run('empty');const afterEmpty=inspect();assert.equal((await preview()).total,0);
  await page.reload();await page.getByRole('heading',{name:'Belum ada kegiatan mendatang',exact:true}).waitFor();assert.equal(await page.locator('#homeActivityTotal').innerText(),'0');await axe('empty home');
  assert.deepEqual(inspect(),afterEmpty);run('inactive');assert.equal((await other.get('/beranda-volunteer.php')).status(),401);
  assert.deepEqual(errors,[]);checks.push('Loading failure shows an unknown count and retry instead of fake zero; successful retry and empty state work, all GETs remain read-only, and inactive sessions are denied');
  fs.writeFileSync(path.join(out,'results.json'),JSON.stringify({browser:browser.version(),checks},null,2));console.log(JSON.stringify({passed:checks.length,checks},null,2));
})().catch(error=>{console.error(error);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'php-server.log'),log);await browser?.close();await Promise.all(clients.map(c=>c.dispose()));if(server&&server.exitCode===null){server.kill();await once(server,'close');}if(setup)run('cleanup',base);});
