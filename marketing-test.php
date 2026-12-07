<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('MARKETING_TEST_DB')!=='marketing_test')exit(1);
define('CROWNSTUN_MARKETING_INTERNAL',true);
require __DIR__.'/marketing-report-core.php';
$d=new PDO('mysql:host=127.0.0.1;port=3306;dbname=marketing_test;charset=utf8mb4','marketing_test','synthetic-ci-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
function check(bool $ok,string $name):void{if(!$ok)throw new RuntimeException($name);echo "PASS ".$name."\n";}
function rejects(callable $fn,string $reason):void{try{$fn();}catch(DomainException $e){check($e->getMessage()===$reason,$reason);return;}throw new RuntimeException('Expected '.$reason);}
foreach(['marketing-management.sql','marketing-reporting.sql'] as $name)foreach(explode(';',file_get_contents(__DIR__.'/'.$name)) as $sql)if(trim($sql)!=='')$d->exec($sql);
$d->exec("INSERT INTO marketing_clients(name,meta_account_id,reporting_requested,final_report_requested) VALUES('Synthetic A','11111',1,1),('Synthetic B','22222',1,1)");
$d->exec("INSERT INTO marketing_recipients(client_id,email,active) VALUES(1,'a@example.invalid',1),(1,'disabled@example.invalid',0),(2,'b@example.invalid',1)");
$a=['client_id'=>1,'meta_account_id'=>'11111','delivery_enabled'=>true];$b=['client_id'=>2,'meta_account_id'=>'22222','delivery_enabled'=>true];
$date=(new DateTimeImmutable('today',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$p=['report_date'=>$date,'report_kind'=>'daily','html'=>'<p>Synthetic test</p>','plain'=>'Synthetic test','pdf_base64'=>base64_encode("%PDF-1.4\nsynthetic parser check only\n%%EOF"),'metrics'=>['spend_inr'=>1.25,'reach'=>10,'impressions'=>12]];
rejects(fn()=>mk_bound_client($d,['client_id'=>2,'meta_account_id'=>'11111']),'client_not_bound');
rejects(fn()=>mk_enqueue($d,array_replace($a,['delivery_enabled'=>false]),$p),'delivery_not_enabled');
$r=mk_enqueue($d,$a,$p);check($r['status']==='queued'&&$r['recipient_count']===1,'client A queues one authorized active address');
$q=$d->query("SELECT email FROM marketing_deliveries")->fetchAll(PDO::FETCH_COLUMN);check($q===['a@example.invalid'],'recipient isolation');
check(mk_enqueue($d,$a,$p)['status']==='already_queued','same-day identical report idempotent');
rejects(fn()=>mk_enqueue($d,$a,array_replace($p,['plain'=>'changed'])),'date_already_registered');
rejects(fn()=>mk_enqueue($d,$b,array_replace($p,['metrics'=>['reach'=>2.5]])),'invalid_count');
rejects(fn()=>mk_enqueue($d,$b,array_replace($p,['pdf_base64'=>base64_encode('not PDF')])),'invalid_pdf');
mk_archive_legacy($d,$b,$p,['legacy@example.invalid']);
check((int)$d->query("SELECT COUNT(*) FROM marketing_deliveries WHERE status='accepted'")->fetchColumn()===1,'legacy mirror records acceptance without sending');
rejects(fn()=>mk_enqueue($d,$b,$p),'date_already_registered');
$row=$d->query("SELECT * FROM marketing_reports WHERE client_id=1")->fetch();
$msg=mk_mime($row,'a@example.invalid');check(str_contains($msg,'multipart/alternative')&&str_contains($msg,'application/pdf')&&str_contains($msg,'support@crownstun.com'),'HTML, plain and PDF MIME');
check(mk_legacy_blocks(['legacy_binding'=>['client_id'=>1],'legacy_archive_enabled'=>true],1),'legacy sender blocks same-client cutover');
echo "No SMTP or provider requests performed.\n";

check(mk_bridge_recipients($d,mk_bound_client($d,$a))===['a@example.invalid'],'bridge uses only active bound client recipients');
$d->exec("UPDATE marketing_clients SET reporting_requested=0 WHERE id=1");
rejects(fn()=>mk_bridge_recipients($d,mk_bound_client($d,$a)),'reporting_disabled');

$email=array_replace($p,['report_format'=>'email_only','pdf_base64'=>'']);
rejects(fn()=>mk_report_input($email,mk_bound_client($d,$b)),'invalid_report_format');
$x=mk_report_input($email,mk_bound_client($d,$b),true);
check($x['pdf']==='','explicit authorized email-only report does not require PDF');
rejects(fn()=>mk_report_input(array_replace($email,['pdf_base64'=>$p['pdf_base64']]),mk_bound_client($d,$b),true),'invalid_pdf');
rejects(fn()=>mk_report_input(array_replace($p,['pdf_base64'=>'']),mk_bound_client($d,$b),true),'invalid_pdf');
$email['report_date']=(new DateTimeImmutable('yesterday',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
mk_archive_legacy($d,$b,$email,['legacy@example.invalid'],true);
$q=$d->prepare('SELECT OCTET_LENGTH(pdf) FROM marketing_reports WHERE client_id=2 AND report_date=?');$q->execute([$email['report_date']]);
check((int)$q->fetchColumn()===0,'email-only archive saves zero PDF bytes');
