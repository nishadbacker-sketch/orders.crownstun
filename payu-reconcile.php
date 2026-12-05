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
 if(($c['auto_balance']??false)===true&&$c['mode']==='live'){
 $q=$d->query("SELECT b.id FROM agency_bookings b JOIN (SELECT booking_id,SUM(amount_paise) paid FROM agency_payments GROUP BY booking_id) p ON p.booking_id=b.id WHERE b.stage='Ready for launch' AND p.paid>=b.advance_paise AND p.paid<b.total_paise AND MOD(b.total_paise-p.paid,100)=0 AND NOT EXISTS(SELECT 1 FROM agency_payu_links l WHERE l.booking_id=b.id AND (l.purpose='balance' OR l.state<>'verified')) ORDER BY b.id LIMIT 3");foreach($q->fetchAll() as $b){try{agency_payu_process((int)$b['id'],'balance','create');echo 'Balance link prepared for booking '.$b['id']."\n";}catch(Throwable $e){echo 'Balance link needs review for booking '.$b['id']."\n";}}
 }
 }finally{flock($lock,LOCK_UN);fclose($lock);}
}catch(Throwable $e){fwrite(STDERR,"Scheduled reconciliation unavailable; check configuration and migrations.\n");exit(1);}
