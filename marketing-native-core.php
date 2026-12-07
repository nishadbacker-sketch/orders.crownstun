<?php
declare(strict_types=1);
if(!defined('CROWNSTUN_MARKETING_INTERNAL')||!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
function nr_due(array $c,DateTimeImmutable $now):bool{
 $local=$now->setTimezone(new DateTimeZone($c['report_timezone']));
 $time=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$local->format('Y-m-d').' '.$c['report_time'],$local->getTimezone());
 return $time!==false&&$local>=$time&&$local<$time->modify('+90 minutes');
}
function nr_status(array $ads,array $sets,array $campaigns):string{
 // Absence, unknown or temporary errors are not proof of a deliberate stop.
 if(!$ads)return 'unknown';
 $parents=[];foreach($sets as $x)$parents[(string)($x['id']??'')]=$x;
 $groups=[];foreach($campaigns as $x)$groups[(string)($x['id']??'')]=$x;
 $stopped=['PAUSED','ARCHIVED','DELETED','CAMPAIGN_PAUSED','ADSET_PAUSED'];
 $uncertain=false;
 foreach($ads as $a){
  $set=$parents[(string)($a['adset_id']??'')]??null;
  $campaign=$groups[(string)($a['campaign_id']??'')]??null;
  if(!$set||!$campaign){$uncertain=true;continue;}
  $off=false;
  foreach([$a,$set,$campaign] as $x)if(in_array($x['status']??null,$stopped,true)||in_array($x['effective_status']??null,$stopped,true))$off=true;
  if($off)continue;
  if(($a['status']??'')==='ACTIVE'&&($set['status']??'')==='ACTIVE'&&($campaign['status']??'')==='ACTIVE')return 'active';
  $uncertain=true;
 }
 return $uncertain?'unknown':'stopped';
}
function nr_number(array $r,string $key,bool $decimal=false):?float{
 $n=ms_meta_num($r[$key]??null,$decimal);return $n===null?null:(float)$n;
}
function nr_period(callable $get,string $base,string $from,string $to,array $extra=[]):array{
 $params=['level'=>'account','fields'=>'date_start,date_stop,spend,impressions,reach,clicks,inline_link_clicks,actions','time_range'=>json_encode(['since'=>$from,'until'=>$to],JSON_THROW_ON_ERROR),'limit'=>100];
 return ms_meta_pages($get,$base.'/insights',array_replace($params,$extra));
}
function nr_rollup(array $rows):array{
 if(count($rows)!==1)return [];
 return $rows[0];
}
function nr_metrics(array $r):array{
 $m=['spend'=>nr_number($r,'spend',true),'impressions'=>nr_number($r,'impressions'),'reach'=>nr_number($r,'reach'),'clicks'=>nr_number($r,'clicks'),'link_clicks'=>nr_number($r,'inline_link_clicks'),'conversations'=>null];
 foreach(($r['actions']??[]) as $a){
  // Exact provider action only; never combine overlapping action types.
  if(($a['action_type']??'')==='onsite_conversion.messaging_conversation_started_7d')$m['conversations']=nr_number($a,'value');
 }
 $m['cpm']=$m['impressions']>0&&$m['spend']!==null?1000*$m['spend']/$m['impressions']:null;
 $m['frequency']=$m['reach']>0&&$m['impressions']!==null?$m['impressions']/$m['reach']:null;
 $m['link_ctr']=$m['impressions']>0&&$m['link_clicks']!==null?100*$m['link_clicks']/$m['impressions']:null;
 $m['link_cpc']=$m['link_clicks']>0&&$m['spend']!==null?$m['spend']/$m['link_clicks']:null;
 $m['cost_conversation']=$m['conversations']>0&&$m['spend']!==null?$m['spend']/$m['conversations']:null;
 return $m;
}
function nr_collect(PDO $d,array $client,DateTimeImmutable $now):array{
 $path=dirname(__DIR__).'/crownstun-marketing-platforms.php';
 if(!is_readable($path))throw new DomainException('platform_config_missing');
 $cfg=require $path;
 if(!is_array($cfg)||($cfg['enabled']??false)!==true)throw new DomainException('platform_sync_disabled');
 $q=$d->prepare("SELECT * FROM marketing_accounts WHERE client_id=? AND provider='meta' AND sync_requested=1 ORDER BY id");$q->execute([$client['id']]);$accounts=$q->fetchAll();
 if(!$accounts||count($accounts)>5)throw new DomainException('report_requires_one_to_five_enabled_meta_accounts');
 if(!in_array($client['meta_account_id'],array_column($accounts,'external_id'),true))throw new DomainException('primary_account_not_enabled');
 $out=[]; $states=[];
 foreach($accounts as $a){
  $b=$cfg['meta_accounts'][$a['external_id']]??null;
  if(!is_array($b)||($b['client_id']??null)!==(int)$client['id']||!is_string($b['token']??null))throw new DomainException('account_binding_missing');
  $get=static fn(string $p,array $params):array=>ms_meta_get($cfg['meta_version'],$p,$params,$b['token']);$base='act_'.$a['external_id'];
  $identity=$get($base,['fields'=>'account_id,currency,timezone_name']);
  if((string)($identity['account_id']??'')!==$a['external_id']||!preg_match('/^[A-Z]{3}$/D',(string)($identity['currency']??'')))throw new DomainException('account_identity_mismatch');
  $zone=new DateTimeZone($identity['timezone_name']);$local=$now->setTimezone($zone);$today=$local->format('Y-m-d');$y=$local->modify('-1 day')->format('Y-m-d');$prior=$local->modify('-2 days')->format('Y-m-d');$week=$local->modify('-7 days')->format('Y-m-d');$month=$local->modify('-30 days')->format('Y-m-d');
  $campaigns=ms_meta_pages($get,$base.'/campaigns',['fields'=>'id,name,status,effective_status,objective,daily_budget,lifetime_budget','limit'=>100]);
  $sets=ms_meta_pages($get,$base.'/adsets',['fields'=>'id,name,campaign_id,status,effective_status,daily_budget,lifetime_budget,start_time,end_time','limit'=>100]);
  $ads=ms_meta_pages($get,$base.'/ads',['fields'=>'id,name,campaign_id,adset_id,status,effective_status','limit'=>100]);
  $state=nr_status($ads,$sets,$campaigns);$states[]=$state;
  $data=['label'=>$a['label'],'currency'=>$identity['currency'],'timezone'=>$identity['timezone_name'],'state'=>$state,'today'=>$today,'yesterday'=>$y,'week_start'=>$week,'month_start'=>$month,'campaigns'=>$campaigns,'sets'=>$sets,'ads'=>$ads];
  foreach(['daily'=>[$y,$y],'previous'=>[$prior,$prior],'week'=>[$week,$y],'month'=>[$month,$y],'today_partial'=>[$today,$today],'prior_week'=>[$local->modify('-14 days')->format('Y-m-d'),$local->modify('-8 days')->format('Y-m-d')]] as $k=>[$from,$to])
   $data[$k]=nr_metrics(nr_rollup(nr_period($get,$base,$from,$to)));
  $data['trend']=nr_period($get,$base,$week,$y,['time_increment'=>1]);
  $data['breakdowns']=[];$data['unavailable']=[];
  $fields='date_start,date_stop,spend,impressions,reach,clicks,inline_link_clicks';
  foreach(['campaign'=>['level'=>'campaign','fields'=>'campaign_id,campaign_name,'.$fields],'ad'=>['level'=>'ad','fields'=>'ad_id,ad_name,'.$fields],'platform'=>['fields'=>$fields,'breakdowns'=>'publisher_platform'],'placement'=>['fields'=>$fields,'breakdowns'=>'publisher_platform,platform_position'],'device'=>['fields'=>$fields,'breakdowns'=>'impression_device'],'age'=>['fields'=>$fields,'breakdowns'=>'age'],'gender'=>['fields'=>$fields,'breakdowns'=>'gender'],'region'=>['fields'=>$fields,'breakdowns'=>'region']] as $k=>$extra){
   try{$data['breakdowns'][$k]=nr_period($get,$base,$y,$y,$extra);}
   catch(Throwable $e){$data['unavailable'][]=$k;}
  }
  $out[]=$data;
 }
 $state=in_array('active',$states,true)?'active':(in_array('unknown',$states,true)?'unknown':'stopped');
 return ['accounts'=>$out,'state'=>$state,'asof'=>$now->format(DATE_ATOM)];
}
function nr_fmt(?float $v,int $places=0,string $prefix=''):string{return $v===null?'N/A':$prefix.number_format($v,$places);}
function nr_cells(array $m,string $currency):array{
 return ['Spend'=>nr_fmt($m['spend'],2,$currency.' '),'Impressions'=>nr_fmt($m['impressions']),'Reach'=>nr_fmt($m['reach']),'All clicks'=>nr_fmt($m['clicks']),'Frequency'=>nr_fmt($m['frequency'],2),'CPM'=>nr_fmt($m['cpm'],2,$currency.' '),'Link clicks'=>nr_fmt($m['link_clicks']),'Link CTR'=>nr_fmt($m['link_ctr'],2).($m['link_ctr']!==null?'%':''),'Cost/link click'=>nr_fmt($m['link_cpc'],2,$currency.' '),'Messaging conversations*'=>nr_fmt($m['conversations']),'Cost/conversation'=>nr_fmt($m['cost_conversation'],2,$currency.' ')];
}
function nr_kind(string $state,?string $lastKind,bool $final):?string{
 if($state==='active'||$state==='unknown')return 'daily';
 return $final&&$lastKind==='daily'?'final':null;
}
