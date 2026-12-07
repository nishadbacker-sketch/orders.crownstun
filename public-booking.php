<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
require_once __DIR__.'/package-catalog.php';
require_once __DIR__.'/offer-campaign.php';
function agency_public_enabled():bool{
 try{$c=crown_payu_config();if(($c['enabled']??false)!==true||($c['public_booking']??false)!==true||($c['terms_approved']??false)!==true||($c['terms_version']??'')!=='2026-12-05-v3'||($c['auto_verify']??false)!==true||$c['mode']!=='live')return false;
 db()->query('SELECT id FROM agency_bookings LIMIT 0');db()->query('SELECT id FROM agency_payu_links LIMIT 0');db()->query('SELECT id FROM agency_mail_outbox LIMIT 0');db()->query('SELECT booking_id FROM agency_public_consents LIMIT 0');$mail=crown_mail_config();return ($mail['enabled']??false)===true&&is_readable(dirname(__DIR__).'/Crownstun_Strategy_Group_Letterhead_Final_A4.pdf')&&is_readable(dirname(__DIR__).'/crownstun-pdf/vendor/autoload.php');}catch(Throwable $e){return false;}
}
function agency_public_booking(PDO $d,string $requestId,array $fields,array $selection):array{
 if(!agency_public_enabled())throw new DomainException('Online booking is not available. Please submit an enquiry.');
 if($selection['custom'])throw new DomainException('Custom quotation required.');$p=crown_packages()[$selection['key']]??null;if(!$p||$p['price']!==$selection['price'])throw new DomainException('Invalid package.');$total=crown_price_total($p['price']*100);$advance=crown_price_half_advance($total);
 crown_offer_lock($d);
 try{
 $d->beginTransaction();
 $q=$d->prepare('SELECT * FROM website_orders WHERE request_id=? FOR UPDATE');$q->execute([$requestId]);$e=$q->fetch();if(!$e||$e['status']==='Cancelled')throw new DomainException('Application unavailable.');
 foreach($fields as $k=>$value)if((string)$e[$k]!==$value)throw new DomainException('Application details changed; start a new application.');
 $q=$d->prepare('SELECT id,reference,total_paise,advance_paise,stage FROM agency_bookings WHERE enquiry_ref=?');$q->execute([$e['reference']]);$b=$q->fetch();
 if(!$b){
 $offer=crown_offer_state($d);if(!$offer['open'])throw new DomainException('The year-end offer is closed. Please enquire for regular pricing.');
 $q=$d->prepare('INSERT INTO agency_customers(name,business,phone,email,location) VALUES (?,?,?,?,?)');$q->execute([$e['owner_name'],$e['business_name'],$e['phone'],$e['email'],$e['business_location']]);$cid=(int)$d->lastInsertId();
 $ref='CS-B-'.strtoupper(bin2hex(random_bytes(8)));
 $d->prepare('INSERT INTO agency_bookings(reference,customer_id,enquiry_ref,service,domain,requirements,total_paise,advance_paise) VALUES (?,?,?,?,?,?,?,?)')->execute([$ref,$cid,$e['reference'],$p['name'],$e['preferred_domain'],$e['notes'],$total,$advance]);
 $b=['id'=>(int)$d->lastInsertId(),'reference'=>$ref,'total_paise'=>$total,'advance_paise'=>$advance,'stage'=>'Awaiting advance'];
 }
 if((int)$b['total_paise']!==$total||(int)$b['advance_paise']!==$advance)throw new DomainException('This application has a different agreed price. Contact support.');
 $d->prepare("INSERT INTO agency_public_consents(booking_id,terms_version,consent_at) VALUES (?,'2026-12-05-v3',UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE booking_id=booking_id")->execute([$b['id']]);
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}finally{crown_offer_unlock($d);}
 $_SESSION['public_booking_id']=(int)$b['id'];
 // Record first; a gateway outage does not lose the application or create duplicate invoices.
 try{if($b['stage']==='Awaiting advance')agency_payu_process((int)$b['id'],'advance','create');}catch(Throwable $e){error_log('Public PayU link unavailable; review booking '.$b['id']);}
 $q=$d->prepare("SELECT link_url,state,mode FROM agency_payu_links WHERE booking_id=? AND purpose='advance'");$q->execute([$b['id']]);$l=$q->fetch();
 $q=$d->prepare('SELECT COALESCE(SUM(amount_paise),0) FROM agency_payments WHERE booking_id=?');$q->execute([$b['id']]);$paid=(int)$q->fetchColumn();
 return ['booking_reference'=>$b['reference'],'payment_url'=>$l&&$l['state']==='open'&&$l['mode']==='live'&&$paid===0&&agency_payu_url($l['link_url'])?$l['link_url']:null,'status_url'=>'booking-status.php','payment_verified'=>$paid>=(int)$b['advance_paise']];
}
