<?php
declare(strict_types=1);
// CLI only; run from a hosting cron, not a web request.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
define('CROWNSTUN_MARKETING_INTERNAL',true);
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require __DIR__.'/marketing-report-core.php';
require __DIR__.'/mail-auth.php';
try{
 $cfg=mk_report_config();
 if(($cfg['worker_enabled']??false)!==true){echo "Marketing worker disabled\n";exit;}
 $limit=$cfg['daily_send_limit']??0;
 if(!is_int($limit)||$limit<1||$limit>10000)throw new DomainException('Set a verified daily mail quota before enabling.');
 $mail=crown_mail_config();if(($mail['enabled']??false)!==true)throw new DomainException('SMTP disabled');
 $d=db();$d->exec("SET time_zone = '+00:00'");$lock=$d->query("SELECT GET_LOCK('crownstun_marketing_worker_v1',0)")->fetchColumn();
 if((int)$lock!==1){echo "Worker already running\n";exit;}
 try{
  // A crash during SMTP is ambiguous. Never retry such deliveries automatically.
  $d->exec("UPDATE marketing_deliveries SET status='review' WHERE status='sending'");
  $sent=(int)$d->query("SELECT COUNT(*) FROM marketing_deliveries WHERE status IN ('accepted','review','sending') AND updated_at>=UTC_DATE()")->fetchColumn();
  $budget=min(5,max(0,$limit-$sent));
  for($i=0;$i<$budget;$i++){
   $d->beginTransaction();
   $q=$d->query("SELECT md.id AS delivery_id,md.email,md.recipient_id,mr.*,mc.meta_account_id,mc.archived,mc.reporting_requested,mc.final_report_requested FROM marketing_deliveries md JOIN marketing_reports mr ON mr.id=md.report_id JOIN marketing_clients mc ON mc.id=mr.client_id WHERE md.status='queued' AND mr.source IN ('signed_worker','native_worker') ORDER BY md.id LIMIT 1 FOR UPDATE");
   $r=$q->fetch();
   if(!$r){$d->commit();break;}
   $allowed=false;
   if($r['source']==='native_worker')$allowed=mk_native_binding($cfg,(int)$r['client_id'],(string)$r['meta_account_id'],$r['report_date'])!==null;
   else foreach(($cfg['producers']??[]) as $binding){
    if(($binding['delivery_enabled']??false)===true&&(int)($binding['client_id']??0)===(int)$r['client_id']&&($binding['meta_account_id']??null)===$r['meta_account_id']){$allowed=true;break;}
   }
   if(mk_legacy_blocks($cfg,(int)$r['client_id']))$allowed=false;
   if(!$allowed){$d->rollBack();echo "Pending client not enabled; no mail sent\n";break;}
   $q=$d->prepare('SELECT COUNT(*) FROM marketing_recipients WHERE id=? AND client_id=? AND email=? AND active=1');
   $q->execute([$r['recipient_id'],$r['client_id'],$r['email']]);
   if($r['archived']||!$r['reporting_requested']||($r['report_kind']==='final'&&!$r['final_report_requested'])||!(int)$q->fetchColumn()){
    $d->prepare("UPDATE marketing_deliveries SET status='cancelled' WHERE id=?")->execute([$r['delivery_id']]);$d->commit();continue;
   }
   $message=mk_mime($r,$r['email']);
   $d->prepare("UPDATE marketing_deliveries SET status='sending' WHERE id=?")->execute([$r['delivery_id']]);$d->commit();
   try{crown_smtp_authenticate($mail,false,['recipient'=>$r['email'],'message'=>$message]);$status='accepted';}
   catch(Throwable $e){$status='review';}
   $d->prepare("UPDATE marketing_deliveries SET status=? WHERE id=? AND status='sending'")->execute([$status,$r['delivery_id']]);
   echo $status."\n";if($status==='review')break;
  }
 }finally{if($d->inTransaction())$d->rollBack();$d->query("SELECT RELEASE_LOCK('crownstun_marketing_worker_v1')");}
}catch(Throwable $e){if(isset($d)&&$d->inTransaction())$d->rollBack();fwrite(STDERR,"Marketing worker requires review; no automatic retry of ambiguous sends.\n");exit(1);}
