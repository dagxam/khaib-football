<?php
declare(strict_types=1);
require_once __DIR__.'/db-bootstrap.php';

const KF_REQ_FIELDS=['name'=>150,'inn'=>12,'address'=>300,'postal'=>300,'phone'=>32,'email'=>200];
const KF_REQ_HASH='5d63130d430231098242afc390a5961d29bc32d7beef5e4b167c027e446a3066';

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

// Seed once from the exact seven fields approved by the owner. Never sync later changes.
function kf_req_parse_seed(string $html): ?array {
 if(!preg_match_all('~<dt\b[^>]*>.*?</dt>\s*<dd\b[^>]*>(.*?)</dd>~is',$html,$m)||count($m[1])!==7)return null;
 $lines=array_map(fn($v)=>trim(html_entity_decode(strip_tags($v),ENT_QUOTES|ENT_HTML5,'UTF-8')),$m[1]);
 if(!hash_equals(KF_REQ_HASH,hash('sha256',implode("\n",$lines))))return null;
 array_shift($lines);
 return kf_req_validate(array_combine(array_keys(KF_REQ_FIELDS),$lines));
}
function kf_req_seed(): ?array {
 $url='https://urovia.ru/requisites.php';
 if(function_exists('curl_init')){
  $curl=curl_init($url);
  curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>9,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'KhaibFootball-Profile/1']);
  $html=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
  if($status!==200)return null;
 }else{
  $html=@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>8,'follow_location'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]),0,100001);
 }
 return is_string($html)&&strlen($html)<=100000?kf_req_parse_seed($html):null;
}
function kf_req_schema(PDO $db): void {
 kf_ensure_table($db,'kf_public_requisites','CREATE TABLE IF NOT EXISTS kf_public_requisites (id TINYINT PRIMARY KEY, revision INT UNSIGNED NOT NULL, published TINYINT NOT NULL, details TEXT NOT NULL, changed_at BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
function kf_req_read(PDO $db,bool $initialize=false): array {
 kf_req_schema($db);
 $row=$db->query('SELECT revision,published,details,changed_at FROM kf_public_requisites WHERE id=1')->fetch(PDO::FETCH_ASSOC);
 if(!$row){
  if($initialize&&($seed=kf_req_seed())){
   try{kf_req_save($db,0,'publish',$seed);}catch(DomainException $e){/* another request saved it first */}
   return kf_req_read($db);
  }
  return ['revision'=>0,'published'=>false,'fields'=>[],'changed'=>0];
 }
 return ['revision'=>(int)$row['revision'],'published'=>(bool)$row['published'],'fields'=>json_decode($row['details'],true,16,JSON_THROW_ON_ERROR),'changed'=>(int)$row['changed_at']];
}
function kf_req_save(PDO $db,int $revision,string $op,array $fields): void {
 if(!in_array($op,['publish','withdraw'],true)||$revision<0)throw new DomainException('Неизвестная операция.');
 kf_req_schema($db);
 $stale='Реквизиты изменились. Обновите страницу и проверьте данные.';
 if($op==='withdraw'){
  $q=$db->prepare('UPDATE kf_public_requisites SET published=0,revision=revision+1,changed_at=? WHERE id=1 AND revision=? AND published=1');
  $q->execute([time(),$revision]);
 }else{
  $json=json_encode(kf_req_validate($fields),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
  if($revision===0){
   $q=$db->prepare('INSERT INTO kf_public_requisites (id,revision,published,details,changed_at) VALUES (1,1,1,?,?)');
   try{$q->execute([$json,time()]);}catch(PDOException $e){if($e->getCode()==='23000')throw new DomainException($stale);throw $e;}
  }else{
   $q=$db->prepare('UPDATE kf_public_requisites SET published=1,revision=revision+1,details=?,changed_at=? WHERE id=1 AND revision=?');
   $q->execute([$json,time(),$revision]);
  }
 }
 if($q->rowCount()!==1)throw new DomainException($stale);
}
function kf_req_public(array $row): array {
 return $row['published']?$row['fields']:[];
}
