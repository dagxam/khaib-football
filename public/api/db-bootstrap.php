<?php
declare(strict_types=1);
// Configuration stays outside the public document root. Never accept credentials from HTTP.
function kf_config_path(): ?string {
 $root=dirname(__DIR__,2);
 foreach(['khaib-football-db-v2.php','khaib-football-db.php'] as $name){
  $path=$root.'/'.$name;clearstatcache(true,$path);
  if(is_file($path))return $path;
 }
 return null;
}
function kf_config(): array {
 $path=kf_config_path();
 if($path!==null){if(function_exists('opcache_invalidate'))@opcache_invalidate($path,true);$c=require $path;}else{
  $host=getenv('KF_DB_HOST');$name=getenv('KF_DB_NAME');$user=getenv('KF_DB_USER');$password=getenv('KF_DB_PASSWORD');
  if($host===false||$name===false||$user===false||$password===false)throw new RuntimeException('configuration_missing');
  $c=['host'=>$host,'database'=>$name,'user'=>$user,'password'=>$password,'port'=>getenv('KF_DB_PORT')?:3306];
 }
 if(!is_array($c)||!isset($c['host'],$c['database'],$c['user'],$c['password'])||!is_string($c['host'])||!is_string($c['database'])||!is_string($c['user'])||!is_string($c['password'])||$c['host']===''||$c['database']===''||$c['user']===''||preg_match('/[;\x00-\x1f]/',$c['host'].$c['database'])||!preg_match('/^[a-zA-Z0-9_-]+$/D',$c['database']))throw new RuntimeException('configuration_invalid');
 $port=filter_var($c['port']??3306,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);if($port===false)throw new RuntimeException('configuration_invalid');$c['port']=$port;
 return $c;
}
function kf_db(): PDO {$c=kf_config();$hosts=$c['host']==='shared-29.smartape.ru'&&$c['port']===3306?['localhost',$c['host']]:[$c['host']];$last=null;foreach($hosts as $host){try{return new PDO('mysql:host='.$host.';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_TIMEOUT=>3]);}catch(PDOException $e){$last=$e;}}throw $last;}
function kf_ensure_table(PDO $db,string $name,string $ddl): void {
 try{$db->query('SELECT 1 FROM '.$name.' LIMIT 0');}
 catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;$db->exec($ddl);}
}
function kf_account_schema(PDO $db): void {
 kf_ensure_table($db,'kf_accounts','CREATE TABLE IF NOT EXISTS kf_accounts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,login VARCHAR(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,career_json MEDIUMTEXT NOT NULL,revision INT UNSIGNED NOT NULL DEFAULT 1,created_at DATETIME NULL DEFAULT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 kf_ensure_table($db,'kf_device_logins','CREATE TABLE IF NOT EXISTS kf_device_logins (digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,account_id BIGINT UNSIGNED NOT NULL,expires BIGINT UNSIGNED NOT NULL,KEY(account_id),KEY(expires)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 kf_ensure_table($db,'kf_auth_limits','CREATE TABLE IF NOT EXISTS kf_auth_limits (bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,window_no BIGINT UNSIGNED NOT NULL,attempts INT UNSIGNED NOT NULL,PRIMARY KEY(bucket,window_no),KEY(window_no)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
function kf_admin_schema(PDO $db): void {kf_ensure_table($db,'kf_admin_auth','CREATE TABLE IF NOT EXISTS kf_admin_auth (id TINYINT UNSIGNED PRIMARY KEY,password_hash VARCHAR(255) NOT NULL,epoch INT UNSIGNED NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');}
// A native libmysql prepared-result buffer can silently truncate a MEDIUMTEXT at 1 MiB.
// Use the text protocol only for these fixed queries (no input), restore PDO mode
// immediately, and validate byte length before any JSON decoding or world writes.
function kf_world_row(PDO $db,bool $lock=true): array|false {
 $sql='SELECT version,OCTET_LENGTH(world_json) AS bytes,world_json FROM kf_online_world WHERE id=1'.($lock?' FOR UPDATE':'');
 $native=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'&&!$db->getAttribute(PDO::ATTR_EMULATE_PREPARES);
 if($native)$db->setAttribute(PDO::ATTR_EMULATE_PREPARES,true);
 try{$row=$db->query($sql)->fetch(PDO::FETCH_ASSOC);}
 finally{if($native)$db->setAttribute(PDO::ATTR_EMULATE_PREPARES,false);}
 if(!$row)return false;
 $size=(int)$row['bytes'];
 if(strlen($row['world_json'])!==$size){
  // Fetch byte slices rather than character slices. Never stitch different versions.
  $raw='';$version=(int)$row['version'];
  for($offset=0;$offset<$size;$offset+=524288){
   $pos=$offset+1;
   $part=$db->query("SELECT SUBSTRING(CAST(world_json AS BINARY),$pos,524288) FROM kf_online_world WHERE id=1 AND version=$version".($lock?' FOR UPDATE':''))->fetchColumn();
   if(!is_string($part)||strlen($part)!==min(524288,$size-$offset))throw new RuntimeException('incomplete_world_read');
   $raw.=$part;
  }
  $row['world_json']=$raw;
 }
 if($size===0||strlen($row['world_json'])!==$size)throw new RuntimeException('incomplete_world_read');
 return $row;
}
function kf_world_snapshot(PDO $db): array|false {
 try{return kf_world_row($db,false);}
 catch(RuntimeException $e){if($e->getMessage()!=='incomplete_world_read')throw $e;}
 // A concurrent writer may replace the revision during the fallback chunked read.
 return kf_world_row($db,false);
}
function kf_world_payload(array $w): string {
 $data=json_encode($w,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 if(strlen($data)>16777215)throw new RuntimeException('world_capacity');
 return $data;
}


function kf_world_schema(PDO $db): void {kf_ensure_table($db,'kf_online_world','CREATE TABLE IF NOT EXISTS kf_online_world (id TINYINT UNSIGNED NOT NULL PRIMARY KEY,version BIGINT UNSIGNED NOT NULL DEFAULT 1,world_json MEDIUMTEXT NOT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');}
function kf_db_reason(Throwable $e): string {if($e instanceof PDOException){$n=(int)($e->errorInfo[1]??0);if($n===1044)return 'database_permission';if(in_array($n,[1045,1698],true))return 'authentication_denied';if($n===1130)return 'host_denied';if($n===1251||$n===2054)return 'auth_protocol';if(in_array($n,[2002,2003,2005],true))return 'connection_failed';if($n===1049)return 'database_missing';if(in_array($n,[1142,1143,1227],true))return 'schema_permission';return 'connection_or_schema';}if($e instanceof RuntimeException&&in_array($e->getMessage(),['configuration_missing','configuration_invalid'],true))return $e->getMessage();return 'server_error';}
function kf_db_message(string $reason): string {return ['configuration_missing'=>'MySQL не настроена: отсутствует приватный файл подключения.','configuration_invalid'=>'Некорректная конфигурация подключения MySQL.','authentication_denied'=>'MySQL отклонила авторизацию: проверь пользователя, пароль и разрешённый хост (1045/1698).','database_permission'=>'Пользователь MySQL не имеет доступа к выбранной базе (1044).','host_denied'=>'MySQL не разрешает подключение с этого хоста (1130).','auth_protocol'=>'Несовместимый метод авторизации MySQL/PHP.','connection_failed'=>'MySQL недоступна по указанному адресу или порту.','database_missing'=>'Указанная база MySQL не существует.','schema_permission'=>'Недостаточно прав MySQL для создания таблиц.','connection_or_schema'=>'Не удалось подключиться к MySQL или проверить таблицы.','server_error'=>'Внутренняя ошибка сервера.'][$reason]??'MySQL недоступна.';}

// Safe public diagnostics: only numeric driver code and whether the configured target matches the requested new DB endpoint.
function kf_db_diagnostic(Throwable $e): array {$out=[];if($e instanceof PDOException)$out['mysql_code']=(int)($e->errorInfo[1]??0);try{$c=kf_config();$out['configuration_target_matches']=$c['host']==='185.9.147.250'&&$c['port']===3312&&$c['database']==='football'&&$c['user']==='football05';$path=kf_config_path();$out['configuration_source']=$path===null?'environment':(basename($path)==='khaib-football-db-v2.php'?'private_file_v2':'private_file');$out['configuration_fields_match']=['host'=>$c['host']==='185.9.147.250','port'=>$c['port']===3312,'database'=>$c['database']==='football','user'=>$c['user']==='football05'];}catch(Throwable $ignored){}return $out;}

function kf_credit_schema(PDO $db): void {kf_ensure_table($db,'kf_career_credits','CREATE TABLE IF NOT EXISTS kf_career_credits (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,account_id BIGINT UNSIGNED NOT NULL,amount INT UNSIGNED NOT NULL,created_at DATETIME NOT NULL,KEY(account_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');}
function kf_career_credits(PDO $db,string $uid): array {$q=$db->prepare('SELECT id,amount FROM kf_career_credits WHERE account_id=? ORDER BY id');$q->execute([$uid]);return array_map(fn($r)=>['id'=>(string)$r['id'],'amount'=>(int)$r['amount']],$q->fetchAll());}
function kf_credit_actions(array $career): array {$out=[];foreach(($career['careerJournal']['actions']??[]) as $a){if(($a['type']??null)!=='admin-credit')continue;$id=$a['id']??null;$amount=$a['amount']??null;if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,19}$/D',$id)||!is_int($amount)||$amount<1||isset($out[$id]))throw new DomainException('Некорректное начисление KC.');$out[$id]=$amount;}return $out;}
function kf_validate_credits(PDO $db,string $uid,array $career,array $previous=[]): void {$actions=kf_credit_actions($career);$allowed=[];foreach(kf_career_credits($db,$uid) as $g)$allowed[$g['id']]=$g['amount'];foreach($actions as $id=>$amount)if(($allowed[$id]??null)!==$amount)throw new DomainException('Начисление KC не подтверждено сервером.');foreach(kf_credit_actions($previous) as $id=>$amount)if(($actions[$id]??null)!==$amount)throw new DomainException('Нельзя удалить подтверждённое начисление KC.');}

/* Shared request limits, independent of client supplied headers. Existing MySQL table, no schema reset. */
function kf_rate_allow(PDO $db,string $scope,string $identity,int $limit,int $seconds=60): bool {
 $bucket=hash('sha256','rate-v1|'.$scope.'|'.$identity);$window=intdiv(time(),$seconds)*$seconds;
 $q=$db->prepare('INSERT INTO kf_auth_limits(bucket,window_no,attempts) VALUES(?,?,1) ON DUPLICATE KEY UPDATE attempts=LEAST(attempts+1,1000000)');$q->execute([$bucket,$window]);
 $q=$db->prepare('SELECT attempts FROM kf_auth_limits WHERE bucket=? AND window_no=?');$q->execute([$bucket,$window]);$allowed=(int)$q->fetchColumn()<=$limit;
 // Old login counters use a 900-second window number; new counters use Unix seconds.
 if(random_int(1,1000)===1){$q=$db->prepare('DELETE FROM kf_auth_limits WHERE (window_no<1000000000 AND window_no<?) OR (window_no>=1000000000 AND window_no<?) LIMIT 1000');$q->execute([intdiv(time(),900)-96,time()-86400]);}
 return $allowed;
}
function kf_client_ip(): string {$ip=$_SERVER['REMOTE_ADDR']??'';return is_string($ip)&&filter_var($ip,FILTER_VALIDATE_IP)?$ip:'unknown';}
function kf_member_session_valid(array &$session,?int $now=null): bool {
 $now=$now??time();if(!isset($session['uid']))return false;
 if(!is_scalar($session['uid'])||!preg_match('/^[1-9][0-9]{0,19}$/D',(string)$session['uid'])||!is_string($session['csrf']??null)||!preg_match('/^[a-f0-9]{64}$/D',$session['csrf'])){$session=[];return false;}
 // Adopt existing valid sessions without forcing a deployment-wide logout.
 if(!isset($session['issuedAt']))$session['issuedAt']=$now;
 if(!is_int($session['issuedAt'])||$session['issuedAt']>$now||$now-$session['issuedAt']>=604800){$session=[];return false;}return true;
}

// Only the desktop player opts into persistent login. The database never stores the bearer token.
function kf_device_cookie(string $token,int $expires): void {
 setcookie('__Host-kf_device',$token,['expires'=>$expires,'secure'=>true,'httponly'=>true,'path'=>'/','samesite'=>'Lax']);
 if($token==='')unset($_COOKIE['__Host-kf_device']);else $_COOKIE['__Host-kf_device']=$token;
}
function kf_device_token(): string {
 $t=$_COOKIE['__Host-kf_device']??'';
 return is_string($t)&&preg_match('/^[0-9a-f]{64}$/D',$t)?$t:'';
}
function kf_device_forget(PDO $db): void {
 if($t=kf_device_token())$db->prepare('DELETE FROM kf_device_logins WHERE digest=?')->execute([hash('sha256',$t)]);
 if(isset($_COOKIE['__Host-kf_device']))kf_device_cookie('',time()-3600);
}
function kf_device_remember(PDO $db,string $id): void {
 kf_device_forget($db);
 if(($_SERVER['HTTP_X_KHAIB_DESKTOP']??'')!=='1')return;
 $t=bin2hex(random_bytes(32));$until=time()+31536000;
 $db->prepare('DELETE FROM kf_device_logins WHERE expires<=?')->execute([time()]);
 $db->prepare('INSERT INTO kf_device_logins (digest,account_id,expires) VALUES (?,?,?)')->execute([hash('sha256',$t),$id,$until]);
 kf_device_cookie($t,$until);
}
function kf_device_session(PDO $db): bool {
 $prior=$_SESSION;
 $valid=kf_member_session_valid($_SESSION);$token=kf_device_token();
 if(!$token)return $valid;
 if($valid&&($_SESSION['deviceChecked']??0)>time()-86400&&hash_equals($_SESSION['deviceHash']??'',hash('sha256',$token)))return true;
 $hash=hash('sha256',$token);
 $q=$db->prepare('SELECT d.account_id,d.expires FROM kf_device_logins d JOIN kf_accounts a ON a.id=d.account_id WHERE d.digest=? AND d.expires>?');
 $q->execute([$hash,time()]);$row=$q->fetch(PDO::FETCH_ASSOC);
 if(!$row||($valid&&(string)$row['account_id']!==(string)$_SESSION['uid'])){kf_device_cookie('',time()-3600);return $valid;}
 $uid=(string)$row['account_id'];
 if(!$valid){
  if(!session_regenerate_id(true))return false;
  $same=($prior['deviceHash']??null)===$hash&&($prior['uid']??null)===$uid&&preg_match('/^[a-f0-9]{64}$/D',(string)($prior['csrf']??''));
  $_SESSION=['uid'=>$uid,'csrf'=>$same?$prior['csrf']:bin2hex(random_bytes(32)),'issuedAt'=>time()];
 }
 $_SESSION['deviceHash']=$hash;$_SESSION['deviceChecked']=time();
 if((int)$row['expires']<time()+364*86400){
  $until=time()+31536000;$q=$db->prepare('UPDATE kf_device_logins SET expires=? WHERE digest=? AND account_id=?');
  $q->execute([$until,$hash,$uid]);if($q->rowCount())kf_device_cookie($token,$until);
 }
 return true;
}
