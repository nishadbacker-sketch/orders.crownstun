<?php
declare(strict_types=1);
define('FF_WORKSHOP',true);require __DIR__.'/core.php';ff_session();
header('X-Robots-Tag: noindex, nofollow');$b=null;$seats=[];$notice='';
try{
 $ref=is_string($_GET['ref']??null)?$_GET['ref']:($_SESSION['ff_reference']??'');
 $d=db();$b=ff_get($d,$ref);
 // The opaque 96-bit booking reference grants read-only access to non-PII receipt details.
 try{
 if(!in_array($b['state'],['paid','released'],true)){
 if(!rate('ff-status',30))throw new DomainException('Status check limit reached.');
 // Lookup only: never issue a new payment link from the customer status page.
 if($b['state']==='reserved'||!agency_payu_url($b['payment_url']))$b=ff_create_link($d,$b,false);
 if($b['state']!=='paid')$b=ff_verify($d,$b);
 }
 }catch(FFInvoiceNotFound $e){$notice='PayU reports that this payment request is missing. No booking is confirmed. Return to the workshop to start again after the failed request is cleared.';}
 catch(Throwable $e){$notice='Gateway check unsuccessful. Do not pay again if already charged. Crownstun can review this booking in Workshop Admin.';}
 $seats=ff_seats($d,(int)$b['id']);
 if($b['state']==='paid'&&(count($seats)!==(int)$b['seats']||empty($b['txn_id'])||empty($b['receipt'])||empty($b['verified_at'])))throw new DomainException('Verified booking details require review.');
}catch(Throwable $e){$b=null;}
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fusion Fresh | Booking status</title><style>body{background:#f1faee;color:#1b4332;font:16px/1.6 system-ui;max-width:640px;margin:40px auto;padding:20px}main{background:white;padding:28px;border-radius:18px;border:1px solid #b7e4c7}a{color:#1b4332}strong{font-weight:750}button,.btn{display:inline-block;padding:12px 20px;background:#1b4332;color:white;border:0;border-radius:8px;text-decoration:none;font:inherit;cursor:pointer}@media print{button,.btn,.support{display:none}}</style><main><p>CROWNSTUN · FUSION FRESH</p><h1><?= $b&&$b['state']==='paid'?'Workshop booking confirmed':'Workshop payment status' ?></h1><p>20 December 2026 · 10:00 AM · Thrissur</p>
<?php if($b):?><p>Reference: <strong><?=h($b['reference'])?></strong></p><p>Full fee: <strong>₹<?=h(number_format($b['amount_paise']/100,2))?></strong></p>
<?php if($b['state']==='paid'):?><h2>Payment verified — seats confirmed</h2><p>Seat numbers: <strong><?=h(implode(', ',array_map(fn($n)=>sprintf('%02d',$n),$seats)))?></strong></p><p>Receipt: <?=h($b['receipt'])?></p><p>PayU transaction: <?=h($b['txn_id'])?></p><p>Verified at (UTC): <?=h($b['verified_at'])?></p><button onclick="window.print()">Print / save receipt</button>
<?php elseif($b['state']==='released'):?><h2>Payment request closed — no booking</h2><p><a href="./#booking">Return to workshop and start a new payment</a></p>
<?php else:?><h2><?= $b['state']==='reserved'?'Checkout link not yet available':'Awaiting payment verification' ?></h2><p>Participants: <?=h($b['seats'])?>. No confirmed booking or assigned seat until payment verification.</p><p><?=h($notice)?></p><?php if($b['state']==='reserved'):?><p><a href="admin.php">Crownstun administrator: review this payment request</a></p><?php endif;?><p>If already charged, do not pay again. Refresh to check status.</p><?php if($b['state']==='open'&&$notice===''&&agency_payu_url($b['payment_url'])):?><a class="btn" href="<?=h($b['payment_url'])?>" rel="noopener noreferrer">Pay only if unpaid</a><?php endif;?><p><button onclick="location.reload()">Refresh status</button></p><?php endif;?>
<?php else:?><p>Booking status unavailable. Contact support with your transaction reference if you have paid.</p><?php endif;?><p class="support"><a href="https://wa.me/919072075455">Crownstun support</a> · <a href="./">Workshop page</a></p></main></html>
