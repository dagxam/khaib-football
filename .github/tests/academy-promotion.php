<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
require_once __DIR__.'/../../public/api/db-bootstrap.php';

function academy_check(bool $ok,string $why): void {if(!$ok)throw new RuntimeException($why);}
function academy_test_world(): array {
 $w=kf_init('academy-manual-promotion');kf_store_init($w);kf_enable_shared_career($w);
 $club='kf-5-01';$uid='academy-fixture';$other='kf-5-02';
 kf_claim($w,$uid,$club,'president');$w['clubs'][$club]['president']=true;
 $w['academyNations'][$uid]='RU';kf_academy_init($w,$club);
 $a=&$w['academies'][$club];
 $ready=array_shift($a['players']);$ready['age']=15;$ready['name']='Ильяс Выпускник';
 $second=array_shift($a['players']);$second['age']=16;$second['name']='Алан Выпускник';
 $a['players'][0]['age']=12;$a['players'][0]['name']='Адам Воспитанник';$kid=$a['players'][0];
 $a['graduates']=[$ready,$second];
 $w['youthTactics'][$club]=['lineup'=>array_slice(array_column(kf_youth_roster($w,$club),'id'),0,11),'formation'=>'4-3-3','style'=>'attack','press'=>'high','tempo'=>'fast'];
 return [$w,$club,$uid,$other,$ready,$second,$kid];
}
function academy_fill_youth(array &$w,string $club,int $target): void {
 $ps=kf_youth_roster($w,$club);
 for($i=count($ps)+1;$i<=$target;$i++){
  $p=$ps[0];$p['id']='academy-test-roster-'.$i;$p['number']=$i;$ps[]=$p;
 }
 kf_save_roster($w,$club,$ps,true);
}
function academy_test_input(string $club,array $p): array {return ['op'=>'promote','club'=>$club,'player'=>$p['id'],'confirm'=>true];}
function academy_expect_rejection(array $w,string $club,string $uid,array $input,string $reason): void {
 $before=$w;
 try{kf_academy_action($w,$club,$uid,$input);}catch(DomainException $e){
  academy_check(str_contains($e->getMessage(),$reason),'Unexpected rejection: '.$e->getMessage().' expected '.$reason);
  academy_check($w===$before,'rejected action must leave the entire world unchanged');
  return;
 }
 throw new RuntimeException('Request was accepted; expected '.$reason);
}
function academy_public_card(array $a,string $id): ?array {
 foreach(['players','graduates'] as $group)foreach($a[$group] as $p)if($p['id']===$id)return $p;
 return null;
}

[$base,$club,$uid,$other,$ready,$second,$kid]=academy_test_world();
$move=academy_test_input($club,$ready);$before=$base;
$world=kf_public($base,$uid);$a=$world['academy'];
$can=academy_public_card($a,$ready['id'])['promotion'];
$underage=academy_public_card($a,$kid['id'])['promotion'];
academy_check($can===['allowed'=>true,'reason'=>null]&&!$underage['allowed']&&str_contains($underage['reason'],'с 15 лет'),'world state advertises actual legal academy promotion');
academy_check($base===$before&&kf_public($base,null)['academy']===null,'availability is read-only and the academy is not public to guests');

$w=$base;$youth=kf_youth_roster($w,$club);$main=kf_roster($w,$club);$tactics=$w['youthTactics'][$club];
$cash=kf_balance($w,$club);$beforeTeam=$w['academies'][$club]['players'];$oldHistory=$w['transferHistory']??[];
academy_check(kf_academy_action($w,$club,$uid,$move),'the existing confirmed academy action performs a promotion');
$roster=kf_youth_roster($w,$club);$promoted=end($roster);$number=$promoted['number'];unset($promoted['number']);$expected=$ready;unset($expected['number']);
academy_check($promoted===$expected&&!in_array($number,array_column($youth,'number'),true),'same player, age, rating, potential, role and trained skills, with an available U19 jersey');
academy_check(kf_roster($w,$club)===$main&&array_slice($roster,0,count($youth))===$youth&&$w['youthTactics'][$club]===$tactics,'no reset of the existing lineups, tactics or players');
academy_check($w['academies'][$club]['players']===$beforeTeam&&$w['academies'][$club]['graduates']===[$second]&&
 kf_balance($w,$club)===$cash&&($w['transferHistory']??[])===$oldHistory,'selected graduate alone leaves the academy with no charge or market entry');
$reply=kf_public($w,$uid);
academy_check(academy_public_card($reply['academy'],$ready['id'])===null&&in_array($ready['id'],array_column($reply['development']['youth'],'id'),true),'next game state displays the same ID in U19, not the academy');
$serial=json_decode(kf_world_payload($w),true,512,JSON_THROW_ON_ERROR);
academy_check($serial['academies'][$club]['graduates']===[$second]&&in_array($ready['id'],array_column($serial['youthOverrides'][$club],'id'),true),'the normal persisted world contains the completed move');
$done=$w;academy_check(!kf_academy_action($w,$club,$uid,$move)&&$w===$done,'repeat succeeds unchanged, not duplicate');

$auto=$base;kf_academy_promote($auto,$club);$done=$auto;
academy_check(in_array($ready['id'],array_column(kf_youth_roster($auto,$club),'id'),true)&&
 !kf_academy_action($auto,$club,$uid,$move)&&$auto===$done,'tick promotes first; stale confirmed request now reports the existing success with no write');
echo "PASS confirmed promotion, saved identity, isolated squads and idempotent retry after automatic promotion\n";

academy_expect_rejection($base,$club,$uid,academy_test_input($club,$kid),$underage['reason']);
$young=$base;$young['academies'][$club]['graduates'][0]['age']=14;
academy_expect_rejection($young,$club,$uid,$move,'с 15 лет');
$old=$base;$old['academies'][$club]['graduates'][0]['age']=21;
academy_expect_rejection($old,$club,$uid,$move,'старше 20 лет');
$old['academies'][$club]['graduates'][0]['age']=20;
academy_check(kf_academy_action($old,$club,$uid,$move),'the existing maximum U19 age is accepted');
$active=$base;$active['academies'][$club]['players'][]=array_shift($active['academies'][$club]['graduates']);
academy_check(kf_academy_action($active,$club,$uid,$move),'a legacy eligible player still listed as active can also move');
academy_expect_rejection($base,$club,$uid,array_replace($move,['confirm'=>false]),'Подтверди перевод');
academy_expect_rejection($base,$club,$uid,array_replace($move,['player'=>[$ready['id']]]),'Выбери футболиста');
academy_expect_rejection($base,$club,$uid,array_replace($move,['club'=>$other]),'своего клуба');
$duplicate=$base;$duplicate['academies'][$club]['players'][]=$ready;
academy_expect_rejection($duplicate,$club,$uid,$move,'Состав изменился');
$duplicate=$base;$ps=kf_youth_roster($duplicate,$club);$ps[]=$ready;kf_save_roster($duplicate,$club,$ps,true);
academy_expect_rejection($duplicate,$club,$uid,$move,'Состав изменился');

$rivals=$base;kf_claim($rivals,'academy-outsider',$other,'manager');kf_academy_init($rivals,$other);
academy_expect_rejection($rivals,$club,'academy-outsider',$move,'своего клуба');
academy_expect_rejection($rivals,$club,$uid,academy_test_input($club,$rivals['academies'][$other]['players'][0]),'больше не числится');
foreach(['bankrupt','retired','bankOwned'] as $closed){
 $inactive=$base;$inactive['clubs'][$club][$closed]=true;
 academy_expect_rejection($inactive,$club,$uid,$move,'действующего клуба');
}
$employee=$base;$employee['employees'][$club]['coach']=['uid'=>'academy-employed','role'=>'coach'];
$policy=academy_public_card(kf_academy_public($employee,$club,'academy-employed'),$ready['id'])['promotion'];
academy_check(!$policy['allowed']&&str_contains($policy['reason'],'составом U19'),'club’s youth authority applies even if coach already runs the academy');
academy_expect_rejection($employee,$club,'academy-employed',$move,$policy['reason']);
$employee['sportPolicies'][$club]['youth']=['owner'=>$uid,'locked'=>false,'revision'=>1];
academy_check(kf_academy_action($employee,$club,'academy-employed',$move),'assigned coach with U19 authority can promote');
echo "PASS age floor and ceiling, explicit confirmation, duplicate checks, own club and role permissions\n";

$w=$base;academy_fill_youth($w,$club,30);
$state=academy_public_card(kf_academy_public($w,$club,$uid),$ready['id'])['promotion'];
academy_check(!$state['allowed']&&str_contains($state['reason'],'нет места'),'full U19 is shown as unavailable');
academy_expect_rejection($w,$club,$uid,$move,$state['reason']);
$w=$base;academy_fill_youth($w,$club,29);
$w['playerLoans']['academy-reservation-test']=['from'=>$club,'youth'=>true];
academy_expect_rejection($w,$club,$uid,$move,'вернутся из аренды');
unset($w['playerLoans']['academy-reservation-test']);
academy_check(kf_academy_action($w,$club,$uid,$move)&&count(kf_youth_roster($w,$club))===30,'last unreserved place can be used');
academy_expect_rejection($w,$club,$uid,academy_test_input($club,$second),'нет места');
$race=$base;academy_fill_youth($race,$club,29);kf_academy_promote($race,$club);
academy_expect_rejection($race,$club,$uid,academy_test_input($club,$second),'нет места');
foreach(['academyEvent'=>'матча академии','youthEvent'=>'матча U19'] as $event=>$reason){
 $live=$base;$live[$event]=['complete'=>false,'matches'=>[['home'=>$club,'away'=>$other,'hg'=>null,'live'=>[]]]];
 $status=academy_public_card(kf_academy_public($live,$club,$uid),$ready['id'])['promotion'];
 academy_check(!$status['allowed']&&str_contains($status['reason'],$reason),'card and server agree on live match restrictions');
 academy_expect_rejection($live,$club,$uid,$move,$status['reason']);
 $live[$event]['matches'][0]['hg']=1;
 academy_check(kf_academy_action($live,$club,$uid,$move),'already finished fixture no longer blocks promotion');
}
echo "PASS capacity and loan reservations, last-slot race, protected ongoing academy and U19 matches\n";
