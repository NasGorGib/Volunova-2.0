const { chromium, request } = require('playwright');
const { default: AxeBuilder } = require('@axe-core/playwright');
const { execFileSync, spawn } = require('node:child_process');
const { once } = require('node:events');
const fs=require('node:fs'),path=require('node:path'),net=require('node:net'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..'),out=path.join(root,'tmp/activity-status-tests');fs.mkdirSync(path.join(out,'sessions'),{recursive:true});
const php=process.env.VOLUNOVA_PHP_BINARY||'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';
const args=['-d',`session.save_path=${path.join(out,'sessions')}`,'-d','zend.assertions=1','-d','assert.exception=1'];
const env={...process.env,VOLUNOVA_DB_NAME:'volunova_test_organizer_status_'+Date.now().toString(36),VOLUNOVA_TEST_RUN_TOKEN:crypto.randomUUID()};
const fixture=path.join(root,'tests/backend/activity-status.php'),base=path.join(root,'tests/backend/organizer.php');
const run=(mode,source=fixture)=>execFileSync(php,[...args,source,mode],{env,encoding:'utf8'});
let setup=false,server,browser,log='';const clients=[],checks=[];
(async()=>{
 run('setup',base);setup=true;run('configure');const boundary=JSON.parse(run('boundary'));checks.push(...boundary.checks);run('http');const initial=run('inspect');
 const finder=net.createServer();await new Promise(r=>finder.listen(0,'127.0.0.1',r));const port=finder.address().port;await new Promise(r=>finder.close(r));const origin=`http://127.0.0.1:${port}`;
 server=spawn(php,[...args,'-S',`127.0.0.1:${port}`,'-t',path.join(root,'public')],{env,stdio:['ignore','ignore','pipe']});server.stderr.on('data',b=>log+=b);
 const guest=await request.newContext({baseURL:origin});clients.push(guest);for(let i=0;i<40;i++){try{await guest.get('/check_session.php',{timeout:1000});break;}catch{await new Promise(r=>setTimeout(r,100));}}
 async function login(name){const c=await request.newContext({baseURL:origin});clients.push(c);assert.equal((await c.post('/login.php',{data:{login:name,password:'Valid123!'}})).status(),200);return c;}
 const vol=await login('volunteer03'),org=await login('orgone01'),admin=await login('adminone01');
 browser=await chromium.launch({executablePath:process.env.VOLUNOVA_BROWSER_PATH||'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',headless:true});
 const errors=[];
 for(const [name,client,routes]of [
  ['admin',admin,['admin-monitoring.php','admin-monitoring.php?status=completed','admin-monitoring.php?status=active','admin-monitoring.php?id=12','admin.php','admin.php?id=12']],
  ['organizer',org,['volunova-home.html?filter=approved','kegiatan-saya.php','kegiatan-saya.php?id=12']],
  ['volunteer',vol,['volunova-home.html','volunova-kegiatan.html','volunova-kegiatan-detail.html?id=12','daftar-kegiatan.php']]
 ]){
  const context=await browser.newContext({storageState:await client.storageState(),timezoneId:'America/Los_Angeles'}),page=await context.newPage();page.on('pageerror',e=>errors.push(e.message));
  for(const route of routes){
   await page.goto(origin+'/'+route);await page.getByRole('button',{name:'Keluar',exact:true}).waitFor();
   if(route==='volunova-home.html?filter=approved')await page.locator('#organizerActivityList').getByText('Selesai',{exact:true}).first().waitFor();
   if(route==='volunova-home.html'){await page.locator('#homeActivityFeedback').filter({hasText:'Menampilkan'}).waitFor();assert.equal(await page.locator('#homeActivityList').getByText('Status uji 12',{exact:true}).count(),0);}
   if(route==='volunova-kegiatan.html'){await page.locator('#list article').first().waitFor();assert.equal(await page.locator('#list').getByText('Status uji 12',{exact:true}).count(),0);}
   if(route.endsWith('id=12'))await page.getByText('Selesai',{exact:true}).first().waitFor();
   if(route==='kegiatan-saya.php')assert((await page.locator('main').innerText()).includes('Status: Selesai'));
   if(route==='admin-monitoring.php'){const response=await admin.get('/admin-monitoring.php',{headers:{Accept:'application/json'}});assert.deepEqual((await response.json()).stats,{total:10,draft:3,active:2,completed:5});}
   for(const width of [320,1280]){await page.setViewportSize({width,height:900});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));}
   if(['admin-monitoring.php','kegiatan-saya.php?id=12','volunova-kegiatan-detail.html?id=12'].includes(route)){const axe=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa','best-practice']).analyze();assert.deepEqual(axe.violations.map(v=>v.id),[]);await page.screenshot({path:path.join(out,name+'-completed.png'),fullPage:true});}
  }
  await context.close();checks.push(name+': automatic completed status and catalogue visibility agree across pages, filters, counts and mobile layout');
 }
 const native=await browser.newContext({javaScriptEnabled:false,storageState:await org.storageState()}),np=await native.newPage();await np.goto(origin+'/kegiatan-saya.php?id=12');assert(await np.getByText('Selesai',{exact:true}).isVisible());await native.close();
 assert.deepEqual(errors,[]);assert.equal(run('inspect'),initial);checks.push('PHP fallback remains correct without JS; every GET preserves database rows and no lifecycle/certificate mutation is performed');
 fs.writeFileSync(path.join(out,'results.json'),JSON.stringify({browser:browser.version(),checks},null,2));console.log(JSON.stringify({passed:checks.length,checks},null,2));
})().catch(e=>{console.error(e);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'php-server.log'),log);await browser?.close();await Promise.all(clients.map(c=>c.dispose()));if(server&&server.exitCode===null){server.kill();await once(server,'close');}if(setup)run('cleanup',base);});
