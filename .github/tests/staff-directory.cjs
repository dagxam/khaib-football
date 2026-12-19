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
const context={world,node,button,ResizeObserver:class {constructor(cb){resize=cb;}observe(grid){grid.isConnected=true;}disconnect(){}},getComputedStyle:()=>({getPropertyValue:()=>cols}),medics:{masseur:['Массажист'],therapist:['Терапевт'],surgeon:['Хирург']},staffTierLabels:{red:'Red',green:'Green',gold:'Gold'},tileIcon:name=>node('span','icon',name),scoutHiredCount:id=>world.scoutNetwork.hiredCounts[id]||0,navigateClub:id=>opened.push(id),staffDetails:(title,card)=>opened.push([title,card]),shopGroup:''};
vm.runInNewContext(code+'\nthis.buildStaffDirectory=staffDirectory;',context);
const coach=node('article','coach-staff-card');coach.selectors={'h3':node('h3','','Тренер U19')};
const psychology=node('article','manager-card');psychology.selectors={'h3':node('h3','','Психологи')};
const academy=(key)=>{const x=node('button','kf-ac-hire '+key);x.title='Академия';x.selectors={span:node('span','',key==='scout'?'Скаут академии':'Тренер академии')};x.onclick=()=>opened.push('hire-'+key);return x;};
const root=node('section');root.cards=[coach,psychology,academy('scout'),academy('red'),academy('green'),academy('gold')];
context.buildStaffDirectory(root);
const [heading,summary,filters,grid]=root.children;
assert.match(heading.children[0].children[2].textContent,/6 из 8/);
assert.equal(grid.children.length,8);
assert.ok(grid.children.slice(0,6).every(x=>x.dataset.employment==='hired'));
const named=grid.children.find(x=>x.attributes['aria-label'].includes('Али Тестов'));assert.ok(named);named.click();assert.equal(opened[0][0],'Тренер U19 · GOLD');
const hiredAcademy=grid.children.find(x=>x.attributes['aria-label'].includes('Скаут академии'));hiredAcademy.click();assert.equal(opened[1][0],'Скаут академии');
const medic=grid.children.find(x=>x.attributes['aria-label'].includes('Терапевт'));medic.click();assert.equal(opened[2],'medical');
const scout=grid.children.find(x=>x.attributes['aria-label'].startsWith('Скаут · '));assert.match(scout.attributes['aria-label'],/2/);scout.click();assert.equal(opened[3],'scouts');
filters.children[1].click();assert.equal(grid.children.length,6);assert.ok(grid.children.every(x=>x.dataset.employment==='hired'));
filters.children[2].click();assert.equal(grid.children.length,2);assert.ok(grid.children.every(x=>x.dataset.employment==='vacant'));
world.academy.staff={};world.store.coaches={};world.store.psychologists={};world.development.staff=[];world.scoutNetwork.hiredCounts={};context.buildStaffDirectory(root);
assert.equal(root.children[3].children.length,8); // retained vacant filter and no exception on empty staffing
root.children[2].children[1].click();assert.match(root.children[3].children[0].textContent,/Пока нет/);
console.log('PASS personnel directory: purchases, academy, medical, scouts, filters and actions');

const paged=root.children[3],pager=root.children[4];root.children[2].children[0].click();
const vacantAcademy=paged.children.find(x=>x.attributes['aria-label'].startsWith('Тренер академии · '));vacantAcademy.click();assert.equal(opened[4],'hire-green');
const sameFilter=root.children[2].children[0];sameFilter.click();assert.equal(root.children[2].children[0],sameFilter);
resize([{contentRect:{width:300,height:174}}]);
assert.equal(paged.children.length,4);assert.equal(pager.children[1].textContent,'1 / 2');
pager.children[2].click();assert.equal(pager.children[1].textContent,'2 / 2');
assert.equal(paged.children.length,4);assert.ok(pager.children[2].disabled);assert.ok(pager.children[0].focused);
resize([{contentRect:{width:300,height:80}}]);
assert.equal(pager.children[1].textContent,'3 / 4');
root.cards.find(x=>x.classList.contains('green')).disabled=true;
context.buildStaffDirectory(root);
assert.equal(root.children[4].children[1].textContent,'3 / 4'); // preserves active page after a world-state refresh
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
assert.ok(source.includes("if(shopGroup==='staff'){if(world.academy)academyStaff(grid,world.academy,true,true);scoutShop(grid);}"));
console.log('PASS academy and scouts available in the consolidated shop without legacy tabs');
