const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const manifest = JSON.parse(fs.readFileSync('public/app-manifest.json', 'utf8'));
assert.equal(manifest.id, '/');
assert.equal(manifest.scope, '/');
assert.equal(manifest.start_url, '/');
assert.equal(manifest.display, 'standalone');
const iconSizes = new Set();
for (const icon of manifest.icons) {
 const file = fs.readFileSync('public' + icon.src);
 assert.equal(file.subarray(12, 16).toString(), 'IHDR');
 const size = file.readUInt32BE(16) + 'x' + file.readUInt32BE(20);
 assert.equal(icon.sizes, size);
 if (icon.purpose === 'any') iconSizes.add(size);
}
assert.deepEqual([...iconSizes].sort(), ['192x192', '512x512']);
assert.ok(manifest.icons.some(icon => icon.purpose === 'maskable'));

const pages = ['index.html', 'career.html', 'online.html', 'manager-register.html', 'club-catalog.html', 'create-club.html'];
for (const page of pages) {
 const html = fs.readFileSync('public/' + page, 'utf8');
 assert.match(html, /rel="manifest" href="\/app-manifest\.json"/);
 assert.match(html, /rel="apple-touch-icon"/);
 assert.match(html, /viewport-fit=cover/);
}
assert.doesNotMatch(fs.readFileSync('public/admin.html', 'utf8'), /rel="manifest"/);

(async () => {
 const origin = 'https://football.example';
 const events = {};
 let online = true, requested;
 const self = {
  location: {origin},
  addEventListener(name, callback) { events[name] = callback; }
 };
 vm.runInNewContext(fs.readFileSync('public/game-worker.js', 'utf8'), {
  self, URL, Response,
  fetch: async (request, init) => {
   requested = [request.url, init.cache];
   if (!online) throw Error('Offline');
   return new Response('Live release');
  }
 });
 async function visit(path, method = 'GET', mode = 'navigate') {
  let response;
  events.fetch({
   request: {url: new URL(path, origin).href, method, mode},
   respondWith(promise) { response = promise; }
  });
  return response;
 }
 const route = '/online.html?tab=training&team=youth';
 assert.equal(await (await visit(route)).text(), 'Live release');
 assert.deepEqual(requested, [origin + route, 'no-store']);
 for (const excluded of ['/api/world.php?action=state','/api/payments.php?action=status','/version.json','/admin.html','https://other.example/']) {
  assert.equal(await visit(excluded), undefined);
 }
 assert.equal(await visit(route, 'POST'), undefined);
 assert.equal(await visit(route, 'GET', 'cors'), undefined);
 online = false;
 const offline = await visit(route);
 assert.equal(offline.status, 503);
 assert.equal(offline.headers.get('Cache-Control'), 'no-store');
 assert.match(await offline.text(), /Повторить подключение/);
 console.log('PASS install manifest, branded icons, current online navigation and private routes left untouched');
})().catch(error => { console.error(error); process.exitCode = 1; });
