<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require __DIR__.'/payu-auth.php';
require __DIR__.'/payu-links.php';
require __DIR__.'/mail-auth.php';
header('Content-Type: application/json; charset=utf-8');
function cvreply(int $status,array $data):never{http_response_code($status);echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function cvconfig():array{$p=dirname(__DIR__).'/crownstun-cv-config.php';$c=is_file($p)?require $p:[];return is_array($c)?$c:[];}
function cvsession():void{ini_set('session.use_strict_mode','1');session_name('CVMATEAI');session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax','path'=>'/']);session_start();}
function cvuser(PDO $db):array{$q=$db->prepare('SELECT a.id,a.email,a.credits,e.auth_version FROM cv_accounts a JOIN cv_email_auth e ON e.account_id=a.id WHERE a.id=? AND e.verified_at IS NOT NULL');$q->execute([(int)($_SESSION['cv_account_id']??0)]);$u=$q->fetch();if(!$u||(int)$u['auth_version']!==(int)($_SESSION['cv_auth_version']??0))cvreply(401,['error'=>'Sign in first']);unset($u['auth_version']);return $u;}
function cvprices():array{return ['professional'=>['price'=>9900,'credits'=>10],'gulf'=>['price'=>19900,'credits'=>25],'career'=>['price'=>39900,'credits'=>60],'partner'=>['price'=>149900,'credits'=>100]];}
function cvpay():array{$c=crown_payu_config();if(($c['enabled']??false)!==true||($c['mode']??'')!=='live'||(cvconfig()['sales_enabled']??false)!==true)throw new DomainException('CV Mate sales are not activated.');return $c;}
function cvorder(PDO $db,int $uid,string $invoice):array{if(!preg_match('/^CV[A-F0-9]{22}$/D',$invoice))throw new DomainException('Invalid order reference');$q=$db->prepare('SELECT * FROM cv_orders WHERE account_id=? AND invoice=?');$q->execute([$uid,$invoice]);$o=$q->fetch();if(!$o)throw new DomainException('Order not found');return $o;}
function cvverify(PDO $db,array $o,array $c,array $remote):array{
 agency_payu_match($remote,['invoice_no'=>$o['invoice'],'amount_paise'=>$o['amount_paise']]);
 if(agency_payu_paise($remote['totalAmountCollected']??null)!==(int)$o['amount_paise'])return $o;
 $from=(new DateTimeImmutable($o['created_at'],new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');$to=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('+1 day')->format('Y-m-d');
 $tx=agency_payu_api($c,'/'.$o['invoice'].'/txns?'.http_build_query(['pageSize'=>100,'dateFrom'=>$from,'dateTo'=>$to]));
 $data=$tx['data']??null;if(!is_array($data)||(int)($tx['pages']??0)!==1||(int)($tx['rows']??-1)!==count($data))throw new DomainException('Payment requires manual review');
 $good=array_values(array_filter($data,fn($t)=>is_array($t)&&strtolower((string)($t['status']??''))==='success'));
 if(count($good)!==1)throw new DomainException('Payment requires manual review');
 $txn=(string)($good[0]['transactionId']??'');if(!preg_match('/^[A-Za-z0-9_-]{1,140}$/D',$txn))throw new DomainException('Missing transaction reference');
 $db->beginTransaction();try{$q=$db->prepare('SELECT * FROM cv_orders WHERE id=? FOR UPDATE');$q->execute([$o['id']]);$f=$q->fetch();if(!$f||$f['invoice']!==$o['invoice']||(int)$f['amount_paise']!==(int)$o['amount_paise'])throw new DomainException('Order changed');if($f['state']!=='paid'){$db->prepare("UPDATE cv_orders SET state='paid',txn_id=?,receipt=?,verified_at=UTC_TIMESTAMP() WHERE id=?")->execute([$txn,'CV-R-'.strtoupper(bin2hex(random_bytes(10))),$o['id']]);$db->prepare('UPDATE cv_accounts SET credits=credits+? WHERE id=?')->execute([$f['credits'],$f['account_id']]);}$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}return cvorder($db,(int)$o['account_id'],$o['invoice']);
}
if(PHP_SAPI==='cli'&&defined('CV_RECONCILE_WORKER'))return;
if(($_SERVER['HTTP_HOST']??'')!=='cv.crownstun.com'||($_SERVER['REQUEST_METHOD']??'')!=='POST'||($_SERVER['HTTP_ORIGIN']??'')!=='https://cv.crownstun.com')cvreply(403,['error'=>'Request not allowed']);
if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))cvreply(415,['error'=>'JSON required']);
$raw=file_get_contents('php://input',false,null,0,65001);if(strlen($raw)>65000)cvreply(413,['error'=>'Request too large']);$p=json_decode($raw,true);if(!is_array($p))cvreply(400,['error'=>'Invalid request']);
try{
 $cfg=cvconfig();if(($cfg['accounts_enabled']??false)!==true)cvreply(503,['error'=>'Customer accounts are not activated. Free resume tools remain available.']);
 cvsession();$db=db();$action=$p['action']??'';if(!is_string($action))cvreply(400,['error'=>'Invalid action']);
 if(in_array($action,['register','recover','activate','login'],true)){
 if(!rate('cv-auth',15))cvreply(429,['error'=>'Try again later']);
 $email=$p['email']??'';if(!is_string($email)||strlen($email)>254||!filter_var(trim($email),FILTER_VALIDATE_EMAIL))cvreply(400,['error'=>'Valid email required']);$email=strtolower(trim($email));
 if(in_array($action,['register','recover'],true)){
 if($action==='register'&&($p['consent']??false)!==true)cvreply(400,['error'=>'Accept service terms first']);
 if(!rate('cv-email',5))cvreply(429,['error'=>'Email request limit reached']);
 $q=$db->prepare('SELECT id FROM cv_accounts WHERE email=?');$q->execute([$email]);$id=$q->fetchColumn();
 if(!$id&&$action==='register'){try{$db->prepare('INSERT INTO cv_accounts(email,password_hash) VALUES (?,?)')->execute([$email,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);}catch(PDOException $e){}$q->execute([$email]);$id=$q->fetchColumn();}
 if($id){$token=bin2hex(random_bytes(16));$db->prepare('INSERT INTO cv_email_auth(account_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 20 MINUTE)) ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash),expires_at=VALUES(expires_at)')->execute([$id,hash('sha256',$token)]);
 try{crown_smtp_deliver(crown_mail_config(),$email,'CV Mate account verification','Enter this one-time code on CV Mate to set your password: '.$token."\nExpires in 20 minutes. If you did not request this, ignore it.",null,'cv-'.bin2hex(random_bytes(12)).'@crownstun.com');}catch(Throwable $e){$db->prepare('UPDATE cv_email_auth SET token_hash=NULL,expires_at=NULL WHERE account_id=? AND token_hash=?')->execute([$id,hash('sha256',$token)]);}}
 cvreply(200,['message'=>'If the address is eligible and email delivery is available, a verification code has been requested. Check your inbox or contact support.']);
 }
 $password=$p['password']??'';if(!is_string($password)||strlen($password)<12||strlen($password)>72)cvreply(400,['error'=>'Use a 12–72 byte password']);
 if($action==='activate'){$token=$p['token']??'';if(!is_string($token)||!preg_match('/^[a-f0-9]{32}$/D',$token))cvreply(400,['error'=>'Invalid verification code']);
 $db->beginTransaction();try{$q=$db->prepare('SELECT a.id,e.token_hash,e.auth_version FROM cv_accounts a JOIN cv_email_auth e ON e.account_id=a.id WHERE a.email=? AND e.expires_at>UTC_TIMESTAMP() FOR UPDATE');$q->execute([$email]);$a=$q->fetch();if(!$a||!is_string($a['token_hash'])||!hash_equals($a['token_hash'],hash('sha256',$token)))throw new DomainException('Invalid or expired code');$db->prepare('UPDATE cv_accounts SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$a['id']]);$db->prepare('UPDATE cv_email_auth SET verified_at=UTC_TIMESTAMP(),token_hash=NULL,expires_at=NULL,auth_version=auth_version+1 WHERE account_id=?')->execute([$a['id']]);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}}
 $q=$db->prepare('SELECT a.id,a.password_hash,e.auth_version FROM cv_accounts a JOIN cv_email_auth e ON e.account_id=a.id WHERE a.email=? AND e.verified_at IS NOT NULL');$q->execute([$email]);$a=$q->fetch();if(!$a||!password_verify($password,$a['password_hash']))cvreply(401,['error'=>'Invalid email or password, or email not verified']);session_regenerate_id(true);$_SESSION=['cv_account_id'=>(int)$a['id'],'cv_auth_version'=>(int)$a['auth_version'],'cv_ai_access'=>true];cvreply(200,['user'=>cvuser($db)]);
 }
 if($action==='logout'){$_SESSION=[];session_destroy();cvreply(200,['ok'=>true]);}
 $u=cvuser($db);$uid=(int)$u['id'];
 if($action==='me'){$q=$db->prepare('SELECT invoice,product,amount_paise,credits,state,receipt,verified_at FROM cv_orders WHERE account_id=? ORDER BY id DESC LIMIT 30');$q->execute([$uid]);cvreply(200,['user'=>$u,'orders'=>$q->fetchAll()]);}
 if($action==='buy'){
 if(!rate('cv-order',10))cvreply(429,['error'=>'Try again later']);if(($p['consent']??false)!==true)cvreply(400,['error'=>'Accept service terms first']);
 $product=$p['product']??'';$prices=cvprices();if(!is_string($product)||!isset($prices[$product]))cvreply(400,['error'=>'Unknown package']);$c=cvpay();if(($cfg['ai_enabled']??false)!==true||strlen((string)($cfg['api_key']??''))<20)throw new DomainException('AI service not available; no payment requested');
 $db->beginTransaction();try{$q=$db->prepare('SELECT id FROM cv_accounts WHERE id=? FOR UPDATE');$q->execute([$uid]);$q=$db->prepare("SELECT invoice FROM cv_orders WHERE account_id=? AND state IN ('reserved','open') LIMIT 1");$q->execute([$uid]);$existing=$q->fetchColumn();if($existing){$db->commit();cvreply(409,['error'=>'An unresolved order exists. Check it before creating another.','invoice'=>$existing]);}
 $invoice='CV'.strtoupper(bin2hex(random_bytes(11)));$price=$prices[$product];$db->prepare('INSERT INTO cv_orders(account_id,invoice,product,amount_paise,credits) VALUES (?,?,?,?,?)')->execute([$uid,$invoice,$product,$price['price'],$price['credits']]);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 $return='https://cv.crownstun.com/?order='.$invoice.'#account';$remote=agency_payu_api($c,'',['source'=>'API','invoiceNumber'=>$invoice,'description'=>'CV Mate AI credits '.$product,...crown_payu_fixed_fields($price['price']),'viaEmail'=>false,'viaSms'=>false,'viaWhatsapp'=>false,'successURL'=>$return,'failureURL'=>$return,'customer'=>['email'=>$u['email']]]);
 agency_payu_match($remote,['invoice_no'=>$invoice,'amount_paise'=>$price['price']]);$url=$remote['paymentLink']??null;if(!agency_payu_url($url))throw new DomainException('Checkout URL not verified; use existing order lookup');$db->prepare("UPDATE cv_orders SET state='open',payment_url=? WHERE invoice=? AND state='reserved'")->execute([$url,$invoice]);cvreply(200,['invoice'=>$invoice,'url'=>$url]);
 }
 if($action==='verify'){if(!rate('cv-verify',30))cvreply(429,['error'=>'Try again later']);$o=cvorder($db,$uid,is_string($p['invoice']??null)?$p['invoice']:'');if($o['state']!=='paid'){$c=cvpay();$remote=agency_payu_api($c,'/'.$o['invoice']);$o=cvverify($db,$o,$c,$remote);if($o['state']!=='paid'&&agency_payu_url($remote['paymentLink']??null)&&($remote['active']??false)===true){$db->prepare("UPDATE cv_orders SET payment_url=?,state='open' WHERE id=? AND state<>'paid'")->execute([$remote['paymentLink'],$o['id']]);$o=cvorder($db,$uid,$o['invoice']);}}cvreply(200,['state'=>$o['state'],'receipt'=>$o['receipt'],'url'=>$o['state']==='open'?$o['payment_url']:null,'user'=>cvuser($db)]);}
 if($action==='publish'){if(($p['consent']??false)!==true)cvreply(400,['error'=>'Explicit public sharing consent required']);if(!rate('cv-publish',10))cvreply(429,['error'=>'Try again later']);$f=$p['fields']??null;if(!is_array($f))cvreply(400,['error'=>'Invalid resume']);$safe=[];foreach(['name','role','summary','experience','education','skills','certifications','languages'] as $k){$v=$f[$k]??'';if(!is_string($v)||strlen($v)>12000)cvreply(400,['error'=>'Invalid field']);$safe[$k]=$v;}if(trim($safe['name'])==='')cvreply(400,['error'=>'Name required']);$slug=bin2hex(random_bytes(24));$db->prepare('INSERT INTO cv_profiles(account_id,slug,content_json) VALUES (?,?,?) ON DUPLICATE KEY UPDATE slug=VALUES(slug),content_json=VALUES(content_json),updated_at=UTC_TIMESTAMP()')->execute([$uid,$slug,json_encode($safe,JSON_INVALID_UTF8_SUBSTITUTE)]);cvreply(200,['url'=>'https://cv.crownstun.com/cv-profile.php?id='.$slug]);}
 if($action==='unpublish'){$db->prepare('DELETE FROM cv_profiles WHERE account_id=?')->execute([$uid]);cvreply(200,['ok'=>true]);}
 cvreply(400,['error'=>'Unknown action']);
}catch(DomainException $e){cvreply(400,['error'=>$e->getMessage()]);}catch(Throwable $e){cvreply(503,['error'=>'Service unavailable. Existing order references are retained. Contact support if needed.']);}
