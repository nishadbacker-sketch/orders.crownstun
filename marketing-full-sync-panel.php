<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
$syncAccount=null;foreach($executiveAccounts as $candidate)if((int)$candidate['id']===$executiveAccountId)$syncAccount=$candidate;
$syncCategories=['core'=>'Account totals, messaging and link traffic','discovery'=>'Campaign/ad-set/ad discovery']+ms_detail_catalog();
$syncMissing=[];$syncStored=0;
foreach(ms_detail_catalog() as $key=>$label){$s=$v5data[$key]??[];if(!empty($s['rows']))$syncStored++;else $syncMissing[]=$label;}
?>
<section class="card" id="v6-full-sync" aria-labelledby="v6-sync-title">
 <h2 id="v6-sync-title">V6 Data Readiness & Full Synchronization</h2>
 <p style="margin:8px 0">Detailed datasets containing stored rows: <b><?=h($syncStored)?> / <?=h(count(ms_detail_catalog()))?></b>. Stored rows may be for a different date. <?=h($v5error?:'')?></p>
 <?php if(!empty($v6Import)):?><p class="banner">Connector snapshot: <?=h($v6Import['date'])?> · observed <?=h($v6Import['observed'])?> · imported <?=h($v6Import['stored'])?> UTC. Fallback categories: <?=h(implode(', ',$v6Import['used'])?:'none; direct data available')?>. This is a dated import, not a live website API sync.</p><?php endif;?>
 <?php if($syncAccount):?><details><summary>Import verified Meta connector snapshot (fallback)</summary><form class="ex-filter" method="post" enctype="multipart/form-data" action="<?=h('marketing-suite.php?'.http_build_query(['tab'=>'overview','client'=>$id,'account'=>$executiveAccountId,'period'=>$v5mode]))?>"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="import_connector"><input type="hidden" name="account" value="<?=h($executiveAccountId)?>"><input type="hidden" name="period" value="<?=h($v5mode)?>"><label>V6 JSON snapshot<input type="file" name="connector_file" accept=".json,application/json" required></label><label><input type="checkbox" name="confirm_source" value="1" required> I confirm this is an authorized aggregate Meta export for the selected client.</label><button type="submit">Import dated snapshot</button></form><p class="muted">Imported data stays separate from automatic Graph API data. Only matching client/account and exact-date observations are shown.</p></details><?php endif;?>
 <?php if(!$syncAccount):?><p class="banner">Select a registered Meta account first.</p>
 <?php elseif(empty($syncAccount['sync_requested'])):?><p class="banner">Synchronization is disabled for this account. Enable read-only sync in Connections.</p><a href="<?=h(ms_url('integrations',$id))?>">Open Connections</a>
 <?php else:?>
 <form id="v6-full-form" method="post" action="/marketing-sync-step.php">
  <input type="hidden" name="csrf" value="<?=h(csrf())?>">
  <input type="hidden" name="client" value="<?=h($id)?>">
  <input type="hidden" name="account" value="<?=h($executiveAccountId)?>">
  <input type="hidden" name="dataset" value="core">
  <button id="v6-full-start" type="submit" disabled>Refresh all V6 data</button>
  <button id="v6-full-stop" type="button" disabled>Stop after current category</button>
  <a class="btn secondary" href="<?=h('marketing-suite.php?'.http_build_query(['client'=>$id,'tab'=>'overview','account'=>$executiveAccountId,'period'=>$v5mode]))?>">Reload dashboard</a>
 </form>
 <p class="muted" style="margin:8px 0">Read-only collection for this client and account. Each category is saved separately. Keep this page open during the refresh. Missing or failed datasets are reported individually, and no ads or payments are changed.</p>
 <progress id="v6-full-progress" value="0" max="<?=h(count($syncCategories))?>" style="width:100%;height:14px" aria-label="Synchronization progress"></progress>
 <p id="v6-full-message" role="status" aria-live="polite">Ready to collect all categories.</p>
 <details id="v6-full-log"><summary>Collection details</summary><div class="scroll"><table><thead><tr><th>Category</th><th>Result</th></tr></thead><tbody><?php foreach($syncCategories as $key=>$label):?><tr><td><?=h($label)?></td><td data-sync-key="<?=h($key)?>">Not requested</td></tr><?php endforeach;?></tbody></table></div></details>
 <noscript><p>JavaScript is required for the full sequential refresh. Individual synchronization controls remain available.</p></noscript>
 <script nonce="<?=h($v6Nonce)?>">
 (() => {
 'use strict';
 const form=document.getElementById('v6-full-form'),start=document.getElementById('v6-full-start'),stop=document.getElementById('v6-full-stop'),progress=document.getElementById('v6-full-progress'),msg=document.getElementById('v6-full-message'),log=document.getElementById('v6-full-log');
 const rows=Array.from(log.querySelectorAll('[data-sync-key]'));
 let running=false,halt=false;
 start.disabled=false;
 stop.addEventListener('click',()=>{halt=true;stop.disabled=true;msg.textContent='Stopping after current category.';});
 form.addEventListener('submit',async e=>{
  e.preventDefault();if(running)return;running=true;halt=false;start.disabled=true;stop.disabled=false;log.open=true;progress.value=0;
  let completed=0,issues=0,blocked=false;
  for(const row of rows)row.textContent='Queued';
  try{
   for(const row of rows){
    if(halt)break;
    const key=row.dataset.syncKey;row.textContent='Collecting…';msg.textContent='Collecting '+row.previousElementSibling.textContent+' ('+(completed+1)+' of '+rows.length+')';
    const body=new FormData(form);body.set('dataset',key);
    try{
     const res=await fetch('/marketing-sync-step.php',{method:'POST',credentials:'same-origin',cache:'no-store',body,redirect:'error'});
     const result=await res.json();
     row.textContent=(result.state?result.state+': ':'')+String(result.message||'No result returned');
     if(!res.ok||!['available','completed'].includes(result.state))issues++;
     completed++;progress.value=completed;
     if(result.stop){blocked=true;msg.textContent='Stopped: '+String(result.message||'Collection blocked');break;}
    }catch(err){row.textContent='Request failed or timed out. Reload to check stored results.';issues++;completed++;progress.value=completed;blocked=true;msg.textContent='Stopped: server did not return a valid response.';break;}
   }
   if(!blocked)msg.textContent=(halt?'Stopped by user. ':'Collection attempts finished. ')+completed+' of '+rows.length+' attempted; '+issues+' partial, empty, throttled or failed. Reload dashboard to view saved results.';
  }finally{running=false;start.disabled=false;stop.disabled=true;}
 });
 })();
 </script>
 <?php endif;?>
</section>
