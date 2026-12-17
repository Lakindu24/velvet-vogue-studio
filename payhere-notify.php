<?php
require __DIR__.'/includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!gateway_ready()){http_response_code(400);exit;}
$c=config();$m=post('merchant_id');$ref=post('order_id');$amt=post('payhere_amount');$cur=post('payhere_currency');$status=post('status_code');$sig=post('md5sig');
if(!hash_equals($c['merchant_id'],$m)||$cur!=='LKR'||!preg_match('/^\d+\.\d{2}$/',$amt)||!in_array($status,['2','0','-1','-2','-3'],true)||!hash_equals(notify_hash($m,$ref,$amt,$cur,$status,$c['merchant_secret']),strtoupper($sig))){http_response_code(400);exit('Invalid notification');}
$pdo=db();$pdo->beginTransaction();try{$o=one('SELECT * FROM orders WHERE reference=? FOR UPDATE',[$ref]);if(!$o||$o['payment_method']!=='payhere'||cents($o['total'])!==cents($amt)){ $pdo->rollBack();http_response_code(400);exit('Order mismatch');}
if($status==='2'&&!in_array($o['payment_status'],['paid','chargeback'],true)){run("UPDATE orders SET payment_status='paid',status=?,gateway_id=? WHERE id=?",[$o['stock_released']?'Review':'Placed',substr(post('payment_id'),0,120),$o['id']]);}
elseif(in_array($status,['-1','-2'],true)&&$o['payment_status']==='pending'){release_stock($o);run('UPDATE orders SET payment_status=?,status=? WHERE id=?',[$status==='-1'?'cancelled':'failed','Cancelled',$o['id']]);}
elseif($status==='-3'&&$o['payment_status']==='paid'){run("UPDATE orders SET payment_status='chargeback',status='Review' WHERE id=?",[$o['id']]);}
$pdo->commit();echo 'OK';}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log((string)$e);http_response_code(500);}
