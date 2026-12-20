<?php
declare(strict_types=1);
if(!defined('MC_WORKSHOP')){http_response_code(403);exit;}
require_once dirname(__DIR__).'/bootstrap.php';
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require_once dirname(__DIR__).'/payu-auth.php';
require_once dirname(__DIR__).'/payu-links.php';
const MC_PRICE=80000;
const MC_TEST_PAISE=1000;
function mc_session():void{if(session_status()===PHP_SESSION_ACTIVE)return;ini_set('session.use_strict_mode','1');session_name('CROWNSTUN_MC_WORKSHOP');session_set_cookie_params(['lifetime'=>0,'path'=>'/macrame-workshop/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);session_start();}
function mc_config():array{
 $c=crown_payu_config();
 if(($c['workshop_enabled']??false)!==true||($c['mode']??'')!=='live')throw new DomainException('Workshop checkout is not enabled. Contact Crownstun.');
 return $c;
}
function mc_public_enabled(PDO $d):bool{
 return (int)$d->query('SELECT public_enabled FROM mc_workshop_settings WHERE id=1')->fetchColumn()===1;
}
function mc_assert_inventory(PDO $d):void{
 $rows=$d->query('SELECT seat_no FROM mc_workshop_seats ORDER BY seat_no')->fetchAll(PDO::FETCH_COLUMN);
 if(array_map('intval',$rows)!==range(1,20))throw new DomainException('Macramé seat inventory is not initialized.');
}
function mc_initialize(PDO $d):void{
 $sql=file_get_contents(__DIR__.'/schema.sql');
 if($sql===false)throw new DomainException('Workshop schema is missing.');
 foreach(explode(';',$sql) as $statement){if(trim($statement)!=='')$d->exec($statement);}
 mc_assert_inventory($d);mc_public_enabled($d);
}
function mc_checkout_access():array{
 $c=mc_config();
 if(!mc_public_enabled(db()))throw new DomainException('Macramé checkout is not open yet. Contact the organizer.');
 $c['macrame_public']=true;return $c;
}
function mc_available(PDO $d):int{
 $q=$d->query("SELECT COALESCE(SUM(seats),0) FROM mc_workshop_bookings WHERE state IN ('reserved','open','paid')");return max(0,20-(int)$q->fetchColumn());
}
function mc_paid_count(PDO $d):int{return (int)$d->query("SELECT COALESCE(SUM(seats),0) FROM mc_workshop_bookings WHERE state='paid'")->fetchColumn();}
function mc_return(string $ref):string{
 return 'https://candle.crownstun.com/macrame-workshop/status.php?ref='.rawurlencode($ref);
}
function mc_get(PDO $d,string $ref):array{
 if(!preg_match('/^MC-[A-F0-9]{24}$/D',$ref))throw new DomainException('Invalid booking reference.');
 $q=$d->prepare('SELECT * FROM mc_workshop_bookings WHERE reference=?');$q->execute([$ref]);$b=$q->fetch();if(!$b)throw new DomainException('Booking not found.');return $b;
}
function mc_seats(PDO $d,int $id):array{
 $q=$d->prepare("SELECT s.seat_no FROM mc_workshop_seats s JOIN mc_workshop_bookings b ON b.id=s.booking_id WHERE s.booking_id=? AND b.state='paid' AND b.txn_id IS NOT NULL AND b.receipt IS NOT NULL AND b.verified_at IS NOT NULL ORDER BY s.seat_no");$q->execute([$id]);return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
}
function mc_check(array $remote,array $b):void{
 if(($remote['invoiceNumber']??null)!==$b['invoice']||agency_payu_paise($remote['totalAmount']??null)!==(int)$b['amount_paise']||($remote['isPartialPaymentAllowed']??null)!==false)throw new DomainException('Payment identity or amount mismatch. Contact support.');
}
class MCInvoiceNotFound extends DomainException {}
function mc_payu_api(array $c,string $path,?array $payload=null,string $method=''):array{
 if($method!==''&&($method!=='PUT'||$payload!==['active'=>false]||preg_match('~^/MW[A-F0-9]{22}$~D',$path)!==1))throw new DomainException('Unsupported payment link update.');
 static $token=null;if($token===null||$token['expires_at']<=time()+60)$token=crown_payu_token($c);
 if(!preg_match('/^[0-9]+$/D',$c['merchant_id']))throw new DomainException('PayU merchant identifier invalid.');
 $ch=curl_init('https://oneapi.payu.in/payment-links'.$path);
 if(!$ch)throw new DomainException('PayU connection initialization failed.');
 $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token['access_token'],'merchantId: '.$c['merchant_id'],'Content-Type: application/json','Accept: application/json']];
 if($payload!==null){if($method==='PUT')$opt[CURLOPT_CUSTOMREQUEST]='PUT';else $opt[CURLOPT_POST]=true;$opt[CURLOPT_POSTFIELDS]=json_encode($payload,JSON_THROW_ON_ERROR);}
 curl_setopt_array($ch,$opt);
 try{$raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$errno=curl_errno($ch);}finally{curl_close($ch);}
 $operation=$method==='PUT'?'deactivation':($payload===null?'lookup':'creation');
 if($raw===false)throw new DomainException('PayU '.$operation.' connection failed (cURL '.$errno.'). Keep the existing invoice.');
 $data=json_decode($raw,true);
 if($http<200||$http>=300||!is_array($data)||(string)($data['status']??'')!=='0'||!is_array($data['result']??null)){
 $message=strtolower(trim((string)($data['message']??'')));
 // Only an authenticated, single-invoice GET can establish a missing link.
 $singleInvoice=$payload===null&&preg_match('~^/MW[A-F0-9]{22}$~D',$path)===1;
 $legacyMissing=$http===200&&(string)($data['status']??'')==='-1'&&$message==='paymentlink not found'&&array_key_exists('result',$data)&&$data['result']===null;
 // Production returned HTTP 400 / errorCode 104 with a not-found message.
 // Do not classify other HTTP errors or transaction lookups as missing invoices.
 $liveMissing=$http===400&&(string)($data['errorCode']??'')==='104'&&str_contains($message,'not found')&&($data['result']??null)===null&&(string)($data['status']??'-1')==='-1';
 if($singleInvoice&&is_array($data)&&($legacyMissing||$liveMissing))throw new MCInvoiceNotFound('PayU confirms invoice not found. No payment link retrieved.');
 $category=match(true){
 str_contains($message,'not found')=>'invoice not found',
 str_contains($message,'already exists')=>'invoice already exists',
 str_contains($message,'invoice')=>'invoice validation',
 str_contains($message,'expiry')||str_contains($message,'date')=>'expiry/date validation',
 str_contains($message,'description')=>'description validation',
 str_contains($message,'source')=>'source validation',
 str_contains($message,'merchant')=>'merchant eligibility or identity',
 str_contains($message,'amount')=>'amount validation',
 str_contains($message,'customer')||str_contains($message,'email')||str_contains($message,'phone')=>'customer details validation',
 str_contains($message,'url')=>'redirect URL validation',
 $http===401||$http===403=>'authorization or merchant access',
 $http===301||$http===302||$http===307||$http===308=>'unexpected gateway redirect',
 $raw==='' =>'empty gateway response',
 default=>'unclassified gateway response'};
 $code=$data['errorCode']??'';$code=is_scalar($code)&&preg_match('/^[A-Za-z0-9_-]{1,40}$/D',(string)$code)?' · code '.$code:'';
 throw new DomainException('PayU '.$operation.': '.$category.' (HTTP '.$http.$code.'). Existing invoice retained.');
 }
 return $data['result'];
}
function mc_retry_missing_link(PDO $d,array $b):array{
 if($b['state']!=='reserved'||$b['payment_url']!==null||$b['txn_id']!==null)throw new DomainException('Only an unlinked reserved invoice can be retried.');
 if(!preg_match('/^[A-Za-z0-9]{1,25}$/D',$b['invoice']))throw new DomainException('Stored invoice format requires manual review; no replacement created.');
 $lock='mc_retry_'.$b['id'];$q=$d->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)throw new DomainException('Invoice is being processed. Try lookup later.');
 try{
 $b=mc_get($d,$b['reference']);
 if($b['state']!=='reserved'||$b['payment_url']!==null||$b['txn_id']!==null)throw new DomainException('Reservation changed. Use existing link lookup.');
 try{return mc_create_link($d,$b,false);}catch(MCInvoiceNotFound $e){return mc_create_link($d,$b,true);}
 }finally{$q=$d->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}
function mc_checkout_url($url):?string{
 if(!is_string($url))return null;
 // PayU's legacy lookup response may use http. Never navigate to it;
 // construct an HTTPS URL only on the existing PayU domain allowlist.
 if(str_starts_with($url,'http://'))$url='https://'.substr($url,7);
 return agency_payu_url($url)?$url:null;
}
function mc_create_link(PDO $d,array $b,bool $new):array{
 if(in_array($b['state'],['paid','released'],true))return $b;
 $c=mc_config();
 $customer=['name'=>$b['name'],'phone'=>$b['phone']];if($b['email']!=='')$customer['email']=$b['email'];
 $return=mc_return($b['reference']);
 $now=new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'));$end=new DateTimeImmutable('2026-12-24 14:30:00',new DateTimeZone('Asia/Kolkata'));if($new&&$now>=$end)throw new DomainException('Workshop checkout has closed.');$expiry=min($now->modify('+20 minutes'),$end)->format('Y-m-d H:i:s');
 $remote=$new?mc_payu_api($c,'',['source'=>'API','invoiceNumber'=>$b['invoice'],'description'=>'B Tangle Macrame workshop '.$b['reference'],...crown_payu_fixed_fields((int)$b['amount_paise']),'expiryDate'=>$expiry,'viaEmail'=>false,'viaSms'=>false,'viaWhatsapp'=>false,'successURL'=>$return,'failureURL'=>$return,'customer'=>$customer]):mc_payu_api($c,'/'.rawurlencode($b['invoice']));
 mc_check($remote,$b);
 if(agency_payu_paise($remote['totalAmountCollected']??null)===(int)$b['amount_paise'])return mc_verify($d,$b);
 if(($remote['active']??null)===false)throw new DomainException('Payment link inactive. Contact support.');
 $url=mc_checkout_url($remote['paymentLink']??null);if($url===null)throw new DomainException('PayU returned a checkout URL that did not pass HTTPS/domain validation. Existing invoice retained.');
 $d->prepare("UPDATE mc_workshop_bookings SET payment_url=?,state='open' WHERE id=? AND state IN ('reserved','open')")->execute([$url,$b['id']]);
 return mc_get($d,$b['reference']);
}
function mc_verify(PDO $d,array $b):array{
 if(in_array($b['state'],['paid','released'],true))return $b;
 $c=mc_config();$path='/'.rawurlencode($b['invoice']);
 $remote=mc_payu_api($c,$path);mc_check($remote,$b);
 $amount=agency_payu_paise($remote['totalAmountCollected']??null);
 if($amount!==(int)$b['amount_paise'])return $b;
 $from=(new DateTimeImmutable($b['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');
 $to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $tx=mc_payu_api($c,$path.'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]));
 $good=array_values(array_filter(is_array($tx['data']??null)?$tx['data']:[],fn($t)=>is_array($t)&&strtolower((string)($t['status']??''))==='success'));
 if(count($good)!==1||(int)($tx['pages']??0)!==1)throw new DomainException('Payment requires manual review.');
 $txn=(string)($good[0]['transactionId']??'');if(!preg_match('/^[A-Za-z0-9_-]{1,140}$/D',$txn))throw new DomainException('Transaction requires manual review.');
 $d->beginTransaction();try{
 $all=$d->query('SELECT seat_no,booking_id FROM mc_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();if(count($all)!==20)throw new DomainException('Seat inventory unavailable.');
 $q=$d->prepare('SELECT * FROM mc_workshop_bookings WHERE id=? FOR UPDATE');$q->execute([$b['id']]);$fresh=$q->fetch();
 if($fresh['state']!=='paid'){
 if(!in_array($fresh['state'],['reserved','open'],true))throw new DomainException('Payment requires manual review: reservation no longer active.');
 if($fresh['invoice']!==$b['invoice']||(int)$fresh['amount_paise']!==$amount||(int)$fresh['seats']!==(int)$b['seats']||$fresh['txn_id']!==null||$fresh['receipt']!==null||$fresh['verified_at']!==null)throw new DomainException('Payment request changed or has inconsistent verification history. Manual review required.');
 $n=(int)$fresh['seats'];$owned=array_values(array_filter($all,fn($s)=>(int)($s['booking_id']??0)===(int)$fresh['id']));$free=array_values(array_filter($all,fn($s)=>$s['booking_id']===null));
 if(count($owned)>$n||count($owned)+count($free)<$n)throw new DomainException('Payment received; seat capacity conflict. Manual resolution required.');
 $q=$d->prepare('UPDATE mc_workshop_seats SET booking_id=? WHERE seat_no=? AND booking_id IS NULL');foreach(array_slice($free,0,$n-count($owned)) as $s){$q->execute([$fresh['id'],$s['seat_no']]);if($q->rowCount()!==1)throw new DomainException('Seat allocation conflict.');}
 $d->prepare("UPDATE mc_workshop_bookings SET state='paid',txn_id=?,receipt=?,verified_at=UTC_TIMESTAMP() WHERE id=?")->execute([$txn,'MC-R-'.strtoupper(bin2hex(random_bytes(10))),$b['id']]);
 }
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 return mc_get($d,$b['reference']);
}

// PayU's transaction API uses rows/pages/data. An explicit zero-row
// result may contain null rather than an empty array. Never infer zero
// from missing counts, unknown statuses or a transport error.
function mc_tx_empty(array $tx):bool{
 $zero=array_key_exists('rows',$tx)&&in_array($tx['rows'],[0,'0'],true);
 $pages=in_array($tx['pages']??null,[0,1,'0','1'],true);
 if(!$zero||!$pages)return false;
 return array_key_exists('data',$tx)&&($tx['data']===[]||$tx['data']===null);
}
// Only a complete single-page history of explicitly failed attempts, or
// an explicit empty history, is eligible for unpaid closure. Zero collected
// amount and confirmed link inactivity are checked separately by callers.
function mc_tx_no_success_or_pending(array $tx):bool{
 if(mc_tx_empty($tx))return true;
 $rows=$tx['rows']??null;
 if(!(is_int($rows)||(is_string($rows)&&preg_match('/^[1-9][0-9]{0,2}$/D',$rows))))return false;
 if((int)$rows<1||(int)$rows>100||!in_array($tx['pages']??null,[1,'1'],true)||!in_array($tx['pageOffset']??0,[0,'0'],true)||!is_array($tx['data']??null)||count($tx['data'])!==(int)$rows)return false;
 foreach($tx['data'] as $t){
 if(!is_array($t)||!is_string($t['status']??null)||strtolower(trim($t['status']))!=='failed')return false;
 }
 return true;
}
function mc_tx_summary(array $tx):string{
 $number=static fn($v)=>is_int($v)&&$v>=0?(string)$v:(is_string($v)&&preg_match('/^[0-9]{1,9}$/D',$v)?$v:'not supplied/invalid');
 $data=$tx['data']??null;
 $shape=!array_key_exists('data',$tx)?'missing':($data===null?'null':(is_array($data)?'array ('.count($data).' entries)':'unexpected type'));
 $states=[];if(is_array($data))foreach(array_slice($data,0,100) as $t){$s=is_array($t)&&is_string($t['status']??null)?strtolower(trim($t['status'])):'';$s=in_array($s,['success','failed','failure','pending','initiated','in progress','cancelled','canceled','refunded','dropped','bounced','captured','authorized'],true)?$s:'unknown';$states[$s]=($states[$s]??0)+1;}
 $stateText=[];foreach($states as $s=>$n)$stateText[]=$s.': '.$n;
 return 'Rows: '.$number($tx['rows']??null).' · Pages: '.$number($tx['pages']??null).' · Data: '.$shape.($stateText?' · Status counts: '.implode(', ',$stateText):'');
}
function mc_inspect_payment(PDO $d,array $b):string{
 $c=mc_config();$path='/'.rawurlencode($b['invoice']);$remote=mc_payu_api($c,$path);mc_check($remote,$b);
 $from=(new DateTimeImmutable($b['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');$to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $tx=mc_payu_api($c,$path.'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]));
 $collected=agency_payu_paise($remote['totalAmountCollected']??null);
 return 'Invoice '.$b['invoice'].' · Requested ₹'.number_format($b['amount_paise']/100,2).' · Collected '.($collected===null?'unknown':'₹'.number_format($collected/100,2)).' · Link '.(($remote['active']??null)===true?'active':(($remote['active']??null)===false?'inactive':'unknown')).' · '.mc_tx_summary($tx);
}

function mc_release_expired(PDO $d,array $b):bool{
 if(!in_array($b['state'],['reserved','open'],true))return false;
 $lock='mc_retry_'.$b['id'];$q=$d->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)return false;
 try{
 $b=mc_get($d,$b['reference']);if(!in_array($b['state'],['reserved','open'],true))return false;
 $c=mc_config();$path='/'.rawurlencode($b['invoice']);
 $remote=mc_payu_api($c,$path);mc_check($remote,$b);
 if(($remote['active']??null)!==false||!in_array(strtolower((string)($remote['status']??'')),['expired','deactivated','cancelled','canceled'],true)||agency_payu_paise($remote['totalAmountCollected']??null)!==0)return false;
 $from=(new DateTimeImmutable($b['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');$to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $tx=mc_payu_api($c,$path.'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]));
 if(!mc_tx_no_success_or_pending($tx))return false;
 $d->beginTransaction();try{
 $d->query('SELECT seat_no FROM mc_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
 $q=$d->prepare('SELECT state FROM mc_workshop_bookings WHERE id=? FOR UPDATE');$q->execute([$b['id']]);if(!in_array($q->fetchColumn(),['reserved','open'],true)){$d->rollBack();return false;}
 $d->prepare("UPDATE mc_workshop_bookings SET state='released',payment_url=NULL WHERE id=?")->execute([$b['id']]);$d->prepare('UPDATE mc_workshop_seats SET booking_id=NULL WHERE booking_id=?')->execute([$b['id']]);$d->commit();return true;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 }finally{$q=$d->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}

/** Reset only the abandoned private pilot, with no loss of financial records. */
function mc_reset_private_test(PDO $d):void{
 $c=mc_config();if(($c['macrame_public']??false)===true)throw new DomainException('Disable public workshop checkout before resetting.');
 $rows=$d->query("SELECT * FROM mc_workshop_bookings WHERE state IN ('reserved','open','paid') ORDER BY id")->fetchAll();
 if(count($rows)===0)return;
 if(count($rows)!==1||(int)$rows[0]['seats']!==1||$rows[0]['state']==='paid')throw new DomainException('Reset refused: paid or multiple active bookings require individual reconciliation.');
 $b=$rows[0];$lock='mc_retry_'.$b['id'];$q=$d->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)throw new DomainException('Checkout in progress. Reset refused.');
 try{
 $b=mc_get($d,$b['reference']);
 if(!in_array($b['state'],['reserved','open'],true)||$b['txn_id']!==null||$b['receipt']!==null||$b['verified_at']!==null)throw new DomainException('Reset refused: payment history requires review.');
 $missing=false;
 try{$remote=mc_payu_api($c,'/'.rawurlencode($b['invoice']));}
 catch(MCInvoiceNotFound $e){$missing=true;}
 if($missing){
 if($b['state']!=='reserved'||$b['payment_url']!==null)throw new DomainException('Previously issued checkout requires manual reconciliation.');
 }else{
 // Explicit private reset may deactivate this one known test invoice only.
 mc_check($remote,$b);
 $path='/'.rawurlencode($b['invoice']);
 $from=(new DateTimeImmutable($b['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');
 $to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $txPath=$path.'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]);
 $assertUnpaid=function(array $link)use($c,$b,$txPath):void{
 mc_check($link,$b);
 if(agency_payu_paise($link['totalAmountCollected']??null)!==0)throw new DomainException('Payment received or amount uncertain. Reset refused.');
 $tx=mc_payu_api($c,$txPath);
 if(!mc_tx_no_success_or_pending($tx))throw new DomainException('Reset refused: transaction history requires review. '.mc_tx_summary($tx));
 };
 $assertUnpaid($remote);
 if(($remote['active']??null)===true)mc_payu_api($c,$path,['active'=>false],'PUT');
 elseif(($remote['active']??null)!==false)throw new DomainException('Link activity uncertain. Reset refused.');
 $remote=mc_payu_api($c,$path);
 if(($remote['active']??null)!==false)throw new DomainException('PayU has not confirmed deactivation. Reset refused.');
 $assertUnpaid($remote);
 }
 $d->beginTransaction();try{
 $d->query('SELECT seat_no FROM mc_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
 $q=$d->prepare("UPDATE mc_workshop_bookings SET state='released',payment_url=NULL WHERE id=? AND state IN ('reserved','open') AND txn_id IS NULL AND receipt IS NULL AND verified_at IS NULL");$q->execute([$b['id']]);if($q->rowCount()!==1)throw new DomainException('Payment request changed during reset; no reset performed.');
 $d->prepare('UPDATE mc_workshop_seats SET booking_id=NULL WHERE booking_id=?')->execute([$b['id']]);
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 }finally{$q=$d->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}

/** Release an abandoned payment request only after authenticated invoice absence.
 * The short age threshold allows for a delayed response from a recent creation.
 * The same advisory lock is used by checkout creation and administrator retry.
 */
function mc_clear_missing_request(PDO $d,array $b):bool{
 if($b['state']!=='reserved'||$b['payment_url']!==null||$b['txn_id']!==null||$b['receipt']!==null||$b['verified_at']!==null)return false;
 if((new DateTimeImmutable($b['created_at'],new DateTimeZone('UTC')))->getTimestamp()>time()-120)return false;
 $lock='mc_retry_'.$b['id'];$q=$d->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)return false;
 try{
 $b=mc_get($d,$b['reference']);
 if($b['state']!=='reserved'||$b['payment_url']!==null||$b['txn_id']!==null||$b['receipt']!==null||$b['verified_at']!==null)return false;
 try{mc_payu_api(mc_config(),'/'.rawurlencode($b['invoice']));return false;}catch(MCInvoiceNotFound $e){}
 $d->beginTransaction();try{
 $d->query('SELECT seat_no FROM mc_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
 $q=$d->prepare("UPDATE mc_workshop_bookings SET state='released',payment_url=NULL WHERE id=? AND state='reserved' AND payment_url IS NULL AND txn_id IS NULL AND receipt IS NULL AND verified_at IS NULL");$q->execute([$b['id']]);
 if($q->rowCount()!==1){$d->rollBack();return false;}
 $d->prepare('UPDATE mc_workshop_seats SET booking_id=NULL WHERE booking_id=?')->execute([$b['id']]);$d->commit();return true;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 }finally{$q=$d->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}

/** Released paid pilot: preserve transaction and receipt, but no admission entitlement. */
function mc_archived_paid_test(array $b):bool{
 return $b['state']==='released'&&(int)$b['amount_paise']===MC_TEST_PAISE&&(int)$b['seats']===1&&!empty($b['txn_id'])&&!empty($b['receipt'])&&!empty($b['verified_at']);
}
function mc_archive_paid_test(PDO $d,string $ref):void{
 $b=mc_get($d,$ref);
 $d->beginTransaction();try{
  $all=$d->query('SELECT seat_no,booking_id FROM mc_workshop_seats WHERE seat_no BETWEEN 1 AND 20 ORDER BY seat_no FOR UPDATE')->fetchAll();
  if(count($all)!==20)throw new DomainException('Seat inventory unavailable.');
  $q=$d->prepare('SELECT * FROM mc_workshop_bookings WHERE id=? FOR UPDATE');$q->execute([$b['id']]);$fresh=$q->fetch();
  if(!$fresh)throw new DomainException('Payment request unavailable.');
  if(mc_archived_paid_test($fresh)){$d->commit();return;}
  if($fresh['state']!=='paid'||(int)$fresh['amount_paise']!==MC_TEST_PAISE||(int)$fresh['seats']!==1||empty($fresh['txn_id'])||empty($fresh['receipt'])||empty($fresh['verified_at']))throw new DomainException('Only a verified one-seat private test payment can be archived.');
  $owned=array_values(array_filter($all,fn($s)=>(int)($s['booking_id']??0)===(int)$fresh['id']));
  if(count($owned)!==1)throw new DomainException('Test seat allocation requires manual review.');
  $q=$d->prepare('UPDATE mc_workshop_seats SET booking_id=NULL WHERE seat_no=? AND booking_id=?');$q->execute([$owned[0]['seat_no'],$fresh['id']]);
  if($q->rowCount()!==1)throw new DomainException('Test seat release conflict.');
  $q=$d->prepare("UPDATE mc_workshop_bookings SET state='released',payment_url=NULL WHERE id=? AND state='paid'");$q->execute([$fresh['id']]);
  if($q->rowCount()!==1)throw new DomainException('Test booking changed.');
  $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
