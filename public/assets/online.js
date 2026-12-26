'use strict';
(()=>{const $=id=>document.getElementById(id),node=(tag,cls='',text='')=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!==''&&text!==undefined)e.textContent=String(text);return e;};
let labels={1:'Высший дивизион',2:'Первый дивизион',3:'Второй дивизион',4:'Третий дивизион',5:'Лига претендентов'},titles={playoff:'Стыковые матчи',league:'Чемпионат',cup:'Кубок KH',super:'Суперкубок KHAIB'},params=new URLSearchParams(location.search);const embedded=params.get('embed')==='1';document.body.classList.toggle('online-store-embedded',embedded);
let rosterLoading='';let tab=embedded?'shop':['academy','academy-match','league','cup','super','players','matches','shop','manager','squad','youth','medical','transfers','scouts','home','extra','matchday','inbox','inbox-history','training','leadership','stadium','hotel','finance','bank','staff'].includes(params.get('tab'))?params.get('tab'):'home',level=5,selected='',roster=null,rosterId='',version=null,session='',csrf=null,world=null,busy=false,serverOffset=0,loaded=false,authenticated=false,style='balanced';
const content=$('online-content'),eventBody=$('online-event-body');let entryHandled=false,foundDraft=null,entryIntent='',catalogQuery='',catalogLevel='0';
const entryPage=({'/create-club.html':'create','/manager-register.html':'manager','/club-catalog.html':'catalog'})[location.pathname]||'';
if(!entryPage&&!embedded){const header=document.querySelector('.shell-header');if(header){const extra=document.createElement('div');extra.className='restored-club-header';extra.id='restored-club-header';extra.hidden=true;header.append(extra);}}
function finishCareerBoot(){document.body.classList.remove('career-booting','career-boot-error');const boot=$('career-boot');if(boot)boot.hidden=true;}
function failCareerBoot(error){const title=$('career-boot-title'),message=$('career-boot-message'),retry=$('career-boot-retry');if(title)title.textContent='Не удалось подключиться';if(message)message.textContent=error?.message||'Проверь подключение к интернету.';if(retry){retry.hidden=false;retry.onclick=e=>{e.preventDefault();retry.hidden=true;document.body.classList.remove('career-boot-error');title.textContent='Загрузка клуба…';message.textContent='Повторное подключение к серверу.';refresh(true);};}document.body.classList.add('career-boot-error');}
function careerModalUrl(value,team=null,id=null){if(entryPage||embedded||!authenticated||!world?.mine)return;const u=new URL(location.href);if(value){u.searchParams.set('window',value);u.searchParams.set('windowTeam',overviewTeam(team));if(id)u.searchParams.set('windowClub',id);else u.searchParams.delete('windowClub');}else for(const k of ['window','windowTeam','windowClub'])u.searchParams.delete(k);history.replaceState(null,'',u);}
function rememberCareerModal(d,value,youth,id=null){careerModalUrl(value,youth,id);d.addEventListener('close',()=>{const u=new URL(location.href);if(u.searchParams.get('window')===value&&(!id||u.searchParams.get('windowClub')===id))careerModalUrl(null);});}
function restoreCareerModal(){if(!authenticated||!world?.mine||entryPage||embedded)return;const u=new URL(location.href),view=u.searchParams.get('window'),y=u.searchParams.get('windowTeam')==='youth';if(view==='tactics')openClubTactics(y);else if(view==='club'&&club(u.searchParams.get('windowClub')))openClubOverview(u.searchParams.get('windowClub'),u.searchParams.get('windowTeam'));else if(view)careerModalUrl(null);}
const draftKey='kf-founder-draft-v3';
const entryUrl=(kind,mode='market',auth='register')=>kind==='catalog'?'/online.html?tab=manager':'/manager-register.html?mode='+encodeURIComponent(mode==='create'?'market':mode)+'&auth='+encodeURIComponent(auth);
function loadFoundDraft(){try{const d=JSON.parse(sessionStorage.getItem(draftKey)||'null');return d&&typeof d.name==='string'&&typeof d.city==='string'&&typeof d.club==='string'&&d.crest&&typeof d.crest==='object'?d:null;}catch{return null;}}
function saveFoundDraft(d){sessionStorage.setItem(draftKey,JSON.stringify(d));}
function clearFoundDraft(){foundDraft=null;try{sessionStorage.removeItem(draftKey);}catch{}}
if(entryPage)foundDraft=loadFoundDraft();
function goEntry(kind,mode='market',auth='register'){location.assign(entryUrl(kind,mode,auth));}
function entryReturn(){location.assign('/');}
function startEntryPage(){labels=world.store?.divisionNames||labels;clearFoundDraft();if(entryPage==='create'&&authenticated&&world.store?.canFound){openFoundClub();return;}if(world.mine){location.replace('/online.html?tab=home');return;}if(authenticated){location.replace('/online.html?tab=manager');return;}if(entryPage==='create'||entryPage==='catalog'){location.replace(entryUrl('manager','market'));return;}entryIntent=params.get('mode')==='login'?'':'market';openAuth(params.get('auth')!=='login'&&params.get('mode')!=='login');}
if(!entryPage&&!embedded){const legacy=params.get('entry');if(legacy==='create'){location.replace(entryUrl('create'));return;}if(legacy==='market'||legacy==='register'){location.replace(entryUrl('manager','market'));return;}if(legacy==='login'){location.replace(entryUrl('manager','login','login'));return;}}
// The shared season has public views, but a guest must never be shown a career inbox.
const privateCareerTabs=new Set(['home','manager','inbox','inbox-history','staff','squad','youth','academy','academy-match','medical','scouts','leadership','finance','training','hotel','stadium','bank','matchday']);
let leavingForHome=false,memberProbe=null;
function needsCareerSession(view=tab){return !entryPage&&(authenticated||privateCareerTabs.has(view));}
function leaveCareerForHome(){
 if(leavingForHome)return;
 leavingForHome=true;
 // Do not put an expired private route back into the browser's Back stack.
 if(embedded){try{if(parent!==window&&parent.location.origin===location.origin){parent.location.replace('/');return;}}catch{}}
 location.replace('/');
}
function redirectSignedOut(data){
 if(data?.authenticated!==false||!needsCareerSession())return false;
 leaveCareerForHome();return true;
}
function recheckCareerSession(){
 if(!authenticated||entryPage||leavingForHome)return Promise.resolve(false);
 if(!memberProbe)memberProbe=onlineJson('/api/world.php?action=entry')
  .then(({ok,data})=>ok&&data?.ok&&!redirectSignedOut(data)&&data.authenticated===true,()=>false)
  .finally(()=>{memberProbe=null;});
 return memberProbe;
}
async function resumeCareer(){
 if(entryPage||leavingForHome)return;
 if(authenticated&&!(await recheckCareerSession()))return;
 await refresh(true);
 if(authenticated&&!leavingForHome)acknowledgeOpenSection();
}
async function onlineJson(url,options={},wait=12000){
 const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),wait);
 try{
  const response=await fetch(url,{credentials:'same-origin',cache:'no-store',...options,signal:controller.signal});
  const data=await response.json();
  // A 403 can also be an ordinary role or CSRF refusal. Only a confirmed guest exits.
  if((response.status===401||response.status===403)&&authenticated&&!entryPage&&url!=='/api/world.php?action=entry')await recheckCareerSession();
  return {ok:response.ok,data};
 }finally{clearTimeout(timeout);}
}
async function accountAction(action,data){
 const result=await onlineJson('/api/account.php?action='+encodeURIComponent(action),{
  method:'POST',headers:{'Content-Type':'application/json',...(window.chrome?.webview?{'X-Khaib-Desktop':'1'}:{})},body:JSON.stringify(data)
 });
 if(!result.ok||!result.data.ok)throw Error(result.data.error||'Ошибка аккаунта');
 return result.data;
}
function entrySteps(f,mode,step){const bar=node('div','entry-stepper online-entry-steps');for(const [i,label] of (mode==='create'?['Создание клуба','Президент']:['Тренер','Личный профиль']).entries()){if(i)bar.append(node('i'));const part=node('span',i+1===step?'current':i+1<step?'done':'');part.append(node('b','',i+1<step?'✓':'0'+(i+1)),node('span','',label));bar.append(part);}f.append(bar);}
function entrySection(parent,title,icon){const h=node('div','entry-section-title');h.append(tileIcon(icon),node('strong','',title));parent.append(h);}
function entrySelect(parent,title,options,value){const l=node('label','',title),s=node('select');for(const [v,t] of options){const o=node('option','',t);o.value=v;s.append(o);}s.value=value;l.append(s);parent.append(l);return s;}
function entryCountryFlag(code){return code==='OTHER'?node('span','scout-flag','◎'):scoutFlag(code);}
const ENTRY_COUNTRY_CODES='AD AE AF AG AL AM AO AR AT AU AZ BA BB BD BE BF BG BH BI BJ BN BO BR BS BT BW BY BZ CA CD CF CG CH CI CL CM CN CO CR CU CV CY CZ DE DJ DK DM DO DZ EC EE EG ER ES ET FI FJ FM FR GA GB GD GE GH GM GN GQ GR GT GW GY HN HR HT HU ID IE IL IN IQ IR IS IT JM JO JP KE KG KH KI KM KN KP KR KW KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MG MH MK ML MM MN MR MT MU MV MW MX MY MZ NA NE NG NI NL NO NP NR NZ OM PA PE PG PH PK PL PS PT PW PY QA RO RS RU RW SA SB SC SD SE SG SI SK SL SM SN SO SR SS ST SV SY SZ TD TG TH TJ TL TM TN TO TR TT TV TW TZ UA UG US UY UZ VA VC VE VN VU WS XK YE ZA ZM ZW'.split(' ');
function entryCountryPicker(parent,title,options,value){
 const field=node('div','entry-citizenship'),caption=node('span','',title),select=node('select'),trigger=node('button','entry-citizenship-trigger');
 const common=options.filter(([code])=>code!=='OTHER'),names=new Map(common),all=ENTRY_COUNTRY_CODES.map(code=>[code,names.get(code)||scoutCountry(code)]).sort((a,b)=>a[1].localeCompare(b[1],'ru'));
 select.hidden=true;select.tabIndex=-1;select.setAttribute('aria-hidden','true');
 for(const [code,name] of all){const opt=node('option','',name);opt.value=code;select.append(opt);}
 select.value=value;trigger.type='button';trigger.setAttribute('aria-haspopup','dialog');trigger.setAttribute('aria-expanded','false');
 function refresh(){const name=select.selectedOptions[0]?.text||'';trigger.replaceChildren(entryCountryFlag(select.value),node('span','',name),node('span','','⌄'));trigger.setAttribute('aria-label',title+': '+name);}
 trigger.onclick=()=>{
  const dialog=node('dialog','entry-citizenship-dialog'),head=node('header','entry-citizenship-dialog-head'),heading=node('div'),h=node('h2','',title),close=node('button','button secondary compact entry-citizenship-close','Закрыть'),body=node('div','entry-citizenship-body'),search=node('input','scout-country-search'),count=node('p','entry-citizenship-count'),grid=node('div','scout-country-grid'),tools=node('div','entry-citizenship-tools'),back=node('button','button secondary compact','← Основные страны'),pager=node('div','entry-citizenship-pager'),prev=node('button','button secondary compact','← Назад'),next=node('button','button secondary compact','Далее →'),pageLabel=node('span');
  let full=!names.has(select.value),page=0;const pageSize=20;
  h.id='entry-citizenship-heading';dialog.setAttribute('aria-labelledby',h.id);heading.append(node('p','eyebrow','KHAIB FOOTBALL / ПРОФИЛЬ'),h);close.type='button';close.onclick=()=>dialog.close();head.append(heading,close);
  search.type='search';search.placeholder='Поиск по всем странам…';search.setAttribute('aria-label','Поиск страны');count.setAttribute('role','status');pageLabel.setAttribute('aria-live','polite');
  for(const b of [back,prev,next])b.type='button';
  function drawCountries(){const q=search.value.trim().toLocaleLowerCase('ru');const catalog=full||!!q;const rows=(catalog?all:common).filter(([code,name])=>!q||code.toLowerCase().includes(q)||name.toLocaleLowerCase('ru').includes(q)),pages=Math.max(1,Math.ceil(rows.length/pageSize));page=Math.max(0,Math.min(page,pages-1));grid.replaceChildren();h.textContent=catalog?'Все страны мира':title;back.hidden=!catalog;count.textContent=rows.length?(catalog?'Найдено: ':'Основные страны: ')+rows.length:'Страны не найдены';
   for(const [code,name] of rows.slice(page*pageSize,(page+1)*pageSize)){const b=node('button','button secondary scout-country'),label=node('span','scout-country-text'),check=node('span','scout-country-check','✓');b.type='button';b.dataset.country=code;b.setAttribute('aria-pressed',String(select.value===code));label.append(node('strong','',name),node('small','',code));check.setAttribute('aria-hidden','true');b.append(entryCountryFlag(code),label,check);b.onclick=()=>{select.value=code;refresh();select.dispatchEvent(new Event('input',{bubbles:true}));dialog.close();};grid.append(b);}
   if(!catalog){const more=node('button','button secondary entry-country-more'),label=node('span','scout-country-text');more.type='button';label.append(node('strong','','Другая страна'),node('small','','Все '+all.length+' стран и территорий'));more.append(entryCountryFlag('OTHER'),label,node('span','','→'));more.onclick=()=>{full=true;page=0;drawCountries();search.focus();};grid.append(more);}
   pager.hidden=pages<=1;prev.disabled=page===0;next.disabled=page===pages-1;pageLabel.textContent=(page+1)+' / '+pages;
  }
  back.onclick=()=>{full=false;page=0;search.value='';drawCountries();search.focus();};prev.onclick=()=>{page--;drawCountries();if(prev.disabled)next.focus();};next.onclick=()=>{page++;drawCountries();if(next.disabled)prev.focus();};
  search.addEventListener('input',()=>{page=0;drawCountries();});search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();grid.querySelector('button.scout-country')?.click();}});
  tools.append(back,count);pager.append(prev,pageLabel,next);body.append(search,tools,grid,pager);dialog.append(head,body);document.body.append(dialog);drawCountries();
  dialog.addEventListener('close',()=>{trigger.setAttribute('aria-expanded','false');dialog.remove();if(trigger.isConnected)trigger.focus();},{once:true});
  trigger.setAttribute('aria-expanded','true');dialog.showModal();search.focus();
 };
 field.append(caption,select,trigger);parent.append(field);refresh();return select;
}
function entryAvatar(id,suit=false){const i=Number(id.split('-')[1])-1,skin=['#e4af86','#b97c54','#8a543e','#f1c9a1'][i%4],hair=['#29201c','#3b3028','#6b4931','#514340'][Math.floor(i/4)],bg=['#315543','#35495a','#61503e','#4c405d'][Math.floor(i/4)],shirt=['#22352a','#293e52','#5b4936','#41414c'][i%4],c=node('canvas');c.width=c.height=96;const x=c.getContext('2d');x.fillStyle=bg;x.fillRect(0,0,96,96);x.fillStyle=shirt;x.beginPath();x.ellipse(48,90,38,25,0,0,Math.PI*2);x.fill();x.fillStyle=skin;x.fillRect(40,57,16,17);x.beginPath();x.ellipse(48,40,22,27,0,0,Math.PI*2);x.fill();x.fillStyle=hair;x.beginPath();x.ellipse(48,23,23,12+(i%4)*2,0,Math.PI,Math.PI*2);x.lineTo(69,36);x.lineTo(60,25);x.lineTo(28,36);x.closePath();x.fill();x.fillStyle='#2b2020';for(const a of [40,56]){x.beginPath();x.arc(a,41,2,0,Math.PI*2);x.fill();}x.strokeStyle='#875b50';x.lineWidth=2;x.beginPath();x.moveTo(43,53);x.lineTo(53,53);x.stroke();if(suit){x.fillStyle='#f1f1e9';x.beginPath();x.moveTo(35,70);x.lineTo(61,70);x.lineTo(48,93);x.closePath();x.fill();x.fillStyle='#17222c';x.beginPath();x.moveTo(35,69);x.lineTo(48,93);x.lineTo(29,81);x.closePath();x.fill();x.beginPath();x.moveTo(61,69);x.lineTo(48,93);x.lineTo(67,81);x.closePath();x.fill();x.fillStyle='#9f4950';x.beginPath();x.moveTo(48,72);x.lineTo(52,79);x.lineTo(48,90);x.lineTo(44,79);x.closePath();x.fill();}return c;}
const KF_COACH_ATTRIBUTE_KEYS=['tactics','preparation','motivation','youth','discipline','analysis'];
function coachAttributeDefaults(){return Object.fromEntries(KF_COACH_ATTRIBUTE_KEYS.map((k,i)=>[k,i<4?17:16]));}
function coachAttributeValues(raw){
 if(!raw||KF_COACH_ATTRIBUTE_KEYS.some(k=>!Number.isInteger(raw[k])||raw[k]<0||raw[k]>100)||KF_COACH_ATTRIBUTE_KEYS.reduce((n,k)=>n+raw[k],0)!==100)return coachAttributeDefaults();
 return Object.fromEntries(KF_COACH_ATTRIBUTE_KEYS.map(k=>[k,raw[k]]));
}
function setCoachAttribute(values,key,target){
 if(!KF_COACH_ATTRIBUTE_KEYS.includes(key)||!Number.isFinite(Number(target)))return values;
 const otherPoints=KF_COACH_ATTRIBUTE_KEYS.reduce((sum,k)=>sum+(k===key?0:values[k]),0);
 return {...values,[key]:Math.max(0,Math.min(100-otherPoints,Math.round(Number(target))))};
}
function coachAttributeEditor(initial,onSave,trigger){
 if($('kf-coach-attribute-editor')?.open)return;
 let values=coachAttributeValues(initial);
 const d=node('dialog','kf-specialty-dialog kf-coach-attribute-editor'),head=node('header','kf-specialty-dialog-head'),title=node('div'),h=node('h2','','Характеристики тренера'),close=button('Закрыть ×',()=>d.close(),true),body=node('div','kf-specialty-dialog-body'),summary=node('div','kf-attribute-budget'),total=node('strong'),rows=node('div','kf-attribute-rows'),footer=node('div','kf-attribute-actions'),reset=button('Сбросить',()=>{values=coachAttributeDefaults();draw();},true),save=button('Применить',()=>{if(Object.values(values).reduce((a,b)=>a+b,0)!==100)return;onSave({...values});d.close();});
 d.id='kf-coach-attribute-editor';d.dataset.specialty='coach';h.id='kf-coach-attribute-title';d.setAttribute('aria-labelledby',h.id);title.append(node('small','kf-profile-kicker','KHAIB FOOTBALL / СОЗДАНИЕ ТРЕНЕРА'),h);head.append(title,close);summary.append(node('span','','Стартовый запас · 100 очков'),total);total.setAttribute('aria-live','polite');
 const controls=KF_COACH_ATTRIBUTE_KEYS.map((key,i)=>{
  const [icon,label,desc]=KF_PROFILE_SPECIALTIES.coach.skills[i],row=node('label','kf-attribute-row'),top=node('div','kf-attribute-top'),copy=node('div'),number=node('strong'),input=node('input','kf-attribute-slider');
  copy.append(node('strong','',label),node('small','muted',desc));top.append(tileIcon(icon),copy,number);input.type='range';input.min='0';input.max='100';input.step='1';input.setAttribute('aria-label',label);
  input.addEventListener('input',()=>{values=setCoachAttribute(values,key,input.value);draw();});row.append(top,input);rows.append(row);return {key,number,input};
 });
 function draw(){const free=100-Object.values(values).reduce((a,b)=>a+b,0);total.textContent='Свободно '+free;save.disabled=free!==0;for(const {key,number,input} of controls){number.textContent=values[key];input.value=String(values[key]);input.style.setProperty('--attribute-fill',values[key]+'%');input.dataset.staffSkill=staffSkillBand(values[key]);input.setAttribute('aria-valuetext',values[key]+' из 100');}}
 footer.append(reset,save);body.append(summary,node('p','muted small','Уменьшите любой навык, чтобы освободить очки. Распределите все 100 очков перед сохранением.'),rows,footer);d.append(head,body);document.body.append(d);draw();
 d.addEventListener('close',()=>{d.remove();if(trigger?.isConnected)trigger.focus();},{once:true});d.showModal();close.focus();
}
function openAuth(register=false){if(entryPage!=='manager'){goEntry('manager',register?'market':'login',register?'register':'login');return;}let login,password,repeat,first,last,age,country,avatar='manager-1';let coachAttributes=coachAttributeDefaults();const mode='market',draft=null;storeDialog(register?(draft?'Создание президента клуба':'Создание тренера'):'Вход в карьеру',f=>{if(register||draft)entrySteps(f,mode,mode==='create'?2:1);if(draft){const summary=node('div','entry-draft-summary');summary.append(clubCrest({name:draft.name,color:draft.color,crest:draft.crest}),node('div','',draft.name+' · '+draft.city),button('Изменить',()=>goEntry('create'),true));f.append(summary);}const layout=node('div','entry-form-layout'),fields=node('div','entry-form-fields'),side=node('div','entry-profile-preview');layout.append(fields);f.append(layout);if(register){entrySection(fields,'01 / Личные данные','chess-knight');const personal=node('div','entry-fields-grid');fields.append(personal);first=storeField(personal,'Имя','text');last=storeField(personal,'Фамилия','text');age=storeField(personal,'Возраст персонажа','number','30');age.min=18;age.max=80;first.required=last.required=age.required=true;first.maxLength=last.maxLength=40;country=entryCountryPicker(personal,'Спортивное гражданство',[['RU','Россия'],['AZ','Азербайджан'],['AM','Армения'],['BY','Беларусь'],['GE','Грузия'],['KZ','Казахстан'],['KG','Кыргызстан'],['TJ','Таджикистан'],['TR','Турция'],['UZ','Узбекистан'],['BR','Бразилия'],['AR','Аргентина'],['DE','Германия'],['ES','Испания'],['FR','Франция'],['IT','Италия'],['GB','Великобритания'],['PT','Португалия'],['OTHER','Другая / не указана']],'RU');entrySection(fields,draft?'02 / Внешность президента':'02 / Внешность тренера','star');const avatars=node('div','entry-avatar-grid'),preview=node('div','entry-avatar-preview'),previewName=node('h3','',draft?'Новый президент':'Новый тренер'),previewMeta=node('p','muted'),initialRank=node('div','entry-initial-rank');initialRank.dataset.staffTier='red';const rankHeading=node('div','entry-initial-rank-heading');rankHeading.append(tileIcon('star'),node('strong','','Уровень 1'));const rankTrack=node('div','entry-initial-rank-track');rankTrack.append(node('i'));initialRank.append(rankHeading,rankTrack,node('small','muted','100 XP · уровень 1 · следующий уровень при 200 XP'));const draw=()=>{preview.replaceChildren(entryAvatar(avatar,!!draft));previewName.textContent=[first.value.trim(),last.value.trim()].filter(Boolean).join(' ')||(draft?'Новый президент':'Новый тренер');previewMeta.classList.add('entry-citizenship-meta');previewMeta.replaceChildren(entryCountryFlag(country.value),node('span','',(country.selectedOptions[0]?.text||'')+' · '+age.value+' лет'));for(const b of avatars.children)b.setAttribute('aria-pressed',String(b.dataset.avatar===avatar));};for(let i=1;i<=16;i++){const id='manager-'+i,b=node('button','entry-avatar-option');b.type='button';b.dataset.avatar=id;b.setAttribute('aria-label','Аватар '+i);b.append(entryAvatar(id,!!draft));b.onclick=()=>{avatar=id;draw();};avatars.append(b);}fields.append(avatars);side.append(node('p','eyebrow',draft?'ПРОФИЛЬ ПРЕЗИДЕНТА':'ПРОФИЛЬ ТРЕНЕРА'),preview,previewName,previewMeta,initialRank,button('Изменить характеристики',e=>coachAttributeEditor(coachAttributes,v=>{coachAttributes=v;},document.activeElement),true));layout.append(side);for(const input of [first,last,age,country])input.addEventListener('input',draw);draw();}entrySection(fields,register?'03 / Данные для входа':'Данные для входа','shield-halved');const credentials=node('div','entry-credentials-grid');credentials.dataset.register=String(register);fields.append(credentials);login=storeField(credentials,'Логин','text');login.required=true;login.minLength=3;login.maxLength=32;login.autocomplete='username';password=storeField(credentials,'Пароль','password');password.required=true;password.minLength=10;password.maxLength=72;password.autocomplete=register?'new-password':'current-password';if(register){repeat=storeField(credentials,'Повтор пароля','password');repeat.required=true;repeat.autocomplete='new-password';}const switchAccount=button(register?'Уже есть аккаунт? Войти':'Создать аккаунт',()=>goEntry('manager',entryIntent||(!register?'market':'login'),register?'login':'register'),true);switchAccount.classList.add('entry-account-switch');f.append(switchAccount);},async()=>{const data={login:login.value.trim().toLowerCase(),password:password.value};if(register){if(password.value!==repeat.value)throw Error('Пароли не совпадают.');data.career={schema:8,manager:{name:first.value.trim(),surname:last.value.trim(),age:Number(age.value),country:country.value,region:'',avatar,coachAttributes},club:null,ownership:null,selected:null};if(draft)data.found=draft;}const result=await accountAction(register?'register':'login',data);if(draft&&!register){csrf=result.csrf;try{const state=await api('state');if(!state.world.mine)await api('found',{},draft);}catch(e){try{sessionStorage.setItem('kf-founder-error',e.message);}catch{}location.replace(entryUrl('create'));return true;}}clearFoundDraft();location.replace(register?'/online.html?tab=manager':'/online.html?tab=home');return true;},{entry:true,submit:register?(draft?'Создать клуб и стать президентом':'Создать тренера →'):'Войти'});}
let trainingAcademy=params.get('team')==='academy'&&params.get('tab')==='training';
let dashboardYouth=params.get('team')==='youth',dashboardTableYouth=dashboardYouth,dashboardLevel=0,dashboardYouthLevel=0,dashboardResults=false,dashboardResultPage=0,dashboardScorerLevel=null,headerProfile=null,profileLoading=false;
const dashboardStyles={balanced:'Сбалансированная',attack:'Атакующая',defense:'Оборонительная'};
const WORK_TITLES={'academy-match':'День матча · Академия',leadership:'Руководство клуба',squad:'Основа и тактика',youth:'Молодёжный состав U19',training:'Тренировочный центр',medical:'Медицинский центр',staff:'Персонал клуба',stadium:'Стадион',hotel:'Гостиница',finance:'Финансы клуба',bank:'Банки',league:'Турнирная таблица',cup:'Кубок KH',super:'Суперкубок KHAIB',extra:'Дополнительные турниры',matches:'Календарь и матчи',matchday:'День матча',transfers:'Трансферный рынок',scouts:'Скаутский центр',shop:'Магазин',manager:'Профиль менеджера',inbox:'Входящие сообщения','inbox-history':'История сообщений'};
const workIcons={
 leadership:'crown',squad:'shirt',youth:'seedling',training:'dumbbell',medical:'kit-medical',staff:'people-group',
 stadium:'football-pitch',hotel:'building',finance:'wallet',bank:'building-columns',league:'ranking-star',
 cup:'trophy',super:'medal',extra:'futbol',matches:'flag',matchday:'football-whistle',transfers:'shuffle',
 scouts:'binoculars',shop:'gem',manager:'user-tie',inbox:'receipt','inbox-history':'clipboard-list'
};
let workWindow=null,workAnchor=null,workScroll=null,workBackdrop=null,fixtureTraining=null,fixtureLaunchPending=false;
function syncCareerWindow(){
 const personalMail=authenticated&&!world.mine&&['inbox','inbox-history'].includes(tab);
 const open=authenticated&&!embedded&&!entryPage&&(personalMail||!!world.mine&&!!WORK_TITLES[tab]);
 const closeWorkspace=()=>navigateClub(world.mine?(tab==='academy-match'?'academy':'home'):'manager');
 if(!open){if(workWindow){const old=workWindow;workWindow=null;workAnchor.parentNode.insertBefore(content,workAnchor);workAnchor.remove();workAnchor=null;workScroll=null;workBackdrop?.remove();workBackdrop=null;old.close();old.remove();}return;}
 if(!workWindow){workAnchor=document.createComment('career-workspace');content.before(workAnchor);workBackdrop=node('section','career-work-backdrop');workBackdrop.setAttribute('aria-hidden','true');workBackdrop.inert=true;workAnchor.before(workBackdrop);if(personalMail&&world.manager)freeAgentProfile(world.manager,workBackdrop);else if(world.development)restoredClubHome(workBackdrop);const d=node('dialog','club-work-window shared-career-window');d.id='shared-career-window';d.setAttribute('aria-labelledby','shared-work-title');const head=node('header','shared-work-head'),identity=node('div','shared-work-identity'),title=node('h2','','');title.id='shared-work-title';const context=node('small','shared-work-context','KHAIB FOOTBALL / КАРЬЕРА'),close=button('',closeWorkspace,true);close.classList.add('shared-work-close');close.classList.add('window-close-danger');close.setAttribute('aria-label','Закрыть окно и вернуться на главную');if(personalMail)close.setAttribute('aria-label','Закрыть сообщения и вернуться в профиль');close.title='Закрыть окно';close.append(node('span','shared-work-close-label','Закрыть'),node('span','shared-work-close-symbol','×'));identity.append(title,context);head.append(tileIcon(workIcons[tab]||'futbol'),identity,close);const body=node('div','shared-work-body');body.append(content);d.append(head,body);d.addEventListener('cancel',e=>{e.preventDefault();closeWorkspace();});document.body.append(d);workWindow=d;workScroll=body;d.showModal();}
 const title=$('shared-work-title');if(title)title.textContent=tab==='matchday'&&dashboardYouth?'День матча U19':tab==='finance'?financeTitle():tab==='manager'?({coach:'Профиль тренера',manager:'Профиль менеджера',president:'Профиль президента'})[careerRole()]||WORK_TITLES[tab]:WORK_TITLES[tab];
 workWindow.dataset.view=tab==='academy-match'?'matchday':tab;
 const icon=workWindow.querySelector('.shared-work-head>.store-tile-icon');
 if(icon)icon.replaceWith(tileIcon(workIcons[workWindow.dataset.view]||'futbol'));
 const context=workWindow.querySelector('.shared-work-context');
 if(context)context.textContent=club(world.mine)?.name||'KHAIB FOOTBALL';
 workWindow.classList.toggle('kf-personal-mail-window',personalMail);
 workWindow.classList.toggle('market-work-window',tab==='transfers');
 workWindow.classList.toggle('staff-work-window',tab==='staff');workWindow.classList.toggle('scout-work-window',tab==='scouts');workWindow.classList.toggle('training-work-window',tab==='training');workWindow.classList.toggle('medical-work-window',tab==='medical');
}
function navigateClub(next,youth=null,academyTraining=false){if(!entryPage&&!authenticated&&privateCareerTabs.has(next)){leaveCareerForHome();return;}trainingAcademy=next==='training'&&academyTraining;if(next!=='training'||trainingAcademy||youth!==null&&fixtureTraining?.youth!==youth)fixtureTraining=null;sectionReadVisit=null;if(boardSelection?.tab!==next)boardSelection=null;if(next==='players'){next='transfers';marketState.mode='world';}tab=next;if(youth!==null){dashboardYouth=youth;dashboardTableYouth=youth;dashboardResults=false;dashboardResultPage=0;}const url=new URL(location.href);url.searchParams.set('tab',next);if(next==='manager'&&!world?.mine){freeProfileOpen=true;url.searchParams.set('profile','1');}else{freeProfileOpen=false;url.searchParams.delete('profile');}if(trainingAcademy)url.searchParams.set('team','academy');else if((['home','training','matchday'].includes(next)&&dashboardYouth)||(next==='league'&&leagueYouth))url.searchParams.set('team','youth');else url.searchParams.delete('team');for(const k of ['window','windowTeam','windowClub'])url.searchParams.delete(k);history.replaceState(null,'',url);render();if(workScroll)workScroll.scrollTop=0;else window.scrollTo(0,0);}
function dashboardAction(label,next,youth=null){return button(label,()=>next==='tactics-window'||next==='tactics-youth-window'?openClubTactics(next==='tactics-youth-window'):navigateClub(next,youth),true);}
const CLUB_FORMATIONS={'4-4-2':[4,4,2],'4-3-3':[4,3,3],'4-5-1':[4,5,1],'3-5-2':[3,5,2],'3-4-3':[3,4,3],'5-3-2':[5,3,2],'5-4-1':[5,4,1],'4-2-3-1':[4,5,1]};
const DETAIL_ROLES={'ВРТ':['ВРТ','Вратарь'],'ЛЗ':['ЗАЩ','Левый защитник'],'ЦЗ':['ЗАЩ','Центральный защитник'],'ПЗ':['ЗАЩ','Правый защитник'],'ЛФЗ':['ЗАЩ','Левый фланговый защитник'],'ПФЗ':['ЗАЩ','Правый фланговый защитник'],'ЛП':['ПЗ','Левый полузащитник'],'ЦП':['ПЗ','Центральный полузащитник'],'ПП':['ПЗ','Правый полузащитник'],'ОПЗ':['ПЗ','Опорный полузащитник'],'АПЗ':['ПЗ','Атакующий полузащитник'],'ЛВ':['НАП','Левый вингер'],'ЦН':['НАП','Центральный нападающий'],'ПВ':['НАП','Правый вингер'],'ОФ':['НАП','Оттянутый форвард']};
function playerRole(p){return p.positionDetail||({'ВРТ':'ВРТ','ЗАЩ':'ЦЗ','ПЗ':'ЦП','НАП':'ЦН'}[p.position])||p.position;}
function detailRoleName(p){return DETAIL_ROLES[playerRole(p)]?.[1]||playerRole(p);}
function detailFilterOptions(){return [['','Все амплуа'],...Object.entries(DETAIL_ROLES).map(([v,[g,label]])=>['detail:'+v,v+' · '+label,v])];}
function roleMatches(p,role){return !role||(role.startsWith('detail:')?playerRole(p)===role.slice(7):p.position===role);}
const DETAIL_FORMATIONS={'4-4-2':['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ЛП','ЦП','ЦП','ПП','ЦН','ЦН'],'4-3-3':['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ЦП','ОПЗ','ЦП','ЛВ','ЦН','ПВ'],'4-5-1':['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ЛП','ЦП','ОПЗ','ЦП','ПП','ЦН'],'3-5-2':['ВРТ','ЦЗ','ЦЗ','ЦЗ','ЛП','ЦП','ОПЗ','АПЗ','ПП','ЦН','ЦН'],'3-4-3':['ВРТ','ЦЗ','ЦЗ','ЦЗ','ЛП','ЦП','ЦП','ПП','ЛВ','ЦН','ПВ'],'5-3-2':['ВРТ','ЛФЗ','ЦЗ','ЦЗ','ЦЗ','ПФЗ','ЦП','ОПЗ','ЦП','ЦН','ЦН'],'5-4-1':['ВРТ','ЛФЗ','ЦЗ','ЦЗ','ЦЗ','ПФЗ','ЛП','ЦП','ЦП','ПП','ЦН'],'4-2-3-1':['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ОПЗ','ОПЗ','ЛП','АПЗ','ПП','ЦН']};
function clubTacticDetails(formation){return DETAIL_FORMATIONS[formation]||DETAIL_FORMATIONS['4-4-2'];}
function clubTacticSlots(formation){const n=CLUB_FORMATIONS[formation]||CLUB_FORMATIONS['4-4-2'];return ['ВРТ',...Array(n[0]).fill('ЗАЩ'),...Array(n[1]).fill('ПЗ'),...Array(n[2]).fill('НАП')];}
function clubTacticFormation(cfg,ps){if(CLUB_FORMATIONS[cfg?.formation])return cfg.formation;const line=ps.filter(p=>cfg?.lineup?.includes(p.id)),name=['ЗАЩ','ПЗ','НАП'].map(r=>line.filter(p=>p.position===r).length).join('-');return CLUB_FORMATIONS[name]?name:'4-4-2';}
function clubTacticBest(ps,injuries,formation,preferred=[]){const available=ps.filter(p=>!p.ban&&!injuries[p.id]),used=new Set(),roles=clubTacticSlots(formation),details=clubTacticDetails(formation),out=Array(11).fill(null);if(preferred.length===11&&new Set(preferred).size===11&&ps.some(p=>p.ban&&preferred.includes(p.id))){for(let i=0;i<11;i++)if(available.some(p=>p.id===preferred[i])){out[i]=preferred[i];used.add(preferred[i]);}}const pick=(i,exact)=>{const pool=available.filter(p=>!used.has(p.id)&&p.position===roles[i]&&(!exact||playerRole(p)===details[i])).sort((a,b)=>Number(preferred.includes(b.id))-Number(preferred.includes(a.id))||b.rating-a.rating||a.number-b.number);if(pool[0]){out[i]=pool[0].id;used.add(out[i]);}};for(let i=0;i<11;i++)if(!out[i])pick(i,true);for(let i=0;i<11;i++)if(!out[i])pick(i,false);for(let i=0;i<11;i++){if(out[i])continue;const pool=available.filter(p=>!used.has(p.id)).sort((a,b)=>positionRating(b,roles[i])-positionRating(a,roles[i])||a.number-b.number);if(pool[0]){out[i]=pool[0].id;used.add(out[i]);}}return out;}
function markPitch(pitch){
 for(let side=0;side<2;side++){
  const area=node('i','kf-penalty-area');
  area.setAttribute('aria-hidden','true');pitch.append(area);
 }
}
function clubTacticPositions(formation){const n=CLUB_FORMATIONS[formation]||CLUB_FORMATIONS['4-4-2'],out=[{role:'ВРТ',x:50,y:88,width:24}];
 function row(role,count,y){
  const gap=count>=4?100/count:100/(count+1);
  for(let i=0;i<count;i++)out.push({role,x:50+(i-(count-1)/2)*gap,y,width:Math.min(26,gap-1)});
 }
 row('ЗАЩ',n[0],68);
 if(formation==='4-2-3-1'){row('ПЗ',2,49);row('ПЗ',3,30);}else row('ПЗ',n[1],40);
 row('НАП',n[2],11);return out.map((p,i)=>({...p,detail:clubTacticDetails(formation)[i]}));}
function rosterGroup(ps,ids,group){const active=new Set(ids);return ps.filter(p=>active.has(p.id)===(group==='main'));}
function rosterGroupTabs(ps,ids,group,onChange){const tabs=node('div','roster-group-tabs');tabs.setAttribute('role','group');tabs.setAttribute('aria-label','Группа футболистов');for(const [key,title] of [['main','Основной состав'],['bench','Запасные']]){const count=rosterGroup(ps,ids,key).length,b=button('',()=>onChange(key),group!==key);b.classList.toggle('active',group===key);b.setAttribute('aria-pressed',String(group===key));b.append(node('span','',title),node('b','roster-group-count',count));tabs.append(b);}return tabs;}
function tacticRosterPage(rows,page,capacity){const size=Math.max(1,Math.floor(capacity)||1),pages=Math.max(1,Math.ceil(rows.length/size)),index=Math.max(0,Math.min(page,pages-1));return {index,pages,rows:rows.slice(index*size,(index+1)*size)};}
function tacticBenchCapacity(height,rowHeight,gap){return Math.max(1,Math.min(30,Math.floor((Math.max(0,height)+gap)/(Math.max(1,rowHeight)+gap))));}
function reserveRoster(d){const ids=new Set((world.store?.reserve||[]).map(p=>p.id));return d.main.filter(p=>ids.has(p.id));}
function canMoveSquad(youth){return careerRole()!=='coach'||!world.store?.sportControl?.policies?.[youth?'youth':'main']?.locked;}
function activeTacticRoster(d,youth){if(youth)return d.youth;const ids=new Set(reserveRoster(d).map(p=>p.id));return d.main.filter(p=>!ids.has(p.id));}
function openClubTactics(youth=false){showClubTactics(youth);}
function showClubTactics(youth,focusId=null,academy=false,focusMarket=null){
 if(!world?.mine||!world.development||$('store-dialog')?.open)return;
 const own=club(world.mine),cfg=academy?world.academy.tactics:(youth?world.development.youthTactics:world.development.tactics)||{};let d=world.development,ps=academy?world.academy.players:activeTacticRoster(d,youth),injuries=d.injuries||{},byId=new Map(ps.map(p=>[p.id,p])),inspected=null;
 let formation=clubTacticFormation(cfg,ps),chosen=clubTacticBest(ps,injuries,formation,cfg.lineup||[]),playStyle=cfg.style||'balanced',press=cfg.press||'normal',tempo=cfg.tempo||'normal',buildUp=cfg.buildUp||'mixed',width=cfg.width||'normal',selected=-1,query='',filter='all',rosterPage=0,rosterCapacity=12,mobileView='field',rosterObserver=null,saving=false,dragging=null;
 let reserveView=!youth&&reserveRoster(d).some(p=>p.id===focusId);
 // Keep the exact saved positional order when it is still valid.
 if(cfg.lineup?.length===11&&cfg.lineup.every(id=>byId.has(id)&&!byId.get(id).ban&&!injuries[id]))chosen=cfg.lineup.slice();
 const matchPreview=academy?world.academy.matchPreview:d.matchPreview?.[youth?'youth':'main'];
 if(matchPreview?.ids.length===11&&matchPreview.formation===formation)chosen=matchPreview.ids.slice();
 const dialog=node('dialog','club-tactics-dialog');dialog.id='store-dialog';dialog.setAttribute('aria-label','Основа и тактика');const head=node('header','club-tactics-head'),heading=node('div','club-tactics-heading'),close=button('Закрыть ×',()=>dialog.close(),true);close.classList.add('tactics-close');close.setAttribute('aria-label','Закрыть тактику');close.replaceChildren(node('span','tactics-close-label','Закрыть '),node('span','tactics-close-symbol','×'));heading.append(node('small','','УПРАВЛЕНИЕ КОМАНДОЙ'),node('h2','',academy?'Академия · состав и тактика':youth?'Основа и тактика U19':'Основа и тактика'),node('p','',own.name));let kitSide=selectedClubKit(own);head.append(clubCrest(own),heading,academy?node('small','','6–14 лет'):tacticDiscipline(youth,p=>{inspectPlayer(p);openTacticPlayerMenu(p);}),kitSwitcher(own,side=>{kitSide=side;drawMain();drawPlayers();}),close);
 const body=node('div','club-tactics-body'),settings=node('aside','club-tactics-settings'),main=node('section','club-tactics-main'),players=node('aside','club-tactics-players'),footer=node('footer','club-tactics-footer'),notice=node('p','club-tactics-notice'),save=button('Сохранить тактику',submit),reset=button('Автоподбор состава',()=>{chosen=clubTacticBest(ps,injuries,formation);selected=-1;draw();},true);notice.setAttribute('role','status');const control=academy?null:world.store?.sportControl,policy=control?.policies?.[youth?'youth':'main'],delegate=node('input');delegate.type='checkbox';delegate.checked=policy?.locked===false;
 if(control?.canEdit){delegate.onchange=()=>setNotice(delegate.checked?'После сохранения тренер сможет менять состав и тактику':'После сохранения управлять будете вы');}
 else if(policy?.locked){save.textContent='Предложить изменения';notice.textContent='Состав закреплён руководством клуба.';}footer.append(notice,reset,save);body.append(settings,main,players);const compactNav=node('nav','club-tactics-compact-nav');compactNav.setAttribute('aria-label','Разделы тактики');function switchCompactView(view){mobileView=view;dialog.dataset.compactView=view;compactNav.replaceChildren();for(const [v,label] of [['settings','Настройки'],['field','Поле'],['players','Запасные']]){const b=button(label,()=>switchCompactView(v),view!==v);b.setAttribute('aria-pressed',String(view===v));compactNav.append(b);}}switchCompactView(mobileView);dialog.append(head,compactNav,body,footer);
 function setNotice(t){notice.textContent=t;}
 function assign(id,index){const p=byId.get(id),roles=clubTacticSlots(formation);if(!p||p.ban||injuries[id]||index<0||index>=11)return;const old=chosen.indexOf(id);if(old>=0){[chosen[old],chosen[index]]=[chosen[index],chosen[old]];}else chosen[index]=id;selected=-1;inspected=p.id;filter='all';query='';rosterPage=0;switchCompactView('field');draw();setNotice('Замена выполнена · '+p.name+' · рейтинг на позиции '+positionRating(p,roles[index])+'. Не забудь сохранить.');}
 function optionGroup(root,title,options,value,cb){const section=node('div','club-tactics-option-group'),label=node('div','tactic-option-label');label.append(node('h3','',title),node('small','',options.find(o=>o[0]===value)?.[1]||''));section.append(label);const row=node('div','club-tactics-option-row');for(const [v,t] of options){const b=button('',()=>{cb(v);drawSettings();drawMain();setNotice('Тактика изменена · сохрани настройки.');},value!==v);b.setAttribute('aria-pressed',String(value===v));const icon=title==='Стиль игры'?({balanced:'bullseye',attack:'futbol',defense:'shield-halved'}[v]):title==='Прессинг'?({low:'leaf',normal:'bolt',high:'fire'}[v]):({slow:'hourglass-half',normal:'compass',fast:'bolt'}[v]);b.append(tileIcon(icon),node('span','',t));row.append(b);}section.append(row);root.append(section);}
 function tacticSelect(root,title,options,value,apply){
  const label=node('label','tactic-option-label'),select=node('select');
  label.append(node('span','',title),select);
  for(const [key,text] of options){
   const opt=node('option','',text);opt.value=key;select.append(opt);
  }
  select.value=value;
  select.onchange=()=>{apply(select.value);setNotice('Тактика изменена · сохрани настройки.');};
  root.append(label);
 }
 function drawSettings(){settings.replaceChildren(node('h3','','Игровая схема'));const options=node('div','club-formation-options');for(const name of Object.keys(CLUB_FORMATIONS)){const b=button('',()=>{if(formation!==name){formation=name;chosen=clubTacticBest(ps,injuries,formation,chosen);selected=-1;draw();}},formation!==name),mini=node('div','club-formation-mini');for(const p of clubTacticPositions(name)){const dot=node('i');dot.style.left=p.x+'%';dot.style.top=p.y+'%';mini.append(dot);}b.append(mini,node('strong','',name));b.setAttribute('aria-pressed',String(name===formation));options.append(b);}settings.append(options);optionGroup(settings,'Стиль игры',[['balanced','Баланс'],['attack','Атака'],['defense','Оборона']],playStyle,v=>playStyle=v);optionGroup(settings,'Прессинг',[['low','Низкий'],['normal','Средний'],['high','Высокий']],press,v=>press=v);optionGroup(settings,'Темп',[['slow','Медленный'],['normal','Средний'],['fast','Быстрый']],tempo,v=>tempo=v);
  tacticSelect(settings,'Розыгрыш',[['mixed','Смешанный'],['possession','Владение'],['vertical','Вертикальный'],['counter','Контратаки']],buildUp,v=>buildUp=v);
  tacticSelect(settings,'Ширина',[['normal','Средняя'],['narrow','Узко'],['wide','Широко']],width,v=>width=v);
  if(control?.canEdit){const label=node('label','kf-tactic-lock');label.append(delegate,node('span','','Поручить тренеру состав и тактику'));settings.append(label);}else settings.append(node('p','muted small','Игроки могут занять чужую позицию, но рейтинг снижается. Командные тренировки повышают сыгранность.'));drawInspection();}
 function drawInspection(){settings.querySelector('.tactic-inspection')?.remove();const p=byId.get(inspected)||(!youth&&reserveRoster(d).find(q=>q.id===inspected)),box=node('section','tactic-inspection');if(!p){box.append(node('h3','','Характеристики игрока'),node('p','muted small','Нажми на футболиста, чтобы увидеть его навыки.'));settings.append(box);return;}const h=node('div','tactic-inspection-head'),info=node('div');info.append(playerName(p),node('small','',playerRole(p)+' · '+p.age+' лет'));const slot=chosen.indexOf(p.id),role=slot>=0?clubTacticSlots(formation)[slot]:p.position,detail=slot>=0?clubTacticDetails(formation)[slot]:playerRole(p);h.append(info,quality('b','',positionRating(p,role)));box.append(h);if(detail!==playerRole(p))box.append(node('p','muted small',playerRole(p)+' → '+detail+' · базовый рейтинг '+p.rating));const links=trainingData().chemistry?.[youth?'youth':'main']||{};const peers=chosen.filter(id=>id&&id!==p.id);const avg=peers.length?Math.round(peers.reduce((n,id)=>n+(links[chemistryPair(p.id,id)]??40),0)/peers.length):40;if(!academy)box.append(node('p','muted small','Сыгранность с составом: '+avg+'%'));box.append(fatigueMeter(p));const grid=node('div','tactic-inspection-skills');for(const [k,label] of Object.entries(skillNames)){const item=node('div','tactic-inspection-skill'),row=node('div'),track=node('div','shared-overview-track'),fill=node('span');row.append(node('span','',label),quality('b','',p.skills[k]));fill.dataset.tier=ratingTier(p.skills[k]);fill.style.width=p.skills[k]+'%';track.append(fill);item.append(row,track);grid.append(item);}box.append(grid,aggressionMeter(p));settings.append(box);}
 function inspectPlayer(p){inspected=p.id;drawInspection();drawMain();drawPlayers();}
 function syncTacticRoster(){d=world.development;ps=academy?(world.academy?.players||[]):activeTacticRoster(d,youth);injuries=academy?{}:d.injuries||{};byId=new Map(ps.map(p=>[p.id,p]));
  const saved=(academy?world.academy?.tactics:youth?d.youthTactics:d.tactics)?.lineup||[];
  const valid=id=>byId.has(id)&&!byId.get(id).ban&&!injuries[id];
  chosen=chosen.map(id=>valid(id)?id:null);
  const used=new Set(chosen.filter(Boolean)),roles=clubTacticSlots(formation);
  chosen=chosen.map((id,i)=>{
   if(id)return id;
   const pool=ps.filter(p=>valid(p.id)&&!used.has(p.id));
   pool.sort((a,b)=>Number(b.id===saved[i])-Number(a.id===saved[i])||Number(b.position===roles[i])-Number(a.position===roles[i])||positionRating(b,roles[i])-positionRating(a,roles[i])||a.number-b.number);
   if(!pool.length)return null;
   used.add(pool[0].id);return pool[0].id;
  });
  if(!byId.has(inspected))inspected=null;
  selected=-1;filter='all';query='';rosterPage=0;draw();}
 function openTacticPlayerMenu(p){
  if(academy){
   const locate=()=>[...dialog.querySelectorAll('[data-academy-tactic-player]')].find(b=>b.dataset.academyTacticPlayer===p.id);
   const actions=[],idx=chosen.indexOf(p.id);
   if(world.academy?.control||world.academy?.canHire){
    if(idx>=0)actions.push(['Заменить игрока',()=>{reserveView=false;selected=idx;filter='all';rosterPage=0;query='';switchCompactView('players');drawMain();drawPlayers();players.querySelector('input')?.focus();}]);
    else if(selected>=0&&byId.has(p.id))actions.push(['Выпустить на поле',()=>{assign(p.id,selected);locate()?.focus();},!!p.ban||!!injuries[p.id]]);
   }
   openAcademyPlayerMenu(p.id,{trigger:locate(),parent:dialog,actions,onPromoted:syncTacticRoster,onUpdated:syncTacticRoster,restoreFocus:()=>locate()||close});
   return;
  }
  if(document.querySelector('.tactic-player-menu[open]'))return;const m=node('dialog','tactic-player-menu'),h=node('header','tactic-menu-head'),info=node('div'),root=node('div','tactic-menu-body');info.append(node('small','','УПРАВЛЕНИЕ ФУТБОЛИСТОМ'),playerName(p,'h2'),node('p','muted small',playerRole(p)+' · '+p.age+' лет · потенциал '+p.potential));const close=button('Закрыть ×',()=>m.close(),true);h.append(info,quality('b','',p.rating),close);m.append(h,root);let pending=false;const loan=(d.loans||[]).find(l=>l.player===p.id),blocked=trainingData().blocked;function choose(title,fn,disabled=false){const b=button(title,fn,true);b.disabled=disabled;return b;}async function commit(action,data){if(pending)return;pending=true;for(const b of m.querySelectorAll('button'))b.disabled=true;try{if(await act(action,data)){m.close();syncTacticRoster();}}finally{pending=false;close.disabled=false;if(m.open)show();}}function show(){root.replaceChildren();const grid=node('div','tactic-menu-actions');const idx=chosen.indexOf(p.id);if(idx>=0)grid.append(choose('Заменить игрока',()=>{reserveView=false;selected=idx;filter='all';rosterPage=0;query='';m.close();switchCompactView('players');drawMain();drawPlayers();}));else if(selected>=0&&byId.has(p.id))grid.append(choose('Выпустить на поле',()=>{m.close();assign(p.id,selected);},!!p.ban||!!injuries[p.id]));grid.append(choose('Тренировать',train,blocked||!!injuries[p.id]),choose('Поменять амплуа',position,blocked||!!loan||!canMoveSquad(youth)),choose('Отдать в аренду',()=>market('loan'),blocked||!!loan),choose('Продать',()=>market('sale'),blocked||!!loan));grid.append(squadMoveButton(p,youth,()=>m.close()));if(!youth)grid.append(reserveMoveButton(p,()=>m.close(),syncTacticRoster));if(world.store?.quickSale)grid.append(quickSaleButton(p,()=>m.close(),syncTacticRoster));root.append(aggressionMeter(p),grid,playerPayments(p,youth,()=>{m.close();syncTacticRoster();}));if(loan)root.append(node('p','muted small','Игрок в аренде до тура '+loan.until+' общего календаря.'));}
 function back(title){root.replaceChildren(button('← Назад',show,true),node('h3','',title));}
 function train(){back('Индивидуальная тренировка');const grid=node('div','shared-training-skills');for(const k of Object.keys(skillNames)){const o=trainingOffer(youth,p.id,k),b=trainingTile(youth,p.id,k,()=>{back('Подтверждение тренировки');root.append(node('p','',skillNames[k]+' +'+trainingGain(p,k)+' · '+trainingCost(o)),button('Провести занятие',()=>commit('train',{youth,player:p.id,scope:'player',skill:k,payment:o.payment,expectedPrice:o.price})));});grid.append(b);}root.append(grid);}
 function position(){back('Новое амплуа');root.append(node('p','muted small','Все навыки сохраняются. Рейтинг будет рассчитан по новой позиции.'));const select=node('select'),preview=node('p','tactic-role-preview');for(const [v,[group,label]] of Object.entries(DETAIL_ROLES)){const opt=node('option','',v+' · '+label);opt.value=v;select.append(opt);}select.value=playerRole(p);const confirm=button('Подтвердить смену',()=>commit('player-position',{youth,player:p.id,position:DETAIL_ROLES[select.value][0],positionDetail:select.value}));const update=()=>{const keys={'ВРТ':['keeping','defense'],'ЗАЩ':['defense','pace','stamina'],'ПЗ':['passing','dribbling','stamina'],'НАП':['attack','pace','dribbling']}[DETAIL_ROLES[select.value][0]];preview.textContent='Рейтинг на новой позиции: '+(DETAIL_ROLES[select.value][0]===p.position?p.rating:Math.round(keys.reduce((s,k)=>s+p.skills[k],0)/keys.length))+' · '+keys.map(k=>skillNames[k]).join(', ');confirm.disabled=select.value===playerRole(p);};select.onchange=update;root.append(select,preview,confirm);update();}
 function market(mode){back(mode==='loan'?'Выставить в аренду':'Выставить на продажу');const existing=(marketAdvanced().outgoing||[]).find(l=>l.player.id===p.id&&l.status==='open');if(existing){root.append(node('p','muted','Игрок уже выставлен. Предложения в разделе «Мои трансферы».'));return;}let term=10;root.append(playerName(p),node('p','muted small','Торги займут 3–10 игровых дней. Клубы будут присылать по одному предложению, после окончания автоматически выбирается лучшее действительное.'));if(mode==='loan'){const sel=node('select');for(const n of [5,10,15]){const o=node('option','',n+' туров аренды');o.value=n;sel.append(o);}sel.value='10';sel.onchange=()=>term=Number(sel.value);root.append(sel);}root.append(button('Выставить игрока',()=>commit('outgoing-list',{player:p.id,mode,term})));}
 m.addEventListener('cancel',e=>{if(pending)e.preventDefault();});m.addEventListener('close',()=>m.remove());document.body.append(m);m.showModal();
  const next=p.id===focusId&&youth?focusMarket:null;focusMarket=null;
  if((next==='loan'||next==='sale')&&!blocked&&!loan)market(next);else show();
 }
 function drawMain(){main.replaceChildren();const top=node('div','club-tactics-field-head'),rating=chosen.map((id,i)=>{const p=byId.get(id),role=clubTacticSlots(formation)[i];return p?{...p,position:role,rating:positionRating(p,role)}:null;}).filter(Boolean),avg=rating.length?Math.round(rating.reduce((s,p)=>s+p.rating,0)/rating.length):0;const overall=node('span','club-tactics-overall');const savedXI=matchPreview?.formation===formation&&chosen.every((id,i)=>matchPreview.ids[i]===id);
 overall.append(quality('strong','',rating.length?avg:'—'),node('small','',' РЕЙТИНГ'));
 if(savedXI){
  overall.append(node('small','',' · Сила '+matchPreview.strength));
  overall.title='Средняя усталость '+matchPreview.fatigue+'%. Сила учитывает навыки, состояние и сыгранность стартовых игроков.';
 }else overall.title='Средний рейтинг по позициям. Игровая сила обновится после сохранения.';
 const chem=teamChemistry(youth,chosen);const chemistry=node('span','tactic-chemistry');chemistry.append(node('small','','Сыгранность'),quality('strong','',chem),node('small','','%'));top.append(node('strong','','Стартовый состав · '+formation),...(academy?[]:[chemistry]),overall);main.append(top);const pitch=node('div','restored-pitch club-tactics-pitch');pitch.append(node('div','restored-pitch-center'));markPitch(pitch);clubTacticPositions(formation).forEach((pos,i)=>{const p=byId.get(chosen[i]),b=node('button','club-tactics-player'+(selected===i?' selected':'')+(!p?' empty':''));b.type='button';b.style.left=pos.x+'%';b.style.top=pos.y+'%';b.style.setProperty('--slot-width',pos.width+'%');b.setAttribute('aria-pressed',String(selected===i));b.setAttribute('aria-label',p?p.name+' · '+playerRole(p)+' · '+p.rating:'Свободная позиция '+pos.detail);if(academy&&p){b.dataset.academyTacticPlayer=p.id;b.setAttribute('aria-haspopup','dialog');}const shirt=node('span','restored-shirt',p?.number??'+');paintKit(shirt,clubKit(own,kitSide));const effective=p?{...p,rating:positionRating(p,pos.role)}:null;if(p&&p.id===focusId)b.classList.add('kf-arrived');b.dataset.tier=ratingTier(effective?.rating||0);if(p&&playerRole(p)!==pos.detail){if(p.position!==pos.role)b.classList.add('out-of-position');b.title=playerRole(p)+' → '+pos.detail+' · '+p.rating+' → '+effective.rating;}else if(p)b.title=detailRoleName(p);b.append(tacticRatingBadge(effective,shirt),p?playerName(p,'strong',p.name.split(' ').slice(-1)[0]):node('strong','','Выбрать'),node('small','club-tactics-position',pos.detail));b.onclick=()=>{selected=i;rosterPage=0;filter='all';query='';if(p){inspectPlayer(p);openTacticPlayerMenu(p);}else{switchCompactView('players');drawMain();drawPlayers();setNotice('Выбери '+pos.detail+' среди запасных.');}};if(p){b.draggable=true;b.ondragstart=e=>{dragging=p.id;e.dataTransfer.setData('text/plain',p.id);e.dataTransfer.effectAllowed='move';};b.ondragend=()=>{dragging=null;};}b.ondragover=e=>{e.preventDefault();b.classList.add('drop-target');};b.ondragleave=()=>b.classList.remove('drop-target');b.ondrop=e=>{e.preventDefault();const id=dragging||e.dataTransfer.getData('text/plain');dragging=null;b.classList.remove('drop-target');assign(id,i);};pitch.append(b);});main.append(pitch);const stats=node('div','club-tactics-field-stats');for(const role of ['ВРТ','ЗАЩ','ПЗ','НАП']){const group=rating.filter(p=>p.position===role),score=group.length?Math.round(group.reduce((s,p)=>s+p.rating,0)/group.length):0;const item=node('div');item.append(node('small','',role),quality('strong','',group.length?score:'—'));stats.append(item);}main.append(stats);}
 function drawPlayers(){players.replaceChildren();const bench=rosterGroup(ps,chosen,'bench'),head=node('div','club-bench-head'),heading=node('div'),count=node('strong','club-bench-count',bench.length);heading.append(node('small','','СКАМЕЙКА ЗАПАСНЫХ'),node('h3','','Запасные футболисты'));head.append(tileIcon('shirt'),heading,count);const reserves=youth?[]:reserveRoster(d);
 if(youth)players.append(head);else{
  const tabs=node('div','kf-roster-tabs');tabs.setAttribute('aria-label','Состав команды');
  for(const [isReserve,title,total] of [[false,'Основа',ps.length],[true,'Резерв',reserves.length]]){
   const tab=button(title+' · '+total,()=>{reserveView=isReserve;filter='all';query='';rosterPage=0;selected=-1;drawMain();drawPlayers();},reserveView!==isReserve);
   tab.setAttribute('aria-pressed',String(reserveView===isReserve));tabs.append(tab);
  }
  players.append(tabs);
 }const target=node('div','club-bench-target');const current=byId.get(chosen[selected]);target.append(tileIcon('football-pitch'),node('span','',selected>=0?(current?'Заменить: '+current.name:'Свободная позиция: '+clubTacticSlots(formation)[selected]):'Выбери игрока на поле для замены'));if(reserveView)target.replaceChildren(tileIcon('shirt'),node('span','','Выбери игрока для возврата в основу'));players.append(target);const search=node('input','club-tactics-search');search.type='search';search.placeholder=reserveView?'Поиск в резерве':'Поиск запасного';search.value=query;search.setAttribute('aria-label',search.placeholder);players.append(search);const filters=node('div','club-tactics-filters');for(const [v,label] of [['all','Все'],['ВРТ','ВРТ'],['ЗАЩ','Защ.'],['ПЗ','Полуз.'],['НАП','Нап.']]){const b=button(label,()=>{filter=v;rosterPage=0;drawPlayers();},filter!==v);b.setAttribute('aria-pressed',String(filter===v));filters.append(b);}players.append(filters);const list=node('div','club-tactics-player-list club-bench-list'),pager=node('div','club-tactics-pager');list.dataset.group='bench';players.append(list,pager);rosterObserver?.disconnect();function renderList(){list.replaceChildren();const activeRole=selected>=0?clubTacticSlots(formation)[selected]:null,activeDetail=selected>=0?clubTacticDetails(formation)[selected]:null,rows=(reserveView?reserves:bench).filter(p=>(filter==='all'||p.position===filter)&&p.name.toLowerCase().includes(query.toLowerCase())).sort((a,b)=>Number(b.id===focusId)-Number(a.id===focusId)||(selected<0?1:-1)*(Number(!!b.ban)-Number(!!a.ban))||Number(playerRole(b)===activeDetail)-Number(playerRole(a)===activeDetail)||Number(b.position===activeRole)-Number(a.position===activeRole)||b.rating-a.rating);const page=tacticRosterPage(rows,rosterPage,rosterCapacity);rosterPage=page.index;for(const p of page.rows){const injured=!!injuries[p.id],compatible=!activeRole||p.position===activeRole,b=node('button','club-tactics-roster-row club-bench-row'+(injured?' injured':'')+(activeRole&&compatible&&!injured?' compatible':''));b.type='button';if(academy){b.dataset.academyTacticPlayer=p.id;b.setAttribute('aria-haspopup','dialog');}if(p.id===focusId)b.classList.add('kf-arrived');b.dataset.tier=ratingTier(p.rating);b.disabled=false;b.draggable=!reserveView&&!injured&&!p.ban;if(p.ban)b.classList.add('suspended');const info=node('span','club-tactics-player-info');info.append(playerName(p),node('small','',playerRole(p)+' · '+p.age+' лет · '+(p.ban?'Пропуск матча':injured?'Травма' :reserveView?'Резерв':'Запас')));b.append(kitShirt(clubKit(own,kitSide),p.number),info,quality('b','club-tactics-rating',positionRating(p,activeRole)));b.dataset.tier=ratingTier(positionRating(p,activeRole));b.title=reserveView?'Открыть карточку резерва':p.ban?suspensionText(p):injured?'Травмирован':selected>=0?'Поставить на выбранную позицию':'Перетащи на поле или сначала выбери позицию';b.onclick=()=>{inspectPlayer(p);openTacticPlayerMenu(p);};b.ondragstart=e=>{dragging=p.id;e.dataTransfer.setData('text/plain',p.id);e.dataTransfer.effectAllowed='move';};b.ondragend=()=>{dragging=null;};list.append(b);}if(!rows.length)list.append(node('p','muted small',reserveView&&!reserves.length?'Резерв пуст. Выбери футболиста основы и нажми «Перевести в резерв».':'Нет игроков по этому фильтру.'));pager.hidden=page.pages===1;pager.replaceChildren();const prev=button('‹',()=>{rosterPage--;renderList();},true),next=button('›',()=>{rosterPage++;renderList();},true);prev.setAttribute('aria-label','Предыдущая страница');next.setAttribute('aria-label','Следующая страница');prev.disabled=page.index===0;next.disabled=page.index===page.pages-1;pager.append(prev,node('span','',rows.length+' игроков · '+(page.index+1)+' / '+page.pages),next);}search.oninput=()=>{query=search.value;rosterPage=0;renderList();};renderList();if(typeof ResizeObserver!=='undefined'){rosterObserver=new ResizeObserver(()=>{const h=list.clientHeight;if(!h)return;const cs=getComputedStyle(list),rowHeight=parseFloat(cs.getPropertyValue('--bench-row-min'))||36,gap=parseFloat(cs.rowGap)||0;const size=tacticBenchCapacity(h,rowHeight,gap);if(size!==rosterCapacity){rosterCapacity=size;renderList();}});rosterObserver.observe(list);}}
 function draw(){drawSettings();drawMain();drawPlayers();const n=chosen.filter(Boolean).length;save.disabled=n!==11||saving;setNotice(n===11?(control?.canEdit?(!delegate.checked?'Тренер не сможет менять состав и тактику':'Тренер сможет менять состав и тактику'):policy?.locked?'Тренер может только предложить изменения':'11 / 11 игроков · готово к сохранению'):'Выбрано '+n+' / 11. Для этой схемы не хватает доступных игроков.');}
 async function submit(){if(saving||chosen.filter(Boolean).length!==11)return;if(chosen.some(id=>byId.get(id)?.ban)){setNotice('Футболист дисквалифицирован. Выбери замену.');return;}if(busy){setNotice('Синхронизация выполняется. Повтори сохранение.');return;}saving=true;save.disabled=true;close.disabled=true;reset.disabled=true;try{const ok=academy?await act('academy',{op:'tactics',club:world.mine,formation,style:playStyle,press,tempo,buildUp,width,lineup:chosen}):await act('tactics',{youth,formation,style:playStyle,press,tempo,buildUp,width,lineup:chosen,lock:!delegate.checked});if(ok){dialog.close();return;}setNotice('Не удалось сохранить. Проверь состав и повтори.');}finally{saving=false;save.disabled=false;close.disabled=false;reset.disabled=false;}}
 dialog.addEventListener('cancel',e=>{if(saving)e.preventDefault();});dialog.addEventListener('close',()=>{rosterObserver?.disconnect();dialog.remove();});
 dialog.addEventListener('squad-moved',()=>{
  syncTacticRoster();
  head.querySelector('.tactics-discipline')?.replaceWith(tacticDiscipline(youth,p=>{inspectPlayer(p);openTacticPlayerMenu(p);}));
 });
 document.body.append(dialog);draw();dialog.showModal();if(!academy)rememberCareerModal(dialog,'tactics',youth);
 if(focusId&&byId.has(focusId)){
  const p=byId.get(focusId),start=chosen.includes(focusId);
  switchCompactView(start?'field':'players');inspectPlayer(p);
  setNotice(p.name+' · '+(youth?'U19':'Основа')+' · '+(start?'Стартовый состав':'Запасные'));
  if(youth&&!academy&&focusMarket)openTacticPlayerMenu(p);
 }
 
}
function dashboardLineup(youth=false){const d=world.development;if(!d)return [];const ps=activeTacticRoster(d,youth),cfg=youth?d.youthTactics:d.tactics,formation=clubTacticFormation(cfg,ps),available=ps.filter(p=>!p.ban&&!d.injuries[p.id]),byId=new Map(available.map(p=>[p.id,p])),saved=d.matchPreview?.[youth?'youth':'main']?.ids??cfg?.lineup??[],ids=saved.length===11&&new Set(saved).size===11&&saved.every(id=>byId.has(id))?saved:clubTacticBest(ps,d.injuries,formation,saved),roles=clubTacticSlots(formation),details=clubTacticDetails(formation);return ids.map((id,i)=>{const p=byId.get(id);return p?{...p,naturalPosition:playerRole(p),position:roles[i],positionDetail:details[i],rating:positionRating(p,roles[i])}:null;}).filter(Boolean);}
function dashboardRating(youth=false,line=dashboardLineup(youth)){return line.length?Math.round(line.reduce((sum,p)=>sum+p.rating,0)/line.length):0;}
function dashboardPitch(root,ps,own,click=null,formation=null){const kit=clubKit(own,selectedClubKit(own)),pitch=node('div','restored-pitch'),center=node('div','restored-pitch-center');pitch.append(center);markPitch(pitch);const positions=formation?clubTacticPositions(formation):null;for(const [role,y] of [['НАП',15],['ПЗ',38],['ЗАЩ',65],['ВРТ',87]]){const players=ps.filter(p=>p.position===role);players.forEach((p,i)=>{const pos=positions?.filter(q=>q.role===role)[i];const b=node(click?'button':'div','restored-pitch-player');if(click){b.type='button';b.onclick=()=>click(p);}b.title=p.name+' · '+playerRole(p)+' · '+p.rating;b.style.left=(pos?.x??((i+1)/(players.length+1)*100))+'%';b.style.top=(pos?.y??y)+'%';const shirt=node('span','restored-shirt',p.number);paintKit(shirt,kit);const mark=tacticRatingBadge(p,shirt);const flag=playerFlag(p);if(flag){mark.classList.add('player-pitch-national');mark.append(flag);}b.append(mark,node('small','restored-player-rate',pos?.detail||playerRole(p)));const injury=playerInjuryBadge(p);if(injury)b.append(injury);const marks=playerCardMarks(p);if(marks)b.append(marks);pitch.append(b);});}root.append(pitch);return pitch;}
function dashboardPanel(parent,title,icon,cls,route=null){const box=node('article','panel restored-panel '+cls),head=node('div','restored-panel-head');head.append(tileIcon(icon),node('h3','',title));if(route){const link=button('↗',route,true);link.classList.add('kf-expand');link.title=title;link.setAttribute('aria-label','Открыть раздел «'+title+'»');head.append(link);}box.append(head);parent.append(box);return box;}
function dashboardSelect(root,label,value,onchange,all=false){const field=node('label','restored-filter',label),s=node('select');if(all){const o=node('option','','Все лиги');o.value='0';s.append(o);}for(const l of Object.keys(labels).map(Number).sort((a,b)=>b-a)){const o=node('option','',labels[l]);o.value=l;s.append(o);}s.value=value;s.onchange=()=>onchange(Number(s.value));field.append(s);root.append(field);return s;}
function overviewTeam(team){return team==='academy'?'academy':team===true||team==='youth'?'youth':'main';}
function overviewSuffix(team){return ({main:'',youth:' U19',academy:' · Академия'})[overviewTeam(team)];}
function overviewLink(c,youth=false){const b=button('',()=>openClubOverview(c.id,youth),true);b.className='online-club-link restored-overview-link';b.setAttribute('aria-label','Профиль клуба '+c.name+overviewSuffix(youth));b.append(badge(c));return b;}
function openClubOverview(id,youth=false){const c=club(id);if(!c||$('store-dialog')?.open)return;const d=node('dialog','club-overview-dialog shared-club-overview');d.id='store-dialog';d.setAttribute('aria-label','Профиль клуба '+c.name);const header=node('div','club-overview-head'),identity=node('div'),close=button('×',()=>d.close(),true);close.setAttribute('aria-label','Закрыть');identity.append(node('p','eyebrow','ПРОФИЛЬ КЛУБА'),node('h2','',c.name+overviewSuffix(youth)),node('p','muted',[c.city,labels[c.level],c.bankOwned?'Под управлением банка':c.managed?'Под управлением менеджера':'Свободный клуб'].filter(Boolean).join(' · ')));header.append(clubCrest(c),identity);let friendly;if(world.mine&&id!==world.mine){friendly=button('Товарищеский матч',()=>{d.close();setTimeout(()=>friendlyDialog(c),0);},true);header.append(friendly);}header.append(close);const teamTabs=node('div','restored-stand-tabs'),root=node('div','club-overview-body');d.append(header,teamTabs,root);let active=overviewTeam(youth),request=0;
 function drawTabs(){if(friendly)friendly.textContent=active==='main'?'Товарищеский матч':'Товарищеский матч основы';teamTabs.replaceChildren();for(const [label,v] of [['Основной состав','main'],['Молодёжный U19','youth'],['Академия','academy']]){const b=button(label,()=>{active=v;identity.querySelector('h2').textContent=c.name+overviewSuffix(active);careerModalUrl('club',active,id);load();},active!==v);b.classList.toggle('active',active===v);b.setAttribute('aria-pressed',String(active===v));teamTabs.append(b);}}
 async function load(){const token=++request;drawTabs();root.replaceChildren(node('p','muted','Загрузка характеристик клуба…'));try{const x=await api('club-overview',{club:id,team:active});if(!d.open||token!==request)return;const p=x.profile;root.replaceChildren();const stats=node('div','club-overview-stats');for(const [label,value] of [['Место',p.rank+' / '+p.total],['Общий рейтинг',p.rating],['Футболисты',p.players]]){const tile=node('div','club-overview-metric');tile.append(node('small','',label),label==='Общий рейтинг'?quality('strong','',value):node('strong','',value));stats.append(tile);}root.append(stats);
 if(p.automation){
  const a=p.automation,block=node('section','kf-auto-progress');
  block.append(node('h3','','Развитие клуба · ИИ · сезон '+a.season));
  const grid=node('div','club-overview-stats');
  const metrics=active==='youth'?[['Тренировки U19',a.youth],['Тренировки основы',a.main],['Личные в клубе',a.individual]]:[['Тренировки основы',a.main],['Покупки',a.signed],['Отказы игроков',a.refusals]];
  for(const [label,value] of metrics){const tile=node('div','club-overview-metric');tile.append(node('small','',label),node('strong','',value));grid.append(tile);}
  block.append(grid,node('small','muted','Предложения клуба · '+a.bids+'   /   Продажи · '+a.sold));root.append(block);
 }
 root.append(node('h3','','Характеристики команды'));const attributes=node('div','shared-overview-attributes');for(const [key,label] of [['attack','Атака'],['defense','Защита'],['control','Контроль мяча'],['keeping','Вратарская игра'],['overall','Игровая сила стартовых 11']]){const row=node('div','shared-overview-attribute'),info=node('div'),track=node('div','shared-overview-track'),fill=node('span');const val=p.attributes[key];info.append(node('span','',label),quality('strong','',val));fill.style.width=Math.max(0,Math.min(100,val))+'%';fill.dataset.tier=ratingTier(val);track.append(fill);row.append(info,track);attributes.append(row);}root.append(attributes);const record=node('div','shared-overview-record');for(const [label,val] of [['Игры',p.record.p],['Победы',p.record.w],['Ничьи',p.record.d],['Поражения',p.record.l],['Мячи',p.record.gf+':'+p.record.ga],['Очки',p.record.pts]]){const tile=node('div');tile.append(node('small','',label),node('strong','',val));record.append(tile);}root.append(node('h3','','Чемпионат'),record);const squad=node('details','shared-overview-squad');squad.append(node('summary','','Состав клуба · '+p.players+' футболистов'));const list=node('div','shared-overview-player-list');for(const player of p.roster){const row=node('div','shared-overview-player');row.append(node('span','',player.number),playerName(player),node('small','',playerRole(player)+' · '+player.age+' лет'),quality('b','',player.rating));list.append(row);}squad.append(list);root.append(squad);if(active==='main')root.append(button('Открыть состав клуба →',()=>{d.close();prospectMode=false;level=c.level;selected=id;navigateClub('players');}));}catch(e){if(d.open&&token===request)root.replaceChildren(node('p','muted',e.message),button('Повторить',load,true));}}
 d.addEventListener('close',()=>{request++;d.remove();});document.body.append(d);d.showModal();rememberCareerModal(d,'club',youth,id);load();}
function roundResult(m,youth){
 const row=node('div','round-result'),mine=m.home===world.mine||m.away===world.mine;
 const home=overviewLink(club(m.home),youth),away=overviewLink(club(m.away),youth),goals=node('strong','round-score');
 home.classList.add('result-home');away.classList.add('result-away');
 for(const [side,value] of [['home',m.hg],['away',m.ag]]){
  if(side==='away')goals.append(node('small','','∶'));
  goals.append(node('b','',value??'–'));
 }
 row.classList.toggle('is-own',mine);if(m.report?.bestPlayer){const a=m.report.bestPlayer;goals.classList.add('kf-award-score');goals.tabIndex=0;goals.setAttribute('role','button');goals.title=bestPlayerText(a);goals.setAttribute('aria-label',score(m)+' · '+goals.title);goals.onclick=()=>showGameNotice(bestPlayerText(a)+' · '+club(a.club).name,{kind:'success',title:'Игрок матча'});goals.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();goals.click();}};}
 if(m.hg!=null&&m.ag!=null){
  if(m.hg!==m.ag)(m.hg>m.ag?home:away).classList.add('won');
  if(mine)row.dataset.result=m.hg===m.ag?'draw':(m.home===world.mine)===(m.hg>m.ag)?'win':'loss';
 }
 row.append(home,goals,away);return row;
}
function openDashboardLeague(league){
 selectedTournament=league.id;
 navigateClub('extra');
}
function championshipRows(t,rows,team,division,own,custom=false,extraCell=false){
 const tbody=node('tbody');team=overviewTeam(team);
 const hints={И:'Сыграно матчей',В:'Победы',Н:'Ничьи',П:'Поражения',М:'Забито и пропущено',О:'Очки'};
 for(const th of t.querySelectorAll?.('th')||[]){
  th.scope='col';
  if(hints[th.textContent]){th.title=hints[th.textContent];th.setAttribute('aria-label',th.title);}
 }
 for(const [i,r] of (rows||[]).entries()){
  const c=club(r.id);if(!c)continue;
  const row=node('tr',r.id===own?'own online-own':'');const cell=node('td');cell.append(overviewLink(c,team));
  row.append(custom?node('td','',i+1):leaguePlaceMark(i+1,division,team),cell,...[r.p,r.w,r.d,r.l,r.gf+':'+r.ga,r.pts].map(v=>node('td','',v)));
  if(extraCell)row.append(node('td'));tbody.append(row);
 }
 t.append(tbody);return t;
}
function dashboardChampionshipTable(rows,own,team,division,custom=false){
 const t=node('table','restored-stand-table'),thead=node('thead'),tr=node('tr');for(const h of ['№','Клуб','И','В','Н','П','М','О'])tr.append(node('th','',h));thead.append(tr);t.append(thead);
 return championshipRows(t,rows,team,division,own.id,custom);
}
function dashboardStandings(root,own){
 const league=clubLeague(own);
 if(league&&dashboardYouth){
  root.append(node('p','muted small','В '+league.name+' нет отдельного турнира U19.'));
  return;
 }
 dashboardTableYouth=dashboardYouth;const tabs=node('div','restored-stand-tabs restored-stand-two');for(const [title,y,r] of (dashboardYouth?[['Таблица U19',true,false],['Результаты U19',true,true]]:[['Таблица',false,false],['Результаты',false,true]])){const active=dashboardTableYouth===y&&dashboardResults===r,b=button(title,()=>{dashboardTableYouth=y;dashboardResults=r;dashboardResultPage=0;render();},!active);b.classList.toggle('active',active);tabs.append(b);}root.append(tabs);const youth=dashboardTableYouth,l=(youth?dashboardYouthLevel:dashboardLevel)||own.level,filter=node('div','restored-stand-filter');if(league)filter.append(node('strong','restored-stand-league',league.name));
 else dashboardSelect(filter,'Дивизион',l,v=>{if(youth)dashboardYouthLevel=v;else dashboardLevel=v;dashboardResultPage=0;render();});
 const played=league?league.stages.length:Math.max(0,...((youth?world.youthTables[l]:world.tables[l])||[]).map(r=>r.p));
 filter.append(node('small','muted','Тур '+played+' / '+(league?2*(league.limit-1):world.officialLeagues?.[l]?.rounds||30)));root.append(filter);if(dashboardResults){const events=youth?(world.youthRounds||[]).map((matches,i)=>({label:'Тур '+(i+1),matches})):world.results.filter(e=>e.type==='league'&&!e.extra);
 const withinDivision=m=>club(m.home)?.level===l&&club(m.away)?.level===l;
 const rounds=(league?league.stages:events.filter(e=>e.matches.some(withinDivision))).slice().reverse();dashboardResultPage=Math.max(0,Math.min(dashboardResultPage,rounds.length-1));const e=rounds[dashboardResultPage];if(e){const pager=node('div','dashboard-round-nav'),prev=button('‹',()=>{dashboardResultPage++;render();},true),next=button('›',()=>{dashboardResultPage--;render();},true);prev.disabled=dashboardResultPage>=rounds.length-1;next.disabled=dashboardResultPage===0;prev.setAttribute('aria-label','Предыдущий тур');next.setAttribute('aria-label','Следующий тур');pager.append(prev,node('strong','',e.label),next);root.append(pager);const results=node('div','round-results');for(const m of (league?e.matches:e.matches.filter(withinDivision)))results.append(roundResult(m,youth));root.append(results);}else root.append(node('p','muted small','Матчи ещё не сыграны.'));}else root.append(dashboardChampionshipTable(league?league.table:youth?world.youthTables[l]:world.tables[l],own,youth,l,!!league));root.append(button('Полная таблица →',()=>{if(league)openDashboardLeague(league);else{level=l;leagueYouth=youth;navigateClub('league');}},true));}
function fixtureAction(label,icon,run,secondary=false){
 const b=button('',run,secondary);
 b.append(tileIcon(icon),node('span','',label));
 return b;
}
function fixtureWindow(calendar,next,match,event,now){
 const running=calendar?.status==='running'&&!calendar.pausePending;
 const kickoff=match?.readyDeadline??match?.inviteDeadline;
 const canPlay=!!(running&&match&&match.hg===null&&!match.live&&event.start<=now&&(!kickoff||now<kickoff));
 const trainingDay=Number.isInteger(next?.day)?next.day-1:null;
 const canTrain=!!(running&&trainingDay!==null&&calendar.day>=trainingDay&&calendar.day<=next.day&&!match?.live&&(!match||match.hg===null));
 return {running,kickoff,canPlay,trainingDay,canTrain};
}
function clubFixture(youth,own){
 const event=world[youth?'youthEvent':'event'];
 const match=!event?.complete?event?.matches?.find(m=>m.hg===null&&(m.home===own||m.away===own)):null;
 const next=match?{...match,label:event.label,type:event.type,extra:event.extra,friendly:event.friendly,day:event.day??world.calendar?.day,at:event.start}:world.dashboard?.[youth?'youthNext':'next'];
 return {event,match,next};
}
function matchStyle(youth){
 return world.development?.[youth?'youthTactics':'tactics']?.style||'balanced';
}
async function launchFixture(event,youth,mode){
 if(!event||fixtureLaunchPending)return;
 fixtureLaunchPending=true;
 try{if(await act('ready',{event:event.id,style:event.academy?(world.academy.tactics.style??'balanced'):matchStyle(youth),mode}))navigateClub(event.academy?'academy-match':'matchday',youth);}
 finally{fixtureLaunchPending=false;}
}
function dashboardNext(root,own,academy=false){
 const youth=academy?false:dashboardYouth,{event,match:m,next}=academy?academyFixture(own.id):clubFixture(youth,own.id);
 const group=node('div','kf-fixture-preview'+(next?'':' kf-awaiting-fixture')),teams=node('div','restored-fixture-sides');
 const label=next?(academy||next.extra||next.friendly||youth?next.label:(next.type==='league'?clubLeagueName(own):titles[next.type]||'Турнир')+' · '+next.label):(academy?'Академия · 6–14 лет':youth?'Молодёжный состав U19':'Основной состав');
 group.append(node('p','restored-fixture-label',label));
 // Never show a fictional opponent before the schedule is known.
 const sides=next?[club(next.home),club(next.away)]:[own,null];
 for(const [i,c] of sides.entries()){
  if(i)teams.append(node('strong','restored-versus',m?.live?score(m):'VS'));
  const team=node('div','restored-fixture-team');
  if(c)team.append(clubCrest(c),node('strong','',c.name));
  else team.append(node('span','kf-fixture-unknown','?'),node('strong','','Соперник уточняется'));
  teams.append(team);
 }
 group.append(teams);
 const status=node('div','kf-fixture-status');
 status.append(tileIcon('fixture-calendar'),node('strong','',!next?'Ожидаем расписание':m?.live?'Матч идёт':next.home===own.id?'Домашняя игра':'Выездная игра'));
 const kickoff=node('div','kf-fixture-detail');
 kickoff.append(tileIcon('fixture-clock'));
 if(next?.day!=null)kickoff.append(fixtureGameDate(next));
 else kickoff.append(node('span','','Дата и время уточняются'));
 group.append(status,kickoff);root.append(group);
 const actions=node('div','kf-fixture-actions'),calendar=world.calendar;
 const timing=fixtureWindow(calendar,next,m,event,Date.now()/1000+serverOffset);
 const allowed=m&&(academy?world.academy.control:canManageMatch(m,youth)),available=timing.canPlay&&allowed,ready=!!m?.ready?.includes(world.mine);
 const play=fixtureAction(ready?'Готовность подтверждена':'Играть','fixture-play',()=>launchFixture(event,youth,'normal'));
 const quick=fixtureAction('Рассчитать','fixture-calculator',()=>launchFixture(event,youth,'quick'),true);
 play.dataset.fixtureAction='play';quick.dataset.fixtureAction='quick';
 play.disabled=!available||ready;
 quick.disabled=!available||ready||m.humans.length!==1;
 if(available&&m.humans.length!==1)quick.title='Быстрый расчёт доступен в матче против ИИ.';
 actions.append(play,quick);
 let note='';
 if(m?.live){
  const watch=fixtureAction('Смотреть матч','futbol',()=>navigateClub(academy?'academy-match':'matchday',youth));
  watch.classList.add('kf-fixture-watch');actions.append(watch);
 }else if(available&&timing.kickoff){
  const countdown=node('strong','kf-fixture-countdown',calendarRemaining(timing.kickoff));
  countdown.dataset.kickoffAt=timing.kickoff;
  const wait=node('p','kf-fixture-wait');wait.append(node('span','','Автостарт через'),countdown);actions.append(wait);
 }else if(m&&!allowed||youth&&!world.development.manageYouth)note=youth?'U19 готовит назначенный тренер.':'Матч запускает тренер.';
 else if(m)note='Матч запускается.';
 else if(timing.canTrain)note='«Играть» и «Рассчитать» откроются в день матча.';
 if(academy){academyActions(actions,m,event);root.append(actions);return;}const offer=trainingOffer(youth,null,'session'),data=trainingData(),team=youth?'youth':'main';
 const trained=timing.trainingDay!==null&&(data.teamDays?.[team]??-1)>=timing.trainingDay;
 const training=fixtureAction(trained?'Тренировка проведена':'Тренировки','dumbbell',()=>{
  fixtureTraining={youth,day:next.day};
  navigateClub('training',youth);
 },true);
 training.classList.add('kf-fixture-training');training.dataset.fixtureAction='training';
 training.disabled=!timing.canTrain||trained||offer.blocked||!offer.count;
 if(!trained&&offer.payment==='free')training.append(node('small','kf-fixture-training-stock','Бесплатно × '+offer.stock));
 if(!timing.running)note=calendar?.status==='paused'||calendar?.pausePending?'Игровое время на паузе.':'Игровой календарь ещё не запущен.';
 else if(!next)note='Тренировка откроется накануне матча.';
 else if(!note&&timing.trainingDay!==null&&calendar.day<timing.trainingDay)note='Тренировка откроется '+gameDate(timing.trainingDay)+'.';
 if(note)actions.append(node('p','kf-fixture-wait',note));
 actions.insertBefore(training,quick.nextSibling);root.append(actions);
}
function dashboardScorers(root,own,academy=false){
 const level=academy?own.level:dashboardScorerLevel??own.level,entries=new Map();
 const rounds=academy?world.academy.rounds.filter(e=>e.type==='league').map(e=>e.matches):dashboardYouth?(world.youthRounds||[]):world.results.filter(e=>e.type==='league').map(e=>e.matches);
 if(!academy)dashboardSelect(root,'Лига',level,v=>{dashboardScorerLevel=v;render();},true);
 for(const round of rounds)for(const match of round)for(const g of match.report?.goals||[]){
  if((level&&club(g.club)?.level!==level)||!g.player||g.player==='Гол')continue;
  const key=g.club+'|'+(g.playerId||g.player);
  const row=entries.get(key)||{name:g.player,country:g.country,club:g.club,goals:0};
  row.goals++;entries.set(key,row);
 }
 const rows=[...entries.values()].sort((a,b)=>b.goals-a.goals||a.name.localeCompare(b.name,'ru'));
 function drawRow(p,i) {
  const row=node('div','restored-scorer'+(p.club===own.id?' own':'')),info=node('div');
  info.append(playerName(p),node('small','',club(p.club)?.name||''));
  row.append(node('small','',i+1),info,node('b','',p.goals));return row;
 }
 const all=button('Все',()=>storeDialog('Лучшие бомбардиры'+(academy?' · Академия':dashboardYouth?' U19':''),f=>{
  f.append(node('p','muted small',level?labels[level]:'Все лиги'));
  const list=node('div','restored-scorer-full');
  if(rows.length)list.append(...rows.map(drawRow));
  else list.append(node('p','muted small','Пока нет сохранённых авторов голов.'));
  f.append(list);
 },()=>Promise.resolve(true),{submit:'Закрыть'}),true);
 all.classList.add('scorers-show-all');all.setAttribute('aria-label','Открыть всех бомбардиров');
 root.querySelector('.restored-panel-head').append(all);
 const preview=node('div','restored-scorer-preview');
 rows.forEach((p,i)=>{const row=drawRow(p,i);row.hidden=i>=5;preview.append(row);});
 if(!rows.length)preview.append(node('p','muted small','Пока нет сохранённых авторов голов.'));
 root.append(preview);
}
// Measure actual panel space, not the whole screen. Keep all controls in the flow.
function dashboardFitScale(fits,min=.58){if(fits(1))return 1;if(!fits(min))return min;let low=min,high=1;for(let i=0;i<10;i++){const mid=(low+high)/2;if(fits(mid))low=mid;else high=mid;}return Math.floor(low*1000)/1000;}
const dashboardFitPanels=new Set();
function resetDashboardPanel(panel){panel.classList.remove('dashboard-fit-active','dashboard-fit-overflow');panel.style.removeProperty('--row-space');panel.querySelectorAll('.restored-scorer-preview .restored-scorer').forEach((row,i)=>{row.hidden=i>=5;});}
function fitDashboardPanel(panel){const inner=panel.firstElementChild;if(!inner?.classList.contains('restored-panel-content')||!panel.isConnected)return true;panel.classList.add('dashboard-fit-active');const cs=getComputedStyle(panel),w=panel.clientWidth-parseFloat(cs.paddingLeft)-parseFloat(cs.paddingRight),h=panel.clientHeight-parseFloat(cs.paddingTop)-parseFloat(cs.paddingBottom);if(w<=0||h<=0)return false;if(panel.classList.contains('kf-dashboard-staff-panel'))return fitHomeStaff(panel);if(panel.classList.contains('restored-tactics'))return true;
 // Only the whitespace between rows can contract. Text, controls and crests stay at native size.
 function apply(space){
  panel.style.setProperty('--row-space',String(space));
  return inner.getBoundingClientRect().height<=h-1&&inner.scrollWidth<=w+1;
 }
 const scores=inner.querySelectorAll('.restored-scorer-preview .restored-scorer');
 if(scores.length){
  scores.forEach(row=>{row.hidden=true;});
  for(const row of scores){row.hidden=false;if(!apply(1)){row.hidden=true;break;}}
  return apply(1);
 }
 if(apply(1))return true;
 if(!panel.matches('.restored-standings,.restored-youth'))return false;
 return apply(dashboardFitScale(apply,.2));
}
// Home alone is one viewport. Divide the real staff area into readable percentage rows;
// unusual rosters use a single range selector, never nested arrows or a growing page.
const homeStaffOffset=new Map();
function homeStaffLayout(w,h,n,touch=false){
 const comfortable=touch?42:36,minimum=touch?32:25;
 const cols=w>=460&&(n>4||(n>1&&h<2*comfortable))?2:1,lines=Math.max(1,Math.ceil(n/cols));
 const floor=n<=8?minimum:comfortable;
 const rows=Math.max(1,Math.min(lines,Math.floor((h+.01)/floor)));
 return {cols,capacity:rows*cols,share:Math.min(100/rows,100*Math.min(62,Math.max(46,h*.13))/Math.max(h,1))};
}
function fitHomeStaff(panel){
 const list=panel.querySelector('.kf-dashboard-staff-list');
 if(!list||!list.clientHeight||!list.clientWidth)return true;
 const cards=[...list.querySelectorAll(':scope > [data-staff-entry]')];
 if(!cards.length)return true;
 const head=panel.querySelector('.restored-panel-head');
 let select=head.querySelector('.kf-home-staff-range');
 if(!select){
  select=node('select','kf-home-staff-range');select.hidden=true;select.setAttribute('aria-label','Страница персонала');
  head.querySelector('button')?.before(select);
 }
 const key=world.mine+'|'+list.dataset.staffTeam,coarse=matchMedia('(pointer:coarse)').matches;
 const layout=()=>homeStaffLayout(list.clientWidth,list.clientHeight,cards.length,coarse);
 // The extra control may itself wrap the heading; measure again before choosing rows.
 let plan=layout();select.hidden=plan.capacity>=cards.length;
 plan=layout();
 const pages=Math.ceil(cards.length/plan.capacity);
 const focused=document.activeElement?.closest('[data-staff-entry]');
 const opener=panel.contains(focused)?focused.dataset.staffEntry:document.querySelector('.kf-job-detail[open]')?.dataset.opener;
 const ix=opener?cards.findIndex(e=>e.dataset.staffEntry===opener):-1;
 const offset=ix>=0?ix:homeStaffOffset.get(key)||0;
 const page=Math.min(pages-1,Math.max(0,Math.floor(offset/plan.capacity)));
 select.hidden=pages<=1;
 list.style.setProperty('--home-staff-cols',String(plan.cols));
 list.style.setProperty('--home-staff-row',plan.share+'%');
 list.dataset.compact=String(list.clientHeight*plan.share/100<34);
 // Keep a stable native select (and keyboard focus) across a refit or new snapshot.
 if(pages>1&&select.dataset.range!==cards.length+':'+plan.capacity){
  const options=[];
  for(let i=0;i<pages;i++){
   const first=i*plan.capacity+1,last=Math.min(cards.length,first+plan.capacity-1);
   const opt=node('option','',first+(last>first?'–'+last:'')+' / '+cards.length);opt.value=String(i);options.push(opt);
  }
  select.replaceChildren(...options);select.dataset.range=cards.length+':'+plan.capacity;
 }
 function show(i){
  const start=i*plan.capacity;homeStaffOffset.set(key,start);
  cards.forEach((card,j)=>{card.hidden=j<start||j>=start+plan.capacity;});
  select.value=String(i);
 }
 select.onchange=()=>show(Number(select.value));show(page);return true;
}
let dashboardPage=2;
function dashboardPages(grid,panels){
 let bar=grid.previousElementSibling;
 if(!bar?.matches('.kf-dash-pages')){
  bar=node('div','kf-dash-pages');const select=node('select');select.setAttribute('aria-label','Раздел главного экрана');
  for(const [i,p] of panels.entries()){
   const opt=node('option','',p.querySelector('h3')?.textContent||String(i+1));opt.value=String(i);select.append(opt);
  }
  const move=n=>{dashboardPage=(n+panels.length)%panels.length;fitDashboardGrid(grid);};
  // Safari on iOS may open the native picker when a neighbouring button focuses
  // a select. Paging must only change the visible panel, never focus the picker.
  const step=delta=>{if(document.activeElement===select)select.blur();move(dashboardPage+delta);};
  const prev=button('',()=>step(-1),true),next=button('',()=>step(1),true);
  prev.classList.add('kf-dash-arrow','kf-dash-arrow-prev');next.classList.add('kf-dash-arrow','kf-dash-arrow-next');
  prev.setAttribute('aria-label','Предыдущий раздел');next.setAttribute('aria-label','Следующий раздел');
  select.onchange=()=>move(Number(select.value));bar.append(prev,select,next);grid.before(bar);
 }
 grid.classList.add('kf-paged');dashboardPage=Math.min(dashboardPage,panels.length-1);
 bar.querySelector('select').value=String(dashboardPage);
 panels.forEach((p,i)=>p.classList.toggle('kf-off-page',i!==dashboardPage));
}
function fitDashboardGrid(grid){
 if(!grid.isConnected)return;
 const panels=[...grid.querySelectorAll(':scope > .restored-panel')];
 const desktop=matchMedia('(min-width:1101px)').matches,backdrop=grid.closest('.career-work-backdrop');
 if(desktop||backdrop){
  if(grid.previousElementSibling?.matches('.kf-dash-pages'))grid.previousElementSibling.remove();
 }
 grid.classList.remove('dashboard-flow-layout','kf-paged');
 for(const panel of panels){panel.classList.remove('kf-off-page');resetDashboardPanel(panel);}
 if(!desktop&&backdrop){grid.classList.add('dashboard-flow-layout');return;}
 if(!desktop)dashboardPages(grid,panels);
 // Header and footer are auto tracks. The grid already owns exactly what is left,
 // including on rotation, with a wrapped club notice or a change of browser chrome.
 const available=desktop?panels:[panels[dashboardPage]];
 for(const panel of available){
  if(!fitDashboardPanel(panel))panel.classList.add('dashboard-fit-overflow');
 }
}
let dashboardResizeFrame=0;
function scheduleDashboardFit(){
 cancelAnimationFrame(dashboardResizeFrame);
 dashboardResizeFrame=requestAnimationFrame(()=>{
  for(const grid of dashboardFitPanels){
   if(grid.isConnected)fitDashboardGrid(grid);
   else{dashboardFitObserver?.unobserve(grid);dashboardFitPanels.delete(grid);}
  }
 });
}
const dashboardFitObserver=typeof ResizeObserver==='function'?new ResizeObserver(scheduleDashboardFit):null;
function setupDashboardFit(grid){
 for(const old of dashboardFitPanels)if(!old.isConnected){dashboardFitObserver?.unobserve(old);dashboardFitPanels.delete(old);}
 for(const panel of grid.querySelectorAll(':scope > .restored-panel')){
  if(panel.firstElementChild?.classList.contains('restored-panel-content'))continue;
  const inner=node('div','restored-panel-content');inner.append(...panel.childNodes);panel.append(inner);
 }
 dashboardFitPanels.add(grid);fitDashboardGrid(grid);dashboardFitObserver?.observe(grid);
 if(document.fonts?.ready)document.fonts.ready.then(()=>{if(grid.isConnected)scheduleDashboardFit();});
}
window.addEventListener('resize',scheduleDashboardFit);

let graduateNoticeKey='';
function graduateList(){return world?.development?.graduates||[];}
function openGraduateDecision(){
 const list=graduateList();if(!list.length||$('store-dialog')?.open||$('youth-graduate-dialog')?.open)return;
 const d=node('dialog','youth-graduate-dialog');d.id='youth-graduate-dialog';d.setAttribute('aria-label','Выпускники молодёжной академии');const head=node('header','youth-graduate-head'),title=node('div');title.append(node('small','eyebrow','KHAIB / АКАДЕМИЯ U19'),node('h2','','Время принимать решение'),node('p','muted small','Эти футболисты достигли 21 года и больше не могут выступать за молодёжку.'));head.append(clubCrest(club(world.mine)),title,button('Позже ×',()=>d.close(),true));d.append(head);const body=node('div','youth-graduate-body');d.append(body);
 for(const x of list){const p=x.player,card=node('article','youth-graduate-card'),info=node('div','youth-graduate-info');info.append(playerName(p,'h3'),node('small','muted',detailRoleName(p)+' · '+p.age+' лет · потенциал '+p.potential),playerNationality(p));const top=node('div','youth-graduate-player');top.append(quality('b','market-online-rating',p.rating),info,node('span','youth-graduate-age','21+'));card.append(top);
 const actions=node('div','youth-graduate-actions'),contract=button('Подписать контракт с основой',async()=>{if(await act('youth-graduate',{player:p.id,mode:'contract'})){d.close();if(graduateList().length)openGraduateDecision();}});contract.disabled=trainingData().blocked||world.development.main.length+(world.development.loans||[]).filter(l=>l.from===world.mine).length>=30;actions.append(contract);if(contract.disabled)actions.append(node('small','muted','Контракт недоступен во время матча или при заполненной основе.'));
 const offers=node('div','youth-graduate-offers');offers.append(node('strong','','Предложения покупки'));for(const o of x.offers||[]){const b=button('',async()=>{if(await act('youth-graduate',{player:p.id,mode:'sale',club:o.club,price:o.price})){d.close();if(graduateList().length)openGraduateDecision();}},true);b.append(badge(club(o.club)),node('strong','',marketMoney(o.price)),node('span','','Продать →'));offers.append(b);}if(!x.offers?.length)offers.append(node('p','muted small','Пока нет доступных покупателей. Игрок остаётся в списке выпускников.'));card.append(actions,offers);body.append(card);}
 d.addEventListener('close',()=>d.remove());document.body.append(d);d.showModal();
}
function graduateNotice(){
 const list=graduateList();if(!list.length){graduateNoticeKey='';return;}const key=world.mine+'|'+list.map(x=>x.player.id).sort().join('|');if(key===graduateNoticeKey||tab!=='home'||document.querySelector('dialog[open]'))return;graduateNoticeKey=key;openGraduateDecision();
}

// The dashboard lists people, not vacancies or links into the staffing screens.
function dashboardStaffEntries(d){
 if(!world?.mine)return [];
 const store=world.store||{},employment=store.employment?.staff||{},profile=store.leadership||{};
 const people=new Map((profile.people||[]).map(p=>[p.role,p]));
 const currentRole=store.profession||profile.role;
 const academy=world.academy?.staff||{},scouts=scoutCapacity().staff;
 const legacy={
  president:store.president||people.get('president')?.human,
  'club-manager':currentRole==='manager'||employment.manager||store.clubManager||(people.has('manager')&&!people.get('manager').acting),
  'coach-main':currentRole==='coach'||employment.coach||store.coaches?.main||(people.has('coach')&&!people.get('coach').acting),
  'coach-reserve':store.coaches?.reserve,'coach-keeper':store.coaches?.keeper,'coach-youth':store.coaches?.youth,
  'academy-coach':['red','green','gold'].some(t=>academy[t]),'academy-scout':academy.scout,
  psychologist:Object.values(store.psychologists||{}).some(Boolean),surgeon:doctorState(d).hired,
  scout:scouts>0
 };
 const entries=[];
 for(const [role,spec] of Object.entries(staffRoles)){
  const data=staffDevelopment(role);
  if(!(data?.hired??legacy[role]))continue;
  if(role==='scout'){
   const members=data?.members;
   if(Array.isArray(members)&&members.length){
    members.forEach((member,i)=>{if(member.hired!==false)entries.push({role,label:member.label||'Скаут №'+(i+1),data:member,key:role+':'+i});});
    continue;
   }
   if(scouts>1){
    for(let i=0;i<scouts;i++)entries.push({role,label:'Скаут №'+(i+1),data:null,key:role+':'+i});
    continue;
   }
  }
  entries.push({role,label:spec.label,data,key:role});
 }
 return entries;
}
function dashboardStaffAssignments(d,scope){
 const entries=dashboardStaffEntries(d).map(e=>({...e,hired:true,open:()=>{
  if(e.data){staffDetails(e.label,null,{role:e.role,data:e.data});return;}
  const note=node('div','kf-staff-detail-copy');
  note.append(node('p','muted small','Сервер пока не передал характеристики сотрудника.'));
  staffDetails(e.label,note,{role:e.role,data:{hired:true,active:true,attributes:[]}});
 }}));
 // The stand-alone academy retains the two original hiring offers; the club summary is assignments only.
 if(scope==='academy'&&world.mine&&world.academy){
  for(const offer of academyStaffOffers(world.academy)){
   if(offer.hired||entries.some(e=>e.role===offer.role))continue;
   const {role,label}=offer;
   entries.push({role,label,hired:false,offer,open:openStaffShop});
  }
 }
 const roles=scope==='main'?['president','club-manager','coach-main','surgeon','psychologist']:staffTeamSpecs.find(team=>team.key===scope)?.roles||[];
 return roles.flatMap(role=>entries.filter(e=>e.role===role));
}
function dashboardStaff(grid,d,scope='main'){
 const title=scope==='youth'?'Персонал молодёжки U19':scope==='academy'?'Персонал академии':'Персонал клуба';
 const staff=dashboardPanel(grid,title,scope==='academy'?'shield-halved':'users','restored-medical kf-dashboard-staff-panel',scope==='academy'?openStaffShop:()=>navigateClub('staff'));
 const link=staff.querySelector('.restored-panel-head button');link?.setAttribute('aria-label',scope==='academy'?'Магазин персонала':'Управление персоналом клуба');
 const body=node('div','dashboard-staff-body kf-dashboard-staff-list');body.dataset.staffTeam=scope;staff.append(body);
 const entries=dashboardStaffAssignments(d,scope);
 for(const entry of entries)body.append(staffRosterRow(entry));
 if(!entries.length)body.append(node('p','kf-dashboard-staff-empty','Нет назначенных специалистов.'));
 return staff;
}
function staffDetails(title,card,development=null){
 const abort=new AbortController(),opener=document.activeElement;
 const sourceList=opener?.closest('.kf-staff-directory,.kf-dashboard-staff-list'),sourceKey=opener?.dataset.staffEntry;
 const single=development?.singlePage===true;
 const d=node('dialog','kf-job-detail'+(single?' kf-job-single':'')),head=node('header','kf-job-heading'),close=button('Закрыть ×',()=>d.close(),true);
 close.classList.add('window-close-danger');close.autofocus=true;head.append(node('strong','',title),close);
 const people=development&&!development.preview&&development.data?.members?.length>1?development.data.members:null;
 const selector=node('nav','kf-job-member-nav'),person=node('span'),body=node('div','kf-job-page'),pager=node('nav','kf-job-pager'),position=node('span');
 const memberPrev=button('‹',()=>switchMember(-1),true),memberNext=button('›',()=>switchMember(1),true);
 const prev=button('‹ Назад',()=>go(page-1),true),next=button('Далее ›',()=>go(page+1),true);
 selector.setAttribute('aria-label','Выбор скаута');memberPrev.setAttribute('aria-label','Предыдущий скаут');memberNext.setAttribute('aria-label','Следующий скаут');
 pager.setAttribute('aria-label','Страницы карточки сотрудника');position.setAttribute('aria-live','polite');person.setAttribute('aria-live','polite');
 selector.append(memberPrev,person,memberNext);pager.append(prev,position,next);selector.hidden=!people;
 d.setAttribute('aria-label',title);if(sourceKey)d.dataset.opener=sourceKey;d.append(head,selector,body);if(!single)d.append(pager);
 if(card)card.addEventListener('click',e=>{if(e.target.closest('button'))d.close();},{capture:true,signal:abort.signal});
 d.onclick=e=>{if(e.target===d)d.close();};
 let member=0,parts=[],groups=[],pages=[],page=0,frame=0,observer=null,repairs=[];
 function cleanup(){
  for(const el of [...parts,...groups.map(g=>g.el)])el.removeAttribute('data-kf-offpage');
  for(const restore of repairs)restore();repairs=[];parts=[];groups=[];
 }
 function collect(el,root=false){
  if(el.hidden||el.matches('.kf-job-legacy-profile .staff-candidate-profile,.kf-job-legacy-profile .board-person-identity'))return;
  // Split logical groups into their real rows; keep the original action nodes/listeners.
  const nested=root||el.matches('.kf-detail-long-text,.kf-staff-development-record,.kf-staff-profile-card,.kf-staff-profile-facts,.kf-staff-attributes,.kf-staff-effects,.staff-candidate-profile,.kf-job-actions,.kf-owner-stats');
  const start=parts.length;
  if(nested&&el.children.length){
   for(const child of el.children)collect(child);
   groups.push({el,start,end:parts.length});
  }else if(el.textContent.trim()||el.matches('button,img,svg,input,select')||el.childElementCount)parts.push(el);
 }
 function range(a,b){
  for(let i=0;i<parts.length;i++)parts[i].toggleAttribute('data-kf-offpage',i<a||i>=b);
  for(const g of groups)g.el.toggleAttribute('data-kf-offpage',g.start===g.end||g.end<=a||g.start>=b);
 }
 function fits(){return body.scrollHeight<=body.clientHeight+1;}
 function showAll(){range(0,parts.length);}
 function go(n){
  page=Math.max(0,Math.min(pages.length-1,n));const [a,b]=pages[page]||[0,parts.length];range(a,b);
  position.textContent=(page+1)+' / '+Math.max(1,pages.length);const focused=document.activeElement;
  prev.disabled=page===0;next.disabled=page>=pages.length-1;
  if(focused===next&&next.disabled&&!prev.disabled)prev.focus({preventScroll:true});
  if(focused===prev&&prev.disabled&&!next.disabled)next.focus({preventScroll:true});
 }
 function indexParts(){
  parts=[];groups=[];for(const child of body.children)collect(child,true);
 }
 function splitLongText(el){
  if(el.childElementCount||!el.matches('small,p,span,div')||el.textContent.length<120)return false;
  const original=el.textContent,words=original.match(/\S+\s*|\s+/gu)||[],chunks=[];let chunk='';
  for(const word of words){
   if(chunk.length+word.length>90&&chunk){chunks.push(chunk);chunk='';}
   if(word.length>90){if(chunk){chunks.push(chunk);chunk='';}const letters=Array.from(word);while(letters.length)chunks.push(letters.splice(0,75).join(''));}
   else chunk+=word;
  }
  if(chunk)chunks.push(chunk);if(chunks.length<2)return false;
  el.replaceChildren(...chunks.map(s=>node('span','kf-detail-text-piece',s)));
  el.classList.add('kf-detail-long-text');repairs.push(()=>{el.textContent=original;el.classList.remove('kf-detail-long-text');});
  return true;
 }
 function fit(){
  if(!d.open||single)return;const anchor=parts[pages[page]?.[0]??0],focused=document.activeElement;
  showAll();pager.hidden=true;
  if(fits()){pages=[[0,parts.length]];go(0);return;}
  pager.hidden=false;pages=[];let start=0;
  for(let i=0;i<parts.length;i++){
   range(start,i+1);if(fits())continue;
   if(i>start){pages.push([start,i]);start=i;range(i,i+1);}
   // A long generated report can exceed a page even by itself (e.g. a list of player names).
   if(!fits()&&splitLongText(parts[i])){
    showAll();indexParts();fit();return;
   }
  }
  pages.push([start,parts.length]);
  const keep=parts.findIndex(p=>p===focused||p.contains(focused)),index=keep>=0?keep:parts.indexOf(anchor);
  go(Math.max(0,pages.findIndex(([a,b])=>index>=a&&index<b)));
 }
 function schedule(){cancelAnimationFrame(frame);frame=requestAnimationFrame(fit);}
 function mount(){
  cleanup();body.replaceChildren();
  if(development){
   const data=people?people[member]:development.data;
   const panel=staffDevelopmentPanel(development.role,data,development.preview);body.append(panel);
   if(single&&data?.profile?.editToken){const identity=panel.querySelector('.kf-staff-profile-person');if(identity)staffIdentityEditor(identity,panel,development.role,data,d);}
  }
  if(card){
   const actual=!!development&&!development.preview&&development.data?.hired!==false;
   card.classList.toggle('kf-job-legacy-profile',actual);body.append(card);
  }
  if(people){const m=people[member],profile=staffDisplayProfile(development.role,m),name=staffPersonName(profile.identity)||m.label||'Скаут',country=staffRosterCountry(profile.identity?.country);
   person.textContent=name+(country?' · '+scoutCountry(country):'')+' ('+(member+1)+' / '+people.length+')';
   memberPrev.disabled=!member;memberNext.disabled=member===people.length-1;
  }
  if(single){body.scrollTop=0;}else{indexParts();pages=[];page=0;fit();}
 }
 function switchMember(step){
  const focused=document.activeElement;member=Math.min(people.length-1,Math.max(0,member+step));mount();
  if(focused===memberNext&&memberNext.disabled)memberPrev.focus({preventScroll:true});
  else if(focused===memberPrev&&memberPrev.disabled)memberNext.focus({preventScroll:true});
 }
 d.addEventListener('close',()=>{abort.abort();observer?.disconnect();cancelAnimationFrame(frame);cleanup();d.remove();
  const back=opener?.isConnected?opener:[...(sourceList?.querySelectorAll('[data-staff-entry]')||[])].find(el=>el.dataset.staffEntry===sourceKey);
  if(back?.isConnected&&!document.querySelector('dialog[open]:modal:not(#shared-career-window)'))back.focus({preventScroll:true});},{once:true});
 document.body.append(d);d.showModal();mount();
 if(typeof ResizeObserver==='function'){observer=new ResizeObserver(schedule);observer.observe(d);}
 window.addEventListener('resize',schedule,{signal:abort.signal});
 document.fonts?.ready.then(()=>{if(d.open)schedule();});
}
function staffGrade(tier){return ({red:'RED',silver:'GREEN',green:'GREEN',gold:'GOLD',platinum:'PLATINUM',basic:'RED',pro:'GREEN',elite:'GOLD'})[tier]||'';}
// Old staff contracts may contain a saved role-grade suffix. Render only
// recognised personnel titles; never rewrite names or non-personnel deals.
function staffLabel(role,tier){return role;}
function staffContractTitle(q){
 const name=q.name;
 if(q.player||q.playerProfile||['buy','loan','sell'].includes(q.kind))return name;
 const staffProduct=world.store?.shop?.find(p=>p.id===(q.product||q.data?.product));
 const personnel=q.action==='scout-hire'||q.action==='medical'||q.kind==='staff'||q.staffProfile||q.data?.staffProfile||staffRoles[staffProduct?.type]||/^staff:/.test(q.key||'')||/^hire-(main|youth|keeper|reserve|manager)$/.test(q.kind||'');
 if(!personnel||typeof name!=='string')return name;
 const role='(?:Президент(?: клуба)?|Менеджер(?: клуба)?|Управляющий клуба|Главный тренер|Тренер(?: U19| молод[ёе]ж(?:ки|ной команды)| вратарей| резерва| академии)?|Скаут(?: академии)?|Психолог|Врач|Массажист|Терапевт|Хирург)';
 const grade='(?:RED|GREEN|SILVER|GOLD|PLATINUM|Красн(?:ый|ая)|Зел[ёе]н(?:ый|ая)|Серебрянн?(?:ый|ая)|Золот(?:ой|ая)|Платинов(?:ый|ая))';
 return name.replace(new RegExp('(^| · )('+role+') · '+grade+'$','iu'),'$1$2');
}

// Visual identity is independent of product tiers, ownership, permissions and player-rating colors.
const staffRoles={
 president:{label:'Президент',section:'office',group:'Руководство',icon:'crown',purpose:'Финансы и развитие клуба'},
 'club-manager':{label:'Менеджер',section:'office',group:'Руководство',icon:'user-tie',purpose:'Управление клубом'},
 'coach-main':{label:'Главный тренер',section:'coaches',group:'Тренерский штаб',icon:'clipboard-list',purpose:'Состав и тактика'},
 'coach-reserve':{label:'Тренер резерва',section:'coaches',group:'Тренерский штаб',icon:'people-group',purpose:'Подготовка резерва'},
 'coach-youth':{label:'Тренер U19',section:'coaches',group:'Тренерский штаб',icon:'person-running',purpose:'Развитие состава U19'},
 'coach-keeper':{label:'Тренер вратарей',section:'coaches',group:'Тренерский штаб',icon:'hand',purpose:'Подготовка вратарей'},
 psychologist:{label:'Психолог',section:'support',group:'Поддержка команды',icon:'brain',purpose:'Психологическая подготовка'},
 'academy-coach':{label:'Тренер академии',section:'academy',group:'Академия',icon:'user-graduate',purpose:'Развитие воспитанников'},
 'academy-scout':{label:'Скаут академии',section:'academy',group:'Академия',icon:'magnifying-glass',purpose:'Поиск талантов академии'},
 scout:{label:'Скаут',section:'scouting',group:'Скаутская сеть',icon:'binoculars',purpose:'Поиск молодых игроков'},
 surgeon:{label:'Врач',section:'doctor',group:'Медицинский центр',icon:'truck-medical',purpose:'Лечит травмы игроков'}
};
function staffRoleCard(card,role){
 const spec=staffRoles[role];if(!spec)return card;
 card.dataset.staffRole=role;card.dataset.staffSection=spec.section;return card;
}
function staffRoleIcon(role){
 const icon=tileIcon(staffRoles[role].icon);icon.classList.add('kf-role-icon');icon.setAttribute('aria-hidden','true');return icon;
}
// Team assignment is independent of department accents and the stored role ID.
const staffTeamSpecs=[
 {key:'main',label:'Основной состав',short:'Основа',roles:['coach-main','coach-reserve','president','club-manager','coach-keeper','psychologist','surgeon']},
 {key:'youth',label:'Молодёжка U19',short:'U19',roles:['coach-youth','scout']},
 {key:'academy',label:'Академия',short:'Академия',roles:['academy-coach','academy-scout']}
];
const staffCommonRoles=new Set(['president','club-manager','coach-keeper','psychologist','surgeon']);
const staffScopeNotes={'coach-reserve':'Резерв','coach-keeper':'Основа и U19',surgeon:'Основа и U19',psychologist:'Основа и U19'};
let staffTeamClub=null,staffTeamPages=new Map();
function staffTeamCursor(key){
 if(staffTeamClub!==world.mine){staffTeamClub=world.mine;staffTeamPages=new Map();}
 if(!staffTeamPages.has(key))staffTeamPages.set(key,{});
 return staffTeamPages.get(key);
}
function staffTeamEntries(entries,team){return team.roles.flatMap(role=>entries.filter(e=>e.role===role));}
function staffTeamLayout(width,height,groups,detail=false){
 const n=groups.length,columns=n===3&&(width>=570||detail&&width>=470&&height<230)?3:1,sectionGap=6,rowGap=4,headingGap=4;
 if(!detail&&n===3&&columns===1&&height<149){
  // On short desktop viewports keep a full-height button by moving the team label and pager beside it.
  const line=Math.max(1,Math.min(34,Math.floor((height-(n-1)*sectionGap)/n)));
  return {columns,heading:line,line,capacity:groups.map(()=>1),common:false,inline:true};
 }
 const allot=(height-(columns===1?(n-1)*sectionGap:0))/(columns===1?n:1);
 const heading=Math.max(14,Math.min(detail?24:21,Math.floor(allot*.37)));
 const common=groups.some(g=>g.common)&&allot>=heading+headingGap+(detail?32:26)+(columns===1?6:16);
 const line=Math.max(1,Math.min(detail?47:34,Math.floor(allot-heading-headingGap-(common&&columns===1?16/n:common?16:0))));
 const capacity=groups.map(()=>1);
 if(columns>1){
  for(const [i,g] of groups.entries()){
   const room=height-heading-headingGap-(common&&g.common?16:0);
   capacity[i]=Math.max(1,Math.min(g.count||1,Math.floor((room+rowGap)/(line+rowGap))));
  }
 }else{
  let room=height-(n-1)*sectionGap-n*(heading+headingGap+line)-(common?16:0);
  while(room>=line+rowGap){
   let best=-1;
   for(const [i,g] of groups.entries())if(g.count>capacity[i]&&(best<0||g.count-capacity[i]>groups[best].count-capacity[best]))best=i;
   if(best<0)break;
   capacity[best]++;room-=line+rowGap;
  }
 }
 return {columns,heading,line,capacity,common};
}
const staffRoleAbbreviations={
 president:'П','club-manager':'М','coach-main':'ГТ','coach-reserve':'ТМ','coach-keeper':'ТВ','coach-youth':'ТМ',
 'academy-coach':'ТА',psychologist:'П',scout:'С','academy-scout':'СА',surgeon:'В'
};
const staffLeaderRole={president:'president','club-manager':'manager','coach-main':'coach'};
const staffViewerRows=new WeakMap();
let staffViewerProfile=null,staffViewerRequest=null;
function staffRosterCountry(value){
 const code=typeof value==='string'?value.trim().toUpperCase():'';
 return ENTRY_COUNTRY_CODES.includes(code)?code:'';
}
function staffRosterViewerRole(){return world?.store?.profession||world?.store?.leadership?.role||'';}
function staffRosterViewerScope(){
 return typeof session==='string'&&session&&session!=='guest'&&world?.mine
  ?JSON.stringify([session,world.mine,staffRosterViewerRole()]):'';
}
function staffRosterOwnProfile(){
 const scope=staffRosterViewerScope();
 return scope&&staffViewerProfile?.scope===scope?staffViewerProfile.profile:null;
}
function staffPersonName(profile){return [profile?.name,profile?.surname].filter(x=>typeof x==='string'&&x.trim()).map(x=>x.trim()).join(' ');}
function staffPersonInitials(name){return name.trim().split(/\s+/u).filter(Boolean).slice(0,2).map(p=>Array.from(p)[0]).join('').toUpperCase();}
// Earlier servers used the login in the public name field when no game name was set.
function staffLegacyColleagueIdentity(p,role){
 const identity=p?.identity||p||{},name=staffPersonName(identity);
 if(p?.identity)return identity;
 const login=world?.store?.employment?.staff?.[role]?.login;
 if(!identity.surname&&(!/\s/u.test(name)||typeof login==='string'&&name.toLowerCase()===login.trim().toLowerCase()))return {...identity,name:null};
 return identity;
}
function staffRosterIdentity(e,data){
 if(!e.hired||!world?.mine)return {name:'',country:''};
 // A canonical, allowlisted staff profile is for this exact appointment only.
 if(data?.profile?.identity){
  const who=data.profile.identity;return {name:staffPersonName(who),country:staffRosterCountry(who.country)};
 }
 const store=world.store||{},leader=staffLeaderRole[e.role],own=!!leader&&staffRosterViewerRole()===leader;
 const colleague=leader?store.leadership?.people?.find(p=>p.role===leader&&!p.acting):null;
 const human=own||data?.human===true||colleague?.human===true||!!(leader&&store.employment?.staff?.[leader]);
 let profile=null;
 if(human){
  profile=own?staffRosterOwnProfile():colleague?.human===true?staffLegacyColleagueIdentity(colleague.profile,leader):null;
  return {name:staffPersonName(profile),country:staffRosterCountry(profile?.country)};
 }
 if(e.role==='scout'&&data?.members?.length>1)return {name:'',country:'',group:true};
 if(e.role==='club-manager')profile=store.clubManager?.profile||(colleague?.human===false?colleague.profile:null);
 else if(e.role.startsWith('coach-'))profile=store.coaches?.[e.role.slice(6)]?.profile||(colleague?.human===false?colleague.profile:null);
 return {name:staffPersonName(profile)||staffPersonName(data?.identity),country:staffRosterCountry(profile?.country)||staffRosterCountry(data?.identity?.country)||staffRosterCountry(data?.country)};
}
function staffRosterRequestOurProfile(){
 const scope=staffRosterViewerScope();
 if(!scope||staffViewerProfile?.scope===scope||staffViewerRequest?.scope===scope)return;
 const request={scope};staffViewerRequest=request;
 function apply(profile){
  if(staffViewerRequest!==request||staffRosterViewerScope()!==scope)return;
  staffViewerProfile={scope,profile};headerProfile=profile;
  const changed=new Set();
  for(const row of document.querySelectorAll('.kf-staff-line[data-staff-viewer]')){
   const action=staffViewerRows.get(row);if(action?.scope!==scope)continue;
   const height=row.getBoundingClientRect().height;
   action.paint();
   const grid=row.closest('.restored-dash-grid');
   if(grid&&Math.abs(row.getBoundingClientRect().height-height)>.5)changed.add(grid);
  }
  for(const grid of changed)fitDashboardGrid(grid);
  updateClubHeader();
 }
 fetch('/api/account.php?action=me',{cache:'no-store',credentials:'same-origin'})
  .then(r=>r.json()).then(x=>apply(x.user?.career?.manager||{}),()=>apply({}))
  .finally(()=>{if(staffViewerRequest===request)staffViewerRequest=null;});
}
function staffRosterRow(e,detail=false){
 const data=detail?e.progress:e.data,progress=data?staffRoleProgress(e.role,data):null,role=staffRoles[e.role];
 const b=staffRoleCard(button('',e.open,true),e.role),badge=node('span','kf-staff-line-badge restored-player-avatar',staffRoleAbbreviations[e.role]);
 const copy=node('span','kf-team-staff-copy'),heading=node('strong','player-national-name');
 const label=node('span','player-national-text',e.label),meta=node('small','muted kf-staff-line-meta');
 const end=node('span','kf-team-staff-end restored-youth-rating');
 const cadence=e.role==='academy-coach'?world.academy?.pace?.growth:e.role==='academy-scout'?world.academy?.pace?.search:null;
 const note=e.offer?e.offer.days+' игр. дн.':staffScopeNotes[e.role]||(Number.isFinite(cadence)&&cadence>0?cadence+' игр. дн.':e.note||role.purpose);
 const offer=e.offer,occupation=e.hired?'В штате':'Вакансия';
 const display=detail?staffLabel(e.label,e.tier):e.label,cta=offer?(offer.request?'Запросить · ':'')+offer.price+' КС':null;
 const level=e.hired&&Number.isFinite(progress?.level)?progress.level:null;
 const atMax=level!==null&&progress.xpNext===null;
 const hasXp=level!==null&&(atMax||(Number.isFinite(progress.xp)&&progress.xp>=0&&Number.isFinite(progress.xpNext)&&progress.xpNext>0));
 const xp=hasXp?staffProgressText(progress):'';
 const inactive=e.hired&&data&&!data.human&&data.active===false;
 b.classList.add('kf-team-staff-row','kf-staff-line','restored-youth-player');b.dataset.staffEntry=e.key||e.role;b.dataset.employment=e.hired?'hired':'vacant';
 if(staffCommonRoles.has(e.role))b.dataset.common='true';
 if(data)b.dataset.development='true';
 if(data?.human)b.dataset.human='true';
 if(offer)b.disabled=!offer.canChoose;
 b.setAttribute('aria-haspopup','dialog');badge.setAttribute('aria-hidden','true');
 function paint(){
  const person=staffRosterIdentity(e,data);
  const geography=person.country?'Страна: '+scoutCountry(person.country):e.hired&&!person.group?'Страна не указана':'';
  const position=staffRoleAbbreviations[e.role];
  badge.textContent=staffPersonInitials(person.name)||position;
  label.textContent=person.name||e.label;
  const flag=person.country?playerFlag(person):null;
  if(flag){flag.title=geography;flag.setAttribute('aria-label',geography);}
  heading.replaceChildren(...(flag?[flag,label]:[label]));
  meta.textContent=[person.name?position+' · '+e.label:note,!person.country&&e.hired&&!person.group?'Страна не указана':'',offer?(offer.canChoose?(offer.request?'Запросить':'Нанять'):'Наём недоступен'):inactive?'Неактивен':''].filter(Boolean).join(' · ');
  b.title=[display,person.name,note,occupation,inactive?'Неактивен':'',geography,xp].filter(Boolean).join(' · ');
  b.setAttribute('aria-label',offer?[e.label,cta,offer.canChoose?'Открыть магазин персонала':'Наём недоступен'].join(' · '):
   [display,person.name,note,occupation,inactive?'Неактивен':'',geography,level!==null?(data?.human?'карьерный уровень ':'уровень ')+level:'',xp,'Характеристики'].filter(Boolean).join(' · '));
 }
 paint();copy.append(heading,meta);
 end.append(node('b',offer?'kf-staff-line-price':'kf-staff-line-rating',offer?offer.price+' КС':level!==null?'Ур. '+level:occupation));
 if(hasXp){
  const meter=staffMeter(atMax?1:progress.xp,atMax?1:progress.xpNext,'','xp');
  meter.classList.add('restored-potential-track');
  meter.title=atMax?'Максимальный уровень':'Опыт до следующего уровня · '+xp;
  end.append(meter);
 }
 b.append(badge,copy,end);
 const scope=e.hired&&staffLeaderRole[e.role]===staffRosterViewerRole()?staffRosterViewerScope():'';
 if(scope){b.dataset.staffViewer='true';staffViewerRows.set(b,{scope,paint});}
 return b;
}
function staffTeamLists(host,{scope='all',state={},detail=false}={}){
 host.classList.add('kf-ac-staff','kf-staff-teams');
 const teams=staffTeamSpecs.filter(team=>scope==='all'||team.key===scope);
 let layout,width=300,height=teams.length===1?128:220,empty='Нет назначенных специалистов.';
 const groups=teams.map(team=>{
  const section=node('section','kf-team-staff-group'),header=node('div','kf-team-staff-heading'),title=node('h4','',team.label),list=node('div','kf-team-staff-list');
  const controls=node('div','kf-team-staff-pager'),position=node('span');
  const prev=button('‹',()=>step(-1),true),next=button('›',()=>step(1),true);
  section.dataset.staffTeam=team.key;section.setAttribute('aria-label',team.label);
  prev.setAttribute('aria-label',team.label+': предыдущая страница');next.setAttribute('aria-label',team.label+': следующая страница');
  position.setAttribute('aria-live','polite');controls.append(prev,position,next);header.append(title,controls);section.append(header,list);host.append(section);
  const group={team,title,list,section,position,prev,next,offset:state[team.key]||0,capacity:1,entries:[]};
  function step(n){
   group.offset+=group.capacity*n;draw(group);
   if((n<0?prev:next).disabled)(n<0?next:prev).focus({preventScroll:true});
  }
  return group;
 });
 function draw(group){
  const {team,list,section,position,prev,next,capacity,entries}=group;
  const pages=Math.max(1,Math.ceil(entries.length/capacity)),page=Math.min(pages-1,Math.max(0,Math.floor(group.offset/capacity)));
  group.offset=state[team.key]=page*capacity;
  const focusKey=typeof document==='undefined'?null:document.activeElement?.dataset.staffEntry;
  list.replaceChildren();let marked=false;
  for(const e of entries.slice(group.offset,group.offset+capacity)){
   if(!marked&&layout.common&&staffCommonRoles.has(e.role)){
    list.append(node('p','kf-team-staff-common','Общеклубные'));marked=true;
   }
   const row=staffRosterRow(e,detail);list.append(row);
   if((e.key||e.role)===focusKey)row.focus({preventScroll:true});
  }
  if(!entries.length)list.append(node('p','kf-team-staff-empty',empty));
  section.dataset.staffCount=String(entries.length);
  position.textContent=pages>1?(page+1)+' / '+pages:entries.length+' поз.';
  prev.disabled=page===0;next.disabled=page===pages-1;prev.hidden=next.hidden=pages<=1;
 }
 function redraw(){
  layout=staffTeamLayout(width,height,groups.map(g=>({count:g.entries.length,common:g.entries.some(e=>staffCommonRoles.has(e.role))})),detail);
  host.style.setProperty('--kf-team-staff-columns',String(layout.columns));
  if(!detail){
   host.style.setProperty('--kf-team-staff-row',layout.line+'px');
   host.style.setProperty('--kf-team-staff-head',layout.heading+'px');
  }
  host.dataset.compact=String(layout.line<41);
  host.dataset.dense=String(layout.line<28);
  host.dataset.inline=String(!!layout.inline);
  if(detail){
   // ResizeObserver measures the grid's real content box. Convert each allocation
   // back to a percentage of its parent, not a viewport-sized pixel height.
   const pct=(n,total)=>Math.max(0,100*n/Math.max(1,total))+'%';
   const blocks=groups.map((g,i)=>layout.columns>1?height:layout.heading+4+layout.capacity[i]*layout.line+(layout.capacity[i]-1)*4+(layout.common&&g.entries.some(e=>staffCommonRoles.has(e.role))?16:0));
   host.dataset.fit='percent';
   host.style.setProperty('--kf-section-gap',pct(6,height));
   host.style.setProperty('grid-template-rows',layout.columns>1?'100%':blocks.map(h=>pct(h,height)).join(' '));
   for(const [i,g] of groups.entries()){
    const block=blocks[i],listHeight=Math.max(1,block-layout.heading-4);
    g.section.style.setProperty('--kf-head-share',pct(layout.heading,block));
    g.section.style.setProperty('--kf-list-gap',pct(4,block));
    g.section.style.setProperty('--kf-row-share',pct(layout.line,listHeight));
    g.section.style.setProperty('--kf-common-share',pct(12,listHeight));
   }
  }
  for(const [i,g] of groups.entries()){
   g.title.textContent=layout.inline?g.team.short:g.team.label;
   g.capacity=layout.capacity[i];draw(g);
  }
 }
 if(typeof ResizeObserver==='function'){
  const observer=new ResizeObserver(([entry])=>{
   if(!host.isConnected){observer.disconnect();return;}
   const r=entry.contentRect;if(r.width<1||r.height<1||(r.width===width&&r.height===height))return;
   const focused=typeof document==='undefined'?null:(document.activeElement?.dataset.staffEntry||document.querySelector('.kf-job-detail[open]')?.dataset.opener);
   if(focused)for(const g of groups){
    const row=g.entries.findIndex(e=>(e.key||e.role)===focused);if(row>=0)g.offset=row;
   }
   width=r.width;height=r.height;redraw();
  });
  observer.observe(host);
 }
 return (entries,{reset=false,emptyText='Нет назначенных специалистов.'}={})=>{
  empty=emptyText;
  for(const g of groups){g.entries=staffTeamEntries(entries,g.team);if(reset)g.offset=0;}
  redraw();
 };
}
function staffStoreHeading(card,top,role){
 staffRoleCard(card,role);top.append(staffRoleIcon(role),node('small','kf-role-unit',staffRoles[role].group));
}
// Club staff experience comes from the club, never from the browser or the candidate price.
function staffDevelopment(role){
 const d=world?.store?.staffDevelopment?.[role];
 return d&&Number.isFinite(d.level)&&Array.isArray(d.attributes)?d:null;
}
// The staff directory, board and active specialty share this read-only projection.
function staffCareerSkillRows(p,role){
 const keys={coach:['tactics','preparation','motivation','youth','discipline','analysis'],manager:['negotiation','transfers','budget','scouting','personnel','reputation'],president:['infrastructure','finance','strategy','leadership','commercial','reputation']}[role]||[];
 const spec=KF_PROFILE_SPECIALTIES[role]?.skills||[],values=p?.skillAttributes?.[role]||{};
 return keys.map((key,i)=>{const [icon,label,desc]=spec[i]||[];return {key,icon,label,desc,value:Number.isFinite(values[key])?values[key]:null,max:100};});
}
function staffSafeIdentity(value,privateBirth=true){
 const p=value||{},txt=v=>typeof v==='string'&&v.trim()?v.trim():null;
 return {name:txt(p.name),surname:txt(p.surname),country:staffRosterCountry(p.country)||null,
  age:Number.isInteger(p.age)&&p.age>=18&&p.age<=100?p.age:null,
  avatar:/^manager-(?:[1-9]|1[0-6])$/.test(p.avatar||'')?p.avatar:null,birthplace:privateBirth?txt(p.birthplace):null};
}
function staffDisplayProfile(role,data,{preview=false}={}){
 const d=data||{},specialty=staffLeaderRole[role],p=d.profile,store=world?.store||{};
 const finite=v=>Number.isFinite(v)&&v>=0?v:null;
 const flags={hired:d.hired===true,active:d.active===true,effects:d.effects||[],work:d.work||''};
 const scope=staffRosterViewerScope();
 const myRole=!!scope&&(typeof authenticated!=='boolean'||authenticated)&&!!specialty&&staffRosterViewerRole()===specialty&&(!world.profileSpecialty||world.profileSpecialty===specialty);
 const ownPhoto=self=>{
  if(!self||!myRole)return null;
  // A legacy owner's upload belongs to their own club only, never to an employee or colleague.
  const ownerAvatar=store.employment&&!store.employment.job?world.clubs?.find(c=>c.id===world.mine)?.managerAvatar:null;
  return [world.manager?.profileAvatar,ownerAvatar].find(photo=>typeof photo==='string'&&photo.length<=80000&&/^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(photo))||null;
 };
 if(!preview&&p&&Object.hasOwn(p,'identity')){
  const self=p.self===true&&p.human===true&&myRole,human=p.human===true;
  // Do not fill missing fields on colleagues with the viewer's profile or another hire.
  return {...flags,human,self,source:p.source,identity:staffSafeIdentity(p.identity,!human||self),viewerAvatar:ownPhoto(self),
   level:finite(p.level),xp:finite(p.xp),xpNext:finite(p.xpNext),maxLevel:finite(p.maxLevel),totalXP:finite(p.totalXP),
   attributes:Array.isArray(p.attributes)?p.attributes:[]};
 }
 const empty={...flags,human:false,self:false,identity:{},viewerAvatar:null,level:finite(d.level),xp:finite(d.xp),xpNext:finite(d.xpNext),
  maxLevel:finite(d.maxLevel),totalXP:finite(d.totalXP),attributes:Array.isArray(d.attributes)?d.attributes:[]};
 if(preview||d.hired===false||!world?.mine)return empty;
 if(role==='scout'&&d.members?.length>1)return empty; // An aggregate is not an individual.
 const contact=specialty?store.leadership?.people?.find(person=>person.role===specialty&&!person.acting):null;
 const human=d.human===true||contact?.human===true||!!(specialty&&store.employment?.staff?.[specialty])||myRole;
 if(human){
  // Compatibility for a cached, pre-profile server response. Unknown fellow employees
  // have no guessed age, home town, or image; never fall back to another person's job.
  const self=myRole&&d.human!==false,who=self?staffRosterOwnProfile():contact?.human===true?staffLegacyColleagueIdentity(contact.profile,specialty):null;
  const result={...empty,source:'career',self,human,identity:staffSafeIdentity(who,self)};
  if(self&&world.manager){
   const current=world.manager,saved=current.specialties?.[specialty];
   if(saved&&Number.isFinite(saved.xp)){
    const stats=specialtyProfileData(current,specialty);
    Object.assign(result,{level:stats.level,xp:stats.progress,xpNext:100,totalXP:stats.xp,maxLevel:null});
   }
   if(current.skillAttributes?.[specialty])result.attributes=staffCareerSkillRows(current,specialty);
  }
  return result;
 }
 const appointment=role==='club-manager'?store.clubManager?.profile:role.startsWith('coach-')?store.coaches?.[role.slice(6)]?.profile:null;
 const person=appointment||(contact?.human===false?contact.profile:null)||d.identity;
 const result={...empty,source:'staff',identity:staffSafeIdentity(person)};
 if(specialty&&person?.skills&&Object.keys(person.skills).length)result.attributes=staffCareerSkillRows({skillAttributes:{[specialty]:person.skills}},specialty);
 return result;
}
function staffRoleProgress(role,data){return data?staffDisplayProfile(role,data):null;}
function staffProgressText(data){
 return data.xpNext===null?'Максимум':data.xp+' / '+data.xpNext+' XP';
}
function staffSkillBand(value){return value<40?'red':value<70?'green':value<90?'gray':'gold';}
function staffMeter(value,max,label,kind){
 const meter=node('span','kf-staff-meter');meter.dataset.kind=kind;
 if(kind==='skill')meter.dataset.staffSkill=staffSkillBand(value);
 const fill=node('i');
 fill.style.width=(max>0?Math.max(0,Math.min(100,value/max*100)):0)+'%';
 if(label){
  meter.setAttribute('role',kind==='xp'?'progressbar':'meter');meter.setAttribute('aria-label',label);
  meter.setAttribute('aria-valuemin','0');meter.setAttribute('aria-valuemax',String(max));meter.setAttribute('aria-valuenow',String(value));
 }else meter.setAttribute('aria-hidden','true');
 meter.append(fill);return meter;
}
function staffProgress(data,compact=false){
 const wrap=node('span','kf-staff-progress'+(compact?' is-compact':''));
 const line=node('span','kf-staff-progress-line');
 const maxed=data.xpNext===null;
 line.append(node('b','kf-staff-level',(compact?'Ур. ':'Уровень ')+data.level),node('span','kf-staff-xp',staffProgressText(data)));
 wrap.append(line,staffMeter(maxed?1:data.xp,maxed?1:data.xpNext,maxed||compact?'':'Опыт до следующего уровня','xp'));
 return wrap;
}
// A single identity visual for club employees and the personal career profile.
// A custom photo is accepted only from the viewer-authorized adapter field;
// other people use their own preset or a neutral silhouette, never the viewer's face.
function staffProfileIdentityCard(profile,role){
 const info=profile?.identity||{},card=staffRoleCard(node('section','kf-staff-profile-card'),role);
 const hero=node('div','kf-staff-profile-hero'),portrait=node('div','kf-staff-profile-avatar'),copy=node('div','kf-staff-profile-person');
 const field=(tag,cls,key,value='')=>{const el=node(tag,cls,value);el.dataset.profileField=key;return el;};
 portrait.dataset.profileField='avatar';
 const avatar=profile?.viewerAvatar;
 if(typeof avatar==='string'&&avatar.length<=80000&&/^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(avatar)){
  const image=node('img','staff-profile-photo');image.src=avatar;image.alt='Портрет сотрудника';portrait.append(image);
 }else if(/^manager-(?:[1-9]|1[0-6])$/.test(info.avatar||'')){
  const preset=entryAvatar(info.avatar,role==='president'||role==='club-manager');preset.dataset.avatar=info.avatar;preset.setAttribute('role','img');preset.setAttribute('aria-label','Аватар сотрудника');portrait.append(preset);
 }else{const missing=node('span','kf-staff-profile-placeholder');missing.setAttribute('role','img');missing.setAttribute('aria-label','Портрет не указан');portrait.append(missing);}
 const label=staffRoles[role]?.label||'Сотрудник';
 copy.append(node('small','kf-staff-profile-role',label),field('strong','kf-staff-profile-name','name',staffPersonName(info)||'Имя не указано'));
 if(profile?.human)copy.append(node('small','kf-staff-profile-status','Игрок в должности'));
 hero.append(portrait,copy);card.append(hero);
 const facts=node('dl','kf-staff-profile-facts');
 const fact=(label,key,value)=>{const row=node('div','kf-staff-profile-fact'),out=field('dd','',key);if(typeof value==='string')out.textContent=value;else out.append(value);row.append(node('dt','',label),out);facts.append(row);};
 const country=staffRosterCountry(info.country),nationality=country&&country!=='OTHER'?country:'';
 if(nationality){const value=node('span','kf-staff-profile-country');value.append(playerFlag({country:nationality}),node('span','',scoutCountry(nationality)));fact('Гражданство','country',value);}
 else fact('Гражданство','country','Не указано');
 fact('Возраст','age',Number.isFinite(info.age)&&info.age>0?info.age+' лет':'Не указан');
 fact('Место рождения','birthplace',typeof info.birthplace==='string'&&info.birthplace.trim()?info.birthplace:'Не указано');
 card.append(facts);return card;
}
function staffDevelopmentPanel(role,data,preview=false){
 const panel=staffRoleCard(node('section','kf-staff-development'),role);
 panel.dataset.mode=preview?'preview':'club';
 const heading=node('div','kf-staff-development-heading');
 heading.append(node('strong','',preview?'Стартовые навыки':data.human?'Карьерная специализация':'Развитие в клубе'));
 if(!preview)heading.append(node('small','',!data.hired?'Вакансия':data.human?'Игрок в должности':data.active?'В работе':'Сейчас не работает'));
 panel.append(heading);
 function record(raw){
  const actual=!preview&&raw.hired!==false,d=actual?staffDisplayProfile(role,raw):raw;
  const inner=node('div','kf-staff-development-record');
  if(actual)inner.append(staffProfileIdentityCard(d,role));
  const xpKnown=Number.isFinite(d.level)&&(d.xpNext===null||Number.isFinite(d.xp)&&Number.isFinite(d.xpNext)&&d.xpNext>0);
  if(xpKnown){
   const progress=staffProgress(d);
   progress.children[0].children[0].dataset.profileField='level';
   progress.children[0].children[1].dataset.profileField='progress';
   inner.append(progress);
  }else if(actual){
   const row=node('div','kf-staff-profile-missing-progress'),level=node('span','','Уровень: не указан'),xp=node('span','','Опыт: не указан');level.dataset.profileField='level';xp.dataset.profileField='progress';row.append(level,xp);inner.append(row);
  }
  if(actual&&Number.isFinite(d.totalXP)){const total=node('div','kf-staff-profile-total-xp','Общий опыт · '+d.totalXP+' XP');total.dataset.profileField='totalXP';inner.append(total);}
  const expanded=d.attributes?.length>=5;
  if(d.attributes?.length){
   const attrs=node('dl','kf-staff-attributes'+(expanded?' is-expanded':''));
   for(const a of d.attributes){
    const row=node('div','kf-staff-attribute');row.dataset.attribute=a.key;
    const known=Number.isFinite(a.value)&&Number.isFinite(a.max)&&a.max>0;
    row.append(node('dt','',a.label),node('dd','',known?a.value+' / '+a.max:'—'));
    if(known)row.append(staffMeter(a.value,a.max,'','skill'));
    attrs.append(row);
   }
   inner.append(attrs);
  }
  if(!d.human&&d.effects?.length){
   const effects=node('dl','kf-staff-effects');
   for(const item of d.effects){
    const row=node('div');row.append(node('dt','',item.label),node('dd','',item.text));effects.append(row);
   }
   const effectsTitle=expanded?'Действующие бонусы':preview||!d.hired?'Эффекты после найма':'Что дают навыки';
   inner.append(node('strong','kf-staff-effects-title',effectsTitle),effects);
  }
  if(d.work)inner.append(node('p','kf-staff-work-note',d.work));
  return inner;
 }
 if(!preview&&Array.isArray(data.members)&&data.members.length>1){
  const people=node('div','kf-staff-members');
  for(const [i,member] of data.members.entries()){
   const detail=node('details','kf-staff-member'),summary=node('summary'),profile=staffDisplayProfile(role,member);
   const name=staffPersonName(profile.identity),label=member.label||'Скаут '+(i+1),title=node('strong','player-national-name'),country=staffRosterCountry(profile.identity?.country);
   if(country&&country!=='OTHER')title.append(playerFlag({country}));
   title.append(node('span','player-national-text',name?name+' · '+label:label));
   summary.append(title,staffProgress(member,true));
   detail.open=i===0;detail.append(summary,record(member));people.append(detail);
  }
  panel.append(people);
 }else panel.append(record(!preview&&data.members?.length===1?data.members[0]:data));
 return panel;
}
function staffInspect(role,data,preview=false){
 const b=button(preview?'Стартовые навыки':'Характеристики и опыт',()=>staffDetails(staffRoles[role].label,null,{role,data,preview}),true);
 b.classList.add('kf-staff-inspect');b.setAttribute('aria-haspopup','dialog');return b;
}
function staffStorePreview(card,role){
 const development=staffDevelopment(role),preview=development?.preview||(!development?.hired?development:null);
 if(preview)card.append(staffInspect(role,preview,true));
}
function staffDirectoryDetails(role,label,card){
 const data=staffDevelopment(role);
 staffDetails(label,card,data?{role,data}:null);
}
function openStaffShop(){shopGroup='staff';navigateClub('shop');}
function staffRoleActions(hired,action=null){
 const panel=node('div','kf-staff-detail-copy');
 if(action)panel.append(button(action[0],action[1],true));
 else if(!hired)panel.append(button('Открыть магазин персонала',openStaffShop,true));
 return panel;
}
const staffHumanDevelopmentNote='Опыт и характеристики этого игрока ведутся в личной карьерной специализации.';
const doctorRole='surgeon';
const doctorLegacyRoles=[doctorRole,'masseur','therapist'];
function doctorState(development=world.development){
 if(development?.doctor)return development.doctor;
 const staff=development?.staff||[];
 return {id:doctorRole,hired:doctorLegacyRoles.some(id=>staff.includes(id)),price:world.economy?.surgeon??500,
  recovery:[2,3]};
}
function doctorRecovery(doctor){
 const [min,max]=doctor.recovery;
 return min===0?'Мгновенное восстановление':min+'–'+max+' игр. дн.';
}
function openDoctorShop(){shopGroup='staff';navigateClub('shop');}
const singleStaffProducts={'club-manager':'club-manager-red','coach-main':'coach-main-standard','coach-keeper':'coach-keeper-standard','coach-youth':'coach-youth-standard','coach-reserve':'coach-reserve-standard',psychologist:'psychologist-standard'};
function staffShopTitle(p){const role=shopTypes[p.type];return singleStaffProducts[p.type]?role.label:role?.group==='staff'?staffLabel(role.label,p.tier):p.name;}
// One directory for occupied appointments; no synthetic vacancies or duplicate shared roles.
function staffGalleryLayout(width,height,count){
 const gap=Math.min(8,Math.max(3,Math.round(Math.min(width,height)*.02)));
 const cols=Math.max(1,Math.min(count,5,Math.floor((width+gap)/(145+gap))));
 const normal=height>=170?82:54;
 const rows=Math.max(1,Math.min(Math.ceil(count/cols)||1,Math.floor((height+gap)/(normal+gap))));
 return {cols,rows,capacity:cols*rows,gap};
}
function staffIdentityEditor(place,panel,role,data,dialog){
 const profile=staffDisplayProfile(role,data),identity=profile.identity||{},source=data.profile;
 const edit=button('Изменить данные',()=>{form.hidden=!form.hidden;edit.setAttribute('aria-expanded',String(!form.hidden));if(!form.hidden){first.focus();form.scrollIntoView({block:'nearest'});}},true);edit.classList.add('kf-staff-edit-trigger');edit.setAttribute('aria-expanded','false');place.append(edit);
 const form=node('form','kf-staff-edit-form');form.hidden=true;panel.querySelector('.kf-staff-profile-card').after(form);
 const fields=node('div','kf-staff-edit-fields');form.append(fields);
 function field(label,key,type,value){const l=node('label','',label),input=node('input');input.type=type;input.name=key;input.value=value??'';input.required=key!=='surname';if(type==='number'){input.min='18';input.max='100';input.step='1';}else input.maxLength=120;l.append(input);fields.append(l);return input;}
 const first=field('Имя','name','text',identity.name),last=field('Фамилия','surname','text',identity.surname),age=field('Возраст','age','number',identity.age);
 const country=entrySelect(fields,'Гражданство',[['','Выберите страну'],...ENTRY_COUNTRY_CODES.map(c=>[c,scoutCountry(c)]).sort((a,b)=>a[1].localeCompare(b[1],'ru'))],identity.country||'');country.required=true;country.name='country';
 const label=node('span','kf-staff-edit-avatar-label','Изображение'),portraits=node('div','kf-staff-edit-avatars');portraits.setAttribute('role','group');portraits.setAttribute('aria-label','Выберите изображение');form.append(label,portraits);
 let selected=identity.avatar||'manager-1';for(let i=1;i<=16;i++){const value='manager-'+i,b=button('',()=>{selected=value;for(const choice of portraits.children)choice.setAttribute('aria-pressed',String(choice.dataset.avatar===selected));},true);b.type='button';b.dataset.avatar=value;b.setAttribute('aria-label','Изображение '+i);b.setAttribute('aria-pressed',String(value===selected));b.append(entryAvatar(value,role==='president'||role==='club-manager'));portraits.append(b);}
 if(profile.human&&profile.viewerAvatar)form.append(node('p','muted small','Твой загруженный личный портрет останется в профиле. Здесь меняется стандартное изображение.'));
 const commands=node('div','kf-staff-edit-actions'),cancel=button('Отмена',()=>{form.hidden=true;edit.setAttribute('aria-expanded','false');edit.focus();},true),save=node('button','button','Сохранить');cancel.type='button';save.type='submit';commands.append(cancel,save);form.append(commands);
 form.addEventListener('submit',async event=>{event.preventDefault();if(save.disabled||!form.reportValidity())return;save.disabled=true;const ok=await act('staff-profile-edit',{club:world.mine,role,member:source.editMember||'',token:source.editToken,name:first.value.trim(),surname:last.value.trim(),country:country.value,age:Number(age.value),avatar:selected});if(ok)dialog.close();else save.disabled=false;});
}
function staffHierarchyPages(entries,width,height){
 const gap=Math.min(8,Math.max(3,Math.round(Math.min(width,height)*.02))),cols=Math.max(1,Math.min(5,Math.floor((width+gap)/(145+gap)))),normal=height>=170?82:54;
 const rows=Math.max(1,Math.floor((height+gap)/(normal+gap))),levels=[['president'],['club-manager'],['coach-main'],['coach-reserve','coach-keeper','surgeon','psychologist'],['coach-youth','scout'],['academy-coach','academy-scout']],all=[];
 for(const [level,roles] of levels.entries()){
  const list=roles.flatMap(role=>entries.filter(e=>e.role===role));
  for(let i=0;i<list.length;i+=cols)all.push({level,entries:list.slice(i,i+cols)});
 }
 const pages=[];for(let i=0;i<all.length;i+=rows)pages.push(all.slice(i,i+rows));
 return {gap,cols,rows,pages:pages.length?pages:[[]]};
}
function staffGalleryProfile(entry){
 const data=entry.data||{};
 if(typeof staffDisplayProfile==='function')return staffDisplayProfile(entry.role,data);
 const identity=staffRosterIdentity({...entry,hired:true},data);
 return {...data,identity:{...data.identity,...identity}};
}
function staffGalleryCard(entry,open){
 const profile=staffGalleryProfile(entry),identity=profile.identity||{},country=staffRosterCountry(identity.country);
 const name=staffPersonName(identity)||entry.label,team=staffTeamSpecs.find(t=>t.roles.includes(entry.role));
 const scope=staffScopeNotes[entry.role]||(['president','club-manager'].includes(entry.role)?'Весь клуб':team?.short||'Клуб');
 const card=staffRoleCard(button('',open,true),entry.role);card.classList.add('kf-staff-gallery-card');
 card.dataset.staffEntry=entry.key;card.dataset.employment='hired';card.dataset.staffTeam=team?.key||'main';
 if(staffCommonRoles.has(entry.role))card.dataset.common='true';
 const portrait=node('span','kf-gallery-portrait'),info=node('span','kf-gallery-info'),head=node('span','kf-gallery-name'),footer=node('span','kf-gallery-footer');
 if(profile.self===true&&typeof profile.viewerAvatar==='string'&&/^data:image\/(?:png|jpe?g|webp);base64,[A-Za-z0-9+/=]+$/i.test(profile.viewerAvatar)){
  const image=node('img');image.src=profile.viewerAvatar;image.alt='Личный аватар';portrait.append(image);
 }else if(/^manager-([1-9]|1[0-6])$/.test(identity.avatar||''))portrait.append(entryAvatar(identity.avatar,entry.role==='club-manager'||entry.role==='president'));
 else portrait.append(staffRoleIcon(entry.role),node('span','kf-gallery-initials',staffPersonInitials(name)));
 if(country)head.append(playerFlag({country}));head.append(node('strong','',name));
 info.append(node('small','kf-gallery-role',entry.label),head,footer);
 footer.append(node('small','kf-gallery-scope',scope),node('b','kf-gallery-level',Number.isFinite(profile.level)?'Ур. '+profile.level:'Ур. —'));
 card.append(portrait,info);card.setAttribute('aria-haspopup','dialog');
 card.setAttribute('aria-label',[entry.label,name,scope,country?scoutCountry(country):'Страна не указана',Number.isFinite(profile.level)?'Уровень '+profile.level:'Уровень не указан','В штате','Характеристики'].join(' · '));card.title=card.getAttribute('aria-label');
 return card;
}
function staffGalleryHealthEntry(entries){
 if(entries.some(entry=>entry.role===doctorRole))return null;
 const viewer=careerRole();
 return entries.find(entry=>staffLeaderRole[entry.role]===viewer)?.key
  ||entries.find(entry=>!!staffLeaderRole[entry.role])?.key||entries[0]?.key||null;
}
function staffGalleryHealthButton(){return button('Здоровье игроков',()=>navigateClub('medical'),true);}
function staffGalleryManagement(entry,oldCards,healthEntry=null){
 const role=entry.role,store=world.store||{};
 const old=oldCards.find(card=>card.dataset.staffRole===role),panel=old||node('div','kf-staff-detail-copy');
 // Remove only actions added by a previous detail visit, before collecting old
 // trainer controls. Otherwise the gallery actions end up in the retained footer.
 for(const b of panel.querySelectorAll('[data-gallery-action]'))b.remove();
 if(old){
  // Preserve the actual trainer controls and long preparation report. Identity / skills
  // are rendered once, by staffDetails, not by the retired candidate presentation.
  for(const candidate of old.querySelectorAll('.staff-candidate-profile,.kf-role-heading,.staff-tier-label'))candidate.remove();
  const actions=node('footer','kf-job-actions');
  for(const b of old.querySelectorAll(':scope > button,:scope > .president-staff > button'))actions.append(b);
  if(actions.childElementCount)old.append(actions);
 }
 const appendAction=b=>{b.dataset.galleryAction='true';panel.append(b);};
 const leader=staffLeaderRole[role],person=leader?store.leadership?.people?.find(p=>p.role===leader&&!p.acting):null;
 if(role===doctorRole)appendAction(button('В медцентр',()=>navigateClub('medical'),true));
 else if(entry.key===healthEntry)appendAction(staffGalleryHealthButton());
 if(role==='scout')appendAction(button('К экспедициям',()=>navigateClub('scouts'),true));
 if(leader){
  if(leader===careerRole())appendAction(button('Открыть личный профиль',()=>navigateClub('manager'),true));
  else if(person)appendAction(button('Обращения к сотруднику',()=>boardProfile(person),true));
  appendAction(button('Запросы и решения',()=>navigateClub('leadership'),true));
 }
 if(role==='club-manager'&&store.clubManager){
  const m=store.clubManager;
  appendAction(button(m.enabled?'Отключить':'Включить',()=>act('staff-toggle',{enabled:!m.enabled}),true));appendAction(dismissStaffButton('manager','manager','Менеджер'));
  if(m.report)appendAction(node('small','muted','Последняя подготовка · '+gameDate(m.report.day)+' · '+(m.report.team==='youth'?'U19':'основа')+(m.report.training?' · тренировка':'')));
 }
 if(role==='psychologist'&&!old&&Object.values(store.psychologists||{}).some(Boolean)){
  for(const [tier,hired] of Object.entries(store.psychologists||{}))if(hired){const b=dismissStaffButton('psychologist',tier,entry.label);if(b.tagName==='BUTTON')appendAction(b);}
 }
 return panel;
}
function staffDirectory(staff){
 const oldCards=[...staff.querySelectorAll('.coach-staff-card,.manager-overview-grid > [data-staff-role]')];
 const entries=staffTeamSpecs.flatMap(team=>staffTeamEntries(dashboardStaffEntries(world.development),team)),healthEntry=staffGalleryHealthEntry(entries);
 const header=node('div','kf-gallery-header'),copy=node('div','kf-gallery-copy'),grid=node('div','kf-staff-directory kf-staff-gallery kf-staff-tree'),controls=node('div','kf-gallery-controls'),status=node('span','kf-gallery-count'),select=node('select','kf-staff-directory-page');
 copy.append(node('span','kf-staff-kicker','СТРУКТУРА КЛУБА'),node('strong','','Сотрудники · '+entries.length));
 select.setAttribute('aria-label','Страница штатного персонала');status.setAttribute('aria-live','polite');
 const prev=button('‹',()=>step(-1),true),next=button('›',()=>step(1),true);
 prev.setAttribute('aria-label','Предыдущая страница сотрудников');next.setAttribute('aria-label','Следующая страница сотрудников');
 controls.append(prev,status,select,next);if(!entries.length)controls.append(staffGalleryHealthButton());header.append(copy,controls);staff.replaceChildren(header,grid);
 grid.dataset.fit='percent';grid.dataset.size=entries.length<=1?'single':entries.length<=10?'small':'full';
 const state=staffTeamCursor('gallery');let page=0,plan=staffHierarchyPages(entries,160,82),width=0,height=0;
 function step(dir){page+=dir;draw();}
 function draw(){
  const pages=plan.pages;page=Math.max(0,Math.min(pages.length-1,page));const rows=pages[page];
  const focused=document.activeElement?.dataset.staffEntry||document.querySelector('.kf-job-detail[open]')?.dataset.opener;
  grid.replaceChildren();let index=0;
  for(const [r,row] of rows.entries())for(const [col,entry] of row.entries.entries()){
   const card=staffGalleryCard(entry,()=>{
    const detail=staffGalleryManagement(entry,oldCards,healthEntry);
    if(!entry.data){const note=node('p','muted small','Сервер пока не передал характеристики сотрудника.');note.dataset.galleryAction='true';detail.append(note);}
    staffDetails(entry.label,detail,{role:entry.role,data:entry.data||{hired:true,active:true,attributes:[]},singlePage:true});
   });card.dataset.hierarchy=String(row.level);card.style.gridRow=String(r+1);
   card.style.gridColumn=row.level<3?'1 / -1':String(col+1);grid.append(card);index++;
   if(entry.key===focused&&!document.querySelector('.kf-job-detail[open]'))card.focus({preventScroll:true});
  }
  if(!entries.length)grid.append(node('p','kf-gallery-empty','В клубе пока нет назначенных сотрудников.'));
  grid.style.setProperty('--gallery-cols',String(plan.cols));grid.style.setProperty('--gallery-rows',String(Math.max(1,rows.length)));grid.style.setProperty('--gallery-gap',plan.gap+'px');
  const offset=pages.slice(0,page).flat().reduce((n,r)=>n+r.entries.length,0);state.offset=offset;status.textContent=entries.length?(offset+1)+'–'+(offset+index)+' / '+entries.length:'0 сотрудников';
  if(select.options.length!==pages.length){select.replaceChildren();for(let i=0;i<pages.length;i++){const o=node('option','','Стр. '+(i+1)+' / '+pages.length);o.value=String(i);select.append(o);}}
  select.value=String(page);select.hidden=prev.hidden=next.hidden=pages.length<=1;prev.disabled=page===0;next.disabled=page>=pages.length-1;
 }
 select.onchange=()=>{page=Number(select.value);draw();};
 const resize=()=>{if(!grid.isConnected)return;const w=grid.clientWidth,h=grid.clientHeight;if(!w||!h||w===width&&h===height)return;width=w;height=h;
  const focused=document.activeElement?.dataset.staffEntry||document.querySelector('.kf-job-detail[open]')?.dataset.opener;
  const previous=focused||plan.pages[page]?.[0]?.entries[0]?.key;plan=staffHierarchyPages(entries,w,h);const at=plan.pages.findIndex(p=>p.some(r=>r.entries.some(e=>e.key===previous)));if(at>=0)page=at;draw();};
 draw();if(typeof ResizeObserver==='function'){const observer=new ResizeObserver(()=>{if(!grid.isConnected){observer.disconnect();return;}resize();});observer.observe(grid);}requestAnimationFrame(resize);
}
function staffWorkspace(){
 if(!world?.mine){content.append(node('p','muted','Сначала возглавь клуб.'));return;}
 // Deep links remain functional, but neither medical nor expeditions are directory tabs.
 if(tab==='medical')medicalPanel();
 else if(tab==='scouts')scoutPanel();
 else{
  const staff=node('section','staff-workspace-personnel');
  clubStaffPanel(staff);staffDirectory(staff);content.append(staff);
 }
}
function stadiumNumber(n){return Number(n||0).toLocaleString('ru-RU');}
const STADIUM_DESIGNS={
 5000:['football-pitch','local'],7000:['landmark','classic'],10000:['shield-halved','east'],
 20000:['trophy','arena'],50000:['star','grand'],70000:['crown','royal']
};
function stadiumIcon(capacity){
 const [icon,theme]=STADIUM_DESIGNS[capacity]||STADIUM_DESIGNS[5000];
 const art=node('span','stadium-emblem');art.dataset.arena=theme;art.setAttribute('aria-hidden','true');
 art.append(tileIcon(icon));return art;
}
function stadiumOccupancy(current,caption){
 const visual=node('div','stadium-occupancy'),top=node('div','stadium-occupancy-top'),line=node('div','stadium-occupancy-track'),fill=node('span');
 top.append(node('span','',caption),node('strong','',stadiumNumber(current.attendance)+' / '+stadiumNumber(current.capacity)));
 line.setAttribute('role','meter');line.setAttribute('aria-label',caption);line.setAttribute('aria-valuemin','0');line.setAttribute('aria-valuemax','100');line.setAttribute('aria-valuenow',String(current.fill));
 fill.style.width=current.fill+'%';line.append(fill);
 visual.append(top,line,node('small','muted',current.fill+'% · '+(current.event?'На счёт клуба +'+marketMoney(current.income):'Прогноз '+marketMoney(current.income))));
 return visual;
}
function dashboardStadium(grid){
 const base=world.stadium,s=dashboardYouth?(base?.youth||base):base;
 const box=dashboardPanel(grid,dashboardYouth?'Стадион U19':'Стадион','landmark','restored-stadium',()=>navigateClub('stadium'));
 if(!s){box.append(node('strong','','5 000 мест'));return;}
 const hero=node('div','stadium-dashboard-hero');
 hero.append(stadiumIcon(s.capacity),node('strong','',stadiumNumber(s.capacity)),node('span','muted small','мест на стадионе'));
 box.append(hero,stadiumOccupancy(s,'Прогноз посещаемости'));
 if(s.last)box.append(node('small','muted','Последний матч дома · на счёт клуба +'+marketMoney(s.last.income)));
}
function financeTitle(){return coachBudgetHidden()?'Личные финансы':'Финансы клуба';}
function businessTabs(active){
 const tabs=node('div','store-categories business-tabs');
 const choices=[['stadium','Стадион']];if(!boardSelection||careerRole()==='manager')choices.push(['hotel','Гостиница']);
 if(!boardSelection){
  if(!coachBudgetHidden())choices.push(['bank','Банки']);
  choices.push(['finance',financeTitle()]);
 }
 for(const [key,title] of choices){
  const b=button(title,()=>{if(boardSelection)boardSelection.tab=key;navigateClub(key);},active!==key);
  b.setAttribute('aria-pressed',String(active===key));
  sectionBadge(b,[key]);
  tabs.append(b);
 }
 content.append(tabs);
}
function bankPanel(){
 businessTabs('bank');
 if(!world.mine){content.append(node('p','muted','Сначала выбери клуб.'));return;}
 if(!world.store?.canTopUp){content.append(node('p','muted',coachBudgetHidden()?'Пополнение бюджета клуба доступно менеджеру или президенту.':'Недостаточно прав для пополнения бюджета клуба.'));return;}
 const panel=node('section','bank-office'),hero=node('header','bank-hero'),heading=node('div'),wallet=node('div','bank-wallet');
 heading.append(node('small','eyebrow','КЛУБНЫЙ БАНК  /  '+club(world.mine).name),node('h2','','Пополнить бюджет клуба'));
 wallet.append(node('small','','Сейчас на счёте'),node('strong','',marketMoney(world.store.wallet)));
 hero.append(tileIcon('landmark'),heading,wallet);
 const packs=node('section','kc-packages');packs.id='payment-packs';packs.dataset.paymentTarget='club';
 panel.append(hero,packs);content.append(panel);
 drawPayments(packs);if(!payStatus&&!payBusy&&!payError&&!returnOrder)paymentLoad().then(checkPendingKC);
}

function restartNotice(root){
 const r=world.store?.restart;if(!r)return;
 const box=node('article','bank-restart'),title=node('div');
 title.append(node('strong','', '«'+club(r.previous).name+'» перешёл под управление банка'),node('p','muted',r.slot?(world.store.canFound?'Можно создать клуб на месте команды «'+club(r.slot).name+'» в низшем дивизионе.':'Для основания нового клуба накопи 25 000 личных ед.'):'Пока нет свободного места в низшем дивизионе. Право на создание клуба сохранено.'));
 box.append(tileIcon('landmark'),title);
 if(r.slot&&world.store.canFound)box.append(button('Создать клуб',()=>location.assign('/create-club.html')));
 root.append(box);
}
function confirmBankruptcy(){
 const id=world.mine;
 storeDialog('Передать клуб банку?',f=>f.append(node('p','bank-warning danger','Вы потеряете должность президента. Клуб «'+club(id).name+'» сохранит состав, имущество и место в чемпионате. Передачу нельзя отменить.'),node('p','','Личный баланс и опыт сохранятся. В профиле можно будет создать новый клуб в низшем дивизионе.')),
 ()=>act('bankruptcy',{club:id,confirm:'BANKRUPTCY'}),{submit:'Объявить банкротство'});
}

function financeMessages(){
 const messages=(world.manager?.mail||[]).filter(m=>!m.deleted&&!m.withdrawn&&mailSection(m)==='finance').slice(-12);
 if(!messages.length)return;
 const list=node('section','finance-mail');
 list.append(node('h3','','Последние сообщения'));
 mailList(list,messages,'','');
 content.append(list);
}
function financePanel(){
 businessTabs('finance');
 if(coachBudgetHidden()){
  const p=world.manager||{},head=node('header','hotel-summary');
  head.append(profileStat('gem','Накопленная зарплата',stadiumNumber(p.wallet),'kf-profile-metric'));
  if(p.contract)head.append(profileStat('futbol','Ставка за матч',stadiumNumber(p.contract.salary),'kf-profile-metric'));
  content.append(head,button('Открыть профиль тренера',()=>navigateClub('manager'),true));
  financeMessages();
  return;
 }
 const f=world.store?.finance;if(!f){content.append(node('p','muted','Сначала выбери клуб.'));return;}
 const sum=values=>Object.values(values).reduce((a,b)=>a+b,0),income=sum(f.income),expenses=sum(f.expenses);
 const head=node('header','hotel-summary'),grid=node('div','finance-breakdown');
 for(const [label,value] of [['Бюджет клуба',world.store.wallet],['Доходы',income],['Расходы',expenses],['Итог',income-expenses]]){
  const block=node('div');block.append(node('small','muted',label),node('strong','',marketMoney(value)));head.append(block);
 }
 for(const [side,title,fields] of [['income','Доходы',{matches:'Матчи',tickets:'Продажа билетов',hotel:'Гостиница',prizes:'Призовые',market:'Продажи и аренда',refund:'Возвраты',fines:'Штрафы футболистов',funding:'Финансирование за сезон',topup:'Покупка KC через ЮKassa'}],['expenses','Расходы',{payroll:'Зарплаты и премии персонала',playerBonuses:'Премии футболистам',market:'Трансферы и ставки',property:'Стадион и гостиница',training:'Тренировки',staff:'Скауты и медцентр',shop:'Магазин и тренеры',other:'Взносы и прочее'}]]){
  const card=node('article','finance-column');card.dataset.side=side;card.append(node('h3','',title));
  for(const [key,label] of Object.entries(fields)){
   const n=f[side][key]||0,row=node('div','finance-line');
   row.style.setProperty('--share',Math.round(n*100/Math.max(1,sum(f[side])))+'%');
   row.append(node('span','',label),node('b','',marketMoney(n)));card.append(row);
  }
  grid.append(card);
 }
 content.append(head,grid,node('p','muted small','Сезон '+f.season+' · игровые операции с дня '+f.since+'. Обмен личных средств и подарки администрации в отчёт не входят.'));
 financeMessages();
}
function hotelPanel(){
 businessTabs('hotel');boardSelectionNotice();
 const h=world.hotel;if(!h){content.append(node('p','muted','Сначала выбери клуб.'));return;}
 const panel=node('section','hotel-office'),head=node('header','hotel-summary');
 const summary=[[h.stars?'Гостиница клуба':'Бизнес клуба',h.stars?'★'.repeat(h.stars):'Нет гостиницы'],['Клубу за день',marketMoney(h.daily)],['Зачислено клубу',marketMoney(h.total)],[clubMoneyLabel(),clubMoneyText()]];
 for(const [label,value] of summary){const item=node('div');item.append(node('small','muted',label),node('strong','',value));head.append(item);}
 const grid=node('div','hotel-catalog');
 for(const o of h.catalog){
  const card=node('article','hotel-card'),visual=node('div','hotel-skyline'),current=h.stars===o.stars;
  card.dataset.stars=o.stars;card.classList.toggle('is-current',current);
  visual.setAttribute('aria-hidden','true');
  for(const height of [0.55,1,0.72]){const tower=node('i');tower.style.height=(38+o.stars*10)*height+'%';visual.append(tower);}
  const title=node('h3','','★'.repeat(o.stars));title.setAttribute('aria-label','Категория гостиницы — '+o.stars+' из 5');
  card.append(visual,title,node('strong','hotel-yield','+'+marketMoney(o.daily)),node('small','muted','за игровой день'));
  const request=!!boardSelection||!h.canBuy;
  if(o.stars>h.stars){
   if(request&&careerRole()!=='manager'){
    card.append(node('span','hotel-price',marketMoney(o.price)),node('small','muted','Покупает президент'));grid.append(card);continue;
   }
   const b=button(request?'Запросить':h.stars?'Улучшить':'Купить',()=>hotelPurchase(h,o,request));
   b.disabled=!clubCanAfford(o.price)||(!h.canBuy&&!world.store.leadership?.people?.some(p=>p.role==='president'&&p.options?.business));
   const days=Math.ceil(o.price/(o.daily-h.daily));
   card.append(node('span','hotel-price',marketMoney(o.price)),node('small','muted','Окупаемость · '+days+' дн.'),b);
  }else card.append(node('span','hotel-status',current?'В собственности':'Ниже текущей'));
  grid.append(card);
 }
 panel.append(head,grid,node('p','muted small','В клубе одна гостиница. При улучшении оплачивается разница в цене. Доход поступает на счёт клуба со следующего игрового дня.'));
 content.append(panel);
}
function hotelPurchase(h,o,request){
 if(request?careerRole()!=='manager':!h.canBuy)return;
 const selection={stars:o.stars,price:o.price};
 storeDialog(request?'Заявка президенту':'Гостиница · '+o.stars+'★',f=>{
  f.append(node('h3','','Гостиница '+o.stars+'★ · '+marketMoney(o.price)),
   node('p','','Доход за день · '+marketMoney(h.daily)+' → '+marketMoney(o.daily)),
   node('small','muted',request?'Оплата после одобрения президентом.':'После покупки в бюджете останется '+marketMoney(world.store.wallet-o.price)+'.'));
 },async()=>{
  if(boardSelection||!request)return act('hotel-buy',selection);
  const ok=await act('board-request',{to:'president',kind:'business',action:'hotel-buy',selection});
  if(ok){boardFilter='outgoing';navigateClub('leadership');}
  return ok;
 },{submit:request?'Отправить заявку':h.stars?'Улучшить':'Купить'});
}
function stadiumPanel(){
 businessTabs('stadium');
 const s=world.stadium;if(!s){content.append(node('p','muted','У клуба пока нет данных о стадионе.'));return;}
 boardSelectionNotice();
 const panel=node('section','stadium-office'),hero=node('div','stadium-office-hero'),heading=node('div');
 heading.append(node('h2','',club(world.mine)?.name||'Стадион клуба'),node('strong','',stadiumNumber(s.capacity)+' мест'));
 hero.append(stadiumIcon(s.capacity),heading);
 const attendance=node('div','stadium-office-attendance');
 for(const [label,team] of [['Основа',s],['U19',s.youth]]){
  if(!team)continue;
  const sheet=node('section','stadium-office-team');
  sheet.append(node('h3','',label),stadiumOccupancy(team,'Прогноз посещаемости'));
  if(team.last)sheet.append(stadiumOccupancy(team.last,'Последний домашний матч · '+(club(team.last.opponent)?.name||'')));
  if(team.stars>0)sheet.append(node('small','muted','Звёзды в составе · '+team.stars));
  attendance.append(sheet);
 }
 panel.append(hero,attendance,node('p','muted small','Посещаемость зависит от места в таблице, результатов пяти последних матчей и звёзд в составе.'));
 if(s.total)panel.append(node('p','', 'На счёт клуба за билеты · '+marketMoney(s.total)));
 panel.append(node('h3','','Вместимость стадиона'),stadiumCards(s));content.append(panel);
}
const shopVenues={
 5000:['flag','Клубный стадион'],7000:['building-columns','Малая арена'],10000:['building','Городская арена'],
 20000:['trophy','Большая арена'],50000:['ranking-star','Крупный стадион'],70000:['crown','Флагманская арена']
};
function stadiumCards(s,shopView=false){
 const canRequest=!!world.store?.leadership?.people?.find(p=>p.role==='president'&&p.options?.business);
 const canSelect=boardSelection?boardSelection.to==='president':s.canBuy||canRequest;
 const tiers=node('div','stadium-tiers'+(shopView?' kf-shop-commerce-grid':''));
 for(const offer of s.catalog){
  const item=node('article','stadium-tier'),current=offer.capacity===s.capacity;
  item.dataset.current=String(current);
  const top=node('div','stadium-tier-title');
  item.dataset.arena=(STADIUM_DESIGNS[offer.capacity]||STADIUM_DESIGNS[5000])[1];
  const capacity=node('strong',shopView?'kf-shop-card-title':'',stadiumNumber(offer.capacity)+' мест');
  const footer=shopView?node('div','kf-shop-card-footer'):item;
  if(shopView){
   item.classList.add('kf-shop-commerce');item.dataset.shopTone='venue';
   const [icon,label]=shopVenues[offer.capacity]||['landmark','Стадион'];
   shopCardHeading(top,icon,label);item.append(top,capacity);
  }else{top.append(stadiumIcon(offer.capacity),capacity);item.append(top);}
  footer.append(node('small','stadium-tier-price',offer.price?marketMoney(offer.price):'Стартовый стадион'));
  if(offer.capacity>s.capacity){
   const affordable=clubCanAfford(offer.price);
   const label=!canSelect?'Только президенту':!affordable?'Не хватает KC':s.canBuy?'Купить':boardSelection?'Выбрать':'Запросить';
   const buy=button(label,()=>stadiumPurchase(s,offer),!s.canBuy);
   buy.disabled=!canSelect||!affordable;footer.append(buy);
  }else footer.append(node('span','stadium-tier-status',current?'Текущий стадион':'Меньше текущего'));
  if(shopView)item.append(footer);
  tiers.append(item);
 }
 return tiers;
}
function stadiumPurchase(stadium,offer){
 const inSelection=!!boardSelection,requesting=inSelection||!stadium.canBuy;
 const selection={capacity:offer.capacity,price:offer.price};
 storeDialog(requesting?'Заявка президенту':'Покупка стадиона',f=>{
  const quote=node('div','stadium-purchase-quote');
  quote.append(stadiumIcon(offer.capacity),node('strong','',stadiumNumber(offer.capacity)+' мест'),node('b','store-price',marketMoney(offer.price)));f.append(quote);
  if(requesting)f.append(node('small','muted','Оплата из бюджета клуба после согласования.'));
 },async()=>{
  if(inSelection||!requesting)return act('stadium-buy',selection);
  const ok=await act('board-request',{to:'president',kind:'business',action:'stadium-buy',selection});
  if(ok){boardFilter='outgoing';navigateClub('leadership');}
  return ok;
 },{submit:requesting?'Отправить заявку':'Купить'});
}
function suspensionText(p){
 const reason={red:'Красная карточка',second:'Две жёлтые в одном матче',pair:'Две жёлтые за сезон'}[p?.ban];
 return reason?reason+' · пропуск следующего официального матча':'';
}
function aggressionMeter(p){
 const n=Number(p.aggression),box=node('section','kf-aggression');
 if(!Number.isFinite(n))return box;
 const tier=n>=75?'high':n>=45?'medium':'low',label=n>=75?'Высокая':n>=45?'Средняя':'Низкая';
 box.dataset.risk=tier;
 const head=node('div','kf-temper-head'),track=node('div','kf-temper-track'),fill=node('i');
 head.append(node('strong','','Агрессия'),node('span','',label),node('b','',n+' / 100'));fill.style.width=n+'%';track.append(fill);
 box.title='Чем выше агрессия, тем чаще футболист нарушает правила и рискует получить карточку.';
 box.append(head,track);
 if(p.ban)box.append(node('small','kf-ban-note',suspensionText(p)));
 if(p.carry)box.append(node('small','kf-carry-note','Жёлтые карточки · 1 из 2. Ещё одна — пропуск матча.'));
 return box;
}


function disciplineGroup(youth){
 return world.development?.discipline?.teams?.[youth?'youth':'main']||{yellow:0,red:0,entries:{}};
}
function playerCardMarks(p){
 const d=world.development?.discipline,team=d?.players?.[p?.id]?.team;
 const row=d?.teams?.[team]?.entries?.[p?.id];
 if(!p?.ban&&(!row||(!row.yellow&&!row.red)))return null;
 const marks=node('span','kf-card-marks');
 if(p?.ban){const mark=node('span','kf-ban-mark','−1 матч');mark.title=suspensionText(p);mark.setAttribute('aria-label',mark.title);marks.append(mark);}
 for(const [color,label] of [['yellow','Жёлтые'],['red','Красные']])if(row?.[color]){
  const item=node('span','kf-card-count',row[color]);item.dataset.color=color;
  item.title=label+' · '+row[color];item.setAttribute('aria-label',item.title);marks.append(item);
 }
 return marks;
}
function cardDescription(card){
 return (card.color==='red'?'Красная':'Жёлтая')+' · '+card.match+' · '+(club(card.opponent)?.name||'Соперник')+' · '+card.minute+'′';
}
function tacticDiscipline(youth,openPlayer){
 const d=world.development||{},group=disciplineGroup(youth),summary=node('div','tactics-discipline');
 const roster=youth?d.youth:d.main,injured=roster.filter(p=>d.injuries?.[p.id]),bans=roster.filter(p=>p.ban);
 for(const [kind,label,count] of [['yellow','Жёлтые',group.yellow],['red','Красные',group.red],['bans','Пропуск',bans.length],['injuries','Травмы',injured.length]]){
  const stat=node('button','tactics-discipline-stat');stat.type='button';stat.dataset.kind=kind;
  stat.title=kind==='bans'?'Пропустят следующий официальный матч':kind==='injuries'?'Травмированные футболисты':'Посмотреть, кто получил карточки';
  stat.setAttribute('aria-label',label+' · '+count+' · открыть список');
  stat.append(node('i'),node('b','',count),node('small','',label));summary.append(stat);
  stat.onclick=()=>{
   const dialog=node('dialog','tactic-player-menu kf-card-list'),head=node('header','tactic-menu-head'),info=node('div'),body=node('div','tactic-menu-body');
   const title=kind==='bans'?'Дисквалифицированы':kind==='injuries'?'Травмированные':label+' карточки';
   dialog.setAttribute('aria-label',title);info.append(node('small','',(youth?'U19':'ОСНОВА')+' · СЕЗОН '+world.season),node('h2','',title+' · '+count));
   head.append(info,button('Закрыть ×',()=>dialog.close(),true));dialog.append(head,body);
   if(kind!=='injuries')body.append(node('p','kf-ban-rules','Красная или две жёлтые за сезон — пропуск одного официального матча. Устное предупреждение не считается карточкой.'));
   const rows=kind==='bans'?bans.map(p=>[p.id,{name:p.name}]):kind==='injuries'?injured.map(p=>[p.id,{name:p.name}]):Object.entries(group.entries).filter(([,r])=>r[kind]).sort((a,b)=>b[1][kind]-a[1][kind]);
   for(const [pid,r] of rows){
    const p=roster.find(a=>a.id===pid),row=node(p?'button':'article','kf-discipline-row'),text=node('span','kf-discipline-copy');
    if(p){row.type='button';row.onclick=()=>{dialog.close();openPlayer(p);};}
    text.append(p?playerName(p):node('strong','',r.name+' · вне состава'));
    if(p?.ban)text.append(node('small','kf-ban-note',suspensionText(p)));
    if(p?.carry&&kind==='yellow')text.append(node('small','kf-carry-note','1 из 2 · при следующей жёлтой пропустит матч'));
    if(kind==='injuries')text.append(node('small','',playerRole(p)+' · восстановление до '+gameDate(d.injuries[pid].until)));
    else if(kind!=='bans')for(const card of r.cards.filter(x=>x.color===kind).reverse()){
     text.append(node('small','',cardDescription(card)+(card.pending?' · идёт матч':card.fine?' · штраф '+marketMoney(card.fine):'')));
    }
    row.append(node('b','kf-discipline-number',p?'№'+p.number:'—'),text,node('b','',p?'›':''));body.append(row);
   }
   if(!rows.length)body.append(node('p','muted',kind==='bans'?'Дисквалифицированных игроков нет.':kind==='injuries'?'Все игроки здоровы.':'В этом сезоне таких карточек пока нет.'));
   dialog.addEventListener('close',()=>dialog.remove(),{once:true});document.body.append(dialog);dialog.showModal();
  };
 }
 return summary;
}
function playerPayments(p,youth,done){
 const state=world.development?.discipline,person=state?.players?.[p.id],box=node('section','kf-player-payments');
 if(!person)return box;
 const cards=disciplineGroup(youth).entries?.[p.id]?.cards||[],eligible=cards.filter(c=>c.max>0&&!c.pending&&!c.fine).reverse();
 const header=node('div','kf-pay-summary'),actions=node('div','kf-pay-actions');
 header.append(node('strong','','Счёт футболиста'),node('b','',marketMoney(person.funds)));box.append(header,actions);
 const fine=button('Оштрафовать',()=>openDecision('fine'),true),bonus=button('Премировать',()=>openDecision('bonus'),true);
 fine.dataset.playerAction='fine';bonus.dataset.playerAction='bonus';
 fine.disabled=state.blocked||!eligible.length;bonus.disabled=state.blocked||person.bonusToday||!clubCanAfford(1);
 actions.append(fine,bonus);
 const notes=[];
 if(state.blocked)notes.push('Выплаты доступны после матча.');
 else{
  if(!eligible.length)notes.push(!cards.length?'Для штрафа нужна карточка.':!person.funds?'На счёте футболиста нет KC.':cards.some(c=>c.pending)?'Дождитесь окончания матча.':'Все штрафы уже уплачены.');
  if(person.bonusToday)notes.push('Сегодня премия уже выдана.');
  else if(!clubCanAfford(1))notes.push('В бюджете нет средств.');
 }
 if(person.fines||person.bonuses)box.append(node('small','muted','За сезон · штрафы '+marketMoney(person.fines)+' · премии '+marketMoney(person.bonuses)));
 if(notes.length)box.append(node('small','muted',notes.join(' ')));
 function openDecision(mode){
  const penalty=mode==='fine',action=penalty?'Оштрафовать':coachBudgetHidden()?'Запросить премию':'Премировать',budget=world.store.wallet;
  const dialog=node('dialog','tactic-player-menu kf-payment-dialog'),h=node('header','tactic-menu-head'),info=node('div'),form=node('form','tactic-menu-body');
  dialog.setAttribute('aria-label',action+' · '+p.name);dialog.dataset.mode=mode;
  let sending=false;
  info.append(node('small','',penalty?'ШТРАФ ЗА КАРТОЧКУ':'ПРЕМИЯ ОТ КЛУБА'),playerName(p,'h2'));
  const close=button('×',()=>{if(!sending)dialog.close();},true);h.append(info,close);dialog.append(h,form);
  const sel=node('select','kf-fine-card');sel.setAttribute('aria-label','Выберите карточку');
  if(penalty){
   for(const c of eligible){const op=node('option','',cardDescription(c));op.value=c.key;sel.append(op);}
   form.append(sel);
  }
  const input=node('input','kf-payment-amount'),label=node('label','kf-pay-label'),hint=node('small','muted');
  input.type='number';input.inputMode='numeric';input.min=1;input.step=1;input.required=true;
  label.append(node('span','','Сумма, KC'),input);form.append(label,hint);
  const preview=node('div','kf-pay-preview'),err=node('p','kf-payment-error');err.setAttribute('role','alert');preview.setAttribute('aria-live','polite');
  const bar=node('div','kf-pay-actions'),cancel=button('Отмена',()=>dialog.close(),true),confirm=node('button','button',action);confirm.type='submit';bar.append(cancel,confirm);
  form.append(preview,err,bar);
  const limit=()=>penalty?Math.min(eligible[sel.selectedIndex]?.max||0,coachBudgetHidden()?100000000:100000000-budget):Math.min(state.bonusLimit,clubRequestLimit());
  function paint(reset){
   const max=limit();input.max=max;
   if(reset)input.value=String(Math.min(max,penalty?max:25));
   const n=input.valueAsNumber,ok=Number.isSafeInteger(n)&&n>=1&&n<=max;
   hint.textContent='До '+marketMoney(max)+' · '+(penalty?'один штраф за карточку':'одна премия в игровой день');
   confirm.disabled=sending||!ok;preview.replaceChildren();
   for(const [name,before,delta] of (coachBudgetHidden()?[['Счёт игрока',person.funds,penalty?-n:n]]:[['Бюджет клуба',budget,penalty?n:-n],['Счёт игрока',person.funds,penalty?-n:n]])){
    const row=node('div'),after=node('b','',ok?marketMoney(before+delta):'—');
    after.dataset.direction=delta>0?'plus':'minus';row.append(node('span','',name),node('span','',marketMoney(before)+' → '),after);preview.append(row);
   }
   err.textContent=ok?'':max<1?'Достигнут лимит бюджета.':'Введите целое число от 1 до '+max+'.';
  }
  input.oninput=()=>paint(false);sel.onchange=()=>paint(true);paint(true);
  form.onsubmit=async ev=>{
   ev.preventDefault();if(sending||confirm.disabled||!input.checkValidity())return;
   const amount=input.valueAsNumber,payload={mode,amount,player:p.id,youth:!!youth,season:state.season,day:state.day,club:world.mine,budget,funds:person.funds};
   if(penalty)payload.card=sel.value;
   sending=true;confirm.disabled=cancel.disabled=close.disabled=input.disabled=sel.disabled=true;
   try{
    if(!await act(coachBudgetHidden()&&!penalty?'player-bonus':'player-settle',payload,{throwError:true}))throw Error('Идёт синхронизация. Повторите через секунду.');
    dialog.close();done();
    showGameNotice(p.name+' · '+marketMoney(amount)+(coachBudgetHidden()?'.':'. Бюджет клуба — '+marketMoney(world.store.wallet)+'.'),{kind:'success',title:penalty?'Штраф зачислен клубу':coachBudgetHidden()?'Запрос премии отправлен':'Премия выплачена'});
   }catch(e){err.textContent=e.message;}finally{sending=false;confirm.disabled=cancel.disabled=close.disabled=input.disabled=sel.disabled=false;}
  };
  dialog.addEventListener('cancel',e=>{if(sending)e.preventDefault();});dialog.addEventListener('close',()=>dialog.remove(),{once:true});
  document.body.append(dialog);dialog.showModal();input.focus();input.select();
 }
 return box;
}
function bestPlayerText(award){
 return 'Игрок матча · '+award.name+' · '+(award.improved?'+1 ко всем навыкам до 99':'Максимум навыков')+' · '+award.before+' → '+award.rating;
}

function dashboardTactics(grid,own,development,academy=null){
 const open=()=>academy?showClubTactics(true,null,true):openClubTactics(dashboardYouth);
 const tactics=dashboardPanel(grid,'Основа и тактика','bullseye','restored-tactics restored-tactics-interactive');
 const preview=academy?academy.matchPreview:development.matchPreview?.[dashboardYouth?'youth':'main'];
 const cfgA=academy?.tactics;const line=academy?academyLine(academy):dashboardLineup(dashboardYouth),cfg=academy?cfgA:dashboardYouth?development.youthTactics:development.tactics;
 const formation=preview?.formation||clubTacticFormation(cfg,line),meta=node('div','restored-tactic-meta');
 const rating=academy?Math.round(line.reduce((s,p)=>s+p.rating,0)/(line.length||1)):dashboardRating(dashboardYouth,line);
 const badge=node('span','restored-header-rating restored-tactics-rating');
 badge.append(quality('strong','',rating));
 tactics.firstChild.append(badge);
 tactics.setAttribute('role','button');tactics.tabIndex=0;
 tactics.setAttribute('aria-label','Основа и тактика · рейтинг клуба '+rating);
 tactics.onclick=open;
 tactics.onkeydown=e=>{
  if(e.key==='Enter'||e.key===' '){e.preventDefault();if(!e.repeat)open();}
 };
 const readiness=dashboardStyles[cfg?.style||'balanced']+(preview?' · Сила '+preview.strength+' · усталость '+preview.fatigue+'%':'');
 meta.append(node('strong','',formation),node('small','',readiness));
 if(preview){
  badge.title='Рейтинг по позициям. Игровая сила учитывает навыки, состояние и сыгранность.';
  tactics.title=readiness;
 }
 tactics.append(meta);dashboardPitch(tactics,line,own,null,formation);
}
function academyLine(a){
 const cfg=a.tactics,form=clubTacticFormation(cfg,a.players),slots=clubTacticSlots(form);
 const ids=a.matchPreview?.ids??(cfg.lineup?.length===11&&cfg.lineup.every(id=>a.players.some(p=>p.id===id))?cfg.lineup:clubTacticBest(a.players,{},form,cfg.lineup??[]));
 return ids.map((id,i)=>{const p=a.players.find(q=>q.id===id);return p?{...p,position:slots[i],rating:positionRating(p,slots[i])}:null;}).filter(Boolean);
}
function academyFixture(own){
 const event=world.academyEvent;
 const match=!event?.complete?event?.matches?.find(m=>m.hg===null&&(m.home===own||m.away===own)):null;
 const next=match?{...match,label:event.label,type:event.type,extra:event.extra,friendly:event.friendly,day:event.day??world.calendar?.day,at:event.start}:world.academy.next;
 return {event,match,next};
}
function academyActions(actions,m,event){
 const a=world.academy,done=a.trained===world.calendar.day;
 const b=fixtureAction(done?'Тренировка проведена':'Тренировка академии','dumbbell',()=>act('academy',{club:world.mine,op:'train'}),true);
 b.classList.add('kf-fixture-training');b.dataset.fixtureAction='training';b.disabled=done||!!m?.live||!(a.control||a.canHire);
 if(event?.matches.some(q=>q.hg!=null&&[q.home,q.away].includes(world.mine)))actions.append(fixtureAction('Итоги матча','futbol',()=>navigateClub('academy-match',false),true));
 actions.insertBefore(b,actions.children[2]||null);
}
function academyMatchday(){
 const e=world.academyEvent,m=e?.matches.find(q=>[q.home,q.away].includes(world.mine));
 if(!m){content.append(node('p','muted','Соперник ещё не определён.'));return;}
 content.append(m.live||m.hg!=null?sharedLiveBoard(m,e):matchdayReadiness(e,m,false));
}
function academyStanding(root,own,a){
 const tabs=node('div','restored-stand-tabs restored-stand-two');
 for(const [title,r] of [['Таблица',false],['Результаты',true]]){
  const b=button(title,()=>{dashboardResults=r;dashboardResultPage=0;render();},r!==dashboardResults);
  b.classList.toggle('active',r===dashboardResults);tabs.append(b);
 }
 const l=own.level,filter=node('div','restored-stand-filter');
 filter.append(node('strong','restored-stand-league',clubLeagueName(own)),node('small','muted','Тур '+Math.max(0,...(a.rows||[]).map(r=>r.p))+' / '+(world.officialLeagues?.[l]?.rounds||2*Math.max(0,(a.rows||[]).length-1))));
 root.append(tabs,filter);
 if(dashboardResults){
 const rounds=a.rounds.filter(e=>e.matches.length).reverse();dashboardResultPage=Math.max(0,Math.min(dashboardResultPage,rounds.length-1));const e=rounds[dashboardResultPage];if(e){const pager=node('div','dashboard-round-nav'),prev=button('‹',()=>{dashboardResultPage++;render();},true),next=button('›',()=>{dashboardResultPage--;render();},true);prev.disabled=dashboardResultPage>=rounds.length-1;next.disabled=dashboardResultPage===0;prev.setAttribute('aria-label','Предыдущий тур');next.setAttribute('aria-label','Следующий тур');pager.append(prev,node('strong','',e.label),next);root.append(pager);const results=node('div','round-results');for(const m of e.matches)results.append(roundResult(m,'academy'));root.append(results);}else root.append(node('p','muted small','Матчи ещё не сыграны.'));}else root.append(dashboardChampionshipTable(a.rows,own,'academy',l));
}
function academyStaffOffers(a){
 const request=coachBudgetHidden()||!!boardSelection;
 return [['green','academy-coach',5],['scout','academy-scout',8]].map(([key,role,baseDays])=>{
  const hired=key==='scout'?!!a.staff.scout:['red','green','gold'].some(t=>a.staff[t]);
  const pace=key==='scout'?a.pace?.search:a.pace?.growth,days=hired&&pace?pace:baseDays;
  const hint=key==='scout'?'Ищет таланты для академии. Интервал зависит от состава штаба.':'Развивает игроков академии каждые '+days+' игр. дн.';
  return {key,role,label:staffRoles[role].label,days,hint,price:a.prices[key],hired,request,canChoose:request||a.canHire};
 });
}
function academyStaff(root,a,shopView=false,storeCards=false){
 for(const {key,role,label,days,hint,price,hired,request,canChoose} of academyStaffOffers(a)){
  const clubId=world.mine;
  const row=button('',async()=>{
   if(!shopView){shopGroup='staff';navigateClub('shop');return;}
   const quote={staff:key,price},to=boardSelection?.to||'manager';
   const message=label+' · '+price+' КС. '+(request?'Отправить запрос '+(to==='president'?'президенту':'менеджеру')+'? Клуб заплатит после одобрения.':'Нанять за счёт клуба?');
   if(!await showGameNotice(message,{kind:'confirm',title:'Академия',confirmLabel:request?'Запросить':'Купить'})||world.mine!==clubId)return;
   if(request){
    if(await act('board-request',{to,kind:'shop',action:'academy-hire',selection:quote})){boardFilter='outgoing';navigateClub('leadership');}
   }else await act('academy',{op:'hire',club:clubId,...quote});
  },true);
  row.title=hint;if(!storeCards){row.classList.add('kf-ac-hire',key);staffRoleCard(row,role);}row.disabled=hired||!canChoose;
  const cta=hired?'В штате':(request?'Запросить · ':shopView?'Купить · ':'')+price+' КС';
  const meta=node('small','kf-academy-meta',shopView?hint:days+' дн.');row.setAttribute('aria-label',label+' · '+cta);
  if(storeCards){const card=node('article','store-tile kf-shop-specialist'),top=node('div','store-tile-top'),footer=node('div','store-tile-footer');staffStoreHeading(card,top,role);row.textContent=hired?'В штате':request?'Запросить':'Нанять';footer.append(node('strong','store-price',marketMoney(price)),row);card.append(top,node('strong','store-title',label),node('p','store-description',hint));staffStorePreview(card,role);card.append(footer);root.append(card);}
  else{const name=node('span','kf-ac-role-label');name.append(staffRoleIcon(role),node('span','',label));row.append(name,meta,node('b','',cta));root.append(row);}
 }
}
function academyPlayerEntry(id,academy=world?.academy){
 const graduate=academy?.graduates?.find(p=>p.id===id);
 if(graduate)return {player:graduate,graduate:true};
 const player=academy?.players?.find(p=>p.id===id);
 return player?{player,graduate:false}:null;
}
function academyPromotionStatus(player){
 const promotion=player?.promotion;
 if(promotion?.allowed===true)return {allowed:true,text:'Можно перевести в молодёжный состав U19.'};
 const hasReason=typeof promotion?.reason==='string'&&promotion.reason.trim();
 return {allowed:false,text:hasReason||(
  Number.isFinite(player?.age)&&player.age<15?'Перевод доступен с 15 лет.':'Сервер пока не подтвердил возможность перевода. Обнови игру.'
 )};
}
function academyPlayerMetadata(p){
 return [detailRoleName(p),Number.isFinite(p.age)?p.age+' лет':null,Number.isFinite(p.potential)?'Потенциал '+p.potential:null].filter(Boolean).join(' · ');
}
function academyProspectSkills(p){
 const grid=node('div','kf-academy-skill-grid');grid.id='kf-academy-prospect-skills';
 for(const [key,label] of Object.entries(skillNames)){
  const value=p.skills?.[key];if(!Number.isFinite(value))continue;
  const item=node('div','tactic-inspection-skill'),row=node('div'),track=node('div','shared-overview-track'),fill=node('span');
  row.append(node('span','',label),quality('b','',value));track.setAttribute('aria-hidden','true');
  fill.dataset.tier=ratingTier(value);fill.style.width=Math.max(0,Math.min(100,value))+'%';track.append(fill);
  item.append(row,track);grid.append(item);
 }
 if(!grid.childElementCount)grid.append(node('p','muted small','Характеристики пока недоступны.'));
 return grid;
}
function academyEditStatus(player,op){
 const training=op==='train-player',access=training?player?.training:player?.positionChange;
 const choices=training
  ?(Array.isArray(access?.skills)?access.skills:[]).filter(key=>Object.hasOwn(skillNames,key)&&Number.isFinite(player?.skills?.[key])).map(key=>({key,label:skillNames[key]}))
  :Object.entries(access?.positions||{}).flatMap(([position,values])=>(Array.isArray(values)?values:[]).filter(key=>DETAIL_ROLES[key]?.[0]===position&&key!==playerRole(player)).map(key=>({key,position,label:key+' · '+DETAIL_ROLES[key][1]})));
 const allowed=access?.allowed===true&&choices.length>0;
 const reason=typeof access?.reason==='string'&&access.reason.trim();
 return {allowed,choices,text:allowed?'':reason||(!access?'Сервер пока не подтвердил доступность. Обнови игру.':training?'Нет навыков для тренировки.':'Нет доступных новых амплуа.')};
}
function openAcademyPlayerMenu(id,options={}){
 const entry=academyPlayerEntry(id),mine=world?.mine;
 if(!mine||!entry||document.querySelector('.tactic-player-menu[open]'))return;
 let p=entry.player;
 const opener=options.trigger||document.activeElement,parent=options.parent||opener?.closest('dialog');
 const m=node('dialog','tactic-player-menu kf-academy-player-menu'),head=node('header','tactic-menu-head'),info=node('div','kf-academy-player-heading'),body=node('div','tactic-menu-body'),title=playerName(p,'h2'),metadata=node('p','muted small');
 title.id='kf-academy-player-title';m.setAttribute('aria-labelledby',title.id);
 const close=button('Закрыть ×',()=>m.close(),true),closeLabel=node('span','kf-academy-close-label','Закрыть');
 close.setAttribute('aria-label','Закрыть окно');close.replaceChildren(closeLabel,node('span','','×'));
 const rating=quality('b','kf-academy-player-rating',p.rating);
 info.append(node('small','','УПРАВЛЕНИЕ ФУТБОЛИСТОМ · АКАДЕМИЯ'),title,metadata);
 head.append(info,rating,close);m.append(head,body);
 const summary=node('section','kf-academy-prospect-status'),statusHead=node('div','kf-academy-prospect-status-head'),message=node('p','kf-academy-promotion-note');
 message.id='kf-academy-promotion-note';message.setAttribute('role','status');
 statusHead.append(node('strong','',entry.graduate?'Выпускник академии':'Воспитанник академии'));
 summary.append(statusHead);
 if(Number.isFinite(p.potential)){
  statusHead.append(node('small','','Потенциал '+p.potential+' / 100'));
  const track=node('div','shared-overview-track'),fill=node('span');
  track.setAttribute('aria-hidden','true');fill.dataset.tier=ratingTier(p.potential);fill.style.width=Math.max(0,Math.min(100,p.potential))+'%';
  track.append(fill);summary.append(track);
 }
 summary.append(message);
 let pending=false,routing=false,transferred=false,skills=academyProspectSkills(p);
 skills.hidden=true;
 const attributes=button('Характеристики',()=>{skills.hidden=!skills.hidden;attributes.setAttribute('aria-expanded',String(!skills.hidden));},true);
 attributes.setAttribute('aria-controls',skills.id);attributes.setAttribute('aria-expanded','false');
 const actions=node('div','tactic-menu-actions'),label='Перевести в молодёжку',move=button(label,()=>promote());
 move.classList.add('kf-academy-promote');move.setAttribute('aria-describedby',message.id);
 const train=button('Тренировать',()=>edit('train-player',train),true),position=button('Поменять амплуа',()=>edit('position',position),true);
 const loan=button('Отдать в аренду',()=>promote('loan'),true),sale=button('Продать',()=>promote('sale'),true);
 const marketAccess=()=>['manager','president'].includes(careerRole()),marketDenial='Аренду и продажу оформляет менеджер или президент клуба.';
 train.dataset.academyAction='train-player';position.dataset.academyAction='position';loan.dataset.academyAction='loan';sale.dataset.academyAction='sale';
 const hints=node('div','kf-academy-action-hints'),editHint=node('p','kf-academy-action-hint'),marketHint=node('p','kf-academy-action-hint','Аренда и продажа доступны только из молодёжного состава U19.');
 editHint.id='kf-academy-edit-hint';marketHint.id='kf-academy-market-hint';hints.append(editHint,marketHint);
 for(const target of [train,position])target.setAttribute('aria-describedby',editHint.id);
 for(const target of [loan,sale])target.setAttribute('aria-describedby',message.id+' '+marketHint.id);
 actions.append(attributes,move,train,position,loan,sale);
 for(const [name,run,disabled] of options.actions||[]){
  const b=button(name,()=>{routing=true;m.close();run();},true);b.disabled=!!disabled;actions.append(b);
 }
 const editor=node('div','kf-academy-action-editor');editor.hidden=true;
 body.append(summary,actions,hints,skills,editor);
 message.textContent=academyPromotionStatus(p).text;
 function renderProfile(){
  metadata.textContent=academyPlayerMetadata(p);
  const known=Number.isFinite(p.rating);
  rating.textContent=known?p.rating:'—';rating.setAttribute('aria-label',known?'Рейтинг '+p.rating:'Рейтинг не указан');
  if(known){rating.dataset.tier=ratingTier(p.rating);rating.classList.add('quality-value');}else delete rating.dataset.tier;
 }
 function syncButtons(){
  const promotion=academyPromotionStatus(p),training=academyEditStatus(p,'train-player'),role=academyEditStatus(p,'position');
  move.disabled=pending||(!transferred&&!promotion.allowed);
  loan.disabled=sale.disabled=pending||transferred||!promotion.allowed||!marketAccess();
  const needReason=!transferred&&!promotion.allowed&&promotion.text!==message.textContent;
  marketHint.textContent=(marketAccess()?'Аренда и продажа доступны только из молодёжного состава U19.':marketDenial)+(needReason?' '+promotion.text:'');
  train.disabled=pending||transferred||!training.allowed;position.disabled=pending||transferred||!role.allowed;
  const reasons=[];
  if(!training.allowed&&!role.allowed&&training.text===role.text)reasons.push('Тренировка и амплуа: '+training.text);
  else{
   if(!training.allowed)reasons.push('Тренировка: '+training.text);
   if(!role.allowed)reasons.push('Амплуа: '+role.text);
  }
  editHint.textContent=reasons.join(' ');editHint.hidden=!reasons.length;
 }
 renderProfile();syncButtons();
 m.addEventListener('cancel',e=>{if(pending)e.preventDefault();});
 m.addEventListener('close',()=>{
  m.remove();
  if(!routing){
   const next=opener?.isConnected?opener:options.restoreFocus?.();
   const target=next||[...document.querySelectorAll('#online-content [data-academy-player]')].find(row=>row.dataset.academyPlayer===id)||document.querySelector('#online-content [data-academy-open-roster]');
   if(target?.isConnected)target.focus({preventScroll:true});
  }
 },{once:true});
 document.body.append(m);m.showModal();close.focus();if(options.trainingOnly&&academyEditStatus(p,'train-player').allowed)edit('train-player',train);
 function setStatus(text,state=''){
  if(state)message.dataset.state=state;else delete message.dataset.state;
  message.textContent=text;
 }
 function openYouth(market=null){
  routing=true;m.close();
  const open=()=>{navigateClub('home',true);showClubTactics(true,id,false,market);};
  if(parent?.open){parent.addEventListener('close',open,{once:true});parent.close();}else open();
 }
 function inYouth(){
  return world.mine===mine&&world.development?.youth?.some(q=>q.id===id)&&!academyPlayerEntry(id);
 }
 function showTransferred(text,market){
  transferred=true;setStatus(text,'success');
  move.textContent='Открыть молодёжку';move.onclick=()=>openYouth();
  for(const action of [...actions.children].slice(2))action.remove();
  hints.hidden=true;options.onPromoted?.();
  if(market)openYouth(market);
 }
 function setBusy(value){
  pending=value;close.disabled=value;syncButtons();
 }
 function showActions(focus){
  editor.hidden=true;editor.replaceChildren();actions.hidden=false;hints.hidden=transferred;
  if(focus&&!focus.disabled)focus.focus({preventScroll:true});else close.focus({preventScroll:true});
 }
 function edit(op,trigger){
  if(pending||transferred)return;
  const training=op==='train-player',access=academyEditStatus(p,op);
  if(!access.allowed){setStatus(access.text,'error');return;}
  const heading=node('h3','',training?'Индивидуальная тренировка':'Новое амплуа');
  const help=node('p','muted small',training?'Бесплатно. Занимает одно ручное занятие Академии за игровой день. Выбранный навык растёт до потенциала.':'Навыки сохраняются. Рейтинг пересчитывается по новому амплуа.');
  const back=button('← Назад',()=>showActions(trigger),true),label=node('label','kf-academy-edit-field',training?'Какой навык тренировать':'Выбери новое амплуа'),select=node('select');
  const empty=node('option','',training?'Выбери навык':'Выбери амплуа');empty.value='';select.append(empty);
  for(const item of access.choices){const option=node('option','',item.label);option.value=item.key;select.append(option);}
  label.append(select);
  const preview=node('p','muted small'),apply=button(training?'Провести занятие':'Сохранить амплуа',submit);
  select.onchange=()=>{
   const value=select.value;
   apply.disabled=pending||!value;
   preview.textContent=training&&value?'Сейчас: '+(p.skills?.[value]??'—')+' / 100':'';
  };
  actions.hidden=hints.hidden=skills.hidden=true;attributes.setAttribute('aria-expanded','false');
  editor.replaceChildren(back,heading,help,label,preview,apply);editor.hidden=false;select.onchange();back.focus();
  async function submit(){
   if(pending)return;
   const current=academyPlayerEntry(id)?.player;
   if(world.mine!==mine||!current){setStatus('Воспитанник больше не в академии этого клуба.','error');return;}
   const access=academyEditStatus(current,op),choice=access.choices.find(x=>x.key===select.value);
   if(!access.allowed||!choice){setStatus(access.text||'Выбранное действие уже недоступно.','error');return;}
   setBusy(true);back.disabled=apply.disabled=select.disabled=true;
   setStatus(training?'Проводим занятие…':'Сохраняем амплуа…');
   let saved=false;
   try{
    const args=training?{skill:choice.key}:{position:choice.position,positionDetail:choice.key};
    if(!await act('academy',{op,club:mine,player:id,...args},{throwError:true}))throw Error('Идёт синхронизация. Повтори через несколько секунд.');
    const next=academyPlayerEntry(id)?.player;
    if(world.mine!==mine||!next)throw Error('Сервер не подтвердил изменение воспитанника.');
    if(training&&!(next.skills?.[choice.key]>current.skills[choice.key]))throw Error('Сервер не подтвердил повышение навыка.');
    if(!training&&(next.position!==choice.position||playerRole(next)!==choice.key))throw Error('Сервер не подтвердил новое амплуа.');
    const gain=training?next.skills[choice.key]-current.skills[choice.key]:0;
    p=next;renderProfile();
    const refreshed=academyProspectSkills(p);refreshed.hidden=true;skills.replaceWith(refreshed);skills=refreshed;
    saved=true;
    setStatus(training?'Тренировка завершена: '+choice.label+' +'+gain+'.':'Амплуа изменено: '+detailRoleName(p)+'.','success');
    options.onUpdated?.();
   }catch(e){setStatus(e.message,'error');}
   finally{
    setBusy(false);back.disabled=select.disabled=false;select.onchange();
    if(saved)showActions(trigger);else if(m.open)apply.focus({preventScroll:true});
   }
  }
 }
 async function promote(market=null){
  if(pending||transferred)return;
  if(market&&!marketAccess()){setStatus(marketDenial,'error');return;}
  if(inYouth()){showTransferred('Футболист уже в молодёжном составе U19.',market);syncButtons();return;}
  const current=academyPlayerEntry(id),before=academyPromotionStatus(current?.player);
  if(world.mine!==mine||!current){setStatus('Воспитанник больше не в академии этого клуба.','error');move.disabled=loan.disabled=sale.disabled=true;return;}
  if(!before.allowed){setStatus(before.text,'error');move.disabled=loan.disabled=sale.disabled=true;return;}
  setBusy(true);
  try{
   const purpose=market==='loan'?'арендой':'продажей';
   const copy=market
    ?p.name+'. Для '+(market==='loan'?'аренды':'продажи')+' сначала переведи футболиста в U19. Откроется форма рынка. Игрок не будет выставлен автоматически.'
    :p.name+' перейдёт в молодёжный состав U19. Навыки сохранятся.';
   if(!await showGameNotice(copy,{title:market?'Перевод в U19 перед '+purpose:label,kind:'confirm',confirmLabel:market?'Перевести и открыть форму':'Перевести'}))return;
   if(market&&!marketAccess())throw Error(marketDenial);
   if(inYouth()){showTransferred('Футболист уже в молодёжном составе U19.',market);return;}
   const fresh=academyPlayerEntry(id),check=academyPromotionStatus(fresh?.player);
   if(world.mine!==mine||!fresh)throw Error('Воспитанник больше не в академии этого клуба.');
   if(!check.allowed)throw Error(check.text);
   setStatus('Подтверждаем перевод…');
   if(!await act('academy',{op:'promote',club:mine,player:id,confirm:true},{throwError:true}))throw Error('Идёт синхронизация. Повтори через несколько секунд.');
   if(!inYouth())throw Error('Сервер не подтвердил перевод. Открой состав заново.');
   showTransferred('Футболист переведён в молодёжный состав U19.',market);
  }catch(e){setStatus(e.message,'error');}
  finally{
   setBusy(false);
   const target=market==='loan'?loan:market==='sale'?sale:move;
   if(m.open)(!target.disabled?target:close).focus({preventScroll:true});
  }
 }
}
function academyRosterDialog(){
 storeDialog('Воспитанники академии',form=>{
  const list=node('div','kf-academy-roster-list');form.append(list);
  function draw(){
   list.replaceChildren();
   const academy=world?.academy;
   for(const [label,people] of [['Выпускники · переход в U19',academy?.graduates],['Воспитанники · 6–14 лет',academy?.players]]){
    if(!people?.length)continue;
    const group=node('section','kf-academy-roster-group');group.append(node('h3','',label));
    for(const p of [...people].sort((a,b)=>b.potential-a.potential)){
     const row=button('',()=>openAcademyPlayerMenu(p.id,{trigger:row,onPromoted:draw,onUpdated:draw,restoreFocus:()=>[...list.querySelectorAll('[data-academy-player]')].find(b=>b.dataset.academyPlayer===p.id)||list.querySelector('button')||form.querySelector('button[type=submit]')}),true);
     row.classList.add('kf-academy-roster-player');row.setAttribute('aria-haspopup','dialog');row.dataset.academyPlayer=p.id;
     row.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет'),quality('b','',p.rating));group.append(row);
    }
    list.append(group);
   }
   if(!list.childElementCount)list.append(node('p','muted small','В академии пока нет воспитанников.'));
  }
  draw();
 },async()=>true,{submit:'Закрыть'});
}
function academyDashboard(grid,own,a){
 academyStanding(dashboardPanel(grid,'Турнирная таблица','trophy','restored-standings'),own,a);
 dashboardTactics(grid,own,world.development,a);
 dashboardNext(dashboardPanel(grid,'Следующая игра','futbol','restored-next'),own,true);
 dashboardScorers(dashboardPanel(grid,'Лучшие бомбардиры','futbol','restored-scorers'),own,true);
 const players=[...a.players].sort((x,y)=>y.potential-x.potential),graduates=a.graduates||[];
 const youth=dashboardPanel(grid,'Воспитанники · '+(players.length+graduates.length),'seedling','restored-youth kf-academy-prospects',academyRosterDialog);
 const rosterButton=youth.querySelector('.restored-panel-head button');rosterButton.textContent='Все';rosterButton.dataset.academyOpenRoster='true';
 rosterButton.setAttribute('aria-label','Все воспитанники и выпускники');
 youth.append(node('p','muted small',graduates.length?'Ждут перехода в U19: '+graduates.length+' · Лучшие по потенциалу':'6–14 лет · Лучшие по потенциалу'));
 const featured=[...graduates.slice(0,1),...players].slice(0,5);
 for(const p of featured){
  const r=button('',()=>openAcademyPlayerMenu(p.id,{trigger:r}),true),info=node('span','kf-academy-prospect-info'),meter=node('span','restored-potential-track'),fill=node('span'),end=node('span','restored-youth-rating');
  r.classList.add('restored-youth-player','kf-academy-prospect-player');r.dataset.academyPlayer=p.id;r.setAttribute('aria-haspopup','dialog');
  fill.style.width=Math.max(0,Math.min(100,p.potential))+'%';fill.dataset.tier=ratingTier(p.potential);meter.setAttribute('aria-hidden','true');meter.append(fill);
  const graduate=graduates.some(q=>q.id===p.id);
  info.append(playerName(p),node('small','muted',p.age+' лет · '+playerRole(p)+(graduate?' · Выпускник':'')));
  end.append(quality('b','',p.potential),meter);
  r.append(node('span','restored-player-avatar',p.name.split(' ').map(n=>n[0]).join('').slice(0,2)),info,end);youth.append(r);
 }
 dashboardStaff(grid,world.development,'academy');
 const dev=dashboardPanel(grid,'Развитие академии','seedling','restored-stadium kf-ac-dev');
 dev.append(scoutCountryLabel(a.country,'Страна поиска · '));
 for(const [key,label,empty] of [['search','Новый талант','Нужен скаут'],['growth','Рост навыков','Нужен тренер']]){
  const days=a.pace[key],bar=node('progress'),n=a[key]||0;bar.setAttribute('aria-label',label);
  bar.max=days||1;bar.value=n;
  dev.append(node('strong','',label+' · '+(key==='search'&&players.length>=30?'Состав заполнен':days?'через '+Math.max(1,days-n)+' дн.':empty)),bar);
 }
 dev.append(node('small','muted',a.graduates.length?'Ждут места в U19 · '+a.graduates.length:'В 15 лет воспитанники переходят в U19.'));
}
function restoredClubHome(target=content){const academy=['academy','academy-match'].includes(tab)&&!!world.academy,own=club(world.mine),d=world.development,bar=node('div','restored-team-switch');const sw=node('div','restored-team-tabs');sw.setAttribute('role','group');sw.setAttribute('aria-label','Выбор состава');for(const [label,y] of [['Основной',false],['Молодёжный U19',true]]){const b=button(label,()=>{dashboardYouth=y;dashboardResults=false;navigateClub('home',y);},academy||dashboardYouth!==y);b.setAttribute('aria-pressed',String(!academy&&dashboardYouth===y));sw.append(b);}const ab=button('Академия',()=>navigateClub('academy',false),!academy);ab.setAttribute('aria-pressed',String(academy));sw.append(ab);const notices=node('div','restored-team-notices');notices.setAttribute('role','group');notices.setAttribute('aria-label','Уведомления клуба');if(d.graduates?.length){const b=button('',openGraduateDecision,true);b.classList.add('youth-graduate-notice','kf-deal-trigger');b.append(tileIcon('seedling'),node('span','','Выпускники U19'),node('b','',String(d.graduates.length)));notices.append(b);}transferDecisionButton(notices);bar.append(sw,notices);if(world.season)bar.insertBefore(node('span','kf-season-label','Сезон '+world.season),notices);target.append(bar);const grid=node('div','restored-dash-grid');target.append(grid);if(academy){academyDashboard(grid,own,world.academy);setupDashboardFit(grid);return;}const standing=dashboardPanel(grid,'Турнирная таблица','trophy','restored-standings',()=>{const league=clubLeague(own);if(league)openDashboardLeague(league);else{leagueYouth=dashboardYouth;navigateClub('league');}});dashboardStandings(standing,own);dashboardTactics(grid,own,d);dashboardNext(dashboardPanel(grid,'Следующая игра','futbol','restored-next'),own);dashboardScorers(dashboardPanel(grid,'Лучшие бомбардиры','futbol','restored-scorers'),own);const youth=dashboardPanel(grid,'Подготовка молодёжи','seedling','restored-youth',()=>navigateClub('youth'));youth.append(node('p','muted small','Молодые футболисты и перспективные кандидаты'));for(const p of [...d.youth].sort((a,b)=>b.potential-a.potential).slice(0,5)){const r=node('div','restored-youth-player'),info=node('div'),meter=node('div','restored-potential-track'),fill=node('span');fill.style.width=p.potential+'%';meter.append(fill);info.append(playerName(p),node('small','muted',p.age+' лет · '+playerRole(p)));r.append(node('span','restored-player-avatar',p.name.split(' ').map(s=>s[0]).join('').slice(0,2)),info,node('div','restored-youth-rating'));fill.dataset.tier=ratingTier(p.potential);r.lastChild.append(quality('b','',p.potential),meter);youth.append(r);}dashboardStaff(grid,d,dashboardYouth?'youth':'main');dashboardStadium(grid);setupDashboardFit(grid);}
function clubHeaderCalendar(){
 const c=world.calendar,status=c?.status||'stopped';
 const date=node('button','restored-header-date');
 date.type='button';date.title='Открыть календарь';date.dataset.status=status;
 date.onclick=()=>navigateClub('matches');
 const lines=node('span','header-calendar-lines'),game=node('span','header-calendar-game'),local=node('span','header-calendar-local');
 const label=node('strong','header-game-day',gameDate(c?.day??0,c));
 label.dataset.gameDate='';game.append(label);
 const state=node('span','header-day-status');
 if(status==='running'&&c.nextAt){
  const timer=node('strong','header-calendar-countdown',calendarRemaining(c.nextAt));
  timer.dataset.gameBoundary='';
  state.append(node('span','','До смены'),timer);
 }else state.textContent=status==='paused'?'Пауза':status==='running'?'Работает':'Не запущен';
 game.append(state);
 const clock=node('time','header-real-clock',gameClock(c));
 clock.dataset.gameClock='';local.append(clock);
 lines.append(game,local);date.append(tileIcon('football-pitch'),lines);
 return date;
}
const SECTION_NOTICE_SECTIONS=new Set(['transfers','scouts','matches','medical','training','staff','leadership','finance','shop','youth','manager','cup','super','academy','stadium','hotel','bank']);
function mailSection(m){
 const id=String(m.id||'').toLowerCase();
 const target=m.sectionTarget;
 if(typeof target==='string'&&(['transfers','scouts','matches','medical','training','staff','leadership','finance','shop','youth','manager','cup','super','academy','stadium','hotel','bank'].includes(target)||/^extra:[a-z0-9-]+$/.test(target)))return target;
 if(m.scoutMission||/^scout-(?!contract-end)/.test(id))return 'scouts';
 if(/^graduate-|^scout-contract-end-|^academy-up-/.test(id))return 'youth';
 if(/^academy-find-/.test(id))return 'academy';
 const token=id.match(/^(?:contract-(?:ready|start|signed|review)|employee-proposal)-([a-f0-9]{24})$/)?.[1];
 const q=(world?.store?.contracts||[]).find(x=>x.id===token);
 if(q){if(q.action==='scout-sign'||q.action==='scout-hire')return 'scouts';if(q.action==='medical')return 'medical';if(q.kind==='staff'||q.action==='purchase'&&!q.player)return 'staff';if(q.action==='train')return 'training';if(['buy','sell','loan'].includes(q.kind))return 'transfers';return 'leadership';}
 if(/^(counter-|human-(sale|buy)-|outgoing-|loan-|transfer-|exchange-|auction-)/.test(id))return 'transfers';
 if(/^injury-|^staff-dismiss-medical-/.test(id))return 'medical';
 if(/^staff-dismiss-scout-/.test(id))return 'scouts';
 if(/^staff-(?!request)|^specialist-/.test(id))return 'staff';
 if(/^staff-request-|^board-|^employee-proposal-|^employment-(accepted|ended)-|^tactic-proposal-|^sport-goal-/.test(id))return 'leadership';
 if(/^bank-/.test(id))return 'bank';
 if(/^financial-warning|^unpaid-|^bankruptcy-|^prize-|^raise-|^streak-|^season-funding-|^manager-finance-|^employment-(unpaid|debt)-/.test(id))return 'finance';
 if(/^s\d+-calendar-\d+(?:-youth)?-free-/.test(id))return 'training';
 if(/^friendly-|^tournament-invite-/.test(id))return 'matches'; // invitations are actionable in the calendar
 const events=[world?.event,...(world?.results||[]),...(world?.extraTournaments||[]).flatMap(t=>[...(t.stages||[]),...(t.playoffStages||[])].map(e=>({...e,extra:t.id})))];
 const event=events.filter(e=>e?.id&&(id.startsWith(e.id+'-')||id.startsWith('motm-result-'+e.id+'-')||id.startsWith('ban-'+e.id+'-'))).sort((a,b)=>b.id.length-a.id.length)[0];
 if(event){if(event.extra)return 'extra:'+event.extra;if(['cup','super'].includes(event.type))return event.type;return 'matches';}
 if(/^ban-|^motm-result-|^s\d+-(?:calendar-\d+|e\d+|youth-\d+)(?:-youth)?-(?:result|kickoff|soon)-/.test(id))return 'matches';
 if(/^profile-purchase-/.test(id))return 'shop';
 if(/^assigned-task-|^promotion-|^employment-|^coach-start-|^manager-start-|^president-|^paid-manager-|^contract-/.test(id)&&!token)return 'leadership';
 return null; // unknown notices remain in the inbox; never guess from title text
}
// The journal remains intact; recurring calendar/lineup reports belong to
// the history, not to noisy red counters or the manager's important inbox.
function routineClubMail(m){
 const id=String(m.id||'').toLowerCase();
 return /^motm-result-|^manager-finance-|^staff-(?!request-|dismiss-)|^contract-start-/.test(id)
  || /^(?:s\d+-|friendly-).*(?:-free-|(?:^|-)result-|(?:^|-)soon-|(?:^|-)kickoff-|(?:^|-)ready-)/.test(id)
  || /^friendly-(?:result|soon|expired)-|^academy-s\d+-.*-ready-/.test(id)
  || /^(Бесплатная командная тренировка|Матч завершён|Матч U19 завершён|Товарищеский матч завершён|До начала матча 2 минуты|Матч (?:U19 )?в следующий игровой день|Молодёжный матч готов|Скоро товарищеский матч|Финансовый отчёт менеджера)$/i.test(String(m.title||'').trim());
}
function dedicatedMail(m){return ['scouts','transfers'].includes(mailSection(m));}
// Recalculate the relevance from the actual current club state every time it
// loads. Archive obsolete events instead of deleting the manager's journal.
function obsoleteClubMail(m){
 const id=String(m.id||'');
 const contract=id.match(/^(contract-(?:ready|start|signed|review)|employee-proposal)-([a-f0-9]{24})$/);
 if(contract&&Array.isArray(world?.store?.contracts)){
  const q=world.store.contracts.find(x=>x.id===contract[2]);
  if(contract[1]==='contract-signed'||!q||!['waiting','ready'].includes(q.status))return true;
 }
 if(m.scoutMission&&Array.isArray(world?.scoutNetwork?.missions)){
  const report=world.scoutNetwork.missions.find(x=>x.id===m.scoutMission);
  if(!report||report.status==='ready'&&(!report.players?.length&&report.resolvedCount>0||m.scoutPlayer&&!report.players?.some(x=>x.player.id===m.scoutPlayer)))return true;
 }
 if(id.startsWith('injury-')&&world?.development?.injuries!=null){
  return !Object.entries(world.development.injuries).some(([pid,injury])=>injury?.key?id==='injury-'+injury.key+'-'+pid:id.endsWith('-'+pid));
 }
 if(id.startsWith('ban-')&&Array.isArray(world?.development?.main)&&Array.isArray(world?.development?.youth)){
  const group=id.includes('academy-')||/ · Академия$/.test(m.title||'')?'academy':id.includes('youth-')||/ · U19$/.test(m.title||'')?'youth':'main';
  const roster=group==='academy'?world.academy?.players:world.development[group];
  if(Array.isArray(roster)){
   if(!roster.some(p=>p.ban))return true;
   const last=(world.manager?.mail||[]).filter(x=>String(x.id||'').startsWith('ban-')&&x.title===m.title&&!x.deleted).at(-1);
   if(last&&last.id!==id)return true;
  }
 }
 if(id.startsWith('staff-request-')&&Array.isArray(world?.store?.staffRequests))
  return !world.store.staffRequests.some(q=>q.id===id.slice(14)&&q.status==='pending');
 const board=id.match(/^board-(?:in|forward)-(.+)$/);
 if(board&&Array.isArray(world?.store?.leadership?.requests))
  return !world.store.leadership.requests.some(q=>q.id===board[1]&&q.status==='pending'&&q.canReply);
 if(id.startsWith('friendly-')&&!/^friendly-(?:reply|result|soon|expired)-/.test(id)&&Array.isArray(world?.friendlies))
  return !world.friendlies.some(f=>f.id===id.slice(9)&&f.status==='pending'&&f.to===world.mine);
 if(id.startsWith('transfer-')&&Array.isArray(world?.transfers)&&/^[a-f0-9]{24}$/.test(id.slice(9)))
  return !world.transfers.some(q=>q.id===id.slice(9)&&q.status==='pending'&&q.seller===world.mine);
 if(id.startsWith('exchange-')&&Array.isArray(world?.marketAdvanced?.exchanges))
  return !world.marketAdvanced.exchanges.some(q=>q.id===id.slice(9)&&q.status==='pending'&&q.to===world.mine);
 if(id.startsWith('graduate-')&&Array.isArray(world?.development?.graduates))
  return !world.development.graduates.some(p=>(p.player?.id||p.id)===id.slice(9));
 if(id.startsWith('financial-warning-')&&Number.isInteger(world?.season)&&world?.mine){
  const warning=world.manager?.financialWarning;
  return !warning||warning.club!==world.mine||id!=='financial-warning-'+world.mine+'-'+world.season+'-'+warning.day;
 }
 if(/^season-\d+$/.test(id)&&Number.isInteger(world?.season)&&Number(id.slice(7))<world.season-1)return true;
 return false;
}
function importantClubMail(m){
 if(m.deleted||m.withdrawn||routineClubMail(m)||obsoleteClubMail(m)||dedicatedMail(m))return false;
 const id=String(m.id||'').toLowerCase();
 return /^admin-account-|^season-\d|^job-|^employment-|^contract-ready-|^contract-review-|^employee-proposal-|^board-|^staff-request-|^promotion-|^assigned-task-|^sport-goal-|^graduate-|^friendly-|^tournament-invite-|^injury-|^ban-|^bankruptcy-|^financial-warning-|^unpaid-|^leave-/.test(id)
  || m.priority==='high';
}
function clubMailbox(mail){
 const visible=mail.filter(m=>!m.deleted);
 if(!world?.mine)return {unread:visible.filter(m=>!m.read),read:visible.filter(m=>m.read)};
 return {unread:visible.filter(m=>!m.read&&importantClubMail(m)),
  read:visible.filter(m=>m.read||(!importantClubMail(m)&&(!dedicatedMail(m)||routineClubMail(m)||obsoleteClubMail(m)||m.withdrawn))).map(m=>m.read?m:{...m,read:true})};
}
function sectionNotifications(key){
 const mail=world.manager?.mail||[],active=new Map();
 for(const m of mail){
  if(mailSection(m)!==key||routineClubMail(m)||obsoleteClubMail(m))continue;
  if(!dedicatedMail(m)&&!importantClubMail(m))continue;
  if(m.withdrawn||m.read||m.deleted)continue;
  const id=String(m.id||''),contract=id.match(/^(contract-(?:ready|start|signed|review)|employee-proposal)-([a-f0-9]{24})$/);
  active.set(contract?.[2]||id,m);
 }
 return [...active.values()];
}
function sectionUnread(keys){return keys.reduce((n,key)=>n+sectionNotifications(key).length,0);}
function sectionBadge(root,keys){
 root.classList.add('kf-notice-target');
 const n=sectionUnread(keys.filter(key=>key==='scouts'||key==='transfers'));
 if(!n)return;
 const badge=node('span','kf-section-unread',n>99?'99+':String(n));
 badge.setAttribute('aria-label',n+' непрочитанных');
 root.append(badge);
}
function headerMenuGroup(key,profile=false){
 const details=node('details','restored-nav-group'+(profile?' restored-profile':''));
 const summary=node('summary'),menu=node('div','restored-nav-menu');
 details.dataset.headerMenu=key;
 details.setAttribute('name','kf-club-header-menu');
 menu.addEventListener('click',event=>{if(event.target.closest('button'))details.open=false;},true);
 details.append(summary,menu);
 return {details,summary,menu};
}
function headerMenuLabel(b,label){
 b.replaceChildren(node('span','restored-nav-label',label));
 b.title=label;
 return b;
}
function updateClubHeader(){
 const root=$('restored-club-header');
 if(!root)return;
 const owned=authenticated&&!!world.mine&&!embedded&&!entryPage;
 document.body.classList.toggle('restored-club-session',owned);
 document.body.classList.toggle('restored-dashboard',owned&&['home','academy'].includes(tab));
 document.body.classList.toggle('restored-workspace',owned&&!!WORK_TITLES[tab]);
 root.hidden=!owned;
 if(!owned)return;

 const previous=root.dataset.headerTab===tab?root.querySelector('details[open]'):null;
 const focused=previous?[...previous.querySelectorAll('summary, button')].indexOf(document.activeElement):-1;
 root.dataset.headerTab=tab;
 const own=club(world.mine),identity=node('button','restored-header-club');
 identity.type='button';identity.onclick=()=>navigateClub('home',false);
 const league=clubLeagueName(own),value=dashboardRating();
 identity.title=[own.name,league].filter(Boolean).join(' · ');
 identity.setAttribute('aria-label',identity.title+' · рейтинг '+value+' · главная клуба');
 const name=node('span','restored-header-name'),rating=node('span','restored-header-rating');
 name.append(node('strong','',own.name),node('small','',league));
 rating.append(quality('strong','',value));
 identity.append(clubCrest(own),name,rating);
 const nav=node('nav','restored-header-nav');
 nav.setAttribute('aria-label','Меню клуба');
 const groups=[
  ['Клуб','shield-halved',[['Главная','home',false],['Тренировки','training'],['Персонал','staff'],['Настройки','manager']],['medical','training','staff','leadership','manager']],
  ['Турниры','trophy',[['Календарь и матчи','matches'],['Кубок KH','cup'],['Суперкубок','super']],['matches','cup','super']]
 ];
 for(const [title,icon,choices,sections] of groups){
  const links=choices.filter(([,key])=>key!=='bank'||!coachBudgetHidden());
  const {details,summary,menu}=headerMenuGroup(title);
  details.classList.toggle('header-active',links.some(([,key])=>key===tab)||(title==='Клуб'&&['squad','youth'].includes(tab)));
  summary.setAttribute("aria-label",title);summary.title=title;summary.append(tileIcon(icon),node('span','',title),node('small','','⌄'));
  sectionBadge(summary,title==='Турниры'?[...sections,...(world.extraTournaments||[]).filter(t=>t.status!=='finished').map(t=>'extra:'+t.id)]:sections);
  for(const [label,key,youth] of links){
   const b=headerMenuLabel(dashboardAction(label,key,youth??null),label);
   if(sections.includes(key))sectionBadge(b,[key]);
   menu.append(b);
  }
  if(title==='Турниры'){
   for(const t of (world.extraTournaments||[]).filter(t=>t.status!=='finished')){
    const b=headerMenuLabel(button(t.name,()=>{selectedTournament=t.id;navigateClub('extra');},true),t.name);sectionBadge(b,['extra:'+t.id]);menu.append(b);
   }
  }
  nav.append(details);
 }
 const business=dashboardAction('Бизнес','stadium'),businessActive=['stadium','hotel','bank','finance'].includes(tab);
 business.setAttribute('aria-label','Бизнес');business.title='Бизнес';business.prepend(tileIcon('landmark'));
 business.classList.toggle('header-active',businessActive);business.setAttribute('aria-current',businessActive?'page':'false');
 sectionBadge(business,['stadium','hotel','bank','finance']);nav.append(business);
 for(const [title,key,icon] of [['Трансферы','transfers','compass'],['Скауты','scouts','globe'],['Магазин','shop','gem']]){
  const b=dashboardAction(title,key);
  b.setAttribute("aria-label",title);b.title=title;b.prepend(tileIcon(icon));
  b.classList.toggle('header-active',tab===key||(key==='transfers'&&tab==='players'));
  b.setAttribute('aria-current',tab===key?'page':'false');
  sectionBadge(b,[key]);
  nav.append(b);
 }
 const tools=node('div','restored-header-tools'),date=clubHeaderCalendar();sectionBadge(date,['matches']);
 const wallet=dashboardAction(clubMoneyText(),coachBudgetHidden()?'manager':'shop');
 wallet.title=clubMoneyLabel();wallet.setAttribute('aria-label',clubMoneyLabel()+' · '+clubMoneyText());
 wallet.classList.add('restored-header-wallet');
 if(coachBudgetHidden()){
  const bill=tileIcon('gem');bill.setAttribute('aria-hidden','true');
  wallet.replaceChildren(bill,node('span','header-salary-label','Зарплата'),node('strong','',clubMoneyText()));
 }else wallet.prepend(node('span','coin-mark'));
 const {details:profile,summary,menu}=headerMenuGroup('profile',true);
 const p=staffRosterOwnProfile();
 summary.setAttribute('aria-label','Профиль и настройки');
 summary.append(managerPortrait(own),node('span','restored-profile-name',own.managerInitials||p?.name||(world.store?.president?'Президент':'Менеджер')),node('small','','⌄'));

 const inbox=headerMenuLabel(dashboardAction('Важные сообщения','inbox'),'Важные сообщения');
 inbox.classList.add('kf-notice-target');
 const important=clubMailbox(world.manager?.mail||[]).unread.length;
 if(important){const n=node('span','kf-section-unread',important>99?'99+':String(important));n.setAttribute('aria-label',important+' важных непрочитанных');inbox.append(n);const pBadge=n.cloneNode(true);summary.classList.add('kf-notice-target');summary.append(pBadge);}
 const install=headerMenuLabel(button('Установить игру',()=>{},true),'Установить игру');
 install.setAttribute('data-kf-install','');
 menu.append(
  headerMenuLabel(dashboardAction('Профиль и контракт','manager'),'Профиль и контракт'),
  inbox,
  headerMenuLabel(dashboardAction('Архив уведомлений','inbox-history'),'Архив уведомлений'),
  install,
  button('Выйти',async()=>{try{await accountAction('logout',{csrf});location.replace('/');}catch(e){gameError(e.message);}},true)
 );
 tools.append(date,wallet,profile);
 root.replaceChildren(identity,nav,tools);
 if(previous){
  const current=[...root.querySelectorAll('details')].find(item=>item.dataset.headerMenu===previous.dataset.headerMenu);
  if(current){
   current.open=true;
   if(focused>=0)current.querySelectorAll('summary, button')[focused]?.focus({preventScroll:true});
  }
 }
 staffRosterRequestOurProfile();
}
function guestHomeDestination(entry){
 if(entry==='login')return entryUrl('manager','login','login');
 if(['register','market','create'].includes(entry))return entryUrl('manager','market','register');
 return '/';
}
function homePanel(){if(!authenticated){location.replace(guestHomeDestination(params.get('entry')));return;}if(!world.mine){managerPanel();return;}if(world.development&&!embedded){restoredClubHome();return;}const own=club(world.mine),p=world.manager,row=node('div','shared-job');row.append(badge(own),node('strong','',clubMoneyText()+' · '+clubMoneyLabel().toLowerCase()),node('span','muted small','Уровень клуба '+(own.clubLevel||1)+' · менеджер '+world.managerLevel));content.append(row);const shortcuts=node('div','shared-home-actions colorful-home-actions');for(const [label,key,icon,desc] of [['Состав','squad','shield-halved','Игроки и тактика'],['Молодёжка U19','youth','seedling','Развитие талантов'],['Медцентр','medical','bolt','Восстановление'],['Трансферы','transfers','compass','Усиление команды'],['Календарь','matches','futbol','Расписание матчей'],['Менеджер','manager','chess-knight','Контракт и сообщения'],['Доп. турниры','extra','trophy','Кубки и призовые'],['Магазин','shop','gem','Товары и KC']]){const b=node('button','colorful-home-action');b.type='button';b.dataset.action=key;b.append(tileIcon(icon),node('strong','',label),node('small','',desc));b.onclick=()=>{tab=key;render();};shortcuts.append(b);}content.append(shortcuts);if(p?.contract)content.append(node('p','muted small','Задача сезона: топ-'+p.contract.target+' · зарплата '+p.contract.salary+' ед. за тур'));table();}

const fmt=t=>new Date(t*1000).toLocaleString('ru-RU',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'});
async function api(action,query={},data=null){
 const q=new URLSearchParams({action,...query});
 if(action==='state'&&needsCareerSession())q.set('memberView','1');
 const options=data?{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({...data,csrf})}:{};
 const {ok,data:j}=await onlineJson('/api/world.php?'+q,options);
 if(!ok||!j.ok){const error=Error(j.error||'Ошибка сервера');error.counterOffer=j.counterOffer;error.code=j.code;error.state=j;throw error;}
 return j;
}
const CREST_SHAPES=[['shield','Щит','M9 17 Q72 3 135 17 L132 77 Q126 116 72 140 Q18 116 12 77Z'],['round','Круг','M72 5 A67 67 0 1 1 71.99 5Z'],['diamond','Ромб','M72 4 L140 72 72 140 4 72Z'],['hex','Грань','M72 4 L132 37 132 106 72 140 12 106 12 37Z'],['classic','Классика','M10 8 Q72 22 134 8 L132 85 Q120 119 72 140 Q24 119 12 85Z'],['oval','Овал','M72 4 A58 68 0 1 1 71.99 4Z'],['square','Квадрат','M24 8 H120 Q136 8 136 24 V120 Q136 136 120 136 H24 Q8 136 8 120 V24 Q8 8 24 8Z'],['pennant','Вымпел','M9 8 H135 L122 93 72 140 22 93Z'],['diamond-dynamo','Ромб Динамо','M72 5 L117 72 L72 139 L27 72Z'],['diamond-spartak','Ромб Спартак','M72 33 L140 72 L72 111 L4 72Z']];
const CREST_PATTERNS=[['plain','Сплошной'],['stripe','Полосы'],['diagonal','Диагональ'],['split','Половины'],['hoops','Горизонталь'],['quarters','Четверти'],['chevron','Шеврон'],['center','Центр'],['check','Шахматы'],['sash','Лента'],['border','Кант'],['rays','Лучи']];
const CREST_SYMBOLS=[['futbol','Мяч'],['mountain','Горы'],['dragon','Дракон'],['crown','Корона'],['bolt','Молния'],['fire','Огонь'],['star','Звезда'],['horse-head','Конь'],['anchor','Якорь'],['tree','Дерево'],['tower-observation','Башня'],['horse','Лошадь'],['cat','Кот'],['dog','Пёс'],['crow','Ворон'],['dove','Голубь'],['fish','Рыба'],['frog','Лягушка'],['hippo','Бегемот'],['otter','Выдра'],['spider','Паук'],['paw','Лапа'],['feather','Перо'],['chess-rook','Крепость'],['chess-knight','Рыцарь'],['archway','Арка'],['landmark','Храм'],['shield-halved','Щит'],['leaf','Лист'],['seedling','Росток'],['clover','Клевер'],['sun','Солнце'],['moon','Луна'],['snowflake','Снежинка'],['compass','Компас'],['gem','Алмаз'],['bullseye','Мишень'],['trophy','Кубок'],['water','Волны'],["car","Автомобиль"],["motorcycle","Мотоцикл"],["truck","Грузовик"],["bus","Автобус"],["car-side","Спорткар"],["bicycle","Велосипед"],["train","Поезд"],["plane","Самолёт"],["helicopter","Вертолёт"],["ship","Корабль"],["rocket","Ракета"],["tractor","Трактор"],["building","Здание"],["city","Город"],["bridge","Мост"],["church","Храм"],["mosque","Мечеть"],["monument","Монумент"],["tower-broadcast","Радиобашня"],["kiwi-bird","Птица киви"],["shrimp","Креветка"],["worm","Червь"],["basketball","Баскетбол"],["medal","Медаль"],["flag","Флаг"],["volleyball","Волейбол"],["baseball","Бейсбол"],["dumbbell","Гантель"],["person-running","Бег"],["snowman","Снеговик"],["cloud","Облако"],["umbrella","Зонт"],["wind","Ветер"],["volcano","Вулкан"],["globe","Глобус"],["yin-yang","Инь-ян"],["crosshairs","Прицел"],["lightbulb","Лампа"],["hourglass-half","Песочные часы"],["key","Ключ"],["hand-fist","Кулак"],["infinity","Бесконечность"],["heart","Сердце"],["skull","Череп"],['letters','Буквенная эмблема'],["shirt","Форма"],["football-pitch","Поле"],["football-goal","Ворота"],["football-boot","Бутса"],["football-whistle","Свисток"],["football-corner","Угловой флаг"],["football-cards","Карточки"],["football-glove","Перчатка"]];
const CREST_SYMBOL_GROUPS=[["animals","Животные","paw",["dragon","horse-head","horse","cat","dog","crow","dove","fish","frog","hippo","otter","spider","paw","feather","kiwi-bird","shrimp","worm"]],["letters","Буквы",null,["letters"]],["buildings","Здания","landmark",["tower-observation","chess-rook","archway","landmark","building","city","bridge","church","mosque","monument","tower-broadcast"]],["vehicles","Авто и транспорт","car",["car","car-side","motorcycle","truck","bus","bicycle","train","plane","helicopter","ship","rocket","tractor"]],["nature","Природа","mountain",["mountain","tree","leaf","seedling","clover","sun","moon","snowflake","water","fire","snowman","cloud","umbrella","wind","volcano","globe"]],["sport","Футбол","futbol",["futbol","trophy","medal","shirt","football-pitch","football-goal","football-boot","football-whistle","football-corner","football-cards","football-glove"]],["signs","Знаки","star",["crown","bolt","star","anchor","chess-knight","shield-halved","compass","gem","yin-yang","crosshairs","lightbulb","hourglass-half","key","hand-fist","infinity","heart","skull"]]];
const CREST_LETTER_FONTS=[["classic","Russo One"],["sport","Oswald"],["serif","Yeseva One"],["slab","Roboto Slab"],["mono","Rubik Mono One"],["italic","Exo 2"],["script","Lobster"],["wide","Unbounded"]];
const CREST_CENTER={shield:65,classic:65,pennant:61,round:72,oval:72,diamond:72,hex:72,square:72,'diamond-dynamo':72,'diamond-spartak':72};
// The original eight shapes remain the deterministic fallback for old clubs.
const CREST_TEXT_SCALE={diamond:.87,'diamond-dynamo':.68,'diamond-spartak':.71};
function crestLetterText(v){return typeof v==='string'?v.toUpperCase().replace(/[^A-ZА-ЯЁ0-9]/g,'').slice(0,4):'';}
function crestInitials(c){return crestLetterText(String(c?.name||'ФК').trim().split(/[\s-]+/).map(v=>v[0]||'').join(''))||'ФК';}
const CREST_PALETTE=['#174f91','#1b7b59','#bd303e','#643ba0','#dc861e','#0d1725','#e8eef4','#2a90a8','#ad577a','#536879','#a6db62','#f7cc56','#a74d30','#4666c8','#f7f0d7','#923c50'];
const crestColor=(v,fallback)=>/^#[0-9a-f]{6}$/i.test(v||'')?v:fallback;
const crestHash=s=>Array.from(String(s||'')).reduce((h,c)=>(Math.imul(h,31)+c.codePointAt(0))>>>0,2166136261);
function crestConfig(c){const h=crestHash(c?.name||c?.id),d=c?.crest||{},primary=crestColor(d.primary,crestColor(c?.color,CREST_PALETTE[h%CREST_PALETTE.length]));return {primary,secondary:crestColor(d.secondary,CREST_PALETTE[(h+5)%CREST_PALETTE.length]===primary?'#f7cc56':CREST_PALETTE[(h+5)%CREST_PALETTE.length]),ink:crestColor(d.ink,'#f7f0d7'),border:crestColor(d.border,'#e8eef4'),shape:CREST_SHAPES.some(a=>a[0]===d.shape)?d.shape:CREST_SHAPES[h%8][0],pattern:CREST_PATTERNS.some(a=>a[0]===d.pattern)?d.pattern:CREST_PATTERNS[1+h%(CREST_PATTERNS.length-1)][0],symbol:CREST_SYMBOLS.some(a=>a[0]===d.symbol)?d.symbol:CREST_SYMBOLS[h%39][0],letterText:crestLetterText(d.letterText),letterFont:CREST_LETTER_FONTS.some(a=>a[0]===d.letterFont)?d.letterFont:'classic'};}
let crestSerial=0;
function svgEl(tag,attrs={}){const e=document.createElementNS('http://www.w3.org/2000/svg',tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,String(v));return e;}
function crestArtwork(c,mini=false){const d=crestConfig(c),outer=node('span','kf-generated-crest'+(mini?' mini':'')),svg=svgEl('svg',{viewBox:'0 0 144 144','aria-hidden':'true'}),clipId='kf-crest-'+(++crestSerial),shape=CREST_SHAPES.find(x=>x[0]===d.shape)[2],defs=svgEl('defs'),clip=svgEl('clipPath',{id:clipId});clip.append(svgEl('path',{d:shape}));defs.append(clip);svg.append(defs);const g=svgEl('g',{'clip-path':'url(#'+clipId+')'});g.append(svgEl('rect',{width:144,height:144,fill:d.primary}));const rect=(x,y,w,h)=>g.append(svgEl('rect',{x,y,width:w,height:h,fill:d.secondary})),path=p=>g.append(svgEl('path',{d:p,fill:d.secondary}));if(d.pattern==='stripe')for(let x=0;x<144;x+=48)rect(x,0,24,144);if(d.pattern==='hoops')for(let y=0;y<144;y+=48)rect(0,y,144,24);if(d.pattern==='split')rect(72,0,72,144);if(d.pattern==='diagonal')path('M-45 40 L40 -45 190 105 105 190Z');if(d.pattern==='quarters'){rect(0,0,72,72);rect(72,72,72,72);}if(d.pattern==='chevron')path('M0 50 L72 93 144 50 V83 L72 126 0 83Z');if(d.pattern==='center')rect(46,0,52,144);if(d.pattern==='check')for(let y=0;y<4;y++)for(let x=0;x<4;x++)if((x+y)%2===0)rect(x*36,y*36,36,36);if(d.pattern==='sash')path('M-20 18 L18 -20 164 126 126 164Z');if(d.pattern==='border')g.append(svgEl('path',{d:shape,fill:'none',stroke:d.secondary,'stroke-width':24}));if(d.pattern==='rays')for(let i=0;i<8;i++){const a=i*Math.PI/4,b=a+.28;path('M72 72 L'+(72+150*Math.cos(a))+' '+(72+150*Math.sin(a))+' L'+(72+150*Math.cos(b))+' '+(72+150*Math.sin(b))+'Z');}g.append(svgEl('path',{d:'M0 0 H144 V43 Q72 12 0 43Z',fill:'#ffffff','fill-opacity':.09}));svg.append(g,svgEl('path',{d:shape,fill:'none',stroke:d.border,'stroke-width':4,'stroke-linejoin':'round'}));outer.append(svg);const cy=CREST_CENTER[d.shape]||72;outer.style.setProperty('--crest-center',(cy/144*100)+'%');outer.dataset.shape=d.shape;if(d.symbol==='letters'){const value=d.letterText||crestInitials(c),size=value.length===1?62:value.length===2?46:value.length===3?33:25;const letters=svgEl('text',{x:72,y:cy,'text-anchor':'middle','dominant-baseline':'central',fill:d.ink,class:'kf-crest-letter-svg','data-font':d.letterFont,'data-length':value.length,'font-size':size*(CREST_TEXT_SCALE[d.shape]||1),'paint-order':'stroke fill'});letters.textContent=value;svg.append(letters);}else{const mark=node('span','kf-crest-mark');mark.style.setProperty('--crest-icon','url(/assets/icons/'+d.symbol+'.svg)');mark.style.color=d.ink;outer.append(mark);}return outer;}
function clubCrest(c){const crest=node('span','online-crest kf-club-crest');const fallback=()=>crest.replaceChildren(crestArtwork(c));if(c?.logo){const img=node('img','online-crest-img');img.src=c.logo;img.alt='Эмблема '+c.name;img.decoding='async';img.onerror=fallback;crest.append(img);}else fallback();return crest;}
const club=id=>world?.clubs.find(c=>c.id===id)||world?.retiredClubs?.find(c=>c.id===id);
const clubLeague=c=>c?.customLeagueId?(world?.extraTournaments||[]).find(t=>t.id===c.customLeagueId):null;
const clubLeagueName=c=>clubLeague(c)?.name||labels[c?.level]||'';
const badge=c=>{const span=node('span','online-club');span.append(clubCrest(c),node('span','online-club-name',c?.name||'—'));if(c?.managed)span.append(node('small','online-human',c.bankOwned?'Банк':c.managerInitials||'Игрок'));return span;};
// Independent native dialog used instead of blocking browser alerts; text is always rendered as text.
let gameNoticeQueue=Promise.resolve();
function showGameNotice(message,options={}){
 const open=()=>new Promise(resolve=>{
  const kind=['info','warning','error','success','confirm'].includes(options.kind)?options.kind:'info',confirming=kind==='confirm';
  const d=node('dialog','kf-notice-dialog');d.dataset.kind=kind;d.setAttribute('aria-labelledby','kf-notice-title');d.setAttribute('aria-describedby','kf-notice-message');
  const head=node('header','kf-notice-head'),mark=node('span','kf-notice-icon',({info:'i',warning:'!',error:'!',success:'✓',confirm:'?'})[kind]),copy=node('div','kf-notice-heading'),title=node('h2','',options.title||({info:'Уведомление',warning:'Внимание',error:'Не удалось выполнить действие',success:'Успешно',confirm:'Подтверждение'})[kind]);title.id='kf-notice-title';mark.setAttribute('aria-hidden','true');
  copy.append(node('small','','KHAIB FOOTBALL'),title);const close=button('×',()=>finish(false),true);close.setAttribute('aria-label','Закрыть уведомление');head.append(mark,copy,close);
  const body=node('p','kf-notice-message',String(message??''));body.id='kf-notice-message';
  if(options.choice)body.append(options.choice);
  const actions=node('footer','kf-notice-actions');let result=false,closed=false;
  function finish(value){if(closed)return;closed=true;result=value;d.close();}
  const done=button(confirming?(options.confirmLabel||'Подтвердить'):'Закрыть',()=>finish(true));if(confirming)actions.append(button('Отмена',()=>finish(false),true));actions.append(done);
  d.append(head,body,actions);d.addEventListener('cancel',e=>{e.preventDefault();finish(false);});d.addEventListener('close',()=>{d.remove();resolve(result);},{once:true});document.body.append(d);
  try{d.showModal();(confirming?actions.firstElementChild:done)?.focus({preventScroll:true});}catch(e){d.remove();resolve(false);}
 });
 const pending=gameNoticeQueue.then(open,open);gameNoticeQueue=pending.catch(()=>false);return pending;
}
function gameError(message){const s=String(message||'Попробуйте ещё раз.');return showGameNotice(s,{kind:/доступ|только|приобретает|недостаточно|нельзя|запрещ|не может/i.test(s)?'warning':'error',title:/доступ|только|приобретает|запрещ/i.test(s)?'Ограничение доступа':undefined});}
function button(label,fn,secondary=false){const b=node('button','button compact'+(secondary?' secondary':''),label);b.type='button';b.onclick=fn;if(/^(?:×|Закрыть(?:\s*×)?|На главную ×)$/.test(label)){b.classList.add('window-close-danger');if(label==='×')b.setAttribute('aria-label','Закрыть окно');}return b;}
function score(m){if(m.live)return m.live.hg+' : '+m.live.ag;return m.hg===null?'— : —':m.hg+' : '+m.ag+(m.penalties?' ('+m.penalties.join(':')+' пен.)':'');}
function match(m){const r=node('div','online-match'+(m.home===world.mine||m.away===world.mine?' online-own':'')),a=club(m.home),b=club(m.away);r.append(badge(a),node('strong','online-score',score(m)),badge(b));if(m.aggregate)r.append(node('small','online-match-note','Сумма '+m.aggregate.join(':')+(m.aggregatePenalties?' · пен. '+m.aggregatePenalties.join(':'):'')+' · Проходит '+club(m.qualified)?.name));
 if(m.report?.bestPlayer)r.append(node('small','online-match-note kf-best-player',bestPlayerText(m.report.bestPlayer)));if(m.hg===null&&m.humans?.length)r.append(node('small','online-match-note','Готовы '+(m.ready?.length||0)+' / '+m.humans.length));return r;}
function selectLevel(root){const nav=node('div','online-levels');for(const l of Object.keys(labels).map(Number).sort((a,b)=>b-a)){const b=button(labels[l],()=>{level=l;selected='';roster=null;render();},level!==l);b.setAttribute('aria-pressed',String(level===l));nav.append(b);}root.append(nav);}
function matchReadyControl(e,m){const root=node('div','match-ready-card'),timer=node('strong','match-ready-timer'),ready=m.ready?.includes(world.mine),b=button(ready?'Ожидаем соперника':'Играть',()=>launchFixture(e,!!e.youth,'normal'));timer.dataset.kickoffAt=m.readyDeadline;root.append(node('small','','ГОТОВНОСТЬ К МАТЧУ'),timer,b);b.classList.add('match-play-button');b.disabled=!!ready||!canManageMatch(m,!!e.youth)||world.calendar?.status!=='running'||world.calendar?.pausePending;root.append(node('small','muted','Автоматический старт по окончании ожидания.'));updateKickoffCountdown();return root;}
function updateKickoffCountdown(){
 for(const t of document.querySelectorAll('[data-kickoff-at]')){
  const seconds=Math.max(0,Math.ceil(Number(t.dataset.kickoffAt)-Date.now()/1000-serverOffset));
  t.textContent=String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0');
  if(seconds===0&&t.classList.contains('kf-fixture-countdown')){
   for(const action of t.closest('.kf-fixture-actions').querySelectorAll('[data-fixture-action=play],[data-fixture-action=quick]'))action.disabled=true;
   t.parentElement.textContent='Матч запускается.';
  }
 }
}
let matchDraft=null,matchDraggingUntil=0,matchSidePage=0,matchBenchPage=0,matchBenchEvent=null;
const liveStyles={balanced:'Сбалансированная',attack:'Атакующая',defense:'Оборонительная'};
function canManageMatch(m,youth=false){
 if(youth)return !!world.development?.manageYouth&&!!m.humans?.includes(world.mine);
 return !!m.humans?.includes(world.mine)&&
  (!world.store?.employment?.staff?.coach||careerRole()==='coach')&&world.store?.employment?.job?.role!=='manager';
}
function matchController(e,m){
 return !!e&&!!m.live&&(e.academy?world.academy.control&&m.humans.includes(world.mine):canManageMatch(m,!!e.youth));
}
function canAdjustMatch(e,m){
 return matchController(e,m)&&(m.live.pause?m.live.pause.club===world.mine:m.live.phase==='half');
}
function matchDraftFor(e,m){
 if(!canAdjustMatch(e,m))return null;
 const live=m.live,key=[e.id,world.mine,live.pause?.at??'half',live.lineups[world.mine].join(',')].join('|');
 if(matchDraft?.key!==key)matchDraft={key,line:[...live.lineups[world.mine]],style:live.myStyle||style,chosen:'',page:0};
 return matchDraft;
}
function playerMatchToken(p,kit){
 const token=paintKit(node('span','match-shirt'),kit);
 token.append(node('b','',p?.number??''));
 return token;
}
function matchLabel(p,id,data,minute,bench=false){
 const started=(data.initial?.[id]||data.lineups?.[id]||[]).includes(p?.id),playing=data.lineups?.[id]?.includes(p?.id);
 const sub=data.substitutions?.[id];let from=started?0:90,to=minute;
 for(const move of sub?.moves||[sub||{}]){
  if(move.in?.includes(p?.id))from=move.minute??45;
  if(move.out?.includes(p?.id))to=Math.min(to,move.minute??45);
 }
 for(const x of [...(data.injuries||[]),...(data.cards||[]).filter(c=>c.color==='red')]){
  if(x.playerId===p?.id)to=Math.min(to,x.minute);
 }
 const played=Math.max(0,to-from);
 const tired=Math.min(100,(p?.fatigue||0)+Math.round((p?.load||0)*played/90));
 const name=node('span',bench?'bench-name':'match-player-name'),role=p?playerRole(p):'';
 name.dataset.fatigue=tired>=60?'high':tired>=30?'moderate':'fresh';
 name.append(node('i','match-position',role),node('span','match-surname',bench?p?.name:p?.name?.split(' ').at(-1)||''));
 name.title=(p?.name||'')+' · '+role+' · Усталость '+tired+'%';
 return name;
}
function matchCommentary(m,data,minute,live){
 const home=club(m.home).name,away=club(m.away).name,lines=[];
 const add=(at,color,title,text)=>{if(at<=minute)lines.push({minute:at,color,title,text});};
 if(!live&&m.hg==null)return lines;
 add(0,'whistle','Стартовый свисток',home+' и '+away+' начинают встречу!');
 let h=0,a=0;
 const events=[...(data.goals||[]).map(g=>({...g,color:'goal'})),...(data.cards||[]),...(data.warnings||[]).map(g=>({...g,color:'warning'}))].sort((x,y)=>x.minute-y.minute);
 for(const s of data.shots||[]){
  if(s.outcome==='goal')continue;
  const team=s.side==='home'?home:away,save=s.outcome==='save';
  add(s.minute,'analysis',(save?'Сейв':'Удар мимо')+' · '+team,s.player+(save?' бьёт в створ. Вратарь выручает!':' не попадает в створ.'));
 }
 for(const x of data.injuries||[])add(x.minute,'warning','Травма · '+(x.club===m.home?home:away),x.player+' покидает поле из-за травмы.');
 if(data.stats&&minute){
  const {home:h,away:a}=data.stats;
  add(minute,'analysis','Статистика · '+h.possession+'% владения у хозяев',
   'Удары '+h.shots+' ∶ '+a.shots+' · В створ '+h.onTarget+' ∶ '+a.onTarget+' · Сейвы '+h.saves+' ∶ '+a.saves);
 }
 for(const g of events){
  if(g.minute>minute)continue;
  if(g.color==='yellow'&&events.some(c=>c.secondYellow&&c.playerId===g.playerId&&c.minute===g.minute))continue;
  const local=g.side?g.side==='home':g.club===m.home,team=local?home:away;
  if(g.color==='goal'){
   if(local)h++;else a++;
   const what=h===a?'сравнивает счёт!':h+a===1?'открывает счёт!':Math.abs(h-a)===1&&((h>a)===local)?'выводит команду вперёд!':(h>a)===local?'увеличивает отрыв!':'сокращает отставание!';
   add(g.minute,'goal','Гол!  '+h+' ∶ '+a+' · '+team,g.player+' '+what);
  }else if(g.color==='warning')add(g.minute,'warning','Устное предупреждение · '+team,g.player+' нарушает правила. Судья ограничился разговором, без карточки.');
  else if(g.color==='red')add(g.minute,'red',(g.secondYellow?'Вторая жёлтая · ':'Удаление · ')+team,g.player+' покидает поле. Команда в меньшинстве.');
  else add(g.minute,'yellow','Жёлтая карточка · '+team,'Судья предупреждает игрока. '+g.player+' теперь должен быть осторожнее.');
 }
 if(minute>=15&&!(data.goals||[]).some(g=>g.minute<=15))add(15,'analysis','Четверть часа позади','Пока 0 ∶ 0. Кому удастся забить первым?');
 if(minute>=45)add(45,'whistle','Перерыв','Первый тайм окончен. У тренеров есть время на замены.');
 if(minute>45||live?.phase==='second'){
  add(45,'whistle','Второй тайм','Матч продолжается. Команды снова на поле.');
 }
 for(const [id,s] of Object.entries(data.substitutions||{})){
  const names=ids=>ids.map(pid=>data.players?.[id]?.[pid]?.name).filter(Boolean).join(', ');
  for(const move of s.moves||[s])if(move.in?.length&&(move.minute??45)<=minute)add(move.minute??45,'sub','Замена · '+club(id)?.name,'На поле — '+names(move.in)+'. Уходят — '+names(move.out||[])+'.');
 }
 if(minute>=75){
  const first=(data.goals||[]).filter(g=>g.minute<=75),diff=first.reduce((n,g)=>n+(g.side==='home'||g.club===m.home?1:-1),0);
  add(75,'analysis','Последние 15 минут',diff?'Впереди «'+(diff>0?home:away)+'». Удержат ли преимущество?':'Счёт равный. Один точный удар может решить исход матча.');
 }
 if(!live&&m.hg!=null)add(90,'whistle','Финальный свисток',home+' '+score(m)+' '+away+'.');
 if(!live&&data.bestPlayer)add(90,'award','Игрок матча · '+data.bestPlayer.name,bestPlayerText(data.bestPlayer).split(' · ').slice(2).join(' · '));
 return lines.reverse().sort((x,y)=>y.minute-x.minute);
}
function sharedLiveBoard(m,e=null){
 const board=node('section','shared-live-board kf-match-stadium kf-broadcast-v2'),scoreboard=node('div','shared-live-score'),mid=node('div','shared-live-middle');
 const live=m.live,data=live||m.report||{},minute=live?.minute??(m.hg===null?0:90),footer=node('div','kf-broadcast-footer');
 const phase=live?.pause?'Пауза':live?({half:'Перерыв',second:'Второй тайм',first:'Первый тайм'})[live.phase]:m.hg===null?'До матча':'Матч завершён';
 for(const [i,id] of [m.home,m.away].entries()){
  if(i)scoreboard.append(mid);
  const c=club(id),team=node('div','shared-live-team'),identity=node('div','kf-broadcast-team-name');team.dataset.side=i?'away':'home';identity.append(node('small','',i?'ГОСТИ':'ХОЗЯЕВА'),node('strong','',c.name));team.append(clubCrest(c),identity);const rating=data.strength?.[id]?.overall;if(rating!=null&&Number.isFinite(Number(rating))){const stat=node('span','kf-broadcast-rating');stat.append(node('strong','',Math.round(rating)),node('small','','СИЛА'));team.append(stat);}scoreboard.append(team);
 }
 mid.append(node('small','kf-broadcast-phase',phase),node('strong','kf-broadcast-score-value',score(m)),node('span','kf-broadcast-minute',minute+'′'));board.append(scoreboard);
 const track=node('div','shared-live-progress'),fill=node('i');fill.style.width=Math.max(0,Math.min(100,minute/90*100))+'%';track.append(fill);track.setAttribute('role','progressbar');track.setAttribute('aria-label','Время матча');track.setAttribute('aria-valuemin','0');track.setAttribute('aria-valuemax','90');track.setAttribute('aria-valuenow',String(Math.max(0,Math.min(90,minute))));board.append(track);
 const arena=node('div','match-arena'),field=node('div','match-field'),pitch=node('div','shared-live-pitch kf-animated-pitch'),ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg');
 svg.setAttribute('viewBox','0 0 600 340');svg.setAttribute('preserveAspectRatio','none');svg.setAttribute('aria-hidden','true');
 svg.innerHTML='<g fill="none" stroke="#e0f3db" stroke-width="1.5" opacity=".8"><rect x="16" y="12" width="568" height="316"/><path d="M300 12V328 M16 90H100V250H16 M584 90H500V250H584 M16 130H45V210H16 M584 130H555V210H584 M16 148H5V192H16 M584 148H595V192H584 M100 135a42 42 0 0 1 0 70 M500 135a42 42 0 0 0 0 70"/><circle cx="300" cy="170" r="44"/><circle cx="300" cy="170" r="2" fill="#e0f3db"/><circle cx="75" cy="170" r="2" fill="#e0f3db"/><circle cx="525" cy="170" r="2" fill="#e0f3db"/></g>';
 pitch.append(svg);field.append(pitch);arena.append(field);board.append(arena);
 const compact=matchMedia('(max-width:760px), (max-height:500px) and (pointer:coarse)').matches;
 const draft=matchDraftFor(e,m),red=new Set((data.cards||[]).filter(c=>c.color==='red').map(c=>c.playerId)),markers=[];
 const injured=new Set((data.injuries||[]).map(x=>x.playerId));
 board.classList.toggle('match-editing',!!draft);
 const side=node('aside','match-side kf-broadcast-bench'),commentary=node('aside','match-side kf-broadcast-commentary');
 if(e){arena.prepend(commentary);arena.append(side);}
 const matchPlayer=(id,pid)=>data.players?.[id]?.[pid]||(id===world.mine?(e?.academy?world.academy.players:world.development?.[e?.youth?'youth':'main'])?.find(p=>p.id===pid):null);
 const ownId=world.mine,initial=live?.initial?.[ownId]||live?.lineups?.[ownId]||[];
 const observingBench=!!(e&&live&&ownId&&live.lineups?.[ownId]);
 if(e&&matchBenchEvent!==e.id){matchBenchEvent=e.id;matchBenchPage=0;matchSidePage=0;}
 const redraw=()=>board.replaceWith(sharedLiveBoard(m,e));
 const sub=live?.substitutions?.[ownId]||{},departed=new Set(sub.out||[]),fieldLine=live?.lineups?.[ownId]||initial;
 const subCount=line=>departed.size+fieldLine.filter(id=>!line.includes(id)).length;
 const eligible=pid=>!departed.has(pid)&&!red.has(pid)&&!injured.has(pid)&&!(data.players?.[ownId]?.[pid]?.unavailable??(world.development?.injuries?.[pid]||!e?.friendly&&world.development?.discipline?.players?.[pid]?.ban));
 if(live?.pause)board.classList.add('match-paused');
 if(observingBench)board.classList.add('kf-match-with-bench');
 if(e&&live&&!draft){
  const tools=node('div','kf-match-controls');
  if(live.pause){
   const text=node('span','kf-pause-spectator','Пауза · '+(club(live.pause.club)?.name||'')),timer=node('b','kf-pause-clock',calendarRemaining(live.pause.until));
   timer.dataset.calendarAt=live.pause.until;tools.append(text,timer);
  }else if(matchController(e,m)){
   const pause=button('Ⅱ  Пауза',async()=>{
    if(busy)return;pause.disabled=true;
    try{await act('live-pause',{event:e.id});}finally{pause.disabled=!!live.pauseUsed?.[ownId];}
   },true);
   pause.classList.add('kf-live-pause');pause.disabled=!!live.pauseUsed?.[ownId];
   pause.title='Одна пауза до 30 секунд на команду. Сделайте замены и нажмите «Продолжить».';
   if(pause.disabled)pause.textContent='Пауза использована';
   tools.append(pause);
  }
  if(tools.childElementCount){
   if(compact)board.insertBefore(tools,arena);
   else footer.append(tools);
  }
 }

 function replacePlayer(index,pid){
  if(!draft||!pid||!eligible(pid)||draft.line.includes(pid)||red.has(draft.line[index])||!data.players?.[ownId]?.[pid])return;
  const line=draft.line.slice();line[index]=pid;
  if(subCount(line)>5){gameError('За матч можно сделать до пяти замен.');return;}
  draft.line=line;draft.chosen='';draft.slot=null;redraw();
 }
 for(const [teamSide,id] of [m.home,m.away].entries()){
  const ids=draft&&id===ownId?draft.line:data.lineups?.[id]||[];
  const positions=clubTacticPositions(data.formations?.[id]||'4-4-2'),kit=clubKit(club(id),teamSide?'away':'home');
  for(const [i,pid] of ids.entries()){
   if(red.has(pid))continue;
   const p=matchPlayer(id,pid),pos=positions[i]||{x:50,y:50},editable=!!draft&&id===ownId;
   const dot=editable?button('',()=>{if(draft.chosen)replacePlayer(i,draft.chosen);else{draft.slot=draft.slot===i?null:i;redraw();}}):button('',()=>{if(p)showGameNotice(club(id).name+' · '+playerRole(p)+' · № '+(p.number??'—')+' · Рейтинг: '+(p.rating??'—')+' · '+(dot.title.split(' · ').at(-1)||''),{title:p.name});},true);
   if(injured.has(pid)){
    if(!editable)continue;
    dot.textContent='✚';dot.title='Травма · замените игрока';
   }
   dot.className='shared-live-dot kf-match-player';
   const label=matchLabel(p,id,data,minute);if(!injured.has(pid))dot.append(playerMatchToken(p,kit));dot.append(label);
   dot.title=(injured.has(pid)?'Травма · замените игрока · ':'')+label.title;dot.dataset.side=teamSide;dot.setAttribute('aria-label',dot.title);
   if(editable){
    dot.setAttribute('aria-label','Заменить '+(p?.name||'игрока в позиции'));
    dot.setAttribute('aria-pressed',String(draft.slot===i));dot.classList.toggle('match-replacement',fieldLine[i]!==pid);
    dot.ondragover=event=>{event.preventDefault();dot.classList.add('match-drop-target');};
    dot.ondragleave=()=>dot.classList.remove('match-drop-target');
    dot.ondrop=event=>{event.preventDefault();matchDraggingUntil=0;dot.classList.remove('match-drop-target');replacePlayer(i,event.dataTransfer.getData('text/plain'));};
   }
   const injury=playerInjuryBadge(p||{id:pid});if(injury)dot.append(injury);
   const x=teamSide?100-(100-pos.y)*.48:(100-pos.y)*.48;
   if(injured.has(pid)){dot.style.left=x+'%';dot.style.top=pos.x+'%';}else markers.push({dot,side:teamSide,pid,x,y:pos.x,gk:i===0,index:i});pitch.append(dot);
  }
 }
 const ball=node('span','kf-match-ball');pitch.append(ball);animateSharedMatch(board,live,data,markers,ball);
 if(observingBench){
  const line=draft?.line||fieldLine,counters=node('div','match-change-head');
  counters.append(node('h3','','Скамейка запасных'),node('strong','',subCount(line)+' / 5'));
  if(draft){
   const at=live.pause?.until??live.secondAt,clock=node('span',live.pause?'kf-pause-clock':'match-half-clock');
   clock.dataset.calendarAt=at;clock.textContent=(live.pause?'Автостарт ':'Второй тайм через ')+calendarRemaining(at);counters.append(clock);
  }
  side.append(counters);
  if(draft){
   const selected=draft.chosen?matchPlayer(ownId,draft.chosen):draft.slot!=null?matchPlayer(ownId,line[draft.slot]):null;
   const hint=selected?(draft.chosen?'На поле выйдет '+selected.name+' · выберите игрока на поле':'Заменить '+selected.name+' · выберите запасного'):'Выберите пару игроков или перетащите запасного на поле.';
   side.append(node('small','muted match-bench-hint',hint));
  }else if(matchController(e,m)&&!live.pauseUsed?.[ownId]){
   side.append(node('small','muted match-bench-hint','Замены доступны на паузе и в перерыве.'));
  }
  const reserves=Object.values(data.players?.[ownId]||{}).filter(p=>!line.includes(p.id)&&eligible(p.id));
  const kit=clubKit(club(ownId),ownId===m.home?'home':'away'),grid=node('div','match-bench');
  const roomy=!compact&&innerHeight>=880;
  const pageSize=draft?(roomy?6:4):roomy?8:!compact&&innerHeight<760?5:6;
  const pages=Math.max(1,Math.ceil(reserves.length/pageSize));matchBenchPage=Math.min(matchBenchPage,pages-1);
  grid.setAttribute('aria-label','Доступные запасные');
  for(const p of reserves.slice(matchBenchPage*pageSize,(matchBenchPage+1)*pageSize)){
   const tile=draft?button('',()=>{
    if(draft.slot!=null){replacePlayer(draft.slot,p.id);return;}
    draft.chosen=draft.chosen===p.id?'':p.id;redraw();
   },true):button('',()=>showGameNotice(club(ownId).name+' · '+playerRole(p)+' · № '+(p.number??'—')+' · Рейтинг: '+(p.rating??'—')+' · '+label.title.split(' · ').at(-1),{title:p.name}),true);
   tile.classList.add('match-bench-player');
   const label=matchLabel(p,ownId,data,minute,true);tile.append(playerMatchToken(p,kit),label,quality('b','',p.rating));
   tile.title=label.title;
   if(draft){
    tile.setAttribute('aria-pressed',String(draft.chosen===p.id));tile.draggable=true;
    tile.ondragstart=event=>{matchDraggingUntil=Date.now()+15000;event.dataTransfer.setData('text/plain',p.id);};
    tile.ondragend=()=>matchDraggingUntil=0;
   }
   grid.append(tile);
  }
  if(!reserves.length)grid.append(node('p','muted small','Нет доступных запасных.'));
  side.append(grid);
  if(pages>1){
   const pagers=node('div','match-pager'),prev=button('‹',()=>{matchBenchPage--;redraw();},true),next=button('›',()=>{matchBenchPage++;redraw();},true);
   prev.setAttribute('aria-label','Предыдущие запасные');next.setAttribute('aria-label','Следующие запасные');
   prev.disabled=matchBenchPage===0;next.disabled=matchBenchPage>=pages-1;pagers.append(prev,node('small','',(matchBenchPage+1)+' / '+pages),next);side.append(pagers);
  }
 }
 if(draft){
  const styleLabel=node('label','match-style'),select=node('select');
  styleLabel.append(node('span','','Тактика'),select);for(const [v,label] of Object.entries(liveStyles)){const option=node('option','',label);option.value=v;select.append(option);}
  select.value=draft.style;select.onchange=()=>draft.style=select.value;
  const save=button(live.halfReady?.includes(world.mine)&&!live.pause?'Ждём соперника':'▶  Продолжить',async()=>{
   save.disabled=true;
   try{if(await act(live.pause?'live-resume':'live-adjust',{event:e.id,continue:!live.pause,style:draft.style,lineup:draft.line,pauseAt:live.pause?.at}))matchDraft=null;}finally{save.disabled=!live.pause&&!!live.halfReady?.includes(world.mine);}
  });
  if(!live.pause&&live.halfReady?.includes(world.mine))save.disabled=true;
  if(live.pause){save.classList.add('kf-live-resume');save.title='Применить замены и продолжить игру';}
  const actions=node('div','match-save-actions');
  if(draft.line.some((id,i)=>id!==fieldLine[i]))actions.append(button('Сбросить замены',()=>{draft.line=[...fieldLine];draft.chosen='';draft.slot=null;redraw();},true));
  actions.append(save);side.append(styleLabel);
  if(compact)side.append(actions);
  else footer.append(actions);
 }
 if(e){
  const events=matchCommentary(m,data,minute,live);
  const head=node('div','kf-broadcast-panel-head');head.append(node('h3','broadcast-title','Комментарии к матчу'),node('small','kf-broadcast-event-count',events.length+' событий'));commentary.append(head);
  const feed=node('div','match-feed broadcast-feed'),pageSize=compact?5:innerHeight<700?4:innerHeight<850?6:8,pages=Math.max(1,Math.ceil(events.length/pageSize));
  matchSidePage=Math.min(matchSidePage,pages-1);
  for(const g of events.slice(matchSidePage*pageSize,(matchSidePage+1)*pageSize)){
   const row=node('div','match-feed-row'),copy=node('div');
   row.dataset.event=g.color;copy.append(node('strong','',g.title),node('small','muted',g.text));
   row.append(node('b','',g.minute+'′'),copy);feed.append(row);
  }
  if(!events.length)feed.append(node('p','muted small','Трансляция начнётся со стартовым свистком.'));
  commentary.append(feed);
  if(pages>1){const pager=node('div','match-pager'),prev=button('‹',()=>{matchSidePage--;redraw();},true),next=button('›',()=>{matchSidePage++;redraw();},true);prev.disabled=matchSidePage===0;next.disabled=matchSidePage===pages-1;prev.setAttribute('aria-label','Предыдущие комментарии');next.setAttribute('aria-label','Следующие комментарии');pager.append(prev,node('small','',(matchSidePage+1)+' / '+pages),next);commentary.append(pager);}
 }
 if(e&&!observingBench&&!draft){side.append(node('h3','','Скамейка запасных'),node('p','muted small','Состав запасных доступен во время матча.'));}
 const strengths=data.strength||{};
 if(strengths[m.home]&&strengths[m.away]){
  const grid=node('div','kf-match-strength');
  for(const [k,label] of [['attack','Атака'],['defense','Защита'],['control','Контроль'],['keeping','Вратарь'],['overall','Игровая сила']]){
   const a=Number(strengths[m.home][k]),b=Number(strengths[m.away][k]);if(!Number.isFinite(a)||!Number.isFinite(b))continue;const row=node('div','kf-match-strength-row'),values=node('div','kf-strength-values'),bar=node('div','kf-strength-bars'),left=node('i'),right=node('i');values.append(node('b','',Math.round(a)),node('small','',label),node('b','',Math.round(b)));left.style.width=(Math.max(0,Math.min(100,a))/2)+'%';right.style.width=(Math.max(0,Math.min(100,b))/2)+'%';bar.append(left,right);row.append(values,bar);grid.append(row);
  }
  if(grid.childElementCount)footer.prepend(grid);
 }
 if(footer.childElementCount)board.append(footer);
 return board;
}
function animateSharedMatch(board,live,data,markers,ball){
 const running=live&&live.phase!=='half',reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 const start=(live?.phase==='second'?live?.secondAt:live?.start)??(Date.now()/1000+serverOffset);
 const teams=[markers.filter(p=>p.side===0&&!p.gk),markers.filter(p=>p.side===1&&!p.gk)];
 const last=data.shots?.at(-1)||data.goals?.at(-1),boolSecond=live?.phase==='second';
 const clamp=(n,lo,hi)=>Math.max(lo,Math.min(hi,n));
 function passer(step){
  const trace=data.possession,code=trace?.charCodeAt(trace.length-1);
  const side=Number.isFinite(code)?Number(code>=71):Math.floor(step/4)%2,team=teams[side];
  return team.length?team[(step*3+Math.floor(step/4))%team.length]:{x:50,y:50,side};
 }
 function frame(){
  if(!board.isConnected)return;
  const t=running&&!reduced?Math.max(0,(live?.pause?.at??(Date.now()/1000+serverOffset))-start):0,step=Math.floor(t/1.45),time=t/1.45-step;
  const from=passer(step),to=passer(step+1),f=clamp(time*1.35,0,1);
  let bx=from.x+(to.x-from.x)*f,by=from.y+(to.y-from.y)*f+3*Math.sin(f*Math.PI);
  const goalElapsed=last?t-(last.minute-(boolSecond?45:0))*25/45:Infinity;
  const shot=running&&last&&goalElapsed>=0&&goalElapsed<1.6;
  if(!running||reduced){bx=50;by=50;}
  if(shot){const striker=markers.find(p=>p.pid===last.playerId)||from,goalX=last.side==='home'?97:3,p=clamp(goalElapsed/.85,0,1);bx=striker.x+(goalX-striker.x)*p;const endY=last.outcome==='miss'?68:last.outcome==='save'?53:50;
   by=striker.y+(endY-striker.y)*p;if(last.outcome==='save')bx+=last.side==='home'?-6*p:6*p;}
  for(const p of markers){
   const dir=p.side===0?1:-1,near=Math.abs(p.x-bx)+Math.abs(p.y-by);
   const shift=running&&!reduced?(bx-50)*.16+dir*(p.side===from.side?4:1):0;
   const movement=running&&!reduced?Math.sin(t*1.4+p.index*1.3+p.side)*2:0;
   const chase=running&&!reduced&&!p.gk&&near<23&&p.side!==from.side ? .18 : 0;
   const x=p.x+(p.gk?0:shift+movement+(bx-p.x)*chase),y=p.y+(p.gk?(by-50)*.12:movement+(by-p.y)*(chase+.09));
   p.dot.style.left=clamp(x,3,97)+'%';p.dot.style.top=clamp(y,7,93)+'%';
  }
  ball.style.left=clamp(bx,2,98)+'%';ball.style.top=clamp(by,4,96)+'%';
  if(running&&!live?.pause&&!reduced)requestAnimationFrame(frame);
 }
 requestAnimationFrame(frame);
}
function matchdayTeamCard(id,side,m=null){
 const c=club(id),humans=Array.isArray(m?.humans)?m.humans:[],ready=Array.isArray(m?.ready)?m.ready:[];
 const isHuman=m?humans.includes(id):!!(c?.managed&&!c?.bankOwned),confirmed=ready.includes(id);
 const rows=world.tables?.[c?.level]||[],rank=rows.findIndex(row=>row.id===id)+1;
 const card=node('article','matchday-team-card');card.dataset.side=side;card.dataset.status=m?(isHuman?(confirmed?'ready':'waiting'):'ai'):(isHuman?'human':'ai');
 card.append(node('small','matchday-team-side',side==='home'?'ХОЗЯЕВА':'ГОСТИ'));
 const identity=node('div','matchday-team-identity');
 identity.append(c?clubCrest(c):tileIcon('shield-halved'),node('strong','',c?.name||'—'));
 card.append(identity);
 const meta=node('div','matchday-team-meta');
 meta.append(node('span','',labels[c?.level]||'Дивизион'));
 if(rank>0)meta.append(node('span','',rank+' место'));
 card.append(meta);
 const state=node('div','matchday-team-state');
 state.append(tileIcon(isHuman?(confirmed?'shield-halved':'hourglass-half'):'futbol'),node('span','',m?(isHuman?(confirmed?'Готов к матчу':'Ожидает подтверждения'):'Соперник ИИ'):(isHuman?'Реальный менеджер':'Соперник ИИ')));
 card.append(state);return card;
}
function matchdayReadiness(e,m,y){
 const humans=[...new Set((Array.isArray(m.humans)?m.humans:[]).filter(Boolean))];
 if(world.mine&&!humans.includes(world.mine))humans.push(world.mine);
 const ready=new Set(Array.isArray(m.ready)?m.ready:[]),total=Math.max(1,humans.length);
 const readyCount=humans.filter(id=>ready.has(id)).length,meReady=ready.has(world.mine);
 const paused=world.calendar?.status!=='running'||!!world.calendar?.pausePending;
 const root=node('section','matchday-readiness'),main=node('div','matchday-readiness-main'),actions=node('aside','matchday-ready-actions');
 const heading=node('div','matchday-readiness-head'),copy=node('div');
 const statusTitle=meReady?(readyCount===total?'Все готовы — матч запускается':'Ожидаем подтверждения соперника'):'Подтверди готовность к матчу';
 copy.append(node('small','','ГОТОВНОСТЬ К МАТЧУ'),node('h2','',statusTitle));
 const clock=node('div','matchday-clock-box'),timer=node('strong','matchday-countdown',m.readyDeadline?'--:--':'Ожидание');
 clock.append(node('small','','До автоматического старта'),timer);heading.append(copy,clock);main.append(heading);
 if(m.readyDeadline)timer.dataset.kickoffAt=String(m.readyDeadline);
 const track=node('div','matchday-readiness-track'),fill=node('i');
 fill.style.width=(readyCount/total*100)+'%';track.append(fill);
 track.setAttribute('role','progressbar');track.setAttribute('aria-label','Готовность участников');
 track.setAttribute('aria-valuemin','0');track.setAttribute('aria-valuemax',String(total));track.setAttribute('aria-valuenow',String(readyCount));
 const caption=node('div','matchday-readiness-caption');
 caption.append(node('strong','', 'Готовы '+readyCount+' / '+total),node('small','muted',humans.length>1?'Оба менеджера должны подтвердить участие':'Матч против компьютерного соперника'));
 main.append(track,caption);
 const participants=node('div','matchday-participants');
 for(const id of [m.home,m.away]){
  const c=club(id),human=humans.includes(id),confirmed=ready.has(id),item=node('div','matchday-participant');
  item.dataset.ready=String(human&&confirmed);item.dataset.kind=human?'human':'ai';
  item.append(c?clubCrest(c):tileIcon('futbol'),node('span','',c?.name||'Клуб'));
  item.append(node('small','',human?(confirmed?'Готов':'Ожидает'):'ИИ'));
  participants.append(item);
 }
 main.append(participants);
 const canControl=e.academy?world.academy.control:canManageMatch(m,y);
 const confirm=button(meReady?'Готовность подтверждена':'Подтвердить готовность',()=>launchFixture(e,y,'normal'),true);
 confirm.classList.add('matchday-confirm');confirm.disabled=meReady||paused||!canControl;
 const tactics=button('Настроить тактику',()=>e.academy?showClubTactics(true,null,true):openClubTactics(y),true);
 tactics.classList.add('matchday-tactics');tactics.disabled=meReady||!canControl;
 actions.append(node('small','','ДЕЙСТВИЕ МЕНЕДЖЕРА'),confirm,tactics);
 const note=paused?'Игровое время на паузе. Подтверждение станет доступно после возобновления календаря.':
  !canControl?'Подтвердить готовность и управлять матчем может назначенный тренер.':
  meReady?'Твоя готовность сохранена на сервере. Матч начнётся, когда подтвердит соперник, либо автоматически по таймеру.':
  m.readyDeadline?'Таймер уже идёт. Если второй менеджер подтвердит участие раньше, матч начнётся сразу.':
  humans.length>1?'Таймер ожидания на 02:00 начнётся после первого подтверждения. При готовности обоих матч начнётся сразу.':
  'После подтверждения матч против ИИ начнётся автоматически.';
 actions.append(node('p','matchday-readiness-note',note));root.append(main,actions);return root;
}
function matchdayPanel(){
 const y=dashboardYouth,e=world[y?'youthEvent':'event'],m=e?.matches.find(x=>x.home===world.mine||x.away===world.mine);
 if(m&&(m.live||m.hg!==null)){content.append(sharedLiveBoard(m,e));return;}
 const fixture=m&&m.hg===null?m:world.dashboard?.[y?'youthNext':'next'];
 const card=node('section','matchday-wait');
 if(!fixture){
  card.append(node('div','matchday-wait-empty'),node('h2','','Следующий матч ещё не определён.'),node('p','muted','Расписание появится после завершения текущего этапа календаря.'),button('Календарь и матчи',()=>navigateClub('matches'),true));
  content.append(card);return;
 }
 const type=fixture.type||e?.type,competition=y?'Молодёжный состав U19':fixture.extra?'Дополнительный турнир':type==='league'?clubLeagueName(club(world.mine)):titles[type]||'Матч';
 const head=node('header','matchday-wait-head'),heading=node('div');
 heading.append(node('small','','KHAIB FOOTBALL / ДЕНЬ МАТЧА'),node('h2','',m&&e&&!e.complete?e.label:fixture.label||'Следующий матч'));
 const meta=node('div','matchday-wait-meta');
 meta.append(tileIcon('flag'),node('span','',competition),node('strong','',fixture.day!=null?gameDate(fixture.day):'Дата уточняется'));
 head.append(heading,meta);card.append(head);
 const stage=node('div','matchday-fixture-stage');
 stage.append(matchdayTeamCard(fixture.home,'home',m),node('div','matchday-versus','VS'),matchdayTeamCard(fixture.away,'away',m));
 card.append(stage);
 if(m&&m===fixture)card.append(matchdayReadiness(e,m,y));
 else{
  const next=node('section','matchday-next-preview');
  next.append(node('strong','','Следующий матч назначен'),node('p','muted','Пока можно подготовить состав и тактику. Кнопки запуска откроются в день игры.'));
  const actions=node('div','matchday-next-actions');
  actions.append(button('Подготовить тактику',()=>openClubTactics(y),true),button('Календарь и матчи',()=>navigateClub('matches'),true));
  next.append(actions);card.append(next);
 }
 content.append(card);updateKickoffCountdown();
}
function calendarClock(){
 const c=world.calendar,box=node('div','server-calendar-clock');
 if(!c)return box;
 const date=node('strong','',gameDate(c.day,c)),clock=node('small','',gameClock(c));
 date.dataset.gameDate='';clock.dataset.gameClock='';box.append(date,clock);
 if(c.nextAt){
  const count=node('strong','','До нового дня '+calendarRemaining(c.nextAt));
  count.dataset.calendarAt=c.nextAt;box.append(count);
 }else box.append(node('small','',c.status==='paused'?'Сервер на паузе':'Ожидается запуск администратором'));
 if(c.matchDay!=null)box.append(node('small','',c.label),fixtureGameDate({day:c.matchDay,at:c.matchAt}));
 return box;
}
function calendarRemaining(at){const sec=Math.max(0,Math.ceil(Number(at)-Date.now()/1000-serverOffset));return String(Math.floor(sec/60)).padStart(2,'0')+':'+String(sec%60).padStart(2,'0');}
function gameDate(day,calendar=world?.calendar){
 if(!Number.isInteger(day))return '—';
 const d=new Date((calendar?.dateOrigin||'2025-01-01')+'T00:00:00Z');
 d.setUTCDate(d.getUTCDate()+day);
 const [year,month,date]=d.toISOString().slice(0,10).split('-');
 return [date,month,year].join('.');
}
function gameClock(calendar,now=Date.now()/1000+serverOffset){
 const span=calendar?.segmentSeconds||calendar?.daySeconds||120,initial=calendar?.segmentStart||0;
 const remaining=calendar?.nextAt!=null?Math.ceil(calendar.nextAt-now):calendar?.remaining??span;
 const elapsed=span-Math.max(0,Math.min(span,remaining));
 const minutes=Math.min(1439,Math.floor((initial+(86400-initial)*elapsed/span)/60));
 return String(Math.floor(minutes/60)).padStart(2,'0')+':'+String(minutes%60).padStart(2,'0');
}
function gameDateRange(from,to){
 if(from==null)return to==null?'':gameDate(to);
 return gameDate(from)+(to==null?'':' — '+gameDate(to));
}
function fixtureGameDate(f){
 const at=node('time','',gameDate(f.day)+' · 00:00');
 if(f.at)at.title=calendarMatchDate(f.at);
 return at;
}
function updateCalendarCountdown(){
 for(const n of document.querySelectorAll('[data-game-clock]'))n.textContent=gameClock(world?.calendar);
 for(const n of document.querySelectorAll('[data-game-boundary]'))n.textContent=world?.calendar?.nextAt?calendarRemaining(world.calendar.nextAt):'—';
 for(const n of document.querySelectorAll('[data-game-date]'))n.textContent=gameDate(world?.calendar?.day??0,world?.calendar);
 for(const n of document.querySelectorAll('[data-calendar-at]')){
  const value=calendarRemaining(n.dataset.calendarAt);
  n.textContent=n.classList.contains('kf-pause-clock')?'Автостарт '+value:n.classList.contains('header-calendar-countdown')?value:n.classList.contains('match-half-clock')?'Второй тайм через '+value:'До нового дня '+value;
 }
}
setInterval(updateCalendarCountdown,1000);setInterval(updateKickoffCountdown,250);
async function friendlyDialog(c){try{const x=await api('friendly-slots',{club:c.id});let day=x.slots[0]?.day;storeDialog('Товарищеский матч · '+c.name,f=>{f.append(node('p','muted small',c.managed&&!c.bankOwned?'Менеджеру будет отправлено приглашение.':'Клуб автоматически подтверждает свободную дату.'));if(!x.slots.length){f.append(node('p','','Сейчас нет свободных дней до ближайшего официального этапа.'));return;}const sel=node('select');for(const slot of x.slots){const o=node('option','',gameDate(slot.day)+' · 00:00');o.value=slot.day;sel.append(o);}sel.onchange=()=>day=Number(sel.value);f.append(sel);},()=>day?act('friendly-request',{club:c.id,day}):Promise.resolve(true),{submit:x.slots.length?'Предложить матч':'Закрыть'});}catch(e){gameError(e.message);}}
function friendlyCards(root,filter=()=>true){const rows=(world.friendlies||[]).filter(filter);if(!rows.length)return;root.append(node('h3','','Товарищеские матчи'));for(const f of [...rows].reverse().slice(0,30)){const card=node('article','inbox-card'),head=node('div','inbox-card-head');head.append(badge(club(f.from)),node('strong','','VS'),badge(club(f.to)));card.append(head,node('small','muted',gameDate(f.day)+' · 00:00 · '+({pending:'Ожидает согласия',scheduled:'Запланирован',playing:'Идёт матч',declined:'Отклонён',expired:'Истёк',finished:'Завершён'})[f.status]));if(f.status==='playing')card.append(button('Перейти к матчу',()=>navigateClub('matchday',false),true));if(f.result)card.append(match(f.result));if(f.status==='pending'&&f.to===world.mine)card.append(button('Принять',()=>act('friendly-reply',{id:f.id,accept:true})),button('Отказаться',()=>act('friendly-reply',{id:f.id,accept:false}),true));root.append(card);}}

function renderEvent(){eventBody.replaceChildren();const e=world.event;if(world.calendar)eventBody.append(calendarClock());if(!e){eventBody.append(node('p','muted small','Сезон ожидает следующего игрового события.'));return;}const header=node('div','online-event-heading');header.append(node('div','',(e.friendly?'Товарищеский матч':e.extra?'Дополнительный турнир':titles[e.type])+' · '+e.label),node('strong','',e.complete?'Матчи завершены':'До '+fmt(e.deadline)));eventBody.append(header);const finished=e.matches.filter(m=>m.hg!==null).length;eventBody.append(node('p','muted small',finished+' / '+e.matches.length+' матчей завершено'+(e.complete?' · следующий этап по календарю':' · крайний срок '+fmt(e.deadline))));const mine=world.mine?club(world.mine):null;if(mine){const m=e.matches.find(m=>m.home===mine.id||m.away===mine.id);eventBody.append(node('p','online-mine','Твой клуб: '+mine.name+' · '+labels[mine.level]+' · уровень '+(mine.clubLevel||1)));if(m){eventBody.append(match(m));if(m.live){eventBody.append(sharedLiveBoard(m));if(m.live.phase==='half'&&(!world.store?.employment?.staff?.coach||careerRole()==='coach')&&!(world.store?.employment?.job?.role==='manager'))eventBody.append(button('Тактика и замены',()=>openHalfTime(e,m)));}else if(m.hg===null&&m.humans.includes(mine.id)&&m.readyDeadline){eventBody.append(matchReadyControl(e,m));}else if(m.hg===null&&m.humans.includes(mine.id)){const controls=node('div','online-ready');const select=node('select');for(const [v,label] of [['balanced','Сбалансированная'],['attack','Атакующая'],['defense','Оборонительная']]){const o=node('option','',label);o.value=v;select.append(o);}select.value=style;select.onchange=()=>style=select.value;controls.append(select);if(m.invitedBy)controls.append(button(m.ready.includes(mine.id)?'Готовность подтверждена':'Принять приглашение',()=>act('ready',{event:e.id,style,mode:m.mode||'instant'})));else controls.append(button('Играть обычно',()=>act('ready',{event:e.id,style,mode:'normal'})),button('Рассчитать мгновенно',()=>act('ready',{event:e.id,style,mode:'instant'}),true));eventBody.append(controls,node('p','muted small',m.humans.length===2?'Сопернику отправляется приглашение. Если он не ответит за 60 секунд, матч рассчитывается автоматически.':'Матч начнётся после вашего подтверждения.'));}else if(m.hg===null)eventBody.append(node('p','muted small','Ты принял клуб после жеребьёвки. Управление начнётся со следующего события.'));else eventBody.append(sharedLiveBoard(m));}else eventBody.append(node('p','muted small','Твой клуб не участвует в текущем событии.'));}else eventBody.append(node('p','muted small',authenticated?'Ожидай приглашение клуба в личных сообщениях.':'Войди в аккаунт, чтобы управлять клубом.'));}
function openHalfTime(e,m){if(canAdjustMatch(e,m))navigateClub(e.academy?'academy-match':'matchday',!!e.youth);}
const founderLevel=()=>Math.max(...Object.keys(labels).map(Number));
function founderAvailable(c){return !!c&&Number(c.level)===founderLevel()&&!c.managed;}
function founderSlotPicker(parent,initial){
 const restart=world.store?.restart;
 if(restart){
  const field=node('input');field.type='hidden';field.value=restart.slot||'';
  const notice=node('article','bank-restart');
  if(restart.slot){
   const c=club(restart.slot),rank=world.tables[founderLevel()].findIndex(x=>x.id===c.id)+1;
   notice.append(clubCrest(c),node('strong','',labels[founderLevel()]+' · '+rank+'-е место · '+c.name),node('p','muted small','Выбрана самая слабая свободная команда. Ваш прежний клуб остаётся под управлением банка.'));
  }else notice.append(node('p','muted','Все места временно заняты. Попробуй позже.'));
  parent.append(notice,field);return field;
 }
 const box=node('fieldset','founder-slot-picker'),legend=node('legend','', 'Выбери место нового клуба'),intro=node('div','founder-division-banner'),introText=node('div','founder-division-info'),teams=world.clubs.filter(c=>Number(c.level)===founderLevel()),free=teams.filter(founderAvailable),rows=world.tables[founderLevel()]||[],grid=node('div','founder-slot-grid'),summary=node('p','founder-selection-note');
 box.append(legend);introText.append(node('small','','СТАРТОВЫЙ ДИВИЗИОН · '+String(founderLevel()).padStart(2,'0')),node('strong','',labels[founderLevel()]),node('span','','Путь к высшему дивизиону начинается здесь'));const count=node('div','founder-free-count');count.append(node('strong','',free.length+' / '+teams.length),node('small','','свободных мест'));intro.append(tileIcon('trophy'),introText,count);box.append(intro, node('p','muted small','Выберите свободную команду, место которой займёт ваш клуб. Занятые места недоступны.'));
 const ordered=[...teams].sort((a,b)=>Number(a.managed)-Number(b.managed)||(rows.findIndex(r=>r.id===a.id)-rows.findIndex(r=>r.id===b.id)));
 for(const c of ordered){const card=node('label','founder-slot-card'),radio=node('input','founder-slot-radio'),crest=badge(c),detail=node('div','founder-slot-info'),state=node('span','founder-slot-state'),rank=rows.findIndex(r=>r.id===c.id),row=rows[rank];radio.type='radio';radio.name='founder-slot';radio.value=c.id;radio.disabled=!founderAvailable(c);radio.required=!radio.disabled;radio.checked=!radio.disabled&&c.id===initial;card.dataset.occupied=String(radio.disabled);card.style.setProperty('--slot-color',/^#[0-9a-f]{6}$/i.test(c.color||'')?c.color:'#72bb93');detail.append(crest,node('small','founder-slot-stats',row?('Место '+(rank+1)+' · '+row.pts+' очк.'):labels[founderLevel()]));state.textContent=radio.disabled?'Занято':'Свободно';card.append(radio,detail,state,node('span','founder-slot-check','✓'));grid.append(card);}
 const sync=()=>{const id=box.querySelector('input:checked')?.value||'';for(const card of grid.children){const input=card.querySelector('input');card.classList.toggle('is-selected',input.checked);const status=card.querySelector('.founder-slot-state');status.textContent=input.disabled?'Занято':input.checked?'Выбрано':'Свободно';}summary.textContent=id?'Выбрано место: '+club(id).name:free.length?'Нажми на карточку свободного клуба.':'Все места заняты. Сейчас создать новый клуб невозможно.';summary.classList.toggle('founder-selected',!!id);};
 summary.setAttribute('role','status');box.append(grid,summary);box.addEventListener('change',sync);sync();parent.append(box);Object.defineProperty(box,'value',{get:()=>box.querySelector('input:checked')?.value||''});return box;
}
const FOUNDER_NAME_POOLS={caucasus:{cities:['Махачкала','Дербент','Хасавюрт','Каспийск','Грозный','Назрань','Владикавказ','Нальчик','Черкесск','Майкоп','Кизилюрт','Буйнакск','Унцукуль','Гуниб','Ахты','Избербаш','Кисловодск','Пятигорск'],prefix:['Барс','Горец','Орлы','Крепость','Эльбрус','Кавказ','Вершина','Сокол','Терек','Сулак','Альпин','Буревестник','Легенда','Гранит']},russia:{cities:['Москва','Казань','Тула','Пермь','Самара','Омск','Тверь','Псков','Саратов','Ярославль','Воронеж','Калуга','Иркутск','Томск','Красноярск','Рязань','Владивосток','Волгоград'],prefix:['Метеор','Волна','Север','Рассвет','Витязь','Факел','Авангард','Смена','Рубин','Стрела','Олимп','Сокол','Триумф','Заря']},world:{cities:['Лиссабон','Мадрид','Милан','Осло','Лион','Прага','Берлин','Рио-де-Жанейро','Буэнос-Айрес','Токио','Сеул','Стамбул','Касабланка','Порту','Амстердам','Лондон','Гамбург','Валенсия'],prefix:['Атлетик','Юнайтед','Сити','Рейсинг','Орион','Нова','Атлас','Виктория','Либерти','Спортинг','Феникс','Интер','Фортуна','Титан']}};
const FOUNDER_MODES=[['auto','Авто','compass','Смешанный стиль'],['caucasus','Кавказ','mountain','Горные регионы'],['russia','Россия','landmark','Российские города'],['world','Мир','futbol','Международный стиль']];
function pickRandom(a){return a[Math.floor(Math.random()*a.length)];}
function founderName(mode){const p=FOUNDER_NAME_POOLS[mode==='auto'?pickRandom(['caucasus','russia','world']):mode]||FOUNDER_NAME_POOLS.world;for(let i=0;i<100;i++){const city=pickRandom(p.cities),name=pickRandom(p.prefix)+' '+city;if(!world.clubs.some(c=>c.name===name))return {name,city};}return {name:'ФК '+pickRandom(p.cities)+' '+(100+Math.floor(Math.random()*900)),city:pickRandom(p.cities)};}
function creatorChoice(parent,title,items,initial,make,onchange,kind){const wrap=node('div','creator-choice-group'),grid=node('div','creator-options '+kind),label=node('p','creator-label',title);wrap.append(label,grid);let current=items.some(x=>x[0]===initial)?initial:items[0][0];const sync=()=>{for(const b of grid.children)b.setAttribute('aria-pressed',String(b.dataset.value===current));};for(const item of items){const b=node('button','creator-option');b.type='button';b.dataset.value=item[0];b.setAttribute('aria-label',item[1]);b.title=item[1];make(b,item);b.onclick=()=>{current=item[0];sync();onchange();};grid.append(b);}sync();parent.append(wrap);return {get value(){return current;},set value(v){if(items.some(x=>x[0]===v)){current=v;sync();}}};}
function creatorSymbolPicker(parent,initial,onchange,autoText){
 const wrap=node('div','creator-choice-group creator-symbol-picker'),heading=node('p','creator-label','Символ клуба'),tabs=node('div','creator-symbol-tabs'),grid=node('div','creator-options creator-symbol-options'),letterPanel=node('div','creator-letter-panel'),input=node('input'),fontGrid=node('div','creator-font-grid'),hint=node('p','muted small','Оставь поле пустым, чтобы использовать инициалы названия клуба.');
 let value=initial.symbol,group=CREST_SYMBOL_GROUPS.find(g=>g[3].includes(value))?.[0]||'animals',font=initial.letterFont;
 input.type='text';input.maxLength=4;input.value=initial.letterText;input.placeholder='Авто';input.setAttribute('aria-label','Буквы эмблемы: до 4 букв или цифр');input.autocomplete='off';
 const label=node('label','creator-letter-label','Буквы или цифры (до 4)');label.append(input);letterPanel.append(label,hint,node('p','creator-label','Шрифт букв'),fontGrid);wrap.append(heading,tabs,grid,letterPanel);
 function syncFonts(){for(const b of fontGrid.children){b.setAttribute('aria-pressed',String(b.dataset.font===font));b.querySelector('.creator-font-sample').textContent=crestLetterText(input.value)||autoText()||'ФК';}}
 for(const [id,title] of CREST_LETTER_FONTS){const b=node('button','creator-option creator-font-option'),sample=node('span','creator-font-sample','ФК');b.type='button';b.dataset.font=id;sample.dataset.font=id;b.append(sample,node('small','',title));b.onclick=()=>{font=id;syncFonts();onchange();};fontGrid.append(b);}
 input.addEventListener('input',()=>{const t=crestLetterText(input.value);if(input.value!==t)input.value=t;syncFonts();onchange();});
 function draw(){for(const b of tabs.children){const active=b.dataset.group===group;b.setAttribute('aria-pressed',String(active));const activeChoice=CREST_SYMBOL_GROUPS.find(g=>g[0]===b.dataset.group)[3].includes(value);b.classList.toggle('has-selection',activeChoice);}grid.replaceChildren();letterPanel.hidden=group!=='letters';grid.hidden=group==='letters';if(group==='letters'){syncFonts();return;}const ids=CREST_SYMBOL_GROUPS.find(g=>g[0]===group)[3];for(const id of ids){const title=CREST_SYMBOLS.find(a=>a[0]===id)[1],b=node('button','creator-option');b.type='button';b.dataset.value=id;b.setAttribute('aria-pressed',String(id===value));b.setAttribute('aria-label',title);b.title=title;b.append(tileIcon(id),node('small','',title));b.onclick=()=>{value=id;draw();onchange();};grid.append(b);}}
 for(const [id,title,icon] of CREST_SYMBOL_GROUPS){const b=node('button','creator-symbol-tab');b.type='button';b.dataset.group=id;if(icon)b.append(tileIcon(icon));else b.append(node('span','creator-letter-tab-icon','Аа'));b.append(node('span','',title));b.onclick=()=>{group=id;if(id==='letters')value='letters';draw();onchange();};tabs.append(b);}
 draw();parent.append(wrap);return {get value(){return value;},set value(v){if(CREST_SYMBOLS.some(a=>a[0]===v)){value=v;group=CREST_SYMBOL_GROUPS.find(g=>g[3].includes(v))?.[0]||'animals';draw();}},get letterText(){return crestLetterText(input.value);},get letterFont(){return font;},syncFonts};
}
function creatorColor(parent,label,initial,onchange){const box=node('div','creator-color'),top=node('div','creator-color-head'),text=node('strong','',label),input=node('input'),code=node('span','creator-hex'),swatches=node('div','creator-swatches');input.type='color';input.value=initial;input.setAttribute('aria-label',label);top.append(text,code,input);box.append(top,swatches);const sync=()=>{code.textContent=input.value.toUpperCase();for(const b of swatches.children)b.setAttribute('aria-pressed',String(b.dataset.color===input.value));};for(const color of CREST_PALETTE){const b=node('button','creator-swatch');b.type='button';b.dataset.color=color;b.style.setProperty('--swatch',color);b.setAttribute('aria-label',label+' '+color);b.onclick=()=>{input.value=color;sync();onchange();};swatches.append(b);}input.addEventListener('input',()=>{sync();onchange();});sync();parent.append(box);return {get value(){return input.value;},set value(v){input.value=v;sync();}};}
function openFoundClub(){if(!authenticated||!world.store?.canFound)return;document.body.classList.add('founder-page');let slot,name,city,mode,primary,secondary,ink,border,shape,pattern,symbol;const previous=null,initial=crestConfig({name:previous?.name||'Новый клуб',color:previous?.color||'#174f91',crest:previous?.crest||{primary:'#174f91',secondary:'#1b7b59',ink:'#f7f0d7',border:'#e8eef4',shape:'shield',pattern:'stripe',symbol:'futbol'}});let redraw=()=>{};const config=()=>({primary:primary.value,secondary:secondary.value,ink:ink.value,border:border.value,shape:shape.value,pattern:pattern.value,symbol:symbol.value,letterText:symbol.letterText,letterFont:symbol.letterFont});storeDialog('Создание собственного клуба',f=>{const quote=world.store.founding;
if(!quote)throw Error('Обнови данные профиля.');
f.append(founderFunding(quote));const identity=node('section','creator-section');entrySection(identity,'01 / Название и генерация','futbol');identity.append(node('p','muted small','Выбери стиль названия, города и имён футболистов основного состава и U19. Можно также вписать название вручную.'));mode=creatorChoice(identity,'Стиль генерации',FOUNDER_MODES,previous?.nameMode||'auto',(b,item)=>{b.append(tileIcon(item[2]),node('strong','',item[1]),node('small','',item[3]));},()=>{} ,'creator-mode-options');const fields=node('div','entry-fields-grid');name=storeField(fields,'Название клуба','text',previous?.name||'');city=storeField(fields,'Город','text',previous?.city||'');name.required=city.required=true;name.maxLength=40;city.maxLength=32;identity.append(fields,button('Сгенерировать название и город',()=>{const g=founderName(mode.value);name.value=g.name;city.value=g.city;redraw();},true));f.append(identity);const section=node('section','creator-section');entrySection(section,'02 / Дизайн эмблемы','shield-halved');const layout=node('div','creator-design-layout'),editor=node('div','creator-editor'),side=node('aside','entry-profile-preview creator-preview'),preview=node('div','creator-large-crest'),title=node('h3','','Новый клуб'),meta=node('p','muted'),gen=node('p','creator-preview-mode');side.append(node('p','eyebrow','ПРЕДПРОСМОТР КЛУБА'),preview,title,meta,gen,node('div','entry-start-budget','Стартовый бюджет · '+marketMoney(quote.budget)));layout.append(editor,side);section.append(layout);const update=()=>redraw();shape=creatorChoice(editor,'Форма эмблемы',CREST_SHAPES,initial.shape,(b,a)=>{b.append(crestArtwork({name:'ФК',crest:{...initial,shape:a[0],pattern:'plain'}},true),node('small','',a[1]));},update,'creator-shape-options');pattern=creatorChoice(editor,'Рисунок',CREST_PATTERNS,initial.pattern,(b,a)=>{b.append(crestArtwork({name:'ФК',crest:{...initial,shape:'shield',pattern:a[0]}},true),node('small','',a[1]));},update,'creator-pattern-options');const colorGrid=node('div','creator-colors');primary=creatorColor(colorGrid,'Основной цвет',initial.primary,update);secondary=creatorColor(colorGrid,'Второй цвет / рисунок',initial.secondary,update);ink=creatorColor(colorGrid,'Цвет символа и букв',initial.ink,update);border=creatorColor(colorGrid,'Цвет обводки',initial.border,update);editor.append(colorGrid);symbol=creatorSymbolPicker(editor,initial,update,()=>crestInitials({name:name.value.trim()||'ФК'}));editor.append(button('Случайная эмблема',()=>{shape.value=pickRandom(CREST_SHAPES)[0];pattern.value=pickRandom(CREST_PATTERNS)[0];primary.value=pickRandom(CREST_PALETTE);secondary.value=pickRandom(CREST_PALETTE.filter(c=>c!==primary.value));symbol.value=pickRandom(CREST_SYMBOL_GROUPS.flatMap(g=>g[3]));redraw();},true),node('p','creator-paid-note','Собственное изображение можно загрузить после создания клуба: приобрети услугу смены эмблемы в магазине.'));f.append(section);const division=node('section','creator-section');entrySection(division,'03 / Место в чемпионате','trophy');slot=founderSlotPicker(division,previous?.club||'');division.append(node('p','muted small','Расписание и сыгранные результаты выбранного места сохранятся.'));f.append(division);redraw=()=>{symbol.syncFonts();const d=config();preview.replaceChildren(crestArtwork({name:name.value.trim()||'ФК',crest:d}));title.textContent=name.value.trim()||'Новый клуб';meta.textContent=(city.value.trim()||'Город')+' · '+labels[founderLevel()]+(slot.value?' · '+club(slot.value)?.name:'');gen.textContent='Имена футболистов: '+FOUNDER_MODES.find(a=>a[0]===mode.value)[1];for(const b of editor.querySelectorAll('.creator-shape-options .creator-option,.creator-pattern-options .creator-option')){const tile=b.querySelector('.kf-generated-crest');if(tile)tile.replaceWith(crestArtwork({name:'ФК',crest:{...d,shape:b.parentElement.classList.contains('creator-shape-options')?b.dataset.value:'shield',pattern:b.parentElement.classList.contains('creator-pattern-options')?b.dataset.value:'plain'}},true));}};for(const x of [name,city,slot])x.addEventListener('input',redraw);identity.addEventListener('click',()=>redraw());redraw();},async()=>{if(!founderAvailable(club(slot.value)))throw Error('Выбери свободный клуб низшего дивизиона.');if(!name.value.trim()||!city.value.trim())throw Error('Заполни название и город.');if(world.clubs.some(c=>c.name===name.value.trim()))throw Error('Такое название клуба уже занято.');const data={club:slot.value,name:name.value.trim(),city:city.value.trim(),color:primary.value,crest:config(),nameMode:mode.value,rate:world.store.founding.rate,confirm:true};const ok=await act('found',data);if(ok)location.replace('/online.html?tab=home');return ok;},{entry:true,submit:'Создать клуб и стать президентом'});}
let lastInvitation='';function showInvitation(){if(document.hidden||!world?.mine||!world.event||world.event.complete)return;const e=world.event,m=e.matches.find(m=>m.hg===null&&m.humans?.includes(world.mine)&&m.invitedBy&&m.invitedBy!==world.mine&&!m.ready?.includes(world.mine));if(!m||m.live||!m.inviteDeadline||m.inviteDeadline<=Date.now()/1000+serverOffset)return;const key=e.id+':'+m.home+':'+m.away;if(lastInvitation===key||$('store-dialog')?.open)return;lastInvitation=key;const opponent=club(m.invitedBy);storeDialog('Приглашение на матч',f=>{f.append(node('h3','',opponent.name+' приглашает сыграть'),node('p','muted small',e.label+' · матч начнётся автоматически через 60 секунд после приглашения.'));const countdown=node('strong','shared-invite-clock');countdown.dataset.deadline=m.inviteDeadline;f.append(countdown);updateInviteCountdown();},()=>act('ready',{event:e.id,style,mode:m.mode||'instant'}));}
function updateInviteCountdown(){for(const n of document.querySelectorAll('[data-deadline].shared-invite-clock')){const remain=Math.max(0,Math.ceil(Number(n.dataset.deadline)-Date.now()/1000-serverOffset));n.textContent=remain+' сек.';if(remain===0){const d=n.closest('dialog');if(d?.open)d.close();}}}
let leagueYouth=params.get('team')==='youth';
function leaguePlaceZone(rank,division){const r=world.officialLeagues?.[division]||{teams:16,up:division>1?2:0,playoffs:division>1?2:0,down:division<founderLevel()?2:0,downPlayoffs:division<founderLevel()?2:0,retire:0};return rank<=r.up?'up':rank<=r.up+r.playoffs?'playoff-up':rank>r.teams-(r.retire||0)?'retire':rank>r.teams-r.down?'down':rank>r.teams-r.down-r.downPlayoffs?'playoff-down':'';}
function leaguePlaceMark(rank,division,team='main'){
 const cell=node('td','kf-league-place',rank);
 // The dependent teams use the same visual bands as their senior division, not independent promotion or relegation rules.
 const zone=leaguePlaceZone(rank,division),seniorLabels={up:'Прямое повышение',down:'Прямой вылет','playoff-up':'Стыки за повышение','playoff-down':'Стыки за сохранение места',retire:'Исключение из чемпионата'},groupLabels={up:'Верхняя группа таблицы','playoff-up':'Верхняя группа таблицы','playoff-down':'Нижняя группа таблицы',down:'Нижняя группа таблицы',retire:'Нижняя группа таблицы'};
 const title=team==='main'?seniorLabels[zone]:groupLabels[zone],prize=team==='youth'&&rank<=3?'Призовое место U19 · '+rank:'';
 if(zone)cell.dataset.zone=zone;if(title||prize)cell.title=[title,prize].filter(Boolean).join(' · ');
 return cell;
}
function divisionSummary(){
 const rate=world.divisionRates?.[level];if(!rate)return;
 const info=node('section','division-summary'),prizes=leagueYouth?rate.youth:rate.league;
 const lines=[['Призовые за 1–3-е места',prizes.map(n=>stadiumNumber(n)).join(' / ')+' KC']];
 if(!leagueYouth)lines.push(['Победа дома / в гостях',[rate.homeWin??rate.matchWin,rate.awayWin??rate.matchWin].join(' / ')+' KC'],['Ничья / поражение',[rate.matchDraw,rate.matchLoss].join(' / ')+' KC']);
 for(const [label,value] of lines){const d=node('div');d.append(node('small','muted',label),node('strong','',value));info.append(d);}
 if(!leagueYouth){const rules=world.officialLeagues?.[level];if(rules){const zones=[];for(const [key,title] of [['up','Повышение'],['playoff-up','Стыки вверх'],['playoff-down','Стыки вниз'],['down','Вылет'],['retire','Исключение']]){const ranks=Array.from({length:rules.teams},(_,i)=>i+1).filter(i=>leaguePlaceZone(i,level)===key);if(ranks.length)zones.push(title+': '+ranks.join(', '));}info.append(node('p','',zones.join(' · ')));}else info.append(node('p','',[(+level===1?'1–4 · Суперкубок':'1–2 · повышение · 3–4 · стыки'),(+level<founderLevel()?'13–14 · стыки · 15–16 · вылет':'')].filter(Boolean).join('     /     ')));}
 else info.append(node('p','','1–3 · Призовые места U19. Дивизион зависит от основной команды клуба.'));
 content.append(info);
}
function playoffHistory(root=content){
 const box=node('details','online-history');box.append(node('summary','','Стыковые матчи · два круга'));
 box.append(node('p','muted small','3-е и 4-е места играют с 14-м и 13-м местами лиги выше. При равной сумме голов победителя определяют пенальти.'),cupSchedule('playoff'));
 if(world.last?.playoffs?.length){
  box.append(node('h3','','Сезон '+world.last.season+' · результаты стыков'));
  for(const tie of world.last.playoffs)for(const m of tie.legs)box.append(match(m));
 }
 root.append(box);
}
function table(){const modes=node('div','restored-stand-tabs');for(const [label,y] of [['Основной чемпионат',false],['Чемпионат U19',true]]){const b=button(label,()=>{leagueYouth=y;render();},leagueYouth!==y);b.classList.toggle('active',leagueYouth===y);modes.append(b);}content.append(modes);selectLevel(content);divisionSummary();const scroll=node('div','scroll'),t=node('table','online-table'),head=node('thead'),tr=node('tr');for(const x of ['#','Клуб','И','В','Н','П','М','О',''])tr.append(node('th','',x));head.append(tr);t.append(head);championshipRows(t,leagueYouth?world.youthTables[level]:world.tables[level],leagueYouth,level,world.mine,false,true);scroll.append(t);content.append(scroll);}

let khCupView='groups',selectedTournament='';
function tournamentTable(rows,qualify=0){const scroll=node('div','tournament-table-scroll'),table=node('table','online-table tournament-table'),h=node('tr');for(const label of ['#','Клуб','И','В','Н','П','М','О'])h.append(node('th','',label));const thead=node('thead');thead.append(h);table.append(thead);const body=node('tbody');for(const [i,r] of rows.entries()){const tr=node('tr',r.id===world.mine?'online-own':'');if(i<qualify)tr.classList.add('tournament-qualified');const cell=node('td');cell.append(badge(club(r.id)));tr.append(node('td','',i+1),cell,...[r.p,r.w,r.d,r.l,r.gf+':'+r.ga,r.pts].map(v=>node('td','',v)));body.append(tr);}table.append(body);scroll.append(table);return scroll;}
function tournamentHero(name,desc,icon='trophy'){const h=node('div','tournament-hero'),copy=node('div');copy.append(node('small','eyebrow','KHAIB FOOTBALL / COMPETITIONS'),node('h2','',name),node('p','muted small',desc));h.append(tileIcon(icon),copy);return h;}
function tournamentBracket(stages,labels=[]){const root=node('div','tournament-bracket');const all=labels.length?labels:stages.map(e=>e.label);for(const label of all){const e=stages.find(x=>x.label===label),card=node('article','tournament-stage');card.append(node('h3','',label));if(e){for(const m of e.matches)card.append(match(m));if(e.byes?.length)card.append(node('small','muted',e.byes.length+' клубов без матча'));if(e.champion)card.append(node('strong','online-champion','Победитель: '+club(e.champion)?.name));}else card.append(node('p','muted small','Ожидается жеребьёвка'));root.append(card);}return root;}
function cupSchedule(type){const list=(world.cupCalendar||[]).filter(e=>e.type===type),box=node('section','cup-calendar-panel');box.append(node('h3','','Календарь соревнования'));for(const e of list){const row=node('div','cup-calendar-row');row.dataset.status=e.status;row.append(node('strong','',e.label),node('small','muted',e.day!=null?gameDate(e.day)+' · 00:00':e.at?calendarMatchDate(e.at):'—'),node('small','',({finished:'Завершён',playing:'Идёт',scheduled:'Назначен',planned:'По плану'})[e.status]));box.append(row);}if(!list.length)box.append(node('p','muted','Календарь ожидает запуска сезона.'));box.append(node('small','muted','Будущие даты уточняются при добавлении дополнительных турниров и паузе сервера.'));return box;}
function cupGroupPages(groups,count){
 const grid=node('div','kh-group-grid'),pager=node('div','kf-cup-pager'),select=node('select');
 const step=dir=>show(Number(select.value)+dir);
 const prev=button('‹',()=>step(-1),true),next=button('›',()=>step(1),true);
 select.setAttribute('aria-label','Группы Кубка');
 prev.setAttribute('aria-label','Предыдущие группы');next.setAttribute('aria-label','Следующие группы');
 pager.append(prev,select,next);
 content.append(node('p','muted small','Победитель каждой группы выходит в 1/8 финала. При равенстве очков учитываются разница мячей и забитые мячи.'),pager,grid);
 let cols=0,anchor=Math.max(0,groups.findIndex(g=>g.rows.some(r=>r.id===world.mine)));
 function show(index){
  const page=tacticRosterPage(groups,index,cols);
  anchor=page.index*cols;
  prev.disabled=page.index===0;next.disabled=page.index===page.pages-1;
  select.value=String(page.index);
  grid.replaceChildren();
  for(const g of page.rows){
   const card=node('article','tournament-group');
   card.append(node('h3','',g.label),tournamentTable(g.rows,count>=5?1:0));grid.append(card);
  }
 }
 function fit(){
  const n=Math.max(1,Math.min(4,Math.floor(grid.clientWidth/350)));
  if(cols===n)return;
  cols=n;grid.style.setProperty('--cup-cols',String(cols));
  select.replaceChildren();
  for(let i=0;i<groups.length;i+=cols){
   const label=cols===1?groups[i].label:'Группы '+(i+1)+'–'+Math.min(i+cols,groups.length);
   const option=node('option','',label);option.value=String(i/cols);select.append(option);
  }
  select.hidden=prev.hidden=next.hidden=groups.length<=cols;
  show(Math.floor(anchor/cols));
 }
 select.onchange=()=>show(Number(select.value));fit();
 if(typeof ResizeObserver==='function'){
  const observer=new ResizeObserver(()=>grid.isConnected?fit():observer.disconnect());observer.observe(grid);
 }
}
function khCupPanel(){const groups=world.khGroups||[],count=world.khGroupStages||0;
 const dates=node('details','kf-cup-dates');
 dates.append(node('summary','','Календарь соревнования'),cupSchedule('cup'));
 content.append(tournamentHero('Кубок KH',groups.reduce((n,g)=>n+g.rows.length,0)+' клубов · '+groups.length+' групп · 16 участников плей-офф'),dates);const tabs=node('div','tournament-tabs');for(const [key,label] of [['groups','Группы · '+count+'/'+(world.khGroupRoundCount||5)],['playoff','Плей-офф'],['results','Матчи и результаты']])tabs.append(button(label,()=>{khCupView=key;render();},khCupView!==key));content.append(tabs);
 if(khCupView==='groups'){cupGroupPages(groups,count);return;}
 const stages=[...(world.cups.cup||[])],event=world.event;if(event?.type==='cup'&&!event.extra&&!event.khGroup&&!event.complete)stages.push(event);else if(world.nextDraw.cup&&!world.nextDraw.cup.khGroup){const d=world.nextDraw.cup;stages.push({...d,matches:d.pairs.map(([home,away])=>({home,away,hg:null}))});}
 if(khCupView==='playoff'){content.append(tournamentBracket(stages,['1/8 финала','Четвертьфинал','Полуфинал','Финал']));return;}
 const events=(world.results||[]).filter(e=>e.type==='cup'&&!e.extra);if(event?.type==='cup'&&!event.extra&&!event.complete)events.push(event);for(const e of [...events].reverse()){const d=node('details','tournament-result');d.append(node('summary','',e.label));for(const m of e.matches)d.append(match(m));content.append(d);}if(!events.length)content.append(node('p','muted','Матчи ещё не сыграны.'));}
function cups(type){if(type==='cup'&&world.khGroups?.length){khCupPanel();return;}
content.append(tournamentHero(type==='cup'?'Кубок KH':'Суперкубок KH',type==='cup'?'Все пять дивизионов':'Топ-4 высшего дивизиона · 1-е против 4-го, 2-е против 3-го · финал'),cupSchedule(type));const stages=world.cups[type],e=world.event,root=node('div','cup-bracket');const add=(label,matches,byes,champion)=>{const b=node('article','panel cup-stage');b.append(node('h3','',label));for(const m of matches)b.append(match(m));if(byes?.length){const d=node('details','cup-byes');d.append(node('summary','',byes.length+' клубов проходят без матча'));for(const id of byes)d.append(badge(club(id)));b.append(d);}if(champion)b.append(node('strong','online-champion','Победитель: '+club(champion).name));root.append(b);};if(e?.type===type&&!e.complete)add(e.label,e.matches,e.byes,null);else if(world.nextDraw[type]){const d=world.nextDraw[type];add('Жеребьёвка · '+d.label,d.pairs.map(p=>({home:p[0],away:p[1],hg:null})),d.byes,null);}for(const s of [...stages].reverse())add(s.label,s.matches,s.byes,s.champion);if(!root.children.length)root.append(node('p','muted','Участники будут определены после чемпионата.'));content.append(root);}
async function loadRoster(id){if(rosterId===id&&(roster||rosterLoading===id))return;rosterId=id;rosterLoading=id;roster=null;const placeholder=$('online-roster');if(placeholder)placeholder.textContent='Загрузка состава…';try{const x=await api('roster',{club:id});if(rosterId!==id)return;roster=x.players;if(tab==='players'&&selected===id)renderRoster();}catch(e){if(rosterId===id&&$('online-roster'))$('online-roster').textContent=e.message;}finally{if(rosterLoading===id)rosterLoading='';}}
let prospectMode=true,prospects=null,prospectKey='',prospectLoading=false,prospectQuery='',prospectRole='';
function players(){const tabs=node('div','store-categories');tabs.append(button('Мировые футболисты',()=>{prospectMode=true;render();},!prospectMode),button('Составы клубов',()=>{prospectMode=false;render();},prospectMode));content.append(tabs);if(!prospectMode){clubRosters();return;}const key=world.season+'-'+world.round+'-'+version;const header=node('div','store-heading');header.append(node('h2','','Мировые футболисты'),node('strong','store-balance',world.mine?clubMoneyText():'Войди в клуб'));content.append(header);const bar=node('div','world-online-filters'),q=node('input');q.type='search';q.placeholder='Имя или страна';q.value=prospectQuery;const role=node('select');for(const [r,label] of detailFilterOptions()){const opt=node('option','',label);opt.value=r;role.append(opt);}role.value=prospectRole;bar.append(q,role);content.append(bar);const root=node('div','scroll');root.id='world-prospects-list';content.append(root);const draw=()=>{root.replaceChildren();if(!prospects||prospectKey!==key){root.textContent='Генерация футболистов…';return;}const t=node('table','directory-table world-prospect-table'),thead=node('thead'),tr=node('tr');for(const x of ['Футболист / страна','Амплуа','Возраст','ОБЩ','ПОТ','АТК','ЗАЩ','ДРБ','ПАС','СКР','ВЫН','ВРТ','Цена'])tr.append(node('th','',x));thead.append(tr);t.append(thead);const body=node('tbody');for(const p of prospects.filter(p=>roleMatches(p,prospectRole)&&(p.name+' '+p.countryName).toLowerCase().includes(prospectQuery.toLowerCase()))){const r=node('tr'),name=node('td'),b=button(p.name,()=>storeDialog(p.name,f=>{f.append(node('p','',p.countryName+' · '+playerRole(p)+' · '+p.age+' лет'),(()=>{const x=node('strong','world-overall');x.append(document.createTextNode('Рейтинг '),quality('span','',p.rating),document.createTextNode(' / '),quality('span','',p.potential));return x;})());for(const [k,label] of Object.entries({attack:'Атака',defense:'Защита',dribbling:'Дриблинг',passing:'Пас',pace:'Скорость',stamina:'Выносливость',keeping:'Вратарская игра'})){const row=node('div','world-profile-stat');row.append(node('span','',label),quality('strong','',p.skills[k]));f.append(row);}f.append(aggressionMeter(p),node('p','muted small','Стоимость '+p.price+' KC'));},()=>Promise.resolve(true)),true);b.disabled=false;r.dataset.tier=ratingTier(p.rating);const label=node('div','world-player-name');label.append(node('span','world-initials',p.name.split(' ').map(x=>x[0]).join('').slice(0,2)),playerNationality(p),b);name.append(label,node('small','muted',p.countryName+(p.annualTalent?' · Талант сезона':'')));r.append(name);r.append(node('td','',playerRole(p)),node('td','',p.age),quality('td','world-overall',p.rating),quality('td','world-stat',p.potential));for(const k of ['attack','defense','dribbling','passing','pace','stamina','keeping'])r.append(quality('td','world-stat',p.skills[k]));const cell=node('td'),buy=button(p.price+' KC',()=>storeDialog('Подписание',f=>f.append(node('p','','Подписать '+p.name+' за '+p.price+' KC?')),()=>act('prospect-buy',{player:p.id,price:p.price})));buy.disabled=!world.mine||!clubCanAfford(p.price);cell.append(buy);r.append(cell);body.append(r);}t.append(body);root.append(t);};q.oninput=()=>{prospectQuery=q.value;draw();};role.onchange=()=>{prospectRole=role.value;draw();};draw();if((!prospects||prospectKey!==key)&&!prospectLoading){prospectLoading=true;api('prospects').then(x=>{prospects=x.players;prospectKey=key;prospectLoading=false;if(tab==='players'&&prospectMode)render();}).catch(e=>{root.textContent=e.message;}).finally(()=>{prospectLoading=false;});}}
function ratingTier(r){return r>=85?'gold':r>=65?'silver':r>=40?'green':'red';}
function quality(tag,cls,v){const x=node(tag,cls,v);if(v!==null&&v!==undefined&&v!==''&&Number.isFinite(Number(v))){x.dataset.tier=ratingTier(Number(v));x.classList.add('quality-value');}return x;}
function tacticRatingBadge(p,shirt){const visual=node('span','shared-tactic-visual');visual.append(shirt);if(p){const rating=quality('span','shared-tactic-rating',p.rating);rating.title='Общий рейтинг: '+p.rating;visual.append(rating);}return visual;}
function renderRoster(){const root=$('online-roster');if(!root||!roster)return;root.replaceChildren();const t=node('table','online-table'),head=node('thead'),tr=node('tr');for(const v of ['№','Футболист','Поз.','Возраст','Рейтинг','Потенциал','Трансфер'])tr.append(node('th','',v));head.append(tr);t.append(head);const body=node('tbody');for(const p of roster){const r=node('tr');r.dataset.tier=ratingTier(p.rating);r.append(node('td','',p.number));const nameCell=node('td');nameCell.append(playerName(p));r.append(nameCell,node('td','',playerRole(p)),node('td','',p.age));r.append(quality('td','world-overall',p.rating),quality('td','world-stat',p.potential));const td=node('td');if(world.mine&&world.mine!==rosterId){const price=Math.max(50,Math.floor((p.rating*p.rating-1000)*(world.economy?.transferPercent||70)/100));td.append(button('Купить · '+price+' KC',()=>storeDialog('Предложение о трансфере',f=>f.append(node('p','',p.name+' · '+price+' KC. Если клуб управляется менеджером, потребуется его согласие.')),()=>act('transfer-request',{seller:rosterId,player:p.id,price})),true));}r.append(td);body.append(r);}t.append(body);root.append(t);}
function clubRosters(){selectLevel(content);const list=world.clubs.filter(c=>c.level===level),selector=node('select','online-team-select');if(!list.some(c=>c.id===selected))selected=list[0].id;for(const c of list){const o=node('option','',c.name+(c.bankOwned?' · банк':c.managed?' · менеджер':''));o.value=c.id;selector.append(o);}selector.value=selected;selector.onchange=()=>{selected=selector.value;render();};content.append(selector,node('h3','',club(selected).name+' · состав'));const root=node('div','scroll');root.id='online-roster';content.append(root);if(rosterId===selected&&roster)renderRoster();else{root.textContent='Загрузка состава…';loadRoster(selected);}}
const matchCalendarState={tab:'month',offset:0,selected:null,competition:'all',onlyClub:true,limit:12,expanded:new Set()};
function calendarMonthDays(origin,day,offset){
 const zero=Date.parse(origin+'T00:00:00Z'),now=new Date(zero+day*86400000);
 const first=new Date(Date.UTC(now.getUTCFullYear(),now.getUTCMonth()+offset,1));
 const start=(first-zero)/86400000,lead=(first.getUTCDay()+6)%7;
 const count=new Date(Date.UTC(first.getUTCFullYear(),first.getUTCMonth()+1,0)).getUTCDate();
 return {first,start,lead,count};
}
function clubMonth(root,redraw){
 const state=matchCalendarState,c=world.calendar||{},today=c.day??0;
 const {first,start,lead,count}=calendarMonthDays(c.dateOrigin||'2025-01-01',today,state.offset);
 const agenda=new Map(),add=(f,label,open)=>{
  if(!Number.isInteger(f?.day))return;
  const list=agenda.get(f.day)||[];
  list.push({f,label,open});agenda.set(f.day,list);
 };
 if(world.mine){
  for(const [team,label] of [['main','Основа'],['youth','U19'],['academy','Академия']]){
   if(team==='academy'&&!world.academy)continue;
   const {next,match}=team==='academy'?academyFixture(world.mine):clubFixture(team==='youth',world.mine);
   add(next,label,match?()=>navigateClub(team==='academy'?'academy-match':'matchday',team==='youth'):null);
  }
  for(const f of world.friendlies||[]){
   if(['scheduled','playing'].includes(f.status)&&[f.from,f.to].includes(world.mine))
    add({...f,home:f.from,away:f.to,label:'Товарищеский матч',live:f.status==='playing'},'Товарищеский',()=>{state.tab='friendly';redraw();});
  }
  for(const e of [...(world.results||[]),...(world.academy?.rounds||[])]){
   const m=e.matches?.find(m=>[m.home,m.away].includes(world.mine)&&m.hg!=null);
   if(m)add({...m,day:e.day,label:e.label},m.hg+' : '+m.ag,null);
  }
 }
 for(const f of world.cupCalendar||[])if(f.status!=='finished')add(f,titles[f.type]||'Кубок',['cup','super'].includes(f.type)?()=>navigateClub(f.type):null);
 const bar=node('div','kf-month-nav'),grid=node('div','kf-month-grid'),detail=node('div','kf-month-detail');
 const move=n=>{state.offset=n;state.selected=null;redraw('[aria-pressed=true]');};
 const legend=node('div','kf-month-legend');
 for(const [key,name] of [['match','Матч'],['cup','Кубок'],['finished','Результат']]){
  const item=node('span','',name);item.dataset.event=key;legend.append(item);
 }
 detail.setAttribute('aria-live','polite');
 const arrow=(direction,label)=>{const b=button(direction<0?'‹':'›',()=>move(state.offset+direction),true);b.setAttribute('aria-label',label);return b;};
 bar.append(arrow(-1,'Предыдущий месяц'),node('strong','',first.toLocaleDateString('ru-RU',{year:'numeric',month:'long',timeZone:'UTC'})),button('Сегодня',()=>move(0),true),arrow(1,'Следующий месяц'));
 for(const title of ['Пн','Вт','Ср','Чт','Пт','Сб','Вс'])grid.append(node('small','',title));
 const picked=state.selected??today,selected=picked>=start&&picked<start+count?picked:start;
 for(let i=0;i<count;i++){
  const day=start+i,events=agenda.get(day)||[],b=button('',()=>{state.selected=day;redraw('[data-month-day="'+day+'"]');},true);
  b.dataset.monthDay=day;b.setAttribute('aria-pressed',String(day===selected));b.setAttribute('aria-label',gameDate(day)+' '+events.map(v=>v.label).join(', '));
  if(!i)b.style.gridColumnStart=String(lead+1);
  if(day===today)b.setAttribute('aria-current','date');
  b.append(node('b','',i+1));
  if(events.length){
   const {f,label}=events[0],opp=f.home&&f.away?club(f.home===world.mine?f.away:f.home):null;
   b.classList.add('has-game');
   b.dataset.event=f.hg!=null?'finished':['cup','super'].includes(f.type)?'cup':'match';
   const more=events.length>1?' +'+(events.length-1):'';
   b.title=gameDate(day)+' · '+label+(opp?' · '+opp.name:'')+more;
   b.setAttribute('aria-label',b.title+(more?' · '+events.slice(1).map(e=>e.label).join(', '):''));
   b.append(node('span','',label+more));
  }
  grid.append(b);
 }
 detail.append(node('strong','',gameDate(selected)),legend);
 for(const {f,label,open} of agenda.get(selected)||[])detail.append(calendarFixture(f,label,f.hg!=null?'finished':f.live?'playing':f.status||'scheduled',open));
 if(!agenda.has(selected))detail.append(node('span','muted','На эту дату нет матчей в расписании.'));
 root.append(bar,grid,detail);
}
function calendarMatchDate(at){
 return new Intl.DateTimeFormat('ru-RU',{timeZone:'Europe/Moscow',day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).format(new Date(at*1000))+' МСК';
}
function calendarFixture(f,kind,status,open){
 const row=node('article','kf-calendar-fixture'),when=node('div','kf-calendar-when'),main=node('div','kf-calendar-fixture-copy');
 row.dataset.status=status;
 when.append(tileIcon(status==='playing'?'futbol':status==='planned'?'hourglass-half':'flag'));
 const date=node('div','kf-calendar-fixture-date');
 if(f.day!=null)date.append(fixtureGameDate(f));
 else if(f.at)date.append(node('small','',calendarMatchDate(f.at)));
 else date.append(node('small','','Время уточняется'));
 when.append(date);
 main.append(node('small','kf-calendar-competition',kind),node('strong','',f.label));
 if(f.home&&f.away){
  const pair=node('div','kf-calendar-pair');
  pair.append(badge(club(f.home)),node('span','kf-calendar-versus','—'),badge(club(f.away)));
  main.append(pair);
 }
 row.append(when,main,node('span','kf-calendar-status',({finished:'Завершён',scheduled:'Назначен',playing:'Идёт матч',planned:'По плану'})[status]));
 if(open)row.append(button(status==='playing'?'Смотреть':'Открыть',open,true));
 return row;
}
function calendarSchedule(root){
 const fixtures=node('div','kf-calendar-items'),stages=node('div','kf-calendar-items');
 for(const youth of [false,true]){
  const {event,match:m,next}=clubFixture(youth,world.mine);
  if(!m)continue;
  const competition=youth?'Молодёжный состав U19':event.extra?'Дополнительный турнир':event.friendly?'Товарищеский матч':event.type==='league'?clubLeagueName(club(world.mine)):titles[event.type];
  fixtures.append(calendarFixture(next,competition,m.live?'playing':'scheduled',()=>navigateClub('matchday',youth)));
 }
 const upcoming=[[world.dashboard?.next,false],[world.dashboard?.youthNext,true]].filter(([fixture])=>fixture);
 upcoming.sort(([a],[b])=>(a.day??Number.MAX_SAFE_INTEGER)-(b.day??Number.MAX_SAFE_INTEGER));
 for(const [fixture,youth] of upcoming){
  const label=youth?'Молодёжный состав U19':fixture.extra?'Дополнительный турнир':fixture.type==='league'?clubLeagueName(club(world.mine)):titles[fixture.type];
  fixtures.append(calendarFixture(fixture,label,fixture.day!=null?'scheduled':'planned'));
 }
 if(world.mine){
  const my=node('section','kf-calendar-group');
  my.append(node('h3','','Ближайшие матчи клуба'));
  my.append(fixtures.childElementCount?fixtures:node('p','kf-calendar-empty','Следующий матч клуба ещё не назначен.'));
  tournamentInvites(my);root.append(my);
 }
 const other=node('section','kf-calendar-group');
 other.append(node('h3','','Кубки и стыковые матчи'));
 for(const f of (world.cupCalendar||[]).filter(f=>f.status!=='finished')){
  const open=f.type==='cup'||f.type==='super'?()=>navigateClub(f.type):null;
  stages.append(calendarFixture(f,titles[f.type]||'Турнир',f.status,open));
 }
 other.append(stages.childElementCount?stages:node('p','kf-calendar-empty','Расписание появится после запуска календаря.'));
 root.append(other);
}
function calendarResultDetails(event,played,competition){
 const key=String(event.id),detail=node('details','kf-calendar-result'),summary=node('summary','kf-calendar-result-head'),copy=node('div');
 const own=played.find(m=>m.home===world.mine||m.away===world.mine);
 copy.append(node('small','kf-calendar-competition',competition),node('strong','',event.label));
 const meta=node('div','kf-calendar-result-meta');
 if(event.day!=null)meta.append(fixtureGameDate({day:event.day,at:event.start}));
 else if(event.start)meta.append(node('time','',calendarMatchDate(event.start)));
 if(own)meta.append(node('strong','kf-calendar-result-score',score(own)));
 else meta.append(node('small','muted',String(played.length)+' матчей'));
 summary.append(tileIcon(event.type==='league'?'futbol':'trophy'),copy,meta,node('span','kf-calendar-chevron','›'));detail.append(summary);
 const list=node('div','kf-calendar-result-matches');
 const draw=()=>{
  if(list.childElementCount)return;
  for(const m of played)list.append(match(m));
 };
 detail.open=matchCalendarState.expanded.has(key);
 if(detail.open)draw();
 detail.addEventListener('toggle',()=>{
  if(detail.open){matchCalendarState.expanded.add(key);draw();}
  else matchCalendarState.expanded.delete(key);
 });
 detail.append(list);return detail;
}
function calendarResults(root,redraw){
 const state=matchCalendarState,filter=node('div','kf-calendar-filters'),label=node('label','','Соревнование'),select=node('select');
 for(const [key,name] of [['all','Все соревнования'],['league','Чемпионат'],['youth','Чемпионат U19'],['cup','Кубок KH'],['super','Суперкубок'],['playoff','Стыковые матчи'],['extra','Дополнительные турниры']]){
  const option=node('option','',name);option.value=key;select.append(option);
 }
 select.setAttribute('aria-label','Соревнование');select.value=state.competition;
 select.onchange=()=>{state.competition=select.value;state.limit=12;redraw('select');};
 label.append(select);filter.append(label);
 if(world.mine){
  const scope=node('label','kf-calendar-scope','Только мой клуб'),check=node('input');check.type='checkbox';check.checked=state.onlyClub;
  check.onchange=()=>{state.onlyClub=check.checked;state.limit=12;redraw('input');};
  scope.prepend(check);filter.append(scope);
 }
 root.append(filter);
 const source=state.competition==='youth'?(world.youthRounds||[]).map((matches,i)=>({id:'u19-'+i,type:'league',label:'Тур '+(i+1),matches})):world.results.filter(e=>!e.friendly);
 const results=[];
 for(const event of [...source].reverse()){
  const kind=event.extra?'extra':event.type;
  if(!['all','youth',kind].includes(state.competition))continue;
  const played=state.onlyClub&&world.mine?event.matches.filter(m=>m.home===world.mine||m.away===world.mine):event.matches;
  if(!played.length)continue;
  const competition=state.competition==='youth'?'Чемпионат U19':event.extra?'Дополнительный турнир':titles[event.type];
  results.push({event,played,competition});
 }
 const list=node('section','kf-calendar-items');
 for(const {event,played,competition} of results.slice(0,state.limit))list.append(calendarResultDetails(event,played,competition));
 root.append(results.length?list:node('p','kf-calendar-empty','По выбранным условиям матчей пока нет.'));
 if(results.length>state.limit)root.append(button('Показать ещё',()=>{state.limit+=12;redraw();},true));
 if(state.competition==='playoff'||state.competition==='all')playoffHistory(root);
}
function matches(){
 const state=matchCalendarState,c=world.calendar,root=node('section','kf-calendar-workspace');
 const hero=node('div','kf-calendar-hero'),heading=node('div','kf-calendar-heading'),copy=node('div'),date=node('h2','',gameDate(c?.day??0,c));
 date.dataset.gameDate='';
 const status=c?.status||'stopped';
 hero.dataset.status=status;
 copy.append(node('small','kf-calendar-competition',({running:'Календарь запущен',paused:'Игровое время на паузе',stopped:'Календарь ещё не запущен'})[status]),date);
 heading.append(tileIcon('flag'),copy);
 const clocks=node('div','kf-calendar-clocks'),game=node('div'),clock=node('strong','',gameClock(c));
 clock.dataset.gameClock='';game.append(node('small','','Игровое время'),clock);clocks.append(game);
 if(c?.nextAt){
  const next=node('div'),count=node('strong','header-calendar-countdown',calendarRemaining(c.nextAt));
  count.dataset.gameBoundary='';next.append(node('small','','До нового дня'),count);clocks.append(next);
 }
 hero.append(heading,clocks);
 const tabs=node('div','kf-calendar-tabs'),body=node('div','kf-calendar-body');
 tabs.setAttribute('role','group');tabs.setAttribute('aria-label','Разделы календаря');
 const choices=[['month','Календарь','flag'],['schedule','Расписание','flag'],['results','Результаты','trophy']];
 if(world.mine)choices.push(['friendly','Товарищеские','futbol']);else if(state.tab==='friendly')state.tab='schedule';
 function redraw(focus){
  body.replaceChildren();
  body.dataset.view=state.tab;
  if(state.tab==='month')clubMonth(body,redraw);
  else if(state.tab==='schedule')calendarSchedule(body);
  else if(state.tab==='results')calendarResults(body,redraw);
  else if((world.friendlies||[]).length)friendlyCards(body);
  else body.append(node('p','kf-calendar-empty','Товарищеских матчей и приглашений пока нет.'));
  for(const b of tabs.children)b.setAttribute('aria-pressed',String(b.dataset.view===state.tab));
  if(focus)body.querySelector(focus)?.focus({preventScroll:true});
 }
 for(const [key,title,icon] of choices){
  const b=fixtureAction(title,icon,()=>{state.tab=key;redraw();},true);
  b.dataset.view=key;tabs.append(b);
 }
 root.append(hero,tabs,body);content.append(root);redraw();
}

async function logoFile(file){if(!file)throw Error('Выбери изображение.');if(!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>5*1024*1024)throw Error('Выбери PNG, JPEG или WebP до 5 МБ.');const b=await createImageBitmap(file);if(b.width<16||b.height<16||b.width>4096||b.height>4096){b.close();throw Error('Размер изображения: от 16 до 4096 пикселей.');}const canvas=document.createElement('canvas');canvas.width=canvas.height=144;const ctx=canvas.getContext('2d'),s=Math.min(144/b.width,144/b.height);ctx.drawImage(b,(144-b.width*s)/2,(144-b.height*s)/2,b.width*s,b.height*s);b.close();return canvas.toDataURL('image/webp',.8);}
const shopTypes={...Object.fromEntries(['psychologist','coach-reserve','coach-keeper','coach-main','coach-youth','club-manager'].map(role=>[role,{label:staffRoles[role].label,icon:staffRoles[role].icon,group:'staff'}])),logo:{label:'Эмблема',icon:'shield-halved',group:'services',tone:'service',unit:'Айдентика клуба'},rename:{label:'Название клуба',icon:'pen-to-square',group:'services',tone:'service',unit:'Название клуба'},avatar:{label:'Аватар менеджера',icon:'image-portrait',group:'services',tone:'profile',unit:'Внешний вид'},initials:{label:'Инициалы менеджера',icon:'signature',group:'services',tone:'profile',unit:'Имя в игре'},kit:{label:'Форма',icon:'shirt',group:'kits',tone:'kit',unit:'Игровая форма'},bundle:{label:'Набор',icon:'boxes-stacked',group:'kits',tone:'kit',unit:'Коллекция'},player:{label:'Футболист',icon:'futbol',group:'players'}};
let shopGroup='services',shopFundingOpen=false;
function tileIcon(icon){const mark=node('span','store-tile-icon');mark.setAttribute('aria-hidden','true');mark.style.setProperty('--store-icon','url("/assets/icons/'+icon+'.svg")');return mark;}
const shopNavLook={services:['wand-magic-sparkles','service'],kits:['shirt','kit'],staff:['people-group','training'],training:['dumbbell','training'],stadiums:['landmark','venue']};
function shopMark(icon,compact=false){
 const el=tileIcon(icon);el.classList.add('kf-shop-mark');if(compact)el.classList.add('kf-shop-mark-mini');el.setAttribute('aria-hidden','true');return el;
}
function shopCardHeading(top,icon,label){
 top.classList.add('kf-shop-card-top');top.append(shopMark(icon),node('span','kf-shop-eyebrow',label));
}
function entryForm(title,build,submit,options){const section=node('section','career-entry-form'),header=node('div','entry-page-heading'),heading=node('div'),back=button('← Назад',options.back||entryReturn,true);heading.append(node('p','eyebrow','KHAIB FOOTBALL / НАЧАЛО КАРЬЕРЫ'),node('h1','',title));header.append(heading,back);const f=node('form','store-form'),error=node('p','entry-form-error');error.setAttribute('role','alert');build(f);const ok=node('button','button entry-next',options.submit||'Подтвердить');ok.type='submit';const actions=node('div','entry-form-actions'),switchAccount=f.querySelector('.entry-account-switch');if(switchAccount)actions.append(switchAccount);actions.append(ok);f.append(error,actions);f.onsubmit=async e=>{e.preventDefault();if(ok.disabled)return;ok.disabled=true;back.disabled=true;error.textContent='';try{if(!await submit(f))error.textContent='Операция не завершена. Проверь статус и повтори.';}catch(e){error.textContent=e.message;}finally{ok.disabled=false;back.disabled=false;}};section.dataset.entryKind=entryPage==='create'?'founder':f.querySelector('.entry-credentials-grid')?(f.querySelector('.entry-profile-preview')?'register':'login'):'contract';section.append(header,f);content.replaceChildren(section);document.title=title+' — KHAIB FOOTBALL';window.scrollTo(0,0);}
function storeDialog(title,build,submit,options={}){if(options.entry&&entryPage){entryForm(title,build,submit,options);return;}const old=$('store-dialog');if(old?.open)return;old?.remove();const d=node('dialog','squad-player-dialog store-dialog');d.id='store-dialog';if(options.entry)d.classList.add('career-entry-dialog');const header=node('div','squad-popup-head'),heading=node('strong','',title),close=button('×',()=>d.close(),true);heading.id='store-dialog-title';d.setAttribute('aria-labelledby',heading.id);close.setAttribute('aria-label','Закрыть окно');header.append(tileIcon(workIcons[tab]||'clipboard-list'),heading,close);const f=node('form','store-form'),error=node('p','kf-form-error');error.setAttribute('role','alert');build(f);const ok=node('button','button',options.submit||'Подтвердить');ok.type='submit';if(options.submit==='Закрыть')ok.classList.add('window-close-danger');let cancel=null;if(options.appointment)d.classList.add('coach-appointment-dialog');else d.classList.add('kf-action-dialog');const actions=node('div',options.appointment?'coach-appointment-actions':'kf-action-buttons');if(options.submit!=='Закрыть'){cancel=button('Отмена',()=>d.close(),true);actions.append(cancel);}actions.append(ok);f.append(error,actions);d.addEventListener('cancel',e=>{if(ok.disabled)e.preventDefault();});if(f.querySelector('.staff-candidate-grid,.kit-editor-grid,.creator-design-layout,.creator-editor'))d.classList.add('store-dialog-wide');f.onsubmit=async e=>{e.preventDefault();if(ok.disabled)return;ok.disabled=true;error.textContent='';f.dataset.submitting='true';close.disabled=true;if(cancel)cancel.disabled=true;const original=ok.textContent;ok.textContent='Выполняется…';try{if(await submit(f))d.close();else error.textContent='Операция не завершена. Повторите попытку.';}catch(e){error.textContent=e.message;}finally{delete f.dataset.submitting;ok.disabled=false;ok.textContent=original;close.disabled=false;if(cancel)cancel.disabled=false;}};d.append(header,f);d.addEventListener('close',()=>d.remove());document.body.append(d);d.showModal();}
function storeField(form,label,type,value=''){const l=node('label','',label),i=node('input');i.type=type;i.value=value;l.append(i);form.append(l);return i;}
const KIT_PATTERNS=[['plain','Однотонная'],['stripe','Вертикальные'],['hoops','Горизонтальные'],['diagonal','Диагональ'],['split','Половины'],['sash','Лента'],['pinstripe','Тонкие линии'],['chevron','Шеврон']];
function clubKit(c,side='home'){const d=crestConfig(c),saved=c?.kits?.[side];return saved||{primary:side==='home'?d.primary:d.secondary,secondary:side==='home'?d.secondary:d.primary,pattern:'stripe'};}
function kitBackground(k){const a=crestColor(k.primary,'#254d38'),b=crestColor(k.secondary,'#eee8cd');return ({plain:a,stripe:'repeating-linear-gradient(90deg,'+a+' 0 22%,'+b+' 22% 36%)',hoops:'repeating-linear-gradient(0deg,'+a+' 0 20%,'+b+' 20% 35%)',diagonal:'repeating-linear-gradient(135deg,'+a+' 0 25%,'+b+' 25% 40%)',split:'linear-gradient(90deg,'+a+' 50%,'+b+' 50%)',sash:'linear-gradient(135deg,'+a+' 38%,'+b+' 38% 62%,'+a+' 62%)',pinstripe:'repeating-linear-gradient(90deg,'+a+' 0 18%,'+b+' 18% 22%)',chevron:'linear-gradient(135deg,transparent 38%,'+b+' 38% 48%,transparent 48%) left/50% 100% no-repeat,linear-gradient(225deg,transparent 38%,'+b+' 38% 48%,transparent 48%) right/50% 100% no-repeat,'+a})[k.pattern]||a;}
function paintKit(shirt,k){shirt.style.setProperty('--shirt-color',crestColor(k.primary,'#b6f66c'));shirt.style.background=kitBackground(k);return shirt;}
function kitShirt(k,number=''){return paintKit(node('span','restored-shirt kit-preview-shirt',number),k);}
const kitSideFallback=new Map();
function selectedClubKit(c){
 if(kitSideFallback.has(c.id))return kitSideFallback.get(c.id);
 try{return localStorage.getItem('kf-kit-side:'+c.id)==='away'?'away':'home';}catch{return 'home';}
}
function refreshPitchKits(c,side){
 const kit=clubKit(c,side);
 for(const shirt of document.querySelectorAll('.restored-pitch .restored-shirt'))paintKit(shirt,kit);
}
function setClubKitSide(c,side){
 try{localStorage.setItem('kf-kit-side:'+c.id,side);kitSideFallback.delete(c.id);}catch{kitSideFallback.set(c.id,side);}
 refreshPitchKits(c,side);
}
window.addEventListener('storage',e=>{
 if(!world?.mine||e.key!=='kf-kit-side:'+world.mine)return;
 const c=club(world.mine);kitSideFallback.delete(c.id);refreshPitchKits(c,selectedClubKit(c));
});
function kitSwitcher(c,onChange){let selected=selectedClubKit(c);const root=node('div','kit-switcher');root.setAttribute('role','group');root.setAttribute('aria-label','Комплект формы');const choices=[];for(const [side,label] of [['home','Домашняя'],['away','Выездная']]){const b=button('',()=>{selected=side;setClubKitSide(c,side);for(const [v,x] of choices)x.setAttribute('aria-pressed',String(v===side));onChange(side);},true);b.append(kitShirt(clubKit(c,side)),node('span','',label));b.setAttribute('aria-pressed',String(selected===side));choices.push([side,b]);root.append(b);}return root;}
function kitUses(inv){return Math.max(0,Number(inv?.services?.kit??(inv?.kits?.['kit-classic']?1:0)));}
function serviceUses(type){const inv=world.store?.inventory||{};return type==='logo'?inv.logos||0:type==='kit'?kitUses(inv):inv.services?.[type]||0;}
const clubStyleLabels={kit:'Настроить форму',logo:'Изменить эмблему',rename:'Изменить название клуба'};
const stylePromptKey='kf-seen-club-style-approvals';
const seenStyleApprovals=new Set();
try{for(const id of JSON.parse(localStorage.getItem(stylePromptKey)||'[]'))seenStyleApprovals.add(id);}catch{}
function canUseClubStyle(type){return !!world?.mine&&!!clubStyleLabels[type]&&(type!=='rename'||!!world.store?.president);}
function markStyleApprovalsSeen(type){
 for(const q of world.store?.leadership?.requests||[])if(q.status==='approved'&&q.service===type)seenStyleApprovals.add(q.id);
 try{localStorage.setItem(stylePromptKey,JSON.stringify([...seenStyleApprovals].slice(-120)));}catch{}
}
function showApprovedClubStyle(){
 if(document.hidden||!world?.mine||entryPage||boardSelection||document.querySelector('dialog[open]:not(.shared-career-window)')||trainingData().blocked)return;
 const q=[...(world.store?.leadership?.requests||[])].reverse().find(x=>x.status==='approved'&&!seenStyleApprovals.has(x.id)&&canUseClubStyle(x.service)&&serviceUses(x.service)>0);
 if(q)applyStoreService(q.service);
}
document.addEventListener('close',()=>setTimeout(showApprovedClubStyle,0),true);
function managerPortrait(c){if(world.manager?.profileAvatar){const img=node('img','manager-portrait-image');img.src=world.manager.profileAvatar;img.alt='Личный аватар';return img;}if(!world.store?.employment?.job&&c?.managerAvatar){const img=node('img','manager-portrait-image');img.src=c.managerAvatar;img.alt='Аватар менеджера';return img;}if(/^manager-([1-9]|1[0-6])$/.test(headerProfile?.avatar||''))return entryAvatar(headerProfile.avatar,careerRole()!=='coach');return tileIcon('chess-knight');}
function openKitEditor(){if(!serviceUses('kit'))return;const c=club(world.mine),draft={home:{...clubKit(c,'home')},away:{...clubKit(c,'away')}};storeDialog('Конструктор формы Classic',f=>{const layout=node('div','kit-editor-grid');for(const [side,title] of [['home','Домашняя форма'],['away','Выездная форма']]){const card=node('section','kit-editor-card'),preview=node('div','kit-editor-preview'),shirt=kitShirt(draft[side],'10'),patterns=node('div','kit-pattern-grid'),controls=node('div','kit-editor-colors');preview.append(shirt);card.append(node('h3','',title),preview);const sync=()=>{paintKit(shirt,draft[side]);for(const b of patterns.children){b.setAttribute('aria-pressed',String(b.dataset.pattern===draft[side].pattern));paintKit(b.firstChild,{...draft[side],pattern:b.dataset.pattern});}};for(const [pattern,label] of KIT_PATTERNS){const b=button('',()=>{draft[side].pattern=pattern;sync();},true);b.dataset.pattern=pattern;b.append(kitShirt({...draft[side],pattern}),node('small','',label));patterns.append(b);}const primary=creatorColor(controls,'Основной цвет',draft[side].primary,()=>{draft[side].primary=primary.value;sync();}),secondary=creatorColor(controls,'Второй цвет',draft[side].secondary,()=>{draft[side].secondary=secondary.value;sync();});card.append(patterns,controls);layout.append(card);sync();}f.append(layout,node('p','muted small','Одна покупка сохраняет оба комплекта. После сохранения для нового изменения потребуется ещё один Classic.'));},()=>act('service',{type:'kit',...draft}),{submit:'Сохранить оба комплекта'});$('store-dialog')?.classList.add('kit-editor-dialog');}
function openCrestService(){
 const c=club(world.mine),initial=crestConfig(c);let mode='design',file,config,section='shape';
 storeDialog('Смена эмблемы клуба',f=>{
  const tabs=node('div','kf-crest-mode kf-segmented'),pages=node('div','kf-crest-options kf-segmented');
  const designer=node('div','manager-crest-editor'),preview=node('div','manager-crest-preview'),controls=node('div','manager-crest-controls'),colors=node('div','creator-colors');
  const areas=new Map();
  function area(key){const el=node('div','kf-crest-area');areas.set(key,el);controls.append(el);return el;}
  const redraw=()=>{if(config)preview.replaceChildren(crestArtwork({name:c.name,crest:config()}));};
  const shape=creatorChoice(area('shape'),'Форма',CREST_SHAPES,initial.shape,(b,a)=>b.append(crestArtwork({name:c.name,crest:{...initial,shape:a[0]}},true),node('small','',a[1])),redraw,'creator-shape-options');
  const pattern=creatorChoice(area('pattern'),'Рисунок',CREST_PATTERNS,initial.pattern,(b,a)=>b.append(crestArtwork({name:c.name,crest:{...initial,pattern:a[0]}},true),node('small','',a[1])),redraw,'creator-pattern-options');
  const primary=creatorColor(colors,'Основной',initial.primary,redraw),secondary=creatorColor(colors,'Второй',initial.secondary,redraw),ink=creatorColor(colors,'Символ',initial.ink,redraw),border=creatorColor(colors,'Обводка',initial.border,redraw);
  area('colors').append(colors);
  const symbol=creatorSymbolPicker(area('symbol'),initial,redraw,()=>crestInitials(c));
  config=()=>({shape:shape.value,pattern:pattern.value,primary:primary.value,secondary:secondary.value,ink:ink.value,border:border.value,symbol:symbol.value,letterText:symbol.letterText,letterFont:symbol.letterFont});
  function sync(){
   const design=mode==='design';designer.hidden=pages.hidden=!design;upload.hidden=design;
   for(const [key,panel] of areas)panel.hidden=key!==section;
   for(const b of tabs.children)b.setAttribute('aria-pressed',String(b.dataset.value===mode));
   for(const b of pages.children)b.setAttribute('aria-pressed',String(b.dataset.value===section));
  }
  for(const [key,title,icon] of [['design','Конструктор','shield-halved'],['upload','Своё изображение','star']]){
   const b=button('',()=>{mode=key;sync();},true);b.dataset.value=key;b.append(tileIcon(icon),node('span','',title));tabs.append(b);
  }
  for(const [key,title] of [['shape','Форма'],['pattern','Рисунок'],['colors','Цвета'],['symbol','Символ']]){
   const b=button(title,()=>{section=key;sync();},true);b.dataset.value=key;pages.append(b);
  }
  designer.append(preview,controls);
  const upload=node('div','kf-crest-upload'),uploaded=node('div','manager-upload-preview');
  file=storeField(upload,'Изображение','file');file.accept='image/png,image/jpeg,image/webp';
  upload.append(uploaded,node('p','muted small','PNG, JPEG или WebP до 5 МБ.'));
  file.onchange=async()=>{try{const img=node('img');img.src=await logoFile(file.files[0]);uploaded.replaceChildren(img);}catch(e){uploaded.textContent=e.message;}};
  f.append(tabs,pages,designer,upload);sync();redraw();
 },async()=>act('crest',mode==='upload'?{mode:'upload',logo:await logoFile(file.files[0])}:{mode:'design',crest:config()}),{submit:'Сохранить эмблему'});
 $('store-dialog')?.classList.add('manager-crest-dialog','kf-crest-wide');
}


function applyStoreService(type){if(clubStyleLabels[type]){if(!canUseClubStyle(type)||serviceUses(type)<1)return;markStyleApprovalsSeen(type);}if(type==='kit'){openKitEditor();return;}if(type==='logo'){openCrestService();return;}const c=club(world.mine);let field,mode,color,file;storeDialog(shopTypes[type].label,f=>{if(type==='logo'){mode=node('select');for(const [v,t] of [['upload','Своя эмблема'],['standard','Стандартная эмблема']]){const o=node('option','',t);o.value=v;mode.append(o);}f.append(mode);file=storeField(f,'Изображение','file');file.accept='image/png,image/jpeg,image/webp';color=storeField(f,'Цвет','color',c.color);const update=()=>{file.parentElement.hidden=mode.value!=='upload';color.parentElement.hidden=mode.value!=='standard';};mode.onchange=update;update();}else if(type==='avatar'){field=storeField(f,'Изображение профиля','file');field.accept='image/png,image/jpeg,image/webp';field.required=true;const preview=node('div','manager-upload-preview');preview.append(managerPortrait(c));f.append(preview);field.onchange=async()=>{try{const img=node('img');img.src=await logoFile(field.files[0]);preview.replaceChildren(img);}catch(e){preview.textContent=e.message;}};}else{field=storeField(f,type==='rename'?'Новое название':'Имя, фамилия или инициалы','text',type==='rename'?c.name:c.managerInitials||'');field.required=true;field.maxLength=type==='rename'?40:24;}f.append(node('p','muted small','Будет использована одна приобретённая услуга.'));},async()=>{if(type==='logo')return act('crest',mode.value==='upload'?{mode:'upload',logo:await logoFile(file.files[0])}:{mode:'standard',color:color.value});if(type==='avatar')return act('service',{type,image:await logoFile(field.files[0])});return act('service',{type,...(type==='rename'?{name:field.value}:{initials:field.value})});});}
const paymentLabels={creating:'Создаётся',pending:'Ожидает оплаты',canceled:'Отменён',test_ok:'Тест успешно завершён',credited:'Средства зачислены',paid_review:'Требует проверки'};
let payStatus=null,payBusy=false,payError='',returnOrder=/^[a-f0-9]{32}$/.test(params.get('order')||'')?params.get('order'):null;
async function paymentApi(action,data=null){
 const options=data?{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({...data,csrf})}:{};
 const {ok,data:x}=await onlineJson('/api/payments.php?action='+encodeURIComponent(action),options,25000);
 if(!ok||!x.ok)throw Error(x.error||'Платёжный сервис недоступен');
 return x;
}
async function paymentLoad(){
 if(payBusy||!authenticated)return;
 payBusy=true;try{payStatus=await paymentApi('status');payError='';}
 catch(e){payError=e instanceof SyntaxError?'Платёжный сервис временно недоступен. Повторите попытку позже.':e.message;}finally{payBusy=false;drawPayments($('payment-packs'));}
}
async function checkPayment(id){
 if(payBusy)return;payBusy=true;
 try{
  const x=await paymentApi('check',{order:id});payError=paymentLabels[x.order.status]||'Статус обновлён';
  if(x.order.status==='credited')await refresh(true);
  payStatus=await paymentApi('status');
 }catch(e){payError=e.message;}finally{payBusy=false;drawPayments($('payment-packs'));}
}
function buyKC(p,target='club'){
 const personal=target==='personal';if(!payStatus?.enabled||payBusy)return;
 const clubId=world.mine,rate=personal?(world.economy?.salaryPerKC||5):1;
 if(personal&&clubId&&careerRole()!=='coach')return;
 if(!personal&&(!clubId||!world.store?.canTopUp))return;
 const order=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join(''),credited=p.kc*rate;
 const balance=personal?Number(world.manager?.wallet||0):Number(world.store.wallet||0);let email;
 storeDialog(personal?'Пополнение личного счёта':'Пополнение бюджета клуба',f=>{
  const details=node('section','kc-checkout');
  for(const [name,value] of [
   ['Получатель',personal?'Личный счёт тренера':club(clubId).name],
   ['Будет зачислено',personal?stadiumNumber(credited)+' личных ед.':marketMoney(credited)],
   ['Баланс после покупки',personal?stadiumNumber(balance+credited)+' личных ед.':marketMoney(balance+credited)],
   ['К оплате',p.rub.toLocaleString('ru-RU')+' ₽']
  ]){const row=node('div');row.append(node('span','',name),node('strong','',value));details.append(row);}
  f.append(details,node('p','muted small',payStatus.mode==='test'?'Тестовый режим. Деньги не спишутся и баланс не изменится.':personal?'Разовый платёж через ЮKassa. Личные средства поступят на счёт тренера и могут использоваться для персонализации и основания собственного клуба.':'Разовый платёж через ЮKassa. KC поступят в бюджет клуба. Вывод игровых средств недоступен.'));
  email=storeField(f,'Электронная почта для чека','email');email.required=true;email.maxLength=200;email.autocomplete='email';
 },async()=>{
  if(personal){if(world.mine&&careerRole()!=='coach')throw Error('Личный счёт тренера недоступен для этой должности.');}
  else if(world.mine!==clubId||!world.store?.canTopUp)throw Error('Клуб или права на пополнение изменились. Открой магазин заново.');
  const payload={order,target,kc:p.kc,package:p.id,rub:p.rub,email:email.value.trim()};
  if(personal)payload.rate=rate;else payload.club=clubId;
  const x=await paymentApi('create',payload);
  payStatus={...payStatus,orders:[x.order,...(payStatus.orders||[]).filter(o=>o.id!==order)]};
  payError='Вернись в игру после оплаты. Статус обновится автоматически или по кнопке «Проверить».';drawPayments($('payment-packs'),target);
  if(x.order.url)location.assign(x.order.url);else if(!payBusy)setTimeout(()=>checkPayment(order),100);
  return true;
 },{submit:payStatus.mode==='test'?'Перейти к тестовой оплате':'Оплатить '+p.rub.toLocaleString('ru-RU')+' ₽ через ЮKassa'});
}
let kcChoice=0,kcOwner=null;
function kcQuote(prices,amount){
 if(!Number.isSafeInteger(amount)||!prices.length||amount<prices[0].kc||amount>100000)return null;
 const i=prices.findIndex(p=>amount<=p.kc);if(i===-1)return null;const to=prices[i];if(amount===to.kc)return to;const from=prices[i-1];
 return {id:'custom',kc:amount,rub:from.rub+Math.ceil((amount-from.kc)*(to.rub-from.rub)/(to.kc-from.kc))};
}
function kcPicker(root,enabled,test,target='club'){
 const personal=target==='personal',factor=personal?(world.economy?.salaryPerKC||5):1,prices=world.economy?.packages||[],minimumKC=prices[0]?.kc,maximumKC=Math.min(100000,prices.at(-1)?.kc||0);
 if(!minimumKC||maximumKC<=minimumKC){root.append(node('p','kc-pay-note','Тарифы обновляются. Открой магазин ещё раз.'));return;}
 const owner=target+':'+(world.mine||'free')+':'+factor;if(kcOwner!==owner||!kcQuote(prices,kcChoice)){kcOwner=owner;kcChoice=minimumKC;}
 const minimum=minimumKC*factor,maximum=maximumKC*factor,format=n=>Number(n||0).toLocaleString('ru-RU'),labelAmount=n=>personal?format(n)+' личных ед.':marketMoney(n),toDisplay=n=>n*factor;
 const branded=root.dataset.shopTone==='funding';
 const shell=node('section','kc-picker'),editor=node('div','kc-pick-body'),summary=node('section','kc-total'),title=node('div','kc-quantity');
 const label=node('label','',personal?'Сколько личных ед. зачислить?':'Сколько KC зачислить?'),amount=node('input','kc-amount');
 amount.type='number';amount.min=minimum;amount.max=maximum;amount.step=factor;amount.inputMode='numeric';amount.id='kc-amount';label.htmlFor=amount.id;amount.value=toDisplay(kcChoice);
 const inputBox=node('div','kc-input-box');inputBox.append(amount,node('span','',personal?'ед.':'KC'));title.append(label,inputBox);
 const range=node('input','kc-range');range.type='range';range.min=minimum;range.max=maximum;range.step=factor;range.value=toDisplay(kcChoice);range.setAttribute('aria-label',personal?'Количество личных средств':'Количество игровых монет KC');
 const scale=node('div','kc-scale');scale.append(node('span','',labelAmount(minimum)),node('span','',labelAmount(maximum)));
 const presets=node('div','kc-presets');presets.setAttribute('role','group');presets.setAttribute('aria-label','Быстрый выбор суммы пополнения');
 const buttons=prices.map(p=>{const b=node('button','kc-preset');b.type='button';if(branded)b.append(shopMark('coins',true));b.append(node('strong','',labelAmount(toDisplay(p.kc))),node('small','',format(p.rub)+' ₽'));b.onclick=()=>choose(toDisplay(p.kc));presets.append(b);return b;});
 const note=node('div','kc-rate');note.id='kc-rate';amount.setAttribute('aria-describedby',note.id);
 editor.append(title,range,scale,presets,note);
 const seal=node('div','kc-seal'),coin=node('img','kc-bank-coin');coin.src='/assets/khaib-coin-2026.webp';coin.alt='';seal.append(coin);
 const receive=node('strong','kc-receive'),after=node('span','kc-after'),due=node('strong','kc-due');
 const recap=node('div','kc-recap');recap.setAttribute('aria-live','polite');recap.append(node('small','','К зачислению'),receive,after);
 const pay=button(test?'Проверить оплату':personal?'Пополнить личный счёт':'Пополнить бюджет клуба',()=>{const value=amount.valueAsNumber,kc=value/factor,p=Number.isSafeInteger(value)&&Number.isSafeInteger(kc)?kcQuote(prices,kc):null;if(p&&!pay.disabled)buyKC(p,target);});
 pay.classList.add('kc-next');const bill=node('div','kc-bill'),billLabel=node('span','kf-shop-bill-label');if(branded)billLabel.append(shopMark('credit-card',true));billLabel.append(node('span','','К оплате'));bill.append(billLabel,due);
 summary.append(seal,recap,bill,pay);shell.append(editor,summary);root.append(shell);
 function choose(value,typing=false){
  const valid=Number.isSafeInteger(value)&&value>=minimum&&value<=maximum&&value%factor===0,kc=valid?value/factor:NaN,p=valid?kcQuote(prices,kc):null;
  const balance=personal?Number(world.manager?.wallet||0):Number(world.store?.wallet||0),over=p&&balance+value>100000000;
  const allowed=personal?(!world.mine||careerRole()==='coach'):!!world.store?.canTopUp;
  pay.disabled=!p||!!over||!enabled||payBusy||!allowed;amount.setAttribute('aria-invalid',String(!p||!!over));
  for(let i=0;i<buttons.length;i++)buttons[i].setAttribute('aria-pressed',String(prices[i].kc===kc));
  if(!p){note.textContent='Введи целую сумму от '+labelAmount(minimum)+' до '+labelAmount(maximum)+'.';receive.textContent='—';after.textContent='Проверь количество';due.textContent='—';return;}
  kcChoice=kc;range.value=value;if(!typing)amount.value=value;range.style.setProperty('--kc-fill',100*(value-minimum)/(maximum-minimum)+'%');range.setAttribute('aria-valuetext',labelAmount(value));
  receive.textContent='+ '+labelAmount(value);due.textContent=format(p.rub)+' ₽';
  after.textContent=(personal?'На личном счёте будет ':'В бюджете клуба будет ')+(personal?format(balance+value)+' личных ед.':marketMoney(balance+value));
  const saving=Math.floor(100*(1-(p.rub*minimumKC)/(prices[0].rub*kc))+1e-8);
  note.textContent=over?'Сумма превысит лимит баланса.':personal?'Курс: 1 KC = '+factor+' личных ед.'+(saving>0?' · на '+saving+'% выгоднее первого пакета.':'.'):(saving>0?'На '+saving+'% дешевле за 1 KC, чем в первом пакете.':'Выбери пакет или введи своё количество KC.');
  pay.textContent=test?'Тестовая оплата':personal?'Пополнить личный счёт':'Пополнить бюджет клуба';
 }
 amount.addEventListener('input',()=>choose(amount.valueAsNumber,true));range.addEventListener('input',()=>choose(range.valueAsNumber));choose(toDisplay(kcChoice));
}
function paymentAmountText(o){const amount=Number(o.amount??o.kc??0),unit=o.unit==='ед.'?' личных ед.':' KC';return stadiumNumber(amount)+unit;}
function drawPayments(root,target=null){
 if(!root)return;root.replaceChildren();target=target||root.dataset.paymentTarget||'club';root.dataset.paymentTarget=target;
 const branded=root.dataset.shopTone==='funding',personal=target==='personal',enabled=payStatus?.enabled,head=node('div','store-heading'),test=payStatus?.mode==='test';
 const title=node('h3','',personal?'Покупка личных средств':'Покупка клубных монет');
 if(branded){const heading=node('div','kf-shop-funding-title');heading.append(shopMark('coins'),title);head.append(heading);}else head.append(title);
 head.append(node('span','tag',enabled?(test?'Тестовый режим':'ЮKassa · ₽'):!payStatus&&!payError?'Проверяем подключение…':'Оплата недоступна'));root.append(head);
 if(payError)root.append(node('p','kc-pay-note',payError));
 kcPicker(root,enabled,test,target);
 if(personal&&world.mine&&careerRole()!=='coach')root.append(node('p','kc-pay-note','Личный счёт доступен для пополнения свободному специалисту или тренеру.'));
 else if(!personal&&!world.store?.canTopUp)root.append(node('p','kc-pay-note','Пополнить бюджет клуба может менеджер или президент.'));
 else if(!enabled&&payStatus)root.append(node('p','kc-pay-note','Приём платежей временно отключён.'));
 else if(enabled)root.append(node('p','muted small',test?'Тестовый режим. Денежных списаний и зачисления нет.':personal?'Личные средства используются для персонализации и основания собственного клуба. Вывод средств недоступен.':'Разовая покупка за рубли. KC поступают в бюджет клуба для развития команды. Вывод KC недоступен.'));
 if(!enabled&&!payBusy&&(payStatus||payError))root.append(button('Обновить статус',paymentLoad,true));
 const orders=(payStatus?.orders||[]).filter(o=>(o.target||'club')===target);
 if(orders.length){
  root.append(node('h3','','История покупок'));
  for(const o of orders){
   const row=node('div','shared-job kc-purchase-row');if(branded)row.append(shopMark('receipt',true));row.append(node('strong','',paymentAmountText(o)+' · '+o.rub+' ₽'),node('small','muted',(paymentLabels[o.status]||o.status)+(o.mode==='test'?' · тест':'')));
   if(enabled&&o.url&&o.mode===payStatus.mode){const link=node('a','button secondary compact','Продолжить оплату');link.href=o.url;row.append(link);}
   if(enabled&&['creating','pending','paid_review'].includes(o.status)&&o.mode===payStatus.mode)row.append(button('Проверить',()=>checkPayment(o.id),true));
   root.append(row);
  }
 }
}
function checkPendingKC(){
 if(document.hidden||!authenticated||!['bank','shop','manager'].includes(tab)||!$('payment-packs')||payBusy||$('store-dialog')?.open)return;
 const target=$('payment-packs')?.dataset.paymentTarget||'club';const pending=payStatus?.orders?.find(o=>(o.target||'club')===target&&o.status==='pending'&&o.mode===payStatus.mode);
 if(pending)checkPayment(pending.id);
}
window.addEventListener('focus',checkPendingKC);
setInterval(()=>{if(!document.activeElement?.closest('.kc-picker'))checkPendingKC();},30000);

const staffSkillLabels={preparation:'Подготовка',motivation:'Мотивация',youth:'Работа с молодёжью',discipline:'Дисциплина',analysis:'Анализ',transfers:'Трансферы',budget:'Бюджет',personnel:'Персонал',reputation:'Репутация',finance:'Финансы',scouting:'Селекция',negotiation:'Переговоры',planning:'Планирование',tactics:'Тактика',selection:'Подбор состава',fitness:'Физподготовка',development:'Развитие'};
function careerRole(){return world.store?.profession||'manager';}
function coachBudgetHidden(){return careerRole()==='coach';}
function clubCanAfford(price){return coachBudgetHidden()||(world.store?.wallet??0)>=price;}
function clubRequestLimit(){return coachBudgetHidden()?100000000:(world.store?.wallet??0);}
function clubMoneyLabel(){return coachBudgetHidden()?'Накопленная зарплата':'Бюджет клуба';}
function clubMoneyText(){return coachBudgetHidden()?stadiumNumber(world.manager?.wallet):marketMoney(world.store?.wallet??0);}
function careerRoleLabel(){return ({coach:'Главный тренер',manager:'Менеджер',president:'Президент'})[careerRole()]||'Менеджер';}
function staffProfileCard(p,type,showSkills=true){const card=node('div','staff-candidate-profile'),head=node('div','staff-candidate-head'),portrait=node('div','staff-candidate-avatar'),info=node('div');portrait.append(entryAvatar(/^manager-(?:[1-9]|1[0-6])$/.test(p.avatar)?p.avatar:'manager-1',type==='club-manager'));info.append(node('strong','',p.name),node('small','muted',p.nationality+' · '+p.age+' лет'));head.append(portrait,info);if(staffRoles[type]){staffRoleCard(card,type);const role=staffRoleIcon(type);role.title=staffRoles[type].label;head.append(role);}card.append(head);for(const [key,val] of Object.entries(showSkills&&p.skills||{})){const row=node('div','staff-candidate-skill'),track=node('div','staff-skill-track'),fill=node('i');track.dataset.staffSkill=staffSkillBand(val);fill.style.width=val+'%';track.append(fill);row.append(node('small','',staffSkillLabels[key]||key),track,node('b','',val));card.append(row);}return card;}
function purchaseQuantity(f,unit,max){
 const box=node('div','purchase-quantity'),label=node('label','','Количество'),input=node('input'),controls=node('div','purchase-quantity-stepper'),total=node('strong');
 input.type='number';input.min=1;input.max=Math.max(1,max);input.step=1;input.value=1;input.required=true;
 input.setAttribute('aria-label','Количество');
 const update=()=>{total.textContent=marketMoney(unit*(Number(input.value)||0));minus.disabled=Number(input.value)<=1;plus.disabled=Number(input.value)>=Number(input.max);};
 const adjust=delta=>{input.value=Math.max(1,Math.min(Number(input.max),Number(input.value)+delta));update();};
 const minus=button('−',()=>adjust(-1),true),plus=button('+',()=>adjust(1),true);
 minus.setAttribute('aria-label','Уменьшить количество');plus.setAttribute('aria-label','Увеличить количество');
 input.addEventListener('input',update);controls.append(minus,input,plus);label.append(controls);
 const cost=node('div','purchase-quantity-total');cost.append(node('small','muted','Итого'),total);box.append(label,cost);f.append(box);update();
 return ()=>Number(input.value);
}
function staffHire(p){const direct=['coach-keeper','coach-youth','coach-reserve'].includes(p.type)&&!boardSelection&&!coachBudgetHidden();const list=world.store?.staffCandidates?.[p.id]||[];let selected=list[0]?.id;storeDialog('Выбор кандидата · '+staffShopTitle(p),f=>{f.append(node('p','muted small',direct?'Выбери специалиста. Он начнёт работу сразу после оплаты из бюджета клуба.':boardSelection?'Покупка из бюджета клуба после согласования.':'Выбери сотрудника. Переговоры займут 1–2 игровых дня. Оплата при подписании.'));const grid=node('div','staff-candidate-grid');for(const person of list){const b=node('button','staff-candidate-choice');b.type='button';b.setAttribute('aria-pressed',String(person.id===selected));b.append(staffProfileCard(person,p.type));b.onclick=()=>{selected=person.id;for(const x of grid.children)x.setAttribute('aria-pressed',String(x===b));};grid.append(b);}f.append(grid,node('strong','staff-approval-price','1 сотрудник · '+marketMoney(p.price)));},()=>{if(!selected)throw Error('Выбери кандидата.');return act('purchase',{product:p.id,expectedPrice:p.price,candidate:selected});},{submit:direct?'Нанять':boardSelection||coachBudgetHidden()?'Отправить заявку':'Начать переговоры'});}
function scoutApproverField(form){
 const label=node('label','','Кому отправить заявку'),select=node('select');
 select.required=true;
 const people=(world.store?.leadership?.people||[]).filter(p=>p.options?.['scout-shop']);
 for(const p of people.sort((a,b)=>Number(b.human)-Number(a.human)||(['manager','president'].indexOf(a.role)-['manager','president'].indexOf(b.role)))){
  const option=node('option','',p.label+(p.human?'':' · ИИ'));
  option.value=p.role;select.append(option);
 }
 label.append(select);form.append(label);
 return select;
}
async function scoutBoardRequest(to,action,selection){
 if(!to)throw Error('Открой «Скауты» заново, чтобы выбрать получателя.');
 const ok=await act('board-request',{to,kind:'scout-shop',action,selection});
 if(ok){boardFilter='outgoing';navigateClub('leadership');}
 return ok;
}
function scoutHiredCount(tier){const d=world.scoutNetwork;return Number(d?.hiredCounts?.[tier]??(d?.hired?.includes(tier)?1:0));}
function scoutCapacity(){const d=world.scoutNetwork;if(d?.slots)return d.slots;const staff=(d?.tiers||[]).reduce((n,t)=>n+scoutHiredCount(t.id),0);return {staff,free:Math.max(0,staff-(d?.missions||[]).filter(m=>m.status==='active'||m.startDay===d.day).length),instant:staff>=2};}
function scoutHireDialog(t){
 const needsApprover=careerRole()==='coach'&&!boardSelection;
 let to,quantity;
 storeDialog('Найм скаута',f=>{
  f.append(node('h3','','Скаут'),node('p','muted small','Найм оплачивается один раз. Каждый вылет стоит '+scoutFareRange(t)+' в зависимости от региона и страны.'));
  quantity=purchaseQuantity(f,t.hire,Math.min(100-scoutHiredCount(t.id),Math.floor(clubRequestLimit()/Math.max(1,t.hire))));
  if(needsApprover)to=scoutApproverField(f);
 },()=>{
  const selection={tier:t.id,price:t.hire,quantity:quantity()};
  return needsApprover?scoutBoardRequest(to.value,'scout-hire',selection):act('scout-hire',selection);
 },{submit:needsApprover||boardSelection?'Отправить заявку':'Нанять'});
}
function scoutShop(root){
 const network=world.scoutNetwork,t=network?.tiers?.find(t=>t.id===(network.hireOffer||'elite'));if(!t)return;
 const count=scoutHiredCount(t.id),total=network.tiers.reduce((n,x)=>n+scoutHiredCount(x.id),0),requesting=!!boardSelection||careerRole()==='coach';
 const card=node('article','store-tile kf-shop-specialist'),top=node('div','store-tile-top'),footer=node('div','store-tile-footer');
 staffStoreHeading(card,top,'scout');
 const buy=button(requesting?'Запросить найм':total?'Нанять ещё':'Нанять',()=>scoutHireDialog(t),false);
 buy.disabled=count>=100||!clubCanAfford(t.hire);
 footer.append(node('strong','store-price',marketMoney(t.hire)),buy);
 card.append(top,node('strong','store-title','Скаут'),node('p','store-description',scoutDuration(t)+' · вылет '+scoutFareRange(t)),node('small','scout-count-label','В штате: '+total));staffStorePreview(card,'scout');card.append(footer);root.append(card);
}
function personalFunding(target=content){
 const p=world.manager||{},rate=world.economy?.salaryPerKC||5,balance=Number(p.wallet||0),root=node('section','kf-personal-funding'),head=node('header','kf-personal-funding-head'),copy=node('div','kf-personal-funding-copy'),wallet=node('div','kf-personal-funding-wallet'),walletCopy=node('div','kf-personal-funding-wallet-copy');
 copy.append(node('small','kf-profile-kicker','ЛИЧНЫЕ СРЕДСТВА ТРЕНЕРА'),node('h3','','Пополнить личный счёт'),node('p','muted small','Средства зачисляются на твой аккаунт и сохраняются при смене клуба.'));
 walletCopy.append(node('small','','Личный счёт · зарплата тренера'),node('strong','',stadiumNumber(balance)+' ед.'));
 wallet.dataset.shopTone='funding';wallet.append(shopMark('wallet'),walletCopy);head.append(copy,wallet);root.append(head);
 if(!world.mine){
  const goal=Number(world.store?.founding?.minimum||25000),progress=Math.max(0,Math.min(100,balance/goal*100)),track=node('div','kf-personal-goal'),bar=node('div','kf-personal-goal-track'),fill=node('i'),goalCopy=node('div','kf-personal-goal-copy');
  fill.style.width=progress+'%';bar.append(fill);goalCopy.append(node('strong','','К собственному клубу'),node('small','',stadiumNumber(balance)+' / '+stadiumNumber(goal)+' личных ед.'));
  track.append(goalCopy,bar,node('p','muted small','Для основания клуба нужно накопить 25 000 личных ед. Стартовый бюджет формируется автоматически по текущему курсу 1 KC = '+rate+' ед.'));
  root.append(track);
 }
 const packs=node('section','kc-packages');packs.id='payment-packs';packs.dataset.paymentTarget='personal';packs.dataset.shopTone='funding';root.append(packs);target.append(root);
 drawPayments(packs,'personal');
 if(!payStatus&&!payBusy&&!payError&&!returnOrder)paymentLoad().then(checkPendingKC);
 return root;
}
function personalShop(target){
 const p=world.manager||{},rate=world.economy?.salaryPerKC||5,root=node('section','kf-personal-shop'),hero=node('header','kf-personal-shop-hero'),copy=node('div','kf-personal-shop-copy');
 copy.append(node('small','kf-profile-kicker','ЛИЧНЫЙ МАГАЗИН'),node('h2','','Магазин карьеры'),node('p','muted','Покупки действуют на аккаунт и сохраняются после назначения в другой клуб.'));
 hero.dataset.shopTone='funding';hero.append(shopMark('wallet'),copy);root.append(hero);
 personalFunding(root);
 const title=node('div','kf-personal-products-heading'),titleCopy=node('div');
 titleCopy.append(node('small','kf-profile-kicker','ПЕРСОНАЛИЗАЦИЯ'),node('h3','','Оформи свой профиль'),node('p','muted small','Внешний вид и имя менеджера доступны на всех этапах карьеры.'));
 title.append(titleCopy);root.append(title);
 const grid=node('div','kf-personal-shop-grid'),products=(world.store.shop||[]).filter(x=>['avatar','initials'].includes(x.type));
 for(const item of products){
  const cost=item.price*rate,enough=Number(p.wallet||0)>=cost,card=node('article','kf-personal-product'),top=node('div','kf-personal-product-top'),meta=node('div');
  const look=shopTypes[item.type];card.dataset.shopTone=look.tone;
  meta.append(node('small','kf-shop-eyebrow',look.unit),node('h3','',item.name));
  top.append(shopMark(look.icon),meta);
  const description=node('p','muted',item.description),price=node('div','kf-personal-product-price');
  price.append(node('strong','',stadiumNumber(cost)+' ед.'),node('span','',item.price+' KC'));
  const b=button(item.stock===0?'Нет в наличии':enough?'Купить и применить':'Пополнить счёт',()=>{
   if(!enough){root.querySelector('.kf-personal-funding')?.scrollIntoView({behavior:'smooth',block:'start'});return;}
   let value;storeDialog(item.name,f=>{
    f.append(node('p','muted','Стоимость: '+item.price+' KC / '+stadiumNumber(cost)+' личных ед.'));
    if(item.type==='avatar'){
     value=storeField(f,'Изображение','file');value.accept='image/png,image/jpeg,image/webp';value.required=true;
     const preview=node('div','manager-upload-preview');preview.append(managerPortrait(null));f.append(preview);
     value.onchange=async()=>{try{const im=node('img');im.src=await logoFile(value.files[0]);preview.replaceChildren(im);}catch(e){preview.textContent=e.message;}};
    }else{
     value=storeField(f,'Имя, фамилия или инициалы','text',p.profileInitials||[headerProfile?.name,headerProfile?.surname].filter(Boolean).join(' '));value.maxLength=24;value.required=true;
    }
   },async()=>act('profile-purchase',{product:item.id,expectedPrice:item.price,rate,...(item.type==='avatar'?{image:await logoFile(value.files[0])}:{initials:value.value.trim()})}),{submit:'Купить и применить'});
  });
  b.classList.add('kf-personal-product-action');b.disabled=item.stock===0;
  card.append(top,description,price,b);grid.append(card);
 }
 if(!products.length)grid.append(node('p','muted','Личные услуги пока недоступны.'));
 root.append(grid);target.append(root);
}
function shop(){
 const store=world.store;if(!store)return;
 boardSelectionNotice();
 const toolbar=node('div','store-toolbar'),tabs=node('div','store-categories');
 tabs.setAttribute('role','group');tabs.setAttribute('aria-label','Разделы магазина');
 const groups=[['services','Услуги'],['kits','Комплекты'],['staff','Персонал'],['training','Тренировки']];
 if(['academy','scouts','medics'].includes(shopGroup))shopGroup='staff';
 if(!boardSelection||boardSelection.to==='president')groups.push(['stadiums','Стадионы']);
 if(!groups.some(([key])=>key===shopGroup))shopGroup='services';
 for(const [id,label] of groups){
  const [icon,tone]=shopNavLook[id];
  const b=button('',()=>{
   const funding=content.querySelector('.store-topup');
   if(funding)shopFundingOpen=funding.open;
   shopGroup=id;render();
   content.querySelector('.store-categories [aria-pressed="true"]')?.focus({preventScroll:true});
  },shopGroup!==id);
  b.classList.add('kf-shop-tab');b.dataset.shopTab=id;b.dataset.shopTone=tone;b.setAttribute('aria-pressed',String(shopGroup===id));
  b.append(shopMark(icon,true),node('span','',label));tabs.append(b);
 }
 toolbar.append(tabs);
 if(world.mine){
  const balance=node('div','store-wallet-compact'),copy=node('span','kf-shop-wallet-copy');balance.dataset.shopTone='funding';
  copy.append(node('small','',clubMoneyLabel()),node('strong','',clubMoneyText()));balance.append(shopMark('wallet',true),copy);
  toolbar.append(balance);
 }
 content.append(toolbar);
 if(authenticated&&!boardSelection&&coachBudgetHidden())personalFunding(content);
 if(authenticated&&!boardSelection&&!coachBudgetHidden()&&world.store?.canTopUp){
  const funding=node('details','store-topup'),packs=node('section','kc-packages');
  if(params.get('order')&&new URLSearchParams(location.search).has('order'))shopFundingOpen=true;
  funding.open=shopFundingOpen;
  funding.ontoggle=()=>{if(funding.isConnected)shopFundingOpen=funding.open;};
  packs.id='payment-packs';packs.dataset.paymentTarget='club';packs.dataset.shopTone='funding';funding.dataset.shopTone='funding';
  const trigger=node('summary','kf-shop-funding-trigger');trigger.append(shopMark('coins',true),node('span','','Пополнить бюджет клуба'),shopMark('chevron-down',true));
  funding.append(trigger,packs);content.append(funding);
  drawPayments(packs,'club');if(!payStatus&&!payBusy&&!payError&&!returnOrder)paymentLoad();
 }
 if(shopGroup==='stadiums'){
  const s=world.stadium;
  if(s)content.append(stadiumCards(s,true));
  else content.append(node('p','muted small','Войди и выбери клуб, чтобы посмотреть доступные стадионы.'));
  return;
 }
 if(shopGroup==='training'){trainingShop(content);return;}
 const grid=node('div','store-grid'),inv=store.inventory||{};if(['services','kits'].includes(shopGroup))grid.classList.add('kf-shop-commerce-grid');for(const p of store.shop){const kind=shopTypes[p.type];if(singleStaffProducts[p.type]&&p.id!==singleStaffProducts[p.type])continue;if(!kind||shopGroup!==kind.group)continue;const card=node('article','store-tile'+(p.type==='player'?' store-player':'')),top=node('div','store-tile-top');if(kind.group==='staff'){staffStoreHeading(card,top,p.type);card.classList.add('club-manager-product');}else if(kind.tone){card.classList.add('kf-shop-commerce');card.dataset.shopTone=kind.tone;card.dataset.shopProduct=p.id;shopCardHeading(top,kind.icon,kind.unit);}else top.append(tileIcon(kind.icon),node('small','',kind.label));if(p.color){const color=node('span','store-kit-color');color.style.backgroundColor=p.color;color.setAttribute('aria-hidden','true');top.append(color);}const productTitle=p.player?playerName(p.player,'strong',p.name):node('strong','',kind.group==='staff'?kind.label:p.name);productTitle.classList.add('store-title');card.append(top,productTitle);if(p.player){card.dataset.tier=ratingTier(p.player.rating);card.append(playerNationality(p.player));const d=node('p','store-description');d.append(document.createTextNode(playerRole(p.player)+' · '+p.player.age+' лет · '),quality('strong','',p.player.rating),document.createTextNode(' / '),quality('strong','',p.player.potential));card.append(d);}else card.append(node('p','store-description',p.id==='kit-classic'?'Одна настройка домашней и выездной формы клуба.':p.description));const footer=node('div','store-tile-footer'),price=node('strong','store-price',p.price.toLocaleString('ru-RU')+' KC');const available=p.id==='kit-classic'?kitUses(inv):p.type==='logo'?inv.logos||0:inv.services?.[p.type]||0;const isCoach=p.type.startsWith('coach-'),team=p.type.slice(6),staffLocked=p.type==='club-manager'&&!store.president&&boardSelection?.to!=='president',staffOwned=p.type==='psychologist'?Object.values(store.psychologists||{}).some(Boolean):p.type==='club-manager'?!!(store.clubManager||store.employment?.staff?.manager):isCoach&&(singleStaffProducts[p.type]?!!(store.coaches?.[team]||team==='main'&&store.employment?.staff?.coach):(staffRank[store.coaches?.[team]?.tier]||0)>=(staffRank[p.tier]||1));const buy=button(staffLocked?'Только президенту':staffOwned?(singleStaffProducts[p.type]?'В штате':'Уже нанят / выше'):p.stock===0?'Нет в наличии':(p.type==='club-manager'||isCoach||p.type==='psychologist')?'Нанять':'Купить',()=>{if(['club-manager','coach-main','coach-youth','coach-keeper','coach-reserve'].includes(p.type)){staffHire(p);return;}let quantity;storeDialog(staffShopTitle(p),f=>{f.append(node('p','',marketMoney(p.price)+' за ед.'));const repeatable=p.id==='kit-classic'||['logo','rename','avatar','initials'].includes(p.type);quantity=purchaseQuantity(f,p.price,repeatable?Math.min(100,p.stock??100,Math.floor(clubRequestLimit()/Math.max(1,p.price))):1);},async()=>{const requesting=!!boardSelection,type=p.id==='kit-classic'?'kit':p.type,before=serviceUses(type);const ok=await act('purchase',{product:p.id,expectedPrice:p.price,quantity:quantity()});if(ok&&!requesting&&canUseClubStyle(type)&&serviceUses(type)>before){$('store-dialog')?.addEventListener('close',()=>{queueMicrotask(()=>applyStoreService(type));},{once:true});}return ok;},{submit:boardSelection||coachBudgetHidden()?'Отправить заявку':'Купить'});});buy.disabled=!world.mine||!clubCanAfford(p.price)||p.stock===0||staffLocked||staffOwned;footer.append(price,buy);if(kind.group==='staff')staffStorePreview(card,p.type);card.append(footer);if(available&&(['logo','rename','avatar','initials'].includes(p.type)||p.id==='kit-classic')){const service=p.id==='kit-classic'?'kit':p.type,brand=clubStyleLabels[service];const use=button((brand||'В настройках')+' · '+available,()=>brand||embedded?applyStoreService(service):navigateClub('manager'),true);if(service==='rename'&&!world.store.president){use.textContent='Изменит президент · '+available;use.disabled=true;}card.append(use);}else if(inv.kits?.[p.id]&&p.id!=='kit-classic')card.append(node('small','store-owned','В коллекции'));grid.append(card);}if(shopGroup==='staff'){if(world.academy)academyStaff(grid,world.academy,true,true);scoutShop(grid);doctorShop(grid);}if(!grid.children.length)grid.append(node('p','muted small','В этой категории пока нет товаров.'));content.append(grid);
 // Previously purchased entitlements remain usable if an administrator hides their product.
 if(world.mine){const offered=new Set(store.shop.map(p=>p.type));const available=['logo','rename','avatar','initials'].filter(t=>!offered.has(t)&&(t==='logo'?inv.logos:inv.services?.[t]));if(available.length){const row=node('div','store-categories');for(const t of available){const b=button(clubStyleLabels[t]||shopTypes[t].label,()=>clubStyleLabels[t]||embedded?applyStoreService(t):navigateClub('manager'),true);if(t==='rename'&&!world.store.president){b.textContent='Название изменит президент';b.disabled=true;}row.append(b);}content.append(row);}}
}
const skillNames={attack:'Атака',defense:'Защита',passing:'Пас',dribbling:'Дриблинг',pace:'Скорость',stamina:'Выносливость',keeping:'Вратарские навыки'};
function tournamentInvites(root){for(const t of world.extraTournaments||[]){if(t.status!=='open'||t.invitations?.[world.mine]!=='pending')continue;const card=node('article','inbox-card tournament-invitation');card.append(node('strong','','Приглашение · '+t.name),node('p','muted small',(t.format==='cup'?'Кубок':'Лига')+' · '+t.participants.length+'/'+t.limit+' клубов · Взнос '+marketMoney(t.entryFee||0)),node('p','muted small','Дополнительные матчи увеличивают усталость игроков.'),button('Участвовать',()=>storeDialog('Принять приглашение',f=>f.append(node('p','','Взнос: '+marketMoney(t.entryFee||0))),()=>act('extra-join',{id:t.id}))),button('Отказаться',()=>act('extra-decline',{id:t.id}),true));root.append(card);}}
function mailKind(m){
 const key=String(m.id||'').toLowerCase(),title=String(m.title||'').toLowerCase();
 if(key.startsWith('admin-account-')&&title.includes('подарок'))return ['gift','От администрации','gem'];
 if(m.scoutMission)return ['scout','Скауты','compass'];
 if(/финансовый кризис|не выплачена|банкрот|травм|расторгнут/.test(title)||/^(financial-warning|unpaid|bankruptcy)/.test(key))return ['warning','Важное','shield-halved'];
 if(/трансфер|покупк|аренд|обмен|переговор/.test(title)||/^(transfer|market|scout)/.test(key))return ['transfer','Трансферы','compass'];
 if(/контракт|назначени|президент|повышени|договор|возглавить|задача/.test(title)||/^(coach-start|contract|job|promotion|assigned-task)/.test(key))return ['career','Руководство клуба','crown'];
 if(/матч|турнир|сезон|чемпионат|кубок/.test(title)||/-(result|kickoff|soon)-/.test(key))return ['sport','Спортивные события','futbol'];
 if(/трениров|медицин|восстановл/.test(title))return ['training','Подготовка команды','heart'];
 if(/покупка kc|пополнение|банку|призов|зарплат|преми|бюджет/.test(title))return ['finance','Финансы','gem'];
 return ['general','Уведомление клуба','shield-halved'];
}
function confirmRemoval(title,message,action,id){return showGameNotice(message,{kind:'confirm',title,confirmLabel:'Подтвердить'}).then(ok=>ok&&act(action,{id}));}
function mailMark(m){const [kind,label,icon]=mailKind(m),mark=tileIcon(icon);mark.classList.add('career-mail-icon');mark.dataset.kind=kind;mark.setAttribute('aria-hidden','true');return mark;}
function mailPriority(m){
 if(['high','medium','normal'].includes(m.priority))return m.priority;
 const k=String(m.id||'').toLowerCase(),t=String(m.title||'').toLowerCase();
 if(/финансовый кризис|не выплачена|задолженность|банкрот|увольнен|расторгнут|решение администрации|травм|дисквалификац/.test(t)||/^(financial-warning|unpaid|bankruptcy|employment-end|leave-|admin-account-)/.test(k)&&!/подарок/.test(t))return 'high';
 if(/предложение|контракт|приглашение|повышение|переговор|задача|изменение опыта/.test(t)||/^(job-|employment-|promotion-|contract-)/.test(k))return 'medium';
 return 'normal';
}
function mailPriorityLabel(m){return ({high:'Важное',medium:'Требует внимания',normal:'Обычное'})[mailPriority(m)];}
function appendPlayingTime(form,mode){
 const text=playingTimeLabel(mode);
 if(!text)return;
 const label=node('label','kf-playing-time'),agree=node('input');agree.type='checkbox';agree.required=true;label.append(agree,node('span','',text));form.append(label);
}
function playingTimeLabel(mode){
 return ({starter:'Место в стартовом составе',rotation:'Стартовый состав через матч'})[mode]||'';
}
function contractPlayerCard(q,expanded=true){
 if(!q.playerProfile&&!q.profile)return q.staffProfile?staffProfileCard(q.staffProfile,world.store?.shop?.find(p=>p.id===(q.product||q.data?.product))?.type):null;
 const p=q.playerProfile||q.profile,card=node('div','kf-contract-player'),identity=node('div','market-online-identity'),info=node('div'),metrics=node('div','kf-contract-player-metrics');
 card.dataset.tier=ratingTier(p.rating);info.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет'),playerNationality(p));identity.append(quality('b','market-online-rating',p.rating),info);
 metrics.append(node('span','','Потенциал'),quality('strong','',p.potential));card.append(identity,metrics);
 if(expanded){const details=node('details','kf-contract-skills');details.append(node('summary','','Характеристики игрока'));const grid=node('div','market-online-skills');
  for(const [key,label] of Object.entries(skillNames)){if(p.skills?.[key]==null)continue;const row=node('div'),track=node('div','shared-overview-track'),fill=node('span');fill.style.width=p.skills[key]+'%';fill.dataset.tier=ratingTier(p.skills[key]);track.append(fill);row.append(node('span','',label),quality('b','',p.skills[key]),track);grid.append(row);}
  details.append(grid);card.append(details);
 }
 return card;
}
function approvalProfile(q){
 if(q.staffProfile)return staffProfileCard(q.staffProfile,world.store?.shop?.find(p=>p.id===(q.product||q.data?.product))?.type);
 if(!q.profile&&!q.playerProfile)return null;
 const p=q.profile||q.playerProfile,box=node('details','kf-approval-profile'),summary=node('summary');
 const text=node('span');text.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет · потенциал '+p.potential));
 summary.append(quality('b','market-online-rating',p.rating),text,node('span','kf-approval-chevron','›'));box.append(summary);
 const stats=node('div','market-online-skills');
 for(const [skill,label] of Object.entries(skillNames)){
  if(p.skills?.[skill]==null)continue;
  const row=node('div'),track=node('div','shared-overview-track'),fill=node('span');
  fill.style.width=p.skills[skill]+'%';fill.dataset.tier=ratingTier(p.skills[skill]);track.append(fill);
  row.append(node('span','',label),quality('b','',p.skills[skill]),track);stats.append(row);
 }
 box.append(stats);return box;
}
function mailActions(m,root,dialog){
 const id=String(m.id||''),wrap=node('section','kf-mail-actions');
 if(id.startsWith('tactic-proposal-')&&world.store?.president)wrap.append(button('Рассмотреть состав и тактику',()=>{dialog.close();managerSection='sport';navigateClub('manager');},true));
 function options(action,args,label,enabled=true){
  const actions=node('div','shared-home-actions');
  for(const [accept,title] of [[true,label],[false,'Отклонить']]){
   const b=button(title,async()=>{if(await act(action,{...args,accept})){const result=action==='contract-sign'?(world.store?.contracts||[]).find(q=>q.id===args.id):null;if(result?.status==='failed'){gameError(result.error||'Контракт не выполнен.');return;}dialog.close();}},!accept);
   b.disabled=accept&&!enabled;actions.append(b);
  }
  wrap.append(actions);
 }
 const token=id.match(/^(?:contract-(?:ready|start|signed|review)|employee-proposal)-([a-f0-9]{24})$/)?.[1];
 const q=(world.store?.contracts||[]).find(x=>x.id===token);
 if(q){
  wrap.append(node('span','kf-deal-type',transferDecisionTitle(q.direction)),node('strong','',staffContractTitle(q)+' · '+marketMoney(Math.abs(q.amount))),node('small','muted',q.status==='waiting'?'Готовность '+gameDate(q.due):({ready:'Готов к подписанию',signed:'Подписан',declined:'Отклонён',expired:'Срок истёк',failed:'Требуется новое согласование'})[q.status]||q.status));
  const card=approvalProfile(q);if(card)wrap.append(card);
  if(q.canReview)options('contract-review',{id:q.id},'Рекомендовать подписать');
  else if(q.canSign!==false&&['waiting','ready'].includes(q.status))options('contract-sign',{id:q.id},transferDecisionAccept(q.direction),q.status==='ready');
  if(q.status==='signed'&&q.signedTeam&&q.player)wrap.append(button('Найти игрока в составе',()=>{dialog.close();locateSignedPlayer(q.player,q.signedTeam==='youth');},true));
 }
 const staff=(world.store?.staffRequests||[]).find(x=>id==='staff-request-'+x.id&&x.status==='pending');
 if(staff){const card=approvalProfile(staff);if(card)wrap.append(card);wrap.append(node('strong','',staff.name+' · '+marketMoney(staff.price)));options('staff-reply',{id:staff.id},'Согласовать');}
 const request=(world.store?.leadership?.requests||[]).find(x=>(id==='board-in-'+x.id||id==='board-forward-'+x.id)&&x.canReply);
 if(request){const card=approvalProfile(request);if(card)wrap.append(card);options('board-reply',{id:request.id},'Одобрить запрос');}
 const employee=(world.store?.employment?.offers||[]).find(x=>id==='employment-'+x.id&&x.incoming);
 if(employee)options('employment-reply',{id:employee.id},'Принять назначение');
 const transfer=(world.transfers||[]).find(x=>id==='transfer-'+x.id&&x.seller===world.mine&&x.status==='pending');
 if(transfer)options('transfer-reply',{id:transfer.id},'Согласовать трансфер');
 const friendly=(world.friendlies||[]).find(x=>id==='friendly-'+x.id&&x.to===world.mine&&x.status==='pending');
 if(friendly)options('friendly-reply',{id:friendly.id},'Принять приглашение');
 if(wrap.childElementCount)root.append(wrap);
}
function managerAssignmentDialog(){
 const store=world.store;let role,level,budget;
 storeDialog('Поручение · найти футболиста',f=>{
  const head=node('header','kf-assignment-header');head.append(tileIcon('football-pitch'),node('p','','Менеджер подберёт игрока и пришлёт его карточку на согласование.'));
  const selectors=node('div','kf-assignment-fields');
  role=entrySelect(selectors,'Амплуа',[['ВРТ','Вратарь'],['ЗАЩ','Защитник'],['ПЗ','Полузащитник'],['НАП','Нападающий']],'НАП');
  level=storeField(selectors,'Рейтинг от','number',55);level.min=25;level.max=99;level.required=true;
  budget=storeField(selectors,'Бюджет до, КС','number',Math.max(1,Math.min(1000000,store.wallet||0)));budget.min=1;budget.max=store.wallet||0;budget.required=true;
  f.append(head,selectors);
 },async()=>{if(!await act('manager-assignment',{task:'recruit',position:role.value,minimum:Number(level.value),budget:Number(budget.value)}))return false;managerSection='approvals';navigateClub('manager');return true;},{submit:'Найти игрока'});
}
function managerAssignments(root){
 const s=world.store,card=profileCard('chess-knight','Поручения президента','Менеджер');
 const available=!!s?.clubManager?.enabled&&!s?.employment?.staff?.manager;
 const actions=node('div','shared-home-actions');
 const report=button('Финансовый отчёт',async()=>{if(await act('manager-assignment',{task:'finance'}))navigateClub('finance');},true);
 const hire=button('Подобрать футболиста',managerAssignmentDialog);
 report.disabled=hire.disabled=!available;actions.append(report,hire);card.append(actions);
 if(!available)card.append(node('small','muted','Нужен включённый менеджер из магазина.'));
 root.append(card);
}
function reservePanel(root){
 const s=world.store,section=node('section','manager-card kf-reserve-list');
 section.append(node('h3','','Резерв команды · '+(s.reserve?.length||0)));
 if(!s.reserve?.length)section.append(node('p','muted small','Резерв пуст. Переводи игроков из карточки состава.'));
 else for(const p of s.reserve){
  const row=node('div','kf-reserve-row');row.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет'),quality('b','',p.rating),reserveMoveButton(p));section.append(row);
 }
 section.append(button('Управлять составом',()=>navigateClub('squad'),true));
 const staff=['red','gold'].filter(t=>s.psychologists?.[t]);
 const psychology=staffRoleCard(node('section','manager-card'),'psychologist'),head=node('h3','','Психолог');
 psychology.append(head);
 psychology.append(profileStat(staffRoles.psychologist.icon,'Психолог',staff.length>1?'В штате: '+staff.length:staff.length?'В штате':'Не нанят','kf-profile-card-head'));
 for(const tier of staff)psychology.append(dismissStaffButton('psychologist',tier,staff.length>1?staffLabel('Психолог',tier):'Психолог'));
 if(!staff.length)psychology.append(button('Открыть магазин персонала',()=>{shopGroup='staff';navigateClub('shop');},true));
 const cards=node('div','manager-overview-grid');cards.append(section,psychology);root.append(cards);
}


function openCareerMail(m,trigger){
 const old=$('store-dialog');if(old?.open)return;old?.remove();
 const d=node('dialog','squad-player-dialog store-dialog career-mail-dialog');d.id='store-dialog';d.setAttribute('aria-labelledby','career-mail-title');d.setAttribute('aria-describedby','career-mail-text');
 const [kind,label]=mailKind(m);d.dataset.kind=kind;d.dataset.priority=mailPriority(m);
 const top=node('header','career-mail-dialog-head'),brand=node('div','career-mail-dialog-brand'),close=button('×',()=>finish(),true);close.setAttribute('aria-label','Закрыть сообщение');brand.append(mailMark(m),node('span','',world.mine?'KHAIB FOOTBALL / ПОЧТА КЛУБА':'KHAIB FOOTBALL / ЛИЧНАЯ ПОЧТА'));top.append(brand,close);
 const article=node('article','career-mail-letter'),meta=node('div','career-mail-letter-meta'),status=node('span','career-mail-status',m.withdrawn?'Неактуально':m.read?'Прочитано':'Новое сообщение');status.dataset.read=String(!!m.read);meta.append(node('span','career-mail-category',label),node('span','kf-mail-priority',mailPriorityLabel(m)),status);
 const title=node('h2','',m.title||'Сообщение');title.id='career-mail-title';const body=node('p','career-mail-fulltext',m.text||'');body.id='career-mail-text';article.append(meta,title,body);
 const offer=!world.mine&&!m.withdrawn?(world.jobOffers||[]).find(o=>o.mailId===m.id):null;
 if(offer){
  const role=offer.role==='manager'?'Менеджер клуба':'Главный тренер',summary=node('div','manager-card'),c=club(offer.club);
  if(c)summary.append(badge(c),node('p','muted small',clubLeagueName(c)));
  summary.append(node('h3','',role),node('p','muted small','Цель: топ-'+offer.target+' · Зарплата: '+offer.salary+' ед. за матч'),node('small','muted',offer.role==='manager'?'Управление клубом, трансферами, персоналом и бюджетом.':'Тактика, тренировки и спортивные результаты.'));
  if(offer.expiresAt)summary.append(node('small','muted','Ответ до '+new Date(offer.expiresAt*1000).toLocaleString('ru-RU',{timeZone:'Europe/Moscow',day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'})+' МСК'));
  const actions=node('div','shared-home-actions');
  const acceptButton=button('Принять контракт',()=>reply(true)),declineButton=button('Отказаться',()=>reply(false),true);
  async function reply(accept){
   if(saving)return;
   saving=true;acceptButton.disabled=declineButton.disabled=close.disabled=done.disabled=true;
   error.textContent='';
   let previousVersion=null;
   try{
    while(d.open){
     try{
      if(await act('job',{club:offer.club,offerId:offer.mailId,accept},{throwError:true}))d.close();
      return;
     }catch(failure){
      if(failure.code==='calendar_sync'&&failure.state?.version!==previousVersion){
       previousVersion=failure.state?.version;
       error.textContent='Синхронизируем дату назначения · '+gameDate(failure.state.day);
       await new Promise(resolve=>setTimeout(resolve,850));
       continue;
      }
      error.textContent=failure.code==='calendar_sync'?'Календарь обновляется. Решение по контракту ещё доступно.':failure.message;
      if(failure.code==='job_offer_changed'){
       status.textContent='Неактуально';
       actions.replaceChildren(button('К актуальным предложениям',()=>{d.close();freeMailFilter='offers';navigateClub('inbox');},true));
      }
      return;
     }
    }
   }finally{saving=false;acceptButton.disabled=declineButton.disabled=close.disabled=done.disabled=false;}
  }
  actions.append(acceptButton,declineButton);article.append(summary,actions);
 }
 mailActions(m,article,d);
 const report=(world.scoutNetwork?.missions||[]).find(x=>x.id===m.scoutMission);
 if(report){const links=node('div','career-mail-scout-links');for(const candidate of report.players.filter(x=>!m.scoutPlayer||x.player.id===m.scoutPlayer))links.append(button(candidate.player.name,async()=>{await finish();if(d.open)return;scoutProfile(report,candidate);},true));if(links.childElementCount)article.append(links);}
 const footer=node('footer','career-mail-dialog-footer'),hint=node('small','muted',m.withdrawn?'Предложение больше не действует.':m.read?'Сообщение сохранено в истории.':'После закрытия сообщение будет отмечено как прочитанное.'),error=node('p','career-mail-error');error.setAttribute('role','alert');const done=button('Закрыть',()=>finish());done.classList.add('career-mail-close');const remove=button('Удалить',async()=>{if(await confirmRemoval('Удалить сообщение?','Сообщение исчезнет из твоей почты.','manager-mail-remove',m.id))d.close();},true);footer.append(hint,error,remove,done);
 let saving=false;
 async function finish(){if(saving)return;const current=(world.manager?.mail||[]).find(x=>x.id===m.id);if(m.read||current?.read){d.close();return;}
 if(busy){error.textContent='Выполняется синхронизация. Повторите закрытие.';return;}
 saving=true;close.disabled=true;done.disabled=true;done.textContent='Сохранение…';error.textContent='';
 try{if(!await act('manager-read',{id:m.id},{throwError:true}))throw Error('Не удалось сохранить статус сообщения.');const saved=(world.manager?.mail||[]).find(x=>x.id===m.id);if(!saved?.read)throw Error('Сервер не подтвердил прочтение.');d.close();}
 catch(e){error.textContent=e.message||'Не удалось сохранить прочтение. Повторите попытку.';}
 finally{saving=false;close.disabled=false;done.disabled=false;done.textContent='Закрыть';}}
 d.append(top,article,footer);d.addEventListener('cancel',e=>{e.preventDefault();finish();});d.addEventListener('close',()=>{d.remove();if(trigger?.isConnected)trigger.focus({preventScroll:true});else (content.querySelector('.career-mail-row')||content.querySelector('.career-mail-tab[aria-pressed=true]')||content.querySelector('.manager-console-nav [data-section=messages]'))?.focus({preventScroll:true});});
 document.body.append(d);d.showModal();done.focus({preventScroll:true});
}
function mailList(root,messages,emptyTitle,emptyText){
 const list=node('div','career-mail-list');list.setAttribute('aria-label','Сообщения клуба');
 for(const m of [...messages].reverse()){const [kind,label]=mailKind(m),row=node('button','career-mail-row'),copy=node('span','career-mail-copy'),meta=node('span','career-mail-row-meta'),state=node('span','career-mail-status',m.withdrawn?'Неактуально':m.read?'Прочитано':'Новое');row.type='button';row.dataset.read=String(!!m.read);row.dataset.kind=kind;row.dataset.priority=mailPriority(m);row.setAttribute('aria-label',(m.withdrawn?'Неактуально: ':m.read?'Прочитано: ':'Новое сообщение: ')+(m.title||'Сообщение'));state.dataset.read=String(!!m.read);
 copy.append(node('span','career-mail-category',mailPriorityLabel(m)+' · '+label),node('strong','',m.title||'Сообщение'),node('span','career-mail-preview',m.text||''));meta.append(state);row.append(mailMark(m),copy,meta);row.onclick=()=>openCareerMail(m,row);
 const item=node('div','career-mail-item'),remove=button('Удалить',()=>confirmRemoval('Удалить сообщение?',m.title||'Сообщение исчезнет из твоей почты.','manager-mail-remove',m.id),true);
 remove.classList.add('mail-quick-remove');remove.setAttribute('aria-label','Удалить сообщение «'+(m.title||'Без темы')+'»');
 item.append(row,remove);list.append(item);}
 if(!messages.length){const empty=node('div','career-mail-empty');empty.append(node('span','career-mail-empty-icon', '✓'),node('strong','',emptyTitle),node('p','muted',emptyText));list.append(empty);}root.append(list);
}
const boardRoleLabels={coach:'Главный тренер',manager:'Менеджер',president:'Президент'};
const boardIcons={shop:'gem','scout-shop':'compass',business:'landmark','manager-promotion':'chess-knight',market:'shirt','outgoing-sale':'shirt','outgoing-loan':'hourglass-half',player:'shirt',training:'dumbbell',medical:'heart',salary:'gem',budget:'gem','scouting-plan':'compass','squad-report':'football-pitch','training-plan':'dumbbell','youth-plan':'star','budget-report':'landmark'};
function boardVisibleIdentity(person){
 const who=person.profile?.identity||(person.human?staffLegacyColleagueIdentity(person.profile,person.role):person.profile)||{};
 return {...who,name:staffPersonName(who)||person.label};
}
function boardAvatar(person){const p=boardVisibleIdentity(person),root=node('span','board-avatar');if(/^manager-([1-9]|1[0-6])$/.test(p.avatar||''))root.append(entryAvatar(p.avatar,person.role!=='coach'));else root.append(node('b','',(p.name||person.label).split(/\s+/).slice(0,2).map(s=>s[0]||'').join('').toUpperCase()));return root;}
function boardIdentity(person){const p=boardVisibleIdentity(person),root=node('div','board-person-identity'),copy=node('div','board-person-copy');const initials=(p.name||person.label).split(/\s+/).slice(0,2).map(s=>s[0]||'').join('. ').toUpperCase()+'.';const details=node('span','board-person-meta');if(p.country&&p.country!=='OTHER')details.append(scoutCountryLabel(p.country));if(p.age)details.append(node('small','',p.age+' лет'));details.append(node('small','board-initials',initials));copy.append(node('small','board-role-label',person.label),node('strong','',p.name||person.label),details);root.append(boardAvatar(person),copy);return root;}
let boardSelection=null;
function beginBoardSelection(tab,person=null,group='services'){
 $('store-dialog')?.close();
 boardSelection=person?{tab,to:person.role,label:person.label}:null;
 if(tab==='shop')shopGroup=group;
 if(tab==='transfers'){marketState.mode='buy';marketState.page=0;marketState.query='';marketState.club='';marketState.level='';}
 navigateClub(tab);
}
function boardSelectionNotice(){
 if(!boardSelection)return;
 const notice=node('div','board-selection-notice');
 const selection=['stadium','hotel'].includes(boardSelection.tab)?'Выбери стадион или гостиницу.':'Выбери товар или футболиста.';
 const copy=node('div');copy.append(node('strong','','Заявка на согласование → '+boardSelection.label),
  node('small','muted small',selection+' Рассмотрение занимает 1–2 игровых дня.'));
 notice.append(copy,button('Отменить выбор',()=>navigateClub('leadership'),true));
 content.append(notice);
}
function boardSelectedAction(action,data){
 if(!boardSelection){
  if(!coachBudgetHidden())return null;
  const market=['transfer-request','market-negotiate','prospect-buy','market-free-sign','player-rent','human-listing-buy'];
  const kind=market.includes(action)?'market':['scout-hire','scout-sign'].includes(action)?'scout-shop':action==='purchase'||action==='medical'||action==='train'&&data.mode==='buy'||action==='player-bonus'?'shop':null;
  if(!kind)return null;
  const approver=(world.store?.leadership?.people||[]).find(p=>p.role==='manager'&&p.options?.[kind])||(world.store?.leadership?.people||[]).find(p=>p.role==='president'&&p.options?.[kind]);
  if(!approver)return null;
  return {to:approver.role,kind,action,selection:data};
 }
 if(['stadium-buy','hotel-buy'].includes(action)&&boardSelection.to==='president'&&['stadium','hotel','shop'].includes(boardSelection.tab)){
  return {to:'president',kind:'business',action,selection:data};
 }
 const shop=['purchase','medical','train','scout-hire'],market=['transfer-request','market-negotiate','prospect-buy','market-free-sign','player-rent','human-listing-buy'];
 const isShop=boardSelection.tab==='shop'&&shop.includes(action)&&(action!=='train'||data.mode==='buy');
 const isMarket=boardSelection.tab==='transfers'&&market.includes(action);
 if(!isShop&&!isMarket)return null;
 return {to:boardSelection.to,kind:action==='scout-hire'?'scout-shop':isShop?'shop':'market',action,selection:data};
}
function confirmEmploymentEnd(role,name){
 $('store-dialog')?.close();
 storeDialog('Уволить сотрудника',f=>f.append(node('p','',name+' покинет клуб. Заработанная зарплата и опыт сохранятся.')),
  ()=>act('employment-fire',{role,confirm:true}),{submit:'Уволить'});
}
function boardOutgoing(person,kind){
 const loan=kind==='outgoing-loan';
 const title=loan?'Отдать футболиста в аренду':'Продать футболиста';
 const ps=[...(world.development?.main||[]),...(world.development?.youth||[]).map(p=>({...p,u19:true}))],busy=new Set((marketAdvanced().outgoing||[]).filter(l=>['open','contract'].includes(l.status)).map(l=>l.player.id));
 const choices=ps.filter(p=>!busy.has(p.id)&&!world.development?.injuries?.[p.id]&&!(world.development?.loans||[]).some(l=>l.player===p.id));
 let player,term;
 $('store-dialog')?.close();
 storeDialog(title,f=>{
  const label=node('label','','Футболист клуба');player=node('select');player.required=true;
  for(const p of choices){const option=node('option','',(p.u19?'U19 · ':'Основа · ')+p.name+' · '+playerRole(p)+' · '+p.rating);option.value=p.id;player.append(option);}
  label.append(player);f.append(label);
  if(!choices.length)f.append(node('p','muted small','Нет игроков, доступных для выставления.'));
  if(loan){
   const duration=node('label','','Срок аренды');term=node('select');
   for(const n of [5,10,15]){const option=node('option','',n+' туров');option.value=n;term.append(option);}
   duration.append(term);f.append(duration);
  }
  f.append(node('p','muted small','После согласования футболист появится на трансферном рынке.'));
 },async()=>{
  if(!choices.length)return true;
  const ok=await act('board-request',{to:person.role,kind,action:'outgoing-list',selection:{player:player.value,term:term?Number(term.value):10}});
  if(ok){boardFilter='outgoing';render();}
  return ok;
 },{submit:choices.length?'Отправить заявку':'Закрыть'});
}
function managerPromotion(person){
 const price=world.store?.managerPromotion;if(!price)return;
 $('store-dialog')?.close();
 storeDialog('Стать менеджером',f=>{
  f.append(node('p','','Стоимость назначения · '+stadiumNumber(price)+' личных ед.'),
   node('small','muted','Доступно · '+stadiumNumber(world.manager?.wallet)+' ед.'));
  if(person.human)f.append(node('p','muted small','Оплата после согласования президентом.'));
 },async()=>{
  if((world.manager?.wallet||0)<price)throw Error('Недостаточно личных средств.');
  if(!person.human)return act('career-promote',{price});
  const ok=await act('board-request',{to:'president',kind:'manager-promotion',price});
  if(ok){boardFilter='outgoing';navigateClub('leadership');}
  return ok;
 },{submit:person.human?'Отправить заявку':'Оплатить назначение'});
}
// The leadership dialog uses the same profile parts and a short-screen pager.
// Move only visibility markers: existing request inputs, handlers and focus stay intact.
function boardProfilePagination(dialog,viewport,pager,position,prev,next,onPage){
 let parts=[],groups=[],pages=[],page=0,frame=0,observer=null,repairs=[];
 const abort=new AbortController();
 function clear(){for(const el of [...parts,...groups.map(g=>g.el)])el.removeAttribute('data-kf-offpage');for(const restore of repairs)restore();repairs=[];parts=[];groups=[];}
 function collect(el,root=false){
  if(el.hidden)return;
  const nested=root||el.matches('.kf-detail-long-text,.kf-staff-development,.kf-staff-development-record,.kf-staff-profile-card,.kf-staff-profile-facts,.kf-staff-attributes,.kf-staff-effects,.board-request-options,.board-request-fields');
  const start=parts.length;
  if(nested&&el.children.length){for(const c of el.children)collect(c);groups.push({el,start,end:parts.length});}
  else if(el.textContent.trim()||el.matches('button,input,select,img,canvas')||el.childElementCount)parts.push(el);
 }
 function index(){parts=[];groups=[];for(const child of viewport.children)collect(child,true);}
 function range(a,b){
  for(let i=0;i<parts.length;i++)parts[i].toggleAttribute('data-kf-offpage',i<a||i>=b);
  for(const g of groups)g.el.toggleAttribute('data-kf-offpage',g.start===g.end||g.end<=a||g.start>=b);
 }
 function fits(){return viewport.scrollHeight<=viewport.clientHeight+1&&viewport.scrollWidth<=viewport.clientWidth+1;}
 function go(n){
  page=Math.max(0,Math.min(pages.length-1,n));const [a,b]=pages[page]||[0,parts.length];range(a,b);
  position.textContent=(page+1)+' / '+Math.max(1,pages.length);const focused=document.activeElement;
  prev.disabled=page===0;next.disabled=page>=pages.length-1;
  if(focused===next&&next.disabled&&!prev.disabled)prev.focus({preventScroll:true});
  if(focused===prev&&prev.disabled&&!next.disabled)next.focus({preventScroll:true});onPage?.();
 }
 function textPieces(el){
  if(el.childElementCount||!el.matches('small,p,span,div')||el.textContent.length<120)return false;
  const original=el.textContent,words=original.match(/\S+\s*|\s+/gu)||[],chunks=[];let chunk='';
  for(const word of words){if(chunk.length+word.length>90&&chunk){chunks.push(chunk);chunk='';}if(word.length>90){if(chunk){chunks.push(chunk);chunk='';}const letters=Array.from(word);while(letters.length)chunks.push(letters.splice(0,75).join(''));}else chunk+=word;}
  if(chunk)chunks.push(chunk);if(chunks.length<2)return false;
  el.replaceChildren(...chunks.map(s=>node('span','kf-detail-text-piece',s)));el.classList.add('kf-detail-long-text');repairs.push(()=>{el.textContent=original;el.classList.remove('kf-detail-long-text');});return true;
 }
 function fit(anchor=null){
  if(!dialog.open)return;
  const focused=document.activeElement,oldAnchor=anchor||parts[pages[page]?.[0]??0];
  range(0,parts.length);pager.hidden=true;
  if(fits()){pages=[[0,parts.length]];go(0);return;}
  pager.hidden=false;pages=[];let start=0;
  for(let i=0;i<parts.length;i++){
   range(start,i+1);if(fits())continue;
   if(i>start){pages.push([start,i]);start=i;range(i,i+1);}
   if(!fits()&&textPieces(parts[i])){range(0,parts.length);index();fit(oldAnchor);return;}
  }
  pages.push([start,parts.length]);
  const where=target=>parts.findIndex(p=>target&&(p===target||p.contains(target)));
  const indexOf=where(anchor)>=0?where(anchor):where(focused)>=0?where(focused):where(oldAnchor);
  go(Math.max(0,pages.findIndex(([a,b])=>indexOf>=a&&indexOf<b)));
 }
 function reset(anchor=null){clear();index();pages=[];page=0;fit(anchor);}
 function schedule(){cancelAnimationFrame(frame);frame=requestAnimationFrame(()=>fit());}
 prev.onclick=()=>go(page-1);next.onclick=()=>go(page+1);
 dialog.addEventListener('close',()=>{abort.abort();observer?.disconnect();cancelAnimationFrame(frame);clear();},{once:true});
 if(typeof ResizeObserver==='function'){observer=new ResizeObserver(schedule);observer.observe(dialog);observer.observe(viewport);}
 window.addEventListener('resize',schedule,{signal:abort.signal});document.fonts?.ready.then(()=>{if(dialog.open)schedule();});
 return {reset,schedule};
}
function boardProfile(person){
 const p=person.profile||{};let kind='',amount,percent,view='profile',pagination=null;
 const options=Object.entries(person.options||{}).filter(([key])=>!['player','training','medical'].includes(key)&&(key!=='manager-promotion'||world.store?.managerPromotion));
 const messages=options.filter(([key])=>!['shop','market','scout-shop','business','manager-promotion','outgoing-loan','outgoing-sale'].includes(key));
 if(messages.length)kind=messages[0][0];
 const canFire=careerRole()==='president'&&!!world.store?.employment?.staff?.[person.role];
 const staffRole=({president:'president',manager:'club-manager',coach:'coach-main'})[person.role];
 const stored=!person.acting&&staffDevelopment(staffRole),development={...(stored||{}),hired:true,active:stored?.active??true,human:person.human===true,profile:p,attributes:stored?.attributes||[],effects:stored?.effects||[]};
 let form,nav,viewport,pager,position,prev,next,profilePage,requestPage,choices,fields,controls;
 storeDialog(person.label,f=>{
  form=f;nav=node('nav','kf-board-profile-tabs');nav.setAttribute('aria-label','Разделы профиля сотрудника');
  viewport=node('div','kf-board-profile-page');pager=node('nav','kf-board-profile-pager');pager.setAttribute('aria-label','Страницы профиля сотрудника');position=node('span');position.setAttribute('aria-live','polite');
  prev=button('‹ Назад',()=>{},true);next=button('Далее ›',()=>{},true);pager.append(prev,position,next);
  profilePage=node('div','kf-board-profile-content');requestPage=node('div','kf-board-request-content');
  if(person.acting){
   // Acting leadership may still receive requests, but is not a permanent hired specialist.
   profilePage.append(staffProfileIdentityCard({identity:p.identity||p,human:false,source:'acting'},staffRole),node('p','kf-board-acting-note','И. о. · Постоянное назначение отсутствует.'));
  }else if(staffRole)profilePage.append(staffDevelopmentPanel(staffRole,development));
  else profilePage.append(node('p','muted small','Данные сотрудника недоступны.'));
  requestPage.append(node('p','muted small',person.human?'Запрос получит сотрудник клуба.':'Ответ поступит по игровому календарю.'));
  choices=node('div','board-request-options');fields=node('div','board-request-fields');
  function updateSubmit(){
   const submit=controls?.querySelector('button[type="submit"]');if(!submit||form.dataset.submitting==='true')return;
   const field=kind==='budget'?amount:kind==='salary'?percent:null;
   submit.hidden=!!field&&view==='requests'&&!field.getClientRects().length;
  }
  function drawFields(jump=false){
   fields.replaceChildren();amount=null;percent=null;
   for(const option of choices.children)option.setAttribute('aria-pressed',String(option.dataset.kind===kind));
   if(kind==='budget'){amount=storeField(fields,'Сумма финансирования (100–500 KC)','number','300');amount.min=100;amount.max=500;amount.step=1;}
   if(kind==='salary'){
    const label=node('label','','Повышение зарплаты');percent=node('select');
    for(const n of [5,10,15,20]){const o=node('option','','+'+n+'%');o.value=n;percent.append(o);}
    label.append(percent);fields.append(label);
   }
   if(pagination&&view==='requests')pagination.reset(jump?(amount||percent)?.parentElement:null);
   updateSubmit();
  }
  for(const [key,label] of options){
   const choose=button('',()=>{
    if(key==='shop'||key==='market'||key==='scout-shop'){beginBoardSelection(key==='market'?'transfers':'shop',person,key==='scout-shop'?'staff':'services');return;}
    if(key==='business'){beginBoardSelection('stadium',person);return;}
    if(key==='manager-promotion'){managerPromotion(person);return;}
    if(key==='outgoing-loan'||key==='outgoing-sale'){boardOutgoing(person,key);return;}
    kind=key;drawFields(true);
   },true);
   choose.dataset.kind=key;choose.append(tileIcon(boardIcons[key]||'compass'),node('span','',label));choices.append(choose);
  }
  if(canFire)choices.append(button('Уволить',()=>confirmEmploymentEnd(person.role,boardVisibleIdentity(person).name),true));
  if(!options.length&&!canFire)requestPage.append(node('p','muted small','Нет доступных обращений.'));
  requestPage.append(choices,fields);drawFields();
  function switchView(value){
   view=value;const d=form.closest('dialog');d.dataset.boardView=view;
   for(const b of nav.children)b.setAttribute('aria-pressed',String(b.dataset.view===view));
   viewport.replaceChildren(view==='profile'?profilePage:requestPage);
   pagination?.reset();updateSubmit();
  }
  for(const [value,label] of [['profile','Профиль сотрудника'],['requests','Запросы и решения']]){
   const b=button(label,()=>switchView(value),true);b.dataset.view=value;b.setAttribute('aria-pressed',String(view===value));nav.append(b);
  }
  viewport.append(profilePage);f.append(nav,viewport,pager);
  // The generic storeDialog attaches the existing submit/cancel controls after this build callback.
  queueMicrotask(()=>{
   const d=f.closest('dialog');if(!d?.open)return;
   controls=f.querySelector('.kf-action-buttons');d.dataset.boardView=view;d.dataset.staffRole=staffRole||'';
   pagination=boardProfilePagination(d,viewport,pager,position,prev,next,updateSubmit);pagination.reset();
  });
 },async()=>{
  if(view!=='requests')return true;
  if(!kind)return true;
  const data={to:person.role,kind};
  if(kind==='budget')data.amount=Number(amount.value);
  if(kind==='salary')data.percent=Number(percent.value);
  const ok=await act('board-request',data);
  if(ok)showGameNotice('Статус доступен в разделе «Руководство клуба».',{kind:'success',title:'Запрос отправлен'});
  return ok;
 },{submit:messages.length?'Отправить запрос':'Закрыть'});
 const d=$('store-dialog');if(d)d.classList.add('board-profile-dialog');
}

let boardFilter='all';
function leadershipPanel(){const data=world.store?.leadership||{},root=node('section','board-shell'),head=node('header','board-heading'),copy=node('div'),c=club(world.mine);copy.append(node('small','eyebrow','УПРАВЛЕНИЕ КЛУБОМ'),node('h2','',c?.name||'Руководство клуба'),node('p','muted small','Ваша должность: '+careerRoleLabel()));head.append(copy,node('span','board-role-chip',careerRoleLabel()));root.append(head);
 const grid=node('div','board-people');for(const person of data.people||[]){const card=node('button','board-person-card');card.type='button';card.dataset.role=person.role;card.append(boardIdentity(person));card.append(node('small','kf-board-duty',({president:'Финансы и развитие клуба',manager:'Контракты и трансферы',coach:'Состав, тактика и тренировки'})[person.role]||person.label));const bottom=node('div','board-person-bottom');bottom.append(node('span','board-level','Уровень '+(person.profile?.level||'—')),node('span','',person.acting?'И. о.':person.human?'Сотрудник':'Руководство клуба'),node('span','board-open','Открыть ›'));card.append(bottom);card.onclick=()=>boardProfile(person);grid.append(card);}root.append(grid);
 const shortcuts=node('div','board-request-actions board-shortcuts');
 if(careerRole()==='president')shortcuts.append(button('Купить',()=>beginBoardSelection('shop')),button('Купить или арендовать футболиста',()=>beginBoardSelection('transfers')));
 else if(world.manager?.contract||world.store?.employment?.job)shortcuts.append(button('Уволиться',()=>storeDialog('Расторжение контракта',f=>f.append(node('p','','Ты покинешь клуб. Аккаунт, заработанная зарплата и опыт сохранятся.')),()=>act('leave',{confirm:'leave-club'}),{submit:'Уволиться'}),true));
 if(shortcuts.childElementCount)root.append(shortcuts);
 if(data.virtualReserve!==null&&data.virtualReserve!==undefined)root.append(node('p','board-reserve','Резерв президента до конца сезона: '+marketMoney(data.virtualReserve)));
 if(world.store?.president&&(world.store.staffRequests||[]).some(q=>q.status==='pending'))staffApprovals(root,false);
 const requests=data.requests||[],pending=requests.filter(q=>q.canReply).length,section=node('section','board-requests'),bar=node('div','board-request-header');bar.append(node('h3','','Обращения и решения'),node('span','board-role-chip',pending+' к рассмотрению'));if(requests.some(q=>q.status!=='pending'))bar.append(button('Очистить завершённые',()=>confirmRemoval('Очистить завершённые запросы?','Действующие заявки останутся в списке.','board-remove','all'),true));section.append(bar);const tabs=node('div','board-tabs');for(const [v,label] of [['all','Все'],['incoming','Входящие'],['outgoing','Отправленные']]){const b=button(label,()=>{boardFilter=v;render();},boardFilter!==v);b.setAttribute('aria-pressed',String(boardFilter===v));tabs.append(b);}section.append(tabs);
 const rows=[...requests].reverse().filter(q=>boardFilter==='all'||q[boardFilter]);
 for(const q of rows){
  const card=node('article','board-request-card'),top=node('div','board-request-top'),info=node('div'),meta=node('div','board-request-meta');
  info.append(node('strong','',q.title),node('small','muted',boardRoleLabels[q.from]+' → '+boardRoleLabels[q.decisionRole]));
  if(q.detail)info.append(node('span','board-request-detail',q.detail));
  if(q.result)info.append(node('span','board-result',q.result));
  meta.append(node('span','board-status',({pending:'На рассмотрении',approved:'Согласовано',declined:'Отклонено',failed:'Не выполнено',expired:'Закрыто',cancelled:'Отозвано'})[q.status]||q.status),node('small','muted',q.status==='pending'?'Ответ до '+gameDate(q.expires):gameDate(q.day)));
  top.append(info,meta);card.dataset.status=q.status;card.append(top);const candidate=approvalProfile(q);if(candidate)card.append(candidate);
  const actions=node('div','board-request-actions');
  if(q.status==='approved'&&canUseClubStyle(q.service)&&serviceUses(q.service)>0)actions.append(button(clubStyleLabels[q.service],()=>applyStoreService(q.service)));
  if(q.canReply)for(const [accept,label] of [[false,'Отклонить'],[true,'Согласовать']])actions.append(button(label,()=>{let note;storeDialog(label+' · '+q.title,f=>{f.append(node('p','',q.detail||q.title));note=storeField(f,'Комментарий к решению','text','');note.maxLength=500;},()=>act('board-reply',{id:q.id,accept,reply:note.value.trim()}),{submit:label});},!accept));
  if(q.status!=='pending'||q.outgoing){const pending=q.status==='pending';actions.append(button(pending?'Отозвать':'Удалить',()=>confirmRemoval(pending?'Отозвать запрос?':'Удалить запрос?',pending?'Запрос больше не будет рассматриваться.':'Запрос исчезнет из твоего списка.','board-remove',q.id),true));}
  if(actions.childElementCount)card.append(actions);section.append(card);
 }
 if(!rows.length)section.append(node('p','board-empty','Обращений пока нет. Откройте профиль руководителя, чтобы отправить запрос.'));root.append(section);content.append(root);
}

let sectionReadVisit=null,sectionReadTimer=null;
function sectionReadIds(key){
 return (world.manager?.mail||[])
  .filter(m=>!m.read&&!m.deleted&&!m.withdrawn&&typeof m.id==='string'&&m.id&&mailSection(m)===key)
  .map(m=>m.id);
}
function acknowledgeOpenSection(){
 const club=world?.mine,key=tab==='extra'&&selectedTournament?'extra:'+selectedTournament:tab;
 if(!club||!authenticated||entryPage||(!SECTION_NOTICE_SECTIONS.has(key)&&!key.startsWith('extra:'))){
  sectionReadVisit=null;
  clearTimeout(sectionReadTimer);
  return;
 }
 if(document.hidden||sectionReadVisit?.club===club&&sectionReadVisit.key===key)return;
 const visit={club,key},unread=new Set(sectionReadIds(key));
 sectionReadVisit=visit;
 clearTimeout(sectionReadTimer);
 if(!unread.size)return;
 async function run(){
  if(sectionReadVisit!==visit)return;
  if(document.hidden){sectionReadVisit=null;return;}
  if(busy){sectionReadTimer=setTimeout(run,150);return;}
  const batch=[...new Set(sectionReadIds(key).filter(id=>unread.has(id)))].slice(0,500);
  if(!batch.length)return;
  try{
   if(!await act('manager-read',{ids:batch},{throwError:true}))return;
   for(const id of batch)unread.delete(id);
   if(sectionReadVisit===visit&&unread.size)sectionReadTimer=setTimeout(run,0);
  }catch(e){
   if(sectionReadVisit===visit)sectionReadVisit=null;
   console.warn('Не удалось отметить уведомления раздела прочитанными',e);
  }
 }
 sectionReadTimer=setTimeout(run,0);
}
async function clearClubMailbox(messages,archive){
 const ids=[...new Set(messages.map(m=>m.id).filter(id=>typeof id==='string'&&id))];
 if(!ids.length||!await showGameNotice('Будут удалены только сообщения, показанные в этом разделе.',{kind:'confirm',title:archive?'Очистить историю сообщений?':'Очистить входящие?',confirmLabel:'Подтвердить'}))return false;
 for(let i=0;i<ids.length;i+=100)if(!await act('manager-mail-remove',{ids:ids.slice(i,i+100)}))return false;
 return true;
}
function sectionEventFeed(key){
 const messages=(world.manager?.mail||[]).filter(m=>!m.deleted&&!m.withdrawn&&mailSection(m)===key&&!routineClubMail(m));
 if(!messages.length)return;
 const feed=node('details','kf-section-event-feed'),head=node('summary');
 const live=sectionNotifications(key),count=live.length;
 head.append(tileIcon('receipt'),node('span','','События раздела'),node('small','muted',count?count+' новых':'Последние события'));
 if(count)head.append(node('span','kf-section-unread',count>99?'99+':String(count)));
 // Re-renders caused by acknowledging the section must not close a reader's list.
 feed.open=sectionEventOpen[key]??count>0;
 feed.addEventListener('toggle',()=>{if(feed.isConnected)sectionEventOpen[key]=feed.open;});
 feed.append(head);const recent=new Set(messages.slice(-20).map(m=>m.id)),activeIds=new Set(live.map(m=>m.id));mailList(feed,messages.filter(m=>activeIds.has(m.id)||recent.has(m.id)).map(m=>activeIds.has(m.id)||m.read?m:{...m,read:true}),'Нет событий','Новые события появятся здесь.');
 content.prepend(feed);
}
const sectionEventOpen={};
function careerInbox(archive=false){
 const mail=world.manager?.mail||[],{unread,read}=clubMailbox(mail),shell=node('section','career-mail-shell'),head=node('header','career-mail-header'),copy=node('div','career-mail-heading');
 copy.append(node('h2','',world.mine?'Почта клуба':'Личные сообщения'));if(world.mine)copy.append(node('small','muted','Только важные события · скауты и трансферы в своих разделах'));if(!world.mine&&(embedded||entryPage))head.append(button('← Профиль',()=>navigateClub('manager'),true));
 const total=node('div','career-mail-total');total.append(node('strong','',unread.length),node('small','', 'Непрочитанных'));head.append(copy,total);if((archive?read:unread).length){const clear=button(archive?'Очистить историю':'Очистить входящие',()=>world.mine?clearClubMailbox(archive?read:unread,archive):confirmRemoval(archive?'Очистить историю сообщений?':'Очистить входящие?','Сообщения в этом разделе будут удалены.','manager-mail-remove',archive?'read':'unread'),true);clear.classList.add('kf-clear-mail');head.append(clear);}
 const nav=node('nav','career-mail-tabs');nav.setAttribute('aria-label','Разделы почты');
 for(const [text,count,active,target] of [['Входящие',unread.length,!archive,'inbox'],['История',read.length,archive,'inbox-history']]){const b=button('',()=>navigateClub(target),true);b.classList.add('career-mail-tab');b.setAttribute('aria-pressed',String(active));b.append(node('span','',text),node('b','',count));nav.append(b);}
 shell.append(head,nav);if(!world.mine&&!archive){const filters=node('div','kf-mail-filters'),activeIds=new Set([...(world.jobOffers||[]).map(o=>o.mailId),...(world.store?.employment?.offers||[]).filter(o=>o.incoming).map(o=>'employment-'+o.id)]);for(const [key,title] of [['all','Все входящие'],['offers','Предложения'],['service','Служебные']]){const b=button(title,()=>{freeMailFilter=key;render();},true);b.classList.toggle('active',freeMailFilter===key);b.setAttribute('aria-pressed',String(freeMailFilter===key));filters.append(b);}shell.append(filters);const items=freeMailFilter==='offers'?mail.filter(m=>activeIds.has(m.id)):freeMailFilter==='service'?unread.filter(m=>!activeIds.has(m.id)):mail.filter(m=>!m.read||activeIds.has(m.id));mailList(shell,items,'Нет сообщений','Здесь появятся предложения и уведомления.');}else mailList(shell,archive?read:unread,archive?'История пока пуста':'Все сообщения прочитаны',archive?'Здесь будут храниться прочитанные сообщения.':'Новые уведомления клуба появятся здесь.');content.append(shell);
 if(!archive){const actions=node('section','career-mail-actions');const leadershipPending=(world.store?.leadership?.requests||[]).filter(q=>q.canReply).length;if(leadershipPending)actions.append(button('Руководство клуба · запросы ('+leadershipPending+')',()=>navigateClub('leadership'),true));if(!world.mine)humanEmployment(actions);friendlyCards(actions,f=>f.status==='pending'&&f.to===world.mine);tournamentInvites(actions);const generalContract=q=>!world.mine||!dedicatedMail({id:'contract-ready-'+q.id});if((world.store?.contracts||[]).some(q=>['waiting','ready'].includes(q.status)&&generalContract(q)))contractCards(actions,false,generalContract);if(world.store?.president&&(world.store.staffRequests||[]).some(q=>q.status==='pending'))staffApprovals(actions,false);

 if(actions.children.length){const title=node('h3','career-mail-actions-title','Предложения и действия');actions.prepend(title);content.append(actions);}}
}
const trainingDesign={attack:['futbol','#f87171'],defense:['shield-halved','#60a5fa'],dribbling:['compass','#c084fc'],passing:['bullseye','#2dd4bf'],pace:['bolt','#fbbf24'],stamina:['fire','#fb923c'],keeping:['chess-rook','#a3e635']};
function trainingData(){return world.development?.training||{catalog:{},inventory:{},blocked:false};}

function chemistryPair(a,b){return a<b?a+'|'+b:b+'|'+a;}
function teamChemistry(youth,ids){const links=trainingData().chemistry?.[youth?'youth':'main']||{},list=[...new Set(ids.filter(Boolean))];let n=0,sum=0;for(let i=0;i<list.length;i++)for(let j=i+1;j<list.length;j++){sum+=links[chemistryPair(list[i],list[j])]??40;n++;}return n?Math.round(sum/n):40;}
function positionRating(p,role){if(!p)return 0;if(!role||p.position===role)return p.rating;const keys={'ВРТ':['keeping','defense'],'ЗАЩ':['defense','pace','stamina'],'ПЗ':['passing','dribbling','stamina'],'НАП':['attack','pace','dribbling']}[role];return Math.max(0,Math.min(p.rating,Math.round(Math.round(keys.reduce((n,k)=>n+p.skills[k],0)/keys.length)*.85)));}
function freeTrainingStock(team,data=trainingData()){
 const credit=data.free?.[team];
 const remaining=data.saved?.[team]??credit?.count??(credit&&credit.day!=null&&!credit.used?1:0);
 return Math.max(0,Number(remaining)||0);
}
function canTrainSquad(youth){
 if(youth)return !!world.development?.manageYouth;
 const employment=world.store?.employment;
 return (!employment?.staff?.coach||careerRole()==='coach')&&employment?.job?.role!=='manager';
}
function trainingOffer(youth,player,skill){const d=world.development,s=trainingData(),scope=player?'player':'team';if(!player)skill='session';const id=scope+'-'+skill,course=s.catalog[id],team=youth?'youth':'main',saved=freeTrainingStock(team,s),free=!player&&saved>0,stock=free?saved:s.inventory[id]||0;const ps=(youth?d.youth:d.main).filter(p=>(!player||p.id===player)&&!d.injuries[p.id]&&(!player||p.skills[skill]<Math.min(99,p.potential)));return {id,scope,skill,price:course?.price,stock,count:ps.length,blocked:(s.blockedByTeam?.[team]??s.blocked)||!canTrainSquad(youth)||!course||!stock,payment:free?'free':'inventory'};}
function trainingGain(p,key){return Math.max(0,Math.min(world.store?.growth||1,Math.min(99,p.potential)-p.skills[key]));}
function trainingCost(o){if(o.payment==='free')return 'Бесплатно · в запасе '+o.stock;return o.stock?'1 занятие · остаток '+o.stock:'Не куплено · '+o.price+' KC';}
function trainingTile(youth,player,skill,choose){const o=trainingOffer(youth,player,skill),free=!player&&o.payment==='free',b=node('button','shared-training-tile'+(free?' free-team-training-tile':'')),[icon,color]=player?trainingDesign[skill]:['dumbbell','#a7db85'];b.type='button';b.style.setProperty('--training-accent',color);b.append(tileIcon(icon),node('strong','',player?skillNames[skill]+' +'+trainingGain((youth?world.development.youth:world.development.main).find(p=>p.id===player),skill):(free?'Бесплатная командная тренировка':'Командная тренировка')+(world.store?.growth===2?' · ×2':'')),node('small','',!o.stock?'🔒 Не куплено':!o.count?'Нет доступных футболистов':trainingCost(o)));if(free)b.append(node('span','free-team-training-detail',o.count+' футболистов · 0 KC'),node('span','free-team-training-action','Провести тренировку →'));b.disabled=o.blocked||!o.count;b.onclick=()=>choose(skill);return b;}
function teamTrainingInCenter(root,youth){
 const fixtureDay=fixtureTraining?.youth===youth?fixtureTraining.day:null,team=youth?'youth':'main';
 const trained=fixtureDay!==null&&(trainingData().teamDays?.[team]??-1)>=fixtureDay-1;
 const grid=node('div','shared-training-skills');
 const tile=trainingTile(youth,null,'session',async()=>{
  const offer=trainingOffer(youth,null,'session');
  tile.disabled=true;
  const payload={youth,scope:'team',skill:offer.skill,payment:offer.payment,expectedPrice:offer.price};
  if(fixtureDay!==null)payload.fixtureDay=fixtureDay;
  if(!await act('train',payload))tile.disabled=false;
 });
 tile.disabled=tile.disabled||trained;grid.append(tile);
 if(trained)grid.append(node('strong','training-last-report','Предматчевая тренировка проведена'));
 else if(!canTrainSquad(youth))grid.append(node('small','muted','Занятия проводит назначенный тренер.'));
 root.append(grid);
}
function trainingConfirm(youth,player,skill){const o=trainingOffer(youth,player,skill);if(o.blocked||!o.count)return;const p=(youth?world.development.youth:world.development.main).find(p=>p.id===player);storeDialog('Подтверждение тренировки',f=>{f.append(node('h3','',p?skillNames[skill]+' +'+trainingGain(p,skill):'Командная тренировка'),node('p','',p?p.name:(youth?'U19':'Основной состав')+' · '+o.count+' доступных футболистов'),node('p','muted small',p?'Расходуется одно купленное занятие. Рост ограничен потенциалом.':(o.payment==='free'?'Бесплатная предматчевая тренировка. ':'Расходуется одно занятие. ')+'Сыгранность повышается. Иногда растёт навык. Риск лёгкой травмы выше при усталости.'));},()=>act('train',{youth,player,skill:o.skill,scope:o.scope,payment:o.payment,expectedPrice:o.price}),{submit:'Провести занятие'});}
const shopCourses={
 team:['people-group','training','Командное занятие','Сыгранность, восстановление и шанс роста'],
 attack:['futbol','attack','Индивидуальное занятие','Удары и завершение атак'],
 defense:['shield-halved','service','Индивидуальное занятие','Действия в обороне'],
 dribbling:['shuffle','kit','Индивидуальное занятие','Ведение мяча и обводка'],
 passing:['arrows-turn-right','venue','Индивидуальное занятие','Точность передач'],
 pace:['gauge-high','speed','Индивидуальное занятие','Скорость на поле'],
 stamina:['heart-pulse','conditioning','Индивидуальное занятие','Работа над выносливостью'],
 keeping:['hands','medical','Индивидуальное занятие','Вратарская подготовка']
};
function trainingShop(root){
 const data=trainingData();if(!world.mine)return;
 const head=node('header','kf-shop-section-heading');
 head.append(node('h3','','Тренировочные занятия'),node('p','muted small','Купи занятие здесь, затем используй его в тренировочном центре.'));root.append(head);
 const grid=node('div','shared-training-skills training-shop-grid kf-shop-commerce-grid');
 for(const o of Object.values(data.catalog)){
  const team=o.scope==='team',key=team?'team':o.skill;
  const [icon,tone,category,detail]=shopCourses[key]||['dumbbell','training','Индивидуальное занятие','Тренировочная программа'];
  const title=team?'Командная тренировка':(skillNames[o.skill]||o.skill)+' +1',stock=data.inventory[o.id]||0;
  const card=node('article','shared-training-purchase kf-shop-commerce'),top=node('div'),footer=node('div','kf-shop-card-footer');
  card.dataset.shopTone=tone;card.dataset.shopCourse=o.id;shopCardHeading(top,icon,category);
  card.append(top,node('strong','kf-shop-card-title',title),node('p','kf-shop-description',detail),node('span','kf-shop-stock','В запасе: '+stock));
  const price=node('strong','store-price',marketMoney(o.price));
  const buy=button('Купить',()=>{
   let quantity;storeDialog('Покупка занятия',f=>{
    const summary=node('div','kf-purchase-summary'),info=node('div','kf-purchase-info');summary.dataset.shopTone=tone;
    info.append(node('small','','ТРЕНИРОВОЧНЫЙ ЦЕНТР'),node('h3','',title),node('p','muted small',team?'Занятие для всей команды':'Индивидуальное занятие'));
    summary.append(shopMark(icon),info);summary.style.setProperty('--purchase-accent',trainingDesign[o.skill]?.[1]||'#a7db85');
    const total=node('div','kf-purchase-price');total.append(node('span','','Стоимость занятия'),node('strong','',marketMoney(o.price)));
    f.append(summary,total);quantity=purchaseQuantity(f,o.price,Math.min(100-(data.inventory[o.id]||0),Math.floor(clubRequestLimit()/o.price)));
   },()=>act('train',{mode:'buy',scope:o.scope,skill:o.skill,expectedPrice:o.price,quantity:quantity()}),{submit:boardSelection||coachBudgetHidden()?'Отправить заявку':'Купить занятие'});
  });
  buy.setAttribute('aria-label','Купить: '+title+' · '+marketMoney(o.price));buy.disabled=!clubCanAfford(o.price)||stock>=100;
  footer.append(price,buy);card.append(footer);grid.append(card);
 }
 root.append(grid);
}
// Keep one set of player controls. The compact view changes only which panel is visible.
function rosterViews(layout,labels,initial){
 const switches=node('div','kf-roster-views');
 switches.setAttribute('role','group');switches.setAttribute('aria-label','Разделы состава');
 function select(index){
  layout.dataset.pane=String(index);
  for(const [i,b] of [...switches.children].entries())b.setAttribute('aria-pressed',String(index===i));
 }
 labels.forEach((title,i)=>switches.append(button(title,()=>select(i),true)));
 layout.before(switches);select(initial);
}
function rosterPages(list,training=false){
 const nav=node('nav','kf-row-pages'),count=node('span');
 let offset=0,size=1;
 const prev=button('‹',()=>show(offset-size),true),next=button('›',()=>show(offset+size),true);
 nav.setAttribute('aria-label','Страницы списка футболистов');
 count.setAttribute('aria-live','polite');
 prev.setAttribute('aria-label','Предыдущие футболисты');next.setAttribute('aria-label','Следующие футболисты');
 nav.append(prev,count,next);list.before(nav);
 function show(start=0){
  const n=list.childElementCount;
  if(!list.clientWidth)return;
  const scroll=list.closest('.shared-work-body');
  if(!scroll)return;
  const top=(nav.hidden?list:nav).getBoundingClientRect().top+scroll.scrollTop;
  const free=scroll.getBoundingClientRect().bottom-top-78;
  const cols=training?getComputedStyle(list).gridTemplateColumns.split(' ').length:1;
  size=Math.max(1,Math.floor(free/(training?91:65)))*cols;
  const page=tacticRosterPage([...list.children],Math.floor(start/size),size);
  offset=page.index*size;
  for(const [i,item] of [...list.children].entries())item.hidden=i<offset||i>=offset+size;
  nav.hidden=page.pages<=1;
  count.textContent=(offset+1)+'–'+Math.min(n,offset+size)+' / '+n;
  prev.disabled=page.index===0;next.disabled=page.index===page.pages-1;
 }
 if(typeof ResizeObserver==='function'){
  const observer=new ResizeObserver(()=>list.isConnected?show(offset):observer.disconnect());
  observer.observe(list);const scroll=list.closest('.shared-work-body');if(scroll)observer.observe(scroll);
 }
 show();
 return show;
}
function careerTraining(){const d=world.development;if(!d)return;const tabs=node('div','shared-window-toolbar');for(const [label,y] of [['Основная команда',false],['Молодёжка U19',true]]){const b=button(label,()=>navigateClub('training',y),trainingAcademy||dashboardYouth!==y);b.setAttribute('aria-pressed',String(!trainingAcademy&&dashboardYouth===y));tabs.append(b);}const academy=button('Академия',()=>navigateClub('training',false,true),!trainingAcademy);academy.setAttribute('aria-pressed',String(trainingAcademy));tabs.append(academy);content.append(tabs);if(trainingAcademy){academyTrainingInCenter();return;}const y=dashboardYouth,ps=y?d.youth:d.main,grid=node('div','training-center-grid'),left=node('section','panel training-center-team'),right=node('section','panel training-center-roster'),data=trainingData();const chem=teamChemistry(y,dashboardLineup(y).map(p=>p.id));const saved=node('div','kf-session-stock');for(const [title,qty] of [['Бесплатно · основа',freeTrainingStock('main',data)],['Бесплатно · U19',freeTrainingStock('youth',data)],['Куплено',data.inventory['team-session']||0]]){const chip=node('div');chip.append(node('small','',title),node('strong','',qty));saved.append(chip);}left.append(saved,node('small','muted','За день до матча — одно бесплатное занятие. Остаток сохраняется для каждого состава.'),node('h3','','Командная тренировка'),node('p','muted small','Сыгранность стартового состава: '+chem+'%'),node('p','muted small','Восстановление лёгких травм, шанс улучшения навыка и риск травмы.'));teamTrainingInCenter(left,y);const last=data.last?.[y?'youth':'main'];if(last){const report=node('div','training-last-report');report.append(node('strong','','Последнее занятие'));if(last.chemistry!==undefined)report.append(node('small','','Сыгранность участников '+last.chemistry+'%'));if(last.improved)report.append(node('small','',last.improved.name+' · '+skillNames[last.improved.skill]+' +'+(last.improved.gain||1)));if(last.recovered?.length)report.append(node('small','','Восстановление: '+last.recovered.join(', ')));if(last.injured)report.append(node('small','training-injury','Травма: '+last.injured));left.append(report);}left.append(node('h3','','Купленные индивидуальные занятия'));const inventory=node('div','training-inventory-grid');for(const k of Object.keys(trainingDesign)){const n=data.inventory['player-'+k]||0,box=node('div','training-inventory-item');box.dataset.stock=n?'yes':'no';box.append(tileIcon(trainingDesign[k][0]),node('span','',skillNames[k]),node('b','',n));inventory.append(box);}left.append(inventory);if(world.store.coaches?.keeper?.enabled)left.append(node('small','muted','Тренер вратарей использует только занятия «'+skillNames.keeping+'». В запасе '+(data.inventory['player-keeping']||0)+'.'));right.append(node('h3','','Индивидуальные тренировки · '+ps.length));const list=node('div','training-player-grid');for(const p of ps){const r=node('button','training-player-card');r.type='button';r.dataset.tier=ratingTier(p.rating);const info=node('div');info.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет'),fatigueMeter(p));r.append(quality('b','market-online-rating',p.rating),info);if(d.injuries[p.id])r.classList.add('training-player-injured');r.title=d.injuries[p.id]?'Травмирован':'Открыть карточку футболиста';r.onclick=()=>openSharedPlayer(p,y);list.append(r);}right.append(list);grid.append(left,right);content.append(grid);
 rosterViews(grid,['Командная','Индивидуальные'],0);
 rosterPages(list,true);
}
function academyTeamTrainingStatus(a,own,day,event){
 const live=(event?.matches||[]).some(m=>m.live&&(m.home===own||m.away===own));
 if(!a||!own||!Number.isInteger(day))return {allowed:false,text:'Данные академии пока недоступны.'};
 if(a.trained===day)return {allowed:false,text:'Сегодня занятие уже проведено.'};
 if(!a.control&&!a.canHire)return {allowed:false,text:'Занятия проводит назначенный тренер.'};
 if(live)return {allowed:false,text:'Сначала заверши матч академии.'};
 if(!a.players?.length)return {allowed:false,text:'Нет воспитанников для тренировки.'};
 return {allowed:true,text:'Одно бесплатное ручное занятие за игровой день.'};
}
function academyTrainingInCenter(){
 const a=world.academy;
 if(!a){content.append(node('p','muted','Академия пока недоступна.'));return;}
 const own=world.mine,day=world.calendar?.day,status=academyTeamTrainingStatus(a,own,day,world.academyEvent);
 const grid=node('div','training-center-grid'),left=node('section','panel training-center-team'),right=node('section','panel training-center-roster');
 const stock=node('div','kf-session-stock'),chip=node('div');chip.append(node('small','','Бесплатно · Академия'),node('strong','',status.allowed?'1':'0'));stock.append(chip);
 left.append(stock,node('small','muted','Командная или индивидуальная тренировка расходует один общий бесплатный дневной слот академии.'),node('h3','','Командная тренировка'),node('p','muted small','Развитие навыков воспитанников до их потенциала. Не расходует занятия основы или U19.'));
 const actions=node('div','shared-training-skills'),tile=node('button','shared-training-tile free-team-training-tile');
 tile.type='button';tile.style.setProperty('--training-accent','#a7db85');tile.append(tileIcon('dumbbell'),node('strong','','Бесплатная командная тренировка'),node('small','',status.text));tile.disabled=!status.allowed;
 tile.onclick=async()=>{if(!academyTeamTrainingStatus(world.academy,own,world.calendar?.day,world.academyEvent).allowed||world.mine!==own)return;tile.disabled=true;if(!await act('academy',{op:'train',club:own}))tile.disabled=false;};
 actions.append(tile);left.append(actions);
 if(a.trained===day)left.append(node('strong','training-last-report','Сегодня занятие уже проведено'));
 const players=a.players||[],list=node('div','training-player-grid');right.append(node('h3','','Индивидуальные тренировки · '+players.length),node('p','muted small','Выбери воспитанника и навык. Доступность проверяется сервером.'));
 for(const p of players){
  const access=academyEditStatus(p,'train-player'),row=node('button','training-player-card'),details=node('div');row.type='button';row.dataset.academyPlayer=p.id;row.dataset.tier=ratingTier(p.rating);
  details.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет'),node('small','muted',access.allowed?'Бесплатное занятие':access.text));
  row.append(quality('b','market-online-rating',p.rating),details);row.setAttribute('aria-haspopup','dialog');row.onclick=()=>openAcademyPlayerMenu(p.id,{trigger:row,trainingOnly:true});list.append(row);
 }
 if(!players.length)right.append(node('p','muted small','Воспитанников пока нет.'));
 right.append(list);grid.append(left,right);content.append(grid);rosterViews(grid,['Командная','Индивидуальные'],0);rosterPages(list,true);
}
function openSharedPlayer(p,youth=false){if($('store-dialog')?.open)return;const d=node('dialog','squad-player-dialog shared-player-profile');d.id='store-dialog';d.setAttribute('aria-label','Карточка футболиста '+p.name);const h=node('div','club-overview-head'),shirt=node('span','restored-shirt',p.number),info=node('div');paintKit(shirt,clubKit(club(world.mine),selectedClubKit(club(world.mine))));info.append(node('p','eyebrow','ФУТБОЛИСТ'),playerName(p,'h2'),node('p','muted',playerRole(p)+' · '+p.age+' лет'),playerNationality(p));h.append(shirt,info,button('×',()=>d.close(),true));d.append(h);const metrics=node('div','club-overview-stats');for(const [label,value] of [['Рейтинг',p.rating],['Потенциал',p.potential],['Номер',p.number]]){const item=node('div','club-overview-metric');item.append(node('small','',label),label==='Номер'?node('strong','',value):quality('strong','',value));metrics.append(item);}d.append(metrics,fatigueMeter(p),aggressionMeter(p));const skills=node('div','shared-player-training-grid');for(const [k,label] of Object.entries(skillNames)){const o=trainingOffer(youth,p.id,k),row=node('article','shared-player-skill'),top=node('div','shared-player-skill-head'),meter=node('div','shared-overview-track'),fill=node('span');top.append(node('strong','',label),quality('b','',p.skills[k]),node('span','','/'),quality('b','',p.potential));fill.dataset.tier=ratingTier(p.skills[k]);fill.style.width=Math.min(100,p.skills[k])+'%';meter.append(fill);const train=button(!o.stock?'🔒 Не куплено':o.blocked?'Недоступно':!o.count?'Максимум / травма':'+'+trainingGain(p,k)+' · '+trainingCost(o),()=>{d.close();d.remove();trainingConfirm(youth,p.id,k);});train.disabled=o.blocked||!o.count;row.append(top,meter,train);skills.append(row);}d.append(playerPayments(p,youth,()=>d.close()),node('h3','','Индивидуальные тренировки'),skills,node('p','muted small',p.ban?'Пропускает следующий официальный матч':world.development?.injuries[p.id]?'Травмирован':'Доступен для игры'));d.append(squadMoveButton(p,youth,()=>{d.close();d.remove();}));if(!youth)d.append(reserveMoveButton(p,()=>d.close()));else{const actions=node('div','tactic-menu-actions');for(const [mode,title] of [['sale','Продать'],['loan','Отдать в аренду']])actions.append(button(title,()=>{d.close();d.remove();marketOutgoing(p,mode);},true));d.append(actions);}if(world.store?.quickSale)d.append(quickSaleButton(p,()=>d.close()));d.addEventListener('close',()=>d.remove());document.body.append(d);d.showModal();}
const squadRosterGroups={main:'all',youth:'all'};
function developmentPanel(youth=false){
 const d=world.development;if(!d){content.append(node('p','muted','Сначала возглавь клуб.'));return;}
 const ps=youth?d.youth:d.main,cfg=youth?d.youthTactics:d.tactics,line=dashboardLineup(youth);
 const active=new Set(line.map(p=>p.id)),top=node('div','shared-window-toolbar');
 top.append(node('strong','',ps.length+' футболистов · '+clubTacticFormation(cfg,ps)),button('Основа и тактика',()=>openClubTactics(youth)),button('Тренировать команду',()=>trainingDialog(youth,null),true));
 content.append(top);recentSquadDeals(content,ps,youth);
 const layout=node('div','shared-training-grid'),field=node('section','panel'),bench=node('section','panel kf-complete-squad');
 field.append(node('h3','','Стартовые 11'));
 dashboardPitch(field,line,club(world.mine),p=>openSharedPlayer(p,youth),clubTacticFormation(cfg,ps));
 const groupKey=youth?'youth':'main',tabs=node('div','roster-group-tabs'),search=node('input','kf-squad-search'),list=node('div','kf-squad-list');
 search.type='search';search.placeholder='Имя или номер футболиста';search.setAttribute('aria-label','Поиск по составу');search.value=rosterQueries[groupKey];
 tabs.setAttribute('aria-label','Группы состава');
 const reserve=new Set((!youth?world.store?.reserve||[]:[]).map(p=>p.id));
 const subsets={all:ps,main:ps.filter(p=>active.has(p.id)),bench:ps.filter(p=>!active.has(p.id)&&!reserve.has(p.id))};
 if(!youth)subsets.reserve=ps.filter(p=>reserve.has(p.id));
 const labels={all:'Все',main:'Стартовые 11',bench:'Запасные',reserve:'Резерв'};
 let turnPage;
 function draw(){
  const group=squadRosterGroups[groupKey] in subsets?squadRosterGroups[groupKey]:'all';
  for(const b of tabs.children){b.setAttribute('aria-pressed',String(b.dataset.group===group));b.classList.toggle('active',b.dataset.group===group);}
  const q=search.value.toLocaleLowerCase('ru').replaceAll('ё','е').trim();
  const rows=subsets[group].filter(p=>!q||p.name.toLocaleLowerCase('ru').replaceAll('ё','е').includes(q)||String(p.number)===q).slice().sort((a,b)=>b.rating-a.rating);
  list.replaceChildren();
  for(const p of rows){
   const row=node('div','shared-job shared-squad-row');
   row.dataset.tier=ratingTier(p.rating);row.dataset.player=p.id;
   const player=playerNameButton(p,()=>openSharedPlayer(p,youth));
   const status=p.ban?'Дисквалификация':d.injuries[p.id]?'Травма':active.has(p.id)?'Старт':reserve.has(p.id)?'Резерв':'Запас';
   player.prepend(node('span','kf-squad-number','№'+p.number));
   row.append(player,node('small','muted',playerRole(p)+' · '+p.age+' лет · '+status),quality('strong','',p.rating),button('Тренировка',()=>trainingDialog(youth,p.id),true));list.append(row);
  }
  if(!rows.length)list.append(node('p','muted small',q?'По этому запросу никто не найден.':'В этой группе нет футболистов.'));
  turnPage?.(0);
 }
 for(const [key,players] of Object.entries(subsets)){const b=button(labels[key]+' · '+players.length,()=>{squadRosterGroups[groupKey]=key;draw();},true);b.dataset.group=key;tabs.append(b);}
 search.oninput=()=>{rosterQueries[groupKey]=search.value;if(search.value)squadRosterGroups[groupKey]='all';draw();};
 bench.append(node('h3','','Футболисты клуба'),tabs,search,list);draw();
 layout.append(field,bench);content.append(layout);
 rosterViews(layout,['На поле','Футболисты'],1);
 turnPage=rosterPages(list);
 list.addEventListener('reveal-player',e=>turnPage([...list.children].indexOf(e.target)));
 if(youth){content.append(node('h3','','Таблица U19'));for(const [i,r] of world.youthTables[club(world.mine).level].entries()){const row=node('div','shared-job');row.append(node('span','',i+1),overviewLink(club(r.id),true),node('span','',r.p+' игр · '+r.pts+' очков'));content.append(row);}content.append(node('h3','','Результаты U19'));for(const round of [...world.youthRounds].reverse())for(const m of round.filter(m=>m.home===world.mine||m.away===world.mine))content.append(match(m));}
}
function trainingDialog(youth,player){if(player){const p=(youth?world.development.youth:world.development.main).find(p=>p.id===player);if(p)openSharedPlayer(p,youth);return;}dashboardYouth=youth;navigateClub('training',youth);}

const medicalInjuryNames = { light: 'Лёгкая травма', medium: 'Средняя травма', serious: 'Тяжёлая травма' };
function playerInjuryStatus(player) {
    if (!player) return null;
    const injury = world?.development?.injuries?.[player.id] ??
        world?.playerInjuries?.[player.id] ?? player.injury;
    if (!injury) return null;
    const day = world?.development?.clock ?? world?.calendar?.day;
    const days = Number.isFinite(injury.until) && Number.isFinite(day)
        ? injury.until - day : Number.isFinite(injury.days) ? injury.days : null;
    if (days !== null && days <= 0) return null;
    return { label: medicalInjuryNames[injury.severity] || 'Травмирован', days };
}

function playerInjuryBadge(player) {
    const injury = playerInjuryStatus(player);
    if (!injury) return null;
    const plus = node('span', 'kf-injury-plus', '+');
    const caption = injury.label + (injury.days === null ? '' : ' · ' + injury.days + ' игр. дн.');
    plus.title = caption;
    plus.setAttribute('role', 'img');
    plus.setAttribute('aria-label', caption);
    return plus;
}

function doctorShop(root){
 const doctor=doctorState(),asking=!!boardSelection||coachBudgetHidden(),clubId=world.mine;
 const card=node('article','store-tile kf-shop-specialist'),top=node('div','store-tile-top'),footer=node('div','store-tile-footer');
 staffStoreHeading(card,top,doctorRole);
 const action=button(doctor.hired?'В штате':asking?'Запросить':'Нанять',()=>{
  storeDialog(asking?'Запрос на найм врача':'Найм врача',form=>{
   form.append(node('p','','Врач · '+marketMoney(doctor.price)),node('p','muted','Восстановление после травм: '+doctorRecovery(doctor)+'.'));
  },()=>{
   if(world.mine!==clubId)throw Error('Клуб изменился. Открой магазин заново.');
   return act('medical',{mode:'hire',staff:doctorRole,expectedPrice:doctor.price});
  },{submit:asking?'Отправить заявку':'Подтвердить найм'});
 },doctor.hired);
 action.disabled=!world.mine||!world.development||doctor.hired||!clubCanAfford(doctor.price);
 footer.append(node('strong','store-price',marketMoney(doctor.price)),action);
 card.append(top,node('strong','store-title','Врач'),node('p','store-description',
  'Снижает риск травм и ускоряет восстановление основы и U19 · '+doctorRecovery(doctor)));
 staffStorePreview(card,doctorRole);card.append(footer);root.append(card);
}
function medicalStaffCards(){
 const doctor=doctorState(),card=node('article','kf-med-card'),development=staffDevelopment(doctorRole);
 staffRoleCard(card,doctorRole);card.dataset.specialist=doctorRole;card.dataset.hired=String(doctor.hired);
 const info=node('div','kf-med-card-info'),effect=node('div','kf-med-effect'),foot=node('div','kf-med-card-foot');
 const emblem=staffRoleIcon(doctorRole);emblem.classList.add('kf-med-emblem');info.append(emblem,node('h4','','Врач'));
 effect.append(node('span','',doctor.hired?'Восстановление при новых травмах':'Восстановление после найма'),node('strong','',doctorRecovery(doctor)));
 const action=doctor.hired&&development?staffInspect(doctorRole,development):button(doctor.hired?'Подробнее':'Магазин персонала',doctor.hired?()=>{
  storeDialog('Врач клуба',form=>form.append(node('p','','Врач лечит травмы автоматически.'),node('p','muted',doctorRecovery(doctor)+'.')),()=>Promise.resolve(true),{submit:'Закрыть'});
 }:openDoctorShop,true);
 foot.append(node('strong',doctor.hired?'kf-med-hired':'',doctor.hired?'В штате':'Вакансия'),action);
 card.append(info,effect);
 if(development){
  const progress=node('div','kf-staff-clinic-progress');progress.append(staffProgress(development,true));
  if(!doctor.hired)progress.append(staffInspect(doctorRole,development.preview||development,true));
  card.append(progress);
 }
 card.append(foot);if(doctor.hired)card.append(dismissStaffButton('medical',doctorRole,'Врач'));
 return card;
}

function medicalPanel(){
    const development = world.development;
    if (!development) {
        content.append(node('p', 'muted', 'Сначала возглавь клуб.'));
        return;
    }
    const section = node('section', 'kf-med-center');
    const head = node('div', 'kf-med-head');
    const text = node('div');
    text.append(node('h2', '', 'Медицинский центр'), node('p', 'muted small', 'Автоматическое лечение · сроки в игровых днях'));
    head.append(text, node('strong', 'store-balance', clubMoneyText()));
    const players = new Map([...development.main, ...development.youth].map(p => [p.id, p]));
    const youth = new Set(development.youth.map(p => p.id));
    const injured = Object.entries(development.injuries).map(([id, injury]) => [players.get(id), injury])
        .filter(([p]) => playerInjuryStatus(p)).sort((a, b) => a[1].until - b[1].until);
    const list = node('div', 'kf-med-list');
    const title = node('div', 'kf-med-list-head');
    title.append(node('h3', '', 'Травмированные игроки'), node('strong', '', injured.length));
    section.append(head, medicalStaffCards(), title, list);
    for (const [p, injury] of injured) {
        const team = youth.has(p.id);
        const row = node('article', 'kf-med-row');
        const identity = node('div', 'kf-med-player');
        identity.append(playerNameButton(p, () => openSharedPlayer(p, team)),
            node('small', 'muted', playerRole(p) + ' · ' + (team ? 'U19' : 'Основа')));
        const source = injury.source === 'training' ? ' · Тренировка' : injury.source === 'match' ? ' · Матч' : '';
        row.append(quality('b', 'market-online-rating', p.rating), identity,
            node('small', 'kf-med-severity', (medicalInjuryNames[injury.severity] || 'Травма') + source),
            node('strong', 'kf-med-days', Math.max(0, injury.until - development.clock) + ' дн.'));
        list.append(row);
    }
    if (!injured.length) list.append(node('p', 'kf-med-empty muted', 'Все футболисты здоровы.'));
    content.append(section);
}

const marketState={mode:'buy',query:'',role:'',tier:'',club:'',level:'',sort:'rating',term:10,page:0};let marketCache=null,marketRequest=0;if(tab==='players'){tab='transfers';marketState.mode='world';const url=new URL(location.href);url.searchParams.set('tab','transfers');history.replaceState(null,'',url);}
function marketPanelPrice(p){return Math.max(50,Math.floor((p.rating*p.rating-1000)*(world.economy?.transferPercent||70)/100));}

function marketAdvanced(){return world.marketAdvanced||{};}
function marketDo(action,data){return act(action,data).then(ok=>{if(ok)marketCache=null;return ok;});}
function marketStar(p){const selected=()=> (marketAdvanced().stars||[]).includes(p.id);const b=button(selected()?'★ В избранном':'☆ В избранное',async()=>{b.disabled=true;try{if(await marketDo('market-star',{player:p.id})){b.textContent=selected()?'★ В избранном':'☆ В избранное';b.setAttribute('aria-pressed',String(selected()));}}finally{b.disabled=false;}},true);b.setAttribute('aria-pressed',String(selected()));return b;}
function marketTradeDialog(x,kind){const p=x.player;let value,term,give;
 storeDialog(kind==='auction'?'Выставить на аукцион':kind==='exchange'?'Предложить обмен':'Переговоры о стоимости',f=>{
 f.append(playerName(p,'h3'),node('p','muted small','Рыночная стоимость: '+x.price+' KC'));
 if(kind==='exchange'){give=node('select');for(const q of world.development?.main||[]){const o=node('option','',q.name+' · '+playerRole(q)+' · '+q.rating+' · '+marketPanelPrice(q)+' KC');o.value=q.id;give.append(o);}const l=node('label');l.append(node('small','','Предложить своего футболиста'),give);f.append(l,node('p','muted small','Клуб проверит равноценность; менеджер другого клуба должен подтвердить обмен.'));return;}
 value=storeField(f,kind==='auction'?'Стартовая цена, KC':'Твоя цена, KC','number',String(x.price));value.min=Math.ceil((x.basePrice||x.price)*.5);value.max=Math.min(1000000,(x.basePrice||x.price)*2);value.required=true;
 if(kind==='auction'){term=node('select');for(const h of [1,6,24]){const o=node('option','',h+' ч');o.value=h;term.append(o);}const l=node('label');l.append(node('small','','Продолжительность'),term);f.append(l,node('p','muted small','Лот нельзя отменить после первой ставки.'));}else f.append(node('p','muted small','Игрок оценивает репутацию клуба и сумму. Менеджер другого клуба также должен согласиться.'));
 },()=>kind==='auction'?marketDo('market-auction',{mode:'list',player:p.id,price:Number(value.value),hours:Number(term.value)}):kind==='exchange'?marketDo('market-exchange',{seller:x.club,player:p.id,give:give.value}):marketDo('market-negotiate',{seller:x.club,player:p.id,price:Number(value.value)}));
}
function marketAuctionPanel(){const list=node('div','market-online-grid');content.append(node('p','muted small','Ставки резервируют KC до окончания торгов. Перебитая ставка возвращается автоматически. Для выставления игрока открой «Мой состав».'),list);for(const a of [...(marketAdvanced().auctions||[])].reverse()){
 const p=a.player,card=node('article','market-online-card');card.dataset.tier=ratingTier(p.rating);const head=node('div','market-online-source');head.append(badge(club(a.seller)));card.append(head,quality('b','market-online-rating',p.rating),playerName(p,'h3'),node('p','muted small',playerRole(p)+' · '+p.age+' лет · потенциал '+p.potential),node('strong','',(a.bid||a.start)+' KC'),node('p','muted small',({open:'Открыт до '+new Date(a.until*1000).toLocaleString('ru-RU'),sold:'Продан',expired:'Нет ставок',failed:'Сделка отменена, ставка возвращена',cancelled:'Отменён'})[a.status]||a.status));
 if(a.status==='open'){if(a.seller===world.mine&&!a.bidder)card.append(button('Снять лот',()=>marketDo('market-auction',{mode:'cancel',id:a.id}),true));else if(a.bidder===world.mine)card.append(node('p','','Твоя ставка лидирует'));else if(a.seller!==world.mine){const min=a.bidder?a.bid+Math.max(5,Math.ceil(a.bid*.05)):a.start;let v;const b=button('Ставка от '+min+' KC',()=>storeDialog('Ставка · '+p.name,f=>{v=storeField(f,'Сумма KC','number',String(min));v.min=min;v.max=world.store.wallet;v.required=true;f.append(node('p','muted small','Средства будут зарезервированы.'));},()=>marketDo('market-auction',{mode:'bid',id:a.id,price:Number(v.value)})));b.disabled=world.store.wallet<min;card.append(b);}}list.append(card);}
 if(!list.children.length)list.append(node('p','muted','Пока нет аукционов.'));
}
function marketExchangePanel(){const list=node('div','market-online-history');content.append(node('p','muted small','Выбери футболиста в разделе «Покупка» и нажми «Обмен». Предложения действуют пять туров.'),list);for(const o of [...(marketAdvanced().exchanges||[])].reverse()){const row=node('article');row.append(node('strong','',o.giveName+' ↔ '+o.takeName),node('span','',club(o.from)?.name+' ↔ '+club(o.to)?.name),node('span','',({pending:'Ожидает',accepted:'Принято',declined:'Отклонено',expired:'Истекло',cancelled:'Отменено'})[o.status]||o.status));if(o.status==='pending'){if(o.to===world.mine)row.append(button('Принять',()=>storeDialog('Подтвердить обмен',f=>f.append(node('p','',o.giveName+' ↔ '+o.takeName)),()=>marketDo('market-exchange-reply',{id:o.id,accept:true}))),button('Отклонить',()=>marketDo('market-exchange-reply',{id:o.id,accept:false}),true));else row.append(button('Отозвать',()=>marketDo('market-exchange-reply',{id:o.id,accept:false}),true));}list.append(row);}if(!list.children.length)list.append(node('p','muted','Нет предложений обмена.'));}

const scoutState={region:'Europe',country:'RU',role:'',ratingBand:'all',query:''};
const scoutRatingNames={all:'Все уровни',red:'Красный',green:'Зелёный',silver:'Серый',gold:'Золотой'};
const scoutRatingFallback={all:[0,99],red:[0,39],green:[40,64],silver:[65,84],gold:[85,99]};
function scoutRatingLabel(band,bands){const range=bands[band]||bands.all;return (scoutRatingNames[band]||scoutRatingNames.all)+' · '+range.join('–');}
function scoutRatingIcon(band){
 const icon=node('span','kf-scout-player-icon');icon.dataset.tier=band;icon.setAttribute('aria-hidden','true');
 const svg=document.createElementNS('http://www.w3.org/2000/svg','svg'),shape=document.createElementNS('http://www.w3.org/2000/svg','path');
 svg.setAttribute('viewBox','0 0 24 24');shape.setAttribute('fill','currentColor');shape.setAttribute('d','M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2H5Z');svg.append(shape);icon.append(svg);return icon;
}
function scoutRatingControls(bands,select){
 const row=node('div','kf-scout-rating-options');row.setAttribute('role','group');row.setAttribute('aria-label','Рейтинг игроков');
 for(const band of Object.keys(scoutRatingNames)){
  if(!bands[band])continue;
  const b=button('',()=>select(band),true);b.dataset.band=band;b.setAttribute('aria-label',scoutRatingLabel(band,bands));
  const copy=node('span','kf-scout-rating-copy');copy.append(node('strong','',scoutRatingNames[band]),node('small','',bands[band].join('–')));b.append(scoutRatingIcon(band),copy);row.append(b);
 }
 return row;
}
const scoutRegions={Europe:'Европа',SouthAmerica:'Южная Америка',NorthAmerica:'Северная Америка',Africa:'Африка',Asia:'Азия',Oceania:'Океания'};
const scoutRegionIcons={Europe:'◈',SouthAmerica:'◉',NorthAmerica:'◆',Africa:'☀',Asia:'✦',Oceania:'≈'};
const scoutNames=typeof Intl.DisplayNames==='function'?new Intl.DisplayNames(['ru'],{type:'region'}):null;
function scoutCountry(code){try{return scoutNames?.of(code)||code;}catch{return code;}}
function scoutFlag(code){const f=node('span','scout-flag',code);f.dataset.country=code;f.setAttribute('aria-hidden','true');return f;}

function playerFlag(p){if(!p?.country)return null;const flag=scoutFlag(p.country);flag.classList.add('player-national-flag');flag.title=scoutCountry(p.country);flag.setAttribute('aria-hidden','false');flag.setAttribute('role','img');flag.setAttribute('aria-label',scoutCountry(p.country));return flag;}
function playerName(p,tag='strong',text=p.name){const title=node(tag,'player-national-name');const flag=playerFlag(p);if(flag)title.append(flag);title.append(node('span','player-national-text',text));const injury=playerInjuryBadge(p);const marks=playerCardMarks(p);if(marks)title.append(marks);if(injury)title.append(injury);return title;}
function playerNameButton(p,click){const b=button('',click,true);b.classList.add('player-national-button');b.append(playerName(p,'span'));return b;}
function playerNationality(p){const label=node('span','player-national-country');const flag=playerFlag(p);if(flag)label.append(flag,node('span','',scoutCountry(p.country)));return label;}

function scoutCountryLabel(code,prefix='',suffix=''){const label=node('span','scout-country-label');if(prefix)label.append(node('span','',prefix));label.append(scoutFlag(code),node('span','',scoutCountry(code)+suffix));return label;}
function scoutClock(seconds){const n=Math.max(0,Math.ceil(seconds));return Math.floor(n/60)+':'+String(n%60).padStart(2,'0');}
function reserveMoveButton(p,prepare,after){
 const inReserve=(world.store?.reserve||[]).some(q=>q.id===p.id),to=inReserve?'main':'reserve',label=inReserve?'Вернуть в основу':'Перевести в резерв';
 const b=button(label,async()=>{
  prepare?.();const main=activeTacticRoster(world.development,false);
  let choice=null;
  if(inReserve&&main.length>=(world.store.mainLimit||23)){
   choice=node('select','kf-reserve-choice');choice.setAttribute('aria-label','Кого отправить в резерв');
   const blank=node('option','','Выбери игрока основы');blank.value='';choice.append(blank);
   for(const q of main){const opt=node('option','',playerRole(q)+' · '+q.name+' · '+q.rating);opt.value=q.id;choice.append(opt);}
  }
  const ok=await showGameNotice(p.name+' · '+label+'. '+(choice?'В основе нет мест. Кого отправить в резерв взамен?':'Навыки и контракт сохраняются.'),{kind:'confirm',title:'Перевод внутри клуба',confirmLabel:choice?'Обменять':label,choice});
  if(ok&&choice&&!choice.value)return gameError('Выбери футболиста для обмена.');
  if(ok&&await act('reserve-move',{player:p.id,to,club:world.mine,swap:choice?.value}))after?.();
 },true);
 b.classList.add('kf-squad-move-button');b.dataset.destination=to;b.disabled=trainingData().blocked||!canMoveSquad(false);return b;
}
function quickSaleButton(p,prepare,after){
 const base=Math.max(50,Math.floor((p.rating*p.rating-1000)*(world.economy?.transferPercent||70)/100)),price=Math.max(1,Math.floor(base*.10));
 const b=button('Быстрая продажа · '+marketMoney(price),async()=>{prepare?.();const ok=await showGameNotice(p.name+' будет немедленно продан за '+marketMoney(price)+' (10% рыночной стоимости) и станет свободным агентом. Действие необратимо.',{kind:'confirm',title:'Быстрая продажа',confirmLabel:'Продать сразу'});if(ok&&await act('quick-sale',{player:p.id,price,confirm:true}))after?.();},true);
 b.classList.add('kf-quick-sale-button');b.disabled=!world.store?.quickSale||trainingData().blocked;return b;
}
function squadMoveButton(p,youth,prepare){
 const b=button(youth?'Перевести в основу':'Перевести в U19',()=>{prepare?.();squadMoveDialog(p,youth);},true);
 b.classList.add('kf-squad-move-button');b.dataset.destination=youth?'main':'youth';b.disabled=!canMoveSquad(false)||!canMoveSquad(true);
 return b;
}
function squadMoveDialog(p,youth){
 if(document.querySelector('.kf-squad-move[open]'))return;
 const parent=$('store-dialog'),mine=world.mine,source=youth?'youth':'main',target=youth?'main':'youth',d=world.development;
 const from=youth?'U19':'Основа',to=youth?'Основа':'U19',label=youth?'Перевести в основу':'Перевести в U19';
 const dialog=node('dialog','kf-squad-move'),head=node('header','tactic-menu-head'),info=node('div'),body=node('div','tactic-menu-body');
 dialog.setAttribute('aria-label',label);
 info.append(node('small','','ПЕРЕВОД ВНУТРИ КЛУБА'),playerName(p,'h2'),node('p','muted small',detailRoleName(p)+' · '+p.age+' лет · рейтинг '+p.rating));
 const close=button('×',()=>dialog.close(),true),cancel=button('Отмена',()=>dialog.close(),true),confirm=button(label,submit);
 head.append(info,close);confirm.classList.add('kf-move-confirm');
 const route=node('div','kf-move-route'),msg=node('p','muted small'),actions=node('div','kf-move-actions');
 msg.setAttribute('role','status');
 function team(title,n,delta){const el=node('div');el.append(node('strong','',title),node('span','',n+' → '+(n+delta)));return el;}
 route.append(team(from,d[source].length,-1),node('b','','→'),team(to,d[target].length,1));
 const reason=trainingData().blocked?'Перевод станет доступен после завершения матча.':
  !youth&&p.age>=20?'В U19 можно перевести футболиста младше 20 лет.':
  d.loans?.some(l=>l.player===p.id)?'Игрок находится в аренде. Перевод недоступен.':
  d[source].length<=18?'В команде должно остаться не менее 18 футболистов.':
  d[target].length>=30?'В принимающей команде уже 30 футболистов.':'';
 msg.textContent=reason||'Перевод бесплатный. Навыки, усталость и состояние здоровья сохранятся. Стартовый состав можно изменить в тактике.';
 actions.append(cancel);if(!reason)actions.append(confirm);else cancel.textContent='Понятно';
 body.append(route,msg,actions);dialog.append(head,body);document.body.append(dialog);
 let pending=false;
 dialog.addEventListener('cancel',e=>{if(pending)e.preventDefault();});
 dialog.addEventListener('close',()=>dialog.remove(),{once:true});dialog.showModal();
 async function submit(){
  if(reason||pending)return;
  pending=close.disabled=cancel.disabled=confirm.disabled=true;confirm.textContent='Сохраняем…';
  let ok=false;
  try{
   if(!await act(youth?'youth-promote':'youth-return',{club:mine,player:p.id},{throwError:true}))throw Error('Идёт синхронизация. Повтори через несколько секунд.');
   const next=world.development,arrived=next?.[target]?.find(q=>q.id===p.id);
   if(world.mine!==mine||!arrived||next[source].some(q=>q.id===p.id))throw Error('Сервер не подтвердил перевод. Открой состав заново.');
   ok=true;
   const start=dashboardLineup(!youth).some(q=>q.id===p.id);
   squadRosterGroups[target]=start?'main':'bench';
   if(parent?.open)parent.dispatchEvent(new Event('squad-moved'));
   msg.textContent=to+' · '+(start?'Стартовый состав':'Запасные')+' · № '+arrived.number;
   msg.className='kf-move-success';info.firstChild.textContent='ПЕРЕВОД СОХРАНЁН';
   cancel.textContent='Готово';
   const show=button(youth?'Показать в основе':'Показать в U19',()=>{
    dialog.close();
    const open=()=>{navigateClub('home',!youth);showClubTactics(!youth,p.id);};
    if(parent?.open){parent.addEventListener('close',open,{once:true});parent.close();}else open();
   });
   show.classList.add('kf-move-show');actions.replaceChildren(cancel,show);show.focus();
  }catch(e){msg.textContent=e.message;msg.className='kf-move-error';}
  finally{pending=close.disabled=cancel.disabled=false;if(!ok){confirm.disabled=false;confirm.textContent=label;}}
 }
}

function scoutTermLabel(x){if(x.signed)return 'Подписан в U19';return ({declined:'Клуб отказался',new:'Доступен для предложения',accepted:'Готов подписать',premium:'Требует доплату',consider:'Хочет подумать',waiting:'Ожидаем ответ',refused:'Отказался'})[x.terms?.state]||'Уточняем условия';}
function scoutCountryCount(n){const form=new Intl.PluralRules('ru').select(n);return n+' '+(form==='one'?'страна':form==='few'?'страны':'стран');}
function scoutTripFee(t,region,country){return t.countryFees?.[country]??t.regionFees?.[region]??t.fee;}
function scoutFareRange(t,region=null){
 const fares=region?(world.scoutNetwork.regions[region]||[]).map(c=>scoutTripFee(t,region,c)):Object.values(t.countryFees||t.regionFees||{});if(!fares.length)return marketMoney(t.fee);
 const low=Math.min(...fares),high=Math.max(...fares);
 return low===high?marketMoney(low):low.toLocaleString('ru-RU')+'–'+marketMoney(high);
}
function scoutDuration(t){if(scoutCapacity().instant)return 'отчёт сразу';return t.minDays+'–'+t.maxDays+' игр. дн.';}
function scoutProfile(m,x){
 const p=x.player,terms=x.terms||{},state=terms.state||'new';
 const options=(x.contractOptions||[]).filter(o=>!(terms.rejected||[]).includes(o.seasons));
 const needsTerm=!!x.contractOptions&&['new','refused'].includes(state)&&options.length>0;
 const signing=!x.signed&&['accepted','premium'].includes(state);
 const offering=!x.signed&&(needsTerm||state==='consider');
 let contract;
 const length=n=>n===1?'1 сезон':n+' сезона';
 storeDialog('Молодой талант · '+p.name,f=>{
  const head=node('div','scout-profile-hero');
  head.append(quality('b','market-online-rating',p.rating),scoutCountryLabel(p.country,'',' · '+detailRoleName(p)+' · '+p.age+' лет'));
  f.append(head,node('p','muted small','Потенциал '+p.potential+' · молодёжный состав U19'));
  const grid=node('div','market-online-skills');
  for(const [key,label] of Object.entries(skillNames)){
   const row=node('div'),track=node('div','shared-overview-track'),fill=node('span');
   row.append(node('span','',label),quality('b','',p.skills[key]));fill.dataset.tier=ratingTier(p.skills[key]);
   fill.style.width=p.skills[key]+'%';track.append(fill);row.append(track);grid.append(row);
  }
  const status=node('div','scout-contract-status');status.dataset.state=x.signed?'signed':state;
  status.append(node('strong','',scoutTermLabel(x)));
  if(terms.seasons&&(signing||x.signed||state==='waiting'))status.append(node('small','muted',length(terms.seasons)+' · '+marketMoney(terms.price)));
  if(state==='waiting')status.append(node('p','muted small','Ответ через '+Math.max(0,terms.replyDay-(world.scoutNetwork?.day||0))+' игр. дн.'));
  else if(state==='premium')status.append(node('p','muted small','Запрашивает '+marketMoney(terms.price)));
  else if(signing&&!terms.seasons)status.append(node('p','muted small','Стоимость подписания '+marketMoney(terms.price||x.price)));
  f.append(grid,aggressionMeter(p),status);
  if(!x.signed&&state!=='declined')f.append(button('Отказаться от кандидата',async()=>{if(await act('scout-decline',{mission:m.id,player:p.id}))$('store-dialog')?.close();},true));
  if(offering&&needsTerm){
   const label=node('label','','Срок контракта');contract=node('select');
   for(const option of options){const item=node('option','',length(option.seasons)+' · '+marketMoney(option.price));item.value=option.seasons;contract.append(item);}
   label.append(contract);f.append(label);
  }
  if(offering)f.append(node('p','muted small','Игрок ответит через 2–3 игровых дня. Оплата списывается при подписании.'));
 },()=>{
  const choice=needsTerm?options.find(o=>o.seasons===Number(contract.value)):null;
  const target={mission:m.id,player:p.id};
  if(offering)return act('scout-contact',choice?{...target,...choice}:target);
  if(signing)return act('scout-sign',{...target,price:terms.price,...(terms.seasons?{seasons:terms.seasons}:{})});
  return Promise.resolve(true);
 },{submit:offering?'Отправить предложение':signing?(coachBudgetHidden()?'Запросить подписание':'Подписать в U19'):'Закрыть'});
}

// The staff book is authoritative; never invent individual names, flags or skills.
function scoutCenterMembers(development,count){
 const members=development?.members;
 if(Array.isArray(members)&&members.length)return members.filter(m=>m.hired!==false);
 if(count===1&&development?.hired!==false&&development)return [development];
 return Array.from({length:Math.max(0,count)},(_,i)=>({label:'Скаут №'+(i+1),hired:true,active:true}));
}
function scoutCenterStaffCard(member,index){
 const label=member.label||'Скаут №'+(index+1),profile=staffDisplayProfile('scout',member),identity=profile.identity||{},country=staffRosterCountry(identity.country),name=staffPersonName(identity)||label;
 const card=staffRoleCard(node('article','kf-scout-person'),'scout'),head=node('div','kf-scout-person-head'),portrait=node('span','kf-gallery-portrait'),info=node('div','kf-scout-person-info');
 const memberKey=member.profile?.editMember??member.editMember??member.member;
 if(memberKey!=null)card.dataset.scoutMember=String(memberKey);
 if(/^manager-(?:[1-9]|1[0-6])$/.test(identity.avatar||''))portrait.append(entryAvatar(identity.avatar,false));
 else portrait.append(staffRoleIcon('scout'),node('span','kf-gallery-initials',staffPersonInitials(name)));
 const bio=node('span','kf-scout-person-bio');
 if(country&&country!=='OTHER')bio.append(playerFlag({country}),node('span','',scoutCountry(country)));
 else bio.append(node('span','','Страна не указана'));
 bio.append(node('span','',Number.isInteger(identity.age)?identity.age+' лет':'Возраст не указан'));
 info.append(node('small','muted',label),node('strong','',name),bio);head.append(portrait,info);card.append(head);
 if(Number.isFinite(profile.level)&&Number.isFinite(profile.xp)&&(profile.xpNext===null||Number.isFinite(profile.xpNext)))card.append(staffProgress(profile,true));
 if(profile.attributes.length){const skills=node('div','kf-scout-person-skills');for(const a of profile.attributes){const row=node('span');row.append(node('span','',a.label),node('b','',Number.isFinite(a.value)?String(a.value):'—'));skills.append(row);}card.append(skills);}
 if(member.profile||Number.isFinite(member.level))card.append(staffInspect('scout',member));
 else card.append(node('small','muted','Сведения о сотруднике пока недоступны'));
 return card;
}
function scoutCenterStaff(data,t,slots){
 const section=node('section','kf-scout-staff'),header=node('div','kf-scout-single'),info=node('div');staffRoleCard(header,'scout');
 info.append(node('strong','','Скауты · '+slots.staff),node('small','muted',scoutDuration(t)+' · до '+t.count+' игроков за вылет'));
 header.append(staffRoleIcon('scout'),info,node('small','scout-count-label',slots.staff?'Свободно '+slots.free+' из '+slots.staff:'Требуется найм'));
 // A dismissal still uses the established tier-based endpoint, not a misleading personal button.
 const dismissSlot=data.tiers.find(item=>scoutHiredCount(item.id)>0&&canDismissStaff('scout',item.id));
 if(dismissSlot)header.append(dismissStaffButton('scout',dismissSlot.id,'Скаут'));
 section.append(header);const members=scoutCenterMembers(staffDevelopment('scout'),slots.staff);
 if(members.length){const grid=node('div','kf-scout-staff-grid');for(const [i,member] of members.entries())grid.append(scoutCenterStaffCard(member,i));if(members.length>10){grid.classList.add('is-large');grid.tabIndex=0;grid.setAttribute('role','region');grid.setAttribute('aria-label','Список всех скаутов');}section.append(grid);}
 return section;
}

function scoutPanel(){
 const data=world.scoutNetwork;if(!world.mine||!data?.tiers){content.append(node('p','muted','Сначала возглавь клуб.'));return;}
 const s=scoutState,t=data.tiers.find(q=>q.id==='elite');if(!t)return;
 const bands=data.ratingBands||scoutRatingFallback,slots=scoutCapacity(),root=node('section','scout-network'),intro=node('div','scout-network-head'),title=node('div'),balance=node('div','scout-wallet');
 if(!bands[s.ratingBand])s.ratingBand='all';
 title.append(node('p','eyebrow','KHAIB / GLOBAL SCOUTING'),node('h2','','Поиск молодых талантов'),node('p','muted small',slots.instant?'Отчёт приходит сразу после отправки.':'Выбери страну, амплуа и рейтинг. Скаутов можно нанять в магазине персонала.'));balance.append(node('small','muted',clubMoneyLabel().toUpperCase()),node('strong','',clubMoneyText()),node('small','muted','U19 · '+world.development.youth.length+'/30'));intro.append(title,balance);root.append(intro);
 root.append(scoutCenterStaff(data,t,slots));
 const route=node('div','scout-route'),regionGrid=node('div','scout-region-grid'),countryGrid=node('div','scout-country-grid'),search=node('input','scout-country-search'),roleBox=node('div','scout-role-grid'),summary=node('div','scout-dispatch');
 const send=button('Отправить скаута',()=>{
  if(!slots.staff){shopGroup='staff';navigateClub('shop');return;}
  const {country,region,role}=s,price=scoutTripFee(t,region,country),request=careerRole()==='coach';
  const selection={tier:t.id,country,role,ratingBand:s.ratingBand,price};
  let to;
  storeDialog(request?'Запрос на отправку скаута':'Скаутская экспедиция',f=>{
   f.append(scoutCountryLabel(country,scoutRegions[region]+' · '),
    node('p','muted small',(role?marketRole(role):'Все амплуа')+' · '+scoutRatingLabel(selection.ratingBand,bands)+' · '+scoutDuration(t)));
   const bill=node('div','scout-trip-bill');
   for(const [label,cost] of (request?[['Вылет',price]]:[['Вылет',price],['Останется в бюджете',world.store.wallet-price]])){
    const row=node('div');row.append(node('span','',label),node('strong','',marketMoney(cost)));bill.append(row);
   }
   f.append(bill);
   if(request)to=scoutApproverField(f);
   f.append(node('p','muted small',request?'Вылет оплачивается из бюджета клуба после согласования.':slots.instant?'Отчёт придёт сразу после оплаты.':'Оплата спишется сразу. Отчёт появится в разделе «Скауты» после возвращения.'));
  },()=>request?scoutBoardRequest(to.value,'scout-send',selection):act('scout-send',selection),{submit:request?'Отправить заявку':'Отправить за '+marketMoney(price)});
 });
 const ratings=scoutRatingControls(bands,band=>{s.ratingBand=band;update();});
 function update(){
  const fee=scoutTripFee(t,s.region,s.country);
  for(const b of ratings.children)b.setAttribute('aria-pressed',String(b.dataset.band===s.ratingBand));
  for(const b of regionGrid.children){
   const key=b.dataset.region,range=scoutFareRange(t,key);
   b.setAttribute('aria-pressed',String(key===s.region));
   b.querySelector('.scout-region-fare').textContent=range;
   b.title=scoutRegions[key]+' · Скаут · '+range;
  }
  for(const b of countryGrid.querySelectorAll('button[data-country]')){
   const code=b.dataset.country,price=scoutTripFee(t,s.region,code);
   b.setAttribute('aria-pressed',String(code===s.country));
   b.querySelector('.scout-country-price').textContent=marketMoney(price);
   b.title=scoutCountry(code)+' · Скаут · '+marketMoney(price);
  }
  for(const b of roleBox.children)b.setAttribute('aria-pressed',String(b.dataset.role===s.role));
  summary.replaceChildren();const details=node('div'),hired=slots.staff>0;
  details.append(scoutCountryLabel(s.country,'Скаут → '),node('small','muted',scoutRegions[s.region]+' · '+scoutRatingLabel(s.ratingBand,bands)+' · 14–16 лет'));
  const amount=node('strong','scout-dispatch-price','Вылет '+marketMoney(fee));amount.setAttribute('aria-live','polite');
  summary.append(details,amount,send);
  const origin=node('div','scout-route-point'),destination=node('div','scout-route-point'),flight=node('div','scout-route-line');
  origin.append(clubCrest(club(world.mine)),node('span','',club(world.mine).name));
  destination.append(scoutFlag(s.country),node('span','',scoutCountry(s.country)));flight.append(node('span','','✈'));route.replaceChildren(origin,flight,destination);
  const free=slots.free;
  details.append(node('small','scout-count-label','Свободно '+free+' из '+slots.staff));
  send.disabled=hired&&(!free||!clubCanAfford(fee)||world.development.youth.length>=30);
  send.textContent=!hired?'Открыть магазин':!free?'Все скауты заняты':!clubCanAfford(fee)?'Недостаточно KC':world.development.youth.length>=30?'U19 заполнен':careerRole()==='coach'?'Запросить вылет':'Отправить скаута';
 }

 const geo=node('div','scout-geography'),geoLeft=node('div','scout-region-panel'),geoRight=node('div','scout-country-panel');geoLeft.append(node('h3','','1. Направление'),node('p','muted small','Стоимость вылета по странам региона'),regionGrid);geoRight.append(node('h3','','2. Страна'),search,countryGrid,node('small','scout-country-hint','Чем ниже доход на человека в стране, тем дешевле вылет в пределах региона.'));geo.append(geoLeft,geoRight);root.append(geo);

 search.type='search';search.placeholder='Найти страну в регионе';search.value=s.query;search.setAttribute('aria-label','Найти страну');
 function drawCountries(){countryGrid.replaceChildren();const q=s.query.toLowerCase().trim();for(const code of [...(data.regions[s.region]||[])].sort((a,b)=>scoutCountry(a).localeCompare(scoutCountry(b),'ru'))){const name=scoutCountry(code);if(q&&!name.toLowerCase().includes(q)&&!code.toLowerCase().includes(q))continue;const b=node('button','scout-country');b.type='button';b.dataset.country=code;const label=node('span','scout-country-text');label.append(node('strong','',name),node('small','scout-country-price'));b.append(scoutFlag(code),label,node('span','scout-country-check','✓'));b.onclick=()=>{s.country=code;update();};countryGrid.append(b);}if(!countryGrid.children.length)countryGrid.append(node('p','muted small','Страны не найдены'));update();}
 for(const [key,codes] of Object.entries(data.regions)){const b=node('button','scout-region');b.type='button';b.dataset.region=key;b.append(node('span','scout-region-icon',scoutRegionIcons[key]||'◎'),node('strong','',scoutRegions[key]||key),node('small','scout-region-meta',scoutCountryCount(codes.length)),node('span','scout-region-fare'));b.onclick=()=>{s.region=key;s.country=codes[0];s.query='';search.value='';drawCountries();};regionGrid.append(b);}
 search.oninput=()=>{s.query=search.value;drawCountries();};root.append(node('h3','','3. Амплуа'),roleBox);for(const role of ['','ВРТ','ЗАЩ','ПЗ','НАП']){const b=node('button','scout-role');b.type='button';b.dataset.role=role;b.append(marketFilterArt('role',role),node('span','',role?marketRole(role):'Все амплуа'));b.onclick=()=>{s.role=role;update();};roleBox.append(b);}root.append(node('h3','','4. Рейтинг игроков'),ratings,summary,route);
 const tasks=node('section','scout-missions');tasks.append(node('h3','','Экспедиции и отчёты'));const visibleMissions=data.missions.filter(m=>m.status==='active'||m.players.length||!m.resolvedCount);for(const m of [...visibleMissions].reverse()){const card=node('article','scout-mission');const h=node('div','scout-mission-head'),info=node('div');info.append(scoutCountryLabel(m.country),node('small','muted','Скаут · '+(m.ratingBand?scoutRatingLabel(m.ratingBand,bands)+' · ':'')+(m.role?marketRole(m.role):'Все амплуа')+(m.fee!=null?' · Вылет '+marketMoney(m.fee):'')));h.append(info,node('span','scout-mission-status',m.status==='active'?'В поиске':m.players.length?'Найдено: '+m.players.length:'Без результата'));card.append(h);
 if(m.status==='active'){const progress=node('div','scout-progress'),fill=node('span');progress.append(fill);const count=node('p','muted small');if(Number.isFinite(m.dueDay)){const remaining=Math.max(0,m.dueDay-data.day),duration=Math.max(1,m.dueDay-m.startDay);fill.style.width=Math.max(0,Math.min(100,100*(1-remaining/duration)))+'%';count.textContent='Осталось '+remaining+' из '+duration+' игр. дн.';}else{const remaining=Math.max(0,m.until-(Date.now()/1000+serverOffset));fill.style.width=Math.max(0,Math.min(100,100*(1-remaining/Math.max(1,m.until-m.created))))+'%';count.textContent='Осталось '+scoutClock(remaining);count.dataset.scoutUntil=m.until;count.dataset.scoutCreated=m.created;}card.append(progress,count);}
 else{if(!m.players.length)card.append(node('p','scout-empty-report','Подходящие футболисты не найдены. Стоимость вылета '+marketMoney(m.fee)+' не возвращается.'));const players=node('div','scout-player-grid');for(const x of m.players){const p=x.player,b=node('button','scout-player');b.type='button';b.dataset.tier=ratingTier(p.rating);const info=node('div');info.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет · ПОТ '+p.potential));const status=node('small','scout-contract-tag',scoutTermLabel(x));status.dataset.state=x.signed?'signed':x.terms?.state||'unknown';info.append(status);b.append(quality('b','market-online-rating',p.rating),info,node('strong','',x.signed?'✓ U19':x.terms?.state==='refused'?'—':marketMoney(x.terms?.price||x.price)));b.onclick=()=>scoutProfile(m,x);players.append(b);}card.append(players);}tasks.append(card);}
 if(!visibleMissions.length)tasks.append(node('p','muted','Нет активных экспедиций и кандидатов. Отправь скаута, когда он доступен.'));root.append(tasks);content.append(root);drawCountries();
}
function scoutCountdown(){for(const e of document.querySelectorAll('[data-scout-until]')){const until=Number(e.dataset.scoutUntil),created=Number(e.dataset.scoutCreated),remaining=Math.max(0,until-(Date.now()/1000+serverOffset));e.textContent=remaining?'Осталось '+scoutClock(remaining):'Отчёт готовится…';const fill=e.previousElementSibling?.firstElementChild;if(fill)fill.style.width=Math.max(0,Math.min(100,100*(1-remaining/(until-created))))+'%';}}

function marketScoutForm(){const report=marketAdvanced().scout;content.append(button('Настроить поиск скаута',()=>{let role,budget,age;storeDialog('Задание скауту',f=>{role=node('select');for(const v of ['','ВРТ','ЗАЩ','ПЗ','НАП']){const o=node('option','',v||'Все амплуа');o.value=v;role.append(o);}role.value=report?.role||'';const l=node('label');l.append(node('small','','Амплуа'),role);f.append(l);budget=storeField(f,'Бюджет, KC','number',String(report?.budget||Math.max(50,world.store.wallet)));budget.min=50;budget.max=1000000;budget.required=true;age=storeField(f,'Максимальный возраст','number',String(report?.age||23));age.min=18;age.max=35;age.required=true;f.append(node('p','muted small','Скаут подберёт до 12 игроков по потенциалу, рейтингу и стоимости.'));},()=>marketDo('market-scout',{role:role.value,budget:Number(budget.value),age:Number(age.value)}));}));if(report)content.append(node('p','muted small','Отчёт · '+gameDate(report.clock)+' · '+(report.role||'Все амплуа')+' · до '+report.budget+' KC · до '+report.age+' лет'));else content.append(node('p','muted small','Создай задание, чтобы получить рекомендации.'));}


function marketMoney(n){return Number(n||0).toLocaleString('ru-RU')+' KC';}
function marketRole(role){return ({'ВРТ':'Вратарь','ЗАЩ':'Защитник','ПЗ':'Полузащитник','НАП':'Нападающий'})[role]||role;}
function marketSource(x){const c=x.club?club(x.club):null,h=node('div','market-online-source');if(c)h.append(badge(c),node('small','muted',clubLeagueName(c)));else h.append(node('span','market-source-symbol',x.player.famous?'★':'◎'),node('span','',x.player.countryName||'Мировой рынок'));return h;}
function marketProfile(x,mode){
 const p=x.player,c=x.club?club(x.club):null,own=x.club===world.mine,kind=x.marketMode||mode,available=x.available!==false||x.interest?.status==='refused';
 const old=$('market-player-profile');if(old?.open)return;old?.remove();const d=node('dialog','store-dialog market-player-profile');d.id='market-player-profile';d.dataset.tier=ratingTier(p.rating);
 const header=node('div','squad-popup-head'),identity=node('div','market-profile-heading');identity.append(node('p','eyebrow','ПРОФИЛЬ ФУТБОЛИСТА'),playerName(p,'h2'));header.append(identity,button('×',()=>d.close(),true));d.append(header);
 const hero=node('div','market-profile-hero'),meta=node('div');meta.append(marketSource(x),playerNationality(p),node('strong','',detailRoleName(p)+' · '+p.age+' лет'),node('small','muted','Потенциал '+p.potential));hero.append(quality('b','market-online-rating',p.rating),meta);d.append(hero);if(p.fatigue!==undefined)d.append(fatigueMeter(p));
 const stats=node('div','market-online-skills');for(const [k,label] of Object.entries(skillNames)){const row=node('div'),meter=node('div','shared-overview-track'),fill=node('span');row.append(node('span','',label),quality('b','',p.skills[k]));fill.dataset.tier=ratingTier(p.skills[k]);fill.style.width=p.skills[k]+'%';meter.append(fill);row.append(meter);stats.append(row);}d.append(node('h3','','Характеристики'),stats,aggressionMeter(p));
 const counter=marketAdvanced().counters?.[p.id]?.condition||x.counterOffer;
 const contract=transferContracts().find(q=>q.player===p.id);
 const quote=node('div','market-interest');
 quote.append(node('span','muted small',own?'Твой футболист':available?'Рыночная стоимость':'Временно недоступен'),node('strong','',marketMoney(x.basePrice||x.price)));
 if(!available&&x.interest?.reason)quote.append(node('small','muted',x.interest.reason));
 if(!counter&&!contract)d.append(quote);else if(counter){const saved=node('div','market-counter');drawMarketCounter(saved,counter);d.append(saved);}
 const actions=node('div','market-profile-actions'),closeThen=fn=>()=>{d.close();fn();};
 if(own&&!boardSelection){if((marketAdvanced().outgoing||[]).some(l=>l.player.id===p.id&&l.status==='open'))actions.append(button('Мои трансферы',closeThen(()=>{marketState.mode='mine';render();})));else actions.append(button('Продать',closeThen(()=>marketOutgoing(p,'sale'))),button('Отдать в аренду',closeThen(()=>marketOutgoing(p,'loan')),true),button('Выставить на аукцион',closeThen(()=>marketTradeDialog(x,'auction')),true));if(world.store?.quickSale)actions.append(quickSaleButton(p,()=>d.close()));}
 else if((contract||counter)&&world.mine&&!own){
  if(contract?.status==='ready')actions.append(button('Подписать контракт',closeThen(()=>openContract(contract))));
  else if(counter?.accepted&&!contract)actions.append(counterAction(p.id,marketAdvanced().counters?.[p.id]||{condition:counter,seller:x.club,action:x.club?'market-negotiate':kind==='free'?'market-free-sign':'prospect-buy'},d));
  else if(!boardSelection)actions.append(button(contract?'Переговоры · '+gameDate(contract.due):'Мои условия',closeThen(openMarketContracts)));
  if(counter&&!contract){const revised=button('Улучшить предложение',closeThen(()=>marketOffer(x,kind)),true);actions.append(revised);}
 }
 else if(available&&world.mine&&!own){
  const blocked=trainingData().blocked;
  const offer=button('Сделать предложение',closeThen(()=>marketOffer(x,kind)));
  offer.disabled=blocked;actions.append(offer);
  if(c&&!boardSelection&&!coachBudgetHidden()){const exchange=button('Предложить обмен',closeThen(()=>marketTradeDialog(x,'exchange')),true);exchange.disabled=blocked;actions.append(exchange);}
  if(c&&(!c.managed||c.bankOwned)){const rent=button('Арендовать',closeThen(()=>marketOffer(x,kind,true)),true);rent.disabled=blocked;actions.append(rent);}
 }
 if(world.mine&&!own&&!boardSelection)actions.append(marketStar(p));d.append(actions);d.addEventListener('close',()=>d.remove());document.body.append(d);d.showModal();
}
function drawMarketCounter(box,offer){
 box.replaceChildren();box.hidden=!offer;if(!offer)return;
 const detail=({medical:()=>'Нанять врача',stadium:()=>'Стадион от '+offer.target.toLocaleString('ru-RU')+' мест',rating:()=> 'Рейтинг стартового состава от '+offer.target,price:()=>'Фиксированная сумма'})[offer.kind]?.();
 const status=offer.accepted?'Игрок согласен на переход. Условия зафиксированы.':offer.met?(offer.replyDay?'Игрок ответит '+gameDate(offer.replyDay)+'.':'Условие выполнено. Ожидается ответ игрока.'):'После выполнения условия игрок ответит через 1–2 игровых дня.';
 box.append(node('strong','','Встречное предложение игрока'),node('span','',detail+' · '+marketMoney(offer.price)),node('small','muted',status));
 box.dataset.met=String(offer.met);
}
function marketOffer(x,kind,rent=false){
 let amount,term,counter;
 const p=x.player,base=x.basePrice||x.price;
 const action=rent?'player-rent':x.club?'market-negotiate':kind==='free'?'market-free-sign':'prospect-buy';
 storeDialog(rent?'Аренда · '+p.name:'Предложение · '+p.name,f=>{
  const details=node('div','market-interest'),reference=node('strong');
  details.append(node('span','muted small',rent?'Рыночная стоимость аренды':'Рыночная стоимость'),reference);
  f.append(details);
  appendPlayingTime(f,x.playingTime);
  if(rent){
   const label=node('label','','Срок аренды');term=node('select');
   for(const n of [5,10,15]){const option=node('option','',n+' туров');option.value=n;term.append(option);}
   label.append(term);f.append(label);
  }
  counter=node('div','market-counter');f.append(counter);drawMarketCounter(counter,rent?null:x.counterOffer);
  amount=storeField(f,'Предлагаемая сумма, KC','number');amount.required=true;amount.step=1;
  function setReference(){
   const price=rent?Math.max(10,Math.ceil((x.transferValue||base)*Number(term.value)*.024/5)*5):base;
   reference.textContent=marketMoney(price);
   amount.min=Math.max(1,Math.ceil(price*.5));amount.max=Math.min(clubRequestLimit(),1000000,price*8);
   const agreed=!rent&&x.counterOffer?.accepted?x.counterOffer.price:rent?Math.max(price,Math.ceil(price*(x.askFactor||100)/100)):x.price||price;
   amount.value=Math.min(agreed,Number(amount.max));
  }
  if(term)term.onchange=setReference;setReference();
  f.append(node('p','muted small','Игрок оценит сумму и уровень клуба. При отказе деньги не списываются.'));
 },async()=>{try{return await marketDo(action,{player:p.id,price:Number(amount.value),offer:true,playingTime:x.playingTime||'none',...(x.club?{seller:x.club}:{}),...(term?{term:Number(term.value)}:{})});}catch(error){if(error.counterOffer){x.counterOffer=error.counterOffer;marketCache=null;
 world.marketAdvanced??={};const counters=world.marketAdvanced.counters={...(world.marketAdvanced.counters||{})};
 counters[p.id]={name:p.name,condition:x.counterOffer,seller:x.club||null,action};drawMarketCounter(counter,x.counterOffer);
 const form=amount.form;amount.closest('label').hidden=true;amount.disabled=true;form.querySelector('[type=submit]').hidden=true;
 form.querySelectorAll('p.muted,.market-interest').forEach(el=>el.hidden=true);
 throw Error('Условия сохранены в разделе «Контракты».');}throw error;}},{submit:boardSelection||coachBudgetHidden()?'Отправить на согласование':'Сделать предложение'});
}
function marketPlayerCard(x,mode){
 const p=x.player,card=node('button','market-online-card market-compact-card');card.type='button';card.dataset.tier=ratingTier(p.rating);card.setAttribute('aria-label','Открыть профиль '+p.name);card.onclick=()=>marketProfile(x,mode);
 const identity=node('div','market-online-identity'),info=node('div');info.append(playerName(p),node('small','',playerRole(p)+' · '+p.age+' лет'));identity.append(quality('b','market-online-rating',p.rating),info);
 const foot=node('div','market-compact-foot');foot.append(node('span','muted small','ПОТ '+p.potential),node('strong','',marketMoney(x.basePrice||x.price)));const status=node('span','market-compact-status',x.available===false&&x.interest?.status!=='refused'?'Недоступен':p.famous?'Звёздный игрок':x.marketMode==='free'?'Свободный агент':'Открыть профиль →');
 const terms=marketAdvanced().counters?.[p.id]?.condition||x.counterOffer,contract=transferContracts().find(q=>q.player===p.id);
 if(terms||contract){foot.lastChild.textContent=marketMoney(contract?.amount??terms.price);status.textContent=contract?.status==='ready'?'Подписать контракт →':contract?'Идут переговоры':terms.accepted?'Условия согласованы →':'Условия футболиста →';card.classList.add('has-terms');}
 card.append(marketSource(x),identity,foot,status);return card;
}

function marketOutgoing(p,mode){let term=marketState.term;const existing=(marketAdvanced().outgoing||[]).find(l=>l.player.id===p.id&&l.status==='open');if(existing){marketState.mode='mine';render();return;}storeDialog(mode==='loan'?'Выставить в аренду':'Выставить на продажу',f=>{f.append(playerName(p,'h3'),node('p','muted small','Торги длятся 3–10 игровых дней. Каждый клуб может прислать только одно предложение. Лучшее действительное предложение принимается автоматически.'));if(mode==='loan'){const sel=node('select');for(const n of [5,10,15]){const o=node('option','',n+' туров аренды');o.value=n;sel.append(o);}sel.value=term;sel.onchange=()=>term=Number(sel.value);f.append(sel);}},async()=>{const ok=await marketDo('outgoing-list',{player:p.id,mode,term});if(ok){marketState.mode='mine';render();}return ok;},{submit:'Выставить игрока'});}
let humanMarketMode='sale',marketDisplay='cards';
const humanFilters={query:'',role:'',sort:'rating',affordable:false,page:0};
try{if(localStorage.getItem('kf-market-display')==='list')marketDisplay='list';}catch{}
function marketViewSwitch(grid,onView){const root=node('div','market-view-switch');root.setAttribute('role','group');root.setAttribute('aria-label','Вид трансферного рынка');const buttons=[];for(const [v,label,icon] of [['cards','Карточки','▦'],['list','Список','≡']]){const b=button('',()=>{marketDisplay=v;try{localStorage.setItem('kf-market-display',v);}catch{}paint();onView?.();},true);b.append(node('span','market-view-icon',icon),node('span','market-view-label',label));b.setAttribute('aria-label',label);buttons.push([v,b]);root.append(b);}function paint(){grid.classList.toggle('market-list-view',marketDisplay==='list');for(const [v,b] of buttons)b.setAttribute('aria-pressed',String(v===marketDisplay));}paint();return root;}
let selectedTransferView='ready';
let transferDecisionClub=null;
let rosterQueries={main:'',youth:''};
const seenTransferDecisions=new Set();
function transferDecisionTitle(direction){
 return ({buy:'Покупка футболиста',loan:'Аренда в клуб',sell:'Продажа футболиста',lend:'Отдать в аренду', 'list-sale':'Выставить на продажу','list-loan':'Выставить на аренду',staff:'Договор клуба'})[direction]||'Контракт';
}
function transferDecisionAccept(direction){
 return ({buy:'Подписать покупку',loan:'Оформить аренду',sell:'Подтвердить продажу',lend:'Отдать игрока в аренду','list-sale':'Выставить на продажу','list-loan':'Выставить на аренду'})[direction]||'Подписать';
}
function activeTransferDecisions(){
 const team=world.mine,role=careerRole();
 if(!team||!['coach','manager','president'].includes(role))return [];
 const all=world.store?.contracts||[],rows=[];
 for(const q of all){
  if(!['buy','loan','sell'].includes(q.kind)||!['waiting','ready'].includes(q.status))continue;
  if(q.canSign===false&&!q.canReview)continue;
  const condition=q.player?marketAdvanced().counters?.[q.player]?.condition:null;
  rows.push({...q,condition:condition?.accepted?condition:null,type:'contract',key:'contract:'+q.id});
 }
 if(role!=='coach'&&!world.store?.employment?.job){
  for(const [pid,x] of Object.entries(marketAdvanced().counters||{})){
   if(!x.condition?.accepted||all.some(q=>q.player===pid&&['ready','waiting'].includes(q.status))||(world.transfers||[]).some(o=>o.buyer===team&&o.player===pid&&o.status==='pending'))continue;
   rows.push({id:pid,name:x.name,key:'counter:'+pid,type:'counter',status:'ready',direction:'buy',amount:x.condition.price,otherClub:x.seller,condition:x.condition,playerProfile:x.player});
  }
 }
 return rows.sort((a,b)=>Number(b.status==='ready')-Number(a.status==='ready')||(a.expires??Infinity)-(b.expires??Infinity));
}
function transferDecisionButton(root){
 const rows=activeTransferDecisions();
 if(!rows.length)return;
 const ready=rows.filter(q=>q.status==='ready').length;
 const trigger=button('',()=>openTransferDecisions(ready?'ready':'waiting'),true);
 trigger.classList.add('kf-deal-trigger');trigger.append(tileIcon('shirt'),node('span','','Трансферные решения'),node('b','',ready||rows.length));root.append(trigger);
}
function transferDecisionCard(q,dialog){
 const card=node('article','kf-deal-card'),identity=node('div','kf-deal-identity'),copy=node('div'),tags=node('div','kf-deal-tags');
 const outgoing=['sell','lend','list-sale','list-loan'].includes(q.direction);
 card.dataset.direction=outgoing?'outgoing':'incoming';
 const title=q.type==='counter'||q.condition?.accepted?'Игрок согласился на переход':transferDecisionTitle(q.direction);
 tags.append(node('span','kf-deal-type',title),node('span','muted small',q.status==='waiting'?'Переговоры до '+gameDate(q.due):q.expires?'Ответ до '+gameDate(q.expires):'Условия согласованы'));
 copy.append(tags,node('h3','',staffContractTitle(q)));
 if(q.otherClub&&club(q.otherClub))copy.append(node('small','muted',(outgoing?'Куда · ':'Откуда · ')+club(q.otherClub).name));
 identity.append(tileIcon(outgoing?'compass':'shirt'),copy,node('strong','kf-deal-amount',(q.amount>=0?'−':'+')+marketMoney(Math.abs(q.amount))));
 if(q.amount===0)identity.lastChild.textContent='Без списания КС';
 card.append(identity);
 const profile=approvalProfile(q);if(profile)card.append(profile);
 if(q.condition){const terms=node('div','market-counter');drawMarketCounter(terms,q.condition);card.append(terms);}
 const playing=playingTimeLabel(q.playingTime);
 if(playing||q.loanDays)card.append(node('p','kf-deal-term',[playing,q.loanDays?'Аренда · '+q.loanDays+' игр. дн.':''].filter(Boolean).join(' · ')));
 if(q.managerReview)card.append(node('p','muted small',q.managerReview.accept?'Менеджер рекомендует подписать.':'Менеджер рекомендует отказаться.'));
 if(outgoing)card.append(node('p','kf-outgoing-note',q.direction==='lend'?'Футболист временно покинет клуб по условиям аренды.':q.direction==='sell'?'После подписи футболист перейдёт в другой клуб.':'Игрок останется в составе, пока отдельный контракт о переходе не будет подписан.'));
 const actions=node('div','kf-deal-actions'),feedback=node('p','kf-deal-feedback');feedback.setAttribute('role','status');
 async function decide(accept){
  if(busy)return;
  for(const b of actions.children)b.disabled=true;
  const action=q.type==='counter'?'counter-decide':q.canReview?'contract-review':'contract-sign';
  try{
   const ok=await act(action,q.type==='counter'?{player:q.id,accept}:{id:q.id,accept},{throwError:true});
   if(!ok)return;
   marketCache=null;
   const actual=q.type==='contract'?(world.store?.contracts||[]).find(x=>x.id===q.id):null;
   if(actual?.status==='failed'){feedback.textContent=actual.error||'Операцию выполнить не удалось.';return;}
   if(accept&&actual?.status==='signed'&&actual.player&&['buy','loan'].includes(actual.kind)){
    card.classList.add('kf-deal-done');actions.replaceChildren(button('Найти игрока в составе',()=>{dialog.close();locateSignedPlayer(actual.player,actual.signedTeam==='youth');}));
    feedback.textContent='Футболист зачислен в состав.';return;
   }
   drawTransferDecisions(dialog);
  }catch(error){feedback.textContent=error.message||'Не удалось сохранить решение.';}
  finally{for(const b of actions.children)b.disabled=false;}
 }
 if(q.status==='ready')actions.append(button(q.type==='counter'?'Принять условия':q.canReview?'Рекомендовать подписать':transferDecisionAccept(q.direction),()=>decide(true)));
 actions.append(button(q.canReview?'Рекомендовать отказ':'Отказаться',()=>decide(false),true));
 card.append(actions,feedback);return card;
}
function drawTransferDecisions(dialog){
 const rows=activeTransferDecisions(),body=dialog.querySelector('.kf-deal-body'),tabs=dialog.querySelector('.kf-deal-tabs');
 tabs.replaceChildren();body.replaceChildren();
 const ready=rows.filter(q=>q.status==='ready'),waiting=rows.filter(q=>q.status==='waiting');
 if(selectedTransferView==='ready'&&!ready.length&&waiting.length)selectedTransferView='waiting';
 for(const [key,label,items] of [['ready','К решению',ready],['waiting','Переговоры',waiting]]){
  const b=button(label+' · '+items.length,()=>{selectedTransferView=key;drawTransferDecisions(dialog);},key!==selectedTransferView);b.setAttribute('aria-pressed',String(key===selectedTransferView));tabs.append(b);
 }
 const rowsToShow=selectedTransferView==='ready'?ready:waiting;
 for(const q of rowsToShow)body.append(transferDecisionCard(q,dialog));
 if(!rowsToShow.length)body.append(node('p','muted','В этом разделе пока нет предложений.'));
}
function openTransferDecisions(view='ready'){
 if(document.querySelector('dialog[open]'))return;
 const rows=activeTransferDecisions();
 if(!rows.length)return;
 selectedTransferView=view;transferDecisionClub=world.mine;
 const d=node('dialog','store-dialog kf-deals-dialog'),head=node('header','kf-deals-head'),text=node('div');
 d.id='store-dialog';const title=node('h2','','Трансферные решения');title.id='kf-deals-title';d.setAttribute('aria-labelledby',title.id);
 text.append(node('small','muted',club(world.mine)?.name||''),title);
 head.append(tileIcon('shirt'),text,button('Закрыть ×',()=>d.close(),true));
 const nav=node('nav','kf-deal-tabs');nav.setAttribute('aria-label','Статус переговоров');
 d.append(head,nav,node('section','kf-deal-body'));
 d.addEventListener('close',()=>{d.remove();if(transferDecisionClub===world?.mine&&tab==='home')content.querySelector('.kf-deal-trigger')?.focus({preventScroll:true});});
 for(const q of rows.filter(q=>q.status==='ready'))seenTransferDecisions.add(world.mine+':'+q.key);
 document.body.append(d);drawTransferDecisions(d);d.showModal();
}
function showNewTransferDecisions(){
 if(document.hidden||tab!=='home'||embedded||document.querySelector('dialog[open]'))return;
 const f=world.event?.matches?.find(m=>[m.home,m.away].includes(world.mine)&&m.hg==null);
 if(f?.live||f?.readyDeadline)return;
 if(activeTransferDecisions().some(q=>q.status==='ready'&&!seenTransferDecisions.has(world.mine+':'+q.key)))openTransferDecisions();
}
function locateSignedPlayer(pid,youth=false){
 const key=youth?'youth':'main';rosterQueries[key]='';squadRosterGroups[key]='all';
 navigateClub(youth?'youth':'squad',youth);
 const row=[...content.querySelectorAll('.shared-squad-row')].find(x=>x.dataset.player===pid);
 if(row){row.dispatchEvent(new Event('reveal-player',{bubbles:true}));row.classList.add('kf-recent-signing');row.scrollIntoView({block:'nearest'});row.querySelector('button')?.focus({preventScroll:true});}
}
function recentSquadDeals(root,players,youth){
 const ids=new Map(players.map(p=>[p.id,p]));
 const deals=(world.transferHistory||[]).filter(x=>x.to===world.mine&&ids.has(x.player)).slice(-5).reverse();
 if(!deals.length)return;
 const box=node('section','kf-recent-signings');
 box.append(node('h3','','Недавние пополнения состава'));
 for(const move of deals){
  const p=ids.get(move.player),row=node('div','kf-recent-signing-row');
  row.append(playerNameButton(p,()=>locateSignedPlayer(p.id,youth)),node('span','muted small',move.type==='loan'?'Аренда · '+gameDate(move.clock):move.type==='loan-return'?'Вернулся из аренды · '+gameDate(move.clock):'Зачислен · '+gameDate(move.clock)));box.append(row);
 }
 root.append(box);
}


function transferContracts(){return (world.store?.contracts||[]).filter(q=>['buy','loan'].includes(q.kind)&&['waiting','ready'].includes(q.status));}
function openMarketContracts(){marketState.mode='contracts';marketState.page=0;marketCache=null;render();}
function counterAction(pid,x,dialog){
 const data={player:pid,price:x.condition.price,offer:true,...(x.seller?{seller:x.seller}:{})};
 const awaiting=(world.transfers||[]).some(o=>o.buyer===world.mine&&o.player===pid&&o.status==='pending');
 if(awaiting)return node('small','muted','Ждём решения клуба продавца');
 const coach=careerRole()==='coach'&&!boardSelection;
 const label=boardSelection?'На согласование':coach?'Попросить президента':x.seller&&club(x.seller)?.managed&&!club(x.seller)?.bankOwned?'Направить клубу':'Подготовить контракт';
 return button(label,()=>{
  dialog?.close();
  storeDialog(label,f=>{const box=node('div','market-counter');drawMarketCounter(box,x.condition);f.append(box);},async()=>{
   const ok=coach?await act('board-request',{to:'president',kind:'market',action:x.action,selection:data}):await marketDo(x.action,data);
   if(ok&&coach)navigateClub('leadership');return ok;
  },{submit:label});
 });
}
function marketContracts(){
 const items=transferContracts(),list=node('div','negotiations-grid');
 content.append(node('h3','','Контракты футболистов'),node('p','muted small','Переход и списание средств происходят при подписании. Условия игроков сохраняются здесь.'));
 for(const q of items.sort((a,b)=>Number(b.status==='ready')-Number(a.status==='ready'))){
  const ready=q.status==='ready'&&q.canSign!==false,card=node('article','negotiation-card kf-contract-card');
  card.dataset.ready=String(ready);card.append(node('small','eyebrow',q.status==='ready'?'ГОТОВ К ПОДПИСАНИЮ':'ПЕРЕГОВОРЫ'),node('strong','',q.name));const profile=contractPlayerCard(q,false);if(profile)card.append(profile);card.append(node('span','',marketMoney(q.amount)),node('small','muted',q.status==='ready'?'Подписать до '+gameDate(q.expires):'Ответ '+gameDate(q.due)));if(ready)card.append(button('Подписать контракт',()=>openContract(q)));else if(q.canReview)card.append(button('Рекомендовать подписать',()=>act('contract-review',{id:q.id,accept:true})),button('Рекомендовать отказ',()=>act('contract-review',{id:q.id,accept:false}),true));
  const terms=marketAdvanced().counters?.[q.player]?.condition;
  if(terms){const box=node('div','market-counter');drawMarketCounter(box,terms);card.append(box);}
  list.append(card);
 }
 for(const [pid,x] of Object.entries(marketAdvanced().counters||{})){
  if(items.some(q=>q.player===pid))continue;
  const card=node('article','negotiation-card'),box=node('div','market-counter');
  card.append(node('strong','',x.name),box);drawMarketCounter(box,x.condition);
  if(x.condition.accepted)card.append(counterAction(pid,x));
  list.append(card);
 }
 if(!list.children.length)list.append(node('p','muted','Нет незавершённых переговоров. Выбери игрока на рынке и сделай предложение.'));
 content.append(list);
}
function marketQuickNav(s){const root=node('nav','market-quick-nav');root.setAttribute('aria-label','Управление трансферами');const pending=(world.transfers||[]).filter(o=>o.status==='pending'&&o.seller===world.mine).length,open=(marketAdvanced().outgoing||[]).filter(l=>l.status==='open').length;for(const [key,label,icon,count] of [['contracts','Контракты','shield-halved',transferContracts().filter(q=>q.status==='ready').length],['sell','Мой состав','shirt',0],['mine','Мои трансферы','compass',open],['offers','Предложения','hand-fist',pending],['loans','Аренды','hourglass-half',0],['auction','Аукционы','gem',0],['exchange','Обмены','yin-yang',0],['stars','Избранное','star',0],['history','История','landmark',0]]){const b=button('',()=>{s.mode=key;s.page=0;s.club='';s.level='';s.query='';render();},true);b.append(tileIcon(icon),node('span','',label));if(count)b.append(node('b','market-nav-count',String(count)));b.setAttribute('aria-pressed',String(s.mode===key));root.append(b);}return root;}
function marketEmpty(message){const el=node('div','market-empty');el.append(tileIcon('compass'),node('strong','',message),node('small','muted','Попробуй изменить фильтры или выбрать другой раздел.'));return el;}
function fatigueMeter(p){const n=Math.max(0,Math.min(100,p.fatigue||0)),r=node('div','player-fatigue-meter'),bar=node('div','player-fatigue-track'),fill=node('span');r.dataset.fatigue=n>=70?'high':n>=35?'medium':'low';fill.style.width=n+'%';bar.append(fill);r.append(node('span','','Усталость '+n+'%'),bar);return r;}
function humanMarketPanel(){
 const all=marketAdvanced().humanListings||[],f=humanFilters,wallet=world.store?.wallet??0,toolbar=node('div','market-human-toolbar'),tabs=node('div','market-human-tabs');
 for(const [key,label] of [['sale','Продажа'],['loan','Аренда']]){const b=button('',()=>{humanMarketMode=key;f.page=0;render();},true);b.append(node('span','',label),node('b','market-nav-count',String(all.filter(x=>x.mode===key).length)));b.setAttribute('aria-pressed',String(humanMarketMode===key));tabs.append(b);}
 toolbar.append(tabs,node('span','market-fixed-price','Цена установлена игрой'));content.append(toolbar);
 const filters=node('div','market-online-filters market-human-filters'),grid=node('div','my-transfer-grid market-human-grid'),summary=node('div','market-online-summary'),pager=node('div','market-online-pager'),q=node('input');q.type='search';q.placeholder='Футболист или клуб';q.value=f.query;q.setAttribute('aria-label','Поиск объявлений');
 const label=node('label','market-search-label');label.append(node('small','','Поиск'),q);
 const role=marketVisualFilter('Амплуа','role',detailFilterOptions(),f.role,v=>{f.role=v;f.page=0;draw();});
 const sort=marketVisualFilter('Сортировка','sort',[['rating','По рейтингу'],['potential','По потенциалу'],['young','Моложе'],['cheap','Сначала дешевле'],['expensive','Сначала дороже']],f.sort,v=>{f.sort=v;f.page=0;draw();});
 const affordable=button('По бюджету',()=>{f.affordable=!f.affordable;f.page=0;affordable.setAttribute('aria-pressed',String(f.affordable));draw();},true);affordable.classList.add('market-budget-toggle');affordable.setAttribute('aria-pressed',String(f.affordable));
 const reset=button('↺',()=>{Object.assign(f,{query:'',role:'',sort:'rating',affordable:false,page:0});q.value='';role.setSelection('');sort.setSelection('rating');affordable.setAttribute('aria-pressed','false');draw();},true);reset.classList.add('market-filter-reset');reset.title='Сбросить фильтры';reset.setAttribute('aria-label',reset.title);
 if(coachBudgetHidden())f.affordable=false;filters.append(label,role,sort);if(!coachBudgetHidden())filters.append(affordable);filters.append(reset);q.oninput=()=>{f.query=q.value;f.page=0;draw();};
 const results=node('div','market-results-bar'),right=node('div','market-result-actions');right.append(marketViewSwitch(grid),pager);results.append(summary,right);content.append(filters,results,grid);
 function draw(){grid.replaceChildren();const query=f.query.toLowerCase().replaceAll('ё','е').trim();const rows=all.filter(l=>l.mode===humanMarketMode&&roleMatches(l.player,f.role)&&(!f.affordable||l.price<=wallet)&&(!query||(l.player.name+' '+(club(l.seller)?.name||'')).toLowerCase().replaceAll('ё','е').includes(query)));rows.sort((a,b)=>f.sort==='cheap'?a.price-b.price:f.sort==='expensive'?b.price-a.price:f.sort==='young'?a.player.age-b.player.age:f.sort==='potential'?b.player.potential-a.player.potential:b.player.rating-a.player.rating);const page=tacticRosterPage(rows,f.page,24);f.page=page.index;summary.textContent=rows.length+' объявлений';for(const l of page.rows){const p=l.player,card=node('article','my-transfer-card market-human-card');card.dataset.mode=l.mode;const info=node('div');info.append(playerName(p),node('small','muted',playerRole(p)+' · '+p.age+' лет · ПОТ '+p.potential));const top=node('div','my-transfer-top');top.append(quality('b','market-online-rating',p.rating),info);const source=node('div','market-human-source');source.append(badge(club(l.seller)));const details=node('div','market-human-details');details.append(fatigueMeter(p),node('small','muted','Осталось '+Math.max(0,l.dueDay-(world.development?.clock??0))+' игр. дн.'+(l.mode==='loan'?' · аренда '+l.term+' дн.':'')));const foot=node('div','market-human-foot'),price=node('strong','market-human-price',marketMoney(l.price));const b=button(l.mode==='loan'?'Арендовать':'Купить',()=>storeDialog('Подтверждение сделки',form=>{form.append(playerName(p),node('p','','Стоимость: '+marketMoney(l.price)));appendPlayingTime(form,l.playingTime);},()=>marketDo('human-listing-buy',{id:l.id,price:l.price,playingTime:l.playingTime||'none'})));b.disabled=!clubCanAfford(l.price)||!world.mine||trainingData().blocked;if(!clubCanAfford(l.price))b.title='Недостаточно KC';foot.append(price,b);card.append(source,top,details,foot);grid.append(card);}if(!rows.length)grid.append(marketEmpty('Нет подходящих объявлений'));pager.replaceChildren();const prev=button('‹',()=>{f.page--;draw();},true),next=button('›',()=>{f.page++;draw();},true);prev.disabled=page.index===0;next.disabled=page.index===page.pages-1;prev.setAttribute('aria-label','Предыдущая страница');next.setAttribute('aria-label','Следующая страница');pager.append(prev,node('span','market-page-count',(page.index+1)+' / '+page.pages),next);}
 draw();
}
function myTransferOfferDialog(l){
 storeDialog(l.mode==='loan'?'Предложения по аренде':'Предложения о покупке',f=>{
  f.append(playerName(l.player,'h3'),node('p','muted small','Лучшее действительное предложение принимается автоматически.'));
  const offers=node('div','my-transfer-offers');for(const o of [...(l.offers||[])].sort((a,b)=>b.price-a.price)){const row=node('div','my-transfer-offer');row.append(badge(club(o.club)),node('strong','',marketMoney(o.price)),node('small','muted',gameDate(o.day)));offers.append(row);}if(!offers.children.length)offers.append(node('p','muted','Пока предложений нет'));f.append(offers);
 },()=>Promise.resolve(true),{submit:'Закрыть'});
}
function myTransferCard(p,source,mode,status,details,price,action,loan=false){
 const card=node('article','my-transfer-card market-human-card my-active-transfer-card');card.dataset.mode=mode;card.dataset.status=loan?'loan':'open';card.dataset.tier=ratingTier(p.rating||0);
 const src=node('div','market-human-source');src.append(badge(club(source)),node('span','my-transfer-type',status));
 const top=node('div','my-transfer-top'),info=node('div');
 info.append(playerName(p),node('small','muted',[p.position?playerRole(p):'',p.age!=null?p.age+' лет':'',p.potential!=null?'ПОТ '+p.potential:''].filter(Boolean).join(' · ')));
 if(Number.isFinite(p.rating))top.append(quality('b','market-online-rating',p.rating));top.append(info);
 const foot=node('div','market-human-foot');foot.append(node('strong','market-human-price',price==null?'—':marketMoney(price)));if(action)foot.append(action);
 card.append(src,top,details,foot);return card;
}
function myTransferLoanDetails(l){
 const details=node('div','market-human-details my-loan-details'),remaining=Math.max(0,l.remainingDays??(l.until-(world.development?.clock??0))),term=l.term;
 details.append(node('small','muted','Срок аренды: '+(term==null?'не сохранился':term+' игр. дн.')),node('strong','my-loan-remaining',remaining?'Осталось '+remaining+' игр. дн.':'Ожидается возврат'),node('small','muted','Возврат · '+gameDate(l.until)));
 if(term>0){const track=node('div','scout-progress'),fill=node('span');fill.style.width=Math.max(0,Math.min(100,100*(1-remaining/term)))+'%';track.append(fill);details.append(track);}return details;
}
function myTransfersPanel(){
 const rows=(marketAdvanced().outgoing||[]).filter(l=>l.status==='open'),d=world.development||{},loans=(d.loans||[]).filter(l=>l.from===world.mine),head=node('div','my-transfer-heading');
 head.append(node('h3','','Мои трансферы'),node('p','muted small','Активные объявления и действующие исходящие аренды. Завершённые продажи доступны в истории.'));content.append(head);
 const grid=node('div','my-transfer-grid market-human-grid my-active-transfer-grid'),bar=node('div','market-results-bar'),actions=node('div','market-result-actions');actions.append(marketViewSwitch(grid));bar.append(node('strong','',rows.length+' объявлений · '+loans.length+' в аренде'),actions);content.append(bar,grid);
 for(const l of [...rows].reverse()){
  const p=l.player,days=Math.max(0,l.dueDay-(d.clock??0)),total=Math.max(1,l.dueDay-l.startDay),details=node('div','market-human-details'),track=node('div','scout-progress'),fill=node('span');fill.style.width=Math.max(0,Math.min(100,100*(1-days/total)))+'%';track.append(fill);
  details.append(node('small','muted',days?'До завершения торгов: '+days+' игр. дн.':'Ожидается завершение'),track,button('Предложения · '+(l.offers||[]).length,()=>myTransferOfferDialog(l),true));if(l.mode==='loan')details.append(node('small','muted','Срок аренды: '+l.term+' игр. дн.'));
  grid.append(myTransferCard(p,world.mine,l.mode,l.mode==='loan'?'Выставлен в аренду':'На продаже',details,l.fixedPrice,button('Снять с рынка',()=>marketDo('outgoing-cancel',{id:l.id}),true)));
 }
 for(const l of loans){const p=l.playerData||{id:l.player,name:l.name||l.player};grid.append(myTransferCard(p,l.to,'loan','В аренде',myTransferLoanDetails(l),l.fee,null,true));}
 if(!rows.length&&!loans.length)grid.append(marketEmpty('Нет активных объявлений и аренд'));
}
document.addEventListener('pointerdown',e=>{for(const root of content.querySelectorAll('.market-filter-choice[open]'))if(!root.contains(e.target))root.open=false;});
window.addEventListener('resize',()=>{
 const choice=content.querySelector('.market-filter-choice[open]');
 if(choice)fitMarketMenu(choice);
});
function marketFilterArt(key,value){
 const v=String(value);
 if(key==='role'&&v){const pitch=node('span','market-filter-pitch');pitch.dataset.role=v.startsWith('detail:')?DETAIL_ROLES[v.slice(7)]?.[0]||v:v;pitch.setAttribute('aria-hidden','true');pitch.append(node('i'),node('b'));return pitch;}
 if(key==='tier'&&v){const chip=quality('span','market-filter-rating',({red:35,green:55,silver:75,gold:90})[v]);chip.textContent=({red:'0–39',green:'40–64',silver:'65–84',gold:'85+'})[v];return chip;}
 if(key==='club'&&v&&club(v))return clubCrest(club(v));
 const mark=node('span','market-filter-symbol',v?(key==='level'?['','I','II','III','IV','V'][Number(v)]:key==='sort'?({rating:'↧',potential:'↗',young:'◷',cheap:'↓',expensive:'↑'})[v]:key==='term'?'◷':key==='management'?({sell:'▤',offers:'✉',loans:'◷',auction:'◆',exchange:'⇄',stars:'★',scout:'◎',history:'≡'})[v]||'≡':'·'):'≡');mark.setAttribute('aria-hidden','true');return mark;
}
function fitMarketMenu(root){
 const menu=root.querySelector('.market-filter-menu');
 const viewport=root.closest('.shared-work-body')?.getBoundingClientRect();
 const left=Math.max(0,viewport?.left||0)+8;
 const right=Math.min(innerWidth,viewport?.right||innerWidth)-8;
 const top=Math.max(0,viewport?.top||0);
 const bottom=Math.min(innerHeight,viewport?.bottom||innerHeight);
 const anchor=root.getBoundingClientRect(),below=bottom-anchor.bottom,above=anchor.top-top;
 const openAbove=below<190&&above>below;
 menu.toggleAttribute('data-above',openAbove);
 menu.style.setProperty('--market-space',Math.max(66,(openAbove?above:below)-22)+'px');
 menu.style.setProperty('--market-menu-width',Math.max(140,right-left)+'px');
 menu.style.removeProperty('--market-shift');
 const box=menu.getBoundingClientRect();
 const shift=Math.min(0,right-box.right)+Math.max(0,left-box.left);
 menu.style.setProperty('--market-shift',shift+'px');
}
function marketVisualFilter(label,key,options,current,onChange){
 const root=node('details','market-filter-choice');root.dataset.filter=key;const trigger=node('summary','market-filter-trigger'),value=node('span','market-filter-value'),caret=node('span','market-filter-caret','⌄');caret.setAttribute('aria-hidden','true');
 trigger.append(node('small','market-filter-label',label),value,caret);const menu=node('div','market-filter-menu'),list=node('div','market-filter-options');menu.append(node('strong','market-filter-menu-title',label));
 let active=String(current),entries=options;
 function renderValue(){const item=entries.find(([v])=>String(v)===active)||entries[0];value.replaceChildren(marketFilterArt(key,item[0]),node('span','',item[1]));root.dataset.active=String(active!==''&&(key!=='sort'||active!=='rating'));}
 function paint(query=''){list.replaceChildren();const q=query.toLowerCase().replaceAll('ё','е').trim();for(const [v,name,sub] of entries){if(q&&!String(name).toLowerCase().replaceAll('ё','е').includes(q))continue;const opt=button('',()=>{active=String(v);root.open=false;renderValue();paint();onChange(v);if(root.isConnected)trigger.focus();},true);opt.classList.add('market-filter-option');opt.setAttribute('aria-pressed',String(active===String(v)));const desc=node('span','market-filter-option-text');desc.append(node('strong','',name));if(sub)desc.append(node('small','',sub));opt.append(marketFilterArt(key,v),desc,node('span','market-filter-check',active===String(v)?'✓':''));list.append(opt);}if(!list.children.length)list.append(node('p','muted small','Ничего не найдено'));}
 let search=null;if(key==='club'){search=node('input','market-filter-club-search');search.type='search';search.placeholder='Найти клуб';search.setAttribute('aria-label','Найти клуб');search.oninput=()=>paint(search.value);menu.append(search);}
 menu.append(list);root.append(trigger,menu);renderValue();paint();
 root.addEventListener('toggle',()=>{if(!root.open)return;for(const other of content.querySelectorAll('.market-filter-choice[open]'))if(other!==root)other.open=false;if(search){search.value='';paint();if(!matchMedia('(pointer:coarse)').matches)search.focus({preventScroll:true});}fitMarketMenu(root);});
 root.addEventListener('keydown',e=>{if(e.key==='Escape'&&root.open){e.preventDefault();root.open=false;trigger.focus();}});
 root.addEventListener('focusout',e=>{if(e.relatedTarget&&!root.contains(e.relatedTarget))root.open=false;});
 root.setSelection=(v,newOptions)=>{if(newOptions)entries=newOptions;active=String(v);renderValue();paint();};return root;
}

// The same controls remain mounted on rotation so selections, counts and search text survive.
function marketDisclosure(panel,label){
 const id=panel.classList.contains('market-quick-nav')?'kf-market-actions':'kf-market-filters';
 const trigger=button('',()=>{
  const expanded=trigger.getAttribute('aria-expanded')!=='true';
  trigger.setAttribute('aria-expanded',String(expanded));
 },true);
 panel.id=id;
 trigger.classList.add('kf-market-toggle');
 trigger.setAttribute('aria-controls',id);
 trigger.setAttribute('aria-expanded','false');
 const selected=panel.querySelector('[aria-pressed=true] span:last-of-type')?.textContent;
 const count=[...panel.querySelectorAll('.market-nav-count')].reduce((sum,badge)=>sum+Number(badge.textContent),0);
 trigger.append(tileIcon(id==='kf-market-actions'?'clipboard-list':'magnifying-glass'),node('span','',selected||label));
 if(count)trigger.append(node('b','market-nav-count',String(count)));
 return trigger;
}
function marketPageCapacity(width,height,list){
 const mobile=width<620;
 const columns=list?1:Math.max(1,Math.floor((width+7)/(mobile?152:181)));
 const row=list?(mobile?104:61):(mobile?148:156);
 return Math.max(1,Math.min(24,columns*Math.floor(Math.max(row,height)/row)));
}
function marketPage(rows,s,grid){
 const viewport=grid.closest('.shared-work-body');
 if(!viewport||!grid.clientWidth)return tacticRosterPage(rows,s.page,24);
 const remaining=viewport.getBoundingClientRect().bottom-grid.getBoundingClientRect().top-viewport.scrollTop-20;
 const size=marketPageCapacity(grid.clientWidth,remaining,grid.classList.contains('market-list-view'));
 const previous=Number(grid.dataset.pageSize);
 if(previous&&previous!==size)s.page=Math.floor(s.page*previous/size);
 grid.dataset.pageSize=String(size);
 return tacticRosterPage(rows,s.page,size);
}
function transferPanel(){const s=marketState,head=node('div','market-online-header'),title=node('div');title.append(node('p','eyebrow','KHAIB FOOTBALL / MARKET'),node('h2','','Трансферный рынок'),node('p','muted small','Подбор и управление составом'));const balance=node('div','market-balance-box');balance.append(node('small','',clubMoneyLabel().toUpperCase()),node('strong','store-balance',clubMoneyText()));head.append(title,balance);content.append(head);boardSelectionNotice();const tabs=node('div','market-online-tabs market-main-tabs');for(const [v,label,icon,desc] of [['buy','Местный рынок','shield-halved','Все пять дивизионов'],['world','Мировой рынок','globe','Игроки из разных стран'],['famous','Звёздные футболисты','star','Знаменитые игроки'],['human','Трансферы игроков','shirt','Продажа и аренда']]){const b=button('',()=>{s.mode=v;s.page=0;s.club='';s.level='';s.query='';render();},s.mode!==v);const text=node('span');text.append(node('strong','',label),node('small','',desc));b.append(tileIcon(icon),text);b.setAttribute('aria-pressed',String(s.mode===v));tabs.append(b);}content.append(tabs);
 const management=node('div','market-management'),manageOptions=[['','Управление'],['contracts','Контракты'],['sell','Мой состав'],['mine','Мои трансферы'],['offers','Предложения'],['loans','Действующие аренды'],['auction','Аукционы'],['exchange','Обмены'],['stars','Избранное'],['history','История']];management.append(marketVisualFilter('Трансферы','management',manageOptions,['buy','world','famous','human'].includes(s.mode)?'':s.mode,v=>{s.mode=v||'buy';s.page=0;s.club='';s.level='';s.query='';render();}));if(!boardSelection){head.append(management);const quick=marketQuickNav(s);content.append(marketDisclosure(quick,'Управление трансферами'),quick);}
 if(s.mode==='contracts'){marketContracts();return;}if(s.mode==='human'){humanMarketPanel();return;}if(s.mode==='mine'){myTransfersPanel();return;}if(s.mode==='auction'){marketAuctionPanel();return;}if(s.mode==='exchange'){marketExchangePanel();return;}if(s.mode==='scout'){s.mode='buy';navigateClub('scouts');return;}
 if(['loans','offers','history'].includes(s.mode)){const list=node('div','market-online-history');if(s.mode==='loans')for(const l of world.development?.loans||[]){const row=node('article');row.append(node('strong','',l.name||l.player),node('span','',club(l.from)?.name+' → '+club(l.to)?.name),node('span','',(l.term==null?'Срок не сохранился':'Срок '+l.term+' игр. дн.')+' · осталось '+Math.max(0,l.remainingDays??(l.until-world.development.clock))+' игр. дн.'),node('b','',l.fee+' KC'));list.append(row);}else if(s.mode==='history')for(const e of [...(world.transferHistory||[])].reverse()){const row=node('article');row.append(node('strong','',e.name),node('span','',(club(e.from)?.name||'Свободный агент')+' → '+(club(e.to)?.name||'—')),node('span','',(({loan:'Аренда',auction:'Аукцион',exchange:'Обмен',free:'Свободный агент'})[e.type]||'Трансфер')+' · '+gameDate(e.clock)),node('b',e.to===world.mine?'market-debit':'market-credit',(e.to===world.mine?'−':'+')+e.price+' KC'));list.append(row);}else for(const o of [...(world.transfers||[])].reverse()){const row=node('article');row.append(node('strong','',o.name),node('span','',club(o.buyer)?.name+' → '+club(o.seller)?.name),node('span','',({pending:'Ожидает',accepted:'Принято',declined:'Отклонено',closed:'Закрыто'})[o.status]),node('b','',o.price+' KC'));if(o.status==='pending'&&o.seller===world.mine)row.append(button('Принять',()=>storeDialog('Подтвердить продажу',f=>f.append(node('p','',o.name+' · '+o.price+' KC')),()=>act('transfer-reply',{id:o.id,accept:true}))),button('Отклонить',()=>act('transfer-reply',{id:o.id,accept:false}),true));list.append(row);}if(!list.children.length)list.append(node('p','muted','Нет записей.'));content.append(list);return;}
 const filters=node('div','market-online-filters'),grid=node('div','market-online-grid'),summary=node('div','market-online-summary'),pager=node('div','market-online-pager');let items=null;function draw(){if(!grid.isConnected)return;grid.replaceChildren();filterButton.querySelector('span:last-child').textContent=(s.query||s.role||s.tier||s.level||s.club||s.sort!=='rating')?'Фильтры применены':'Поиск и фильтры';
 grid.setAttribute('aria-busy',String(!items));
 if(!items){grid.append(node('p','muted','Загрузка трансферного рынка…'));return;}const q=s.query.toLowerCase().replaceAll('ё','е').trim(),rows=items.filter(x=>roleMatches(x.player,s.role)&&(!s.tier||ratingTier(x.player.rating)===s.tier)&&(!s.club||s.mode==='world'||s.mode==='famous'||s.mode==='sell'||x.club===s.club)&&(!s.level||s.mode==='world'||s.mode==='famous'||s.mode==='sell'||String(club(x.club)?.level)===s.level)&&(!q||q.split(/\s+/).every(word=>(x.player.name+' '+(club(x.club)?.name||'')+' '+(x.player.country?scoutCountry(x.player.country):x.player.countryName||'')+' '+detailRoleName(x.player)+' '+playerRole(x.player)).toLowerCase().replaceAll('ё','е').includes(word))));rows.sort((a,b)=>s.sort==='cheap'?a.price-b.price:s.sort==='expensive'?b.price-a.price:s.sort==='young'?a.player.age-b.player.age:s.sort==='potential'?b.player.potential-a.player.potential:b.player.rating-a.player.rating);const page=marketPage(rows,s,grid);s.page=page.index;summary.textContent=rows.length.toLocaleString('ru-RU')+' футболистов';for(const x of page.rows)grid.append(marketPlayerCard(x,x.marketMode||s.mode));if(!rows.length)grid.append(marketEmpty('Нет игроков по заданным фильтрам'));pager.replaceChildren();const prev=button('‹',()=>{s.page--;draw();},true),next=button('›',()=>{s.page++;draw();},true);prev.title='Предыдущая страница';next.title='Следующая страница';prev.setAttribute('aria-label',prev.title);next.setAttribute('aria-label',next.title);prev.disabled=page.index===0;next.disabled=page.index===page.pages-1;pager.append(prev,node('span','market-page-count',(page.index+1)+' / '+page.pages),next);}
 const controls={};function clubOptions(){return [['','Все клубы'],...world.clubs.filter(c=>c.id!==world.mine&&(!s.level||String(c.level)===s.level)).sort((a,b)=>a.name.localeCompare(b.name,'ru')).map(c=>[c.id,c.name,clubLeagueName(c)])];}function field(label,key,options){const el=marketVisualFilter(label,key,options,s[key],v=>{s[key]=key==='term'?Number(v):v;s.page=0;if(key==='level'){s.club='';controls.club?.setSelection('',clubOptions());}if(key==='term'&&s.mode==='rent')load();else draw();});controls[key]=el;filters.append(el);}const q=node('input');q.type='search';q.id='market-live-search';q.placeholder='Имя, клуб, страна или амплуа';q.value=s.query;q.autocomplete='off';const label=node('label','market-search-label'),suggest=node('div','market-search-suggestions');suggest.hidden=true;function suggestions(){suggest.replaceChildren();const value=q.value.trim().toLowerCase().replaceAll('ё','е');if(!items||value.length<2){suggest.hidden=true;return;}const matches=items.filter(x=>(x.player.name+' '+(club(x.club)?.name||'')+' '+(x.player.country?scoutCountry(x.player.country):x.player.countryName||'')+' '+detailRoleName(x.player)+' '+playerRole(x.player)).toLowerCase().replaceAll('ё','е').includes(value)).slice(0,6);for(const x of matches){const b=button('',()=>{suggest.hidden=true;q.blur();marketProfile(x,x.marketMode||s.mode);},true);b.append(quality('b','',x.player.rating),playerName(x.player,'span',x.player.name+' · '+(club(x.club)?.name||x.player.countryName||'Мировой рынок')));suggest.append(b);}suggest.hidden=!matches.length;}q.oninput=()=>{s.query=q.value;s.page=0;draw();suggestions();};q.onfocus=suggestions;q.onkeydown=e=>{if(e.key==='Escape')suggest.hidden=true;if(e.key==='Enter'){e.preventDefault();suggest.hidden=true;}};label.addEventListener('focusout',e=>{if(!label.contains(e.relatedTarget))suggest.hidden=true;});label.append(node('small','','Поиск футболистов'),q,suggest);filters.append(label);field('Амплуа','role',detailFilterOptions());field('Рейтинг','tier',[['','Все уровни'],['red','0–39','Красный'],['green','40–64','Зелёный'],['silver','65–84','Серебряный'],['gold','85+','Золотой']]);field('Сортировка','sort',[['rating','По рейтингу'],['potential','По потенциалу'],['young','Моложе'],['cheap','Сначала дешевле'],['expensive','Сначала дороже']]);if(['buy','rent'].includes(s.mode)){field('Дивизион','level',[['','Все дивизионы'],...Object.keys(labels).map(Number).sort((a,b)=>b-a).map(x=>[String(x),labels[x]])]);field('Клуб','club',clubOptions());}if(['rent','sell'].includes(s.mode))field('Срок аренды','term',[[5,'5 туров'],[10,'10 туров'],[15,'15 туров']]);const reset=button('↺',()=>{Object.assign(s,{query:'',role:'',tier:'',club:'',level:'',sort:'rating',page:0});q.value='';suggest.hidden=true;for(const [key,el] of Object.entries(controls)){el.open=false;el.setSelection(s[key],key==='club'?clubOptions():undefined);}draw();},true);reset.classList.add('market-filter-reset');reset.title='Сбросить фильтры';reset.setAttribute('aria-label','Сбросить фильтры');filters.append(reset);const resultsBar=node('div','market-results-bar'),resultActions=node('div','market-result-actions');resultActions.append(marketViewSwitch(grid,draw),pager);
 resultsBar.append(summary,resultActions);
 summary.setAttribute('aria-live','polite');
 const filterButton=marketDisclosure(filters,'Поиск и фильтры');
 content.append(filterButton,filters,resultsBar,grid);
 if(typeof ResizeObserver==='function'){
  const observed=[filters,content.querySelector('.market-quick-nav'),grid.closest('.shared-work-body')].filter(Boolean);
  const observer=new ResizeObserver(()=>{
   if(!grid.isConnected){observer.disconnect();return;}
   if(items)draw();
  });
  for(const el of observed)observer.observe(el);
 }
 async function load(){const req=++marketRequest,key=version+'|'+s.mode+'|'+s.term;if(s.mode==='sell'){items=(world.development?.main||[]).map(p=>({player:p,club:world.mine,price:marketPanelPrice(p)}));draw();return;}if(marketCache?.key===key){items=marketCache.items;draw();return;}items=null;draw();try{let x;if(['stars','scout'].includes(s.mode)){const groups=await Promise.all(['buy','world'].map(async mode=>({mode,...await api('market-catalog',{mode,term:s.term})})));const ids=s.mode==='stars'?marketAdvanced().stars||[]:marketAdvanced().scout?.items||[];x={items:groups.flatMap(g=>g.items.map(i=>({...i,marketMode:i.marketMode||g.mode}))).filter(i=>ids.includes(i.player.id))};}else x=await api('market-catalog',{mode:s.mode,term:s.term});if(req!==marketRequest||!grid.isConnected)return;items=x.items;marketCache={key,items};draw();}catch(e){if(grid.isConnected){grid.setAttribute('aria-busy','false');const error=node('p','kf-form-error',e.message);error.setAttribute('role','alert');grid.replaceChildren(error,button('Повторить',load,true));}}}load();}

function accountSettings(root=content){const row=node('div','shared-home-actions');row.append(button('Выйти',async()=>{try{await accountAction('logout',{csrf});location.replace('/');}catch(e){gameError(e.message);}},true),button('Удалить профиль',()=>{let pass,confirmation;storeDialog('Удаление собственного профиля',f=>{f.append(node('p','','Безвозвратное удаление аккаунта. Если других аккаунтов нет, сезон начнётся заново.'));pass=storeField(f,'Пароль','password');pass.required=true;confirmation=storeField(f,'Введи УДАЛИТЬ ПРОФИЛЬ','text');confirmation.required=true;},async()=>{if(confirmation.value.trim()!=='УДАЛИТЬ ПРОФИЛЬ')throw Error('Подтверди удаление профиля.');await accountAction('delete-profile',{csrf,password:pass.value,confirmation:'УДАЛИТЬ ПРОФИЛЬ'});location.replace('/online.html?tab=home');return true;});},true));root.append(row);}
function salaryExchange(){const rate=world.economy.salaryPerKC;let n;storeDialog('Обмен зарплаты на KC',f=>{f.append(node('p','muted small','Курс: '+rate+' единиц зарплаты = 1 KC. Доступно '+world.manager.wallet+' ед.'));n=storeField(f,'Количество KC','number',String(Math.max(1,Math.floor(world.manager.wallet/rate))));n.min=1;n.max=Math.floor(world.manager.wallet/rate);n.required=true;const cost=node('p');const draw=()=>cost.textContent='Будет списано '+(Number(n.value)*rate)+' ед.';n.oninput=draw;draw();f.append(cost);},()=>act('salary-exchange',{kc:Number(n.value),rate}));}

function extraPanel(){
 content.append(tournamentHero('Турниры','Кубки и лиги, созданные администрацией.'));const entries=world.extraTournaments||[],grid=node('div','tournament-catalog');const official=node('article','tournament-tile');official.dataset.format='cup';official.append(tileIcon('trophy'),node('h3','','Кубок KH'),node('small','muted','Основное кубковое соревнование'),button('Открыть →',()=>navigateClub('cup')));grid.append(official);
 for(const t of entries){const tile=node('article','tournament-tile');tile.dataset.format=t.format;tile.append(tileIcon(t.format==='cup'?'trophy':'shield-halved'),node('h3','',t.name),node('small','muted',(t.format==='cup'?'Кубок':'Лига')+' · '+t.participants.length+'/'+t.limit+' · '+({open:'Регистрация',active:'Идёт',finished:'Завершён'})[t.status]),node('strong','',marketMoney(t.prizes[0])+' · 1 место'),node('small','muted','Взнос: '+(t.entryFee?marketMoney(t.entryFee):'бесплатно')),button('Подробнее →',()=>{selectedTournament=t.id;render();},selectedTournament!==t.id));grid.append(tile);}content.append(grid);
 const t=entries.find(t=>t.id===selectedTournament);if(!t)return;const box=node('section','tournament-detail');box.append(tournamentHero(t.name,(t.format==='cup'?'Кубок':'Лига')+' · '+({open:'Регистрация',active:'Идёт','finished':'Завершён'})[t.status]));const fees=node('div','tournament-prize-grid');for(const [label,value] of [['Взнос',t.entryFee],['За матч',t.participation],['За победу',t.winReward],...t.prizes.map((v,i)=>[(i+1)+' место',v])]){const c=node('div','tournament-prize');c.append(node('small','muted',label),node('strong','',marketMoney(value||0)));fees.append(c);}box.append(fees);
 if(t.format==='league'&&(t.promoteTo||t.relegateTo)){const rules=node('section','tournament-promotion'),parts=[];if(t.promoteTo){const target=entries.find(x=>x.id===t.promoteTo);parts.push('Повышение в лигу «'+(target?.name||'целевая лига')+'»: '+(t.promoteCount||0)+' напрямую и '+(t.playoffCount||0)+' через стыковые матчи.');}if(t.relegateTo){const target=entries.find(x=>x.id===t.relegateTo);parts.push('Вылет в лигу «'+(target?.name||'нижняя лига')+'»: '+(t.relegateCount||0)+' команд.');}rules.append(node('h3','','Переходы между лигами'),node('p','muted',parts.join(' ')));box.append(rules);}
 if(t.status==='open'&&world.mine&&(!t.invitations||t.invitations[world.mine]==='pending')&&!t.participants.includes(world.mine)&&t.participants.length<t.limit){const b=button('Участвовать',()=>storeDialog('Регистрация · '+t.name,f=>f.append(node('p','','Вступительный взнос: '+marketMoney(t.entryFee||0))),()=>act('extra-join',{id:t.id})));b.disabled=coachBudgetHidden()&&(t.entryFee||0)>0||world.store.wallet<(t.entryFee||0);box.append(b);}if(t.participants.includes(world.mine))box.append(node('p','','✓ Твой клуб участвует'));if(t.champion)box.append(node('strong','online-champion','Победитель: '+club(t.champion)?.name));if(t.cancelled)box.append(node('p','muted','Регистрация отменена'));
 if(t.format==='league')box.append(tournamentTable(t.table||[]));else{const stages=[...t.stages];if(world.event?.extra===t.id&&!world.event.complete)stages.push(world.event);if(stages.length)box.append(tournamentBracket(stages));}
 const played=[...(t.stages||[]),...(t.playoffStages||[])];if(world.event?.extra===t.id&&!world.event.complete)played.push(world.event);
 for(const e of [...played].reverse()){const d=node('details','tournament-result');d.open=e.extraPhase==='playoff';d.append(node('summary','',e.label));for(const m of e.matches)d.append(match(m));box.append(d);}
 if(t.lastMoves?.length){const moves=node('section','tournament-moves');moves.append(node('h3','','Переходы по итогам сезона'));for(const move of t.lastMoves){const from=entries.find(x=>x.id===move.from)?.name||move.from,to=entries.find(x=>x.id===move.to)?.name||move.to,row=node('div','tournament-move');row.append(node('strong','',club(move.club)?.name||move.club),node('small','muted',from+' → '+to+' · '+move.reason));moves.append(row);}box.append(moves);}
 content.append(box);
}
function careerAllowedLevels(){return world?.careerDivisions||[founderLevel()];}

const staffRank={red:1,silver:2,green:2,gold:3,platinum:4};
function presidentBoardApprovals(root){
 const pending=(world.store.leadership?.requests||[]).filter(q=>q.canReply);
 if(!pending.length)return;
 root.append(node('h3','','Запросы клуба · '+pending.length));
 for(const q of pending){
  const card=node('article','staff-approval-card'),actions=node('div','staff-approval-actions');
  card.append(node('strong','',q.title),node('p','muted small',q.detail));
  const candidate=approvalProfile(q);if(candidate)card.append(candidate);
  for(const [accept,title] of [[true,'Согласовать'],[false,'Отклонить']])actions.append(button(title,()=>act('board-reply',{id:q.id,accept}),!accept));
  card.append(actions);root.append(card);
 }
}
function staffApprovals(root,history=true){const all=world.store?.staffRequests||[],pending=all.filter(q=>q.status==='pending'),head=node('div','manager-section-head');head.append(node('h3','','Запросы менеджера · '+pending.length));root.append(head);const list=node('div','staff-approval-list');for(const q of [...all].reverse().filter(q=>history||q.status==='pending')){const card=node('article','staff-approval-card'),top=node('div','staff-approval-head'),info=node('div'),kind={buy:'Покупка футболиста',sell:'Продажа футболиста',training:'Платная тренировка','hire-main':'Найм главного тренера','hire-youth':'Найм тренера U19',medical:'Наём медперсонала'}[q.kind]||q.kind;card.dataset.status=q.status;card.dataset.kind=q.kind;info.append(node('small','eyebrow',kind),node('strong','',staffContractTitle(q)));top.append(info,node('strong','staff-approval-price',(q.kind==='sell'?'от ':'')+marketMoney(q.price)));card.append(top,node('p','muted small',q.reason),node('small','muted',({pending:'Ожидает решения',approved:q.kind==='sell'?'Выставлен на продажу':'Выполнено',declined:'Отклонён',expired:'Срок истёк',failed:'Не выполнено'})[q.status]+' · '+gameDate(q.day)));const candidate=approvalProfile(q);if(candidate)card.append(candidate);if(q.error)card.append(node('p','muted small',q.error));if(q.status==='pending'){const actions=node('div','staff-approval-actions'),yes=button('Подтвердить',()=>storeDialog('Согласование · '+kind,f=>f.append(node('p','',staffContractTitle(q)+' · '+(q.kind==='sell'?'не ниже ':'')+marketMoney(q.price)),node('p','muted small','Операция будет выполнена только при сохранении действующей цены и доступности.')),()=>act('staff-reply',{id:q.id,accept:true})));yes.disabled=trainingData().blocked;actions.append(yes,button('Отклонить',()=>act('staff-reply',{id:q.id,accept:false}),true));card.append(node('small','muted','Ответ до '+gameDate(q.expires)),actions);}list.append(card);}if(!list.children.length)list.append(node('p','manager-empty','Запросов пока нет. Дай менеджеру поручение во вкладке «Персонал».'));root.append(list);}
function telegramSettings(root){const cfg=world.store?.telegram;if(!cfg)return;const card=node('section','manager-card telegram-settings');card.append(node('h3','','Уведомления Telegram'),node('p','muted small',!cfg.enabled?'Бот ещё не подключён администратором. Запросы доступны в игре.':cfg.linked?'Telegram привязан. Новые запросы будут доставляться в личный чат.':'Привяжи личный Telegram, чтобы получать предложения менеджера вне игры.'));
 if(cfg.enabled){const b=button(cfg.linked?'Перепривязать Telegram':'Привязать Telegram',()=>{let link;storeDialog('Подключение Telegram',f=>{const code=Array.from(crypto.getRandomValues(new Uint8Array(24)),n=>n.toString(16).padStart(2,'0')).join('');link='https://t.me/'+cfg.username+'?start='+code;const msg=node('p','muted small','Сначала создай одноразовую ссылку. Затем нажми «Старт» в Telegram в течение 10 минут.');f.append(msg);f.linkCode=code;},async f=>{if(!await act('telegram-link',{code:f.linkCode}))return false;location.assign(link);return true;},{submit:'Открыть Telegram'});});card.append(b);if(cfg.linked)card.append(button('Отключить Telegram',()=>act('telegram-link',{unlink:true}),true));}root.append(card);}
function canDismissStaff(kind,slot){
 const role=careerRole(),owner=!world.store?.employment?.job;
 if(kind==='manager')return !!world.store?.president;
 if(kind==='coach'&&slot==='main')return !!world.store?.president||role==='manager'&&owner;
 if(kind==='coach'||kind==='psychologist')return ['president','manager','coach'].includes(role);
 return ['president','manager'].includes(role);
}
function dismissStaffButton(kind,slot,name){
 if(!canDismissStaff(kind,slot))return node('span','kf-staff-no-fire');
 const b=button('Уволить',()=>storeDialog('Увольнение сотрудника',f=>f.append(node('h3','',name),node('p','muted','Должность освободится. Стоимость найма не возвращается. '+(kind==='scout'?'Оплаченные экспедиции завершатся в обычном порядке.':kind==='medical'?'Ранее назначенные сроки лечения не увеличатся.':'Бонусы сотрудника больше не действуют.'))),()=>act('staff-dismiss',{kind,slot,confirm:true}),{submit:'Уволить'}),true);b.classList.add('kf-dismiss-staff');return b;
}
function clubStaffPanel(root){const store=world.store||{},grid=node('div','manager-overview-grid');root.append(node('h3','',store.growth===2?'Тренерский штаб · развитие ×2':'Тренерский штаб'));for(const [team,title] of [['main','Главный тренер'],['youth','Тренер U19'],['keeper','Тренер вратарей'],['reserve','Тренер резерва']]){if(team==='main'&&careerRole()==='coach')continue;const staff=store.coaches?.[team],human=team==='main'?store.employment?.staff?.coach:null,card=staffRoleCard(node('article','manager-card coach-staff-card'),'coach-'+team);const heading=node('h3','kf-role-heading');heading.append(staffRoleIcon('coach-'+team),node('span','',title));card.append(heading);if(human){card.append(node('small','muted','Действующий трудовой договор'));if(store.president)card.append(button('Уволить',()=>confirmEmploymentEnd('coach',title),true));grid.append(card);continue;}if(staff){const row=node('div','president-staff');row.append(node('small','',staff.enabled?'Автоуправление включено':'Ручное управление'),button(staff.enabled?'Отключить':'Включить',()=>act('coach-toggle',{team,enabled:!staff.enabled}),true));card.append(row,dismissStaffButton('coach',team,title));if(staff.profile)card.append(staffProfileCard(staff.profile,'coach-'+team,root.className!=='staff-workspace-personnel'||!staffDevelopment('coach-'+team)));if(staff.report)card.append(node('small','muted','Подготовка '+gameDate(staff.report.day)+(staff.report.players?.length?' · '+(staff.report.team==='youth'?'U19':staff.report.team==='reserve'?'Резерв':'Основа')+(' · +'+(staff.report.growth||1)+(team==='keeper'?' ВРТ · ':' к навыку · '))+staff.report.players.join(', '):staff.report.training?' · тренировка проведена':team==='keeper'?' · нет подходящих вратарей или занятий':'')));}else card.append(node('p','muted small',team==='reserve'?'Тренирует игроков резерва перед официальной игрой.':team==='keeper'?'Развивает вратарей основы и U19 перед играми.':team==='youth'?'Автоматически подбирает состав, тактику и проводит занятия U19.':'Пока нет тренера — управление вручную.'));if(!staff)card.append(button('Нанять тренера',()=>{shopGroup='staff';navigateClub('shop');},true));grid.append(card);}root.append(grid);}
function presidentSportPanel(root){
 const control=world.store.sportControl||{},section=node('section','kf-president-sport'),head=node('header','kf-president-section-head');
 head.append(tileIcon('bullseye'),node('h3','','Спортивное руководство'));section.append(head,node('p','muted','Сохранение тактики президентом закрепляет состав и настройки. Тренер предлагает изменения, но не применяет их без согласия.'));
 const grid=node('div','kf-president-policy-grid');
 for(const [team,label,youth] of [['main','Основной состав',false],['youth','Молодёжный U19',true]]){
  const card=node('article','manager-card kf-president-policy'),locked=!!control.policies?.[team]?.locked,p=control.proposals?.[team],cfg=(youth?world.development?.youthTactics:world.development?.tactics)||{};
  card.append(node('h3','',label),node('span','kf-policy-state',locked?'Состав и тактика закреплены':'Делегировано тренеру'),node('small','muted',cfg.formation||'Схема ещё не сохранена'));
  const actions=node('div','kf-president-actions');actions.append(button('Выбрать состав и тактику',()=>openClubTactics(youth)),button(locked?'Передать тренеру':'Закрепить текущий состав',()=>act('tactic-control',{youth,mode:locked?'delegate':'lock'}),true));card.append(actions);
  if(p?.status==='pending'){const proposal=node('div','kf-tactic-proposal');proposal.append(node('small','eyebrow','ПРЕДЛОЖЕНИЕ · '+p.sourceLabel),node('strong','',(p.cfg.formation||'Схема')+' · '+({attack:'Атака',defense:'Оборона',balanced:'Баланс'}[p.cfg.style]||p.cfg.style)),node('small','muted','Прессинг: '+({low:'низкий',normal:'средний',high:'высокий'}[p.cfg.press]||p.cfg.press)+' · Темп: '+({slow:'медленный',normal:'средний',fast:'быстрый'}[p.cfg.tempo]||p.cfg.tempo)));
  if(p.cfg.buildUp||p.cfg.width)proposal.append(node('small','muted',
   ({mixed:'Смешанный розыгрыш',possession:'Владение',vertical:'Вертикальная игра',counter:'Контратаки'}[p.cfg.buildUp]||'Смешанный розыгрыш')
    +' · '+({normal:'Средняя ширина',wide:'Широко',narrow:'Узко'}[p.cfg.width]||'Средняя ширина')));
   const pool=new Map((youth?world.development.youth:world.development.main).map(x=>[x.id,x])),line=node('div','kf-proposed-lineup');p.cfg.lineup.forEach((id,i)=>{const player=pool.get(id),item=node('div');item.append(node('small','muted',String(i+1)),node('span','',player?.name||'Игрок недоступен'));if(player)item.append(quality('b','',player.rating));line.append(item);});proposal.append(line);
   const decisions=node('div','kf-president-actions');decisions.append(button('Утвердить',()=>act('tactic-control',{youth,mode:'approve',id:p.id})),button('Отклонить',()=>act('tactic-control',{youth,mode:'reject',id:p.id}),true));proposal.append(decisions);card.append(proposal);
  }else if(p?.status==='rejected')card.append(node('small','muted','Последнее предложение отклонено.'));
  grid.append(card);
 }
 section.append(grid);root.append(section);
}
function presidentTasks(root){managerAssignments(root);const store=world.store||{},grid=node('div','president-task-grid');root.append(node('h3','','Задачи персоналу'),node('p','muted small','Назначь приоритет отдельно каждому сотруднику. Решения по расходам всё равно требуют согласования.'));for(const [role,title,icon] of [['main','Главный тренер','football-pitch'],['youth','Тренер U19','seedling']]){const card=node('article','manager-card'),head=node('div','staff-task-head'),choices=node('div','staff-task-choices');head.append(tileIcon(icon),node('strong','',title));card.append(head);const assigned=store.staffTasks?.[role]||'balanced';for(const [key,label] of Object.entries(store.taskCatalog?.[role]||{})){const b=button(label,()=>act('staff-task',{role,task:key}),true);b.setAttribute('aria-pressed',String(key===assigned));choices.append(b);}card.append(choices);grid.append(card);}root.append(grid);}
const contractNoticeSeen=new Set();
function contractCards(root,history=true,filter=()=>true){const all=(world.store?.contracts||[]).filter(filter),active=all.filter(q=>['waiting','ready'].includes(q.status));root.append(node('h3','','Контракты · '+active.length));const list=node('div','staff-approval-list kf-contract-grid');for(const q of [...all].reverse().filter(q=>history||['waiting','ready'].includes(q.status))){const card=node('article','staff-approval-card kf-contract-card'),head=node('div','staff-approval-head'),info=node('div');card.dataset.status=q.status==='ready'?'pending':q.status;info.append(node('small','eyebrow',transferDecisionTitle(q.direction)),node('strong','',staffContractTitle(q)));head.append(info,node('strong','staff-approval-price',(q.amount<0?'+':'−')+marketMoney(Math.abs(q.amount))));card.append(head,node('p','muted small',({waiting:'Переговоры · до '+gameDate(q.due),ready:'Готов к подписанию · до '+gameDate(q.expires),signed:'Подписан',declined:'Отклонён',expired:'Срок истёк',failed:'Не выполнен',cancelled:'Отменён'})[q.status]||q.status));const candidate=contractPlayerCard(q);if(candidate)card.append(candidate);if(playingTimeLabel(q.playingTime))card.append(node('small','kf-playing-time',playingTimeLabel(q.playingTime)));if(q.error)card.append(node('p','muted small',q.error));if(q.canReview){const actions=node('div','staff-approval-actions');for(const [accept,title] of [[true,'Рекомендовать подписать'],[false,'Рекомендовать отказ']])actions.append(button(title,()=>act('contract-review',{id:q.id,accept}),!accept));card.append(actions);}else if(q.canSign!==false&&['ready','waiting'].includes(q.status)){const actions=node('div','staff-approval-actions');if(q.status==='ready')actions.append(button(transferDecisionAccept(q.direction),()=>openContract(q)));actions.append(button('Отказаться',()=>act('contract-sign',{id:q.id,accept:false}),true));card.append(actions);}list.append(card);}if(!list.children.length)list.append(node('p','manager-empty','Нет контрактов. После выбора игрока или сотрудника начнутся переговоры.'));root.append(list);}
function openContract(q){if(q.canSign===false){gameError('Для подписи требуется решение руководителя клуба.');return;}storeDialog(transferDecisionTitle(q.direction),f=>{const box=node('div','contract-sign-card');box.append(node('small','eyebrow','КОНТРАКТ ГОТОВ'),node('h2','',staffContractTitle(q)),node('strong','staff-approval-price',(q.amount<0?'+':'−')+marketMoney(Math.abs(q.amount))),node('p','muted small','При подписании будут повторно проверены цена, доступность и баланс. Срок до '+gameDate(q.expires)+'.'));const candidate=contractPlayerCard(q);if(candidate)box.append(candidate);if(['sell','lend'].includes(q.direction))box.append(node('p','kf-outgoing-note',q.direction==='sell'?'После подписи футболист перейдёт в другой клуб.':'После подписи футболист уйдёт в аренду.'));if(playingTimeLabel(q.playingTime))box.append(node('p','kf-playing-time',playingTimeLabel(q.playingTime)));f.append(box,button('Отказаться от контракта',async()=>{if(await act('contract-sign',{id:q.id,accept:false}))$('store-dialog')?.close();},true));},async()=>{marketCache=null;const ok=await act('contract-sign',{id:q.id,accept:true});const result=(world.store?.contracts||[]).find(x=>x.id===q.id);if(result?.status==='failed')throw Error(result.error||'Контракт не выполнен.');return ok;},{submit:transferDecisionAccept(q.direction)});}
function showContractNotice(){if(tab==='home'&&activeTransferDecisions().some(q=>q.status==='ready'))return;if(document.hidden||!world?.mine||$('store-dialog')?.open||document.querySelector('dialog[open]'))return;const q=(world.store?.contracts||[]).find(x=>x.status==='ready'&&!['buy','loan'].includes(x.kind)&&!contractNoticeSeen.has(x.id));if(!q)return;contractNoticeSeen.add(q.id);openContract(q);}
// The contract screen shows the currently assigned person, not their hiring-candidate snapshot.
// A historical offer or contract must not resolve the current employee's identity.
function employmentStaffProfile(role,person,ai){
 const roleId=role==='coach'?'coach-main':'club-manager',human=!!person;
 const stored=staffDevelopment(roleId);
 const current=stored?.hired&&!!stored.human===human?stored:null;
 const leadership=world.store?.leadership?.people?.find(p=>p.role===role&&!p.acting&&!!p.human===human);
 const legacy=human?(person.profile||leadership?.profile):(ai?.profile||leadership?.profile);
 // Old responses can carry a candidate snapshot. Only its identity is a fallback,
 // never its original hiring grade, skills, XP or a human account login.
 const identityFields=['name','surname','country','age','avatar','birthplace'];
 const fallback=Object.fromEntries(identityFields.filter(k=>legacy?.[k]!==undefined).map(k=>[k,legacy[k]]));
 // Older leadership responses sometimes used the login as a missing game name.
 if(human&&typeof fallback.name==='string'&&typeof person.login==='string'&&fallback.name.trim().toLowerCase()===person.login.trim().toLowerCase())delete fallback.name;
 const data={...(current||{}),hired:true,human,active:current?.active??true,profile:current?.profile||fallback,identity:current?.identity||fallback,attributes:current?.attributes||[],effects:current?.effects||[]};
 return {roleId,data,display:staffDisplayProfile(roleId,data)};
}
function employmentStaffSummary(role,title,person,ai){
 const {roleId,data,display}=employmentStaffProfile(role,person,ai),profile=display.identity||{};
 const wrap=staffRoleCard(node('div','kf-employment-staff-summary'),roleId),name=staffPersonName(profile);
 const field=(tag,key,value)=>{const el=node(tag,'',value);el.dataset.profileField=key;return el;};
 const info=node('div','kf-employment-staff-identity'),line=node('span','kf-employment-staff-nationality'),country=staffRosterCountry(profile.country);
 line.dataset.profileField='country';
 if(country&&country!=='OTHER')line.append(playerFlag({country}),node('span','',scoutCountry(country)));else line.textContent='Гражданство не указано';
 info.append(field('strong','name',name||'Имя не указано'),line);
 const level=field('span','level',Number.isFinite(display.level)?'Уровень '+display.level:'Уровень не указан');level.classList.add('kf-employment-staff-level');
 const open=button('Профиль сотрудника',()=>staffDetails(title,null,{role:roleId,data}),true);open.classList.add('kf-employment-profile-open');open.setAttribute('aria-haspopup','dialog');
 wrap.append(info,level,open);return {wrap,name:name||title};
}
function humanEmployment(root,showOwn=true){
 const e=world.store?.employment||{},offers=e.offers||[],job=showOwn?e.job:null,staff=e.staff||{},president=!!world.store?.president;
 if(!job&&!offers.length&&!president)return;
 const card=node('section','manager-card human-employment kf-employment-center'),head=node('header','kf-president-section-head');head.append(tileIcon('users'),node('h3','','Трудовые договоры'));card.append(head);
 if(job)card.append(node('strong','',careerRoleLabel()+' · '+marketMoney(job.salaryKC)+' за матч'),node('p','muted small','Контракт до конца сезона '+job.endSeason+' · задолженность '+marketMoney(job.arrears||0)));
 if(president){const grid=node('div','kf-employment-grid');for(const [role,title,icon] of [['manager','Менеджер','chess-knight'],['coach','Главный тренер','football-pitch']]){
  const person=staff[role],ai=role==='coach'?world.store.coaches?.main:world.store.clubManager,pending=offers.find(o=>!o.incoming&&o.role===role),row=node('article','employment-row kf-employment-position');row.dataset.occupied=String(!!(person||ai));const top=node('div','kf-employment-head');top.append(tileIcon(icon),node('h3','',title),node('span','kf-employment-status',person?'Игрок в штате':ai?'ИИ в штате':pending?'Ожидает ответа':'Вакансия'));row.append(top);
  const active=person||ai?employmentStaffSummary(role,title,person,ai):null;if(active)row.append(active.wrap);
  if(person){row.append(node('p','muted',marketMoney(person.salaryKC)+' за матч · до сезона '+person.endSeason),node('small','muted','Задолженность: '+marketMoney(person.arrears||0)),node('small','muted','Цель договора: топ-'+person.target),button('Расторгнуть договор',()=>confirmEmploymentEnd(role,active.name),true));}
  else {
   if(ai)row.append(dismissStaffButton(role==='coach'?'coach':'manager',role==='coach'?'main':'manager',title));
   const b=button(pending?'Приглашение отправлено':'Пригласить игрока',()=>employmentInvite(role,title));b.disabled=!!pending;row.append(b);
   if(!ai&&!pending)row.append(button('Нанять ИИ-специалиста',()=>{shopGroup='staff';navigateClub('shop');},true));
  }grid.append(row);
 }card.append(grid);}
 if(offers.length){card.append(node('h3','','Приглашения'));for(const o of offers){const row=node('article','employment-row');row.append(node('strong','',o.clubName+' · '+(o.role==='coach'?'Тренер':'Менеджер')),node('p','muted small',marketMoney(o.salaryKC)+' за матч · '+o.seasons+' сез. · цель: топ-'+o.target+' · до '+gameDate(o.expires)));if(o.incoming){row.append(button('Подписать договор',()=>storeDialog('Трудовой договор',f=>f.append(node('p','',o.clubName+' · '+marketMoney(o.salaryKC)+' за матч · '+o.seasons+' сез.')),()=>act('employment-reply',{id:o.id,accept:true}))),button('Отказаться',()=>act('employment-reply',{id:o.id,accept:false}),true));}else row.append(node('small','muted','Ожидает ответа @'+o.login));card.append(row);}}
 root.append(card);
}
function employmentInvite(role,title){let login,salary,seasons,target;storeDialog('Пригласить · '+title,f=>{login=storeField(f,'Логин игрока','text');login.required=true;salary=storeField(f,'Зарплата KC за матч чемпионата','number','15');salary.min=1;salary.max=10000;salary.required=true;seasons=storeField(f,'Срок в сезонах','number','1');seasons.min=1;seasons.max=3;seasons.required=true;target=storeField(f,'Цель: место не ниже','number','8');target.min=1;target.max=16;target.required=true;f.append(node('p','muted small','Игрок должен быть свободен. Зарплата списывается из бюджета клуба после матча.'));},()=>act('employment-invite',{role,login:login.value.trim(),salaryKC:Number(salary.value),seasons:Number(seasons.value),target:Number(target.value)}),{submit:'Отправить предложение'});}
function seasonProgress(label,value,target){
 const row=node('div','kf-season-progress'),copy=node('div'),bar=node('progress');
 copy.append(node('span','',label),node('strong','',stadiumNumber(value)+' / '+stadiumNumber(target)));
 bar.max=target;bar.value=Math.min(value,target);bar.setAttribute('aria-label',label);
 row.append(copy,bar);return row;
}
function seasonGoals(root,p,club,rank,teamCount){
 const section=node('section','kf-season-goals'),hero=node('header','kf-season-hero'),copy=node('div');
 copy.append(node('h3','','Задачи на сезон'),node('small','',clubLeagueName(club)));
 hero.append(tileIcon('trophy'),copy,node('strong','kf-season-number','Сезон '+world.season));section.append(hero);
 const role=careerRole(),contract=p.contract,control=world.store.sportControl||{},goal=control.goal,president=!!world.store.president;
 if(goal||president){
  const featured=node('article','kf-season-featured'),head=node('div','kf-season-featured-head'),title=node('div');
  title.append(node('small','','Цель президента'),node('h4','',goal?(control.goals?.[goal.goal]||goal.goal):'Выберите цель команды'));
  head.append(tileIcon('bullseye'),title);
  if(goal){
   const state=node('span','kf-season-tag',({active:'В работе',achieved:'Выполнена',missed:'Не выполнена'})[goal.status]||'Назначена');
   state.dataset.status=goal.status;head.append(state);
  }
  featured.append(head);
  if(goal&&goal.season!==world.season)featured.append(node('small','muted','Сезон '+goal.season));
  if(president){
   const options=node('div','kf-goal-options');options.setAttribute('aria-label','Назначение цели сезона');
   for(const [key,label] of Object.entries(control.goals||{})){
    const b=button(label,()=>act('sport-goal',{goal:key}),true);
    b.disabled=key==='promotion'&&club.level===1;
    b.setAttribute('aria-pressed',String(goal?.goal===key&&goal.season===world.season));options.append(b);
   }
   featured.append(options);
  }
  section.append(featured);
 }
 if(contract&&role!=='president'){
  const grid=node('div','kf-season-grid');
  const league=profileCard('bullseye','Цель по чемпионату','Топ-'+contract.target);
  if(rank>0){
   const inRange=rank<=contract.target,tag=node('span','kf-season-tag',inRange?'В целевой зоне':'До цели '+(rank-contract.target)+' поз.');
   tag.dataset.status=inRange?'achieved':'active';
   league.append(node('p','','Сейчас '+rank+'-е место из '+teamCount),tag);
  }else league.append(node('p','','Место появится в турнирной таблице.'));
  const games=profileCard('futbol','Победы в чемпионате',stadiumNumber(contract.wins||0));
  games.append(node('p','','С начала контракта'),node('small','muted','Задача — играть на победу'));
  const cup=profileCard('trophy','Победы в кубках',stadiumNumber(contract.cupWins||0));
  cup.append(node('p','','С начала контракта'),node('small','muted','Задача — пройти следующий этап'));
  grid.append(league,games,cup);section.append(grid);
  const meta=node('div','kf-season-priority');
  meta.append(node('span','','Уровень карьеры · '+specialtyProfileData(p,role).level));
  if(contract.assignedTask){
   const kind=role==='coach'?'main':'manager';
   meta.append(node('span','','Приоритет · '+(world.store.taskCatalog?.[kind]?.[contract.assignedTask]||contract.assignedTask)));
  }
  section.append(meta);
  if(role==='coach'&&!world.store.employment?.job){
   const promotion=node('article','kf-season-featured kf-season-promotion'),head=node('div','kf-season-featured-head');
   head.append(tileIcon('chess-knight'),node('h4','','Повышение до менеджера'));
   promotion.append(head,seasonProgress('Победы с клубом',p.careerWins?.[club.id]||0,5),seasonProgress('Игровой опыт XP',p.xp||0,200));
   if(p.promotion)promotion.append(button('Принять повышение',()=>storeDialog('Предложение президента',f=>f.append(node('p','','Ты получишь право управлять трансферами, персоналом и бюджетом.')),()=>act('career-promote',{}))));
   section.append(promotion);
  }
 }else if(!goal&&!president)section.append(node('p','manager-empty','Задачи появятся после подписания контракта.'));
 root.append(section);
}
function careerFinanceWarning(root,p){
 const role=careerRole();
 if(p.financialWarning){const card=node('article','manager-card career-financial-warning');card.append(node('h3','','Финансовый кризис'),node('p','muted small',role==='president'?'Бюджет клуба исчерпан. Пополни баланс или заверши управление клубом.':'Президент клуба предлагает завершить контракт из-за нехватки средств.'),button(role==='president'?'Объявить банкротство':'Расторгнуть контракт',()=>role==='president'?confirmBankruptcy():storeDialog('Завершение управления',f=>f.append(node('p','','Аккаунт и опыт сохранятся. Команда продолжит участие в чемпионате без менеджера.')),()=>act('leave',{confirm:'leave-club'})),true));root.append(card);}}
function presidentPanel(hideLegacyStaffSkills=false){
 const store=world.store,box=node('section','president-card kf-governance-panel'),head=node('div','president-card-head'),copy=node('div');box.dataset.president=String(!!store.president);
 head.append(tileIcon('crown'),copy);copy.append(node('small','eyebrow','УПРАВЛЕНИЕ КЛУБОМ'),node('h3','',store.president?'Руководство':'Стать президентом клуба'));box.append(head);
 if(!store.president){
  box.append(node('p','muted small','Постоянный статус владельца. Сезонные результаты не лишают клуба. Открывается найм менеджера.'),node('strong','president-price',marketMoney(store.presidentPrice)));
  const b=button('Стать президентом',()=>storeDialog('Стать президентом клуба',f=>f.append(node('p','','Стоимость: '+marketMoney(store.presidentPrice)+' из бюджета клуба. Твой клуб, состав и результаты сохранятся.')),()=>act('president-buy',{price:store.presidentPrice})));b.disabled=store.wallet<store.presidentPrice;box.append(b);return box;
 }
 const grid=node('div','kf-governance-grid'),owner=node('article','kf-governance-person'),manager=node('article','kf-governance-person');
 owner.dataset.role='president';manager.dataset.role='manager';
 const roleHeading=(icon,label)=>{const title=node('header','kf-governance-role');title.append(tileIcon(icon),node('h4','',label));return title;};
 owner.append(roleHeading('crown','Президент клуба'));manager.append(roleHeading('user-tie','Менеджер'));
 if(!hideLegacyStaffSkills)grid.append(owner);grid.append(manager);box.append(grid);
 const closeCards=()=>{
  const humanCoach=store.employment?.staff?.coach,aiCoach=store.coaches?.main;
  if(!hideLegacyStaffSkills&&(humanCoach||aiCoach)&&staffDevelopment('coach-main')?.hired){
   const coach=node('article','kf-governance-person');coach.dataset.role='coach';coach.append(roleHeading('clipboard-list','Главный тренер'),employmentStaffSummary('coach','Главный тренер',humanCoach,aiCoach).wrap);
   if(humanCoach)coach.append(node('p','muted small','Действующий трудовой договор'));
   grid.append(coach);
  }
  return box;
 };
 // A manager's personnel-detail action card already has its own canonical profile.
 // Do not mix the president's experience or portrait into that employee card.
 if(!hideLegacyStaffSkills){
  const stats=node('div','kf-owner-stats'),metric=(label,value)=>{const v=node('div');v.append(node('small','',label),node('strong','',value));stats.append(v);};
  if(careerRole()==='president'&&world.manager){
   const info=specialtyProfileData(world.manager,'president',specialtySelfProfile(world.manager,'president'));
   metric('Уровень',info.level);metric('Опыт',info.xp+' XP');metric('Доход объектов','+'+Math.min(50,(info.level-1)*2)+'%');
   owner.append(stats,button('Характеристики президента',()=>openSpecialtyProfile('president'),true));
  }else{
   const data=staffDevelopment('president');
   if(data?.hired){
    const profile=staffDisplayProfile('president',data);metric('Уровень',Number.isFinite(profile.level)?profile.level:'—');metric('Опыт',Number.isFinite(profile.totalXP)?profile.totalXP+' XP':Number.isFinite(profile.xp)?staffProgressText(profile):'—');
    owner.append(stats,button('Характеристики президента',()=>staffDetails('Президент',null,{role:'president',data}),true));
   }
  }
 }
 const human=store.employment?.staff?.manager;
 if(human){
  if(!hideLegacyStaffSkills)manager.append(employmentStaffSummary('manager','Менеджер',human,null).wrap);
  manager.append(button('Трудовые договоры',()=>{managerSection='employment';render();},true));return closeCards();
 }
 const staff=store.clubManager;(hideLegacyStaffSkills?manager:owner).append(node('p','muted small','Клуб принадлежит тебе. Управляй самостоятельно или передай подготовку команды менеджеру.'));
 if(staff){
  const row=staffRoleCard(node('div','president-staff'),'club-manager');row.append(staffRoleIcon('club-manager'),node('strong','','Менеджер'),node('small','',staff.enabled?'Автоуправление включено':'Ручное управление'));
  const b=button(staff.enabled?'Отключить':'Включить',()=>act('staff-toggle',{enabled:!staff.enabled}),true);row.append(b);manager.append(row,dismissStaffButton('manager','manager','Менеджер'));
  if(!hideLegacyStaffSkills)manager.append(employmentStaffSummary('manager','Менеджер',null,staff).wrap);
  if(staff.report)manager.append(node('small','muted','Последняя подготовка · '+gameDate(staff.report.day)+' · '+(staff.report.team==='youth'?'U19':'основа')+(staff.report.training?' · тренировка проведена':'.')));
 }else manager.append(node('p','muted small','Менеджер пока не нанят.'));
 if(staff){const count=(store.staffRequests||[]).filter(q=>q.status==='pending').length;manager.append(button('Запросы менеджера · '+count,()=>{managerSection='approvals';render();},true));}
 if(!staff)manager.append(button('Нанять менеджера',()=>{shopGroup='staff';navigateClub('shop');},true));return closeCards();
}

function founderFunding(quote){
 const row=node('div','kf-founding-funding');
 for(const [icon,label,value] of [
  ['gem','Личный взнос',stadiumNumber(quote.cost)+' ед.'],
  ['landmark','Стартовый бюджет',marketMoney(quote.budget)],
  ['compass','Курс обмена','1 KC = '+stadiumNumber(quote.rate)+' ед.']
 ])row.append(profileStat(icon,label,value,'kf-founding-metric'));
 return row;
}
function founderProfileButton(root){
 if(world.mine)return;
 if(world.store?.restart){restartNotice(root);if(!world.store.canFound||!world.store.restart.slot)return;}
 const quote=world.store?.founding;
 if(!quote)return;
 const section=node('section','kf-profile-card kf-founder-card'),heading=node('div','kf-profile-card-head'),title=node('div');
 title.append(node('h3','','Собственный клуб'),node('small','muted','Президент клуба · '+labels[founderLevel()]));
 heading.append(tileIcon('crown'),title);
 section.append(heading,founderFunding(quote));
 if(!world.store.restart){const create=button('Создать клуб и стать президентом',()=>location.assign('/create-club.html'));create.disabled=!world.store.canFound;section.append(node('p','muted small','Накоплено: '+Number(world.manager?.wallet||0).toLocaleString('ru-RU')+' / '+Number(quote.minimum).toLocaleString('ru-RU')+' личных ед.'),create);}
 root.append(section);
}
function paySummary(contract){
 const box=node('div','pay-summary'),rates=world.divisionRates?.[club(world.mine)?.level],rate=world.economy?.salaryPerKC||5;
 if(!rates||careerRole()==='president')return box;
 box.append(node('small','muted','За выполнение цели сезона президент увеличит бюджет клуба и поднимет ставку по действующему контракту на 10%.'),node('strong','','Уровень '+world.managerLevel+' · побед подряд '+(contract.streak||0)),node('small','muted','За уровень +'+(world.store.employment?.job?rate:5)+' личных ед. к ставке. Со второй победы подряд в лиге — премия от '+rates.bonus*rate+' до '+rates.bonusMax*rate+' ед. из бюджета клуба.'));
 return box;
}
let freeProfileSection=['settings','shop'].includes(params.get('section'))?params.get('section'):'overview',freeMailFilter='all',freeProfileOpen=params.get('profile')==='1'||params.has('section')||params.has('order');
function setFreeProfileSection(section){
 freeProfileSection=section;freeProfileOpen=true;
 const url=new URL(location.href);
 url.searchParams.set('tab','manager');url.searchParams.set('profile','1');
 if(section==='overview')url.searchParams.delete('section');
 else url.searchParams.set('section',section);
 history.replaceState(null,'',url);
}
function specialtyCards(p){
 const grid=node('div','kf-specialty-grid');
 for(const [role,title,icon,desc] of [['coach','Тренер','football-pitch','Тактика · состав · подготовка'],['manager','Менеджер','landmark','Трансферы · бюджет · персонал'],['president','Президент','crown','Инфраструктура · финансы · развитие']]){
  const s=p.specialties?.[role]||{},xp=Number(s.xp||0),level=1+Math.floor(xp/100),card=node('article','kf-specialty-card'),head=node('div','kf-specialty-head'),label=node('div'),ring=node('div','kf-specialty-level');
  card.dataset.role=role;label.append(node('small','kf-profile-kicker','СПЕЦИАЛИЗАЦИЯ'),node('h3','',title),node('p','muted small',desc));ring.append(node('strong','',level),node('small','','УРОВЕНЬ'));head.append(tileIcon(icon),label,ring);
  const progress=node('div','kf-specialty-progress'),fill=node('i');fill.style.width=(xp%100)+'%';progress.append(fill);progress.setAttribute('role','progressbar');progress.setAttribute('aria-label','Опыт '+title);progress.setAttribute('aria-valuenow',String(xp%100));progress.setAttribute('aria-valuemin','0');progress.setAttribute('aria-valuemax','100');
  const details=node('div','kf-specialty-details');details.append(node('strong','',xp.toLocaleString('ru-RU')+' XP'),node('small','muted',(100-xp%100)+' XP до уровня '+(level+1)));card.append(head,details,progress,node('span','kf-specialty-status',s.experienced||xp?'Опыт подтверждён':'Нет опыта · стартовый уровень'));
  const stats=node('div','kf-specialty-stats');for(const [n,v] of [['Матчи',s.matches||0],['Победы',s.wins||0]]){const box=node('div');box.append(node('small','muted',n),node('strong','',v));stats.append(box);}card.append(stats);grid.append(card);
 }
 return grid;
}
const KF_PROFILE_SPECIALTIES={
 coach:{title:'Тренер',icon:'football-pitch',description:'Тактика · состав · подготовка',skills:[['football-pitch','Тактика','Схема, состав, прессинг и темп игры'],['bolt','Подготовка','Командные и индивидуальные тренировки'],['bullseye','Мотивация','Подготовка команды к матчам'],['seedling','Работа с молодёжью','Развитие состава U19'],['shield-halved','Дисциплина','Контроль состояния и состава'],['compass','Анализ соперника','Оценка сильных и слабых сторон команды']]},
 manager:{title:'Менеджер',icon:'landmark',description:'Трансферы · бюджет · персонал',skills:[['shield-halved','Переговоры','Согласование условий контрактов'],['compass','Трансферы','Покупка, продажа и аренда игроков'],['gem','Бюджет','Управление финансами клуба'],['globe','Селекция','Работа со скаутской сетью'],['chess-knight','Персонал','Подбор специалистов'],['trophy','Репутация','Карьерные достижения']]},
 president:{title:'Президент',icon:'crown',description:'Инфраструктура · финансы · развитие',skills:[['landmark','Инфраструктура','Развитие стадиона и гостиницы'],['gem','Финансы','Доходы клубных объектов'],['bullseye','Стратегия','Долгосрочное развитие клуба'],['chess-knight','Управление','Управление персоналом'],['globe','Коммерция','Развитие коммерческого потенциала'],['trophy','Репутация','Карьерные достижения']]}
};
function specialtyProfileData(p,role,projected=null){
 const s=p.specialties?.[role]||{},roleXP=Math.max(0,Number(s.xp)||0),xp=projected?.totalXP??roleXP+(role==='coach'?100:0),total=Math.max(100,Number(p.totalXP)||100+Math.max(0,Number(p.xp)||0)),matches=Math.max(0,Number(s.matches)||0),wins=Math.max(0,Number(s.wins)||0);
 const appointments=(p.careerAppointments||[]).filter(r=>r.role===role),progress=projected?.xp??roleXP%100,next=projected?.xpNext??100;
 return {xp,total,available:Math.max(0,Number(p.availableXP)||0),level:projected?.level??1+Math.floor(roleXP/100),progress,next,remaining:Math.max(0,next-progress),matches,wins,winRate:matches?Math.round(wins/matches*100):null,experienced:!!(s.experienced||s.xp),appointments};
}
function specialtyStaffRole(role){return ({coach:'coach-main',manager:'club-manager',president:'president'})[role];}
// Another appointed specialist can occupy the player’s inactive role. That record never belongs to our personal cabinet.
function specialtySelfProfile(p,role){
 const slot=specialtyStaffRole(role),record=world.store?.staffDevelopment?.[slot];
 if(world.profileSpecialty===role&&record?.profile?.human&&record.profile.self)return staffDisplayProfile(slot,record);
 const profile=headerProfile||{},s=specialtyProfileData(p,role);
 const ownSkills=role==='coach'&&!p.skillAttributes?.coach&&profile.coachAttributes?{...p,skillAttributes:{...p.skillAttributes,coach:coachAttributeValues(profile.coachAttributes)}}:p;
 return {human:true,self:true,source:'career',identity:{name:profile.name??null,surname:profile.surname??null,country:profile.country??null,age:profile.age??null,avatar:profile.avatar??null,birthplace:profile.birthplace??null},viewerAvatar:p.profileAvatar??null,level:s.level,xp:s.progress,xpNext:s.next,totalXP:s.xp,maxLevel:null,attributes:staffCareerSkillRows(ownSkills,role)};
}
function specialtyMetricField(tile,key){const value=tile.querySelector('strong');if(value)value.dataset.profileField=key;return tile;}
function specialtyProfileButtons(p){
 const row=node('div','kf-profile-role-buttons');
 for(const role of ['coach','manager','president']){
  const info=KF_PROFILE_SPECIALTIES[role],data=specialtyProfileData(p,role,specialtySelfProfile(p,role)),b=button('',()=>openSpecialtyProfile(role),true),copy=node('span','kf-role-copy'),level=node('span','kf-role-level');
  b.dataset.specialty=role;b.classList.add('kf-role-trigger');
  b.disabled=world.profileSpecialty!==role;
  if(!b.disabled)b.setAttribute('aria-haspopup','dialog');
  const label=b.disabled?'Недоступно':'Характеристики';
  b.setAttribute('aria-label',info.title+' · '+data.xp+' XP · '+label);
  copy.append(node('strong','',info.title),node('small','',label));const earned=node('small','',data.xp+' XP');earned.dataset.profileField='totalXP';copy.append(earned);const levelValue=node('strong','',data.level);levelValue.dataset.profileField='level';const progress=node('small','',data.progress+' / '+data.next+' XP');progress.dataset.profileField='progress';level.append(levelValue,progress);
  b.append(tileIcon(info.icon),copy,level);
  if(!b.disabled)b.append(node('span','kf-role-arrow','›'));
  row.append(b);
 }
 return row;
}
function specialtySkillRows(p,role,profile){
 const keys=role==='coach'?KF_COACH_ATTRIBUTE_KEYS:role==='president'?['infrastructure','finance','strategy','leadership','commercial','reputation']:['negotiation','transfers','budget','scouting','personnel','reputation'];
 const metadata=new Map(KF_PROFILE_SPECIALTIES[role].skills.map(([icon,label,desc],i)=>[keys[i],{icon,label,desc}]));
 return (profile?.attributes||staffCareerSkillRows(p,role)).map(a=>({...metadata.get(a.key),...a}));
}
function openSpecialtyProfile(role){
 if(world.profileSpecialty!==role||!KF_PROFILE_SPECIALTIES[role]||!world.manager||$('kf-specialty-dialog')?.open||busy)return;
 const info=KF_PROFILE_SPECIALTIES[role],d=node('dialog','kf-specialty-dialog'),head=node('header','kf-specialty-dialog-head'),title=node('div'),heading=node('h2','',info.title),close=button('Закрыть ×',()=>d.close(),true),body=node('div','kf-specialty-dialog-body'),identity=node('div','kf-specialty-dialog-identity'),nav=node('nav','kf-specialty-dialog-tabs'),panel=node('section','kf-specialty-dialog-panel');
 d.id='kf-specialty-dialog';d.dataset.specialty=role;heading.id='kf-specialty-dialog-title';d.setAttribute('aria-labelledby',heading.id);const summary=node('div','kf-specialty-quick-summary');title.append(node('small','kf-profile-kicker','KHAIB FOOTBALL / СПЕЦИАЛИЗАЦИЯ'),heading,summary);head.append(title,close);nav.setAttribute('aria-label','Разделы специализации');
 let selected='skills',page=0,pages=[],parts=[],groups=[],frame=0,observer;
 const pager=node('nav','kf-specialty-dialog-pager'),select=node('select'),prev=button('‹',()=>showPage(page-1),true),next=button('›',()=>showPage(page+1),true);
 select.setAttribute('aria-label','Страница специализации');prev.setAttribute('aria-label','Предыдущая страница');next.setAttribute('aria-label','Следующая страница');pager.append(prev,select,next);select.onchange=()=>showPage(Number(select.value));
 function showPage(index){page=Math.max(0,Math.min(pages.length-1,index));const [a,b]=pages[page]||[0,parts.length];range(a,b);select.value=String(page);prev.disabled=page===0;next.disabled=page>=pages.length-1;if(document.activeElement===next&&next.disabled&&!prev.disabled)prev.focus({preventScroll:true});if(document.activeElement===prev&&prev.disabled&&!next.disabled)next.focus({preventScroll:true});}
 function range(a,b){parts.forEach((el,i)=>el.toggleAttribute('data-kf-offpage',i<a||i>=b));groups.forEach(g=>g.el.toggleAttribute('data-kf-offpage',g.end<=a||g.start>=b));}
 function repage(){
  if(!d.open)return;panel.style.removeProperty('--specialty-scale');parts.forEach(el=>el.removeAttribute('data-kf-offpage'));groups.forEach(g=>g.el.removeAttribute('data-kf-offpage'));parts=[];groups=[];
  for(const el of panel.children){if(el.matches('.kf-specialty-dialog-skills,.kf-specialty-dialog-grid,.kf-specialty-dialog-history,.kf-specialty-dialog-identity')){const start=parts.length;parts.push(...el.children);groups.push({el,start,end:parts.length});}else parts.push(el);}
  const fits=()=>panel.scrollHeight<=panel.clientHeight+1&&panel.scrollWidth<=panel.clientWidth+1;
  // The viewport is fixed; if even one complete unit is taller than it, scale only the content enough to retain its hit areas.
  let zoom=1;for(let i=0;i<parts.length;i++){range(i,i+1);while(!fits()&&zoom>.48){zoom=Math.max(.48,zoom-.04);panel.style.setProperty('--specialty-scale',String(zoom));}}
  pages=[];let start=0;while(start<parts.length){let end=start+1;range(start,end);while(end<parts.length){range(start,end+1);if(!fits())break;end++;}pages.push([start,end]);start=end;}
  select.replaceChildren(...pages.map((_,i)=>{const option=node('option','',`${i+1} / ${pages.length}`);option.value=i;return option;}));showPage(page);
 }
 function schedule(){cancelAnimationFrame(frame);frame=requestAnimationFrame(repage);}
 const tabs=[['overview','Общее'],['skills','Характеристики'],['stats','Статистика']];
 function metric(label,value,icon){return profileStat(icon,label,value,'kf-specialty-dialog-metric');}
 function draw(){
  d.dataset.view=selected;
  const p=world.manager||{},profile=specialtySelfProfile(p,role),s=specialtyProfileData(p,role,profile);
  summary.replaceChildren(...[['level','Ур. '+s.level],['progress',s.progress+' / '+s.next+' XP'],['totalXP','Опыт роли: '+s.xp+' XP']].map(([key,text])=>{const el=node('span','',text);el.dataset.profileField=key;return el;}));
  identity.replaceChildren(staffProfileIdentityCard(profile,specialtyStaffRole(role)),specialtyMetricField(metric('Уровень специализации',s.level,'trophy'),'level'));
  for(const b of nav.children)b.setAttribute('aria-pressed',String(b.dataset.section===selected));
  parts=[];groups=[];pages=[];panel.style.removeProperty('--specialty-scale');panel.replaceChildren();
  // On every screen identity is available in the Overview tab. The small fixed header exposes the level on all tabs.
  if(selected==='overview')panel.append(identity);
  if(selected==='overview'){
   const grid=node('div','kf-specialty-dialog-grid');grid.append(specialtyMetricField(metric('Опыт специализации',s.xp.toLocaleString('ru-RU')+' XP','star'),'totalXP'),specialtyMetricField(metric('Общекарьерный опыт · ур. '+Math.floor(s.total/100),s.total+' XP','trophy'),'careerXP'),metric('Свободный опыт',s.available+' XP','gem'));const progress=node('div','kf-specialty-dialog-progress'),labels=node('div','kf-specialty-details'),track=node('div','kf-specialty-progress'),fill=node('i');
   fill.style.width=s.progress+'%';track.append(fill);track.setAttribute('role','progressbar');track.setAttribute('aria-label','Опыт до следующего уровня');track.setAttribute('aria-valuemin','0');track.setAttribute('aria-valuemax','100');track.setAttribute('aria-valuenow',String(s.progress));const progressValue=node('strong','',s.progress+' / '+s.next+' XP');progressValue.dataset.profileField='progress';labels.append(progressValue,node('small','muted',s.remaining+' XP до уровня '+(s.level+1)));progress.append(labels,track);panel.append(grid,progress);const bonus=role==='president'?'Доход объектов: +'+Math.min(50,(s.level-1)*2)+'%':role==='manager'?'Бонус к переговорам: '+Math.min(20,(s.level-1)*2)+' п.п.':'Качество тренировок: уровень эффекта '+Math.min(4,s.level-1)+' / 4';panel.append(node('p','kf-level-effect',bonus));
  }else if(selected==='skills'){
   const budget=node('div','kf-attribute-budget');budget.append(node('span','','Свободный опыт · общий для специализаций'),node('strong','',s.available+' XP'));panel.append(budget);
   const grid=node('div','kf-specialty-dialog-skills');for(const {key,icon,label,desc,value,max} of specialtySkillRows(p,role,profile)){
    const card=node('article','kf-specialty-dialog-skill'),copy=node('div'),rating=node('div','kf-attribute-rating'),known=Number.isFinite(value);card.dataset.profileSkill=key;
    copy.append(node('strong','',label));if(desc)copy.append(node('p','muted small',desc));
    const track=node('div','kf-specialty-progress');
    if(known){
     const fill=node('i');track.dataset.staffSkill=staffSkillBand(value);fill.style.width=Math.max(0,Math.min(100,value/max*100))+'%';track.append(fill);
     track.setAttribute('role','progressbar');track.setAttribute('aria-label',label);track.setAttribute('aria-valuemin','0');track.setAttribute('aria-valuemax',String(max));track.setAttribute('aria-valuenow',String(value));
    }else track.setAttribute('aria-hidden','true');
    const skillValue=node('strong','',known?value+' / '+max:'—');skillValue.dataset.profileField='attribute';rating.append(skillValue,track);copy.append(rating);
    const actions=node('div','kf-xp-upgrade-actions');
    for(const n of [1,5,10]){const b=button('+'+n,async()=>{if(busy)return;for(const btn of panel.querySelectorAll('button'))btn.disabled=true;await act('xp-spend',{role,skill:key,amount:n,expected:value});if(d.open)draw();},true);b.disabled=!known||s.available<n||value+n>max||!p.skillAttributes;b.title='Потратить '+n+' XP';actions.append(b);}
    copy.append(actions);card.append(tileIcon(icon||info.icon),copy);grid.append(card);
   }panel.append(grid);
  }else{
   const grid=node('div','kf-specialty-dialog-grid');grid.append(metric('Матчи',s.matches,'futbol'),metric('Победы',s.wins,'trophy'),metric('Доля побед',s.winRate===null?'—':s.winRate+'%','bullseye'),metric('Назначения в истории',s.appointments.length,'landmark'));
   panel.append(grid,node('h3','','Назначения по специализации'));const history=node('div','kf-specialty-dialog-history');
   for(const r of [...s.appointments].reverse()){const card=node('div','kf-specialty-dialog-skill'),copy=node('div'),c=club(r.club);if(c)card.append(clubCrest(c));else card.append(tileIcon(info.icon));copy.append(node('strong','',r.name||c?.name||'Клуб'),node('small','muted','Сезон '+r.season+' · '+gameDateRange(r.startDay,r.endDay)));card.append(copy);history.append(card);}
   if(!s.appointments.length)history.append(node('p','muted','Назначений пока нет.'));panel.append(history,node('p','muted small','Другие показатели, включая отдельный учёт ничьих, поражений и трансферных сделок по специалисту, пока не ведутся.'));
  }
  schedule();
 }
 for(const [key,label] of tabs){const b=button(label,()=>{selected=key;page=0;draw();},true);b.dataset.section=key;nav.append(b);}
 body.append(nav,panel,pager);d.append(head,body);document.body.append(d);draw();
 d.addEventListener('close',()=>{cancelAnimationFrame(frame);observer?.disconnect();d.remove();document.querySelector('.kf-role-trigger[data-specialty="'+role+'"]')?.focus();},{once:true});d.showModal();observer=new ResizeObserver(schedule);observer.observe(d);schedule();close.focus();
 if(!headerProfile?.name)loadViewerCareerProfile().then(profile=>{if(profile&&d.open)draw();});
}
function loadViewerCareerProfile(){
 if(!authenticated||!session||session==='guest')return Promise.resolve(null);
 const previous=session,scope=JSON.stringify([session,world?.mine,world?.profileSpecialty]);
 if(profileLoading?.scope===scope)return profileLoading.pending;
 const request={scope};profileLoading=request;
 request.pending=fetch('/api/account.php?action=me',{cache:'no-store',credentials:'same-origin'})
  .then(r=>r.json()).then(x=>{
   if(profileLoading!==request||session!==previous||JSON.stringify([session,world?.mine,world?.profileSpecialty])!==scope)return null;
   headerProfile=x.user?.career?.manager||{};return headerProfile;
  }).catch(()=>null).finally(()=>{if(profileLoading===request)profileLoading=false;});
 return request.pending;
}
function careerProfileHeader(p,c=null){
 const hero=node('header','kf-profile-hero kf-career-header'+(c?' manager-hero':'')),portrait=node('div','kf-profile-avatar'),identity=node('div','kf-profile-identity'),metrics=node('div','kf-profile-metrics');
 const role=world.profileSpecialty||careerRole()||'coach',own=specialtySelfProfile(p,['coach','manager','president'].includes(role)?role:'coach');
 portrait.remove();identity.append(staffProfileIdentityCard(own,specialtyStaffRole(['coach','manager','president'].includes(role)?role:'coach')),node('span',c?'kf-profile-status president-role':'kf-profile-status',c?careerRoleLabel():world.profileSpecialty==='coach'?'Тренер без клуба':'Свободный специалист'));
 if(c)identity.append(badge(c));
 identity.append(node('small','muted','Сезон '+world.season+' · '+(c?clubLeagueName(c):gameDate(world.calendar?.day))));
 const coach=!!c&&coachBudgetHidden();
 const totals=[['Общекарьерный уровень',world.managerLevel,'trophy'],[coach?'Накопленная зарплата':'Личные средства',stadiumNumber(p.wallet),'gem'],['Свободный опыт',stadiumNumber(p.availableXP)+' XP','star']];
 if(coach&&p.contract)totals.push(['Ставка за матч',stadiumNumber(p.contract.salary),'futbol']);
 if(c&&!coach)totals.push([clubMoneyLabel(),clubMoneyText(),'landmark']);
 metrics.style.setProperty('--profile-stat-count',totals.length);
 const totalValue=node('small','muted','Общекарьерный опыт: '+stadiumNumber(p.totalXP??100+Number(p.xp||0))+' XP');totalValue.dataset.profileField='careerXP';identity.append(totalValue);
 for(const [label,value,icon] of totals)metrics.append(profileStat(icon,label,value,'kf-profile-metric'));
 const data=node('div','kf-career-header-data');
 data.append(metrics,specialtyProfileButtons(p));
 hero.classList.add('kf-unified-career-header');hero.append(identity,data);return hero;
}
function freeAgentProfile(p,target=content){
 const root=node('section','kf-free-profile');root.append(careerProfileHeader(p));
 const nav=node('nav','kf-profile-tabs'),panel=node('div','kf-profile-panel');
 nav.setAttribute('aria-label','Личный кабинет');
 for(const [key,label,icon] of [['overview','Обзор','shield-halved'],['settings','Настройки','gear'],['shop','Магазин','gem']]){
  const b=button('',()=>{
   setFreeProfileSection(key);render();
   content.querySelector('.kf-profile-tabs [data-section="'+key+'"]')?.focus({preventScroll:true});
  },true);
  b.dataset.section=key;
  b.append(key==='settings'?node('span','kf-settings-icon','⚙'):tileIcon(icon),node('span','',label));
  b.classList.toggle('active',freeProfileSection===key);
  b.setAttribute('aria-pressed',String(freeProfileSection===key));
  nav.append(b);
 }
 root.dataset.section=freeProfileSection;
 panel.tabIndex=0;panel.setAttribute('aria-label','Содержимое личного профиля');
 root.append(nav,panel);target.append(root);
 if(freeProfileSection==='shop'){if(target===content)personalShop(panel);}
 else if(freeProfileSection==='settings'){const settings=node('section','kf-profile-card');settings.append(node('h3','','Безопасность аккаунта'));panel.append(settings);accountSettings(settings);}
 else {

  if(p.legacyCareerXP)panel.append(node('p','kf-profile-legacy','Ранее заработано '+p.legacyCareerXP+' XP без точной разбивки по должностям. Этот опыт сохранён в общем рейтинге.'));
  founderProfileButton(panel);
 }
 if(!headerProfile&&!profileLoading)loadViewerCareerProfile().then(profile=>{if(profile&&world&&!world.mine&&tab==='manager')render();});
}
function profileStat(icon,label,value,className){
 const tile=node('div',className),copy=node('div');
 copy.append(node('small','',label),node('strong','',value));
 tile.append(tileIcon(icon),copy);return tile;
}
function profileCard(icon,label,value){
 const card=node('article','manager-card kf-profile-operation');
 card.append(profileStat(icon,label,value,'kf-profile-card-head'));return card;
}
function managerPanel(){
 const p=world.manager;
 if(!authenticated||!p){content.append(node('p','muted','Войди в аккаунт.'));return;}
 if(!world.mine){freeAgentProfile(p);return;}
 const c=club(world.mine),root=node('section','manager-console career-profile');
 root.append(careerProfileHeader(p,c));
 const table=clubLeague(c)?.table??world.tables?.[c.level]??[],index=table.findIndex(row=>row.id===world.mine),record=table[index];
 if(record){
  const band=node('div','career-form-band'),stats=[['Место в лиге',(index+1)+' / '+table.length],['Победы',record.w],['Ничьи',record.d],['Поражения',record.l],['Очки',record.pts]];
  for(const [label,value] of stats){const item=node('div');item.append(node('small','muted',label),node('b','',value));band.append(item);}
  const form=node('div','career-recent');form.append(node('small','muted','Последние игры'));
  const games=(world.results||[]).filter(e=>e.type==='league').flatMap(e=>e.matches.filter(m=>m.hg!=null&&[m.home,m.away].includes(world.mine))).slice(-5);
  for(const m of games){const delta=(m.home===world.mine?1:-1)*(m.hg-m.ag),dot=node('b','',delta>0?'В':delta<0?'П':'Н');dot.dataset.result=delta>0?'win':delta<0?'loss':'draw';dot.title=club(m.home).name+' '+score(m)+' '+club(m.away).name;form.append(dot);}
  if(!games.length)form.append(node('b','','—'));band.append(form);root.append(band);
 }
 const nav=node('nav','manager-console-nav'),panel=node('div','manager-console-panel');let selected='overview';const tabs=[['overview','Обзор','shield-halved'],['season','Задачи на сезон','bullseye'],['contracts','Контракты · '+(world.store.contracts||[]).filter(q=>['waiting','ready'].includes(q.status)).length,'shield-halved'],['staff','Персонал','football-pitch'],['personal','Персонализация','shirt'],['history','История','trophy'],['account','Аккаунт','shield-halved']];if(world.store.president)tabs.splice(3,0,['employment','Трудовые договоры','users'],['sport','Задачи тренеру','bullseye'],['approvals','Согласования · '+(world.store.staffRequests||[]).filter(q=>q.status==='pending').length,'crown']);const {unread}=clubMailbox(p.mail||[]);function draw(){for(const b of nav.children)b.setAttribute('aria-pressed',String(b.dataset.section===selected));panel.replaceChildren();
 if(selected==='overview'){
  const grid=node('div','manager-overview-grid kf-manager-summary');
  const contract=profileCard('shield-halved','Текущая должность',careerRoleLabel());
  const wallet=profileCard('gem',coachBudgetHidden()?'Накопленная зарплата':'Личный кошелёк',stadiumNumber(p.wallet));
  if(p.contract){
   const details=node('dl','kf-contract-metrics');
   const contractDetails=[['Зарплата за матч',stadiumNumber(p.contract.salary)],['Цель на сезон','Топ-'+p.contract.target]];
   if(Number.isInteger(p.contract.startDay))contractDetails.push(['Начало контракта',gameDate(p.contract.startDay)]);
   for(const [label,value] of contractDetails){
    const row=node('div');row.append(node('dt','',label),node('dd','',value));details.append(row);
   }
   contract.append(details,button('Покинуть клуб',()=>storeDialog('Покинуть клуб',f=>f.append(node('p','','Подтверди завершение работы в клубе. Новые предложения будут приходить в личную почту.')),()=>act('leave',{confirm:'leave-club'})),true));
  }
  wallet.append(button('Обменять зарплату на KC',salaryExchange));
  grid.append(contract,wallet);panel.append(grid);
  if(careerRole()!=='coach'&&!world.store.employment?.job)panel.append(presidentPanel());if(world.store.president){const controls=node('div','kf-president-shortcuts');for(const [label,key,icon] of [['Трудовые договоры','employment','users'],['Задачи тренеру','sport','bullseye']]){const b=button(label,()=>{managerSection=key;render();},true);b.prepend(tileIcon(icon));controls.append(b);}panel.append(controls);}
  careerFinanceWarning(panel,p);
 }
 else if(selected==='season'){seasonGoals(panel,p,c,index+1,table.length);}
 else if(selected==='account'){const security=node('div','manager-card manager-security');security.append(node('h3','','Аккаунт'),button('Выйти',async()=>{try{await accountAction('logout',{csrf});location.replace('/');}catch(e){gameError(e.message);}},true),button('Удалить профиль',()=>{let pass,confirmation;storeDialog('Удаление собственного профиля',f=>{f.append(node('p','','Безвозвратное удаление аккаунта. Если других аккаунтов нет, сезон начнётся заново.'));pass=storeField(f,'Пароль','password');pass.required=true;confirmation=storeField(f,'Введи УДАЛИТЬ ПРОФИЛЬ','text');confirmation.required=true;},async()=>{if(confirmation.value.trim()!=='УДАЛИТЬ ПРОФИЛЬ')throw Error('Подтверди удаление профиля.');await accountAction('delete-profile',{csrf,password:pass.value,confirmation:confirmation.value.trim()});location.replace('/');return true;});},true));panel.append(security);}
 else if(selected==='contracts'){contractCards(panel);}
 else if(selected==='employment'&&world.store.president){humanEmployment(panel);}
 else if(selected==='sport'&&world.store.president){presidentSportPanel(panel);presidentTasks(panel);}
 else if(selected==='staff'){if(!world.store.president)humanEmployment(panel);clubStaffPanel(panel);reservePanel(panel);}
 else if(selected==='personal'){if(!c){panel.append(node('p','muted','Сначала возглавь клуб.'));return;}if(careerRole()==='coach')personalFunding(panel);const current=node('div','manager-overview-grid'),clubCard=node('article','manager-card manager-club-identity'),kitCard=node('article','manager-card');clubCard.append(node('h3','','Клуб'),clubCrest(c),node('strong','',c.name));kitCard.append(node('h3','','Комплекты формы'));const pair=node('div','manager-kit-pair');for(const [side,label] of [['home','Домашняя'],['away','Выездная']]){const tile=node('div');tile.append(kitShirt(clubKit(c,side),'10'),node('small','',label));pair.append(tile);}kitCard.append(pair);current.append(clubCard,kitCard);panel.append(current);const services=node('div','manager-service-grid');for(const [type,label,icon] of [['logo','Сменить эмблему','shield-halved'],['rename','Сменить название клуба','tower-observation'],['avatar','Сменить аватар','chess-knight'],['initials','Сменить инициалы','star'],['kit','Настроить обе формы','shirt']]){const count=serviceUses(type);if(!count||(world.store.employment?.job&&!clubStyleLabels[type]))continue;const card=node('article','manager-service-card'),b=button(label,()=>applyStoreService(type));if(type==='rename'&&!world.store.president){b.textContent='Название изменит президент';b.disabled=true;}card.append(tileIcon(icon),node('small','','Доступно: '+count),b);services.append(card);}if(services.children.length)panel.append(node('h3','','Купленные услуги'),services);else panel.append(node('p','manager-empty','Нет неиспользованных услуг персонализации.'));panel.append(button('Открыть магазин',()=>{shopGroup='services';navigateClub('shop');},true));}
 else if(selected==='approvals'&&world.store.president){presidentBoardApprovals(panel);staffApprovals(panel);telegramSettings(panel);}
 else if(selected==='messages'){const head=node('div','manager-section-head');head.append(node('h3','','Сообщения · '+unread.length),button('Открыть почту',()=>navigateClub('inbox'),true));panel.append(head);mailList(panel,unread,'Сообщений пока нет','Уведомления о карьере будут появляться здесь.');}
 else{panel.append(node('h3','','История сезонов'));for(const item of [...(p.history||[])].reverse()){const row=node('article','manager-message');row.append(node('strong','','Сезон '+item.season),node('span','','Место '+item.rank+' · цель '+item.target),node('strong','',item.bonus+' личных ед.'),node('small','muted',item.funding!=null?'Бюджет +'+marketMoney(item.funding)+' · ставка '+item.previousSalary+' → '+item.nextSalary+' ед.':item.dismissed?'Увольнение':item.salaryCut?'Снижение зарплаты':'Завершён'));panel.append(row);}if(!p.history?.length)panel.append(node('p','manager-empty','История появится после завершения сезона.'));}}
 for(const [key,label,icon] of tabs){const b=button('',()=>{selected=key;managerSection=key;draw();},true);b.dataset.section=key;b.append(tileIcon(icon),node('span','',label+(key==='messages'&&unread.length?' · '+unread.length:'')));nav.append(b);}selected=tabs.some(t=>t[0]===managerSection)?managerSection:'overview';root.append(nav,panel);content.append(root);draw();}
let managerSection=['approvals','personal','season'].includes(params.get('section'))?params.get('section'):'overview';

function render(){if(!world||entryPage)return;if(leavingForHome)return;const free=authenticated&&!world.mine;document.body.classList.toggle('kf-free-career',free);const profileButton=$('online-profile');if(profileButton){const unread=(world.manager?.mail||[]).filter(m=>!m.read).length;profileButton.textContent=free?(tab==='manager'?'Сообщения'+(unread?' · '+unread:''):'← Профиль'):'Менеджер';profileButton.setAttribute('aria-label',profileButton.textContent);}if(free&&tab==='shop'){tab='manager';setFreeProfileSection('shop');}if(free&&tab==='manager'&&!freeProfileOpen){freeProfileSection='overview';tab='inbox';history.replaceState(null,'','/online.html?tab=inbox');}if(free&&!['manager','inbox','inbox-history'].includes(tab)){freeProfileOpen=false;tab='inbox';history.replaceState(null,'','/online.html?tab=inbox');}for(const el of [$('online-tabs'),$('online-metrics'),$('online-event'),document.querySelector('.online-head'),document.querySelector('.public-nav'),document.querySelector('.online-mode-note')])if(el)el.style.display=free?'none':'';if(!world.mine&&world.store?.restart&&tab!=='manager'&&tab!=='home'&&!tab.startsWith('inbox'))tab='manager';labels=world.store?.divisionNames||labels;updateClubHeader();document.body.classList.toggle('online-shop-view',tab==='shop');document.body.classList.toggle('market-page-view',tab==='transfers'||tab==='players');document.body.classList.toggle('colorful-club-home',tab==='home'||tab==='academy');const metrics=$('online-metrics');metrics.replaceChildren();for(const [label,value] of [['Сезон',world.season],['Клубы',world.clubs.length],['Футболисты',world.store?.playerCount||world.clubs.length*23],['Менеджеры',world.clubs.filter(c=>c.managed&&!c.bankOwned).length]]){const d=node('div','panel online-metric');d.append(node('small','muted',label),node('strong','',value));metrics.append(d);}if(world.last){const last=world.last;const d=node('div','panel online-metric');d.append(node('small','muted','Чемпион прошлого сезона'),node('strong','',club(last.champion)?.name||'—'));metrics.append(d);}if(tab!=='matchday'&&tab!=='academy-match')renderEvent();content.replaceChildren();for(const b of $('online-tabs').children){b.classList.toggle('active',b.dataset.tab===tab);b.setAttribute('aria-pressed',String(b.dataset.tab===tab));}if(tab==='home'||tab==='academy')homePanel();else if(tab==='academy-match')academyMatchday();else if(tab==='league')table();else if(tab==='players'){tab='transfers';marketState.mode='world';transferPanel();}else if(tab==='matches')matches();else if(tab==='matchday')matchdayPanel();else if(tab==='shop')shop();else if(tab==='manager')managerPanel();else if(tab==='leadership')leadershipPanel();else if(tab==='inbox'||tab==='inbox-history')careerInbox(tab==='inbox-history');else if(tab==='training')careerTraining();else if(tab==='squad'||tab==='youth')developmentPanel(tab==='youth');else if(['medical','scouts','staff'].includes(tab))staffWorkspace();else if(tab==='stadium')stadiumPanel();else if(tab==='hotel')hotelPanel();else if(tab==='finance')financePanel();else if(tab==='bank')bankPanel();else if(tab==='transfers')transferPanel();else if(tab==='extra')extraPanel();else cups(tab);if(world.mine&&['scouts','transfers'].includes(tab)&&!embedded)sectionEventFeed(tab);syncCareerWindow();acknowledgeOpenSection();graduateNotice();}
let worldSyncDone=null, finishWorldSync=null;
let nextWorldSync=0,lastWorldRead=0;
let pauseNotice=null,calendarNoticeVersion=null,checkingCalendarNotice=false,lastCalendarNoticeCheck=0;
const pauseNoticeKey='kf-calendar-pause-dismissed';
let dismissedPause=null;
try{dismissedPause=sessionStorage.getItem(pauseNoticeKey);}catch{}
function observeCalendarPause(calendar,revision){
 if(entryPage||!calendar||!Number.isFinite(revision)||revision<(calendarNoticeVersion??-1))return;
 calendarNoticeVersion=revision;
 if(calendar.status!=='paused'){pauseNotice?.close();return;}
 const id=String(calendar.pauseId??('legacy:'+calendar.day+':'+(calendar.startAt??0)));
 if(pauseNotice?.open&&pauseNotice.dataset.pauseId===id)return;
 pauseNotice?.close();
 if(id===dismissedPause)return;
 const dialog=node('dialog','kf-notice-dialog kf-calendar-pause-dialog');
 dialog.dataset.kind='warning';
 dialog.dataset.pauseId=id;
 dialog.setAttribute('aria-labelledby','kf-calendar-pause-title');
 dialog.setAttribute('aria-describedby','kf-calendar-pause-message');
 const head=node('header','kf-notice-head'),icon=node('span','kf-notice-icon','Ⅱ'),heading=node('div','kf-notice-heading');
 const title=node('h2','','Игровое время приостановлено');
 title.id='kf-calendar-pause-title';icon.setAttribute('aria-hidden','true');
 heading.append(node('small','',gameDate(calendar.day,calendar)),title);head.append(icon,heading);
 const body=node('p','kf-notice-message','Можно отдохнуть. Игровые дни продолжатся, когда администратор запустит календарь.');
 body.id='kf-calendar-pause-message';
 const footer=node('footer','kf-notice-actions'),done=button('Понятно',dismiss);
 function dismiss(){
  dismissedPause=id;
  try{sessionStorage.setItem(pauseNoticeKey,id);}catch{}
  dialog.close();
 }
 footer.append(done);dialog.append(head,body,footer);
 dialog.addEventListener('cancel',e=>{e.preventDefault();dismiss();});
 dialog.addEventListener('close',()=>{if(pauseNotice===dialog)pauseNotice=null;dialog.remove();},{once:true});
 document.body.append(dialog);pauseNotice=dialog;
 dialog.showModal();
}
async function checkCalendarPause(){
 if(entryPage||!world||leavingForHome||checkingCalendarNotice)return;
 const at=world.calendar?.nextAt,due=at!=null&&at<=Date.now()/1000+serverOffset;
 if(Date.now()-lastCalendarNoticeCheck<(due?1000:4200))return;
 checkingCalendarNotice=true;lastCalendarNoticeCheck=Date.now();
 try{
  if(calendarNoticeVersion===null){if(authenticated)await recheckCareerSession();return;}
  const x=await api('state',{version:calendarNoticeVersion,session,...(due?{}:{peek:1}),notice:'calendar'});
  if(redirectSignedOut(x))return;
  const calendar=x.calendar??x.world?.calendar;
  if(calendar&&x.version>=version){
   readWorldSync(x);world.calendar=calendar;updateCalendarCountdown();
  }
  observeCalendarPause(calendar,x.version);
 }catch{}finally{checkingCalendarNotice=false;}
}
const normalPollDelay=6200+Math.random()*1800;
function readWorldSync(x){
 const previous=session;
 if(Number.isFinite(x.serverTime))serverOffset=x.serverTime-Date.now()/1000;
 if(Number.isFinite(x.syncAt))nextWorldSync=x.syncAt;
 if(x.viewSession)session=x.viewSession;
 else if(typeof x.authenticated==='boolean')session=x.authenticated?'member':'guest';
 if(previous!==session){headerProfile=null;profileLoading=false;staffViewerProfile=null;staffViewerRequest=null;}
}
function hasLiveCalendarWork(){return [world?.event,world?.youthEvent,world?.academyEvent].some(e=>e&&!e.complete);}
function pollWorld(){
 if(document.hidden)return;
 const now=Date.now();
 if(now/1000+serverOffset>=nextWorldSync||now-lastWorldRead>=(hasLiveCalendarWork()?2900:normalPollDelay))refresh();
}
function beginWorldSync(){
 busy=true;
 worldSyncDone=new Promise(resolve=>{finishWorldSync=resolve;});
}
function endWorldSync(){
 busy=false;
 const resolve=finishWorldSync;
 finishWorldSync=worldSyncDone=null;
 resolve();
}
async function refresh(force=false){
 if(leavingForHome||busy||(entryPage&&entryHandled))return;
 if($('kf-specialty-dialog')?.open||document.querySelector('.kf-job-detail[open],.kf-academy-player-menu[open]')||Date.now()<matchDraggingUntil||$('youth-graduate-dialog')?.open||(document.activeElement?.classList.contains('scout-country-search')||document.activeElement?.classList.contains('kf-squad-search'))||$('market-player-profile')?.open||document.querySelector('.market-filter-choice[open]')||document.activeElement?.id==='market-live-search'||(!force&&document.activeElement?.closest('.kc-picker'))||$('store-dialog')?.open||document.querySelector('.restored-header-nav details[open],.restored-profile[open]')){
  await checkCalendarPause();
  return;
 }
 beginWorldSync();lastWorldRead=Date.now();try{
 const query=!force&&version!==null?{version,session}:{};
 if(!force&&version!==null&&Date.now()/1000+serverOffset<nextWorldSync)query.peek=1;
 const x=await api('state',query);if(redirectSignedOut(x))return;readWorldSync(x);version=x.version;if(!x.unchanged){const previousClub=world?.mine;roster=null;world=x.world;if(x.authenticated===true&&previousClub&&!world.mine&&!entryPage){freeProfileSection='overview';freeProfileOpen=false;tab='inbox';history.replaceState(null,'','/online.html?tab=inbox');}authenticated=x.authenticated;csrf=x.csrf;if(!loaded&&world.mine){level=club(world.mine).level;selected=world.mine;}if(world.development?.tactics?.style)style=world.development.tactics.style;$('online-login').hidden=authenticated;$('online-profile').hidden=!authenticated;if(entryPage){entryHandled=true;startEntryPage();loaded=true;finishCareerBoot();$('online-status').textContent='Сервер подключён';return;}if(!authenticated&&tab==='home'){homePanel();return;}render();loaded=true;finishCareerBoot();if(!entryHandled){entryHandled=true;restoreCareerModal();const entry=params.get('entry');if(!world.mine&&entry==='create'){entryIntent='create';openFoundClub();}else if(!authenticated&&['login','register','market'].includes(entry)){entryIntent=entry==='login'?'':'market';openAuth(entry!=='login');}else if(authenticated&&!world.mine&&entry==='market'){tab='manager';render();}const returnUrl=new URL(location.href);
 if(authenticated&&returnOrder&&(['bank','shop'].includes(tab)||tab==='manager'&&['personal','shop'].includes(returnUrl.searchParams.get('section')))){
 const order=returnOrder;returnOrder=null;
 returnUrl.searchParams.delete('order');history.replaceState(null,'',returnUrl);
 queueMicrotask(async()=>{await paymentLoad();if(payStatus?.enabled&&payStatus.orders.some(o=>o.id===order))await checkPayment(order);});
}}}
 observeCalendarPause(x.world?.calendar,x.version);
 if(!pauseNotice?.open){if(hasLiveCalendarWork())showInvitation();showNewTransferDecisions();showContractNotice();showApprovedClubStyle();}
 $('online-status').textContent='Синхронизировано · '+new Date().toLocaleTimeString('ru-RU');}catch(e){version=null;$('online-status').textContent=e.message;if(!loaded&&$('career-boot'))failCareerBoot(e);else if(!world){content.replaceChildren(node('h2','','Сервер временно недоступен'),node('p','muted small',e.message),button('Повторить подключение',()=>refresh(true)));}}finally{endWorldSync();}}
async function act(action,data,options={}){
 const selection=boardSelectedAction(action,data);
 if(selection){
  const ok=await act('board-request',selection,options);
  if(ok){boardFilter='outgoing';navigateClub('leadership');}
  return ok;
 }
 if((action==='job'||action==='ready'||action==='train'&&data.mode!=='buy')&&busy){
  const origin=world?.mine;
  while(worldSyncDone)await worldSyncDone;
  if((['train','ready'].includes(action)&&!origin)||world?.mine!==origin){
   const message=action==='job'?'Карьерное состояние изменилось. Открой предложения заново.':'Клуб изменился. Открой раздел заново.';
   if(document.querySelector('dialog[open] .store-form[data-submitting=true]'))throw Error(message);
   gameError(message);return false;
  }
 }
 if(busy)return;beginWorldSync();try{const x=await api(action,{},data);roster=null;if(x.world.mine!==world?.mine)marketCache=null;world=x.world;version=x.version;csrf=x.csrf;authenticated=x.authenticated;readWorldSync(x);if(world.development?.tactics?.style)style=world.development.tactics.style;if(authenticated&&!world.mine&&world.manager?.hadClub&&['leave','bankruptcy'].includes(action)){freeProfileSection='overview';freeProfileOpen=false;tab='inbox';history.replaceState(null,'','/online.html?tab=inbox');}else if(world.mine&&['job','employment-reply'].includes(action)){freeProfileOpen=false;tab='home';history.replaceState(null,'','/online.html?tab=home');}render();observeCalendarPause(x.world.calendar,x.version);if(action==='service'&&data.type==='kit'&&world.mine){const c=club(world.mine);refreshPitchKits(c,selectedClubKit(c));}$('online-status').textContent=(world.store?.contracts||[]).some(q=>q.status==='waiting'&&q.day===world.development?.clock)?(transferContracts().length?'Переговоры начаты · Трансферы → Контракты':'Переговоры начаты · контракты в профиле'):'Изменение синхронизировано';return true;}catch(e){$('online-status').textContent=e.message;if(e.code==='job_offer_changed'&&e.state?.world){
  world=e.state.world;version=e.state.version;csrf=e.state.csrf;authenticated=e.state.authenticated;readWorldSync(e.state);render();observeCalendarPause(e.state.world.calendar,e.state.version);
 }if(options.throwError)throw e;if(document.querySelector('dialog[open] .store-form[data-submitting=true]'))throw e;gameError(e.message);return false;}finally{endWorldSync();}}
const onlineProfileButton=$('online-profile');
onlineProfileButton.onclick=()=>{if(authenticated&&!world.mine&&tab==='manager'){freeMailFilter='all';navigateClub('inbox');}else navigateClub('manager');};$('online-login').onclick=e=>{e.preventDefault();entryIntent='';openAuth(false);};for(const b of $('online-tabs').children)b.onclick=()=>navigateClub(b.dataset.tab);refresh(true);setInterval(pollWorld,1000);setInterval(updateInviteCountdown,1000);setInterval(scoutCountdown,1000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)resumeCareer();});
window.addEventListener('pageshow',e=>{if(e.persisted)resumeCareer();});
})();

