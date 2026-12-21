'use strict';
// A real browser against the shipped entry point and an isolated, read-only synthetic career.
// Run from the repository root with: node .github/tests/team-standings-cards.cjs
const assert=require('node:assert/strict'),http=require('node:http'),fs=require('node:fs'),path=require('node:path'),os=require('node:os'),{spawn}=require('node:child_process');
const root=path.resolve('public'),pause=ms=>new Promise(r=>setTimeout(r,ms));
const binary=process.env.CHROME_BIN||[process.env['ProgramFiles(x86)']&&path.join(process.env['ProgramFiles(x86)'],'Microsoft/Edge/Application/msedge.exe'),'/usr/bin/google-chrome','/usr/bin/chromium'].find(p=>p&&fs.existsSync(p));
if(!binary){if(process.env.CI)throw Error('Set CHROME_BIN to a Chromium or Edge executable.');console.log('SKIP team championship browser checks: set CHROME_BIN to run locally');process.exit(0);}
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
const profiles=Object.fromEntries(['main','youth','academy'].map((team,i)=>[team,{rank:i+1,total:16,rating:80-i*20,players:1,attributes:{attack:80-i*20,defense:75-i*20,control:70-i*20,keeping:65-i*20,overall:80-i*20},record:{p:1,w:1,d:0,l:0,gf:i+1,ga:0,pts:3},roster:[{id:'p-'+team,name:'Футболист '+team,number:1,position:'НАП',age:30-i*10,rating:80-i*20,country:'RU'}]}]));
const state={ok:true,version:1,viewSession:'test',authenticated:true,csrf:'test-only',world};
const {makeSessionFixture}=require('./helpers/career-session-scenarios.js');
const sessions=makeSessionFixture(state);
let badPosts=0,profileRequests=[];
const server=http.createServer((req,res)=>{
 const url=new URL(req.url,'http://localhost');const json=x=>{res.setHeader('content-type','application/json; charset=utf-8');res.end(JSON.stringify(x));};
 if(req.method==='GET'&&url.pathname==='/api/world.php'&&url.searchParams.get('action')==='club-overview'){
 const team=url.searchParams.get('team');profileRequests.push([url.searchParams.get('club'),team]);return json({ok:true,profile:profiles[team]});}
 if(sessions.serve(req,res,url,json))return;
 if(req.method!=='GET'){badPosts++;res.statusCode=405;return json({ok:false});}
 if(url.pathname==='/version.json')return json({version:'development'});
 const p=path.resolve(root,'.'+(url.pathname==='/'?'/index.html':url.pathname));if(!p.startsWith(root+path.sep)||!fs.existsSync(p)||!fs.statSync(p).isFile()){res.statusCode=404;return res.end();}
 res.setHeader('content-type',({'.html':'text/html; charset=utf-8','.js':'application/javascript; charset=utf-8','.css':'text/css; charset=utf-8','.json':'application/json','.png':'image/png','.svg':'image/svg+xml','.woff2':'font/woff2'})[path.extname(p)]||'application/octet-stream');fs.createReadStream(p).pipe(res);
});
async function main(){
 await new Promise(r=>server.listen(0,'127.0.0.1',r));const origin='http://127.0.0.1:'+server.address().port;
 const profile=fs.mkdtempSync(path.join(os.tmpdir(),'kf-team-table-browser-'));let browser,ws;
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

  async function standingsVisible(){
   await ready("!!document.querySelector('.restored-stand-table tbody tr')");
   await js(`(()=>{const s=document.querySelector('.kf-dash-pages select');if(!s)return;const option=[...s.options].find(o=>o.textContent==='Турнирная таблица');if(!option)throw Error('Missing standings choice');s.value=option.value;s.dispatchEvent(new Event('change',{bubbles:true}));})()`);
   await ready("document.querySelector('.restored-stand-table')?.getClientRects().length>0");
  }
  async function clickVisible(selector){
   const point=await js(`(()=>{const b=document.querySelector(${JSON.stringify(selector)});if(!b)throw Error('Missing button');b.scrollIntoView({block:'nearest',inline:'nearest'});const r=b.getBoundingClientRect(),x=r.left+r.width/2,y=r.top+r.height/2;return {x,y,hit:b.contains(document.elementFromPoint(x,y))};})()`);
   assert.ok(point.hit,'Visible button hit-test '+selector);
   await send('Input.dispatchMouseEvent',{type:'mousePressed',x:point.x,y:point.y,button:'left',clickCount:1});
   await send('Input.dispatchMouseEvent',{type:'mouseReleased',x:point.x,y:point.y,button:'left',clickCount:1});
  }
  for(const [w,h] of [[1440,900],[390,844],[320,568]]){
   await send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:false});
   await send('Page.navigate',{url:origin+'/online.html?tab=home'});
   let mainColors=null;
   for(const [i,team] of ['main','youth','academy'].entries()){
    await ready("!!document.querySelector('.restored-team-tabs')");
    if(i>0)await js(`document.querySelectorAll('.restored-team-tabs button')[${i}].click()`);
    await standingsVisible();
    const data=await js(`(()=>{const t=document.querySelector('.restored-stand-table');return [...t.tBodies[0].rows].map(r=>({zone:r.cells[0].dataset.zone||'',own:r.classList.contains('own'),label:r.querySelector('button').getAttribute('aria-label'),badge:!!r.querySelector('.kf-club-crest'),shadow:getComputedStyle(r.cells[0]).boxShadow,color:getComputedStyle(r.cells[0]).color,title:r.cells[0].title,button:!!r.querySelector('button')}))})()`);
    assert.equal(data.length,16);assert.equal(data.filter(r=>r.own).length,1);assert.ok(data.every(r=>r.button&&r.badge));assert.equal(data[0].zone,'up');assert.notEqual(data[0].shadow,'none');assert.equal(data.at(-1).zone,'down');assert.notEqual(data.at(-1).shadow,'none');
    const palette=data.map(({zone,shadow,color})=>({zone,shadow,color}));
    if(i===0)mainColors=palette;else {assert.deepEqual(palette,mainColors,team+' must share all senior bands and colors');assert.ok(data[0].label.includes(i===1?'U19':'Академия'));assert.ok(data.at(-1).title.includes('Нижняя группа'));assert.ok(data[0].title.includes('Верхняя группа'));if(i===1)assert.ok(data[0].title.includes('Призовое место U19'));}
    await clickVisible('.restored-stand-table tbody tr:first-child button');
    await ready("!!document.querySelector('.shared-club-overview[open] .shared-overview-attributes')");
    assert.ok(profileRequests.at(-1)[1]===team,team+' requested');
    const card=await js(`(()=>{const d=document.querySelector('.shared-club-overview');const t=d.querySelectorAll('.restored-stand-tabs button');return {rating:d.querySelectorAll('.club-overview-metric strong')[1].textContent,heading:d.querySelector('h2').textContent,tabs:t.length,active:t[${i}].classList.contains('active'),players:d.querySelector('.shared-overview-squad').textContent,overflow:d.getBoundingClientRect().right>innerWidth+1}})()`);
    assert.equal(card.rating,String(profiles[team].rating));assert.equal(card.tabs,3);assert.ok(card.active);assert.ok(card.players.includes('Футболист '+team));assert.ok(!card.overflow);
    if(i===2){
     assert.equal(await js("new URL(location.href).searchParams.get('windowTeam')"),'academy');
     const href=await js('location.href');await send('Page.navigate',{url:href});await ready("!!document.querySelector('.shared-club-overview[open] .shared-overview-attributes')");assert.equal(profileRequests.at(-1)[1],'academy');
     await js("document.querySelector('.shared-club-overview .restored-stand-tabs button:first-child').click()");await ready("document.querySelectorAll('.shared-club-overview .club-overview-metric strong')[1]?.textContent==='80'");assert.equal(profileRequests.at(-1)[1],'main');
    }
    await js("document.querySelector('.shared-club-overview .club-overview-head button[aria-label=Закрыть]').click()");
   }
   await standingsVisible();await clickVisible('.restored-stand-two button:last-child');await ready("!!document.querySelector('.round-results button')");await clickVisible('.round-results button');await ready("!!document.querySelector('.shared-club-overview .shared-overview-attributes')");assert.equal(profileRequests.at(-1)[1],'academy');
   console.log('PASS '+w+'x'+h+' three team tables, own row, colored places, academy results and profiles, refresh and team switching');
  }
  assert.equal(badPosts,0);
 }finally{
  ws?.close();if(browser){const stopped=new Promise(r=>browser.once('exit',r));browser.kill();await Promise.race([stopped,pause(2000)]);}
  // Only this test's freshly allocated browser profile, never a user's profile.
  try{if(path.dirname(path.resolve(profile))===path.resolve(os.tmpdir())&&path.basename(profile).startsWith('kf-team-table-browser-'))fs.rmSync(profile,{recursive:true,force:true,maxRetries:4,retryDelay:100});}catch{}
  server.closeAllConnections();server.close();
 }
}
main().catch(e=>{console.error(e);process.exitCode=1;});
