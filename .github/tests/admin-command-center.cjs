'use strict';
// Exercise the shipped HTML, CSS and JS against a bounded loopback fixture; no real accounts or gifts.
const assert=require('node:assert/strict'),http=require('node:http'),fs=require('node:fs'),path=require('node:path'),os=require('node:os'),{spawn}=require('node:child_process');
const root=path.resolve('public'),pause=ms=>new Promise(r=>setTimeout(r,ms));
const binary=process.env.CHROME_BIN||['/usr/bin/google-chrome','/usr/bin/chromium'].find(p=>fs.existsSync(p));
if(!binary){if(process.env.CI)throw Error('Set CHROME_BIN for admin command center tests.');console.log('SKIP admin browser: CHROME_BIN not set');process.exit(0);}
const clubs=Array.from({length:15},(_,i)=>({id:'club'+i,name:'Клуб '+i,level:2,balance:150*i,managed:i===0,color:'#4b714c',
 crest:{shape:'diamond',pattern:'stripe',symbol:'letters',letterText:'ТК'}}));
const careers=['coach','manager','president'].map((role,i)=>({id:String(i+1),role,clubId:'club'+i,club:'Клуб '+i,name:'Карточка Проверочная',login:'test-'+role,
 level:5,presidentLevel:2,personalKC:1100,balance:100,coachXP:0,managerXP:0,presidentXP:100,skillAttributes:{president:{},manager:{},coach:{}}}));
const store=[
 {id:'club-manager-red',name:'Управляющий RED',tier:'red',type:'club-manager'},
 {id:'club-manager-gold',name:'Управляющий GOLD',tier:'gold',type:'club-manager'},
 {id:'club-manager-silver',name:'Управляющий SILVER',tier:'silver',type:'club-manager'},
 {id:'coach-main-standard',name:'Тренер',tier:'gold',type:'coach-main'},
 {id:'coach-main-red',name:'Старый тренер',tier:'red',type:'coach-main'},
 {id:'new-kit',name:'Золотая форма клуба',type:'kit'},
 {id:'empty',name:'Товар закончился',type:'kit',stock:0},
 {id:'inactive',name:'Скрытый товар',type:'kit',active:false}
].map(x=>({active:true,stock:null,price:200,...x}));
const giftPlayers=Array.from({length:16},(_,i)=>({id:'p'+i,name:'Тестовый '+i,position:i===14?'ВРТ':'НАП',age:23,country:'BR',rating:80+i}));
const data={clubs,careers,clubLogos:{club1:'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jO7sAAAAASUVORK5CYII='},
 divisions:{2:'Второй дивизион'},season:4,round:3,audit:[],calendar:{date:'2026-12-01',status:'paused'},
 shop:store,giftItems:[...store.map(({id,name})=>({id,name})),{id:'training:team',name:'Командная тренировка'},{id:'medic:surgeon',name:'Врач'}],giftPlayers};
const posts=[],types={'.js':'text/javascript','.css':'text/css','.html':'text/html','.svg':'image/svg+xml','.png':'image/png'};
const server=http.createServer((req,res)=>{
 const url=new URL(req.url,'http://127.0.0.1'),json=x=>{res.setHeader('content-type','application/json; charset=utf-8');res.end(JSON.stringify(x));};
 if(url.pathname==='/api/admin.php'){
  if(req.method==='GET'&&url.searchParams.get('action')==='me')return json({ok:true,csrf:'fake-token',data});
  if(req.method==='POST'&&url.searchParams.get('action')==='change'){let body='';req.on('data',v=>body+=v);return req.on('end',()=>{posts.push(JSON.parse(body));json({ok:true,data});});}
  res.statusCode=404;return json({ok:false});
 }
 if(url.pathname==='/version.json')return json({version:'development'});
 const p=path.resolve(root,'.'+url.pathname);if(!p.startsWith(root+path.sep)||!fs.existsSync(p)||!fs.statSync(p).isFile()){res.statusCode=404;return res.end();}
 res.setHeader('content-type',types[path.extname(p)]||'application/octet-stream');fs.createReadStream(p).pipe(res);
});
async function run(){
 await new Promise(r=>server.listen(0,'127.0.0.1',r));const origin='http://127.0.0.1:'+server.address().port;
 const tmp=fs.mkdtempSync(path.join(os.tmpdir(),'kf-admin-center-'));let browser,ws;
 try{
  browser=spawn(binary,['--headless=new','--disable-gpu','--disable-dev-shm-usage','--disable-background-networking','--no-first-run','--disable-sync','--disable-extensions','--remote-debugging-address=127.0.0.1','--remote-debugging-port=0','--user-data-dir='+tmp,'about:blank'],{stdio:'ignore',windowsHide:true});
  const file=path.join(tmp,'DevToolsActivePort');for(let i=0;i<200&&!fs.existsSync(file);i++)await pause(100);
  if(!fs.existsSync(file))throw Error('Chromium did not start');
  const port=fs.readFileSync(file,'utf8').split(/\r?\n/)[0],tabs=await(await fetch('http://127.0.0.1:'+port+'/json/list')).json();
  ws=new WebSocket(tabs.find(v=>v.type==='page').webSocketDebuggerUrl);await new Promise((ok,no)=>{ws.onopen=ok;ws.onerror=no;});
  let id=0;const ops=new Map(),errors=[];
  const send=(method,params={})=>new Promise((ok,no)=>{ops.set(++id,[ok,no]);ws.send(JSON.stringify({id,method,params}));});
  ws.onmessage=e=>{const m=JSON.parse(e.data);if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text);if(ops.has(m.id)){const [ok,no]=ops.get(m.id);ops.delete(m.id);m.error?no(Error(m.error.message)):ok(m.result);}};
  const js=async expr=>{const r=await send('Runtime.evaluate',{expression:expr,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;};
  await send('Page.enable');await send('Runtime.enable');
  const wait=async q=>{for(let i=0;i<100;i++){if(await js(q))return;await pause(40);}throw Error('Missing '+q+' / '+errors);};
  const click=async selector=>{await js('document.querySelector('+JSON.stringify(selector)+').click()');};
  const labelClick=async txt=>{await js("[...document.querySelectorAll('#adm-form button')].find(x=>x.textContent==="+JSON.stringify(txt)+").click()");};
  const navigate=async key=>{await js("(()=>{const t=document.querySelector('#adm-menu-toggle');if(t.getClientRects().length&&t.getAttribute('aria-expanded')==='false')t.click();document.querySelector('#adm-nav [data-tab="+key+"]').click()})()");};
  for(const [w,h] of [[1440,900],[1366,768],[1024,640],[768,1024],[390,844],[320,568],[568,320]]){
   await send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:false});await send('Page.navigate',{url:origin+'/admin.html'});await wait("!!document.querySelector('.adm-command-title')");
   const dims=await js("(()=>{const s=document.querySelector('.adm-sidebar'),m=document.querySelector('.adm-main-area'),before=s.getBoundingClientRect().top;m.scrollTop=120;return [document.documentElement.scrollWidth,s.clientHeight,s.scrollHeight,m.scrollWidth,m.clientWidth,s.getBoundingClientRect().top-before]})()");
   assert.ok(dims[0]<=w+1&&dims[3]<=dims[4]+1,'no page or workspace overflow '+w+'x'+h+' '+dims);
   if(w>760){assert.ok(dims[2]<=dims[1]+1,'sidebar fits '+w+'x'+h+' '+dims);assert.equal(dims[5],0);}
   assert.equal(await js("document.querySelectorAll('#adm-nav [data-tab=dashboard]').length"),0);
   assert.equal(await js("document.querySelector('#adm-overview-link').getAttribute('aria-current')"),'page');
   for(const role of ['coaches','managers','presidents']){await navigate(role);assert.equal(await js("document.querySelectorAll('.adm-directory-card').length"),1);assert.equal(await js("document.querySelector('.adm-monogram').textContent"),'КП');}
   await navigate('clubs');assert.equal(await js("document.querySelectorAll('.adm-team-card').length"),12);
   assert.ok(await js("!!document.querySelector('.adm-team-card .kf-crest-letter-svg')&&!!document.querySelector('.adm-team-card .adm-crest img')"));
   await click('#adm-overview-link');await wait("!!document.querySelector('.adm-command-title')");
  }
  await navigate('coaches');await click('.adm-person-open');await labelClick('Подарить футболиста');
  assert.equal(await js("document.querySelectorAll('.adm-choice').length"),12);assert.ok(await js("document.querySelector('#adm-form button[type=submit]').disabled"));
  await js("(()=>{const q=document.querySelector('.adm-gift-picker input[type=search]');q.value='ВРТ';q.dispatchEvent(new Event('input'))})()");
  assert.equal(await js("document.querySelectorAll('.adm-choice').length"),1);assert.ok(await js("document.querySelector('.adm-choice').textContent.includes('23 года')"));
  await click('.adm-choice input');assert.equal(posts.length,0);await click('#adm-close');assert.equal(posts.length,0);
  await click('.adm-person-open');await labelClick('Подарить товар');
  const ids=await js("[...document.querySelectorAll('input[type=radio]')].map(e=>e.value)");
  assert.deepEqual(ids,['club-manager-red','coach-main-standard','new-kit','training:team','medic:surgeon']);
  assert.ok(await js("document.querySelector('.adm-choice').textContent.includes('Менеджер')&&!document.querySelector('.adm-picker-grid').textContent.includes('Управляющий')"));
  await click('input[value=new-kit]');assert.equal(posts.length,0);await click('#adm-form button[type=submit]');await wait("!document.querySelector('#adm-dialog').open");
  assert.equal(posts.length,1);const p=posts[0];assert.equal(p.op,'person-item');assert.equal(p.product,'new-kit');assert.equal(p.account,'1');assert.equal(p.role,'coach');assert.equal(p.club,'club0');assert.equal(p.csrf,'fake-token');assert.ok(p.request);
  assert.deepEqual(errors,[]);console.log('PASS admin overview, brand navigation, fixed sidebar, directories and confirmed gifts at seven screen sizes');
 }finally{
  ws?.close();if(browser){const finish=new Promise(r=>browser.once('exit',r));browser.kill();await Promise.race([finish,pause(1500)]);}
  if(path.dirname(tmp)===os.tmpdir()&&path.basename(tmp).startsWith('kf-admin-center-'))try{fs.rmSync(tmp,{recursive:true,force:true,maxRetries:3});}catch{}
  server.closeAllConnections();server.close();
 }
}
run().catch(e=>{console.error(e);process.exitCode=1;});
