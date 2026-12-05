<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function agency_payu_api(array $c,string $path,?array $payload=null):array{
 static $tokens=[];$key=hash('sha256',$c['mode'].'|'.$c['merchant_id'].'|'.$c['client_id'].'|'.$c['client_secret']);if(!isset($tokens[$key])||$tokens[$key]['expires_at']<=time()+60)$tokens[$key]=crown_payu_token($c);$token=$tokens[$key];
 $url=($c['mode']==='live'?'https://oneapi.payu.in':'https://uatoneapi.payu.in').'/payment-links'.$path;
 if(!preg_match('/^[0-9]+$/D',$c['merchant_id']))throw new DomainException('Invalid merchant ID.');
 $ch=curl_init($url);if(!$ch)throw new DomainException('API connection unavailable.');
 $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token['access_token'],'merchantId: '.$c['merchant_id'],'Content-Type: application/json','Accept: application/json']];
 if($payload!==null){$opt[CURLOPT_POST]=true;$opt[CURLOPT_POSTFIELDS]=json_encode($payload,JSON_THROW_ON_ERROR);}
 curl_setopt_array($ch,$opt);
 try{$raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);}finally{curl_close($ch);}
 if($raw===false||$http<200||$http>=300)throw new DomainException('PayU API request not confirmed (HTTP '.$http.'). Do not create a replacement link.');
 $data=json_decode($raw,true);if(!is_array($data)||!isset($data['status'])||(string)$data['status']!=='0'||!is_array($data['result']??null))throw new DomainException('PayU did not confirm the request. Recover by invoice lookup; do not create a replacement.');
 return $data['result'];
}
function agency_payu_paise($amount):?int{
 if(!is_numeric($amount)||!is_finite((float)$amount)||(float)$amount<0||(float)$amount>99999999)return null;
 $p=(float)$amount*100;if(abs($p-round($p))>0.00001)return null;return (int)round($p);
}
function agency_payu_url($url):bool{
 if(!is_string($url)||strlen($url)>1000||!filter_var($url,FILTER_VALIDATE_URL))return false;
 $p=parse_url($url);$host=strtolower($p['host']??'');return ($p['scheme']??'')==='https'&&!isset($p['user'])&&!isset($p['pass'])&&(!isset($p['port'])||$p['port']===443)&&($host==='pmny.in'||str_ends_with($host,'.pmny.in')||$host==='payu.in'||str_ends_with($host,'.payu.in'));
}
function agency_payu_match(array $remote,array $local):void{
 if(($remote['invoiceNumber']??null)!==$local['invoice_no']||agency_payu_paise($remote['totalAmount']??null)!==(int)$local['amount_paise']||($remote['isPartialPaymentAllowed']??null)!==false)throw new DomainException('Link identity or amount mismatch. Review PayU dashboard.');
}
function agency_payu_status_url(string $invoice):string{
 if(!preg_match('/^CS[A-F0-9]{20}$/D',$invoice)||strlen(config()['rate_secret'])<32)throw new DomainException('Payment status URL unavailable.');
 $expiry=(string)(time()+30*86400);
 $sig=hash_hmac('sha256','crownstun-payment-status-v1|'.$invoice.'|'.$expiry,config()['rate_secret']);
 return 'https://orders.crownstun.com/booking-status.php?'.http_build_query(['invoice'=>$invoice,'expires'=>$expiry,'sig'=>$sig],'','&',PHP_QUERY_RFC3986);
}
function agency_payu_action(string $action):void{
 if(empty($_SESSION['admin']))throw new DomainException('Sign in required.');
 $id=agency_id('booking_id');$purpose=agency_text('purpose',7);
 $_SESSION['agency_notice']=agency_payu_process($id,$purpose,$action);
 header('Location: admin.php#bookings');exit;
}
function agency_payu_process(int $id,string $purpose,string $action):string{
 $c=crown_payu_config();if(($c['enabled']??false)!==true)throw new DomainException('PayU collection disabled in private configuration. Keep disabled until testing.');
 $d=db();if(!in_array($purpose,['advance','balance'],true))throw new DomainException('Invalid payment purpose.');
 if(!in_array($action,['create','refresh'],true))throw new DomainException('Invalid PayU action.');
 // Reserve a unique invoice before contacting the gateway. Uncertain outcomes can only be recovered by lookup.
 $d->beginTransaction();
 try{
 $q=$d->prepare('SELECT b.*,c.name,c.email,c.phone FROM agency_bookings b JOIN agency_customers c ON c.id=b.customer_id WHERE b.id=? FOR UPDATE');$q->execute([$id]);$b=$q->fetch();if(!$b)throw new DomainException('Booking unavailable.');
 $q=$d->prepare('SELECT * FROM agency_payu_links WHERE booking_id=? AND purpose=?');$q->execute([$id,$purpose]);$l=$q->fetch();
 $q=$d->prepare('SELECT COALESCE(SUM(amount_paise),0) FROM agency_payments WHERE booking_id=?');$q->execute([$id]);$paid=(int)$q->fetchColumn();
 $new=false;
 if(!$l){
 if($action!=='create'||in_array($b['stage'],['Cancelled','Completed'],true))throw new DomainException('No active payment request.');
 $amount=$purpose==='advance'?max(0,(int)$b['advance_paise']-$paid):(int)$b['total_paise']-$paid;
 if($purpose==='balance'&&($paid<(int)$b['advance_paise']||$b['stage']!=='Ready for launch'))throw new DomainException('Balance link available after advance and customer approval.');
 if($amount<=0||$amount>(int)$b['total_paise']-$paid)throw new DomainException('No outstanding amount for this payment.');
 $q=$d->prepare("SELECT COUNT(*) FROM agency_payu_links WHERE booking_id=? AND state<>'verified'");$q->execute([$id]);if((int)$q->fetchColumn()>0)throw new DomainException('An unresolved payment link already exists.');
 if($amount%100!==0)throw new DomainException('PayU documents whole-INR payment links. Use manual reconciliation for fractional-rupee agreed amounts until decimal support is verified.');
 $invoice='CS'.strtoupper(bin2hex(random_bytes(10)));$d->prepare('INSERT INTO agency_payu_links(booking_id,purpose,invoice_no,mode,amount_paise) VALUES (?,?,?,?,?)')->execute([$id,$purpose,$invoice,$c['mode'],$amount]);
 $l=['id'=>(int)$d->lastInsertId(),'invoice_no'=>$invoice,'mode'=>$c['mode'],'amount_paise'=>$amount,'state'=>'reserved','created_at'=>gmdate('Y-m-d H:i:s')];$new=true;
 }
 if($l['mode']!==$c['mode'])throw new DomainException('Payment link belongs to another environment.');
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 if($l['state']==='verified')return 'Payment already verified.';
 $path='/'.rawurlencode($l['invoice_no']);
 if($new){
 $phone=preg_replace('/\D/','',$b['phone']);if(strlen($phone)===12&&str_starts_with($phone,'91'))$phone=substr($phone,2);
 $customer=['name'=>$b['name']];if(filter_var($b['email'],FILTER_VALIDATE_EMAIL))$customer['email']=$b['email'];if(preg_match('/^[0-9]{10}$/D',$phone))$customer['phone']=$phone;
 $returnUrl=agency_payu_status_url($l['invoice_no']);
 $remote=agency_payu_api($c,'',['source'=>'API','invoiceNumber'=>$l['invoice_no'],'description'=>'Crownstun website '.$purpose.' '.$b['reference'],'subAmount'=>intdiv((int)$l['amount_paise'],100),'currency'=>'INR','maxPaymentsAllowed'=>1,'isAmountFilledByCustomer'=>false,'isPartialPaymentAllowed'=>false,'viaEmail'=>false,'viaSms'=>false,'viaWhatsapp'=>false,'successURL'=>$returnUrl,'failureURL'=>$returnUrl,'customer'=>$customer]);
 }else{$remote=agency_payu_api($c,$path);}
 agency_payu_match($remote,$l);
 $url=$remote['paymentLink']??null;if(!agency_payu_url($url))throw new DomainException('Unexpected checkout URL. Confirm in PayU dashboard.');
 $d->prepare("UPDATE agency_payu_links SET link_url=?,state=IF(state='reserved','open',state) WHERE id=?")->execute([$url,$l['id']]);
 if($c['mode']==='live'&&($action==='create'||agency_payu_paise($remote['totalAmountCollected']??0)===0)){crown_queue_link($d,(int)$l['id'],$id);}
 if($action==='refresh'){
 $collected=agency_payu_paise($remote['totalAmountCollected']??null);
 if($collected===(int)$l['amount_paise']){
 $from=(new DateTimeImmutable($l['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');$to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $tx=agency_payu_api($c,$path.'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]));
 $good=array_values(array_filter(is_array($tx['data']??null)?$tx['data']:[],fn($t)=>is_array($t)&&strtolower((string)($t['status']??''))==='success'));
 if(count($good)!==1||(int)($tx['pages']??0)!==1)throw new DomainException('Transaction evidence ambiguous. Review in PayU.');
 $t=$good[0];$txn=(string)($t['transactionId']??'');if(!preg_match('/^[A-Za-z0-9_-]{1,140}$/D',$txn))throw new DomainException('Transaction ID missing or invalid.');
 // Test records must never credit real customer balances.
 if($c['mode']!=='live')throw new DomainException('Test payment observed; no real receipt recorded.');
 // Use independently fetched totalAmountCollected, not net settledAmount.
 $d->beginTransaction();try{
 $q=$d->prepare('SELECT * FROM agency_bookings WHERE id=? FOR UPDATE');$q->execute([$id]);$current=$q->fetch();
 $q=$d->prepare('SELECT * FROM agency_payu_links WHERE id=? FOR UPDATE');$q->execute([$l['id']]);$fresh=$q->fetch();
 if($fresh['state']!=='verified'){
 $q=$d->prepare('SELECT COALESCE(SUM(amount_paise),0) FROM agency_payments WHERE booking_id=?');$q->execute([$id]);$paid=(int)$q->fetchColumn();
 if(in_array($current['stage'],['Cancelled','Completed'],true)||$paid+(int)$fresh['amount_paise']>(int)$current['total_paise'])throw new DomainException('Payment conflicts with current balance. Manual reconciliation required.');
 $date=substr((string)($t['createdOn']??''),0,10);$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$dt||$dt->format('Y-m-d')!==$date)throw new DomainException('Payment date missing.');
 $d->prepare("UPDATE agency_payu_links SET state='verified',txn_id=?,verified_at=UTC_TIMESTAMP() WHERE id=?")->execute([$txn,$fresh['id']]);
 $receipt='CS-R-'.strtoupper(bin2hex(random_bytes(8)));$d->prepare("INSERT INTO agency_payments(booking_id,receipt,amount_paise,method,payment_ref,paid_on) VALUES (?,?,?,'PayU',?,?)")->execute([$id,$receipt,$fresh['amount_paise'],'PAYU-'.$txn,$date]);crown_queue_receipt($d,$id,$receipt,(int)$fresh['amount_paise'],'PayU','PAYU-'.$txn,$date,$paid+(int)$fresh['amount_paise']);
 if($current['stage']==='Awaiting advance'&&$paid+(int)$fresh['amount_paise']>=(int)$current['advance_paise'])$d->prepare("UPDATE agency_bookings SET stage='Advance verified' WHERE id=?")->execute([$id]);
 }
 $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
 return 'PayU payment verified and recorded.';
 }else{return 'Payment not verified. Check PayU status before taking further action.';}
 }else{return 'Payment link available. Share only after confirming the intended customer and amount.';}
}
