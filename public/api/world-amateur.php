<?php
declare(strict_types=1);
/* Additive, idempotent expansion of the official shared world. */
function kf_max_division(array $w): int {return !empty($w['amateurLeagueVersion'])?6:5;}
function kf_amateur_pairs(array $w,int $round): array {
 $ids=array_keys(array_filter($w['clubs'],fn($c)=>$c['level']===6&&empty($c['customLeagueOnly'])));
 return kf_schedule($ids)[$round]??[];
}
function kf_amateur_history_matches(array $w,array $event,int $round,bool $youth=false): array {
 $out=[];if($youth){foreach($w['clubs'] as $id=>$club)if($club['level']===6)$w['rosterOverrides'][$id]=kf_youth_roster($w,$id);}
 $event['scale']=1;$event['type']='league';
 foreach(kf_amateur_pairs($w,$round) as [$a,$b]){
  $m=kf_sim($w,$event,['home'=>$a,'away'=>$b,'styles'=>[],'humans'=>[],'hg'=>null,'ag'=>null]);
  $m['amateurHistory']=true;$out[]=$m;
 }
 return $out;
}
function kf_enable_amateur_league(array &$w): bool {
 if(!empty($w['amateurLeagueVersion']))return false;
 // Never change a playoff's pair order between legs. Upgrade after season rollover instead.
 if(!empty($w['playoff'])||(($w['event']['type']??null)==='playoff'&&!isset($w['event']['extra'])))return false;
 $oldIds=array_keys(array_filter($w['clubs'],fn($c)=>empty($c['customLeagueOnly'])));
 if($w['round']>0||!empty($w['cup'])||!empty($w['khGroupStages'])||($w['event']['type']??null)==='cup'||($w['calendar']['plan']['draw']['type']??null)==='cup')$w['cupClubIds']=$oldIds;
 $names=['Атлас Каспий','Орион Терек','Гранит Север','Феникс Долина','Вектор Волга','Титан Горец','Нова Прибой','Эверест Атлетик','Форвард Степь','Спектр Сити','Импульс Юнайтед','Кристалл Восток','Вулкан Рейсинг','Альтаир Берег','Гелиос Олимп','Шторм Альянс'];
 $colors=['#2d70b3','#ae3b43','#387c53','#7457a5','#c58b32','#267e87','#394b65','#ad6038'];
 $shapes=['shield','round','diamond','hex','classic','oval','pennant','diamond-dynamo'];
 $symbols=['mountain','star','bolt','fire','tree','horse-head','sun','compass','anchor','gem','futbol','tower-observation','volcano','moon','dove','wind'];
 $patterns=['stripe','diagonal','split','hoops','quarters','chevron','center','sash'];$used=array_column($w['clubs'],'name');
 foreach(array_slice($names,0,8) as $i=>$name){
  $id='kf-6-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT);
  if(isset($w['clubs'][$id]))throw new LogicException('Amateur club ID already exists');
  while(in_array($name,$used,true))$name.=' 6';$used[]=$name;
  $color=$colors[$i%count($colors)];$crest=kf_found_crest(['primary'=>$color,'secondary'=>$i%2?'#f2ce75':'#e9edf0','ink'=>'#ffffff','border'=>'#f0e5c4','shape'=>$shapes[$i%8],'pattern'=>$patterns[($i+intdiv($i,8))%8],'symbol'=>$symbols[$i]],$color);
  $w['clubs'][$id]=['id'=>$id,'name'=>$name,'level'=>6,'origin'=>6,'color'=>$color,'crest'=>$crest,'nameMode'=>'auto','owner'=>null];
 }
 $w['amateurLeagueVersion']=1;$w['amateurEightDefaultSet']=1;$w['divisionNames'][6]='Любительская лига';
 $w['coachStartDivisions']=[6];$w['coachStartLeagues']=[];
 // Preserve correspondence; withdraw outdated offers only for users who have never had a club.
 foreach(array_keys($w['managers']??[]) as $uid){$uid=(string)$uid;if(kf_had_club($w,$uid)||kf_mine($w,$uid))continue;
  $p=&$w['managers'][$uid];if(isset($p['weeklyJobOffer'])){kf_job_archive($p);$p['nextJobDay']=kf_clock($w);}unset($p);
 }
 // Add simulated AI-only history for the new clubs; do not rewrite any existing match.
 $r=0;
 foreach($w['results'] as &$event){if(($event['type']??null)!=='league'||isset($event['extra'])||!empty($event['friendly']))continue;
  $event['matches']=array_merge($event['matches'],kf_amateur_history_matches($w,$event,$r++));
 }unset($event);
 if(($w['event']['type']??null)==='league'&&!isset($w['event']['extra'])&&empty($w['event']['friendly'])){
  $round=$w['event']['complete']?max(0,$r-1):$r;
  $w['event']['matches']=array_merge($w['event']['matches'],kf_amateur_history_matches($w,$w['event'],$round));
 }
 foreach(array_keys($w['youthRounds']??[]) as $round){$event=['id'=>'amateur-u19-'.$w['season'].'-'.$round];$w['youthRounds'][$round]=array_merge($w['youthRounds'][$round],kf_amateur_history_matches($w,$event,(int)$round,true));}
 if(!empty($w['youthEvent'])){$round=(int)$w['youthEvent']['round'];$w['youthEvent']['matches']=array_merge($w['youthEvent']['matches'],kf_amateur_history_matches($w,$w['youthEvent'],$round,true));}
 if(isset($w['calendar']['plan']['draw'])){
  $draw=&$w['calendar']['plan']['draw'];
  if(($draw['type']??null)==='league'&&!isset($draw['extra']))$draw['pairs']=array_merge($draw['pairs'],kf_amateur_pairs($w,$w['round']));
  if(($draw['type']??null)==='playoff'&&!isset($draw['extra']))$draw=kf_playoff_draw($w);
  unset($draw);
 }
 return true;
}
function kf_cup_club_ids(array $w): array {return $w['cupClubIds']??array_keys(array_filter($w['clubs'],fn($c)=>empty($c['customLeagueOnly'])));}

/* Official league rules are frozen for each season. Admin edits are staged atomically. */
function kf_official_ids(array $w,int $level): array {
 return array_keys(array_filter($w['clubs'],fn($c)=>$c['level']===$level&&empty($c['customLeagueOnly'])));
}
function kf_official_rule(array $w,int $level,bool $pending=false): array {
 $n=count(kf_official_ids($w,$level));$base=['teams'=>$n,'firstRound'=>1,'lastRound'=>max(1,2*($n-1)),
  'up'=>$level>1?2:0,'playoffs'=>$level>1?2:0,'homeWin'=>null,'awayWin'=>null,'draw'=>null,'loss'=>null];
 $rule=array_replace($base,$w['officialLeagueRules'][$level]??[]);
 if($pending)$rule=array_replace($rule,$w['officialLeaguePending'][$level]??[]);
 return $rule;
}
function kf_official_rules(array $w,bool $pending=false): array {
 $out=[];for($l=1;$l<=kf_max_division($w);$l++)$out[$l]=kf_official_rule($w,$l,$pending);
 return $out;
}
function kf_official_amateur_eight_migration(array &$w): bool {
 if(empty($w['amateurLeagueVersion'])||!empty($w['amateurEightDefaultSet']))return false;
 $count=count(kf_official_ids($w,6));if($count>8){
  $source=$w['officialLeaguePending'][6]??$w['officialLeagueRules'][6]??[];
  $rule=array_replace(['teams'=>8,'firstRound'=>1,'lastRound'=>14,'up'=>2,'playoffs'=>2,'homeWin'=>null,'awayWin'=>null,'draw'=>null,'loss'=>null],$source);
  $rule['teams']=8;$rule['lastRound']=max((int)$rule['lastRound'],(int)$rule['firstRound']+13);
  $w['officialLeaguePending'][6]=$rule;
  kf_audit($w,'admin-official-league','','Любительская лига · сокращение до 8 клубов со следующего сезона');
 }
 $w['amateurEightDefaultSet']=1;return true;
}
function kf_official_rounds(array $w): int {
 return max(30,...array_column(kf_official_rules($w),'lastRound'));
}
function kf_official_schedule(array $w,int $level): array {
 $rule=kf_official_rule($w,$level);$ids=kf_official_ids($w,$level);$schedule=kf_schedule($ids);
 $out=[];$first=$rule['firstRound']-1;$last=max($first+count($schedule)-1,$rule['lastRound']-1);
 foreach($schedule as $i=>$pairs){$slot=$first+(count($schedule)>1?intdiv($i*($last-$first),count($schedule)-1):0);$out[$slot]=$pairs;}
 return $out;
}
function kf_official_configure(array &$w,array $v): void {
 $level=kf_int($v['level']??null,1,kf_max_division($w));$rules=kf_official_rules($w,true);
 $teams=kf_int($v['teams']??null,8,20);
 if($teams%2)throw new DomainException('Количество команд должно быть чётным.');
 $first=kf_int($v['firstRound']??null,1,80);$last=kf_int($v['lastRound']??null,1,80);
 if($last-$first+1<2*($teams-1))throw new DomainException('Недостаточно туров общего календаря для домашних и выездных матчей.');
 $up=$level>1?kf_int($v['up']??null,0,4):0;$playoffs=$level>1?kf_int($v['playoffs']??null,0,4):0;
 $rule=['teams'=>$teams,'firstRound'=>$first,'lastRound'=>$last,'up'=>$up,'playoffs'=>$playoffs];
 foreach(['homeWin','awayWin','draw','loss'] as $key)$rule[$key]=($v[$key]??null)===null?null:kf_int($v[$key],0,100000);
 $rules[$level]=$rule;
 if($level<kf_max_division($w)){
  $lower=$rules[$level+1];
  if(array_key_exists('down',$v))$lower['up']=kf_int($v['down'],0,4);
  if(array_key_exists('downPlayoffs',$v))$lower['playoffs']=kf_int($v['downPlayoffs'],0,4);
  $rules[$level+1]=$lower;
 }
 foreach($rules as $l=>$r){$below=$rules[$l+1]??null;$occupied=$r['up']+$r['playoffs']+($below?$below['up']+$below['playoffs']:($l===6?2:0));
  if($occupied>$r['teams'])throw new DomainException('Зоны повышения, стыков и вылета пересекаются в дивизионе '.$l.'.');
 }
 $w['officialLeaguePending'][$level]=$rule;
 if($level<kf_max_division($w)&&$rules[$level+1]!==kf_official_rule($w,$level+1,true))$w['officialLeaguePending'][$level+1]=$rules[$level+1];
 kf_audit($w,'admin-official-league','',($w['divisionNames'][$level]??KF_NAMES[$level]??'Дивизион').' · настройки следующего сезона');
}
function kf_official_match_income(array $w,array $event,array $m,string $id): int {
 $level=$w['clubs'][$id]['level'];$win=$m['winner']===$id;$draw=$m['winner']===null;$eco=kf_economy($w);
 $base=kf_division_pay($level,$eco[$win?'matchWin':($draw?'matchDraw':'matchLoss')]);
 if(($event['type']??null)!=='league'||isset($event['extra'])||!empty($event['friendly']))return $base;
 $rule=kf_official_rule($w,$level);$key=$win?($m['home']===$id?'homeWin':'awayWin'):($draw?'draw':'loss');
 return $rule[$key]??$base;
}
function kf_official_generate(array &$w,int $level): string {
 $id=kf_extra_generated_club($w,'official-'.$level,count($w['clubs']),$level,'auto',0);
 unset($w['clubs'][$id]['customLeagueOnly'],$w['clubs'][$id]['customLeagueId']);
 $w['clubs'][$id]['formerFounder']=true;
 // New official entrants have a distinct crest and unique player IDs.
 $c=&$w['clubs'][$id];$seed=$w['seed'].'|'.$id;$shapes=['shield','round','diamond','hex','classic','oval','pennant'];$patterns=['stripe','diagonal','split','hoops','quarters','chevron','center','sash'];$symbols=['mountain','star','bolt','fire','tree','horse-head','sun','compass','anchor','gem','futbol','tower-observation','moon','dove'];
 $c['crest']=kf_found_crest(['primary'=>$c['color'],'secondary'=>'#f2ce75','ink'=>'#ffffff','border'=>'#e8eef4','shape'=>$shapes[kf_rand($seed.'shape',count($shapes))],'pattern'=>$patterns[kf_rand($seed.'pattern',count($patterns))],'symbol'=>$symbols[kf_rand($seed.'symbol',count($symbols))]],$c['color']);
 unset($c);return $id;
}
/* Retire the club from all official competition, retaining its immutable identity and
   all financial/roster/history records. A person's account and personal funds remain. */
function kf_official_retire(array &$w,string $id): void {
 if(!isset($w['clubs'][$id])||!empty($w['clubs'][$id]['retired']))return;
 $uid=$w['clubs'][$id]['owner']??null;
 $employees=array_column($w['employees'][$id]??[],'uid');
 foreach(array_keys($w['employees'][$id]??[]) as $role)kf_employment_end($w,$id,(string)$role,'Клуб исключён из чемпионата');
 if($uid!==null)kf_release_manager($w,(string)$uid,false);
 foreach(array_unique(array_filter(array_merge([$uid],$employees),fn($u)=>$u!==null)) as $person)if(isset($w['managers'][$person])){
  kf_manager_mail($w,(string)$person,'retired-'.$w['season'].'-'.$id,'Клуб покинул чемпионат','Клуб '.$w['clubs'][$id]['name'].' исключён по итогам сезона. Ваша личная карьера, опыт и средства сохранены.');
 }
 kf_market_release($w,$id);
 foreach($w['transferOffers']??[] as $key=>$offer)if($offer['status']==='pending'&&($offer['buyer']===$id||$offer['seller']===$id))$w['transferOffers'][$key]['status']='closed';
 foreach($w['friendlies']??[] as $key=>$f)if(in_array($id,[$f['from'],$f['to']],true)&&in_array($f['status'],['scheduled','pending'],true))$w['friendlies'][$key]['status']='expired';
 foreach($w['extraTournaments']??[] as $key=>$t)if(($t['status']??null)==='open'){
  if(!empty($t['paid'][$id]))$w['wallets'][$id]=kf_balance($w,$id)+(int)$t['paid'][$id];
  $w['extraTournaments'][$key]['participants']=array_values(array_diff($t['participants']??[],[$id]));
  unset($w['extraTournaments'][$key]['invitations'][$id],$w['extraTournaments'][$key]['paid'][$id]);
 }
 $w['clubs'][$id]['retired']=true;$w['clubs'][$id]['retiredSeason']=$w['season'];$w['clubs'][$id]['customLeagueOnly']=true;$w['clubs'][$id]['bankOwned']=true;
 unset($w['clubs'][$id]['customLeagueId']);
 kf_audit($w,'club-retired',$id,'Клуб исключён из чемпионата');
}
function kf_official_rollover(array &$w,array $tables): void {
 if(empty($w['amateurLeagueVersion']))return;
 // Bottom two of the amateur division are replaced, regardless of earlier ownership.
 $retired=[];$created=[];
 foreach(array_slice($tables[6]??[],-2) as $row){$id=$row['id'];if(($w['clubs'][$id]['level']??null)!==6)continue;kf_official_retire($w,$id);$retired[]=$id;$created[]=kf_official_generate($w,6);}
 // Finish any loans involving retired clubs while their original records are still available.
 foreach($w['playerLoans']??[] as $pid=>$loan)if(in_array($loan['from'],$retired,true)||in_array($loan['to'],$retired,true))$w['playerLoans'][$pid]['until']=min($loan['until'],kf_clock($w));
 kf_return_loans($w);
 $pending=$w['officialLeaguePending']??[];$rules=kf_official_rules($w,true);
 foreach($rules as $l=>$r){
  $ids=kf_official_ids($w,$l);$target=$r['teams'];
  if(count($ids)>$target){
   // Keep freshly generated replacement clubs first, then preserve managed careers where possible,
   // then fill remaining places with the best-ranked AI clubs.
   $rank=array_flip(array_column($tables[$l]??[],'id'));
   $newIds=array_values(array_filter($created,fn($id)=>isset($w['clubs'][$id])&&$w['clubs'][$id]['level']===$l&&empty($w['clubs'][$id]['retired'])));
   $newIds=array_slice($newIds,0,$target);$keep=$newIds;$slots=max(0,$target-count($keep));
   $managed=array_values(array_filter($ids,fn($id)=>!in_array($id,$keep,true)&&(($w['clubs'][$id]['owner']??null)!==null||!empty($w['employees'][$id]))));
   usort($managed,fn($a,$b)=>($rank[$a]??PHP_INT_MAX)<=>($rank[$b]??PHP_INT_MAX)?:strcmp($a,$b));
   $picked=array_slice($managed,0,$slots);$keep=array_merge($keep,$picked);$slots=max(0,$target-count($keep));
   $ai=array_values(array_filter($ids,fn($id)=>!in_array($id,$keep,true)));
   usort($ai,fn($a,$b)=>($rank[$a]??PHP_INT_MAX)<=>($rank[$b]??PHP_INT_MAX)?:strcmp($a,$b));
   $keep=array_merge($keep,array_slice($ai,0,$slots));
   $retireNow=array_values(array_filter($ids,fn($id)=>!in_array($id,$keep,true)));
   foreach($w['playerLoans']??[] as $pid=>$loan)if(in_array($loan['from'],$retireNow,true)||in_array($loan['to'],$retireNow,true))$w['playerLoans'][$pid]['until']=min($loan['until'],kf_clock($w));
   kf_return_loans($w);
   foreach($retireNow as $id){kf_official_retire($w,$id);$retired[]=$id;}
  }
  while(count(kf_official_ids($w,$l))<$target)$created[]=kf_official_generate($w,$l);
  $actual=count(kf_official_ids($w,$l));$r['teams']=$actual;$r['lastRound']=max($r['lastRound'],$r['firstRound']+2*($actual-1)-1);
  $w['officialLeagueRules'][$l]=$r;
  if($actual===($pending[$l]['teams']??$actual))unset($w['officialLeaguePending'][$l]);
 }
 $w['last']['retiredClubs']=$retired;$w['last']['newClubs']=$created;
}
function kf_official_public(array $w): array {
 $out=[];foreach(kf_official_rules($w) as $l=>$r){$below=$l<kf_max_division($w)?kf_official_rule($w,$l+1):null;$r['down']=$below['up']??0;$r['downPlayoffs']=$below['playoffs']??0;$r['retire']=$l===6?2:0;$r['rounds']=2*($r['teams']-1);$r['pending']=$w['officialLeaguePending'][$l]??null;$out[$l]=$r;}
 return $out;
}

/* Preview next season's available calendar dates, not promises of wall-clock kickoff. */
function kf_official_calendar_slots(array $w): array {
 $day=kf_clock($w)+4;
 foreach(kf_cup_calendar($w) as $fixture)if($fixture['type']==='playoff'&&$fixture['day']!==null)$day=max($day,(int)$fixture['day']+4);
 $total=array_sum(array_column(kf_official_rules($w,true),'teams'));
 $maxGroup=(int)ceil($total/16);$groupRounds=$maxGroup%2?$maxGroup:$maxGroup-1;
 $cup=[];for($i=1;$i<=$groupRounds;$i++)$cup[]=$i*2;for($i=1;$i<=4;$i++)$cup[]=$groupRounds*2+$i*4;
 $out=[];for($r=1;$r<=80;$r++){$d=$day+4*($r-1+count(array_filter($cup,fn($x)=>$x<$r)));$out[]=['round'=>$r,'date'=>kf_calendar_date($w,$d)];}
 return $out;
}
