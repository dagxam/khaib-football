'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('public/assets/online.js','utf8');
const clip=(first,last)=>{const a=source.indexOf(first),b=source.indexOf(last,a+1);assert.ok(a>=0&&b>a);return source.slice(a,b);};
const controls=clip('function careerTraining()','function openSharedPlayer(');
const header=clip('function updateClubHeader()',' const tools=node(\'div\',\'restored-header-tools\')');
assert.ok(header.includes("dashboardAction('Бизнес','stadium')"));
assert.ok(!header.includes("['Бизнес','landmark',"));
assert.ok(clip('function businessTabs(','function bankPanel(').includes("choices.push(['finance',financeTitle()])"));
const make=(tag,cls='',text='')=>({tag,cls,text,children:[],dataset:{},style:{setProperty(){}},attrs:{},append(...children){this.children.push(...children)},setAttribute(k,v){this.attrs[k]=v}});
const world={mine:'own',development:{},academy:{control:true,trained:3,players:[{id:'ac-1',age:12,rating:58}]},calendar:{day:4},academyEvent:{matches:[]}};
const content=make('div'),calls=[],opened=[],routes=[];
const ctx={node:make,content,world,trainingAcademy:true,dashboardYouth:false,
 button:(s,fn)=>Object.assign(make('button','button',s),{onclick:fn}),navigateClub:(...args)=>routes.push(args),
 tileIcon:()=>make('i'),quality:make,ratingTier:()=>'',playerName:p=>make('span','name',p.id),playerRole:()=> 'ЦП',
 academyEditStatus:()=>({allowed:true}),openAcademyPlayerMenu:(...args)=>opened.push(args),rosterViews(){},rosterPages(){},
 act:async(action,args)=>{calls.push({action,args});world.academy.trained=world.calendar.day;return true;}};
vm.runInNewContext(controls+'\nthis.run=careerTraining;this.check=academyTeamTrainingStatus;',ctx);
const find=(e,p)=>p(e)?e:e.children.map(c=>find(c,p)).find(Boolean);
(async()=>{
 ctx.run();
 const tab=find(content,e=>e.text==='Академия');assert.equal(tab.attrs['aria-pressed'],'true');tab.onclick();assert.deepEqual(routes,[['training',false,true]]);
 const tile=find(content,e=>e.cls.includes('free-team-training-tile'));assert.ok(!tile.disabled);
 await tile.onclick();assert.deepEqual(calls.map(c=>JSON.parse(JSON.stringify(c))),[{action:'academy',args:{op:'train',club:'own'}}]);assert.equal(tile.disabled,true);
 await tile.onclick();assert.equal(calls.length,1);
 const row=find(content,e=>e.dataset?.academyPlayer==='ac-1');row.onclick();assert.equal(opened[0][0],'ac-1');assert.equal(opened[0][1].trainingOnly,true);
 assert.equal(ctx.check(world.academy,'own',4,{}).allowed,false);
 assert.equal(ctx.check({...world.academy,trained:3,control:false,canHire:false},'own',4,{}).allowed,false);
 assert.equal(ctx.check({...world.academy,trained:3},'own',4,{matches:[{home:'own',live:{}}]}).allowed,false);
 assert.equal(ctx.check({...world.academy,trained:3},'own',4,{matches:[{home:'other',live:{}}]}).allowed,true);
 assert.match(source,/if\(trainingAcademy\)url.searchParams.set\('team','academy'\)/);
 console.log('PASS direct Business entry and separate Academy training: no senior action, one daily slot, actual academy player editor and permission/live restrictions');
})().catch(error=>{console.error(error);process.exitCode=1;});
