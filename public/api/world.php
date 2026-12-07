<?php
declare(strict_types=1);
/* Authoritative shared world. All mutations occur under a single InnoDB row lock. */
const KF_NAMES=[1=>'Высший дивизион',2=>'Первый дивизион',3=>'Второй дивизион',4=>'Третий дивизион',5=>'Лига претендентов'];
const KF_WINDOW=21600;
const KF_INVITE_WINDOW=60;
const KF_CUP_AFTER=[2,6,10,14,18,22,26];
const KF_CUP_LABELS=['Предварительный раунд','1/32 финала','1/16 финала','1/8 финала','Четвертьфинал','Полуфинал','Финал'];
function kf_rand(string $key,int $n): int {return (int)(hexdec(substr(hash('sha256',$key),0,7))%$n);}
function kf_shuffle(array $ids,string $seed): array {usort($ids,function($a,$b)use($seed){return strcmp(hash('sha256',$seed.'|'.$a),hash('sha256',$seed.'|'.$b))?:strcmp($a,$b);});return array_values($ids);}
function kf_catalog(): array {return json_decode('{"1":["Барселона","Фламенго","Реал Мадрид","Арсенал","Ювентус","Пари Сен-Жермен","Байер Леверкузен","Ботафого","Бавария","Боруссия Дортмунд","Ливерпуль","Интер","Наполи","Манчестер Сити","Палмейрас","Атлетико Мадрид"],"2":["Шеффилд Юнайтед","Сандерленд","Лидс Юнайтед","Гамбург","Блэкберн Роверс","Пиза","Эльче","Карлсруэ","Сассуоло","Фортуна Дюссельдорф","Леванте","Реал Овьедо","Специя","Бернли","Кёльн","Эльверсберг"],"3":["Стокпорт Каунти","Рединг","Рексем","Блэкпул","Динамо Дрезден","Хаддерсфилд Таун","Мюнхен 1860","Линкольн Сити","Чарльтон Атлетик","Унтерхахинг","Саарбрюккен","Барнсли","Арминия Билефельд","Болтон Уондерерс","Ганза Росток","Бирмингем Сити"],"4":["Тулон","Хемницер","Понтеведра","Ноттс Каунти","Уолсолл","Порт Вейл","Донкастер Роверс","Локомотив Лейпциг","Колчестер Юнайтед","Честерфилд","Халлешер","Канн","Брэдфорд Сити","Грас","Карл Цейсс Йена","Нумансия"],"5":["Йорк Сити","Саутенд Юнайтед","Фрайталь","Ароса","Галифакс Таун","Истли","Олтрингем","Ауэрбах","Рочдейл","Кришов","Оуренсе","Сарриана","Барнет","Лион Дюшер","Форест Грин Роверс","Расинг Париж"]}',true,512,JSON_THROW_ON_ERROR);}
function kf_apply_catalog(array &$w): bool {if(($w['catalogVersion']??0)===1)return false;$catalog=kf_catalog();foreach($w['clubs'] as $id=>&$c){if(!preg_match('/^kf-([1-5])-([0-9]{2})$/',$id,$m))continue;$l=(int)$m[1];$i=(int)$m[2]-1;if(isset($catalog[$l][$i]))$c['name']=$catalog[$l][$i];}unset($c);$w['catalogVersion']=1;return true;}
function kf_init(string $seed): array {
 $prefix=['Атлас','Орион','Феникс','Гранит','Вектор','Титан','Нова','Эверест','Форвард','Спектр','Импульс','Кристалл','Вулкан','Альтаир','Гелиос','Шторм'];
 $suffix=['Юнайтед','Сити','Атлетик','Альянс','Олимп','Прайм','Виктория','Рейсинг','Элит','Арсенал'];$colors=['#b6f66c','#57a1ed','#e66a6a','#e6b35c','#a78bfa'];
 $combinations=[];foreach($prefix as $p)foreach($suffix as $s)$combinations[]=$p.' '.$s;
 $names=kf_shuffle($combinations,$seed.'names');$clubs=[];
 for($level=1;$level<=5;$level++)for($i=1;$i<=16;$i++){$id='kf-'. $level.'-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);$clubs[$id]=['id'=>$id,'name'=>$names[($level-1)*16+$i-1],'level'=>$level,'origin'=>$level,'color'=>$colors[kf_rand($seed.$id,5)],'owner'=>null];}
 $w=['schema'=>1,'seed'=>$seed,'season'=>1,'clubs'=>$clubs,'round'=>0,'cup'=>[],'super'=>[],'results'=>[],'event'=>null,'serial'=>0,'last'=>null];kf_apply_catalog($w);return $w;
}
require_once __DIR__.'/world-store.php';
function kf_roster(array $w,string $id): array {
 $club=$w['clubs'][$id]??null;if(!$club)throw new DomainException('Клуб не найден.');
 $first=['Адам','Алан','Амир','Артур','Даниэль','Давид','Эмир','Ильяс','Леон','Лукас','Марк','Милан','Никлас','Омар','Рафаэль','Роман','Самир','Тимур','Эрик','Юлиан','Ренат','Натан','Алекс','Матео'];
 $last=['Альвар','Арден','Беккер','Вален','Грант','Дарио','Дилан','Иверс','Каро','Келлер','Ларсен','Левин','Мартен','Морель','Норден','Орлан','Ривер','Ройс','Савин','Солар','Талер','Фальк','Харден','Эллис'];
 $pool=[];foreach($first as $a)foreach($last as $b)$pool[]=$a.' '.$b;
 $seed=$w['seed'].'|roster|'.$id.(isset($club['rosterSeed'])?'|'.$club['rosterSeed']:'');$names=kf_shuffle($pool,$seed);$roles=array_merge(array_fill(0,3,'ВРТ'),array_fill(0,8,'ЗАЩ'),array_fill(0,8,'ПЗ'),array_fill(0,4,'НАП'));$out=[];
 foreach($roles as $i=>$role){$key=$seed.'|'.$i;$rating=36+(5-$club['origin'])*9+kf_rand($key.'rating',16);$potential=min(99,$rating+5+kf_rand($key.'potential',21));$skills=[];foreach(['attack','defense','passing','dribbling','pace','stamina','keeping'] as $k){$bonus=($role==='ВРТ'&&$k==='keeping'||$role==='ЗАЩ'&&$k==='defense'||$role==='ПЗ'&&$k==='passing'||$role==='НАП'&&$k==='attack')?7:0;$skills[$k]=max(8,min($potential,$rating+$bonus+kf_rand($key.$k,15)-7));if($k==='keeping'&&$role!=='ВРТ')$skills[$k]=min(20,$skills[$k]);}
 $out[]=['id'=>$id.(isset($club['rosterSeed'])?'-g'.$club['rosterSeed']:'').'-p'.($i+1),'number'=>$i+1,'name'=>$names[$i],'position'=>$role,'age'=>18+kf_rand($key.'age',16),'rating'=>$rating,'potential'=>$potential,'skills'=>$skills];}
 return array_merge($out,$w['extraPlayers'][$id]??[]);
}
function kf_team_attributes(array $w,string $id): array {static $cache=[];$key=$w['seed'].'|'.$id.'|'.($w['clubs'][$id]['rosterSeed']??'').'|'.hash('sha256',serialize($w['extraPlayers'][$id]??[]));if(isset($cache[$key]))return $cache[$key];$roster=kf_roster($w,$id);$xi=[];foreach(['ВРТ'=>1,'ЗАЩ'=>4,'ПЗ'=>4,'НАП'=>2] as $role=>$n){$ps=array_values(array_filter($roster,fn($p)=>$p['position']===$role));usort($ps,fn($a,$b)=>$b['rating']<=>$a['rating']?:strcmp($a['id'],$b['id']));$xi=array_merge($xi,array_slice($ps,0,$n));}$avg=function(array $roles,array $keys)use($xi):float{$sum=0;$n=0;foreach($xi as $p)if(in_array($p['position'],$roles,true))foreach($keys as $k){$sum+=$p['skills'][$k]??$p['rating'];$n++;}return $sum/max(1,$n);};return $cache[$key]=['attack'=>$avg(['ПЗ','НАП'],['attack','dribbling','pace']),'defense'=>$avg(['ЗАЩ','ПЗ'],['defense','pace']),'control'=>$avg(['ЗАЩ','ПЗ','НАП'],['passing','dribbling','stamina']),'keeping'=>$avg(['ВРТ'],['keeping']),'overall'=>array_sum(array_column($xi,'rating'))/max(1,count($xi))];}
function kf_power(array $w,string $id): float {return kf_team_attributes($w,$id)['overall'];}
function kf_schedule(array $ids): array {sort($ids,SORT_STRING);$rounds=[];$n=count($ids);for($r=0;$r<$n-1;$r++){$pairs=[];for($i=0;$i<$n/2;$i++){$a=$ids[$i];$b=$ids[$n-1-$i];$pairs[]=($r+$i)%2?[$b,$a]:[$a,$b];}$rounds[]=$pairs;$last=array_pop($ids);array_splice($ids,1,0,[$last]);}return array_merge($rounds,array_map(function($pairs){return array_map(function($p){return [$p[1],$p[0]];},$pairs);},$rounds));}
function kf_rows(array $w,int $level): array {$rows=[];foreach($w['clubs'] as $id=>$c)if($c['level']===$level)$rows[$id]=['id'=>$id,'p'=>0,'w'=>0,'d'=>0,'l'=>0,'gf'=>0,'ga'=>0,'pts'=>0];
 $events=$w['results'];if($w['event']&&!$w['event']['complete'])$events[]=$w['event'];foreach($events as $e)if($e['type']==='league')foreach($e['matches'] as $m){$a=$m['home'];$b=$m['away'];if($m['hg']===null||!isset($rows[$a],$rows[$b]))continue;$hg=$m['hg'];$ag=$m['ag'];$rows[$a]['p']++;$rows[$b]['p']++;$rows[$a]['gf']+=$hg;$rows[$a]['ga']+=$ag;$rows[$b]['gf']+=$ag;$rows[$b]['ga']+=$hg;if($hg===$ag){$rows[$a]['d']++;$rows[$b]['d']++;$rows[$a]['pts']++;$rows[$b]['pts']++;}else{$winner=$hg>$ag?$a:$b;$loser=$hg>$ag?$b:$a;$rows[$winner]['w']++;$rows[$winner]['pts']+=3;$rows[$loser]['l']++;}}
 $rows=array_values($rows);usort($rows,function($a,$b){return $b['pts']<=>$a['pts']?:($b['gf']-$b['ga'])<=>($a['gf']-$a['ga'])?:$b['gf']<=>$a['gf']?:strcmp($a['id'],$b['id']);});return $rows;
}
function kf_draw(array $w,string $type): ?array {$stages=$w[$type];$index=count($stages);$last=$index?$stages[$index-1]:null;if($last&&$last['champion'])return null;
 if($type==='super'&&$w['round']<30)return null;
 if($last){$ids=$last['byes'];foreach($last['matches'] as $m)$ids[]=$m['winner'];}
 else $ids=$type==='cup'?array_keys($w['clubs']):array_column(array_slice(kf_rows($w,1),0,4),'id');
 if(count($ids)<2)return null;$ids=kf_shuffle($ids,$w['seed'].'|'.$w['season'].'|'.$type.'|'.$index);$n=1;while($n*2<=count($ids))$n*=2;$games=count($ids)===$n?(int)($n/2):count($ids)-$n;$pairs=[];for($i=0;$i<$games;$i++)$pairs[]=[$ids[2*$i],$ids[2*$i+1]];
 return ['type'=>$type,'label'=>$type==='cup'?KF_CUP_LABELS[$index]:($index?'Финал':'Полуфинал'),'pairs'=>$pairs,'byes'=>array_slice($ids,$games*2)];
}
function kf_next(array $w): ?array {foreach(['cup','super'] as $type){$d=kf_draw($w,$type);if($d&&($type==='super'||$w['round']>=KF_CUP_AFTER[count($w['cup'])]))return $d;}
 if($w['round']>=30)return null;$pairs=[];for($l=1;$l<=5;$l++){$ids=[];foreach($w['clubs'] as $id=>$c)if($c['level']===$l)$ids[]=$id;$pairs=array_merge($pairs,kf_schedule($ids)[$w['round']]);}return ['type'=>'league','label'=>'Тур '.($w['round']+1),'pairs'=>$pairs,'byes'=>[]];}
function kf_goals(string $key,float $mean): int {$p=exp(-$mean);$v=(kf_rand($key,1000000)+.5)/1000000;$sum=$p;$k=0;while($v>$sum&&$k<8){$k++;$p*=$mean/$k;$sum+=$p;}return $k;}
function kf_sim(array $w,array $e,array $m): array {$a=$m['home'];$b=$m['away'];$key=$w['seed'].'|'.$w['season'].'|'.$e['id'].'|'.$a.'|'.$b;$pa=kf_team_attributes($w,$a);$pb=kf_team_attributes($w,$b);$edge=function($x,$y){return ($x['attack']-.65*$y['defense']-.35*$y['keeping'])/42+($x['control']-$y['control'])/95+($x['overall']-$y['overall'])/140;};$attack=['balanced'=>1,'attack'=>1.2,'defense'=>.83];$defense=['balanced'=>1,'attack'=>.86,'defense'=>1.2];$sa=$m['styles'][$a]??'balanced';$sb=$m['styles'][$b]??'balanced';$hg=kf_goals($key.'h',max(.2,min(3.8,(1.35+$edge($pa,$pb))*$attack[$sa]/$defense[$sb])));$ag=kf_goals($key.'a',max(.2,min(3.8,(1.1+$edge($pb,$pa))*$attack[$sb]/$defense[$sa])));$m['hg']=$hg;$m['ag']=$ag;$m['winner']=$hg>$ag?$a:($ag>$hg?$b:null);$m['penalties']=null;if(!$m['winner']&&$e['type']!=='league'){$m['winner']=kf_rand($key.'pen',2)?$a:$b;$m['penalties']=$m['winner']===$a?[5,4]:[4,5];}return $m;}
function kf_start(array &$w,array $next,int $now): void {$w['serial']++;$e=['id'=>'s'.$w['season'].'-e'.$w['serial'],'type'=>$next['type'],'label'=>$next['label'],'start'=>$now,'deadline'=>$now+KF_WINDOW,'byes'=>$next['byes'],'matches'=>[],'complete'=>false];
 foreach($next['pairs'] as $p){$a=$p[0];$b=$p[1];$humans=[];foreach($p as $id)if($w['clubs'][$id]['owner']!==null)$humans[]=$id;$m=['home'=>$a,'away'=>$b,'humans'=>$humans,'styles'=>[],'hg'=>null,'ag'=>null,'winner'=>null,'penalties'=>null];if(!$humans)$m=kf_sim($w,$e,$m);$e['matches'][]=$m;}$w['event']=$e;}
function kf_finish(array &$w): void {$e=$w['event'];if($e['complete'])return;foreach($e['matches'] as $m)if($m['hg']===null)return;$e['complete']=true;$w['event']=$e;$w['results'][]=$e;kf_manager_rewards($w,$e);if($e['type']==='league')$w['round']++;else{$e['champion']=count($e['matches'])===1&&!$e['byes']?$e['matches'][0]['winner']:null;$w[$e['type']][]=$e;}}
function kf_new_season(array &$w): void {$tables=[];for($l=1;$l<=5;$l++)$tables[$l]=kf_rows($w,$l);$last=['season'=>$w['season'],'champion'=>$tables[1][0]['id'],'cup'=>end($w['cup'])['champion'],'super'=>end($w['super'])['champion'],'tables'=>$tables,'playoffs'=>[]];$moves=[];if(!empty($w['sharedCareerVersion']))kf_manager_season_end($w,$tables);
 for($l=2;$l<=5;$l++)for($i=0;$i<4;$i++){$a=$tables[$l][$i]['id'];$b=$tables[$l-1][15-$i]['id'];$up=$i<2;if(!$up){$e=['id'=>'playoff-'.$l.'-'.$i,'type'=>'cup'];$m=['home'=>$a,'away'=>$b,'styles'=>[]];$one=kf_sim($w,$e,$m);$e['id'].='-return';$two=kf_sim($w,$e,['home'=>$b,'away'=>$a,'styles'=>[]]);$ga=$one['hg']+$two['ag'];$gb=$one['ag']+$two['hg'];$up=$ga>$gb||($ga===$gb&&$two['winner']===$a);$last['playoffs'][]=['lower'=>$a,'upper'=>$b,'up'=>$up,'legs'=>[$one,$two]];}if($up){$moves[$a]=$l-1;$moves[$b]=$l;}}
 foreach($moves as $id=>$l)$w['clubs'][$id]['level']=$l;$w['last']=$last;$w['season']++;$w['round']=0;$w['cup']=[];$w['super']=[];$w['results']=[];$w['event']=null;$w['serial']=0;if(!empty($w['sharedCareerVersion']))kf_manager_next_contracts($w);}
/* Versioned shared-season progression. Keep current results and active fixtures intact. */
function kf_manager_level(array $m): int {return 1+intdiv((int)($m['xp']??0),100);}
function kf_manager_ensure(array &$w,string $uid): bool {if(isset($w['managers'][$uid]))return false;$w['managers'][$uid]=['xp'=>0,'wallet'=>0,'contract'=>null,'mail'=>[],'history'=>[]];$id=kf_mine($w,$uid);if($id)kf_contract($w,$uid,$id);return true;}
function kf_manager_mail(array &$w,string $uid,string $key,string $title,string $text): void {foreach($w['managers'][$uid]['mail'] as $m)if($m['id']===$key)return;$w['managers'][$uid]['mail'][]=['id'=>$key,'title'=>$title,'text'=>$text,'read'=>false];}
function kf_target(array $w,string $id): int {$l=$w['clubs'][$id]['level'];$ids=array_keys(array_filter($w['clubs'],fn($c)=>$c['level']===$l));usort($ids,fn($a,$b)=>kf_power($w,$b)<=>kf_power($w,$a)?:strcmp($a,$b));return max(3,min(13,(int)array_search($id,$ids,true)+2));}
function kf_contract(array &$w,string $uid,string $id): void {$m=&$w['managers'][$uid];$level=kf_manager_level($m);$salary=10+5*$level+5*(5-$w['clubs'][$id]['level']);$m['contract']=['club'=>$id,'season'=>$w['season'],'target'=>kf_target($w,$id),'salary'=>$salary,'startRound'=>$w['round']];kf_manager_mail($w,$uid,'contract-'.$w['season'].'-'.$id.'-'.count($m['history']),'Контракт с '.$w['clubs'][$id]['name'],'Задача: место не ниже '.$m['contract']['target'].'. Зарплата за матч чемпионата: '.$salary.' KC.');}
function kf_job_offers(array $w,string $uid): array {if(kf_mine($w,$uid))return [];$available=array_keys(array_filter($w['clubs'],fn($c)=>$c['owner']===null));$ids=kf_shuffle($available,$w['seed'].'|jobs|'.$uid.'|'.$w['season'].'|'.intdiv($w['round'],5));$out=[];foreach(array_slice($ids,0,5) as $id){$out[]=['club'=>$id,'name'=>$w['clubs'][$id]['name'],'target'=>kf_target($w,$id),'salary'=>10+5*kf_manager_level($w['managers'][$uid]??[])+5*(5-$w['clubs'][$id]['level'])];}return $out;}
function kf_refresh_jobs(array &$w,string $uid): void {foreach(kf_job_offers($w,$uid) as $offer)kf_manager_mail($w,$uid,'job-'.$w['season'].'-'.intdiv($w['round'],5).'-'.$offer['club'],'Предложение возглавить '.$offer['name'],'Задача: место не ниже '.$offer['target'].'. Зарплата: '.$offer['salary'].' KC за матч чемпионата.');}
function kf_release_manager(array &$w,string $uid,bool $restore=true): void {
 $id=kf_mine($w,$uid);if(!$id)return;$level=$w['clubs'][$id]['level'];$old=$w['foundedBackups'][$id]??null;
 if($restore&&($old||isset($w['clubs'][$id]['rosterSeed']))){$original=$old['club']??kf_init($w['seed'])['clubs'][$id];$original['level']=$level;$original['owner']=null;$w['clubs'][$id]=$original;foreach(['extraPlayers','wallets','inventory','rosterOverrides','youthOverrides','injuries','medicalStaff','tactics'] as $key){if(isset($old['data'][$key]))$w[$key][$id]=$old['data'][$key];else unset($w[$key][$id]);}unset($w['foundedBackups'][$id]);}
 else{$w['clubs'][$id]['owner']=null;unset($w['clubs'][$id]['managerAvatar'],$w['clubs'][$id]['managerInitials']);}
 if(isset($w['managers'][$uid])){$w['managers'][$uid]['contract']=null;kf_manager_mail($w,$uid,'leave-'.$w['season'].'-'.$w['serial'].'-'.$id,'Контракт завершён','Клуб продолжит сезон под управлением ИИ.');}
 if(!empty($w['event'])&&!$w['event']['complete']){foreach($w['event']['matches'] as &$m){if($m['hg']!==null||!in_array($id,$m['humans'],true))continue;$m['humans']=array_values(array_filter($m['humans'],fn($x)=>$x!==$id));unset($m['styles'][$id]);$ready=true;foreach($m['humans'] as $human)if(!isset($m['styles'][$human]))$ready=false;if($ready)$m=kf_sim($w,$w['event'],$m);}unset($m);kf_finish($w);}
}
function kf_manager_rewards(array &$w,array $event): void {if(empty($w['sharedCareerVersion']))return;foreach($event['matches'] as $m){foreach([$m['home'],$m['away']] as $id){$uid=$w['clubs'][$id]['owner']??null;if($uid===null||!in_array($id,$m['humans']??[],true))continue;kf_manager_ensure($w,$uid);$p=&$w['managers'][$uid];$win=$m['winner']===$id;$draw=$m['winner']===null;$p['xp']+=($win?20:($draw?10:3));$income=$win?60:($draw?30:10);$w['wallets'][$id]=kf_balance($w,$id)+$income;if($event['type']==='league'){$salary=$p['contract']['salary']??15;$p['wallet']+=$salary;}unset($p);}}}
function kf_manager_season_end(array &$w,array $tables): void {foreach(array_keys($w['managers']??[]) as $uid){$uid=(string)$uid;$id=kf_mine($w,$uid);if(!$id)continue;$p=&$w['managers'][$uid];$contract=$p['contract'];if(!$contract||$contract['season']!==$w['season'])continue;$level=$w['clubs'][$id]['level'];$rank=array_search($id,array_column($tables[$level],'id'),true)+1;$diff=$contract['target']-$rank;$bonus=0;$fired=false;$cut=false;if(30-$contract['startRound']>=5){if($diff>=2){$bonus=100+20*$diff;$p['wallet']+=$bonus;$p['xp']+=50;}elseif($diff<=-5)$fired=true;elseif($diff<0)$cut=true;}$p['history'][]=['season'=>$w['season'],'club'=>$id,'rank'=>$rank,'target'=>$contract['target'],'bonus'=>$bonus,'dismissed'=>$fired,'salaryCut'=>$cut];kf_manager_mail($w,$uid,'season-'.$w['season'],'Итоги сезона','Место: '.$rank.', задача: '.$contract['target'].'. '.($fired?'Контракт расторгнут.':($cut?'Зарплата следующего сезона снижена.':('Премия: '.$bonus.' KC.'))));unset($p);if($fired)kf_release_manager($w,$uid,false);}}
function kf_manager_next_contracts(array &$w): void {foreach(array_keys($w['managers']??[]) as $uid){$uid=(string)$uid;$id=kf_mine($w,$uid);if(!$id)continue;kf_contract($w,$uid,$id);$p=&$w['managers'][$uid];$last=end($p['history']);if(!empty($last['salaryCut']))$p['contract']['salary']=max(5,(int)floor($p['contract']['salary']*.8));unset($p);}}
function kf_reset_shared_world(array $w): array {$new=kf_init(bin2hex(random_bytes(24)));kf_store_init($new);$new['sharedCareerVersion']=1;$new['divisionNames']=$w['divisionNames']??KF_NAMES;return $new;}
function kf_enable_shared_career(array &$w): bool {
 if(($w['sharedCareerVersion']??0)===1)return false;
 $w['sharedCareerVersion']=1;
 return true;
}
function kf_resolve_invites(array &$w,int $now): void {
 if(empty($w['event'])||$w['event']['complete'])return;
 foreach($w['event']['matches'] as &$m){
  if($m['hg']!==null||!isset($m['inviteDeadline'])||$now<$m['inviteDeadline'])continue;
  $m=kf_sim($w,$w['event'],$m);
  $m['autoStarted']=true;
 }unset($m);kf_finish($w);
}
function kf_shared_tick(array &$w,int $now): bool {
 $before=serialize($w);kf_resolve_invites($w,$now);
 if(!empty($w['event'])&&!$w['event']['complete']&&$now>=$w['event']['deadline']){
  foreach($w['event']['matches'] as &$m)if($m['hg']===null){$m=kf_sim($w,$w['event'],$m);$m['autoStarted']=true;}unset($m);kf_finish($w);
 }
 return serialize($w)!==$before;
}
function kf_advance_shared(array &$w,string $uid,?string $expected,int $now): void {
 if(!kf_mine($w,$uid))throw new DomainException('Сначала создай или возглавь клуб.');
 if(($w['event']['id']??null)!==$expected)throw new DomainException('Календарь уже изменился. Обнови страницу.');
 if(!empty($w['event'])&&!$w['event']['complete'])throw new DomainException('Дождись завершения текущих матчей.');
 $w['event']=null;$next=kf_next($w);if(!$next){kf_new_season($w);$next=kf_next($w);}kf_start($w,$next,$now);kf_finish($w);
}
function kf_found_shared(array &$w,string $uid,array $v): string {
 if(kf_mine($w,$uid))throw new DomainException('У тебя уже есть клуб в сезоне.');
 $name=kf_text($v['name']??null,120);$city=kf_text($v['city']??null,100);$color=kf_color($v['color']??null);
 foreach($w['clubs'] as $club)if($club['name']===$name)throw new DomainException('Такое название клуба уже занято.');
 $id=$v['club']??null;
 if(!is_string($id)||!isset($w['clubs'][$id])||$w['clubs'][$id]['owner']!==null)throw new DomainException('Выбери свободный клуб ИИ.');
 // Preserve slot, standings and match identifiers. Regenerate the new club roster independently.
 $logo=isset($v['logo'])?kf_logo($v['logo']):null;$old=$w['clubs'][$id];$backup=['club'=>$old,'data'=>[]];foreach(['extraPlayers','wallets','inventory','rosterOverrides','youthOverrides','injuries','medicalStaff','tactics'] as $key)if(isset($w[$key][$id]))$backup['data'][$key]=$w[$key][$id];$w['foundedBackups'][$id]=$backup;$w['clubs'][$id]=['id'=>$id,'name'=>$name,'city'=>$city,'level'=>$old['level'],'origin'=>$old['level'],'color'=>$color,'owner'=>$uid,'rosterSeed'=>bin2hex(random_bytes(16))];
 if($logo!==null)$w['clubs'][$id]['logo']=$logo;
 $w['extraPlayers'][$id]=[];$w['wallets'][$id]=1000;$w['inventory'][$id]=['logos'=>0,'kits'=>[]];foreach(['rosterOverrides','youthOverrides','injuries','medicalStaff','tactics'] as $key)unset($w[$key][$id]);kf_manager_ensure($w,$uid);kf_contract($w,$uid,$id);
 // A fixture already drawn is not rewritten; the new manager participates from the next event.
 kf_audit($w,'found',$id,'Основание клуба · '.$name);
 return $id;
}
function kf_tick(array &$w,int $now): bool {if(($w['sharedCareerVersion']??0)===1)return kf_shared_tick($w,$now);$before=serialize($w);if($w['event']){if($now>=$w['event']['deadline']){if(!$w['event']['complete']){foreach($w['event']['matches'] as &$m)if($m['hg']===null)$m=kf_sim($w,$w['event'],$m);unset($m);kf_finish($w);} $w['event']=null;}else kf_finish($w);}
 if(!$w['event']){$next=kf_next($w);if(!$next){kf_new_season($w);$next=kf_next($w);}kf_start($w,$next,$now);kf_finish($w);}return serialize($w)!==$before;}
function kf_mine(array $w,?string $uid): ?string {if($uid===null)return null;foreach($w['clubs'] as $id=>$c)if($c['owner']===$uid)return $id;return null;}
function kf_claim(array &$w,string $uid,string $id): void {if(kf_mine($w,$uid))throw new DomainException('У тебя уже есть клуб в общем мире.');if(!isset($w['clubs'][$id])||$w['clubs'][$id]['owner']!==null)throw new DomainException('Клуб уже занят или не существует.');$w['clubs'][$id]['owner']=$uid;if(!empty($w['sharedCareerVersion'])){kf_manager_ensure($w,$uid);kf_contract($w,$uid,$id);}}
function kf_ready(array &$w,string $uid,string $event,string $style,?int $now=null): void {$now=$now??time();$id=kf_mine($w,$uid);if(!$id||!in_array($style,['balanced','attack','defense'],true)||!$w['event']||$w['event']['id']!==$event||$w['event']['complete'])throw new DomainException('Матч недоступен или событие изменилось.');
 foreach($w['event']['matches'] as &$m){if($m['hg']!==null||!in_array($id,$m['humans'],true))continue;if(isset($m['inviteDeadline'])&&$now>=$m['inviteDeadline'])throw new DomainException('Время ожидания истекло. Обнови результат.');$m['styles'][$id]=$style;if(($w['sharedCareerVersion']??0)===1&&count($m['humans'])===2&&!isset($m['inviteDeadline'])){$m['invitedBy']=$id;$m['inviteDeadline']=$now+KF_INVITE_WINDOW;$w['event']['deadline']=max($w['event']['deadline'],$m['inviteDeadline']);}$ready=true;foreach($m['humans'] as $human)if(!isset($m['styles'][$human]))$ready=false;if($ready)$m=kf_sim($w,$w['event'],$m);unset($m);kf_finish($w);return;}unset($m);throw new DomainException('Нет ожидающего матча твоего клуба.');}
function kf_public(array $w,?string $uid): array {$clubs=[];foreach($w['clubs'] as $c){$c['managed']=$c['owner']!==null;unset($c['owner'],$c['origin'],$c['rosterSeed']);$clubs[]=$c;}$tables=[];for($l=1;$l<=5;$l++)$tables[$l]=kf_rows($w,$l);$clean=function($e){foreach($e['matches'] as &$m){$m['ready']=array_keys($m['styles']);unset($m['styles']);}unset($m);return $e;};$event=$w['event']?$clean($w['event']):null;$history=array_map($clean,$w['results']);$cups=[];foreach(['cup','super'] as $type)$cups[$type]=array_map($clean,$w[$type]);return ['sharedCareer'=>($w['sharedCareerVersion']??0)===1,'season'=>$w['season'],'round'=>$w['round'],'clubs'=>$clubs,'tables'=>$tables,'event'=>$event,'results'=>$history,'cups'=>$cups,'last'=>$w['last'],'mine'=>kf_mine($w,$uid),'manager'=>$uid!==null?($w['managers'][$uid]??null):null,'managerLevel'=>$uid!==null?kf_manager_level($w['managers'][$uid]??[]):null,'jobOffers'=>$uid!==null?kf_job_offers($w,$uid):[],'store'=>kf_store_public($w,$uid),'nextDraw'=>['cup'=>kf_draw($w,'cup'),'super'=>kf_draw($w,'super')]];}
require_once __DIR__.'/db-bootstrap.php';
if(defined('KF_WORLD_TEST'))return;
ini_set('display_errors','0');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
function kf_reply(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$db=null;
try {
 $action=$_GET['action']??'state';$method=$_SERVER['REQUEST_METHOD']??'GET';$input=[];$uid=null;$csrf=null;
 if(!in_array($action,['state','roster','tick','claim','found','advance','ready','purchase','crest','service','prospects','prospect-buy','leave','job','manager-read'],true))kf_reply(404,['ok'=>false,'error'=>'Неизвестная операция.']);
 if(in_array($action,['claim','found','advance','ready','purchase','crest','service','prospect-buy','leave','job','manager-read'],true)){if($method!=='POST'||($_SERVER['HTTP_ORIGIN']??'')!=='https://football.khaib.ru'||stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)kf_reply(403,['ok'=>false,'error'=>'Запрос отклонён.']);$raw=file_get_contents('php://input',false,null,0,100001);if(strlen($raw)>100000)kf_reply(413,['ok'=>false,'error'=>'Запрос слишком большой.']);$input=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($input))kf_reply(400,['ok'=>false,'error'=>'Некорректный запрос.']);}
 elseif($method!=='GET')kf_reply(405,['ok'=>false,'error'=>'Метод не поддерживается.']);
 $db=kf_db();kf_account_schema($db);
 if($action!=='tick'){ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('__Host-kf_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();$uid=isset($_SESSION['uid'])?(string)$_SESSION['uid']:null;$csrf=$_SESSION['csrf']??null;session_write_close();if($uid!==null){$q=$db->prepare('SELECT id FROM kf_accounts WHERE id=?');$q->execute([$uid]);if(!$q->fetchColumn()){$uid=null;$csrf=null;}}}
 if($method==='POST'&&(!$uid||!is_string($csrf)||!is_string($input['csrf']??null)||!hash_equals($csrf,$input['csrf'])))kf_reply(403,['ok'=>false,'error'=>'Войди в игру или обнови сессию.']);
 kf_world_schema($db);
 $db->beginTransaction();$row=$db->query('SELECT version,world_json FROM kf_online_world WHERE id=1 FOR UPDATE')->fetch();if(!$row){$new=kf_init(bin2hex(random_bytes(24)));$q=$db->prepare('INSERT INTO kf_online_world(id,world_json) VALUES(1,?)');$q->execute([json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$row=['version'=>1,'world_json'=>json_encode($new,JSON_THROW_ON_ERROR)];}
 if($method==='POST'){$q=$db->prepare('SELECT id FROM kf_accounts WHERE id=? FOR UPDATE');$q->execute([$uid]);if(!$q->fetchColumn()){$db->rollBack();kf_reply(401,['ok'=>false,'error'=>'Профиль удалён или сессия устарела.']);}}
 $w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);if(($w['schema']??null)!==1)throw new RuntimeException('world_schema');$version=(int)$row['version'];$catalogChanged=kf_apply_catalog($w);$shopChanged=kf_store_init($w);$migration=kf_enable_shared_career($w);$now=time();$changed=kf_tick($w,$now)||$catalogChanged||$shopChanged||$migration;if($uid!==null){$changed=kf_manager_ensure($w,$uid)||$changed;$count=count($w['managers'][$uid]['mail']);kf_refresh_jobs($w,$uid);$changed=$changed||count($w['managers'][$uid]['mail'])!==$count;}
 if($action==='claim'){kf_claim($w,$uid,(string)($input['club']??''));$changed=true;}
 if($action==='found'){kf_found_shared($w,$uid,$input);$changed=true;}
 if($action==='leave'){if(($input['confirm']??'')!=='leave-club'||!kf_mine($w,$uid))throw new DomainException('Подтверди выход из клуба.');kf_release_manager($w,$uid);kf_refresh_jobs($w,$uid);$changed=true;}
 if($action==='job'){$id=(string)($input['club']??'');if(!in_array($id,array_column(kf_job_offers($w,$uid),'club'),true))throw new DomainException('Предложение устарело.');kf_claim($w,$uid,$id);$changed=true;}
 if($action==='manager-read'){foreach($w['managers'][$uid]['mail'] as &$m)if(($input['id']??'')==='all'||$m['id']===($input['id']??''))$m['read']=true;unset($m);$changed=true;}
 if($action==='advance'){if(array_key_exists('event',$input)&&$input['event']!==null&&!is_string($input['event']))throw new DomainException('Некорректное событие.');kf_advance_shared($w,$uid,$input['event']??null,$now);$changed=true;}
 if($action==='ready'){kf_ready($w,$uid,(string)($input['event']??''),(string)($input['style']??''),$now);$changed=true;}
 if(in_array($action,['purchase','crest','service','prospect-buy'],true)){$club=kf_mine($w,$uid);if(!$club)throw new DomainException('Сначала возглавь клуб.');if($action==='purchase'){$pid=(string)($input['product']??'');if(isset($input['expectedPrice'])&&($w['shop'][$pid]['price']??null)!==$input['expectedPrice'])throw new DomainException('Цена изменилась. Обнови магазин.');kf_deliver($w,$club,$pid);}elseif($action==='service')kf_apply_service($w,$club,$input);elseif($action==='prospect-buy')kf_buy_prospect($w,$club,(string)($input['player']??''),kf_int($input['price']??null,1,1000000));else kf_crest_change($w,$club,$input);$changed=true;}
 if($changed){$q=$db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1');$q->execute([json_encode($w,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$version++;}$db->commit();
 if($action==='tick')kf_reply(200,['ok'=>true,'protocol'=>1,'version'=>$version,'season'=>$w['season'],'round'=>$w['round']]);
 if($action==='prospects')kf_reply(200,['ok'=>true,'players'=>kf_world_prospects($w)]);
 if($action==='roster')kf_reply(200,['ok'=>true,'players'=>kf_roster($w,(string)($_GET['club']??''))]);
 if($action==='state'&&(string)$version===($_GET['version']??'')&&($uid===null?'guest':'member')===($_GET['session']??''))kf_reply(200,['ok'=>true,'unchanged'=>true,'version'=>$version,'serverTime'=>time()]);
 kf_reply(200,['ok'=>true,'protocol'=>1,'version'=>$version,'serverTime'=>time(),'authenticated'=>$uid!==null,'csrf'=>$csrf,'world'=>kf_public($w,$uid)]);
}catch(DomainException $e){if($db&&$db->inTransaction())$db->rollBack();kf_reply(409,['ok'=>false,'error'=>$e->getMessage()]);}catch(Throwable $e){if($db&&$db->inTransaction())$db->rollBack();$reason=kf_db_reason($e);error_log('KHAIB world API: '.$reason);kf_reply(503,['ok'=>false,'protocol'=>1,'reason'=>$reason,'error'=>kf_db_message($reason)]);}
