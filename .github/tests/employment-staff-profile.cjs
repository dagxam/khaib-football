'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs');
const src=fs.readFileSync('public/assets/online.js','utf8'),code=src.slice(src.indexOf('function employmentStaffProfile('),src.indexOf('function employmentInvite('));
class Element{
 constructor(tag,cls='',text=''){this.tag=tag;this.className=cls;this.textContent=String(text);this.children=[];this.dataset={};this.attributes={};this.classList={add:(...x)=>{this.className+=' '+x.join(' ');}};}
 append(...items){this.children.push(...items);}
 setAttribute(k,v){this.attributes[k]=v;}
 click(){if(!this.disabled)this.onclick?.();}
}
const node=(tag,cls='',text='')=>new Element(tag,cls,text),button=(label,fn)=>{const b=node('button','',label);b.onclick=fn;return b;};
const walk=n=>[n,...n.children.flatMap(walk)],texts=n=>walk(n).map(x=>x.textContent).join(' '),byClass=(n,key)=>walk(n).filter(x=>x.className.split(' ').includes(key)),buttonText=(n,label)=>walk(n).find(e=>e.tag==='button'&&e.textContent===label);
const mgr={hired:true,human:true,level:7,xp:13,xpNext:100,profile:{name:'Али',surname:'Алиев',country:'RU'},attributes:[{key:'negotiation',label:'Переговоры',value:88,max:100}]};
const coach={hired:true,human:false,level:4,xp:2,xpNext:90,profile:{name:'Карло',surname:'Тренеров',country:'IT'},attributes:[{key:'tactics',label:'Тактика',value:74,max:100}]};
const person={login:'private-active-login',salaryKC:17,endSeason:3,arrears:2,target:7};
const ai={tier:'gold',profile:{name:'Исходный кандидат',tier:'gold',level:99,skills:{old:6}}};
const offers=[{clubName:'Тестовый клуб',role:'manager',salaryKC:11,seasons:2,target:6,expires:9,incoming:false,login:'historical-pending-login'}];
const world={store:{president:true,coaches:{main:ai},employment:{staff:{manager:person},offers}}};let records={'club-manager':mgr,'coach-main':coach};const opened=[];
const api=Function('world','node','button','tileIcon','staffDevelopment','staffDisplayProfile','staffRoleCard','staffPersonName','staffRosterCountry','playerFlag','scoutCountry','staffDetails','confirmEmploymentEnd','marketMoney','careerRoleLabel','dismissStaffButton','employmentInvite','gameDate','navigateClub','shopGroup',code+';return {humanEmployment,employmentStaffProfile}')(
 world,node,button,icon=>node('span','icon',icon),role=>records[role],(role,data)=>({...data,identity:data.profile||data.identity}),
 (e,role)=>{e.dataset.staffRole=role;return e},p=>[p.name,p.surname].filter(Boolean).join(' '),v=>['RU','IT'].includes(v)?v:'',p=>node('span','flag',p.country),v=>v==='IT'?'Италия':'Россия',
 (title,card,payload)=>opened.push({title,card,payload}),(role,name)=>opened.push({fire:role,name}),n=>n+' КС',()=> 'Президент',(...args)=>button('Уволить ИИ',()=>opened.push(args)),()=>{},n=>'день '+n,()=>{},'');
const root=node('main');api.humanEmployment(root);const rows=byClass(root,'kf-employment-position');assert.equal(rows.length,2);
assert.match(texts(rows[0]),/Али Алиев.*Россия.*Уровень 7/);assert.match(texts(rows[0]),/17 КС за матч · до сезона 3/);assert.match(texts(rows[0]),/Задолженность: 2 КС.*Цель договора: топ-7/);
assert.match(texts(rows[1]),/Карло Тренеров.*Италия.*Уровень 4/);assert.doesNotMatch(texts(root),/private-active-login|Исходный кандидат|GOLD|Уровень 99/);
assert.match(texts(root),/historical-pending-login|Приглашения/);assert.match(texts(root),/11 КС за матч · 2 сез. · цель: топ-6 · до день 9/);
for(const [i,role] of ['club-manager','coach-main'].entries()){
 const open=byClass(rows[i],'kf-employment-profile-open')[0];assert.equal(open.textContent,'Профиль сотрудника');open.click();assert.equal(opened.at(-1).payload.role,role);assert.equal(opened.at(-1).payload.data.attributes,records[role].attributes);
}
buttonText(rows[0],'Расторгнуть договор').click();assert.deepEqual(opened.at(-1),{fire:'manager',name:'Али Алиев'});
buttonText(rows[1],'Уволить ИИ').click();assert.deepEqual(opened.at(-1),['coach','main','Главный тренер']);
// Older snapshots have no career data; do not reinterpret a candidate's grade/skills as active development.
records={};let fallback=api.employmentStaffProfile('coach',null,ai);assert.equal(fallback.display.identity.name,'Исходный кандидат');assert.deepEqual(fallback.data.attributes,[]);assert.equal(fallback.data.profile.tier,undefined);assert.equal(fallback.data.profile.skills,undefined);assert.equal(fallback.display.level,undefined);
// An inconsistent old AI record must never replace a currently employed human's identity.
records={'club-manager':{...coach,human:false}};fallback=api.employmentStaffProfile('manager',person,ai);assert.equal(fallback.data.human,true);assert.equal(fallback.display.identity.name,undefined);assert.deepEqual(fallback.data.attributes,[]);
world.store.leadership={people:[{role:'manager',human:true,acting:false,profile:{name:'PRIVATE-ACTIVE-LOGIN',country:'RU'}}]};fallback=api.employmentStaffProfile('manager',person,ai);assert.equal(fallback.display.identity.name,undefined);assert.equal(fallback.display.identity.country,'RU');
console.log('PASS current human and NPC contracts use real profiles without hiring grades, private active login, stale identity or changed contract conditions');

const presidentCode=src.slice(src.indexOf('function presidentPanel('),src.indexOf('function founderFunding('));
let viewer='president',section='',seenSelf=0;
world.manager={identity:'own-only'};world.store.wallet=1000;world.store.presidentPrice=500;
records={'club-manager':mgr,president:{hired:true,human:true,level:6,xp:35,xpNext:90,totalXP:501,profile:{name:'Президент клуба'}}};
const presidentPanel=Function('world','node','button','tileIcon','staffRoleCard','staffRoleIcon','staffDevelopment','staffDisplayProfile','specialtySelfProfile','specialtyProfileData','careerRole','employmentStaffSummary','marketMoney','staffProgressText','render','managerSection','act','dismissStaffButton','gameDate','shopGroup','navigateClub','openSpecialtyProfile','staffDetails','storeDialog',presidentCode+';return presidentPanel')(
 world,node,button,icon=>node('span','icon',icon),(e,role)=>{e.dataset.staffRole=role;return e},role=>node('span','role',role),role=>records[role],(role,data)=>data,
 (m,role)=>{assert.equal(role,'president');assert.equal(m,world.manager);seenSelf++;return {name:'Собственная карьера'};},(m,role,profile)=>{assert.equal(profile.name,'Собственная карьера');return {level:9,xp:999};},()=>viewer,
 (role,title,person,ai)=>{const p=api.employmentStaffProfile(role,person,ai),wrap=node('div','kf-employment-staff-summary',p.display.identity.name);wrap.dataset.staffRole=p.roleId;return {wrap,name:p.display.identity.name};},n=>n+' КС',d=>d.xp+' / '+d.xpNext+' XP',()=>opened.push('render'),section,(...args)=>opened.push(args),(...args)=>button('Уволить ИИ',()=>opened.push(args)),n=>'день '+n,'',()=>{},r=>opened.push(r),(...args)=>opened.push(args),()=>opened.push('purchase'));
let panel=presidentPanel();assert.equal(seenSelf,1);assert.match(texts(panel),/Уровень 9.*Опыт 999 XP/);assert.match(texts(panel),/Али/);assert.doesNotMatch(texts(panel),/private-active-login|GOLD/);assert.ok(buttonText(panel,'Трудовые договоры'));
const hidden=presidentPanel(true);assert.equal(seenSelf,1);assert.equal(byClass(hidden,'kf-employment-staff-summary').length,0);assert.equal(byClass(hidden,'kf-owner-stats').length,0);assert.ok(buttonText(hidden,'Трудовые договоры'));
viewer='manager';panel=presidentPanel();assert.equal(seenSelf,1);assert.match(texts(panel),/Уровень 6.*Опыт 501 XP/);assert.doesNotMatch(texts(panel),/999 XP/);
viewer='president';world.store.employment.staff={};world.store.clubManager={...ai,enabled:true,report:{day:4,team:'youth',training:true}};world.store.staffRequests=[{status:'pending'}];records['club-manager']={...coach,profile:{name:'Действующий менеджер'}};
panel=presidentPanel();assert.match(texts(panel),/Действующий менеджер|Последняя подготовка/);assert.doesNotMatch(texts(panel),/Исходный кандидат|GOLD/);assert.match(texts(panel),/Последняя подготовка · день 4 · U19 · тренировка проведена/);assert.ok(buttonText(panel,'Запросы менеджера · 1'));
buttonText(panel,'Отключить').click();assert.deepEqual(opened.at(-1),['staff-toggle',{enabled:false}]);buttonText(panel,'Уволить ИИ').click();assert.deepEqual(opened.at(-1),['manager','manager','Менеджер']);
assert.equal(byClass(presidentPanel(true),'kf-employment-staff-summary').length,0);
console.log('PASS president overview, canonical human and NPC manager identity, duplicate-free directory card, self-only XP and original manager controls');

// Independent cards preserve the canonical profile, flag and controls.
const beforeCoach=world.store.coaches;world.store.coaches={...(beforeCoach||{}),main:ai};
records['coach-main']=coach;panel=presidentPanel();
const governance=byClass(panel,'kf-governance-grid')[0];
assert.deepEqual(governance.children.map(el=>el.dataset.role),['president','manager','coach']);
assert.match(texts(governance.children[0]),/Уровень 9.*Опыт 999 XP/);
assert.ok(buttonText(governance.children[1],'Отключить'));
assert.match(texts(governance.children[2]),/Карло/);
assert.equal(byClass(presidentPanel(true),'kf-employment-staff-summary').length,0);
world.store.coaches=beforeCoach;console.log('PASS profile overview: separate governance cards, real individual staff and retained actions');
