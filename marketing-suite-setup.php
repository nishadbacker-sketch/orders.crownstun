<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';define('CROWN_MARKETING_SUITE',true);require __DIR__.'/marketing-suite-core.php';
try{
 $cmd=$argv[1]??'--check';if(!in_array($cmd,['--install','--check'],true))throw new DomainException('Use --install after backup, or --check.');
 $d=db();
 if($cmd==='--install'){
  foreach(['marketing-suite.sql','marketing-viewers.sql'] as $migration){
   $sql=file_get_contents(__DIR__.'/'.$migration);if(!$sql)throw new RuntimeException('Migration missing.');
   foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$d->exec($statement);
  }
  // Import existing account references only. Never infer a grant or enable sync.
  $q=$d->query('SELECT id,name,meta_account_id FROM marketing_clients WHERE archived=0 AND meta_account_id IS NOT NULL');
  $add=$d->prepare("INSERT INTO marketing_accounts(client_id,provider,external_id,label,sync_requested) VALUES(?,'meta',?,?,0) ON DUPLICATE KEY UPDATE id=id");
  foreach($q->fetchAll() as $c)if(preg_match('/^[0-9]{5,32}$/D',$c['meta_account_id']))$add->execute([$c['id'],$c['meta_account_id'],mb_substr($c['name'],0,145).' · Meta Ads']);
 }
 foreach(['marketing_workspace_records','marketing_accounts','marketing_provider_objects','marketing_account_insights','marketing_sync_events','marketing_viewers','marketing_detail_snapshots','marketing_detail_health','marketing_messaging_insights','marketing_connector_imports'] as $table){$d->query('SELECT 1 FROM '.$table.' LIMIT 1');echo $table.": PASS\n";}
 echo 'Registered clients: '.(int)$d->query('SELECT COUNT(*) FROM marketing_clients WHERE archived=0')->fetchColumn()."\n";
 echo 'Platform references: '.(int)$d->query('SELECT COUNT(*) FROM marketing_accounts')->fetchColumn()."\n";
 echo 'Meta API config: '.(is_readable(dirname(__DIR__).'/crownstun-marketing-platforms.php')?'present; authorization not verified':'not provisioned')."\n";
 echo "Existing reporting, recipients, SMTP and advertising unchanged.\n";
}catch(Throwable $e){fwrite(STDERR,($e instanceof DomainException?$e->getMessage():'Suite setup failed. Check database and deployment.')."\n");exit(1);}
