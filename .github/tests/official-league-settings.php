<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
function league_check($value,string $message): void {if(!$value)throw new RuntimeException($message);}
$w=kf_init('config-league');kf_store_init($w);kf_enable_amateur_league($w);kf_enable_shared_career($w);
$old=kf_official_rule($w,6);$oldClubs=$w['clubs'];$w['calendar']=kf_calendar_state($w);
$oldCalendar=$w['calendar'];
$input=['level'=>6,'teams'=>18,'firstRound'=>3,'lastRound'=>36,'up'=>2,'playoffs'=>2,'homeWin'=>123,'awayWin'=>155,'draw'=>47,'loss'=>10];
kf_admin_change($w,['op'=>'official-league']+$input);
league_check(kf_official_rule($w,6)===$old&&$w['clubs']===$oldClubs&&$w['calendar']===$oldCalendar,'current season unchanged');
league_check(kf_official_rule($w,6,true)['teams']===18,'pending resize');
try{kf_official_configure($w,array_replace($input,['lastRound'=>20]));throw new RuntimeException('invalid schedule accepted');}catch(DomainException $e){}
try{kf_official_configure($w,array_replace($input,['teams'=>17]));throw new RuntimeException('odd team count accepted');}catch(DomainException $e){}
$top=kf_official_rule($w,5);kf_official_configure($w,['level'=>5,'teams'=>16,'firstRound'=>1,'lastRound'=>30,'up'=>2,'playoffs'=>2,'down'=>1,'downPlayoffs'=>3,'homeWin'=>100,'awayWin'=>100,'draw'=>50,'loss'=>20]);
league_check(kf_official_rule($w,6,true)['up']===1&&kf_official_rule($w,6,true)['playoffs']===3,'neighbor rules updated');
kf_official_configure($w,$input);
$tables=[];for($l=1;$l<=6;$l++)$tables[$l]=kf_rows($w,$l);
$bottom=array_column(array_slice($tables[6],-2),'id');
$oldPlayers=kf_roster($w,$bottom[0]);$oldYouth=kf_youth_roster($w,$bottom[0]);$oldName=$w['clubs'][$bottom[0]]['name'];
kf_career_claim($w,'901',$bottom[0],'coach');$w['managers']['901']['wallet']=500;
$w['wallets'][$bottom[0]]=321;$w['last']=['season'=>$w['season']];
kf_official_rollover($w,$tables);
league_check(count(kf_official_ids($w,6))===18,'new team count');
league_check(count($w['last']['retiredClubs'])===2&&count($w['last']['newClubs'])===4,'two retired plus expansion');
foreach($bottom as $id)league_check(!empty($w['clubs'][$id]['retired'])&&!in_array($id,kf_official_ids($w,6),true),'bottom clubs removed from league');
league_check(kf_mine($w,'901')===null&&$w['managers']['901']['wallet']===500&&$w['managers']['901']['hadClub'],'manager account and personal funds preserved');
league_check(kf_roster($w,$bottom[0])===$oldPlayers&&kf_youth_roster($w,$bottom[0])===$oldYouth&&$w['clubs'][$bottom[0]]['name']===$oldName&&$w['wallets'][$bottom[0]]===321,'retired club roster and budget retained');
foreach($w['last']['newClubs'] as $id)league_check(count(kf_roster($w,$id))===23&&count(kf_youth_roster($w,$id))===23&&!empty($w['clubs'][$id]['crest']),'new clubs have squads and crests');
$plan=kf_official_schedule($w,6);league_check(count($plan)===34&&array_key_first($plan)===2&&array_key_last($plan)===35,'independent season window');
$all=[];$home=[];$away=[];foreach($plan as $matches)foreach($matches as [$a,$b]){$all[]=$a.'>'.$b;$home[$a]=($home[$a]??0)+1;$away[$b]=($away[$b]??0)+1;}
league_check(count($all)===306&&count(array_unique($all))===306&&min($home)===17&&max($home)===17&&min($away)===17&&max($away)===17,'balanced home-away rounds');
league_check(kf_official_rounds($w)===36,'shared calendar long enough');
$a=$plan[2][0][0];$b=$plan[2][0][1];$event=['type'=>'league'];
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>$a],$a)===123,'home reward');
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>$b],$b)===155,'away reward');
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>null],$a)===47,'draw reward');
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>$a],$b)===10,'loss reward');
$groups=kf_kh_groups($w);league_check(count($groups)===16&&count(array_merge(...$groups))===98&&kf_kh_group_rounds($w)===7,'cup groups include all active official clubs');
$seen=[];for($i=0;$i<kf_kh_group_rounds($w);$i++){$w['khGroupStages']=array_fill(0,$i,[]);foreach(kf_kh_group_draw($w)['pairs'] as $p){sort($p);$seen[]=implode('|',$p);}}
league_check(count($seen)===count(array_unique($seen)),'cup group pairs unique');
$w['khGroupStages']=[];$slots=kf_official_calendar_slots($w);league_check(count($slots)===80&&$slots[0]['round']===1&&preg_match('/^\d{2}\.\d{2}\.\d{4}$/',$slots[0]['date']),'next-season date preview');
$w['last']=null;$public=kf_public($w,'901');league_check(count($public['clubs'])===98&&count($public['retiredClubs'])===2,'public separates active and retired clubs');
echo "PASS configurable league size, linked promotions, schedule dates, home/away rewards, retirement and historical identity\n";
