<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';
require_once __DIR__.'/../../public/api/db-bootstrap.php';
function staff_check($ok,string $why): void {if(!$ok)throw new RuntimeException($why);}
function staff_mature(array $w,string $id,string ...$roles): array {
 foreach($roles as $role)$w['staffDevelopment'][$id][$role]=['total'=>360];
 return $w;
}
function staff_profile(array $w,string $id,string $role): array {return kf_staff_dev_public($w,$id)[$role];}
function staff_candidate_key(string $player,string $suffix,int $limit,string $prefix): string {
 for($i=0;;$i++){
  $key=$prefix.$i;
  if(kf_rand($key.$suffix.$player,100)<$limit)return $key;
 }
}
$base=kf_init('club-staff-development');kf_store_init($base);kf_enable_shared_career($base);
$id='kf-5-01';$uid='87654';$rival='kf-5-02';kf_claim($base,$uid,$id,'president');$base['clubs'][$id]['president']=true;
$base['wallets'][$id]=100000;
$base['clubs'][$id]['clubManager']=['tier'=>'red','enabled'=>true];
foreach(['main'=>'gold','youth'=>'green','keeper'=>'green','reserve'=>'green'] as $team=>$tier)$base['clubs'][$id]['coaches'][$team]=['tier'=>$tier,'enabled'=>true];
$base['clubs'][$id]['psychologists']=['red'=>true];
$base['medicalStaff'][$id]=[KF_DOCTOR];
$base['scoutStaff'][$id]=['elite'=>2];
kf_academy_init($base,$id);$base['academies'][$id]['staff']=['green'=>true,'scout'=>true];

$labels=[
 'club-manager'=>['Переговоры','Покупка','Продажа','Контракты','Аналитика'],
 'scout'=>['Поиск','Скорость','Оценка','Потенциал','Связи'],
 'academy-scout'=>['Поиск талантов','Чутьё','Прогнозирование','Скорость отбора','Привлечение'],
 'surgeon'=>['Диагностика','Лечение','Реабилитация','Профилактика','Восстановление'],
 'psychologist'=>['Мотивация','Стрессоустойчивость','Уверенность','Сплочённость','Адаптация'],
 'coach-main'=>['Атака','Защита','Тактика','Физподготовка','Сыгранность'],
 'coach-youth'=>['Техника','Тактическое обучение','Физическое развитие','Раскрытие потенциала','Подготовка резерва'],
 'academy-coach'=>['Обучение','Координация','Развитие таланта','Игровое мышление','Воспитание'],
 'coach-reserve'=>['Ротация резерва','Техника упражнений'],
 'coach-keeper'=>['Реакция','Техника','Позиционирование','Игра на выходах','Распределение мяча']
];
$before=$base;$projection=kf_staff_dev_public($base,$id);$guest=kf_staff_dev_public($base,null);
staff_check(count($projection)===11&&$base===$before,'read-only projection of ten staff jobs and the president without migration');
staff_check(count($projection['scout']['members'])===2,'individual projections for both hired scouts');
foreach($labels as $role=>$names){
 $row=$projection[$role];
 staff_check($row['hired']&&$row['active']&&$row['level']===1&&$row['xp']===0&&$row['xpNext']===24,'neutral initial role '.$role);
 staff_check(array_column($row['attributes'],'label')===$names,'exact ordered attributes for '.$role);
 staff_check($row['preview']['attributes']===$row['attributes']&&$guest[$role]['attributes']===$row['attributes'],'match initial attributes in shop and guest previews for '.$role);
 staff_check(!array_filter(kf_staff_dev_bonuses($base,$id,$role)),'new hires have no unexplained gameplay bonus');
 staff_check(!$guest[$role]['hired']&&!isset($guest[$role]['members']),'guest receives preview, not private club information');
}
// Identity is read-only presentation data; never export a made-up human or vacancy.
$people=[];
foreach(array_keys($labels) as $role){
 $entry=$projection[$role];
 $ids=$role==='scout'?array_column($entry['members'],'identity'):[$entry['identity']];
 foreach($ids as $identity){
  staff_check(kf_scout_region($identity['country'])!==null&&count(explode(' ',$identity['name']))>=2,'canonical country and personal name: '.$role);
  $people[]=$identity;
 }
 staff_check(!isset($entry['preview']['identity'])&&!isset($guest[$role]['identity']),'no personal identity for vacancy/preview '.$role);
}
staff_check(count(array_unique(array_column($people,'country')))>1,'staff need not share one club nationality');
staff_check(!isset($projection['president']['identity'])&&!isset($projection['scout']['identity']),'human president and multi-scout group are not fictional individuals');
$variant=$base;$variant['season']+=5;$variant['staffDevelopment'][$id]['surgeon']['total']=147;$variant['clubs'][$id]['country']='PT';
staff_check(kf_staff_dev_public($variant,$id)['surgeon']['identity']===$projection['surgeon']['identity'],'identity survives season, XP, club country and repeat reads');
$variant['clubs'][$id]['coaches']['keeper']['profile']=['id'=>'saved-candidate','name'=>'Жан','surname'=>'Дюран','country'=>'FR'];
staff_check(staff_profile($variant,$id,'coach-keeper')['identity']===['name'=>'Жан Дюран','country'=>'FR'],'saved name and country take priority');
$variant['clubs'][$id]['coaches']['keeper']['profile']['country']='OTHER';
$partial=staff_profile($variant,$id,'coach-keeper')['identity'];
staff_check($partial['name']==='Жан Дюран'&&kf_scout_region($partial['country'])!==null,'preserve existing name when only country missing');
$variant['clubs'][$id]['coaches']['keeper']['profile']=['id'=>'saved-candidate','country'=>'JP'];
$seed=implode('|',['staff-person-v1',$variant['seed'],$id,'coach-keeper','','saved-candidate']).'|name';
staff_check(staff_profile($variant,$id,'coach-keeper')['identity']===['name'=>kf_scout_name('JP','Asia',$seed),'country'=>'JP'],'use personal country-specific name for a known country');
$variant['scoutStaff'][$id]=['basic'=>1,'elite'=>2];$reordered=staff_profile($variant,$id,'scout')['members'];
$original=array_column($projection['scout']['members'],'identity');
staff_check(count($reordered)===3&&array_slice(array_column($reordered,'identity'),-2)===$original&&$original[0]!==$original[1],'individual scouts keep distinct identities when roster ordinals change');
$variant['scoutStaff'][$id]=['elite'=>1];$only=staff_profile($variant,$id,'scout');
staff_check($only['identity']===$only['members'][0]['identity'],'directory and individual identify the same single scout');
$variant['employees'][$id]['coach']=['uid'=>'12345','role'=>'coach'];
staff_check(!isset(kf_staff_dev_public($variant,$id)['coach-main']['identity']),'human appointment does not inherit NPC identity');
$saved=$base;
foreach(array_keys($labels) as $role)if($role!=='scout')$saved['staffDevelopment'][$id][$role]=['total'=>147,'day'=>10,'daily'=>7,'recent'=>['old-work']];
$book=kf_staff_scout_book($saved,$id,'elite');$first=array_key_first($book['members']);
$book['members'][$first]=['total'=>147,'day'=>10,'daily'=>7,'recent'=>['old-expedition']];$saved['staffScoutDevelopment'][$id]['elite']=$book;
$before=$saved;$grown=kf_staff_dev_public($saved,$id);
staff_check($saved===$before,'updated skill list does not rewrite existing experience');
foreach($labels as $role=>$names){
 $row=$grown[$role];
 staff_check($row['level']===5&&$row['xp']===27&&$row['xpNext']===40,'existing progression is preserved for '.$role);
 staff_check(array_column($row['attributes'],'label')===$names&&$row['preview']===$projection[$role]['preview'],'veterans and previews show the same ordered names at distinct levels for '.$role);
 foreach($row['attributes'] as $i=>$rating){
  $start=$projection[$role]['attributes'][$i];
  staff_check($rating['key']===$start['key']&&$rating['max']===100&&$rating['value']>$start['value']&&$rating['value']<=100,'every attribute grows at promotion for '.$role);
 }
}
staff_check($grown['scout']['members'][0]['attributes']===$grown['scout']['attributes']&&$grown['scout']['members'][1]['attributes']===$projection['scout']['attributes'],'each scout has the same five labels and personal values');
$carry=[
 'club-manager'=>['negotiation'=>'negotiation','analytics'=>'selection'],
 'scout'=>['network'=>'network','potential'=>'assessment'],
 'academy-scout'=>['intuition'=>'observation','talent-search'=>'talent'],
 'surgeon'=>['diagnosis'=>'diagnosis','rehabilitation'=>'rehabilitation'],
 'psychologist'=>['motivation'=>'motivation','stress-resilience'=>'calm'],
 'coach-main'=>['fitness'=>'preparation','tactics'=>'analysis'],
 'coach-youth'=>['technique'=>'mentoring','tactical-training'=>'cohesion'],
 'academy-coach'=>['training'=>'lessons','talent-development'=>'development'],
 'coach-keeper'=>['reaction'=>'reaction','technique'=>'technique']
];
foreach($carry as $role=>$aliases)foreach($aliases as $key=>$previous){
 [,$initial,$increase]=KF_STAFF_DEVELOPMENT[$role]['attributes'][$previous];
 foreach(KF_STAFF_DEV_LEVELS as $n=>$xp){
  $values=array_column(kf_staff_dev_stats($role,$xp)['attributes'],'value','key');
  staff_check($values[$key]===min(100,$initial+$n*$increase),'preserved value at every level for '.$role.' '.$key);
 }
}
foreach(KF_STAFF_DEV_LEVELS as $n=>$xp)
 staff_check(kf_staff_dev_mods('coach-keeper',$xp)===['extraGainChance'=>min(60,8*$n)],'keeper bonus is unchanged at level '.($n+1));

$w=$base;
$p=&$w['managers'][$uid];kf_xp_init($p);
$p['xp']=330;$p['specialties']['president']['xp']=197;$p['specialties']['manager']['xp']=90;
$p['skillAttributes']['president']=['infrastructure'=>12,'finance'=>25,'strategy'=>31,'leadership'=>44,'commercial'=>16,'reputation'=>38];
$p['skillAttributes']['manager']['reputation']=82;
$p['login']='private-president-fixture';unset($p);
$before=$w;
$store=kf_public($w,$uid)['store'];$president=$store['staffDevelopment']['president'];
$presidentLabels=['finance'=>'Финансы','infrastructure'=>'Инфраструктура','commercial'=>'Коммерция','leadership'=>'Управление','reputation'=>'Репутация'];
staff_check($store['president']&&$president['hired']&&$president['human']&&!$president['active']&&
 $president['level']===2&&$president['xp']===97&&$president['xpNext']===100&&$president['maxLevel']===null,'public game state shows the president and their actual specialty XP');
staff_check(array_column($president['attributes'],'label','key')===$presidentLabels&&
 array_column($president['attributes'],'value','key')===['finance'=>25,'infrastructure'=>12,'commercial'=>16,'leadership'=>44,'reputation'=>38]&&
 $president['effects']===[]&&!isset($president['preview'])&&!isset($president['members'])&&
 !isset($president['uid'])&&!isset($president['login']),'exact ordered president ratings, no fictitious hire, private account data or new benefits');
staff_check($before===$w&&$w['managers'][$uid]['skillAttributes']['president']['strategy']===31,'read-only public state retains the older strategy rating and investment');
$vacant=kf_store_public($w,null)['staffDevelopment']['president'];
staff_check(!$vacant['hired']&&!$vacant['human']&&!$vacant['active']&&$vacant['xp']===0&&$vacant['attributes']===[],'guest cannot see the club president or their XP');

$team=$w;kf_manager_ensure($team,'team-coach');$team['employees'][$id]['coach']=['uid'=>'team-coach','role'=>'coach','salaryKC'=>75,'target'=>8];
$teamStore=kf_store_public($team,'team-coach');
$colleague=$teamStore['staffDevelopment']['president'];staff_check($president['profile']['self']&&!$colleague['profile']['self'],'viewer self is scoped to the current account');$colleague['profile']['self']=true;
staff_check(isset($president['profile']['editToken'])&&!isset($colleague['profile']['editToken']),'own identity can be edited; colleague cannot edit president');
$readPresident=$president;unset($readPresident['profile']['editToken'],$readPresident['profile']['editMember']);
staff_check(!$teamStore['president']&&$colleague===$readPresident,'own-club staff may see skills without gaining presidential privileges');
$other=$w;kf_claim($other,'other-club',$rival,'manager');
staff_check(kf_store_public($other,'other-club')['staffDevelopment']['president']===$vacant,'a viewer in another club cannot see this president');
$pending=$w;unset($pending['clubs'][$id]['president']);
staff_check(staff_profile($pending,$id,'president')===$vacant,'a legacy career label alone cannot occupy the president position');
foreach(['retired','bankrupt','bankOwned'] as $inactive){
 $closed=$w;$closed['clubs'][$id][$inactive]=true;
 staff_check(staff_profile($closed,$id,'president')===$vacant,'inactive club has no active presidential profile: '.$inactive);
}

$funds=kf_balance($w,$id);$contract=$w['managers'][$uid]['contract'];
staff_check(kf_president_income($w,$id,1000)===1020&&!kf_staff_dev_work($w,$id,'president','no-duplicate-npc-xp',10),
 'old president income is stable and NPC activity cannot award presidential XP');
$p=&$w['managers'][$uid];$spent=kf_xp_spent($p);$available=kf_xp_available($p);
kf_specialty_award($p,'president',7);
kf_xp_spend($p,['role'=>'president','skill'=>'leadership','amount'=>3,'expected'=>44]);
staff_check(kf_xp_spent($p)===$spent+3&&kf_xp_available($p)===$available+4&&$p['skillAttributes']['president']['strategy']===31,
 'existing XP accounting and purchase path keep the older strategy investment');
unset($p);
$promoted=kf_store_public($w,$uid)['staffDevelopment']['president'];
staff_check($promoted['level']===3&&$promoted['xp']===4&&array_column($promoted['attributes'],'value','key')['leadership']===47&&
 kf_president_income($w,$id,1000)===1040&&$w['managers'][$uid]['contract']===$contract&&kf_balance($w,$id)===$funds,
 'career award and spending update the displayed skill and old level bonus without touching club funds or contracts');
echo "PASS five keeper ratings and unchanged training bonus, real president skills, career XP and privacy\n";

$w=$base;for($i=0;$i<30;$i++){
 $w['calendar']['day']=3+$i;
 $work=kf_staff_dev_work($w,$id,'psychologist','test:'.$i,16);
 staff_check(!kf_staff_dev_work($w,$id,'psychologist','test:'.$i,16),'one work event never pays twice');
 staff_check(!kf_staff_dev_work($w,$id,'psychologist','same-day-extra:'.$i,8),'daily budget prevents grind');
 if($i===1){$row=staff_profile($w,$id,'psychologist');staff_check($row['level']===2&&$row['xp']===8&&$row['attributes'][0]['value']>$projection['psychologist']['attributes'][0]['value'],'promotion raises role characteristics');}
}
$row=staff_profile($w,$id,'psychologist');
staff_check($row['level']===10&&$row['xpNext']===null&&$row['xp']===0&&count($w['staffDevelopment'][$id]['psychologist']['recent'])<=32,'maximum level and bounded history');
$small=[];staff_check(kf_staff_dev_credit($small,10,'first',1),'accept first low-value award');
for($i=0;$i<12;$i++)staff_check(kf_staff_dev_credit($small,10,'following:'.$i,1),'low-value work remains eligible');
staff_check(!kf_staff_dev_credit($small,10,'first',1)&&!kf_staff_dev_credit($small,11,'first',1),'oldest low-value work cannot replay today or tomorrow');
$serialized=json_decode(kf_world_payload($w),true,512,JSON_THROW_ON_ERROR);
staff_check($serialized['staffDevelopment']===$w['staffDevelopment'],'persists in the existing world JSON row');
$w['clubs'][$id]['coaches']['keeper']['enabled']=false;
staff_check(!kf_staff_dev_work($w,$id,'coach-keeper','disabled',8)&&!array_filter(kf_staff_dev_bonuses($w,$id,'coach-keeper')),'disabled employees neither gain XP nor apply an effect');
$w['employees'][$id]['coach']=['uid'=>'coach-fixture'];
$w['managers']['coach-fixture']=['skillAttributes'=>['coach'=>['tactics'=>59],'manager'=>['budget'=>91],'president'=>[]],'specialties'=>['coach'=>['xp'=>147]]];
$public=staff_profile($w,$id,'coach-main');
staff_check($public['human']&&$public['level']===2&&$public['xp']===47&&$public['attributes'][0]['value']===59&&
 array_column($public['attributes'],'key')===kf_xp_keys('coach')&&array_column($public['preview']['attributes'],'label')===$labels['coach-main'],
 'human specialist retains career skills and XP, NPC candidate shows the five new skills');
staff_check(!kf_staff_dev_work($w,$id,'coach-main','human',10),'no extra NPC growth for human roles');

$w=$base;unset($w['clubs'][$id]['coaches']['main']);staff_check(!staff_profile($w,$id,'coach-main')['hired']&&!kf_staff_dev_work($w,$id,'coach-main','vacancy',8),'vacant position has only preview');
$w=staff_mature($base,$id,'coach-keeper');kf_staff_dismiss($w,$id,$uid,['confirm'=>true,'kind'=>'coach','slot'=>'keeper']);
kf_deliver($w,$id,'coach-keeper-standard');
staff_check(staff_profile($w,$id,'coach-keeper')['xp']===0&&staff_profile($w,$id,'coach-keeper')['level']===1,'new hire never inherits an old assignment');
$w=staff_mature($base,$id,'club-manager','coach-keeper');kf_release_manager($w,$uid,false);kf_claim($w,'new-owner',$id,'president');
staff_check(!isset($w['staffDevelopment'][$id]['club-manager'])&&staff_profile($w,$id,'coach-keeper')['level']===10,'club reuse retains only progress of personnel the club still employs');
$w=$base;$free='kf-5-03';$w['staffDevelopment'][$free]['surgeon']=['total'=>200];
kf_found_shared($w,'founder-fixture',['club'=>$free,'name'=>'Новый Проверочный','city'=>'Тест','color'=>'#315943']);
staff_check(!isset($w['staffDevelopment'][$free]),'new club receives no prior slot XP');
kf_release_manager($w,'founder-fixture',true);
staff_check(($w['staffDevelopment'][$free]['surgeon']['total']??null)===200,'prior club backup restores its own associated personnel data');

$w=staff_mature($base,$id,'club-manager');$managerBudget=kf_balance($w,$id);$existing=['ready'=>'do-not-change','price'=>455,'due'=>12];
$w['pendingContracts'][$id]['already-started']=$existing;
for($n=0;;$n++){if(kf_rand($w['seed'].'|manager|fixture-'.$n,100)<45){$ref='fixture-'.$n;break;}}
staff_check(kf_staff_dev_negotiation_days($base,$id,$ref,2)===2&&kf_staff_dev_negotiation_days($w,$id,$ref,2)===1&&kf_staff_dev_negotiation_days($w,$id,$ref,1)===1,'negotiation can accelerate new deals, never below one day');
staff_check($w['pendingContracts'][$id]['already-started']===$existing&&kf_balance($w,$id)===$managerBudget,'no rewrite of existing commitments');
unset($w['pendingContracts'][$id]['already-started']);
kf_manager_assignment($w,$id,$uid,['task'=>'recruit','position'=>'ПЗ','minimum'=>25,'budget'=>10000]);$proposal=end($w['staffRequests'][$id]);
staff_check(str_contains($proposal['reason'],'Другие варианты:')&&kf_balance($w,$id)===$managerBudget,'experienced manager gives genuine alternatives within budget');
$w=$base;kf_manager_assignment($w,$id,$uid,['task'=>'finance']);kf_manager_assignment($w,$id,$uid,['task'=>'finance']);
staff_check(staff_profile($w,$id,'club-manager')['xp']===4,'real work on a finance report counts once per day');
echo "PASS staff development schema, promotion, limits, reload, actual manager work and retained contracts\n";

foreach([[false,'coach-main'],[true,'coach-youth']] as [$youth,$role]){
 $w=$base;$better=staff_mature($base,$id,$role);$team=$youth?'youth':'main';$match='staff-growth-'.$team;
 kf_calendar_training($w,$id,$youth,$match);kf_calendar_training($better,$id,$youth,$match);
 kf_staff_prepare($w,$id,$youth,$rival,$match.'-prep');kf_staff_prepare($better,$id,$youth,$rival,$match.'-prep');
 $baseRow=staff_profile($w,$id,$role);
 staff_check($baseRow['xp']===6,'working coach earns XP during successful preparation '.$role);
 $after=$w;kf_staff_prepare($w,$id,$youth,$rival,$match.'-prep');staff_check($w===$after,'repeated match preparation awards no extra XP '.$role);
 if($youth){
  staff_check(max($better['teamChemistry'][$id][$team])===max($w['teamChemistry'][$id][$team])+2,'U19 coach adds real chemistry to the completed session');
 }else{
  $ids=array_column(kf_roster($w,$id),'id');
  $fatigue=static fn(array $world):int=>array_sum(array_map(static fn(string $pid):int=>kf_fatigue($world,$pid),$ids));
  staff_check($fatigue($better)<$fatigue($w),'head coach reduces actual training load without changing cost');
 }
}
$w=$base;$w['clubs'][$id]['coaches']['main']['tier']='silver';
$defaultStyle=kf_power($w,$id)-kf_power($w,$rival)>=0?'defense':'attack';
$w['tactics'][$id]['style']=$defaultStyle;$better=staff_mature($w,$id,'coach-main');
kf_staff_prepare($w,$id,false,$rival,'legacy-analysis-prep');kf_staff_prepare($better,$id,false,$rival,'legacy-analysis-prep');
staff_check($w['tacticProposals'][$id]['main']['cfg']['style']===$defaultStyle&&$better['tacticProposals'][$id]['main']['cfg']['style']!==$defaultStyle&&
 $better['tactics'][$id]['style']===$defaultStyle,'veteran unlocks real opponent analysis in proposals, without overriding the president');
$w=$base;kf_calendar_training($w,$id,true,'youth-saved-session');kf_use_youth_reserve($w);$saved=$w;kf_use_youth_reserve($w);
staff_check(staff_profile($w,$id,'coach-youth')['xp']===6&&$w===$saved,'U19 reserve free session applies one successful work event');
$w=$base;$better=staff_mature($base,$id,'coach-keeper');
$keepers=array_values(array_filter(kf_roster($w,$id),static fn(array $p):bool=>$p['position']==='ВРТ'&&$p['skills']['keeping']+3<$p['potential']));
usort($keepers,static fn(array $a,array $b):int=>$a['skills']['keeping']<=>$b['skills']['keeping']);
staff_check((bool)$keepers,'keeper training fixture has a trainable keeper');$keeper=$keepers[0];
$key=staff_candidate_key($keeper['id'],'|keeper|',60,'session-');
$w['inventory'][$id]['training']['player-keeping']=1;$better['inventory'][$id]['training']['player-keeping']=1;
kf_keeper_prepare($w,$id,false,$key);kf_keeper_prepare($better,$id,false,$key);
$skill=static fn(array $world):int=>array_column(kf_roster($world,$id),null,'id')[$keeper['id']]['skills']['keeping'];
staff_check($skill($better)===$skill($w)+1&&staff_profile($w,$id,'coach-keeper')['xp']===6,'experienced keeper coach gives +1 skill on an actual lesson');
staff_check(kf_training_inventory($w,$id)===kf_training_inventory($better,$id)&&kf_balance($w,$id)===kf_balance($better,$id),'no extra inventory or KC spent on progression');
$repeat=$w;kf_keeper_prepare($w,$id,false,$key);staff_check($w===$repeat,'keeper cannot train/earn twice from one work event');

$fixture=$base;$squad=kf_roster($base,$id);
$p=$squad[4];$p['potential']=95;$p['skills']=array_fill_keys(KF_TRAIN_SKILLS,50);
foreach([1,2,3] as $n){$q=$p;$q['id']='staff-reserve-'.$n;$q['name']='Резерв '.$n;$q['number']=40+$n;$squad[]=$q;}
kf_save_roster($fixture,$id,$squad);$fixture['reserveSelection'][$id]=['staff-reserve-1','staff-reserve-2','staff-reserve-3'];
$w=$fixture;$better=staff_mature($fixture,$id,'coach-reserve');
kf_reserve_prepare($w,$id,'reserve-staff-prep');kf_reserve_prepare($better,$id,'reserve-staff-prep');
staff_check($w['clubs'][$id]['coaches']['reserve']['report']['sessions']===1&&$better['clubs'][$id]['coaches']['reserve']['report']['sessions']===2&&staff_profile($w,$id,'coach-reserve')['xp']===6,'reserve coach trains an additional available player');
$w=$base;$ps=kf_roster($w,$id);$pid=$ps[0]['id'];$ps[0]['aggression']=80;kf_save_roster($w,$id,$ps);$better=staff_mature($w,$id,'psychologist');
kf_psychology_prepare($w,$id,false,'match');kf_psychology_prepare($better,$id,false,'match');
staff_check(kf_aggression(array_column(kf_roster($w,$id),null,'id')[$pid])===79&&kf_aggression(array_column(kf_roster($better,$id),null,'id')[$pid])===77,'experienced psychologist lowers real match aggression');
staff_check(staff_profile($w,$id,'psychologist')['xp']===6,'psychology work earns XP when a player actually calms down');
echo "PASS coach work, role boosts, no extra spends and actual psychology effect\n";

$w=$base;$a=&$w['academies'][$id];$next=kf_clock($w)+1;$w['calendar']['day']=$next;
$pace=kf_academy_pace($a['staff']);$a['growth']=$pace['growth']-1;$a['search']=$pace['search']-1;
for($n=0;;$n++){
 $probe=kf_academy_child($w,$id,$n+1,'ЗАЩ',30,true);
 if($probe['potential']<=96){$a['serial']=$n;break;}
}
unset($a);$better=staff_mature($w,$id,'academy-coach','academy-scout');
kf_academy_day($w);kf_academy_day($better);
$basicChild=end($w['academies'][$id]['players']);$highChild=end($better['academies'][$id]['players']);
staff_check($highChild['id']===$basicChild['id']&&$highChild['potential']===$basicChild['potential']+3,'scout finds a more promising new academy prospect without altering age or search interval');
staff_check(staff_profile($w,$id,'academy-coach')['xp']===8&&staff_profile($w,$id,'academy-scout')['xp']===8,'each academy specialist earns separate XP from real work');
$sum=static fn(array $world):int=>array_sum(array_map(static fn(array $p):int=>array_sum($p['skills']),$world['academies'][$id]['players']));
staff_check($sum($better)>$sum($w),'academy coach improves actual skills of existing pupils');
$repeat=$w;kf_academy_day($w);staff_check($w===$repeat,'one academy cycle may not be applied twice');
$w['academies'][$id]['staff']['gold']=true;
staff_check(staff_profile($w,$id,'academy-coach')['legacyCount']===2&&isset($w['academies'][$id]['staffExperience']['green']),'existing academy tiers and experience preserved');

$w=$base;$scout=kf_scout_tiers($w)['elite'];$fee=kf_scout_fare($scout,'Europe','RU');
$v=['tier'=>'elite','country'=>'RU','ratingBand'=>'all','role'=>'','price'=>$fee];
kf_scout_send($w,$uid,$id,$v,1000);kf_scout_send($w,$uid,$id,$v,1001);
$missions=array_values($w['scoutMissions'][$uid]);$members=staff_profile($w,$id,'scout')['members'];
staff_check(count($missions)===2&&$missions[0]['recruitScout']['key']!==$missions[1]['recruitScout']['key']&&array_column($members,'xp')===[8,8],'two instant reports credit their individual scouts once');
staff_check(kf_balance($w,$id)===kf_balance($base,$id)-2*$fee,'no changes to original fees');
$before=$w;kf_scout_tick($w,1001);staff_check($w===$before,'read and repeat scout tick cannot grant more experience');
$one=$missions[0];$one['recruitScout']['bonus']=['findChance'=>0,'potential'=>2];$old=$one;unset($old['recruitScout']);$oldPlayers=kf_scout_generate($w,$old);$newPlayers=kf_scout_generate($w,$one);
staff_check($newPlayers[0]['player']['rating']===$oldPlayers[0]['player']['rating']&&$newPlayers[0]['price']===$oldPlayers[0]['price']&&$newPlayers[0]['player']['potential']===min(99,$oldPlayers[0]['player']['potential']+2),'departure snapshot improves potential without changing price or filters');
staff_check(!isset(kf_scout_public($w,$uid)['missions'][0]['recruitScout']),'internal scout assignment keys not leaked');
$serial=$w['staffScoutDevelopment'][$id]['elite']['next'];
kf_staff_dismiss($w,$id,$uid,['confirm'=>true,'kind'=>'scout','slot'=>'elite']);
$existingCounts=staff_profile($w,$id,'scout')['members'];
kf_scout_hire_new($w,$id,['tier'=>'elite','price'=>$scout['hire'],'quantity'=>1]);
staff_check(count($existingCounts)===1&&$existingCounts[0]['xp']===8&&$w['staffScoutDevelopment'][$id]['elite']['next']>$serial&&array_column(staff_profile($w,$id,'scout')['members'],'xp')===[8,0],'new scout does not inherit XP from a dismissed worker');
echo "PASS academy work, candidate effects, contracted scouting quotes and separate scout development\n";

$w=$base;$p=kf_roster($base,$id)[0];$pid=$p['id'];$day=kf_clock($w);$test=staff_candidate_key($pid,'|doctor|',45,'injury-');
$better=staff_mature($base,$id,'surgeon');$oldInjury=$w;
kf_record_injury($w,$id,$p,'light','training',$test);
kf_record_injury($better,$id,$p,'light','training',$test);
staff_check($better['injuries'][$id][$pid]['until']===$w['injuries'][$id][$pid]['until']-1&&staff_profile($w,$id,'surgeon')['xp']===8,'new injury recovers sooner with a qualified doctor');
$oldInjury=staff_mature($oldInjury,$id,'surgeon');kf_record_injury($oldInjury,$id,$p,'light','match',$test,0);
staff_check($oldInjury['injuries'][$id][$pid]['until']===$w['injuries'][$id][$pid]['until'],'pre-existing kickoff without a snapshot keeps base recovery');
$event=['id'=>'doctor-snapshot','type'=>'league'];$m=['home'=>$id,'away'=>$rival,'humans'=>[],'styles'=>[]];
$live=kf_fixture_start($better,$event,$m,false);
staff_check($live['live']['doctorRecovery'][$id]===45,'new fixture captures the currently earned doctor modifier');
$full=staff_mature($base,$id,'surgeon');$full['medicalStaff'][$id]=array_keys(KF_MEDICS);
kf_record_injury($full,$id,$p,'serious','training','legacy-full');
staff_check(kf_injured($full,$id,$pid)&&kf_doctor_public($full,$id)['recovery']===[1,3],'new treatment is never instantaneous');
$prior=$w['injuries'][$id][$pid]['until'];$w=staff_mature($w,$id,'surgeon');
staff_check($w['injuries'][$id][$pid]['until']===$prior&&kf_balance($w,$id)===kf_balance($base,$id),'doctor progression does not rewrite current injury balances or dates');
echo "PASS doctor treatment changes only new events and respects kickoff/legacy care\n";
