<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
function verify_match(bool $ok,string $why): void {if(!$ok)throw new RuntimeException($why);}
function match_check_protocol(array $m): void {
 $r=$m['report'];$stats=$r['stats'];
 verify_match($stats['home']['possession']+$stats['away']['possession']===100,'possession');
 foreach(['home'=>'hg','away'=>'ag'] as $side=>$score){
  $s=$stats[$side];$against=$stats[$side==='home'?'away':'home'];
  $shots=array_filter($r['shots'],fn($x)=>$x['side']===$side);
  $goals=array_filter($shots,fn($x)=>$x['outcome']==='goal');
  verify_match(count($shots)===$s['shots']&&count($goals)===$m[$score]&&$s['onTarget']===$m[$score]+$against['saves'],'shot accounting');
  verify_match($s['shots']<=$s['chances']&&$s['chances']<=$s['advances'],'progression');
  foreach($shots as $x){
   $id=$m[$side];$pid=$x['playerId'];$t=$x['minute'];
   verify_match(kf_match_minutes($r,$id,$pid,$t)>0,'shooter on pitch');
   foreach(array_merge($r['injuries'],$r['cards']) as $row)if($row['playerId']===$pid&&($row['color']??'red')==='red')
    verify_match($t<$row['minute'],'no shots after exit');
  }
 }
 verify_match(count($r['goals'])===$m['hg']+$m['ag'],'one scorer per goal');
}
$base=kf_init('fixture-equality-v1');kf_store_init($base);kf_enable_shared_career($base);
$a='kf-5-01';$b='kf-5-02';$uid='707';kf_claim($base,$uid,$a,'coach');
foreach([$a,$b] as $id)kf_academy_init($base,$id);
foreach(['main'=>'event','youth'=>'youthEvent','academy'=>'academyEvent'] as $team=>$slot){
 $w=$base;$key='same-'.$team;
 $m=['home'=>$a,'away'=>$b,'styles'=>[],'humans'=>[$a],'hg'=>null,'ag'=>null,'readyDeadline'=>1120];
 $e=['id'=>$key,'label'=>$team,'type'=>'league','round'=>0,'scheduled'=>true,'standings'=>true,'day'=>0,
  'start'=>1000,'deadline'=>1120,'complete'=>false,'matches'=>[$m],'byes'=>[],$team=>true];
 $view=kf_fixture_world($w,$e,$m);$xi=kf_live_line($view,$a);
 $cfg=['formation'=>'4-4-2','style'=>'attack','press'=>'high','tempo'=>'fast','buildUp'=>'vertical','width'=>'wide','lineup'=>$xi];
 if($team==='academy')kf_academy_action($w,$a,$uid,$cfg+['op'=>'tactics','club'=>$a]);
 else kf_set_tactics($w,$a,$cfg+['youth'=>$team==='youth']);
 $w[$slot]=$e;
 $quick=$live=$auto=$w;
 // Simulate a stale client. The scheduled fixture uses the saved style.
 kf_ready($quick,$uid,$key,'defense',1001,'quick');
 kf_ready($live,$uid,$key,'balanced',1001,'normal');
 $visible=kf_live_public($live[$slot]['matches'][0]['live']);
 verify_match(!$visible['shots']&&!$visible['injuries']&&!isset($visible['kickoff'])&&!isset($visible['second']),'no future events');
 $live=json_decode(kf_world_payload($live),true,512,JSON_THROW_ON_ERROR);
 kf_live_tick($live,1071,$slot);kf_shared_tick($auto,1200);
 $ai=$m;$ai['humans']=[];$ai=kf_sim($w,$e,$ai);
 $fast=$quick[$slot]['matches'][0];match_check_protocol($fast);
 verify_match($fast['report']['initial'][$a]===$xi&&$fast['styles'][$a]==='attack','own roster and tactics '.$team);
 foreach([$live[$slot]['matches'][0],$auto[$slot]['matches'][0],$ai] as $other){
  foreach(['goals','shots','cards','stats','injuries','substitutions','initial'] as $k)
   verify_match($fast['report'][$k]===$other['report'][$k],$team.' mode parity '.$k);
 }
 verify_match($quick['fatigue']===$live['fatigue']&&$quick['fatigue']===$auto['fatigue'],'load parity');
 verify_match(!empty($quick['matchCondition'])&&$quick['matchCondition']===$live['matchCondition']
  &&$quick['matchCondition']===$auto['matchCondition'],'form and morale parity '.$team);
 $saved=kf_world_payload($quick);
 kf_finish($quick,$slot);kf_live_tick($quick,1300,$slot);
 try{kf_ready($quick,$uid,$key,'balanced',1301,'quick');throw new RuntimeException('replay');}catch(DomainException $ex){}
 verify_match($saved===kf_world_payload($quick)&&kf_sim($quick,$e,$fast)===$fast,'single settlement '.$team);
 if($team!=='main'){
  $copy=$w;$copy['rosterOverrides'][$a]=[];$copy['tactics'][$a]=['style'=>'defense'];
  verify_match(kf_sim($copy,$e,$m)['report']['shots']===$fast['report']['shots'],'senior isolation');
 }
 echo "PASS $team live, reload, quick, timeout, AI and settlement\n";
}
foreach(['buildUp','width'] as $k){
 $bad=$base;
 try{kf_set_tactics($bad,$a,['lineup'=>kf_live_line($base,$a),'style'=>'attack',$k=>'bogus']);throw new RuntimeException('invalid tactic accepted');}catch(DomainException $ex){}
 verify_match($bad===$base,'atomic tactics');
}
$w=$base;$line=kf_live_line($w,$a);$plan=kf_match_plan($w,$a,'4-4-2','balanced');
$players=kf_lineup_slots($w,$a)['players'];$raw=kf_match_line($w,$players,$plan);
$players[9]['morale']=50;$players[9]['form']=50;
verify_match(kf_match_line($w,$players,$plan)===$raw,'missing values neutral');
foreach(['morale','form','rating'] as $k){
 $changed=$players;$changed[9][$k]=1;
 verify_match(kf_match_line($w,$changed,$plan)[$line[9]]['finish']<$raw[$line[9]]['finish'],$k);
}
$initial=kf_match_units($raw,1,1);$end=kf_match_units($raw,1,90);
$fresh=kf_match_units(kf_match_line($w,$players,$plan,[$line[9]=>70]),1,90);
verify_match($initial['attack']>$end['attack']&&$fresh['attack']>$end['attack'],'minutes affect duels');
$w['clubs'][$a]['profession']='manager';
foreach(['youth','academy'] as $team){
 $role=$team==='academy'?'academy-coach':'coach-youth';
 if($team==='academy')$w['academies'][$a]['staff']['green']=true;
 else $w['clubs'][$a]['coaches']['youth']=['enabled'=>true,'tier'=>'green'];
 $view=fn($state)=>kf_fixture_world($state,[$team=>true],['home'=>$a,'away'=>$b]);
 $before=kf_match_plan($view($w),$a,'4-4-2','balanced');$w['staffDevelopment'][$a][$role]['total']=max(KF_STAFF_DEV_LEVELS);
 $after=kf_match_plan($view($w),$a,'4-4-2','balanced');
 verify_match($after['level']>$before['level']&&$after['coach']['build']>$before['coach']['build']&&$after['load']<$before['load'],'real '.$role);
}
$goals=$shots=$draws=$wins=$injuries=$reds=0;$n=160;$start=hrtime(true);
for($i=0;$i<$n;$i++){
 $event=['type'=>'league','id'=>'range-'.$i];$m=kf_sim($base,$event,['home'=>$a,'away'=>$b]);
 match_check_protocol($m);$r=$m['report'];
 $goals+=$m['hg']+$m['ag'];$shots+=count($r['shots']);$draws+=(int)($m['winner']===null);$wins+=(int)($m['winner']===$a);
 $injuries+=count($r['injuries']);$reds+=count(array_filter($r['cards'],fn($x)=>$x['color']==='red'));
 kf_match_archive($m);$restored=kf_match_restore($base,$m,'main',$event['id']);
 foreach([$a,$b] as $club)foreach($r['initial'][$club] as $pid)
  verify_match(kf_match_minutes($r,$club,$pid)===kf_match_minutes($restored,$club,$pid),'minutes round trip');
}
verify_match($goals>1.6*$n&&$goals<4*$n&&$shots>17*$n&&$shots<33*$n&&$draws>12&&$draws<72&&$wins>10&&$wins+$draws<$n&&$injuries&&$reds,'distribution');
printf("PASS %d fixtures %.2f goals %.2f shots %d draws %d injuries %d reds %.2f ms/game\n",$n,$goals/$n,$shots/$n,$draws,$injuries,$reds,(hrtime(true)-$start)/1e6/$n);

// First-half pause with a forged score and client attributes. Only eligible
// player IDs and the authorised tactical command can affect future episodes.
$game=$base;
kf_start($game,['type'=>'league','label'=>'test','pairs'=>[[$a,$b]],'byes'=>[]],100);
$key=$game['event']['id'];kf_ready($game,$uid,$key,'balanced',101,'normal');
kf_live_tick($game,112);$payload=['event'=>$key];kf_pause_match($game,$uid,$payload,112,false);
$l=$game['event']['matches'][0]['live'];$seen=kf_live_public($l);$xi=$l['lineups'][$a];
$out=$xi[9];$in=current(array_filter(kf_roster($game,$a),fn($p)=>$p['position']==='НАП'&&!in_array($p['id'],$xi,true)));
$xi[9]=$in['id'];
kf_pause_match($game,$uid,$payload+['pauseAt'=>112,'lineup'=>$xi,'style'=>'attack','seed'=>'client','hg'=>44,'stats'=>[],'fatigue'=>[]],116,true);
$after=kf_live_public($game['event']['matches'][0]['live']);
foreach(['stats','shots','goals','cards','warnings','injuries','possession'] as $k)verify_match($seen[$k]===$after[$k],'frozen '.$k);
kf_live_tick($game,180);$m=$game['event']['matches'][0];match_check_protocol($m);
verify_match(kf_match_minutes($m['report'],$a,$out)===$l['minute']&&kf_match_minutes($m['report'],$a,$in['id'])===90-$l['minute'],'actual substitution minutes');
verify_match($m['hg']<44&&$game['seed']===$base['seed'],'server authority');
echo "PASS pause keeps events, statistics and actual minutes\n";
