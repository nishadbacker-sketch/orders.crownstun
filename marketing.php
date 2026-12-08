<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
start_session();
if (empty($_SESSION['admin']) || time()-(int)($_SESSION['admin_at']??0)>3600) {
 unset($_SESSION['admin']); header('Location: admin.php'); exit;
}
header("Content-Security-Policy: default-src 'none'; img-src 'self' https://crownstun.com/assets/favicon.svg; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
function mkt_str(string $key): string { return is_string($_POST[$key]??null)?trim($_POST[$key]):''; }
function mkt_id($value): int {
 if(!is_scalar($value)||!preg_match('/^[1-9][0-9]{0,17}$/D',(string)$value)) throw new DomainException('Invalid client or recipient.');
 return (int)$value;
}
function mkt_client(PDO $db,int $id): array {
 $q=$db->prepare('SELECT * FROM marketing_clients WHERE id=? AND archived=0');$q->execute([$id]);$c=$q->fetch();
 if(!$c)throw new DomainException('Client not found.');return $c;
}
function mkt_audit(PDO $db,int $id,string $event,?int $rid=null):void {
 $db->prepare('INSERT INTO marketing_audit(client_id,event_type,recipient_id) VALUES(?,?,?)')->execute([$id,$event,$rid]);
}
function mkt_go(int $id=0):never {header('Location: marketing.php'.($id?'?client='.$id:''));exit;}
$reportsReady=false;$reports=[];$latestMetrics=[];$archiveMode=false;$portalDelivery=false;
$ready=false;$error='';$client=null;$clients=[];$recipients=[];$total=0;$selected=0;$audit=[];$count=0;
try {
 $d=db(); foreach(['marketing_clients','marketing_recipients','marketing_audit'] as $table) $d->query('SELECT 1 FROM '.$table.' LIMIT 1');
 $ready=true;
 try {
  $d->query('SELECT 1 FROM marketing_reports LIMIT 1');$d->query('SELECT 1 FROM marketing_deliveries LIMIT 1');$reportsReady=true;
  define('CROWNSTUN_MARKETING_INTERNAL',true);require_once __DIR__.'/marketing-report-core.php';$mc=mk_report_config();
 }catch(Throwable $e){$reportsReady=false;}
} catch(Throwable $e){$error='Marketing database setup required. Import marketing-management.sql after backing up the database.';}
if($ready&&($_SERVER['REQUEST_METHOD']??'')==='POST'){
 if(!verify_csrf(mkt_str('csrf'))){http_response_code(403);exit('Invalid session. Reload.');}
 try{
  $action=mkt_str('action');$d->beginTransaction();
  if($action==='save'){
   $id=mkt_str('client_id')!==''?mkt_id(mkt_str('client_id')):0;
   $name=mkt_str('name');$web=mkt_str('website');$account=mkt_str('meta_account_id');$time=mkt_str('report_time');$zone=mkt_str('timezone');
   if($name===''||mb_strlen($name)>160)throw new DomainException('Enter a client name (maximum 160 characters).');
   if($web!==''&&(strlen($web)>255||!filter_var($web,FILTER_VALIDATE_URL)||parse_url($web,PHP_URL_SCHEME)!=='https'||parse_url($web,PHP_URL_USER)!==null||parse_url($web,PHP_URL_PASS)!==null))throw new DomainException('Enter a valid HTTPS website or leave blank.');
   if($account!==''&&!preg_match('/^[0-9]{5,32}$/D',$account))throw new DomainException('Enter a numeric Meta ad account ID or leave blank.');
   if(!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time))throw new DomainException('Invalid reporting time.');
   if(!in_array($zone,DateTimeZone::listIdentifiers(),true))throw new DomainException('Choose a valid timezone.');
   $v=[$name,$web?:null,$account?:null,$time.':00',$zone,isset($_POST['reporting_requested'])?1:0,isset($_POST['final_report_requested'])?1:0];
   if($id){mkt_client($d,$id);$d->prepare('UPDATE marketing_clients SET name=?,website=?,meta_account_id=?,report_time=?,report_timezone=?,reporting_requested=?,final_report_requested=? WHERE id=? AND archived=0')->execute([...$v,$id]);}
   else{$d->prepare('INSERT INTO marketing_clients(name,website,meta_account_id,report_time,report_timezone,reporting_requested,final_report_requested) VALUES(?,?,?,?,?,?,?)')->execute($v);$id=(int)$d->lastInsertId();}
   mkt_audit($d,$id,'client_saved');
  }elseif($action==='add_recipients'){
   $id=mkt_id(mkt_str('client_id'));mkt_client($d,$id);
   $raw=mkt_str('emails');if(strlen($raw)>25000)throw new DomainException('Add addresses in smaller batches.');
   $emails=array_unique(array_filter(array_map('trim',preg_split('/[;,\r\n]+/',$raw)?:[])));
   if(!$emails||count($emails)>100)throw new DomainException('Enter 1–100 addresses per batch. You may add further batches.');
   foreach($emails as $email)if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$email))throw new DomainException('One or more addresses are invalid. No changes saved.');
   if(!isset($_POST['authorized']))throw new DomainException('Confirm the recipients are authorized to receive this client’s reports.');
   foreach($emails as $email){
    $email=strtolower($email);$q=$d->prepare('INSERT INTO marketing_recipients(client_id,email,active) VALUES(?,?,1) ON DUPLICATE KEY UPDATE active=1');$q->execute([$id,$email]);
    $q=$d->prepare('SELECT id FROM marketing_recipients WHERE client_id=? AND email=?');$q->execute([$id,$email]);mkt_audit($d,$id,'recipient_enabled',(int)$q->fetchColumn());
   }
  }elseif($action==='disable_recipient'){
   $id=mkt_id(mkt_str('client_id'));$rid=mkt_id(mkt_str('recipient_id'));mkt_client($d,$id);
   $q=$d->prepare('UPDATE marketing_recipients SET active=0 WHERE id=? AND client_id=? AND active=1');$q->execute([$rid,$id]);
   if($q->rowCount()!==1)throw new DomainException('Recipient not found or already disabled.');mkt_audit($d,$id,'recipient_disabled',$rid);
  }else throw new DomainException('Invalid action.');
  $d->commit();$_SESSION['marketing_notice']='Saved. No email sent and no advertising settings changed.';mkt_go($id);
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();$error=$e instanceof DomainException?$e->getMessage():'Could not save. Check for a duplicate account ID or database setup.';}
}
if($ready){
 try{
 $page=max(1,min(100000,(int)($_GET['page']??1)));$offset=($page-1)*25;
 $count=(int)$d->query('SELECT COUNT(*) FROM marketing_clients WHERE archived=0')->fetchColumn();
 $clients=$d->query('SELECT c.*, (SELECT COUNT(*) FROM marketing_recipients r WHERE r.client_id=c.id AND r.active=1) AS recipient_count FROM marketing_clients c WHERE c.archived=0 ORDER BY c.name,c.id LIMIT 25 OFFSET '.$offset)->fetchAll();
 $selected=isset($_GET['client'])?mkt_id($_GET['client']):0;
 if($selected){
 $client=mkt_client($d,$selected);
 if($reportsReady){
  $archiveMode=($mc['legacy_archive_enabled']??false)===true&&(int)($mc['legacy_binding']['client_id']??0)===$selected&&($mc['legacy_binding']['meta_account_id']??null)===$client['meta_account_id'];
  foreach(($mc['producers']??[]) as $b){if((int)($b['client_id']??0)===$selected&&($b['meta_account_id']??null)===$client['meta_account_id']&&($b['delivery_enabled']??false)===true&&($mc['worker_enabled']??false)===true&&($mc['intake_enabled']??false)===true&&!$archiveMode)$portalDelivery=true;}
  if(isset($_GET['download'])){
   $reportId=mkt_id($_GET['download']);$q=$d->prepare('SELECT report_date,pdf,plain_body FROM marketing_reports WHERE id=? AND client_id=?');$q->execute([$reportId,$selected]);$r=$q->fetch();
   if(!$r){http_response_code(404);exit('Report not found.');}
   if($r['pdf']===''){header('Content-Type: text/plain; charset=UTF-8');header('Content-Disposition: attachment; filename="Crownstun_Report_'.$r['report_date'].'.txt"');header('Content-Length: '.strlen($r['plain_body']));echo $r['plain_body'];exit;}
   header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="Crownstun_Report_'.$r['report_date'].'.pdf"');header('Content-Length: '.strlen($r['pdf']));echo $r['pdf'];exit;
  }
  $q=$d->prepare("SELECT r.id,r.report_date,r.report_kind,r.source,r.metrics_json,r.created_at,(SELECT COUNT(*) FROM marketing_deliveries d WHERE d.report_id=r.id) AS recipients,(SELECT COUNT(*) FROM marketing_deliveries d WHERE d.report_id=r.id AND d.status='accepted') AS accepted,(SELECT COUNT(*) FROM marketing_deliveries d WHERE d.report_id=r.id AND d.status='queued') AS queued,(SELECT COUNT(*) FROM marketing_deliveries d WHERE d.report_id=r.id AND d.status IN ('review','sending')) AS review,(SELECT COUNT(*) FROM marketing_deliveries d WHERE d.report_id=r.id AND d.status='cancelled') AS cancelled FROM marketing_reports r WHERE r.client_id=? ORDER BY r.report_date DESC LIMIT 60");$q->execute([$selected]);$reports=$q->fetchAll();
  if($reports)$latestMetrics=json_decode($reports[0]['metrics_json']??'null',true)?:[];
 }
 $q=$d->prepare('SELECT COUNT(*) FROM marketing_recipients WHERE client_id=?');$q->execute([$selected]);$total=(int)$q->fetchColumn();
 $rp=max(1,min(100000,(int)($_GET['rp']??1)));$ro=($rp-1)*50;
 $q=$d->prepare('SELECT * FROM marketing_recipients WHERE client_id=? ORDER BY active DESC,email LIMIT 50 OFFSET '.$ro);$q->execute([$selected]);$recipients=$q->fetchAll();
 $q=$d->prepare('SELECT event_type,created_at FROM marketing_audit WHERE client_id=? ORDER BY id DESC LIMIT 12');$q->execute([$selected]);$audit=$q->fetchAll();
 }
 }catch(Throwable $e){$error=$e instanceof DomainException?$e->getMessage():'Unable to read marketing records.';}
}
$notice=$_SESSION['marketing_notice']??'';unset($_SESSION['marketing_notice']);
?>
<!doctype html><html lang="en"><head><link rel="icon" type="image/svg+xml" href="https://crownstun.com/assets/favicon.svg" referrerpolicy="no-referrer"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Marketing Intelligence | Crownstun</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7fc;color:#172d4c;font:15px system-ui,sans-serif}header{background:#0e2247;color:white;padding:22px 5%;border-bottom:4px solid #d49b27}header a{color:#f5d28b}main{max-width:1200px;margin:auto;padding:24px}h1{margin:8px 0;font-size:clamp(24px,4vw,36px)}h2{margin:0 0 12px;font-size:19px}p{line-height:1.5}.card{background:white;border:1px solid #d6e2f5;border-radius:14px;padding:20px;margin:16px 0}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:14px}.grid .card{margin:0}.metric{font-size:28px;font-weight:700}.muted{color:#52647e;font-size:13px}.status{background:#fff4dc;border:1px solid #ead4a2;padding:12px;border-radius:8px}.err{color:#8b1925;background:#fff0f0;padding:12px;border-radius:8px}.notice{color:#155c3b;background:#e7f7ee;padding:12px;border-radius:8px}.scroll{overflow-x:auto}table{width:100%;border-collapse:collapse;text-align:left}th,td{padding:12px;border-bottom:1px solid #e5ebf4;vertical-align:top}th{font-size:12px;color:#52647e}a{color:#174c91}label{display:block;margin:10px 0}input:not([type=checkbox]),textarea,select{display:block;width:100%;max-width:100%;padding:10px;border:1px solid #bfcde1;border-radius:7px;margin-top:5px;font:inherit;background:white;color:inherit}button,.btn{display:inline-block;background:#193b72;color:white;border:0;padding:10px 16px;border-radius:8px;font:inherit;text-decoration:none;cursor:pointer}button.secondary{background:#eef3fa;color:#193b72}.two{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px}small{display:block;color:#52647e}nav{display:flex;gap:14px;flex-wrap:wrap}
<?php readfile(__DIR__.'/assets/workspace-unified.css'); readfile(__DIR__.'/assets/module-workspace.css'); ?>
</style><meta name="robots" content="noindex,nofollow"></head><body class="cw-report"><div class="cw-module-shell"><?php require_once __DIR__.'/workspace-navigation.php'; crown_module_sidebar('marketing'); ?><main class="main" id="cw-main" tabindex="-1"><header class="cw-report-head"><p class="cw-eyebrow">MARKETING / REPORTING &amp; ADMIN</p><h1>Marketing Intelligence</h1><p>Client management · reporting preferences · authorized recipients</p></header><?php crown_marketing_tabs('reports',(int)$selected); ?>
<?php if($error):?><p class="err" role="alert"><?=h($error)?></p><?php endif;?>
<?php if($notice):?><p class="notice" role="status"><?=h($notice)?></p><?php endif;?>
<p class="status"><strong>Reporting integration:</strong> <?=$reportsReady?'Report centre available. Verified reports appear after ingestion or legacy archiving.':'Report centre migration required.'?> Client settings do not create a live advertising connection. Existing external reporting remains in service until migration is verified.</p>
<?php if($ready):?>
<div class="cw-jump" aria-label="Report centre shortcuts"><a href="#client-directory">Client directory</a><a href="#edit">Client settings</a><?php if($client):?><a href="#report-centre">Reports &amp; delivery</a><a href="#recipients">Email recipients</a><a href="#audit">Audit history</a><?php endif;?></div>
<div class="grid"><section class="card"><small>Registered marketing clients</small><div class="metric"><?=h($count)?></div></section><section class="card"><small>Corporate sender</small><strong>support@crownstun.com</strong><p class="muted">Existing SMTP infrastructure; sending requires an enabled, tested client integration.</p></section><section class="card"><small>Report standard</small><strong>Visual HTML email / report archive</strong><p class="muted">Charts, geography, suggestions, optimisation and final closure report.</p></section></div>
<section class="card" id="client-directory"><h2>Client directory</h2><a class="btn" href="marketing.php#edit">Add client</a><div class="scroll"><table><thead><tr><th>Client</th><th>Meta account reference</th><th>Requested schedule</th><th>Active recipients</th><th>Reporting preference</th></tr></thead><tbody>
<?php foreach($clients as $c):?><tr><td><a href="marketing.php?client=<?=h($c['id'])?>#edit"><strong><?=h($c['name'])?></strong></a><small><?=h($c['website']??'')?></small></td><td><?=h($c['meta_account_id']??'Not recorded')?></td><td><?=h(substr($c['report_time'],0,5).' '.$c['report_timezone'])?></td><td><?=h($c['recipient_count'])?></td><td><?= $c['reporting_requested']?'Requested':'Off' ?></td></tr><?php endforeach;?>
<?php if(!$clients):?><tr><td colspan="5">No clients registered yet.</td></tr><?php endif;?></tbody></table></div>
<?php if($page>1):?><a href="?page=<?=h($page-1)?>">Previous</a> <?php endif;?><?php if($count>$page*25):?><a href="?page=<?=h($page+1)?>">Next</a><?php endif;?></section>
<section class="card" id="edit"><h2><?= $client?'Edit client':'Add a marketing client' ?></h2><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="client_id" value="<?=h($client['id']??'')?>"><div class="two"><label>Client / organisation name<input required name="name" maxlength="160" value="<?=h($client['name']??'')?>"></label><label>Website (optional)<input type="url" name="website" placeholder="https://example.com" maxlength="255" value="<?=h($client['website']??'')?>"></label><label>Meta ad account ID (reference only)<input name="meta_account_id" inputmode="numeric" maxlength="32" value="<?=h($client['meta_account_id']??'')?>"></label><label>Requested report time<input type="time" required name="report_time" value="<?=h(substr($client['report_time']??'09:00',0,5))?>"></label><label>Timezone<select name="timezone"><?php foreach(DateTimeZone::listIdentifiers() as $z):?><option <?=($client['report_timezone']??'Asia/Kolkata')===$z?'selected':''?>><?=h($z)?></option><?php endforeach;?></select></label></div><label><input type="checkbox" name="reporting_requested" <?=!empty($client['reporting_requested'])?'checked':''?>> Request daily reporting</label><label><input type="checkbox" name="final_report_requested" <?=($client['final_report_requested']??1)?'checked':''?>> Request one final report after advertising stops</label><button>Save client</button></form></section>
<?php if($client):?>
<section class="card" id="report-centre"><h2>Marketing performance &amp; report centre · <?=h($client['name'])?></h2>
<p class="status"><?= $archiveMode?(isset($mc['portal_recipients_from'])?'Existing report producer uses portal recipients for new dates from '.$mc['portal_recipients_from'].'. Delivery verification pending.':'Legacy relay archive enabled; recipient edits do not affect that relay.'):($portalDelivery?'Portal delivery configured; live worker and provider connection must be verified.':'Portal delivery not enabled. Existing reporting is unaffected.') ?></p>
<?php if(!$reportsReady):?><p class="muted">Import marketing-reporting.sql to activate report storage.</p><?php elseif(!$reports):?><p class="muted">No archived reports yet. Metrics are unavailable until a verified report is received.</p><?php else:?>
<p class="muted">Latest archived report: <?=h($reports[0]['report_date'])?>. Snapshot metrics are supplied by the authorized producer, not a live API refresh.</p>
<div class="grid"><?php foreach(['spend_inr'=>'Spend (INR)','impressions'=>'Impressions','reach'=>'Reach','clicks'=>'All clicks','conversations'=>'Conversations','cpm_inr'=>'CPM (INR)','frequency'=>'Frequency','budget_inr'=>'Budget (INR)'] as $key=>$label):?><div class="card"><small><?=h($label)?></small><div class="metric"><?=h(isset($latestMetrics[$key])?number_format((float)$latestMetrics[$key],in_array($key,['impressions','reach','clicks','conversations'],true)?0:2):'N/A')?></div></div><?php endforeach;?></div>
<div class="scroll"><table><thead><tr><th>Date / type</th><th>Source</th><th>Recipients</th><th>Accepted</th><th>Queued</th><th>Review</th><th>Cancelled</th><th>Report</th></tr></thead><tbody><?php foreach($reports as $r):?><tr><td><?=h($r['report_date'])?><small><?=h($r['source']==='legacy_relay'?'Legacy report':ucfirst($r['report_kind']))?></small></td><td><?=h(str_replace('_',' ',$r['source']))?></td><td><?=h($r['recipients'])?></td><td><span class="cw-badge <?=$r['accepted']?'good':''?>"><?=h($r['accepted'])?></span></td><td><span class="cw-badge <?=$r['queued']?'warn':''?>"><?=h($r['queued'])?></span></td><td><span class="cw-badge <?=$r['review']?'warn':''?>"><?=h($r['review'])?></span></td><td><?=h($r['cancelled'])?></td><td><a href="marketing.php?client=<?=h($selected)?>&amp;download=<?=h($r['id'])?>">Download</a></td></tr><?php endforeach;?></tbody></table></div><p class="muted">Latest 60 reports. Accepted means SMTP accepted, not proof of inbox delivery. Legacy metrics may be unavailable.</p><?php endif;?></section>
<section class="card" id="recipients"><h2>Report recipients · <?=h($client['name'])?></h2><p class="muted">No fixed total recipient-count cap in this register. Add up to 100 addresses per batch. Actual delivery remains subject to mail provider limits and integration verification. New report dates use these addresses when portal recipient mode is enabled. Previously registered report dates retain their original recipients. Temporary bridge limit: 10 per report; the recipient register has no fixed total limit.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="add_recipients"><input type="hidden" name="client_id" value="<?=h($selected)?>"><label>Authorised email addresses<textarea name="emails" rows="4" required placeholder="One email per line or comma-separated"></textarea></label><label><input required type="checkbox" name="authorized"> I confirm these recipients are authorised to receive this client’s reports.</label><button>Add / enable recipients</button></form><div class="scroll"><table><thead><tr><th>Email</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($recipients as $r):?><tr><td><?=h($r['email'])?></td><td><span class="cw-badge <?=$r['active']?'good':''?>"><?= $r['active']?'Enabled':'Disabled' ?></span></td><td><?php if($r['active']):?><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="disable_recipient"><input type="hidden" name="client_id" value="<?=h($selected)?>"><input type="hidden" name="recipient_id" value="<?=h($r['id'])?>"><button class="secondary">Disable</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php if($rp>1):?><a href="?client=<?=h($selected)?>&amp;rp=<?=h($rp-1)?>">Previous</a> <?php endif;?><?php if($total>$rp*50):?><a href="?client=<?=h($selected)?>&amp;rp=<?=h($rp+1)?>">Next</a><?php endif;?></section>
<section class="card" id="audit"><h2>Recent administrative changes</h2><div class="scroll"><table><thead><tr><th>Event</th><th>Database timestamp</th></tr></thead><tbody><?php foreach($audit as $event):?><tr><td><?=h(str_replace('_',' ',$event['event_type']))?></td><td><?=h($event['created_at'])?></td></tr><?php endforeach;?></tbody></table></div></section><?php endif;?>
<?php endif;?></main></div></body></html>
