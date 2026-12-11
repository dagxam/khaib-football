<?php
declare(strict_types=1);
if(!defined('KF_WORLD_TEST'))define('KF_WORLD_TEST',true);
require_once __DIR__.'/../../public/api/world.php';
function kf_test_player_ledger(): void {
 $ok=static function(bool $value,string $label){if(!$value)throw new RuntimeException('player ledger: '.$label);};
 $w=kf_init('discipline-test');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';$away='kf-5-02';$uid='3101';
 kf_claim($w,$uid,$id);kf_claim($w,'3201',$away);$w['clubs'][$id]['profession']='coach';$w['wallets'][$id]=750;
 $p=kf_roster($w,$id)[3];$pid=$p['id'];$junior=kf_youth_roster($w,$id)[2];$j=$junior['id'];
 $yellow=['club'=>$id,'color'=>'yellow','playerId'=>$pid,'player'=>$p['name'],'minute'=>14];
 $red=['color'=>'red','minute'=>71]+$yellow;
 $m=['hg'=>1,'ag'=>0,'home'=>$id,'away'=>$away,'report'=>['cards'=>[$yellow,$red,['club'=>$away]+$red]]];
 $e=['matches'=>[$m],'id'=>'s1-e1','label'=>'Тур 1','complete'=>true];
 $w['results']=[$e];$w['event']=$e;
 $w['youthRounds']=[[['home'=>$id,'away'=>$away,'report'=>['cards'=>[['playerId'=>$j,'player'=>$junior['name']]+$yellow]]]]];
 $w['extraTournaments']=[['name'=>'Другой сезон','stages'=>[['id'=>'s0-e10']+$e]]];
 $state=kf_player_discipline($w,$id);
 $ok($state['yellow']===1&&$state['red']===1&&$state['teams']['youth']['yellow']===1,'season reports, U19, opponents and no duplicate');
 $cards=$state['teams']['main']['entries'][$pid]['cards'];
 $offer=static function($player,$youth=false)use(&$w,$id){$s=kf_player_discipline($w,$id);return ['club'=>$id,'player'=>$player,'youth'=>$youth,'budget'=>kf_balance($w,$id),'funds'=>$s['players'][$player]['funds'],'day'=>kf_clock($w),'season'=>$w['season']];};
 $fine=['mode'=>'fine','card'=>$cards[0]['key'],'amount'=>8]+$offer($pid);
 $reject=static function($v,$who='3101')use(&$w,$ok){$prev=$w;try{kf_settle_player($w,$who,$v);}catch(DomainException $ex){$ok($w===$prev,'rejection has no side effects');return;}throw new RuntimeException('invalid request accepted');};
 foreach(['amount'=>[11,0,-1,'8',4.5,99999999],'club'=>[$away],'player'=>[$j,'unknown'],'youth'=>[true,'false'],'mode'=>['gift'],'day'=>[-1],'budget'=>[1],'funds'=>[10000],'card'=>['invented',[]]] as $key=>$values)foreach($values as $v)$reject([$key=>$v]+$fine);
 $reject($fine,'3201');$reject($fine,'404');
 $w['event']=['id'=>'s1-e2','label'=>'Проверка','complete'=>false,'matches'=>[['home'=>$id,'away'=>$away,'hg'=>null,'live'=>['minute'=>20,'phase'=>'first','secondAt'=>30,'lineups'=>[],'first'=>['cards'=>[$yellow,$red],'goals'=>[]]]]]];
 $s=kf_player_discipline($w,$id);$ok($s['yellow']===2&&$s['red']===1&&$s['teams']['main']['entries'][$pid]['cards'][2]['max']===0,'visible live cards only');
 $reject($fine);$w['event']['friendly']=true;$ok(kf_player_discipline($w,$id)['yellow']===1,'friendlies excluded');$w['event']=$e;
 kf_settle_player($w,$uid,$fine);$reject($fine);$reject($offer($pid)+$fine);
 $ok($w['wallets'][$id]===758&&$w['playerAccounts'][$pid]['funds']===92,'player fine to club');
 kf_manager_ensure($w,'3301');kf_manager_ensure($w,'3401');
 $w['employees'][$id]['manager']=['role'=>'manager','uid'=>'3301'];
 kf_settle_player($w,'3301',['card'=>$cards[1]['key'],'amount'=>30]+$offer($pid)+$fine);
 $ok($w['wallets'][$id]===788&&$w['playerAccounts'][$pid]['funds']===62,'red fine');
 $bonus=['mode'=>'bonus','amount'=>25]+$offer($pid);$reject(['amount'=>101]+$bonus);
 $w['wallets'][$id]=10;$reject($offer($pid)+$bonus);$w['wallets'][$id]=788;
 kf_settle_player($w,$uid,$bonus);$reject($offer($pid)+$bonus);
 $ok($w['wallets'][$id]===763&&$w['playerAccounts'][$pid]['funds']===87,'bonus to player');
 $ok($w['clubFinance'][$id]['income']['fines']===38&&$w['clubFinance'][$id]['expenses']['playerBonuses']===25,'financial report');
 $w['calendar']['day']=kf_clock($w)+1;$w['clubs'][$id]['president']=true;
 kf_settle_player($w,$uid,$offer($pid)+$bonus);
 $w['employees'][$id]['coach']=['role'=>'coach','uid'=>'3401'];
 kf_settle_player($w,'3401',$offer($j,true)+$bonus);
 $ok($w['playerAccounts'][$j]['funds']===125&&$w['playerAccounts'][$pid]['funds']===112,'day reset, independent U19 account');
 $w['season']++;$w['results']=[];$w['youthRounds']=[];$w['event']=null;
 $s=kf_player_discipline($w,$id);$ok($s['yellow']===0&&$s['players'][$pid]['fines']===0&&$s['players'][$pid]['funds']===112,'season reset keeps funds');
 $reject($offer($pid)+$fine);
 $found=false;
 for($round=0;$round<8&&!$found;$round++){
  $w['round']=$round;kf_youth_round($w);
  foreach($w['youthRounds'][$round] as $match)foreach($match['report']['cards']??[] as $card)if($card['club']===$id){
   $ok(in_array($card['playerId'],array_column(kf_youth_roster($w,$id),'id'),true),'youth match card belongs to youth player');$found=true;
  }
 }
 $ok($found,'youth reports generated');
 echo "PASS previous season reports, live visibility, club permissions, player funds, duplicate safeguards, U19 and finance\n";
}
kf_test_player_ledger();

function kf_test_live_pause():void{
 $ok=static function($v,$msg){if(!$v)throw new RuntimeException($msg);};
 $w=kf_init('pause-210');kf_store_init($w);kf_enable_shared_career($w);
 $a='kf-5-01';$b='kf-5-02';$c='kf-5-03';$d='kf-5-04';
 foreach(['1'=>$a,'2'=>$b,'3'=>$c] as $u=>$id)kf_claim($w,(string)$u,$id);
 kf_start($w,['type'=>'league','label'=>'Тест','pairs'=>[[$a,$b],[$c,$d]],'byes'=>[]],1000);
 foreach($w['event']['matches'] as &$mm)kf_start_live($w,$mm,1000);unset($mm);
 $m=&$w['event']['matches'][0];$l=&$m['live'];$line=$l['lineups'][$a];
 $l['first']['goals']=[['minute'=>4,'playerId'=>$line[5],'player'=>'Игрок','club'=>$a,'side'=>'home']];
 $l['first']['cards']=[['minute'=>5,'color'=>'red','playerId'=>$line[6],'player'=>'Игрок','club'=>$a]];
 $l['first']['hg']=1;$l['first']['ag']=0;
 $v=['event'=>$w['event']['id']];kf_live_tick($w,1010);kf_pause_match($w,'1',$v,1010,false);
 $frozen=kf_live_public($l);kf_live_tick($w,1026);
 $ok($frozen===kf_live_public($l)&&$l['minute']===18&&$w['event']['matches'][1]['live']['phase']==='half','independent pause timer');
 $reject=static function($uid,$payload,$time,$resume)use(&$w){try{kf_pause_match($w,$uid,$payload,$time,$resume);}catch(DomainException $ex){return;}throw new RuntimeException('invalid pause accepted');};
 $resume=$v+['pauseAt'=>1010,'style'=>'attack'];$reject('2',$resume,1026,true);$reject('1',$v,1026,false);$reject('999',$v,1026,false);
 $reserves=array_values(array_filter(kf_roster($w,$a),fn($p)=>$p['position']!=='ВРТ'&&!in_array($p['id'],$line,true)));
 $invalid=$line;$invalid[6]=$reserves[0]['id'];$reject('1',$resume+['lineup'=>$invalid],1026,true);
 $changed=$line;$changed[4]=$reserves[0]['id'];kf_pause_match($w,'1',$resume+['lineup'=>$changed],1026,true);
 $ok($l['end']===1086&&$l['lineups'][$a]===$changed&&$l['adjusted'][$a]['moves'][0]['minute']===18,'applied first-half substitution');
 $new=kf_live_public($l);$ok($new['goals']===$frozen['goals']&&$new['cards']===$frozen['cards'],'no rollback of score and cards');
 foreach(array_merge($l['first']['goals'],$l['first']['cards']) as $row)if($row['minute']>18)$ok(!in_array($row['playerId'],[$line[4],$line[6]],true),'departed and red players cannot produce new events');
 $reject('1',$v,1028,false);kf_live_tick($w,1042);
 try{kf_live_adjust($w,'1',$v+['style'=>'balanced','lineup'=>$line],1042);throw new RuntimeException('subbed player returned');}catch(DomainException $ex){}
 kf_live_tick($w,1065);$ok($l['phase']==='second','second half starts after delay');
 kf_pause_match($w,'2',$v,1065,false);$timeout=unserialize(serialize($w));kf_live_tick($timeout,1100);
 $ok(empty($timeout['event']['matches'][0]['live']['pause'])&&$timeout['event']['matches'][0]['live']['end']===1116,'server expiry capped at 30s');
 $away=$l['lineups'][$b];$bench=array_values(array_filter(kf_roster($w,$b),fn($p)=>$p['position']!=='ВРТ'&&!in_array($p['id'],$away,true)));
 $red=array_column(array_filter(kf_live_public($l)['cards'],fn($c)=>$c['color']==='red'),'playerId');
 foreach($away as $i=>$pid)if($i>0&&!in_array($pid,$red,true)){$away[$i]=$bench[0]['id'];break;}
 kf_pause_match($w,'2',$v+['pauseAt'=>1065,'lineup'=>$away,'style'=>'defense'],1071,true);
 $ok($l['lineups'][$b]===$away&&$l['end']===1092,'second half change');
 kf_live_tick($w,1093);$ok($w['event']['complete']&&isset($m['report']['bestPlayer']),'completed with award');
 $before=serialize($w);kf_live_tick($w,1200);$ok(serialize($w)===$before,'no duplicate conclusion');
 echo "PASS pause ownership and expiry, simultaneous matches, both halves, red cards, preserved events and no duplicate completion\n";
}
kf_test_live_pause();
function kf_test_development_rewards():void{
 $ok=static function($v,$msg){if(!$v)throw new RuntimeException($msg);};
 $w=kf_init('development-210');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';$away='kf-5-02';kf_claim($w,'1',$id);
 $w['calendar']['day']=7;
 $w['freeTeamTraining'][$id]['main']=['day'=>2,'key'=>'earlier','used'=>false];
 foreach([true,false] as $y){
  kf_calendar_training($w,$id,$y,'a');kf_calendar_training($w,$id,$y,'a');
  kf_calendar_training($w,$id,$y,'b');
 }
 $w['calendar']['day']=15;
 $ok(kf_training_public($w,$id)['saved']===['main'=>3,'youth'=>2],'saved credits including v209');
 $w['inventory'][$id]['training']=['team-session'=>2,'player-stamina'=>3];
 kf_training($w,$id,['scope'=>'team','skill'=>'session','payment'=>'free']);
 $ok(kf_free_sessions($w,$id,'main')===2&&kf_free_sessions($w,$id,'youth')===2&&kf_training_inventory($w,$id)['team-session']===2,'individual team stock');
 $w['clubs'][$id]['president']=true;$w['clubs'][$id]['clubManager']=['enabled'=>true,'tier'=>'green'];
 kf_staff_prepare($w,$id,true,null,'manager-prep');$ok(kf_free_sessions($w,$id,'youth')===2,'manager does not consume U19 credit');
 $w['clubs'][$id]['coaches']['youth']=['enabled'=>true,'tier'=>'green'];
 kf_staff_prepare($w,$id,true,null,'first-prep');kf_staff_prepare($w,$id,true,null,'first-prep');
 $ok(kf_free_sessions($w,$id,'youth')===1,'youth coach spends one credit once');
 $w['fatigue']=[];kf_use_youth_reserve($w);kf_use_youth_reserve($w);
 $ok(kf_free_sessions($w,$id,'youth')===0&&kf_free_sessions($w,$id,'main')===2,'rest day consumes previous U19 credits only');
 $w['clubs'][$id]['coaches']['keeper']=['enabled'=>true,'tier'=>'green'];
 $ps=kf_roster($w,$id);$ps[0]['skills']['keeping']=19;$ps[1]['skills']['keeping']=21;kf_save_roster($w,$id,$ps);
 $w['injuries'][$id]=[];$before=kf_roster($w,$id);
 kf_keeper_prepare($w,$id,false,'no-stock');$ok(kf_roster($w,$id)===$before,'keeper does not train without a course');
 $w['inventory'][$id]['training']['player-keeping']=1;kf_keeper_prepare($w,$id,false,'with-stock');kf_keeper_prepare($w,$id,false,'with-stock');
 $inv=kf_training_inventory($w,$id);$ok($inv['player-keeping']===0&&$inv['player-stamina']===3&&$inv['team-session']===2&&kf_roster($w,$id)[0]['skills']['keeping']===20,'one keeper, one specialist session');
 foreach([false,true] as $youth){
  $ps=$youth?kf_youth_roster($w,$id):kf_roster($w,$id);$p=$ps[5];$p['skills']['keeping']=99;$ps[5]=$p;kf_save_roster($w,$id,$ps,$youth);
  $other=$youth?kf_youth_roster($w,$away):kf_roster($w,$away);
  $m=['home'=>$id,'away'=>$away,'winner'=>$id,'hg'=>3,'ag'=>0,'report'=>['goals'=>array_fill(0,3,['playerId'=>$p['id']]),'lineups'=>[$id=>array_column(array_slice($ps,0,11),'id'),$away=>array_column(array_slice($other,0,11),'id')]]];
  kf_award_match_player($w,$m,'award-'.(int)$youth,$youth);
  $after=($youth?kf_youth_roster($w,$id):kf_roster($w,$id))[5];
  $ok($m['report']['bestPlayer']['playerId']===$p['id'],'scorer receives award');
  foreach(KF_TRAIN_SKILLS as $skill)$ok($after['skills'][$skill]===min(99,$p['skills'][$skill]+1),'skill increased or capped');
  $before=serialize($w);kf_award_match_player($w,$m,'award-'.(int)$youth,$youth);$ok(serialize($w)===$before,'one award');
 }
 $w['clubs'][$id]['president']=false;$w['clubs'][$id]['profession']='coach';kf_manager_ensure($w,'1');kf_contract($w,'1',$id);
 $w['managers']['1']['contract']['target']=2;$w['managers']['1']['contract']['salary']=50;
 $w['employees'][$id]['manager']=['role'=>'manager','uid'=>'2','salaryKC'=>20,'target'=>3,'endSeason'=>3,'login'=>'staff'];
 kf_manager_ensure($w,'2');kf_contract($w,'2',$id);
 $w['round']=30;$tables=[5=>[['id'=>$away],['id'=>$id]]];$old=kf_balance($w,$id);
 $miss=$w;$miss['managers']['1']['contract']['target']=1;$miss['employees'][$id]['manager']['target']=1;
 kf_manager_season_end($miss,$tables);$miss['season']++;kf_manager_next_contracts($miss);
 $ok(kf_balance($miss,$id)===$old&&empty($miss['seasonFunding']),'missed goal no funding');
 kf_manager_season_end($w,$tables);kf_manager_season_end($w,$tables);$w['season']++;$w['round']=0;kf_manager_next_contracts($w);
 $ok($w['managers']['1']['contract']['salary']===55&&$w['employees'][$id]['manager']['salaryKC']===22,'salary raises');
 $ok(kf_balance($w,$id)===$old+1100&&$w['clubFinance'][$id]['income']['funding']===1100,'single club funding for two contracts');
 $before=serialize($w);kf_manager_next_contracts($w);$ok(serialize($w)===$before,'renewal and money not duplicated');
 echo "PASS saved sessions per squad, U19 auto coaching, keeper stock, match awards, season pay and funding\n";
}
kf_test_development_rewards();

function kf_test_suspensions(): void {
 $ok=static function(bool $value,string $label){if(!$value)throw new RuntimeException('discipline: '.$label);};
 $w=kf_init('discipline-220');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';$b='kf-5-02';kf_claim($w,'1',$a);
 $line=kf_live_line($w,$a);$pid=$line[4];$ps=kf_roster($w,$a);$by=array_column($ps,null,'id');$j=kf_youth_roster($w,$a)[3];
 $y=['club'=>$a,'playerId'=>$pid,'player'=>$by[$pid]['name'],'color'=>'yellow','minute'=>13];
 $r=['color'=>'red','minute'=>72]+$y;
 $game=fn($id,$cards)=>['id'=>$id,'label'=>'Тест','type'=>'league','matches'=>[['home'=>$a,'away'=>$b,'hg'=>0,'ag'=>0,'winner'=>null,'report'=>['cards'=>$cards]]]];
 $e=$game('s1-e1',[$y]);$legacy=$w;unset($legacy['cardCarry']);$legacy['results']=[$e,$e,$game('s1-e2',[$r]),['friendly'=>true]+$game('s1-e3',[$y])];
 $ok(kf_initial_cautions($legacy)&&!kf_initial_cautions($legacy)&&$legacy['cardCarry']===[$pid=>1]&&!kf_suspended($legacy,$pid),'migrate once, no retrospective bans');
 kf_set_tactics($w,$a,['lineup'=>$line,'formation'=>'4-4-2','style'=>'balanced']);
 kf_discipline_finish($w,$e);kf_discipline_finish($w,$e);
 $ok($w['cardCarry'][$pid]===1&&!kf_suspended($w,$pid),'one caution counted once');
 $e=$game('s1-e2',[$y]);kf_discipline_finish($w,$e);kf_discipline_finish($w,$e);
 $ok(!isset($w['cardCarry'][$pid])&&$w['cardBans'][$pid]==='pair','second game, one suspension');
 $next=kf_live_line($w,$a);
 $ok(count($next)===11&&count(array_intersect($line,$next))===10&&!in_array($pid,$next,true),'replace suspended starter only');
 $rejected=false;
 try{kf_set_tactics($w,$a,['lineup'=>$line,'formation'=>'4-4-2','style'=>'balanced']);}catch(DomainException $ex){$rejected=str_contains($ex->getMessage(),'Дисквалифи');}
 $ok($rejected,'cannot save suspended player');
 $live=$w;kf_start($live,['type'=>'league','label'=>'Проверка','pairs'=>[[$a,$b]],'byes'=>[]],1000);
 $match=&$live['event']['matches'][0];kf_start_live($live,$match,1000);$bad=$match['live']['lineups'][$a];
 $ok(!in_array($pid,$bad,true),'live match auto lineup');$bad[4]=$pid;$rejected=false;
 try{kf_live_adjust($live,'1',['event'=>$live['event']['id'],'style'=>'balanced','lineup'=>$bad],$match['live']['halfAt']);}catch(DomainException $ex){$rejected=str_contains($ex->getMessage(),'Дисквалифи');}
 $ok($rejected,'no ban bypass at halftime');unset($match);
 $e=['friendly'=>true]+$game('friendly',[$r]);kf_discipline_finish($w,$e);
 $ok($w['cardBans'][$pid]==='pair','friendly does not consume ban');
 $e=$game('u19-1',[['playerId'=>$j['id'],'player'=>$j['name']]+$r]);kf_apply_match_discipline($w,$e['matches'][0],$e['id'],true);
 $ok(kf_suspended($w,$pid)&&$w['cardBans'][$j['id']]==='red','separate U19 ban');
 $e=$game('s1-e3',[]);kf_discipline_finish($w,$e);
 $ok(!kf_suspended($w,$pid)&&in_array($pid,kf_live_line($w,$a),true)&&kf_suspended($w,$j['id']),'eligible after exactly one match');
 $e=$game('s1-e4',[$r]);kf_discipline_finish($w,$e);$ok($w['cardBans'][$pid]==='red','straight red');
 $e=$game('s1-e5',[]);kf_discipline_finish($w,$e);
 $e=$game('s1-e6',[$y,['minute'=>65]+$y]);kf_discipline_finish($w,$e);
 $ok($w['cardBans'][$pid]==='second'&&count($e['matches'][0]['report']['cards'])===3&&!isset($w['cardCarry'][$pid]),'two cautions in one match, one red');
 $move=$w;$junior=kf_youth_roster($move,$a);$junior[]=$by[$pid];kf_save_roster($move,$a,$junior,true);
 kf_save_roster($move,$a,array_filter($ps,fn($p)=>$p['id']!==$pid));$e=$game('s1-e7',[]);kf_discipline_finish($move,$e);
 $ok(kf_suspended($move,$pid),'suspension follows player');$e=$game('u19-2',[]);kf_apply_match_discipline($move,$e['matches'][0],$e['id'],true);
 $ok(!kf_suspended($move,$pid)&&!kf_suspended($move,$j['id']),'served with current squad');
 $e=$game('s1-e7',[]);kf_discipline_finish($w,$e);$ok(!kf_suspended($w,$pid),'no double punishment');
 $l=['minute'=>12,'phase'=>'first','secondAt'=>2000,'lineups'=>[],'first'=>['cards'=>[],'goals'=>[],'warnings'=>[$y]]];
 $ok(!kf_live_public($l)['warnings'],'no future referee events');$l['minute']=13;
 $ok(count(kf_live_public($l)['warnings'])===1&&!kf_live_public($l)['cards'],'warning is not a card');
 $rates=[];
 foreach([0,15,95] as $n){
  $t=$w;kf_save_roster($t,$a,array_map(fn($p)=>['aggression'=>$n]+$p,$ps));$yellow=$red=$oral=0;
  for($i=0;$i<240;$i++){
   $cards=kf_match_cards($t,['id'=>'sample-'.$i],['home'=>$a,'away'=>$b],[$a=>$line,$b=>[]],0,90,[],$warnings);
   $oral+=count($warnings);foreach($cards as $c)if($c['color']==='yellow')$yellow++;else $red++;
  }
  $rates[$n]=[$oral,$yellow,$red];
 }
 $ok($rates[0]===[0,0,0]&&$rates[15][0]>$rates[15][1]&&$rates[95][1]>$rates[15][1]&&$rates[95][2]>$rates[15][2]&&$rates[95][1]>$rates[95][0],'aggression changes frequency and severity');
 echo "PASS one-match suspensions, warnings, transfer, AI eligibility and aggression ".json_encode($rates)."\n";
}
kf_test_suspensions();


