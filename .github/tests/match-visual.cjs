'use strict';const a=require('node:assert/strict'),fs=require('node:fs');const {overallSquadRating,playerRating,matchVisualFrame,loadDemo,foundClub,worldClubs,getSquad,clubOverview,beginInteractiveMatch}=require('../../public/assets/app.js');const s=foundClub(loadDemo(null),{name:'Горец',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{}),c=worldClubs(s).find(c=>c.owner),ps=getSquad(s,c);a.equal(overallSquadRating(ps),Math.round(ps.reduce((n,p)=>n+playerRating(p),0)/ps.length));a.equal(clubOverview(s,c).rating,overallSquadRating(ps));const m=beginInteractiveMatch(s).pendingMatch,formations=m.configs.map(x=>x.formation),lineups=m.slots.map(x=>x.map((p,n)=>({...p,number:n+1})));const f0=matchVisualFrame(lineups,formations,m.events,0),f1=matchVisualFrame(lineups,formations,m.events,6);a.equal(f1.sides[0].length,11);a.equal(f1.sides[1].length,11);a.notDeepEqual(f0.sides,f1.sides);a.ok(f1.sides.flat().every(p=>p.x>=16&&p.x<=584&&p.y>=16&&p.y<=229));const id=lineups[0][1].id,e={minute:7,type:'red',side:0,player:id};const red=matchVisualFrame(lineups,formations,[e],7);a.equal(red.sides[0].find(p=>p.id===id).hidden,true);a.equal(red.sides[0].filter(p=>p.hidden).length,1);a.deepEqual(f1,matchVisualFrame(lineups,formations,m.events,6));const h=fs.readFileSync('public/career.html','utf8'),j=fs.readFileSync('public/assets/app.js','utf8');a.ok(h.includes('id="im-ball"'));a.ok(h.includes('class="im-live-layout"'));a.ok(!j.includes('events.slice(-7).reverse()'));a.ok(!h.includes('id="tactic-attack"'));console.log('PASS roster-wide ratings, moving numbered players, visual red-card removal and latest event');
{
 const {applyCareerAction,youthSquad,youthLine,youthTable,canMove,gameCalendar,availableMatchSquad,clubInjury,MEDICAL_STAFF}=require('../../public/assets/app.js');
 let x=foundClub(loadDemo(null),{name:'Академия',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 x=applyCareerAction(x,{type:'enable-inbox-v1'});
 x=applyCareerAction(x,{type:'upgrade-inbox-v2'});
 x=applyCareerAction(x,{type:'enable-development-v1'});
 const own=worldClubs(x).find(c=>c.owner),young=youthSquad(x,own),ids=youthLine(x,own).map(p=>p.id);
 a.equal(young.length,23);a.ok(young.every(p=>p.age>=16&&p.age<=19));a.equal(new Set(ids).size,11);
 const swapped=[...ids];[swapped[1],swapped[2]]=[swapped[2],swapped[1]];
 x=applyCareerAction(x,{type:'youth-line-v1',players:swapped});a.deepEqual(youthLine(x,own).map(p=>p.id),swapped);
 a.throws(()=>applyCareerAction(x,{type:'youth-line-v1',players:Array(11).fill(ids[0])}));
 const balance=x.wallet.balance;
 if(balance>=MEDICAL_STAFF[0].price){x=applyCareerAction(x,{type:'hire-medic-v1',staff:'masseur'});a.equal(x.wallet.balance,balance-MEDICAL_STAFF[0].price);a.throws(()=>applyCareerAction(x,{type:'hire-medic-v1',staff:'masseur'}));}
 while(gameCalendar(x).next!==null)x=applyCareerAction(x,{type:'calendar-advance-inbox'});
 const sale=getSquad(x,own).find(p=>canMove(x,own,p));
 x=applyCareerAction(x,{type:'list-v2',player:sale.id,mode:'loan',term:10});
 a.ok(x.inbox.some(m=>m.kind==='offer'&&m.player===sale.id&&m.mode==='loan'&&!m.read));
 a.throws(()=>applyCareerAction(x,{type:'interactive-start'}));
 x=applyCareerAction(x,{type:'inbox-read',id:'all'});
 x=applyCareerAction(x,{type:'interactive-start'});
 const pending=x.pendingMatch;
 x=applyCareerAction(x,{type:'interactive-finish',players:pending.slots[pending.side].map(p=>p.id),style:'balanced',press:'normal',tempo:'normal'});
 a.equal(youthTable(x,own.level).find(r=>r.club.id===own.id).played,1);
 a.deepEqual(loadDemo(JSON.parse(JSON.stringify(x))).development,x.development);
 const p=getSquad(x,own)[0],day=gameCalendar(x).day,injured={...x,development:{...x.development,injuries:{[p.id]:{level:'light',until:day+5,treated:false}}}};
 a.ok(clubInjury(injured,p.id));a.ok(!availableMatchSquad(injured,own).some(q=>q.id===p.id));
 a.ok(j.includes('kit:clubKit(state,c)'));
 console.log('PASS versioned U19 league, lineup, transfer inbox, medical staff and injury availability');
}

{
 const f=require('../../public/assets/app.js');
 let x=f.foundClub(f.loadDemo(null),{name:'U19 Calendar',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 x=f.applyCareerAction(x,{type:'enable-inbox-v1'});x=f.applyCareerAction(x,{type:'upgrade-inbox-v2'});x=f.applyCareerAction(x,{type:'enable-development-v1'});x=f.applyCareerAction(x,{type:'enable-youth-schedule-v2'});
 const club=f.worldClubs(x).find(c=>c.owner);
 a.equal(f.youthTable(x,club.level).find(r=>r.club.id===club.id).played,0);
 x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});
 a.equal(f.gameCalendar(x).phase,'training');a.equal(f.youthTable(x,club.level).find(r=>r.club.id===club.id).played,1);
 const goals=x.development.youthRounds[club.level][0].reduce((n,m)=>n+m.hg+m.ag,0);
 a.equal(f.leagueScorers(x,club.level,true).reduce((n,p)=>n+p.goals,0),goals);
 x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});x=f.applyCareerAction(x,{type:'interactive-start'});
 const m=x.pendingMatch;x=f.applyCareerAction(x,{type:'interactive-finish',players:m.slots[m.side].map(p=>p.id),style:'balanced',press:'normal',tempo:'normal'});
 a.equal(f.youthTable(x,club.level).find(r=>r.club.id===club.id).played,1);a.deepEqual(f.loadDemo(x).development,x.development);
 console.log('PASS youth plays on preparation day once, youth scoring totals and journal replay');
}

{
 const f=require('../../public/assets/app.js');
 let x=f.foundClub(f.loadDemo(null),{name:'Академия V3',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 for(const type of ['enable-inbox-v1','upgrade-inbox-v2','enable-development-v1','enable-youth-schedule-v2','enable-academy-v3'])x=f.applyCareerAction(x,{type});
 const club=f.worldClubs(x).find(c=>c.owner),before=f.getSquad(x,club),young=f.youthSquad(x,club),p=young.find(p=>p.position==='ЗАЩ'&&p.skills.attack<p.potential);
 const cfg={formation:'4-3-3',style:'attack',press:'high',tempo:'fast'},ids=f.tacticalLineup(young,cfg).map(x=>x.player.id);
 x=f.applyCareerAction(x,{type:'youth-tactics-v3',...cfg,players:ids});a.equal(f.youthConfig(x,club).formation,'4-3-3');
 x=f.applyCareerAction(x,{type:'youth-role-v3',player:p.id,slot:'ST'});const q=f.youthSquad(x,club).find(q=>q.id===p.id);a.equal(q.position,'НАП');
 x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});a.ok(f.youthFreeTraining(x));const skill=Object.keys(q.skills).find(k=>q.skills[k]<q.potential);
 x=f.applyCareerAction(x,{type:'youth-train-v3',scope:'player',skill,player:q.id,payment:'free'});a.equal(f.youthSquad(x,club).find(p=>p.id===q.id).skills[skill],q.skills[skill]+1);a.ok(!f.youthFreeTraining(x));a.deepEqual(f.getSquad(x,club),before);
 x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});a.equal(f.youthTable(x,club.level).find(r=>r.club.id===club.id).played,1);const m=x.development.youthRounds[club.level][0].find(m=>m.home===club.id||m.away===club.id);a.ok(m.report);a.equal(m.report.formations[m.home===club.id?0:1],'4-3-3');
 a.deepEqual(f.loadDemo(JSON.parse(JSON.stringify(x))).development,x.development);
 console.log('PASS persistent U19 tactics, independent skill training, preparation day, full automatic match and replay');
}

{
 const f=require('../../public/assets/app.js');let x=f.foundClub(f.loadDemo(null),{name:'Архив',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 x=f.applyCareerAction(x,{type:'enable-inbox-v1'});x=f.applyCareerAction(x,{type:'upgrade-inbox-v2'});x=f.applyCareerAction(x,{type:'enable-development-v1'});
 x=f.applyCareerAction(x,{type:'admin-credit',id:'112',amount:100});const prior=x;const id=x.inbox[0].id;
 x=f.applyCareerAction(x,{type:'inbox-read',id});a.equal(f.inboxMessages(x).length,0);a.equal(f.inboxMessages(x,true).length,1);
 a.ok(f.journalPrefix(prior,x));a.ok(!f.journalPrefix(x,prior));a.deepEqual(f.loadDemo(JSON.parse(JSON.stringify(f.compactCareer(x)))).wallet,x.wallet);
 x=f.applyCareerAction(x,{type:'inbox-clear-v1'});a.equal(f.inboxMessages(x,true).length,0);a.equal(f.loadDemo(f.compactCareer(x)).inbox.length,0);a.equal(x.wallet.balance,prior.wallet.balance);
 const packed=f.compactCareer(x);a.ok(!('sport' in packed));a.ok(f.journalPrefix(x,packed));a.deepEqual(f.loadDemo(packed).development,x.development);
 const club=f.worldClubs(x).find(c=>c.owner),player=f.getSquad(x,club).find(p=>f.canMove(x,club,p));x=f.applyCareerAction(x,{type:'list-v2',player:player.id,mode:'sale',term:10});while(!f.inboxUnread(x)&&f.inboxTarget(x)!==null)x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});const offer=x.inbox.find(m=>m.kind==='offer'&&m.offers.some(o=>o.status==='pending'));if(offer){x=f.applyCareerAction(x,{type:'inbox-read',id:'all'});x=f.applyCareerAction(x,{type:'inbox-clear-v1'});a.ok(x.inbox.some(m=>m.id===offer.id));}
 console.log('PASS inbox archive, safe clearance of messages, journal prefix and compact save replay');
}

{
 const f=require('../../public/assets/app.js');
 let x=f.foundClub(f.loadDemo(null),{name:'Календарь V4',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});
 for(const type of ['enable-inbox-v1','upgrade-inbox-v2','enable-development-v1','enable-youth-schedule-v2','enable-academy-v3','enable-events-v4'])x=f.applyCareerAction(x,{type});
 const club=f.worldClubs(x).find(c=>c.owner),match=f.gameCalendar(x).match;
 a.equal(f.youthPrepDay(x),match-3);a.equal(f.youthMatchDay(x),match-2);a.ok(f.youthFreeTraining(x));
 x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});a.equal(f.gameCalendar(x).day,match-2);a.ok(f.youthMatchDue(x));a.equal(f.inboxTarget(x),null);a.throws(()=>f.applyCareerAction(x,{type:'calendar-advance-inbox'}));a.equal(f.youthTable(x,club.level).find(r=>r.club.id===club.id).played,0);
 x=f.applyCareerAction(x,{type:'youth-play-v4'});a.equal(f.youthTable(x,club.level).find(r=>r.club.id===club.id).played,1);a.throws(()=>f.applyCareerAction(x,{type:'youth-play-v4'}));
 if(f.inboxUnread(x))x=f.applyCareerAction(x,{type:'inbox-read',id:'all'});x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});a.equal(f.gameCalendar(x).day,match-1);a.ok(f.freeCalendarTraining(x));x=f.applyCareerAction(x,{type:'calendar-advance-inbox'});a.equal(f.gameCalendar(x).day,match);
 const normal=f.applyCareerAction(x,{type:'interactive-start'}),m=normal.pendingMatch,cfg=m.configs[m.side],played=f.applyCareerAction(normal,{type:'interactive-finish',players:m.slots[m.side].map(p=>p.id),style:cfg.style,press:cfg.press,tempo:cfg.tempo});
 x=f.applyCareerAction(x,{type:'instant-match-v4'});a.deepEqual(x.sport,played.sport);a.deepEqual(x.development,played.development);a.deepEqual(f.loadDemo(JSON.parse(JSON.stringify(x))).sport,x.sport);
 console.log('PASS V4 calendar stops, youth match once, separate training days and instant match equivalence');
}

{
 const f=require('../../public/assets/app.js');let x=f.foundClub(f.loadDemo(null),{name:'Призовые',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});x=f.applyCareerAction(x,{type:'enable-competitions'});x=f.applyCareerAction(x,{type:'world-catalog-v1'});x=f.applyCareerAction(x,{type:'enable-tournament-prizes-v1'});const club=f.worldClubs(x).find(c=>c.owner),old=x.wallet.balance;const stage={label:'Предварительный раунд',matches:[{home:club.id,away:'rival',hg:1,ag:0,winner:club.id}],byes:[]};const final={label:'Финал',matches:[{home:club.id,away:'rival',hg:1,ag:0,winner:club.id}],byes:[],champion:club.id};const simulated={...x,sport:{...x.sport,cups:{...x.sport.cups,cup:[stage,...Array.from({length:5},()=>({matches:[],byes:[]})),final]}}};const paid=f.settleTournamentAwards(simulated);a.equal(paid.wallet.balance,old+f.CUP_PRIZES[0]+f.CUP_PRIZES[6]);a.equal(paid.tournamentAwards.length,2);a.equal(paid.tournamentAwards[1].trophy,true);a.equal(f.settleTournamentAwards(paid).wallet.balance,paid.wallet.balance);a.deepEqual(f.loadDemo(f.compactCareer(x)).wallet,x.wallet);a.equal(f.tournamentStatus(paid,'cup').label,'Победитель');console.log('PASS tournament prizes, award idempotency, trophy status and journal migration');
}

{
 const f=require('../../public/assets/app.js');let x=f.foundClub(f.loadDemo(null),{name:'Суперкубок V2',city:'Махачкала',region:'dagestan',color:'#b6f66c'},{});x=f.applyCareerAction(x,{type:'enable-competitions'});x=f.applyCareerAction(x,{type:'world-catalog-v1'});x=f.applyCareerAction(x,{type:'enable-super-format-v2'});x=f.applyCareerAction(x,{type:'enable-tournament-prizes-v1'});
 let guard=0;while(!f.seasonFinished(x)&&guard++<50){const draw=f.cupDraw(x,'super');if(draw&&draw.index===0){const p=f.superParticipants(x);a.equal(p.length,7);a.equal(new Set(p.map(q=>q.id)).size,7);a.equal(draw.pairs.length,3);a.deepEqual(draw.byes,[x.sport.cups.cup.at(-1).champion]);a.equal(draw.label,'Четвертьфинал');}x=f.applyCareerAction(x,{type:'match-round'});}
 a.ok(f.seasonFinished(x));a.deepEqual(x.sport.cups.super.map(s=>s.label),['Четвертьфинал','Полуфинал','Финал']);a.deepEqual(x.sport.cups.super.map(s=>s.matches.length),[3,2,1]);a.deepEqual(f.loadDemo(f.compactCareer(x)).sport,x.sport);a.deepEqual(f.loadDemo(f.compactCareer(x)).wallet,x.wallet);console.log('PASS seven-club Supercup, three knockout stages, unique qualification and career replay');
}

{const source=fs.readFileSync('public/assets/online.js','utf8'),css=fs.readFileSync('public/assets/style.css','utf8');const board=source.slice(source.indexOf('function sharedLiveBoard('),source.indexOf('function animateSharedMatch('));a.ok(board.includes("arena.prepend(commentary);arena.append(side)"));a.ok(board.includes("commentary.append(feed)"));a.ok(board.includes("footer.append(tools)"));a.ok(board.includes("footer.append(actions)"));a.ok(board.includes("replacePlayer(i,draft.chosen)"));a.ok(board.includes("live.pause?'live-resume':'live-adjust'"));a.ok(board.includes("showGameNotice(club(id).name"));a.ok(css.includes('grid-template-areas:"commentary field bench"'));a.ok(css.includes('grid-template-areas:"field" "bench" "commentary"'));console.log('PASS three-panel match broadcast, separate commentary, accessible player inspection, retained substitution and pause controls');}
