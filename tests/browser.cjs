const {chromium}=require('playwright'), fs=require('fs'),assert=require('node:assert/strict');
if (!process.env.SEJUK_TEST_DIR) throw new Error('Gunakan server dan DB uji terpisah');
const root='http://127.0.0.1:18139/',dir=process.env.SEJUK_TEST_DIR+'/',pwd=Object.fromEntries(fs.readFileSync(dir+'demo','utf8').trim().split(/\r?\n/).slice(0,2).map(x=>x.split(/\s+/)));
(async()=>{
const browser=await chromium.launch({channel:'chrome',headless:true});
try{
const p=await browser.newPage({viewport:{width:1440,height:980},deviceScaleFactor:1.25});p.setDefaultTimeout(4500);
p.on('pageerror',e=>console.log('ERROR',e.message));
const go=async path=>{let r=await p.goto(root+path);return r.status()};
const fill=async o=>{for(const [n,v] of Object.entries(o))await p.locator('[name="'+n+'"]').first().fill(v)};
const submit=async selector=>{await Promise.all([p.waitForNavigation(),p.locator(selector+' :is([type=submit],.submit-auth)').first().click()])};
const login=async u=>{await go('login.php');await fill({username:u,password:pwd[u]});await submit('#login-form');assert(p.url().includes('dashboard.php'))};
const shot=async n=>{await p.evaluate(()=>document.fonts.ready);await p.screenshot({path:dir+n+'.png'})};
const logout=async()=>{await p.locator('form[action$="logout.php"]').first().evaluate(f=>f.submit());await p.waitForURL('**/index.php')};
const sim=async vals=>{await p.locator('#sim-reset').click();for(const [g,v] of Object.entries(vals))await p.selectOption('#sim-'+g,v)};
assert.equal(await go(''),200);
await sim({G02:'0.5',G13:'0.7'});await p.waitForFunction(()=>document.querySelector('#sim-main-pct').textContent==='60,03%');console.log('rounding');
await sim({G02:'1.0',G10:'1.0'});await p.locator('#sim-status').waitFor({state:'visible'});console.log('conflict');
await sim({G11:'0.7',G12:'1.0',G20:'0.5'});await p.waitForFunction(()=>document.querySelector('#sim-main-pct').textContent==='97,77%');
await p.evaluate(()=>{document.documentElement.style.scrollBehavior='auto';window.scrollTo(0,document.querySelector('#simulasi').offsetTop-65)});await p.waitForTimeout(600);await shot('sim');
await login('user');assert.equal(await go('admin/dashboard.php'),403);await go('user/konsultasi.php');
const consult=async vals=>{await go('user/konsultasi.php');for(const [k,v] of Object.entries(vals))await p.locator('input[name="cf['+k+']"][value="'+v+'"]').evaluate(e=>e.click());await submit('#consultation')};
await consult({G02:'1.0',G10:'1.0'});assert((await p.innerText('body')).includes('Pilih salah satu'));
for(let [vals,expected,name] of [[{G01:'0.5',G03:'1.0'},'70%','jurnal'],[{G11:'0.7',G12:'1.0',G20:'0.5'},'97,77%','penuh']]){
await consult(vals);assert((await p.innerText('body')).includes(expected));await p.pdf({path:dir+'laporan-'+name+'-a4.pdf',format:'A4',printBackground:true});}
const history=p.url();await shot('hasil');await go('user/riwayat.php');assert((await p.innerText('body')).includes('97,77%'));console.log('user, A4, history');await logout();
const username='uji'+Date.now();pwd[username]='demo'+Date.now();await go('register.php');await fill({username,nama:'Penguji Lokal',password:pwd[username],konfirmasi:pwd[username]});await submit('form');await login(username);assert.equal(await go(history.slice(root.length)),404);await go('user/dashboard.php');await logout();console.log('register, privacy');
await login('admin');await go('admin/pengetahuan.php');await shot('admin');
const crud=async (path,data,edit)=>{
await go('admin/'+path+'.php');
const post=async obj=>{const token=await p.locator('[name=csrf_token]').first().inputValue();const r=await p.request.post(p.url(),{form:{csrf_token:token,...obj}});assert.equal(r.status(),200);await p.reload()};
const records=async()=>p.locator('[data-record]').evaluateAll(es=>es.map(e=>JSON.parse(e.dataset.record)));
const find=async obj=>(await records()).find(r=>Object.keys(obj).every(k=>String(r[k])===obj[k]));
await post({action:'create',...data});let row=await find(data);assert(row);let id=row.id;await post({action:'update',id,...data,...edit});assert(await find({...data,...edit}));await post({action:'delete',id});assert(!(await records()).find(r=>r.id===id));console.log('CRUD '+path)};
const code=String(Date.now()).slice(-7);
await crud('gejala',{kode_gejala:'G'+code,nama_gejala:'Uji lokal'},{nama_gejala:'Revisi lokal'});
await crud('komponen',{kode_komponen:'K'+code,nama_komponen:'Uji lokal',kode_solusi:'S'+code,solusi:'Uji'},{solusi:'Revisi'});
await crud('pengetahuan',{komponen_id:'2',gejala_id:'1',cf_pakar:'0.45',sumber_gejala:'Latihan',asal_bobot:'Lokal'},{cf_pakar:'0.65'});
await go('admin/riwayat.php');assert((await p.innerText('body')).includes('97,77%'));console.log('PASS');
}finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});


