'use strict';
// A real browser against the shipped entry point and an isolated, read-only synthetic career.
// Run from the repository root with: node .github/tests/staff-role-labels.cjs
const assert=require('node:assert/strict'),http=require('node:http'),fs=require('node:fs'),path=require('node:path'),os=require('node:os'),{spawn}=require('node:child_process');
const root=path.resolve('public'),pause=ms=>new Promise(r=>setTimeout(r,ms));
const binary=process.env.CHROME_BIN||[process.env['ProgramFiles(x86)']&&path.join(process.env['ProgramFiles(x86)'],'Microsoft/Edge/Application/msedge.exe'),'/usr/bin/google-chrome','/usr/bin/chromium'].find(p=>p&&fs.existsSync(p));
if(!binary){if(process.env.CI)throw Error('Set CHROME_BIN to a Chromium or Edge executable.');console.log('SKIP personnel role browser checks: set CHROME_BIN to run locally');process.exit(0);}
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
 development:{main:[],youth:[],staff:['surgeon'],tactics:{},youthTactics:{},scorers:[]},
 scoutNetwork:{tiers:[{id:'basic',name:'Скаут'}],slots:{staff:100},hiredCounts:{basic:100}},
 academy:{prices:{green:500,scout:500},canHire:true,staff:{green:true,scout:true},pace:{growth:3,search:3},rounds:[]}};
const clubs=Array.from({length:16},(_,i)=>({...own,id:i?'fixture-'+i:own.id,name:'Клуб '+(i+1),managed:i===0}));
const rows=clubs.map((c,i)=>({id:c.id,p:5,w:5-i%5,d:0,l:i%5,gf:10-i%5,ga:i%5,pts:15-i%5*3}));
world.clubs=clubs;world.tables[5]=rows;world.youthTables[5]=[...rows].reverse();world.officialLeagues={5:{teams:16,up:2,playoffs:2,down:2,downPlayoffs:2,rounds:30}};
world.calendar={day:1};world.development.injuries={};world.academy={...world.academy,players:[],graduates:[],tactics:{},rows:[rows[1],...rows.filter((_,i)=>i!==1)],rounds:[{label:'Тур 1',matches:[{home:clubs[1].id,away:own.id,hg:3,ag:0}]}],country:'RU'};
const candidate={name:'Михаил Проверочный',age:47,nationality:'Россия',country:'RU',avatar:'manager-5',tier:'platinum',skills:{tactics:90,preparation:22}};
const coachAttributes=[['tactics','Тактика',90],['preparation','Подготовка',22],['motivation','Мотивация',72],['youth','Работа с молодёжью',65],['discipline','Дисциплина',45],['analysis','Анализ соперника',85]].map(([key,label,value])=>({key,label,value,max:100}));
dev['coach-main']={...dev['coach-main'],human:false,profile:{identity:{name:'Михаил Проверочный',age:47,country:'RU',birthplace:'Москва',avatar:'manager-5'},human:false,self:false,level:4,xp:75,xpNext:120,maxLevel:10,totalXP:75,attributes:coachAttributes,source:'staff'}};
dev['club-manager']={...dev['club-manager'],human:true,profile:{identity:{name:'Самир Проверочный',age:39,country:'GE',birthplace:null,avatar:'manager-7'},human:true,self:false,level:3,xp:19,xpNext:100,maxLevel:null,totalXP:219,attributes:[{key:'negotiation',label:'Переговоры',value:70,max:100}],source:'career'}};

world.manager={...world.manager,wallet:1500,xp:900,totalXP:1000,availableXP:100,contract:null};
world.store={...world.store,careerRank:'platinum',shop:[{id:'coach-main-single',type:'coach-main',price:750}],clubManager:null,employment:{staff:{manager:{role:'manager',salaryKC:24,endSeason:3,arrears:5,target:8}},offers:[]},coaches:{main:{tier:'platinum',enabled:true,profile:candidate}},contracts:[
 {id:'legacy-test',key:'staff:coach-main',action:'purchase',data:{product:'coach-main-single',staffProfile:candidate},player:null,kind:'hire',direction:'staff',status:'signed',name:'Михаил Проверочный · Главный тренер · PLATINUM',amount:750,due:3,expires:5,canSign:false}
]};
const state={ok:true,version:1,viewSession:'test',authenticated:true,csrf:'test-only',world};
const {makeSessionFixture}=require('./helpers/career-session-scenarios.js');
const sessions=makeSessionFixture(state);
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
 const profile=fs.mkdtempSync(path.join(os.tmpdir(),'kf-personnel-role-browser-'));let browser,ws;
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


  for(const [w,h] of [[1280,600],[320,568]]){
   await send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:false});
   await send('Page.navigate',{url:origin+'/online.html?tab=manager'});
   await ready("!!document.querySelector('.manager-console-nav [data-section=employment]')");
   await js("document.querySelector('.manager-console-nav [data-section=employment]').click()");
   await ready("!!document.querySelector('.human-employment .kf-employment-staff-summary[data-staff-role=coach-main]')");
   const card=await js("(()=>{const root=document.querySelector('.human-employment'),card=root.querySelector('.kf-employment-staff-summary[data-staff-role=coach-main]'),role=card.closest('.kf-employment-position');return {text:root.textContent,grade:root.querySelector('[data-staff-tier],.staff-tier-label,.kf-personnel-grade')?.outerHTML||null,level:card.querySelector('[data-profile-field=level]').textContent,role:role.textContent}})()");
   assert.match(card.role,/Главный тренер/);assert.match(card.role,/Михаил Проверочный/);assert.doesNotMatch(card.text,/PLATINUM|GOLD|GREEN|SILVER|RED/);assert.equal(card.grade,null);assert.equal(card.level,'Уровень 4');
   // The current human employment terms are not replaced by a decorative grade.
   assert.match(card.text,/Самир Проверочный/);assert.match(card.text,/24\s*(?:КС|KC)\s+за матч/i);assert.match(card.text,/до сезона 3/);assert.match(card.text,/Цель договора: топ-8/);assert.match(card.text,/Задолженность: 5/);
   await js("document.querySelector('.kf-employment-staff-summary[data-staff-role=coach-main] .kf-employment-profile-open').click()");
   await ready("!!document.querySelector('.kf-job-detail[open] [data-attribute=tactics]')");
   const profile=await js(`(()=>{const d=document.querySelector('.kf-job-detail[open]'),read=k=>d.querySelector('[data-profile-field='+k+']')?.textContent,row=k=>d.querySelector('[data-attribute='+k+']'),meter=k=>row(k)?.querySelector('[data-kind=skill]');return {name:read('name'),text:d.textContent,level:read('level'),progress:read('progress'),grade:d.querySelector('[data-staff-tier],.staff-tier-label,.kf-personnel-grade')?.outerHTML||null,skills:['tactics','preparation'].map(k=>[row(k)?.querySelector('dd')?.textContent,meter(k)?.dataset.staffSkill,getComputedStyle(meter(k)?.querySelector('i')).backgroundColor])};})()`);
   assert.equal(profile.name,'Михаил Проверочный');assert.equal(profile.level,'Уровень 4');assert.equal(profile.progress,'75 / 120 XP');assert.equal(profile.grade,null);assert.doesNotMatch(profile.text,/PLATINUM|GOLD|GREEN|SILVER|RED/);
   assert.deepEqual(profile.skills,[['90 / 100','gold','rgb(239, 201, 108)'],['22 / 100','red','rgb(239, 116, 120)']]);
   // Both values must actually be reachable on a short screen, not just
   // present in hidden DOM. Iterate the real profile's existing page control.
   const seen=new Set();
   for(let page=0;page<20;page++){
    const visible=await js("(()=>{const d=document.querySelector('.kf-job-detail[open]'),out=[];for(const k of ['tactics','preparation']){const el=d.querySelector('[data-attribute='+k+']'),box=el.getBoundingClientRect(),frame=d.getBoundingClientRect();if(el.getClientRects().length&&!el.closest('[data-kf-offpage],[hidden]')&&box.top>=frame.top-1&&box.bottom<=frame.bottom+1)out.push(k);}return out;})()");
    visible.forEach(k=>seen.add(k));
    if(seen.size===2)break;
    const advanced=await js("(()=>{const n=document.querySelector('.kf-job-detail .kf-job-pager button:last-child');if(!n||n.disabled||!n.getClientRects().length)return false;n.click();return true;})()");
    if(!advanced)break;
   }
   assert.deepEqual([...seen].sort(),['preparation','tactics'],'both actual skill colors reachable in the opened staff profile');

   await js("document.querySelector('.kf-job-detail .kf-job-heading button').click()");
   await ready("!document.querySelector('.kf-job-detail[open]')");
   await js("document.querySelector('.manager-console-nav [data-section=contracts]').click()");
   await ready("!!document.querySelector('.kf-contract-card')");
   const contract=await js("document.querySelector('.kf-contract-card').textContent");
   assert.match(contract,/Михаил Проверочный · Главный тренер/);assert.match(contract,/750/);assert.doesNotMatch(contract,/PLATINUM|GOLD|GREEN|SILVER|RED/);
   // Rendering the persisted title is pure; player names are excluded.
   const source=fs.readFileSync(path.join(root,'assets/online.js'),'utf8'),start=source.indexOf('function staffContractTitle('),end=source.indexOf('\n}',start)+2;
   const title=Function('world','staffRoles',source.slice(start,end)+';return staffContractTitle')(world,{'coach-main':true});
   const saved=world.store.contracts[0],before=JSON.stringify(saved);
   assert.equal(title(saved),'Михаил Проверочный · Главный тренер');assert.equal(JSON.stringify(saved),before);
   assert.equal(saved.amount,750);assert.equal(saved.data.product,'coach-main-single');assert.equal(saved.data.staffProfile.tier,'platinum');
   assert.equal(title({name:'Футболист GOLD',kind:'buy',player:'p1'}),'Футболист GOLD');
   assert.equal(title({name:'Имя GOLD · Главный тренер · Золотой',key:'staff:coach-main',kind:'hire'}),'Имя GOLD · Главный тренер');
   console.log('PASS '+w+'x'+h+' staff employment and historical contract retain role and skills, not colored grade');
  }
  assert.equal(badPosts,0);
 }finally{
  ws?.close();if(browser){const stopped=new Promise(r=>browser.once('exit',r));browser.kill();await Promise.race([stopped,pause(2000)]);}
  // Only this test's freshly allocated browser profile, never a user's profile.
  try{if(path.dirname(path.resolve(profile))===path.resolve(os.tmpdir())&&path.basename(profile).startsWith('kf-personnel-role-browser-'))fs.rmSync(profile,{recursive:true,force:true,maxRetries:4,retryDelay:100});}catch{}
  server.closeAllConnections();server.close();
 }
}
main().catch(e=>{console.error(e);process.exitCode=1;});
