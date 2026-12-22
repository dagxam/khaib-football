'use strict';
// Run the same pure layout calculations used by the online client, without a network or a save.
const assert=require('node:assert/strict');
const source=require('node:fs').readFileSync('public/assets/online.js','utf8');
function section(first,last){
 const start=source.indexOf(first),end=source.indexOf(last,start+1);
 assert.ok(start>=0&&end>start,'Missing UI section '+first);
 return source.slice(start,end);
}
const {formations,positions,slots,capacity,marketPage,staffLayout,ratingTier}=Function(
 section('const CLUB_FORMATIONS=','function rosterGroup(')+
 section('function tacticRosterPage(','function tacticBenchCapacity(')+
 section('function marketPageCapacity(','function transferPanel(')+
 section('function staffGalleryLayout(','function staffGalleryProfile(')+
 section('function ratingTier(','function quality(')+
 'return {formations:Object.keys(CLUB_FORMATIONS),positions:clubTacticPositions,slots:clubTacticSlots,capacity:marketPageCapacity,marketPage,staffLayout:staffGalleryLayout,ratingTier}'
)();
for(const name of formations){
 const players=positions(name);
 assert.equal(players.length,11);
 assert.deepEqual(players.map(p=>p.role),slots(name),name+' keeps its tactical order');
 for(const p of players){
  assert.ok(p.x>=p.width/2&&p.x+p.width/2<=100&&p.y>0&&p.y<100);
  for(const other of players.filter(o=>o!==p&&o.y===p.y)){
   assert.ok(Math.abs(other.x-p.x)>=(p.width+other.width)/2,name+' overlapping shirts');
  }
 }
}
assert.deepEqual([0,39,40,64,65,84,85,100].map(ratingTier),['red','red','green','green','silver','silver','gold','gold']);
assert.equal(staffLayout(1200,600,1).cols,1);
const rows=Array.from({length:117},(_,i)=>i);
for(const [width,height] of [[320,90],[360,380],[750,250],[1150,400],[1760,780]]){
 for(const list of [true,false]){
  const size=capacity(width,height,list);
  assert.ok(size>=1&&size<=24);
  const grid={clientWidth:width,closest:()=>({getBoundingClientRect:()=>({bottom:height+20}),scrollTop:0}),getBoundingClientRect:()=>({top:0}),classList:{contains:()=>list},dataset:{}};
  const seen=[];
  for(let page=0;page<Math.ceil(rows.length/size);page++)seen.push(...marketPage(rows,{page},grid).rows);
  assert.deepEqual(seen,rows,'All transfer candidates remain reachable');
  const state={page:1};
  grid.dataset.pageSize='12';
  assert.ok(marketPage(rows,state,grid).rows.includes(12),'Keep first visible candidate on resize');
 }
}
assert.ok(!section('function fitDashboardPanel(','const homeStaffOffset=').includes('style.zoom'));
console.log('PASS tactical spacing, squad order, rating bands, staff sizing and responsive transfer pagination');
