<?php
declare(strict_types=1);

// All match tuning uses a 0..100 scale. A missing attribute contributes no edge.
// Overall is a display value. Each duel blends the slot skill and rating once.
const KF_MATCH = [
 'rating'=>.36, 'wrongRole'=>.80, 'wrongDetail'=>.96, 'fatigue'=>.00265,
 'chemistry'=>.0016, 'form'=>.0014, 'morale'=>.001, 'level'=>.005,
 'baseLoad'=>20, 'pressLoad'=>4, 'tempoLoad'=>3, 'staminaStep'=>15,
 'loadManagement'=>.023, 'injury'=>.000145, 'injuryCap'=>.30,
 'possession'=>.50, 'home'=>.019, 'midfield'=>.0030, 'extraMan'=>.023,
 'advance'=>.64, 'build'=>.0033, 'chance'=>.67, 'duel'=>.0034,
 'shot'=>.62, 'space'=>.0030, 'target'=>.37, 'accuracy'=>.0024,
 'goal'=>.295, 'finish'=>.0036, 'quality'=>.102,
 'coachBuild'=>.00072, 'coachBlock'=>.00065, 'coachFinish'=>.00035,
 'press'=>.047, 'tempo'=>.048, 'width'=>.024, 'mentality'=>.044,
 'midCount'=>.019, 'forwardCount'=>.035, 'backCount'=>.032,
 'late'=>.035, 'minChance'=>.025, 'maxChance'=>.95
];

function kf_match_value(mixed $v,float $default=50): float {
 return is_numeric($v)?max(0.,min(100.,(float)$v)):$default;
}

// Read only the current appointment. Keep development, career XP and the
// academy's own staff card separate from the manager and club budget.
function kf_match_staff(array $w,string $id): array {
 if(isset($w['kickoffStaff'][$id])){
  $s=$w['kickoffStaff'][$id];
  // Games already at half time when this module was installed.
  return isset($s['skills'])?$s:['level'=>$s[1]??1,'skills'=>$s[4]??[]];
 }
 $team=$w['simulationTeam']??'main';
 $staff=kf_match_coach($w,$id,$team);
 // The club lists both specialists for the first team and U19 only.
 if($team!=='academy'){
  foreach(['surgeon','psychologist'] as $role){
   if(!kf_staff_dev_slot($w,$id,$role)['active']
    &&!($role==='surgeon'&&kf_auto_club($w,$id)&&kf_has_doctor($w['medicalStaff'][$id]??[])))continue;
   $card=kf_staff_dev_stats($role,kf_staff_dev_xp($w,$id,$role));
   $staff[$role]=kf_match_support($card['level'],array_column($card['attributes'],'value','key'));
  }
 }
 return $staff;
}

// Combine the current appointment and each skill into one bounded proficiency.
// An absent specialist has zero effect. A junior hire already helps.
function kf_match_support(int $level,array $skills): array {
 $progress=($level-1)/(count(KF_STAFF_DEV_LEVELS)-1);
 foreach($skills as $k=>$v)$skills[$k]=min(1.,.45*$progress+.55*kf_match_value($v)/100);
 return $skills;
}

function kf_match_coach(array $w,string $id,string $team): array {
 $youth=$team==='youth';
 $none=['level'=>1,'skills'=>[]];
 if($team==='academy'){
  if(!kf_staff_dev_slot($w,$id,'academy-coach')['active'])return $none;
  $card=kf_staff_dev_stats('academy-coach',kf_staff_dev_xp($w,$id,'academy-coach'));
  return ['level'=>$card['level'],'skills'=>array_column($card['attributes'],'value','key')];
 }
 $staff=kf_sport_staff($w,$id,$youth);
 if(!$staff){
  if($youth)return $none;
  $uid=$w['employees'][$id]['coach']['uid']??(kf_profession($w,$id)==='coach'?($w['clubs'][$id]['owner']??null):null);
  if($uid===null)return $none;
  $p=$w['managers'][$uid]??[];
  return ['level'=>kf_specialty_level($p,'coach'),'skills'=>$p['skillAttributes']['coach']??[]];
 }
 $level=$staff['level'];$skills=$staff['staff']['profile']['skills']??[];
 if($staff['source']==='coach'){
  $slot=$staff['slot'];$role='coach-'.$slot;
  $card=kf_staff_dev_stats($role,kf_staff_dev_xp($w,$id,$role));
  $level=$slot==='youth'?$card['level']:max($card['level'],$staff['level']);
  if($slot==='youth')$skills=array_column($card['attributes'],'value','key');
  else $skills=kf_hire_skills($w,$id,$role,$w['clubs'][$id]['coaches'][$slot]['profile']??[],
   $staff['staff']['tier'],kf_staff_dev_xp($w,$id,$role));
 }
 return ['level'=>$level,'skills'=>$skills];
}

function kf_duel_coaching(array $skills,bool $youth): array {
 $s=static fn(string $k)=>kf_match_value($skills[$k]??null);
 if(isset($skills['game-intelligence'])){
  $build=$s('game-intelligence');$block=$s('coordination');$finish=$s('training');
  $prep=.65*$s('training')+.35*$s('talent-development');$cohesion=$s('upbringing');
 }elseif(isset($skills['tactical-training'])){
  $build=$block=$s('tactical-training');$finish=$s('technique');
  $prep=.75*$s('physical-development')+.25*$s('reserve-preparation');
  $cohesion=.65*$build+.35*$s('unlocking-potential');
 }else{
  $tactics=$s('tactics');$analysis=$s('analysis');$prep=$s('preparation');
  $build=.45*$tactics+.35*$analysis+.20*$prep;
  $block=.45*$s('discipline')+.35*$tactics+.20*$analysis;
  $finish=.50*$s('motivation')+.35*$prep+.15*$analysis;
  $cohesion=$s('motivation');
  if($youth){
   $build=.85*$build+.15*$s('youth');$cohesion=.65*$cohesion+.35*$s('youth');
  }
 }
 return compact('build','block','finish','prep','cohesion');
}

function kf_match_plan(array $w,string $id,string $formation,string $style): array {
 $cfg=$w['tactics'][$id]??[];$staff=kf_match_staff($w,$id);
 $coach=kf_duel_coaching($staff['skills'],($w['simulationTeam']??'main')==='youth');
 // Hired coaches have ten levels. Career levels continue with diminishing returns.
 $level=max(0,$staff['level']-1);$steps=count(KF_STAFF_DEV_LEVELS)-1;
 if($level>$steps)$level=$steps+3*($level-$steps)/$level;
 $doctor=$staff['surgeon']??[];$psych=$staff['psychologist']??[];
 $press=['low'=>-1,'high'=>1][$cfg['press']??'normal']??0;
 $tempo=['slow'=>-1,'fast'=>1][$cfg['tempo']??'normal']??0;
 $width=['narrow'=>-1,'wide'=>1][$cfg['width']??'normal']??0;
 $intent=['defense'=>-1,'attack'=>1][$style]??0;
 $buildUp=$cfg['buildUp']??'mixed';
 $load=KF_MATCH['baseLoad']+KF_MATCH['pressLoad']*$press+KF_MATCH['tempoLoad']*$tempo
  -KF_MATCH['loadManagement']*($coach['prep']-50)-.28*$level
  -(2+.5*max(0,$press+$tempo))*($doctor['recovery']??0);
 $links=$w['teamChemistry'][$id][$w['simulationTeam']??'main']??[];
 return compact('coach','doctor','psych','level','press','tempo','width','intent','buildUp','load','links','formation')+['factors'=>kf_tactic_factors($cfg)];
}
function kf_match_load(array $p,array $plan): int {
 return max(5,min(32,(int)round($plan['load'])-intdiv((int)kf_match_value($p['skills']['stamina']??null),KF_MATCH['staminaStep'])));
}
function kf_match_fatigue(int $base,int $load,int $minutes): int {
 return min(100,$base+(int)round($load*max(0,min(90,$minutes))/90));
}

// Compile the actual slots once per half. Never refill a vacant slot after a red.
function kf_match_line(array $w,array $players,array $plan,array $entries=[]): array {
 $roles=kf_formation_roles($plan['formation']);$details=kf_formation_details($plan['formation']);
 $line=[];
 foreach($players as $i=>$p){
  if(!$p)continue;
  $pid=$p['id'];$role=$roles[$i];$rating=kf_match_value($p['rating']??null);
  $fit=$p['position']!==$role?KF_MATCH['wrongRole']:
   (isset($p['positionDetail'])&&$p['positionDetail']!==$details[$i]?KF_MATCH['wrongDetail']:1.);
  [$form,$morale]=$w['matchCondition'][$pid]??[$p['form']??50,$p['morale']??50];
  $mind=$plan['psych'];$morale=kf_match_value($morale);
  $morale+=max(0,65-$morale)*($mind['motivation']??0)*.6;
  $fit*=1+(kf_match_value($form)-50)*KF_MATCH['form']+($morale-50)*KF_MATCH['morale'];
  // Outfield rating cannot turn an emergency keeper into a specialist.
  $weight=$p['position']===$role?KF_MATCH['rating']:0.;
  $s=[];
  foreach(KF_TRAIN_SKILLS as $k){
   $v=kf_match_value($p['skills'][$k]??null,$rating);
   $s[$k]=$fit*($v+$weight*($rating-$v));
  }
  // There are seven player skills. Pace/defence model reaction/positioning,
  // and passing/dribbling model distribution. No invented player attributes.
  [$unit,$value]=match($role){
   'ВРТ'=>['keeping',.80*$s['keeping']+.10*$s['defense']+.07*$s['pace']+.03*$s['dribbling']],
   'ЗАЩ'=>['defense',.63*$s['defense']+.19*$s['pace']+.10*$s['stamina']+.08*$s['passing']],
   'ПЗ'=>['control',.39*$s['passing']+.26*$s['dribbling']+.16*$s['stamina']+.08*$s['pace']+.07*$s['defense']+.04*$s['attack']],
   'НАП'=>['attack',.53*$s['attack']+.20*$s['dribbling']+.13*$s['pace']+.07*$s['stamina']+.07*$s['passing']]
  };
  $line[$pid]=['id'=>$pid,'name'=>$p['name'],'country'=>$p['country']??null,'role'=>$role,
   'base'=>kf_fatigue($w,$pid),'load'=>kf_match_load($p,$plan),'entered'=>$entries[$pid]??0,
   'unit'=>$unit,'value'=>$value,'keeper'=>$s['keeping'],
   'pass'=>.8*$s['passing']+.2*$s['dribbling'],
   'run'=>.48*$s['dribbling']+.32*$s['pace']+.20*$s['attack'],
   'mark'=>.70*$s['defense']+.20*$s['pace']+.10*$s['stamina'],'finish'=>.86*$s['attack']+.14*$s['dribbling']];
 }
 return $line;
}
function kf_match_cohesion(array $line,array $plan): float {
 $chem=$plan['links']?kf_chemistry($plan['links'],array_keys($line)):40;
 $training=1+($plan['coach']['cohesion']-50)*.004;
 $links=kf_match_value($chem,40)-40;
 $adapt=max(0,60-$chem)*($plan['psych']['adaptation']??0)*.25;
 $teamwork=($plan['psych']['cohesion']??0)*.012;
 return 1+($links+$adapt)*KF_MATCH['chemistry']*$training+$teamwork+$plan['level']*KF_MATCH['level'];
}
function kf_match_units(array $line,float $factor,int $minute): array {
 $units=['attack'=>0.,'control'=>0.,'defense'=>0.,'keeping'=>0.];$n=array_fill_keys(array_keys($units),0);
 $nextChange=91;$emergency=0;$delivery=0.;$outlet=0.;$weights=[];$total=0;$players=[];$backs=[];$midfield=[];
 foreach($line as $pid=>$p){
  $fatigue=kf_match_fatigue($p['base'],$p['load'],$minute-$p['entered']);
  // Exact next rounded load change. Most players hold the same value for several minutes.
  if($fatigue<100){
   $next=$p['entered']+(int)ceil((90*($fatigue-$p['base'])+45)/$p['load']);
   $nextChange=min($nextChange,$next);
  }
  $fit=1-KF_MATCH['fatigue']*$fatigue;
  $k=$p['unit'];$units[$k]+=$p['value']*$fit;$n[$k]++;
  $emergency=max($emergency,$p['keeper']*$fit);
  if($k==='keeping'){$delivery=$p['pass']*$fit;continue;}
  if($k==='control')$midfield[]=$p['value']*$fit*$factor;
  if($k==='defense'){$backs[]=$p['mark']*$fit;$outlet+=$p['pass']*$fit;}
  $players[$pid]=[$p['run']*$fit,$p['finish']*$fit];
  $total+=max(1,(int)round($p['finish']*$fit*(['attack'=>5,'control'=>2,'defense'=>1][$k])));
  $weights[$pid]=$total;
 }
 // Do not clip the stronger side's chemistry/coach edge at 100 in duels.
 foreach($units as $k=>$sum)$units[$k]=$sum/max(1,$n[$k])*($k==='keeping'?1:$factor);
 if(!$n['keeping'])$units['keeping']=min(35.,$emergency);
 $units['overall']=min(100.,array_sum(array_map(fn($v,$count)=>$v*$count,$units,$n))/11);
 $build=.80*$units['control']+.12*$outlet/max(1,$n['defense'])+.08*$delivery;
 return $units+compact('n','players','backs','total','weights','build','nextChange','midfield');
}
function kf_match_preview(array $w,string $id,string $team): array {
 $view=kf_fixture_world($w,[$team=>true],['home'=>$id,'away'=>$id]);
 $slots=kf_lineup_slots($view,$id);
 $players=array_filter($slots['players']);
 $loads=array_map(fn($p)=>kf_fatigue($w,$p['id']),$players);
 return ['ids'=>array_values(array_column($players,'id')),'formation'=>$slots['formation'],
  'strength'=>(int)round(kf_team_attributes($view,$id,$slots)['overall']),
  'fatigue'=>(int)round(array_sum($loads)/max(1,count($players)))];
}
function kf_team_attributes(array $w,string $id,?array $slots=null): array {
 $slots??=kf_lineup_slots($w,$id);
 $plan=kf_match_plan($w,$id,$slots['formation'],$w['tactics'][$id]['style']??'balanced');
 $line=array_diff_key(kf_match_line($w,$slots['players'],$plan),$w['sentOff'][$id]??[]);
 return kf_match_display(kf_match_units($line,kf_match_cohesion($line,$plan),0));
}
function kf_match_display(array $units): array {
 return array_map(static fn($v)=>min(100.,$v),array_slice($units,0,5,true));
}

// These are situational offsets, not a second strength calculation.
function kf_tactic_factors(array $cfg): array {
 $high=['low'=>-1,'high'=>1][$cfg['press']??'normal']??0;
 $fast=['slow'=>-1,'fast'=>1][$cfg['tempo']??'normal']??0;
 return ['attack'=>1.+KF_MATCH['tempo']*$fast,'defense'=>1.-KF_MATCH['press']*$high];
}
function kf_match_tactics(array $p,array $q): array {
 $press=$p['press'];$risk=$q['press'];$fast=$p['tempo'];$wide=$p['width'];
 $possession=$p['buildUp']==='possession';$direct=$p['buildUp']==='vertical';$counter=$p['buildUp']==='counter';
 // Pressing steals time from short passing, leaving space behind. A deep
 // block concedes the ball. Fast play trades accuracy for more attempts.
 $initiative=.026*$press-.010*$fast+.012*$p['intent']+.034*$possession-.020*$direct-.035*$counter-.010*$wide;
 $advance=-KF_MATCH['press']*$risk*(1+1.30*$possession-.70*$direct)-.032*$fast
  +.027*$possession-.025*$direct-.015*$counter+.018*$wide;
 $space=KF_MATCH['width']*$wide*(1-$q['width'])+.035*$direct-.050*$possession
  +.036*$risk+.026*$q['intent']+.026*$fast;
 $shot=$p['factors']['attack']-1.+.5*(1.-$q['factors']['defense'])+KF_MATCH['mentality']*$p['intent']
  +.034*$q['intent']+.022*$direct-.03*$possession;
 $accuracy=-.019*$fast-.012*$direct+.017*$possession-.012*$wide;
 $break=$counter?max(-.04,min(.20,.052+.10*$risk+.085*$q['intent']+.08*($q['buildUp']==='possession'))):0.;
 return compact('initiative','advance','space','shot','accuracy','break');
}

// Each minute has independent seeded draws. A tactical change can only alter
// future play. One trace character encodes side and last stage (A..F / G..L).
const KF_MATCH_STAGES=['turnover','duel','chance','miss','save','goal'];
function kf_match_pass(int $draw,float $rate): bool {
 return $draw<65536*max(KF_MATCH['minChance'],min(KF_MATCH['maxChance'],$rate));
}
function kf_match_attack(array $x,array $y,array $a,array $b,array $t,array $r,float $push,bool $transition,?string &$shooter): int {
 $k=KF_MATCH;$numbers=(count($x['players'])-count($y['players']))*.013;
 // The carrier faces a specific midfielder. The other passing options
 // and the team press account for the remainder of this single contest.
 $carrier=$x['midfield']?$x['midfield'][$r[10]%count($x['midfield'])]:0.;
 $marker=$y['midfield']?$y['midfield'][$r[11]%count($y['midfield'])]:0.;
 $progress=.65*($x['build']-$y['control'])+.35*($carrier-$marker);
 $advance=$k['advance']+$k['build']*$progress+$numbers+$t['advance']
  +$k['coachBuild']*($a['coach']['build']-$b['coach']['build']);
 if(!$x['total']||!kf_match_pass($r[2],$advance))return 0;
 $pick=$r[3]*$x['total']/65536;
 foreach($x['weights'] as $pid=>$limit)if($pick<$limit){$shooter=$pid;break;}
 [$run,$finish]=$x['players'][$shooter];
 $mark=$y['backs']?$y['backs'][$r[4]%count($y['backs'])]:$y['control']*.70;
 $gap=.58*($run-$mark)+.42*($x['attack']-$y['defense']);
 $pressure=max(0,$push)+.018*max(0,$b['press']);
 $composure=$pressure*($a['psych']['stress-resilience']??0);
 $open=$t['space']+($transition?$t['break']:0)+$numbers+$push+$composure*.4;
 $organization=($a['coach']['build']-$b['coach']['block'])*$k['coachBlock'];
 if(!kf_match_pass($r[5],$k['chance']+$gap*$k['duel']+$open+$organization))return 1;
 $balance=($x['n']['attack']-2)*$k['forwardCount']-($y['n']['defense']-4)*$k['backCount'];
 if(!kf_match_pass($r[6],$k['shot']+$t['shot']+$gap*$k['space']+$balance+$organization+$push))return 2;
 $quality=max(-1.,min(1.,($r[7]/32768-1)*.70+$open+$gap*.006));
 $aim=$k['target']+$k['accuracy']*($finish-$mark)+$quality*.082+$t['accuracy']+.012*($a['psych']['confidence']??0);
 if(!kf_match_pass($r[8],$aim))return 3;
 $conversion=$k['goal']+$k['finish']*($finish-.86*$y['keeping']-.14*$y['defense'])
  +$quality*$k['quality']+($a['coach']['finish']-$b['coach']['block'])*$k['coachFinish'];
 return kf_match_pass($r[9],min(.77,$conversion))?5:4;
}
function kf_match_stats(string $trace): array {
 $stats=array_fill(0,2,['possession'=>0,'advances'=>0,'chances'=>0,'shots'=>0,'onTarget'=>0,'saves'=>0]);
 for($i=0,$len=strlen($trace);$i<$len;$i++){
  $code=ord($trace[$i])-65;$side=intdiv($code,6);$stage=$code%6;
  $stats[$side]['possession']++;
  if($stage>0)$stats[$side]['advances']++;
  if($stage>1)$stats[$side]['chances']++;
  if($stage>2)$stats[$side]['shots']++;
  if($stage>3)$stats[$side]['onTarget']++;
  if($stage===4)$stats[1-$side]['saves']++;
 }
 if($len){
  $stats[0]['possession']=(int)round(100*$stats[0]['possession']/$len);
  $stats[1]['possession']=100-$stats[0]['possession'];
 }
 return ['home'=>$stats[0],'away'=>$stats[1]];
}

function kf_match_injury(array $line,string $seed,int $minute,array $doctor=[]): ?array {
 $pool=[];$total=0;$prevention=1-.42*($doctor['prevention']??0);
 foreach($line as $pid=>$p){
  $fatigue=kf_match_fatigue($p['base'],$p['load'],$minute-$p['entered']);
  $total+=90+$fatigue;$pool[$pid]=$total;
 }
 if(!$total||kf_rand($seed,100000)>=100000*min(KF_MATCH['injuryCap'],$total*KF_MATCH['injury']*$prevention))return null;
 $pick=kf_rand($seed.'player',$total);
 foreach($pool as $pid=>$limit)if($pick<$limit)return ['minute'=>$minute,'playerId'=>$pid,'player'=>$line[$pid]['name'],
  'severity'=>['light','light','medium','serious'][kf_rand($seed.'severity',4)]];
 return null;
}

function kf_half(array $w,array $event,array $m,int $half,?int $resume=null): array {
 $l=$m['live'];$start=45*($half-1);$cut=$resume??$start;
 $first=$half===2?$l['first']:[];
 $old=$resume===null?[]:$l[$half===1?'first':'second'];
 $out=['hg'=>0,'ag'=>0,'trace'=>substr($old['trace']??'',0,$cut-$start)];
 foreach(['goals','cards','warnings','injuries','shots'] as $kind){
  $out[$kind]=array_values(array_filter($old[$kind]??[],fn($x)=>$x['minute']<=$cut));
 }
 foreach($out['goals'] as $g)$out[$g['side']==='home'?'hg':'ag']++;
 $booked=$gone=$entries=$lines=$plans=$accidents=$units=[];
 foreach(array_merge($first['cards']??[],$out['cards']) as $card){
  if($card['color']==='red')$gone[$card['playerId']]=true;
  else $booked[$card['playerId']]=true;
 }
 foreach(array_merge($first['injuries']??[],$out['injuries']) as $injury)$gone[$injury['playerId']]=true;
 $clubs=[$m['home'],$m['away']];
 $seed=implode('|',[$w['seed'],$w['season'],$event['id'],...$clubs]);
 foreach($clubs as $i=>$id){
  $by=array_column(kf_roster($w,$id),null,'id');
  $sub=$l['adjusted'][$id]??[];
  foreach($sub['moves']??[$sub] as $move)foreach($move['in']??[] as $pid)$entries[$pid]=$move['minute']??45;
  $plan=kf_match_plan($w,$id,$l['formations'][$id]??'4-4-2',$m['styles'][$id]??'balanced');
  $plans[$i]=$plan;
  $players=array_map(fn($pid)=>$by[$pid]??null,$l['lineups'][$id]);
  $lines[$i]=array_diff_key(kf_match_line($w,$players,$plan,$entries),$gone);
  $cohesion[$i]=kf_match_cohesion($lines[$i],$plan);
  $key=$seed.'|injury|'.$id;$at=1+kf_rand($key.'minute',90);
  if(empty($event['friendly'])&&$at>$cut&&$at<=$start+45)$accidents[$at][$i]=$key;
 }
 $tactics=[kf_match_tactics($plans[0],$plans[1]),kf_match_tactics($plans[1],$plans[0])];
 $discipline=['id'=>$event['id'].'-half-'.$half];
 $referee=[];
 foreach(kf_match_cards($w,$discipline,$m,$l['lineups'],$start,45,array_keys($gone),$warnings,array_combine($clubs,$plans),$entries) as $card)
  $referee[$card['minute']][]=$card;
 foreach($warnings as $warning)$referee[$warning['minute']][]=$warning;
 $score=($first['hg']??0)-($first['ag']??0)+$out['hg']-$out['ag'];
 $previous=$out['trace']!==''?intdiv(ord(substr($out['trace'],-1))-65,6):null;
 for($minute=$cut+1;$minute<=$start+45;$minute++){
  foreach($referee[$minute]??[] as $card){
   $pid=$card['playerId'];$i=$card['club']===$clubs[0]?0:1;
   if(!isset($lines[$i][$pid]))continue;
   if(!isset($card['color'])){$out['warnings'][]=$card;continue;}
   $out['cards'][]=$card;
   if($card['color']==='yellow'){
    if(!isset($booked[$pid])){$booked[$pid]=true;continue;}
    $card['color']='red';$card['secondYellow']=true;$out['cards'][]=$card;
   }
   unset($lines[$i][$pid],$units[$i]);
   $cohesion[$i]=kf_match_cohesion($lines[$i],$plans[$i]);
  }
  foreach($accidents[$minute]??[] as $i=>$key){
   $injury=kf_match_injury($lines[$i],$key,$minute,$plans[$i]['doctor']);
   if(!$injury)continue;
   $out['injuries'][]=$injury+['club'=>$clubs[$i]];
   unset($lines[$i][$injury['playerId']],$units[$i]);
   $cohesion[$i]=kf_match_cohesion($lines[$i],$plans[$i]);
  }
  // Use the absolute minute, including immediately after a pause or substitution.
  foreach([0,1] as $i)if(!isset($units[$i])||$minute>=$units[$i]['nextChange'])
   $units[$i]=kf_match_units($lines[$i],$cohesion[$i],$minute);
  $k=KF_MATCH;$r=unpack('n*',hash('sha256',$seed.'|minute|'.$minute,true));
  $late=max(0,($minute-60)/30)*($score<=>0)*$k['late'];
  $share=$k['possession']+$k['home']+$k['midfield']*($units[0]['control']-$units[1]['control'])
   +$k['extraMan']*(count($lines[0])-count($lines[1]))+$k['midCount']*($units[0]['n']['control']-$units[1]['n']['control'])
   +$tactics[0]['initiative']-$tactics[1]['initiative']-$late;
  $i=kf_match_pass($r[1],max(.21,min(.79,$share)))?0:1;$j=1-$i;$pid=null;
  $stage=kf_match_attack($units[$i],$units[$j],$plans[$i],$plans[$j],$tactics[$i],$r,$late*($i?1:-1),$previous===$j,$pid);
  $out['trace'].=chr(65+6*$i+$stage);$previous=$i;
  if($stage<3)continue;
  $p=$lines[$i][$pid];$shot=['minute'=>$minute,'side'=>$i?'away':'home','player'=>$p['name'],'playerId'=>$pid];
  $out['shots'][]=$shot+['outcome'=>KF_MATCH_STAGES[$stage]];
  if($stage===5){
   $out['goals'][]=$shot+['country'=>$p['country'],'club'=>$clubs[$i]];
   $out[$i?'ag':'hg']++;$score+=$i?-1:1;
  }
 }
 if($half===2)foreach($clubs as $i=>$id)$out['final'][$id]=array_slice(kf_match_units($lines[$i],$cohesion[$i],90),0,5,true);
 return $out;
}


// The same load curve is used for duels, the bench, the half-time coach
// and settlement. The roster may have gained a skill by the time rewards run.
function kf_match_automation(array $w,string $id): array {
 if(isset($w['kickoffAuto'][$id]))return $w['kickoffAuto'][$id];
 $team=$w['simulationTeam']??'main';$youth=$team==='youth';
 if($team==='academy'){
  $coach=kf_match_staff($w,$id);
  return $coach['skills']?$coach+['task'=>'balanced']:[];
 }
 if(kf_tactics_locked($w,$id,$youth))return [];
 $s=kf_sport_staff($w,$id,$youth);
 return !$s?[]:kf_match_staff($w,$id)+['task'=>kf_staff_task($w,$id,$team)];
}
function kf_match_interval(array $w,array &$m): void {
 $l=$m['live'];$r=$l['first']+['initial'=>$l['initial'],'substitutions'=>$l['adjusted']];
 foreach($l['lineups'] as $id=>$line)foreach($line as $pid){
  $mins=kf_match_minutes($r,$id,$pid,45);
  $w['fatigue'][$pid]=kf_match_fatigue(kf_fatigue($w,$pid),$l['loads'][$pid]??17,$mins);
 }
 kf_coach_halftime($w,$m);
}
function kf_match_protocol(array $l,int $minute=90): array {
 $first=$l['first'];$second=$l['second']??[];
 $trace=substr(($first['trace']??'').($second['trace']??''),0,$minute);
 $protocol=['lineups'=>$l['lineups'],'initial'=>$l['initial']??$l['lineups'],'substitutions'=>$l['adjusted']??[]];
 foreach(['goals','cards','warnings','injuries','shots'] as $kind){
  $rows=array_merge($first[$kind]??[],$second[$kind]??[]);
  $protocol[$kind]=$minute===90?$rows:array_values(array_filter($rows,fn($row)=>$row['minute']<=$minute));
 }
 if(strlen($trace)===$minute){
  $protocol['stats']=kf_match_stats($trace);
  if($minute<90)$protocol['possession']=$trace;
 }
 return $protocol;
}

// Keep long seasons within the single MEDIUMTEXT world row. Only the live
// broadcast needs every shot and player label. Preserve AI minutes and moves.
function kf_match_archive(array &$m): void {
 if(!isset($m['report']['stats'])||isset($m['report']['squads']))return;
 $r=&$m['report'];unset($r['loads'],$m['doctorRecovery']);
 if(!empty($m['humans'])||!function_exists('gzdeflate'))return;
 $data=[];
 foreach([$m['home'],$m['away']] as $id){
  $data[]=[$r['initial'][$id],$r['substitutions'][$id]??[]];
 }
 $r['squads']=base64_encode(gzdeflate(json_encode($data,JSON_THROW_ON_ERROR)));
 unset($r['shots'],$r['lineups'],$r['initial'],$r['substitutions']);
 if(!$r['injuries'])unset($r['injuries']);
}
function kf_match_restore(array $w,array $m,string $team,string $event): array {
 $r=$m['report']??[];
 if(isset($r['squads'])&&function_exists('gzinflate')){
  $squads=json_decode(gzinflate(base64_decode($r['squads'])),true,512,JSON_THROW_ON_ERROR);
  foreach([$m['home'],$m['away']] as $i=>$id){
   [$r['initial'][$id],$r['substitutions'][$id]]=$squads[$i];
  }
 }
 $r['cards']=kf_saved_cards($w,$m,$team,$event);
 return $r;
}

function kf_shootout(array $w,string $key,string $a,string $b,array $final=[]): bool {
 if(!isset($w['clubs'][$a],$w['clubs'][$b]))return kf_rand($key,2)===1;
 $x=$final[$a]??kf_team_attributes($w,$a);$y=$final[$b]??kf_team_attributes($w,$b);
 $edge=($x['attack']-$y['attack'])*.004+($x['keeping']-$y['keeping'])*.006;
 return kf_rand($key,10000)<round(10000*max(.18,min(.82,.5+$edge)));
}

// Each player has independent opportunities for a foul. No team quota.
// Keep warnings separate from official cards, fines and the season ledger.
function kf_match_cards(array $w,array $event,array $m,array $lineups,int $start=0,int $span=90,array $excluded=[],?array &$warnings=null,array $plans=[],array $entries=[]): array {
 $cards=[];$warnings=[];
 foreach([$m['home'],$m['away']] as $id){
  $key=$w['seed'].'|'.$w['season'].'|discipline|'.$event['id'].'|'.$id.'|'.$start;
  $pressure=['low'=>.82,'normal'=>1.0,'high'=>1.23][$w['tactics'][$id]['press']??'normal']??1;
  $plan=$plans[$id]??kf_match_plan($w,$id,'4-4-2','balanced');
  $calm=$plan['psych']['stress-resilience']??0;
  foreach(kf_roster($w,$id) as $p){
   $pid=$p['id'];if(!in_array($pid,$lineups[$id]??[],true)||in_array($pid,$excluded,true))continue;
   $a=kf_aggression($p)/100;if($a<=0)continue;
   $role=['ВРТ'=>.16,'ЗАЩ'=>1.20,'ПЗ'=>1.04,'НАП'=>.76][$p['position']]??1.0;
   $base=kf_fatigue($w,$pid);$load=kf_match_load($p,$plan);$entry=$entries[$pid]??0;
   $steps=max(1,(int)ceil($span/22.5));$warned=false;$booked=0;
   for($i=0;$i<$steps;$i++){
    $k=$key.'|'.$pid.'|'.$i;
    $lo=intdiv($span*$i,$steps);$hi=intdiv($span*($i+1),$steps);
    $minute=$start+$lo+1+kf_rand($k.'|minute',max(1,$hi-$lo));
    if($minute<=$entry)continue;
    $fatigue=kf_match_fatigue($base,$load,$minute-$entry)/100;
    // Preparation already affects aggression. Composure only mitigates
    // reckless fouls under pressure, leaving the tactical press intact.
    $chance=(.013+.091*$a)*$role*$pressure*(1+.25*$fatigue)*(1-.32*$calm);
    if(kf_rand($k.'|foul',1000000)>=$chance*1000000*$span/($steps*22.5))continue;
    $yellow=.04+.48*$a+.11*$a*$a+.03*$fatigue;
    $red=(.0004+.024*($a**4))*(1-.35*$calm);
    $item=['club'=>$id,'playerId'=>$pid,'player'=>$p['name'],'minute'=>$minute];
    $severity=kf_rand($k.'|severity',1000000)/1000000;
    if($severity<$red){$cards[]=$item+['color'=>'red'];break;}
    if($severity<$red+$yellow+($warned?.12:0)){
     $cards[]=$item+['color'=>'yellow'];if(++$booked===2)break;
    }elseif(!$warned){$warnings[]=$item;$warned=true;}
   }
  }
 }
 $sort=fn($a,$b)=>$a['minute']<=>$b['minute']?:strcmp($a['playerId'],$b['playerId']);
 usort($cards,$sort);usort($warnings,$sort);return $cards;
}
