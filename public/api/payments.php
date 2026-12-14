<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);require __DIR__.'/world.php';require __DIR__.'/payment-lib.php';
ini_set('display_errors','0');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
function pay_reply(int $code,array $data): void {http_response_code($code);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$db=null;try{
 $action=$_GET['action']??'status';$method=$_SERVER['REQUEST_METHOD']??'GET';$config=kf_payment_config();
 if($action==='availability'&&$method==='GET')pay_reply(200,['ok'=>true,'enabled'=>$config!==null,'mode'=>$config['mode']??null]);
 if($action==='webhook'&&$method==='POST'){
  if(!$config)pay_reply(503,['ok'=>false]);$raw=file_get_contents('php://input',false,null,0,65537);if(strlen($raw)>65536)pay_reply(413,['ok'=>false]);$v=json_decode($raw,true,512,JSON_THROW_ON_ERROR);$pid=$v['object']['id']??null;if(!is_string($pid)||!preg_match('/^[a-zA-Z0-9-]{1,64}$/D',$pid))pay_reply(400,['ok'=>false]);$db=kf_db();kf_account_schema($db);if(!kf_rate_allow($db,'payment-webhook',kf_client_ip(),120)){header('Retry-After: 60');pay_reply(429,['ok'=>false]);}kf_payment_schema($db);$q=$db->prepare("SELECT * FROM kf_payment_orders WHERE provider_id=? AND status IN ('pending','paid_review')");$q->execute([$pid]);$o=$q->fetch();if($o&&$o['mode']===$config['mode']){kf_world_schema($db);kf_account_schema($db);kf_payment_settle($db,$o,kf_payment_request($config,'GET','payments/'.$pid));}pay_reply(200,['ok'=>true]);
 }
 if(!in_array($action,['status','create','check'],true))pay_reply(404,['ok'=>false,'error'=>'Неизвестная операция.']);
 ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('__Host-kf_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);if(!session_start())pay_reply(503,['ok'=>false,'error'=>'Не удалось открыть сессию.']);$valid=kf_member_session_valid($_SESSION);$uid=$valid?(string)$_SESSION['uid']:'';$csrf=$valid?$_SESSION['csrf']:'';if($uid==='')pay_reply(401,['ok'=>false,'error'=>'Войди в игру.']);
 if($action!=='status'){if($method!=='POST'||($_SERVER['HTTP_ORIGIN']??'')!=='https://football.khaib.ru'||stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)pay_reply(403,['ok'=>false,'error'=>'Запрос отклонён.']);$raw=file_get_contents('php://input',false,null,0,12001);if(strlen($raw)>12000)pay_reply(413,['ok'=>false]);$v=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($v)||!is_string($v['csrf']??null)||!hash_equals($csrf,$v['csrf']))pay_reply(403,['ok'=>false,'error'=>'Сессия устарела.']);}elseif($method!=='GET')pay_reply(405,['ok'=>false]);session_write_close();
 $db=kf_db();kf_account_schema($db);kf_world_schema($db);kf_payment_schema($db);$q=$db->prepare('SELECT id FROM kf_accounts WHERE id=?');$q->execute([$uid]);if(!$q->fetchColumn())pay_reply(401,['ok'=>false,'error'=>'Аккаунт не найден.']);if(!kf_rate_allow($db,'payment-'.$action,$uid,$action==='create'?12:60)){header('Retry-After: 60');pay_reply(429,['ok'=>false,'error'=>'Слишком много запросов оплаты.']);}
 if($action==='status'){$q=$db->prepare('SELECT * FROM kf_payment_orders WHERE account_id=? ORDER BY created_at DESC LIMIT 30');$q->execute([$uid]);pay_reply(200,['ok'=>true,'enabled'=>$config!==null,'mode'=>$config['mode']??null,'orders'=>array_map('kf_payment_public',$q->fetchAll())]);}
 if(!$config)throw new DomainException('Оплата пока отключена.');
 $id=$v['order']??null;if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id))throw new DomainException('Некорректный заказ.');
 if($action==='create'){
  $q=$db->prepare('SELECT * FROM kf_payment_orders WHERE id=?');$q->execute([$id]);$o=$q->fetch();
  if(!$o){
   $q=$db->prepare("SELECT COUNT(*) FROM kf_payment_orders WHERE account_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 10 MINUTE)");$q->execute([$uid]);if((int)$q->fetchColumn()>=5)throw new DomainException('Слишком много заказов. Проверь существующие платежи.');
   $row=kf_world_row($db,false);if(!$row)throw new DomainException('Сезон не создан.');$w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);
   $target=$v['target']??'club';if(!in_array($target,['personal','club'],true))throw new DomainException('Неизвестный тип пополнения.');
   if($target==='personal'){
    $club=kf_mine($w,$uid);
    if($club&&kf_user_role($w,$club,$uid)!=='coach')throw new DomainException('Личный счёт можно пополнять свободному специалисту или тренеру.');
    $rate=kf_economy($w)['salaryPerKC'];if(($v['rate']??null)!==$rate)throw new DomainException('Курс изменился. Обнови магазин.');
    $pack=kf_kc_purchase($w,$v);$units=$pack['kc']*$rate;$balance=(int)($w['managers'][$uid]['wallet']??0);
    if($balance+$units>100000000)throw new DomainException('Превышен лимит личного счёта.');
    $metadata=['order'=>$id,'target'=>'personal','rate'=>(string)$rate,'units'=>(string)$units];
    $returnTab=$club?'manager&section=personal':'shop';
    $desc='Личные средства тренера KHAIB FOOTBALL · '.$units.' ед.';
   }else{
    $club=kf_mine($w,$uid);$role=$club?kf_user_role($w,$club,$uid):'none';
    if(!$club||!in_array($role,['manager','president'],true))throw new DomainException('Бюджет клуба могут пополнять менеджер или президент.');
    if(($v['club']??null)!==$club)throw new DomainException('Обнови игру и проверь клуб перед оплатой.');
    $pack=kf_kc_purchase($w,$v);if(kf_balance($w,$club)+$pack['kc']>100000000)throw new DomainException('Превышен лимит бюджета клуба.');
    $metadata=['order'=>$id,'target'=>'club','club'=>$club];
    $returnTab='bank';
    $desc='Игровые монеты клуба KHAIB FOOTBALL · '.$pack['kc'].' KC';
   }
   $email=$v['email']??null;if(!is_string($email)||strlen($email)>200||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('Укажи email для чека.');
   $amount=['value'=>$pack['rub'].'.00','currency'=>'RUB'];
   $body=['amount'=>$amount,'capture'=>true,'confirmation'=>['type'=>'redirect','return_url'=>'https://football.khaib.ru/online.html?tab='.$returnTab.'&order='.$id],'description'=>$desc,'metadata'=>$metadata,'receipt'=>['customer'=>['email'=>$email],'items'=>[['description'=>$desc,'quantity'=>'1.00','amount'=>$amount,'vat_code'=>$config['vatCode'],'payment_subject'=>$config['subject'],'payment_mode'=>'full_payment']]]];
   if(($config['receiptMode']??'provider')==='npd_manual'){unset($body['receipt']);$body['_receiptEmail']=$email;}
   $q=$db->prepare("INSERT IGNORE INTO kf_payment_orders(id,account_id,package_id,kc,rub,mode,status,request_json,created_at,updated_at) VALUES(?,?,?,?,?,?,'creating',?,NOW(),NOW())");$q->execute([$id,$uid,$pack['id'],$pack['kc'],$pack['rub'],$config['mode'],json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$o=kf_payment_order($db,$id,$uid);
  }elseif((string)$o['account_id']!==$uid)throw new DomainException('Заказ не найден.');
  $o=kf_payment_start($db,$config,$o);pay_reply(200,['ok'=>true,'order'=>kf_payment_public($o)]);
 }
 if($action==='check'){$o=kf_payment_order($db,$id,$uid);if($o['mode']!==$config['mode'])throw new DomainException('Режим магазина изменился. Обратись к администратору.');if($o['status']==='creating')$o=kf_payment_start($db,$config,$o);if($o['provider_id']!==null&&in_array($o['status'],['pending','paid_review'],true))$o=kf_payment_settle($db,$o,kf_payment_request($config,'GET','payments/'.$o['provider_id']));pay_reply(200,['ok'=>true,'order'=>kf_payment_public($o)]);}
}catch(DomainException $e){pay_reply(422,['ok'=>false,'error'=>$e->getMessage()]);}catch(Throwable $e){if($db&&$db->inTransaction())$db->rollBack();error_log('KF payment: '.get_class($e));pay_reply(503,['ok'=>false,'error'=>'Платёжный сервис временно недоступен. Не оплачивай заказ повторно.']);}
