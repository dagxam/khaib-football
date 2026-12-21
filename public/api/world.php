<?php
declare(strict_types=1);
/* Authoritative shared world. All mutations occur under a single InnoDB row lock. */
const KF_NAMES=[1=>'Высший дивизион',2=>'Первый дивизион',3=>'Второй дивизион',4=>'Третий дивизион',5=>'Лига претендентов'];
const KF_WINDOW=21600;
const KF_GAME_DAY_SECONDS=120;
const KF_INVITE_WINDOW=60;
const KF_CUP_AFTER=[2,6,10,14,18,22,26];
const KF_CUP_LABELS=['Предварительный раунд','1/32 финала','1/16 финала','1/8 финала','Четвертьфинал','Полуфинал','Финал'];
function kf_rand(string $key,int $n): int {return (int)(hexdec(substr(hash('sha256',$key),0,7))%$n);}
function kf_shuffle(array $ids,string $seed): array {usort($ids,function($a,$b)use($seed){return strcmp(hash('sha256',$seed.'|'.$a),hash('sha256',$seed.'|'.$b))?:strcmp($a,$b);});return array_values($ids);}
function kf_catalog(): array {return json_decode('{"1":["Барселона","Зенит","Реал Мадрид","Арсенал","Краснодар","Пари Сен-Жермен","Спартак Москва","ЦСКА","Бавария","Боруссия Дортмунд","Ливерпуль","Интер","Динамо Махачкала","Манчестер Сити","Ахмат","Атлетико Мадрид"],"2":["Шеффилд Юнайтед","Сандерленд","Лидс Юнайтед","Гамбург","Блэкберн Роверс","Пиза","Эльче","Карлсруэ","Сассуоло","Фортуна Дюссельдорф","Урал","Ротор","Арсенал Тула","Торпедо Москва","Сочи","Пари НН"],"3":["Стокпорт Каунти","Рединг","Рексем","Блэкпул","Динамо Дрезден","Хаддерсфилд Таун","Мюнхен 1860","Линкольн Сити","Чарльтон Атлетик","Унтерхахинг","Алания","Волгарь","Машук-КМВ","Сибирь","Сокол Саратов","Динамо-Брянск"],"4":["Тулон","Хемницер","Понтеведра","Ноттс Каунти","Уолсолл","Порт Вейл","Донкастер Роверс","Локомотив Лейпциг","Колчестер Юнайтед","Честерфилд","Амкар","Динамо Ставрополь","Тюмень","Иртыш","Зенит-2","Торпедо Миасс"],"5":["Йорк Сити","Саутенд Юнайтед","Фрайталь","Ароса","Галифакс Таун","Истли","Олтрингем","Ауэрбах","Рочдейл","Кришов","Победа Хасавюрт","Нефтяник Избербаш","Динамо-2 Махачкала","Спартак-Нальчик","Нарт Черкесск","Дружба Майкоп"]}',true,512,JSON_THROW_ON_ERROR);}
function kf_russian_catalog(): array {return json_decode('{"kf-1-02":{"name":"Зенит","city":"Санкт-Петербург","country":"RU"},"kf-1-05":{"name":"Краснодар","city":"Краснодар","country":"RU"},"kf-1-07":{"name":"Спартак Москва","city":"Москва","country":"RU"},"kf-1-08":{"name":"ЦСКА","city":"Москва","country":"RU"},"kf-1-13":{"name":"Динамо Махачкала","city":"Махачкала","country":"RU"},"kf-1-15":{"name":"Ахмат","city":"Грозный","country":"RU"},"kf-2-11":{"name":"Урал","city":"Екатеринбург","country":"RU"},"kf-2-12":{"name":"Ротор","city":"Волгоград","country":"RU"},"kf-2-13":{"name":"Арсенал Тула","city":"Тула","country":"RU"},"kf-2-14":{"name":"Торпедо Москва","city":"Москва","country":"RU"},"kf-2-15":{"name":"Сочи","city":"Сочи","country":"RU"},"kf-2-16":{"name":"Пари НН","city":"Нижний Новгород","country":"RU"},"kf-3-11":{"name":"Алания","city":"Владикавказ","country":"RU"},"kf-3-12":{"name":"Волгарь","city":"Астрахань","country":"RU"},"kf-3-13":{"name":"Машук-КМВ","city":"Пятигорск","country":"RU"},"kf-3-14":{"name":"Сибирь","city":"Новосибирск","country":"RU"},"kf-3-15":{"name":"Сокол Саратов","city":"Саратов","country":"RU"},"kf-3-16":{"name":"Динамо-Брянск","city":"Брянск","country":"RU"},"kf-4-11":{"name":"Амкар","city":"Пермь","country":"RU"},"kf-4-12":{"name":"Динамо Ставрополь","city":"Ставрополь","country":"RU"},"kf-4-13":{"name":"Тюмень","city":"Тюмень","country":"RU"},"kf-4-14":{"name":"Иртыш","city":"Омск","country":"RU"},"kf-4-15":{"name":"Зенит-2","city":"Санкт-Петербург","country":"RU"},"kf-4-16":{"name":"Торпедо Миасс","city":"Миасс","country":"RU"},"kf-5-11":{"name":"Победа Хасавюрт","city":"Хасавюрт","country":"RU"},"kf-5-12":{"name":"Нефтяник Избербаш","city":"Избербаш","country":"RU"},"kf-5-13":{"name":"Динамо-2 Махачкала","city":"Махачкала","country":"RU"},"kf-5-14":{"name":"Спартак-Нальчик","city":"Нальчик","country":"RU"},"kf-5-15":{"name":"Нарт Черкесск","city":"Черкесск","country":"RU"},"kf-5-16":{"name":"Дружба Майкоп","city":"Майкоп","country":"RU"}}',true,512,JSON_THROW_ON_ERROR);}
function kf_apply_catalog(array &$w): bool {
 // Catalog v2 is an initial-season roster, not a retroactive rename of played fixtures.
 if(($w['catalogVersion']??0)>=2)return false;
 if($w['season']!==1||$w['round']!==0||!empty($w['results'])||!empty($w['event'])||!empty($w['cup'])||!empty($w['super']))return false;
 $catalog=kf_catalog();$russian=kf_russian_catalog();
 foreach($w['clubs'] as $id=>&$c){if(!preg_match('/^kf-([1-5])-([0-9]{2})$/',$id,$m))continue;
  if($c['owner']!==null||isset($c['rosterSeed'],$w['foundedBackups'][$id])||isset($c['rosterSeed'])||isset($w['rosterOverrides'][$id])||!empty($w['extraPlayers'][$id])||isset($c['logo'])||isset($w['clubXP'][$id]))continue;
  $l=(int)$m[1];$i=(int)$m[2]-1;if(isset($catalog[$l][$i]))$c['name']=$catalog[$l][$i];if(isset($russian[$id])){$c['city']=$russian[$id]['city'];$c['country']='RU';}
 }unset($c);$w['catalogVersion']=2;return true;
}
function kf_init(string $seed,?int $createdAt=null): array {
 $prefix=['Атлас','Орион','Феникс','Гранит','Вектор','Титан','Нова','Эверест','Форвард','Спектр','Импульс','Кристалл','Вулкан','Альтаир','Гелиос','Шторм'];
 $suffix=['Юнайтед','Сити','Атлетик','Альянс','Олимп','Прайм','Виктория','Рейсинг','Элит','Арсенал'];$colors=['#b6f66c','#57a1ed','#e66a6a','#e6b35c','#a78bfa'];
 $combinations=[];foreach($prefix as $p)foreach($suffix as $s)$combinations[]=$p.' '.$s;
 $names=kf_shuffle($combinations,$seed.'names');$clubs=[];
 for($level=1;$level<=5;$level++)for($i=1;$i<=16;$i++){$id='kf-'. $level.'-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);$clubs[$id]=['id'=>$id,'name'=>$names[($level-1)*16+$i-1],'level'=>$level,'origin'=>$level,'color'=>$colors[kf_rand($seed.$id,5)],'owner'=>null];}
 $w=['schema'=>1,'seed'=>$seed,'season'=>1,'clubs'=>$clubs,'round'=>0,'cup'=>[],'super'=>[],'results'=>[],'event'=>null,'serial'=>0,'last'=>null];kf_apply_catalog($w);
 if($createdAt!==null){$w['calendar']=kf_calendar_state($w);kf_calendar_begin_date($w['calendar'],$createdAt);}
 return $w;
}
require_once __DIR__.'/world-store.php';
require_once __DIR__.'/world-amateur.php';
function kf_found_name_pool(string $mode): array {
 $groups=[
 'caucasus'=>[['Магомед Ахмед Али Мурад Шамиль Гаджи Расул Абдулла Ибрагим Ислам Арсен Хабиб','Магомедов Алиев Гаджиев Ахмедов Омаров Расулов Абдуллаев Ибрагимов Атаев Сулейманов Юсупов Курбанов'],['Аслан Алан Тимур Заур Руслан Казбек Сослан Азамат Ислам Хетаг','Тедеев Кокоев Габараев Дзагоев Беков Куаджеев Тхагалегов Дударов Барагунов Кушхов'],['Муса Адам Адамхан Иса Мансур Умар Хамзат Салман Абубакар Асланбек','Мусаев Исаев Умаров Ахмадов Дадаев Батаев Хасанов Кадыров Эльмурзаев Муртазов']],
 'russia'=>[['Александр Дмитрий Иван Артём Максим Никита Михаил Сергей Павел Андрей Кирилл Илья Алексей Денис Егор Роман','Иванов Петров Соколов Орлов Волков Морозов Кузнецов Попов Смирнов Васильев Фёдоров Ковалёв Новиков Сидоров Лебедев Тихонов']],
 'world'=>[['Лукас Тиаго Рафаэл Габриэл Винисиус Матеус Педру','Силва Сантос Коста Алмейда Рибейро Перейра Соареш'],['Матео Хоакин Томас Николас Леандро Хулиан','Феррейра Гомес Соса Ромеро Молина Перес'],['Альваро Даниэль Марк Пабло Уго Диего','Гарсия Лопес Мартин Руис Торрес Наварро'],['Луи Тео Жюль Антуан Максим Ноа','Дюран Лоран Моро Лефевр Ришар Бернар'],['Лукас Феликс Йонас Леон Эмиль Никлас','Мюллер Вебер Вагнер Фишер Келлер Беккер'],['Оливер Джеймс Джек Итан Ноа Чарли','Уилсон Тейлор Браун Кларк Уокер Рид'],['Лоренцо Маттео Марко Андреа Лука Федерико','Росси Риччи Конти Марино Феррари Галли'],['Харуто Рэн Юто Такуми Кайто Сота','Танака Сато Кобаяси Ито Накамура Ямамото'],['Эмир Арда Керем Бурак Мерт Озан','Йылмаз Кая Демир Челик Акын Айдын'],['Амир Юсеф Амин Анас Омар Хамза','Бенали Идрисси Амрани Тази Мансури Алауи'],['Мамаду Ибраима Мусса Шейх Абду Исса','Диоп Ндиайе Фаль Сарр Гейе Ба']]];
 $pairs=$mode==='auto'?array_merge($groups['caucasus'],$groups['russia'],$groups['world']):($groups[$mode]??$groups['world']);$pool=[];foreach($pairs as [$first,$last])foreach(explode(' ',$first) as $a)foreach(explode(' ',$last) as $b)$pool[]=$a.' '.$b;return array_values(array_unique($pool));
}

/* Nationality is simulated sporting citizenship, not an inference about real people.
   Legacy fictional names and IDs stay unchanged; the fallback is stable across transfers. */
function kf_player_country(array $p): string {
 $country=$p['country']??null;if(is_string($country)&&kf_scout_region($country)!==null)return $country;
 static $map=null;if($map===null){
  $groups=[
   'RU'=>'Магомедов Алиев Гаджиев Ахмедов Омаров Расулов Абдуллаев Ибрагимов Атаев Сулейманов Юсупов Курбанов Тедеев Кокоев Габараев Дзагоев Беков Куаджеев Тхагалегов Дударов Барагунов Кушхов Мусаев Исаев Умаров Ахмадов Дадаев Батаев Хасанов Кадыров Эльмурзаев Муртазов Иванов Петров Соколов Орлов Волков Морозов Кузнецов Попов Смирнов Васильев Фёдоров Ковалёв Новиков Сидоров Лебедев Тихонов Савин Левин',
   'BR'=>'Силва Сантос Коста Алмейда Рибейро Перейра',
   'PT'=>'Соареш Карвалью Кошта',
   'AR'=>'Феррейра Гомес Соса Ромеро Молина Перес',
   'ES'=>'Гарсия Лопес Мартин Руис Торрес Наварро Солар',
   'FR'=>'Дюран Лоран Моро Лефевр Ришар Бернар Мартен Морель',
   'DE'=>'Мюллер Вебер Вагнер Фишер Келлер Беккер Фальк Талер',
   'GB'=>'Уилсон Тейлор Браун Кларк Уокер Рид Грант Дилан Эллис Ривер Ройс Харден',
   'IT'=>'Росси Риччи Конти Марино Феррари Галли Дарио',
   'JP'=>'Танака Сато Кобаяси Ито Накамура Ямамото',
   'TR'=>'Йылмаз Кая Демир Челик Акын Айдын',
   'MA'=>'Бенали Идрисси Амрани Тази Мансури Алауи',
   'SN'=>'Диоп Ндиайе Фаль Сарр Гейе Ба',
   'NO'=>'Ларсен Иверс Норден',
   'SE'=>'Альвар Вален',
   'NL'=>'Арден','RO'=>'Орлан','HR'=>'Каро'
  ];$map=[];foreach($groups as $code=>$lasts)foreach(explode(' ',$lasts) as $last)$map[$last]=$code;
 }
 $parts=explode(' ',trim((string)($p['name']??'')));$last=end($parts);
 if(isset($map[$last]))return $map[$last];
 $countries=['RU','BR','AR','DE','FR','ES','IT','GB','PT','NL','TR','JP','MA','NG','SN','HR','NO'];
 return $countries[kf_rand((string)($p['id']??$p['name']??'player').'|sporting-country',count($countries))];
}
function kf_position_details(): array {return ['ВРТ'=>['ВРТ'],'ЗАЩ'=>['ЛЗ','ЦЗ','ПЗ','ЛФЗ','ПФЗ'],'ПЗ'=>['ЛП','ЦП','ПП','ОПЗ','АПЗ'],'НАП'=>['ЛВ','ЦН','ПВ','ОФ']];}
function kf_player_position_detail(array $p): string {
 $group=$p['position']??'ПЗ';$roles=kf_position_details()[$group]??['ЦП'];$saved=$p['positionDetail']??null;if(is_string($saved)&&in_array($saved,$roles,true))return $saved;
 $id=(string)($p['id']??$p['name']??'');$n=0;
 if(preg_match('/-p(\d+)$/D',$id,$m))$n=(int)$m[1];
 $layout=['ВРТ'=>['ВРТ'],'ЗАЩ'=>['ЛЗ','ЦЗ','ЦЗ','ПЗ','ЛЗ','ЦЗ','ЦЗ','ПЗ'],'ПЗ'=>['ЛП','ЦП','ОПЗ','ПП','ЛП','АПЗ','ЦП','ПП'],'НАП'=>['ЦН','ЦН','ЛВ','ПВ']];
 $start=['ВРТ'=>1,'ЗАЩ'=>4,'ПЗ'=>12,'НАП'=>20];if($n>=($start[$group]??1)&&isset($layout[$group][$n-$start[$group]]))return $layout[$group][$n-$start[$group]];
 return $roles[kf_rand($id.'|position-detail|'.$group,count($roles))];
}
function kf_player_nationality(array $p): array {$p['aggression']=kf_aggression($p);$p['country']=kf_player_country($p);$p['positionDetail']=kf_player_position_detail($p);return $p;}

function kf_roster(array $w,string $id): array {
 $club=$w['clubs'][$id]??null;if(!$club)throw new DomainException('Клуб не найден.');
 if(isset($w['rosterOverrides'][$id]))return array_map('kf_player_nationality',array_merge($w['rosterOverrides'][$id],$w['extraPlayers'][$id]??[]));
 // Cache only the deterministic starting squad. Overrides and transfers stay live.
 static $baseSquads=[];
 $cacheKey=serialize([$w['seed'],$id,$club['origin'],$club['rosterSeed']??null,$club['nameMode']??null]);
 if(isset($baseSquads[$cacheKey]))return array_merge($baseSquads[$cacheKey],array_map('kf_player_nationality',$w['extraPlayers'][$id]??[]));
 $first=['Адам','Алан','Амир','Артур','Даниэль','Давид','Эмир','Ильяс','Леон','Лукас','Марк','Милан','Никлас','Омар','Рафаэль','Роман','Самир','Тимур','Эрик','Юлиан','Ренат','Натан','Алекс','Матео'];
 $last=['Альвар','Арден','Беккер','Вален','Грант','Дарио','Дилан','Иверс','Каро','Келлер','Ларсен','Левин','Мартен','Морель','Норден','Орлан','Ривер','Ройс','Савин','Солар','Талер','Фальк','Харден','Эллис'];
 $pool=[];foreach($first as $a)foreach($last as $b)$pool[]=$a.' '.$b;
 if(isset($club['nameMode']))$pool=kf_found_name_pool($club['nameMode']);
 $seed=$w['seed'].'|roster|'.$id.(isset($club['rosterSeed'])?'|'.$club['rosterSeed']:'');$names=kf_shuffle($pool,$seed);$roles=array_merge(array_fill(0,3,'ВРТ'),array_fill(0,8,'ЗАЩ'),array_fill(0,8,'ПЗ'),array_fill(0,4,'НАП'));$out=[];
 foreach($roles as $i=>$role){$key=$seed.'|'.$i;$rating=36+(5-$club['origin'])*9+kf_rand($key.'rating',16);$potential=min(99,$rating+5+kf_rand($key.'potential',21));$skills=[];foreach(['attack','defense','passing','dribbling','pace','stamina','keeping'] as $k){$bonus=($role==='ВРТ'&&$k==='keeping'||$role==='ЗАЩ'&&$k==='defense'||$role==='ПЗ'&&$k==='passing'||$role==='НАП'&&$k==='attack')?7:0;$skills[$k]=max(8,min($potential,$rating+$bonus+kf_rand($key.$k,15)-7));if($k==='keeping'&&$role!=='ВРТ')$skills[$k]=min(20,$skills[$k]);}
 $out[]=['id'=>$id.(isset($club['rosterSeed'])?'-g'.$club['rosterSeed']:'').'-p'.($i+1),'number'=>$i+1,'name'=>$names[$i],'position'=>$role,'age'=>18+kf_rand($key.'age',16),'rating'=>$rating,'potential'=>$potential,'skills'=>$skills];}
 if(count($baseSquads)>=192)$baseSquads=[];
 $baseSquads[$cacheKey]=array_map('kf_player_nationality',$out);
 return array_merge($baseSquads[$cacheKey],array_map('kf_player_nationality',$w['extraPlayers'][$id]??[]));
}
function kf_position_rating(array $p,string $role): int {if($p['position']===$role)return (int)$p['rating'];$q=$p;$q['position']=$role;return max(0,min((int)$p['rating'],(int)round(kf_roster_rating($q)*.85)));}
function kf_reserve_ids(array $w,string $club): array {
 if(in_array($w['simulationTeam']??'main',['youth','academy'],true))return [];
 return array_column(kf_reserve_players($w,$club),'id');
}
function kf_active_roster(array $w,string $club): array {
 $reserve=kf_reserve_ids($w,$club);return array_values(array_filter(kf_roster($w,$club),fn($p)=>!in_array($p['id'],$reserve,true)));
}
function kf_lineup_slots(array $w,string $id): array {
 $ps=array_values(array_filter(kf_active_roster($w,$id),fn($p)=>kf_match_available($w,$id,$p['id'])));$cfg=$w['tactics'][$id]??[];$formation=$cfg['formation']??null;if(!isset(KF_FORMATIONS[$formation??''])){$selected=array_values(array_filter(kf_roster($w,$id),fn($p)=>in_array($p['id'],$cfg['lineup']??[],true)));$counts=array_count_values(array_column($selected,'position'));$guess=($counts['ЗАЩ']??0).'-'.($counts['ПЗ']??0).'-'.($counts['НАП']??0);$formation=isset(KF_FORMATIONS[$guess])?$guess:'4-4-2';}$roles=kf_formation_roles($formation);
 $details=['4-4-2'=>['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ЛП','ЦП','ЦП','ПП','ЦН','ЦН'],'4-3-3'=>['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ЦП','ОПЗ','ЦП','ЛВ','ЦН','ПВ'],'4-5-1'=>['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ЛП','ЦП','ОПЗ','ЦП','ПП','ЦН'],'3-5-2'=>['ВРТ','ЦЗ','ЦЗ','ЦЗ','ЛП','ЦП','ОПЗ','АПЗ','ПП','ЦН','ЦН'],'3-4-3'=>['ВРТ','ЦЗ','ЦЗ','ЦЗ','ЛП','ЦП','ЦП','ПП','ЛВ','ЦН','ПВ'],'5-3-2'=>['ВРТ','ЛФЗ','ЦЗ','ЦЗ','ЦЗ','ПФЗ','ЦП','ОПЗ','ЦП','ЦН','ЦН'],'5-4-1'=>['ВРТ','ЛФЗ','ЦЗ','ЦЗ','ЦЗ','ПФЗ','ЛП','ЦП','ЦП','ПП','ЦН'],'4-2-3-1'=>['ВРТ','ЛЗ','ЦЗ','ЦЗ','ПЗ','ОПЗ','ОПЗ','ЛП','АПЗ','ПП','ЦН']][$formation];
 $by=array_column($ps,null,'id');$saved=$cfg['lineup']??[];$out=array_fill(0,11,null);$used=[];
 if(count($saved)===11&&count(array_unique($saved))===11&&!array_diff($saved,array_keys($by))){foreach($saved as $i=>$pid)$out[$i]=$by[$pid];}
 else {if(count($saved)===11&&array_is_list($saved)&&count(array_unique($saved))===11)foreach($saved as $i=>$pid)if(isset($by[$pid])){$out[$i]=$by[$pid];$used[$pid]=true;}foreach([true,false] as $exact)foreach($roles as $i=>$role){if($out[$i])continue;$pool=array_values(array_filter($ps,fn($p)=>!isset($used[$p['id']])&&$p['position']===$role&&(!$exact||kf_player_position_detail($p)===$details[$i])));usort($pool,fn($a,$b)=>((int)in_array($b['id'],$saved,true)<=>(int)in_array($a['id'],$saved,true))?:($b['rating']<=>$a['rating'])?:($a['number']<=>$b['number'])?:strcmp($a['id'],$b['id']));if($pool){$out[$i]=$pool[0];$used[$pool[0]['id']]=true;}}foreach($roles as $i=>$role){if($out[$i])continue;$pool=array_values(array_filter($ps,fn($p)=>!isset($used[$p['id']])));usort($pool,fn($a,$b)=>kf_position_rating($b,$role)<=>kf_position_rating($a,$role)?:$a['number']<=>$b['number']?:strcmp($a['id'],$b['id']));if($pool){$out[$i]=$pool[0];$used[$pool[0]['id']]=true;}}}
 $out=kf_playing_time_lineup($w,$id,$ps,$roles,$out);
 return ['formation'=>$formation,'roles'=>$roles,'players'=>$out];
}
function kf_lineup_rating(array $w,string $id): int {$s=kf_lineup_slots($w,$id);$sum=0;$n=0;foreach($s['players'] as $i=>$p)if($p){$sum+=kf_position_rating($p,$s['roles'][$i]);$n++;}return $n?(int)round($sum/$n):0;}
// The same personnel, lineup and fitness model is used for both live and automatic fixtures.
function kf_match_staff(array $w,string $id): array {
 if(isset($w['kickoffStaff'][$id]))return $w['kickoffStaff'][$id];
 $youth=($w['simulationTeam']??'main')==='youth';
 $staff=kf_sport_staff($w,$id,$youth);$owner=$w['clubs'][$id]['owner']??null;
 $coach=$w['employees'][$id]['coach']['uid']??$owner;
 $manager=$w['employees'][$id]['manager']['uid']??$owner;
 $clubLevel=1+intdiv($w['clubXP'][$id]??0,100);
 $experience=$coach!==null?kf_manager_level($w['managers'][$coach]??[]):$clubLevel;
 $technical=$staff['level']??min(4,1+intdiv($experience-1,3));
 $planning=$manager!==null?kf_manager_level($w['managers'][$manager]??[]):$clubLevel;
 $profile=$w['managers'][$coach]??null;
 if($profile!==null&&!$staff)kf_xp_init($profile);
 $coachSkills=$staff['staff']['profile']['skills']??($profile['skillAttributes']['coach']??[]);
 $managerStaff=$w['clubs'][$id]['clubManager']??[];
 $managerSkills=!empty($managerStaff['enabled'])?($managerStaff['profile']['skills']??[]):[];
 if(isset($w['employees'][$id]['manager'])||($owner!==null&&in_array(kf_profession($w,$id),['manager','president'],true)&&!$managerSkills)){
  $managerSkills=$w['managers'][$manager]['skillAttributes']['manager']??[];
 }
 $skillBonus=(
  ($coachSkills['tactics']??0)+($coachSkills['preparation']??0)+($coachSkills['motivation']??0)+($coachSkills['analysis']??0)
 )*.000025+(($managerSkills['personnel']??0)+($managerSkills['transfers']??0))*.000015;
 return [$clubLevel,$technical,$planning,$skillBonus,$coachSkills];
}
function kf_team_attributes(array $w,string $id): array {
 static $cache=[];
 $team=$w['simulationTeam']??'main';$links=$w['teamChemistry'][$id][$team]??[];
 [$clubLevel,$technical,$planning,$skillBonus]=kf_match_staff($w,$id);
 $fatigue=[];foreach(kf_roster($w,$id) as $p)$fatigue[$p['id']]=kf_fatigue($w,$p['id']);
 $out=$w['sentOff'][$id]??[];
 $key=hash('sha256',serialize([$w['seed'],$id,$w['clubs'][$id]['origin'],$w['clubs'][$id]['rosterSeed']??null,$team,$w['extraPlayers'][$id]??[],$w['rosterOverrides'][$id]??null,$w['injuries'][$id]??[],$w['medicalStaff'][$id]??[],$w['tactics'][$id]??[],$links,$w['season'],$w['round'],kf_clock($w),$fatigue,$out,$w['competitiveGames'][$id]??0,$w['matchLineup']??false,empty($w['friendlyLineup'])?array_intersect_key($w['cardBans']??[],$fatigue):[],$clubLevel,$technical,$planning,$skillBonus]));
 if(isset($cache[$key]))return $cache[$key];
 if(count($cache)>640)$cache=[];
 $slots=kf_lineup_slots($w,$id);$xi=[];
 foreach($slots['players'] as $i=>$p){
  if(!$p||isset($out[$p['id']]))continue;
  $role=$slots['roles'][$i];$fit=1-.35*$fatigue[$p['id']]/100;
  $skillFactor=$fit*($role===$p['position']?1:.85);
  $p['rating']=kf_position_rating($p,$role)*$fit;$p['position']=$role;
  foreach($p['skills'] as $skill=>$value)$p['skills'][$skill]=$value*$skillFactor;
  $xi[]=$p;
 }
 $chem=kf_chemistry($links,array_column($xi,'id'));
 // Skill bonuses are small compared to player ratings and match fitness.
 $experienceBonus=min(10,max(0,$clubLevel-1))*.001+min(3,max(0,$technical-1))*.006+min(10,max(0,$planning-1))*.0012;
 $bonus=min(.04,$experienceBonus*.65+$skillBonus);
 $factor=(1+($chem-40)*.002)*(1+$bonus)*min(1,count($xi)/11);
 $avg=function(array $roles,array $keys)use($xi,$factor):float{
  $sum=0;$n=0;
  foreach($xi as $p)if(in_array($p['position'],$roles,true))foreach($keys as $k){$sum+=$p['skills'][$k]??$p['rating'];$n++;}
  return min(99,$sum/max(1,$n)*$factor);
 };
 return $cache[$key]=['attack'=>$avg(['ПЗ','НАП'],['attack','dribbling','pace']),'defense'=>$avg(['ЗАЩ','ПЗ'],['defense','pace']),'control'=>$avg(['ЗАЩ','ПЗ','НАП'],['passing','dribbling','stamina']),'keeping'=>$avg(['ВРТ'],['keeping']),'overall'=>min(99,array_sum(array_column($xi,'rating'))/max(1,count($xi))*$factor)];
}
function kf_shootout(array $w,string $key,string $a,string $b): bool {
 if(!isset($w['clubs'][$a],$w['clubs'][$b]))return kf_rand($key,2)===1;
 $x=kf_team_attributes($w,$a);$y=kf_team_attributes($w,$b);
 $edge=($x['attack']-$y['attack'])*.004+($x['keeping']-$y['keeping'])*.006;
 return kf_rand($key,10000)<round(10000*max(.18,min(.82,.5+$edge)));
}
function kf_fixture_world(array $w,array $event,array $match): array {
 if(!empty($event['academy']))$w=kf_academy_fixture($w,$match);
 if(!empty($event['youth'])){
  $w['simulationTeam']='youth';
  foreach([$match['home'],$match['away']] as $id){
   $w['rosterOverrides'][$id]=kf_youth_roster($w,$id);
   unset($w['extraPlayers'][$id]);
  }
  $w['tactics']=$w['youthTactics']??[];
 }
 if(!empty($event['friendly']))$w['friendlyLineup']=true;
 if(isset($match['live']['kickoff'])){
  // A new calendar day can recover the squad for its next game while this one is running.
  $state=$match['live']['kickoff'];
  $w['calendar']['day']=$state['day'];$w['fatigue']=$state['fatigue'];$w['cardBans']=$state['bans'];
  $w['injuries']=$state['injuries'];$w['medicalStaff']=$state['medical'];
  $w['tactics']=$state['tactics'];$w['kickoffStaff']=$state['staff'];
 }
 return $w;
}
function kf_fixture_start(array $w,array $event,array $m,bool $detailed,bool $showPlayers=false): array {
 $live=['lineups'=>[],'formations'=>[],'adjusted'=>[]];
 foreach([$m['home'],$m['away']] as $id){
  $slots=kf_lineup_slots($w,$id);
  $live['lineups'][$id]=array_values(array_column(array_filter($slots['players']),'id'));
  $live['formations'][$id]=$slots['formation'];
  $medical=kf_staff_dev_bonuses($w,$id,'surgeon')['recoveryChance'];
  if($medical>0)$live['doctorRecovery'][$id]=$medical;
  $m['styles'][$id]??=$w['tactics'][$id]['style']??'balanced';
  if(!$detailed)continue;
  if($showPlayers)$live['players'][$id]=array_column(array_map(fn($p)=>array_intersect_key($p,array_flip(['id','name','number','position','positionDetail','rating','aggression']))+[
   'fatigue'=>kf_fatigue($w,$p['id']),'load'=>max(1,20-intdiv((int)($p['skills']['stamina']??50),15))
  ],kf_roster($w,$id)),null,'id');
  $live['strength'][$id]=array_map(fn($value)=>round($value,1),kf_team_attributes($w,$id));
 }
 $live['initial']=$live['lineups'];$m['live']=$live;
 $m['live']['first']=kf_half($w,$event,$m,1);
 return $m;
}
function kf_fixture_second(array $w,array $event,array &$m): void {
 if(empty($event['academy']))kf_coach_halftime($w,$m);
 $m['live']['second']=kf_half($w,$event,$m,2);
}
function kf_fixture_result(array $w,array $event,array $m): array {
 $l=$m['live'];$first=$l['first'];$second=$l['second'];
 $m['hg']=$first['hg']+$second['hg'];$m['ag']=$first['ag']+$second['ag'];
 $m['winner']=$m['hg']===$m['ag']?null:($m['hg']>$m['ag']?$m['home']:$m['away']);$m['penalties']=null;
 if(!$m['winner']&&!in_array($event['type'],['league','playoff'],true)&&empty($event['khGroup'])){
  $home=kf_shootout($w,$w['seed'].$event['id'].$m['home'].'pen',$m['home'],$m['away']);
  $m['winner']=$home?$m['home']:$m['away'];$m['penalties']=$home?[5,4]:[4,5];
 }
 $m['report']=['goals'=>array_merge($first['goals'],$second['goals']),'cards'=>array_merge($first['cards']??[],$second['cards']??[]),'warnings'=>array_merge($first['warnings']??[],$second['warnings']??[]),'lineups'=>$l['lineups'],'initial'=>$l['initial']??$l['lineups'],'substitutions'=>$l['adjusted']];
 if(isset($l['strength']))$m['report']+=['formations'=>$l['formations']??[],'strength'=>$l['strength']];
 if(isset($l['players']))$m['report']['players']=$l['players'];
 if(isset($l['doctorRecovery']))$m['doctorRecovery']=$l['doctorRecovery'];
 unset($m['live']);return $m;
}
function kf_play_fixture(array $w,array $event,array $m): array {
 $w=kf_fixture_world($w,$event,$m);
 $m=kf_fixture_start($w,$event,$m,!empty($m['humans']));
 kf_fixture_second($w,$event,$m);
 return kf_fixture_result($w,$event,$m);
}
function kf_scorer(array $w,array $available,string $key,bool $fitnessApplied=false): ?array {
 $weights=[];$total=0;
 foreach($available as $i=>$p){
  $s=$p['skills'];$weight=match($p['position']){'НАП'=>5,'ПЗ'=>2,default=>1};
  $total+=max(1,(int)round($weight*(.65*$s['attack']+.2*$s['dribbling']+.15*$s['pace'])*($fitnessApplied?1:1-kf_fatigue($w,$p['id'])*.004)));
  $weights[$i]=$total;
 }
 if(!$total)return null;
 $pick=kf_rand($key,$total);foreach($weights as $i=>$limit)if($pick<$limit)return $available[$i];
 return null;
}
function kf_auto_club(array $w,string $id): bool {
 return !empty($w['sharedCareerVersion'])&&isset($w['clubs'][$id])&&$w['clubs'][$id]['owner']===null&&empty($w['clubs'][$id]['bankrupt'])&&empty($w['clubs'][$id]['retired']);
}
function kf_auto_progress(array $w,string $id): array {
 $s=$w['autoProgress'][$id]??[];
 if(($s['season']??null)!==$w['season'])return ['season'=>$w['season'],'main'=>0,'youth'=>0,'individual'=>0,'bids'=>0,'refusals'=>0,'signed'=>0,'sold'=>0];
 return $s;
}
function kf_auto_count(array &$w,string $id,string $field): void {
 $s=kf_auto_progress($w,$id);$s[$field]++;$w['autoProgress'][$id]=$s;
}
function kf_auto_lesson(array &$w,string $id,string $seed): void {
 $youth=kf_rand($seed.'academy',3)===0;$ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);
 $targets=[];$catalog=kf_training_catalog($w);
 foreach($ps as $p){
  if(kf_injured($w,$id,$p['id'])||kf_fatigue($w,$p['id'])>=40)continue;
  $skills=match($p['position']){'ВРТ'=>['keeping','defense'],'ЗАЩ'=>['defense','pace','stamina'],'ПЗ'=>['passing','dribbling','stamina'],default=>['attack','pace','dribbling']};
  foreach($skills as $k){
   $gap=min(99,$p['potential'])-$p['skills'][$k];if($gap<=0)continue;
   $targets[]=[$gap+max(0,23-$p['age'])+kf_rand($seed.$p['id'].$k,10),$p['id'],$k];
  }
 }
 if(!$targets)return;
 rsort($targets);[, $pid,$skill]=$targets[0];$course='player-'.$skill;$price=$catalog[$course]['price'];
 $args=['scope'=>'player','skill'=>$skill,'youth'=>$youth,'player'=>$pid];
 if(empty(kf_training_inventory($w,$id)[$course])){
  if(kf_balance($w,$id)<$price+250)return;
  kf_training($w,$id,$args+['mode'=>'buy','expectedPrice'=>$price]);
 }
 kf_training($w,$id,$args+['payment'=>'inventory']);kf_auto_count($w,$id,'individual');
}
function kf_auto_target(array $w,string $id,string $seed): ?array {
 $ps=kf_roster($w,$id);$budget=kf_balance($w,$id)-200;
 if($budget<50||count($ps)+kf_loan_reserved($w,$id)>=30)return null;
 $roles=['ВРТ'=>1,'ЗАЩ'=>4,'ПЗ'=>4,'НАП'=>2];$floor=[];
 foreach($roles as $role=>$n){
  $ratings=[];foreach($ps as $p)if($p['position']===$role&&!kf_injured($w,$id,$p['id']))$ratings[]=$p['rating'];
  rsort($ratings);$floor[$role]=$ratings[$n-1]??0;
 }
 // A small rotating shortlist prevents all clubs from bidding for the same player.
 $sellers=array_keys(array_filter($w['clubs'],fn($c)=>$c['id']!==$id&&kf_auto_club($w,$c['id'])&&abs($c['level']-$w['clubs'][$id]['level'])<=1));
 if(!$sellers)return null;
 $start=kf_rand($seed.'seller',count($sellers));$best=0;$choice=null;
 for($i=0;$i<min(count($sellers),6);$i++){
  $seller=$sellers[($start+$i)%count($sellers)];if(kf_club_live($w,$seller))continue;
  $list=kf_roster($w,$seller);if(count($list)<=18)continue;
  foreach($list as $p){
   $pid=$p['id'];$gain=$p['rating']-$floor[$p['position']];
   if($gain<1||isset($w['autoTransfers'][$pid])||isset($w['marketNegotiations'][$id][$pid])||kf_loaned($w,$pid)||kf_injured($w,$seller,$pid)||!kf_can_sell($list,$p))continue;
   $base=kf_transfer_quote($p,$w);if($base>$budget*1.1)continue;
   $value=$gain+.12*($p['potential']-$p['rating'])+max(0,24-$p['age'])*.28-2*$base/$budget;
   if($value<=$best||kf_auto_reserved($w,$pid))continue;
   $best=$value;
   $price=min($budget,(int)ceil($base*(80+kf_rand($seed.$pid,38))/100));
   $choice=['seller'=>$seller,'player'=>$pid,'price'=>$price,'season'=>$w['season'],'day'=>kf_clock($w),'due'=>kf_clock($w)+1+kf_rand($seed.'due',2),'tries'=>0];
  }
 }
 return $choice;
}
function kf_auto_bid(array &$w,string $id,array $bid): void {
 $seller=$bid['seller'];$pid=$bid['player'];$day=kf_clock($w);
 unset($w['autoBids'][$id]);
 if(isset($w['autoTransfers'][$pid])||kf_auto_reserved($w,$pid)||!kf_auto_club($w,$id)||!kf_auto_club($w,$seller)||$id===$seller||$bid['season']!==$w['season']||$day>$bid['day']+10)return;
 try{
  $p=kf_market_available($w,$seller,$pid);$price=$bid['price'];
  $counter=kf_market_counter($w,$id,$pid);
  if($counter){
   $price=$counter['price'];
   if(!$counter['met']&&$counter['kind']==='medical'&&kf_balance($w,$id)>=$price+kf_economy($w)[$counter['target']]+200){
    kf_medical($w,$id,['mode'=>'hire','staff'=>$counter['target']]);$counter=kf_market_counter($w,$id,$pid);
   }
   if(!$counter['met']){unset($bid['reply']);$bid['due']=$day+1;$w['autoBids'][$id]=$bid;return;}
   $bid['reply']??=$day+1+kf_rand($w['seed'].'|counter-reply|'.$pid,2);
   if($day<$bid['reply']){$bid['due']=$bid['reply'];$w['autoBids'][$id]=$bid;return;}
   $w['marketNegotiations'][$id][$pid]['acceptedDay']=$day;
  }
  if($price>kf_balance($w,$id)-200||kf_club_live($w,$id))return;
  kf_auto_count($w,$id,'bids');
  // Same offer validation, interest, seller minimum, roster locks, fees and history as a user's bid.
  kf_market_negotiate($w,'',$id,['seller'=>$seller,'player'=>$pid,'price'=>$price,'offer'=>true]);
  $w['autoTransfers'][$pid]=true;unset($w['marketNegotiations'][$id][$pid]);
  kf_auto_count($w,$id,'signed');kf_auto_count($w,$seller,'sold');
 }catch(KFMarketRefusal $e){
  kf_auto_count($w,$id,'refusals');$condition=kf_market_record_refusal($w,$e);
  if($bid['tries']<2){
   $bid['tries']++;
   $bid['price']=$condition['price']??($bid['tries']===2?$e->required:min($e->required,(int)ceil($e->base*1.14)));
   $bid['due']=$day+1;$w['autoBids'][$id]=$bid;
  }
 }catch(DomainException $e){
  // The target may have left or been injured while the offer was pending.
 }
}
function kf_auto_day(array &$w): void {
 $day=kf_clock($w);$stamp=$w['season'].'-'.$day;
 if(($w['autoDay']??null)===$stamp)return;
 $w['autoDay']=$stamp;
 foreach($w['clubs'] as $id=>$club){
  if(!kf_auto_club($w,$id)){unset($w['autoBids'][$id]);continue;}
  if(kf_club_live($w,$id))continue;
  $bid=$w['autoBids'][$id]??null;
  if($bid&&$day>=$bid['due'])kf_auto_bid($w,$id,$bid);
  $offset=kf_rand($w['seed'].'|auto|'.$id,12);$seed=$w['seed'].'|'.$id.'|'.$stamp;
  if(($day+$offset)%12===0)kf_auto_lesson($w,$id,$seed);
  if($bid||($day+$offset)%9||kf_auto_progress($w,$id)['signed']>=3)continue;
  $target=kf_auto_target($w,$id,$seed);
  if($target)$w['autoBids'][$id]=$target;
 }
}
function kf_match_injuries(array &$w,array $m,string $event,bool $youth=false): void {
 $report=$m['report']??[];
 foreach([$m['home'],$m['away']] as $id){
  $seed=$w['seed'].'|'.$w['season'].'|'.$event.'|injury|'.$id;
  $pool=[];$total=0;
  foreach($youth?kf_youth_roster($w,$id):kf_roster($w,$id) as $p){
   $pid=$p['id'];$minutes=kf_match_minutes($report,$id,$pid);
   if(!$minutes||kf_injured($w,$id,$pid))continue;
   $total+=(int)ceil($minutes*(1+kf_fatigue($w,$pid)/90));
   $pool[]=[$total,$p];
  }
  if(!$total||kf_rand($seed,10000)>=min(3000,$total*1.45))continue;
  $pick=kf_rand($seed.'player',$total);
  foreach($pool as [$limit,$p])if($pick<$limit){
   $severity=['light','light','medium','serious'][kf_rand($seed.'severity',4)];
   kf_record_injury($w,$id,$p,$severity,'match',$event,(int)($m['doctorRecovery'][$id]??0));
   if(kf_injured($w,$id,$p['id']))kf_invalidate_line($w,$id,$p['id'],$youth);
   break;
  }
 }
}
function kf_match_income(array &$w,array $event,array $m,string $id): void {
 $win=$m['winner']===$id;$draw=$m['winner']===null;$eco=kf_economy($w);
 $income=kf_official_match_income($w,$event,$m,$id);
 $cash=kf_balance($w,$id);$income=max(0,min($income,100000000-$cash));
 $w['wallets'][$id]=$cash+$income;
 kf_audit($w,'match-income',$id,($event['label']??'Матч').' · '.($win?'Победа':($draw?'Ничья':'Поражение')),$income);
}
// Keep details in the world for a future manager without resending every unrelated card on each poll.
function kf_archive_ai_cards(array &$w,array &$m,string $team,string $event): void {
 if(!kf_auto_club($w,$m['home'])||!kf_auto_club($w,$m['away']))return;
 unset($m['report']['warnings']);if(empty($m['report']['cards']))return;
 $log=[];
 foreach($m['report']['cards'] as $x)$log[]=[$x['club']===$m['home']?0:1,$x['playerId'],$x['player'],$x['color'],$x['minute']];
 $w['autoCardLog'][$team][$event][$m['home']]=json_encode($log,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 unset($m['report']['cards']);
}
function kf_saved_cards(array $w,array $m,string $team,string $event): array {
 if(isset($m['report']['cards']))return $m['report']['cards'];
 $log=$w['autoCardLog'][$team][$event][$m['home']]??null;if(!$log)return [];
 $cards=[];
 foreach(json_decode($log,true,512,JSON_THROW_ON_ERROR) as [$away,$pid,$name,$color,$minute])
  $cards[]=['club'=>$m[$away?'away':'home'],'playerId'=>$pid,'player'=>$name,'color'=>$color,'minute'=>$minute];
 return $cards;
}
function kf_auto_reserved(array $w,string $pid): bool {
 if(kf_loaned($w,$pid)||kf_market_locked($w,$pid))return true;
 foreach($w['transferOffers']??[] as $o)if(($o['player']??null)===$pid&&in_array($o['status'],['pending','contract'],true))return true;
 foreach($w['marketExchanges']??[] as $o)if($o['status']==='pending'&&in_array($pid,[$o['give'],$o['take']],true))return true;
 return false;
}
function kf_auto_season_rosters(array &$w): void {
 // Unclaimed clubs keep room for further deals. No player on loan, under negotiation or in a human club is released.
 foreach($w['autoReleased']??[] as $pid=>$season){
  if($season>=$w['season']||kf_market_locked($w,(string)$pid))continue;
  unset($w['releasedScouts'][$pid],$w['autoReleased'][$pid]);
 }
 foreach($w['clubs'] as $id=>$club){
  if(!kf_auto_club($w,$id))continue;
  $ps=kf_roster($w,$id);$reserved=kf_loan_reserved($w,$id);
  if(count($ps)+$reserved<29)continue;
  $line=kf_live_line($w,$id);
  $bench=array_filter($ps,fn($p)=>!in_array($p['id'],$line,true)&&empty($p['scoutContract'])&&empty($p['famous'])&&empty($p['scouted'])&&!kf_injured($w,$id,$p['id'])&&!kf_auto_reserved($w,$p['id']));
  usort($bench,fn($a,$b)=>($a['rating']+.25*$a['potential'])<=>($b['rating']+.25*$b['potential']));
  foreach($bench as $p){
   if(count($ps)+$reserved<=28)break;
   if(!kf_can_sell($ps,$p))continue;
   $pid=$p['id'];$ps=array_values(array_filter($ps,fn($q)=>$q['id']!==$pid));
   $w['releasedScouts'][$pid]=$p;$w['autoReleased'][$pid]=$w['season'];
   kf_invalidate_line($w,$id,$pid);
  }
  kf_save_roster($w,$id,$ps);
 }
}
function kf_power(array $w,string $id): float {return kf_team_attributes($w,$id)['overall'];}
function kf_schedule(array $ids): array {sort($ids,SORT_STRING);$rounds=[];$n=count($ids);for($r=0;$r<$n-1;$r++){$pairs=[];for($i=0;$i<$n/2;$i++){$a=$ids[$i];$b=$ids[$n-1-$i];$pairs[]=($r+$i)%2?[$b,$a]:[$a,$b];}$rounds[]=$pairs;$last=array_pop($ids);array_splice($ids,1,0,[$last]);}return array_merge($rounds,array_map(function($pairs){return array_map(function($p){return [$p[1],$p[0]];},$pairs);},$rounds));}
function kf_rows(array $w,int $level): array {$rows=[];foreach($w['clubs'] as $id=>$c)if($c['level']===$level&&empty($c['customLeagueOnly']))$rows[$id]=['id'=>$id,'p'=>0,'w'=>0,'d'=>0,'l'=>0,'gf'=>0,'ga'=>0,'pts'=>0];
 $events=$w['results'];if($w['event']&&!$w['event']['complete']&&!isset($w['event']['extra'])&&empty($w['event']['friendly']))$events[]=$w['event'];foreach($events as $e)if($e['type']==='league')foreach($e['matches'] as $m){$a=$m['home'];$b=$m['away'];if($m['hg']===null||!isset($rows[$a],$rows[$b]))continue;$hg=$m['hg'];$ag=$m['ag'];$rows[$a]['p']++;$rows[$b]['p']++;$rows[$a]['gf']+=$hg;$rows[$a]['ga']+=$ag;$rows[$b]['gf']+=$ag;$rows[$b]['ga']+=$hg;if($hg===$ag){$rows[$a]['d']++;$rows[$b]['d']++;$rows[$a]['pts']++;$rows[$b]['pts']++;}else{$winner=$hg>$ag?$a:$b;$loser=$hg>$ag?$b:$a;$rows[$winner]['w']++;$rows[$winner]['pts']+=3;$rows[$loser]['l']++;}}
 $rows=array_values($rows);usort($rows,function($a,$b){return $b['pts']<=>$a['pts']?:($b['gf']-$b['ga'])<=>($a['gf']-$a['ga'])?:$b['gf']<=>$a['gf']?:strcmp($a['id'],$b['id']);});return $rows;
}

/* New KH format: all 80 clubs, sixteen groups of five, one winner per group.
   Existing knockout seasons finish unchanged. */
function kf_kh_group_mode(array $w): bool {
 return !empty($w['sharedCareerVersion'])&&(!empty($w['khGroupStages'])||(!count($w['cup'])&&!(($w['event']['type']??null)==='cup'&&empty($w['event']['khGroup'])&&!isset($w['event']['extra']))));
}
function kf_kh_groups(array $w): array {
 $ids=kf_shuffle(kf_cup_club_ids($w),$w['seed'].'|kh-groups|'.$w['season']);if(count($ids)%16===0)return array_chunk($ids,intdiv(count($ids),16));$groups=array_fill(0,16,[]);foreach($ids as $i=>$id)$groups[$i%16][]=$id;return $groups;
}
function kf_kh_group_rounds(array $w): int {$n=max(array_map('count',kf_kh_groups($w)));return $n%2?$n:$n-1;}
function kf_kh_after(array $w): array {$n=kf_kh_group_rounds($w);$out=[];for($i=1;$i<=$n;$i++)$out[]=$i*2;for($i=1;$i<=4;$i++)$out[]=$n*2+$i*4;return $out;}
function kf_kh_group_public(array $w): array {
 if(!kf_kh_group_mode($w)&&empty($w['khGroupStages']))return [];
 $out=[];foreach(kf_kh_groups($w) as $i=>$ids){$stages=[];foreach($w['khGroupStages']??[] as $e){$e['matches']=array_values(array_filter($e['matches'],fn($m)=>in_array($m['home'],$ids,true)));$stages[]=$e;}$out[]=['label'=>'Группа '.($i+1),'rows'=>kf_extra_rows(['participants'=>$ids,'stages'=>$stages])];}return $out;
}
function kf_kh_group_draw(array $w): array {
 $i=count($w['khGroupStages']??[]);$pairs=[];foreach(kf_kh_groups($w) as $ids){$schedule=kf_schedule(count($ids)%2?array_merge($ids,['__bye']):$ids);foreach(($i<count($ids)+(count($ids)%2)-1?($schedule[$i]??[]):[]) as $p)if(!in_array('__bye',$p,true))$pairs[]=$p;}
 return ['type'=>'cup','khGroup'=>true,'label'=>'Групповой этап · тур '.($i+1),'pairs'=>$pairs,'byes'=>[]];
}

function kf_draw(array $w,string $type): ?array {$stages=$w[$type];$index=count($stages);$last=$index?$stages[$index-1]:null;if($last&&$last['champion'])return null;
 $groupMode=$type==='cup'&&kf_kh_group_mode($w);if($groupMode&&count($w['khGroupStages']??[])<kf_kh_group_rounds($w))return kf_kh_group_draw($w);
 if($type==='super'&&$w['round']<kf_official_rounds($w))return null;
 if($last){$ids=$last['byes'];foreach($last['matches'] as $m)$ids[]=$m['winner'];}
 else if($groupMode)$ids=array_map(fn($g)=>$g['rows'][0]['id'],kf_kh_group_public($w));else if($type==='cup')$ids=kf_cup_club_ids($w);else {
  $top=array_column(array_slice(kf_rows($w,1),0,4),'id');
  return ['type'=>'super','label'=>'Полуфинал','pairs'=>[[$top[0],$top[3]],[$top[1],$top[2]]],'byes'=>[]];
 }
 if(count($ids)<2)return null;$ids=kf_shuffle($ids,$w['seed'].'|'.$w['season'].'|'.$type.'|'.$index);$n=1;while($n*2<=count($ids))$n*=2;$games=count($ids)===$n?(int)($n/2):count($ids)-$n;$pairs=[];for($i=0;$i<$games;$i++)$pairs[]=[$ids[2*$i],$ids[2*$i+1]];
 return ['type'=>$type,'label'=>$type==='cup'?KF_CUP_LABELS[$index+($groupMode?3:0)]:(count($ids)>4?'Четвертьфинал':(count($ids)===4?'Полуфинал':'Финал')),'pairs'=>$pairs,'byes'=>array_slice($ids,$games*2)];
}
function kf_next(array $w): ?array {if(!empty($w['sharedCareerVersion'])&&($extra=kf_extra_next($w)))return $extra;foreach(['cup','super'] as $type){$d=kf_draw($w,$type);if($d&&($type==='super'||$w['round']>=($type==='cup'&&kf_kh_group_mode($w)?(kf_kh_after($w)[count($w['khGroupStages']??[])+count($w['cup'])]??kf_official_rounds($w)):KF_CUP_AFTER[count($w['cup'])])))return $d;}
 if($w['round']>=kf_official_rounds($w))return kf_playoff_draw($w);$pairs=[];for($l=1;$l<=kf_max_division($w);$l++)$pairs=array_merge($pairs,kf_official_schedule($w,$l)[$w['round']]??[]);return ['type'=>'league','label'=>'Тур '.($w['round']+1),'pairs'=>$pairs,'byes'=>[]];}
function kf_goals(string $key,float $mean): int {$p=exp(-$mean);$v=(kf_rand($key,1000000)+.5)/1000000;$sum=$p;$k=0;while($v>$sum&&$k<8){$k++;$p*=$mean/$k;$sum+=$p;}return $k;}
function kf_sim(array $w,array $e,array $m): array {if(!empty($w['sharedCareerVersion'])&&!isset($e['scale']))return kf_play_fixture($w,$e,$m);$a=$m['home'];$b=$m['away'];$key=$w['seed'].'|'.$w['season'].'|'.$e['id'].'|'.$a.'|'.$b;$pa=kf_team_attributes($w,$a);$pb=kf_team_attributes($w,$b);foreach(['home'=>&$pa,'away'=>&$pb] as $side=>&$strength){$penalty=$e['redPenalty'][$m[$side]]??1;foreach(['attack','defense','control','overall'] as $keyStat)$strength[$keyStat]*=$penalty;}unset($strength);
 $edge=function($x,$y){return ($x['attack']-.65*$y['defense']-.35*$y['keeping'])/38+($x['control']-$y['control'])/82+($x['overall']-$y['overall'])/100;};$attack=['balanced'=>1,'attack'=>1.2,'defense'=>.83];$defense=['balanced'=>1,'attack'=>.86,'defense'=>1.2];$sa=$m['styles'][$a]??$w['tactics'][$a]['style']??'balanced';$sb=$m['styles'][$b]??$w['tactics'][$b]['style']??'balanced';$fa=kf_tactic_factors($w['tactics'][$a]??[]);$fb=kf_tactic_factors($w['tactics'][$b]??[]);$hg=kf_goals($key.'h',max(.1,min(3.8,(1.35+$edge($pa,$pb))*$attack[$sa]*$fa['attack']/($defense[$sb]*$fb['defense'])))*($e['scale']??1));$ag=kf_goals($key.'a',max(.1,min(3.8,(1.1+$edge($pb,$pa))*$attack[$sb]*$fb['attack']/($defense[$sa]*$fa['defense'])))*($e['scale']??1));$m['hg']=$hg;$m['ag']=$ag;$m['winner']=$hg>$ag?$a:($ag>$hg?$b:null);$m['penalties']=null;if(!$m['winner']&&!in_array($e['type'],['league','playoff'],true)&&empty($e['khGroup'])){$m['winner']=kf_rand($key.'pen',2)?$a:$b;$m['penalties']=$m['winner']===$a?[5,4]:[4,5];}return $m;}
function kf_start(array &$w,array $next,int $now): void {$w['serial']++;$e=['id'=>'s'.$w['season'].'-e'.$w['serial'],'type'=>$next['type'],'label'=>$next['label'],'start'=>$now,'day'=>kf_clock($w),'deadline'=>$now+KF_WINDOW,'byes'=>$next['byes'],'matches'=>[],'complete'=>false];if(!empty($next['friendly']))$e['friendly']=true;if(isset($next['extra']))$e['extra']=$next['extra'];if(!empty($next['khGroup']))$e['khGroup']=true;if(isset($next['extraPhase']))$e['extraPhase']=$next['extraPhase'];
 foreach($next['pairs'] as $p){$a=$p[0];$b=$p[1];$humans=[];foreach($p as $id)if($w['clubs'][$id]['owner']!==null)$humans[]=$id;$m=['home'=>$a,'away'=>$b,'humans'=>$humans,'styles'=>[],'hg'=>null,'ag'=>null,'winner'=>null,'penalties'=>null];if(!$humans)$m=kf_sim($w,$e,$m);$e['matches'][]=$m;}$w['event']=$e;}
// Temperament is stable for an existing player, even before the first roster save.
// It is independent of rating, potential, training and match awards.
function kf_aggression(array $p): int {
 if(isset($p['aggression']))return max(0,min(100,(int)$p['aggression']));
 $seed=($p['id']??$p['name']??'player').'|aggression';
 return kf_rand($seed,71)+kf_rand($seed.'|2',31);
}
// Restore only unpaired cautions from completed matches of the current season.
// Historical matches and fines remain unchanged. No retroactive bans.
function kf_initial_cautions(array &$w): bool {
 if(isset($w['cardCarry']))return false;
 $w['cardCarry']=[];$seen=[];
 $count=function(array $m,string $team,string $event)use(&$w,&$seen){
  if(!isset($m['hg'],$m['ag']))return;
  $key=$team.'|'.$event.'|'.$m['home'].'|'.$m['away'];if(isset($seen[$key]))return;$seen[$key]=true;
  foreach(kf_saved_cards($w,$m,$team,$event) as $card){
   if(($card['color']??null)!=='yellow'||!isset($card['playerId']))continue;
   $pid=$card['playerId'];if(isset($w['cardCarry'][$pid]))unset($w['cardCarry'][$pid]);else $w['cardCarry'][$pid]=1;
  }
 };
 foreach($w['results']??[] as $e)if(empty($e['friendly']))foreach($e['matches']??[] as $m)$count($m,'main',$e['id']);
 foreach($w['extraTournaments']??[] as $t)foreach($t['stages']??[] as $e)if(str_starts_with($e['id'],'s'.$w['season'].'-'))foreach($e['matches'] as $m)$count($m,'main',$e['id']);
 foreach($w['youthRounds']??[] as $n=>$round)foreach($round as $m)$count($m,'youth','u19-'.$n);
 return true;
}

function kf_suspended(array $w,string $pid): bool {
 return isset($w['cardBans'][$pid])&&!($w['friendlyLineup']??false);
}
function kf_match_available(array $w,string $id,string $pid): bool {
 return !kf_suspended($w,$pid)&&!kf_injured($w,$id,$pid);
}
// Each player has independent opportunities for a foul. No team quota.
// Keep warnings separate from official cards, fines and the season ledger.
function kf_match_cards(array $w,array $event,array $m,array $lineups,int $start=0,int $span=90,array $excluded=[],?array &$warnings=null): array {
 $cards=[];$warnings=[];
 foreach([$m['home'],$m['away']] as $id){
  $key=$w['seed'].'|'.$w['season'].'|discipline|'.$event['id'].'|'.$id.'|'.$start;
  $pressure=['low'=>.82,'normal'=>1.0,'high'=>1.23][$w['tactics'][$id]['press']??'normal']??1;
  foreach(kf_roster($w,$id) as $p){
   $pid=$p['id'];if(!in_array($pid,$lineups[$id]??[],true)||in_array($pid,$excluded,true))continue;
   $a=kf_aggression($p)/100;if($a<=0)continue;
   $role=['ВРТ'=>.16,'ЗАЩ'=>1.20,'ПЗ'=>1.04,'НАП'=>.76][$p['position']]??1.0;
   $fatigue=kf_fatigue($w,$pid)/100;
   $chance=(.013+.091*$a)*$role*$pressure*(1+.25*$fatigue);
   $yellow=.04+.48*$a+.11*$a*$a+.03*$fatigue;
   $red=.0004+.024*($a**4);$steps=max(1,(int)ceil($span/22.5));
   $warned=false;$booked=0;
   for($i=0;$i<$steps;$i++){
    $k=$key.'|'.$pid.'|'.$i;
    if(kf_rand($k.'|foul',1000000)>=$chance*1000000*$span/($steps*22.5))continue;
    $lo=intdiv($span*$i,$steps);$hi=intdiv($span*($i+1),$steps);
    $item=['club'=>$id,'playerId'=>$pid,'player'=>$p['name'],'minute'=>$start+$lo+1+kf_rand($k.'|minute',max(1,$hi-$lo))];
    $severity=kf_rand($k.'|severity',1000000)/1000000;
    if($severity<$red){$cards[]=$item+['color'=>'red'];break;}
    if($severity<$red+$yellow+($warned?.12:0)){
     $cards[]=$item+['color'=>'yellow'];if(++$booked===2)break;
    }elseif(!$warned){$warnings[]=$item;$warned=true;}
   }
  }
 }
 $sort=fn($a,$b)=>$a['minute']<=>$b['minute']?:strcmp($a['playerId'],$b['playerId']);
 usort($cards,$sort);usort($warnings,$sort);return $cards;
}
// A ban belongs to the player. Only the next completed competitive fixture
// for the squad currently holding him consumes it, before new cards are counted.
function kf_apply_match_discipline(array &$w,array &$m,string $event,bool $youth=false): void {
 if(!empty($m['friendly'])||isset($m['disciplineApplied'])||!isset($m['hg'],$m['ag']))return;
 $m['disciplineApplied']=true;
 foreach([$m['home'],$m['away']] as $id){
  $roster=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);
  $by=array_column($roster,null,'id');$cards=[];$notice=[];
  foreach($by as $pid=>$p)unset($w['cardBans'][$pid]);
  foreach($m['report']['cards']??[] as $card){
   if(($card['club']??null)!==$id||!isset($by[$card['playerId']??'']))continue;
   $pid=$card['playerId'];
   if($card['color']==='yellow')$cards[$pid]['yellow']=($cards[$pid]['yellow']??0)+1;
   if($card['color']==='red')$cards[$pid]['red']=true;
  }
  foreach($cards as $pid=>$list){
   $yellow=$list['yellow']??0;$carry=($w['cardCarry'][$pid]??0)+$yellow;
   $reason=($yellow>=2?'second':(!empty($list['red'])?'red':($carry>=2?'pair':null)));
   if($carry%2)$w['cardCarry'][$pid]=1;else unset($w['cardCarry'][$pid]);
   if(!$reason)continue;
   $w['cardBans'][$pid]=$reason;
   $notice[]=$by[$pid]['name'].' — '.['second'=>'вторая жёлтая в одном матче','pair'=>'две жёлтые за сезон','red'=>'красная карточка'][$reason];
  }
  if($notice&&($w['clubs'][$id]['owner']??null)!==null)
   kf_calendar_mail($w,$id,'ban-'.$event.'-'.$id,'Дисквалификация · '.($youth?'U19':'Основной состав'),implode(". ",$notice).'. Пропуск одного следующего официального матча. При подборе состава замена будет выбрана автоматически.');
 }
}


// Read the actual match reports, including fixtures completed before the player ledger existed.
function kf_player_discipline(array $w,string $id): array {
 $season=$w['season'];$day=kf_clock($w);
 $book=($w['playerSettlements'][$id]['season']??null)===$season?$w['playerSettlements'][$id]:[];
 $group=['yellow'=>0,'red'=>0,'entries'=>[]];$teams=['main'=>$group,'youth'=>$group];$players=[];
 foreach(['main'=>kf_roster($w,$id),'youth'=>kf_youth_roster($w,$id)] as $team=>$roster){
  foreach($roster as $p){
   $pid=$p['id'];$account=$w['playerAccounts'][$pid]??[];
   $players[$pid]=['team'=>$team,'ban'=>$w['cardBans'][$pid]??null,'carry'=>$w['cardCarry'][$pid]??0,'funds'=>$account['funds']??100,'bonusToday'=>($account['bonusDay']??null)===$day&&($account['bonusSeason']??null)===$season,'fines'=>$book['fines'][$pid]??0,'bonuses'=>$book['bonuses'][$pid]??0];
  }
 }
 $seen=[];
 $record=function(string $team,string $event,string $label,array $m,bool $unfinished=false)use(&$teams,&$seen,$w,$id,$book,$players){
  if($id!==$m['home']&&$id!==$m['away'])return;
  $opponent=$id===$m['home']?$m['away']:$m['home'];
  $cards=kf_saved_cards($w,$m,$team,$event);
  if(isset($m['live']))$cards=kf_live_public($m['live'])['cards'];
  foreach($cards as $index=>$card){
   if(($card['club']??null)!==$id||!is_string($card['playerId']??null)||!in_array($card['color']??null,['yellow','red'],true))continue;
   $pid=$card['playerId'];$color=$card['color'];$minute=(int)($card['minute']??0);
   $key=substr(hash('sha256',implode('|',[$w['season'],$team,$event,$id,$opponent,$pid,$minute,$color,$index])),0,24);
   if(isset($seen[$key]))continue;$seen[$key]=true;
   $row=&$teams[$team]['entries'][$pid];
   $row??=['name'=>$card['player']??'Футболист','yellow'=>0,'red'=>0,'cards'=>[]];
   $row[$color]++;$teams[$team][$color]++;
   $paid=$book['cards'][$key]??0;
   $limit=$paid||$unfinished||($players[$pid]['team']??null)!==$team?0:min($color==='red'?30:10,$players[$pid]['funds']);
   $row['cards'][]=['key'=>$key,'match'=>$label,'opponent'=>$opponent,'color'=>$color,'minute'=>$minute,'fine'=>$paid,'max'=>$limit,'pending'=>$unfinished];
   unset($row);
  }
 };
 foreach($w['results']??[] as $e){
  if(!empty($e['friendly']))continue;
  foreach($e['matches'] as $m)$record('main',$e['id'],$e['label']??'Матч',$m);
 }
 foreach($w['extraTournaments']??[] as $t)foreach($t['stages']??[] as $e){
  if(!str_starts_with($e['id'],'s'.$season.'-'))continue;
  foreach($e['matches'] as $m)$record('main',$e['id'],$e['label']??$t['name'],$m);
 }
 foreach($w['youthRounds']??[] as $round=>$matches)foreach($matches as $m)
  $record('youth','u19-'.$round,'U19 · Тур '.($round+1),$m);
 $e=$w['event']??null;
 if($e&&empty($e['complete'])&&empty($e['friendly']))foreach($e['matches'] as $m)$record('main',$e['id'],$e['label']??'Матч',$m,true);
 return ['season'=>$season,'day'=>$day,'yellow'=>$teams['main']['yellow'],'red'=>$teams['main']['red'],'teams'=>$teams,'players'=>$players,'blocked'=>kf_club_live($w,$id),'bonusLimit'=>100];
}
function kf_settle_player(array &$w,string $uid,array $v): void {
 $id=kf_mine($w,$uid);
 if(!$id||($v['club']??null)!==$id||!in_array(kf_user_role($w,$id,$uid),['coach','manager','president'],true))throw new DomainException('Управлять выплатами может только руководство своего клуба.');
 if(kf_club_live($w,$id))throw new DomainException('Сначала дождитесь окончания матча.');
 $pid=$v['player']??null;$mode=$v['mode']??null;$amount=$v['amount']??null;
 if(!is_string($pid)||!is_bool($v['youth']??null)||!in_array($mode,['fine','bonus'],true)||!is_int($amount)||$amount<1)throw new DomainException('Укажите целую сумму в KC.');
 $team=$v['youth']?'youth':'main';$ps=$v['youth']?kf_youth_roster($w,$id):kf_roster($w,$id);
 $p=array_column($ps,null,'id')[$pid]??null;
 if(!$p)throw new DomainException('Футболист больше не входит в этот состав.');
 $state=kf_player_discipline($w,$id);$person=$state['players'][$pid];$cash=kf_balance($w,$id);
 if(($v['season']??null)!==$state['season']||($v['day']??null)!==$state['day']||($v['budget']??null)!==$cash||($v['funds']??null)!==$person['funds'])
  throw new DomainException('День или баланс изменился. Откройте состав заново и проверьте сумму.');
 $book=($w['playerSettlements'][$id]['season']??null)===$w['season']?$w['playerSettlements'][$id]:['season'=>$w['season']];
 $account=$w['playerAccounts'][$pid]??['funds'=>$person['funds']];
 if($mode==='fine'){
  $key=$v['card']??null;
  $card=is_string($key)?(array_column($state['teams'][$team]['entries'][$pid]['cards']??[],null,'key')[$key]??null):null;
  if(!$card||$card['pending']||$card['fine'])throw new DomainException('Нужна карточка завершённого матча, за которую ещё не назначали штраф.');
  if($amount>$card['max']||$cash+$amount>100000000)throw new DomainException('Превышен лимит штрафа или бюджета.');
  $account['funds']-=$amount;$book['cards'][$key]=$amount;
  $book['fines'][$pid]=($book['fines'][$pid]??0)+$amount;
  $w['wallets'][$id]=$cash+$amount;
  kf_audit($w,'player-fine',$id,'Штраф · '.$p['name'].' · '.($card['color']==='red'?'красная':'жёлтая').' · '.$card['match'].' · '.$card['minute'].'′',$amount);
 }else{
  if($person['bonusToday'])throw new DomainException('Сегодня футболист уже получил премию.');
  if($amount>$state['bonusLimit'])throw new DomainException('Превышен лимит премии.');
  if($amount>$cash)throw new DomainException('Недостаточно KC в бюджете клуба.');
  $account['funds']+=$amount;$account['bonusDay']=$state['day'];$account['bonusSeason']=$state['season'];
  $book['bonuses'][$pid]=($book['bonuses'][$pid]??0)+$amount;
  $w['wallets'][$id]=$cash-$amount;
  kf_audit($w,'player-bonus',$id,'Премия футболисту · '.$p['name'],-$amount);
 }
 $w['playerAccounts'][$pid]=$account;$w['playerSettlements'][$id]=$book;
}
function kf_match_minutes(array $report,string $id,string $pid): int {
 $initial=$report['initial'][$id]??$report['lineups'][$id]??[];
 $sub=$report['substitutions'][$id]??[];
 $from=in_array($pid,$initial,true)?0:90;$to=90;
 foreach($sub['moves']??[['minute'=>45,'in'=>$sub['in']??[],'out'=>$sub['out']??[]]] as $move){
  if(in_array($pid,$move['in'],true))$from=$move['minute'];
  if(in_array($pid,$move['out'],true))$to=$move['minute'];
 }
 foreach($report['cards']??[] as $card)if($card['playerId']===$pid&&$card['club']===$id&&$card['color']==='red')$to=min($to,$card['minute']);
 return max(0,$to-$from);
}
function kf_award_match_player(array &$w,array &$m,string $event,bool $youth=false,?array $lines=null): void {
 if(isset($m['report']['bestPlayer'])||$m['hg']===null||$m['ag']===null)return;
 $report=$m['report']??[];$winner=null;$best=-INF;
 $goals=array_count_values(array_column($report['goals']??[],'playerId'));$cards=[];
 foreach($report['cards']??[] as $card)$cards[$card['playerId']][]= $card['color'];
 foreach([$m['home'],$m['away']] as $id){
  $ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);
  $report['lineups'][$id]??=$lines[$id]??kf_live_line($w,$id);
  $against=$id===$m['home']?$m['ag']:$m['hg'];
  foreach($ps as $i=>$p){
   $pid=$p['id'];$minutes=kf_match_minutes($report,$id,$pid);
   if(!$minutes||in_array('red',$cards[$pid]??[],true))continue;
   $clean=!$against&&$minutes>=60;
   $score=($goals[$pid]??0)*3+($m['winner']===$id?1:0)+$minutes/90
    +($clean?match($p['position']){'ВРТ'=>1.7,'ЗАЩ'=>1.2,default=>0}:0)
    -count($cards[$pid]??[])*.8+($p['rating']??50)/100
    +kf_rand($w['seed'].'|best|'.$w['season'].'|'.$event.'|'.$pid,1000)/1000;
   if($score>$best){$best=$score;$winner=[$id,$i,$ps];}
  }
 }
 if(!$winner)return;
 [$id,$index,$ps]=$winner;$p=&$ps[$index];$before=$p['rating'];$raised=0;
 foreach(KF_TRAIN_SKILLS as $skill)if($p['skills'][$skill]<99){$p['skills'][$skill]++;$raised++;}
 $p['rating']=min(99,max($before,kf_roster_rating($p)));$p['potential']=max($p['potential'],$p['rating']);
 $m['report']['bestPlayer']=['club'=>$id,'playerId'=>$p['id'],'name'=>$p['name'],'number'=>$p['number'],'before'=>$before,'rating'=>$p['rating'],'improved'=>$raised];
 kf_save_roster($w,$id,$ps,$youth);
 if(($w['clubs'][$id]['owner']??null)!==null)kf_calendar_mail($w,$id,'motm-result-'.$event.'-'.$id,'Игрок матча · '.($youth?'U19':'Основа'),$p['name'].' · '.($raised?'+1 ко всем навыкам до 99.':'Все навыки уже на максимуме.').' Рейтинг '.$before.' → '.$p['rating'].'.');
}
function kf_discipline_finish(array &$w,array &$e): void {
 if(!empty($e['friendly']))return;
 foreach($e['matches'] as &$m){
  if(isset($m['disciplineApplied'])||!isset($m['hg'],$m['ag']))continue;
  if(!isset($m['report']['cards'])){
   $lines=[];foreach([$m['home'],$m['away']] as $id){
    $slots=kf_lineup_slots($w,$id);
    $lines[$id]=array_values(array_column(array_filter($slots['players']),'id'));
    $m['report']['formations'][$id]=$slots['formation'];
    $m['report']['players'][$id]=array_column(array_map(fn($p)=>array_intersect_key($p,array_flip(['id','name','number','position','rating'])),array_filter($slots['players'])),null,'id');
   }
   $m['report']['lineups']=$lines;
   $m['report']['cards']=kf_match_cards($w,$e,$m,$lines,0,90,[],$warnings);
   $m['report']['warnings']=$warnings;
  }
  // Old/manual match protocols may contain two cautions without a send-off marker.
  $reds=array_fill_keys(array_column(array_filter($m['report']['cards'],fn($c)=>$c['color']==='red'),'playerId'),true);$seen=[];
  foreach($m['report']['cards'] as $c)if($c['color']==='yellow'){
   $pid=$c['playerId'];if(isset($seen[$pid])&&!isset($reds[$pid])){$m['report']['cards'][]=['color'=>'red','secondYellow'=>true]+$c;$reds[$pid]=true;}$seen[$pid]=true;
  }
  kf_apply_match_discipline($w,$m,$e['id']);
  foreach($m['report']['cards'] as $card){
   $id=$card['club'];if(($w['discipline'][$id]['season']??null)!==$w['season'])$w['discipline'][$id]=['season'=>$w['season'],'yellow'=>0,'red'=>0];
   $w['discipline'][$id][$card['color']]++;
  }
 }
 unset($m);
}
function kf_finish(array &$w,string $slot='event'): void {
 if($slot==='academyEvent'){kf_academy_finish($w);return;}
 if($slot==='youthEvent'){kf_finish_youth_event($w);return;}
 $e=$w['event'];if($e['complete'])return;foreach($e['matches'] as $m)if($m['hg']===null)return;$e['complete']=true;if(!empty($w['sharedCareerVersion'])&&empty($e['friendly']))kf_discipline_finish($w,$e);if(!empty($w['sharedCareerVersion'])&&empty($e['friendly'])){foreach($e['matches'] as &$finished)kf_award_match_player($w,$finished,$e['id']);unset($finished);}$w['event']=$e;if(!empty($w['sharedCareerVersion'])){
  foreach($e['matches'] as &$played){
   kf_fatigue_match($w,$played);
   if(empty($e['friendly'])){
    kf_match_injuries($w,$played,$e['id']);
    foreach([$played['home'],$played['away']] as $club)$w['competitiveGames'][$club]=1+($w['competitiveGames'][$club]??0);
   }
   if(empty($e['friendly']))kf_archive_ai_cards($w,$played,'main',$e['id']);
   if(empty($played['humans']))unset($played['report']['lineups'],$played['report']['initial'],$played['report']['substitutions']);
  }unset($played);$w['event']=$e;
 }if(!empty($e['friendly'])){kf_friendly_finish($w,$e);return;}if(isset($e['extra'])){if(!empty($e['scheduled']))foreach($e['matches'] as $m)foreach([$m['home'],$m['away']] as $club)kf_calendar_mail($w,$club,$e['id'].'-result-'.$club,'Матч завершён',$w['clubs'][$m['home']]['name'].' '.$m['hg'].':'.$m['ag'].' '.$w['clubs'][$m['away']]['name']);kf_extra_finish($w,$e);return;}if($e['type']==='playoff'&&!empty($w['playoff'])){
  foreach($e['matches'] as $i=>&$m)$m+=kf_playoff_result($w,$w['playoff'][0]['matches'][$i],$m);
  unset($m);$w['event']=$e;
 }
 kf_stadium_settle($w,$e);$w['results'][]=$e;kf_manager_rewards($w,$e);kf_club_rewards($w,$e);if(!empty($e['scheduled']))foreach($e['matches'] as $m)foreach([$m['home'],$m['away']] as $club)kf_calendar_mail($w,$club,$e['id'].'-result-'.$club,'Матч завершён',$w['clubs'][$m['home']]['name'].' '.$m['hg'].':'.$m['ag'].' '.$w['clubs'][$m['away']]['name']);if(!empty($e['khGroup'])){$w['khGroupStages'][]=$e;return;}if($e['type']==='league')$w['round']++;else{$e['champion']=count($e['matches'])===1&&!$e['byes']?$e['matches'][0]['winner']:null;$w[$e['type']][]=$e;}}
function kf_playoff_draw(array $w): ?array {
 $leg=count($w['playoff']??[]);if($leg>=2)return null;
 $pairs=[];
 if(!$leg){
  $upper=kf_rows($w,1);
  for($l=2;$l<=kf_max_division($w);$l++){
   $lower=kf_rows($w,$l);
   $rule=kf_official_rule($w,$l);for($i=0;$i<$rule['playoffs'];$i++)$pairs[]=[$lower[$rule['up']+$i]['id'],$upper[count($upper)-1-$rule['up']-$i]['id']];
   $upper=$lower;
  }
 }else foreach($w['playoff'][0]['matches'] as $m)$pairs[]=[$m['away'],$m['home']];
 return ['type'=>'playoff','label'=>$leg?'Ответные матчи':'Первые матчи','pairs'=>$pairs,'byes'=>[]];
}
function kf_playoff_result(array $w,array $one,array $two): array {
 if($one['home']!==$two['away']||$one['away']!==$two['home'])throw new LogicException('Нарушена пара стыковых матчей.');
 $a=$two['home'];$b=$two['away'];$ga=$two['hg']+$one['ag'];$gb=$two['ag']+$one['hg'];$pens=null;
 if($ga===$gb){
  $homeWins=kf_shootout($w,$w['seed'].'|shootout|'.$w['season'].'|'.$a.'|'.$b,$a,$b);
  $pens=$homeWins?[5,4]:[4,5];
 }else $homeWins=$ga>$gb;
 return ['aggregate'=>[$ga,$gb],'aggregatePenalties'=>$pens,'qualified'=>$homeWins?$a:$b];
}
function kf_new_season(array &$w): void {
 if($w['round']!==kf_official_rounds($w)||count($w['playoff']??[])!==2||empty(end($w['super'])['champion'])||empty(end($w['cup'])['champion']))throw new LogicException('Сезон ещё не завершён.');
 $tables=[];for($l=1;$l<=kf_max_division($w);$l++)$tables[$l]=kf_rows($w,$l);
 $compact=fn($m)=>array_intersect_key($m,array_flip(['home','away','hg','ag','winner','penalties','aggregate','aggregatePenalties','qualified']));
 $superStages=array_map(fn($stage)=>['label'=>$stage['label'],'matches'=>array_map($compact,$stage['matches'])],$w['super']);
 $last=['season'=>$w['season'],'champion'=>$tables[1][0]['id'],'cup'=>end($w['cup'])['champion'],'super'=>end($w['super'])['champion'],'tables'=>$tables,'playoffs'=>[],'superStages'=>$superStages];
 $moves=[];$index=0;
 for($l=2;$l<=kf_max_division($w);$l++){
  $rule=kf_official_rule($w,$l);
  for($i=0;$i<$rule['up'];$i++){
   $moves[$tables[$l][$i]['id']]=$l-1;
   $moves[$tables[$l-1][count($tables[$l-1])-1-$i]['id']]=$l;
  }
  for($i=0;$i<$rule['playoffs'];$i++){
   $one=$w['playoff'][0]['matches'][$index];$two=$w['playoff'][1]['matches'][$index++];
   $a=$one['home'];$b=$one['away'];$up=$two['qualified']===$a;
   if($up){$moves[$a]=$l-1;$moves[$b]=$l;}
   $last['playoffs'][]=['lower'=>$a,'upper'=>$b,'up'=>$up,'legs'=>[$compact($one),$compact($two)]];
  }
 }
 if(!empty($w['sharedCareerVersion'])){kf_sport_goal_finish($w,$tables,$moves);kf_manager_season_end($w,$tables);}
 foreach($moves as $id=>$l)$w['clubs'][$id]['level']=$l;
 $last['moves']=$moves;$w['last']=$last;kf_official_rollover($w,$tables);$w['season']++;unset($w['cupClubIds']);$w['autoBids']=[];$w['autoTransfers']=[];$w['autoCardLog']=[];$w['cardCarry']=[];$w['playerSettlements']=[];$w['round']=0;$w['cup']=[];$w['khGroupStages']=[];$w['super']=[];$w['playoff']=[];$w['results']=[];$w['event']=null;$w['serial']=0;$w['youthRounds']=[];$w['youthEvent']=null;
 kf_bank_legacy($w);
 if(!empty($w['sharedCareerVersion'])){kf_auto_season_rosters($w);kf_youth_age_transition($w,true);kf_manager_next_contracts($w);}
 if(!empty($w['academies']))kf_academy_season($w);
}
/* Versioned shared-season progression. Keep current results and active fixtures intact. */
const KF_TRAIN_SKILLS=['attack','defense','passing','dribbling','pace','stamina','keeping'];
// Old staffing keys remain valid for saved teams, contracts and replays. Only the former
// surgeon is offered to new buyers as the club doctor.
const KF_MEDICS=['masseur'=>150,'therapist'=>300,'surgeon'=>500];
const KF_DOCTOR='surgeon';
const KF_DOCTOR_RECOVERY=[2,3];
function kf_has_doctor(array $staff): bool {return (bool)array_intersect(array_keys(KF_MEDICS),$staff);}
function kf_doctor_public(array $w,string $id): array {
 $staff=$w['medicalStaff'][$id]??[];$instant=kf_medical_full($staff);
 $range=kf_staff_dev_bonuses($w,$id,'surgeon')['recoveryChance']>0?[1,KF_DOCTOR_RECOVERY[1]]:KF_DOCTOR_RECOVERY;
 return ['id'=>KF_DOCTOR,'hired'=>kf_has_doctor($staff),'price'=>kf_economy($w)[KF_DOCTOR],
  'recovery'=>$instant?[0,0]:$range];
}
function kf_youth_roster(array $w,string $id): array {if(isset($w['youthOverrides'][$id]))return array_map('kf_player_nationality',$w['youthOverrides'][$id]);$copy=$w;unset($copy['rosterOverrides'][$id],$copy['extraPlayers'][$id]);$copy['clubs'][$id]['rosterSeed']=($w['clubs'][$id]['rosterSeed']??'').'|U19';$out=kf_roster($copy,$id);foreach($out as &$p){$p['age']=16+kf_rand($p['id'].'age',4);$p['rating']=max(20,$p['rating']-12);$p['potential']=min(99,$p['potential']+8);foreach($p['skills'] as $k=>$v)$p['skills'][$k]=max(8,$v-12);}unset($p);return $out;}
function kf_clock(array $w): int {return $w['calendar']['day']??(($w['season']-1)*30+$w['round']);}


/* Fatigue travels with the footballer, irrespective of club. 0 is rested. */
function kf_fatigue(array $w,string $pid): int {return max(0,min(100,(int)($w['fatigue'][$pid]??0)));}
function kf_fatigue_add(array &$w,array $p,int $load): void {
 $amount=max(1,$load-intdiv((int)($p['skills']['stamina']??50),15));$w['fatigue'][$p['id']]=min(100,kf_fatigue($w,$p['id'])+$amount);
}
function kf_fatigue_recover(array &$w): void {
 if(empty($w['fatigue']))return;
 foreach($w['clubs'] as $id=>$club){if(!empty($club['retired']))continue;$rate=[8,6,4,2][min(3,count(array_unique($w['medicalStaff'][$id]??[])))];foreach(array_merge(kf_roster($w,$id),kf_youth_roster($w,$id),array_values($w['youthGraduates'][$id]??[])) as $p){$pid=$p['id'];if(!isset($w['fatigue'][$pid]))continue;$v=max(0,kf_fatigue($w,$pid)-$rate);if($v)$w['fatigue'][$pid]=$v;else unset($w['fatigue'][$pid]);}}
}
function kf_fatigue_match(array &$w,array $m,bool $youth=false): void {
 foreach([$m['home'],$m['away']] as $id){$ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);$line=$m['report']['lineups'][$id]??null;if($line)$line=array_values(array_unique(array_merge($line,$m['report']['substitutions'][$id]['out']??[])));if(!$line){$copy=$w;if($youth){$copy['rosterOverrides'][$id]=$ps;$copy['extraPlayers'][$id]=[];$copy['tactics']=$w['youthTactics']??[];}$line=kf_live_line($copy,$id);}foreach($ps as $p)if(in_array($p['id'],$line,true)){ $minutes=isset($m['report']['lineups'][$id])?kf_match_minutes($m['report'],$id,$p['id']):90;if($minutes)kf_fatigue_add($w,$p,max(1,(int)round(20*$minutes/90)));}}
}
function kf_fatigue_public(array $w,array $ps): array {foreach($ps as &$p){$p['fatigue']=kf_fatigue($w,$p['id']);$p['ban']=$w['cardBans'][$p['id']]??null;$p['carry']=$w['cardCarry'][$p['id']]??0;}unset($p);return $ps;}
/* Project the published competition sequence without simulating future winners. */
function kf_cup_calendar(array $w): array {
 $c=kf_calendar_state($w);$out=[];$round=$w['round'];$group=kf_kh_group_mode($w);$labels=$group?array_merge(array_map(fn($n)=>'Групповой этап · тур '.$n,range(1,kf_kh_group_rounds($w))),array_slice(KF_CUP_LABELS,3)):KF_CUP_LABELS;
 $after=$group?kf_kh_after($w):KF_CUP_AFTER;$done=$group?count($w['khGroupStages']??[])+count($w['cup']):count($w['cup']);$index=$done;
 $superStage=!empty(end($w['super'])['champion'])?2:count($w['super']);$legs=count($w['playoff']??[]);$plan=$c['plan'];$day=$plan['day']??($c['day']+4);
 $add=function($type,$label,$day,$status,$at=null)use(&$out,$c){$out[]=['type'=>$type,'label'=>$label,'day'=>$day,'at'=>$at??($day!==null&&$c['nextAt']?$c['nextAt']+$c['daySeconds']*($day-$c['day']-1):null),'status'=>$status];};
 foreach($w['results'] as $e)if(in_array($e['type'],['cup','super','playoff'],true)&&empty($e['extra']))$add($e['type'],$e['label'],null,'finished',$e['start']);
 $event=$w['event'];if($event&&!$event['complete']&&empty($event['extra'])&&empty($event['friendly'])){if(in_array($event['type'],['cup','super','playoff'],true))$add($event['type'],$event['label'],$c['day'],'playing',$event['start']);if($event['type']==='cup')$index++;if($event['type']==='league')$round++;if($event['type']==='super')$superStage=$event['label']==='Финал'?2:1;if($event['type']==='playoff')$legs++;}
 // Count remaining additional fixtures, including the current committed plan.
 $extra=0;foreach($w['extraTournaments']??[] as $t)if($t['status']==='active'){$n=count($t['seasonParticipants']??$t['participants']);$total=$t['format']==='league'?2*($n-1):(int)ceil(log(max(2,$n),2));$remaining=max(0,$total-count($t['stages']));if($t['format']==='league'&&!empty($t['promoteTo'])&&($t['playoffCount']??0)>0&&count($t['stages'])>=$total)$remaining+=max(0,2-count($t['playoffStages']??[]));$extra+=$remaining;}
 if($plan){$d=$plan['draw'];if(isset($d['extra']))$extra=max(0,$extra-1);elseif($d['type']==='cup'){$add('cup',$d['label'],$day,'scheduled');$index++;}elseif($d['type']==='super'){$add('super',$d['label'],$day,'scheduled');$superStage=$d['label']==='Финал'?2:1;}elseif($d['type']==='playoff'){$add('playoff',$d['label'],$day,'scheduled');$legs++;}else $round++;$day+=4;}
 $day+=4*$extra;
 for($i=0;$i<120;$i++){if(isset($labels[$index])&&$round>=$after[$index]){$add('cup',$labels[$index],$day,'planned');$index++;}elseif($round<kf_official_rounds($w))$round++;elseif($superStage<2){$add('super',$superStage?'Финал':'Полуфинал',$day,'planned');$superStage++;}elseif($legs<2){$add('playoff',$legs?'Ответные матчи':'Первые матчи',$day,'planned');$legs++;}else break;$day+=4;}
 return $out;
}
function kf_human_listing_price(array $w,array $l): int {$quote=kf_transfer_quote($l['player'],$w);return $l['mode']==='loan'?max(10,(int)ceil($quote*$l['term']*.024/5)*5):$quote;}
function kf_human_listing_public(array $w,string $buyer): array {
 $out=[];foreach($w['outgoingListings']??[] as $l){if($l['status']!=='open'||$l['seller']===$buyer||($w['clubs'][$l['seller']]['owner']??null)===null||$l['dueDay']<=kf_clock($w))continue;
 $p=$l['player'];$out[]=['id'=>$l['id'],'seller'=>$l['seller'],'player'=>$p+['fatigue'=>kf_fatigue($w,$p['id'])],'mode'=>$l['mode'],'term'=>$l['term'],'price'=>$l['fixedPrice']??kf_human_listing_price($w,$l),'dueDay'=>$l['dueDay'],'playingTime'=>kf_playing_time_terms($w,$buyer,$p,$l['seller'])];}return $out;
}
function kf_human_listing_buy(array &$w,string $buyer,array $v): void {
 $key=$v['id']??null;if(!is_string($key)||!isset($w['outgoingListings'][$key]))throw new DomainException('Объявление не найдено.');
 $l=$w['outgoingListings'][$key];$seller=$l['seller'];$price=$l['fixedPrice']??kf_human_listing_price($w,$l);if($l['status']!=='open'||$seller===$buyer||($w['clubs'][$seller]['owner']??null)===null||$l['dueDay']<=kf_clock($w)||($v['price']??null)!==$price)throw new DomainException('Объявление или цена изменились.');
 $player=kf_outgoing_player($w,$seller,$l['player']['id']);
 kf_playing_time_validate($w,$buyer,$player,$seller,$v);
 $trial=$w;$trial['outgoingListings'][$key]['status']='settling';kf_outgoing_complete($trial,$seller,$l['player']['id'],$buyer,$l['mode'],$l['term'],$price);
 kf_playing_time_stamp($trial,$buyer,$player['id'],$v['playingTime']??'none',$l['mode']==='loan'?kf_clock($trial)+$l['term']:null);
 $trial['outgoingListings'][$key]['status']='completed';$trial['outgoingListings'][$key]['winner']=['club'=>$buyer,'price'=>$price,'day'=>kf_clock($w)];$w=$trial;
 kf_calendar_mail($w,$seller,'human-sale-'.$key,'Трансфер завершён',$l['player']['name'].' · '.$w['clubs'][$buyer]['name'].' · '.$price.' KC');
 kf_calendar_mail($w,$buyer,'human-buy-'.$key,'Футболист в твоём клубе',$l['player']['name'].' · '.$price.' KC');
}

function kf_calendar_seconds(array $w): int {return max(30,min(3600,(int)($w['calendar']['daySeconds']??KF_GAME_DAY_SECONDS)));}
// The original calendar reached its second year in 2026. Keep the dates of the existing career.
const KF_LEGACY_DATE_ORIGIN='2025-01-01';
function kf_calendar_date(array $w,int $day): string {
 $origin=$w['calendar']['dateOrigin']??KF_LEGACY_DATE_ORIGIN;
 return (new DateTimeImmutable($origin,new DateTimeZone('UTC')))->modify(sprintf('%+d days',$day))->format('d.m.Y');
}
function kf_calendar_begin_date(array &$c,int $now): void {
 $date=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Moscow'));
 $c['dateOrigin']=$date->format('Y-m-d');
 $time=(int)$date->format('G')*3600+(int)$date->format('i')*60+(int)$date->format('s');
 kf_calendar_time_segment($c,$time);
 $c['remaining']=$c['segmentSeconds'];
}
function kf_calendar_time_segment(array &$c,int $time): void {
 $c['segmentStart']=$time;
 $c['segmentSeconds']=max(1,(int)ceil($c['daySeconds']*(86400-$time)/86400));
}
function kf_calendar_time(array $c,int $now): int {
 $span=$c['segmentSeconds']??$c['daySeconds'];
 $start=$c['segmentStart']??0;
 $remaining=$c['nextAt']!==null?$c['nextAt']-$now:($c['remaining']??$span);
 $elapsed=$span-max(0,min($span,$remaining));
 return min(86399,$start+intdiv((86400-$start)*$elapsed,$span));
}
function kf_calendar_state(array $w): array {return ($w['calendar']??[])+['status'=>'stopped','day'=>($w['season']-1)*30+$w['round'],'startAt'=>null,'nextAt'=>null,'plan'=>null,'lastTick'=>null,'daySeconds'=>KF_GAME_DAY_SECONDS];}
function kf_calendar_plan(array &$w): void {
 $c=&$w['calendar'];if($c['plan'])return;
 $last=$w['event'];$anchor=!empty($last['scheduled'])&&empty($last['friendly'])?$last['day']??$c['day']:$c['day'];
 $draw=kf_next($w);if(!$draw){kf_new_season($w);$draw=kf_next($w);}
 $day=max($anchor+4,$c['day']+3);
 $c['plan']=['draw'=>$draw,'day'=>$day,'id'=>'s'.$w['season'].'-calendar-'.$c['day']];
}
function kf_calendar_overdue(array $w,int $now): bool {
 $c=$w['calendar']??[];
 return ($c['status']??null)==='running'&&isset($c['nextAt'])&&$c['nextAt']<=min($now,$c['pauseAt']??$now);
}
function kf_world_next_sync(array $w,int $now): int {
 $active=(!empty($w['academyEvent'])&&!$w['academyEvent']['complete'])||(!empty($w['event'])&&!$w['event']['complete'])||(!empty($w['youthEvent'])&&!$w['youthEvent']['complete']);
 $next=$now+($active?2:24);
 if(($w['calendar']['status']??null)==='running'&&isset($w['calendar']['nextAt']))$next=min($next,$w['calendar']['nextAt']);
 return max($now,$next);
}
function kf_calendar_public(array $w): array {
 $c=kf_calendar_state($w);$p=$c['plan'];$time=kf_calendar_time($c,time());
 return ['status'=>$c['status'],'day'=>$c['day'],'startAt'=>$c['startAt'],'nextAt'=>$c['nextAt'],'lastTick'=>$c['lastTick'],
  'daySeconds'=>kf_calendar_seconds($w),'remaining'=>$c['remaining']??null,
  'dateOrigin'=>$c['dateOrigin']??KF_LEGACY_DATE_ORIGIN,'date'=>kf_calendar_date($w,$c['day']),
  'segmentStart'=>$c['segmentStart']??0,'segmentSeconds'=>$c['segmentSeconds']??kf_calendar_seconds($w),
  'gameTime'=>sprintf('%02d:%02d',intdiv($time,3600),intdiv($time%3600,60)),'matchDay'=>$p['day']??null,
  'matchAt'=>$p&&$c['nextAt']?$c['nextAt']+$c['daySeconds']*($p['day']-$c['day']-1):null,
  'label'=>kf_extra_label($w,$p['draw']??[]),'pausePending'=>isset($c['pauseAt']),
  'pauseId'=>$c['status']==='paused'?($c['pauseId']??'legacy:'.$c['day'].':'.($c['startAt']??0)):null];
}
function kf_calendar_finish_pause(array &$w): bool {
 $c=&$w['calendar'];
 if(!isset($c['pauseAt'])||$c['nextAt']<=$c['pauseAt'])return false;
 $c['remaining']=max(1,min(kf_calendar_seconds($w),$c['nextAt']-$c['pauseAt']));
 $c['pauseSerial']=1+(int)($c['pauseSerial']??0);
 $c['pauseId']=$c['pauseAt'].'-'.$c['pauseSerial'];
 $c['status']='paused';$c['nextAt']=null;unset($c['pauseAt']);
 return true;
}
function kf_calendar_control(array &$w,array $v,int $now): void {
 $c=kf_calendar_state($w);$mode=$v['mode']??'';$seconds=kf_calendar_seconds($w);
 if($mode==='duration'){
  $nextSeconds=kf_int($v['seconds']??null,30,3600);
  if($nextSeconds===$seconds)return;
  if($c['status']==='running'){
   kf_calendar_tick($w,$now);$c=kf_calendar_state($w);
   if(isset($c['pauseAt'])||kf_calendar_overdue($w,$now))throw new DomainException('Дождитесь синхронизации календаря.');
  }
  $time=kf_calendar_time($c,$now);
  $c['daySeconds']=$nextSeconds;kf_calendar_time_segment($c,$time);
  if($c['status']==='running')$c['nextAt']=$now+$c['segmentSeconds'];
  else $c['remaining']=$c['segmentSeconds'];
  $w['calendar']=$c;return;
 }
 if($mode==='start'&&$c['status']!=='running'){
  $c['status']='running';$c['startAt']=$c['startAt']??$now;
  $c['nextAt']=$now+max(1,min($seconds,$c['remaining']??$seconds));
  unset($c['remaining'],$c['pauseAt'],$c['pauseId']);$w['calendar']=$c;
  if(empty($w['event'])||$w['event']['complete'])kf_calendar_plan($w);
 }elseif($mode==='pause'&&$c['status']==='running'){
  $w['calendar']=$c;
  $w['calendar']['pauseAt']??=$now;
  kf_calendar_tick($w,$now);
 }else throw new DomainException('Недоступное действие календаря.');
}
function kf_calendar_mail(array &$w,string $club,string $key,string $title,string $body): void {$uid=$w['clubs'][$club]['owner']??null;if($uid===null)return;
 $part=static function(string $uid)use(&$w,$key,$title,$body): void {
  $prior=$w['managers'][$uid]['contract']['initialEvent']??null;
  if($prior!==null&&str_starts_with($key,$prior.'-'))return;
  kf_manager_mail($w,$uid,$key,$title,$body);
 };
 kf_manager_ensure($w,$uid);$part($uid);
 if(str_contains($key,'-result-')||str_contains($key,'-kickoff-')||str_contains($key,'-soon-')||str_contains($key,'-free-'))foreach($w['employees'][$club]??[] as $job)$part($job['uid']);
}
function kf_free_sessions(array $w,string $club,string $team): int {
 $credit=$w['freeTeamTraining'][$club][$team]??[];
 return max(0,(int)($credit['count']??(isset($credit['day'])&&empty($credit['used'])?1:0)));
}
function kf_use_youth_reserve(array &$w): void {
 $day=kf_clock($w);
 foreach($w['clubs'] as $id=>$club){
  $coach=$club['coaches']['youth']??[];
  if(empty($coach['enabled'])||empty($club['owner'])||($coach['reserveDay']??null)===$day||!kf_free_sessions($w,$id,'youth')||kf_club_live($w,$id))continue;
  $level=kf_coach_catalog('youth')[$coach['tier']]['level']??0;if(!$level)continue;
  $ps=array_filter(kf_youth_roster($w,$id),fn($p)=>!kf_injured($w,$id,$p['id']));
  if(count($ps)<11||array_sum(array_map(fn($p)=>kf_fatigue($w,$p['id']),$ps))>20*count($ps))continue;
  $boost=kf_staff_dev_bonuses($w,$id,'coach-youth');
  kf_training($w,$id,['youth'=>true,'scope'=>'team','skill'=>'session','payment'=>'free'],$level,$boost);
  $w['clubs'][$id]['coaches']['youth']['reserveDay']=$day;
  kf_staff_dev_work($w,$id,'coach-youth','reserve-session:'.$day,6);
  $w['clubs'][$id]['coaches']['youth']['report']=['team'=>'youth','day'=>$day,'training'=>true];
 }
}
function kf_calendar_training(array &$w,string $club,bool $youth,string $key): void {
 if(!empty($w['clubs'][$club]['bankrupt']))return;
 $team=$youth?'youth':'main';$old=$w['freeTeamTraining'][$club][$team]??[];
 if(($old['key']??null)===$key&&($old['season']??$w['season'])===$w['season'])return;
 $count=kf_free_sessions($w,$club,$team)+1;
 $w['freeTeamTraining'][$club][$team]=['day'=>kf_clock($w),'season'=>$w['season'],'key'=>$key,'used'=>false,'count'=>$count];
 kf_calendar_mail($w,$club,$key.'-free-'.$club,'Бесплатная командная тренировка',($youth?'U19':'Основа').' · +1 занятие за день до матча. Неиспользованные занятия сохраняются.');
}
function kf_calendar_friendly_slots(array $w,string $from,string $to): array {
 $c=kf_calendar_state($w);if($c['status']!=='running'||!$c['plan']||!isset($w['clubs'][$to])||$to===$from)return [];
 $out=[];for($day=$c['day']+1;$day<=$c['day']+14;$day++){ $offset=(($c['plan']['day']-$day)%4+4)%4;if($offset<2)continue;$busy=false;foreach($w['friendlies']??[] as $f)if(in_array($f['status'],['pending','scheduled'],true)&&$f['day']===$day&&array_intersect([$from,$to],[$f['from'],$f['to']])){$busy=true;break;}if(!$busy)$out[]=['day'=>$day,'at'=>$c['nextAt']+($day-$c['day']-1)*kf_calendar_seconds($w)];}return $out;
}
function kf_friendly_request(array &$w,string $club,array $v): void {
 $to=$v['club']??null;$day=$v['day']??null;if(!is_string($to)||!is_int($day)||!in_array($day,array_column(kf_calendar_friendly_slots($w,$club,$to),'day'),true))throw new DomainException('Выбери свободный день и время.');
 $id=bin2hex(random_bytes(12));$w['friendlies'][$id]=['id'=>$id,'from'=>$club,'to'=>$to,'day'=>$day,'status'=>$w['clubs'][$to]['owner']===null?'scheduled':'pending','result'=>null];kf_calendar_mail($w,$to,'friendly-'.$id,'Приглашение на товарищеский матч',$w['clubs'][$club]['name'].' · '.kf_calendar_date($w,$day));
}
function kf_friendly_reply(array &$w,string $club,array $v): void {
 $id=$v['id']??null;if(!is_string($id)||($w['friendlies'][$id]['to']??null)!==$club||$w['friendlies'][$id]['status']!=='pending'||$w['friendlies'][$id]['day']<=kf_clock($w)||!is_bool($v['accept']??null))throw new DomainException('Приглашение устарело.');
 $f=&$w['friendlies'][$id];$f['status']=$v['accept']?'scheduled':'declined';kf_club_read_mail($w,$club,fn($m)=>$m['id']==='friendly-'.$id);kf_calendar_mail($w,$f['from'],'friendly-reply-'.$id,'Ответ на товарищеский матч',$w['clubs'][$club]['name'].' · '.($v['accept']?'Согласен':'Отказался'));
}

function kf_friendly_tick(array &$w,int $at,int $now): void {
 $pairs=[];$ids=[];$day=kf_clock($w);
 foreach($w['friendlies']??[] as $id=>$f){
  if($f['day']>$day||!in_array($f['status'],['pending','scheduled'],true))continue;
  if($f['status']==='pending'){$w['friendlies'][$id]['status']='expired';kf_calendar_mail($w,$f['from'],'friendly-expired-'.$id,'Приглашение истекло','Соперник не подтвердил товарищеский матч.');continue;}
  $pairs[]=[$f['from'],$f['to']];$ids[]=$id;$w['friendlies'][$id]['status']='playing';
 }
 if(!$pairs)return;
 kf_start($w,['type'=>'league','friendly'=>true,'label'=>'Товарищеские матчи','pairs'=>$pairs,'byes'=>[]],$at);
 $w['event']['friendly']=true;$w['event']['friendlyIds']=$ids;$w['event']['scheduled']=true;$w['event']['deadline']=$at+120;
 kf_scheduled_ready($w,$at);kf_finish($w);kf_shared_tick($w,$now);
}
function kf_friendly_finish(array &$w,array $e): void {
 foreach($e['matches'] as $i=>$m){$id=$e['friendlyIds'][$i];$f=$w['friendlies'][$id];unset($m['styles'],$m['humans']);$w['friendlies'][$id]['result']=$m;$w['friendlies'][$id]['status']='finished';
 foreach([$f['from'],$f['to']] as $club)kf_calendar_mail($w,$club,'friendly-result-'.$id,'Товарищеский матч завершён',$w['clubs'][$f['from']]['name'].' '.$m['hg'].':'.$m['ag'].' '.$w['clubs'][$f['to']]['name']);
 }
}
function kf_calendar_tick(array &$w,int $now): bool {
 if(($w['calendar']['status']??'')!=='running')return false;
 $seconds=kf_calendar_seconds($w);$changed=kf_academy_tick($w,$now);$deadline=hrtime(true)+2_000_000_000;
 if($w['calendar']['nextAt']>$now+$seconds){$w['calendar']['nextAt']=$now+$seconds;$changed=true;}
 $hasMain=static fn(array $world): bool=>!empty($world['event'])&&!$world['event']['complete'];
 if($hasMain($w)||(!empty($w['youthEvent'])&&!$w['youthEvent']['complete']))$changed=kf_shared_tick($w,$now)||$changed;
 if(kf_calendar_finish_pause($w))return true;
 if(!$w['calendar']['plan']&&!$hasMain($w)){kf_calendar_plan($w);$changed=true;}
 // Each wall-clock boundary advances the day, even while a user is playing a match.
 for($i=0;$i<24&&kf_calendar_overdue($w,$now)&&($i===0||hrtime(true)<$deadline);$i++){
  $at=$w['calendar']['nextAt'];$w['calendar']['day']++;$w['calendar']['nextAt']=$at+$seconds;
  unset($w['calendar']['segmentStart'],$w['calendar']['segmentSeconds']);
  $day=kf_clock($w);$changed=true;$p=$w['calendar']['plan'];
  kf_academy_day($w);kf_hotel_day($w);kf_fatigue_recover($w);
  if(!$p||$day<$p['day']-2)kf_use_youth_reserve($w);
  kf_return_loans($w);kf_outgoing_tick($w);kf_scout_tick($w,$at);kf_staff_request_tick($w);kf_auto_day($w);
  foreach($w['friendlies']??[] as $fid=>$f)if($f['status']==='scheduled'&&$f['day']===$day+1)foreach([$f['from'],$f['to']] as $club)kf_calendar_mail($w,$club,'friendly-soon-'.$fid,'Скоро товарищеский матч','Соперник: '.$w['clubs'][$f['from']===$club?$f['to']:$f['from']]['name']);
  if(!$p)continue;
  $draw=$p['draw'];$league=$draw['type']==='league'&&!isset($draw['extra']);
  if(!empty($w['academies'])&&$day===$p['day']-2)kf_academy_event($w,$p,$at,$now);
  if($day===$p['day']-2&&$league)foreach($draw['pairs'] as $pair)foreach($pair as $club){
   kf_calendar_training($w,$club,true,$p['id'].'-youth');kf_staff_prepare($w,$club,true,null,$p['id'].'-youth-prep');
   kf_calendar_mail($w,$club,$p['id'].'-youth-soon-'.$club,'Матч U19 в следующий игровой день','Подготовь молодёжный состав.');
  }
  if($day===$p['day']-1){
   if($league){
    foreach($draw['pairs'] as $pair)foreach($pair as $club)kf_staff_prepare($w,$club,true,null,$p['id'].'-youth');
    kf_youth_event($w,$at,$now<$at+min(120,$seconds));
   }
   foreach($draw['pairs'] as [$a,$b])foreach([$a,$b] as $club){
    kf_calendar_training($w,$club,false,$p['id']);kf_staff_prepare($w,$club,false,$club===$a?$b:$a,$p['id'].'-prep');
    kf_calendar_mail($w,$club,$p['id'].'-soon-'.$club,'Матч в следующий игровой день',$draw['label'].' · подготовь состав.');
   }
  }
  if($day<$p['day']-1&&!$hasMain($w))kf_friendly_tick($w,$at,$now);
  if($day<$p['day'])continue;
  if($hasMain($w)){
   $w['calendar']['plan']['day']=$day+1;
   continue;
  }
  foreach($draw['pairs'] as [$a,$b]){kf_staff_prepare($w,$a,false,$b,$p['id']);kf_staff_prepare($w,$b,false,$a,$p['id']);}
  $w['event']=null;kf_start($w,$draw,$at);$w['event']['deadline']=$at+120;$w['event']['scheduled']=true;
  kf_scheduled_ready($w,$at);$w['calendar']['plan']=null;kf_finish($w);kf_shared_tick($w,$now);
  if(!$hasMain($w))kf_calendar_plan($w);
 }
 $changed=kf_calendar_finish_pause($w)||$changed;
 if($changed){
  $w['calendar']['lastTick']=$now;
  if(count($w['friendlies']??[])>500)foreach($w['friendlies'] as $id=>$f){
   if(count($w['friendlies'])<=500)break;
   if(in_array($f['status'],['finished','expired','declined'],true))unset($w['friendlies'][$id]);
  }
 }
 return $changed;
}

function kf_medical_full(array $staff): bool {return count(array_intersect(array_keys(KF_MEDICS),$staff))===count(KF_MEDICS);}
function kf_injured(array $w,string $id,string $player): bool {return ($w['injuries'][$id][$player]['until']??0)>kf_clock($w)&&!kf_medical_full($w['medicalStaff'][$id]??[]);}
function kf_freeze_club_rosters(array &$w,string $id): void {
 if(!isset($w['rosterOverrides'][$id])||!empty($w['extraPlayers'][$id]))kf_save_roster($w,$id,kf_roster($w,$id));
 if(!isset($w['youthOverrides'][$id]))kf_save_roster($w,$id,kf_youth_roster($w,$id),true);
}
function kf_save_roster(array &$w,string $id,array $ps,bool $youth=false): void {$ps=array_map('kf_player_nationality',$ps);if($youth)$w['youthOverrides'][$id]=array_values($ps);else{$w['rosterOverrides'][$id]=array_values($ps);$w['extraPlayers'][$id]=[];if(count($ps)>KF_MAIN_SQUAD_SIZE||isset($w['reserveSelection'][$id]))$w['reserveSelection'][$id]=array_column(kf_reserve_players($w,$id),'id');}}
function kf_spend(array &$w,string $id,int $amount,string $title): void {$balance=kf_balance($w,$id);if($balance<$amount)throw new DomainException('Недостаточно KC.');$w['wallets'][$id]=$balance-$amount;kf_audit($w,'career-spend',$id,$title,-$amount);}
function kf_roster_rating(array $p): int {$keys=['ВРТ'=>['keeping','defense'],'ЗАЩ'=>['defense','pace','stamina'],'ПЗ'=>['passing','dribbling','stamina'],'НАП'=>['attack','pace','dribbling']][$p['position']];return (int)round(array_sum(array_map(fn($k)=>$p['skills'][$k],$keys))/count($keys));}

function kf_training_catalog(array $w): array {
 $base=['attack'=>100,'defense'=>90,'passing'=>80,'dribbling'=>90,'pace'=>90,'stamina'=>80,'keeping'=>100];$e=kf_economy($w);$out=[];
 foreach($base as $skill=>$price){$key='player-'.$skill;$out[$key]=['id'=>$key,'scope'=>'player','skill'=>$skill,'price'=>max(1,(int)round($price*$e['trainPlayer']/60))];}
 $out['team-session']=['id'=>'team-session','scope'=>'team','skill'=>'session','price'=>max(1,(int)round(180*$e['trainTeam']/240))];foreach($out as $id=>&$course)if(isset($w['economy']['trainingPrices'][$id]))$course['price']=$w['economy']['trainingPrices'][$id];unset($course);return $out;
}
function kf_training_inventory(array $w,string $id): array {
 $inv=$w['inventory'][$id]['training']??[];$team=(int)($inv['team-session']??0);
 foreach(KF_TRAIN_SKILLS as $skill){$team+=(int)($inv['team-'.$skill]??0);unset($inv['team-'.$skill]);}$inv['team-session']=$team;return $inv;
}
function kf_chemistry_pair(string $a,string $b): string {return strcmp($a,$b)<0?$a.'|'.$b:$b.'|'.$a;}
function kf_chemistry(array $links,array $ids): int {
 $ids=array_values(array_unique(array_filter($ids)));$sum=0;$n=0;
 for($i=0;$i<count($ids);$i++)for($j=$i+1;$j<count($ids);$j++){$sum+=$links[kf_chemistry_pair($ids[$i],$ids[$j])]??40;$n++;}
 return $n?(int)round($sum/$n):40;
}
function kf_team_training_day(array $w,string $id,string $team): ?int {
 $report=$w['trainingReports'][$id][$team]??[];
 return $w['teamTrainingDays'][$id][$team]??(($report['course']??null)==='team-session'?($report['clock']??null):null);
}
function kf_assert_fixture_training(array $w,string $id,string $uid,bool $youth,mixed $fixtureDay): void {
 $calendar=kf_calendar_state($w);$day=$calendar['day'];$expectedDay=null;
 $event=$w[$youth?'youthEvent':'event']??null;
 if($event&&!$event['complete'])foreach($event['matches'] as $m)if($m['hg']===null&&in_array($id,[$m['home'],$m['away']],true)){
  $expectedDay=$event['day']??$day;break;
 }
 $expectedDay??=kf_dashboard_next($w,$uid)[$youth?'youthNext':'next']['day']??null;
 if(!is_int($fixtureDay)||$expectedDay!==$fixtureDay||$day<$fixtureDay-1||$day>$fixtureDay||$calendar['status']!=='running'||isset($calendar['pauseAt']))
  throw new DomainException('Предматчевая тренировка для этой даты недоступна.');
 if((kf_team_training_day($w,$id,$youth?'youth':'main')??-1)>=$fixtureDay-1)
  throw new DomainException('Предматчевая тренировка уже проведена.');
}
function kf_training_public(array $w,string $id): array {return ['catalog'=>kf_training_catalog($w),'inventory'=>kf_training_inventory($w,$id),'blocked'=>kf_club_live($w,$id),'blockedByTeam'=>['main'=>kf_club_live($w,$id,false),'youth'=>kf_club_live($w,$id,true)],'teamDays'=>['main'=>kf_team_training_day($w,$id,'main'),'youth'=>kf_team_training_day($w,$id,'youth')],'chemistry'=>$w['teamChemistry'][$id]??[],'free'=>$w['freeTeamTraining'][$id]??[],'saved'=>['main'=>kf_free_sessions($w,$id,'main'),'youth'=>kf_free_sessions($w,$id,'youth')],'last'=>$w['trainingReports'][$id]??[]];}
function kf_training(array &$w,string $id,array $v,int $coachLevel=0,array $staffBonuses=[]): void {
 $youth=($v['youth']??false)===true;$skill=$v['skill']??'';$player=$v['player']??null;
 if($player!==null&&!is_string($player))throw new DomainException('Некорректный футболист.');
 $scope=$v['scope']??($player===null?'team':'player');$mode=$v['mode']??'train';$course=$scope.'-'.$skill;$catalog=kf_training_catalog($w);
 if(!isset($catalog[$course])||!in_array($mode,['train','buy'],true))throw new DomainException('Неизвестный вид занятия.');
 $price=$catalog[$course]['price'];$inv=kf_training_inventory($w,$id);$stock=(int)($inv[$course]??0);$teamKey=$youth?'youth':'main';$free=$scope==='team'&&($v['payment']??'')==='free'&&kf_free_sessions($w,$id,$teamKey)>0;
 if($mode==='buy'){$quantity=kf_int($v['quantity']??1,1,100);if($stock+$quantity>100)throw new DomainException('Лимит 100 занятий одного вида.');if(($v['expectedPrice']??null)!==$price)throw new DomainException('Цена изменилась. Обнови окно.');kf_spend($w,$id,$price*$quantity,'Покупка тренировки · '.$course.' × '.$quantity);$inv[$course]=$stock+$quantity;$w['inventory'][$id]['training']=$inv;return;}
 if(kf_club_live($w,$id,$youth))throw new DomainException('Сначала заверши текущий матч.');
 if($scope==='team'&&($v['payment']??null)==='free'&&!$free)throw new DomainException('Бесплатные занятия для этой команды закончились.');
 if(($player===null)!==($scope==='team')||(!$free&&(($v['payment']??null)!=='inventory'||$stock<1)))throw new DomainException('Сначала купи занятие в магазине.');
 $ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);$key=$youth?'youth':'main';$stamp=kf_clock($w);
 $growth=kf_staff_growth($w,$id);$report=['growth'=>$growth,'course'=>$course,'clock'=>$stamp,'recovered'=>[],'injured'=>null,'improved'=>null];
 if($scope==='player'){
  $found=false;foreach($ps as &$q){if($q['id']!==$player||kf_injured($w,$id,$q['id'])||$q['skills'][$skill]>=min(99,$q['potential']))continue;$gain=min(99,$q['potential'],$q['skills'][$skill]+$growth+min(1,max(0,(int)($staffBonuses['playerGain']??0))))-$q['skills'][$skill];$q['skills'][$skill]+=$gain;$q['rating']=kf_roster_rating($q);kf_fatigue_add($w,$q,8);$found=true;$report['improved']=['name'=>$q['name'],'skill'=>$skill,'gain'=>$gain];break;}unset($q);
  if(!$found)throw new DomainException('Нет доступного футболиста для тренировки.');
 }else{
  $healthy=array_values(array_filter($ps,fn($p)=>!kf_injured($w,$id,$p['id'])));if(!$healthy)throw new DomainException('Нет доступных игроков для занятия.');
  $load=[10,10,9,8,7][$coachLevel]-min(2,max(0,(int)($staffBonuses['fatigue']??0)));$chemistry=$growth*[4,4,5,6,7][$coachLevel]+min(2,max(0,(int)($staffBonuses['chemistry']??0)));
  foreach($healthy as $p)kf_fatigue_add($w,$p,$load);$ids=array_column($healthy,'id');$all=array_column($ps,'id');$links=$w['teamChemistry'][$id][$key]??[];
  $pairs=[];
  for($i=0;$i<count($all);$i++)for($j=$i+1;$j<count($all);$j++)$pairs[kf_chemistry_pair($all[$i],$all[$j])]=true;
  $links=array_intersect_key($links,$pairs);
  for($i=0;$i<count($ids);$i++)for($j=$i+1;$j<count($ids);$j++){$pair=kf_chemistry_pair($ids[$i],$ids[$j]);$links[$pair]=min(100,($links[$pair]??40)+$chemistry);}
  $w['teamChemistry'][$id][$key]=$links;
  foreach($ps as $p){$pid=$p['id'];if(!kf_injured($w,$id,$pid))continue;$inj=$w['injuries'][$id][$pid];if($inj['severity']!=='light')continue;$w['injuries'][$id][$pid]['until']=max($stamp+1,$inj['until']-1);$report['recovered'][]=$p['name'];}
  if(random_int(1,100)<=35+$coachLevel*8+min(15,max(0,(int)($staffBonuses['gainChance']??0)))){$eligible=[];foreach($ps as $i=>$p)if(in_array($p['id'],$ids,true))foreach(KF_TRAIN_SKILLS as $k)if($p['skills'][$k]<min(99,$p['potential']))$eligible[]=[$i,$k];if($eligible){[$i,$k]=$eligible[random_int(0,count($eligible)-1)];$gain=min(99,$ps[$i]['potential'],$ps[$i]['skills'][$k]+$growth)-$ps[$i]['skills'][$k];$ps[$i]['skills'][$k]+=$gain;$ps[$i]['rating']=kf_roster_rating($ps[$i]);$report['improved']=['name'=>$ps[$i]['name'],'skill'=>$k,'gain'=>$gain];}}
  $atRisk=array_values(array_filter($healthy,fn($p)=>kf_fatigue($w,$p['id'])>=60));
  if(random_int(1,100)<=max(2,5+($atRisk?4:0)-$coachLevel)){
   $pool=$atRisk?:$healthy;$p=$pool[random_int(0,count($pool)-1)];
   kf_record_injury($w,$id,$p,'light','training',bin2hex(random_bytes(10)));
   if(kf_injured($w,$id,$p['id'])){kf_invalidate_line($w,$id,$p['id'],$youth);$report['injured']=$p['name'];}
  }
  $report['chemistry']=kf_chemistry($links,$ids);
 }
 if($free){$left=kf_free_sessions($w,$id,$teamKey)-1;$w['freeTeamTraining'][$id][$teamKey]['count']=$left;$w['freeTeamTraining'][$id][$teamKey]['used']=$left===0;}else{$inv[$course]=$stock-1;$w['inventory'][$id]['training']=$inv;}kf_save_roster($w,$id,$ps,$youth);$w['trainingReports'][$id][$key]=$report;if($scope==='team')$w['teamTrainingDays'][$id][$key]=$stamp;kf_audit($w,'training',$id,($youth?'U19 · ':'Основной состав · ').$course);
}

function kf_medical_days(array $staff,string $seed): int {
 if(kf_medical_full($staff))return 0;
 [$min,$max]=kf_has_doctor($staff)?KF_DOCTOR_RECOVERY:[13,18];
 return $min+kf_rand($seed,$max-$min+1);
}
function kf_record_injury(array &$w,string $id,array $p,string $severity,string $source,string $key,?int $kickoffDoctorChance=null): void {
 $days=kf_medical_days($w['medicalStaff'][$id]??[],$key);
 $current=kf_staff_dev_bonuses($w,$id,'surgeon')['recoveryChance'];
 $chance=$kickoffDoctorChance===null?$current:min($current,$kickoffDoctorChance);
 if($days>1&&$chance>0&&kf_rand($key.'|doctor|'.$p['id'],100)<$chance)$days--;
 $stamp=kf_clock($w);if($days===0)unset($w['injuries'][$id][$p['id']]);
 if($days>0)$w['injuries'][$id][$p['id']]=['severity'=>$severity,'until'=>$stamp+$days,'treated'=>!empty($w['medicalStaff'][$id]),'source'=>$source,'key'=>$key];
 kf_staff_dev_work($w,$id,'surgeon','injury:'.$key.':'.$p['id'],8);
 $uid=$w['clubs'][$id]['owner']??null;if($uid!==null){kf_manager_ensure($w,$uid);kf_manager_mail($w,$uid,'injury-'.$key.'-'.$p['id'],$days===0?'Медцентр восстановил футболиста':($source==='training'?'Травма на тренировке':'Травма в матче'),$p['name'].' · '.($days===0?'Игрок сразу готов к игре.':(['light'=>'Лёгкая','medium'=>'Средняя','serious'=>'Тяжёлая'][$severity]??'Травма').' · восстановление '.$days.' игр. дн.'));}
}
function kf_medical_offer_price(array $w,string $id,array $v,bool $savedRequest=false): int {
 $staff=$v['staff']??null;
 if(($v['mode']??null)!=='hire')throw new DomainException('Врач лечит травмы автоматически.');
 if(!is_string($staff)||!isset(KF_MEDICS[$staff])||(!$savedRequest&&$staff!==KF_DOCTOR))throw new DomainException('Выберите врача в магазине персонала.');
 if(kf_has_doctor($w['medicalStaff'][$id]??[]))throw new DomainException('Врач уже работает в клубе. Повторный найм не требуется.');
 $price=kf_economy($w)[$staff];
 if(array_key_exists('expectedPrice',$v)&&$v['expectedPrice']!==$price)throw new DomainException('Стоимость найма врача изменилась.');
 return $price;
}
function kf_medical(array &$w,string $id,array $v,bool $gift=false,bool $savedRequest=false): void {
 // The legacy price may only come from a server-stored approval or contract, never a new order.
 $price=kf_medical_offer_price($w,$id,$v,$savedRequest);
 if(!$gift)kf_spend($w,$id,$price,'Медперсонал · Врач');
 $list=$w['medicalStaff'][$id]??[];$list[]=KF_DOCTOR;$w['medicalStaff'][$id]=$list;kf_staff_dev_reset($w,$id,'surgeon');
 foreach($w['injuries'][$id]??[] as $pid=>$inj)if(kf_injured($w,$id,$pid)){$days=kf_medical_days($list,($inj['key']??$pid).'|hire|'.KF_DOCTOR);$w['injuries'][$id][$pid]['until']=min($inj['until'],kf_clock($w)+$days);$w['injuries'][$id][$pid]['treated']=true;}
}
const KF_FORMATIONS=['4-4-2'=>[4,4,2],'4-3-3'=>[4,3,3],'4-5-1'=>[4,5,1],'3-5-2'=>[3,5,2],'3-4-3'=>[3,4,3],'5-3-2'=>[5,3,2],'5-4-1'=>[5,4,1],'4-2-3-1'=>[4,5,1]];
function kf_formation_roles(string $formation): array {$n=KF_FORMATIONS[$formation]??null;if(!$n)throw new DomainException('Неизвестная расстановка.');return array_merge(['ВРТ'],array_fill(0,$n[0],'ЗАЩ'),array_fill(0,$n[1],'ПЗ'),array_fill(0,$n[2],'НАП'));}
function kf_tactic_factors(array $cfg): array {
 $press=['low'=>[.96,.96],'normal'=>[1.,1.],'high'=>[1.08,1.06]][$cfg['press']??'normal']??[1.,1.];
 $tempo=['slow'=>[.94,1.05],'normal'=>[1.,1.],'fast'=>[1.10,.94]][$cfg['tempo']??'normal']??[1.,1.];
 $formation=$cfg['formation']??null;$n=is_string($formation)?(KF_FORMATIONS[$formation]??null):null;
 return ['attack'=>$press[0]*$tempo[0]*($n?1+($n[2]-2)*.06:1.),'defense'=>$press[1]*$tempo[1]*($n?1+($n[0]-4)*.05:1.)];
}
function kf_set_tactics(array &$w,string $id,array $v): void {$youth=($v['youth']??false)===true;$ps=$youth?kf_youth_roster($w,$id):kf_active_roster($w,$id);$line=$v['lineup']??[];$style=$v['style']??'';if(!is_array($line)||count($line)!==11||count(array_unique($line))!==11||array_diff($line,array_column($ps,'id'))||!in_array($style,['balanced','attack','defense'],true))throw new DomainException('Выбери 11 разных футболистов и тактику.');$selected=array_filter($ps,fn($p)=>in_array($p['id'],$line,true));if(!isset($v['formation'])&&count(array_filter($selected,fn($p)=>$p['position']==='ВРТ'))!==1)throw new DomainException('Нужен один вратарь.');$key=$youth?'youthTactics':'tactics';$old=$w[$key][$id]??[];$formation=$v['formation']??null;$press=$v['press']??$old['press']??'normal';$tempo=$v['tempo']??$old['tempo']??'normal';if(!in_array($press,['low','normal','high'],true)||!in_array($tempo,['slow','normal','fast'],true))throw new DomainException('Проверь прессинг и темп.');foreach($line as $pid)if(kf_suspended($w,$pid))throw new DomainException('Дисквалификация на один матч. Выбери другого футболиста.');foreach($line as $pid)if(kf_injured($w,$id,$pid))throw new DomainException('Травмированный игрок недоступен.');if($formation!==null){if(!is_string($formation)||!isset(KF_FORMATIONS[$formation]))throw new DomainException('Неизвестная расстановка.');/* Explicit slot order allows out-of-position players; match strength uses the slot rating. */}$w[$key][$id]=['lineup'=>array_values($line),'style'=>$style,'press'=>$press,'tempo'=>$tempo];if($formation!==null)$w[$key][$id]['formation']=$formation;}
function kf_youth_controller(array $w,string $id): ?string {
 $club=$w['clubs'][$id];
 if($club['owner']!==null&&empty($club['bankrupt'])&&kf_profession($w,$id)==='coach')return (string)$club['owner'];
 if(!empty($w['employees'][$id]['coach']['uid'])&&!empty($club['owner'])&&empty($club['bankrupt'])&&!kf_tactics_locked($w,$id,true))return (string)$w['employees'][$id]['coach']['uid'];
 if($club['owner']===null||!empty($club['bankrupt'])||!empty($club['coaches']['youth']['enabled']))return null;
 if(isset($w['employees'][$id]['coach']))return (string)$w['employees'][$id]['coach']['uid'];
 if(!empty($club['coaches']['main']['enabled'])&&kf_profession($w,$id)!=='coach')return null;
 return (string)$club['owner'];
}
function kf_assert_youth_controller(array $w,string $id,string $uid): void {
 if(kf_youth_controller($w,$id)!==$uid)throw new DomainException('Молодёжным составом управляет назначенный тренер.');
}
function kf_youth_event(array &$w,int $at,bool $manual): void {
 $round=$w['round'];
 if(isset($w['youthRounds'][$round])||(!empty($w['youthEvent'])&&!$w['youthEvent']['complete']))return;
 $id='u19-s'.$w['season'].'-r'.$round;
 $event=['id'=>$id,'type'=>'league','youth'=>true,'round'=>$round,'label'=>'U19 · Тур '.($round+1),
  'start'=>$at,'day'=>kf_clock($w),'deadline'=>$at+min(120,kf_calendar_seconds($w)),'scheduled'=>true,'byes'=>[],'matches'=>[],'complete'=>false];
 for($l=1;$l<=kf_max_division($w);$l++){
  $ids=array_keys(array_filter($w['clubs'],fn($c)=>empty($c['customLeagueOnly'])&&$c['level']===$l));
  foreach(kf_official_schedule($w,$l)[$round]??[] as [$a,$b]){
   $humans=$manual?array_values(array_filter([$a,$b],fn($club)=>kf_youth_controller($w,$club)!==null)):[];
   $match=['home'=>$a,'away'=>$b,'styles'=>[],'humans'=>$humans,'hg'=>null,'ag'=>null];
   if(!$humans)$match=kf_play_fixture($w,$event,$match);
   else{
    $match['readyDeadline']=$event['deadline'];$match['mode']='normal';
    foreach($humans as $club)kf_calendar_mail($w,$club,$id.'-kickoff-'.$club,'Молодёжный матч готов','Открой состав U19. Можно сыграть матч вручную или рассчитать встречу с ИИ.');
   }
   $event['matches'][]=$match;
  }
 }
 $w['youthEvent']=$event;
 kf_finish_youth_event($w);
}
function kf_finish_youth_event(array &$w): void {
 $event=$w['youthEvent'];
 if($event['complete'])return;
 foreach($event['matches'] as $m)if($m['hg']===null)return;
 $event['complete']=true;$round=$event['round'];$results=[];
 foreach($event['matches'] as &$m){
  if(!empty($w['sharedCareerVersion']))kf_award_match_player($w,$m,$event['id'],true);
  kf_fatigue_match($w,$m,true);
  if(!empty($w['sharedCareerVersion'])){
   kf_match_injuries($w,$m,$event['id'],true);
   kf_apply_match_discipline($w,$m,$event['id'],true);
  }
  kf_archive_ai_cards($w,$m,'youth','u19-'.$round);
  $summary=$m;
  unset($summary['styles'],$summary['report']['lineups'],$summary['report']['initial'],$summary['report']['substitutions'],$summary['report']['formations'],$summary['report']['strength'],$summary['report']['players']);
  $results[]=$summary;
  if(!$m['humans'])$m=$summary+['styles'=>[]];
  foreach([$m['home'],$m['away']] as $club)kf_calendar_mail($w,$club,$event['id'].'-result-'.$club,'Матч U19 завершён',$w['clubs'][$m['home']]['name'].' '.$m['hg'].':'.$m['ag'].' '.$w['clubs'][$m['away']]['name']);
 }
 unset($m);
 $w['youthEvent']=$event;$w['youthRounds'][$round]=$results;
 if(!empty($w['sharedCareerVersion']))kf_stadium_settle($w,$event,true);
}
function kf_youth_round(array &$w): void {kf_youth_event($w,0,false);}
function kf_youth_tables(array $w): array {$copy=$w;$copy['event']=null;$copy['results']=array_map(fn($r)=>['type'=>'league','matches'=>$r],$w['youthRounds']??[]);$out=[];for($l=1;$l<=kf_max_division($w);$l++)$out[$l]=kf_rows($copy,$l);return $out;}
function kf_loan_reserved(array $w,string $id,bool $youth=false): int {return count(array_filter($w['playerLoans']??[],fn($l)=>$l['from']===$id&&(!empty($l['youth']))===$youth));}
function kf_loan_involved(array $w,string $id): bool {foreach($w['playerLoans']??[] as $l)if($l['from']===$id||$l['to']===$id)return true;return false;}
function kf_loaned(array $w,string $pid): bool {return isset($w['playerLoans'][$pid]);}
function kf_invalidate_line(array &$w,string $id,string $pid,bool $youth=false): void {$key=$youth?'youthTactics':'tactics';if(in_array($pid,$w[$key][$id]['lineup']??[],true)&&!kf_tactics_locked($w,$id,$youth))$w[$key][$id]['lineup']=[];}
function kf_change_position(array &$w,string $id,array $v): void {
 $youth=($v['youth']??false)===true;$pid=$v['player']??null;$role=$v['position']??null;$detail=$v['positionDetail']??null;
 if(!is_string($pid)||!in_array($role,['ВРТ','ЗАЩ','ПЗ','НАП'],true)||($detail!==null&&(!is_string($detail)||!in_array($detail,kf_position_details()[$role]??[],true)))||kf_club_live($w,$id)||kf_loaned($w,$pid))throw new DomainException('Смена амплуа недоступна.');
 $ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);foreach($ps as &$player){if($player['id']!==$pid)continue;if($player['position']===$role&&($detail===null||kf_player_position_detail($player)===$detail))return;
 $minimum=['ВРТ'=>1,'ЗАЩ'=>3,'ПЗ'=>3,'НАП'=>1][$player['position']];if($player['position']!==$role&&count(array_filter($ps,fn($q)=>$q['position']===$player['position']))<=$minimum)throw new DomainException('В составе должно остаться достаточно игроков прежнего амплуа.');
 $oldGroup=$player['position'];$player['position']=$role;unset($player['positionDetail']);$player['positionDetail']=$detail??kf_player_position_detail($player);if($oldGroup!==$role)$player['rating']=kf_roster_rating($player);unset($player);kf_save_roster($w,$id,$ps,$youth);kf_invalidate_line($w,$id,$pid,$youth);kf_audit($w,'position',$id,$pid.' · '.$role);return;}unset($player);throw new DomainException('Игрок не найден в твоём составе.');
}
function kf_outgoing_youth(array $w,string $id,string $pid): bool {
 return !in_array($pid,array_column(kf_roster($w,$id),'id'),true)&&in_array($pid,array_column(kf_youth_roster($w,$id),'id'),true);
}
function kf_outgoing_player(array $w,string $id,string $pid): array {
 if(kf_outgoing_youth($w,$id,$pid))return array_column(kf_youth_roster($w,$id),null,'id')[$pid];
 return kf_market_player($w,$id,$pid);
}
function kf_outgoing_available(array $w,string $id,string $pid): array {
 if(!kf_outgoing_youth($w,$id,$pid))return kf_market_available($w,$id,$pid);
 $ps=kf_youth_roster($w,$id);$p=array_column($ps,null,'id')[$pid];
 if(kf_market_locked($w,$pid)||kf_loaned($w,$pid)||kf_injured($w,$id,$pid)||kf_club_live($w,$id))throw new DomainException('Игрок U19 недоступен для сделки.');
 if(!kf_can_sell($ps,$p))throw new DomainException('В U19 должны остаться 18 игроков и минимум по позициям.');
 return $p;
}
function kf_outgoing_offers(array $w,string $id,string $pid,string $mode,int $term,bool $all=false): array {
 if(!in_array($mode,['sale','loan'],true)||!in_array($term,[5,10,15],true)||kf_club_live($w,$id)||kf_loaned($w,$pid)||kf_market_locked($w,$pid))return [];
 $ps=kf_outgoing_youth($w,$id,$pid)?kf_youth_roster($w,$id):kf_roster($w,$id);$player=null;foreach($ps as $q)if($q['id']===$pid){$player=$q;break;}if(!$player||!kf_can_sell($ps,$player)||kf_injured($w,$id,$pid))return [];
 $quote=kf_transfer_quote($player,$w);$price=$mode==='loan'?max(10,(int)ceil($quote*$term*.024/5)*5):$quote;$out=[];
 foreach($w['clubs'] as $cid=>$c){if($cid===$id||!empty($c['retired'])||$c['owner']!==null||kf_club_live($w,$cid)||kf_balance($w,$cid)<$price)continue;$roster=kf_roster($w,$cid);if(count($roster)+kf_loan_reserved($w,$cid)>=30||in_array($pid,array_column($roster,'id'),true))continue;$interest=kf_player_interest($w,$cid,$player,$id);if($interest['status']==='refused')continue;$offerPrice=kf_interest_price($price,$interest);if(kf_balance($w,$cid)<$offerPrice)continue;$out[]=['club'=>$cid,'price'=>$offerPrice,'term'=>$term,'need'=>count(array_filter($roster,fn($q)=>$q['position']===$player['position']))];}
 usort($out,fn($a,$b)=>$a['need']<=>$b['need']?:strcmp($a['club'],$b['club']));return $all?$out:array_slice($out,0,3);
}
function kf_outgoing_accept(array &$w,string $id,array $v): void {
 $pid=$v['player']??null;$to=$v['club']??null;$mode=$v['mode']??'';$term=$v['term']??10;if(!is_string($pid)||!is_string($to)||!is_string($mode)||!is_int($term))throw new DomainException('Некорректное предложение.');
 $offer=null;foreach(kf_outgoing_offers($w,$id,$pid,$mode,$term) as $o)if($o['club']===$to){$offer=$o;break;}if(!$offer||($v['price']??null)!==$offer['price'])throw new DomainException('Предложение изменилось. Запроси заново.');
 kf_outgoing_complete($w,$id,$pid,$to,$mode,$term,$offer['price']);
}
function kf_outgoing_complete(array &$w,string $id,string $pid,string $to,string $mode,int $term,int $price): void {
 $offer=['price'=>$price];$youth=kf_outgoing_youth($w,$id,$pid);$from=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);$number=null;foreach($from as $q)if($q['id']===$pid){$number=$q['number'];break;}kf_transfer_move($w,$to,$id,$pid,$offer['price'],$youth);
 if($mode==='loan'){$w['transferHistory'][count($w['transferHistory'])-1]['type']='loan';$w['playerLoans'][$pid]=['youth'=>$youth,'player'=>$pid,'name'=>array_values(array_filter($from,fn($q)=>$q['id']===$pid))[0]['name'],'from'=>$id,'to'=>$to,'number'=>$number,'startDay'=>kf_clock($w),'term'=>$term,'until'=>kf_clock($w)+$term,'fee'=>$offer['price']];kf_audit($w,'loan-start',$id,$pid.' · '.$term.' туров',$offer['price']);}
}

function kf_outgoing_list(array &$w,string $id,array $v): void {
 $mode=$v['mode']??'';$pid=$v['player']??null;$term=$v['term']??10;if(!is_string($pid)||!in_array($mode,['sale','loan'],true)||!in_array($term,[5,10,15],true))throw new DomainException('Некорректное объявление.');
 $p=kf_outgoing_available($w,$id,$pid);$key=bin2hex(random_bytes(12));$day=kf_clock($w);$days=3+kf_rand($w['seed'].'|'.$key.'duration',8);
 if(count(array_filter($w['outgoingListings']??[],fn($l)=>$l['seller']===$id&&$l['status']==='open'))>=10)throw new DomainException('Не более 10 активных объявлений.');
 $w['outgoingListings'][$key]=['id'=>$key,'seller'=>$id,'youth'=>kf_outgoing_youth($w,$id,$pid),'player'=>$p,'mode'=>$mode,'term'=>$term,'startDay'=>$day,'dueDay'=>$day+$days,'lastDay'=>$day,'status'=>'open','offers'=>[],'winner'=>null];$w['outgoingListings'][$key]['fixedPrice']=kf_human_listing_price($w,$w['outgoingListings'][$key]);
}
function kf_outgoing_cancel(array &$w,string $id,array $v): void {
 $key=$v['id']??null;if(!is_string($key)||($w['outgoingListings'][$key]['seller']??null)!==$id||$w['outgoingListings'][$key]['status']!=='open')throw new DomainException('Объявление недоступно.');
 $w['outgoingListings'][$key]['status']='cancelled';
}
function kf_outgoing_tick(array &$w): bool {
 $changed=false;$day=kf_clock($w);
 foreach($w['outgoingListings']??[] as $key=>$l){
  if($l['status']!=='open')continue;
  $id=$l['seller'];$pid=$l['player']['id'];$uid=$w['clubs'][$id]['owner']??null;
  if($uid===null||!in_array($pid,array_column(!empty($l['youth'])?kf_youth_roster($w,$id):kf_roster($w,$id),'id'),true)){$w['outgoingListings'][$key]['status']='cancelled';$changed=true;continue;}
  if(kf_club_live($w,$id)||$day<=$l['lastDay']&&$day<$l['dueDay'])continue;
  $trial=$w;$trial['outgoingListings'][$key]['status']='settling';
  $candidates=kf_outgoing_offers($trial,$id,$pid,$l['mode'],$l['term'],true);
  $byClub=array_column($candidates,null,'club');
  for($d=$l['lastDay']+1;$d<=min($day,$l['dueDay']);$d++){
   $seen=array_column($l['offers'],'club');$pool=array_values(array_filter($candidates,fn($o)=>!in_array($o['club'],$seen,true)));
   if($pool&&kf_rand($key.'|'.$d.'|chance',100)<80){
    $o=$pool[kf_rand($key.'|'.$d.'|club',count($pool))];$p=kf_market_player($trial,$id,$pid);$interest=kf_player_interest($trial,$o['club'],$p,$id);
    $factor=85+kf_rand($key.'|'.$d.'|price',41);if($interest['factor']>100)$factor=max(100,$factor);
    $price=max(10,(int)round($o['price']*$factor/100));if($price<=kf_balance($w,$o['club'])){$o['price']=$price;$o['day']=$d;$l['offers'][]=$o;kf_manager_mail($w,$uid,'outgoing-'.$key.'-'.$d,'Трансферное предложение',$w['clubs'][$o['club']]['name'].' · '.$p['name'].' · '.$price.' KC');}
   }$l['lastDay']=$d;$changed=true;
  }
  $w['outgoingListings'][$key]=$l;
  if($day<$l['dueDay'])continue;
  $offers=$l['offers'];usort($offers,fn($a,$b)=>$b['price']<=>$a['price']?:strcmp($a['club'],$b['club']));
  foreach($offers as $o){if($o['price']<($l['minPrice']??0))continue;if(!isset($byClub[$o['club']])||kf_balance($w,$o['club'])<$o['price'])continue;
   $trial=$w;$trial['outgoingListings'][$key]['status']='settling';
   $p=kf_outgoing_player($trial,$id,$pid);$interest=kf_player_interest($trial,$o['club'],$p,$id);
   if($interest['factor']>100&&$o['price']<$byClub[$o['club']]['price'])continue;
   try{if(!empty($w['contractWorkflow'])){kf_contract_request($w,$id,'outgoing-sale',['id'=>$key,'buyer'=>$o['club'],'price'=>$o['price']]);break;}kf_outgoing_complete($trial,$id,$pid,$o['club'],$l['mode'],$l['term'],$o['price']);$trial['outgoingListings'][$key]['status']='completed';$trial['outgoingListings'][$key]['winner']=$o;$w=$trial;break;}catch(DomainException $e){}
  }
  if($w['outgoingListings'][$key]['status']==='open')$w['outgoingListings'][$key]['status']='failed';
  if($w['outgoingListings'][$key]['status']==='contract'){$changed=true;continue;}$winner=$w['outgoingListings'][$key]['winner'];kf_manager_mail($w,$uid,'outgoing-end-'.$key,'Трансфер завершён',$l['player']['name'].' · '.($winner?$w['clubs'][$winner['club']]['name'].' · '.$winner['price'].' KC':'Нет действительных предложений. Игрок остаётся в клубе.'));$changed=true;
 }
 if(count($w['outgoingListings']??[])>500){foreach($w['outgoingListings'] as $key=>$l){if(count($w['outgoingListings'])<=500)break;if(!in_array($l['status'],['open','contract'],true)){unset($w['outgoingListings'][$key]);$changed=true;}}}
 return $changed;
}

function kf_return_loans(array &$w): void {
 foreach($w['playerLoans']??[] as $pid=>$l){if($l['until']>kf_clock($w)||kf_club_live($w,$l['from'])||kf_club_live($w,$l['to']))continue;$youth=!empty($l['youth']);$from=$youth?kf_youth_roster($w,$l['from']):kf_roster($w,$l['from']);$to=kf_roster($w,$l['to']);$q=null;foreach($to as $player)if($player['id']===$pid){$q=$player;break;}if(!$q)continue;
 if(in_array($pid,array_column($from,'id'),true))throw new DomainException('Конфликт возврата аренды.');
 $q['number']=in_array($l['number'],array_column($from,'number'),true)?max(array_column($from,'number'))+1:$l['number'];$from[]=$q;kf_save_roster($w,$l['from'],$from,$youth);kf_save_roster($w,$l['to'],array_filter($to,fn($x)=>$x['id']!==$pid));kf_invalidate_line($w,$l['to'],$pid);
 if(isset($w['injuries'][$l['to']][$pid])){$w['injuries'][$l['from']][$pid]=$w['injuries'][$l['to']][$pid];unset($w['injuries'][$l['to']][$pid]);}unset($w['playerLoans'][$pid]);kf_market_history($w,$q,$l['to'],$l['from'],0,'loan-return');kf_audit($w,'loan-return',$l['from'],$q['name']);$uid=$w['clubs'][$l['from']]['owner'];if($uid!==null)kf_manager_mail($w,$uid,'loan-return-'.$pid.'-'.$l['until'],'Возврат из аренды',$q['name'].' вернулся в клуб.');
 }
}

/* Advanced market: every mutation uses the existing locked world transaction. */

/* Negotiation preferences are deterministic gameplay rules, not real player opinions. */
function kf_player_interest(array $w,string $buyer,array $p,?string $seller=null): array {
 $c=$w['clubs'][$buyer];$level=(int)$c['level'];$xp=(int)($w['clubXP'][$buyer]??0);$rating=(int)$p['rating'];
 static $cache=[];$key=$w['seed'].'|'.$buyer.'|'.hash('sha256',serialize([$w['clubs'][$buyer]['rosterSeed']??null,$w['rosterOverrides'][$buyer]??null,$w['extraPlayers'][$buyer]??[]]));if(!isset($cache[$key])){$ps=kf_roster($w,$buyer);$cache[$key]=(int)round(array_sum(array_column($ps,'rating'))/max(1,count($ps)));}$strength=$cache[$key];
 $gap=$rating-$strength;$star=($p['famous']??false)===true;
 $source=$seller===null?null:(int)$w['clubs'][$seller]['level'];$drop=$source===null?0:max(0,$level-$source);
 $temper=kf_rand($w['seed'].'|wage|'.$buyer.'|'.$p['id'],21)-10;
 $prestige=12*(5-$level)+min(18,intdiv($xp,35));
 $factor=90+$temper+max(0,$gap-4)*2+$drop*10-intdiv($prestige,4);
 if($rating>=85||$star)$factor+=max(0,$level-1)*24+max(0,15-intdiv($xp,45));
 $factor=max(85,min(315,$factor-kf_manager_negotiation_bonus($w,$buyer)));
 return ['status'=>$factor>100?'premium':'ready','factor'=>$factor,'gap'=>$gap,'reason'=>'Игрок оценит предложение.'];
}
// Club-specific expectations are stable during negotiation and apply only while registered here.
function kf_playing_time_terms(array $w,string $club,array $p,?string $seller): string {
 if(($w['clubs'][$club]['owner']??null)===null)return 'none';
 $interest=kf_player_interest($w,$club,$p,$seller);
 $gap=$interest['gap'];
 if($p['rating']<56||$gap< -7)return 'none';
 $roll=kf_rand($w['seed'].'|selection|'.$club.'|'.$p['id'],100);
 $regular=max(0,min(31,($gap-2)*2+(!empty($p['famous'])?13:0)));
 if($roll<$regular)return 'starter';
 return $roll<$regular+max(8,min(30,18+$gap))?'rotation':'none';
}
function kf_playing_time_validate(array $w,string $club,array $p,?string $seller,array $v): void {
 if(!array_key_exists('playingTime',$v))return; // Preserve contracts already in flight.
 foreach($w['pendingContracts'][$club]??[] as $q)if($q['status']==='signing'&&($q['player']??null)===$p['id']&&($q['playingTime']??null)===$v['playingTime'])return;
 if($v['playingTime']!==kf_playing_time_terms($w,$club,$p,$seller))throw new DomainException('Условия игрового времени изменились. Открой предложение заново.');
}
function kf_playing_time_stamp(array &$w,string $club,string $pid,string $mode='none',?int $loanUntil=null): void {
 if(!in_array($mode,['starter','rotation'],true))return;
 $players=kf_roster($w,$club);
 foreach($players as &$p)if($p['id']===$pid){
  $p['playingTime']=['club'=>$club,'mode'=>$mode,'untilDay'=>$loanUntil,'season'=>$w['season']];
  break;
 }
 unset($p);
 kf_save_roster($w,$club,$players);
}
function kf_playing_time_lineup(array $w,string $club,array $available,array $roles,array $line): array {
 if(!empty($w['friendlyLineup'])||!empty($w['matchLineup'])||($w['simulationTeam']??'main')==='youth')return $line;
 $next=(int)($w['competitiveGames'][$club]??0);
 $required=[];
 foreach($available as $p){
  $term=$p['playingTime']??null;
  if(!$term||$term['club']!==$club||($term['untilDay']!==null?kf_clock($w)>=$term['untilDay']:$term['season']!==$w['season']))continue;
  if($term['mode']==='starter'||$next%2===0)$required[$p['id']]=$p;
 }
 if(!$required)return $line;
 uasort($required,fn($a,$b)=>($b['playingTime']['mode']==='starter')<=>($a['playingTime']['mode']==='starter')?:$b['rating']<=>$a['rating']?:strcmp($a['id'],$b['id']));
 foreach($required as $id=>$p){
  if(in_array($id,array_column(array_filter($line),'id'),true))continue;
  $pick=null;
  foreach($roles as $i=>$role){
   if($role!==$p['position']||isset($required[$line[$i]['id']??'']))continue;
   if($pick===null||($line[$i]['rating']??0)<($line[$pick]['rating']??0))$pick=$i;
  }
  if($pick!==null)$line[$pick]=$p;
 }
 return $line;
}


function kf_interest_price(int $base,array $interest): int {return $interest['factor']<=100?$base:(int)ceil($base*$interest['factor']/100);}
function kf_interest_require(array $w,string $buyer,array $p,?string $seller,int $price,int $base): void {
 $i=kf_player_interest($w,$buyer,$p,$seller);
 if($i['factor']>100&&$price<(int)ceil($base*$i['factor']/100))throw new DomainException('Игрок отклонил предложение. Он может согласиться на более высокую сумму.');
}
final class KFMarketRefusal extends DomainException {
 public function __construct(public string $club,public array $player,public int $required,public int $base,public ?string $seller=null){
  parent::__construct('Игрок отклонил предложение. Он может согласиться на более высокую сумму.');
 }
}
function kf_market_counter(array $w,string $id,string $player): ?array {
 $row=$w['marketNegotiations'][$id][$player]??null;
 if(!$row||$row['season']!==$w['season']||empty($row['condition']))return null;
 $offer=$row['condition'];$target=$offer['target'];
 $offer['met']=match($offer['kind']){
  'medical'=>kf_has_doctor($w['medicalStaff'][$id]??[]),
  'stadium'=>kf_stadium_capacity($w,$id)>=$target,
  'rating'=>kf_lineup_rating($w,$id)>=$target,
  'price'=>true,
  default=>false,
 };
 if($offer['kind']==='medical')$offer['target']=KF_DOCTOR;
 $offer['accepted']=isset($row['acceptedDay']);if($offer['accepted'])$offer['met']=true;
 $offer['replyDay']=$offer['met']&&!$offer['accepted']?($row['replyDay']??null):null;
 return $offer;
}
function kf_market_record_refusal(array &$w,KFMarketRefusal $e): ?array {
 $id=$e->club;$pid=$e->player['id'];$rows=$w['marketNegotiations'][$id]??[];
 $row=$rows[$pid]??null;if(!$row||$row['season']!==$w['season'])$row=['season'=>$w['season'],'refusals'=>0];
 if($row['refusals']<2)$row['refusals']++;
 $interest=kf_player_interest($w,$id,$e->player,$e->seller);
 $asks=kf_rand($w['seed'].'|'.$id.'|'.$pid.'|extra-terms',100)<min(80,max(12,26+$interest['gap']));
 if($row['refusals']===2&&$asks&&!isset($row['condition'])){
  $conditions=[];
  if(!kf_has_doctor($w['medicalStaff'][$id]??[]))$conditions[]=['kind'=>'medical','target'=>KF_DOCTOR];
  foreach(kf_stadium_catalog() as $size=>$price)if($size>kf_stadium_capacity($w,$id)){$conditions[]=['kind'=>'stadium','target'=>$size];break;}
  $rating=kf_lineup_rating($w,$id);
  if($rating<96)$conditions[]=['kind'=>'rating','target'=>max(1,$rating+2+kf_rand($pid.'rating-goal',2))];
  if(!$conditions)$conditions[]=['kind'=>'price','target'=>0];
  $row['condition']=$conditions[kf_rand($w['seed'].'|'.$id.'|'.$pid.'counter',count($conditions))]
   +['price'=>(int)ceil(max($e->base*.85,$e->required*.8)/5)*5];
 }
 $row['player']=$e->player;$row['name']=$e->player['name'];$row['owner']=$w['clubs'][$id]['owner']??null;$row['seller']=$e->seller;
 unset($rows[$pid]);$rows[$pid]=$row;$w['marketNegotiations'][$id]=array_slice($rows,-60,null,true);
 return kf_market_counter($w,$id,$pid);
}
function kf_counter_action(array $w,string $pid,?string $seller): string {
 if($seller!==null)return 'market-negotiate';
 return str_starts_with($pid,'free-')||isset($w['releasedScouts'][$pid])?'market-free-sign':'prospect-buy';
}
function kf_counter_contract(array &$w,string $id,string $pid,array $row): bool {
 // A coach needs board approval. A human seller still chooses whether to release his player.
 $seller=$row['seller']??null;
 if(kf_profession($w,$id)==='coach'||isset($w['clubs'][$seller??'']['owner'])||kf_market_locked($w,$pid))return false;
 if(kf_balance($w,$id)<$row['condition']['price']||kf_club_live($w,$id))return false;
 $args=['player'=>$pid,'price'=>$row['condition']['price'],'offer'=>true];if($seller!==null)$args['seller']=$seller;
 try{kf_contract_request($w,$id,kf_counter_action($w,$pid,$seller),$args,true);return true;}
 catch(DomainException $e){return false;}
}
function kf_market_counters(array $w,string $id): array {
 $out=[];
 foreach($w['marketNegotiations'][$id]??[] as $pid=>$row){
  $condition=kf_market_counter($w,$id,$pid);if(!$condition)continue;
  $seller=$row['seller']??null;
  $out[$pid]=['name'=>$row['name']??'Футболист','seller'=>$seller,'condition'=>$condition,'action'=>kf_counter_action($w,$pid,$seller),'player'=>$row['player']??null];
 }
 return $out;
}
function kf_market_counter_tick(array &$w): bool {
 $day=kf_clock($w);$changed=false;
 foreach($w['marketNegotiations']??[] as $id=>$rows)foreach($rows as $pid=>$row){
  $owner=$w['clubs'][$id]['owner']??null;$seller=$row['seller']??null;
  if(!$owner&&kf_auto_club($w,$id)&&($w['autoBids'][$id]['player']??null)===$pid&&$row['season']===$w['season'])continue;
  if(!$owner||(array_key_exists('owner',$row)&&$row['owner']!==$owner)||$row['season']!==$w['season']||isset($w['worldProspectSigned'][$pid])||isset($w['freeSigned'][$pid])||
     ($seller!==null&&(!isset($w['clubs'][$seller])||!in_array($pid,array_column(kf_roster($w,$seller),'id'),true)))){
   unset($w['marketNegotiations'][$id][$pid]);$changed=true;continue;
  }
  $offer=kf_market_counter($w,$id,$pid);if(!$offer)continue;
  if(!$offer['met']){
   if(isset($row['replyDay'])||isset($row['acceptedDay'])){unset($w['marketNegotiations'][$id][$pid]['replyDay'],$w['marketNegotiations'][$id][$pid]['acceptedDay']);$changed=true;}
   continue;
  }
  if($offer['accepted']){$changed=kf_counter_contract($w,$id,$pid,$row)||$changed;continue;}
  if($offer['replyDay']===null){
   $w['marketNegotiations'][$id][$pid]['replyDay']=$day+1+kf_rand($w['seed'].'|counter-reply|'.$pid,2);
   $changed=true;continue;
  }
  if($day<$offer['replyDay'])continue;
  $w['marketNegotiations'][$id][$pid]['acceptedDay']=$day;$changed=true;
  $hasContract=kf_counter_contract($w,$id,$pid,$row);
  $name=$row['name']??'Футболист';
  kf_calendar_mail($w,$id,'counter-result-'.$w['season'].'-'.$pid.'-'.$day,'Игрок согласился на переход',$name.' · '.$offer['price'].' KC. Условия выполнены. Открой «Трансферы → Контракты».');
  if($hasContract)kf_counter_read_mail($w,$id,$pid);
 }
 return $changed;
}
function kf_market_consider(array $w,string $id,array $p,?string $seller,int $price,int $base): void {
 if(kf_balance($w,$id)<$price)throw new DomainException('Недостаточно KC.');
 if(kf_club_live($w,$id)||count(kf_roster($w,$id))+kf_loan_reserved($w,$id)>=30)throw new DomainException('Состав заполнен или идёт матч.');
 $interest=kf_player_interest($w,$id,$p,$seller);
 $required=max((int)ceil($base*.85),$interest['factor']>100?kf_interest_price($base,$interest):0);
 $counter=kf_market_counter($w,$id,$p['id']);
 if($counter){
  if($price>=max($required,(int)ceil($counter['price']*1.25)))return;
  if(!$counter['met'])throw new DomainException('Сначала выполни встречное условие футболиста.');
  if(!$counter['accepted'])throw new DomainException('Условие выполнено. Игрок ответит в течение 1–2 игровых дней.');
  if($price!==$counter['price'])throw new DomainException('У игрока уже есть согласованная сумма.');
  return;
 }
 if($price>=$required)return;
 throw new KFMarketRefusal($id,$p,$required,$base,$seller);
}
function kf_market_item(array $w,string $buyer,array $p,?string $seller,int $base,string $mode): array {
 $i=kf_player_interest($w,$buyer,$p,$seller);
 $p['aggression']=kf_aggression($p);$p['ban']=$w['cardBans'][$p['id']]??null;$p['carry']=$w['cardCarry'][$p['id']]??0;
 return ['player'=>$p,'club'=>$seller,'basePrice'=>$base,'price'=>kf_interest_price($base,$i),'available'=>true,'marketMode'=>$mode,'counterOffer'=>$mode==='rent'?null:kf_market_counter($w,$buyer,$p['id']),'askFactor'=>$i['factor'],'transferValue'=>$seller!==null?kf_transfer_quote($p,$w):$base,'playingTime'=>kf_playing_time_terms($w,$buyer,$p,$seller)];
}
function kf_star_catalog(array $w): array {
 $names=[
 ['lionel-messi','Лионель Месси','Аргентина','AR','НАП',89,39],['cristiano-ronaldo','Криштиану Роналду','Португалия','PT','НАП',87,41],
 ['kylian-mbappe','Килиан Мбаппе','Франция','FR','НАП',94,27],['erling-haaland','Эрлинг Холанд','Норвегия','NO','НАП',93,26],
 ['vinicius','Винисиус Жуниор','Бразилия','BR','НАП',91,26],['jude-bellingham','Джуд Беллингем','Англия','GB','ПЗ',92,23],
 ['lamine-yamal','Ламин Ямаль','Испания','ES','НАП',91,19],['mohamed-salah','Мохамед Салах','Египет','EG','НАП',90,34],
 ['kevin-de-bruyne','Кевин Де Брёйне','Бельгия','BE','ПЗ',88,35],['rodri','Родри','Испания','ES','ПЗ',91,30],
 ['pedri','Педри','Испания','ES','ПЗ',89,24],['bukayo-saka','Букайо Сака','Англия','GB','НАП',89,25],
 ['florian-wirtz','Флориан Вирц','Германия','DE','ПЗ',89,23],['jamal-musiala','Джамал Мусиала','Германия','DE','ПЗ',89,23],
 ['virgil-van-dijk','Вирджил ван Дейк','Нидерланды','NL','ЗАЩ',90,35],['ruben-dias','Рубен Диаш','Португалия','PT','ЗАЩ',88,29],
 ['william-saliba','Вильям Салиба','Франция','FR','ЗАЩ',89,25],['achraf-hakimi','Ашраф Хакими','Марокко','MA','ЗАЩ',89,28],
 ['thibaut-courtois','Тибо Куртуа','Бельгия','BE','ВРТ',91,34],['alisson','Алиссон','Бразилия','BR','ВРТ',90,34],
 ['gianluigi-donnarumma','Джанлуиджи Доннарумма','Италия','IT','ВРТ',89,27],['manuel-neuer','Мануэль Нойер','Германия','DE','ВРТ',85,40],
 ['harry-kane','Гарри Кейн','Англия','GB','НАП',91,33],['robert-lewandowski','Роберт Левандовский','Польша','PL','НАП',87,38],
 ['neymar','Неймар','Бразилия','BR','НАП',86,34],['antoine-griezmann','Антуан Гризманн','Франция','FR','НАП',86,35]
 ];$out=[];foreach($names as [$key,$name,$countryName,$country,$role,$rating,$age]){
  $id='star-'.$key;if(isset($w['worldProspectSigned'][$id]))continue;
  $potential=min(99,$rating+($age<25?5:1));$skills=[];$main=['ВРТ'=>['keeping','defense'],'ЗАЩ'=>['defense','pace','stamina'],'ПЗ'=>['passing','dribbling','stamina'],'НАП'=>['attack','pace','dribbling']][$role];
  foreach(['attack','defense','passing','dribbling','pace','stamina','keeping'] as $k)$skills[$k]=$k==='keeping'&&$role!=='ВРТ'?12:(in_array($k,$main,true)?$rating:max(15,$rating-18-kf_rand($id.$k,15)));
  $p=['id'=>$id,'name'=>$name,'country'=>$country,'countryName'=>$countryName,'position'=>$role,'age'=>$age,'rating'=>$rating,'potential'=>$potential,'skills'=>$skills,'famous'=>true];$p['price']=kf_transfer_quote($p,$w)*3;$out[]=$p;
 }return $out;
}
function kf_market_external_sign(array &$w,string $club,array $v,bool $gift=false): void {
 $pid=$v['player']??null;if(!is_string($pid)||kf_club_live($w,$club))throw new DomainException('Переход недоступен.');
 $p=null;foreach(array_merge(kf_world_prospects($w),kf_star_catalog($w)) as $q)if($q['id']===$pid){$p=$q;break;}if(!$p)throw new DomainException('Игрок уже подписан или недоступен.');
 if(!$gift)kf_playing_time_validate($w,$club,$p,null,$v);
 $price=$gift?0:kf_market_ask($w,$club,$p,null,$p['price'],$v);
 $ps=kf_roster($w,$club);if(count($ps)+kf_loan_reserved($w,$club)>=30)throw new DomainException('Состав заполнен.');
 if(!$gift)kf_spend($w,$club,$price,'Мировой трансфер · '.$p['name']);unset($p['price']);$p['number']=max([0,...array_column($ps,'number')])+1;$ps[]=$p;kf_save_roster($w,$club,$ps);$w['worldProspectSigned'][$pid]=$club;if(!$gift)kf_playing_time_stamp($w,$club,$pid,$v['playingTime']??'none');kf_market_history($w,$p,null,$club,$price,$gift?'admin-gift':'world');
}

function kf_market_player(array $w,string $club,string $pid): array {
 if(!isset($w['clubs'][$club])||!empty($w['clubs'][$club]['retired']))throw new DomainException('Клуб не найден.');
 foreach(kf_roster($w,$club) as $p)if($p['id']===$pid)return $p;
 throw new DomainException('Игрок больше не в этом клубе.');
}
function kf_market_locked(array $w,string $pid): bool {
 foreach($w['pendingContracts']??[] as $items)foreach($items as $q)if(kf_contract_active($q)&&($q['player']??null)===$pid)return true;
 foreach($w['marketAuctions']??[] as $a)if($a['status']==='open'&&$a['player']['id']===$pid)return true;foreach($w['outgoingListings']??[] as $l)if($l['status']==='open'&&$l['player']['id']===$pid)return true;return false;
}
function kf_market_available(array $w,string $club,string $pid): array {
 $p=kf_market_player($w,$club,$pid);
 if(kf_market_locked($w,$pid)||kf_loaned($w,$pid)||kf_injured($w,$club,$pid)||kf_club_live($w,$club)||!kf_can_sell(kf_roster($w,$club),$p))throw new DomainException('Игрок недоступен для сделки.');
 if(!in_array($pid,kf_reserve_ids($w,$club),true)&&!kf_can_sell(kf_active_roster($w,$club),$p))throw new DomainException('Сохрани минимум футболистов в основной команде.');
 return $p;
}
function kf_free_catalog(array $w): array {
 $copy=$w;$copy['seed']=$w['seed'].'|free-agents';$copy['worldProspectSigned']=[];$out=[];
 foreach(array_slice(kf_world_prospects($copy),0,24) as $p){
  $p['id']='free-'.$p['id'];if(isset($w['freeSigned'][$p['id']]))continue;
  $p['age']=23+kf_rand($w['seed'].'|'.$p['id'].'age',11);
  $p['price']=max(50,(int)ceil(kf_transfer_quote($p,$w)*.18/5)*5);
  $out[]=['player'=>$p,'club'=>null,'price'=>$p['price'],'available'=>true];
 }
 foreach($w['releasedScouts']??[] as $p){$price=max(50,(int)ceil(kf_transfer_quote($p,$w)*.18/5)*5);$out[]=['player'=>$p,'club'=>null,'price'=>$price,'available'=>true];}
 return $out;
}
function kf_free_sign(array &$w,string $id,array $v): void {
 if(kf_club_live($w,$id))throw new DomainException('Сначала заверши матч.');
 $ps=kf_roster($w,$id);if(count($ps)+kf_loan_reserved($w,$id)>=30)throw new DomainException('Состав заполнен.');
 foreach(kf_free_catalog($w) as $x)if($x['player']['id']===($v['player']??null)){
   $p=$x['player'];kf_playing_time_validate($w,$id,$p,null,$v);$base=$x['price'];$x['price']=kf_market_ask($w,$id,$p,null,$base,$v);kf_spend($w,$id,$x['price'],'Подписной бонус · '.$p['name']);unset($p['price']);$p['number']=max([0,...array_column($ps,'number')])+1;$ps[]=$p;kf_save_roster($w,$id,$ps);$w['freeSigned'][$p['id']]=$id;kf_playing_time_stamp($w,$id,$p['id'],$v['playingTime']??'none');unset($w['releasedScouts'][$p['id']],$w['autoReleased'][$p['id']]);
  kf_market_history($w,$p,null,$id,$x['price'],'free');return;
 }throw new DomainException('Агент уже подписан или недоступен.');
}
function kf_market_ask(array $w,string $buyer,array $p,?string $seller,int $base,array $v,bool $counter=true): int {
 $price=kf_interest_price($base,kf_player_interest($w,$buyer,$p,$seller));
 if(($v['offer']??false)===true)$price=kf_int($v['price']??null,max(1,(int)ceil($base*.5)),min(1000000,$base*8));
 elseif(($v['price']??null)!==$price)throw new DomainException('Цена изменилась.');
 if($counter&&(($v['offer']??false)===true||kf_market_counter($w,$buyer,$p['id'])))kf_market_consider($w,$buyer,$p,$seller,$price,$base);
 else{if($price<(int)ceil($base*.85))throw new DomainException('Игрок отклонил предложение. Сумма ниже его рыночной стоимости.');kf_interest_require($w,$buyer,$p,$seller,$price,$base);}
 return $price;
}
function kf_market_history(array &$w,array $p,?string $from,?string $to,int $price,string $type): void {
 $w['transferHistory'][]=['player'=>$p['id'],'name'=>$p['name'],'country'=>kf_player_country($p),'from'=>$from,'to'=>$to,'price'=>$price,'clock'=>kf_clock($w),'type'=>$type];$w['transferHistory']=array_slice($w['transferHistory'],-500);
}
function kf_market_negotiate(array &$w,string $uid,string $id,array $v): void {
 $seller=$v['seller']??null;$pid=$v['player']??null;if(!is_string($seller)||!is_string($pid)||$seller===$id)throw new DomainException('Некорректный трансфер.');
 $p=kf_market_available($w,$seller,$pid);kf_playing_time_validate($w,$id,$p,$seller,$v);$quote=kf_transfer_quote($p,$w);$price=kf_int($v['price']??null,max(1,(int)ceil($quote*.5)),min(1000000,$quote*8));kf_market_consider($w,$id,$p,$seller,$price,$quote);
 if(kf_balance($w,$id)<$price||count(kf_roster($w,$id))+kf_loan_reserved($w,$id)>=30||kf_club_live($w,$id))throw new DomainException('Недостаточно средств, мест или идёт матч.');
 $owner=$w['clubs'][$seller]['owner'];if($owner===null){if($price<(int)ceil($quote*.85))throw new DomainException('Клуб отклонил предложенную цену. Предложи не менее '.(int)ceil($quote*.85).' KC.');kf_transfer_move($w,$id,$seller,$pid,$price);kf_playing_time_stamp($w,$id,$pid,$v['playingTime']??'none');return;}
 foreach($w['transferOffers']??[] as $o)if($o['buyer']===$id&&$o['player']===$pid&&$o['status']==='pending')throw new DomainException('Предложение уже отправлено.');
 $key=bin2hex(random_bytes(12));$w['transferOffers'][$key]=['id'=>$key,'buyer'=>$id,'seller'=>$seller,'player'=>$pid,'name'=>$p['name'],'price'=>$price,'playingTime'=>$v['playingTime']??'none','status'=>'pending','season'=>$w['season']];
 kf_manager_ensure($w,$owner);kf_manager_mail($w,$owner,'transfer-'.$key,'Переговоры о трансфере',$w['clubs'][$id]['name'].' · '.$p['name'].' · '.$price.' KC');
}
function kf_market_exchange_move(array &$w,string $a,string $b,string $give,string $take): void {
 $p=kf_market_available($w,$a,$give);$q=kf_market_available($w,$b,$take);kf_interest_require($w,$a,$q,$b,kf_transfer_quote($p,$w),kf_transfer_quote($q,$w));kf_interest_require($w,$b,$p,$a,kf_transfer_quote($q,$w),kf_transfer_quote($p,$w));
 $pa=kf_roster($w,$a);$pb=kf_roster($w,$b);
 if(in_array($take,array_column($pa,'id'),true)||in_array($give,array_column($pb,'id'),true))throw new DomainException('Игрок уже в составе.');
 $pn=$p['number'];$p['number']=$q['number'];$q['number']=$pn;
 $pa=array_values(array_filter($pa,fn($x)=>$x['id']!==$give));$pb=array_values(array_filter($pb,fn($x)=>$x['id']!==$take));$pa[]=$q;$pb[]=$p;
 kf_save_roster($w,$a,$pa);kf_save_roster($w,$b,$pb);kf_invalidate_line($w,$a,$give);kf_invalidate_line($w,$b,$take);
 foreach($w['transferOffers']??[] as $k=>$o)if($o['status']==='pending'&&in_array($o['player'],[$give,$take],true))$w['transferOffers'][$k]['status']='closed';
 kf_market_history($w,$p,$a,$b,0,'exchange');kf_market_history($w,$q,$b,$a,0,'exchange');
}
function kf_market_exchange(array &$w,string $id,array $v): void {
 $seller=$v['seller']??null;$give=$v['give']??null;$take=$v['player']??null;
 if(!is_string($seller)||!is_string($give)||!is_string($take)||$seller===$id)throw new DomainException('Некорректный обмен.');
 $p=kf_market_available($w,$id,$give);$q=kf_market_available($w,$seller,$take);$owner=$w['clubs'][$seller]['owner'];
 if($owner===null){if(kf_transfer_quote($p,$w)*100<kf_transfer_quote($q,$w)*85)throw new DomainException('Клуб считает условия обмена неравноценными.');kf_market_exchange_move($w,$id,$seller,$give,$take);return;}
 foreach($w['marketExchanges']??[] as $o)if($o['status']==='pending'&&$o['from']===$id&&$o['give']===$give&&$o['take']===$take)throw new DomainException('Обмен уже предложен.');
 if(count(array_filter($w['marketExchanges']??[],fn($o)=>$o['from']===$id&&$o['status']==='pending'))>=20)throw new DomainException('Лимит предложений.');
 $key=bin2hex(random_bytes(12));$w['marketExchanges'][$key]=['id'=>$key,'from'=>$id,'to'=>$seller,'give'=>$give,'take'=>$take,'giveName'=>$p['name'],'takeName'=>$q['name'],'status'=>'pending','until'=>kf_clock($w)+5];kf_manager_ensure($w,$owner);kf_manager_mail($w,$owner,'exchange-'.$key,'Предложение обмена',$p['name'].' ↔ '.$q['name']);
}
function kf_market_exchange_reply(array &$w,string $id,array $v): void {
 $key=$v['id']??null;if(!is_string($key))throw new DomainException('Неверное предложение.');
 $o=$w['marketExchanges'][$key]??null;if(!$o||$o['status']!=='pending'||$o['until']<=kf_clock($w))throw new DomainException('Предложение закрыто.');
 if($id===$o['from']&&($v['accept']??false)===false){$w['marketExchanges'][$key]['status']='cancelled';return;}
 if($id!==$o['to'])throw new DomainException('Нет доступа.');
 if(($v['accept']??false)===true){kf_market_exchange_move($w,$o['from'],$o['to'],$o['give'],$o['take']);$w['marketExchanges'][$key]['status']='accepted';}else $w['marketExchanges'][$key]['status']='declined';
}
function kf_market_refund(array &$w,array $a): void {if($a['bidder']!==null){$id=$a['bidder'];$w['wallets'][$id]=kf_balance($w,$id)+$a['bid'];kf_audit($w,'market-refund',$id,'Возврат ставки',$a['bid']);}}
function kf_market_auction(array &$w,string $id,array $v,int $now): void {
 $mode=$v['mode']??null;
 if($mode==='list'){
  $pid=$v['player']??null;if(!is_string($pid))throw new DomainException('Нет игрока.');
  $p=kf_market_available($w,$id,$pid);$quote=kf_transfer_quote($p,$w);$start=kf_int($v['price']??null,max(1,(int)ceil($quote*.5)),min(1000000,$quote*8));$hours=kf_int($v['hours']??null,1,24);if(!in_array($hours,[1,6,24],true))throw new DomainException('Неверный срок.');
  if(count(array_filter($w['marketAuctions']??[],fn($a)=>$a['seller']===$id&&$a['status']==='open'))>=5)throw new DomainException('Не более пяти открытых лотов.');
  $key=bin2hex(random_bytes(12));$w['marketAuctions'][$key]=['id'=>$key,'seller'=>$id,'player'=>$p,'start'=>$start,'bid'=>0,'bidder'=>null,'until'=>$now+$hours*3600,'status'=>'open'];return;
 }
 $key=$v['id']??null;if(!is_string($key))throw new DomainException('Неверный лот.');$a=$w['marketAuctions'][$key]??null;
 if(!$a||$a['status']!=='open'||$a['until']<=$now)throw new DomainException('Аукцион завершён.');
 if($mode==='cancel'){if($a['seller']!==$id||$a['bidder']!==null)throw new DomainException('Отменить можно только свой лот без ставок.');$w['marketAuctions'][$key]['status']='cancelled';return;}
 if($mode!=='bid'||$a['seller']===$id||$a['bidder']===$id||kf_club_live($w,$id))throw new DomainException('Ставка недоступна.');
 $min=$a['bidder']===null?$a['start']:$a['bid']+max(5,(int)ceil($a['bid']*.05));$price=kf_int($v['price']??null,$min,1000000);kf_interest_require($w,$id,$a['player'],$a['seller'],$price,kf_transfer_quote($a['player'],$w));
 if(count(kf_roster($w,$id))+kf_loan_reserved($w,$id)>=30)throw new DomainException('Состав заполнен.');
 kf_spend($w,$id,$price,'Резерв ставки · '.$a['player']['name']);kf_market_refund($w,$a);$w['marketAuctions'][$key]['bid']=$price;$w['marketAuctions'][$key]['bidder']=$id;
}
function kf_market_tick(array &$w,int $now): bool {
 $changed=false;
 foreach($w['marketAuctions']??[] as $key=>$a){if($a['status']!=='open'||$a['until']>$now)continue;
  if($a['bidder']===null){$w['marketAuctions'][$key]['status']='expired';$changed=true;continue;}
  if(kf_club_live($w,$a['seller'])||kf_club_live($w,$a['bidder']))continue;
  $trial=$w;$trial['marketAuctions'][$key]['status']='settling';kf_market_refund($trial,$a);
  try{kf_interest_require($trial,$a['bidder'],kf_market_player($trial,$a['seller'],$a['player']['id']),$a['seller'],$a['bid'],kf_transfer_quote($a['player'],$trial));kf_transfer_move($trial,$a['bidder'],$a['seller'],$a['player']['id'],$a['bid']);$last=count($trial['transferHistory'])-1;$trial['transferHistory'][$last]['type']='auction';$trial['marketAuctions'][$key]['status']='sold';$w=$trial;}
  catch(DomainException $e){kf_market_refund($w,$a);$w['marketAuctions'][$key]['status']='failed';}
  $changed=true;
 }
 foreach($w['marketExchanges']??[] as $key=>$o)if($o['status']==='pending'&&$o['until']<=kf_clock($w)){$w['marketExchanges'][$key]['status']='expired';$changed=true;}
 foreach(['marketAuctions'=>'open','marketExchanges'=>'pending'] as $field=>$active){$items=$w[$field]??[];if(count($items)>500){$closed=array_filter($items,fn($o)=>$o['status']!==$active);$drop=max(0,count($items)-500);foreach(array_slice(array_keys($closed),0,$drop) as $key){unset($w[$field][$key]);$changed=true;}}}
 return $changed;
}
function kf_market_release(array &$w,string $id): void {
 foreach($w['outgoingListings']??[] as $k=>$l)if($l['status']==='open'&&$l['seller']===$id)$w['outgoingListings'][$k]['status']='cancelled';
 foreach($w['marketAuctions']??[] as $k=>$a)if($a['status']==='open'&&($a['seller']===$id||$a['bidder']===$id)){kf_market_refund($w,$a);$w['marketAuctions'][$k]['status']='cancelled';}
 foreach($w['marketExchanges']??[] as $k=>$o)if($o['status']==='pending'&&($o['from']===$id||$o['to']===$id))$w['marketExchanges'][$k]['status']='cancelled';
}
function kf_market_star(array &$w,string $uid,array $v): void {
 $pid=$v['player']??null;if(!is_string($pid)||strlen($pid)>120||!preg_match('/^[a-zA-Z0-9-]+$/D',$pid))throw new DomainException('Неверный игрок.');
 if(isset($w['marketStars'][$uid][$pid])){unset($w['marketStars'][$uid][$pid]);return;}
 if(count($w['marketStars'][$uid]??[])>=100)throw new DomainException('Не более 100 избранных.');
 $w['marketStars'][$uid][$pid]=true;
}

/* Server-owned youth scouting network. Missions and results are private to the manager. */
function kf_scout_regions(): array {
 return ['Europe'=>explode(' ','AL AD AT BY BE BA BG HR CY CZ DK EE FI FR DE GR HU IS IE IT XK LV LI LT LU MT MD MC ME NL MK NO PL PT RO RU SM RS SK SI ES SE CH TR UA GB VA'),
 'SouthAmerica'=>explode(' ','AR BO BR CL CO EC GY PY PE SR UY VE'),
 'NorthAmerica'=>explode(' ','AG BS BB BZ CA CR CU DM DO SV GD GT HT HN JM MX NI PA KN LC VC TT US'),
 'Africa'=>explode(' ','DZ AO BJ BW BF BI CV CM CF TD KM CG CD DJ EG GQ ER SZ ET GA GM GH GN GW CI KE LS LR LY MG MW ML MR MU MA MZ NA NE NG RW ST SN SC SL SO ZA SS SD TZ TG TN UG ZM ZW'),
 'Asia'=>explode(' ','AF AM AZ BH BD BT BN KH CN GE IN ID IR IQ IL JP JO KZ KW KG LA LB MY MV MN MM NP KP OM PK PS PH QA SA SG KR LK SY TW TJ TH TL TM AE UZ VN YE'),
 'Oceania'=>explode(' ','AU FJ KI MH FM NR NZ PW PG WS SB TO TV VU')];
}
// Relative scouting costs, in percent of the regional tariff. World Bank WDI,
// GNI per capita, Atlas method (NY.GNP.PCAP.CD), latest available 2022–2024,
// https://data.worldbank.org/indicator/NY.GNP.PCAP.CD (CC BY 4.0).
// Game scale: 100 + 17 ln(GNI/10000), fitted to distinct whole percentages
// in income order per region. Gameplay estimates for LI MC VA CU ER SS KP TW YE.
const KF_SCOUT_COUNTRY_RATES=[
 // Europe
 'UA'=>89,'MD'=>94,'XK'=>95,'MK'=>96,'BY'=>97,'BA'=>98,'AL'=>100,'RS'=>103,'ME'=>104,
 'TR'=>105,'RU'=>106,'BG'=>107,'RO'=>108,'HU'=>109,'LV'=>110,'PL'=>111,'HR'=>112,'GR'=>113,
 'SK'=>114,'PT'=>115,'LT'=>116,'EE'=>117,'CZ'=>118,'SI'=>119,'CY'=>120,'ES'=>121,'MT'=>122,
 'IT'=>123,'VA'=>124,'FR'=>125,'AD'=>126,'GB'=>127,'FI'=>128,'SM'=>129,'AT'=>130,'DE'=>131,
 'BE'=>132,'SE'=>133,'NL'=>134,'DK'=>135,'IE'=>136,'IS'=>137,'LU'=>138,'CH'=>139,'NO'=>140,
 'LI'=>141,'MC'=>142,
 // SouthAmerica
 'VE'=>84,'BO'=>85,'SR'=>90,'PY'=>92,'EC'=>93,'CO'=>94,'PE'=>95,'BR'=>100,'AR'=>105,
 'CL'=>108,'UY'=>113,'GY'=>117,
 // NorthAmerica
 'HT'=>70,'NI'=>77,'HN'=>80,'SV'=>88,'GT'=>91,'CU'=>93,'BZ'=>94,'JM'=>95,'DM'=>100,
 'DO'=>101,'GD'=>102,'VC'=>103,'MX'=>104,'LC'=>105,'CR'=>108,'PA'=>110,'TT'=>111,'AG'=>113,
 'KN'=>114,'BB'=>116,'BS'=>122,'CA'=>129,'US'=>136,
 // Africa
 'BI'=>42,'SS'=>44,'CF'=>45,'MG'=>46,'MZ'=>47,'MW'=>48,'SO'=>49,'NE'=>50,'CD'=>51,
 'SD'=>52,'LR'=>53,'ER'=>54,'SL'=>55,'BF'=>56,'GM'=>57,'TD'=>58,'GW'=>59,'UG'=>60,
 'ML'=>61,'RW'=>62,'ET'=>63,'ZM'=>64,'TZ'=>65,'TG'=>66,'LS'=>67,'BJ'=>68,'GN'=>69,
 'SN'=>70,'CM'=>71,'NG'=>72,'KM'=>73,'KE'=>74,'MR'=>75,'GH'=>76,'CG'=>77,'ZW'=>78,
 'CI'=>79,'AO'=>80,'ST'=>81,'SZ'=>82,'EG'=>83,'DJ'=>84,'MA'=>85,'TN'=>86,'NA'=>87,
 'CV'=>88,'DZ'=>89,'GQ'=>91,'ZA'=>92,'LY'=>93,'BW'=>95,'GA'=>96,'MU'=>104,'SC'=>110,
 // Asia
 'AF'=>45,'SY'=>55,'YE'=>58,'KP'=>62,'MM'=>64,'PK'=>67,'NP'=>68,'TJ'=>69,'TL'=>70,
 'LA'=>73,'KG'=>75,'KH'=>76,'IN'=>77,'BD'=>78,'PS'=>79,'UZ'=>80,'LB'=>82,'LK'=>83,
 'BT'=>84,'PH'=>85,'VN'=>86,'JO'=>87,'ID'=>88,'IR'=>89,'MN'=>90,'TM'=>91,'IQ'=>92,
 'TH'=>94,'AZ'=>95,'AM'=>96,'GE'=>97,'MV'=>102,'MY'=>103,'KZ'=>104,'CN'=>105,'OM'=>111,
 'BH'=>118,'TW'=>120,'SA'=>121,'BN'=>122,'KR'=>123,'JP'=>124,'KW'=>125,'AE'=>128,'IL'=>129,
 'SG'=>134,'QA'=>135,
 // Oceania
 'SB'=>72,'PG'=>79,'KI'=>83,'VU'=>85,'FM'=>86,'WS'=>88,'FJ'=>91,'TO'=>92,'TV'=>96,
 'MH'=>97,'PW'=>109,'NR'=>113,'NZ'=>126,'AU'=>131,
];
function kf_scout_fare(array $tier,string $region,string $country): int {
 $regional=$tier['regionFees'][$region];
 return $regional===0?0:max(1,intdiv($regional*KF_SCOUT_COUNTRY_RATES[$country]+50,100));
}
function kf_scout_quotes(array $w): array {
 $tiers=kf_scout_tiers($w);
 $regions=kf_scout_regions();
 foreach($tiers as &$tier){
  $fees=[];
  foreach($regions as $region=>$codes)foreach($codes as $code)$fees[$code]=kf_scout_fare($tier,$region,$code);
  $tier['countryFees']=$fees;
 }
 unset($tier);
 return array_values($tiers);
}
function kf_scout_tiers(array $w=[]): array {
 $tiers=['basic'=>['id'=>'basic','name'=>'Скаут','grade'=>'RED','min'=>0,'max'=>65,'hire'=>250,'fee'=>100,'minDays'=>5,'maxDays'=>7,'count'=>4,'chance'=>75],
 'pro'=>['id'=>'pro','name'=>'Скаут','grade'=>'GREEN','min'=>66,'max'=>85,'hire'=>900,'fee'=>300,'minDays'=>3,'maxDays'=>6,'count'=>3,'chance'=>55],
 'elite'=>['id'=>'elite','name'=>'Скаут','grade'=>'GOLD','min'=>85,'max'=>99,'hire'=>2500,'fee'=>750,'minDays'=>2,'maxDays'=>4,'count'=>2,'chance'=>35]];
 $eco=kf_economy($w);
 foreach(['basic'=>'Basic','pro'=>'Pro','elite'=>'Elite'] as $id=>$name){
  $tiers[$id]['hire']=$eco['scout'.$name.'Hire'];
  $base=$tiers[$id]['fee']=$eco['scout'.$name.'Fee'];
  foreach($eco['scoutRegionRates'] as $region=>$rate){
   // Quote and debit exactly the same integer KC amount, rounded to the nearest KC.
   $tiers[$id]['regionFees'][$region]=$base>0?max(1,intdiv($base*$rate+50,100)):0;
  }
 }
 return $tiers;
}
function kf_scout_label(array $tier): string {return $tier['id']===KF_SCOUT_HIRE_OFFER?$tier['name']:$tier['name'].' · '.$tier['grade'];}
function kf_scout_region(string $country): ?string {foreach(kf_scout_regions() as $region=>$codes)if(in_array($country,$codes,true))return $region;return null;}
function kf_scout_name(string $country,string $region,string $seed): string {
 $names=[
 'BR'=>['Лукас|Габриэл|Рафаэл|Энцо|Матеус','Силва|Сантос|Оливейра|Коста|Рибейро'],
 'AR'=>['Матео|Тьяго|Хоакин|Томас|Лаутаро','Гомес|Молина|Ромеро|Соса|Феррейра'],
 'RU'=>['Александр|Тимур|Артём|Максим|Ильяс','Соколов|Волков|Кузнецов|Магомедов|Савин'],
 'GB'=>['Оливер|Джек|Ноа|Джеймс|Лиам','Смит|Уилсон|Тейлор|Браун|Кларк'],
 'DE'=>['Леон|Феликс|Йонас|Лукас|Эмиль','Мюллер|Шмидт|Фишер|Вебер|Келлер'],
 'FR'=>['Луи|Жюль|Тео|Ноа|Антуан','Дюран|Моро|Лефевр|Лоран|Ришар'],
 'ES'=>['Даниэль|Пабло|Уго|Альваро|Марк','Гарсия|Лопес|Руис|Торрес|Мартин'],
 'IT'=>['Лоренцо|Маттео|Лука|Марко|Андреа','Росси|Конти|Риччи|Марино|Феррари'],
 'JP'=>['Харуто|Рэн|Юто|Такуми|Сота','Танака|Сато|Кобаяси|Ито|Накамура'],
 'KR'=>['Минджун|Джихун|Сону|Минхо|Джину','Ким|Ли|Пак|Чхве|Чон'],
 'TR'=>['Эмир|Арда|Керем|Бурак|Мерт','Йылмаз|Кая|Демир|Челик|Акын'],
 'PT'=>['Диогу|Жуан|Рубен|Тиаго|Андре','Силва|Соареш|Феррейра|Карвалью|Кошта'],
 'NG'=>['Чиди|Виктор|Эмека|Самуэль|Икенна','Океке|Адееми|Балогун|Оби|Уче'],
 'MA'=>['Амир|Юсеф|Амин|Анас|Омар','Бенали|Идрисси|Амрани|Тази|Алауи'],
 'SN'=>['Мамаду|Ибраима|Мусса|Шейх|Абду','Диоп|Ндиайе|Фаль|Сарр|Гейе'],
 'Europe'=>['Леон|Адам|Милан|Никлас|Даниэль|Марк','Норден|Арден|Ларсен|Морель|Вален|Келлер'],
 'SouthAmerica'=>['Матео|Лукас|Диего|Рафаэль|Томас','Ромеро|Перес|Гомес|Сантос|Рамирес'],
 'NorthAmerica'=>['Лиам|Адам|Ноа|Даниэль|Матео','Мартин|Кларк|Рейес|Ривера|Дэвис'],
 'Africa'=>['Амин|Самир|Мусса|Давид|Амир','Диало|Камара|Траоре|Ба|Ндиайе'],
 'Asia'=>['Амир|Адам|Али|Даниэль|Самир','Хан|Рахим|Мир|Карим|Малик'],
 'Oceania'=>['Ноа|Лиам|Джек|Лукас|Оливер','Рид|Уокер|Мартин|Кларк|Уилсон']];
 // Language-specific fictional name pools, keyed by destination; not real player records.
 $local=[
 'BG'=>['Иван|Георги|Димитър|Никола|Петър','Иванов|Петров|Димитров|Колев|Стоянов'],
 'AL XK'=>['Арбен|Бесник|Эрион|Луан','Ходжа|Красничи|Бериша|Гаши'],
 'AT LI'=>['Лукас|Флориан|Тобиас|Феликс','Грубер|Хубер|Штайнер|Вагнер'],
 'BY UA'=>['Андрей|Максим|Алексей|Игорь','Коваленко|Бондаренко|Мельник|Шевченко'],
 'BA HR ME RS'=>['Лука|Марко|Никола|Иван','Петрович|Йованович|Ковач|Марич'],
 'SI'=>['Ян|Лука|Тим|Жан','Новак|Ковач|Краль|Зупан'],
 'CZ SK'=>['Якуб|Томаш|Мартин|Адам','Новак|Свобода|Горак|Коварж'],
 'HU'=>['Бенце|Мате|Адам|Давид','Надь|Ковач|Тот|Сабо'],
 'PL'=>['Якуб|Матеуш|Кацпер|Павел','Ковальский|Новак|Вишневский|Зелиньский'],
 'RO MD'=>['Андрей|Раду|Михай|Виктор','Попеску|Ионеску|Раду|Думитру'],
 'GR CY'=>['Никос|Яннис|Димитрис|Костас','Пападопулос|Георгиу|Николаидис|Димитриу'],
 'DK NO SE'=>['Оскар|Эмиль|Магнус|Виктор','Андерсен|Ларсен|Нильсен|Хансен'],
 'FI'=>['Ээту|Микко|Оливер|Юхо','Корхонен|Ниеминен|Лайне|Хейккинен'],
 'IS'=>['Арон|Бьярни|Эйрик|Йон','Йонссон|Сигурдссон|Гуннарссон|Олафссон'],
 'EE'=>['Мартин|Карл|Расмус|Марк','Тамм|Саар|Каск|Мяги'],
 'LV'=>['Янис|Робертс|Кристапс|Артурс','Берзиньш|Калныньш|Озолс|Лиепа'],
 'LT'=>['Йонас|Лукас|Матас|Томас','Казлаускас|Янкаускас|Петраускас|Вайчюнас'],
 'NL BE'=>['Даан|Лукас|Сем|Йеспер','Де Йонг|Ван Дейк|Янсен|Де Врис'],
 'IE'=>['Шон|Конор|Киан|Лиам','Мёрфи|О’Брайен|Келли|Уолш'],
 'MK'=>['Стефан|Александар|Деян|Горан','Стояновски|Петровски|Трайковски|Илиевски'],
 'MT'=>['Лука|Мэтью|Даниэль|Джозеф','Борг|Камиллери|Фарруджа|Велла'],
 'AD'=>['Марк|Жорди|Пау|Жоан','Пужоль|Рока|Серра|Феррер'],
 'CH LU MC'=>['Леон|Луи|Ноа|Феликс','Мюллер|Мейер|Дюран|Вебер'],
 'SM VA'=>['Лука|Марко|Маттео|Лоренцо','Росси|Риччи|Марино|Конти'],
 'BO CL CO EC PE PY UY VE'=>['Диего|Себастьян|Матео|Хуан|Николас','Рохас|Варгас|Мендоса|Моралес|Перес'],
 'GY'=>['Кейден|Джошуа|Джейден|Райан','Сингх|Уильямс|Персо|Джеймс'],
 'SR'=>['Джейден|Райан|Дамиан|Девин','Пенгель|Ван Дейк|Сингх|Янсен'],
 'MX CR CU DO GT HN NI PA SV'=>['Эмилио|Диего|Хосе|Матео|Карлос','Рамирес|Гонсалес|Рейес|Эрнандес|Моралес'],
 'US CA AU NZ AG BS BB BZ DM GD JM KN LC VC TT'=>['Ноа|Лиам|Джейден|Итан|Оливер','Уильямс|Браун|Джонсон|Тейлор|Уокер'],
 'HT'=>['Жан|Эммануэль|Давид|Кевен','Жозеф|Пьер|Луи|Жан-Батист'],
 'DZ TN LY EG SD SS'=>['Юсеф|Омар|Ахмед|Карим|Мохамед','Мансур|Хасан|Саид|Али|Салем'],
 'AO CV GW MZ ST'=>['Жуан|Мануэл|Паулу|Диогу','Да Силва|Сантуш|Феррейра|Гомеш'],
 'BJ BF CI GN ML NE TG'=>['Мусса|Ибраима|Мамаду|Абду|Исмаэль','Траоре|Кулибали|Диалло|Коне|Камара'],
 'BI RW'=>['Эрик|Жан|Патрик|Эммануэль','Ндагижима|Нийонзима|Хабимана|Мугиша'],
 'CM CF CG CD GA TD'=>['Жан|Давид|Эрик|Эммануэль|Патрик','Мбала|Нгома|Ндонг|Мбонго|Кабила'],
 'DJ KM SO'=>['Абди|Хасан|Омар|Юсуф','Али|Ахмед|Мохамед|Абдуллахи'],
 'ET ER'=>['Абель|Йонас|Самуэль|Давит','Тесфайе|Гебре|Бекеле|Хайле'],
 'KE TZ UG'=>['Брайан|Даниэль|Джозеф|Самуэль','Отиено|Мванги|Мусоке|Мусса'],
 'GH GM LR SL'=>['Кофи|Кваме|Дэвид|Самуэль','Менса|Камара|Джонсон|Корома'],
 'BW LS NA SZ ZA ZM ZW MW'=>['Табо|Сифо|Дэвид|Самуэль','Мокоена|Дламини|Мванза|Ндлову'],
 'MG'=>['Тиери|Фано|Хери|Андри','Ракото|Раманантсоа|Разафи|Рандриа'],
 'MU SC'=>['Адам|Давид|Луи|Раян','Патель|Дюваль|Мишель|Лоран'],
 'MR'=>['Мохамед|Амаду|Омар|Мусса','Ульд Ахмед|Ба|Диалло|Салем'],
 'GQ'=>['Хосе|Даниэль|Мигель|Эмилио','Нсуэ|Обьянг|Ндонг|Овоно'],
 'AM'=>['Арам|Арман|Тигран|Давид','Арутюнян|Петросян|Саркисян|Мкртчян'],
 'AZ'=>['Али|Эльвин|Мурад|Турал','Алиев|Мамедов|Гасанов|Гулиев'],
 'GE'=>['Гиорги|Лука|Леван|Саба','Беридзе|Кобахидзе|Мамедашвили|Гелашвили'],
 'KZ KG'=>['Алихан|Нурлан|Азамат|Данияр','Ахметов|Ибраев|Садыков|Омаров'],
 'UZ TJ TM'=>['Азиз|Фарход|Рустам|Далер','Каримов|Рахимов|Назаров|Юсупов'],
 'BH IQ JO KW OM PS QA SA SY AE YE'=>['Омар|Али|Халид|Юсуф|Ахмед','Аль-Хасан|Аль-Мансур|Аль-Саид|Аль-Карим'],
 'LB'=>['Карим|Эли|Жад|Омар','Хури|Хаддад|Нассер|Хабиб'],
 'IL'=>['Ноам|Ариэль|Эйтан|Омер','Коэн|Леви|Мизрахи|Перец'],
 'IR AF'=>['Амир|Реза|Али|Фарид','Ахмади|Хоссейни|Рахими|Карими'],
 'IN'=>['Арун|Рахул|Аджай|Арджун','Сингх|Шарма|Патель|Кумар'],
 'PK BD'=>['Ахмед|Хасан|Ариф|Имран','Хан|Ахмед|Рахман|Хоссейн'],
 'NP BT'=>['Суман|Радж|Пема|Таши','Тхапа|Шрестха|Дорджи|Вангчук'],
 'LK'=>['Касун|Дилан|Нимал|Равинду','Перера|Сильва|Фернандо|Диссанаяке'],
 'MV'=>['Али|Ахмед|Хасан|Ибрагим','Мохамед|Саид|Насим|Абдулла'],
 'CN TW'=>['Вэй|Цзюнь|Хао|Мин','Ван|Ли|Чжан|Чэнь'],
 'KP'=>['Минсу|Чхоль|Чжун|Джину','Ким|Ли|Пак|Чхве'],
 'MN'=>['Бат|Тэмүүлэн|Энх|Билгүүн','Батбаяр|Энхбаяр|Ганболд|Батсайхан'],
 'VN'=>['Минь|Хюи|Куанг|Дык','Нгуен|Чан|Ле|Фам'],
 'TH'=>['Наттапон|Тира|Китти|Пакорн','Срисук|Чайясит|Вонгса|Суван'],
 'KH'=>['Сокха|Дара|Ванна|Ратана','Сок|Чан|Хенг|Лим'],
 'LA'=>['Кхам|Сомчай|Ван|Сила','Сисават|Пхоммасан|Вонгса|Суван'],
 'MM'=>['Аун|Мин|Тун|Кьяу','Хтет|Вин|Зо|Наинг'],
 'ID MY BN SG'=>['Ариф|Ади|Фарис|Даниш','Хаким|Рахман|Исмаил|Сапутра'],
 'PH'=>['Мигель|Габриэль|Анджело|Даниэль','Сантос|Рейес|Круз|Гарсия'],
 'TL'=>['Жозе|Мануэл|Домингуш|Антониу','Соареш|Гутерриш|Да Кошта|Перейра'],
 'FJ KI MH FM NR PW PG WS SB TO TV VU'=>['Мика|Джошуа|Тава|Даниэль','Туи|Ману|Тама|Рату']
 ];
 foreach($local as $codes=>$pool)if(in_array($country,explode(' ',$codes),true)){$names[$country]=$pool;break;}
 [$first,$last]=$names[$country]??$names[$region];$first=explode('|',$first);$last=explode('|',$last);return $first[kf_rand($seed.'first',count($first))].' '.$last[kf_rand($seed.'last',count($last))];
}
function kf_scout_chance(array $tier,string $country,string $role): int {
 $hot=in_array($country,['BR','AR','FR','ES','DE','GB','PT','NL','IT','BE','UY','HR','NG','SN','MA','JP'],true);
 return max(15,min(90,$tier['chance']+($hot?8:0)-($role!==''?8:0)));
}
function kf_scout_result_count(array $w,array $mission): int {
 $tier=kf_scout_tiers($w)[$mission['tier']];$seed=$w['seed'].'|scout-result|'.$mission['id'];
 $bonus=(int)($mission['recruitScout']['bonus']['findChance']??0);
 if(kf_rand($seed.'success',100)>=min(95,kf_scout_chance($tier,$mission['country'],$mission['role'])+$bonus))return 0;
 return 1+kf_rand($seed.'count',$tier['count']);
}
function kf_scout_count(array $w,string $club,string $tier): int {return max(0,(int)($w['scoutStaff'][$club][$tier]??0));}
function kf_scout_assigned(array $w,string $club,?string $tier,array $missions): int {
 $day=kf_clock($w);return count(array_filter($missions,fn($m)=>$m['club']===$club&&($tier===null||$m['tier']===$tier)&&($m['status']==='active'||($m['startDay']??null)===$day)&&$m['status']!=='cancelled'));
}
const KF_SCOUT_HIRE_OFFER='elite';
const KF_SCOUT_RATING_BANDS=['all'=>[0,99],'red'=>[0,39],'green'=>[40,64],'silver'=>[65,84],'gold'=>[85,99]];
function kf_scout_rating_band(array $v): ?string {
 if(!array_key_exists('ratingBand',$v))return null; // Existing expeditions and approved requests keep their legacy tier.
 $band=$v['ratingBand'];
 if(!is_string($band)||!isset(KF_SCOUT_RATING_BANDS[$band])||($v['tier']??null)!==KF_SCOUT_HIRE_OFFER)throw new DomainException('Выберите диапазон рейтинга в настройках скаута.');
 return $band;
}
function kf_scout_capacity(array $w,string $club): int {
 return array_sum(array_map(fn($id)=>kf_scout_count($w,$club,$id),array_keys(kf_scout_tiers($w))));
}
function kf_scout_slots(array $w,string $club,array $missions): array {
 $staff=kf_scout_capacity($w,$club);
 return ['staff'=>$staff,'free'=>max(0,$staff-kf_scout_assigned($w,$club,null,$missions)),'instant'=>$staff>=2];
}
function kf_scout_hire_new(array &$w,string $club,array $v): void {
 if(($v['tier']??null)!==KF_SCOUT_HIRE_OFFER)throw new DomainException('Выберите скаута в магазине персонала.');
 kf_scout_hire($w,$club,$v);
}
function kf_scout_hire(array &$w,string $club,array $v): void {
 $id=$v['tier']??null;$tiers=kf_scout_tiers($w);if(!is_string($id)||!isset($tiers[$id]))throw new DomainException('Неизвестный скаут.');
 $count=kf_scout_count($w,$club,$id);$quantity=kf_int($v['quantity']??1,1,100);
 if($count&&!array_key_exists('quantity',$v))throw new DomainException('Укажи количество дополнительных скаутов.');
 if($count+$quantity>100)throw new DomainException('Максимум 100 скаутов одного уровня.');
 $price=$tiers[$id]['hire'];if(($v['price']??null)!==$price)throw new DomainException('Цена найма изменилась.');
 kf_spend($w,$club,$price*$quantity,'Найм скаута · '.$tiers[$id]['name'].' × '.$quantity);$w['scoutStaff'][$club][$id]=$count+$quantity;kf_staff_scout_sync($w,$club,$id);
 if(kf_scout_instant($w,$club,$id))kf_scout_tick($w,time());
}
function kf_scout_generate(array $w,array $mission): array {
 $tier=kf_scout_tiers($w)[$mission['tier']];[$min,$max]=KF_SCOUT_RATING_BANDS[$mission['ratingBand']??'']??[$tier['min'],$tier['max']];$out=[];$count=kf_scout_result_count($w,$mission);if(!empty($mission['chooseTerm'])||kf_scout_full($w,$mission['club']))$count=max(1,$count);
 for($i=0;$i<$count;$i++){
  $pid='scout-'.$mission['id'].'-'.$i;$seed=$w['seed'].'|'.$pid;$role=$mission['role']?:['ВРТ','ЗАЩ','ПЗ','НАП'][kf_rand($seed.'role',4)];
  $rating=$min+kf_rand($seed.'rating',$max-$min+1);$potential=min(99,$rating+5+kf_rand($seed.'potential',19));
  $main=['ВРТ'=>['keeping','defense'],'ЗАЩ'=>['defense','pace','stamina'],'ПЗ'=>['passing','dribbling','stamina'],'НАП'=>['attack','pace','dribbling']][$role];$skills=[];
  foreach(['attack','defense','passing','dribbling','pace','stamina','keeping'] as $k)$skills[$k]=in_array($k,$main,true)?$rating:max(0,min($potential,$rating-5-kf_rand($seed.$k,20)));
  $p=['id'=>$pid,'name'=>kf_scout_name($mission['country'],$mission['region'],$seed),'country'=>$mission['country'],'position'=>$role,'age'=>14+kf_rand($seed.'age',!empty($mission['chooseTerm'])?3:5),'rating'=>$rating,'potential'=>$potential,'skills'=>$skills,'scouted'=>true];
  $p['potential']=min(99,$potential+(int)($mission['recruitScout']['bonus']['potential']??0));
  $out[]=['player'=>$p,'price'=>max(10,(int)ceil((20+$rating*$rating*.085+($potential-$rating)*2)/5)*5),'signed'=>false];
 }return $out;
}
function kf_scout_send(array &$w,string $uid,string $club,array $v,int $now): void {
 $tier=$v['tier']??null;$country=$v['country']??null;$role=$v['role']??'';$tiers=kf_scout_tiers($w);
 if(!is_string($tier)||!isset($tiers[$tier])||!is_string($country)||!($region=kf_scout_region($country))||!in_array($role,['','ВРТ','ЗАЩ','ПЗ','НАП'],true))throw new DomainException('Выбери скаута, страну и амплуа.');
 $band=kf_scout_rating_band($v);$modern=$band!==null;$config=$tiers[$tier];
 if(($modern?kf_scout_capacity($w,$club):kf_scout_count($w,$club,$tier))===0)throw new DomainException('Сначала найми скаута.');
 $fee=kf_scout_fare($config,$region,$country);
 if(($v['price']??null)!==$fee)throw new DomainException('Стоимость поездки изменилась. Открой раздел «Скауты» заново. Деньги не списаны.');
 $owner=kf_scout_owner($w,$uid,$club);$missions=$w['scoutMissions'][$owner]??[];$start=kf_clock($w);
 $slots=kf_scout_slots($w,$club,$missions);
 if(!$slots['free']||(!$modern&&kf_scout_assigned($w,$club,$tier,$missions)>=kf_scout_count($w,$club,$tier)))throw new DomainException('Все скауты уже заняты. Найми дополнительных специалистов.');
 if(count(kf_youth_roster($w,$club))+kf_loan_reserved($w,$club,true)>=30)throw new DomainException('В U19 нет свободных мест.');
 kf_spend($w,$club,$fee,'Скаут · '.$config['name'].' · '.$country);$id=bin2hex(random_bytes(12));
 $instant=$modern?$slots['instant']:kf_scout_instant($w,$club,$tier);$days=$instant?0:$config['minDays']+kf_rand($w['seed'].'|'.$id.'duration',$config['maxDays']-$config['minDays']+1);
 $missions[$id]=['id'=>$id,'club'=>$club,'tier'=>$tier,'country'=>$country,'region'=>$region,'role'=>$role,'fee'=>$fee,'created'=>$now,'startDay'=>$start,'dueDay'=>$start+$days,'status'=>'active','players'=>[],'chooseTerm'=>true];
 if($modern)$missions[$id]['ratingBand']=$band;
 $worker=kf_staff_scout_depart($w,$club,array_diff_key($missions,[$id=>true]),$modern?null:$tier);
 if($worker!==null)$missions[$id]['recruitScout']=$worker;
 while(count($missions)>18){$drop=null;foreach($missions as $key=>$m)if($m['status']!=='active'&&($m['startDay']??null)!==$start&&empty($m['players'])){$drop=$key;break;}if($drop===null)break;unset($missions[$drop]);}
 $w['scoutMissions'][$owner]=$missions;
 if($instant)kf_scout_tick($w,$now);
}
function kf_scout_instant(array $w,string $club,string $tier): bool {
 return kf_scout_count($w,$club,$tier)>=2||kf_scout_full($w,$club);
}
function kf_scout_full(array $w,string $club): bool {
 foreach(kf_scout_tiers($w) as $tier=>$config)if(empty($w['scoutStaff'][$club][$tier]))return false;
 return true;
}
function kf_scout_owner(array $w,string $uid,string $club): string {
 $owner=$w['clubs'][$club]['owner']??null;
 if($owner===null||kf_mine($w,$uid)!==$club)throw new DomainException('Отчёт недоступен.');
 return (string)$owner;
}
function kf_scout_contract_options(int $base): array {
 return array_map(fn($seasons)=>['seasons'=>$seasons,'price'=>(int)ceil($base*(100+60*($seasons-1))/100)], [1,2,3]);
}
function kf_scout_contract_accepts(array $w,string $club,array $p,int $seasons): bool {
 $seed=$w['seed'].'|scout-contract|'.$p['id'];
 $preferred=1+kf_rand($seed.'term',3);
 $reputation=min(18,intdiv((int)($w['clubXP'][$club]??0),70));
 $chance=max(15,min(95,83-6*($w['clubs'][$club]['level']-1)-max(0,$p['rating']-80)+$reputation+kf_manager_negotiation_bonus($w,$club)-16*abs($seasons-$preferred)));
 return kf_rand($seed.'|'.$club.'decision',100)<$chance;
}
function kf_scout_mail(array &$w,string $club,string $key,string $title,string $text,string $mission,?string $player=null): void {
 $ids=[$w['clubs'][$club]['owner'],...array_column($w['employees'][$club]??[],'uid')];
 foreach(array_unique($ids) as $uid){
  if($uid===null)continue;$uid=(string)$uid;kf_manager_ensure($w,$uid);
  kf_manager_mail($w,$uid,$key,$title,$text,['scoutMission'=>$mission,'scoutPlayer'=>$player]);
 }
}
function kf_scout_terms(array $w,string $club,array $p,int $price): array {
 $seed=$w['seed'].'|'.$club.'|'.$p['id'].'|contract';$level=(int)$w['clubs'][$club]['level'];$xp=(int)($w['clubXP'][$club]??0);
 $risk=max(5,min(35,8+max(0,$level-2)*4+max(0,$p['rating']-75)-intdiv($xp,100)));
 $roll=kf_rand($seed,100);$premium=100+25+kf_rand($seed.'premium',51);
 if($roll<$risk)return ['state'=>'refused','price'=>$price];
 if($roll<$risk+30)return ['state'=>'consider','price'=>$price];
 if($roll<$risk+60)return ['state'=>'premium','price'=>(int)ceil($price*$premium/500)*5];
 return ['state'=>'accepted','price'=>$price];
}
function kf_scout_contact(array &$w,string $uid,string $club,array $v): void {
 $key=$v['mission']??null;$pid=$v['player']??null;if(!is_string($key)||!is_string($pid))throw new DomainException('Некорректный запрос.');
 $owner=kf_scout_owner($w,$uid,$club);$m=$w['scoutMissions'][$owner][$key]??null;if(!$m||$m['club']!==$club||$m['status']!=='ready')throw new DomainException('Отчёт недоступен.');
 foreach($m['players'] as $i=>$x)if($x['player']['id']===$pid){
  $terms=$x['terms']??[];
  if(!empty($m['chooseTerm'])){
   if($x['signed']||!in_array($terms['state']??'new',['new','refused'],true))throw new DomainException('Переговоры уже начаты или завершены.');
   $seasons=kf_int($v['seasons']??null,1,3);
   if(in_array($seasons,$terms['rejected']??[],true))throw new DomainException('Игрок уже отклонил этот срок.');
   $price=kf_scout_contract_options($x['price'])[$seasons-1]['price'];
   if(($v['price']??null)!==$price)throw new DomainException('Условия предложения изменились.');
   if(kf_user_role($w,$club,$uid)!=='coach'&&kf_balance($w,$club)<$price)throw new DomainException('Недостаточно KC.');
   $terms=['state'=>'waiting','price'=>$price,'seasons'=>$seasons,'rejected'=>$terms['rejected']??[]];
  }elseif($x['signed']||($terms['state']??'')!=='consider')throw new DomainException('Переговоры уже начаты или завершены.');
  $terms['state']='waiting';
  $terms['replyDay']=kf_clock($w)+2+kf_rand($w['seed'].'|'.$pid.'replyDays',2);
  $w['scoutMissions'][$owner][$key]['players'][$i]['terms']=$terms;return;
 }throw new DomainException('Игрок не найден.');
}
/* Keep expedition metadata (including startDay for the daily dispatch limit),
 * but remove resolved candidates from the working report. */
function kf_scout_prune_report(array &$m): bool {
 $players=$m['players']??[];
 $active=array_values(array_filter($players,fn($x)=>empty($x['signed'])&&($x['terms']['state']??'')!=='declined'));
 $removed=count($players)-count($active);
 if(!$removed)return false;
 $m['players']=$active;$m['resolvedCount']=(int)($m['resolvedCount']??0)+$removed;return true;
}
function kf_scout_remove_candidate(array &$m,int $index): void {
 unset($m['players'][$index]);$m['players']=array_values($m['players']);$m['resolvedCount']=(int)($m['resolvedCount']??0)+1;
}
function kf_scout_tick(array &$w,int $now): bool {
 $changed=false;foreach($w['scoutMissions']??[] as $uid=>$missions)foreach($missions as $key=>$m){
  if($m['status']==='ready'){
   if(kf_scout_prune_report($w['scoutMissions'][$uid][$key])){$m=$w['scoutMissions'][$uid][$key];$changed=true;}
   foreach($m['players'] as $i=>$x){if($x['signed'])continue;
    if(!isset($x['terms'])){$w['scoutMissions'][$uid][$key]['players'][$i]['terms']=kf_scout_terms($w,$m['club'],$x['player'],$x['price']);$changed=true;continue;}
    if($x['terms']['state']==='waiting'&&$x['terms']['replyDay']<=kf_clock($w)){
     $terms=$x['terms'];$p=$x['player'];
     if(!empty($m['chooseTerm'])){
      $seasons=$terms['seasons'];$terms['state']=kf_scout_contract_accepts($w,$m['club'],$p,$seasons)?'accepted':'refused';
      if($terms['state']==='refused')$terms['rejected'][]=$seasons;
     }else{
      $roll=kf_rand($w['seed'].'|'.$p['id'].'reply',100);$terms['state']=$roll<25?'refused':($roll<65?'premium':'accepted');
      if($terms['state']==='premium')$terms['price']=(int)ceil($x['price']*(125+kf_rand($p['id'].'premium',51))/500)*5;
     }
     unset($terms['replyDay']);$w['scoutMissions'][$uid][$key]['players'][$i]['terms']=$terms;$changed=true;
     $response=['accepted'=>'Готов подписать контракт','premium'=>'Требует повышенную сумму','refused'=>'Отклонил предложение'][$terms['state']];
     kf_scout_mail($w,$m['club'],'scout-reply-'.$p['id'].'-'.($terms['seasons']??0),'Ответ футболиста',$p['name'].' · '.$response,$key,$p['id']);
    }
   }continue;
  }
  if($m['status']!=='active'||(!kf_scout_instant($w,$m['club'],$m['tier'])&&(isset($m['dueDay'])?$m['dueDay']>kf_clock($w):($m['until']??0)>$now)))continue;
  if(kf_mine($w,(string)$uid)!==$m['club']){$w['scoutMissions'][$uid][$key]['status']='cancelled';$changed=true;continue;}
  $players=kf_scout_generate($w,$m);foreach($players as &$x)$x['terms']=!empty($m['chooseTerm'])?['state'=>'new']:kf_scout_terms($w,$m['club'],$x['player'],$x['price']);unset($x);$w['scoutMissions'][$uid][$key]['players']=$players;$w['scoutMissions'][$uid][$key]['status']='ready';$changed=true;
  kf_staff_scout_report($w,$m);
  $names=array_map(fn($x)=>$x['player']['name'].' · '.$x['player']['age'].' лет',$players);
  $title=$players&&!empty($m['chooseTerm'])?'Скаут нашёл молодого футболиста':'Скаутский отчёт готов';
  kf_scout_mail($w,$m['club'],'scout-'.$key,$title,$players?implode("\n",$names):'Подходящие игроки не найдены.',$key);
 }return $changed;
}
function kf_scout_decline(array &$w,string $uid,string $club,array $v): void {
 $id=$v['mission']??null;$pid=$v['player']??null;
 if(!is_string($id)||!is_string($pid))throw new DomainException('Укажи кандидата из отчёта.');
 $owner=kf_scout_owner($w,$uid,$club);$mission=$w['scoutMissions'][$owner][$id]??null;
 if(!$mission||$mission['club']!==$club||$mission['status']!=='ready')throw new DomainException('Отчёт недоступен.');
 foreach($mission['players'] as $i=>$row)if($row['player']['id']===$pid){
  if(!empty($row['signed']))throw new DomainException('Контракт уже подписан.');
  kf_scout_remove_candidate($w['scoutMissions'][$owner][$id],$i);
  kf_scout_read_candidate($w,$club,$id,$pid,empty($w['scoutMissions'][$owner][$id]['players']));
  foreach($w['pendingContracts'][$club]??[] as $key=>$q)if($q['action']==='scout-sign'&&($q['data']['mission']??null)===$id&&($q['player']??null)===$pid&&kf_contract_active($q))kf_contract_close($w,$club,$key,'declined');
  return;
 }
 throw new DomainException('Игрок не найден.');
}
function kf_scout_sign(array &$w,string $uid,string $club,array $v): void {
 $key=$v['mission']??null;$pid=$v['player']??null;if(!is_string($key)||!is_string($pid)||kf_club_live($w,$club))throw new DomainException('Подписание недоступно.');
 $owner=kf_scout_owner($w,$uid,$club);$m=$w['scoutMissions'][$owner][$key]??null;if(!$m||$m['club']!==$club||$m['status']!=='ready')throw new DomainException('Отчёт недоступен.');
 $ps=kf_youth_roster($w,$club);if(count($ps)+kf_loan_reserved($w,$club,true)>=30)throw new DomainException('В U19 максимум 30 игроков.');
 foreach($m['players'] as $i=>$x)if($x['player']['id']===$pid){
  $terms=$x['terms']??kf_scout_terms($w,$club,$x['player'],$x['price']);if(!in_array($terms['state'],['accepted','premium'],true))throw new DomainException('Игрок пока не согласен на переход.');$price=$terms['price'];if($x['signed']||($v['price']??null)!==$price||in_array($pid,array_column($ps,'id'),true)||in_array($pid,array_column(kf_roster($w,$club),'id'),true))throw new DomainException('Игрок уже подписан или цена изменилась.');
  $p=$x['player'];
  if(!empty($m['chooseTerm'])){
   if(($v['seasons']??null)!==($terms['seasons']??null)||!isset($terms['seasons']))throw new DomainException('Выбран другой срок контракта.');
   $p['scoutContract']=['seasons'=>$terms['seasons'],'untilSeason'=>$w['season']+$terms['seasons']];
  }
  kf_spend($w,$club,$price,'Подписание U19 · '.$p['name']);$p['number']=max([0,...array_column($ps,'number')])+1;$ps[]=$p;kf_save_roster($w,$club,$ps,true);kf_scout_remove_candidate($w['scoutMissions'][$owner][$key],$i);kf_scout_read_candidate($w,$club,$key,$pid,empty($w['scoutMissions'][$owner][$key]['players']));kf_market_history($w,$p,null,$club,$price,'scout');return;
 }throw new DomainException('Игрок не найден в отчёте.');
}

/* A season is one simulated year. U19 accepts ages up to and including 20.
   Graduates are held outside the playable squad until the manager decides. */
function kf_youth_replacement(array $w,string $club,array $old): array {
 $p=$old;$p['id']='academy-'.substr(hash('sha256',$w['seed'].'|'.$club.'|'.$w['season'].'|'.$old['id']),0,32);
 $seed=$p['id'];$country=kf_player_country($old);$p['country']=$country;$p['name']=kf_scout_name($country,kf_scout_region($country)??'Europe',$seed);
 $p['age']=16+kf_rand($seed.'age',3);$p['rating']=25+(5-$w['clubs'][$club]['level'])*7+kf_rand($seed.'rating',15);
 $p['potential']=min(99,$p['rating']+10+kf_rand($seed.'pot',20));$p['skills']=[];
 foreach(KF_TRAIN_SKILLS as $skill)$p['skills'][$skill]=$skill==='keeping'&&$p['position']!=='ВРТ'?10:max(8,min($p['potential'],$p['rating']+kf_rand($seed.$skill,9)-4));
 $p['rating']=kf_roster_rating($p);unset($p['scoutContract'],$p['scouted'],$p['famous'],$p['annualTalent'],$p['countryName']);return $p;
}
function kf_youth_age_transition(array &$w,bool $age): bool {
 $changed=false;
 foreach($w['clubs'] as $id=>$club){
  if(!empty($club['retired']))continue;
  $ps=kf_youth_roster($w,$id);$dirty=$age;
  foreach($ps as $i=>$p){
   if($age)$p['age']++;
   if($age&&($p['scoutContract']['untilSeason']??PHP_INT_MAX)<=$w['season']){
    unset($p['scoutContract']);$w['releasedScouts'][$p['id']]=$p;
    $ps[$i]=kf_youth_replacement($w,$id,$p);
    kf_invalidate_line($w,$id,$p['id'],true);
    kf_calendar_mail($w,$id,'scout-contract-end-'.$p['id'],'Контракт U19 завершён',$p['name'].' вышел на рынок свободных агентов.');
    continue;
   }
   if($p['age']<=20){$ps[$i]=$p;continue;}
   $dirty=true;$uid=$club['owner'];
   if($uid!==null){
    $w['youthGraduates'][$id][$p['id']]=$p;kf_manager_ensure($w,$uid);
    kf_manager_mail($w,$uid,'graduate-'.$p['id'],'Выпускник академии: '.$p['name'],'Футболисту исполнилось '.$p['age'].' лет. Подпиши контракт с основой или продай игрока.');
   }else{
    $main=kf_roster($w,$id);
    
    $same=array_filter($main,fn($q)=>$q['position']===$p['position']);
    $needed=count($same)<['ВРТ'=>2,'ЗАЩ'=>6,'ПЗ'=>6,'НАП'=>3][$p['position']];
    $promising=$p['potential']>=kf_lineup_rating($w,$id)+3;
    if(count($main)+kf_loan_reserved($w,$id)<26&&($needed||$promising||count($main)<22)&&!in_array($p['id'],array_column($main,'id'),true)){$p['number']=max([0,...array_column($main,'number')])+1;$main[]=$p;kf_save_roster($w,$id,$main);}
   }
   $replacement=kf_youth_replacement($w,$id,$p);$replacement['number']=$ps[$i]['number'];$ps[$i]=$replacement;kf_invalidate_line($w,$id,$p['id'],true);
  }
  if($dirty){kf_save_roster($w,$id,$ps,true);$changed=true;}
 }return $changed;
}
function kf_youth_graduate_offers(array $w,string $club,array $p): array {
 $out=[];$base=kf_transfer_quote($p,$w);
 foreach($w['clubs'] as $id=>$c){
  if($id===$club||$c['owner']!==null||kf_club_live($w,$id))continue;
  $ps=kf_roster($w,$id);if(count($ps)+kf_loan_reserved($w,$id)>=30||in_array($p['id'],array_column($ps,'id'),true))continue;
  $interest=kf_player_interest($w,$id,$p,$club);if($interest['status']==='refused')continue;
  $price=kf_interest_price($base,$interest);if(kf_balance($w,$id)<$price)continue;
  $out[]=['club'=>$id,'price'=>$price,'need'=>count(array_filter($ps,fn($q)=>$q['position']===$p['position']))];
 }
 usort($out,fn($a,$b)=>$a['need']<=>$b['need']?:$b['price']<=>$a['price']?:strcmp($a['club'],$b['club']));return array_slice($out,0,3);
}
function kf_youth_graduate_public(array $w,string $id): array {
 $out=[];foreach($w['youthGraduates'][$id]??[] as $p)$out[]=['player'=>$p,'offers'=>kf_club_live($w,$id)?[]:kf_youth_graduate_offers($w,$id,$p)];return $out;
}
function kf_youth_graduate_decide(array &$w,string $id,array $v): void {
 $pid=$v['player']??null;$mode=$v['mode']??null;
 if(!is_string($pid)||!in_array($mode,['contract','sale'],true)||kf_club_live($w,$id))throw new DomainException('Решение недоступно во время матча.');
 $p=$w['youthGraduates'][$id][$pid]??null;if(!$p)throw new DomainException('Решение по футболисту уже принято.');
 $to=$id;$price=0;
 if($mode==='sale'){
  $to=$v['club']??null;$offer=null;foreach(kf_youth_graduate_offers($w,$id,$p) as $o)if($o['club']===$to)$offer=$o;
  if(!$offer||($v['price']??null)!==$offer['price'])throw new DomainException('Предложение изменилось. Обнови страницу.');$price=$offer['price'];
 }
 $main=kf_roster($w,$to);if(count($main)+kf_loan_reserved($w,$to)>=30||in_array($pid,array_column($main,'id'),true))throw new DomainException('В основной команде нет места.');
 if($mode==='sale'){kf_spend($w,$to,$price,'Выпускник академии · '.$p['name']);$w['wallets'][$id]=kf_balance($w,$id)+$price;kf_market_history($w,$p,$id,$to,$price,'sale');kf_audit($w,'transfer-sale',$id,$p['name'],$price);}
 $p['number']=max([0,...array_column($main,'number')])+1;$main[]=$p;kf_save_roster($w,$to,$main);
 unset($w['youthGraduates'][$id][$pid]);kf_audit($w,'youth-graduate',$id,$p['name'].' · '.$mode);
}

function kf_youth_promote(array &$w,string $club,array $v): void {kf_squad_move($w,$club,$v,false);}
function kf_squad_move(array &$w,string $club,array $v,bool $toYouth): void {
 $pid=$v['player']??null;
 if(!is_string($pid)||($v['club']??$club)!==$club)throw new DomainException('Открой текущий состав своего клуба.');
 if(kf_club_live($w,$club))throw new DomainException('Дождись окончания матча, чтобы перевести игрока.');
 $source=$toYouth?kf_roster($w,$club):kf_youth_roster($w,$club);
 $target=$toYouth?kf_youth_roster($w,$club):kf_roster($w,$club);
 $matches=array_keys(array_column($source,'id'),$pid,true);
 if(count($matches)!==1||in_array($pid,array_column($target,'id'),true))throw new DomainException('Состав уже изменился. Открой его заново и проверь обе команды.');
 $i=$matches[0];$p=$source[$i];
 if($toYouth&&$p['age']>=20)throw new DomainException('Из основы в U19 можно перевести футболиста младше 20 лет.');
 if(kf_loaned($w,$pid))throw new DomainException('Арендованного футболиста нельзя переводить между командами.');
 if(kf_market_locked($w,$pid))throw new DomainException('Футболист участвует в трансфере. Дождись завершения сделки или сними объявление.');
 if(count($target)+kf_loan_reserved($w,$club,$toYouth)>=30)throw new DomainException($toYouth?'В U19 уже 30 футболистов.':'В основе нет места с учётом игроков, которые вернутся из аренды.');
 $team=$toYouth?'основе':'U19';
 if(count($source)<=18)throw new DomainException("В $team должно остаться не менее 18 футболистов.");
 if(!kf_can_sell($source,$p))throw new DomainException("В $team нужно сохранить минимум игроков по позициям. ВРТ 1, ЗАЩ 4, ПЗ 4, НАП 2.");
 $numbers=array_column($target,'number');
 if(in_array($p['number'],$numbers,true)){
  $available=array_diff(range(1,99),$numbers);$p['number']=min($available);
 }
 array_splice($source,$i,1);
 // Keep the other ten starters and every tactical setting. Never move a player into the other team's saved XI.
 $key=$toYouth?'tactics':'youthTactics';$cfg=$w[$key][$club]??[];$line=$cfg['lineup']??[];
 $slot=array_search($pid,$line,true);
 if($slot!==false){
  $role=kf_formation_roles($cfg['formation']??'4-4-2')[$slot]??$p['position'];
  $pool=array_values(array_filter($source,fn($q)=>!in_array($q['id'],$line,true)&&kf_match_available($w,$club,$q['id'])));
  usort($pool,fn($a,$b)=>(($b['position']===$role)<=>($a['position']===$role))?:(kf_position_rating($b,$role)<=>kf_position_rating($a,$role))?:($a['number']<=>$b['number']));
  if($pool)$line[$slot]=$pool[0]['id'];else $line=[];
  $w[$key][$club]['lineup']=$line;
 }
 $target[]=$p;
 kf_save_roster($w,$club,$source,!$toYouth);
 kf_save_roster($w,$club,$target,$toYouth);
 kf_audit($w,$toYouth?'youth-return':'youth-promotion',$club,$p['name']);
}
function kf_scout_public(array $w,?string $uid): array {
 $club=kf_mine($w,$uid);if(!$club)return [];
 $owner=kf_scout_owner($w,$uid,$club);
 $missions=array_values(array_filter($w['scoutMissions'][$owner]??[],fn($m)=>$m['club']===$club&&$m['status']!=='cancelled'));
 foreach($missions as &$mission){kf_scout_prune_report($mission);unset($mission['recruitScout']);foreach($mission['players']??[] as $i=>$candidate){$candidate['aggression']=kf_aggression($candidate);if(!empty($mission['chooseTerm']))$candidate['contractOptions']=kf_scout_contract_options($candidate['price']);$mission['players'][$i]=$candidate;}}
 unset($mission,$candidate);
 return ['tiers'=>kf_scout_quotes($w),'hireOffer'=>KF_SCOUT_HIRE_OFFER,'ratingBands'=>KF_SCOUT_RATING_BANDS,'slots'=>kf_scout_slots($w,$club,$missions),'hired'=>array_keys(array_filter($w['scoutStaff'][$club]??[])),'hiredCounts'=>array_map(fn($n)=>max(0,(int)$n),$w['scoutStaff'][$club]??[]),'instant'=>kf_scout_full($w,$club),'regions'=>kf_scout_regions(),'missions'=>$missions,'day'=>kf_clock($w),'serverTime'=>time()];
}

function kf_market_scout(array &$w,string $uid,string $id,array $v): void {
 $role=$v['role']??'';if(!in_array($role,['','ВРТ','ЗАЩ','ПЗ','НАП'],true))throw new DomainException('Неверное амплуа.');
 $budget=kf_int($v['budget']??null,50,1000000);$age=kf_int($v['age']??null,18,35);
 $items=array_merge(kf_market_catalog($w,$id,'buy',10),kf_market_catalog($w,$id,'world',10));
 $items=array_values(array_filter($items,fn($x)=>($x['available']??true)&&$x['price']<=$budget&&$x['player']['age']<=$age&&(!$role||$x['player']['position']===$role)));
 usort($items,fn($a,$b)=>($b['player']['potential']*2+$b['player']['rating']-$b['price']/100)<=>($a['player']['potential']*2+$a['player']['rating']-$a['price']/100));
 $w['marketScouts'][$uid]=['club'=>$id,'clock'=>kf_clock($w),'role'=>$role,'budget'=>$budget,'age'=>$age,'items'=>array_slice(array_column(array_column($items,'player'),'id'),0,12)];
}
/* A loan is a live registration, not a completed sale listing. Older loans
 * recover their original duration from the matching transfer history. */
function kf_loans_public(array $w,string $id): array {
 $out=[];$day=kf_clock($w);
 foreach($w['playerLoans']??[] as $l){
  if($l['from']!==$id&&$l['to']!==$id)continue;
  $start=$l['startDay']??null;$term=$l['term']??null;
  if($start===null)foreach(array_reverse($w['transferHistory']??[]) as $e){
   if(($e['type']??'')==='loan'&&$e['player']===$l['player']&&$e['from']===$l['from']&&$e['to']===$l['to']&&in_array($l['until']-$e['clock'],[5,10,15],true)){$start=$e['clock'];break;}
  }
  if($start===null)foreach(array_reverse($w['outgoingListings']??[]) as $listing){
   if($listing['status']==='completed'&&$listing['mode']==='loan'&&$listing['seller']===$l['from']&&$listing['player']['id']===$l['player']&&($listing['winner']['club']??null)===$l['to']&&isset($listing['winner']['day'])&&$listing['winner']['day']+$listing['term']===$l['until']){$start=$listing['winner']['day'];break;}
  }
  $term=$term??($start!==null?$l['until']-$start:null);
  $l['startDay']=$start;$l['term']=$term;$l['remainingDays']=max(0,$l['until']-$day);
  foreach(kf_roster($w,$l['to']) as $p)if($p['id']===$l['player']){$l['playerData']=kf_player_nationality($p)+['fatigue'=>kf_fatigue($w,$p['id'])];break;}
  $out[]=$l;
 }
 return $out;
}
function kf_market_public(array $w,?string $uid): array {
 $id=kf_mine($w,$uid);if(!$id)return [];
 return ['counters'=>kf_market_counters($w,$id),'humanListings'=>kf_human_listing_public($w,$id),'outgoing'=>array_values(array_filter($w['outgoingListings']??[],fn($l)=>$l['seller']===$id&&$l['status']==='open')),'stars'=>array_keys($w['marketStars'][$uid]??[]),'scout'=>($w['marketScouts'][$uid]['club']??null)===$id?$w['marketScouts'][$uid]:null,'auctions'=>array_values(array_map(function($a){$a['player']=kf_player_nationality($a['player']);return $a;},array_filter($w['marketAuctions']??[],fn($a)=>$a['status']==='open'||$a['seller']===$id||$a['bidder']===$id))),'exchanges'=>array_values(array_filter($w['marketExchanges']??[],fn($o)=>$o['from']===$id||$o['to']===$id))];
}

function kf_transfer_quote(array $p,?array $w=null): int {return max(50,(int)floor(($p['rating']*$p['rating']-1000)*kf_economy($w??[])['transferPercent']/100));}
function kf_quick_sale_allowed(array $w,string $club,string $uid): bool {
 return in_array(kf_user_role($w,$club,$uid),['manager','president'],true)&&kf_specialty_level($w['managers'][$uid]??[],'manager')>=2;
}
function kf_quick_sale_price(array $w,array $p): int {return max(1,(int)floor(kf_transfer_quote($p,$w)*.10));}
function kf_quick_sale(array &$w,string $club,string $uid,array $v): void {
 if(!kf_quick_sale_allowed($w,$club,$uid))throw new DomainException('Быстрая продажа доступна менеджеру со 2 уровня.');
 $pid=$v['player']??null;if(!is_string($pid)||($v['confirm']??null)!==true)throw new DomainException('Подтверди быструю продажу.');
 $youth=kf_outgoing_youth($w,$club,$pid);$p=kf_outgoing_available($w,$club,$pid);$price=kf_quick_sale_price($w,$p);
 if(($v['price']??null)!==$price)throw new DomainException('Цена изменилась. Открой карточку заново.');
 $active=kf_active_roster($w,$club);
 if(in_array($pid,array_column($active,'id'),true)&&!kf_can_sell($active,$p))throw new DomainException('Сохрани минимум футболистов в основной команде.');
 $w['releasedScouts'][$pid]=$p;
 kf_save_roster($w,$club,array_values(array_filter(($youth?kf_youth_roster($w,$club):kf_roster($w,$club)),fn($q)=>$q['id']!==$pid)),$youth);
 if(isset($w['reserveSelection'][$club]))$w['reserveSelection'][$club]=array_values(array_diff($w['reserveSelection'][$club],[$pid]));
 $w['wallets'][$club]=kf_balance($w,$club)+$price;
 kf_invalidate_line($w,$club,$pid,$youth);kf_market_history($w,$p,$club,null,$price,'quick-sale');kf_audit($w,'quick-sale',$club,$p['name'],$price);
 foreach($w['transferOffers']??[] as $key=>$o)if($o['player']===$pid&&$o['status']==='pending')$w['transferOffers'][$key]['status']='closed';
}
function kf_can_sell(array $ps,array $p): bool {return count($ps)>18&&count(array_filter($ps,fn($q)=>$q['position']===$p['position']))>['ВРТ'=>1,'ЗАЩ'=>4,'ПЗ'=>4,'НАП'=>2][$p['position']];}
function kf_club_live(array $w,string $id,?bool $youth=null): bool {
 $slots=$youth===null?['event','youthEvent']:[$youth?'youthEvent':'event'];
 foreach($slots as $slot)foreach($w[$slot]['matches']??[] as $m){
  if($m['hg']===null&&isset($m['live'])&&($m['home']===$id||$m['away']===$id))return true;
 }
 return false;
}
function kf_transfer_move(array &$w,string $buyer,string $seller,string $pid,int $price,bool $youth=false): void {if($buyer===$seller||!isset($w['clubs'][$buyer],$w['clubs'][$seller])||!empty($w['clubs'][$buyer]['retired'])||!empty($w['clubs'][$seller]['retired'])||kf_club_live($w,$buyer)||kf_club_live($w,$seller))throw new DomainException('Некорректные клубы.');$from=$youth?kf_youth_roster($w,$seller):kf_roster($w,$seller);$to=kf_roster($w,$buyer);$p=null;foreach($from as $q)if($q['id']===$pid){$p=$q;break;}if(!$p||kf_market_locked($w,$pid)||kf_loaned($w,$pid)||!kf_can_sell($from,$p)||kf_injured($w,$seller,$pid)||count($to)+kf_loan_reserved($w,$buyer)>=30||in_array($pid,array_column($to,'id'),true))throw new DomainException('Переход недоступен: состав или состояние игрока изменились.');kf_spend($w,$buyer,$price,'Покупка · '.$p['name']);$w['wallets'][$seller]=kf_balance($w,$seller)+$price;kf_audit($w,'transfer-sale',$seller,$p['name'],$price);$p['number']=max(array_column($to,'number'))+1;kf_save_roster($w,$seller,array_filter($from,fn($q)=>$q['id']!==$pid),$youth);$to[]=$p;kf_save_roster($w,$buyer,$to);kf_invalidate_line($w,$seller,$pid,$youth);$w['transferHistory'][]=['player'=>$pid,'name'=>$p['name'],'country'=>kf_player_country($p),'from'=>$seller,'to'=>$buyer,'price'=>$price,'clock'=>kf_clock($w)];$w['transferHistory']=array_slice($w['transferHistory'],-500);foreach($w['transferOffers']??[] as $key=>$offer)if($offer['player']===$pid&&$offer['status']==='pending')$w['transferOffers'][$key]['status']='closed';}
function kf_transfer_request(array &$w,string $uid,array $v): void {$buyer=kf_mine($w,$uid);$seller=$v['seller']??'';$pid=$v['player']??'';if(!$buyer||!is_string($seller)||!is_string($pid)||$buyer===$seller||!isset($w['clubs'][$seller])||!empty($w['clubs'][$seller]['retired']))throw new DomainException('Некорректный трансфер.');$ps=kf_roster($w,$seller);$p=null;foreach($ps as $q)if($q['id']===$pid){$p=$q;break;}if(!$p||kf_market_locked($w,$pid)||kf_loaned($w,$pid)||!kf_can_sell($ps,$p)||kf_injured($w,$seller,$pid))throw new DomainException('Игрок недоступен для продажи.');$base=kf_transfer_quote($p,$w);$price=kf_interest_price($base,kf_player_interest($w,$buyer,$p,$seller));if(kf_market_counter($w,$buyer,$pid))throw new DomainException('У игрока есть встречное предложение. Открой раздел «Контракты».');kf_interest_require($w,$buyer,$p,$seller,$price,$base);if(($v['price']??null)!==$price||kf_balance($w,$buyer)<$price||count(kf_roster($w,$buyer))+kf_loan_reserved($w,$buyer)>=30)throw new DomainException('Цена, баланс или состав изменились.');$owner=$w['clubs'][$seller]['owner'];if($owner===null){kf_transfer_move($w,$buyer,$seller,$pid,$price);return;}foreach($w['transferOffers']??[] as $offer)if($offer['buyer']===$buyer&&$offer['player']===$pid&&$offer['status']==='pending')throw new DomainException('Предложение уже отправлено.');$id=bin2hex(random_bytes(12));$w['transferOffers'][$id]=['id'=>$id,'buyer'=>$buyer,'seller'=>$seller,'player'=>$pid,'name'=>$p['name'],'price'=>$price,'status'=>'pending','season'=>$w['season']];kf_manager_ensure($w,$owner);kf_manager_mail($w,$owner,'transfer-'.$id,'Предложение о покупке',$w['clubs'][$buyer]['name'].' · '.$p['name'].' · '.$price.' KC');}
function kf_transfer_reply(array &$w,string $uid,array $v): void {$id=$v['id']??'';$offer=$w['transferOffers'][$id]??null;if(!$offer||$offer['status']!=='pending'||kf_mine($w,$uid)!==$offer['seller'])throw new DomainException('Предложение уже недоступно.');if(($v['accept']??false)!==true){$w['transferOffers'][$id]['status']='declined';kf_club_read_mail($w,$offer['seller'],fn($m)=>$m['id']==='transfer-'.$id);return;}if($w['clubs'][$offer['buyer']]['owner']===null)throw new DomainException('Покупатель больше не управляет клубом.');$p=kf_market_player($w,$offer['seller'],$offer['player']);if(kf_market_counter($w,$offer['buyer'],$p['id']))kf_market_consider($w,$offer['buyer'],$p,$offer['seller'],$offer['price'],kf_transfer_quote($p,$w));else kf_interest_require($w,$offer['buyer'],$p,$offer['seller'],$offer['price'],kf_transfer_quote($p,$w));kf_transfer_move($w,$offer['buyer'],$offer['seller'],$offer['player'],$offer['price']);kf_playing_time_stamp($w,$offer['buyer'],$offer['player'],$offer['playingTime']??'none');$w['transferOffers'][$id]['status']='accepted';kf_club_read_mail($w,$offer['seller'],fn($m)=>$m['id']==='transfer-'.$id);}
function kf_market_catalog(array $w,string $own,string $mode,int $term): array {
 if($mode==='free')return array_map(fn($x)=>kf_market_item($w,$own,$x['player'],null,$x['price'],'free'),kf_free_catalog($w));
 if($mode==='famous')return array_map(fn($p)=>kf_market_item($w,$own,$p,null,$p['price'],'famous'),kf_star_catalog($w));
 if(!in_array($mode,['buy','rent','world'],true)||!in_array($term,[5,10,15],true))throw new DomainException('Неверный раздел рынка.');
 if($mode==='world')return array_merge(array_map(fn($p)=>kf_market_item($w,$own,$p,null,$p['price'],'world'),array_merge(kf_world_prospects($w),kf_star_catalog($w))),array_map(fn($x)=>kf_market_item($w,$own,$x['player'],null,$x['price'],'free'),kf_free_catalog($w)));
 $out=[];foreach($w['clubs'] as $id=>$c){if($id===$own||!empty($c['retired'])||($mode==='rent'&&$c['owner']!==null))continue;$ps=kf_roster($w,$id);foreach($ps as $p){$unavailable=kf_market_locked($w,$p['id'])||kf_loaned($w,$p['id'])||!kf_can_sell($ps,$p)||kf_injured($w,$id,$p['id'])||kf_club_live($w,$id);if($mode==='rent'&&$unavailable)continue;$quote=kf_transfer_quote($p,$w);$item=kf_market_item($w,$own,$p,$id,$mode==='rent'?max(10,(int)ceil($quote*$term*.024/5)*5):$quote,$mode);if($unavailable){$item['available']=false;$item['interest']=['status'=>'unavailable','factor'=>100,'reason'=>'Клуб не может отпустить игрока сейчас: состав, аренда, травма, аукцион или матч.'];}$out[]=$item;}}return $out;
}
function kf_rent_player(array &$w,string $own,array $v): void {
 $seller=$v['seller']??null;$pid=$v['player']??null;$term=$v['term']??null;if(!is_string($seller)||!is_string($pid)||!is_int($term)||!in_array($term,[5,10,15],true)||$seller===$own||!isset($w['clubs'][$seller])||!empty($w['clubs'][$seller]['retired'])||$w['clubs'][$seller]['owner']!==null)throw new DomainException('Аренда доступна у клубов без менеджера.');
 $p=null;foreach(kf_roster($w,$seller) as $q)if($q['id']===$pid){$p=$q;break;}if(!$p)throw new DomainException('Игрок недоступен.');kf_playing_time_validate($w,$own,$p,$seller,$v);$base=max(10,(int)ceil(kf_transfer_quote($p,$w)*$term*.024/5)*5);$price=kf_market_ask($w,$own,$p,$seller,$base,$v,false);
 kf_transfer_move($w,$own,$seller,$pid,$price);$w['transferHistory'][count($w['transferHistory'])-1]['type']='loan';kf_invalidate_line($w,$seller,$pid);$w['playerLoans'][$pid]=['player'=>$pid,'name'=>$p['name'],'from'=>$seller,'to'=>$own,'number'=>$p['number'],'startDay'=>kf_clock($w),'term'=>$term,'until'=>kf_clock($w)+$term,'fee'=>$price];kf_playing_time_stamp($w,$own,$pid,$v['playingTime']??'none',kf_clock($w)+$term);kf_audit($w,'loan-start',$seller,$p['name'],$price);
}
function kf_transfer_public(array $w,?string $uid): array {$id=kf_mine($w,$uid);if(!$id)return [];return array_values(array_filter($w['transferOffers']??[],fn($o)=>$o['buyer']===$id||$o['seller']===$id));}
function kf_manager_mail_update(array &$w,string $uid,string $action,array $v): void {
 $id=$v['id']??null;$ids=null;
 if($action==='manager-read'&&array_key_exists('ids',$v)){
  if(!is_array($v['ids'])||!count($v['ids'])||count($v['ids'])>500)throw new DomainException('Некорректный список сообщений.');
  $ids=[];foreach($v['ids'] as $item){if(!is_string($item)||$item===''||strlen($item)>512||in_array($item,['all','read','unread'],true))throw new DomainException('Некорректный идентификатор сообщения.');$ids[$item]=true;}
 }elseif(!is_string($id)||$id==='')throw new DomainException('Выберите сообщение.');
 foreach($w['managers'][$uid]['mail'] as &$m){
  if($ids!==null){if(isset($ids[$m['id']])&&empty($m['deleted']))$m['read']=true;continue;}
  if($id!==$m['id']&&$id!=='all'&&!($id==='read'&&!empty($m['read']))&&!($id==='unread'&&empty($m['read'])))continue;
  if($action==='manager-read')$m['read']=true;else $m['deleted']=true;
 }
 unset($m);
}
function kf_club_read_mail(array &$w,string $id,callable $matches): void {
 $uids=array_unique([$w['clubs'][$id]['owner']??null,...array_column($w['employees'][$id]??[],'uid')]);
 foreach($uids as $uid){
  if($uid===null||!isset($w['managers'][$uid]['mail']))continue;
  foreach($w['managers'][$uid]['mail'] as &$mail)if(empty($mail['read'])&&$matches($mail))$mail['read']=true;
  unset($mail);
 }
}
function kf_scout_read_candidate(array &$w,string $club,string $missionId,string $pid,bool $empty): void {
 kf_club_read_mail($w,$club,fn($m)=>($m['scoutMission']??null)===$missionId&&(($m['scoutPlayer']??null)===$pid||$empty));
}
function kf_manager_mail_public(array $m,?array $w=null): array {
 kf_specialty_migrate($m);$m['totalXP']=kf_xp_total($m);$m['spentXP']=kf_xp_spent($m);$m['availableXP']=kf_xp_available($m);
 $m['mail']=array_values(array_filter($m['mail']??[],fn($item)=>empty($item['deleted'])));
 if($w!==null)foreach($m['mail'] as &$item){
  $id=$item['id']??'';
  if(str_starts_with($id,'contract-start-')||($item['title']??'')==='Приглашение на товарищеский матч'){
   $item['text']=preg_replace_callback('/(?:в )?игровой день (\d+)/u',fn($match)=>kf_calendar_date($w,(int)$match[1]),$item['text']??'');
  }
 }
 unset($item);return $m;
}
function kf_specialty_role(?string $role): ?string {return in_array($role,['coach','manager','president'],true)?$role:null;}
function kf_xp_keys(string $role): array {
 if($role==='coach')return ['tactics','preparation','motivation','youth','discipline','analysis'];
 if($role==='manager')return ['negotiation','transfers','budget','scouting','personnel','reputation'];
 if($role==='president')return ['infrastructure','finance','strategy','leadership','commercial','reputation'];
 throw new DomainException('Неизвестная специализация.');
}
function kf_coach_attributes($input=null,int $budget=100): array {
 $keys=kf_xp_keys('coach');
 if($input===null){$out=[];foreach($keys as $i=>$key)$out[$key]=intdiv($budget,6)+($i<$budget%6?1:0);return $out;}
 if(!is_array($input)||count($input)!==count($keys))throw new DomainException('Укажи шесть характеристик тренера.');
 $out=[];foreach($keys as $key){$value=$input[$key]??null;if(!is_int($value)||$value<0||$value>100)throw new DomainException('Характеристики: целые числа от 0 до 100.');$out[$key]=$value;}
 if(array_sum($out)!==$budget)throw new DomainException('Общая сумма стартовых характеристик: '.$budget.' XP.');
 return $out;
}
function kf_coach_initial($raw): array {
 try{return kf_coach_attributes($raw);}catch(DomainException $e){}
 try{$old=kf_coach_attributes($raw,300);}catch(DomainException $e){return kf_coach_attributes();}
 $out=[];$remainders=[];foreach($old as $k=>$n){$out[$k]=intdiv($n,3);$remainders[$k]=$n%3;}
 arsort($remainders);$left=100-array_sum($out);foreach($remainders as $k=>$v){if($left--<=0)break;$out[$k]++;}
 return $out;
}
function kf_xp_init(array &$p,$initial=null): bool {
 if(isset($p['skillAttributes'])){if(isset($p['skillAttributes']['president']))return false;$p['skillAttributes']['president']=array_fill_keys(kf_xp_keys('president'),0);return true;}
 $p['skillAttributes']=['coach'=>kf_coach_initial($initial),'manager'=>array_fill_keys(kf_xp_keys('manager'),0),'president'=>array_fill_keys(kf_xp_keys('president'),0)];
 return true;
}
function kf_xp_total(array $p): int {return 100+max(0,(int)($p['xp']??0));}
function kf_xp_spent(array $p): int {return isset($p['skillAttributes'])?array_sum($p['skillAttributes']['coach'])+array_sum($p['skillAttributes']['manager'])+array_sum($p['skillAttributes']['president']??[]):100;}
function kf_xp_available(array $p): int {return max(0,kf_xp_total($p)-kf_xp_spent($p));}
function kf_xp_spend(array &$p,array $v): void {
 $role=$v['role']??null;$key=$v['skill']??null;$amount=$v['amount']??null;
 if(!is_string($role)||!in_array($role,['coach','manager','president'],true)||!is_string($key)||!in_array($key,kf_xp_keys($role),true)||!is_int($amount)||$amount<1||$amount>100)throw new DomainException('Некорректное улучшение характеристики.');
 if(!isset($p['skillAttributes']))throw new DomainException('Обнови профиль.');
 $current=$p['skillAttributes'][$role][$key];
 if(($v['expected']??null)!==$current)throw new DomainException('Характеристика изменилась. Обнови профиль.');
 if($current+$amount>100)throw new DomainException('Максимум характеристики — 100.');
 if(kf_xp_available($p)<$amount)throw new DomainException('Недостаточно свободного XP.');
 $p['skillAttributes'][$role][$key]=$current+$amount;
}
function kf_specialty_migrate(array &$p,?string $current=null): bool {
 if(isset($p['specialties'])){
  $changed=false;
  if(!isset($p['specialties']['president'])){
   $experienced=$current==='president'||($p['contract']['profession']??null)==='president';
   foreach($p['careerAppointments']??[] as $row)if(($row['role']??null)==='president')$experienced=true;
   $p['specialties']['president']=['xp'=>0,'experienced'=>$experienced,'matches'=>0,'wins'=>0];$changed=true;
  }
  if(isset($p['skillAttributes']))$changed=kf_xp_init($p)||$changed;
  return $changed;
 }
 $roles=[];$wasPresident=false;$mark=function($r)use(&$roles,&$wasPresident){if($r==='president'){$wasPresident=true;$r='manager';}if($r=kf_specialty_role(is_string($r)?$r:null))$roles[$r]=true;};
 $mark($current);$mark($p['contract']['profession']??null);
 foreach(array_merge($p['history']??[],$p['employmentHistory']??[]) as $row)$mark($row['role']??$row['profession']??null);
 foreach($p['mail']??[] as $m){$id=(string)($m['id']??'');if(str_starts_with($id,'coach-start-'))$mark('coach');if(preg_match('/^(manager-start-|paid-manager-|promotion-(?!offer-)|president-)/',$id))$mark('manager');if(str_starts_with($id,'president-'))$mark('president');}
 $p['specialties']=['coach'=>['xp'=>0,'experienced'=>isset($roles['coach']),'matches'=>0,'wins'=>0],'manager'=>['xp'=>0,'experienced'=>isset($roles['manager']),'matches'=>0,'wins'=>0],'president'=>['xp'=>0,'experienced'=>$wasPresident,'matches'=>0,'wins'=>0]];
 $legacy=max(0,(int)($p['xp']??0));if(count($roles)===1){$p['specialties'][array_key_first($roles)]['xp']=$legacy;$legacy=0;}
 $p['legacyCareerXP']=$legacy;$p['careerAppointments']=[];return true;
}
function kf_profile_specialty(array $w,string $uid,?string $club): ?string {
 if($club!==null){
  $role=kf_user_role($w,$club,$uid);
  return in_array($role,['coach','manager','president'],true)?$role:null;
 }
 $p=$w['managers'][$uid]??[];
 foreach(array_merge($p['careerAppointments']??[],$p['history']??[],$p['employmentHistory']??[]) as $row){
  if(($row['role']??$row['profession']??null)==='coach')return 'coach';
 }
 if(($p['specialties']['coach']['matches']??0)>0||($p['contract']['profession']??null)==='coach')return 'coach';
 foreach($p['mail']??[] as $mail)if(str_starts_with($mail['id']??'','coach-start-'))return 'coach';
 return null;
}
function kf_specialty_roles(array $p): array {
 kf_specialty_migrate($p);$out=[];foreach(['coach','manager'] as $r)if(!empty($p['specialties'][$r]['experienced'])||($p['specialties'][$r]['xp']??0)>0)$out[]=$r;return $out?:['coach'];
}
function kf_specialty_appointment(array &$w,string $uid,string $id,string $role): void {
 $p=&$w['managers'][$uid];kf_specialty_migrate($p);$r=kf_specialty_role($role);if(!$r)return;$p['specialties'][$r]['experienced']=true;
 $rows=&$p['careerAppointments'];$last=array_key_last($rows);if($last!==null&&empty($rows[$last]['endDay'])&&$rows[$last]['club']===$id&&$rows[$last]['role']===$role)return;
 if($last!==null&&!isset($rows[$last]['endDay'])){$rows[$last]['endDay']=kf_clock($w);$rows[$last]['reason']='Смена должности';}
 $rows[]=['club'=>$id,'name'=>$w['clubs'][$id]['name'],'role'=>$role,'season'=>$w['season'],'startDay'=>kf_clock($w)];$rows=array_slice($rows,-100);
}
function kf_specialty_end(array &$p,int $day,string $reason): void {
 $last=array_key_last($p['careerAppointments']??[]);if($last!==null&&!isset($p['careerAppointments'][$last]['endDay'])){$p['careerAppointments'][$last]['endDay']=$day;$p['careerAppointments'][$last]['reason']=$reason;}
}
function kf_specialty_award(array &$p,string $role,int $xp,?bool $win=null): void {
 kf_specialty_migrate($p,$role);$p['xp']=(int)($p['xp']??0)+$xp;$r=kf_specialty_role($role);if(!$r){$p['legacyCareerXP']+=$xp;return;}$s=&$p['specialties'][$r];$s['experienced']=true;$s['xp']+=$xp;if($win!==null){$s['matches']++;if($win)$s['wins']++;}
}
function kf_club_role_level(array $w,string $club,string $role): int {
 $owner=$w['clubs'][$club]['owner']??null;
 if($role==='president')return $owner!==null&&kf_is_president($w,$club)?kf_specialty_level($w['managers'][$owner]??[],$role):1;
 $uid=$w['employees'][$club][$role]['uid']??$owner;
 return $uid===null?1:kf_specialty_level($w['managers'][$uid]??[],$role);
}
function kf_manager_negotiation_bonus(array $w,string $club): int {return min(20,max(0,kf_club_role_level($w,$club,'manager')-1)*2);}
function kf_manager_level(array $m): int {return intdiv(kf_xp_total($m),100);}
function kf_manager_ensure(array &$w,string $uid): bool {if(isset($w['managers'][$uid])){$id=kf_mine($w,$uid);return kf_specialty_migrate($w['managers'][$uid],$id?kf_user_role($w,$id,$uid):null);}$w['managers'][$uid]=['xp'=>0,'wallet'=>0,'contract'=>null,'mail'=>[],'history'=>[]];kf_specialty_migrate($w['managers'][$uid]);$id=kf_mine($w,$uid);if($id)kf_contract($w,$uid,$id);return true;}
function kf_manager_mail(array &$w,string $uid,string $key,string $title,string $text,array $extra=[]): void {foreach($w['managers'][$uid]['mail'] as $m)if($m['id']===$key)return;$w['managers'][$uid]['mail'][]=['id'=>$key,'title'=>$title,'text'=>$text,'read'=>false]+$extra;}
function kf_target(array $w,string $id): int {$l=$w['clubs'][$id]['level'];$ids=array_keys(array_filter($w['clubs'],fn($c)=>$c['level']===$l));usort($ids,fn($a,$b)=>kf_power($w,$b)<=>kf_power($w,$a)?:strcmp($a,$b));return max(3,min(13,(int)array_search($id,$ids,true)+2));}
function kf_contract(array &$w,string $uid,string $id,int $minimum=0,bool $cut=false,?array $offer=null): void {kf_close_job_offers($w,$uid);$m=&$w['managers'][$uid];$m['hadClub']=true;kf_specialty_appointment($w,$uid,$id,kf_user_role($w,$id,$uid));$level=kf_manager_level($m);$job=kf_employee($w,$id,$uid);$salary=$job?$job['salaryKC']*kf_economy($w)['salaryPerKC']:10+5*$level+5*(5-$w['clubs'][$id]['level']);$salary=$offer['salary']??($cut?max(5,(int)floor($salary*.8)):max($minimum,$salary));$m['contract']=['club'=>$id,'season'=>$w['season'],'target'=>$offer['target']??($job?$job['target']:kf_target($w,$id)),'salary'=>$salary,'salaryLevel'=>$level,'streak'=>0,'startRound'=>$w['round'],'startDay'=>kf_clock($w),'initialEvent'=>!empty($w['event'])&&!$w['event']['complete']?$w['event']['id']:null,'profession'=>kf_user_role($w,$id,$uid),'matchTask'=>'win','cupTask'=>'advance','wins'=>0,'cupWins'=>0,'assignedTask'=>$job?kf_staff_task($w,$id,$job['role']==='coach'?'main':'manager'):null];kf_manager_mail($w,$uid,'contract-'.$w['season'].'-'.$id.'-'.count($m['history']),'Контракт с '.$w['clubs'][$id]['name'],'Задача: место не ниже '.$m['contract']['target'].'. Зарплата за матч чемпионата — '.$salary.' личных ед.');}
function kf_had_club(array $w,string $uid): bool {
 $p=$w['managers'][$uid]??[];
 if(!empty($p['hadClub'])||!empty($p['contract'])||!empty($p['history'])||!empty($p['employmentHistory'])||isset($w['bankRestart'][$uid]))return true;
 foreach($p['mail']??[] as $m)if(preg_match('/^(contract-\d+-|coach-start-|leave-|employment-end-|bankruptcy-)/',(string)($m['id']??'')))return true;
 return false;
}
function kf_job_archive(array &$p): bool {
 $changed=false;
 foreach($p['mail']??[] as $i=>$m)if(str_starts_with((string)($m['id']??''),'job-')&&(empty($m['withdrawn'])||empty($m['read']))){$p['mail'][$i]['withdrawn']=true;$p['mail'][$i]['read']=true;$changed=true;}
 if(isset($p['weeklyJobOffer'])){unset($p['weeklyJobOffer']);$changed=true;}return $changed;
}
function kf_job_wait(array &$w,string $uid): void {
 kf_manager_ensure($w,$uid);$p=&$w['managers'][$uid];$p['hadClub']=true;kf_specialty_end($p,kf_clock($w),'Контракт завершён');kf_job_archive($p);$p['nextJobDay']=max((int)($p['nextJobDay']??0),kf_clock($w)+7);
}
/* One vacancy per week. Both recorded specialties receive offers; the stronger
 * track receives three out of four when experience differs. */
function kf_next_job_role(array $p): string {
 $roles=kf_specialty_roles($p);if(count($roles)===1)return $roles[0];
 $c=kf_specialty_level($p,'coach');$m=kf_specialty_level($p,'manager');$n=(int)($p['jobOfferCount']??0);
 if($c===$m)return $n%2?'manager':'coach';
 return $n%4===3?($c>$m?'manager':'coach'):($c>$m?'coach':'manager');
}
const KF_JOB_OFFER_SECONDS=86400;
final class KFJobOfferChanged extends DomainException {}
function kf_job_keep_legacy_offer(array &$p,int $now): bool {
 if(!isset($p['weeklyJobOffer'])||isset($p['weeklyJobOffer']['expiresAt']))return false;
 $p['weeklyJobOffer']['expiresAt']=$now+KF_JOB_OFFER_SECONDS;
 return true;
}
function kf_job_reply(array &$w,string $uid,string $id,bool $accept,?string $mailId=null,?int $now=null): void {
 $offer=kf_job_offers($w,$uid,$now)[0]??null;
 if(!$offer||$offer['club']!==$id||($mailId!==null&&$offer['mailId']!==$mailId))throw new KFJobOfferChanged('Условия предложения изменились. Открой актуальный контракт в почте.');
 if(!$accept){kf_job_archive($w['managers'][$uid]);$w['managers'][$uid]['nextJobDay']=max(kf_clock($w)+7,(int)($w['managers'][$uid]['nextJobDay']??0));return;}
 kf_career_claim($w,$uid,$id,$offer['role']??'coach',$offer);
}
function kf_job_offers(array $w,string $uid,?int $now=null): array {
 if(kf_mine($w,$uid))return [];
 $p=$w['managers'][$uid]??[];$o=$p['weeklyJobOffer']??null;$now??=time();
 if(!$o||(isset($o['expiresAt'])?$now>=$o['expiresAt']:kf_clock($w)>=$o['expires'])||!in_array($o['role']??'coach',kf_specialty_roles($p),true))return [];
 $c=$w['clubs'][$o['club']]??null;
 if(!$c||$c['owner']!==null||!empty($c['bankrupt'])||!empty($c['bankOwned']))return [];
 foreach($p['mail']??[] as $m)if(($m['id']??null)===$o['mailId']&&empty($m['withdrawn'])&&empty($m['deleted']))return [$o+['role'=>'coach']];
 return [];
}
/* Withdraw vacancies when a specialist has an active club. Preserve correspondence
 * as history, but never count withdrawn offers as new mail. A new search cycle
 * permits fresh offers after leaving even during the same round. */
function kf_close_job_offers(array &$w,string $uid): bool {
 if(!kf_mine($w,$uid)||!isset($w['managers'][$uid]))return false;
 $p=&$w['managers'][$uid];$changed=kf_job_archive($p);$cycle=false;
 foreach($w['employmentOffers']??[] as $key=>$offer)if($offer['uid']===$uid&&$offer['status']==='pending'){$w['employmentOffers'][$key]['status']='closed';$changed=true;}
 foreach($p['mail'] as &$m){
  $key=(string)($m['id']??'');$automatic=str_starts_with($key,'job-');
  $employment=str_starts_with($key,'employment-')?($w['employmentOffers'][substr($key,11)]??null):null;
  if(!$automatic&&(!$employment||$employment['uid']!==$uid||$employment['status']!=='closed'))continue;
  if(empty($m['withdrawn'])){$m['withdrawn']=true;$changed=true;if($automatic)$cycle=true;}
  if(empty($m['read'])){$m['read']=true;$changed=true;}
 }unset($m);
 if($cycle)$p['jobSearchCycle']=(int)($p['jobSearchCycle']??0)+1;
 return $changed;
}
function kf_refresh_jobs(array &$w,string $uid,?int $now=null): bool {
 if(kf_mine($w,$uid))return kf_close_job_offers($w,$uid);
 $p=&$w['managers'][$uid];$day=kf_clock($w);$now??=time();
 $changed=kf_specialty_migrate($p);
 $changed=kf_job_keep_legacy_offer($p,$now)||$changed;
 if(kf_had_club($w,$uid)&&empty($p['hadClub'])){kf_job_wait($w,$uid);return true;}
 if(!empty($p['hadClub'])&&!isset($p['nextJobDay'])){kf_job_wait($w,$uid);return true;}
 if(!isset($p['nextJobDay'])){$changed=kf_job_archive($p)||$changed;$p['nextJobDay']=$day+1;$changed=true;}
 if(isset($p['weeklyJobOffer'])){
  if(kf_job_offers($w,$uid,$now))return $changed;
  // A filled vacancy should be replaced as soon as the search window allows.
  $changed=kf_job_archive($p)||$changed;
 }
 if($day<(int)$p['nextJobDay'])return $changed;
 foreach($w['employmentOffers']??[] as $o)if($o['uid']===$uid&&$o['status']==='pending'&&$o['expires']>$day)return $changed;
 $role=kf_next_job_role($p);$first=$role==='coach'&&!kf_had_club($w,$uid);$allowed=kf_career_divisions($w,$uid,$role);
 $available=array_keys(array_filter($w['clubs'],function($c,$club)use($w,$first,$allowed){if($c['owner']!==null||!empty($c['bankrupt'])||!empty($c['bankOwned']))return false;if($first)return kf_career_start_club_allowed($w,(string)$club);return empty($c['customLeagueOnly'])&&in_array((int)$c['level'],$allowed,true);},ARRAY_FILTER_USE_BOTH));
 if(!$available)return $changed;
 if(count($available)>1&&isset($p['lastJobClub']))$available=array_values(array_diff($available,[$p['lastJobClub']]));
 if(!$available)return $changed;
 kf_job_archive($p);
 $id=kf_shuffle($available,$w['seed'].'|weekly-job|'.$uid.'|'.$day)[0];
 $division=(int)$w['clubs'][$id]['level'];
 $key='job-week-'.$day.'-'.$id.'-'.((int)($p['jobOfferCount']??0)+1);
 $p['jobOfferCount']=(int)($p['jobOfferCount']??0)+1;
 $o=['role'=>$role,'club'=>$id,'name'=>$w['clubs'][$id]['name'],'target'=>kf_target($w,$id),'salary'=>10+5*kf_specialty_level($p,$role)+5*(5-$w['clubs'][$id]['level']),'mailId'=>$key,'expires'=>$day+7,'expiresAt'=>$now+KF_JOB_OFFER_SECONDS];
 $p['weeklyJobOffer']=$o;$p['lastJobClub']=$id;$p['nextJobDay']=$day+7;
 $position=$role==='manager'?'менеджера':'главного тренера';
 kf_manager_mail($w,$uid,$key,'Контракт '.$position.' · '.$o['name'],'Клуб приглашает вас на должность '.$position.'. Задача: место не ниже '.$o['target'].'. Зарплата — '.$o['salary'].' личных ед. за матч чемпионата. Клуб ждёт ответа в течение 24 часов.',['jobClub'=>$id,'jobRole'=>$role,'jobDivision'=>$division]);
 return true;
}
function kf_release_manager(array &$w,string $uid,bool $restore=true): void {
 $id=kf_mine($w,$uid);if(!$id)return;kf_job_wait($w,$uid);if(($w['clubs'][$id]['owner']??null)!==$uid){kf_employment_release($w,$id,$uid);return;}foreach(array_keys($w['employees'][$id]??[]) as $role)kf_employment_end($w,$id,$role,'Клуб покинут президентом');foreach($w['employmentOffers']??[] as $key=>$o)if($o['club']===$id&&$o['status']==='pending')$w['employmentOffers'][$key]['status']='closed';foreach($w['pendingContracts']??[] as $club=>$items)foreach($items as $key=>$q)if(kf_contract_active($q)&&($club===$id||(($q['data']['seller']??null)===$id)||(($q['data']['sellerOwner']??null)===$uid)||(($w['outgoingListings'][$q['data']['id']??'']['seller']??null)===$id)))kf_contract_close($w,$club,$key,'cancelled');unset($w['staffRequests'][$id],$w['telegramLinks'][$uid],$w['marketNegotiations'][$id],$w['sportPolicies'][$id],$w['tacticProposals'][$id],$w['sportGoals'][$id]);kf_market_release($w,$id);foreach($w['scoutMissions'][$uid]??[] as $key=>$m)if($m['club']===$id)$w['scoutMissions'][$uid][$key]['status']='cancelled';$level=$w['clubs'][$id]['level'];$old=$w['foundedBackups'][$id]??null;
 if($restore&&!kf_loan_involved($w,$id)&&($old&&($old['founder']??$uid)===$uid||!$old&&isset($w['clubs'][$id]['rosterSeed'])&&empty($w['clubs'][$id]['formerFounder']))){$original=$old['club']??kf_init($w['seed'])['clubs'][$id];$original['level']=$level;$original['owner']=null;$w['clubs'][$id]=$original;foreach(['extraPlayers','wallets','inventory','rosterOverrides','youthOverrides','reserveSelection','injuries','medicalStaff','tactics','youthTactics','trainingUsed','clubXP','scoutStaff','staffDevelopment','staffScoutDevelopment','youthGraduates','teamChemistry','trainingReports','teamTrainingDays','freeTeamTraining','playerSettlements','stadiums','hotels','clubFinance'] as $key){if(isset($old['data'][$key]))$w[$key][$id]=$old['data'][$key];else unset($w[$key][$id]);}unset($w['foundedBackups'][$id]);}
 else{$w['clubs'][$id]['owner']=null;unset($w['clubs'][$id]['president'],$w['clubs'][$id]['clubManager'],$w['clubs'][$id]['staffTasks']);kf_staff_dev_reset($w,$id,'club-manager');if(isset($w['clubs'][$id]['rosterSeed']))$w['clubs'][$id]['formerFounder']=true;unset($w['clubs'][$id]['managerAvatar'],$w['clubs'][$id]['managerInitials']);}foreach($w['transferOffers']??[] as $key=>$offer)if($offer['status']==='pending'&&($offer['buyer']===$id||$offer['seller']===$id))$w['transferOffers'][$key]['status']='closed';
 if(isset($w['managers'][$uid])){$w['managers'][$uid]['contract']=null;unset($w['managers'][$uid]['promotion'],$w['managers'][$uid]['financialWarning']);kf_manager_mail($w,$uid,'leave-'.$w['season'].'-'.$w['serial'].'-'.$id,'Контракт завершён','Клуб продолжит сезон без назначенного менеджера.');}
 if(!empty($w['event'])&&!$w['event']['complete']){foreach($w['event']['matches'] as &$m){if($m['hg']!==null||!in_array($id,$m['humans'],true))continue;$m['humans']=array_values(array_filter($m['humans'],fn($x)=>$x!==$id));unset($m['styles'][$id]);$ready=true;foreach($m['humans'] as $human)if(!isset($m['styles'][$human]))$ready=false;if($ready)$m=kf_sim($w,$w['event'],$m);}unset($m);kf_finish($w);}
}
function kf_award_club(array &$w,string $id,int $amount,string $label): void {if($amount<=0)return;$w['wallets'][$id]=kf_balance($w,$id)+$amount;kf_audit($w,'prize',$id,$label,$amount);$uid=$w['clubs'][$id]['owner']??null;if($uid!==null){kf_manager_ensure($w,$uid);kf_manager_mail($w,$uid,'prize-'.$w['season'].'-'.$w['serial'].'-'.$label,'Призовые клуба',$label.' · +'.$amount.' KC');}}
function kf_club_rewards(array &$w,array $event): void {if(empty($w['sharedCareerVersion']))return;foreach($event['matches'] as $m){foreach([$m['home'],$m['away']] as $id){$w['clubXP'][$id]=($w['clubXP'][$id]??0)+($m['winner']===$id?20:($m['winner']===null?10:3));}}if($event['type']==='league'&&$w['round']===kf_official_rounds($w)-1){$prizes=kf_economy($w)['leaguePrizes'];for($l=1;$l<=kf_max_division($w);$l++)foreach(array_slice(kf_rows($w,$l),0,3) as $i=>$r)kf_award_club($w,$r['id'],$prizes[$l][$i],'Чемпионат · '.($i+1).' место');foreach(kf_youth_tables($w) as $rows)foreach(array_slice($rows,0,3) as $i=>$r)if($r['p']===2*(count(kf_official_ids($w,$w['clubs'][$r['id']]['level']))-1))kf_award_club($w,$r['id'],kf_division_pay($w['clubs'][$r['id']]['level'],kf_economy($w)['youthPrizes'][$i]),'U19 · '.($i+1).' место');}elseif(in_array($event['type'],['cup','super'],true)){$eco=kf_economy($w);$amount=$event['type']==='cup'?(!empty($event['khGroup'])?$eco['khGroupWin']:($eco['cupPrizes'][count($w['cup'])+(kf_kh_group_mode($w)?3:0)]??0)):($eco['superPrizes'][$event['label']]??0);foreach($event['matches'] as $m){foreach([$m['home'],$m['away']] as $id)kf_award_club($w,$id,$eco['cupParticipation'],$event['label'].' · участие');if($m['winner'])kf_award_club($w,$m['winner'],$amount,$event['label']);}}}
function kf_manager_rewards(array &$w,array $event): void {if(empty($w['sharedCareerVersion']))return;foreach($event['matches'] as $m){foreach([$m['home'],$m['away']] as $id){$uid=$w['clubs'][$id]['owner']??null;if($uid===null){if(kf_auto_club($w,$id))kf_match_income($w,$event,$m,$id);continue;}if(($w['managers'][$uid]['contract']['initialEvent']??null)===$event['id']){kf_match_income($w,$event,$m,$id);continue;}
 if(!in_array($id,$m['humans']??[],true))continue;
 kf_manager_ensure($w,$uid);$p=&$w['managers'][$uid];
 if(($p['lastReward']??null)===$event['id']){unset($p);continue;}
 $p['lastReward']=$event['id'];$before=kf_manager_level($p);$win=$m['winner']===$id;$draw=$m['winner']===null;kf_specialty_award($p,kf_user_role($w,$id,$uid),($win?20:($draw?10:3)),$win);if($win){$p['careerWins'][$id]=($p['careerWins'][$id]??0)+1;if(isset($p['contract'])){if($event['type']==='league')$p['contract']['wins']=($p['contract']['wins']??0)+1;elseif($event['type']!=='playoff'){$p['contract']['cupWins']=($p['contract']['cupWins']??0)+1;kf_specialty_award($p,kf_user_role($w,$id,$uid),10);}}}kf_career_offer($w,$uid,$id);
 kf_level_raise($w,$id,$uid,$before);
 $eco=kf_economy($w);kf_match_income($w,$event,$m,$id);
 $league=$event['type']==='league'&&empty($event['friendly']);
 if($league){
  $salary=$p['contract']['salary']??15;$cost=(int)ceil($salary/max(1,$eco['salaryPerKC']));
  if(kf_balance($w,$id)>=$cost){
   kf_spend($w,$id,$cost,'Зарплата за тур чемпионата');$p['wallet']+=$salary;
  }else kf_calendar_mail($w,$id,'unpaid-'.$event['id'],'Зарплата не выплачена','В бюджете клуба недостаточно KC.');
 }
 unset($p);kf_employment_rewards($w,$id,$event,$m);
 if($league)kf_league_bonus($w,$id,$uid,$event,$win);
 }}}
function kf_manager_season_end(array &$w,array $tables): void {if(($w['seasonReviewed']??null)===$w['season'])return;$w['seasonReviewed']=$w['season'];foreach(array_keys($w['managers']??[]) as $uid){$uid=(string)$uid;$id=kf_mine($w,$uid);if(!$id)continue;$job=kf_employee($w,$id,$uid);if($job){$rank=array_search($id,array_column($tables[$w['clubs'][$id]['level']],'id'),true)+1;$p=&$w['managers'][$uid];if($rank<=$job['target'])kf_specialty_award($p,$job['role'],50);$p['history'][]=['role'=>$job['role'],'season'=>$w['season'],'club'=>$id,'rank'=>$rank,'target'=>$job['target'],'bonus'=>0,'dismissed'=>false,'salaryCut'=>false];unset($p);if($job['endSeason']<=$w['season'])kf_employment_end($w,$id,$job['role'],'Истёк срок договора');continue;}$p=&$w['managers'][$uid];$contract=$p['contract'];if(!$contract||$contract['season']!==$w['season'])continue;$level=$w['clubs'][$id]['level'];$rank=array_search($id,array_column($tables[$level],'id'),true)+1;$diff=$contract['target']-$rank;$bonus=0;$fired=false;$cut=false;if(kf_official_rounds($w)-$contract['startRound']>=5){if($diff>=0)kf_specialty_award($p,kf_user_role($w,$id,$uid),50);if($diff>=2){$bonus=100+20*$diff;$p['wallet']+=$bonus;}elseif($diff<=-5)$fired=true;elseif($diff<0)$cut=true;}if(kf_is_president($w,$id)){$fired=false;$cut=false;}$p['history'][]=['role'=>kf_user_role($w,$id,$uid),'season'=>$w['season'],'club'=>$id,'rank'=>$rank,'target'=>$contract['target'],'bonus'=>$bonus,'dismissed'=>$fired,'salaryCut'=>$cut];kf_manager_mail($w,$uid,'season-'.$w['season'],'Итоги сезона','Место: '.$rank.', задача: '.$contract['target'].'. '.($fired?'Контракт расторгнут.':($cut?'Зарплата следующего сезона снижена.':('Премия — '.$bonus.' личных ед.'))));unset($p);if($fired&&!kf_is_president($w,$id))kf_release_manager($w,$uid,false);}}
// Pay once per club, even when several staff contracts meet their targets.
function kf_manager_next_contracts(array &$w): void {
 $plans=[];$season=$w['season'];$rate=max(1,kf_economy($w)['salaryPerKC']);
 foreach(array_keys($w['managers']??[]) as $uid){
  $uid=(string)$uid;$id=kf_mine($w,$uid);if(!$id)continue;
  $p=$w['managers'][$uid];$old=$p['contract']??null;
  if(($old['season']??null)===$season&&($old['club']??null)===$id)continue;
  $history=$p['history']??[];$last=end($history);
  $same=($last['season']??null)===$season-1&&($last['club']??null)===$id&&($old['club']??null)===$id&&($old['season']??null)===$season-1;
  $met=$same&&$last['rank']>=1&&$last['rank']<=$last['target']&&empty($last['dismissed']);
  if($met){
   $grant=kf_division_pay($w['clubs'][$id]['level'],1000+100*min(5,$last['target']-$last['rank']));
   $plans[$id]=max($plans[$id]??0,$grant);
  }
  $job=kf_employee($w,$id,$uid);$salary=0;
  if($met&&$job){
   $new=min(10000,(int)ceil($job['salaryKC']*110/100));
   $w['employees'][$id][$job['role']]['salaryKC']=$new;
   $salary=$new*$rate;
  }elseif($met){
   $salary=(int)ceil(max(1,(int)$old['salary'])*110/100);
  }
  kf_contract($w,$uid,$id,$salary,$same&&!$job&&!empty($last['salaryCut']));
  if($met){
   $p=&$w['managers'][$uid];$i=array_key_last($p['history']);
   $p['history'][$i]['nextSalary']=$p['contract']['salary'];
   $p['history'][$i]['previousSalary']=$old['salary'];unset($p);
  }
 }
 foreach($plans as $id=>$grant){
  if(($w['seasonFunding'][$id]['season']??null)===$season)continue;
  $cash=kf_balance($w,$id);$grant=max(0,min($grant,100000000-$cash));
  $w['seasonFunding'][$id]=['season'=>$season,'amount'=>$grant];
  $w['wallets'][$id]=$cash+$grant;
  kf_audit($w,'season-funding',$id,'Финансирование за выполнение задачи · сезон '.($season-1),$grant);
  foreach(array_unique(array_merge([$w['clubs'][$id]['owner']],array_column($w['employees'][$id]??[],'uid'))) as $uid){
   if($uid===null||!isset($w['managers'][$uid]))continue;
   $p=&$w['managers'][$uid];$i=array_key_last($p['history']);$last=$p['history'][$i]??[];
   $body='Президент увеличил бюджет клуба на '.$grant.' KC за выполнение задачи прошлого сезона.';
   if(($last['season']??null)===$season-1&&($last['club']??null)===$id&&isset($last['nextSalary'])){
    $p['history'][$i]['funding']=$grant;
    $body.=' Место '.$last['rank'].' при цели топ-'.$last['target'].'. Ставка за тур чемпионата — '.$last['previousSalary'].' → '.$last['nextSalary'].' личных ед.';
   }
   unset($p);kf_manager_mail($w,(string)$uid,'season-funding-'.$season.'-'.$id,'Финансирование на новый сезон',$body);
  }
 }
}
function kf_reset_shared_world(array $w,?int $now=null): array {
 $now??=time();$calendar=kf_calendar_state($w);$new=kf_init(bin2hex(random_bytes(24)));kf_store_init($new);
 $new['sharedCareerVersion']=1;$new['divisionNames']=$w['divisionNames']??KF_NAMES;if(!empty($w['amateurLeagueVersion']))kf_enable_amateur_league($new);$new['economy']=kf_economy($w);$new['shop']=$w['shop']??$new['shop'];
 $new['calendar']=kf_calendar_state($new);$new['calendar']['daySeconds']=kf_calendar_seconds($w);
 kf_calendar_begin_date($new['calendar'],$now);
 if($calendar['status']==='running'&&empty($calendar['pauseAt']))kf_calendar_control($new,['mode'=>'start'],$now);
 return $new;
}
function kf_enable_shared_career(array &$w): bool {
 if(($w['sharedCareerVersion']??0)===1)return false;
 $w['sharedCareerVersion']=1;
 return true;
}
function kf_live_line(array $w,string $id): array {return array_values(array_map(fn($p)=>$p['id'],array_filter(kf_lineup_slots($w,$id)['players'])));}
// Compare the named players involved in each attack on the same scale for both sides.
function kf_duel_chance(string $key,float $chance): bool {
 return kf_rand($key,10000)<10000*max(.025,min(.95,$chance));
}
function kf_duel_line(array $w,string $id): array {
 $slots=kf_lineup_slots($w,$id);
 $line=[];
 foreach($slots['players'] as $i=>$player){
  if(!$player)continue;
  $role=$slots['roles'][$i];
  $fitness=1-.35*kf_fatigue($w,$player['id'])/100;
  $factor=$fitness*($role===$player['position']?1:.82);
  $player['position']=$role;
  $line[$player['id']]=$player;
  foreach($player['skills'] as $key=>$score)$line[$player['id']]['skills'][$key]=$score*$factor;
 }
 return $line;
}
function kf_duel_midfielder(array $line,string $key): ?array {
 $pool=array_values(array_filter($line,fn($p)=>$p['position']==='ПЗ'));
 if(!$pool)$pool=array_values(array_filter($line,fn($p)=>$p['position']!=='ВРТ'));
 return $pool?$pool[kf_rand($key,count($pool))]:null;
}
function kf_duel_control(?array $player): float {
 if(!$player)return 0;
 $s=$player['skills'];
 return .48*$s['passing']+.32*$s['dribbling']+.20*$s['stamina'];
}
function kf_duel_units(array $line): array {
 $sums=['attack'=>0,'control'=>0,'defense'=>0,'keeping'=>0];$counts=$sums;
 $emergency=0;
 foreach($line as $p){
  $s=$p['skills'];
  [$unit,$value]=match($p['position']){
   'ВРТ'=>['keeping',.88*$s['keeping']+.07*$s['defense']+.05*$s['passing']],
   'ЗАЩ'=>['defense',.63*$s['defense']+.19*$s['pace']+.10*$s['stamina']+.08*$s['passing']],
   'ПЗ'=>['control',.39*$s['passing']+.26*$s['dribbling']+.16*$s['stamina']+.08*$s['pace']+.07*$s['defense']+.04*$s['attack']],
   'НАП'=>['attack',.61*$s['attack']+.21*$s['dribbling']+.12*$s['pace']+.06*$s['stamina']]
  };
  $sums[$unit]+=$value;$counts[$unit]++;
  $emergency=max($emergency,$s['keeping']);
 }
 foreach($sums as $key=>$sum)$sums[$key]=$sum/max(1,$counts[$key]);
 if(!$counts['keeping'])$sums['keeping']=min(35,$emergency);
 return $sums;
}
function kf_duel_coaching(array $skills,bool $youth): array {
 $tactics=$skills['tactics']??0;$analysis=$skills['analysis']??0;
 $preparation=$skills['preparation']??0;$discipline=$skills['discipline']??0;
 $motivation=$skills['motivation']??0;
 $effect=[
  'build'=>.45*$tactics+.35*$analysis+.20*$preparation,
  'block'=>.45*$discipline+.35*$tactics+.20*$analysis,
  'finish'=>.50*$motivation+.35*$preparation+.15*$analysis
 ];
 if($youth)foreach($effect as &$value)$value=.85*$value+.15*($skills['youth']??0);
 unset($value);
 return $effect;
}
function kf_half_goals(array $w,array $event,array $match,int $start,array $sent,array $dismissed): array {
 $clubs=[$match['home'],$match['away']];
 $lines=$strength=$coaching=[];
 foreach($clubs as $id){
  $lines[$id]=kf_duel_line($w,$id);
  $strength[$id]=kf_team_attributes($w,$id);
  [, , , , $skills]=kf_match_staff($w,$id);
  $coaching[$id]=kf_duel_coaching($skills,($w['simulationTeam']??'main')==='youth');
 }
 $goals=[];
 foreach($clubs as $i=>$id){
  $other=$clubs[1-$i];
  $cfg=$w['tactics'][$id]??[];$opp=$w['tactics'][$other]??[];
  $attack=['balanced'=>1,'attack'=>1.12,'defense'=>.86];
  $defense=['balanced'=>1,'attack'=>.91,'defense'=>1.12];
  $tactics=$attack[$cfg['style']??'balanced']*kf_tactic_factors($cfg)['attack']/($defense[$opp['style']??'balanced']*kf_tactic_factors($opp)['defense']);
  $seed=$w['seed'].'|'.$w['season'].'|'.$event['id'].'|'.$id;
  for($chance=0;$chance<10;$chance++){
   $key=$seed.'|shot|'.$chance;
   $minute=$start+1+kf_rand($key.'minute',45);
   $active=fn($p)=>!isset($sent[$p['id']])&&($dismissed[$p['id']]??91)>$minute;
   $team=array_filter($lines[$id],$active);$rivals=array_filter($lines[$other],$active);
   $mid=kf_duel_midfielder($team,$key.'build');$press=kf_duel_midfielder($rivals,$key.'press');
   $numbers=(count($team)-count($rivals))*.026;
   $ours=kf_duel_units($team);$theirs=kf_duel_units($rivals);
   $support=($ours['control']-$theirs['control'])*.003+($strength[$id]['control']-$strength[$other]['control'])*.001;
   $entry=.62+(kf_duel_control($mid)-kf_duel_control($press))*.0035+$support+$numbers+($i===0?.025:0);
   $entry+=($coaching[$id]['build']-$coaching[$other]['build'])*.0008;
   if(!kf_duel_chance($key.'entry',$entry*$tactics))continue;
   $shooter=kf_scorer($w,array_filter($team,fn($p)=>$p['position']!=='ВРТ'),$key.'shooter',true);
   if(!$shooter)continue;
   $defenders=array_values(array_filter($rivals,fn($p)=>$p['position']==='ЗАЩ'));
   $marker=$defenders?$defenders[kf_rand($key.'marker',count($defenders))]:$press;
   $skills=$shooter['skills'];
   $dribble=.48*$skills['dribbling']+.32*$skills['pace']+.20*$skills['attack'];
   $mark=$marker ? .75*$marker['skills']['defense']+.25*$marker['skills']['pace'] : 0;
   $attackEdge=.68*($dribble-$mark)+.32*($ours['attack']-$theirs['defense']);
   $shot=.56+$attackEdge*.0065+$numbers+($coaching[$id]['build']-$coaching[$other]['block'])*.0008;
   if(!kf_duel_chance($key.'shot',$shot))continue;
   $finishing=.78*(.86*$skills['attack']+.14*$skills['dribbling'])+.22*$ours['attack'];
   $resistance=.90*$theirs['keeping']+.10*$theirs['defense'];
   $conversion=.20+($finishing-$resistance)*.0047+($coaching[$id]['finish']-$coaching[$other]['block'])*.00045;
   if(!kf_duel_chance($key.'finish',min(.70,$conversion)))continue;
   $goals[]=['minute'=>$minute,'side'=>$i===0?'home':'away','player'=>$shooter['name'],'playerId'=>$shooter['id'],'country'=>$shooter['country']??null,'club'=>$id];
  }
 }
 return $goals;
}


function kf_half(array $w,array $event,array $m,int $half,array $pastCards=[]): array {
 $copy=$w;$copy['matchLineup']=true;if(!empty($event['friendly']))$copy['friendlyLineup']=true;$start=45*($half-1);
 $e=['id'=>$event['id'].'-half-'.$half,'type'=>'league','scale'=>.5];
 $played=$half===2?array_merge($m['live']['first']['cards']??[],$pastCards):$pastCards;
 $sent=[];$booked=[];$reds=[];
 foreach($played as $card){
  $id=$card['club'];$pid=$card['playerId'];
  if($card['color']==='red'){$sent[$id][$pid]=true;$reds[]=$pid;}
  else $booked[$pid]=true;
 }
 $copy['sentOff']=$sent;
 foreach($m['live']['lineups'] as $id=>$line){
  $copy['tactics'][$id]=array_merge($w['tactics'][$id]??[],['lineup'=>$line,'formation'=>$m['live']['formations'][$id]??kf_lineup_slots($w,$id)['formation'],'style'=>$m['styles'][$id]??'balanced']);
  if($half===2){
   $report=['initial'=>$m['live']['initial']??$m['live']['lineups'],'substitutions'=>$m['live']['adjusted']??[]];
   foreach(kf_roster($w,$id) as $p)if(in_array($p['id'],$line,true)){
    $minutes=max(0,kf_match_minutes($report,$id,$p['id'])-45);
    if($minutes)kf_fatigue_add($copy,$p,(int)ceil((10+(($copy['tactics'][$id]['press']??'normal')==='high'?2:0))*$minutes/45));
   }
  }
 }
 $draw=kf_match_cards($copy,$e,$m,$m['live']['lineups'],$start,45,$reds,$warnings);
 $cards=[];$dismissed=[];$cutoff=$pastCards?($m['live']['minute']??$start):$start;
 foreach($draw as $card){
  if($card['minute']<=$cutoff)continue;
  $pid=$card['playerId'];$id=$card['club'];if(isset($dismissed[$pid]))continue;$cards[]=$card;
  if($card['color']==='yellow'){
   if(!isset($booked[$pid])){$booked[$pid]=true;continue;}
   $card['color']='red';$card['secondYellow']=true;$cards[]=$card;
  }
  $dismissed[$pid]=$card['minute'];
 }
 $goals=kf_half_goals($copy,$e,$m,$start,array_fill_keys($reds,true),$dismissed);
 usort($goals,fn($a,$b)=>$a['minute']<=>$b['minute']?:strcmp($a['side'],$b['side']));
 $warnings=array_values(array_filter($warnings,fn($x)=>$x['minute']<($dismissed[$x['playerId']]??91)));
 $homeGoals=count(array_filter($goals,fn($goal)=>$goal['side']==='home'));
 return ['hg'=>$homeGoals,'ag'=>count($goals)-$homeGoals,'goals'=>$goals,'cards'=>$cards,'warnings'=>$warnings];
}
function kf_prepare_fixture(array &$w,array $event,array $m): void {
 if(!empty($event['scheduled']))return;
 foreach([$m['home'],$m['away']] as $id)kf_staff_prepare($w,$id,!empty($event['youth']),$id===$m['home']?$m['away']:$m['home'],$event['id'].'-live');
}
function kf_start_live(array &$w,array &$m,int $now,string $slot='event'): void {
 if(isset($m['live'])||$m['hg']!==null)return;
 $event=$w[$slot];kf_prepare_fixture($w,$event,$m);
 $matchWorld=kf_fixture_world($w,$event,$m);
 $m=kf_fixture_start($matchWorld,$event,$m,true,true);
 $state=['day'=>kf_clock($w),'fatigue'=>[],'bans'=>[],'injuries'=>[],'medical'=>[],'tactics'=>[],'staff'=>[]];
 foreach([$m['home'],$m['away']] as $id){
  $ids=$m['live']['players'][$id];
  $state['fatigue']+=array_column($ids,'fatigue','id');
  $state['bans']+=array_intersect_key($w['cardBans']??[],$ids);
  $state['injuries'][$id]=$w['injuries'][$id]??[];
  $state['medical'][$id]=$w['medicalStaff'][$id]??[];
  if(isset($matchWorld['tactics'][$id]))$state['tactics'][$id]=$matchWorld['tactics'][$id];
  $state['staff'][$id]=kf_match_staff($matchWorld,$id);
 }
 $m['live']+=['start'=>$now,'halfAt'=>$now+25,'secondAt'=>$now+45,'end'=>$now+70,'minute'=>0,'phase'=>'first','kickoff'=>$state];
 $w[$slot]['deadline']=max($w[$slot]['deadline'],$now+70);
}
function kf_live_tick(array &$w,int $now,string $slot='event'): void {
 if(empty($w[$slot])||$w[$slot]['complete'])return;
 foreach($w[$slot]['matches'] as &$m){
  if($m['hg']!==null||!isset($m['live']))continue;
  $l=&$m['live'];
  if(isset($l['pause'])){
   if($now<$l['pause']['until'])continue;
   kf_unfreeze_match($l,$now);
  }
  if($now<$l['halfAt']){$l['minute']=max(0,min(44,(int)floor(($now-$l['start'])*45/25)));continue;}
  if($now<$l['secondAt']){$l['phase']='half';$l['minute']=45;continue;}
  $matchWorld=null;
  if(!isset($l['second'])){
   $matchWorld=kf_fixture_world($w,$w[$slot],$m);
   kf_fixture_second($matchWorld,$w[$slot],$m);
  }
  $l['phase']='second';$l['minute']=min(90,45+(int)floor(($now-$l['secondAt'])*45/25));
  if($now<$l['end'])continue;
  unset($l);
  $m=kf_fixture_result($matchWorld??kf_fixture_world($w,$w[$slot],$m),$w[$slot],$m);
 }
 unset($m,$l);kf_finish($w,$slot);
}
// A pause belongs to one fixture. Its owner can resume early, both clients see the same server deadline.
function kf_unfreeze_match(array &$live,int $at): void {
 $pause=$live['pause'];$delta=max(0,min($at,$pause['until'])-$pause['at']);
 if($live['phase']==='first'){$live['start']+=$delta;$live['halfAt']+=$delta;}
 $live['secondAt']+=$delta;$live['end']+=$delta;
 unset($live['pause']);
}
function kf_match_slot(array $w,mixed $id): string {
 if(is_string($id)&&$id===($w['academyEvent']['id']??null))return 'academyEvent';
 return is_string($id)&&$id===($w['youthEvent']['id']??null)?'youthEvent':'event';
}
function kf_pause_match(array &$w,string $uid,array $v,int $now,bool $resume): void {
 $id=kf_mine($w,$uid);$slot=kf_match_slot($w,$v['event']??null);
 if(!$id||empty($w[$slot])||!empty($w[$slot]['complete'])||($v['event']??null)!==$w[$slot]['id'])throw new DomainException('Матч изменился.');
 kf_employee_guard($w,$id,$uid,'live-adjust',[]);if($slot==='youthEvent')kf_assert_youth_controller($w,$id,$uid);
 if($slot==='academyEvent'&&kf_academy_controller($w,$id)!==$uid)throw new DomainException('Матчем академии управляет тренер.');
 foreach($w[$slot]['matches'] as $i=>$match){
  if($match['hg']!==null||!isset($match['live'])||!in_array($id,$match['humans'],true))continue;
  $l=&$w[$slot]['matches'][$i]['live'];
  if($resume){
   if(($l['pause']['club']??null)!==$id||$now>=$l['pause']['until']||($v['pauseAt']??null)!==$l['pause']['at'])throw new DomainException('Пауза завершена или запрошена соперником.');
   if(isset($v['lineup'])||isset($v['style']))kf_live_adjust($w,$uid,$v,$now,true);
   kf_unfreeze_match($l,$now);return;
  }
  if(isset($l['pause'])||!empty($l['pauseUsed'][$id])||!in_array($l['phase'],['first','second'],true)||$now>=$l['end'])
   throw new DomainException('Одна пауза на команду за матч. В перерыве замены уже доступны.');
  $l['pause']=['club'=>$id,'at'=>$now,'until'=>$now+30];$l['pauseUsed'][$id]=true;
  return;
 }
 throw new DomainException('Нет текущего матча.');
}
function kf_live_adjust(array &$w,string $uid,array $v,int $now,bool $resuming=false): void {
 $id=kf_mine($w,$uid);$slot=kf_match_slot($w,$v['event']??null);$youth=$slot==='youthEvent';if(!$id||($v['event']??null)!==($w[$slot]['id']??null))throw new DomainException('Матч изменился.');
 if($youth)kf_assert_youth_controller($w,$id,$uid);
 if($slot==='academyEvent'&&kf_academy_controller($w,$id)!==$uid)throw new DomainException('Матчем академии управляет тренер.');
 foreach($w[$slot]['matches'] as &$m){
  if($m['hg']!==null||!isset($m['live'])||!in_array($id,$m['humans'],true))continue;
  $l=&$m['live'];
  $paused=$resuming&&($l['pause']['club']??null)===$id&&$now<$l['pause']['until'];
  if(!$paused&&($resuming||isset($l['pause'])||$now<$l['halfAt']||$now>=$l['secondAt']))throw new DomainException('Для замены поставьте матч на паузу или дождитесь перерыва.');
  $line=$v['lineup']??[];$style=$v['style']??'';$matchWorld=kf_fixture_world($w,$w[$slot],$m);$ps=kf_active_roster($matchWorld,$id);$old=$l['lineups'][$id];
  $prev=$l['adjusted'][$id]??['out'=>[],'in'=>[]];
  if(!is_array($line)||count($line)!==11||array_values($line)!==$line||count(array_filter($line,'is_string'))!==11||count(array_unique($line))!==11||array_diff($line,array_column($ps,'id'))||!in_array($style,['balanced','attack','defense'],true))throw new DomainException('Проверьте состав и тактику.');
  if(empty($w[$slot]['friendly'])&&array_filter($line,fn($pid)=>kf_suspended($w,$pid)))throw new DomainException('Дисквалифицированного футболиста нельзя выпустить на поле.');
  $out=array_values(array_diff($old,$line));$in=array_values(array_diff($line,$old));
  if(array_intersect($line,$prev['out'])||count($prev['out'])+count($out)>5)throw new DomainException('Максимум пять замен. Заменённый игрок не может вернуться.');
  $selected=array_filter($ps,fn($p)=>in_array($p['id'],$line,true));
  if((!isset($matchWorld['tactics'][$id]['formation'])&&count(array_filter($selected,fn($p)=>$p['position']==='ВРТ'))!==1)||array_filter($line,fn($p)=>kf_injured($w,$id,$p)))throw new DomainException('Проверь вратаря и травмированных.');
  $minute=$paused?$l['minute']:45;
  foreach(array_merge($l['first']['cards']??[],$l['second']['cards']??[]) as $card){
   if($card['minute']>$minute||$card['club']!==$id||$card['color']!=='red')continue;
   $playerSlot=array_search($card['playerId'],$old,true);
   if($playerSlot!==false&&$line[$playerSlot]!==$card['playerId'])throw new DomainException('Удалённого футболиста заменять нельзя.');
  }
  $changed=$line!==$old||($m['styles'][$id]??'balanced')!==$style;
  if($slot!=='academyEvent'&&$changed&&kf_tactics_locked($w,$id,$youth)&&!kf_tactic_editor($w,$id,$uid))throw new DomainException('Состав и тактика закреплены руководством.');
  if($paused&&!$changed)return;
  $moves=$prev['moves']??[];
  if(!$moves&&$prev['out'])$moves[]=['minute'=>45,'out'=>$prev['out'],'in'=>$prev['in']];
  if($out)$moves[]=['minute'=>$minute,'out'=>$out,'in'=>$in];
  $l['lineups'][$id]=$line;$l['adjusted'][$id]=['out'=>array_merge($prev['out'],$out),'in'=>array_merge($prev['in'],$in),'moves'=>$moves];$m['styles'][$id]=$style;
  $copy=$matchWorld;$copy['matchLineup']=true;if(!empty($w[$slot]['friendly']))$copy['friendlyLineup']=true;$copy['tactics'][$id]=array_merge($matchWorld['tactics'][$id]??[],['lineup'=>$line,'formation'=>$l['formations'][$id],'style'=>$style]);
  $l['strength'][$id]=array_map(fn($v)=>round($v,1),kf_team_attributes($copy,$id));
  if($paused){
   // The score and events already broadcast cannot be changed by a substitution.
   $half=$l['phase']==='first'?1:2;$key=$half===1?'first':'second';
   $played=fn($x)=>$x['minute']<=$minute;
   $pastCards=array_values(array_filter($l[$key]['cards']??[],$played));
   $fresh=kf_half($matchWorld,$w[$slot],$m,$half,$pastCards);
   foreach(['goals','cards','warnings'] as $kind){
    $l[$key][$kind]=array_merge(array_values(array_filter($l[$key][$kind]??[],$played)),array_values(array_filter($fresh[$kind],fn($x)=>$x['minute']>$minute)));
   }
   foreach(['home'=>'hg','away'=>'ag'] as $side=>$score)$l[$key][$score]=count(array_filter($l[$key]['goals'],fn($g)=>$g['side']===$side));
  }
  if(!$paused&&($v['continue']??false)===true){
   $l['halfReady'][$id]=true;
   if(!array_diff($m['humans'],array_keys($l['halfReady']))){
    $l['end']-=$l['secondAt']-$now;$l['secondAt']=$now;
    kf_fixture_second($matchWorld,$w[$slot],$m);$l['phase']='second';$l['minute']=45;
   }
  }
  return;
 }
 throw new DomainException('Нет текущего матча.');
}
function kf_live_public(array $l): array {$minute=$l['minute'];$goals=array_values(array_filter(array_merge($l['first']['goals'],$l['second']['goals']??[]),fn($g)=>$g['minute']<=$minute));return ['minute'=>$minute,'phase'=>$l['phase'],'start'=>$l['start']??null,'halfReady'=>array_keys($l['halfReady']??[]),'secondAt'=>$l['secondAt'],'pause'=>$l['pause']??null,'pauseUsed'=>$l['pauseUsed']??[],'substitutions'=>$l['adjusted']??[],'initial'=>$l['initial']??$l['lineups'],'warnings'=>array_values(array_filter(array_merge($l['first']['warnings']??[],$l['second']['warnings']??[]),fn($x)=>$x['minute']<=$minute)),'cards'=>array_values(array_filter(array_merge($l['first']['cards']??[],$l['second']['cards']??[]),fn($x)=>$x['minute']<=$minute)),'lineups'=>$l['lineups'],'formations'=>$l['formations']??[],'players'=>$l['players']??[],'strength'=>$l['strength']??[],'goals'=>$goals,'hg'=>count(array_filter($goals,fn($g)=>$g['side']==='home')),'ag'=>count(array_filter($goals,fn($g)=>$g['side']==='away'))];}
function kf_scheduled_ready(array &$w,int $at): void {
 foreach($w['event']['matches'] as &$m){if($m['hg']!==null)continue;$m['mode']='normal';$m['readyDeadline']=$at+120;
 foreach($m['humans'] as $club)kf_calendar_mail($w,$club,$w['event']['id'].'-soon-ready-'.$club,'До начала матча 2 минуты','Соперник: '.$w['clubs'][$m['home']===$club?$m['away']:$m['home']]['name'].'. Нажмите «Играть» в блоке «Следующая игра». Через 2 минуты матч начнётся автоматически.');
 }unset($m);
}
function kf_resolve_invites(array &$w,int $now): void {
 if(empty($w['event'])||$w['event']['complete'])return;
 foreach($w['event']['matches'] as &$m){
  if($m['hg']!==null||isset($m['live'])||!isset($m['inviteDeadline'])||$now<$m['inviteDeadline'])continue;
  if(($m['mode']??'instant')==='normal')kf_start_live($w,$m,$m['inviteDeadline']);else $m=kf_sim($w,$w['event'],$m);
  $m['autoStarted']=true;
 }unset($m);kf_finish($w);
}
function kf_youth_tick(array &$w,int $now): bool {
 if(empty($w['youthEvent'])||$w['youthEvent']['complete'])return false;
 $before=$w['youthEvent'];
 foreach($w['youthEvent']['matches'] as &$m){
  if($m['hg']===null&&!isset($m['live'])&&$now>=$m['readyDeadline']){
   // With nobody watching, finish on the same engine instead of delaying the standings.
   $m=kf_play_fixture($w,$w['youthEvent'],$m);$m['autoStarted']=true;
  }
 }
 unset($m);kf_live_tick($w,$now,'youthEvent');
 return $before!==$w['youthEvent'];
}
function kf_shared_tick(array &$w,int $now): bool {
 $youthChanged=kf_youth_tick($w,$now);if(($w['calendar']['status']??'')!=='running')$youthChanged=kf_academy_tick($w,$now)||$youthChanged;
 $before=serialize([$w['event'],$w['playerLoans']??[]]);kf_resolve_invites($w,$now);if(!empty($w['event']['scheduled'])&&!$w['event']['complete']){foreach($w['event']['matches'] as &$m)if($m['hg']===null&&!isset($m['live'])&&isset($m['readyDeadline'])&&$now>=$m['readyDeadline']){kf_start_live($w,$m,$m['readyDeadline']);$m['autoStarted']=true;}unset($m);}kf_live_tick($w,$now);
 if(!empty($w['event'])&&!$w['event']['complete']&&$now>=$w['event']['deadline']){
  foreach($w['event']['matches'] as &$m)if($m['hg']===null&&!isset($m['live'])){$m=kf_sim($w,$w['event'],$m);$m['autoStarted']=true;}unset($m);kf_finish($w);
 }
 kf_return_loans($w);return $youthChanged||serialize([$w['event'],$w['playerLoans']??[]])!==$before;
}
function kf_advance_shared(array &$w,string $uid,?string $expected,int $now): void {if(isset($w['calendar']))throw new DomainException('Календарь работает автоматически.');
 if(!kf_mine($w,$uid))throw new DomainException('Сначала создай или возглавь клуб.');
 if(($w['event']['id']??null)!==$expected)throw new DomainException('Календарь уже изменился. Обнови страницу.');
 if(!empty($w['event'])&&!$w['event']['complete'])throw new DomainException('Дождись завершения текущих матчей.');
 kf_return_loans($w);$w['event']=null;$next=kf_next($w);if(!$next){kf_new_season($w);kf_return_loans($w);$next=kf_next($w);}if($next['type']==='league'&&!isset($next['extra']))kf_youth_round($w);kf_start($w,$next,$now);kf_finish($w);
}
function kf_found_crest($v,string $color): array {
 if($v===null)$v=['primary'=>$color,'secondary'=>'#f7cc56','ink'=>'#f7f0d7','border'=>'#e8eef4','shape'=>'shield','pattern'=>'stripe','symbol'=>'futbol'];
 if(!is_array($v))throw new DomainException('Некорректная эмблема.');
 $allowed=['shape'=>['shield','round','diamond','hex','classic','oval','square','pennant','diamond-dynamo','diamond-spartak'],'pattern'=>['plain','stripe','diagonal','split','hoops','quarters','chevron','center','check','sash','border','rays'],'symbol'=>['futbol','mountain','dragon','crown','bolt','fire','star','horse-head','anchor','tree','tower-observation','horse','cat','dog','crow','dove','fish','frog','hippo','otter','spider','paw','feather','chess-rook','chess-knight','archway','landmark','shield-halved','leaf','seedling','clover','sun','moon','snowflake','compass','gem','bullseye','trophy','water','car','motorcycle','truck','bus','car-side','bicycle','train','plane','helicopter','ship','rocket','tractor','building','city','bridge','church','mosque','monument','tower-broadcast','kiwi-bird','shrimp','worm','basketball','medal','flag','volleyball','baseball','dumbbell','person-running','snowman','cloud','umbrella','wind','volcano','globe','yin-yang','crosshairs','lightbulb','hourglass-half','key','hand-fist','infinity','heart','skull','letters','shirt','football-pitch','football-goal','football-boot','football-whistle','football-corner','football-cards','football-glove']];
 $out=[];foreach($allowed as $key=>$choices){if(!in_array($v[$key]??null,$choices,true))throw new DomainException('Выбери допустимый элемент эмблемы.');$out[$key]=$v[$key];}foreach(['primary','secondary','ink','border'] as $key)$out[$key]=kf_color($v[$key]??null);$letters=$v['letterText']??'';$font=$v['letterFont']??'classic';if(!is_string($letters)||!preg_match('/^[A-ZА-ЯЁ0-9]{0,4}$/uD',$letters)||!in_array($font,['classic','sport','serif','slab','mono','italic','script','wide'],true))throw new DomainException('Проверь буквы и шрифт эмблемы.');$out['letterText']=$letters;$out['letterFont']=$font;return $out;
}
const KF_FOUND_WALLET=25000;
function kf_career_can_found(array $w,?string $uid): bool {
 return $uid!==null&&kf_mine($w,$uid)===null&&($w['managers'][$uid]['wallet']??0)>=KF_FOUND_WALLET;
}
function kf_career_found_quote(array $w): array {
 $rate=kf_economy($w)['salaryPerKC'];
 $budget=intdiv(KF_FOUND_WALLET,$rate);
 return ['minimum'=>KF_FOUND_WALLET,'rate'=>$rate,'budget'=>$budget,'cost'=>$budget*$rate];
}
function kf_career_found(array &$w,string $uid,array $v): void {
 if(kf_mine($w,$uid)!==null)throw new DomainException('Создание клуба доступно свободному специалисту.');
 if(!kf_career_can_found($w,$uid))throw new DomainException('Для создания клуба нужно 25 000 личных ед.');
 if(($v['confirm']??null)!==true)throw new DomainException('Подтверди создание клуба и взнос из личного счёта.');
 $quote=kf_career_found_quote($w);
 if(isset($v['rate'])&&$v['rate']!==$quote['rate'])throw new DomainException('Курс изменился. Открой создание клуба заново.');
 $restart=kf_bank_restart($w,$uid);
 if($restart&&!$restart['slot'])throw new DomainException('В низшем дивизионе пока нет свободного места для нового клуба.');
 if($restart&&($v['club']??null)!==$restart['slot'])throw new DomainException('Места в лиге изменились. Обнови страницу создания клуба.');
 $trial=$w;
 $id=kf_found_shared($trial,$uid,$v);
 $trial['managers'][$uid]['wallet']-=$quote['cost'];
 $trial['wallets'][$id]=$quote['budget'];
 kf_audit($trial,'found-capital',$id,'Взнос президента из личных средств',$quote['budget']);
 unset($trial['bankRestart'][$uid]);
 $w=$trial;
}
function kf_found_shared(array &$w,string $uid,array $v): string {
 if(kf_mine($w,$uid))throw new DomainException('У тебя уже есть клуб в сезоне.');
 $name=kf_text($v['name']??null,120);$city=kf_text($v['city']??null,100);$color=kf_color($v['color']??null);
 foreach($w['clubs'] as $club)if($club['name']===$name)throw new DomainException('Такое название клуба уже занято.');
 $id=$v['club']??null;
 if(!is_string($id)||!isset($w['clubs'][$id])||!empty($w['clubs'][$id]['customLeagueOnly'])||$w['clubs'][$id]['owner']!==null||!empty($w['clubs'][$id]['bankrupt'])||!empty($w['clubs'][$id]['bankOwned']))throw new DomainException('Выберите свободный клуб.');
 if(kf_loan_involved($w,$id))throw new DomainException('Клуб участвует в аренде. Выбери другой слот.');if((int)$w['clubs'][$id]['level']!==kf_max_division($w))throw new DomainException('Новый клуб можно создать только в низшем дивизионе.');
 // Preserve slot, standings and match identifiers. Regenerate the new club roster independently.
 if(array_key_exists('logo',$v)||array_key_exists('customLogo',$v))throw new DomainException('Своя эмблема доступна только после покупки услуги в магазине.');$crest=kf_found_crest($v['crest']??null,$color);$nameMode=$v['nameMode']??'auto';if(!in_array($nameMode,['auto','caucasus','russia','world'],true))throw new DomainException('Выбери стиль генерации имён.');$old=$w['clubs'][$id];$backup=['club'=>$old,'data'=>[],'founder'=>$uid];foreach(['extraPlayers','wallets','inventory','rosterOverrides','youthOverrides','reserveSelection','injuries','medicalStaff','tactics','youthTactics','trainingUsed','clubXP','scoutStaff','staffDevelopment','staffScoutDevelopment','youthGraduates','teamChemistry','trainingReports','teamTrainingDays','freeTeamTraining','playerSettlements','stadiums','hotels','clubFinance'] as $key)if(isset($w[$key][$id]))$backup['data'][$key]=$w[$key][$id];$w['foundedBackups'][$id]=$backup;$w['clubs'][$id]=['id'=>$id,'name'=>$name,'city'=>$city,'level'=>$old['level'],'origin'=>$old['level'],'color'=>$crest['primary'],'crest'=>$crest,'nameMode'=>$nameMode,'owner'=>$uid,'president'=>true,'profession'=>'president','rosterSeed'=>bin2hex(random_bytes(16))];
 $w['extraPlayers'][$id]=[];$w['wallets'][$id]=1000;$w['inventory'][$id]=['logos'=>0,'kits'=>[]];foreach(['rosterOverrides','youthOverrides','reserveSelection','injuries','medicalStaff','tactics','youthTactics','trainingUsed','clubXP','scoutStaff','staffDevelopment','staffScoutDevelopment','youthGraduates','teamChemistry','trainingReports','teamTrainingDays','freeTeamTraining','playerSettlements','stadiums','hotels','clubFinance'] as $key)unset($w[$key][$id]);kf_manager_ensure($w,$uid);kf_contract($w,$uid,$id);
 // A fixture already drawn is not rewritten; the new manager participates from the next event.
 kf_audit($w,'found',$id,'Основание клуба · '.$name);
 return $id;
}
function kf_tick(array &$w,int $now): bool {if(isset($w['calendar']))return $w['calendar']['status']==='running'?kf_calendar_tick($w,$now):kf_shared_tick($w,$now);if(($w['sharedCareerVersion']??0)===1)return kf_shared_tick($w,$now);$before=serialize($w);if($w['event']){if($now>=$w['event']['deadline']){if(!$w['event']['complete']){foreach($w['event']['matches'] as &$m)if($m['hg']===null)$m=kf_sim($w,$w['event'],$m);unset($m);kf_finish($w);} $w['event']=null;}else kf_finish($w);}
 if(!$w['event']){$next=kf_next($w);if(!$next){kf_new_season($w);$next=kf_next($w);}kf_start($w,$next,$now);kf_finish($w);}return serialize($w)!==$before;}
function kf_mine(array $w,?string $uid): ?string {if($uid===null)return null;foreach($w['clubs'] as $id=>$c)if($c['owner']===$uid)return $id;foreach($w['employees']??[] as $id=>$jobs)if(isset($w['clubs'][$id])&&$w['clubs'][$id]['owner']!==null)foreach($jobs as $job)if($job['uid']===$uid)return $id;return null;}
function kf_claim(array &$w,string $uid,string $id,?string $profession=null,?array $offer=null): void {if(kf_mine($w,$uid))throw new DomainException('У тебя уже есть клуб в общем мире.');if(!isset($w['clubs'][$id])||$w['clubs'][$id]['owner']!==null||!empty($w['clubs'][$id]['bankrupt'])||!empty($w['clubs'][$id]['bankOwned']))throw new DomainException('Клуб уже занят или не существует.');$shared=!empty($w['sharedCareerVersion']);if($shared)kf_manager_ensure($w,$uid);$w['clubs'][$id]['owner']=$uid;kf_staff_dev_reset($w,$id,'club-manager');unset($w['sportPolicies'][$id],$w['tacticProposals'][$id],$w['sportGoals'][$id]);unset($w['clubs'][$id]['president'],$w['clubs'][$id]['clubManager'],$w['clubs'][$id]['profession'],$w['managers'][$uid]['promotion'],$w['managers'][$uid]['financialWarning']);if($profession!==null)$w['clubs'][$id]['profession']=$profession;if($shared)kf_contract($w,$uid,$id,0,false,$offer);}
function kf_ready(array &$w,string $uid,string $event,string $style,?int $now=null,string $mode='instant'): void {$now=$now??time();$slot=kf_match_slot($w,$event);$youth=$slot==='youthEvent';if(!in_array($mode,['instant','normal','quick'],true))throw new DomainException('Неверный режим матча.');$id=kf_mine($w,$uid);if(!$id||!in_array($style,['balanced','attack','defense'],true)||!$w[$slot]||$w[$slot]['id']!==$event||$w[$slot]['complete'])throw new DomainException('Матч недоступен или событие изменилось.');
 if($youth)kf_assert_youth_controller($w,$id,$uid);
 if($slot==='academyEvent'){
  if(kf_academy_controller($w,$id)!==$uid)throw new DomainException('Матчем академии управляет тренер.');
  $style=$w['academies'][$id]['tactics']['style']??'balanced';
 }elseif(kf_tactics_locked($w,$id,$youth)&&!kf_tactic_editor($w,$id,$uid))$style=$w[$youth?'youthTactics':'tactics'][$id]['style']??'balanced';
 foreach($w[$slot]['matches'] as &$m){if($m['hg']!==null||isset($m['live'])||!in_array($id,$m['humans'],true))continue;if(isset($m['readyDeadline'])&&$now>=$m['readyDeadline'])throw new DomainException('Время ожидания истекло. Обновите результат.');if(isset($m['inviteDeadline'])&&$now>=$m['inviteDeadline'])throw new DomainException('Время ожидания истекло. Обнови результат.');if($mode==='quick'){
  if(count($m['humans'])!==1)throw new DomainException('Быстрый расчёт доступен в матче против ИИ.');
  $m['styles'][$id]=$style;
  kf_prepare_fixture($w,$w[$slot],$m);
  $m=kf_play_fixture($w,$w[$slot],$m);
  unset($m);kf_finish($w,$slot);return;
 }$m['mode']=isset($m['readyDeadline'])?'normal':($m['mode']??$mode);$m['styles'][$id]=$style;if(($w['sharedCareerVersion']??0)===1&&count($m['humans'])===2&&!isset($m['inviteDeadline'])&&!isset($m['readyDeadline'])){$m['invitedBy']=$id;$m['inviteDeadline']=$now+KF_INVITE_WINDOW;$w[$slot]['deadline']=max($w[$slot]['deadline'],$m['inviteDeadline']);}$ready=true;foreach($m['humans'] as $human)if(!isset($m['styles'][$human]))$ready=false;if($ready){if($m['mode']==='normal')kf_start_live($w,$m,$now,$slot);else $m=kf_sim($w,$w[$slot],$m);}unset($m);kf_finish($w,$slot);return;}unset($m);throw new DomainException('Нет ожидающего матча твоего клуба.');}
function kf_dashboard_next(array $w,?string $uid): array {
 $id=kf_mine($w,$uid);if(!$id)return ['next'=>null,'youthNext'=>null];
 $e=$w['event'];$c=kf_calendar_public($w);$plan=$w['calendar']['plan']??null;
 $active=$e&&!$e['complete'];$ownMatch=null;
 if($active)foreach($e['matches']??[] as $candidate)if(in_array($id,[$candidate['home']??null,$candidate['away']??null],true)){$ownMatch=$candidate;break;}
 $ownFinished=$ownMatch!==null&&($ownMatch['hg']??null)!==null;
 $activeLeague=$active&&($e['type']??null)==='league'&&empty($e['friendly'])&&!isset($e['extra']);
 $next=null;$youth=null;$draw=$plan['draw']??(!$active?kf_next($w):null);
 $day=$c['matchDay'];
 if($day===null&&(!$active||($activeLeague&&$ownFinished))){
  $anchor=!empty($e['scheduled'])?($e['day']??$c['day']):$c['day'];
  $day=max((int)$anchor+4,(int)$c['day']+3);
 }
 if($draw)foreach($draw['pairs'] as [$a,$b])if($a===$id||$b===$id){
  $next=['home'=>$a,'away'=>$b,'type'=>$draw['type'],'extra'=>$draw['extra']??null,'label'=>kf_extra_label($w,$draw),'day'=>$day,'at'=>$day!==null&&$c['nextAt']?$c['nextAt']+$c['daySeconds']*($day-$c['day']-1):null];break;
 }
 // If the club has finished its match, show its next league fixture immediately;
 // do not make it wait for unrelated matches in the same division to finish.
 $round=$w['round']+(int)$activeLeague;
 if($round<kf_official_rounds($w)&&empty($w['clubs'][$id]['customLeagueOnly'])){
  $ids=array_keys(array_filter($w['clubs'],fn($c)=>empty($c['customLeagueOnly'])&&$c['level']===$w['clubs'][$id]['level']));
  $schedule=kf_official_schedule($w,$w['clubs'][$id]['level']);$skip=[];
  if($day!==null&&!isset($draw['extra'])){
   foreach(kf_cup_calendar($w) as $fixture)if($fixture['day']!==null)$skip[$fixture['day']]=true;
   while(isset($skip[$day]))$day+=4;
  }else $day=null;
  $date=fn($d)=>$d!==null&&$c['nextAt']?$c['nextAt']+$c['daySeconds']*($d-$c['day']-1):null;
  $canProjectLeague=!$active||($activeLeague&&$ownFinished);
  $nextRound=$round;while($nextRound<kf_official_rounds($w)&&!isset($schedule[$nextRound])){$nextRound++;if($day!==null){$day+=4;while(isset($skip[$day]))$day+=4;}}
  if(!$next&&$canProjectLeague)foreach($schedule[$nextRound]??[] as [$a,$b])if($a===$id||$b===$id){
   $next=['home'=>$a,'away'=>$b,'type'=>'league','label'=>'Тур '.($nextRound+1),'day'=>$day,'at'=>$date($day)];break;
  }
  $round=$nextRound;if(isset($w['youthRounds'][$round])||($w['youthEvent']['round']??null)===$round){
   $round++;if($day!==null){$day+=4;while(isset($skip[$day]))$day+=4;}
  }
  while($round<kf_official_rounds($w)&&!isset($schedule[$round])){$round++;if($day!==null){$day+=4;while(isset($skip[$day]))$day+=4;}}
  foreach($schedule[$round]??[] as [$a,$b])if($a===$id||$b===$id){
   $yd=$day!==null?$day-1:null;
   $youth=['home'=>$a,'away'=>$b,'type'=>'league','label'=>'U19 · тур '.($round+1),'day'=>$yd,'at'=>$date($yd)];break;
  }
 }
 return ['next'=>$next,'youthNext'=>$youth];
}
function kf_player_injury_status(array $w,string $club,string $pid): ?array {
 $injury=$w['injuries'][$club][$pid]??null;
 if(!is_array($injury)||!kf_injured($w,$club,$pid))return null;
 return ['severity'=>$injury['severity']??null,'until'=>(int)$injury['until']];
}
function kf_public_player_injuries(array $w): object {
 $public=[];
 foreach($w['injuries']??[] as $club=>$injured)foreach($injured as $pid=>$entry){
  $status=kf_player_injury_status($w,(string)$club,(string)$pid);
  if($status!==null)$public[$pid]=$status;
 }
 return (object)$public;
}
function kf_club_overview(array $w,string $id,bool $youth=false,bool $academy=false): array {
 if(!isset($w['clubs'][$id]))throw new DomainException('Клуб не найден.');
 $level=$w['clubs'][$id]['level'];$copy=$w;
 if($academy){$copy=kf_academy_fixture($w,['home'=>$id,'away'=>$id]);$ps=kf_roster($copy,$id);$table=$w;$table['event']=null;$table['results']=array_values($w['academyRounds']??[]);$rows=kf_rows($table,$level);}
 else {$ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);if($youth){$copy['rosterOverrides'][$id]=$ps;$copy['extraPlayers'][$id]=[];$copy['tactics']=$w['youthTactics']??[];$copy['simulationTeam']='youth';$rows=kf_youth_tables($w)[$level];}else $rows=kf_rows($w,$level);}
 $rank=0;$record=['p'=>0,'w'=>0,'d'=>0,'l'=>0,'gf'=>0,'ga'=>0,'pts'=>0];foreach($rows as $i=>$r)if($r['id']===$id){$rank=$i+1;$record=$r;break;}
 $attributes=array_map(fn($n)=>(int)round($n),kf_team_attributes($copy,$id));
 $roster=[];foreach($ps as $p)$roster[]=['id'=>$p['id'],'number'=>$p['number'],'name'=>$p['name'],'country'=>$p['country'],'position'=>kf_player_position_detail($p),'age'=>$p['age'],'rating'=>$p['rating'],'aggression'=>kf_aggression($p),'ban'=>$w['cardBans'][$p['id']]??null,'fatigue'=>kf_fatigue($w,$p['id']),'injury'=>kf_player_injury_status($w,$id,$p['id'])];
 return ['rank'=>$rank,'total'=>count($rows),'rating'=>kf_lineup_rating($copy,$id),'players'=>count($ps),'attributes'=>$attributes,'record'=>$record,'roster'=>$roster,'automation'=>!$academy&&kf_auto_club($w,$id)?kf_auto_progress($w,$id):null];
}
function kf_public(array $w,?string $uid,?PDO $db=null): array {
 // Fast committed snapshots must initialise the viewer on a private copy just
 // as a normal authenticated state request does, without touching saved data.
 $viewerAccount=null;
 if($uid!==null&&isset($w['managers'][$uid])){
  $club=kf_mine($w,$uid);$role=$club===null?null:kf_user_role($w,$club,$uid);
  if(!isset($w['managers'][$uid]['skillAttributes']))$viewerAccount=kf_staff_account_manager($db,$uid);
  $w['managers'][$uid]=kf_staff_career_snapshot($w['managers'][$uid],$role,$viewerAccount??[]);
 }
 $clubs=[];$retiredClubs=[];foreach($w['clubs'] as $c){if(!empty($c['retired'])){$retiredClubs[]=array_intersect_key($c,array_flip(['id','name','level','color','crest','logo','retired','retiredSeason']));continue;}$c['managed']=$c['owner']!==null||!empty($c['bankrupt'])||!empty($c['bankOwned']);unset($c['clubManager'],$c['coaches'],$c['staffTasks']);$c['clubLevel']=1+intdiv($w['clubXP'][$c['id']]??0,100);unset($c['owner'],$c['origin'],$c['rosterSeed'],$c['formerFounder']);$clubs[]=$c;}$tables=[];for($l=1;$l<=kf_max_division($w);$l++)$tables[$l]=kf_rows($w,$l);$viewer=kf_mine($w,$uid);$clean=function($e)use($viewer,$w){$e['label']=kf_extra_label($w,$e);foreach($e['matches'] as &$m){$m['ready']=array_keys($m['styles']);$styles=$m['styles'];unset($m['styles']);if(isset($m['live'])){$m['live']=kf_live_public($m['live']);$m['live']['myStyle']=$styles[$viewer]??null;}}unset($m);return $e;};$event=$w['event']?$clean($w['event']):null;$history=array_map($clean,$w['results']);$cups=[];foreach(['cup','super'] as $type)$cups[$type]=array_map($clean,$w[$type]);return ['calendar'=>kf_calendar_public($w),'playerInjuries'=>kf_public_player_injuries($w),'cupCalendar'=>kf_cup_calendar($w),'friendlies'=>array_values(array_filter($w['friendlies']??[],fn($f)=>in_array(kf_mine($w,$uid),[$f['from'],$f['to']],true))),'sharedCareer'=>($w['sharedCareerVersion']??0)===1,'season'=>$w['season'],'round'=>$w['round'],'clubs'=>$clubs,'retiredClubs'=>$retiredClubs,'officialLeagues'=>kf_official_public($w),'seasonRounds'=>kf_official_rounds($w),'khGroupRoundCount'=>kf_kh_group_rounds($w),'tables'=>$tables,'event'=>$event,'youthEvent'=>!empty($w['youthEvent'])?$clean($w['youthEvent']):null,'results'=>$history,'cups'=>$cups,'khGroups'=>kf_kh_group_public($w),'khGroupStages'=>count($w['khGroupStages']??[]),'last'=>$w['last'],'mine'=>$viewer,'profileSpecialty'=>$uid!==null?kf_profile_specialty($w,$uid,$viewer):null,'manager'=>$uid!==null&&isset($w['managers'][$uid])?kf_manager_mail_public($w['managers'][$uid],$w):null,'managerLevel'=>$uid!==null?kf_manager_level($w['managers'][$uid]??[]):null,'careerDivisions'=>kf_career_divisions($w,$uid),'jobOffers'=>$uid!==null?kf_job_offers($w,$uid):[],'transfers'=>kf_transfer_public($w,$uid),'marketAdvanced'=>kf_market_public($w,$uid),'scoutNetwork'=>kf_scout_public($w,$uid),'transferHistory'=>($mid=kf_mine($w,$uid))?array_values(array_filter($w['transferHistory']??[],fn($x)=>$x['from']===$mid||$x['to']===$mid)):[],'youthTables'=>($youthTables=kf_youth_tables($w)),'youthRounds'=>array_values($w['youthRounds']??[]),'development'=>$uid!==null&&($own=kf_mine($w,$uid))?['manageYouth'=>kf_youth_controller($w,$own)===$uid,'main'=>kf_fatigue_public($w,kf_roster($w,$own)),'youth'=>kf_fatigue_public($w,kf_youth_roster($w,$own)),'graduates'=>kf_youth_graduate_public($w,$own),'staff'=>$w['medicalStaff'][$own]??[],'doctor'=>kf_doctor_public($w,$own),'injuries'=>array_filter($w['injuries'][$own]??[],fn($pid)=>kf_injured($w,$own,(string)$pid),ARRAY_FILTER_USE_KEY),'tactics'=>$w['tactics'][$own]??null,'youthTactics'=>$w['youthTactics'][$own]??null,'trainingUsed'=>$w['trainingUsed'][$own]??[],'clock'=>kf_clock($w),'discipline'=>kf_player_discipline($w,$own),'training'=>kf_training_public($w,$own),'loans'=>kf_loans_public($w,$own)]:null,'economy'=>kf_economy($w),'extraTournaments'=>kf_extra_public($w),'store'=>kf_store_public($w,$uid,$db,$viewerAccount),'hotel'=>!empty($own)?kf_hotel_public($w,$own,$uid):null,'divisionRates'=>array_map(fn($l)=>kf_division_rates($w,$l),array_combine(range(1,kf_max_division($w)),range(1,kf_max_division($w)))),'stadium'=>!empty($own)?kf_stadium_public($w,$own,$uid,$tables[$w['clubs'][$own]['level']],$youthTables[$w['clubs'][$own]['level']]):null,'academy'=>!empty($own)?kf_academy_public($w,$own,$uid):null,'academyEvent'=>!empty($own)&&!empty($w['academyEvent'])?$clean($w['academyEvent']):null,'dashboard'=>kf_dashboard_next($w,$uid),'nextDraw'=>['cup'=>kf_draw($w,'cup'),'super'=>kf_draw($w,'super')]];}
require_once __DIR__.'/db-bootstrap.php';
if(defined('KF_WORLD_TEST'))return;
ini_set('display_errors','0');
 if(!ini_get('zlib.output_compression')&&function_exists('ob_gzhandler'))ob_start('ob_gzhandler');
 header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
function kf_reply(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function kf_view_session(?string $uid,?string $csrf): string {
 return $uid===null?'guest':substr(hash('sha256','world-view|'.$uid.'|'.$csrf),0,24);
}
function kf_reply_world(PDO $db,array $w,?string $uid,?string $csrf,int $version,int $status=200,array $extra=[]): void {
 $now=time();$public=kf_public($w,$uid,$db);$public['store']['leadership']=kf_board_public($w,$uid,$db,$public['store']['staffDevelopment']);
 kf_reply($status,$extra+['ok'=>true,'protocol'=>1,'version'=>$version,'serverTime'=>$now,'syncAt'=>kf_world_next_sync($w,$now),
  'viewSession'=>kf_view_session($uid,$csrf),'authenticated'=>$uid!==null,'csrf'=>$csrf,'world'=>$public]);
}
$db=null;
try {
 $action=$_GET['action']??'state';if($action==='telegram-webhook')kf_telegram_webhook();$method=$_SERVER['REQUEST_METHOD']??'GET';$input=[];$uid=null;$csrf=null;
 if(!in_array($action,['state','entry','release-check','roster','club-overview','friendly-slots','player-offers','market-catalog','tick','market-free-sign','market-negotiate','market-auction','market-exchange','market-exchange-reply','market-star','market-scout','scout-hire','scout-send','scout-contact','scout-sign','scout-decline','youth-graduate','youth-promote','youth-return','academy','reserve-move','quick-sale','claim','found','advance','ready','purchase','crest','service','president-buy','staff-toggle','coach-toggle','staff-dismiss','tactic-control','sport-goal','staff-task','manager-assignment','staff-reply','contract-sign','contract-review','counter-decide','career-promote','employment-invite','employment-reply','employment-fire','board-request','board-reply','board-remove','bankruptcy','stadium-buy','hotel-buy','telegram-link','prospects','prospect-buy','profile-purchase','xp-spend','leave','job','manager-read','manager-mail-remove','player-settle','train','medical','tactics','player-position','player-outgoing','outgoing-list','outgoing-cancel','human-listing-buy','player-rent','transfer-request','transfer-reply','live-adjust','live-pause','live-resume','salary-exchange','extra-join','extra-decline','friendly-request','friendly-reply'],true))kf_reply(404,['ok'=>false,'error'=>'Неизвестная операция.']);
 if(in_array($action,['market-free-sign','market-negotiate','market-auction','market-exchange','market-exchange-reply','market-star','market-scout','scout-hire','scout-send','scout-contact','scout-sign','scout-decline','youth-graduate','youth-promote','youth-return','academy','reserve-move','quick-sale','claim','found','advance','ready','purchase','crest','service','president-buy','staff-toggle','coach-toggle','staff-dismiss','tactic-control','sport-goal','staff-task','manager-assignment','staff-reply','contract-sign','contract-review','counter-decide','career-promote','employment-invite','employment-reply','employment-fire','board-request','board-reply','board-remove','bankruptcy','stadium-buy','hotel-buy','telegram-link','prospect-buy','profile-purchase','xp-spend','leave','job','manager-read','manager-mail-remove','player-settle','train','medical','tactics','player-position','player-outgoing','outgoing-list','outgoing-cancel','human-listing-buy','player-rent','transfer-request','transfer-reply','live-adjust','live-pause','live-resume','salary-exchange','extra-join','extra-decline','friendly-request','friendly-reply'],true)){if($method!=='POST'||($_SERVER['HTTP_ORIGIN']??'')!=='https://football.khaib.ru'||stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)kf_reply(403,['ok'=>false,'error'=>'Запрос отклонён.']);$raw=file_get_contents('php://input',false,null,0,100001);if(strlen($raw)>100000)kf_reply(413,['ok'=>false,'error'=>'Запрос слишком большой.']);$input=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($input))kf_reply(400,['ok'=>false,'error'=>'Некорректный запрос.']);}
 elseif($method!=='GET')kf_reply(405,['ok'=>false,'error'=>'Метод не поддерживается.']);
 $db=kf_db();kf_account_schema($db);
 if($action!=='tick'){ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('__Host-kf_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);if(!session_start())kf_reply(503,['ok'=>false,'error'=>'Не удалось открыть сессию.']);$valid=kf_device_session($db);$uid=$valid?(string)$_SESSION['uid']:null;$csrf=$valid?$_SESSION['csrf']:null;session_write_close();if($uid!==null){$q=$db->prepare('SELECT id FROM kf_accounts WHERE id=?');$q->execute([$uid]);if(!$q->fetchColumn()){$uid=null;$csrf=null;}}}
 if($method==='POST'&&(!$uid||!is_string($csrf)||!is_string($input['csrf']??null)||!hash_equals($csrf,$input['csrf'])))kf_reply(403,['ok'=>false,'error'=>'Войди в игру или обнови сессию.']);
 $scope=$action==='tick'?'tick':($method==='POST'?'world-write':(in_array($action,['market-catalog','prospects','club-overview','roster','player-offers','friendly-slots'],true)?'world-heavy':'world-read'));$limit=['tick'=>60,'world-write'=>90,'world-heavy'=>60,'world-read'=>180][$scope];if(!kf_rate_allow($db,$scope.'-ip',kf_client_ip(),($scope==='world-read'&&$uid!==null?$limit*10:$limit*3))||($uid!==null&&!kf_rate_allow($db,$scope.'-uid',$uid,$limit))){header('Retry-After: 60');kf_reply(429,['ok'=>false,'error'=>'Слишком много запросов. Повтори через минуту.']);}
 // A guest on a private game screen only needs the routing answer, even for an open dialog's lightweight poll.
 if($uid===null&&($action==='entry'||($action==='state'&&($_GET['memberView']??null)==='1')))kf_reply(200,['ok'=>true,'authenticated'=>false,'world'=>['mine'=>null]]);
 kf_world_schema($db);
 if($action==='entry'){
  $row=kf_world_snapshot($db);$snapshot=$row?json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR):[];
  kf_reply(200,['ok'=>true,'authenticated'=>true,'csrf'=>$csrf,'world'=>['mine'=>$row?kf_mine($snapshot,$uid):null]]);
 }
 // Deployment checks the committed guest snapshot without advancing the calendar or acquiring the world write lock.
 if($action==='release-check'){$row=kf_world_row($db,false);$snapshot=$row?json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR):kf_init('release-check');$official=fn($club)=>empty($club['customLeagueOnly']);if(($snapshot['schema']??null)!==1||count(array_filter($snapshot['clubs']??[],$official))!==array_sum(array_column(kf_official_rules($snapshot),'teams')))throw new RuntimeException('world_schema');$view=kf_public($snapshot,null);kf_reply(200,['ok'=>true,'protocol'=>1,'version'=>(int)($row['version']??0),'world'=>['clubs'=>array_values(array_filter($view['clubs'],$official)),'leagueSizes'=>array_map(fn($r)=>$r['teams'],kf_official_rules($snapshot)),'season'=>$view['season'],'round'=>$view['round']]]);}
 // Conditional checks do not read or lock the large game save.
 $view=kf_view_session($uid,$csrf);
 $viewMatches=is_string($_GET['session']??null)&&hash_equals($view,$_GET['session']);
 $pollLock=null;
 if($action==='state'){
  if($viewMatches&&($_GET['peek']??null)==='1'){
   $current=$db->query('SELECT version FROM kf_online_world WHERE id=1')->fetchColumn();
   if($current!==false&&(string)$current===($_GET['version']??null))kf_reply(200,['ok'=>true,'unchanged'=>true,'version'=>(int)$current,'serverTime'=>time()]);
   $snapshot=kf_world_snapshot($db);
   if($snapshot){
    $committed=json_decode($snapshot['world_json'],true,512,JSON_THROW_ON_ERROR);
    $revision=(int)$snapshot['version'];
    if(($_GET['notice']??null)==='calendar')kf_reply(200,['ok'=>true,'version'=>$revision,'serverTime'=>time(),'calendar'=>kf_calendar_public($committed)]);
    kf_reply_world($db,$committed,$uid,$csrf,$revision);
   }
  }else{
   // One polling connection advances the world. The others can read a committed snapshot.
   $lockName="CONCAT('kf-world-',LEFT(SHA2(DATABASE(),256),40))";
   try{$pollLock=$db->query("SELECT GET_LOCK($lockName,0)")->fetchColumn();}catch(PDOException $e){}
   if((string)$pollLock==='0'){
    $snapshot=kf_world_snapshot($db);
    if($snapshot){
     $committed=json_decode($snapshot['world_json'],true,512,JSON_THROW_ON_ERROR);
     if(($_GET['notice']??null)==='calendar')kf_reply(200,['ok'=>true,'version'=>(int)$snapshot['version'],'serverTime'=>time(),'calendar'=>kf_calendar_public($committed)]);
     if($uid===null||isset($committed['managers'][$uid]['skillAttributes']))kf_reply_world($db,$committed,$uid,$csrf,(int)$snapshot['version']);
    }
   }
  }
 }
 $db->beginTransaction();$row=kf_world_row($db);if(!$row){$new=kf_init(bin2hex(random_bytes(24)),time());$q=$db->prepare('INSERT INTO kf_online_world(id,world_json) VALUES(1,?)');$q->execute([json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$row=['version'=>1,'world_json'=>json_encode($new,JSON_THROW_ON_ERROR)];}
 if($method==='POST'){$q=$db->prepare('SELECT id FROM kf_accounts WHERE id=? FOR UPDATE');$q->execute([$uid]);if(!$q->fetchColumn()){$db->rollBack();kf_reply(401,['ok'=>false,'error'=>'Профиль удалён или сессия устарела.']);}}
 $w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);if(($w['schema']??null)!==1)throw new RuntimeException('world_schema');$version=(int)$row['version'];$catalogChanged=kf_apply_catalog($w);$shopChanged=kf_store_init($w);if(empty($w['contractWorkflow'])){$w['contractWorkflow']=1;$shopChanged=true;}$migration=kf_enable_shared_career($w);$migration=kf_enable_amateur_league($w)||$migration;$migration=kf_official_amateur_eight_migration($w)||$migration;$migration=kf_bank_legacy($w)||$migration;$migration=kf_initial_cautions($w)||$migration;if(!isset($w['calendar'])){$w['calendar']=kf_calendar_state($w);$migration=true;}if(empty($w['youthAgeVersion'])){kf_youth_age_transition($w,false);$w['youthAgeVersion']=1;$migration=true;}foreach(array_keys($w['managers']??[]) as $candidate){$candidate=(string)$candidate;if(!isset($w['managers'][$candidate]['specialties']['president']))$migration=kf_manager_ensure($w,$candidate)||$migration;}$migration=kf_academy_sync($w,$db)||$migration;
 if($uid!==null&&($acId=kf_mine($w,$uid))&&!isset($w['academies'][$acId])){kf_academy_init($w,$acId);$migration=true;}
 $now=time();$changed=kf_tick($w,$now)||$catalogChanged||$shopChanged||$migration;$changed=kf_market_tick($w,$now)||$changed;$changed=kf_outgoing_tick($w)||$changed;$changed=kf_scout_tick($w,$now)||$changed;$changed=kf_contract_tick($w)||$changed;$changed=kf_employment_tick($w)||$changed;$changed=kf_board_tick($w)||$changed;$changed=kf_market_counter_tick($w)||$changed;if($uid!==null){$changed=kf_manager_ensure($w,$uid)||$changed;if(!isset($w['managers'][$uid]['skillAttributes'])){$profileQuery=$db->prepare('SELECT career_json FROM kf_accounts WHERE id=?');$profileQuery->execute([$uid]);$profileRaw=$profileQuery->fetchColumn();$profileCareer=$profileRaw?json_decode($profileRaw,true):[];$changed=kf_xp_init($w['managers'][$uid],$profileCareer['manager']['coachAttributes']??null)||$changed;}$backlog=kf_calendar_overdue($w,$now)&&(empty($w['event'])||$w['event']['complete']);if($action!=='job'&&!$backlog)$changed=kf_refresh_jobs($w,$uid,$now)||$changed;}
 if($action==='tick'&&!kf_calendar_overdue($w,$now))foreach(array_keys($w['managers']??[]) as $candidate){$candidate=(string)$candidate;if(!kf_mine($w,$candidate))$changed=kf_refresh_jobs($w,$candidate)||$changed;}
 $marketRejection=null;$jobRejection=null;
 try{
 if($method==='POST'&&$uid!==null){$id=kf_mine($w,$uid);if($id&&kf_user_role($w,$id,$uid)==='coach'){if(kf_coach_paid_action($action,$input))throw new DomainException('Расходы клуба согласует менеджер или президент.');if($action==='player-settle'&&($input['mode']??null)==='fine')$input['budget']=kf_balance($w,$id);}if($action==='xp-spend'){if($id&&kf_club_live($w,$id))throw new DomainException('Улучшения доступны после матча.');if(kf_profile_specialty($w,$uid,$id)!==($input['role']??''))throw new DomainException('Характеристики доступны для текущей специализации.');kf_xp_spend($w['managers'][$uid],$input);$changed=true;$action='contract-created';}elseif(in_array($action,['board-request','board-reply','board-remove'],true)){if(!$id)throw new DomainException('Нет клуба.');if($action==='board-request')kf_board_request($w,$id,$uid,$input);elseif($action==='board-reply')kf_board_reply($w,$id,$uid,$input);else kf_board_remove($w,$id,$uid,$input);$changed=true;$action='contract-created';}elseif($action==='employment-reply'){kf_employment_reply($w,$uid,$input);$changed=true;$action='contract-created';$id=kf_mine($w,$uid);}elseif($action==='employment-invite'){if(!$id||!kf_owner_president($w,$id,$uid))throw new DomainException('Только президент.');$login=$input['login']??null;if(!is_string($login)||strlen($login)>120||trim($login)==='')throw new DomainException('Укажи логин кандидата.');$q=$db->prepare('SELECT id,login FROM kf_accounts WHERE login=? FOR UPDATE');$q->execute([trim($login)]);$candidate=$q->fetch();if(!$candidate)throw new DomainException('Кандидат не найден.');kf_employment_invite($w,$id,$uid,(string)$candidate['id'],$candidate['login'],$input);$changed=true;$action='contract-created';}elseif($action==='employment-fire'){if(!$id||!kf_owner_president($w,$id,$uid)||!in_array($input['role']??null,['manager','coach'],true)||!isset($w['employees'][$id][$input['role']])||($input['confirm']??null)!==true)throw new DomainException('Подтверди расторжение.');kf_employment_end($w,$id,$input['role'],'Расторжение президентом');$changed=true;$action='contract-created';}elseif($action==='crest'||($action==='service'&&in_array($input['type']??null,['rename','kit'],true))){if(!$id)throw new DomainException('Нет клуба.');kf_apply_club_style($w,$id,$uid,$action,$input);$changed=true;$action='contract-created';}elseif($action==='found'&&!isset($input['rate']))throw new DomainException('Открой создание клуба заново, чтобы увидеть размер взноса.');
 if($action==='academy'){if(!$id)throw new DomainException('Нет клуба.');$changed=kf_academy_action($w,$id,$uid,$input)||$changed;$action='contract-created';}elseif($action==='found'){kf_career_found($w,$uid,$input);$changed=true;$action='contract-created';$id=null;}elseif(in_array($action,['live-pause','live-resume'],true)){kf_pause_match($w,$uid,$input,$now,$action==='live-resume');$changed=true;$action='contract-created';}elseif($action==='player-settle'){kf_settle_player($w,$uid,$input);$changed=true;$action='contract-created';}elseif($action==='hotel-buy'){kf_hotel_buy($w,$uid,$input);$changed=true;$action='contract-created';}elseif($action==='stadium-buy'){kf_stadium_buy($w,$uid,$input);$changed=true;$action='contract-created';}elseif($action==='bankruptcy'){if(!$id||($input['club']??null)!==$id)throw new DomainException('Выбранный клуб изменился.');kf_bankruptcy($w,$id,$uid,$input);$changed=true;$action='contract-created';$id=null;}elseif(in_array($action,['tactic-control','sport-goal'],true)){if(!$id)throw new DomainException('Нет клуба.');if($action==='tactic-control')kf_tactic_control($w,$id,$uid,$input);else kf_sport_goal_set($w,$id,$uid,$input);$changed=true;$action='contract-created';}elseif($action==='staff-dismiss'){if(!$id)throw new DomainException('Нет клуба.');kf_staff_dismiss($w,$id,$uid,$input);$changed=true;$action='contract-created';}elseif($action==='reserve-move'||$action==='quick-sale'){if(!$id)throw new DomainException('Нет клуба.');if($action==='reserve-move'){kf_employee_guard($w,$id,$uid,$action,$input);kf_reserve_move($w,$id,$uid,$input);}else kf_quick_sale($w,$id,$uid,$input);$changed=true;$action='contract-created';}elseif($id&&$action!=='contract-created'){kf_employee_guard($w,$id,$uid,$action,$input);
 if(kf_specialist_action($w,$action,$input)){
  if($action==='purchase')kf_specialist_hire($w,$id,$uid,$input);else kf_coach_toggle($w,$id,$input);
  $changed=true;$action='contract-created';
 }elseif(($w['employees'][$id]['manager']['uid']??null)===$uid&&!in_array($action,['tactics','player-position','youth-promote','youth-return','manager-read','manager-mail-remove','leave','salary-exchange','scout-send','scout-contact','scout-sign','scout-decline'],true)){kf_employee_propose($w,$id,$uid,$action,$input);$changed=true;$action='contract-created';}}if($action==='career-promote'){if(!$id)throw new DomainException('Нет клуба.');if(array_key_exists('price',$input)){if(($w['clubs'][$id]['owner']??null)!==$uid)throw new DomainException('Назначение согласует президент.');kf_manager_promotion_buy($w,$uid,$id,$input['price']);}else kf_career_promotion($w,$uid,$id);$changed=true;$action='contract-created';}$queue=($action==='scout-sign'&&!isset($input['seasons']))||in_array($action,['medical','scout-hire','market-free-sign','prospect-buy','player-rent','human-listing-buy'],true)||($action==='purchase'&&is_string($input['product']??null)&&in_array($w['shop'][$input['product']]['type']??'',['club-manager','coach-main','coach-youth','player'],true))||(in_array($action,['transfer-request','market-negotiate'],true)&&is_string($input['seller']??null)&&isset($w['clubs'][$input['seller']])&&$w['clubs'][$input['seller']]['owner']===null);if($queue){if(!$id)throw new DomainException('Нет клуба.');kf_contract_request($w,$id,$action,$input);$changed=true;$action='contract-created';}elseif($action==='transfer-reply'&&($input['accept']??null)===true){$key=$input['id']??null;$offer=is_string($key)?($w['transferOffers'][$key]??null):null;if(!$offer||$offer['status']!=='pending'||$offer['seller']!==$id)throw new DomainException('Предложение недоступно.');kf_contract_request($w,$offer['buyer'],'accepted-transfer',['id'=>$key,'sellerOwner'=>$uid],true);$changed=true;$action='contract-created';}elseif($action==='contract-sign'){if(!$id)throw new DomainException('Нет клуба.');kf_contract_sign($w,$id,$input);$changed=true;$action='contract-created';}}
 if(in_array($action,['market-free-sign','market-negotiate','market-auction','market-exchange','market-exchange-reply','market-star','market-scout'],true)){$id=kf_mine($w,$uid);if(!$id)throw new DomainException('Нет клуба.');switch($action){case 'market-free-sign':kf_free_sign($w,$id,$input);break;case 'market-negotiate':kf_market_negotiate($w,$uid,$id,$input);break;case 'market-auction':kf_market_auction($w,$id,$input,$now);break;case 'market-exchange':kf_market_exchange($w,$id,$input);break;case 'market-exchange-reply':kf_market_exchange_reply($w,$id,$input);break;case 'market-star':kf_market_star($w,$uid,$input);break;case 'market-scout':kf_market_scout($w,$uid,$id,$input);break;}$changed=true;}
 if(in_array($action,['scout-hire','scout-send','scout-contact','scout-sign','scout-decline','youth-graduate','youth-promote','youth-return'],true)){$id=kf_mine($w,$uid);if(!$id)throw new DomainException('Нет клуба.');if($action==='scout-hire')kf_scout_hire_new($w,$id,$input);elseif($action==='scout-send')kf_scout_send($w,$uid,$id,$input,$now);elseif($action==='scout-contact')kf_scout_contact($w,$uid,$id,$input);elseif($action==='scout-sign')kf_scout_sign($w,$uid,$id,$input);elseif($action==='scout-decline')kf_scout_decline($w,$uid,$id,$input);elseif($action==='youth-graduate')kf_youth_graduate_decide($w,$id,$input);elseif($action==='youth-return')kf_squad_move($w,$id,$input,true);else kf_youth_promote($w,$id,$input);$changed=true;}
 if($action==='claim'){throw new DomainException('Назначение в клуб доступно только по предложению в личных сообщениях.');}
 if($action==='leave'){if(($input['confirm']??'')!=='leave-club'||!kf_mine($w,$uid))throw new DomainException('Подтверди выход из клуба.');kf_release_manager($w,$uid,false);kf_refresh_jobs($w,$uid);$changed=true;}
 if($action==='job'){
  $accept=$input['accept']??true;$offerId=$input['offerId']??null;
  if(!is_bool($accept)||($offerId!==null&&(!is_string($offerId)||strlen($offerId)>160)))throw new DomainException('Подтверди решение по контракту.');
  if($accept&&$backlog)$jobRejection=['ok'=>false,'code'=>'calendar_sync','error'=>'Синхронизируем день назначения…'];
  else {
   $changed=kf_job_keep_legacy_offer($w['managers'][$uid],$now)||$changed;
   try{kf_job_reply($w,$uid,(string)($input['club']??''),$accept,$offerId,$now);$changed=true;}
   catch(KFJobOfferChanged $e){
    $changed=kf_refresh_jobs($w,$uid,$now)||$changed;
    $jobRejection=['ok'=>false,'code'=>'job_offer_changed','error'=>$e->getMessage()];
   }
  }
 }
 if(in_array($action,['train','medical','tactics'],true)){
  $id=kf_mine($w,$uid);if(!$id)throw new DomainException('Нет клуба.');
  $youth=($input['youth']??false)===true;
  if($action==='train'){
   if(($input['mode']??null)!=='buy'){
    if($youth)kf_assert_youth_controller($w,$id,$uid);
    if(($input['scope']??null)==='team'&&array_key_exists('fixtureDay',$input))kf_assert_fixture_training($w,$id,$uid,$youth,$input['fixtureDay']);
   }
   $level=min(4,max(0,kf_specialty_level($w['managers'][$uid]??[],'coach')-1));kf_training($w,$id,$input,$level);
  }else{
   if(kf_club_live($w,$id,$action==='medical'?null:$youth))throw new DomainException('Сначала заверши текущий матч.');
   if($action==='medical')kf_medical($w,$id,$input);else kf_user_tactics($w,$id,$uid,$input);
  }
  $changed=true;
 }
 if(in_array($action,['player-position','player-outgoing','outgoing-list','outgoing-cancel','human-listing-buy'],true)){$id=kf_mine($w,$uid);if(!$id)throw new DomainException('Нет клуба.');if($action==='player-position')kf_change_position($w,$id,$input);elseif($action==='outgoing-list')kf_outgoing_list($w,$id,$input);elseif($action==='outgoing-cancel')kf_outgoing_cancel($w,$id,$input);elseif($action==='human-listing-buy')kf_human_listing_buy($w,$id,$input);else throw new DomainException('Выстави игрока на рынок и дождись завершения торгов.');$changed=true;}
 if($action==='player-rent'){$id=kf_mine($w,$uid);if(!$id)throw new DomainException('Нет клуба.');kf_rent_player($w,$id,$input);$changed=true;}
 if($action==='profile-purchase'){kf_profile_purchase($w,$uid,$input);$changed=true;}
 if($action==='salary-exchange'){kf_salary_exchange($w,$uid,$input);$changed=true;}
 if(in_array($action,['friendly-request','friendly-reply'],true)){$id=kf_mine($w,$uid);if(!$id)throw new DomainException('Нет клуба.');if($action==='friendly-request')kf_friendly_request($w,$id,$input);else kf_friendly_reply($w,$id,$input);$changed=true;}
 if($action==='extra-join'){kf_extra_join($w,$uid,(string)($input['id']??''));$changed=true;}if($action==='extra-decline'){kf_extra_decline($w,$uid,(string)($input['id']??''));$changed=true;}
 if($action==='transfer-request'){kf_transfer_request($w,$uid,$input);$changed=true;}
 if($action==='transfer-reply'){kf_transfer_reply($w,$uid,$input);$changed=true;}
 if(in_array($action,['manager-read','manager-mail-remove'],true)){kf_manager_mail_update($w,$uid,$action,$input);$changed=true;}
 if($action==='advance'){if(array_key_exists('event',$input)&&$input['event']!==null&&!is_string($input['event']))throw new DomainException('Некорректное событие.');kf_advance_shared($w,$uid,$input['event']??null,$now);$changed=true;}
 if($action==='contract-review'||$action==='counter-decide'){
  if(!$id)throw new DomainException('Нет клуба.');
  if($action==='contract-review')kf_contract_review($w,$id,$uid,$input);else kf_counter_decide($w,$id,$uid,$input);
  $changed=true;
 }
 if($action==='manager-assignment'){if(!$id)throw new DomainException('Нет клуба.');kf_manager_assignment($w,$id,$uid,$input);$changed=true;}
 if($action==='ready'){kf_ready($w,$uid,(string)($input['event']??''),(string)($input['style']??''),$now,(string)($input['mode']??'instant'));$changed=true;}
 if($action==='live-adjust'){kf_live_adjust($w,$uid,$input,$now);$changed=true;}
 if(in_array($action,['purchase','crest','service','president-buy','staff-toggle','coach-toggle','staff-dismiss','tactic-control','sport-goal','staff-task','manager-assignment','staff-reply','contract-sign','contract-review','counter-decide','career-promote','employment-invite','employment-reply','employment-fire','board-request','board-reply','board-remove','bankruptcy','telegram-link','prospect-buy'],true)){$club=kf_mine($w,$uid);if(!$club)throw new DomainException('Сначала возглавь клуб.');if(kf_club_live($w,$club))throw new DomainException('Сначала заверши текущий матч.');if($action==='purchase'){$pid=(string)($input['product']??'');if(isset($input['expectedPrice'])&&($w['shop'][$pid]['price']??null)!==$input['expectedPrice'])throw new DomainException('Цена изменилась. Обнови магазин.');kf_shop_purchase($w,$club,$pid,$input);}elseif($action==='president-buy')kf_become_president($w,$club,$input);elseif($action==='staff-toggle')kf_staff_toggle($w,$club,$input);elseif($action==='coach-toggle')kf_coach_toggle($w,$club,$input);elseif($action==='staff-task')kf_staff_task_set($w,$club,$input);elseif(in_array($action,['manager-assignment','contract-review','counter-decide'],true)){}elseif($action==='staff-reply')kf_staff_request_reply($w,$club,$input);elseif($action==='telegram-link'){if(!kf_is_president($w,$club))throw new DomainException('Только для президента.');kf_telegram_link($w,$uid,$input,$now);}elseif($action==='service')kf_apply_service($w,$club,$input);elseif($action==='prospect-buy')kf_market_external_sign($w,$club,$input);else kf_crest_change($w,$club,$input);$changed=true;}
 }catch(KFMarketRefusal $e){
  if($method!=='POST'||$uid===null||kf_mine($w,$uid)!==$e->club)throw $e;
  $marketRejection=['ok'=>false,'error'=>$e->getMessage(),'counterOffer'=>kf_market_record_refusal($w,$e)];
  $changed=true;
 }
 if($uid!==null&&($id=kf_mine($w,$uid))&&($w['clubs'][$id]['owner']??null)===$uid){$before=$w['managers'][$uid]['financialWarning']??null;if(kf_balance($w,$id)>0&&array_sum(array_column($w['employees'][$id]??[],'arrears'))<=kf_balance($w,$id))unset($w['managers'][$uid]['financialWarning']);else kf_career_finance($w,$id);$changed=$changed||$before!==($w['managers'][$uid]['financialWarning']??null);}
 if($changed){$q=$db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1');$q->execute([kf_world_payload($w)]);$version++;}$db->commit();
 if((string)$pollLock==='1')$db->query("SELECT RELEASE_LOCK($lockName)");
 if($marketRejection!==null)kf_reply(409,$marketRejection);
 if(($jobRejection['code']??null)==='calendar_sync')kf_reply(409,$jobRejection+['version'=>$version,'day'=>kf_clock($w)]);
 if($jobRejection!==null)kf_reply_world($db,$w,$uid,$csrf,$version,409,$jobRejection);
 if($action==='tick'){try{kf_telegram_dispatch($db);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('KHAIB Telegram dispatch failed');}}if($action==='tick')kf_reply(200,['ok'=>true,'protocol'=>1,'version'=>$version,'season'=>$w['season'],'round'=>$w['round'],'calendar'=>kf_calendar_public($w)]);
 if($action==='prospects'){$id=kf_mine($w,$uid);$ps=kf_world_prospects($w);foreach($ps as &$p)$p['aggression']=kf_aggression($p);unset($p);if($id)foreach($ps as &$p){$p['price']=kf_interest_price($p['price'],kf_player_interest($w,$id,$p));}unset($p);kf_reply(200,['ok'=>true,'players'=>$ps]);}
 if($action==='market-catalog'){$id=kf_mine($w,$uid);if(!$id)kf_reply(403,['ok'=>false,'error'=>'Нет клуба.']);kf_reply(200,['ok'=>true,'items'=>kf_market_catalog($w,$id,(string)($_GET['mode']??'buy'),(int)($_GET['term']??10))]);}
 if($action==='friendly-slots'){$id=kf_mine($w,$uid);if(!$id)kf_reply(403,['ok'=>false,'error'=>'Нет клуба.']);kf_reply(200,['ok'=>true,'slots'=>kf_calendar_friendly_slots($w,$id,(string)($_GET['club']??''))]);}
 if($action==='player-offers'){$id=kf_mine($w,$uid);if(!$id)kf_reply(403,['ok'=>false,'error'=>'Нет клуба.']);kf_reply(200,['ok'=>true,'offers'=>kf_outgoing_offers($w,$id,(string)($_GET['player']??''),(string)($_GET['mode']??''),(int)($_GET['term']??10))]);}
 if($action==='roster')kf_reply(200,['ok'=>true,'players'=>kf_roster($w,(string)($_GET['club']??''))]);
 if($action==='club-overview')kf_reply(200,['ok'=>true,'profile'=>kf_club_overview($w,(string)($_GET['club']??''),($_GET['team']??'main')==='youth',($_GET['team']??'main')==='academy')]);
 if($action==='state'&&($_GET['notice']??null)==='calendar')kf_reply(200,['ok'=>true,'version'=>$version,'serverTime'=>time(),'calendar'=>kf_calendar_public($w)]);
 if($action==='state'&&(string)$version===($_GET['version']??'')&&($viewMatches||($uid===null?'guest':'member')===($_GET['session']??''))){
  $now=time();kf_reply(200,['ok'=>true,'unchanged'=>true,'version'=>$version,'serverTime'=>$now,'syncAt'=>kf_world_next_sync($w,$now),'viewSession'=>$view]);
 }
 kf_reply_world($db,$w,$uid,$csrf,$version);
}catch(JsonException $e){
 if($db&&$db->inTransaction())$db->rollBack();
 if(!isset($row['world_json']))kf_reply(400,['ok'=>false,'error'=>'Некорректный JSON запроса.']);
 error_log('KHAIB season JSON: '.$e->getCode().' at '.$e->getLine().' bytes='.strlen($row['world_json']));
 $info=$action==='release-check'?['size'=>strlen($row['world_json']),'sqlBytes'=>$row['bytes']??null,'code'=>$e->getCode(),'line'=>$e->getLine()]:[];
 kf_reply(503,['ok'=>false,'error'=>'Сохранение чемпионата временно недоступно. Повторите подключение позже.']+$info);
}catch(DomainException $e){if($db&&$db->inTransaction())$db->rollBack();kf_reply(409,['ok'=>false,'error'=>$e->getMessage()]);}catch(Throwable $e){if($db&&$db->inTransaction())$db->rollBack();$reason=kf_db_reason($e);error_log('KHAIB world API: '.$reason);kf_reply(503,['ok'=>false,'protocol'=>1,'reason'=>$reason,'error'=>kf_db_message($reason)]);}
