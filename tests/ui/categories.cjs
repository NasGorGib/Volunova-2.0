const {chromium,request}=require('playwright');
const {default:AxeBuilder}=require('@axe-core/playwright');
const {execFileSync,spawn}=require('node:child_process');const {once}=require('node:events');
const fs=require('node:fs'),path=require('node:path'),net=require('node:net'),crypto=require('node:crypto'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..'),out=path.join(root,'tmp/categories-tests');fs.mkdirSync(path.join(out,'sessions'),{recursive:true});
const php=process.env.VOLUNOVA_PHP_BINARY||'D:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe';const args=['-d',`session.save_path=${path.join(out,'sessions')}`];
const env={...process.env,VOLUNOVA_DB_NAME:'volunova_test_organizer_categories_'+Date.now().toString(36),VOLUNOVA_TEST_RUN_TOKEN:crypto.randomUUID()};
const fixture=path.join(root,'tests/backend/categories.php'),base=path.join(root,'tests/backend/organizer.php');
const run=(mode,source=fixture)=>execFileSync(php,[...args,source,mode],{env,encoding:'utf8'}),inspect=()=>JSON.parse(run('inspect'));
const migrate=()=>execFileSync(php,[...args,path.join(root,'scripts/migrate.php')],{env,encoding:'utf8'});
const token=()=>crypto.randomBytes(32).toString('hex'),date=days=>new Date(Date.now()+days*86400000).toISOString().slice(0,10);
const valid=()=>({judul:'Kategori uji',ringkas:'Ringkasan',deskripsi:'Deskripsi',lokasi:'Bandung',kuota:10,mulai_at:date(50)+'T08:00',selesai_at:'',batas_pendaftaran_at:'',creation_token:token()});
const clients=[],checks=[];let setup=false,server,browser,log='';
(async()=>{
 run('setup',base);setup=true;run('legacy');const old=inspect();migrate();const upgraded=inspect();migrate();assert.deepEqual(inspect(),upgraded);
 for(const row of upgraded.activities){const {category,...rest}=row;assert.equal(category,null);assert.deepEqual(rest,old.activities.find(a=>a.id===row.id));}
 assert.deepEqual(upgraded.activity_registrations,old.activity_registrations);run('configure');const initial=inspect();
 checks.push('Migration 010 preserves old data and NULL categories without inference; repeated fresh/upgrade migrations preserve registrations and classification');
 const finder=net.createServer();await new Promise(r=>finder.listen(0,'127.0.0.1',r));const port=finder.address().port;await new Promise(r=>finder.close(r));const origin=`http://127.0.0.1:${port}`;
 server=spawn(php,[...args,'-S',`127.0.0.1:${port}`,'-t',path.join(root,'public')],{env,stdio:['ignore','ignore','pipe']});server.stderr.on('data',b=>{log+=b;});
 const anonymous=await request.newContext({baseURL:origin});clients.push(anonymous);for(let i=0;i<40;i++){try{await anonymous.get('/check_session.php',{timeout:1000});break;}catch{await new Promise(r=>setTimeout(r,100));}}
 async function login(name){const client=await request.newContext({baseURL:origin});clients.push(client);assert.equal((await client.post('/login.php',{data:{login:name,password:'Valid123!'}})).status(),200);return{client,token:(await(await client.get('/check_session.php')).json()).csrfToken};}
 const volunteer=await login('volunteer03'),org=await login('orgone01'),admin=await login('adminone01');
 const post=(account,url,body)=>account.client.post('/'+url,{headers:{'X-CSRF-Token':account.token},data:body});
 async function ok(response,status=200){const r=await response;assert.equal(r.status(),status,await r.text());return r.json();}
 const catalog=query=>ok(volunteer.client.get('/kegiatan.php'+query));
 for(const client of [anonymous,volunteer.client])assert.equal((await client.get('/rekomendasi-kegiatan.php')).status(),404);
 const labels=['Lingkungan','Pendidikan','Kesehatan','Sosial dan Kemanusiaan','Pengembangan Komunitas','Lainnya'];
 for(const code of ['environment','education','health','humanitarian','community','other'])assert((await catalog('?category='+code)).activities.every(a=>a.category===code));
 assert((await catalog('?category=uncategorized')).activities.every(a=>a.category===null));assert((await catalog('?category=education&lokasi=Bandung&q=Pilihan')).activities.every(a=>a.category==='education'&&a.lokasi.includes('Bandung')));
 for(const q of ['?category[]=education','?category=bogus','?category=%27%20OR%201=1'])assert.equal((await volunteer.client.get('/kegiatan.php'+q)).status(),422);
 assert.deepEqual(inspect(),initial);
 checks.push('Category filters compose with existing search/location/date guards, preserve uncategorized legacy activities and remain read-only');
 for(const category of ['bogus',[],1,true])assert.equal((await post(org,'tambah-kegiatan.php',{...valid(),category})).status(),422);
 const createdBody={...valid(),category:'education'};const created=(await ok(post(org,'tambah-kegiatan.php',createdBody),201)).activity;assert.equal(created.category,'education');
 const edit={...valid(),activity_id:created.id,content_version:created.content_version,publication_version:created.publication_version,operation_token:token()};
 await ok(post(org,'ubah-kegiatan.php',edit));let current=(await ok(org.client.get('/kegiatan-saya.php?id='+created.id,{headers:{Accept:'application/json'}}))).activity;assert.equal(current.category,'education');
 const beforeReplay=inspect();await ok(post(org,'ubah-kegiatan.php',edit));assert.deepEqual(inspect(),beforeReplay);
 const change={...edit,content_version:current.content_version,publication_version:current.publication_version,operation_token:token(),category:'health'};await ok(post(org,'ubah-kegiatan.php',change));
 current=(await ok(org.client.get('/kegiatan-saya.php?id='+created.id,{headers:{Accept:'application/json'}}))).activity;assert.equal(current.category,'health');
 assert.equal((await post(org,'ubah-kegiatan.php',{...change,category:'other'})).status(),409);
 assert.equal((await post(org,'ubah-kegiatan.php',{...change,operation_token:token(),category:[]})).status(),422);
 const submitted=await ok(post(org,'ajukan-publikasi.php',{activity_id:created.id,publication_version:current.publication_version}));
 await ok(post(admin,'tinjau-publikasi.php',{activity_id:created.id,publication_version:submitted.activity.publication_version,decision:'approved'}));
 assert.equal((await catalog('?id='+created.id)).activity.category,'health');assert.equal((await post(org,'ubah-kegiatan.php',{...change,content_version:current.content_version,publication_version:current.publication_version+2,operation_token:token(),category:'other'})).status(),409);
 checks.push('Category create/edit validates six codes, preserves omitted legacy fields and idempotent hashes, audits changes, rejects stale/token conflicts and remains protected by ownership/publication approval');
 const edge='C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';browser=await chromium.launch({executablePath:process.env.VOLUNOVA_BROWSER_PATH||(fs.existsSync(edge)?edge:undefined),headless:true});
 const context=await browser.newContext({storageState:await volunteer.client.storageState(),timezoneId:'America/Los_Angeles'}),page=await context.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
 async function axe(label){const r=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa','best-practice']).analyze();assert.deepEqual(r.violations.map(v=>v.id),[],label);checks.push('axe: '+label);}
 async function layout(label){for(const width of [320,390,768,1280]){await page.setViewportSize({width,height:844});for(const zoom of [false,true]){const style=zoom?await page.addStyleTag({content:'html {font-size:200%;}'}):null;assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),label+' '+width+' '+zoom);assert(await page.locator('select').evaluateAll(inputs=>inputs.every(e=>{const b=e.getBoundingClientRect(),p=e.closest('.field').getBoundingClientRect();return b.left>=p.left&&b.right<=p.right;})));if(style)await style.evaluate(e=>e.remove());}}await page.setViewportSize({width:390,height:844});await page.screenshot({path:path.join(out,label+'.png'),fullPage:true});}
 await page.goto(origin+'/volunova-home.html');await page.locator('#userName').filter({hasText:'volunteer03'}).waitFor();
 assert.deepEqual(await page.locator('.sidebar a, .sidebar button').allTextContents(),['Beranda','Profil','Kegiatan','Riwayat','Keluar']);assert.equal(await page.locator('[href*="rekomendasi"], #volunteerRecommendations').count(),0);assert(!(await page.locator('main').innerText()).includes('Rekomendasi'));
 await axe('Volunteer home without recommendations');await layout('volunteer-home-mobile');
 checks.push('Removed recommendations are absent from the Volunteer home/sidebar and the old endpoint returns 404 for guest and signed-in requests');
 await page.goto(origin+'/volunova-kegiatan.html');await page.locator('#list article').first().waitFor();assert.deepEqual(await page.locator('#category option').allTextContents(),['Semua kategori','Belum dikategorikan',...labels]);
 const original=page.url();await page.getByRole('button',{name:'Cari kegiatan',exact:true}).click();await page.getByLabel('Kategori kegiatan',{exact:true}).selectOption('education');assert.equal(page.url(),original);await page.getByRole('button',{name:'Tampilkan hasil',exact:true}).click();await page.waitForURL('**/volunova-kegiatan.html?category=education');await page.locator('#activityFeedback').filter({hasText:'ditampilkan'}).waitFor();await page.getByRole('button',{name:'Cari kegiatan',exact:true}).click();await axe('Category filter');await layout('category-mobile');await page.getByRole('button',{name:'Tutup',exact:true}).click();
 assert((await page.locator('#list').innerText()).includes('Kategori: Pendidikan'));await page.reload();await page.locator('#list article').first().waitFor();assert.equal(await page.locator('#category').inputValue(),'education');
 await page.getByRole('button',{name:'Cari kegiatan',exact:true}).click();await page.getByRole('button',{name:'Atur ulang filter',exact:true}).click();await page.waitForURL('**/volunova-kegiatan.html');await page.goBack();await page.locator('#list article').first().waitFor();assert.equal(await page.locator('#category').inputValue(),'education');
 await page.goto(origin+'/volunova-kegiatan-detail.html?id=21');await page.locator('#detail').filter({hasText:'Kategori'}).waitFor();assert((await page.locator('#detail').innerText()).includes('Pendidikan'));assert.equal(await page.evaluate(()=>window.pwned),undefined);
 const native=await browser.newContext({javaScriptEnabled:false,storageState:await volunteer.client.storageState()}),np=await native.newPage();await np.goto(origin+'/daftar-kegiatan.php');await np.getByLabel('Kategori kegiatan',{exact:true}).selectOption('education');await np.getByRole('button',{name:'Cari kegiatan',exact:true}).click();assert((await np.locator('main').innerText()).includes('Kategori: Pendidikan'));assert.equal(await np.locator('.sidebar [href*="rekomendasi"]').count(),0);
 checks.push('Interactive and native catalogue category controls agree; filtering, detail labels, URL reload/Back/reset and no-JS reads stay responsive at 320–1280px and 200% text');
 const orgContext=await browser.newContext({storageState:await org.client.storageState()}),op=await orgContext.newPage();await op.goto(origin+'/tambah-kegiatan.php');assert.equal(await op.locator('#f_category option').count(),7);await op.getByLabel('Kategori kegiatan (opsional)',{exact:true}).selectOption('community');
 for(const [field,value]of Object.entries(valid()))if(await op.locator('[name="'+field+'"]').count()&&field!=='creation_token')await op.locator('[name="'+field+'"]').fill(String(value));
 await op.getByRole('button',{name:'Simpan sebagai draft',exact:true}).click();await op.waitForURL('**/kegiatan-saya.php?id=*');assert((await op.locator('main').innerText()).includes('Pengembangan Komunitas'));
 const nativeOrg=await browser.newContext({javaScriptEnabled:false,storageState:await org.client.storageState()}),nop=await nativeOrg.newPage();await nop.goto(op.url());await nop.getByRole('link',{name:'Ubah kegiatan',exact:true}).click();assert.equal(await nop.locator('#f_category').inputValue(),'community');await nop.locator('#f_category').selectOption('other');await nop.getByRole('button',{name:'Simpan perubahan sebagai draft',exact:true}).click();await nop.waitForURL('**/kegiatan-saya.php?id=*');assert((await nop.locator('main').innerText()).includes('Lainnya'));
 const afterBrowserWrites=inspect();await catalog('?category=health');assert.deepEqual(inspect(),afterBrowserWrites);migrate();assert.deepEqual(inspect(),afterBrowserWrites);
 assert.deepEqual(errors,[]);checks.push('Organizer browser/native category creation/edit works; repeat migration preserves categories/audit and catalogue GET stays read-only');
 fs.writeFileSync(path.join(out,'results.json'),JSON.stringify({browser:browser.version(),checks},null,2));console.log(JSON.stringify({passed:checks.length,checks},null,2));
})().catch(e=>{console.error(e);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'php-server.log'),log);await browser?.close();await Promise.all(clients.map(c=>c.client?c.client.dispose():c.dispose()));if(server&&server.exitCode===null){server.kill();await once(server,'close');}if(setup)run('cleanup',base);});
