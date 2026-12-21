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
const coach=node('article','coach-staff-card');coach.selectors={'h3':node('h3','','Тренер U19')};
const psychology=node('article','manager-card');psychology.selectors={'h3':node('h3','','Психологи')};
const academy=(key)=>{const x=node('button','kf-ac-hire '+key);x.title='Академия';x.selectors={span:node('span','',key==='scout'?'Скаут академии':'Тренер академии')};x.onclick=()=>opened.push('hire-'+key);return x;};
const root=node('section');root.cards=[coach,psychology,academy('scout'),academy('red'),academy('green'),academy('gold')];
context.buildStaffDirectory(root);
const [heading,summary,filters,grid]=root.children;
const findGroup=(host,team)=>host.children.find(x=>x.dataset.staffTeam===team);
const order=host=>host.children.map(x=>x.dataset.staffTeam);
const rows=group=>group.children[1].children.filter(x=>x.dataset.staffRole);
const allRows=host=>host.children.flatMap(rows);
const setSize=(width,height)=>resize([{contentRect:{width,height}}]);
setSize(1120,500);
assert.match(heading.children[0].children[2].textContent,/6 из 6/);
assert.deepEqual(order(grid),['main','youth','academy']);
assert.deepEqual(allRows(grid).map(x=>x.dataset.staffRole),['psychologist','surgeon','coach-youth','scout','academy-coach','academy-scout']);
assert.ok(allRows(grid).every(x=>x.dataset.employment==='hired'));
const named=allRows(grid).find(x=>x.attributes['aria-label'].includes('Али Тестов'));assert.ok(named);named.click();assert.equal(opened[0][0],'Тренер U19 · GOLD');
const hiredAcademy=allRows(grid).find(x=>x.attributes['aria-label'].includes('Скаут академии'));hiredAcademy.click();assert.equal(opened[1][0],'Скаут академии');
const medic=allRows(grid).find(x=>x.attributes['aria-label'].includes('Врач'));medic.click();assert.equal(opened[2],'medical');
const scout=allRows(grid).find(x=>x.attributes['aria-label'].startsWith('Скаут · '));assert.match(scout.attributes['aria-label'],/2/);scout.click();assert.equal(opened[3],'scouts');
filters.children[1].click();assert.equal(allRows(grid).length,6);assert.ok(allRows(grid).every(x=>x.dataset.employment==='hired'));
filters.children[2].click();assert.equal(allRows(grid).length,0);assert.match(findGroup(grid,'academy').children[1].children[0].textContent,/Нет вакансий/);
world.academy.staff={};world.store.coaches={};world.store.psychologists={};world.development.staff=[];world.scoutNetwork.hiredCounts={};context.buildStaffDirectory(root);
setSize(1120,500);assert.equal(allRows(root.children[3]).length,6); // same vacant filter, no fabricated appointments
root.children[2].children[1].click();assert.match(findGroup(root.children[3],'main').children[1].children[0].textContent,/Нет нанятых/);
console.log('PASS grouped personnel directory: purchases, academy, medical, scouts, filters and actions');

const paged=root.children[3];root.children[2].children[0].click();
const vacantAcademy=allRows(paged).find(x=>x.attributes['aria-label'].startsWith('Тренер академии · '));vacantAcademy.click();assert.equal(opened[4],'hire-green');
const sameFilter=root.children[2].children[0];sameFilter.click();assert.equal(root.children[2].children[0],sameFilter);
setSize(300,170);
const academyGroup=findGroup(paged,'academy'),pager=academyGroup.children[0].children[1],youthPager=findGroup(paged,'youth').children[0].children[1];
assert.equal(rows(academyGroup).length,1);assert.equal(pager.children[1].textContent,'1 / 2');
assert.equal(youthPager.children[1].textContent,'1 / 2');
pager.children[2].click();assert.equal(pager.children[1].textContent,'2 / 2');
assert.equal(youthPager.children[1].textContent,'1 / 2'); // pagination is independent, not tabs
assert.equal(rows(academyGroup).length,1);assert.ok(pager.children[2].disabled);assert.ok(pager.children[0].focused);
root.cards.find(x=>x.classList.contains('green')).disabled=true;
context.buildStaffDirectory(root);setSize(300,170);
const newAcademy=findGroup(root.children[3],'academy'),newPager=newAcademy.children[0].children[1];
assert.equal(newPager.children[1].textContent,'2 / 2'); // active group page retained after world refresh
root.children[2].children[0].click();
const blocked=rows(newAcademy).find(x=>x.attributes['aria-label'].startsWith('Тренер академии · '));
assert.ok(blocked);blocked.click();assert.equal(opened.at(-1)[0],'Тренер академии');
assert.match(opened.at(-1)[1].children[1].textContent,/Найм сейчас недоступен/);
console.log('PASS independent personnel pages, focus retention and unavailable hiring feedback');
assert.equal(vm.runInNewContext(code.slice(0,code.indexOf('let staffDirectoryFilter'))+"\nstaffLabel('Главный тренер','silver')",{...context}),'Главный тренер · GREEN');
assert.equal(vm.runInNewContext(code.slice(0,code.indexOf('let staffDirectoryFilter'))+"\nstaffLabel('Скаут академии','scout')",{...context}),'Скаут академии');
for(const [id,grade] of [['basic','RED'],['pro','GREEN'],['elite','GOLD'],['platinum','PLATINUM']])assert.equal(vm.runInNewContext(code.slice(0,code.indexOf('let staffDirectoryFilter'))+'\nstaffGrade('+JSON.stringify(id)+')',{...context,staffDirectoryFilter:undefined}),grade);
console.log('PASS unified personnel roles and grades with compatible storage IDs');
const manager=node('article','president-card');world.store.clubManager={tier:'platinum',profile:{name:'Нанятый менеджер'}};
root.cards=[manager];context.buildStaffDirectory(root);setSize(1120,500);root.children[2].children[0].click();
const managerTile=allRows(root.children[3]).find(x=>x.attributes['aria-label'].startsWith('Менеджер · '));
assert.ok(managerTile);assert.match(managerTile.attributes['aria-label'],/Нанятый менеджер/);assert.equal(managerTile.dataset.tier,undefined);
assert.equal(world.store.clubManager.tier,'platinum');
const shopTypes={'club-manager':{label:'Менеджер',group:'staff'}};
assert.equal(vm.runInNewContext(code.slice(0,code.indexOf('let staffDirectoryFilter'))+"\nstaffShopTitle({type:'club-manager',tier:'gold',name:'Устаревший вариант'})",{shopTypes}),'Менеджер');
console.log('PASS single manager title preserves an existing manager grade');
const tabs=source.match(/const groups=\[\['services'[^\n]+/)[0];for(const removed of ['players','academy','scouts'])assert.ok(!tabs.includes("['"+removed+"'"));
assert.ok(source.includes("if(shopGroup==='staff'){if(world.academy)academyStaff(grid,world.academy,true,true);scoutShop(grid);doctorShop(grid);}"));
console.log('PASS academy and scouts available in the consolidated shop without legacy tabs');

const specialties=['Менеджмент','Тактика','Работа с резервом','Подготовка вратарей','Развитие U19','Обучение','Мотивация','Поиск игроков','Поиск талантов','Лечение'];
const roleOrder=['club-manager','coach-main','coach-reserve','coach-keeper','coach-youth','academy-coach','psychologist','scout','academy-scout','surgeon'];
const work=i=>'Работа специалиста '+specialties[i];
const dataFor=(i,patch={})=>({hired:true,active:true,level:i===9?10:1,maxLevel:10,xp:0,xpNext:i===9?null:90,
 attributes:[{key:'skill-'+i,label:specialties[i],value:48+i,max:100}],effects:[{label:'Эффект',text:'Результат специалиста '+specialties[i]}],work:work(i),...patch});
world.store.staffDevelopment=Object.fromEntries(roleOrder.map((role,i)=>[role,dataFor(i)]));
const youthLabels=['Техника','Тактическое обучение','Физическое развитие','Раскрытие потенциала','Подготовка резерва'];
const youthRatings=youthLabels.map((label,i)=>({key:'youth-skill-'+i,label,value:57+i,max:100}));
const youthPreview=dataFor(4,{hired:false,active:false,xpNext:24,attributes:youthRatings.map(a=>({...a,value:a.value-6}))});
world.store.staffDevelopment['coach-youth']=dataFor(4,{hired:false,active:false,attributes:youthRatings,preview:youthPreview});
world.store.staffDevelopment['coach-main']=dataFor(1,{human:true,level:4,xp:37,xpNext:100,maxLevel:null,effects:[],work:'Опыт начисляется в карьерной специализации.'});
world.store.staffDevelopment.scout.members=[dataFor(7,{level:3,xp:40,label:'Скаут 1'}),dataFor(7,{label:'Скаут 2'})];
world.development.staff=['surgeon'];world.scoutNetwork.hiredCounts={basic:2};
world.academy.staff={};world.mine='development-test';
context.careerRole=()=>'coach';
context.staffDetails=(title,body,payload)=>{opened.push({title,body,payload});};
root.cards=[manager,coach,psychology,academy('scout'),academy('green')];
context.buildStaffDirectory(root);
setSize(1120,500);
const directory=root.children[3],lookup=role=>allRows(directory).find(e=>e.dataset.staffRole===role);
const expand=(role)=>{const card=lookup(role);assert.ok(card,role);card.click();return opened.at(-1);};
const walk=n=>[n,...n.children.flatMap(walk)],byClass=(n,c)=>walk(n).filter(x=>x.classList.contains(c));
assert.equal(allRows(directory).length,10);
assert.equal(lookup('coach-keeper').dataset.common,'true');
assert.match(lookup('coach-keeper').attributes['aria-label'],/Основа и U19/);
assert.match(lookup('coach-reserve').attributes['aria-label'],/Резерв/);
assert.deepEqual(rows(findGroup(directory,'academy')).map(x=>x.dataset.staffRole),['academy-coach','academy-scout']);
for(const [i,role] of roleOrder.entries()){
 const tile=lookup(role);
 assert.equal(tile.dataset.development,'true');
 assert.equal(tile.attributes['aria-haspopup'],'dialog');
 const expected=i===9?'Максимум':i===1?'37 / 100 XP':'0 / 90 XP';
 const meters=byClass(tile,'kf-staff-meter');
 if(role==='coach-youth'){
  assert.equal(meters.length,0);
  assert.match(tile.attributes['aria-label'],/Вакансия/);
  assert.doesNotMatch(tile.attributes['aria-label'],/XP/);
 }else{
  assert.ok(tile.attributes['aria-label'].includes(expected),role);
  assert.equal(meters.length,1,role);
  assert.equal(meters[0].dataset.kind,'xp');
  assert.equal(meters[0].children[0].style.width,i===9?'100%':i===1?'37%':'0%');
 }
 assert.equal(tile.dataset.employment,role==='coach-youth'?'vacant':'hired');
 const result=expand(role);
 assert.equal(result.payload.role,role);assert.equal(result.payload.data,world.store.staffDevelopment[role]);
 const panel=vm.runInNewContext(code+'\nstaffDevelopmentPanel(testRole,testData)',{...context,testRole:role,testData:result.payload.data});
 const names=byClass(panel,'kf-staff-attribute').map(row=>row.children[0].textContent);
 if(i===4){
  assert.deepEqual(names,youthLabels);
  assert.equal(byClass(panel,'is-expanded').length,1);
  assert.equal(byClass(panel,'kf-staff-effects-title')[0].textContent,'Действующие бонусы');
 }else assert.ok(names.includes(specialties[i]),role);
 assert.ok(byClass(panel,'kf-staff-work-note').some(row=>row.textContent===result.payload.data.work),role);
 assert.equal(byClass(panel,'kf-staff-effects').length,i===1?0:i===7?2:1,role);
 if(i===1){assert.match(panel.children[0].children[0].textContent,/Карьерная/);assert.match(tile.attributes['aria-label'],/карьерный уровень 4/);}
 if(i===7){
  const persons=byClass(panel,'kf-staff-member');
  assert.equal(persons.length,2);
  assert.equal(byClass(persons[0],'player-national-text')[0].textContent,'Скаут 1');
  assert.equal(byClass(persons[1],'player-national-text')[0].textContent,'Скаут 2');
  assert.equal(byClass(persons[1],'kf-staff-xp')[0].textContent,'0 / 90 XP');
 }
 if(i===9){result.body.children[0].click();assert.equal(opened.at(-1),'medical');}
}
console.log('PASS individual role skills, progress at zero and cap, human career, multiple scouts and clinic navigation');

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
const rolesSource=source.slice(source.indexOf('function staffGrade('),source.indexOf('let staffDirectoryFilter'));
const skillsSource=source.slice(source.indexOf('const KF_PROFILE_SPECIALTIES='),source.indexOf('function openSpecialtyProfile('));
const kfCoachKeys=source.slice(source.indexOf('const KF_COACH_ATTRIBUTE_KEYS='),source.indexOf('function coachAttributeEditor('));
const offersSource=source.slice(source.indexOf('function academyStaffOffers('),source.indexOf('function academyStaff(root'));
const rosterWorld={
 mine:'roster',store:{profession:'president',president:true,coaches:{keeper:{}},leadership:{people:[{role:'manager',acting:true}]}},
 academy:{staff:{green:true,scout:false}},development:{staff:['surgeon']},scoutNetwork:{slots:{staff:2}}
};
const rosterCtx={world:rosterWorld,node,button,ResizeObserver:context.ResizeObserver,dashboardPanel:grid=>{const panel=node('article');grid.append(panel);return panel;},staffDetails:(title,body,options)=>opened.push({title,body,options}),tileIcon:name=>node('span','icon',name),scoutCapacity:()=>rosterWorld.scoutNetwork.slots,coachBudgetHidden:()=>false,boardSelection:null,navigateClub:id=>opened.push(id),shopGroup:''};
const directorySource=source.slice(source.indexOf('let staffDirectoryFilter'),source.indexOf('\nfunction staffWorkspace(){'));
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
assert.deepEqual(Array.from(rosterCtx.skillRows({skillAttributes:{president:{strategy:92}}},'president',{}),r=>r.key),presidentKeys);
assert.deepEqual(Array.from(rosterCtx.skillRows({skillAttributes:{president:{strategy:92}}},'president',{}),r=>r.value),[39,40,70,89,90]);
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
const personKeys=(host,team)=>rows(findGroup(host,team)).map(r=>r.dataset.staffEntry);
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

const fullWorkspace=node('section');
rosterCtx.directory(fullWorkspace);
setSize(1100,600);
assert.deepEqual(personKeys(fullWorkspace.children[3],'main'),['coach-main','coach-reserve','club-manager','coach-keeper','psychologist','surgeon']);
assert.deepEqual(personKeys(fullWorkspace.children[3],'youth'),['coach-youth','scout']);
assert.deepEqual(personKeys(fullWorkspace.children[3],'academy'),['academy-coach','academy-scout']);
assert.equal(byClass(fullWorkspace,'kf-team-staff-common').length,1);
assert.equal(byClass(fullWorkspace,'kf-team-staff-pager').length,3);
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
assert.ok(allRows(fullWorkspace.children[3]).every(r=>r.classList.contains('kf-staff-line')));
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
