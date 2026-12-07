<?php
declare(strict_types=1);
// Isolated, signed delivery endpoint for a private report queue. Disabled unless a private config exists.
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function relay_response(int $code, array $body): never {
    http_response_code($code); echo json_encode($body, JSON_UNESCAPED_SLASHES); exit;
}
function relay_state_write(string $path, array $state): void {
    $tmp = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
    $encoded = json_encode($state, JSON_THROW_ON_ERROR);
    if (file_put_contents($tmp, $encoded, LOCK_EX) !== strlen($encoded)) {
        @unlink($tmp); throw new RuntimeException('State write failed');
    }
    @chmod($tmp, 0600);
    if (!rename($tmp, $path)) { @unlink($tmp); throw new RuntimeException('State commit failed'); }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') relay_response(405, ['status'=>'method_not_allowed']);
$private = dirname(__DIR__).'/crownstun-report-relay-config.php';
if (!is_file($private) || !is_readable($private)) relay_response(503, ['status'=>'not_configured']);
try { $cfg = require $private; } catch (Throwable $e) { relay_response(503, ['status'=>'not_configured']); }
if (!is_array($cfg)) relay_response(503, ['status'=>'not_configured']);
$key = $cfg['key'] ?? '';
if ( ($cfg['enabled'] ?? false) !== true || !is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key)) relay_response(503, ['status'=>'not_configured']);
$max = 10 * 1024 * 1024;
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $max) relay_response(413, ['status'=>'too_large']);
$raw = file_get_contents('php://input', false, null, 0, $max+1);
if (!is_string($raw) || strlen($raw) > $max) relay_response(413, ['status'=>'too_large']);
$sig = strtolower((string)($_SERVER['HTTP_X_CROWNSTUN_SIGNATURE'] ?? ''));
if (!preg_match('/^[a-f0-9]{64}$/D', $sig) || !hash_equals(hash_hmac('sha256', $raw, $key), $sig)) relay_response(401, ['status'=>'unauthorized']);
try { $p = json_decode($raw, true, 16, JSON_THROW_ON_ERROR); } catch (Throwable $e) { relay_response(400, ['status'=>'invalid_json']); }
if (!is_array($p) || !is_int($p['timestamp'] ?? null) || abs(time()-$p['timestamp']) > 300) relay_response(401, ['status'=>'expired_request']);
$recipients = $cfg['recipients'] ?? [];
if (!is_array($recipients) || count($recipients)!==2 || count(array_unique($recipients))!==2) relay_response(503, ['status'=>'not_configured']);
foreach ($recipients as $recipient) if (!is_string($recipient) || !filter_var($recipient,FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$recipient)) relay_response(503, ['status'=>'not_configured']);
try {
    define('CROWNSTUN_ADMIN_CONTROLLER', true);
    require __DIR__.'/mail-auth.php';
    $mail = crown_mail_config();
    if (($mail['enabled'] ?? false) !== true) relay_response(503,['status'=>'smtp_disabled']);
    if (($p['action'] ?? '') === 'health') {
        crown_smtp_authenticate($mail, false);
        relay_response(200,['status'=>'smtp_authenticated','delivery_tested'=>false,'email_only_supported'=>true,'email_only_enabled'=>($cfg['email_only_enabled']??false)===true]);
    }
} catch (Throwable $e) { relay_response(503,['status'=>'smtp_unavailable']); }
if (($p['action'] ?? '') !== 'report') relay_response(400,['status'=>'invalid_action']);
$date = $p['report_date'] ?? '';
if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)) relay_response(400,['status'=>'invalid_date']);
$tz = new DateTimeZone('Asia/Kolkata'); $today = new DateTimeImmutable('today',$tz);
$dt = DateTimeImmutable::createFromFormat('!Y-m-d',$date,$tz);
if (!$dt || $dt->format('Y-m-d')!==$date || $dt>$today || $dt<$today->modify('-7 days')) relay_response(400,['status'=>'invalid_date']);
$format=$p['report_format']??'pdf';
if(!in_array($format,['pdf','email_only'],true))relay_response(400,['status'=>'invalid_report_format']);
$emailOnly=$format==='email_only';
if($emailOnly&&($cfg['email_only_enabled']??false)!==true)relay_response(503,['status'=>'email_only_disabled']);
$html=$p['html']??null; $plain=$p['plain']??null; $b64=$p['pdf_base64']??($emailOnly?'':null);
if (!is_string($html)||!is_string($plain)||!is_string($b64)||strlen($html)>250000||strlen($plain)>100000||strlen($b64)>8*1024*1024||trim($html)===''||($emailOnly&&(trim($plain)===''||!mb_check_encoding($html,'UTF-8')||!mb_check_encoding($plain,'UTF-8')))) relay_response(400,['status'=>'invalid_content']);
$pdf=base64_decode($b64,true);
if ($pdf===false||($emailOnly?$pdf!=='':!str_starts_with($pdf,'%PDF-'))||strlen($pdf)>6*1024*1024) relay_response(400,['status'=>'invalid_pdf']);
// For body-only messages, only operator-provisioned local logo files are used.
$logos=[];
if($emailOnly){
    foreach(['CROWNSTUN_LOGO'=>['crownstun-logo.jpg','crownstun-logo','Crownstun Strategy Group',235],'CLIENT_LOGO'=>['swastha-logo.jpg','swastha-logo','Swastha Learning Clinic',130]] as $marker=>[$filename,$cid,$alt,$width]){
        $pathLogo=dirname(__DIR__).'/crownstun-report-brand/'.$filename;
        if(!str_contains($html,'[['.$marker.']]')||!is_readable($pathLogo)||is_link($pathLogo)||filesize($pathLogo)>100000)relay_response(503,['status'=>'email_brand_not_ready']);
        $bytes=file_get_contents($pathLogo);$info=is_string($bytes)?@getimagesizefromstring($bytes):false;
        if(!$info||$info['mime']!=='image/jpeg')relay_response(503,['status'=>'email_brand_not_ready']);
        $logos[$cid]=$bytes;
        $html=str_replace('[['.$marker.']]','<img src="cid:'.$cid.'" width="'.$width.'" alt="'.$alt.'" style="display:block;max-width:100%;height:auto">',$html);
        $plain=str_replace('[['.$marker.']]',$alt,$plain);
    }
    $p['html']=$html;$p['plain']=$plain;$p['pdf_base64']='';
}
$dir=dirname(__DIR__).'/crownstun-report-relay-state';
if ((!is_dir($dir)&&!mkdir($dir,0700,true))||!is_writable($dir)) relay_response(503,['status'=>'state_unavailable']);
$lock=fopen($dir.'/'.$date.'.lock','c');
if (!$lock || !flock($lock, LOCK_EX|LOCK_NB)) relay_response(409,['status'=>'busy']);
$path=$dir.'/'.$date.'.json';
$digest=hash('sha256',$date."\0".$html."\0".$plain."\0".$pdf.($emailOnly?"\0".hash('sha256',implode('',array_values($logos))):''));
try {
    $state=is_file($path)?json_decode((string)file_get_contents($path),true,16,JSON_THROW_ON_ERROR):['digest'=>$digest,'recipients'=>[]];
    if (!is_array($state)||!isset($state['digest'],$state['recipients'])||!is_array($state['recipients'])) relay_response(409,['status'=>'review_required']);
    if (!hash_equals($state['digest'],$digest)) relay_response(409,['status'=>'different_report_already_registered']);
    // Existing report dates retain their original recipient set. New dates may use the portal.
    $bridge=false;$mc=[];$d=null;
    $mp=dirname(__DIR__).'/crownstun-marketing-config.php';
    if(is_readable($mp)){
        $mc=require $mp;
        if(!is_array($mc))throw new RuntimeException('Invalid marketing config');
        $from=$mc['portal_recipients_from']??null;
        if(is_string($from)&&$date >= $from && ($mc['legacy_archive_enabled']??false)===true){
            // Never add a new address to an already registered legacy report.
            $bridge=!is_file($path)||($state['recipient_mode']??'')==='portal';
        }
    }
    if($bridge){
        require_once __DIR__.'/bootstrap.php';
        if(!defined('CROWNSTUN_MARKETING_INTERNAL'))define('CROWNSTUN_MARKETING_INTERNAL',true);
        require_once __DIR__.'/marketing-report-core.php';
        $d=db();$c=mk_bound_client($d,$mc['legacy_binding']??[]);
        $active=mk_bridge_recipients($d,$c);
        if(isset($state['recipient_mode'])){
            if($state['recipient_mode']!=='portal'||!isset($state['recipient_snapshot'])||$state['recipient_snapshot']!==$active)
                relay_response(409,['status'=>'recipient_list_changed_review_required']);
        }else{
            $state['recipient_mode']='portal';$state['recipient_snapshot']=$active;
            relay_state_write($path,$state);
        }
        $recipients=$active;
    }elseif(($state['recipient_mode']??'')==='portal'){
        relay_response(409,['status'=>'portal_recipient_mode_changed_review_required']);
    }
    foreach ($recipients as $recipient) {
        if($bridge && !in_array($recipient,mk_bridge_recipients($d,mk_bound_client($d,$mc['legacy_binding']??[])),true))
            relay_response(409,['status'=>'recipient_list_changed_review_required']);
        $rid=hash('sha256',strtolower($recipient)); $status=$state['recipients'][$rid]??'new';
        if ($status==='accepted') continue;
        if ($status!=='new') relay_response(409,['status'=>'review_required']);
        $state['recipients'][$rid]='sending'; relay_state_write($path,$state);
        $mix='crownmix'.bin2hex(random_bytes(16)); $alt='crownalt'.bin2hex(random_bytes(16));
        $enc=static fn(string $s):string=>rtrim(chunk_split(base64_encode($s),76,"\r\n"));
        $subject='Swastha Learning Clinic | Daily Meta Ads Dashboard | '.$dt->format('d F Y');
        $name='Swastha_Daily_Dashboard_'.$date.'_Crownstun.pdf';
        if($emailOnly){
            $rel='crownrel'.bin2hex(random_bytes(16));
            $headers=['From: Crownstun Strategy Group <support@crownstun.com>','Reply-To: support@crownstun.com','To: <'.$recipient.'>','Subject: =?UTF-8?B?'.base64_encode($subject).'?=','Date: '.gmdate('D, d M Y H:i:s').' +0000','Message-ID: <swastha-report-'.$date.'-'.substr($rid,0,16).'@crownstun.com>','MIME-Version: 1.0','Content-Type: multipart/alternative; boundary="'.$alt.'"'];
            $message=implode("\r\n",$headers)."\r\n\r\n--".$alt."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($plain)."\r\n--".$alt."\r\nContent-Type: multipart/related; boundary=\"".$rel."\"\r\n\r\n--".$rel."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($html)."\r\n";
            foreach($logos as $cid=>$bytes)$message.="--".$rel."\r\nContent-Type: image/jpeg\r\nContent-ID: <".$cid.">\r\nContent-Disposition: inline\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($bytes)."\r\n";
            $message.="--".$rel."--\r\n--".$alt."--";
        }else{
        $headers=['From: Crownstun Strategy Group <support@crownstun.com>','Reply-To: support@crownstun.com','To: <'.$recipient.'>','Subject: =?UTF-8?B?'.base64_encode($subject).'?=','Date: '.gmdate('D, d M Y H:i:s').' +0000','Message-ID: <swastha-report-'.$date.'-'.substr($rid,0,16).'@crownstun.com>','MIME-Version: 1.0','Content-Type: multipart/mixed; boundary="'.$mix.'"'];
        $message=implode("\r\n",$headers)."\r\n\r\n--".$mix."\r\nContent-Type: multipart/alternative; boundary=\"".$alt."\"\r\n\r\n--".$alt."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($plain)."\r\n--".$alt."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($html)."\r\n--".$alt."--\r\n--".$mix."\r\nContent-Type: application/pdf; name=\"".$name."\"\r\nContent-Disposition: attachment; filename=\"".$name."\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($pdf)."\r\n--".$mix."--";
        }
        try { crown_smtp_authenticate($mail,false,['recipient'=>$recipient,'message'=>$message]); }
        catch (Throwable $e) { $state['recipients'][$rid]='review'; relay_state_write($path,$state); relay_response(409,['status'=>'review_required']); }
        $state['recipients'][$rid]='accepted'; relay_state_write($path,$state);
    }
    // Optional archive AFTER existing SMTP acceptance. Archiving never sends or changes legacy delivery.
    $archive='disabled';
    try {
        $mp=dirname(__DIR__).'/crownstun-marketing-config.php';
        if(is_readable($mp)){
            require_once __DIR__.'/bootstrap.php';
            if(!defined('CROWNSTUN_MARKETING_INTERNAL'))define('CROWNSTUN_MARKETING_INTERNAL',true);
            require_once __DIR__.'/marketing-report-core.php';
            $mc=mk_report_config();
            if(($mc['legacy_archive_enabled']??false)===true){
                mk_archive_legacy(db(),$mc['legacy_binding']??[],$p,$recipients,$emailOnly);
                $archive='archived';
            }
        }
    }catch(Throwable $e){$archive='review';}
    relay_response(200,['status'=>'accepted','recipient_count'=>count($recipients),'report_date'=>$date,'portal_archive'=>$archive,'report_format'=>$format]);
} catch (Throwable $e) { relay_response(409,['status'=>'review_required']); }
finally { flock($lock,LOCK_UN); fclose($lock); }
