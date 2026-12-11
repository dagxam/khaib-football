<?php
define('KF_WORLD_TEST',true);require __DIR__.'/../../public/api/world.php';require __DIR__.'/../../public/api/payment-lib.php';
function verify($v,$msg){if(!$v)throw new RuntimeException($msg);}
$o=['id'=>'order1','provider_id'=>'pid','rub'=>199,'mode'=>'test'];
$p=['id'=>'pid','amount'=>['value'=>'199.00','currency'=>'RUB'],'metadata'=>['order'=>'order1'],'test'=>true,'paid'=>true,'status'=>'succeeded','confirmation'=>['confirmation_url'=>'https://yoomoney.ru/checkout']];
verify(kf_payment_matches($o,$p),'valid payment');
foreach([['amount'=>['value'=>'1.00','currency'=>'RUB']],['test'=>false],['metadata'=>['order'=>'other']],['id'=>'other']] as $bad)verify(!kf_payment_matches($o,array_replace($p,$bad)),'reject mismatch');
verify(kf_payment_url($p)==='https://yoomoney.ru/checkout','trusted URL');
verify(kf_payment_url(['confirmation'=>['confirmation_url'=>'https://yoomoney.ru.evil.example']])===null,'reject foreign URL');
verify(kf_payment_url(['confirmation'=>['confirmation_url'=>'http://yoomoney.ru']])===null,'reject insecure URL');
echo "PASS payment amount, currency, order, mode and redirect validation\n";
$world=kf_init('purchase-target');kf_store_init($world);kf_enable_shared_career($world);
$uid='4103';$club='kf-5-01';kf_claim($world,$uid,$club);
$order=['account_id'=>$uid,'kc'=>500,'request_json'=>json_encode(['metadata'=>['club'=>$club],'_receiptEmail'=>'receipt@example.org'])];
verify(kf_payment_target($world,$order)===$club,'correct club');
verify(!isset(kf_payment_body($order)['_receiptEmail']),'NPD address stays on the server');
kf_release_manager($world,$uid);kf_claim($world,$uid,'kf-5-02');
verify(kf_payment_target($world,$order)===null,'no transfer of payments to another club');
echo "PASS club binding and private receipt address\n";
