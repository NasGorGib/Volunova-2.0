const {chromium,request}=require('playwright');
const {default:AxeBuilder}=require('@axe-core/playwright');
const {execFileSync,spawn}=require('node:child_process');const {once}=require('node:events');
const fs=require('node:fs'),path=require('node:path'),net=require('node:net'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..'),out=path.join(root,'tmp/organizer-home-tests');fs.mkdirSync(path.join(out,'sessions'),{recursive:true});
const php=process.env.VOLUNOVA_PHP_BINARY||'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe',args=['-d',`session.save_path=${path.join(out,'sessions')}`];
const env={...process.env,VOLUNOVA_DB_NAME:'volunova_test_organizer_homepage_'+Date.now().toString(36),VOLUNOVA_TEST_RUN_TOKEN:crypto.randomUUID()};
const fixture=path.join(root,'tests/backend/organizer-home.php'),base=path.join(root,'tests/backend/organizer.php');
const run=(mode,source=fixture)=>execFileSync(php,[...args,source,mode],{env,encoding:'utf8'}),inspect=()=>JSON.parse(run('inspect'));
const clients=[],checks=[];let setup=false,server,browser,log='';
(async()=>{
 run('setup',base);setup=true;run('configure');const initial=inspect();
 const finder=net.createServer();await new Promise(r=>finder.listen(0,'127.0.0.1',r));const port=finder.address().port;await new Promise(r=>finder.close(r));const origin=`http://127.0.0.1:${port}`;
 server=spawn(php,[...args,'-S',`127.0.0.1:${port}`,'-t',path.join(root,'public')],{env,stdio:['ignore','ignore','pipe']});server.stderr.on('data',b=>log+=b);
 const guest=await request.newContext({baseURL:origin});clients.push(guest);
 for(let i=0;i<40;i++){try{await guest.get('/check_session.php',{timeout:1000});break;}catch{await new Promise(r=>setTimeout(r,100));}}
 async function login(name){const c=await request.newContext({baseURL:origin});clients.push(c);assert.equal((await c.post('/login.php',{data:{login:name,password:'Valid123!'}})).status(),200);return c;}
 const org=await login('orgone01'),other=await login('orgtwo02'),empty=await login('emptyorg06'),vol=await login('volunteer03'),admin=await login('adminone01'),none=await login('norole04');
 async function preview(query='',client=org){const r=await client.get('/beranda-organizer.php'+query);assert.equal(r.status(),200,await r.text());assert.equal(r.headers()['cache-control'],'no-store');return r.json();}
 assert.equal((await guest.get('/beranda-organizer.php')).status(),401);
 for(const client of [vol,admin,none])assert.equal((await client.get('/beranda-organizer.php')).status(),403);
 assert.equal((await org.post('/beranda-organizer.php')).status(),405);
 for(const query of ['?filter[]=draft','?filter=completed','?filter=bad','?filter='])assert.equal((await org.get('/beranda-organizer.php'+query)).status(),422);
 const all=await preview();assert.deepEqual(all.stats,{all:11,draft:3,pending:3,approved:3,rejected:2});assert.equal(all.total,11);assert.deepEqual(all.activities.map(a=>a.id),[20,19,18,17,16,15]);
 assert.deepEqual(await preview('?organizer_id=2&user_id=2&limit=99'),all);assert.deepEqual((await preview('',other)).activities.map(a=>a.id),[30]);assert.equal((await preview('',empty)).total,0);
 assert.equal(all.activities[0].pengajuan_menunggu,1);assert.equal(all.activities[0].peserta_diterima,1);assert.equal(all.activities[1].pengajuan_menunggu,1);assert.equal(all.activities[1].peserta_diterima,2);
 assert.equal(all.activities[2].category_label,'Belum dikategorikan');assert.equal(all.activities[0].jadwal_label,'Belum dimulai');assert.equal(all.activities[1].jadwal_label,'Sedang berlangsung');assert.equal(all.activities[4].jadwal_label,'Selesai');
 for(const activity of all.activities){for(const field of ['user_id','organizer_id','email','password','nim','telepon','registrations','deskripsi','rejection_reason','created_at','creation_token'])assert.equal(activity[field],undefined);assert(activity.mulai.endsWith('+07:00'));}
 for(const [filter,ids]of Object.entries({draft:[18,14,10],pending:[19,15,11],approved:[20,16,12],rejected:[17,13]})){const data=await preview('?filter='+filter);assert.deepEqual(data.activities.map(a=>a.id),ids);assert.equal(data.total,ids.length);assert.deepEqual(data.stats,all.stats);}
 assert.deepEqual(inspect(),initial);checks.push('Organizer-only GET/no-store, strict filter validation, six newest by creation/id, per-filter selection before limit, own non-deleted data, separate pending/accepted counts, WIB schedule and whitelist are read-only across all eleven tables');
 browser=await chromium.launch({executablePath:process.env.VOLUNOVA_BROWSER_PATH||'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
 const context=await browser.newContext({storageState:await org.storageState(),timezoneId:'America/Los_Angeles'}),page=await context.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
 async function ready(text='Menampilkan 6 dari 11'){await page.locator('#organizerActivityFeedback').filter({hasText:text}).waitFor();}
 async function axe(label,target=page){const result=await new AxeBuilder({page:target}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa','best-practice']).analyze();assert.deepEqual(result.violations.map(v=>({id:v.id,targets:v.nodes.map(n=>n.target)})),[],label);}
 let volunteerRequests=0;page.on('request',r=>{if(r.url().includes('beranda-volunteer.php'))volunteerRequests++;});
 await page.goto(origin+'/volunova-home.html');await ready();await page.getByRole('heading',{name:'Kelola kegiatan relawan Anda.',exact:true}).waitFor();
 assert.equal(await page.locator('#organizerActivityList article').count(),6);assert.equal(await page.locator('#organizerActivityTotal').innerText(),'11');assert.equal(volunteerRequests,0);
 const capacity = page.locator('#organizerActivityList article').first().locator('.home-capacity');
 assert.equal(await capacity.getByRole('meter', {name:/^Peserta diterima dari kuota:/}).evaluate(meter => meter.value / meter.max), 0.1);
 assert.match(await capacity.innerText(), /Peserta diterima: 1 dari 10\s+10%/);
 assert.equal(await page.locator('main img:visible,main svg:visible').count(),0);assert.equal(await page.locator('[data-account-header] .notification-link').count(),1);assert.equal(await page.locator('.sidebar [href="notifikasi.php"]').count(),0);
 assert((await page.locator('main').innerText()).includes('Kegiatan baru disimpan sebagai draft.'));assert(!(await page.locator('main').innerText()).includes('Kegiatan berhasil disimpan'));
 assert.equal(await page.evaluate(()=>window.injected),undefined);assert((await page.locator('#organizerActivityList').innerText()).includes('<img src=x onerror=window.injected=1>'));
 const buttons=page.locator('#organizerFilters button');assert.deepEqual(await buttons.allTextContents(),['Semua','Draft','Menunggu Admin','Disetujui','Ditolak']);
 await axe('Organizer home');
 for(const width of [320,390,768,1280]){await page.setViewportSize({width,height:844});for(const zoom of [false,true]){const style=zoom?await page.addStyleTag({content:'html{font-size:200%}'}):null;assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'overflow '+width+' '+zoom);if(style)await style.evaluate(e=>e.remove());}}
 await page.setViewportSize({width:1280,height:900});await page.screenshot({path:path.join(out,'organizer-home-desktop.png'),fullPage:true});await page.setViewportSize({width:390,height:844});await page.screenshot({path:path.join(out,'organizer-home-mobile.png'),fullPage:true});
 await page.getByRole('button',{name:'Ditolak',exact:true}).click();await ready('Menampilkan 2 dari 2');assert.equal(new URL(page.url()).searchParams.get('filter'),'rejected');assert.equal(await page.getByRole('button',{name:'Ditolak',exact:true}).getAttribute('aria-pressed'),'true');assert.equal(await page.locator('#organizerFilters [aria-pressed=true]').count(),1);
 await page.reload();await ready('Menampilkan 2 dari 2');await page.getByRole('button',{name:'Draft',exact:true}).click();await ready('Menampilkan 3 dari 3');await page.goBack();await ready('Menampilkan 2 dari 2');await page.goForward();await ready('Menampilkan 3 dari 3');
 await page.locator('#organizerActivityList').getByRole('link',{name:'Detail: Kegiatan milik akun 18',exact:true}).click();await page.waitForURL('**/kegiatan-saya.php?id=18');await page.getByRole('heading',{name:'Kegiatan milik akun 18',exact:true}).waitFor();
 checks.push('Text-only green hero, honest draft note, six cards/counts, escaping, 320–1280px/200% text, axe and status filters survive URL reload/Back/Forward and open owned detail');
 for(const [label,url]of [['Tambah Kegiatan','tambah-kegiatan.php'],['Kegiatan Saya','kegiatan-saya.php'],['Daftar kegiatan','volunova-kegiatan.html']]){
   await page.goto(origin+'/volunova-home.html');await ready();const trigger=page.getByRole('button',{name:'Kegiatan',exact:true});await trigger.focus();await page.keyboard.press('Enter');assert.equal(await trigger.getAttribute('aria-expanded'),'true');
   assert.deepEqual(await page.locator('#organizer-submenu a').allTextContents(),['Tambah Kegiatan','Kegiatan Saya','Daftar kegiatan']);await page.locator('#organizer-submenu').getByRole('link',{name:label,exact:true}).click();await page.waitForURL(origin+'/'+url);
 }
 const native=await browser.newContext({javaScriptEnabled:false,storageState:await org.storageState()}),np=await native.newPage();await np.goto(origin+'/kegiatan-saya.php');
 for(const label of ['Tambah Kegiatan','Kegiatan Saya','Daftar kegiatan'])assert(await np.locator('#organizer-submenu').getByRole('link',{name:label,exact:true}).isVisible());
 await np.locator('#organizer-submenu').getByRole('link',{name:'Daftar kegiatan',exact:true}).click();await np.waitForURL('**/volunova-kegiatan.html');await np.getByRole('link',{name:'Gunakan pencarian versi sederhana'}).click();await np.waitForURL('**/daftar-kegiatan.php');
 await native.close();checks.push('Kegiatan disclosure opens all three native links in the chosen order, with working destinations and no-JS PHP fallback');
 await page.goto(origin+'/volunova-home.html?filter=approved&filter=draft');await ready('Menampilkan 3 dari 3');assert.equal(await page.getByRole('button',{name:'Draft',exact:true}).getAttribute('aria-pressed'),'true');
 await page.goto(origin+'/volunova-home.html?filter=bad');await page.getByRole('link',{name:'Atur ulang filter',exact:true}).waitFor();await axe('Invalid filter');await page.getByRole('link',{name:'Atur ulang filter',exact:true}).click();await ready();
 await page.route('**/beranda-organizer.php*',route=>route.fulfill({status:500,json:{ok:false,message:'Kegiatan Anda belum dapat dimuat. Silakan coba lagi.'}}));await page.reload();await page.getByRole('button',{name:'Coba muat ulang',exact:true}).waitFor();assert.equal(await page.locator('#organizerActivityTotal').innerText(),'—');await axe('Load failure');
 await page.unroute('**/beranda-organizer.php*');await page.getByRole('button',{name:'Coba muat ulang',exact:true}).click();await ready();
 let calls=0;await page.route('**/beranda-organizer.php*',async route=>{const call=++calls;const response=await route.fetch();const json=await response.json();await new Promise(r=>setTimeout(r,call===1?150:0));try{await route.fulfill({response,json});}catch{}});
 const firstFilterRequest=page.waitForRequest(r=>r.url().includes('/beranda-organizer.php?filter=draft'));
 await page.getByRole('button',{name:'Draft',exact:true}).click();await firstFilterRequest;await page.getByRole('button',{name:'Disetujui',exact:true}).click();await ready('Menampilkan 3 dari 3');assert(calls>=2);assert.equal(await page.getByRole('button',{name:'Disetujui',exact:true}).getAttribute('aria-pressed'),'true');assert((await page.locator('#organizerActivityList').innerText()).includes('Kegiatan milik akun 12'));await page.unroute('**/beranda-organizer.php*');
 const filteredEmptyContext=await browser.newContext({storageState:await other.storageState()}),filteredEmptyPage=await filteredEmptyContext.newPage();await filteredEmptyPage.goto(origin+'/volunova-home.html?filter=draft');await filteredEmptyPage.getByRole('heading',{name:'Tidak ada kegiatan pada status ini',exact:true}).waitFor();assert.equal(await filteredEmptyPage.locator('#organizerActivityTotal').innerText(),'1');await axe('Empty status filter',filteredEmptyPage);await filteredEmptyContext.close();
 assert.deepEqual(inspect(),initial);const emptyContext=await browser.newContext({storageState:await empty.storageState()}),ep=await emptyContext.newPage();await ep.goto(origin+'/volunova-home.html');await ep.getByRole('heading',{name:'Anda belum membuat kegiatan',exact:true}).waitFor();await axe('Empty account',ep);await emptyContext.close();
 run('empty');const afterEmpty=inspect();await page.goto(origin+'/volunova-home.html');await page.getByRole('heading',{name:'Anda belum membuat kegiatan',exact:true}).waitFor();assert.equal(await page.locator('#organizerActivityTotal').innerText(),'0');assert.deepEqual(inspect(),afterEmpty);
 run('inactive');assert.equal((await empty.get('/beranda-organizer.php')).status(),401);assert.deepEqual(errors,[]);
 checks.push('Invalid/error/empty states, retry, racing filters, expired active status, unknown versus zero counts and repeated GETs preserve data without claiming a publication or changing lifecycle');
 fs.writeFileSync(path.join(out,'results.json'),JSON.stringify({browser:browser.version(),checks},null,2));console.log(JSON.stringify({passed:checks.length,checks},null,2));
})().catch(e=>{console.error(e);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'php-server.log'),log);await browser?.close();await Promise.all(clients.map(c=>c.dispose()));if(server&&server.exitCode===null){server.kill();await once(server,'close');}if(setup)run('cleanup',base);});
