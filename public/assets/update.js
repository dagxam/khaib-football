'use strict';
(function(){
const meta=document.querySelector('meta[name="khaib-build"]'),box=document.getElementById('update'),btn=document.getElementById('reload'),label=document.getElementById('build-label');
if(!meta||!box||!btn)return;
const current=meta.content,key='khaib-football-ack-build',valid=v=>typeof v==='string'&&/^[a-f0-9]{40}$/.test(v);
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
async function get(u){const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),10000);try{const res=await fetch(u,{cache:'no-store',credentials:'same-origin',signal:controller.signal});if(!res.ok)throw Error('http');return await res.text();}finally{clearTimeout(timeout);}}
async function manifest(){const data=JSON.parse(await get('/version.json?t='+Date.now()));if(!valid(data.version))throw Error('manifest');manifestRelease={version:data.version,release:data.release};return data.version;}
async function pageVersion(v){const u=target(v),res=await get(u),doc=new DOMParser().parseFromString(res,'text/html'),build=doc.querySelector('meta[name="khaib-build"]')?.content;if(!valid(build))throw Error('page');return {build,u};}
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

(() => {
    'use strict';
    const origin = 'https://football.khaib.ru';
    const frameName = 'khaib-desktop-login';
    const entry = '/manager-register.html';
    if (location.origin !== origin) return;

    function installStyle(css) {
        const style = document.createElement('style');
        style.textContent = css;
        (document.head || document.documentElement).append(style);
        return style;
    }

    if (window.parent !== window) {
        if (window.name !== frameName) return;
        const send = (action, path) => window.parent.postMessage({ source: frameName, action, path }, origin);
        if (location.pathname !== entry) {
            if (location.pathname === '/' || location.pathname === '/index.html') send('close');
            else send('continue', location.pathname + location.search + location.hash);
            return;
        }
        addEventListener('DOMContentLoaded', () => {
            document.documentElement.classList.add('khaib-desktop-login-frame');
            installStyle(`
                html.khaib-desktop-login-frame body { min-height: 100vh; display: block }
                html.khaib-desktop-login-frame body > header,
                html.khaib-desktop-login-frame body > footer { display: none !important }
                html.khaib-desktop-login-frame .career-entry-form { margin-block-start: 14px }
            `);
        }, { once: true });
        addEventListener('keydown', event => {
            if (event.key === 'Escape' && !document.querySelector('dialog[open]')) {
                event.preventDefault();
                send('close');
            }
        }, true);
        return;
    }

    if (location.pathname === entry) return;
    let popup;
    let opener;
    addEventListener('message', event => {
        const frame = popup?.querySelector('iframe');
        if (!frame || event.origin !== origin || event.source !== frame.contentWindow || event.data?.source !== frameName) return;
        if (event.data.action === 'close') popup.close();
        if (event.data.action === 'continue' && typeof event.data.path === 'string') {
            const target = new URL(event.data.path, origin);
            if (target.origin === origin && ['/online.html', '/career.html', '/club-catalog.html', '/create-club.html'].includes(target.pathname)) {
                popup.close();
                location.assign(target.pathname + target.search + target.hash);
            }
        }
    });

    function showLogin(url, trigger) {
        if (popup?.open) return;
        if (!document.getElementById('khaib-desktop-login-style')) {
            installStyle(`
                dialog.khaib-desktop-login-popup {
                    border: 1px solid #536e61; border-radius: 20px; padding: 0;
                    width: min(760px, calc(100vw - 42px)); max-width: none;
                    max-height: calc(100dvh - 42px); overflow: hidden;
                    background: #15241d; color: #eef7eb;
                    box-shadow: 0 24px 96px #000b;
                }
                dialog.khaib-desktop-login-popup::backdrop { background: #06120ed0; backdrop-filter: blur(7px) }
                .khaib-desktop-login-top { display: flex; align-items: center; justify-content: space-between;
                    padding: 9px 13px 9px 17px; border-bottom: 1px solid #40554a; }
                .khaib-desktop-login-top button { border: 1px solid #536e61; border-radius: 9px;
                    color: #eef7eb; background: #2a3c32; width: 40px; height: 36px;
                    font: 600 21px/1 system-ui; cursor: pointer; }
                .khaib-desktop-login-top button:focus-visible { outline: 2px solid #b6f66c; outline-offset: 2px; }
                dialog.khaib-desktop-login-popup iframe { display: block; border: 0; width: 100%;
                    height: min(440px, calc(100dvh - 105px)); color-scheme: dark; }
                dialog.khaib-desktop-login-popup[data-register] { width: min(940px, calc(100vw - 42px)); }
                dialog.khaib-desktop-login-popup[data-register] iframe { height: min(690px, calc(100dvh - 105px)); }
            `).id = 'khaib-desktop-login-style';
        }
        opener = trigger;
        const dialog = document.createElement('dialog');
        dialog.className = 'khaib-desktop-login-popup';
        dialog.setAttribute('aria-labelledby', 'khaib-desktop-login-title');
        const bar = document.createElement('div');
        bar.className = 'khaib-desktop-login-top';
        const title = document.createElement('strong');
        title.id = 'khaib-desktop-login-title';
        title.textContent = 'KHAIB FOOTBALL';
        const close = document.createElement('button');
        close.type = 'button';
        close.textContent = '×';
        close.setAttribute('aria-label', 'Закрыть окно входа');
        close.addEventListener('click', () => dialog.close());
        bar.append(title, close);
        const frame = document.createElement('iframe');
        frame.name = frameName;
        frame.title = 'Вход в игру';
        frame.src = url.pathname + url.search + url.hash;
        frame.addEventListener('load', () => {
            const page = frame.contentDocument;
            if (page) {
                const current = new URL(page.URL);
                dialog.toggleAttribute('data-register', current.searchParams.get('auth') === 'register');
            }
        });
        dialog.append(bar, frame);
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', () => {
            dialog.remove();
            if (popup === dialog) popup = null;
            if (opener?.isConnected) opener.focus();
        }, { once: true });
        document.body.append(dialog);
        popup = dialog;
        dialog.showModal();
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element && event.target.closest('a[href]');
        if (!link) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== origin || url.pathname !== entry ||
            (url.searchParams.get('mode') !== 'login' && url.searchParams.get('auth') !== 'login')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        showLogin(url, link);
    }, true);
})();

// Installation uses the same published pages and account as the website.
(function(){
 if(!document.querySelector('link[rel="manifest"]')?.href||window.chrome?.webview)return;
 const display=matchMedia('(display-mode: standalone)');
 const apple=/iPhone|iPad|iPod/.test(navigator.userAgent)||
  (navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
 const android=/Android/.test(navigator.userAgent);
 let promptEvent=null,help=null;
 const installed=()=>display.matches||navigator.standalone===true;
 function sync(){
  document.documentElement.classList.toggle('kf-can-install',!installed()&&(apple||android||!!promptEvent));
 }
 window.addEventListener('beforeinstallprompt',event=>{
  event.preventDefault();
  promptEvent=event;
  sync();
 });
 window.addEventListener('appinstalled',()=>{
  promptEvent=null;
  document.documentElement.classList.remove('kf-can-install');
  help?.close();
 });
 display.addEventListener?.('change',sync);
 window.addEventListener('pageshow',sync);
 sync();
 if('serviceWorker' in navigator){
  navigator.serviceWorker.register('/game-worker.js',{updateViaCache:'none'}).catch(()=>{});
 }
 function instructions(trigger){
  if(help?.open)return;
  help=document.createElement('dialog');
  help.className='kf-install-dialog';
  help.setAttribute('aria-labelledby','kf-install-title');
  const body=document.createElement('section'),title=document.createElement('h2'),steps=document.createElement('ol');
  title.id='kf-install-title';
  title.textContent='Установить KHAIB FOOTBALL';
  const lines=apple?[
   'Открой игру в Safari.',
   'Нажми «Поделиться» и выбери «На экран Домой».',
   'Если показана настройка «Открывать как веб-приложение», включи её и нажми «Добавить».'
  ]:[
   'Открой меню Chrome ⋮.',
   'Выбери «Установить приложение» или «Добавить на главный экран».',
   'Подтверди установку и запусти игру с главного экрана.'
  ];
  for(const line of lines){
   const item=document.createElement('li');
   item.textContent=line;
   steps.append(item);
  }
  const done=document.createElement('button');
  done.type='button';
  done.className='button';
  done.textContent='Закрыть';
  done.addEventListener('click',()=>help.close());
  body.append(title,steps,done);
  help.append(body);
  help.addEventListener('close',()=>{
   help.remove();
   help=null;
   if(trigger.isConnected)(trigger.closest('details')?.querySelector('summary')||trigger).focus();
  },{once:true});
  document.body.append(help);
  help.showModal();
 }
 document.addEventListener('click',async event=>{
  const trigger=event.target.closest?.('[data-kf-install]');
  if(!trigger||installed())return;
  if(promptEvent){
   const pending=promptEvent;
   promptEvent=null;
   try{await pending.prompt();return;}catch{}
  }
  instructions(trigger);
 });
})();
