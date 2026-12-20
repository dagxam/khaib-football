<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
require_once __DIR__.'/../../public/api/db-bootstrap.php';

function academy_action_check(bool $ok,string $why): void {if(!$ok)throw new RuntimeException($why);}
function academy_action_fixture(): array {
 $w=kf_init('academy-manual-promotion');kf_store_init($w);kf_enable_shared_career($w);$w['calendar']=kf_calendar_state($w);
 $club='kf-5-01';$uid='academy-fixture';$other='kf-5-02';
 kf_claim($w,$uid,$club,'president');$w['clubs'][$club]['president']=true;
 $w['academyNations'][$uid]='RU';kf_academy_init($w,$club);
 $a=&$w['academies'][$club];
 $ready=array_shift($a['players']);$ready['age']=15;$ready['name']='Ильяс Выпускник';
 $second=array_shift($a['players']);$second['age']=16;$second['name']='Алан Выпускник';
 $a['players'][0]['age']=12;$a['players'][0]['name']='Адам Воспитанник';$kid=$a['players'][0];
 $a['graduates']=[$ready,$second];
 $a['tactics']=['lineup'=>array_slice(array_column($a['players'],'id'),0,11),'formation'=>'4-3-3','style'=>'attack','press'=>'high','tempo'=>'fast'];
 return [$w,$club,$uid,$other,$kid,$ready];
}
function academy_action_input(string $club,array $p,string $op,array $fields=[]): array {
 return ['op'=>$op,'club'=>$club,'player'=>$p['id']]+$fields;
}
function academy_action_reject(array $w,string $club,string $uid,array $input,string $reason): void {
 $before=$w;
 try{kf_academy_action($w,$club,$uid,$input);}catch(DomainException $e){
  academy_action_check(str_contains($e->getMessage(),$reason),'Unexpected rejection: '.$e->getMessage().' expected '.$reason);
  academy_action_check($w===$before,'rejected action must leave the entire world unchanged');
  return;
 }
 throw new RuntimeException('Request was accepted; expected '.$reason);
}

[$base,$club,$uid,$other,$kid,$ready]=academy_action_fixture();
$training=academy_action_input($club,$kid,'train-player',['skill'=>'passing']);
$position=academy_action_input($club,$kid,'position',['position'=>'НАП','positionDetail'=>'ЦН']);
$before=$base;$world=kf_public($base,$uid);$a=$world['academy'];$p=$a['players'][0];$grad=$a['graduates'][0];
academy_action_check($base===$before&&kf_public($base,null)['academy']===null,'card options are read-only and available to the club, not guests');
academy_action_check($p['id']===$kid['id']&&$p['training']['allowed']&&in_array('passing',$p['training']['skills'],true)&&
 !in_array('keeping',$p['training']['skills'],true)&&$p['positionChange']['allowed']&&in_array('ЦН',$p['positionChange']['positions']['НАП'],true),'the real state advertises legal skill and role choices');
academy_action_check($grad['promotion']['allowed']&&!$grad['training']['allowed']&&!$grad['positionChange']['allowed'],'a graduate is awaiting U19 rather than a member of the active academy team');

$w=$base;$main=kf_roster($w,$club);$youth=kf_youth_roster($w,$club);
$w['academies'][$club]['staff']['green']=true;
$money=kf_balance($w,$club);$inv=kf_training_inventory($w,$club);$tactics=$w['academies'][$club]['tactics'];$otherKids=array_slice($w['academies'][$club]['players'],1);
academy_action_check(kf_academy_action($w,$club,$uid,$training),'one individual lesson is performed on the real action path');
$p=kf_public($w,$uid)['academy']['players'][0];$skills=$kid['skills'];$skills['passing']++;
academy_action_check($p['skills']===$skills&&$p['rating']===kf_roster_rating($p)&&$p['id']===$kid['id']&&$p['age']===$kid['age']&&
 $p['potential']===$kid['potential']&&$p['position']===$kid['position'],'only the selected skill and derived rating increase; no identity reset');
academy_action_check($w['academies'][$club]['tactics']===$tactics&&array_slice($w['academies'][$club]['players'],1)===$otherKids&&
 kf_roster($w,$club)===$main&&kf_youth_roster($w,$club)===$youth&&kf_balance($w,$club)===$money&&kf_training_inventory($w,$club)===$inv,'no team reset, unintended training or spending');
academy_action_check(kf_staff_dev_xp($w,$club,'academy-coach')===6&&!$p['training']['allowed'],'normal Academy coach experience is earned once and the daily lesson is closed');
academy_action_reject($w,$club,$uid,$training,'уже проведено');
academy_action_reject($w,$club,$uid,['op'=>'train','club'=>$club],'уже проведено');
academy_action_reject($w,$club,$uid,academy_action_input($club,$otherKids[0],'train-player',['skill'=>'passing']),'уже проведено');
$w['calendar']['day']++;
academy_action_check(kf_academy_action($w,$club,$uid,$training),'another lesson is available on the next game day');

$whole=$base;academy_action_check(kf_academy_action($whole,$club,$uid,['op'=>'train','club'=>$club]),'the preexisting academy training still works');
academy_action_reject($whole,$club,$uid,$training,'уже проведено');
academy_action_reject($base,$club,$uid,array_replace($training,['skill'=>'keeping']),'навык недоступен');
$cap=$base;$cap['academies'][$club]['players'][0]['skills']['passing']=$kid['potential'];
academy_action_reject($cap,$club,$uid,$training,'навык недоступен');
foreach($cap['academies'][$club]['players'][0]['skills'] as &$v)$v=$kid['potential'];unset($v);
$limit=kf_academy_public($cap,$club,$uid)['players'][0]['training'];
academy_action_check(!$limit['allowed']&&$limit['skills']===[],'all eligible skills at the cap disable the control');
academy_action_reject($cap,$club,$uid,$training,$limit['reason']);
$w=$base;
$w['academies'][$club]['staff']['green']=true;$w['staffDevelopment'][$club]['academy-coach']=['total'=>360];
$w['academies'][$club]['players'][0]['skills']['passing']=25;
for($d=1;kf_rand($kid['id'].'|academy-method|'.$d,100)>=40;$d++){}
$w['calendar']['day']=$w['academies'][$club]['day']=$d;
academy_action_check(kf_academy_action($w,$club,$uid,$training)&&$w['academies'][$club]['players'][0]['skills']['passing']===27,'the established academy coach bonus can add the same extra point');
echo "PASS real individual training, daily shared limit, capped improvement, no charge and unchanged identity\n";

$w=$base;academy_action_check(kf_academy_action($w,$club,$uid,$position),'valid group and detail can be changed');
$expected=$kid;$expected['position']='НАП';$expected['positionDetail']='ЦН';$expected['rating']=kf_roster_rating($expected);
academy_action_check($w['academies'][$club]['players'][0]===$expected&&$w['academies'][$club]['tactics']===$base['academies'][$club]['tactics']&&
 ($w['tactics']??[])===($base['tactics']??[])&&($w['youthTactics']??[])===($base['youthTactics']??[]),'position keeps skills and identity; saved formations and lineups are preserved');
$done=$w;academy_action_check(!kf_academy_action($w,$club,$uid,$position)&&$w===$done,'repeated position selection is a no-op');
$published=kf_public($w,$uid)['academy']['players'][0];
academy_action_check($published['position']==='НАП'&&$published['positionDetail']==='ЦН'&&$published['skills']===$kid['skills'],'updated position is returned for the same Academy athlete');
academy_action_reject($base,$club,$uid,array_replace($position,['positionDetail'=>'ВРТ']),'корректное амплуа');
$w=$base;$detail=$a['players'][0]['positionChange']['positions'][$kid['position']][0];
academy_action_check(kf_academy_action($w,$club,$uid,array_replace($position,['position'=>$kid['position'],'positionDetail'=>$detail]))&&
 $w['academies'][$club]['players'][0]['rating']===$kid['rating'],'a detailed role in the same group never resets OVR');
$w=$base;$groupCount=0;
$w['academies'][$club]['players']=array_values(array_filter($w['academies'][$club]['players'],function($q)use($kid,&$groupCount){
 return $q['position']!==$kid['position']||++$groupCount<=3;
}));
$onlySameGroup=kf_academy_public($w,$club,$uid)['players'][0]['positionChange'];
academy_action_check($onlySameGroup['allowed']&&array_keys($onlySameGroup['positions'])===[$kid['position']],'the minimum restricts changing groups but not exact positions in the same group');
academy_action_reject($w,$club,$uid,$position,'остаться достаточно игроков');
academy_action_check(kf_academy_action($w,$club,$uid,array_replace($position,['position'=>$kid['position'],'positionDetail'=>$detail])),'in-group position remains valid at the minimum');
$keeper=array_values(array_filter($base['academies'][$club]['players'],fn($q)=>$q['position']==='ВРТ'))[0];
$keepers=array_column(kf_academy_public($base,$club,$uid)['players'],null,'id');
academy_action_check($keepers[$keeper['id']]['training']['allowed']&&in_array('keeping',$keepers[$keeper['id']]['training']['skills'],true)&&
 !$keepers[$keeper['id']]['positionChange']['allowed'],'the last goalkeeper may develop goalkeeping but must stay in the role');
academy_action_reject($base,$club,$uid,array_replace($position,['player'=>$keeper['id']]),'остаться достаточно игроков');
echo "PASS canonical position options, role minimums, kept tactics/skills and no repeat mutation\n";

$rivals=$base;kf_claim($rivals,'academy-outsider',$other,'manager');kf_academy_init($rivals,$other);
foreach([$training,$position] as $input){
 academy_action_reject($rivals,$club,'academy-outsider',$input,'своего клуба');
 academy_action_reject($rivals,$club,$uid,array_replace($input,['player'=>$rivals['academies'][$other]['players'][0]['id']]),'больше не числится');
 academy_action_reject($base,$club,$uid,array_replace($input,['player'=>$ready['id']]),'ожидает перевода');
 $live=$base;$live['academyEvent']=['complete'=>false,'matches'=>[['home'=>$club,'away'=>$other,'hg'=>null,'live'=>[]]]];
 $state=kf_academy_public($live,$club,$uid)['players'][0];
 $status=$state[$input['op']==='position'?'positionChange':'training'];
 academy_action_check(!$status['allowed'],'the live Academy match disables both controls');
 academy_action_reject($live,$club,$uid,$input,$status['reason']);
 $live['academyEvent']['matches'][0]['hg']=0;
 academy_action_check(kf_academy_action($live,$club,$uid,$input),'finished Academy match no longer blocks the operation');
 $inactive=$base;$inactive['clubs'][$club]['bankrupt']=true;
 academy_action_reject($inactive,$club,$uid,$input,'действующего клуба');
 $coach=$base;$coach['employees'][$club]['coach']=['uid'=>'employed-coach','role'=>'coach'];
 academy_action_check(kf_tactics_locked($coach,$club,true)&&kf_academy_action($coach,$club,'employed-coach',$input),'responsible Academy coach need not take control of U19');
}
$after=$base;$after['academies'][$club]['players'][0]['age']=14;$after['season']++;
kf_academy_season($after);
academy_action_check(in_array($kid['id'],array_column(kf_youth_roster($after,$club),'id'),true),'automatic Academy graduation still promotes the aging player');
academy_action_reject($after,$club,$uid,$training,'больше не числится');
academy_action_reject($after,$club,$uid,$position,'больше не числится');
foreach(['sale','loan'] as $mode){
 academy_action_check(kf_outgoing_offers($base,$club,$kid['id'],$mode,10)===[]&&kf_outgoing_offers($base,$club,$ready['id'],$mode,10)===[],'market offers are still unavailable from the academy');
 academy_action_reject($base,$club,$uid,academy_action_input($club,$ready,$mode),'Неизвестная операция');
}
$w=$base;$bank=kf_balance($w,$club);$market=$w['transferHistory']??[];$listings=$w['outgoingListings']??[];
academy_action_check(kf_academy_action($w,$club,$uid,academy_action_input($club,$ready,'promote',['confirm'=>true]))&&
 kf_outgoing_youth($w,$club,$ready['id'])&&kf_outgoing_available($w,$club,$ready['id'])['id']===$ready['id'],'only a confirmed move makes the same graduate available to the normal U19 market');
academy_action_check(kf_balance($w,$club)===$bank&&($w['transferHistory']??[])===$market&&($w['outgoingListings']??[])===$listings&&
 !isset($w['playerLoans'][$ready['id']]),'moving a graduate does not create any sale, loan, listing or payment');
echo "PASS club permissions, live fixtures and automatic promotion block stale controls, market only after normal U19 entry\n";
