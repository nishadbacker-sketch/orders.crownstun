<?php
declare(strict_types=1);
if(!defined('CROWN_SEO_ADMIN')){http_response_code(403);exit;}
const CSEO_OAUTH_CLIENT=__DIR__.'/../crownstun-google-oauth-client.json';
const CSEO_OAUTH_TOKEN=__DIR__.'/../crownstun-google-oauth-token.json';
const CSEO_REDIRECT='https://orders.crownstun.com/google-seo-callback.php';
function cseo_oauth_read(string $file):array{
 if(!is_file($file)||!is_readable($file)||is_link($file))throw new DomainException('Private OAuth configuration is not available.');
 if((fileperms($file)&0077)!==0)throw new DomainException('Private OAuth file permissions must be 600.');
 if(filesize($file)>32768)throw new DomainException('Invalid OAuth file.');
 try{$v=json_decode((string)file_get_contents($file),true,12,JSON_THROW_ON_ERROR);}catch(Throwable $e){throw new DomainException('Invalid OAuth JSON configuration.');}
 if(!is_array($v))throw new DomainException('Invalid OAuth configuration.');return $v;
}
function cseo_oauth_client():array{
 $v=cseo_oauth_read(CSEO_OAUTH_CLIENT);$c=$v['web']??null;
 if(!is_array($c)||($c['project_id']??'')!=='crownstun-marketing'||!is_string($c['client_id']??null)||!preg_match('/^[A-Za-z0-9_-]+\.apps\.googleusercontent\.com$/D',$c['client_id'])||!is_string($c['client_secret']??null)||$c['client_secret']===''||!in_array(CSEO_REDIRECT,$c['redirect_uris']??[],true))throw new DomainException('Upload the Web application OAuth client JSON for crownstun-marketing with the exact callback URL.');
 return $c;
}
const CSEO_WRITE_SCOPE='https://www.googleapis.com/auth/webmasters';
const CSEO_WRITE_TOKEN=__DIR__.'/../crownstun-google-sitemap-token.json';
function cseo_write_scope_ok(mixed $scope):bool{
 if(!is_string($scope))return false;
 $scopes=preg_split('/\s+/',trim($scope),-1,PREG_SPLIT_NO_EMPTY);
 return in_array(CSEO_WRITE_SCOPE,$scopes,true)&&!array_diff($scopes,[CSEO_WRITE_SCOPE,CSEO_SCOPE]);
}
function cseo_oauth_refresh():string{
 $c=cseo_oauth_client();$v=cseo_oauth_read(CSEO_OAUTH_TOKEN);
 if(($v['client_id']??null)!==$c['client_id']||!is_string($v['refresh_token']??null)||$v['refresh_token']===''||($v['scope']??null)!==CSEO_SCOPE)throw new DomainException('Google account authorisation is missing or does not match this OAuth client. Reconnect Google.');
 $r=cseo_request('https://oauth2.googleapis.com/token',http_build_query(['client_id'=>$c['client_id'],'client_secret'=>$c['client_secret'],'refresh_token'=>$v['refresh_token'],'grant_type'=>'refresh_token']));
 if(!is_string($r['access_token']??null)||$r['access_token']==='')throw new DomainException('Google did not issue an access token. Reconnect Google.');
 if(isset($r['scope'])&&$r['scope']!==CSEO_SCOPE)throw new DomainException('Unexpected OAuth permissions. Reconnect with read-only Search Console access.');
 return $r['access_token'];
}
function cseo_oauth_save(array $c,array $r):void{
 if(!is_string($r['refresh_token']??null)||$r['refresh_token']===''||($r['scope']??null)!==CSEO_SCOPE)throw new DomainException('Google did not grant offline read-only access. Reconnect and approve the requested permission.');
 $data=json_encode(['client_id'=>$c['client_id'],'refresh_token'=>$r['refresh_token'],'scope'=>CSEO_SCOPE,'connected_at'=>gmdate('c')],JSON_THROW_ON_ERROR);
 $tmp=CSEO_OAUTH_TOKEN.'.'.bin2hex(random_bytes(12)).'.tmp';$old=umask(0077);
 try{
  $f=fopen($tmp,'xb');if(!$f)throw new DomainException('Could not create private OAuth token file.');
  try{if(fwrite($f,$data)!==strlen($data)||!fflush($f))throw new DomainException('Could not save private OAuth token.');}finally{fclose($f);}
  if(!chmod($tmp,0600)||!rename($tmp,CSEO_OAUTH_TOKEN))throw new DomainException('Could not install private OAuth token. Check hosting directory permissions.');
 }finally{umask($old);if(is_file($tmp))@unlink($tmp);}
}
function cseo_oauth_mode():string{return is_file(CSEO_OAUTH_CLIENT)?'Google account OAuth':'Service account';}

 // Separate admin-only write grant; the existing read-only connector never reads this file.
function cseo_write_refresh():string{
 $c=cseo_oauth_client();$v=cseo_oauth_read(CSEO_WRITE_TOKEN);
 if(($v['client_id']??null)!==$c['client_id']||!is_string($v['refresh_token']??null)||$v['refresh_token']===''||!cseo_write_scope_ok($v['scope']??null))throw new DomainException('Sitemap write authorisation is missing. Connect sitemap access.');
 $r=cseo_request('https://oauth2.googleapis.com/token',http_build_query(['client_id'=>$c['client_id'],'client_secret'=>$c['client_secret'],'refresh_token'=>$v['refresh_token'],'grant_type'=>'refresh_token']));
 if(!is_string($r['access_token']??null)||$r['access_token']===''||(isset($r['scope'])&&!cseo_write_scope_ok($r['scope'])))throw new DomainException('Google sitemap permission unavailable. Reconnect sitemap access.');
 return $r['access_token'];
}
function cseo_write_save(array $c,array $r):void{
 if(!is_string($r['refresh_token']??null)||$r['refresh_token']===''||!cseo_write_scope_ok($r['scope']??null))throw new DomainException('Google did not grant offline sitemap write access. Reconnect and approve the requested scope.');
 $data=json_encode(['client_id'=>$c['client_id'],'refresh_token'=>$r['refresh_token'],'scope'=>$r['scope'],'connected_at'=>gmdate('c')],JSON_THROW_ON_ERROR);
 $tmp=CSEO_WRITE_TOKEN.'.'.bin2hex(random_bytes(12)).'.tmp';$old=umask(0077);
 try{
  $f=fopen($tmp,'xb');if(!$f)throw new DomainException('Could not create private sitemap token file.');
  try{if(fwrite($f,$data)!==strlen($data)||!fflush($f))throw new DomainException('Could not save sitemap token.');}finally{fclose($f);}
  if(!chmod($tmp,0600)||!rename($tmp,CSEO_WRITE_TOKEN))throw new DomainException('Could not install sitemap token.');
 }finally{umask($old);if(is_file($tmp))@unlink($tmp);}
}
