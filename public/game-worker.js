'use strict';

// The career is online. Keep navigation fresh and leave game data, payments,
// the admin panel and release checks on the network.
const gamePages = new Set([
 '/','/index.html','/online.html','/career.html','/manager-register.html','/club-catalog.html','/create-club.html'
]);
const offlinePage = `<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101714"><title>KHAIB FOOTBALL</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;color:#edf4ee;background:#101714;font:16px/1.5 system-ui,sans-serif}
main{width:min(100%,420px);padding:24px;border:1px solid #425f4f;border-radius:20px;background:#1a3026}
h1{font-size:clamp(22px,6vw,32px);line-height:1.15;margin:0 0 10px}p{margin:0 0 20px;color:#c0d0c4}
button{min-height:48px;padding:8px 18px;font:inherit;font-weight:700;color:#172510;background:#b6f66c;border:0;border-radius:10px}
</style></head><body><main><h1>Нет подключения</h1><p>Для игры в KHAIB FOOTBALL подключись к интернету.</p>
<button type="button" onclick="location.reload()">Повторить подключение</button></main></body></html>`;

self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', event => {
 const request = event.request;
 if (request.method !== 'GET' || request.mode !== 'navigate') return;
 const url = new URL(request.url);
 if (url.origin !== self.location.origin || !gamePages.has(url.pathname)) return;
 event.respondWith(fetch(request, {cache:'no-store'}).catch(() => new Response(offlinePage, {
  status:503,
  headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'}
 })));
});
