<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
define('CROWN_MARKETING_VIEWER',true);require __DIR__.'/marketing-viewer-core.php';
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
ini_set('session.use_strict_mode','1');session_name('CROWNSTUN_MARKETING_CLIENT');
session_set_cookie_params(['lifetime'=>0,'path'=>'/marketing-client.php','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);session_start();
$viewer=null;$reports=[];$insights=[];$error='';$ready=false;
try{
 $d=db();$d->query('SELECT 1 FROM marketing_viewers LIMIT 1');$ready=true;
 if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
  if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
  if(($_POST['action']??'')==='logout'){$_SESSION=[];session_regenerate_id(true);header('Location: marketing-client.php');exit;}
  if(($_POST['action']??'')!=='login'){http_response_code(400);exit('Invalid action.');}
  if(!rate('marketing_viewer_login',12)){http_response_code(429);throw new DomainException('Too many attempts. Try again later.');}
  $name=$_POST['username']??'';$pass=$_POST['password']??'';
  if(!is_string($name)||!is_string($pass)||strlen($name)>100||strlen($pass)>72)throw new DomainException('Invalid login.');
  $v=mv_auth($d,$name,$pass);
  if(!$v)throw new DomainException('Invalid login.');
  session_regenerate_id(true);$_SESSION=['viewer_id'=>(int)$v['id'],'version'=>(int)$v['session_version'],'signed_at'=>time()];
  header('Location: marketing-client.php');exit;
 }
 if(isset($_SESSION['viewer_id'],$_SESSION['version'],$_SESSION['signed_at'])&&time()-(int)$_SESSION['signed_at']<=3600){
  $viewer=mv_session($d,(int)$_SESSION['viewer_id'],(int)$_SESSION['version']);
 }
 if(!$viewer){unset($_SESSION['viewer_id'],$_SESSION['version'],$_SESSION['signed_at']);}
 if(isset($_GET['download'])){
  if(!$viewer){http_response_code(403);exit('Sign in first.');}
  $rid=$_GET['download'];if(!is_string($rid)||!preg_match('/^[1-9][0-9]{0,17}$/D',$rid)){http_response_code(404);exit('Report not found.');}
  $r=mv_report($d,(int)$viewer['client_id'],(int)$rid);if(!$r){http_response_code(404);exit('Report not found.');}
  if($r['pdf']===''){header('Content-Type: text/plain; charset=UTF-8');header('Content-Disposition: attachment; filename="Crownstun_Report_'.$r['report_date'].'.txt"');header('Content-Length: '.strlen($r['plain_body']));echo $r['plain_body'];exit;}
   header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="Crownstun_Report_'.$r['report_date'].'.pdf"');header('Content-Length: '.strlen($r['pdf']));echo $r['pdf'];exit;
 }
 if($viewer){
  $q=$d->prepare('SELECT id,report_date,report_kind,source FROM marketing_reports WHERE client_id=? ORDER BY report_date DESC LIMIT 60');$q->execute([$viewer['client_id']]);$reports=$q->fetchAll();
  $q=$d->prepare('SELECT i.account_id,i.period_date,i.spend,i.impressions,i.reach,i.clicks,i.fetched_at,a.label,a.currency,a.account_timezone,a.sync_state FROM marketing_account_insights i JOIN marketing_accounts a ON a.id=i.account_id WHERE a.client_id=? ORDER BY i.period_date DESC,a.id LIMIT 120');$q->execute([$viewer['client_id']]);$insights=$q->fetchAll();
 }
}catch(Throwable $e){$error=$e instanceof DomainException?$e->getMessage():'Client portal temporarily unavailable. Contact Crownstun.';}
require_once __DIR__.'/workspace-visuals.php';
function mv_number(mixed $v):string{return $v===null?'N/A':number_format((float)$v,0);}
?>
<!doctype html><html lang="en"><head><link rel="icon" type="image/png" sizes="120x120" href="/assets/crownstun-favicon.png?v=2"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Crownstun | Client reports</title><style>
*{box-sizing:border-box}body{margin:0;background:#f3f6fb;color:#172d4c;font:15px/1.6 system-ui,sans-serif}header{background:#10264b;color:white;padding:24px 5%;border-bottom:3px solid #c5a15d}header strong{letter-spacing:3px;color:#eac889}header small{display:block;color:#c9d6e9}main{max-width:1100px;margin:auto;padding:20px}.card{background:white;border:1px solid #dce5f0;border-radius:12px;padding:20px;margin:15px 0}.login{max-width:440px;margin:40px auto}h1,h2,p{margin:0 0 12px}h1{font-size:26px}h2{font-size:18px}label{display:block;margin:12px 0}input{width:100%;padding:11px;margin-top:5px;border:1px solid #bdcce0;border-radius:8px;font:inherit}button,.btn{display:inline-block;padding:9px 15px;background:#193b72;color:white;border:none;border-radius:7px;text-decoration:none;font:inherit;cursor:pointer}a{color:#24538c}.muted{color:#526680;font-size:13px}.error{background:#fff0f0;color:#8a2230;padding:10px;border-radius:8px}.scroll{overflow:auto}table{border-collapse:collapse;width:100%;text-align:left}td,th{padding:10px;border-bottom:1px solid #e5edf6}th{font-size:12px;color:#536780}.top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
<?php readfile(__DIR__.'/assets/workspace-unified.css'); ?>
</style></head><body class="cw-client"><header><img src="/assets/crownstun-official-horizontal.webp" alt="Crownstun Strategy Group" width="464" height="92" style="display:block;width:190px;height:auto;max-width:100%;background:#fff;padding:5px;border-radius:5px"><small>CLIENT MARKETING REPORTS</small></header><main>
<?php if($error):?><p class="error" role="alert"><?=h($error)?></p><?php endif;?>
<?php if(!$ready):?><section class="card"><h2>Client access is not available</h2><p>Contact Crownstun to arrange access.</p></section>
<?php elseif(!$viewer):?><section class="card login"><h1>Client sign in</h1><p class="muted">Authorized read-only access to your organization's reports.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="login"><label>Username<input name="username" required maxlength="100" autocomplete="username"></label><label>Password<input type="password" name="password" required maxlength="72" autocomplete="current-password"></label><button>Sign in</button></form><p class="muted" style="margin-top:15px">Contact Crownstun if you need new credentials. Never share your password.</p></section>
<?php else:?><div class="top"><div><h1><?=h($viewer['client_name'])?></h1><p class="muted">Read-only client workspace · reports and verified account snapshots</p></div><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="logout"><button>Sign out</button></form></div>
<div class="cw-jump"><a href="#report-history">Report history</a><a href="#account-snapshots">Performance details</a></div><?php cw_snapshots($insights); ?>
<section class="card" id="report-history"><h2>Report history</h2><div class="scroll"><table><thead><tr><th>Report date</th><th>Type</th><th>Report</th></tr></thead><tbody><?php foreach($reports as $r):?><tr><td><?=h($r['report_date'])?></td><td><?=h($r['source']==='legacy_relay'?'Archived report':ucfirst($r['report_kind']))?></td><td><a href="marketing-client.php?download=<?=h($r['id'])?>">Download report</a></td></tr><?php endforeach;?><?php if(!$reports):?><tr><td colspan="3">No archived reports yet.</td></tr><?php endif;?></tbody></table></div></section>
<section class="card" id="account-snapshots"><h2>Recent advertising performance · detailed records</h2><p class="muted">Stored account-day snapshots. Dates and spend use each provider account's timezone and currency. Missing data is not zero. Historical data can remain visible after disconnection.</p><div class="scroll"><table><thead><tr><th>Account</th><th>Date</th><th>Spend</th><th>Impressions</th><th>Reach</th><th>Clicks</th></tr></thead><tbody><?php foreach($insights as $r):?><tr><td><?=h($r['label'])?><br><small><?=h($r['sync_state'])?> · <?=h($r['fetched_at'])?> UTC</small></td><td><?=h($r['period_date'])?><br><small><?=h($r['account_timezone']??'')?></small></td><td><?=h($r['spend']===null?'N/A':($r['currency']??'Currency unknown').' '.number_format((float)$r['spend'],2))?></td><td><?=h(mv_number($r['impressions']))?></td><td><?=h(mv_number($r['reach']))?></td><td><?=h(mv_number($r['clicks']))?></td></tr><?php endforeach;?><?php if(!$insights):?><tr><td colspan="6">No verified account snapshots yet.</td></tr><?php endif;?></tbody></table></div></section>
<?php endif;?></main><p style="text-align:center;font-size:12px"><a href="/privacy.php">Privacy notice</a> · <a href="mailto:support@crownstun.com">Contact support</a></p></body></html>
