<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
define('CROWNSTUN_MARKETING_INTERNAL',true);
require __DIR__.'/marketing-report-core.php';
try{
 $cmd=$argv[1]??'--check';
 if(!in_array($cmd,['--setup-shadow','--check','--enable-portal-recipients'],true))throw new DomainException('Usage: php marketing-setup.php --setup-shadow META_ACCOUNT_ID OR --enable-portal-recipients OR --check');
 $d=db();
 if($cmd==='--setup-shadow'){
  $account=$argv[2]??'';
  if(!preg_match('/^[0-9]{5,32}$/D',$account))throw new DomainException('Provide the registered Meta account ID.');
  $q=$d->prepare('SELECT id,reporting_requested FROM marketing_clients WHERE meta_account_id=? AND archived=0');$q->execute([$account]);$c=$q->fetch();
  if(!$c)throw new DomainException('Register this client in the portal first.');
  $sql=file_get_contents(__DIR__.'/marketing-reporting.sql');
  if(!$sql)throw new DomainException('Migration file unavailable.');
  foreach(explode(';',$sql) as $statement){if(trim($statement)!=='')$d->exec($statement);}
  $path=dirname(__DIR__).'/crownstun-marketing-config.php';
  if(!file_exists($path)){
   $cfg=['legacy_archive_enabled'=>true,'legacy_binding'=>['client_id'=>(int)$c['id'],'meta_account_id'=>$account],'intake_enabled'=>false,'worker_enabled'=>false,'daily_send_limit'=>0,'producers'=>[]];
   // Exclusive create and private mode. Never overwrite existing deployment settings.
   $old=umask(0077);$fp=fopen($path,'x');umask($old);
   if(!$fp)throw new DomainException('Could not create private config; check ownership.');
   $v="<?php\nreturn ".var_export($cfg,true).";\n";
   try{if(fwrite($fp,$v)!==strlen($v))throw new DomainException('Private config write failed. Review before retry.');}finally{fclose($fp);}
   chmod($path,0600);
  }else echo "Existing private marketing configuration preserved.\n";
  echo "Additive report tables ready; legacy report archive setup complete.\n";
 }
 foreach(['marketing_clients','marketing_recipients','marketing_reports','marketing_deliveries'] as $t){$d->query('SELECT 1 FROM '.$t.' LIMIT 1');echo $t.": PASS\n";}
 $cfg=mk_report_config();
 if($cmd==='--enable-portal-recipients'){
  if(($cfg['legacy_archive_enabled']??false)!==true||($cfg['worker_enabled']??false)===true||($cfg['intake_enabled']??false)===true)throw new DomainException('Shadow archive must be enabled and independent sender disabled.');
  $client=mk_bound_client($d,$cfg['legacy_binding']??[]);
  if($client['report_timezone']!=='Asia/Kolkata')throw new DomainException('Legacy relay requires Asia/Kolkata.');
  $addresses=mk_bridge_recipients($d,$client);
  $legacy=require dirname(__DIR__).'/crownstun-report-relay-config.php';
  if(!is_array($legacy)||($legacy['enabled']??false)!==true)throw new DomainException('Existing relay is not enabled.');
  if(!isset($cfg['portal_recipients_from'])){
   $cfg['portal_recipients_from']=(new DateTimeImmutable('today',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
   $path=dirname(__DIR__).'/crownstun-marketing-config.php';
   $tmp=$path.'.'.bin2hex(random_bytes(8)).'.tmp';
   $old=umask(0077);$v="<?php\nreturn ".var_export($cfg,true).";\n";$n=file_put_contents($tmp,$v,LOCK_EX);umask($old);
   if($n!==strlen($v)||!chmod($tmp,0600)||!rename($tmp,$path)){@unlink($tmp);throw new DomainException('Private config update failed.');}
  }
  echo 'Portal recipient mode enabled for new reports from '.$cfg['portal_recipients_from'].'; active recipients: '.count($addresses)."\n";
 }
 echo 'Portal recipient mode: '.($cfg['portal_recipients_from']??'disabled')."\n";
 echo 'Legacy mirror: '.(($cfg['legacy_archive_enabled']??false)===true?'enabled':'disabled')."\n";
 if(($cfg['legacy_archive_enabled']??false)===true){
  $c=mk_bound_client($d,$cfg['legacy_binding']??[]);
  $q=$d->prepare('SELECT COUNT(*) FROM marketing_recipients WHERE client_id=? AND active=1');$q->execute([$c['id']]);echo 'Bound client active recipients (portal preferences): '.(int)$q->fetchColumn()."\n";
  $q=$d->prepare('SELECT COUNT(*) FROM marketing_reports WHERE client_id=?');$q->execute([$c['id']]);echo 'Archived reports: '.(int)$q->fetchColumn()."\n";
 }
 echo 'New intake: '.(($cfg['intake_enabled']??false)===true?'enabled':'disabled')."\n";
 echo 'New mail worker: '.(($cfg['worker_enabled']??false)===true?'enabled':'disabled')."\n";
 echo "No reports sent; legacy relay and scheduled automation unchanged.\n";
}catch(Throwable $e){fwrite(STDERR,($e instanceof DomainException?$e->getMessage():'Marketing setup failed; check database privileges and private configuration.')."\n");exit(1);}
