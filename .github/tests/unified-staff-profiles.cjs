'use strict';
const assert=require('node:assert/strict'),http=require('node:http'),fs=require('node:fs'),path=require('node:path'),os=require('node:os'),{spawn}=require('node:child_process');
const {scenario,snapshot}=require('./helpers/unified-staff-profiles.js');
const root=path.resolve('public'),pause=ms=>new Promise(r=>setTimeout(r,ms));
const binary=process.env.CHROME_BIN||[process.env['ProgramFiles(x86)']&&path.join(process.env['ProgramFiles(x86)'],'Microsoft/Edge/Application/msedge.exe'),'/usr/bin/google-chrome','/usr/bin/chromium'].find(p=>p&&fs.existsSync(p));
if(!binary){if(process.env.CI)throw Error('Set CHROME_BIN');console.log('SKIP unified staff profile browser fit: set CHROME_BIN');process.exit(0);}
let fixture=scenario('president'),posts=[];
const server=http.createServer((req,res)=>{
 const url=new URL(req.url,'http://localhost'),action=url.searchParams.get('action');const json=x=>{res.setHeader('content-type','application/json; charset=utf-8');res.setHeader('cache-control','no-store');res.end(JSON.stringify(x));};
 if(req.method!=='GET'){posts.push([req.method,url.pathname,action]);res.statusCode=405;return json({ok:false,error:'Fixture is read-only'});}
 if(url.pathname==='/api/world.php'){
  if(action==='entry')return json({ok:true,authenticated:true,world:{mine:fixture.world.mine}});
  if(action==='state')return json(url.searchParams.get('session')===fixture.state.viewSession&&url.searchParams.get('version')==='1'?{ok:true,unchanged:true,version:1,syncAt:Date.now()/1000+120}:{...fixture.state,syncAt:Date.now()/1000+120});
  return json({ok:true,players:[],offers:[]});
 }
 if(url.pathname==='/api/account.php')return action==='health'?json({ok:true,protocol:1,mode:'ready'}):json({ok:true,user:{career:{manager:fixture.account}}});
 if(url.pathname==='/version.json')return json({version:'development'});
 const p=path.resolve(root,'.'+(url.pathname==='/'?'/index.html':url.pathname));if(!p.startsWith(root+path.sep)||!fs.existsSync(p)||!fs.statSync(p).isFile()){res.statusCode=404;return res.end();}
 res.setHeader('content-type',({'.html':'text/html; charset=utf-8','.js':'application/javascript; charset=utf-8','.css':'text/css; charset=utf-8','.json':'application/json','.png':'image/png','.svg':'image/svg+xml','.woff2':'font/woff2'})[path.extname(p)]||'application/octet-stream');fs.createReadStream(p).pipe(res);
});
const expectedName=p=>[p.identity.name,p.identity.surname].filter(Boolean).join(' ');
const countries={RU:'Россия',BR:'Бразилия',KZ:'Казахстан',GE:'Грузия',AZ:'Азербайджан'};
const roleField={president:'president',manager:'club-manager',coach:'coach-main'};
const detail=':is(dialog.kf-job-detail[open],#kf-specialty-dialog[open],#store-dialog.board-profile-dialog[open])';
const textOf=f=>[f?.text,f?.title,f?.label,f?.value].filter(Boolean).join(' ');
const numberOf=str=>String(str).match(/\d+/g)?.map(Number)||[];
function assertProfile(actual,p,label){
 const {fields,attrs,actions}=actual;
 assert.equal(fields.name?.text,expectedName(p),label+' name');
 assert.ok(textOf(fields.country).includes(countries[p.identity.country])||textOf(fields.country).includes(p.identity.country),label+' country '+JSON.stringify(fields.country));
 if(p.identity.age!=null)assert.ok(numberOf(textOf(fields.age)).includes(p.identity.age),label+' age');else assert.match(textOf(fields.age),/не указ|неизвест|нет данных|—/i,label+' unknown age');
 if(p.identity.birthplace)assert.ok(textOf(fields.birthplace).includes(p.identity.birthplace),label+' birthplace');else assert.match(textOf(fields.birthplace),/не указ|неизвест|нет данных|—/i,label+' unknown birthplace');
 assert.ok(fields.avatar,label+' portrait missing');
 if(p.identity.avatar){assert.ok(fields.avatar.canvas||fields.avatar.images.length>0,label+' known avatar must not become placeholder');assert.equal(fields.avatar.avatar,p.identity.avatar,label+' exact stored avatar preset');}else assert.ok(fields.avatar.placeholder&&!fields.avatar.canvas&&fields.avatar.images.length===0,label+' unknown portrait not invented');
 assert.ok(numberOf(textOf(fields.level)).includes(p.level),label+' canonical level '+JSON.stringify(fields.level));
 const progress=numberOf(textOf(fields.progress));assert.ok(progress.includes(p.xp)&&progress.includes(p.xpNext),label+' canonical progress '+JSON.stringify(fields.progress));
 if(p.totalXP!=null)assert.ok(numberOf(textOf(fields.totalXP)).includes(p.totalXP),label+' total XP '+JSON.stringify(fields.totalXP));
 assert.deepEqual(Object.keys(attrs).sort(),p.attributes.map(a=>a.key).sort(),label+' real role skills only');
 for(const a of p.attributes){const v=attrs[a.key];assert.equal(v.label,a.label,label+' skill label');assert.ok(numberOf(v.text).includes(a.value)||Number(v.value)===a.value,label+' skill '+a.key+' expected '+a.value+' got '+JSON.stringify(v));}
 assert.doesNotMatch(actual.text,/PRIVATE_(LOGIN|MAIL|WALLET|HASH)_FIXTURE|PRIVATE_COLLEAGUE_LOGIN_|Устаревший сотрудник|СТАРЫЙ ВЛАДЕЛЕЦ|СТАРЫЙ ПРОФИЛЬ|\b(?:GOLD|PLATINUM|GREEN|RED|SILVER)\b/i,label+' private/legacy identity must not leak');
 return {name:fields.name.text,country:textOf(fields.country),age:textOf(fields.age),birthplace:textOf(fields.birthplace),level:p.level,xp:p.xp,totalXP:p.totalXP,attributes:p.attributes.map(a=>[a.key,attrs[a.key].text]),avatar:fields.avatar.canvasHash||fields.avatar.avatar||fields.avatar.placeholder};
}
async function main(){
 await new Promise(r=>server.listen(0,'127.0.0.1',r));const origin='http://127.0.0.1:'+server.address().port;
 const browserProfile=fs.mkdtempSync(path.join(os.tmpdir(),'kf-unified-profile-browser-'));let browser,ws;
 try{
  browser=spawn(binary,['--headless=new','--disable-gpu','--disable-dev-shm-usage','--disable-background-networking','--no-first-run','--disable-sync','--disable-extensions','--remote-debugging-address=127.0.0.1','--remote-debugging-port=0','--user-data-dir='+browserProfile,'about:blank'],{stdio:'ignore',windowsHide:true});
  const marker=path.join(browserProfile,'DevToolsActivePort');for(let i=0;i<150&&!fs.existsSync(marker);i++)await pause(100);const port=Number(fs.readFileSync(marker,'utf8').split(/\r?\n/)[0]);const tabs=await(await fetch('http://127.0.0.1:'+port+'/json/list')).json();ws=new WebSocket(tabs.find(v=>v.type==='page').webSocketDebuggerUrl);await new Promise((ok,no)=>{ws.onopen=ok;ws.onerror=no;});let serial=0;const ops=new Map(),errors=[];const send=(method,params={})=>new Promise((ok,no)=>{const id=++serial;ops.set(id,[ok,no]);ws.send(JSON.stringify({id,method,params}));});
  ws.onmessage=e=>{const m=JSON.parse(e.data);if(ops.has(m.id)){const [ok,no]=ops.get(m.id);ops.delete(m.id);return m.error?no(Error(m.error.message)):ok(m.result);}if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text);};
  await send('Page.enable');await send('Runtime.enable');
  const js=async expression=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;};
  const settle=()=>js('new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(r,40))))');
  const ready=async expr=>{for(let i=0;i<90;i++){if(await js(expr))return;await pause(60);}throw Error('Missing '+expr+' / '+await js("location.href+' '+document.querySelector('#career-boot-message')?.textContent+' '+document.querySelector('#online-status')?.textContent")+' / '+errors.join('; '));};
  const click=async selector=>{const p=await js(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e||!e.getClientRects().length||e.disabled||e.closest('[hidden],[data-kf-offpage],[inert]'))throw Error('Missing visible control: '+${JSON.stringify(selector)});e.scrollIntoView({block:'nearest',inline:'nearest'});const r=e.getBoundingClientRect(),x=r.left+r.width/2,y=r.top+r.height/2;return {x,y,visible:e.contains(document.elementFromPoint(x,y)),bounds:[r.left,r.top,r.right,r.bottom,innerWidth,innerHeight],text:e.textContent};})()`);assert.ok(p.visible&&p.bounds[0]>=-1&&p.bounds[1]>=-1&&p.bounds[2]<=p.bounds[4]+1&&p.bounds[3]<=p.bounds[5]+1,'Visible control '+selector+' '+JSON.stringify(p));await send('Input.dispatchMouseEvent',{type:'mousePressed',x:p.x,y:p.y,button:'left',clickCount:1});await send('Input.dispatchMouseEvent',{type:'mouseReleased',x:p.x,y:p.y,button:'left',clickCount:1});await settle();};
  const clickText=async (root,text,tag='button')=>{const selector=await js(`(()=>{const r=document.querySelector(${JSON.stringify(root)});if(!r)return '';const b=[...r.querySelectorAll(${JSON.stringify(tag)})].find(e=>e.getClientRects().length&&!e.disabled&&e.textContent.trim().includes(${JSON.stringify(text)}));if(!b)return '';b.setAttribute('data-qa-click','1');return '[data-qa-click="1"]';})()`);assert.ok(selector,'Missing '+text+' in '+root);try{await click(selector);}finally{await js("document.querySelector('[data-qa-click]')?.removeAttribute('data-qa-click')");}};
  const close=async()=>{const sel=await js(`(()=>{const d=document.querySelector(${JSON.stringify(detail)});const b=d?.querySelector('.kf-job-heading button,.kf-specialty-dialog-head button,.club-overview-head button,.store-dialog-head button,.squad-popup-head button[aria-label="Закрыть окно"],button[aria-label="Закрыть"],.window-close-danger');if(!b)return '';b.setAttribute('data-qa-close','1');return '[data-qa-close="1"]';})()`);assert.ok(sel,'Profile close button');await click(sel);await ready(`!document.querySelector(${JSON.stringify(detail)})`);};
  const read=async label=>{
   await ready(`!!document.querySelector(${JSON.stringify(detail)})`);const out={fields:{},attrs:{},actions:[],text:''};
   // Some profile entry points keep career history and XP actions in their existing tabs.
   const tabs=await js(`(()=>{const d=document.querySelector(${JSON.stringify(detail)});return [...d.querySelectorAll('.kf-specialty-dialog-tabs button[data-section]')].filter(e=>e.getClientRects().length&&!e.disabled).map(e=>e.dataset.section).filter(x=>['overview','skills','stats'].includes(x));})()`);
   const collect=async()=>{
    const selectPager=detail+' .kf-specialty-dialog-pager select, '+detail+' select.kf-specialty-dialog-pager';
    const visiblePages=await js(`(()=>{const s=document.querySelector(${JSON.stringify(selectPager)});return s?.getClientRects().length&&!s.hidden?s.options.length:0})()`);
    if(visiblePages){for(let i=0;i<visiblePages;i++){
     await js(`(()=>{const select=document.querySelector(${JSON.stringify(selectPager)});if(!select?.getClientRects().length)throw Error('Missing specialization page selector');select.focus({preventScroll:true});select.selectedIndex=${i};select.dispatchEvent(new Event('change',{bubbles:true}));})()`);await settle();
     const p=await js('('+snapshot.toString()+')('+JSON.stringify(detail)+')');assert.deepEqual(p.problems,[],label+' specialty page '+i);Object.assign(out.fields,p.fields);Object.assign(out.attrs,p.attrs);out.actions.push(...p.actions);out.text+=p.text;
    }return;}
    for(let page=0;page<50;page++){
    const p=await js('('+snapshot.toString()+')('+JSON.stringify(detail)+')');assert.deepEqual(p.problems,[],label+' profile fit page '+page);Object.assign(out.fields,p.fields);Object.assign(out.attrs,p.attrs);out.actions.push(...p.actions);out.text+=p.text;
    const hasNext=await js(`(()=>{const d=document.querySelector(${JSON.stringify(detail)}),n=d?.querySelector('.kf-job-pager button:last-child,.kf-board-profile-pager button:last-child');return !!n&&!n.disabled&&!!n.getClientRects().length})()`);
    if(!hasNext)return;
    const nav=await js(`!!document.querySelector(${JSON.stringify(detail)}+' .kf-board-profile-pager button:last-child')?.getClientRects().length`);await click(detail+(nav?' .kf-board-profile-pager button:last-child':' .kf-job-pager button:last-child'));
   }throw Error(label+' profile pagination never ended');};
   if(tabs.length){for(const tab of tabs){await click(detail+` .kf-specialty-dialog-tabs button[data-section="${tab}"]`);await collect();}}
   else {
    // Legacy board request actions may still surround a collapsible common staff profile.
    const hasDetails=await js(`(()=>{const d=document.querySelector(${JSON.stringify(detail)}),e=d?.querySelector('.kf-board-staff-skills');return !!e&&!e.open&&!!e.querySelector('summary')?.getClientRects().length})()`);if(hasDetails)await click(detail+' .kf-board-staff-skills summary');
    await ready(`!!document.querySelector(${JSON.stringify(detail)}+' [data-profile-field=name]')`);await collect();
   }
   return out;
  };
  const berth=async(label,expected)=>assertProfile(await read(label),expected,label);
  const closeWorkspace=async()=>{if(await js("!!document.querySelector('#shared-career-window[open]')")){await click('#shared-career-window .shared-work-close');await ready("!document.querySelector('#shared-career-window[open]')");}};
  const goHome=async()=>{await closeWorkspace();if(!await js("!!document.querySelector('.restored-team-tabs')"))await click('.restored-header-club');await ready("!!document.querySelector('.restored-team-tabs')");};
  const goMenu=async label=>{await goHome();await click('[data-header-menu="Клуб"] summary');await clickText('[data-header-menu="Клуб"] .restored-nav-menu',label);};
  const openOwn=async view=>{await goHome();await click('[data-header-menu=profile] summary');await clickText('[data-header-menu=profile] .restored-nav-menu','Профиль и контракт');await ready("!!document.querySelector('#shared-career-window[open][data-view=manager] .kf-career-header .kf-staff-profile-card')");
   const header=await js(`(()=>{const h=document.querySelector('#shared-career-window .kf-career-header'),fields={};for(const k of ['name','age','country','birthplace'])fields[k]=h.querySelector('.kf-staff-profile-card [data-profile-field='+k+']')?.textContent?.trim();return {fields,avatar:h.querySelector('.kf-staff-profile-card [data-profile-field=avatar] [data-avatar]')?.dataset.avatar,careerXP:h.querySelector('[data-profile-field=careerXP]')?.textContent,roles:[...h.querySelectorAll('.kf-role-trigger')].map(e=>({role:e.dataset.specialty,disabled:e.disabled,level:e.querySelector('[data-profile-field=level]')?.textContent,progress:e.querySelector('[data-profile-field=progress]')?.textContent,totalXP:e.querySelector('[data-profile-field=totalXP]')?.textContent}))};})()`);
   const expected=fixture.expected[roleField[view]];assert.equal(header.fields.name,expectedName(expected),'Own cabinet summary identity');assert.equal(header.avatar,expected.identity.avatar,'Own cabinet summary preset');assert.ok(numberOf(header.fields.age).includes(expected.identity.age));assert.ok(header.fields.birthplace.includes(expected.identity.birthplace));assert.ok(numberOf(header.careerXP).includes(fixture.world.manager.totalXP),'Overall career XP stays separate');
   for(const r of header.roles){const own=r.role===view,total=fixture.world.manager.specialties[r.role].xp;assert.equal(r.disabled,!own);assert.ok(numberOf(r.level).includes(own?expected.level:1+Math.floor(total/100)));assert.ok(numberOf(r.progress).includes(own?expected.xp:total%100));assert.ok(numberOf(r.totalXP).includes(own?expected.totalXP:total+(r.role==='coach'?100:0)),'Inactive personal specialties must not display another employee XP');}
   await click(`#shared-career-window .kf-role-trigger[data-specialty="${view}"]`);await ready(`!!document.querySelector(${JSON.stringify(detail)})`);};
  const showStaff=async scope=>{await goHome();const idx={main:1,youth:2,academy:3}[scope];if(!await js(`document.querySelector('.kf-dashboard-staff-list')?.dataset.staffTeam===${JSON.stringify(scope)}`))await click('.restored-team-tabs button:nth-child('+idx+')');await ready(`document.querySelector('.kf-dashboard-staff-list')?.dataset.staffTeam===${JSON.stringify(scope)}`);await js(`(()=>{const s=document.querySelector('.kf-dash-pages select');if(!s)return;const o=[...s.options].find(x=>x.textContent.includes('Персонал'));if(!o||!s.getClientRects().length)throw Error('Missing staff panel selector');s.value=o.value;s.dispatchEvent(new Event('change',{bubbles:true}));})()`);await settle();};
  const profileAction=async text=>{for(let i=0;i<50;i++){
   const found=await js(`(()=>{const d=document.querySelector(${JSON.stringify(detail)});const b=[...d.querySelectorAll('button')].find(e=>e.getClientRects().length&&!e.closest('[data-kf-offpage],[hidden]')&&!e.disabled&&e.textContent.trim().includes(${JSON.stringify(text)}));return !!b})()`);
   if(found){await clickText(detail,text);return;}
   const next=await js(`(()=>{const b=document.querySelector(${JSON.stringify(detail)}+' .kf-job-pager button:last-child');return !!b?.getClientRects().length&&!b.disabled})()`);if(!next)throw Error('Missing profile action '+text);await click(detail+' .kf-job-pager button:last-child');
  }throw Error('Missing profile action '+text);};
  const directory=async()=>{if(!await js("!!document.querySelector('#shared-career-window[open][data-view=staff] .kf-staff-directory[data-fit=percent]')")){await goMenu('Персонал');await ready("!!document.querySelector('#shared-career-window[open][data-view=staff] .kf-staff-directory[data-fit=percent]')");}const g=await js('('+snapshot.toString()+')("#shared-career-window[open][data-view=staff]")');assert.deepEqual(g.problems,[],'Unified personnel gallery fit');};
  const findDirectoryRole=async key=>{await directory();const sel=`#shared-career-window .kf-staff-directory [data-staff-entry="${key}"]`;const pages=await js("document.querySelector('#shared-career-window .kf-staff-directory-page:not([hidden])')?.options.length||1");for(let i=0;i<pages;i++){
   if(pages>1){await js(`(()=>{const s=document.querySelector('#shared-career-window .kf-staff-directory-page');if(!s||!s.getClientRects().length)throw Error('Missing visible staff directory page selector');s.focus({preventScroll:true});s.selectedIndex=${i};s.dispatchEvent(new Event('change',{bubbles:true}));})()`);await settle();}
   if(await js(`!!document.querySelector(${JSON.stringify(sel)})?.getClientRects().length`))return sel;
  }throw Error('Directory missing '+key);};
  const board=async role=>{await click(await findDirectoryRole(roleField[fixture.view]));await profileAction('Запросы и решения');await ready("!!document.querySelector('#shared-career-window[open][data-view=leadership] .board-person-card')");await click(`#shared-career-window .board-person-card[data-role="${role}"]`);await ready(`!!document.querySelector(${JSON.stringify(detail)})`);
   // If the request window delegates to the canonical card, use its visible link.
   const actions=await js(`(()=>{const d=document.querySelector('#store-dialog.board-profile-dialog[open]');return d?[...d.querySelectorAll('.board-request-options button')].map(e=>({kind:e.dataset.kind,text:e.textContent.trim(),disabled:e.disabled})):[]})()`);
   const link=await js(`(()=>{const d=document.querySelector('#store-dialog.board-profile-dialog[open]');return !!d&&[...d.querySelectorAll('button')].some(e=>e.getClientRects().length&&e.textContent.trim()==='Профиль сотрудника')})()`);if(link)await clickText('#store-dialog.board-profile-dialog','Профиль сотрудника');return actions;
  };
  const selectedView=process.argv.find(x=>x.startsWith('--view='))?.split('=')[1],selectedWidth=Number(process.argv.find(x=>x.startsWith('--width='))?.split('=')[1]||0),healthOnly=process.argv.includes('--health-only'),employmentOnly=process.argv.includes('--employment-only'),heightOverride=Number(process.argv.find(x=>x.startsWith('--height='))?.split('=')[1]||0),topOnly=process.argv.includes('--top-only');
  for(const [w,h] of (healthOnly||employmentOnly?[]:heightOverride&&selectedWidth?[[selectedWidth,heightOverride]]:[[1280,600],[320,568]].filter(x=>!selectedWidth||x[0]===selectedWidth)))for(const view of ['president','manager','coach'].filter(x=>!selectedView||x===selectedView)){
   fixture=scenario(view);await send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:w<=740});await send('Emulation.setTouchEmulationEnabled',{enabled:w<=740,maxTouchPoints:w<=740?5:1});await send('Page.navigate',{url:origin+'/online.html?tab=home'});await ready("!!document.querySelector('.restored-team-tabs')");await settle();
   const clubMenu=await js("document.querySelector('[data-header-menu=\"Клуб\"] .restored-nav-menu').textContent");assert.doesNotMatch(clubMenu,/Медцентр|Руководство клуба/,'Old standalone club menu items removed');assert.ok(await js("!!document.querySelector('.restored-header-nav button[aria-label=Скауты]')"),'Top scout destination remains');
   const role=roleField[view],own=fixture.expected[role],prefix=w+'x'+h+' '+view,staffOnly=process.argv.includes('--staff-only');let ownSummary=null;if(!staffOnly){await openOwn(view);const ownData=await read(prefix+' top');ownSummary=assertProfile(ownData,own,prefix+' top');assert.ok(ownData.actions.some(a=>/Потратить|^\+1$/.test(a.title+' '+a.text)&&!a.disabled),prefix+' own XP upgrade controls accessible');await close();await closeWorkspace();if(topOnly){console.log('PASS '+prefix+' top specialization');continue;}}
   // Every leader is compared against the canonical profile, not against another UI's potentially stale data.
   for(const [r,k] of Object.entries(roleField)){
    await showStaff('main');await click(`.kf-dashboard-staff-panel [data-staff-entry="${k}"]`);const fromStaff=await berth(prefix+' staff '+k,fixture.expected[k]);await close();
    await click(await findDirectoryRole(k));const fromDirectory=await berth(prefix+' directory '+k,fixture.expected[k]);assert.deepEqual(fromDirectory,fromStaff,prefix+' dashboard and full personnel show same person');await close();
    if(staffOnly){await closeWorkspace();continue;}
    const requestActions=await board(r);const boardData=await read(prefix+' board '+k);const fromBoard=assertProfile(boardData,fixture.expected[k],prefix+' board '+k);assert.deepEqual(fromStaff,fromBoard,prefix+' same person in board/staff');
    if(r===view)assert.deepEqual(fromStaff,ownSummary,prefix+' same own profile in all three views');else{
     assert.ok(!boardData.actions.some(a=>/Потратить|^\+1$/.test(a.title+' '+a.text)&&!a.disabled),prefix+' another employee cannot spend their XP');
     let available=[...requestActions,...boardData.actions].filter(a=>!a.disabled);
     if(await js("!!document.querySelector('#store-dialog.board-profile-dialog[open] .kf-board-profile-tabs [data-view=requests]')?.getClientRects().length")){
      await click('#store-dialog.board-profile-dialog .kf-board-profile-tabs [data-view=requests]');
      for(let page=0;page<20;page++){
       available.push(...await js(`(()=>[...document.querySelectorAll('#store-dialog.board-profile-dialog .board-request-options button')].filter(e=>e.getClientRects().length&&!e.closest('[data-kf-offpage],[hidden]')&&!e.disabled).map(e=>({kind:e.dataset.kind,text:e.textContent.trim()})))()`));
       if(!await js("(()=>{const n=document.querySelector('#store-dialog .kf-board-profile-pager button:last-child');return !!n?.getClientRects().length&&!n.disabled})()"))break;
       await click('#store-dialog .kf-board-profile-pager button:last-child');
      }
     }
     assert.ok(available.some(a=>a.kind==='squad-report'||a.text.includes('Запросить доклад')||a.text.includes('Обращения к сотруднику')),prefix+' board employee requests still accessible');
    }
    await close();await closeWorkspace();
   }
   if(view==='president'){
    for(const [scope,key] of [['main','surgeon'],['main','psychologist'],['youth','coach-youth'],['youth','scout:0'],['youth','scout:1'],['academy','academy-coach'],['academy','academy-scout']]){await showStaff(scope);await click(`.kf-dashboard-staff-panel [data-staff-entry="${key}"]`);await berth(prefix+' independent '+key,fixture.expected[key]);await close();}
    // The full personnel directory remains interactive in addition to the dashboard.
    await goMenu('Персонал');await ready("!!document.querySelector('#shared-career-window[open][data-view=staff] .kf-staff-directory')");
    assert.equal(await js("document.querySelectorAll('#shared-career-window .kf-staff-directory [data-employment=vacant]').length"),0,prefix+' full roster has no vacancy cards');
    const rosterKeys=[];const rosterPages=await js("document.querySelector('#shared-career-window .kf-staff-directory-page:not([hidden])')?.options.length||1");
    for(let i=0;i<rosterPages;i++){
     if(rosterPages>1){await js(`(()=>{const s=document.querySelector('#shared-career-window .kf-staff-directory-page');if(!s||!s.getClientRects().length)throw Error('Missing visible roster page selector');s.focus({preventScroll:true});s.selectedIndex=${i};s.dispatchEvent(new Event('change',{bubbles:true}));})()`);await settle();}
     const page=await js(`(()=>[...document.querySelectorAll('#shared-career-window .kf-staff-directory button[data-staff-entry]')].filter(e=>e.getClientRects().length&&!e.closest('[hidden]')).map(e=>({key:e.dataset.staffEntry,hired:e.dataset.employment,role:e.dataset.staffRole,label:e.textContent})))()`);
     assert.ok(page.every(e=>e.hired==='hired'&&e.role),prefix+' gallery contains only assigned actual staff');assert.ok(page.every(e=>!/\b(?:GOLD|PLATINUM|GREEN|RED|SILVER)\b/i.test(e.label)),prefix+' no tier labels in roster');rosterKeys.push(...page.map(e=>e.key));
    }
    assert.deepEqual(rosterKeys.sort(),Object.keys(fixture.expected).sort(),prefix+' entire hired roster, president included and scouts individual');

    for(const key of ['scout:0','scout:1']){await click(await findDirectoryRole(key));const v=await read(prefix+' directory '+key);assertProfile(v,fixture.expected[key],prefix+' directory '+key);assert.ok(v.actions.some(a=>a.text==='К экспедициям'),prefix+' scout control preserved');await close();}
    await click(await findDirectoryRole('surgeon'));const doctor=await read(prefix+' full directory doctor');assertProfile(doctor,fixture.expected.surgeon,prefix+' doctor directory');assert.ok(doctor.actions.some(a=>a.text==='В медцентр'),prefix+' doctor management action');await close();await click(await findDirectoryRole('surgeon'));await profileAction('В медцентр');await ready("!!document.querySelector('#shared-career-window[open][data-view=medical]')");await closeWorkspace();
   }
   console.log('PASS '+prefix+' unified profile identity, progression, attributes, privileges, dialog fit and role navigation');
  }
  // A club without a hired doctor still needs access to health management from its real staff.
  if(healthOnly||!employmentOnly&&!topOnly&&!selectedView&&!selectedWidth){fixture=scenario('president');fixture.world.development.staff=[];fixture.world.store.staffDevelopment.surgeon.hired=false;fixture.world.store.staffDevelopment.surgeon.active=false;fixture.world.store.staffDevelopment.surgeon.profile=null;fixture.state.viewSession='profile-fixture-no-doctor';delete fixture.expected.surgeon;
  await send('Emulation.setDeviceMetricsOverride',{width:320,height:568,deviceScaleFactor:1,mobile:true});await send('Emulation.setTouchEmulationEnabled',{enabled:true,maxTouchPoints:5});await send('Page.navigate',{url:origin+'/online.html?tab=home'});await ready("!!document.querySelector('.restored-team-tabs')");await directory();
  assert.equal(await js("document.querySelectorAll('#shared-career-window .kf-staff-directory [data-staff-entry=surgeon]').length"),0,'No invented doctor in the gallery');await click(await findDirectoryRole('president'));await profileAction('Здоровье игроков');await ready("!!document.querySelector('#shared-career-window[open][data-view=medical]')");await closeWorkspace();console.log('PASS doctor vacancy keeps read-only health management accessible via the president');}
  if(!healthOnly&&!topOnly&&!selectedView&&!selectedWidth||process.argv.includes('--employment-only')){
   fixture=scenario('president',{hiredLeaders:true});fixture.state.viewSession='profile-fixture-president-employed';
   await send('Emulation.setDeviceMetricsOverride',{width:320,height:568,deviceScaleFactor:1,mobile:true});await send('Emulation.setTouchEmulationEnabled',{enabled:true,maxTouchPoints:5});await send('Page.navigate',{url:origin+'/online.html?tab=home'});await ready("!!document.querySelector('.restored-team-tabs')");await click('[data-header-menu=profile] summary');await clickText('[data-header-menu=profile] .restored-nav-menu','Профиль и контракт');await ready("!!document.querySelector('#shared-career-window[open][data-view=manager] .manager-console-nav')");assert.doesNotMatch(await js("document.querySelector('#shared-career-window .manager-console-panel').textContent"),/PRIVATE_COLLEAGUE_LOGIN_/,"Leader's overview must not show a colleague's private login");await click('.president-card .kf-employment-staff-summary[data-staff-role=club-manager] .kf-employment-profile-open');await berth('president overview hired manager',fixture.expected['club-manager']);await close();await click('#shared-career-window .manager-console-nav [data-section=employment]');await ready("!!document.querySelector('.kf-employment-staff-summary')");
   const activeRows=await js(`(()=>[...document.querySelectorAll('.kf-employment-position[data-occupied=true]')].map(e=>e.textContent))()`);assert.equal(activeRows.length,2);assert.ok(activeRows.every(x=>!/PRIVATE_COLLEAGUE_LOGIN_|\b(?:GOLD|PLATINUM|GREEN|RED|SILVER)\b/i.test(x)&&x.includes('Расторгнуть договор')&&x.includes('Задолженность')&&x.includes('Цель договора')),'Active contracts preserve terms and controls without colleague login or grades');
   for(const role of ['club-manager','coach-main']){await click(`.kf-employment-position .kf-employment-staff-summary[data-staff-role="${role}"] .kf-employment-profile-open`);await berth('employment '+role,fixture.expected[role]);await close();}
   await closeWorkspace();console.log('PASS employment contracts retain terms and safe actions, both hired human employees open the same canonical profile');
  }
  assert.deepEqual(posts,[],'No XP is spent and no message, dismissal, hire or other mutation was sent');assert.deepEqual(errors,[],'No uncaught exceptions');
 }finally{ws?.close();if(browser){const stopped=new Promise(r=>browser.once('exit',r));browser.kill();await Promise.race([stopped,pause(2000)]);}if(path.dirname(path.resolve(browserProfile))===path.resolve(os.tmpdir())&&path.basename(browserProfile).startsWith('kf-unified-profile-browser-'))try{fs.rmSync(browserProfile,{recursive:true,force:true,maxRetries:4,retryDelay:100});}catch{}server.closeAllConnections();server.close();}
}
main().catch(e=>{console.error(e);process.exitCode=1;});
