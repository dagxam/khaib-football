'use strict';
const teams = [["gornaya","Горная","Г"],["park-house","Парк Хаус","ПХ"],["musabakat","Мусабакат","М"],["dagcomp-tsumada","Дагкомп-Цумада","ДЦ"],["khnov","Хнов","Х"],["professional","ЮЦ «Профессионал»","П"],["kosmos","Космос","К"],["bratskoe","Братское","Б"],["southall","Southall United","SU"],["oxford","Oxford Team","OT"],["bahru-kada-3","Бахру-Када-3","БК"],["kutisha","Кутиша","КТ"],["ansalta","Ансалта","А"],["karabudakhkent","Карабудахкент","КБ"],["sana-2","Сана-2","С2"],["amanat","Аманат","АМ"]];
const key='khaib-selected-club-v2';
let selected=null;
try {selected=localStorage.getItem(key);} catch {}
if(!teams.some(t=>t[0]===selected)) selected=null;
const el=(tag,cls,text)=>{const x=document.createElement(tag);if(cls)x.className=cls;if(text!==undefined)x.textContent=text;return x;};
const grid=document.getElementById('club-grid');
const search=document.getElementById('search');
function render(){
  grid.replaceChildren();
  const shown=teams.filter(t=>t[1].toLocaleLowerCase('ru').includes(search.value.trim().toLocaleLowerCase('ru')));
  document.getElementById('club-count').textContent=shown.length+' / '+teams.length;
  for(const t of shown){
    const card=el('article','club-card'+(t[0]===selected?' selected':''));
    const crest=el('div','club-crest',t[2]);crest.setAttribute('aria-label','Временное обозначение клуба');
    card.append(crest,el('h3','',t[1]),el('span','muted','Вторая лига · предсезон'));
    const btn=el('button','button compact'+(t[0]===selected?' secondary':''),t[0]===selected?'Выбран':'Выбрать клуб');
    btn.type='button';btn.addEventListener('click',()=>{selected=t[0];try{localStorage.setItem(key,selected);}catch{}render();});
    card.append(btn);grid.append(card);
  }
  const sel=teams.find(t=>t[0]===selected);document.getElementById('selection').hidden=!sel;
  document.getElementById('selected-name').textContent=sel?sel[1]:'';
}
search.addEventListener('input',render);
document.getElementById('clear-selection').addEventListener('click',()=>{selected=null;try{localStorage.removeItem(key);}catch{}render();});
render();
const sorted=[...teams].sort((a,b)=>a[1].localeCompare(b[1],'ru'));
const tbody=document.getElementById('standings');
sorted.forEach((t,i)=>{const tr=el('tr');[i+1,t[1],0,0,0,0,'0:0',0].forEach(v=>tr.append(el('td','',String(v))));tbody.append(tr);});
// Circle method: 15 rounds, then reversed home/away for another 15 rounds.
const ring=[...teams], schedule=[];
for(let r=0;r<teams.length-1;r++){
  const matches=[];
  for(let i=0;i<teams.length/2;i++){const a=ring[i],b=ring[ring.length-1-i];matches.push((r+i)%2?[b,a]:[a,b]);}
  schedule.push(matches);ring.splice(1,0,ring.pop());
}
schedule.push(...schedule.map(matches=>matches.map(([a,b])=>[b,a])));
let round=0;
function showRound(){document.getElementById('round-label').textContent=(round+1)+'-й тур';const list=document.getElementById('fixtures');list.replaceChildren();for(const [a,b] of schedule[round]){const row=el('div','fixture');row.append(el('strong','',a[1]),el('span','','— : —'),el('strong','',b[1]));list.append(row);}document.getElementById('prev-round').disabled=round===0;document.getElementById('next-round').disabled=round===schedule.length-1;}
document.getElementById('prev-round').onclick=()=>{if(round>0){round--;showRound();}};
document.getElementById('next-round').onclick=()=>{if(round<schedule.length-1){round++;showRound();}};
showRound();
const current=document.querySelector('meta[name="khaib-build"]').content;
document.getElementById('build-label').textContent=current.slice(0,12);
async function checkUpdate(){try{const r=await fetch('/version.json?t='+Date.now(),{cache:'no-store'});if(!r.ok)return;const d=await r.json();if(/^[a-f0-9]{40}$/.test(d.version)&&d.version!==current){document.getElementById('update').hidden=false;document.getElementById('reload').onclick=()=>{const u=new URL(location.href);u.searchParams.set('v',d.version.slice(0,12));location.replace(u);};}}catch{}}
checkUpdate();setInterval(checkUpdate,60000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)checkUpdate();});
