<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('CV_RECONCILE_WORKER',true);
require __DIR__.'/cv-api.php';
try{$cfg=cvconfig();if(($cfg['auto_verify']??false)!==true){echo "CV automatic reconciliation disabled.\n";exit;}$c=cvpay();$d=db();
$q=$d->query("SELECT * FROM cv_orders WHERE state IN ('reserved','open') AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY) ORDER BY COALESCE(last_checked_at,created_at),id LIMIT 5");
foreach($q->fetchAll() as $o){try{$d->prepare('UPDATE cv_orders SET last_checked_at=UTC_TIMESTAMP() WHERE id=?')->execute([$o['id']]);$remote=agency_payu_api($c,'/'.$o['invoice']);cvverify($d,$o,$c,$remote);}catch(Throwable $e){error_log('CV reconciliation requires review: '.$o['invoice']);}}
echo "CV reconciliation check completed.\n";
}catch(Throwable $e){fwrite(STDERR,"CV reconciliation unavailable; check installation and configuration.\n");exit(1);}
