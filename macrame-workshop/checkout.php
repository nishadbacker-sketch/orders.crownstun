<?php
declare(strict_types=1);
define('MC_WORKSHOP',true);require __DIR__.'/core.php';mc_session();
header('Content-Type: application/json; charset=utf-8');
function out(array $v,int $code=200):never{http_response_code($code);echo json_encode($v,JSON_UNESCAPED_UNICODE);exit;}
try{
 $d=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
 $enabled=false;$unit=MC_PRICE;$privateTest=false;try{$access=mc_checkout_access();$enabled=true;$privateTest=($access['macrame_public']??false)!==true;if($privateTest)$unit=MC_TEST_PAISE;}catch(Throwable $e){}
 $enabled=$enabled&&(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'))<new DateTimeImmutable('2026-12-24 14:30:00',new DateTimeZone('Asia/Kolkata')));$prior=null;if(isset($_SESSION['mc_reference'])){try{$prior=mc_get($d,$_SESSION['mc_reference']);if($enabled&&$prior['state']==='reserved'&&rate('mc-cleanup',8)&&mc_clear_missing_request($d,$prior))$prior=mc_get($d,$prior['reference']);if($prior['state']==='released'||($prior['state']==='paid'&&!empty($prior['txn_id'])&&!empty($prior['receipt'])&&!empty($prior['verified_at'])&&count(mc_seats($d,(int)$prior['id']))===(int)$prior['seats'])){
 // A completed checkout must not block a new registration. Only clear browser session pointers; retain the verified booking, receipt and seats in the database.
 unset($_SESSION['mc_reference'],$_SESSION['mc_request_key']);$prior=null;
 }}catch(Throwable $e){/* Retain unresolved payment requests. */}}
 out(['available'=>mc_available($d),'unit_price_paise'=>$unit,'private_test'=>$privateTest,'confirmed_seats'=>mc_paid_count($d),'enabled'=>$enabled,'csrf'=>csrf(),'request_key'=>($_SESSION['mc_request_key']??=bin2hex(random_bytes(32))),'existing_status_url'=>isset($_SESSION['mc_reference'])?mc_return($_SESSION['mc_reference']):null,'existing_payment_state'=>$prior['state']??null,'existing_amount_paise'=>isset($prior['amount_paise'])?(int)$prior['amount_paise']:null]);
 }
 if($_SERVER['REQUEST_METHOD']!=='POST')out(['error'=>'Method not allowed.'],405);
 $raw=file_get_contents('php://input',false,null,0,8193);if(strlen($raw)>8192)out(['error'=>'Request too large.'],413);
 $p=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($p)||!is_string($p['csrf']??null)||!verify_csrf($p['csrf']))out(['error'=>'Refresh this page and try again.'],403);
 $pilot=mc_checkout_access();$unit=($pilot['macrame_public']??false)===true?MC_PRICE:MC_TEST_PAISE;if(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'))>=new DateTimeImmutable('2026-12-24 14:30:00',new DateTimeZone('Asia/Kolkata')))throw new DomainException('Workshop booking is closed.');
 if(!rate('mc-workshop',8))out(['error'=>'Too many requests. Contact support.'],429);
 $name=trim(is_string($p['name']??null)?$p['name']:'');$phone=preg_replace('/\D/','',is_string($p['phone']??null)?$p['phone']:'');if(strlen($phone)===12&&str_starts_with($phone,'91'))$phone=substr($phone,2);
 $email=trim(is_string($p['email']??null)?$p['email']:'');$locality=trim(is_string($p['locality']??null)?$p['locality']:'');$n=$p['seats']??null;$key=$p['request_key']??'';
 if($name===''||mb_strlen($name)>120||!preg_match('/^[0-9]{10}$/D',$phone)||strlen($email)>254||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))||$locality===''||mb_strlen($locality)>120||!is_int($n)||$n<1||$n>20||!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)||!hash_equals($_SESSION['mc_request_key']??'', $key)||($p['consent']??false)!==true)throw new DomainException('Check your participant details and consent.');
 if(isset($p['displayed_total_paise'])&&(!is_int($p['displayed_total_paise'])||$p['displayed_total_paise']!==crown_price_total($unit,$n)))throw new DomainException('Workshop price has changed. Refresh before booking.');
 $key=hash_hmac('sha256',session_id().'|'.$key,config()['rate_secret']);
 $d->beginTransaction();try{
 if((int)$d->query('SELECT public_enabled FROM mc_workshop_settings WHERE id=1 FOR UPDATE')->fetchColumn()!==1)throw new DomainException('Macramé checkout is paused.');
 // Lock capacity inventory; no seat numbers assigned until payment verification.
 $all=$d->query('SELECT seat_no,booking_id FROM mc_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
 if(count($all)!==20)throw new DomainException('Seat inventory unavailable.');
 $q=$d->prepare('SELECT * FROM mc_workshop_bookings WHERE request_key=? FOR UPDATE');$q->execute([$key]);$b=$q->fetch();$new=false;
 if(!$b){
 if(($pilot['macrame_public']??false)!==true){if($n!==1)throw new DomainException('Pilot checkout is limited to one seat.');if((int)$d->query("SELECT COUNT(*) FROM mc_workshop_bookings WHERE state<>'released'")->fetchColumn()>0)throw new DomainException('A previous test payment request is still unresolved. No new checkout can be issued until it is verified or safely closed.');}
 if(mc_available($d)<$n)throw new DomainException('Not enough available seats.');
 $ref='MC-'.strtoupper(bin2hex(random_bytes(12)));$inv='MW'.strtoupper(bin2hex(random_bytes(11)));
 $d->prepare('INSERT INTO mc_workshop_bookings(reference,request_key,name,phone,email,locality,seats,amount_paise,invoice) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$ref,$key,$name,$phone,$email,$locality,$n,crown_price_total($unit,$n),$inv]);
 // No numbered seat assignment at checkout.
 $b=mc_get($d,$ref);$new=true;
 }elseif($b['state']==='released'){throw new DomainException('This test was reset. Refresh the workshop page before starting again.');}elseif($b['name']!==$name||$b['phone']!==$phone||$b['email']!==$email||$b['locality']!==$locality||(int)$b['seats']!==$n){throw new DomainException('Existing payment request details differ. Contact support.');}
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 $_SESSION['mc_reference']=$b['reference'];
 try{
 $lock='mc_retry_'.$b['id'];$q=$d->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)throw new DomainException('Checkout already processing.');
 try{$b=mc_get($d,$b['reference']);if(in_array($b['state'],['reserved','open'],true))$b=mc_create_link($d,$b,$new&&$b['state']==='reserved');}
 finally{$q=$d->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
 }catch(Throwable $e){error_log('Workshop payment link requires review '.$b['reference']);}
 out(['reference'=>$b['reference'],'status_url'=>mc_return($b['reference']),'payment_url'=>$b['state']==='open'&&agency_payu_url($b['payment_url'])?$b['payment_url']:null]);
}catch(Throwable $e){out(['error'=>$e instanceof DomainException?$e->getMessage():'Workshop booking temporarily unavailable. Contact Crownstun.'],503);}
