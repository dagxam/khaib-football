<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
function match_assert(bool $ok,string $why): void {if(!$ok)throw new RuntimeException($why);}
$w=kf_init('fixture-regression');kf_store_init($w);kf_enable_shared_career($w);
$a='kf-5-01';$b='kf-5-02';$c='kf-5-03';$d='kf-5-04';$uid='7123';
kf_claim($w,$uid,$a,'president');$w['clubs'][$a]['president']=true;
$w['wallets'][$a]=100000;kf_academy_init($w,$a);kf_academy_init($w,$b);
$m=['home'=>$a,'away'=>$b,'styles'=>[],'humans'=>[$a],'hg'=>null,'ag'=>null];
$e=['id'=>'test','type'=>'league','scheduled'=>true];
$base=$w;
$w['clubs'][$a]['coaches']['main']=['tier'=>'red','enabled'=>true];
$w['staffDevelopment'][$a]['coach-main']['total']=360;
match_assert(kf_match_coach($w,$a,'main')['level']===10,'full professional scale');
match_assert(kf_match_coach($w,$a,'youth')===['level'=>1,'skills'=>[]]
 &&kf_youth_controller($w,$a)===$uid,'no implicit senior appointment');
foreach(['youth','academy'] as $team){
 $event=$e+[$team=>true];
 match_assert(kf_sim($base,$event,$m)===kf_sim($w,$event,$m),'isolated coach '.$team);
}
$w['medicalStaff'][$a]=[KF_DOCTOR];$w['clubs'][$a]['psychologists']=['gold'=>true];
$w['staffDevelopment'][$a]['surgeon']['total']=252;
$w['staffDevelopment'][$a]['psychologist']['total']=160;
$young=kf_match_staff(kf_fixture_world($w,$e+['youth'=>true],$m),$a);
match_assert(isset($young['surgeon'],$young['psychologist']),'club appointments explicitly cover U19');
match_assert(kf_sim($base,$event,$m)===kf_sim($w,$event,$m),'academy has no senior support');
foreach(['main','youth','academy'] as $team){
 $event=$e+[$team=>true];
 $view=kf_fixture_world($w,$event,$m);$pid=kf_live_line($view,$a)[0];
 $test=$w;$test['cardBans'][$pid]=1;
 $preview=kf_match_preview($test,$a,$team);$match=kf_sim($test,$event,$m);
 match_assert(!in_array($pid,$preview['ids'],true)&&$preview['ids']===$match['report']['initial'][$a],'eligible XI '.$team);
 $test['fatigue']=array_fill_keys($preview['ids'],90);
 $rest=kf_match_preview($test,$a,$team);
 match_assert($rest['fatigue']===90&&$rest['strength']<$preview['strength'],'server preview reacts to fitness '.$team);
}
$ps=kf_lineup_slots($w,$a)['players'];$pid=$ps[0]['id'];$ac=$w['academies'][$a]['players'][0]['id'];
$regular=$w;$regular['staffDevelopment'][$a]['surgeon']['total']=0;
foreach([[$base,8],[$regular,10],[$w,13]] as [$copy,$rate]){
 $copy['fatigue']=[$pid=>85,$ac=>85];kf_fatigue_recover($copy);
 match_assert(kf_fatigue($copy,$pid)===85-$rate&&kf_fatigue($copy,$ac)===77,'recovery rate and academy isolation');
}
$prepared=$w;
kf_calendar_training($prepared,$a,false,'upcoming');
$again=$prepared;
kf_staff_prepare($prepared,$a,false,$b,'upcoming-prep');
kf_staff_prepare($again,$a,false,$b,'upcoming-prep');
match_assert(kf_roster($prepared,$a)===kf_roster($again,$a)
 &&$prepared['trainingReports']===$again['trainingReports']
 &&kf_sim($prepared,$e,$m)===kf_sim($again,$e,$m),'identical preparation through kickoff');
$plan=kf_match_plan($w,$a,'4-4-2','balanced');$line=kf_match_line($w,$ps,$plan);
$weaker=$ps;$weaker[0]['skills']['passing']=0;
$units=kf_match_units($line,1.,1);
$poor=kf_match_units(kf_match_line($w,$weaker,$plan),1.,1);
match_assert($units['build']>$poor['build']&&$units['keeping']===$poor['keeping'],'keeper distribution is not save ability');
$weaker=$ps;$weaker[0]['skills']['keeping']=0;
match_assert(kf_match_units(kf_match_line($w,$weaker,$plan),1.,1)['keeping']<$units['keeping'],'keeper saves');
foreach([1,5,9] as $i){
 $weaker=$ps;$weaker[$i]['skills']['passing']=0;
 $key=$ps[$i]['id'];
 match_assert(kf_match_line($w,$weaker,$plan)[$key]['value']<$line[$key]['value'],'outfield passing '.$i);
}
foreach($line as $key=>&$player){
 $player['entered']=$key===$pid?21:0;
 $player['base']=kf_rand($key,99);
 $player['load']=5+kf_rand('load'.$key,28);
}unset($player);
for($minute=21;$minute<=90;$minute++){
 $actual=kf_match_units($line,1.,$minute);
 if(!isset($cache)||$minute>=$cache['nextChange'])$cache=$actual;
 match_assert($cache===$actual,'minute cache '.$minute);
}
$live=$w;$live['event']=$e+['complete'=>false,'deadline'=>1000];$running=$m;
kf_start_live($live,$running,100);$fixed=$running;
$live['fatigue'][$pid]=100;$live['matchCondition'][$pid]=[1,1];
unset($live['clubs'][$a]['psychologists'],$live['medicalStaff'][$a],$live['clubs'][$a]['coaches']);
kf_fixture_second(kf_fixture_world($w,$e,$running),$e,$running);
kf_fixture_second(kf_fixture_world($live,$e,$fixed),$e,$fixed);
match_assert($running['live']['second']===$fixed['live']['second'],'kickoff condition and staff survive a day change');
$view=kf_fixture_world($w,$e,$m);$raw=kf_fixture_start($view,$e,$m,false);
foreach([1,13,22,44] as $minute)
 match_assert(kf_half($view,$e,$raw,1,$minute)===$raw['live']['first'],'recompute unchanged tail '.$minute);
echo "PASS appointments, frozen staff, preview, player skills, recovery and minute cache\n";

$w['clubs'][$a]['clubManager']=['enabled'=>true,'tier'=>'red','profile'=>['skills'=>array_fill_keys(kf_xp_keys('manager'),40)]];
$senior=$trained=$w;
$senior['staffDevelopment'][$a]['club-manager']['total']=360;
$trained['clubs'][$a]['clubManager']['profile']['skills']['negotiation']=100;
$days=static function($copy)use($a){
 $total=0;for($i=0;$i<500;$i++)$total+=kf_staff_dev_negotiation_days($copy,$a,'deal-'.$i,3);
 return $total;
};
match_assert($days($senior)<$days($trained)&&$days($trained)<$days($w),'manager skill and XP reduce negotiation time');
match_assert(kf_sim($w,$e,$m)===kf_sim($senior,$e,$m)&&kf_sim($w,$e,$m)===kf_sim($trained,$e,$m),'no manager goals');
kf_manager_assignment($senior,$a,$uid,['task'=>'recruit','position'=>'ПЗ','minimum'=>25,'budget'=>10000]);
$proposal=end($senior['staffRequests'][$a]);
match_assert(str_contains($proposal['reason'],'Другие варианты')&&kf_balance($senior,$a)===kf_balance($w,$a),'delegated recruitment, no spend');
echo "PASS 500 paired negotiations and delegated recruitment\n";

$match=static fn($home,$away,$hg,$ag)=>compact('home','away','hg','ag');
$round=['type'=>'league','id'=>'r1','matches'=>[$match($a,$b,3,1),$match($c,$d,2,0)]];
$next=['type'=>'league','id'=>'r2','complete'=>false,'matches'=>[$match($a,$c,1,1),$match($b,$d,null,null)]];
$table=$base;$table['event']=$next;
$table['results']=[$round,$round,$next,['friendly'=>true]+$round,['extra'=>'event']+$round,
 ['type'=>'cup']+$round,['standings'=>false]+$round,['type'=>'league','id'=>'partial','matches'=>[$match($a,$d,1,null)]]];
$rows=kf_rows($table,5);$index=array_column($rows,null,'id');
match_assert($rows[0]['id']===$a&&$rows[1]['id']===$c&&$index[$a]===['id'=>$a,'p'=>2,'w'=>1,'d'=>1,'l'=>0,'gf'=>4,'ga'=>2,'pts'=>4],'points, goals, ties and duplicate IDs');
match_assert($index[$b]['l']===1&&$index[$b]['pts']===0&&array_sum(array_column($rows,'p'))===6,'losses and incomplete matches');
$table['results'][]=['id'=>'r3','type'=>'league','matches'=>[$match($c,$b,4,0),$match($a,$d,1,0)]];
match_assert(kf_rows($table,5)[0]['id']===$c,'goal difference before goals scored');
echo "PASS league-only totals, tie breakers, no duplicate settlement\n";
