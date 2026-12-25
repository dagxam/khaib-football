'use strict';
// A real browser against the shipped entry point and an isolated, read-only synthetic career.
// Run from the repository root with: node .github/tests/staff-window-fit.cjs
const assert=require('node:assert/strict'),http=require('node:http'),fs=require('node:fs'),path=require('node:path'),os=require('node:os'),{spawn}=require('node:child_process');
const root=path.resolve('public'),pause=ms=>new Promise(r=>setTimeout(r,ms));
const binary=process.env.CHROME_BIN||[process.env['ProgramFiles(x86)']&&path.join(process.env['ProgramFiles(x86)'],'Microsoft/Edge/Application/msedge.exe'),'/usr/bin/google-chrome','/usr/bin/chromium'].find(p=>p&&fs.existsSync(p));
if(!binary){if(process.env.CI)throw Error('Set CHROME_BIN to a Chromium or Edge executable.');console.log('SKIP staff browser fit: set CHROME_BIN to run locally');process.exit(0);}
const roles=['club-manager','coach-main','coach-keeper','coach-reserve','coach-youth','academy-coach','academy-scout','scout','psychologist','surgeon','president'];
const names=['Индивидуальные тренировки','Тактическое обучение','Физическое развитие','Раскрытие потенциала','Подготовка резерва'];
const make=(i=0)=>({hired:true,active:true,identity:{name:'Александр',surname:'Проверочный',country:'RU'},level:3,xp:7,xpNext:40,maxLevel:10,
 attributes:names.map((label,j)=>({key:'s'+j,label,value:31+j,max:100})),
 effects:names.map((_,j)=>({label:'Эффект '+j,text:'Бонус к подготовке специалистов на предстоящие матчи и тренировки команды.'})),
 work:'Работает в клубе и получает опыт за завершённые действия.',label:'Скаут '+(i+1)});
const dev=Object.fromEntries(roles.map(r=>[r,make()]));dev.scout.members=Array.from({length:100},(_,i)=>({...make(i),identity:{name:'Имя',surname:'Скаут'+(i+1),country:'BR'}}));
const own={id:'fixture',name:'Тестовый клуб',city:'Тест',level:5,rating:50,managed:true};
const world={mine:own.id,clubs:[own],season:1,managerLevel:1,tables:{5:[]},youthTables:{5:[]},schedule:[],results:[],youthRounds:[],extras:[],officialLeagues:{},
 manager:{mail:[]},store:{wallet:2000,profession:'president',president:true,coaches:{main:{tier:'standard',report:{players:Array.from({length:30},(_,i)=>'ФамилияДлинная'+i),day:1,growth:1}}},staffDevelopment:dev},
 development:{main:[],youth:[],staff:['surgeon'],injuries:{},tactics:{},youthTactics:{},scorers:[]},
 scoutNetwork:{tiers:[{id:'basic',name:'Скаут'}],slots:{staff:100},hiredCounts:{basic:100}},
 academy:{prices:{green:500,scout:500},canHire:true,staff:{green:true,scout:true},pace:{growth:3,search:3},rounds:[]}};
const state={ok:true,version:1,viewSession:'test',authenticated:true,csrf:'test-only',world};
const {makeSessionFixture,verifySessionRoutes}=require('./helpers/career-session-scenarios.js');
const sessions=makeSessionFixture(state);
const {verifyHomeDashboard,openVisibleStaff}=require('./helpers/home-dashboard-fit.js');
let badPosts=0;
const server=http.createServer((req,res)=>{
 const url=new URL(req.url,'http://localhost');const json=x=>{res.setHeader('content-type','application/json; charset=utf-8');res.end(JSON.stringify(x));};
 if(sessions.serve(req,res,url,json))return;
 if(req.method!=='GET'){badPosts++;res.statusCode=405;return json({ok:false});}
 if(url.pathname==='/version.json')return json({version:'development'});
 const p=path.resolve(root,'.'+(url.pathname==='/'?'/index.html':url.pathname));if(!p.startsWith(root+path.sep)||!fs.existsSync(p)||!fs.statSync(p).isFile()){res.statusCode=404;return res.end();}
 res.setHeader('content-type',({'.html':'text/html; charset=utf-8','.js':'application/javascript; charset=utf-8','.css':'text/css; charset=utf-8','.json':'application/json','.png':'image/png','.svg':'image/svg+xml','.woff2':'font/woff2'})[path.extname(p)]||'application/octet-stream');fs.createReadStream(p).pipe(res);
});
async function main(){
 await new Promise(r=>server.listen(0,'127.0.0.1',r));const origin='http://127.0.0.1:'+server.address().port;
 const profile=fs.mkdtempSync(path.join(os.tmpdir(),'kf-staff-browser-'));let browser,ws;
 try{
  browser=spawn(binary,['--headless=new','--disable-gpu','--disable-dev-shm-usage','--disable-background-networking','--no-first-run','--disable-sync','--disable-extensions','--remote-debugging-address=127.0.0.1','--remote-debugging-port=0','--user-data-dir='+profile,'about:blank'],{stdio:'ignore',windowsHide:true});
  const portFile=path.join(profile,'DevToolsActivePort');for(let i=0;i<150&&!fs.existsSync(portFile);i++)await pause(100);
  const port=Number(fs.readFileSync(portFile,'utf8').split(/\r?\n/)[0]);const tabs=await (await fetch('http://127.0.0.1:'+port+'/json/list')).json();
  ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise((ok,no)=>{ws.onopen=ok;ws.onerror=no;});
  let id=0;const errors=[],sameDocumentUrls=[];const ops=new Map();const send=(method,params={})=>new Promise((ok,no)=>{const n=++id;ops.set(n,[ok,no]);ws.send(JSON.stringify({id:n,method,params}));});
  ws.onmessage=e=>{const m=JSON.parse(e.data);if(m.method==='Page.navigatedWithinDocument')sameDocumentUrls.push(m.params.url);if(m.method==='Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text);if(ops.has(m.id)){const [ok,no]=ops.get(m.id);ops.delete(m.id);m.error?no(Error(m.error.message)):ok(m.result);}};
  const js=async(expression)=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;};
  await send('Page.enable');await send('Runtime.enable');
  async function ready(expr){for(let i=0;i<70;i++){if(await js(expr))return;await pause(60);}throw Error('Missing '+expr+' / '+await js("document.querySelector('#career-boot-message')?.textContent+' / '+document.querySelector('#online-status')?.textContent+' / '+location.href")+' / '+errors.join('; '));}
  const settle=()=>js('new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(r,30))))');
  const fit=function(sel){
   const el=document.querySelector(sel),r=el.getBoundingClientRect(),problem=[];if(r.left<-.6||r.top<-.6||r.right>innerWidth+.6||r.bottom>innerHeight+.6)problem.push('viewport');
   const bounds=Array.from(el.querySelectorAll('button,dt,dd,.kf-staff-meter,.kf-staff-work-note,.kf-staff-effects dd,.kf-team-staff-empty,.kf-team-staff-heading,.kf-job-page p,.kf-job-page small,.player-national-name')).filter(x=>x.getClientRects().length&&!x.closest('[hidden],[data-kf-offpage]'));
   for(const x of bounds){const page=el.matches('.kf-job-single')?x.closest('.kf-job-page'):null;let tall=false;if(page){x.scrollIntoView({block:'nearest'});tall=x.getBoundingClientRect().height>page.clientHeight;if(tall){x.scrollIntoView({block:'start'});let q=x.getBoundingClientRect(),box=page.getBoundingClientRect();if(q.top<box.top-2||q.top>box.bottom)problem.push('long report start unreachable');x.scrollIntoView({block:'end'});q=x.getBoundingClientRect();box=page.getBoundingClientRect();if(q.bottom>box.bottom+2||q.bottom<box.top)problem.push('long report end unreachable');}}const a=x.getBoundingClientRect();if(a.width===0||a.height===0)continue;for(let p=x.parentElement;p&&el.contains(p);p=p.parentElement){const b=p.getBoundingClientRect(),s=getComputedStyle(p);if(!/(clip|hidden|auto|scroll)/.test(s.overflowX+' '+s.overflowY)&&p!==el)continue;if((!(tall&&(p===page||p===el))&&(a.top<b.top-1.6||a.bottom>b.bottom+1.6))||a.left<b.left-1.6||a.right>b.right+1.6){problem.push(x.tagName+':'+x.className+' in '+p.className+' '+[a.left,a.right,b.left,b.right,a.top,a.bottom,b.top,b.bottom].map(Math.round).join('/'));break;}}}
   for(const x of [el,...el.querySelectorAll('*')]){if(!x.getClientRects().length)continue;const s=getComputedStyle(x);if(/auto|scroll/.test(s.overflowY)&&x.scrollHeight>x.clientHeight+1&&!(el.matches('.kf-job-single')&&x.matches('.kf-job-page'))||/auto|scroll/.test(s.overflowX)&&x.scrollWidth>x.clientWidth+1)problem.push('scroll: '+x.className);}
   return problem;
  };
  const measure=sel=>js('('+fit.toString()+')('+JSON.stringify(sel)+')');
  if(!process.argv.includes('--session-only')&&!process.argv.includes('--small-staff-only')){
   await verifyHomeDashboard({world,dev,send,origin,js,ready,settle,baseline:process.argv.includes('--home-baseline'),arrowsOnly:process.argv.includes('--arrows-only')});
   assert.deepEqual(errors,[],'No uncaught exceptions while switching or resizing the dashboard');
  }
  if(process.argv.includes('--home-only')||process.argv.includes('--home-baseline')||process.argv.includes('--arrows-only')){assert.equal(badPosts,0,'Dashboard viewing must not mutate even the fixture world');return;}
  for(const [w,h] of process.argv.includes('--session-only')?[]:process.argv.includes('--small-staff-only')?[[480,300],[320,360]]:[[480,300],[320,360],[1440,900],[1280,600],[390,844],[320,568],[568,320],[320,440]]){
   await send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:false});
   await send('Page.navigate',{url:origin+'/online.html?tab=home'});await ready("!!document.querySelector('.kf-dashboard-staff-panel button[aria-label]')");
   await openVisibleStaff({js,ready,settle},'surgeon');await settle();
   assert.deepEqual(await measure('.kf-job-detail[open]'),[],'dashboard specialist '+w+'x'+h);
   const compact=w<=740||h<=540;const detailSize=await js("(()=>{const r=document.querySelector('.kf-job-detail').getBoundingClientRect();return [r.width/innerWidth,r.height/innerHeight]})()");
   assert.ok(Math.abs(detailSize[0]-(compact?0.98:.64))<.015);assert.ok(Math.abs(detailSize[1]-(compact?0.96:.82))<.015);
   await js("document.querySelector('.kf-job-detail .kf-job-heading button').click()");await settle();
   await js("document.querySelector('.kf-dashboard-staff-panel .restored-panel-head button[aria-label]').click()");await ready("!!document.querySelector('#shared-career-window[open][data-view=staff] .kf-staff-directory[data-fit=percent]')");await settle();
   const directory='#shared-career-window[open]';const problems=await measure(directory);if(problems.length){console.log(await js(`['#shared-career-window','.shared-work-head','.shared-work-body','#online-content','.kf-gallery-header','.staff-workspace-personnel','.kf-staff-directory','.kf-staff-gallery-card'].map(k=>{const x=document.querySelector(k),r=x.getBoundingClientRect(),s=getComputedStyle(x);return [k,...[r.left,r.right,r.top,r.bottom].map(Math.round),s.gridTemplateRows,s.height,x.style.cssText]})`));}assert.deepEqual(problems,[],w+'x'+h+' directory');const outer=await js("(()=>{const r=document.querySelector('#shared-career-window').getBoundingClientRect();return [r.width/innerWidth,r.height/innerHeight]})()");assert.ok(Math.abs(outer[0]-(compact?0.98:.92))<.015);assert.ok(Math.abs(outer[1]-(compact?0.96:.92))<.015);
   assert.equal(await js("document.querySelectorAll('#shared-career-window .club-staff-tabs,#shared-career-window .kf-staff-filters').length"),0);
   const keys=await js("(()=>{const s=document.querySelector('.kf-staff-directory-page'),out=[];for(let i=0;i<s.options.length;i++){s.selectedIndex=i;s.dispatchEvent(new Event('change'));out.push(...Array.from(document.querySelectorAll('.kf-staff-directory [data-staff-entry]'),x=>x.dataset.staffEntry));}s.selectedIndex=0;s.dispatchEvent(new Event('change'));return out})()");
   assert.equal(keys.length,110,'exactly ten non-scout appointments plus one hundred members');
   assert.equal(new Set(keys).size,keys.length,'no repeated shared role on a later page');
   for(let n=0;n<100;n++)assert.ok(keys.includes('scout:'+n));
   assert.ok(keys.includes('president')&&keys.includes('coach-keeper')&&keys.includes('coach-reserve'));

   const reveal=async key=>{
    const row='.kf-staff-directory [data-staff-entry="'+key+'"]';
    for(let i=0;i<120&&!await js('!!document.querySelector('+JSON.stringify(row)+')');i++){
     await js("(()=>{const s=document.querySelector('.kf-staff-directory-page');if(!s||s.options.length<2)throw Error('Missing personnel page');s.selectedIndex=(s.selectedIndex+1)%s.options.length;s.dispatchEvent(new Event('change'))})()");
    }
    await ready('!!document.querySelector('+JSON.stringify(row)+')');return row;
   };
   const open=async key=>{const row=await reveal(key);await js('(()=>{const b=document.querySelector('+JSON.stringify(row)+');b.focus();b.click()})()');await ready("!!document.querySelector('.kf-job-detail[open]')");await settle();};
   const details='.kf-job-detail[open]';
   const readPages=async()=>{const found=new Set();let done=false;for(let i=0;i<35&&!done;i++){
    assert.deepEqual(await measure(details),[],w+'x'+h+' detail page '+i);
    const p=await js("(()=>{const d=document.querySelector('.kf-job-detail'),a=[...d.querySelectorAll('.kf-staff-attribute dt,.kf-staff-effects dt,.kf-staff-work-note,button')].filter(x=>x.getClientRects().length).map(x=>x.textContent.trim()),n=d.querySelector('.kf-job-pager button:last-child');const end=!n||n.disabled||!n.getClientRects().length;if(!end)n.click();return {a,end};})()");p.a.forEach(x=>found.add(x));done=p.end;
   }assert.ok(done);return found;};
   await open('surgeon');assert.equal(await js("document.querySelector('.kf-job-detail .kf-job-pager')===null"),true,'directory profile uses one continuous page');const have=await readPages();for(const n of [...names,...names.map((_,j)=>'Эффект '+j),make().work,'В медцентр'])assert.ok(have.has(n),'missing '+n);await js("document.querySelector('.kf-job-detail .kf-job-heading button').click()");await settle();
   // Exercise a generated coach report longer than a short phone's full detail area.
   await open('coach-main');const coachBits=new Set();
   for(let p=0;p<35;p++){assert.deepEqual(await measure(details),[],w+'x'+h+' coach '+p);
    const bits=await js("(()=>{const d=document.querySelector('.kf-job-detail'),a=[...d.querySelectorAll('.coach-staff-card *')].filter(e=>e.getClientRects().length&&!e.childElementCount).map(e=>e.textContent),b=d.querySelector('.kf-job-pager button:last-child'),done=!b||b.disabled||!b.getClientRects().length;if(!done)b.click();return {a,done}})()");
    bits.a.forEach(t=>coachBits.add(t));if(bits.done)break;
   }
   const report=[...coachBits].join('');for(let i=0;i<30;i++)assert.ok(report.includes('ФамилияДлинная'+i),'report omitted player '+i);
   assert.ok(report.includes('Включить')&&report.includes('Уволить'),'coach controls not reachable');
   await js("document.querySelector('.kf-job-detail .kf-job-heading button').click()");await settle();
   await open('scout:99');const scoutInfo=await readPages();assert.ok(scoutInfo.has(names[4]));assert.ok(scoutInfo.has('К экспедициям'));
   // Closing restores focus to the roster. Resize while a record is open rather than only on opening.
   await send('Emulation.setDeviceMetricsOverride',{width:h,height:w,deviceScaleFactor:1,mobile:false});await settle();assert.deepEqual(await measure(details),[],'rotate');
   await js("document.querySelector('.kf-job-detail .kf-job-heading button').click()");await settle();
   const restored=await js("document.activeElement?.dataset.staffRole");assert.equal(restored,'scout');
   console.log('PASS '+w+'x'+h+' catalog, skills, effects, work, actions, 100 scouts and rotation');
  }
  // A vacant medical post must not lock the actual treatment screen. An occupied
  // legacy manager/leader still receives a detail record rather than a fake vacancy.
  const physician=dev.surgeon,president=dev.president,previous=world.development.staff,manager=world.store.clubManager,psy=world.store.psychologists;
  try{
   dev.surgeon={...physician,hired:false};delete dev.president;world.development.staff=[];
   world.store.clubManager={enabled:false,tier:'red'};world.store.psychologists={red:true};
   await send('Emulation.setDeviceMetricsOverride',{width:1280,height:600,deviceScaleFactor:1,mobile:false});
   await send('Page.navigate',{url:origin+'/online.html?tab=staff'});await ready("!!document.querySelector('.kf-staff-directory[data-fit=percent]')");await settle();
   await js("(()=>{const s=document.querySelector('.kf-staff-directory-page');s.selectedIndex=0;s.dispatchEvent(new Event('change'))})()");await settle();
   assert.equal(await js("!!document.querySelector('.kf-staff-directory [data-staff-role=surgeon]')"),false);
   const detailOpen=async key=>{
    await js("(()=>{const s=document.querySelector('.kf-staff-directory-page'),sel="+JSON.stringify('.kf-staff-directory [data-staff-entry="'+key+'"]')+";for(let i=0;i<s.options.length&&!document.querySelector(sel);i++){s.selectedIndex=(s.selectedIndex+1)%s.options.length;s.dispatchEvent(new Event('change'));}const card=document.querySelector(sel);if(!card)throw Error('Missing employee '+sel);card.focus();card.click()})()");
    await ready("!!document.querySelector('.kf-job-detail[open]')");await settle();
   };
   const close=async()=>{await js("document.querySelector('.kf-job-detail .kf-job-heading button').click()");await settle();};
   for(let i=0;i<2;i++){
    await detailOpen('coach-main');
    assert.equal(await js("Array.from(document.querySelectorAll('.kf-job-detail button')).filter(x=>x.textContent==='Запросы и решения').length"),1,'no duplicated leader actions');
    assert.equal(await js("Array.from(document.querySelectorAll('.kf-job-detail button')).filter(x=>x.textContent==='Включить').length"),1,'no duplicated old trainer action');
    await close();
    await detailOpen('club-manager');
    assert.equal(await js("Array.from(document.querySelectorAll('.kf-job-detail button')).filter(x=>x.textContent==='Включить').length"),1,'no duplicated manager toggle');
    assert.equal(await js("Array.from(document.querySelectorAll('.kf-job-detail button')).filter(x=>x.textContent==='Уволить').length"),1,'no duplicated manager dismiss');
    await close();
    await detailOpen('psychologist');
    assert.equal(await js("Array.from(document.querySelectorAll('.kf-job-detail button')).filter(x=>x.textContent==='Уволить').length"),1,'no duplicated psychologist dismiss');
    await close();
   }
   await detailOpen('president');assert.ok(await js("!!document.querySelector('.kf-job-detail .kf-staff-development')"),'legacy appointment still renders a profile container');
   assert.ok(await js("document.querySelector('.kf-job-detail').textContent.includes('Сервер пока не передал характеристики сотрудника.')"));
   assert.equal(await js("Array.from(document.querySelectorAll('.kf-job-detail button')).filter(x=>x.textContent==='Здоровье игроков').length"),1);
   await js("(()=>{const d=document.querySelector('.kf-job-detail'),target=Array.from(d.querySelectorAll('button')).find(b=>b.textContent==='Здоровье игроков');for(let i=0;i<35&&!target.getClientRects().length;i++)d.querySelector('.kf-job-pager button:last-child').click();if(!target.getClientRects().length)throw Error('Health action is not visible');target.scrollIntoView({block:'nearest'});target.click()})()");
   await ready("document.querySelector('#shared-career-window')?.dataset.view==='medical'&&!!document.querySelector('.kf-med-center')");
   console.log('PASS health screen is reachable without an employed doctor, legacy profile is present, old trainer controls do not duplicate');
  }finally{dev.surgeon=physician;dev.president=president;world.development.staff=previous;world.store.clubManager=manager;world.store.psychologists=psy;}
  // Human coach card must never repeat an account login in the common profile.
  const employment=world.store.employment,profession=world.store.profession,owns=world.store.president,main=world.store.coaches.main,coachData=dev['coach-main'],leadership=world.store.leadership;
  try{
   world.store.profession='manager';world.store.president=false;
   world.store.employment={staff:{coach:{login:'PRIVATE_COLLEAGUE_LOGIN_COACH'}}};delete world.store.coaches.main;
   world.store.leadership={role:'manager',people:[{role:'coach',human:true,profile:{name:'Али Тренеров',country:'RU'}}]};
   dev['coach-main']={...coachData,human:true};
   await send('Page.navigate',{url:origin+'/online.html?tab=staff'});await ready("!!document.querySelector('.kf-staff-directory[data-fit=percent]')");await settle();
   await js("(()=>{const s=document.querySelector('.kf-staff-directory-page');for(let i=0;i<s.options.length&&!document.querySelector('.kf-staff-directory [data-staff-entry=coach-main]');i++){s.selectedIndex=(s.selectedIndex+1)%s.options.length;s.dispatchEvent(new Event('change'));}document.querySelector('.kf-staff-directory [data-staff-entry=coach-main]').click()})()");
   await ready("!!document.querySelector('.kf-job-detail[open]')");await settle();
   assert.ok(await js("document.querySelector('.kf-job-detail').textContent.includes('Действующий трудовой договор')"));
   assert.ok(!await js("document.querySelector('.kf-job-detail').textContent.includes('PRIVATE_COLLEAGUE_LOGIN_COACH')"),'private login not repeated in legacy management');
   assert.equal(await js("document.querySelectorAll('.kf-job-detail .staff-candidate-profile,.kf-job-detail .coach-staff-card .kf-role-heading').length"),0,'no duplicate legacy identity');
   console.log('PASS human trainer detail retains contract without account login or old identity');
  }finally{world.store.employment=employment;world.store.profession=profession;world.store.president=owns;world.store.coaches.main=main;dev['coach-main']=coachData;world.store.leadership=leadership;}
  if(process.argv.includes('--small-staff-only')){assert.equal(badPosts,0);return;}
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});
  await verifySessionRoutes({sessions,send,origin,js,ready,pause,sameDocumentUrls});
  assert.equal(badPosts,0,'No unplanned mutations, even on the fixture server');
 }finally{
  ws?.close();if(browser){const stopped=new Promise(r=>browser.once('exit',r));browser.kill();await Promise.race([stopped,pause(2000)]);}
  // Only this test's freshly allocated browser profile, never a user's profile.
  try{if(path.dirname(path.resolve(profile))===path.resolve(os.tmpdir())&&path.basename(profile).startsWith('kf-staff-browser-'))fs.rmSync(profile,{recursive:true,force:true,maxRetries:4,retryDelay:100});}catch{}
  server.closeAllConnections();server.close();
 }
}
main().catch(e=>{console.error(e);process.exitCode=1;});
