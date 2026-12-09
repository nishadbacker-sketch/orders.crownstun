<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
start_session();
header('Cache-Control: no-store, private');
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){header('Location: /admin.php');exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
$theme=$_POST['theme']??null;
if(!is_string($theme)||!in_array($theme,['light','dark'],true)){http_response_code(400);exit('Invalid theme.');}
setcookie('CROWNSTUN_WORKSPACE_THEME',$theme,['expires'=>time()+31536000,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
$target='/workspace.php';
$raw=$_POST['return_to']??'';
if(is_string($raw)&&strlen($raw)<=1600&&!preg_match('/[\x00-\x20\x7f\\\\]/',$raw)){
 $parts=parse_url($raw);
 $allowed=['/workspace.php','/admin.php','/marketing-suite.php','/marketing-seo.php','/marketing.php','/finance.php','/fusion-fresh-microgreens/admin.php','/event-management.php','/notifications.php','/notification-rules.php','/android-gateway.php'];
 if(is_array($parts)&&!isset($parts['scheme'],$parts['host'])&&!isset($parts['scheme'])&&!isset($parts['host'])&&!isset($parts['user'])&&in_array($parts['path']??'',$allowed,true)){
  $target=$parts['path'];if(isset($parts['query']))$target.='?'.$parts['query'];
 }
}
header('Location: '.$target,true,303);exit;
