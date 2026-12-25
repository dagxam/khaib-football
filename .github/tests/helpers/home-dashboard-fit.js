'use strict';
const assert=require('node:assert/strict');

// Synthetic dashboard data, always served by the isolated localhost test server.
function prepareDashboardStaff(world,dev){
 const all=dev.scout.members;
 const own=world.clubs[0];
 const clubs=[own,...Array.from({length:15},(_,i)=>({id:'club-fixture-'+i,name:'Футбольный клуб '+(i+2),city:'Город '+i,level:5,rating:40+i}))];
 const rows=clubs.map((c,i)=>({id:c.id,p:6,w:3,d:2,l:1,gf:8+i,ga:4,pts:11}));
 const skills={attack:50,defense:55,passing:52,dribbling:48,pace:50,stamina:60,keeping:40};
 const players=(prefix,age)=>Array.from({length:16},(_,i)=>({id:prefix+i,name:'Александр Игрок '+(i+1),age,number:i+1,country:'RU',position:i===0?'ВРТ':i<=5?'ЗАЩ':i<=10?'ПЗ':'НАП',rating:50+i,potential:70+i,skills}));
 const event={type:'league',label:'Тур 7',day:7,home:own.id,away:clubs[1].id};
 const before={clubs:world.clubs,tables:world.tables,youthTables:world.youthTables,academy:world.academy,development:world.development,calendar:world.calendar,dashboard:world.dashboard};
 world.clubs=clubs;world.tables={5:rows};world.youthTables={5:rows};
 world.development={...world.development,main:players('main',25),youth:players('youth',17),injuries:{},manageYouth:true};
 world.calendar={day:5,status:'stopped'};
 world.dashboard={next:event,youthNext:event};
 world.academy={...world.academy,players:players('academy',12),graduates:[],tactics:{},rows,next:event,country:'RU'};
 return {setCount(n){dev.scout.members=all.slice(0,n);world.scoutNetwork.slots.staff=n;world.scoutNetwork.hiredCounts.basic=n;},restore(){Object.assign(world,before);dev.scout.members=all;world.scoutNetwork.slots.staff=all.length;world.scoutNetwork.hiredCounts.basic=all.length;}};
}
function geometry(){
 const visible=e=>e&&e.getClientRects().length&&getComputedStyle(e).visibility==='visible'&&!e.closest('[hidden],[inert]');
 const rect=e=>{const r=e.getBoundingClientRect();return [r.left,r.top,r.right,r.bottom].map(n=>Math.round(n*10)/10);};
 const panels=[...document.querySelectorAll('.restored-dash-grid>.restored-panel')].filter(visible);
 const staff=panels.find(x=>x.classList.contains('kf-dashboard-staff-panel'));
 const rows=staff?[...staff.querySelectorAll('[data-staff-entry]')].filter(visible):[];
 const errors=[];
 const box=(e,outer,label)=>{const a=e.getBoundingClientRect(),b=outer?.getBoundingClientRect()||{left:0,top:0,right:innerWidth,bottom:innerHeight};if(a.top<b.top-2||a.left<b.left-2||a.right>b.right+2||a.bottom>b.bottom+2)errors.push([label,rect(e),outer?rect(outer):[0,0,innerWidth,innerHeight]]);};
 for(const el of panels){
  box(el,null,el.className);
  for(const ctl of [...el.querySelectorAll('.restored-panel-head button,.restored-panel-head h3')].filter(visible))box(ctl,el,'panel header '+ctl.textContent);
 }
 for(const ctl of [...document.querySelectorAll('.restored-team-tabs .button,.kf-dash-pages button,.kf-dash-pages select')].filter(visible)){box(ctl,null,'dashboard switch '+ctl.textContent);}

 const footer=document.querySelector('.online-footer');if(visible(footer))box(footer,null,'footer');
 if(staff){
  for(const e of [...staff.querySelectorAll('button,select,.kf-staff-line-meta,.kf-staff-line-badge,.kf-staff-line-rating,.kf-staff-meter')].filter(visible)){box(e,staff,'staff '+e.className);box(e,null,'viewport staff '+e.className);}
  for(const e of [staff,...staff.querySelectorAll('*')].filter(visible)){const css=getComputedStyle(e);if(/(auto|scroll)/.test(css.overflowY)&&e.scrollHeight>e.clientHeight+1||/(auto|scroll)/.test(css.overflowX)&&e.scrollWidth>e.clientWidth+1)errors.push(['staff scroll',e.className]);}
  for(let i=1;i<rows.length;i++){const a=rows[i-1].getBoundingClientRect(),b=rows[i].getBoundingClientRect();if(a.bottom>b.top+1&&a.right>b.left+1&&b.right>a.left+1)errors.push(['overlap',rows[i-1].dataset.staffEntry,rows[i].dataset.staffEntry]);}
 }
 return {errors,width:innerWidth,height:innerHeight,scrollW:document.documentElement.scrollWidth,scrollH:document.documentElement.scrollHeight,scrollX,scrollY,footer:visible(footer)?rect(footer):null,staff:staff?rect(staff):null,rows:rows.map(e=>({id:e.dataset.staffEntry,rect:rect(e)})),panels:panels.map(el=>[el.querySelector('h3')?.textContent,rect(el)])};
}
async function selectPanel({js,settle},name){
 await js(`(()=>{const s=document.querySelector('.kf-dash-pages select');if(!s)return;const opt=Array.from(s.options).find(o=>o.textContent.includes(${JSON.stringify(name)}));if(!opt)throw Error('Missing section: '+s.innerHTML);if(!s.getClientRects().length)throw Error('Hidden section selector');s.focus({preventScroll:true});s.value=opt.value;s.dispatchEvent(new Event('change',{bubbles:true}));})()`);await settle();
}
async function clickVisible({js,settle},selector){
 await js(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e||!e.getClientRects().length||e.disabled||e.closest('[hidden],[inert]'))throw Error('Missing visible control: '+${JSON.stringify(selector)});const r=e.getBoundingClientRect();if(r.bottom>innerHeight+2||r.top< -2||r.right>innerWidth+2||r.left< -2)throw Error('Off-screen control '+${JSON.stringify(selector)}+' '+[r.x,r.y,r.height]);const top=document.elementFromPoint(r.x+r.width/2,r.y+r.height/2);if(!top||!e.contains(top))throw Error('Blocked visible control '+${JSON.stringify(selector)}+' by '+top?.className);e.focus({preventScroll:true});e.click()})()`);await settle();
}
async function changeStaffPage({js,settle},i){
 await js(`(()=>{const s=document.querySelector('.kf-dashboard-staff-panel select[aria-label="Страница персонала"]');if(!s||!s.getClientRects().length)throw Error('Missing visible staff page selector');const r=s.getBoundingClientRect();if(r.top<0||r.bottom>innerHeight+1||r.left<0||r.right>innerWidth+1)throw Error('Staff page selector outside viewport');s.focus({preventScroll:true});s.selectedIndex=${i};s.dispatchEvent(new Event('change',{bubbles:true}));})()`);await settle();
}
async function revealStaff({js,settle,ready},key){
 const t={js,settle};await selectPanel(t,'Персонал');
 const sel='.kf-dashboard-staff-panel [data-staff-entry="'+key+'"]';
 if(await js(`!!document.querySelector(${JSON.stringify(sel)})?.getClientRects().length`))return sel;
 // A short viewport may split the list into user-selectable pages without discarding any role.
 const pages=await js(`document.querySelector('.kf-dashboard-staff-panel select[aria-label="Страница персонала"]:not([hidden])')?.options.length||0`);
 for(let i=0;i<pages;i++){
  await changeStaffPage(t,i);
  if(await js(`!!document.querySelector(${JSON.stringify(sel)})?.getClientRects().length`))return sel;
 }
 throw Error('Cannot reach staff '+key+' through visible dashboard paging');
}
async function openVisibleStaff(ctx,key){const sel=await revealStaff(ctx,key);await clickVisible(ctx,sel);await ctx.ready('!!document.querySelector(".kf-job-detail[open]")');}
async function verifyHomeDashboard(ctx){
 const {world,dev,send,origin,js,ready,settle,baseline}=ctx;
 const fixture=prepareDashboardStaff(world,dev);
 const sizes=[[1440,900],[1280,600],[1024,768],[390,844],[320,568],[568,320]];
 const check=async label=>{const g=await js('('+geometry.toString()+')()');const compact={scroll:[g.scrollW,g.scrollH],viewport:[g.width,g.height],staff:g.staff,rows:g.rows.length,footer:g.footer,firstRow:g.rows[0]?.rect,lastRow:g.rows.at(-1)?.rect,errors:g.errors.slice(0,8)};
  if(baseline){console.log('BASELINE '+label+' '+JSON.stringify(compact));return g;}
  assert.ok(g.scrollW<=g.width+1&&g.scrollH<=g.height+1&&Math.abs(g.scrollY)<1&&Math.abs(g.scrollX)<1,label+' full page overflow: '+JSON.stringify(compact));
  assert.deepEqual(g.errors,[],label+' clipped/scrolling content: '+JSON.stringify(compact));return g;};
 const staffKeys=async label=>{const out=new Set();const pages=await js(`document.querySelector('.kf-dashboard-staff-panel select[aria-label="Страница персонала"]:not([hidden])')?.options.length||1`);
  for(let i=0;i<pages;i++){
   if(pages>1)await changeStaffPage(ctx,i);
   const g=await check(label+' page '+i);for(const r of g.rows)out.add(r.id);
  }
  return [...out];
 };
 const team=async index=>{await clickVisible(ctx,'.restored-team-tabs .button:nth-child('+(index+1)+')');await ready(`document.querySelector('.kf-dashboard-staff-list')?.dataset.staffTeam===${JSON.stringify(['main','youth','academy'][index])}`);await settle();};
 const start=async (w,h)=>{const mobile=w<=740;await send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile});await send('Emulation.setTouchEmulationEnabled',{enabled:mobile,maxTouchPoints:mobile?5:1});await send('Page.navigate',{url:origin+'/online.html?tab=home'});await ready("document.querySelector('.kf-dashboard-staff-list')?.dataset.staffTeam==='main'");await settle();};
 try{
  fixture.setCount(5);
  // Real touch input on the side controls: switching a dashboard panel must
  // not focus the native select (iOS treats programmatic focus as opening it).
  for(const [w,h] of [[390,844],[320,568],[568,320]]){
   await start(w,h);
   await team(0);
   const pager=()=>js(`(()=>{const bar=document.querySelector('.kf-dash-pages'),s=bar.querySelector('select'),[left,right]=bar.querySelectorAll('button'),rect=e=>{const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2,w:r.width,h:r.height,top:r.top,bottom:r.bottom,left:r.left,right:r.right};};return {left:rect(left),right:rect(right),center:rect(s),appearance:getComputedStyle(s).appearance,value:Number(s.value),count:s.options.length,focused:document.activeElement===s,visible:[...document.querySelectorAll('.restored-dash-grid>.restored-panel:not(.kf-off-page)')].map(e=>e.querySelector('h3')?.textContent),label:s.options[s.selectedIndex].textContent};})()`);
   const hit=async p=>{await send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:p.x,y:p.y}]});await send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});await settle();};
   // Deliberately listen for a focus event instead of merely checking the
   // final activeElement (a transient focus is enough to open the iOS picker).
   await js(`(()=>{const s=document.querySelector('.kf-dash-pages select');window.__dashSelectFoci=0;s.addEventListener('focus',()=>window.__dashSelectFoci++);})()`);
   const before=await pager();
   assert.equal(before.appearance,'none','native double-arrow hidden');
   assert.ok(Math.abs(before.left.w-before.right.w)<1&&Math.abs(before.left.h-before.center.h)<1&&Math.abs(before.right.h-before.center.h)<1,'pager controls are aligned');
   assert.ok(before.left.right<before.center.left&&before.center.right<before.right.left,'pager controls do not overlap');
   await hit(before.right);const next=await pager();
   assert.equal(next.value,(before.value+1)%before.count);
   assert.deepEqual(next.visible,[next.label]);assert.equal(next.focused,false);
   await hit(next.left);const prev=await pager();
   assert.equal(prev.value,before.value);assert.deepEqual(prev.visible,[prev.label]);assert.equal(prev.focused,false);
   assert.equal(await js('window.__dashSelectFoci'),0,'arrow taps must not open/focus the picker');
   // The center still supports explicit direct choice and wraps correctly.
   await js(`(()=>{const s=document.querySelector('.kf-dash-pages select');s.selectedIndex=0;s.dispatchEvent(new Event('change',{bubbles:true}));})()`);await settle();
   const first=await pager();await hit(first.left);const last=await pager();
   assert.equal(last.value,last.count-1);assert.deepEqual(last.visible,[last.label]);
  }
  console.log('PASS mobile pager: touch arrows cycle, never focus picker, symmetric controls at 3 viewport sizes');
  if(ctx.arrowsOnly)return;
  for(const [w,h] of sizes){
   await start(w,h);
   for(const [t,expected] of [[0,['president','club-manager','coach-main','surgeon','psychologist']],[1,['coach-youth','scout:0','scout:1','scout:2','scout:3','scout:4']],[2,['academy-coach','academy-scout']]]){
    const total=expected.length,last=expected.at(-1);
    const label=w+'x'+h+' '+['main','U19','academy'][t];if(t)await team(t);
    await check(label+' initial');await selectPanel(ctx,'Персонал');const g=await check(label+' personnel');
    if(baseline)continue;
    assert.ok(g.rows.length>0&&g.rows.length<=total,label+' staff count '+g.rows.length);
    if(w>=1101&&h>=600||w===320&&h>=568)assert.equal(g.rows.length,total,label+' the ordinary five/six staff fit without paging');
    assert.deepEqual(await staffKeys(label),expected,label+' all routine staff in correct order');
    await openVisibleStaff(ctx,last);assert.ok(await js("!!document.querySelector('.kf-job-detail[open] .kf-staff-attribute')"),label+' accessible characteristics');
    await clickVisible(ctx,'.kf-job-detail .kf-job-heading button');await check(label+' after details');
   }
  }
  if(baseline)return;
  fixture.setCount(100);await start(1280,600);await team(1);await selectPanel(ctx,'Персонал');
  await check('100 scouts desktop');
  const all=await staffKeys('100 scouts');
  assert.deepEqual(all,['coach-youth',...Array.from({length:100},(_,i)=>'scout:'+i)],'Coach and every individual scout reachable in order');
  await openVisibleStaff(ctx,'scout:99');await clickVisible(ctx,'.kf-job-detail .kf-job-heading button');
  await send('Emulation.setDeviceMetricsOverride',{width:320,height:568,deviceScaleFactor:1,mobile:true});await send('Emulation.setTouchEmulationEnabled',{enabled:true,maxTouchPoints:5});await settle();await check('100 scouts rotate mobile');await openVisibleStaff(ctx,'scout:99');await clickVisible(ctx,'.kf-job-detail .kf-job-heading button');await check('100 scouts mobile after close');
  console.log('PASS page and panel fit across '+sizes.length+' viewports × 3 compositions, all 100 scouts accessible after resize');
 }finally{fixture.restore();await send('Emulation.setTouchEmulationEnabled',{enabled:false});}
}
module.exports={prepareDashboardStaff,openVisibleStaff,verifyHomeDashboard};
