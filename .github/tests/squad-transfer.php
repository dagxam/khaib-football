<?php
declare(strict_types=1);
if(!defined('KF_WORLD_TEST'))define('KF_WORLD_TEST',true);
require_once __DIR__.'/../../public/api/world.php';
function kf_test_squad_move(): void {
 $check=static function(bool $v,string $why){if(!$v)throw new RuntimeException('Squad move: '.$why);};
 $w=kf_init('academy-roundtrip');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';$uid='7126';kf_claim($w,$uid,$id);
 $w['clubs'][$id]['profession']='coach';
 $ps=kf_youth_roster($w,$id);$p=$ps[0];$p['age']=19;$pid=$p['id'];$p['scoutContract']=['seasons'=>3,'untilSeason'=>$w['season']+3];
 $ps[0]=$p;kf_save_roster($w,$id,$ps,true);
 $line=array_column(array_map(fn($i)=>$ps[$i],[0,3,4,5,6,11,12,13,14,19,20]),'id');
 $w['youthTactics'][$id]=['formation'=>'4-4-2','lineup'=>$line,'style'=>'defense'];
 $w['tactics'][$id]=['formation'=>'4-4-2','lineup'=>kf_live_line($w,$id),'style'=>'attack'];
 $cfg=$w['tactics'][$id];$w['playerAccounts'][$pid]=['funds'=>113];$w['fatigue'][$pid]=38;
 $cash=kf_balance($w,$id);$payload=['player'=>$pid,'club'=>$id];
 kf_employee_guard($w,$id,$uid,'youth-promote',$payload);kf_youth_promote($w,$id,$payload);
 $w=json_decode(json_encode($w,JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR);
 $dev=kf_public($w,$uid)['development'];$first=array_column($dev['main'],null,'id');
 $check(count($first)===24&&count($dev['youth'])===22&&!in_array($pid,array_column($dev['youth'],'id'),true)&&$first[$pid]['skills']===$p['skills'],'saved promotion');
 $check(count(array_unique(array_column($dev['main'],'number')))===24&&$dev['tactics']===$cfg,'unique numbers and unchanged destination XI');
 $new=$dev['youthTactics']['lineup'];
 $check(count(array_unique($new))===11&&!in_array($pid,$new,true)&&array_slice($new,1)===array_slice($line,1),'one starter replaced');
 $expect=static function($copy,$pid,$toYouth=true)use($id,$check){
  $old=$copy;try{kf_squad_move($copy,$id,['player'=>$pid],$toYouth);}catch(DomainException $e){$check($copy===$old,'atomic rejection');return;}
  throw new RuntimeException('Expected blocked move');
 };
 $expect($w,$pid,false);$expect($w,'foreign-player');
 $copy=$w;$copy['rosterOverrides'][$id][23]['age']=20;$expect($copy,$pid);
 $copy=$w;$copy['playerLoans'][$pid]=['from'=>'kf-5-02','to'=>$id];$expect($copy,$pid);
 $copy=$w;$copy['outgoingListings'][]=['status'=>'open','player'=>$p];$expect($copy,$pid);
 $copy=$w;$copy['event']=['matches'=>[['hg'=>null,'live'=>[],'home'=>$id,'away'=>'kf-5-02']]];$expect($copy,$pid);
 $copy=$w;$copy['youthOverrides'][$id]=array_slice(array_merge($dev['youth'],$dev['youth']),0,30);$expect($copy,$pid);
 $copy=$w;$copy['rosterOverrides'][$id]=array_slice($copy['rosterOverrides'][$id],6);$expect($copy,$pid);
 $w['injuries'][$id][$pid]=['until'=>kf_clock($w)+2,'severity'=>'light'];
 kf_employee_guard($w,$id,$uid,'youth-return',$payload);kf_squad_move($w,$id,$payload,true);
 $dev=kf_public($w,$uid)['development'];$back=array_column($dev['youth'],null,'id')[$pid];
 $check(count($dev['main'])===23&&count($dev['youth'])===23&&!in_array($pid,array_column($dev['main'],'id'),true),'saved return');
 $check($back['scoutContract']===$p['scoutContract']&&$back['skills']===$p['skills']&&$back['fatigue']===38&&isset($dev['injuries'][$pid]),'identity, injury, contract and fatigue');
 $check(kf_balance($w,$id)===$cash&&$dev['discipline']['players'][$pid]['funds']===113,'balances unchanged');
 $expect($w,$pid);
 echo "PASS senior and U19 round trip, eligibility, uniqueness, persisted starters and player state\n";
}
kf_test_squad_move();
