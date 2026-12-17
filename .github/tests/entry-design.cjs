'use strict';const assert=require('node:assert/strict'),fs=require('node:fs');const home=fs.readFileSync('public/index.html','utf8'),career=fs.readFileSync('public/career.html','utf8'),js=fs.readFileSync('public/assets/app.js','utf8');for(const html of [home,career]){const ids=[...html.matchAll(/\bid="([^"]+)"/g)].map(m=>m[1]);assert.equal(new Set(ids).size,ids.length,'Duplicate IDs');}for(const id of ['create-form','create-region','create-country','create-color','create-name','create-city','create-submit','create-crest-fields','new-crest','new-name','new-region','new-league','slot-options','slot-empty','slot-name','slot-crest','market-region','market-sort','search','club-count','club-grid','empty-clubs','real-source-note'])assert.ok(career.includes('id="'+id+'"'),id);for(const id of ['home-choices','home-owned','continue-career','update','reload'])assert.ok(home.includes('id="'+id+'"'),id);assert.ok(!home.includes('data-destination="create"'));assert.ok(home.includes('data-destination="market" href="/manager-register.html?mode=market&amp;auth=register"'));assert.equal((home.match(/data-destination=/g)||[]).length,1);assert.ok(js.includes('document.body.dataset.view=view'));console.log('PASS redesigned entry pages: unique IDs, retained form and navigation contracts');
const css=fs.readFileSync('public/assets/style.css','utf8');assert.ok(css.includes('.landing-v2 .choice .choice-cta{display:inline-flex'));assert.ok(css.includes('.landing-v2 .choice-primary .choice-cta{background:#193527'));assert.ok(css.includes('.landing-v2 .choice-secondary .choice-cta{background:#e1d5ff'));console.log('PASS consistent landing action styles');

{const crypto=require('node:crypto'),art=fs.readFileSync('public/assets/career-coach-2118d54c.webp');assert.equal(art.subarray(0,4).toString(),'RIFF');assert.equal(art.subarray(8,12).toString(),'WEBP');assert.equal(crypto.createHash('sha1').update('blob '+art.length+'\\0'.replace('\\0','\0')).update(art).digest('hex'),'2118d54ce4d9eb02f826156b4443748e4ed888da');assert.ok(home.includes('career-cinematic route-booting'));assert.ok(home.includes('class="career-coach-photo"'));assert.ok(home.includes('Путь от тренера до президента клуба'));assert.ok(home.includes('href="#career-details"'));assert.ok(home.includes('id="career-details"'));assert.ok(css.includes("url('career-coach-2118d54c.webp')"));assert.ok(fs.readFileSync('.github/scripts/deploy.py','utf8').includes("coach_path = 'assets/career-coach-2118d54c.webp'"));console.log('PASS cinematic homepage, local photo checksum, career CTA and deploy asset');}

assert.ok(css.includes('min-height:100dvh'));assert.ok(css.includes('--career-unit:min(1vw,1.65dvh)'));assert.ok(css.includes('.career-cinematic .career-feature-cards{grid-template-columns:repeat(3,minmax(0,1fr))'));assert.ok(home.includes('class="career-version"'));assert.ok(js.includes("node.textContent='Сервер доступен'"));assert.ok(fs.readFileSync('.github/scripts/deploy.py','utf8').includes("GITHUB_RUN_NUMBER"));console.log('PASS adaptive landing, numeric release label and guest connection status');

{const online=fs.readFileSync('public/assets/online.js','utf8');for(const selector of ['--entry-unit:min(1vw,1.55dvh)','.entry-credentials-grid[data-register=true]','.entry-form-actions','max-height:calc(100dvh - clamp(245px,36dvh,340px))','.store-dialog.store-dialog-wide','max-height:calc(100dvh - 24px)'])assert.ok(css.includes(selector),selector);assert.ok(online.includes("login=storeField(credentials,'Логин','text')"));assert.ok(online.includes("repeat=storeField(credentials,'Повтор пароля','password')"));assert.ok(online.includes("actions.append(ok);f.append(error,actions)"));assert.ok(!online.includes('function clubCatalog('));assert.ok(!online.includes("act('claim'"));assert.ok(online.includes("location.replace(register?'/online.html?tab=manager':'/online.html?tab=home');"));assert.ok(online.includes("kind==='catalog'?'/online.html?tab=manager'"));assert.ok(online.includes("password.value!==repeat.value"));for(const page of ['manager-register.html','club-catalog.html','create-club.html'])assert.ok(fs.readFileSync('public/'+page,'utf8').includes('career-entry-page'));console.log('PASS fluid onboarding, login validation, responsive modal bounds and retired club catalogue');}

{
 const vm=require('node:vm');
 const source=js.slice(js.indexOf('function showFreeCareerLanding('),js.indexOf('(async function boot()'));
 const choices={hidden:true,querySelector:()=>start},start={href:'',textContent:''},note={hidden:true},status={closest:()=>({setAttribute(){}})},profile={hidden:true},logout={hidden:true},guest={hidden:false},loading={hidden:false};
 const ids={'home-choices':choices,'home-returning-note':note,'route-loading':loading};
 const selectors={'[data-cloud-status]':status,'[data-manager-link]':profile,'[data-logout]':logout};
 const removed=[];
 const document={getElementById:id=>ids[id],querySelector:s=>selectors[s],querySelectorAll:s=>s==='[data-guest]'?[guest]:[],body:{classList:{remove:c=>removed.push(c)}}};
 vm.runInNewContext(source+';showFreeCareerLanding("test-token");',{document});
 assert.equal(start.href,'/online.html?tab=manager');
 assert.equal(start.textContent,'Мой профиль →');
 assert.equal(profile.href,start.href);
 assert.equal(profile.textContent,'Мой профиль');
 assert.equal(choices.hidden,false);
 assert.equal(guest.hidden,true);
 assert.equal(logout.hidden,false);
 assert.equal(loading.hidden,true);
 assert.ok(note.textContent.includes('личные сообщения'));
 assert.ok(removed.includes('route-booting'));
 console.log('PASS signed-in trainer landing links and profile-first career flow');
}

// Full-page career entry screens share a viewport-relative shell, not modal caps.
assert.match(css,/\.career-entry-page \.online-main\{box-sizing:border-box;width:96%;max-width:none/);
assert.match(css,/\.career-entry-page \.career-entry-form\{box-sizing:border-box;width:100%;max-width:none/);
assert.ok(!css.includes('.career-entry-form[data-entry-kind=contract]{max-width:850px}'));
assert.ok(!css.includes('.career-entry-form[data-entry-kind=login]{max-width:620px}'));
assert.ok(fs.readFileSync('public/assets/online.js','utf8').includes("section.dataset.entryKind=entryPage==='create'?'founder':"));
console.log('PASS fluid founder, login and other career entry screens');
