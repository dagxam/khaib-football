<?php
declare(strict_types=1);
require __DIR__.'/../../public/api/requisites-lib.php';
function expect_req(bool $test,string $msg):void{if(!$test)throw new RuntimeException($msg);}
function req_rejected(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected validation failure');}
$sample=['name'=>'Тестовый Исполнитель','inn'=>'123456789047','email'=>'demo@example.org','phone'=>'8 (999) 000-00-00','address'=>'','postal'=>'Пример почтового адреса'];
expect_req(kf_req_validate($sample)['phone']==='+79990000000','normalize phone');
foreach(['inn'=>'123456789000','name'=>'<img src=x>','postal'=>'', 'phone'=>"89000000000\nX:",'email'=>'a@b','address'=>'<script>'] as $k=>$v)req_rejected(fn()=>kf_req_validate([$k=>$v]+$sample));
foreach(['index.html','online.html','manager-register.html','assets/online.js','assets/app.js'] as $name){
 $source=file_get_contents(__DIR__.'/../../public/'.$name);
 expect_req(!preg_match('/requisites|kf-req-|Реквизиты/iu',$source),'player-facing link: '.$name);
}
foreach(['requisites.php','api/requisites.php'] as $name){
 $page=file_get_contents(__DIR__.'/../../public/'.$name);
 expect_req(!preg_match('/kf_req_read|kf_req_public|kf_db\(|data-field=|urovia/i',$page),'no public access: '.$name);
}
expect_req(!function_exists('kf_req_seed')&&!function_exists('kf_req_public'),'no seed or public accessors');
if(in_array('sqlite',PDO::getAvailableDrivers(),true)){
 $db=new PDO('sqlite::memory:');$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
 $db->exec('CREATE TABLE kf_public_requisites(id INTEGER PRIMARY KEY,revision INTEGER NOT NULL,published INTEGER NOT NULL,details TEXT NOT NULL,changed_at INTEGER NOT NULL)');
 expect_req(kf_req_read($db)['revision']===0,'new installation');
 kf_req_save($db,0,'save',$sample);
 $db->exec('UPDATE kf_public_requisites SET published=1 WHERE id=1');
 $r=kf_req_read($db);
 expect_req($r['revision']===2&&$r['fields']['email']===$sample['email'],'preserve private fields after v208');
 expect_req((int)$db->query('SELECT published FROM kf_public_requisites')->fetchColumn()===0,'retire published flag');
 expect_req(kf_req_read($db)===$r,'idempotent upgrade');
 foreach(['publish','withdraw'] as $op)req_rejected(fn()=>kf_req_save($db,2,$op,$sample));
 req_rejected(fn()=>kf_req_save($db,0,'save',$sample));
 req_rejected(fn()=>kf_req_save($db,1,'save',$sample));
 $sample['email']='owner@example.org';kf_req_save($db,2,'save',$sample);
 expect_req(kf_req_read($db)['fields']['email']===$sample['email'],'admin update');
 expect_req((int)$db->query('SELECT published FROM kf_public_requisites')->fetchColumn()===0,'private after update');
}
echo "PASS admin-only seller details, migration, validation and stale clients\n";
