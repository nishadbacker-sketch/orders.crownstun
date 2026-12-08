<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
start_session();
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){unset($_SESSION['admin']);header('Location: admin.php');exit;}
header('Cache-Control: no-store, private');
$v6Nonce=base64_encode(random_bytes(24));
header("Content-Security-Policy: default-src 'none'; img-src 'self'; script-src 'nonce-".$v6Nonce."'; connect-src 'self'; style-src 'unsafe-inline'; frame-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
define('CROWN_MARKETING_SUITE',true);require __DIR__.'/marketing-suite-core.php';
$modules=ms_modules();$tab=is_string($_GET['tab']??null)?$_GET['tab']:'overview';if(!isset($modules[$tab])&&!in_array($tab,['overview','integrations','discovery','analytics'],true))$tab='overview';
$clients=[];$client=null;$accounts=[];$records=[];$objects=[];$insights=[];$events=[];$counts=[];$statuses=[];$fund=[];$fees=[];$report=null;$edit=null;$error='';$ready=false;$id=0;$page=1;$more=false;$executiveAccounts=[];$executiveAccountId=0;$executiveActions=[];$v5Funding=[];
try{
 $d=db();$clients=$d->query('SELECT id,name FROM marketing_clients WHERE archived=0 ORDER BY name,id')->fetchAll();
 foreach(['marketing_workspace_records','marketing_accounts','marketing_provider_objects','marketing_account_insights','marketing_sync_events'] as $t)$d->query('SELECT 1 FROM '.$t.' LIMIT 1');
 $ready=true;
 if($clients){$id=isset($_GET['client'])&&$_GET['client']!=='0'?ms_id($_GET['client']):(int)$clients[0]['id'];$client=ms_client($d,$id);}
 if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
  if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
  if(!$client)throw new DomainException('Register a client first.');
  $action=$_POST['action']??'';
  if($action==='import_connector'&&$tab==='overview'){
   $account=ms_id($_POST['account']??null);
   $mode=($_POST['period']??'')==='today'?'today':'yesterday';
   require_once __DIR__.'/marketing-detail-sync.php';require_once __DIR__.'/marketing-connector-import.php';
   $upload=$_FILES['connector_file']??null;
   if(!isset($_POST['confirm_source'])||!is_array($upload)||($upload['error']??null)!==UPLOAD_ERR_OK||($upload['size']??0)<1||$upload['size']>1048576||!is_uploaded_file($upload['tmp_name']??''))throw new DomainException('Select an authorized V6 JSON snapshot (up to 1 MiB) and confirm its source.');
   try{$doc=json_decode((string)file_get_contents($upload['tmp_name']),true,32,JSON_THROW_ON_ERROR);}catch(Throwable $e){throw new DomainException('Invalid JSON snapshot.');}
   if(!is_array($doc))throw new DomainException('Invalid snapshot object.');
   mci_store($d,$id,$account,$doc);
   $_SESSION['ms_notice']='Connector snapshot imported. Exact-date fallback available; direct Meta connection is unchanged.';
   header('Location: marketing-suite.php?'.http_build_query(['client'=>$id,'tab'=>'overview','account'=>$account,'period'=>$mode]),true,303);exit;
  }
  if($action==='refresh_meta'&&$tab==='overview'){
   $account=ms_id($_POST['account']??null);$mode=($_POST['period']??'')==='yesterday'?'yesterday':'today';
   $dataset=is_string($_POST['dataset']??null)&&$_POST['dataset']!==''?$_POST['dataset']:null;
   if($dataset!==null){require_once __DIR__.'/marketing-detail-sync.php';if(!array_key_exists($dataset,ms_detail_catalog()))throw new DomainException('Invalid data category.');}
   $key='meta_refresh_'.$account.'_'.($dataset??'core');$last=(int)($_SESSION[$key]??0);
   if(time()-$last<60){$_SESSION['ms_notice']='Please allow at least one minute between manual Meta sync requests.';}
   else{
    $_SESSION[$key]=time();require_once __DIR__.'/marketing-meta-core.php';
    try{$_SESSION['ms_notice']=ms_meta_refresh_insights($d,$id,$account,$dataset);}catch(DomainException $e){$_SESSION['ms_notice']=$e->getMessage();}catch(Throwable $e){$_SESSION['ms_notice']='Meta sync unavailable; check server configuration and Connections. Existing data retained.';}
   }
   header('Location: marketing-suite.php?'.http_build_query(['client'=>$id,'tab'=>'overview','account'=>$account,'period'=>$mode]),true,303);exit;
  }
  if($action==='save')ms_save($d,$id,$tab,$_POST);
  elseif($action==='archive')ms_archive($d,$id,$tab,ms_id($_POST['record_id']??null));
  elseif($action==='account_add'&&$tab==='integrations')ms_account_add($d,$id,$_POST);
  elseif($action==='account_toggle'&&$tab==='integrations')ms_account_toggle($d,$id,ms_id($_POST['account_id']??null),($_POST['enable']??'')==='1');
  else throw new DomainException('Invalid action.');
  $_SESSION['ms_notice']='Saved. No advertising, publishing or payment action performed.';
  header('Location: marketing-suite.php?client='.$id.'&tab='.$tab);exit;
 }
 if($client){
  $q=$d->prepare('SELECT module,COUNT(*) AS n FROM marketing_workspace_records WHERE client_id=? AND archived=0 GROUP BY module');$q->execute([$id]);$counts=$q->fetchAll(PDO::FETCH_KEY_PAIR);
  $q=$d->prepare('SELECT status,COUNT(*) AS n FROM marketing_workspace_records WHERE client_id=? AND module=? AND archived=0 GROUP BY status');$q->execute([$id,'leads']);$statuses=$q->fetchAll(PDO::FETCH_KEY_PAIR);
  $month=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-01');
  $q=$d->prepare("SELECT status,SUM(amount) AS total FROM marketing_workspace_records WHERE client_id=? AND module=? AND archived=0 AND event_date>=? AND event_date<DATE_ADD(?,INTERVAL 1 MONTH) GROUP BY status");
  $q->execute([$id,'budget',$month,$month]);$fund=$q->fetchAll(PDO::FETCH_KEY_PAIR);$q->execute([$id,'billing',$month,$month]);$fees=$q->fetchAll(PDO::FETCH_KEY_PAIR);
  $q=$d->prepare('SELECT * FROM marketing_accounts WHERE client_id=? ORDER BY provider,label,id');$q->execute([$id]);$accounts=$q->fetchAll();
  try{$q=$d->prepare("SELECT r.id,r.report_date,r.metrics_json,(SELECT COUNT(*) FROM marketing_deliveries md WHERE md.report_id=r.id) AS recipients,(SELECT COUNT(*) FROM marketing_deliveries md WHERE md.report_id=r.id AND md.status='accepted') AS accepted FROM marketing_reports r WHERE r.client_id=? AND r.report_kind='daily' ORDER BY r.report_date DESC,r.id DESC LIMIT 1");$q->execute([$id]);$report=$q->fetch()?:null;}catch(Throwable $e){}
  if(isset($modules[$tab])){
   $page=max(1,min(10000,(int)($_GET['page']??1)));$offset=($page-1)*40;
   $q=$d->prepare('SELECT * FROM marketing_workspace_records WHERE client_id=? AND module=? AND archived=0 ORDER BY event_date DESC,id DESC LIMIT 41 OFFSET '.$offset);$q->execute([$id,$tab]);$records=$q->fetchAll();$more=count($records)>40;if($more)array_pop($records);
   if(isset($_GET['edit'])){$q=$d->prepare('SELECT * FROM marketing_workspace_records WHERE id=? AND client_id=? AND module=? AND archived=0');$q->execute([ms_id($_GET['edit']),$id,$tab]);$edit=$q->fetch();if(!$edit)throw new DomainException('Record not found.');}
  }
  if($tab==='discovery'){
   $page=max(1,min(10000,(int)($_GET['page']??1)));$offset=($page-1)*50;
   $q=$d->prepare('SELECT o.*,a.label,a.external_id AS account_ref,a.sync_state,a.last_sync_at,a.sync_requested FROM marketing_provider_objects o JOIN marketing_accounts a ON a.id=o.account_id WHERE a.client_id=? ORDER BY o.last_seen_at DESC,o.id DESC LIMIT 51 OFFSET '.$offset);$q->execute([$id]);$objects=$q->fetchAll();$more=count($objects)>50;if($more)array_pop($objects);
   $q=$d->prepare('SELECT e.*,a.label FROM marketing_sync_events e JOIN marketing_accounts a ON a.id=e.account_id WHERE a.client_id=? ORDER BY e.id DESC LIMIT 30');$q->execute([$id]);$events=$q->fetchAll();
  }
  if($tab==='analytics'){
   $q=$d->prepare('SELECT i.*,a.label,a.currency,a.account_timezone,a.sync_state,a.sync_requested FROM marketing_account_insights i JOIN marketing_accounts a ON a.id=i.account_id WHERE a.client_id=? ORDER BY i.period_date DESC,a.id LIMIT 120');$q->execute([$id]);$insights=$q->fetchAll();
  }
  if($tab==='overview'){
   $executiveAccounts=array_values(array_filter($accounts,fn($a)=>$a['provider']==='meta'));
   $allowed=array_map(fn($a)=>(int)$a['id'],$executiveAccounts);
   $requested=isset($_GET['account'])?ms_id($_GET['account']):($allowed[0]??0);
   if($requested&&!in_array($requested,$allowed,true))throw new DomainException('Advertising account not registered to this client.');
   $executiveAccountId=$requested;
   if($executiveAccountId){
    $q=$d->prepare("SELECT i.*,a.label,a.currency,a.account_timezone,a.sync_state FROM marketing_account_insights i JOIN marketing_accounts a ON a.id=i.account_id WHERE a.client_id=? AND a.id=? AND a.provider='meta' ORDER BY i.period_date DESC LIMIT 60");$q->execute([$id,$executiveAccountId]);$insights=$q->fetchAll();
    // Optional additive messaging table: older deployments retain their ordinary KPI snapshots.
    try{
     $mq=$d->prepare("SELECT m.* FROM marketing_messaging_insights m JOIN marketing_accounts a ON a.id=m.account_id WHERE a.client_id=? AND a.id=? AND a.provider='meta' ORDER BY m.period_date DESC LIMIT 60");
     $mq->execute([$id,$executiveAccountId]);$byDay=[];foreach($mq->fetchAll() as $mr)$byDay[$mr['period_date']]=$mr;
     foreach($insights as &$ir){$mr=$byDay[$ir['period_date']]??null;if(!$mr)continue;
      foreach(['messaging_conversations','messaging_cost','whatsapp_conversations','whatsapp_cost'] as $mk)$ir[$mk]=$mr[$mk]??null;
      $ir['messaging_fetched_at']=$mr['fetched_at'];
     }unset($ir);
    }catch(Throwable $e){}

    $q=$d->prepare("SELECT o.* FROM marketing_provider_objects o JOIN marketing_accounts a ON a.id=o.account_id WHERE a.client_id=? AND a.id=? AND a.provider='meta' ORDER BY o.last_seen_at DESC,o.id DESC LIMIT 1000");$q->execute([$id,$executiveAccountId]);$objects=$q->fetchAll();
   }
   $q=$d->prepare("SELECT title,status,event_date,details_json FROM marketing_workspace_records WHERE client_id=? AND module='actions' AND archived=0 AND status NOT IN ('Completed','Declined') ORDER BY event_date IS NULL,event_date,id DESC LIMIT 10");$q->execute([$id]);$executiveActions=$q->fetchAll();
  }
 }
}catch(Throwable $e){$error=$e instanceof DomainException?$e->getMessage():($ready?'Could not complete the request. Check for duplicate account references or database availability.':'Marketing suite database migration required.');}
$notice=$_SESSION['ms_notice']??'';unset($_SESSION['ms_notice']);
function ms_url(string $tab,int $id):string{return 'marketing-suite.php?tab='.rawurlencode($tab).'&client='.$id;}
function ms_money(mixed $n):string{return $n===null?'Not recorded':'₹ '.number_format((float)$n,2);}
function ms_cell(mixed $n):string{return $n===null?'N/A':number_format((float)$n,0);}
require_once __DIR__.'/workspace-visuals.php';
require_once __DIR__.'/marketing-executive-view.php';
require_once __DIR__.'/marketing-detail-view.php';
require_once __DIR__.'/marketing-v5-view.php';
require_once __DIR__.'/marketing-v6-intelligence.php';
$heading=$modules[$tab]['name']??(['overview'=>'Marketing overview','integrations'=>'Platform integrations','discovery'=>'Campaign discovery','analytics'=>'Performance analytics'][$tab]??'Marketing');
?>
<!doctype html><html lang="en"><head><link rel="icon" type="image/png" sizes="120x120" href="/assets/crownstun-favicon.png?v=2"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($heading)?> | Crownstun</title><style>
*{box-sizing:border-box}body{margin:0;background:#f3f6fb;color:#172d4c;font:14px/1.55 system-ui,sans-serif}a{color:#24538c}h1,h2,h3,p{margin:0}h1{font-size:clamp(23px,3vw,32px)}h2{font-size:18px}h3{font-size:15px}small,.muted{color:#566780;font-size:12px}.shell{display:grid;grid-template-columns:230px minmax(0,1fr);min-height:100vh}.side{padding:22px 15px;background:#10264b;color:white;position:sticky;top:0;height:100vh;overflow:auto}.brand{font-size:20px;font-weight:800;letter-spacing:2px;color:#efcb87}.side small{color:#bccbe1}.side nav{display:grid;gap:4px;margin-top:20px}.side nav a{color:#edf3fc;padding:9px 12px;text-decoration:none;border-radius:7px}.side nav a.active,.side nav a:hover{background:#2a4772}.side .group{color:#98afd0;font-size:10px;letter-spacing:1.3px;margin:16px 12px 2px}.main{padding:24px;max-width:1500px;min-width:0;width:100%;margin:0 auto}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:20px}.card{background:white;border:1px solid #dce5f0;border-radius:13px;padding:18px;margin:14px 0;min-width:0}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:12px}.grid .card{margin:0}.metric{font-size:27px;font-weight:750;font-variant-numeric:tabular-nums}.kpi{border-top:3px solid #b89144}.tag{display:inline-block;border-radius:4px;background:#edf2f9;padding:3px 8px;font-size:12px}.banner{padding:12px 15px;background:#fff6e5;border:1px solid #e8d7ae;border-radius:8px;margin:12px 0}.error{background:#fff0f0;color:#8e2030}.notice{background:#e8f6ec;color:#145a3a}.scroll{overflow-x:auto}table{border-collapse:collapse;width:100%;text-align:left}th,td{padding:10px;border-bottom:1px solid #e7edf6;vertical-align:top;overflow-wrap:anywhere}th{font-size:11px;color:#536680;text-transform:uppercase;letter-spacing:.4px}td{font-size:13px}input:not([type=checkbox]),select,textarea{display:block;width:100%;max-width:100%;padding:9px;border:1px solid #bccbe0;border-radius:7px;background:white;font:inherit;color:inherit;margin-top:4px}label{display:block;margin:10px 0;font-weight:550}button,.btn{display:inline-block;border:0;border-radius:7px;background:#193b72;color:white;padding:9px 14px;font:inherit;text-decoration:none;cursor:pointer}.secondary{background:#eaf0f8;color:#173b70}.two{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}.inline{display:inline-block}.actions{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}.bar{height:8px;border-radius:6px;background:#edf1f7;overflow:hidden;margin-top:5px}.bar span{display:block;background:#305c91;height:100%}.side a:focus-visible,button:focus-visible,a:focus-visible{outline:3px solid #c6a052;outline-offset:2px}details{margin-top:7px}summary{cursor:pointer;color:#24538c}pre{white-space:pre-wrap;overflow-wrap:anywhere;font:inherit}.split{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:14px}.split .card{margin:0}@media(max-width:900px){.shell{display:block}.side{position:static;height:auto}.side nav{display:flex;flex-wrap:wrap;margin:8px 0;gap:3px}.side .group{display:none}.side nav a{font-size:12px;padding:7px}.main{padding:15px}.split{display:block}.split .card{margin:12px 0}}
<?php readfile(__DIR__.'/assets/workspace-unified.css'); readfile(__DIR__.'/assets/marketing-executive.css'); readfile(__DIR__.'/assets/module-workspace.css'); readfile(__DIR__.'/assets/marketing-v5.css'); readfile(__DIR__.'/assets/marketing-v6.css'); ?>
</style><meta name="robots" content="noindex,nofollow"></head><body class="cw-suite"><div class="shell cw-module-shell"><?php require_once __DIR__.'/workspace-navigation.php'; crown_module_sidebar('marketing'); ?><main class="main" id="cw-main" tabindex="-1"><div class="top"><div><p class="cw-eyebrow">MARKETING / MANAGEMENT WORKSPACE</p><h1><?=h($heading)?></h1><p class="muted">Private agency workspace · <?=h($client['name']??'Select a client')?></p></div><?php if($clients):?><form method="get"><input type="hidden" name="tab" value="<?=h($tab)?>"><label>Client<select name="client"><?php foreach($clients as $c):?><option value="<?=h($c['id'])?>" <?=$id===(int)$c['id']?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?></select></label><button>Switch client</button></form><?php endif;?></div>
<?php crown_marketing_tabs($tab,$id); ?>
<?php if($tab==='seo'||$tab==='overview'):?><p class="card"><a href="/marketing-seo.php"><strong>Open Google Search Console SEO intelligence →</strong></a> · Direct organic search reports across authorised websites.</p><?php endif;?>
<?php if($error):?><div class="banner error" role="alert"><?=h($error)?></div><?php endif;?><?php if($notice):?><div class="banner notice"><?=h($notice)?></div><?php endif;?>
<?php if(!$ready):?><div class="card"><h2>Setup required</h2><p>Apply marketing-suite.sql using the CLI migration after backing up the database. Existing reporting remains unchanged.</p></div><?php elseif(!$client):?><div class="card"><h2>Register your first client</h2><a class="btn" href="marketing.php">Open client management</a></div><?php elseif($tab==='overview'):?>
<?php $v5mode=($_GET['period']??'yesterday')==='today'?'today':'yesterday';try{$fq=$d->prepare("SELECT event_date,status,amount,details_json FROM marketing_workspace_records WHERE client_id=? AND module='budget' AND archived=0 AND status IN ('Recharge confirmed','Fee recorded','Refund recorded','Pending verification') ORDER BY event_date DESC,id DESC LIMIT 101");$fq->execute([$id]);$v5Funding=$fq->fetchAll();}catch(Throwable $e){$v5Funding=[];}[$v5data,$v5health,$v5error]=$executiveAccountId?md_read($d,$id,$executiveAccountId):[[],[],'No advertising account selected.'];require_once __DIR__.'/marketing-connector-import.php';
$v6Import=$executiveAccountId?mci_overlay($d,$id,$executiveAccountId,$v5mode,$v5data,$v5health,$executiveAccounts,$insights,$objects):null;
require __DIR__.'/marketing-full-sync-panel.php';
v5_render($client,$executiveAccounts,$insights,$objects,$fund,$fees,$counts,$statuses,$modules,$report,$executiveActions,$id,$executiveAccountId,$v5mode,$v5data,$v5health,$v5error,$v5Funding); ?>
<details id="expanded-data" class="card"><summary style="font-size:15px;font-weight:750;cursor:pointer">Detailed supporting data · traffic, all ads, targeting, billing and reporting periods</summary><?php md_render($d,$id,$executiveAccountId,$executiveAccounts,$v5mode,[$v5data,$v5health,$v5error]); ?></details>
<?php elseif(isset($modules[$tab])):$spec=$modules[$tab];$data=$edit?json_decode($edit['details_json'],true):[];?>
<div class="banner">Manual management register. <?= $tab==='leads'?'Use non-identifying references only. Never record names, phone numbers, child details, health or assessment data.':($tab==='billing'?'Internal tracking only. This does not issue invoices, take payments or establish audited profit.':'Records do not trigger external advertising or publication.') ?></div>
<section class="card"><h2><?= $edit?'Edit record':'Add record' ?></h2><form method="post" action="<?=h(ms_url($tab,$id))?>"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="record_id" value="<?=h($edit['id']??'')?>"><div class="two"><label><?=h($spec['title'])?><input name="title" required maxlength="180" value="<?=h($edit['title']??'')?>"></label><label>Status<select name="status"><?php foreach($spec['statuses'] as $st):?><option <?=($edit['status']??'')===$st?'selected':''?>><?=h($st)?></option><?php endforeach;?></select></label><label><?=h($spec['date'])?><input type="date" name="event_date" value="<?=h($edit['event_date']??'')?>"></label><?php if($spec['amount']):?><label><?=h($spec['amount'])?><input type="number" step="0.01" min="0" max="999999999999.99" name="amount" value="<?=h($edit['amount']??'')?>"></label><?php endif;?><?php foreach($spec['fields'] as $key=>$label):if($key==='notes')continue;?><label><?=h($label)?><input name="field_<?=h($key)?>" maxlength="<?=$key==='url'?1000:180?>" <?=$key==='url'?'type="url"':''?> value="<?=h($data[$key]??'')?>"></label><?php endforeach;?></div><?php if(isset($spec['fields']['notes'])):?><label><?=h($spec['fields']['notes'])?><textarea name="field_notes" rows="4" maxlength="2500"><?=h($data['notes']??'')?></textarea></label><?php endif;?><div class="actions"><button>Save record</button><?php if($edit):?><a class="btn secondary" href="<?=h(ms_url($tab,$id))?>">Cancel</a><?php endif;?></div></form></section>
<section class="card"><h2>Active records</h2><div class="scroll"><table><thead><tr><th>Record</th><th>Status</th><th>Date</th><?php if($spec['amount']):?><th>Amount (INR)</th><?php endif;?><th>Actions</th></tr></thead><tbody><?php foreach($records as $r):$details=json_decode($r['details_json'],true)?:[];?><tr><td><strong><?=h($r['title'])?></strong><details><summary>Details</summary><?php foreach($details as $k=>$v):if($v==='')continue;?><small><?=h($spec['fields'][$k]??$k)?></small><pre><?=h($v)?></pre><?php endforeach;?></details></td><td><span class="tag"><?=h($r['status'])?></span></td><td><?=h($r['event_date']??'—')?></td><?php if($spec['amount']):?><td><?=h(ms_money($r['amount']))?></td><?php endif;?><td><a href="<?=h(ms_url($tab,$id).'&edit='.$r['id'])?>">Edit</a><form method="post" action="<?=h(ms_url($tab,$id))?>" class="inline"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="archive"><input type="hidden" name="record_id" value="<?=h($r['id'])?>"><button class="secondary">Archive</button></form></td></tr><?php endforeach;?><?php if(!$records):?><tr><td colspan="5">No records yet.</td></tr><?php endif;?></tbody></table></div></section>
<?php elseif($tab==='integrations'):?>
<div class="banner">Registration does not grant API access. Meta read-only sync requires a separately provisioned private server credential and cron. Other platform connections are reference-only. Do not paste tokens into the portal.</div>
<section class="card"><h2>Connection setup</h2><p>For Meta, register the account under the correct client below. An administrator then runs the private SSH connection wizard with that account ID and the supported API version from the Meta app. The wizard verifies read access without displaying the token.</p><p><code>php marketing-connect.php --list</code></p><p class="muted">Use --connect ACCOUNT_ID API_VERSION to provision and --disconnect ACCOUNT_ID to remove a local binding. Run php marketing-sync.php to test and configure a 15-minute cron only after successful sync.</p><hr><h2>Client read-only access</h2><p>Authorized viewers can sign in to <a href="marketing-client.php">Client reports</a>. The administrator grants or revokes access via the private SSH viewer tool. A grant gives access to all archived reports and provider snapshots for the selected client; review report contents before granting.</p><p><code>php marketing-viewer-admin.php --list</code></p><p class="muted">Selected client ID: <?=h($id)?>. Grant via --grant CLIENT_ID USERNAME. Generated passwords appear only in SSH; share securely, never in chat. Revoke via --revoke USERNAME.</p></section><section class="card"><h2>Register an authorized platform account</h2><form method="post" action="<?=h(ms_url($tab,$id))?>"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="account_add"><div class="two"><label>Platform<select name="provider"><?php foreach(ms_providers() as $k=>$n):?><option value="<?=h($k)?>"><?=h($n)?></option><?php endforeach;?></select></label><label>Account reference<input name="external_id" maxlength="128" required placeholder="Account or property ID"></label><label>Display label<input name="label" maxlength="160" required></label></div><label><input type="checkbox" name="authorized" required> I confirm Crownstun is authorized to access this account.</label><label><input type="checkbox" name="sync_requested"> Request sync (requires separately provisioned credentials)</label><button>Register account</button></form></section>
<section class="card"><h2>Registered accounts</h2><div class="scroll"><table><thead><tr><th>Account</th><th>Platform</th><th>State</th><th>Last successful sync (UTC)</th><th>Action</th></tr></thead><tbody><?php foreach($accounts as $a):?><tr><td><?=h($a['label'])?><br><small><?=h($a['external_id'])?></small></td><td><?=h(ms_providers()[$a['provider']]??$a['provider'])?></td><td><?=h($a['sync_state'])?><br><small><?=$a['sync_requested']?'Sync requested':'Not requested'?></small></td><td><?=h($a['last_sync_at']??'Never')?></td><td><form method="post" action="<?=h(ms_url($tab,$id))?>"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="account_toggle"><input type="hidden" name="account_id" value="<?=h($a['id'])?>"><input type="hidden" name="enable" value="<?=$a['sync_requested']?'0':'1'?>"><button class="secondary"><?=$a['sync_requested']?'Disable sync':'Request sync'?></button></form></td></tr><?php endforeach;?><?php if(!$accounts):?><tr><td colspan="5">No accounts registered.</td></tr><?php endif;?></tbody></table></div></section>
<?php elseif($tab==='discovery'):?>
<div class="banner">Read-only discovered campaigns, ad sets and ads. An effective status of ACTIVE is not proof of actual delivery. Older snapshots may be stale. Missing objects are not automatically marked stopped.</div>
<section class="card"><h2>Discovered advertising objects</h2><div class="scroll"><table><thead><tr><th>Account &amp; type</th><th>Object</th><th>Configured / effective status</th><th>Last observed UTC</th><th>Budget (raw provider minor units)</th></tr></thead><tbody><?php foreach($objects as $o):$x=json_decode($o['attributes_json'],true)?:[];?><tr><td><?=h($o['label'])?><br><small><?=h($o['object_type'])?></small></td><td><?=h($o['name'])?><br><small><?=h($o['external_id'])?></small></td><td><?=h($o['configured_status']??'N/A')?> / <?=h($o['effective_status']??'N/A')?><br><small><?=h($o['sync_state'])?></small></td><td><?=h($o['last_seen_at'])?></td><td><?=h($x['daily_budget']??'—')?> daily<br><?=h($x['lifetime_budget']??'—')?> lifetime</td></tr><?php endforeach;?><?php if(!$objects):?><tr><td colspan="5">No verified campaign discovery data yet.</td></tr><?php endif;?></tbody></table></div></section>
<section class="card"><h2>Recent sync events</h2><?php foreach($events as $e):?><p><?=h($e['created_at'])?> · <?=h($e['label'])?> · <?=h($e['event_type'])?> · <?=h($e['detail']??'')?></p><?php endforeach;?><?php if(!$events):?><p>No sync events yet.</p><?php endif;?></section>
<?php elseif($tab==='analytics'):?>
<div class="banner">Account-level daily snapshots. Dates use the provider account timezone. Spend uses account currency. Do not sum reach across days or accounts. Missing metrics are not zero. No conversion or ROAS estimates.</div><?php cw_snapshots($insights); ?><section class="card"><h2>Recent account performance</h2><div class="scroll"><table><thead><tr><th>Account</th><th>Date</th><th>Spend</th><th>Impressions</th><th>Reach</th><th>All clicks</th><th>Observed UTC</th></tr></thead><tbody><?php foreach($insights as $r):?><tr><td><?=h($r['label'])?><br><small><?=h($r['account_timezone']??'Timezone unknown')?> · <?=h($r['sync_state'])?></small></td><td><?=h($r['period_date'])?></td><td><?=h($r['spend']===null?'N/A':($r['currency']??'Currency unknown').' '.number_format((float)$r['spend'],2))?></td><td><?=h(ms_cell($r['impressions']))?></td><td><?=h(ms_cell($r['reach']))?></td><td><?=h(ms_cell($r['clicks']))?></td><td><?=h($r['fetched_at'])?></td></tr><?php endforeach;?><?php if(!$insights):?><tr><td colspan="7">No verified API metrics yet.</td></tr><?php endif;?></tbody></table></div></section><p><a href="marketing.php?client=<?=h($id)?>">Open detailed report archive</a></p>
<?php endif;?>
<?php if($client&&($more||$page>1)):?><div class="actions"><?php if($page>1):?><a class="btn secondary" href="<?=h(ms_url($tab,$id).'&page='.($page-1))?>">Previous</a><?php endif;?><?php if($more):?><a class="btn secondary" href="<?=h(ms_url($tab,$id).'&page='.($page+1))?>">Next</a><?php endif;?></div><?php endif;?>
</main></div></body></html>
