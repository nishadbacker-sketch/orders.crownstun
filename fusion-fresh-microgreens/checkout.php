<?php
declare(strict_types=1);
define('FF_WORKSHOP',true);require __DIR__.'/core.php';ff_session();
header('Content-Type: application/json; charset=utf-8');
function out(array $v,int $code=200):never{http_response_code($code);echo json_encode($v,JSON_UNESCAPED_UNICODE);exit;}
try{
 $d=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
 $enabled=false;$unit=FF_PRICE;$privateTest=false;try{$access=ff_checkout_access();$enabled=true;$privateTest=($access['workshop_public']??false)!==true;if($privateTest)$unit=CROWN_FUSION_WORKSHOP_TEST_PAISE;}catch(Throwable $e){}
 $prior=null;if(isset($_SESSION['ff_reference'])){try{$prior=ff_get($d,$_SESSION['ff_reference']);if($enabled&&$prior['state']==='reserved'&&rate('ff-cleanup',8)&&ff_clear_missing_request($d,$prior))$prior=ff_get($d,$prior['reference']);if($prior['state']==='released'||($prior['state']==='paid'&&!empty($prior['txn_id'])&&!empty($prior['receipt'])&&!empty($prior['verified_at'])&&count(ff_seats($d,(int)$prior['id']))===(int)$prior['seats'])){
 // A completed checkout must not block a new registration. Only clear browser session pointers; retain the verified booking, receipt and seats in the database.
 unset($_SESSION['ff_reference'],$_SESSION['ff_request_key']);$prior=null;
 }}catch(Throwable $e){/* Retain unresolved payment requests. */}}
 out(['available'=>ff_available($d),'unit_price_paise'=>$unit,'private_test'=>$privateTest,'confirmed_seats'=>ff_paid_count($d),'enabled'=>$enabled,'csrf'=>csrf(),'request_key'=>($_SESSION['ff_request_key']??=bin2hex(random_bytes(32))),'existing_status_url'=>isset($_SESSION['ff_reference'])?ff_return($_SESSION['ff_reference']):null,'existing_payment_state'=>$prior['state']??null,'existing_amount_paise'=>isset($prior['amount_paise'])?(int)$prior['amount_paise']:null]);
 }
 if($_SERVER['REQUEST_METHOD']!=='POST')out(['error'=>'Method not allowed.'],405);
 $raw=file_get_contents('php://input',false,null,0,8193);if(strlen($raw)>8192)out(['error'=>'Request too large.'],413);
 $p=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($p)||!is_string($p['csrf']??null)||!verify_csrf($p['csrf']))out(['error'=>'Refresh this page and try again.'],403);
 $pilot=ff_checkout_access();$unit=($pilot['workshop_public']??false)===true?FF_PRICE:CROWN_FUSION_WORKSHOP_TEST_PAISE;if(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'))>=new DateTimeImmutable('2026-12-20 10:00:00',new DateTimeZone('Asia/Kolkata')))throw new DomainException('Workshop booking is closed.');
 if(!rate('ff-workshop',8))out(['error'=>'Too many requests. Contact support.'],429);
 $name=trim(is_string($p['name']??null)?$p['name']:'');$phone=preg_replace('/\D/','',is_string($p['phone']??null)?$p['phone']:'');if(strlen($phone)===12&&str_starts_with($phone,'91'))$phone=substr($phone,2);
 $email=trim(is_string($p['email']??null)?$p['email']:'');$locality=trim(is_string($p['locality']??null)?$p['locality']:'');$n=$p['seats']??null;$key=$p['request_key']??'';
 if($name===''||mb_strlen($name)>120||!preg_match('/^[0-9]{10}$/D',$phone)||strlen($email)>254||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))||$locality===''||mb_strlen($locality)>120||!is_int($n)||$n<1||$n>20||!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)||!hash_equals($_SESSION['ff_request_key']??'', $key)||($p['consent']??false)!==true)throw new DomainException('Check your participant details and consent.');
 if(isset($p['displayed_total_paise'])&&(!is_int($p['displayed_total_paise'])||$p['displayed_total_paise']!==crown_price_total($unit,$n)))throw new DomainException('Workshop price has changed. Refresh before booking.');
 $key=hash_hmac('sha256',session_id().'|'.$key,config()['rate_secret']);
 $d->beginTransaction();try{
 // Lock capacity inventory; no seat numbers assigned until payment verification.
 $all=$d->query('SELECT seat_no,booking_id FROM ff_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
 if(count($all)!==20)throw new DomainException('Seat inventory unavailable.');
 $q=$d->prepare('SELECT * FROM ff_workshop_bookings WHERE request_key=? FOR UPDATE');$q->execute([$key]);$b=$q->fetch();$new=false;
 if(!$b){
 if(($pilot['workshop_public']??false)!==true){if($n!==1)throw new DomainException('Pilot checkout is limited to one seat.');if((int)$d->query("SELECT COUNT(*) FROM ff_workshop_bookings WHERE state<>'released'")->fetchColumn()>0)throw new DomainException('A previous test payment request is still unresolved. No new checkout can be issued until it is verified or safely closed.');}
 if(ff_available($d)<$n)throw new DomainException('Not enough available seats.');
 $ref='FF-'.strtoupper(bin2hex(random_bytes(12)));$inv='FW'.strtoupper(bin2hex(random_bytes(11)));
 $d->prepare('INSERT INTO ff_workshop_bookings(reference,request_key,name,phone,email,locality,seats,amount_paise,invoice) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$ref,$key,$name,$phone,$email,$locality,$n,crown_price_total($unit,$n),$inv]);
 // No numbered seat assignment at checkout.
 $b=ff_get($d,$ref);$new=true;
 }elseif($b['state']==='released'){throw new DomainException('This test was reset. Refresh the workshop page before starting again.');}elseif($b['name']!==$name||$b['phone']!==$phone||$b['email']!==$email||$b['locality']!==$locality||(int)$b['seats']!==$n){throw new DomainException('Existing payment request details differ. Contact support.');}
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 $_SESSION['ff_reference']=$b['reference'];
 try{
 $lock='ff_retry_'.$b['id'];$q=$d->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)throw new DomainException('Checkout already processing.');
 try{$b=ff_get($d,$b['reference']);if(in_array($b['state'],['reserved','open'],true))$b=ff_create_link($d,$b,$new&&$b['state']==='reserved');}
 finally{$q=$d->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
 }catch(Throwable $e){error_log('Workshop payment link requires review '.$b['reference']);}
 out(['reference'=>$b['reference'],'status_url'=>ff_return($b['reference']),'payment_url'=>$b['state']==='open'&&agency_payu_url($b['payment_url'])?$b['payment_url']:null]);
}catch(Throwable $e){out(['error'=>$e instanceof DomainException?$e->getMessage():'Workshop booking temporarily unavailable. Contact Crownstun.'],503);}
