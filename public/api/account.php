<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
function reply(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function fail(int $status,string $msg): void {reply($status,['ok'=>false,'error'=>$msg]);}
require_once __DIR__.'/db-bootstrap.php';
define('KF_WORLD_TEST',true);require_once __DIR__.'/world.php';
function db(): PDO {return kf_db();}
function loginName($v): string {if(!is_string($v)||!preg_match('/^[a-zа-яё0-9_.-]{3,32}$/u',$v))fail(422,'Некорректный логин.');return $v;}
function passwordInput($v): string {if(!is_string($v)||strlen($v)<10||strlen($v)>72||strpos($v,"\0")!==false)fail(422,'Пароль: 10–72 байта.');return $v;}
function careerJson($v): string {
 if(!is_array($v)||($v['schema']??null)!==8||(!array_key_exists('ownership',$v)||($v['ownership']!==null&&!is_array($v['ownership'])))||!is_array($v['manager']??null))fail(422,'Некорректное сохранение демокарьеры.');
 unset($v['localAccount']);
 $json=json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 if(strlen($json)>2097152)fail(413,'Сохранение превышает 2 МБ.');
 return $json;
}
function throttle(PDO $db,string $action): void {
 $bucket=hash('sha256',$action.'|'.($_SERVER['REMOTE_ADDR']??'unknown'));$window=(int)floor(time()/900);
 $s=$db->prepare('INSERT INTO kf_auth_limits(bucket,window_no,attempts) VALUES(?,?,1) ON DUPLICATE KEY UPDATE attempts=attempts+1');$s->execute([$bucket,$window]);
 $s=$db->prepare('SELECT attempts FROM kf_auth_limits WHERE bucket=? AND window_no=?');$s->execute([$bucket,$window]);
 if((int)$s->fetchColumn()>($action==='register'?8:20))fail(429,'Слишком много попыток. Повтори позднее.');
}
function account(PDO $db): array {
 if(empty($_SESSION['uid']))fail(401,'Войди в игру.');
 $q=$db->prepare('SELECT id,login,career_json,revision FROM kf_accounts WHERE id=?');$q->execute([$_SESSION['uid']]);$a=$q->fetch();if(!$a)fail(401,'Войди в игру.');return $a;
}
function userData(array $a): array {$career=json_decode($a['career_json'],true,512,JSON_THROW_ON_ERROR);if(is_array($career['manager']??null)){$career['manager']['coachAttributes']=kf_coach_initial($career['manager']['coachAttributes']??null);}return ['id'=>(string)$a['id'],'login'=>$a['login'],'revision'=>(int)$a['revision'],'career'=>$career];}
function establish(string $id): void {if(!session_regenerate_id(true))fail(503,'Не удалось создать защищённую сессию.');$_SESSION=['uid'=>$id,'csrf'=>bin2hex(random_bytes(32)),'issuedAt'=>time()];}
$action=$_GET['action']??'health';
if($action==='health'&&($_SERVER['REQUEST_METHOD']??'GET')==='GET'){
 try{$db=db();kf_account_schema($db);reply(200,['ok'=>true,'protocol'=>1,'mode'=>'ready']);}catch(Throwable $e){$reason=kf_db_reason($e);reply(200,['ok'=>true,'protocol'=>1,'mode'=>$reason==='configuration_missing'?'setup':'unavailable','reason'=>$reason]);}
}
try {
 $db=db();kf_account_schema($db);kf_credit_schema($db);ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
 session_name('__Host-kf_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);if(!session_start())fail(503,'Не удалось открыть сессию.');kf_device_session($db);
 $method=$_SERVER['REQUEST_METHOD']??'GET';if(!kf_rate_allow($db,'account-ip',kf_client_ip(),180)){header('Retry-After: 60');fail(429,'Слишком много запросов.');}
 if($action==='me'&&$method==='GET'){if(empty($_SESSION['uid']))reply(200,['ok'=>true,'user'=>null]);reply(200,['ok'=>true,'user'=>userData(account($db)),'csrf'=>$_SESSION['csrf']]);}
 if($action==='credits'&&$method==='GET'){$a=account($db);reply(200,['ok'=>true,'credits'=>kf_career_credits($db,(string)$a['id'])]);}
 if($method!=='POST')fail(405,'Метод не поддерживается.');
 if(($_SERVER['HTTP_ORIGIN']??'')!=='https://football.khaib.ru'||stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)fail(403,'Запрос отклонён.');
 if((int)($_SERVER['CONTENT_LENGTH']??0)>2300000)fail(413,'Запрос слишком большой.');
 $input=file_get_contents('php://input',false,null,0,2300001);if(strlen($input)>2300000)fail(413,'Запрос слишком большой.');
 $v=json_decode($input,true,512,JSON_THROW_ON_ERROR);if(!is_array($v))fail(400,'Некорректный запрос.');
 if($action==='register'){
   throttle($db,'register');$login=loginName($v['login']??null);$password=passwordInput($v['password']??null);$profile=$v['career']['manager']??null;if(!is_array($profile))fail(422,'Заполни профиль менеджера.');$name=kf_text($profile['name']??null,120);$surname=kf_text($profile['surname']??null,120);$age=kf_int($profile['age']??null,18,80);$country=$profile['country']??'OTHER';if(!in_array($country,array_merge(['OTHER'],...array_values(kf_scout_regions())),true))throw new DomainException('Выбери спортивную национальность.');$avatar=$profile['avatar']??'manager-1';if(!is_string($avatar)||!preg_match('/^manager-(?:[1-9]|1[0-6])$/D',$avatar))throw new DomainException('Выбери аватар.');$career=careerJson(['schema'=>8,'manager'=>['name'=>$name,'surname'=>$surname,'age'=>$age,'country'=>$country,'region'=>'','avatar'=>$avatar,'coachAttributes'=>kf_coach_attributes($profile['coachAttributes']??null)],'club'=>null,'ownership'=>null,'selected'=>null]);
   $hash=password_hash($password,PASSWORD_DEFAULT);if(!$hash)throw new RuntimeException('hash');
   $found=$v['found']??null;if($found!==null)throw new DomainException('Создание клуба отключено. Начни карьеру тренера.');
   if($found!==null){kf_world_schema($db);$db->beginTransaction();$row=kf_world_row($db);if(!$row){$db->rollBack();fail(409,'Обнови страницу чемпионата и повтори создание клуба.');}$w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);kf_apply_catalog($w);kf_store_init($w);kf_enable_shared_career($w);kf_enable_amateur_league($w);kf_tick($w,time());}
   try{$q=$db->prepare('INSERT INTO kf_accounts(login,password_hash,career_json,created_at) VALUES(?,?,?,NOW())');$q->execute([$login,$hash,$career]);$uid=(string)$db->lastInsertId();if($found!==null){kf_found_shared($w,$uid,$found);$q=$db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1');$q->execute([kf_world_payload($w)]);$db->commit();}}catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&$e->getCode()==='23000')fail(409,'Этот логин занят.');throw $e;}
   establish($uid);kf_device_remember($db,$uid);reply(201,['ok'=>true,'user'=>userData(account($db)),'csrf'=>$_SESSION['csrf']]);
 }
 if($action==='login'){
   throttle($db,'login');$login=loginName($v['login']??null);if(!kf_rate_allow($db,'login-name',$login,40,900)){header('Retry-After: 900');fail(429,'Слишком много попыток входа.');}$password=passwordInput($v['password']??null);
   $q=$db->prepare('SELECT id,password_hash FROM kf_accounts WHERE login=?');$q->execute([$login]);$a=$q->fetch();
   $hash=$a['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
   if(!password_verify($password,$hash)||!$a)fail(401,'Неверный логин или пароль.');
   establish((string)$a['id']);kf_device_remember($db,(string)$a['id']);reply(200,['ok'=>true,'user'=>userData(account($db)),'csrf'=>$_SESSION['csrf']]);
 }
 $a=account($db);
 if(!is_string($v['csrf']??null)||!hash_equals($_SESSION['csrf']??'', $v['csrf']))fail(403,'Сессия устарела.');
 if($action==='delete-profile'){
   if(($v['confirmation']??null)!=='УДАЛИТЬ ПРОФИЛЬ')fail(422,'Подтверди удаление профиля.');
   throttle($db,'login');if(!kf_rate_allow($db,'delete-profile',(string)$a['id'],8,900)){header('Retry-After: 900');fail(429,'Слишком много попыток.');}$password=passwordInput($v['password']??null);
   kf_world_schema($db);$db->beginTransaction();
   $world=kf_world_row($db);
   $q=$db->prepare('SELECT password_hash FROM kf_accounts WHERE id=? FOR UPDATE');$q->execute([$a['id']]);$hash=$q->fetchColumn();
   if(!$hash||!password_verify($password,$hash)){$db->rollBack();fail(401,'Неверный пароль.');}
   if($world){$w=json_decode($world['world_json'],true,512,JSON_THROW_ON_ERROR);kf_release_manager($w,(string)$a['id']);unset($w['managers'][(string)$a['id']]);$other=$db->prepare('SELECT COUNT(*) FROM kf_accounts WHERE id<>?');$other->execute([$a['id']]);if((int)$other->fetchColumn()===0)$w=kf_reset_shared_world($w);$q=$db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1');$q->execute([kf_world_payload($w)]);}
   $q=$db->prepare('DELETE FROM kf_career_credits WHERE account_id=?');$q->execute([$a['id']]);
   $db->prepare('DELETE FROM kf_device_logins WHERE account_id=?')->execute([$a['id']]);
   $q=$db->prepare('DELETE FROM kf_accounts WHERE id=?');$q->execute([$a['id']]);$db->commit();
   $_SESSION=[];setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_destroy();reply(200,['ok'=>true]);
 }
 if(in_array($action,['save','reset-career','rename-login'],true))fail(409,'Локальная карьера архивирована. Открой единый серверный сезон.');
 if($action==='reset-career'){
   $rev=$v['revision']??null;if(!is_int($rev)||$rev<1||($v['confirm']??null)!=='reset-career')fail(422,'Требуется подтверждение сброса.');
   $db->beginTransaction();$q=$db->prepare('SELECT career_json,revision FROM kf_accounts WHERE id=? FOR UPDATE');$q->execute([$a['id']]);$row=$q->fetch();
   if(!$row||(int)$row['revision']!==$rev){$db->rollBack();fail(409,'Карьера изменена на другом устройстве.');}
   $old=json_decode($row['career_json'],true,512,JSON_THROW_ON_ERROR);if(empty($old['ownership'])||!empty($old['pendingMatch'])){$db->rollBack();fail(422,'Нет клуба или матч не завершён.');}
   $clean=['schema'=>8,'manager'=>$old['manager'],'club'=>null,'selected'=>null,'ownership'=>null,'crests'=>(object)[],'customLogos'=>(object)[],'crestOperations'=>[],'draft'=>null];
   $q=$db->prepare('UPDATE kf_accounts SET career_json=?,revision=revision+1 WHERE id=? AND revision=?');$q->execute([json_encode($clean,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$a['id'],$rev]);
   $q=$db->prepare('DELETE FROM kf_career_credits WHERE account_id=?');$q->execute([$a['id']]);$db->commit();reply(200,['ok'=>true,'revision'=>$rev+1]);
 }
 if($action==='rename-login'){
   throttle($db,'login');$login=loginName($v['login']??null);$password=passwordInput($v['password']??null);
   $rev=$v['revision']??null;if(!is_int($rev)||$rev<1)fail(422,'Некорректная версия сохранения.');
   if($login===$a['login'])fail(422,'Логин не изменён.');
   $q=$db->prepare('SELECT password_hash FROM kf_accounts WHERE id=?');$q->execute([$a['id']]);$hash=$q->fetchColumn();if(!$hash||!password_verify($password,$hash))fail(401,'Неверный пароль.');
   $career=careerJson($v['career']??null);
   $before=json_decode($a['career_json'],true,512,JSON_THROW_ON_ERROR);$after=json_decode($career,true,512,JSON_THROW_ON_ERROR);kf_validate_credits($db,(string)$a['id'],$after,$before);
   $balance=$before['wallet']['balance']??null;$nextBalance=$after['wallet']['balance']??null;
   if(!is_int($balance)||$balance<100||$nextBalance!==$balance-100||($after['careerJournal']['actions'][count($after['careerJournal']['actions']??[])-1]['type']??null)!=='login-fee')fail(422,'Некорректная оплата смены логина.');
   try{$q=$db->prepare('UPDATE kf_accounts SET login=?,career_json=?,revision=revision+1 WHERE id=? AND revision=?');$q->execute([$login,$career,$a['id'],$rev]);}catch(PDOException $e){if($e->getCode()==='23000')fail(409,'Этот логин занят.');throw $e;}
   if($q->rowCount()!==1)fail(409,'Карьера изменена на другом устройстве.');
   reply(200,['ok'=>true,'revision'=>$rev+1]);
 }
 if($action==='save'){
   $rev=$v['revision']??null;if(!is_int($rev)||$rev<1)fail(422,'Некорректная версия сохранения.');
   $career=careerJson($v['career']??null);kf_validate_credits($db,(string)$a['id'],json_decode($career,true,512,JSON_THROW_ON_ERROR),json_decode($a['career_json'],true,512,JSON_THROW_ON_ERROR));
   $q=$db->prepare('UPDATE kf_accounts SET career_json=?,revision=revision+1 WHERE id=? AND revision=?');$q->execute([$career,$a['id'],$rev]);
   if($q->rowCount()!==1)fail(409,'Карьера изменена на другом устройстве. Сохранение не перезаписано.');
   reply(200,['ok'=>true,'revision'=>$rev+1]);
 }
 if($action==='logout'){kf_device_forget($db);$_SESSION=[];setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_destroy();reply(200,['ok'=>true]);}
 fail(404,'Неизвестная операция.');
}catch(DomainException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fail(422,$e->getMessage());}catch(JsonException $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fail(400,'Некорректный JSON.');}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('KHAIB account API: '.get_class($e));fail(503,'Сервер аккаунтов временно недоступен.');}
