<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
/* V6 intelligence: all chart series use exact-date, selected-account snapshots. */
function v6_metric(array $r,string $key):?float{
 $s=cw_metric_value($r['spend']??null);$l=cw_metric_value($r['inline_link_clicks']??md_action($r,'link_click'));$i=cw_metric_value($r['impressions']??null);
 $n=cw_metric_value(md_action($r,'onsite_conversion.messaging_conversation_started_7d'));
 return match($key){'messages'=>$n,'message_cost'=>$n!==null&&$n>0&&$s!==null?$s/$n:null,'link_clicks'=>$l,'link_cpc'=>$l!==null&&$l>0&&$s!==null?$s/$l:null,'link_ctr'=>$i!==null&&$i>0&&$l!==null?100*$l/$i:null,default=>cw_metric_value($r[$key]??null)};
}
function v6_money(?float $n,string $currency):string{return $n===null?'N/A':($currency==='INR'?'₹':($currency?:'Currency unverified').' ').number_format($n,2);}
function v6_value(?float $n,string $key,string $currency):string{
 if(in_array($key,['spend','message_cost','link_cpc','cpr','cpm','cpc'],true))return v6_money($n,$currency);
 return $n===null?'N/A':number_format($n,in_array($key,['link_ctr','ctr','frequency'],true)?2:0).(in_array($key,['link_ctr','ctr'],true)?'%':'');
}
function v6_chart(array $rows,string $key,array $labels,string $currency,?float $target=null):void{
 $items=[];foreach($rows as $row){$n=v6_metric($row,$key);$items[]=[md_label($row,$labels),$n];}
 if(!$items){echo '<p class="ex-empty">No observations for the selected date.</p>';return;}
 $max=max(1.0,$target??0,...array_map(fn($x)=>$x[1]??0,$items));
 foreach(array_slice($items,0,15) as [$label,$n]):?><div class="v6-bar"><span><?=h($label)?></span><div class="v6-track"><?php if($n!==null):?><i style="width:<?=h(cw_percent($n,$max))?>%;background:<?=$target!==null&&$n>$target?'#b96b16':'#178b82'?>"></i><?php endif;if($target!==null):?><em style="left:<?=h(cw_percent($target,$max))?>%"></em><?php endif;?></div><b><?=h(v6_value($n,$key,$currency))?></b></div><?php endforeach;
 if(count($items)>15)echo '<p class="ex-note">First 15 rows; all records in supporting tables.</p>';
}
function v6_trend(array $days,string $end,string $key,string $currency,array $links):void{
 if($end===''){echo '<p class="ex-empty">Account timezone unavailable.</p>';return;}
 $last=DateTimeImmutable::createFromFormat('!Y-m-d',$end);if(!$last)return;
 $items=[];for($i=6;$i>=0;$i--){$day=$last->modify('-'.$i.' days')->format('Y-m-d');$v=exd_values($days[$day]??[]);$n=$key==='link_clicks'?v6_metric($links[$day]??[],'link_clicks'):($v[$key]??null);$items[]=[$day,$n];}
 $max=max(1.0,...array_map(fn($x)=>$x[1]??0,$items));
 ?><div class="v6-timeline"><?php foreach($items as [$day,$n]):?><div><b><?=h(v6_value($n,$key,$currency))?></b><div class="v6-column"><?php if($n!==null):?><i style="height:<?=h(cw_percent($n,$max))?>%"></i><?php else:?><span>—</span><?php endif;?></div><small><?=h(substr($day,5))?></small></div><?php endforeach;?></div><p class="ex-note">Seven completed dates · missing dates remain N/A.</p><?php
}
function v6_budgets(array $objects,string $currency):array{
 // Graph budget fields use minor units; only INR is converted here. Current config, not approval or historical spend cap.
 if($currency!=='INR')return [];
 $campaign=[];$sets=[];
 foreach($objects as $o){if(($o['effective_status']??'')!=='ACTIVE')continue;$x=json_decode($o['attributes_json']??'',true);if(!is_array($x))continue;$external=(string)($o['external_id']??'');$n=cw_metric_value($x['daily_budget']??null);
 if(($o['object_type']??'')==='campaign')$campaign[$external]=['budget'=>$n!==null&&$n>0?$n/100:null,'name'=>$o['name']??$external,'lifetime'=>cw_metric_value($x['lifetime_budget']??null)];
 elseif(($o['object_type']??'')==='adset')$sets[(string)($x['campaign_id']??'')][]=[$n!==null&&$n>0?$n/100:null,cw_metric_value($x['lifetime_budget']??null)];}
 $out=[];foreach($campaign as $cid=>$row){if(($row['lifetime']??0)>0)continue;if($row['budget']!==null){$out[$cid]=$row;continue;}if(empty($sets[$cid]))continue;$sum=0.0;$ok=true;foreach($sets[$cid] as [$b,$life]){if($b===null||($life??0)>0){$ok=false;break;}$sum+=$b;}if($ok)$out[$cid]=['budget'=>$sum,'name'=>$row['name']];}return $out;
}
function v6_whatsapp_rows(array $rows,array $targeting):array{
 $allowed=[];foreach($targeting as $t)if(strtoupper((string)($t['destination_type']??''))==='WHATSAPP'&&strtoupper((string)($t['optimization_goal']??''))==='CONVERSATIONS')$allowed[(string)($t['id']??'')]=true;
 return array_values(array_filter($rows,fn($r)=>isset($allowed[(string)($r['adset_id']??'')])));
}
function v6_matrix(array $rows,string $currency,float $target):void{
 $points=[];foreach($rows as $r){$c=v6_metric($r,'message_cost');$n=v6_metric($r,'messages');if($c!==null&&$n!==null&&$n>0)$points[]=[md_label($r,['ad_name','adset_name']),$c,$n];}
 if(!$points){echo '<p class="ex-empty">Verified comparable WhatsApp ad observations required.</p>';return;}
 $mx=max($target*1.2,1,...array_column($points,1));$my=max(1,...array_column($points,2))*1.2;
 ?><svg class="v6-matrix" viewBox="0 0 600 245" role="img" aria-label="WhatsApp message cost and count scatter plot"><rect x="56" y="15" width="520" height="180" fill="none" stroke="currentColor" opacity=".25"/><line x1="<?=h(56+520*$target/$mx)?>" x2="<?=h(56+520*$target/$mx)?>" y1="15" y2="195" stroke="#b7872b" stroke-dasharray="5 4"/><?php foreach($points as $i=>[$label,$c,$n]):?><circle cx="<?=h(56+520*$c/$mx)?>" cy="<?=h(195-180*$n/$my)?>" r="8" fill="<?=$c<=$target?'#178b82':'#b96b16'?>"><title><?=h($label.' · '.v6_money($c,$currency).' · '.$n.' messages')?></title></circle><text x="<?=h(56+520*$c/$mx)?>" y="<?=h(181-180*$n/$my)?>" text-anchor="middle" fill="currentColor" font-size="12"><?=h($i+1)?></text><?php endforeach;?><text x="56" y="212" fill="currentColor" font-size="11">0</text><text x="576" y="212" text-anchor="end" fill="currentColor" font-size="11"><?=h(v6_money($mx,$currency))?></text><text x="316" y="237" text-anchor="middle" fill="currentColor" font-size="12">Cost per conversation (dashed = scenario target)</text><text x="44" y="21" text-anchor="end" fill="currentColor" font-size="11"><?=h(number_format($my,1))?></text><text x="12" y="105" fill="currentColor" font-size="11" transform="rotate(-90 12 105)" text-anchor="middle">Conversations</text></svg>
 <?php foreach($points as $i=>[$label,$c,$n]):?><p class="ex-note"><?=h(($i+1).'. '.$label.' · '.v6_money($c,$currency).' · '.number_format($n).' messages')?></p><?php endforeach;
}
function v6_scenario(mixed $raw,float $default,float $max):float{return is_scalar($raw)&&is_numeric($raw)&&is_finite((float)$raw)&&(float)$raw>0&&(float)$raw<=$max?(float)$raw:$default;}
function v6_intelligence(array $a,array $data,array $health,array $objects,array $v,array $days,array $p,string $day,string $mode,string $currency,int $id,int $accountId):void{
 $campaign=v5_rows($data,'campaign',$day);$sets=v5_rows($data,'adset',$day);$ads=v5_rows($data,'ad',$day);
 $targeting=$data['targeting']['rows']??[];$waSets=v6_whatsapp_rows($sets,$targeting);$waAds=v6_whatsapp_rows($ads,$targeting);
 $links=[];foreach($data['links']['rows']??[] as $row)if(isset($row['date_start'])&&($row['date_stop']??'')===$row['date_start'])$links[$row['date_start']]=$row;
 $link=$links[$day]??[];$budgets=v6_budgets($objects,$currency);$budgetTotal=array_sum(array_column($budgets,'budget'));
 $target=v6_scenario($_GET['v6_target']??null,30,1000000);$plan=v6_scenario($_GET['v6_budget']??null,$budgetTotal>0?$budgetTotal:400,10000000);
 $score=cw_metric_value($data['opportunity']['rows'][0]['score']??null);if($score!==null&&$score>100)$score=null;
 ?>
 <section class="v6-wrap" id="v6-intelligence">
 <div class="v6-head"><div><b>V6 · MANAGEMENT INTELLIGENCE</b><p>Performance review · <?=h($day?:'Date unavailable')?> · <?=h($mode==='today'?'Partial day':'Completed day')?></p></div><a href="#v6-plan">Planning simulator</a></div>
 <div class="v6-summary"><?php foreach(['frequency'=>'Frequency','link_clicks'=>'Link clicks','link_ctr'=>'Link CTR','link_cpc'=>'Cost / link click'] as $k=>$label):$n=$k==='frequency'?($v[$k]??null):v6_metric($link,$k);?><div><small><?=h($label)?></small><strong><?=h(v6_value($n,$k,$currency))?></strong></div><?php endforeach;?><div><small>Opportunity score · current</small><strong><?=h($score===null?'N/A':md_num($score,0).'/100')?></strong><small><?php if($score!==null):?>Observed <?=h($data['opportunity']['fetched_at']??'Unknown')?> UTC<?php else:?><?=h($health['opportunity']['detail']??'Not yet synchronized by website')?><?php endif;?></small><a href="https://adsmanager.facebook.com/adsmanager/manage/campaigns?act=<?=h($a['external_id']??'')?>" target="_blank" rel="noopener noreferrer">Review in Meta Ads Manager</a></div></div>
 <?php if(!empty($a['sync_requested'])):?><form method="post" class="ex-filter" action="<?=h('marketing-suite.php?'.http_build_query(['tab'=>'overview','client'=>$id,'account'=>$accountId,'period'=>$mode]))?>"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="refresh_meta"><input type="hidden" name="account" value="<?=h($accountId)?>"><input type="hidden" name="period" value="<?=h($mode)?>"><button name="dataset" value="links" type="submit">Sync link traffic</button><button name="dataset" value="opportunity" type="submit">Sync opportunity score</button></form><?php endif;?>
 <p class="ex-note">Link traffic observed: <?=h(isset($data['links']['fetched_at'])?$data['links']['fetched_at'].' UTC':'Not synchronized')?> · <?=h($health['links']['detail']??'No collection recorded')?>. Opportunity score is account-wide; website API access may differ from the authorized reporting connector.</p>
 <div class="v6-grid">
 <?php foreach(['spend'=>'Daily spend','impressions'=>'Daily impressions','link_clicks'=>'Daily link clicks','conversations'=>'Daily WhatsApp conversations','cpr'=>'Daily cost per enquiry','cpm'=>'Daily CPM'] as $k=>$label):v5_panel($label);v6_trend($days,$day!==''?$p['yesterday']:'',$k,$currency,$links);v5_end();endforeach;?>
 </div>
 <div class="v6-grid">
 <?php v5_panel('Campaign expenditure');v6_chart($campaign,'spend',['campaign_name'],$currency);v5_end();?>
 <?php v5_panel('WhatsApp ad-set conversations');v6_chart($waSets,'messages',['adset_name'],$currency);?><p class="ex-note">Current destination verified WhatsApp only. Historical configuration changes not audited.</p><?php v5_end();?>
 <?php v5_panel('WhatsApp cost per conversation');v6_chart($waSets,'message_cost',['adset_name'],$currency,$target);v5_end();?>
 <?php v5_panel('Campaign link CTR');v6_chart($campaign,'link_ctr',['campaign_name'],$currency);v5_end();?>
 <?php v5_panel('Campaign link CPC');v6_chart($campaign,'link_cpc',['campaign_name'],$currency);v5_end();?>
 <?php v5_panel('Ad efficiency matrix');v6_matrix($waAds,$currency,$target);v5_end();?>
 </div>
 <div class="v6-grid">
 <?php v5_panel('Budget pacing · current configured daily budgets');
 if(!$budgets)echo '<p class="ex-empty">No verified INR daily budget configuration.</p>';
 foreach($campaign as $cr){$b=$budgets[(string)($cr['campaign_id']??'')]['budget']??null;$s=v6_metric($cr,'spend');if($b===null||$s===null)continue;$pct=100*$s/$b;?>
 <div class="v6-budget"><b><?=h(md_label($cr,['campaign_name']))?></b><span><?=h(v6_money($s,$currency).' / '.v6_money($b,$currency).' · '.md_num($pct,1).'%')?></span><div class="v6-track"><i style="width:<?=h(min(100,$pct))?>%;background:<?=$pct>100?'#b96b16':'#178b82'?>"></i></div></div><?php }?><p class="ex-note">Current effective ACTIVE configuration, not historical approved plan. Daily spend may vary above nominal budget. Parent and child budgets not double counted.</p><?php v5_end();?>
 <?php v5_panel('Platform link cost');v6_chart(v5_rows($data,'platform',$day),'link_cpc',['publisher_platform'],$currency);v5_end();?>
 <?php v5_panel('Placement link cost');v6_chart(v5_rows($data,'positions',$day),'link_cpc',['platform_position'],$currency);v5_end();?>
 <?php v5_panel('Device link cost');v6_chart(v5_rows($data,'device',$day),'link_cpc',['impression_device'],$currency);v5_end();?>
 <?php v5_panel('Age-wise impression distribution');v5_bars(v5_rows($data,'age',$day),['age'],'impressions',true);?><p class="ex-note">Aggregate delivery; cells below 100 impressions withheld.</p><?php v5_end();?>
 <?php v5_panel('Gender distribution');v5_donut(v5_rows($data,'gender',$day),'gender','impressions',true);?><p class="ex-note">Shares of displayed privacy-safe rows.</p><?php v5_end();?>
 <?php v5_panel('Configured local targeting');if(!$targeting)echo '<p class="ex-empty">Targeting metadata not collected.</p>';foreach(array_slice($targeting,0,20) as $t){$locs=[];foreach($t['locations']??[] as $loc){$s=(string)($loc['name']??$loc['type']??'Unknown');if(isset($loc['radius']))$s.=' · '.$loc['radius'].' '.($loc['distance_unit']??'unit unverified');$locs[]=$s;}exd_kv((string)($t['name']??'Ad set'),$locs?implode('; ',$locs):'N/A');}?> <p class="ex-note">Configured locations, not actual delivered towns. See full targeting register for all rows.</p><?php v5_end();?>
 <?php v5_panel('Period performance');?><div class="ex-table"><table><thead><tr><th>Period</th><th>Spend</th><th>Reach</th><th>Impressions</th></tr></thead><tbody><?php foreach(['week_current','week_prior','month','year','lifetime'] as $k):$s=$data[$k]??[];$row=count($s['rows']??[])===1?$s['rows'][0]:[];?><tr><td><?=h(ms_detail_catalog()[$k])?><small><?=h(($s['period_start']??'N/A').' – '.($s['period_end']??'N/A'))?></small></td><td><?=h(v6_money(v6_metric($row,'spend'),$currency))?></td><td><?=h(md_num($row['reach']??null))?></td><td><?=h(md_num($row['impressions']??null))?></td></tr><?php endforeach;?></tbody></table></div><p class="ex-note">Provider aggregate reach only. Dates shown, not silently substituted.</p><?php v5_end();?>
 </div>
 <?php v5_panel('Management decisions · evidence-based suggestions');?>
 <div class="v6-grid">
 <div class="v6-decision"><b>01 · Cost efficiency</b><p><?php if($v['cpr']!==null):?>Observed cost <?=h(v6_money($v['cpr'],$currency))?> vs planning target <?=h(v6_money($target,$currency))?>. <?=$v['cpr']>$target?'Review creative, CTA and enquiry quality; prepare a controlled test.':'Monitor quality and retain the approved plan pending more evidence.'?><?php else:?>Verify WhatsApp result synchronization before assessing cost efficiency.<?php endif;?></p><small>Crownstun · Review 3–7 completed days · KPI: cost per qualified enquiry</small></div>
 <div class="v6-decision"><b>02 · Budget and delivery</b><p>Compare daily and weekly pacing against approved plans. Investigate differences, check billing and delivery status; do not infer waste from impression billing.</p><small>Crownstun · Daily · KPI: spend vs plan and message cost</small></div>
 <div class="v6-decision"><b>03 · Business outcomes</b><p>Reconcile anonymous aggregate qualified enquiries, bookings and revenue before claiming conversion efficiency or ROAS.</p><small>Client management · Weekly · KPI: verified booking rate</small></div>
 </div><p class="ex-note">Suggestions are read-only decision support, not applied ad changes. Low samples and partial days cannot establish causal differences.</p><?php v5_end();?>
 <div id="v6-plan"><?php v5_panel('Planning simulator · no changes to Meta');?>
 <form class="ex-filter v6-form" method="get" action="marketing-suite.php#v6-plan"><input type="hidden" name="tab" value="overview"><input type="hidden" name="client" value="<?=h($id)?>"><input type="hidden" name="account" value="<?=h($accountId)?>"><input type="hidden" name="period" value="<?=h($mode)?>"><label>Daily scenario budget (<?=h($currency?:'currency unverified')?>)<input type="number" name="v6_budget" min="0.01" max="10000000" step="0.01" value="<?=h($plan)?>" required></label><label>Scenario cost per enquiry<input type="number" name="v6_target" min="0.01" max="1000000" step="0.01" value="<?=h($target)?>" required></label><button type="submit">Calculate scenario</button></form>
 <div class="v6-summary"><div><small>Estimated enquiries / day</small><strong><?=h(md_num($plan/$target,1))?></strong></div><div><small>Estimated enquiries / 30 days</small><strong><?=h(md_num(30*$plan/$target,0))?></strong></div><div><small>Projected 30-day spend</small><strong><?=h(v6_money($plan*30,$currency))?></strong></div><div><small>Change vs observed unit cost</small><strong><?=h($v['cpr']!==null&&$v['cpr']>0?md_num(100*($target-$v['cpr'])/$v['cpr'],1).'%':'N/A')?></strong></div></div><p class="ex-note">Hypothetical arithmetic at constant unit cost, not a forecast or bid setting. Defaults are illustrative unless supported by current configuration. No data written.</p><?php v5_end();?></div>
 </section><?php
}
