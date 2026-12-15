<?php
declare(strict_types=1);
define('KF_WORLD_TEST',true);
require __DIR__.'/../../public/api/world.php';

function verify_sync(bool $condition,string $message): void {
 if(!$condition)throw new RuntimeException($message);
}
$w=kf_init('calendar-live-takeover');
kf_store_init($w);kf_enable_shared_career($w);
$old='4101';$new='4102';$club='kf-5-01';
kf_claim($w,$old,$club,'coach');
$w['managers'][$old]['wallet']=850;
kf_manager_mail($w,$old,'old-private','Старая почта','Только прежнему тренеру');
$players=kf_roster($w,$club);
$players[0]['skills']['keeping']+=3;
kf_save_roster($w,$club,$players);
kf_release_manager($w,$old,false);
kf_manager_ensure($w,$new);
kf_refresh_jobs($w,$new,1010);
$w['calendar']['day']=1;kf_refresh_jobs($w,$new,1020);
$offer=$w['managers'][$new]['weeklyJobOffer'];
// Use the original vacancy identity even when the clock advances days in a batch.
$offer['club']=$club;$w['managers'][$new]['weeklyJobOffer']=$offer;
$w['calendar']['day']=33;$w['round']=8;
$w['event']=['id'=>'already-running','start'=>1300,'complete'=>false,'matches'=>[]];
$w['wallets'][$club]=1234;
$w['freeTeamTraining'][$club]=['main'=>['count'=>8],'youth'=>['count'=>3]];
$beforeMain=kf_roster($w,$club);$beforeYouth=kf_youth_roster($w,$club);
try{
 kf_job_reply($w,$new,$club,true,'job-old-hidden',1030);
 throw new RuntimeException('An outdated offer identity was accepted');
}catch(KFJobOfferChanged $ignored){}
verify_sync(kf_mine($w,$new)===null,'The stale click assigned a club');
verify_sync(!kf_refresh_jobs($w,$new,1030),'Catch-up replaced a valid offer');
kf_job_reply($w,$new,$club,true,$offer['mailId'],1030);
verify_sync(kf_mine($w,$new)===$club&&kf_clock($w)===33&&$w['round']===8,'Arrival moved the calendar');
$p=$w['managers'][$new];
verify_sync($p['contract']['startDay']===33&&$p['contract']['startRound']===8,'Wrong date of appointment');
verify_sync(!$p['wallet']&&!in_array('old-private',array_column($p['mail'],'id'),true),'Old personal account was inherited');
verify_sync($w['managers'][$old]['wallet']===850,'Old wallet changed');
verify_sync(kf_roster($w,$club)===$beforeMain&&kf_youth_roster($w,$club)===$beforeYouth&&kf_balance($w,$club)===1234,'Club was reset');
kf_calendar_mail($w,$club,'already-running-result-'.$club,'Матч завершён','Старая игра');
verify_sync(!in_array('already-running-result-'.$club,array_column($w['managers'][$new]['mail'],'id'),true),'Old fixture notice');
kf_manager_rewards($w,['id'=>'already-running','type'=>'league','matches'=>[['home'=>$club,'away'=>'kf-5-02','winner'=>$club,'humans'=>[$club]]]]);
verify_sync($w['managers'][$new]['wallet']===0&&$w['managers'][$new]['xp']===0,'Old fixture credited personal rewards');

$w['event']=null;kf_calendar_training($w,$club,false,'main-34');kf_calendar_training($w,$club,false,'main-34');
kf_calendar_training($w,$club,true,'youth-34');
verify_sync(kf_training_public($w,$club)['saved']===['main'=>9,'youth'=>4],'Miscounted invitations or duplicate credit');
kf_training($w,$club,['scope'=>'team','skill'=>'session','payment'=>'free']);
verify_sync(kf_training_public($w,$club)['saved']===['main'=>8,'youth'=>4],'Training consumed another quota');

$cal=kf_init('shared-calendar-catch-up');kf_store_init($cal);kf_enable_shared_career($cal);
kf_calendar_control($cal,['mode'=>'start'],1000);
$cut=1000+120*14+29;
kf_calendar_control($cal,['mode'=>'pause'],$cut);
$check=$cut;
for($i=0;$i<30&&$cal['calendar']['status']==='running';$i++){
 $check+=2;kf_tick($cal,$check);
}
verify_sync($cal['calendar']['status']==='paused'&&kf_clock($cal)===14,'Pause failed to catch up to the shared day');
verify_sync($cal['calendar']['remaining']===91&&!isset($cal['calendar']['pauseAt']),'Pause lost wall-time remainder');
$pause=kf_calendar_public($cal);
verify_sync($pause['status']==='paused'&&$pause['day']===14&&!$pause['pausePending']&&is_string($pause['pauseId']),'Public pause announcement differs from the committed calendar');
$legacy=$cal;unset($legacy['calendar']['pauseId'],$legacy['calendar']['pauseSerial']);
verify_sync(kf_calendar_public($legacy)['pauseId']==='legacy:14:1000','Older save needs a stable pause identity');
kf_tick($cal,$check+30);
verify_sync(kf_clock($cal)===14,'Paused clock advanced');
verify_sync(kf_calendar_public($cal)['pauseId']===$pause['pauseId'],'Read or tick generated a duplicate pause');
kf_calendar_control($cal,['mode'=>'start'],$check+40);
verify_sync($cal['calendar']['nextAt']===$check+40+91,'Resume reset the current day');
verify_sync(kf_calendar_public($cal)['pauseId']===null,'Resume retained the public pause identity');
$again=$cal;kf_calendar_control($again,['mode'=>'pause'],$check+41);
verify_sync(kf_clock($again)===14&&kf_calendar_public($again)['pauseId']!==$pause['pauseId'],'Another pause on the same day needs a new identity');
verify_sync(kf_world_next_sync($cal,$check+40)===$check+64,'Idle check cadence');
verify_sync(kf_world_next_sync($cal,$cal['calendar']['nextAt']-2)===$cal['calendar']['nextAt'],'Next day advances at its wall-time boundary');
kf_tick($cal,$cal['calendar']['nextAt']);
verify_sync(kf_clock($cal)===15,'Resume did not advance to the next day');
echo "PASS exact offer identity, club continuity, isolated earnings and mail, accumulated training and pause/resume after 14 days of catch-up\n";

$duration=kf_init('calendar-duration-and-new-world');kf_store_init($duration);kf_enable_shared_career($duration);
kf_calendar_control($duration,['mode'=>'start'],1000);
kf_calendar_control($duration,['mode'=>'duration','seconds'=>90],1040);
verify_sync(kf_calendar_public($duration)['nextAt']===1100&&kf_calendar_seconds($duration)===90,'Changing speed preserves the elapsed fraction');
kf_calendar_control($duration,['mode'=>'pause'],1070);
kf_calendar_control($duration,['mode'=>'duration','seconds'=>180],2000);
verify_sync(kf_calendar_public($duration)['remaining']===60,'Changing speed while paused preserves the elapsed fraction');
kf_calendar_control($duration,['mode'=>'start'],2010);
verify_sync(kf_calendar_public($duration)['nextAt']===2070,'Resume uses new duration');
try{kf_calendar_control($duration,['mode'=>'duration','seconds'=>29],2010);throw new RuntimeException('Invalid duration accepted');}catch(DomainException $e){}
$duration['calendar']['day']=200;kf_claim($duration,'8330','kf-5-01','coach');
verify_sync(kf_calendar_date($duration,538)==='23.06.2026'&&kf_calendar_date($duration,540)==='25.06.2026','Existing calendar preserves its dates in 2026');
kf_manager_mail($duration,'8330','contract-start-example','Переговоры начаты','Подписание в игровой день 540. До подписания KC не списываются.');
$mail=kf_manager_mail_public($duration['managers']['8330'],$duration)['mail'];
verify_sync(end($mail)['text']==='Подписание 25.06.2026. До подписания KC не списываются.','Legacy mail displays the same date as the related contract');
$lastDeletion=(new DateTimeImmutable('2026-12-14 18:07:45',new DateTimeZone('Europe/Moscow')))->getTimestamp();
$reset=kf_reset_shared_world($duration,$lastDeletion);$started=$reset['calendar'];
verify_sync(kf_clock($reset)===0&&kf_calendar_seconds($reset)===180&&$started['startAt']===$lastDeletion&&!kf_mine($reset,'8330'),'The last account reset creates a new running calendar');
verify_sync(kf_calendar_date($reset,0)==='14.12.2026'&&kf_calendar_time($started,$lastDeletion)===65265&&$started['nextAt']===$lastDeletion+45,'Initial hour and minute match real Moscow time');
$stopped=$duration;$stopped['calendar']['status']='paused';
$stopped=kf_reset_shared_world($stopped,$lastDeletion);
verify_sync($stopped['calendar']['nextAt']===null&&kf_calendar_time($stopped['calendar'],$lastDeletion+1000)===65265,'An unstarted world shows the real reset time until it starts');
kf_claim($reset,'8331','kf-5-01','coach');kf_tick($reset,$started['nextAt']);
verify_sync(kf_calendar_date($reset,1)==='15.12.2026'&&kf_calendar_time($reset['calendar'],$started['nextAt'])===0,'The first partial day rolls over at midnight');
kf_tick($reset,$started['nextAt']+180);
$club='kf-5-01';$day=kf_dashboard_next($reset,'8331')['youthNext']['day'];
kf_assert_fixture_training($reset,$club,'8331',true,$day);
kf_training($reset,$club,['scope'=>'team','skill'=>'session','payment'=>'free','youth'=>true]);
verify_sync(kf_training_public($reset,$club)['teamDays']===['main'=>null,'youth'=>2],'Training marks only its associated squad');
try{kf_assert_fixture_training($reset,$club,'8331',true,$day);throw new RuntimeException('Duplicate fixture training accepted');}catch(DomainException $e){}
echo "PASS duration, game reset, and independent fixture training completion\n";


$joinAt=(new DateTimeImmutable('2026-09-21 12:00:00',new DateTimeZone('Europe/Moscow')))->getTimestamp();
$join=kf_init('new-account-continues-shared-world',$joinAt);kf_store_init($join);kf_enable_shared_career($join);
$club='kf-5-01';$old='4301';$new='4302';kf_claim($join,$old,$club,'coach');
$join['round']=1;
$join['results']=[['id'=>'history-before-new-manager','type'=>'league','label'=>'Тур 1','complete'=>true,'matches'=>[
 ['home'=>$club,'away'=>'kf-5-02','hg'=>2,'ag'=>0,'winner'=>$club],
 ['home'=>'kf-5-03','away'=>'kf-5-04','hg'=>1,'ag'=>1,'winner'=>null]
]]];
$historyBefore=$join['results'];$tableBefore=kf_rows($join,5);$rosterBefore=kf_roster($join,$club);$youthBefore=kf_youth_roster($join,$club);
kf_release_manager($join,$old,false);kf_manager_ensure($join,$new);
verify_sync(kf_calendar_date($join,kf_clock($join))==='21.09.2026','A new account must inherit the existing server-world date');
verify_sync(kf_clock($join)===0&&$join['round']===1,'Account creation must not advance or reset the shared season');
verify_sync($join['results']===$historyBefore&&kf_rows($join,5)===$tableBefore,'A new account must see the club history and standings already earned');
kf_claim($join,$new,$club,'coach');
verify_sync(kf_calendar_date($join,kf_clock($join))==='21.09.2026'&&$join['managers'][$new]['contract']['startDay']===0,'The new manager starts on the exact current server date');
verify_sync($join['results']===$historyBefore&&kf_rows($join,5)===$tableBefore,'Taking over an AI or formerly managed club must preserve all previous results');
verify_sync(kf_roster($join,$club)===$rosterBefore&&kf_youth_roster($join,$club)===$youthBefore,'Taking over a club must preserve its main and U19 players');
echo "PASS new accounts inherit the live world date and continue the existing club history without a reset\n";

$nextWorld=kf_init('next-fixture-after-own-match',1000);kf_store_init($nextWorld);kf_enable_shared_career($nextWorld);
$uid='4401';$club='kf-5-01';kf_claim($nextWorld,$uid,$club,'coach');
$nextWorld['round']=4;$nextWorld['calendar']['status']='running';$nextWorld['calendar']['day']=20;$nextWorld['calendar']['daySeconds']=120;$nextWorld['calendar']['nextAt']=1120;$nextWorld['calendar']['plan']=null;
$ids=array_keys(array_filter($nextWorld['clubs'],fn($c)=>$c['level']===5));
$schedule=kf_schedule($ids);$currentPair=null;$nextPair=null;
foreach($schedule[4] as $pair)if(in_array($club,$pair,true)){$currentPair=$pair;break;}
foreach($schedule[5] as $pair)if(in_array($club,$pair,true)){$nextPair=$pair;break;}
verify_sync(is_array($currentPair)&&is_array($nextPair),'Test schedule must contain current and next fixtures');
$otherPair=null;foreach($schedule[4] as $pair)if(!in_array($club,$pair,true)){$otherPair=$pair;break;}
$nextWorld['event']=['id'=>'active-round-five','type'=>'league','label'=>'Тур 5','day'=>20,'scheduled'=>true,'complete'=>false,'matches'=>[
 ['home'=>$currentPair[0],'away'=>$currentPair[1],'hg'=>null,'ag'=>null,'winner'=>null],
 ['home'=>$otherPair[0],'away'=>$otherPair[1],'hg'=>null,'ag'=>null,'winner'=>null]
]];
$waiting=kf_dashboard_next($nextWorld,$uid);
verify_sync($waiting['next']===null,'Do not skip the manager\'s own unfinished fixture');
$nextWorld['event']['matches'][0]['hg']=1;$nextWorld['event']['matches'][0]['ag']=0;$nextWorld['event']['matches'][0]['winner']=$club;
$projected=kf_dashboard_next($nextWorld,$uid)['next'];
verify_sync(is_array($projected)&&$projected['home']===$nextPair[0]&&$projected['away']===$nextPair[1],'Show the club\'s next fixture immediately after its own match finishes, even if other matches remain');
$expectedNextAt=1120+120*($projected['day']-20-1);
verify_sync($projected['label']==='Тур 6'&&$projected['day']>=24&&$projected['at']===$expectedNextAt,'Projected next fixture must use the next available calendar date, skipping scheduled cup days');
echo "PASS next league fixture appears as soon as the user's own match is complete\n";
