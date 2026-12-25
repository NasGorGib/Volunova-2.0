const checkSearchOverlay = require('./search-overlay.cjs');
const { chromium, request } = require('playwright');
const { default: AxeBuilder } = require('@axe-core/playwright');
const { execFileSync, spawn } = require('node:child_process');
const { once } = require('node:events');
const fs = require('node:fs');
const path = require('node:path');
const net = require('node:net');
const crypto = require('node:crypto');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname,'../..');
const out = path.join(root,'tmp/history-tests');
fs.mkdirSync(path.join(out,'sessions'),{recursive:true});
const php = process.env.VOLUNOVA_PHP_BINARY || 'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
const phpArgs = ['-d',`session.save_path=${path.join(out,'sessions')}`];
const env = {...process.env,VOLUNOVA_DB_NAME:'volunova_test_history_'+Date.now().toString(36),VOLUNOVA_TEST_RUN_TOKEN:crypto.randomUUID()};
const fixture = path.join(root,'tests/backend/history.php'),baseFixture=path.join(root,'tests/backend/registration.php');
const runPhp = (args,source=fixture) => execFileSync(php,[...phpArgs,source,...args],{env,encoding:'utf8'});
const inspect=()=>JSON.parse(runPhp(['inspect']));
const checks=[],clients=[];
let setup=false,server,browser,log='';
(async()=>{
 runPhp(['setup'],baseFixture);setup=true;runPhp(['configure']);const initial=inspect();
 const finder=net.createServer();await new Promise(r=>finder.listen(0,'127.0.0.1',r));const port=finder.address().port;await new Promise(r=>finder.close(r));const origin=`http://127.0.0.1:${port}`;
 server=spawn(php,[...phpArgs,'-S',`127.0.0.1:${port}`,'-t',path.join(root,'public')],{env,stdio:['ignore','ignore','pipe']});server.stderr.on('data',b=>{log+=b;});
 const anonymous=await request.newContext({baseURL:origin});clients.push(anonymous);
 for(let i=0;i<40;i++){try{await anonymous.get('/check_session.php',{timeout:1000});break;}catch{await new Promise(r=>setTimeout(r,100));}}
 async function login(name){const client=await request.newContext({baseURL:origin});clients.push(client);assert.equal((await client.post('/login.php',{data:{login:name,password:'Valid123!'}})).status(),200);return client;}
 const one=await login('volunteer01'),two=await login('volunteer02'),empty=await login('volunteer03'),org=await login('orgone01'),admin=await login('adminone01'),none=await login('norole01');
 const get=(client,query='')=>client.get('/riwayat-kegiatan.php'+query,{headers:{Accept:'application/json'}});
 const data=async(client=one,query='')=>{const response=await get(client,query);assert.equal(response.status(),200,await response.text());return response.json();};
 assert.equal((await get(anonymous)).status(),401);assert.equal((await anonymous.get('/riwayat-kegiatan.php',{maxRedirects:0})).headers().location,'volunova-login.html');
 for(const client of [org,admin,none])assert.equal((await get(client)).status(),403);
 for(const method of ['post','put','delete'])assert.equal((await one[method]('/riwayat-kegiatan.php',{data:{}})).status(),405);
 const first=await data();assert.deepEqual(first.activities.map(a=>a.id),[13,10,2,1,3]);assert.deepEqual(first.stats,{total:5,present:1,absent:1,unmarked:3});
 assert.equal(first.activities.find(a=>a.id===3).selesai,null);assert.equal(first.activities.find(a=>a.id===2).pendaftaran.attendance_status,'absent');
 checks.push('Only Volunteers can read history; accepted ended active/completed and legacy unowned activities qualify, while pending/rejected, ongoing/future and unpublished do not');
 const forged=await data(one,'?user_id=2&organizer_id=11&role=admin');assert.deepEqual(forged,first);
 assert.deepEqual((await data(two)).activities.map(a=>a.id),[8,2]);assert.equal((await data(empty)).total,0);
 assert.equal((await get(one)).headers()['cache-control'],'no-store');
 for(const activity of first.activities){for(const key of ['user_id','password','email','nim','telepon','reviewed_by','attendance_recorded_by','history','publication_version'])assert.equal(activity[key],undefined);assert(activity.mulai.endsWith('+07:00'));assert(activity.berakhir.endsWith('+07:00'));}
 for(const query of ['?filter[]=present','?filter=accepted','?page[]=1','?page=-1','?page=0','?page=1.5','?page=1000001','?page=true'])assert.equal((await get(one,query)).status(),422);
 assert.deepEqual(inspect(),initial);
 checks.push('History identity comes from the session, private fields stay absent, empty accounts remain empty, malformed filters/pages fail and reads change no stored data');
 for(const [filter,count] of [['all',5],['present',1],['absent',1],['unmarked',3]]){const result=await data(one,'?filter='+filter);assert.equal(result.total,count);assert.deepEqual(result.stats,first.stats);assert(result.activities.every(a=>filter==='all'||a.pendaftaran.attendance_status===filter));}
 runPhp(['bulk']);const beforeReads=inspect();const page1=await data(),page2=await data(one,'?page=2');assert.equal(page1.total,29);assert.equal(page1.activities.length,20);assert.equal(page2.activities.length,9);assert(page1.activities.every(a=>!page2.activities.some(b=>b.id===a.id)));
 const tied=page1.activities.filter(a=>a.id>=100).map(a=>a.id);assert.deepEqual(tied,[...tied].sort((a,b)=>b-a));assert.equal((await data(one,'?page=999')).page,2);assert.equal((await data(one,'?filter=present&page=2')).page,1);
 assert.deepEqual(inspect(),beforeReads);
 checks.push('Attendance filters, whole-history counts, stable newest-first pagination and out-of-range page clamping work without mutations');
 runPhp(['correct']);const corrected=await data(one,'?filter=absent');assert.equal(corrected.total,2);assert.equal(corrected.activities.find(a=>a.id===1).pendaftaran.attendance_status,'absent');assert.equal((await data(one,'?filter=present')).total,0);
 runPhp(['future-end']);assert(!(await data()).activities.some(a=>a.id===13));await new Promise(r=>setTimeout(r,2300));assert((await data()).activities.some(a=>a.id===13));
 checks.push('Organizer attendance corrections appear after reload and elapsed events enter history using DB time without changing lifecycle');
 const edge='C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';browser=await chromium.launch({executablePath:process.env.VOLUNOVA_BROWSER_PATH||(fs.existsSync(edge)?edge:undefined),headless:true});
 const context=await browser.newContext({storageState:await one.storageState(),timezoneId:'America/Los_Angeles'});const page=await context.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 async function axe(label,target=page){const result=await new AxeBuilder({page:target}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa','best-practice']).analyze();assert.deepEqual(result.violations.map(v=>({id:v.id,targets:v.nodes.map(n=>n.target)})),[],label);checks.push('axe: '+label);}
 async function layout(label){for(const width of [320,390,768,1280]){await page.setViewportSize({width,height:844});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),label+' '+width);}for(const width of [320,1280]){await page.setViewportSize({width,height:844});const style=await page.addStyleTag({content:'html {font-size:200%;}'});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),label+' 200% '+width);await style.evaluate(el=>el.remove());}await page.setViewportSize({width:390,height:844});await page.screenshot({path:path.join(out,label+'.png'),fullPage:true});}
 await page.goto(origin+'/volunova-home.html');await page.getByRole('link',{name:'Riwayat',exact:true}).click();await page.getByRole('heading',{name:'Riwayat Kegiatan',exact:true}).waitFor();assert.equal(await page.getByRole('link',{name:'Riwayat',exact:true}).getAttribute('aria-current'),'page');
 await layout('history-mobile');await axe('History list');assert.equal(await page.locator('main img').count(),0);assert.equal(await page.evaluate(()=>window.injected),undefined);assert((await page.locator('main').innerText()).includes('WIB'));
 await checkSearchOverlay(page, 'Filter riwayat', out);checks.push('Shared history filter overlay: keyboard, dismiss, mobile/200%, axe and native GET');
 await page.getByRole('button',{name:'Filter riwayat',exact:true}).click();
 await page.getByRole('radio',{name:'Tidak hadir',exact:true}).focus();const beforeUrl=page.url();await page.keyboard.press('Space');assert.equal(page.url(),beforeUrl);await page.keyboard.press('Tab');
 const filterButton=page.getByRole('button',{name:'Tampilkan riwayat',exact:true});assert(await filterButton.evaluate(el=>el===document.activeElement));
 assert(await filterButton.evaluate(el=>{const b=el.getBoundingClientRect();return b.top>=0&&b.bottom<=innerHeight&&el.contains(document.elementFromPoint(b.x+b.width/2,b.y+b.height/2));}),'Filter focus unobscured in modal');await page.keyboard.press('Enter');
 await page.waitForURL('**/riwayat-kegiatan.php?filter=absent');assert.equal(await page.locator('main article').count(),2);await axe('Attendance-filtered history');
 await page.getByRole('link',{name:'Detail kegiatan: Kegiatan Uji 1',exact:true}).click();await page.locator('#attendanceStatus').filter({hasText:'Tidak hadir'}).waitFor();
 checks.push('Volunteer sidebar opens real history, filtering waits for explicit submission, labels remain WIB and detail shows the same attendance');
 await page.goto(origin+'/riwayat-kegiatan.php?filter=unmarked&page=2');await page.getByRole('link',{name:'Halaman sebelumnya',exact:true}).click();await page.waitForURL('**/riwayat-kegiatan.php?filter=unmarked&page=1');
 await page.goto(origin+'/riwayat-kegiatan.php?filter=present');await page.getByText('Tidak ada riwayat dengan status kehadiran ini.',{exact:true}).waitFor();assert(await page.getByRole('link',{name:'Tampilkan semua riwayat',exact:true}).isVisible());await axe('Empty attendance filter');
 await page.goto(origin+'/riwayat-kegiatan.php?filter=invalid');await page.getByRole('link',{name:'Atur ulang filter',exact:true}).waitFor();await axe('Invalid history query');await page.getByRole('link',{name:'Atur ulang filter',exact:true}).click();
 const ec=await browser.newContext({storageState:await empty.storageState()});const ep=await ec.newPage();await ep.goto(origin+'/riwayat-kegiatan.php');await ep.getByText('Belum ada riwayat kegiatan.',{exact:true}).waitFor();assert.equal(await ep.getByRole('link',{name:'Lihat kegiatan tersedia',exact:true}).count(),0);assert.equal(await ep.locator('main a[href="volunova-kegiatan.html"]').count(),0);await axe('No history',ep);
 runPhp(['fail-read']);assert.equal((await get(one)).status(),500);await page.goto(origin+'/riwayat-kegiatan.php');await page.getByRole('link',{name:'Coba muat ulang',exact:true}).waitFor();await axe('Database failure recovery');runPhp(['restore-read']);await page.getByRole('link',{name:'Coba muat ulang',exact:true}).click();await page.getByRole('button',{name:'Filter riwayat',exact:true}).waitFor();
 checks.push('Pagination retains filters; empty history/filter, invalid query and database failure provide truthful recovery');
 const nc=await browser.newContext({javaScriptEnabled:false,storageState:await one.storageState()});const np=await nc.newPage();await np.goto(origin+'/riwayat-kegiatan.php');await np.getByRole('radio',{name:'Tidak hadir',exact:true}).check();await np.getByRole('button',{name:'Tampilkan riwayat',exact:true}).click();assert.equal(await np.locator('main article').count(),2);
 await np.getByRole('button',{name:'Keluar',exact:true}).click();await np.waitForURL('**/volunova-login.html');assert.equal((await np.request.get(origin+'/riwayat-kegiatan.php',{headers:{Accept:'application/json'}})).status(),401);
 assert.equal(await page.getByRole('button',{name:'Peringkat',exact:true}).count(),0);assert.equal(await page.getByRole('link',{name:'Riwayat',exact:true}).getAttribute('aria-current'),'page');
 const final=inspect(),fresh=await login('volunteer01');for(let i=0;i<3;i++)await data(fresh);assert.deepEqual(inspect(),final);assert.deepEqual(errors,[]);
 checks.push('Server-rendered history, filters and CSRF logout work without JavaScript; certificate-only navigation works and repeated reads remain read-only');
 fs.writeFileSync(path.join(out,'results.json'),JSON.stringify({browser:browser.version(),checks},null,2));console.log(JSON.stringify({passed:checks.length,checks},null,2));
})().catch(error=>{console.error(error);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'php-server.log'),log);await browser?.close();await Promise.all(clients.map(c=>c.dispose()));if(server&&server.exitCode===null){server.kill();await once(server,'close');}if(setup)runPhp(['cleanup'],baseFixture);});
