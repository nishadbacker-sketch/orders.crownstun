<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('MARKETING_TEST_DB')!=='marketing_test')exit(1);
define('CROWN_MARKETING_SUITE',true);require __DIR__.'/marketing-suite-core.php';require __DIR__.'/marketing-meta-core.php';
$d=new PDO('mysql:host=127.0.0.1;port=3306;dbname=marketing_test;charset=utf8mb4','marketing_test','synthetic-ci-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
function ok(bool $v,string $label):void{if(!$v)throw new RuntimeException($label);echo "PASS ".$label."\n";}
function reject(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected validation error');}
foreach(explode(';',file_get_contents(__DIR__.'/marketing-suite.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
$p=['title'=>'Synthetic lead 01','status'=>'New','event_date'=>'2026-12-08','field_notes'=>'No personal data'];
$id=ms_save($d,1,'leads',$p);
reject(fn()=>ms_save($d,2,'leads',array_replace($p,['record_id'=>(string)$id])));
reject(fn()=>ms_archive($d,2,'leads',$id));
ms_save($d,1,'leads',array_replace($p,['record_id'=>(string)$id,'status'=>'Converted']));ok($d->query("SELECT status FROM marketing_workspace_records WHERE id=".$id)->fetchColumn()==='Converted','client-scoped record updates');
reject(fn()=>ms_save($d,1,'budget',['title'=>'bad','status'=>'Recharge confirmed','amount'=>'-5','event_date'=>'2026-12-08']));
reject(fn()=>ms_save($d,1,'assets',['title'=>'bad','status'=>'Approved','field_url'=>'javascript:alert(1)']));
$a=ms_account_add($d,1,['provider'=>'meta','external_id'=>'act_11111','label'=>'Synthetic Meta A','authorized'=>'1','sync_requested'=>'1']);
$b=ms_account_add($d,2,['provider'=>'meta','external_id'=>'22222','label'=>'Synthetic Meta B','authorized'=>'1','sync_requested'=>'1']);
reject(fn()=>ms_account_toggle($d,2,$a,false));
$acct=['id'=>$a,'client_id'=>1,'external_id'=>'11111'];$meta=['account_id'=>'11111','currency'=>'INR','timezone_name'=>'Asia/Kolkata'];
$objects=['campaign'=>[['id'=>'33333','name'=>'Synthetic campaign','status'=>'ACTIVE','effective_status'=>'ACTIVE','daily_budget'=>'20000']],'ad'=>[['id'=>'44444','name'=>'Synthetic ad','status'=>'ACTIVE','effective_status'=>'PENDING_REVIEW','campaign_id'=>'33333','adset_id'=>'55555']]];
$insights=[['date_start'=>'2026-12-06','date_stop'=>'2026-12-06','spend'=>'1.23','reach'=>'10','impressions'=>'12','clicks'=>null]];
ms_meta_apply($d,$acct,$meta,$objects,$insights);
ok((int)$d->query("SELECT COUNT(*) FROM marketing_provider_objects WHERE account_id=".$a)->fetchColumn()===2,'new campaign and ad discovery');
ok((int)$d->query("SELECT COUNT(*) FROM marketing_provider_objects WHERE account_id=".$b)->fetchColumn()===0,'provider account isolation');
ok($d->query("SELECT clicks FROM marketing_account_insights WHERE account_id=".$a)->fetchColumn()===null,'missing metric retained as null');
ms_meta_apply($d,$acct,$meta,$objects,$insights);
ok((int)$d->query("SELECT COUNT(*) FROM marketing_sync_events WHERE account_id=".$a." AND event_type='discovered'")->fetchColumn()===2,'repeat sync does not rediscover existing ads');
$objects['ad'][0]['effective_status']='ACTIVE';ms_meta_apply($d,$acct,$meta,$objects,$insights);
ok((int)$d->query("SELECT COUNT(*) FROM marketing_sync_events WHERE account_id=".$a." AND event_type='changed'")->fetchColumn()===1,'effective status change recorded');
ms_account_toggle($d,1,$a,false);reject(fn()=>ms_meta_apply($d,$acct,$meta,$objects,$insights));
ms_archive($d,1,'leads',$id);ok((int)$d->query("SELECT archived FROM marketing_workspace_records WHERE id=".$id)->fetchColumn()===1,'archive not destructive');
echo "No live API, email or payment request performed.\n";

$err=ms_meta_error(400,0,['error'=>['code'=>190,'error_subcode'=>463,'message'=>'synthetic-secret-should-not-be-printed']]);
ok($err->getMessage()==='HTTP 400; Meta code 190; Meta error_subcode 463','safe API diagnostic omits raw error body');
$err=ms_meta_error(0,60,['error'=>['code'=>'secret-token']]);ok($err->getMessage()==='HTTP 0; cURL error 60','network diagnostics omit nonnumeric data');

// Exercise cross-division invoices in the same disposable database as the client records.
require __DIR__.'/tests/finance-mysql.php';
