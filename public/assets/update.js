'use strict';
(function(){
const meta=document.querySelector('meta[name="khaib-build"]'),box=document.getElementById('update'),btn=document.getElementById('reload'),label=document.getElementById('build-label');
if(!meta||!box||!btn)return;
const current=meta.content,key='khaib-football-ack-build:'+location.pathname.replace(/^\/$/,'/index.html'),valid=v=>typeof v==='string'&&/^[a-f0-9]{40}$/.test(v);
if(label)label.textContent=current.slice(0,12);
if(!valid(current))return;
let acknowledged=null,pending=null,busy=false,lastCheck=0;
try{acknowledged=localStorage.getItem(key);}catch{}
const url=new URL(location.href);
function acknowledge(v){acknowledged=v;try{localStorage.setItem(key,v);}catch{}}
if(url.searchParams.get('release')===current){acknowledge(current);url.searchParams.delete('release');try{history.replaceState(null,'',url);}catch{}}
if(!valid(acknowledged))acknowledge(current);
function show(v){pending=v;box.hidden=false;btn.disabled=false;const note=box.querySelector('p');if(note)note.textContent='Новая версия '+v.slice(0,8)+' доступна. Нажми «Обновить». Сохранённые данные не удаляются.';}
function target(v){const u=new URL(location.href);u.searchParams.delete('v');u.searchParams.set('release',v);u.searchParams.set('_refresh',Date.now().toString());return u;}
async function check(force=false){if(busy||(!force&&Date.now()-lastCheck<3000))return;lastCheck=Date.now();try{const res=await fetch('/version.json?t='+Date.now(),{cache:'no-store'});if(!res.ok)return;const data=await res.json();if(!valid(data.version))return;if(data.version!==current||data.version!==acknowledged)show(data.version);else{pending=null;box.hidden=true;}}catch{}}
btn.onclick=async()=>{if(!pending||busy)return;busy=true;btn.disabled=true;btn.textContent='Обновление…';const next=pending;
try{const u=target(next),res=await fetch(u,{cache:'no-store'});if(!res.ok)throw Error();const doc=new DOMParser().parseFromString(await res.text(),'text/html');if(doc.querySelector('meta[name="khaib-build"]')?.content!==next)throw Error();location.replace(u.href);}catch{busy=false;btn.disabled=false;btn.textContent='Повторить';const note=box.querySelector('p');if(note)note.textContent='Не удалось получить новую версию. Проверь соединение и нажми повторить.';}};
if(current!==acknowledged)show(current);
check(true);setInterval(check,15000);window.addEventListener('focus',()=>check(true));window.addEventListener('online',()=>check(true));window.addEventListener('pageshow',()=>check(true));document.addEventListener('visibilitychange',()=>{if(!document.hidden)check(true);});
})();
