<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
// Executive UI only. No database writes, external requests or ad actions.
function exd_daily(array $rows,int $account,string $today):array{
 $by=[];
 foreach($rows as $r){
  $day=(string)($r['period_date']??'');
  if((int)($r['account_id']??0)!==$account||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||$day>=$today)continue;
  $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$day);
  if(!$dt||$dt->format('Y-m-d')!==$day)continue;
  if(!isset($by[$day]))$by[$day]=$r;
 }
 krsort($by);
 return $by;
}
// Select an exact provider day, never silently substitute an older date.
function exd_period(array $rows,int $account,DateTimeImmutable $now,string $mode):array{
 $today=$now->format('Y-m-d');$yesterday=$now->modify('-1 day')->format('Y-m-d');
 $all=exd_daily($rows,$account,$now->modify('+1 day')->format('Y-m-d'));
 $day=$mode==='yesterday'?$yesterday:$today;
 return ['day'=>$day,'today'=>$today,'yesterday'=>$yesterday,'row'=>$all[$day]??[],'days'=>exd_daily($rows,$account,$today),'prior'=>$all[$now->modify($mode==='yesterday'?'-2 days':'-1 day')->format('Y-m-d')]??[]];
}
function exd_age(mixed $stamp,int $now):?int{
 if(!is_string($stamp)||$stamp==='')return null;
 $dt=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$stamp,new DateTimeZone('UTC'));
 if(!$dt||$dt->format('Y-m-d H:i:s')!==$stamp||$dt->getTimestamp()>$now)return null;
 return (int)floor(($now-$dt->getTimestamp())/60);
}
function exd_values(array $r):array{
 $spend=cw_metric_value($r['spend']??null);$impr=cw_metric_value($r['impressions']??null);$reach=cw_metric_value($r['reach']??null);$clicks=cw_metric_value($r['clicks']??null);
 return ['spend'=>$spend,'reach'=>$reach,'impressions'=>$impr,'clicks'=>$clicks,'ctr'=>$impr!==null&&$impr>0&&$clicks!==null?100*$clicks/$impr:null,'cpm'=>$impr!==null&&$impr>0&&$spend!==null?1000*$spend/$impr:null,'conversations'=>cw_metric_value($r['whatsapp_conversations']??null),'cpr'=>cw_metric_value($r['whatsapp_cost']??null),'messaging'=>cw_metric_value($r['messaging_conversations']??null),'messaging_cost'=>cw_metric_value($r['messaging_cost']??null),'frequency'=>$reach!==null&&$reach>0&&$impr!==null?$impr/$reach:null,'cpc'=>$clicks!==null&&$clicks>0&&$spend!==null?$spend/$clicks:null];
}
function exd_value(?float $n,string $key,string $currency):string{
 if($n===null)return 'N/A';
 if(in_array($key,['spend','cpm','cpr','cpc','messaging_cost'],true))return ($currency!==''?$currency:'Currency unknown').' '.number_format($n,2);
 if($key==='ctr')return number_format($n,2).'%';
 return number_format($n,$key==='frequency'?2:0);
}
function exd_delta(?float $n,?float $prev,string $key):string{
 if($n===null||$prev===null)return 'Prior day unavailable';
 if($key==='ctr')return sprintf('%+.2f pp',$n-$prev).' vs prior day';
 if($prev<=0)return $n===0.0?'No change vs prior day':'Prior day zero';
 return sprintf('%+.1f%%',100*($n-$prev)/$prev).' vs prior day';
}
function exd_chart(array $days,string $end,string $currency):void{
 $endDate=DateTimeImmutable::createFromFormat('!Y-m-d',$end);
 if(!$endDate){echo '<p class="ex-empty">No completed account-day snapshots available.</p>';return;}
 $dates=[];$maxS=0.0;$maxR=0.0;
 for($i=6;$i>=0;$i--){$d=$endDate->modify('-'.$i.' days')->format('Y-m-d');$v=exd_values($days[$d]??[]);$dates[$d]=$v;$maxS=max($maxS,$v['spend']??0);$maxR=max($maxR,$v['reach']??0);}
 $maxS=$maxS>0?$maxS:1;$maxR=$maxR>0?$maxR:1;
 $hasData=false;foreach($dates as $v)if($v['spend']!==null||$v['reach']!==null)$hasData=true;
 if(!$hasData){echo '<p class="ex-empty">No spend or reach values in this period.</p>';return;}
 ?>
 <div class="ex-legend"><span><i style="background:#315d89"></i>Spend (<?=h($currency!==''?$currency:'currency unknown')?>), left axis</span><span><i style="background:#17766c"></i>Daily reach, right axis</span></div>
 <svg class="ex-chart" viewBox="0 0 750 200" role="img" aria-label="Daily spend bars and daily reach line over seven calendar days. Missing days have no mark. Exact values in the table below." preserveAspectRatio="xMidYMid meet">
 <?php for($i=0;$i<=4;$i++):$y=156-$i*34;?><line x1="60" y1="<?=$y?>" x2="681" y2="<?=$y?>" stroke="#dce5ef"/><text x="54" y="<?=$y+4?>" text-anchor="end"><?=h(number_format($maxS*$i/4,2))?></text><text x="688" y="<?=$y+4?>"><?=h(number_format($maxR*$i/4,0))?></text><?php endfor;?>
 <?php $i=0;$prior=null;foreach($dates as $day=>$v):$x=104+$i*89;$s=$v['spend'];$r=$v['reach'];if($s!==null):$bh=136*$s/$maxS;?><rect x="<?=$x-18?>" y="<?=h(156-$bh)?>" width="36" height="<?=h($bh)?>" rx="2" fill="#315d89"><title><?=h($day.' spend '.exd_value($s,'spend',$currency))?></title></rect><?php endif;if($r!==null):$y=156-136*$r/$maxR;if($prior!==null):?><line x1="<?=$prior[0]?>" y1="<?=h($prior[1])?>" x2="<?=$x?>" y2="<?=h($y)?>" stroke="#17766c" stroke-width="2.5"/><?php endif;?><circle cx="<?=$x?>" cy="<?=h($y)?>" r="4" fill="#17766c" stroke="white" stroke-width="1.5"><title><?=h($day.' reach '.exd_value($r,'reach',$currency))?></title></circle><?php $prior=[$x,$y];else:$prior=null;endif;?><text x="<?=$x?>" y="176" text-anchor="middle"><?=h(substr($day,5))?></text><?php $i++;endforeach;?>
 </svg>
 <details><summary>Exact daily values · missing days are N/A</summary><div class="ex-table wide"><table><thead><tr><th>Date</th><th>Spend</th><th>Reach</th><th>Impressions</th><th>All clicks</th></tr></thead><tbody><?php foreach($dates as $day=>$v):?><tr><td><?=h($day)?></td><?php foreach(['spend','reach','impressions','clicks'] as $k):?><td><?=h(exd_value($v[$k],$k,$currency))?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div></details>
 <p class="ex-note">Two separate scales. Daily reach is not summed across days; missing observations break the line. Historical snapshots may be revised by the provider; a completed calendar date does not guarantee that its stored observation was fetched after the day closed.</p>
 <?php
}
function exd_open(string $title,int $number=0):void{?><section class="ex-panel ex-section"><h2><?php if($number):?><span class="ex-number"><?=$number?></span><?php endif;?><?=h($title)?></h2><div class="ex-inner"><?php }
function exd_close():void{echo '</div></section>';}
function exd_kv(string $label,string $value):void{?><div class="ex-kv"><span><?=h($label)?></span><strong><?=h($value)?></strong></div><?php }
function exd_link(string $url,string $label):void{?><div class="ex-links"><a href="<?=h($url)?>"><?=h($label)?> →</a></div><?php }
function exd_render(array $client,array $accounts,array $insights,array $objects,array $fund,array $fees,array $counts,array $statuses,array $modules,?array $report,array $actions,int $id,int $accountId,string $mode='today'):void{
 $account=null;foreach($accounts as $a)if((int)$a['id']===$accountId){$account=$a;break;}
 $currency=(string)($account['currency']??'');$tzName=(string)($account['account_timezone']??'');
 $knownZone=true;try{$tz=new DateTimeZone($tzName!==''?$tzName:'UTC');if($tzName==='')$knownZone=false;}catch(Throwable $e){$tz=new DateTimeZone('UTC');$knownZone=false;}
 $mode=$mode==='yesterday'?'yesterday':'today';
 $now=new DateTimeImmutable('now',$tz);
 $period=exd_period($knownZone?$insights:[],$accountId,$now,$mode);
 $days=$period['days'];$day=$knownZone?$period['day']:'';
 $current=$period['row'];$v=exd_values($current);$p=exd_values($period['prior']);
 $age=exd_age($account['last_sync_at']??null,$now->getTimestamp());
 $rowAge=exd_age($current['fetched_at']??null,$now->getTimestamp());
 $stale=($account['sync_state']??'')!=='connected'||empty($account['sync_requested'])||$age===null||$age>=30||$rowAge===null||$rowAge>=30;
 $priorFull=exd_values($days[$period['yesterday']]??[]);
 $campaigns=array_values(array_filter($objects,fn($o)=>(int)$o['account_id']===$accountId&&$o['object_type']==='campaign'));
 $active=count(array_filter($campaigns,fn($o)=>($o['effective_status']??null)==='ACTIVE'));
 $approved=cw_metric_value($fund['Budget approved']??null);$recharge=cw_metric_value($fund['Recharge confirmed']??null);$recorded=cw_metric_value($fund['Spend recorded']??null);
 $pct=$approved!==null&&$approved>0&&$recorded!==null?100*$recorded/$approved:null;
 $leadTotal=array_key_exists('leads',$counts)?(int)$counts['leads']:0;
 $reportUrl='marketing.php?client='.$id.'#report-centre';
 ?>
 <div class="exd">
 <div class="ex-head"><div><div class="ex-brand">CROWNSTUN <small>STRATEGY GROUP</small></div><h2 class="ex-title"><?=h($client['name'])?> · Meta Ads Executive Intelligence</h2><p class="ex-meta">Executive monitoring · latest synchronized provider snapshots · <?=h($tzName!==''?$tzName:'provider timezone unverified')?></p></div>
 <form class="ex-filter" method="get"><input type="hidden" name="tab" value="overview"><input type="hidden" name="client" value="<?=h($id)?>"><label>Advertising account<select name="account"><?php foreach($accounts as $a):?><option value="<?=h($a['id'])?>" <?=(int)$a['id']===$accountId?'selected':''?>><?=h($a['label'])?></option><?php endforeach;?></select></label><label>Period<select name="period"><option value="today" <?=$mode==='today'?'selected':''?>>Today · partial</option><option value="yesterday" <?=$mode==='yesterday'?'selected':''?>>Yesterday · complete calendar day</option></select></label><button <?=$accounts?'':'disabled'?>>Apply view</button></form></div>
 <?php if($account&&$account['sync_requested']):?><form method="post" action="<?=h('marketing-suite.php?'.http_build_query(['tab'=>'overview','client'=>$id,'account'=>$accountId,'period'=>$mode]))?>" class="ex-filter" style="margin:8px 0 12px"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="refresh_meta"><input type="hidden" name="account" value="<?=h($accountId)?>"><input type="hidden" name="period" value="<?=h($mode)?>"><button type="submit">Sync now · Meta</button><small>Read-only account metrics · no ad changes</small></form><?php endif;?>
 <div class="ex-links"><a href="<?=h(ms_url('analytics',$id))?>">Performance details →</a><a href="<?=h($reportUrl)?>">Report centre →</a><a href="marketing.php?client=<?=h($id)?>#recipients">Email recipients →</a><a href="<?=h(ms_url('integrations',$id))?>">Connections →</a></div>
 
 <div class="ex-fresh <?=$stale?'ex-stale':'ex-current'?>" role="status">
 <strong><?=h(!$knownZone?'Account timezone unavailable':(!$current?'No snapshot for selected date':($stale?'Stored data — freshness warning':'Recently synchronized')))?></strong>
 <span>Last account sync: <?=h($account['last_sync_at']??'Never')?> UTC<?=h($age!==null?' · '.$age.' min ago':'')?> · Selected snapshot: <?=h($current['fetched_at']??'Unavailable')?> UTC</span>
 <?php if($stale):?><small>Use Sync now for a read-only account insights refresh, or check the 15-minute scheduled worker in Connections. Apply view only reloads saved records. Older data is never substituted for a missing selected day.</small><?php endif;?>
 </div>
 <div class="ex-strip">At a Glance — Account performance <span><?=h($day!==''?$day.($mode==='today'?' · partial provider day':' · completed provider calendar day'):'No verified completed day')?> · <?=h($account['label']??'No account')?></span></div>
 <div class="ex-kpis"><?php foreach(['spend'=>'Spend','reach'=>'Reach','impressions'=>'Impressions','clicks'=>'All clicks','ctr'=>'CTR (all)','cpm'=>'CPM','conversations'=>'WhatsApp enquiries','cpr'=>'Cost per enquiry'] as $k=>$name):?><div class="ex-kpi"><small><?=h($name)?></small><strong><?=h(exd_value($v[$k],$k,$currency))?></strong><em><?=h(in_array($k,['conversations','cpr'],true)&&$v[$k]===null?'WhatsApp-specific result unavailable':($mode==='today'?'Partial day · no full-day comparison':exd_delta($v[$k],$p[$k],$k)))?></em></div><?php endforeach;?></div>
 <?php if($knownZone):
 $todayRow=exd_period($insights,$accountId,$now,'today')['row'];$todayValues=exd_values($todayRow);
 $yesterdayRow=exd_period($insights,$accountId,$now,'yesterday')['row'];$yesterdayValues=exd_values($yesterdayRow);
 $prevDate=$now->modify('-2 days')->format('Y-m-d');$prevValues=exd_values($days[$prevDate]??[]);
 ?><section class="ex-panel ex-section"><h2>Day-on-day performance · completed day vs prior day</h2><div class="ex-inner"><div class="ex-table wide"><table><thead><tr><th>Metric</th><th><?=h($prevDate)?> · completed</th><th><?=h($period['yesterday'])?> · completed</th><th>Day-on-day</th><th><?=h($period['today'])?> · partial</th></tr></thead><tbody>
 <?php foreach(['spend'=>'Spend','reach'=>'Reach','impressions'=>'Impressions','clicks'=>'All clicks','ctr'=>'CTR (all)','cpm'=>'CPM','frequency'=>'Frequency','cpc'=>'Cost per all click','conversations'=>'WhatsApp enquiries','cpr'=>'Cost per enquiry'] as $k=>$label):?><tr><td><?=h($label)?></td><td><?=h(exd_value($prevValues[$k],$k,$currency))?></td><td><?=h(exd_value($yesterdayValues[$k],$k,$currency))?></td><td><?=h(exd_delta($yesterdayValues[$k],$prevValues[$k],$k))?></td><td><?=h(exd_value($todayValues[$k],$k,$currency))?></td></tr><?php endforeach;?>
 </tbody></table></div><p class="ex-note">Completed dates use the account timezone. Today is partial and is not compared against a full day. Missing fields remain N/A. The 8 AM archived report above is a separate frozen observation.</p></div></section><?php endif;?>
 <section class="ex-panel"><h2>Spend &amp; Reach Timeline — last seven completed dates</h2><div class="ex-inner"><?php exd_chart($days,$knownZone?$period['yesterday']:'',$currency);?></div></section>
 <section class="ex-panel ex-section"><h2>Messaging performance · verified provider actions</h2><div class="ex-inner"><div class="ex-kpis">
 <?php foreach(['conversations'=>'WhatsApp enquiries','cpr'=>'Cost per WhatsApp enquiry','messaging'=>'All messaging conversations','messaging_cost'=>'Cost per messaging conversation'] as $k=>$label):?><div class="ex-kpi"><small><?=h($label)?></small><strong><?=h(exd_value($v[$k],$k,$currency))?></strong><em><?=h($v[$k]===null?'Unavailable from provider':'Meta attributed messaging actions')?></em></div><?php endforeach;?>
 </div><p class="ex-note">Messaging last fetched: <?=h($current['messaging_fetched_at']??'Not yet synchronized')?> UTC. WhatsApp results use Meta's explicit destination breakdown or conversation results from verified WhatsApp-only ad sets (current destination configuration). Fallback unit cost uses spend for those same ad sets, not unrelated account expenditure. All messaging conversations can include Messenger and Instagram Direct and are not substituted for WhatsApp. An omitted action is not treated as zero.</p></div></section>
 <section class="ex-panel ex-section"><h2>Performance charts · last seven completed days</h2><div class="ex-inner"><div class="ex-visual-grid">
 <?php foreach(['spend'=>'Daily spend','reach'=>'Daily reach','impressions'=>'Daily impressions','clicks'=>'Daily all clicks','conversations'=>'Daily WhatsApp enquiries','cpr'=>'Cost per WhatsApp enquiry'] as $metric=>$label):$series=[];$max=0.0;for($i=6;$i>=0;$i--){$date=$now->modify('-'.($i+1).' days')->format('Y-m-d');$n=$knownZone?exd_values($days[$date]??[])[$metric]:null;$series[$date]=$n;if($n!==null)$max=max($max,$n);}?>
 <figure class="ex-visual"><figcaption><?=h($label)?></figcaption><div class="ex-bars" role="img" aria-label="<?=h($label.' by date; exact values are shown beside bars')?>"><?php foreach($series as $date=>$n):?><div class="ex-bar-row"><span><?=h(substr($date,5))?></span><div class="ex-bar-track" aria-hidden="true"><?php if($n!==null):?><i class="<?=h($metric)?>" style="width:<?=h(cw_percent($n,$max))?>%"></i><?php endif;?></div><strong><?=h(exd_value($n,$metric,$currency))?></strong></div><?php endforeach;?></div><p class="ex-note">Missing dates show N/A; no value is inferred.</p></figure>
 <?php endforeach;?>
 </div></div></section>
 <section class="ex-panel ex-section"><h2>Campaign and enquiry journey</h2><div class="ex-inner"><div class="ex-visual-grid">
 <figure class="ex-visual"><figcaption>Discovered campaign status</figcaption><?php $statusCounts=[];foreach($campaigns as $campaign){$state=(string)($campaign['effective_status']??'Unknown');$statusCounts[$state]=($statusCounts[$state]??0)+1;}if($statusCounts):foreach($statusCounts as $state=>$n):?><div class="ex-bar-row"><span><?=h($state)?></span><div class="ex-bar-track"><i style="width:<?=h(cw_percent((float)$n,(float)count($campaigns)))?>%"></i></div><strong><?=h($n)?></strong></div><?php endforeach;else:?><p class="ex-empty">No stored campaign status data.</p><?php endif;?><p class="ex-note">Counts are discovered campaign statuses, not delivery or performance.</p></figure>
 <figure class="ex-visual"><figcaption>Enquiry journey · selected date</figcaption><div class="ex-journey"><?php foreach(['Ad reach'=>'reach','All clicks'=>'clicks','WhatsApp enquiries'=>'conversations'] as $label=>$key):?><div><span><?=h($label)?></span><strong><?=h(exd_value($v[$key],$key,$currency))?></strong></div><?php endforeach;?><div><span>Attributed bookings</span><strong>N/A</strong></div></div><p class="ex-note">Independent measures, not a tracked conversion funnel. Missing conversions are not zero.</p></figure>
 </div></div></section>
 <section class="ex-panel ex-section"><h2>Daily management report · 8 AM IST edition</h2><div class="ex-inner">
 <?php if($report&&!empty($report['id'])):$preview='marketing-daily-preview.php?'.http_build_query(['client'=>$id,'report'=>$report['id']]);?>
 <div class="ex-links"><a href="<?=h($preview)?>" target="_blank" rel="noopener noreferrer">Open latest archived report in full screen →</a><a href="<?=h($reportUrl)?>">Report and delivery history →</a></div>
 <p class="ex-note">Latest archived daily report date: <?=h($report['report_date'])?>. This is the stored report edition, not a live refresh or proof of 8 AM delivery. The synchronized metrics below have their own timestamps.</p>
 <details class="ex-report-details"><summary>Expand original report preview</summary><iframe title="Latest archived daily marketing report" src="<?=h($preview)?>" sandbox="" referrerpolicy="no-referrer" style="width:100%;height:clamp(500px,78vh,1000px);border:1px solid var(--ex-line);border-radius:8px;background:#fff;display:block" loading="lazy"></iframe></details>
 <?php else:?><p class="ex-empty">No daily report has been archived for this client. The original 8 AM report will appear here only after the authorized reporting process archives it. No report content is fabricated.</p><?php exd_link($reportUrl,'Check report archive and delivery');endif;?>
 </div></section>
 <div class="ex-three">
 <section class="ex-panel"><h3>Campaign Performance</h3><div class="ex-inner"><p class="ex-note">Latest discovered campaign status (up to four, not ranked by performance); performance by campaign is not synced.</p><?php if($campaigns):?><div class="ex-table"><table><thead><tr><th>Campaign</th><th>Effective status</th></tr></thead><tbody><?php foreach(array_slice($campaigns,0,4) as $c):?><tr><td><?=h($c['name'])?></td><td><span class="ex-tag"><?=h($c['effective_status']??'Unknown')?></span></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="ex-empty">No discovered campaigns in the stored selection.</p><?php endif;exd_link(ms_url('discovery',$id),'Campaign details');?></div></section>
 <section class="ex-panel"><h3>Conversion Journey</h3><div class="ex-inner"><?php foreach(['Ad reach'=>$v['reach'],'All clicks'=>$v['clicks'],'Enquiries'=>$v['conversations'],'Assessment bookings'=>null] as $label=>$n):?><div class="ex-stage"><span><?=h($label)?></span><strong><?=h(exd_value($n,'reach',$currency))?></strong></div><?php endforeach;?><p class="ex-note">Independent counts, not a tracked funnel. All clicks are not link clicks. No attributed bookings available.</p></div></section>
 <section class="ex-panel"><h3>Audience Insights</h3><div class="ex-inner"><p class="ex-empty">Gender and age distribution not stored in account snapshots. See the detailed daily intelligence report when available.</p><?php exd_link($reportUrl,'Audience report');?></div></section>
 </div>
 <div class="ex-three">
 <section class="ex-panel"><h3>Placements &amp; Device Breakdown</h3><div class="ex-inner"><p class="ex-empty">Platform, placement and device breakdowns are not synced to the portal. No estimated shares.</p><?php exd_link($reportUrl,'Detailed report');?></div></section>
 <section class="ex-panel"><h3>Local Performance</h3><div class="ex-inner"><p class="ex-empty">Measured geographic delivery and target coordinates are not available in stored snapshots. No inferred local heatmap.</p><?php exd_link(ms_url('seo',$id),'Local marketing register');?></div></section>
 <section class="ex-panel"><h3>Insights &amp; Actions</h3><div class="ex-inner"><?php if($actions):?><ul class="ex-list"><?php foreach(array_slice($actions,0,3) as $a):?><li><?=h($a['title'])?> · <?=h($a['status'])?></li><?php endforeach;?></ul><?php else:?><p class="ex-empty">No current action records in this selection.</p><?php endif;exd_link(ms_url('actions',$id),'Action register');?></div></section>
 </div>
 <?php exd_open('Executive Summary & KPI Snapshot',1);?>
 <div class="ex-two"><div><?php exd_kv('Average frequency',exd_value($v['frequency'],'frequency',$currency));exd_kv('Cost per all click',exd_value($v['cpc'],'cpc',$currency));?></div><div><?php exd_kv('Account connection',(string)($account['sync_state']??'Unregistered'));exd_kv('Last successful sync (UTC)',(string)($account['last_sync_at']??'Never'));exd_kv('Snapshot fetched (UTC)',(string)($current['fetched_at']??'Not available'));?></div></div>
 <p class="ex-note"><?=h(!$current?'No data stored for the selected date. Older values are not substituted.':($mode==='today'?'Current-day metrics are partial and use the latest stored provider observation.':'Completed-day metrics use stored provider observations, not a live API refresh.'))?> <?=h($knownZone?'':'Account timezone is unverified; daily KPIs are withheld.')?></p><?php exd_close();?>
 <?php exd_open('Budget & Pacing Report',2);?>
 <div class="ex-two"><div><?php foreach(['Approved budget'=>$approved,'Confirmed recharge'=>$recharge,'Recorded spend'=>$recorded,'Fees received'=>cw_metric_value($fees['Fee received']??null),'Agency expenses'=>cw_metric_value($fees['Agency expense']??null)] as $label=>$n)exd_kv($label,exd_value($n,'spend','INR'));?></div><div><?php exd_kv('Recorded budget utilization',$pct===null?'N/A':number_format($pct,1).'%');if($pct!==null):?><div class="ex-bar"><i style="width:<?=h(min(100,$pct))?>%"></i></div><?php endif;?><p class="ex-note">Client-wide manual ledger, current IST month. Not a Meta wallet balance or verified account budget. No automatic recharge.</p><?php exd_link(ms_url('budget',$id),'Budget & funding');?></div></div><?php exd_close();?>
 <?php exd_open('Campaign & Ad Set Breakdown',3);?>
 <div class="ex-two"><div><?php exd_kv('Campaigns in stored selection (max 1,000 objects)',(string)count($campaigns));exd_kv('Effective ACTIVE (stored)',(string)$active);exd_kv('Ad sets in stored selection',(string)count(array_filter($objects,fn($o)=>(int)$o['account_id']===$accountId&&$o['object_type']==='adset')));?></div><div><p class="ex-note">ACTIVE is not proof of delivery. Individual campaign spend, CTR and enquiries are not available in the sync. No top/low performer inferred.</p><?php exd_link(ms_url('discovery',$id),'All discovered objects');?></div></div><?php exd_close();?>
 <?php exd_open('Creative & Ad Format Performance',4);?>
 <div class="ex-two"><div><?php exd_kv('Creative library records',(string)($counts['assets']??0));exd_kv('Content calendar records',(string)($counts['content']??0));?></div><div><p class="ex-note">Manual register counts only; format-specific performance requires provider breakdowns.</p><?php exd_link(ms_url('assets',$id),'Creative library');?></div></div><?php exd_close();?>
 <?php exd_open('Audience, Demographics & Placement Breakdown',5);?>
 <p class="ex-note">See Audience Insights and Placements panels above. Detailed breakdowns are not stored by the current sync. The daily report is the separate source for these breakdowns.</p><?php exd_link($reportUrl,'Open report archive');exd_close();?>
 <?php exd_open('Conversion & Funnel / Lead Quality',6);?>
 <div class="ex-two"><div><?php foreach($modules['leads']['statuses'] as $stage):$n=(int)($statuses[$stage]??0);exd_kv($stage,(string)$n);if($leadTotal>0):?><div class="ex-bar"><i style="width:<?=h(cw_percent((float)$n,(float)$leadTotal))?>%"></i></div><?php endif;endforeach;?></div><div><p class="ex-note">Client-wide CRM register · <?=h($leadTotal)?> recorded entries. These are not attributed advertising conversions or a completed-calendar-day booking count. Zero records does not prove zero real enquiries.</p><?php exd_link(ms_url('leads',$id),'Lead records');?></div></div><?php exd_close();?>
 <?php exd_open('Insights, Learnings & Next Steps',7);?>
 <div class="ex-two"><div><?php exd_kv('Latest archived report',(string)($report['report_date']??'Not archived'));exd_kv('SMTP accepted / registered',isset($report['accepted'],$report['recipients'])?($report['accepted'].' / '.$report['recipients']):'N/A');?><p class="ex-note">Accepted means SMTP accepted, not confirmed inbox delivery.</p><?php exd_link($reportUrl,'Report history');?></div><div><?php exd_kv('Competitor intelligence records',(string)($counts['competitors']??0));exd_link(ms_url('competitors',$id),'Competitor intelligence');?><p class="ex-note">Review report findings before changing campaign settings.</p></div></div><?php exd_close();?>
 <?php exd_open('Optimisation Recommendations & Management Action Plan',8);?>
 <?php if($actions):?><div class="ex-table wide"><table><thead><tr><th>Action</th><th>Status</th><th>Review date</th><th>Priority</th><th>Owner</th><th>KPI</th></tr></thead><tbody><?php foreach($actions as $a):$details=json_decode($a['details_json']??'',true);if(!is_array($details))$details=[];?><tr><td><?=h($a['title'])?></td><td><?=h($a['status'])?></td><td><?=h($a['event_date']??'—')?></td><td><?=h($details['priority']??'—')?></td><td><?=h($details['owner']??'—')?></td><td><?=h($details['kpi']??'—')?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="ex-empty">No recommendations recorded in the workspace. Consult the daily report for current analysis.</p><?php endif;exd_link(ms_url('actions',$id),'Manage recommendations');exd_close();?>
 <?php exd_open('Management decision & data assurance');?>
 <p class="ex-note">The daily report contains the approved recommendations, campaign-by-campaign budget and targeting analysis, advantages and disadvantages, wallet reconciliation and competitor intelligence when available. These are not automatically inferred from incomplete account snapshots. No recommendation changes an ad, budget, targeting or payment.</p>
 <?php exd_kv('Daily report edition',(string)($report['report_date']??'Not archived'));exd_kv('Live snapshot date',$day!==''?$day:'Unavailable');exd_kv('Live snapshot UTC',(string)($current['fetched_at']??'Unavailable'));exd_link($reportUrl,'Report archive and data assurance');exd_close();?>
 <?php exd_open('Workspace registers');?>
 <div class="ex-register"><?php foreach($modules as $k=>$m):?><a href="<?=h(ms_url($k,$id))?>"><?=h($m['name'])?><small><?=h($counts[$k]??0)?> active records</small></a><?php endforeach;?></div><p class="ex-note">Read-only executive view. Management registers are manually maintained. No ad, payment or publication action is performed here.</p><?php exd_close();?>
 </div>
 <?php
}
