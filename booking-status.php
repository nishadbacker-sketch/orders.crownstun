<?php
require __DIR__.'/bootstrap.php';
start_session();
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require __DIR__.'/payu-auth.php';
require __DIR__.'/payu-links.php';
$b=null;$link=null;$payment=null;$paid=0;$signed=false;
try{
 $d=db();$id=0;
 // A signed invoice grants read-only access to that booking, not permission to record payments.
 if(isset($_GET['invoice'])||isset($_GET['sig'])||isset($_GET['expires'])){
  $invoice=$_GET['invoice']??'';$sig=$_GET['sig']??'';$expiry=$_GET['expires']??'';
  if(is_string($invoice)&&is_string($sig)&&is_string($expiry)&&preg_match('/^CS[A-F0-9]{20}$/D',$invoice)&&preg_match('/^[0-9]{10}$/D',$expiry)&&preg_match('/^[a-f0-9]{64}$/D',$sig)&&(int)$expiry>=time()&&(int)$expiry<=time()+31*86400){
   $expected=hash_hmac('sha256','crownstun-payment-status-v1|'.$invoice.'|'.$expiry,config()['rate_secret']);
   if(hash_equals($expected,$sig)){
    $q=$d->prepare("SELECT booking_id,purpose,amount_paise,state FROM agency_payu_links WHERE invoice_no=? AND mode='live'");$q->execute([$invoice]);$payment=$q->fetch();
    if($payment){$id=(int)$payment['booking_id'];$signed=true;}
   }
  }
 }elseif(!empty($_SESSION['public_booking_id'])){$id=(int)$_SESSION['public_booking_id'];}
 if($id>0){
  $q=$d->prepare('SELECT b.reference,b.total_paise,b.advance_paise,b.stage,COALESCE((SELECT SUM(p.amount_paise) FROM agency_payments p WHERE p.booking_id=b.id),0) paid FROM agency_bookings b WHERE b.id=?');$q->execute([$id]);$b=$q->fetch();
  if($b){$paid=(int)$b['paid'];if(!$signed){$q=$d->prepare("SELECT link_url FROM agency_payu_links WHERE booking_id=? AND purpose='advance' AND mode='live' AND state='open'");$q->execute([$id]);$link=$q->fetchColumn();}}
 }
}catch(Throwable $e){$b=null;}
?><!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Crownstun | Payment status</title>
<style>body{font:16px/1.6 system-ui;max-width:620px;margin:50px auto;padding:20px;color:#142b45;background:#f5f7fa}main{background:white;border:1px solid #d8e2ed;padding:clamp(20px,5vw,36px);border-radius:16px}a{color:#124f80}h1{line-height:1.2}dt{color:#506176}dd{margin:0 0 12px;font-weight:650} .verified{color:#17663c}.pending{color:#805614}.button{display:inline-block;background:#142b45;color:white;padding:10px 18px;border-radius:8px;text-decoration:none}button{font:inherit;background:#142b45;color:white;border:0;padding:10px 18px;border-radius:8px;cursor:pointer}</style>
<main><p><strong>CROWNSTUN</strong> · Website services</p><h1>Payment status</h1>
<?php if($b):?>
<dl><dt>Booking reference</dt><dd><?=h($b['reference'])?></dd><dt>Agreed total</dt><dd>INR <?=h(number_format($b['total_paise']/100,2))?></dd><dt>Verified payments</dt><dd>INR <?=h(number_format($paid/100,2))?></dd><dt>Outstanding balance</dt><dd>INR <?=h(number_format(max(0,$b['total_paise']-$paid)/100,2))?></dd></dl>
<?php if($b['stage']==='Cancelled'):?><h2>Booking cancelled</h2><p>Contact support regarding your booking and any payments.</p>
<?php elseif(($signed&&$payment['state']==='verified')||(!$signed&&$paid>=(int)$b['advance_paise'])):?>
<h2 class="verified"><?= $signed?'Payment verified':'Advance verified' ?></h2>
<?php if($signed):?><p>Verified <?=h($payment['purpose'])?> payment: INR <?=h(number_format($payment['amount_paise']/100,2))?>.</p><?php endif;?>
<p>Your verified payment is recorded. Contact support if you need assistance with your receipt.</p>
<?php else:?><h2 class="pending">Awaiting payment verification</h2><p>If you have already paid, do not pay again. Crownstun verifies payments separately with PayU. Refresh this page after verification.</p>
<?php if(!$signed&&$paid===0&&$b['stage']==='Awaiting advance'&&agency_payu_url($link)):?><p><a href="<?=h($link)?>" rel="noopener noreferrer">Continue to PayU only if you have not paid</a></p><?php endif;?>
<p><button type="button" onclick="location.reload()">Refresh payment status</button></p>
<?php endif;?>
<?php else:?><h2 class="pending">Payment status not available in this browser</h2><p>If you received a successful payment notification from PayU, keep your transaction reference and do not pay again. Crownstun must independently verify your payment. Contact support with your reference for your booking status and receipt.</p><?php if(!empty($_SESSION['admin'])):?><p><a class="button" href="admin.php#bookings">Open administrator bookings</a></p><?php endif;endif;?>
<p><a href="mailto:support@crownstun.com">Contact Crownstun Support</a> · <a href="index.php">Back to website offer</a></p></main></html>
