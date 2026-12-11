<?php
declare(strict_types=1);
require __DIR__.'/../../public/api/requisites-lib.php';
function expect_req(bool $test,string $msg):void{if(!$test)throw new RuntimeException($msg);}
function req_rejected(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected validation failure');}
$sample=['name'=>'Тестовый Исполнитель','inn'=>'123456789047','email'=>'demo@example.org','phone'=>'8 (999) 000-00-00','address'=>'','postal'=>'Пример почтового адреса'];
expect_req(kf_req_validate($sample)['phone']==='+79990000000','normalize phone');
foreach(['inn'=>'123456789000','name'=>'<img src=x>','postal'=>'', 'phone'=>"89000000000\nX:",'email'=>'a@b','address'=>'<script>'] as $k=>$v)req_rejected(fn()=>kf_req_validate([$k=>$v]+$sample));
expect_req(kf_req_parse_seed(str_repeat('<dt>test</dt><dd>other</dd>',7))===null,'only pinned, owner-approved data');
expect_req(kf_req_public(['published'=>false,'fields'=>$sample])===[],'no unpublished data');
if(in_array('sqlite',PDO::getAvailableDrivers(),true)){
 $db=new PDO('sqlite::memory:');$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
 $db->exec('CREATE TABLE kf_public_requisites(id INTEGER PRIMARY KEY,revision INTEGER NOT NULL,published INTEGER NOT NULL,details TEXT NOT NULL,changed_at INTEGER NOT NULL)');
 expect_req(kf_req_read($db)['revision']===0,'new installation');
 kf_req_save($db,0,'publish',$sample);$r=kf_req_read($db);expect_req($r['revision']===1&&kf_req_public($r)['email']===$sample['email'],'publish');
 req_rejected(fn()=>kf_req_save($db,0,'publish',$sample));
 $sample['email']='owner@example.org';kf_req_save($db,1,'publish',$sample);
 req_rejected(fn()=>kf_req_save($db,1,'withdraw',[]));
 kf_req_save($db,2,'withdraw',[]);$r=kf_req_read($db,true);
 expect_req(kf_req_public($r)===[]&&$r['fields']['email']===$sample['email']&&$r['revision']===3,'withdraw hides data without reimport');
 kf_req_save($db,3,'publish',$sample);expect_req(kf_req_read($db)['published'],'republish');
}
echo "PASS requisites validation, revisions, publication and withdrawal\n";