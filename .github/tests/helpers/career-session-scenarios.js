'use strict';
const assert=require('node:assert/strict');

function makeSessionFixture(state){
 const freeWorld={...state.world,mine:null,manager:{...state.world.manager,hadClub:true},store:{...state.world.store,president:false,profession:'coach'}};
 const f={user:'club',outage:false,allowLogout:false,logouts:0,guestStates:0,checks:0};
 f.serve=(req,res,url,json)=>{
  const action=url.searchParams.get('action'),member=f.user!=='guest',world=f.user==='club'?state.world:freeWorld;
  if(req.method==='POST'&&f.allowLogout&&url.pathname==='/api/account.php'&&action==='logout'){
   f.logouts++;f.allowLogout=false;f.user='guest';json({ok:true});return true;
  }
  if(req.method==='POST'&&f.denyTestLogout&&url.pathname==='/api/account.php'&&action==='logout'){
   f.denyTestLogout=false;res.statusCode=403;json({ok:false,error:'Тест: сессия действительна, но проверка запроса не пройдена'});return true;
  }
  if(req.method!=='GET')return false;
  if(url.pathname==='/api/world.php'){
   if(f.outage){res.statusCode=503;json({ok:false,error:'Тест: сервер временно недоступен'});return true;}
   if(action==='entry'){f.checks++;json({ok:true,authenticated:member,world:{mine:member?world.mine:null}});return true;}
   if(action==='state'){
    if(!member&&url.searchParams.get('memberView')==='1'){f.guestStates++;json({ok:true,authenticated:false,world:{mine:null}});return true;}
    const now=Date.now()/1000;
    if(url.searchParams.get('session')===(member?state.viewSession:'guest')&&url.searchParams.has('version')){
     json({ok:true,unchanged:true,version:1,syncAt:now+60});return true;
    }
    json({...state,authenticated:member,version:1,viewSession:member?state.viewSession:'guest',csrf:member?'test-only':null,world,syncAt:now+60});return true;
   }
   json({ok:true,players:[],offers:[]});return true;
  }
  if(url.pathname==='/api/account.php'){
   if(action==='health'){json({ok:true,protocol:1,mode:'ready'});return true;}
   json({ok:true,user:member?{career:{manager:{name:'Пётр',surname:'Тест',country:'RU'}}}:null});return true;
  }
  return false;
 };
 return f;
}

async function verifySessionRoutes({sessions:f,send,origin,js,ready,pause,sameDocumentUrls}){
 const go=path=>send('Page.navigate',{url:origin+path});
 const home=async()=>{for(let i=0;i<220;i++){
  if(await js("location.pathname==='/'&&!!document.querySelector('[data-guest]')&&!document.body.classList.contains('route-booting')"))return;
  await pause(75);
 }throw Error('Missing public landing at '+await js('location.href'));};
 const dashboard=()=>ready("location.pathname==='/online.html'&&!!document.querySelector('.kf-dashboard-staff-panel [data-staff-role=surgeon]')");
 const forbiddenInbox=()=>assert.ok(!sameDocumentUrls.some(s=>new URL(s).searchParams.get('tab')==='inbox'),'Session loss must not even replace the game route with Inbox');
 f.user='guest';
 for(const key of ['inbox','inbox-history','home','staff']){const before=f.guestStates;await go('/online.html?tab='+key);await home();assert.ok(f.guestStates>before,key+' checked before rendering');}
 await go('/manager-register.html?mode=login&auth=login');await ready("!!document.querySelector('input[type=password]')");
 await go('/online.html?tab=league');await ready("location.search==='?tab=league'&&!!document.querySelector('#online-content .online-table')&&!document.body.classList.contains('career-booting')");
 console.log('PASS guest inbox/history/career links go to /, login and public tournaments remain available');

 f.user='club';await go('/online.html?tab=inbox');await ready("!!document.querySelector('#shared-career-window[open] .career-mail-shell')");
 await go('/online.html?tab=home');await dashboard();sameDocumentUrls.length=0;f.user='guest';await home();forbiddenInbox();
 console.log('PASS real foreground idle poll detects an expired session even though world version did not change');

 f.user='club';await go('/online.html?tab=home');await dashboard();
 await js("document.querySelector('.kf-dashboard-staff-panel [data-staff-role=surgeon]').click()");
 await ready("!!document.querySelector('.kf-job-detail[open]')");
 f.user='guest';sameDocumentUrls.length=0;await js("document.dispatchEvent(new Event('visibilitychange'))");await home();forbiddenInbox();
 console.log('PASS resuming an idle session inside a staff detail returns to /, not Inbox');

 f.user='club';await go('/online.html?tab=home');await dashboard();
 const checks=f.checks;f.outage=true;await js("dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true}))");await pause(400);
 assert.equal(await js('location.pathname'),'/online.html','Outage is not logout');f.outage=false;
 await js("dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true}))");await ready("!!document.querySelector('.kf-dashboard-staff-panel')");
 for(let i=0;i<30&&f.checks===checks;i++)await pause(50);assert.ok(f.checks>checks,'bfcache revalidated');
 f.user='guest';sameDocumentUrls.length=0;await js("dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true}))");await home();forbiddenInbox();

 f.user='club';await go('/online.html?tab=home');await dashboard();
 f.user='free';await js("document.dispatchEvent(new Event('visibilitychange'))");
 await ready("location.search.includes('tab=inbox')&&!!document.querySelector('.kf-personal-mail-window[open] .career-mail-shell')");
 await go('/online.html?tab=inbox');await ready("!!document.querySelector('.kf-personal-mail-window[open] .career-mail-shell')");
 await js("document.querySelector('.career-mail-tabs button:last-child').click()");
 await ready("location.search.includes('tab=inbox-history')&&!!document.querySelector('.kf-personal-mail-window[open]')");
 console.log('PASS active managers without a club retain their own messages and history');

 f.user='club';await go('/online.html?tab=home');await dashboard();
 const logout=()=>js("(()=>{const b=[...document.querySelectorAll('.restored-profile button')].find(x=>x.textContent.trim()==='Выйти');if(!b)throw Error('Missing in-game logout');b.closest('details').open=true;b.click()})()");
 const beforeDeny=f.checks;f.denyTestLogout=true;await logout();
 await ready("!!document.querySelector('.kf-notice-dialog[open]')");
 assert.ok(f.checks>beforeDeny&&!f.denyTestLogout);assert.equal(await js('location.pathname'),'/online.html','A normal authorization refusal must not exit a valid session');
 await go('/online.html?tab=home');await dashboard();
 f.allowLogout=true;await logout();
 await home();assert.equal(f.logouts,1);
 console.log('PASS manual logout, bfcache and temporary server outage; only a confirmed logout leaves the game');
}

module.exports={makeSessionFixture,verifySessionRoutes};
