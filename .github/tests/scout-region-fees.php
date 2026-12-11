<?php
declare(strict_types=1);
if(!defined('KF_WORLD_TEST'))define('KF_WORLD_TEST',true);
require_once __DIR__.'/../../public/api/world.php';
function kf_test_regional_scout_fees(): void {
 $check=static function(bool $ok,string $why): void{if(!$ok)throw new RuntimeException('Regional scout rates: '.$why);};
 $w=kf_init('travel-tariffs');kf_store_init($w);kf_enable_shared_career($w);
 $club='kf-5-01';$uid='55310';kf_claim($w,$uid,$club);$w['wallets'][$club]=5000;
 $tiers=kf_scout_tiers($w);
 foreach($tiers as $id=>$t)kf_scout_hire($w,$club,['tier'=>$id,'price'=>$t['hire']]);
 $network=kf_scout_public($w,$uid);$quotes=array_column($network['tiers'],null,'id');
 $expected=['Europe'=>100,'Asia'=>115,'Africa'=>125,'NorthAmerica'=>140,'SouthAmerica'=>150,'Oceania'=>175];
 $check($quotes['basic']['regionFees']===$expected,'default price table');
 $check(count(kf_scout_regions())===6&&count(array_diff_key(kf_scout_regions(),$expected))===0,'region coverage');
 $send=static function(array &$state,string $tier,string $country,int $price)use($club,$uid): void{
  kf_scout_send($state,$uid,$club,['tier'=>$tier,'country'=>$country,'price'=>$price,'role'=>'','region'=>'Europe'],1000);
 };
 $reject=static function(array $state,string $country,int $price)use($send,$check): void{
  $old=$state;try{$send($state,'basic',$country,$price);}catch(DomainException $ex){$check($old===$state,'rejected trip not charged');return;}
  throw new RuntimeException('Expected scout fee rejection');
 };
 foreach($quotes as $id=>$tier){
  $check(count(array_unique($tier['regionFees']))===6,'distinct rates for '.$id);
  foreach(kf_scout_regions() as $region=>$codes){
   $fee=$tier['regionFees'][$region];
   $check($fee===(int)round($tier['fee']*$expected[$region]/100),'correct rate');
   $copy=$w;$copy['wallets'][$club]=$fee;
   $send($copy,$id,$codes[0],$fee);
   $mission=kf_scout_public($copy,$uid)['missions'][0];
   $check($mission['fee']===$fee&&$mission['region']===$region&&kf_balance($copy,$club)===0,'exact fare, country determines region');
  }
 }
 $reject($w,'BR',100);$reject($w,'AU',174);$reject($w,'XX',100);
 $copy=$w;$copy['wallets'][$club]=174;$reject($copy,'AU',175);
 $copy=$w;$send($copy,'basic','BR',150);
 $settings=kf_economy($w);$settings['scoutRegionRates']['SouthAmerica']=130;$settings['scoutProFee']=245;
 kf_economy_change($w,$settings);kf_economy_change($copy,$settings);
 $check(kf_scout_public($copy,$uid)['missions'][0]['fee']===150,'existing mission locked at original fare');
 $reject($w,'BR',150);
 $new=kf_scout_tiers($w);
 $check($new['basic']['regionFees']['SouthAmerica']===130&&$new['pro']['regionFees']['SouthAmerica']===319,'admin rates and rounding');
 $check($new['basic']['hire']===$tiers['basic']['hire']&&$new['elite']['regionFees']['Europe']===600,'unrelated fees unchanged');
 $send($w,'basic','BR',130);
 $old=$w;$settings['scoutRegionRates']['Asia']=0;
 try{kf_economy_change($w,$settings);throw new RuntimeException('Invalid coefficient allowed');}catch(DomainException $ex){}
 $check($w===$old,'invalid rate rejected atomically');
 echo "PASS 18 regional scout prices, country validation, exact budget, stale quotes, new tariffs and existing expeditions\n";
}
kf_test_regional_scout_fees();
