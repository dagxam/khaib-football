'use strict';(()=>{const $=id=>document.getElementById(id),el=(tag,cls='',value='')=>{const n=document.createElement(tag);n.className=cls;if(value!=='')n.textContent=String(value);return n;};let csrf='',data=null,tab='dashboard',busy=false,query='',level='',sort='default',lastSync=0,refreshing=false;const root=$('adm-body'),dialog=$('adm-dialog'),form=$('adm-form');
async function api(action,payload){
 const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),25000);
 try{
  const res=await fetch('/api/admin.php?action='+encodeURIComponent(action)+'&t='+Date.now(),{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json',...(payload?{'Content-Type':'application/json'}:{})},...(payload?{method:'POST',body:JSON.stringify({...payload,csrf})}:{})});
  let x;try{x=await res.json();}catch{const e=Error('Сервер вернул некорректный ответ (HTTP '+res.status+').');e.status=res.status;throw e;}
  if(!res.ok||!x.ok){const e=Error(x.error||'Ошибка сервера (HTTP '+res.status+').');e.status=res.status;e.reason=x.reason;throw e;}if(x.csrf)csrf=x.csrf;return x;
 }catch(e){if(e.name==='AbortError')throw Error('Сервер не ответил за 25 секунд. Повтори запрос.');if(e instanceof TypeError)throw Error('Не удалось подключиться к серверу администрирования.');throw e;}finally{clearTimeout(timer);}
}
async function loadAdmin(){const x=await api('me');if(!x.data||!Array.isArray(x.data.clubs)||!Array.isArray(x.data.shop))throw Error('Сервер не вернул данные панели.');data=x.data;lastSync=Date.now();render();}
function btn(name,fn,secondary=false){const b=el('button','button compact'+(secondary?' secondary':''),name);b.type='button';b.onclick=fn;const styles={'+ KC':['economy','plus'],'+ Пополнить баланс':['economy','wallet'],'Название':['divisions','pen'],'Эмблема':['clubs','shield'],'Выдать':['shop','gift'],'Изменить':['divisions','pen'],'Редактировать':['shop','pen'],'+ Добавить товар':['shop','plus'],'+ Создать турнир':['tournaments','plus'],'Обновить':['dashboard','refresh'],'Изменить пароль':['security','key'],'Настроить цены и курс':['economy','wallet'],'Отменить регистрацию':['security','shield'],'Открыть →':['','arrow']};if(styles[name])decorateButton(b,...styles[name]);return b;}
function field(parent,label,name,value='',type='text',opts=[]){const l=el('label','',label),input=el(type==='select'?'select':type==='textarea'?'textarea':'input');input.name=name;if(type==='select'){for(const [v,t] of opts){const o=el('option','',t);o.value=v;input.append(o);}}else if(type!=='textarea')input.type=type;input.value=value??'';if(type!=='file')input.required=true;if(type==='file')input.accept='image/png,image/jpeg,image/webp';l.append(input);parent.append(l);return input;}
function message(t,kind='info'){const status=$('adm-status');status.textContent=t;status.dataset.kind=kind;}
const sectionInfo={dashboard:['Обзор','Состояние общего игрового мира'],careers:['Все аккаунты','Карьеры и клубные балансы'],coaches:['Тренеры','Главные тренеры клубов'],managers:['Менеджеры','Действующие менеджеры клубов'],presidents:['Президенты','Владельцы клубов'],clubs:['Клубы','Состав чемпионата, эмблемы и клубные кошельки'],economy:['Экономика и цены','Тарифы клуба, призовые и платежи через ЮKassa'],requisites:['Реквизиты','Данные самозанятого · только для администратора'],tournaments:['Турниры','Кубки и дополнительные соревнования'],leagues:['Лиги','Создание лиг, переходы между лигами и стартовые клубы тренеров'],divisions:['Дивизионы','Структура чемпионата'],shop:['Магазин','Каталог, персонал и игровые товары'],audit:['Журнал действий','История административных и игровых операций'],security:['Безопасность','Настройки административного доступа']};
function navigateAdmin(key){if(!sectionInfo[key]||busy||refreshing||!ecoLeave())return;ecoUnsaved=false;if(key!=='economy')ecoTab='packs';tab=key;query='';level='';sort='default';message('');render();setAdminMenu(false);document.querySelector('.adm-main-area').scrollTop=0;window.scrollTo({top:0,behavior:'auto'});}
async function refreshAdmin(){if(refreshing||busy||!ecoLeave())return;refreshing=true;const lock=tab==='economy'?root:null;if(lock)lock.inert=true;const b=$('adm-refresh');b.disabled=true;const label=$('adm-sync-label');label.textContent='Обновление…';try{await loadAdmin();message('Данные обновлены.','success');}catch(e){label.textContent='Не удалось обновить';message(e.message,'error');}finally{refreshing=false;b.disabled=false;if(lock)lock.inert=false;}}
function adminNumber(v){return Number(v||0).toLocaleString('ru-RU');}
function adminSelect(options,value,label){const s=el('select');s.setAttribute('aria-label',label);for(const [v,n] of options){const o=el('option','',n);o.value=v;s.append(o);}s.value=value;return s;}
function adminSearch(value,placeholder){const input=el('input');input.type='search';input.value=value;input.placeholder=placeholder;input.setAttribute('aria-label',placeholder);return input;}
function adminMatches(value,term){return String(value??'').toLocaleLowerCase('ru-RU').includes(String(term??'').trim().toLocaleLowerCase('ru-RU'));}
function adminSort(rows,mode,name){return [...rows].sort((a,b)=>mode==='balance-desc'?(Number(b.balance)||0)-(Number(a.balance)||0):mode==='balance-asc'?(Number(a.balance)||0)-(Number(b.balance)||0):mode==='name'?String(name(a)).localeCompare(String(name(b)),'ru'):0);}
function adminEmpty(list,text){list.append(el('div','adm-empty',text));}
function adminListControls(list,rows,draw,page,limit=12){const pages=Math.max(1,Math.ceil(rows.length/limit));page=Math.max(1,Math.min(pages,page));if(pages<2)return;const nav=el('div','adm-pagination');nav.setAttribute('aria-label','Страницы списка');const prev=btn('← Назад',()=>draw(page-1),true),next=btn('Далее →',()=>draw(page+1),true);prev.disabled=page<=1;next.disabled=page>=pages;nav.append(prev,el('small','muted','Страница '+page+' из '+pages),next);list.append(nav);}

async function change(v){if(busy)return;busy=true;try{const x=await api('change',v);data=x.data;lastSync=Date.now();dialog.close();render();message('Изменения сохранены на сервере.','success');}catch(e){const status=$('adm-form-error');if(dialog.open&&status)status.textContent=e.message;else message(e.message,'error');}finally{busy=false;}}
async function saveOfficialLeague(level,payload){if(busy)throw Error('Дождись завершения предыдущего сохранения.');busy=true;try{await api('change',payload);const fresh=await api('me'),league=fresh.data?.officialLeagues?.[level],saved=league?.pending,keys=['teams','firstRound','lastRound','up','playoffs','homeWin','awayWin','draw','loss'];if(!fresh.data||!saved||keys.some(k=>Number(saved[k]??0)!==Number(payload[k]??0)))throw Error('Сервер не подтвердил сохранение. Проверь значения и повтори попытку.');const maxLevel=Math.max(...Object.keys(fresh.data.divisions||{}).map(Number));if(level<maxLevel){const lower=fresh.data.officialLeagues?.[level+1],lowerPending=lower?.pending||{};if(!lower||Number(lowerPending.up??lower.up??0)!==Number(payload.down??0)||Number(lowerPending.playoffs??lower.playoffs??0)!==Number(payload.downPlayoffs??0))throw Error('Сервер не подтвердил настройки переходов в соседнюю лигу. Повтори сохранение.');}data=fresh.data;lastSync=Date.now();dialog.close();render();message('Проверено повторным чтением с сервера: '+payload.teams+' команд, туры '+payload.firstRound+'–'+payload.lastRound+'. Настройки сохранены для следующего сезона.','success');}finally{busy=false;}}
function modal(title,build,submit){$('adm-dialog-title').textContent=title;form.replaceChildren();build(form);dialog.classList.toggle('adm-league-designer',!!form.querySelector('.adm-league-visual'));const err=el('p','adm-status kf-form-error');err.id='adm-form-error';err.setAttribute('role','alert');const b=el('button','button','Сохранить');b.type='submit';const actions=el('div','adm-modal-actions');const cancel=btn('Отмена',()=>{if(!busy)dialog.close();},true);actions.append(cancel,b);form.append(err,actions);if(form.querySelector('.adm-gift-picker'))b.disabled=true;form.addEventListener('invalid',e=>{err.textContent=e.target.validationMessage||'Проверь заполнение полей.';},true);form.onsubmit=async e=>{e.preventDefault();if(b.disabled)return;b.disabled=true;cancel.disabled=true;err.textContent='';const label=b.textContent;b.textContent='Выполняется…';try{await submit(new FormData(form));}catch(e){err.textContent=e.message;}finally{b.disabled=false;cancel.disabled=false;b.textContent=label;}};dialog.showModal();}
async function image(file){if(!file)throw Error('Выбери файл.');const bmp=await createImageBitmap(file);const canvas=document.createElement('canvas');canvas.width=canvas.height=144;const x=canvas.getContext('2d'),s=Math.min(144/bmp.width,144/bmp.height);x.drawImage(bmp,(144-bmp.width*s)/2,(144-bmp.height*s)/2,bmp.width*s,bmp.height*s);bmp.close();return canvas.toDataURL('image/webp',.8);}
function clubEdit(c){modal('Клуб · '+c.name,f=>field(f,'Название клуба','name',c.name),v=>change({op:'club',club:c.id,name:v.get('name')}));}
const careerRoles={coach:'Главный тренер',manager:'Менеджер',president:'Президент',free:'Без клуба'};
/* Match the in-game crest shape, pattern and insignia without starting the game client. */
const CREST_SHAPES=[['shield','Щит','M9 17 Q72 3 135 17 L132 77 Q126 116 72 140 Q18 116 12 77Z'],['round','Круг','M72 5 A67 67 0 1 1 71.99 5Z'],['diamond','Ромб','M72 4 L140 72 72 140 4 72Z'],['hex','Грань','M72 4 L132 37 132 106 72 140 12 106 12 37Z'],['classic','Классика','M10 8 Q72 22 134 8 L132 85 Q120 119 72 140 Q24 119 12 85Z'],['oval','Овал','M72 4 A58 68 0 1 1 71.99 4Z'],['square','Квадрат','M24 8 H120 Q136 8 136 24 V120 Q136 136 120 136 H24 Q8 136 8 120 V24 Q8 8 24 8Z'],['pennant','Вымпел','M9 8 H135 L122 93 72 140 22 93Z'],['diamond-dynamo','Ромб Динамо','M72 5 L117 72 L72 139 L27 72Z'],['diamond-spartak','Ромб Спартак','M72 33 L140 72 L72 111 L4 72Z']];
const CREST_PATTERNS=[['plain','Сплошной'],['stripe','Полосы'],['diagonal','Диагональ'],['split','Половины'],['hoops','Горизонталь'],['quarters','Четверти'],['chevron','Шеврон'],['center','Центр'],['check','Шахматы'],['sash','Лента'],['border','Кант'],['rays','Лучи']];
const CREST_SYMBOLS=[['futbol','Мяч'],['mountain','Горы'],['dragon','Дракон'],['crown','Корона'],['bolt','Молния'],['fire','Огонь'],['star','Звезда'],['horse-head','Конь'],['anchor','Якорь'],['tree','Дерево'],['tower-observation','Башня'],['horse','Лошадь'],['cat','Кот'],['dog','Пёс'],['crow','Ворон'],['dove','Голубь'],['fish','Рыба'],['frog','Лягушка'],['hippo','Бегемот'],['otter','Выдра'],['spider','Паук'],['paw','Лапа'],['feather','Перо'],['chess-rook','Крепость'],['chess-knight','Рыцарь'],['archway','Арка'],['landmark','Храм'],['shield-halved','Щит'],['leaf','Лист'],['seedling','Росток'],['clover','Клевер'],['sun','Солнце'],['moon','Луна'],['snowflake','Снежинка'],['compass','Компас'],['gem','Алмаз'],['bullseye','Мишень'],['trophy','Кубок'],['water','Волны'],["car","Автомобиль"],["motorcycle","Мотоцикл"],["truck","Грузовик"],["bus","Автобус"],["car-side","Спорткар"],["bicycle","Велосипед"],["train","Поезд"],["plane","Самолёт"],["helicopter","Вертолёт"],["ship","Корабль"],["rocket","Ракета"],["tractor","Трактор"],["building","Здание"],["city","Город"],["bridge","Мост"],["church","Храм"],["mosque","Мечеть"],["monument","Монумент"],["tower-broadcast","Радиобашня"],["kiwi-bird","Птица киви"],["shrimp","Креветка"],["worm","Червь"],["basketball","Баскетбол"],["medal","Медаль"],["flag","Флаг"],["volleyball","Волейбол"],["baseball","Бейсбол"],["dumbbell","Гантель"],["person-running","Бег"],["snowman","Снеговик"],["cloud","Облако"],["umbrella","Зонт"],["wind","Ветер"],["volcano","Вулкан"],["globe","Глобус"],["yin-yang","Инь-ян"],["crosshairs","Прицел"],["lightbulb","Лампа"],["hourglass-half","Песочные часы"],["key","Ключ"],["hand-fist","Кулак"],["infinity","Бесконечность"],["heart","Сердце"],["skull","Череп"],['letters','Буквенная эмблема'],["shirt","Форма"],["football-pitch","Поле"],["football-goal","Ворота"],["football-boot","Бутса"],["football-whistle","Свисток"],["football-corner","Угловой флаг"],["football-cards","Карточки"],["football-glove","Перчатка"]];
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
function crestArtwork(c,mini=false){const d=crestConfig(c),outer=el('span','kf-generated-crest'+(mini?' mini':'')),svg=svgEl('svg',{viewBox:'0 0 144 144','aria-hidden':'true'}),clipId='kf-crest-'+(++crestSerial),shape=CREST_SHAPES.find(x=>x[0]===d.shape)[2],defs=svgEl('defs'),clip=svgEl('clipPath',{id:clipId});clip.append(svgEl('path',{d:shape}));defs.append(clip);svg.append(defs);const g=svgEl('g',{'clip-path':'url(#'+clipId+')'});g.append(svgEl('rect',{width:144,height:144,fill:d.primary}));const rect=(x,y,w,h)=>g.append(svgEl('rect',{x,y,width:w,height:h,fill:d.secondary})),path=p=>g.append(svgEl('path',{d:p,fill:d.secondary}));if(d.pattern==='stripe')for(let x=0;x<144;x+=48)rect(x,0,24,144);if(d.pattern==='hoops')for(let y=0;y<144;y+=48)rect(0,y,144,24);if(d.pattern==='split')rect(72,0,72,144);if(d.pattern==='diagonal')path('M-45 40 L40 -45 190 105 105 190Z');if(d.pattern==='quarters'){rect(0,0,72,72);rect(72,72,72,72);}if(d.pattern==='chevron')path('M0 50 L72 93 144 50 V83 L72 126 0 83Z');if(d.pattern==='center')rect(46,0,52,144);if(d.pattern==='check')for(let y=0;y<4;y++)for(let x=0;x<4;x++)if((x+y)%2===0)rect(x*36,y*36,36,36);if(d.pattern==='sash')path('M-20 18 L18 -20 164 126 126 164Z');if(d.pattern==='border')g.append(svgEl('path',{d:shape,fill:'none',stroke:d.secondary,'stroke-width':24}));if(d.pattern==='rays')for(let i=0;i<8;i++){const a=i*Math.PI/4,b=a+.28;path('M72 72 L'+(72+150*Math.cos(a))+' '+(72+150*Math.sin(a))+' L'+(72+150*Math.cos(b))+' '+(72+150*Math.sin(b))+'Z');}g.append(svgEl('path',{d:'M0 0 H144 V43 Q72 12 0 43Z',fill:'#ffffff','fill-opacity':.09}));svg.append(g,svgEl('path',{d:shape,fill:'none',stroke:d.border,'stroke-width':4,'stroke-linejoin':'round'}));outer.append(svg);const cy=CREST_CENTER[d.shape]||72;outer.style.setProperty('--crest-center',(cy/144*100)+'%');outer.dataset.shape=d.shape;if(d.symbol==='letters'){const value=d.letterText||crestInitials(c),size=value.length===1?62:value.length===2?46:value.length===3?33:25;const letters=svgEl('text',{x:72,y:cy,'text-anchor':'middle','dominant-baseline':'central',fill:d.ink,class:'kf-crest-letter-svg','data-font':d.letterFont,'data-length':value.length,'font-size':size*(CREST_TEXT_SCALE[d.shape]||1),'paint-order':'stroke fill'});letters.textContent=value;svg.append(letters);}else{const mark=el('span','kf-crest-mark');mark.style.setProperty('--crest-icon','url(/assets/icons/'+d.symbol+'.svg)');mark.style.color=d.ink;outer.append(mark);}return outer;}
const admRegions=typeof Intl.DisplayNames==='function'?new Intl.DisplayNames(['ru'],{type:'region'}):null;
function admInitials(name){
 const parts=String(name||'').trim().split(/[\s-]+/u).filter(Boolean);
 return parts.slice(0,2).map(p=>Array.from(p)[0]).join('').toLocaleUpperCase('ru')||'·';
}
function admCountry(code,label){
 if(!/^[A-Z]{2}$/.test(code||''))return null;
 const n=el('span','adm-bio-chip'),flag=el('span','scout-flag');
 const name=label||admRegions?.of(code)||code;
 flag.dataset.country=code;flag.textContent=String.fromCodePoint(...[...code].map(s=>s.charCodeAt(0)+127397));flag.setAttribute('aria-hidden','true');
 n.append(flag,el('span','',name));n.title='Гражданство: '+name;return n;
}
function admAge(age){
 if(!Number.isInteger(age)||age<1||age>110)return '';
 const n=age%100,last=age%10;
 return age+' '+(n>10&&n<15?'лет':last===1?'год':last>=2&&last<=4?'года':'лет');
}
function admBio(source,empty=false){
 const row=el('span','adm-bio'),country=admCountry(source.country,source.countryName),age=admAge(source.age);
 if(country)row.append(country);if(age)row.append(el('span','adm-bio-chip',age));
 if(!row.childNodes.length&&empty)row.append(el('small','muted','Возраст и гражданство не указаны'));
 return row;
}
function admCrest(c){
 const shell=el('span','adm-crest'),fallback=()=>shell.replaceChildren(crestArtwork(c,true));
 shell.setAttribute('aria-hidden','true');
 const url=data.clubLogos?.[c.id]||c.logo||'';
 if(typeof url==='string'&&url.length<=80000&&/^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+/]+={0,2}$/.test(url)){
  const img=el('img');img.alt='';img.decoding='async';img.loading='lazy';img.onerror=fallback;img.src=url;shell.append(img);
 }else fallback();
 return shell;
}
function personIdentity(c){
 const who=el('div','adm-career-head'),avatar=el('span','adm-avatar adm-monogram',admInitials(c.name||c.login)),info=el('div','adm-career-text');
 avatar.setAttribute('aria-hidden','true');info.append(el('strong','',c.name||c.login));
 if(c.login)info.append(el('small','muted','@'+c.login));who.append(avatar,info);return who;
}
function admClubLine(c){
 const team=(data.clubs||[]).find(x=>x.id===c.clubId),row=el('div','adm-member-club');
 if(team)row.append(admCrest(team));row.append(el('span','',c.club||'Без клуба'));return row;
}
// Keep role, XP, balances and permissions from the same existing account row.
// A club's NPC or its owner's uploaded photo must never stand in for a human colleague.
function admMemberCard(c){
 const item=accent(el('article','adm-career-card adm-directory-card'),({coach:'coaches',manager:'managers',president:'presidents'})[c.role]||'careers');
 const btnOpen=el('button','adm-person-open'),head=el('div','adm-identity-top'),side=ico('arrow');side.classList.add('adm-profile-arrow');
 btnOpen.type='button';btnOpen.setAttribute('aria-label','Открыть профиль: '+(c.name||c.login));btnOpen.onclick=()=>personProfile(c);
 const role=el('span','adm-role-tag',careerRoles[c.role]||'Без клуба');head.append(role,side);btnOpen.append(head,personIdentity(c),admBio(c,true));
 const lvl=c.role==='president'?c.presidentLevel:c.level;
 const meta=el('div','adm-member-meta');meta.append(admClubLine(c));if(Number.isFinite(lvl))meta.append(el('span','adm-level-chip','Ур. '+lvl));
 item.append(btnOpen,meta,personWallet(c));
 if(c.role==='president')item.append(btn('Президент · Ур. '+c.presidentLevel+' · Изменить',()=>presidentSettings(c)));
 if(tab==='careers'&&c.clubId){const controls=el('div','adm-actions');controls.append(btn('+ Пополнить баланс',()=>careerMoney(c)),debitButton(c,true));item.append(controls);}
 return item;
}
function admTeamCard(c){
 const item=el('article','adm-club-row adm-team-card'),head=el('div','adm-club-identity'),info=el('div','adm-club-info');
 const division=c.customLeagueOnly?'Команда лиги '+((data.extraTournaments||[]).find(t=>t.id===c.customLeagueId)?.name||''):data.divisions[c.level];
 info.append(el('small','adm-role-tag',division||'Клуб'),el('strong','',c.name));
 head.append(admCrest(c),info);
 const state=el('span','adm-state '+(c.managed?'is-active':'is-muted'),c.managed?'Под управлением':'Команда ИИ');
 const wallet=el('div','adm-wallet-card');wallet.append(el('small','muted','Баланс клуба'),el('strong','adm-money',adminNumber(c.balance)+' KC'));
 const actions=el('div','adm-actions');actions.append(btn('Название',()=>clubEdit(c),true),btn('+ KC',()=>money(c)),debitButton(c),btn('Эмблема',()=>crest(c),true),btn('Выдать',()=>grant(c),true));
 item.append(head,state,wallet,actions);return item;
}
const giftKinds={logo:['Эмблема','shield'],rename:['Название клуба','pen'],avatar:['Аватар','user'],initials:['Инициалы','pen'],kit:['Форма','shirt'],player:['Футболист','futbol'],bundle:['Набор','gift']};
function admAllowedGifts(person=true){
 const shop=new Map(data.shop.map(x=>[x.id,x]));
 const eligible=person?(data.giftItems||[]):data.shop;
 const items=[];
 for(const gift of eligible){
  const p=shop.get(gift.id);
  if(p){
   const canon=adminSingleStaff[p.type];
   if(canon&&(p.id!==canon[0]||p.tier!==canon[1]))continue;
   if(p.active===false||p.stock===0)continue;
   const [label,icon]=giftKinds[p.type]||(adminStaffRoles[p.type]?['Персонал','users']:['Товар','bag']);
   items.push({id:p.id,name:adminStaffRoles[p.type]||p.name,kind:label,icon,detail:p.description,price:p.price});continue;
  }
  if(!person)continue;
  // These are supported administrative gifts outside the store array. Never invent gift IDs.
  const kind=gift.id.startsWith('training:')?'Тренировка':gift.id.startsWith('medic:')?'Персонал':'Подарок';
  items.push({id:gift.id,name:gift.name,kind,icon:kind==='Персонал'?'user':kind==='Тренировка'?'futbol':'gift'});
 }
 return items;
}
function admGiftPicker(f,mode,person=true){
 const player=mode==='player',items=player?(data.giftPlayers||[]):admAllowedGifts(person);
 const fieldset=el('fieldset','adm-gift-picker'),legend=el('legend','',player?'Выбор футболиста':'Выбор товара'),search=adminSearch('',player?'Найти по имени, позиции или стране':'Найти по названию или типу');
 const count=el('small','adm-picker-count'),grid=el('div','adm-picker-grid'),more=btn('Показать ещё',()=>{limit+=12;draw(false);},true),summary=el('p','adm-picked-summary');
 let selected=null,limit=12;
 count.setAttribute('role','status');summary.setAttribute('aria-live','polite');fieldset.append(legend,search,count,grid,more,summary);f.append(fieldset);
 function update(){const b=form.querySelector('button[type=submit]');if(b)b.disabled=!selected;summary.textContent=selected?'Выбрано: '+selected.name:'Ничего не выбрано';}
 function draw(reset=true){
  if(reset){limit=12;selected=null;}
  const rows=items.filter(p=>adminMatches([p.name,p.kind,p.position,p.countryName,p.country,/^[A-Z]{2}$/.test(p.country||'')?admRegions?.of(p.country):null].filter(Boolean).join(' '),search.value));
  grid.replaceChildren();
  for(const p of rows.slice(0,limit)){
   const tile=el('label','adm-choice'),radio=el('input'),body=el('span','adm-choice-copy'),top=el('span','adm-choice-tag',player?p.position:p.kind);
   radio.type='radio';radio.name=mode;radio.value=p.id;radio.required=true;radio.checked=selected?.id===p.id;
   radio.addEventListener('change',()=>{selected=p;update();});body.append(top,el('strong','',p.name));
   if(player){const bio=admBio(p);if(bio.childNodes.length)body.append(bio);if(Number.isFinite(p.rating))body.append(el('small','adm-choice-stat','Рейтинг '+p.rating));}
   else{if(p.detail)body.append(el('small','adm-choice-detail',p.detail));if(Number.isFinite(p.price))body.append(el('small','adm-choice-stat','В магазине: '+adminNumber(p.price)+' KC'));}
   tile.append(radio,player?el('span','adm-gift-monogram',admInitials(p.name)):ico(p.icon),body);grid.append(tile);
  }
  count.textContent='Доступно: '+rows.length;more.hidden=rows.length<=limit;if(!rows.length)adminEmpty(grid,search.value?'Совпадений нет':'Нет доступных вариантов');
  update();
 }
 search.oninput=()=>draw();draw();
}
function personWallet(c){const wallet=el('div','adm-wallet-card');wallet.append(el('small','muted','Личный кошелёк'),el('strong','adm-money',adminNumber(c.personalKC??0)+' KC'));return wallet;}
function personAction(c,op){
 const request=crypto.randomUUID(),payload={op,request,account:c.id,club:c.clubId,role:c.role};
 const title={'person-money':'Отправить деньги','person-item':'Подарить товар','person-player':'Подарить футболиста','person-fire':'Уволить'}[op];
 modal(title+' · '+(c.name||c.login),f=>{
  f.append(personIdentity(c));
  if(op==='person-money'){const amount=field(f,'Сумма в KC','amount',500,'number');amount.min=1;amount.max=10000000;amount.step=1;amount.required=true;}
  if(op==='person-item')admGiftPicker(f,'product');
  if(op==='person-player')admGiftPicker(f,'player');
  if(op==='person-fire'){
   f.append(el('p','adm-balance-note',c.club+' · '+careerRoles[c.role]));
   f.append(el('p','muted',c.role==='president'?'Клуб продолжит играть. Договоры сотрудников клуба завершатся.':'Трудовой договор будет расторгнут. Аккаунт, опыт и личный баланс сохранятся.'));
   const label=el('label','adm-debit-confirm'),confirm=el('input');confirm.type='checkbox';confirm.name='confirm';confirm.required=true;
   label.append(confirm,document.createTextNode('Подтверждаю увольнение'));f.append(label);
  }
 },v=>change({...payload,...(op==='person-money'?{amount:Number(v.get('amount'))}:op==='person-item'?{product:v.get('product')}:op==='person-player'?{player:v.get('player')}:{confirm:v.has('confirm')})}));
 const submit=form.querySelector('button[type=submit]');submit.textContent=title;if(op==='person-fire')submit.classList.add('adm-debit-button');
}
const personSkillLabels={
 coach:{tactics:'Тактика',preparation:'Подготовка',motivation:'Мотивация',youth:'Работа с молодёжью',discipline:'Дисциплина',analysis:'Анализ'},
 manager:{negotiation:'Переговоры',transfers:'Трансферы',budget:'Бюджет',scouting:'Скаутинг',personnel:'Персонал',reputation:'Репутация'}
};
function presidentSettings(c){
 const request=crypto.randomUUID(),before=c.skillAttributes.president;
 const names={infrastructure:'Инфраструктура',finance:'Финансы',strategy:'Стратегия',leadership:'Руководство',commercial:'Коммерция',reputation:'Репутация'};
 modal('Президент · '+c.club,f=>{
  const grid=el('div','adm-pres-fields'),note=el('p','adm-balance-note');
  f.append(personIdentity(c),grid,note);
  function number(title,key,value,min,max){const input=field(grid,title,key,value,'number');input.min=min;input.max=max;input.step=1;return input;}
  const level=number('Уровень','level',c.presidentLevel,1,100001),progress=number('XP внутри уровня','progress',c.presidentXP%100,0,99);
  const fields=Object.keys(names).map(k=>number(names[k],k,before[k],0,100));
  const preview=()=>{
   const xp=(Number(level.value)-1)*100+Number(progress.value),available=c.availableXP+xp-c.presidentXP-fields.reduce((sum,b)=>sum+Number(b.value)-before[b.name],0);
   note.textContent='Президент · '+xp+' XP · свободно '+available+' XP · доход объектов +'+Math.min(50,(level.value-1)*2)+'%';
   level.setCustomValidity(available<0?'Недостаточно опыта':xp>10000000?'Превышен лимит опыта':'');
  };
  grid.oninput=preview;preview();
  field(f,'Причина изменения','reason','','textarea').maxLength=400;
 },v=>change({op:'person-xp',request,account:c.id,club:c.clubId,expectedCoachXP:c.coachXP,expectedManagerXP:c.managerXP,reason:v.get('reason'),presidentSettings:{level:Number(v.get('level')),progress:Number(v.get('progress')),expectedXP:c.presidentXP,expectedTotal:c.totalXP,before,skills:Object.fromEntries(Object.keys(names).map(k=>[k,Number(v.get(k))]))}}));
}
function personXP(c){
 const request=crypto.randomUUID();
 modal('Опыт и характеристики · '+(c.name||c.login),f=>{
  f.append(personIdentity(c),el('p','adm-balance-note','Тренер '+adminNumber(c.coachXP)+' XP · менеджер '+adminNumber(c.managerXP)+' XP · свободно '+adminNumber(c.availableXP)+' XP'));
  const role=field(f,'Специализация','specialty',c.role==='manager'||c.role==='president'?'manager':'coach','select',[['coach','Тренер'],['manager','Менеджер']]);
  const grant=field(f,'Начислить XP','grant',0,'number');grant.min=0;grant.max=10000000;grant.step=1;
  const row=el('div','adm-xp-fields'),skill=field(row,'Характеристика','skill','','select',[['','Только начислить XP']]);
  skill.required=false;
  const boost=field(row,'Улучшить на','upgrade',0,'number');boost.min=0;boost.step=1;
  const note=el('p','adm-debit-preview');note.setAttribute('aria-live','polite');
  const limits=()=>{
   const value=c.skillAttributes?.[role.value]?.[skill.value]??0,available=(c.availableXP||0)+Math.max(0,Number(grant.value)||0);
   boost.disabled=!skill.value;boost.max=Math.min(100-value,available);
   if(boost.disabled)boost.value='0';
   note.textContent='Свободно после сохранения '+adminNumber(available-(Number(boost.value)||0))+' XP';
  };
  const skills=()=>{
   skill.replaceChildren();
   for(const [key,label] of [['','Только начислить XP'],...Object.entries(personSkillLabels[role.value])]){
    const option=el('option','',key?label+' · '+(c.skillAttributes?.[role.value]?.[key]??0)+' / 100':label);option.value=key;skill.append(option);
   }
   limits();
  };
  role.onchange=skills;skill.onchange=limits;grant.oninput=limits;boost.oninput=limits;skills();
  f.append(row,note);
  const reason=field(f,'Причина изменения','reason','','textarea');reason.maxLength=400;
 },v=>{
  const specialty=v.get('specialty'),skill=v.get('skill'),grant=Number(v.get('grant')),upgrade=Number(v.get('upgrade')??0);
  if(!grant&&!upgrade)throw Error('Укажи начисляемый опыт или улучшение.');
  return change({op:'person-xp',account:c.id,request,specialty,grant,upgrade,skill,expectedSkill:c.skillAttributes?.[specialty]?.[skill],expectedCoachXP:c.coachXP,expectedManagerXP:c.managerXP,reason:String(v.get('reason')||'').trim()});
 });
}
function personProfile(c){
 modal(c.name||c.login,f=>{
  f.append(personIdentity(c),admBio(c,true),el('span','adm-state is-active',careerRoles[c.role]),el('p','muted',c.club+' · Уровень '+(c.role==='president'?c.presidentLevel:c.level)),personWallet(c));
  const actions=el('div','adm-person-actions');
  actions.append(btn('Отправить деньги',()=>personAction(c,'person-money')),btn('Опыт и характеристики',()=>personXP(c),true));
  if(c.role==='president')actions.prepend(btn('Настройки президента',()=>presidentSettings(c)));
  if(c.clubId)actions.append(btn('Подарить товар',()=>personAction(c,'person-item'),true),btn('Подарить футболиста',()=>personAction(c,'person-player'),true),btn('Уволить',()=>personAction(c,'person-fire'),true));
  f.append(actions);
 },()=>dialog.close());
 form.querySelector('button[type=submit]').hidden=true;
 form.querySelector('.adm-modal-actions button').textContent='Закрыть';
}
function careerMoney(c){modal('Пополнение · '+c.club,f=>{f.append(el('p','adm-balance-note','Баланс: '+c.balance.toLocaleString('ru-RU')+' KC · ожидает '+c.pending.toLocaleString('ru-RU')+' KC'));const n=field(f,'Начислить KC','amount',1000,'number');n.min='1';n.max='10000000';n.inputMode='numeric';const quick=el('div','adm-quick');for(const v of [100,500,1000,5000,10000])quick.append(btn('+'+v.toLocaleString('ru-RU'),()=>n.value=String(v),true));f.append(quick);},v=>change({op:'career-money',account:c.id,amount:Number(v.get('amount'))}));}
function removeMoney(c,career=false){const balance=c.balance,name=career?c.club:c.name;if(!Number.isSafeInteger(balance)||balance<=0)return;modal('Списание KC · '+name,f=>{f.append(el('p','adm-balance-note','Текущий баланс: '+balance.toLocaleString('ru-RU')+' KC'));const n=field(f,'Списать KC','amount',Math.min(1000,balance),'number');n.min='1';n.max=String(balance);n.step='1';n.inputMode='numeric';const quick=el('div','adm-quick');for(const v of [100,500,1000,5000,10000].filter(v=>v<balance))quick.append(btn('−'+v.toLocaleString('ru-RU'),()=>{n.value=String(v);n.dispatchEvent(new Event('input'));},true));quick.append(btn('Весь баланс',()=>{n.value=String(balance);n.dispatchEvent(new Event('input'));},true));f.append(quick);const reason=field(f,'Причина списания','reason','');reason.required=true;reason.maxLength=200;const note=el('p','adm-debit-preview');const update=()=>{const v=Number(n.value);note.textContent=Number.isSafeInteger(v)&&v>0&&v<=balance?'Останется: '+(balance-v).toLocaleString('ru-RU')+' KC':'Укажи сумму от 1 до '+balance.toLocaleString('ru-RU')+' KC';};n.addEventListener('input',update);update();f.append(note);const label=el('label','adm-debit-confirm'),confirm=el('input');confirm.type='checkbox';confirm.required=true;label.append(confirm,document.createTextNode('Подтверждаю списание игровой валюты'));f.append(label);},v=>{const amount=Number(v.get('amount')),reason=String(v.get('reason')||'').trim();if(!Number.isSafeInteger(amount)||amount<1||amount>balance||!reason)throw Error('Проверь сумму и причину списания.');return change({op:career?'career-money-remove':'money-remove',club:career?c.clubId:c.id,...(career?{account:c.id}:{}),amount,reason,expectedBalance:balance});});const submit=form.querySelector('button[type=submit]');if(submit){submit.textContent='Списать KC';submit.classList.add('adm-debit-button');}}
function debitButton(c,career=false){const b=btn(career?'− Списать баланс':'− KC',()=>removeMoney(c,career),true);b.classList.add('adm-debit-button');b.disabled=c.balance<=0;return b;}
function money(c){modal('Пополнение · '+c.name,f=>field(f,'Добавить KC (бесплатно)','amount',1000,'number'),v=>change({op:'money',club:c.id,amount:Number(v.get('amount'))}));}
function grant(c){modal('Бесплатная выдача · '+c.name,f=>admGiftPicker(f,'product',false),v=>change({op:'grant',club:c.id,product:v.get('product')}));}
function crest(c){modal('Эмблема · '+c.name,f=>{field(f,'Вариант','mode','standard','select',[['standard','Стандартная'],['upload','Загрузить свою']]);field(f,'Цвет','color',c.color,'color');field(f,'Изображение','file','','file');},async v=>change({op:'crest',club:c.id,mode:v.get('mode'),color:v.get('color'),...(v.get('mode')==='upload'?{logo:await image(v.get('file'))}:{})}));}
const adminStaffRoles={'club-manager':'Менеджер','coach-main':'Главный тренер','coach-youth':'Тренер U19','coach-keeper':'Тренер вратарей','coach-reserve':'Тренер резерва',psychologist:'Психолог'};
const adminSingleStaff={'club-manager':['club-manager-red','red'],'coach-main':['coach-main-standard','gold'],'coach-keeper':['coach-keeper-standard','green'],'coach-youth':['coach-youth-standard','green'],'coach-reserve':['coach-reserve-standard','gold'],psychologist:['psychologist-standard','gold']};
function adminStaffGrade(tier){return ({red:'RED',silver:'GREEN',green:'GREEN',gold:'GOLD',platinum:'PLATINUM'})[tier]||'';}
function product(p=null){modal(p?'Редактировать товар':'Новый товар',f=>{const type=field(f,'Тип','type',p?.type||'logo','select',[['logo','Смена эмблемы'],['rename','Название клуба'],['avatar','Аватар менеджера'],['initials','Инициалы менеджера'],['kit','Комплект формы'],['player','Футболист'],['bundle','Набор: форма + эмблемы'],...Object.entries(adminStaffRoles).filter(([key])=>!adminSingleStaff[key]||p?.type===key)]);if(p)type.disabled=true;const name=field(f,'Название','name',adminStaffRoles[p?.type]||p?.name||'');field(f,'Описание','description',p?.description||'','textarea');field(f,'Цена KC','price',p?.price??100,'number');const stock=field(f,'Остаток (пусто — без лимита)','stock',p?.stock??'','number');stock.required=false;field(f,'Доступность','active',p?.active===false?'no':'yes','select',[['yes','В продаже'],['no','Скрыт']]);const details=el('div','adm-product-extra');f.append(details);const draw=()=>{details.replaceChildren();name.readOnly=!!adminStaffRoles[type.value];if(name.readOnly)name.value=adminStaffRoles[type.value];else if(!p)name.value='';if(['kit','bundle'].includes(type.value))field(details,'Цвет формы','color',p?.color||'#b6f66c','color');if(adminStaffRoles[type.value]&&!adminSingleStaff[type.value]){const tiers=['coach-youth','coach-keeper'].includes(type.value)?['red','green']:['coach-reserve','psychologist'].includes(type.value)?['red','gold']:['red','silver','gold','platinum'];field(details,'Уровень','tier',p?.tier||'red','select',tiers.map(t=>[t,adminStaffGrade(t)]));}if(type.value==='bundle')field(details,'Количество смен эмблем','logoCount',p?.logoCount||1,'number');if(type.value==='player'){field(details,'Позиция','position',p?.player?.position||'НАП','select',['ВРТ','ЗАЩ','ПЗ','НАП'].map(x=>[x,x]));field(details,'Возраст','age',p?.player?.age||24,'number');field(details,'Рейтинг','rating',p?.player?.rating||70,'number');field(details,'Потенциал','potential',p?.player?.potential||85,'number');}};type.onchange=draw;draw();},v=>{const raw=Object.fromEntries(v);for(const k of ['price','stock','logoCount','age','rating','potential'])if(k in raw)raw[k]=raw[k]===''?null:Number(raw[k]);raw.type=p?.type||raw.type;if(adminSingleStaff[raw.type])raw.tier=adminSingleStaff[raw.type][1];raw.active=raw.active==='yes';if(p)raw.id=p.id;return change({op:'product',...raw});});}
const icons={dashboard:'grid',careers:'users',coaches:'user',managers:'users',presidents:'user',clubs:'futbol',divisions:'layers',shop:'bag',economy:'wallet',requisites:'list',tournaments:'trophy',leagues:'trophy',audit:'list',security:'shield'};
const adminPaths={futbol:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0z M12 7l4.8 3.5-1.8 5.6H9l-1.8-5.6z M12 7V2 M16.8 10.5l4.7-1.4 M15 16.1l3 4 M9 16.1l-3 4 M7.2 10.5 2.5 9.1',grid:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',users:'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-3.9 M16 3.1a4 4 0 0 1 0 7.8',layers:'M12 2 2 7l10 5 10-5-10-5z M2 12l10 5 10-5 M2 17l10 5 10-5',bag:'M4 7h16l1 14H3L4 7z M8 8V6a4 4 0 0 1 8 0v2',wallet:'M20 8V5H5a2 2 0 0 0 0 4h16v11H5a2 2 0 0 1-2-2V7 M21 12h-5a2 2 0 0 0 0 4h5',list:'M9 6h12 M9 12h12 M9 18h12 M3 6h1 M3 12h1 M3 18h1',shield:'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z M9 12l2 2 4-4',calendar:'M3 5h18v16H3z M16 3v4 M8 3v4 M3 10h18',shirt:'M8 3 3 6l-2 5 5 2 1-3v11h10V10l1 3 5-2-2-5-5-3a4 4 0 0 1-8 0z',user:'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2',edit:'M12 20H4v-8L16 0',pen:'M4 16l12-12 4 4L8 20H4z M14 6l4 4',gift:'M3 8h18v4H3z M5 12v9h14v-9 M12 8v13 M12 8C4 8 5 1 9 3c2 1 3 5 3 5s1-4 3-5c4-2 5 5-3 5',plus:'M12 5v14 M5 12h14',refresh:'M20 7v5h-5 M4 17v-5h5 M5 8a8 8 0 0 1 13-3l2 7 M4 12l2 7a8 8 0 0 0 13-3',logout:'M10 3H4v18h6 M12 12h9 M17 8l4 4-4 4',arrow:'M5 12h14 M13 6l6 6-6 6',key:'M14 7a5 5 0 1 0-7 7l-4 4v3h3l2-2v-2h2l2-2a5 5 0 0 0 2-8z',percent:'M5 19 19 5 M7 9a2 2 0 1 0 0-4 2 2 0 0 0 0 4 M17 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4',chart:'M3 3v18h18 M8 16v-4 M13 16V8 M18 16V5',trophy:'M8 4h8v4a4 4 0 0 1-8 0z M8 6H4v2a4 4 0 0 0 4 4 M16 6h4v2a4 4 0 0 1-4 4 M12 12v5 M8 21h8 M9 17h6'};
function ico(name){const span=el('span','adm-icon');span.setAttribute('aria-hidden','true');if(adminPaths[name]){const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg'),p=document.createElementNS(ns,'path');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('fill','none');svg.setAttribute('stroke','currentColor');svg.setAttribute('stroke-width','1.8');svg.setAttribute('stroke-linecap','round');svg.setAttribute('stroke-linejoin','round');p.setAttribute('d',adminPaths[name]);svg.append(p);span.append(svg);}else{const glyph=el('span','adm-glyph');glyph.style.setProperty('--symbol','url(/assets/icons/'+name+'.svg)');span.append(glyph);}return span;}
function accent(node,key){node.dataset.accent=key;return node;}
function decorateButton(button,key,icon){accent(button,key);button.prepend(ico(icon));return button;}

const economyGroups=[
 ['Основные настройки','economy',[['salaryPerKC','Единиц зарплаты за 1 KC'],['transferPercent','Трансферные цены, %'],['presidentPrice','Статус президента, KC']]],
 ['Медицинский центр','careers',[['surgeon','Врач']]],
 ['Скауты · найм и базовая цена вылета','divisions',[['scoutBasicHire','Скаут · RED · найм'],['scoutBasicFee','Скаут · RED · вылет'],['scoutProHire','Скаут · GREEN · найм'],['scoutProFee','Скаут · GREEN · вылет'],['scoutEliteHire','Скаут · GOLD · найм'],['scoutEliteFee','Скаут · GOLD · вылет']]],
 ['За матч · от ×1 до ×2,2 по дивизионам','tournaments',[['matchWin','Победа · базовая ставка'],['matchDraw','Ничья'],['matchLoss','Поражение'],['khGroupWin','Кубок KH · победа в группе'],['cupParticipation','Кубки · участие в матче']]]
];
async function requisitesPanel(){
 const box=el('section','adm-req-panel'),intro=el('div','adm-req-intro'),copy=el('div');
 copy.append(el('strong','','Реквизиты самозанятого'),el('p','muted small','Видны только администратору. Игроки не получают эти данные.'));
 intro.append(copy);box.append(intro);root.append(box);
 const status=el('p','muted','Загрузка реквизитов…');status.setAttribute('role','status');box.append(status);
 let profile;
 try{profile=(await api('requisites')).profile;}catch(e){if(e.status===401){showLogin();loginError('Сессия завершена. Войдите снова.');return;}status.textContent=e.message;box.append(btn('Повторить',render,true));return;}
 if(!box.isConnected)return;
 const editor=el('form','adm-req-editor'),inputs={},grid=el('div','adm-req-grid');
 editor.autocomplete='off';editor.append(grid);
 for(const [key,label,type,limit] of [['name','Фамилия, имя, отчество','text',150],['inn','ИНН самозанятого','text',12],['phone','Телефон','tel',32],['email','Электронная почта','email',200],['address','Адрес исполнителя · необязательно','textarea',300],['postal','Почтовый адрес для обращений','textarea',300]]){
  const input=field(grid,label,key,profile.fields[key]||'',type);
  input.maxLength=limit;input.required=key!=='address';inputs[key]=input;
  if(key==='inn'){input.pattern='[0-9]{12}';input.inputMode='numeric';input.title='12 цифр ИНН самозанятого';}
  if(type==='textarea')input.rows=3;
 }
 const bar=el('div','adm-req-actions'),save=el('button','button','Сохранить изменения');
 save.type='submit';bar.append(save);
 const note=el('p','muted small','Не указывайте данные банковской карты, пароли или секретный ключ ЮKassa.');
 editor.append(note,bar);box.append(editor);
 function sync(){status.textContent=profile.changed?'Последнее изменение · '+new Date(profile.changed*1000).toLocaleString('ru-RU'):'Заполните данные исполнителя';}
 sync();
 editor.onsubmit=async e=>{
  e.preventDefault();if(busy)return;
  const fields=Object.fromEntries(Object.entries(inputs).map(([k,input])=>[k,input.value.trim()]));
  busy=true;save.disabled=true;
  try{
   const x=await api('requisites',{op:'save',revision:profile.revision,fields});
   profile=x.profile;sync();for(const [key,input] of Object.entries(inputs))input.value=profile.fields[key]||'';
   message('Реквизиты сохранены в админке.','success');
  }catch(e){if(e.status===401){showLogin();loginError('Сессия завершена. Войдите снова.');return;}status.textContent=e.message;message(e.message,'error');}
  finally{save.disabled=false;busy=false;}
 };
}
let ecoTab='packs',ecoUnsaved=false;
const ecoTabs=[['packs','Пакеты KC','wallet'],['club','Клуб и тренировки','shirt'],['scouts','Скауты','compass'],['prizes','Призовые','trophy'],['payments','Платежи','list']];
function ecoLeave(){return !ecoUnsaved||window.confirm('Изменения цен ещё не сохранены. Продолжить и отменить правки?');}
window.addEventListener('beforeunload',event=>{if(ecoUnsaved){event.preventDefault();event.returnValue='';}});
function ecoQuote(tiers,n){
 if(!Number.isSafeInteger(n)||!tiers.length||n<tiers[0].kc||n>tiers[tiers.length-1].kc)return null;
 const i=tiers.findIndex(p=>n<=p.kc),b=tiers[i];if(b.kc===n)return b.rub;
 const a=tiers[i-1];return a.rub+Math.ceil((n-a.kc)*(b.rub-a.rub)/(b.kc-a.kc));
}
function ecoBtn(label,cls,fn){const b=el('button',cls,label);b.type='button';b.onclick=fn;return b;}
function ecoCard(parent,title,icon,desc=''){
 const section=el('section','eco-card'),header=el('div','eco-card-head'),copy=el('div');
 copy.append(el('h3','',title));if(desc)copy.append(el('p','',desc));
 header.append(ico(icon),copy);section.append(header);parent.append(section);return section;
}
function ecoRow(parent,cls,cols){const r=el('div',cls);for(const label of cols)r.append(typeof label==='string'?el('span','',label):label);parent.append(r);return r;}
function economyPanel(){
 const e=data.economy,pay=data.payment||{},orders=pay.orders||[];
 const f=el('form','adm-economy-form eco-form'),nav=el('div','eco-nav'),panels={},tabs={},nums={},fields=[],paints=[];
 const status=el('div','eco-message'),footer=el('div','eco-actions'),notice=el('span','eco-notice'),summary=el('div','eco-diff');
 const changes=ecoBtn('','eco-changes',()=>{summary.hidden=!summary.hidden;changes.setAttribute('aria-expanded',String(!summary.hidden));changes.textContent='Правки · '+summary.childElementCount+(summary.hidden?'  ▾':'  ▴');});
 const undo=ecoBtn('Отменить правки','eco-undo',()=>{for(const x of fields)x.input.value=x.start;summary.hidden=true;paint();});
 const save=el('button','button eco-save','Сохранить изменения');save.type='submit';save.prepend(ico('shield'));
 const metrics=$('adm-metrics');metrics.replaceChildren();ecoUnsaved=false;
 const payMode=pay.enabled?(pay.mode==='test'?'Тестовый режим':'Подключена'):'Отключена';
 const reviewCount=orders.filter(o=>o.status==='paid_review').length;
 for(const [name,value,icon,cls,filter] of [
  ['ЮKassa',payMode,'shield',pay.enabled&&pay.mode==='live'?'good':'warn',''],
  ['Зачислено за всё время',pay.error?'—':adminNumber(pay.totalRub)+' ₽','wallet','gold','credited'],
  ['Требуют проверки',pay.error?'—':String(reviewCount),'list',reviewCount?'warn':'blue','paid_review']
 ]){
  const b=ecoBtn('','eco-metric '+cls,()=>{show('payments');filterOrders(filter);});
  if(filter==='paid_review')b.title='Среди последних 50 заказов';const copy=el('span');copy.append(el('small','',name),el('strong','',value));b.append(ico(icon),copy,ico('arrow'));metrics.append(b);
 }
 nav.setAttribute('role','tablist');nav.setAttribute('aria-label','Разделы экономики');
 f.noValidate=true;root.append(nav,f);status.setAttribute('role','alert');summary.hidden=true;summary.id='eco-diff';changes.setAttribute('aria-controls',summary.id);changes.setAttribute('aria-expanded','false');
 for(const [id,title,icon] of ecoTabs){
  const tabButton=ecoBtn(title,'eco-tab',()=>show(id));tabButton.id='eco-tab-'+id;tabButton.dataset.eco=id;
  tabButton.prepend(ico(icon));tabButton.append(el('span','eco-badge'));tabButton.setAttribute('role','tab');tabButton.setAttribute('aria-controls','eco-page-'+id);
  const panel=el('section','eco-page eco-'+id);panel.id='eco-page-'+id;panel.setAttribute('role','tabpanel');panel.setAttribute('aria-labelledby',tabButton.id);
  tabs[id]=tabButton;panels[id]=panel;nav.append(tabButton);f.append(panel);
 }
 nav.onkeydown=ev=>{
  const k=ev.key;if(!['ArrowLeft','ArrowRight','Home','End'].includes(k))return;ev.preventDefault();
  const ids=Object.keys(tabs),i=ids.indexOf(ecoTab);show(k==='Home'?ids[0]:k==='End'?ids.at(-1):ids[(i+(k==='ArrowLeft'?-1:1)+ids.length)%ids.length]);tabs[ecoTab].focus();
 };
 function show(id){
  if(ecoTab!==id)message('');ecoTab=id;for(const [key,b] of Object.entries(tabs)){const active=key===id;b.setAttribute('aria-selected',String(active));b.tabIndex=active?0:-1;panels[key].hidden=!active;}
  footer.hidden=id==='payments'&&!ecoUnsaved;if(nav.getBoundingClientRect().top<0)nav.scrollIntoView({block:'start',behavior:'instant'});
 }
 function number(section,key,label,start,unit='KC',min=0,max=100000){
  const box=el('span','eco-number'),input=el('input');input.type='number';input.inputMode='numeric';input.step='1';input.required=true;
  input.min=min;input.max=max;input.name=key;input.value=start;input.setAttribute('aria-label',label+(unit?', '+unit:''));input.autocomplete='off';
  box.append(input);if(unit)box.append(el('small','',unit));nums[key]=input;
  fields.push({section,key,label,start:Number(start),input,box,unit});return box;
 }
 const val=k=>nums[k].valueAsNumber;
 const groups=Object.fromEntries(economyGroups.flatMap(([, ,pairs])=>pairs));
 function line(parent,section,key,label=groups[key],unit='KC',min=0,max=100000,start=e[key],detail=label){
  const r=el('label','eco-line');r.append(el('span','',label),number(section,key,detail,start,unit,min,max));parent.append(r);
 }
 const ladder=ecoCard(panels.packs,'Тарифы пополнения','layers','Выбери пакет для расчёта или измени цену в таблице.');
 const preview=ecoCard(panels.packs,'Расчёт покупки','chart','Сколько заплатит игрок');
 const tiers=e.packages,packRows=[],packNames=['Старт','Клуб','Профи','Элита','Арена','Чемпион','Легенда'];
 const ratesGrid=el('div','eco-rates');ladder.append(ratesGrid);
 ecoRow(ratesGrid,'eco-pack-row eco-cols',['Пакет','Монеты','Цена','За 1 000 KC']);
 let picked=0;
 const quoteInput=el('input'),slider=el('input','eco-slider'),quoteValue=el('strong','eco-total'),saving=el('span','eco-saving'),unitCost=el('span','eco-unit-cost');
 const lower=el('span'),upper=el('span'),chart=el('div','eco-bars');
 for(const [i,p] of tiers.entries()){
  const name=packNames[i]||'Пакет '+(i+1),pick=ecoBtn(name,'eco-pick',()=>selectPack(i));
  pick.title='Рассчитать покупку · '+name;pick.prepend(el('span','eco-index',String(i+1).padStart(2,'0')));
  const amount=number('packs','kc'+i,name+' · количество',p.kc,'KC',1);
  if(i===tiers.length-1){nums['kc'+i].readOnly=true;amount.title='Лимит разовой покупки';amount.classList.add('locked');}
  const price=number('packs','rub'+i,name+' · цена',p.rub,'₽',10),cost=el('span','eco-pack-rate');
  const row=ecoRow(ratesGrid,'eco-pack-row',[pick,amount,price,cost]);
  row.addEventListener('focusin',ev=>{if(ev.target.tagName==='INPUT')selectPack(i);});
  const bar=ecoBtn('','eco-bar',()=>selectPack(i));bar.append(el('span'),el('small','',i+1));chart.append(bar);
  packRows.push({pick,row,cost,bar});
 }
 ladder.append(el('p','eco-help','Между пакетами цена растёт плавно и округляется вверх до целого рубля. Лимит покупки — 100 000 KC.'));
 const ticket=el('div','eco-ticket'),coin=el('img');coin.src='/assets/khaib-coin-2026.webp';coin.alt='';
 const amountBox=el('label','eco-quote-entry');quoteInput.type='number';quoteInput.inputMode='numeric';quoteInput.setAttribute('aria-label','Пробная сумма в KC');quoteInput.step=1;quoteInput.value=tiers[0].kc;amountBox.append(quoteInput,el('span','','KC'));
 slider.type='range';slider.step=1;slider.setAttribute('aria-label','Выбор суммы для расчёта');
 const receipt=el('div','eco-receipt');receipt.setAttribute('aria-live','polite');receipt.append(el('small','','К оплате'),quoteValue,saving);
 ticket.append(coin,receipt);preview.append(ticket,amountBox,slider);ecoRow(preview,'eco-bounds',[lower,upper]);
 const graph=el('div','eco-graph');ecoRow(graph,'eco-graph-label',['Цена за 1 000 KC',unitCost]);graph.append(chart);preview.append(graph);
 const readTiers=()=>tiers.map((p,i)=>({kc:val('kc'+i),rub:val('rub'+i)}));
 function selectPack(i){picked=i;quoteInput.value=val('kc'+i);paintQuote();}
 function paintQuote(){
  const prices=readTiers(),ok=prices.every((p,i)=>Number.isInteger(p.kc)&&p.kc>=1&&p.kc<=100000&&Number.isInteger(p.rub)&&p.rub>=10&&p.rub<=100000&&(!i||(p.kc>prices[i-1].kc&&p.rub>prices[i-1].rub)));
  const min=ok?prices[0].kc:1,max=100000;slider.min=quoteInput.min=min;slider.max=quoteInput.max=max;
  if(picked>=0&&ok)quoteInput.value=prices[picked].kc;
  const n=quoteInput.valueAsNumber,price=ok?ecoQuote(prices,n):null;
  lower.textContent=ok?adminNumber(min)+' KC':'—';upper.textContent='100 000 KC';slider.disabled=!ok;
  slider.value=Number.isFinite(n)?n:min;slider.style.setProperty('--pos',(Number(slider.value)-min)/(max-min)*100+'%');
  quoteValue.textContent=price===null?'—':adminNumber(price)+' ₽';
  quoteInput.setAttribute('aria-invalid',String(ok&&price===null));
  const delta=price===null?0:Math.floor(100*(1-price*min/(prices[0].rub*n))+1e-8);
  saving.textContent=!ok?'Проверь тарифы в таблице':price===null?'Введи целое число в пределах шкалы':delta>0?'Выгода '+delta+'% к первому пакету':n===min?'Стартовый тариф':'По текущим тарифам';
  const unit=(rub,kc)=>(rub*1000/kc).toLocaleString('ru-RU',{maximumFractionDigits:2})+' ₽';
  unitCost.textContent=price===null?'—':unit(price,n);
  const peak=Math.max(...prices.map(p=>p.rub/p.kc));
  packRows.forEach(({pick,row,cost,bar},i)=>{
   const p=prices[i],active=ok&&p.kc===n;row.classList.toggle('selected',active);pick.setAttribute('aria-pressed',String(active));
   cost.textContent=ok?unit(p.rub,p.kc):'—';
   bar.disabled=!ok;bar.title=packNames[i]+' · '+cost.textContent+' за 1 000 KC';bar.setAttribute('aria-label',bar.title);bar.setAttribute('aria-pressed',String(active));
   bar.firstChild.style.height=ok?Math.max(3,100*p.rub/p.kc/peak)+'%':'3%';
  });
 }
 slider.oninput=()=>{picked=-1;quoteInput.value=slider.value;paintQuote();};
 quoteInput.oninput=()=>{picked=-1;paintQuote();};
 quoteInput.onkeydown=ev=>{if(ev.key==='Enter'){ev.preventDefault();paintQuote();}};
 paints.push(paintQuote);



 const basic=ecoCard(panels.club,'Клуб и трансферы','percent','Курс личных средств, статус и трансферный рынок.');
 line(basic,'club','salaryPerKC','Личные средства за 1 KC','ед.',1,1000);
 line(basic,'club','transferPercent','Трансферные цены','%',10,200);
 line(basic,'club','presidentPrice','Статус президента','KC',1);
 const med=ecoCard(panels.club,'Медцентр','heart','Стоимость найма каждого специалиста.');
 for(const [key] of economyGroups[1][2])line(med,'club',key,groups[key],'KC',1);
 const courses=ecoCard(panels.club,'Тренировки','dumbbell','Стоимость одного занятия.');
 const courseLabels={'player-attack':'Атака','player-defense':'Защита','player-passing':'Пас','player-dribbling':'Дриблинг','player-pace':'Скорость','player-stamina':'Выносливость','player-keeping':'Вратарские навыки','team-session':'Командная тренировка'};
 for(const [id,label] of Object.entries(courseLabels))line(courses,'club','course-'+id,label,'KC',1,100000,data.trainingCatalog[id].price);
 const scout=ecoCard(panels.scouts,'Найм и вылеты','compass','Стоимость скаута и базовая цена одной поездки.');
 ecoRow(scout,'eco-scout-row eco-cols',['Уровень','Найм','Вылет']);
 const scouts=[['Basic','Региональный'],['Pro','Профессиональный'],['Elite','Элитный']];
 for(const [k,name] of scouts)ecoRow(scout,'eco-scout-row',[name,number('scouts','scout'+k+'Hire',name+' · найм',e['scout'+k+'Hire']),number('scouts','scout'+k+'Fee',name+' · вылет',e['scout'+k+'Fee'])]);
 if(e.scoutRegionRates){
  const rates=ecoCard(panels.scouts,'Тарифы по регионам','globe','100% соответствует базовой цене вылета.');
  const places={Europe:'Европа',Asia:'Азия',Africa:'Африка',NorthAmerica:'Северная Америка',SouthAmerica:'Южная Америка',Oceania:'Океания'};
  const choices=Object.entries(e.scoutRegionRates);
  for(const [region,percent] of choices)line(rates,'scouts','scoutRegion-'+region,places[region]||region,'%',1,500,percent);
  const estimate=ecoCard(panels.scouts,'Расчёт вылета','plane','До поправки на конкретную страну.');
  const region=adminSelect(choices.map(([id])=>[id,places[id]||id]),choices[0][0],'Регион для расчёта');estimate.append(region);
  const totals=scouts.map(([,name])=>{const out=el('strong');ecoRow(estimate,'eco-line eco-estimate',[name,out]);return out;});
  function estimateTrip(){const rate=val('scoutRegion-'+region.value);scouts.forEach(([key],i)=>{const fee=val('scout'+key+'Fee');totals[i].textContent=Number.isInteger(fee)&&fee>=0&&rate>0&&rate<=500?adminNumber(fee?Math.max(1,Math.round(fee*rate/100)):0)+' KC':'—';});}
  region.onchange=estimateTrip;paints.push(estimateTrip);
 }
 const league=ecoCard(panels.prizes,'Призовые за сезон','trophy','Суммы за итоговые места в чемпионате.');
 ecoRow(league,'eco-league-row eco-cols',['Дивизион','1-е место','2-е место','3-е место']);
 for(const l of Object.keys(data.divisions).map(Number))ecoRow(league,'eco-league-row',[data.divisions[l],...e.leaguePrizes[l].map((v,i)=>number('prizes','league'+l+'-'+i,data.divisions[l]+' · '+(i+1)+' место',v))]);
 ecoRow(league,'eco-league-row',['U19 · база',...e.youthPrizes.map((v,i)=>number('prizes','youth'+i,'U19 · '+(i+1)+' место',v))]);
 const match=ecoCard(panels.prizes,'Премии за матч','futbol','Базовые выплаты в KC.');
 for(const [k,label] of economyGroups[3][2])line(match,'prizes',k,label);
 const levelSelect=adminSelect(Object.keys(data.divisions).map(Number).map(l=>[l,data.divisions[l]]),'1','Дивизион для расчёта');
 const bonus=ecoCard(panels.prizes,'Расчёт по дивизиону','medal','Премии за матч и призовые U19 с коэффициентом лиги.');bonus.append(levelSelect);
 const earned=el('div','eco-earned');bonus.append(earned);
 function calcWin(){
  const mult=[0,2.2,1.8,1.5,1.25,1,.8][Number(levelSelect.value)];
  earned.replaceChildren();ecoRow(earned,'eco-line eco-estimate',['Коэффициент',el('strong','','×'+mult.toLocaleString('ru-RU'))]);
  for(const [key,label] of [['matchWin','Победа'],['matchDraw','Ничья'],['matchLoss','Поражение'],['youth0','U19 · 1-е место'],['youth1','U19 · 2-е место'],['youth2','U19 · 3-е место']]){
   const n=val(key);ecoRow(earned,'eco-line eco-estimate',[label,el('strong','',n>=0?adminNumber(Math.round(n*mult))+' KC':'—')]);
  }
 }
 levelSelect.onchange=calcWin;paints.push(calcWin);
 const cup=ecoCard(panels.prizes,'Кубок KH','trophy','За победу на каждом этапе.');
 for(const [i,label] of ['Предварительный раунд','1/32 финала','1/16 финала','1/8 финала','Четвертьфинал','Полуфинал','Финал'].entries())line(cup,'prizes','cup'+i,label,'KC',0,100000,e.cupPrizes[i],'Кубок KH · '+label);
 const superCup=ecoCard(panels.prizes,'Суперкубок','crown','За победу в решающих матчах.');
 for(const [i,label] of ['Полуфинал','Финал'].entries())line(superCup,'prizes','super'+(i+1),label,'KC',0,100000,e.superPrizes[label],'Суперкубок · '+label);
 const connection=ecoCard(panels.payments,'ЮKassa','shield',payMode+(pay.enabled&&pay.mode==='live'?' · боевой режим':''));
 const keyButton=ecoBtn(pay.enabled?'Заменить ключ ЮKassa':'Подключить ЮKassa','eco-undo',()=>{
  if(ecoUnsaved){status.textContent='Сохрани или отмени правки цен перед заменой ключа.';return;}
  modal('Магазин 1561788 · ЮKassa',f=>{
   f.append(el('p','muted small','Ключ проверяется через ЮKassa и сохраняется только на сервере. Чеки самозанятого оформляются вручную в «Мой налог».'));
   field(f,'Новый секретный ключ магазина','secret','','password').autocomplete='new-password';
   field(f,'Пароль администратора','password','','password').autocomplete='current-password';
  },async values=>{await api('payment-key',{password:values.get('password'),secret:values.get('secret')});form.replaceChildren();dialog.close();await loadAdmin();message('Ключ ЮKassa сохранён.','success');});
  dialog.addEventListener('close',()=>{if(form.querySelector('[name=secret]'))form.replaceChildren();},{once:true});
 });keyButton.prepend(ico('key'));connection.firstChild.append(keyButton);
 if(pay.manualReceipts)connection.append(el('p','eco-help','Оформи чек в «Мой налог» и отправь его на почту покупателя. Адрес доступен в деталях оплаченного заказа.'));
 const journal=ecoCard(panels.payments,'История платежей','list','Последние 50 заказов. Нажми на строку, чтобы увидеть детали.');
 const statuses={credited:'Зачислено',pending:'Ожидает оплаты',creating:'Создаётся',canceled:'Отменён',test_ok:'Тест пройден',paid_review:'На проверке'};
 const search=adminSearch('','Аккаунт, заказ или почта'),filter=adminSelect([['','Все статусы'],...Object.entries(statuses)],'','Фильтр по статусу'),mode=adminSelect([['','Все режимы'],['live','Боевой'],['test','Тестовый']],'','Фильтр по режиму');
 const results=el('div','eco-orders');ecoRow(journal,'eco-tools',[search,filter,mode]);journal.append(results);
 function drawOrders(page=1){
  results.replaceChildren();
  if(pay.error){results.append(el('p','eco-message',pay.error));return;}
  const rows=orders.filter(o=>(!filter.value||filter.value===o.status)&&(!mode.value||mode.value===o.mode)&&adminMatches([o.account_id,o.id,o.receiptEmail].join(' '),search.value));
  if(!rows.length){adminEmpty(results,orders.length?'По выбранным условиям заказов нет.':'Заказов пока нет. Здесь появятся покупки KC.');return;}
  for(const o of rows.slice((page-1)*8,page*8)){
   const row=el('details','eco-order'),line=el('summary'),identity=el('strong','','Аккаунт #'+o.account_id),badge=el('span','eco-state',statuses[o.status]||o.status);
   badge.dataset.state=o.status;identity.append(el('small','',o.created_at+(o.mode==='test'?' · Тест':'')));
   line.append(identity,el('span','',adminNumber(o.kc)+' KC'),el('strong','',adminNumber(o.rub)+' ₽'),badge);
   const detail=el('div','eco-order-detail');detail.append(el('span','','Заказ '+o.id));if(o.receiptEmail)detail.append(el('strong','','Чек НПД · '+o.receiptEmail));
   row.append(line,detail);results.append(row);
  }
  adminListControls(results,rows,drawOrders,page,8);
 }
 function filterOrders(value){filter.value=value;mode.value=value==='credited'?'live':'';search.value='';drawOrders();}
 search.onkeydown=ev=>{if(ev.key==='Enter')ev.preventDefault();};
 search.oninput=filter.onchange=mode.onchange=()=>drawOrders();drawOrders();

 const controls=el('div','eco-buttons');controls.append(undo,save);footer.append(summary,status,notice,changes,controls);f.append(footer);
 function paint(){
  const dirty=[],errors=[],badges={};let first=null;
  for(const entry of fields){
   const {section,input,key,start,label,box}=entry,value=val(key),changed=value!==start;
   let reason=!Number.isInteger(value)||value<Number(input.min)||value>Number(input.max)?'Введи целое число от '+adminNumber(input.min)+' до '+adminNumber(input.max)+'.':'';
   if(!reason&&section==='packs'){
    const i=Number(key.slice(-1));if(i>0&&value<=val(key.slice(0,-1)+(i-1)))reason='Значение должно быть больше, чем в предыдущем пакете.';
   }
   if(changed){dirty.push(entry);badges[section]=(badges[section]||0)+1;}
   if(reason){first=first||entry;errors.push(label+'. '+reason);}
   box.classList.toggle('edited',changed);box.classList.toggle('error',!!reason);input.setAttribute('aria-invalid',String(!!reason));
   if(reason)input.setAttribute('aria-describedby','eco-problem');else input.removeAttribute('aria-describedby');
  }
  ecoUnsaved=!!dirty.length;footer.hidden=ecoTab==='payments'&&!ecoUnsaved;
  for(const [id,b] of Object.entries(tabs))b.lastChild.textContent=badges[id]||'';
  save.disabled=!ecoUnsaved||!!errors.length;undo.hidden=changes.hidden=!ecoUnsaved;notice.hidden=ecoUnsaved;
  notice.textContent='Изменения применятся к новым операциям';changes.textContent='Правки · '+dirty.length+(summary.hidden?'  ▾':'  ▴');
  if(!dirty.length){summary.hidden=true;changes.setAttribute('aria-expanded','false');}
  summary.replaceChildren();
  for(const {section,label,start,input,unit} of dirty){
   const b=ecoBtn(label,'eco-change-row',()=>{summary.hidden=true;changes.setAttribute('aria-expanded','false');show(section);input.focus();paint();});
   b.append(el('span','',adminNumber(start)+' → '+(Number.isFinite(input.valueAsNumber)?adminNumber(input.valueAsNumber):'—')+' '+unit));summary.append(b);
  }
  status.id='eco-problem';status.textContent=errors[0]||'';
  for(const redraw of paints)redraw();
  return first;
 }
 f.addEventListener('input',ev=>{if(ev.target.name&&nums[ev.target.name]){message('');paint();}});
 f.onsubmit=async ev=>{
  ev.preventDefault();if(busy||refreshing)return;
  const bad=paint();if(bad){show(bad.section);bad.input.focus();return;}
  if(!ecoUnsaved||ecoTab==='payments'&&ev.submitter!==save)return;
  const raw={op:'economy',packages:e.packages.map((p,i)=>({kc:val('kc'+i),rub:val('rub'+i)})),cupPrizes:e.cupPrizes.map((_,i)=>val('cup'+i)),superPrizes:Object.fromEntries(['Четвертьфинал','Полуфинал','Финал'].map((label,i)=>[label,i?val('super'+i):e.superPrizes[label]])),youthPrizes:[0,1,2].map(i=>val('youth'+i)),leaguePrizes:Object.fromEntries(Object.keys(data.divisions).map(Number).map(l=>[l,[0,1,2].map(i=>val('league'+l+'-'+i))]))};for(const [, ,fields] of economyGroups)for(const [k] of fields)raw[k]=val(k);if(e.scoutRegionRates)raw.scoutRegionRates=Object.fromEntries(Object.keys(e.scoutRegionRates).map(k=>[k,val('scoutRegion-'+k)]));raw.trainPlayer=e.trainPlayer;raw.trainTeam=e.trainTeam;raw.trainingPrices=Object.fromEntries(Object.keys(courseLabels).map(id=>[id,val('course-'+id)]));
  f.inert=true;save.disabled=true;busy=true;save.lastChild.textContent='Сохранение…';
  try{
   const x=await api('change',raw);data=x.data;lastSync=Date.now();ecoUnsaved=false;render();message('Изменения сохранены на сервере.','success');
  }catch(err){
   status.textContent=err.message;f.inert=false;save.disabled=false;save.lastChild.textContent='Сохранить изменения';
  }finally{busy=false;}
 };
 show(ecoTab);paint();
}



function leagueEditor(existing=null){
 const isEdit=!!existing,other=(data.extraTournaments||[]).filter(t=>t.format==='league'&&t.id!==existing?.id),clubRows=data.clubs.filter(c=>!c.customLeagueOnly&&!c.bankrupt&&!c.bankOwned);
 const selected=new Set();
 modal(isEdit?'Настройка лиги · '+existing.name:'Создать новую лигу',f=>{
  if(isEdit){field(f,'Название лиги','name',existing.name);}
  else{
   field(f,'Название лиги','name');
   const count=field(f,'Количество команд (чётное, 4–20)','limit',8,'number');count.min=4;count.max=20;count.step=2;
   const mode=field(f,'Формирование команд','teamMode','generate','select',[['generate','Сгенерировать новые команды'],['select','Выбрать существующие клубы']]);
   const level=field(f,'Базовая сила сгенерированных команд','teamLevel',Math.max(...Object.keys(data.divisions).map(Number)),'select',Object.entries(data.divisions).map(([v,n])=>[Number(v),n]));
   const nameMode=field(f,'Стиль имён футболистов','nameMode','auto','select',[['auto','Автоматически'],['caucasus','Кавказ'],['russia','Россия'],['world','Мир']]);
   const picker=el('section','adm-league-picker');picker.hidden=true;const pickerHead=el('div','adm-league-picker-head');pickerHead.append(el('strong','','Существующие клубы'),el('small','muted','Выбери до указанного количества. Клубы под управлением игроков получат приглашение.'));const countLabel=el('small','adm-league-picker-count','Выбрано: 0');pickerHead.append(countLabel);picker.append(pickerHead);
   const list=el('div','adm-team-picker');for(const c of clubRows){const row=el('label','adm-team-choice'),box=el('input');box.type='checkbox';box.name='clubs';box.value=c.id;box.onchange=()=>{if(box.checked)selected.add(c.id);else selected.delete(c.id);countLabel.textContent='Выбрано: '+selected.size;};row.append(box,el('span','',c.name+' · '+(data.divisions[c.level]||('Уровень '+c.level))+(c.managed?' · под управлением':'')));list.append(row);}picker.append(list);f.append(picker);
   const updateMode=()=>{const generated=mode.value==='generate';picker.hidden=generated;level.closest('label').hidden=!generated;nameMode.closest('label').hidden=!generated;};mode.onchange=updateMode;updateMode();
  }
  const identity=el('section','adm-league-designer-section adm-league-identity');identity.append(el('h3','','01 · Команды и название'),...Array.from(f.children));f.append(identity);
  const prices=existing?.prizes||[1500,750,0];const fee=field(f,'Вступительный взнос, KC','entryFee',existing?.entryFee??0,'number');fee.min=0;fee.max=100000;
  const participation=field(f,'Награда за участие в матче, KC','participation',existing?.participation??0,'number');participation.min=0;participation.max=100000;
  const win=field(f,'Награда за победу в матче, KC','winReward',existing?.winReward??100,'number');win.min=0;win.max=100000;
  for(let i=0;i<3;i++){const prize=field(f,(i+1)+' место · приз KC','prize'+i,prices[i]??0,'number');prize.min=0;prize.max=100000;}
  const finance=el('section','adm-league-designer-section adm-league-finance');finance.append(el('h3','','03 · Экономика лиги'),...Array.from(f.children).filter(x=>x!==identity));
  const options=[['','Не выбрано'],...other.map(t=>[t.id,t.name+' · '+t.participants.length+'/'+t.limit])];
  const ruleBox=el('section','adm-league-rules');ruleBox.append(el('h3','','02 · Переходы между лигами'),el('p','muted small','При прямом повышении и победе в стыках команда занимает место в целевой лиге, а выбывшая команда переходит обратно.'));
  const promote=field(ruleBox,'Лига для повышения','promoteTo',existing?.promoteTo||'','select',options);promote.required=false;
  const direct=field(ruleBox,'Прямое повышение, мест','promoteCount',existing?.promoteCount??0,'number');direct.min=0;direct.max=10;direct.step=1;
  const playoff=field(ruleBox,'Стыковые места, мест','playoffCount',existing?.playoffCount??0,'number');playoff.min=0;playoff.max=10;playoff.step=1;
  const relegate=field(ruleBox,'Лига для вылета','relegateTo',existing?.relegateTo||'','select',options);relegate.required=false;
  const down=field(ruleBox,'Прямой вылет, мест','relegateCount',existing?.relegateCount??0,'number');down.min=0;down.max=10;down.step=1;
  const preview=el('section','adm-league-visual'),caption=el('div','adm-league-visual-title'),board=el('div','adm-league-position-board'),legend=el('div','adm-league-legend'),warning=el('p','adm-league-preview-warning');
  caption.append(el('strong','','Схема переходов'),el('small','muted','Выбери тип перехода и нажми на место, чтобы изменить границу зоны.'));preview.append(caption,board,legend,warning);
  const countField=f.querySelector('[name="limit"]');
  const currentCount=()=>Math.max(4,Math.min(20,Math.floor(Number(countField?.value||existing?.limit||8))));
  let activeZone='up';
  for(const [key,title,icon] of [['up','Повышение','↑'],['playoff','Стыки','↔'],['down','Вылет','↓']]){
   const control=btn(icon+' '+title,()=>{activeZone=key;paint();},true);control.dataset.zone=key;legend.append(control);
  }
  const paint=()=>{
   const n=currentCount(),up=promote.value?Number(direct.value)||0:0,po=promote.value?Number(playoff.value)||0:0,low=relegate.value?Number(down.value)||0:0;
   board.replaceChildren();
   const upper=other.find(t=>t.id===promote.value),lower=other.find(t=>t.id===relegate.value);
   const upperN=upper?.limit||0;
   for(let rank=1;rank<=n;rank++){
    const kind=rank<=up?'up':rank<=up+po?'playoff':rank>n-low?'down':'stay';
    const target=kind==='up'||kind==='playoff'?upperN-rank+1:kind==='down'?rank-(n-low):null;
    const dest=kind==='down'?lower:upper;
    const tile=btn('',()=>{if(activeZone==='up'&&promote.value){direct.value=Math.min(10,rank);playoff.value=Math.min(Number(playoff.value)||0,Math.max(0,n-rank-low));}else if(activeZone==='playoff'&&promote.value)playoff.value=Math.min(10,Math.max(0,rank-up));else if(activeZone==='down'&&relegate.value)down.value=Math.min(10,n-rank+1);paint();},true);
    tile.className='adm-league-position';tile.dataset.zone=kind;tile.setAttribute('aria-label',rank+' место');tile.append(el('strong','',String(rank).padStart(2,'0')),el('span','',({up:'↑ Повышение',playoff:'↔ Стыки',down:'↓ Вылет',stay:'Остаётся'})[kind]));if(dest&&target!==null)tile.append(el('small','',dest.name+' · '+target+' место'));board.append(tile);
   }
   for(const b of legend.children)b.setAttribute('aria-pressed',String(b.dataset.zone===activeZone));
   warning.textContent=up+po+low>n?'Зоны пересекаются — уменьши число мест.':(!promote.value&&!relegate.value?'Выбери соседние лиги, чтобы настроить переходы.':'Прямые переходы и стыки рассчитаны по выбранным местам.');
  };
  const counterGrid=el('div','adm-league-counter-grid');
  for(const [key,title,input] of [['up','Напрямую вверх',direct],['playoff','Стыковые места',playoff],['down','Напрямую вниз',down]]){
   const box=el('div','adm-league-counter');box.dataset.zone=key;
   const control=el('div','adm-league-counter-controls'),dec=btn('−',()=>{input.value=Math.max(0,Number(input.value)-1);paint();},true),inc=btn('+',()=>{input.value=Math.min(10,Number(input.value)+1);paint();},true);
   dec.setAttribute('aria-label','Уменьшить: '+title);inc.setAttribute('aria-label','Увеличить: '+title);input.setAttribute('aria-label',title);
   const original=input.closest('label');control.append(dec,input,inc);original.remove();box.append(el('strong','',title),control);counterGrid.append(box);
  }
  promote.addEventListener('change',()=>{if(!promote.value){direct.value=0;playoff.value=0;}paint();});
  relegate.addEventListener('change',()=>{if(!relegate.value)down.value=0;paint();});
  for(const input of [countField,promote,direct,playoff,relegate,down])input?.addEventListener('input',paint);
  ruleBox.append(counterGrid,preview);f.append(ruleBox,finance);paint();
 },v=>{
  const payload={op:isEdit?'extra-update':'extra-create',format:'league',name:v.get('name'),entryFee:Number(v.get('entryFee')),participation:Number(v.get('participation')),winReward:Number(v.get('winReward')),prizes:[0,1,2].map(i=>Number(v.get('prize'+i))),promoteTo:v.get('promoteTo')||'',promoteCount:Number(v.get('promoteCount')),playoffCount:Number(v.get('playoffCount')),relegateTo:v.get('relegateTo')||'',relegateCount:Number(v.get('relegateCount'))};
  if(isEdit)payload.id=existing.id;else{payload.limit=Number(v.get('limit'));payload.teamMode=v.get('teamMode');payload.teamLevel=Number(v.get('teamLevel'));payload.nameMode=v.get('nameMode');payload.clubs=v.getAll('clubs');}
  return change(payload);
 });
}
function leagueInvite(t){
 let ids=new Set();modal('Пригласить клубы · '+t.name,f=>{
  f.append(el('p','muted','Клубы ИИ принимают приглашение автоматически. Менеджеры решают сами. После подтверждения всех мест сезон можно запустить.'));
  const list=el('div','adm-team-picker');for(const c of data.clubs.filter(c=>!c.customLeagueOnly&&!c.bankrupt&&!c.bankOwned)){
   const row=el('label','adm-team-choice'),box=el('input');box.type='checkbox';box.disabled=t.participants.includes(c.id)||t.invitations?.[c.id]==='pending';box.onchange=()=>box.checked?ids.add(c.id):ids.delete(c.id);
   row.append(box,el('span','',c.name+' · '+(data.divisions[c.level]||'Уровень '+c.level)+(t.invitations?.[c.id]?' · '+({accepted:'Принято',pending:'Ожидает',declined:'Отказ'})[t.invitations[c.id]]:'')));list.append(row);
  }f.append(list);
 },()=>change({op:'extra-manage',id:t.id,mode:'invite',clubs:[...ids]}));
}
function leagueCareerStartSettings(root,leagues){
 const card=el('section','adm-league-start-settings'),head=el('div','adm-toolbar');head.append(el('div'),btn('Сохранить стартовые лиги',()=>{
  const divisions=[...card.querySelectorAll('input[name="startDivision"]:checked')].map(x=>Number(x.value));
  const selected=[...card.querySelectorAll('input[name="startLeague"]:checked')].map(x=>x.value);
  change({op:'coach-start',divisions,leagues:selected});
 }));head.firstChild.append(el('h3','','Стартовая карьера тренера'),el('p','muted small','Определи, из каких дивизионов и созданных лиг новый тренер получит первое предложение клуба.'));
 card.append(head);const grid=el('div','adm-league-start-grid'),divisions=el('section','adm-league-start-group'),custom=el('section','adm-league-start-group');
 divisions.append(el('strong','','Основные дивизионы'));for(const [level,name] of Object.entries(data.divisions)){const row=el('label','adm-league-start-option'),box=el('input');box.type='checkbox';box.name='startDivision';box.value=level;box.checked=(data.coachStartDivisions||[Math.max(...Object.keys(data.divisions).map(Number))]).includes(Number(level));row.append(box,el('span','',name));divisions.append(row);}
 custom.append(el('strong','','Созданные лиги'));if(!leagues.length)custom.append(el('p','muted small','Сначала создай дополнительную лигу.'));for(const league of leagues){const row=el('label','adm-league-start-option'),box=el('input');box.type='checkbox';box.name='startLeague';box.value=league.id;box.checked=(data.coachStartLeagues||[]).includes(league.id);row.append(box,el('span','',league.name+' · '+league.participants.length+'/'+league.limit));custom.append(row);}
 grid.append(divisions,custom);card.append(grid);root.append(card);
}
function renameLeague(name,target){
 modal('Переименовать лигу',f=>{
  const input=field(f,'Название лиги','name',name);
  input.maxLength=120;
 },v=>change({...target,name:v.get('name')}));
}
function officialLeagueSettings(level,pending=true){
 const saved=data.officialLeagues?.[level]||{teams:level===6?8:16,firstRound:1,lastRound:level===6?14:30,up:level>1?2:0,playoffs:level>1?2:0,down:level<Math.max(...Object.keys(data.divisions).map(Number))?2:0,downPlayoffs:level<Math.max(...Object.keys(data.divisions).map(Number))?2:0,retire:level===6?2:0};
 const rule=pending?{...saved,...(saved.pending||{})}:saved,lower=data.officialLeagues?.[level+1];
 if(pending&&lower?.pending){rule.down=lower.pending.up;rule.downPlayoffs=lower.pending.playoffs;}
 return rule;
}
function officialZone(rank,r){
 if(rank<=r.up)return 'up';
 if(rank<=r.up+r.playoffs)return 'playoff';
 if(rank>r.teams-(r.retire||0))return 'retire';
 if(rank>r.teams-r.down)return 'down';
 if(rank>r.teams-r.down-r.downPlayoffs)return 'playoff';
 return 'stay';
}
function officialLeagueEditor(level){
 const r=officialLeagueSettings(level),name=data.divisions[level],below=data.divisions[level+1],above=data.divisions[level-1];
 const nextSeason=data.season+1;
 modal('Настройка · '+name,f=>{
  const intro=el('section','adm-official-intro'),copy=el('div');copy.append(el('small','eyebrow','СЕЗОН '+nextSeason),el('h3','',name),el('p','muted small','После сохранения настройки будут показаны как план следующего сезона. Текущий состав, матчи и таблица останутся без изменений до завершения сезона.'));intro.append(ico('trophy'),copy);f.append(intro);
  const identity=el('section','adm-league-designer-section adm-official-identity');identity.append(el('h3','','01 · Состав и календарь'));
  const teams=field(identity,'Команд в лиге','teams',r.teams,'number');teams.min=8;teams.max=20;teams.step=2;
  const first=field(identity,'Первый тур общего календаря','firstRound',r.firstRound,'number');first.min=1;first.max=80;
  const last=field(identity,'Последний тур общего календаря','lastRound',r.lastRound,'number');last.min=1;last.max=80;
  const stepper=el('div','adm-official-stepper');
  stepper.append(btn('− 2',()=>{teams.value=Math.max(8,Number(teams.value)-2);teams.dispatchEvent(new Event('input'));},true),el('strong','','Количество команд'),btn('+ 2',()=>{teams.value=Math.min(20,Number(teams.value)+2);teams.dispatchEvent(new Event('input'));},true));identity.append(stepper,el('p','muted small',level===6?'Любительская лига начинается с 8 клубов. Если нужно больше, увеличь число здесь: дополнительные команды будут сгенерированы автоматически к следующему сезону.':'Размер дивизиона и недостающие клубы будут применены к следующему сезону.'));
  const slots=(data.officialCalendarSlots||[]).map(x=>[x.round,x.date+' · тур '+x.round]);
  const startDate=slots.length?field(identity,'Плановая дата начала','startDateSlot',r.firstRound,'select',slots):null;
  const endDate=slots.length?field(identity,'Плановая дата окончания','endDateSlot',r.lastRound,'select',slots):null;
  if(startDate)startDate.required=false;if(endDate)endDate.required=false;
  const timeline=el('div','adm-official-timeline'),timelineTitle=el('strong'),track=el('div','adm-official-track'),calendarNote=el('small','muted');timeline.append(timelineTitle,track,calendarNote);identity.append(timeline);f.append(identity);
  const rewards=el('section','adm-league-designer-section adm-official-rewards');rewards.append(el('h3','','02 · Вознаграждения за матч'));
  const multipliers=[0,2.2,1.8,1.5,1.25,1,.8],base=k=>Math.round((data.economy?.[k]||0)*(multipliers[level]||1));
  for(const [key,title,def] of [['homeWin','Победа дома · KC','matchWin'],['awayWin','Победа в гостях · KC','matchWin'],['draw','Ничья · KC','matchDraw'],['loss','Поражение · KC','matchLoss']]){
   const input=field(rewards,title,key,r[key]??base(def),'number');input.min=0;input.max=100000;
  }
  rewards.append(el('p','muted small','Суммы начисляются клубу за матчи основного чемпионата. Кубки и дополнительные турниры сохраняют собственные правила.'));f.append(rewards);
  const transition=el('section','adm-league-rules adm-official-transitions');transition.append(el('h3','','03 · Переходы между дивизионами'),el('p','muted small',above?'Повышение в «'+above+'». Вылет и стыки нижней зоны связаны с правилами соседней лиги.':'Высший дивизион: повышения нет.'));
  const up=field(transition,'Напрямую вверх','up',r.up,'number'),po=field(transition,'Стыки за повышение','playoffs',r.playoffs,'number');
  const down=field(transition,'Прямой вылет','down',r.down,'number'),dp=field(transition,'Стыки за сохранение места','downPlayoffs',r.downPlayoffs,'number');
  for(const x of [up,po,down,dp]){x.min=0;x.max=4;x.step=1;}
  if(!above){up.disabled=true;po.disabled=true;}if(!below){down.disabled=true;dp.disabled=true;}
  const preview=el('section','adm-league-visual'),caption=el('div','adm-league-visual-title'),board=el('div','adm-league-position-board'),legend=el('div','adm-league-legend'),warning=el('p','adm-league-preview-warning');
  caption.append(el('strong','','Турнирная таблица · схема мест'),el('small','muted','Выбери цвет зоны и нажми на место.'));preview.append(caption,legend,board,warning);transition.append(preview);f.append(transition);
  let zone=above?'up':below?'down':'stay';
  for(const [key,label,enabled] of [['up','↑ Повышение',!!above],['playoff-up','↔ Стыки вверх',!!above],['down','↓ Вылет',!!below],['playoff-down','↔ Стыки вниз',!!below]]){
   const b=btn(label,()=>{zone=key;paint();},true);b.dataset.zone=key;b.disabled=!enabled;legend.append(b);
  }
  if(r.retire)legend.append(el('span','adm-official-retire-label','✕ Последние 2 — замена клубов'));
  const vals=()=>({teams:Math.max(8,Math.min(20,Number(teams.value)||8)),firstRound:Number(first.value)||1,lastRound:Number(last.value)||1,up:Number(up.value)||0,playoffs:Number(po.value)||0,down:Number(down.value)||0,downPlayoffs:Number(dp.value)||0,retire:r.retire||0});
  function paint(){
   const v=vals(),n=v.teams,rounds=2*(n-1),span=v.lastRound-v.firstRound+1,valid=n%2===0&&span>=rounds&&v.lastRound<=80&&v.firstRound>=1&&v.up+v.playoffs+v.down+v.downPlayoffs+v.retire<=n;
   timelineTitle.textContent=rounds+' матчей на клуб · '+(n*(n-1))+' матчей в лиге';
   track.replaceChildren();const horizon=Math.max(30,v.lastRound);const fill=el('i');fill.style.left=100*(v.firstRound-1)/horizon+'%';fill.style.width=Math.max(0,100*span/horizon)+'%';track.append(fill);
   if(startDate)startDate.value=String(v.firstRound);if(endDate)endDate.value=String(v.lastRound);
   const from=data.officialCalendarSlots?.find(x=>x.round===v.firstRound)?.date,to=data.officialCalendarSlots?.find(x=>x.round===v.lastRound)?.date;
   calendarNote.textContent='Старт: '+(from?from+' · ':'')+'тур '+v.firstRound+' · финиш: '+(to?to+' · ':'')+'тур '+v.lastRound+' · '+Math.max(0,span-rounds)+' свободных интервалов. Даты плановые, могут сдвигаться при изменении общего календаря.';
   for(const b of legend.querySelectorAll('button'))b.setAttribute('aria-pressed',String(b.dataset.zone===zone));
   board.replaceChildren();
   const upperTeams=above?officialLeagueSettings(level-1).teams:0,lowerTeams=below?officialLeagueSettings(level+1).teams:0;
   for(let rank=1;rank<=n;rank++){
    const kind=officialZone(rank,v),tile=btn('',()=>{
     if(zone==='up'&&above)up.value=Math.min(4,rank);
     if(zone==='playoff-up'&&above)po.value=Math.min(4,Math.max(0,rank-v.up));
     if(zone==='down'&&below)down.value=Math.min(4,n-rank+1);
     if(zone==='playoff-down'&&below)dp.value=Math.min(4,Math.max(0,n-rank+1-v.down));
     paint();
    },true);tile.className='adm-league-position';tile.dataset.zone=kind;tile.setAttribute('aria-label',rank+' место');
    let desc=kind==='up'?'↑ Повышение':kind==='down'?'↓ Вылет':kind==='retire'?'✕ Исключение':kind==='playoff'?'↔ Стыки':'Остаётся';
    tile.append(el('strong','',String(rank).padStart(2,'0')),el('span','',desc));
    if(kind==='playoff'&&rank<=v.up+v.playoffs&&above)tile.append(el('small','',above+' · '+(upperTeams-rank+1)+' место'));
    if(kind==='playoff'&&rank>n-v.down-v.downPlayoffs&&below)tile.append(el('small','',below+' · '+(n-rank+1)+' место'));
    if(kind==='retire')tile.append(el('small','','Новый клуб в следующем сезоне'));board.append(tile);
   }
   warning.textContent=valid?'Проверка схемы: зоны не пересекаются.':'Проверь чётность числа клубов, диапазон туров и пересечение зон.';
   warning.dataset.valid=String(valid);last.setCustomValidity(span<rounds?'Нужно не менее '+rounds+' туров общего календаря.':'');
  }
  teams.addEventListener('input',()=>{const min=Number(first.value)+2*(Number(teams.value)-1)-1;if(Number(last.value)<min)last.value=Math.min(80,min);paint();});
  first.addEventListener('input',()=>{const min=Number(first.value)+2*(Number(teams.value)-1)-1;if(Number(last.value)<min)last.value=Math.min(80,min);paint();});
  startDate?.addEventListener('change',()=>{first.value=startDate.value;first.dispatchEvent(new Event('input'));});endDate?.addEventListener('change',()=>{last.value=endDate.value;paint();});
  for(const x of [last,up,po,down,dp])x.addEventListener('input',paint);paint();
 },v=>saveOfficialLeague(level,{op:'official-league',level,teams:Number(v.get('teams')),firstRound:Number(v.get('firstRound')),lastRound:Number(v.get('lastRound')),up:Number(v.get('up')||0),playoffs:Number(v.get('playoffs')||0),down:Number(v.get('down')||0),downPlayoffs:Number(v.get('downPlayoffs')||0),homeWin:Number(v.get('homeWin')),awayWin:Number(v.get('awayWin')),draw:Number(v.get('draw')),loss:Number(v.get('loss'))}));
}
function leaguePanel(){
 const leagues=(data.extraTournaments||[]).filter(t=>t.format==='league');
 const head=el('div','adm-toolbar');head.append(el('div'),btn('+ Создать лигу',()=>leagueEditor()));head.firstChild.append(el('h2','','Лиги чемпионата'),el('p','muted','Создавай отдельные лиги на 4–20 команд, настраивай переходы, стыковые матчи и призовые.'));
 root.append(head);
 const pyramid=el('section','adm-league-pyramid');pyramid.append(el('h3','','Пирамида чемпионата'),el('p','muted small','Основные дивизионы · переходы по итогам сезона'));
 const levels=Object.entries(data.divisions).sort((a,b)=>Number(a[0])-Number(b[0]));
 for(const [l,name] of levels){
  const rank=Number(l),active=officialLeagueSettings(rank,false),next=officialLeagueSettings(rank),hasPending=!!active.pending,shown=hasPending?next:active,card=el('article','adm-league-tier'),heading=el('div','adm-official-tier-head');
  heading.append(el('strong','',name),el('small','muted',(hasPending?'План следующего сезона: ':'')+shown.teams+' клубов · '+(2*(shown.teams-1))+' туров'));
  if(hasPending){heading.append(el('small','adm-league-tier-start','СОХРАНЕНО · СЕЗОН '+(data.season+1)));}
  card.append(heading);const slots=el('div','adm-league-tier-slots');slots.style.setProperty('--league-team-count',shown.teams);
  for(let i=1;i<=shown.teams;i++){const cell=el('span','',String(i));cell.dataset.zone=officialZone(i,shown);cell.title=i+' место';slots.append(cell);}card.append(slots);
  if(hasPending)card.append(el('small','muted','Сейчас: '+active.teams+' клубов. После завершения сезона будет: '+next.teams+' клубов · туры '+next.firstRound+'–'+next.lastRound+'.'));
  const actions=el('div','adm-official-tier-actions');actions.append(btn('Настроить лигу',()=>officialLeagueEditor(rank)),btn('Название',()=>renameLeague(name,{op:'division',level:rank}),true));card.append(actions);
  if(rank===levels.length)card.append(el('small','adm-league-tier-start','Стартовая лига · 2 клуба заменяются по итогам сезона'));
  pyramid.append(card);
  if(rank<levels.length){const lower=officialLeagueSettings(rank+1);pyramid.append(el('div','adm-league-tier-link','↑ '+lower.up+' напрямую · ↔ '+lower.playoffs+' стыковых пар · ↓ '+lower.up+' напрямую'));}
 }root.append(pyramid);leagueCareerStartSettings(root,leagues);
 const grid=el('div','adm-products adm-league-grid');if(!leagues.length)adminEmpty(grid,'Лиг пока нет. Создай первую лигу и выбери команды или сгенерируй новые.');
 for(const t of leagues){
  const card=accent(el('article','adm-product adm-league-card'),'leagues'),status=({open:'Регистрация',active:'Сезон идёт',finished:t.cancelled?'Отменена':'Сезон завершён'})[t.status]||t.status;
  card.append(ico('trophy'),el('small','eyebrow','ЛИГА · '+status),el('strong','adm-league-name',t.name),el('p','muted small',t.participants.length+'/'+t.limit+' команд · '+(t.teamMode==='generate'?'сгенерированные клубы':'выбранные клубы')));
  card.append(el('strong','adm-money',t.prizes.map(adminNumber).join(' / ')+' KC'));
  const rules=[];if(t.promoteTo)rules.push('Повышение → '+(leagues.find(x=>x.id===t.promoteTo)?.name||'целевая лига')+': '+t.promoteCount+' напрямую, '+t.playoffCount+' через стыки');if(t.relegateTo)rules.push('Вылет → '+(leagues.find(x=>x.id===t.relegateTo)?.name||'нижняя лига')+': '+t.relegateCount+' мест');if(!rules.length)rules.push('Без автоматических переходов');
  card.append(el('p','adm-league-rules-copy',rules.join(' · ')),el('small','muted','Взнос '+adminNumber(t.entryFee)+' KC · участие '+adminNumber(t.participation)+' KC · победа '+adminNumber(t.winReward)+' KC'));
  if(t.champion)card.append(el('p','adm-league-champion','Победитель: '+(data.clubs.find(c=>c.id===t.champion)?.name||'Команда')));
  if(!t.cancelled)card.append(btn('Переименовать',()=>renameLeague(t.name,{op:'extra-manage',id:t.id,mode:'rename'}),true));
  if(t.status==='open'){
   card.append(btn('Настроить лигу',()=>leagueEditor(t),true));
   if(t.participants.length<t.limit)card.append(btn('Пригласить клубы',()=>leagueInvite(t),true));
   const start=btn('Запустить сезон',()=>modal('Запуск · '+t.name,f=>f.append(el('p','','Подтвердили участие '+t.participants.length+' из '+t.limit+' команд. После запуска состав и правила сезона фиксируются.')),()=>change({op:'extra-manage',id:t.id,mode:'start',clubs:[]})));
   start.disabled=t.participants.length!==t.limit;card.append(start);
   card.append(btn('Отменить регистрацию',()=>modal('Отмена лиги',f=>f.append(el('p','','Закрыть регистрацию и вернуть уплаченные взносы?')),()=>change({op:'extra-manage',id:t.id,mode:'cancel'})),true));
  }else if(t.status==='finished'&&!t.cancelled)card.append(btn('Перезапустить лигу',()=>modal('Новый сезон · '+t.name,f=>f.append(el('p','','Запустить следующий сезон с текущим составом после переходов?')),()=>change({op:'extra-manage',id:t.id,mode:'restart'}))));
  if(t.lastMoves?.length){card.append(el('h4','','Переходы по итогам сезона'));for(const move of t.lastMoves.slice(0,8)){const row=el('div','adm-league-move'),from=leagues.find(x=>x.id===move.from)?.name||move.from,to=leagues.find(x=>x.id===move.to)?.name||move.to;row.append(el('span','',data.clubs.find(c=>c.id===move.club)?.name||move.club),el('small','muted',from+' → '+to+' · '+move.reason));card.append(row);}}
  grid.append(card);
 }
 root.append(grid);
}
function tournamentPanel(){const head=el('div','adm-toolbar');head.append(el('h2','','Дополнительные турниры'),btn('+ Создать кубок',()=>modal('Новый кубок',f=>{field(f,'Название','name');field(f,'Формат','format','cup','select',[['cup','Кубок на вылет']]);field(f,'Количество клубов (чётное, 4–16)','limit',8,'number');field(f,'Вступительный взнос, KC','entryFee',0,'number');field(f,'Награда за участие в матче, KC','participation',0,'number');field(f,'Награда за победу в матче, KC','winReward',100,'number');for(let i=0;i<3;i++)field(f,(i+1)+' место · приз KC','prize'+i,[1500,750,0][i],'number');},v=>change({op:'extra-create',name:v.get('name'),format:v.get('format'),limit:Number(v.get('limit')),entryFee:Number(v.get('entryFee')),participation:Number(v.get('participation')),winReward:Number(v.get('winReward')),prizes:[0,1,2].map(i=>Number(v.get('prize'+i)))}))));root.append(head,el('p','muted','Взнос, награды за матч и призы за итоговые места настраиваются отдельно. Призы — только игровые KC. Дополнительные матчи встроены в единый календарь.'));const grid=el('div','adm-products adm-tournament-grid');for(const t of (data.extraTournaments||[]).filter(x=>x.format==='cup')){const tile=accent(el('article','adm-product adm-tournament-card'),'tournaments');tile.append(ico('trophy'),el('strong','',t.name),el('small','muted',(t.format==='cup'?'Кубок':'Чемпионат')+' · '+t.participants.length+'/'+t.limit+' · '+({open:'Регистрация',active:'Идёт',finished:'Завершён'})[t.status]),el('strong','adm-money',t.prizes.join(' / ')+' KC'),el('small','','Взнос: '+t.entryFee+' KC · участие: '+t.participation+' KC · победа: '+t.winReward+' KC'));if(t.champion)tile.append(el('p','','Победитель: '+data.clubs.find(c=>c.id===t.champion)?.name));if(t.status==='open'){tile.append(el('small','muted','Ожидают ответа: '+Object.values(t.invitations||{}).filter(x=>x==='pending').length));tile.append(btn('Пригласить клубы',()=>{let ids=new Set();modal('Приглашения · '+t.name,f=>{f.append(el('p','muted','Клубы ИИ принимают приглашение автоматически. Менеджеры решают сами.'));const list=el('div','adm-team-picker');for(const c of data.clubs){const l=el('label','adm-team-choice'),box=el('input');box.type='checkbox';box.disabled=t.participants.includes(c.id)||t.invitations?.[c.id]==='pending';box.onchange=()=>box.checked?ids.add(c.id):ids.delete(c.id);l.append(box,el('span','',c.name+' · '+data.divisions[c.level]+(t.invitations?.[c.id]?' · '+({accepted:'Принято',pending:'Ожидает',declined:'Отказ'})[t.invitations[c.id]]:'')));list.append(l);}f.append(list);},()=>change({op:'extra-manage',id:t.id,mode:'invite',clubs:[...ids]}));}),btn('Запустить турнир',()=>modal('Запуск · '+t.name,f=>f.append(el('p','','Подтвердили участие '+t.participants.length+' из '+t.limit+' клубов.')),()=>change({op:'extra-manage',id:t.id,mode:'start',clubs:[]}))),btn('Отменить регистрацию',()=>modal('Отмена турнира',f=>f.append(el('p','','Закрыть регистрацию без проведения матчей?')),()=>change({op:'extra-manage',id:t.id,mode:'cancel'})),true));}grid.append(tile);}root.append(grid);}
let calendarSyncTimer;
function calendarAdmin(){const c=data.calendar||{},card=el('section','adm-calendar-card'),head=el('div','adm-toolbar');head.append(el('h2','','Серверное время'),el('strong','',c.pausePending?'Синхронизация перед паузой':({running:'● Работает',paused:'Пауза',stopped:'○ Не запущено'})[c.status]||'Не запущено'));card.append(head);const grid=el('div','adm-products');const date=t=>t?new Date(t*1000).toLocaleString('ru-RU',{timeZone:'Europe/Moscow'} )+' МСК':'—';for(const [label,v] of [['Дата в игре',c.date?c.date+' '+(c.gameTime||'00:00'):'—'],['Длительность дня',Math.floor((c.daySeconds??120)/60)+' мин '+((c.daySeconds??120)%60)+' с'],['Первый запуск',date(c.startAt)],['Смена даты · МСК',date(c.nextAt)],['Следующий матч',date(c.matchAt)],['Последнее продвижение',date(c.lastTick)]]){const tile=el('div','adm-calendar-metric');tile.append(el('small','muted',label),el('strong','',v));grid.append(tile);}card.append(grid,el('p','muted','Официальные этапы через 4 игровых дня, U19 накануне тура основы. Планировщик CRON: каждую минуту.'));const actions=el('div','adm-toolbar');actions.append(btn(c.status==='running'?'Приостановить':'Старт / продолжить',()=>modal('Серверный календарь',f=>f.append(el('p','',c.status==='running'?'Приостановить общий календарь?':'Запустить общее время для всех клубов?')),()=>change({op:'calendar',mode:c.status==='running'?'pause':'start'}))),btn('Длительность дня',()=>modal('Длительность игрового дня',f=>{
 const input=field(f,'Секунд в игровом дне','seconds',c.daySeconds??120,'number');
 input.min=30;input.max=3600;input.step=1;
 f.append(el('p','muted small','От 30 секунд до 1 часа. Текущий день продолжится с той же отметки игрового времени.'));
 },v=>change({op:'calendar',mode:'duration',seconds:Number(v.get('seconds'))})),true),btn('Обновить',refreshAdmin,true));clearTimeout(calendarSyncTimer);if(c.pausePending){actions.firstChild.disabled=true;calendarSyncTimer=setTimeout(()=>{if(!document.hidden&&!dialog.open&&card.isConnected)refreshAdmin();},1800);}const details=el('details','adm-cron-details');details.append(el('summary','','Настройка планировщика CRON'),el('p','muted small','Команда CRON (расписание * * * * *):'),el('code','adm-cron-command',"curl -fsS --max-time 50 'https://football.khaib.ru/api/world.php?action=tick'"));card.append(actions,details);root.append(card);}
function auditRow(a){const row=el('div','adm-audit-row'),details=el('div','adm-audit-details'),amount=Number(a.amount)||0;details.append(el('strong','',a.detail||a.type),el('small','muted',(data.clubs.find(c=>c.id===a.club)?.name||a.type||'')+' · '+new Date(a.time*1000).toLocaleString('ru-RU')));row.append(ico(amount<0?'wallet':amount>0?'plus':'list'),details,el('strong',amount<0?'adm-audit-debit':amount>0?'adm-audit-credit':'muted',(amount>0?'+':'')+adminNumber(amount)+' KC'));return row;}
function dashboard(){const intro=el('div','adm-dashboard-intro');const info=el('div','adm-command-title');info.append(el('p','eyebrow','ТУРНИРНЫЙ ШТАБ'),el('h2','','Центр управления чемпионатом'),el('p','muted','Сезон '+data.season+' · тур '+data.round+' · '+data.clubs.length+' клубов'));const badge=el('div','adm-command-mark');badge.append(ico('trophy'));intro.append(info,badge);root.append(intro);const overview=el('div','adm-dashboard-grid'),left=el('div','adm-dashboard-column'),right=el('div','adm-dashboard-column');calendarAdmin();left.append(root.lastChild);const leagues=el('section','adm-insight-card');leagues.append(el('h3','','Дивизионы и управление'));for(const [l,n] of Object.entries(data.divisions)){const teams=data.clubs.filter(c=>String(c.level)===l&&!c.customLeagueOnly),managed=teams.filter(c=>c.managed).length,row=el('div','adm-league-progress'),line=el('div','adm-progress-label'),track=el('div','adm-progress-track'),fill=el('i');line.append(el('strong','',n),el('small','muted',managed+' / '+teams.length));fill.style.width=(teams.length?100*managed/teams.length:0)+'%';track.append(fill);row.append(line,track);leagues.append(row);}leagues.append(el('small','muted','Доля клубов под управлением пользователей'),btn('Все клубы →',()=>navigateAdmin('clubs'),true));right.append(leagues);const journal=el('section','adm-insight-card');journal.append(el('h3','','Последние операции'));const recent=[...(data.audit||[])].sort((a,b)=>b.time-a.time).slice(0,4);if(!recent.length)adminEmpty(journal,'Пока нет операций');for(const a of recent)journal.append(auditRow(a));journal.append(btn('Открыть журнал →',()=>navigateAdmin('audit'),true));right.append(journal);overview.append(left,right);root.append(overview,el('h2','adm-section-heading','Быстрый доступ'));const matrix=el('div','adm-shortcut-groups'),groups={};for(const [id,label,keys] of [['people','Клубы и люди',['careers','coaches','managers','presidents','clubs']],['competition','Соревнования',['tournaments','leagues','divisions']],['operations','Управление',['economy','shop','audit','security']]]){const section=el('section','adm-shortcut-group'),grid=el('div','adm-products adm-shortcuts');section.append(el('h3','adm-group-title',label),grid);matrix.append(section);for(const k of keys)groups[k]=grid;}for(const [key,title,desc] of [['careers','Все аккаунты','Аккаунты и клубные балансы'],['coaches','Тренеры','Главные тренеры'],['managers','Менеджеры','Управление клубами'],['presidents','Президенты','Владельцы клубов'],['clubs','Клубы','Управление составом чемпионата'],['economy','Экономика','Цены, курс и пакеты KC'],['tournaments','Турниры','Кубки и приглашения'],['leagues','Лиги','Новые лиги и переходы между ними'],['shop','Магазин','Каталог игровых товаров'],['audit','Журнал','История начислений и операций'],['divisions','Дивизионы','Названия и уровни чемпионатов'],['security','Безопасность','Защита административного доступа']]){const tile=accent(el('button','adm-product adm-overview-tile'),key);tile.type='button';const copy=el('span','adm-shortcut-copy');copy.append(el('strong','',title),el('small','muted',desc));tile.append(ico(icons[key]),copy,el('span','adm-shortcut-link','→'));tile.onclick=()=>navigateAdmin(key);groups[key].append(tile);}root.append(matrix);}
function render(){if(!data)return;$('adm-login').hidden=true;$('adm-work').hidden=false;accent($('adm-work'),tab);$('adm-work').dataset.directory=String(['careers','coaches','managers','presidents','clubs'].includes(tab));accent(dialog,tab);const [title,desc]=sectionInfo[tab]||sectionInfo.dashboard;$('adm-page-title').textContent=title;$('adm-breadcrumb').textContent=title.toUpperCase();$('adm-page-description').textContent=desc;$('adm-sync-label').textContent=lastSync?'Обновлено в '+new Date(lastSync).toLocaleTimeString('ru-RU',{hour:'2-digit',minute:'2-digit'}):'Данные загружены';for(const b of [$('adm-overview-link'),...$('adm-nav').children]){const active=b.dataset.tab===tab;b.classList.toggle('active',active);if(active)b.setAttribute('aria-current','page');else b.removeAttribute('aria-current');}const metrics=$('adm-metrics');metrics.replaceChildren();for(const [key,k,v,icon] of [['clubs','Клубы',data.clubs.length,'futbol'],['careers','Аккаунты',(data.careers||[]).length,'users'],['shop','Товары',data.shop.length,'bag'],['tournaments','Сезон',data.season,'calendar']]){const m=accent(el('button','panel online-metric'),key),info=el('div','adm-metric-copy');info.append(el('small','muted',k),el('strong','',adminNumber(v)));m.append(ico(icon),info);m.type='button';m.onclick=()=>navigateAdmin(key);metrics.append(m);}root.replaceChildren();if(tab==='dashboard')dashboard();else if(tab==='economy')economyPanel();else if(tab==='requisites')requisitesPanel();else if(tab==='tournaments')tournamentPanel();else if(tab==='leagues')leaguePanel();else if(['careers','coaches','managers','presidents'].includes(tab)){const roles={coach:'Главный тренер',manager:'Менеджер',president:'Президент',free:'Без клуба'},roleForTab={coaches:'coach',managers:'manager',presidents:'president'},accounts=(data.careers||[]).filter(c=>!roleForTab[tab]||c.role===roleForTab[tab]);root.append(el('h2','',sectionInfo[tab][0]));const bar=el('div','adm-toolbar'),q=adminSearch(query,'Поиск по имени, логину или клубу'),order=adminSelect([['default','По умолчанию'],['name','По логину'],['balance-desc','Баланс ↓'],['balance-asc','Баланс ↑']],sort,'Сортировка аккаунтов'),filter=adminSelect([['','Все'],['club','В клубе'],['free','Без клуба'],['coach','Тренеры'],['manager','Менеджеры'],['president','Президенты']],level,'Фильтр аккаунтов'),count=el('small','adm-result-count');bar.append(q,filter,order);root.append(bar,count);const list=el('div','adm-career-grid');root.append(list);const draw=(page=1)=>{list.replaceChildren();const rows=adminSort(accounts.filter(c=>adminMatches((c.name||'')+' '+c.club+' '+c.login+' '+(roles[c.role]||''),query)&&(!level||(level==='club'?!!c.clubId:c.role===level))),sort,c=>c.login);count.textContent='Найдено: '+rows.length+' из '+accounts.length;if(!rows.length)adminEmpty(list,'Нет аккаунтов по выбранным условиям');for(const c of rows.slice((page-1)*12,page*12))list.append(admMemberCard(c));adminListControls(list,rows,draw,page);};q.oninput=()=>{query=q.value;draw();};filter.onchange=()=>{level=filter.value;draw();};order.onchange=()=>{sort=order.value;draw();};draw();}else if(tab==='clubs'){root.append(el('h2','','Клубы чемпионата'),el('p','muted','Единые клубные кошельки и настройки команд.'));const bar=el('div','adm-toolbar'),search=adminSearch(query,'Поиск клуба'),select=adminSelect([['','Все дивизионы'],...Object.entries(data.divisions)],level,'Дивизион'),order=adminSelect([['default','По умолчанию'],['name','По названию'],['balance-desc','Баланс ↓'],['balance-asc','Баланс ↑']],sort,'Сортировка клубов'),count=el('small','adm-result-count');bar.append(search,select,order);root.append(bar,count);const list=el('div','adm-clubs');root.append(list);const draw=(page=1)=>{list.replaceChildren();const rows=adminSort(data.clubs.filter(c=>(!level||String(c.level)===level)&&adminMatches(c.name,query)),sort,c=>c.name);count.textContent='Найдено: '+rows.length+' из '+data.clubs.length;if(!rows.length)adminEmpty(list,'Клубы не найдены');for(const c of rows.slice((page-1)*12,page*12))list.append(admTeamCard(c));adminListControls(list,rows,draw,page);};search.oninput=()=>{query=search.value;draw();};select.onchange=()=>{level=select.value;draw();};order.onchange=()=>{sort=order.value;draw();};draw();}else if(tab==='divisions'){root.append(el('h2','','Названия дивизионов'));for(const [l,n] of Object.entries(data.divisions)){const row=el('div','adm-club-row');row.append(el('strong','',n),el('small','muted','Уровень '+l),btn('Изменить',()=>renameLeague(n,{op:'division',level:Number(l)}),true));root.append(row);}}else if(tab==='shop'){const head=el('div','adm-toolbar');head.append(el('h2','','Каталог магазина'),btn('+ Добавить товар',()=>product()));root.append(head);const names={logo:'Эмблема',rename:'Название клуба',avatar:'Аватар',initials:'Инициалы',kit:'Форма',player:'Футболист',bundle:'Набор',...adminStaffRoles},bar=el('div','adm-toolbar'),q=adminSearch(query,'Поиск товара'),filter=adminSelect([['','Все типы'],...Object.entries(names)],level,'Тип товара'),count=el('small','adm-result-count'),grid=el('div','adm-products');bar.append(q,filter);root.append(bar,count,grid);const draw=(page=1)=>{grid.replaceChildren();const listed=data.shop.filter(p=>!adminSingleStaff[p.type]||p.id===adminSingleStaff[p.type][0]);const rows=listed.filter(p=>(!level||p.type===level)&&adminMatches((adminStaffRoles[p.type]||p.name)+' '+adminStaffGrade(p.tier)+' '+p.description,query));count.textContent='Найдено: '+rows.length+' из '+listed.length;if(!rows.length)adminEmpty(grid,'Товары не найдены');for(const p of rows.slice((page-1)*12,page*12)){const palette={logo:['clubs','shield'],rename:['divisions','pen'],avatar:['careers','user'],initials:['audit','list'],kit:['shop','shirt'],player:['dashboard','futbol'],bundle:['economy','gift'],'club-manager':['careers','user'],'coach-main':['clubs','user'],'coach-youth':['clubs','user'],'coach-keeper':['clubs','user']};const [key,icon]=palette[p.type]||['shop','bag'];const tile=accent(el('article','adm-product'),key);tile.append(ico(icon),el('small','eyebrow',names[p.type]||p.type),el('strong','',adminStaffRoles[p.type]||p.name),...(adminStaffRoles[p.type]&&!adminSingleStaff[p.type]?[el('small','kf-personnel-grade','Уровень: '+adminStaffGrade(p.tier))]:[]),el('p','muted small',p.description),el('strong','adm-money',adminNumber(p.price)+' KC'),el('span','adm-state '+(p.active?'is-active':'is-muted'),(p.active?'В продаже':'Скрыт')+' · '+(p.stock===null?'Без лимита':'Остаток '+p.stock)),btn('Редактировать',()=>product(p),true));grid.append(tile);}adminListControls(grid,rows,draw,page);};q.oninput=()=>{query=q.value;draw();};filter.onchange=()=>{level=filter.value;draw();};draw();}else if(tab==='audit'){root.append(el('h2','','Журнал операций'));const bar=el('div','adm-toolbar'),q=adminSearch(query,'Поиск по операции или клубу'),filter=adminSelect([['','Все операции'],['credit','Начисления'],['debit','Списания'],['other','Прочие']],level,'Тип операции'),count=el('small','adm-result-count'),list=el('div','adm-audit-list');bar.append(q,filter);root.append(bar,count,list);const draw=(page=1)=>{list.replaceChildren();const rows=[...(data.audit||[])].sort((a,b)=>b.time-a.time).filter(a=>adminMatches(a.detail+' '+a.type+' '+(data.clubs.find(c=>c.id===a.club)?.name||''),query)&&(!level||(level==='credit'?a.amount>0:level==='debit'?a.amount<0:!a.amount)));count.textContent='Операций: '+rows.length;if(!rows.length)adminEmpty(list,'Нет операций по выбранным условиям');for(const a of rows.slice((page-1)*20,page*20))list.append(auditRow(a));adminListControls(list,rows,draw,page,20);};q.oninput=()=>{query=q.value;draw();};filter.onchange=()=>{level=filter.value;draw();};draw();}else{root.append(el('h2','','Безопасность'),el('p','muted','Смена пароля завершит все старые административные сессии.'),btn('Изменить пароль',()=>modal('Смена пароля',f=>{field(f,'Текущий пароль','old','','password');field(f,'Новый пароль (от 14 символов)','password','','password');},async v=>{await api('password',Object.fromEntries(v));location.reload();})));}}
async function health(){try{const x=await api('health');$('adm-db-status').textContent=x.mode==='ready'?'MySQL подключена · сервер готов':x.message||'MySQL недоступна';return x.mode==='ready';}catch(e){$('adm-db-status').textContent=e.message;return false;}}
function loginError(text){$('adm-login-error').textContent=text;}
function showLogin(){data=null;csrf='';root.replaceChildren();$('adm-work').hidden=true;$('adm-login').hidden=false;}
let authBusy=false;
async function start(){if(authBusy)return;authBusy=true;$('adm-login-submit').disabled=true;try{await loadAdmin();loginError('');}catch(e){showLogin();if(e.status!==401)loginError('Не удалось открыть панель: '+e.message);await health();}finally{authBusy=false;$('adm-login-submit').disabled=false;}}

$('adm-login-form').onsubmit=async e=>{e.preventDefault();if(authBusy)return;authBusy=true;const button=$('adm-login-submit');button.disabled=true;button.textContent='Проверка…';loginError('');try{const payload=Object.fromEntries(new FormData(e.target));payload.login=String(payload.login||'').trim();await api('login',payload);try{await loadAdmin();e.target.reset();}catch(err){showLogin();loginError(err.status===401?'Пароль принят, но сервер не сохранил сессию. Проверь, разрешены ли cookies для football.khaib.ru.':'Пароль принят, но панель не загрузилась: '+err.message);await health();}}catch(err){showLogin();loginError(err.message);}finally{authBusy=false;button.disabled=false;button.textContent='Войти';}};$('adm-retry').onclick=start;$('adm-close').onclick=()=>{if(!busy)dialog.close();};dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});$('adm-refresh').onclick=refreshAdmin;decorateButton($('adm-refresh'),'dashboard','refresh');$('adm-password-toggle').onclick=()=>{const p=$('adm-password'),b=$('adm-password-toggle'),show=p.type==='password';p.type=show?'text':'password';b.textContent=show?'Скрыть':'Показать';b.setAttribute('aria-pressed',String(show));b.setAttribute('aria-label',show?'Скрыть пароль':'Показать пароль');};$('adm-logout').onclick=async()=>{if(busy||!ecoLeave())return;try{await api('logout',{});ecoUnsaved=false;location.reload();}catch(e){message(e.message);}};decorateButton($('adm-logout'),'security','logout');const sidebar=$('adm-nav').closest('.adm-sidebar'),menuToggle=$('adm-menu-toggle');function setAdminMenu(open){sidebar.classList.toggle('is-open',open);menuToggle.setAttribute('aria-expanded',String(open));}
menuToggle.onclick=()=>setAdminMenu(!sidebar.classList.contains('is-open'));
$('adm-overview-link').onclick=e=>{if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;e.preventDefault();navigateAdmin('dashboard');};
sidebar.addEventListener('keydown',e=>{if(e.key==='Escape'&&sidebar.classList.contains('is-open')){setAdminMenu(false);menuToggle.focus();}});
for(const b of $('adm-nav').children){accent(b,b.dataset.tab);b.prepend(ico(icons[b.dataset.tab]||'star'));b.onclick=()=>navigateAdmin(b.dataset.tab);}start();})();
