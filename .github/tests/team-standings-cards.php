<?php
define('KF_WORLD_TEST',true);require __DIR__.'/../../public/api/world.php';
function check($value,$message){if(!$value)throw new RuntimeException($message);}
$w=kf_init('academy-overview-fixture');kf_store_init($w);kf_enable_shared_career($w);
$id='kf-5-01';$rival='kf-5-02';kf_academy_init($w,$id);
$children=$w['academies'][$id]['players'];$graduate=$children[0];$graduate['id']='academy-graduate-only';$graduate['age']=15;$w['academies'][$id]['graduates'][]=$graduate;
$w['academyRounds']=[['type'=>'league','label'=>'Тур 1','matches'=>[['home'=>$id,'away'=>$rival,'hg'=>3,'ag'=>1]]],['type'=>'cup','label'=>'Кубок','matches'=>[['home'=>$id,'away'=>$rival,'hg'=>9,'ag'=>0]]]];
$w['youthRounds']=[[['home'=>$id,'away'=>$rival,'hg'=>0,'ag'=>2]]];
$before=serialize($w);$main=kf_club_overview($w,$id);$youth=kf_club_overview($w,$id,true);$academy=kf_club_overview($w,$id,false,true);
check(serialize($w)===$before,'read-only profile');
check($academy['rank']===1&&$academy['record']['p']===1&&$academy['record']['gf']===3&&$academy['record']['pts']===3,'academy league results exclude cup and other teams');
check($youth['record']['pts']===0&&$youth['record']['ga']===2&&$main['record']['p']===0,'each team has own championship record');
check($academy['players']===count($children)&&array_column($academy['roster'],'id')===array_column($children,'id'),'actual academy players only, excludes graduates');
foreach($academy['roster'] as $p)check($p['age']>=6&&$p['age']<=14,'academy age');
$copy=kf_academy_fixture($w,['home'=>$id,'away'=>$rival]);
check($academy['rating']===kf_lineup_rating($copy,$id),'academy starting lineup rating');
check($academy['attributes']===array_map(fn($v)=>(int)round($v),kf_team_attributes($copy,$id)),'academy match characteristics');
check(!array_intersect(array_column($main['roster'],'id'),array_column($academy['roster'],'id'))&&!array_intersect(array_column($youth['roster'],'id'),array_column($academy['roster'],'id')),'not senior or youth players');
check(!isset($w['academies'][$rival]),'rival academy fixture is intentionally not initialized');
$other=kf_club_overview($w,$rival,false,true);
check($other['record']['ga']===3&&$other['players']>0&&!isset($w['academies'][$rival]),'deterministic opponent profile on local copy only');
check($academy['automation']===null,'no adult AI metrics shown as academy coaching');
echo "PASS academy profiles: independently computed ratings, records and roster, no state writes\n";
