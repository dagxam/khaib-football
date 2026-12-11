<?php
declare(strict_types=1);
require_once __DIR__.'/api/requisites-lib.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: SAMEORIGIN');
header('X-Robots-Tag: noindex, noarchive');
$nonce=base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-".$nonce."'; style-src 'nonce-".$nonce."'; img-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'");
$embed=defined('KF_REQ_EMBED');$error=false;$fields=[];$state='empty';
try{
 $record=kf_req_read(kf_db(),!$embed&&isset($_GET['release']));
 $fields=kf_req_public($record);
 $state=$fields?'published':($record['revision']?'withdrawn':'empty');
}catch(Throwable $e){http_response_code(503);$error=true;$state='unavailable';}
function req_html(string $v): string {return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$url='https://football.khaib.ru/requisites.php';
?>
<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101d17"><title>Реквизиты исполнителя · KHAIB FOOTBALL</title>
<link rel="icon" href="/assets/khaib-logo-2026.png"><link rel="canonical" href="<?=req_html($url)?>">
<style nonce="<?=$nonce?>">
:root{color-scheme:dark;--text:#f2faef;--muted:#bad0c0;--green:#c0f576;--line:#3a5545;--card:#1a3026}
*{box-sizing:border-box}body{margin:0;min-height:100vh;color:var(--text);font:15px/1.5 "Segoe UI",Arial,sans-serif;background:radial-gradient(ellipse at 12% 0,#223d2c 0,transparent 58%),#0f1b16}
main{width:min(930px,94%);margin:auto;padding:clamp(16px,5vh,56px) 0}
a{color:var(--green);text-underline-offset:3px}a:hover{color:white}a:focus-visible,button:focus-visible{outline:2px solid var(--green);outline-offset:3px}
header,.brand,.copy-row,footer{display:flex;align-items:center;gap:14px;justify-content:space-between}
.brand{font-size:19px;font-style:italic;line-height:1.04;font-weight:900;color:white;text-decoration:none;letter-spacing:1.1px;gap:11px}
.brand small{display:block;color:var(--green);letter-spacing:3.4px;font-size:11px;margin-top:5px}
.brand img{width:53px;height:53px;border-radius:12px;border:1px solid #6c9854}header{padding-bottom:22px;border-bottom:1px solid var(--line)}
.back{text-decoration:none;font-size:14px;font-weight:650}h1,h2,p{margin:0}
h1{font-size:clamp(24px,3vw,34px);line-height:1.18;letter-spacing:-.7px;margin:26px 0 7px}
h2{font-size:17px;margin-bottom:8px}p,dt,.note{color:var(--muted)}
.grid{display:grid;grid-template-columns:1.12fr 1fr;gap:15px;margin-top:24px}
article,.copy-row,.empty{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:clamp(16px,2.4vw,25px)}
article:first-child{background:linear-gradient(130deg,#264432,#1c3127 74%);border-color:#496b4f}
.eyebrow{display:flex;align-items:center;gap:8px;color:var(--green);text-transform:uppercase;letter-spacing:1.7px;font-size:11px;font-weight:750;margin:0 0 12px}
.eyebrow:before{content:'';height:7px;width:7px;border-radius:50%;background:var(--green)}
dl{margin:0}dt{font-size:13px;margin:13px 0 3px}dd{margin:0;font-size:15px;font-weight:600;overflow-wrap:anywhere;line-height:1.36}dd.person{font-size:clamp(19px,2.3vw,24px);letter-spacing:-.4px}dd.code{font-size:18px;letter-spacing:1.1px;font-variant-numeric:tabular-nums}
.copy-row{margin-top:15px;padding-block:16px;flex-wrap:wrap;gap:10px}.copy-row div{min-width:0}.copy-row span{display:block;color:var(--muted);font-size:12px;margin-bottom:4px}.copy-row strong{font-size:14px;overflow-wrap:anywhere;user-select:all}
button{color:#132815;background:var(--green);font:700 14px "Segoe UI",sans-serif;border:0;border-radius:8px;padding:11px 15px;cursor:pointer}button:hover{background:#d7ffa5}
footer{padding:16px 2px;font-size:13px;flex-wrap:wrap;color:var(--muted)}.empty{margin-top:20px}
.embedded{background:#14251e}.embedded main{width:100%;padding:14px}.embedded .grid{margin-top:0;gap:10px}.embedded article{padding:15px}.embedded .copy-row{margin-top:10px;padding:12px 15px}.embedded footer{padding-bottom:2px}.embedded dd.person{font-size:19px}
@media(max-width:620px){.grid{grid-template-columns:1fr}.brand{font-size:16px}.brand img{width:43px;height:43px}.back{font-size:13px}h1{margin-top:18px}.copy-row button{width:100%}}
@media print{body,main,.grid,article,.copy-row,article:first-child{background:white!important;color:black!important}a,p,dt,.note,footer,.brand,.brand small,.eyebrow,.copy-row span{color:black}button,.back{display:none}.grid{grid-template-columns:1fr 1fr}}
</style></head>
<body class="<?=$embed?'embedded':'standalone'?>" data-req-state="<?=$state?>"><main>
<?php if(!$embed): ?><header><a class="brand" href="/"><img src="/assets/khaib-logo-2026.png" alt=""><span>KHAIB<small>FOOTBALL</small></span></a><a class="back" href="/">← На главную</a></header>
<h1>Реквизиты исполнителя</h1><p>Онлайн-игра KHAIB FOOTBALL для браузера и Windows</p><?php endif ?>
<?php if($fields): ?>
<section class="grid" aria-label="Реквизиты и контакты">
<article><h2 class="eyebrow">Исполнитель</h2><dl>
<dt>Фамилия, имя, отчество</dt><dd class="person" data-field="name"><?=req_html($fields['name'])?></dd>
<dt>Налоговый статус</dt><dd>Самозанятый · плательщик НПД</dd>
<dt>ИНН</dt><dd class="code" data-field="inn"><?=req_html($fields['inn'])?></dd>
<?php if($fields['address']!==''): ?><dt>Адрес исполнителя</dt><dd data-field="address"><?=req_html($fields['address'])?></dd><?php endif ?>
</dl></article>
<article><h2 class="eyebrow">Контакты</h2><dl>
<dt>Электронная почта</dt><dd><a data-field="email" href="mailto:<?=req_html($fields['email'])?>"><?=req_html($fields['email'])?></a></dd>
<dt>Телефон</dt><dd><a data-field="phone" href="tel:<?=req_html($fields['phone'])?>"><?=req_html($fields['phone'])?></a></dd>
<dt>Почтовый адрес для обращений</dt><dd data-field="postal"><?=req_html($fields['postal'])?></dd>
</dl></article></section>
<?php else: ?><section class="empty"><h2><?=$error?'Не удалось загрузить реквизиты':'Реквизиты пока не опубликованы'?></h2><p><?=$error?'Обновите страницу через несколько минут.':'После публикации здесь появятся сведения об исполнителе и контакты.'?></p></section><?php endif ?>
<div class="copy-row"><div><span>Ссылка на страницу реквизитов</span><strong id="public-url"><?=req_html($url)?></strong></div><button hidden id="copy" type="button" aria-live="polite">Скопировать ссылку</button></div>
<footer><span>KHAIB FOOTBALL · football.khaib.ru</span><?php if($fields): ?><span>Обновлено <?=gmdate('d.m.Y',$record['changed']+10800)?></span><?php endif ?></footer>
</main><script nonce="<?=$nonce?>">
const copy=document.getElementById('copy'),url=document.getElementById('public-url');
copy.hidden=false;copy.onclick=async()=>{
 try{await navigator.clipboard.writeText(url.textContent);copy.textContent='Ссылка скопирована';}
 catch{const selection=window.getSelection(),range=document.createRange();range.selectNodeContents(url);selection.removeAllRanges();selection.addRange(range);
 copy.textContent=document.execCommand('copy')?'Ссылка скопирована':'Выделено · нажмите Ctrl+C';}
 setTimeout(()=>copy.textContent='Скопировать ссылку',2800);
};
if(window!==window.parent)addEventListener('keydown',e=>{if(e.key==='Escape')window.parent.postMessage('kf-close-requisites',location.origin);});
</script></body></html>