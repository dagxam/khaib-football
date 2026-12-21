'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('public/assets/online.js','utf8');
const read=(a,b)=>{const i=source.indexOf(a),j=source.indexOf(b,i);assert.ok(i>=0&&j>i,a);return source.slice(i,j);};
class Element{
 constructor(tag,cls='',text=''){this.tag=tag;this.className=cls;this.textContent=String(text);this.children=[];this.dataset={};this.attributes={};this.css={};this.handlers={};this.style={setProperty:(k,v)=>this.css[k]=v};this.classList={add:(...c)=>this.className+=' '+c.join(' ')};}
 append(...nodes){this.children.push(...nodes);} replaceChildren(...nodes){this.children=[...nodes];}
 setAttribute(k,v){this.attributes[k]=String(v);} addEventListener(type,fn){this.handlers[type]=fn;}
 querySelector(){return null;}
 get valueAsNumber(){return Number(this.value);}
 click(){return !this.disabled&&this.onclick?.();}
}
const node=(...a)=>new Element(...a),button=(label,fn)=>{const e=node('button','button',label);e.onclick=fn;return e;};
const walk=n=>[n,...n.children.flatMap(walk)],has=(n,c)=>n.className.split(' ').includes(c),find=(n,c)=>walk(n).find(e=>has(e,c)),txt=n=>[n.textContent,...n.children.map(txt)].filter(Boolean).join(' ');
const mark=(el,slug)=>{assert.ok(el,slug);assert.equal(el.css['--store-icon'],'url("/assets/icons/'+slug+'.svg")');assert.equal(el.attributes['aria-hidden'],'true');};
const pricesById={'logo-service':300,'club-name-service':150,'manager-avatar-service':200,'manager-initials-service':100,'kit-classic':150,'kit-bundle':260};
const offersByType={'logo-service':'logo','club-name-service':'rename','manager-avatar-service':'avatar','manager-initials-service':'initials','kit-classic':'kit','kit-bundle':'bundle'};
const iconsById={'logo-service':'shield-halved','club-name-service':'pen-to-square','manager-avatar-service':'image-portrait','manager-initials-service':'signature','kit-classic':'shirt','kit-bundle':'boxes-stacked'};
const courses={session:'people-group',attack:'futbol',defense:'shield-halved',dribbling:'shuffle',passing:'arrows-turn-right',pace:'gauge-high',stamina:'heart-pulse',keeping:'hands'};
const stadiums={5000:'flag',7000:'building-columns',10000:'building',20000:'trophy',50000:'ranking-star',70000:'crown'};
const packages=[{id:'one',kc:500,rub:100},{id:'two',kc:1000,rub:180},{id:'three',kc:2000,rub:320}];
let dialog,actions=[],shopService;
const catalog=Object.keys(courses).map((skill,i)=>({id:(i?'player':'team')+'-'+skill,scope:i?'player':'team',skill,price:200+i}));
const data={catalog,inventory:{'player-keeping':100}};
const world={mine:'test',manager:{wallet:2000},economy:{packages,salaryPerKC:5},stadium:{capacity:5000,canBuy:true,catalog:Object.keys(stadiums).map((n,i)=>({capacity:Number(n),price:i*2000}))},store:{wallet:5000,president:true,canTopUp:true,inventory:{logos:2,services:{kit:1}},leadership:{people:[]},shop:Object.entries(offersByType).map(([id,type])=>({id,type,name:id,description:'Описание',price:pricesById[id],stock:type==='avatar'?0:null}))}};
const content=node('main'),money=n=>n.toLocaleString('ru-RU')+' KC';
const ctx={content,world,node,button,boardSelection:null,boardSelectionNotice(){},authenticated:true,embedded:false,params:{get(){return null}},payStatus:{enabled:true,mode:'test',orders:[{target:'club',status:'credited',amount:500,rub:100,mode:'test'}]},payError:'',payBusy:false,returnOrder:null,paymentLabels:{credited:'Зачислено'},paymentLoad(){throw Error('Unexpected network');},managerPortrait:()=>node('span'),storeField:()=>node('input'),serviceUses:()=>0,
 clubMoneyLabel:()=>'Бюджет клуба',clubMoneyText:()=>money(world.store.wallet),stadiumNumber:n=>n.toLocaleString('ru-RU'),marketMoney:money,clubCanAfford:n=>n<=world.store.wallet,
 careerRole:()=>'president',coachBudgetHidden:()=>false,clubRequestLimit:()=>world.store.wallet,clubStyleLabels:{logo:'Изменить эмблему',rename:'Переименовать',kit:'Настроить форму'},
 kitUses:inv=>inv.services?.kit||0,trainingData:()=>data,trainingDesign:{},skillNames:{attack:'Атака',defense:'Защита',dribbling:'Дриблинг',passing:'Пас',pace:'Скорость',stamina:'Выносливость',keeping:'Вратари'},
 storeDialog(title,build,submit,options){const body=node('form');build(body);dialog={title,body,submit,options};},
 purchaseQuantity(f,unit,max){assert.ok(max>0&&unit>0);return ()=>1;},act(action,body){actions.push({action,body});return Promise.resolve(true);},
 applyStoreService(id){shopService=id;},canUseClubStyle:()=>false,$:()=>null,
 buyKC(quote,target){actions.push({action:'mock-payment',quote,target});},checkPayment(){throw Error('No network');}
};
const code=read('function staffGrade(','function staffGalleryLayout(')+read('const shopTypes=','function entryForm(')+
 read('const STADIUM_DESIGNS=','function stadiumOccupancy(')+read('const shopVenues=','function suspensionText(')+
 read('const shopCourses=','function careerTraining(')+read('let kcChoice=','function checkPendingKC(')+
 read('function personalFunding(','const skillNames=');
vm.runInNewContext(code+'\nfunction render(){content.replaceChildren();shop();}this.renderPersonal=personalShop;render();',ctx);
const nav=(id)=>{const el=walk(content).find(n=>n.dataset.shopTab===id);assert.ok(el,id);el.click();const pressed=walk(content).find(n=>n.dataset.shopTab===id);assert.equal(pressed.attributes['aria-pressed'],'true');};
const product=(id)=>{const el=walk(content).find(n=>n.dataset.shopProduct===id);assert.ok(el,id);mark(find(el,'kf-shop-mark'),iconsById[id]);assert.equal(find(el,'store-price').textContent,money(pricesById[id]));return el;};
const action=(el,label)=>walk(el).find(n=>n.tag==='button'&&n.textContent===label);
const allSlugs=new Set(fs.readFileSync('.github/workflows/deploy.yml','utf8').match(/for icon in (.+?); do/)[1].split(/\s+/));
for(const icon of [...Object.values(iconsById),...Object.values(courses),...Object.values(stadiums),'wallet','coins','credit-card','receipt','chevron-down','wand-magic-sparkles','people-group','kit-medical','dumbbell','landmark'])assert.ok(allSlugs.has(icon),icon+' missing from packaged Font Awesome assets');
for(const id of Object.keys(offersByType).slice(0,4))product(id);
assert.equal(action(product('manager-avatar-service'),'Нет в наличии').disabled,true);
action(product('logo-service'),'Изменить эмблему · 2').click();assert.equal(shopService,'logo');
action(product('logo-service'),'Купить').click();assert.equal(dialog.title,'logo-service');
(async()=>{
 await dialog.submit();assert.deepEqual(JSON.parse(JSON.stringify(actions.pop())),{action:'purchase',body:{product:'logo-service',expectedPrice:300,quantity:1}});
 nav('kits');action(product('kit-classic'),'Настроить форму · 1').click();assert.equal(shopService,'kit');product('kit-bundle');
 assert.equal(walk(content).filter(n=>n.dataset.shopProduct).length,2);
 nav('training');const lessons=walk(content).filter(e=>e.dataset.shopCourse);assert.equal(lessons.length,8);
 for(const course of catalog){const row=lessons.find(x=>x.dataset.shopCourse===course.id);mark(find(row,'kf-shop-mark'),courses[course.skill]);assert.equal(find(row,'store-price').textContent,money(course.price));}
 assert.equal(action(lessons.at(-1),'Купить').disabled,true);action(lessons[0],'Купить').click();assert.equal(dialog.title,'Покупка занятия');
 await dialog.submit();assert.deepEqual(JSON.parse(JSON.stringify(actions.pop())),{action:'train',body:{mode:'buy',scope:'team',skill:'session',expectedPrice:200,quantity:1}});
 nav('stadiums');const grounds=walk(content).filter(e=>has(e,'stadium-tier'));assert.equal(grounds.length,6);
 for(let i=0;i<grounds.length;i++)mark(find(grounds[i],'kf-shop-mark'),Object.values(stadiums)[i]);
 assert.equal(find(grounds[0],'stadium-tier-status').textContent,'Текущий стадион');
 assert.equal(action(grounds.at(-1),'Не хватает KC').disabled,true);action(grounds[1],'Купить').click();assert.equal(dialog.title,'Покупка стадиона');
 await dialog.submit();assert.deepEqual(JSON.parse(JSON.stringify(actions.pop())),{action:'stadium-buy',body:{capacity:7000,price:2000}});
 mark(find(find(content,'store-wallet-compact'),'kf-shop-mark'),'wallet');mark(find(find(content,'store-topup'),'kf-shop-mark'),'coins');mark(find(find(content,'kc-purchase-row'),'kf-shop-mark'),'receipt');
 const presets=walk(content).filter(e=>has(e,'kc-preset'));assert.equal(presets.length,3);mark(find(presets[1],'kf-shop-mark'),'coins');
 presets[1].click();assert.equal(presets[1].attributes['aria-pressed'],'true');assert.equal(find(content,'kc-due').textContent,'180 ₽');
 find(content,'kc-next').click();assert.equal(actions.pop().target,'club');
 ctx.payStatus.enabled=false;nav('kits');assert.equal(find(content,'kc-next').disabled,true);ctx.payStatus.enabled=true;
 world.mine=null;const personal=node('main');ctx.renderPersonal(personal);
 const personalCards=walk(personal).filter(e=>has(e,'kf-personal-product'));assert.equal(personalCards.length,2);
 mark(find(personalCards[0],'kf-shop-mark'),'image-portrait');mark(find(personalCards[1],'kf-shop-mark'),'signature');
 assert.match(txt(personalCards[1]),/500 ед\./);assert.match(find(personal,'kc-receive').textContent,/2\s500 личных ед\./);
 console.log('PASS decorated services, kit and personal products, all courses and venues, KC selection, amounts, disabled states and purchase payloads');
})().catch(err=>{console.error(err);process.exitCode=1;});
