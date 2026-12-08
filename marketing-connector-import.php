<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
/* Admin-imported connector observations: isolated from direct Graph API snapshots. */
function mci_table(PDO $d):void{
 try{$d->query('SELECT 1 FROM marketing_connector_imports LIMIT 1');return;}catch(PDOException $e){if((string)$e->getCode()!=='42S02')throw $e;}
 $d->exec("CREATE TABLE IF NOT EXISTS marketing_connector_imports(account_id BIGINT UNSIGNED NOT NULL,report_day DATE NOT NULL,payload MEDIUMTEXT NOT NULL,imported_at DATETIME NOT NULL,PRIMARY KEY(account_id,report_day),FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function mci_validate(array $doc):array{
 if(($doc['schema']??null)!=='crownstun-meta-v6-1'||!is_string($doc['account']??null)||!preg_match('/^[0-9]{5,32}$/D',$doc['account']))throw new DomainException('Invalid V6 snapshot account or schema.');
 $zone=$doc['timezone']??null;$currency=$doc['currency']??null;
 if(!is_string($zone)||!in_array($zone,DateTimeZone::listIdentifiers(),true)||!is_string($currency)||!preg_match('/^[A-Z]{3}$/D',$currency))throw new DomainException('Invalid account timezone or currency.');
 $today=new DateTimeImmutable('today',new DateTimeZone($zone));$day=ms_date($doc['report_day']??'');$observed=ms_date($doc['observed_on']??'');
 if(!$day||!$observed||$day>$today->format('Y-m-d')||$observed>$today->format('Y-m-d')||$observed<$day)throw new DomainException('Invalid observation dates.');
 $source=$doc['datasets']??null;if(!is_array($source)||count($source)>count(ms_detail_catalog()))throw new DomainException('Invalid dataset list.');
 $sets=[];$rowsTotal=0;
 $keys=['date_start','date_stop','campaign_id','campaign_name','adset_id','adset_name','ad_id','ad_name','age','gender','publisher_platform','platform_position','impression_device','region','country','id','name','destination_type','optimization_goal','format','creative_id','effective_status','object_type'];
 $numbers=['spend','impressions','reach','clicks','inline_link_clicks','unique_inline_link_clicks','inline_link_click_ctr','cost_per_inline_link_click','frequency','cpm','ctr','cpc','score','daily_budget','lifetime_budget'];
 foreach($source as $key=>$set){
  if(!is_string($key)||!array_key_exists($key,ms_detail_catalog())||!is_array($set)||!is_array($set['rows']??null))throw new DomainException('Unsupported snapshot category.');
  $from=ms_date($set['period_start']??'');$to=ms_date($set['period_end']??'');
  if(!$from||!$to||$from>$to||$to>$observed)throw new DomainException('Invalid category period.');
  $rows=[];
  foreach($set['rows'] as $r){
   if(!is_array($r)||++$rowsTotal>5000)throw new DomainException('Snapshot exceeds row limit.');
   $row=[];foreach($keys as $k)if(isset($r[$k])){if(!is_string($r[$k])&&!is_int($r[$k]))throw new DomainException('Invalid row label.');$row[$k]=ms_text((string)$r[$k],255);}
   foreach($numbers as $k)if(isset($r[$k])){$n=$r[$k];if(!is_numeric($n)||!is_finite((float)$n)||(float)$n<0||(float)$n>1e12||($k==='score'&&(float)$n>100))throw new DomainException('Invalid numeric metric.');$row[$k]=(float)$n;}
   if(isset($row['date_start'])||isset($row['date_stop'])){if(!ms_date($row['date_start']??'')||!ms_date($row['date_stop']??'')||$row['date_start']<$from||$row['date_stop']>$to||$row['date_start']>$row['date_stop'])throw new DomainException('Observation outside declared period.');}
   foreach(['actions','cost_per_action_type'] as $group){if(!isset($r[$group]))continue;if(!is_array($r[$group]))throw new DomainException('Invalid action list.');$vals=[];foreach(['onsite_conversion.messaging_conversation_started_7d','link_click','landing_page_view','post_engagement','post_reaction','comment','post','lead'] as $metric){$n=$r[$group][$metric]??null;if($n===null)continue;if(!is_numeric($n)||!is_finite((float)$n)||(float)$n<0||(float)$n>1e12)throw new DomainException('Invalid action metric.');$vals[$metric]=(float)$n;}$row[$group]=$vals;}
   if($key==='targeting'){if(!is_array($r['locations']??[]))throw new DomainException('Invalid locations.');$row['locations']=[];foreach(array_slice($r['locations']??[],0,100) as $loc){if(!is_array($loc))continue;$v=[];foreach(['type','name','distance_unit'] as $k)if(isset($loc[$k]))$v[$k]=ms_text((string)$loc[$k],100);if(isset($loc['radius'])&&is_numeric($loc['radius'])&&(float)$loc['radius']>=0&&(float)$loc['radius']<=1000)$v['radius']=(float)$loc['radius'];$row['locations'][]=$v;}}
   $rows[]=$row;
  }
  $sets[$key]=['period_start'=>$from,'period_end'=>$to,'rows'=>$rows];
 }
 if(!$sets)throw new DomainException('No usable datasets.');
 return ['schema'=>'crownstun-meta-v6-1','account'=>$doc['account'],'timezone'=>$zone,'currency'=>$currency,'report_day'=>$day,'observed_on'=>$observed,'datasets'=>$sets];
}
function mci_store(PDO $d,int $client,int $account,array $doc):void{
 $doc=mci_validate($doc);mci_table($d);$d->beginTransaction();
 try{
  $q=$d->prepare("SELECT a.id FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.id=? AND a.client_id=? AND a.provider='meta' AND a.external_id=? AND c.archived=0 FOR UPDATE");$q->execute([$account,$client,$doc['account']]);if(!$q->fetchColumn())throw new DomainException('Snapshot account does not match the selected registered client.');
  $q=$d->prepare("INSERT INTO marketing_connector_imports(account_id,report_day,payload,imported_at) VALUES(?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE payload=VALUES(payload),imported_at=UTC_TIMESTAMP()");
  $q->execute([$account,$doc['report_day'],json_encode($doc,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE)]);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function mci_overlay(PDO $d,int $client,int $account,string $mode,array &$data,array &$health,array &$accounts,array &$insights,array &$objects):?array{
 try{$q=$d->prepare("SELECT s.payload,s.imported_at FROM marketing_connector_imports s JOIN marketing_accounts a ON a.id=s.account_id WHERE a.id=? AND a.client_id=? AND a.provider='meta' ORDER BY s.report_day DESC LIMIT 8");$q->execute([$account,$client]);$records=$q->fetchAll();}catch(Throwable $e){return null;}
 foreach($records as $record){
  $doc=json_decode($record['payload'],true);if(!is_array($doc))continue;
  try{$day=(new DateTimeImmutable('today',new DateTimeZone($doc['timezone'])))->modify($mode==='today'?'today':'yesterday')->format('Y-m-d');}catch(Throwable $e){continue;}
  if(($doc['report_day']??null)!==$day)continue;
  $used=[];
  foreach($doc['datasets'] as $key=>$s){
   if(!$s['rows'])continue;
   $native=$data[$key]??[];$isDaily=in_array($key,['links','campaign','adset','ad','age_gender','age','gender','platform','positions','placement','device','region'],true);
   if($isDaily){$matching=array_values(array_filter($native['rows']??[],fn($r)=>($r['date_start']??'')===$day&&($r['date_stop']??'')===$day));$usable=(bool)$matching;
    if($key==='links'){$usable=false;foreach($matching as $r)if(isset($r['inline_link_clicks'])||isset($r['actions']['link_click'])){$usable=true;break;}}
    if($usable)continue;
   }elseif(!empty($native['rows'])&&($native['period_end']??'')>=$s['period_end'])continue;
   $data[$key]=$s+['fetched_at'=>$record['imported_at'],'source'=>'admin-imported connector observation','observed_on'=>$doc['observed_on']];
   $health[$key]=['state'=>'imported','detail'=>'Connector observation '.$doc['observed_on'].'; admin imported, not live Graph sync','attempted_at'=>$record['imported_at']];$used[]=$key;
  }
  foreach($accounts as &$a)if((int)$a['id']===$account){if(empty($a['account_timezone']))$a['account_timezone']=$doc['timezone'];if(empty($a['currency']))$a['currency']=$doc['currency'];}unset($a);
  $existing=[];foreach($insights as $i=>$r)$existing[(string)($r['period_date']??'')]=$i;
  foreach($doc['datasets']['links']['rows']??[] as $r){
   $date=$r['date_start']??'';if($date===''||$date!==($r['date_stop']??null))continue;
   $row=['account_id'=>$account,'period_date'=>$date,'fetched_at'=>$record['imported_at'],'source'=>'imported'];foreach(['spend','impressions','reach','clicks'] as $k)$row[$k]=$r[$k]??null;
   $row['messaging_conversations']=$r['actions']['onsite_conversion.messaging_conversation_started_7d']??null;
   $target=[];foreach($doc['datasets']['targeting']['rows']??[] as $t)if(($t['destination_type']??'')==='WHATSAPP'&&($t['optimization_goal']??'')==='CONVERSATIONS')$target[$t['id']??'']=true;
   $cost=0.0;$n=0.0;$valid=0;$bad=false;foreach($doc['datasets']['adset']['rows']??[] as $ad){if(($ad['date_start']??'')!==$date||($ad['date_stop']??'')!==$date||!isset($target[$ad['adset_id']??'']))continue;$m=$ad['actions']['onsite_conversion.messaging_conversation_started_7d']??null;if($m===null||!isset($ad['spend'])){$bad=true;continue;}$n+=$m;$cost+=$ad['spend'];$valid++;}
   if($valid&&!$bad){$row['whatsapp_conversations']=$n;$row['whatsapp_cost']=$n>0?$cost/$n:null;}
   if(!isset($existing[$date]))$insights[]=$row;
   else{$i=$existing[$date];if(($insights[$i]['whatsapp_conversations']??null)===null&&isset($row['whatsapp_conversations'])){foreach(['whatsapp_conversations','whatsapp_cost','messaging_conversations'] as $k)$insights[$i][$k]=$row[$k]??null;}}
  }
  // Configuration fallback only when object discovery has not populated the register.
  if(!$objects&&$doc['currency']==='INR'){
   foreach(['campaign','adset','ad'] as $key)foreach($doc['datasets'][$key]['rows']??[] as $r){if(($r['date_start']??'')!==$day||!isset($r[$key.'_id'],$r['effective_status']))continue;$attrs=[];foreach(['daily_budget','lifetime_budget'] as $k)if(isset($r[$k]))$attrs[$k]=(string)round(100*$r[$k]);if(isset($r['campaign_id']))$attrs['campaign_id']=$r['campaign_id'];$objects[]=['object_type'=>$key,'external_id'=>$r[$key.'_id'],'name'=>$r[$key.'_name']??'','effective_status'=>$r['effective_status'],'attributes_json'=>json_encode($attrs)];}
  }
  return ['date'=>$day,'observed'=>$doc['observed_on'],'stored'=>$record['imported_at'],'used'=>$used];
 }
 return null;
}
