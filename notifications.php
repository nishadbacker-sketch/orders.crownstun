<?php
declare(strict_types=1);
define('FF_WORKSHOP',true);
require __DIR__.'/fusion-fresh-microgreens/core.php';
start_session();
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){header('Location: /admin.php');exit;}
$_SESSION['admin_at']=time();
require_once __DIR__.'/workspace-navigation.php';
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
const CW_WA_BUSINESS_NUMBER='919072075455';
const CW_WA_BUSINESS_DISPLAY='+91 90720 75455';
function wa_phone($v):?string{
 if(!is_string($v)||!preg_match('/^[+0-9 ()-]+$/D',$v))return null;
 $n=preg_replace('/[^0-9]/','',$v);
 if(preg_match('/^[6-9][0-9]{9}$/D',$n))return '91'.$n;
 if(preg_match('/^0[6-9][0-9]{9}$/D',$n))return '91'.substr($n,1);
 return preg_match('/^91[6-9][0-9]{9}$/D',$n)?$n:null;
}
function wa_paid(array $b):bool{
 return $b['state']==='paid'&&!empty($b['txn_id'])&&!empty($b['receipt'])&&!empty($b['verified_at'])&&(int)$b['amount_paise']===(int)$b['seats']*FF_PRICE;
}
function wa_ready(PDO $d):bool{
 try{$d->query('SELECT phone,consent,evidence,updated_at FROM cw_wa_ng_consent LIMIT 1');$d->query('SELECT booking_id,phone,kind,sent_at FROM cw_wa_ng_log LIMIT 1');return true;}catch(Throwable $e){return false;}
}
function wa_csrf():void{echo '<input type="hidden" name="csrf" value="'.h(csrf()).'">';}
function wa_messages(PDO $d,array $b,DateTimeImmutable $now):array{
 if(!wa_paid($b))return [];
 $seats=ff_seats($d,(int)$b['id']);if(count($seats)!==(int)$b['seats']||!$seats)return [];
 return wa_render_messages($b,$seats,$now);
}
function wa_render_messages(array $b,array $seats,DateTimeImmutable $now):array{
 $name=trim((string)$b['name']);$numbers=implode(', ',array_map(static fn($n)=>sprintf('%02d',$n),$seats));
 $start=new DateTimeImmutable('2026-12-19 10:00:00',new DateTimeZone('Asia/Kolkata'));
 $end=new DateTimeImmutable('2026-12-19 15:30:00',new DateTimeZone('Asia/Kolkata'));
 $venue='BISMILLA Building, First Floor, Old Pattalam Rd, Veliyannur, Thrissur, Keralam 680001';
 $event="NutriGrow Microgreens Workshop | 19 December 2026 | 10 AM–3:30 PM IST\nVenue: ".$venue;
 $intro="Hello ".$name.",\n\n";$footer="\n\nCrownstun Strategy Group\nWhatsApp support: ".CW_WA_BUSINESS_DISPLAY."\nReply STOP if you do not wish to receive further WhatsApp updates.";
 $m=[];
 if($now<$end){
 $m['confirmation']=['Booking & payment confirmation',$intro."Your NutriGrow payment has been verified. Seats: ".$numbers." (".$b['seats']." participant(s)). Amount: ₹".number_format((int)$b['amount_paise']/100,2).".\nBooking reference: ".$b['reference']."\nReceipt reference: ".$b['receipt']."\n\n".$event.$footer];
 }
 if($now>=$start->modify('-24 hours')&&$now<$start){
 $m['reminder']=['24-hour reminder',$intro."A reminder about your confirmed workshop. Seats: ".$numbers.".\n".$event."\nRegistration opens at 9:30 AM (proposed). Please arrive before the workshop starts.".$footer];
 }
 if($now>=$start->setTime(8,0)&&$now<$start){
 $m['event_day']=['Event-day reminder',$intro."Your NutriGrow workshop is today. Please arrive before 10 AM. Seats: ".$numbers.".\n".$event.$footer];
 }
 if($now>=$end&&$now<$end->modify('+7 days')){
 $m['follow_up']=['Post-event feedback',$intro."Thank you for registering for the NutriGrow workshop. We welcome your feedback; please reply to this message with your suggestions.".$footer];
 }
 return $m;
}
function wa_selftest():array{
 $tz=new DateTimeZone('Asia/Kolkata');
 $b=['name'=>'TEST PARTICIPANT','state'=>'paid','txn_id'=>'TEST-ONLY','receipt'=>'TEST-RECEIPT','verified_at'=>'2026-12-09 00:00:00','amount_paise'=>2*FF_PRICE,'seats'=>2,'reference'=>'TEST-NOT-A-BOOKING'];
 $at=static fn(string $s)=>new DateTimeImmutable($s,$tz);
 $before=wa_render_messages($b,[1,2],$at('2026-12-17 10:00:00'));
 $reminder=wa_render_messages($b,[1,2],$at('2026-12-18 10:00:00'));
 $day=wa_render_messages($b,[1,2],$at('2026-12-19 08:00:00'));
 $after=wa_render_messages($b,[1,2],$at('2026-12-19 15:30:00'));
 $closed=wa_render_messages($b,[1,2],$at('2026-12-26 15:30:00'));
 $unpaid=$b;$unpaid['state']='open';$test=$b;$test['amount_paise']=1;
 $msg=$before['confirmation'][1]??'';
 return ['checks'=>[
 'Verified commercial booking eligibility'=>wa_paid($b)&&!wa_paid($unpaid)&&!wa_paid($test),
 'Indian mobile normalization and rejection'=>wa_phone('+91 90000 00000')==='919000000000'&&wa_phone('9000000000')==='919000000000'&&wa_phone('12345')===null,
 'Confirmation before event'=>array_keys($before)===['confirmation'],
 '24-hour reminder window'=>array_keys($reminder)===['confirmation','reminder'],
 'Event-day reminder window'=>array_keys($day)===['confirmation','reminder','event_day'],
 'Post-event feedback and expiry'=>array_keys($after)===['follow_up']&&$closed===[],
 'Personalization and corrected venue'=>str_contains($msg,'TEST PARTICIPANT')&&str_contains($msg,'01, 02')&&str_contains($msg,'Old Pattalam Rd')&&str_contains($msg,'TEST-RECEIPT')&&str_contains($msg,CW_WA_BUSINESS_DISPLAY),
 'URL message encoding'=>rawurldecode(rawurlencode($msg))===$msg
 ],'preview'=>$msg];
}
$now=new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'));
$notice=$_SESSION['cw_wa_notice']??'';unset($_SESSION['cw_wa_notice']);$error='';$ready=false;$known=false;$bookings=[];$consents=[];$logs=[];
try{
 $d=db();$ready=wa_ready($d);
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
  $action=$_POST['action']??'';
  if($action==='setup'){
   $d->exec("CREATE TABLE IF NOT EXISTS cw_wa_ng_consent (phone VARCHAR(15) PRIMARY KEY,consent ENUM('allowed','blocked') NOT NULL,evidence VARCHAR(200) NOT NULL,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $d->exec("CREATE TABLE IF NOT EXISTS cw_wa_ng_log (booking_id BIGINT UNSIGNED NOT NULL,phone VARCHAR(15) NOT NULL,kind VARCHAR(32) NOT NULL,sent_at DATETIME NOT NULL,PRIMARY KEY(booking_id,phone,kind)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   if(!wa_ready($d))throw new DomainException('Notification storage initialization incomplete.');
   $notice='Notification storage initialized. No messages sent.';
  }else{
   if(!$ready)throw new DomainException('Initialize notification storage first.');
   $ref=is_string($_POST['ref']??null)?$_POST['ref']:'';$b=ff_get($d,$ref);
   $phone=wa_phone($b['phone']??null);if(!$phone)throw new DomainException('Valid Indian mobile number required.');
   if($action==='consent'){
    $status=$_POST['status']??'';$evidence=trim(is_string($_POST['evidence']??null)?$_POST['evidence']:'');
    if(!in_array($status,['allowed','blocked'],true)||$evidence===''||mb_strlen($evidence)>200)throw new DomainException('Record the participant’s permission or opt-out source (maximum 200 characters).');
    if($status==='allowed'&&!wa_paid($b))throw new DomainException('Only verified commercial bookings are eligible for this event queue.');
    $d->prepare("INSERT INTO cw_wa_ng_consent (phone,consent,evidence) VALUES (?,?,?) ON DUPLICATE KEY UPDATE consent=VALUES(consent),evidence=VALUES(evidence),updated_at=CURRENT_TIMESTAMP")->execute([$phone,$status,$evidence]);
    $notice=$status==='allowed'?'Event-specific WhatsApp consent recorded.':'Opt-out recorded. WhatsApp links disabled for this number.';
   }elseif($action==='sent'){
    $kind=$_POST['kind']??'';$m=wa_messages($d,$b,$now);
    if(!is_string($kind)||!isset($m[$kind]))throw new DomainException('This notification is not eligible now.');
    if(($_POST['confirm']??'')!=='yes')throw new DomainException('Confirm only after actually sending in WhatsApp.');
    $d->beginTransaction();try{
     $q=$d->prepare('SELECT consent FROM cw_wa_ng_consent WHERE phone=? FOR UPDATE');$q->execute([$phone]);
     if($q->fetchColumn()!=='allowed')throw new DomainException('WhatsApp consent is not recorded.');
     $d->prepare('INSERT INTO cw_wa_ng_log (booking_id,phone,kind,sent_at) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE sent_at=sent_at')->execute([(int)$b['id'],$phone,$kind]);
     $d->commit();$notice='Operator-reported send saved. WhatsApp delivery is not verified.';
    }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
   }else throw new DomainException('Invalid action.');
  }
  $_SESSION['cw_wa_notice']=$notice;header('Location: /notifications.php',true,303);exit;
 }
 $rows=$d->query("SELECT * FROM ff_workshop_bookings WHERE state='paid' ORDER BY id DESC")->fetchAll();
 if($ready){foreach($d->query('SELECT * FROM cw_wa_ng_consent') as $c)$consents[$c['phone']]=$c;foreach($d->query('SELECT * FROM cw_wa_ng_log') as $l)$logs[$l['booking_id'].':'.$l['phone'].':'.$l['kind']]=$l;}
 foreach($rows as $b){if(!wa_paid($b))continue;$b['wa_phone']=wa_phone($b['phone']??null);$b['wa_messages']=wa_messages($d,$b,$now);$bookings[]=$b;}
 $known=true;
}catch(Throwable $e){$error=$e instanceof DomainException?$e->getMessage():'Notification data or storage unavailable. No messages sent.';}
$due=0;$allowed=0;$blocked=0;$unknown=0;$invalid=0;
foreach($bookings as $b){$p=$b['wa_phone'];if(!$p){$invalid++;continue;}$state=$consents[$p]['consent']??'';if($state==='allowed'){$allowed++;foreach($b['wa_messages'] as $key=>$msg){if(!isset($logs[$b['id'].':'.$p.':'.$key]))$due++;}}elseif($state==='blocked')$blocked++;else $unknown++;}
?><!doctype html><html lang="en"><head><link rel="icon" type="image/png" sizes="120x120" href="/assets/crownstun-favicon.png?v=2"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Crownstun Connect | Free WhatsApp notifications</title><meta name="robots" content="noindex,nofollow"><style><?php readfile(__DIR__.'/assets/module-workspace.css'); ?>
.wa-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:12px;margin:16px 0}.wa-box{background:white;border:1px solid #dce5ef;border-radius:12px;padding:16px;color:#172b46;margin-bottom:12px;min-width:0}.wa-box h2,.wa-box h3{margin:0 0 8px}.wa-grid strong{display:block;font-size:25px}.wa-muted{color:#52647b;font-size:13px}.wa-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.wa-action{display:inline-block;background:#146c43;color:white!important;text-decoration:none;border-radius:8px;padding:9px 12px;font-weight:700}.wa-box input[type=text],.wa-box select{border:1px solid #b9c9d9;padding:9px;border-radius:6px;background:white;color:#172b46;max-width:100%}.wa-box button{cursor:pointer}.wa-msg{border-top:1px solid #dce5ef;padding:12px 0}.wa-msg summary{cursor:pointer;color:#1a3a73}.wa-msg pre{white-space:pre-wrap;overflow-wrap:anywhere;font:13px/1.5 system-ui,sans-serif;background:#f2f6f3;padding:10px;border-radius:7px}.wa-confirm{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.wa-hero{background:#143b30;color:#fff;padding:20px;border-radius:12px}.wa-hero p{color:#e5f0ea}.wa-hero h2{margin:0}.wa-hero small{color:#e5f0ea}@media(max-width:640px){.wa-actions{align-items:stretch;flex-direction:column}.wa-box input[type=text]{width:100%}}
</style></head><body><div class="cw-module-shell"><?php crown_module_sidebar('notifications');?><main class="main" id="cw-main" tabindex="-1"><header class="cw-page-head"><div><p class="cw-eyebrow">CROWNSTUN / NOTIFICATIONS</p><h1>Crownstun Connect</h1><p>WhatsApp Notification Centre · Free edition</p></div><a class="cw-outline-btn" href="/event-management.php">Training &amp; events</a></header>
<nav class="cw-module-tabs" aria-label="Notification centre"><a class="active" aria-current="page" href="/notifications.php">Live queue &amp; history</a><a href="/notification-rules.php">Portal-wide rules</a><a href="/android-gateway.php">Android gateway</a></nav>
<section class="wa-hero"><h2>₹0 platform messaging charges</h2><p>Prepare personalized messages using existing verified bookings. Open each chat in WhatsApp Business and press Send yourself. No paid API, subscription, background sending or unofficial automation.</p><small>Ordinary individual WhatsApp messages only. Internet/data costs may apply. Central sending account: <strong><?=h(CW_WA_BUSINESS_DISPLAY)?></strong>. Before pressing Send, confirm that WhatsApp Business is signed in to this number. The portal cannot select or verify the sending account.</small></section>
<?php if($notice):?><p class="cw-operation-notice" role="status"><?=h($notice)?></p><?php endif;if($error):?><p class="cw-operation-notice" role="alert"><?=h($error)?></p><?php endif;?>
<div class="wa-grid"><?php foreach(['Verified bookings'=>$known?count($bookings):'—','Consent recorded'=>$known&&$ready?$allowed:'—','Opted out'=>$known&&$ready?$blocked:'—','Needs consent'=>$known&&$ready?$unknown:'—','Invalid number'=>$known?$invalid:'—','Messages due'=>$known&&$ready?$due:'—','Operator-reported sends'=>$known&&$ready?count($logs):'—'] as $label=>$value):?><div class="wa-box"><small><?=h($label)?></small><strong><?=h($value)?></strong></div><?php endforeach;?></div>
<?php if(!$ready):?><section class="wa-box"><h2>Initialize notification storage</h2><p>Creates two dedicated tables for event-specific consent and manually recorded sends. No booking or payment tables are changed. No messages are sent.</p><form method="post"><?php wa_csrf();?><button class="cw-primary-btn" name="action" value="setup">Initialize notification storage</button></form></section><?php endif;?>
<section class="wa-box"><h2>NutriGrow · 19 December 2026</h2><p class="wa-muted">One queue per commercial booking (one message covers all seats). Private tests and unverified payments are excluded. Reminder windows follow India time. WhatsApp permission must be obtained and recorded separately; payment is not consent. Delivery/read status is unavailable without an API. Do not use group broadcasting or add customers to a group without permission.</p><p>Current time: <?=h($now->format('d M Y, H:i'))?> IST.</p><p><strong>Central WhatsApp:</strong> <a href="<?=h('https://wa.me/'.CW_WA_BUSINESS_NUMBER)?>" target="_blank" rel="noopener noreferrer"><?=h(CW_WA_BUSINESS_DISPLAY)?></a></p><p><strong>Workflow:</strong> Record permission → Open WhatsApp → Send → Mark as sent. If someone replies STOP, record the opt-out immediately.</p></section>
<?php if($known&&!$bookings):?><section class="wa-box">No verified commercial bookings found.</section><?php endif;?>
<?php foreach($bookings as $b):$p=$b['wa_phone'];$c=$consents[$p??'']??[];$state=$c['consent']??'';?><article class="wa-box"><h3><?=h($b['name'])?></h3><p class="wa-muted"><?=h($b['reference'])?> · <?=h($b['seats'])?> seat(s) · <?=h($p?'+'.$p:'Invalid or unsupported mobile number')?></p><p><strong><?=h($state==='allowed'?'Consented':($state==='blocked'?'Opted out':'Consent not recorded'))?></strong><?php if($c):?> · <?=h($c['evidence'])?><?php endif;?></p>
<?php if($ready&&$p):?><form method="post" class="wa-actions"><?php wa_csrf();?><input type="hidden" name="action" value="consent"><input type="hidden" name="ref" value="<?=h($b['reference'])?>"><label>Permission or opt-out source <input type="text" name="evidence" required maxlength="200" placeholder="e.g. participant agreed by phone on 9 Dec"></label><button name="status" value="allowed">Record permission</button><button name="status" value="blocked">Record opt-out</button></form><?php endif;?>
<?php if(!$b['wa_messages']):?><p class="wa-muted">No messages currently due, or verified seat inventory requires reconciliation.</p><?php endif;?>
<?php foreach($b['wa_messages'] as $kind=>[$label,$msg]):$l=$logs[$b['id'].':'.$p.':'.$kind]??null;?><div class="wa-msg"><strong><?=h($label)?></strong> · <?=h($l?'Operator-reported sent':($ready&&$state==='allowed'?'Ready to send':'Blocked until permission recorded'))?><?php if($l):?> (<?=h($l['sent_at'])?> UTC)<?php endif;?><details><summary>Preview message</summary><pre><?=h($msg)?></pre></details>
<?php if($ready&&$p&&$state==='allowed'&&!$l):?><div class="wa-actions"><a class="wa-action" href="<?=h('https://wa.me/'.$p.'?text='.rawurlencode($msg))?>" target="_blank" rel="noopener noreferrer">Open WhatsApp ↗</a><form method="post" class="wa-confirm"><?php wa_csrf();?><input type="hidden" name="action" value="sent"><input type="hidden" name="ref" value="<?=h($b['reference'])?>"><input type="hidden" name="kind" value="<?=h($kind)?>"><label><input type="checkbox" name="confirm" value="yes" required> I sent this message from <?=h(CW_WA_BUSINESS_DISPLAY)?></label><button>Mark sent</button></form></div><?php endif;?></div><?php endforeach;?></article><?php endforeach;?>
<?php if($ready):?><section class="wa-box"><h2>Notification history</h2><p class="wa-muted">Operator-reported sends, including notifications whose reminder window has closed. Not WhatsApp delivery or read confirmations.</p><?php if(!$logs):?><p>No sends recorded.</p><?php else:?><div class="scroll"><table><thead><tr><th>Booking ID</th><th>Recipient</th><th>Notification</th><th>Recorded sent (IST)</th></tr></thead><tbody><?php $history=array_values($logs);usort($history,static fn($a,$b)=>strcmp($b['sent_at'],$a['sent_at']));foreach($history as $l):?><tr><td><?=h($l['booking_id'])?></td><td><?=h('+'.$l['phone'])?></td><td><?=h(str_replace('_',' ',$l['kind']))?></td><td><?=h((new DateTimeImmutable($l['sent_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, H:i'))?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><?php endif;?>
<section class="wa-box"><h2>Readiness &amp; safe test</h2><p class="wa-muted">Runs template and schedule checks on synthetic data only. Does not send a WhatsApp message, change consent, create bookings or add send-history entries.</p><p>Live booking read: <strong><?=$known?'Available':'Unavailable'?></strong> · Notification tables: <strong><?=$ready?'Available':'Not initialized / unavailable'?></strong></p><p><a class="cw-outline-btn" href="/notifications.php?selftest=1#safe-test">Run safe self-test</a></p><div id="safe-test"><?php if(($_GET['selftest']??'')==='1'):$testResult=wa_selftest();$pass=count(array_filter($testResult['checks']));?><p><strong><?=h($pass)?> / <?=h(count($testResult['checks']))?> synthetic checks passed.</strong></p><div class="scroll"><table><thead><tr><th>Check</th><th>Result</th></tr></thead><tbody><?php foreach($testResult['checks'] as $label=>$ok):?><tr><td><?=h($label)?></td><td><?=$ok?'PASS':'FAIL'?></td></tr><?php endforeach;?></tbody></table></div><details><summary>Sample confirmation (not a real booking)</summary><pre style="white-space:pre-wrap;overflow-wrap:anywhere"><?=h($testResult['preview'])?></pre></details><p class="wa-muted">Manual WhatsApp delivery, real consent and database write behavior are not validated by this synthetic test.</p><?php endif;?></div></section>
<section class="wa-box"><h2>Portal-wide notification automation</h2><p class="wa-muted">Review the event rules, template previews, required recipient consent and source readiness for every Crownstun workstream. NutriGrow is still the only live manual queue; other divisions are not connected to automatic dispatch.</p><a class="cw-outline-btn" href="/notification-rules.php">Open portal-wide rules</a></section>
</main></div></body></html>