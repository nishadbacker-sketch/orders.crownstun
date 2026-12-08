<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
require_once __DIR__.'/marketing-detail-sync.php';
function md_read(PDO $d,int $client,int $account):array{
 $data=[];$health=[];$error='';
 try{
  $q=$d->prepare("SELECT s.dataset,s.period_start,s.period_end,s.payload,s.fetched_at FROM marketing_detail_snapshots s JOIN marketing_accounts a ON a.id=s.account_id WHERE a.client_id=? AND a.id=? AND a.provider='meta' AND NOT EXISTS (SELECT 1 FROM marketing_detail_snapshots n WHERE n.account_id=s.account_id AND n.dataset=s.dataset AND (n.fetched_at>s.fetched_at OR (n.fetched_at=s.fetched_at AND (n.period_end>s.period_end OR (n.period_end=s.period_end AND n.period_start>s.period_start))))) ORDER BY s.dataset LIMIT 32");
  $q->execute([$client,$account]);foreach($q->fetchAll() as $r){$key=$r['dataset'];if(isset($data[$key]))continue;$rows=json_decode($r['payload'],true);if(is_array($rows)){$r['rows']=$rows;unset($r['payload']);$data[$key]=$r;}}
  $q=$d->prepare("SELECT h.* FROM marketing_detail_health h JOIN marketing_accounts a ON a.id=h.account_id WHERE a.client_id=? AND a.id=? AND a.provider='meta'");
  $q->execute([$client,$account]);foreach($q->fetchAll() as $r)$health[$r['dataset']]=$r;
 }catch(Throwable $e){$error='Expanded data tables not yet initialized or inaccessible. Run the scheduled Meta worker and verify database permissions.';}
 return [$data,$health,$error];
}
function md_num(mixed $n,int $precision=0):string{return is_numeric($n)&&is_finite((float)$n)?number_format((float)$n,$precision):'N/A';}
function md_action(array $r,string $name,string $group='actions'):mixed{return is_array($r[$group]??null)?($r[$group][$name]??null):null;}
function md_label(array $r,array $fields):string{$v=[];foreach($fields as $k)if(isset($r[$k])&&is_scalar($r[$k])&&(string)$r[$k]!=='')$v[]=(string)$r[$k];return $v?implode(' · ',$v):'Unknown';}
function md_perf_table(array $rows,array $fields,string $currency,bool $bars=false):void{
 if(!$rows){echo '<p class="ex-empty">No matching provider rows for this period. Missing is not zero.</p>';return;}
 $max=0.0;foreach($rows as $r)if(is_numeric($r['spend']??null))$max=max($max,(float)$r['spend']);
 ?>
 <div class="ex-table wide"><table><thead><tr><th>Segment / entity</th><th>Spend (<?=h($currency?:'currency unverified')?>)</th><th>Impressions</th><th>Reach</th><th>All clicks</th><th>Link clicks</th><th>Link CTR</th><th>Cost/link click</th><th>Messaging conversations</th><th>Cost/conversation</th></tr></thead><tbody>
 <?php foreach($rows as $r):$spend=cw_metric_value($r['spend']??null);$link=cw_metric_value($r['inline_link_clicks']??null);$impr=cw_metric_value($r['impressions']??null);$conv=cw_metric_value(md_action($r,'onsite_conversion.messaging_conversation_started_7d'));$cost=cw_metric_value(md_action($r,'onsite_conversion.messaging_conversation_started_7d','cost_per_action_type'));?>
 <tr><td><?=h(md_label($r,$fields))?></td><td><?=h(md_num($spend,2))?><?php if($bars&&$spend!==null&&$max>0):?><div class="ex-bar" aria-hidden="true"><i style="width:<?=h(cw_percent($spend,$max))?>%"></i></div><?php endif;?></td><td><?=h(md_num($impr))?></td><td><?=h(md_num($r['reach']??null))?></td><td><?=h(md_num($r['clicks']??null))?></td><td><?=h(md_num($link))?></td><td><?=h($impr!==null&&$impr>0&&$link!==null?md_num(100*$link/$impr,2).'%':'N/A')?></td><td><?=h(md_num($link!==null&&$link>0&&$spend!==null?$spend/$link:null,2))?></td><td><?=h(md_num($conv,2))?></td><td><?=h(md_num($cost??($conv!==null&&$conv>0&&$spend!==null?$spend/$conv:null),2))?></td></tr>
 <?php endforeach;?></tbody></table></div><p class="ex-note">Messaging results may include multiple Meta messaging destinations. Segment reach must not be summed. Each row is a separate provider observation.</p>
 <?php
}
function md_render(PDO $d,int $client,int $account,array $accounts,string $mode,?array $resolved=null):void{
 if($account<1)return;
 [$data,$health,$error]=$resolved??md_read($d,$client,$account);
 $a=[];foreach($accounts as $candidate)if((int)$candidate['id']===$account)$a=$candidate;
 $currency=(string)($a['currency']??'');
 $zone=(string)($a['account_timezone']??'');try{if($zone==='')throw new RuntimeException();$now=new DateTimeImmutable('now',new DateTimeZone($zone));$day=$now->modify($mode==='today'?'today':'yesterday')->format('Y-m-d');}catch(Throwable $e){$day='';}
 ?>
 <div class="exd">
 <section class="ex-panel ex-section"><h2>Expanded data coverage &amp; synchronization</h2><div class="ex-inner">
 <p class="ex-note">Selected account only. Detailed collections run in the scheduled worker; matching dated admin-imported observations may fill unavailable datasets. Imported rows are identified in coverage. A successful dataset may still omit individual fields. Dates and last fetch times are shown explicitly.</p>
 <?php if($error!==''):?><p class="ex-empty"><?=h($error)?></p><?php endif;?>
 <div class="ex-table wide"><table><thead><tr><th>Dataset</th><th>Last attempt status</th><th>Stored observation</th><th>Fetched UTC</th><th>Rows</th></tr></thead><tbody>
 <?php foreach(ms_detail_catalog() as $key=>$label):$s=$data[$key]??null;$v=$health[$key]??null;?><tr><td><?=h($label)?></td><td><?=h($v['state']??'Not collected')?><?php if($v):?><small><?=h($v['attempted_at'])?> UTC</small><?php endif;?></td><td><?=h($s?$s['period_start'].' – '.$s['period_end']:'No snapshot')?></td><td><?=h($s['fetched_at']??'N/A')?></td><td><?=h($s?count($s['rows']):'N/A')?></td></tr><?php endforeach;?>
 <tr><td>Wallet recharges, GST, refunds</td><td>Separate billing/receipt evidence required</td><td colspan="3">Not inferred from ad account balance</td></tr>
 <tr><td>Bookings, qualified leads, revenue, ROAS and tracking health</td><td>Independent authorized CRM or measurement source required</td><td colspan="3">No attributed figures invented</td></tr>
 </tbody></table></div></div></section>
 <?php if($day!==''):?>
 <section class="ex-panel ex-section"><h2>Traffic and engagement · <?=h($day)?></h2><div class="ex-inner">
 <?php $linkRow=[];foreach($data['links']['rows']??[] as $r)if(($r['date_start']??'')===$day&&($r['date_stop']??'')===$day){$linkRow=$r;break;}?>
 <div class="ex-kpis"><?php foreach(['inline_link_clicks'=>'Link clicks','unique_inline_link_clicks'=>'Unique link clicks','inline_link_click_ctr'=>'Provider link CTR (%)','cost_per_inline_link_click'=>'Cost per link click','landing_page_view'=>'Landing page views','post_engagement'=>'Post engagements','post_reaction'=>'Reactions','comment'=>'Comments','post'=>'Shares'] as $key=>$label):$n=$linkRow[$key]??md_action($linkRow,$key);?><div class="ex-kpi"><small><?=h($label)?></small><strong><?=h(md_num($n,in_array($key,['inline_link_click_ctr','cost_per_inline_link_click'],true)?2:0))?></strong></div><?php endforeach;?></div><p class="ex-note">Fetched <?=h($data['links']['fetched_at']??'N/A')?> UTC · cost currency <?=h($currency?:'unverified')?>. Action metrics reflect provider attribution.</p>
 </div></section>
 <?php foreach(['campaign'=>['Campaign performance',['campaign_name','campaign_id']],'adset'=>['Ad set performance',['campaign_name','adset_name','adset_id']],'ad'=>['Individual ad performance',['adset_name','ad_name','ad_id']],'age_gender'=>['Audience age & gender',['age','gender']],'placement'=>['Platform and placement',['publisher_platform','platform_position']],'device'=>['Device distribution',['impression_device']],'region'=>['Regional delivery',['region']]] as $key=>[$label,$fields]):$s=$data[$key]??null;$rows=[];foreach($s['rows']??[] as $r)if(($r['date_start']??'')===$day&&($r['date_stop']??'')===$day)$rows[]=$r;?>
 <section class="ex-panel ex-section"><h2><?=h($label)?> · <?=h($day)?></h2><div class="ex-inner"><p class="ex-note">Fetched <?=h($s['fetched_at']??'N/A')?> UTC. <?=h(in_array($key,['age_gender','region'],true)?'Aggregate delivery only; no person-level data.':'Spend bars use the same currency and scale within this table.')?></p>
 <?php if(in_array($key,['age_gender','region'],true)){$before=count($rows);$rows=array_values(array_filter($rows,fn($r)=>is_numeric($r['impressions']??null)&&(float)$r['impressions']>=100));if(count($rows)<$before)echo '<p class="ex-note">Small or unverified impression cells withheld for privacy.</p>';}?>
 <?php md_perf_table($rows,$fields,$currency,true);?>
 </div></section><?php endforeach;endif;?>
 <section class="ex-panel ex-section"><h2>Reporting periods · provider aggregate totals</h2><div class="ex-inner"><div class="ex-table wide"><table><thead><tr><th>Period</th><th>Provider dates</th><th>Spend</th><th>Impressions</th><th>Unique reach</th><th>Link clicks</th><th>Fetched UTC</th></tr></thead><tbody>
 <?php foreach(['week_current','week_prior','month','year','lifetime'] as $key):$s=$data[$key]??null;$r=count($s['rows']??[])===1?$s['rows'][0]:[];?><tr><td><?=h(ms_detail_catalog()[$key])?></td><td><?=h($s?$s['period_start'].' – '.$s['period_end']:'N/A')?></td><td><?=h(md_num($r['spend']??null,2))?></td><td><?=h(md_num($r['impressions']??null))?></td><td><?=h(md_num($r['reach']??null))?></td><td><?=h(md_num($r['inline_link_clicks']??null))?></td><td><?=h($s['fetched_at']??'N/A')?></td></tr><?php endforeach;?></tbody></table></div><p class="ex-note">Spend currency: <?=h($currency?:'unverified')?>. Account lifetime is not campaign-to-date; reach uses provider aggregate queries, never summed daily.</p></div></section>
 <section class="ex-panel ex-section"><h2>Configured targeting and bid settings</h2><div class="ex-inner">
 <?php $s=$data['targeting']??null;?><p class="ex-note">Snapshot fetched <?=h($s['fetched_at']??'N/A')?> UTC. Configuration is not measured geographic delivery. Budget/bid amounts are raw provider units; no currency conversion assumed.</p>
 <div class="ex-table wide"><table><thead><tr><th>Ad set</th><th>Daily / lifetime budget</th><th>Bid strategy / amount</th><th>Configured locations</th></tr></thead><tbody><?php foreach($s['rows']??[] as $r):$places=[];foreach($r['locations']??[] as $loc){$label=md_label($loc,['name','type']);if(isset($loc['radius']))$label.=' · '.$loc['radius'].' '.($loc['distance_unit']??'unit unverified');$places[]=$label;}?><tr><td><?=h(md_label($r,['name','id']))?></td><td><?=h(md_label($r,['daily_budget','lifetime_budget']))?></td><td><?=h(md_label($r,['bid_strategy','bid_amount']))?></td><td><?=h($places?implode('; ',$places):'N/A')?></td></tr><?php endforeach;if(empty($s['rows'])):?><tr><td colspan="4">No verified targeting snapshot.</td></tr><?php endif;?></tbody></table></div></div></section>
 <section class="ex-panel ex-section"><h2>Account billing fields · reconciliation required</h2><div class="ex-inner"><?php $s=$data['account_budget']??null;$r=$s['rows'][0]??[];?><div class="ex-kpis"><?php foreach(['balance'=>'Provider balance (raw)','amount_spent'=>'Provider amount spent (raw)','spend_cap'=>'Provider spend cap (raw)'] as $key=>$label):?><div class="ex-kpi"><small><?=h($label)?></small><strong><?=h(isset($r[$key])?(string)$r[$key]:'N/A')?></strong></div><?php endforeach;?></div><p class="ex-note">Fetched <?=h($s['fetched_at']??'N/A')?> UTC. Raw fields are not a verified prepaid wallet or receipt ledger, and may use minor currency units. Recharges, taxes, refunds and funding remain separate.</p></div></section>
 </div>
 <?php
}
