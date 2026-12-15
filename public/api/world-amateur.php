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
 foreach($names as $i=>$name){
  $id='kf-6-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT);
  if(isset($w['clubs'][$id]))throw new LogicException('Amateur club ID already exists');
  while(in_array($name,$used,true))$name.=' 6';$used[]=$name;
  $color=$colors[$i%count($colors)];$crest=kf_found_crest(['primary'=>$color,'secondary'=>$i%2?'#f2ce75':'#e9edf0','ink'=>'#ffffff','border'=>'#f0e5c4','shape'=>$shapes[$i%8],'pattern'=>$patterns[($i+intdiv($i,8))%8],'symbol'=>$symbols[$i]],$color);
  $w['clubs'][$id]=['id'=>$id,'name'=>$name,'level'=>6,'origin'=>6,'color'=>$color,'crest'=>$crest,'nameMode'=>'auto','owner'=>null];
 }
 $w['amateurLeagueVersion']=1;$w['divisionNames'][6]='Любительская лига';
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
