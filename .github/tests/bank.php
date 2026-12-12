<?php
declare(strict_types=1);
if(!defined('KF_WORLD_TEST'))define('KF_WORLD_TEST',true);
require_once __DIR__.'/../../public/api/world.php';
function kf_bank_tests(): void {
 $assert=static function(bool $success,string $why): void{if(!$success)throw new RuntimeException($why);};
 $reject=static function($run): void{
  try{$run();}catch(DomainException $e){return;}
  throw new RuntimeException('Prohibited bank action accepted');
 };
 $w=kf_init('club-bank-integration');kf_store_init($w);kf_enable_shared_career($w);$uid='11021';$id='kf-5-01';
 kf_manager_ensure($w,$uid);$w['managers'][$uid]['wallet']=KF_FOUND_WALLET;
 $found=['club'=>$id,'name'=>'Северный ветер','city'=>'Омск','color'=>'#154089','confirm'=>true];kf_career_found($w,$uid,$found);
 $w['calendar']=kf_calendar_state($w);$w['managers'][$uid]['wallet']=100;$w['managers'][$uid]['xp']=321;
 $w['hotels'][$id]=['stars'=>1,'total'=>0,'lastDay'=>0];$w['stadiums'][$id]=['capacity'=>7000];
 $test=$w;$test['bankLoans'][$id]=['id'=>'expired','total'=>1100,'paid'=>0];$cash=kf_balance($test,$id);
 $assert(kf_bank_legacy($test)&&!isset($test['bankLoans'])&&kf_balance($test,$id)===$cash&&kf_mine($test,$uid)===$id&&!kf_bank_legacy($test),'retired loan must never charge or terminate');
 $assert(!function_exists('kf_bank_action')&&!function_exists('kf_bank_day'),'no credit API or recurring debit');
 $reject(fn()=>kf_bankruptcy($w,$id,$uid,['confirm'=>'BANKRUPTCY']));
 $w['wallets'][$id]=0;$reject(fn()=>kf_bankruptcy($w,$id,$uid,[]));
 $reject(fn()=>kf_bankruptcy($w,$id,'342',['confirm'=>'BANKRUPTCY']));
 $players=kf_roster($w,$id);kf_bankruptcy($w,$id,$uid,['confirm'=>'BANKRUPTCY']);
 $assert(kf_mine($w,$uid)===null&&!isset($w['bankLoans'][$id])&&kf_auto_club($w,$id)&&$w['clubs'][$id]['bankOwned'],'president-confirmed takeover');
 $assert($w['managers'][$uid]['xp']===321&&$w['managers'][$uid]['wallet']===100&&!kf_career_can_found($w,$uid),'restart still requires funding');
 $assert($w['clubs'][$id]['name']===$found['name']&&kf_roster($w,$id)===$players&&kf_stadium_capacity($w,$id)===7000&&$w['hotels'][$id]['stars']===1,'old club roster and property');
 $reject(fn()=>kf_claim($w,'22',$id));$assert(!in_array($id,array_column(kf_job_offers($w,'22'),'club'),true),'protected club');
 $w['results'][]=['type'=>'league','matches'=>[['home'=>'kf-5-04','away'=>'kf-5-05','hg'=>1,'ag'=>8],['home'=>'kf-5-06','away'=>'kf-5-07','hg'=>0,'ag'=>9]]];
 kf_claim($w,'521','kf-5-06');$slot=kf_bank_restart($w,$uid)['slot'];
 $assert($slot==='kf-5-04','weakest available club by results');$reject(fn()=>kf_career_found($w,$uid,array_replace($found,['club'=>'kf-5-07','name'=>'Бета'])));
 $test=$w;foreach($test['clubs'] as $cid=>$club)if($club['level']===5&&$cid!==$id)$test['clubs'][$cid]['owner']='900';
 $assert(kf_bank_restart($test,$uid)['slot']===null,'no displacement if occupied');
 $w['managers'][$uid]['wallet']=KF_FOUND_WALLET;
 $before=$w['results'];kf_career_found($w,$uid,array_replace($found,['club'=>$slot,'name'=>'Бета']));
 $assert(kf_owner_president($w,$slot,$uid)&&!isset($w['bankRestart'][$uid])&&$w['clubs'][$id]['name']===$found['name']&&$w['clubs'][$id]['bankOwned']&&count($w['clubs'])===80&&$w['results']===$before,'one-time restart preserves old club and standings');
 $old=$w['clubs'][$id];$w['season']++;kf_bank_legacy($w);$assert($old===$w['clubs'][$id],'no replacement on season transition');
 echo "PASS no lending, no automatic seizure, manual bankruptcy, protected club and one-shot restart\n";
}
kf_bank_tests();
