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
 kf_manager_ensure($w,$uid);$w['managers'][$uid]['wallet']=20500;
 $found=['club'=>$id,'name'=>'Северный ветер','city'=>'Омск','color'=>'#154089','confirm'=>true];kf_career_found($w,$uid,$found);
 $w['calendar']=kf_calendar_state($w);$w['managers'][$uid]['wallet']=100;$w['managers'][$uid]['xp']=321;
 $w['hotels'][$id]=['stars'=>1,'total'=>0,'lastDay'=>0];$w['stadiums'][$id]=['capacity'=>7000];
 $v=['club'=>$id,'amount'=>1000,'periods'=>8,'day'=>0,'confirm'=>true,'purpose'=>'business','total'=>1100];
 foreach([['periods'=>6],['total'=>1099],['amount'=>3000,'total'=>3300],['confirm'=>false],['purpose'=>'x'],['day'=>2],['club'=>'kf-5-03']] as $bad)
  $reject(fn()=>kf_bank_action($w,$uid,'bank-borrow',array_replace($v,$bad)));
 $test=$w;$test['clubs'][$id]['president']=false;$reject(fn()=>kf_bank_action($test,$uid,'bank-borrow',$v));
 $test=$w;$test['employees'][$id]['manager']=['role'=>'manager','uid'=>'342'];$reject(fn()=>kf_bank_action($test,'342','bank-borrow',$v));
 foreach(KF_BANK_TERMS as $n=>$rate)foreach([100,101,150,999,2500,14999] as $a){
  $plan=kf_bank_schedule($a,$n,1);
  $assert(array_sum(array_column($plan['schedule'],'amount'))===(int)round($a*(100+$rate)/100)&&$plan['schedule'][$n-1]['day']===1+$n*8,'Schedule rounding');
 }
 $cash=kf_balance($w,$id);kf_bank_action($w,$uid,'bank-borrow',$v);
 $assert(kf_balance($w,$id)===$cash+1000&&kf_finance_summary($w,$id)['income']['credit']===1000,'loan proceeds');
 $reject(fn()=>kf_bank_action($w,$uid,'bank-borrow',$v));$loan=$w['bankLoans'][$id];
 $repay=['club'=>$id,'loan'=>$loan['id'],'amount'=>138,'mode'=>'next','confirm'=>true,'index'=>0];
 $test=$w;kf_bank_action($test,$uid,'bank-repay',$repay);$reject(fn()=>kf_bank_action($test,$uid,'bank-repay',$repay));
 kf_bank_action($test,$uid,'bank-repay',array_replace($repay,['amount'=>962,'index'=>1,'mode'=>'full']));
 $assert(!isset($test['bankLoans'][$id])&&kf_balance($test,$id)===$cash-100,'early payment and stale double click');
 $test=$w;
 for($d=1;$d<=64;$d++){$test['calendar']['day']=$d;kf_bank_day($test);$snap=$test;kf_bank_day($test);$assert($test===$snap,'no duplicate daily debit or reminders');}
 $assert(!isset($test['bankLoans'][$id])&&kf_balance($test,$id)===$cash-100&&kf_finance_summary($test,$id)['expenses']['repayment']===1100,'exact auto repayment');
 $w['wallets'][$id]=50;$w['calendar']['day']=8;kf_bank_day($w);
 $assert($w['bankLoans'][$id]['overdueSince']===8&&kf_balance($w,$id)===50,'late without overdraft');
 $test=$w;$test['wallets'][$id]=138;$test['calendar']['day']=15;kf_bank_day($test);
 $assert(kf_mine($test,$uid)===$id&&!isset($test['bankLoans'][$id]['overdueSince']),'arrears recovered inside grace');
 $players=kf_roster($w,$id);$w['calendar']['day']=15;kf_bank_day($w);$assert(kf_mine($w,$uid)===$id,'grace');
 $w['calendar']['day']=16;kf_bank_day($w);
 $assert(kf_mine($w,$uid)===null&&!isset($w['bankLoans'][$id])&&kf_auto_club($w,$id)&&$w['clubs'][$id]['bankOwned'],'automatic takeover');
 $assert($w['managers'][$uid]['xp']===321&&$w['managers'][$uid]['wallet']===100&&kf_career_can_found($w,$uid),'new start under threshold');
 $assert($w['clubs'][$id]['name']===$found['name']&&kf_roster($w,$id)===$players&&kf_stadium_capacity($w,$id)===7000&&$w['hotels'][$id]['stars']===1,'old club roster and property');
 $reject(fn()=>kf_claim($w,'22',$id));$assert(!in_array($id,array_column(kf_job_offers($w,'22'),'club'),true),'protected club');
 $w['results'][]=['type'=>'league','matches'=>[['home'=>'kf-5-04','away'=>'kf-5-05','hg'=>1,'ag'=>8],['home'=>'kf-5-06','away'=>'kf-5-07','hg'=>0,'ag'=>9]]];
 kf_claim($w,'521','kf-5-06');$slot=kf_bank_restart($w,$uid)['slot'];
 $assert($slot==='kf-5-04','weakest available club by results');$reject(fn()=>kf_career_found($w,$uid,array_replace($found,['club'=>'kf-5-07','name'=>'Бета'])));
 $test=$w;foreach($test['clubs'] as $cid=>$club)if($club['level']===5&&$cid!==$id)$test['clubs'][$cid]['owner']='900';
 $assert(kf_bank_restart($test,$uid)['slot']===null,'no displacement if occupied');
 $before=$w['results'];kf_career_found($w,$uid,array_replace($found,['club'=>$slot,'name'=>'Бета']));
 $assert(kf_owner_president($w,$slot,$uid)&&!isset($w['bankRestart'][$uid])&&$w['clubs'][$id]['name']===$found['name']&&$w['clubs'][$id]['bankOwned']&&count($w['clubs'])===80&&$w['results']===$before,'one-time restart preserves old club and standings');
 $old=$w['clubs'][$id];$w['season']++;kf_bank_legacy($w);$assert($old===$w['clubs'][$id],'no replacement on season transition');
 echo "PASS credit access, rounding, repayment, overdue notices, takeover, protected club and one-shot restart\n";
}
kf_bank_tests();
