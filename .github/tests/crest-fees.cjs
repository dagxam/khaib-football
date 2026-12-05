'use strict';const a=require('node:assert/strict');const {loadDemo,foundClub,changeCrest,validCustomLogo,CREST_FEES,acquireClub}=require('../../public/assets/app.js');
const raw={name:'Горец',city:'Унцукуль',region:'dagestan',color:'#b6f66c'};
const s=foundClub(loadDemo(null),raw,{icon:'futbol'});a.equal(s.wallet.balance,501);a.throws(()=>changeCrest(loadDemo(null),{}));a.throws(()=>changeCrest(s,{icon:'futbol'}));
const n=changeCrest(s,{icon:'dragon'});a.equal(n.wallet.balance,401);a.equal(loadDemo(n).wallet.balance,401);a.equal(loadDemo(n).crests['local-club'].icon,'dragon');
const logo='data:image/webp;base64,UklGRg==';a.ok(validCustomLogo(logo));a.ok(!validCustomLogo('data:image/svg+xml;base64,AAAA'));
const u=changeCrest(n,{icon:'dragon'},logo);a.equal(u.wallet.balance,101);a.equal(loadDemo(u).wallet.balance,101);a.equal(loadDemo(u).customLogos['local-club'],logo);a.throws(()=>changeCrest(u,{},'data:image/svg+xml;base64,AAAA'));a.throws(()=>changeCrest(u,{},logo));
const v=changeCrest(u,{icon:'star'});a.equal(v.wallet.balance,1);a.equal(loadDemo(v).wallet.balance,1);a.equal(loadDemo(v).customLogos['local-club'],undefined);a.throws(()=>changeCrest(v,{icon:'dragon'}));a.equal(CREST_FEES.standard,100);a.equal(CREST_FEES.upload,300);
console.log('PASS crest fee debit, persistence, custom raster only, unchanged crest and insufficient balance');