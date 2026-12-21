'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs');
const source=fs.readFileSync('public/assets/online.js','utf8');
const snippet=source.slice(source.indexOf('function staffProgressText('),source.indexOf('function staffInspect('));
class Element{
 constructor(tag,cls='',text=''){this.tag=tag;this.className=cls;this.textContent=String(text);this.children=[];this.dataset={};this.style={};this.attributes={};}
 append(...items){this.children.push(...items);}
 setAttribute(key,value){this.attributes[key]=String(value);}
}
const node=(tag,cls='',txt='')=>new Element(tag,cls,txt);
const walk=n=>[n,...n.children.flatMap(walk)];
const find=(n,key)=>walk(n).find(e=>e.dataset.profileField===key);
const byClass=(n,name)=>walk(n).filter(e=>e.className.split(' ').includes(name));
const roles={'coach-main':{label:'Главный тренер'},surgeon:{label:'Врач'},scout:{label:'Скаут'}};
const make=(profileOverride={})=>({...raw,...profileOverride});
const raw={hired:true,active:true,level:3,xp:17,xpNext:40,attributes:[],identity:{},effects:[],work:'Работа специалиста'};
let adapted=0;
const api=Function('node','staffRoleCard','staffRoles','staffPersonName','staffRosterCountry','playerFlag','scoutCountry','entryAvatar','staffDisplayProfile',snippet+';return {staffProfileIdentityCard,staffDevelopmentPanel}')(
 node,(el,role)=>{el.dataset.staffRole=role;return el;},roles,info=>[info.name,info.surname].filter(Boolean).join(' '),s=>['RU','BR','OTHER'].includes(s)?s:'',p=>node('span','flag',p.country),c=>c==='BR'?'Бразилия':'Россия',id=>node('canvas','preset',id),(role,data)=>{adapted++;return {...data,attributes:data.displayAttributes||data.attributes};});
const profile=make({identity:{name:'Али',surname:'Проверочный',country:'BR',age:42,birthplace:'Рио-де-Жанейро',avatar:'manager-16'},totalXP:230});
const card=api.staffProfileIdentityCard(profile,'coach-main');
assert.equal(find(card,'name').textContent,'Али Проверочный');
assert.equal(find(card,'age').textContent,'42 лет');
assert.equal(find(card,'birthplace').textContent,'Рио-де-Жанейро');
assert.equal(byClass(find(card,'country'),'flag')[0].textContent,'BR');
assert.equal(byClass(find(card,'avatar'),'preset')[0].textContent,'manager-16');
const missing=api.staffProfileIdentityCard(make({identity:{country:'OTHER',avatar:'https://example.invalid/unsafe.jpg'}}),'surgeon');
assert.equal(find(missing,'name').textContent,'Имя не указано');
assert.equal(find(missing,'age').textContent,'Не указан');
assert.equal(find(missing,'country').textContent,'Не указано');
assert.equal(find(missing,'birthplace').textContent,'Не указано');
assert.equal(byClass(missing,'kf-staff-profile-placeholder').length,1);
assert.equal(walk(missing).some(e=>e.tag==='img'),false);
const dataPhoto='data:image/png;base64,AAAA';
const own=api.staffProfileIdentityCard(make({viewerAvatar:dataPhoto}),'surgeon');
assert.equal(walk(own).find(el=>el.tag==='img').src,dataPhoto);
for(const url of ['https://example.invalid/who.jpg','data:image/svg+xml;base64,AAA','javascript:alert(1)']){
 const wrong=api.staffProfileIdentityCard(make({viewerAvatar:url}),'scout');assert.equal(walk(wrong).some(e=>e.tag==='img'),false);
}
const six=Array.from({length:6},(_,i)=>({key:'canonical-'+i,label:'Канонический '+i,value:i===5?undefined:40+i,max:100}));
const human=api.staffDevelopmentPanel('coach-main',make({...profile,human:true,attributes:[{key:'old',label:'Старый'}],displayAttributes:six}));
assert.equal(adapted,1);assert.equal(find(human,'level').textContent,'Уровень 3');assert.equal(find(human,'progress').textContent,'17 / 40 XP');assert.equal(find(human,'totalXP').textContent,'Общий опыт · 230 XP');
assert.deepEqual(byClass(human,'kf-staff-attribute').map(r=>r.dataset.attribute),six.map(x=>x.key));
assert.equal(byClass(human,'kf-staff-attribute').at(-1).children[1].textContent,'—');
assert.equal(byClass(human,'kf-staff-effects').length,0);
const known=make({identity:{name:'Тестовый врач',country:'RU'},effects:[{label:'Лечение',text:'Бонус лечения'}],attributes:six.slice(0,5)});
const person=api.staffDevelopmentPanel('surgeon',known);
assert.equal(find(person,'name').textContent,'Тестовый врач');assert.equal(byClass(person,'kf-staff-effects').length,1);
const preview=api.staffDevelopmentPanel('surgeon',{...known,hired:false},true);
assert.equal(byClass(preview,'kf-staff-profile-card').length,0);assert.equal(adapted,2);
assert.equal(byClass(preview,'kf-staff-attribute').length,5);
console.log('PASS unified identity, real versus missing portrait and birth data, private viewer avatar, canonical skills, actual bonuses, vacancy preview');
