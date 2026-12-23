'use strict';
const assert=require('node:assert/strict');
const roleNames={president:'Президент',manager:'Менеджер',coach:'Главный тренер'};
const staffRole={president:'president',manager:'club-manager',coach:'coach-main'};
const keys={president:['finance','infrastructure','commercial','leadership','reputation','strategy'],manager:['negotiation','transfers','budget','scouting','personnel','reputation'],coach:['tactics','preparation','motivation','youth','discipline','analysis']};
const labels={president:['Финансы','Инфраструктура','Коммерция','Управление','Репутация','Стратегия'],manager:['Переговоры','Трансферы','Бюджет','Селекция','Персонал','Репутация'],coach:['Тактика','Подготовка','Мотивация','Работа с молодёжью','Дисциплина','Анализ соперника']};
const attributes=(k,l,values)=>k.map((key,i)=>({key,label:l[i],value:values[i],max:100}));
function humanProfile(role,identity,self){
 const offset={president:0,manager:3,coach:6}[role],values=[34,46,57,72,88,91].map(x=>x+offset),xp=37+offset,level={president:5,manager:3,coach:4}[role];
 return {identity:{...identity,birthplace:self?identity.birthplace:null},human:true,self,source:'career',level,xp,xpNext:100,maxLevel:null,totalXP:(role==='coach'?100:0)+(level-1)*100+xp,attributes:attributes(keys[role],labels[role],values)};
}
function candidate(role,identity){
 const values=role==='manager'?[21,42,63,74,85,96]:[29,43,65,79,80,92];return {identity,human:false,self:false,source:'staff',level:3,xp:17,xpNext:55,maxLevel:10,totalXP:142,attributes:attributes(keys[role],labels[role],values)};
}
const otherSpecs={
 surgeon:{key:['diagnosis','treatment','rehabilitation','prevention','recovery'],label:['Диагностика','Лечение','Реабилитация','Профилактика','Восстановление'],name:'Амина Врачебная',values:[27,49,61,83,98],country:'RU'},
 psychologist:{key:['motivation','stress','confidence','cohesion','adaptation'],label:['Мотивация','Стрессоустойчивость','Уверенность','Сплочённость','Адаптация'],name:'Мария Психологова',values:[30,44,55,72,90],country:'KZ'},
 'coach-youth':{key:['technique','tactical','physical','potential','reserve'],label:['Техника','Тактическое обучение','Физическое развитие','Раскрытие потенциала','Подготовка резерва'],name:'Алексей Молодёжный',values:[31,45,56,73,91],country:'RU'},
 'coach-keeper':{key:['reaction','technique','position','exits','distribution'],label:['Реакция','Техника','Позиционирование','Игра на выходах','Распределение мяча'],name:'Пётр Вратарев',values:[32,46,57,74,92],country:'RU'},
 'coach-reserve':{key:['technique','tactical','physical','potential','reserve'],label:['Техника','Тактическое обучение','Физическое развитие','Раскрытие потенциала','Подготовка резерва'],name:'Степан Резервный',values:[33,47,58,75,93],country:'RU'},
 'academy-coach':{key:['teaching','coordination','talent','thinking','upbringing'],label:['Обучение','Координация','Развитие таланта','Игровое мышление','Воспитание'],name:'Федор Академический',values:[35,48,59,76,94],country:'RU'},
 'academy-scout':{key:['search','intuition','forecast','speed','attraction'],label:['Поиск талантов','Чутьё','Прогнозирование','Скорость отбора','Привлечение'],name:'Хасан Академический',values:[36,50,62,77,95],country:'AZ'}
};
function worker(spec,level=2){return {identity:{name:spec.name,country:spec.country,age:spec.age??(30+spec.values[0]%23),avatar:spec.avatar??('manager-'+(1+spec.values[0]%16)),birthplace:spec.birthplace??({RU:'Москва',BR:'Рио-де-Жанейро',KZ:'Алматы',AZ:'Баку'})[spec.country]??null},human:false,self:false,source:'staff',level,xp:13,xpNext:40,maxLevel:10,totalXP:53,attributes:attributes(spec.key,spec.label,spec.values)};}
function legacy(profile){return {hired:true,active:true,human:profile.human,identity:{name:'Устаревший сотрудник',country:'FR'},level:1,xp:2,xpNext:5,maxLevel:10,attributes:profile.attributes.slice(0,5).map(a=>({...a,value:11})),effects:[],work:'Работает в клубе.',profile};}
function scenario(view,{hiredLeaders=false}={}){
 const owner=view==='president',npc=owner&&!hiredLeaders,people={
  president:humanProfile('president',{name:'Иван',surname:'Президентский',country:'RU',age:49,avatar:'manager-5',birthplace:'Казань'},view==='president'),
  manager:npc?candidate('manager',{name:'Антон Кандидатов',country:'BR',age:42,avatar:'manager-6',birthplace:'Рио-де-Жанейро'}):humanProfile('manager',{name:'Магомед',surname:'Управляющий',country:'RU',age:39,avatar:'manager-9',birthplace:'Махачкала'},view==='manager'),
  coach:npc?candidate('coach',{name:'Георгий Тактиков',country:'GE',age:52,avatar:'manager-8',birthplace:'Тбилиси'}):humanProfile('coach',{name:'Роман',surname:'Тренеров',country:'KZ',age:view==='coach'?37:null,avatar:view==='coach'?'manager-12':null,birthplace:view==='coach'?'Алматы':null},view==='coach')
 };
 const own=people[view],ownIdentity=own.identity;
 const expected=Object.fromEntries(Object.entries(people).map(([role,p])=>[staffRole[role],p]));for(const [role,spec] of Object.entries(otherSpecs))expected[role]=worker(spec);
 const scoutSpec={key:['search','speed','evaluation','potential','connections'],label:['Поиск','Скорость','Оценка','Потенциал','Связи']};const scouts=[worker({...scoutSpec,name:'Али Разведчиков',country:'RU',values:[24,41,58,73,92]}),worker({...scoutSpec,name:'Жоау Разведчиков',country:'BR',values:[39,56,67,84,97]},4)];
 expected['scout:0']=scouts[0];expected['scout:1']=scouts[1];
 const staffDevelopment=Object.fromEntries(Object.entries(expected).filter(([role])=>!role.startsWith('scout:')).map(([role,p])=>[role,legacy(p)]));staffDevelopment.scout={...legacy(scouts[0]),members:scouts.map((p,i)=>({...legacy(p),label:'Скаут '+(i+1)}))};
 // A genuine vacancy must not leak into the hired-only gallery.
 staffDevelopment['coach-reserve']={...staffDevelopment['coach-reserve'],hired:false,active:false,profile:null};delete expected['coach-reserve'];
 const candidateLegacy=p=>({...p.identity,tier:'green',nationality:p.identity.country,skills:Object.fromEntries(p.attributes.map(a=>[a.key,a.value]))});
 const leaders=Object.entries(people).map(([role,p])=>({role,label:roleNames[role],human:p.human,acting:false,profile:{...p,...p.identity,name:[p.identity.name,p.identity.surname].filter(Boolean).join(' '),skills:Object.fromEntries(p.attributes.map(a=>[a.key,a.value]))},options:role===view?{}:{'squad-report':'Запросить доклад',salary:'Повысить зарплату'}}));
 const club={id:'fixture',name:'Тестовый клуб',city:'Тест',level:5,rating:50,managed:true,managerInitials:'СТАРЫЙ ВЛАДЕЛЕЦ'};
 const employment={staff:npc?{}:{manager:{login:'PRIVATE_COLLEAGUE_LOGIN_MANAGER',salaryKC:21,endSeason:3,arrears:2,target:5},coach:{login:'PRIVATE_COLLEAGUE_LOGIN_COACH',salaryKC:31,endSeason:2,arrears:4,target:4}},...(owner?{}:{job:{role:view,salaryKC:20,endSeason:2,arrears:0,target:5}})};
 const world={mine:club.id,clubs:[club],season:1,profileSpecialty:view,managerLevel:7,tables:{5:[]},youthTables:{5:[]},schedule:[],results:[],youthRounds:[],extras:[],officialLeagues:{},
  manager:{mail:[],wallet:500,availableXP:50,totalXP:720,xp:620,profileInitials:'СТАРЫЙ ПРОФИЛЬ',specialties:Object.fromEntries(Object.entries(people).map(([role,p],i)=>[role,{xp:role===view?(p.level-1)*100+p.xp:5+i*7,matches:1,wins:1,experienced:true}])),skillAttributes:{[view]:Object.fromEntries(own.attributes.map(a=>[a.key,a.value]))},...(owner?{}:{contract:{salary:20,target:5,startDay:1}})},
  store:{wallet:2000,profession:view,president:owner,canTopUp:true,employment,staffDevelopment,leadership:{role:view,people:leaders,requests:[]},coaches:{...(npc?{main:{tier:'standard',enabled:true,profile:candidateLegacy(people.coach)}}:{}),youth:{tier:'green',enabled:true},keeper:{tier:'green',enabled:true}},...(npc?{clubManager:{tier:'green',enabled:true,profile:candidateLegacy(people.manager)}}:{}),psychologists:{green:true},contracts:[],staffRequests:[],careerRank:'green'},
  development:{main:[],youth:[],staff:['surgeon'],injuries:{},tactics:{},youthTactics:{},manageYouth:true,scorers:[]},scoutNetwork:{tiers:[{id:'basic',name:'Скаут'}],slots:{staff:2},hiredCounts:{basic:2}},
  academy:{prices:{green:500,scout:500},canHire:true,staff:{green:true,scout:true},pace:{growth:3,search:3},rounds:[],players:[],graduates:[],tactics:{},rows:[],country:'RU'},calendar:{day:1,status:'stopped'},economy:{salaryPerKC:10}};
 // A colleague's profile intentionally does not carry the actor's private account metadata. The self's me response does.
 const account={...ownIdentity,login:'PRIVATE_LOGIN_FIXTURE',email:'PRIVATE_MAIL_FIXTURE@example.invalid',wallet:'PRIVATE_WALLET_FIXTURE',passwordHash:'PRIVATE_HASH_FIXTURE'};
 return {view,world,expected,account,state:{ok:true,version:1,viewSession:'profile-fixture-'+view,authenticated:true,csrf:'test-only',world}};
}
const profileDialog='dialog.kf-job-detail[open]';
function visible(el){return !!el&&el.getClientRects().length&&!el.closest('[hidden],[data-kf-offpage],[inert]')&&getComputedStyle(el).visibility==='visible';}
function snapshot(selector){
 const d=document.querySelector(selector);const isVisible=el=>!!el&&el.getClientRects().length&&!el.closest('[hidden],[data-kf-offpage],[inert]')&&getComputedStyle(el).visibility==='visible';
 const fields={},attrs={},actions=[],problems=[];const dr=d.getBoundingClientRect();const rect=r=>[r.left,r.top,r.right,r.bottom].map(Math.round);
 if(dr.left< -1.5||dr.top< -1.5||dr.right>innerWidth+1.5||dr.bottom>innerHeight+1.5)problems.push(['viewport',rect(dr)]);
 const bounds=Array.from(d.querySelectorAll('button,dt,dd,[data-profile-field],.kf-staff-meter')).filter(isVisible);
 for(const el of bounds){if(d.matches('.kf-job-single')&&el.closest('.kf-job-page'))el.scrollIntoView({block:'nearest'});const r=el.getBoundingClientRect();if(!r.width||!r.height)continue;for(let p=el.parentElement;p&&d.contains(p);p=p.parentElement){const s=getComputedStyle(p),outer=p.getBoundingClientRect();if(p!==d&&!/hidden|clip|auto|scroll/.test(s.overflowX+' '+s.overflowY))continue;if(r.left<outer.left-1.6||r.right>outer.right+1.6||r.top<outer.top-1.6||r.bottom>outer.bottom+1.6){problems.push(['clipped',el.dataset.profileField||el.className,rect(r),rect(outer)]);break;}}}
 for(const el of [d,...d.querySelectorAll('*')].filter(isVisible)){const s=getComputedStyle(el);if(/auto|scroll/.test(s.overflowY)&&el.scrollHeight>el.clientHeight+1&&!(d.matches('.kf-job-single')&&el.matches('.kf-job-page'))||/auto|scroll/.test(s.overflowX)&&el.scrollWidth>el.clientWidth+1)problems.push(['scroll',el.className]);}
 for(const el of d.querySelectorAll('[data-profile-field]'))if(isVisible(el)){
  const key=el.dataset.profileField;
  fields[key]={text:el.textContent.trim(),title:el.title||'',label:el.getAttribute('aria-label')||'',value:el.dataset.value??el.getAttribute('aria-valuenow')??'',avatar:el.dataset.avatar||el.querySelector('[data-avatar]')?.dataset.avatar||'',canvas:!!(el.matches('canvas')||el.querySelector('canvas')),canvasHash:(()=>{const c=el.matches('canvas')?el:el.querySelector('canvas');if(!c)return '';try{const pix=c.getContext('2d').getImageData(0,0,c.width,c.height).data;let hash=2166136261;for(const x of pix){hash=Math.imul(hash^x,16777619);}return (hash>>>0).toString(16);}catch{return '';}})(),placeholder:!!(el.matches('.kf-staff-profile-placeholder')||el.querySelector('.kf-staff-profile-placeholder')),images:[...(el.matches('img')?[el]:el.querySelectorAll('img'))].map(x=>x.getAttribute('src'))};
 }
 for(const a of d.querySelectorAll('.kf-staff-attribute'))if(isVisible(a)){const meter=a.querySelector('[role=meter],.kf-staff-meter');attrs[a.dataset.attribute]={text:a.querySelector('dd')?.textContent?.trim()||'',value:meter?.getAttribute('aria-valuenow'),label:a.querySelector('dt')?.textContent?.trim()};}
 for(const a of d.querySelectorAll('.kf-specialty-dialog-skill[data-profile-skill]'))if(isVisible(a)){const value=a.querySelector('[data-profile-field=attribute]'),meter=a.querySelector('[role=progressbar]');attrs[a.dataset.profileSkill]={text:value?.textContent?.trim()||'',value:meter?.getAttribute('aria-valuenow'),label:a.querySelector('strong')?.textContent?.trim()};}
 for(const a of d.querySelectorAll('button'))if(isVisible(a))actions.push({text:a.textContent.trim(),title:a.title,kind:a.dataset.kind||'',disabled:a.disabled});
 return {fields,attrs,actions,problems,text:d.textContent};
}
module.exports={scenario,profileDialog,snapshot,visible};
