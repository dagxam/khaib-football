<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require_once __DIR__.'/../../public/api/world.php';
function amateur_check($v,string $message): void {if(!$v)throw new RuntimeException($message);}
$w=kf_init('amateur-test');kf_store_init($w);kf_enable_shared_career($w);
$old=$w['clubs'];$w['calendar']=kf_calendar_state($w);$calendar=$w['calendar'];
amateur_check(kf_enable_amateur_league($w),'migration applied');
amateur_check(count($w['clubs'])===88&&count(kf_rows($w,6))===8,'88 official clubs, 8 amateur');
amateur_check(array_intersect_key($w['clubs'],$old)===$old&&$w['calendar']===$calendar,'existing clubs and calendar unchanged');
amateur_check(!kf_enable_amateur_league($w),'idempotent');
amateur_check(kf_career_start_divisions($w)===[6]&&kf_career_divisions($w,'new')===[6],'start at sixth level');
amateur_check(count(kf_roster($w,'kf-6-01'))===23&&count(kf_youth_roster($w,'kf-6-01'))===23,'complete squads');
$avg=fn($ps)=>array_sum(array_column($ps,'rating'))/count($ps);
amateur_check($avg(kf_roster($w,'kf-6-01'))<$avg(kf_roster($w,'kf-5-01')),'amateur rating lower');
amateur_check(count(kf_next($w)['pairs'])===44&&count(kf_kh_groups($w))===16&&count(kf_kh_groups($w)[0])===6,'schedule and cup');
amateur_check(count(kf_playoff_draw($w)['pairs'])===10,'ten playoff pairs');
$upper=kf_rows($w,5);$lower=kf_rows($w,6);$draw=kf_playoff_draw($w);
amateur_check($draw['pairs'][8]===[$lower[2]['id'],$upper[13]['id']]&&$draw['pairs'][9]===[$lower[3]['id'],$upper[12]['id']],'third versus 14th and fourth versus 13th');
amateur_check(kf_division_rates($w,6)['league']===[500,280,150],'amateur prizes available');
$late=kf_init('amateur-late');kf_store_init($late);kf_enable_shared_career($late);
$late['calendar']=kf_calendar_state($late);$late['round']=1;
$late['results']=[['id'=>'existing','type'=>'league','matches'=>[['home'=>'kf-5-01','away'=>'kf-5-02','hg'=>2,'ag'=>1,'winner'=>'kf-5-01']]]];
$oldMatch=$late['results'][0]['matches'][0];$oldDate=$late['calendar'];
amateur_check(kf_enable_amateur_league($late),'midseason migration');
amateur_check($late['results'][0]['matches'][0]===$oldMatch&&$late['calendar']===$oldDate&&count($late['results'][0]['matches'])===5,'historical match preserved');
amateur_check(kf_rows($late,6)[0]['p']===1&&count(kf_cup_club_ids($late))===80,'new league catches up, existing cup preserved');
$before=$late['results'];$oldDate=$late['calendar'];kf_career_claim($late,'8301','kf-6-01','coach');
amateur_check($late['results']===$before&&$late['calendar']===$oldDate&&kf_mine($late,'8301')==='kf-6-01','career begins at current date without resetting history');
echo "PASS amateur league generation, migration, calendar, squads, career and playoff schedule\n";

 // Exercise season promotion with a synthetic final table and two-leg playoff results.
 $end=kf_init('amateur-rollover');kf_store_init($end);kf_enable_amateur_league($end);
 $low=kf_rows($end,6);$up=kf_rows($end,5);$play=kf_playoff_draw($end);
 $one=[];$two=[];foreach($play['pairs'] as [$a,$b]){
  $one[]=['home'=>$a,'away'=>$b,'hg'=>2,'ag'=>0,'winner'=>$a,'penalties'=>null];
  $two[]=['home'=>$b,'away'=>$a,'hg'=>1,'ag'=>1,'winner'=>null,'penalties'=>null,'qualified'=>$a,'aggregate'=>[1,3]];
 }
 $end['round']=30;$end['playoff']=[['matches'=>$one],['matches'=>$two]];
 $end['cup']=[['champion'=>'kf-1-01']];$end['super']=[['label'=>'Финал','champion'=>'kf-1-01','matches'=>[]]];
 kf_new_season($end);
 foreach([0,1,2,3] as $i)amateur_check($end['clubs'][$low[$i]['id']]['level']===5,'promoted amateur '.($i+1));
 foreach([12,13,14,15] as $i)amateur_check($end['clubs'][$up[$i]['id']]['level']===6,'relegated fifth tier '.($i+1));
 amateur_check(count(kf_rows($end,5))===16&&count(kf_rows($end,6))===8&&$end['season']===2,'balanced divisions after rollover');
 echo "PASS amateur direct promotion and two-leg playoff swaps preserve 16 teams in the fifth tier and eight in amateur\n";
