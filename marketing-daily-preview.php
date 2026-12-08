<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
start_session();
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){http_response_code(403);exit;}
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'none'; base-uri 'none'; frame-ancestors 'self'");
header('Content-Type: text/html; charset=UTF-8');
$client=$_GET['client']??'';$report=$_GET['report']??'';
if(!is_string($client)||!is_string($report)||!preg_match('/^[1-9][0-9]{0,17}$/D',$client)||!preg_match('/^[1-9][0-9]{0,17}$/D',$report)){http_response_code(400);exit('Invalid report selection.');}
try{
 $q=db()->prepare("SELECT r.report_date,r.html_body,r.plain_body FROM marketing_reports r JOIN marketing_clients c ON c.id=r.client_id WHERE r.id=? AND r.client_id=? AND c.archived=0 AND r.report_kind='daily'");
 $q->execute([(int)$report,(int)$client]);$r=$q->fetch();
 if(!$r){http_response_code(404);exit('Daily report not found.');}
 // Isolated, script-free preview of the original report; never insert its HTML into the parent workspace.
 // Strip navigational elements/active document tags; CSP prevents scripts, remote assets and form submissions.
 $html=(string)$r['html_body'];
 if($html!==''&&class_exists('DOMDocument')){
  $doc=new DOMDocument();$prev=libxml_use_internal_errors(true);
  try{$loaded=$doc->loadHTML($html,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
  if($loaded){
   foreach(['script','iframe','frame','frameset','object','embed','form','base','meta','link','svg','math'] as $tag){$nodes=$doc->getElementsByTagName($tag);while($nodes->length){$node=$nodes->item(0);$node->parentNode->removeChild($node);}}
   foreach($doc->getElementsByTagName('*') as $node){$remove=[];foreach($node->attributes as $attr){$n=strtolower($attr->name);if(str_starts_with($n,'on')||in_array($n,['href','srcset','action','formaction','ping','target','background','srcdoc'],true)||($n==='src'&&!preg_match('~^data:image/(?:png|jpeg|gif|webp);base64,~i',$attr->value)))$remove[]=$attr->name;}foreach($remove as $n)$node->removeAttribute($n);}
   echo $doc->saveHTML();exit;
  }
 }
 echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Daily report</title><body><pre style="white-space:pre-wrap;font:14px/1.55 system-ui,sans-serif">'.h($r['plain_body']).'</pre></body></html>';
}catch(Throwable $e){http_response_code(503);exit('Archived report unavailable.');}
