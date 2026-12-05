<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function crown_queue(PDO $d,string $key,string $kind,int $bookingId,?int $linkId,string $recipient,array $payload):void{
 if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$recipient))return;
 $d->prepare('INSERT INTO agency_mail_outbox(event_key,kind,booking_id,link_id,recipient,payload) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE event_key=event_key')->execute([$key,$kind,$bookingId,$linkId,$recipient,json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
}
function crown_queue_link(PDO $d,int $linkId,int $bookingId):void{
 $q=$d->prepare("SELECT l.*,b.reference,b.total_paise,c.name,c.email FROM agency_payu_links l JOIN agency_bookings b ON b.id=l.booking_id JOIN agency_customers c ON c.id=b.customer_id WHERE l.id=? AND l.state='open' AND l.mode='live'");$q->execute([$linkId]);$l=$q->fetch();if(!$l||!agency_payu_url($l['link_url']))return;
 crown_queue($d,'link:'.$linkId,'payment_link',$bookingId,$linkId,$l['email'],['reference'=>$l['reference'],'name'=>$l['name'],'amount_paise'=>(int)$l['amount_paise'],'link_url'=>$l['link_url'],'purpose'=>$l['purpose']]);
}
function crown_queue_receipt(PDO $d,int $bookingId,string $receipt,int $amount,string $method,string $ref,string $date,int $paid):void{
 $q=$d->prepare('SELECT b.reference,b.service,b.total_paise,c.name,c.business,c.email FROM agency_bookings b JOIN agency_customers c ON c.id=b.customer_id WHERE b.id=?');$q->execute([$bookingId]);$b=$q->fetch();if(!$b)return;
 $b+=['receipt'=>$receipt,'amount_paise'=>$amount,'method'=>$method,'payment_ref'=>$ref,'paid_on'=>$date,'paid'=>$paid];
 // Store even when email is missing; admin can download, but worker won't deliver to an invalid address.
 $d->prepare('INSERT INTO agency_mail_outbox(event_key,kind,booking_id,recipient,payload,status) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE event_key=event_key')->execute(['receipt:'.$receipt,'receipt',$bookingId,$b['email'],json_encode($b,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),filter_var($b['email'],FILTER_VALIDATE_EMAIL)?'pending':'review']);
}
function crown_outbox_run():void{
 $c=crown_mail_config();if(($c['enabled']??false)!==true){echo "Automatic email disabled.\n";return;}
 $d=db();$rows=$d->query("SELECT * FROM agency_mail_outbox WHERE status='pending' ORDER BY id LIMIT 5")->fetchAll();
 foreach($rows as $row){
 $q=$d->prepare("UPDATE agency_mail_outbox SET status='sending',attempted_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");$q->execute([$row['id']]);if($q->rowCount()!==1)continue;
 $status='review';
 try{
 $data=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);$pdf=null;
 if($row['kind']==='payment_link'){
 $q=$d->prepare("SELECT l.state,l.mode,l.link_url,b.stage FROM agency_payu_links l JOIN agency_bookings b ON b.id=l.booking_id WHERE l.id=?");$q->execute([$row['link_id']]);$current=$q->fetch();
 if(!$current||$current['state']!=='open'||$current['mode']!=='live'||in_array($current['stage'],['Cancelled','Completed'],true)||$current['link_url']!==$data['link_url']||!agency_payu_url($data['link_url'])){$status='obsolete';}
 else{$subject='Crownstun payment request - '.$data['reference'];$body="Dear customer,\n\nYour website ".$data['purpose']." payment request: INR ".number_format($data['amount_paise']/100,2)."\nBooking: ".$data['reference']."\nPay securely through PayU:\n".$data['link_url']."\nIf you have already paid, do not pay again. Contact support@crownstun.com for assistance.\n\nCrownstun Support";}
 }else{
 $subject='Crownstun payment receipt - '.$data['reference'];$body="Dear customer,\n\nVerified payment: INR ".number_format($data['amount_paise']/100,2)."\nBooking: ".$data['reference']."\nReceipt: ".$data['receipt']."\nOutstanding at time of receipt: INR ".number_format(($data['total_paise']-$data['paid'])/100,2)."\nYour receipt is attached.\n\nCrownstun Support";$pdf=crown_document_pdf($data);
 }
 if($status!=='obsolete'){crown_smtp_deliver($c,$row['recipient'],$subject,$body,$pdf,'crownstun-'.$row['id'].'@crownstun.com');$status='accepted';}
 }catch(Throwable $e){$status='review';}
 // Avoid SQL-mode-dependent double quoted literals. Never automatically retry an uncertain send.
 $sql=$status==='accepted'
  ? "UPDATE agency_mail_outbox SET status=?,accepted_at=UTC_TIMESTAMP() WHERE id=? AND status='sending'"
  : "UPDATE agency_mail_outbox SET status=?,accepted_at=NULL WHERE id=? AND status='sending'";
 try{$d->prepare($sql)->execute([$status,$row['id']]);}
 catch(Throwable $e){echo 'Mail event '.$row['id'].': final status could not be saved; review before retrying.'."\n";throw $e;}
 echo 'Mail event '.$row['id'].': '.$status."\n";
 }
}
