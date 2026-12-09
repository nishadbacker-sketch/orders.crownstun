<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
if(strtolower((string)($_SERVER['HTTP_HOST']??''))!=='orders.crownstun.com'){http_response_code(403);exit('Orders host required.');}
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
const GW_SENDER='+971 58 696 0088';
const GW_COOKIE='CW_ANDROID_TEST_DEVICE';
const GW_URL='/android-gateway.php';
const GW_MESSAGE="Crownstun Connect device test.\nThis is a synthetic notification, not a booking, payment receipt or commercial message.\nNo action required. Thank you.";
$mobile=($_GET['mode']??'')==='device';$notice='';$error='';$ready=false;$device=null;$jobs=[];$pairCode=null;$authenticated=false;
function gw_schema(PDO $d):void{
 $d->exec("CREATE TABLE IF NOT EXISTS cw_android_test_device (id TINYINT UNSIGNED PRIMARY KEY, pair_hash CHAR(64) NULL, pair_until DATETIME NULL, device_hash CHAR(64) NULL, device_until DATETIME NULL, last_seen DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $d->exec("CREATE TABLE IF NOT EXISTS cw_android_test_jobs (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, recipient VARCHAR(15) NOT NULL, state ENUM('pending','opened','reported_sent','not_sent','cancelled') NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, consent_note VARCHAR(200) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $d->exec("INSERT IGNORE INTO cw_android_test_device(id) VALUES(1)");
}
function gw_device(PDO $d):?array{$r=$d->query('SELECT *, device_until>UTC_TIMESTAMP() AS active, pair_until>UTC_TIMESTAMP() AS pairing FROM cw_android_test_device WHERE id=1')->fetch();return $r?:null;}
function gw_number($v):?string{if(!is_string($v)||!preg_match('/^\+[1-9][0-9]{7,14}$/D',$v))return null;return substr($v,1);}
function gw_device_token():string{$v=$_COOKIE[GW_COOKIE]??'';return is_string($v)&&preg_match('/^[a-f0-9]{64}$/D',$v)?$v:'';}
function gw_auth(?array $r,string $token):bool{return $r!==null&&$token!==''&&!empty($r['active'])&&is_string($r['device_hash'])&&hash_equals($r['device_hash'],hash('sha256',$token));}
function gw_csrf(string $token):string{return hash_hmac('sha256','crownstun-android-device-v1',$token);}
function gw_redirect(string $target):void{header('Location: '.$target,true,303);exit;}
function gw_cookie(string $value,int $expiry):void{setcookie(GW_COOKIE,$value,['expires'=>$expiry,'path'=>GW_URL,'secure'=>true,'httponly'=>true,'samesite'=>'Strict']);}
if(!$mobile){start_session();if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){header('Location: /admin.php');exit;}require_once __DIR__.'/workspace-navigation.php';$notice=$_SESSION['gw_notice']??'';unset($_SESSION['gw_notice']);$pairCode=$_SESSION['gw_pair_code']??null;unset($_SESSION['gw_pair_code']);}
try{
 $d=db();
 try{$device=gw_device($d);$d->query('SELECT id FROM cw_android_test_jobs LIMIT 1');$ready=$device!==null;}catch(Throwable $e){}
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  $action=$_POST['action']??'';
  if(!$mobile){
   if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
   if($action==='setup'){gw_schema($d);$_SESSION['gw_notice']='Test storage initialized. No messages sent.';}
   elseif(!$ready)throw new DomainException('Initialize test storage first.');
   elseif($action==='pair'){
    $code=bin2hex(random_bytes(16));$d->beginTransaction();$d->query('SELECT id FROM cw_android_test_device WHERE id=1 FOR UPDATE');$d->exec("UPDATE cw_android_test_jobs SET state='cancelled',updated_at=UTC_TIMESTAMP() WHERE state='pending'");$d->prepare('UPDATE cw_android_test_device SET pair_hash=?,pair_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE),device_hash=NULL,device_until=NULL,last_seen=NULL WHERE id=1')->execute([hash('sha256',$code)]);$d->commit();$_SESSION['gw_pair_code']=$code;$_SESSION['gw_notice']='One-time pairing code created for 15 minutes. Previous device authorization revoked; unsent tests cancelled.';
   }elseif($action==='revoke'){
    $d->beginTransaction();$d->query('SELECT id FROM cw_android_test_device WHERE id=1 FOR UPDATE');$d->exec('UPDATE cw_android_test_device SET pair_hash=NULL,pair_until=NULL,device_hash=NULL,device_until=NULL,last_seen=NULL WHERE id=1');$d->exec("UPDATE cw_android_test_jobs SET state='cancelled',updated_at=UTC_TIMESTAMP() WHERE state='pending'");$d->commit();$_SESSION['gw_notice']='Device revoked; pending tests cancelled. Opened messages need manual review.';
   }elseif($action==='test'){
    $phone=gw_number($_POST['recipient']??null);$note=trim(is_string($_POST['evidence']??null)?$_POST['evidence']:'');
    if(!$phone||$phone==='971586960088'||($_POST['permission']??'')!=='yes'||$note===''||mb_strlen($note)>200)throw new DomainException('Enter another consenting test number in international +countrycode format, and document its permission.');
    $d->beginTransaction();$d->query('SELECT id FROM cw_android_test_device WHERE id=1 FOR UPDATE');$current=gw_device($d);if(empty($current['active']))throw new DomainException('Pair the phone before creating a test.');
    if($d->query("SELECT COUNT(*) FROM cw_android_test_jobs WHERE state IN ('pending','opened')")->fetchColumn()>0)throw new DomainException('Resolve the existing test before creating another.');
    if($d->query("SELECT COUNT(*) FROM cw_android_test_jobs WHERE created_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR)")->fetchColumn()>=3)throw new DomainException('Test limit reached (three per hour).');
    $d->prepare('INSERT INTO cw_android_test_jobs(recipient,state,created_at,updated_at,consent_note) VALUES(?,\'pending\',UTC_TIMESTAMP(),UTC_TIMESTAMP(),?)')->execute([$phone,$note]);$d->commit();$_SESSION['gw_notice']='Synthetic test queued. Nothing sent yet.';
   }elseif($action==='cancel'){
    $d->exec("UPDATE cw_android_test_jobs SET state='cancelled',updated_at=UTC_TIMESTAMP() WHERE state='pending'");$_SESSION['gw_notice']='Pending test cancelled. Already opened chats require manual review.';
   }elseif($action==='resolve'){
    $id=filter_var($_POST['job']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$result=$_POST['result']??'';if(!$id||!in_array($result,['reported_sent','not_sent'],true)||($_POST['confirm']??'')!=='yes')throw new DomainException('Confirm the actual observed outcome first.');
    $q=$d->prepare("UPDATE cw_android_test_jobs SET state=?,updated_at=UTC_TIMESTAMP() WHERE id=? AND state='opened'");$q->execute([$result,$id]);$_SESSION['gw_notice']='Manual outcome recorded; no WhatsApp delivery confirmation.';
   }else throw new DomainException('Invalid action.');
   gw_redirect(GW_URL);
  }
  if(!$ready)throw new DomainException('Ask the administrator to initialize test storage.');
  if($action==='pair_device'){
   $code=strtolower(trim(is_string($_POST['code']??null)?$_POST['code']:''));if(!preg_match('/^[a-f0-9]{32}$/D',$code))throw new DomainException('Invalid or expired pairing code.');
   $token=bin2hex(random_bytes(32));$q=$d->prepare('UPDATE cw_android_test_device SET device_hash=?,device_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 DAY),last_seen=UTC_TIMESTAMP(),pair_hash=NULL,pair_until=NULL WHERE id=1 AND pair_hash=? AND pair_until>UTC_TIMESTAMP()');$q->execute([hash('sha256',$token),hash('sha256',$code)]);if($q->rowCount()!==1)throw new DomainException('Invalid or expired pairing code.');gw_cookie($token,time()+604800);gw_redirect(GW_URL.'?mode=device');
  }
  $token=gw_device_token();$csrf=$_POST['csrf']??null;if(!is_string($csrf)||!hash_equals(gw_csrf($token),$csrf)||!gw_auth(gw_device($d),$token)){http_response_code(403);exit('Device authorization required.');}
  $id=filter_var($_POST['job']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new DomainException('Invalid test reference.');
  $d->beginTransaction();$d->query('SELECT id FROM cw_android_test_device WHERE id=1 FOR UPDATE');if(!gw_auth(gw_device($d),$token))throw new DomainException('Device was revoked.');
  if($action==='open'){
   if(($_POST['confirm']??'')!=='yes')throw new DomainException('Confirm that WhatsApp uses the dedicated UAE number.');
   $q=$d->prepare("SELECT recipient FROM cw_android_test_jobs WHERE id=? AND state='pending' FOR UPDATE");$q->execute([$id]);$phone=$q->fetchColumn();if(!is_string($phone)||!preg_match('/^[1-9][0-9]{7,14}$/D',$phone))throw new DomainException('Test no longer pending.');
   $d->prepare("UPDATE cw_android_test_jobs SET state='opened',updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$id]);$d->commit();gw_redirect('https://wa.me/'.$phone.'?text='.rawurlencode(GW_MESSAGE));
  }elseif($action==='result'){
   $result=$_POST['result']??'';if(!in_array($result,['reported_sent','not_sent'],true)||($_POST['confirm']??'')!=='yes')throw new DomainException('Record the actual observed outcome.');
   $q=$d->prepare("UPDATE cw_android_test_jobs SET state=?,updated_at=UTC_TIMESTAMP() WHERE id=? AND state='opened'");$q->execute([$result,$id]);$d->commit();gw_redirect(GW_URL.'?mode=device');
  }else throw new DomainException('Invalid action.');
 }
 if($ready){
  $device=gw_device($d);
  if($mobile){$token=gw_device_token();$authenticated=gw_auth($device,$token);if($authenticated){$d->prepare('UPDATE cw_android_test_device SET last_seen=UTC_TIMESTAMP() WHERE id=1 AND device_hash=?')->execute([hash('sha256',$token)]);$jobs=$d->query("SELECT id,recipient,state,created_at FROM cw_android_test_jobs WHERE state IN ('pending','opened') ORDER BY id DESC LIMIT 1")->fetchAll();}}
  else $jobs=$d->query('SELECT id,recipient,state,created_at,updated_at FROM cw_android_test_jobs ORDER BY id DESC LIMIT 30')->fetchAll();
 }
}catch(Throwable $e){if(isset($d)&&$d->inTransaction())$d->rollBack();$error=$e instanceof DomainException?$e->getMessage():'Test storage or request unavailable. No automatic sending is enabled.';}
function gw_admin_csrf():void{echo '<input type="hidden" name="csrf" value="'.h(csrf()).'">';}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Crownstun Connect | Android device test</title><style><?php readfile(__DIR__.'/assets/module-workspace.css'); ?>
body{margin:0;font:14px/1.55 system-ui,sans-serif;background:#f4f6f9;color:#172b46}.gw-phone{max-width:560px;margin:auto;padding:16px}.gw-panel{background:var(--cw-paper,#fff);border:1px solid var(--cw-line,#d9e2ec);border-radius:12px;padding:16px;margin:12px 0;color:var(--cw-ink,#172b46)}.gw-panel h2{font-size:18px;margin:0 0 10px}.gw-panel label{display:block;margin:10px 0}.gw-panel input:not([type=checkbox]):not([type=hidden]){display:block;width:100%;max-width:480px;box-sizing:border-box;padding:10px;border:1px solid #aab9cc;border-radius:6px;font-size:16px}.gw-panel button,.gw-link{display:inline-block;background:#193b60;color:#fff;border:0;padding:11px 14px;border-radius:7px;text-decoration:none;font:650 14px system-ui;cursor:pointer;margin:4px 5px 4px 0}.gw-panel code,.gw-panel pre{overflow-wrap:anywhere;white-space:pre-wrap;background:var(--cw-soft,#edf2f7);padding:8px;display:block;border-radius:6px}.gw-panel table{width:100%;border-collapse:collapse;min-width:480px}.gw-panel td,.gw-panel th{padding:8px;text-align:left;border-bottom:1px solid var(--cw-line,#d9e2ec)}.gw-panel .scroll{overflow:auto}.gw-panel small{color:var(--cw-muted,#52657e)}
</style></head><body><?php if(!$mobile):?><div class="cw-module-shell"><?php crown_module_sidebar('notifications');?><main class="main" id="cw-main" tabindex="-1"><?php else:?><main class="gw-phone"><?php endif;?>
<header class="cw-page-head"><div><p class="cw-eyebrow">CROWNSTUN CONNECT / ANDROID PILOT</p><h1><?=$mobile?'Phone companion':'Android gateway setup'?></h1><p>Dedicated account <?=h(GW_SENDER)?> · test only · manual WhatsApp handoff</p></div></header>
<?php if(!$mobile):?><nav class="cw-module-tabs"><a href="/notifications.php">Live queue &amp; history</a><a href="/notification-rules.php">Portal-wide rules</a><a class="active" aria-current="page" href="<?=GW_URL?>">Android gateway</a></nav><?php endif;?>
<?php if($notice):?><p class="cw-operation-notice" role="status"><?=h($notice)?></p><?php endif;if($error):?><p class="cw-operation-notice" role="alert"><?=h($error)?></p><?php endif;?>
<section class="gw-panel"><h2>Safety and capability</h2><p>This pilot uses a phone browser, not an installed native app or an automatic WhatsApp sender. It can receive a synthetic test and open the chat for manual Send. No real customer records are read, no scheduled reminders run, and no WhatsApp delivery/read receipts are verified. The phone's WhatsApp account must be checked by the operator.</p></section>
<?php if(!$mobile):?>
<?php if(!$ready):?><section class="gw-panel"><h2>1. Initialize test storage</h2><p>Creates two dedicated test tables only; existing bookings, payments and notification logs are unchanged.</p><form method="post"><?php gw_admin_csrf();?><button name="action" value="setup">Initialize Android pilot</button></form></section><?php else:?>
<section class="gw-panel"><h2>1. Pair Samsung S10</h2><p>Device authorization: <strong><?=!empty($device['active'])?'Active':'Not paired / expired'?></strong> · Last browser check (UTC): <?=h($device['last_seen']??'Never')?>. Authorization is not proof of WhatsApp connectivity.</p><form method="post"><?php gw_admin_csrf();?><button name="action" value="pair">Generate pairing code</button><button name="action" value="revoke">Revoke device</button></form>
<?php if($pairCode):?><p>Open the phone companion on the Samsung and enter this one-time code within 15 minutes. Keep it private.</p><code><?=h($pairCode)?></code><?php endif;?>
<p><a href="<?=GW_URL?>?mode=device">https://orders.crownstun.com/android-gateway.php?mode=device</a></p><small>Pairing expires after seven days. Generating a new code invalidates the previous device.</small></section>
<section class="gw-panel"><h2>2. Create one synthetic test</h2><p>Use a number you control or a person who explicitly agreed to receive this test. Do not use a real customer booking. No customer information is included.</p><form method="post"><?php gw_admin_csrf();?><label>Consenting recipient (international format)<input name="recipient" placeholder="+91XXXXXXXXXX" required maxlength="16"></label><label>Consent evidence<input name="evidence" required maxlength="200" placeholder="e.g. my own test number"></label><label><input type="checkbox" name="permission" value="yes" required> Recipient explicitly agreed to this single test</label><button name="action" value="test" <?=empty($device['active'])?'disabled':''?>>Queue test message</button><button name="action" value="cancel" formnovalidate>Cancel pending tests</button></form><pre><?=h(GW_MESSAGE)?></pre></section>
<section class="gw-panel"><h2>3. Test history</h2><div class="scroll"><table><thead><tr><th>Test</th><th>Recipient (masked)</th><th>State</th><th>Updated UTC</th><th>Review</th></tr></thead><tbody><?php foreach($jobs as $j):?><tr><td><?=h($j['id'])?></td><td>••••<?=h(substr($j['recipient'],-4))?></td><td><?=h($j['state'])?></td><td><?=h($j['updated_at'])?></td><td><?php if($j['state']==='opened'):?><form method="post"><?php gw_admin_csrf();?><input type="hidden" name="action" value="resolve"><input type="hidden" name="job" value="<?=h($j['id'])?>"><label><input type="checkbox" name="confirm" value="yes" required> Actual result checked</label><button name="result" value="reported_sent">Sent</button><button name="result" value="not_sent">Not sent</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><small>Opened is not sent. Reported sent is an operator statement, not a gateway acknowledgment.</small></section>
<?php endif;?>
<?php elseif(!$authenticated):?><section class="gw-panel"><h2>Pair this phone</h2><p>Obtain a one-time code from the private Crownstun administrator gateway page.</p><form method="post"><label>Pairing code<input name="code" maxlength="32" minlength="32" required autocomplete="off" autocapitalize="none"></label><button name="action" value="pair_device">Pair device</button></form></section>
<?php else:?><section class="gw-panel"><h2>Phone paired</h2><p>Refresh to check for a pending synthetic test. Background polling and unattended sending are not enabled.</p><a class="gw-link" href="<?=GW_URL?>?mode=device">Refresh queue</a></section>
<?php if(!$jobs):?><section class="gw-panel">No pending test.</section><?php endif;foreach($jobs as $j):?><section class="gw-panel"><h2>Test #<?=h($j['id'])?></h2><p>Recipient: +<?=h($j['recipient'])?></p><pre><?=h(GW_MESSAGE)?></pre><form method="post"><input type="hidden" name="csrf" value="<?=h(gw_csrf(gw_device_token()))?>"><input type="hidden" name="job" value="<?=h($j['id'])?>"><?php if($j['state']==='pending'):?><label><input type="checkbox" name="confirm" value="yes" required> WhatsApp is signed into <?=h(GW_SENDER)?> and I will verify the recipient before sending</label><button name="action" value="open">Open WhatsApp (manual Send)</button><?php else:?><input type="hidden" name="action" value="result"><p>Chat was opened. Do not open it again until the outcome is known.</p><label><input type="checkbox" name="confirm" value="yes" required> I verified what actually happened</label><button name="result" value="reported_sent">I sent the test</button><button name="result" value="not_sent">I did not send it</button><?php endif;?></form></section><?php endforeach;?>
<?php endif;?></main><?php if(!$mobile):?></div><?php endif;?></body></html>
