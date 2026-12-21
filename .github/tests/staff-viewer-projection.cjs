'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const code=fs.readFileSync('public/assets/online.js','utf8'),section=(a,b)=>code.slice(code.indexOf(a),code.indexOf(b,code.indexOf(a)+a.length));
const photo='data:image/png;base64,AAAA',oldPhoto='data:image/webp;base64,DDDD';
const world={mine:'own-club',clubs:[{id:'own-club',managerAvatar:oldPhoto}],manager:{profileAvatar:photo},profileSpecialty:'manager',store:{profession:'manager',employment:{job:null}}};
const fixture={human:true,self:true,source:'career',level:4,xp:51,xpNext:100,totalXP:351,maxLevel:null,identity:{name:'Игровое имя',country:'RU',surname:'Сотрудник',birthplace:'Сохранённый город',age:44,avatar:'manager-16'},attributes:[{key:'negotiation',label:'Переговоры',value:79,max:100}]};
const data=profile=>({hired:true,active:true,attributes:[{key:'legacy'}],level:1,profile,effects:[{label:'Действующий эффект'}],work:'Действующая работа'});
const calls=[],ctx={session:'s1',authenticated:true,world,headerProfile:null,profileLoading:false,staffViewerProfile:null,staffViewerRequest:null,
 staffLeaderRole:{'club-manager':'manager','coach-main':'coach',president:'president'},staffRosterCountry:v=>v==='RU'?v:'',staffRosterViewerScope:()=>ctx.session==='guest'?'':'scope',staffRosterViewerRole:()=>world.store.profession,fetch:()=>new Promise(resolve=>calls.push(resolve))};
vm.runInNewContext(section('function staffSafeIdentity(','function staffProgressText(')+section('function loadViewerCareerProfile(','function careerProfileHeader(')+section('function readWorldSync(','function hasLiveCalendarWork(')+'\nthis.view=staffDisplayProfile;this.fetchProfile=loadViewerCareerProfile;this.sync=readWorldSync;',ctx);
let p=ctx.view('club-manager',data(fixture));
assert.equal(p.viewerAvatar,photo);assert.equal(p.identity.age,44);assert.equal(p.identity.birthplace,'Сохранённый город');assert.equal(p.level,4);assert.equal(p.attributes[0].key,'negotiation');assert.equal(p.effects[0].label,'Действующий эффект');
world.manager.profileAvatar='https://invalid.example/photo';assert.equal(ctx.view('club-manager',data(fixture)).viewerAvatar,oldPhoto);world.store.employment.job={role:'manager'};assert.equal(ctx.view('club-manager',data(fixture)).viewerAvatar,null);world.manager.profileAvatar=photo;
for(const [role,profile] of [['coach-main',{...fixture,self:false}],['coach-main',fixture],['club-manager',{...fixture,self:false}]]){
 p=ctx.view(role,data(profile));assert.equal(p.self,false);assert.equal(p.viewerAvatar,null);assert.equal(p.identity.birthplace,null);assert.equal(p.identity.avatar,'manager-16');
}
p=ctx.view('club-manager',data({...fixture,human:false,self:false,identity:{country:'RU',age:54,birthplace:'Город NPC',avatar:'https://invalid.example/npc'}}));assert.equal(p.viewerAvatar,null);assert.equal(p.identity.avatar,null);assert.equal(p.identity.birthplace,'Город NPC');
world.store.employment.job=null;for(const flag of [false,true]){ctx.authenticated=flag;ctx.session='guest';assert.equal(ctx.view('club-manager',data(fixture)).viewerAvatar,null);}ctx.session='s1';
(async()=>{
 const first=ctx.fetchProfile();assert.equal(ctx.fetchProfile(),first);ctx.sync({viewSession:'s2'});assert.equal(ctx.headerProfile,null);
 const next=ctx.fetchProfile();calls[1]({json:async()=>({user:{career:{manager:{name:'Новый'}}}})});await next;
 calls[0]({json:async()=>({user:{career:{manager:{name:'Старый'}}}})});assert.equal(await first,null);assert.equal(ctx.headerProfile.name,'Новый');
 ctx.sync({viewSession:'guest'});assert.equal(ctx.headerProfile,null);assert.equal(await ctx.fetchProfile(),null);assert.equal(calls.length,2);
 console.log('PASS authorized career projection, individual vs legacy/shared roles, safe current-owner portrait and rejection of stale session identity');
})().catch(error=>{console.error(error);process.exitCode=1;});
