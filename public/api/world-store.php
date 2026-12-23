<?php
declare(strict_types=1);
require_once __DIR__.'/world-amateur.php';
require_once __DIR__.'/world-staff-development.php';
function kf_store_init(array &$w): bool {$changed=false;if(!isset($w['coachStartDivisions'])){$w['coachStartDivisions']=[5];$changed=true;}if(!isset($w['coachStartLeagues'])){$w['coachStartLeagues']=[];$changed=true;}if(($w['shopVersion']??0)>=8)return $changed;
 if(($w['shopVersion']??0)>=6){kf_add_single_staff_offers($w);$w['shopVersion']=8;return true;}
 // Upgrade old catalogues without restoring removed products or resetting custom prices.
 foreach(['trainPlayer'=>[60,48],'trainTeam'=>[240,160],'scoutProFee'=>[300,240],'scoutEliteFee'=>[750,600],'matchWin'=>[60,100],'matchDraw'=>[30,50],'matchLoss'=>[10,20]] as $key=>[$old,$new]){
  if(($w['economy'][$key]??null)===$old)$w['economy'][$key]=$new;
 }
 foreach(['attack'=>100,'defense'=>90,'passing'=>80,'dribbling'=>90,'pace'=>90,'stamina'=>80,'keeping'=>100] as $skill=>$price){
  $key='player-'.$skill;
  if(($w['economy']['trainingPrices'][$key]??null)===$price)$w['economy']['trainingPrices'][$key]=(int)round($price*.8);
 }
 if(($w['economy']['trainingPrices']['team-session']??null)===180)$w['economy']['trainingPrices']['team-session']=120;
 if(($w['shopVersion']??0)===5){kf_add_club_specialists($w);kf_add_single_staff_offers($w);$w['shopVersion']=8;return true;}
 if(($w['shopVersion']??0)===4){kf_add_keeper_products($w);kf_add_club_specialists($w);kf_add_single_staff_offers($w);$w['shopVersion']=8;return true;}if(!isset($w['shopVersion'])){$w['shopVersion']=1;$w['divisionNames']=KF_NAMES;$w['shop']=['logo-service'=>['id'=>'logo-service','name'=>'Своя эмблема','description'=>'Одна бесплатная смена эмблемы после покупки услуги.','type'=>'logo','price'=>300,'active'=>true,'stock'=>null],'kit-classic'=>['id'=>'kit-classic','name'=>'Комплект Classic','description'=>'Игровой комплект формы.','type'=>'kit','price'=>150,'active'=>true,'stock'=>null,'color'=>'#b6f66c']];$w['wallets']??=[];$w['inventory']??=[];$w['extraPlayers']??=[];$w['audit']??=[];}foreach([['club-name-service','rename','Смена названия клуба','Одно изменение названия клуба.',150],['manager-avatar-service','avatar','Аватар менеджера','Установи собственное изображение профиля.',200],['manager-initials-service','initials','Инициалы менеджера','Измени имя и фамилию или инициалы профиля.',100]] as [$id,$type,$name,$description,$price])if(!isset($w['shop'][$id]))$w['shop'][$id]=['id'=>$id,'type'=>$type,'name'=>$name,'description'=>$description,'price'=>$price,'active'=>true,'stock'=>null];foreach(kf_staff_catalog() as $tier=>$item){$id='club-manager-'.$tier;if(!isset($w['shop'][$id]))$w['shop'][$id]=['id'=>$id,'type'=>'club-manager','tier'=>$tier,'name'=>$item['name'],'description'=>$item['description'],'price'=>$item['price'],'active'=>true,'stock'=>null];}foreach($w['clubs'] as $id=>&$c)if(($c['owner']??null)!==null&&($w['foundedBackups'][$id]['founder']??null)===$c['owner'])$c['president']=true;unset($c);foreach(['main','youth'] as $team)foreach(kf_coach_catalog($team) as $tier=>$item){$pid='coach-'.$team.'-'.$tier;if(!isset($w['shop'][$pid]))$w['shop'][$pid]=['id'=>$pid,'type'=>'coach-'.$team,'tier'=>$tier,'name'=>$item['name'],'description'=>$item['description'],'price'=>$item['price'],'active'=>true,'stock'=>null];}kf_add_keeper_products($w);kf_add_club_specialists($w);kf_add_single_staff_offers($w);$w['shopVersion']=8;return true;}
const KF_STAFF_ROLES=['club-manager'=>'Менеджер','coach-main'=>'Главный тренер','coach-youth'=>'Тренер U19','coach-keeper'=>'Тренер вратарей','coach-reserve'=>'Тренер резерва','psychologist'=>'Психолог'];
function kf_staff_grade(string $tier): string {return ['red'=>'RED','silver'=>'GREEN','green'=>'GREEN','gold'=>'GOLD','platinum'=>'PLATINUM'][$tier]??'';}
function kf_staff_label(string $role,string $tier): string {return $role;}
const KF_SINGLE_STAFF_OFFERS=['club-manager'=>['club-manager-red','red'],'coach-main'=>['coach-main-standard','gold'],'coach-keeper'=>['coach-keeper-standard','green'],'coach-youth'=>['coach-youth-standard','green'],'coach-reserve'=>['coach-reserve-standard','gold'],'psychologist'=>['psychologist-standard','gold']];
function kf_staff_offer_available(array $p): bool {
 $offer=KF_SINGLE_STAFF_OFFERS[$p['type']??'']??null;
 return $offer===null||[($p['id']??''),($p['tier']??'')]===$offer;
}
function kf_add_single_staff_offers(array &$w): void {
 foreach(KF_SINGLE_STAFF_OFFERS as $type=>[$id,$tier]){
  if($type==='club-manager'||isset($w['shop'][$id]))continue;
  $catalog=$type==='psychologist'?['red'=>['price'=>280],'gold'=>['price'=>780,'description'=>'Снижает агрессию на 3 перед официальным матчем.']]:kf_coach_catalog(substr($type,6));
  $prices=[];foreach($catalog as $oldTier=>$item)$prices[]=(int)($w['shop'][$type.'-'.$oldTier]['price']??$item['price']);
  $w['shop'][$id]=['id'=>$id,'type'=>$type,'tier'=>$tier,'name'=>KF_STAFF_ROLES[$type],'price'=>(int)round(array_sum($prices)/count($prices)),'description'=>$catalog[$tier]['description'],'active'=>true,'stock'=>null];
 }
}
function kf_staff_position_filled(array $w,string $club,string $type): bool {
 $c=$w['clubs'][$club]??[];
 return match($type){
  'club-manager'=>!empty($c['clubManager'])||!empty($w['employees'][$club]['manager']),
  'coach-main'=>!empty($c['coaches']['main'])||!empty($w['employees'][$club]['coach']),
  'coach-keeper','coach-youth','coach-reserve'=>!empty($c['coaches'][substr($type,6)]),
  'psychologist'=>count(array_filter($c['psychologists']??[]))>0,
  default=>false
 };
}
function kf_staff_product_title(array $p): string {if(isset(KF_SINGLE_STAFF_OFFERS[$p['type']??''])&&kf_staff_offer_available($p))return KF_STAFF_ROLES[$p['type']];$role=KF_STAFF_ROLES[$p['type']??'']??null;return $role===null?$p['name']:kf_staff_label($role,$p['tier']??'');}
function kf_staff_catalog(): array {return [
 'red'=>['level'=>1,'name'=>'Менеджер','description'=>'Подбирает здоровый основной состав по рейтингу перед матчами.','price'=>350],
 'silver'=>['level'=>2,'name'=>'Менеджер','description'=>'Учитывает усталость и автоматически подбирает основу и U19.','price'=>750],
 'gold'=>['level'=>3,'name'=>'Менеджер','description'=>'Ротация состава, тактика под соперника и бесплатная тренировка основы при низкой усталости.','price'=>1500],
 'platinum'=>['level'=>4,'name'=>'Менеджер','description'=>'Приоритет свежести, подбор тактики и безопасный выбор бесплатных тренировок основы и U19.','price'=>3000]
 ];}
/* Human employment: club ownership stays separate from jobs. All writes run under the world transaction. */
function kf_employee(array $w,string $id,string $uid): ?array {foreach($w['employees'][$id]??[] as $job)if($job['uid']===$uid)return $job;return null;}
function kf_user_role(array $w,string $id,string $uid): string {if(($w['clubs'][$id]['owner']??null)===$uid)return kf_profession($w,$id);return kf_employee($w,$id,$uid)['role']??'none';}
function kf_owner_president(array $w,string $id,string $uid): bool {return kf_is_president($w,$id)&&($w['clubs'][$id]['owner']??null)===$uid;}
function kf_employment_invite(array &$w,string $id,string $uid,string $target,string $login,array $v): void {
 if(!kf_owner_president($w,$id,$uid)||$uid===$target||kf_mine($w,$target)||!empty($w['clubs'][$id]['bankrupt']))throw new DomainException('Кандидат недоступен или нет прав.');
 $role=$v['role']??null;if(!in_array($role,['manager','coach'],true)||isset($w['employees'][$id][$role]))throw new DomainException('Должность занята или неизвестна.');
 kf_career_division_require($w,$target,$id,$role);
 $salary=kf_int($v['salaryKC']??null,1,10000);$seasons=kf_int($v['seasons']??null,1,3);$targetRank=kf_int($v['target']??null,1,16);
 if(kf_balance($w,$id)<$salary)throw new DomainException('Бюджет не покрывает даже одну зарплату.');
 foreach($w['employmentOffers']??[] as $key=>$o)if($o['status']==='pending'&&$o['expires']>kf_clock($w)&&(($o['club']===$id&&$o['role']===$role)||($o['club']===$id&&$o['uid']===$target)))throw new DomainException('Уже есть действующее предложение.');
 if(kf_had_club($w,$target)){if(!in_array($role,kf_specialty_roles($w['managers'][$target]??[]),true))throw new DomainException('У специалиста нет опыта на этой должности.');if(kf_clock($w)<(int)($w['managers'][$target]['nextJobDay']??0))throw new DomainException('Новое предложение специалисту доступно через семь игровых дней.');foreach($w['employmentOffers']??[] as $offer)if($offer['uid']===$target&&$offer['status']==='pending'&&$offer['expires']>kf_clock($w))throw new DomainException('У специалиста уже есть предложение.');kf_manager_ensure($w,$target);kf_job_archive($w['managers'][$target]);$w['managers'][$target]['nextJobDay']=kf_clock($w)+7;}
 $key=bin2hex(random_bytes(12));$w['employmentOffers'][$key]=['id'=>$key,'club'=>$id,'president'=>$uid,'uid'=>$target,'login'=>$login,'role'=>$role,'salaryKC'=>$salary,'seasons'=>$seasons,'target'=>$targetRank,'day'=>kf_clock($w),'expires'=>kf_clock($w)+6,'status'=>'pending'];
 kf_manager_ensure($w,$target);kf_manager_mail($w,$target,'employment-'.$key,'Предложение о работе',$w['clubs'][$id]['name'].' · '.($role==='coach'?'Главный тренер':'Менеджер').' · '.$salary.' KC за матч чемпионата. Открой профиль.');
}
function kf_employment_reply(array &$w,string $uid,array $v): void {
 $key=$v['id']??null;$accept=$v['accept']??null;$o=is_string($key)?($w['employmentOffers'][$key]??null):null;if(!$o||$o['uid']!==$uid||$o['status']!=='pending'||!is_bool($accept)||$o['expires']<=kf_clock($w))throw new DomainException('Предложение недоступно.');
 if(!$accept){$w['employmentOffers'][$key]['status']='declined';kf_manager_mail_update($w,$uid,'manager-read',['id'=>'employment-'.$key]);return;}$id=$o['club'];$role=$o['role'];kf_career_division_require($w,$uid,$id,$role);
 if(kf_mine($w,$uid)||!kf_owner_president($w,$id,$o['president'])||isset($w['employees'][$id][$role])||kf_club_live($w,$id)||kf_balance($w,$id)<$o['salaryKC']||!empty($w['clubs'][$id]['bankrupt']))throw new DomainException('Условия изменились или идёт матч.');
 kf_manager_ensure($w,$uid);$w['employees'][$id][$role]=['uid'=>$uid,'login'=>$o['login'],'role'=>$role,'salaryKC'=>$o['salaryKC'],'startSeason'=>$w['season'],'endSeason'=>$w['season']+$o['seasons']-1,'target'=>$o['target'],'arrears'=>0,'contractId'=>$key];
 $w['employmentOffers'][$key]['status']='accepted';kf_manager_mail_update($w,$uid,'manager-read',['id'=>'employment-'.$key]);foreach($w['employmentOffers'] as $other=>$offer)if($other!==$key&&$offer['status']==='pending'&&($offer['uid']===$uid||($offer['club']===$id&&$offer['role']===$role)))$w['employmentOffers'][$other]['status']='closed';
 if($role==='coach'){unset($w['clubs'][$id]['coaches']['main'],$w['tacticProposals'][$id]['main']);kf_staff_dev_reset($w,$id,'coach-main');}
 else{unset($w['clubs'][$id]['clubManager']);kf_staff_dev_reset($w,$id,'club-manager');}
 kf_contract($w,$uid,$id);$w['managers'][$uid]['contract']['assignedTask']=kf_staff_task($w,$id,$role==='coach'?'main':'manager');kf_calendar_mail($w,$id,'employment-accepted-'.$key,'Сотрудник подписал контракт',$o['login'].' · '.$o['salaryKC'].' KC за матч.');
}
function kf_employment_end(array &$w,string $id,string $role,string $reason): void {
 $job=$w['employees'][$id][$role]??null;if(!$job)return;$uid=$job['uid'];kf_job_wait($w,$uid);if($role==='coach')unset($w['tacticProposals'][$id]['main'],$w['tacticProposals'][$id]['youth']);unset($w['employees'][$id][$role]);if(empty($w['employees'][$id]))unset($w['employees'][$id]);
 foreach($w['pendingContracts'][$id]??[] as $key=>$q)if(kf_contract_active($q)&&($q['requestedBy']??null)===$uid)kf_contract_close($w,$id,$key,'cancelled');
 if(isset($w['managers'][$uid])){$w['managers'][$uid]['contract']=null;unset($w['managers'][$uid]['financialWarning'],$w['managers'][$uid]['promotion']);$w['managers'][$uid]['employmentHistory'][]=['club'=>$id,'name'=>$w['clubs'][$id]['name'],'role'=>$role,'salaryKC'=>$job['salaryKC'],'arrears'=>$job['arrears'],'reason'=>$reason,'season'=>$w['season']];$w['managers'][$uid]['employmentHistory']=array_slice($w['managers'][$uid]['employmentHistory'],-100);kf_manager_mail($w,$uid,'employment-end-'.$job['contractId'],'Трудовой контракт завершён',$reason.' · невыплачено '.$job['arrears'].' KC. Ты можешь искать новую работу.');}
 kf_calendar_mail($w,$id,'employment-ended-'.$job['contractId'],'Сотрудник покинул клуб',$job['login'].' · '.$reason);
}
function kf_employment_release(array &$w,string $id,string $uid): void {foreach($w['employees'][$id]??[] as $role=>$job)if($job['uid']===$uid){kf_employment_end($w,$id,$role,'Расторжение сотрудником');return;}}
function kf_employment_tick(array &$w): bool {$changed=false;foreach($w['clubs'] as $id=>$club){$uid=$club['owner']??null;if($uid===null||!isset($w['managers'][$uid]))continue;$before=$w['managers'][$uid]['financialWarning']??null;if(kf_balance($w,$id)>0&&array_sum(array_column($w['employees'][$id]??[],'arrears'))<=kf_balance($w,$id))unset($w['managers'][$uid]['financialWarning']);else kf_career_finance($w,$id);$changed=$changed||($before!==($w['managers'][$uid]['financialWarning']??null));}foreach($w['employmentOffers']??[] as $key=>$o)if($o['status']==='pending'&&($o['expires']<=kf_clock($w)||!kf_owner_president($w,$o['club'],$o['president']))){$w['employmentOffers'][$key]['status']='expired';$changed=true;}if(count($w['employmentOffers']??[])>500)foreach($w['employmentOffers'] as $key=>$o){if(count($w['employmentOffers'])<=500)break;if($o['status']!=='pending'){unset($w['employmentOffers'][$key]);$changed=true;}}return $changed;}
// Raises are incremental so a negotiated salary is never multiplied on every sync.
function kf_level_raise(array &$w,string $id,string $uid,int $before): void {
 $p=&$w['managers'][$uid];$role=kf_user_role($w,$id,$uid);
 if(!isset($p['contract'])||!in_array($role,['manager','coach'],true))return;
 $level=kf_manager_level($p);$base=$p['contract']['salaryLevel']??$before;
 $p['contract']['salaryLevel']=$level;if($level<=$base)return;
 $rate=max(1,kf_economy($w)['salaryPerKC']);$steps=$level-$base;
 if(kf_employee($w,$id,$uid)){
  $job=&$w['employees'][$id][$role];$job['salaryKC']=min(10000,$job['salaryKC']+$steps);
  $p['contract']['salary']=$job['salaryKC']*$rate;
 }else $p['contract']['salary']+=$steps*5;
 kf_manager_mail($w,$uid,'raise-'.$id.'-'.$level,'Повышение зарплаты','Уровень '.$level.' · новая ставка за матч чемпионата — '.$p['contract']['salary'].' личных ед.');
}
function kf_league_bonus(array &$w,string $id,string $uid,array $event,bool $win): void {
 $p=&$w['managers'][$uid];
 if(!isset($p['contract'])||!in_array(kf_user_role($w,$id,$uid),['manager','coach'],true))return;
 $contract=&$p['contract'];$contract['streak']=$win?1+($contract['streak']??0):0;
 if($contract['streak']<2)return;
 $amount=kf_division_pay($w['clubs'][$id]['level'],min(25,5*($contract['streak']-1)));
 if(kf_balance($w,$id)<$amount||array_sum(array_column($w['employees'][$id]??[],'arrears'))>0)return;
 $personal=$amount*kf_economy($w)['salaryPerKC'];kf_spend($w,$id,$amount,'Премия за серию побед · '.kf_user_role($w,$id,$uid));
 $p['wallet']+=$personal;
 kf_manager_mail($w,$uid,'streak-'.$event['id'],'Премия от президента','Побед подряд в чемпионате — '.$contract['streak'].'. Начислено '.$personal.' личных ед.');
}
function kf_division_pay(int $level,int $base): int {
 return (int)round($base*([1=>2.2,2=>1.8,3=>1.5,4=>1.25,5=>1,6=>.8][$level]??1));
}
function kf_division_rates(array $w,int $level): array {
 $e=kf_economy($w);$out=[];
 foreach(['matchWin','matchDraw','matchLoss'] as $key)$out[$key]=kf_division_pay($level,$e[$key]);
 $rule=kf_official_rule($w,$level);$out['homeWin']=$rule['homeWin']??$out['matchWin'];$out['awayWin']=$rule['awayWin']??$out['matchWin'];$out['matchDraw']=$rule['draw']??$out['matchDraw'];$out['matchLoss']=$rule['loss']??$out['matchLoss'];$out['league']=$e['leaguePrizes'][$level];$out['youth']=array_map(fn($v)=>kf_division_pay($level,$v),$e['youthPrizes']);
 $out['bonus']=kf_division_pay($level,5);$out['bonusMax']=kf_division_pay($level,25);
 return $out;
}
function kf_employment_rewards(array &$w,string $id,array $event,array $match): void {
 $bonuses=[];
 foreach($w['employees'][$id]??[] as $role=>$job){if(($job['lastReward']??null)===$event['id']||($w['managers'][$job['uid']]['contract']['initialEvent']??null)===$event['id'])continue;$w['employees'][$id][$role]['lastReward']=$event['id'];$uid=$job['uid'];$p=&$w['managers'][$uid];$win=$match['winner']===$id;$draw=$match['winner']===null;$before=kf_manager_level($p);kf_specialty_award($p,$role,($win?20:($draw?10:3)),$win);if($win&&$event['type']!=='playoff'){$key=$event['type']==='league'?'wins':'cupWins';$p['contract'][$key]=($p['contract'][$key]??0)+1;}
 kf_level_raise($w,$id,$uid,$before);
 if($event['type']==='league'&&empty($event['friendly'])){$bonuses[]=$uid;$record=&$w['employees'][$id][$role];$stamp=$event['id'];if(($record['lastPaid']??null)!==$stamp){$record['lastPaid']=$stamp;$owed=$record['arrears']+$record['salaryKC'];$paid=min($owed,max(0,kf_balance($w,$id)));if($paid>0){kf_spend($w,$id,$paid,'Зарплата · '.$job['login']);$p['wallet']+=$paid*kf_economy($w)['salaryPerKC'];}$record['arrears']=$owed-$paid;if($record['arrears']>0){$p['financialWarning']=['club'=>$id,'day'=>kf_clock($w),'arrears'=>$record['arrears']];kf_manager_mail($w,$uid,'employment-unpaid-'.$stamp,'Задолженность по зарплате','Не выплачено '.$record['arrears'].' KC. Можно расторгнуть контракт.');kf_calendar_mail($w,$id,'employment-debt-'.$stamp.'-'.$role,'Задолженность сотруднику',$job['login'].' · '.$record['arrears'].' KC');}else unset($p['financialWarning']);}unset($record);}unset($p);}
 foreach($bonuses as $uid)kf_league_bonus($w,$id,$uid,$event,$match['winner']===$id);
}
function kf_employment_public(array $w,?string $uid): array {if($uid===null)return ['job'=>null,'offers'=>[],'staff'=>[]];$id=kf_mine($w,$uid);$own=$id?kf_owner_president($w,$id,$uid):false;$offers=[];foreach($w['employmentOffers']??[] as $o)if((($o['uid']===$uid&&!$id)||$o['president']===$uid)&&$o['status']==='pending'){$clean=$o;unset($clean['uid'],$clean['president']);$clean['incoming']=$o['uid']===$uid;$clean['clubName']=$w['clubs'][$o['club']]['name']??'Клуб';$offers[]=$clean;}$staff=[];if($id)foreach($w['employees'][$id]??[] as $role=>$job){$clean=$job;unset($clean['uid'],$clean['contractId'],$clean['lastPaid'],$clean['lastReward']);if(!$own&&$job['uid']!==$uid)$clean=['role'=>$role];$staff[$role]=$clean;}$job=$id?kf_employee($w,$id,$uid):null;if($job){unset($job['uid'],$job['contractId'],$job['lastPaid'],$job['lastReward']);}return ['job'=>$job,'offers'=>$offers,'staff'=>$staff];}
/* Club leadership correspondence. Roles are resolved on the server, not supplied by the client. */
function kf_board_roles(): array {return ['president'=>'Президент','manager'=>'Менеджер','coach'=>'Главный тренер'];}
function kf_board_person(array $w,string $id,string $role): array {
 $c=$w['clubs'][$id];$owner=(string)($c['owner']??'');$real=kf_profession($w,$id)===$role?$owner:($w['employees'][$id][$role]['uid']??null);
 if($real!==null&&$real!=='')return ['uid'=>(string)$real,'identity'=>'user:'.$real,'profile'=>null];
 $stored=$role==='manager'?($c['clubManager']['profile']??null):($role==='coach'?($c['coaches']['main']['profile']??null):null);
 $seed=$w['seed'].'|leadership|'.$id.'|'.$role;
 $names=[['RU','Александр Волков'],['RU','Магомед Алиев'],['GE','Георгий Мгеладзе'],['AZ','Эльчин Мамедов'],['KZ','Арман Садыков'],['DE','Феликс Вебер'],['IT','Марко Риччи'],['ES','Даниэль Гарсия'],['PT','Мигел Сантуш'],['FR','Лоран Дюбуа']];
 [$country,$name]=$names[kf_rand($seed.'name',count($names))];$profile=$stored??['name'=>$name,'country'=>$country,'age'=>35+kf_rand($seed.'age',26),'avatar'=>'manager-'.(1+kf_rand($seed.'avatar',16)),'tier'=>'red'];
 return ['uid'=>null,'identity'=>'virtual:'.$owner.':'.$role.':'.($stored['id']??'acting'),'profile'=>$profile,'acting'=>$stored===null&&$role!=='president'];
}
function kf_board_options(string $from,string $to): array {
 $map=['coach'=>['manager'=>['shop'=>'Купить','market'=>'Купить или арендовать футболиста','player'=>'Приобрести футболиста','training'=>'Купить командную тренировку','medical'=>'Нанять медицинского специалиста','salary'=>'Пересмотреть зарплату','scouting-plan'=>'Подобрать усиление состава'],'president'=>['shop'=>'Купить','market'=>'Купить или арендовать футболиста','salary'=>'Увеличить зарплату','training'=>'Выделить командную тренировку','budget'=>'Выделить деньги на клуб','medical'=>'Усилить медицинский штаб']],
 'manager'=>['president'=>['shop'=>'Купить','market'=>'Купить или арендовать футболиста','budget'=>'Выделить деньги на клуб','salary'=>'Увеличить зарплату','training'=>'Финансировать тренировку','player'=>'Согласовать трансфер','medical'=>'Финансировать медицинский штаб'],'coach'=>['squad-report'=>'Запросить оценку состава','training-plan'=>'Подготовить план тренировок','youth-plan'=>'Оценить перспективы U19']],
 'president'=>['manager'=>['budget-report'=>'Запросить финансовый отчёт','scouting-plan'=>'Подготовить трансферный план'],'coach'=>['squad-report'=>'Запросить оценку состава','training-plan'=>'Подготовить план тренировок','youth-plan'=>'Предложить развитие U19']]];
 $options=$map[$from][$to]??[];
 if(in_array($to,['manager','president'],true)&&$from!==$to&&$options){
  $options+=['outgoing-loan'=>'Отдать футболиста в аренду','outgoing-sale'=>'Продать футболиста'];
  $options['scout-shop']='Купить скаута';
 }
 if($to==='president'&&in_array($from,['coach','manager'],true))$options['business']='Купить бизнес';
 if($to==='president'&&$from==='coach')$options['manager-promotion']='Стать менеджером';
 return $options;
}
function kf_board_mail(array &$w,string $id,?string $uid,string $key,string $title,string $message): void {
 if($uid!==null&&isset($w['managers'][$uid]))kf_manager_mail($w,$uid,$key,$title,$message);
}
function kf_board_valid(array $w,string $id,array $q): bool {
 if(!isset($w['clubs'][$id])||($w['clubs'][$id]['owner']??null)!==$q['owner']||!empty($w['clubs'][$id]['bankrupt'])||kf_mine($w,$q['sender'])!==$id||kf_user_role($w,$id,$q['sender'])!==$q['from'])return false;
 return kf_board_person($w,$id,$q['decisionRole'])['identity']===$q['recipient'];
}
function kf_board_player(array $w,string $id,string $mode,string $pid): array {
 if(!in_array($mode,['world','buy'],true))throw new DomainException('Неизвестный раздел рынка.');
 foreach(kf_market_catalog($w,$id,$mode,10) as $x)if($x['player']['id']===$pid&&!empty($x['available']))return $x;
 throw new DomainException('Футболист больше недоступен.');
}
function kf_purchase_style(array $w,array $deal): ?string {
 if(($deal['action']??null)!=='purchase')return null;
 $product=$deal['args']['product']??null;
 if($product==='kit-classic')return 'kit';
 $type=$w['shop'][$product]['type']??null;
 return in_array($type,['logo','rename'],true)?$type:null;
}
function kf_board_deal_execute(array &$w,string $id,array $deal,bool $savedMedical=false): string {
 $action=$deal['action'];$args=$deal['args'];$owner=(string)$w['clubs'][$id]['owner'];
 if(kf_club_live($w,$id))throw new DomainException('Сначала заверши текущий матч.');
 if($action==='academy-hire'){kf_academy_hire($w,$id,$args);return 'Специалист принят в академию.';}
 if($action==='scout-send'){kf_scout_send($w,$owner,$id,$args,time());return 'Скаут отправлен на поиск.';}
 if($action==='scout-sign'){kf_scout_sign($w,$owner,$id,$args);return 'Футболист подписан в U19.';}
 if($action==='player-bonus'){
  $state=kf_player_discipline($w,$id);$person=$state['players'][$args['player']]??null;
  if(!$person)throw new DomainException('Футболист больше не входит в состав.');
  kf_settle_player($w,$owner,$args+['mode'=>'bonus','club'=>$id,'season'=>$state['season'],'day'=>$state['day'],'budget'=>kf_balance($w,$id),'funds'=>$person['funds']]);
  return 'Премия футболисту выплачена.';
 }
 if($action==='hotel-buy'){
  kf_hotel_upgrade($w,$id,$args);
  return 'Куплена гостиница · '.$args['stars'].'★.';
 }
 if($action==='stadium-buy'){
  kf_stadium_upgrade($w,$id,$args);
  return 'Куплен стадион на '.$args['capacity'].' мест.';
 }
 if($action==='medical')$args+=['expectedPrice'=>null];
 if($action==='human-listing-buy'&&($w['outgoingListings'][$args['id']]['status']??null)!=='open')throw new DomainException('Объявление больше недоступно.');
 if(in_array($action,['transfer-request','market-negotiate'],true)&&($w['clubs'][$args['seller']]['owner']??null)!==null){
  if($action==='market-negotiate')kf_market_negotiate($w,$owner,$id,$args);else kf_transfer_request($w,$owner,$args);
  return 'Предложение направлено клубу продавца.';
 }
 kf_contract_execute($w,$id,$owner,$action,$args,$savedMedical);
 $service=kf_purchase_style($w,$deal);
 if($service==='rename')return 'Услуга куплена. Новое название вводит президент клуба.';
 if($service!==null)return 'Услуга куплена. Редактор доступен в магазине и в профиле клуба.';
 if($action==='player-rent'||($action==='human-listing-buy'&&$deal['loan']))return 'Аренда оформлена.';
 if($action==='outgoing-list')return $args['mode']==='loan'?'Футболист выставлен в аренду.':'Футболист выставлен на продажу.';
 if($action==='scout-hire')return 'Скаут нанят. Его можно отправить на поиск.';
 return $action==='medical'?'Врач принят в штат.':'Сделка оформлена.';
}
function kf_board_deal(array $w,string $id,string $kind,array $v,bool $coachRequest=false): array {
 $action=$v['action']??null;$input=$v['selection']??null;
 $shop=['academy-hire'=>['staff','price'],'purchase'=>['product','expectedPrice','candidate','quantity'],'medical'=>['staff','mode','expectedPrice'],'train'=>['mode','scope','skill','expectedPrice','quantity'],'scout-hire'=>['tier','price','quantity'],'scout-send'=>['tier','country','role','ratingBand','price'],'scout-sign'=>['mission','player','price','seasons'],'player-bonus'=>['player','youth','amount']];
 $market=['transfer-request'=>['seller','player','price'],'market-negotiate'=>['seller','player','price'],'prospect-buy'=>['player','price','offer'],
  'market-free-sign'=>['player','price','offer'],'player-rent'=>['seller','player','term','price','offer'],'human-listing-buy'=>['id','price']];
 $options=match($kind){
  'shop'=>$shop,
  'scout-shop'=>array_intersect_key($shop,array_flip(['scout-hire','scout-send','scout-sign'])),
  'business'=>['stadium-buy'=>['capacity','price'],'hotel-buy'=>['stars','price']],
  'outgoing-loan','outgoing-sale'=>['outgoing-list'=>['player','term']],
  default=>$market,
 };
 if(!is_string($action)||!isset($options[$action])||!is_array($input))throw new DomainException('Выберите товар или футболиста.');
 $args=array_intersect_key($input,array_flip($options[$action]));
 $name='';$subject='';$loan=false;
 if($action==='outgoing-list'){
  $player=$args['player']??null;if(!is_string($player)||strlen($player)>150)throw new DomainException('Выберите футболиста из состава.');
  $args['mode']=$kind==='outgoing-loan'?'loan':'sale';
  $args['term']??=10;
  $p=kf_outgoing_player($w,$id,$player);$trial=$w;
  $deal=['action'=>$action,'args'=>$args,'loan'=>$args['mode']==='loan','subject'=>'player:'.$player];
  kf_board_deal_execute($trial,$id,$deal);
  return [$deal,$p['name'].($deal['loan']?' · аренда на '.$args['term'].' туров':' · выставить на продажу'),$deal['subject']];
 }elseif($action==='academy-hire'){
  $key=kf_academy_new_offer($w,$id,$args);
  $subject='academy-hire:'.$key;
  return [['action'=>$action,'args'=>$args,'loan'=>false,'subject'=>$subject],'Академия · '.kf_academy_staff_label($key).' · '.KF_ACADEMY_STAFF[$key].' KC',$subject];
 }elseif($action==='hotel-buy'){
  $stars=$args['stars']??null;
  if(!is_int($stars)||!isset(kf_hotel_catalog()[$stars]))throw new DomainException('Выберите категорию гостиницы.');
  $name='Гостиница · '.$stars.'★';$subject='hotel';
 }elseif($action==='stadium-buy'){
  $size=$args['capacity']??null;
  if(!is_int($size)||!isset(kf_stadium_catalog()[$size]))throw new DomainException('Выберите стадион.');
  $name='Стадион на '.$size.' мест';$subject='stadium';
 }elseif($action==='scout-hire'){
  $tier=$args['tier']??null;$spec=is_string($tier)?(kf_scout_tiers($w)[$tier]??null):null;
  if(!$spec||$tier!==KF_SCOUT_HIRE_OFFER)throw new DomainException('Выберите скаута в магазине персонала.');
  $name=kf_scout_label($spec).' × '.($args['quantity']??1);$subject=$tier;
 }elseif($action==='scout-send'){
  $tier=$args['tier']??null;$spec=is_string($tier)?(kf_scout_tiers($w)[$tier]??null):null;
  if(!$spec||!is_string($args['country']??null))throw new DomainException('Выберите направление скаута.');
  $band=kf_scout_rating_band($args);$range=$band===null?null:KF_SCOUT_RATING_BANDS[$band];
  $name='Вылет · '.($range===null?kf_scout_label($spec):'Скаут').' · '.$args['country'].($range===null?'':' · рейтинг '.$range[0].'–'.$range[1]);$subject=$tier;
 }elseif($action==='scout-sign'){
  $mission=$args['mission']??null;$pid=$args['player']??null;
  if(!is_string($mission)||!is_string($pid))throw new DomainException('Выберите футболиста из отчёта.');
  $m=$w['scoutMissions'][$w['clubs'][$id]['owner']][$mission]??[];
  $candidate=null;foreach($m['players']??[] as $x)if($x['player']['id']===$pid){$candidate=$x['player'];break;}
  if(!$candidate)throw new DomainException('Футболист недоступен.');$name=$candidate['name'].' · U19';$subject=$pid;
 }elseif($action==='player-bonus'){
  $pid=$args['player']??null;if(!is_string($pid)||!is_bool($args['youth']??null)||!is_int($args['amount']??null))throw new DomainException('Некорректная премия.');
  $players=$args['youth']?kf_youth_roster($w,$id):kf_roster($w,$id);$candidate=array_column($players,null,'id')[$pid]??null;
  if(!$candidate)throw new DomainException('Футболист недоступен.');$name='Премия · '.$candidate['name'];$subject=$pid;
 }elseif($action==='purchase'){
  $product=$args['product']??null;$p=is_string($product)?($w['shop'][$product]??null):null;
  if(!$p||!kf_staff_offer_available($p)||($args['expectedPrice']??null)!==$p['price'])throw new DomainException('Товар или цена изменились.');
  $profile=kf_staff_candidate($w,$id,$p,$args['candidate']??null);
  unset($args['candidate']);
  if($profile!==null)$args['staffProfile']=$profile;
  $name=kf_staff_product_title($p);$subject=$product;
 }elseif($action==='medical'){
  kf_medical_offer_price($w,$id,$args+['expectedPrice'=>null]);
  $name='Врач';$subject=KF_DOCTOR;
 }elseif($action==='train'){
  $scope=$args['scope']??null;$skill=$args['skill']??null;
  if(!is_string($scope)||!is_string($skill)||($args['mode']??null)!=='buy')throw new DomainException('Выберите занятие в магазине.');
  $subject=$scope.'-'.$skill;$name=$scope==='team'?'Командная тренировка':'Индивидуальная тренировка';
 }elseif($action==='human-listing-buy'){
  $ref=$args['id']??null;$listing=is_string($ref)?($w['outgoingListings'][$ref]??null):null;
  if(!$listing||$listing['status']!=='open'||($args['price']??null)!==($listing['fixedPrice']??kf_human_listing_price($w,$listing)))throw new DomainException('Объявление или цена изменились.');
  $name=$listing['player']['name'];$subject=$listing['player']['id'];$loan=$listing['mode']==='loan';
 }else{
  $player=$args['player']??null;$seller=$args['seller']??null;
  if(!is_string($player)||strlen($player)>150||!is_int($args['price']??null))throw new DomainException('Выберите футболиста из рынка.');
  if(in_array($action,['transfer-request','market-negotiate','player-rent'],true)){
   if(!is_string($seller))throw new DomainException('Клуб продавца не найден.');
   $name=kf_market_player($w,$seller,$player)['name'];
  }else{
   $mode=$action==='market-free-sign'?'free':'world';
   $pool=$mode==='free'?kf_free_catalog($w):array_merge(kf_star_catalog($w),kf_world_prospects($w));foreach($pool as $listing){$candidate=$listing['player']??$listing;if($candidate['id']===$player){$name=$candidate['name'];break;}}
   if($name==='')throw new DomainException('Футболист больше недоступен.');
  }
  $subject=$player;$loan=$action==='player-rent';
 }
 $deal=['action'=>$action,'args'=>$args,'loan'=>$loan,'subject'=>($kind==='market'?'player':$action).':'.$subject];
 $trial=$w;
 // Validate the request on a disposable copy, not against the coach's club funds.
 if($coachRequest)$trial['wallets'][$id]=100000000;
 $validationBalance=kf_balance($trial,$id);
 kf_board_deal_execute($trial,$id,$deal);
 if(isset($args['staffProfile']))$deal['staffProfile']=$args['staffProfile'];
 if($kind==='market'){
  $candidate=null;
  if($action==='human-listing-buy')$candidate=$listing['player'];
  elseif(!empty($seller))$candidate=kf_market_player($w,$seller,$subject);
  else foreach(kf_roster($trial,$id) as $p)if($p['id']===$subject){$candidate=$p;break;}
  if($candidate)$deal['profile']=kf_approval_player($candidate);
 }
 $amount=$validationBalance-kf_balance($trial,$id);
 if(in_array($action,['transfer-request','market-negotiate'],true)&&($w['clubs'][$args['seller']]['owner']??null)!==null)$amount=$args['price'];
 return [$deal,$name.(isset($args['quantity'])&&$args['quantity']>1?' × '.$args['quantity']:'').' · '.$amount.' KC'.($loan?' · аренда':''),$deal['subject']];
}
function kf_board_request(array &$w,string $id,string $uid,array $v): string {
 if(kf_mine($w,$uid)!==$id||!empty($w['clubs'][$id]['bankrupt']))throw new DomainException('Клуб недоступен.');
 $from=kf_user_role($w,$id,$uid);$to=$v['to']??null;$kind=$v['kind']??null;$reason=$v['reason']??'';
 if(($v['action']??null)==='hotel-buy'&&($from!=='manager'||$to!=='president'))throw new DomainException('Попросить президента о покупке гостиницы может только менеджер.');
 if(!is_string($to)||!is_string($kind)||!isset(kf_board_options($from,$to)[$kind])||!is_string($reason)||strlen($reason)>1200)throw new DomainException('Недопустимый запрос.');
 $day=kf_clock($w);$data=[];$amount=0;$title=kf_board_options($from,$to)[$kind];$detail='';
 $purchase=in_array($kind,['shop','market','scout-shop','business','outgoing-loan','outgoing-sale'],true);$subject=null;
 if($purchase){[$data,$detail,$subject]=kf_board_deal($w,$id,$kind,$v,$from==='coach');if($data['loan']&&$kind==='market')$title='Арендовать футболиста';$title=match($data['action']){'academy-hire'=>'Нанять специалиста академии','scout-send'=>'Отправить скаута','scout-sign'=>'Подписать футболиста U19','player-bonus'=>'Премировать футболиста',default=>$title};}
 elseif($kind==='manager-promotion'){kf_manager_promotion_validate($w,$uid,$id,$v['price']??null);$data=['price'=>KF_MANAGER_PROMOTION_PRICE];$detail=KF_MANAGER_PROMOTION_PRICE.' личных ед. после согласования';}
 elseif($kind==='player'){$pid=$v['player']??null;$mode=$v['market']??null;if(!is_string($pid)||strlen($pid)>150||!is_string($mode))throw new DomainException('Выберите футболиста.');$x=kf_board_player($w,$id,$mode,$pid);$amount=(int)$x['price'];if(($v['price']??null)!==$amount)throw new DomainException('Цена изменилась. Выберите футболиста заново.');$data=['player'=>$pid,'market'=>$mode,'price'=>$amount,'club'=>$x['club'],'marketMode'=>$x['marketMode']];$detail=$x['player']['name'].' · '.$amount.' KC';}
 elseif($kind==='training'){$amount=kf_training_catalog($w)['team-session']['price'];$data=['price'=>$amount];$detail='1 командное занятие · '.$amount.' KC';}
 elseif($kind==='medical'){$amount=kf_medical_offer_price($w,$id,['staff'=>$v['staff']??null,'mode'=>'hire']+array_intersect_key($v,['expectedPrice'=>true]));$data=['staff'=>KF_DOCTOR,'price'=>$amount];$detail='Врач · '.$amount.' KC';}
 elseif($kind==='budget'){$amount=kf_int($v['amount']??null,100,500);$data=['amount'=>$amount];$detail=$amount.' KC';}
 elseif($kind==='salary'){$percent=kf_int($v['percent']??null,5,20);$data=['percent'=>$percent];$detail='+'.$percent.'% к зарплате за матч';if(($w['boardSalary'][$uid]??0)===$w['season'])throw new DomainException('Зарплата уже пересмотрена в этом сезоне.');}
 $items=$w['boardRequests'][$id]??[];$active=0;foreach($items as $old){if($old['sender']!==$uid)continue;$medical=$kind==='medical'||($data['action']??null)==='medical';$same=$medical?($old['kind']==='medical'||($old['data']['action']??null)==='medical'):($purchase?($old['data']['subject']??null)===$subject:$old['kind']===$kind);if($purchase&&($data['action']??null)==='scout-send')$same=false;if($old['status']==='pending'){$active++;if($same)throw new DomainException('Такой запрос уже рассматривается.');}if($same&&$old['day']>$day-3)throw new DomainException('Повторный запрос доступен через три игровых дня.');}if($active>=4)throw new DomainException('Не более четырёх открытых запросов.');
 if($purchase&&($data['action']??null)==='scout-send'){
  $tier=$data['args']['tier'];$owner=$w['clubs'][$id]['owner'];
  $missions=$w['scoutMissions'][$owner]??[];$modern=isset($data['args']['ratingBand']);
  $pending=array_filter($items,fn($q)=>$q['status']==='pending'&&($q['data']['action']??null)==='scout-send');
  $tierPending=count(array_filter($pending,fn($q)=>($q['data']['args']['tier']??null)===$tier));
  $slots=kf_scout_slots($w,$id,$missions);
  if(count($pending)>=$slots['free']||(!$modern&&$tierPending+kf_scout_assigned($w,$id,$tier,$missions)>=kf_scout_count($w,$id,$tier)))throw new DomainException('Все скауты уже заняты или запрошены.');
 }
 $recipient=kf_board_person($w,$id,$to);$key=bin2hex(random_bytes(12));$due=$day+1+($purchase?kf_rand($w['seed'].'|board|'.$key,2):0);
 $q=['id'=>$key,'owner'=>$w['clubs'][$id]['owner'],'sender'=>$uid,'from'=>$from,'to'=>$to,'decisionRole'=>$to,'recipient'=>$recipient['identity'],'kind'=>$kind,'title'=>$title,'detail'=>$detail,'reason'=>trim($reason),'data'=>$data,'day'=>$day,'due'=>$due,'expires'=>$day+($purchase?3:7),'status'=>'pending','result'=>''];
 $items[$key]=$q;foreach($items as $k=>$old)if(count($items)>80&&$old['status']!=='pending')unset($items[$k]);$w['boardRequests'][$id]=$items;
 kf_board_mail($w,$id,$recipient['uid'],'board-in-'.$key,'Запрос · '.$title,kf_board_roles()[$from].': '.$detail.' '.trim($reason).' Решение в разделе «Руководство клуба».');
 return $key;
}
function kf_board_apply(array &$w,string $id,array $q,string $reply): string {
 $kind=$q['kind'];$d=$q['data'];$sender=$q['sender'];$owner=(string)$w['clubs'][$id]['owner'];$president=kf_board_person($w,$id,'president');$virtual=$president['uid']===null;
 if($kind==='manager-promotion'){
  if($q['decisionRole']!=='president')throw new DomainException('Назначение согласует президент.');
  kf_manager_promotion_buy($w,$sender,$id,$d['price']);
  return 'Ты стал менеджером клуба.';
 }
 if($kind==='business'){
  if($q['decisionRole']!=='president'||(($d['action']??'')==='hotel-buy'&&$q['from']!=='manager'))throw new DomainException('Недопустимая заявка на покупку бизнеса.');
  return kf_board_deal_execute($w,$id,$d);
 }
 if($kind==='market'&&empty($d['loan'])&&in_array($d['action'],['prospect-buy','market-free-sign','market-negotiate','transfer-request','human-listing-buy'],true)&&!isset($w['clubs'][$d['args']['seller']??'']['owner'])){
  kf_contract_request($w,$id,$d['action'],$d['args'],true);
  return 'Трансфер одобрен. Открой «Трансферы → Контракты» и подпиши договор.';
 }
 if(in_array($kind,['shop','market','scout-shop','outgoing-loan','outgoing-sale'],true))return kf_board_deal_execute($w,$id,$d,true);
 if(in_array($kind,['player','training','medical'],true)&&kf_club_live($w,$id))throw new DomainException('Идёт матч. Отправьте запрос после завершения.');
 if($kind==='training'){if(kf_training_catalog($w)['team-session']['price']!==$d['price'])throw new DomainException('Стоимость занятия изменилась.');kf_training($w,$id,['mode'=>'buy','scope'=>'team','skill'=>'session','expectedPrice'=>$d['price']]);return 'Куплено одно командное занятие. Оно доступно в тренировочном центре.';}
 if($kind==='medical'){
  $v=['staff'=>$d['staff'],'mode'=>'hire','expectedPrice'=>$d['price']];
  if(kf_profession($w,$id)!=='coach'&&!empty($w['contractWorkflow'])){kf_contract_request($w,$id,'medical',$v,false,true);return 'Согласовано. Контракт врача появится в разделе контрактов.';}
  kf_medical($w,$id,$v,false,true);return 'Врач принят в штат.';
 }
 if($kind==='player'){$x=kf_board_player($w,$id,$d['market'],$d['player']);if($x['price']!==$d['price']||$x['club']!==$d['club']||$x['marketMode']!==$d['marketMode'])throw new DomainException('Условия трансфера изменились.');$v=['player'=>$d['player'],'price'=>$d['price']];$action=$x['marketMode']==='free'?'market-free-sign':'prospect-buy';if($x['club']!==null){$action='transfer-request';$v['seller']=$x['club'];if(($w['clubs'][$x['club']]['owner']??null)!==null){kf_transfer_request($w,$owner,$v);return 'Предложение направлено клубу продавца.';}}
 if(kf_profession($w,$id)!=='coach'&&!empty($w['contractWorkflow'])){kf_contract_request($w,$id,$action,$v);return 'Трансфер согласован. Переговоры начаты, контракт требует подписания.';}kf_contract_execute($w,$id,$owner,$action,$v);return 'Футболист подписан и добавлен в состав.';}
 if($kind==='budget'){$amount=$d['amount'];if(kf_balance($w,$id)+$amount>100000000)throw new DomainException('Лимит клубного бюджета.');if($virtual){$used=(int)($w['boardReserve'][$id][$w['season']]??0);if($used+$amount>1000)throw new DomainException('Резерв президента на этот сезон исчерпан.');if(kf_balance($w,$id)>1500)throw new DomainException('Текущий бюджет достаточен.');$w['boardReserve'][$id][$w['season']]=$used+$amount;}else{$rate=max(1,(int)kf_economy($w)['salaryPerKC']);$cost=$amount*$rate;if(($w['managers'][$owner]['wallet']??0)<$cost)throw new DomainException('Недостаточно личных средств президента.');$w['managers'][$owner]['wallet']-=$cost;}$w['wallets'][$id]=kf_balance($w,$id)+$amount;kf_audit($w,'board-funding',$id,'Финансирование президентом',$amount);return 'Бюджет клуба пополнен на '.$amount.' KC.';}
 if($kind==='salary'){if(($w['boardSalary'][$sender]??0)===$w['season']||empty($w['managers'][$sender]['contract']))throw new DomainException('Пересмотр зарплаты недоступен.');$p=&$w['managers'][$sender];$job=kf_employee($w,$id,$sender);$old=$job?(int)$job['salaryKC']:(int)$p['contract']['salary'];$new=min(10000,max($old+1,(int)ceil($old*(100+$d['percent'])/100)));if($new<=$old)throw new DomainException('Достигнут лимит зарплаты.');$kc=$job?$new:(int)ceil($new/max(1,kf_economy($w)['salaryPerKC']));if(kf_balance($w,$id)<3*$kc)throw new DomainException('Бюджет не покрывает три выплаты по новой ставке.');if($job){$w['employees'][$id][$job['role']]['salaryKC']=$new;$p['contract']['salary']=$new*kf_economy($w)['salaryPerKC'];}else $p['contract']['salary']=$new;$w['boardSalary'][$sender]=$w['season'];return 'Новая зарплата за матч: '.$new.($job?' KC.':' ед.').' Действует по текущему контракту.';}
 if(trim($reply)!=='')return trim($reply);
 if($kind==='budget-report')return 'Текущий бюджет: '.kf_balance($w,$id).' KC. Финансовые операции доступны в профиле клуба.';
 $ps=kf_roster($w,$id);$mean=$ps?(int)round(array_sum(array_column($ps,'rating'))/count($ps)):0;
 if($kind==='squad-report')return 'Основа: '.count($ps).' футболистов, средний рейтинг '.$mean.'. Травмированных: '.count(array_filter($ps,fn($p)=>kf_injured($w,$id,$p['id']))).'.';
 if($kind==='youth-plan')return 'В U19 '.count(kf_youth_roster($w,$id)).' футболистов. Рекомендуется следить за потенциалом и готовностью к переводу в основу.';
 if($kind==='training-plan')return 'Рекомендуется использовать предматчевые занятия и учитывать усталость. Тренировки проводятся через тренировочный центр.';
 return 'Предложение принято к рассмотрению. Конкретные трансферы оформляются отдельно.';
}
function kf_board_finish(array &$w,string $id,string $key,bool $accept,string $reply=''): void {
 $q=$w['boardRequests'][$id][$key];if($q['status']!=='pending')throw new DomainException('Запрос уже рассмотрен.');
 if(!$accept){$q['status']='declined';$q['result']=trim($reply)!==''?trim($reply):'Запрос отклонён.';}
 elseif($q['decisionRole']==='manager'&&in_array($q['kind'],['player','training','medical','salary'],true)){$p=kf_board_person($w,$id,'president');$q['decisionRole']='president';$q['recipient']=$p['identity'];$q['due']=kf_clock($w)+1;$q['expires']=kf_clock($w)+7;$q['result']='Согласовано менеджером. Передано президенту.';$w['boardRequests'][$id][$key]=$q;kf_board_mail($w,$id,$p['uid'],'board-forward-'.$key,'Согласование · '.$q['title'],$q['detail'].' · запрос тренера согласован менеджером. Откройте руководство клуба.');return;}
 elseif($q['decisionRole']==='manager'&&$q['from']!=='president'&&!in_array($q['data']['action']??null,['scout-send','academy-hire'],true)&&in_array($q['kind'],['shop','market','scout-shop','outgoing-loan','outgoing-sale'],true)&&($p=kf_board_person($w,$id,'president'))['uid']!==null){$q['decisionRole']='president';$q['recipient']=$p['identity'];$q['result']='Согласовано менеджером. Передано президенту.';$w['boardRequests'][$id][$key]=$q;kf_board_mail($w,$id,$p['uid'],'board-forward-'.$key,'Согласование · '.$q['title'],$q['detail'].' · решение в разделе «Руководство клуба».');return;}
 else{try{$trial=$w;$q['result']=kf_board_apply($trial,$id,$q,$reply);$w=$trial;$q['status']='approved';}catch(DomainException $e){$q['status']='failed';$q['result']=$e->getMessage();}}
 $q['resolvedDay']=kf_clock($w);$w['boardRequests'][$id][$key]=$q;kf_board_mail($w,$id,$q['sender'],'board-result-'.$key,'Ответ руководства · '.$q['title'],$q['result']);kf_audit($w,'board-request',$id,$q['title'].' · '.$q['status']);
}
function kf_board_reply(array &$w,string $id,string $uid,array $v): void {
 $key=$v['id']??null;$accept=$v['accept']??null;$reply=$v['reply']??'';$q=is_string($key)?($w['boardRequests'][$id][$key]??null):null;
 if(!$q||$q['status']!=='pending'||!is_bool($accept)||!is_string($reply)||strlen($reply)>1200||$q['expires']<=kf_clock($w)||!kf_board_valid($w,$id,$q)||kf_board_person($w,$id,$q['decisionRole'])['uid']!==$uid||$q['sender']===$uid)throw new DomainException('Запрос недоступен или нет полномочий.');
 kf_board_finish($w,$id,$key,$accept,$reply);
 foreach(['board-in-','board-forward-'] as $prefix)kf_manager_mail_update($w,$uid,'manager-read',['id'=>$prefix.$key]);
}
function kf_board_tick(array &$w): bool {
 $changed=false;$day=kf_clock($w);
 foreach($w['boardRequests']??[] as $id=>$items)foreach($items as $key=>$q){if($q['status']!=='pending')continue;if($q['expires']<=$day||!kf_board_valid($w,$id,$q)){$w['boardRequests'][$id][$key]['status']='expired';$w['boardRequests'][$id][$key]['result']='Срок истёк или состав руководства изменился.';$changed=true;continue;}if($q['due']<=$day&&kf_board_person($w,$id,$q['decisionRole'])['uid']===null){kf_board_finish($w,$id,$key,true);$changed=true;}}
 return $changed;
}
function kf_board_remove(array &$w,string $id,string $uid,array $v): void {
 $ref=$v['id']??null;if(!is_string($ref)||$ref==='')throw new DomainException('Выберите запрос.');
 foreach($w['boardRequests'][$id]??[] as $key=>$q){
  if($ref!=='all'&&$ref!==$key)continue;
  if($q['sender']!==$uid&&$q['recipient']!=='user:'.$uid)continue;
  if($q['status']==='pending'){
   if($ref==='all'||$q['sender']!==$uid)continue;
   $w['boardRequests'][$id][$key]['status']='cancelled';
   $w['boardRequests'][$id][$key]['result']='Запрос отозван отправителем.';
  }
  $w['boardRequests'][$id][$key]['hidden'][$uid]=true;
 }
}
function kf_board_public(array $w,?string $uid,?PDO $db=null,?array $staff=null): array {
 $id=kf_mine($w,$uid);if(!$id||$uid===null)return [];$from=kf_user_role($w,$id,$uid);$people=[];
 $staff=$staff??kf_staff_dev_public($w,$id,$uid,$db);
 foreach(kf_board_roles() as $role=>$label){
  if($role===$from)continue;$p=kf_board_person($w,$id,$role);$human=$p['uid']!==null;$staffRole=match($role){'manager'=>'club-manager','coach'=>'coach-main',default=>'president'};
  $profile=$staff[$staffRole]['profile']??null;$acting=$profile===null&&!$human;
  if($profile===null){$fallback=$p['profile']??[];$profile=['identity'=>kf_staff_profile_npc_bio($w,$id,$staffRole,$fallback),'human'=>false,'self'=>false,'level'=>null,'xp'=>null,'xpNext'=>null,'maxLevel'=>null,'totalXP'=>null,'attributes'=>[],'source'=>'acting'];}
  $person=$profile['identity'];$name=trim(implode(' ',array_filter([$person['name'],$person['surname']])));
  $flat=['name'=>$name!==''?$name:'Сотрудник клуба','age'=>$person['age'],'country'=>$person['country'],'avatar'=>$person['avatar'],'birthplace'=>$person['birthplace'],'skills'=>array_column($profile['attributes'],'value','key'),'tier'=>$human?kf_career_rank(max(0,(int)($profile['totalXP']??0)-($role==='coach'?100:0))):($p['profile']['tier']??'red')];
  $people[]=['role'=>$role,'label'=>$label,'human'=>$human,'acting'=>$acting,'profile'=>$profile+$flat,'options'=>kf_board_options($from,$role)];
 }
 $requests=[];
 foreach($w['boardRequests'][$id]??[] as $q){
  if(!empty($q['hidden'][$uid]))continue;
  $incoming=$q['decisionRole']===$from&&$q['recipient']==='user:'.$uid;$outgoing=$q['sender']===$uid;
  if(!$incoming&&!$outgoing)continue;
  $q['incoming']=$incoming;$q['outgoing']=$outgoing;
  $q['canReply']=$incoming&&$q['status']==='pending'&&$q['expires']>kf_clock($w)&&kf_board_valid($w,$id,$q);
  if($q['status']==='approved'&&$q['owner']===$w['clubs'][$id]['owner']){
   $service=kf_purchase_style($w,$q['data']);
   if($service!==null&&($service==='rename'?$from==='president':$outgoing))$q['service']=$service;
  }
  foreach(['profile','staffProfile'] as $field)if(isset($q['data'][$field]))$q[$field]=$q['data'][$field];
  unset($q['sender'],$q['owner'],$q['recipient'],$q['data'],$q['hidden']);$requests[]=$q;
 }
 return ['people'=>$people,'requests'=>$requests,'role'=>$from,'virtualReserve'=>$from!=='coach'&&kf_board_person($w,$id,'president')['uid']===null?max(0,1000-(int)($w['boardReserve'][$id][$w['season']]??0)):null];
}

function kf_coach_paid_action(string $action,array $v): bool {
 return in_array($action,['purchase','medical','scout-hire','scout-send','scout-sign','stadium-buy','hotel-buy','transfer-request','market-negotiate','prospect-buy','market-free-sign','player-rent','human-listing-buy','market-auction','market-exchange','market-exchange-reply'],true)||($action==='train'&&($v['mode']??'')==='buy')||($action==='player-settle'&&($v['mode']??'')==='bonus');
}
function kf_employee_guard(array $w,string $id,string $uid,string $action,array $v): void {
 $role=kf_user_role($w,$id,$uid);
 $movement=in_array($action,['youth-promote','youth-return','player-position','reserve-move'],true);
 if($movement&&$role==='coach'){
  $sides=match($action){'reserve-move'=>[false],'player-position'=>[($v['youth']??false)===true],default=>[false,true]};
  foreach($sides as $youth)if(kf_tactics_locked($w,$id,$youth))throw new DomainException('Руководство должно поручить тренеру управление этим составом.');
  return;
 }
 if(($action==='tactics'||$movement)&&kf_tactic_editor($w,$id,$uid))return;
 if($role==='coach'&&kf_coach_paid_action($action,$v))throw new DomainException('Расходы клуба согласует менеджер или президент.');
 if(in_array($role,['president','manager','coach'],true)&&kf_specialist_action($w,$action,$v))return;
 $sport=['ready','live-adjust','tactics','train','youth-promote','youth-return','youth-graduate','reserve-move'];$common=['manager-read','manager-mail-remove','leave','salary-exchange','scout-send','scout-contact','scout-sign','scout-decline'];if(kf_employee($w,$id,$uid)){
 if(in_array($action,$common,true))return;
 if($role==='coach'&&in_array($action,$sport,true))return;
 if($role==='manager'&&in_array($action,['purchase','medical','scout-hire','market-free-sign','prospect-buy','player-rent','human-listing-buy','transfer-request','market-negotiate','outgoing-list','train'],true)&&($action!=='train'||($v['mode']??'')==='buy'))return;
 throw new DomainException('Операция не входит в полномочия твоей должности.');
 }
 if(isset($w['employees'][$id]['coach'])&&in_array($action,$sport,true)&&!($action==='train'&&($v['mode']??'')==='buy'))throw new DomainException('Спортивными решениями управляет нанятый тренер.');
 kf_career_guard($w,$id,$action,$v);
}
function kf_employee_propose(array &$w,string $id,string $uid,string $action,array $v): void {
 if(($w['employees'][$id]['manager']['uid']??null)!==$uid)throw new DomainException('Только менеджер отправляет предложение.');
 if(in_array($action,['transfer-request','market-negotiate'],true)&&(!is_string($v['seller']??null)||($w['clubs'][$v['seller']]['owner']??null)!==null))throw new DomainException('Переговоры с другим живым клубом оформляет президент.');
 $key=kf_contract_request($w,$id,$action,$v);$w['pendingContracts'][$id][$key]['requestedBy']=$uid;kf_calendar_mail($w,$id,'employee-proposal-'.$key,'Предложение менеджера','Подготовлен контракт. Решение и оплата — только после подписи президента.');
}
function kf_bank_takeover(array &$w,string $id,string $uid): void {
 $debt=array_sum(array_column($w['employees'][$id]??[],'arrears'));
 $name=$w['clubs'][$id]['name'];
 $w['bankruptcies'][]=['club'=>$id,'name'=>$name,'season'=>$w['season'],'round'=>$w['round'],'day'=>kf_clock($w),'debt'=>$debt,'balance'=>kf_balance($w,$id)];
 $w['bankruptcies']=array_slice($w['bankruptcies'],-200);
 kf_audit($w,'bankruptcy',$id,'Клуб перешёл банку · задолженность '.$debt.' KC');
 kf_release_manager($w,$uid,false);
 $w['clubs'][$id]['bankOwned']=true;
 unset($w['clubs'][$id]['bankrupt'],$w['foundedBackups'][$id]);
 $w['bankRestart'][$uid]=['club'=>$id,'season'=>$w['season'],'day'=>kf_clock($w)];
 kf_manager_mail($w,$uid,'bankruptcy-'.$id.'-'.$w['season'].'-'.kf_clock($w),'Клуб перешёл банку',
  '«'.$name.'» продолжает чемпионат с прежним составом и результатами. Личный счёт и опыт сохранены. Через профиль можно создать клуб в низшем дивизионе без требования к личному балансу.');
}
function kf_bankruptcy(array &$w,string $id,string $uid,array $v): void {
 if(!kf_owner_president($w,$id,$uid)||($v['confirm']??null)!=='BANKRUPTCY'||kf_club_live($w,$id))throw new DomainException('Требуется подтверждение президента после матча.');
 $debt=array_sum(array_column($w['employees'][$id]??[],'arrears'));
 if(kf_balance($w,$id)>0&&$debt<=kf_balance($w,$id))throw new DomainException('Банкротство доступно при исчерпании бюджета или непокрытой задолженности.');
 kf_bank_takeover($w,$id,$uid);
}
function kf_bank_legacy(array &$w): bool {
 $changed=false;
 // Retire any short-lived 1.0.216 schedules without extra debits or seizures.
 if(isset($w['bankLoans'])){
  foreach($w['bankLoans'] as $id=>$item){
   $w['retiredBankAgreements'][$item['id']]=['club'=>$id,'record'=>$item];
   kf_calendar_mail($w,$id,'bank-closed-'.$item['id'],'График платежей отменён','Клубные кредиты отключены. Новых списаний по договору не будет.');
  }
  unset($w['bankLoans']);$changed=true;
 }
 foreach($w['clubs'] as $id=>$club)if(!empty($club['bankrupt'])&&$club['owner']===null){
  unset($w['clubs'][$id]['bankrupt']);$w['clubs'][$id]['bankOwned']=true;$changed=true;
 }
 return $changed;
}
function kf_bank_restart(array $w,?string $uid): ?array {
 if($uid===null||!isset($w['bankRestart'][$uid])||kf_mine($w,$uid)!==null)return null;
 $previous=$w['bankRestart'][$uid]['club'];$best=null;$slot=null;
 foreach(kf_rows($w,kf_max_division($w)) as $row){
  $id=$row['id'];$c=$w['clubs'][$id];
  if($id===$previous||$c['owner']!==null||!empty($c['bankOwned'])||!empty($c['bankrupt'])||!empty($w['employees'][$id])||
     kf_loan_involved($w,$id)||kf_club_live($w,$id))continue;
  $score=[$row['pts'],$row['gf']-$row['ga'],$row['gf']];
  if($best!==null&&$score>$best)continue;
  if($best===null||$score<$best||kf_lineup_rating($w,$id)<kf_lineup_rating($w,$slot)){$slot=$id;$best=$score;}
 }
 return ['previous'=>$previous,'slot'=>$slot];
}

function kf_profession(array $w,string $id): string {return !empty($w['clubs'][$id]['president'])?'president':($w['clubs'][$id]['profession']??'manager');}
function kf_career_rank(int $xp): string {return $xp>=900?'platinum':($xp>=500?'gold':($xp>=200?'silver':'red'));}
function kf_staff_characteristics(string $role,int $level,string $seed,array $stored=[]): array {
 $base=[1=>45,2=>63,3=>80,4=>94][$level]??45;
 $aliases=$role==='coach'?['preparation'=>'fitness','youth'=>'development','analysis'=>'selection']:['budget'=>'finance','reputation'=>'planning'];
 $skills=[];
 foreach(kf_xp_keys($role) as $key){
  $old=$stored[$key]??$stored[$aliases[$key]??'']??null;
  $skills[$key]=$old??max(20,min(99,$base+kf_rand($seed.$key,17)-8));
 }
 return $skills;
}
function kf_as_coach(array $coach,int $level,string $seed): array {
 $profile=$coach['profile']??[];
 $coach['profile']['skills']=kf_staff_characteristics('coach',$level,$profile['id']??$seed,$profile['skills']??[]);
 return $coach;
}
function kf_staff_candidates(array $w,string $id,array $p): array {
 $type=$p['type'];if(!in_array($type,['club-manager','coach-main','coach-youth','coach-keeper','coach-reserve'],true))return [];$tier=$p['tier'];$level=($type==='club-manager'?kf_staff_catalog():kf_coach_catalog(substr($type,6)))[$tier]['level']??1;
 $names=[['RU','Россия','Александр Волков'],['RU','Россия','Магомед Алиев'],['GE','Грузия','Георгий Мгеладзе'],['AZ','Азербайджан','Эльчин Мамедов'],['KZ','Казахстан','Арман Садыков'],['BR','Бразилия','Рафаэл Силва'],['ES','Испания','Даниэль Гарсия'],['DE','Германия','Феликс Вебер'],['IT','Италия','Марко Риччи'],['PT','Португалия','Мигел Сантуш'],['AR','Аргентина','Матео Ромеро'],['FR','Франция','Лоран Дюбуа']];
 $division=$w['clubs'][$id]['level'];$seed=$w['seed'].'|staff|'.$id.'|'.$p['id'].'|'.$w['season'];$byCountry=array_column($division>=4?array_slice($names,0,5):$names,null,0);$pool=array_map(fn($country)=>$byCountry[$country],kf_shuffle(array_keys($byCountry),$seed));$out=[];
 foreach(array_slice($pool,0,$division<=3?3:2) as $i=>[$country,$nation,$name]){$key=substr(hash('sha256',$seed.'|'.$i),0,24);$skills=kf_staff_characteristics($type==='club-manager'?'manager':'coach',$tier==='green'?3:$level,$key);$out[]=['id'=>$key,'name'=>$name,'country'=>$country,'nationality'=>$nation,'avatar'=>'manager-'.(1+kf_rand($key.'avatar',16)),'age'=>30+kf_rand($key.'age',29),'tier'=>$tier,'skills'=>$skills];$n=array_key_last($out);$out[$n]['birthplace']=kf_staff_profile_npc_bio($w,$id,$type,$out[$n])['birthplace'];}return $out;
}
function kf_staff_candidate(array $w,string $id,array $p,$choice=null): ?array {$list=kf_staff_candidates($w,$id,$p);if(!$list)return null;if($choice===null)return $list[0];foreach($list as $candidate)if(is_string($choice)&&$candidate['id']===$choice)return $candidate;throw new DomainException('Кандидат изменился. Обнови список.');}
function kf_staff_profile_assign(array &$w,string $id,array $p,array $profile): void {if($p['type']==='club-manager')$w['clubs'][$id]['clubManager']['profile']=$profile;elseif(in_array($p['type'],['coach-main','coach-youth','coach-keeper','coach-reserve'],true))$w['clubs'][$id]['coaches'][substr($p['type'],6)]['profile']=$profile;}
function kf_specialty_level(array $profile,string $role): int {
 kf_specialty_migrate($profile);
 return 1+intdiv(max(0,(int)($profile['specialties'][$role]['xp']??0)),100);
}
function kf_career_start_divisions(array $w): array {
 $values=$w['coachStartDivisions']??[kf_max_division($w)];$out=[];
 if(is_array($values))foreach($values as $value){$level=is_int($value)?$value:(is_string($value)&&ctype_digit($value)?(int)$value:0);if($level>=1&&$level<=kf_max_division($w))$out[]=$level;}
 $out=array_values(array_unique($out));sort($out);return array_key_exists('coachStartDivisions',$w)?$out:($out?:[kf_max_division($w)]);
}
function kf_career_start_leagues(array $w): array {
 $values=$w['coachStartLeagues']??[];$out=[];
 if(is_array($values))foreach($values as $id)if(is_string($id)&&($w['extraTournaments'][$id]['format']??null)==='league'&&empty($w['extraTournaments'][$id]['cancelled']))$out[]=$id;
 return array_values(array_unique($out));
}
function kf_career_start_club_allowed(array $w,string $id): bool {
 $club=$w['clubs'][$id]??null;if(!$club||!empty($club['bankrupt'])||!empty($club['bankOwned']))return false;
 $leagues=kf_career_start_leagues($w);
 if(!empty($club['customLeagueOnly']))return in_array((string)($club['customLeagueId']??''),$leagues,true);
 if(in_array((int)$club['level'],kf_career_start_divisions($w),true))return true;
 foreach($leagues as $league)if(in_array($id,$w['extraTournaments'][$league]['participants']??[],true))return true;
 return false;
}
function kf_career_divisions(array $w,?string $uid,string $role='coach'): array {
 $level=kf_specialty_level($w['managers'][$uid]??[],$role);
 $max=kf_max_division($w);$best=match(true){$level>=15=>1,$level>=10=>2,$level>=6=>3,$level>=3=>4,$level>=2=>5,default=>$max};
 return range($max,$best);
}
function kf_career_division_require(array $w,string $uid,string $id,string $role='coach'): void {
 if(!isset($w['clubs'][$id]))throw new DomainException('Клуб не найден.');
 if($role==='coach'&&!kf_had_club($w,$uid)){if(!kf_career_start_club_allowed($w,$id))throw new DomainException('Этот клуб не входит в список лиг, доступных для начала карьеры.');return;}
 if(!empty($w['clubs'][$id]['customLeagueOnly'])||!in_array((int)$w['clubs'][$id]['level'],kf_career_divisions($w,$uid,$role),true))throw new DomainException('Этот дивизион пока недоступен для выбранной должности.');
}
function kf_career_claim(array &$w,string $uid,string $id,string $role='coach',?array $weeklyOffer=null): void {
 if(!in_array($role,['coach','manager'],true))throw new DomainException('Недопустимая должность.');
 if(!$weeklyOffer)kf_career_division_require($w,$uid,$id,$role);
 kf_claim($w,$uid,$id,$role,$weeklyOffer);
 if(empty($w['managers'][$uid]['contract'])){kf_manager_ensure($w,$uid);kf_contract($w,$uid,$id,0,false,$weeklyOffer);}
 $position=$role==='coach'?'главным тренером':'менеджером';
 $key=$role.'-start-'.$id.'-'.$w['season'].'-'.kf_clock($w);
 kf_manager_mail($w,$uid,$key,'Назначение '.$position.' · '.$w['clubs'][$id]['name'],'Вы назначены '.$position.' клуба «'.$w['clubs'][$id]['name'].'».',['appointmentRole'=>$role,'appointmentClub'=>$id]);
}
function kf_career_promotion(array &$w,string $uid,string $id): void {$p=&$w['managers'][$uid];if(kf_profession($w,$id)!=='coach'||empty($p['promotion'])||$p['promotion']['club']!==$id)throw new DomainException('Предложения о повышении нет.');$w['clubs'][$id]['profession']='manager';unset($p['promotion']);kf_contract($w,$uid,$id);kf_calendar_mail($w,$id,'promotion-'.$id.'-'.$w['season'],'Повышение','Ты стал менеджером клуба. Открыты трансферы, найм персонала и покупка президентства.');}
const KF_MANAGER_PROMOTION_PRICE=1500;
function kf_manager_promotion_validate(array $w,string $uid,string $id,mixed $price): void {
 if(kf_mine($w,$uid)!==$id||kf_user_role($w,$id,$uid)!=='coach'||isset($w['employees'][$id]['manager'])||!empty($w['clubs'][$id]['bankrupt']))throw new DomainException('Должность менеджера недоступна.');
 if($price!==KF_MANAGER_PROMOTION_PRICE)throw new DomainException('Стоимость назначения изменилась.');
 if(($w['managers'][$uid]['wallet']??0)<$price)throw new DomainException('Недостаточно личных средств.');
}
function kf_manager_promotion_buy(array &$w,string $uid,string $id,mixed $price): void {
 kf_manager_promotion_validate($w,$uid,$id,$price);
 if(kf_club_live($w,$id))throw new DomainException('Сначала дождись завершения матча.');
 if(($w['clubs'][$id]['owner']??null)===$uid){
  $w['clubs'][$id]['profession']='manager';kf_contract($w,$uid,$id);
 }else{
  $job=$w['employees'][$id]['coach'];$job['role']='manager';
  $w['employees'][$id]['manager']=$job;unset($w['employees'][$id]['coach']);
  $w['managers'][$uid]['contract']['assignedTask']=kf_staff_task($w,$id,'manager');$w['managers'][$uid]['contract']['profession']='manager';kf_specialty_appointment($w,$uid,$id,'manager');
  foreach($w['employmentOffers']??[] as $key=>$offer)if($offer['club']===$id&&$offer['role']==='manager'&&$offer['status']==='pending')$w['employmentOffers'][$key]['status']='closed';
 }
 $w['managers'][$uid]['wallet']-=$price;unset($w['managers'][$uid]['promotion']);
 kf_audit($w,'career-promotion',$id,'Назначение менеджером');
 kf_manager_mail($w,$uid,'paid-manager-'.$id.'-'.$w['season'],'Назначение менеджером','Теперь ты менеджер клуба. Стоимость назначения · '.$price.' личных ед.');
}
function kf_career_offer(array &$w,string $uid,string $id): void {$p=&$w['managers'][$uid];if(kf_profession($w,$id)!=='coach'||!empty($p['promotion'])||($p['careerWins'][$id]??0)<5||($p['xp']??0)<200)return;$p['promotion']=['club'=>$id,'season'=>$w['season']];kf_calendar_mail($w,$id,'promotion-offer-'.$id.'-'.$w['season'],'Президент предлагает повышение','Ты выполнил спортивные задачи. Прими предложение стать менеджером в профиле.');}
function kf_career_guard(array $w,string $id,string $action,array $v): void {if(kf_profession($w,$id)!=='coach')return;if($action==='contract-sign'&&is_string($v['id']??null)&&!empty($w['pendingContracts'][$id][$v['id']]['approved']))return;$allowed=['ready','live-adjust','tactics','train','manager-read','manager-mail-remove','leave','salary-exchange','career-promote','friendly-request','friendly-reply','youth-promote','youth-return','youth-graduate','reserve-move','scout-send','scout-contact','scout-sign','scout-decline'];if(!in_array($action,$allowed,true))throw new DomainException('Эта операция доступна менеджеру или президенту клуба.');}
function kf_career_finance(array &$w,string $id): void {if(kf_balance($w,$id)>0&&array_sum(array_column($w['employees'][$id]??[],'arrears'))<=kf_balance($w,$id))return;$uid=$w['clubs'][$id]['owner']??null;if($uid===null)return;$p=&$w['managers'][$uid];if(!empty($p['financialWarning'])&&$p['financialWarning']['club']===$id)return;$p['financialWarning']=['club'=>$id,'day'=>kf_clock($w)];kf_calendar_mail($w,$id,'financial-warning-'.$id.'-'.$w['season'].'-'.kf_clock($w),'Финансовый кризис',kf_is_president($w,$id)?'Бюджет исчерпан. Можно пополнить баланс или завершить управление клубом.':'Бюджет исчерпан. Президент клуба предлагает расторгнуть контракт или дождаться пополнения.');}
function kf_is_president(array $w,string $id): bool {return ($w['clubs'][$id]['owner']??null)!==null&&($w['clubs'][$id]['president']??false)===true;}
function kf_president_price(array $w): int {return (int)(kf_economy($w)['presidentPrice']??2000);}
function kf_become_president(array &$w,string $id,array $v): void {if(($w['clubs'][$id]['owner']??null)===null||kf_is_president($w,$id)||kf_profession($w,$id)==='coach')throw new DomainException('Президентство доступно после повышения до менеджера.');$price=kf_president_price($w);if(($v['price']??null)!==$price)throw new DomainException('Цена изменилась. Обнови профиль.');kf_spend($w,$id,$price,'Президент клуба');$w['clubs'][$id]['president']=true;$w['clubs'][$id]['profession']='president';$uid=$w['clubs'][$id]['owner'];kf_specialty_appointment($w,$uid,$id,'president');kf_calendar_mail($w,$id,'president-'.$id.'-'.$w['season'].'-'.$w['serial'],'Президент клуба','Теперь клуб под твоим постоянным управлением.');}
function kf_staff_toggle(array &$w,string $id,array $v): void {if(!kf_is_president($w,$id)||!isset($w['clubs'][$id]['clubManager'])||!is_bool($v['enabled']??null))throw new DomainException('Менеджер недоступен.');$w['clubs'][$id]['clubManager']['enabled']=$v['enabled'];}
function kf_add_club_specialists(array &$w): void {
 foreach(kf_coach_catalog('reserve') as $tier=>$item){
  $id='coach-reserve-'.$tier;
  $w['shop'][$id]??=$item+['id'=>$id,'type'=>'coach-reserve','tier'=>$tier,'active'=>true,'stock'=>null];
 }
 foreach(['red'=>[280,'Снижает агрессию на 1 перед официальным матчем.'],'gold'=>[780,'Снижает агрессию на 3 перед официальным матчем. Вместе с Red эффект применяется сразу при найме второго.']] as $tier=>[$price,$text]){
  $id='psychologist-'.$tier;
  $w['shop'][$id]??=['id'=>$id,'type'=>'psychologist','tier'=>$tier,'name'=>'Психолог','description'=>$text,'price'=>$price,'active'=>true,'stock'=>null];
 }
}
function kf_psychology_session(array &$w,string $club,bool $youth,int $amount): bool {
 $roster=$youth?kf_youth_roster($w,$club):kf_roster($w,$club);
 $changed=false;
 foreach($roster as &$p){
  $aggression=kf_aggression($p);
  if(!$aggression)continue;
  $original=$p['aggressionBeforePsychology']??$aggression;
  $reduced=max((int)ceil($original*.55),$aggression-$amount);
  if($reduced===$aggression)continue;
  $p['aggressionBeforePsychology']=$original;$p['aggression']=$reduced;$changed=true;
 }
 unset($p);
 if($changed)kf_save_roster($w,$club,$roster,$youth);
 return $changed;
}
function kf_psychology_prepare(array &$w,string $club,bool $youth,string $key): void {
 $staff=$w['clubs'][$club]['psychologists']??[];
 $amount=(int)!empty($staff['red'])+3*(int)!empty($staff['gold']);
 $team=$youth?'youth':'main';$day=kf_clock($w);
 if(!$amount||($w['clubs'][$club]['psychologyDay'][$team]??null)===$day)return;
 $bonus=kf_staff_dev_bonuses($w,$club,'psychologist')['aggression'];
 if(kf_psychology_session($w,$club,$youth,$amount+$bonus))kf_staff_dev_work($w,$club,'psychologist','session:'.$day.':'.$team,6);
 $w['clubs'][$club]['psychologyDay'][$team]=$day;
}
const KF_MAIN_SQUAD_SIZE=23;
function kf_staff_growth(array $w,string $id): int {
 $c=$w['clubs'][$id]??[];$staff=$w['employees'][$id]??[];
 if(empty($c['owner']))return 1;
 $role=kf_profession($w,$id);
 if($role!=='manager'&&empty($staff['manager'])&&empty($c['clubManager']))return 1;
 if($role!=='coach'&&empty($staff['coach'])&&empty($c['coaches']['main']))return 1;
 foreach(['youth','keeper','reserve'] as $slot)if(empty($c['coaches'][$slot]))return 1;
 return !empty($c['psychologists']['red'])||!empty($c['psychologists']['gold'])?2:1;
}
function kf_reserve_players(array $w,string $id): array {
 $squad=kf_roster($w,$id);
 $selected=array_fill_keys($w['reserveSelection'][$id]??[],true);
 $reserve=[];$pool=[];
 foreach($squad as $p){if(isset($selected[$p['id']]))$reserve[]=$p;else $pool[]=$p;}
 $extra=count($pool)-KF_MAIN_SQUAD_SIZE;if($extra<=0)return $reserve;
 $xi=array_fill_keys($w['tactics'][$id]['lineup']??[],true);
 $positions=array_count_values(array_column($pool,'position'));
 $overflow=array_fill_keys(array_column(array_slice($pool,KF_MAIN_SQUAD_SIZE),'id'),true);
 usort($pool,fn($a,$b)=>(isset($xi[$a['id']])<=>isset($xi[$b['id']]))?:(isset($overflow[$b['id']])<=>isset($overflow[$a['id']]))?:($a['rating']<=>$b['rating'])?:strcmp($a['id'],$b['id']));
 foreach($pool as $p){
  $role=$p['position'];if($positions[$role]<=['ВРТ'=>1,'ЗАЩ'=>4,'ПЗ'=>4,'НАП'=>2][$role])continue;
  $reserve[]=$p;$positions[$role]--;if(--$extra===0)break;
 }
 return $reserve;
}
function kf_reserve_move(array &$w,string $id,string $uid,array $v): void {
 $pid=$v['player']??null;$to=$v['to']??null;
 if(!is_string($pid)||!in_array($to,['main','reserve'],true)||($v['club']??$id)!==$id)throw new DomainException('Некорректный перевод.');
 if(kf_club_live($w,$id))throw new DomainException('Дождись завершения матча.');
 $squad=kf_roster($w,$id);$p=array_column($squad,null,'id')[$pid]??null;
 if(!$p||kf_loaned($w,$pid)||kf_market_locked($w,$pid))throw new DomainException('Игрок недоступен для перевода.');
 $reserve=array_column(kf_reserve_players($w,$id),'id');$in=in_array($pid,$reserve,true);
 if(($to==='reserve')===$in)throw new DomainException('Футболист уже в выбранной команде.');
 if($to==='main'&&count($squad)-count($reserve)>=KF_MAIN_SQUAD_SIZE){
  $swap=$v['swap']??null;
  if(!is_string($swap)||in_array($swap,$reserve,true))throw new DomainException('Выбери футболиста основы для обмена с резервом.');
  $trial=$w;$trial['reserveSelection'][$id]=$reserve;
  kf_reserve_move($trial,$id,$uid,['player'=>$swap,'to'=>'reserve']);
  kf_reserve_move($trial,$id,$uid,['player'=>$pid,'to'=>'main']);
  $w=$trial;return;
 }
 $cfg=$w['tactics'][$id]??[];$line=$cfg['lineup']??[];$starter=array_search($pid,$line,true);
 if($to==='reserve'){
  if($starter!==false&&kf_tactics_locked($w,$id,false)&&!kf_tactic_editor($w,$id,$uid))throw new DomainException('Состав утверждён президентом.');
  $main=array_values(array_filter($squad,fn($q)=>!in_array($q['id'],$reserve,true)));
  if(!kf_can_sell($main,$p))throw new DomainException('Сохрани в основе не менее 18 футболистов и минимум по позициям.');
  $reserve[]=$pid;
 }else $reserve=array_values(array_diff($reserve,[$pid]));
 $w['reserveSelection'][$id]=$reserve;
 if($to==='reserve'&&$starter!==false){
  $role=kf_formation_roles($cfg['formation']??'4-4-2')[$starter]??$p['position'];
  $pool=array_values(array_filter(kf_active_roster($w,$id),fn($q)=>!in_array($q['id'],$line,true)&&kf_match_available($w,$id,$q['id'])));
  usort($pool,fn($a,$b)=>(($b['position']===$role)<=>($a['position']===$role))?:(kf_position_rating($b,$role)<=>kf_position_rating($a,$role)));
  if($pool)$line[$starter]=$pool[0]['id'];else $line=[];
  $w['tactics'][$id]['lineup']=$line;
 }
 kf_audit($w,'reserve-move',$id,$p['name'].' · '.$to);
}
function kf_reserve_prepare(array &$w,string $id,string $key): void {
 if(empty($w['clubs'][$id]['coaches']['reserve']['enabled']))return;
 $coach=&$w['clubs'][$id]['coaches']['reserve'];
 if(empty($coach['enabled'])||($coach['last']['main']??null)===$key)return;
 $coach['last']['main']=$key;$reserve=kf_reserve_players($w,$id);
 $boost=kf_staff_dev_bonuses($w,$id,'coach-reserve');
 $limit=($coach['tier']==='gold'?3:1)+$boost['extraPlayer'];
 if(!$reserve)return;
 $roster=kf_roster($w,$id);$indices=array_flip(array_column($roster,'id'));$players=[];
 foreach($reserve as $p){
  if(count($players)>=$limit)break;
  if(kf_injured($w,$id,$p['id'])||kf_fatigue($w,$p['id'])>=60)continue;
  $skill=['ВРТ'=>'keeping','ЗАЩ'=>'defense','ПЗ'=>'passing','НАП'=>'attack'][$p['position']];
  if($p['skills'][$skill]>=min(99,$p['potential']))continue;
  $extra=kf_rand($key.'|reserve|'.$p['id'],100)<$boost['extraGainChance']?1:0;
  $p['skills'][$skill]=min(99,$p['potential'],$p['skills'][$skill]+kf_staff_growth($w,$id)+$extra);
  $p['rating']=min($p['potential'],max($p['rating'],kf_roster_rating($p)));
  $roster[$indices[$p['id']]]=$p;$players[]=$p['name'];
 }
 if($players){kf_save_roster($w,$id,$roster);kf_staff_dev_work($w,$id,'coach-reserve','prepare:'.$key,6);}
 $coach['report']=['day'=>kf_clock($w),'team'=>'reserve','training'=>(bool)$players,'players'=>$players,'growth'=>kf_staff_growth($w,$id),'sessions'=>count($players)];
}
function kf_manager_assignment(array &$w,string $club,string $uid,array $v): void {
 if(!kf_owner_president($w,$club,$uid))throw new DomainException('Поручение выдаёт президент.');
 if(isset($w['employees'][$club]['manager'])||empty($w['clubs'][$club]['clubManager']['enabled']))throw new DomainException('Для автопоручений нужен нанятый менеджер.');
 if(kf_club_live($w,$club))throw new DomainException('Дождись завершения матча.');
 $task=$v['task']??null;$day=kf_clock($w);
 if($task==='finance'){
  $s=kf_finance_summary($w,$club);
  $income=(int)($s['incomeTotal']??array_sum($s['income']));
  $cost=(int)($s['expenseTotal']??array_sum($s['expenses']));
  kf_calendar_mail($w,$club,'manager-finance-'.$club.'-'.$day,'Финансовый отчёт менеджера',"Бюджет клуба: ".kf_balance($w,$club)." KC.\nДоходы за сезон: ".$income." KC.\nРасходы за сезон: ".$cost." KC.");
  kf_staff_dev_work($w,$club,'club-manager','finance:'.$day,4);
  return;
 }
 if($task!=='recruit'||!in_array($v['position']??null,['ВРТ','ЗАЩ','ПЗ','НАП'],true))throw new DomainException('Выбери поручение и позицию.');
 $min=kf_int($v['minimum']??null,25,99);$budget=kf_int($v['budget']??null,1,min(1000000,max(1,kf_balance($w,$club))));
 $position=$v['position'];$choices=[];
 foreach(kf_market_catalog($w,$club,'world',10) as $x){
  $p=$x['player'];if(!empty($x['available'])&&$p['position']===$position&&$p['rating']>=$min&&$x['price']<=$budget)$choices[]=$x;
 }
 // The manager can propose a better fit within the president's constraints.
 // No automatic signing, repricing or match modifier.
 $skills=kf_delegated_manager($w,$club);
 $analysis=(($skills['scouting']??0)+($skills['personnel']??0))/200;
 $economy=($skills['budget']??0)/100;
 $score=static function($x)use($analysis,$economy,$budget){
  $player=$x['player'];$ceiling=max(0,$player['potential']-$player['rating']);
  return $player['rating']+.12*$analysis*min(25,$ceiling)-2*$economy*$x['price']/max(1,$budget);
 };
 usort($choices,fn($a,$b)=>$score($b)<=>$score($a)?:$a['price']<=>$b['price']?:strcmp($a['player']['id'],$b['player']['id']));
 if(!$choices)throw new DomainException('По заданным параметрам нет игроков. Измени рейтинг или бюджет.');
 $x=$choices[0];$p=$x['player'];
 $extra=kf_staff_dev_bonuses($w,$club,'club-manager')['alternatives'];
 $alternatives=$extra?array_map(static fn(array $a):string=>$a['player']['name'].' ('.$a['player']['rating'].', '.$a['price'].' KC)',array_slice($choices,1,$extra)):[];
 $note='Поручение президента · '.$position.' · рейтинг от '.$min.' · бюджет до '.$budget.' KC';
 if($alternatives)$note.=' · Другие варианты: '.implode(', ',$alternatives);
 kf_staff_request_add($w,$club,'buy',['player'=>$p['id'],'mode'=>$x['marketMode'],'profile'=>kf_approval_player($p)],$p['name'],$x['price'],$note);
 kf_staff_dev_work($w,$club,'club-manager','recruit:'.$day,6);
}
function kf_approval_player(array $p): array {
 return array_intersect_key($p,array_flip(['id','name','position','positionDetail','rating','potential','age','country','skills']));
}
function kf_staff_request_public(array $w,string $id,array $q): array {
 $data=$q['data'];$q['profile']=$data['profile']??null;
 if(!$q['profile']&&in_array($q['kind'],['buy','sell'],true)&&isset($data['player'])){
  $players=$q['kind']==='sell'?kf_roster($w,$id):array_column(kf_market_catalog($w,$id,'world',10),'player');
  foreach($players as $p)if($p['id']===$data['player']){$q['profile']=kf_approval_player($p);break;}
 }
 if(isset($data['product'],$w['shop'][$data['product']])){
  $p=$w['shop'][$data['product']];$q['staffProfile']=kf_staff_candidate($w,$id,$p);
 }
 unset($q['owner'],$q['data'],$q['nextNotify']);return $q;
}


function kf_add_keeper_products(array &$w): void {
 foreach(kf_coach_catalog('keeper') as $tier=>$item){
  $id='coach-keeper-'.$tier;
  $w['shop'][$id]??=['id'=>$id,'type'=>'coach-keeper','tier'=>$tier,'name'=>$item['name'],'description'=>$item['description'],'price'=>$item['price'],'active'=>true,'stock'=>null];
 }
}
function kf_can_dismiss_staff(array $w,string $id,string $uid,string $kind,string $slot): bool {
 if(kf_mine($w,$uid)!==$id)return false;
 $role=kf_user_role($w,$id,$uid);
 if($kind==='manager')return kf_owner_president($w,$id,$uid)&&$slot==='manager';
 if($kind==='coach'&&$slot==='main')return !isset($w['employees'][$id]['coach'])&&(kf_owner_president($w,$id,$uid)||($role==='manager'&&($w['clubs'][$id]['owner']??null)===$uid));
 if($kind==='coach'&&in_array($slot,['youth','keeper','reserve'],true)||$kind==='psychologist'&&in_array($slot,['red','gold'],true))return in_array($role,['president','manager','coach'],true);
 if($kind==='medical'&&$slot===KF_DOCTOR||$kind==='scout'&&isset(kf_scout_tiers($w)[$slot]))return in_array($role,['president','manager'],true);
 return false;
}
function kf_staff_dismiss(array &$w,string $id,string $uid,array $v): void {
 $kind=$v['kind']??null;$slot=$v['slot']??null;
 if(!is_string($kind)||!is_string($slot)||($v['confirm']??null)!==true||!kf_can_dismiss_staff($w,$id,$uid,$kind,$slot))throw new DomainException('Нет полномочий или подтверждения увольнения.');
 if(kf_club_live($w,$id))throw new DomainException('Сначала заверши текущий матч.');
 $c=&$w['clubs'][$id];$label='';
 if($kind==='manager'&&isset($c['clubManager'])){
  $label='Менеджер';unset($c['clubManager']);kf_staff_dev_reset($w,$id,'club-manager');
  foreach($w['staffRequests'][$id]??[] as $key=>$q)if($q['status']==='pending')$w['staffRequests'][$id][$key]['status']='declined';
 }elseif($kind==='coach'&&isset($c['coaches'][$slot])){
  $label=kf_staff_label(KF_STAFF_ROLES['coach-'.$slot],$c['coaches'][$slot]['tier']??'');unset($c['coaches'][$slot],$w['tacticProposals'][$id][$slot]);kf_staff_dev_reset($w,$id,'coach-'.$slot);
 }elseif($kind==='psychologist'&&!empty($c['psychologists'][$slot])){
  unset($c['psychologists'][$slot]);if(empty($c['psychologists']))kf_staff_dev_reset($w,$id,'psychologist');$label=kf_staff_label('Психолог',$slot);
 }elseif($kind==='medical'&&kf_has_doctor($w['medicalStaff'][$id]??[])){
  // Do not make a player already cleared by the historic full staff injured again.
  if(kf_medical_full($w['medicalStaff'][$id])){
   $day=kf_clock($w);
   foreach($w['injuries'][$id]??[] as $pid=>$injury)if(empty($injury['rehab'])&&($injury['until']??0)>$day)$w['injuries'][$id][$pid]['until']=$day;
  }
  $w['medicalStaff'][$id]=array_values(array_diff($w['medicalStaff'][$id],array_keys(KF_MEDICS)));kf_staff_dev_reset($w,$id,'surgeon');$label='Врач';
 }elseif($kind==='scout'&&!empty($w['scoutStaff'][$id][$slot])){
  $count=kf_scout_count($w,$id,$slot);if($count>1)$w['scoutStaff'][$id][$slot]=$count-1;else unset($w['scoutStaff'][$id][$slot]);kf_staff_scout_sync($w,$id,$slot);$label=kf_scout_label(kf_scout_tiers($w)[$slot]);
  // An expedition already paid for finishes; its reports and daily dispatch limit stay intact.
 }else throw new DomainException('Специалист уже не работает в клубе.');
 unset($c);
 kf_audit($w,'staff-dismiss',$id,$label,0);
 kf_calendar_mail($w,$id,'staff-dismiss-'.$kind.'-'.$slot.'-'.bin2hex(random_bytes(8)),'Сотрудник уволен',$label.' · Должность освобождена.');
}
function kf_specialist_action(array $w,string $action,array $v): bool {
 if($action==='coach-toggle')return in_array($v['team']??null,['keeper','youth','reserve'],true);
 return $action==='purchase'&&is_string($v['product']??null)&&in_array($w['shop'][$v['product']]['type']??null,['coach-keeper','coach-youth','coach-reserve','psychologist'],true);
}
function kf_specialist_hire(array &$w,string $id,string $uid,array $v): void {
 if(!in_array(kf_user_role($w,$id,$uid),['coach','manager','president'],true)||!kf_specialist_action($w,'purchase',$v))throw new DomainException('Специалист недоступен.');
 $p=$w['shop'][$v['product']];
 if(!kf_staff_offer_available($p))throw new DomainException('Этот вариант больше не продаётся. Обнови магазин.');
 if(($v['expectedPrice']??null)!==$p['price'])throw new DomainException('Цена изменилась. Обнови магазин.');
 foreach($w['pendingContracts'][$id]??[] as $q)if(kf_contract_active($q)&&$q['key']==='staff:'.$p['type'])throw new DomainException('Уже идут переговоры с тренером.');
 $candidate=kf_staff_candidate($w,$id,$p,$v['candidate']??null);
 kf_contract_execute($w,$id,$uid,'purchase',['product'=>$p['id'],'expectedPrice'=>$p['price'],'quantity'=>kf_shop_quantity($p,$v),'staffProfile'=>$candidate]);
 if($p['type']==='psychologist')return;
 kf_calendar_mail($w,$id,'specialist-'.$id.'-'.$p['id'].'-'.kf_clock($w),'Тренер приступил к работе',$candidate['name'].' · '.$p['name'].' · '.$p['price'].' KC');
}
// One specialist session per fixture and squad, independent of the head coach.
function kf_keeper_prepare(array &$w,string $id,bool $youth,string $key): void {
 $staff=$w['clubs'][$id]['coaches']['keeper']??null;$team=$youth?'youth':'main';
 if(empty($staff['enabled'])||empty($w['clubs'][$id]['owner'])||($staff['last'][$team]??null)===$key||kf_club_live($w,$id))return;
 $level=kf_coach_catalog('keeper')[$staff['tier']]['level']??0;if(!$level)return;
 $record=&$w['clubs'][$id]['coaches']['keeper'];$record['last'][$team]=$key;
 $ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);$pool=[];
 foreach($ps as $i=>$p)if($p['position']==='ВРТ'&&!kf_injured($w,$id,$p['id'])&&$p['skills']['keeping']<min(99,$p['potential']))$pool[]=$i;
 if(!$pool)return;
 usort($pool,fn($a,$b)=>$ps[$a]['skills']['keeping']<=>$ps[$b]['skills']['keeping']);
 $names=[];$stock=(int)(kf_training_inventory($w,$id)['player-keeping']??0);
 $chance=kf_staff_dev_bonuses($w,$id,'coach-keeper')['extraGainChance'];
 foreach(array_slice($pool,0,min($level,$stock)) as $i){
  $extra=kf_rand($key.'|keeper|'.$ps[$i]['id'],100)<$chance?1:0;
  kf_training($w,$id,['youth'=>$youth,'player'=>$ps[$i]['id'],'scope'=>'player','skill'=>'keeping','payment'=>'inventory'],0,['playerGain'=>$extra]);
  $names[]=$ps[$i]['name'];
 }
 if($names)kf_staff_dev_work($w,$id,'coach-keeper','prepare:'.$team.':'.$key,6);
 $record['report']=['day'=>kf_clock($w),'team'=>$team,'training'=>(bool)$names,'players'=>$names,'growth'=>kf_staff_growth($w,$id),'sessions'=>count($names)];
}
function kf_coach_catalog(string $team): array {
 if($team==='reserve')return [
  'red'=>['level'=>1,'name'=>'Тренер резерва','price'=>320,'description'=>'Перед матчем тренирует одного футболиста сверх 23 игроков основы.'],
  'gold'=>['level'=>3,'name'=>'Тренер резерва','price'=>850,'description'=>'Перед матчем тренирует до трёх футболистов резерва.']
 ];
 if($team==='keeper')return [
  'red'=>['level'=>1,'name'=>'Тренер вратарей','price'=>350,'description'=>'Перед матчем основы или U19 расходует одно занятие «Вратарские навыки» на здорового вратаря.'],
  'green'=>['level'=>2,'name'=>'Тренер вратарей','price'=>850,'description'=>'Тренирует до двух здоровых вратарей перед матчем. На каждого нужно одно занятие «Вратарские навыки».']
 ];
 if($team==='youth')return ['red'=>['level'=>1,'name'=>'Тренер U19','price'=>250,'description'=>'Подбор состава, базовая подготовка и развитие молодых игроков.'],'green'=>['level'=>2,'name'=>'Тренер U19','price'=>650,'description'=>'Учитывает усталость и потенциал, развивает перспективных игроков, регулирует нагрузку.']];
 return ['red'=>['level'=>1,'name'=>'Главный тренер','price'=>400,'description'=>'Подбирает здоровых игроков, тренирует команду, до 1 замены в перерыве.'],'silver'=>['level'=>2,'name'=>'Главный тренер','price'=>850,'description'=>'Учитывает усталость, готовит команду и делает до 2 замен.'],'gold'=>['level'=>3,'name'=>'Главный тренер','price'=>1700,'description'=>'Тактика под соперника, ротация, до 3 замен в перерыве.'],'platinum'=>['level'=>4,'name'=>'Главный тренер','price'=>3200,'description'=>'Продвинутый подбор состава, контроль нагрузки, до 5 замен и реакция на счёт.']];
}
/* President control is durable, scoped to the current owner and squad. */
function kf_tactic_editor(array $w,string $id,string $uid): bool {
 return in_array(kf_user_role($w,$id,$uid),['manager','president'],true);
}
function kf_tactic_policy(array $w,string $id,bool $youth): array {
 $team=$youth?'youth':'main';$p=$w['sportPolicies'][$id][$team]??[];
 if(empty($w['clubs'][$id]['owner'])||!in_array(kf_profession($w,$id),['manager','president'],true))return ['locked'=>false,'revision'=>0];
 if(($p['owner']??null)!==$w['clubs'][$id]['owner'])return ['owner'=>$w['clubs'][$id]['owner'],'locked'=>true,'revision'=>0];
 return $p;
}
function kf_tactics_locked(array $w,string $id,bool $youth=false): bool {return !empty(kf_tactic_policy($w,$id,$youth)['locked']);}
function kf_tactic_policy_save(array &$w,string $id,bool $youth,bool $lock): void {
 $team=$youth?'youth':'main';$old=kf_tactic_policy($w,$id,$youth);
 $w['sportPolicies'][$id][$team]=['owner'=>$w['clubs'][$id]['owner'],'locked'=>$lock,'revision'=>($old['revision']??0)+1];
 unset($w['tacticProposals'][$id][$team]);
}
function kf_tactic_propose(array &$w,string $id,bool $youth,array $v,string $source): bool {
 if(!kf_tactics_locked($w,$id,$youth))return false;
 $team=$youth?'youth':'main';$key=$youth?'youthTactics':'tactics';$trial=$w;kf_set_tactics($trial,$id,$v);$cfg=$trial[$key][$id];
 if($cfg===($w[$key][$id]??[]))return false;
 $policy=kf_tactic_policy($w,$id,$youth);$old=$w['tacticProposals'][$id][$team]??null;
 $signature=hash('sha256',json_encode([$policy['revision'],$cfg,$source]));
 if(($old['signature']??null)===$signature||($source==='ai'&&($old['status']??null)==='pending'))return false;
 $ref=bin2hex(random_bytes(12));$w['tacticProposals'][$id][$team]=['id'=>$ref,'owner'=>$policy['owner'],'revision'=>$policy['revision'],'source'=>$source,'status'=>'pending','day'=>kf_clock($w),'signature'=>$signature,'cfg'=>$cfg];
 kf_calendar_mail($w,$id,'tactic-proposal-'.$ref,'Тренер предлагает изменить тактику',($youth?'U19':'Основной состав').' · решение принимает руководство клуба.');return true;
}
function kf_user_tactics(array &$w,string $id,string $uid,array $v): void {
 $youth=($v['youth']??false)===true;
 if(kf_tactic_editor($w,$id,$uid)){kf_set_tactics($w,$id,$v);kf_tactic_policy_save($w,$id,$youth,($v['lock']??true)!==false);return;}
 if(kf_tactics_locked($w,$id,$youth)){
  if(kf_user_role($w,$id,$uid)!=='coach')throw new DomainException('Тактика закреплена руководством.');
  if(!kf_tactic_propose($w,$id,$youth,$v,$uid))throw new DomainException('Нет новых изменений для согласования.');
  return;
 }
 kf_set_tactics($w,$id,$v);
}
function kf_tactic_control(array &$w,string $id,string $uid,array $v): void {
 if(!kf_tactic_editor($w,$id,$uid)||kf_club_live($w,$id))throw new DomainException('Решение принимает президент или менеджер вне матча.');
 $youth=($v['youth']??false)===true;$team=$youth?'youth':'main';$mode=$v['mode']??null;
 if(in_array($mode,['delegate','lock'],true)){kf_tactic_policy_save($w,$id,$youth,$mode==='lock');return;}
 $p=$w['tacticProposals'][$id][$team]??null;$policy=kf_tactic_policy($w,$id,$youth);
 if(!in_array($mode,['approve','reject'],true)||!$p||$p['id']!==($v['id']??null)||$p['status']!=='pending'||$p['owner']!==($policy['owner']??null)||$p['revision']!==$policy['revision']||empty($policy['locked']))throw new DomainException('Предложение устарело.');
 if($mode==='reject'){$w['tacticProposals'][$id][$team]['status']='rejected';return;}
 if($p['source']==='ai'){if(!kf_sport_staff($w,$id,$youth))throw new DomainException('Тренер больше не работает.');}
 elseif(($w['employees'][$id]['coach']['uid']??null)!==$p['source'])throw new DomainException('Тренер больше не работает.');
 kf_set_tactics($w,$id,$p['cfg']+['youth'=>$youth]);kf_tactic_policy_save($w,$id,$youth,true);
}
function kf_sport_goals(): array {return ['promotion'=>'Выйти в дивизион выше','title'=>'Стать чемпионом дивизиона','top3'=>'Войти в тройку лидеров','top8'=>'Войти в первую восьмёрку','survival'=>'Сохранить дивизион','cup'=>'Выиграть Кубок KH','wins'=>'Не менее 15 побед в чемпионате'];}
function kf_sport_goal(array $w,string $id): ?array {
 $g=$w['sportGoals'][$id]??null;return $g&&$g['owner']===($w['clubs'][$id]['owner']??null)?$g:null;
}
function kf_sport_goal_set(array &$w,string $id,string $uid,array $v): void {
 $goal=$v['goal']??null;if(!kf_owner_president($w,$id,$uid)||!is_string($goal)||!isset(kf_sport_goals()[$goal])||($goal==='promotion'&&$w['clubs'][$id]['level']===1))throw new DomainException('Недоступная спортивная цель.');
 $old=kf_sport_goal($w,$id);if(($old['goal']??null)===$goal&&($old['season']??null)===$w['season'])return;
 $w['sportGoals'][$id]=['goal'=>$goal,'season'=>$w['season'],'level'=>$w['clubs'][$id]['level'],'owner'=>$uid,'status'=>'active'];
 $coach=$w['employees'][$id]['coach']['uid']??null;if($coach!==null)kf_manager_mail($w,$coach,'sport-goal-'.$w['season'].'-'.bin2hex(random_bytes(8)),'Новая цель президента',kf_sport_goals()[$goal]);
}
function kf_sport_goal_finish(array &$w,array $tables,array $moves): void {
 foreach($w['sportGoals']??[] as $id=>$g){
  if($g['season']!==$w['season']||$g['status']!=='active'||!kf_sport_goal($w,$id))continue;
  $index=array_search($id,array_column($tables[$g['level']],'id'),true);$rank=$index===false?16:$index+1;$next=$moves[$id]??$g['level'];$wins=$index===false?0:(int)($tables[$g['level']][$index]['w']??0);
  $ok=match($g['goal']){'promotion'=>$next<$g['level'],'title'=>$rank===1,'top3'=>$rank<=3,'top8'=>$rank<=8,'survival'=>$next<=$g['level'],'cup'=>(end($w['cup'])['champion']??null)===$id,'wins'=>$wins>=15,default=>false};
  $w['sportGoals'][$id]['status']=$ok?'achieved':'missed';$w['sportGoals'][$id]['rank']=$rank;$w['sportGoals'][$id]['nextLevel']=$next;$w['sportGoals'][$id]['wins']=$wins;
  if($ok){$coach=$w['employees'][$id]['coach']['uid']??null;$owner=$w['clubs'][$id]['owner']??null;if($coach===null&&$owner!==null&&kf_user_role($w,$id,$owner)==='coach')$coach=$owner;if($coach!==null){kf_manager_ensure($w,$coach);kf_specialty_award($w['managers'][$coach],'coach',50);}}
  kf_calendar_mail($w,$id,'sport-goal-end-'.$w['season'].'-'.$id,'Итоги задачи тренеру',kf_sport_goals()[$g['goal']].' · место '.$rank.' · '.($ok?'Цель выполнена':'Цель не выполнена'));
 }
}
function kf_sport_control_public(array $w,string $id,string $uid): array {
 $policies=[];foreach(['main'=>false,'youth'=>true] as $team=>$youth){$p=kf_tactic_policy($w,$id,$youth);$policies[$team]=['locked'=>$p['locked'],'revision'=>$p['revision']];}
 $proposals=[];if(kf_tactic_editor($w,$id,$uid))foreach($w['tacticProposals'][$id]??[] as $team=>$p){if(($p['owner']??null)!==($w['clubs'][$id]['owner']??null))continue;$proposals[$team]=array_intersect_key($p,array_flip(['id','status','day','cfg']))+['sourceLabel'=>$p['source']==='ai'?'ИИ-тренер':'Главный тренер'];}
 $g=kf_sport_goal($w,$id);if($g)unset($g['owner']);return ['canEdit'=>kf_tactic_editor($w,$id,$uid),'policies'=>$policies,'proposals'=>$proposals,'goal'=>$g,'goals'=>kf_sport_goals()];
}
function kf_task_catalog(): array {return [
 'manager'=>['balanced'=>'Сбалансированное развитие','budget'=>'Экономить бюджет','recruit'=>'Усилить состав','academy'=>'Развивать молодёжь','personnel'=>'Укомплектовать тренерский штаб'],
 'main'=>['balanced'=>'Сбалансированная игра','fitness'=>'Снизить усталость и ротировать состав','attack'=>'Играть на победу / атака','defense'=>'Надёжная оборона','development'=>'Давать шанс молодым игрокам'],
 'youth'=>['balanced'=>'Сбалансированная подготовка U19','fitness'=>'Снизить нагрузку U19','attack'=>'Атакующий футбол U19','defense'=>'Надёжная оборона U19','development'=>'Развивать перспективных игроков U19']
 ];}
function kf_staff_task(array $w,string $id,string $role): string {return $w['clubs'][$id]['staffTasks'][$role]??'balanced';}
function kf_staff_task_set(array &$w,string $id,array $v): void {if(!kf_is_president($w,$id))throw new DomainException('Только президент назначает задачи.');$role=$v['role']??null;$task=$v['task']??null;$catalog=kf_task_catalog();if(!is_string($role)||!is_string($task)||!isset($catalog[$role][$task]))throw new DomainException('Неизвестная задача.');$w['clubs'][$id]['staffTasks'][$role]=$task;$humanRole=$role==='main'?'coach':$role;$job=$w['employees'][$id][$humanRole]??null;if($job){$uid=$job['uid'];$w['managers'][$uid]['contract']['assignedTask']=$task;kf_manager_mail($w,$uid,'assigned-task-'.$role.'-'.bin2hex(random_bytes(8)),'Новая задача президента',$catalog[$role][$task]);}}
function kf_coach_toggle(array &$w,string $id,array $v): void {$team=$v['team']??null;if(($w['clubs'][$id]['owner']??null)===null||!in_array($team,['main','youth','keeper','reserve'],true)||!isset($w['clubs'][$id]['coaches'][$team])||!is_bool($v['enabled']??null))throw new DomainException('Тренер недоступен.');$w['clubs'][$id]['coaches'][$team]['enabled']=$v['enabled'];}
function kf_sport_staff(array $w,string $id,bool $youth): array {
 if(kf_auto_club($w,$id)){
  if($youth)return ['source'=>'ai','level'=>1,'staff'=>kf_as_coach(
   ['last'=>$w['autoCoaches'][$id]['last']??[]],1,$w['seed'].'|ai-youth|'.$id)];
  $level=min(4,1+intdiv($w['clubXP'][$id]??0,300));
  return ['source'=>'ai','level'=>$level,'staff'=>kf_as_coach($w['autoCoaches'][$id]??[],$level,$w['seed'].'|ai-coach|'.$id)];
 }
 if(($w['clubs'][$id]['owner']??null)===null)return [];
 $team=$youth?'youth':'main';$human=kf_profession($w,$id)==='coach'||isset($w['employees'][$id]['coach']);
 if(kf_profession($w,$id)==='coach'||(isset($w['employees'][$id]['coach'])&&!kf_tactics_locked($w,$id,$youth)))return [];
 if($youth&&empty($w['clubs'][$id]['coaches']['youth']['enabled']))return [];
 if($team==='main'&&$human)return [];
 $coach=$w['clubs'][$id]['coaches'][$team]??null;
 if(empty($coach['enabled']))return [];
 $level=kf_coach_catalog($team)[$coach['tier']??'']['level']??0;
 return $level?['source'=>'coach','slot'=>$team,'level'=>$team==='youth'&&$level===2?3:$level,'staff'=>kf_as_coach($coach,$level,$w['seed'].'|'.$id.'|'.$team)]:[];
}
function kf_rotation_weight(int $level): float {
 return [0,.05,.18,.32,.48][min(4,$level)]+.02*max(0,$level-4);
}
function kf_sport_score(array $w,array $p,string $role,int $level,string $task,array $skills=[]): float {$weight=max(0,kf_rotation_weight($level)+($task==='fitness'?.25:0)+(($skills['preparation']??$skills['physical-development']??$skills['training']??$skills['fitness']??60)-60)*.002);return kf_position_rating($p,$role)-($p['position']===$role?0:12)-$weight*kf_fatigue($w,$p['id'])+($task==='development'?(max(0,24-$p['age'])*.7+max(0,$p['potential']-$p['rating'])*.20):0);}
function kf_coach_halftime(array $w,array &$m): void {
 foreach([$m['home'],$m['away']] as $id){$staff=kf_match_automation($w,$id);if(!$staff||isset($m['live']['adjusted'][$id]))continue;$level=$staff['level'];$skills=$staff['skills'];$task=$staff['task'];$line=$m['live']['lineups'][$id]??[];if(count($line)!==11)continue;$initial=$m['live']['initial'][$id];$ps=array_column(kf_roster($w,$id),null,'id');$formation=$m['live']['formations'][$id]??null;$roles=isset(KF_FORMATIONS[$formation??''])?kf_formation_roles($formation):array_map(fn($pid)=>$ps[$pid]['position']??'ПЗ',$line);$limit=[0,1,2,3,5][min(4,$level)];$changes=0;
  $sentOff=array_column(array_filter($m['live']['first']['cards']??[],fn($card)=>$card['club']===$id&&$card['color']==='red'),'playerId');
  $hurt=array_column($m['live']['first']['injuries']??[],'playerId');
  $order=array_keys($line);
  if($hurt)usort($order,fn($i,$j)=>in_array($line[$j],$hurt,true)<=>in_array($line[$i],$hurt,true));
  foreach($order as $i){if($changes>=$limit)break;if(!isset($ps[$line[$i]])||($roles[$i]==='ВРТ'&&!in_array($line[$i],$hurt,true))||in_array($line[$i],$sentOff,true))continue;$p=$ps[$line[$i]];$role=$roles[$i];$pool=array_values(array_filter($ps,fn($q)=>$q['position']===$role&&!in_array($q['id'],$line,true)&&!in_array($q['id'],$initial,true)&&kf_match_available($w,$id,$q['id'])));if(!$pool)continue;usort($pool,fn($a,$b)=>kf_sport_score($w,$b,$role,$level,$task,$skills)<=>kf_sport_score($w,$a,$role,$level,$task,$skills)?:strcmp($a['id'],$b['id']));$best=$pool[0];$score=kf_sport_score($w,$best,$role,$level,$task,$skills)-kf_sport_score($w,$p,$role,$level,$task,$skills);if(in_array($p['id'],$hurt,true)||$score>=1||kf_injured($w,$id,$p['id'])||(kf_fatigue($w,$p['id'])>=55&&$score>=-5)){$line[$i]=$best['id'];$changes++;}}
  if($changes){$m['live']['lineups'][$id]=$line;$m['live']['adjusted'][$id]=['out'=>array_values(array_diff($initial,$line)),'in'=>array_values(array_diff($line,$initial))];}
  if($level>=3){$first=$m['live']['first'];$diff=$id===$m['home']?$first['hg']-$first['ag']:$first['ag']-$first['hg'];$m['styles'][$id]=$task==='defense'?'defense':($task==='attack'?'attack':($diff<0?'attack':($diff>0?'defense':($m['styles'][$id]??'balanced'))));}
 }
}
function kf_staff_prepare(array &$w,string $id,bool $youth,?string $opponent,string $key): void {
 if(kf_club_live($w,$id,$youth))return;
 if(str_ends_with($key,'-prep')||str_ends_with($key,'-live')){
  if(str_ends_with($key,'-prep'))kf_keeper_prepare($w,$id,$youth,$key);
  kf_psychology_prepare($w,$id,$youth,$key);
  if(!$youth)kf_reserve_prepare($w,$id,$key);
 }
 $sport=kf_sport_staff($w,$id,$youth);if(!$sport)return;$staff=$sport['staff'];$level=$sport['level'];$source=$sport['source'];$skills=$staff['profile']['skills']??[];
 $staffRole=$source==='coach'?'coach-'.$sport['slot']:null;
 $development=$staffRole!==null?kf_staff_dev_bonuses($w,$id,$staffRole):[];
 $coach=kf_match_coach($w,$id,$youth?'youth':'main');
 $skills=$coach['skills'];$decisionLevel=max($level,$coach['level']);
 $skills['analysis']=$skills['analysis']??60;
 $team=$youth?'youth':'main';$task=kf_staff_task($w,$id,$team);$goal=kf_sport_goal($w,$id);if(!$youth&&$level>=3&&$task==='balanced'&&($goal['season']??null)===$w['season']&&in_array($goal['goal'],['promotion','title','cup','wins','top3'],true))$task='attack';if(($staff['last'][$team]??null)===$key)return;
 $ps=$youth?kf_youth_roster($w,$id):kf_active_roster($w,$id);$healthy=array_values(array_filter($ps,fn($p)=>!kf_injured($w,$id,$p['id'])));
 if($source==='coach'&&$level>=3&&count($ps)-count($healthy)>=2&&kf_is_president($w,$id)&&str_ends_with($key,'-prep')&&!kf_has_doctor($w['medicalStaff'][$id]??[])){
  $price=kf_economy($w)[KF_DOCTOR];
  if($price<=kf_balance($w,$id))kf_staff_request_add($w,$id,'medical',['staff'=>KF_DOCTOR],'Врач',$price,'Тренер просит нанять врача для восстановления состава.');
 }
 if(count($healthy)<11)return;
 $avg=array_sum(array_map(fn($p)=>kf_fatigue($w,$p['id']),$healthy))/count($healthy);
 $trained=false;$free=kf_free_sessions($w,$id,$team)>0;
 $inventory=(int)(kf_training_inventory($w,$id)['team-session']??0);
 $canTrain=($source==='ai'&&$free&&$avg<42)||$source==='coach'&&($free||($inventory>0&&$avg<=($task==='fitness'?10:($level>=3?25:18))));
 if(str_ends_with($key,'-prep')&&$canTrain){
  try{kf_training($w,$id,['youth'=>$youth,'scope'=>'team','skill'=>'session','payment'=>$free?'free':'inventory'],$level,$development);$trained=true;}catch(DomainException $e){}
  $ps=$youth?kf_youth_roster($w,$id):kf_active_roster($w,$id);$healthy=array_values(array_filter($ps,fn($p)=>!kf_injured($w,$id,$p['id'])));if(count($healthy)<11)return;
 }
 $healthy=array_values(array_filter($healthy,fn($p)=>!kf_suspended($w,$p['id'])));if(count($healthy)<11)return;
 $roles=kf_formation_roles('4-4-2');$line=[];
 $ranked=[];
 foreach(array_unique($roles) as $role){
  $score=[];foreach($healthy as $p)$score[$p['id']]=kf_sport_score($w,$p,$role,$decisionLevel,$task,$skills);
  $order=array_keys($score);usort($order,fn($a,$b)=>$score[$b]<=>$score[$a]?:strcmp($a,$b));$ranked[$role]=$order;
 }
 foreach($roles as $role)foreach($ranked[$role] as $pid)if(!in_array($pid,$line,true)){$line[]=$pid;break;}
 $cfg=$w[$youth?'youthTactics':'tactics'][$id]??[];$style=$cfg['style']??'balanced';$press=$cfg['press']??'normal';$tempo=$cfg['tempo']??'normal';
 if($decisionLevel>=3){$style='balanced';$press=$avg>35?'low':($decisionLevel>=4&&$avg<15?'high':'normal');$tempo=$avg>40?'slow':'normal';}
 // Older low-tier head coaches unlock opponent analysis only after developing the new skill.
 if($opponent!==null&&!$youth&&($decisionLevel>=3||($development['analysis']??0)>=8)){
  $delta=kf_power($w,$id)-kf_power($w,$opponent);$margin=max(4,8-($skills['analysis']-40)*.07);
  $style=$delta>$margin?'attack':($delta<-$margin?'defense':'balanced');
 }
 if($task==='attack')$style='attack';if($task==='defense')$style='defense';if($task==='fitness'){$press='low';$tempo='slow';}$plan=['youth'=>$youth,'lineup'=>$line,'formation'=>'4-4-2','style'=>$style,'press'=>$press,'tempo'=>$tempo];$locked=kf_tactics_locked($w,$id,$youth);if($locked){if(str_ends_with($key,'-prep'))kf_tactic_propose($w,$id,$youth,$plan,'ai');$style=$cfg['style']??'balanced';}else kf_set_tactics($w,$id,$plan);if($source==='ai'){if($trained)kf_auto_count($w,$id,$team);$w['autoCoaches'][$id]['last'][$team]=$key;return;}if($source==='coach')$record=&$w['clubs'][$id]['coaches'][$sport['slot']];else $record=&$w['clubs'][$id]['clubManager'];$record['last'][$team]=$key;$record['report']=['day'=>kf_clock($w),'team'=>$team,'training'=>$trained,'style'=>$style];unset($record);
 if($staffRole!==null&&(str_ends_with($key,'-prep')||str_ends_with($key,'-live')))kf_staff_dev_work($w,$id,$staffRole,'prepare:'.$team.':'.$key,6);
 kf_calendar_mail($w,$id,'staff-'.$key.'-'.$id.'-'.$team,$source==='coach'?'Тренер подготовил состав':'Менеджер подготовил состав',($youth?'U19':'Основа').' · тактика: '.(['balanced'=>'баланс','attack'=>'атака','defense'=>'защита'][$style]??$style).($trained?' · тренировка проведена':''));
}
/* Staff requests: immutable server quotes, explicit president approval and no automatic spending. */
function kf_staff_requests(array $w,string $id): array {if(!kf_is_president($w,$id))return [];$uid=$w['clubs'][$id]['owner'];return array_values(array_filter($w['staffRequests'][$id]??[],fn($q)=>$q['owner']===$uid));}
function kf_staff_request_label(string $kind): string {
 return ['buy'=>'Покупка','sell'=>'Продажа','training'=>'Платная тренировка','hire-main'=>'Найм тренера','hire-youth'=>'Найм тренера U19','medical'=>'Наём врача'][$kind]??'Запрос персонала';
}
function kf_staff_request_add(array &$w,string $id,string $kind,array $data,string $name,int $price,string $reason): void {
 $uid=$w['clubs'][$id]['owner'];$day=kf_clock($w);$items=$w['staffRequests'][$id]??[];
 foreach($items as $q)if($q['owner']===$uid&&$q['kind']===$kind&&($q['status']==='pending'||$q['day']+4>$day)){if(isset($data['profile']))throw new DomainException('По этому поручению недавно уже был подготовлен кандидат.');return;}
 $key=bin2hex(random_bytes(12));$items[$key]=['id'=>$key,'owner'=>$uid,'kind'=>$kind,'data'=>$data,'name'=>$name,'price'=>$price,'reason'=>$reason,'day'=>$day,'expires'=>$day+6,'status'=>'pending','delivery'=>'pending','nextNotify'=>0];
 $w['staffRequests'][$id]=array_slice($items,-40,null,true);$label=kf_staff_request_label($kind);kf_calendar_mail($w,$id,'staff-request-'.$key,'Согласование · '.$label,$name.' · '.$price.' KC. '.$reason.' Открой запросы президента.');
}
function kf_staff_request_tick(array &$w): void {
 $day=kf_clock($w);foreach($w['staffRequests']??[] as $id=>$items)foreach($items as $key=>$q)if($q['status']==='pending'&&($q['expires']<=$day||!kf_is_president($w,$id)||($w['clubs'][$id]['owner']??null)!==$q['owner']))$w['staffRequests'][$id][$key]['status']='expired';
}
function kf_staff_request_reply(array &$w,string $id,array $v): void {
 $key=$v['id']??null;$accept=$v['accept']??null;if(!is_string($key)||!is_bool($accept)||!kf_is_president($w,$id))throw new DomainException('Требуется президент клуба.');
 $q=$w['staffRequests'][$id][$key]??null;if(!$q||$q['owner']!==$w['clubs'][$id]['owner']||$q['status']!=='pending'||$q['expires']<=kf_clock($w))throw new DomainException('Запрос уже недоступен.');
 if(!$accept){$w['staffRequests'][$id][$key]['status']='declined';kf_club_read_mail($w,$id,fn($m)=>$m['id']==='staff-request-'.$key);return;}
 if(kf_club_live($w,$id))throw new DomainException('Сначала заверши текущий матч.');
 $trial=$w;$d=$q['data'];$price=$q['price'];try{
 if($q['kind']==='buy'){if(!empty($w['contractWorkflow']))kf_contract_request($trial,$id,$d['mode']==='free'?'market-free-sign':'prospect-buy',['player'=>$d['player'],'price'=>$price]);elseif($d['mode']==='free')kf_free_sign($trial,$id,['player'=>$d['player'],'price'=>$price]);else kf_market_external_sign($trial,$id,['player'=>$d['player'],'price'=>$price]);}
 elseif($q['kind']==='sell'){$p=kf_market_available($trial,$id,$d['player']);$actual=kf_human_listing_price($trial,['player'=>$p,'mode'=>'sale','term'=>10]);if($actual!==$price)throw new DomainException('Цена игрока изменилась.');kf_outgoing_list($trial,$id,['player'=>$d['player'],'mode'=>'sale','term'=>10]);$listing=array_key_last($trial['outgoingListings']);$trial['outgoingListings'][$listing]['minPrice']=$price;}
 elseif(in_array($q['kind'],['hire-main','hire-youth'],true)){$p=$trial['shop'][$d['product']]??null;$team=$q['kind']==='hire-main'?'main':'youth';if(!$p||$p['type']!=='coach-'.$team||$p['price']!==$price)throw new DomainException('Цена или товар изменились.');if(!empty($w['contractWorkflow']))kf_contract_request($trial,$id,'purchase',['product'=>$d['product'],'expectedPrice'=>$price]);else kf_deliver($trial,$id,$d['product']);}
 elseif($q['kind']==='training'){$healthy=array_values(array_filter(kf_roster($trial,$id),fn($p)=>!kf_injured($trial,$id,$p['id'])));if(!$healthy||array_sum(array_map(fn($p)=>kf_fatigue($trial,$p['id']),$healthy))/count($healthy)>30)throw new DomainException('Футболисты устали.');if(!empty(kf_training_inventory($trial,$id)['team-session'])||kf_free_sessions($trial,$id,'main')>0)throw new DomainException('Уже есть доступная тренировка.');kf_training($trial,$id,$d+['mode'=>'buy','expectedPrice'=>$price]);kf_training($trial,$id,$d+['mode'=>'train','payment'=>'inventory']);}
 elseif($q['kind']==='medical')kf_medical($trial,$id,['staff'=>$d['staff'],'mode'=>'hire','expectedPrice'=>$price],false,true);
 else throw new DomainException('Неизвестный запрос.');
 $trial['staffRequests'][$id][$key]['status']='approved';$w=$trial;
 }catch(DomainException $e){$w['staffRequests'][$id][$key]['status']='failed';$w['staffRequests'][$id][$key]['error']=$e->getMessage();}
 kf_club_read_mail($w,$id,fn($m)=>$m['id']==='staff-request-'.$key);
}
function kf_telegram_config(): array {
 $c=[];try{if(function_exists('kf_config'))$c=kf_config();}catch(Throwable $e){}
 $token=(string)($c['telegram_bot_token']??getenv('KF_TELEGRAM_BOT_TOKEN')?:'');$name=(string)($c['telegram_bot_username']??getenv('KF_TELEGRAM_BOT_USERNAME')?:'');$secret=(string)($c['telegram_webhook_secret']??getenv('KF_TELEGRAM_WEBHOOK_SECRET')?:'');
 return ['token'=>$token,'username'=>$name,'secret'=>$secret,'enabled'=>preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/D',$token)===1&&preg_match('/^[A-Za-z0-9_]{5,32}$/D',$name)===1&&preg_match('/^[A-Za-z0-9_-]{32,256}$/D',$secret)===1];
}
function kf_telegram_public(array $w,?string $uid): array {$c=kf_telegram_config();return ['enabled'=>$c['enabled'],'username'=>$c['enabled']?$c['username']:null,'linked'=>$uid!==null&&!empty($w['telegramLinks'][$uid]['chat'])];}
function kf_telegram_link(array &$w,string $uid,array $v,int $now): void {
 if(($v['unlink']??false)===true){unset($w['telegramLinks'][$uid]);return;}if(!kf_telegram_config()['enabled'])throw new DomainException('Telegram ещё не настроен администратором.');
 $code=$v['code']??null;if(!is_string($code)||!preg_match('/^[a-f0-9]{48}$/D',$code))throw new DomainException('Некорректный код.');
 $w['telegramLinks'][$uid]['hash']=hash('sha256',$code);$w['telegramLinks'][$uid]['expires']=$now+600;
}
function kf_telegram_send(array $cfg,string $chat,string $message): bool {
 if(!$cfg['enabled']||!preg_match('/^[1-9][0-9]{0,19}$/D',$chat))return false;
 $payload=json_encode(['chat_id'=>$chat,'text'=>$message,'reply_markup'=>['inline_keyboard'=>[[['text'=>'Открыть запросы в игре','url'=>'https://football.khaib.ru/online.html?tab=manager&section=approvals']]]]],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 $url='https://api.telegram.org/bot'.$cfg['token'].'/sendMessage';$ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>$payload,'timeout'=>3,'ignore_errors'=>true,'follow_location'=>0]]);
 $raw=@file_get_contents($url,false,$ctx);$res=is_string($raw)?json_decode($raw,true):null;return ($res['ok']??false)===true;
}
function kf_telegram_webhook(): void {
 $cfg=kf_telegram_config();if(!$cfg['enabled']||($_SERVER['REQUEST_METHOD']??'')!=='POST'||!hash_equals($cfg['secret'],(string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']??'')))kf_reply(403,['ok'=>false]);
 $raw=file_get_contents('php://input',false,null,0,65537);if(strlen($raw)>65536)kf_reply(413,['ok'=>false]);$update=json_decode($raw,true,512,JSON_BIGINT_AS_STRING);$m=$update['message']??[];$chat=(string)($m['chat']['id']??'');$text=$m['text']??'';
 if(($m['chat']['type']??'')!=='private'||$chat!==(string)($m['from']['id']??'')||!preg_match('/^[1-9][0-9]{0,19}$/D',$chat)||!is_string($text)||!preg_match('/^\/start ([a-f0-9]{48})$/D',$text,$match))kf_reply(200,['ok'=>true]);
 $db=kf_db();kf_world_schema($db);$db->beginTransaction();$row=kf_world_row($db);$linked=false;if($row){$w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);$hash=hash('sha256',$match[1]);foreach($w['telegramLinks']??[] as $uid=>$link){if(($link['expires']??0)<time()||!hash_equals($link['hash']??'', $hash))continue;$id=kf_mine($w,(string)$uid);if(!$id||!kf_is_president($w,$id))break;foreach($w['telegramLinks'] as $other=>&$old)if((string)$other!==(string)$uid&&($old['chat']??null)===$chat)unset($old['chat']);unset($old);$w['telegramLinks'][$uid]=['chat'=>$chat];$q=$db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1');$q->execute([kf_world_payload($w)]);$linked=true;break;}}$db->commit();if($linked)kf_telegram_send($cfg,$chat,'KHAIB FOOTBALL: Telegram привязан. Запросы менеджера будут приходить сюда; решение принимается в игре.');kf_reply(200,['ok'=>true]);
}
function kf_telegram_dispatch(PDO $db): void {
 $cfg=kf_telegram_config();if(!$cfg['enabled'])return;
 // Claim a notification under the existing world row lock; network I/O happens after commit.
 for($i=0;$i<2;$i++){
  $db->beginTransaction();$row=kf_world_row($db);if(!$row){$db->commit();return;}$w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);$job=null;$now=time();
  foreach($w['staffRequests']??[] as $id=>$items){foreach($items as $key=>$q){$uid=$q['owner'];$chat=$w['telegramLinks'][$uid]['chat']??null;if(!$chat||!kf_is_president($w,$id)||($w['clubs'][$id]['owner']??null)!==$uid||$q['status']!=='pending'||$q['expires']<=kf_clock($w)||$q['delivery']==='sent'||($q['nextNotify']??0)>$now)continue;$job=[$id,$key,$chat,$q,$w['clubs'][$id]['name']];break 2;}}
  if(!$job){$db->commit();return;}[$id,$key,$chat,$q,$club]=$job;$w['staffRequests'][$id][$key]['nextNotify']=$now+120;$write=$db->prepare('UPDATE kf_online_world SET world_json=? WHERE id=1');$write->execute([kf_world_payload($w)]);$db->commit();
  $label=kf_staff_request_label($q['kind']);$ok=kf_telegram_send($cfg,$chat,"KHAIB FOOTBALL · ".$club."\nТребуется решение президента\n".$label.": ".$q['name']."\n".$q['price']." KC\n".$q['reason']);
  if($ok){$db->beginTransaction();$row=kf_world_row($db);if($row){$w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);if(isset($w['staffRequests'][$id][$key])&&($w['telegramLinks'][$q['owner']]['chat']??null)===$chat){$w['staffRequests'][$id][$key]['delivery']='sent';$write=$db->prepare('UPDATE kf_online_world SET world_json=? WHERE id=1');$write->execute([kf_world_payload($w)]);}}$db->commit();}
 }
}
/* Contracts are server-owned offers. No money or roster mutation until signature. */
function kf_contract_active(array $q): bool {return in_array($q['status'],['waiting','ready'],true);}
function kf_contract_direction(array $w,string $club,array $q): array {
 $data=$q['data']??[];
 $sale=$q['action']==='outgoing-sale';
 $listing=in_array($q['action'],['outgoing-sale','human-listing-buy'],true)?($w['outgoingListings'][$data['id']??'']??[]):[];
 $transfer=$q['action']==='accepted-transfer'?($w['transferOffers'][$data['id']??'']??[]):[];
 $kind=$q['kind'];
 $direction=match(true){
  $sale=>($listing['mode']??'sale')==='loan'?'lend':'sell',
  $q['action']==='outgoing-list'=>($data['mode']??'sale')==='loan'?'list-loan':'list-sale',
  $kind==='loan'=>'loan',
  $kind==='buy'=>'buy',
  default=>'staff',
 };
 $other=$sale?($data['buyer']??null):($data['seller']??$listing['seller']??$transfer['seller']??null);
 if($other===$club)$other=null;
 $q['direction']=$direction;
 $q['otherClub']=$other;
 $q['loanDays']=in_array($direction,['loan','lend'],true)?($data['term']??$listing['term']??null):null;
 if(empty($q['playerProfile'])&&isset($listing['player']))$q['playerProfile']=kf_approval_player($listing['player']);
 if(empty($q['playerProfile'])&&isset($q['player'],$other)&&isset($w['clubs'][$other])&&$q['status']==='ready'){
  foreach(kf_roster($w,$other) as $p)if($p['id']===$q['player']){$q['playerProfile']=kf_approval_player($p);break;}
 }
 unset($q['owner'],$q['data'],$q['key'],$q['requestedBy']);
 return $q;
}
function kf_contract_public(array $w,?string $uid): array {
 if($uid===null||!($club=kf_mine($w,$uid)))return [];
 $owns=($w['clubs'][$club]['owner']??null)===$uid;
 $employee=($w['employees'][$club]['manager']['uid']??null)===$uid;
 if(!$owns&&!$employee)return [];
 $rows=[];
 foreach($w['pendingContracts'][$club]??[] as $q){
  if($q['owner']!==($w['clubs'][$club]['owner']??null))continue;
  if($employee&&(!in_array($q['kind'],['buy','loan'],true)||!kf_contract_active($q)))continue;
  $q=kf_contract_direction($w,$club,$q);
  $q['canSign']=$owns&&(kf_profession($w,$club)!=='coach'||!empty($q['approved']));
  $q['canReview']=$employee&&$q['status']==='ready'&&!isset($q['managerReview']);
  $rows[]=$q;
 }
 return $rows;
}
function kf_contract_review(array &$w,string $club,string $uid,array $v): void {
 if(($w['employees'][$club]['manager']['uid']??null)!==$uid)throw new DomainException('Оценку даёт назначенный менеджер.');
 $key=$v['id']??null;$yes=$v['accept']??null;
 if(!is_string($key)||!is_bool($yes))throw new DomainException('Выбери решение по контракту.');
 $q=$w['pendingContracts'][$club][$key]??null;
 if(!$q||$q['owner']!==($w['clubs'][$club]['owner']??null)||$q['status']!=='ready'||$q['expires']<=kf_clock($w)||isset($q['managerReview'])||!in_array($q['kind'],['buy','loan'],true))throw new DomainException('Контракт уже рассмотрен или недоступен.');
 $w['pendingContracts'][$club][$key]['managerReview']=['accept'=>$yes,'day'=>kf_clock($w)];
 kf_calendar_mail($w,$club,'contract-review-'.$key,'Решение менеджера по контракту',$q['name'].($yes?' · рекомендует подписать.':' · рекомендует отказаться.'));
}
function kf_counter_decide(array &$w,string $club,string $uid,array $v): void {
 if(($w['clubs'][$club]['owner']??null)!==$uid||!in_array(kf_user_role($w,$club,$uid),['manager','president'],true))throw new DomainException('Решение принимает руководитель клуба.');
 $pid=$v['player']??null;$accept=$v['accept']??null;
 if(!is_string($pid)||!is_bool($accept))throw new DomainException('Выбери решение по условиям.');
 $row=$w['marketNegotiations'][$club][$pid]??null;
 $terms=kf_market_counter($w,$club,$pid);
 if(!$terms||empty($terms['accepted']))throw new DomainException('Условия устарели.');
 foreach($w['pendingContracts'][$club]??[] as $q)if(($q['player']??null)===$pid&&kf_contract_active($q))throw new DomainException('Контракт уже подготовлен. Открой его для решения.');
 foreach($w['transferOffers']??[] as $q)if($q['buyer']===$club&&$q['player']===$pid&&$q['status']==='pending')throw new DomainException('Условия переданы клубу продавца.');
 if(!$accept){
  unset($w['marketNegotiations'][$club][$pid]);
  kf_counter_read_mail($w,$club,$pid);return;
 }
 $seller=$row['seller']??null;$args=['player'=>$pid,'price'=>$terms['price'],'offer'=>true];
 if($seller!==null)$args['seller']=$seller;
 if($seller!==null&&($w['clubs'][$seller]['owner']??null)!==null){
  kf_market_negotiate($w,$uid,$club,$args);
  kf_counter_read_mail($w,$club,$pid);return;
 }
 kf_contract_request($w,$club,kf_counter_action($w,$pid,$seller),$args,true);
 kf_counter_read_mail($w,$club,$pid);
}
function kf_counter_read_mail(array &$w,string $club,string $pid): void {
 kf_club_read_mail($w,$club,fn($m)=>preg_match('/^counter-result-\d+-'.preg_quote($pid,'/').'-\d+$/D',$m['id'])===1);
}

function kf_contract_execute(array &$w,string $id,string $uid,string $action,array $d,bool $savedMedical=false): void {
 if(kf_mine($w,$uid)!==$id||kf_club_live($w,$id))throw new DomainException('Клуб недоступен или идёт матч.');
 switch($action){
 case 'outgoing-list':kf_outgoing_list($w,$id,$d);break;
 case 'train':kf_training($w,$id,$d);break;
 case 'purchase':if(($w['shop'][$d['product']]['price']??null)!==$d['expectedPrice'])throw new DomainException('Цена изменилась.');kf_shop_purchase($w,$id,$d['product'],$d,false,true);if(isset($d['staffProfile']))kf_staff_profile_assign($w,$id,$w['shop'][$d['product']],$d['staffProfile']);break;
 case 'medical':kf_medical($w,$id,$d,false,$savedMedical);break;
 case 'scout-hire':kf_scout_hire($w,$id,$d);break;
 case 'scout-sign':kf_scout_sign($w,$uid,$id,$d);break;
 case 'market-free-sign':kf_free_sign($w,$id,$d);break;
 case 'prospect-buy':kf_market_external_sign($w,$id,$d);break;
 case 'transfer-request':if(($w['clubs'][$d['seller']]['owner']??null)!==null)throw new DomainException('У клуба сменился владелец.');kf_transfer_request($w,$uid,$d);break;
 case 'market-negotiate':if(($w['clubs'][$d['seller']]['owner']??null)!==null)throw new DomainException('У клуба сменился владелец.');kf_market_negotiate($w,$uid,$id,$d);break;
 case 'player-rent':kf_rent_player($w,$id,$d);break;
 case 'human-listing-buy':$l=$w['outgoingListings'][$d['id']]??null;if(!$l||!in_array($l['status'],['open','contract'],true))throw new DomainException('Объявление закрыто.');if($l['status']==='contract'){$w['outgoingListings'][$d['id']]['status']='open';$w['outgoingListings'][$d['id']]['dueDay']=max($l['dueDay'],kf_clock($w)+1);}kf_human_listing_buy($w,$id,$d);break;
 case 'accepted-transfer':$o=$w['transferOffers'][$d['id']]??null;if(!$o||$o['buyer']!==$id||!in_array($o['status'],['pending','contract'],true)||($w['clubs'][$o['seller']]['owner']??null)!==$d['sellerOwner'])throw new DomainException('Предложение закрыто.');$w['transferOffers'][$d['id']]['status']='pending';kf_transfer_reply($w,$d['sellerOwner'],['id'=>$d['id'],'accept'=>true]);break;
 case 'outgoing-sale':$l=$w['outgoingListings'][$d['id']]??null;if(!$l||$l['seller']!==$id||!in_array($l['status'],['open','contract'],true)||($w['clubs'][$d['buyer']]['owner']??null)!==null)throw new DomainException('Предложение закрыто.');$w['outgoingListings'][$d['id']]['status']='settling';$p=kf_outgoing_player($w,$id,$l['player']['id']);$base=kf_transfer_quote($p,$w);if($l['mode']==='loan')$base=max(10,(int)ceil($base*$l['term']*.024/5)*5);kf_interest_require($w,$d['buyer'],$p,$id,$d['price'],$base);kf_outgoing_complete($w,$id,$p['id'],$d['buyer'],$l['mode'],$l['term'],$d['price']);$w['outgoingListings'][$d['id']]['status']='completed';$w['outgoingListings'][$d['id']]['winner']=['club'=>$d['buyer'],'price'=>$d['price'],'day'=>kf_clock($w)];break;
 default:throw new DomainException('Неизвестный контракт.');
 }
}
function kf_contract_request(array &$w,string $id,string $action,array $v,bool $approved=false,bool $savedMedical=false): string {
 $uid=$w['clubs'][$id]['owner']??null;if($uid===null)throw new DomainException('Нет владельца клуба.');if(!$approved&&kf_profession($w,$id)==='coach')throw new DomainException('Контракт согласует менеджер клуба.');
 $d=[];$player=null;$name='Контракт';$key='';$kind='hire';
 if($action==='purchase'){$product=$v['product']??null;if(!is_string($product))throw new DomainException('Товар не найден.');$p=$w['shop'][$product]??null;if(!$p||!kf_staff_offer_available($p))throw new DomainException('Товар не найден.');$d=['product'=>$product,'expectedPrice'=>$v['expectedPrice']??$p['price'],'quantity'=>kf_shop_quantity($p,$v)];$name=kf_staff_product_title($p);$profile=kf_staff_candidate($w,$id,$p,$v['candidate']??null);if($profile!==null){$d['staffProfile']=$profile;$name=$profile['name'].' · '.$name;}$key=$p['type']==='player'?'shop-player:'.$product:'staff:'.$p['type'];$kind=$p['type']==='player'?'buy':'hire';}
 elseif($action==='outgoing-list'){$player=$v['player']??null;if(!is_string($player))throw new DomainException('Нет футболиста.');$d=['player'=>$player,'mode'=>$v['mode']??null,'term'=>$v['term']??10];$name=kf_outgoing_player($w,$id,$player)['name'].' · выставление на рынок';$kind='sell';$key='player:'.$player;}
 elseif($action==='train'){$d=array_intersect_key($v,array_flip(['mode','scope','skill','expectedPrice','quantity','youth']));if(($d['mode']??'')!=='buy')throw new DomainException('Только покупка занятия.');$name='Платное тренировочное занятие';$key='training:'.($d['scope']??'').':'.($d['skill']??'');}
 elseif($action==='medical'){$d=array_intersect_key($v,['staff'=>true,'mode'=>true,'expectedPrice'=>true]);$price=kf_medical_offer_price($w,$id,$d,$savedMedical);$d['expectedPrice']=$price;$name='Врач';$key='medical:'.KF_DOCTOR;}
 elseif($action==='scout-hire'){$tier=$v['tier']??null;if($tier!==KF_SCOUT_HIRE_OFFER)throw new DomainException('Выберите скаута в магазине персонала.');$d=['tier'=>$tier,'price'=>$v['price']??null]+array_intersect_key($v,['quantity'=>true]);$name=kf_scout_label(kf_scout_tiers($w)[$tier]).(isset($v['quantity'])?' × '.$v['quantity']:'');$key='scout:'.$tier;}
 elseif(in_array($action,['human-listing-buy','accepted-transfer','outgoing-sale'],true)){$ref=$v['id']??null;if(!is_string($ref))throw new DomainException('Предложение не найдено.');$l=$action==='accepted-transfer'?($w['transferOffers'][$ref]??null):($w['outgoingListings'][$ref]??null);if(!$l)throw new DomainException('Предложение не найдено.');$player=$action==='accepted-transfer'?$l['player']:$l['player']['id'];$name=$action==='accepted-transfer'?$l['name']:$l['player']['name'];$d=['id'=>$ref];if($action==='human-listing-buy'){$d['price']=$v['price']??null;$d+=array_intersect_key($v,['playingTime'=>true]);$kind=$l['mode']==='loan'?'loan':'buy';}elseif($action==='accepted-transfer')$d['sellerOwner']=$v['sellerOwner']??null;else{$d['buyer']=$v['buyer']??null;$d['price']=$v['price']??null;}$kind=$action==='outgoing-sale'?'sell':(($l['mode']??'sale')==='loan'?'loan':'buy');$key='player:'.$player;}
 else{$player=$v['player']??null;if(!is_string($player)||strlen($player)>150)throw new DomainException('Игрок не найден.');$d=array_intersect_key($v,array_flip(['player','seller','price','offer','term','mission','playingTime']));$key='player:'.$player;$kind=$action==='player-rent'?'loan':'buy';$name='Футболист';if(isset($d['seller'])&&is_string($d['seller']))$name=kf_market_player($w,$d['seller'],$player)['name'];elseif($action==='scout-sign'){foreach($w['scoutMissions'][$uid][$d['mission']??'']['players']??[] as $x)if($x['player']['id']===$player)$name=$x['player']['name'];}else{$pool=$action==='market-free-sign'?kf_free_catalog($w):array_merge(kf_star_catalog($w),kf_world_prospects($w));foreach($pool as $x){$p=$x['player']??$x;if($p['id']===$player){$name=$p['name'];break;}}}}
 $active=0;foreach($w['pendingContracts']??[] as $club=>$items)foreach($items as $q)if(kf_contract_active($q)){if($club===$id){$active++;if($q['key']===$key||$action==='medical'&&$q['action']==='medical')throw new DomainException('Переговоры уже начаты.');}if($player!==null&&($q['player']??null)===$player)throw new DomainException('По футболисту уже готовится контракт.');}if($active>=10)throw new DomainException('Не более десяти открытых контрактов.');
 $trial=$w;kf_contract_execute($trial,$id,$uid,$action,$d,$savedMedical);$delta=kf_balance($w,$id)-kf_balance($trial,$id);
 $ref=bin2hex(random_bytes(12));$day=kf_clock($w);
 $duration=1+kf_rand($w['seed'].'|'.$ref,2);
 if($player!==null&&in_array($kind,['buy','loan','sell'],true))$duration=kf_staff_dev_negotiation_days($w,$id,$ref,$duration);
 $due=$day+$duration;$q=['id'=>$ref,'owner'=>$uid,'key'=>$key,'action'=>$action,'kind'=>$kind,'name'=>$name,'player'=>$player,'staffProfile'=>$d['staffProfile']??null,'data'=>$d,'amount'=>$delta,'day'=>$day,'due'=>$due,'expires'=>$due+6,'status'=>'waiting'];
 if($player!==null){
  $team=$action==='scout-sign'?kf_youth_roster($trial,$id):kf_roster($trial,$id);
  foreach($team as $p)if($p['id']===$player){$q['playerProfile']=kf_approval_player($p);break;}
 }
 if(isset($d['playingTime']))$q['playingTime']=$d['playingTime'];

 if($kind==='buy'&&($approved||$action==='accepted-transfer'||($player!==null&&!empty($w['marketNegotiations'][$id][$player]['acceptedDay'])))){
  $q['approved']=$approved;$q['status']='ready';$q['due']=$day;$q['expires']=$day+6;
 }
 if($action==='accepted-transfer'){
  $offer=&$w['transferOffers'][$d['id']];$offer['status']='contract';
  kf_club_read_mail($w,$offer['seller'],fn($m)=>$m['id']==='transfer-'.$d['id']);
  unset($offer);
 }
 if(in_array($action,['human-listing-buy','outgoing-sale'],true))$w['outgoingListings'][$d['id']]['status']='contract';
 $items=$w['pendingContracts'][$id]??[];$items[$ref]=$q;foreach($items as $old=>$row)if(count($items)>60&&!kf_contract_active($row))unset($items[$old]);$w['pendingContracts'][$id]=$items;
 if($q['status']==='ready'){kf_calendar_mail($w,$id,'contract-ready-'.$ref,'Контракт готов к подписанию',$name.' · Трансферы → Контракты. До подписания KC не списываются.');return $ref;}
 kf_calendar_mail($w,$id,'contract-start-'.$ref,'Переговоры начаты',$name.' · подписание '.kf_calendar_date($w,$due).'. До подписания KC не списываются.');return $ref;
}
function kf_contract_close(array &$w,string $id,string $key,string $status,?string $error=null): void {
 $q=$w['pendingContracts'][$id][$key];$w['pendingContracts'][$id][$key]['status']=$status;if($error!==null)$w['pendingContracts'][$id][$key]['error']=$error;
 if($q['kind']==='buy'&&isset($q['player'])){unset($w['marketNegotiations'][$id][$q['player']]);kf_counter_read_mail($w,$id,$q['player']);}
 kf_club_read_mail($w,$id,fn($m)=>in_array($m['id'],['contract-start-'.$key,'contract-ready-'.$key,'contract-review-'.$key,'employee-proposal-'.$key],true));
 if($status==='signed')return;$d=$q['data'];if($q['action']==='accepted-transfer'&&($w['transferOffers'][$d['id']]['status']??null)==='contract')$w['transferOffers'][$d['id']]['status']='closed';
 if(in_array($q['action'],['outgoing-sale','human-listing-buy'],true)&&($w['outgoingListings'][$d['id']]['status']??null)==='contract'){$l=$w['outgoingListings'][$d['id']];$w['outgoingListings'][$d['id']]['status']=$q['action']==='human-listing-buy'&&$l['dueDay']>kf_clock($w)&&($w['clubs'][$l['seller']]['owner']??null)!==null?'open':'cancelled';}
}
function kf_contract_tick(array &$w): bool {$changed=false;$day=kf_clock($w);foreach($w['pendingContracts']??[] as $id=>$items)foreach($items as $key=>$q){if(!kf_contract_active($q))continue;if(($w['clubs'][$id]['owner']??null)!==$q['owner']||$q['expires']<=$day){kf_contract_close($w,$id,$key,'expired');$changed=true;continue;}if($q['status']==='waiting'&&$day>=$q['due']){$w['pendingContracts'][$id][$key]['status']='ready';kf_club_read_mail($w,$id,fn($m)=>in_array($m['id'],['contract-start-'.$key,'employee-proposal-'.$key],true));kf_calendar_mail($w,$id,'contract-ready-'.$key,'Контракт готов к подписанию',$q['name'].' · открой раздел контрактов.');$changed=true;}}return $changed;}
function kf_contract_sign(array &$w,string $id,array $v): void {
 $key=$v['id']??null;$accept=$v['accept']??null;if(!is_string($key)||!is_bool($accept))throw new DomainException('Некорректное решение.');$q=$w['pendingContracts'][$id][$key]??null;if(!$q||!kf_contract_active($q)||$q['owner']!==($w['clubs'][$id]['owner']??null)||$q['expires']<=kf_clock($w))throw new DomainException('Контракт недоступен.');
 if(!$accept){kf_contract_close($w,$id,$key,'declined');return;}if($q['status']!=='ready'||kf_clock($w)<$q['due'])throw new DomainException('Переговоры ещё не завершены.');if(kf_club_live($w,$id))throw new DomainException('Сначала заверши матч.');
 if($q['kind']==='buy'&&$q['amount']>kf_balance($w,$id))throw new DomainException('Недостаточно KC. Контракт сохранён до конца срока.');
 if(in_array($q['kind'],['buy','loan'],true)&&$q['action']!=='scout-sign'&&count(kf_roster($w,$id))+kf_loan_reserved($w,$id)>=30)throw new DomainException('Освободи место в составе для подписания.');
 $trial=$w;
 $trial['pendingContracts'][$id][$key]['status']='signing';
 try{
  $signed=$q['action']==='medical'?$q['data']+['expectedPrice'=>$q['amount']]:$q['data'];
  kf_contract_execute($trial,$id,$q['owner'],$q['action'],$signed,true);
  if(kf_balance($w,$id)-kf_balance($trial,$id)!==$q['amount'])throw new DomainException('Стоимость контракта изменилась.');
  $incoming=in_array($q['kind'],['buy','loan'],true);
  $pid=$q['player']??null;
  if($incoming){
   $team=$q['action']==='scout-sign'?'youth':'main';
   $before=$team==='youth'?kf_youth_roster($w,$id):kf_roster($w,$id);
   $after=$team==='youth'?kf_youth_roster($trial,$id):kf_roster($trial,$id);
   $joined=array_values(array_diff(array_column($after,'id'),array_column($before,'id')));
   if($pid===null&&count($joined)===1)$pid=$joined[0];
   if($pid===null||!in_array($pid,$joined,true))throw new DomainException('Футболист не зачислен в состав. Контракт не подписан.');
   $trial['pendingContracts'][$id][$key]['player']=$pid;
   $trial['pendingContracts'][$id][$key]['signedTeam']=$team;
  }
  kf_contract_close($trial,$id,$key,'signed');
  $trial['pendingContracts'][$id][$key]['signedDay']=kf_clock($w);
  if(in_array($q['kind'],['buy','loan','sell'],true))kf_staff_dev_work($trial,$id,'club-manager','signed:'.$key,8);
  $title=$incoming?'Футболист зачислен в состав':'Контракт подписан';
  $note=$q['name'].($incoming?' · '.($team==='youth'?'состав U19':'состав клуба'):'');
  kf_calendar_mail($trial,$id,'contract-signed-'.$key,$title,$note);
  kf_club_read_mail($trial,$id,fn($m)=>$m['id']==='contract-signed-'.$key);
  $w=$trial;
 }catch(DomainException $e){
  if(in_array($q['kind'],['buy','loan'],true))throw $e;
  kf_contract_close($w,$id,$key,'failed',$e->getMessage());
 }

}
function kf_text($v,int $max): string {if(!is_string($v))throw new DomainException('Некорректный текст.');$v=trim($v);if($v===''||strlen($v)>$max||!preg_match('//u',$v)||preg_match('/[\x00-\x1f\x7f]/',$v))throw new DomainException('Проверь длину и содержание текста.');return $v;}
function kf_int($v,int $min,int $max): int {if(!is_int($v)||$v<$min||$v>$max)throw new DomainException('Некорректное число.');return $v;}
function kf_color($v): string {if(!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v))throw new DomainException('Некорректный цвет.');return strtolower($v);}
function kf_balance(array $w,string $id): int {return $w['wallets'][$id]??1000;}
function kf_finance_summary(array $w,string $id): array {
 $entry=$w['clubFinance'][$id]??null;
 return ($entry['season']??null)===$w['season']?$entry:['season'=>$w['season'],'since'=>kf_clock($w),'income'=>[],'expenses'=>[]];
}
function kf_audit(array &$w,string $type,string $club,string $detail,int $amount=0): void {
 // Only turnover from game operations. Personal gifts and payment orders are outside this report.
 $bucket=match($type){
  'paid-kc'=>'topup','season-funding'=>'funding','player-fine'=>'fines','player-bonus'=>'playerBonuses',
  'match-income'=>'matches','stadium-gate'=>'tickets','hotel'=>'hotel','prize'=>'prizes',
  'transfer-sale','world-prospect'=>'market','purchase'=>'shop','market-refund','tournament-refund'=>'refund',
  'career-spend'=>match(true){
   str_starts_with($detail,'Зарплата'),str_starts_with($detail,'Премия')=>'payroll',
   str_starts_with($detail,'Покупка тренировки')=>'training',
   str_starts_with($detail,'Гостиница'),str_starts_with($detail,'Покупка стадиона')=>'property',
   str_contains($detail,'скаута'),str_starts_with($detail,'Скаут'),str_starts_with($detail,'Медперсонал')=>'staff',
   str_starts_with($detail,'Взнос'),str_starts_with($detail,'Президент клуба')=>'other',
   default=>'market'
  },
  default=>null
 };
 if($amount!==0&&$bucket!==null&&isset($w['clubs'][$club])){
  $record=kf_finance_summary($w,$club);$side=$amount>0?'income':'expenses';
  $record[$side][$bucket]=($record[$side][$bucket]??0)+abs($amount);
  $w['clubFinance'][$club]=$record;
 }
 $w['audit'][]=['time'=>time(),'type'=>$type,'club'=>$club,'detail'=>$detail,'amount'=>$amount];$w['audit']=array_slice($w['audit'],-300);}
function kf_shop_item(array $v,?string $id=null): array {$type=$v['type']??'';if(!in_array($type,['logo','kit','player','bundle','rename','avatar','initials','club-manager','coach-main','coach-youth','coach-keeper','coach-reserve','psychologist'],true))throw new DomainException('Неизвестный тип товара.');$stock=$v['stock']??null;if($stock!==null)$stock=kf_int($stock,0,100000);$p=['id'=>$id??'product-'.bin2hex(random_bytes(8)),'type'=>$type,'name'=>kf_text($v['name']??null,160),'description'=>kf_text($v['description']??null,800),'price'=>kf_int($v['price']??null,1,1000000),'active'=>($v['active']??true)===true,'stock'=>$stock];if($type==='psychologist'){$tier=$v['tier']??null;if(!in_array($tier,['red','gold'],true))throw new DomainException('Выбери уровень психолога.');$p['tier']=$tier;}if(in_array($type,['club-manager','coach-main','coach-youth','coach-keeper','coach-reserve'],true)){$tier=$v['tier']??null;$catalog=$type==='club-manager'?kf_staff_catalog():kf_coach_catalog(substr($type,6));if(!is_string($tier)||!isset($catalog[$tier]))throw new DomainException('Выбери уровень менеджера.');$p['tier']=$tier;}if($type==='kit'||$type==='bundle')$p['color']=kf_color($v['color']??'#b6f66c');if($type==='bundle')$p['logoCount']=kf_int($v['logoCount']??1,1,20);
if($type==='player'){$role=$v['position']??'';if(!in_array($role,['ВРТ','ЗАЩ','ПЗ','НАП'],true))throw new DomainException('Выбери позицию.');$r=kf_int($v['rating']??null,20,99);$potential=kf_int($v['potential']??null,$r,99);$p['player']=['name'=>$p['name'],'position'=>$role,'age'=>kf_int($v['age']??null,16,45),'rating'=>$r,'potential'=>$potential];$p['stock']=min(1,$stock??1);}
return $p;}
function kf_shop_quantity(array $p,array $v): int {
 $repeatable=$p['id']==='kit-classic'||in_array($p['type'],['logo','rename','avatar','initials'],true);
 return kf_int($v['quantity']??1,1,$repeatable?100:1);
}
function kf_shop_purchase(array &$w,string $id,string $product,array $v,bool $free=false,bool $existingContract=false): void {
 $p=$w['shop'][$product]??null;if(!$p||(!$free&&!$existingContract&&!kf_staff_offer_available($p)))throw new DomainException('Товар не найден.');
 if(isset($v['expectedPrice'])&&$v['expectedPrice']!==$p['price'])throw new DomainException('Цена изменилась. Обнови магазин.');
 $count=kf_shop_quantity($p,$v);$trial=$w;
 for($i=0;$i<$count;$i++)kf_deliver($trial,$id,$product,$free);
 $w=$trial;
}
function kf_deliver(array &$w,string $club,string $product,bool $free=false): void {if(!isset($w['clubs'][$club],$w['shop'][$product]))throw new DomainException('Клуб или товар не найден.');$p=$w['shop'][$product];if(isset(KF_SINGLE_STAFF_OFFERS[$p['type']])&&kf_staff_offer_available($p)&&kf_staff_position_filled($w,$club,$p['type']))throw new DomainException('Эта должность уже занята.');if(!$p['active']&&!$free)throw new DomainException('Товар скрыт.');if($p['stock']!==null&&$p['stock']<1)throw new DomainException('Товар закончился.');$balance=kf_balance($w,$club);$price=$free?0:$p['price'];if($balance<$price)throw new DomainException('Недостаточно KC.');$inv=($w['inventory'][$club]??[])+['logos'=>0,'kits'=>[]];if($p['type']==='psychologist'){
 $tier=$p['tier']??null;
 if(($w['clubs'][$club]['owner']??null)===null)throw new DomainException('У клуба нет руководства.');
 if(!in_array($tier,['red','gold'],true)||isset($w['clubs'][$club]['psychologists'][$tier]))throw new DomainException('Психолог этого уровня уже в клубе.');
 if(empty($w['clubs'][$club]['psychologists']))kf_staff_dev_reset($w,$club,'psychologist');
 $w['clubs'][$club]['psychologists'][$tier]=true;
 if(count($w['clubs'][$club]['psychologists'])===2){
  foreach([false,true] as $youth){kf_psychology_session($w,$club,$youth,4);$w['clubs'][$club]['psychologyDay'][$youth?'youth':'main']=kf_clock($w);}
 }
 }elseif(in_array($p['type'],['coach-main','coach-youth','coach-keeper','coach-reserve'],true)){$team=substr($p['type'],6);if(($w['clubs'][$club]['owner']??null)===null)throw new DomainException('Нет менеджера клуба.');$catalog=kf_coach_catalog($team);$tier=$p['tier']??'';$current=$w['clubs'][$club]['coaches'][$team]['tier']??'';if(!isset($catalog[$tier])||$catalog[$tier]['level']<=($catalog[$current]['level']??0))throw new DomainException('Уже нанят тренер этого или более высокого уровня.');if($team==='main'&&isset($w['employees'][$club]['coach']))throw new DomainException('В клубе уже работает живой тренер.');$w['clubs'][$club]['coaches'][$team]=['tier'=>$tier,'enabled'=>true,'last'=>[]];kf_staff_dev_reset($w,$club,'coach-'.$team);}elseif($p['type']==='club-manager'){if(isset($w['employees'][$club]['manager']))throw new DomainException('В клубе уже работает живой менеджер.');if(!kf_is_president($w,$club))throw new DomainException('Только президент может нанять менеджера.');$tier=$p['tier']??'';$catalog=kf_staff_catalog();$current=$w['clubs'][$club]['clubManager']['tier']??'';if(!isset($catalog[$tier])||$catalog[$tier]['level']<=($catalog[$current]['level']??0))throw new DomainException('Уже нанят менеджер этого или более высокого уровня.');$w['clubs'][$club]['clubManager']=['tier'=>$tier,'enabled'=>true,'last'=>[]];kf_staff_dev_reset($w,$club,'club-manager');}elseif($p['type']==='player'){$roster=kf_roster($w,$club);if(count($roster)+kf_loan_reserved($w,$club)>=30)throw new DomainException('В составе максимум 30 футболистов.');$id='shop-'.$product;foreach($roster as $q)if($q['id']===$id)throw new DomainException('Этот игрок уже в составе.');$q=kf_player_nationality($p['player']);$q['id']=$id;$q['number']=max(array_column($roster,'number'))+1;$q['skills']=[];foreach(['attack','defense','passing','dribbling','pace','stamina','keeping'] as $skill)$q['skills'][$skill]=$skill==='keeping'&&$q['position']!=='ВРТ'?15:$q['rating'];$squad=kf_roster($w,$club);$squad[]=$q;kf_save_roster($w,$club,$squad);kf_market_history($w,$q,null,$club,$price,$free?'admin-gift':'shop-player');}elseif($p['type']==='logo'){$inv['logos']++;}elseif(in_array($p['type'],['rename','avatar','initials'],true)){$inv['services'][$p['type']]=($inv['services'][$p['type']]??0)+1;}elseif($product==='kit-classic'&&$p['type']==='kit'){$uses=kf_classic_uses($inv);$inv['kits'][$product]=['name'=>$p['name'],'color'=>$p['color']];$inv['services']['kit']=$uses+1;}else{if(isset($inv['kits'][$product]))throw new DomainException('Комплект уже приобретён.');$inv['kits'][$product]=['name'=>$p['name'],'color'=>$p['color']];if($p['type']==='bundle')$inv['logos']+=$p['logoCount'];$w['clubs'][$club]['kitColor']=$p['color'];}
if(in_array($p['type'],['club-manager','coach-main','coach-youth','coach-keeper','coach-reserve'],true)){$profile=kf_staff_candidate($w,$club,$p);if($profile)kf_staff_profile_assign($w,$club,$p,$profile);}$w['inventory'][$club]=$inv;$w['wallets'][$club]=$balance-$price;if($p['stock']!==null)$w['shop'][$product]['stock']--;kf_audit($w,$free?'admin-grant':'purchase',$club,kf_staff_product_title($p),-$price);}
function kf_logo($data): string {if(!is_string($data)||strlen($data)>80000||!preg_match('~^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=]+)$~D',$data,$m))throw new DomainException('Нужен PNG, JPEG или WebP до 55 КБ.');$bytes=base64_decode($m[2],true);if($bytes===false||strlen($bytes)>55000)throw new DomainException('Слишком большое изображение.');$info=@getimagesizefromstring($bytes);$types=['png'=>IMAGETYPE_PNG,'jpeg'=>IMAGETYPE_JPEG,'webp'=>IMAGETYPE_WEBP];if(!$info||$info[0]<16||$info[1]<16||$info[0]>160||$info[1]>160||$info[2]!==$types[$m[1]])throw new DomainException('Изображение должно быть 16–160 пикселей.');return 'data:image/'.$m[1].';base64,'.base64_encode($bytes);}
function kf_classic_uses(array $inv): int {return max(0,(int)($inv['services']['kit']??(isset($inv['kits']['kit-classic'])?1:0)));}
function kf_kit_design($v): array {if(!is_array($v)||!in_array($v['pattern']??null,['plain','stripe','hoops','diagonal','split','sash','pinstripe','chevron'],true))throw new DomainException('Выбери рисунок формы.');return ['primary'=>kf_color($v['primary']??null),'secondary'=>kf_color($v['secondary']??null),'pattern'=>$v['pattern']];}
function kf_kit_change(array &$w,string $club,array $v): void {$inv=$w['inventory'][$club]??[];$uses=kf_classic_uses($inv);if($uses<1)throw new DomainException('Сначала приобрети комплект Classic.');$kits=['home'=>kf_kit_design($v['home']??null),'away'=>kf_kit_design($v['away']??null)];if(($w['clubs'][$club]['kits']??null)===$kits)throw new DomainException('Форма не изменилась.');$w['clubs'][$club]['kits']=$kits;$inv['services']['kit']=$uses-1;$w['inventory'][$club]=$inv;kf_audit($w,'service',$club,'kit');}
function kf_crest_change(array &$w,string $club,array $v,bool $free=false): void {if(!isset($w['clubs'][$club]))throw new DomainException('Клуб не найден.');$inv=($w['inventory'][$club]??[])+['logos'=>0,'kits'=>[]];if(!$free&&$inv['logos']<1)throw new DomainException('Сначала приобрети услугу смены эмблемы.');$mode=$v['mode']??'';
 if(!in_array($mode,['upload','design','standard'],true))throw new DomainException('Неизвестный режим эмблемы.');
 if($mode==='upload'){$logo=kf_logo($v['logo']??null);$w['clubs'][$club]['logo']=$logo;}elseif($mode==='design'){$design=kf_found_crest($v['crest']??null,$w['clubs'][$club]['color']);$w['clubs'][$club]['crest']=$design;$w['clubs'][$club]['color']=$design['primary'];unset($w['clubs'][$club]['logo']);}elseif($mode==='standard'){$w['clubs'][$club]['color']=kf_color($v['color']??null);unset($w['clubs'][$club]['logo'],$w['clubs'][$club]['crest']);}else throw new DomainException('Выбери тип эмблемы.');kf_freeze_club_rosters($w,$club);if(!$free){$inv['logos']--;$w['inventory'][$club]=$inv;}kf_audit($w,$free?'admin-crest':'crest',$club,'Смена эмблемы');}
function kf_apply_service(array &$w,string $club,array $v): void {
 if(!isset($w['clubs'][$club]))throw new DomainException('Клуб не найден.');
 $type=$v['type']??'';if($type==='kit'){kf_kit_change($w,$club,$v);return;}if(!in_array($type,['rename','avatar','initials'],true))throw new DomainException('Неизвестная услуга.');
 $inv=($w['inventory'][$club]??[])+['logos'=>0,'kits'=>[]];if(($inv['services'][$type]??0)<1)throw new DomainException('Сначала приобрети услугу.');
 $c=$w['clubs'][$club];
 if($type==='rename'){$name=kf_text($v['name']??null,120);$norm=fn($s)=>function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);if($norm($c['name'])===$norm($name))throw new DomainException('Название не изменилось.');foreach($w['clubs'] as $id=>$other)if($id!==$club&&$norm($other['name'])===$norm($name))throw new DomainException('Такое название уже занято.');kf_freeze_club_rosters($w,$club);$w['clubs'][$club]['name']=$name;}
 elseif($type==='avatar'){$image=kf_logo($v['image']??null);if(($c['managerAvatar']??null)===$image)throw new DomainException('Аватар не изменился.');$c['managerAvatar']=$image;}
 else{$initials=kf_text($v['initials']??null,64);if(!preg_match('/^[\p{L}][\p{L}. -]{0,23}$/uD',$initials))throw new DomainException('Укажи имя, фамилию или инициалы (до 24 символов).');if(($c['managerInitials']??'')===$initials)throw new DomainException('Инициалы не изменились.');$c['managerInitials']=$initials;}
 if($type!=='rename')$w['clubs'][$club]=$c;
 $inv['services'][$type]--;$w['inventory'][$club]=$inv;kf_audit($w,'service',$club,$type);
}
function kf_apply_club_style(array &$w,string $id,string $uid,string $action,array $v): void {
 if(kf_mine($w,$uid)!==$id||!empty($w['clubs'][$id]['bankrupt']))throw new DomainException('Клуб недоступен.');
 if($action==='service'&&($v['type']??null)==='rename'&&!kf_owner_president($w,$id,$uid))throw new DomainException('Название клуба может изменить только президент.');
 if(kf_club_live($w,$id))throw new DomainException('Сначала дождись завершения матча.');
 if($action==='crest')kf_crest_change($w,$id,$v);else kf_apply_service($w,$id,$v);
}
function kf_admin_account_gifts(array $w): array {
 $items=[];foreach($w['shop'] as $p)if($p['active']&&$p['stock']!==0)$items[]=['id'=>$p['id'],'name'=>$p['name']];
 $items[]=['id'=>'medic:'.KF_DOCTOR,'name'=>'Врач'];
 $skills=['attack'=>'Атака','defense'=>'Защита','passing'=>'Пас','dribbling'=>'Дриблинг','pace'=>'Скорость','stamina'=>'Выносливость','keeping'=>'Вратарские навыки'];
 foreach(kf_training_catalog($w) as $key=>$course)$items[]=['id'=>'training:'.$key,'name'=>$course['scope']==='team'?'Командная тренировка':'Тренировка · '.$skills[$course['skill']]];
 return $items;
}
function kf_admin_account_action(array &$w,string $uid,array $v,$initialAttributes=null): void {
 $op=$v['op'];$request=$v['request']??null;
 if(!is_string($request)||!preg_match('/^[a-f0-9-]{36}$/D',$request))throw new DomainException('Повтори действие из профиля.');
 if(isset($w['adminAccountActions'][$request]))return;
 $id=kf_mine($w,$uid);$role=$id?kf_user_role($w,$id,$uid):'free';
 if(!in_array($op,['person-money','person-xp'],true)&&(!$id||($v['club']??null)!==$id||($v['role']??null)!==$role))throw new DomainException('Клуб или должность изменились. Обнови данные.');
 $trial=$w;kf_manager_ensure($trial,$uid);$message='';$amount=0;
 if($op==='person-money'){
  $amount=kf_int($v['amount']??null,1,10000000);$rate=kf_economy($trial)['salaryPerKC'];
  $wallet=$trial['managers'][$uid]['wallet']??0;
  if($wallet>1000000000-$amount*$rate)throw new DomainException('Достигнут лимит личного кошелька.');
  $trial['managers'][$uid]['wallet']=$wallet+$amount*$rate;
  $message=$amount.' KC в личном кошельке.';
 }elseif($op==='person-xp'){
  $p=&$trial['managers'][$uid];kf_xp_init($p,$initialAttributes);
  $reason=kf_text($v['reason']??null,400);
  if(($v['expectedCoachXP']??null)!==$p['specialties']['coach']['xp']||($v['expectedManagerXP']??null)!==$p['specialties']['manager']['xp'])throw new DomainException('Опыт изменился. Обнови данные.');
  if(isset($v['presidentSettings'])){
   if(!$id||$role!=='president'||($v['club']??null)!==$id)throw new DomainException('Должность или клуб изменились.');
   $cfg=$v['presidentSettings'];$prev=$p['specialties']['president']['xp'];
   if(!is_array($cfg)||($cfg['expectedXP']??null)!==$prev||($cfg['expectedTotal']??null)!==kf_xp_total($p))throw new DomainException('Обновите данные президента.');
   $level=kf_int($cfg['level']??null,1,100001);
   $xp=kf_int(($level-1)*100+kf_int($cfg['progress']??null,0,99),0,10000000);
   $skills=[];
   foreach(kf_xp_keys('president') as $key){
    if(($cfg['before'][$key]??null)!==$p['skillAttributes']['president'][$key])throw new DomainException('Характеристики изменились. Обновите данные.');
    $skills[$key]=kf_int($cfg['skills'][$key]??null,0,100);
   }
   $p['xp']=(int)$p['xp']+$xp-$prev;
   $p['specialties']['president']['xp']=$xp;
   $p['skillAttributes']['president']=$skills;
   if($p['xp']<0||kf_xp_total($p)<kf_xp_spent($p))throw new DomainException('Недостаточно опыта для указанных характеристик.');
   $amount=$xp-$prev;
  }elseif(array_key_exists('grant',$v)){
   $specialty=$v['specialty']??null;
   if(!in_array($specialty,['coach','manager'],true))throw new DomainException('Укажи должность.');
   $amount=kf_int($v['grant'],0,10000000);
   $upgrade=kf_int($v['upgrade']??0,0,100);
   if(!$amount&&!$upgrade)throw new DomainException('Укажи количество XP или очков навыка.');
   if($amount){
    kf_int($p['specialties'][$specialty]['xp']+$amount,0,10000000);
    kf_specialty_award($p,$specialty,$amount);
   }
   if($upgrade)kf_xp_spend($p,['role'=>$specialty,'skill'=>$v['skill']??null,'amount'=>$upgrade,'expected'=>$v['expectedSkill']??null]);
  }else{
   $coach=kf_int($v['coachXP']??null,0,10000000);$manager=kf_int($v['managerXP']??null,0,10000000);
   $old=$p['specialties']['coach']['xp']+$p['specialties']['manager']['xp'];
   $p['specialties']['coach']['xp']=$coach;$p['specialties']['manager']['xp']=$manager;
   foreach(['coach','manager'] as $r)if($p['specialties'][$r]['xp']>0)$p['specialties'][$r]['experienced']=true;
   $p['xp']=max(0,(int)$p['xp']-$old+$coach+$manager);
   if(kf_xp_total($p)<kf_xp_spent($p))throw new DomainException('Этот опыт уже вложен в характеристики.');
  }
  if(!$id&&isset($p['weeklyJobOffer'])&&!kf_job_offers($trial,$uid))kf_job_archive($p);
  $message='Президент: '.$p['specialties']['president']['xp'].' XP · тренер: '.$p['specialties']['coach']['xp'].' XP · менеджер: '.$p['specialties']['manager']['xp'].' XP · свободно '.kf_xp_available($p).' XP. '.$reason;unset($p);
 }elseif($op==='person-fire'){
  if(($v['confirm']??null)!==true||kf_club_live($trial,$id))throw new DomainException('Подтверди увольнение после завершения матча.');
  $job=kf_employee($trial,$id,$uid);
  if($job)kf_employment_end($trial,$id,$job['role'],'Решение администрации');else kf_release_manager($trial,$uid,false);
  $message='Должность в клубе «'.$w['clubs'][$id]['name'].'» освобождена по решению администрации.';
 }elseif($op==='person-item'){
  $product=$v['product']??null;$catalog=array_column(kf_admin_account_gifts($trial),'name','id');
  if(!is_string($product)||!isset($catalog[$product])||kf_club_live($trial,$id))throw new DomainException('Подарок недоступен или идёт матч.');
  if(str_starts_with($product,'medic:'))kf_medical($trial,$id,['mode'=>'hire','staff'=>substr($product,6)],true);
  elseif(str_starts_with($product,'training:')){
   $key=substr($product,9);$inventory=kf_training_inventory($trial,$id);$stock=$inventory[$key]??0;
   if($stock>=100)throw new DomainException('Лимит 100 занятий одного вида.');
   $inventory[$key]=$stock+1;$trial['inventory'][$id]['training']=$inventory;
  }else kf_shop_purchase($trial,$id,$product,[],true);
  $message=$catalog[$product].' · подарок доставлен в клуб «'.$trial['clubs'][$id]['name'].'».';
 }elseif($op==='person-player'){
  $player=$v['player']??null;if(!is_string($player)||kf_market_locked($trial,$player))throw new DomainException('Футболист недоступен.');
  foreach($trial['pendingContracts']??[] as $items)foreach($items as $contract)if(($contract['player']??null)===$player&&kf_contract_active($contract))throw new DomainException('По футболисту уже идут переговоры.');
  kf_market_external_sign($trial,$id,['player'=>$player],true);
  $message=kf_market_player($trial,$id,$player)['name'].' · подарок доставлен в состав клуба «'.$trial['clubs'][$id]['name'].'».';
 }else throw new DomainException('Неизвестное действие.');
 kf_manager_mail($trial,$uid,'admin-account-'.$request,$op==='person-fire'?'Решение администрации':($op==='person-xp'?'Изменение опыта администрацией':'Подарок от администрации'),$message);
 kf_audit($trial,$op,$id??'','Аккаунт '.$uid.' · '.$message,$amount);
 $trial['adminAccountActions'][$request]=true;
 $trial['adminAccountActions']=array_slice($trial['adminAccountActions'],-1000,null,true);
 $w=$trial;
}
function kf_admin_change(array &$w,array $v): void {$op=$v['op']??'';$id=$v['club']??'';if($op==='calendar'){kf_enable_shared_career($w);kf_calendar_control($w,$v,time());return;}if($op==='economy'){kf_economy_change($w,$v);return;}if($op==='official-league'){kf_official_configure($w,$v);return;}if($op==='extra-create'){kf_extra_create($w,$v);return;}if($op==='extra-update'){kf_extra_configure($w,$v);return;}if($op==='extra-manage'){kf_extra_admin($w,$v);return;}if($op==='coach-start'){$divisions=$v['divisions']??null;$leagues=$v['leagues']??[];if(!is_array($divisions)||!is_array($leagues)||count($divisions)>kf_max_division($w)||count($leagues)>100)throw new DomainException('Проверь список стартовых лиг.');$levels=[];foreach($divisions as $level){if(!is_int($level)||$level<1||$level>kf_max_division($w))throw new DomainException('Выбран неизвестный дивизион.');$levels[]=$level;}$leagueIds=[];foreach($leagues as $league){if(!is_string($league)||($w['extraTournaments'][$league]['format']??null)!=='league')throw new DomainException('Выбрана неизвестная лига.');$leagueIds[]=$league;}$levels=array_values(array_unique($levels));$leagueIds=array_values(array_unique($leagueIds));if(!$levels&&!$leagueIds)throw new DomainException('Выбери хотя бы одну стартовую лигу.');$w['coachStartDivisions']=$levels;$w['coachStartLeagues']=$leagueIds;kf_audit($w,'admin-career-start','', 'Стартовые лиги тренеров · '.count($levels).' дивизионов · '.count($leagueIds).' лиг');return;}if($op==='division'){$l=kf_int($v['level']??null,1,kf_max_division($w));$name=kf_text($v['name']??null,120);foreach($w['divisionNames'] as $n=>$existing)if((int)$n!==$l&&$existing===$name)throw new DomainException('Такое название уже используется.');$w['divisionNames'][$l]=$name;kf_audit($w,'admin-division','', $name);return;}if($op==='product'){$pid=$v['id']??null;if($pid!==null&&!isset($w['shop'][$pid]))throw new DomainException('Товар не найден.');$product=kf_shop_item($v,$pid);if($pid!==null&&$w['shop'][$pid]['type']!==$product['type'])throw new DomainException('Тип существующего товара нельзя менять.');if($product['type']==='player'&&$pid!==null&&$w['shop'][$pid]['stock']===0)$product['stock']=0;if($pid===null&&count($w['shop'])>=200)throw new DomainException('Лимит 200 товаров.');$w['shop'][$product['id']]=$product;kf_audit($w,'admin-product','',$product['name']);return;}if(!is_string($id)||!isset($w['clubs'][$id]))throw new DomainException('Клуб не найден.');if($op==='club'){$name=kf_text($v['name']??null,160);foreach($w['clubs'] as $other=>$c)if($other!==$id&&$c['name']===$name)throw new DomainException('Такой клуб уже существует.');$w['clubs'][$id]['name']=$name;kf_audit($w,'admin-club',$id,$name);}elseif($op==='money'){$amount=kf_int($v['amount']??null,1,10000000);$next=kf_balance($w,$id)+$amount;if($next>100000000)throw new DomainException('Превышен лимит баланса.');$w['wallets'][$id]=$next;kf_audit($w,'admin-money',$id,'Пополнение администратором',$amount);}elseif($op==='money-remove'){$amount=kf_int($v['amount']??null,1,100000000);$balance=kf_balance($w,$id);if($amount>$balance)throw new DomainException('Недостаточно KC для списания.');$reason=kf_text($v['reason']??null,400);if(($v['expectedBalance']??null)!==$balance)throw new DomainException('Баланс изменился. Обнови данные и подтверди списание заново.');$w['wallets'][$id]=$balance-$amount;kf_audit($w,'admin-money-remove',$id,'Списание администратором · '.$reason,-$amount);}elseif($op==='grant'){kf_deliver($w,$id,(string)($v['product']??''),true);}elseif($op==='crest'){kf_crest_change($w,$id,$v,true);}else throw new DomainException('Неизвестная операция.');}
function kf_hotel_catalog(): array {
 return [1=>[1000,8],2=>[2800,21],3=>[6000,45],4=>[13500,95],5=>[25000,180]];
}
function kf_president_income(array $w,string $id,int $base): int {
 $bonus=min(50,max(0,kf_club_role_level($w,$id,'president')-1)*2);
 return (int)floor($base*(100+$bonus)/100);
}
function kf_hotel_public(array $w,string $id,string $uid): array {
 $h=$w['hotels'][$id]??[];$stars=$h['stars']??0;$offers=[];$catalog=kf_hotel_catalog();
 foreach($catalog as $tier=>[$value,$daily])$offers[]=['stars'=>$tier,'value'=>$value,'price'=>max(0,$value-($catalog[$stars][0]??0)),'daily'=>kf_president_income($w,$id,$daily)];
 return ['stars'=>$stars,'daily'=>kf_president_income($w,$id,$catalog[$stars][1]??0),'total'=>$h['total']??0,'canBuy'=>kf_owner_president($w,$id,$uid),'catalog'=>$offers];
}
function kf_hotel_upgrade(array &$w,string $id,array $v): void {
 if(kf_club_live($w,$id))throw new DomainException('Дождись завершения матча.');
 $tier=$v['stars']??null;$catalog=kf_hotel_catalog();$current=$w['hotels'][$id]['stars']??0;
 if(!is_int($tier)||!isset($catalog[$tier])||$tier<=$current)throw new DomainException('Выбери гостиницу более высокой категории.');
 $price=$catalog[$tier][0]-($catalog[$current][0]??0);
 if(($v['price']??null)!==$price)throw new DomainException('Стоимость изменилась. Обнови окно.');
 kf_spend($w,$id,$price,'Гостиница · '.$tier.'★');
 $w['hotels'][$id]=['stars'=>$tier,'lastDay'=>kf_clock($w),'total'=>$w['hotels'][$id]['total']??0];
}
function kf_hotel_buy(array &$w,string $uid,array $v): void {
 $id=kf_mine($w,$uid);
 if(!$id||!kf_owner_president($w,$id,$uid))throw new DomainException('Покупку гостиницы подтверждает президент.');
 kf_hotel_upgrade($w,$id,$v);
}
function kf_hotel_day(array &$w): void {
 $day=kf_clock($w);$catalog=kf_hotel_catalog();
 foreach($w['hotels']??[] as $id=>$h){
  if(!empty($w['clubs'][$id]['retired'])||($h['lastDay']??$day)>=$day||!isset($catalog[$h['stars']])||(empty($w['clubs'][$id]['owner'])&&empty($w['clubs'][$id]['bankOwned']))||!empty($w['clubs'][$id]['bankrupt']))continue;
  $w['hotels'][$id]['lastDay']=$day;$balance=kf_balance($w,$id);
  $income=max(0,min(kf_president_income($w,$id,$catalog[$h['stars']][1]),100000000-$balance));
  $w['wallets'][$id]=$balance+$income;$w['hotels'][$id]['total']+=$income;
  kf_audit($w,'hotel',$id,'Гостиница · '.$h['stars'].'★ · '.kf_calendar_date($w,$day),$income);
 }
}
function kf_stadium_catalog(): array {
 return [5000=>0,7000=>2400,10000=>4800,20000=>12000,50000=>36000,70000=>56000];
}
function kf_stadium_capacity(array $w,string $id): int {
 return $w['stadiums'][$id]['capacity']??5000;
}
function kf_stadium_buy(array &$w,string $uid,array $v): void {
 $id=kf_mine($w,$uid);if(!$id||!kf_owner_president($w,$id,$uid))throw new DomainException('Стадион может купить только президент клуба.');
 kf_stadium_upgrade($w,$id,$v);
}
function kf_stadium_upgrade(array &$w,string $id,array $v): void {
 if(kf_club_live($w,$id))throw new DomainException('Сначала дождись завершения матча.');
 $size=$v['capacity']??null;$prices=kf_stadium_catalog();
 if(!is_int($size)||!isset($prices[$size])||$size<=kf_stadium_capacity($w,$id))throw new DomainException('Выбери стадион большей вместимости.');
 if(($v['price']??null)!==$prices[$size])throw new DomainException('Цена стадиона изменилась.');
 kf_spend($w,$id,$prices[$size],'Покупка стадиона · '.$size.' мест');
 $w['stadiums'][$id]['capacity']=$size;
}
function kf_stadium_attendance(array $w,string $id,array $rows,bool $youth=false): array {
 $capacity=kf_stadium_capacity($w,$id);$rank=0;$played=0;
 foreach($rows as $i=>$row)if($row['id']===$id){$rank=$i+1;$played=$row['p'];break;}
 $position=$played>=2&&$rank?1-($rank-1)/max(1,count($rows)-1):.5;
 $recent=0;$points=0;
 $events=$youth?array_map(fn($round)=>['type'=>'league','matches'=>$round],$w['youthRounds']??[]):$w['results'];
 foreach(array_reverse($events) as $e){
  if($e['type']!=='league')continue;
  foreach($e['matches'] as $m)if($m['home']===$id||$m['away']===$id){$points+=$m['winner']===$id?3:($m['winner']===null?1:0);$recent++;break;}
  if($recent>=5)break;
 }
 $form=$recent?$points/($recent*3):.45;
 $players=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);$stars=0;$draw=0;
 foreach($players as $p)if($p['rating']>=85){$stars++;$draw+=.025+($p['rating']-85)*.002;}
 $fraction=min(1,.24+.42*$form+.40*$position+min(.18,$draw))*($youth?.82:1);
 $fans=min($capacity,(int)round($capacity*$fraction/25)*25);
 return ['capacity'=>$capacity,'attendance'=>$fans,'fill'=>(int)round(100*$fans/$capacity),'income'=>kf_president_income($w,$id,intdiv($fans,$youth?65:45)),'stars'=>$stars];
}
function kf_stadium_settle(array &$w,array $event,bool $youth=false): void {
 if(!$youth&&(empty($event['scheduled'])||!empty($event['friendly'])||isset($event['extra'])))return;
 $tables=$youth?kf_youth_tables($w):[];$last=$youth?'youthLast':'last';
 foreach($event['matches'] as $m){
  $id=$m['home'];$club=$w['clubs'][$id];
  if(($club['owner']===null&&!kf_auto_club($w,$id))||($w['stadiums'][$id][$last]['event']??null)===$event['id'])continue;
  $level=$club['level'];$tables[$level]??=kf_rows($w,$level);
  $estimate=kf_stadium_attendance($w,$id,$tables[$level],$youth);
  $balance=kf_balance($w,$id);$income=max(0,min($estimate['income'],100000000-$balance));
  $w['wallets'][$id]=$balance+$income;
  $w['stadiums'][$id][$last]=array_replace($estimate,['income'=>$income,'event'=>$event['id'],'day'=>kf_clock($w),'opponent'=>$m['away']]);
  $w['stadiums'][$id]['income']=($w['stadiums'][$id]['income']??0)+$income;
  kf_audit($w,'stadium-gate',$id,($youth?'Билеты U19':'Билеты').' · '.$estimate['attendance'].' зрителей',$income);
 }
}
function kf_stadium_public(array $w,string $id,string $uid,array $rows,array $youthRows=[]): array {
 return kf_stadium_attendance($w,$id,$rows)+['last'=>$w['stadiums'][$id]['last']??null,'total'=>$w['stadiums'][$id]['income']??0,'canBuy'=>kf_owner_president($w,$id,$uid),
  'youth'=>kf_stadium_attendance($w,$id,$youthRows,true)+['last'=>$w['stadiums'][$id]['youthLast']??null],
  'catalog'=>array_map(fn($size,$price)=>['capacity'=>$size,'price'=>$price],array_keys(kf_stadium_catalog()),array_values(kf_stadium_catalog()))];
}
function kf_coach_profiles(array $w,string $id): array {
 $coaches=$w['clubs'][$id]['coaches']??[];
 foreach($coaches as $team=>&$coach){
  if(!isset($coach['profile']))continue;
  $tier=$coach['tier']??'red';$level=$tier==='green'?3:(kf_coach_catalog($team)[$tier]['level']??1);
  $coach=kf_as_coach($coach,$level,$w['seed'].'|'.$id.'|'.$team);
 }
 unset($coach);
 return $coaches;
}
function kf_store_public(array $w,?string $uid,?PDO $db=null,?array $viewerAccount=null): array {if(($w['shopVersion']??0)<8)kf_add_single_staff_offers($w);$id=kf_mine($w,$uid);return ['divisionNames'=>$w['divisionNames']??KF_NAMES,'shop'=>array_values(array_map(function($p){if(isset($p['player']))$p['player']=kf_player_nationality($p['player']);if(isset(KF_STAFF_ROLES[$p['type']??'']))$p['name']=KF_STAFF_ROLES[$p['type']];return $p;},array_filter($w['shop']??[],fn($p)=>$p['active']&&kf_staff_offer_available($p)))),'employment'=>kf_employment_public($w,$uid),'profession'=>$id?kf_user_role($w,$id,$uid):null,'careerRank'=>kf_career_rank((int)($w['managers'][$uid]['xp']??0)),'canFound'=>kf_career_can_found($w,$uid),'founding'=>$uid!==null&&$id===null?kf_career_found_quote($w):null,'restart'=>kf_bank_restart($w,$uid),'canTopUp'=>$id!==null&&in_array(kf_user_role($w,$id,$uid),['manager','president'],true),'finance'=>$id&&kf_user_role($w,$id,$uid)!=='coach'?kf_finance_summary($w,$id):null,'managerPromotion'=>$id&&kf_user_role($w,$id,$uid)==='coach'&&!isset($w['employees'][$id]['manager'])?KF_MANAGER_PROMOTION_PRICE:null,'staffCandidates'=>$id?array_reduce($w['shop']??[],function($out,$p)use($w,$id){if(!empty($p['active'])&&kf_staff_offer_available($p)&&in_array($p['type'],['club-manager','coach-main','coach-youth','coach-keeper','coach-reserve'],true))$out[$p['id']]=kf_staff_candidates($w,$id,$p);return $out;},[]):[],'contracts'=>kf_contract_public($w,$uid),'staffDevelopment'=>kf_staff_dev_public($w,$id,$uid,$db,$viewerAccount),'coaches'=>$id?kf_coach_profiles($w,$id):[],'psychologists'=>$id?($w['clubs'][$id]['psychologists']??[]):[],'reserve'=>$id?array_map('kf_approval_player',kf_reserve_players($w,$id)):[],'growth'=>$id?kf_staff_growth($w,$id):1,'mainLimit'=>KF_MAIN_SQUAD_SIZE,'reserveManual'=>$id&&isset($w['reserveSelection'][$id]),'quickSale'=>$id?kf_quick_sale_allowed($w,$id,$uid):false,'taskCatalog'=>kf_task_catalog(),'staffTasks'=>$id?($w['clubs'][$id]['staffTasks']??[]):[],'sportControl'=>$id?kf_sport_control_public($w,$id,$uid):null,'staffRequests'=>$id&&kf_owner_president($w,$id,$uid)?array_map(fn($q)=>kf_staff_request_public($w,$id,$q),kf_staff_requests($w,$id)):[],'telegram'=>$id&&kf_owner_president($w,$id,$uid)?kf_telegram_public($w,$uid):null,'presidentPrice'=>kf_president_price($w),'president'=>$id?kf_owner_president($w,$id,$uid):false,'clubManager'=>$id&&kf_owner_president($w,$id,$uid)?($w['clubs'][$id]['clubManager']??null):null,'wallet'=>$id&&kf_user_role($w,$id,$uid)!=='coach'?kf_balance($w,$id):null,'inventory'=>$id?($w['inventory'][$id]??['logos'=>0,'kits'=>[]]):null,'playerCount'=>array_sum(array_map(fn($club)=>count($w['rosterOverrides'][$club]??array_fill(0,23,null))+count($w['extraPlayers'][$club]??[]),array_keys($w['clubs'])))];}
function kf_admin_audit_view(array $w): array {
 $rows=array_reverse(array_slice($w['audit'],-100));
 foreach($rows as &$row)if($row['type']==='hotel'){
  $row['detail']=preg_replace_callback('/день (\d+)$/u',fn($m)=>kf_calendar_date($w,(int)$m[1]),$row['detail']);
 }
 unset($row);return $rows;
}
function kf_admin_view(array $w): array {$clubs=[];foreach($w['clubs'] as $id=>$c){if(!empty($c['retired']))continue;$c['balance']=kf_balance($w,$id);$c['managed']=$c['owner']!==null;unset($c['owner'],$c['origin'],$c['logo']);$clubs[]=$c;}return ['calendar'=>kf_calendar_public($w),'economy'=>kf_economy($w),'trainingCatalog'=>kf_training_catalog($w),'extraTournaments'=>kf_extra_public($w),'coachStartDivisions'=>kf_career_start_divisions($w),'coachStartLeagues'=>kf_career_start_leagues($w),'clubs'=>$clubs,'divisions'=>$w['divisionNames'],'officialLeagues'=>kf_official_public($w),'officialCalendarSlots'=>kf_official_calendar_slots($w),'seasonRounds'=>kf_official_rounds($w),'shop'=>array_values($w['shop']),'audit'=>kf_admin_audit_view($w),'season'=>$w['season'],'round'=>$w['round']];}

function kf_world_prospects(array $w): array {$pools=json_decode('[["Бразилия","BR","Лукас Тиаго Рафаэл Габриэл Винисиус Матеус","Силва Сантос Коста Алмейда Рибейро Перейра"],["Аргентина","AR","Матео Хоакин Томас Николас Леандро Хулиан","Феррейра Гомес Соса Ромеро Молина Перес"],["Испания","ES","Альваро Даниэль Марк Пабло Уго Диего","Гарсия Лопес Мартин Руис Торрес Наварро"],["Франция","FR","Луи Тео Жюль Антуан Максим Ноа","Дюран Лоран Моро Лефевр Ришар Бернар"],["Германия","DE","Лукас Феликс Йонас Леон Эмиль Никлас","Мюллер Вебер Вагнер Фишер Келлер Беккер"],["Англия","GB","Оливер Джеймс Джек Итан Ноа Чарли","Уилсон Тейлор Браун Кларк Уокер Рид"],["Италия","IT","Лоренцо Маттео Марко Андреа Лука Федерико","Росси Риччи Конти Марино Феррари Галли"],["Португалия","PT","Диогу Жуан Рубен Тиаго Андре Педру","Силва Соареш Феррейра Карвалью Кошта Пинту"],["Нидерланды","NL","Дан Сем Лукас Юри Йорис Том","Де Врис Янсен Баккер Виссер Смит Бос"],["Япония","JP","Харуто Рэн Юто Такуми Кайто Сота","Танака Сато Кобаяси Ито Накамура Ямамото"],["Марокко","MA","Амир Юсеф Амин Анас Омар Хамза","Бенали Идрисси Амрани Тази Мансури Алауи"],["Сенегал","SN","Мамаду Ибраима Мусса Шейх Абду Исса","Диоп Ндиайе Фаль Сарр Гейе Ба"],["Нигерия","NG","Чиди Эмека Виктор Икенна Самуэль Даниэль","Океке Адееми Балогун Оби Уче Окоро"],["Турция","TR","Эмир Арда Керем Бурак Мерт Озан","Йылмаз Кая Демир Челик Акын Айдын"],["Россия","RU","Александр Артём Максим Иван Никита Тимур","Соколов Орлов Волков Морозов Кузнецов Попов"],["Южная Корея","KR","Минджун Джихун Хёнджун Сону Минхо Чжину","Ким Ли Пак Чхве Чон Хан"]]',true,512,JSON_THROW_ON_ERROR);$out=[];$claimed=$w['worldProspectSigned']??[];$cycle=$w['season'];for($i=0;$i<96;$i++){$id='world-v2-'.$cycle.'-p'.($i+1);if(isset($claimed[$id]))continue;$key=$w['seed'].'|'.$id;[$countryName,$country,$first,$last]=$pools[$i%count($pools)];$first=explode(' ',$first);$last=explode(' ',$last);$position=['ВРТ','ЗАЩ','ПЗ','НАП'][($i+(int)$w['season'])%4];$age=14+kf_rand($key.'age',7);$elite=$i===95;$base=$elite?80+kf_rand($key.'rating',13):25+kf_rand($key.'rating',51);$potential=$elite?min(99,$base+3+kf_rand($key.'pot',7)):min(89,$base+8+kf_rand($key.'pot',17));$weights=['ВРТ'=>['keeping'=>6,'passing'=>1,'stamina'=>1],'ЗАЩ'=>['defense'=>5,'pace'=>2,'passing'=>2,'stamina'=>1],'ПЗ'=>['passing'=>4,'dribbling'=>2,'defense'=>2,'attack'=>1,'stamina'=>1],'НАП'=>['attack'=>5,'dribbling'=>2,'pace'=>2,'stamina'=>1]][$position];$skills=[];$sum=0;foreach(['attack','defense','dribbling','passing','pace','stamina','keeping'] as $k){$skills[$k]=$k==='keeping'&&$position!=='ВРТ'?8+kf_rand($key.$k,13):(isset($weights[$k])?($elite?$base:max(8,min(79,$potential,$base+kf_rand($key.$k,9)-4))):max(8,min($potential,$base-14+kf_rand($key.$k,15))));$sum+=$skills[$k]*($weights[$k]??0);}$rating=(int)round($sum/array_sum($weights));$price=max(35,(int)ceil((20+$rating*1.5+max(0,$potential-$rating)*.9+($age<=21?20:($age>=30?-15:0)))*($age<=21?1.12:($age>=30?.82:1))*(.65+$rating/100)/5)*5);if($elite)$price=max(2000,$price*8);$out[]=['annualTalent'=>$elite,'id'=>$id,'name'=>$first[kf_rand($key.'first',count($first))].' '.$last[kf_rand($key.'last',count($last))],'country'=>$country,'countryName'=>$countryName,'position'=>$position,'age'=>$age,'rating'=>$rating,'potential'=>$potential,'skills'=>$skills,'price'=>$price];}return $out;}
function kf_buy_prospect(array &$w,string $club,string $id,int $price): void {$p=null;foreach(kf_world_prospects($w) as $candidate)if($candidate['id']===$id){$p=$candidate;break;}if(!$p||$p['price']!==$price)throw new DomainException('Предложение изменилось. Обнови каталог.');$roster=kf_roster($w,$club);if(count($roster)+kf_loan_reserved($w,$club)>=30)throw new DomainException('Состав заполнен.');$balance=kf_balance($w,$club);if($balance<$price)throw new DomainException('Недостаточно KC.');$p['number']=max(array_column($roster,'number'))+1;unset($p['price']);$roster[]=$p;kf_save_roster($w,$club,$roster);kf_market_history($w,$p,null,$club,$price,'world');$w['worldProspectSigned'][$id]=$club;$w['wallets'][$club]=$balance-$price;kf_audit($w,'world-prospect',$club,$p['name'],-$price);}

/* Server-owned economy. Salary units are not real money and cannot be withdrawn. */
const KF_SCOUT_REGION_RATES=['Europe'=>100,'Asia'=>115,'Africa'=>125,'NorthAmerica'=>140,'SouthAmerica'=>150,'Oceania'=>175];
const KF_KC_TIERS=[['id'=>'starter','kc'=>500,'rub'=>99],['id'=>'club','kc'=>1200,'rub'=>199],['id'=>'pro','kc'=>3300,'rub'=>499],['id'=>'elite','kc'=>7000,'rub'=>999],['id'=>'arena','kc'=>20000,'rub'=>2590],['id'=>'champion','kc'=>50000,'rub'=>6290],['id'=>'legend','kc'=>100000,'rub'=>11990]];
function kf_economy(array $w): array {
 $e=$w['economy']??[];
 // Keep the four existing prices when upgrading saved seasons.
 $e['packages']=array_replace(KF_KC_TIERS,$e['packages']??[]);if(kf_max_division($w)===6){$e['leaguePrizes']??=[1=>[5000,3000,1800],2=>[3000,1800,1000],3=>[1800,1100,650],4=>[1100,650,400],5=>[700,400,250]];$e['leaguePrizes'][6]??=[500,280,150];}
 return $e+['scoutRegionRates'=>KF_SCOUT_REGION_RATES,'presidentPrice'=>2000,'salaryPerKC'=>5,'trainPlayer'=>48,'trainTeam'=>160,'masseur'=>150,'therapist'=>300,'surgeon'=>500,'transferPercent'=>70,'matchWin'=>100,'matchDraw'=>50,'matchLoss'=>20,'khGroupWin'=>100,'cupParticipation'=>0,'cupPrizes'=>[100,150,250,400,650,1000,2500],'superPrizes'=>['Четвертьфинал'=>400,'Полуфинал'=>750,'Финал'=>2000],'leaguePrizes'=>[1=>[5000,3000,1800],2=>[3000,1800,1000],3=>[1800,1100,650],4=>[1100,650,400],5=>[700,400,250]],'youthPrizes'=>[300,180,100],'scoutBasicHire'=>250,'scoutProHire'=>900,'scoutEliteHire'=>2500,'scoutBasicFee'=>100,'scoutProFee'=>240,'scoutEliteFee'=>600];}
function kf_economy_change(array &$w,array $v): void {$e=kf_economy($w);if(array_key_exists('presidentPrice',$v))$e['presidentPrice']=kf_int($v['presidentPrice'],1,100000);foreach(['salaryPerKC'=>[1,1000],'trainPlayer'=>[1,100000],'trainTeam'=>[1,100000],KF_DOCTOR=>[1,100000],'transferPercent'=>[10,200]] as $k=>[$lo,$hi])$e[$k]=kf_int($v[$k]??null,$lo,$hi);$packs=$v['packages']??null;if(!is_array($packs)||!array_is_list($packs)||count($packs)!==count(KF_KC_TIERS))throw new DomainException('Обнови страницу и проверь семь тарифов.');
 $lastKc=0;$lastRub=0;
 foreach(KF_KC_TIERS as $i=>$tier){
  $kc=kf_int($packs[$i]['kc']??null,1,100000);$rub=kf_int($packs[$i]['rub']??null,10,100000);
  if($kc<=$lastKc||$rub<=$lastRub)throw new DomainException('Количество KC и цены должны расти от пакета к пакету.');
  if($i===count(KF_KC_TIERS)-1&&$kc!==100000)throw new DomainException('Максимальный пакет должен содержать 100 000 KC.');
  $e['packages'][$i]=['id'=>$tier['id'],'kc'=>$kc,'rub'=>$rub];$lastKc=$kc;$lastRub=$rub;
 }
 foreach(['matchWin','matchDraw','matchLoss','khGroupWin','cupParticipation','scoutBasicHire','scoutProHire','scoutEliteHire','scoutBasicFee','scoutProFee','scoutEliteFee'] as $k)if(array_key_exists($k,$v))$e[$k]=kf_int($v[$k],0,100000);
 if(array_key_exists('scoutRegionRates',$v)){
  $rates=$v['scoutRegionRates'];
  if(!is_array($rates)||count($rates)!==count(KF_SCOUT_REGION_RATES))throw new DomainException('Укажи тарифы для всех регионов.');
  foreach(KF_SCOUT_REGION_RATES as $region=>$_)$e['scoutRegionRates'][$region]=kf_int($rates[$region]??null,1,500);
 }
 foreach(['cupPrizes','superPrizes','leaguePrizes','youthPrizes'] as $key)if(array_key_exists($key,$v)){
  $read=function($input,$shape)use(&$read){if(!is_array($input)||count($input)!==count($shape))throw new DomainException('Некорректный набор призовых.');$out=[];foreach($shape as $k=>$old)$out[$k]=is_array($old)?$read($input[$k]??null,$old):kf_int($input[$k]??null,0,100000);return $out;};$e[$key]=$read($v[$key],$e[$key]);
 }
 if(isset($v['trainingPrices'])){$prices=[];foreach(kf_training_catalog($w) as $key=>$course)$prices[$key]=kf_int($v['trainingPrices'][$key]??null,1,100000);$e['trainingPrices']=$prices;}
 $w['economy']=$e;kf_audit($w,'admin-economy','','Настройки игровой экономики');}
function kf_profile_purchase(array &$w,string $uid,array $v): void {
 if(kf_mine($w,$uid))throw new DomainException('Личный магазин доступен свободному специалисту.');
 $id=$v['product']??null;$item=is_string($id)?($w['shop'][$id]??null):null;
 if(!$item||empty($item['active'])||!in_array($item['type'],['avatar','initials'],true)||($item['stock']!==null&&$item['stock']<1))throw new DomainException('Личная услуга недоступна.');
 $rate=kf_economy($w)['salaryPerKC'];if(($v['expectedPrice']??null)!==$item['price']||($v['rate']??null)!==$rate)throw new DomainException('Цена изменилась. Обнови магазин.');
 $p=&$w['managers'][$uid];$cost=$item['price']*$rate;if(($p['wallet']??0)<$cost)throw new DomainException('Недостаточно личных средств.');
 $type=$item['type'];$value=$type==='avatar'?kf_logo($v['image']??null):kf_text($v['initials']??null,96);$key=$type==='avatar'?'profileAvatar':'profileInitials';
 if(($p[$key]??null)===$value)throw new DomainException('Данные не изменились.');
 $p[$key]=$value;$p['wallet']-=$cost;if($item['stock']!==null)$w['shop'][$id]['stock']--;
 kf_audit($w,'profile-purchase','','Аккаунт '.$uid.' · '.$item['name'],-$item['price']);
 kf_manager_mail($w,$uid,'profile-purchase-'.bin2hex(random_bytes(12)),'Личная покупка',$item['name'].' · списано '.$cost.' личных ед.');
}
function kf_salary_exchange(array &$w,string $uid,array $v): void {$id=kf_mine($w,$uid);if(!$id)throw new DomainException('Сначала возглавь клуб.');$rate=kf_economy($w)['salaryPerKC'];if(($v['rate']??null)!==$rate)throw new DomainException('Курс изменился.');$kc=kf_int($v['kc']??null,1,1000000);$cost=$kc*$rate;$p=&$w['managers'][$uid];if(($p['wallet']??0)<$cost)throw new DomainException('Недостаточно личных средств.');if(kf_balance($w,$id)+$kc>100000000)throw new DomainException('Лимит баланса клуба.');$p['wallet']-=$cost;$w['wallets'][$id]=kf_balance($w,$id)+$kc;kf_audit($w,'salary-exchange',$id,'Обмен зарплаты: '.$cost.' ед.',$kc);}
function kf_extra_generated_club(array &$w,string $leagueId,int $index,int $level,string $nameMode,int $entryFee): string {
 $prefix=['Каспий','Ахульго','Сулак','Горец','Самур','Гуниб','Шамиль','Терек','Альбури','Кавказ','Бархан','Гранит','Атлас','Орион','Феникс','Арарат','Эльбрус','Дарьял','Бештау','Аргун'];
 $suffix=['ФК','Юнайтед','Сити','Атлетик','Олимп','Спортинг','Динамо','Академия','Рейсинг','Виктория'];
 $cities=['Махачкала','Дербент','Каспийск','Хасавюрт','Буйнакск','Избербаш','Гуниб','Кизляр','Грозный','Нальчик','Владикавказ','Ставрополь','Черкесск','Пятигорск'];
 $seed=$w['seed'].'|extra-league|'.$leagueId.'|'.$index.'|'.$w['season'];$base=$prefix[kf_rand($seed.'-prefix',count($prefix))].' '.$suffix[kf_rand($seed.'-suffix',count($suffix))];$name=$base;$attempt=1;
 while(count(array_filter($w['clubs'],fn($c)=>$c['name']===$name))>0){$name=$base.' '.$attempt;$attempt++;if($attempt>100)throw new DomainException('Не удалось подобрать уникальное название новой команды.');}
 $id='league-team-'.substr(hash('sha256',$seed.'|'.bin2hex(random_bytes(8))),0,18);$color=['#b6f66c','#57a1ed','#e66a6a','#e6b35c','#a78bfa'][kf_rand($seed.'-color',5)];
 $w['clubs'][$id]=['id'=>$id,'name'=>$name,'city'=>$cities[kf_rand($seed.'-city',count($cities))],'level'=>$level,'origin'=>$level,'color'=>$color,'crest'=>kf_found_crest(null,$color),'owner'=>null,'rosterSeed'=>bin2hex(random_bytes(16)),'nameMode'=>$nameMode,'customLeagueOnly'=>true,'customLeagueId'=>$leagueId];
 $w['wallets'][$id]=max(1000,$entryFee);$w['inventory'][$id]=['logos'=>0,'kits'=>[]];$w['extraPlayers'][$id]=[];return $id;
}
function kf_extra_rule_values(array $w,string $id,array $v,int $limit): array {
 $promoteTo=$v['promoteTo']??'';$relegateTo=$v['relegateTo']??'';
 if(!is_string($promoteTo)||!is_string($relegateTo))throw new DomainException('Выбери лиги для переходов.');
 $promoteCount=kf_int($v['promoteCount']??0,0,10);$playoffCount=kf_int($v['playoffCount']??0,0,10);$relegateCount=kf_int($v['relegateCount']??0,0,10);
 if($promoteCount+$playoffCount+$relegateCount>$limit)throw new DomainException('Число переходов превышает количество команд лиги.');
 if($promoteTo===''&&($promoteCount||$playoffCount))throw new DomainException('Для повышения выбери целевую лигу.');
 if($relegateTo===''&&$relegateCount)throw new DomainException('Для вылета выбери целевую лигу.');
 if($promoteTo!==''&&$relegateTo!==''&&$promoteTo===$relegateTo)throw new DomainException('Лига повышения и вылета должны отличаться.');
 foreach([['id'=>$promoteTo,'count'=>$promoteCount+$playoffCount,'label'=>'повышения'],['id'=>$relegateTo,'count'=>$relegateCount,'label'=>'вылета']] as $rule){
  if($rule['id']==='')continue;$target=$w['extraTournaments'][$rule['id']]??null;
  if($rule['id']===$id||!is_array($target)||($target['format']??null)!=='league'||!empty($target['cancelled']))throw new DomainException('Целевая лига для '.$rule['label'].' не найдена.');
  if(($target['status']??'')==='active')throw new DomainException('Сначала заверши действующий сезон целевой лиги.');
  if(count($target['participants']??[])!==($target['limit']??0))throw new DomainException('Сначала заполни все места в целевой лиге.');
  if($rule['count']>count($target['participants']))throw new DomainException('В целевой лиге недостаточно команд для переходов.');
 }
 if($playoffCount>0&&$promoteTo==='')throw new DomainException('Стыковые матчи требуют лигу для повышения.');
 return ['promoteTo'=>$promoteTo,'promoteCount'=>$promoteCount,'playoffCount'=>$playoffCount,'relegateTo'=>$relegateTo,'relegateCount'=>$relegateCount];
}
function kf_extra_create(array &$w,array $v): void {
 if(count(array_filter($w['extraTournaments']??[],fn($t)=>($t['status']??'')!=='finished'))>=8)throw new DomainException('Лимит восьми незавершённых турниров.');
 $type=$v['format']??'';if(!in_array($type,['league','cup'],true))throw new DomainException('Выбери формат турнира.');
 $max=$type==='league'?20:16;$limit=kf_int($v['limit']??null,4,$max);if($limit%2)throw new DomainException('Число участников должно быть чётным.');
 $name=kf_text($v['name']??null,120);$prizes=[];foreach([0,1,2] as $i)$prizes[]=kf_int($v['prizes'][$i]??null,0,100000);
 if($prizes[1]>$prizes[0]||$prizes[2]>$prizes[1]||($type==='cup'&&$prizes[2]!==0))throw new DomainException('Проверь распределение призов (для кубка — первое и второе место).');
 $entry=kf_int($v['entryFee']??0,0,100000);$participation=kf_int($v['participation']??0,0,100000);$win=kf_int($v['winReward']??0,0,100000);
 $id='extra-'.bin2hex(random_bytes(8));$mode=$type==='league'?($v['teamMode']??'select'):'select';if(!in_array($mode,['select','generate'],true))throw new DomainException('Выбери способ формирования состава лиги.');
 $teamLevel=$type==='league'?kf_int($v['teamLevel']??kf_max_division($w),1,kf_max_division($w)):5;$nameMode=$v['nameMode']??'auto';if(!in_array($nameMode,['auto','caucasus','russia','world'],true))throw new DomainException('Выбери стиль генерации игроков.');
 $rules=$type==='league'?kf_extra_rule_values($w,$id,$v,$limit):['promoteTo'=>'','promoteCount'=>0,'playoffCount'=>0,'relegateTo'=>'','relegateCount'=>0];
 $selected=$v['clubs']??[];if(!is_array($selected)||count($selected)>$limit)throw new DomainException('Некорректный список участников.');$selected=array_values(array_unique($selected));
 if($mode==='generate'&&$selected)throw new DomainException('Для генерации новых команд не выбирай существующие клубы.');
 if($mode==='select')foreach($selected as $club){if(!is_string($club)||!isset($w['clubs'][$club])||!empty($w['clubs'][$club]['customLeagueOnly'])||!empty($w['clubs'][$club]['bankrupt'])||!empty($w['clubs'][$club]['bankOwned']))throw new DomainException('Выбери существующие доступные клубы.');}
 $w['extraTournaments'][$id]=['id'=>$id,'name'=>$name,'format'=>$type,'limit'=>$limit,'prizes'=>$prizes,'entryFee'=>$entry,'participation'=>$participation,'winReward'=>$win,'paid'=>[],'participants'=>[],'invitations'=>[],'status'=>'open','stages'=>[],'playoffStages'=>[],'playoffResults'=>[],'champion'=>null,'ranking'=>[],'season'=>$w['season'],'teamMode'=>$mode,'generated'=>$mode==='generate','teamLevel'=>$teamLevel,'nameMode'=>$nameMode]+$rules;
 if($mode==='generate')for($i=0;$i<$limit;$i++)$w['extraTournaments'][$id]['participants'][]=kf_extra_generated_club($w,$id,$i+1,$teamLevel,$nameMode,$entry);
 elseif($selected)kf_extra_invite($w,$id,$selected);
 kf_audit($w,'admin-tournament','',$name.' · '.($type==='league'?'лига':'кубок').' · '.$limit.' команд');
}
function kf_extra_configure(array &$w,array $v): void {
 $id=$v['id']??null;if(!is_string($id)||!isset($w['extraTournaments'][$id]))throw new DomainException('Лига не найдена.');
 $t=&$w['extraTournaments'][$id];if(($t['format']??null)!=='league'||$t['status']!=='open')throw new DomainException('Настройки можно менять только до запуска лиги.');
 $rules=kf_extra_rule_values($w,$id,$v,(int)$t['limit']);$prizes=[];foreach([0,1,2] as $i)$prizes[]=kf_int($v['prizes'][$i]??null,0,100000);
 if($prizes[1]>$prizes[0]||$prizes[2]>$prizes[1])throw new DomainException('Призы должны уменьшаться от первого места к третьему.');
 $t['name']=kf_text($v['name']??$t['name'],120);$t+=$rules;$t['promoteTo']=$rules['promoteTo'];$t['promoteCount']=$rules['promoteCount'];$t['playoffCount']=$rules['playoffCount'];$t['relegateTo']=$rules['relegateTo'];$t['relegateCount']=$rules['relegateCount'];$t['prizes']=$prizes;
 $t['entryFee']=kf_int($v['entryFee']??0,0,100000);$t['participation']=kf_int($v['participation']??0,0,100000);$t['winReward']=kf_int($v['winReward']??0,0,100000);
 kf_audit($w,'admin-league-config',$id,'Обновлены правила лиги · '.$t['name']);
}

function kf_extra_join(array &$w,string $uid,string $id): void {$club=kf_mine($w,$uid);$t=&$w['extraTournaments'][$id];if(!$club||!is_array($t)||$t['status']!=='open')throw new DomainException('Регистрация закрыта.');if(in_array($club,$t['participants'],true)||count($t['participants'])>=$t['limit'])throw new DomainException('Клуб уже зарегистрирован или нет мест.');if(isset($t['invitations'])&&($t['invitations'][$club]??'')!=='pending')throw new DomainException('Требуется действующее приглашение администратора.');$fee=$t['entryFee']??0;if($fee){kf_spend($w,$club,$fee,'Взнос · '.$t['name']);$t['paid'][$club]=$fee;}if(isset($t['invitations']))$t['invitations'][$club]='accepted';$t['participants'][]=$club;kf_audit($w,'tournament-join',$club,$t['name']);}

function kf_extra_invite(array &$w,string $id,array $clubs): void {
 $t=&$w['extraTournaments'][$id];if(!is_array($t)||$t['status']!=='open'||count($clubs)>80)throw new DomainException('Регистрация закрыта.');
 foreach(array_unique($clubs) as $club){
 if(!is_string($club)||!isset($w['clubs'][$club])||!empty($w['clubs'][$club]['retired']))throw new DomainException('Клуб не найден.');
 if(in_array($club,$t['participants'],true)||($t['invitations'][$club]??null)==='pending')continue;
 if(count($t['participants'])>=$t['limit'])break;
 $uid=$w['clubs'][$club]['owner'];$fee=$t['entryFee']??0;
 if($uid===null){if(kf_balance($w,$club)<$fee){$t['invitations'][$club]='declined';continue;}if($fee){kf_spend($w,$club,$fee,'Взнос · '.$t['name']);$t['paid'][$club]=$fee;}$t['participants'][]=$club;$t['invitations'][$club]='accepted';}
 else{$t['invitations'][$club]='pending';kf_calendar_mail($w,$club,'tournament-invite-'.$id.'-'.$club,'Приглашение в турнир',$t['name'].' · взнос '.$fee.' KC. Участие добровольное.');}
 }
}
function kf_extra_decline(array &$w,string $uid,string $id): void {
 $club=kf_mine($w,$uid);if(!$club||($w['extraTournaments'][$id]['status']??'')!=='open'||($w['extraTournaments'][$id]['invitations'][$club]??'')!=='pending')throw new DomainException('Приглашение недоступно.');
 $w['extraTournaments'][$id]['invitations'][$club]='declined';
}

function kf_extra_admin(array &$w,array $v): void {
 $id=$v['id']??'';if(!is_string($id)||!isset($w['extraTournaments'][$id]))throw new DomainException('Турнир не найден.');$t=&$w['extraTournaments'][$id];$mode=$v['mode']??'';
 if($mode==='rename'){
  if(($t['format']??null)!=='league'||!empty($t['cancelled']))throw new DomainException('Лига недоступна для переименования.');
  $t['name']=kf_text($v['name']??null,120);
  kf_audit($w,'admin-league-rename',$id,$t['name']);return;
 }
 if($mode==='restart'){
  if(($t['format']??null)!=='league'||$t['status']!=='finished'||!empty($t['cancelled']))throw new DomainException('Перезапустить можно только завершённую лигу.');
  if(array_filter($w['extraTournaments'],fn($x)=>($x['status']??'')==='active'))throw new DomainException('Сначала заверши другой дополнительный турнир.');
  $t['status']='open';$t['stages']=[];$t['playoffStages']=[];$t['playoffResults']=[];$t['champion']=null;$t['ranking']=[];$t['season']=$w['season'];$t['seasonParticipants']=$t['participants'];$t['paid']=[];unset($t['cancelled']);kf_audit($w,'admin-league-restart',$id,'Повторный запуск · '.$t['name']);return;
 }
 if($t['status']!=='open')throw new DomainException('Регистрация закрыта.');
 if($mode==='invite'){$ids=$v['clubs']??null;if(!is_array($ids))throw new DomainException('Выбери клубы.');kf_extra_invite($w,$id,$ids);return;}
 if($mode==='cancel'){foreach($t['paid']??[] as $club=>$fee){$w['wallets'][$club]=kf_balance($w,$club)+$fee;kf_audit($w,'tournament-refund',$club,$t['name'],$fee);}$t['paid']=[];$t['status']='finished';$t['cancelled']=true;return;}
 if($mode!=='start')throw new DomainException('Некорректное действие.');
 if(array_filter($w['extraTournaments'],fn($x)=>($x['status']??'')==='active'))throw new DomainException('Сначала заверши действующий дополнительный турнир.');
 $ids=$v['clubs']??[];if(!is_array($ids)||count($ids)>20)throw new DomainException('Некорректные участники.');foreach($ids as $club)if(!is_string($club)||!isset($w['clubs'][$club]))throw new DomainException('Клуб не найден.');
 foreach($ids as $club)if(!in_array($club,$t['participants'],true)&&($w['clubs'][$club]['owner']!==null||isset($t['invitations'])))throw new DomainException('Сначала получи согласие приглашённых клубов.');
 $ids=array_values(array_unique(array_merge($t['participants'],$ids)));if(count($ids)!==$t['limit'])throw new DomainException('Заполни все места.');
 foreach($ids as $club)if(!array_key_exists($club,$t['paid']??[])&&kf_balance($w,$club)<($t['entryFee']??0))throw new DomainException('Недостаточно KC у клуба '.$w['clubs'][$club]['name']);
 foreach($ids as $club)if(!array_key_exists($club,$t['paid']??[])&&($t['entryFee']??0)>0){kf_spend($w,$club,$t['entryFee'],'Взнос · '.$t['name']);$t['paid'][$club]=$t['entryFee'];}
 $t['participants']=$ids;$t['seasonParticipants']=$ids;$t['status']='active';$t['season']=$w['season'];$t['stages']=[];$t['playoffStages']=[];$t['playoffResults']=[];$t['champion']=null;$t['ranking']=[];
}

function kf_extra_next(array $w): ?array {
 foreach($w['extraTournaments']??[] as $t){
  if(($t['status']??'')!=='active')continue;$id=$t['id'];$ids=$t['seasonParticipants']??$t['participants'];$byes=[];
  if($t['format']==='league'){
   $round=count($t['stages']);$total=2*(count($ids)-1);if($round<$total){$pairs=kf_schedule($ids)[$round]??[];if(!$pairs)return null;return ['type'=>'league','extra'=>$id,'label'=>$t['name'].' · Тур '.($round+1),'pairs'=>$pairs,'byes'=>[]];}
   $playoffs=(int)($t['playoffCount']??0);$targetId=$t['promoteTo']??'';$leg=count($t['playoffStages']??[]);
   if($playoffs>0&&$targetId!==''&&$leg<2){
    $target=$w['extraTournaments'][$targetId]??null;if(!$target||($target['format']??null)!=='league')return null;
    $sourceRows=kf_extra_rows($t);$targetRows=kf_extra_current_rows($target);$pairs=[];
    for($i=0;$i<$playoffs;$i++){$source=$sourceRows[(int)($t['promoteCount']??0)+$i]['id']??null;$targetIndex=count($targetRows)-1-(int)($t['promoteCount']??0)-$i;$opponent=$targetRows[$targetIndex]['id']??null;if(!$source||!$opponent)return null;$pairs[]=$leg?[$opponent,$source]:[$source,$opponent];}
    return ['type'=>'playoff','extra'=>$id,'extraPhase'=>'playoff','label'=>$t['name'].' · '.($leg?'Ответные стыковые матчи':'Первые стыковые матчи'),'pairs'=>$pairs,'byes'=>[]];
   }
   return null;
  }
  $i=count($t['stages']);if($i){$prev=$t['stages'][$i-1];$ids=array_merge($prev['byes'],array_column($prev['matches'],'winner'));}$ids=kf_shuffle($ids,$w['seed'].$id.$i);$n=1;while($n*2<=count($ids))$n*=2;$games=count($ids)===$n?intdiv($n,2):count($ids)-$n;$pairs=[];for($j=0;$j<$games;$j++)$pairs[]=[$ids[$j*2],$ids[$j*2+1]];$byes=array_slice($ids,$games*2);$label=count($ids)===2?'Финал':(count($ids)===4?'Полуфинал':(count($ids)===8?'Четвертьфинал':(count($ids)===16?'1/8 финала':'Раунд '.($i+1))));
  return ['type'=>'cup','extra'=>$id,'label'=>$t['name'].' · '.$label,'pairs'=>$pairs,'byes'=>$byes];
 }
 return null;
}
function kf_extra_rows(array $t): array {
 $participants=$t['seasonParticipants']??$t['participants'];$rows=[];foreach($participants as $id)$rows[$id]=['id'=>$id,'p'=>0,'w'=>0,'d'=>0,'l'=>0,'gf'=>0,'ga'=>0,'pts'=>0];
 foreach($t['stages']??[] as $e)foreach($e['matches'] as $m){$a=$m['home'];$b=$m['away'];$hg=$m['hg'];$ag=$m['ag'];if(!isset($rows[$a],$rows[$b]))continue;$rows[$a]['p']++;$rows[$b]['p']++;$rows[$a]['gf']+=$hg;$rows[$b]['gf']+=$ag;$rows[$a]['ga']+=$ag;$rows[$b]['ga']+=$hg;if($hg===$ag){$rows[$a]['d']++;$rows[$b]['d']++;$rows[$a]['pts']++;$rows[$b]['pts']++;}else{$win=$hg>$ag?$a:$b;$lose=$win===$a?$b:$a;$rows[$win]['w']++;$rows[$win]['pts']+=3;$rows[$lose]['l']++;}}
 $rows=array_values($rows);usort($rows,fn($a,$b)=>$b['pts']<=>$a['pts']?:($b['gf']-$b['ga'])<=>($a['gf']-$a['ga'])?:$b['gf']<=>$a['gf']?:strcmp($a['id'],$b['id']));return $rows;
}
function kf_extra_current_rows(array $t): array {$copy=$t;$copy['seasonParticipants']=$t['participants']??[];return kf_extra_rows($copy);}
function kf_extra_transfer_team(array &$w,string $from,string $to,string $club,string $reason,array &$moves): void {
 $source=$w['extraTournaments'][$from]??null;$target=$w['extraTournaments'][$to]??null;if(!$source||!$target||!in_array($club,$source['participants'],true))return;
 $w['extraTournaments'][$from]['participants']=array_values(array_filter($w['extraTournaments'][$from]['participants'],fn($id)=>$id!==$club));
 if(!in_array($club,$w['extraTournaments'][$to]['participants'],true))$w['extraTournaments'][$to]['participants'][]=$club;
 unset($w['extraTournaments'][$from]['paid'][$club],$w['extraTournaments'][$to]['paid'][$club]);
 if(!empty($w['clubs'][$club]['customLeagueOnly']))$w['clubs'][$club]['customLeagueId']=$to;
 $moves[]=['club'=>$club,'from'=>$from,'to'=>$to,'reason'=>$reason];
}
function kf_extra_apply_league_moves(array &$w,string $id,array $ranking): array {
 $t=$w['extraTournaments'][$id];$moves=[];$promoteTo=$t['promoteTo']??'';$promote=(int)($t['promoteCount']??0);$playoff=(int)($t['playoffCount']??0);
 if($promoteTo!==''&&isset($w['extraTournaments'][$promoteTo])){
  $targetRows=kf_extra_current_rows($w['extraTournaments'][$promoteTo]);
  for($i=0;$i<$promote;$i++){$up=$ranking[$i]??null;$down=$targetRows[count($targetRows)-1-$i]['id']??null;if(!$up||!$down)continue;kf_extra_transfer_team($w,$promoteTo,$id,$down,'Вылет по итогам лиги',$moves);kf_extra_transfer_team($w,$id,$promoteTo,$up,'Прямое повышение',$moves);}
  foreach($t['playoffResults']??[] as $result){$up=$result['source']??null;$down=$result['target']??null;if(!$up||!$down||($result['qualified']??null)!==$up)continue;kf_extra_transfer_team($w,$promoteTo,$id,$down,'Поражение в стыковых матчах',$moves);kf_extra_transfer_team($w,$id,$promoteTo,$up,'Победа в стыковых матчах',$moves);}
 }
 $relegateTo=$t['relegateTo']??'';$relegate=(int)($t['relegateCount']??0);
 if($relegateTo!==''&&isset($w['extraTournaments'][$relegateTo])){
  $lowerRows=kf_extra_current_rows($w['extraTournaments'][$relegateTo]);$count=count($ranking);
  for($i=0;$i<$relegate;$i++){$down=$ranking[$count-$relegate+$i]??null;$up=$lowerRows[$i]['id']??null;if(!$down||!$up)continue;kf_extra_transfer_team($w,$relegateTo,$id,$up,'Повышение из нижней лиги',$moves);kf_extra_transfer_team($w,$id,$relegateTo,$down,'Вылет в нижнюю лигу',$moves);}
 }
 $w['extraTournaments'][$id]['lastMoves']=$moves;return $moves;
}

function kf_extra_finish(array &$w,array $e): void {
 $id=$e['extra']??'';if(!is_string($id)||!isset($w['extraTournaments'][$id]))return;$t=&$w['extraTournaments'][$id];if($t['status']!=='active')return;
 foreach($e['matches'] as $m){foreach([$m['home'],$m['away']] as $club)kf_award_club($w,$club,$t['participation']??0,$t['name'].' · участие');if($m['winner'])kf_award_club($w,$m['winner'],$t['winReward']??0,$t['name'].' · победа');}
 if(($e['extraPhase']??null)==='playoff'){
  $t['playoffStages'][]=$e;if(count($t['playoffStages'])<2)return;
  $first=$t['playoffStages'][0]['matches'];$second=$e['matches'];$t['playoffResults']=[];
  foreach($second as $i=>$match){$one=$first[$i]??null;if(!$one)continue;$result=kf_playoff_result($w,$one,$match);$t['playoffResults'][]=['source'=>$one['home'],'target'=>$one['away']]+$result;}
 }else{
  $t['stages'][]=$e;
  if($t['format']==='league'&&count($t['stages'])<2*(count($t['seasonParticipants']??$t['participants'])-1))return;
  if($t['format']==='league'&&($t['playoffCount']??0)>0&&!empty($t['promoteTo'])&&count($t['playoffStages']??[])<2)return;
 }
 if($t['format']==='league'){
  $ranking=array_column(kf_extra_rows($t),'id');$moves=kf_extra_apply_league_moves($w,$id,$ranking);$t=&$w['extraTournaments'][$id];
 }else{
  if(count($e['matches'])!==1||!empty($e['byes']))return;$m=$e['matches'][0];$ranking=[$m['winner'],$m['winner']===$m['home']?$m['away']:$m['home']];$moves=[];
 }
 $t['status']='finished';$t['champion']=$ranking[0]??null;$t['ranking']=$ranking;
 foreach(array_slice($ranking,0,3) as $i=>$club)kf_award_club($w,$club,$t['prizes'][$i]??0,$t['name'].' · '.($i+1).' место');
 kf_audit($w,'admin-league-result',$id,$t['name'].' · победитель '.$w['clubs'][$t['champion']]['name']);
}

function kf_extra_label(array $w,array $event): ?string {
 $label=$event['label']??null;
 $name=$w['extraTournaments'][$event['extra']??'']['name']??null;
 if($name===null||$label===null)return $label;
 $separator=strrpos($label,' · ');
 return $separator===false?$name:$name.substr($label,$separator);
}
function kf_extra_public(array $w): array {
 $out=[];
 foreach($w['extraTournaments']??[] as $t){
  $t['table']=$t['format']==='league'?kf_extra_rows($t):[];
  $t+=['entryFee'=>0,'participation'=>0,'winReward'=>0,'promoteTo'=>'','promoteCount'=>0,'playoffCount'=>0,'relegateTo'=>'','relegateCount'=>0,'playoffStages'=>[],'playoffResults'=>[],'lastMoves'=>[]];
  unset($t['paid']);
  foreach(['stages','playoffStages'] as $key){
   foreach($t[$key] as &$e){
    $e['label']=kf_extra_label($w,['extra'=>$t['id']]+$e);
    foreach($e['matches'] as &$m)unset($m['styles']);
    unset($m);
   }
   unset($e);
  }
  $out[]=$t;
 }
 return $out;
}

// Club academy: independent from senior transfers, training inventory and wages.
const KF_ACADEMY_STAFF=['scout'=>350,'red'=>250,'green'=>550,'gold'=>950];
const KF_ACADEMY_HIRE_OFFERS=['green','scout'];
const KF_ACADEMY_MAX_AGE=14;
const KF_ACADEMY_U19_SIZE=30;
function kf_academy_country(array $w,string $id): string {
 $president=kf_board_person($w,$id,'president');
 $country=$president['uid']!==null?($w['academyNations'][$president['uid']]??'OTHER'):($president['profile']['country']??'OTHER');
 return kf_scout_region($country)!==null?$country:'OTHER';
}
function kf_academy_sync(array &$w,PDO $db): bool {
 $owners=[];
 foreach($w['clubs'] as $id=>$club)if(!empty($club['owner'])&&empty($club['retired'])&&kf_is_president($w,$id)&&!isset($w['academyNations'][$club['owner']]))$owners[]=$club['owner'];
 if(!$owners)return false;
 $q=$db->prepare('SELECT id,career_json FROM kf_accounts WHERE id IN ('.implode(',',array_fill(0,count($owners),'?')).')');$q->execute($owners);
 $changed=false;
 while($row=$q->fetch(PDO::FETCH_ASSOC)){
  $country=json_decode($row['career_json'],true)['manager']['country']??'OTHER';
  $w['academyNations'][$row['id']]=is_string($country)&&kf_scout_region($country)!==null?$country:'OTHER';$changed=true;
 }
 return $changed;
}
function kf_academy_pace(array $staff): array {
 $n=(!empty($staff['red'])?1:0)+(!empty($staff['green'])?2:0)+(!empty($staff['gold'])?4:0);
 return ['growth'=>[0,8,5,4,3,2,2,1][$n],'search'=>empty($staff['scout'])?0:[8,7,5,4,3,2,2,1][$n]];
}
function kf_academy_child(array $w,string $id,int $n,string $role,int $number,bool $talent): array {
 $seed=$w['seed'].'|academy|'.$id.'|'.$w['season'].'|'.$n;
 $country=kf_academy_country($w,$id);$age=6+kf_rand($seed.'age',9);
 $base=($talent?45:27)+($age-6)*2+kf_rand($seed.'quality',10);
 $p=['id'=>'ac-'.substr(hash('sha256',$seed),0,24),'number'=>$number,'country'=>$country,'position'=>$role,'age'=>$age,'potential'=>($talent?86:70)+kf_rand($seed.'ceiling',$talent?14:21),'rating'=>$base,'skills'=>[]];
 $p['name']=kf_scout_name($country,kf_scout_region($country)??'Europe',$seed);
 $best=['ВРТ'=>'keeping','ЗАЩ'=>'defense','ПЗ'=>'passing','НАП'=>'attack'][$role];
 foreach(KF_TRAIN_SKILLS as $skill)$p['skills'][$skill]=min($p['potential'],($skill==='keeping'&&$role!=='ВРТ'?8:$base)+kf_rand($seed.$skill,9)+($skill===$best?7:0));
 $p['rating']=kf_roster_rating($p);$p=kf_player_nationality($p);$p['country']=$country;return $p;
}
function kf_academy_init(array &$w,string $id): void {
 if(isset($w['academies'][$id]))return;
 $a=['staff'=>[],'players'=>[],'graduates'=>[],'serial'=>0,'search'=>0,'growth'=>0,'day'=>kf_clock($w),'season'=>$w['season'],'tactics'=>[]];
 foreach(['ВРТ','ЗАЩ','ЗАЩ','ЗАЩ','ЗАЩ','ПЗ','ПЗ','ПЗ','ПЗ','НАП','НАП','ВРТ','ЗАЩ','ПЗ','НАП','ЗАЩ','ПЗ','НАП'] as $role){
  $n=++$a['serial'];$a['players'][]=kf_academy_child($w,$id,$n,$role,$n,false);
 }
 $w['academies'][$id]=$a;
}
function kf_academy_trainable_skills(array $p): array {
 return array_keys(array_filter($p['skills'],fn($v,$k)=>$v<$p['potential']&&($k!=='keeping'||$p['position']==='ВРТ'),ARRAY_FILTER_USE_BOTH));
}
function kf_academy_improve_skill(array &$p,string $skill,int $day,int $bonus=0): void {
 $extra=kf_rand($p['id'].'|academy-method|'.$day,100)<$bonus?1:0;
 $p['skills'][$skill]=min($p['potential'],$p['skills'][$skill]+1+$extra);$p['rating']=kf_roster_rating($p);
}
function kf_academy_grow(array &$a,int $bonus=0): bool {
 $changed=false;
 foreach($a['players'] as &$p){
  $keys=kf_academy_trainable_skills($p);
  if(!$keys)continue;
  $key=$keys[kf_rand($p['id'].'|'.$a['season'].'|'.$a['day'],count($keys))];
  kf_academy_improve_skill($p,$key,$a['day'],$bonus);$changed=true;
 }unset($p);
 return $changed;
}
function kf_academy_youth_room(array $w,string $id,array $ps): int {
 return KF_ACADEMY_U19_SIZE-count($ps)-kf_loan_reserved($w,$id,true);
}
function kf_academy_add_to_youth(array &$ps,array $p): void {
 $p['number']=min(array_diff(range(1,99),array_column($ps,'number')));$ps[]=$p;
}
function kf_academy_promote(array &$w,string $id): void {
 if(empty($w['academies'][$id]['graduates'])||kf_club_live($w,$id,true))return;
 $ps=kf_youth_roster($w,$id);$room=kf_academy_youth_room($w,$id,$ps);
 if($room<1)return;
 $a=&$w['academies'][$id];$names=[];
 while($room-->0&&$a['graduates']){
  $p=array_shift($a['graduates']);kf_academy_add_to_youth($ps,$p);$names[]=$p['name'];
 }
 kf_save_roster($w,$id,$ps,true);
 kf_calendar_mail($w,$id,'academy-up-'.end($ps)['id'],'Из академии в U19',implode(', ',$names));
}
function kf_academy_season(array &$w): void {
 $w['academyRounds']=[];$w['academyEvent']=null;
 foreach(array_keys($w['academies']??[]) as $id){
  if(!isset($w['clubs'][$id])||!empty($w['clubs'][$id]['retired']))continue;
  $a=&$w['academies'][$id];if($a['season']===$w['season'])continue;
  $a['season']=$w['season'];$a['day']=kf_clock($w);$keep=[];
  foreach($a['players'] as $p){
   if(++$p['age']<=KF_ACADEMY_MAX_AGE){$keep[]=$p;continue;}
   $a['graduates'][]=$p;
   $need=['ВРТ'=>2,'ЗАЩ'=>5,'ПЗ'=>5,'НАП'=>3][$p['position']];
   $remaining=count(array_filter($a['players'],fn($q)=>$q['age']<KF_ACADEMY_MAX_AGE&&$q['position']===$p['position']));
   $replaced=count(array_filter($keep,fn($q)=>$q['age']===6&&$q['position']===$p['position']));
   if($remaining+$replaced<$need){$new=kf_academy_child($w,$id,++$a['serial'],$p['position'],$p['number'],false);$new['age']=6;$keep[]=$new;}
  }
  $a['players']=$keep;unset($a);kf_academy_promote($w,$id);
 }
}
function kf_academy_day(array &$w): void {
 foreach(array_keys($w['academies']??[]) as $id){
  if(empty($w['clubs'][$id]['owner'])||!empty($w['clubs'][$id]['retired']))continue;
  $a=&$w['academies'][$id];$day=kf_clock($w);if($day===$a['day'])continue;$a['day']=$day;
  kf_academy_promote($w,$id);
  $pace=kf_academy_pace($a['staff']);
  if($pace['growth']&&++$a['growth']>=$pace['growth']){
   $a['growth']=0;$bonus=kf_staff_dev_bonuses($w,$id,'academy-coach')['extraGainChance'];
   if(kf_academy_grow($a,$bonus)){
    foreach(['red','green','gold'] as $tier)if(!empty($a['staff'][$tier]))$a['staffExperience'][$tier]=($a['staffExperience'][$tier]??0)+1;
    kf_staff_dev_work($w,$id,'academy-coach','academy:'.$day,8);
   }
  }
  if($pace['search']&&count($a['players'])<30&&++$a['search']>=$pace['search']){
   $a['search']=0;$n=++$a['serial'];$role=['ВРТ','ЗАЩ','ПЗ','НАП'][$n%4];
   $num=min(array_diff(range(1,99),array_column($a['players'],'number')));
   $child=kf_academy_child($w,$id,$n,$role,$num,true);
   $child['potential']=min(99,$child['potential']+kf_staff_dev_bonuses($w,$id,'academy-scout')['potential']);
   $a['players'][]=$child;
   if(!empty($a['staff']['scout']))$a['staffExperience']['scout']=($a['staffExperience']['scout']??0)+3;
   kf_staff_dev_work($w,$id,'academy-scout','find:'.$child['id'],8);
   kf_calendar_mail($w,$id,'academy-find-'.$child['id'],'Новый талант академии',$child['name'].' · '.$child['age'].' лет · '.$role.' · потенциал '.$child['potential']);
  }
  unset($a);
 }
}

function kf_academy_controller(array $w,string $id): ?string {
 $owner=$w['clubs'][$id]['owner']??null;
 return $owner===null?null:(string)($w['employees'][$id]['coach']['uid']??$owner);
}
function kf_academy_live(array $w,string $id): bool {
 foreach($w['academyEvent']['matches']??[] as $m)
  if(($m['hg']??null)===null&&isset($m['live'])&&($m['home']===$id||$m['away']===$id))return true;
 return false;
}
function kf_academy_fixture(array $w,array $m): array {
 $w['simulationTeam']='academy';
 foreach([$m['home'],$m['away']] as $id){
  kf_academy_init($w,$id);$a=$w['academies'][$id];
  $w['rosterOverrides'][$id]=$a['players'];unset($w['extraPlayers'][$id],$w['reserveSelection'][$id]);
  $w['tactics'][$id]=$a['tactics'];
 }
 return $w;
}
function kf_academy_event(array &$w,array $plan,int $at,int $now): void {
 $key='academy-'.$plan['id'];if(($w['academyEvent']['id']??null)===$key||isset($w['academyRounds'][$key]))return;
 if(!empty($w['academyEvent'])&&!$w['academyEvent']['complete'])return;
 $draw=$plan['draw'];$league=$draw['type']==='league'&&!isset($draw['extra']);
 $e=['id'=>$key,'type'=>'league','academy'=>true,'standings'=>$league,'label'=>'Академия · '.($draw['label']??'Матч'),'scheduled'=>true,'start'=>$at,'day'=>kf_clock($w),'deadline'=>$at+min(120,kf_calendar_seconds($w)),'complete'=>false,'matches'=>[]];
 foreach($draw['pairs'] as [$a,$b]){
  if(!isset($w['clubs'][$a],$w['clubs'][$b]))continue;
  $humans=array_values(array_filter([$a,$b],fn($id)=>kf_academy_controller($w,$id)!==null));
  $m=['home'=>$a,'away'=>$b,'styles'=>[],'humans'=>$humans,'hg'=>null,'ag'=>null,'readyDeadline'=>$e['deadline'],'mode'=>'normal'];
  if(!$humans||$now>=$e['deadline'])$m=kf_play_fixture($w,$e,$m);
  else foreach($humans as $id)kf_calendar_mail($w,$id,$key.'-ready-'.$id,'Матч академии','Соперник — '.$w['clubs'][$id===$a?$b:$a]['name'].'. Открой вкладку «Академия».');
  $e['matches'][]=$m;
 }
 $w['academyEvent']=$e;kf_academy_finish($w);
}
function kf_academy_finish(array &$w): void {
 $e=&$w['academyEvent'];if(!$e||$e['complete'])return;
 foreach($e['matches'] as $m)if($m['hg']===null)return;
 $e['complete']=true;$round=['label'=>$e['label'],'type'=>$e['standings']?'league':'cup','day'=>$e['day'],'matches'=>[]];
 foreach($e['matches'] as &$m){
  if(isset($m['report']['loads'])){
   kf_fatigue_match($w,$m);
   kf_match_injuries($w,$m,$e['id'],false,true);
   kf_apply_match_discipline($w,$m,$e['id'],false,true);
   kf_match_archive($m);
  }
  $summary=array_intersect_key($m,array_flip(['home','away','hg','ag']));
  $summary['report']=$m['report']??[];unset($summary['report']['players'],$summary['report']['shots']);
  $round['matches'][]=$summary;
 }unset($m);
 $w['academyRounds'][$e['id']]=$round;
}
function kf_academy_tick(array &$w,int $now): bool {
 if(empty($w['academyEvent'])||$w['academyEvent']['complete'])return false;
 $before=$w['academyEvent'];
 foreach($w['academyEvent']['matches'] as &$m)if($m['hg']===null&&!isset($m['live'])&&$now>=$m['readyDeadline'])$m=kf_play_fixture($w,$before,$m);
 unset($m);kf_live_tick($w,$now,'academyEvent');return $before!==$w['academyEvent'];
}
const KF_ACADEMY_LABELS=['red'=>'Тренер академии','green'=>'Тренер академии','gold'=>'Тренер академии','scout'=>'Скаут академии'];
function kf_academy_staff_label(string $slot): string {return kf_staff_label(KF_ACADEMY_LABELS[$slot],$slot);}
function kf_academy_quote(array $w,string $id,array $v): string {
 $a=$w['academies'][$id]??[];
  $key=$v['staff']??null;
  if(!is_string($key)||!isset(KF_ACADEMY_STAFF[$key])||isset($a['staff'][$key])||($v['price']??null)!==KF_ACADEMY_STAFF[$key])throw new DomainException('Проверь состав штаба и стоимость найма.');
 return $key;
}
function kf_academy_new_offer(array $w,string $id,array $v): string {
 $slot=kf_academy_quote($w,$id,$v);
 if(!in_array($slot,KF_ACADEMY_HIRE_OFFERS,true))throw new DomainException('Выберите специалиста в магазине персонала.');
 if($slot==='green'&&array_intersect_key(array_filter($w['academies'][$id]['staff']??[]),array_flip(['red','green','gold'])))throw new DomainException('Тренер академии уже в штате.');
 return $slot;
}
function kf_academy_hire(array &$w,string $id,array $v): void {
 $key=kf_academy_quote($w,$id,$v);
 kf_academy_init($w,$id);
 kf_spend($w,$id,KF_ACADEMY_STAFF[$key],'Академия · '.kf_academy_staff_label($key));
 $role=$key==='scout'?'academy-scout':'academy-coach';
 if(!kf_staff_dev_slot($w,$id,$role)['hired'])kf_staff_dev_reset($w,$id,$role);
 $w['academies'][$id]['staff'][$key]=true;
}
// One eligibility check serves both the academy card and the confirmed POST.
// Build the roster, capacity and membership snapshot once per response.
function kf_academy_promotion_context(array $w,string $id,string $uid): array {
 $club=$w['clubs'][$id]??[];
 if(kf_mine($w,$uid)!==$id||($club['owner']??null)===null||!empty($club['retired'])||!empty($club['bankrupt'])||!empty($club['bankOwned']))
  return ['access'=>'Перевод доступен только в академии своего действующего клуба.'];
 if(!kf_tactic_editor($w,$id,$uid)){
  if(kf_user_role($w,$id,$uid)!=='coach'||kf_academy_controller($w,$id)!==$uid)
   return ['access'=>'Перевод доступен тренеру, менеджеру или президенту клуба.'];
  if(kf_tactics_locked($w,$id,true))
   return ['access'=>'Руководство должно поручить тренеру управление составом U19.'];
 }
 $a=$w['academies'][$id]??[];$ps=kf_youth_roster($w,$id);$youthIds=array_fill_keys(array_column($ps,'id'),true);
 $members=array_count_values(array_merge(array_column($a['players']??[],'id'),array_column($a['graduates']??[],'id')));
 $registered=$youthIds+array_fill_keys(array_column(kf_roster($w,$id),'id'),true)+($w['youthGraduates'][$id]??[]);
 $blocked=kf_academy_live($w,$id)?'Дождись окончания матча академии.':null;
 if($blocked===null&&kf_club_live($w,$id,true))$blocked='Дождись окончания матча U19.';
 if($blocked===null&&kf_academy_youth_room($w,$id,$ps)<1)$blocked='В U19 нет места: лимит 30 с учётом футболистов, которые вернутся из аренды.';
 return ['access'=>null,'blocked'=>$blocked,'members'=>$members,'registered'=>$registered,'youthIds'=>$youthIds,'youth'=>$ps];
}
function kf_academy_promotion_reason(array $w,array $context,array $p): ?string {
 if($context['access']!==null)return $context['access'];
 $pid=$p['id'];$age=(int)($p['age']??0);
 if(($context['members'][$pid]??0)!==1||isset($context['registered'][$pid]))return 'Состав изменился. Открой академию заново.';
 if($age<=KF_ACADEMY_MAX_AGE)return 'Перевод в молодёжку доступен с '.(KF_ACADEMY_MAX_AGE+1).' лет.';
 if($age>20)return 'Для U19 футболист уже старше 20 лет.';
 if(kf_loaned($w,$pid)||kf_market_locked($w,$pid))return 'Игрок участвует в аренде или трансфере.';
 return $context['blocked'];
}
function kf_academy_promote_manually(array &$w,string $id,string $uid,array $v): bool {
 if(($v['confirm']??null)!==true)throw new DomainException('Подтверди перевод в молодёжку.');
 $pid=$v['player']??null;
 if(!is_string($pid)||$pid==='')throw new DomainException('Выбери футболиста академии.');
 $context=kf_academy_promotion_context($w,$id,$uid);
 if($context['access']!==null)throw new DomainException($context['access']);
 if(!isset($context['members'][$pid])){
  // A tick can run before the POST or another device may have moved this player.
  if(str_starts_with($pid,'ac-')&&isset($context['youthIds'][$pid]))return false;
  throw new DomainException('Игрок больше не числится в академии этого клуба. Открой состав заново.');
 }
 $a=&$w['academies'][$id];
 foreach(['graduates','players'] as $group)foreach($a[$group]??[] as $key=>$p)if($p['id']===$pid){
  if(($why=kf_academy_promotion_reason($w,$context,$p))!==null)throw new DomainException($why);
  $ps=$context['youth'];kf_academy_add_to_youth($ps,$p);
  unset($a[$group][$key]);$a[$group]=array_values($a[$group]);
  kf_save_roster($w,$id,$ps,true);
  kf_calendar_mail($w,$id,'academy-up-'.$pid,'Из академии в U19',$p['name']);
  return true;
 }
 throw new DomainException('Состав изменился. Открой академию заново.');
}
function kf_academy_player_context(array $w,string $id,string $uid,array $a): array {
 $c=$w['clubs'][$id]??[];$blocked=null;$day=kf_clock($w);
 if(kf_mine($w,$uid)!==$id||($c['owner']??null)===null||!empty($c['retired'])||!empty($c['bankrupt'])||!empty($c['bankOwned']))
  $blocked='Управлять воспитанником можно только в академии своего действующего клуба.';
 elseif(kf_academy_controller($w,$id)!==$uid&&!kf_tactic_editor($w,$id,$uid))$blocked='Нет доступа к управлению академией.';
 elseif(kf_academy_live($w,$id))$blocked='Дождись окончания матча академии.';
 return ['blocked'=>$blocked,'day'=>$day,'trained'=>($a['trained']??null)===$day,
  'members'=>array_count_values(array_merge(array_column($a['players']??[],'id'),array_column($a['graduates']??[],'id'))),
  'groups'=>array_count_values(array_column($a['players']??[],'position'))];
}
function kf_academy_player_reason(array $context,string $pid,bool $active): ?string {
 if($context['blocked']!==null)return $context['blocked'];
 if(($context['members'][$pid]??0)!==1)return 'Состав изменился. Открой академию заново.';
 if(!$active)return 'Выпускник ожидает перевода. Это действие доступно после перехода в U19.';
 return null;
}
function kf_academy_training_status(array $p,array $context,?string $reason): array {
 if($reason===null&&$context['trained'])$reason='Сегодня занятие академии уже проведено.';
 $skills=$reason===null?array_values(array_intersect(KF_TRAIN_SKILLS,kf_academy_trainable_skills($p))):[];
 if($reason===null&&!$skills)$reason='Доступные навыки уже достигли потенциала.';
 return ['allowed'=>$reason===null,'reason'=>$reason,'skills'=>$skills];
}
function kf_academy_position_status(array $p,array $context,?string $reason): array {
 $positions=[];
 if($reason===null){
  // The same minimum as for adult/youth positional changes, counted in this academy only.
  $group=$p['position'];$minimum=['ВРТ'=>1,'ЗАЩ'=>3,'ПЗ'=>3,'НАП'=>1][$group]??0;
  $positions=kf_position_details();
  if(($context['groups'][$group]??0)<=$minimum)$positions=array_intersect_key($positions,[$group=>true]);
  if(isset($positions[$group]))$positions[$group]=array_values(array_diff($positions[$group],[kf_player_position_detail($p)]));
  $positions=array_filter($positions);
  if(!$positions)$reason='В составе должно остаться достаточно игроков прежнего амплуа.';
 }
 return ['allowed'=>$reason===null,'reason'=>$reason,'positions'=>$positions];
}
function kf_academy_player_action(array &$w,string $id,string $uid,array $v): bool {
 $pid=$v['player']??null;
 if(!is_string($pid)||$pid==='')throw new DomainException('Выбери футболиста академии.');
 $a=$w['academies'][$id]??[];$context=kf_academy_player_context($w,$id,$uid,$a);
 if($context['blocked']!==null)throw new DomainException($context['blocked']);
 if(!isset($context['members'][$pid]))throw new DomainException('Игрок больше не числится в академии. Проверь состав U19.');
 foreach($a['players']??[] as $i=>$p)if($p['id']===$pid){
  if(($why=kf_academy_player_reason($context,$pid,true))!==null)throw new DomainException($why);
  if($v['op']==='train-player'){
   $status=kf_academy_training_status($p,$context,null);$skill=$v['skill']??null;
   if(!$status['allowed'])throw new DomainException($status['reason']);
   if(!is_string($skill)||!in_array($skill,$status['skills'],true))throw new DomainException('Этот навык недоступен для тренировки.');
   // An individual lesson uses the same daily manual slot as a whole-academy lesson.
   $day=$context['day'];$a['trained']=$day;
   $bonus=kf_staff_dev_bonuses($w,$id,'academy-coach')['extraGainChance'];
   kf_academy_improve_skill($p,$skill,$a['day']??$day,$bonus);
   $a['players'][$i]=$p;$w['academies'][$id]=$a;
   kf_staff_dev_work($w,$id,'academy-coach','manual:'.$day,6);
   return true;
  }
  $group=$v['position']??null;$detail=$v['positionDetail']??null;
  if(!is_string($group)||!is_string($detail)||!in_array($detail,kf_position_details()[$group]??[],true))
   throw new DomainException('Выбери корректное амплуа.');
  $old=$p['position'];
  if($group===$old&&$detail===kf_player_position_detail($p))return false;
  $status=kf_academy_position_status($p,$context,null);
  if(!in_array($detail,$status['positions'][$group]??[],true))throw new DomainException('В составе должно остаться достаточно игроков прежнего амплуа.');
  $p['position']=$group;$p['positionDetail']=$detail;
  if($group!==$old)$p['rating']=kf_roster_rating($p);
  $w['academies'][$id]['players'][$i]=$p;
  return true;
 }
 throw new DomainException(kf_academy_player_reason($context,$pid,false));
}
function kf_academy_action(array &$w,string $id,string $uid,array $v): bool {
 if(kf_mine($w,$uid)!==$id||($v['club']??null)!==$id)throw new DomainException('Открой академию своего клуба.');
 $op=$v['op']??null;
 if($op==='promote')return kf_academy_promote_manually($w,$id,$uid,$v);
 if($op==='train-player'||$op==='position')return kf_academy_player_action($w,$id,$uid,$v);
 if($op==='hire'){
  if(!in_array(kf_user_role($w,$id,$uid),['manager','president'],true))throw new DomainException('Специалистов нанимает президент или менеджер.');
  kf_academy_new_offer($w,$id,$v);kf_academy_hire($w,$id,$v);return true;
 }
 kf_academy_init($w,$id);$a=&$w['academies'][$id];
 if(kf_academy_controller($w,$id)!==$uid&&!kf_tactic_editor($w,$id,$uid))throw new DomainException('Нет доступа к академии.');
 foreach($w['academyEvent']['matches']??[] as $m)if(isset($m['live'])&&in_array($id,[$m['home'],$m['away']],true))throw new DomainException('Сначала заверши матч академии.');
 if($op==='tactics'){
  $copy=kf_academy_fixture($w,['home'=>$id,'away'=>$id]);$v['youth']=false;
  kf_set_tactics($copy,$id,$v);$a['tactics']=$copy['tactics'][$id];return true;
 }
 if($op==='train'){
  if(($a['trained']??null)===kf_clock($w))throw new DomainException('Сегодня занятие уже проведено.');
  $a['trained']=kf_clock($w);
  $bonus=kf_staff_dev_bonuses($w,$id,'academy-coach')['extraGainChance'];
  if(kf_academy_grow($a,$bonus))kf_staff_dev_work($w,$id,'academy-coach','manual:'.$a['trained'],6);
  return true;
 }
 throw new DomainException('Неизвестная операция академии.');
}
function kf_academy_public(array $w,string $id,string $uid): array {
 kf_academy_init($w,$id);$a=$w['academies'][$id];$level=$w['clubs'][$id]['level'];
 $promotion=kf_academy_promotion_context($w,$id,$uid);$editing=kf_academy_player_context($w,$id,$uid,$a);
 foreach(['players','graduates'] as $group){
  foreach($a[$group]??[] as $key=>$p){
   $a[$group][$key]['fatigue']=kf_fatigue($w,$p['id']);
   $a[$group][$key]['ban']=$w['cardBans'][$p['id']]??null;
   $reason=kf_academy_promotion_reason($w,$promotion,$p);
   $a[$group][$key]['promotion']=['allowed'=>$reason===null,'reason'=>$reason];
   $why=kf_academy_player_reason($editing,$p['id'],$group==='players');
   $a[$group][$key]['training']=kf_academy_training_status($p,$editing,$why);
   $a[$group][$key]['positionChange']=kf_academy_position_status($p,$editing,$why);
  }
 }
 $a['matchPreview']=kf_match_preview($w,$id,'academy');
 $rounds=array_values($w['academyRounds']??[]);$copy=$w;$copy['event']=null;$copy['results']=$rounds;
 $rows=kf_rows($copy,$level);$p=$w['calendar']['plan']??null;$next=null;
 if($p&&($w['academyEvent']['id']??null)!=='academy-'.$p['id']&&$p['day']-2>=kf_clock($w)){
  foreach($p['draw']['pairs'] as [$home,$away])if($home===$id||$away===$id){
   $day=$p['day']-2;$next=['home'=>$home,'away'=>$away,'label'=>'Академия · '.($p['draw']['label']??'Матч'),'day'=>$day,'at'=>isset($w['calendar']['nextAt'])?$w['calendar']['nextAt']+kf_calendar_seconds($w)*($day-kf_clock($w)-1):null];break;
  }
 }
 foreach($rounds as &$r)$r['matches']=array_values(array_filter($r['matches'],fn($m)=>in_array($id,[$m['home'],$m['away']],true)||(($w['clubs'][$m['home']]['level']??0)===$level&&($w['clubs'][$m['away']]['level']??0)===$level)));unset($r);
 return $a+['pace'=>kf_academy_pace($a['staff']),'prices'=>KF_ACADEMY_STAFF,'hireOffers'=>KF_ACADEMY_HIRE_OFFERS,'country'=>kf_academy_country($w,$id),'control'=>kf_academy_controller($w,$id)===$uid,'canHire'=>kf_tactic_editor($w,$id,$uid),'rows'=>$rows,'rounds'=>$rounds,'next'=>$next];
}
