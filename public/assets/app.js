'use strict';
const form = document.getElementById('club-form');
const fields = ['name','city','color','stadium'];
const colors = new Set(Array.from(form.elements.color.options, option => option.value));
const key = 'khaib-football-club-draft-v1';
function preview() {
  const val = name => form.elements[name].value.trim();
  document.getElementById('preview-name').textContent = 'ФК ' + (val('name') || 'Новый клуб');
  document.getElementById('preview-city').textContent = (val('city') || 'Населённый пункт') + ' · Дагестан';
  document.getElementById('preview-stadium').textContent = val('stadium') || 'Не указан';
  document.getElementById('crest').style.color = colors.has(val('color')) ? val('color') : '#b6f66c';
}
try {
  const saved = JSON.parse(localStorage.getItem(key) || 'null');
  if (saved && typeof saved === 'object') for (const name of fields) {
    const field = form.elements[name];
    if (typeof saved[name] === 'string' && (name === 'color' ? colors.has(saved[name]) : saved[name].length <= field.maxLength)) field.value = saved[name];
  }
} catch {}
form.addEventListener('input', preview);
form.addEventListener('submit', event => {
  event.preventDefault();
  const data = Object.fromEntries(fields.map(name => [name, form.elements[name].value.trim()]));
  const message = document.getElementById('club-message');
  if (!data.name || !data.city || !data.stadium) { message.textContent = 'Заполни все поля.'; return; }
  try { localStorage.setItem(key, JSON.stringify(data)); message.textContent = 'Черновик сохранён в этом браузере. Клуб ещё не зарегистрирован.'; }
  catch { message.textContent = 'Браузер не разрешил сохранить черновик.'; }
});
preview();
const current = document.querySelector('meta[name="khaib-build"]').content;
document.getElementById('build-label').textContent = current.slice(0,12);
async function checkUpdate() {
  try {
    const res = await fetch('/version.json?t=' + Date.now(), {cache:'no-store'});
    if (!res.ok) return;
    const data = await res.json();
    if (/^[a-f0-9]{40}$/.test(data.version) && data.version !== current) {
      document.getElementById('update').hidden = false;
      document.getElementById('reload').onclick = () => {const url = new URL(location.href); url.searchParams.set('v', data.version.slice(0,12)); location.replace(url);};
    }
  } catch {}
}
checkUpdate();
setInterval(checkUpdate, 60000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) checkUpdate(); });