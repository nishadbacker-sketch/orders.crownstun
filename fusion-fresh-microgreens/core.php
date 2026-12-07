<?php
declare(strict_types=1);
if(!defined('FF_WORKSHOP')){http_response_code(403);exit;}
require_once dirname(__DIR__).'/bootstrap.php';
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require_once dirname(__DIR__).'/payu-auth.php';
require_once dirname(__DIR__).'/payu-links.php';
const FF_PRICE=80000;
function ff_session():void{if(session_status()===PHP_SESSION_ACTIVE)return;ini_set('session.use_strict_mode','1');session_name('CROWNSTUN_FF_WORKSHOP');session_set_cookie_params(['lifetime'=>0,'path'=>'/fusion-fresh-microgreens/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();}
function ff_config():array{
 $c=crown_payu_config();
 if(($c['workshop_enabled']??false)!==true||($c['mode']??'')!=='live')throw new DomainException('Workshop checkout is not enabled. Contact Crownstun.');
 return $c;
}
function ff_checkout_access():array{
 $c=ff_config();
 if(($c['workshop_public']??false)===true)return $c;
 $pilot=$_COOKIE['CROWNSTUN_FF_PILOT']??'';
 $adminSid=$_COOKIE['CROWNSTUN_WEBSITE_ORDER']??'';
 if(!is_string($pilot)||!is_string($adminSid)||$adminSid===''||!preg_match('/^([0-9]{10})\.([a-f0-9]{64})$/D',$pilot,$m)||(int)$m[1]<time()||(int)$m[1]>time()+900||!hash_equals(hash_hmac('sha256','ff-pilot-v1|'.$m[1].'|'.$adminSid,config()['rate_secret']),$m[2]))throw new DomainException('Workshop checkout is not open to the public. Start a private test in Workshop Admin.');

 return $c;
}
function ff_available(PDO $d):int{
 $q=$d->query('SELECT COUNT(*) FROM ff_workshop_seats WHERE seat_no BETWEEN 1 AND 20 AND booking_id IS NULL');return (int)$q->fetchColumn();
}
function ff_return(string $ref):string{
 return 'https://orders.crownstun.com/fusion-fresh-microgreens/status.php?ref='.rawurlencode($ref);
}
function ff_get(PDO $d,string $ref):array{
 if(!preg_match('/^FF-[A-F0-9]{24}$/D',$ref))throw new DomainException('Invalid booking reference.');
 $q=$d->prepare('SELECT * FROM ff_workshop_bookings WHERE reference=?');$q->execute([$ref]);$b=$q->fetch();if(!$b)throw new DomainException('Booking not found.');return $b;
}
function ff_seats(PDO $d,int $id):array{
 $q=$d->prepare('SELECT seat_no FROM ff_workshop_seats WHERE booking_id=? ORDER BY seat_no');$q->execute([$id]);return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
}
function ff_check(array $remote,array $b):void{
 if(($remote['invoiceNumber']??null)!==$b['invoice']||agency_payu_paise($remote['totalAmount']??null)!==(int)$b['amount_paise']||($remote['isPartialPaymentAllowed']??null)!==false)throw new DomainException('Payment identity or amount mismatch. Contact support.');
}
function ff_create_link(PDO $d,array $b,bool $new):array{
 if(in_array($b['state'],['paid','released'],true))return $b;
 $c=ff_config();
 $customer=['name'=>$b['name'],'phone'=>$b['phone']];if($b['email']!=='')$customer['email']=$b['email'];
 $return=ff_return($b['reference']);
 $remote=$new?agency_payu_api($c,'',['source'=>'API','invoiceNumber'=>$b['invoice'],'description'=>'Fusion Fresh workshop '.$b['reference'],'subAmount'=>intdiv((int)$b['amount_paise'],100),'currency'=>'INR','maxPaymentsAllowed'=>1,'expiryDate'=>'2026-12-20 10:00:00','isAmountFilledByCustomer'=>false,'isPartialPaymentAllowed'=>false,'viaEmail'=>false,'viaSms'=>false,'viaWhatsapp'=>false,'successURL'=>$return,'failureURL'=>$return,'customer'=>$customer]):agency_payu_api($c,'/'.rawurlencode($b['invoice']));
 ff_check($remote,$b);
 if(agency_payu_paise($remote['totalAmountCollected']??null)===(int)$b['amount_paise'])return ff_verify($d,$b);
 if(($remote['active']??null)===false)throw new DomainException('Payment link inactive. Contact support.');
 $url=$remote['paymentLink']??null;if(!agency_payu_url($url))throw new DomainException('Invalid checkout URL. Contact support.');
 $d->prepare("UPDATE ff_workshop_bookings SET payment_url=?,state='open' WHERE id=? AND state IN ('reserved','open')")->execute([$url,$b['id']]);
 return ff_get($d,$b['reference']);
}
function ff_verify(PDO $d,array $b):array{
 if(in_array($b['state'],['paid','released'],true))return $b;
 $c=ff_config();$path='/'.rawurlencode($b['invoice']);
 $remote=agency_payu_api($c,$path);ff_check($remote,$b);
 $amount=agency_payu_paise($remote['totalAmountCollected']??null);
 if($amount!==(int)$b['amount_paise'])return $b;
 $from=(new DateTimeImmutable($b['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');
 $to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $tx=agency_payu_api($c,$path.'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]));
 $good=array_values(array_filter(is_array($tx['data']??null)?$tx['data']:[],fn($t)=>is_array($t)&&strtolower((string)($t['status']??''))==='success'));
 if(count($good)!==1||(int)($tx['pages']??0)!==1)throw new DomainException('Payment requires manual review.');
 $txn=(string)($good[0]['transactionId']??'');if(!preg_match('/^[A-Za-z0-9_-]{1,140}$/D',$txn))throw new DomainException('Transaction requires manual review.');
 $d->beginTransaction();try{
 $q=$d->prepare('SELECT * FROM ff_workshop_bookings WHERE id=? FOR UPDATE');$q->execute([$b['id']]);$fresh=$q->fetch();
 if($fresh['state']!=='paid'){
 if(!in_array($fresh['state'],['reserved','open'],true)||count(ff_seats($d,(int)$b['id']))!==(int)$b['seats'])throw new DomainException('Seat allocation requires manual review.');
 $d->prepare("UPDATE ff_workshop_bookings SET state='paid',txn_id=?,receipt=?,verified_at=UTC_TIMESTAMP() WHERE id=?")->execute([$txn,'FF-R-'.strtoupper(bin2hex(random_bytes(10))),$b['id']]);
 }
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 return ff_get($d,$b['reference']);
}
