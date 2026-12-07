'use strict';const a=require('node:assert/strict');const {loadDemo,foundClub,worldClubs,getSquad,applyCareerAction,trainingDay,freeTrainingAvailable,managerEditFee,TRAINING_COURSES,careerEntryView}=require('../../public/assets/app.js');let s=foundClub(loadDemo(null),{name:'Тест',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});const own=worldClubs(s).find(c=>c.owner),p=getSquad(s,own).find(p=>p.position==='НАП'&&p.skills.attack+2<=p.potential);a.ok(freeTrainingAvailable(s));const bal=s.wallet.balance,day=trainingDay(s);s=applyCareerAction(s,{type:'training-course',scope:'player',skill:'attack',player:p.id,payment:'free'});a.equal(s.wallet.balance,bal);a.equal(getSquad(s,own).find(x=>x.id===p.id).skills.attack,p.skills.attack+2);a.ok(!freeTrainingAvailable(s));a.throws(()=>applyCareerAction(s,{type:'training-course',scope:'team',skill:'passing',payment:'free'}));s=applyCareerAction(s,{type:'shop',product:'tr-att'});a.throws(()=>applyCareerAction(s,{type:'training-course',scope:'team',skill:'attack',payment:'tr-att'}));s=applyCareerAction(s,{type:'training-course',scope:'player',skill:'attack',player:p.id,payment:'tr-att'});a.ok(!s.wallet.items.includes('tr-att'));s=applyCareerAction(s,{type:'shop',product:'tr-team-fitness'});const previous=getSquad(s,own);s=applyCareerAction(s,{type:'training-course',scope:'team',skill:'stamina',payment:'tr-team-fitness'});a.ok(getSquad(s,own).every((p,i)=>p.skills.stamina===Math.min(p.potential,previous[i].skills.stamina+1)));a.ok(!s.wallet.items.includes('tr-team-fitness'));s=applyCareerAction(s,{type:'match-round'});a.notEqual(trainingDay(s),day);a.ok(freeTrainingAvailable(s));const profile={name:'Али',surname:'Алиев',age:30,country:'RU',region:'dagestan',avatar:'manager-1'};s=applyCareerAction(s,{type:'manager-profile',profile,standard:true});const action={type:'manager-edit-paid',profile:{...profile,name:'Магомед',avatar:'manager-2'},standard:true};a.equal(managerEditFee(s,action),150);const balance=s.wallet.balance;s=applyCareerAction(s,action);a.equal(s.wallet.balance,balance-150);a.equal(s.manager.name,'Магомед');const restored=loadDemo(JSON.parse(JSON.stringify(s)));a.deepEqual(restored.wallet,s.wallet);a.deepEqual(restored.sport,s.sport);a.deepEqual(restored.manager,s.manager);a.equal(careerEntryView('market',true,true,true),'club');a.equal(TRAINING_COURSES.length,23);console.log('PASS match-day free quota, paid inventory consumption, role validation, team training, manager fees and replay');
{
 const {SKILL_TRAINING_COURSES,skillTrainingOffer}=require('../../public/assets/app.js');
 a.equal(SKILL_TRAINING_COURSES.length,14);
 for(const skill of ['attack','defense','dribbling','passing','pace','stamina','keeping']){
  const individual=skillTrainingOffer('player',skill),team=skillTrainingOffer('team',skill);
  a.deepEqual(individual.skills,[skill]);a.deepEqual(team.skills,[skill]);a.ok(team.price>individual.price);
 }
 let x=foundClub(loadDemo(null),{name:'Тренировки',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 const club=worldClubs(x).find(c=>c.owner),p=getSquad(x,club).find(p=>p.skills.attack+2<=p.potential);
 const item=skillTrainingOffer('player','attack'),b=x.wallet.balance;
 x=applyCareerAction(x,{type:'shop-current',product:item.id});a.equal(x.wallet.balance,b-item.price);
 a.throws(()=>applyCareerAction(x,{type:'training-flex-v2',scope:'player',skill:'defense',player:p.id,payment:item.id}));
 x=applyCareerAction(x,{type:'training-flex-v2',scope:'player',skill:'attack',player:p.id,payment:item.id});
 const updated=getSquad(x,club).find(q=>q.id===p.id);
 a.equal(updated.skills.attack,p.skills.attack+1);a.equal(updated.skills.defense,p.skills.defense);a.ok(!x.wallet.items.includes(item.id));
 const team=skillTrainingOffer('team','stamina'),before=getSquad(x,club);
 x=applyCareerAction(x,{type:'purchase-and-train-v2',scope:'team',skill:'stamina',product:team.id});
 a.ok(getSquad(x,club).every((q,i)=>q.skills.stamina===Math.min(q.potential,before[i].skills.stamina+1)));
 a.deepEqual(loadDemo(JSON.parse(JSON.stringify(x))).sport,x.sport);
 a.deepEqual(loadDemo(x).wallet,x.wallet);
 console.log('PASS fourteen individual skill products, one-point gain, team price and replay');
}
