<?php
declare(strict_types=1);
if(!defined('CROWNSTUN_MARKETING_INTERNAL')){http_response_code(403);exit;}

// The sender key and client mapping are private server configuration, never browser settings.
function mk_report_config():array{
 $p=dirname(__DIR__).'/crownstun-marketing-config.php';
 if(!is_readable($p))return [];
 $v=require $p;
 return is_array($v)?$v:[];
}
function mk_bound_client(PDO $db,array $binding,bool $lock=false):array{
 $id=$binding['client_id']??null;$account=$binding['meta_account_id']??null;
 if(!is_int($id)||$id<1||!is_string($account)||!preg_match('/^[0-9]{5,32}$/D',$account))throw new DomainException('invalid_binding');
 $q=$db->prepare('SELECT * FROM marketing_clients WHERE id=? AND meta_account_id=? AND archived=0'.($lock?' FOR UPDATE':''));
 $q->execute([$id,$account]);$c=$q->fetch();
 if(!$c)throw new DomainException('client_not_bound');
 return $c;
}
function mk_report_input(array $p,array $c):array{
 $date=$p['report_date']??null;$kind=$p['report_kind']??'daily';
 if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!in_array($kind,['daily','final'],true))throw new DomainException('invalid_period');
 $tz=new DateTimeZone($c['report_timezone']);$today=new DateTimeImmutable('today',$tz);
 $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date,$tz);
 if(!$dt||$dt->format('Y-m-d')!==$date||$dt>$today||$dt<$today->modify('-7 days'))throw new DomainException('invalid_date');
 $html=$p['html']??null;$plain=$p['plain']??null;$encoded=$p['pdf_base64']??null;
 if(!is_string($html)||!is_string($plain)||!is_string($encoded)||!mb_check_encoding($html,'UTF-8')||!mb_check_encoding($plain,'UTF-8')||trim($html)===''||trim($plain)===''||strlen($html)>250000||strlen($plain)>100000||strlen($encoded)>8*1024*1024)throw new DomainException('invalid_body');
 // No rendering of submitted HTML in the portal. The producer must generate email-safe content.
 $pdf=base64_decode($encoded,true);
 if($pdf===false||!str_starts_with($pdf,'%PDF-')||strlen($pdf)>6*1024*1024)throw new DomainException('invalid_pdf');
 $metrics=null;
 if(isset($p['metrics'])){
  $m=$p['metrics'];if(!is_array($m))throw new DomainException('invalid_metrics');
  $metrics=[];
  foreach(['spend_inr','impressions','reach','clicks','conversations','cpm_inr','frequency','budget_inr'] as $k){
   if(!array_key_exists($k,$m)||$m[$k]===null){$metrics[$k]=null;continue;}
   $v=$m[$k];if((!is_int($v)&&!is_float($v))||!is_finite((float)$v)||$v<0||$v>1e12)throw new DomainException('invalid_metrics');
   if(in_array($k,['impressions','reach','clicks','conversations'],true)&&floor((float)$v)!==(float)$v)throw new DomainException('invalid_count');
   $metrics[$k]=$v;
  }
  $metrics=json_encode($metrics,JSON_THROW_ON_ERROR);
 }
 $subject=$c['name'].' | '.($kind==='final'?'Final Campaign Performance Report':'Daily Marketing Dashboard').' | '.$dt->format('d F Y');
 if(preg_match('/[\r\n]/',$subject)||mb_strlen($subject)>255)throw new DomainException('invalid_subject');
 $digest=hash('sha256',$date."\0".$kind."\0".$html."\0".$plain."\0".$pdf."\0".($metrics??''));
 return compact('date','kind','html','plain','pdf','metrics','subject','digest');
}
function mk_enqueue(PDO $db,array $binding,array $p,string $source='signed_worker',?string $observedState=null):array{
 if(!in_array($source,['signed_worker','native_worker'],true)||($source==='native_worker'&&!in_array($observedState,['active','unknown','stopped'],true)))throw new DomainException('invalid_source');
 $db->beginTransaction();
 try{
  $c=mk_bound_client($db,$binding,true);$x=mk_report_input($p,$c);
  $q=$db->prepare('SELECT id,digest,source FROM marketing_reports WHERE client_id=? AND report_date=?');
  $q->execute([$c['id'],$x['date']]);$prev=$q->fetch();
  if($prev){
   if($prev['source']!==$source||!hash_equals($prev['digest'],$x['digest']))throw new DomainException('date_already_registered');
   $db->commit();return ['status'=>'already_queued','report_id'=>(int)$prev['id']];
  }
  if(!$c['reporting_requested']||($x['kind']==='final'&&!$c['final_report_requested']))throw new DomainException('reporting_disabled');
  $q=$db->prepare('SELECT id,email FROM marketing_recipients WHERE client_id=? AND active=1 ORDER BY id FOR UPDATE');$q->execute([$c['id']]);$recipients=$q->fetchAll();
  if(!$recipients)throw new DomainException('no_active_recipients');
  // Explicit operator-managed mode; never accept portal work for a legacy-owned client accidentally.
  if(($binding['delivery_enabled']??false)!==true)throw new DomainException('delivery_not_enabled');
  $q=$db->prepare("INSERT INTO marketing_reports(client_id,report_date,report_kind,source,digest,subject,plain_body,html_body,pdf,metrics_json) VALUES(?,?,?,?,?,?,?,?,?,?)");
  $q->execute([$c['id'],$x['date'],$x['kind'],$source,$x['digest'],$x['subject'],$x['plain'],$x['html'],$x['pdf'],$x['metrics']]);
  $id=(int)$db->lastInsertId();
  $q=$db->prepare('INSERT INTO marketing_deliveries(report_id,recipient_id,email) VALUES(?,?,?)');
  foreach($recipients as $r){if(!filter_var($r['email'],FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$r['email']))throw new DomainException('invalid_recipient');$q->execute([$id,$r['id'],$r['email']]);}
  if($source==='native_worker'){
   // Record episode state in the same transaction as the queued report.
   if($x['kind']==='final'||$observedState==='active'){
    $open=$x['kind']==='final'?0:1;
    $db->prepare('INSERT INTO marketing_native_episode(client_id,episode_open,last_report_id,updated_at) VALUES(?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE episode_open=VALUES(episode_open),last_report_id=VALUES(last_report_id),updated_at=UTC_TIMESTAMP()')->execute([$c['id'],$open,$id]);
   }
  }
  $db->commit();return ['status'=>'queued','report_id'=>$id,'recipient_count'=>count($recipients)];
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
// Optional copy of the existing relay's accepted report; never queues or changes recipients.
function mk_archive_legacy(PDO $db,array $binding,array $p,array $recipients):void{
 $db->beginTransaction();
 try{
  $c=mk_bound_client($db,$binding,true);$x=mk_report_input($p,$c);
  $q=$db->prepare('SELECT id,source,digest FROM marketing_reports WHERE client_id=? AND report_date=?');
  $q->execute([$c['id'],$x['date']]);$old=$q->fetch();
  if($old){if($old['source']!=='legacy_relay'||!hash_equals($old['digest'],$x['digest']))throw new DomainException('date_already_registered');$db->commit();return;}
  $q=$db->prepare("INSERT INTO marketing_reports(client_id,report_date,report_kind,source,digest,subject,plain_body,html_body,pdf,metrics_json) VALUES(?,?,?,'legacy_relay',?,?,?,?,?,?)");
  $q->execute([$c['id'],$x['date'],$x['kind'],$x['digest'],$x['subject'],$x['plain'],$x['html'],$x['pdf'],$x['metrics']]);
  $id=(int)$db->lastInsertId();$q=$db->prepare("INSERT INTO marketing_deliveries(report_id,email,status) VALUES(?,?,'accepted')");
  foreach($recipients as $r)$q->execute([$id,$r]);
  $db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function mk_mime(array $r,string $recipient):string{
 if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$recipient.$r['subject']))throw new DomainException('invalid_mail');
 $mix='crownmix'.bin2hex(random_bytes(16));$alt='crownalt'.bin2hex(random_bytes(16));
 $enc=static fn(string $s):string=>rtrim(chunk_split(base64_encode($s),76,"\r\n"));
 $name='Crownstun_Marketing_'.$r['report_date'].'.pdf';
 $headers=['From: Crownstun Strategy Group <support@crownstun.com>','Reply-To: support@crownstun.com','To: <'.$recipient.'>','Subject: =?UTF-8?B?'.base64_encode($r['subject']).'?=','Date: '.gmdate('D, d M Y H:i:s').' +0000','Message-ID: <marketing-'.$r['id'].'-'.substr(hash('sha256',strtolower($recipient)),0,20).'@crownstun.com>','MIME-Version: 1.0','Content-Type: multipart/mixed; boundary="'.$mix.'"'];
 return implode("\r\n",$headers)."\r\n\r\n--".$mix."\r\nContent-Type: multipart/alternative; boundary=\"".$alt."\"\r\n\r\n--".$alt."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($r['plain_body'])."\r\n--".$alt."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($r['html_body'])."\r\n--".$alt."--\r\n--".$mix."\r\nContent-Type: application/pdf; name=\"".$name."\"\r\nContent-Disposition: attachment; filename=\"".$name."\"\r\nContent-Transfer-Encoding: base64\r\n\r\n".$enc($r['pdf'])."\r\n--".$mix."--";
}

function mk_legacy_blocks(array $cfg,int $clientId):bool{
 if((int)($cfg['legacy_binding']['client_id']??0)!==$clientId)return false;
 if(($cfg['legacy_archive_enabled']??false)===true)return true;
 $p=dirname(__DIR__).'/crownstun-report-relay-config.php';
 if(!is_readable($p))return true;
 try{$legacy=require $p;return !is_array($legacy)||($legacy['enabled']??null)!==false;}catch(Throwable $e){return true;}
}

function mk_bridge_recipients(PDO $db,array $client):array{
 if(!$client['reporting_requested'])throw new DomainException('reporting_disabled');
 $q=$db->prepare('SELECT email FROM marketing_recipients WHERE client_id=? AND active=1 ORDER BY email');$q->execute([$client['id']]);
 $addresses=$q->fetchAll(PDO::FETCH_COLUMN);
 // Temporary synchronous relay safety ceiling, not a register limit. Never silently omit addresses.
 if(!$addresses||count($addresses)>10)throw new DomainException('bridge_recipient_count_requires_review');
 foreach($addresses as $email)if(!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$email))throw new DomainException('invalid_recipient');
 return $addresses;
}

function mk_native_binding(array $cfg,int $clientId,string $account,string $date):?array{
 $b=$cfg['native_clients'][$clientId]??null;
 if(!is_array($b)||($b['delivery_enabled']??false)!==true||($b['client_id']??null)!==$clientId||($b['meta_account_id']??null)!==$account||!is_string($b['from']??null)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$b['from'])||$date<$b['from']||mk_legacy_blocks($cfg,$clientId))return null;
 foreach(($cfg['producers']??[]) as $other)if(($other['delivery_enabled']??false)===true&&(int)($other['client_id']??0)===$clientId)return null;
 return $b;
}
