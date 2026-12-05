<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function crown_mail_config():array{
 $p=dirname(__DIR__).'/crownstun-mail-config.php';
 if(!is_file($p)||!is_readable($p))throw new DomainException('Private mail configuration not readable. Check the file above public_html.');
 try{$c=require $p;}catch(Throwable $e){throw new DomainException('Private mail configuration could not be loaded. Check PHP syntax.');}
 if(!is_array($c)||!in_array($c['host']??null,['smtp.zoho.in','smtppro.zoho.in'],true)||(string)($c['port']??'')!=='465'||($c['encryption']??'')!=='ssl')throw new DomainException('Use the Zoho India SMTP hostname, SSL and port 465.');
 foreach(['username','password','from_email','from_name','reply_to'] as $k){if(!is_string($c[$k]??null)||trim($c[$k])===''||str_starts_with($c[$k],'PASTE_'))throw new DomainException('Complete the private mail configuration.');}
 foreach(['username','from_email','reply_to'] as $k){if(strtolower($c[$k])!=='support@crownstun.com')throw new DomainException('Use the confirmed Crownstun support address.');}
 return $c;
}
function crown_smtp_reply($socket):array{
 $code=null;$lines=[];for($i=0;$i<60;$i++){
 $line=fgets($socket,4096);if($line===false)throw new DomainException('SMTP connection closed or timed out.');
 if(!preg_match('/^([0-9]{3})([ -])(.*)\r?\n$/D',$line,$m))throw new DomainException('Unexpected SMTP server reply.');
 $current=(int)$m[1];if($code!==null&&$code!==$current)throw new DomainException('Unexpected SMTP reply sequence.');$code=$current;$lines[]=trim($m[3]);if($m[2]===' ')return [$code,$lines];}
 throw new DomainException('SMTP reply exceeded safe limit.');
}
function crown_smtp_command($socket,string $command,array $expected,string $failure):array{
 $data=$command."\r\n";$offset=0;while($offset<strlen($data)){$n=fwrite($socket,substr($data,$offset));if($n===false||$n===0)throw new DomainException('SMTP connection interrupted.');$offset+=$n;}
 [$code,$lines]=crown_smtp_reply($socket);if(!in_array($code,$expected,true))throw new DomainException($failure.' (SMTP '.$code.').');return $lines;
}
function crown_smtp_authenticate(array $c,bool $sendTest=false,?array $delivery=null):void{
 if(!extension_loaded('openssl'))throw new DomainException('PHP OpenSSL is unavailable.');
 $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$c['host'],'SNI_enabled'=>true,'allow_self_signed'=>false]]);
 $socket=@stream_socket_client('tls://'.$c['host'].':465',$errno,$errstr,12,STREAM_CLIENT_CONNECT,$ctx);
 if(!$socket)throw new DomainException('Could not establish verified TLS connection to Zoho port 465. Check outbound SMTP access and hostname.');
 stream_set_timeout($socket,10);
 try{
 [$code,$lines]=crown_smtp_reply($socket);if($code!==220)throw new DomainException('Zoho SMTP greeting rejected (SMTP '.$code.').');
 $caps=crown_smtp_command($socket,'EHLO orders.crownstun.com',[250],'SMTP greeting failed');
 $methods=[];foreach($caps as $cap){if(preg_match('/^AUTH(?:[ =])(.+)$/i',$cap,$m))$methods=array_merge($methods,preg_split('/\s+/',strtoupper(trim($m[1]))));}
 if(in_array('LOGIN',$methods,true)){
 crown_smtp_command($socket,'AUTH LOGIN',[334],'SMTP authentication unavailable');
 crown_smtp_command($socket,base64_encode($c['username']),[334],'SMTP username rejected');
 crown_smtp_command($socket,base64_encode($c['password']),[235],'Zoho rejected authentication. Check app password and SMTP plan access');
 }elseif(in_array('PLAIN',$methods,true)){
 crown_smtp_command($socket,'AUTH PLAIN '.base64_encode("\0".$c['username']."\0".$c['password']),[235],'Zoho rejected authentication. Check app password and SMTP plan access');
 }else throw new DomainException('Zoho did not advertise supported SMTP password authentication.');
 if($delivery!==null){
 crown_smtp_command($socket,'MAIL FROM:<support@crownstun.com>',[250],'Sender rejected');
 crown_smtp_command($socket,'RCPT TO:<'.$delivery['recipient'].'>',[250,251],'Recipient rejected');
 crown_smtp_command($socket,'DATA',[354],'Message submission rejected');
 crown_smtp_command($socket,$delivery['message']."\r\n.",[250],'Message acceptance uncertain');
 }
 if($sendTest){
 crown_smtp_command($socket,'MAIL FROM:<support@crownstun.com>',[250],'Sender rejected');
 crown_smtp_command($socket,'RCPT TO:<support@crownstun.com>',[250,251],'Recipient rejected');
 crown_smtp_command($socket,'DATA',[354],'Message submission rejected');
 $id=bin2hex(random_bytes(16));
 $message=implode("\r\n",['From: Crownstun Support <support@crownstun.com>','To: support@crownstun.com','Subject: Crownstun SMTP delivery test','Date: '.gmdate('D, d M Y H:i:s').' +0000','Message-ID: <'.$id.'@crownstun.com>','MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8','Content-Transfer-Encoding: 7bit','','This is an administrator-requested SMTP delivery test.','No customer information, payment request or receipt is included.','']);
 crown_smtp_command($socket,$message."\r\n.",[250],'Message acceptance failed');
 }
 try{crown_smtp_command($socket,'QUIT',[221],'SMTP disconnect failed');}catch(Throwable $ignored){}
 }finally{fclose($socket);}
}
function crown_mail_test(bool $sendTest=false):void{
 if(empty($_SESSION['admin']))throw new DomainException('Sign in required.');
 if(time()-(int)($_SESSION['mail_last_test']??0)<30)throw new DomainException('Please allow 30 seconds between email tests.');
 $_SESSION['mail_last_test']=time();$r=['ok'=>false,'at'=>gmdate('Y-m-d H:i:s').' UTC'];
 try{$c=crown_mail_config();$r['host']=$c['host'];crown_smtp_authenticate($c,$sendTest);$r['ok']=true;$r['message']=$sendTest?'Zoho accepted the test email to support@crownstun.com. Check inbox and spam to confirm delivery.':'Zoho SMTP authentication succeeded. No email was sent.';}
 catch(Throwable $e){$r['message']=$e instanceof DomainException?$e->getMessage():'SMTP test unavailable. Check server configuration.';}
 $_SESSION['mail_test_result']=$r;header('Location: admin.php#mail');exit;
}

function crown_smtp_deliver(array $c,string $recipient,string $subject,string $body,?string $pdf,string $id):void{
 if(($c['enabled']??false)!==true||!filter_var($recipient,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$recipient.$subject.$id)||!preg_match('/^[a-zA-Z0-9.@-]+$/D',$id))throw new DomainException('Email delivery unavailable.');
 $headers=['From: Crownstun Support <support@crownstun.com>','Reply-To: support@crownstun.com','To: <'.$recipient.'>','Subject: =?UTF-8?B?'.base64_encode($subject).'?=','Date: '.gmdate('D, d M Y H:i:s').' +0000','Message-ID: <'.$id.'>','MIME-Version: 1.0'];
 $encoded=rtrim(chunk_split(base64_encode($body),76,"\r\n"));
 if($pdf===null){$headers[]='Content-Type: text/plain; charset=UTF-8';$headers[]='Content-Transfer-Encoding: base64';$message=implode("\r\n",$headers)."\r\n\r\n".$encoded;}
 else{$boundary='crown'.bin2hex(random_bytes(16));$headers[]='Content-Type: multipart/mixed; boundary="'.$boundary.'"';$message=implode("\r\n",$headers)."\r\n\r\n--".$boundary."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$encoded."\r\n--".$boundary."\r\nContent-Type: application/pdf; name=\"crownstun-receipt.pdf\"\r\nContent-Disposition: attachment; filename=\"crownstun-receipt.pdf\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".rtrim(chunk_split(base64_encode($pdf),76,"\r\n"))."\r\n--".$boundary."--";}
 crown_smtp_authenticate($c,false,['recipient'=>$recipient,'message'=>$message]);
}
