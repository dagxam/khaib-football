<?php
declare(strict_types=1);
/* Authoritative shared world. All mutations occur under a single InnoDB row lock. */
const KF_NAMES=[1=>'Высший дивизион',2=>'Первый дивизион',3=>'Второй дивизион',4=>'Третий дивизион',5=>'Лига претендентов'];
const KF_WINDOW=21600;
const KF_CUP_AFTER=[2,6,10,14,18,22,26];
const KF_CUP_LABELS=['Предварительный раунд','1/32 финала','1/16 финала','1/8 финала','Четвертьфинал','Полуфинал','Финал'];
function kf_rand(string $key,int $n): int {return (int)(hexdec(substr(hash('sha256',$key),0,7))%$n);}
function kf_shuffle(array $ids,string $seed): array {usort($ids,function($a,$b)use($seed){return strcmp(hash('sha256',$seed.'|'.$a),hash('sha256',$seed.'|'.$b))?:strcmp($a,$b);});return array_values($ids);}
function kf_init(string $seed): array {
 $prefix=['Атлас','Орион','Феникс','Гранит','Вектор','Титан','Нова','Эверест','Форвард','Спектр','Импульс','Кристалл','Вулкан','Альтаир','Гелиос','Шторм'];
 $suffix=['Юнайтед','Сити','Атлетик','Альянс','Олимп','Прайм','Виктория','Рейсинг','Элит','Арсенал'];$colors=['#b6f66c','#57a1ed','#e66a6a','#e6b35c','#a78bfa'];
 $combinations=[];foreach($prefix as $p)foreach($suffix as $s)$combinations[]=$p.' '.$s;
 $names=kf_shuffle($combinations,$seed.'names');$clubs=[];
 for($level=1;$level<=5;$level++)for($i=1;$i<=16;$i++){$id='kf-'. $level.'-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);$clubs[$id]=['id'=>$id,'name'=>$names[($level-1)*16+$i-1],'level'=>$level,'origin'=>$level,'color'=>$colors[kf_rand($seed.$id,5)],'owner'=>null];}
 return ['schema'=>1,'seed'=>$seed,'season'=>1,'clubs'=>$clubs,'round'=>0,'cup'=>[],'super'=>[],'results'=>[],'event'=>null,'serial'=>0,'last'=>null];
}
function kf_roster(array $w,string $id): array {
 $club=$w['clubs'][$id]??null;if(!$club)throw new DomainException('Клуб не найден.');
 $first=['Адам','Алан','Амир','Артур','Даниэль','Давид','Эмир','Ильяс','Леон','Лукас','Марк','Милан','Никлас','Омар','Рафаэль','Роман','Самир','Тимур','Эрик','Юлиан','Ренат','Натан','Алекс','Матео'];
 $last=['Альвар','Арден','Беккер','Вален','Грант','Дарио','Дилан','Иверс','Каро','Келлер','Ларсен','Левин','Мартен','Морель','Норден','Орлан','Ривер','Ройс','Савин','Солар','Талер','Фальк','Харден','Эллис'];
 $pool=[];foreach($first as $a)foreach($last as $b)$pool[]=$a.' '.$b;
 $seed=$w['seed'].'|roster|'.$id;$names=kf_shuffle($pool,$seed);$roles=array_merge(array_fill(0,3,'ВРТ'),array_fill(0,8,'ЗАЩ'),array_fill(0,8,'ПЗ'),array_fill(0,4,'НАП'));$out=[];
 foreach($roles as $i=>$role){$key=$seed.'|'.$i;$rating=36+(5-$club['origin'])*9+kf_rand($key.'rating',16);$potential=min(99,$rating+5+kf_rand($key.'potential',21));$skills=[];foreach(['attack','defense','passing','dribbling','pace','stamina','keeping'] as $k){$bonus=($role==='ВРТ'&&$k==='keeping'||$role==='ЗАЩ'&&$k==='defense'||$role==='ПЗ'&&$k==='passing'||$role==='НАП'&&$k==='attack')?7:0;$skills[$k]=max(8,min($potential,$rating+$bonus+kf_rand($key.$k,15)-7));if($k==='keeping'&&$role!=='ВРТ')$skills[$k]=min(20,$skills[$k]);}
 $out[]=['id'=>$id.'-p'.($i+1),'number'=>$i+1,'name'=>$names[$i],'position'=>$role,'age'=>18+kf_rand($key.'age',16),'rating'=>$rating,'potential'=>$potential,'skills'=>$skills];}
 return $out;
}
function kf_power(array $w,string $id): float {static $cache=[];$key=$w['seed'].'|'.$id;if(isset($cache[$key]))return $cache[$key];$p=kf_roster($w,$id);$sum=0;foreach(['ВРТ'=>1,'ЗАЩ'=>4,'ПЗ'=>4,'НАП'=>2] as $role=>$count){$ratings=[];foreach($p as $q)if($q['position']===$role)$ratings[]=$q['rating'];rsort($ratings);$sum+=array_sum(array_slice($ratings,0,$count));}return $cache[$key]=$sum/11;}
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
function kf_sim(array $w,array $e,array $m): array {$a=$m['home'];$b=$m['away'];$key=$w['seed'].'|'.$w['season'].'|'.$e['id'].'|'.$a.'|'.$b;$pa=kf_power($w,$a);$pb=kf_power($w,$b);$attack=['balanced'=>1,'attack'=>1.2,'defense'=>.83];$defense=['balanced'=>1,'attack'=>.86,'defense'=>1.2];$sa=$m['styles'][$a]??'balanced';$sb=$m['styles'][$b]??'balanced';$hg=kf_goals($key.'h',max(.2,min(3.8,(1.35+($pa-$pb)/35)*$attack[$sa]/$defense[$sb])));$ag=kf_goals($key.'a',max(.2,min(3.8,(1.1+($pb-$pa)/35)*$attack[$sb]/$defense[$sa])));$m['hg']=$hg;$m['ag']=$ag;$m['winner']=$hg>$ag?$a:($ag>$hg?$b:null);$m['penalties']=null;if(!$m['winner']&&$e['type']!=='league'){$m['winner']=kf_rand($key.'pen',2)?$a:$b;$m['penalties']=$m['winner']===$a?[5,4]:[4,5];}return $m;}
function kf_start(array &$w,array $next,int $now): void {$w['serial']++;$e=['id'=>'s'.$w['season'].'-e'.$w['serial'],'type'=>$next['type'],'label'=>$next['label'],'start'=>$now,'deadline'=>$now+KF_WINDOW,'byes'=>$next['byes'],'matches'=>[],'complete'=>false];
 foreach($next['pairs'] as $p){$a=$p[0];$b=$p[1];$humans=[];foreach($p as $id)if($w['clubs'][$id]['owner']!==null)$humans[]=$id;$m=['home'=>$a,'away'=>$b,'humans'=>$humans,'styles'=>[],'hg'=>null,'ag'=>null,'winner'=>null,'penalties'=>null];if(!$humans)$m=kf_sim($w,$e,$m);$e['matches'][]=$m;}$w['event']=$e;}
function kf_finish(array &$w): void {$e=$w['event'];if($e['complete'])return;foreach($e['matches'] as $m)if($m['hg']===null)return;$e['complete']=true;$w['event']=$e;$w['results'][]=$e;if($e['type']==='league')$w['round']++;else{$e['champion']=count($e['matches'])===1&&!$e['byes']?$e['matches'][0]['winner']:null;$w[$e['type']][]=$e;}}
function kf_new_season(array &$w): void {$tables=[];for($l=1;$l<=5;$l++)$tables[$l]=kf_rows($w,$l);$last=['season'=>$w['season'],'champion'=>$tables[1][0]['id'],'cup'=>end($w['cup'])['champion'],'super'=>end($w['super'])['champion'],'tables'=>$tables,'playoffs'=>[]];$moves=[];
 for($l=2;$l<=5;$l++)for($i=0;$i<4;$i++){$a=$tables[$l][$i]['id'];$b=$tables[$l-1][15-$i]['id'];$up=$i<2;if(!$up){$e=['id'=>'playoff-'.$l.'-'.$i,'type'=>'cup'];$m=['home'=>$a,'away'=>$b,'styles'=>[]];$one=kf_sim($w,$e,$m);$e['id'].='-return';$two=kf_sim($w,$e,['home'=>$b,'away'=>$a,'styles'=>[]]);$ga=$one['hg']+$two['ag'];$gb=$one['ag']+$two['hg'];$up=$ga>$gb||($ga===$gb&&$two['winner']===$a);$last['playoffs'][]=['lower'=>$a,'upper'=>$b,'up'=>$up,'legs'=>[$one,$two]];}if($up){$moves[$a]=$l-1;$moves[$b]=$l;}}
 foreach($moves as $id=>$l)$w['clubs'][$id]['level']=$l;$w['last']=$last;$w['season']++;$w['round']=0;$w['cup']=[];$w['super']=[];$w['results']=[];$w['event']=null;$w['serial']=0;}
function kf_tick(array &$w,int $now): bool {$before=serialize($w);if($w['event']){if($now>=$w['event']['deadline']){if(!$w['event']['complete']){foreach($w['event']['matches'] as &$m)if($m['hg']===null)$m=kf_sim($w,$w['event'],$m);unset($m);kf_finish($w);} $w['event']=null;}else kf_finish($w);}
 if(!$w['event']){$next=kf_next($w);if(!$next){kf_new_season($w);$next=kf_next($w);}kf_start($w,$next,$now);kf_finish($w);}return serialize($w)!==$before;}
function kf_mine(array $w,?string $uid): ?string {if($uid===null)return null;foreach($w['clubs'] as $id=>$c)if($c['owner']===$uid)return $id;return null;}
function kf_claim(array &$w,string $uid,string $id): void {if(kf_mine($w,$uid))throw new DomainException('У тебя уже есть клуб в общем мире.');if(!isset($w['clubs'][$id])||$w['clubs'][$id]['owner']!==null)throw new DomainException('Клуб уже занят или не существует.');$w['clubs'][$id]['owner']=$uid;}
function kf_ready(array &$w,string $uid,string $event,string $style): void {$id=kf_mine($w,$uid);if(!$id||!in_array($style,['balanced','attack','defense'],true)||!$w['event']||$w['event']['id']!==$event||$w['event']['complete'])throw new DomainException('Матч недоступен или событие изменилось.');
 foreach($w['event']['matches'] as &$m){if($m['hg']!==null||!in_array($id,$m['humans'],true))continue;$m['styles'][$id]=$style;$ready=true;foreach($m['humans'] as $human)if(!isset($m['styles'][$human]))$ready=false;if($ready)$m=kf_sim($w,$w['event'],$m);unset($m);kf_finish($w);return;}unset($m);throw new DomainException('Нет ожидающего матча твоего клуба.');}
function kf_public(array $w,?string $uid): array {$clubs=[];foreach($w['clubs'] as $c){$c['managed']=$c['owner']!==null;unset($c['owner'],$c['origin']);$clubs[]=$c;}$tables=[];for($l=1;$l<=5;$l++)$tables[$l]=kf_rows($w,$l);$clean=function($e){foreach($e['matches'] as &$m){$m['ready']=array_keys($m['styles']);unset($m['styles']);}unset($m);return $e;};$event=$w['event']?$clean($w['event']):null;$history=array_map($clean,$w['results']);$cups=[];foreach(['cup','super'] as $type)$cups[$type]=array_map($clean,$w[$type]);return ['season'=>$w['season'],'round'=>$w['round'],'clubs'=>$clubs,'tables'=>$tables,'event'=>$event,'results'=>$history,'cups'=>$cups,'last'=>$w['last'],'mine'=>kf_mine($w,$uid),'nextDraw'=>['cup'=>kf_draw($w,'cup'),'super'=>kf_draw($w,'super')]];}
if(defined('KF_WORLD_TEST'))return;
ini_set('display_errors','0');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
function kf_reply(int $status,array $data): void {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function kf_db(): PDO {$path=dirname(__DIR__,2).'/khaib-football-db.php';if(!is_file($path))throw new RuntimeException('configuration_missing');$c=require $path;return new PDO('mysql:host='.$c['host'].';port='.(int)($c['port']??3306).';dbname='.$c['database'].';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_TIMEOUT=>5]);}
$db=null;
try {
 $action=$_GET['action']??'state';$method=$_SERVER['REQUEST_METHOD']??'GET';$input=[];$uid=null;$csrf=null;
 if(!in_array($action,['state','roster','tick','claim','ready'],true))kf_reply(404,['ok'=>false,'error'=>'Неизвестная операция.']);
 if(in_array($action,['claim','ready'],true)){if($method!=='POST'||($_SERVER['HTTP_ORIGIN']??'')!=='https://football.khaib.ru'||stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0)kf_reply(403,['ok'=>false,'error'=>'Запрос отклонён.']);$raw=file_get_contents('php://input',false,null,0,4097);if(strlen($raw)>4096)kf_reply(413,['ok'=>false,'error'=>'Запрос слишком большой.']);$input=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($input))kf_reply(400,['ok'=>false,'error'=>'Некорректный запрос.']);}
 elseif($method!=='GET')kf_reply(405,['ok'=>false,'error'=>'Метод не поддерживается.']);
 $db=kf_db();
 if($action!=='tick'){ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('__Host-kf_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();$uid=isset($_SESSION['uid'])?(string)$_SESSION['uid']:null;$csrf=$_SESSION['csrf']??null;session_write_close();if($uid!==null){$q=$db->prepare('SELECT id FROM kf_accounts WHERE id=?');$q->execute([$uid]);if(!$q->fetchColumn()){$uid=null;$csrf=null;}}}
 if($method==='POST'&&(!$uid||!is_string($csrf)||!is_string($input['csrf']??null)||!hash_equals($csrf,$input['csrf'])))kf_reply(403,['ok'=>false,'error'=>'Войди в игру или обнови сессию.']);
 try{$db->query('SELECT id FROM kf_online_world LIMIT 0');}catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;$db->exec('CREATE TABLE IF NOT EXISTS kf_online_world (id TINYINT UNSIGNED NOT NULL PRIMARY KEY,version BIGINT UNSIGNED NOT NULL DEFAULT 1,world_json MEDIUMTEXT NOT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');}
 $db->beginTransaction();$row=$db->query('SELECT version,world_json FROM kf_online_world WHERE id=1 FOR UPDATE')->fetch();if(!$row){$new=kf_init(bin2hex(random_bytes(24)));$q=$db->prepare('INSERT INTO kf_online_world(id,world_json) VALUES(1,?)');$q->execute([json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$row=['version'=>1,'world_json'=>json_encode($new,JSON_THROW_ON_ERROR)];}
 $w=json_decode($row['world_json'],true,512,JSON_THROW_ON_ERROR);if(($w['schema']??null)!==1)throw new RuntimeException('world_schema');$version=(int)$row['version'];$changed=kf_tick($w,time());
 if($action==='claim'){kf_claim($w,$uid,(string)($input['club']??''));$changed=true;}
 if($action==='ready'){kf_ready($w,$uid,(string)($input['event']??''),(string)($input['style']??''));$changed=true;}
 if($changed){$q=$db->prepare('UPDATE kf_online_world SET world_json=?,version=version+1 WHERE id=1');$q->execute([json_encode($w,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$version++;}$db->commit();
 if($action==='tick')kf_reply(200,['ok'=>true,'protocol'=>1,'version'=>$version,'season'=>$w['season'],'round'=>$w['round']]);
 if($action==='roster')kf_reply(200,['ok'=>true,'players'=>kf_roster($w,(string)($_GET['club']??''))]);
 if($action==='state'&&(string)$version===($_GET['version']??'')&&($uid===null?'guest':'member')===($_GET['session']??''))kf_reply(200,['ok'=>true,'unchanged'=>true,'version'=>$version,'serverTime'=>time()]);
 kf_reply(200,['ok'=>true,'protocol'=>1,'version'=>$version,'serverTime'=>time(),'authenticated'=>$uid!==null,'csrf'=>$csrf,'world'=>kf_public($w,$uid)]);
}catch(DomainException $e){if($db&&$db->inTransaction())$db->rollBack();kf_reply(409,['ok'=>false,'error'=>$e->getMessage()]);}catch(Throwable $e){if($db&&$db->inTransaction())$db->rollBack();error_log('KHAIB world API: '.get_class($e));kf_reply(503,['ok'=>false,'protocol'=>1,'error'=>'Общий мир временно недоступен. Проверь настройку MySQL и таблицу kf_online_world.']);}
