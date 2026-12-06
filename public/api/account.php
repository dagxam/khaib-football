<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
function reply(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function fail(int $status,string $msg): void {reply($status,['ok'=>false,'error'=>$msg]);}
function db(): PDO {
 $path=dirname(__DIR__,2).'/khaib-football-db.php';
 if(!is_file($path))throw new RuntimeException('configuration_missing');
 $c=require $path;
 if(!is_array($c)||!isset($c['host'],$c['database'],$c['user'],$c['password']))throw new RuntimeException('configuration_invalid');
 return new PDO('mysql:host='.$c['host'].';port='.(int)($c['port']??3306).';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_TIMEOUT=>5]);
}
function loginName($v): string {if(!is_string($v)||!preg_match('/^[a-zа-яё0-9_.-]{3,32}$/u',$v))fail(422,'Некорректный логин.');return $v;}
function passwordInput($v): string {if(!is_string($v)||strlen($v)<10||strlen($v)>72||strpos($v,"\0")!==false)fail(422,'Пароль: 10–72 байта.');return $v;}
function careerJson($v): string {
 if(!is_array($v)||($v['schema']??null)!==8||!is_array($v['ownership']??null)||!is_array($v['manager']??null))fail(422,'Некорректное сохранение демокарьеры.');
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
function userData(array $a): array {return ['id'=>(string)$a['id'],'login'=>$a['login'],'revision'=>(int)$a['revision'],'career'=>json_decode($a['career_json'],true,512,JSON_THROW_ON_ERROR)];}
function establish(string $id): void {session_regenerate_id(true);$_SESSION=['uid'=>$id,'csrf'=>bin2hex(random_bytes(32))];}
$action=$_GET['action']??'health';
if($action==='health'&&($_SERVER['REQUEST_METHOD']??'GET')==='GET'){
 if(!is_file(dirname(__DIR__,2).'/khaib-football-db.php'))reply(200,['ok'=>true,'protocol'=>1,'mode'=>'setup']);
 try{$db=db();$db->query('SELECT id FROM kf_accounts LIMIT 0');$db->query('SELECT bucket FROM kf_auth_limits LIMIT 0');reply(200,['ok'=>true,'protocol'=>1,'mode'=>'ready']);}catch(Throwable $e){reply(200,['ok'=>true,'protocol'=>1,'mode'=>'unavailable']);}
}
try {
 $db=db();ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
 session_name('__Host-kf_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();
 $method=$_SERVER['REQUEST_METHOD']??'GET';
 if($action==='me'&&$method==='GET'){if(empty($_SESSION['uid']))reply(200,['ok'=>true,'user'=>null]);reply(200,['ok'=>true,'user'=>userData(account($db)),'csrf'=>$_SESSION['csrf']]);}
 if($method!=='POST')fail(405,'Метод не поддерживается.');
 if(($_SERVER['HTTP_ORIGIN']??'')!=='https://football.khaib.ru'||stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)fail(403,'Запрос отклонён.');
 if((int)($_SERVER['CONTENT_LENGTH']??0)>2300000)fail(413,'Запрос слишком большой.');
 $input=file_get_contents('php://input',false,null,0,2300001);if(strlen($input)>2300000)fail(413,'Запрос слишком большой.');
 $v=json_decode($input,true,512,JSON_THROW_ON_ERROR);if(!is_array($v))fail(400,'Некорректный запрос.');
 if($action==='register'){
   throttle($db,'register');$login=loginName($v['login']??null);$password=passwordInput($v['password']??null);$career=careerJson($v['career']??null);
   $hash=password_hash($password,PASSWORD_DEFAULT);if(!$hash)throw new RuntimeException('hash');
   try{$q=$db->prepare('INSERT INTO kf_accounts(login,password_hash,career_json) VALUES(?,?,?)');$q->execute([$login,$hash,$career]);}catch(PDOException $e){if($e->getCode()==='23000')fail(409,'Этот логин занят.');throw $e;}
   establish((string)$db->lastInsertId());reply(201,['ok'=>true,'user'=>userData(account($db)),'csrf'=>$_SESSION['csrf']]);
 }
 if($action==='login'){
   throttle($db,'login');$login=loginName($v['login']??null);$password=passwordInput($v['password']??null);
   $q=$db->prepare('SELECT id,password_hash FROM kf_accounts WHERE login=?');$q->execute([$login]);$a=$q->fetch();
   $hash=$a['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
   if(!password_verify($password,$hash)||!$a)fail(401,'Неверный логин или пароль.');
   establish((string)$a['id']);reply(200,['ok'=>true,'user'=>userData(account($db)),'csrf'=>$_SESSION['csrf']]);
 }
 $a=account($db);
 if(!is_string($v['csrf']??null)||!hash_equals($_SESSION['csrf']??'', $v['csrf']))fail(403,'Сессия устарела.');
 if($action==='rename-login'){
   throttle($db,'login');$login=loginName($v['login']??null);$password=passwordInput($v['password']??null);
   $rev=$v['revision']??null;if(!is_int($rev)||$rev<1)fail(422,'Некорректная версия сохранения.');
   if($login===$a['login'])fail(422,'Логин не изменён.');
   $q=$db->prepare('SELECT password_hash FROM kf_accounts WHERE id=?');$q->execute([$a['id']]);$hash=$q->fetchColumn();if(!$hash||!password_verify($password,$hash))fail(401,'Неверный пароль.');
   $career=careerJson($v['career']??null);
   $before=json_decode($a['career_json'],true,512,JSON_THROW_ON_ERROR);$after=json_decode($career,true,512,JSON_THROW_ON_ERROR);
   $balance=$before['wallet']['balance']??null;$nextBalance=$after['wallet']['balance']??null;
   if(!is_int($balance)||$balance<100||$nextBalance!==$balance-100||($after['careerJournal']['actions'][count($after['careerJournal']['actions']??[])-1]['type']??null)!=='login-fee')fail(422,'Некорректная оплата смены логина.');
   try{$q=$db->prepare('UPDATE kf_accounts SET login=?,career_json=?,revision=revision+1 WHERE id=? AND revision=?');$q->execute([$login,$career,$a['id'],$rev]);}catch(PDOException $e){if($e->getCode()==='23000')fail(409,'Этот логин занят.');throw $e;}
   if($q->rowCount()!==1)fail(409,'Карьера изменена на другом устройстве.');
   reply(200,['ok'=>true,'revision'=>$rev+1]);
 }
 if($action==='save'){
   $rev=$v['revision']??null;if(!is_int($rev)||$rev<1)fail(422,'Некорректная версия сохранения.');
   $career=careerJson($v['career']??null);
   $q=$db->prepare('UPDATE kf_accounts SET career_json=?,revision=revision+1 WHERE id=? AND revision=?');$q->execute([$career,$a['id'],$rev]);
   if($q->rowCount()!==1)fail(409,'Карьера изменена на другом устройстве. Сохранение не перезаписано.');
   reply(200,['ok'=>true,'revision'=>$rev+1]);
 }
 if($action==='logout'){$_SESSION=[];setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_destroy();reply(200,['ok'=>true]);}
 fail(404,'Неизвестная операция.');
}catch(JsonException $e){fail(400,'Некорректный JSON.');}catch(Throwable $e){error_log('KHAIB account API: '.get_class($e));fail(503,'Сервер аккаунтов временно недоступен.');}
