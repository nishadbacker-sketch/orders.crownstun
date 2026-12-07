<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';start_session();
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){unset($_SESSION['admin']);header('Location: admin.php');exit;}
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'");
$id=$_GET['client']??'';if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,17}$/D',$id)){http_response_code(400);exit('Select a registered client.');}
$c=null;$r=null;$error='';
try{
 $d=db();$q=$d->prepare('SELECT id,name FROM marketing_clients WHERE id=? AND archived=0');$q->execute([$id]);$c=$q->fetch();if(!$c){http_response_code(404);exit('Client not found.');}
 $q=$d->prepare('SELECT report_date,report_kind,observed_state,digest,generated_at FROM marketing_native_previews WHERE client_id=?');$q->execute([$id]);$r=$q->fetch();
 if(isset($_GET['download'])){
  if(!$r){http_response_code(404);exit('No preview available.');}
  $kind=$_GET['download'];
  if(!in_array($kind,['pdf','html'],true)){http_response_code(400);exit('Invalid file.');}
  $q=$d->prepare('SELECT '.($kind==='pdf'?'pdf':'html_body').' FROM marketing_native_previews WHERE client_id=? AND digest=?');$q->execute([$id,$r['digest']]);$bytes=$q->fetchColumn();
  if(!is_string($bytes)){http_response_code(404);exit('Preview changed; reload.');}
  header('Content-Type: '.($kind==='pdf'?'application/pdf':'text/plain; charset=UTF-8'));header('Content-Disposition: attachment; filename="Crownstun_PREVIEW_'.$r['report_date'].($kind==='pdf'?'.pdf':'.html.txt').'"');header('Content-Length: '.strlen($bytes));echo $bytes;exit;
 }
}catch(Throwable $e){$error='Preview unavailable. Run the native reporting migration and generate a private preview.';}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Crownstun · Independent report preview</title><style>body{margin:0;background:#f2f5fa;color:#17314c;font:15px/1.6 system-ui,sans-serif}header{background:#112642;color:#eac889;padding:24px;font-weight:800;letter-spacing:2px}main{max-width:760px;margin:25px auto;padding:0 16px}.card{background:white;border:1px solid #dde5ef;border-radius:12px;padding:22px;margin:16px 0}a{color:#254d82}.btn{display:inline-block;background:#193b72;color:white;padding:10px 15px;border-radius:7px;text-decoration:none;margin:4px}code{overflow-wrap:anywhere;background:#eef2f7;padding:3px}h1,h2{line-height:1.25}.notice{background:#fff6e5;padding:12px;border-radius:8px}</style></head><body><header>CROWNSTUN STRATEGY GROUP</header><main><a href="marketing.php?client=<?=h($id)?>">← Report centre</a><h1>Independent reporting preview</h1><div class="notice">Agency-only preview. Never sent to clients or added to their report history. Do not cut over until you have visually reviewed the original letterhead, data and report completeness.</div><section class="card"><h2><?=h($c['name']??'Client')?></h2><?php if($error):?><p><?=h($error)?></p><?php elseif($r):?><p>Report date: <?=h($r['report_date'])?><br>Generated (UTC): <?=h($r['generated_at'])?><br>Observed state: <?=h($r['observed_state'])?><br>Preview kind: <?=h($r['report_kind'])?></p><a class="btn" href="?client=<?=h($id)?>&amp;download=pdf">Download preview PDF</a><a class="btn" href="?client=<?=h($id)?>&amp;download=html">Download email HTML source</a><p>Review digest: <code><?=h($r['digest'])?></code></p><?php else:?><p>No preview generated yet.</p><?php endif;?><p>SSH preview command: <code>php marketing-native.php --preview <?=h($id)?></code></p></section></main></body></html>
