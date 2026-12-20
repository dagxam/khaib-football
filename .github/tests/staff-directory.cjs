'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('public/assets/online.js','utf8');
const code=source.slice(source.indexOf('function staffGrade('),source.indexOf('\nfunction staffWorkspace(){'));
class Element {
 constructor(tag,cls='',text=''){this.tag=tag;this.className=cls;this.textContent=String(text);this.children=[];this.style={setProperty:()=>{}};this.dataset={};this.attributes={};this.classList={contains:x=>this.className.split(' ').includes(x),add:x=>{this.className+=' '+x;}};}
 append(...items){this.children.push(...items);}
 replaceChildren(...items){this.children=[...items];}
 setAttribute(k,v){this.attributes[k]=v;}
 querySelector(q){return this.selectors?.[q]||null;}
 querySelectorAll(){return this.cards||[];}
 click(){if(!this.disabled&&this.onclick)this.onclick();}
 focus(){this.focused=true;}
}
const node=(tag,cls='',text='')=>new Element(tag,cls,text);
const button=(label,fn)=>{const b=node('button','',label);b.onclick=fn;return b;};
let opened=[],resize,cols=2;
const world={store:{growth:1,coaches:{youth:{tier:'gold',profile:{name:'Али Тестов'}}},psychologists:{red:true}},academy:{staff:{scout:true,red:false,green:true,gold:false}},development:{staff:['therapist']},scoutNetwork:{tiers:[{id:'basic',name:'Региональный'}],hiredCounts:{basic:2}}};
const context={world,node,button,ResizeObserver:class {constructor(cb){resize=cb;}observe(grid){grid.isConnected=true;}disconnect(){}},getComputedStyle:()=>({getPropertyValue:()=>cols}),staffTierLabels:{red:'Red',green:'Green',gold:'Gold'},tileIcon:name=>node('span','icon',name),scoutHiredCount:id=>world.scoutNetwork.hiredCounts[id]||0,navigateClub:id=>opened.push(id),staffDetails:(title,card)=>opened.push([title,card]),shopGroup:''};
vm.runInNewContext(code+'\nthis.buildStaffDirectory=staffDirectory;',context);
const coach=node('article','coach-staff-card');coach.selectors={'h3':node('h3','','Тренер U19')};
const psychology=node('article','manager-card');psychology.selectors={'h3':node('h3','','Психологи')};
const academy=(key)=>{const x=node('button','kf-ac-hire '+key);x.title='Академия';x.selectors={span:node('span','',key==='scout'?'Скаут академии':'Тренер академии')};x.onclick=()=>opened.push('hire-'+key);return x;};
const root=node('section');root.cards=[coach,psychology,academy('scout'),academy('red'),academy('green'),academy('gold')];
context.buildStaffDirectory(root);
const [heading,summary,filters,grid]=root.children;
assert.match(heading.children[0].children[2].textContent,/6 из 6/);
assert.equal(grid.children.length,6);
assert.ok(grid.children.slice(0,6).every(x=>x.dataset.employment==='hired'));
const named=grid.children.find(x=>x.attributes['aria-label'].includes('Али Тестов'));assert.ok(named);named.click();assert.equal(opened[0][0],'Тренер U19 · GOLD');
const hiredAcademy=grid.children.find(x=>x.attributes['aria-label'].includes('Скаут академии'));hiredAcademy.click();assert.equal(opened[1][0],'Скаут академии');
const medic=grid.children.find(x=>x.attributes['aria-label'].includes('Врач'));medic.click();assert.equal(opened[2],'medical');
const scout=grid.children.find(x=>x.attributes['aria-label'].startsWith('Скаут · '));assert.match(scout.attributes['aria-label'],/2/);scout.click();assert.equal(opened[3],'scouts');
filters.children[1].click();assert.equal(grid.children.length,6);assert.ok(grid.children.every(x=>x.dataset.employment==='hired'));
filters.children[2].click();assert.equal(grid.children.length,1);assert.match(grid.children[0].textContent,/Здесь пока никого нет/);
world.academy.staff={};world.store.coaches={};world.store.psychologists={};world.development.staff=[];world.scoutNetwork.hiredCounts={};context.buildStaffDirectory(root);
assert.equal(root.children[3].children.length,6); // retained vacant filter and no exception on empty staffing
root.children[2].children[1].click();assert.match(root.children[3].children[0].textContent,/Пока нет/);
console.log('PASS personnel directory: purchases, academy, medical, scouts, filters and actions');

const paged=root.children[3],pager=root.children[4];root.children[2].children[0].click();
const vacantAcademy=paged.children.find(x=>x.attributes['aria-label'].startsWith('Тренер академии · '));vacantAcademy.click();assert.equal(opened[4],'hire-green');
const sameFilter=root.children[2].children[0];sameFilter.click();assert.equal(root.children[2].children[0],sameFilter);
resize([{contentRect:{width:300,height:174}}]);
assert.equal(paged.children.length,4);assert.equal(pager.children[1].textContent,'1 / 2');
pager.children[2].click();assert.equal(pager.children[1].textContent,'2 / 2');
assert.equal(paged.children.length,2);assert.ok(pager.children[2].disabled);assert.ok(pager.children[0].focused);
resize([{contentRect:{width:300,height:80}}]);
assert.equal(pager.children[1].textContent,'3 / 3');
root.cards.find(x=>x.classList.contains('green')).disabled=true;
context.buildStaffDirectory(root);
assert.equal(root.children[4].children[1].textContent,'3 / 3'); // preserves active page after a world-state refresh
root.children[2].children[0].click();
root.children[4].children[2].click();
const blocked=root.children[3].children.find(x=>x.attributes['aria-label'].startsWith('Тренер академии · '));
assert.ok(blocked);blocked.click();assert.equal(opened.at(-1)[0],'Тренер академии');
assert.match(opened.at(-1)[1].children[1].textContent,/Найм сейчас недоступен/);
console.log('PASS personnel pages, focus retention and unavailable hiring feedback');
assert.equal(vm.runInNewContext(code.slice(0,code.indexOf('let staffDirectoryFilter'))+"\nstaffLabel('Главный тренер','silver')",{...context}),'Главный тренер · GREEN');
assert.equal(vm.runInNewContext(code.slice(0,code.indexOf('let staffDirectoryFilter'))+"\nstaffLabel('Скаут академии','scout')",{...context}),'Скаут академии');
for(const [id,grade] of [['basic','RED'],['pro','GREEN'],['elite','GOLD'],['platinum','PLATINUM']])assert.equal(vm.runInNewContext(code.slice(0,code.indexOf('let staffDirectoryFilter'))+'\nstaffGrade('+JSON.stringify(id)+')',{...context,staffDirectoryFilter:undefined}),grade);
console.log('PASS unified personnel roles and grades with compatible storage IDs');
const manager=node('article','president-card');world.store.clubManager={tier:'platinum',profile:{name:'Нанятый менеджер'}};
root.cards=[manager];context.buildStaffDirectory(root);root.children[2].children[0].click();
const managerTile=root.children[3].children.find(x=>x.attributes['aria-label'].startsWith('Менеджер · '));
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
cols=4;resize([{contentRect:{width:1120,height:500}}]);
const directory=root.children[3],lookup=role=>directory.children.find(e=>e.dataset.staffRole===role);
const expand=(role)=>{const card=lookup(role);assert.ok(card,role);card.click();return opened.at(-1);};
const walk=n=>[n,...n.children.flatMap(walk)],byClass=(n,c)=>walk(n).filter(x=>x.classList.contains(c));
assert.equal(directory.children.length,10);
for(const [i,role] of roleOrder.entries()){
 const tile=lookup(role);
 assert.equal(tile.dataset.development,'true');
 assert.equal(tile.attributes['aria-haspopup'],'dialog');
 const expected=i===9?'Максимум':i===1?'37 / 100 XP':'0 / 90 XP';
 assert.equal(byClass(tile,'kf-staff-xp')[0].textContent,expected);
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
  assert.equal(persons[0].children[0].children[0].textContent,'Скаут 1');
  assert.equal(persons[1].children[0].children[0].textContent,'Скаут 2');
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
const rosterWorld={
 mine:'roster',store:{profession:'president',president:true,coaches:{keeper:{}},leadership:{people:[{role:'manager',acting:true}]}},
 academy:{staff:{green:true,scout:false}},development:{staff:['surgeon']},scoutNetwork:{slots:{staff:2}}
};
const rosterCtx={world:rosterWorld,node,button,tileIcon:name=>node('span','icon',name),scoutCapacity:()=>rosterWorld.scoutNetwork.slots};
vm.runInNewContext(rolesSource+dashSource+skillsSource+kfCoachKeys+'\nthis.dash=dashboardStaffEntries;this.skillRows=specialtySkillRows;this.meter=staffMeter;',rosterCtx);
const roster=()=>JSON.parse(JSON.stringify(rosterCtx.dash(rosterWorld.development)));
assert.deepEqual(roster().map(x=>x.role),['president','coach-keeper','academy-coach','scout','scout','surgeon']);
assert.ok(roster().every(x=>x.data===null)); // Old API reveals occupation, not fake stats.
assert.deepEqual(roster().filter(x=>x.role==='scout').map(x=>x.label),['Скаут №1','Скаут №2']);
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
