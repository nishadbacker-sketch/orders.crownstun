<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
start_session();
header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
function step_result(int $code,array $value):never{http_response_code($code);echo json_encode($value,JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE);exit;}
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600)step_result(403,['stop'=>true,'message'=>'Admin session expired. Sign in again.']);
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')step_result(405,['stop'=>true,'message'=>'POST required.']);
if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf']))step_result(403,['stop'=>true,'message'=>'Invalid session token. Reload dashboard.']);
define('CROWN_MARKETING_SUITE',true);
require __DIR__.'/marketing-suite-core.php';
require __DIR__.'/marketing-meta-core.php';
require __DIR__.'/marketing-detail-sync.php';
try{
 $client=ms_id($_POST['client']??null);$account=ms_id($_POST['account']??null);
 $key=$_POST['dataset']??null;if(!is_string($key)||($key!=='core'&&$key!=='discovery'&&!array_key_exists($key,ms_detail_catalog())))throw new DomainException('Invalid sync category.');
 $d=db();$q=$d->prepare("SELECT a.* FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.id=? AND a.client_id=? AND a.provider='meta' AND a.sync_requested=1 AND c.archived=0");$q->execute([$account,$client]);$a=$q->fetch();if(!$a)throw new DomainException('Enable sync for this client account in Connections first.');
 $path=dirname(__DIR__).'/crownstun-marketing-platforms.php';
 if(!is_readable($path))throw new DomainException('Private Meta platform configuration is not installed on the server.');
 $cfg=require $path;$binding=$cfg['meta_accounts'][$a['external_id']]??null;
 if(!is_array($cfg)||($cfg['enabled']??false)!==true)throw new DomainException('Server Meta synchronization is disabled.');
 if(!is_array($binding)||($binding['client_id']??null)!==(int)$client||!is_string($binding['token']??null)||$binding['token']==='')throw new DomainException('Valid server credential binding required for this account.');
 try{ms_detail_tables($d);ms_meta_message_table($d);}catch(Throwable $e){step_result(503,['stop'=>true,'message'=>'V6 tables missing or inaccessible. Apply marketing-suite.sql in the correct Hostinger database; verify SELECT, INSERT and UPDATE privileges.']);}
 $throttle='meta_refresh_'.$account.'_'.($key==='core'?'core':$key);
 if(time()-(int)($_SESSION[$throttle]??0)<60)step_result(429,['stop'=>false,'state'=>'throttled','message'=>'Recently requested. Check stored results before retrying.']);
 $_SESSION[$throttle]=time();session_write_close();
 $message=ms_meta_refresh_insights($d,$client,$account,$key==='core'?null:$key);
 if(str_starts_with($message,'A synchronization is already running'))step_result(409,['stop'=>true,'message'=>$message]);
 $state='completed';
 if($key!=='core'&&$key!=='discovery'){
  $q=$d->prepare('SELECT state,detail,attempted_at FROM marketing_detail_health WHERE account_id=? AND dataset=?');$q->execute([$account,$key]);$h=$q->fetch();$state=(string)($h['state']??'unverified');$message.=isset($h['detail'])?' '.$h['detail']:'';
 }
 if($key==='core'&&str_contains($message,'unavailable'))$state='partial';
 step_result(200,['stop'=>false,'state'=>$state,'message'=>$message]);
}catch(DomainException $e){step_result(400,['stop'=>true,'message'=>$e->getMessage()]);}
catch(Throwable $e){step_result(503,['stop'=>true,'message'=>'Server collection failed. Check database, PHP and private Meta configuration. No advertising changes were made.']);}
