'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('public/assets/online.js','utf8');
const countries=source.slice(source.indexOf('const ENTRY_COUNTRY_CODES='),source.indexOf('\nfunction entryCountryPicker('));
const code=countries+source.slice(source.indexOf('function staffGrade('),source.indexOf('\nfunction staffWorkspace(){'));
class Element {
 constructor(tag,cls='',text=''){this.tag=tag;this.className=cls;this.textContent=String(text);this.children=[];this.style={setProperty:()=>{}};this.dataset={};this.attributes={};this.classList={contains:x=>this.className.split(' ').includes(x),add:(...x)=>{this.className+=' '+x.join(' ');}};}
 append(...items){this.children.push(...items);}
 replaceChildren(...items){this.children=[...items];}
 setAttribute(k,v){this.attributes[k]=v;}
 querySelector(q){return this.selectors?.[q]||null;}
 querySelectorAll(){return this.cards||[];}
 click(){if(!this.disabled&&this.onclick)this.onclick();}
 focus(){this.focused=true;}
 getBoundingClientRect(){return {height:40};}
 closest(){return null;}
}
const node=(tag,cls='',text='')=>new Element(tag,cls,text);
const button=(label,fn)=>{const b=node('button','',label);b.onclick=fn;return b;};
let opened=[],resize;
const world={store:{growth:1,coaches:{youth:{tier:'gold',profile:{name:'Али Тестов'}}},psychologists:{red:true}},academy:{staff:{scout:true,red:false,green:true,gold:false}},development:{staff:['therapist']},scoutNetwork:{tiers:[{id:'basic',name:'Региональный'}],hiredCounts:{basic:2}}};
const context={world,node,button,ResizeObserver:class {constructor(cb){resize=cb;}observe(grid){grid.isConnected=true;}disconnect(){}},staffTierLabels:{red:'Red',green:'Green',gold:'Gold'},tileIcon:name=>node('span','icon',name),scoutHiredCount:id=>world.scoutNetwork.hiredCounts[id]||0,navigateClub:id=>opened.push(id),staffDetails:(title,card)=>opened.push([title,card]),shopGroup:''};
vm.runInNewContext(code+'\nthis.buildStaffDirectory=staffDirectory;',context);
const walk=n=>[n,...n.children.flatMap(walk)],byClass=(n,c)=>walk(n).filter(x=>x.classList.contains(c));
const setSize=(width,height)=>resize([{contentRect:{width,height}}]);
const allRows=host=>host.children.filter(x=>x.dataset.staffEntry);
const roles=['club-manager','coach-main','coach-reserve','coach-keeper','coach-youth','academy-coach','psychologist','scout','academy-scout','surgeon'];
const specialties=['Менеджмент','Тактика','Работа с резервом','Подготовка вратарей','Развитие U19','Обучение','Мотивация','Поиск игроков','Поиск талантов','Лечение'];
const dataFor=(i,patch={})=>({hired:true,active:true,level:i===9?10:1,maxLevel:10,xp:0,xpNext:i===9?null:90,
 attributes:[{key:'skill-'+i,label:specialties[i],value:48+i,max:100}],effects:[{label:'Эффект',text:'Результат специалиста '+specialties[i]}],work:'Профессиональная работа',...patch});
world.store.staffDevelopment=Object.fromEntries(roles.map((role,i)=>[role,dataFor(i)]));
const youthLabels=['Техника','Тактическое обучение','Физическое развитие','Раскрытие потенциала','Подготовка резерва'];
const youthRatings=youthLabels.map((label,i)=>({key:'youth-skill-'+i,label,value:57+i,max:100}));
const youthPreview=dataFor(4,{hired:false,active:false,xpNext:24,attributes:youthRatings.map(a=>({...a,value:a.value-6}))});
world.store.staffDevelopment['coach-youth']=dataFor(4,{hired:false,active:false,attributes:youthRatings,preview:youthPreview});
context.staffDetails=(title,body,payload)=>{opened.push({title,body,payload});};
for(const [i,role] of roles.entries()){
 const d=world.store.staffDevelopment[role],panel=vm.runInNewContext(code+'\nstaffDevelopmentPanel(testRole,testData)',{...context,testRole:role,testData:d});
 assert.deepEqual(byClass(panel,'kf-staff-attribute').map(row=>row.children[0].textContent),d.attributes.map(a=>a.label));
 assert.ok(byClass(panel,'kf-staff-work-note').some(row=>row.textContent===d.work));
 assert.equal(byClass(panel,'kf-staff-meter').some(x=>x.dataset.kind==='xp'),true);
}
const layout=vm.runInNewContext(code+'\nstaffGalleryLayout',{...context});
for(const [w,h] of [[290,150],[450,160],[250,350],[1100,500]]){
 const p=layout(w,h,110);assert.ok(p.capacity>0);assert.equal(p.capacity,p.cols*p.rows);
 assert.ok(p.cols*145+(p.cols-1)*p.gap<=w||p.cols===1);
}
assert.ok(!source.includes('const clubStaffTabs='));
const nav=source.match(/\['Клуб','shield-halved'[^\n]+/)[0];assert.ok(!nav.includes("['Медцентр'")&&!nav.includes("['Руководство клуба'")&&nav.includes("['Персонал','staff']"));
assert.ok(source.includes("if(shopGroup==='staff'){if(world.academy)academyStaff(grid,world.academy,true,true);scoutShop(grid);doctorShop(grid);}"));
console.log('PASS one employee gallery, responsive capacity, legacy access, preserved specialty data and shop');
const product=node('article');
product.append(button('Нанять',()=>assert.fail('Preview must not confirm or submit a purchase')));
vm.runInNewContext(code+"\nstaffStorePreview(testCard,'coach-youth')",{...context,testCard:product});
byClass(product,'kf-staff-inspect')[0].click();
const previewPayload=opened.at(-1).payload;
assert.equal(previewPayload.preview,true);
assert.equal(previewPayload.data,youthPreview);
const previewPanel=vm.runInNewContext(code+"\nstaffDevelopmentPanel(testRole,testData,true)",{...context,testRole:'coach-youth',testData:previewPayload.data});
assert.equal(previewPanel.dataset.mode,'preview');
assert.deepEqual(byClass(previewPanel,'kf-staff-attribute').map(row=>row.children[0].textContent),youthLabels);
assert.deepEqual(byClass(previewPanel,'kf-staff-attribute').map(row=>row.children[1].textContent),youthPreview.attributes.map(a=>a.value+' / 100'));
console.log('PASS five ordered rows in the personnel directory and shop skill preview without buying');

const dashSource=source.slice(source.indexOf('function dashboardStaffEntries('),source.indexOf('function staffDetails('));
const rolesSource=source.slice(source.indexOf('function staffGrade('),source.indexOf('function staffGalleryLayout('));
const skillsSource=source.slice(source.indexOf('const KF_PROFILE_SPECIALTIES='),source.indexOf('function openSpecialtyProfile('));
const kfCoachKeys=source.slice(source.indexOf('const KF_COACH_ATTRIBUTE_KEYS='),source.indexOf('function coachAttributeEditor('));
const offersSource=source.slice(source.indexOf('function academyStaffOffers('),source.indexOf('function academyStaff(root'));
const rosterWorld={
 mine:'roster',store:{profession:'president',president:true,coaches:{keeper:{}},leadership:{people:[{role:'manager',acting:true}]}},
 academy:{staff:{green:true,scout:false}},development:{staff:['surgeon']},scoutNetwork:{slots:{staff:2}}
};
const rosterCtx={world:rosterWorld,node,button,ResizeObserver:context.ResizeObserver,dashboardPanel:grid=>{const panel=node('article');grid.append(panel);return panel;},staffDetails:(title,body,options)=>opened.push({title,body,options}),tileIcon:name=>node('span','icon',name),scoutCapacity:()=>rosterWorld.scoutNetwork.slots,coachBudgetHidden:()=>false,boardSelection:null,navigateClub:id=>opened.push(id),shopGroup:''};
const directorySource=source.slice(source.indexOf('function staffGalleryLayout('),source.indexOf('\nfunction staffWorkspace(){'));
vm.runInNewContext(countries+rolesSource+dashSource+skillsSource+kfCoachKeys+offersSource+directorySource+'\nthis.country=staffRosterIdentity;this.ourProfile=staffRosterRequestOurProfile;this.dashboard=dashboardStaff;this.directory=staffDirectory;this.dash=dashboardStaffEntries;this.assignments=dashboardStaffAssignments;this.staffRow=staffRosterRow;this.skillRows=specialtySkillRows;this.meter=staffMeter;this.teams=staffTeamSpecs;this.entries=staffTeamEntries;',rosterCtx);
const roster=()=>JSON.parse(JSON.stringify(rosterCtx.dash(rosterWorld.development)));
assert.deepEqual(roster().map(x=>x.role),['president','coach-keeper','academy-coach','scout','scout','surgeon']);
assert.ok(roster().every(x=>x.data===null)); // Old API reveals occupation, not fake stats.
assert.deepEqual(roster().filter(x=>x.role==='scout').map(x=>x.label),['Скаут №1','Скаут №2']);
const grouped=rs=>JSON.parse(JSON.stringify(rosterCtx.teams.map(team=>rosterCtx.entries(rs,team).map(e=>e.key))));
assert.deepEqual(grouped(roster()),[['president','coach-keeper','surgeon'],['scout:0','scout:1'],['academy-coach']]);
rosterWorld.mine=null;assert.deepEqual(roster(),[]);rosterWorld.mine='roster';
assert.equal(new Set(rosterCtx.teams.flatMap(t=>t.roles)).size,11);
const presidentKeys=['finance','infrastructure','commercial','leadership','reputation'];
const presets={
 hired:true,human:true,level:4,xp:18,xpNext:100,
 attributes:presidentKeys.map((key,i)=>({key,label:'Параметр '+key,value:[39,40,70,89,90][i],max:100})),
};
const member=(label,xp)=>({hired:true,label,level:1,xp,xpNext:100,attributes:[{key:'finding',label:'Поиск',value:45,max:100}]});
rosterWorld.store.staffDevelopment={
 president:presets,scout:{...member('Скаут',54),members:[member('Скаут №1',54),member('Скаут №2',0)]},
 'coach-keeper':{hired:false,level:1,xp:0,xpNext:100,attributes:[]},
 'academy-coach':{hired:false,level:1,xp:0,xpNext:100,attributes:[]},
 surgeon:{hired:false,level:1,xp:0,xpNext:100,attributes:[]}
};
assert.deepEqual(roster().map(x=>[x.role,x.data.xp]),[['president',18],['scout',54],['scout',0]]);
assert.equal(roster()[2].data.attributes[0].value,45);
const ownPresident={skillAttributes:{president:{infrastructure:21,finance:22,strategy:92,leadership:23,commercial:24,reputation:25}}};
// The top cabinet is the viewer’s own career. Another president in the club or an old five-skill projection must not replace it.
assert.deepEqual(Array.from(rosterCtx.skillRows(ownPresident,'president',{}),r=>r.key),['infrastructure','finance','strategy','leadership','commercial','reputation']);
assert.deepEqual(Array.from(rosterCtx.skillRows(ownPresident,'president',{}),r=>r.value),[21,22,92,23,24,25]);
const canonical=[...presets.attributes,{key:'strategy',value:92,label:'Стратегия',max:100}];
assert.deepEqual(Array.from(rosterCtx.skillRows(ownPresident,'president',{attributes:canonical}),r=>r.value),[39,40,70,89,90,92]);
rosterWorld.store.staffDevelopment={};
assert.equal(rosterCtx.skillRows({skillAttributes:{president:{strategy:92}}},'president',{}).find(a=>a.key==='strategy').value,92);
rosterWorld.store={profession:'coach',leadership:{people:[{role:'president',human:true},{role:'manager',human:false,acting:true}]}};
rosterWorld.academy={staff:{}};rosterWorld.development={staff:[]};rosterWorld.scoutNetwork.slots.staff=0;
assert.deepEqual(roster().map(x=>x.role),['president','coach-main']);
rosterWorld.store={leadership:{people:[{role:'president',human:false,acting:false}]}};
assert.deepEqual(roster(),[]); // A notional owner is not a named/elected president.
for(const [x,band] of [[0,'red'],[39,'red'],[40,'green'],[69,'green'],[70,'gray'],[89,'gray'],[90,'gold'],[100,'gold']]){
 const meter=rosterCtx.meter(x,100,'','skill');assert.equal(meter.dataset.staffSkill,band);
 assert.equal(meter.children[0].style.width,x+'%');
 assert.ok(!('staffSkill' in rosterCtx.meter(x,100,'Опыт','xp').dataset));
}
console.log('PASS real dashboard appointments, separate scouts, legacy fallbacks, president skills and exact staff color bands');

rosterWorld.academy={staff:{},prices:{green:555,scout:355},canHire:true};
const assignments=scope=>Array.from(rosterCtx.assignments(rosterWorld.development,scope));
assert.deepEqual(assignments('main'),[]);
assert.deepEqual(assignments('youth'),[]);
const available=assignments('academy');
assert.deepEqual(available.map(e=>[e.role,e.hired,e.offer.price]),[['academy-coach',false,555],['academy-scout',false,355]]);
const offerRow=rosterCtx.staffRow(available[0]);assert.match(offerRow.attributes['aria-label'],/555 КС · Открыть магазин персонала/);
offerRow.click();assert.equal(opened.at(-1),'shop');assert.equal(rosterCtx.shopGroup,'staff');
rosterWorld.academy.canHire=false;assert.equal(rosterCtx.staffRow(assignments('academy')[0]).disabled,true);
rosterCtx.boardSelection={to:'president'};
const requestRow=rosterCtx.staffRow(assignments('academy')[1]);assert.equal(requestRow.disabled,false);assert.match(requestRow.attributes['aria-label'],/Запросить · 355 КС/);
rosterWorld.mine=null;assert.deepEqual(assignments('academy'),[]);
console.log('PASS existing academy-only vacancy offers and shop entry, no vacancies on the overview or for guests');

// The dashboard is a short roster; it must not change who is hired or which specialists the full directory manages.
rosterWorld.mine='overview';rosterWorld.boardSelection=null;rosterCtx.boardSelection=null;
rosterWorld.scoutNetwork={slots:{staff:2},tiers:[{id:'elite'}]};rosterCtx.scoutHiredCount=()=>2;
rosterWorld.academy={staff:{green:true,scout:true},prices:{green:555,scout:355},canHire:true};
rosterWorld.development={staff:['surgeon']};
rosterWorld.store={staffDevelopment:{
 president:presets,
 'club-manager':member('Менеджер',2),'coach-main':member('Главный тренер',3),
 'coach-reserve':member('Тренер резерва',4),'coach-keeper':member('Тренер вратарей',5),
 psychologist:member('Психолог',6),surgeon:member('Врач',7),'coach-youth':member('Тренер U19',8),
 scout:{...member('Скаут',10),members:[member('Скаут №1',10),member('Скаут №2',0)]},
 'academy-coach':member('Тренер академии',9),'academy-scout':member('Скаут академии',11)
}};
const overviewView=(scope='main')=>rosterCtx.dashboard(node('main'),rosterWorld.development,scope).children[0];
const fixtureRoster=JSON.stringify(rosterWorld.store.staffDevelopment);

const rosterRows=body=>body.children.filter(r=>r.dataset.staffEntry);
const cardKeys=body=>rosterRows(body).map(r=>r.dataset.staffEntry);
const overview=overviewView();
assert.equal(overview.dataset.staffTeam,'main');
assert.deepEqual(cardKeys(overview),['president','club-manager','coach-main','surgeon','psychologist']);
assert.equal(byClass(overview,'kf-team-staff-common').length,0);
assert.equal(byClass(overview,'kf-team-staff-pager').length,0);
const youthView=overviewView('youth');
assert.equal(youthView.dataset.staffTeam,'youth');
assert.deepEqual(cardKeys(youthView),['coach-youth','scout:0','scout:1']);
assert.equal(byClass(youthView,'kf-team-staff-pager').length,0);
assert.deepEqual(cardKeys(overviewView('academy')),['academy-coach','academy-scout']);
rosterRows(overview)[2].click();
assert.equal(opened.at(-1).title,'Главный тренер');
assert.equal(opened.at(-1).options.data,rosterWorld.store.staffDevelopment['coach-main']);

const occupied=roster();
assert.ok(occupied.every(e=>e.data?.hired!==false));
assert.equal(occupied.filter(e=>e.role==='scout').length,2);
assert.equal(new Set(occupied.map(e=>e.key)).size,occupied.length);
assert.equal(JSON.stringify(rosterWorld.store.staffDevelopment),fixtureRoster);
rosterWorld.store.staffDevelopment['club-manager'].hired=false;
assert.deepEqual(cardKeys(overviewView()),['president','coach-main','surgeon','psychologist']);
assert.ok(rosterRows(overviewView()).every(r=>r.dataset.employment==='hired'));

const scouts=Array.from({length:100},(_,i)=>member('Скаут №'+(i+1),i%50));
rosterWorld.scoutNetwork.slots.staff=100;rosterWorld.store.staffDevelopment.scout.members=scouts;
const many=overviewView('youth'),manyKeys=cardKeys(many);
assert.equal(manyKeys.length,101);
assert.equal(manyKeys[0],'coach-youth');
assert.equal(manyKeys.at(-1),'scout:99');
assert.equal(new Set(manyKeys).size,101);
assert.equal(byClass(many,'kf-team-staff-pager').length,0);
rosterRows(many).at(-1).click();
assert.equal(opened.at(-1).title,'Скаут №100');
assert.equal(opened.at(-1).options.data,scouts[99]);

rosterWorld.academy.staff={};rosterWorld.academy.canHire=true;
rosterWorld.store.staffDevelopment['academy-coach'].hired=false;
rosterWorld.store.staffDevelopment['academy-scout'].hired=false;
const academyView=overviewView('academy');
assert.deepEqual(cardKeys(academyView),['academy-coach','academy-scout']);
assert.ok(rosterRows(academyView).every(r=>r.dataset.employment==='vacant'));
assert.match(rosterRows(academyView)[0].attributes['aria-label'],/555 КС · Открыть магазин персонала/);
rosterRows(academyView)[0].click();assert.equal(opened.at(-1),'shop');
assert.ok(!cardKeys(overviewView()).includes('academy-coach'));
console.log('PASS selected squad only, all 100 individual scouts, academy offers, unchanged full staff management; no discarded employees or per-team arrow controls');

const rosterInitials={
 president:'П','club-manager':'М','coach-main':'ГТ','coach-reserve':'ТМ','coach-keeper':'ТВ','coach-youth':'ТМ',
 'academy-coach':'ТА',psychologist:'П',scout:'С','academy-scout':'СА',surgeon:'В'
};
for(const [role,initials] of Object.entries(rosterInitials)){
 const row=rosterCtx.staffRow({role,label:'Полное название '+role,hired:true,data:null,open:()=>{}});
 const badges=byClass(row,'kf-staff-line-badge');
 assert.equal(badges.length,1,role);
 assert.equal(badges[0].textContent,initials,role);
 assert.equal(badges[0].attributes['aria-hidden'],'true',role);
 assert.equal(byClass(row,'player-national-text')[0].textContent,'Полное название '+role);
 assert.equal(row.dataset.staffRole,role, 'visual duplicates must not change the stored role');
 assert.equal(byClass(row,'kf-staff-meter').length,0,'legacy response is not a fake score');
 assert.equal(byClass(row,'kf-staff-line-rating')[0].textContent,'В штате');
}
assert.equal(byClass(overview,'kf-staff-line').length,5);

assert.equal(byClass(rosterCtx.staffRow(available[0]),'kf-staff-line-price')[0].textContent,'555 КС');
console.log('PASS exact role initials, full names, same list rows in club and dashboard, real experience only, Academy prices preserved');

rosterWorld.mine='club-a';rosterWorld.clubs=[{id:'club-a',country:'RU'},{id:'club-b',country:'PT'}];
rosterWorld.store.profession='president';
rosterWorld.store.leadership={people:[
 {role:'manager',human:true,acting:false,profile:{name:'Луис Менеджер',country:'PT'}},
 {role:'coach',human:false,acting:false,profile:{name:'Тренер С Имени',country:'DE'}}
]};
rosterWorld.store.coaches={reserve:{profile:{name:'Резервный Тренер',country:'IT'}},keeper:{profile:{name:'Тренер без страны',country:'ZZ'}}};
rosterCtx.playerFlag=p=>{const f=node('span','player-national-flag scout-flag',p.country);f.dataset.country=p.country;return f;};
rosterCtx.scoutCountry=code=>({RU:'Россия',PT:'Португалия',DE:'Германия',IT:'Италия',FR:'Франция',GB:'Великобритания'})[code]||code;
const stub=(role,label=role)=>({role,label,hired:true,data:{hired:true},open:()=>{}});
const supplied=(role,label,name,country)=>({...stub(role,label),data:{hired:true,identity:{name,country}}});
const badgeOf=row=>byClass(row,'kf-staff-line-badge')[0].textContent;
const headingOf=row=>byClass(row,'player-national-text')[0].textContent;
const metaOf=row=>byClass(row,'kf-staff-line-meta')[0].textContent;
const flagOf=row=>byClass(row,'player-national-flag')[0];
let r=rosterCtx.staffRow(supplied('surgeon','Врач','Антуан Лефевр','FR'));
assert.equal(flagOf(r).dataset.country,'FR');assert.equal(badgeOf(r),'АЛ');assert.equal(headingOf(r),'Антуан Лефевр');assert.equal(metaOf(r),'В · Врач');
assert.match(flagOf(r).attributes['aria-label'],/Страна: Франция/);
r=rosterCtx.staffRow(supplied('club-manager','Менеджер','Иван Бывший','RU'));
assert.equal(flagOf(r).dataset.country,'PT');assert.equal(headingOf(r),'Луис Менеджер');assert.equal(badgeOf(r),'ЛМ');assert.match(metaOf(r),/^М · Менеджер/);
r=rosterCtx.staffRow(stub('coach-main','Главный тренер'));assert.equal(flagOf(r).dataset.country,'DE');
r=rosterCtx.staffRow(stub('coach-reserve','Тренер резерва'));assert.equal(flagOf(r).dataset.country,'IT');
for(const row of [stub('coach-keeper','Тренер вратарей'),{...stub('coach-main','Главный тренер'),data:{human:true,attributes:[{}],identity:{name:'Неверный Профиль',country:'IT'}}}]){
 r=rosterCtx.staffRow(row);assert.equal(flagOf(r),undefined);assert.match(r.attributes['aria-label'],/Страна не указана/);
}
rosterWorld.store.leadership.people[0].profile.country='OTHER';
r=rosterCtx.staffRow(supplied('club-manager','Менеджер','Неверный Профиль','IT'));
assert.equal(flagOf(r),undefined);assert.equal(headingOf(r),'Луис Менеджер');assert.match(r.attributes['aria-label'],/Страна не указана/);
r=rosterCtx.staffRow({...supplied('surgeon','Врач','Не Вакансия','FR'),hired:false});assert.equal(flagOf(r),undefined);assert.equal(headingOf(r),'Врач');assert.equal(badgeOf(r),'В');
r=rosterCtx.staffRow(supplied('scout','Скаут №2','Гиорги Кобахидзе','GE'));assert.equal(flagOf(r).dataset.country,'GE');assert.equal(badgeOf(r),'ГК');assert.equal(metaOf(r),'С · Скаут №2');
r=rosterCtx.staffRow({...stub('scout','Скаут'),data:{members:[{identity:{name:'Скаут Один',country:'GB'}},{identity:{name:'Скаут Два',country:'GE'}}]}});assert.equal(flagOf(r),undefined);assert.equal(headingOf(r),'Скаут');assert.doesNotMatch(r.attributes['aria-label'],/Страна не указана/);
r=rosterCtx.staffRow(stub('academy-scout','Скаут академии'));assert.equal(flagOf(r),undefined);assert.match(r.attributes['aria-label'],/Страна не указана/);
console.log('PASS individual NPC identities and initials, real human/candidate precedence, neutral groups/vacancies and legacy responses');

(async()=>{
 const requests=[];
 rosterCtx.fetch=url=>new Promise(resolve=>requests.push({url,resolve}));
 rosterCtx.headerProfile=null;rosterCtx.updateClubHeader=()=>{};
 let currentRow;rosterCtx.document={querySelectorAll:()=>[currentRow]};
 const profile=country=>({json:()=>Promise.resolve({user:{career:{manager:{name:'Тестовый',surname:'Пользователь',country}}}})});
 const own=()=>rosterCtx.staffRow({...stub('president','Президент'),data:{human:true,attributes:[{}]}});
 rosterCtx.session='session-a';rosterWorld.mine='club-a';rosterWorld.store.profession='president';
 currentRow=own();
 assert.equal(byClass(currentRow,'player-national-flag').length,0);
 rosterCtx.ourProfile();
 requests[0].resolve(profile('DE'));
 await new Promise(setImmediate);
 assert.equal(byClass(currentRow,'player-national-flag')[0].dataset.country,'DE','own flag updates without restarting the list');
 assert.match(currentRow.attributes['aria-label'],/Тестовый Пользователь/);assert.equal(headingOf(currentRow),'Тестовый Пользователь');assert.equal(badgeOf(currentRow),'ТП');
 rosterWorld.mine='club-b';
 currentRow=own();
 assert.equal(byClass(currentRow,'player-national-flag').length,0,'old flag is not painted for a different club');assert.equal(headingOf(currentRow),'Президент');assert.equal(badgeOf(currentRow),'П');
 rosterCtx.ourProfile();
 rosterCtx.session='session-b';
 currentRow=own();
 rosterCtx.ourProfile();
 assert.equal(byClass(currentRow,'player-national-flag').length,0,'old flag is not painted for a new session');
 requests[2].resolve(profile('GB'));
 await new Promise(setImmediate);
 requests[1].resolve(profile('FR'));
 await new Promise(setImmediate);
 assert.deepEqual(requests.map(x=>x.url),Array(3).fill('/api/account.php?action=me'));
 assert.equal(byClass(currentRow,'player-national-flag')[0].dataset.country,'GB','late reply for the previous session is ignored');
 assert.equal(rosterCtx.headerProfile.country,'GB');
 console.log('PASS own account country appears asynchronously and never persists across different club/session or late replies');
})().catch(e=>{console.error(e);process.exitCode=1;});
