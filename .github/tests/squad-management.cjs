'use strict';
const a=require('node:assert/strict'),f=require('../../public/assets/app.js'),fs=require('node:fs');
let s=f.foundClub(f.loadDemo(null),{name:'Тест',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{icon:'eagle-custom',shape:'hex'});
const own=()=>f.worldClubs(s).find(c=>c.owner);
const p=f.getSquad(s,own()).find(p=>f.canMove(s,own(),p));
const count=f.getSquad(s,own()).length;
s=f.applyCareerAction(s,{type:'release-player',player:p.id});
a.equal(f.getSquad(s,own()).length,count-1);
a.ok(f.freeAgents(s).some(q=>q.id===p.id));
a.throws(()=>f.applyCareerAction(s,{type:'release-player',player:p.id}));
s=f.applyCareerAction(s,{type:'sign',player:p.id});
a.equal(f.getSquad(s,own()).length,count);
a.ok(!f.freeAgents(s).some(q=>q.id===p.id));
const item=f.marketV2(s).find(x=>f.rentalPrice(x.player,5)+f.priceV2(x.player)<=s.wallet.balance);
a.ok(item);
s=f.applyCareerAction(s,{type:'loan-in',from:item.club.id,player:item.player.id,term:5});
a.throws(()=>f.applyCareerAction(s,{type:'release-player',player:item.player.id}));
const before=s.wallet.balance;
s=f.applyCareerAction(s,{type:'buyout-player',player:item.player.id});
a.equal(s.wallet.balance,before-f.priceV2(item.player));
a.ok(!f.activeLoans(s).some(l=>l.player===item.player.id));
a.ok(f.getSquad(s,own()).some(q=>q.id===item.player.id));
a.throws(()=>f.applyCareerAction(s,{type:'buyout-player',player:item.player.id}));
a.deepEqual(f.loadDemo(s).sport,s.sport);
const h=fs.readFileSync('public/career.html','utf8');for(const id of ['squad-body','squad-player-actions','squad-player-placeholder','training-grid'])a.ok(h.includes('id="'+id+'"'));
console.log('PASS squad release, free agent re-sign, loan buyout and replay');

{
 let x=f.foundClub(f.loadDemo(null),{name:'Амплуа',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 const club=f.worldClubs(x).find(c=>c.owner),p=f.getSquad(x,club).find(p=>p.position==='ЗАЩ'&&p.skills.attack<p.potential);
 x=f.applyCareerAction(x,{type:'change-player-role-v1',player:p.id,slot:'ST'});
 const changed=f.getSquad(x,club).find(q=>q.id===p.id);a.equal(changed.position,'НАП');a.equal(f.naturalPosition(changed),'ST');a.deepEqual(changed.skills,p.skills);a.equal(changed.rating,f.playerRating(changed));a.equal(f.positionFactor(changed,'ST'),1);
 const course=f.skillTrainingOffer('player','attack');x=f.applyCareerAction(x,{type:'purchase-and-train-v2',scope:'player',skill:'attack',player:p.id,product:course.id});
 const trained=f.getSquad(x,club).find(q=>q.id===p.id);a.equal(trained.position,'НАП');a.equal(trained.skills.attack,p.skills.attack+1);a.equal(trained.rating,f.playerRating(trained));a.deepEqual(f.loadDemo(JSON.parse(JSON.stringify(x))).sport,x.sport);
 a.throws(()=>f.applyCareerAction(x,{type:'change-player-role-v1',player:p.id,slot:'invalid'}));
 console.log('PASS persistent player role change, position-aware training and rating replay');
}

{
 let x=f.foundClub(f.loadDemo(null),{name:'Амплуа 2',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 const club=f.worldClubs(x).find(c=>c.owner),p=f.getSquad(x,club).find(p=>p.position==='ЗАЩ');
 x=f.applyCareerAction(x,{type:'change-player-role-v2',player:p.id,slot:'ST'});
 const q=f.getSquad(x,club).find(q=>q.id===p.id);
 a.equal(q.position,'НАП');a.equal(q.skills.attack,Math.max(...Object.values(p.skills)));a.equal(Object.values(q.skills).reduce((a,b)=>a+b,0),Object.values(p.skills).reduce((a,b)=>a+b,0));a.deepEqual(f.loadDemo(x).sport,x.sport);
 console.log('PASS role-specific skills redistribution with unchanged total points');
}
