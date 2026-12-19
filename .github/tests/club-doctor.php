<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
function doctor_check($ok,string $why): void {if(!$ok)throw new RuntimeException($why);}
function doctor_reject(callable $run,string $why): void {try{$run();}catch(DomainException $e){return;}throw new RuntimeException($why);}
function ready_doctor(array &$w,string $club,string $key): void {
 $w['calendar']['day']=$w['pendingContracts'][$club][$key]['due'];kf_contract_tick($w);
}
function stored_medical_contract(array &$w,string $club,string $key,string $staff,int $price): void {
 $day=kf_clock($w);
 $w['pendingContracts'][$club][$key]=['id'=>$key,'owner'=>$w['clubs'][$club]['owner'],'key'=>'medical:'.$staff,
  'action'=>'medical','kind'=>'hire','name'=>'Прежнее назначение','player'=>null,'data'=>['staff'=>$staff,'mode'=>'hire'],
  'amount'=>$price,'day'=>$day,'due'=>$day,'expires'=>$day+5,'status'=>'ready'];
}
$base=kf_init('club-doctor-tests');kf_store_init($base);kf_enable_shared_career($base);
$id='kf-5-01';$uid='87654';kf_claim($base,$uid,$id);
$base['clubs'][$id]['president']=true;$base['clubs'][$id]['profession']='president';
$base['wallets'][$id]=10000;$base['contractWorkflow']=1;
$base['economy'][KF_DOCTOR]=640;$base['economy']['therapist']=315;$base['economy']['masseur']=171;
$quote=['staff'=>KF_DOCTOR,'mode'=>'hire','expectedPrice'=>640];
$ps=kf_roster($base,$id);$old=$ps[0];$fresh=$ps[1];$day=kf_clock($base);
$injury=['until'=>$day+11,'severity'=>'medium','key'=>'ongoing','source'=>'match'];
$base['injuries'][$id][$old['id']]=$injury;

foreach([['masseur'],['therapist'],[KF_DOCTOR],['therapist','masseur'],['masseur',KF_DOCTOR],['therapist',KF_DOCTOR],array_keys(KF_MEDICS)] as $staff){
 $w=$base;$w['medicalStaff'][$id]=$staff;
 $saved=$w;
 $summary=kf_doctor_public($w,$id);$full=count($staff)===3;
 doctor_check($summary===['id'=>KF_DOCTOR,'hired'=>true,'price'=>640,'recovery'=>$full?[0,0]:[2,3]]&&$w===$saved,'legacy roster is one doctor without a destructive migration');
 doctor_check(kf_injured($w,$id,$old['id'])===!$full&&$w['injuries'][$id][$old['id']]===$injury,'current injury dates and full-medical eligibility stay intact');
 $pid=$fresh['id'];$w['fatigue'][$pid]=50;kf_fatigue_recover($w);
 doctor_check(kf_fatigue($w,$pid)===[1=>44,2=>46,3=>48][count($staff)],'legacy staffing fatigue still uses original tier count');
 kf_record_injury($w,$id,$fresh,'light','match','new-on-'.$pid);
 $received=$w['injuries'][$id][$pid]??null;
 doctor_check($full?$received===null:in_array($received['until']-$day,[2,3],true),'recovery on future injuries');
 $w['marketNegotiations'][$id][$pid]=['season'=>$w['season'],'condition'=>['kind'=>'medical','target'=>'therapist','price'=>120]];
 $counter=kf_market_counter($w,$id,$pid);
 doctor_check($counter['met']&&$counter['target']===KF_DOCTOR&&$w['marketNegotiations'][$id][$pid]['condition']['target']==='therapist','legacy transfer condition recognises the doctor but is not rewritten');
 $before=$w;
 doctor_reject(function()use(&$w,$id,$quote){kf_medical($w,$id,$quote);},'duplicate direct hire accepted');
 doctor_reject(function()use(&$w,$id,$quote){kf_contract_request($w,$id,'medical',$quote);},'duplicate contract accepted');
 doctor_check($w===$before,'legacy owners pay nothing and retain injuries and old staff records');
}
$w=$base;$pid=$fresh['id'];$w['marketNegotiations'][$id][$pid]=['season'=>$w['season'],'condition'=>['kind'=>'medical','target'=>'therapist','price'=>120]];
doctor_check(!kf_market_counter($w,$id,$pid)['met']&&kf_market_counter($w,$id,$pid)['target']===KF_DOCTOR,'unfulfilled legacy transfer requires the canonical doctor, not an unavailable hire');

foreach(['masseur','therapist'] as $legacy){
 $w=$base;$before=$w;$v=['staff'=>$legacy,'mode'=>'hire','expectedPrice'=>kf_economy($w)[$legacy]];
 doctor_reject(function()use(&$w,$id,$v){kf_medical($w,$id,$v);},'new hidden hire accepted');
 doctor_reject(function()use(&$w,$id,$v){kf_contract_request($w,$id,'medical',$v);},'new hidden contract accepted');
 doctor_reject(function()use(&$w,$id,$v){kf_board_deal($w,$id,'shop',['action'=>'medical','selection'=>$v]);},'new hidden board hire accepted');
 doctor_check($w===$before,'old prices cannot be used for new orders');
}
$w=$base;$before=$w;
doctor_reject(function()use(&$w,$id,$quote){kf_medical($w,$id,array_replace($quote,['expectedPrice'=>639]));},'incorrect displayed price accepted');
doctor_check($w===$before,'incorrect price did not alter funding or treatment');
$w['injuries'][$id][$fresh['id']]=array_replace($injury,['until'=>$day+1,'key'=>'already-short']);
$k=kf_contract_request($w,$id,'medical',$quote);doctor_check(kf_balance($w,$id)===10000&&empty($w['medicalStaff'][$id]),'new contract has no side effects until signature');
doctor_reject(function()use(&$w,$id,$quote){kf_contract_request($w,$id,'medical',$quote);},'second pending doctor contract accepted');
ready_doctor($w,$id,$k);$signedDay=kf_clock($w);kf_contract_sign($w,$id,['id'=>$k,'accept'=>true]);
doctor_check(kf_balance($w,$id)===9360&&$w['medicalStaff'][$id]===[KF_DOCTOR]&&$w['pendingContracts'][$id][$k]['status']==='signed','single charge uses configured surgeon price');
doctor_check(in_array($w['injuries'][$id][$old['id']]['until']-$signedDay,[2,3],true)&&$w['injuries'][$id][$fresh['id']]['until']===$day+1,'hire accelerates a long injury, never lengthens a short one');
$w=$base;$k=kf_contract_request($w,$id,'medical',$quote);
ready_doctor($w,$id,$k);$w['economy'][KF_DOCTOR]=650;kf_contract_sign($w,$id,['id'=>$k,'accept'=>true]);
doctor_check($w['pendingContracts'][$id][$k]['status']==='failed'&&kf_balance($w,$id)===10000&&empty($w['medicalStaff'][$id]),'updated configured price invalidates a stale unsigned quote');

$w=$base;stored_medical_contract($w,$id,'previous-therapist','therapist',315);stored_medical_contract($w,$id,'previous-masseuse','masseur',171);
doctor_reject(function()use(&$w,$id,$quote){kf_contract_request($w,$id,'medical',$quote);},'legacy contract is not recognised as pending hire for the same position');
kf_contract_sign($w,$id,['id'=>'previous-therapist','accept'=>true]);kf_contract_sign($w,$id,['id'=>'previous-masseuse','accept'=>true]);
doctor_check(kf_balance($w,$id)===9685&&$w['medicalStaff'][$id]===[KF_DOCTOR]&&$w['pendingContracts'][$id]['previous-therapist']['status']==='signed'&&$w['pendingContracts'][$id]['previous-masseuse']['status']==='failed','one saved contract settles at the agreed price; the duplicate cannot charge');
doctor_check($w['pendingContracts'][$id]['previous-therapist']['data']['staff']==='therapist','historic contract body stays unchanged');
$w=$base;
$legacyDeal=['kind'=>'shop','sender'=>$uid,'data'=>['action'=>'medical','args'=>['staff'=>'masseur','mode'=>'hire','expectedPrice'=>171]]];
kf_board_apply($w,$id,$legacyDeal,'approve');
doctor_check(kf_balance($w,$id)===9829&&$w['medicalStaff'][$id]===[KF_DOCTOR],'already-stored shop approval uses original quote exactly once');
$before=$w;
doctor_reject(function()use(&$w,$id,$legacyDeal){kf_board_apply($w,$id,$legacyDeal,'approve');},'stored approval repeated after hire');
doctor_check($w===$before,'repeat approval did not charge');
$w=$base;kf_staff_request_add($w,$id,'medical',['staff'=>'therapist'],'Прежний медик',315,'Старое согласование');
$k=array_key_first($w['staffRequests'][$id]);kf_staff_request_reply($w,$id,['id'=>$k,'accept'=>true]);
doctor_check($w['staffRequests'][$id][$k]['status']==='approved'&&$w['medicalStaff'][$id]===[KF_DOCTOR]&&kf_balance($w,$id)===9685,'pre-existing AI staff request remains usable');
$w=$base;$oldBoard=['kind'=>'medical','sender'=>$uid,'data'=>['staff'=>'therapist','price'=>315]];
kf_board_apply($w,$id,$oldBoard,'approve');$k=array_key_first($w['pendingContracts'][$id]);ready_doctor($w,$id,$k);
kf_contract_sign($w,$id,['id'=>$k,'accept'=>true]);
doctor_check($w['medicalStaff'][$id]===[KF_DOCTOR]&&kf_balance($w,$id)===9685,'historic board medical request can still progress through to contract signature');

$w=$base;$w['medicalStaff'][$id]=array_keys(KF_MEDICS);$prior=$w;
doctor_reject(function()use(&$w,$uid,$id){kf_staff_dismiss($w,$id,$uid,['confirm'=>true,'kind'=>'medical','slot'=>'masseur']);},'retired position unexpectedly supports individual dismissal');
doctor_check($w===$prior,'retired slot dismissal leaves old benefits in place');
kf_staff_dismiss($w,$id,$uid,['confirm'=>true,'kind'=>'medical','slot'=>KF_DOCTOR]);
doctor_check($w['medicalStaff'][$id]===[]&&$w['injuries'][$id][$old['id']]===array_replace($injury,['until'=>$day])&&!kf_injured($w,$id,$old['id'])&&kf_balance($w,$id)===10000,'confirmed dismissal cannot injure an already-cleared player or change the budget');
$w=$base;$w['medicalStaff'][$id]=['masseur'];
kf_staff_dismiss($w,$id,$uid,['confirm'=>true,'kind'=>'medical','slot'=>KF_DOCTOR]);
doctor_check($w['medicalStaff'][$id]===[]&&$w['injuries'][$id][$old['id']]===$injury,'confirmed dismissal does not extend an existing recovery');
$gifts=array_values(array_filter(kf_admin_account_gifts($w),fn($x)=>str_starts_with($x['id'],'medic:')));
doctor_check($gifts===[['id'=>'medic:'.KF_DOCTOR,'name'=>'Врач']],'only the doctor is available as an administrator gift');
$economy=kf_economy($w);unset($economy['masseur'],$economy['therapist']);$economy[KF_DOCTOR]=650;kf_economy_change($w,$economy);
doctor_check(kf_economy($w)[KF_DOCTOR]===650&&kf_economy($w)['masseur']===171&&kf_economy($w)['therapist']===315,'admin edits only doctor price and keeps outstanding legacy quotes');
echo "PASS club doctor: old entitlements, medical effects, contract/request compatibility, price guarantees and one paid hire\n";
