<?php
declare(strict_types=1);
/*
 * Club employee development. Work advances the current assignment only; player career
 * XP, contract prices and the parameters of already started activities are separate.
 * Old worlds need no migration: any occupied position without a work record starts at 1.
 */
const KF_STAFF_DEV_LEVELS=[0,24,52,84,120,160,204,252,304,360];
const KF_STAFF_DEV_DAILY=16;
const KF_STAFF_DEVELOPMENT=[
 'club-manager'=>['work'=>'Выполняет поручения и оформляет новые трансферные переговоры.', 'attributes'=>['negotiation'=>['Переговоры',55,3],'selection'=>['Подбор игроков',52,2]]],
 'coach-main'=>['work'=>'Готовит основной состав и проводит командные занятия.', 'attributes'=>['preparation'=>['Подготовка',54,3],'analysis'=>['Анализ соперника',51,2]]],
 'coach-reserve'=>['work'=>'Тренирует доступных игроков резерва перед матчем.', 'attributes'=>['rotation'=>['Ротация резерва',52,3],'technique'=>['Техника упражнений',48,2]]],
 'coach-keeper'=>['work'=>'Проводит оплаченные вратарские занятия без дополнительных расходов.', 'attributes'=>['reaction'=>['Работа над реакцией',54,3],'technique'=>['Вратарская техника',53,2]]],
 'coach-youth'=>['work'=>'Готовит состав U19 и проводит занятия для молодёжи.', 'attributes'=>['mentoring'=>['Наставничество',53,3],'cohesion'=>['Игра в команде',50,2]]],
 'academy-coach'=>['work'=>'Проводит циклы занятий для воспитанников академии.', 'attributes'=>['lessons'=>['Методика занятий',51,3],'development'=>['Развитие детей',53,2]]],
 'psychologist'=>['work'=>'Помогает игрокам основы и U19 снизить агрессию перед матчем.', 'attributes'=>['calm'=>['Самообладание',53,3],'motivation'=>['Мотивация',51,2]]],
 'scout'=>['work'=>'Получает опыт после завершения своего вылета, даже если на этот раз никого не нашёл.', 'attributes'=>['network'=>['Связи',51,3],'assessment'=>['Оценка потенциала',54,2]]],
 'academy-scout'=>['work'=>'Находит новых воспитанников для академии.', 'attributes'=>['observation'=>['Наблюдательность',52,3],'talent'=>['Распознавание таланта',55,2]]],
 'surgeon'=>['work'=>'Лечит новые травмы. Опыт не меняет срок уже начатого лечения.', 'attributes'=>['diagnosis'=>['Диагностика',54,3],'rehabilitation'=>['Реабилитация',53,2],'treatment'=>['Лечение',55,2]]]
];
// A reference to an existing skill reuses its starting value and growth.
const KF_STAFF_DEV_CARD_ATTRIBUTES=[
 'club-manager'=>[
  'negotiation'=>['Переговоры','negotiation'],
  'purchase'=>['Покупка',53,2],
  'sale'=>['Продажа',50,2],
  'contracts'=>['Контракты',52,3],
  'analytics'=>['Аналитика','selection']
 ],
 'scout'=>[
  'search'=>['Поиск',53,3],
  'speed'=>['Скорость',50,3],
  'assessment'=>['Оценка',52,2],
  'potential'=>['Потенциал','assessment'],
  'network'=>['Связи','network']
 ],
 'academy-scout'=>[
  'talent-search'=>['Поиск талантов','talent'],
  'intuition'=>['Чутьё','observation'],
  'forecasting'=>['Прогнозирование',53,2],
  'selection-speed'=>['Скорость отбора',50,3],
  'recruitment'=>['Привлечение',51,2]
 ],
 'surgeon'=>[
  'diagnosis'=>['Диагностика','diagnosis'],
  'treatment'=>['Лечение','treatment'],
  'rehabilitation'=>['Реабилитация','rehabilitation'],
  'prevention'=>['Профилактика',50,2],
  'recovery'=>['Восстановление',52,3]
 ],
 'psychologist'=>[
  'motivation'=>['Мотивация','motivation'],
  'stress-resilience'=>['Стрессоустойчивость','calm'],
  'confidence'=>['Уверенность',50,3],
  'cohesion'=>['Сплочённость',52,2],
  'adaptation'=>['Адаптация',48,2]
 ],
 'coach-main'=>[
  'attack'=>['Атака',53,3],
  'defence'=>['Защита',52,2],
  'tactics'=>['Тактика','analysis'],
  'fitness'=>['Физподготовка','preparation'],
  'cohesion'=>['Сыгранность',50,2]
 ],
 'coach-youth'=>[
  'technique'=>['Техника','mentoring'],
  'tactical-training'=>['Тактическое обучение','cohesion'],
  'physical-development'=>['Физическое развитие',51,2],
  'unlocking-potential'=>['Раскрытие потенциала',54,2],
  'reserve-preparation'=>['Подготовка резерва',52,3]
 ],
 'academy-coach'=>[
  'training'=>['Обучение','lessons'],
  'coordination'=>['Координация',50,2],
  'talent-development'=>['Развитие таланта','development'],
  'game-intelligence'=>['Игровое мышление',52,3],
  'upbringing'=>['Воспитание',54,2]
 ],
 'coach-keeper'=>[
  'reaction'=>['Реакция','reaction'],
  'technique'=>['Техника','technique'],
  'positioning'=>['Позиционирование',52,2],
  'claiming'=>['Игра на выходах',50,3],
  'distribution'=>['Распределение мяча',51,2]
 ]
];
// The president is a career position, not a hireable specialist.
// Keep the original XP-spend keys. The legacy strategy rating stays saved and
// counted in spent XP, but is not part of this five-attribute projection.
const KF_STAFF_DEV_PRESIDENT_LABELS=[
 'finance'=>'Финансы',
 'infrastructure'=>'Инфраструктура',
 'commercial'=>'Коммерция',
 'leadership'=>'Управление',
 'reputation'=>'Репутация'
];
function kf_staff_dev_slot(array $w,string $id,string $role): array {
 $c=$w['clubs'][$id]??[];$staff=$w['academies'][$id]['staff']??[];$owned=($c['owner']??null)!==null&&!empty($w['clubs'][$id])&&empty($c['retired'])&&empty($c['bankrupt'])&&empty($c['bankOwned']);
 if(!$owned)return ['hired'=>false,'active'=>false,'human'=>false,'legacyCount'=>0];
 if($role==='president'){
  $human=kf_is_president($w,$id);
  return ['hired'=>$human,'active'=>false,'human'=>$human,'legacyCount'=>0];
 }
 $human=match($role){
  'club-manager'=>isset($w['employees'][$id]['manager'])||kf_profession($w,$id)==='manager',
  'coach-main'=>isset($w['employees'][$id]['coach'])||kf_profession($w,$id)==='coach',
  default=>false
 };
 $record=$role==='club-manager'?($c['clubManager']??[]):(str_starts_with($role,'coach-')?($c['coaches'][substr($role,6)]??[]):null);
 $count=match($role){
  'psychologist'=>count(array_filter(array_intersect_key($c['psychologists']??[],['red'=>true,'gold'=>true]))),
  'academy-coach'=>count(array_filter(array_intersect_key($staff,['red'=>true,'green'=>true,'gold'=>true]))),
  'academy-scout'=>(int)!empty($staff['scout']),
  'scout'=>kf_scout_capacity($w,$id),
  'surgeon'=>count(array_intersect(array_keys(KF_MEDICS),$w['medicalStaff'][$id]??[])),
  default=>(int)!empty($record)
 };
 return ['hired'=>$human||$count>0,'active'=>!$human&&$count>0&&($record===null||!empty($record['enabled'])),'human'=>$human,'legacyCount'=>$role==='scout'?0:$count];
}
function kf_staff_dev_level(int $xp): int {
 $level=1;
 foreach(KF_STAFF_DEV_LEVELS as $i=>$required){if($xp<$required)break;$level=$i+1;}
 return $level;
}
function kf_staff_dev_stats(string $role,int $total): array {
 $spec=KF_STAFF_DEVELOPMENT[$role];$total=max(0,min(max(KF_STAFF_DEV_LEVELS),$total));$level=kf_staff_dev_level($total);
 $floor=KF_STAFF_DEV_LEVELS[$level-1];$attributes=[];
 foreach(KF_STAFF_DEV_CARD_ATTRIBUTES[$role]??$spec['attributes'] as $key=>$rating){
  [$label,$base]=$rating;
  if(is_string($base)){[,$base,$gain]=$spec['attributes'][$base];}else $gain=$rating[2];
  $attributes[]=['key'=>$key,'label'=>$label,'value'=>min(100,$base+($level-1)*$gain),'max'=>100];
 }
 return ['level'=>$level,'maxLevel'=>count(KF_STAFF_DEV_LEVELS),'xp'=>$total-$floor,'xpNext'=>isset(KF_STAFF_DEV_LEVELS[$level])?KF_STAFF_DEV_LEVELS[$level]-$floor:null,
  'attributes'=>$attributes,'effects'=>kf_staff_dev_effects($role,$total),'work'=>$spec['work']];
}
function kf_staff_dev_gains(string $role,int $xp): array {
 $steps=kf_staff_dev_level($xp)-1;$gains=[];
 foreach(KF_STAFF_DEVELOPMENT[$role]['attributes'] as $key=>[$label,$base,$gain])$gains[$key]=min(100-$base,$steps*$gain);
 return $gains;
}
function kf_staff_dev_mods(string $role,int $xp): array {
 $g=kf_staff_dev_gains($role,$xp);
 return match($role){
  'club-manager'=>['contractChance'=>min(45,2*$g['negotiation']),'alternatives'=>min(2,intdiv($g['selection'],8))],
  'coach-main'=>['fatigue'=>min(2,intdiv($g['preparation'],9)),'analysis'=>min(12,$g['analysis'])],
  'coach-reserve'=>['extraPlayer'=>min(1,intdiv($g['rotation'],12)),'extraGainChance'=>min(30,2*$g['technique'])],
  'coach-keeper'=>['extraGainChance'=>min(60,2*$g['reaction']+$g['technique'])],
  'coach-youth'=>['gainChance'=>min(15,$g['mentoring']),'chemistry'=>min(2,intdiv($g['cohesion'],6))],
  'academy-coach'=>['extraGainChance'=>min(40,$g['lessons']+$g['development'])],
  'psychologist'=>['aggression'=>min(2,intdiv($g['calm']+$g['motivation'],15))],
  'scout'=>['findChance'=>min(12,intdiv($g['network'],2)),'potential'=>min(2,intdiv($g['assessment'],7))],
  'academy-scout'=>['potential'=>min(3,intdiv($g['observation']+$g['talent'],12))],
  'surgeon'=>['recoveryChance'=>min(45,$g['diagnosis']+intdiv($g['rehabilitation']+$g['treatment'],2))],
 };
}
function kf_staff_dev_effects(string $role,int $xp): array {
 $b=kf_staff_dev_mods($role,$xp);$pct=static fn(int $n):string=>$n?'+' . $n . ' п. п.':'Без надбавки';
 $gain=static fn(int $n):string=>$n?'+' . $n:'Без надбавки';
 $t=match($role){
  'club-manager'=>[['Шанс ускорить новые переговоры на день',$pct($b['contractChance'])],['Доп. варианты в поручении по подбору',$gain($b['alternatives'])]],
  'coach-main'=>[['Меньше усталости после командной тренировки',$b['fatigue']?'−'.$b['fatigue'].' ед. нагрузки':'Обычная нагрузка'],['Анализ соперника при выборе тактики',$gain($b['analysis'])]],
  'coach-reserve'=>[['Доп. игрок на тренировке резерва',$gain($b['extraPlayer'])],['Шанс дополнительно поднять навык на 1',$pct($b['extraGainChance'])]],
  'coach-keeper'=>[['Шанс дополнительно поднять вратарский навык на 1',$pct($b['extraGainChance'])]],
  'coach-youth'=>[['Шанс роста навыка на занятии U19',$pct($b['gainChance'])],['Сыгранность на занятии U19',$gain($b['chemistry'])]],
  'academy-coach'=>[['Шанс доп. роста навыка у воспитанника',$pct($b['extraGainChance'])]],
  'psychologist'=>[['Дополнительное снижение агрессии',$b['aggression']?'−'.$b['aggression']:'Обычное снижение']],
  'scout'=>[['Шанс получить полный отчёт',$pct($b['findChance'])],['Потенциал найденного игрока',$gain($b['potential'])]],
  'academy-scout'=>[['Потенциал найденного воспитанника',$gain($b['potential'])]],
  'surgeon'=>[['Шанс сократить восстановление после новой травмы на день',$pct($b['recoveryChance'])]],
 };
 return array_map(static fn(array $x):array=>['label'=>$x[0],'text'=>$x[1]],$t);
}
function kf_staff_dev_xp(array $w,string $id,string $role): int {
 return kf_staff_dev_slot($w,$id,$role)['active']?(int)($w['staffDevelopment'][$id][$role]['total']??0):0;
}
function kf_staff_dev_bonuses(array $w,string $id,string $role): array {
 return kf_staff_dev_mods($role,kf_staff_dev_xp($w,$id,$role));
}
// Use the very same hire and developed skills in the profile and in decisions.
function kf_hire_skills(array $w,string $id,string $role,array $saved,string $tier,int $total): array {
 $manager=$role==='club-manager';
 $catalog=$manager?kf_staff_catalog():kf_coach_catalog('main');
 $base=$catalog[$tier]['level']??1;
 $skills=kf_staff_characteristics($manager?'manager':'coach',$base,
  $saved['id']??($w['seed'].'|'.$id.'|'.$role),$saved['skills']??[]);
 $steps=kf_staff_dev_level($total)-1;
 foreach($skills as &$value)$value=min(100,(int)$value+2*$steps);
 return $skills;
}
function kf_delegated_manager(array $w,string $id): array {
 if(!kf_staff_dev_slot($w,$id,'club-manager')['active'])return [];
 $hire=$w['clubs'][$id]['clubManager'];$xp=kf_staff_dev_xp($w,$id,'club-manager');
 return kf_hire_skills($w,$id,'club-manager',$hire['profile']??[],$hire['tier']??'red',$xp);
}
function kf_staff_dev_negotiation_days(array $w,string $id,string $ref,int $days): int {
 $chance=kf_staff_dev_bonuses($w,$id,'club-manager')['contractChance'];
 $skills=kf_delegated_manager($w,$id);
 if($skills){
  $quality=.7*$skills['negotiation']+.3*$skills['transfers'];
  $chance=min(45,$chance+(int)round(max(0,$quality-55)*.32));
 }
 return $days>1&&kf_rand($w['seed'].'|manager|'.$ref,100)<$chance?$days-1:$days;
}
function kf_staff_dev_reset(array &$w,string $id,string $role): void {
 if(isset($w['staffDevelopment'][$id][$role]))unset($w['staffDevelopment'][$id][$role]);
 unset($w['staffIdentity'][$id][$role]);
 $w['staffIdentityEpoch'][$id][$role]=1+(int)($w['staffIdentityEpoch'][$id][$role]??0);
}
function kf_staff_dev_credit(array &$record,int $day,string $event,int $xp): bool {
 // At most 16 nonzero awards can fit in a day. Keep enough hashes for all
 // awards from today and yesterday even when many one-point events occur.
 $last=(int)($record['day']??-1);$total=(int)($record['total']??0);
 $event=substr(hash('sha256',$event),0,16);
 if($day<$last||$xp<=0||$total>=max(KF_STAFF_DEV_LEVELS)||in_array($event,$record['recent']??[],true))return false;
 $taken=$day===$last?(int)($record['daily']??0):0;
 $earned=min($xp,KF_STAFF_DEV_DAILY-$taken,max(KF_STAFF_DEV_LEVELS)-$total);
 if($earned<=0)return false;
 $recent=$record['recent']??[];$recent[]=$event;
 $record=['total'=>$total+$earned,'day'=>$day,'daily'=>$taken+$earned,'recent'=>array_slice($recent,-32)];
 return true;
}
function kf_staff_dev_work(array &$w,string $id,string $role,string $event,int $xp): bool {
 if($role==='scout'||!kf_staff_dev_slot($w,$id,$role)['active'])return false;
 $r=$w['staffDevelopment'][$id][$role]??[];
 if(!kf_staff_dev_credit($r,kf_clock($w),$event,$xp))return false;
 $w['staffDevelopment'][$id][$role]=$r;return true;
}
function kf_staff_scout_book(array $w,string $club,string $tier): array {
 $count=kf_scout_count($w,$club,$tier);
 $book=$w['staffScoutDevelopment'][$club][$tier]??['next'=>0,'members'=>[]];
 if(count($book['members'])>$count)$book['members']=array_slice($book['members'],0,$count,true);
 while(count($book['members'])<$count){$key=++$book['next'];$book['members'][$key]=[];}
 return $book;
}
function kf_staff_scout_sync(array &$w,string $club,string $tier): void {
 $w['staffScoutDevelopment'][$club][$tier]=kf_staff_scout_book($w,$club,$tier);
 foreach($w['staffIdentity'][$club]['scout']??[] as $member=>$edit)
  if(str_starts_with($member,$tier.':')&&!isset($w['staffScoutDevelopment'][$club][$tier]['members'][(int)substr($member,strlen($tier)+1)]))unset($w['staffIdentity'][$club]['scout'][$member]);
}
function kf_staff_scout_depart(array &$w,string $club,array $missions,?string $onlyTier=null): ?array {
 if(!kf_staff_dev_slot($w,$club,'scout')['active'])return null;
 $day=kf_clock($w);$occupied=[];$unassigned=0;
 foreach($missions as $m){
  if($m['club']!==$club||$m['status']==='cancelled'||($m['status']!=='active'&&($m['startDay']??null)!==$day))continue;
  if(isset($m['recruitScout']))$occupied[$m['recruitScout']['tier']][$m['recruitScout']['key']]=true;
  elseif($onlyTier===null||$m['tier']===$onlyTier)$unassigned++;
 }
 $choices=[];foreach(array_keys(kf_scout_tiers($w)) as $tier){
  if($onlyTier!==null&&$tier!==$onlyTier)continue;
  if(!kf_scout_count($w,$club,$tier))continue;
  kf_staff_scout_sync($w,$club,$tier);
  foreach($w['staffScoutDevelopment'][$club][$tier]['members'] as $key=>$r)if(empty($occupied[$tier][$key]))$choices[]=['tier'=>$tier,'key'=>$key,'xp'=>(int)($r['total']??0)];
 }
 if(count($choices)<=$unassigned)return null;
 usort($choices,static fn(array $a,array $b):int=>$b['xp']<=>$a['xp']?:($a['tier']<=>$b['tier'])?:($a['key']<=>$b['key']));
 if($unassigned)$choices=array_slice($choices,0,-$unassigned);
 $pick=$choices[0];
 return ['tier'=>$pick['tier'],'key'=>$pick['key'],'bonus'=>kf_staff_dev_mods('scout',$pick['xp'])];
}
function kf_staff_scout_report(array &$w,array $mission): void {
 if(!isset($mission['recruitScout']))return; // Expeds underway before the update retain their original terms.
 $m=$mission['recruitScout'];$club=$mission['club'];$tier=$m['tier'];$key=$m['key'];
 if(!kf_staff_dev_slot($w,$club,'scout')['active']||!isset($w['staffScoutDevelopment'][$club][$tier]['members'][$key]))return;
 $r=$w['staffScoutDevelopment'][$club][$tier]['members'][$key];
 if(kf_staff_dev_credit($r,kf_clock($w),'mission:'.$mission['id'],8))$w['staffScoutDevelopment'][$club][$tier]['members'][$key]=$r;
}
function kf_staff_dev_human_public(array $w,string $id,string $role,?array $canonical=null): array {
 $specialty=match($role){'president'=>'president','club-manager'=>'manager',default=>'coach'};
 $president=$specialty==='president';
 // The legacy flat fields also come from the same person and XP snapshot.
 // Preserve their former order/labels for older clients.
 $canonical??=kf_staff_read_model($w,$id,$role,[]);
 $values=array_column($canonical['attributes'],'value','key');$attributes=[];
 $labels=$president?KF_STAFF_DEV_PRESIDENT_LABELS:['negotiation'=>'Переговоры','transfers'=>'Трансферы','budget'=>'Бюджет','scouting'=>'Селекция','personnel'=>'Работа с персоналом','reputation'=>'Репутация',
  'tactics'=>'Тактика','preparation'=>'Подготовка','motivation'=>'Мотивация','youth'=>'Работа с молодёжью','discipline'=>'Дисциплина','analysis'=>'Анализ соперника'];
 $keys=$president?array_keys($labels):kf_xp_keys($specialty);
 foreach($keys as $key)$attributes[]=['key'=>$key,'label'=>$labels[$key],'value'=>$values[$key]??0,'max'=>100];
 return ['level'=>$canonical['level'],'maxLevel'=>$canonical['maxLevel'],'xp'=>$canonical['xp'],'xpNext'=>$canonical['xpNext'],'attributes'=>$attributes,'effects'=>[],
  'work'=>$president?'Навыки повышаются за карьерный опыт в профиле президента.':'Развивается в своей карьерной специализации. Это характеристики живого сотрудника.'];
}
// Read-only identity for an occupied simulated appointment. Freeze the v1 country
// pool/order and seed format: old saves, XP gains, season changes and reloads must
// continue to yield the same person. All names come from the game's country pools.
function kf_staff_npc_identity(array $w,string $club,string $role,array $profile=[],string $member=''): array {
 static $countries=['RU','GE','AZ','AM','KZ','TR','DE','FR','ES','IT','PT','GB','NL','BE','SE','NO','FI','PL','CZ','HR','RS','GR','BR','AR','UY','CO','MX','US','NG','SN','MA','JP','KR','AU'];
 $seed=implode('|',['staff-person-v1',$w['seed'],$club,$role,$member,$profile['id']??'']);
 $country=is_string($profile['country']??null)?strtoupper(trim($profile['country'])):'';
 if(kf_scout_region($country)===null)$country=$countries[kf_rand($seed.'|country',count($countries))];
 $name=trim(implode(' ',array_filter([$profile['name']??'',$profile['surname']??''],static fn($v)=>is_string($v)&&trim($v)!=='')));
 if($name==='')$name=kf_scout_name($country,kf_scout_region($country),$seed.'|name');
 return ['name'=>$name,'country'=>$country];
}
// One allowlisted read model for staff details and leadership. Never persist these derived fields.
function kf_staff_profile_labels(string $role): array {
 return match($role){
  'manager'=>['negotiation'=>'Переговоры','transfers'=>'Трансферы','budget'=>'Бюджет','scouting'=>'Селекция','personnel'=>'Персонал','reputation'=>'Репутация'],
  'coach'=>['tactics'=>'Тактика','preparation'=>'Подготовка','motivation'=>'Мотивация','youth'=>'Работа с молодёжью','discipline'=>'Дисциплина','analysis'=>'Анализ соперника'],
  'president'=>KF_STAFF_DEV_PRESIDENT_LABELS+['strategy'=>'Стратегия'],
 };
}
function kf_staff_profile_attributes(string $role,array $skills): array {
 $out=[];foreach(kf_staff_profile_labels($role) as $key=>$label)$out[]=['key'=>$key,'label'=>$label,'value'=>max(0,min(100,(int)($skills[$key]??0))),'max'=>100];return $out;
}
function kf_staff_profile_text($value): ?string {return is_string($value)&&trim($value)!==''?trim($value):null;}
function kf_staff_profile_avatar($value): ?string {return is_string($value)&&preg_match('/^manager-(?:[1-9]|1[0-6])$/D',$value)?$value:null;}
function kf_staff_profile_age($value): ?int {return is_int($value)&&$value>=18&&$value<=100?$value:null;}
function kf_staff_profile_uid(array $w,string $id,string $role): ?string {
 $job=match($role){'club-manager'=>'manager','coach-main'=>'coach','president'=>'president',default=>null};if(!$job||!kf_staff_dev_slot($w,$id,$role)['human'])return null;
 $owner=$w['clubs'][$id]['owner']??null;$uid=kf_profession($w,$id)===$job?$owner:($w['employees'][$id][$job]['uid']??null);return $uid===null?null:(string)$uid;
}
// Read each selected account once; only its own registration attributes may
// initialise a legacy career copy. Raw registration fields never join the DTO.
function kf_staff_account_manager(?PDO $db,string $uid): array {
 if($db===null)return [];
 $q=$db->prepare('SELECT career_json FROM kf_accounts WHERE id=?');$q->execute([$uid]);$raw=$q->fetchColumn();
 $p=is_string($raw)?(json_decode($raw,true)['manager']??[]):[];return is_array($p)?$p:[];
}
function kf_staff_career_snapshot(array $p,?string $specialty,array $account=[]): array {
 kf_specialty_migrate($p,$specialty);kf_xp_init($p,$account['coachAttributes']??null);return $p;
}
function kf_staff_human_identity(array $p,bool $self): array {
 $country=$p['country']??null;if(!is_string($country)||kf_scout_region($country)===null)$country=null;
 return ['name'=>kf_staff_profile_text($p['name']??null),'surname'=>kf_staff_profile_text($p['surname']??null),'country'=>$country,'age'=>kf_staff_profile_age($p['age']??null),'avatar'=>kf_staff_profile_avatar($p['avatar']??null),'birthplace'=>$self?kf_staff_profile_text($p['birthplace']??null):null];
}
function kf_staff_profile_npc_bio(array $w,string $id,string $role,array $saved=[],string $member=''): array {
 $legacy=kf_staff_npc_identity($w,$id,$role,$saved,$member);$seed=implode('|',['staff-person-v1',$w['seed'],$id,$role,$member,$saved['id']??'']);$country=$legacy['country'];
 $cities=['RU'=>'Москва','GE'=>'Тбилиси','AZ'=>'Баку','AM'=>'Ереван','KZ'=>'Алматы','TR'=>'Стамбул','DE'=>'Берлин','FR'=>'Париж','ES'=>'Мадрид','IT'=>'Рим','PT'=>'Лиссабон','GB'=>'Лондон','NL'=>'Амстердам','BE'=>'Брюссель','SE'=>'Стокгольм','NO'=>'Осло','FI'=>'Хельсинки','PL'=>'Варшава','CZ'=>'Прага','HR'=>'Загреб','RS'=>'Белград','GR'=>'Афины','BR'=>'Рио-де-Жанейро','AR'=>'Буэнос-Айрес','UY'=>'Монтевидео','CO'=>'Богота','MX'=>'Мехико','US'=>'Нью-Йорк','NG'=>'Лагос','SN'=>'Дакар','MA'=>'Рабат','JP'=>'Токио','KR'=>'Сеул','AU'=>'Сидней'];
 $name=kf_staff_profile_text($saved['name']??null)??$legacy['name'];$surname=kf_staff_profile_text($saved['surname']??null);
 return ['name'=>$name,'surname'=>$surname,'country'=>$country,'age'=>kf_staff_profile_age($saved['age']??null)??(30+kf_rand($seed.'|age',31)),'avatar'=>kf_staff_profile_avatar($saved['avatar']??null)??('manager-'.(1+kf_rand($seed.'|avatar',16))),'birthplace'=>kf_staff_profile_text($saved['birthplace']??$saved['birthCity']??$saved['city']??null)??($cities[$country]??null)];
}
// The public token identifies exactly one appointment, not a permission grant.
// Every write independently checks the current viewer, club and assignment.
function kf_staff_identity_access(array $w,string $id,string $role,string $viewer,string $member=''): bool {
 if(kf_mine($w,$viewer)!==$id||($role!=='president'&&!isset(KF_STAFF_DEVELOPMENT[$role])))return false;
 $slot=kf_staff_dev_slot($w,$id,$role);
 if(!$slot['hired'])return false;
 if($role!=='scout'&&$member!=='')return false;
 if($slot['human'])return kf_staff_profile_uid($w,$id,$role)===$viewer;
 if($role==='scout'){
  if(!preg_match('/^([a-z]+):([1-9][0-9]*)$/D',$member,$m)||!isset(kf_scout_tiers($w)[$m[1]]))return false;
  return isset(kf_staff_scout_book($w,$id,$m[1])['members'][(int)$m[2]])&&kf_can_dismiss_staff($w,$id,$viewer,'scout',$m[1]);
 }
 if($role==='club-manager')return kf_can_dismiss_staff($w,$id,$viewer,'manager','manager');
 if(str_starts_with($role,'coach-'))return kf_can_dismiss_staff($w,$id,$viewer,'coach',substr($role,6));
 if($role==='surgeon')return kf_can_dismiss_staff($w,$id,$viewer,'medical',KF_DOCTOR);
 if($role==='psychologist')return kf_can_dismiss_staff($w,$id,$viewer,'psychologist','red');
 if(in_array($role,['academy-coach','academy-scout'],true))return kf_owner_president($w,$id,$viewer)||kf_academy_controller($w,$id)===$viewer;
 return false;
}
function kf_staff_identity_token(array $w,string $id,string $role,string $viewer,string $member=''): string {
 return hash('sha256',json_encode([$w['seed'],$id,$role,$viewer,$member,$w['clubs'][$id]['owner']??null,
  kf_staff_profile_uid($w,$id,$role),$w['staffIdentityEpoch'][$id][$role]??0],JSON_THROW_ON_ERROR));
}
function kf_staff_identity_edit_fields(array $input): array {
 $name=kf_text($input['name']??null,120);
 $surname=$input['surname']??null;
 if(!is_string($surname))throw new DomainException('Укажи фамилию.');
 $surname=trim($surname)===''?'':kf_text($surname,120);
 $country=$input['country']??null;$age=kf_staff_profile_age($input['age']??null);$avatar=kf_staff_profile_avatar($input['avatar']??null);
 if(!is_string($country)||!preg_match('/^[A-Z]{2}$/D',$country)||kf_scout_region($country)===null||$age===null||$avatar===null)
  throw new DomainException('Укажи действительное гражданство, возраст 18–100 и аватар.');
 return compact('name','surname','country','age','avatar');
}
function kf_staff_identity_edit(array &$w,string $id,string $viewer,array $input,?PDO $db=null): void {
 $role=$input['role']??null;$member=$input['member']??'';$token=$input['token']??null;
 if(($input['club']??null)!==$id||!is_string($role)||!is_string($member)||!is_string($token)||!kf_staff_identity_access($w,$id,$role,$viewer,$member)||
  !hash_equals(kf_staff_identity_token($w,$id,$role,$viewer,$member),$token))throw new DomainException('Нет полномочий или сотрудник изменился. Обнови карточку.');
 $fields=kf_staff_identity_edit_fields($input);
 if(kf_staff_dev_slot($w,$id,$role)['human']){
  if($db===null||!$db->inTransaction())throw new LogicException('Account edit requires the world transaction.');
  $q=$db->prepare('SELECT career_json FROM kf_accounts WHERE id=? FOR UPDATE');$q->execute([$viewer]);$raw=$q->fetchColumn();
  $career=is_string($raw)?json_decode($raw,true,512,JSON_THROW_ON_ERROR):null;
  if(!is_array($career['manager']??null))throw new DomainException('Профиль не найден.');
  // Never replace the career, account, login, private photo or professional skills.
  $career['manager']=array_replace($career['manager'],$fields);
  $q=$db->prepare('UPDATE kf_accounts SET career_json=?,revision=revision+1 WHERE id=?');$q->execute([json_encode($career,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$viewer]);
 }else{
  if($role==='scout')kf_staff_scout_sync($w,$id,explode(':',$member,2)[0]);
  $w['staffIdentity'][$id][$role][$member===''?'slot':$member]=$fields;
 }
}
function kf_staff_identity_edit_model(array $w,string $id,string $role,?string $viewer,string $member=''): array {
 return $viewer!==null&&kf_staff_identity_access($w,$id,$role,$viewer,$member)?['editToken'=>kf_staff_identity_token($w,$id,$role,$viewer,$member),'editMember'=>$member]:[];
}
function kf_staff_identity_npc_public(array $w,string $id,string $role,array $saved,string $member=''): array {
 return array_replace(kf_staff_profile_npc_bio($w,$id,$role,$saved,$member),$w['staffIdentity'][$id][$role][$member===''?'slot':$member]??[]);
}
function kf_staff_read_model(array $w,string $id,string $role,array $stats,?string $viewer=null,?PDO $db=null,array $saved=[],string $member='',int $workTotal=0,?string $tier=null,?array $viewerAccount=null): array {
 $human=kf_staff_profile_uid($w,$id,$role);$specialty=match($role){'club-manager'=>'manager','coach-main'=>'coach','president'=>'president',default=>null};
 if($human!==null){
  $self=$viewer!==null&&$viewer===$human;$account=$self&&$viewerAccount!==null?$viewerAccount:kf_staff_account_manager($db,$human);
  $p=kf_staff_career_snapshot($w['managers'][$human]??[],$specialty,$account);$total=max(0,(int)($p['specialties'][$specialty]['xp']??0));
  return ['identity'=>kf_staff_human_identity($account,$self),'human'=>true,'self'=>$self,'level'=>1+intdiv($total,100),'xp'=>$total%100,'xpNext'=>100,'maxLevel'=>null,'totalXP'=>$total+($specialty==='coach'?100:0),'attributes'=>kf_staff_profile_attributes($specialty,$p['skillAttributes'][$specialty]??[]),'source'=>'career']+kf_staff_identity_edit_model($w,$id,$role,$viewer,$member);
 }
 $total=max(0,min(max(KF_STAFF_DEV_LEVELS),$workTotal));$level=$stats['level'];$attributes=$stats['attributes'];$xp=$stats['xp'];$xpNext=$stats['xpNext'];
 if(in_array($specialty,['manager','coach'],true)){
  $catalog=$specialty==='manager'?kf_staff_catalog():kf_coach_catalog('main');$baseLevel=max(1,(int)($catalog[$tier??'red']['level']??1));
  // Preserve the hire's tier and the XP of this exact occupied slot. Never credit another candidate's data.
  $level=max($level,$baseLevel);
  // A pre-qualified hire starts at the real legacy tier. The visible meter
  // spans the whole interval toward the first level above it. Work thresholds,
  // professional attribute growth and bonuses remain exactly as saved.
  if($stats['level']<=$baseLevel&&isset(KF_STAFF_DEV_LEVELS[$baseLevel])){$xp=$total;$xpNext=KF_STAFF_DEV_LEVELS[$baseLevel];}
  $skills=kf_hire_skills($w,$id,$role,$saved,$tier??'red',$total);
  $attributes=kf_staff_profile_attributes($specialty,$skills);
 }
 return ['identity'=>kf_staff_identity_npc_public($w,$id,$role,$saved,$member),'human'=>false,'self'=>false,'level'=>$level,'xp'=>$xp,'xpNext'=>$xpNext,'maxLevel'=>$stats['maxLevel'],'totalXP'=>$total,'attributes'=>$attributes,'source'=>'staff']+kf_staff_identity_edit_model($w,$id,$role,$viewer,$member);
}
function kf_staff_dev_public(array $w,?string $id,?string $viewer=null,?PDO $db=null,?array $viewerAccount=null): array {
 $out=[];
 foreach(KF_STAFF_DEVELOPMENT as $role=>$spec){
  $slot=kf_staff_dev_slot($w,$id??'',$role);
  $xp=$slot['hired']&&!$slot['human']?(int)($w['staffDevelopment'][$id][$role]['total']??0):0;
  $preview=kf_staff_dev_stats($role,0);
  $item=$slot+kf_staff_dev_stats($role,$xp)+['preview'=>$preview];
  if($role==='scout'&&$slot['hired']){
   $list=[];$ordinal=0;
   foreach(array_keys(kf_scout_tiers($w)) as $tier)foreach(kf_staff_scout_book($w,$id,$tier)['members'] as $key=>$r){
    $total=(int)($r['total']??0);
    $list[]=$slot+kf_staff_dev_stats($role,$total)+['label'=>'Скаут №'.++$ordinal,'total'=>$total,
     'identity'=>kf_staff_npc_identity($w,$id,$role,$r['profile']??[],$tier.':'.$key),
     'profile'=>kf_staff_read_model($w,$id,$role,kf_staff_dev_stats($role,$total),$viewer,$db,$r['profile']??[],$tier.':'.$key,$total)];
   }
   if($list){
    foreach($list as &$entry)if(isset($entry['profile']['identity'])){
     $bio=$entry['profile']['identity'];$entry['identity']=['name'=>trim($bio['name'].' '.($bio['surname']??'')),'country'=>$bio['country']];
    }unset($entry);
    $highest=max(array_column($list,'total'));
    $item=$slot+kf_staff_dev_stats($role,$highest)+['preview'=>$preview];
    foreach($list as &$entry)unset($entry['total']);unset($entry);$item['members']=$list;
    // A group of scouts is not a single person. A one-member directory row is.
    if(count($list)===1){$item['identity']=$list[0]['identity'];$item['profile']=$list[0]['profile'];}
   }
  }
  if($slot['legacyCount']>1)$item['effects'][]=['label'=>'Прежние назначения','text'=>$role==='surgeon'&&$slot['legacyCount']===3?'Сохранено мгновенное восстановление.':'Бонус прежнего состава сохранён.'];
  if($slot['human']){$canonical=kf_staff_read_model($w,$id,$role,$item,$viewer,$db,viewerAccount:$viewerAccount);$item=$slot+kf_staff_dev_human_public($w,$id,$role,$canonical)+['preview'=>$preview,'profile'=>$canonical];}
  elseif($slot['hired']&&$role!=='scout'){
   $club=$w['clubs'][$id];
   $profile=$role==='club-manager'?($club['clubManager']['profile']??[]):
    (str_starts_with($role,'coach-')?($club['coaches'][substr($role,6)]['profile']??[]):[]);
    $item['identity']=kf_staff_npc_identity($w,$id,$role,$profile);
   $tier=$role==='club-manager'?($club['clubManager']['tier']??null):(str_starts_with($role,'coach-')?($club['coaches'][substr($role,6)]['tier']??null):null);
   $item['profile']=kf_staff_read_model($w,$id,$role,$item,$viewer,$db,$profile,'',$xp,$tier);
   if(isset($w['staffIdentity'][$id][$role]['slot'])){$bio=$item['profile']['identity'];$item['identity']=['name'=>trim($bio['name'].' '.($bio['surname']??'')),'country'=>$bio['country']];}
  }
  $out[$role]=$item;
 }
 $slot=kf_staff_dev_slot($w,$id??'','president');
 $canonical=$slot['human']?kf_staff_read_model($w,$id,'president',[],$viewer,$db,viewerAccount:$viewerAccount):null;
 $out['president']=$slot+($canonical!==null?kf_staff_dev_human_public($w,$id,'president',$canonical):[
  'level'=>1,'maxLevel'=>null,'xp'=>0,'xpNext'=>100,'attributes'=>[],'effects'=>[],'work'=>''
 ]);
 if($canonical!==null)$out['president']['profile']=$canonical;
 return $out;
}
