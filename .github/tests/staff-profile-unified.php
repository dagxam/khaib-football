<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);require __DIR__.'/../../public/api/world.php';
function check_profile($v,$msg){if(!$v)throw new RuntimeException($msg);}
$w=kf_init('unified-staff-profile');kf_store_init($w);kf_enable_shared_career($w);$club='kf-5-01';$owner='private-president';$coach='private-coach';$manager='private-manager';kf_claim($w,$owner,$club,'president');$w['clubs'][$club]['president']=true;
$w['employees'][$club]['coach']=['uid'=>$coach,'role'=>'coach'];$w['employees'][$club]['manager']=['uid'=>$manager,'role'=>'manager'];
foreach([$owner=>'president',$coach=>'coach',$manager=>'manager'] as $uid=>$role){$p=['xp'=>850,'wallet'=>123456,'profileAvatar'=>'PRIVATE_UPLOAD','login'=>'PRIVATE_LOGIN','skillAttributes'=>['coach'=>array_fill_keys(kf_xp_keys('coach'),43),'manager'=>array_fill_keys(kf_xp_keys('manager'),62),'president'=>array_fill_keys(kf_xp_keys('president'),51)]];kf_specialty_migrate($p,$role);$p['specialties'][$role]['xp']=$role==='coach'?345:($role==='manager'?211:137);$w['managers'][$uid]=$p;}
$w['staffDevelopment'][$club]['coach-main']=['total'=>360];$w['clubs'][$club]['coaches']['main']=['tier'=>'platinum','enabled'=>true,'profile'=>['id'=>'other-old-coach','name'=>'Прежний Тренер','country'=>'RU','age'=>55,'skills'=>array_fill_keys(kf_xp_keys('coach'),99)]];
class StaffFixturePDO extends PDO {
 public int $profileReads=0;
 public function prepare(string $query,array $options=[]):PDOStatement|false {
  if($query==='SELECT career_json FROM kf_accounts WHERE id=?')$this->profileReads++;
  return parent::prepare($query,$options);
 }
}
$db=new StaffFixturePDO('sqlite::memory:');$db->exec('CREATE TABLE kf_accounts(id TEXT PRIMARY KEY, login TEXT, career_json TEXT)');$insert=$db->prepare('INSERT INTO kf_accounts VALUES(?,?,?)');
foreach([[$owner,'Адам','Президент','RU',55,'manager-4'],[$coach,'Рамзан','Тренер','GE',41,'manager-7'],[$manager,'Артур','Менеджер','FR',34,'https://private-avatar.invalid']] as [$uid,$name,$surname,$country,$age,$avatar]){$insert->execute([$uid,'PRIVATE_LOGIN',json_encode(['manager'=>compact('name','surname','country','age','avatar')+['birthplace'=>'PRIVATE_BIRTH','email'=>'PRIVATE_EMAIL','private'=>'PRIVATE_OTHER']])]);}
$before=serialize($w);$staff=kf_staff_dev_public($w,$club,$owner,$db);$board=kf_board_public($w,$owner,$db,$staff);$people=array_column($board['people'],'profile','role');
foreach(['coach'=>'coach-main','manager'=>'club-manager'] as $role=>$key){$profile=$staff[$key]['profile'];foreach($profile as $field=>$value)check_profile($people[$role][$field]===$value,"identical canonical $role $field");}
$c=$staff['coach-main']['profile'];check_profile($c['level']===4&&$c['xp']===45&&$c['totalXP']===445&&$c['identity']['avatar']==='manager-7','career specialty and coach initial XP, not previous NPC level');check_profile(array_column($c['attributes'],'value')===array_fill(0,6,43),'six actual coach attributes');check_profile($c['identity']['birthplace']===null&&!$c['self'],'colleague biography stays private');
$m=$staff['club-manager']['profile'];check_profile($m['level']===3&&$m['xp']===11&&$m['identity']['avatar']===null&&array_column($m['attributes'],'label')===['Переговоры','Трансферы','Бюджет','Селекция','Персонал','Репутация'],'manager exact canonical skills and invalid avatar rejected');
$p=$staff['president']['profile'];check_profile(count($p['attributes'])===6&&$p['self']&&$p['identity']['birthplace']==='PRIVATE_BIRTH','six preserved president skills and private self birthplace');
$serialized=json_encode([$people,$c,$m]);foreach(['PRIVATE_UPLOAD','PRIVATE_LOGIN','PRIVATE_EMAIL','PRIVATE_OTHER','PRIVATE_BIRTH','private-coach','https://private-avatar.invalid','other-old-coach','123456'] as $secret)check_profile(!str_contains($serialized,$secret),'do not leak '.$secret);
check_profile(serialize($w)===$before,'projection read-only');$view=kf_staff_dev_public($w,$club,$coach,$db);check_profile($view['coach-main']['profile']['self']&&$view['coach-main']['profile']['identity']['birthplace']==='PRIVATE_BIRTH','self matches account UID');
$reload=json_decode(kf_world_payload($w),true,512,JSON_THROW_ON_ERROR);check_profile(kf_staff_dev_public($reload,$club,$owner,$db)===$staff,'no duplicated saved state, reload preserves identity and work');
$npc=$w;unset($npc['employees'][$club]['coach'],$npc['employees'][$club]['manager']);$npc['staffDevelopment'][$club]['coach-main']=['total'=>28];$npc['clubs'][$club]['coaches']['main']['profile']=['id'=>'current-npc-id','name'=>'Новый Тренер','country'=>'GE','age'=>48,'avatar'=>'manager-8','city'=>'Кутаиси','skills'=>array_fill_keys(kf_xp_keys('coach'),63)];
$npcStaff=kf_staff_dev_public($npc,$club,$owner,$db);$profile=$npcStaff['coach-main']['profile'];check_profile($profile['level']===4&&$profile['totalXP']===28&&$profile['xp']===28&&$profile['xpNext']===120&&$profile['identity']['birthplace']==='Кутаиси'&&$profile['identity']['avatar']==='manager-8','current candidate tier and real work XP, portrait, age, birthplace');check_profile(array_column($profile['attributes'],'value')===array_fill(0,6,65),'current candidate skills grow only with their work');
// A tier-4 hire has one consistent interval to level 5, not three resets
// of the visible meter. Skill growth and effects still follow raw work XP.
foreach([[0,4,0,120],[24,4,24,120],[52,4,52,120],[84,4,84,120],[119,4,119,120],[120,5,0,40],[121,5,1,40],[360,10,0,null]] as [$total,$level,$xp,$next]){
 $npc['staffDevelopment'][$club]['coach-main']=['total'=>$total];$snapshot=serialize($npc);
 $dto=kf_staff_dev_public($npc,$club,$owner,$db)['coach-main'];$projection=$dto['profile'];
 check_profile([$projection['level'],$projection['xp'],$projection['xpNext'],$projection['maxLevel'],$projection['totalXP']]===[$level,$xp,$next,10,$total],'tier 4 progress at '.$total);
 check_profile(array_column($projection['attributes'],'value')===array_fill(0,6,min(100,63+2*(kf_staff_dev_level($total)-1))),'existing work attribute growth at '.$total);
 check_profile($dto['effects']===kf_staff_dev_effects('coach-main',$total)&&serialize($npc)===$snapshot,'unchanged effects and state at '.$total);
}
$npc['clubs'][$club]['coaches']['main']=[];kf_staff_dev_reset($npc,$club,'coach-main');$empty=kf_staff_dev_public($npc,$club,$owner,$db);$board=kf_board_public($npc,$owner,$db,$empty);$acting=array_column($board['people'],null,'role')['coach'];check_profile(!$empty['coach-main']['hired']&&!isset($empty['coach-main']['profile'])&&$acting['acting']&&$acting['profile']['source']==='acting'&&$acting['profile']['level']===null,'acting leader does not invent a permanent hire');
$legacy=$npc;unset($legacy['staffDevelopment'][$club]['coach-main']);$legacy['clubs'][$club]['coaches']['main']=['tier'=>'gold','enabled'=>true];$l1=kf_staff_dev_public($legacy,$club,$owner,$db)['coach-main']['profile'];$legacy['season']+=5;$l2=kf_staff_dev_public($legacy,$club,$owner,$db)['coach-main']['profile'];check_profile($l1===$l2&&$l1['level']===3&&$l1['totalXP']===0,'old NPC identity and correct tier persist without inventing XP');
$legacy['scoutStaff'][$club]=['elite'=>2];$members=kf_staff_dev_public($legacy,$club,$owner,$db)['scout']['members'];check_profile($members[0]['profile']['identity']!==$members[1]['profile']['identity']&&count($members[0]['profile']['attributes'])===5,'individual scouts and actual skills');
check_profile(!isset(kf_staff_dev_public($legacy,null,null,$db)['coach-main']['profile']),'guest cannot see person');
$legacyHuman=$w;$legacyHuman['managers'][$coach]=['xp'=>310,'contract'=>['profession'=>'coach'],'skillAttributes'=>['coach'=>array_fill_keys(kf_xp_keys('coach'),52),'manager'=>array_fill_keys(kf_xp_keys('manager'),0),'president'=>array_fill_keys(kf_xp_keys('president'),0)]];
$legacyProfile=kf_staff_dev_public($legacyHuman,$club,$owner,$db)['coach-main']['profile'];check_profile($legacyProfile['level']===4&&$legacyProfile['totalXP']===410&&$legacyProfile['xp']===10,'unambiguous old single-career XP recovered');
$legacyHuman['managers'][$coach]['history']=[['role'=>'manager']];$ambiguous=kf_staff_dev_public($legacyHuman,$club,$owner,$db)['coach-main']['profile'];check_profile($ambiguous['level']===1&&$ambiguous['totalXP']===100,'ambiguous global legacy XP not falsely assigned to coaching');
$candidateWorld=$npc;$product=$candidateWorld['shop']['coach-main-standard'];$candidate=kf_staff_candidates($candidateWorld,$club,$product)[0];$candidateWorld['clubs'][$club]['coaches']['main']=['tier'=>$product['tier'],'enabled'=>true];kf_staff_profile_assign($candidateWorld,$club,$product,$candidate);$hire=kf_staff_dev_public($candidateWorld,$club,$owner,$db)['coach-main']['profile'];
check_profile($hire['identity']['avatar']===$candidate['avatar']&&$hire['identity']['age']===$candidate['age']&&$hire['identity']['birthplace']===$candidate['birthplace']&&array_column($hire['attributes'],'value','key')===$candidate['skills'],'hired candidate retains identity and exact starting skills');
// Uninitialised legacy human registration must reuse the exact saved six
// coaching attributes; the current role identifies old unambiguous XP.
$starting=array_combine(kf_xp_keys('coach'),[5,10,15,20,25,25]);
$update=$db->prepare('UPDATE kf_accounts SET career_json=? WHERE id=?');$update->execute([json_encode(['manager'=>['name'=>'Рамзан','surname'=>'Тренер','country'=>'GE','age'=>41,'coachAttributes'=>$starting,'birthplace'=>'PRIVATE_BIRTH','private'=>'PRIVATE_OTHER']]),$coach]);
$legacyHuman['managers'][$coach]=['xp'=>310,'wallet'=>0,'mail'=>[],'history'=>[]];
$original=serialize($legacyHuman);$reads=$db->profileReads;$oldDto=kf_staff_dev_public($legacyHuman,$club,$owner,$db)['coach-main'];
check_profile(array_column($oldDto['profile']['attributes'],'value','key')===$starting&&$oldDto['level']===4&&$oldDto['xp']===10,'colleague gets saved coach skills before initial login');
check_profile(array_column($oldDto['attributes'],'value','key')===$starting&&$oldDto['profile']['identity']['birthplace']===null,'flat compatibility fields and biography privacy');
check_profile(serialize($legacyHuman)===$original,'legacy colleague projection is read-only');check_profile($db->profileReads-$reads===3,'each current human account read once across all staff DTO fields');
// Simulate a pre-migration fast committed snapshot: owner has a coach role,
// but role not yet stored in his career record.
$old=kf_init('legacy-owner-snapshot');kf_store_init($old);kf_enable_shared_career($old);kf_claim($old,$coach,$club,'coach');
$old['managers'][$coach]=['xp'=>345,'wallet'=>0,'mail'=>[],'history'=>[]];$original=serialize($old);
$reads=$db->profileReads;$public=kf_public($old,$coach,$db);check_profile($db->profileReads-$reads===1,'legacy self snapshot and its staff card reuse the account read');$self=$public['store']['staffDevelopment']['coach-main']['profile'];
check_profile($public['manager']['specialties']['coach']['xp']===345&&$self['level']===4&&$self['xp']===45&&$self['totalXP']===445,'viewer snapshot role level matches top profile');
check_profile($public['manager']['skillAttributes']['coach']===$starting&&array_column($self['attributes'],'value','key')===$starting,'viewer snapshot skills and staff are identical');
check_profile(serialize($old)===$original&&!str_contains(json_encode($self),'PRIVATE_OTHER'),'fast committed read snapshot not persisted or leaking private raw profile');
$old['managers'][$coach]['history']=[['role'=>'manager']];
$ambiguous=kf_public($old,$coach,$db);check_profile($ambiguous['manager']['legacyCareerXP']===345&&$ambiguous['manager']['specialties']['coach']['xp']===0&&$ambiguous['store']['staffDevelopment']['coach-main']['profile']['level']===1,'ambiguous historical XP remains safely unallocated');
echo "PASS unified current employee profiles, canonical identities, XP, attributes, privacy, vacancies, legacy tier and reload\n";
