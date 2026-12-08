<?php
declare(strict_types=1);
if(!defined('CROWN_SEO_MCP')){http_response_code(403);exit;}
const SM_ISS='https://orders.crownstun.com';
const SM_RESOURCE=SM_ISS.'/seo-mcp.php';
const SM_SCOPE='searchconsole:read';
const SM_DIR=__DIR__.'/../crownstun-seo-mcp-private';
const SM_META=SM_ISS.'/.well-known/oauth-protected-resource/seo-mcp.php';
function sm_json(array $data,int $status=200):never{http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);exit;}
function sm_error(string $e,int $status=400):never{sm_json(['error'=>$e],$status);}
function sm_method(string $m):void{if(($_SERVER['REQUEST_METHOD']??'')!==$m){header('Allow: '.$m);sm_error('method_not_allowed',405);}}
function sm_str(array $a,string $k,int $max=2048):string{$v=$a[$k]??'';return is_string($v)&&strlen($v)<=$max?$v:'';}
function sm_random():string{return bin2hex(random_bytes(32));}
function sm_hash(string $v):string{return hash('sha256',$v);}
function sm_challenge():never{header('WWW-Authenticate: Bearer resource_metadata="'.SM_META.'", scope="'.SM_SCOPE.'"');sm_error('invalid_token',401);}
function sm_read_json():array{
 $body=file_get_contents('php://input',false,null,0,65537);if(!is_string($body)||strlen($body)>65536)sm_error('invalid_request',413);
 try{$v=json_decode($body,true,32,JSON_THROW_ON_ERROR);}catch(Throwable $e){sm_error('invalid_request');}
 if(!is_array($v))sm_error('invalid_request');return $v;
}
function sm_redirect_ok(string $url):bool{return preg_match('~^https://chatgpt\.com/(?:connector/oauth/[A-Za-z0-9_-]{1,200}|connector_platform_oauth_redirect)$~D',$url)===1;}
function sm_google_binding():string{
 if(!is_file(CSEO_OAUTH_TOKEN)||!is_readable(CSEO_OAUTH_TOKEN)||is_link(CSEO_OAUTH_TOKEN))throw new DomainException('Google account authorisation is not complete.');
 $h=hash_file('sha256',CSEO_OAUTH_TOKEN);if(!is_string($h))throw new DomainException('Google account authorisation is unavailable.');return $h;
}
// Private, single-owner connector. No Google tokens stored in this registry.
function sm_store(callable $fn):mixed{
 if(!is_dir(SM_DIR)||is_link(SM_DIR)||(fileperms(SM_DIR)&0077)!==0)throw new DomainException('Private MCP directory missing or insecure.');
 $path=SM_DIR.'/registry.json';if(is_link($path))throw new DomainException('Invalid MCP registry.');
 $old=umask(0077);$f=fopen($path,'c+');umask($old);
 if(!$f)throw new DomainException('MCP registry unavailable.');
 try{
  if(!flock($f,LOCK_EX))throw new DomainException('MCP registry unavailable.');
  if((fileperms($path)&0077)!==0)throw new DomainException('Insecure MCP registry permissions.');
  $raw=stream_get_contents($f,1048577);if(!is_string($raw)||strlen($raw)>1048576)throw new DomainException('MCP registry invalid.');
  $d=$raw===''?['clients'=>[],'codes'=>[],'grants'=>[],'rate'=>[]]:json_decode($raw,true,32,JSON_THROW_ON_ERROR);
  foreach(['clients','codes','grants','rate'] as $k)if(!is_array($d[$k]??null))throw new DomainException('MCP registry invalid.');
  $now=time();foreach(['clients','codes','grants','rate'] as $k)foreach($d[$k] as $id=>$row)if(($row['expires']??0)<$now)unset($d[$k][$id]);
  $result=$fn($d);
  $out=json_encode($d,JSON_THROW_ON_ERROR);rewind($f);if(!ftruncate($f,0)||fwrite($f,$out)!==strlen($out)||!fflush($f))throw new DomainException('MCP registry write failed.');
  return $result;
 }finally{flock($f,LOCK_UN);fclose($f);}
}
function sm_rate(array &$d,string $bucket,int $limit):bool{
 $id=sm_hash($bucket);$r=$d['rate'][$id]??['count'=>0,'expires'=>time()+60];$r['count']++;$d['rate'][$id]=$r;return $r['count']<=$limit;
}
function sm_metadata(string $path):never{
 sm_method('GET');
 if($path==='/.well-known/oauth-authorization-server')sm_json(['issuer'=>SM_ISS,'authorization_endpoint'=>SM_ISS.'/seo-mcp-authorize','token_endpoint'=>SM_ISS.'/seo-mcp-token','registration_endpoint'=>SM_ISS.'/seo-mcp-register','response_types_supported'=>['code'],'grant_types_supported'=>['authorization_code','refresh_token'],'token_endpoint_auth_methods_supported'=>['none'],'code_challenge_methods_supported'=>['S256'],'scopes_supported'=>[SM_SCOPE]]);
 sm_json(['resource'=>SM_RESOURCE,'authorization_servers'=>[SM_ISS],'scopes_supported'=>[SM_SCOPE],'bearer_methods_supported'=>['header']]);
}
function sm_register():never{
 sm_method('POST');$q=sm_read_json();$uris=$q['redirect_uris']??null;
 if(!is_array($uris)||count($uris)!==1||!is_string($uris[0]??null)||!sm_redirect_ok($uris[0])||($q['token_endpoint_auth_method']??'none')!=='none')sm_error('invalid_client_metadata');
 $r=sm_store(function(array &$d)use($uris){
  if(!sm_rate($d,'registration',5)||count($d['clients'])>=50)return null;
  $id=sm_random();$d['clients'][$id]=['redirect'=>$uris[0],'expires'=>time()+86400*90];return ['client_id'=>$id,'client_id_issued_at'=>time(),'redirect_uris'=>$uris,'token_endpoint_auth_method'=>'none','grant_types'=>['authorization_code','refresh_token'],'response_types'=>['code'],'scope'=>SM_SCOPE,'client_name'=>'Crownstun Search Console'];
 });
 if(!$r)sm_error('temporarily_unavailable',429);sm_json($r,201);
}
function sm_consent_failure(string $reason):never{
 sm_json(['error'=>'invalid_request','error_description'=>$reason.' Restart the connection from ChatGPT while signed in to Crownstun.'],400);
}
function sm_consent_return(string $redirect,array $params):never{
 if(!sm_redirect_ok($redirect))sm_error('invalid_request');
 $url=$redirect.'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
 session_write_close();header('Content-Type: text/html; charset=utf-8');
 header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
 echo '<!doctype html><html lang="en"><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Return to ChatGPT</title></head><body style="font:16px system-ui;max-width:540px;margin:48px auto;padding:20px"><h1>Return to ChatGPT</h1><p>'.(isset($params['code'])?'Read-only access approved. Complete the connection now.':'Access declined.').'</p><a style="display:inline-block;padding:14px 20px;background:#0e2247;color:white;border-radius:8px;text-decoration:none" href="'.h($url).'">Continue to ChatGPT</a></body></html>';exit;
}
function sm_authorize():never{
 require_once __DIR__.'/bootstrap.php';start_session();header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
 if(empty($_SESSION['admin'])||time()-(int)($_SESSION['admin_at']??0)>3600){
  http_response_code(403);header('Content-Type: text/html; charset=utf-8');echo '<h2>Crownstun administrator login required</h2><p>Sign in to <a href="/admin.php" target="_blank" rel="noopener">Crownstun administration</a> in another tab, then retry this connector authorisation.</p>';exit;
 }
 $method=$_SERVER['REQUEST_METHOD']??'';
 if($method==='GET'){
  $id=sm_str($_GET,'client_id',64);$redirect=sm_str($_GET,'redirect_uri');$state=sm_str($_GET,'state');$challenge=sm_str($_GET,'code_challenge',128);
  $client=sm_store(fn(array &$d)=>$d['clients'][$id]??null);
  if(!$client||$client['redirect']!==$redirect||!sm_redirect_ok($redirect)||$state===''||sm_str($_GET,'response_type')!=='code'||sm_str($_GET,'code_challenge_method')!=='S256'||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$challenge)||sm_str($_GET,'resource')!==SM_RESOURCE||!in_array(sm_str($_GET,'scope'),['',SM_SCOPE],true))sm_error('invalid_request');
  $nonce=sm_random();
  $flows=is_array($_SESSION['sm_consents']??null)?$_SESSION['sm_consents']:[];
  foreach($flows as $key=>$flow)if(($flow['expires']??0)<time())unset($flows[$key]);
  $flows=array_slice($flows,-7,null,true);
  $flows[$nonce]=['client_id'=>$id,'redirect'=>$redirect,'state'=>$state,'challenge'=>$challenge,'expires'=>time()+900,'nonce'=>$nonce];
  $_SESSION['sm_consents']=$flows;
  $csrfToken=csrf();session_write_close();
  header('Content-Type: text/html; charset=utf-8');echo '<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Crownstun connector consent</title></head><body style="font:16px system-ui;max-width:540px;margin:48px auto;padding:20px"><h1>Connect ChatGPT</h1><p>Allow this ChatGPT connector to read approved Crownstun Search Console properties, search performance, sitemap status and URL inspection results. No changes to Google data are permitted.</p><p>Only approve a connection you initiated. Disconnect by revoking the private connector registry.</p><form method="post" action="/seo-mcp-authorize"><input type="hidden" name="csrf" value="'.h($csrfToken).'"><input type="hidden" name="nonce" value="'.h($nonce).'"><button name="decision" value="allow">Allow read-only access</button> <button name="decision" value="deny">Deny</button></form></body></html>';exit;
 }
 if($method!=='POST')sm_error('method_not_allowed',405);
 $nonce=sm_str($_POST,'nonce',64);
 if(!preg_match('/^[a-f0-9]{64}$/D',$nonce))sm_consent_failure('Consent form nonce missing or invalid.');
 $v=$_SESSION['sm_consents'][$nonce]??null;
 if(!is_array($v))sm_consent_failure('Consent session not found or already used.');
 if(($v['expires']??0)<time())sm_consent_failure('Consent session expired.');
 if(!verify_csrf(sm_str($_POST,'csrf')))sm_consent_failure('Session security check failed.');
 if(!hash_equals($v['nonce'],$nonce))sm_consent_failure('Consent nonce does not match.');
 $decision=sm_str($_POST,'decision');
 if(!in_array($decision,['allow','deny'],true))sm_consent_failure('Consent decision missing.');
 unset($_SESSION['sm_consents'][$nonce]);
 if($decision==='deny')sm_consent_return($v['redirect'],['error'=>'access_denied','state'=>$v['state']]);
 // Refuse grants until Google itself has returned at least one approved property.
 $binding=sm_google_binding();if(!cseo_sites(cseo_oauth_refresh()))throw new DomainException('No approved Google properties. Connect Google first.');
 $code=sm_random();$ok=sm_store(function(array &$d)use($v,$code,$binding){if(($d['clients'][$v['client_id']]['redirect']??null)!==$v['redirect'])return false;$d['codes'][sm_hash($code)]=['client_id'=>$v['client_id'],'redirect'=>$v['redirect'],'challenge'=>$v['challenge'],'binding'=>$binding,'expires'=>time()+300];return true;});
 if(!$ok)sm_error('invalid_client');sm_consent_return($v['redirect'],['code'=>$code,'state'=>$v['state']]);
}
function sm_token():never{
 sm_method('POST');$id=sm_str($_POST,'client_id',64);$grant=sm_str($_POST,'grant_type');$resource=sm_str($_POST,'resource');if($resource!==SM_RESOURCE)sm_error('invalid_target');
 $binding=sm_google_binding();$access=sm_random();$refresh=sm_random();
 $r=sm_store(function(array &$d)use($id,$grant,$binding,$access,$refresh){
  if(!sm_rate($d,'token',40)||!isset($d['clients'][$id]))return null;
  if($grant==='authorization_code'){
   $key=sm_hash(sm_str($_POST,'code',128));$c=$d['codes'][$key]??null;$verifier=sm_str($_POST,'code_verifier',128);
   if(!$c||$c['client_id']!==$id||$c['redirect']!==sm_str($_POST,'redirect_uri')||!preg_match('/^[A-Za-z0-9._~-]{43,128}$/D',$verifier)||!hash_equals($c['challenge'],cseo_b64(hash('sha256',$verifier,true)))||!hash_equals($c['binding'],$binding))return null;
   unset($d['codes'][$key]);$deadline=min(time()+86400*30,$d['clients'][$id]['expires']);
  }elseif($grant==='refresh_token'){
   $rh=sm_hash(sm_str($_POST,'refresh_token',128));$oldKey=null;$old=null;
   foreach($d['grants'] as $k=>$v)if(hash_equals($v['refresh'],$rh)){$oldKey=$k;$old=$v;break;}
   if(!$old||$old['client_id']!==$id||!hash_equals($old['binding'],$binding)||!in_array(sm_str($_POST,'scope'),['',SM_SCOPE],true))return null;
   $deadline=$old['expires'];unset($d['grants'][$oldKey]);
  }else return null;
  if($deadline<=time()||count($d['grants'])>=30)return null;
  $d['grants'][sm_hash($access)]=['client_id'=>$id,'refresh'=>sm_hash($refresh),'binding'=>$binding,'scope'=>SM_SCOPE,'resource'=>SM_RESOURCE,'access_expires'=>min(time()+3600,$deadline),'expires'=>$deadline];
  return ['access_token'=>$access,'refresh_token'=>$refresh,'token_type'=>'Bearer','expires_in'=>min(3600,$deadline-time()),'scope'=>SM_SCOPE];
 });
 if(!$r)sm_error('invalid_grant');sm_json($r);
}
function sm_check_bearer():void{
 $h=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
 if(!is_string($h)||!preg_match('/^Bearer ([a-f0-9]{64})$/iD',$h,$m))sm_challenge();
 $key=sm_hash($m[1]);$binding=sm_google_binding();
 $ok=sm_store(function(array &$d)use($key,$binding){$g=$d['grants'][$key]??null;return $g&&isset($d['clients'][$g['client_id']])&&$g['access_expires']>=time()&&$g['scope']===SM_SCOPE&&$g['resource']===SM_RESOURCE&&hash_equals($g['binding'],$binding)&&sm_rate($d,'grant-'.$key,30);});
 if(!$ok)sm_challenge();
}
