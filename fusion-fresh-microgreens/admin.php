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
$commercialPaid=array_values(array_filter($paid,static fn($b)=>!empty($b['txn_id'])&&!empty($b['receipt'])&&!empty($b['verified_at'])&&(int)$b['amount_paise']===(int)$b['seats']*FF_PRICE));
$revenue=array_sum(array_column($commercialPaid,'amount_paise'))/100;
$confirmed=array_sum(array_column($commercialPaid,'seats'));$held=array_sum(array_column($pending,'seats'));
$tabs=['overview'=>'Overview','courses'=>'Courses','participants'=>'Participants','payments'=>'Payments & receipts','profitability'=>'Profitability','reconciliation'=>'Reconciliation','settings'=>'Payment testing'];
$tab=is_string($_GET['tab']??null)?$_GET['tab']:'overview';if(!isset($tabs[$tab]))$tab='overview';
if($_SERVER['REQUEST_METHOD']==='POST'){$action=$_POST['action']??'';$tab=in_array($action,['reset_pilot','clear_unpaid_numbers','release','archive_paid_test'],true)?'reconciliation':'payments';}
$search=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,120):'';
$filter=is_string($_GET['state']??null)?$_GET['state']:'all';if(!in_array($filter,['all','paid','pending','released'],true))$filter='all';
$visible=$tab==='participants'?$commercialPaid:$rows;
if($tab==='payments'&&$filter!=='all')$visible=array_values(array_filter($visible,fn($b)=>$filter==='pending'?in_array($b['state'],['reserved','open'],true):($filter==='paid'?($b['state']==='paid'||ff_archived_paid_test($b)):$b['state']===$filter)));
if($search!=='')$visible=array_values(array_filter($visible,fn($b)=>mb_stripos(implode(' ',[$b['name'],$b['phone'],$b['email'],$b['reference'],$b['invoice'],$b['receipt']??'']),$search)!==false));
$states=['paid'=>'Payment verified','reserved'=>'Payment request · link not ready','open'=>'Payment request · link issued','released'=>'Closed · no confirmed booking'];
$price=FF_PRICE/100;$testPrice=CROWN_FUSION_WORKSHOP_TEST_PAISE/100;
$mode='Unavailable';try{$cfg=ff_config();$mode=($cfg['workshop_public']??false)===true?'Public checkout enabled':'Private testing only';}catch(Throwable $e){}
function ff_admin_tab(string $tab):string{return 'admin.php?'.http_build_query(['tab'=>$tab]);}
function ff_admin_action(string $action,string $label):void{?><form method="post" class="cw-inline-form"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button name="action" value="<?=h($action)?>"><?=h($label)?></button></form><?php }
?><!doctype html><html lang="en"><head><link rel="icon" type="image/png" sizes="120x120" href="/assets/crownstun-favicon.png?v=2"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Crownstun | Training &amp; Events</title><style><?php readfile(dirname(__DIR__).'/assets/module-workspace.css'); ?></style><meta name="robots" content="noindex,nofollow"></head><body class="cw-training"><div class="cw-module-shell"><?php require_once dirname(__DIR__).'/workspace-navigation.php'; crown_module_sidebar('training'); ?><main class="main" id="cw-main" tabindex="-1">
<header class="cw-page-head"><div><p class="cw-eyebrow">TRAINING &amp; EVENTS / <?=h(strtoupper($tabs[$tab]))?></p><h1><?=h($tabs[$tab])?></h1><p class="cw-muted">Course catalogue · enrolment · event operations · verified payments</p></div><a class="cw-outline-btn" href="./" target="_blank" rel="noopener noreferrer">View public workshop ↗</a></header>
<?php crown_training_tabs($tab); ?>
<?php if($notice!==''):?><p class="cw-operation-notice" role="status"><?=h($notice)?></p><?php endif;?>
<?php if($available===null):?><p class="cw-operation-notice">Register unavailable. Counts and payment history cannot be verified.</p><?php endif;?>
<?php if($tab==='overview'||$tab==='courses'):?>
<?php if($tab==='overview'):?><div class="cw-training-metrics cw-four-metrics">
<div><span>Confirmed participants</span><strong><?=h($available===null?'—':$confirmed)?> / 20</strong><small>Commercial paid seats only</small></div>
<div><span>Available for checkout</span><strong><?=h($available===null?'—':$available)?></strong><small>Excludes temporary capacity holds</small></div>
<div><span>Pending participants</span><strong><?=h($available===null?'—':$held)?></strong><small>No seats assigned</small></div>
<div><span>Verified collections</span><strong><?=$available===null?'—':'₹'.h(number_format($revenue,2))?></strong><small>Commercial verified collections; test payments excluded</small></div></div><?php endif;?>
<section class="cw-course-card"><div class="cw-course-main"><p class="cw-eyebrow">COURSE 01 · WORKSHOP</p><h2>NutriGrow Microgreens</h2><p class="cw-muted">Practical microgreens cultivation workshop</p><div class="cw-course-facts"><div><small>Date &amp; time</small><strong>19 Dec 2026 · 10 AM</strong></div><div><small>Location</small><strong>Thrissur</strong></div><div><small>Course fee</small><strong>₹<?=h(number_format($price))?></strong></div><div><small>Capacity</small><strong>20 participants</strong></div></div><p class="cw-muted"><?=h($mode)?></p><div class="cw-action-row"><a class="cw-primary-btn" href="<?=h(ff_admin_tab('participants'))?>">Participant register</a><a class="cw-outline-btn" href="<?=h(ff_admin_tab('payments'))?>">Payment records</a><a class="cw-outline-btn" href="/event-management.php#event-seating">Seats &amp; attendance</a><a class="cw-outline-btn" href="/event-management.php#event-preparation">Event preparation</a><a class="cw-outline-btn" href="<?=h(ff_admin_tab('profitability'))?>">Batch profitability</a><a class="cw-outline-btn" href="/notifications.php">WhatsApp notifications</a></div></div><div class="cw-course-progress"><small>Confirmed enrolment</small><strong><?=h($available===null?'—':$confirmed)?> / 20</strong><?php if($available!==null):?><div class="cw-progress-track" role="progressbar" aria-label="Confirmed enrolment" aria-valuenow="<?=h($confirmed)?>" aria-valuemin="0" aria-valuemax="20"><i style="width:<?=h(min(100,$confirmed*5))?>%"></i></div><?php endif;?><p>Seats assigned only after payment verification.</p></div></section>
<?php if($tab==='courses'):?><section class="cw-course-card"><div class="cw-course-main"><p class="cw-eyebrow">COURSE 02 · WORKSHOP</p><h2>Roselle Candle Atelier</h2><p class="cw-muted">Candle making, creative skills and entrepreneurship for women, hobbyists and groups.</p><div class="cw-course-facts"><div><small>Date &amp; time</small><strong>To be confirmed</strong></div><div><small>Location</small><strong>Kerala · venue pending</strong></div><div><small>Course fee</small><strong>Not configured</strong></div><div><small>Capacity</small><strong>Not configured</strong></div></div><div class="cw-action-row"><a class="cw-outline-btn" href="https://candle.crownstun.com/" target="_blank" rel="noopener noreferrer">Public workshop ↗</a></div></div><div class="cw-course-progress"><small>Registration status</small><strong>Enquiries only</strong><p>Separate enrolment and payment integration pending. NutriGrow records do not include this course.</p></div></section><section class="cw-course-card"><div class="cw-course-main"><h2>B Tangle Yarn Craft — Macramé Workshop</h2><p>24 Dec 2026 · 2:30–5:00 PM · Municipal Bus Stand, Thrissur · ₹800 per participant · Capacity 20</p><div class="cw-action-row"><a class="cw-primary-btn" href="/macrame-workshop/admin.php">Macramé booking register</a><a class="cw-outline-btn" href="https://candle.crownstun.com/macrame-workshop/">Public booking page</a></div></div><div class="cw-course-progress"><small>Separate event inventory</small><p>View the macramé register for verified seats and payments.</p></div></section><p class="cw-muted">NutriGrow and Macramé use separate participant and payment registers. Roselle Candle Atelier remains an enquiry website.</p><?php else:?><div class="cw-workflow-grid"><section><h2>Payment requests</h2><p><?=h(count($pending))?> unresolved request(s). Review before accepting replacements.</p><a href="<?=h(ff_admin_tab('payments'))?>">Open payments →</a></section><section><h2>Reconciliation</h2><p><?=h(count($closed))?> closed request(s) retained for audit.</p><a href="<?=h(ff_admin_tab('reconciliation'))?>">Review records →</a></section><section><h2>Payment readiness</h2><p><?=h($mode)?>. Authentication is not proof of successful collection.</p><a href="<?=h(ff_admin_tab('settings'))?>">Manage testing →</a></section></div><?php endif;?>
<?php elseif($tab==='profitability'):?>
<?php
require_once dirname(__DIR__).'/gateway-estimates.php';
// Read-only commercial collections: exclude both active and archived pilot receipts.
$commercial=$commercialPaid;
$grossPaise=(int)array_sum(array_column($commercial,'amount_paise'));
$commercialSeats=(int)array_sum(array_column($commercial,'seats'));
$liveTests=array_values(array_filter($paid,static fn($b)=>(int)$b['amount_paise']===CROWN_FUSION_WORKSHOP_TEST_PAISE&&(int)$b['seats']===1&&!empty($b['txn_id'])&&!empty($b['receipt'])&&!empty($b['verified_at'])));
$pilotPaise=(int)array_sum(array_column($liveTests,'amount_paise'))+(int)array_sum(array_column($archivedTests,'amount_paise'));
$fmt=static fn($paise):string=>'₹'.number_format($paise/100,2);
$known=$available!==null;
$actualEstimate=['fee'=>0,'gst'=>0,'deduction'=>0,'net'=>0];foreach($commercial as $p){foreach(crown_gateway_estimate((int)$p['amount_paise']) as $k=>$v)$actualEstimate[$k]+=$v;}
$inputs=['trainer'=>'Trainer remuneration','venue'=>'Venue rental','materials'=>'Training materials','marketing'=>'Marketing expenses','refreshments'=>'Refreshments','other'=>'Other expenses','refunds'=>'Refunds / revenue adjustments'];
$vals=[];$valid=true;$requested=isset($_GET['calculate']);$rate=CROWN_GATEWAY_FEE_BPS/100;$gst=CROWN_GATEWAY_GST_BPS/100;$seats=null;
$read=static function(string $key,float $max):?float{$v=$_GET[$key]??null;if(!is_string($v)||!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D',$v))return null;$n=(float)$v;return $n<=$max?$n:null;};
if($requested){foreach($inputs as $k=>$label){$vals[$k]=$read($k,100000000);if($vals[$k]===null)$valid=false;}$seats=$read('forecast_seats',20);if($rate===null||$gst===null||$seats===null||floor($seats)!==$seats||$rate*(1+$gst/100)>100)$valid=false;}
?>
<div class="cw-training-metrics cw-four-metrics"><div><span>Verified commercial collections</span><strong><?=h($known?$fmt($grossPaise):'—')?></strong><small>Excludes private test payments</small></div><div><span>Commercial paid seats</span><strong><?=h($known?$commercialSeats.' / 20':'—')?></strong><small>Verified payment records only</small></div><div><span>Revenue at full capacity</span><strong><?=h($fmt(20*FF_PRICE))?></strong><small>Projection at configured public fee</small></div><div><span>Actual batch profit</span><strong>Not verified</strong><small>Settlement and expense records required</small></div></div>
<section><h2>Batch financial register</h2><p class="cw-muted">NutriGrow · 19 December 2026 · commercial payments only. Gross collections are not bank settlements or accounting profit.</p><div class="scroll"><table style="min-width:580px"><thead><tr><th>Financial item</th><th>Amount / status</th></tr></thead><tbody>
<tr><td>Verified commercial gross collections</td><td><?=h($known?$fmt($grossPaise):'Unavailable')?></td></tr><tr><td>Private test receipts (excluded from commercial revenue)</td><td><?=h($known?$fmt($pilotPaise):'Unavailable')?></td></tr><tr><td>Estimated PayU fee (2%)</td><td><?=h($known?$fmt($actualEstimate['fee']):'Unavailable')?></td></tr><tr><td>Estimated GST on fee (18%)</td><td><?=h($known?$fmt($actualEstimate['gst']):'Unavailable')?></td></tr><tr><td>Standard gateway charges (estimated)</td><td><?=h($known?$fmt($actualEstimate['deduction']):'Unavailable')?></td></tr><tr><td>Estimated net after gateway</td><td><?=h($known?$fmt($actualEstimate['net']):'Unavailable')?></td></tr><tr><td>Actual PayU fees</td><td>Not reconciled</td></tr><tr><td>Actual GST on PayU fees</td><td>Not reconciled</td></tr><tr><td>Net bank settlement / UTR</td><td>Not reconciled</td></tr><tr><td>Actual refunds, adjustments and operating expenses</td><td><a href="/event-management.php#event-costs">Event financial records</a> (manual; not reconciled in this view)</td></tr><tr><td>Actual net profit and margin</td><td>Unavailable until costs and adjustments are verified</td></tr></tbody></table></div><div class="cw-action-row" style="margin-top:12px"><a class="cw-outline-btn" href="<?=h(ff_admin_tab('payments'))?>">Payment register</a><a class="cw-outline-btn" href="<?=h(ff_admin_tab('reconciliation'))?>">Reconciliation</a></div></section>
<section><h2>NutriGrow · Profit planning calculator</h2><p class="cw-muted">Enter assumptions for the whole batch. Enter 0 explicitly for a cost that does not apply. Values are not saved and do not change payment records. This calculator estimates costs; it is not a settlement report.</p>
<form method="get" class="cw-profit-form" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:12px;align-items:end"><input type="hidden" name="tab" value="profitability"><input type="hidden" name="calculate" value="1">
<label>Forecast paid participants<input style="width:100%;display:block" type="number" name="forecast_seats" min="0" max="20" step="1" required value="<?=h($seats??20)?>"></label>
<div><strong>Standard gateway charges</strong><small>Automatically estimated at 2.36%, subject to transaction rounding.</small></div>
<?php foreach($inputs as $k=>$label):?><label><?=h($label)?> (₹)<input style="width:100%;display:block" type="number" name="<?=h($k)?>" min="0" max="100000000" step=".01" required value="<?=h($vals[$k]??'')?>"></label><?php endforeach;?><button type="submit">Calculate estimate</button></form>
<?php if($requested&&!$valid):?><p class="cw-operation-notice">Enter valid values for every assumption, including explicit zero where applicable.</p><?php elseif($requested&&$valid):
$expensePaise=(int)round((array_sum($vals)-$vals['refunds'])*100);$refundPaise=(int)round($vals['refunds']*100);
$estimate=static function(int $gross)use($expensePaise,$refundPaise):array{$e=crown_gateway_estimate($gross);return [$e['fee'],$e['gst'],$e['net'],$e['net']-$expensePaise-$refundPaise];};
$forecastGross=(int)$seats*FF_PRICE;[$fFee,$fTax,$fNet,$fProfit]=$estimate($forecastGross);[$aFee,$aTax,$aNet,$aProfit]=[$actualEstimate['fee'],$actualEstimate['gst'],$actualEstimate['net'],$actualEstimate['net']-$expensePaise-$refundPaise];[$capFee,$capTax,$capNet,$capProfit]=$estimate(20*FF_PRICE);$breakEven=null;for($i=0;$i<=20;$i++){if($estimate($i*FF_PRICE)[3]>=0){$breakEven=$i;break;}}
?><div class="scroll" style="margin-top:18px"><table style="min-width:590px"><thead><tr><th>Estimated figures</th><th>Current collections</th><th>Forecast (<?=h((int)$seats)?> seats)</th><th>Full capacity</th></tr></thead><tbody>
<?php foreach([
['Gross collection',$grossPaise,$forecastGross,20*FF_PRICE],
['Estimated PayU fee',$aFee,$fFee,$capFee],
['Estimated GST on gateway fee',$aTax,$fTax,$capTax],
['Estimated net after gateway',$aNet,$fNet,$capNet],
['Assumed operating expenses',$expensePaise,$expensePaise,$expensePaise],
['Assumed refunds / adjustments',$refundPaise,$refundPaise,$refundPaise],
['Estimated batch surplus / loss',$aProfit,$fProfit,$capProfit]
] as [$label,$a,$f,$cap]):?><tr><td><?=h($label)?></td><td><?=h($known?$fmt($a):'—')?></td><td><?=h($fmt($f))?></td><td><?=h($fmt($cap))?></td></tr><?php endforeach;?></tbody></table></div><p><strong>Estimated break-even:</strong> <?=h($breakEven===null?'Beyond 20-seat capacity':$breakEven.' paid participants')?> · <strong>Forecast margin:</strong> <?=h($forecastGross>0?number_format(100*$fProfit/$forecastGross,2).'%':'N/A')?></p><p class="cw-muted">Assumes fixed whole-batch operating costs and refunds across scenarios and one uniform gateway rate. Excludes unentered taxes and costs; commercial gross is not necessarily taxable revenue. Not actual profit.</p><?php endif;?></section>
<section><h2>Roselle Candle Atelier</h2><p>Profitability pending confirmed batch fee, capacity, checkout, settlements and expenses. No NutriGrow revenue is attributed to Roselle.</p><a href="https://candle.crownstun.com/" target="_blank" rel="noopener noreferrer">View Roselle workshop ↗</a></section>
<?php elseif(in_array($tab,['participants','payments'],true)):?>
<section><div class="cw-section-heading"><div><h2><?=$tab==='participants'?'Confirmed participant register':'Payment request and receipt register'?></h2><p class="cw-muted"><?=$tab==='participants'?'Only verified commercial bookings appear in this register. Test payments remain in payment and reconciliation records.':'All invoice states are retained for financial review.'?></p></div><strong><?=h(count($visible))?> records</strong></div>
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