<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
// Only fixed labels and numeric codes may be printed, never raw provider responses.
final class MsMetaRequestException extends RuntimeException {}
function ms_meta_error(int $http,int $curlError,mixed $decoded):MsMetaRequestException{
 $message='HTTP '.$http;
 if($curlError!==0)$message.='; cURL error '.$curlError;
 $error=is_array($decoded)&&is_array($decoded['error']??null)?$decoded['error']:[];
 foreach(['code','error_subcode'] as $field){
  $v=$error[$field]??null;
  if(is_int($v)||is_string($v)&&preg_match('/^[0-9]{1,10}$/D',$v))$message.='; Meta '.$field.' '.$v;
 }
 return new MsMetaRequestException($message);
}
function ms_meta_get(string $version,string $path,array $params,string $token):array{
 if(!preg_match('/^v[0-9]{1,2}\.0$/D',$version)||!preg_match('~^act_[0-9]{5,32}(?:/(?:campaigns|adsets|ads|insights))?$~D',$path)||preg_match('/[\r\n]/',$token)||$token==='')throw new DomainException('Invalid API configuration.');
 $url='https://graph.facebook.com/'.$version.'/'.$path.'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
 if(!function_exists('curl_init')||!function_exists('curl_exec')||!function_exists('curl_setopt_array'))throw new MsMetaRequestException('PHP cURL extension unavailable.');
 $ch=curl_init($url);if($ch===false)throw new MsMetaRequestException('Unable to initialize cURL.');
 $options=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json']];
 // Fixed HTTPS host, no redirects. Explicitly restrict protocols where supported.
 if(defined('CURLOPT_PROTOCOLS_STR'))$options[constant('CURLOPT_PROTOCOLS_STR')]='HTTPS';
 elseif(defined('CURLOPT_PROTOCOLS')&&defined('CURLPROTO_HTTPS'))$options[constant('CURLOPT_PROTOCOLS')]=constant('CURLPROTO_HTTPS');
 try{
  if(!curl_setopt_array($ch,$options))throw new MsMetaRequestException('Unable to configure secure cURL request.');
  $body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$errno=curl_errno($ch);
 }finally{curl_close($ch);}
 if(!is_string($body)||strlen($body)>8*1024*1024)throw ms_meta_error($code,$errno,null);
 $v=json_decode($body,true,32);
 if($code!==200||$errno!==0||!is_array($v)||isset($v['error']))throw ms_meta_error($code,$errno,$v);
 return $v;
}
function ms_meta_pages(callable $get,string $path,array $params):array{
 $all=[];$after=null;$seen=[];
 for($i=0;$i<20;$i++){
  $p=$params;if($after!==null)$p['after']=$after;$v=$get($path,$p);
  if(!isset($v['data'])||!is_array($v['data']))throw new RuntimeException('Missing data.');
  foreach($v['data'] as $r){if(!is_array($r))throw new RuntimeException('Invalid data row.');$all[]=$r;}
  // Never follow external pagination URLs or expose their credentials.
  if(empty($v['paging']['next']))return $all;
  $after=$v['paging']['cursors']['after']??null;
  if(!is_string($after)||strlen($after)>4096||isset($seen[$after]))throw new RuntimeException('Invalid pagination.');
  $seen[$after]=true;
 }
 throw new RuntimeException('Pagination limit reached; previous snapshots retained.');
}
function ms_meta_num(mixed $v,bool $decimal=false):?string{
 if($v===null)return null;if(!is_int($v)&&!is_float($v)&&!is_string($v))throw new RuntimeException('Invalid metric.');
 $v=(string)$v;if(!preg_match($decimal?'/^[0-9]{1,14}(?:\.[0-9]{1,4})?$/D':'/^[0-9]{1,18}$/D',$v))throw new RuntimeException('Invalid metric.');
 return $v;
}
function ms_meta_apply(PDO $d,array $account,array $meta,array $objects,array $insights):void{
 $currency=$meta['currency']??null;$zone=$meta['timezone_name']??null;
 if(!is_string($currency)||!preg_match('/^[A-Z]{3}$/D',$currency)||!is_string($zone)||!in_array($zone,DateTimeZone::listIdentifiers(),true))throw new RuntimeException('Unverified account currency or timezone.');
 if((string)($meta['account_id']??'')!==$account['external_id'])throw new RuntimeException('Account identity mismatch.');
 $d->beginTransaction();
 try{
  $q=$d->prepare('SELECT a.id FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.id=? AND a.client_id=? AND a.provider=? AND a.external_id=? AND a.sync_requested=1 AND c.archived=0 FOR UPDATE');$q->execute([$account['id'],$account['client_id'],'meta',$account['external_id']]);if(!$q->fetchColumn())throw new DomainException('Account disabled or remapped.');
  $old=$d->prepare('SELECT configured_status,effective_status,attributes_json FROM marketing_provider_objects WHERE account_id=? AND object_type=? AND external_id=?');
  $put=$d->prepare('INSERT INTO marketing_provider_objects(account_id,object_type,external_id,name,parent_id,configured_status,effective_status,attributes_json,first_seen_at,last_seen_at) VALUES(?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE name=VALUES(name),parent_id=VALUES(parent_id),configured_status=VALUES(configured_status),effective_status=VALUES(effective_status),attributes_json=VALUES(attributes_json),last_seen_at=UTC_TIMESTAMP()');
  $event=$d->prepare('INSERT INTO marketing_sync_events(account_id,event_type,object_type,external_id,detail,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())');
  foreach($objects as $type=>$rows){
   if(!in_array($type,['campaign','adset','ad'],true))throw new RuntimeException('Invalid object type.');
   foreach($rows as $r){
    $external=(string)($r['id']??'');if(!preg_match('/^[0-9]{5,32}$/D',$external))throw new RuntimeException('Invalid provider object.');
    $name=ms_text($r['name']??'',255,true);$parent=$type==='ad'?($r['adset_id']??null):($type==='adset'?($r['campaign_id']??null):null);
    if($parent!==null&&!preg_match('/^[0-9]{5,32}$/D',(string)$parent))throw new RuntimeException('Invalid parent.');
    $configured=isset($r['status'])?ms_text($r['status'],40):null;$effective=isset($r['effective_status'])?ms_text($r['effective_status'],40):null;
    $attrs=[];foreach(['daily_budget','lifetime_budget','objective','start_time','end_time','created_time','campaign_id'] as $k)if(isset($r[$k]))$attrs[$k]=ms_text((string)$r[$k],180);
    $json=json_encode($attrs,JSON_THROW_ON_ERROR);
    $old->execute([$account['id'],$type,$external]);$prev=$old->fetch();
    $put->execute([$account['id'],$type,$external,$name,$parent,$configured,$effective,$json]);
    if(!$prev)$event->execute([$account['id'],'discovered',$type,$external,'First observed in Crownstun']);
    elseif($prev['configured_status']!==$configured||$prev['effective_status']!==$effective||$prev['attributes_json']!==$json)$event->execute([$account['id'],'changed',$type,$external,'Status or attributes changed']);
   }
  }
  $put=$d->prepare('INSERT INTO marketing_account_insights(account_id,period_date,spend,impressions,reach,clicks,fetched_at) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE spend=VALUES(spend),impressions=VALUES(impressions),reach=VALUES(reach),clicks=VALUES(clicks),fetched_at=UTC_TIMESTAMP()');
  foreach($insights as $r){
   $date=ms_date($r['date_start']??'');if(!$date||($r['date_stop']??null)!==$date)throw new RuntimeException('Invalid daily insight period.');
   $put->execute([$account['id'],$date,ms_meta_num($r['spend']??null,true),ms_meta_num($r['impressions']??null),ms_meta_num($r['reach']??null),ms_meta_num($r['clicks']??null)]);
  }
  $d->prepare("UPDATE marketing_accounts SET sync_state='connected',last_sync_at=UTC_TIMESTAMP(),currency=?,account_timezone=? WHERE id=?")->execute([$currency,$zone,$account['id']]);
  $event->execute([$account['id'],'sync_success',null,null,'Read-only snapshot saved']);
  $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}


/** Store messaging actions separately so existing snapshot tables need no destructive migration. */
function ms_meta_message_table(PDO $d):void{
 try{$d->query('SELECT 1 FROM marketing_messaging_insights LIMIT 1');return;}catch(PDOException $e){if((string)$e->getCode()!=='42S02')throw $e;}
 $d->exec("CREATE TABLE IF NOT EXISTS marketing_messaging_insights (account_id BIGINT UNSIGNED NOT NULL,period_date DATE NOT NULL,messaging_conversations DECIMAL(18,4) NULL,messaging_cost DECIMAL(18,4) NULL,whatsapp_conversations DECIMAL(18,4) NULL,whatsapp_cost DECIMAL(18,4) NULL,fetched_at DATETIME NOT NULL,PRIMARY KEY(account_id,period_date),FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function ms_meta_message_action(mixed $items,bool $whatsapp=false):?string{
 if(!is_array($items))return null;
 $matches=[];
 foreach($items as $item){
  if(!is_array($item)||($item['action_type']??'')!=='onsite_conversion.messaging_conversation_started_7d')continue;
  if($whatsapp){
   $destination=strtolower(trim((string)($item['conversion_destination']??$item['action_destination']??'')));
   if(!in_array($destination,['whatsapp','whatsapp_business'],true))continue;
  }
  try{$n=ms_meta_num($item['value']??null,true);}catch(Throwable $e){return null;}
  if($n!==null)$matches[]=$n;
 }
 // Never add possibly overlapping attribution variants or infer zero from an omitted action.
 return count($matches)===1?$matches[0]:null;
}
/** Fallback: provider-observed conversations for ad sets configured exclusively for WhatsApp.
 * Never use the campaign name as evidence of destination. Costs use the same selected ad-set spend.
 * Current destination is configuration evidence, not a historical destination-change audit.
 */
function ms_meta_whatsapp_adsets(callable $get,string $base,array $range):array{
 $sets=ms_meta_pages($get,$base.'/adsets',['fields'=>'id,destination_type,optimization_goal','limit'=>100]);
 $eligible=[];foreach($sets as $s){$id=(string)($s['id']??'');if(preg_match('/^[0-9]{5,32}$/D',$id)&&strtoupper((string)($s['destination_type']??''))==='WHATSAPP'&&strtoupper((string)($s['optimization_goal']??''))==='CONVERSATIONS')$eligible[$id]=true;}
 if(!$eligible)return [];
 $params=['level'=>'adset','fields'=>'adset_id,date_start,date_stop,spend,actions','time_range'=>json_encode($range,JSON_THROW_ON_ERROR),'time_increment'=>1,'limit'=>100,'action_breakdowns'=>'action_type'];
 try{$rows=ms_meta_pages($get,$base.'/insights',$params);}catch(MsMetaRequestException $e){unset($params['action_breakdowns']);$rows=ms_meta_pages($get,$base.'/insights',$params);}
 $by=[];$seen=[];
 foreach($rows as $r){
  $id=(string)($r['adset_id']??'');$day=ms_date($r['date_start']??'');
  if(!$day||($r['date_stop']??null)!==$day||!isset($eligible[$id]))continue;
  if(!isset($by[$day]))$by[$day]=['count'=>0.0,'spend'=>0.0,'complete'=>true,'positive'=>false];
  if(isset($seen[$day][$id])){$by[$day]['complete']=false;continue;}$seen[$day][$id]=true;
  $n=ms_meta_message_action($r['actions']??null);$spend=ms_meta_num($r['spend']??null,true);
  // Do not turn a missing action into zero, including on a paid row.
  if($n===null||$spend===null){$by[$day]['complete']=false;continue;}
  $by[$day]['count']+=(float)$n;$by[$day]['spend']+=(float)$spend;$by[$day]['positive']=true;
 }
 $out=[];foreach($by as $day=>$v)if($v['complete']&&$v['positive'])$out[$day]=['count'=>number_format($v['count'],4,'.',''),'cost'=>$v['count']>0?number_format($v['spend']/$v['count'],4,'.',''):null];
 return $out;
}
function ms_meta_save_messages(PDO $d,array $a,array $baseRows,array $destinationRows,array $fallback=[]):void{
 ms_meta_message_table($d);
 $dest=[];foreach($destinationRows as $row){$day=$row['date_start']??'';if(is_string($day)&&($row['date_stop']??null)===$day)$dest[$day]=$row;}
 $d->beginTransaction();
 try{
  $q=$d->prepare("SELECT a.id FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.id=? AND a.client_id=? AND a.provider='meta' AND a.external_id=? AND a.sync_requested=1 AND c.archived=0 FOR UPDATE");
  $q->execute([$a['id'],$a['client_id'],$a['external_id']]);if(!$q->fetchColumn())throw new RuntimeException('Account mapping changed.');
  $put=$d->prepare("INSERT INTO marketing_messaging_insights(account_id,period_date,messaging_conversations,messaging_cost,whatsapp_conversations,whatsapp_cost,fetched_at) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE messaging_conversations=VALUES(messaging_conversations),messaging_cost=VALUES(messaging_cost),whatsapp_conversations=VALUES(whatsapp_conversations),whatsapp_cost=VALUES(whatsapp_cost),fetched_at=UTC_TIMESTAMP()");
  foreach($baseRows as $row){
   $day=ms_date($row['date_start']??'');if(!$day||($row['date_stop']??null)!==$day)continue;
   $count=ms_meta_message_action($row['actions']??null);$cost=ms_meta_message_action($row['cost_per_action_type']??null);
   if($count!==null&&(float)$count>0&&$cost===null&&isset($row['spend'])&&is_numeric($row['spend']))$cost=number_format((float)$row['spend']/(float)$count,4,'.','');
   $wa=ms_meta_message_action($dest[$day]['actions']??null,true);$waCost=ms_meta_message_action($dest[$day]['cost_per_action_type']??null,true);
   if($wa===null&&isset($fallback[$day])){$wa=$fallback[$day]['count'];$waCost=$fallback[$day]['cost'];}
   elseif($wa!==null&&$waCost===null&&isset($fallback[$day])&&(float)$wa===(float)$fallback[$day]['count'])$waCost=$fallback[$day]['cost'];
   $put->execute([$a['id'],$day,$count,$count!==null&&(float)$count>0?$cost:null,$wa,$wa!==null&&(float)$wa>0?$waCost:null]);
  }
  $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function ms_meta_sync_messages(PDO $d,array $a,callable $get,string $base,array $range):bool{
 try{
  $params=['level'=>'account','fields'=>'date_start,date_stop,spend,actions,cost_per_action_type','time_range'=>json_encode($range,JSON_THROW_ON_ERROR),'time_increment'=>1,'limit'=>100,'action_breakdowns'=>'action_type'];
  $rows=[];try{$rows=ms_meta_pages($get,$base.'/insights',$params);}catch(Throwable $e){$p=$params;unset($p['action_breakdowns']);try{$rows=ms_meta_pages($get,$base.'/insights',$p);}catch(Throwable $e){}}
  $destination=[];
  // WhatsApp-only totals must be explicitly identified by the provider; generic conversations are separate.
  foreach(['conversion_destination','action_destination'] as $field){
   try{$p=$params;$p['action_breakdowns']='action_type,'.$field;$candidate=ms_meta_pages($get,$base.'/insights',$p);
    foreach($candidate as $row)if(ms_meta_message_action($row['actions']??null,true)!==null){$destination=$candidate;break 2;}
   }catch(Throwable $e){}
  }
  $fallback=[];try{$fallback=ms_meta_whatsapp_adsets($get,$base,$range);}catch(Throwable $e){}
  // A failed account-level messaging query must not discard verified ad-set results.
  $known=[];foreach($rows as $row){if(is_string($row['date_start']??null))$known[$row['date_start']]=true;}
  foreach(array_keys($fallback) as $day)if(!isset($known[$day]))$rows[]=['date_start'=>$day,'date_stop'=>$day];
  if(!$rows)return false;
  ms_meta_save_messages($d,$a,$rows,$destination,$fallback);return true;
 }catch(Throwable $e){return false;}
}

/** On-demand account insights only. No campaign writes, no credential disclosure. */
function ms_meta_refresh_insights(PDO $d,int $client,int $accountId,?string $dataset=null):string{
 $q=$d->prepare("SELECT a.* FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.id=? AND a.client_id=? AND a.provider='meta' AND a.sync_requested=1 AND c.archived=0");
 $q->execute([$accountId,$client]);$a=$q->fetch();if(!$a)throw new DomainException('Enable sync for the selected Meta account in Connections first.');
 $path=dirname(__DIR__).'/crownstun-marketing-platforms.php';
 if(!is_readable($path))throw new DomainException('Private Meta platform configuration is not installed on the server.');
 $cfg=require $path;
 if(!is_array($cfg)||($cfg['enabled']??false)!==true)throw new DomainException('Server Meta synchronization is disabled.');
 $version=$cfg['meta_version']??null;$b=$cfg['meta_accounts'][$a['external_id']]??null;
 if(!is_string($version)||!is_array($b)||($b['client_id']??null)!==(int)$a['client_id']||!is_string($b['token']??null)||$b['token']==='')throw new DomainException('Selected account requires a valid private server credential binding.');
 if((int)$d->query("SELECT GET_LOCK('crownstun_meta_sync_v1',0)")->fetchColumn()!==1)return 'A synchronization is already running. Reload the dashboard after it completes.';
 try{
  $get=static fn(string $p,array $params):array=>ms_meta_get($version,$p,$params,$b['token']);$base='act_'.$a['external_id'];
  $meta=$get($base,['fields'=>'account_id,currency,timezone_name']);
  $zone=$meta['timezone_name']??null;
  if(!is_string($zone)||!in_array($zone,DateTimeZone::listIdentifiers(),true))throw new RuntimeException('Unverified timezone.');
  $now=new DateTimeImmutable('now',new DateTimeZone($zone));$range=['since'=>$now->modify('-7 days')->format('Y-m-d'),'until'=>$now->format('Y-m-d')];
  if((string)($meta['account_id']??'')!==(string)$a['external_id'])throw new DomainException('Meta account identity mismatch.');
  if($dataset==='discovery'){
   $objects=[];foreach(['campaign'=>['campaigns','id,name,status,effective_status,objective,daily_budget,lifetime_budget,created_time'],'adset'=>['adsets','id,name,status,effective_status,campaign_id,daily_budget,lifetime_budget,start_time,end_time,created_time'],'ad'=>['ads','id,name,status,effective_status,campaign_id,adset_id,created_time']] as $type=>[$edge,$fields])$objects[$type]=ms_meta_pages($get,$base.'/'.$edge,['fields'=>$fields,'limit'=>100]);
   ms_meta_apply($d,$a,$meta,$objects,[]);return 'Discovery: '.array_sum(array_map('count',$objects)).' provider objects saved.';
  }
  if($dataset!==null){
   require_once __DIR__.'/marketing-detail-sync.php';
   if(!array_key_exists($dataset,ms_detail_catalog()))throw new DomainException('Invalid data category.');
   $result=ms_detail_sync($d,$a,$get,$base,$now,false,$dataset);
   return ms_detail_catalog()[$dataset].': '.($result[$dataset]??'unavailable').'. Check data coverage for the observation date and missing fields.';
  }
  $insights=ms_meta_pages($get,$base.'/insights',['level'=>'account','fields'=>'date_start,date_stop,spend,impressions,reach,clicks','time_range'=>json_encode($range,JSON_THROW_ON_ERROR),'time_increment'=>1,'limit'=>100]);
  ms_meta_apply($d,$a,$meta,[],$insights);
  $messages=ms_meta_sync_messages($d,$a,$get,$base,$range);
  $traffic='unavailable';try{require_once __DIR__.'/marketing-detail-sync.php';$result=ms_detail_sync($d,$a,$get,$base,$now,false,'links');$traffic=$result['links']??'unavailable';}catch(Throwable $e){}
  return ($messages?'Messaging metrics synchronized. ':'Messaging metrics unavailable; check database permissions and Meta reporting access. '). 'Meta account insights synchronized. '.count($insights).' daily rows returned. Link traffic: '.$traffic.'. Missing dates remain unavailable; detailed datasets use the scheduled worker or individual refresh.';
 }catch(Throwable $e){
  $detail=$e instanceof MsMetaRequestException&&preg_match('/^HTTP [0-9]{1,3}(?:; (?:cURL error|Meta code|Meta error_subcode) [0-9]{1,10})*$/D',$e->getMessage())?$e->getMessage():'Provider access or data validation failed';
  $d->prepare("UPDATE marketing_accounts SET sync_state='error' WHERE id=? AND client_id=? AND sync_requested=1")->execute([$a['id'],$client]);
  $d->prepare("INSERT INTO marketing_sync_events(account_id,event_type,detail,created_at) VALUES(?,'sync_error',?,UTC_TIMESTAMP())")->execute([$a['id'],$detail.'; previous snapshots retained']);
  throw new DomainException('Meta refresh failed: '.$detail.'. Previous observations retained. Check Connections.');
 }finally{$d->query("SELECT RELEASE_LOCK('crownstun_meta_sync_v1')");}
}
