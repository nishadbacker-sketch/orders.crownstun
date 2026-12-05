<?php
// Loaded only through the authenticated admin controller. All money is integer paise.
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function agency_text($key,$limit,$required=true):string{
 $v=$_POST[$key]??'';if(!is_string($v))throw new DomainException('Invalid field');$v=trim($v);if(mb_strlen($v)>$limit||($required&&$v===''))throw new DomainException('Check '.$key);return $v;
}
function agency_money($key):int{
 $v=agency_text($key,15);if(!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$v))throw new DomainException('Enter a valid INR amount');$p=explode('.',$v);return (int)$p[0]*100+(int)str_pad($p[1]??'',2,'0');
}
function agency_id($key):int{$v=agency_text($key,18);if(!ctype_digit($v)||(int)$v<1)throw new DomainException('Invalid record');return (int)$v;}
function agency_half_advance(int $total):int{return $total%100===0?min($total,100*intdiv($total+199,200)):intdiv($total+1,2);}
function agency_inr($p):string{return '₹'.number_format((int)$p/100,2);}
function agency_customer_fields():array{
 $name=agency_text('name',120);$business=agency_text('business',160);$phone=agency_text('phone',24);$email=agency_text('email',254,false);$location=agency_text('location',160,false);
 if(!preg_match('/^[+0-9 ()-]{7,24}$/D',$phone)||strlen(preg_replace('/\D/','',$phone))<7||strlen(preg_replace('/\D/','',$phone))>15||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))throw new DomainException('Check phone and email');
 return [$name,$business,$phone,$email,$location];
}
function agency_action(string $action):void{
 if(empty($_SESSION['admin']))throw new DomainException('Sign in required');
 $d=db();
 if($action==='test_booking_cleanup'){
  if(($_POST['confirm_test']??'')!=='1')throw new DomainException('Confirm that the selected bookings are internal tests.');
  $ids=$_POST['test_booking_ids']??null;
  if(!is_array($ids)||count($ids)<1||count($ids)>100)throw new DomainException('Select between 1 and 100 test bookings.');
  $selected=[];foreach($ids as $raw){if(!is_string($raw)||!preg_match('/^[1-9][0-9]{0,17}$/D',$raw))throw new DomainException('Invalid booking selection');$selected[(int)$raw]=(int)$raw;}
  // DDL outside transaction (MySQL implicitly commits DDL).
  $d->exec("CREATE TABLE IF NOT EXISTS agency_test_bookings (booking_id BIGINT UNSIGNED PRIMARY KEY, marked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (booking_id) REFERENCES agency_bookings(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $d->beginTransaction();
  try{
   $lookup=$d->prepare('SELECT id FROM agency_bookings WHERE id=? FOR UPDATE');
   $mark=$d->prepare('INSERT INTO agency_test_bookings(booking_id) VALUES (?) ON DUPLICATE KEY UPDATE booking_id=booking_id');
   foreach($selected as $id){$lookup->execute([$id]);if(!$lookup->fetchColumn())throw new DomainException('A selected booking is unavailable. No bookings changed.');$lookup->closeCursor();$mark->execute([$id]);}
   $d->commit();
  }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
  $_SESSION['agency_notice']=count($selected).' selected test booking(s) excluded from commercial totals. Payment history preserved.';
  header('Location: admin.php#bookings');exit;
 }
 $d->beginTransaction();
 try{
 $view='bookings';
 if($action==='customer_add'||$action==='customer_edit'){
 $v=agency_customer_fields();if($action==='customer_add')$d->prepare('INSERT INTO agency_customers(name,business,phone,email,location) VALUES (?,?,?,?,?)')->execute($v);
 else{$v[]=agency_id('customer_id');$d->prepare('UPDATE agency_customers SET name=?,business=?,phone=?,email=?,location=? WHERE id=?')->execute($v);} $view='customers';
 }elseif($action==='booking_add'||$action==='enquiry_convert'){
 $service=agency_text('service',160);$domain=agency_text('domain',253,false);$notes=agency_text('requirements',4000,false);$total=agency_money('total');if($total<200)throw new DomainException('Order value must be at least ₹2.00');$advance=agency_half_advance($total);
 $enquiry=null;
 if($action==='enquiry_convert'){
 $q=$d->prepare('SELECT reference,owner_name,business_name,phone,email,business_location,preferred_domain,notes,status FROM website_orders WHERE id=? FOR UPDATE');$q->execute([agency_id('enquiry_id')]);$e=$q->fetch();if(!$e||$e['status']==='Cancelled')throw new DomainException('Enquiry unavailable or cancelled');
 $enquiry=$e['reference'];$q=$d->prepare('SELECT id FROM agency_bookings WHERE enquiry_ref=?');$q->execute([$enquiry]);if($q->fetchColumn())throw new DomainException('Enquiry already converted');
 $d->prepare('INSERT INTO agency_customers(name,business,phone,email,location) VALUES (?,?,?,?,?)')->execute([$e['owner_name'],$e['business_name'],$e['phone'],$e['email'],$e['business_location']]);$customer=(int)$d->lastInsertId();if($domain==='')$domain=$e['preferred_domain']??'';$originalNotes=$e['notes']??'';if($notes==='')$notes=$originalNotes;elseif($originalNotes!=='')$notes=$originalNotes."\n\nApproved scope / administrator notes:\n".$notes;
 }else{$customer=agency_id('customer_id');}
 $d->prepare('INSERT INTO agency_bookings(reference,customer_id,enquiry_ref,service,domain,requirements,total_paise,advance_paise) VALUES (?,?,?,?,?,?,?,?)')->execute(['CS-B-'.strtoupper(bin2hex(random_bytes(8))),$customer,$enquiry,$service,$domain,$notes,$total,$advance]);
 }elseif(in_array($action,['booking_edit','payment_add','stage_update'],true)){
 $id=agency_id('booking_id');$q=$d->prepare('SELECT * FROM agency_bookings WHERE id=? FOR UPDATE');$q->execute([$id]);$b=$q->fetch();if(!$b)throw new DomainException('Booking not found');$q=$d->prepare('SELECT COALESCE(SUM(amount_paise),0) FROM agency_payments WHERE booking_id=?');$q->execute([$id]);$paid=(int)$q->fetchColumn();
 if(in_array($action,['booking_edit','payment_add','stage_update'],true)){
 try{$q=$d->prepare("SELECT COUNT(*) FROM agency_payu_links WHERE booking_id=? AND state<>'verified'");$q->execute([$id]);if((int)$q->fetchColumn()>0)throw new DomainException('Resolve the outstanding PayU payment link before changing this booking or recording another payment.');}catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;}
 }
 if($action==='booking_edit'){
 if($b['stage']==='Completed'||$b['stage']==='Cancelled')throw new DomainException('Closed booking');$total=agency_money('total');$advance=(int)$b['advance_paise'];if($paid===0&&$b['stage']==='Awaiting advance'&&$advance===agency_half_advance((int)$b['total_paise']))$advance=agency_half_advance($total);if($total<max(200,$advance,$paid))throw new DomainException('Total cannot be below advance or receipts');
 $d->prepare('UPDATE agency_bookings SET service=?,domain=?,requirements=?,total_paise=?,advance_paise=? WHERE id=?')->execute([agency_text('service',160),agency_text('domain',253,false),agency_text('requirements',4000,false),$total,$advance,$id]);
 }elseif($action==='payment_add'){
 if($b['stage']==='Cancelled'||$b['stage']==='Completed')throw new DomainException('Closed booking');$amount=agency_money('amount');if($amount<=0||$amount>(int)$b['total_paise']-$paid)throw new DomainException('Payment exceeds outstanding balance or is zero');
 $method=agency_text('method',30);if(!in_array($method,['UPI','Bank transfer','Cash','Card','Other'],true))throw new DomainException('Invalid method');$ref=agency_text('payment_ref',160);$date=agency_text('paid_on',10);$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('Asia/Kolkata'));if(!$dt||$dt->format('Y-m-d')!==$date||$date>(new DateTimeImmutable('today',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d'))throw new DomainException('Invalid payment date');if(($_POST['verified']??'')!=='1')throw new DomainException('Verify actual receipt first');
 $receipt='CS-R-'.strtoupper(bin2hex(random_bytes(8)));$d->prepare('INSERT INTO agency_payments(booking_id,receipt,amount_paise,method,payment_ref,paid_on) VALUES (?,?,?,?,?,?)')->execute([$id,$receipt,$amount,$method,$ref,$date]);try{crown_queue_receipt($d,$id,$receipt,$amount,$method,$ref,$date,$paid+$amount);}catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;}
 if($b['stage']==='Awaiting advance'&&$paid+$amount>=(int)$b['advance_paise'])$d->prepare("UPDATE agency_bookings SET stage='Advance verified' WHERE id=?")->execute([$id]);
 }else{
 $stage=agency_text('stage',40);$stages=['Awaiting advance','Advance verified','Domain purchased','Content collected','Development','Customer review','Ready for launch','Launched','Completed','Cancelled'];if(!in_array($stage,$stages,true))throw new DomainException('Invalid stage');
 if(in_array($b['stage'],['Cancelled','Completed'],true))throw new DomainException('Closed booking');
 if($stage==='Cancelled'&&$paid>0)throw new DomainException('Paid bookings require manual refund reconciliation before cancellation');
 if(!in_array($stage,['Awaiting advance','Cancelled'],true)&&$paid<(int)$b['advance_paise'])throw new DomainException('Verify the agreed booking advance before advancing');
 if(in_array($stage,['Launched','Completed'],true)&&$paid<(int)$b['total_paise'])throw new DomainException('Collect balance before launch');
 if($stage!=='Cancelled'&&array_search($stage,$stages,true)!==array_search($b['stage'],$stages,true)+1)throw new DomainException('Move through one stage at a time');
 $d->prepare('UPDATE agency_bookings SET stage=? WHERE id=?')->execute([$stage,$id]);
 }
  }elseif($action==='expense_add'){
 $id=agency_id('booking_id');$q=$d->prepare('SELECT id FROM agency_bookings WHERE id=? FOR UPDATE');$q->execute([$id]);if(!$q->fetchColumn())throw new DomainException('Booking unavailable.');
 $category=agency_text('expense_category',40);if(!in_array($category,['Domain registration','Hosting allocation','Gateway fee','Development','Design','Other'],true))throw new DomainException('Invalid expense category.');
 $amount=agency_money('expense_amount');if($amount<=0)throw new DomainException('Expense must be greater than zero.');
 $date=agency_text('expense_date',10);$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('Asia/Kolkata'));if(!$dt||$dt->format('Y-m-d')!==$date||$date>(new DateTimeImmutable('today',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d'))throw new DomainException('Invalid expense date.');
 $d->prepare('INSERT INTO agency_project_expenses(booking_id,category,amount_paise,expense_ref,note,expense_date) VALUES (?,?,?,?,?,?)')->execute([$id,$category,$amount,agency_text('expense_ref',160),agency_text('expense_note',300,false),$date]);
 }elseif($action==='service_add'||$action==='service_edit'){
 $name=agency_text('service_name',160);$price=agency_text('price',15,false)===''?null:agency_money('price');
 if($action==='service_add')$d->prepare('INSERT INTO agency_services(name,price_paise) VALUES (?,?)')->execute([$name,$price]);else $d->prepare('UPDATE agency_services SET name=?,price_paise=?,active=? WHERE id=?')->execute([$name,$price,($_POST['active']??'')==='1'?1:0,agency_id('service_id')]);$view='services';
 }else throw new DomainException('Unknown action');
 $d->commit();$_SESSION['agency_notice']='Record saved.';header('Location: admin.php#'.$view);exit;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
// One-time reporting-only cleanup for the two owner-authorized historical tests.
function agency_cleanup_known_tests():int{
 if(empty($_SESSION['admin']))throw new DomainException('Sign in required');
 $d=db();
 $targets=[
  'ca752a44e1a97723e6acf69935456c48f54b2c02e41eb178e1a3f31f873df020'=>[10000,5000],
  '0c6ff45dd08d6546dd64e4e2590b059f7b61ac74049767b7614e55bbeebada9e'=>[1000,500]
 ];
 // Only the exact historical booking reference hashes and amounts may match.
 $q=$d->prepare("SELECT id,reference,total_paise FROM agency_bookings WHERE SHA2(reference,256) IN (?,?)");
 $q->execute(array_keys($targets));$matches=$q->fetchAll();$q->closeCursor();
 if(!$matches)return 0;
 try{$d->query('SELECT booking_id FROM agency_test_bookings LIMIT 0');}
 catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;$d->exec("CREATE TABLE IF NOT EXISTS agency_test_bookings (booking_id BIGINT UNSIGNED PRIMARY KEY, marked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (booking_id) REFERENCES agency_bookings(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");}
 $d->beginTransaction();
 try{
  $lookup=$d->prepare('SELECT reference,total_paise FROM agency_bookings WHERE id=? FOR UPDATE');
  $paid=$d->prepare('SELECT COALESCE(SUM(amount_paise),0) FROM agency_payments WHERE booking_id=?');
  $exists=$d->prepare('SELECT booking_id FROM agency_test_bookings WHERE booking_id=?');
  $mark=$d->prepare('INSERT INTO agency_test_bookings(booking_id) VALUES (?)');
  $count=0;
  foreach($matches as $row){
   $id=(int)$row['id'];$lookup->execute([$id]);$current=$lookup->fetch();$lookup->closeCursor();
   if(!$current)continue;
   $expected=$targets[hash('sha256',$current['reference'])]??null;
   if(!$expected||(int)$current['total_paise']!==$expected[0])continue;
   $paid->execute([$id]);$amount=(int)$paid->fetchColumn();$paid->closeCursor();
   if($amount!==$expected[1])continue;
   $exists->execute([$id]);$marked=$exists->fetchColumn();$exists->closeCursor();if($marked)continue;
   $mark->execute([$id]);$count++;
  }
  $d->commit();return $count;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function agency_read():array{
 $d=db();$customers=$d->query('SELECT * FROM agency_customers ORDER BY id DESC')->fetchAll();$services=$d->query('SELECT * FROM agency_services ORDER BY id')->fetchAll();$bookings=$d->query('SELECT b.*,c.name,c.business,c.phone,c.email,COALESCE(p.paid,0) AS paid FROM agency_bookings b JOIN agency_customers c ON c.id=b.customer_id LEFT JOIN (SELECT booking_id,SUM(amount_paise) paid FROM agency_payments GROUP BY booking_id) p ON p.booking_id=b.id ORDER BY b.id DESC')->fetchAll();$payments=$d->query('SELECT p.*,b.reference FROM agency_payments p JOIN agency_bookings b ON b.id=p.booking_id ORDER BY p.id DESC')->fetchAll();$testIds=[];try{$testIds=array_fill_keys($d->query('SELECT booking_id FROM agency_test_bookings')->fetchAll(PDO::FETCH_COLUMN),true);}catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;}foreach($bookings as &$booking){$booking['is_test']=isset($testIds[$booking['id']]);}unset($booking);return compact('customers','services','bookings','payments');
}
