<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
function ms_modules():array{
 return [
 'campaigns'=>['name'=>'Campaign plans','title'=>'Campaign name','date'=>'Planned launch','amount'=>'Approved budget (INR)','statuses'=>['Planned','Awaiting approval','Approved','In progress','Completed','Paused'],'fields'=>['channel'=>'Channel','objective'=>'Objective','external_ref'=>'External campaign reference','owner'=>'Responsible staff','notes'=>'Plan and notes']],
 'leads'=>['name'=>'Leads & conversions','title'=>'Non-identifying lead reference','date'=>'Next follow-up','amount'=>'Confirmed conversion value (INR, optional)','statuses'=>['New','Contacted','Qualified','Appointment booked','Converted','Lost'],'fields'=>['channel'=>'Source channel','campaign'=>'Campaign reference','owner'=>'Responsible staff','notes'=>'Non-sensitive follow-up notes']],
 'budget'=>['name'=>'Budget & funding','title'=>'Transaction reference','date'=>'Transaction date','amount'=>'Amount (INR)','statuses'=>['Budget approved','Recharge confirmed','Spend recorded','Fee recorded','Refund recorded','Pending verification'],'fields'=>['channel'=>'Platform','reference'=>'Receipt reference (non-secret)','notes'=>'Reconciliation notes']],
 'content'=>['name'=>'Content calendar','title'=>'Content title','date'=>'Planned publish date','amount'=>null,'statuses'=>['Idea','Draft','Awaiting approval','Approved','Scheduled externally','Published','Cancelled'],'fields'=>['channel'=>'Platform','format'=>'Format','owner'=>'Responsible staff','url'=>'Public post or approved asset URL','notes'=>'Caption and brief']],
 'assets'=>['name'=>'Creative library','title'=>'Asset name','date'=>'Review date','amount'=>null,'statuses'=>['Draft','Awaiting approval','Approved','Retired'],'fields'=>['format'=>'Asset type','url'=>'Approved HTTPS asset link','notes'=>'Brand guidelines and usage notes']],
 'seo'=>['name'=>'SEO & local marketing','title'=>'Page, keyword or business profile','date'=>'Observation date','amount'=>null,'statuses'=>['To review','In progress','Verified','Issue found','Resolved'],'fields'=>['channel'=>'Source (GSC, GBP, GA4, manual)','url'=>'Public page URL','notes'=>'Observed metrics, units, period and evidence']],
 'competitors'=>['name'=>'Competitor intelligence','title'=>'Public organisation or observation','date'=>'Verified observation date','amount'=>null,'statuses'=>['To review','Observed','Archived'],'fields'=>['channel'=>'Public source type','url'=>'Evidence URL','notes'=>'Observed claims and original test ideas']],
 'actions'=>['name'=>'Suggestions & improvements','title'=>'Recommended action','date'=>'Review due date','amount'=>null,'statuses'=>['Proposed','Approved','In progress','Monitoring','Completed','Declined'],'fields'=>['priority'=>'Priority','owner'=>'Responsible staff','kpi'=>'KPI and target','notes'=>'Evidence, hypothesis and action']],
 'billing'=>['name'=>'Billing & profitability','title'=>'Invoice or cost reference','date'=>'Transaction date','amount'=>'Amount (INR)','statuses'=>['Fee invoiced','Fee received','Agency expense','Client ad cost','Refund issued','Pending verification'],'fields'=>['reference'=>'Existing invoice or receipt reference','notes'=>'Reconciliation notes (not a payment action)']]
 ];
}
function ms_id(mixed $v):int{
 if(!is_string($v)&&!is_int($v))throw new DomainException('Invalid identifier.');
 if(!preg_match('/^[1-9][0-9]{0,17}$/D',(string)$v))throw new DomainException('Invalid identifier.');
 return (int)$v;
}
function ms_text(mixed $v,int $max,bool $required=false):string{
 if(!is_string($v)||!mb_check_encoding($v,'UTF-8'))throw new DomainException('Invalid text.');
 $v=trim($v);
 if(mb_strlen($v)>$max||($required&&$v==='')||str_contains($v,"\0"))throw new DomainException('Check required fields and text length.');
 return $v;
}
function ms_date(mixed $v):?string{
 $v=ms_text($v,10);if($v==='')return null;
 $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);
 if(!$d||$d->format('Y-m-d')!==$v)throw new DomainException('Invalid date.');
 return $v;
}
function ms_amount(mixed $v):?string{
 $v=ms_text($v,16);if($v==='')return null;
 if(!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,2})?$/D',$v))throw new DomainException('Use a nonnegative INR amount, maximum two decimals.');
 return $v;
}
function ms_client(PDO $d,int $id):array{
 $q=$d->prepare('SELECT * FROM marketing_clients WHERE id=? AND archived=0');$q->execute([$id]);$c=$q->fetch();
 if(!$c)throw new DomainException('Client not found.');
 return $c;
}
function ms_save(PDO $d,int $client,string $module,array $p):int{
 $spec=ms_modules()[$module]??null;if(!$spec)throw new DomainException('Unknown module.');
 $title=ms_text($p['title']??'',180,true);$status=ms_text($p['status']??'',40,true);
 if(!in_array($status,$spec['statuses'],true))throw new DomainException('Invalid status.');
 $date=ms_date($p['event_date']??'');$amount=$spec['amount']?ms_amount($p['amount']??''):null;
 if(in_array($module,['budget','billing'],true)&&($amount===null||$date===null))throw new DomainException('Enter transaction date and amount.');
 $fields=[];
 foreach($spec['fields'] as $k=>$label){
  $v=ms_text($p['field_'.$k]??'',$k==='notes'?2500:($k==='url'?1000:180));
  if($k==='url'&&$v!==''&&(!filter_var($v,FILTER_VALIDATE_URL)||parse_url($v,PHP_URL_SCHEME)!=='https'||parse_url($v,PHP_URL_USER)!==null||parse_url($v,PHP_URL_PASS)!==null))throw new DomainException('Use an HTTPS link without credentials.');
  $fields[$k]=$v;
 }
 $json=json_encode($fields,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 $d->beginTransaction();
 try{
  ms_client($d,$client);
  if(!empty($p['record_id'])){
   $id=ms_id($p['record_id']);$q=$d->prepare('SELECT id FROM marketing_workspace_records WHERE id=? AND client_id=? AND module=? AND archived=0 FOR UPDATE');$q->execute([$id,$client,$module]);
   if(!$q->fetchColumn())throw new DomainException('Record not found.');
   $d->prepare('UPDATE marketing_workspace_records SET title=?,status=?,event_date=?,amount=?,details_json=? WHERE id=? AND client_id=? AND module=?')->execute([$title,$status,$date,$amount,$json,$id,$client,$module]);
  }else{
   $d->prepare('INSERT INTO marketing_workspace_records(client_id,module,title,status,event_date,amount,details_json) VALUES(?,?,?,?,?,?,?)')->execute([$client,$module,$title,$status,$date,$amount,$json]);$id=(int)$d->lastInsertId();
  }
  $d->prepare('INSERT INTO marketing_audit(client_id,event_type) VALUES(?,?)')->execute([$client,'workspace_'.$module.'_saved']);$d->commit();return $id;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function ms_archive(PDO $d,int $client,string $module,int $id):void{
 if(!isset(ms_modules()[$module]))throw new DomainException('Unknown module.');
 $d->beginTransaction();
 try{
  ms_client($d,$client);
  $q=$d->prepare('UPDATE marketing_workspace_records SET archived=1 WHERE id=? AND client_id=? AND module=? AND archived=0');$q->execute([$id,$client,$module]);
  if($q->rowCount()!==1)throw new DomainException('Record not found.');
  $d->prepare('INSERT INTO marketing_audit(client_id,event_type) VALUES(?,?)')->execute([$client,'workspace_'.$module.'_archived']);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function ms_providers():array{return ['meta'=>'Meta Ads','google_ads'=>'Google Ads','ga4'=>'Google Analytics','gsc'=>'Search Console','gbp'=>'Google Business Profile','instagram'=>'Instagram','windsor'=>'Windsor.ai'];}
function ms_account_add(PDO $d,int $client,array $p):int{
 ms_client($d,$client);$provider=ms_text($p['provider']??'',32,true);$ref=ms_text($p['external_id']??'',128,true);$label=ms_text($p['label']??'',160,true);
 if(!isset(ms_providers()[$provider]))throw new DomainException('Invalid platform.');
 if($provider==='meta'){
  $ref=preg_replace('/^act_/','',$ref);
  if(!preg_match('/^[0-9]{5,32}$/D',$ref))throw new DomainException('Enter a numeric Meta ad account ID.');
 }
 if(!isset($p['authorized']))throw new DomainException('Confirm authorization before registering an account.');
 $d->beginTransaction();
 try{
  $d->prepare('INSERT INTO marketing_accounts(client_id,provider,external_id,label,sync_requested) VALUES(?,?,?,?,?)')->execute([$client,$provider,$ref,$label,isset($p['sync_requested'])?1:0]);$id=(int)$d->lastInsertId();
  $d->prepare('INSERT INTO marketing_audit(client_id,event_type) VALUES(?,?)')->execute([$client,'platform_account_registered']);$d->commit();return $id;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function ms_account_toggle(PDO $d,int $client,int $account,bool $on):void{
 $d->beginTransaction();try{
  ms_client($d,$client);$q=$d->prepare('SELECT id FROM marketing_accounts WHERE id=? AND client_id=? FOR UPDATE');$q->execute([$account,$client]);if(!$q->fetchColumn())throw new DomainException('Account not found.');
  $d->prepare('UPDATE marketing_accounts SET sync_requested=?,sync_state=? WHERE id=? AND client_id=?')->execute([$on?1:0,$on?'unverified':'disabled',$account,$client]);
  $d->prepare('INSERT INTO marketing_audit(client_id,event_type) VALUES(?,?)')->execute([$client,$on?'platform_sync_requested':'platform_sync_disabled']);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
