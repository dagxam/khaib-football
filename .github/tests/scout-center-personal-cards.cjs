'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('public/assets/online.js','utf8');
const code=source.slice(source.indexOf('function scoutCenterMembers('),source.indexOf('function scoutPanel(){'));
let data,inspected;
function node(tag,cls='',text=''){return {tag,cls,text,children:[],dataset:{},classList:{add(){ }},setAttribute(){},append(...children){this.children.push(...children);}};}
const text=e=>[e.text,...e.children.map(text)].join(' ');
const find=(e,cls)=>e.cls===cls?e:e.children.map(c=>find(c,cls)).find(Boolean);
const members=n=>Array.from({length:n},(_,i)=>({label:'Скаут №'+(i+1),hired:true,profile:{editMember:'basic:'+i,identity:{name:'Имя '+(i+1),country:i%2?'BR':'RU',age:30+i%20,avatar:'manager-'+(1+i%16)},level:i%10+1,xp:i%100,xpNext:100,attributes:[{label:'Поиск',value:i%100}]}}));
const sandbox={node,staffDevelopment:()=>data,staffRoleCard:(n,r)=>(n.dataset.staffRole=r,n),staffDisplayProfile:(r,m)=>m.profile||{identity:{},attributes:[]},staffRosterCountry:c=>c,staffPersonName:p=>p.name||'',entryAvatar:a=>node('canvas','portrait',a),staffRoleIcon:r=>node('i','icon',r),staffPersonInitials:n=>n[0],playerFlag:p=>node('span','flag',p.country),scoutCountry:c=>c,staffProgress:p=>node('span','xp',p.level+' '+p.xp+' XP'),staffInspect:(r,m)=>Object.assign(node('button','inspect'),{click(){inspected=m}}),scoutDuration:()=> 'сразу',scoutHiredCount:()=>1,canDismissStaff:()=>true,dismissStaffButton:()=>node('button','dismiss','Уволить')};
const render=vm.runInNewContext(code+'\nscoutCenterStaff',sandbox),tiers={tiers:[{id:'basic'}]};
for(const n of [5,100]){
 data={members:members(n)};const roster=render(tiers,{count:3},{staff:n,free:n});const cards=find(roster,'kf-scout-staff-grid').children;
 assert.equal(cards.length,n);assert.equal(find(roster,'kf-scout-single').children.filter(c=>c.cls==='dismiss').length,1);
 for(let i=0;i<n;i++){const c=cards[i],p=data.members[i].profile;assert.equal(c.dataset.scoutMember,p.editMember);assert.equal(find(c,'flag').text,p.identity.country);assert.ok(text(c).includes(p.identity.name)&&text(c).includes(p.identity.age+' лет')&&text(c).includes(p.xp+' XP')&&text(c).includes('Поиск '+p.attributes[0].value));assert.equal(find(c,'portrait').text,p.identity.avatar);find(c,'inspect').click();assert.equal(inspected,data.members[i]);assert.equal(find(c,'dismiss'),undefined);}
}
data=null;const legacy=render(tiers,{count:3},{staff:5,free:5}); const unknown=find(legacy,'kf-scout-staff-grid').children;assert.equal(unknown.length,5);assert.ok(unknown.every(c=>text(c).includes('Возраст не указан')&&!find(c,'xp')&&!find(c,'flag')));
assert.ok(!find(render(tiers,{count:3},{staff:0,free:0}),'kf-scout-staff-grid'));
console.log('PASS 5 and 100 independent scout cards, stable member identities, correct flags, age, XP, attributes, exact detail target, legacy and empty roster');
