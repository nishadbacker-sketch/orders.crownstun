<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
define('CROWNSTUN_MARKETING_INTERNAL',true);define('CROWN_MARKETING_SUITE',true);
require __DIR__.'/marketing-report-core.php';require __DIR__.'/marketing-suite-core.php';require __DIR__.'/marketing-meta-core.php';require __DIR__.'/marketing-native-core.php';require __DIR__.'/marketing-native-render.php';
function nr_client(PDO $d,int $id):array{
 $c=ms_client($d,$id);if(!is_string($c['meta_account_id'])||!preg_match('/^[0-9]{5,32}$/D',$c['meta_account_id']))throw new DomainException('primary_meta_account_required');
 return $c;
}
function nr_preview(PDO $d,array $c,DateTimeImmutable $now):void{
 $local=$now->setTimezone(new DateTimeZone($c['report_timezone']));$date=$local->format('Y-m-d');
 $snapshot=nr_collect($d,$c,$now);
 $payload=nr_payload($c,$snapshot,$snapshot['state']==='stopped'?'final':'daily',$date);$x=mk_report_input($payload,$c);
 $d->prepare('INSERT INTO marketing_native_previews(client_id,report_date,report_kind,observed_state,digest,html_body,plain_body,pdf,metrics_json,generated_at) VALUES(?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE report_date=VALUES(report_date),report_kind=VALUES(report_kind),observed_state=VALUES(observed_state),digest=VALUES(digest),html_body=VALUES(html_body),plain_body=VALUES(plain_body),pdf=VALUES(pdf),metrics_json=VALUES(metrics_json),generated_at=UTC_TIMESTAMP()')->execute([$c['id'],$date,$x['kind'],$snapshot['state'],$x['digest'],$x['html'],$x['plain'],$x['pdf'],$x['metrics']]);
 echo 'Client '.$c['id'].": preview generated, no email queued or sent.\n";
 echo 'Preview digest: '.$x['digest']."\n";
}
function nr_config_write(array $cfg):void{
 $path=dirname(__DIR__).'/crownstun-marketing-config.php';
 if(!is_readable($path)||is_link($path))throw new DomainException('existing_private_reporting_config_required');
 $tmp=$path.'.'.bin2hex(random_bytes(12)).'.tmp';$old=umask(0077);
 try{
  $v="<?php\nreturn ".var_export($cfg,true).";\n";
  $f=fopen($tmp,'x');if(!$f)throw new RuntimeException('config_write_failed');
  try{if(fwrite($f,$v)!==strlen($v)||!fflush($f))throw new RuntimeException('config_write_failed');}finally{fclose($f);}
  if(!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('config_commit_failed');
 }finally{umask($old);if(is_file($tmp))@unlink($tmp);}
}
try{
 $cmd=$argv[1]??'--check';$d=db();$now=new DateTimeImmutable('now',new DateTimeZone('UTC'));
 if($cmd==='--install'){
  // Explicit additive setup only. Never replace existing reporting rows.
  $q=$d->query("SHOW COLUMNS FROM marketing_reports LIKE 'source'");$field=$q->fetch();
  if(!$field)throw new DomainException('reporting_schema_missing');
  if($field['Type']==="enum('signed_worker','legacy_relay')")$d->exec("ALTER TABLE marketing_reports MODIFY source ENUM('signed_worker','legacy_relay','native_worker') NOT NULL");
  elseif($field['Type']!=="enum('signed_worker','legacy_relay','native_worker')")throw new DomainException('unexpected_report_source_schema');
  foreach(explode(';',file_get_contents(__DIR__.'/marketing-native.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
  echo "Native reporting tables installed. Existing reports and recipients preserved.\n";
 }
 if(in_array($cmd,['--install','--check'],true)){
  foreach(['marketing_native_previews','marketing_native_episode'] as $t){$d->query('SELECT 1 FROM '.$t.' LIMIT 1');echo $t.": PASS\n";}
  $root=dirname(__DIR__);echo 'Approved letterhead file: '.(is_readable($root.'/Crownstun_Strategy_Group_Letterhead_Final_A4.pdf')?'present; visual review required':'missing')."\n";
  echo 'PDF library: '.(is_readable($root.'/crownstun-pdf/vendor/autoload.php')?'present':'missing')."\n";
  $cfg=mk_report_config();echo 'Native delivery bindings: '.count($cfg['native_clients']??[])."\n";
  echo 'Mail worker: '.(($cfg['worker_enabled']??false)===true?'enabled':'disabled')."\n";
  echo "No mail sent. Existing automation unchanged.\n";exit;
 }
 if(!in_array($cmd,['--preview','--run','--enable','--disable'],true))throw new DomainException('Usage: --install | --check | --preview CLIENT_ID | --run | --enable CLIENT_ID PREVIEW_DIGEST DAILY_SMTP_QUOTA | --disable CLIENT_ID');
 $lock=(int)$d->query("SELECT GET_LOCK('crownstun_native_report_v1',0)")->fetchColumn();if($lock!==1){echo "Native reporting already running.\n";exit;}
 try{
  if($cmd==='--preview'){nr_preview($d,nr_client($d,ms_id($argv[2]??null)),$now);exit;}
  $cfg=mk_report_config();
  if($cmd==='--enable'||$cmd==='--disable'){
   $id=ms_id($argv[2]??null);$c=nr_client($d,$id);
   if($cmd==='--disable'){
    if(isset($cfg['native_clients'][$id]))$cfg['native_clients'][$id]['delivery_enabled']=false;
    nr_config_write($cfg);echo "Native delivery disabled for client. Existing queued items will require review; no mail sent.\n";exit;
   }
   if(mk_legacy_blocks($cfg,$id))throw new DomainException('legacy_delivery_still_active_do_not_cut_over');
   foreach(($cfg['producers']??[]) as $b)if(($b['delivery_enabled']??false)===true&&(int)($b['client_id']??0)===$id)throw new DomainException('another_producer_enabled');
   $digest=$argv[3]??'';$quota=ms_id($argv[4]??null);if($quota>10000)throw new DomainException('verify_smtp_quota');
   $q=$d->prepare('SELECT digest,generated_at FROM marketing_native_previews WHERE client_id=?');$q->execute([$id]);$preview=$q->fetch();
   if(!$preview||!hash_equals($preview['digest'],$digest)||strtotime($preview['generated_at'].' UTC')<time()-86400*7)throw new DomainException('review_recent_preview_and_provide_exact_digest');
   if(!$c['reporting_requested'])throw new DomainException('reporting_disabled');
   $q=$d->prepare('SELECT COUNT(*) FROM marketing_recipients WHERE client_id=? AND active=1');$q->execute([$id]);if(!(int)$q->fetchColumn())throw new DomainException('no_active_recipients');
   // Quota covers the shared sender; do not change other clients' existing limit silently.
   if(($cfg['worker_enabled']??false)===true&&($cfg['daily_send_limit']??0)!==$quota)throw new DomainException('shared_worker_quota_conflict');
   define('CROWNSTUN_ADMIN_CONTROLLER',true);require __DIR__.'/mail-auth.php';$mail=crown_mail_config();
   if(($mail['enabled']??false)!==true)throw new DomainException('smtp_disabled');
   crown_smtp_authenticate($mail,false);
   $from=$now->setTimezone(new DateTimeZone($c['report_timezone']))->modify('+1 day')->format('Y-m-d');
   $cfg['native_clients'][$id]=['client_id'=>$id,'meta_account_id'=>$c['meta_account_id'],'delivery_enabled'=>true,'from'=>$from];
   $cfg['worker_enabled']=true;$cfg['daily_send_limit']=$quota;nr_config_write($cfg);
   echo 'Native report delivery authorized from '.$from.". No report sent. Configure generation and delivery cron only after review.\n";exit;
  }
  $bindings=$cfg['native_clients']??[];
  if(!$bindings||($cfg['worker_enabled']??false)!==true){echo "Native reporting disabled; no report queued.\n";exit;}
  foreach($bindings as $id=>$binding){
   if(($binding['delivery_enabled']??false)!==true)continue;
   try{
    $c=nr_client($d,(int)$id);if(!$c['reporting_requested']||!nr_due($c,$now))continue;
    $date=$now->setTimezone(new DateTimeZone($c['report_timezone']))->format('Y-m-d');
    $b=mk_native_binding($cfg,(int)$id,$c['meta_account_id'],$date);if(!$b)continue;
    $q=$d->prepare('SELECT id FROM marketing_reports WHERE client_id=? AND report_date=?');$q->execute([$id,$date]);if($q->fetchColumn())continue;
    $q=$d->prepare("SELECT COUNT(*) FROM marketing_deliveries md JOIN marketing_reports mr ON mr.id=md.report_id WHERE mr.client_id=? AND mr.source='native_worker' AND md.status IN ('queued','sending','review')");$q->execute([$id]);if((int)$q->fetchColumn()){echo 'Client '.$id.": prior delivery requires review; no new report queued.\n";continue;}
    $snapshot=nr_collect($d,$c,$now);
    $q=$d->prepare('SELECT episode_open FROM marketing_native_episode WHERE client_id=?');$q->execute([$id]);$open=(bool)$q->fetchColumn();
    $kind=nr_kind($snapshot['state'],$open?'daily':null,(bool)$c['final_report_requested']);
    if($kind===null){
     if($open&&$snapshot['state']==='stopped'&&!$c['final_report_requested'])$d->prepare('UPDATE marketing_native_episode SET episode_open=0,updated_at=UTC_TIMESTAMP() WHERE client_id=?')->execute([$id]);
     continue;
    }
    $payload=nr_payload($c,$snapshot,$kind,$date);
    // Recheck ownership just before enqueue. No direct SMTP from generator.
    $fresh=mk_report_config();$b=mk_native_binding($fresh,(int)$id,$c['meta_account_id'],$date);if(!$b)continue;
    $r=mk_enqueue($d,$b,$payload,'native_worker',$snapshot['state']);
    echo 'Client '.$id.': '.$r['status']."\n";
   }catch(Throwable $e){echo 'Client '.(int)$id.': report unavailable; check Meta access, PDF template and report data. No new email queued on generation failure.'."\n";}
  }
 }finally{$d->query("SELECT RELEASE_LOCK('crownstun_native_report_v1')");}
}catch(Throwable $e){fwrite(STDERR,($e instanceof DomainException?$e->getMessage():($e instanceof MsMetaRequestException?$e->getMessage():'Native report operation failed; check server configuration and dependencies.'))."\n");exit(1);}
