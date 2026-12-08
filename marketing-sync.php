<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';define('CROWN_MARKETING_SUITE',true);require __DIR__.'/marketing-suite-core.php';require __DIR__.'/marketing-meta-core.php';require __DIR__.'/marketing-detail-sync.php';
try{
 $path=dirname(__DIR__).'/crownstun-marketing-platforms.php';
 if(!is_readable($path)){echo "No private platform config. No sync performed.\n";exit(1);}
 $cfg=require $path;
 if(!is_array($cfg)||($cfg['enabled']??false)!==true){echo "Platform sync disabled.\n";exit;}
 $version=$cfg['meta_version']??'';$bindings=$cfg['meta_accounts']??[];
 if(!is_string($version)||!is_array($bindings))throw new RuntimeException('Invalid private config.');
 $d=db();if((int)$d->query("SELECT GET_LOCK('crownstun_meta_sync_v1',0)")->fetchColumn()!==1){echo "Sync already running.\n";exit;}
 try{
  $q=$d->query("SELECT a.* FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.provider='meta' AND a.sync_requested=1 AND c.archived=0 ORDER BY a.id");
  $accounts=$q->fetchAll();$failed=0;
  foreach($accounts as $a){
   $b=$bindings[$a['external_id']]??null;
   if(!is_array($b)||($b['client_id']??null)!==(int)$a['client_id']||!is_string($b['token']??null)||$b['token']===''){
    $d->prepare("UPDATE marketing_accounts SET sync_state='unverified' WHERE id=? AND sync_requested=1")->execute([$a['id']]);echo 'Account '.$a['id'].": credential binding required\n";$failed++;continue;
   }
   try{
    $get=static fn(string $p,array $params):array=>ms_meta_get($version,$p,$params,$b['token']);$base='act_'.$a['external_id'];
    $meta=$get($base,['fields'=>'account_id,currency,timezone_name']);
    $zone=$meta['timezone_name']??null;
    if(!is_string($zone)||!in_array($zone,DateTimeZone::listIdentifiers(),true))throw new RuntimeException('Unverified account timezone.');
    $now=new DateTimeImmutable('now',new DateTimeZone($zone));
    $range=['since'=>$now->modify('-7 days')->format('Y-m-d'),'until'=>$now->format('Y-m-d')];
    $insights=ms_meta_pages($get,$base.'/insights',['level'=>'account','fields'=>'date_start,date_stop,spend,impressions,reach,clicks','time_range'=>json_encode($range,JSON_THROW_ON_ERROR),'time_increment'=>1,'limit'=>100]);
    // Save fresh account metrics before discovery, so an unrelated campaign failure cannot block KPI refresh.
    ms_meta_apply($d,$a,$meta,[],$insights);
    if(!ms_meta_sync_messages($d,$a,$get,$base,$range)){echo 'Account '.$a['id'].": messaging sync unavailable; check schema and reporting permissions\n";$failed++;}
    try{
    $objects=[];
    foreach(['campaign'=>['campaigns','id,name,status,effective_status,objective,daily_budget,lifetime_budget,created_time'],'adset'=>['adsets','id,name,status,effective_status,campaign_id,daily_budget,lifetime_budget,start_time,end_time,created_time'],'ad'=>['ads','id,name,status,effective_status,campaign_id,adset_id,created_time']] as $type=>[$edge,$fields])$objects[$type]=ms_meta_pages($get,$base.'/'.$edge,['fields'=>$fields,'limit'=>100]);
    ms_meta_apply($d,$a,$meta,$objects,[]);
    }catch(Throwable $e){echo 'Account '.$a['id'].": object discovery failed; independent detailed sync continues\n";$failed++;}
    // Detailed datasets are independent and retain previous observations on failure.
    try{$detail=ms_detail_sync($d,$a,$get,$base,$now,true);foreach($detail as $key=>$state){echo 'Account '.$a['id'].' '.$key.': '.$state."\n";if($state==='unavailable')$failed++;}}catch(Throwable $e){echo 'Account '.$a['id'].": expanded data collection unavailable; check database schema and permissions\n";$failed++;}
    echo 'Account '.$a['id'].": core sync completed\n";
   }catch(Throwable $e){
    // No provider body, token or stack trace is logged. Retain previous successful snapshots.
    $d->prepare("UPDATE marketing_accounts SET sync_state='error' WHERE id=? AND sync_requested=1")->execute([$a['id']]);$d->prepare("INSERT INTO marketing_sync_events(account_id,event_type,detail,created_at) VALUES(?,'sync_error','Provider access or validation failed; previous data retained',UTC_TIMESTAMP())")->execute([$a['id']]);echo 'Account '.$a['id'].": sync failed; review credentials, version and permissions\n";$failed++;
   }
  }
  if($failed)exit(1);
 }finally{$d->query("SELECT RELEASE_LOCK('crownstun_meta_sync_v1')");}
}catch(Throwable $e){fwrite(STDERR,"Sync unavailable. Review server configuration.\n");exit(1);}
