<?php
declare(strict_types=1);
define('MC_WORKSHOP',true);require __DIR__.'/core.php';
ini_set('session.use_strict_mode','1');session_name('CROWNSTUN_WEBSITE_ORDER');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){header('Location: ../admin.php');exit;}
header('X-Robots-Tag: noindex, nofollow');header('Cache-Control: no-store');
$notice='';$rows=[];$available=null;$confirmed=null;$public=false;
try {
 $d=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
 $action=$_POST['action']??'';
 if($action==='setup'){mc_initialize($d);$notice='Macramé database ready with 20 numbered seats. Existing records retained.';}
 elseif($action==='enable'){
 if(($_POST['confirm']??'')!=='ENABLE MACRAME')throw new DomainException('Type ENABLE MACRAME to open public checkout.');
 mc_assert_inventory($d);
 if(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'))>=new DateTimeImmutable('2026-12-24 14:30:00',new DateTimeZone('Asia/Kolkata')))throw new DomainException('Workshop booking deadline has passed.');
 $cfg=mc_config();$oauth=crown_payu_token($cfg);unset($oauth);
 $d->exec('UPDATE mc_workshop_settings SET public_enabled=1,changed_at=UTC_TIMESTAMP() WHERE id=1');
 if(!mc_public_enabled($d))throw new DomainException('Activation could not be verified.');
 $notice='Macramé checkout enabled. Existing PayU authorization verified; no transaction initiated.';
 }elseif($action==='pause'){$d->exec('UPDATE mc_workshop_settings SET public_enabled=0,changed_at=UTC_TIMESTAMP() WHERE id=1');$notice='New Macramé bookings paused. Existing payments can still be verified.';}
 else{
 $ref=is_string($_POST['ref']??null)?$_POST['ref']:'';$b=mc_get($d,$ref);
 if($action==='verify'){$b=mc_verify($d,$b);$notice='Payment state: '.$b['state'];}
 elseif($action==='inspect'){$notice=mc_inspect_payment($d,$b);}
 elseif($action==='recover'){$b=mc_create_link($d,$b,false);$notice='Existing link lookup: '.$b['state'];}
 elseif($action==='release'){if(($_POST['confirm']??'')!=='RELEASE '.$ref)throw new DomainException('Type the exact release confirmation.');$notice=mc_release_expired($d,$b)?'Unpaid expired reservation released.':'Not released. Gateway evidence insufficient.';}
 elseif($action==='retry'){if(($_POST['confirm']??'')!=='RETRY '.$ref)throw new DomainException('Type the exact retry confirmation.');$b=mc_retry_missing_link($d,$b);$notice='Existing invoice retried: '.$b['state'];}
 else throw new DomainException('Invalid operation.');
 }
 }
}catch(Throwable $e){$notice=$e instanceof DomainException?$e->getMessage():'Workshop operation requires review.';}
try{$d=db();mc_assert_inventory($d);$public=mc_public_enabled($d);$available=mc_available($d);$confirmed=mc_paid_count($d);$rows=$d->query('SELECT * FROM mc_workshop_bookings ORDER BY id DESC')->fetchAll();}catch(Throwable $e){}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Macramé | Workshop administration</title><style>body{font:15px system-ui;background:#fff9ef;color:#26341d;margin:24px}main{max-width:1250px;margin:auto}h1{font-size:30px}a{color:#405b23}section{background:white;border:1px solid #ddd5c6;border-radius:14px;padding:18px;margin:16px 0}.metrics{display:flex;gap:25px;flex-wrap:wrap}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px;border-bottom:1px solid #ddd;vertical-align:top}button,input{padding:8px;margin:3px}button{background:#3d4829;color:white;border:0;border-radius:6px}small{display:block}</style></head><body><main><p><a href="/workspace.php">Crownstun admin</a> / Training &amp; Events</p><h1>B Tangle Yarn Craft · Macramé Workshop</h1><p>24 December 2026 · 2:30–5:00 PM · ₹800 · 20 seats</p><a href="https://candle.crownstun.com/macrame-workshop/">Public booking page</a><section class="metrics"><div><strong><?=h($confirmed??'Unavailable')?></strong> confirmed seats</div><div><strong><?=h($available??'Unavailable')?></strong> available</div><div><strong>₹<?=h(number_format(array_sum(array_map(fn($b)=>$b['state']==='paid'&&(int)$b['amount_paise']===(int)$b['seats']*MC_PRICE?(int)$b['amount_paise']:0,$rows))/100,2))?></strong> verified collections</div></section><?php if($notice!==''):?><p role="status"><?=h($notice)?></p><?php endif;?><section><h2>Workshop setup and payment access</h2><p>Checkout: <strong><?= $available===null?'Storage not ready':($public?'Open':'Paused') ?></strong>. Existing merchant settings are reused.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="action" value="setup">Initialize / verify 20-seat storage</button><?php if($available!==null):?><input name="confirm" placeholder="ENABLE MACRAME" autocomplete="off"><button name="action" value="enable">Enable public booking</button><button name="action" value="pause">Pause new bookings</button><?php endif;?></form><p>Enable only after confirming the live venue, fee, dated public page and checkout readiness. Activation verifies PayU OAuth but does not create a charge.</p></section><section class="table-wrap"><h2>Participant and payment register</h2><?php if($available===null):?><p>Database not ready. Do not accept payments.</p><?php endif;?><table><thead><tr><th>Participant</th><th>Reference</th><th>Seats</th><th>Amount</th><th>Payment</th><th>Reconciliation</th></tr></thead><tbody><?php foreach($rows as $b):?><tr><td><?=h($b['name'])?><small><?=h($b['phone'])?> · <?=h($b['email'])?></small><small><?=h($b['locality'])?></small></td><td><?=h($b['reference'])?><small><?=h($b['invoice'])?></small></td><td><?=h($b['seats'])?><small><?=h(implode(', ',mc_seats($d,(int)$b['id'])))?></small></td><td>₹<?=h(number_format($b['amount_paise']/100,2))?></td><td><?=h($b['state'])?><small><?=h($b['receipt']??'')?></small></td><td><?php if(in_array($b['state'],['reserved','open'],true)):?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="ref" value="<?=h($b['reference'])?>"><button name="action" value="verify">Verify</button><button name="action" value="inspect">Inspect</button><button name="action" value="recover">Recover link</button><input name="confirm" placeholder="RETRY or RELEASE + reference"><button name="action" value="retry">Retry missing</button><button name="action" value="release">Release expired</button></form><?php else:?><a href="<?=h(mc_return($b['reference']))?>">View status / receipt</a><?php endif;?></td></tr><?php endforeach;?></tbody></table></section></main></body></html>