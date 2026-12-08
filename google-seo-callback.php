<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';start_session();
header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
if(strtolower((string)($_SERVER['HTTP_HOST']??''))!=='orders.crownstun.com'){http_response_code(403);exit;}
if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){http_response_code(403);exit('Administrator session expired. Sign in again and restart Google authorisation.');}
define('CROWN_SEO_ADMIN',true);require __DIR__.'/marketing-seo-core.php';
try{
 $method=$_SERVER['REQUEST_METHOD']??'';
 if($method==='POST'){
  if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
  $mode=($_POST['mode']??'read')==='sitemap'?'sitemap':'read';$c=cseo_oauth_client();$state=bin2hex(random_bytes(32));$verifier=cseo_b64(random_bytes(48));
  $_SESSION['cseo_oauth_flow']=['state'=>$state,'verifier'=>$verifier,'created'=>time(),'client_id'=>$c['client_id'],'mode'=>$mode];
  $q=['client_id'=>$c['client_id'],'redirect_uri'=>CSEO_REDIRECT,'response_type'=>'code','scope'=>$mode==='sitemap'?CSEO_WRITE_SCOPE:CSEO_SCOPE,'access_type'=>'offline','prompt'=>'consent select_account','state'=>$state,'code_challenge'=>cseo_b64(hash('sha256',$verifier,true)),'code_challenge_method'=>'S256'];
  // Use a normal top-level link rather than a cross-origin form redirect,
  // which browsers can block under the originating page's form-action CSP.
  $url='https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($q,'','&',PHP_QUERY_RFC3986);
  session_write_close();header('Content-Type: text/html; charset=utf-8');
  header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
  echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Connect Google Search Console</title></head><body style="font:16px system-ui;max-width:560px;margin:64px auto;padding:20px;color:#0e2247"><h1>Connect Google Search Console</h1><p>Continue to Google and select the account that manages your websites. '.($mode==='sitemap'?'This grants Google Search Console write permission to the separate administrator sitemap tool. No sitemap is submitted during consent. ChatGPT access remains read-only.':'This grants read-only access.').'</p><p><a style="display:inline-block;background:#0e2247;color:white;padding:14px 20px;border-radius:8px;text-decoration:none" href="'.h($url).'">Continue to Google</a></p><p><a href="/marketing-seo.php">Cancel and return</a></p></body></html>';exit;
 }
 if($method!=='GET'){http_response_code(405);exit;}
 $flow=$_SESSION['cseo_oauth_flow']??null;$state=$_GET['state']??null;
 if(!is_array($flow)||!is_string($state)||!is_string($flow['state']??null)||!hash_equals($flow['state'],$state)||time()-(int)($flow['created']??0)>600)throw new DomainException('Invalid or expired authorisation session. Start again from the SEO dashboard.');
 unset($_SESSION['cseo_oauth_flow']);
 if(isset($_GET['error']))throw new DomainException('Google authorisation was declined or failed. Check the selected account and test-user settings.');
 $code=$_GET['code']??null;if(!is_string($code)||$code===''||strlen($code)>4096)throw new DomainException('Google did not return an authorisation code.');
 $c=cseo_oauth_client();if($c['client_id']!==$flow['client_id'])throw new DomainException('OAuth client changed. Restart authorisation.');
 $r=cseo_request('https://oauth2.googleapis.com/token',http_build_query(['code'=>$code,'client_id'=>$c['client_id'],'client_secret'=>$c['client_secret'],'redirect_uri'=>CSEO_REDIRECT,'grant_type'=>'authorization_code','code_verifier'=>$flow['verifier']]));
 if(!is_string($r['access_token']??null)||$r['access_token']==='')throw new DomainException('Google did not issue an access token.');
 $sites=cseo_sites($r['access_token']);if(!$sites)throw new DomainException('No approved Search Console properties found. Choose the Google account that manages your websites.');
 if(($flow['mode']??'read')==='sitemap'){
  if(($sites['sc-domain:crownstun.com']??null)!=='siteOwner')throw new DomainException('Select the Google account that owns the Crownstun Domain property.');
  cseo_write_save($c,$r);
  $_SESSION['cseo_oauth_notice']='Separate sitemap write access connected. Review and submit missing Crownstun sitemaps below. Existing read-only token was not replaced.';
 }else{
  cseo_oauth_save($c,$r);
  $_SESSION['cseo_sites']=$sites;$_SESSION['cseo_verified_at']=gmdate('Y-m-d H:i:s').' UTC';unset($_SESSION['cseo_reports']);$_SESSION['cseo_oauth_notice']='Google account connected. '.count($sites).' approved properties verified.';
 }
}catch(DomainException $e){$_SESSION['cseo_oauth_error']=$e->getMessage();}catch(Throwable $e){$_SESSION['cseo_oauth_error']='Google OAuth connection failed. Check private hosting configuration.';}
header('Location: /marketing-seo.php',true,303);exit;
