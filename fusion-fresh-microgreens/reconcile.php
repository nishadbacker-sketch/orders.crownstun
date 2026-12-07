<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('FF_WORKSHOP',true);require __DIR__.'/core.php';
try{
 $d=db();ff_config();
 $lock=$d->query("SELECT GET_LOCK('crownstun_ff_reconcile',0)")->fetchColumn();if((int)$lock!==1)exit;
 try{
 $rows=$d->query("SELECT * FROM ff_workshop_bookings WHERE state IN ('reserved','open') ORDER BY id ASC LIMIT 20")->fetchAll();
 foreach($rows as $b){try{if(ff_clear_missing_request($d,$b))continue;$fresh=ff_verify($d,$b);if(in_array($fresh['state'],['reserved','open'],true))ff_release_expired($d,$fresh);}catch(Throwable $e){error_log('Workshop payment verification pending: '.$b['reference']);}}
 }finally{$d->query("SELECT RELEASE_LOCK('crownstun_ff_reconcile')");}
}catch(Throwable $e){error_log('Workshop reconciliation unavailable; inspect private configuration and schema.');exit(1);}
