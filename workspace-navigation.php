<?php
declare(strict_types=1);
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){http_response_code(403);exit;}
/** Shared navigation for private Crownstun administration pages. */
function crown_module_sidebar(string $active):void{
 $items=[
 'crm'=>['/admin.php#overview','Website & CRM','M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
 'marketing'=>['/marketing-suite.php','Marketing','M3 3v18h18 M7 16v-4 M12 16V8 M17 16V4'],
 'training'=>['/fusion-fresh-microgreens/admin.php','Training Courses','M2 9l10-5 10 5-10 5-10-5z M6 11v5c3.5 3 8.5 3 12 0v-5 M22 9v7']
 ];
 ?><aside class="sidebar cw-module-sidebar"><div class="cw-module-brand"><svg viewBox="0 0 84 68" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="6" stroke-linejoin="round" stroke-linecap="round"><path d="M13 45L6 17L26 30L42 8L58 30L78 17L71 45H13Z"/><path d="M14 53H70M21 61H63"/></svg><div><strong>CROWNSTUN</strong><small>STRATEGY GROUP</small></div></div><p class="cw-module-caption">AGENCY WORKSPACE</p><nav aria-label="Main business modules"><?php foreach($items as $key=>[$url,$label,$path]):?><a href="<?=h($url)?>" data-module="<?=h($key)?>" class="<?=$active===$key?'active':''?>" <?=$active===$key?'aria-current="page"':''?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="<?=h($path)?>"/></svg><span><?=h($label)?></span></a><?php endforeach;?></nav><div class="cw-module-foot"><a href="https://website.crownstun.com/" target="_blank" rel="noopener noreferrer">Public website ↗</a><a href="https://microgreens.crownstun.com/fusion-fresh-microgreens/index.html" target="_blank" rel="noopener noreferrer" style="margin-top:8px">Training website ↗</a><a href="https://marketing.crownstun.com/" target="_blank" rel="noopener noreferrer" style="margin-top:8px">Marketing website ↗</a><a href="https://marketing.crownstun.com/marketing-client.php" target="_blank" rel="noopener noreferrer" style="margin-top:8px">Marketing client portal ↗</a><a href="https://skillsincubator.crownstun.com/" target="_blank" rel="noopener noreferrer" style="margin-top:8px">Skills Incubator ↗</a><a href="https://candle.crownstun.com/" target="_blank" rel="noopener noreferrer" style="margin-top:8px">Roselle Candle Atelier ↗</a><small>Private administrator workspace</small></div></aside><?php
}
function crown_marketing_tabs(string $active,int $client=0):void{
 $groups=[
 'Overview'=>['overview'=>'Dashboard'],
 'Operations'=>['campaigns'=>'Campaign plans','leads'=>'Leads & conversions','budget'=>'Budget & funding','content'=>'Content calendar','assets'=>'Creative library'],
 'Intelligence'=>['discovery'=>'Campaign discovery','analytics'=>'Performance analytics','seo'=>'SEO & local marketing','competitors'=>'Competitor intelligence','actions'=>'Suggestions & improvements'],
 'Reporting & admin'=>['reports'=>'Reports & clients','billing'=>'Billing & profitability','integrations'=>'Platform integrations']
 ];
 $current='Overview';
 foreach($groups as $group=>$links){if(isset($links[$active])){$current=$group;break;}}
 $urlFor=static function(string $key)use($client):string{
 $params=$key==='reports'?($client?['client'=>$client]:[]):(['tab'=>$key]+($client?['client'=>$client]:[]));
 return ($key==='reports'?'/marketing.php':'/marketing-suite.php').($params?'?'.http_build_query($params):'');
 };
 ?><nav class="cw-module-tabs cw-section-tabs" aria-label="Marketing workstreams"><?php foreach($groups as $label=>$links):?><a href="<?=h($urlFor(array_key_first($links)))?>" class="<?=$label===$current?'active':''?>" <?=$label===$current?'aria-current="true"':''?>><?=h($label)?></a><?php endforeach;?></nav><?php if(count($groups[$current])>1):?><nav class="cw-module-tabs cw-subsection-tabs" aria-label="<?=h($current)?> sections"><?php foreach($groups[$current] as $key=>$name):?><a href="<?=h($urlFor($key))?>" class="<?=$active===$key?'active':''?>" <?=$active===$key?'aria-current="page"':''?>><?=h($name)?></a><?php endforeach;?></nav><?php endif;
}
