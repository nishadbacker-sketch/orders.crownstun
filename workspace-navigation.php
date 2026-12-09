<?php
declare(strict_types=1);
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){http_response_code(403);exit;}
/** Shared navigation for private Crownstun administration pages. */
function crown_module_sidebar(string $active):void{
 if($active==='events')$active='training';
 $items=[
 'home'=>['/workspace.php','Management overview','M3 10l9-7 9 7v10h-6v-7H9v7H3z'],
 'crm'=>['/admin.php#overview','Website & CRM','M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
 'marketing'=>['/marketing-suite.php','Marketing','M3 3v18h18 M7 16v-4 M12 16V8 M17 16V4'],
 'training'=>['/fusion-fresh-microgreens/admin.php','Training & Events','M2 9l10-5 10 5-10 5-10-5z M6 11v5c3.5 3 8.5 3 12 0v-5 M22 9v7'],
 'notifications'=>['/notifications.php','WhatsApp Notifications','M21 11.5a8.5 8.5 0 0 1-8.5 8.5H12a9 9 0 0 1-4-.9L3 21l1.9-5A9 9 0 1 1 21 11.5z'],
 'finance'=>['/finance.php','Finance','M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h4']
 ];
 $theme=($_COOKIE['CROWNSTUN_WORKSPACE_THEME']??'light')==='dark'?'dark':'light';
 $returnTo=(string)($_SERVER['REQUEST_URI']??'/workspace.php');
 ?><aside class="sidebar cw-module-sidebar" data-cw-theme="<?=h($theme)?>"><a class="cw-skip-workspace" href="#cw-main">Skip to workspace content</a><div class="cw-module-brand"><a class="cw-module-brand-link" href="/workspace.php" aria-label="Crownstun Strategy Group management workspace"><img src="/assets/crownstun-official-horizontal.webp" alt="Crownstun Strategy Group" width="464" height="92" decoding="async"></a></div><p class="cw-module-caption">AGENCY WORKSPACE</p><nav aria-label="Main business modules"><?php foreach($items as $key=>[$url,$label,$path]):?><a href="<?=h($url)?>" data-module="<?=h($key)?>" class="<?=$active===$key?'active':''?>" <?=$active===$key?'aria-current="page"':''?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="<?=h($path)?>"/></svg><span><?=h($label)?></span></a><?php endforeach;?></nav><form class="cw-theme-switch" method="post" action="/workspace-theme.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="return_to" value="<?=h($returnTo)?>"><span class="cw-theme-label">Appearance</span><div class="cw-theme-options" role="group" aria-label="Workspace appearance"><button name="theme" value="light" type="submit" aria-pressed="<?=$theme==='light'?'true':'false'?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>Light</button><button name="theme" value="dark" type="submit" aria-pressed="<?=$theme==='dark'?'true':'false'?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 14.3A9 9 0 0 1 9.7 3.2 9 9 0 1 0 20.8 14.3Z"/></svg>Dark</button></div></form><div class="cw-module-foot"><a href="/workspace.php#website-directory">Public website directory ↗</a><form method="post" action="/admin.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button class="cw-module-signout" name="logout" value="1">Sign out</button></form><small>Private administrator workspace</small></div></aside><?php
}
function crown_marketing_tabs(string $active,int $client=0):void{
 $groups=[
 'Overview'=>['overview'=>'Dashboard'],
 'Operations'=>['campaigns'=>'Campaign plans','leads'=>'Leads & conversions','budget'=>'Budget & funding','content'=>'Content calendar','assets'=>'Creative library'],
 'Intelligence'=>['discovery'=>'Campaign discovery','analytics'=>'Performance analytics','search-console'=>'Search Console SEO','seo'=>'SEO & local marketing','competitors'=>'Competitor intelligence','actions'=>'Suggestions & improvements'],
 'Reporting & admin'=>['reports'=>'Reports & clients','billing'=>'Billing & profitability','integrations'=>'Platform integrations']
 ];
 $current='Overview';
 foreach($groups as $group=>$links){if(isset($links[$active])){$current=$group;break;}}
 $urlFor=static function(string $key)use($client):string{
 if($key==='search-console')return '/marketing-seo.php';
 $params=$key==='reports'?($client?['client'=>$client]:[]):(['tab'=>$key]+($client?['client'=>$client]:[]));
 return ($key==='reports'?'/marketing.php':'/marketing-suite.php').($params?'?'.http_build_query($params):'');
 };
 ?><nav class="cw-module-tabs cw-section-tabs" aria-label="Marketing workstreams"><?php foreach($groups as $label=>$links):?><a href="<?=h($urlFor(array_key_first($links)))?>" class="<?=$label===$current?'active':''?>" <?=$label===$current?'aria-current="true"':''?>><?=h($label)?></a><?php endforeach;?></nav><?php if(count($groups[$current])>1):?><nav class="cw-module-tabs cw-subsection-tabs" aria-label="<?=h($current)?> sections"><?php foreach($groups[$current] as $key=>$name):?><a href="<?=h($urlFor($key))?>" class="<?=$active===$key?'active':''?>" <?=$active===$key?'aria-current="page"':''?>><?=h($name)?></a><?php endforeach;?></nav><?php endif;
}

/** One navigation bar for the course register and its event operations. */
function crown_training_tabs(string $active):void{
 $base='/fusion-fresh-microgreens/admin.php?tab=';
 $items=['overview'=>[$base.'overview','Overview'],'courses'=>[$base.'courses','Courses & events'],'participants'=>[$base.'participants','Participants'],'payments'=>[$base.'payments','Payments & receipts'],'events'=>['/event-management.php','Event operations'],'profitability'=>[$base.'profitability','Profitability'],'reconciliation'=>[$base.'reconciliation','Reconciliation'],'settings'=>[$base.'settings','Payment testing']];
 ?><nav class="cw-module-tabs cw-section-tabs" aria-label="Training and event operations"><?php foreach($items as $key=>[$url,$label]):?><a href="<?=h($url)?>" class="<?=$active===$key?'active':''?>" <?=$active===$key?'aria-current="page"':''?>><?=h($label)?></a><?php endforeach;?></nav><?php
 if($active==='events'){?><nav class="cw-module-tabs cw-subsection-tabs" aria-label="NutriGrow event shortcuts"><a href="#event-seating">Seats &amp; check-in</a><a href="#event-preparation">Preparation</a><a href="#event-programme">Programme</a><a href="#event-sponsor">Sponsor</a><a href="#event-costs">Event costs</a><a href="/notifications.php">WhatsApp notifications ↗</a></nav><?php }
}
