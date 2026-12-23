<?php
define('KF_WORLD_TEST',true);require __DIR__.'/../../public/api/world.php';
function ck($v,$m){if(!$v)throw new RuntimeException($m);}
$w=kf_init('store-test');kf_store_init($w);$id=array_key_first($w['clubs']);$other=array_keys($w['clubs'])[1];kf_claim($w,'1',$id);$start=kf_balance($w,$id);kf_deliver($w,$id,'logo-service');ck(kf_balance($w,$id)===$start-300,'debit');kf_crest_change($w,$id,['mode'=>'standard','color'=>'#112233']);ck($w['inventory'][$id]['logos']===0,'consume');try{kf_crest_change($w,$id,['mode'=>'standard','color'=>'#445566']);throw new RuntimeException('unpaid change');}catch(DomainException $e){}kf_admin_change($w,['op'=>'money','club'=>$id,'amount'=>1500]);$b=kf_balance($w,$id);kf_admin_change($w,['op'=>'grant','club'=>$id,'product'=>'kit-classic']);ck(kf_balance($w,$id)===$b,'free admin grant');kf_admin_change($w,['op'=>'division','level'=>1,'name'=>'Элита']);ck(kf_store_public($w,'1')['divisionNames'][1]==='Элита','shared name');kf_admin_change($w,['op'=>'club','club'=>$other,'name'=>'Тест клуб']);$product=kf_shop_item(['type'=>'player','name'=>'Тест игрок','description'=>'Игрок','price'=>100,'position'=>'НАП','rating'=>80,'potential'=>90,'age'=>22]);$w['shop'][$product['id']]=$product;kf_deliver($w,$id,$product['id']);ck(count(kf_roster($w,$id))===24,'player delivered');ck($w['shop'][$product['id']]['stock']===0,'stock');ck(kf_store_public($w,'2')['wallet']===null,'private wallet');$old=$w;$w['shopVersion']=1;unset($w['shop']['club-name-service'],$w['shop']['manager-avatar-service'],$w['shop']['manager-initials-service']);ck(kf_store_init($w),'migration');ck($w['wallets']===$old['wallets'],'migration wallet');ck($w['shop']['kit-classic']===$old['shop']['kit-classic'],'migration products');$b=kf_balance($w,$id);kf_deliver($w,$id,'club-name-service');ck(kf_balance($w,$id)===$b-150,'rename purchase');kf_apply_service($w,$id,['type'=>'rename','name'=>'Новый клуб']);ck($w['clubs'][$id]['name']==='Новый клуб','rename applied');try{kf_apply_service($w,$id,['type'=>'rename','name'=>'Без оплаты']);throw new RuntimeException('unpaid rename');}catch(DomainException $e){}kf_admin_change($w,['op'=>'grant','club'=>$id,'product'=>'manager-initials-service']);kf_apply_service($w,$id,['type'=>'initials','initials'=>'А. Х.']);ck($w['clubs'][$id]['managerInitials']==='А. Х.','initials');ck(kf_balance($w,$id)===$b-150,'no second charge');echo "PASS authoritative store, logo entitlement, admin grants, club names and player stock\n";

$w=kf_init('kit-service');kf_store_init($w);$id=array_key_first($w['clubs']);kf_claim($w,'1',$id);$design=['type'=>'kit','home'=>['primary'=>'#112233','secondary'=>'#ffcc00','pattern'=>'stripe'],'away'=>['primary'=>'#ffcc00','secondary'=>'#112233','pattern'=>'sash']];
try{kf_apply_service($w,$id,$design);throw new RuntimeException('unpaid kit');}catch(DomainException $e){}
$b=kf_balance($w,$id);kf_deliver($w,$id,'kit-classic');ck(kf_classic_uses($w['inventory'][$id])===1,'kit token');$before=$w;try{kf_apply_service($w,$id,array_replace($design,['away'=>['primary'=>'invalid','secondary'=>'#112233','pattern'=>'sash']]));throw new RuntimeException('invalid kit');}catch(DomainException $e){}ck($w===$before,'invalid design does not consume');kf_apply_service($w,$id,$design);ck(kf_classic_uses($w['inventory'][$id])===0&&$w['clubs'][$id]['kits']['away']===$design['away'],'both kits saved and consumed');try{kf_apply_service($w,$id,$design);throw new RuntimeException('second unpaid kit');}catch(DomainException $e){}kf_deliver($w,$id,'kit-classic');ck(kf_classic_uses($w['inventory'][$id])===1&&kf_balance($w,$id)===$b-300,'repeat classic purchase');ck(kf_classic_uses(['kits'=>['kit-classic'=>[]]])===1,'legacy purchased kit entitlement');echo "PASS Classic home and away designs, validation, consumption and repeat purchase\n";

$w=kf_init('president-test');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'801',$id);ck(!kf_is_president($w,$id),'claim manager');$w['wallets'][$id]=10000;$before=$w;try{kf_deliver($w,$id,'club-manager-red');throw new RuntimeException('manager hired staff');}catch(DomainException $e){}ck($w===$before,'unauthorized hire unchanged');kf_become_president($w,$id,['price'=>kf_president_price($w)]);ck(kf_is_president($w,$id)&&kf_balance($w,$id)===8000,'president purchase');kf_deliver($w,$id,'club-manager-platinum');ck($w['clubs'][$id]['clubManager']['enabled']===true,'staff hired');kf_staff_prepare($w,$id,false,'kf-5-02','test');ck(empty($w['tactics'][$id]['lineup']),'manager does not pick tactics without a coaching appointment');$before=$w;kf_staff_prepare($w,$id,false,'kf-5-02','test');ck($w===$before,'staff once per key');kf_staff_toggle($w,$id,['enabled'=>false]);$before=$w;kf_staff_prepare($w,$id,false,null,'test2');ck($w===$before,'disabled staff does nothing');kf_found_shared($w,'802',['club'=>'kf-5-02','name'=>'Президент Тест','city'=>'Тест','color'=>'#123456']);ck(kf_is_president($w,'kf-5-02'),'founder is president');kf_release_manager($w,'801',false);ck(!kf_is_president($w,$id)&&!isset($w['clubs'][$id]['clubManager']),'release clears presidency');echo "PASS president ownership, paid promotion, staff authorization and automation\n";

$w=kf_init('staff-approval-test');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'901',$id);$w['wallets'][$id]=10000;kf_become_president($w,$id,['price'=>kf_president_price($w)]);kf_deliver($w,$id,'club-manager-platinum');$before=kf_balance($w,$id);$price=kf_training_catalog($w)['team-session']['price'];kf_staff_request_add($w,$id,'training',['scope'=>'team','skill'=>'session','youth'=>false],'Тренировка',$price,'Тест');$q=array_key_first($w['staffRequests'][$id]);ck(kf_balance($w,$id)===$before,'proposal no charge');kf_staff_request_reply($w,$id,['id'=>$q,'accept'=>true]);ck($w['staffRequests'][$id][$q]['status']==='approved'&&kf_balance($w,$id)===$before-$price,'approved training charged exactly once');try{kf_staff_request_reply($w,$id,['id'=>$q,'accept'=>true]);throw new RuntimeException('duplicate approval');}catch(DomainException $e){}ck(kf_balance($w,$id)===$before-$price,'duplicate no charge');$p=array_values(array_filter(kf_roster($w,$id),fn($p)=>kf_can_sell(kf_roster($w,$id),$p)&&!kf_injured($w,$id,$p['id'])))[0];$price=kf_human_listing_price($w,['player'=>$p,'mode'=>'sale','term'=>10]);kf_staff_request_add($w,$id,'sell',['player'=>$p['id']],$p['name'],$price,'Тест');$q=array_key_last($w['staffRequests'][$id]);kf_staff_request_reply($w,$id,['id'=>$q,'accept'=>false]);ck(empty($w['outgoingListings'])&&$w['staffRequests'][$id][$q]['status']==='declined','decline does not list');ck(kf_store_public($w,'other')['staffRequests']===[],'private approvals');echo "PASS staff approvals, consent, single charge and privacy\n";

kf_staff_request_add($w,$id,'buy',['player'=>'not-available','mode'=>'world'],'Тест покупки',100,'Тест');$q=array_key_last($w['staffRequests'][$id]);$w['staffRequests'][$id][$q]['expires']=kf_clock($w);$w['clubs'][$id]['clubManager']['enabled']=false;kf_staff_request_tick($w);ck($w['staffRequests'][$id][$q]['status']==='expired','expired status persisted');echo "PASS staff request expiration\\n";

$w=kf_init('coaching-test');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'701',$id);$w['wallets'][$id]=15000;ck(!kf_sport_staff($w,$id,false),'manual without coach');kf_deliver($w,$id,'coach-main-red');ck(kf_sport_staff($w,$id,false)['source']==='coach','manager can hire coach');kf_deliver($w,$id,'coach-main-platinum');kf_deliver($w,$id,'coach-youth-green');ck(kf_sport_staff($w,$id,true)['source']==='coach','separate youth coach');try{kf_staff_task_set($w,$id,['role'=>'main','task'=>'attack']);throw new RuntimeException('manager assigned president task');}catch(DomainException $e){}kf_become_president($w,$id,['price'=>kf_president_price($w)]);kf_deliver($w,$id,'club-manager-red');kf_staff_task_set($w,$id,['role'=>'main','task'=>'defense']);kf_staff_task_set($w,$id,['role'=>'manager','task'=>'budget']);kf_tactic_policy_save($w,$id,false,false);kf_staff_prepare($w,$id,false,'kf-5-02','coach-test');ck($w['tactics'][$id]['style']==='defense'&&count($w['tactics'][$id]['lineup'])===11,'coach follows task');ck(isset($w['clubs'][$id]['coaches']['main']['report'])&&!isset($w['clubs'][$id]['clubManager']['report']),'coach takes priority');kf_coach_toggle($w,$id,['team'=>'main','enabled'=>false]);ck(!kf_sport_staff($w,$id,false),'disabled coach manual');unset($w['clubs'][$id]['coaches']['main']);ck(!kf_sport_staff($w,$id,false),'no manager fallback to automatic coaching');$price=$w['shop']['coach-main-standard']['price'];kf_staff_request_add($w,$id,'hire-main',['product'=>'coach-main-standard'],'Тренер',$price,'Тест');$key=array_key_last($w['staffRequests'][$id]);$balance=kf_balance($w,$id);kf_staff_request_reply($w,$id,['id'=>$key,'accept'=>true]);ck($w['staffRequests'][$id][$key]['status']==='approved'&&kf_balance($w,$id)===$balance-$price,'approved coach hire');echo "PASS coaches, owner permissions, delegation, tasks and approved hiring\n";

$session=['uid'=>'42','csrf'=>str_repeat('a',64)];ck(kf_member_session_valid($session,1000)&&$session['issuedAt']===1000,'legacy session adopts issue time');ck(kf_member_session_valid($session,1000+604799),'session valid until expiry');ck(!kf_member_session_valid($session,1000+604800)&&$session===[],'expired session cleared');$session=['uid'=>'42','csrf'=>'invalid'];ck(!kf_member_session_valid($session,1000)&&$session===[],'malformed session rejected');
$w=kf_init('approval-security');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';$b='kf-5-02';kf_claim($w,'901',$a);kf_claim($w,'902',$b);foreach([$a,$b] as $id){$w['wallets'][$id]=10000;kf_become_president($w,$id,['price'=>kf_president_price($w)]);}
$price=kf_training_catalog($w)['team-session']['price'];kf_staff_request_add($w,$a,'training',['scope'=>'team','skill'=>'session','youth'=>false],'Тренировка',$price,'Тест');$key=array_key_first($w['staffRequests'][$a]);$before=$w;try{kf_staff_request_reply($w,$b,['id'=>$key,'accept'=>true]);throw new RuntimeException('foreign approval');}catch(DomainException $e){}ck($w===$before,'cross-club approval rejected without mutations');
try{kf_staff_task_set($w,$a,['role'=>'main','task'=>'unknown']);throw new RuntimeException('invalid task');}catch(DomainException $e){}ck($w===$before,'invalid task does not mutate world');
$balance=kf_balance($w,$a);$w['economy']['trainingPrices']['team-session']=$price+1;kf_staff_request_reply($w,$a,['id'=>$key,'accept'=>true]);ck($w['staffRequests'][$a][$key]['status']==='failed'&&kf_balance($w,$a)===$balance,'changed quote never charged');
echo "PASS session expiry, cross-club authorization and immutable approved price\n";

$w=kf_init('admin-debit-test');kf_store_init($w);$id='kf-5-01';$other='kf-5-02';$start=kf_balance($w,$id);$otherBalance=kf_balance($w,$other);$v=['op'=>'money-remove','club'=>$id,'amount'=>250,'reason'=>'Коррекция начисления','expectedBalance'=>$start];kf_admin_change($w,$v);ck(kf_balance($w,$id)===$start-250&&kf_balance($w,$other)===$otherBalance,'admin debit correct club');$audit=end($w['audit']);ck($audit['type']==='admin-money-remove'&&$audit['amount']===-250&&strpos($audit['detail'],$v['reason'])!==false,'admin debit audited');$before=$w;foreach([$v,array_replace($v,['amount'=>0,'expectedBalance'=>$start-250]),array_replace($v,['amount'=>-1,'expectedBalance'=>$start-250]),array_replace($v,['amount'=>$start,'expectedBalance'=>$start-250]),array_replace($v,['amount'=>1,'reason'=>'','expectedBalance'=>$start-250]),array_replace($v,['amount'=>'1','expectedBalance'=>$start-250])] as $bad){try{kf_admin_change($w,$bad);throw new RuntimeException('invalid debit allowed');}catch(DomainException $e){}ck($w===$before,'rejected debit unchanged');}kf_admin_change($w,array_replace($v,['amount'=>$start-250,'expectedBalance'=>$start-250]));ck(kf_balance($w,$id)===0,'full debit allowed');kf_admin_change($w,['op'=>'money','club'=>$id,'amount'=>100]);ck(kf_balance($w,$id)===100,'credit remains working');echo "PASS admin KC debits, stale balance, invalid amounts, audit and credits\n";

$w=kf_init('delayed-contracts');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'951',$id);$w['wallets'][$id]=10000;$b=kf_balance($w,$id);$staffPrice=$w['shop']['coach-main-standard']['price'];$key=kf_contract_request($w,$id,'purchase',['product'=>'coach-main-standard','expectedPrice'=>$staffPrice]);ck(kf_balance($w,$id)===$b&&!isset($w['clubs'][$id]['coaches']['main']),'no charge or hire during talks');$before=$w;try{kf_contract_sign($w,$id,['id'=>$key,'accept'=>true]);throw new RuntimeException('early signature');}catch(DomainException $e){}ck($w===$before,'early signature unchanged');try{kf_contract_request($w,$id,'purchase',['product'=>'coach-main-standard','expectedPrice'=>$staffPrice]);throw new RuntimeException('duplicate hire');}catch(DomainException $e){}$w['calendar']['day']=$w['pendingContracts'][$id][$key]['due'];kf_contract_tick($w);ck($w['pendingContracts'][$id][$key]['status']==='ready','contract ready on calendar');$mail=array_column($w['managers']['951']['mail'],null,'id');ck($mail['contract-start-'.$key]['read']===true&&$mail['contract-ready-'.$key]['read']===false,'ready contract replaces the negotiation notice');kf_contract_sign($w,$id,['id'=>$key,'accept'=>true]);ck(kf_balance($w,$id)===$b-$staffPrice&&$w['clubs'][$id]['coaches']['main']['tier']==='gold','signed coach active');$mail=array_column($w['managers']['951']['mail'],null,'id');ck($mail['contract-ready-'.$key]['read']===true&&$mail['contract-signed-'.$key]['read']===true,'signature archives the decision and receipt');try{kf_contract_sign($w,$id,['id'=>$key,'accept'=>true]);throw new RuntimeException('duplicate signature');}catch(DomainException $e){}ck(kf_balance($w,$id)===$b-$staffPrice,'single charge');$key=kf_contract_request($w,$id,'medical',['staff'=>KF_DOCTOR,'mode'=>'hire']);kf_contract_sign($w,$id,['id'=>$key,'accept'=>false]);ck(!kf_has_doctor($w['medicalStaff'][$id]??[])&&kf_balance($w,$id)===$b-$staffPrice,'cancelled medical contract no charge');echo "PASS delayed contract timing, signatures, cancellation and duplicate protection\n";

$key=kf_contract_request($w,$id,'medical',['staff'=>KF_DOCTOR,'mode'=>'hire']);$other='kf-5-02';kf_claim($w,'952',$other);$before=$w;try{kf_contract_sign($w,$other,['id'=>$key,'accept'=>true]);throw new RuntimeException('foreign contract');}catch(DomainException $e){}ck($w===$before,'foreign contract rejected');$w['calendar']['day']=$w['pendingContracts'][$id][$key]['due'];kf_contract_tick($w);$w['economy'][KF_DOCTOR]=kf_economy($w)[KF_DOCTOR]+10;$b=kf_balance($w,$id);kf_contract_sign($w,$id,['id'=>$key,'accept'=>true]);ck($w['pendingContracts'][$id][$key]['status']==='failed'&&kf_balance($w,$id)===$b&&!kf_has_doctor($w['medicalStaff'][$id]??[]),'price change invalidates signature');echo "PASS foreign contract and stale medical price\n";

$w=kf_init('career-roles-test');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_career_claim($w,'981',$id);ck(kf_profession($w,$id)==='coach','new career coach');$before=$w;try{kf_career_guard($w,$id,'purchase',[]);throw new RuntimeException('coach purchase');}catch(DomainException $e){}try{kf_become_president($w,$id,['price'=>kf_president_price($w)]);throw new RuntimeException('coach presidency');}catch(DomainException $e){}ck($w===$before,'coach permissions');$w['managers']['981']['xp']=200;$w['managers']['981']['careerWins'][$id]=5;kf_career_offer($w,'981',$id);ck(isset($w['managers']['981']['promotion']),'promotion offered');kf_career_promotion($w,'981',$id);ck(kf_profession($w,$id)==='manager','promoted');$p=$w['shop']['coach-main-standard'];$list=kf_staff_candidates($w,$id,$p);ck(count($list)===2,'division candidate count');$w['wallets'][$id]=10000;$key=kf_contract_request($w,$id,'purchase',['product'=>$p['id'],'expectedPrice'=>$p['price'],'candidate'=>$list[1]['id']]);$w['calendar']['day']=$w['pendingContracts'][$id][$key]['due'];kf_contract_tick($w);kf_contract_sign($w,$id,['id'=>$key,'accept'=>true]);ck($w['clubs'][$id]['coaches']['main']['profile']===$list[1],'selected candidate preserved');ck(kf_career_rank(900)==='platinum','career tier');echo "PASS career professions, promotion, candidate contracts and authorization\n";

ck(count(array_unique(array_column($list,'country')))===count($list),'candidate countries distinct');$w['clubs'][$id]['profession']='coach';ck(kf_sport_staff($w,$id,false)===[],'human coach controls own tactics');echo "PASS distinct nationalities and human coach control\n";

$w=kf_init('multiplayer-employment');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'1001',$id);$w['wallets'][$id]=10000;kf_become_president($w,$id,['price'=>kf_president_price($w)]);foreach(['manager'=>'1002','coach'=>'1003'] as $role=>$uid){kf_employment_invite($w,$id,'1001',$uid,'test-'.$role,['role'=>$role,'salaryKC'=>20,'seasons'=>2,'target'=>8]);$key=array_key_last($w['employmentOffers']);kf_employment_reply($w,$uid,['id'=>$key,'accept'=>true]);ck(kf_mine($w,$uid)===$id&&kf_user_role($w,$id,$uid)===$role,'employee role');}ck($w['clubs'][$id]['owner']==='1001'&&count($w['employees'][$id])===2,'three separate roles');ck(!kf_store_public($w,'1002')['president']&&!kf_store_public($w,'1003')['president'],'employees not president');$before=$w;foreach([['1003','purchase'],['1002','staff-task'],['1002','contract-sign']] as [$u,$act]){try{kf_employee_guard($w,$id,$u,$act,[]);throw new RuntimeException('role bypass');}catch(DomainException $e){}ck($w===$before,'role denied');}
$manual=$w;
foreach([false,true] as $youth){
 $team=$youth?kf_youth_roster($manual,$id):kf_active_roster($manual,$id);
 $plan=['formation'=>'4-4-2','lineup'=>array_slice(array_column($team,'id'),0,11),'style'=>'attack','press'=>'high','tempo'=>'fast','youth'=>$youth];
 kf_employee_guard($manual,$id,'1002','tactics',$plan);
 kf_user_tactics($manual,$id,'1002',$plan);
 $plan['style']='balanced';kf_user_tactics($manual,$id,'1003',$plan);
 ck(kf_tactics_locked($manual,$id,$youth)&&$manual[$youth?'youthTactics':'tactics'][$id]['style']==='attack','manager can set tactics, coach can only propose');
 try{kf_tactic_control($manual,$id,'1003',['youth'=>$youth,'mode'=>'delegate']);throw new RuntimeException('coach unlocked manager tactics');}catch(DomainException $e){}
}
foreach(['player-position','reserve-move','youth-promote'] as $action){
 try{kf_employee_guard($manual,$id,'1003',$action,[]);throw new RuntimeException('coach changed a locked squad');}catch(DomainException $e){}
}
foreach([false,true] as $youth)kf_tactic_control($manual,$id,'1002',['mode'=>'delegate','youth'=>$youth]);
foreach(['player-position','reserve-move','youth-promote'] as $action)kf_employee_guard($manual,$id,'1003',$action,[]);
kf_user_tactics($manual,$id,'1003',$plan);
ck($manual['youthTactics'][$id]['style']==='balanced','delegated employee can save tactics');
echo "PASS hired manager tactical authority and coach lock enforcement\n";
$b=kf_balance($w,$id);kf_employee_propose($w,$id,'1002','medical',['staff'=>KF_DOCTOR,'mode'=>'hire']);ck(kf_balance($w,$id)===$b,'proposal no charge');$key=array_key_last($w['pendingContracts'][$id]);$w['calendar']['day']=$w['pendingContracts'][$id][$key]['due'];kf_contract_tick($w);kf_contract_sign($w,$id,['id'=>$key,'accept'=>true]);ck($w['medicalStaff'][$id]===[KF_DOCTOR],'president signs manager proposal');$b=kf_balance($w,$id);$event=['id'=>'employment-test','type'=>'league'];$match=['winner'=>$id];kf_employment_rewards($w,$id,$event,$match);ck(kf_balance($w,$id)===$b-40&&$w['managers']['1002']['wallet']===20*kf_economy($w)['salaryPerKC'],'wages funded by club');kf_employment_rewards($w,$id,$event,$match);ck(kf_balance($w,$id)===$b-40,'no double wages');kf_release_manager($w,'1003');ck(kf_mine($w,'1003')===null&&$w['clubs'][$id]['owner']==='1001'&&kf_mine($w,'1002')===$id,'employee leave independent');$w['wallets'][$id]=0;kf_bankruptcy($w,$id,'1001',['confirm'=>'BANKRUPTCY']);ck(kf_mine($w,'1001')===null&&kf_mine($w,'1002')===null&&!empty($w['clubs'][$id]['bankOwned'])&&count($w['clubs'])===80,'bankruptcy releases staff and keeps slots');try{kf_claim($w,'1004',$id);throw new RuntimeException('bankrupt claim');}catch(DomainException $e){}$old=$w['clubs'][$id]['name'];$w['last']=[];$w['season']++;kf_bank_legacy($w);ck(kf_auto_club($w,$id)&&$w['clubs'][$id]['name']===$old&&count($w['clubs'])===80,'bank management preserves club and calendar slots');echo "PASS multi-account employment, rights, wages, proposals, termination and bankruptcy\n";

$w=kf_init('employment-privacy');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'1101',$id);$w['wallets'][$id]=10000;kf_become_president($w,$id,['price'=>kf_president_price($w)]);foreach(['manager'=>'1102','coach'=>'1103'] as $role=>$uid){kf_employment_invite($w,$id,'1101',$uid,'employee-'.$role,['role'=>$role,'salaryKC'=>20,'seasons'=>1,'target'=>8]);$key=array_key_last($w['employmentOffers']);kf_employment_reply($w,$uid,['id'=>$key,'accept'=>true]);}ck(kf_employment_public($w,'1103')['staff']['manager']===['role'=>'manager'],'coworker appointment exposes its role, not the account login or wage');ck(kf_employment_public($w,'1101')['staff']['manager']['salaryKC']===20,'president retains own employment decision and agreed wage');kf_staff_task_set($w,$id,['role'=>'main','task'=>'defense']);ck($w['managers']['1103']['contract']['assignedTask']==='defense','real coach receives president task');$w['wallets'][$id]=5;$event=['id'=>'payroll-debt','type'=>'league'];kf_employment_rewards($w,$id,$event,['winner'=>$id]);ck(kf_balance($w,$id)===0&&$w['employees'][$id]['manager']['arrears']+$w['employees'][$id]['coach']['arrears']===35,'unfunded payroll debt tracked');$before=$w;kf_employment_rewards($w,$id,$event,['winner'=>$id]);ck($w===$before,'payroll and XP idempotent');kf_employment_tick($w);ck(isset($w['managers']['1101']['financialWarning']),'offline president warning');echo "PASS private wages, assigned tasks, debt and idempotent payroll\n";

$w=kf_init('coach-starting-rank');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_career_claim($w,'1201',$id);ck($w['managers']['1201']['xp']===0&&kf_manager_level($w['managers']['1201'])===1&&kf_store_public($w,'1201')['careerRank']==='red','new coach starts at level one and RED');echo "PASS automatic coach starting level\n";

$w=kf_init('starter-division-gate');kf_store_init($w);kf_enable_shared_career($w);$uid='1301';kf_manager_ensure($w,$uid);ck(kf_career_divisions($w,$uid)===[5],'novice division five only');$before=$w;try{kf_career_claim($w,$uid,'kf-1-01');throw new RuntimeException('novice top league claim');}catch(DomainException $e){}ck($w===$before,'blocked claim does not change world');kf_refresh_jobs($w,$uid);ck(kf_job_offers($w,$uid)===[],'new profile waits until next game day');$w['calendar']['day']=kf_clock($w)+1;kf_refresh_jobs($w,$uid);$offers=kf_job_offers($w,$uid);ck(count($offers)===1,'one starter offer available');foreach($offers as $o)ck($w['clubs'][$o['club']]['level']===5,'starter offer in fifth division');$w['managers'][$uid]['specialties']['coach']['xp']=200;ck(kf_career_divisions($w,$uid)===[5,4],'coach level three unlocks fourth division');$w['managers'][$uid]['specialties']['coach']['xp']=1400;ck(kf_career_divisions($w,$uid)===[5,4,3,2,1]&&kf_career_divisions($w,$uid,'manager')===[5],'elite coach, novice manager');kf_job_reply($w,$uid,$offers[0]['club'],false);$w['calendar']['day']=kf_clock($w)+7;kf_refresh_jobs($w,$uid);$offer=kf_job_offers($w,$uid)[0];ck($w['clubs'][$offer['club']]['level']===5,'automatic offers remain in lowest league for experienced coach');kf_job_reply($w,$uid,$offer['club'],true);ck(kf_mine($w,$uid)===$offer['club'],'appointment via mail');echo "PASS career division gate and starter job offers\n";

$w=kf_init('account-actions');kf_store_init($w);kf_enable_shared_career($w);
$id='kf-5-01';$owner='1401';$coach='1402';
kf_claim($w,$owner,$id);$w['wallets'][$id]=10000;kf_become_president($w,$id,['price'=>kf_president_price($w)]);
kf_employment_invite($w,$id,$owner,$coach,'sample-coach',['role'=>'coach','salaryKC'=>20,'seasons'=>1,'target'=>8]);
kf_employment_reply($w,$coach,['id'=>array_key_last($w['employmentOffers']),'accept'=>true]);
$before=kf_balance($w,$id);$now=kf_economy($w)['salaryPerKC'];
$send=['op'=>'person-money','request'=>'00000000-0000-0000-0000-000000000001','amount'=>250];
kf_admin_account_action($w,$coach,$send);kf_admin_account_action($w,$coach,$send);
ck($w['managers'][$coach]['wallet']===250*$now&&kf_balance($w,$id)===$before,'personal money is sent once');
$action=['club'=>$id,'role'=>'coach'];
kf_admin_account_action($w,$coach,$action+['op'=>'person-item','request'=>'00000000-0000-0000-0000-000000000002','product'=>'training:team-session']);
$player=kf_star_catalog($w)[0];
kf_admin_account_action($w,$coach,$action+['op'=>'person-player','request'=>'00000000-0000-0000-0000-000000000003','player'=>$player['id']]);
ck(kf_training_inventory($w,$id)['team-session']===1&&kf_market_player($w,$id,$player['id'])['name']===$player['name']&&kf_balance($w,$id)===$before,'club gifts do not debit the budget');
ck(count(array_filter($w['managers'][$coach]['mail'],fn($m)=>$m['title']==='Подарок от администрации'))===3,'gifts reach the selected coach');
ck(!array_filter($w['managers'][$owner]['mail'],fn($m)=>$m['title']==='Подарок от администрации'),'other officer does not receive private gift mail');
$key='admin-account-'.$send['request'];
kf_manager_mail_update($w,$coach,'manager-mail-remove',['id'=>$key]);
kf_admin_account_action($w,$coach,$send);
ck(!in_array($key,array_column(kf_manager_mail_public($w['managers'][$coach])['mail'],'id'),true),'removed notification does not reappear after replay');
$price=$w['shop']['logo-service']['price'];
$bid=kf_board_request($w,$id,$coach,['to'=>'president','kind'=>'shop','action'=>'purchase','selection'=>['product'=>'logo-service','expectedPrice'=>$price,'quantity'=>2]]);
kf_board_remove($w,$id,$owner,['id'=>'all']);
ck($w['boardRequests'][$id][$bid]['status']==='pending','bulk clearing preserves active requests');
kf_board_remove($w,$id,$coach,['id'=>$bid]);
ck($w['boardRequests'][$id][$bid]['status']==='cancelled','sender withdraws an open request');
ck(kf_board_public($w,$coach)['requests']===[]&&count(kf_board_public($w,$owner)['requests'])===1,'request history remains private to each officer');
kf_admin_account_action($w,$coach,$action+['op'=>'person-fire','request'=>'00000000-0000-0000-0000-000000000004','confirm'=>true]);
ck(kf_mine($w,$coach)===null&&kf_mine($w,$owner)===$id&&$w['managers'][$coach]['wallet']===250*$now,'dismissal preserves the person and salary');
kf_shop_purchase($w,$id,'logo-service',['expectedPrice'=>$price,'quantity'=>3]);
ck(kf_balance($w,$id)===$before-3*$price&&$w['inventory'][$id]['logos']===3,'repeatable purchase charges exact total');
$snapshot=$w;try{kf_shop_purchase($w,$id,'logo-service',['expectedPrice'=>$price,'quantity'=>100]);throw new RuntimeException('unaffordable quantity accepted');}catch(DomainException $e){}
ck($snapshot===$w,'an unaffordable order neither debits nor partially delivers');
echo "PASS account gifts, replay, personal mail, dismissal and atomic quantities\n";

$w=kf_init('club-scout-cooperation');kf_store_init($w);kf_enable_shared_career($w);
$club='kf-5-01';$president='1501';$manager='1502';$coach='1503';
kf_claim($w,$president,$club);$w['wallets'][$club]=100000;
kf_become_president($w,$club,['price'=>kf_president_price($w)]);
foreach(['manager'=>$manager,'coach'=>$coach] as $role=>$uid){
 kf_employment_invite($w,$club,$president,$uid,$role,['role'=>$role,'salaryKC'=>20,'seasons'=>1,'target'=>8]);
 kf_employment_reply($w,$uid,['id'=>array_key_last($w['employmentOffers']),'accept'=>true]);
}
$tiers=array_column(kf_scout_quotes($w),null,'id');$before=kf_balance($w,$club);
$request=kf_board_request($w,$club,$coach,['to'=>'manager','kind'=>'scout-shop','action'=>'scout-hire','selection'=>['tier'=>'elite','price'=>$tiers['elite']['hire']]]);
ck(kf_balance($w,$club)===$before&&kf_scout_public($w,$coach)['hired']===[],'scout request costs nothing before approval');
kf_board_reply($w,$club,$manager,['id'=>$request,'accept'=>true]);
ck(kf_balance($w,$club)===$before,'manager forwards the request to the president');
kf_board_reply($w,$club,$president,['id'=>$request,'accept'=>true]);
ck(kf_scout_public($w,$coach)['hired']===['elite']&&kf_balance($w,$club)===$before-$tiers['elite']['hire'],'approved scout is available to the club');
$unified=$w;kf_scout_hire($unified,$club,['tier'=>'pro','price'=>$tiers['pro']['hire']]);
$filtered=['tier'=>'elite','country'=>'BR','role'=>'НАП','ratingBand'=>'silver','price'=>$tiers['elite']['countryFees']['BR']];
$approval=kf_board_request($unified,$club,$coach,['to'=>'president','kind'=>'scout-shop','action'=>'scout-send','selection'=>$filtered]);
ck($unified['boardRequests'][$club][$approval]['data']['args']['ratingBand']==='silver','coach request retains search filter');
kf_board_reply($unified,$club,$president,['id'=>$approval,'accept'=>true]);
$filteredMission=reset($unified['scoutMissions'][$president]);
ck($filteredMission['ratingBand']==='silver'&&$filteredMission['status']==='ready','approved search preserves filter and pooled instant bonus');
foreach($filteredMission['players'] as $x)ck($x['player']['rating']>=65&&$x['player']['rating']<=84,'approved search finds only gray ratings');
foreach(['basic'=>$coach,'pro'=>$manager,'elite'=>$president] as $tier=>$uid){
 if($tier!=='elite')kf_scout_hire($w,$club,['tier'=>$tier,'price'=>$tiers[$tier]['hire']]);
 $selection=['tier'=>$tier,'country'=>'BR','role'=>'НАП','price'=>$tiers[$tier]['countryFees']['BR']];
 if($uid===$coach){
  try{kf_employee_guard($w,$club,$uid,'scout-send',$selection);throw new RuntimeException('coach dispatched without approval');}catch(DomainException $e){}
  $request=kf_board_request($w,$club,$coach,['to'=>'president','kind'=>'scout-shop','action'=>'scout-send','selection'=>$selection]);
  kf_board_reply($w,$club,$president,['id'=>$request,'accept'=>true]);
  ck($w['boardRequests'][$club][$request]['status']==='approved','coach expedition approved');
 }else{kf_employee_guard($w,$club,$uid,'scout-send',[]);kf_scout_send($w,$uid,$club,$selection,1000);}
}
$before=$w;try{kf_scout_send($w,$president,$club,['tier'=>'basic','country'=>'BR','role'=>'','price'=>$tiers['basic']['countryFees']['BR']],1000);throw new RuntimeException('other officer duplicated an expedition');}catch(DomainException $e){}
ck($w===$before,'a scout cannot be dispatched twice by different officers');
$scouts=kf_scout_public($w,$manager);ck($scouts['instant'],'complete scout team enables instant reports');
foreach($scouts['missions'] as $m){
 ck($m['status']==='ready'&&$m['players'],'fully staffed scouting completes current and new searches');
 ck($m['tier']==='basic'?($m['dueDay']>=2&&$m['dueDay']<=7):$m['dueDay']===$m['startDay'],'normal search duration before the full legacy staff bonus');
}
$w['calendar']['day']=7;kf_scout_tick($w,1800);
$report=kf_scout_public($w,$coach)['missions'][0];
ck($report['players'][0]['player']['age']<17&&count(kf_scout_public($w,$president)['missions'])===3,'officers share the same youth reports');
ck(in_array($report['id'],array_column($w['managers'][$coach]['mail'],'scoutMission'),true),'mail contains the scouting report reference');
$candidate=$report['players'][0];$key=$report['id'];$index=0;$accepted=0;$refused=0;
for($i=0;$i<500;$i++){
 $candidate['player']['id']='contract-fixture-'.$i;$accepted=$refused=0;
 foreach([1,2,3] as $term){if(kf_scout_contract_accepts($w,$club,$candidate['player'],$term))$accepted=$term;else $refused=$term;}
 if($accepted&&$refused)break;
}
ck($accepted&&$refused,'different contract lengths change the player decision');
$w['scoutMissions'][$president][$key]['players'][$index]['player']['id']=$candidate['player']['id'];
$pid=$candidate['player']['id'];$quote=['mission'=>$key,'player'=>$pid];$options=$candidate['contractOptions'];
ck($options[0]['price']<$options[1]['price']&&$options[1]['price']<$options[2]['price'],'longer contracts cost more');
$before=kf_balance($w,$club);
foreach([$refused,$accepted] as $term){
 kf_employee_guard($w,$club,$coach,'scout-contact',[]);
 kf_scout_contact($w,$coach,$club,$quote+$options[$term-1]);
 $pending=$w['scoutMissions'][$president][$key]['players'][$index]['terms'];
 ck($pending['state']==='waiting'&&kf_balance($w,$club)===$before,'proposal does not charge the budget');
 $w['calendar']['day']=$pending['replyDay'];kf_scout_tick($w,1900);
 ck($w['scoutMissions'][$president][$key]['players'][$index]['terms']['state']===($term===$refused?'refused':'accepted'),'player replies to the selected term');
}
kf_employee_guard($w,$club,$manager,'scout-sign',[]);
kf_scout_sign($w,$manager,$club,$quote+$options[$accepted-1]);
$player=array_column(kf_youth_roster($w,$club),null,'id')[$pid];
ck($player['scoutContract']['seasons']===$accepted&&kf_balance($w,$club)===$before-$options[$accepted-1]['price'],'accepted term and payment are persisted in U19');
$w['season']=$player['scoutContract']['untilSeason'];kf_youth_age_transition($w,true);
ck(!in_array($pid,array_column(kf_youth_roster($w,$club),'id'),true)&&isset($w['releasedScouts'][$pid]),'expired scout contract releases the player');

$eligible=array_values(array_filter(kf_roster($w,$club),fn($p)=>kf_can_sell(kf_roster($w,$club),$p)));
$sale=kf_board_request($w,$club,$coach,['to'=>'president','kind'=>'outgoing-sale','action'=>'outgoing-list','selection'=>['player'=>$eligible[0]['id']]]);
$loan=kf_board_request($w,$club,$president,['to'=>'manager','kind'=>'outgoing-loan','action'=>'outgoing-list','selection'=>['player'=>$eligible[1]['id'],'term'=>15]]);
ck(empty($w['outgoingListings']),'proposed listings are not public yet');
kf_board_reply($w,$club,$president,['id'=>$sale,'accept'=>true]);kf_board_reply($w,$club,$manager,['id'=>$loan,'accept'=>true]);
$list=array_values($w['outgoingListings']);
ck(array_column($list,'mode')===['sale','loan']&&$list[1]['term']===15,'sales and rentals appear after the assigned officer approves');
echo "PASS club-wide scouting, term quotes, responses, contract expiry and authorized listings\n";

$w=kf_init('stadiums-and-counteroffers');kf_store_init($w);kf_enable_shared_career($w);
$id='kf-5-01';$uid='1601';kf_claim($w,$uid,$id);$w['wallets'][$id]=100000;
ck(kf_stadium_capacity($w,$id)===5000,'legacy club has the default stadium');
$prices=kf_stadium_catalog();ck(array_keys($prices)===[5000,7000,10000,20000,50000,70000],'requested stadium capacities');
$before=$w;try{kf_stadium_buy($w,$uid,['capacity'=>7000,'price'=>$prices[7000]]);throw new RuntimeException('manager bought a stadium');}catch(DomainException $e){}
ck($w===$before,'non-president cannot charge the club');
kf_become_president($w,$id,['price'=>kf_president_price($w)]);
$before=kf_balance($w,$id);kf_stadium_buy($w,$uid,['capacity'=>7000,'price'=>$prices[7000]]);
ck(kf_stadium_capacity($w,$id)===7000&&kf_balance($w,$id)===$before-$prices[7000],'stadium upgrade paid once');
$rival='kf-5-02';$e=['id'=>'test-gate','type'=>'league','scheduled'=>true,'matches'=>[['home'=>$id,'away'=>$rival]]];
$estimate=kf_stadium_attendance($w,$id,kf_rows($w,5));
$personalBefore=array_column($w['managers'],'wallet');$gateBefore=kf_finance_summary($w,$id)['income']['tickets']??0;
$before=kf_balance($w,$id);kf_stadium_settle($w,$e);kf_stadium_settle($w,$e);
ck(array_column($w['managers'],'wallet')===$personalBefore&&kf_finance_summary($w,$id)['income']['tickets']===$gateBefore+$estimate['income'],'ticket revenue belongs only to club');
ck(kf_balance($w,$id)===$before+$estimate['income']&&$w['stadiums'][$id]['last']['attendance']<=$estimate['capacity'],'one home gate payment per match');
$before=$w;$e['id']='test-friendly-gate';$e['friendly']=true;kf_stadium_settle($w,$e);ck($before===$w,'friendlies cannot farm ticket sales');
$winning=$w;$losing=$w;
for($i=0;$i<5;$i++){
 $game=['type'=>'league','matches'=>[['home'=>$id,'away'=>$rival,'hg'=>1,'ag'=>0,'winner'=>$id]]];$winning['results'][]=$game;
 $game['matches'][0]['hg']=0;$game['matches'][0]['ag']=1;$game['matches'][0]['winner']=$rival;$losing['results'][]=$game;
}
$high=kf_stadium_attendance($winning,$id,kf_rows($winning,5));$low=kf_stadium_attendance($losing,$id,kf_rows($losing,5));
ck($high['attendance']===7000&&$high['income']>$low['income'],'winning table leader fills the stadium');

$stars=kf_star_catalog($w);$p=current(array_filter($stars,fn($p)=>kf_rand($w['seed'].'|'.$id.'|'.$p['id'].'|extra-terms',100)<min(80,max(12,26+kf_player_interest($w,$id,$p)['gap']))));$base=$p['price'];$before=kf_balance($w,$id);$counter=null;
for($i=0;$i<2;$i++){
 try{kf_market_consider($w,$id,$p,null,$base,$base);throw new RuntimeException('low bid accepted');}
 catch(KFMarketRefusal $e){$counter=kf_market_record_refusal($w,$e);}
 ck(($i===0)===($counter===null)&&kf_balance($w,$id)===$before,'counter arrives after the second refusal without charge');
}
try{kf_market_consider($w,$id,$p,null,$counter['price'],$base);throw new RuntimeException('counter bypass');}catch(DomainException $e){}
ck(kf_market_public($w,$uid)['counters'][$p['id']]['condition']===$counter,'fixed terms survive market refresh');
ck(!$counter['met'],'counter begins with an achievable unmet condition');
if($counter['kind']==='medical')kf_medical($w,$id,['mode'=>'hire','staff'=>$counter['target']]);
elseif($counter['kind']==='stadium')kf_stadium_buy($w,$uid,['capacity'=>$counter['target'],'price'=>$prices[$counter['target']]]);
elseif($counter['kind']==='rating'){
 $new=kf_roster($w,$id);foreach($new as &$player){$player['rating']=95;$player['potential']=99;foreach($player['skills'] as &$value)$value=95;unset($value);}unset($player);kf_save_roster($w,$id,$new);
}
ck(kf_market_counter($w,$id,$p['id'])['met'],'club improvement satisfies the player condition');
$before=kf_balance($w,$id);
kf_market_counter_tick($w);$answer=kf_market_counter($w,$id,$p['id']);
ck(!$answer['accepted']&&$answer['replyDay']>=kf_clock($w)+1&&$answer['replyDay']<=kf_clock($w)+2,'confirmed conditions schedule a reply in one or two days');
$w['calendar']['day']=$answer['replyDay'];kf_market_counter_tick($w);
ck(kf_market_counter($w,$id,$p['id'])['accepted']&&kf_balance($w,$id)===$before,'automatic acceptance leaves the club budget intact');
ck(in_array('Игрок согласился на переход',array_column($w['managers'][$uid]['mail'],'title'),true),'player notifies club of agreement');
$contracts=kf_contract_public($w,$uid);$contract=end($contracts);
ck($contract['status']==='ready'&&$contract['name']===$p['name']&&$contract['amount']===$counter['price']&&!in_array($p['id'],array_column(kf_roster($w,$id),'id'),true),'agreement waits for signature');
kf_market_counter_tick($w);ck(count(kf_contract_public($w,$uid))===count($contracts),'no duplicate after refresh');
$poor=$w;$poor['wallets'][$id]=0;try{kf_contract_sign($poor,$id,['id'=>$contract['id'],'accept'=>true]);throw new RuntimeException('negative budget');}catch(DomainException $e){}
ck($poor['pendingContracts'][$id][$contract['id']]['status']==='ready','funds can be replenished');
kf_contract_sign($w,$id,['id'=>$contract['id'],'accept'=>true]);
ck(in_array($p['id'],array_column(kf_roster($w,$id),'id'),true)&&!kf_market_counter($w,$id,$p['id']),'signed player on team');
try{kf_contract_sign($w,$id,['id'=>$contract['id'],'accept'=>true]);throw new RuntimeException('duplicate debit');}catch(DomainException $e){}
ck(kf_balance($w,$id)===$before-$counter['price'],'accepted counter charges its exact amount');
echo "PASS stadium permissions, attendance, gate receipts and conditional market bids\n";

$w=kf_init('stadium-board');kf_store_init($w);kf_enable_shared_career($w);
$id='kf-5-01';$president='1701';$manager='1702';$coach='1703';
kf_claim($w,$president,$id);$w['wallets'][$id]=18000;
kf_become_president($w,$id,['price'=>kf_president_price($w)]);
foreach(['manager'=>$manager,'coach'=>$coach] as $role=>$uid){
 kf_employment_invite($w,$id,$president,$uid,$role,['role'=>$role,'salaryKC'=>20,'seasons'=>1,'target'=>8]);
 kf_employment_reply($w,$uid,['id'=>array_key_last($w['employmentOffers']),'accept'=>true]);
}
$prices=kf_stadium_catalog();$budget=kf_balance($w,$id);
$purchase=['to'=>'president','kind'=>'business','action'=>'stadium-buy','selection'=>['capacity'=>7000,'price'=>$prices[7000]]];
foreach([array_replace($purchase,['to'=>'manager']),array_replace($purchase,['kind'=>'shop']),array_replace($purchase,['selection'=>['capacity'=>7000,'price'=>1]])] as $invalid){
 try{kf_board_request($w,$id,$coach,$invalid);throw new RuntimeException('invalid stadium request accepted');}catch(DomainException $e){}
}
$request=kf_board_request($w,$id,$coach,$purchase);
ck(kf_stadium_capacity($w,$id)===5000&&kf_balance($w,$id)===$budget,'stadium request has no charge before approval');
try{kf_board_reply($w,$id,$manager,['id'=>$request,'accept'=>true]);throw new RuntimeException('manager approved stadium');}catch(DomainException $e){}
kf_board_reply($w,$id,$president,['id'=>$request,'accept'=>true]);
ck(kf_stadium_capacity($w,$id)===7000&&kf_balance($w,$id)===$budget-$prices[7000],'president approval upgrades stadium and charges quoted price');
$purchase['selection']=['capacity'=>10000,'price'=>$prices[10000]];
$request=kf_board_request($w,$id,$manager,$purchase);
kf_stadium_buy($w,$president,$purchase['selection']);
$budget=kf_balance($w,$id);
kf_board_reply($w,$id,$president,['id'=>$request,'accept'=>true]);
ck($w['boardRequests'][$id][$request]['status']==='failed'&&kf_balance($w,$id)===$budget,'already fulfilled quote cannot charge twice');
echo "PASS stadium purchase requests, presidential approval and stale quote protection\n";

$rename=array_values(array_filter($w['shop'],fn($p)=>$p['type']==='rename'))[0];
foreach([['kit-classic','kit'],[$rename['id'],'rename']] as [$product,$type]){
 $productData=$w['shop'][$product];
 $request=kf_board_request($w,$id,$coach,['to'=>'president','kind'=>'shop','action'=>'purchase','selection'=>['product'=>$product,'expectedPrice'=>$productData['price']]]);
 kf_board_reply($w,$id,$president,['id'=>$request,'accept'=>true]);
 $pView=array_column(kf_board_public($w,$president)['requests'],null,'id')[$request];
 $cView=array_column(kf_board_public($w,$coach)['requests'],null,'id')[$request];
 ck(($type==='kit'?($cView['service']??null):($pView['service']??null))===$type,'approved styling links reach the correct person');
 if($type==='rename')ck(!isset($cView['service']),'only president receives rename editor');
}
$before=$w;
try{kf_apply_club_style($w,$id,$coach,'service',['type'=>'rename','name'=>'Новое имя']);throw new RuntimeException('coach renamed the club');}catch(DomainException $e){}
ck($w===$before,'rename denial preserves the entitlement');
kf_apply_club_style($w,$id,$president,'service',['type'=>'rename','name'=>'Новое имя']);
$kit=['primary'=>'#175087','secondary'=>'#bb4411','pattern'=>'hoops'];
kf_apply_club_style($w,$id,$coach,'service',['type'=>'kit','home'=>$kit,'away'=>array_replace($kit,['pattern'=>'stripe'])]);
ck($w['clubs'][$id]['name']==='Новое имя'&&kf_classic_uses($w['inventory'][$id])===0,'author uses approved kit, president uses rename');
echo "PASS club style editing after approval with role checks and one-time entitlements\n";

kf_employment_end($w,$id,'manager','Освобождена должность');
$w['managers'][$coach]['wallet']=22000;
$request=kf_board_request($w,$id,$coach,['to'=>'president','kind'=>'manager-promotion','price'=>KF_MANAGER_PROMOTION_PRICE]);
ck(kf_user_role($w,$id,$coach)==='coach'&&$w['managers'][$coach]['wallet']===22000,'employee promotion is free until the president approves');
kf_board_reply($w,$id,$president,['id'=>$request,'accept'=>true]);
ck(kf_user_role($w,$id,$coach)==='manager'&&$w['managers'][$coach]['wallet']===20500&&isset($w['employees'][$id]['manager']),'employee promotion preserves the club and debits the personal wallet');
$found=['club'=>'kf-5-02','name'=>'Прогресс Юг','city'=>'Грозный','color'=>'#175087','confirm'=>true];

$w['managers'][$coach]['wallet']=KF_FOUND_WALLET+7;
$before=$w;
try{kf_career_found($w,$coach,$found);throw new RuntimeException('employed founder accepted');}catch(DomainException $e){}
ck($w===$before&&!kf_career_can_found($w,$coach),'employed specialist cannot found, even above the threshold');
kf_release_manager($w,$coach);
$w['managers'][$coach]['wallet']=KF_FOUND_WALLET-1;
ck(!kf_career_can_found($w,$coach),'insufficient personal funds');
$w['managers'][$coach]['wallet']=KF_FOUND_WALLET;
ck(kf_career_can_found($w,$coach),'free agent can found at exactly 25000');
$w['economy']['salaryPerKC']=7;
$quote=kf_career_found_quote($w);$before=$w;
foreach([['club'=>'kf-4-01'],['rate'=>5]] as $bad){
 try{kf_career_found($w,$coach,$bad+$found);throw new RuntimeException('invalid founding accepted');}catch(DomainException $e){}
 ck($w===$before,'invalid division or stale rate leaves both budgets untouched');
}
kf_career_found($w,$coach,['rate'=>7]+$found);
ck(kf_mine($w,$coach)==='kf-5-02'&&kf_user_role($w,'kf-5-02',$coach)==='president','founder appointed president');
ck($quote['budget']===3571&&kf_balance($w,'kf-5-02')===3571&&$w['managers'][$coach]['wallet']===3,'admin exchange rate, balance and residual');
ck(kf_balance($w,$id)===kf_balance($before,$id)&&kf_store_public($w,$coach)['wallet']===3571,'current club budget and prior club untouched');
echo "PASS career progression via leadership and atomic conversion for free-agent founding\n";

$youth=kf_init('u19-stadium');kf_store_init($youth);kf_enable_shared_career($youth);$id='kf-5-01';kf_claim($youth,'1801',$id);
$players=kf_roster($youth,$id);$first=kf_stadium_attendance($youth,$id,kf_rows($youth,5));
foreach([1,2,3] as $i)$players[$i]['rating']=90;
kf_save_roster($youth,$id,$players);$starred=kf_stadium_attendance($youth,$id,kf_rows($youth,5));
ck($starred['stars']>=$first['stars']+3&&$starred['attendance']>$first['attendance'],'additional stars increase turnout');
kf_youth_round($youth);$round=$youth['youthRounds'][0];$reports=[];
foreach($round as $game){
 ck(count($game['report']['goals'])===$game['hg']+$game['ag'],'youth records identify each goal');
 foreach($game['report']['goals'] as $goal)$reports[]=$goal;
}
ck($reports&&isset($reports[0]['playerId']),'youth scorer has a persistent player identity');
$last=$youth['stadiums'][$id]['youthLast']??null;
if(!$last){
 $home=$round[array_search($id,array_column($round,'away'))]['home'];
 kf_claim($youth,'1802',$home);kf_stadium_settle($youth,['id'=>'gate-test','matches'=>[['home'=>$home,'away'=>$id]]],true);
 $last=$youth['stadiums'][$home]['youthLast']??null;
}
ck($last&&$last['income']>0&&$last['fill']<=82,'youth gate is recorded separately and has a lower ceiling');
$before=$youth;kf_youth_round($youth);ck($youth===$before,'youth rounds and revenue cannot run twice');
echo "PASS youth scorers, separate gate receipts and star attendance bonus\n";

$matchWorld=kf_init('halftime-suspension');kf_store_init($matchWorld);kf_enable_shared_career($matchWorld);
$draw=kf_next($matchWorld);[$home,$away]=$draw['pairs'][0];$uid='1602';kf_claim($matchWorld,$uid,$home);
kf_start($matchWorld,$draw,1000);$match=&$matchWorld['event']['matches'][0];kf_start_live($matchWorld,$match,1000);
$initial=$match['live']['initial'][$home];$dismissed=$initial[3];
$match['live']['first']['cards']=[['club'=>$home,'playerId'=>$dismissed,'player'=>'Игрок','color'=>'red','minute'=>38]];
$match['live']['minute']=25;ck(kf_live_public($match['live'])['cards']===[],'future cards are private');
$match['live']['minute']=45;ck(count(kf_live_public($match['live'])['cards'])===1,'red card is visible at halftime');
$bench=array_values(array_filter(kf_roster($matchWorld,$home),fn($p)=>$p['position']!=='ВРТ'&&!in_array($p['id'],$initial,true)));
$changed=$initial;$changed[3]=$bench[0]['id'];$before=$matchWorld;
try{kf_live_adjust($matchWorld,$uid,['event'=>$matchWorld['event']['id'],'style'=>'balanced','lineup'=>$changed],1030);throw new RuntimeException('sent-off player was substituted');}catch(DomainException $e){ck(str_contains($e->getMessage(),'Удалённого'),'red card error is reported');}
ck($matchWorld===$before,'red card cannot be bypassed with a substitution');
$changed=$initial;$changed[4]=$bench[0]['id'];
kf_live_adjust($matchWorld,$uid,['event'=>$matchWorld['event']['id'],'style'=>'balanced','lineup'=>$changed],1030);
ck($match['live']['adjusted'][$home]['in']===[$bench[0]['id']],'legal substitution replaces a single player');
echo "PASS live discipline visibility and substitution restrictions\n";

$w=kf_init('club-economy-v5');kf_store_init($w);kf_enable_shared_career($w);
$id='kf-5-01';$owner='2081';$manager='2082';$coach='2083';kf_claim($w,$owner,$id);$w['wallets'][$id]=60000;
kf_become_president($w,$id,['price'=>kf_president_price($w)]);
foreach(['manager'=>$manager,'coach'=>$coach] as $role=>$uid){
 kf_employment_invite($w,$id,$owner,$uid,$role,['role'=>$role,'salaryKC'=>20,'seasons'=>2,'target'=>8]);
 kf_employment_reply($w,$uid,['id'=>array_key_last($w['employmentOffers']),'accept'=>true]);
}
$day=0;$w['calendar']=kf_calendar_state($w);
$old=$w;$old['shopVersion']=4;unset($old['shop']['coach-keeper-red']);$old['economy']=['matchWin'=>145,'matchDraw'=>30,'trainingPrices'=>['team-session'=>180,'player-attack'=>123]];
ck(kf_store_init($old)&&!kf_store_init($old)&&isset($old['shop']['coach-keeper-red'])&&kf_economy($old)['matchWin']===145&&kf_economy($old)['matchDraw']===50&&kf_training_catalog($old)['team-session']['price']===120&&kf_training_catalog($old)['player-attack']['price']===123,'catalogue migration preserves custom rates');
$before=kf_balance($w,$id);$stars=['stars'=>1,'price'=>1000];
try{kf_hotel_buy($w,$coach,$stars);throw new RuntimeException('coach hotel purchase');}catch(DomainException $e){}
try{kf_board_request($w,$id,$coach,['to'=>'president','kind'=>'business','action'=>'hotel-buy','selection'=>$stars]);throw new RuntimeException('coach hotel request');}catch(DomainException $e){}
try{kf_hotel_buy($w,$manager,$stars);throw new RuntimeException('manager hotel purchase');}catch(DomainException $e){}
$q=kf_board_request($w,$id,$manager,['to'=>'president','kind'=>'business','action'=>'hotel-buy','selection'=>$stars]);
kf_board_reply($w,$id,$owner,['id'=>$q,'accept'=>true]);
kf_hotel_day($w);ck(kf_balance($w,$id)===$before-1000,'no same-day yield');
foreach(kf_hotel_catalog() as $tier=>[$value,$yield]){
 if($tier>1){
  $quote=kf_hotel_public($w,$id,$owner)['catalog'][$tier-1];
  kf_hotel_buy($w,$owner,['stars'=>$tier,'price'=>$quote['price']]);
 }
 $w['calendar']['day']=++$day;$personalBefore=array_column($w['managers'],'wallet');$hotelBefore=kf_finance_summary($w,$id)['income']['hotel']??0;
 $cash=kf_balance($w,$id);kf_hotel_day($w);kf_hotel_day($w);
 ck(array_column($w['managers'],'wallet')===$personalBefore&&kf_finance_summary($w,$id)['income']['hotel']===$hotelBefore+$yield,'hotel revenue belongs only to club');
 ck(kf_balance($w,$id)===$cash+$yield,'one hotel payment per game day');
 ck(kf_balance($w,$id)===$before-$value+$w['hotels'][$id]['total'],'only upgrade difference charged');
}
try{kf_hotel_buy($w,$owner,$stars);throw new RuntimeException('hotel downgrade');}catch(DomainException $e){}
kf_calendar_control($w,['mode'=>'start'],1000);$next=kf_dashboard_next($w,$coach);
ck($next['next']['day']===9&&$next['next']['at']===1480&&$next['youthNext']['day']===8&&$next['youthNext']['at']===1360,'match days and clock use the same timeline');
kf_calendar_tick($w,1120);$cash=kf_balance($w,$id);kf_calendar_control($w,['mode'=>'pause'],1121);kf_tick($w,9000);
ck(kf_balance($w,$id)===$cash,'pause freezes business income');
echo "PASS five hotel tiers, president approval, upgrade prices, daily income and fixture times\n";
foreach(['team-session','player-keeping'] as $key){
 $course=kf_training_catalog($w)[$key];$v=['mode'=>'buy','scope'=>$course['scope'],'skill'=>$course['skill'],'expectedPrice'=>$course['price'],'quantity'=>2];
 try{kf_employee_guard($w,$id,$coach,'train',$v);throw new RuntimeException('coach directly bought training');}catch(DomainException $e){}
 $request=kf_board_request($w,$id,$coach,['to'=>'president','kind'=>'shop','action'=>'train','selection'=>$v]);
 kf_board_reply($w,$id,$owner,['id'=>$request,'accept'=>true]);
 ck(kf_training_inventory($w,$id)[$key]===2,'coach requests sessions, president approves');
}
foreach([$owner,$manager,$coach] as $uid){
 $copy=$w;
 foreach(['coach-keeper-standard','coach-youth-standard'] as $pid){
  $p=$copy['shop'][$pid];$candidate=kf_staff_candidates($copy,$id,$p)[1];$cash=kf_balance($copy,$id);
  $v=['product'=>$pid,'expectedPrice'=>$p['price'],'candidate'=>$candidate['id']];
  if($uid===$coach){
   try{kf_employee_guard($copy,$id,$uid,'purchase',$v);throw new RuntimeException('coach directly hired specialist');}catch(DomainException $e){}
   $request=kf_board_request($copy,$id,$uid,['to'=>'president','kind'=>'shop','action'=>'purchase','selection'=>$v]);
   kf_board_reply($copy,$id,$owner,['id'=>$request,'accept'=>true]);
  }else{kf_employee_guard($copy,$id,$uid,'purchase',$v);kf_specialist_hire($copy,$id,$uid,$v);}
  ck(kf_balance($copy,$id)===$cash-$p['price']&&$copy['clubs'][$id]['coaches'][explode('-',$pid)[1]]['profile']===$candidate,'all three roles hire their selected specialist');
  try{kf_specialist_hire($copy,$id,$uid,$v);throw new RuntimeException('duplicate hire');}catch(DomainException $e){}
 }
}
try{kf_employee_guard($w,$id,$coach,'purchase',['product'=>'coach-main-standard']);throw new RuntimeException('coach granted general hiring');}catch(DomainException $e){}
foreach([false,true] as $y){
 $ps=$y?kf_youth_roster($copy,$id):kf_roster($copy,$id);$ps[0]['skills']['keeping']=30;$ps[1]['skills']['keeping']=25;$ps[2]['skills']['keeping']=$ps[2]['potential'];
 kf_save_roster($copy,$id,$ps,$y);$copy['injuries'][$id][$ps[1]['id']]=['until'=>1000,'severity'=>'light'];
 $copy['inventory'][$id]['training']['player-keeping']=1;
 kf_keeper_prepare($copy,$id,$y,'test-prep');kf_keeper_prepare($copy,$id,$y,'test-prep');
 $after=$y?kf_youth_roster($copy,$id):kf_roster($copy,$id);
 ck($after[0]['skills']['keeping']===31&&$after[1]['skills']['keeping']===25&&$after[2]['skills']===$ps[2]['skills'],'keeper-only workload, injuries, caps and replay');
 foreach($after as $i=>$p)if($p['position']!=='ВРТ')ck($p['skills']===$ps[$i]['skills'],'field players unchanged');
}
unset($copy['employees'][$id]['coach']);kf_tactic_policy_save($copy,$id,true,false);kf_staff_prepare($copy,$id,true,null,'auto-youth');ck(count($copy['youthTactics'][$id]['lineup'])===11,'automatic U19 team selection');
echo "PASS coach course purchases, specialist access, U19 lineup and goalkeeper development\n";
foreach([$coach,$manager] as $uid)$w['managers'][$uid]['xp']=80;
foreach([$id,$id,null,$id] as $i=>$winner){
 $event=['id'=>'payout-'.$i,'type'=>'league','matches'=>[['winner'=>$winner,'home'=>$id,'away'=>'kf-5-02','humans'=>[$id]]]];
 kf_manager_rewards($w,$event);$cash=kf_balance($w,$id);kf_manager_rewards($w,$event);ck(kf_balance($w,$id)===$cash,'no wage or match replay');
}
foreach([$coach,$manager] as $uid)ck($w['managers'][$uid]['contract']['streak']===1&&$w['managers'][$uid]['wallet']===(21*4+5)*5&&$w['managers'][$uid]['contract']['salary']===105,'level raise and one second-win bonus with reset');
ck(!isset($w['managers'][$owner]['contract']['streak'])||!$w['managers'][$owner]['contract']['streak'],'no president streak');
for($l=1;$l<5;$l++)foreach(['matchWin','matchDraw','matchLoss','bonus'] as $k)ck(kf_division_rates($w,$l)[$k]>kf_division_rates($w,$l+1)[$k],'division scaling');
$solo=kf_init('head-coach-payroll');kf_store_init($solo);kf_enable_shared_career($solo);kf_career_claim($solo,'2091',$id);
try{kf_employee_guard($solo,$id,'2091','train',['mode'=>'buy']);throw new RuntimeException('solo coach directly bought training');}catch(DomainException $e){}$solo['managers']['2091']['xp']=90;
kf_manager_rewards($solo,$event);ck($solo['managers']['2091']['contract']['salary']===20&&$solo['managers']['2091']['wallet']===20,'career coach receives pay at new level');
echo "PASS division payouts, level raises, funded streak bonuses and duplicate protection\n";
$summary=kf_finance_summary($w,$id);
ck($summary['income']['hotel']===$w['hotels'][$id]['total']&&$summary['expenses']['property']===25000&&$summary['expenses']['training']===400,'season costs and hotel yield');
ck($summary['income']['matches']===350&&$summary['expenses']['payroll']>0,'operating income and payroll totals');
$w['season']++;ck(!kf_finance_summary($w,$id)['income'],'new financial period after rollover');
echo "PASS club operating report and season reset\n";


$w=kf_init('approval-signature');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';$uid='2191';kf_career_claim($w,$uid,$id);
$w['wallets'][$id]=90000;$w['calendar']=kf_calendar_state($w);$w['contractWorkflow']=true;
$player=kf_star_catalog($w)[0];$pid=$player['id'];$price=$player['price']*4;
$before=kf_balance($w,$id);$ref=kf_board_request($w,$id,$uid,['to'=>'president','kind'=>'market','action'=>'prospect-buy','selection'=>['player'=>$pid,'price'=>$price,'offer'=>true]]);
kf_board_apply($w,$id,$w['boardRequests'][$id][$ref],'');$q=kf_contract_public($w,$uid)[0];
ck($q['status']==='ready'&&kf_balance($w,$id)===$before,'coach board approval prepares contract without payment');
$sign=['id'=>$q['id'],'accept'=>true];kf_employee_guard($w,$id,$uid,'contract-sign',$sign);kf_contract_sign($w,$id,$sign);
ck(kf_balance($w,$id)===$before-$price&&in_array($pid,array_column(kf_roster($w,$id),'id'),true),'coach signs approved player only once');
$p=kf_roster($w,$id)[0];$w['injuries'][$id][$p['id']]=['until'=>kf_clock($w)+6,'severity'=>'serious','key'=>'old'];
$w['medicalStaff'][$id]=array_keys(KF_MEDICS);
ck(!kf_injured($w,$id,$p['id'])&&$w['injuries'][$id][$p['id']]['until']===kf_clock($w)+6,'historical medical team preserves instant eligibility and old injury record');
kf_record_injury($w,$id,$p,'serious','match','new');ck(kf_injured($w,$id,$p['id'])&&$w['injuries'][$id][$p['id']]['until']<=kf_clock($w)+3,'legacy centre treats new injuries without instant clearance');
echo "PASS career coach signature after approval and legacy clearance and new treatment\n";
require __DIR__.'/player-discipline.php';
require __DIR__.'/squad-transfer.php';
require __DIR__.'/auto-clubs.php';
require __DIR__.'/scout-region-fees.php';
require __DIR__.'/bank.php';

$pxw=kf_init('admin-specialty-profile-shop');kf_store_init($pxw);kf_enable_shared_career($pxw);$pu='9601';kf_manager_ensure($pxw,$pu);$pxw['managers'][$pu]['wallet']=100000;
kf_admin_account_action($pxw,$pu,['op'=>'person-xp','request'=>'11111111-1111-4111-8111-111111111111','coachXP'=>250,'managerXP'=>120,'expectedCoachXP'=>0,'expectedManagerXP'=>0,'reason'=>'Test']);
ck($pxw['managers'][$pu]['xp']===370&&$pxw['managers'][$pu]['specialties']['coach']['xp']===250&&$pxw['managers'][$pu]['specialties']['manager']['xp']===120,'admin separate experience');
$grant=['op'=>'person-xp','request'=>'22222222-2222-4222-8222-222222222222','specialty'=>'manager','grant'=>120,'skill'=>'negotiation','upgrade'=>35,'expectedSkill'=>0,'expectedCoachXP'=>250,'expectedManagerXP'=>120,'reason'=>'Award'];
kf_admin_account_action($pxw,$pu,$grant);kf_admin_account_action($pxw,$pu,$grant);
$px=$pxw['managers'][$pu];
ck($px['specialties']['manager']['xp']===240&&$px['skillAttributes']['manager']['negotiation']===35&&kf_xp_available($px)===455,'atomic grant and upgrade, idempotent retry');
$stale=array_replace($grant,['request'=>'33333333-3333-4333-8333-333333333333','expectedManagerXP'=>240,'upgrade'=>1]);
try{kf_admin_account_action($pxw,$pu,$stale);ck(false,'stale attribute must fail');}catch(DomainException $e){}
ck($pxw['managers'][$pu]===$px,'stale attribute rolls back the grant and the spend');
$tiers=array_map(fn($level)=>kf_staff_characteristics('coach',$level,'fixed-coach'),range(1,4));
foreach(kf_xp_keys('coach') as $key)ck($tiers[0][$key]<$tiers[1][$key]&&$tiers[1][$key]<$tiers[2][$key]&&$tiers[2][$key]<$tiers[3][$key],'AI coach attribute follows tier '.$key);
$rate=kf_economy($pxw)['salaryPerKC'];$price=$pxw['shop']['manager-initials-service']['price'];$before=$pxw['managers'][$pu]['wallet'];
kf_profile_purchase($pxw,$pu,['product'=>'manager-initials-service','expectedPrice'=>$price,'rate'=>$rate,'initials'=>'Test Manager']);
ck($pxw['managers'][$pu]['profileInitials']==='Test Manager'&&$pxw['managers'][$pu]['wallet']===$before-$price*$rate,'personal purchase without club');
echo "PASS admin specialty XP and personal profile purchase\n";


function kf_test_club_operations_231(): void {
 $need=static function(bool $value,string $label){if(!$value)throw new RuntimeException('Club operations: '.$label);};
 $reject=static function(callable $fn)use($need){try{$fn();}catch(DomainException $e){return;}$need(false,'rejected action accepted');};
 $w=kf_init('club-operations-231');kf_store_init($w);kf_enable_shared_career($w);$a='kf-5-01';$b='kf-5-02';$uid='602';
 kf_claim($w,$uid,$a);$w['clubs'][$a]['president']=true;$w['wallets'][$a]=20000;
 $ps=kf_roster($w,$a);$y=kf_youth_roster($w,$a);
 $added=$ps[10];$added['id']='test-reserve';$added['rating']=30;$added['potential']=80;$added['skills']['passing']=30;
 $added['position']='ПЗ';$added['age']=20;$added['aggression']=65;$w['extraPlayers'][$a][]=$added;
 $w['inventory'][$a]=['logos'=>1,'kits'=>[],'services'=>['rename'=>1]];
 $main=kf_roster($w,$a);
 kf_crest_change($w,$a,['mode'=>'standard','color'=>'#237348']);
 kf_apply_service($w,$a,['type'=>'rename','name'=>'Тест Резерв']);
 $need(kf_roster($w,$a)===$main&&kf_youth_roster($w,$a)===$y,'rename and crest keep complete rosters');
 $reject(fn()=>kf_squad_move($w,$a,['player'=>'test-reserve'],true));
 $need(array_column(kf_reserve_players($w,$a),'id')===['test-reserve'],'overflow reserve');
 kf_deliver($w,$a,'coach-reserve-red');
 kf_staff_prepare($w,$a,false,$b,'match-prep');kf_staff_prepare($w,$a,false,$b,'match-prep');
 $need(kf_market_player($w,$a,'test-reserve')['skills']['passing']===31,'reserve trained exactly once');
 kf_deliver($w,$a,'psychologist-red');kf_deliver($w,$a,'psychologist-gold');
 $need(kf_market_player($w,$a,'test-reserve')['aggression']===61,'combined psychology applied at hire');
 $w['calendar']=kf_calendar_state($w);$w['calendar']['day']=3;
 kf_staff_prepare($w,$a,false,$b,'next-prep');kf_staff_prepare($w,$a,false,$b,'next-prep');
 $need(kf_market_player($w,$a,'test-reserve')['aggression']===57,'combined psychology once per match day');
 $reject(fn()=>kf_deliver($w,$a,'psychologist-red'));
 kf_deliver($w,$a,'club-manager-gold');$before=$w;
 kf_staff_request_tick($w);$need($w===$before,'manager waits for assignment');
 kf_manager_assignment($w,$a,$uid,['task'=>'finance']);
 $need(count($w['managers'][$uid]['mail'])===count($before['managers'][$uid]['mail'])+1,'finance sent to mail');
 $cash=kf_balance($w,$a);
 kf_manager_assignment($w,$a,$uid,['task'=>'recruit','position'=>'НАП','minimum'=>35,'budget'=>min(10000,$cash)]);
 $offer=kf_store_public($w,$uid)['staffRequests'][0];
 $need($offer['profile']['position']==='НАП'&&$offer['profile']['rating']>=35&&kf_balance($w,$a)===$cash,'candidate filtered, no spending');
 $need(kf_store_public($w,'outsider')['staffRequests']===[],'candidate private to president');
 $candidate=['id'=>'test-prospect','name'=>'Юный игрок'];
 $w['scoutMissions'][$uid]['test-report']=['club'=>$a,'status'=>'ready','players'=>[['player'=>$candidate,'signed'=>false,'price'=>100,'terms'=>['state'=>'waiting','replyDay'=>4]]]];
 kf_scout_decline($w,$uid,$a,['mission'=>'test-report','player'=>'test-prospect']);
 $need($w['scoutMissions'][$uid]['test-report']['players']===[]&&$w['scoutMissions'][$uid]['test-report']['resolvedCount']===1,'declined scout candidate removed');
 unset($w['scoutMissions']);
 $forward=array_values(array_filter(kf_roster($w,$a),fn($p)=>$p['position']==='НАП'&&!in_array($p['id'],kf_live_line($w,$a),true)))[0];
 kf_playing_time_stamp($w,$a,$forward['id'],'rotation');
 $w['competitiveGames'][$a]=0;$need(in_array($forward['id'],kf_live_line($w,$a),true),'promised rotation starts scheduled turn');
 $w['competitiveGames'][$a]=1;$need(!in_array($forward['id'],kf_live_line($w,$a),true),'rotation alternate turn');
 $strong=kf_lineup_rating($w,$a);$w['cardBans'][$forward['id']]='red';$w['competitiveGames'][$a]=0;
 $need(!in_array($forward['id'],kf_live_line($w,$a),true)&&$strong>0,'promise never overrides suspension');
 kf_start($w,['type'=>'league','label'=>'Проверка','pairs'=>[[$a,$b]],'byes'=>[]],1000);
 $w['event']['scheduled']=true;kf_scheduled_ready($w,1000);
 $fast=$live=$w;$event=$w['event']['id'];
 kf_ready($fast,$uid,$event,'balanced',1001,'quick');
 kf_ready($live,$uid,$event,'balanced',1001,'normal');kf_live_tick($live,1072);
 $q=$fast['event']['matches'][0];$l=$live['event']['matches'][0];
 $need([$q['hg'],$q['ag'],$q['report']['goals'],$q['report']['cards']]===[$l['hg'],$l['ag'],$l['report']['goals'],$l['report']['cards']],'quick and live determinism');
 $multi=$w;$multi['event']['matches'][0]['humans']=[$a,$b];
 $reject(fn()=>kf_ready($multi,$uid,$event,'balanced',1001,'quick'));
 echo "PASS roster identity, strict U19 age, reserve, psychology, instructions, scouting decline, playing time and quick simulation\n";
}
kf_test_club_operations_231();


$legacyShop=kf_init('store-migration-232');kf_store_init($legacyShop);$legacyShop['shopVersion']=5;
$newProducts=['coach-reserve-red','coach-reserve-gold','psychologist-red','psychologist-gold'];
foreach($newProducts as $product)unset($legacyShop['shop'][$product]);
$legacyShop['shop']['logo-service']['price']=333;
ck(kf_store_init($legacyShop)&&$legacyShop['shopVersion']===8,'upgrade already initialized production catalog');
foreach($newProducts as $product)ck(isset($legacyShop['shop'][$product]),'specialist added to old catalog');
ck(!kf_store_init($legacyShop)&&$legacyShop['shop']['logo-service']['price']===333,'catalog migration idempotent and preserves custom prices');
echo "PASS migrate installed shop version five with preserved prices\n";

function kf_test_transfer_decisions_and_club_identity(): void {
 $must=static function(bool $value,string $label){if(!$value)throw new RuntimeException('Transfer decision: '.$label);};
 $reject=static function(callable $fn)use($must){try{$fn();}catch(DomainException $e){return;}$must(false,'request was accepted');};
 $w=kf_init('club-transfers-233');kf_store_init($w);kf_enable_shared_career($w);$club='kf-5-01';$other='kf-5-02';$owner='20';
 kf_claim($w,$owner,$club,'president');$w['clubs'][$club]['president']=true;$w['wallets'][$club]=50000;$w['wallets'][$other]=50000;
 $w['calendar']=kf_calendar_state($w);
 $deal=kf_market_catalog($w,$club,'free',10)[0];$p=$deal['player'];$pid=$p['id'];$budget=kf_balance($w,$club);
 $ref=kf_contract_request($w,$club,'market-free-sign',['player'=>$pid,'price'=>$deal['price']],true);
 $rows=kf_contract_public($w,$owner);
 $must($rows[0]['direction']==='buy'&&$rows[0]['canSign']&&!isset($rows[0]['data'])&&kf_balance($w,$club)===$budget,'incoming quote awaits signature');
 $w['employees'][$club]['manager']=['role'=>'manager','uid'=>'30','login'=>'test-manager','salaryKC'=>20,'endSeason'=>3,'target'=>8];
 $initial=kf_contract_public($w,'30')[0];$must(!$initial['canSign']&&$initial['canReview'],'employee can review without spending');
 $reject(fn()=>kf_contract_review($w,$club,'31',['id'=>$ref,'accept'=>true]));
 kf_contract_review($w,$club,'30',['id'=>$ref,'accept'=>true]);$reviewed=kf_contract_public($w,$owner)[0];
 $must($reviewed['managerReview']['accept']===true&&kf_balance($w,$club)===$budget,'recommendation leaves club wallet intact');
 $reject(fn()=>kf_contract_review($w,$club,'30',['id'=>$ref,'accept'=>false]));
 kf_contract_sign($w,$club,['id'=>$ref,'accept'=>true]);$signed=kf_contract_public($w,$owner)[0];
 $must($signed['signedTeam']==='main'&&$signed['status']==='signed'&&$signed['player']===$pid&&kf_balance($w,$club)===$budget-$deal['price'],'real registration and single charge');
 $reject(fn()=>kf_contract_sign($w,$club,['id'=>$ref,'accept'=>true]));
 $ps=kf_roster($w,$club);$y=kf_youth_roster($w,$club);$w['fatigue'][$pid]=28;
 $w['inventory'][$club]=['logos'=>1,'kits'=>[],'services'=>['rename'=>1]];
 kf_apply_club_style($w,$club,$owner,'service',['type'=>'rename','name'=>'Новая Ашильта']);
 kf_apply_club_style($w,$club,$owner,'crest',['mode'=>'standard','color'=>'#2a6385']);
 $w=json_decode(json_encode($w,JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR);
 $must(kf_roster($w,$club)===$ps&&kf_youth_roster($w,$club)===$y&&kf_fatigue($w,$pid)===28,'full roster and fatigue after rename, crest and reload');
 $must(kf_club_overview($w,$club)['players']===count($ps)&&in_array($pid,array_column(kf_public($w,$owner)['development']['main'],'id'),true),'club pages include the signed player');
 $p=array_values(array_filter(kf_roster($w,$club),fn($q)=>$q['id']!==$pid&&kf_can_sell($ps,$q)))[0];
 kf_outgoing_list($w,$club,['player'=>$p['id'],'mode'=>'sale','term'=>10]);
 $listing=array_key_last($w['outgoingListings']);$fee=max(1000,kf_transfer_quote($p,$w)*2);
 $key=kf_contract_request($w,$club,'outgoing-sale',['id'=>$listing,'buyer'=>$other,'price'=>$fee]);
 $public=array_column(kf_contract_public($w,$owner),null,'id')[$key];
 $must($public['direction']==='sell'&&$public['otherClub']===$other&&$public['amount']===-$fee&&in_array($p['id'],array_column(kf_roster($w,$club),'id'),true),'outgoing decision explicitly marked; player still registered');
 kf_contract_sign($w,$club,['id'=>$key,'accept'=>false]);$must(kf_roster($w,$club)===$ps,'declining sale does not remove a footballer');
 $w['marketNegotiations'][$club]['star-mock']=['season'=>$w['season'],'owner'=>$owner,'acceptedDay'=>kf_clock($w),'condition'=>['kind'=>'price','target'=>0,'price'=>100]];
 kf_counter_decide($w,$club,$owner,['player'=>'star-mock','accept'=>false]);$must(!isset($w['marketNegotiations'][$club]['star-mock']),'declining terms cancels the offer');
 echo "PASS buying and selling decisions, director and manager rights, signing, roster after styling, decline and serialized reload\n";
}
kf_test_transfer_decisions_and_club_identity();


$fireWorld=kf_init('dismiss-staff-test');kf_store_init($fireWorld);kf_enable_shared_career($fireWorld);$fireClub='kf-5-01';$fireUid='9521';kf_claim($fireWorld,$fireUid,$fireClub);$fireWorld['clubs'][$fireClub]['profession']='president';$fireWorld['clubs'][$fireClub]['president']=true;$fireWorld['clubs'][$fireClub]['coaches']['youth']=['tier'=>'red','enabled'=>true];$fireWorld['clubs'][$fireClub]['psychologists']['red']=true;$fireWorld['clubs'][$fireClub]['clubManager']=['tier'=>'red','enabled'=>true];$fireWorld['medicalStaff'][$fireClub]=['masseur','surgeon'];$fireWorld['scoutStaff'][$fireClub]['basic']=true;$fireWorld['wallets'][$fireClub]=9876;
$before=$fireWorld;try{kf_staff_dismiss($fireWorld,$fireClub,'9522',['kind'=>'coach','slot'=>'youth','confirm'=>true]);throw new RuntimeException('unauthorized staff dismissal');}catch(DomainException $e){}ck($fireWorld===$before,'other account cannot dismiss');
foreach([['coach','youth'],['psychologist','red'],['medical',KF_DOCTOR],['scout','basic'],['manager','manager']] as [$kind,$slot])kf_staff_dismiss($fireWorld,$fireClub,$fireUid,['kind'=>$kind,'slot'=>$slot,'confirm'=>true]);
ck(!isset($fireWorld['clubs'][$fireClub]['coaches']['youth'])&&!isset($fireWorld['clubs'][$fireClub]['psychologists']['red'])&&!isset($fireWorld['clubs'][$fireClub]['clubManager'])&&!isset($fireWorld['scoutStaff'][$fireClub]['basic'])&&$fireWorld['medicalStaff'][$fireClub]===[]&&kf_balance($fireWorld,$fireClub)===9876,'dismiss staff without refund or unrelated changes');
$fireWorld['clubs'][$fireClub]['profession']='coach';$fireWorld['clubs'][$fireClub]['president']=false;$fireWorld['clubs'][$fireClub]['coaches']['keeper']=['tier'=>'red','enabled'=>true];$before=$fireWorld;try{kf_staff_dismiss($fireWorld,$fireClub,$fireUid,['kind'=>'medical','slot'=>'surgeon','confirm'=>true]);throw new RuntimeException('coach dismissed medical specialist');}catch(DomainException $e){}ck($fireWorld===$before,'coach cannot dismiss medical staff');kf_staff_dismiss($fireWorld,$fireClub,$fireUid,['kind'=>'coach','slot'=>'keeper','confirm'=>true]);ck(!isset($fireWorld['clubs'][$fireClub]['coaches']['keeper']),'coach can dismiss keeper specialist');
echo "PASS confirmed staff dismissal and permissions\n";

$pw=kf_init('president-tactics-policy');kf_store_init($pw);kf_enable_shared_career($pw);$cid='kf-5-01';$owner='9901';kf_claim($pw,$owner,$cid);$pw['clubs'][$cid]['president']=true;$pw['clubs'][$cid]['profession']='president';$pw['wallets'][$cid]=10000;kf_deliver($pw,$cid,'coach-main-platinum');
ck(kf_tactics_locked($pw,$cid)&&kf_tactics_locked($pw,$cid,true),'delegation requires express consent');
kf_tactic_control($pw,$cid,$owner,['mode'=>'delegate']);kf_tactic_control($pw,$cid,$owner,['mode'=>'delegate','youth'=>true]);
kf_staff_prepare($pw,$cid,false,null,'initial');$plan=$pw['tactics'][$cid];$plan['style']='defense';kf_user_tactics($pw,$cid,$owner,$plan);ck(kf_tactics_locked($pw,$cid)&&!kf_tactics_locked($pw,$cid,true),'separate president locks');$saved=$pw['tactics'][$cid];kf_staff_task_set($pw,$cid,['role'=>'main','task'=>'attack']);kf_staff_prepare($pw,$cid,false,null,'next-prep');ck($pw['tactics'][$cid]===$saved,'coach cannot overwrite saved plan');$proposal=$pw['tacticProposals'][$cid]['main'];ck($proposal['cfg']['style']==='attack','coach submits alternate plan');kf_tactic_control($pw,$cid,$owner,['mode'=>'reject','id'=>$proposal['id']]);ck($pw['tactics'][$cid]===$saved,'rejected plan unchanged');
kf_tactic_control($pw,$cid,$owner,['mode'=>'delegate']);kf_staff_prepare($pw,$cid,false,null,'delegate-prep');ck(!kf_tactics_locked($pw,$cid)&&$pw['tactics'][$cid]['style']==='attack','delegated coach plan applied');
kf_sport_goal_set($pw,$cid,$owner,['goal'=>'promotion']);ck(kf_sport_goal($pw,$cid)['goal']==='promotion','president season goal');$tables=[];for($l=1;$l<=5;$l++)$tables[$l]=kf_rows($pw,$l);kf_sport_goal_finish($pw,$tables,[$cid=>4]);ck(kf_sport_goal($pw,$cid)['status']==='achieved','actual promotion evaluates goal');echo "PASS president tactic authority, AI consent, delegation and season goals\n";

$pwTest=kf_init('president-settings');kf_store_init($pwTest);kf_enable_shared_career($pwTest);
$prUid='72111';$prClub='kf-5-01';kf_claim($pwTest,$prUid,$prClub,'president');$pwTest['clubs'][$prClub]['president']=true;
kf_manager_ensure($pwTest,$prUid);$prData=$pwTest['managers'][$prUid];kf_xp_init($prData);
$edit=['op'=>'person-xp','club'=>$prClub,'request'=>'77777777-1111-4111-8111-111111111111','reason'=>'Test','expectedCoachXP'=>0,'expectedManagerXP'=>0,'presidentSettings'=>['expectedXP'=>0,'expectedTotal'=>kf_xp_total($prData),'level'=>4,'progress'=>7,'before'=>$prData['skillAttributes']['president'],'skills'=>array_fill_keys(kf_xp_keys('president'),25)]];
kf_admin_account_action($pwTest,$prUid,$edit);
ck(kf_club_role_level($pwTest,$prClub,'president')===4&&$pwTest['managers'][$prUid]['skillAttributes']['president']['finance']===25&&kf_president_income($pwTest,$prClub,100)===106,'president settings');
$edit['request']='77777777-1111-4111-8111-111111111112';
try{kf_admin_account_action($pwTest,$prUid,$edit);ck(false,'stale president change');}catch(DomainException $e){}
echo "PASS president settings and stale edit protection\n";

ck(kf_tactic_policy($pwTest,$prClub,false)['owner']===$prUid&&kf_tactic_policy($pwTest,$prClub,true)['owner']===$prUid,'initial policy identifies president');

// One hire listing is public, but old product IDs stay usable by already approved contracts.
$w=kf_init('single-manager');kf_store_init($w);kf_enable_shared_career($w);$id='kf-5-01';kf_claim($w,'992',$id);$w['wallets'][$id]=10000;kf_become_president($w,$id,['price'=>kf_president_price($w)]);
$listed=array_values(array_filter(kf_store_public($w,'992')['shop'],fn($p)=>$p['type']==='club-manager'));
ck(array_column($listed,'id')===['club-manager-red']&&$listed[0]['name']==='Менеджер','single published manager');
$before=$w;
try{kf_contract_request($w,$id,'purchase',['product'=>'club-manager-platinum']);throw new RuntimeException('retired manager negotiable');}catch(DomainException $e){}
try{kf_shop_purchase($w,$id,'club-manager-gold',[]);throw new RuntimeException('retired manager purchasable');}catch(DomainException $e){}
ck($w===$before,'legacy hires rejected without changes');
kf_contract_execute($w,$id,'992','purchase',['product'=>'club-manager-platinum','expectedPrice'=>$w['shop']['club-manager-platinum']['price']]);
ck($w['clubs'][$id]['clubManager']['tier']==='platinum','existing manager contract stays compatible');
echo "PASS single manager listing and preserved existing hire contracts\n";
$w=kf_init('single-staff');kf_store_init($w);$id='kf-5-01';kf_claim($w,'993',$id);$w['wallets'][$id]=10000;
$shop=kf_store_public($w,'993')['shop'];
foreach(['coach-main'=>1538,'coach-keeper'=>600,'coach-youth'=>450,'coach-reserve'=>585,'psychologist'=>530] as $role=>$price){
 $cards=array_values(array_filter($shop,fn($p)=>$p['type']===$role));
 ck(count($cards)===1&&$cards[0]['id']===$role.'-standard'&&$cards[0]['price']===$price,'one averaged offer '.$role);
}
$before=$w;
try{kf_specialist_hire($w,$id,'993',['product'=>'coach-youth-green','expectedPrice'=>650]);throw new RuntimeException('retired specialist accepted');}catch(DomainException $e){}
ck($w===$before,'retired direct specialist hire rejected');
kf_deliver($w,$id,'psychologist-red');
$before=$w;
try{kf_specialist_hire($w,$id,'993',['product'=>'psychologist-standard','expectedPrice'=>530]);throw new RuntimeException('second psychologist accepted');}catch(DomainException $e){}
ck($w===$before,'no duplicate and old psychologist preserved');
$migration=$w;unset($migration['shop']['coach-keeper-standard']);$migration['shopVersion']=6;$migration['shop']['coach-keeper-red']['price']=450;
ck(kf_store_init($migration)&&$migration['shop']['coach-keeper-standard']['price']===650&&$migration['shop']['coach-keeper-red']['price']===450&&!kf_store_init($migration),'migration averages configured prices without rewriting legacy items');
echo "PASS single specialists at averaged prices and unchanged legacy contracts and staff\n";
$before=$w;
try{kf_scout_hire_new($w,$id,['tier'=>'pro','price'=>kf_scout_tiers($w)['pro']['hire']]);throw new RuntimeException('retired scout offered');}catch(DomainException $e){}
ck($w===$before,'legacy scout offer rejected without spending');
kf_scout_hire_new($w,$id,['tier'=>'elite','price'=>kf_scout_tiers($w)['elite']['hire']]);
ck(kf_scout_count($w,$id,'elite')===1&&kf_scout_public($w,'993')['hireOffer']==='elite','one scout offer for new hires');
echo "PASS single scout offer and existing expeditions supported\n";
