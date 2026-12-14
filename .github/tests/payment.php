<?php
define('KF_WORLD_TEST',true);require __DIR__.'/../../public/api/world.php';require __DIR__.'/../../public/api/payment-lib.php';
function verify($v,$msg){if(!$v)throw new RuntimeException($msg);}
$o=['id'=>'order1','provider_id'=>'pid','rub'=>199,'mode'=>'test'];
$p=['id'=>'pid','amount'=>['value'=>'199.00','currency'=>'RUB'],'metadata'=>['order'=>'order1'],'test'=>true,'paid'=>true,'status'=>'succeeded','confirmation'=>['confirmation_url'=>'https://yoomoney.ru/checkout']];
verify(kf_payment_matches($o,$p),'valid payment');
foreach([['amount'=>['value'=>'1.00','currency'=>'RUB']],['test'=>false],['metadata'=>['order'=>'other']],['id'=>'other']] as $bad)verify(!kf_payment_matches($o,array_replace($p,$bad)),'reject mismatch');
verify(kf_payment_url($p)==='https://yoomoney.ru/checkout','trusted URL');
verify(kf_payment_url(['confirmation'=>['confirmation_url'=>'https://yoomoney.ru.evil.example']])===null,'reject foreign URL');
verify(kf_payment_url(['confirmation'=>['confirmation_url'=>'http://yoomoney.ru']])===null,'reject insecure URL');
echo "PASS payment amount, currency, order, mode and redirect validation\n";
$world=kf_init('purchase-target');kf_store_init($world);kf_enable_shared_career($world);
$uid='4103';$club='kf-5-01';kf_claim($world,$uid,$club);
$order=['account_id'=>$uid,'kc'=>500,'request_json'=>json_encode(['metadata'=>['club'=>$club],'_receiptEmail'=>'receipt@example.org'])];
verify(kf_payment_target($world,$order)===$club,'correct club');
verify(!isset(kf_payment_body($order)['_receiptEmail']),'NPD address stays on the server');
kf_release_manager($world,$uid);kf_claim($world,$uid,'kf-5-02');
verify(kf_payment_target($world,$order)===null,'no transfer of payments to another club');
echo "PASS club binding and private receipt address\n";

// A hired manager may top up the club, while a coach cannot buy club KC.
$managerWorld=kf_init('manager-payment-target');kf_store_init($managerWorld);kf_enable_shared_career($managerWorld);
$owner='4103';$manager='4104';$managerClub='kf-5-03';kf_claim($managerWorld,$owner,$managerClub);
$managerWorld['employees'][$managerClub]['manager']=['uid'=>$manager,'login'=>'Manager','role'=>'manager','salaryKC'=>20,'target'=>5,'seasons'=>1];
$managerOrder=['account_id'=>$manager,'kc'=>500,'request_json'=>json_encode(['metadata'=>['club'=>$managerClub,'target'=>'club']])];
verify(kf_payment_target($managerWorld,$managerOrder)===$managerClub,'manager may top up assigned club');
verify(kf_store_public($managerWorld,$manager)['canTopUp']===true,'manager top-up permission exposed');
$managerWorld['employees'][$managerClub]['manager']['role']='coach';
verify(kf_payment_target($managerWorld,$managerOrder)===null,'coach cannot top up club wallet');
verify(kf_store_public($managerWorld,$manager)['canTopUp']===false,'coach top-up permission hidden');
echo "PASS manager and president club-wallet permissions; coach club top-up rejected\n";


$tiers=kf_economy([])['packages'];verify(count($tiers)===7,'seven tiers');
$legacy=['economy'=>['packages'=>array_slice($tiers,0,4)]];$legacy['economy']['packages'][0]['rub']=89;
verify(count(kf_economy($legacy)['packages'])===7&&kf_kc_quote(kf_economy($legacy)['packages'],500)['rub']===89,'legacy price');
$last=0;
for($n=500;$n<=100000;$n++){
 $pack=kf_kc_quote($tiers,$n);verify($pack['kc']===$n&&$pack['rub']>=$last,'monotonic amount');
 $last=$pack['rub'];
}
foreach($tiers as $tier)verify(kf_kc_purchase([],["package"=>$tier["id"]]+$tier)===$tier,'exact tier');
verify(kf_kc_quote($tiers,501)['rub']===100&&kf_kc_quote($tiers,850)['rub']===149&&$last===11990,'rounding & maximum');
foreach([499,0,-1,100001,1000000,'100000',true,null,500.5] as $n){try{kf_kc_quote($tiers,$n);throw new RuntimeException('invalid amount accepted');}catch(DomainException $e){}}
foreach([['kc'=>100000,'package'=>'legend','rub'=>99],['kc'=>100000,'package'=>'starter','rub'=>11990],['kc'=>501,'package'=>'custom','rub'=>99]] as $v){try{kf_kc_purchase([],$v);throw new RuntimeException('tampered price');}catch(DomainException $e){}}
echo "PASS 99501 integer amounts, 7 presets, ceiling, migration, price tampering and purchase limit
";

// Exercise the existing settlement code without external API calls or a real order.
// SQLite serializes writes differently, so this checks replay and rollback, not MySQL locking.
if(in_array('sqlite',PDO::getAvailableDrivers(),true)){
 class KfPaymentTestDb extends PDO {
  public function __construct(){
   parent::__construct('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  }
  public function query(string $sql,?int $fetchMode=null,mixed ...$args): PDOStatement|false {
   return parent::query(str_replace([' FOR UPDATE','OCTET_LENGTH(world_json)'],['','length(CAST(world_json AS BLOB))'],$sql));
  }
  public function prepare(string $sql,array $opts=[]): PDOStatement|false {
   return parent::prepare(str_replace([' FOR UPDATE','NOW()'],['','CURRENT_TIMESTAMP'],$sql),$opts);
  }
 }
 $db=new KfPaymentTestDb();
 $db->exec("CREATE TABLE kf_online_world(id INTEGER PRIMARY KEY, version INTEGER, world_json TEXT);
 CREATE TABLE kf_accounts(id INTEGER PRIMARY KEY);
 CREATE TABLE kf_payment_orders(id TEXT PRIMARY KEY, account_id INTEGER, provider_id TEXT, kc INTEGER, rub INTEGER, mode TEXT, status TEXT, request_json TEXT, credited_at TEXT, updated_at TEXT);
 INSERT INTO kf_accounts VALUES(4103);");
 $target='kf-5-02';$world['wallets'][$target]=700;
 $db->prepare('INSERT INTO kf_online_world VALUES(1,1,?)')->execute([kf_world_payload($world)]);
 $db->prepare("INSERT INTO kf_payment_orders VALUES('order1',4103,'pid',100000,11990,'live','pending',?,NULL,NULL)")->execute([json_encode(['metadata'=>['club'=>$target]])]);
 $row=kf_payment_order($db,'order1');$event=$p;$event['test']=false;$event['amount']['value']='11990.00';
 verify(kf_payment_settle($db,$row,array_replace($event,['status'=>'pending']))['status']==='pending','no early credit');
 try{kf_payment_settle($db,$row,array_replace($event,['paid'=>false]));throw new LogicException('unpaid accepted');}catch(RuntimeException $e){verify(!$db->inTransaction(),'unpaid rollback');}
 $db->exec("CREATE TRIGGER failed_write BEFORE UPDATE ON kf_payment_orders BEGIN SELECT RAISE(ABORT,'write failure'); END");
 try{kf_payment_settle($db,$row,$event);throw new LogicException('missing write failure');}catch(PDOException $e){verify((int)kf_world_row($db,false)['version']===1,'failed order rolls back wallet');}
 $db->exec('DROP TRIGGER failed_write');
 foreach([1,2,3] as $i)verify(kf_payment_settle($db,$row,$event)['status']==='credited','settled');
 $saved=kf_world_row($db,false);
 verify((int)$saved['version']===2&&kf_balance(json_decode($saved['world_json'],true),$target)===100700,'one credit despite repeated events');
 echo "PASS unpaid, rollback and triple notification to a single club wallet\n";
 // Personal wallet purchases use the same verified YooKassa order, but credit the manager's salary balance.
 $db->exec("INSERT INTO kf_accounts VALUES(4104)");
 $personalWorld=kf_init('personal-wallet-payment');kf_store_init($personalWorld);kf_manager_ensure($personalWorld,'4104');$personalWorld['managers']['4104']['wallet']=845;
 $db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1')->execute([kf_world_payload($personalWorld)]);
 $personalBody=['metadata'=>['order'=>'order2','target'=>'personal','rate'=>'5','units'=>'25000']];
 $db->prepare("INSERT INTO kf_payment_orders VALUES('order2',4104,'pid2',5000,999,'live','pending',?,NULL,NULL)")->execute([json_encode($personalBody)]);
 $personalOrder=kf_payment_order($db,'order2');$personalEvent=array_replace($event,['id'=>'pid2','amount'=>['value'=>'999.00','currency'=>'RUB'],'metadata'=>['order'=>'order2']]);
 $personalPublic=kf_payment_public($personalOrder+['created_at'=>'2026-12-14 00:00:00','confirmation_url'=>null]);verify($personalPublic['amount']===25000&&$personalPublic['unit']==='ед.','personal payment display amount');
 verify(kf_payment_settle($db,$personalOrder,$personalEvent)['status']==='credited','personal wallet credited');
 $personalSaved=json_decode(kf_world_row($db,false)['world_json'],true);
 verify($personalSaved['managers']['4104']['wallet']===25845,'personal salary wallet amount');
 verify(kf_payment_settle($db,$personalOrder,$personalEvent)['status']==='credited','personal payment replay');
 $personalSaved=json_decode(kf_world_row($db,false)['world_json'],true);
 verify($personalSaved['managers']['4104']['wallet']===25845,'personal wallet not double credited');
 echo "PASS personal salary wallet credit, public amount and idempotent settlement\n";

}


