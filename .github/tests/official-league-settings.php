<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
function league_check($value,string $message): void {if(!$value)throw new RuntimeException($message);}
$fresh=kf_init('fresh-amateur-eight');kf_store_init($fresh);kf_enable_amateur_league($fresh);kf_enable_shared_career($fresh);
league_check(count(kf_official_ids($fresh,6))===8,'new amateur league starts with eight clubs');
$w=$fresh;for($i=0;$i<8;$i++)kf_official_generate($w,6);
unset($w['amateurEightDefaultSet']);
league_check(count(kf_official_ids($w,6))===16,'legacy world contains sixteen amateur clubs');
league_check(kf_official_amateur_eight_migration($w),'legacy eight-team migration runs');
league_check(kf_official_rule($w,6,true)['teams']===8,'legacy world stages eight clubs for next season');
$w['calendar']=kf_calendar_state($w);
$old=kf_official_rule($w,6);$oldClubs=$w['clubs'];$oldCalendar=$w['calendar'];
$input=['level'=>6,'teams'=>8,'firstRound'=>1,'lastRound'=>14,'up'=>2,'playoffs'=>2,'homeWin'=>123,'awayWin'=>155,'draw'=>47,'loss'=>10];
kf_admin_change($w,['op'=>'official-league']+$input);
league_check(kf_official_rule($w,6)===$old&&$w['clubs']===$oldClubs&&$w['calendar']===$oldCalendar,'current season unchanged');
league_check(kf_official_rule($w,6,true)['teams']===8,'pending eight-team rule saved');
$admin=kf_admin_view($w);
league_check(($admin['officialLeagues'][6]['pending']['teams']??null)===8,'admin panel receives saved pending rule');
$roundTrip=json_decode(kf_world_payload($w),true,512,JSON_THROW_ON_ERROR);
league_check(($roundTrip['officialLeaguePending'][6]['teams']??null)===8,'saved rule survives world JSON serialization');
kf_official_configure($w,['level'=>6,'teams'=>10,'firstRound'=>1,'lastRound'=>18,'up'=>2,'playoffs'=>2,'homeWin'=>123,'awayWin'=>155,'draw'=>47,'loss'=>10]);
league_check(!kf_official_amateur_eight_migration($w)&&kf_official_rule($w,6,true)['teams']===10,'migration does not overwrite later admin changes');
$expand=kf_init('amateur-expand-ten');kf_store_init($expand);kf_enable_amateur_league($expand);kf_enable_shared_career($expand);
$expandInput=['level'=>6,'teams'=>10,'firstRound'=>1,'lastRound'=>18,'up'=>2,'playoffs'=>2,'homeWin'=>123,'awayWin'=>155,'draw'=>47,'loss'=>10];
kf_admin_change($expand,['op'=>'official-league']+$expandInput);
league_check((kf_admin_view($expand)['officialLeagues'][6]['pending']['teams']??null)===10,'admin can save a ten-team amateur league');
$expandTables=[];for($l=1;$l<=6;$l++)$expandTables[$l]=kf_rows($expand,$l);
$expand['last']=['season'=>$expand['season']];kf_official_rollover($expand,$expandTables);
league_check(count(kf_official_ids($expand,6))===10,'admin increase generates the requested amateur teams');
league_check(count($expand['last']['newClubs'])===4,'expansion retains two annual replacements and adds two teams');
league_check(count(kf_official_schedule($expand,6))===18,'ten-team amateur season has eighteen rounds');
kf_admin_change($w,['op'=>'official-league']+$input);
try{kf_official_configure($w,array_replace($input,['lastRound'=>13]));throw new RuntimeException('invalid schedule accepted');}catch(DomainException $e){}
try{kf_official_configure($w,array_replace($input,['teams'=>17]));throw new RuntimeException('odd team count accepted');}catch(DomainException $e){}
kf_official_configure($w,['level'=>5,'teams'=>16,'firstRound'=>1,'lastRound'=>30,'up'=>2,'playoffs'=>2,'down'=>1,'downPlayoffs'=>3,'homeWin'=>100,'awayWin'=>100,'draw'=>50,'loss'=>20]);
league_check(kf_official_rule($w,6,true)['up']===1&&kf_official_rule($w,6,true)['playoffs']===3,'neighbor rules updated');
kf_official_configure($w,$input);
$tables=[];for($l=1;$l<=6;$l++)$tables[$l]=kf_rows($w,$l);
$bottom=array_column(array_slice($tables[6],-2),'id');
$oldPlayers=kf_roster($w,$bottom[0]);$oldYouth=kf_youth_roster($w,$bottom[0]);$oldName=$w['clubs'][$bottom[0]]['name'];
kf_career_claim($w,'901',$bottom[0],'coach');$w['managers']['901']['wallet']=500;
$w['wallets'][$bottom[0]]=321;$w['last']=['season'=>$w['season']];
kf_official_rollover($w,$tables);
league_check(count(kf_official_ids($w,6))===8,'season rollover leaves exactly eight amateur clubs');
league_check(count($w['last']['retiredClubs'])===10&&count($w['last']['newClubs'])===2,'legacy sixteen-team league shrinks to eight with two replacement clubs');
foreach($bottom as $id)league_check(!empty($w['clubs'][$id]['retired'])&&!in_array($id,kf_official_ids($w,6),true),'bottom clubs removed from league');
league_check(kf_mine($w,'901')===null&&$w['managers']['901']['wallet']===500&&$w['managers']['901']['hadClub'],'manager account and personal funds preserved');
league_check(kf_roster($w,$bottom[0])===$oldPlayers&&kf_youth_roster($w,$bottom[0])===$oldYouth&&$w['clubs'][$bottom[0]]['name']===$oldName&&$w['wallets'][$bottom[0]]===321,'retired club roster and budget retained');
foreach($w['last']['newClubs'] as $id)league_check(count(kf_roster($w,$id))===23&&count(kf_youth_roster($w,$id))===23&&!empty($w['clubs'][$id]['crest']),'new clubs have squads and crests');
$plan=kf_official_schedule($w,6);league_check(count($plan)===14&&array_key_first($plan)===0&&array_key_last($plan)===13,'eight-team season has fourteen rounds');
$all=[];$home=[];$away=[];foreach($plan as $matches)foreach($matches as [$a,$b]){$all[]=$a.'>'.$b;$home[$a]=($home[$a]??0)+1;$away[$b]=($away[$b]??0)+1;}
league_check(count($all)===56&&count(array_unique($all))===56&&min($home)===7&&max($home)===7&&min($away)===7&&max($away)===7,'balanced home-away schedule for eight clubs');
league_check(kf_official_rounds($w)===30,'shared calendar still covers the other divisions');
$a=$plan[0][0][0];$b=$plan[0][0][1];$event=['type'=>'league'];
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>$a],$a)===123,'home reward');
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>$b],$b)===155,'away reward');
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>null],$a)===47,'draw reward');
league_check(kf_official_match_income($w,$event,['home'=>$a,'away'=>$b,'winner'=>$a],$b)===10,'loss reward');
$groups=kf_kh_groups($w);league_check(count($groups)===16&&count(array_merge(...$groups))===88&&kf_kh_group_rounds($w)===5,'cup groups include all 88 active official clubs');
$seen=[];for($i=0;$i<kf_kh_group_rounds($w);$i++){$w['khGroupStages']=array_fill(0,$i,[]);foreach(kf_kh_group_draw($w)['pairs'] as $p){sort($p);$seen[]=implode('|',$p);}}
league_check(count($seen)===count(array_unique($seen)),'cup group pairs unique');
$w['khGroupStages']=[];$slots=kf_official_calendar_slots($w);league_check(count($slots)===80&&$slots[0]['round']===1&&preg_match('/^\d{2}\.\d{2}\.\d{4}$/',$slots[0]['date']),'next-season date preview');
$w['last']=null;$public=kf_public($w,'901');league_check(count($public['clubs'])===88&&count($public['retiredClubs'])===10,'public separates active and retired clubs');
$admin=kf_admin_view($w);league_check($admin['officialLeagues'][6]['teams']===8&&$admin['officialLeagues'][6]['rounds']===14,'admin panel shows eight-team amateur division');
echo "PASS amateur eight-team default, legacy migration, save persistence, rollover, balanced calendar and club archive\n";
