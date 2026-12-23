<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
function identity_check(bool $ok,string $why): void{if(!$ok)throw new RuntimeException($why);}
function identity_denied(array &$w,string $id,string $uid,array $input): void{
 $before=$w;
 try{kf_staff_identity_edit($w,$id,$uid,$input);throw new RuntimeException('Unexpected edit');}
 catch(DomainException $e){identity_check($w===$before,'denied edit mutated world');}
}
$w=kf_init('identity-test');kf_store_init($w);kf_enable_shared_career($w);
$id='kf-5-01';$rival='kf-5-02';$uid='910';$other='911';kf_claim($w,$uid,$id,'president');$w['clubs'][$id]['president']=true;kf_claim($w,$other,$rival,'president');$w['clubs'][$rival]['president']=true;
$w['clubs'][$id]['clubManager']=['tier'=>'red','enabled'=>true,'profile'=>['id'=>'npc-fixture','name'=>'Прежнее имя','country'=>'RU','skills'=>['negotiation'=>66]]];
$w['staffDevelopment'][$id]['club-manager']=['total'=>120];$w['scoutStaff'][$id]['basic']=2;
$p=kf_staff_dev_public($w,$id,$uid);
$old=$p['club-manager']['profile'];$token=$old['editToken'];$saved=$w;
$input=['club'=>$id,'role'=>'club-manager','member'=>'','token'=>$token,'name'=>'Тест','surname'=>'Проверочный','country'=>'BR','age'=>55,'avatar'=>'manager-9'];
identity_denied($w,$id,$other,$input);identity_denied($w,$id,$uid,array_replace($input,['club'=>$rival]));identity_denied($w,$id,$uid,array_replace($input,['avatar'=>'javascript:alert(1)']));identity_denied($w,$id,$uid,array_replace($input,['age'=>17]));identity_denied($w,$id,$uid,array_replace($input,['country'=>'ZZ']));
kf_staff_identity_edit($w,$id,$uid,$input);
$new=kf_staff_dev_public($w,$id,$uid)['club-manager']['profile'];
identity_check($new['identity']['name']==='Тест'&&$new['identity']['country']==='BR'&&$new['identity']['avatar']==='manager-9'&&$new['identity']['age']===55,'edited canonical fields');
identity_check($new['attributes']===$old['attributes']&&$new['totalXP']===$old['totalXP']&&$w['clubs']===$saved['clubs']&&$w['staffDevelopment']===$saved['staffDevelopment']&&$w['wallets']===$saved['wallets']&&$w['results']===$saved['results'],'no gameplay or ID changes');
identity_check(!isset(kf_staff_dev_public($w,$id,$other)['club-manager']['profile']['editToken']),'no чужой edit token');
identity_check(isset($p['president']['profile']['editToken'])&&!isset(kf_staff_dev_public($w,$id,$other)['president']['profile']['editToken']),'self only human');
$members=$p['scout']['members'];$one=$members[0]['profile'];$two=$members[1]['profile'];
identity_check($one['editMember']!==$two['editMember'],'individually stable members');
$scoutInput=array_replace($input,['role'=>'scout','member'=>$two['editMember'],'token'=>$two['editToken']]);
kf_staff_identity_edit($w,$id,$uid,$scoutInput);
$scouts=kf_staff_dev_public($w,$id,$uid)['scout']['members'];
identity_check($scouts[0]['profile']['identity']===$one['identity']&&$scouts[1]['profile']['identity']['name']==='Тест','only selected scout changes');
$w['scoutStaff'][$id]['basic']=1;kf_staff_scout_sync($w,$id,'basic');$w['scoutStaff'][$id]['basic']=2;kf_staff_scout_sync($w,$id,'basic');
identity_denied($w,$id,$uid,$scoutInput);
identity_check(kf_staff_dev_public($w,$id,$uid)['scout']['members'][1]['profile']['identity']['name']!=='Тест','no inherited edit');
kf_staff_dev_reset($w,$id,'club-manager');identity_denied($w,$id,$uid,$input);
identity_check(!isset($w['staffIdentity'][$id]['club-manager']),'new appointment has independent identity');
$w['employees'][$id]['manager']=['uid'=>$other];
identity_check(!kf_staff_identity_access($w,$id,'club-manager',$uid),'cannot edit a human employee');
echo "PASS club identity permission, individual scouts, safe fields, stable appointment, self-only career access and unchanged game data\n";
