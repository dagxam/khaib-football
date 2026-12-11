<?php
require __DIR__.'/../../public/api/db-bootstrap.php';
if(in_array('sqlite',PDO::getAvailableDrivers(),true)){
 session_start();$db=new PDO('sqlite::memory:');$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
 $db->exec('CREATE TABLE kf_accounts (id INTEGER PRIMARY KEY);INSERT INTO kf_accounts VALUES (17),(18);CREATE TABLE kf_device_logins (digest TEXT PRIMARY KEY,account_id INTEGER,expires INTEGER)');
 kf_device_remember($db,'17');ck(!kf_device_token(),'web remains session only');
 $_SERVER['HTTP_X_KHAIB_DESKTOP']='1';kf_device_remember($db,'17');$old=kf_device_token();
 ck(strlen($old)===64&&$db->query('SELECT digest FROM kf_device_logins')->fetchColumn()===hash('sha256',$old),'hashed only');
 $_SESSION=[];ck(kf_device_session($db)&&$_SESSION['uid']==='17','restore after closing app');
 $_SESSION['issuedAt']-=604801;ck(kf_device_session($db)&&$_SESSION['uid']==='17','renew after a week');
 kf_device_remember($db,'18');$new=kf_device_token();$_SESSION=[];$_COOKIE['__Host-kf_device']=$old;
 ck(!kf_device_session($db),'switch revokes old token');$_COOKIE['__Host-kf_device']=$new;ck(kf_device_session($db)&&$_SESSION['uid']==='18','switch');
 kf_device_forget($db);$_SESSION=[];$_COOKIE['__Host-kf_device']=$new;ck(!kf_device_session($db),'logout revokes replay');
 kf_device_remember($db,'17');$db->exec('UPDATE kf_device_logins SET expires=1');ck(!kf_device_session($db),'expired');
 session_destroy();
}
function ck($v,$m){if(!$v)throw new RuntimeException($m);}
ck(function_exists('kf_db'),'shared connection');ck(function_exists('kf_config_path'),'private configuration resolver');$src=file_get_contents(__DIR__.'/../../public/api/db-bootstrap.php');ck(strpos($src,"['khaib-football-db-v2.php','khaib-football-db.php']")!==false,'new private filename takes precedence');ck(kf_db_reason(new RuntimeException('configuration_missing'))==='configuration_missing','missing config');ck(kf_db_reason(new RuntimeException('secret value'))==='server_error','no secrets');$e=new PDOException('secret');$e->errorInfo=['HY000',1045,'secret'];ck(kf_db_reason($e)==='authentication_denied','auth diagnosis');$e->errorInfo=['HY000',1044,'secret'];ck(kf_db_reason($e)==='database_permission','database permission diagnosis');$e->errorInfo=['HY000',1130,'secret'];ck(kf_db_reason($e)==='host_denied','host diagnosis');$e->errorInfo=['HY000',1142,'secret'];ck(kf_db_reason($e)==='schema_permission','DDL diagnosis');$h=file_get_contents(__DIR__.'/../../public/admin.html');ck(strpos($h,'assets/update.js?v=development')!==false&&strpos($h,'id="update"')!==false&&strpos($h,'id="reload"')!==false,'admin updater');echo "PASS shared configuration diagnostics and admin updater\n";

require __DIR__.'/requisites.php';

$large=['title'=>str_repeat('Футбол',145000)];
if(json_decode(kf_world_payload($large),true,512,JSON_THROW_ON_ERROR)!==$large)throw new RuntimeException('large world round trip');
try{kf_world_payload(['data'=>str_repeat('x',16777216)]);throw new LogicException('capacity check missing');}
catch(RuntimeException $e){if($e->getMessage()!=='world_capacity')throw $e;}
if(in_array('sqlite',PDO::getAvailableDrivers(),true)){
 $db->sqliteCreateFunction('OCTET_LENGTH','strlen',1);
 $db->exec('CREATE TABLE kf_online_world(id INTEGER PRIMARY KEY,version INTEGER,world_json TEXT)');
 $q=$db->prepare('INSERT INTO kf_online_world VALUES(1,7,?)');$q->execute([kf_world_payload($large)]);
 $row=kf_world_row($db,false);
 if($row['version']!=7||json_decode($row['world_json'],true)!==$large)throw new RuntimeException('large row');
}
echo "PASS large UTF-8 snapshot and database capacity guard\n";
