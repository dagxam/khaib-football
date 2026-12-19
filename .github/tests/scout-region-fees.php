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
   $fares=[];
   foreach($codes as $code){
    $cost=$tier['countryFees'][$code];$fares[]=$cost;
    $check($cost===(int)round($fee*KF_SCOUT_COUNTRY_RATES[$code]/100),'country modifier');
    $copy=$w;$copy['wallets'][$club]=$cost;$send($copy,$id,$code,$cost);
    $mission=current($copy['scoutMissions'][$uid]);
    $check($mission['fee']===$cost&&$mission['region']===$region&&kf_balance($copy,$club)===0,'exact fare, country determines region');
   }
   $check(count(array_unique($fares))===count($codes),'all countries in region priced distinctly');
  }
 }
 $reject($w,'BR',100);$reject($w,'AU',174);$reject($w,'XX',100);
 $au=$quotes['basic']['countryFees']['AU'];$copy=$w;$copy['wallets'][$club]=$au-1;$reject($copy,'AU',$au);
 $reject($w,'AU',175);$reject($w,'JP',$quotes['basic']['countryFees']['IN']);
 $check(count(KF_SCOUT_COUNTRY_RATES)===197&&$quotes['basic']['countryFees']['RU']===106&&$quotes['basic']['countryFees']['IN']<$quotes['basic']['countryFees']['JP'],'all destinations and income ordering');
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
 echo "PASS 591 country fares and 18 regional scout prices, country validation, exact budget, stale quotes, new tariffs and existing expeditions\n";
}
kf_test_regional_scout_fees();

function kf_test_unified_scout_ratings(): void {
 $check=static function(bool $ok,string $why): void{if(!$ok)throw new RuntimeException('Scout rating filter: '.$why);};
 $w=kf_init('scout-all-ratings');kf_store_init($w);kf_enable_shared_career($w);
 $club='kf-5-01';$uid='55311';kf_claim($w,$uid,$club);$w['wallets'][$club]=12000;
 $tiers=kf_scout_tiers($w);$t=$tiers['elite'];
 // A club that hired the older scout can use the new window without paying to rehire.
 kf_scout_hire($w,$club,['tier'=>'pro','price'=>$tiers['pro']['hire']]);
 $v=['tier'=>'elite','country'=>'RU','role'=>'ВРТ','ratingBand'=>'red','price'=>kf_scout_fare($t,'Europe','RU')];$before=$w;
 foreach([['ratingBand'=>'unknown'],['tier'=>'pro'],['ratingBand'=>[]]] as $bad){
  try{kf_scout_send($w,$uid,$club,array_replace($v,$bad),1000);throw new RuntimeException('invalid range accepted');}
  catch(DomainException $e){$check($w===$before,'invalid settings not charged');}
 }
 kf_scout_send($w,$uid,$club,$v,1000);$mission=reset($w['scoutMissions'][$uid]);
 $check($mission['ratingBand']==='red'&&$mission['tier']==='elite'&&$mission['role']==='ВРТ','server persisted filter with scout and role');
 $check(kf_balance($w,$club)===kf_balance($before,$club)-$v['price']&&$mission['dueDay']-$mission['startDay']>=2&&$mission['dueDay']-$mission['startDay']<=4,'original elite fee and duration');
 $check(kf_scout_public($w,$uid)['slots']['free']===0&&kf_scout_public($w,$uid)['slots']['staff']===1,'existing scout used without duplicate capacity');
 $w['calendar']['day']=$mission['dueDay'];kf_scout_tick($w,2000);$ready=reset($w['scoutMissions'][$uid]);
 $check($ready['status']==='ready'&&count($ready['players'])>0,'filtered expedition resolves');
 foreach($ready['players'] as $x)$check($x['player']['rating']<=39,'reported red player');
 foreach(KF_SCOUT_RATING_BANDS as $band=>[$min,$max]){
  $seen=[];
  for($i=0;$i<90;$i++){
   $m=array_replace($mission,['id'=>'range-'.$i,'ratingBand'=>$band]);
   foreach(kf_scout_generate($w,$m) as $x){$rating=$x['player']['rating'];$seen[$rating]=true;$check($rating>=$min&&$rating<=$max&&$x['player']['position']==='ВРТ','range and role enforced');}
  }
  $check(count($seen)>1,'range produces varied candidates');
  if($band==='all')$check(min(array_keys($seen))<40&&max(array_keys($seen))>=85,'all levels include red and gold');
 }
 unset($mission['ratingBand']);foreach(kf_scout_generate($w,$mission) as $x)$check($x['player']['rating']>=85,'legacy elite expedition still uses original range');
 echo "PASS one neutral scout, all rating filters, existing staff, original fees and legacy expeditions\n";
}
kf_test_unified_scout_ratings();
