'use strict';
(function(){
const meta=document.querySelector('meta[name="khaib-build"]'),box=document.getElementById('update'),btn=document.getElementById('reload'),label=document.getElementById('build-label');
if(!meta||!box||!btn)return;
const current=meta.content,key='khaib-football-ack-build:'+location.pathname.replace(/^\/$/,'/index.html'),valid=v=>typeof v==='string'&&/^[a-f0-9]{40}$/.test(v);
const validRelease=v=>typeof v==='string'&&/^\d{1,4}\.\d{1,4}\.\d{1,10}$/.test(v),release=document.querySelector('meta[name="khaib-release"]')?.content;
if(label){label.textContent=validRelease(release)?release:current==='development'?'1.0.0':current.slice(0,12);if(valid(current))label.title='Сборка '+current.slice(0,12);}
let manifestRelease=null;
const displayVersion=v=>manifestRelease?.version===v&&validRelease(manifestRelease.release)?manifestRelease.release:(v===current&&validRelease(release)?release:v.slice(0,8));
if(!valid(current))return;
let acknowledged=null,pending=null,busy=false,lastCheck=0,checking=false;
const originalButton=btn.textContent;
try{acknowledged=localStorage.getItem(key);}catch{}
const url=new URL(location.href);
function acknowledge(v){acknowledged=v;try{localStorage.setItem(key,v);}catch{}}
if(url.searchParams.get('release')===current){acknowledge(current);url.searchParams.delete('release');url.searchParams.delete('_refresh');try{history.replaceState(null,'',url);}catch{}}
if(!valid(acknowledged))acknowledge(current);
function hide(){pending=null;box.hidden=true;placeBanner();}
function placeBanner(){const dialogs=Array.from(document.querySelectorAll('dialog[open]'));const host=!box.hidden&&dialogs.length?dialogs[dialogs.length-1]:document.body;if(box.parentNode!==host)host.append(box);}
const observer=new MutationObserver(()=>{if(!box.hidden||box.parentNode!==document.body)placeBanner();});observer.observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['open']});
function note(text){const p=box.querySelector('p');if(p)p.textContent=text;}
function show(v){pending=v;box.hidden=false;placeBanner();btn.disabled=false;btn.textContent=originalButton;note('Новая версия '+displayVersion(v)+' доступна. Нажми «Обновить». Сохранённые данные не удаляются.');}
function target(v){const u=new URL(location.href);u.searchParams.delete('v');u.searchParams.delete('release');u.searchParams.set('_refresh',Date.now().toString());if(valid(v))u.searchParams.set('release',v);return u;}
async function get(u){const res=await fetch(u,{cache:'no-store',credentials:'same-origin',signal:AbortSignal.timeout(10000)});if(!res.ok)throw Error('http');return res;}
async function manifest(){const data=await (await get('/version.json?t='+Date.now())).json();if(!valid(data.version))throw Error('manifest');manifestRelease={version:data.version,release:data.release};return data.version;}
async function pageVersion(v){const u=target(v),res=await get(u),doc=new DOMParser().parseFromString(await res.text(),'text/html'),build=doc.querySelector('meta[name="khaib-build"]')?.content;if(!valid(build))throw Error('page');return {build,u};}
async function check(force=false){
 if(busy||checking||(!force&&Date.now()-lastCheck<3000))return;
 checking=true;lastCheck=Date.now();
 try{
  const v=await manifest();
  if(busy)return;
  if(v===current){if(acknowledged!==current)show(current);else hide();return;}
  const page=await pageVersion(v);
  if(busy)return;
  if(page.build===v)show(v);
  else {show(v);btn.textContent='Повторить';note('Новая версия '+displayVersion(v)+' объявлена, но страница ещё не обновилась. Повтори после завершения публикации.');}
 }catch{}finally{checking=false;}
}
btn.onclick=async()=>{
 if(!pending||busy)return;
 busy=true;btn.disabled=true;btn.textContent='Обновление…';
 try{
  const next=await manifest();
  if(next===current&&pending===current){acknowledge(current);hide();return;}
  const page=await pageVersion(next);
  if(next===current&&page.build===current){acknowledge(current);hide();return;}
  if(page.build!==next){pending=next;note('Публикация новой версии ещё не завершена. Нажми «Повторить» после её завершения.');return;}
  pending=next;location.replace(page.u.href);
 }catch{note('Сервер обновлений временно недоступен. Нажми «Повторить». Сохранённые данные не удаляются.');}
 finally{busy=false;btn.disabled=false;btn.textContent='Повторить';}
};
if(current!==acknowledged)show(current);
check(true);setInterval(check,15000);window.addEventListener('focus',()=>check(true));window.addEventListener('online',()=>check(true));window.addEventListener('pageshow',()=>check(true));document.addEventListener('visibilitychange',()=>{if(!document.hidden)check(true);});
})();
