<?php
define('KF_WORLD_TEST',true);require __DIR__.'/../../public/api/world.php';
function check($v,$m){if(!$v)throw new RuntimeException($m);}
$w=kf_init('test-seed');check(count($w['clubs'])===80,'80 clubs');check(count(array_unique(array_column($w['clubs'],'name')))===80,'unique names');$ids=[];foreach($w['clubs'] as $id=>$c){$ps=kf_roster($w,$id);check(count($ps)===23,'squad');$ids=array_merge($ids,array_column($ps,'id'));}check(count(array_unique($ids))===1840,'unique players');for($l=1;$l<=5;$l++)check(count(kf_rows($w,$l))===16,'16 clubs');
$next=kf_next($w);$a=$next['pairs'][0][0];$b=$next['pairs'][0][1];kf_claim($w,'101',$a);kf_claim($w,'102',$b);try{kf_claim($w,'103',$a);throw new RuntimeException('duplicate claim');}catch(DomainException $e){}kf_tick($w,1000);$event=$w['event']['id'];kf_ready($w,'101',$event,'attack');check($w['event']['matches'][0]['hg']===null,'wait other manager');kf_ready($w,'102',$event,'defense');check($w['event']['matches'][0]['hg']!==null,'both ready');$one=kf_public($w,'101');$two=kf_public($w,'102');check($one['event']===$two['event'],'same results');check($one['mine']===$a&&$two['mine']===$b,'private ownership');check(!isset($one['clubs'][0]['owner']),'no private identity');$n=1000;
for($i=0;$i<41;$i++){$n+=KF_WINDOW;kf_tick($w,$n);} check($w['season']===2,'season rollover');check($w['last']['champion']&&$w['last']['cup']&&$w['last']['super'],'three trophies');foreach(KF_NAMES as $l=>$label)check(count(kf_rows($w,$l))===16,'promotion preserves sizes');$last=$w['last'];
check(count($last['playoffs'])===8&&count($last['superStages'])===2,'eight ties and two supercup stages');
foreach($last['tables'] as $l=>$rows){
 foreach($rows as $r)check($r['p']===30,'thirty league matches per club');
 if($l>1)foreach([0,1] as $i)check($w['clubs'][$rows[$i]['id']]['level']===$l-1,'automatic promotion');
 if($l<5)foreach([14,15] as $i)check($w['clubs'][$rows[$i]['id']]['level']===$l+1,'automatic relegation');
}
foreach($last['playoffs'] as $i=>$tie){
 $l=2+intdiv($i,2);$a=$tie['lower'];$b=$tie['upper'];[$first,$second]=$tie['legs'];
 check($last['tables'][$l][2+$i%2]['id']===$a&&$last['tables'][$l-1][13-$i%2]['id']===$b,'correct playoff seeds');
 check($first['home']===$second['away']&&$first['away']===$second['home']&&$first['penalties']===null&&$second['penalties']===null,'two legs without individual shootouts');
 check($w['clubs'][$second['qualified']]['level']===$l-1&&$w['clubs'][$a]['level']!==$w['clubs'][$b]['level'],'aggregate winner plays in upper division');
}
$tie=kf_playoff_result($w,['home'=>'a','away'=>'b','hg'=>2,'ag'=>0],['home'=>'b','away'=>'a','hg'=>3,'ag'=>1]);
check($tie['aggregate']===[3,3]&&$tie['aggregatePenalties']!==null,'penalties only for a tied aggregate');

echo "PASS 80 clubs, 1840 players, shared PvP readiness, AI fixtures, cups and season rollover\n";

$w=kf_init('shared-career-test');kf_store_init($w);kf_enable_shared_career($w);kf_tick($w,100);check($w['event']===null&&$w['round']===0,'no events before manager advances');
$pair=kf_next($w)['pairs'][32];$a=$pair[0];$b=$pair[1];$old=kf_roster($w,$a);
kf_found_shared($w,'201',['club'=>$a,'name'=>'Новый клуб 201','city'=>'Махачкала','color'=>'#b6f66c']);
check(!array_intersect(array_column(kf_roster($w,$a),'id'),array_column($old,'id')),'fresh unique generated squad');check(count($w['clubs'])===80,'replace existing slot');
kf_claim($w,'202',$b);kf_advance_shared($w,'201',null,100);$e=$w['event']['id'];kf_ready($w,'201',$e,'attack',100);$get=function($w)use($a,$b){foreach($w['event']['matches'] as $m)if($m['home']===$a&&$m['away']===$b)return $m;throw new RuntimeException('fixture missing');};
check($get($w)['inviteDeadline']===160,'server deadline 60 seconds');kf_tick($w,159);check($get($w)['hg']===null,'no early resolution');kf_ready($w,'201',$e,'balanced',159);check($get($w)['inviteDeadline']===160,'cannot extend invitation');kf_tick($w,160);check($get($w)['hg']!==null&&$get($w)['autoStarted'],'automatic resolution');$one=kf_public($w,'201');$two=kf_public($w,'202');check($one['event']===$two['event'],'one result for both');check($w['round']===1,'one completed round');kf_tick($w,161);check($w['round']===1,'no unsolicited advance');kf_advance_shared($w,'202',$e,161);try{kf_advance_shared($w,'201',$e,161);throw new RuntimeException('stale advance accepted');}catch(DomainException $ex){}
echo "PASS shared career, club replacement, 60-second invite, one result and guarded advancement\n";

$w=kf_init('manager-lifecycle');kf_store_init($w);kf_enable_shared_career($w);kf_manager_ensure($w,'501');kf_refresh_jobs($w,'501');$w['calendar']['day']=kf_clock($w)+1;kf_refresh_jobs($w,'501');check(kf_manager_level($w['managers']['501'])===1,'new manager level 1');check(count(kf_job_offers($w,'501'))===1,'one job offer');$id=array_key_first(array_filter($w['clubs'],fn($c)=>$c['level']===5&&$c['owner']===null));$original=$w['clubs'][$id];$players=kf_roster($w,$id);kf_found_shared($w,'501',['club'=>$id,'name'=>'Тест клуба','city'=>'Махачкала','color'=>'#b6f66c']);check($w['managers']['501']['contract']['salary']>0,'contract');kf_release_manager($w,'501');check($w['clubs'][$id]===$original&&kf_roster($w,$id)===$players,'restore original club and players');kf_claim($w,'501',$id);$salary=$w['managers']['501']['contract']['salary'];kf_manager_rewards($w,['id'=>'manager-lifecycle-reward','type'=>'league','matches'=>[['home'=>$id,'away'=>'other','winner'=>$id,'humans'=>[$id]]]]);check($w['managers']['501']['xp']===20&&$w['managers']['501']['wallet']===$salary,'salary and XP');kf_release_manager($w,'501');check($w['clubs'][$id]===$original,'release purchased club');$new=kf_reset_shared_world($w);check($new['round']===0&&$new['season']===1&&empty($new['managers']),'reset world');echo "PASS manager contracts, vacancies, wages, XP and club restoration\n";
$w=kf_init('job-mail-lifecycle');kf_store_init($w);kf_enable_shared_career($w);$uid='502';kf_manager_ensure($w,$uid);check(kf_refresh_jobs($w,$uid),'free agent search scheduled');check(kf_job_offers($w,$uid)===[],'no immediate offer');$w['calendar']['day']=kf_clock($w)+1;check(kf_refresh_jobs($w,$uid),'free agent receives job mail next day');$offers=kf_job_offers($w,$uid);check(count($offers)===1,'free agent has one offer');$id=$offers[0]['club'];kf_job_reply($w,$uid,$id,true);check(kf_job_offers($w,$uid)===[],'employed coach receives no vacancies');foreach($w['managers'][$uid]['mail'] as $m)if(str_starts_with($m['id'],'job-'))check($m['read']&&$m['withdrawn'],'old job offers archived');$count=count($w['managers'][$uid]['mail']);check(!kf_refresh_jobs($w,$uid)&&count($w['managers'][$uid]['mail'])===$count,'no repeated job mail while employed');$w['clubs'][$id]['profession']='manager';check(kf_job_offers($w,$uid)===[],'employed manager receives no vacancies');kf_release_manager($w,$uid);check(!kf_refresh_jobs($w,$uid)&&kf_job_offers($w,$uid)===[],'no immediate offer after leaving');$day=kf_clock($w);$w['calendar']['day']=$day+6;check(!kf_refresh_jobs($w,$uid),'no offer before seventh day');$w['calendar']['day']=$day+7;check(kf_refresh_jobs($w,$uid),'weekly offer on seventh day');$fresh=array_filter($w['managers'][$uid]['mail'],fn($m)=>str_starts_with($m['id'],'job-')&&!$m['read']&&empty($m['withdrawn']));check(count($fresh)===1,'one fresh offer after seven days');check(!kf_refresh_jobs($w,$uid),'no duplicates within search cycle');$host=$offers[0]['club'];$w['clubs'][$host]['owner']='503';$w['employees'][$host]['coach']=['uid'=>$uid];check(kf_job_offers($w,$uid)===[]&&kf_refresh_jobs($w,$uid),'hired employee also archives vacancies');check(!array_filter($w['managers'][$uid]['mail'],fn($m)=>str_starts_with($m['id'],'job-')&&!$m['read']),'no active vacancy letters for employee');echo "PASS vacancies only for unattached specialists and history after appointment\n";

$jw=kf_init('weekly-role-contracts');kf_store_init($jw);kf_enable_shared_career($jw);$ju='1501';kf_manager_ensure($jw,$ju);
check(kf_next_job_role($jw['managers'][$ju])==='coach','new profile coach only');
check(kf_refresh_jobs($jw,$ju),'first offer scheduled');$jw['calendar']['day']=kf_clock($jw)+1;check(kf_refresh_jobs($jw,$ju),'first weekly offer');$o=kf_job_offers($jw,$ju)[0];check($o['role']==='coach'&&!kf_refresh_jobs($jw,$ju),'persisted coach offer');
kf_job_reply($jw,$ju,$o['club'],true);check(kf_profession($jw,$o['club'])==='coach'&&$jw['managers'][$ju]['contract']['profession']==='coach','coach role');
kf_specialty_award($jw['managers'][$ju],'coach',120,true);check($jw['managers'][$ju]['specialties']['coach']['xp']===120&&$jw['managers'][$ju]['specialties']['manager']['xp']===0,'separate coach XP');
kf_release_manager($jw,$ju);$jw['calendar']['day']=kf_clock($jw)+7;kf_refresh_jobs($jw,$ju);$o=kf_job_offers($jw,$ju)[0];check($o['role']==='coach','coach experience only');kf_job_reply($jw,$ju,$o['club'],false);
check(!kf_refresh_jobs($jw,$ju)&&kf_job_offers($jw,$ju)===[],'decline does not reroll');
$p=&$jw['managers'][$ju];kf_specialty_award($p,'manager',240,true);$roles=[];for($i=0;$i<4;$i++){$p['jobOfferCount']=$i;$roles[]=kf_next_job_role($p);}check($roles===['manager','manager','manager','coach'],'both roles with experience weighting');
$p['specialties']['coach']['xp']=0;$p['specialties']['coach']['experienced']=false;$jw['calendar']['day']=kf_clock($jw)+7;kf_refresh_jobs($jw,$ju);$o=kf_job_offers($jw,$ju)[0];check($o['role']==='manager','manager only');kf_job_reply($jw,$ju,$o['club'],true);check(kf_profession($jw,$o['club'])==='manager'&&$p['contract']['profession']==='manager','manager role contract');
$legacy=['xp'=>167,'mail'=>[['id'=>'coach-start-kf-5-01-1']]];kf_specialty_migrate($legacy);check($legacy['specialties']['coach']['xp']===167&&$legacy['legacyCareerXP']===0,'single known specialty migration');
$legacy=['xp'=>167,'mail'=>[['id'=>'coach-start-kf-5-01-1'],['id'=>'paid-manager-kf-5-01-1']]];kf_specialty_migrate($legacy);check($legacy['legacyCareerXP']===167&&count(kf_specialty_roles($legacy))===2,'mixed legacy XP preserved without fabricated split');
unset($p);
echo "PASS weekly job roles, persistent offers, rejection and correct role contracts\n";


$w=kf_init('development-server');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'800',$id);$p=kf_youth_roster($w,$id)[0];$skill='keeping';foreach(KF_TRAIN_SKILLS as $k)if($p['skills'][$k]<$p['potential']){$skill=$k;break;}$before=$p['skills'][$skill];$price=kf_training_catalog($w)['player-'.$skill]['price'];kf_training($w,$id,['mode'=>'buy','scope'=>'player','skill'=>$skill,'expectedPrice'=>$price]);kf_training($w,$id,['youth'=>true,'player'=>$p['id'],'skill'=>$skill,'payment'=>'inventory']);check(kf_youth_roster($w,$id)[0]['skills'][$skill]===$before+1,'youth training persists');try{kf_training($w,$id,['youth'=>true,'player'=>$p['id'],'skill'=>$skill,'free'=>true]);throw new RuntimeException('duplicate training');}catch(DomainException $e){}kf_medical($w,$id,['mode'=>'hire','staff'=>KF_DOCTOR]);check(kf_balance($w,$id)===1000-kf_economy($w)[KF_DOCTOR]-$price,'medical cost');kf_advance_shared($w,'800',null,100);check(count($w['youthRounds'][0])===40,'shared youth league round');check(kf_youth_tables($w)[5][0]['p']===1,'youth table');echo "PASS shared youth, training and medicine\n";

$w=kf_init('transfer-shared');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';$b='kf-5-02';kf_claim($w,'901',$a);kf_claim($w,'902',$b);$p=kf_roster($w,$b)[0];$price=kf_transfer_quote($p);$w['wallets'][$a]=$price+100;kf_transfer_request($w,'901',['seller'=>$b,'player'=>$p['id'],'price'=>$price]);$offer=reset($w['transferOffers']);check(kf_balance($w,$a)===$price+100,'no premature charge');kf_transfer_reply($w,'902',['id'=>$offer['id'],'accept'=>true]);check(in_array($p['id'],array_column(kf_roster($w,$a),'id'),true)&&!in_array($p['id'],array_column(kf_roster($w,$b),'id'),true),'player moved once');check(kf_balance($w,$a)===100&&kf_balance($w,$b)===1000+$price,'atomic finances');echo "PASS shared transfer ownership, seller consent and atomic club finances\n";

$w=kf_init('interactive-shared');kf_store_init($w);kf_enable_shared_career($w);$pair=kf_next($w)['pairs'][0];[$a,$b]=$pair;kf_claim($w,'1001',$a);kf_claim($w,'1002',$b);kf_advance_shared($w,'1001',null,100);$e=$w['event']['id'];kf_ready($w,'1001',$e,'attack',100,'normal');kf_ready($w,'1002',$e,'defense',101,'normal');check(isset($w['event']['matches'][0]['live']),'live kickoff');kf_tick($w,126);check($w['event']['matches'][0]['live']['phase']==='half','server half-time');$line=$w['event']['matches'][0]['live']['lineups'][$a];kf_live_adjust($w,'1001',['event'=>$e,'style'=>'balanced','lineup'=>$line],126);$solo=$w;$solo['event']['matches'][0]['humans']=[$a];
$go=['event'=>$e,'style'=>'balanced','lineup'=>$line,'continue'=>true];
kf_live_adjust($solo,'1001',$go,127);
$live=$solo['event']['matches'][0]['live'];
check($live['phase']==='second'&&$live['secondAt']===127&&$live['end']===152&&isset($live['second']),'continue immediately starts a full second half vs AI');
kf_live_adjust($w,'1001',$go,127);
check($w['event']['matches'][0]['live']['phase']==='half','other human can finish substitutions');
kf_live_adjust($w,'1002',['event'=>$e,'style'=>'defense','lineup'=>$w['event']['matches'][0]['live']['lineups'][$b],'continue'=>true],128);
check($w['event']['matches'][0]['live']['secondAt']===128,'both humans ready');
kf_tick($w,171);check($w['event']['matches'][0]['hg']!==null&&isset($w['event']['matches'][0]['report']),'shared final result and report');check($w['round']===1,'one final result');$xp=$w['managers']['1001']['xp'];kf_tick($w,172);check($w['managers']['1001']['xp']===$xp,'no double rewards');echo "PASS live shared match, half-time changes and single reward\n";

$w=kf_init('super-seven');kf_store_init($w);kf_enable_shared_career($w);$w['round']=30;$champ='kf-5-01';$w['cup']=[['champion'=>$champ]];$draw=kf_draw($w,'super');$top=array_column(kf_rows($w,1),'id');check($draw['pairs']===[[$top[0],$top[3]],[$top[1],$top[2]]]&&!$draw['byes']&&$draw['label']==='Полуфинал','top four seeded for supercup');echo "PASS shared supercup qualification\n";

$catalog=kf_init('russian-catalog-v2');check($catalog['catalogVersion']===2,'catalog v2');check(count($catalog['clubs'])===80,'80 clubs');for($l=1;$l<=5;$l++){$clubs=array_filter($catalog['clubs'],fn($c)=>$c['level']===$l);check(count($clubs)===16,'16 clubs in every division');check(count(array_filter($clubs,fn($c)=>($c['country']??'')==='RU'))===6,'six Russian clubs per division');}check(count(array_unique(array_column($catalog['clubs'],'name')))===80,'unique club names');$old=$catalog;$old['catalogVersion']=1;$old['clubs']['kf-1-02']['name']='Managed club';$old['clubs']['kf-1-02']['owner']='42';$old['clubs']['kf-1-05']['name']='Old AI club';check(kf_apply_catalog($old),'upgrade empty season');check($old['clubs']['kf-1-02']['name']==='Managed club'&&$old['clubs']['kf-1-05']['name']==='Краснодар','preserve managed club and refresh vacant slot');$old['catalogVersion']=1;$old['round']=1;$copy=$old;check(!kf_apply_catalog($old)&&$old===$copy,'do not rename active season');echo "PASS Russian catalog, 80 slots and safe migration\n";

$w=kf_init('extra-economy');kf_store_init($w);kf_enable_shared_career($w);$ids=array_keys($w['clubs']);kf_claim($w,'1001',$ids[0]);$w['managers']['1001']['wallet']=250;$before=kf_balance($w,$ids[0]);kf_salary_exchange($w,'1001',['kc'=>50,'rate'=>5]);check($w['managers']['1001']['wallet']===0&&kf_balance($w,$ids[0])===$before+50,'salary exchange');try{kf_salary_exchange($w,'1001',['kc'=>1,'rate'=>5]);throw new RuntimeException('negative salary');}catch(DomainException $e){}
kf_extra_create($w,['name'=>'Тест кубок','format'=>'cup','limit'=>4,'prizes'=>[1000,500,0]]);$id=array_key_first($w['extraTournaments']);kf_extra_invite($w,$id,array_slice($ids,0,4));kf_extra_join($w,'1001',$id);kf_extra_admin($w,['id'=>$id,'mode'=>'start','clubs'=>[]]);$now=100;$old=null;for($i=0;$i<2;$i++){kf_advance_shared($w,'1001',$old,$now);$old=$w['event']['id'];kf_tick($w,$now+KF_WINDOW);$now+=KF_WINDOW+1;}check($w['round']===0&&empty($w['results']),'extra does not affect main league');check($w['extraTournaments'][$id]['status']==='finished','extra cup complete');$rank=$w['extraTournaments'][$id]['ranking'];check(kf_balance($w,$rank[0])>=2000&&kf_balance($w,$rank[1])>=1500,'prizes paid');$cash=kf_balance($w,$rank[0]);kf_tick($w,$now);check(kf_balance($w,$rank[0])===$cash,'prizes once');echo "PASS salary exchange and independent additional tournament\n";

$w=kf_init('founder-lowest-only');kf_store_init($w);kf_enable_shared_career($w);$draft=['name'=>'Новый клуб для проверки','city'=>'Тест','color'=>'#b6f66c'];$before=$w;for($l=1;$l<5;$l++){$id=array_key_first(array_filter($w['clubs'],fn($c)=>$c['level']===$l));try{kf_found_shared($w,'555',array_merge($draft,['club'=>$id]));throw new RuntimeException('founding accepted above lowest division');}catch(DomainException $e){check(strpos($e->getMessage(),'низшем дивизионе')!==false,'specific restriction');}check($w===$before,'rejected founding leaves world unchanged');}$id='kf-5-01';$w['clubs'][$id]['level']=4;try{kf_found_shared($w,'555',array_merge($draft,['club'=>$id]));throw new RuntimeException('promoted slot accepted');}catch(DomainException $e){}$w['clubs'][$id]['level']=5;kf_claim($w,'556',$id);try{kf_found_shared($w,'555',array_merge($draft,['club'=>$id]));throw new RuntimeException('occupied slot accepted');}catch(DomainException $e){}$id='kf-5-02';kf_found_shared($w,'555',array_merge($draft,['club'=>$id]));check($w['clubs'][$id]['level']===5&&kf_mine($w,'555')===$id&&count($w['clubs'])===80,'lowest free slot only');kf_claim($w,'557','kf-1-01');check(kf_mine($w,'557')==='kf-1-01','ready club acquisition remains unrestricted');echo "PASS founder lowest division, current division not ID, occupied slots, unchanged higher-division acquisition\\n";

$w=kf_init('founder-crest-v3');kf_store_init($w);kf_enable_shared_career($w);$draft=['club'=>'kf-5-01','name'=>'Горец Тест','city'=>'Махачкала','color'=>'#123456','nameMode'=>'caucasus','crest'=>['primary'=>'#123456','secondary'=>'#abcdef','ink'=>'#ffffff','border'=>'#223344','shape'=>'pennant','pattern'=>'quarters','symbol'=>'mountain']];$before=$w;foreach([['logo'=>'data:image/png;base64,AAAA'],['customLogo'=>'x'],['nameMode'=>'invalid'],['crest'=>array_merge($draft['crest'],['symbol'=>'../bad'])]] as $bad){try{kf_found_shared($w,'900',array_merge($draft,$bad));throw new RuntimeException('invalid founding accepted');}catch(DomainException $e){}check($w===$before,'invalid founding leaves world unchanged');}kf_found_shared($w,'900',$draft);$c=$w['clubs']['kf-5-01'];check($c['crest']===$draft['crest']||($c['crest']['primary']==='#123456'&&$c['crest']['secondary']==='#abcdef'&&$c['crest']['pattern']==='quarters'),'independent crest colors');check(!isset($c['logo'])&&$c['nameMode']==='caucasus','no custom logo at founding');$names=kf_found_name_pool('caucasus');foreach(array_merge(kf_roster($w,'kf-5-01'),kf_youth_roster($w,'kf-5-01')) as $p)check(in_array($p['name'],$names,true),'regional roster name');check(count(kf_found_name_pool('russia'))>=23&&count(kf_found_name_pool('world'))>=23&&count(kf_found_name_pool('auto'))>=23,'all name pools');try{kf_crest_change($w,'kf-5-01',['mode'=>'upload','logo'=>'x']);throw new RuntimeException('unpaid upload accepted');}catch(DomainException $e){}echo "PASS founder validated crest parameters, paid custom logo and regional squad names\n";

$letters=kf_found_crest(['shape'=>'shield','pattern'=>'split','symbol'=>'letters','primary'=>'#123456','secondary'=>'#abcdef','ink'=>'#ffffff','border'=>'#223344','letterText'=>'КФ12','letterFont'=>'serif'],'#123456');check($letters['symbol']==='letters'&&$letters['letterText']==='КФ12'&&$letters['letterFont']==='serif','letter crest persists');foreach(['<x>','ABCDE','😀'] as $bad){try{kf_found_crest(array_merge($letters,['letterText'=>$bad]),'#123456');throw new RuntimeException('invalid monogram accepted');}catch(DomainException $e){}}try{kf_found_crest(array_merge($letters,['letterFont'=>'bad']),'#123456');throw new RuntimeException('invalid font accepted');}catch(DomainException $e){}foreach(['car','bridge','kiwi-bird','volleyball','rocket'] as $icon)check(kf_found_crest(array_merge($letters,['symbol'=>$icon]),'#123456')['symbol']===$icon,'new icon allowed');echo "PASS categorized symbols and validated letter monograms\n";

foreach(['shirt','football-pitch','football-goal','football-boot','football-whistle','football-corner','football-cards','football-glove'] as $icon)check(kf_found_crest(array_merge($letters,['symbol'=>$icon]),'#123456')['symbol']===$icon,'football icon allowed');echo "PASS football-specific crest icons\\n";

foreach(['diamond-dynamo','diamond-spartak'] as $shape){$d=kf_found_crest(array_merge($letters,['shape'=>$shape]),'#123456');check($d['shape']===$shape&&$d['symbol']==='letters'&&$d['letterText']==='КФ12','rhombus shape and monogram persisted');}echo "PASS both new rhombus shapes are accepted by server\n";

$w=kf_init('restored-dashboard');kf_store_init($w);kf_enable_shared_career($w);kf_claim($w,'500','kf-5-01');$public=kf_public($w,'500');$d=$public['dashboard'];check(in_array('kf-5-01',[$d['next']['home'],$d['next']['away']],true),'next match belongs to manager');check(in_array('kf-5-01',[$d['youthNext']['home'],$d['youthNext']['away']],true),'youth next belongs to manager');check(kf_public($w,null)['dashboard']['next']===null,'guest has no private fixture');echo "PASS restored dashboard uses real shared fixture data\n";

$w=kf_init('tactical-window');$id='kf-5-01';$ps=kf_roster($w,$id);$line=[];$used=[];foreach(kf_formation_roles('4-3-3') as $role){foreach($ps as $p){if($p['position']===$role&&!in_array($p['id'],$used,true)){$line[]=$p['id'];$used[]=$p['id'];break;}}}kf_set_tactics($w,$id,['formation'=>'4-3-3','lineup'=>$line,'style'=>'attack','press'=>'high','tempo'=>'fast']);check($w['tactics'][$id]['formation']==='4-3-3'&&$w['tactics'][$id]['press']==='high'&&$w['tactics'][$id]['tempo']==='fast','complete tactics saved');$f=kf_tactic_factors($w['tactics'][$id]);check($f['attack']>1&&kf_tactic_factors([])['attack']===1.,'match factors affect simulation, neutral legacy default');$before=$w;foreach([['formation'=>'bad'],['press'=>'bad'],['tempo'=>'bad'],['lineup'=>array_fill(0,11,$line[0])]] as $bad){try{kf_set_tactics($w,$id,array_merge(['formation'=>'4-3-3','lineup'=>$line,'style'=>'attack','press'=>'high','tempo'=>'fast'],$bad));throw new RuntimeException('invalid tactic accepted');}catch(DomainException $e){}check($w===$before,'invalid tactic rejected atomically');}$y=kf_youth_roster($w,$id);$yl=[];$used=[];foreach(kf_formation_roles('4-2-3-1') as $role){foreach($y as $p){if($p['position']===$role&&!in_array($p['id'],$used,true)){$yl[]=$p['id'];$used[]=$p['id'];break;}}}kf_set_tactics($w,$id,['youth'=>true,'formation'=>'4-2-3-1','lineup'=>$yl,'style'=>'defense','press'=>'low','tempo'=>'slow']);check($w['youthTactics'][$id]['formation']==='4-2-3-1'&&$w['tactics'][$id]['formation']==='4-3-3','separate youth tactics');echo "PASS tactical formations, pressing, tempo, validation and independent youth settings\n";

$w=kf_init('club-overview');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';$p=kf_club_overview($w,$id);$ps=kf_roster($w,$id);$slots=kf_lineup_slots($w,$id);$expected=0;$count=0;foreach($slots['players'] as $i=>$player)if($player){$expected+=kf_position_rating($player,$slots['roles'][$i]);$count++;}check($count===11&&$p['rating']===(int)round($expected/$count),'overall starting eleven rating');check($p['players']===count($ps)&&$p['total']===16&&$p['rank']>=1,'real club profile standings');$y=kf_club_overview($w,$id,true);$yc=$w;$yc['rosterOverrides'][$id]=kf_youth_roster($w,$id);$yc['extraPlayers'][$id]=[];$yc['tactics']=$w['youthTactics']??[];$yc['simulationTeam']='youth';check($y['players']===count(kf_youth_roster($w,$id))&&$y['rating']===kf_lineup_rating($yc,$id),'youth uses separate lineup rating');check($p['attributes']['overall']===(int)round(kf_power($w,$id)),'match simulation rating');try{kf_club_overview($w,'not-a-club');throw new RuntimeException('invalid club accepted');}catch(DomainException $e){}echo "PASS club overview rating, match attributes, standings and separate youth roster\n";

$w=kf_init('training-catalog');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'900',$id);$cat=kf_training_catalog($w);check($cat['player-attack']['price']===80&&$cat['team-session']['price']===120,'balanced default course prices');$p=kf_roster($w,$id)[0];$skill=null;foreach(KF_TRAIN_SKILLS as $k)if($p['skills'][$k]<$p['potential']){$skill=$k;break;}check($skill!==null,'trainable player');$course='player-'.$skill;$price=$cat[$course]['price'];$balance=kf_balance($w,$id);kf_training($w,$id,['mode'=>'buy','scope'=>'player','skill'=>$skill,'expectedPrice'=>$price]);check($w['inventory'][$id]['training'][$course]===1&&kf_balance($w,$id)===$balance-$price,'purchase stores course');$before=kf_balance($w,$id);kf_training($w,$id,['player'=>$p['id'],'scope'=>'player','skill'=>$skill,'payment'=>'inventory']);check($w['inventory'][$id]['training'][$course]===0&&kf_balance($w,$id)===$before,'inventory used without double payment');check(kf_roster($w,$id)[0]['skills'][$skill]===$p['skills'][$skill]+1,'skill grows one point');$before=$w;try{kf_training($w,$id,['mode'=>'buy','scope'=>'player','skill'=>$skill,'expectedPrice'=>$price+1]);throw new RuntimeException('stale price accepted');}catch(DomainException $e){}check($w===$before,'stale price does not change world');echo "PASS classic skill course prices, purchase inventory, redemption, growth and stale price guard\n";

$w=kf_init('player-actions');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'990',$id);$ps=kf_roster($w,$id);$p=array_values(array_filter($ps,fn($p)=>$p['position']==='ЗАЩ'))[0];$pid=$p['id'];kf_change_position($w,$id,['player'=>$pid,'position'=>'ВРТ']);$q=array_values(array_filter(kf_roster($w,$id),fn($x)=>$x['id']===$pid))[0];check($q['position']==='ВРТ'&&$q['skills']===$p['skills']&&$q['rating']===kf_roster_rating($q),'position change retains every skill');$offers=kf_outgoing_offers($w,$id,$pid,'loan',5);check(count($offers)>0,'loan offers available');$o=$offers[0];$cash=kf_balance($w,$id);kf_outgoing_accept($w,$id,['player'=>$pid,'club'=>$o['club'],'mode'=>'loan','term'=>5,'price'=>$o['price']]);check(kf_loaned($w,$pid)&&kf_loan_reserved($w,$id)===1&&!in_array($pid,array_column(kf_roster($w,$id),'id'),true)&&kf_balance($w,$id)===$cash+$o['price'],'loan moves player and credits fee');$w['round']=5;kf_return_loans($w);check(!kf_loaned($w,$pid)&&in_array($pid,array_column(kf_roster($w,$id),'id'),true)&&!in_array($pid,array_column(kf_roster($w,$o['club']),'id'),true),'loan returns without duplicate');echo "PASS skill-preserving position changes, loan quotes, payments and return\n";

$w=kf_init('market-rent');kf_store_init($w);kf_enable_shared_career($w);$own='kf-5-01';kf_claim($w,'993',$own);$items=kf_market_catalog($w,$own,'rent',5);check(count($items)>0,'incoming loan catalogue');$x=array_values(array_filter($items,fn($x)=>$x['available']&&$x['price']<=kf_balance($w,$own)))[0];$pid=$x['player']['id'];$cash=kf_balance($w,$own);kf_rent_player($w,$own,['seller'=>$x['club'],'player'=>$pid,'term'=>5,'price'=>$x['price']]);check(kf_loaned($w,$pid)&&kf_balance($w,$own)===$cash-$x['price'],'incoming loan fee and ownership');$w['round']=5;kf_return_loans($w);check(!kf_loaned($w,$pid)&&!in_array($pid,array_column(kf_roster($w,$own),'id'),true),'incoming loan returned');echo "PASS incoming loan market and return\n";


$w=kf_init('advanced-market');kf_store_init($w);kf_enable_shared_career($w);
$a='kf-5-01';$b='kf-5-02';$c='kf-5-03';$d='kf-5-04';
kf_claim($w,'9911',$a);kf_claim($w,'9912',$b);kf_claim($w,'9913',$c);
foreach([$a,$b,$c,$d] as $club)$w['wallets'][$club]=100000;
$free=array_values(array_filter(kf_market_catalog($w,$a,'free',10),fn($x)=>$x['available']))[0];$cash=kf_balance($w,$a);kf_free_sign($w,$a,['player'=>$free['player']['id'],'price'=>$free['price']]);
check(kf_balance($w,$a)===$cash-$free['price']&&in_array($free['player']['id'],array_column(kf_roster($w,$a),'id'),true),'free signing');
$before=$w;try{kf_free_sign($w,$b,['player'=>$free['player']['id'],'price'=>$free['price']]);throw new RuntimeException('duplicate free signing');}catch(DomainException $e){}check($before===$w,'free agent globally unique');
$p=kf_roster($w,$a)[0];$base=kf_transfer_quote($p,$w);$price=max($base,kf_interest_price($base,kf_player_interest($w,$b,$p,$a)),kf_interest_price($base,kf_player_interest($w,$c,$p,$a)));kf_market_auction($w,$a,['mode'=>'list','player'=>$p['id'],'price'=>$price,'hours'=>1],1000);$lot=array_key_first($w['marketAuctions']);$cashB=kf_balance($w,$b);$cashC=kf_balance($w,$c);
kf_market_auction($w,$b,['mode'=>'bid','id'=>$lot,'price'=>$price],1100);check(kf_balance($w,$b)===$cashB-$price,'bid escrow');
$higher=$price+max(5,(int)ceil($price*.05));kf_market_auction($w,$c,['mode'=>'bid','id'=>$lot,'price'=>$higher],1200);check(kf_balance($w,$b)===$cashB&&kf_balance($w,$c)===$cashC-$higher,'outbid refund');
$cashA=kf_balance($w,$a);check(kf_market_tick($w,4700),'settle auction');check($w['marketAuctions'][$lot]['status']==='sold'&&kf_balance($w,$a)===$cashA+$higher&&kf_balance($w,$c)===$cashC-$higher,'auction settled once');check(in_array($p['id'],array_column(kf_roster($w,$c),'id'),true)&&!in_array($p['id'],array_column(kf_roster($w,$a),'id'),true),'auction ownership');check(!kf_market_tick($w,4800),'no double settlement');
$p=kf_roster($w,$a)[3];$q=kf_roster($w,$b)[3];kf_market_exchange($w,$a,['seller'=>$b,'give'=>$p['id'],'player'=>$q['id']]);$ex=array_key_first($w['marketExchanges']);kf_market_exchange_reply($w,$b,['id'=>$ex,'accept'=>true]);check(in_array($q['id'],array_column(kf_roster($w,$a),'id'),true)&&in_array($p['id'],array_column(kf_roster($w,$b),'id'),true),'accepted exchange');
$p=kf_roster($w,$d)[3];$quote=kf_transfer_quote($p,$w);$cash=kf_balance($w,$b);$price=max((int)ceil($quote*.85),kf_interest_price($quote,kf_player_interest($w,$b,$p,$d)));kf_market_negotiate($w,'9912',$b,['seller'=>$d,'player'=>$p['id'],'price'=>$price]);check(kf_balance($w,$b)===$cash-$price&&in_array($p['id'],array_column(kf_roster($w,$b),'id'),true),'negotiation lower quote');
kf_market_star($w,'9911',['player'=>$p['id']]);check(in_array($p['id'],kf_market_public($w,'9911')['stars'],true)&&!in_array($p['id'],kf_market_public($w,'9912')['stars'],true),'private stars');kf_market_star($w,'9911',['player'=>$p['id']]);check(!kf_market_public($w,'9911')['stars'],'remove star');
kf_market_scout($w,'9911',$a,['role'=>'ПЗ','budget'=>10000,'age'=>23]);$report=kf_market_public($w,'9911')['scout'];check(count($report['items'])>0&&count($report['items'])<=12,'scouting recommendations');
echo "PASS advanced free agents, escrow, outbid refund, auction settlement, exchanges, negotiations, private stars and scouting\n";

$w=kf_init('market-willingness');kf_store_init($w);kf_enable_shared_career($w);
$weak='kf-5-01';$strong='kf-1-01';kf_claim($w,'9981',$weak);kf_claim($w,'9982',$strong);$w['wallets'][$weak]=1000000;$w['wallets'][$strong]=1000000;
$stars=kf_market_catalog($w,$weak,'famous',10);check(count($stars)>=20,'star catalogue');$x=$stars[0];check($x['available']&&!isset($x['interest']),'star can receive a proposal without a pre-announced decision');
$before=$w;try{kf_market_external_sign($w,$weak,['player'=>$x['player']['id'],'price'=>$x['basePrice'],'offer'=>true]);throw new RuntimeException('refusal bypassed');}catch(DomainException $e){}check($before===$w,'refusal does not debit or move player');
$local=kf_market_catalog($w,$weak,'buy',10);check(count($local)===79*23,'all five divisions including unavailable players');
$world=kf_market_catalog($w,$strong,'world',10);check(in_array($x['player']['id'],array_column(array_column($world,'player'),'id'),true),'stars also present in global market');
$star=kf_market_catalog($w,$strong,'famous',10)[0];check($star['available']&&$star['price']>$star['basePrice'],'reputation premium');$cash=kf_balance($w,$strong);
kf_market_external_sign($w,$strong,['player'=>$star['player']['id'],'price'=>$star['price']]);check(kf_balance($w,$strong)===$cash-$star['price']&&in_array($star['player']['id'],array_column(kf_roster($w,$strong),'id'),true),'star signed once');check(!in_array($star['player']['id'],array_column(kf_star_catalog($w),'id'),true),'star globally unique');
$next=kf_market_catalog($w,$weak,'famous',10)[0];$offer=$next['basePrice']*4;$cash=kf_balance($w,$weak);kf_market_external_sign($w,$weak,['player'=>$next['player']['id'],'price'=>$offer,'offer'=>true]);check(kf_balance($w,$weak)===$cash-$offer,'a high offer can recruit a star to a weak club');
echo "PASS consolidated market, rejected low offer, high offer acceptance and unique signing\n";


$w=kf_init('scout-network');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';$b='kf-5-02';kf_claim($w,'7101',$a);kf_claim($w,'7102',$b);$w['wallets'][$a]=100000;
$tiers=array_column(kf_scout_quotes($w),null,'id');$countries=array_merge(...array_values(kf_scout_regions()));check(count($countries)>=190&&count(array_unique($countries))===count($countries),'worldwide scouting destinations');
$cash=kf_balance($w,$a);$before=$w;try{kf_scout_send($w,'7101',$a,['tier'=>'basic','country'=>'BR','role'=>'','price'=>$tiers['basic']['countryFees']['BR']],1000);throw new RuntimeException('unhired scout');}catch(DomainException $e){}check($w===$before,'unhired scout not charged');
foreach($tiers as $tier=>$t){
 kf_scout_hire($w,$a,['tier'=>$tier,'price'=>$t['hire']]);
 kf_scout_send($w,'7101',$a,['tier'=>$tier,'country'=>'BR','role'=>'НАП','price'=>$t['countryFees']['BR']],1000);
 if($tier==='basic')check(!kf_scout_tick($w,99999999),'wall clock alone cannot finish an unboosted mission');
}
$before=$w;try{kf_scout_hire($w,$a,['tier'=>'basic','price'=>250]);throw new RuntimeException('duplicate hire');}catch(DomainException $e){}check($w===$before,'duplicate hire not charged');
check(count(kf_scout_public($w,'7101')['hired'])===3&&!kf_scout_public($w,'7102')['hired'],'club-owned staff');
check(count($w['scoutMissions']['7101'])===3&&kf_balance($w,$a)===$cash-array_sum(array_column(array_column($tiers,'countryFees'),'BR'))-array_sum(array_column($tiers,'hire')),'three independent paid scouts');
$before=$w;try{kf_scout_send($w,'7101',$a,['tier'=>'basic','country'=>'BR','role'=>'','price'=>$tiers['basic']['countryFees']['BR']],1001);throw new RuntimeException('duplicate active expedition');}catch(DomainException $e){}check($w===$before,'duplicate mission is not charged');
$success=0;$failed=0;for($i=0;$i<500;$i++){$probe=['id'=>'trial-'.$i,'tier'=>'elite','country'=>'BR','role'=>'НАП'];$n=kf_scout_result_count($w,$probe);if($n)$success++;else $failed++;}check($success>0&&$failed>0,'both successful and empty expeditions possible');
foreach($w['scoutMissions']['7101'] as $m){
 $tier=$tiers[$m['tier']];$days=$m['dueDay']-$m['startDay'];
 check($m['tier']==='elite'?$days===0:($days>=$tier['minDays']&&$days<=$tier['maxDays']),'mission duration with and without full staffing');
}
$w['round']=10;check(!kf_scout_tick($w,1700),'instant reports are generated once');
$report=kf_scout_public($w,'7101');check(count($report['missions'])===3&&!kf_scout_public($w,'7102')['missions'],'private scouting reports');
foreach($report['missions'] as $m){$t=$tiers[$m['tier']];check($m['status']==='ready'&&count($m['players'])>=1&&count($m['players'])<=$t['count'],'scout results count');foreach($m['players'] as $x){$p=$x['player'];check($p['age']>=14&&$p['age']<17&&$p['rating']>=$t['min']&&$p['rating']<=$t['max']&&$p['position']==='НАП'&&$p['country']==='BR'&&$p['rating']===kf_roster_rating($p),'scouted player constraints');}}
$m=array_values(array_filter($report['missions'],fn($m)=>$m['tier']==='elite'))[0];$x=$m['players'][0];$pid=$x['player']['id'];
unset($w['scoutMissions']['7101'][$m['id']]['chooseTerm']); // Preserve the saved-report workflow.
$w['scoutMissions']['7101'][$m['id']]['players'][0]['terms']=['state'=>'consider','price'=>$x['price']];$before=$w;try{kf_scout_sign($w,'7101',$a,['mission'=>$m['id'],'player'=>$pid,'price'=>$x['price']]);throw new RuntimeException('unaccepted signing');}catch(DomainException $e){}check($w===$before,'cannot sign before agreement');
kf_scout_contact($w,'7101',$a,['mission'=>$m['id'],'player'=>$pid]);$terms=$w['scoutMissions']['7101'][$m['id']]['players'][0]['terms'];check($terms['state']==='waiting'&&$terms['replyDay']>=12&&$terms['replyDay']<=13,'delayed answer 2-3 calendar days');
$w['round']=$terms['replyDay']-1;check(!kf_scout_tick($w,2000),'no early contract answer');$w['round']=$terms['replyDay'];check(kf_scout_tick($w,2000),'contract reply arrives');
$w['scoutMissions']['7101'][$m['id']]['players'][0]['terms']=['state'=>'premium','price'=>$x['price']+50];$before=$w;try{kf_scout_sign($w,'7101',$a,['mission'=>$m['id'],'player'=>$pid,'price'=>$x['price']]);throw new RuntimeException('discount bypass');}catch(DomainException $e){}check($w===$before,'premium required');$x['price']+=50;$before=$w;try{kf_scout_sign($w,'7102',$b,['mission'=>$m['id'],'player'=>$pid,'price'=>$x['price']]);throw new RuntimeException('other manager signs private talent');}catch(DomainException $e){}check($w===$before,'report access control');
$cash=kf_balance($w,$a);kf_scout_sign($w,'7101',$a,['mission'=>$m['id'],'player'=>$pid,'price'=>$x['price']]);check(kf_balance($w,$a)===$cash-$x['price']&&in_array($pid,array_column(kf_youth_roster($w,$a),'id'),true)&&!in_array($pid,array_column(kf_roster($w,$a),'id'),true),'signing exclusively to U19');
check(!in_array($pid,array_column(array_column($w['scoutMissions']['7101'][$m['id']]['players'],'player'),'id'),true)&&$w['scoutMissions']['7101'][$m['id']]['resolvedCount']===1,'signed candidate removed, expedition retained');
$before=$w;try{kf_scout_sign($w,'7101',$a,['mission'=>$m['id'],'player'=>$pid,'price'=>$x['price']]);throw new RuntimeException('duplicate talent signing');}catch(DomainException $e){}check($w===$before,'duplicate signing rejected');
$beforePlayer=array_values(array_filter(kf_youth_roster($w,$a),fn($p)=>$p['id']===$pid))[0];$cash=kf_balance($w,$a);kf_youth_promote($w,$a,['player'=>$pid]);$afterPlayer=array_values(array_filter(kf_roster($w,$a),fn($p)=>$p['id']===$pid))[0];check(!in_array($pid,array_column(kf_youth_roster($w,$a),'id'),true)&&$afterPlayer['skills']===$beforePlayer['skills']&&kf_balance($w,$a)===$cash,'manual promotion preserves skills and is free');
foreach(['BG','JP','BR','DE','RU'] as $c){$name=kf_scout_name($c,kf_scout_region($c),'test-name');check(str_contains($name,' '),'national first and last name');}
$legacyReport=['startDay'=>12,'players'=>[['signed'=>true,'player'=>['id'=>'old-signed']],['signed'=>false,'terms'=>['state'=>'declined'],'player'=>['id'=>'old-declined']],['signed'=>false,'terms'=>['state'=>'refused','rejected'=>[1]],'player'=>['id'=>'retry']],['signed'=>false,'terms'=>['state'=>'waiting'],'player'=>['id'=>'waiting']]]];
check(kf_scout_prune_report($legacyReport)&&array_column(array_column($legacyReport['players'],'player'),'id')===['retry','waiting']&&$legacyReport['resolvedCount']===2&&$legacyReport['startDay']===12,'legacy terminal candidates cleaned while retry and daily limit retained');
check(!kf_scout_prune_report($legacyReport)&&$legacyReport['resolvedCount']===2,'scout cleanup idempotent');
echo "PASS scouting calendar duration, negotiations, premium, country names, U19 signing and manual promotion\n";
echo "PASS resolved scout candidates removed without deleting expedition or retryable offers\n";


$w=kf_init('sporting-nationality');kf_store_init($w);kf_enable_shared_career($w);
$a='kf-5-01';$b='kf-5-02';kf_claim($w,'8101',$a);$w['wallets'][$a]=100000;
$countries=[];foreach(array_keys($w['clubs']) as $id){foreach(array_merge(kf_roster($w,$id),kf_youth_roster($w,$id)) as $p){check(is_string($p['country'])&&kf_scout_region($p['country'])!==null,'all senior and youth players have valid countries');$countries[$p['country']]=true;}}
check(count($countries)>5,'international fictional roster variety');
$ps=kf_roster($w,$a);$p=$ps[0];$legacy=$p;unset($legacy['country']);check(kf_player_country($legacy)===$p['country'],'stable legacy identity');$legacy['country']='JP';check(kf_player_country($legacy)==='JP','explicit nationality preserved');
$before=kf_roster($w,$a);kf_save_roster($w,$a,$before);check(kf_roster($w,$a)===$before,'save preserves roster identity and nationality');
$overview=kf_club_overview($w,$a);check(count(array_filter($overview['roster'],fn($p)=>isset($p['country'])))===count($before),'club overview exposes country');
$p=kf_roster($w,$b)[3];$price=kf_transfer_quote($p,$w);kf_transfer_move($w,$a,$b,$p['id'],$price);$moved=array_values(array_filter(kf_roster($w,$a),fn($q)=>$q['id']===$p['id']))[0];check($moved['country']===$p['country']&&$moved['name']===$p['name'],'transfer preserves nationality and name');
echo "PASS sporting nationality, legacy identity, overview, roster persistence and transfer stability\n";


$w=kf_init('academy-age');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';kf_claim($w,'8701',$a);
$y=kf_youth_roster($w,$a);$y[0]['age']=20;$y[1]['age']=20;$y[2]['age']=19;$first=$y[0];$second=$y[1];$third=$y[2];kf_save_roster($w,$a,$y,true);
foreach(array_keys($w['clubs']) as $id)$w['wallets'][$id]=100000;
$w['season']=2;check(kf_youth_age_transition($w,true),'season ages academy players');$new=kf_youth_roster($w,$a);check(count($new)===count($y)&&!array_filter($new,fn($p)=>$p['age']>20),'academy age limit and replacement count');
check(isset($w['youthGraduates'][$a][$first['id']],$w['youthGraduates'][$a][$second['id']]),'21-year-old graduates held for decision');check(!in_array($first['id'],array_column($new,'id'),true),'graduate excluded from youth');check(array_values(array_filter($new,fn($p)=>$p['id']===$third['id']))[0]['age']===20,'20-year-old stays eligible');check(!kf_youth_age_transition($w,false),'no repeat aging');
$cash=kf_balance($w,$a);kf_youth_graduate_decide($w,$a,['player'=>$first['id'],'mode'=>'contract']);$p=array_values(array_filter(kf_roster($w,$a),fn($p)=>$p['id']===$first['id']))[0];check($p['age']===21&&$p['skills']===$first['skills']&&$p['country']===$first['country']&&kf_balance($w,$a)===$cash,'contract preserves identity and skills');
$before=$w;try{kf_youth_graduate_decide($w,$a,['player'=>$first['id'],'mode'=>'contract']);throw new RuntimeException('repeat contract');}catch(DomainException $e){}check($w===$before,'duplicate graduation rejected');
$offers=kf_youth_graduate_offers($w,$a,$w['youthGraduates'][$a][$second['id']]);check(count($offers)>0,'real graduate sale offers');$o=$offers[0];$buyerCash=kf_balance($w,$o['club']);$cash=kf_balance($w,$a);kf_youth_graduate_decide($w,$a,['player'=>$second['id'],'mode'=>'sale','club'=>$o['club'],'price'=>$o['price']]);check(kf_balance($w,$a)===$cash+$o['price']&&kf_balance($w,$o['club'])===$buyerCash-$o['price']&&in_array($second['id'],array_column(kf_roster($w,$o['club']),'id'),true)&&!isset($w['youthGraduates'][$a][$second['id']]),'real graduate transfer and balanced cash');
echo "PASS academy aging, U19 age limit, preserved graduate identity, contract and paid sale\n";

$w=kf_init('training-chemistry');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'9991',$id);$w['wallets'][$id]=10000;$ps=kf_roster($w,$id);$ids=array_column($ps,'id');$p=$ps[0];
$before=$w;foreach(['free','direct','inventory'] as $payment){try{kf_training($w,$id,['player'=>$p['id'],'scope'=>'player','skill'=>'attack','payment'=>$payment]);throw new RuntimeException('unpaid training accepted');}catch(DomainException $e){}check($w===$before,'unpaid training rejected without side effects');}
$w['inventory'][$id]['training']['team-defense']=2;check(kf_training_inventory($w,$id)['team-session']===2,'legacy team courses preserved');$cash=kf_balance($w,$id);kf_training($w,$id,['scope'=>'team','skill'=>'session','payment'=>'inventory']);check(kf_training_inventory($w,$id)['team-session']===1&&kf_balance($w,$id)===$cash,'team training consumes purchased inventory only');
$links=$w['teamChemistry'][$id]['main'];check(kf_chemistry($links,$ids)===44&&kf_chemistry($w['teamChemistry'][$id]['youth']??[],$ids)===40,'chemistry grows independently');$report=$w['trainingReports'][$id]['main'];check($report['chemistry']===44,'team report recorded');
$line=[];$used=[];foreach(kf_formation_roles('4-4-2') as $role){foreach($ps as $q){if($q['position']===$role&&!in_array($q['id'],$used,true)&&!kf_injured($w,$id,$q['id'])){$line[]=$q['id'];$used[]=$q['id'];break;}}}check(count($line)===11,'available starting eleven');kf_set_tactics($w,$id,['formation'=>'4-4-2','lineup'=>$line,'style'=>'balanced']);$base=kf_team_attributes($w,$id)['overall'];$copy=$w;unset($copy['teamChemistry']);check($base>kf_team_attributes($copy,$id)['overall'],'chemistry affects match power');
$natural=$line;[$line[0],$line[10]]=[$line[10],$line[0]];kf_set_tactics($w,$id,['formation'=>'4-4-2','lineup'=>$line,'style'=>'balanced']);check($w['tactics'][$id]['lineup']===$line,'out-of-position lineup accepted');$byId=array_column(kf_roster($w,$id),null,'id');check(kf_position_rating($byId[$line[0]],'ВРТ')<$byId[$line[0]]['rating'],'wrong position lowers rating');check(kf_team_attributes($w,$id)['overall']<$base,'wrong position lowers real team power');check($byId[$line[0]]['position']==='НАП','original position unchanged');
echo "PASS paid-only training, legacy inventory, chemistry match impact and positional ratings\n";


$w=kf_init('medical-outgoing');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'9918',$id);foreach(array_keys($w['clubs']) as $cid)$w['wallets'][$cid]=100000;
foreach([[[],13,18],[['masseur'],2,3],[['therapist'],2,3],[['surgeon'],2,3],[['masseur','therapist','surgeon'],2,3]] as [$staff,$min,$max])for($i=0;$i<50;$i++){$n=kf_medical_days($staff,'medical-'.$i);check($n>=$min&&$n<=$max,'medical staff duration');}
$p=kf_roster($w,$id)[0];kf_record_injury($w,$id,$p,'light','training','test-injury');check(kf_injured($w,$id,$p['id'])&&in_array('Травма на тренировке',array_column($w['managers']['9918']['mail'],'title'),true),'training injury mail');
$status=kf_player_injury_status($w,$id,$p['id']);$record=array_column(kf_club_overview($w,$id)['roster'],null,'id')[$p['id']];
check($status!==null&&$record['injury']===$status&&(array)kf_public_player_injuries($w)===[$p['id']=>$status],'same active injury in public data and player card');
$recovered=$w;$recovered['injuries'][$id][$p['id']]['until']=kf_clock($w);
check(kf_player_injury_status($recovered,$id,$p['id'])===null&&(array)kf_public_player_injuries($recovered)===[],'expired injury is not displayed');
unset($w['injuries'][$id][$p['id']]['rehab']);$w['medicalStaff'][$id]=array_keys(KF_MEDICS);check(!kf_injured($w,$id,$p['id']),'historical full medical staff still recovers instantly');kf_record_injury($w,$id,$p,'light','training','full-medical');check(kf_injured($w,$id,$p['id']),'new injuries need rehabilitation even with legacy medics');
$p=kf_roster($w,$id)[3];kf_outgoing_list($w,$id,['player'=>$p['id'],'mode'=>'sale','term'=>10]);$key=array_key_first($w['outgoingListings']);$l=$w['outgoingListings'][$key];check($l['dueDay']-$l['startDay']>=3&&$l['dueDay']-$l['startDay']<=10&&kf_market_locked($w,$p['id']),'listing duration and lock');check(!kf_outgoing_tick($w),'no offer on listing day');
$before=$w;try{kf_outgoing_list($w,$id,['player'=>$p['id'],'mode'=>'sale']);throw new RuntimeException('duplicate listing');}catch(DomainException $e){}check($w===$before,'duplicate listing rejected');
$cash=kf_balance($w,$id);$w['round']=$l['dueDay'];check(kf_outgoing_tick($w),'daily offers and automatic settlement');$l=$w['outgoingListings'][$key];$clubs=array_column($l['offers'],'club');check(count($clubs)===count(array_unique($clubs))&&count($clubs)<=$l['dueDay']-$l['startDay'],'at most one bid per club and day');
if($l['status']==='completed'){check($l['winner']['price']===max(array_column($l['offers'],'price'))&&kf_balance($w,$id)===$cash+$l['winner']['price']&&!in_array($p['id'],array_column(kf_roster($w,$id),'id'),true),'highest valid offer settles exactly once');}else check($l['status']==='failed'&&kf_balance($w,$id)===$cash,'no offers means no sale');
check(!kf_outgoing_tick($w),'no repeat settlement');
$p=kf_roster($w,$id)[3];kf_outgoing_list($w,$id,['player'=>$p['id'],'mode'=>'loan','term'=>5]);$key=array_key_last($w['outgoingListings']);kf_outgoing_cancel($w,$id,['id'=>$key]);check(!kf_market_locked($w,$p['id']),'cancel releases player');
echo "PASS medical durations, training injury mail, unique daily bids, automatic sale and listing cancellation\n";


$w=kf_init('kh-groups');kf_store_init($w);kf_enable_shared_career($w);$groups=kf_kh_groups($w);check(count($groups)===16&&count(array_unique(array_merge(...$groups)))===80,'sixteen groups all clubs');
$w['round']=10;$pairs=[];for($i=0;$i<5;$i++){$draw=kf_draw($w,'cup');check(!empty($draw['khGroup'])&&count($draw['pairs'])===32,'group day fixtures');foreach($draw['pairs'] as [$a,$b]){$key=strcmp($a,$b)<0?$a.'|'.$b:$b.'|'.$a;check(!isset($pairs[$key]),'no duplicate group fixture');$pairs[$key]=true;}kf_start($w,$draw,100+$i);kf_finish($w);check($w['round']===10&&count($w['khGroupStages'])===$i+1,'group matches not league games');}
foreach(kf_kh_group_public($w) as $g)foreach($g['rows'] as $row)check($row['p']===4,'every club plays four group games');
$qualified=array_map(fn($g)=>$g['rows'][0]['id'],kf_kh_group_public($w));$draw=kf_draw($w,'cup');check($draw['label']==='1/8 финала'&&count($draw['pairs'])===8&&!array_diff(array_merge(...$draw['pairs']),$qualified),'sixteen winners reach round of 16');
for($i=0;$i<4;$i++){kf_start($w,kf_draw($w,'cup'),200+$i);kf_finish($w);}check(count($w['cup'])===4&&end($w['cup'])['champion']&&kf_draw($w,'cup')===null,'KH champion determined');
$legacy=kf_init('legacy-cup');kf_store_init($legacy);kf_enable_shared_career($legacy);$legacy['cup']=[['matches'=>[],'byes'=>array_slice(array_keys($legacy['clubs']),0,64),'champion'=>null]];check(!kf_kh_group_mode($legacy)&&kf_draw($legacy,'cup')['label']==='1/32 финала','existing knockout season retained');
$w=kf_init('paid-tournament');kf_store_init($w);kf_enable_shared_career($w);$clubs=array_slice(array_keys($w['clubs']),0,4);$a=$clubs[0];kf_claim($w,'9950',$a);$cash=kf_balance($w,$a);
kf_extra_create($w,['name'=>'Платный кубок','format'=>'cup','limit'=>4,'prizes'=>[500,100,0],'entryFee'=>50,'participation'=>20,'winReward'=>40]);$id=array_key_first($w['extraTournaments']);kf_extra_invite($w,$id,[$a]);kf_extra_join($w,'9950',$id);check(kf_balance($w,$a)===$cash-50,'registration fee charged');
kf_extra_admin($w,['id'=>$id,'mode'=>'cancel']);check(kf_balance($w,$a)===$cash,'cancel refunds fee');kf_extra_create($w,['name'=>'Лига','format'=>'league','limit'=>4,'prizes'=>[500,100,50],'entryFee'=>50,'participation'=>20,'winReward'=>40]);$id=array_key_last($w['extraTournaments']);kf_extra_invite($w,$id,$clubs);kf_extra_join($w,'9950',$id);kf_extra_admin($w,['id'=>$id,'mode'=>'start','clubs'=>[]]);check(kf_balance($w,$a)===$cash-50,'registered club not charged twice');$draw=kf_extra_next($w);kf_start($w,$draw,100);foreach($w['event']['matches'] as &$m){$m['hg']=1;$m['ag']=0;$m['winner']=$m['home'];}unset($m);$before=kf_balance($w,$a);$win=in_array($a,array_column($w['event']['matches'],'winner'),true);kf_finish($w);check(kf_balance($w,$a)===$before+20+($win?40:0),'participation and win reward');
$w['economy']['trainingPrices']=['player-attack'=>123];$w['economy']['scoutBasicHire']=321;check(kf_training_catalog($w)['player-attack']['price']===123&&kf_scout_tiers($w)['basic']['hire']===321,'configurable actual prices');
echo "PASS KH groups, round of 16, legacy cup, tournament entry fee refunds, match prizes and exact prices\n";


$w=kf_init('server-calendar');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';$b='kf-5-02';$ai='kf-5-03';kf_claim($w,'99001',$a);kf_claim($w,'99002',$b);
kf_calendar_control($w,['mode'=>'start'],1000);check(kf_clock($w)===0&&$w['calendar']['nextAt']===1120&&$w['calendar']['plan']['day']===4,'calendar start stores epoch and schedule');
$before=$w;try{kf_advance_shared($w,'99001',null,1001);throw new RuntimeException('manual advance accepted');}catch(DomainException $e){}check($w===$before,'manager cannot advance shared clock');
check(!kf_tick($w,1119)&&kf_clock($w)===0,'no early game day');
$slots=kf_calendar_friendly_slots($w,$a,$b);check(count($slots)===8&&$slots[0]['at']===1120,'free dates and timestamps');
kf_friendly_request($w,$a,['club'=>$b,'day'=>1]);$id=array_key_first($w['friendlies']);check($w['friendlies'][$id]['status']==='pending','human invitation requires approval');kf_friendly_reply($w,$b,['id'=>$id,'accept'=>true]);check($w['friendlies'][$id]['status']==='scheduled','friendly accepted');check(count(kf_calendar_friendly_slots($w,$a,$ai))===7,'no overlapping dates');
kf_tick($w,1120);check(kf_clock($w)===1&&$w['round']===0&&$w['friendlies'][$id]['status']==='playing','friendly starts automatically');
kf_tick($w,1239);check(!isset($w['event']['matches'][0]['live']),'friendly waits two minutes');kf_tick($w,1240);check(isset($w['event']['matches'][0]['live']),'friendly auto kickoff');kf_tick($w,1310);check($w['friendlies'][$id]['status']==='finished'&&$w['round']===0&&count($w['results'])===0,'friendly live result does not affect league');
$w=kf_init('short-calendar-ai');kf_store_init($w);kf_enable_shared_career($w);kf_claim($w,'99001',$a);kf_calendar_control($w,['mode'=>'start'],1000);kf_friendly_request($w,$a,['club'=>$ai,'day'=>1]);$id2=array_key_last($w['friendlies']);check($w['friendlies'][$id2]['status']==='scheduled','AI immediately accepts');
kf_tick($w,1310);check($w['friendlies'][$id2]['status']==='finished','AI friendly automatic settlement');
$w=kf_init('short-calendar-fixtures');kf_store_init($w);kf_enable_shared_career($w);kf_claim($w,'99001',$a);kf_calendar_control($w,['mode'=>'start'],1000);kf_tick($w,1240);check($w['freeTeamTraining'][$a]['youth']['day']===2,'free youth training day before youth fixture');
$cash=kf_balance($w,$a);kf_training($w,$a,['scope'=>'team','skill'=>'session','payment'=>'free','youth'=>true]);check(kf_balance($w,$a)===$cash&&$w['freeTeamTraining'][$a]['youth']['used'],'free youth training consumes no KC');
$before=$w;try{kf_training($w,$a,['scope'=>'team','skill'=>'session','payment'=>'free','youth'=>true]);throw new RuntimeException('double free training');}catch(DomainException $e){}check($w===$before,'free training once');
kf_tick($w,1360);check(kf_clock($w)===3&&!$w['youthEvent']['complete']&&$w['round']===0&&$w['freeTeamTraining'][$a]['main']['day']===3,'manual U19 opens a day earlier and senior gains a session');
$youthMatch=array_values(array_filter($w['youthEvent']['matches'],fn($m)=>in_array($a,[$m['home'],$m['away']],true)))[0];
$youthId=$w['youthEvent']['id'];
$manual=$w;kf_ready($manual,'99001',$youthId,'balanced',1360,'normal');
$youthLineup=array_values(array_filter($manual['youthEvent']['matches'],fn($m)=>$m['home']===$youthMatch['home']))[0]['live']['lineups'][$a];
check(count($youthLineup)===11&&!array_diff($youthLineup,array_column(kf_youth_roster($w,$a),'id'))&&$manual['event']===null,'U19 starts an interactive match with its own players');
check(kf_club_live($manual,$a,true)&&!kf_club_live($manual,$a,false),'Only the U19 squad is locked');
kf_tick($manual,1430);
$ownerTeam=$w;$ownerTeam['clubs'][$a]['coaches']['youth']=['tier'=>'gold','enabled'=>true];
try{kf_ready($ownerTeam,'99001',$youthId,'balanced',1360,'quick');throw new RuntimeException('Managed U19 was started by its owner');}catch(DomainException $e){}
kf_ready($w,'99001',$youthId,'balanced',1360,'quick');
check(count($w['youthRounds'][0])===40&&$w['youthRounds'][0]===$manual['youthRounds'][0],'Quick and interactive U19 use the same result and cards without substitutions');
check($w['event']===null&&kf_youth_tables($w)[5][0]['p']===1,'U19 scoring does not advance the senior season');
$cash=kf_balance($w,$a);$stock=kf_training_inventory($w,$a);kf_training($w,$a,['scope'=>'team','skill'=>'session','payment'=>'free','youth'=>false]);check(kf_balance($w,$a)===$cash&&kf_training_inventory($w,$a)===$stock&&$w['freeTeamTraining'][$a]['main']['used'],'senior free session consumes neither KC nor purchased course');$before=$w;try{kf_training($w,$a,['scope'=>'team','skill'=>'session','payment'=>'free','youth'=>false]);throw new RuntimeException('double senior free training');}catch(DomainException $e){}check($w===$before,'senior free training once');
kf_tick($w,1480);check(kf_clock($w)===4&&$w['round']===0&&$w['event']['scheduled']&&!$w['event']['complete'],'senior fixture starts without manager request');$matchIndex=null;foreach($w['event']['matches'] as $i=>$m)if(in_array($a,[$m['home'],$m['away']],true))$matchIndex=$i;check($matchIndex!==null&&$w['event']['matches'][$matchIndex]['readyDeadline']===1600&&!isset($w['event']['matches'][$matchIndex]['live']),'scheduled readiness two minutes');
$played=$w;$quick=$w;$eventId=$w['event']['id'];
foreach(kf_roster($w,$a) as $p){$played['fatigue'][$p['id']]=70;$quick['fatigue'][$p['id']]=70;}
kf_ready($quick,'99001',$eventId,'attack',1599,'quick');
kf_ready($played,'99001',$eventId,'attack',1599,'normal');
kf_tick($played,1600);
check(kf_clock($played)===5&&$played['fatigue'][kf_roster($w,$a)[0]['id']]<70,'Calendar advances and players recover outside the live simulation');
kf_tick($played,1669);
$instant=$quick['event']['matches'][$matchIndex];$normal=$played['event']['matches'][$matchIndex];
unset($normal['report']['players']);
check([$instant['hg'],$instant['ag'],$instant['report']]===[$normal['hg'],$normal['ag'],$normal['report']],'The same lineups, tactics, and kickoff conditions give the same match report in both modes');
kf_tick($w,1599);check(!isset($w['event']['matches'][$matchIndex]['live']),'no early automatic kickoff');kf_tick($w,1600);check(kf_clock($w)===5&&isset($w['event']['matches'][$matchIndex]['live']),'day advances at the boundary during automatic live kickoff');kf_tick($w,1670);check($w['round']===1&&$w['calendar']['plan']['day']===8,'senior result and next draw once');check(!kf_tick($w,1670)&&$w['round']===1,'repeated tick idempotent');
kf_calendar_control($w,['mode'=>'pause'],1680);check(kf_clock($w)===5&&$w['calendar']['status']==='paused','admin pause');kf_tick($w,5000);check(kf_clock($w)===5,'pause freezes days');kf_calendar_control($w,['mode'=>'start'],5000);check($w['calendar']['startAt']===1000&&$w['calendar']['nextAt']===5040,'resume retains epoch and remaining seconds');kf_tick($w,5040);check(kf_clock($w)===6,'time resumes');
echo "PASS autonomous clock, scheduled friendlies, no manual advance, youth day, free training, official result and pause/resume\n";

$w=kf_init('manager-market-fatigue');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';$b='kf-5-02';kf_claim($w,'9971',$a);kf_claim($w,'9972',$b);$w['wallets'][$a]=100000;$w['wallets'][$b]=100000;
$ps=kf_roster($w,$a);$pid=$ps[3]['id'];$w['fatigue'][$pid]=50;foreach([[[],42],[['masseur'],40],[['masseur','therapist'],40],[['masseur','therapist','surgeon'],40]] as [$staff,$expected]){$copy=$w;$copy['medicalStaff'][$a]=$staff;kf_fatigue_recover($copy);check(kf_fatigue($copy,$pid)===$expected,'requested fatigue recovery rates');}
$line=kf_live_line($w,$a);$plain=kf_team_attributes($w,$a)['overall'];$copy=$w;foreach($line as $id)$copy['fatigue'][$id]=100;check(kf_team_attributes($copy,$a)['overall']<$plain,'fatigue lowers match performance');
kf_outgoing_list($w,$a,['player'=>$pid,'mode'=>'sale','term'=>10]);$listing=kf_human_listing_public($w,$b)[0];$key=$listing['id'];$before=$w;try{kf_human_listing_buy($w,$b,['id'=>$key,'price'=>$listing['price']-1]);throw new RuntimeException('wrong price accepted');}catch(DomainException $e){}check($w===$before,'server fixed price enforced');
$cashA=kf_balance($w,$a);$cashB=kf_balance($w,$b);kf_human_listing_buy($w,$b,['id'=>$key,'price'=>$listing['price']]);check(kf_balance($w,$a)===$cashA+$listing['price']&&kf_balance($w,$b)===$cashB-$listing['price']&&in_array($pid,array_column(kf_roster($w,$b),'id'),true)&&kf_fatigue($w,$pid)===50,'direct manager purchase preserves fatigue and balances');check(!kf_human_listing_public($w,$b),'sold listing removed');check(!kf_market_public($w,'9971')['outgoing']&&$w['outgoingListings'][$key]['status']==='completed','sale removed from working list but history retained');
$p=kf_roster($w,$a)[3];kf_outgoing_list($w,$a,['player'=>$p['id'],'mode'=>'loan','term'=>5]);$l=kf_human_listing_public($w,$b)[0];kf_human_listing_buy($w,$b,['id'=>$l['id'],'price'=>$l['price']]);check(isset($w['playerLoans'][$p['id']]),'direct manager rental');$loan=kf_loans_public($w,$a)[0];check($loan['term']===5&&$loan['remainingDays']===5&&$loan['playerData']['id']===$p['id']&&!kf_market_public($w,'9971')['outgoing'],'one active loan with rating, term and remaining time');$legacy=$w;unset($legacy['playerLoans'][$p['id']]['term'],$legacy['playerLoans'][$p['id']]['startDay']);$oldLoan=kf_loans_public($legacy,$a)[0];check($oldLoan['term']===5&&$oldLoan['startDay']===kf_clock($w),'legacy loan duration recovered');echo "PASS active transfer list and loan duration\n";
kf_extra_create($w,['name'=>'Турнир по приглашению','format'=>'cup','limit'=>4,'prizes'=>[100,50,0],'entryFee'=>25]);$t=array_key_first($w['extraTournaments']);$cash=kf_balance($w,$a);kf_extra_invite($w,$t,[$a,$b,'kf-5-03','kf-5-04']);check(count($w['extraTournaments'][$t]['participants'])===2&&kf_balance($w,$a)===$cash,'AI accepts, human consent required');kf_extra_decline($w,'9972',$t);kf_extra_join($w,'9971',$t);check(kf_balance($w,$a)===$cash-25&&count($w['extraTournaments'][$t]['participants'])===3,'voluntary entry and fee');kf_extra_invite($w,$t,['kf-5-05']);kf_extra_admin($w,['id'=>$t,'mode'=>'start','clubs'=>[]]);check($w['extraTournaments'][$t]['status']==='active'&&!in_array($b,$w['extraTournaments'][$t]['participants'],true),'declining manager excluded');
$w=kf_init('cup-forecast');kf_store_init($w);kf_enable_shared_career($w);kf_calendar_control($w,['mode'=>'start'],1000);$cal=kf_cup_calendar($w);check(count(array_filter($cal,fn($e)=>$e['type']==='cup'))===9&&count(array_filter($cal,fn($e)=>$e['type']==='super'))===2&&count(array_filter($cal,fn($e)=>$e['type']==='playoff'))===2,'full cup and supercup calendar before fixtures');check($cal[0]['day']===12&&$cal[0]['at']===2440,'first group match uses shared calendar');
echo "PASS invited tournaments, fatigue effects, manager sales and rentals and advance cup schedule\n";

$bw=kf_init('board-test');kf_store_init($bw);kf_enable_shared_career($bw);$bu='901';kf_manager_ensure($bw,$bu);kf_refresh_jobs($bw,$bu);$bw['calendar']['day']=kf_clock($bw)+1;kf_refresh_jobs($bw,$bu);$bc=kf_job_offers($bw,$bu)[0]['club'];kf_career_claim($bw,$bu,$bc);$bw['wallets'][$bc]=2000;$before=kf_balance($bw,$bc);$bid=kf_board_request($bw,$bc,$bu,['to'=>'manager','kind'=>'training','reason'=>'Подготовка']);check(kf_balance($bw,$bc)===$before,'request does not spend');check(kf_board_public($bw,$bu)['role']==='coach','leadership role');try{kf_board_reply($bw,$bc,$bu,['id'=>$bid,'accept'=>true]);throw new RuntimeException('self approval');}catch(DomainException $e){}kf_board_finish($bw,$bc,$bid,true);check($bw['boardRequests'][$bc][$bid]['decisionRole']==='president','manager escalation');kf_board_finish($bw,$bc,$bid,true);check($bw['boardRequests'][$bc][$bid]['status']==='approved'&&kf_training_inventory($bw,$bc)['team-session']===1,'approved team training');check(kf_balance($bw,$bc)===$before-kf_training_catalog($bw)['team-session']['price'],'one course paid');try{kf_board_finish($bw,$bc,$bid,true);throw new RuntimeException('repeat approval');}catch(DomainException $e){}echo "PASS club leadership request, authorization, escalation and one paid training\n";

$day=kf_clock($bw);
$before=kf_balance($bw,$bc);
$price=$bw['shop']['kit-classic']['price'];
$selection=['to'=>'manager','kind'=>'shop','action'=>'purchase','selection'=>['product'=>'kit-classic','expectedPrice'=>$price]];
$bid=kf_board_request($bw,$bc,$bu,$selection);
$due=$bw['boardRequests'][$bc][$bid]['due'];
check($due>=$day+1&&$due<=$day+2,'purchase review window');
try{kf_board_request($bw,$bc,$bu,$selection);throw new RuntimeException('duplicate purchase request');}catch(DomainException $e){}
kf_board_tick($bw);
check(kf_balance($bw,$bc)===$before,'pending store purchase has no charge');
$bw['calendar']['day']=$due;
kf_board_tick($bw);
kf_board_tick($bw);
check($bw['boardRequests'][$bc][$bid]['status']==='approved'&&kf_balance($bw,$bc)===$before-$price,'store purchase is charged once when approved');

$pw=kf_init('board-purchase-employment');kf_store_init($pw);kf_enable_shared_career($pw);
$club='kf-5-01';$president='911';$manager='912';$coach='913';
kf_claim($pw,$president,$club);$pw['wallets'][$club]=10000;
kf_become_president($pw,$club,['price'=>kf_president_price($pw)]);
foreach(['manager'=>$manager,'coach'=>$coach] as $role=>$uid){
 kf_employment_invite($pw,$club,$president,$uid,'test-'.$role,['role'=>$role,'salaryKC'=>20,'seasons'=>2,'target'=>8]);
 kf_employment_reply($pw,$uid,['id'=>array_key_last($pw['employmentOffers']),'accept'=>true]);
}
$rent=current(array_filter(kf_market_catalog($pw,$club,'rent',5),fn($x)=>$x['available']&&$x['price']<=kf_balance($pw,$club)));
check((bool)$rent,'available loan fixture');
$before=kf_balance($pw,$club);
$bid=kf_board_request($pw,$club,$coach,['to'=>'manager','kind'=>'market','action'=>'player-rent','selection'=>['seller'=>$rent['club'],'player'=>$rent['player']['id'],'price'=>$rent['price'],'term'=>5]]);
try{kf_board_reply($pw,$club,$president,['id'=>$bid,'accept'=>true]);throw new RuntimeException('bypassed assigned manager');}catch(DomainException $e){}
kf_board_reply($pw,$club,$manager,['id'=>$bid,'accept'=>true]);
check($pw['boardRequests'][$club][$bid]['decisionRole']==='president'&&kf_balance($pw,$club)===$before,'manager forwards a loan without spending');
kf_board_reply($pw,$club,$president,['id'=>$bid,'accept'=>true]);
check(kf_loaned($pw,$rent['player']['id'])&&kf_balance($pw,$club)===$before-$rent['price'],'president finalizes market loan');
$price=$pw['shop']['kit-classic']['price'];
$bid=kf_board_request($pw,$club,$manager,['to'=>'president','kind'=>'shop','action'=>'purchase','selection'=>['product'=>'kit-classic','expectedPrice'=>$price]]);
$before=kf_balance($pw,$club);$pw['shop']['kit-classic']['price']++;
kf_board_reply($pw,$club,$president,['id'=>$bid,'accept'=>true]);
check($pw['boardRequests'][$club][$bid]['status']==='failed'&&kf_balance($pw,$club)===$before,'stale quote rejected without charge');
$pw['wallets'][$club]=0;
$coachView=kf_store_public($pw,$coach);check($coachView['wallet']===null&&$coachView['finance']===null&&$coachView['employment']['job']['salaryKC']===20,'coach gets salary but no club budget');
check(kf_store_public($pw,$manager)['wallet']===0&&kf_store_public($pw,$president)['wallet']===0,'manager and president get real budget');
$quote=['product'=>'kit-classic','expectedPrice'=>$pw['shop']['kit-classic']['price']];
try{kf_employee_guard($pw,$club,$coach,'purchase',$quote);throw new RuntimeException('coach direct purchase');}catch(DomainException $e){}
$bid=kf_board_request($pw,$club,$coach,['to'=>'president','kind'=>'shop','action'=>'purchase','selection'=>$quote]);
check(kf_balance($pw,$club)===0&&$pw['boardRequests'][$club][$bid]['status']==='pending'&&str_contains($pw['boardRequests'][$club][$bid]['detail'],$quote['expectedPrice'].' KC'),'coach can request beyond budget without spending or false price');
try{kf_board_reply($pw,$club,$coach,['id'=>$bid,'accept'=>true]);throw new RuntimeException('coach self approval');}catch(DomainException $e){}
kf_board_reply($pw,$club,$president,['id'=>$bid,'accept'=>true]);check(kf_balance($pw,$club)===0&&$pw['boardRequests'][$club][$bid]['status']==='failed','actual funds still checked on approval');
$pw['calendar']['day']=kf_clock($pw)+3;
$bid=kf_board_request($pw,$club,$coach,['to'=>'president','kind'=>'shop','action'=>'purchase','selection'=>$quote]);
$pw['wallets'][$club]=$quote['expectedPrice'];
kf_board_reply($pw,$club,$president,['id'=>$bid,'accept'=>true]);check(kf_balance($pw,$club)===0&&$pw['boardRequests'][$club][$bid]['status']==='approved','approval uses actual available funds');
echo "PASS timed store purchase, market loan, president approval, changed price and private coach budget\n";

$rw=kf_init('scheduled-ready-test');kf_store_init($rw);kf_enable_shared_career($rw);$pair=kf_next($rw)['pairs'][0];[$ra,$rb]=$pair;kf_claim($rw,'981',$ra);kf_claim($rw,'982',$rb);kf_start($rw,kf_next($rw),1000);$rw['event']['scheduled']=true;$rw['event']['deadline']=1120;kf_scheduled_ready($rw,1000);$eid=$rw['event']['id'];check($rw['event']['matches'][0]['readyDeadline']===1120,'fixed two-minute deadline');check(!isset($rw['event']['matches'][0]['live']),'no kickoff before readiness');kf_ready($rw,'981',$eid,'attack',1005,'normal');check(!isset($rw['event']['matches'][0]['live']),'wait second human');kf_ready($rw,'982',$eid,'balanced',1006,'normal');check($rw['event']['matches'][0]['live']['start']===1006,'both ready start immediately');$slots=kf_lineup_slots($rw,$ra);check(count(array_filter($slots['players']))===11,'eleven available starters');$sum=0;foreach($slots['players'] as $i=>$p)$sum+=kf_position_rating($p,$slots['roles'][$i]);check(kf_lineup_rating($rw,$ra)===(int)round($sum/11),'starting XI rating equals slot ratings');$over=kf_club_overview($rw,$ra);check($over['rating']===kf_lineup_rating($rw,$ra),'club overview rating consistent');$before=kf_team_attributes($rw,$ra)['overall'];foreach($slots['players'] as $p)$rw['fatigue'][$p['id']]=100;check(kf_team_attributes($rw,$ra)['overall']<$before,'fatigue reduces actual strength');echo "PASS two-person scheduled kickoff and consistent lineup rating\n";

// A controlled finish proves that a human club can move up both directly and via a played tie.
$pw=kf_init('mixed-promotion');kf_store_init($pw);kf_enable_shared_career($pw);
foreach(['80801'=>'kf-5-01','80802'=>'kf-5-03','80803'=>'kf-4-14'] as $user=>$club){kf_claim($pw,(string)$user,$club);$pw['clubs'][$club]['president']=true;}
$pw['round']=30;$pw['cup']=[['champion'=>'kf-1-01']];$pw['super']=[['label'=>'Финал','champion'=>'kf-1-02','matches'=>[]]];
for($leg=0;$leg<2;$leg++){
 $draw=kf_next($pw);check($draw['type']==='playoff'&&count($draw['pairs'])===8,'all eight playoff ties on calendar');
 kf_start($pw,$draw,1000+$leg*480);$match=&$pw['event']['matches'][6];
 check(count($match['humans'])===2&&$match['hg']===null,'two human clubs can play both legs');
 $match['hg']=$leg?1:3;$match['ag']=0;$match['winner']=$match['home'];unset($match);
 kf_finish($pw);check($pw['event']['complete']&&$pw['round']===30,'playoff result does not change league points');
}
check(kf_next($pw)===null,'calendar has no stray final or extra playoff');
kf_new_season($pw);
check($pw['clubs']['kf-5-01']['level']===4&&$pw['clubs']['kf-5-02']['level']===4,'human and AI first two promote');
check($pw['clubs']['kf-5-03']['level']===4&&$pw['clubs']['kf-4-14']['level']===5&&kf_mine($pw,'80802')==='kf-5-03','aggregate winner promoted with same owner despite losing second leg');
check($pw['managers']['80802']['contract']['season']===2&&$pw['managers']['80802']['contract']['streak']===0,'new contract and streak reset');
echo "PASS human and AI direct promotion and playable home-away aggregate promotion\n";
$attrs=kf_coach_attributes();check(count($attrs)===6&&array_sum($attrs)===100&&max($attrs)-min($attrs)<=1,'balanced default coach attributes');$attrs=array_fill_keys(array_keys($attrs),0);$attrs['tactics']=100;check(kf_coach_attributes($attrs)===$attrs,'valid custom coach attributes');foreach([array_fill_keys(array_keys($attrs),100),array_replace($attrs,['tactics'=>101]),array_replace($attrs,['tactics'=>'100']),['tactics'=>50],array_replace($attrs,['preparation'=>-1])] as $bad){try{kf_coach_attributes($bad);throw new RuntimeException('invalid coach attributes accepted');}catch(DomainException $e){}}check(array_sum(kf_coach_initial(array_fill_keys(array_keys($attrs),50)))===100,'legacy distribution converted');
$p=['xp'=>0];kf_xp_init($p,$attrs);check(kf_xp_total($p)===100&&kf_xp_spent($p)===100&&kf_xp_available($p)===0&&kf_manager_level($p)===1,'starting XP allocated');kf_specialty_award($p,'coach',20,true);check(kf_xp_total($p)===120&&kf_xp_available($p)===20,'reward becomes spendable');kf_xp_spend($p,['role'=>'coach','skill'=>'preparation','amount'=>10,'expected'=>0]);check(kf_xp_total($p)===120&&kf_xp_available($p)===10&&$p['skillAttributes']['coach']['preparation']===10,'spending preserves total');$before=$p;foreach([['role'=>'coach','skill'=>'preparation','amount'=>11,'expected'=>10],['role'=>'coach','skill'=>'preparation','amount'=>10,'expected'=>0],['role'=>'coach','skill'=>'tactics','amount'=>1,'expected'=>100]] as $bad){try{kf_xp_spend($p,$bad);throw new RuntimeException('invalid spend accepted');}catch(DomainException $e){}}check($p===$before,'invalid spends do not mutate');kf_xp_spend($p,['role'=>'manager','skill'=>'budget','amount'=>10,'expected'=>0]);check(kf_xp_available($p)===0&&$p['skillAttributes']['manager']['budget']===10,'shared XP across specialties');kf_specialty_award($p,'manager',80);check(kf_manager_level($p)===2&&kf_xp_total($p)===200&&kf_xp_available($p)===80,'level two at 200 lifetime XP');echo "PASS career XP allocation, migration, shared spending, replay protection and level thresholds\n";

$noticeWorld=['managers'=>['11'=>['mail'=>[['id'=>'injury-a','read'=>false],['id'=>'scout-a','read'=>false],['id'=>'injury-b','read'=>false]]],'22'=>['mail'=>[['id'=>'injury-a','read'=>false]]]]];kf_manager_mail_update($noticeWorld,'11','manager-read',['ids'=>['injury-a','injury-b']]);check($noticeWorld['managers']['11']['mail'][0]['read']&&$noticeWorld['managers']['11']['mail'][2]['read']&&!$noticeWorld['managers']['11']['mail'][1]['read']&&!$noticeWorld['managers']['22']['mail'][0]['read'],'batch acknowledges only selected personal messages');$before=$noticeWorld;try{kf_manager_mail_update($noticeWorld,'11','manager-read',['ids'=>['all']]);throw new RuntimeException('wildcard accepted in batch');}catch(DomainException $e){}check($before===$noticeWorld,'invalid batch is atomic');kf_manager_mail_update($noticeWorld,'11','manager-mail-remove',['ids'=>['injury-a']]);check(!empty($noticeWorld['managers']['11']['mail'][0]['deleted'])&&empty($noticeWorld['managers']['11']['mail'][1]['deleted'])&&empty($noticeWorld['managers']['22']['mail'][0]['deleted']),'batch removal affects only selected personal messages');$before=$noticeWorld;try{kf_manager_mail_update($noticeWorld,'11','manager-mail-remove',['ids'=>['unread']]);throw new RuntimeException('wildcard accepted in delete batch');}catch(DomainException $e){}check($before===$noticeWorld,'invalid removal batch is atomic');echo "PASS section notification batch read and account isolation\n";


$leagueWorld=kf_init('custom-league-promotion-test');kf_store_init($leagueWorld);kf_enable_shared_career($leagueWorld);
kf_extra_create($leagueWorld,['name'=>'Высшая лига тест','format'=>'league','limit'=>4,'teamMode'=>'generate','teamLevel'=>2,'nameMode'=>'caucasus','entryFee'=>0,'participation'=>10,'winReward'=>20,'prizes'=>[1000,500,250]]);
$upperId=array_key_first($leagueWorld['extraTournaments']);
kf_extra_create($leagueWorld,['name'=>'Первая лига тест','format'=>'league','limit'=>4,'teamMode'=>'generate','teamLevel'=>5,'nameMode'=>'russia','entryFee'=>0,'participation'=>10,'winReward'=>20,'prizes'=>[800,400,200],'promoteTo'=>$upperId,'promoteCount'=>1,'playoffCount'=>1]);
$lowerId=array_key_last($leagueWorld['extraTournaments']);
check(count($leagueWorld['clubs'])===88,'custom leagues generate additional club records');
check(count(kf_rows($leagueWorld,2))===16&&count(kf_rows($leagueWorld,5))===16,'generated league clubs do not alter the five official divisions');
check(count(kf_kh_groups($leagueWorld))===16&&count(array_merge(...kf_kh_groups($leagueWorld)))===80,'official cup groups exclude custom league-only clubs');
foreach($leagueWorld['extraTournaments'] as $league)check(count($league['participants'])===4,'generated league roster is filled');
$generatedClub=$leagueWorld['extraTournaments'][$lowerId]['participants'][0];check(count(kf_roster($leagueWorld,$generatedClub))===23,'generated league team receives a full squad');
kf_extra_admin($leagueWorld,['id'=>$lowerId,'mode'=>'start','clubs'=>[]]);
for($round=0;$round<6;$round++){
 $draw=kf_extra_next($leagueWorld);check($draw['type']==='league'&&$draw['extra']===$lowerId,'double round-robin league schedule');
 $event=['id'=>'extra-league-round-'.$round,'type'=>'league','extra'=>$lowerId,'label'=>$draw['label'],'byes'=>[],'matches'=>[],'complete'=>true];
 foreach($draw['pairs'] as $pair)$event['matches'][]=['home'=>$pair[0],'away'=>$pair[1],'hg'=>2,'ag'=>0,'winner'=>$pair[0]];
 kf_extra_finish($leagueWorld,$event);
}
$lowerRanking=array_column(kf_extra_rows($leagueWorld['extraTournaments'][$lowerId]),'id');
$upperRanking=array_column(kf_extra_current_rows($leagueWorld['extraTournaments'][$upperId]),'id');
$firstPlayoff=kf_extra_next($leagueWorld);check($firstPlayoff['type']==='playoff'&&$firstPlayoff['extraPhase']==='playoff'&&count($firstPlayoff['pairs'])===1,'league creates two-leg promotion playoff');
$firstEvent=['id'=>'extra-league-playoff-first','type'=>'playoff','extra'=>$lowerId,'extraPhase'=>'playoff','label'=>$firstPlayoff['label'],'byes'=>[],'matches'=>[],'complete'=>true];
foreach($firstPlayoff['pairs'] as $pair)$firstEvent['matches'][]=['home'=>$pair[0],'away'=>$pair[1],'hg'=>1,'ag'=>0,'winner'=>$pair[0]];
kf_extra_finish($leagueWorld,$firstEvent);
$secondPlayoff=kf_extra_next($leagueWorld);check($secondPlayoff['type']==='playoff'&&$secondPlayoff['pairs'][0][0]===$firstPlayoff['pairs'][0][1]&&$secondPlayoff['pairs'][0][1]===$firstPlayoff['pairs'][0][0],'playoff second leg reverses home and away');
$secondEvent=['id'=>'extra-league-playoff-second','type'=>'playoff','extra'=>$lowerId,'extraPhase'=>'playoff','label'=>$secondPlayoff['label'],'byes'=>[],'matches'=>[],'complete'=>true];
foreach($secondPlayoff['pairs'] as $pair)$secondEvent['matches'][]=['home'=>$pair[0],'away'=>$pair[1],'hg'=>0,'ag'=>1,'winner'=>$pair[1]];
kf_extra_finish($leagueWorld,$secondEvent);
check($leagueWorld['extraTournaments'][$lowerId]['status']==='finished','custom league season finishes after playoffs');
check($leagueWorld['extraTournaments'][$lowerId]['champion']===$lowerRanking[0],'league champion is taken from the final standings');
check(in_array($lowerRanking[0],$leagueWorld['extraTournaments'][$upperId]['participants'],true),'league winner moves directly to the target league');
check(in_array($upperRanking[count($upperRanking)-1],$leagueWorld['extraTournaments'][$lowerId]['participants'],true),'bottom target club moves down after direct promotion');
check(in_array($lowerRanking[1],$leagueWorld['extraTournaments'][$upperId]['participants'],true),'playoff winner moves to the upper league');
check(in_array($upperRanking[count($upperRanking)-2],$leagueWorld['extraTournaments'][$lowerId]['participants'],true),'playoff loser from the upper league moves down');
check(count($leagueWorld['extraTournaments'][$lowerId]['lastMoves'])===4,'promotion and playoff movements are audited in league history');
$leaguePublic=kf_extra_public($leagueWorld);check(count($leaguePublic[1]['playoffStages'])===2&&count($leaguePublic[1]['table'])===4,'game API exposes custom league table and playoff legs');
kf_extra_admin($leagueWorld,['id'=>$lowerId,'mode'=>'restart']);check($leagueWorld['extraTournaments'][$lowerId]['status']==='open'&&$leagueWorld['extraTournaments'][$lowerId]['stages']===[],'finished custom league can be restarted with its new roster');
echo "PASS custom generated leagues, double round-robin, two-leg promotion playoffs, transfers and restart\\n";

$renameWorld=$leagueWorld;
kf_extra_admin($renameWorld,['id'=>$lowerId,'mode'=>'start','clubs'=>[]]);
kf_calendar_control($renameWorld,['mode'=>'start'],time());
$renameClub=$renameWorld['extraTournaments'][$lowerId]['participants'][0];
kf_claim($renameWorld,'7100',$renameClub,'coach');
$oldLeague=$renameWorld['extraTournaments'][$lowerId];
$oldPlan=$renameWorld['calendar']['plan'];
kf_admin_change($renameWorld,['op'=>'extra-manage','id'=>$lowerId,'mode'=>'rename','name'=>'Приморье · Лига']);
kf_admin_change($renameWorld,['op'=>'division','level'=>5,'name'=>'Стартовый дивизион']);
$newLeague=$renameWorld['extraTournaments'][$lowerId];
check($newLeague['name']==='Приморье · Лига'&&array_diff_key($newLeague,['name'=>true])===array_diff_key($oldLeague,['name'=>true]),'active rename preserves participants, standings and prizes');
check($renameWorld['calendar']['plan']===$oldPlan&&kf_calendar_public($renameWorld)['label']==='Приморье · Лига · Тур 1','planned fixtures read the new league name without regenerating the calendar');
$public=kf_public($renameWorld,'7100');
check($public['store']['divisionNames'][5]==='Стартовый дивизион'&&$public['dashboard']['next']['label']==='Приморье · Лига · Тур 1','game reads both renamed leagues');
check(count($public['clubs'])===88&&count($public['tables'][5])===16,'additional clubs remain visible without entering the official division');
$finished=$renameWorld;
$finished['extraTournaments'][$lowerId]['stages']=[$event];
$saved=$finished['extraTournaments'][$lowerId]['stages'];
check(kf_extra_public($finished)[1]['stages'][0]['label']==='Приморье · Лига · Тур 6'&&$finished['extraTournaments'][$lowerId]['stages']===$saved,'historic results display the current name without rewriting results');
echo "PASS official and custom league renaming, current and stored fixtures, unchanged league data\n";

$careerLeagueWorld=kf_init('coach-start-custom-league-test');kf_store_init($careerLeagueWorld);kf_enable_shared_career($careerLeagueWorld);
kf_extra_create($careerLeagueWorld,['name'=>'Лига для старта тренеров','format'=>'league','limit'=>4,'teamMode'=>'generate','teamLevel'=>5,'nameMode'=>'auto','entryFee'=>0,'participation'=>0,'winReward'=>0,'prizes'=>[0,0,0]]);
$startLeagueId=array_key_first($careerLeagueWorld['extraTournaments']);
kf_admin_change($careerLeagueWorld,['op'=>'coach-start','divisions'=>[],'leagues'=>[$startLeagueId]]);
check(kf_career_start_divisions($careerLeagueWorld)===[]&&kf_career_start_leagues($careerLeagueWorld)===[$startLeagueId],'admin can restrict new coaches to a custom league only');
$coachUid='97001';kf_manager_ensure($careerLeagueWorld,$coachUid);check(kf_refresh_jobs($careerLeagueWorld,$coachUid),'initial coach job search scheduled');
$careerLeagueWorld['calendar']['day']=kf_clock($careerLeagueWorld)+1;check(kf_refresh_jobs($careerLeagueWorld,$coachUid),'initial coach receives a league vacancy');
$coachOffer=kf_job_offers($careerLeagueWorld,$coachUid)[0];$coachClub=$coachOffer['club'];
check(!empty($careerLeagueWorld['clubs'][$coachClub]['customLeagueOnly'])&&$careerLeagueWorld['clubs'][$coachClub]['customLeagueId']===$startLeagueId,'new coach receives a club from the admin-selected league');
kf_job_reply($careerLeagueWorld,$coachUid,$coachClub,true);
check(kf_mine($careerLeagueWorld,$coachUid)===$coachClub&&$careerLeagueWorld['clubs'][$coachClub]['customLeagueOnly'],'coach can accept a generated custom league club');
echo "PASS admin-selected leagues for a new coach's first club\\n";

$sc=kf_init('country-scout-approval');kf_store_init($sc);kf_enable_shared_career($sc);
$scClub='kf-5-01';$scPresident='7301';$scManager='7302';$scCoach='7303';
kf_claim($sc,$scPresident,$scClub,'president');$sc['clubs'][$scClub]['president']=true;
foreach(['coach'=>$scCoach,'manager'=>$scManager] as $role=>$uid){
 kf_employment_invite($sc,$scClub,$scPresident,$uid,'scout-test-'.$role,['role'=>$role,'salaryKC'=>20,'seasons'=>2,'target'=>8]);
 $invite=array_key_last($sc['employmentOffers']);kf_employment_reply($sc,$uid,['id'=>$invite,'accept'=>true]);
}
$sc['wallets'][$scClub]=10000;
$testAc=$sc;$offerAc=['staff'=>'green','price'=>550,'club'=>$scClub,'op'=>'hire'];
try{kf_academy_action($testAc,$scClub,$scCoach,$offerAc);throw new RuntimeException('Direct academy hire by coach');}catch(DomainException $ignored){}
$reqAc=kf_board_request($testAc,$scClub,$scCoach,['to'=>'manager','kind'=>'shop','action'=>'academy-hire','selection'=>$offerAc]);
check(kf_balance($testAc,$scClub)===10000&&empty($testAc['academies'][$scClub]['staff']['green']),'No payment before approval');
kf_board_reply($testAc,$scClub,$scManager,['id'=>$reqAc,'accept'=>true]);
check(kf_balance($testAc,$scClub)===9450&&!empty($testAc['academies'][$scClub]['staff']['green']),'Manager approves academy coach once');
$beforeAc=$testAc;
try{kf_academy_action($testAc,$scClub,$scManager,array_replace($offerAc,['staff'=>'red','price'=>250]));throw new RuntimeException('Legacy academy coach offered');}catch(DomainException $ignored){}
check($testAc===$beforeAc,'Legacy academy tier not offered');
kf_academy_action($testAc,$scClub,$scManager,array_replace($offerAc,['staff'=>'scout','price'=>350]));
check(kf_balance($testAc,$scClub)===9100&&kf_academy_public($testAc,$scClub,$scManager)['hireOffers']===['green','scout'],'One trainer and one academy scout');
echo "PASS academy store authorization and payment\n";
foreach(kf_scout_tiers($sc) as $tier=>$item)kf_scout_hire($sc,$scClub,['tier'=>$tier,'price'=>$item['hire']]);
$dispatch=function(string $tier,string $country)use($sc): array {
 return ['tier'=>$tier,'country'=>$country,'role'=>'НАП','price'=>kf_scout_fare(kf_scout_tiers($sc)[$tier],kf_scout_region($country),$country)];
};
$budget=kf_balance($sc,$scClub);$selection=$dispatch('basic','BR');
try{kf_employee_guard($sc,$scClub,$scCoach,'scout-send',$selection);throw new RuntimeException('Coach can dispatch scouts directly');}catch(DomainException $ignored){}
$request=kf_board_request($sc,$scClub,$scCoach,['to'=>'manager','kind'=>'scout-shop','action'=>'scout-send','selection'=>$selection]);
check(kf_balance($sc,$scClub)===$budget&&!kf_scout_public($sc,$scCoach)['missions'],'Pending dispatch must not charge or start a mission');
check(kf_board_public($sc,$scManager)['requests'][0]['canReply']&&!kf_board_public($sc,$scPresident)['requests'],'Only the selected manager sees an actionable request');
kf_board_reply($sc,$scClub,$scManager,['id'=>$request,'accept'=>true]);
$missions=kf_scout_public($sc,$scCoach)['missions'];
check($sc['boardRequests'][$scClub][$request]['status']==='approved'&&count($missions)===1&&$missions[0]['country']==='BR'&&kf_balance($sc,$scClub)===$budget-$selection['price'],'Manager approval starts the exact mission once');
$selection=$dispatch('pro','JP');$budget=kf_balance($sc,$scClub);
$request=kf_board_request($sc,$scClub,$scCoach,['to'=>'president','kind'=>'scout-shop','action'=>'scout-send','selection'=>$selection]);
kf_board_reply($sc,$scClub,$scPresident,['id'=>$request,'accept'=>false]);
check(kf_balance($sc,$scClub)===$budget&&count(kf_scout_public($sc,$scPresident)['missions'])===1,'President denial leaves funds and missions unchanged');
foreach(['pro'=>[$scManager,'JP'],'elite'=>[$scPresident,'NO']] as $tier=>[$uid,$country]){
 $selection=$dispatch($tier,$country);kf_employee_guard($sc,$scClub,$uid,'scout-send',$selection);kf_scout_send($sc,$uid,$scClub,$selection,time());
}
check(array_column(kf_scout_public($sc,$scCoach)['missions'],'country')===['BR','JP','NO'],'Manager and president can dispatch and the whole club sees the reports');
echo "PASS country scout request, chosen approver, single charge, decline and direct leadership dispatch\n";

$viewWorld=kf_init('profile-specialty-access');kf_store_init($viewWorld);kf_enable_shared_career($viewWorld);
$viewer='7751';$profileClub='kf-5-01';kf_manager_ensure($viewWorld,$viewer);
kf_specialty_award($viewWorld['managers'][$viewer],'coach',30);
check(kf_profile_specialty($viewWorld,$viewer,null)===null,'Free novice cannot open a specialty even with granted XP');
kf_claim($viewWorld,$viewer,$profileClub,'coach');
check(kf_public($viewWorld,$viewer)['profileSpecialty']==='coach','Assigned coach opens coaching profile');
kf_release_manager($viewWorld,$viewer);
check(kf_profile_specialty($viewWorld,$viewer,null)==='coach','Former coach can open coaching profile without a club');
kf_claim($viewWorld,$viewer,$profileClub,'manager');
check(kf_profile_specialty($viewWorld,$viewer,$profileClub)==='manager','Manager opens only manager profile, even with coaching history');
kf_release_manager($viewWorld,$viewer);
check(kf_profile_specialty($viewWorld,$viewer,null)==='coach','Free former manager retains verified coaching access');
kf_claim($viewWorld,'7752',$profileClub,'manager');kf_release_manager($viewWorld,'7752');
check(kf_profile_specialty($viewWorld,'7752',null)===null,'Free career without coaching leaves both specialty choices locked');
echo "PASS career profile access follows current role and actual coaching history\n";

 
// Career staffing and role progression: legacy booleans, concurrent missions and reversible reserve.
$rw=kf_init('career-expansion');kf_store_init($rw);kf_enable_shared_career($rw);
$club='kf-5-01';$uid='9901';kf_claim($rw,$uid,$club,'manager');$rw['wallets'][$club]=100000;
$tiers=kf_scout_tiers($rw);$rw['scoutStaff'][$club]['basic']=true;
$money=kf_balance($rw,$club);
kf_scout_hire($rw,$club,['tier'=>'basic','price'=>$tiers['basic']['hire'],'quantity'=>1]);
check(kf_scout_count($rw,$club,'basic')===2&&kf_balance($rw,$club)===$money-$tiers['basic']['hire'],'legacy scout count extends without overwriting');
kf_scout_hire($rw,$club,['tier'=>'pro','price'=>$tiers['pro']['hire']]);
foreach([['basic','BR'],['basic','JP'],['pro','NO']] as [$tier,$country]){
 $fee=kf_scout_fare($tiers[$tier],kf_scout_region($country),$country);
 kf_scout_send($rw,$uid,$club,['tier'=>$tier,'country'=>$country,'role'=>'НАП','price'=>$fee],1000);
}
$network=kf_scout_public($rw,$uid);
check(count($network['missions'])===3&&$network['hiredCounts']['basic']===2&&count(array_filter($network['missions'],fn($m)=>$m['tier']==='basic'&&$m['status']==='ready'&&$m['dueDay']===$m['startDay']))===2&&count(array_filter($network['missions'],fn($m)=>$m['tier']==='pro'&&$m['status']==='active'))===1,'paired basic scouts report immediately, lone pro still travelling');
foreach(['basic','pro','elite'] as $tier){
 $pairTest=$rw;$pairTest['scoutStaff'][$club]=[$tier=>1];$pairTest['scoutMissions']=[];
 $trip=['tier'=>$tier,'country'=>'BR','role'=>'','price'=>kf_scout_fare($tiers[$tier],kf_scout_region('BR'),'BR')];
 kf_scout_send($pairTest,$uid,$club,$trip,1000);
 check(kf_scout_public($pairTest,$uid)['missions'][0]['status']==='active','single scout travels');
 kf_scout_hire($pairTest,$club,['tier'=>$tier,'quantity'=>1,'price'=>$tiers[$tier]['hire']]);
 kf_scout_send($pairTest,$uid,$club,$trip,1001);
 check(array_column(kf_scout_public($pairTest,$uid)['missions'],'status')===['ready','ready'],'second scout completes current and new missions');
}
echo "PASS paired scouts at all three tiers and isolated timers\n";
$before=$rw;try{kf_scout_send($rw,$uid,$club,['tier'=>'basic','country'=>'BR','role'=>'','price'=>kf_scout_fare($tiers['basic'],kf_scout_region('BR'),'BR')],1001);throw new RuntimeException('overbooking accepted');}catch(DomainException $e){}
check($before===$rw,'unavailable scouts are not charged');
$players=kf_roster($rw,$club);$p=current(array_filter($players,fn($p)=>kf_can_sell($players,$p)));
check(is_array($p),'transferable footballer');$pid=$p['id'];
kf_reserve_move($rw,$club,$uid,['player'=>$pid,'to'=>'reserve']);
check(in_array($pid,kf_reserve_ids($rw,$club),true)&&!in_array($pid,array_column(kf_active_roster($rw,$club),'id'),true)&&count(kf_roster($rw,$club))===count($players),'reserve is a separate designation without deleting a player');
check(!in_array($pid,array_column(array_filter(kf_lineup_slots($rw,$club)['players']),'id'),true),'manual reserve excluded from lineup');
kf_reserve_move($rw,$club,$uid,['player'=>$pid,'to'=>'main']);
check(!in_array($pid,kf_reserve_ids($rw,$club),true)&&kf_roster($rw,$club)===$players,'return keeps full roster and identity');
$price=kf_quick_sale_price($rw,$p);$before=$rw;
try{kf_quick_sale($rw,$club,$uid,['player'=>$pid,'price'=>$price,'confirm'=>true]);throw new RuntimeException('level-one quick sale accepted');}catch(DomainException $e){}
check($rw===$before,'locked quick sale does not mutate');
kf_specialty_award($rw['managers'][$uid],'manager',100);
check(kf_quick_sale_allowed($rw,$club,$uid)&&kf_manager_negotiation_bonus($rw,$club)===2,'manager level two unlocks quick sale and negotiation bonus');
$money=kf_balance($rw,$club);
kf_quick_sale($rw,$club,$uid,['player'=>$pid,'price'=>$price,'confirm'=>true]);
check(kf_balance($rw,$club)===$money+$price&&!in_array($pid,array_column(kf_roster($rw,$club),'id'),true)&&isset($rw['releasedScouts'][$pid]),'immediate discounted sale credits once and preserves footballer as free agent');
$test=$rw;$junior=kf_youth_roster($test,$club);$kid=$junior[0];$kidId=$kid['id'];$senior=kf_roster($test,$club);
$buyer='kf-5-02';$test['wallets'][$buyer]=100000;
kf_outgoing_list($test,$club,['player'=>$kidId,'mode'=>'loan','term'=>5]);
$key=array_key_last($test['outgoingListings']);check($test['outgoingListings'][$key]['youth'],'academy listing');
$test['outgoingListings'][$key]['status']='settling';
kf_outgoing_complete($test,$club,$kidId,$buyer,'loan',5,50);
check(kf_loan_reserved($test,$club,true)===1&&kf_loan_reserved($test,$club)===0&&in_array($kidId,array_column(kf_roster($test,$buyer),'id'),true),'youth loan reserves youth slot');
$test['playerLoans'][$kidId]['until']=kf_clock($test);kf_return_loans($test);
check(in_array($kidId,array_column(kf_youth_roster($test,$club),'id'),true)&&kf_roster($test,$club)===$senior,'return to U19');
$instant=$test;kf_quick_sale($instant,$club,$uid,['player'=>$kidId,'price'=>kf_quick_sale_price($test,$kid),'confirm'=>true]);
check(count(kf_youth_roster($instant,$club))===count($junior)-1&&kf_roster($instant,$club)===$senior,'youth quick sale');
kf_outgoing_complete($test,$club,$kidId,$buyer,'sale',10,500);
check(!in_array($kidId,array_column(kf_youth_roster($test,$club),'id'),true)&&kf_roster($test,$club)===$senior,'sale from academy only');
$test=$rw;$test['employees'][$club]['coach']=['uid'=>'7777','role'=>'coach'];
foreach([true,false] as $y){
 $cfg=['youth'=>$y,'formation'=>'4-4-2','lineup'=>array_slice(array_column($y?$junior:$senior,'id'),0,11),'style'=>'attack','tempo'=>'fast','press'=>'high'];
 kf_employee_guard($test,$club,$uid,'tactics',$cfg);kf_user_tactics($test,$club,$uid,$cfg);
 $cfg['style']='defense';kf_user_tactics($test,$club,'7777',$cfg);
 check(kf_tactics_locked($test,$club,$y)&&$test[$y?'youthTactics':'tactics'][$club]['style']==='attack','coach cannot override manager');
}
kf_tactic_control($test,$club,$uid,['mode'=>'delegate','youth'=>true]);
check(!kf_tactics_locked($test,$club,true)&&kf_tactics_locked($test,$club,false),'independent tactic controls');
echo "PASS U19 transfers, loan return, manager locks and early second half\n";
kf_become_president($rw,$club,['price'=>kf_president_price($rw)]);
check(kf_profile_specialty($rw,$uid,$club)==='president','president profile accessible');
kf_specialty_award($rw['managers'][$uid],'president',200);
check(kf_specialty_level($rw['managers'][$uid],'president')===3&&kf_specialty_level($rw['managers'][$uid],'manager')===2&&kf_president_income($rw,$club,1000)===1040,'independent president XP and proportional object income');
kf_xp_init($rw['managers'][$uid]);
kf_xp_spend($rw['managers'][$uid],['role'=>'president','skill'=>'infrastructure','amount'=>10,'expected'=>0]);
check($rw['managers'][$uid]['skillAttributes']['president']['infrastructure']===10,'president can spend shared XP on skills');
echo "PASS multiple scouts, reserve round trip, quick sale gate and independent president development\n";

$demo=$rw;$demo['clubs'][$club]['president']=false;$demo['clubs'][$club]['profession']='coach';
$demo['clubs'][$club]['coaches']['youth']=['tier'=>'green','enabled'=>true];
check(kf_youth_controller($demo,$club)===$uid&&!kf_sport_staff($demo,$club,true),'career coach keeps youth authority');
foreach(['player-position','tactics','train','reserve-move','youth-promote','youth-return'] as $action)kf_employee_guard($demo,$club,$uid,$action,[]);
$roster=kf_roster($demo,$club);
while(count($roster)<25){$extra=$roster[4];$extra['id']='overflow-'.count($roster);$extra['number']=80+count($roster)-23;$extra['rating']=15;$roster[]=$extra;}
kf_save_roster($demo,$club,$roster);$res=kf_reserve_players($demo,$club);
check(count(kf_active_roster($demo,$club))===23&&count($res)===2,'overflow remains in reserve after manual transfers');
$swap=kf_active_roster($demo,$club)[4]['id'];kf_reserve_move($demo,$club,$uid,['player'=>$res[0]['id'],'to'=>'main','swap'=>$swap]);
check(count(kf_active_roster($demo,$club))===23&&in_array($swap,kf_reserve_ids($demo,$club),true)&&!in_array($res[0]['id'],kf_reserve_ids($demo,$club),true),'atomic reserve swap');
$demo['clubs'][$club]['clubManager']=['tier'=>'red'];foreach(['keeper','reserve'] as $slot)$demo['clubs'][$club]['coaches'][$slot]=['tier'=>'red','enabled'=>true];
check(kf_staff_growth($demo,$club)===1,'vacancy no bonus');$demo['clubs'][$club]['psychologists']['red']=true;
check(kf_staff_growth($demo,$club)===2,'full staff doubles development');
$demo['inventory'][$club]['training']=['player-passing'=>1,'team-session'=>1];
$ps=kf_youth_roster($demo,$club);$ps[0]['skills']['passing']=20;$ps[0]['potential']=60;kf_save_roster($demo,$club,$ps,true);
kf_training($demo,$club,['player'=>$ps[0]['id'],'scope'=>'player','skill'=>'passing','payment'=>'inventory','youth'=>true]);
check(kf_youth_roster($demo,$club)[0]['skills']['passing']===22&&kf_training_inventory($demo,$club)['player-passing']===0,'double gain, one session');
kf_training($demo,$club,['scope'=>'team','skill'=>'session','payment'=>'inventory','youth'=>true]);
check($demo['teamChemistry'][$club]['youth'][kf_chemistry_pair($ps[0]['id'],$ps[1]['id'])]===48,'double chemistry');
echo "PASS career coach, reserve cap and exchange, full staff growth\n";

$ac=kf_init('academy-check');kf_store_init($ac);kf_enable_shared_career($ac);$id='kf-5-01';$other='kf-5-02';$uid='51234';
kf_claim($ac,$uid,$id,'manager');$ac['clubs'][$id]['president']=true;$ac['academyNations'][$uid]='BR';$ac['wallets'][$id]=20000;
$ac['calendar']=kf_calendar_state($ac);$senior=kf_roster($ac,$id);$u19=kf_youth_roster($ac,$id);kf_academy_init($ac,$id);
$kids=$ac['academies'][$id]['players'];
check(count($kids)===18&&array_unique(array_column($kids,'country'))===['BR']&&min(array_column($kids,'age'))>=6&&max(array_column($kids,'age'))<=14,'academy national roster');
foreach(KF_ACADEMY_STAFF as $slot=>$cost){
 $hire=['op'=>'hire','club'=>$id,'staff'=>$slot,'price'=>$cost];kf_academy_hire($ac,$id,$hire); // previously signed tiers still work
 $cash=kf_balance($ac,$id);try{kf_academy_hire($ac,$id,$hire);throw new RuntimeException('duplicate staff');}catch(DomainException $ex){}
 check($cash===kf_balance($ac,$id),'idempotent staff hire');
}
check(kf_academy_pace(['red'=>true])['growth']>kf_academy_pace(['green'=>true])['growth']&&kf_academy_pace(['green'=>true])['growth']>kf_academy_pace(['gold'=>true])['growth'],'coach speed tiers');
$ac['calendar']['day']++;kf_academy_day($ac);kf_academy_day($ac);
$ap=kf_academy_public($ac,$id,$uid);
check(count($ap['players'])===19&&$ap['players'][18]['potential']>=86&&$ap['players'][18]['country']==='BR'&&$ap['players'][0]['skills']!==$kids[0]['skills'],'one day, one local talent and one development session');
kf_academy_action($ac,$id,$uid,['op'=>'tactics','club'=>$id,'lineup'=>array_slice(array_column($kids,'id'),0,11),'formation'=>'4-4-2','style'=>'attack']);
$plan=['id'=>'cup-x','draw'=>['type'=>'league','label'=>'test','pairs'=>[[$id,$other],['kf-5-03','kf-5-04']]]];
kf_academy_event($ac,$plan,1000,1000);
kf_ready($ac,$uid,'academy-cup-x','attack',1001,'normal');kf_academy_tick($ac,1026);
$line=$ac['academyEvent']['matches'][0]['live']['lineups'][$id];check(count($line)===11&&!array_diff($line,array_column($kids,'id')),'academy lineup only');
kf_live_adjust($ac,$uid,['event'=>'academy-cup-x','lineup'=>$line,'style'=>'defense','continue'=>true],1027);
kf_academy_tick($ac,1053);check($ac['academyEvent']['complete']&&count($ac['academyRounds'])===1&&kf_roster($ac,$id)===$senior&&kf_youth_roster($ac,$id)===$u19,'academy live match independent of other teams');
$ac['academies'][$id]['players'][0]['age']=14;$ac['season']++;kf_academy_season($ac);
check(in_array($kids[0]['id'],array_column(kf_youth_roster($ac,$id),'id'),true)&&count($ac['academies'][$id]['players'])>=11,'graduate to U19');
echo "PASS national academy, coaches, scouting, tactics, live fixtures and U19 graduation\n";
