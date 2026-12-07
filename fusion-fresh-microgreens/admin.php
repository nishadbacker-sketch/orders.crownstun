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
 }elseif(($_POST['action']??'')==='archive_paid_test'){
 $ref=is_string($_POST['ref']??null)?$_POST['ref']:'';
 ff_archive_paid_test($d,$ref);
 $notice='Paid test seat released. Payment and receipt retained; no refund initiated. Available capacity: '.ff_available($d).'/20.';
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
 if(!in_array(($_POST['action']??''),['clear_unpaid_numbers','reset_pilot','archive_paid_test'],true)){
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
$paid=array_values(array_filter($rows,fn($b)=>$b['state']==='paid'));
$pending=array_values(array_filter($rows,fn($b)=>in_array($b['state'],['reserved','open'],true)));
$closed=array_values(array_filter($rows,fn($b)=>$b['state']==='released'));
$archivedTests=array_values(array_filter($rows,'ff_archived_paid_test'));
$testRevenue=array_sum(array_column($archivedTests,'amount_paise'))/100;
$revenue=array_sum(array_column($paid,'amount_paise'))/100+$testRevenue;
$confirmed=array_sum(array_column($paid,'seats'));$held=array_sum(array_column($pending,'seats'));
$tabs=['overview'=>'Overview','courses'=>'Courses','participants'=>'Participants','payments'=>'Payments & receipts','reconciliation'=>'Reconciliation','settings'=>'Payment testing'];
$tab=is_string($_GET['tab']??null)?$_GET['tab']:'overview';if(!isset($tabs[$tab]))$tab='overview';
if($_SERVER['REQUEST_METHOD']==='POST'){$action=$_POST['action']??'';$tab=in_array($action,['reset_pilot','clear_unpaid_numbers','release','archive_paid_test'],true)?'reconciliation':'payments';}
$search=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,120):'';
$filter=is_string($_GET['state']??null)?$_GET['state']:'all';if(!in_array($filter,['all','paid','pending','released'],true))$filter='all';
$visible=$tab==='participants'?$paid:$rows;
if($tab==='payments'&&$filter!=='all')$visible=array_values(array_filter($visible,fn($b)=>$filter==='pending'?in_array($b['state'],['reserved','open'],true):($filter==='paid'?($b['state']==='paid'||ff_archived_paid_test($b)):$b['state']===$filter)));
if($search!=='')$visible=array_values(array_filter($visible,fn($b)=>mb_stripos(implode(' ',[$b['name'],$b['phone'],$b['email'],$b['reference'],$b['invoice'],$b['receipt']??'']),$search)!==false));
$states=['paid'=>'Payment verified','reserved'=>'Payment request · link not ready','open'=>'Payment request · link issued','released'=>'Closed · no confirmed booking'];
$price=FF_PRICE/100;$testPrice=CROWN_FUSION_WORKSHOP_TEST_PAISE/100;
$mode='Unavailable';try{$cfg=ff_config();$mode=($cfg['workshop_public']??false)===true?'Public checkout enabled':'Private testing only';}catch(Throwable $e){}
function ff_admin_tab(string $tab):string{return 'admin.php?'.http_build_query(['tab'=>$tab]);}
function ff_admin_action(string $action,string $label):void{?><form method="post" class="cw-inline-form"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="action" value="<?=h($action)?>"><?=h($label)?></button></form><?php }
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Crownstun | Training Courses</title><style><?php readfile(dirname(__DIR__).'/assets/module-workspace.css'); ?></style></head><body class="cw-training"><div class="cw-module-shell"><?php require_once dirname(__DIR__).'/workspace-navigation.php'; crown_module_sidebar('training'); ?><main class="main">
<header class="cw-page-head"><div><p class="cw-eyebrow">TRAINING COURSES / <?=h(strtoupper($tabs[$tab]))?></p><h1><?=h($tabs[$tab])?></h1><p class="cw-muted">Course operations · enrolment · verified payments</p></div><a class="cw-outline-btn" href="./" target="_blank" rel="noopener noreferrer">View public workshop ↗</a></header>
<nav class="cw-module-tabs cw-section-tabs" aria-label="Training course sections"><?php foreach($tabs as $key=>$label):?><a href="<?=h(ff_admin_tab($key))?>" class="<?=$tab===$key?'active':''?>" <?=$tab===$key?'aria-current="page"':''?>><?=h($label)?></a><?php endforeach;?></nav>
<?php if($notice!==''):?><p class="cw-operation-notice" role="status"><?=h($notice)?></p><?php endif;?>
<?php if($available===null):?><p class="cw-operation-notice">Register unavailable. Counts and payment history cannot be verified.</p><?php endif;?>
<?php if($tab==='overview'||$tab==='courses'):?>
<?php if($tab==='overview'):?><div class="cw-training-metrics cw-four-metrics">
<div><span>Confirmed participants</span><strong><?=h($available===null?'—':$confirmed)?> / 20</strong><small>Payment verified only</small></div>
<div><span>Available for checkout</span><strong><?=h($available===null?'—':$available)?></strong><small>Excludes temporary capacity holds</small></div>
<div><span>Pending participants</span><strong><?=h($available===null?'—':$held)?></strong><small>No seats assigned</small></div>
<div><span>Verified collections</span><strong><?=$available===null?'—':'₹'.h(number_format($revenue,2))?></strong><small>Includes verified test payments (archived: ₹<?=h(number_format($testRevenue,2))?>)</small></div></div><?php endif;?>
<section class="cw-course-card"><div class="cw-course-main"><p class="cw-eyebrow">COURSE 01 · WORKSHOP</p><h2>NutriGrow Microgreens</h2><p class="cw-muted">Practical microgreens cultivation workshop</p><div class="cw-course-facts"><div><small>Date &amp; time</small><strong>20 Dec 2026 · 10 AM</strong></div><div><small>Location</small><strong>Thrissur</strong></div><div><small>Course fee</small><strong>₹<?=h(number_format($price))?></strong></div><div><small>Capacity</small><strong>20 participants</strong></div></div><p class="cw-muted"><?=h($mode)?></p><div class="cw-action-row"><a class="cw-primary-btn" href="<?=h(ff_admin_tab('participants'))?>">Participant register</a><a class="cw-outline-btn" href="<?=h(ff_admin_tab('payments'))?>">Payment records</a></div></div><div class="cw-course-progress"><small>Confirmed enrolment</small><strong><?=h($available===null?'—':$confirmed)?> / 20</strong><?php if($available!==null):?><div class="cw-progress-track" role="progressbar" aria-label="Confirmed enrolment" aria-valuenow="<?=h($confirmed)?>" aria-valuemin="0" aria-valuemax="20"><i style="width:<?=h(min(100,$confirmed*5))?>%"></i></div><?php endif;?><p>Seats assigned only after payment verification.</p></div></section>
<?php if($tab==='courses'):?><section class="cw-course-card"><div class="cw-course-main"><p class="cw-eyebrow">COURSE 02 · WORKSHOP</p><h2>Roselle Candle Atelier</h2><p class="cw-muted">Candle making, creative skills and entrepreneurship for women, hobbyists and groups.</p><div class="cw-course-facts"><div><small>Date &amp; time</small><strong>To be confirmed</strong></div><div><small>Location</small><strong>Kerala · venue pending</strong></div><div><small>Course fee</small><strong>Not configured</strong></div><div><small>Capacity</small><strong>Not configured</strong></div></div><div class="cw-action-row"><a class="cw-outline-btn" href="https://candle.crownstun.com/" target="_blank" rel="noopener noreferrer">Public workshop ↗</a></div></div><div class="cw-course-progress"><small>Registration status</small><strong>Enquiries only</strong><p>Separate enrolment and payment integration pending. NutriGrow records do not include this course.</p></div></section><p class="cw-muted">NutriGrow is the only course with configured payment and participant registers. Roselle Candle Atelier is a public enquiry website until its schedule, fee, capacity and separate checkout are approved.</p><?php else:?><div class="cw-workflow-grid"><section><h2>Payment requests</h2><p><?=h(count($pending))?> unresolved request(s). Review before accepting replacements.</p><a href="<?=h(ff_admin_tab('payments'))?>">Open payments →</a></section><section><h2>Reconciliation</h2><p><?=h(count($closed))?> closed request(s) retained for audit.</p><a href="<?=h(ff_admin_tab('reconciliation'))?>">Review records →</a></section><section><h2>Payment readiness</h2><p><?=h($mode)?>. Authentication is not proof of successful collection.</p><a href="<?=h(ff_admin_tab('settings'))?>">Manage testing →</a></section></div><?php endif;?>
<?php elseif(in_array($tab,['participants','payments'],true)):?>
<section><div class="cw-section-heading"><div><h2><?=$tab==='participants'?'Confirmed participant register':'Payment request and receipt register'?></h2><p class="cw-muted"><?=$tab==='participants'?'Only verified payments appear in this register.':'All invoice states are retained for financial review.'?></p></div><strong><?=h(count($visible))?> records</strong></div>
<form method="get" class="cw-filter-row"><input type="hidden" name="tab" value="<?=h($tab)?>"><label>Search<input name="q" maxlength="120" value="<?=h($search)?>" placeholder="Name, contact, invoice or reference"></label><?php if($tab==='payments'):?><label>Payment state<select name="state"><?php foreach(['all'=>'All states','paid'=>'Verified','pending'=>'Unresolved','released'=>'Closed'] as $key=>$label):?><option value="<?=h($key)?>" <?=$filter===$key?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label><?php endif;?><button>Apply</button><a href="<?=h(ff_admin_tab($tab))?>">Clear</a></form>
<div class="scroll"><table><thead><tr><th>Participant / reference</th><th>Contact</th><th>Seat allocation</th><th>Amount</th><th>Payment / receipt</th><th>Actions</th></tr></thead><tbody><?php foreach($visible as $b):?><tr><td><strong><?=h($b['name'])?></strong><small><?=h($b['reference'])?></small><small>Invoice <?=h($b['invoice'])?></small></td><td><?=h($b['phone'])?><small><?=h($b['email'])?></small></td><td><?= $b['state']==='paid'?h(implode(', ',array_map(fn($n)=>sprintf('%02d',$n),ff_seats($d,(int)$b['id'])))):h($b['state']==='released'?'Released · no seat assigned':$b['seats'].' requested · not assigned') ?></td><td>₹<?=h(number_format($b['amount_paise']/100,2))?></td><td><span class="cw-state cw-state-<?=h($b['state'])?>"><?=h(ff_archived_paid_test($b)?'Paid test · seat released':($states[$b['state']]??'Unknown'))?></span><small><?=h($b['receipt'])?></small></td><td><a href="<?=h(ff_return($b['reference']))?>"><?=$b['state']==='paid'||ff_archived_paid_test($b)?'Open receipt':'View payment status'?></a><?php if(in_array($b['state'],['reserved','open'],true)):?><details><summary>Payment actions</summary><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="ref" value="<?=h($b['reference'])?>"><button name="action" value="inspect">Inspect PayU transactions</button><button name="action" value="verify">Verify payment</button><button name="action" value="recover">Recover existing link</button><details><summary>Retry missing checkout</summary><p>Only if PayU confirms no link or charge. Type RETRY <?=h($b['reference'])?>.</p><input name="confirm_retry" autocomplete="off"><button name="action" value="retry_missing">Retry same invoice</button></details><details><summary>Release unpaid request</summary><p>Deactivate the link in PayU first and confirm no pending payments. Type RELEASE <?=h($b['reference'])?>.</p><input name="confirm" autocomplete="off"><button name="action" value="release">Release unpaid seats</button></details></form></details><?php endif;?></td></tr><?php endforeach;?><?php if(!$visible):?><tr><td colspan="6" class="cw-muted">No matching records.</td></tr><?php endif;?></tbody></table></div></section>
<?php elseif($tab==='reconciliation'):?>
<section><h2>Unresolved and closed requests</h2><p class="cw-muted">Financial records remain intact. Reconciliation never deletes verified receipts.</p><div class="cw-action-row"><a class="cw-outline-btn" href="admin.php?tab=payments&amp;state=pending">Unresolved requests · <?=h(count($pending))?></a><a class="cw-outline-btn" href="admin.php?tab=payments&amp;state=released">Closed history · <?=h(count($closed))?></a></div></section>
<section><h2>Reset private workshop test</h2><p>Deactivates an existing private test link only after zero collections and no transactions or exclusively failed attempts are verified. Successful, pending or uncertain transactions remain protected.</p><?php ff_admin_action('reset_pilot','Reset workshop test');?></section><section><h2>Release verified private test seat</h2><p>Only the verified ₹<?=h(number_format($testPrice))?> one-seat test can be released here. Its transaction and receipt remain recorded. This is not a refund.</p><?php $eligibleTests=array_values(array_filter($paid,fn($b)=>(int)$b['amount_paise']===CROWN_FUSION_WORKSHOP_TEST_PAISE&&(int)$b['seats']===1&&!empty($b['txn_id'])&&!empty($b['receipt'])&&!empty($b['verified_at'])));foreach($eligibleTests as $test):?><form method="post" class="cw-inline-form"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="ref" value="<?=h($test['reference'])?>"><p><?=h($test['reference'])?> · ₹<?=h(number_format($test['amount_paise']/100,2))?> · <?=h($test['receipt'])?></p><button name="action" value="archive_paid_test">Release test seat (keep receipt)</button></form><?php endforeach;if(!$eligibleTests):?><p>No verified test seat to release.</p><?php endif;?></section><section><h2>Legacy seat cleanup</h2><p>Clears pre-payment seat numbers without changing invoices, paid seats or capacity holds.</p><?php ff_admin_action('clear_unpaid_numbers','Clear legacy unpaid seat numbers');?></section>
<?php elseif($tab==='settings'):?>
<section><h2>Checkout configuration</h2><div class="cw-course-facts"><div><small>Public fee</small><strong>₹<?=h(number_format($price))?></strong></div><div><small>Private live test</small><strong>₹<?=h(number_format($testPrice))?></strong></div><div><small>Checkout mode</small><strong><?=h($mode)?></strong></div></div><p class="cw-muted">Payment credentials and public launch controls remain in private server configuration.</p><a href="/admin.php#payu">Open PayU authentication settings →</a></section>
<section><h2>Private payment test</h2><p>Start a one-participant live ₹<?=h(number_format($testPrice))?> test for 15 minutes. This can create a real payment; no seat is assigned until verification. The public price is unchanged.</p><?php if($mode==='Private testing only'):?><?php ff_admin_action('start_pilot','Start private ₹'.number_format($testPrice).' payment test');?><?php else:?><p>Private testing is unavailable in the current configuration.</p><?php endif;?><p><a href="<?=h(ff_admin_tab('reconciliation'))?>">Reset or reconcile an earlier test</a></p></section>
<?php endif;?>
<footer class="cw-page-foot">Crownstun · Training operations · Payment and booking history retained</footer></main></div></body></html>