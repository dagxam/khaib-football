<?php
declare(strict_types=1);
require_once __DIR__.'/db-bootstrap.php';

const KF_REQ_FIELDS=['name'=>150,'inn'=>12,'address'=>300,'postal'=>300,'phone'=>32,'email'=>200];

function kf_req_validate(array $input): array {
 $values=[];
 foreach(KF_REQ_FIELDS as $k=>$max){
  $s=$input[$k]??'';
  if(!is_string($s)||!preg_match('//u',$s)||preg_match('/[\p{Cc}<>]/u',$s))throw new DomainException('Проверьте текст полей. HTML и управляющие символы запрещены.');
  $s=trim($s);
  if(($k!=='address'&&$s==='')||preg_match_all('/./us',$s)>$max)throw new DomainException('Заполните обязательные поля и проверьте длину текста.');
  $values[$k]=$s;
 }
 if(!preg_match('/^\p{L}[\p{L}\p{M} .\'’\-]+$/uD',$values['name']))throw new DomainException('Укажите ФИО исполнителя.');
 $inn=$values['inn'];
 if(!preg_match('/^[0-9]{12}$/D',$inn)||$inn==='000000000000')throw new DomainException('ИНН самозанятого состоит из 12 цифр.');
 foreach([[7,2,4,10,3,5,9,4,6,8],[3,7,2,4,10,3,5,9,4,6,8]] as $weights){
  $sum=0;foreach($weights as $i=>$w)$sum+=(int)$inn[$i]*$w;
  if($sum%11%10!==(int)$inn[count($weights)])throw new DomainException('Проверьте контрольные цифры ИНН.');
 }
 $tel=preg_replace('/[ ()\-]/','',$values['phone']);
 if(!preg_match('/^(?:\+7|8)[0-9]{10}$/D',$tel))throw new DomainException('Укажите российский номер телефона с +7 или 8.');
 $values['phone']='+7'.substr($tel,-10);
 if(!filter_var($values['email'],FILTER_VALIDATE_EMAIL))throw new DomainException('Проверьте электронную почту.');
 return $values;
}

function kf_req_schema(PDO $db): void {
 kf_ensure_table($db,'kf_public_requisites','CREATE TABLE IF NOT EXISTS kf_public_requisites (id TINYINT PRIMARY KEY, revision INT UNSIGNED NOT NULL, published TINYINT NOT NULL, details TEXT NOT NULL, changed_at BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 // Keep the existing record. Retire the v208 public flag even on an upgrade.
 $db->exec('UPDATE kf_public_requisites SET published=0,revision=revision+1 WHERE id=1 AND published<>0');
}
function kf_req_read(PDO $db): array {
 kf_req_schema($db);
 $row=$db->query('SELECT revision,details,changed_at FROM kf_public_requisites WHERE id=1')->fetch(PDO::FETCH_ASSOC);
 if(!$row)return ['revision'=>0,'fields'=>[],'changed'=>0];
 return ['revision'=>(int)$row['revision'],'fields'=>array_intersect_key(json_decode($row['details'],true,16,JSON_THROW_ON_ERROR),KF_REQ_FIELDS),'changed'=>(int)$row['changed_at']];
}
function kf_req_save(PDO $db,int $revision,string $op,array $fields): void {
 if($op!=='save'||$revision<0)throw new DomainException('Неизвестная операция. Обновите админку.');
 $stale='Реквизиты изменились. Обновите страницу и проверьте данные.';
 $json=json_encode(kf_req_validate($fields),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 if($revision===0){
  $q=$db->prepare('INSERT INTO kf_public_requisites (id,revision,published,details,changed_at) VALUES (1,1,0,?,?)');
  try{$q->execute([$json,time()]);}catch(PDOException $e){if($e->getCode()==='23000')throw new DomainException($stale);throw $e;}
 }else{
  $q=$db->prepare('UPDATE kf_public_requisites SET published=0,revision=revision+1,details=?,changed_at=? WHERE id=1 AND revision=?');
  $q->execute([$json,time(),$revision]);
 }
 if($q->rowCount()!==1)throw new DomainException($stale);
}
