<?php
declare(strict_types=1);
function kf_payment_config(): ?array {
 $path=dirname(__DIR__,2).'/khaib-football-payments.php';
 if(!is_file($path)||!is_readable($path))return null;
 $c=require $path;
 if(!is_array($c)||($c['enabled']??false)!==true||!in_array($c['mode']??'', ['test','live'],true)||!is_string($c['shopId']??null)||!preg_match('/^[0-9]{1,20}$/D',$c['shopId'])||!is_string($c['secret']??null)||strlen($c['secret'])<10||!is_int($c['vatCode']??null)||$c['vatCode']<1||$c['vatCode']>12||!in_array($c['subject']??'', ['service','property_right'],true)||!function_exists('curl_init'))return null;
 if($c['mode']==='live'&&($c['liveApproved']??false)!==true)return null;
 return $c;
}
// The only supported live shop for this game. Never put API credentials in world JSON.
function kf_payment_connect(string $secret,bool $rotate=false): void {
 if(!preg_match('/^live_[a-zA-Z0-9_-]{20,128}$/D',$secret)||!function_exists('curl_init'))throw new DomainException('Проверьте боевой ключ и поддержку cURL на сервере.');
 $path=dirname(__DIR__,2).'/khaib-football-payments.php';$shop='1561788';
 if(!$rotate&&file_exists($path))throw new DomainException('Конфигурация уже существует.');
 $config=['enabled'=>true,'mode'=>'live','liveApproved'=>true,'shopId'=>$shop,'secret'=>$secret,'receiptMode'=>'npd_manual','vatCode'=>1,'subject'=>'service'];
 $profile=kf_payment_request($config,'GET','me');
 if((string)($profile['account_id']??'')!==$shop||($profile['test']??true)!==false||($profile['status']??'')!=='enabled')throw new DomainException('Не удалось подтвердить боевой магазин 1561788.');
 if(($profile['fiscalization_enabled']??false)||!empty($profile['fiscalization']['provider']))throw new DomainException('Проверьте способ передачи чеков в настройках магазина.');
 $data="<?php\nreturn ".var_export($config,true).";\n";$tmp=$path.'.'.bin2hex(random_bytes(12)).'.php';
 $mask=umask(0077);
 try{
  if(file_put_contents($tmp,$data,LOCK_EX)!==strlen($data)||!chmod($tmp,0600))throw new RuntimeException('provider_config_permissions');
  if(!$rotate&&file_exists($path))throw new DomainException('Настройки уже сохранены.');
  if(!rename($tmp,$path))throw new RuntimeException('provider_config_save');
  if(function_exists('opcache_invalidate'))@opcache_invalidate($path,true);
 }finally{umask($mask);if(is_file($tmp))@unlink($tmp);}
}

function kf_payment_schema(PDO $db): void {kf_ensure_table($db,'kf_payment_orders',"CREATE TABLE IF NOT EXISTS kf_payment_orders (id CHAR(32) PRIMARY KEY, account_id BIGINT UNSIGNED NOT NULL,provider_id VARCHAR(64) DEFAULT NULL UNIQUE,package_id VARCHAR(32) NOT NULL,kc INT UNSIGNED NOT NULL,rub INT UNSIGNED NOT NULL,mode VARCHAR(8) NOT NULL,status VARCHAR(24) NOT NULL,request_json TEXT NOT NULL,confirmation_url TEXT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,credited_at DATETIME NULL,KEY account_orders(account_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");}
function kf_payment_request(array $c,string $method,string $path,?array $body=null,?string $key=null): array {
 if(!($path==='me'&&$method==='GET')&&!preg_match('~^payments(?:/[a-zA-Z0-9-]{1,64})?$~D',$path))throw new RuntimeException('payment path');
 $curl=curl_init('https://api.yookassa.ru/v3/'.$path);$headers=['Accept: application/json'];if($body!==null)$headers[]='Content-Type: application/json';if($key!==null)$headers[]='Idempotence-Key: '.$key;
 curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPAUTH=>CURLAUTH_BASIC,CURLOPT_USERPWD=>$c['shopId'].':'.$c['secret'],CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_FOLLOWLOCATION=>false]);if($body!==null)curl_setopt($curl,CURLOPT_POSTFIELDS,json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));$raw=curl_exec($curl);$code=curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);if(!is_string($raw)||$code<200||$code>=300)throw new DomainException('Платёжный сервис не ответил успешно. Проверь заказ перед повторной оплатой.');$p=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($p))throw new RuntimeException('payment response');return $p;
}
function kf_payment_matches(array $o,array $p): bool {return is_string($p['id']??null)&&($o['provider_id']===null||$p['id']===$o['provider_id'])&&($p['amount']['value']??null)===((int)$o['rub']).'.00'&&($p['amount']['currency']??null)==='RUB'&&($p['metadata']['order']??null)===$o['id']&&($p['test']??null)===($o['mode']==='test');}
function kf_payment_url(array $p): ?string {$url=$p['confirmation']['confirmation_url']??null;if(!is_string($url))return null;$u=parse_url($url);$host=strtolower($u['host']??'');if(($u['scheme']??'')!=='https'||isset($u['user'])||isset($u['pass'])||!($host==='yookassa.ru'||str_ends_with($host,'.yookassa.ru')||$host==='yoomoney.ru'||str_ends_with($host,'.yoomoney.ru')))return null;return $url;}
function kf_payment_order(PDO $db,string $id,?string $uid=null): array {$q=$db->prepare('SELECT * FROM kf_payment_orders WHERE id=?'.($uid===null?'':' AND account_id=?'));$q->execute($uid===null?[$id]:[$id,$uid]);$o=$q->fetch();if(!$o)throw new DomainException('Заказ не найден.');return $o;}
function kf_payment_public(array $o): array {
 $meta=kf_payment_body($o)['metadata']??[];$target=$meta['target']??'club';$personal=$target==='personal';
 $amount=$personal?(int)($meta['units']??((int)$o['kc']*(int)($meta['rate']??1))):(int)$o['kc'];
 return ['id'=>$o['id'],'kc'=>(int)$o['kc'],'amount'=>$amount,'unit'=>$personal?'ед.':'KC','target'=>$personal?'personal':'club','rub'=>(int)$o['rub'],'status'=>$o['status'],'mode'=>$o['mode'],'url'=>$o['status']==='pending'?($o['confirmation_url']??null):null,'created'=>$o['created_at']??null];
}
function kf_payment_body(array $o): array {
 $body=json_decode($o['request_json'],true,512,JSON_THROW_ON_ERROR);
 unset($body['_receiptEmail']);return $body;
}
function kf_payment_target(array $w,array $order): ?string {
 $uid=(string)$order['account_id'];$club=kf_mine($w,$uid);$meta=kf_payment_body($order)['metadata']??[];$expected=$meta['club']??null;
 if(!$club||($expected!==null&&$expected!==$club)||!in_array(kf_user_role($w,$club,$uid),['manager','president'],true)||kf_balance($w,$club)+(int)$order['kc']>100000000)return null;
 return $club;
}
function kf_payment_start(PDO $db,array $c,array $o): array {
 if($o['provider_id']!==null)return $o;if($o['mode']!==$c['mode']||time()-strtotime($o['created_at'])>23*3600)throw new DomainException('Заказ требует проверки администратором. Не оплачивай повторно.');
 $p=kf_payment_request($c,'POST','payments',kf_payment_body($o),$o['id']);
 if(!kf_payment_matches($o,$p))throw new RuntimeException('payment mismatch');
 $q=$db->prepare("UPDATE kf_payment_orders SET provider_id=?,confirmation_url=?,status=?,updated_at=NOW() WHERE id=? AND provider_id IS NULL");$q->execute([$p['id'],kf_payment_url($p),($p['status']??'')==='canceled'?'canceled':'pending',$o['id']]);return kf_payment_order($db,$o['id']);
}
function kf_payment_settle(PDO $db,array $o,array $p): array {
 if(!kf_payment_matches($o,$p))throw new RuntimeException('payment mismatch');
 $status=$p['status']??'';if(!in_array($status,['succeeded','canceled'],true))return $o;
 $db->beginTransaction();try{
  $world=kf_world_row($db);$q=$db->prepare('SELECT * FROM kf_payment_orders WHERE id=? FOR UPDATE');$q->execute([$o['id']]);$cur=$q->fetch();if(!$cur)throw new RuntimeException('order missing');
  if($cur['credited_at']!==null||in_array($cur['status'],['canceled','test_ok'],true)){$db->commit();return $cur;}
  if($status==='canceled')$new='canceled';
  elseif(($p['paid']??false)!==true)throw new RuntimeException('payment not paid');
  elseif($cur['mode']==='test')$new='test_ok';
  else{
   $q=$db->prepare('SELECT id FROM kf_accounts WHERE id=? FOR UPDATE');$q->execute([$cur['account_id']]);$exists=(bool)$q->fetchColumn();
   $w=$world?json_decode($world['world_json'],true,512,JSON_THROW_ON_ERROR):null;
   $meta=kf_payment_body($cur)['metadata']??[];$target=$meta['target']??'club';$credited=false;
   if(!$exists||!$w)$new='paid_review';
   elseif($target==='personal'){
    $rateRaw=$meta['rate']??null;$unitsRaw=$meta['units']??null;
    $rateOk=(is_string($rateRaw)||is_int($rateRaw))&&preg_match('/^[0-9]{1,4}$/D',(string)$rateRaw)===1;
    $unitsOk=(is_string($unitsRaw)||is_int($unitsRaw))&&preg_match('/^[0-9]{1,10}$/D',(string)$unitsRaw)===1;
    if(!$rateOk||!$unitsOk)$new='paid_review';
    else{
     $rate=(int)$rateRaw;$units=(int)$unitsRaw;$expected=(int)$cur['kc']*$rate;
     if($rate<1||$rate>1000||$units!==$expected)$new='paid_review';
     else{
      kf_manager_ensure($w,(string)$cur['account_id']);$uid=(string)$cur['account_id'];$balance=(int)($w['managers'][$uid]['wallet']??0);
      if($balance+$units>100000000)$new='paid_review';
      else{
       $w['managers'][$uid]['wallet']=$balance+$units;
       kf_audit($w,'paid-personal','', 'Пополнение личного счёта · заказ '.$cur['id'],$units);
       kf_manager_mail($w,$uid,'paid-personal-'.$cur['id'],'Личный счёт пополнен','Начислено '.$units.' личных ед. Оплачено '.$cur['rub'].' ₽ через ЮKassa.');
       $credited=true;$new='credited';
      }
     }
    }
   }elseif($target==='club'){
    $club=kf_payment_target($w,$cur);
    if(!$club)$new='paid_review';
    else{
     $w['wallets'][$club]=kf_balance($w,$club)+(int)$cur['kc'];
     kf_audit($w,'paid-kc',$club,'ЮKassa · заказ '.$cur['id'],(int)$cur['kc']);
     kf_calendar_mail($w,$club,'paid-'.$cur['id'],'Покупка KC подтверждена','В бюджет клуба поступило '.$cur['kc'].' KC. Оплачено '.$cur['rub'].' ₽ через ЮKassa.');
     $credited=true;$new='credited';
    }
   }else $new='paid_review';
   if($credited){$q=$db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1');$q->execute([kf_world_payload($w)]);}
  }
  $q=$db->prepare("UPDATE kf_payment_orders SET status=?,updated_at=NOW(),credited_at=CASE WHEN ?='credited' THEN NOW() ELSE credited_at END WHERE id=?");$q->execute([$new,$new,$cur['id']]);
  $db->commit();return kf_payment_order($db,$cur['id']);
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}

// The client quotes a price, but only server-side rates determine the order.
// Between two tiers, round up once, in integer rubles.
function kf_kc_quote(array $tiers,mixed $kc): array {
 if(!is_int($kc)||$kc<1||$kc>100000||!$tiers||$kc<$tiers[0]['kc'])throw new DomainException('Выбери количество KC в пределах шкалы.');
 $prev=null;
 foreach($tiers as $p){
  if($kc===$p['kc'])return $p;
  if($prev&&$kc<$p['kc']){
   $span=$p['kc']-$prev['kc'];
   $rub=$prev['rub']+intdiv(($kc-$prev['kc'])*($p['rub']-$prev['rub'])+$span-1,$span);
   if($rub<10||$rub>100000)break;
   return ['id'=>'custom','kc'=>$kc,'rub'=>$rub];
  }
  $prev=$p;
 }
 throw new DomainException('Проверь тарифы и обнови игру.');
}
function kf_kc_purchase(array $w,array $v): array {
 $pack=kf_kc_quote(kf_economy($w)['packages'],$v['kc']??null);
 if(($v['package']??null)!==$pack['id']||($v['rub']??null)!==$pack['rub'])throw new DomainException('Стоимость изменилась. Обнови игру и ещё раз проверь сумму.');
 return $pack;
}
