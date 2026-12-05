<?php
// Hostinger cron invokes this file using PHP CLI, never HTTP.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';define('CROWNSTUN_ADMIN_CONTROLLER',true);
require __DIR__.'/payu-auth.php';require __DIR__.'/payu-links.php';require __DIR__.'/agency-mail.php';
try{
 $c=crown_payu_config();if(($c['enabled']??false)!==true||($c['auto_verify']??false)!==true){echo "PayU scheduled reconciliation disabled.\n";exit;}
 $lock=fopen(dirname(__DIR__).'/crownstun-payu-reconcile.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){echo "Reconciliation already running or lock unavailable.\n";exit;}
 try{
 $d=db();$q=$d->prepare("SELECT l.id,l.booking_id,l.purpose FROM agency_payu_links l LEFT JOIN agency_payu_poll p ON p.link_id=l.id WHERE l.mode=? AND l.state IN ('reserved','open') AND (p.checked_at IS NULL OR p.checked_at<UTC_TIMESTAMP()-INTERVAL 5 MINUTE) ORDER BY COALESCE(p.checked_at,'1970-01-01 00:00:00'),l.id LIMIT 5");$q->execute([$c['mode']]);$rows=$q->fetchAll();
 foreach($rows as $row){
 $result='checked';
 try{agency_payu_process((int)$row['booking_id'],$row['purpose'],'refresh');}catch(Throwable $e){$result='needs_review';}
 $d->prepare('INSERT INTO agency_payu_poll(link_id,checked_at,result) VALUES (?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE checked_at=VALUES(checked_at),result=VALUES(result)')->execute([$row['id'],$result]);
 echo 'Link '.$row['id'].': '.$result."\n";
 }
 }finally{flock($lock,LOCK_UN);fclose($lock);}
}catch(Throwable $e){fwrite(STDERR,"Scheduled reconciliation unavailable; check configuration and migrations.\n");exit(1);}
