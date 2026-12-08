<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
/* Independent, replace-on-success aggregate datasets. No customer-level data. */
function ms_detail_tables(PDO $d):void{
 // Existing tables should work for a least-privilege database user without CREATE access.
 try{$d->query('SELECT 1 FROM marketing_detail_snapshots LIMIT 1');$d->query('SELECT 1 FROM marketing_detail_health LIMIT 1');return;}catch(PDOException $e){if((string)$e->getCode()!=='42S02')throw $e;}
 $d->exec("CREATE TABLE IF NOT EXISTS marketing_detail_snapshots(account_id BIGINT UNSIGNED NOT NULL,dataset VARCHAR(32) NOT NULL,period_start DATE NOT NULL,period_end DATE NOT NULL,payload MEDIUMTEXT NOT NULL,fetched_at DATETIME NOT NULL,PRIMARY KEY(account_id,dataset,period_start,period_end),FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $d->exec("CREATE TABLE IF NOT EXISTS marketing_detail_health(account_id BIGINT UNSIGNED NOT NULL,dataset VARCHAR(32) NOT NULL,state VARCHAR(20) NOT NULL,detail VARCHAR(180) NOT NULL,attempted_at DATETIME NOT NULL,PRIMARY KEY(account_id,dataset),FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function ms_detail_catalog():array{
 return ['links'=>'Link traffic','campaign'=>'Campaign performance','adset'=>'Ad set performance','ad'=>'Individual ad performance','age_gender'=>'Age and gender (combined)','age'=>'Age distribution','gender'=>'Gender distribution','platform'=>'Publisher platforms','positions'=>'Placement distribution','placement'=>'Platform and placement (combined)','device'=>'Device performance','region'=>'Geographical delivery','targeting'=>'Configured targeting','creative_format'=>'Creative format metadata','account_budget'=>'Account billing fields','opportunity'=>'Meta opportunity score','week_current'=>'Last seven completed days','week_prior'=>'Previous seven days','month'=>'Month to date (completed days)','year'=>'Year to date (completed days)','lifetime'=>'Lifetime account performance'];
}
function ms_detail_rows(array $rows):array{
 $out=[];
 $labels=['date_start','date_stop','campaign_id','campaign_name','adset_id','adset_name','ad_id','ad_name','age','gender','publisher_platform','platform_position','device_platform','impression_device','region','country'];
 $numbers=['spend','impressions','reach','clicks','inline_link_clicks','unique_inline_link_clicks','inline_link_click_ctr','cost_per_inline_link_click','frequency','cpm','ctr','cpc'];
 foreach($rows as $r){
  $row=[];foreach($labels as $k)if(isset($r[$k])&&is_scalar($r[$k]))$row[$k]=(function_exists('mb_substr')?mb_substr((string)$r[$k],0,180):substr((string)$r[$k],0,180));
  foreach($numbers as $k)if(isset($r[$k])&&is_numeric($r[$k])&&is_finite((float)$r[$k])&&(float)$r[$k]>=0)$row[$k]=(float)$r[$k];
  foreach(['actions','cost_per_action_type'] as $group){$vals=[];if(is_array($r[$group]??null))foreach($r[$group] as $act){if(!is_array($act))continue;$type=$act['action_type']??null;$n=$act['value']??null;if(!is_string($type)||!in_array($type,['onsite_conversion.messaging_conversation_started_7d','landing_page_view','link_click','post_reaction','comment','post','post_engagement','lead'],true)||!is_numeric($n)||!is_finite((float)$n)||(float)$n<0)continue;if(array_key_exists($type,$vals))$vals[$type]=null;else $vals[$type]=(float)$n;}$row[$group]=$vals;}
  $out[]=$row;
 }
 return $out;
}
function ms_detail_save(PDO $d,array $a,string $key,string $from,string $to,array $rows):void{
 $json=json_encode($rows,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);if(strlen($json)>4000000)throw new RuntimeException('Dataset exceeds safe storage limit');
 $d->beginTransaction();try{
  $q=$d->prepare("SELECT a.id FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.id=? AND a.client_id=? AND a.provider='meta' AND a.external_id=? AND a.sync_requested=1 AND c.archived=0 FOR UPDATE");$q->execute([$a['id'],$a['client_id'],$a['external_id']]);if(!$q->fetchColumn())throw new RuntimeException('Account mapping changed');
  $q=$d->prepare("INSERT INTO marketing_detail_snapshots(account_id,dataset,period_start,period_end,payload,fetched_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE payload=VALUES(payload),fetched_at=UTC_TIMESTAMP()");$q->execute([$a['id'],$key,$from,$to,$json]);
  $q=$d->prepare("INSERT INTO marketing_detail_health(account_id,dataset,state,detail,attempted_at) VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE state=VALUES(state),detail=VALUES(detail),attempted_at=UTC_TIMESTAMP()");$q->execute([$a['id'],$key,$rows?'available':'empty',count($rows).' provider rows returned']);
  $d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function ms_detail_sync(PDO $d,array $a,callable $get,string $base,DateTimeImmutable $now,bool $full=true,?string $only=null):array{
 ms_detail_tables($d);$today=$now->format('Y-m-d');$y=$now->modify('-1 day')->format('Y-m-d');$last7=$now->modify('-7 days')->format('Y-m-d');
 $fields='date_start,date_stop,spend,impressions,reach,clicks,inline_link_clicks,unique_inline_link_clicks,inline_link_click_ctr,cost_per_inline_link_click,frequency,cpm,ctr,cpc,actions,cost_per_action_type';
 $basic='date_start,date_stop,spend,impressions,reach,clicks';
 $sets=['links'=>['account','', $last7,$today, true], 'campaign'=>['campaign','',$last7,$today,true], 'adset'=>['adset','',$last7,$today,true], 'ad'=>['ad','',$last7,$today,true], 'age_gender'=>['account','age,gender',$y,$today,true], 'age'=>['account','age',$y,$today,true], 'gender'=>['account','gender',$y,$today,true], 'platform'=>['account','publisher_platform',$y,$today,true], 'positions'=>['account','platform_position',$y,$today,true], 'placement'=>['account','publisher_platform,platform_position',$y,$today,true], 'device'=>['account','impression_device',$y,$today,true], 'region'=>['account','region',$y,$today,true], 'week_current'=>['account','',$last7,$y,false], 'week_prior'=>['account','',$now->modify('-14 days')->format('Y-m-d'),$now->modify('-8 days')->format('Y-m-d'),false], 'month'=>['account','',$now->modify('-1 day')->format('Y-m-01'),$y,false], 'year'=>['account','',$now->modify('-1 day')->format('Y-01-01'),$y,false], 'lifetime'=>['account','',$today,$today,false]];
 if($only!==null){if(!array_key_exists($only,ms_detail_catalog()))throw new DomainException('Invalid data category.');$sets=array_intersect_key($sets,[$only=>true]);}elseif(!$full)$sets=array_intersect_key($sets,array_flip(['links','campaign']));
 $result=[];
 foreach($sets as $key=>[$level,$breakdown,$from,$to,$daily]){
  try{
   $extra=$level==='campaign'?',campaign_id,campaign_name':($level==='adset'?',campaign_id,campaign_name,adset_id,adset_name':($level==='ad'?',campaign_id,campaign_name,adset_id,adset_name,ad_id,ad_name':''));
   $params=['level'=>$level,'fields'=>$fields.$extra,'time_range'=>json_encode(['since'=>$from,'until'=>$to],JSON_THROW_ON_ERROR),'limit'=>100];
   if($daily)$params['time_increment']=1;if($breakdown!=='')$params['breakdowns']=$breakdown;
   if($key==='lifetime'){unset($params['time_range']);$params['date_preset']='maximum';}
   // Preserve messaging/action fields if an optional traffic metric is rejected.
   $partial=false;
   if($key==='links'){
    // Query essential link traffic independently from optional fields.
    $traffic=$params;$traffic['fields']=$basic.',inline_link_clicks';$raw=[];$ok=false;
    try{$raw=ms_meta_pages($get,$base.'/insights',$traffic);$ok=true;}catch(MsMetaRequestException $e){$partial=true;}
    try{
     $rich=ms_meta_pages($get,$base.'/insights',$params);$by=[];
     foreach($rich as $rr){$date=(string)($rr['date_start']??'');if($date!==''&&($rr['date_stop']??null)===$date)$by[$date]=$rr;}
     foreach($raw as $rr){$date=(string)($rr['date_start']??'');if($date!==''&&($rr['date_stop']??null)===$date)$by[$date]=array_replace($by[$date]??[],$rr);}
     $raw=array_values($by);$ok=true;
    }catch(MsMetaRequestException $e){$partial=true;}
    $missing=!$raw;foreach($raw as $rr)if(!isset($rr['inline_link_clicks'])){$missing=true;break;}
    if($missing){
     try{
      $traffic['fields']=$basic.',actions';$alt=ms_meta_pages($get,$base.'/insights',$traffic);$ok=true;
      $by=[];foreach($raw as $rr){$date=(string)($rr['date_start']??'');if($date!==''&&($rr['date_stop']??null)===$date)$by[$date]=$rr;}
      foreach($alt as $rr){$date=(string)($rr['date_start']??'');if($date===''||($rr['date_stop']??null)!==$date)continue;$m=ms_detail_rows([$rr])[0]??[];$n=$m['actions']['link_click']??null;if($n!==null&&!isset($by[$date]['inline_link_clicks'])){$by[$date]=array_replace($by[$date]??[],$rr);$by[$date]['inline_link_clicks']=$n;}elseif(!isset($by[$date]))$by[$date]=$rr;}
      $raw=array_values($by);
     }catch(MsMetaRequestException $e){$partial=true;if(!$ok)throw $e;}
    }
    foreach($raw as $rr)if(!isset($rr['inline_link_clicks'])){$partial=true;break;}
   }else{
   try{$raw=ms_meta_pages($get,$base.'/insights',$params);}catch(MsMetaRequestException $e){$partial=true;$params['fields']=$basic.',actions,cost_per_action_type'.$extra;try{$raw=ms_meta_pages($get,$base.'/insights',$params);}catch(MsMetaRequestException $e){$params['fields']=$basic.$extra;$raw=ms_meta_pages($get,$base.'/insights',$params);}}
   }
   if($key==='lifetime'&&count($raw)===1){$rf=$raw[0]['date_start']??null;$rt=$raw[0]['date_stop']??null;if(is_string($rf)&&is_string($rt)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$rf)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$rt)&&$rf<=$rt){$from=$rf;$to=$rt;}}
   ms_detail_save($d,$a,$key,$from,$to,ms_detail_rows($raw));$result[$key]=count($raw).' rows';
   if($partial&&$raw){$q=$d->prepare("UPDATE marketing_detail_health SET state='partial',detail='Optional fields rejected; compatible fields saved' WHERE account_id=? AND dataset=?");$q->execute([$a['id'],$key]);$result[$key].=' (partial fields)';}
  }catch(Throwable $e){
   $result[$key]='unavailable';$detail=$e instanceof MsMetaRequestException&&preg_match('/^HTTP [0-9]{1,3}(?:; (?:cURL error|Meta code|Meta error_subcode) [0-9]{1,10})*$/D',$e->getMessage())?'Meta request rejected: '.$e->getMessage():'Provider data or database validation failed';$q=$d->prepare("INSERT INTO marketing_detail_health(account_id,dataset,state,detail,attempted_at) VALUES(?,?,'error',?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE state=VALUES(state),detail=VALUES(detail),attempted_at=UTC_TIMESTAMP()");$q->execute([$a['id'],$key,substr($detail.'; prior snapshot retained',0,180)]);
  }
 }
 if($full||$only!==null){
  foreach(['targeting','creative_format','account_budget','opportunity'] as $key){if($only!==null&&$only!==$key)continue;
   try{
    $rows=[];
    if($key==='targeting'){
     $raw=ms_meta_pages($get,$base.'/adsets',['fields'=>'id,name,campaign_id,daily_budget,lifetime_budget,bid_strategy,bid_amount,targeting,destination_type,optimization_goal,billing_event','limit'=>100]);
     foreach($raw as $r){$t=is_array($r['targeting']??null)?$r['targeting']:[];$geo=is_array($t['geo_locations']??null)?$t['geo_locations']:[];$locations=[];
      foreach(['cities','regions','custom_locations','countries'] as $kind)foreach((array)($geo[$kind]??[]) as $g){if(is_string($g)){$locations[]=['type'=>$kind,'name'=>substr($g,0,100)];continue;}if(!is_array($g))continue;$v=['type'=>$kind];foreach(['name','radius','distance_unit','latitude','longitude'] as $k)if(isset($g[$k])&&is_scalar($g[$k]))$v[$k]=$g[$k];$locations[]=$v;}
      $row=[];foreach(['id','name','campaign_id','daily_budget','lifetime_budget','bid_strategy','bid_amount','destination_type','optimization_goal','billing_event'] as $k)if(isset($r[$k])&&is_scalar($r[$k]))$row[$k]=$r[$k];$row['locations']=$locations;foreach(['age_min','age_max','genders'] as $k)if(isset($t[$k]))$row[$k]=$t[$k];$rows[]=$row;
     }
    }elseif($key==='creative_format'){
     $raw=ms_meta_pages($get,$base.'/ads',['fields'=>'id,name,creative{id,object_type,image_hash,video_id,object_story_spec,asset_feed_spec,product_set_id}','limit'=>100]);
     foreach($raw as $ad){
      $cr=$ad['creative']??[];if(!is_array($cr))continue;
      $story=is_array($cr['object_story_spec']??null)?$cr['object_story_spec']:[];$link=is_array($story['link_data']??null)?$story['link_data']:[];$feed=is_array($cr['asset_feed_spec']??null)?$cr['asset_feed_spec']:[];
      $format='Unknown';$type=strtoupper((string)($cr['object_type']??''));
      if(!empty($cr['product_set_id']))$format='Catalog-backed';
      elseif(count((array)($link['child_attachments']??[]))>1)$format='Carousel';
      elseif(!empty($feed['ad_formats'])||!empty($feed['images'])||!empty($feed['videos']))$format='Flexible / asset feed';
      elseif(!empty($cr['video_id'])||!empty($story['video_data'])||$type==='VIDEO')$format='Video';
      elseif(!empty($cr['image_hash'])||!empty($link['image_hash'])||!empty($story['photo_data'])||$type==='PHOTO')$format='Single image';
      $adId=(string)($ad['id']??'');if(!preg_match('/^[0-9]{5,32}$/D',$adId))continue;
      $rows[]=['ad_id'=>$adId,'creative_id'=>(string)($cr['id']??''),'format'=>$format,'object_type'=>$type];
     }
    }elseif($key==='opportunity'){
     // Optional field: permission/version dependent; never substitute a score.
     $r=$get($base,['fields'=>'account_id,opportunity_score']);
     $score=$r['opportunity_score']??null;
     if(!is_numeric($score)||!is_finite((float)$score)||(float)$score<0||(float)$score>100)throw new RuntimeException('Opportunity score unavailable.');
     $rows[]=['score'=>(float)$score];
    }else{$r=$get($base,['fields'=>'account_id,currency,balance,amount_spent,spend_cap']);$row=[];foreach(['account_id','currency','balance','amount_spent','spend_cap'] as $k)if(isset($r[$k])&&is_scalar($r[$k]))$row[$k]=$r[$k];$rows[]=$row;}
    ms_detail_save($d,$a,$key,$today,$today,$rows);$result[$key]=count($rows).' rows';
   }catch(Throwable $e){$result[$key]='unavailable';$q=$d->prepare("INSERT INTO marketing_detail_health(account_id,dataset,state,detail,attempted_at) VALUES(?,?,'error','Provider or database rejected dataset; previous snapshot retained',UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE state=VALUES(state),detail=VALUES(detail),attempted_at=UTC_TIMESTAMP()");$q->execute([$a['id'],$key]);}
  }
 }
 return $result;
}
