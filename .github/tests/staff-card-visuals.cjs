'use strict';
// Render the real Personnel shop, academy/scout and doctor offers and the clinic. No accounts or purchases.
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('public/assets/online.js','utf8');
const slice=(from,to)=>{const a=source.indexOf(from),b=source.indexOf(to,a);assert.ok(a>=0&&b>a,from);return source.slice(a,b);};
class Element{
 constructor(tag,cls='',text=''){this.tag=tag;this.className=cls;this.textContent=String(text);this.children=[];this.dataset={};this.attrs={};this.css={};this.style={setProperty:(k,v)=>this.css[k]=v};this.classList={add:(...c)=>this.className+=' '+c.join(' ')};}
 append(...nodes){this.children.push(...nodes);} replaceChildren(...nodes){this.children=[...nodes];}
 setAttribute(k,v){this.attrs[k]=v;} querySelector(){return null;} click(){return !this.disabled&&this.onclick?.();}
}
const node=(...args)=>new Element(...args),button=(label,fn)=>{const b=node('button','button',label);b.onclick=fn;return b;},walk=e=>[e,...e.children.flatMap(walk)],byClass=(e,c)=>walk(e).find(n=>n.className.split(' ').includes(c));
const types={'club-manager':'club-manager-red','coach-main':'coach-main-standard','coach-reserve':'coach-reserve-standard','coach-youth':'coach-youth-standard','coach-keeper':'coach-keeper-standard',psychologist:'psychologist-standard'};
const roles={'club-manager':'user-tie','coach-main':'clipboard-list','coach-reserve':'people-group','coach-youth':'person-running','coach-keeper':'hand',psychologist:'brain','academy-coach':'user-graduate','academy-scout':'magnifying-glass',scout:'binoculars',surgeon:'truck-medical'};
const shop=Object.entries(types).map(([type,id],n)=>({type,id,name:'Test product',price:321+n,tier:'green',description:'Специалист клуба'}));
const elite={id:'elite',hire:755,minDays:2,maxDays:4,fee:90};
const content=node('main'),world={mine:'test',store:{shop:[...shop,{...shop[1],id:'coach-main-gold'}],president:true,wallet:5000,inventory:{}},academy:{canHire:true,prices:{green:555,scout:355},staff:{scout:true}},scoutNetwork:{tiers:[elite]},development:{staff:[]},economy:{surgeon:735}};
const events=[];let medSubmit;
const ctx={node,button,content,world,authenticated:false,boardSelection:null,boardSelectionNotice(){},careerRole:()=>'president',coachBudgetHidden:()=>false,clubCanAfford:n=>n<=world.store.wallet,clubMoneyLabel:()=>'Бюджет',clubMoneyText:()=>'5000 КС',marketMoney:n=>n+' КС',scoutHiredCount:()=>1,scoutDuration:()=>'2–4 игр. дн.',scoutFareRange:()=>'90 КС',scoutHireDialog:t=>events.push(t.id),staffHire:p=>events.push(p.id),dismissStaffButton:()=>node('span'),storeDialog:(title,build,submit)=>{events.push(title);build(node('form'));medSubmit=submit;},act:(action,data)=>events.push([action,data]),navigateClub:id=>events.push(id)};
const ui=slice('function staffGrade(','function staffGalleryLayout(')+slice('const shopTypes=','function entryForm(')+slice('function academyStaffOffers(','function academyPlayerEntry(')+slice('function scoutShop(','function personalFunding(')+slice('function shop(){','const skillNames=')+slice('function doctorShop(','function medicalPanel(');
vm.runInNewContext(ui+'\nfunction render(){content.replaceChildren();shop();}this.redrawShop=render;this.viewClinic=medicalStaffCards;render();',ctx);
const select=id=>{const b=walk(content).find(n=>n.tag==='button'&&n.dataset.shopTab===id);assert.ok(b,id);b.click();};
select('staff');
const cards=walk(content).filter(n=>n.tag==='article'&&n.dataset.staffRole),catalog=new Map(cards.map(c=>[c.dataset.staffRole,c]));
assert.equal(cards.length,10);assert.equal(catalog.size,10);assert.equal(catalog.get('scout').dataset.staffSection,'scouting');
const action=c=>walk(c).find(n=>n.tag==='button');
for(const p of shop)assert.equal(byClass(catalog.get(p.type),'store-price').textContent,p.price.toLocaleString('ru-RU')+' KC');
assert.equal(byClass(catalog.get('academy-coach'),'store-price').textContent,'555 КС');
assert.equal(byClass(catalog.get('scout'),'store-price').textContent,'755 КС');assert.equal(action(catalog.get('academy-scout')).disabled,true);
assert.equal(byClass(catalog.get('scout'),'kf-personnel-grade'),undefined);
action(catalog.get('coach-main')).click();action(catalog.get('scout')).click();assert.deepEqual(events,['coach-main-standard','elite']);
assert.ok(!walk(content).some(n=>n.dataset.shopTab==='medics'));
const entry=catalog.get('surgeon');assert.equal(entry.dataset.staffSection,'doctor');
assert.equal(byClass(entry,'store-price').textContent,'735 КС');assert.equal(action(entry).textContent,'Нанять');
action(entry).click();assert.equal(events.at(-1),'Найм врача');medSubmit();
assert.deepEqual(JSON.parse(JSON.stringify(events.at(-1))),['medical',{mode:'hire',staff:'surgeon',expectedPrice:735}]);
for(const before of [['masseur'],['therapist'],['surgeon'],['masseur','therapist','surgeon']]){
 world.development.staff=before;ctx.redrawShop();select('staff');
 const doctor=walk(content).find(n=>n.dataset.staffRole==='surgeon');assert.equal(action(doctor).disabled,true);
 assert.equal(action(doctor).textContent,'В штате');
 assert.match(byClass(doctor,'store-description').textContent,/восстановление основы и U19 · 2–3/);
 const clinic=ctx.viewClinic();assert.equal(clinic.dataset.hired,'true');assert.equal(action(clinic).textContent,'Подробнее');
}
world.development.staff=[];const vacant=ctx.viewClinic();assert.equal(vacant.dataset.hired,'false');action(vacant).click();assert.equal(events.at(-1),'shop');
const priorEvent=events.at(-1);world.mine=null;world.development=null;ctx.redrawShop();select('staff');
const browsing=walk(content).find(n=>n.dataset.staffRole==='surgeon');assert.ok(browsing);
assert.equal(byClass(browsing,'store-price').textContent,'735 КС');assert.equal(action(browsing).disabled,true);
action(browsing).click();assert.equal(events.at(-1),priorEvent);
const deploy=fs.readFileSync('.github/workflows/deploy.yml','utf8'),pack=new Set(deploy.match(/for icon in (.+?); do/)[1].split(/\s+/));
for(const [role,id] of Object.entries(roles)){const c=catalog.get(role),icon=byClass(c,'kf-role-icon');assert.ok(icon,role);assert.equal(icon.css['--store-icon'],'url("/assets/icons/'+id+'.svg")');assert.equal(icon.attrs['aria-hidden'],'true');assert.ok(pack.has(id),id+' missing from the self-hosted Font Awesome set');}
assert.equal(new Set(Object.values(roles)).size,catalog.size);
console.log('PASS 10 distinct packaged role icons, single doctor in Personnel, all legacy coverage and clinic link');

// Legacy saved staff profiles may not contain the optional portrait selected by today's candidates.
const withProfile=slice('function staffProfileCard(','function purchaseQuantity(');
ctx.entryAvatar=id=>{assert.match(id,/^manager-(?:[1-9]|1[0-6])$/);return node('canvas','',id);};
const old=vm.runInNewContext(withProfile+'\nstaffProfileCard({name:"Воспитанник",tier:"green",age:39,nationality:"Россия"},"coach-youth")',ctx);
assert.equal(byClass(old,'staff-candidate-avatar').children[0].textContent,'manager-1');assert.equal(old.dataset.staffRole,'coach-youth');
console.log('PASS profile without a valid portrait still opens the club Personnel window');

world.mine='test';world.development={staff:['surgeon']};
world.store.staffDevelopment=Object.fromEntries(Object.keys(roles).map((role,i)=>[role,{
 hired:true,active:true,level:4,maxLevel:10,xp:20,xpNext:90,
 attributes:[{key:'job',label:'Навык сотрудника',value:87,max:100}],effects:[],work:'Опыт клуба',
 preview:{level:1,maxLevel:10,xp:0,xpNext:90,attributes:[{key:'job',label:'Стартовый навык '+role,value:44+i,max:100}],effects:[],work:'Работа после найма'}
}]));
const dialogs=[];
ctx.staffDetails=(title,body,options)=>dialogs.push({title,body,options});
ctx.redrawShop();select('staff');
const offers=walk(content).filter(n=>n.tag==='article'&&n.dataset.staffRole);
assert.equal(offers.length,10);
const actionCount=events.length;
for(const offer of offers){
 const role=offer.dataset.staffRole,dev=world.store.staffDevelopment[role],previewButton=byClass(offer,'kf-staff-inspect');
 assert.ok(previewButton,role);
 previewButton.click();
 assert.equal(dialogs.at(-1).options.preview,true);
 assert.equal(dialogs.at(-1).options.data,dev.preview);
 assert.equal(dialogs.at(-1).options.data.attributes[0].label,'Стартовый навык '+role);
 assert.equal(dialogs.at(-1).options.data.xp,0);
 assert.ok(offer.children.find(n=>n.className==='store-tile-footer').children.find(n=>n.tag==='button'),role);
}
assert.equal(events.length,actionCount);
const loneDoctor=ctx.viewClinic();assert.equal(loneDoctor.dataset.hired,'true');
byClass(loneDoctor,'kf-staff-inspect').click();
assert.equal(dialogs.at(-1).options.data,world.store.staffDevelopment.surgeon);
assert.equal(dialogs.at(-1).options.preview,false);
delete world.store.staffDevelopment;
ctx.redrawShop();select('staff');
assert.equal(byClass(content,'kf-staff-inspect'),undefined);
console.log('PASS accurate starter skill previews, independent hire buttons, clinic experience, and old-server fallback');
