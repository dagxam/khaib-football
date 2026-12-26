const a=require('node:assert/strict'),fs=require('node:fs');const j=fs.readFileSync('public/assets/online.js','utf8'),app=fs.readFileSync('public/assets/app.js','utf8'),h=fs.readFileSync('public/online.html','utf8'),p=fs.readFileSync('public/api/account.php','utf8');a.ok(app.includes("location.replace('/online.html?'+q);return;"));a.ok(j.includes("function openAuth(register=false)"));a.ok(j.includes("function accountSettings(root=content)"));a.ok(j.includes("accountSettings(settings)"));a.ok(!h.includes('Личная карьера'));a.ok(!h.includes('Общий мир'));a.ok(p.includes("['save','reset-career','rename-login']"));a.ok(p.includes("'ownership'=>null,'selected'=>null"));console.log('PASS unified entry, server-only registration and archived local mutations');
const home=fs.readFileSync('public/index.html','utf8'),world=fs.readFileSync('public/api/world.php','utf8');
a.ok(app.includes("create:'/manager-register.html?mode=market&auth=register'"));a.ok(j.includes("const mode='market',draft=null"));a.ok(j.includes("if(authenticated){location.replace('/online.html?tab=manager');return;}"));a.ok(j.includes("location.replace(register?'/online.html?tab=manager':'/online.html?tab=home');"));a.ok(p.includes("if($found!==null)throw new DomainException('Создание клуба отключено."));a.ok(world.includes("if($action==='found'){kf_career_found($w,$uid,$input);"));a.ok(world.includes("if(!kf_career_can_found($w,$uid))"));a.ok(world.includes("if($action==='claim'){throw new DomainException("));console.log('PASS profile-first onboarding, earned club founding and offer-only appointment');
for(const page of ['create-club.html','manager-register.html','club-catalog.html']){const html=fs.readFileSync('public/'+page,'utf8');a.ok(html.includes('career-entry-page'));a.ok(html.includes('assets/online.js?v=development'));a.ok(html.includes('id="update"'));a.ok(html.includes('id="online-content"'));}a.ok(j.includes('function entryForm('));a.ok(j.includes('if(options.entry&&entryPage){entryForm'));a.ok(j.includes("if(!world||entryPage)return;"));a.ok(j.includes("legacy==='create'"));const choices=home.slice(home.indexOf('id="home-choices"'),home.indexOf('id="home-returning-note"'));a.equal((choices.match(/data-destination=/g)||[]).length,1);a.ok(choices.includes('Начать карьеру'));a.ok(!choices.includes('Создать клуб'));a.ok(!choices.includes('create-club.html'));console.log('PASS single career action and dedicated onboarding pages');
const entryRouteSource=j.slice(j.indexOf('const entryUrl='),j.indexOf('\n',j.indexOf('const entryUrl=')));const entryRoute=new Function(entryRouteSource+';return entryUrl;')();a.equal(entryRoute('create'),'/manager-register.html?mode=market&auth=register');a.equal(entryRoute('manager','create'),'/manager-register.html?mode=market&auth=register');a.equal(entryRoute('catalog'),'/online.html?tab=manager');console.log('PASS old creation URLs resolve to trainer registration');
a.ok(j.includes("const CREST_SHAPES="));a.ok(j.includes("const CREST_PATTERNS="));a.ok(j.includes("const CREST_SYMBOLS="));a.ok(j.includes("function clubCrest(c)"));a.ok(j.includes("function creatorColor("));a.ok(j.includes("nameMode:mode.value"));const founder=j.slice(j.indexOf('function openFoundClub(){'),j.indexOf('async function logoFile('));a.ok(!founder.includes("type='file'")&&!founder.includes("logoFile(")&&!founder.includes("customLogo"));console.log('PASS founder studio, generated crest fallback and no custom upload at founding');

a.ok(j.includes('const CREST_SYMBOL_GROUPS='));a.ok(j.includes('function creatorSymbolPicker('));a.ok(j.includes('letterFont:symbol.letterFont'));a.ok(j.includes('letterText:symbol.letterText'));a.ok(founder.indexOf('f.append(section);')<founder.indexOf('slot=founderSlotPicker(division'));a.ok(j.includes("d.symbol==='letters'"));console.log('PASS symbol categories, monogram fonts and last-step replacement slot');

a.ok(j.includes('const CREST_CENTER='));a.ok(j.includes("'text-anchor':'middle'"));a.ok(j.includes("'dominant-baseline':'central'"));const groupLine=j.split('\n').find(s=>s.startsWith('const CREST_SYMBOL_GROUPS='));const football=JSON.parse(groupLine.slice('const CREST_SYMBOL_GROUPS='.length,-1)).find(g=>g[0]==='sport')[3];a.ok(football.includes('football-goal')&&football.includes('football-pitch'));for(const s of ['basketball','volleyball','baseball','dumbbell','person-running'])a.ok(!football.includes(s));const css=fs.readFileSync('public/assets/style.css','utf8');for(const name of ['Russo One','Oswald','Yeseva One','Roboto Slab','Rubik Mono One','Exo 2','Lobster','Unbounded'])a.ok(css.includes('KF '+name));console.log('PASS centered crest monograms, football-only sport symbols, local font definitions');

a.ok(j.includes("['diamond-dynamo','Ромб Динамо','M72 5 L117 72 L72 139 L27 72Z']"));a.ok(j.includes("['diamond-spartak','Ромб Спартак','M72 33 L140 72 L72 111 L4 72Z']"));a.ok(j.includes('CREST_SHAPES[h%8][0]'));a.ok(j.includes('CREST_TEXT_SCALE[d.shape]'));a.ok(css.includes('[data-shape=diamond-dynamo]')&&css.includes('[data-shape=diamond-spartak]'));console.log('PASS distinct tall and wide rhombus contours, centered artwork and stable legacy fallback');

a.ok(j.includes('function restoredClubHome(target=content)'));a.ok(j.includes('function updateClubHeader()'));a.ok(j.includes('function dashboardStandings('));a.ok(j.includes('function dashboardPitch('));a.ok(j.includes("navigateClub('matchday',youth)"));a.ok(j.includes('world.dashboard?.next'));a.ok(css.includes('restored-dash-grid'));a.ok(css.includes('restored-club-session'));console.log('PASS restored shared club dashboard, header navigation, server fixture and responsive layout');

a.ok(j.indexOf('const entryPage=')<j.indexOf('if(!entryPage&&!embedded){const header='));console.log('PASS shared header initializes after page mode');

a.ok(j.includes('function openClubTactics(youth=false)'));a.ok(j.includes("dialog.id='store-dialog'"));a.ok(j.includes('clubTacticPositions(formation)'));a.ok(j.includes('b.ondrop=e=>'));a.ok(j.includes("act('tactics',{youth,formation,style:playStyle,press,tempo,buildUp,width,lineup:chosen,lock:!delegate.checked})"));const tacticsCard=j.slice(j.indexOf('function dashboardTactics('),j.indexOf('function restoredClubHome('));a.ok(tacticsCard.includes('openClubTactics(dashboardYouth)'));a.ok(tacticsCard.includes("tactics.setAttribute('role','button')")&&tacticsCard.includes('tactics.onkeydown'));a.ok(tacticsCard.includes('restored-tactics-rating')&&!tacticsCard.includes('restored-power'));a.ok(css.includes('club-tactics-dialog'));console.log('PASS interactive tactical window, drag and drop, server save and mobile layout');

a.ok(j.includes('function openClubOverview(id,youth=false)'));a.ok(j.includes("api('club-overview',{club:id,team:active})"));a.ok(j.includes('cell.append(overviewLink(c,team))'));a.ok(j.includes("['Результаты U19',true,true]"));a.ok(j.includes('leagueYouth?world.youthTables[level]:world.tables[level]'));a.ok(css.includes('shared-club-overview'));console.log('PASS restored club overview modal, four standings tabs and real shared data');

a.ok(j.includes('function syncCareerWindow()'));a.ok(j.includes('body.append(content)'));a.ok(j.includes('function careerInbox('));a.ok(j.includes('function careerTraining()'));a.ok(j.includes('function openSharedPlayer('));a.ok(j.includes('function sharedLiveBoard('));a.ok(css.includes('shared-career-window'));console.log('PASS classic career workspace, player profile, training, inbox and server match board');

// A single membership rule is shared by both squad windows; a substitution moves both players between groups.
const rosterGroupSource=j.slice(j.indexOf('function rosterGroup('),j.indexOf('function rosterGroupTabs('));const groupFn=new Function(rosterGroupSource+';return rosterGroup;')();const fixture=Array.from({length:23},(_,i)=>({id:'p'+i}));const starters=fixture.slice(0,11).map(p=>p.id);a.equal(groupFn(fixture,starters,'main').length,11);a.equal(groupFn(fixture,starters,'bench').length,12);starters[0]='p11';a.ok(groupFn(fixture,starters,'bench').some(p=>p.id==='p0'));a.ok(groupFn(fixture,starters,'main').some(p=>p.id==='p11'));a.ok(j.includes("rosterGroup(ps,chosen,'bench')"));a.ok(j.includes('kf-squad-search')&&j.includes('subsets={all:ps')&&j.includes('row.dataset.player=p.id'));a.ok(css.includes('.roster-group-tabs'));console.log('PASS separate starting XI and substitute tabs with live membership');

const pageSource=j.slice(j.indexOf('function tacticRosterPage('),j.indexOf('function tacticBenchCapacity('));const paginate=new Function(pageSource+';return tacticRosterPage;')();a.equal(paginate(fixture,0,8).rows.length,8);a.equal(paginate(fixture,2,8).rows.length,7);a.equal(paginate(fixture,99,8).index,2);a.equal(paginate([],9,8).pages,1);a.equal(paginate(fixture,0,0).rows.length,1);a.ok(j.includes('rosterObserver=new ResizeObserver'));a.ok(j.includes("switchCompactView('players')"));a.ok(css.includes('width:86vw;height:94dvh'));a.ok(css.includes('.club-tactics-pager'));console.log('PASS compact tactical workspace, adaptive paginated roster and narrow-screen tabs');

a.equal(paginate(groupFn(fixture,starters,'main'),0,11).rows.length,11);a.ok(j.includes('tacticRosterPage(rows,rosterPage,rosterCapacity)'));a.ok(j.includes('pager.hidden=page.pages===1'));a.ok(css.includes('.club-tactics-footer{width:100%;box-sizing:border-box;max-width:none;margin:0'));a.ok(css.includes('.club-tactics-player-list[data-group=main] .club-tactics-roster-row{flex:1 1 0'));console.log('PASS complete starting XI on one page and full-width compact footer');

a.ok(css.includes('width:96vw;height:97dvh;max-height:97dvh'));a.ok(css.includes('width:96vw;height:96dvh;max-height:96dvh'));a.ok(css.includes('max-height:clamp(34px,5.1dvh,60px)'));console.log('PASS viewport-relative tactical dialog dimensions and adaptive starter row sizing');

a.ok(css.includes('--career-gap:clamp(7px,.75vw,20px)'));a.ok(css.includes('grid-template-rows:minmax(0,60fr) minmax(0,40fr)'));a.ok(css.includes('.restored-dashboard .restored-tactics .restored-pitch{width:100%;aspect-ratio:1.45'));a.ok(css.includes('.restored-club-session .shared-career-window{width:92vw;height:94dvh'));a.ok(css.includes('.restored-club-session .shared-club-overview,.restored-club-session .shared-player-profile{width:38vw'));a.ok(css.includes('.restored-club-session .store-dialog:not(.career-entry-dialog){width:32vw'));console.log('PASS fluid dashboard proportions and viewport-relative career modal families');

a.ok(h.includes('class="online-world career-booting"'));a.ok(h.includes('id="career-boot"'));a.ok(j.includes('function finishCareerBoot()'));a.ok(j.includes('render();loaded=true;finishCareerBoot()'));a.ok(j.includes('version=null;$(\'online-status\')'));a.ok(j.includes("rememberCareerModal(dialog,'tactics',youth)"));a.ok(j.includes("rememberCareerModal(d,'club',youth,id)"));a.ok(j.includes('restoreCareerModal();'));a.ok(j.includes('restoredClubHome(workBackdrop)'));a.ok(css.includes('height:max(650px,78dvh)'));a.ok(css.includes('scrollbar-gutter:stable'));console.log('PASS stable dashboard tracks, preserved career modal route and authenticated loading screen');

const fitCode=j.slice(j.indexOf('function dashboardFitScale('),j.indexOf('const dashboardFitPanels='));const fitScale=new Function(fitCode+';return dashboardFitScale;')();a.equal(fitScale(s=>s<=1),1);a.equal(fitScale(s=>s<=.5),.58);const fitted=fitScale(s=>s<=.81);a.ok(fitted<=.81&&fitted>.808);a.ok(j.includes('setupDashboardFit(grid)'));a.ok(j.includes('panel.clientHeight-parseFloat(cs.paddingTop)-parseFloat(cs.paddingBottom)'));a.ok(j.includes('inner.getBoundingClientRect().height<=h-1'));a.ok(css.includes('.restored-panel.dashboard-fit-active{overflow:hidden;scrollbar-gutter:auto}'));a.ok(css.includes('.restored-panel.dashboard-fit-overflow{overflow:visible'));console.log('PASS panel-local proportional fit, full-size preference, accessible overflow fallback and resize observation');

// Online rating scale is intentionally separate from the archived local career scale.
const tierSource=j.slice(j.indexOf('function ratingTier('),j.indexOf('\nfunction quality(',j.indexOf('function ratingTier(')));const onlineTier=new Function(tierSource+';return ratingTier;')();for(const [value,expected] of [[0,'red'],[39,'red'],[40,'green'],[64,'green'],[65,'silver'],[84,'silver'],[85,'gold'],[100,'gold']])a.equal(onlineTier(value),expected);a.ok(j.includes('b.append(tacticRatingBadge(effective,shirt)'));a.ok(j.includes("quality('span','shared-tactic-rating',p.rating)"));a.ok(j.includes("quality('b','club-tactics-rating',positionRating(p,activeRole))"));a.ok(tacticsCard.includes('dashboardRating(dashboardYouth,line)')&&tacticsCard.includes("quality('strong','',rating)"));a.ok(css.includes('.online-world .shared-tactic-rating'));console.log('PASS four online player rating tiers and separate colored overall rating next to shirts');

a.ok(j.includes('b.dataset.tier=ratingTier(p.rating)'));a.ok(j.includes('row.dataset.tier=ratingTier(p.rating)'));a.ok(css.includes('.club-tactics-roster-row[data-tier]'));a.ok(j.includes('function trainingOffer('));a.ok(j.includes('function trainingShop('));a.ok(j.includes("payment:o.payment,expectedPrice:o.price"));a.ok(j.includes('shared-player-training-grid'));console.log('PASS colored roster rows, restored skill-specific training cards, inventory and confirmations');

const tacticWindowSource=j.slice(j.indexOf('function openClubTactics('),j.indexOf('function dashboardLineup('));a.ok(!tacticWindowSource.includes('rosterGroupTabs('));a.ok(!tacticWindowSource.includes('rosterGroupMode'));a.ok(tacticWindowSource.includes("rows=(reserveView?reserves:bench)"));a.ok(tacticWindowSource.includes('club-bench-head'));a.ok(tacticWindowSource.includes("switchCompactView('field');draw()"));a.ok(j.includes('function fitDashboardGrid('));a.ok(j.includes("grid.classList.add('dashboard-flow-layout')"));a.ok(j.includes('dashboardResultPage'));a.ok(css.includes('dashboard-flow-layout .restored-panel{overflow:visible'));console.log('PASS main and reserve tactic sidebar, live substitutions and dashboard without nested scrolling');

const capacitySource=j.slice(j.indexOf('function tacticBenchCapacity('),j.indexOf('function openClubTactics('));const benchCapacity=new Function(capacitySource+';return tacticBenchCapacity;')();a.equal(benchCapacity(465,36,3),12);a.equal(benchCapacity(464,36,3),11);a.equal(benchCapacity(405,42,3),9);a.equal(benchCapacity(0,36,3),1);a.ok(j.includes("cs.getPropertyValue('--bench-row-min')"));a.ok(css.includes('grid-template-rows:14px 12px'));a.ok(css.includes('flex:1 0 var(--bench-row-min)'));a.ok(css.includes('.club-bench-list+.club-tactics-pager[hidden]{display:flex!important;visibility:hidden'));console.log('PASS bench row height, two-line labels and measured pagination capacity');

a.ok(j.includes('function drawInspection()'));a.ok(j.includes('function openTacticPlayerMenu(p)'));a.ok(j.includes("commit('player-position'"));a.ok(j.includes("commit('outgoing-list'"));a.ok(j.includes("function myTransfersPanel()"));a.ok(j.includes('function syncTacticRoster()'));a.ok(css.includes('.tactic-inspection-skills'));console.log('PASS selected player skills, interactive tactic settings and server-backed player actions');

a.ok(j.includes('function marketPlayerCard('));a.ok(j.includes("api('market-catalog'"));a.ok(j.includes("'player-rent'"));a.ok(j.includes('tacticRosterPage(rows,s.page,24)'));a.ok(css.includes('.market-online-grid'));console.log('PASS full transfer market tabs, filters, cards and pagination');


const filterSource=j.slice(j.indexOf('function marketFilterArt('),j.indexOf('function transferPanel()'));
function fakeFilterNode(tag,cls='',text=''){return {tag,cls,textContent:text,children:[],dataset:{},attributes:{},open:false,isConnected:true,classList:{add(){},toggle(){}},append(...items){this.children.push(...items);},replaceChildren(...items){this.children=items;},setAttribute(k,v){this.attributes[k]=v;},addEventListener(){},focus(){},contains(){return false;}};}
const visualFilter=new Function('node','button','quality','club','clubCrest',filterSource+';return {marketVisualFilter,marketFilterArt};')(fakeFilterNode,(label,fn)=>{const b=fakeFilterNode('button','',label);b.onclick=fn;return b;},(tag,cls,n)=>fakeFilterNode(tag,cls,n),()=>null,()=>null);
const selections=[];const roleFilter=visualFilter.marketVisualFilter('Амплуа','role',[['','Все амплуа'],['ВРТ','Вратарь'],['НАП','Нападающий']],'',v=>selections.push(v));
const roleList=roleFilter.children[1].children[1];a.equal(roleList.children.length,3);a.equal(roleList.children[1].children[0].dataset.role,'ВРТ');roleList.children[2].onclick();a.deepEqual(selections,['НАП']);a.equal(roleFilter.dataset.active,'true');a.equal(roleList.children[2].attributes['aria-pressed'],'true');roleFilter.setSelection('');a.equal(roleList.children[0].attributes['aria-pressed'],'true');
a.equal(visualFilter.marketFilterArt('tier','gold').textContent,'85+');a.ok(css.includes('container-type:inline-size'));a.ok(css.includes('repeat(var(--market-cols),minmax(0,1fr))'));a.ok(css.includes('14cqi'));a.ok(css.includes('.market-filter-pitch[data-role="ВРТ"]'));a.ok(j.includes("controls.club?.setSelection('',clubOptions())"));a.ok(j.includes("market-filter-reset"));console.log('PASS fluid transfer cards, visual role and rating controls, selection/reset and dependent club filter');


const workTitlesSource=j.match(/const WORK_TITLES=([^;]+);/)[1];const workTitles=new Function('return ('+workTitlesSource+')')();a.equal(workTitles.transfers,'Трансферный рынок');a.ok(j.includes("workWindow.classList.toggle('market-work-window',tab==='transfers')"));a.ok(css.includes('.shared-career-window.market-work-window{width:94vw;height:92dvh'));a.ok(css.includes('.market-work-window .shared-work-body{min-height:0;overflow:auto;overflow-x:hidden'));a.ok(css.includes('@container (max-width:440px){.market-work-window .market-online-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}'));console.log('PASS adaptive transfer dialog, browser-relative dimensions, container grid and single scrolling body');

const slotRating=new Function(j.slice(j.indexOf('function positionRating('),j.indexOf('function trainingOffer('))+';return positionRating;')();const positionalSample={position:'НАП',rating:92,skills:{attack:92,pace:90,dribbling:94,passing:60,stamina:70,defense:40,keeping:15}};a.equal(slotRating(positionalSample,'НАП'),92);a.equal(slotRating(positionalSample,'ПЗ'),64);a.equal(slotRating(positionalSample,'ВРТ'),24);a.equal(onlineTier(slotRating(positionalSample,'ВРТ')),'red');a.equal(positionalSample.rating,92);a.equal(positionalSample.position,'НАП');a.ok(j.includes("payment:free?'free':'inventory'"));a.ok(j.includes("blocked:(s.blockedByTeam?.[team]??s.blocked)||!canTrainSquad(youth)||!course||!stock"));console.log('PASS effective positional rating, tier change, original skills and paid-only training UI');

a.ok(!j.slice(j.indexOf('function careerTraining()'),j.indexOf('function openSharedPlayer(')).includes('Магазин тренировок →'));a.ok(j.includes('function doctorState(')&&j.includes('development?.staff'));a.ok(j.includes("marketDo('outgoing-cancel'"));a.ok(css.includes('.medical-staff-card[data-staff=surgeon]'));a.ok(css.includes('.my-transfer-card[data-mode=loan]'));console.log('PASS compact training, medical staff tiers and outgoing market UI');


const admSource=fs.readFileSync('public/assets/admin.js','utf8');a.ok(j.includes("['Турниры','trophy'"));a.ok(j.includes('function khCupPanel()'));a.ok(j.includes("['1/8 финала','Четвертьфинал','Полуфинал','Финал']"));a.ok(j.includes('function tournamentTable('));a.ok(j.includes('selectedTournament=t.id'));a.ok(j.includes('kf-med-card-info'));a.ok(admSource.includes('raw.trainingPrices=Object.fromEntries'));a.ok(admSource.includes("entryFee:Number(v.get('entryFee'))"));a.ok(admSource.includes('winReward:Number'));a.ok(css.includes('.kh-group-grid'));console.log('PASS KH groups and playoff interface, dynamic tournaments, compact medical cards and admin price controls');
a.match(j,/section\.append\(head, medicalStaffCards\(\), title, list\)/);
a.match(j,/scoutShop\(grid\);doctorShop\(grid\);/);a.ok(!j.match(/const groups=\[\['services'[^\n]+/)[0].includes("['medics'"));
a.match(j,/title\.append\(injury\);return title/);
a.match(fs.readFileSync('public/assets/update.js','utf8'),/showLogin\(url, link\)/);

a.ok(!j.includes("act('advance'"));a.ok(j.includes('function calendarClock()'));a.ok(j.includes('function friendlyDialog(c)'));a.ok(j.includes("act('friendly-request'"));a.ok(j.includes("act('friendly-reply'"));a.ok(admSource.includes("op:'calendar'"));a.ok(css.includes('.adm-calendar-card'));console.log('PASS shared calendar, countdown, friendly invitations and free pre-match training UI');

a.ok(j.includes('lines.append(game,local)'));a.ok(j.includes("label.dataset.gameDate=''"));a.ok(j.includes("n.classList.contains('header-calendar-countdown')?value:"));a.ok(j.includes("status==='paused'?'Пауза'"));a.match(css,/\.restored-club-session \.restored-header-date\s*\{[^}]*border: 0/);console.log('PASS borderless header calendar, paused state and numeric countdown');

a.ok(j.includes("hourCycle:'h23'"));a.ok(j.includes("timeZone:'Europe/Moscow'"));a.ok(j.includes("clock.dataset.gameClock=''"));a.ok(!j.slice(j.indexOf('function dashboardNext('),j.indexOf('function dashboardScorers(')).includes('Перейти к событию'));a.match(css,/\.header-real-clock\s*\{[^}]*font-variant-numeric: tabular-nums/);a.match(css,/@media \(max-width: 740px\)\s*\{[^]*grid-row: 3/);console.log('PASS 24-hour game clock and responsive club navigation');

a.ok(j.includes("['Турниры','trophy',[['Календарь и матчи','matches'],['Кубок KH','cup'],['Суперкубок','super']]"));a.ok(j.includes('function cupSchedule(type)'));a.ok(j.includes("act('extra-decline'"));a.ok(j.includes("marketDo('human-listing-buy'"));a.ok(j.includes('function fatigueMeter(p)'));a.ok(admSource.includes("mode:'invite'"));a.ok(css.includes('.player-fatigue-track'));console.log('PASS tournament calendar, invitation decisions, human market and fatigue UI');

{a.ok(j.includes("function entryReturn(){location.assign('/');}"));a.ok(app.includes("if(state.world.mine){location.replace('/online.html?tab=home');return;}showFreeCareerLanding(state.csrf);return;"));a.ok(app.includes("start.href='/online.html?tab=manager';start.textContent='Мой профиль →';"));a.ok(app.includes("profile.textContent='Мой профиль';profile.href='/online.html?tab=manager';"));a.ok(!app.includes("start.href='/club-catalog.html'"));a.ok(!j.includes("function clubCatalog("));a.ok(!j.includes("act('claim'"));a.ok(j.includes("const free=authenticated&&!world.mine;"));a.ok(j.includes("create.disabled=!world.store.canFound"));a.ok(j.includes("act('job',{club:offer.club,offerId:offer.mailId,accept},{throwError:true})"));a.ok(world.includes("$first=$role==='coach'&&!kf_had_club($w,$uid);"));a.ok(world.includes("kf_career_start_club_allowed($w,(string)$club)"));a.ok(world.includes("$p['nextJobDay']=$day+1"));a.ok(!j.includes('Президент ИИ'));console.log('PASS personal profile for every free specialist and lowest-league mail offers');}

{const mail=j.slice(j.indexOf('function mailKind('),j.indexOf('function careerTraining('));a.ok(mail.includes('function openCareerMail('));a.ok(mail.includes("await act('manager-read',{id:m.id},{throwError:true})"));a.ok(mail.includes("if(!saved?.read)throw Error"));a.ok(mail.includes("button('Закрыть',()=>finish())"));a.ok(mail.includes("e.preventDefault();finish();"));a.ok(mail.includes("row.onclick=()=>openCareerMail(m,row)"));a.ok(mail.includes('archive?read:unread'));a.ok(!mail.includes("id:'all'"));a.ok(j.includes("if(options.throwError)throw e"));a.ok(css.includes('.career-mail-dialog'));a.ok(css.includes('.career-mail-row[data-read=false]'));a.ok(j.includes("offer.role==='manager'?'Менеджер клуба':'Главный тренер'"));a.ok(j.includes("act('job',{club:offer.club,offerId:offer.mailId,accept},{throwError:true})"));a.ok(j.includes('function specialtyCards(p)'));a.ok(j.includes('kf-free-career'));a.ok(css.includes('.kf-specialty-grid'));a.ok(world.includes('function kf_specialty_award('));console.log('PASS individual mail dialog, server-confirmed read on close, history and responsive styling');}

{const next=j.slice(j.indexOf('function dashboardNext('),j.indexOf('function dashboardScorers('));
 a.ok(next.includes("navigateClub('training',youth)")&&next.includes('training.disabled=!timing.canTrain||trained')&&j.includes('teamTrainingInCenter(left,y)'));
 a.ok(next.includes("offer.payment==='free'")&&next.includes('Бесплатно ×'));
 a.ok(next.includes("launchFixture(event,youth,'normal')")&&next.includes("launchFixture(event,youth,'quick')")&&next.includes('m.humans.length!==1'));
 a.ok(j.includes("dashboardPanel(grid,'Следующая игра','futbol','restored-next')"));
 a.ok(j.includes("['home','training','matchday'].includes(next)&&dashboardYouth")&&j.includes('free-team-training-tile')&&css.includes('.kf-fixture-training'));
 const calendar=j.slice(j.indexOf('const matchCalendarState='),j.indexOf('function tileIcon('));
 a.ok(calendar.includes('function calendarSchedule(')&&calendar.includes('function calendarResults(')&&calendar.includes('friendlyCards(body)'));
 a.ok(calendar.includes("timeZone:'Europe/Moscow'")&&calendar.includes("onlyClub:true")&&calendar.includes('matchCalendarState.expanded'));
 const timing=j.slice(j.indexOf('function fixtureWindow('),j.indexOf('function clubFixture('));
 const fixtureWindow=new Function(timing+';return fixtureWindow')();
 const liveCalendar={status:'running',day:40},fixture={day:41},event={start:1200},ready={hg:null,readyDeadline:1320};
 a.deepEqual(fixtureWindow({...liveCalendar,day:39},fixture,null,null,1100),{running:true,kickoff:undefined,canPlay:false,trainingDay:40,canTrain:false});
 a.equal(fixtureWindow(liveCalendar,fixture,null,null,1150).canTrain,true);
 const gameClockSource=j.slice(j.indexOf('function gameDate('),j.indexOf('function fixtureGameDate('));
 const {gameDate,gameClock}=new Function(gameClockSource+';return {gameDate,gameClock}')();
 a.equal(gameDate(538,{}),'23.06.2026');
 a.equal(gameDate(540,{}),'25.06.2026');
 a.equal(gameDate(118,{dateOrigin:'2027-11-03'}),'29.02.2028');
 a.equal(gameDate(1,{dateOrigin:'2026-12-31'}),'01.01.2027');
 a.equal(gameClock({nextAt:1045,segmentStart:65265,segmentSeconds:45},1000),'18:07');
 a.equal(gameClock({nextAt:1120,daySeconds:120},1000),'00:00');
 a.equal(gameClock({nextAt:1120,daySeconds:120},1060),'12:00');
 a.equal(gameClock({remaining:30,daySeconds:120},5000),'18:00');
 a.equal(fixtureWindow({...liveCalendar,day:41},fixture,ready,event,1199).canPlay,false);
 a.equal(fixtureWindow({...liveCalendar,day:41},fixture,ready,event,1200).canPlay,true);
 a.equal(fixtureWindow({...liveCalendar,day:41},fixture,ready,event,1320).canPlay,false);
 a.equal(fixtureWindow({...liveCalendar,day:41},{...fixture},{...ready,live:{}},event,1200).canTrain,false);
 for(const stopped of [{status:'paused',day:41}, {status:'running',day:41,pausePending:true}]){
  const window=fixtureWindow(stopped,fixture,ready,event,1200);
  a.ok(!window.canPlay&&!window.canTrain);
 }
 a.ok(css.includes('[data-fixture-action=play]:enabled')&&css.includes('[data-fixture-action=quick]:enabled')&&css.includes('[data-fixture-action=training]:enabled'));
 a.ok(j.includes("['season','Задачи на сезон','bullseye']")&&j.includes('seasonGoals(panel,p,c,index+1,table.length)'));
 a.ok(j.includes("act('sport-goal',{goal:key})")&&j.includes("seasonProgress('Победы с клубом'")&&css.includes('.kf-season-grid'));

 console.log('PASS next-match controls, free training and interactive competition calendar');}


{a.ok(j.includes("close.classList.add('shared-work-close')"));a.ok(j.includes("close.setAttribute('aria-label','Закрыть окно и вернуться на главную')"));a.ok(j.includes("identity.append(title,context)"));a.ok(j.includes("copy.append(node('h2','',world.mine?'Почта клуба':'Личные сообщения')"));for(const s of ['.shared-career-window .shared-work-head','.shared-career-window .shared-work-close','.shared-career-window .career-mail-header','.shared-career-window .medical-center-header','.shared-career-window .scout-network-head','.shared-career-window[data-view=super] .tournament-hero h2','.shared-career-window .manager-hero'])a.ok(css.includes(s),s);console.log('PASS unified compact work headers, readable close control and reduced duplicate titles');}

{a.ok(j.includes('const DETAIL_FORMATIONS='));a.ok(j.includes("positionDetail:select.value"));a.ok(j.includes("node('small','club-tactics-position',pos.detail)"));a.ok(j.includes('roleMatches(x.player,s.role)'));a.ok(world.includes('function kf_player_position_detail('));a.ok(world.includes("$player['positionDetail']=$detail"));const adm=fs.readFileSync('public/api/admin.php','utf8'),adminHtml=fs.readFileSync('public/admin.html','utf8');a.ok(adm.includes("'role'=>$id?kf_user_role"));for(const role of ['coaches','managers','presidents'])a.ok(adminHtml.includes('data-tab="'+role+'"'));console.log('PASS detailed football positions and separate admin career roles');}

{a.ok(!/\b(?:alert|confirm|prompt)\s*\(/.test(j));a.ok(j.includes('function showGameNotice('));a.ok(j.includes('gameNoticeQueue=pending.catch'));a.ok(!j.includes("kind:'confirm',title:'Быстрый расчёт матча'"));a.ok(j.includes("launchFixture(event,youth,'quick')"));a.ok(j.includes("f.dataset.submitting='true'"));a.ok(j.includes("dialog[open] .store-form[data-submitting=true]"));a.ok(j.includes("node('p','kf-form-error')"));a.ok(j.includes("submit:boardSelection||coachBudgetHidden()?'Отправить заявку':'Купить занятие'"));a.ok(css.includes('.kf-notice-dialog::backdrop'));a.ok(css.includes('.kf-form-error:empty'));console.log('PASS custom notification and confirmation, inline server errors and purchase dialog');}

{a.ok(j.includes("leadership:'Руководство клуба'"));a.ok(j.includes("function leadershipPanel()"));a.ok(j.includes("act('board-request',data)"));a.ok(j.includes("act('board-reply'"));a.ok(world.includes("kf_board_tick($w)"));a.ok(world.includes("kf_board_public($w,$uid,$db,$public['store']['staffDevelopment'])"));a.ok(css.includes('.board-person-card'));console.log('PASS leadership profiles, request options and server-backed decisions');}

{a.ok(j.includes('line=dashboardLineup(youth)'));a.ok(j.includes('function matchReadyControl('));a.ok(j.includes("mode:'normal'"));a.ok(j.includes('requestAnimationFrame(frame)'));a.ok(j.includes('data.formations?.[id]'));a.ok(world.includes('function kf_lineup_rating('));a.ok(world.includes("$m['readyDeadline']=$at+120"));a.ok(world.includes("kf_scheduled_ready($w,$at)"));a.ok(css.includes('.kf-animated-pitch'));console.log('PASS unified starting XI rating, scheduled two-minute wait and animated server match');}
{
 const guestRoute=j.slice(j.indexOf('function guestHomeDestination('),j.indexOf('function homePanel('));
 const vm=require('node:vm');
 const destination=vm.runInNewContext(guestRoute+';guestHomeDestination;',{
   entryUrl:(_,mode,auth)=>'/manager-register.html?mode='+mode+'&auth='+auth
 });
 a.equal(destination(null),'/');
 a.equal(destination('login'),'/manager-register.html?mode=login&auth=login');
 a.equal(destination('market'),'/manager-register.html?mode=market&auth=register');
 a.ok(j.includes("if(!authenticated&&tab==='home'){homePanel();return;}"));
 a.ok(j.includes("if(world.development&&!embedded){restoredClubHome();return;}"));
 console.log('PASS guest home redirect and preserved club dashboard');
}

a.ok(j.includes('function personalShop(target)'));a.ok(j.includes('function mailPriority(m)'));a.ok(css.includes('data-priority=high'));a.ok(world.includes("'profile-purchase'"));console.log('PASS profile store and mail priorities');
const storeApi=fs.readFileSync('public/api/world-store.php','utf8'),paymentLib=fs.readFileSync('public/api/payment-lib.php','utf8');
a.ok(j.includes('function personalFunding('));a.ok(j.includes("packs.dataset.paymentTarget='personal'"));a.ok(j.includes("payload.rate=rate"));a.ok(j.includes("if(careerRole()==='coach')personalFunding(panel)"));a.ok(j.includes("if(authenticated&&!boardSelection&&coachBudgetHidden())personalFunding(content)"));a.ok(j.includes("world.store?.canTopUp"));a.ok(css.includes('.kf-personal-shop-hero'));a.ok(css.includes('.kf-personal-funding'));a.ok(storeApi.includes("in_array(kf_user_role($w,$id,$uid),['manager','president'],true)"));a.ok(paymentLib.includes("paid-personal-"));console.log('PASS redesigned personal shop, coach salary top-up and manager/president club top-up');

{a.ok(j.includes("const personalMail=authenticated&&!world.mine&&['inbox','inbox-history'].includes(tab)"));a.ok(j.includes('freeAgentProfile(world.manager,workBackdrop)'));a.ok(j.includes("const closeWorkspace=()=>navigateClub(world.mine?(tab==='academy-match'?'academy':'home'):'manager')"));a.ok(j.includes("workWindow.classList.toggle('kf-personal-mail-window',personalMail)"));a.ok(css.includes('.kf-personal-mail-window::backdrop'));console.log('PASS personal inbox native modal, profile backdrop, archive and close route');}

{a.ok(j.includes('root.dataset.section=freeProfileSection'));a.ok(css.includes('height:100vh;height:100dvh;min-height:0;max-height:100dvh;overflow:hidden'));a.ok(css.includes('grid-template-rows:auto minmax(0,1fr) auto'));a.ok(css.includes('.kf-profile-panel{min-height:0;overflow:auto'));a.ok(css.includes('@media(max-height:460px)'));console.log('PASS viewport-fitted free career profile with accessible inner overflow');}


{const mine=j.slice(j.indexOf('function myTransfersPanel()'),j.indexOf("document.addEventListener('pointerdown'",j.indexOf('function myTransfersPanel()')));a.ok(mine.includes("filter(l=>l.status==='open')"));a.ok(mine.includes('myTransferLoanDetails(l)'));a.ok(mine.includes('marketViewSwitch(grid)'));a.ok(css.includes('.my-active-transfer-card'));console.log('PASS unified outgoing transfer cards and current loans');}

{const toolbar=j.slice(j.indexOf('function restoredClubHome(target=content)'),j.indexOf("const grid=node('div','restored-dash-grid')",j.indexOf('function restoredClubHome(target=content)')));a.ok(toolbar.includes("node('div','restored-team-tabs')"));a.ok(toolbar.includes("node('div','restored-team-notices')"));a.ok(toolbar.includes('transferDecisionButton(notices)'));a.ok(toolbar.includes('bar.append(sw,notices)'));a.ok(!toolbar.includes("'Основной состав'"));a.ok(css.includes('.restored-team-switch>.restored-team-notices:empty'));console.log('PASS left team tabs and right-aligned unified dashboard notices');}

{a.ok(j.includes('function mailSection(m)'));a.ok(j.includes('sectionBadge(b,[key])'));a.ok(j.includes('tools.append(date,wallet,profile)'));a.ok(j.includes("act('staff-dismiss',{kind,slot,confirm:true})"));a.ok(css.includes('.kf-section-unread'));const router=j.slice(j.indexOf('function mailSection(m)'),j.indexOf('function sectionNotifications('));const classify=new Function('world',router+';return mailSection;')({store:{contracts:[]}});for(const [m,expected] of [[{id:'scout-a',scoutMission:'a'},'scouts'],[{id:'outgoing-a'},'transfers'],[{id:'injury-a'},'medical'],[{id:'friendly-a'},'matches'],[{id:'staff-dismiss-medical-a'},'medical'],[{id:'manager-finance-a'},'finance']])a.equal(classify(m),expected);console.log('PASS routed section notifications and confirmed staff dismissal controls');}

{a.ok(j.includes("['employment','Трудовые договоры','users']"));a.ok(j.includes('function presidentSportPanel(root)'));a.ok(j.includes("act('tactic-control',{youth,mode:'approve'"));a.ok(world.includes('kf_user_tactics($w,$id,$uid,$input)'));a.ok(css.includes('.kf-president-policy-grid'));console.log('PASS president employment desk and approval-only tactics');}
{const profile=j.slice(j.indexOf('function freeAgentProfile('),j.indexOf('function profileStat('));a.ok(!profile.includes('Поиск нового клуба'));a.ok(!profile.includes('Входящие и предложения'));a.ok(!profile.includes('kf-profile-lower'));a.ok(!profile.includes('specialtyCards(p)'));a.ok(profile.includes('careerProfileHeader(p)'));a.ok(j.includes('careerProfileHeader(p,c)'));a.ok(j.slice(j.indexOf('function careerProfileHeader('),j.indexOf('function freeAgentProfile(')).includes('specialtyProfileButtons(p)'));a.ok(profile.includes('founderProfileButton(panel)'));a.ok(profile.includes("['shop','Магазин','gem']")&&profile.includes('personalShop(panel)'));a.ok(!profile.includes('История карьеры'));a.ok(j.includes('b.disabled=world.profileSpecialty!==role'));a.ok(j.includes("freeMailFilter='all';navigateClub('inbox')"));a.ok(css.includes('grid-auto-rows:max-content'));a.ok(css.includes('scrollbar-color:#678c60 #142820'));a.ok(css.includes('.kf-profile-panel::-webkit-scrollbar-thumb:hover'));console.log('PASS compact free trainer overview, retained mail route and themed scrollbars');}
{const source=j.slice(j.indexOf('function specialtyProfileData('),j.indexOf('function specialtyProfileButtons('));const data=new Function(source+';return specialtyProfileData;')();const p={xp:300,totalXP:400,availableXP:300,specialties:{coach:{xp:275,matches:10,wins:6},manager:{xp:25,matches:0,wins:0}},careerAppointments:[{role:'coach'},{role:'president'}]};const coach=data(p,'coach'),manager=data(p,'manager'),president=data(p,'president');a.equal(coach.level,3);a.equal(coach.xp,375);a.equal(coach.progress,75);a.equal(coach.remaining,25);a.equal(coach.winRate,60);a.equal(manager.level,1);a.equal(manager.winRate,null);a.equal(manager.appointments.length,0);a.equal(president.level,1);a.equal(president.appointments.length,1);a.equal(data({},'coach').xp,100);a.ok(j.includes('function openSpecialtyProfile(role)'));a.ok(j.includes("staffProfileIdentityCard(profile,specialtyStaffRole(role))"));a.ok(j.includes("['skills','Характеристики']"));a.ok(j.includes("['stats','Статистика']"));a.ok(j.includes("$('kf-specialty-dialog')?.open||busy"));a.ok(css.includes('.kf-profile-role-buttons'));a.ok(css.includes('dialog.kf-specialty-dialog[open]'));console.log('PASS compact role links, separate real career metrics, nationality and responsive specialty dialogs');}

{
 const source=j.slice(j.indexOf('const KF_COACH_ATTRIBUTE_KEYS='),j.indexOf('function coachAttributeEditor('));
 const {coachAttributeDefaults,coachAttributeValues,setCoachAttribute,KF_COACH_ATTRIBUTE_KEYS}=new Function(source+';return {coachAttributeDefaults,coachAttributeValues,setCoachAttribute,KF_COACH_ATTRIBUTE_KEYS};')();
 const defaults=coachAttributeDefaults();
 a.deepEqual(Object.values(defaults),[17,17,17,17,16,16]);
 a.deepEqual(setCoachAttribute(defaults,'tactics',100),defaults);
 const freed=setCoachAttribute(defaults,'tactics',0);
 a.deepEqual(Object.values(freed),[0,17,17,17,16,16]);
 a.deepEqual(Object.values(setCoachAttribute(freed,'preparation',100)),[0,34,17,17,16,16]);
 let values=defaults;
 for(let i=0;i<600;i++){
  const key=KF_COACH_ATTRIBUTE_KEYS[i%6],next=setCoachAttribute(values,key,(i*37)%101);
  for(const other of KF_COACH_ATTRIBUTE_KEYS.filter(k=>k!==key))a.equal(values[other],next[other]);
  a.ok(Object.values(next).reduce((a,b)=>a+b,0)<=100);
  a.ok(Object.values(next).every(x=>Number.isInteger(x)&&x>=0&&x<=100));
  values=next;
 }
 a.deepEqual(coachAttributeValues({tactics:100}),defaults);
 a.ok(j.includes("button('Изменить характеристики'"));a.ok(j.includes("avatar,coachAttributes}"));
 a.ok(j.includes("coachAttributeValues(profile.coachAttributes)"));a.ok(p.includes("kf_coach_attributes($profile['coachAttributes']??null)"));
 a.ok(j.includes('save.disabled=free!==0'));a.ok(css.includes('.kf-attribute-slider'));
 console.log('PASS independent attributes, exact 100-point registration budget and saved ratings');
}
{
 const ref='a'.repeat(24),q={id:ref,kind:'buy',status:'ready'};
 const report={id:'report',status:'ready',players:[{player:{id:'talent'}}]};
 const state={manager:{mail:[
  {id:'contract-start-'+ref,read:false},{id:'contract-ready-'+ref,read:false},
  {id:'scout-a',scoutMission:report.id,scoutPlayer:'talent',read:false},
  {id:'injury-a',read:true}
 ]},store:{contracts:[q]},scoutNetwork:{missions:[report]}};
 const source=j.slice(j.indexOf('function mailSection(m)'),j.indexOf('function sectionBadge('));
 const unread=new Function('world',source+';return sectionUnread;')(state);
 a.equal(unread(['transfers']),1);a.equal(unread(['scouts']),1);a.equal(unread(['medical']),0);
 state.manager.mail[1].read=true;a.equal(unread(['transfers']),0);
 state.manager.mail[1].read=false;q.status='signed';a.equal(unread(['transfers']),0);
 report.players=[];a.equal(unread(['scouts']),0);
 const state2={mine:'team',manager:{mail:[
  {id:'s1-calendar-11-free-team',title:'Бесплатная командная тренировка'},
  {id:'s1-e7-soon-ready-team',title:'До начала матча 2 минуты'}, {id:'s1-e7-result-team',title:'Матч завершён'},
  {id:'friendly-soon-123',title:'Скоро товарищеский матч'}, {id:'staff-s1-e7-team-main',title:'Тренер подготовил состав'},
  {id:'manager-finance-team-1',title:'Финансовый отчёт менеджера'},
  {id:'scout-a',title:'Отчёт скаута'}, {id:'scout-reply-player-2',title:'Ответ футболиста'},
  {id:'transfer-a',title:'Предложение о покупке'}, {id:'contract-ready-'+ref,title:'Контракт готов к подписанию'},
  {id:'contract-start-'+ref,title:'Переговоры начаты'},
  {id:'injury-a',title:'Травма на тренировке'}, {id:'financial-warning-a',title:'Финансовый кризис'},
  {id:'friendly-invite-a',title:'Приглашение на товарищеский матч'}, {id:'admin-account-a',title:'Подарок от администрации'}
 ]},store:{contracts:[{id:ref,kind:'buy',status:'ready'}]}};
 const {clubMailbox,sectionUnread}=new Function('world','mailPriority',source+';return {clubMailbox,sectionUnread};')(state2,()=> 'normal');
 a.deepEqual(clubMailbox(state2.manager.mail).unread.map(m=>m.id),['injury-a','financial-warning-a','friendly-invite-a','admin-account-a']);
 a.equal(sectionUnread(['scouts']),2);a.equal(sectionUnread(['transfers']),2);
 a.equal(sectionUnread(['training','staff']),0);a.equal(sectionUnread(['matches']),1);
 a.ok(clubMailbox(state2.manager.mail).read.some(m=>m.id==='s1-e7-result-team'));
 a.ok(!clubMailbox(state2.manager.mail).read.some(m=>m.id==='scout-a'));
 state2.manager.mail.find(m=>m.id==='scout-a').read=true;
 a.equal(sectionUnread(['scouts']),1);a.ok(clubMailbox(state2.manager.mail).read.some(m=>m.id==='scout-a'));
 state2.mine=null;a.equal(clubMailbox(state2.manager.mail).unread.length,state2.manager.mail.length-1,'free manager mail unchanged');
 console.log('PASS routed badges, superseded negotiation and resolved scout report');
 console.log('PASS important-only inbox, quiet routine history, separate scout and transfer badges, free career unchanged');
}

{a.ok(j.includes("act('xp-spend'"));a.ok(j.includes("Свободный опыт"));a.ok(world.includes("function kf_xp_spend("));a.ok(world.includes("kf_xp_available($p)"));console.log('PASS shared career XP and server-backed specialty upgrades');}


{
 const router=j.slice(j.indexOf('const SECTION_NOTICE_SECTIONS'),j.indexOf('function sectionNotifications('));
 const readCode=j.slice(j.indexOf('let sectionReadVisit='),j.indexOf('function careerInbox('));
 const asTimers=[],calls=[],document={hidden:false};
 const world={mine:'club-a',manager:{mail:[
  {id:'injury-a'},{id:'injury-b',read:true},{id:'injury-c',withdrawn:true},{id:'injury-d',deleted:true},
  {id:'scout-a'},{id:'friendly-a'},{id:'manager-finance-a'}
 ]}};
 const act=async (action,{ids})=>{
  calls.push([action,ids]);
  for(const m of world.manager.mail)if(ids.includes(m.id))m.read=true;
  return true;
 };
 const host=new Function('world','document','act','setTimeout','clearTimeout',
  "let tab='home',authenticated=true,entryPage=false,busy=false;"+router+readCode+
  ';return {open(key){tab=key;acknowledgeOpenSection();},acknowledgeOpenSection};'
 )(world,document,act,f=>{asTimers.push(f);return asTimers.length-1;},i=>{asTimers[i]=null;});
 async function flush(){for(const f of asTimers.splice(0))if(f)await f();}
 (async()=>{
  host.open('medical');await flush();
  a.deepEqual(calls,[['manager-read',['injury-a']]]);
  a.ok(!world.manager.mail.find(m=>m.id==='scout-a').read);
  world.manager.mail.push({id:'injury-next'});
  host.acknowledgeOpenSection();await flush();
  a.equal(calls.length,1);
  host.open('stadium');await flush();
  a.ok(!world.manager.mail.find(m=>m.id==='manager-finance-a').read);
  document.hidden=true;host.open('scouts');await flush();
  a.equal(calls.length,1);
  document.hidden=false;host.acknowledgeOpenSection();await flush();
  a.deepEqual(calls.at(-1),['manager-read',['scout-a']]);
  host.open('matches');host.open('finance');await flush();
  a.deepEqual(calls.at(-1),['manager-read',['manager-finance-a']]);
  a.ok(!world.manager.mail.find(m=>m.id==='friendly-a').read);
  host.open('medical');await flush();
  a.deepEqual(calls.at(-1),['manager-read',['injury-next']]);
  world.mine=null;host.open('matches');await flush();
  a.ok(!world.manager.mail.find(m=>m.id==='friendly-a').read);
  a.ok(!j.includes('function sectionNoticePanel('));a.ok(!j.includes('function openSectionNotices('));
  a.ok(j.includes('syncCareerWindow();acknowledgeOpenSection();'));
  a.ok(j.includes('tournamentInvites(my);root.append(my)'));
  console.log('PASS section-specific read acknowledgement, no redundant dialogs and retained invitations');
 })().catch(e=>{console.error(e);process.exitCode=1;});
}

{const source=j.slice(j.indexOf('function careerRole()'),j.indexOf('function purchaseQuantity('));const world={store:{profession:'coach',wallet:null,employment:{job:{salaryKC:20}}},manager:{wallet:325,contract:{salary:100}}};const roleHelpers=new Function('world','marketMoney','stadiumNumber',source+';return {clubCanAfford,clubMoneyLabel,clubMoneyText};')(world,n=>n+' KC',n=>String(n||0));a.equal(roleHelpers.clubCanAfford(1000000),true);a.equal(roleHelpers.clubMoneyLabel(),'Накопленная зарплата');a.equal(roleHelpers.clubMoneyText(),'325');world.store.profession='manager';world.store.wallet=10;a.equal(roleHelpers.clubCanAfford(11),false);a.equal(roleHelpers.clubMoneyText(),'10 KC');console.log('PASS role-specific salary and budget display, coach approval without budget restriction');}

{for(const feature of ['function scoutHiredCount(','function scoutCapacity(','function reserveMoveButton(','function quickSaleButton(','function contractPlayerCard(','store-categories',"['coach','manager','president']"])a.ok(j.includes(feature),feature);for(const style of ['.kf-store-group','.kf-contract-player','.kf-quick-sale-button','.kf-profile-role-buttons'])a.ok(css.includes(style),style);console.log('PASS career expansion interface and adaptive group styles');}

a.ok(j.includes('kf-awaiting-fixture')&&j.includes('Поручить тренеру состав и тактику')&&j.includes('continue:!live.pause'));
a.ok(j.includes('if(scoutCapacity().instant)')&&j.includes('ratingBand:s.ratingBand')&&j.includes('function scoutRatingControls(')&&!j.includes('for(const t of scoutChoices)')&&!j.includes('Продажа и аренда пока доступны только для основной команды.'));
console.log('PASS fixture placeholder, tactics lock, continue and academy interface');

a.ok(j.includes('kf-roster-tabs')&&j.includes('swap:choice?.value')&&j.includes('trainingGain(p,k)')&&css.includes('.kf-reserve-choice'));

{
 const academyFixture=Function('world',j.slice(j.indexOf('function academyFixture('),j.indexOf('function academyActions('))+';return academyFixture');
 const match={home:'club',away:'other',hg:null},world={academyEvent:{matches:[match],day:3},academy:{next:{day:8}},calendar:{day:3}};
 a.equal(academyFixture(world)('club').next.day,3);
 world.academyEvent.complete=true;
 a.equal(academyFixture(world)('club').next.day,8);
 a.ok(j.includes("button('Академия',()=>navigateClub('academy',false)")&&!j.includes("['Академия','academy',false]"));
}

a.ok(j.includes("(academy?'Академия · 6–14 лет':youth?")&&j.includes("node('p','restored-fixture-label',label)"));
a.ok(j.includes("next?[club(next.home),club(next.away)]:[own,null]"));
a.ok(j.includes("'Соперник уточняется'")&&j.includes("'Ожидаем расписание'"));
a.ok(j.includes("actions.insertBefore(training,quick.nextSibling)")&&css.includes("grid-template-columns:repeat(3,minmax(0,1fr))"));
for(const name of ['fixture-stadium','fixture-calendar','fixture-clock','fixture-play','fixture-calculator'])a.ok(fs.existsSync('public/assets/icons/'+name+'.svg'),name);
console.log('PASS next-match stadium assets, real club names and unknown-opponent state');

a.ok(j.includes("action:'academy-hire',selection:quote")&&j.includes("if(shopGroup==='staff'){if(world.academy)academyStaff(grid,world.academy,true,true);scoutShop(grid);doctorShop(grid);}"));
a.ok(j.includes('function dashboardPages(')&&css.includes('.kf-dash-pages'));

a.ok(!j.includes('staffPager(')&&!j.includes('staffWindowPages('));
a.ok(j.includes('dashboardStaffEntries(d)')&&css.includes('.staff-workspace-personnel{display:flex'));
console.log('PASS separate club personnel widget and management directory');

a.ok(css.includes('--staff-height:92dvh')&&css.includes('--staff-height:97dvh'));
a.ok(css.includes('.staff-work-window[open] #online-content')&&css.includes('grid-template-rows:minmax(max-content,7%) minmax(0,1fr)'));
a.ok(!css.includes('max-height:clamp(150px,22dvh,310px)'));
console.log('PASS responsive personnel window and content sizing');

{
 const source=j.slice(j.indexOf('function fitDashboardGrid('),j.indexOf('function setupDashboardFit('));
 for(const [width,height] of [[1920,928],[1366,650],[1101,490]]){
  const cards=Array.from({length:7},()=>({classList:{add(){},remove(){}}}));
  const grid={isConnected:true,style:{removeProperty(){}},querySelectorAll:()=>cards,
   closest:()=>null,getBoundingClientRect:()=>({top:150}),clientHeight:height-150,
   classList:{remove(){},add(){}}};
  const seen=[];
  const fit=Function('CSS','document','window','matchMedia','resetDashboardPanel','fitDashboardPanel','dashboardPages',source+';return fitDashboardGrid')(
   {supports:()=>true},{querySelector:()=>null},{scrollY:0},()=>({matches:width>=1101}),()=>{},panel=>{seen.push(panel);return panel!==cards[5]},()=>a.fail('Desktop switched to single card'));
  fit(grid);a.deepEqual(seen,cards);
 }
 console.log('PASS seven desktop panels with overflowing staff');
}

{
 const layout=Function(j.slice(j.indexOf('function staffTeamLayout('),j.indexOf('function staffRosterRow('))+';return staffTeamLayout')();
 const groups=[{count:7,common:true},{count:3},{count:2}];
 for(const [w,h,full] of [[254,113,false],[290,233,false],[290,480,true],[880,236,true],[650,155,false]]){
  const out=layout(w,h,groups,full);
  a.ok(out.capacity.every(x=>x>=1));
  const section=out.capacity.map((n,i)=>out.inline?out.line:out.heading+4+n*out.line+(n-1)*4+(out.common&&groups[i].common?16:0));
  const used=out.columns===1?section.reduce((n,x)=>n+x,0)+12:Math.max(...section);
  a.ok(used<=h,JSON.stringify({w,h,out,used}));
  if(h===113){a.equal(out.inline,true);a.ok(out.line>=30);}

 }
 const widget=j.slice(j.indexOf('function dashboardStaffAssignments('),j.indexOf('function staffDetails('));
 a.match(widget,/staffDetails\(e.label,null,\{role:e.role,data:e.data\}\)/);
 a.doesNotMatch(widget,/staffTabBar|staffTeamLists|staffTeamCursor/);
 a.match(widget,/if\(scope==='academy'&&world\.mine&&world\.academy\)\{\s+for\(const offer of academyStaffOffers\(world\.academy\)\)/);
 a.match(css,/\.kf-staff-teams\.kf-ac-staff[^}]+overflow:clip/s);
 a.match(css,/\.kf-dashboard-staff-list\s*\{[^}]+overflow:visible/s);
 a.match(j,/kf-staff-line-badge restored-player-avatar/);
 a.match(j,/kf-team-staff-end restored-youth-rating/);
 a.match(j,/kf-staff-line','restored-youth-player/);
 a.match(css,/\.restored-player-avatar\{[^}]+border-radius:50%/s);
 a.match(widget,/body\.append\(staffRosterRow\(entry\)\)/);
 a.ok(j.includes("dashboardStaff(grid,d,dashboardYouth?'youth':'main')")&&j.includes("dashboardStaff(grid,world.development,'academy')"));
 console.log('PASS full directory pagination and academy-style dashboard identities');
}

{
 const fn=Function(j.slice(j.indexOf('function homeStaffLayout('),j.indexOf('function fitHomeStaff('))+';return homeStaffLayout')();
 const cases=[[240,180,5,false],[235,165,6,false],[235,118,101,false],[290,322,6,true],[530,115,6,true],[275,290,2,true],[290,122,0,true]];
 for(const [w,h,n,touch] of cases){
  const p=fn(w,h,n,touch),lines=Math.max(1,Math.min(Math.ceil(n/p.cols),p.capacity/p.cols));
  a.ok(p.capacity>=1&&p.cols>=1&&p.share>0&&lines*p.share<=100.001);
  const served=[];
  for(let start=0;start<n;start+=p.capacity)for(let i=start;i<Math.min(n,start+p.capacity);i++)served.push(i);
  a.deepEqual(served,Array.from({length:n},(_,i)=>i));
 }
 a.equal(fn(235,165,6).capacity,6);a.equal(fn(290,322,6,true).capacity,6);
 a.ok(fn(235,118,101).capacity<101);a.equal(fn(530,115,6,true).cols,2);
 a.doesNotMatch(j+css,/dashboard-staff-page-flow/);
 a.match(css,/grid-auto-rows:minmax\(0,var\(--home-staff-row,20%\)\)/);
 console.log('PASS percentage rows fit the available panel; long rosters have no missing or duplicated entries');
}

{
 const month=Function(j.slice(j.indexOf('function calendarMonthDays('),j.indexOf('function clubMonth('))+';return calendarMonthDays')();
 a.equal(month('2024-01-01',0,1).count,29);
 a.equal(month('2024-01-01',0,1).lead,3);
 a.equal(month('2024-01-01',0,-1).start,-31);
 a.ok(!j.includes("shopGroup='all'"));
 a.ok(j.includes('function clubMonth(')&&css.includes('.kf-month-grid'));
 console.log('PASS full month calendar, role navigation and shop categories');
}

a.ok(j.includes('staffDirectory(staff);content.append(staff)')&&css.includes('.staff-workspace-personnel:nth-child(2){overflow:hidden'));
{
 const router=j.slice(j.indexOf('function mailSection(m)'),j.indexOf('function sectionNotifications('));
 const classify=new Function('world',router+';return mailSection;')({event:{id:'s1-e7',type:'super'},results:[{id:'s1-e5',type:'cup'}],extraTournaments:[{id:'tournament-1',stages:[{id:'s1-e8'}]}],store:{contracts:[]}});
 for(const [m,target] of [[{id:'s1-calendar-11-free-kf-5-01'},'training'],[{id:'s1-e5-result-club'},'cup'],[{id:'s1-e7-soon-ready-club'},'super'],[{id:'s1-e8-result-club'},'extra:tournament-1'],[{id:'bank-closed-x'},'bank'],[{id:'unrelated',title:'Тренировка, матч, кубок'},null],[{id:'s1-calendar-22-soon-club',sectionTarget:'cup'},'cup']])a.equal(classify(m),target);
 console.log('PASS exact notification target routing, historical fixture and bank categories, no guessing from titles');
}

{
 // A long-running club had 66 unread but resolved injury reports. Reloading
 // hides those alerts without deleting the journal or hiding real current work.
 const old=Array.from({length:66},(_,n)=>({id:'injury-old'+n+'-p'+n,title:'Травма в матче',read:false})),
  current={id:'injury-new-p0',title:'Травма на тренировке',read:false},
  ref='b'.repeat(24),expired='c'.repeat(24),
  mail=[...old,current,
   {id:'staff-request-old',title:'Согласование',read:false},
   {id:'board-in-old',title:'Запрос',read:false},
   {id:'s9-calendar-3-free-team',title:'Бесплатная командная тренировка',read:false},
   {id:'legacy-routine',title:'Матч завершён',read:false},
   {id:'financial-warning-team-9-100',title:'Финансовый кризис',read:false},
   {id:'scout-old',scoutMission:'gone',read:false},
   {id:'scout-reply-new',scoutMission:'live',scoutPlayer:'p2',read:false},
   {id:'transfer-'+expired,read:false},{id:'transfer-'+ref,read:false},
   {id:'admin-account-a',title:'Решение администрации',read:false},
   {id:'graduate-p3',title:'Выпускник академии',read:false}];
 const state={mine:'team',season:10,manager:{mail},development:{injuries:{p0:{key:'new'}},graduates:[{player:{id:'p3'}}],main:[],youth:[]},
   store:{contracts:[],staffRequests:[],leadership:{requests:[]}},scoutNetwork:{missions:[{id:'live',status:'ready',players:[{player:{id:'p2'}}]}]},
   transfers:[{id:ref,seller:'team',status:'pending'},{id:expired,seller:'team',status:'closed'}]};
 const source=j.slice(j.indexOf('function mailSection(m)'),j.indexOf('function headerMenuGroup('));
 const {clubMailbox,sectionBadge,sectionNotifications}=new Function('world','node',source+';return {clubMailbox,sectionBadge,sectionNotifications};')(state,(_tag,_class,text)=>({text,setAttribute(){}}));
 const badge=keys=>{const out=[];sectionBadge({classList:{add(){}},append(x){out.push(x.text)}},keys);return out;};
 a.deepEqual(badge(['medical','training','staff','leadership','manager']),[]);
 a.deepEqual(badge(['matches','cup','super']),[]);
 a.deepEqual(badge(['scouts']),['1']);a.deepEqual(badge(['transfers']),['1']);
 a.deepEqual(sectionNotifications('medical').map(m=>m.id),[current.id]);
 const box=clubMailbox(mail);
 a.deepEqual(box.unread.map(m=>m.id),[current.id,'admin-account-a','graduate-p3']);
 for(const m of old){a.ok(box.read.some(x=>x.id===m.id&&x.read));a.equal(m.read,false);}
 a.ok(box.read.some(m=>m.id==='transfer-'+expired));a.ok(box.read.some(m=>m.id==='scout-old'));
 state.development.injuries={};a.equal(sectionNotifications('medical').length,0);
 a.deepEqual(badge(['scouts']),['1']);a.deepEqual(badge(['transfers']),['1']);
 console.log('PASS 66 historical club notices cleared from badges on reload; active alerts and independent scout/transfer counts preserved');
}
