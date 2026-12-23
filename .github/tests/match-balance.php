<?php
declare(strict_types=1);
// Run the same script against a clean checkout with --measure (no new assertions).
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
function balance_world(string $team,int $strength,array $options=[]): array {
 static $template;
 if(!$template){
  $template=kf_init('paired-balance');kf_store_init($template);kf_enable_shared_career($template);
  foreach(['kf-5-01','kf-5-02'] as $i=>$club){
   $template['clubs'][$club]['owner']=(string)(101+$i);
   $template['clubs'][$club]['president']=true;
   kf_academy_init($template,$club);
  }
 }
 $w=$template;
 foreach(['kf-5-01','kf-5-02'] as $i=>$club){
  $opts=$i?($options['opponent']??[]):$options;
  $score=$i?80:$strength;
  $formation=$opts['formation']??'4-4-2';$details=kf_formation_details($formation);
  $ps=[];
  foreach(kf_formation_roles($formation) as $j=>$role){
   $id=($team==='academy'?'ac-':'').$club.'-'.$j;
   $skills=array_fill_keys(KF_TRAIN_SKILLS,$opts['skill']??$score);
   if($role!=='ВРТ')$skills['keeping']=10;
   $ps[]=compact('id','skills')+['position'=>$role,'positionDetail'=>$details[$j],'name'=>$id,
    'rating'=>$score,'number'=>$j+1,'age'=>18,'potential'=>99,'aggression'=>55];
   $w['fatigue'][$id]=$opts['tired']??0;
   if(isset($opts['chem']))foreach(array_slice($ps,0,-1) as $mate)
    $w['teamChemistry'][$club][$team][kf_chemistry_pair($mate['id'],$id)]=$opts['chem'];
  }
  $cfg=['formation'=>$formation,'lineup'=>array_column($ps,'id')]+($opts['tactics']??[])+['style'=>'balanced'];
  if($team==='academy'){
   $w['academies'][$club]['players']=$ps;$w['academies'][$club]['tactics']=$cfg;
  }else{
   kf_save_roster($w,$club,$ps,$team==='youth');$w[$team==='youth'?'youthTactics':'tactics'][$club]=$cfg;
  }
  foreach($opts['staff']??[] as $role=>$level){
   $w['staffDevelopment'][$club][$role]['total']=KF_STAFF_DEV_LEVELS[$level-1];
   if($role==='surgeon')$w['medicalStaff'][$club]=[KF_DOCTOR];
   elseif($role==='psychologist')$w['clubs'][$club]['psychologists']=['gold'=>true];
   elseif($role==='club-manager')$w['clubs'][$club]['clubManager']=['tier'=>'red','enabled'=>true];
   elseif($role==='academy-coach')$w['academies'][$club]['staff']['green']=true;
   else{
    // Cancel automatic skill growth only in the isolated level sweep.
    $v=($opts['coachSkill']??70)-2*($level-1);
    $w['clubs'][$club]['coaches'][substr($role,6)]=['tier'=>'red','enabled'=>true,
     'profile'=>['id'=>'fixture','skills'=>array_fill_keys(kf_xp_keys('coach'),$v)]];
   }
  }
 }
 return $w;
}
function balance_series(string $team,int $rating,array $params,int $n): array {
 $a='kf-5-01';$b='kf-5-02';$w=balance_world($team,$rating,$params);
 $wins=$draws=$losses=$gf=$ga=$shots=$against=$cards=$reds=$injuries=$load=$home=$away=$fouls=0;
 for($i=0;$i<$n;$i++){
  $host=$i%2===0;$side=$host?'home':'away';$other=$host?'away':'home';
  $w['seed']='balance-'.$i;
  $m=kf_sim($w,['id'=>'league-1','type'=>'league',$team=>true],[$side=>$a,$other=>$b]);
  $r=$m['report'];$win=$m['winner']===$a;
  $wins+=(int)$win;$losses+=(int)($m['winner']===$b);$draws+=(int)($m['winner']===null);
  $points=$win?3:(int)($m['winner']===null);
  if($host)$home+=$points;else $away+=$points;
  $gf+=$m[$host?'hg':'ag'];$ga+=$m[$host?'ag':'hg'];
  $shots+=$r['stats'][$side]['shots'];$against+=$r['stats'][$other]['shots'];
  foreach($r['cards'] as $c)if($c['club']===$a){$cards++;$reds+=(int)($c['color']==='red');if(empty($c['secondYellow']))$fouls++;}
  foreach($r['warnings'] as $c)if($c['club']===$a)$fouls++;
  foreach($r['injuries'] as $injury)if($injury['club']===$a)$injuries++;
  foreach($r['initial'][$a] as $pid)$load+=$r['loads'][$pid];
 }
 return compact('wins','draws','losses')+['ppg'=>($wins*3+$draws)/$n,'gf'=>$gf/$n,'ga'=>$ga/$n,'shots'=>$shots/$n,
  'against'=>$against/$n,'conversion'=>round($gf*100/max(1,$shots),2),'home'=>2*$home/$n,'away'=>2*$away/$n,
  'load'=>round($load/(11*$n),2)]+compact('injuries','fouls','cards','reds');
}
function balance_check(bool $ok,string $why): void {if(!$ok)throw new RuntimeException($why);}
$measure=in_array('--measure',$argv,true);
$attack=['style'=>'attack','press'=>'high','tempo'=>'fast'];
$cases=['equal'=>[80,[]],'90'=>[90,[]],'99'=>[99,[]],'tired'=>[99,['tired'=>90]],
 'press'=>[80,['tactics'=>$attack,'formation'=>'4-2-3-1']],
 'counter'=>[80,['tactics'=>['buildUp'=>'counter','width'=>'wide'],'opponent'=>['tactics'=>$attack]]],
 'profile80'=>[99,['skill'=>80]],'chem'=>[80,['chem'=>100]],
 'coach1'=>[80,['staff'=>['coach-main'=>1]]],'coach7'=>[80,['staff'=>['coach-main'=>7]]],
 'coach10'=>[80,['staff'=>['coach-main'=>10]]],'expert'=>[80,['staff'=>['coach-main'=>10],'coachSkill'=>100]],
 'doctor1'=>[80,['staff'=>['surgeon'=>1]]],'doctor8'=>[80,['staff'=>['surgeon'=>8]]],
 'psych1'=>[80,['staff'=>['psychologist'=>1]]],'psych6'=>[80,['staff'=>['psychologist'=>6]]],
 'manager1'=>[80,['staff'=>['club-manager'=>1]]],'manager10'=>[80,['staff'=>['club-manager'=>10]]]];
$intense=['chem'=>100,'tactics'=>$attack,'formation'=>'4-2-3-1','coachSkill'=>100,
 'staff'=>['coach-main'=>10,'surgeon'=>8,'psychologist'=>6],
 'opponent'=>['chem'=>100,'tired'=>10,'staff'=>['coach-main'=>4],'coachSkill'=>85]];
$cases['intense95']=[99,$intense+['tired'=>95]];
$cases['intense10']=[99,$intense+['tired'=>10]];
foreach(['main','youth','academy'] as $team){
 $set=$team==='main'?$cases:array_slice($cases,0,4,true);
 if($team!=='main'){
  $role=$team==='academy'?'academy-coach':'coach-youth';
  foreach([1,10] as $level)$set['coach'.$level]=[80,['staff'=>[$role=>$level]]];
 }
 $rows=[];
 foreach($set as $key=>[$rating,$params]){
  $n=1000;
  $row=balance_series($team,$rating,$params,$n);
  $rows[$key]=$row;
  echo $team.' '.$key.' '.json_encode($row,JSON_THROW_ON_ERROR)."\n";
 }
 if($measure)continue;
 $eq=$rows['equal'];$fav=$rows['99'];
 balance_check(abs($eq['wins']-$eq['losses'])<.08*$n&&$eq['home']>$eq['away'],'parity and home edge');
 balance_check($fav['wins']>=.75*$n&&$fav['wins']<=.85*$n&&$fav['losses']>.02*$n,'favourite and upsets');
 balance_check($fav['ppg']>$rows['90']['ppg']&&$rows['90']['ppg']>$eq['ppg']&&$fav['ppg']>$rows['tired']['ppg'],'strength and fatigue');
 balance_check($fav['shots']>$eq['shots']&&$fav['conversion']>$eq['conversion']&&$fav['ga']<$eq['ga'],'duels');
 foreach($rows as $record)balance_check($record['gf']+$record['ga']>1.8&&$record['gf']+$record['ga']<4.2,'goal range');
 balance_check($rows['coach10']['ppg']>$rows['coach1']['ppg'],'coach improvement '.$team);
 if($team!=='main')continue;
 balance_check($rows['intense10']['ppg']>$rows['intense95']['ppg'],'fitness under high press');
 balance_check($rows['manager1']===$eq&&$rows['manager10']===$eq,'manager has no direct match modifier');
 balance_check($rows['coach1']['ppg']<$rows['coach7']['ppg']&&$rows['coach7']['ppg']<$rows['coach10']['ppg']&&$rows['coach10']['ppg']<$rows['expert']['ppg'],'coach level and skills');
 balance_check($rows['doctor8']['injuries']<$rows['doctor1']['injuries']&&$rows['doctor8']['load']<$rows['doctor1']['load'],'doctor');
 balance_check($rows['psych6']['cards']<$rows['psych1']['cards']&&$rows['psych6']['fouls']<$rows['psych1']['fouls'],'psychologist');
 balance_check($rows['press']['load']>$eq['load']&&$rows['counter']['shots']!==$eq['shots']&&$rows['chem']['ppg']>$eq['ppg'],'tactics and chemistry');
}
