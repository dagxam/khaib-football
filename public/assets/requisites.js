'use strict';
(()=>{
 const linkSelector='a[data-requisites]';
 const frame=()=>{
  const el=document.createElement('iframe');
  el.className='kf-req-frame';el.title='Реквизиты исполнителя KHAIB FOOTBALL';
  el.src='/api/requisites.php';el.referrerPolicy='no-referrer';
  return el;
 };
 const show=()=>{
  if(document.getElementById('kf-req-dialog'))return;
  const dialog=document.createElement('dialog'),head=document.createElement('div'),title=document.createElement('strong'),close=document.createElement('button');
  dialog.className='kf-req-dialog';dialog.id='kf-req-dialog';dialog.setAttribute('aria-labelledby','kf-req-title');
  head.className='kf-req-head';title.id='kf-req-title';title.textContent='Реквизиты исполнителя';
  close.type='button';close.className='button secondary compact';close.textContent='Закрыть ×';close.autofocus=true;close.onclick=()=>dialog.close();
  head.append(title,close);dialog.append(head,frame());document.body.append(dialog);
  dialog.addEventListener('close',()=>dialog.remove(),{once:true});
  dialog.showModal();
 };
 document.addEventListener('click',e=>{
  const link=e.target.closest?.(linkSelector);if(!link)return;
  if(!window.chrome?.webview&&(link.hasAttribute('data-direct')||e.ctrlKey||e.metaKey||e.shiftKey))return;
  e.preventDefault();show();
 });
 window.addEventListener('message',e=>{
  if(e.origin!==location.origin||e.data!=='kf-close-requisites')return;
  const d=document.getElementById('kf-req-dialog');
  if(d?.open&&d.querySelector('iframe').contentWindow===e.source)d.close();
 });
})();