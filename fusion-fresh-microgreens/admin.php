<?php
declare(strict_types=1);
define('FF_WORKSHOP',true);require __DIR__.'/core.php';
// Use the same root-scoped admin session as Crownstun's existing portal.
ini_set('session.use_strict_mode','1');session_name('CROWNSTUN_WEBSITE_ORDER');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){header('Location: ../admin.php');exit;}
$notice='';$rows=[];$available=null;
try{
 $d=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
 if(($_POST['action']??'')==='reset_pilot'){
 ff_reset_private_test($d);
 foreach(['CROWNSTUN_FF_PILOT','CROWNSTUN_FF_WORKSHOP'] as $cookie)setcookie($cookie,'',['expires'=>time()-3600,'path'=>'/fusion-fresh-microgreens/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
 $notice='Private workshop test reset. Available capacity: '.ff_available($d).'/20. Previous test retained in released history.';
 }elseif(($_POST['action']??'')==='clear_unpaid_numbers'){
 $d->beginTransaction();try{
 $d->query('SELECT seat_no FROM ff_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
 $d->exec("UPDATE ff_workshop_seats s JOIN ff_workshop_bookings b ON b.id=s.booking_id SET s.booking_id=NULL WHERE b.state IN ('reserved','open','released')");
 $d->commit();$notice='Unpaid seat numbers cleared. Existing invoices and temporary checkout capacity retained.';
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 }elseif(($_POST['action']??'')==='start_pilot'){
 $c=ff_config();if(($c['workshop_public']??false)===true)throw new DomainException('Public checkout is already enabled. Disable public mode before testing.');
 $expiry=min(time()+900,(int)$_SESSION['admin_at']+3600);if($expiry<=time())throw new DomainException('Sign in again.');
 $token=$expiry.'.'.hash_hmac('sha256','ff-pilot-v1|'.$expiry.'|'.session_id(),config()['rate_secret']);
 setcookie('CROWNSTUN_FF_PILOT',$token,['expires'=>$expiry,'path'=>'/fusion-fresh-microgreens/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
 header('Location: ./#booking',true,303);exit;
 }
 if(!in_array(($_POST['action']??''),['clear_unpaid_numbers','reset_pilot'],true)){
 $ref=is_string($_POST['ref']??null)?$_POST['ref']:'';$b=ff_get($d,$ref);
 if(($_POST['action']??'')==='inspect'){$notice=ff_inspect_payment($d,$b);}
 elseif(($_POST['action']??'')==='verify'){$b=ff_verify($d,$b);$notice='Payment state: '.$b['state'];}
 elseif(($_POST['action']??'')==='retry_missing'){
 if(($_POST['confirm_retry']??'')!=='RETRY '.$ref)throw new DomainException('Type the complete retry confirmation after checking PayU dashboard.');
 $b=ff_retry_missing_link($d,$b);$notice='Existing invoice processed. State: '.$b['state'].'. No new reservation created.';
 }
 elseif(($_POST['action']??'')==='recover'){$b=ff_create_link($d,$b,false);$notice='Existing invoice lookup completed. No new invoice created.';}
 elseif(($_POST['action']??'')==='release'){
 // Only after the administrator disables the specific link in PayU and verifies there are no pending payments.
 if(($_POST['confirm']??'')!=='RELEASE '.$ref)throw new DomainException('Type the complete release confirmation.');
 if(!in_array($b['state'],['reserved','open'],true))throw new DomainException('Paid or released bookings cannot be reset.');
 $c=ff_config();$remote=ff_payu_api($c,'/'.rawurlencode($b['invoice']));ff_check($remote,$b);
 // Fail closed: the exact terminal state must be positively identified, not inferred from missing data.
 if((($remote['active']??null)!==false||!in_array(strtolower((string)($remote['status']??'')),['cancelled','canceled','deactivated','expired'],true))||agency_payu_paise($remote['totalAmountCollected']??null)!==0)throw new DomainException('PayU has not positively confirmed a cancelled, unpaid link. Do not release.');
 $from=(new DateTimeImmutable($b['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');$to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $tx=agency_payu_api($c,'/'.rawurlencode($b['invoice']).'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]));
 if(!is_array($tx['data']??null)||count($tx['data'])!==0||!in_array((int)($tx['pages']??-1),[0,1],true))throw new DomainException('Transaction history requires manual review. Seats remain reserved.');
 $d->beginTransaction();try{
 $d->query('SELECT seat_no FROM ff_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
 $q=$d->prepare('SELECT state FROM ff_workshop_bookings WHERE id=? FOR UPDATE');$q->execute([$b['id']]);if(!in_array($q->fetchColumn(),['reserved','open'],true))throw new DomainException('Booking changed; not released.');
 $d->prepare("UPDATE ff_workshop_bookings SET state='released',payment_url=NULL WHERE id=?")->execute([$b['id']]);$d->prepare('UPDATE ff_workshop_seats SET booking_id=NULL WHERE booking_id=?')->execute([$b['id']]);$d->commit();$notice='Unpaid reservation released; financial history retained.';
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 }else throw new DomainException('Invalid action.');
 }
 }
 $available=ff_available($d);$rows=$d->query('SELECT * FROM ff_workshop_bookings ORDER BY id DESC')->fetchAll();
}catch(Throwable $e){$notice=$e instanceof DomainException?$e->getMessage():'Workshop database unavailable or payment operation requires review.';}
// Keep the register and recovery controls visible even if a gateway action fails.
try{if(isset($d)){$available=ff_available($d);$rows=$d->query('SELECT * FROM ff_workshop_bookings ORDER BY id DESC')->fetchAll();}}catch(Throwable $e){}
$paid=array_filter($rows,fn($b)=>$b['state']==='paid');$revenue=array_sum(array_column($paid,'amount_paise'))/100;
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Crownstun | Training Courses</title><style><?php readfile(dirname(__DIR__).'/assets/module-workspace.css'); ?></style></head><body class="cw-training"><div class="cw-module-shell"><?php require_once dirname(__DIR__).'/workspace-navigation.php'; crown_module_sidebar('training'); ?><main class="main"><header style="padding-bottom:12px;border-bottom:1px solid #dce5ef;margin-bottom:12px"><small style="color:#52647b">TRAINING COURSES · WORKSHOP MANAGEMENT</small><h1>Fusion Fresh Workshop Register</h1><p>20 December 2026 · 10 AM · ₹800 per seat</p></header><nav class="cw-module-tabs" aria-label="Training course sections"><a href="#course-overview">Course overview</a><a href="#participants">Participants &amp; receipts</a><a href="#payment-test">Payment testing</a><a href="#reset-test">Reset &amp; reconciliation</a><a href="./" target="_blank" rel="noopener noreferrer">Public workshop page ↗</a></nav><div id="course-overview" class="cw-training-metrics"><div><span>Available for checkout</span><strong><?=h($available===null?'Unavailable':$available)?> / 20</strong></div><div><span>Paid seats</span><strong><?=h(array_sum(array_column($paid,'seats')))?></strong></div><div><span>Verified collections</span><strong>₹<?=h(number_format($revenue,2))?></strong></div></div><p role="alert" style="font-weight:700;color:#9a3412"><?=h($notice)?></p><section><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="action" value="clear_unpaid_numbers">Clear legacy unpaid seat numbers</button></form><p>Preserves all invoices, paid seats and checkout capacity.</p></section><section id="reset-test"><h2>Reset workshop test</h2><p>Reset the private pilot. If its PayU link exists, this action deactivates it only after confirming zero collected amount and either no transactions or only failed attempts. The system verifies again before releasing capacity. Paid or uncertain transactions are protected.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="action" value="reset_pilot">Reset workshop test</button></form></section><section id="payment-test"><h2>Private payment test</h2><p>Only this authorized browser can start the one-seat ₹10 live pilot for 15 minutes. The public workshop price remains ₹800. A verified test is a real payment and remains in the booking register. Public bookings remain disabled. Starting the session does not create a payment or charge anyone.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="action" value="start_pilot">Start private ₹10 payment test</button></form></section><section id="participants"><h2>Participants &amp; payment register</h2><div class="scroll"><table><thead><tr><th>Reference / participant</th><th>Contact</th><th>Seats</th><th>Amount</th><th>State / receipt</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $b):?><tr><td><?=h($b['reference'])?><br>PayU invoice: <?=h($b['invoice'])?><br><?=h($b['name'])?></td><td><?=h($b['phone'])?><br><?=h($b['email'])?></td><td><?= $b['state']==='paid'?h(implode(', ',ff_seats($d,(int)$b['id']))):h($b['seats'].' participant(s) · not assigned') ?></td><td>₹<?=h(number_format($b['amount_paise']/100,2))?></td><td><?=h($b['state'])?><br><?=h($b['receipt'])?></td><td><a href="<?=h(ff_return($b['reference']))?>">View receipt / status</a><?php if(in_array($b['state'],['reserved','open'],true)):?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="ref" value="<?=h($b['reference'])?>"><button name="action" value="inspect">Inspect PayU transactions</button><button name="action" value="verify">Verify payment</button><button name="action" value="recover">Recover existing link</button><details><summary>Retry missing checkout</summary><p>Only if PayU dashboard confirms no link or charge exists for this invoice. Type RETRY <?=h($b['reference'])?>.</p><input name="confirm_retry" autocomplete="off"><button name="action" value="retry_missing">Retry same invoice</button></details><details><summary>Reset unpaid seats</summary><p>Cancel the link in PayU first. Ensure no pending payments. Type RELEASE <?=h($b['reference'])?>.</p><input name="confirm" autocomplete="off"><button name="action" value="release">Release unpaid seats</button></details></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section><p>Paid seats are never reset. Released booking records remain in the register. If a gateway state is uncertain, seats remain reserved.</p></main></div></body></html>