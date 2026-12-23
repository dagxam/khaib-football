'use strict';
const assert=require('node:assert/strict');
const src=require('node:fs').readFileSync('public/assets/online.js','utf8');
const section=(a,b)=>{const i=src.indexOf(a),j=src.indexOf(b,i);assert.ok(i>=0&&j>i);return src.slice(i,j);};
const controls=new Function('world','event','youth','act','fixtureAction',`
 let fixtureLaunchPending=false;
 const navigateClub=()=>{},available=true,ready=false,m=event.matches[0];
 ${section('function matchStyle(','function dashboardNext(')}
 ${section('const play=fixtureAction(','actions.append(play,quick)')}
 return {play,quick};
`);
const commentary=new Function('club','score',section('function matchCommentary(','function sharedLiveBoard(')+';return matchCommentary;')(id=>({name:id}),()=> '0 ∶ 0');
(async()=>{
 const world={development:{tactics:{style:'attack'},youthTactics:{style:'defense'}},academy:{tactics:{style:'balanced'}}};
 for(const [team,style] of [['main','attack'],['youth','defense'],['academy','balanced']]){
  const event={id:team,academy:team==='academy',matches:[{humans:['a']}]};
  const calls=[],button=(label,icon,click)=>({label,click,dataset:{}});
  const {play,quick}=controls(world,event,team==='youth',async(...args)=>{calls.push(args);return true;},button);
  assert.equal(play.label,'Играть');assert.equal(quick.label,'Рассчитать');
  assert.ok(!play.disabled&&!quick.disabled);
  await Promise.all([play.click(),quick.click()]);await quick.click();
  assert.deepEqual(calls,['normal','quick'].map(mode=>['ready',{event:team,style,mode}]));
  event.matches[0].humans.push('b');
  assert.ok(controls(world,event,false,()=>{},button).quick.disabled);
 }
 const data={shots:[{minute:3,side:'home',outcome:'save',player:'A'},{minute:30,outcome:'miss',player:'B'}],
  injuries:[{minute:4,club:'a',player:'A'}]};
 const feed=commentary({home:'a',away:'b'},data,5,{phase:'first'});
 assert.ok(feed.some(x=>x.title.includes('Сейв'))&&feed.some(x=>x.title.includes('Травма'))&&feed.every(x=>x.minute<=5));
 console.log('PASS main, youth, academy actions, double click, PvP restriction and visible events');
})().catch(err=>{console.error(err);process.exitCode=1;});
