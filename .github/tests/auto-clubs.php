<?php
declare(strict_types=1);
if(!defined('KF_WORLD_TEST'))define('KF_WORLD_TEST',true);
require_once __DIR__.'/../../public/api/world.php';
function kf_test_auto_clubs(): void {
 $check=static function(bool $v,string $why){if(!$v)throw new RuntimeException('Automatic clubs: '.$why);};
 $w=kf_init('two-equal-rules');kf_store_init($w);kf_enable_shared_career($w);
 $a='kf-5-01';$b='kf-5-02';$user='kf-5-03';kf_claim($w,'41303',$user);
 $w['clubs'][$user]['profession']='coach';
 $w['wallets'][$a]=20000;$w['wallets'][$b]=1000;
 foreach([$a=>70,$b=>55] as $id=>$rating){
  $ps=kf_roster($w,$id);
  foreach($ps as &$p){$p['rating']=$rating;$p['skills']=array_fill_keys(KF_TRAIN_SKILLS,$rating);$p['potential']=95;}unset($p);
  kf_save_roster($w,$id,$ps);
  $w['tactics'][$id]=['lineup'=>kf_live_line($w,$id),'formation'=>'4-4-2','style'=>'balanced','tempo'=>'normal','press'=>'normal'];
 }
 $line=kf_live_line($w,$a);$base=kf_team_attributes($w,$a);
 foreach(['attack'=>9,'defense'=>1,'passing'=>6,'dribbling'=>9,'pace'=>10,'stamina'=>5,'keeping'=>0] as $skill=>$slot){
  $copy=$w;$i=array_search($line[$slot],array_column($copy['rosterOverrides'][$a],'id'),true);
  $copy['rosterOverrides'][$a][$i]['skills'][$skill]=10;
  $check(array_sum(kf_team_attributes($copy,$a))<array_sum($base),'skill affects match '.$skill);
 }
 $copy=$w;$copy['fatigue'][$line[0]]=90;
 $check(kf_team_attributes($copy,$a)['keeping']<$base['keeping']*.8,'fatigued keeper');
 $copy=$w;$copy['clubXP'][$a]=950;
 $check(kf_power($copy,$a)>$base['overall']&&kf_power($copy,$a)<=$base['overall']*1.04,'limited level effect');
 $copy=$w;$copy['sentOff'][$a][$line[9]]=true;
 $check(kf_power($copy,$a)<$base['overall'],'red weakens the team');
 $copy=$w;$copy['injuries'][$a][$line[0]]=['until'=>kf_clock($w)+3];
 $check(!in_array($line[0],kf_live_line($copy,$a),true),'injuries respected');
 $copy=$w;foreach([false,true] as $y){
  $team=$y?'youth':'main';kf_calendar_training($copy,$a,$y,'one');kf_staff_prepare($copy,$a,$y,null,'one-prep');
  $check(kf_auto_progress($copy,$a)[$team]===1&&!kf_free_sessions($copy,$a,$team),'training consumed');
  kf_staff_prepare($copy,$a,$y,null,'one-prep');
  $check(kf_auto_progress($copy,$a)[$team]===1,'no repeat session');
 }
 kf_calendar_training($copy,$user,false,'manual');kf_staff_prepare($copy,$user,false,null,'manual-prep');
 $check(kf_free_sessions($copy,$user,'main')===1&&!isset($copy['autoProgress'][$user]),'manual team untouched');
 $high=0;$low=0;$draws=0;$red=0;$yellow=0;$count=400;
 for($i=0;$i<$count;$i++){
  [$h,$v]=$i%2?[$b,$a]:[$a,$b];
  $m=kf_sim($w,['id'=>'regression-'.$i,'type'=>'league'],['home'=>$h,'away'=>$v,'styles'=>[]]);
  if($m['winner']===$a)$high++;elseif($m['winner']===$b)$low++;else $draws++;
  $r=$m['report'];$check($m['hg']+$m['ag']===count($r['goals']),'goal protocol');
  foreach($r['cards'] as $card){
   if($card['color']==='yellow'){$yellow++;continue;}$red++;
   foreach($r['goals'] as $goal)$check($goal['playerId']!==$card['playerId']||$goal['minute']<$card['minute'],'no goal after red');
  }
 }
 $check($high>$count*.57&&$low>0&&$draws>0&&$yellow>$red&&$red>0,'stronger team usually wins, upsets and cards remain');
 echo "PASS 400 two-half fixtures with alternating venues, 70 vs 55: $high wins, $draws draws, $low losses; $yellow yellow, $red red\n";
 // Use fixed event IDs in alternating venues so the comparison uses the same chances.
 $equal=$w;$equal['clubs'][$a]['owner']='coach-test';$equal['clubs'][$a]['profession']='coach';
 $equal['managers']['coach-test']['skillAttributes']['coach']=array_fill_keys(kf_xp_keys('coach'),35);
 foreach($equal['rosterOverrides'][$a] as &$p){$p['rating']=55;$p['skills']=array_fill_keys(KF_TRAIN_SKILLS,55);}unset($p);
 $score=static function(array $world)use($a,$b):array{
  $scored=$conceded=0;
  for($i=0;$i<160;$i++){
   [$h,$v]=$i%2?[$b,$a]:[$a,$b];
   $m=kf_sim($world,['id'=>'lines-'.$i,'type'=>'league'],['home'=>$h,'away'=>$v,'styles'=>[]]);
   $scored+=$i%2?$m['ag']:$m['hg'];$conceded+=$i%2?$m['hg']:$m['ag'];
  }
  return [$scored,$conceded];
 };
 [$scored,$conceded]=$score($equal);
 foreach(['НАП'=>['attack','dribbling','pace'],'ПЗ'=>['passing','dribbling','stamina'],'ЗАЩ'=>['defense','pace'],'ВРТ'=>['keeping']] as $role=>$skills){
  $copy=$equal;
  foreach($copy['rosterOverrides'][$a] as &$p){
   if($p['position']!==$role)continue;
   foreach($skills as $skill)$p['skills'][$skill]=88;
  }unset($p);
  [$for,$against]=$score($copy);
  $benefit=in_array($role,['ЗАЩ','ВРТ'],true)?$conceded-$against:$for-$scored;
  $check($benefit>15,'a stronger '.$role.' line improves the corresponding match outcomes');
  echo "PASS stronger $role improved outcomes by $benefit goals over 160 fixtures\n";
 }
 $copy=$equal;$copy['managers']['coach-test']['skillAttributes']['coach']=array_fill_keys(kf_xp_keys('coach'),90);
 [$for,$against]=$score($copy);
 $check($for-$against>($scored-$conceded)+12,'coach quality improves the same lineup');
 foreach(kf_xp_keys('coach') as $skill){
  $check(array_sum(kf_duel_coaching([$skill=>100],true))>0,'coach attribute contributes: '.$skill);
 }
 echo "PASS coaching changed results with an otherwise identical lineup\n";
 $copy=$w;$copy['wallets'][$b]=20000;$p=current(array_filter(kf_roster($copy,$a),function($p)use($copy,$a,$b){$i=kf_player_interest($copy,$b,$p,$a);return $i['factor']>114&&kf_can_sell(kf_roster($copy,$a),$p)&&kf_rand($copy['seed'].'|'.$b.'|'.$p['id'].'|extra-terms',100)<min(80,max(12,26+$i['gap']));}));$check(is_array($p),'a player willing to negotiate terms');$pid=$p['id'];$quote=kf_transfer_quote($p,$copy);
 $offer=['seller'=>$a,'player'=>$pid,'price'=>(int)ceil($quote*.8),'day'=>kf_clock($copy),'season'=>$copy['season'],'tries'=>0,'due'=>kf_clock($copy)];
 $before=kf_balance($copy,$b);kf_auto_bid($copy,$b,$offer);
 $check(kf_balance($copy,$b)===$before&&kf_auto_progress($copy,$b)['refusals']===1,'refusal does not debit funds');
 $retry=$copy['autoBids'][$b];kf_market_counter_tick($copy);
 $copy['round']++;kf_auto_bid($copy,$b,$retry);
 $check(kf_auto_progress($copy,$b)['refusals']===2&&kf_market_counter($copy,$b,$pid)!==null&&kf_balance($copy,$b)===$before,'second refusal creates counter offer');
 $counter=kf_market_counter($copy,$b,$pid);
 if($counter['kind']==='medical')$copy['medicalStaff'][$b]=[$counter['target']];
 if($counter['kind']==='stadium')$copy['stadiums'][$b]['capacity']=$counter['target'];
 if($counter['kind']==='rating')foreach($copy['rosterOverrides'][$b] as &$p)$p['rating']=90;unset($p);
 $copy['round']++;kf_auto_bid($copy,$b,$copy['autoBids'][$b]);
 $check(kf_balance($copy,$b)===$before,'wait for reply after meeting condition');
 $copy['round']+=2;kf_auto_bid($copy,$b,$copy['autoBids'][$b]);
 $check(kf_auto_progress($copy,$b)['signed']===1&&kf_balance($copy,$b)===$before-$counter['price']&&kf_balance($copy,$a)===20000+$counter['price'],'actual purchase on agreed terms');
 $check(!in_array($pid,array_column(kf_roster($copy,$a),'id'),true)&&in_array($pid,array_column(kf_roster($copy,$b),'id'),true),'one club per player');
 $copy=$w;$copy['clubs'][$b]['owner']='12345';kf_auto_bid($copy,$b,$offer);
 $check(!isset($copy['autoProgress'][$b]),'cancel on change of control');
 $test=$w;$m=['home'=>$a,'away'=>$b,'hg'=>0,'ag'=>0,'report'=>['cards'=>[
  ['club'=>$a,'playerId'=>$line[5],'player'=>'Midfield','color'=>'yellow','minute'=>13],
  ['club'=>$b,'playerId'=>kf_live_line($test,$b)[2],'player'=>'Back','color'=>'red','minute'=>58]
 ]]];
 $original=$m['report']['cards'];kf_archive_ai_cards($test,$m,'main','archive');
 $check(kf_saved_cards($test,$m,'main','archive')===$original,'archived AI cards round trip');
 $test['results'][]=['id'=>'archive','type'=>'league','label'=>'League','matches'=>[$m]];
 $check(kf_player_discipline($test,$a)['yellow']===1&&kf_player_discipline($test,$b)['red']===1,'card history retained on takeover');
 $test=$w;$full=kf_roster($test,$a);
 for($i=0;$i<7;$i++)$full[]=['id'=>'spare-'.$i,'rating'=>10+$i,'number'=>24+$i]+$full[6];
 kf_save_roster($test,$a,$full);$test['transferOffers'][]=['player'=>'spare-0','status'=>'pending'];
 kf_auto_season_rosters($test);
 $check(count(kf_roster($test,$a))===28&&count($test['autoReleased'])===2&&!isset($test['autoReleased']['spare-0']),'reserve market places and preserve pending offers');
 $eligible=array_column(kf_free_catalog($test),'player');
 $check(in_array('spare-1',array_column($eligible,'id'),true),'released player visible on market');
 echo "PASS all skill groups, level, injury, fatigue, training, refusal, counteroffer, delayed signing and balanced club payments\n";
}
kf_test_auto_clubs();
