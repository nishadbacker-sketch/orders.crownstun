<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
define('CROWNSTUN_MARKETING_INTERNAL',true);
require __DIR__.'/marketing-report-core.php';
header('Content-Type: application/json; charset=UTF-8');
function mk_reply(int $status,array $data):never{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_SLASHES);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')mk_reply(405,['status'=>'method_not_allowed']);
try{
 $cfg=mk_report_config();if(($cfg['intake_enabled']??false)!==true)mk_reply(503,['status'=>'intake_disabled']);
 $producer=$_SERVER['HTTP_X_CROWN_PRODUCER']??'';$sig=$_SERVER['HTTP_X_CROWN_SIGNATURE']??'';
 if(!is_string($producer)||!preg_match('/^[a-z0-9_-]{1,48}$/D',$producer)||!is_string($sig)||!preg_match('/^[a-f0-9]{64}$/D',$sig))mk_reply(401,['status'=>'unauthorized']);
 $b=$cfg['producers'][$producer]??null;$key=$b['key']??null;
 if(!is_array($b)||!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key))mk_reply(401,['status'=>'unauthorized']);
 $max=10*1024*1024;if((int)($_SERVER['CONTENT_LENGTH']??0)>$max)mk_reply(413,['status'=>'too_large']);
 $raw=file_get_contents('php://input',false,null,0,$max+1);
 if(!is_string($raw)||strlen($raw)>$max)mk_reply(413,['status'=>'too_large']);
 if(!hash_equals(hash_hmac('sha256',$raw,$key),$sig))mk_reply(401,['status'=>'unauthorized']);
 $p=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
 if(!is_array($p)||!is_int($p['timestamp']??null)||abs(time()-$p['timestamp'])>300)mk_reply(401,['status'=>'expired_request']);
 $d=db();
 if(($p['action']??'')==='settings'){
  $c=mk_bound_client($d,$b);$q=$d->prepare('SELECT COUNT(*) FROM marketing_recipients WHERE client_id=? AND active=1');$q->execute([$c['id']]);
  mk_reply(200,['status'=>'configured','meta_account_id'=>$c['meta_account_id'],'report_time'=>$c['report_time'],'timezone'=>$c['report_timezone'],'reporting_requested'=>(bool)$c['reporting_requested'],'final_report_requested'=>(bool)$c['final_report_requested'],'delivery_enabled'=>($b['delivery_enabled']??false)===true,'active_recipient_count'=>(int)$q->fetchColumn()]);
 }
 if(($p['action']??'')!=='report')mk_reply(400,['status'=>'invalid_action']);
 // Legacy reporting and the new delivery queue must not own the same client at the same time.
 if(($cfg['native_clients'][(int)($b['client_id']??0)]['delivery_enabled']??false)===true)mk_reply(409,['status'=>'native_client_reserved']);
 if(mk_legacy_blocks($cfg,(int)($b['client_id']??0)))mk_reply(409,['status'=>'legacy_client_still_active']);
 $r=mk_enqueue($d,$b,$p);mk_reply(200,$r);
}catch(DomainException $e){mk_reply(409,['status'=>$e->getMessage()]);}
catch(Throwable $e){mk_reply(503,['status'=>'unavailable']);}
