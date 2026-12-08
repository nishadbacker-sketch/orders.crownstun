<?php
declare(strict_types=1);
if(!defined('CROWN_SEO_ADMIN')){http_response_code(403);exit;}
const CSEO_KEY_FILE=__DIR__.'/../crownstun-search-console.json';
const CSEO_EMAIL='crownstun-seo@crownstun-marketing.iam.gserviceaccount.com';
const CSEO_SCOPE='https://www.googleapis.com/auth/webmasters.readonly';
function cseo_b64(string $s):string{return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
function cseo_credentials():array{
 if(!is_file(CSEO_KEY_FILE)||!is_readable(CSEO_KEY_FILE))throw new DomainException('Private Google credential is not installed on the server.');
 if(filesize(CSEO_KEY_FILE)>32768)throw new DomainException('Invalid credential file.');
 try{$k=json_decode((string)file_get_contents(CSEO_KEY_FILE),true,8,JSON_THROW_ON_ERROR);}catch(Throwable $e){throw new DomainException('Invalid private credential JSON.');}
 if(!is_array($k)||($k['type']??'')!=='service_account'||($k['client_email']??'')!==CSEO_EMAIL||($k['project_id']??'')!=='crownstun-marketing'||!is_string($k['private_key']??null))throw new DomainException('Credential does not match the approved Crownstun service account.');
 return $k;
}
function cseo_request(string $url,?string $body=null,?string $token=null):array{
 if(!function_exists('curl_init'))throw new DomainException('PHP cURL is required.');
 $headers=['Accept: application/json'];if($token!==null){$headers[]='Authorization: Bearer '.$token;$headers[]='Content-Type: application/json';}elseif($body!==null)$headers[]='Content-Type: application/x-www-form-urlencoded';
 $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);if($body!==null){curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,$body);}
 $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
 if(!is_string($raw)||$code<200||$code>=300){
  $stage=$token===null?'OAuth token exchange':(str_ends_with($url,'/sites')?'Search Console property listing':'Search Analytics query');
  // Extract only documented machine-readable codes, not arbitrary Google messages or secrets.
  $e=is_string($raw)?json_decode($raw,true):null;$reasons=[];
  if(is_array($e)){
   $error=$e['error']??null;
   if(is_string($error))$reasons[]=$error;
   elseif(is_array($error)){
    if(is_string($error['status']??null))$reasons[]=$error['status'];
    foreach(['errors','details'] as $group)foreach(($error[$group]??[]) as $v)if(is_array($v)&&is_string($v['reason']??null))$reasons[]=$v['reason'];
   }
  }
  $allowed=['SERVICE_DISABLED','accessNotConfigured','PERMISSION_DENIED','forbidden','insufficientPermissions','ACCESS_TOKEN_SCOPE_INSUFFICIENT','IAM_PERMISSION_DENIED','consumerInvalid','CONSUMER_INVALID','accountDisabled','invalid_grant','invalid_client','unauthorized_client','access_denied','invalid_scope','UNAUTHENTICATED','authError','invalidCredentials','RESOURCE_EXHAUSTED','rateLimitExceeded','userRateLimitExceeded','quotaExceeded','dailyLimitExceeded','BILLING_DISABLED','ORG_RESTRICTION_VIOLATION','SECURITY_POLICY_VIOLATED','INVALID_ARGUMENT'];
  $reasons=array_values(array_unique(array_intersect($reasons,$allowed)));
  $hint=match(true){
   in_array('SERVICE_DISABLED',$reasons,true)||in_array('accessNotConfigured',$reasons,true)=>'Enable Google Search Console API specifically in project crownstun-marketing.',
   in_array('ACCESS_TOKEN_SCOPE_INSUFFICIENT',$reasons,true)||in_array('insufficientPermissions',$reasons,true)=>'Check the webmasters.readonly OAuth scope and Search Console permissions.',
   $token===null&&$code===403=>'Check Google OAuth credentials and Cloud organisation/security policy.',
   $code===403=>'Check the Search Console API is enabled in project crownstun-marketing and the selected Google identity has property access.',
   $code===400=>'Check the credential, server clock and request parameters.',
   $code===401=>'Check the OAuth configuration or reconnect the Google identity.',
   $code===429=>'Google API quota reached. Retry later.',
   default=>'Check network connectivity and server configuration.'
  };
  throw new DomainException($stage.' — HTTP '.$code.($reasons?' ['.implode(', ',$reasons).']':'').'. '.$hint);
 }
 try{$r=json_decode($raw,true,64,JSON_THROW_ON_ERROR);}catch(Throwable $e){throw new DomainException('Invalid Google response.');}
 if(!is_array($r))throw new DomainException('Invalid Google response.');return $r;
}
require_once __DIR__.'/marketing-seo-oauth.php';
function cseo_token():string{
 if(is_file(CSEO_OAUTH_CLIENT))return cseo_oauth_refresh();
 $k=cseo_credentials();if(!function_exists('openssl_sign'))throw new DomainException('PHP OpenSSL is required.');
 $now=time();$head=cseo_b64(json_encode(['alg'=>'RS256','typ'=>'JWT'],JSON_THROW_ON_ERROR));$claims=cseo_b64(json_encode(['iss'=>CSEO_EMAIL,'scope'=>CSEO_SCOPE,'aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3000],JSON_THROW_ON_ERROR));$unsigned=$head.'.'.$claims;
 if(!openssl_sign($unsigned,$sig,$k['private_key'],OPENSSL_ALGO_SHA256))throw new DomainException('Could not sign the Google credential.');
 $r=cseo_request('https://oauth2.googleapis.com/token',http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$unsigned.'.'.cseo_b64($sig)]));
 if(!is_string($r['access_token']??null)||$r['access_token']==='')throw new DomainException('Google did not return an access token.');return $r['access_token'];
}
function cseo_allowed_host(string $h):bool{
 $h=strtolower($h);foreach(['crownstun.com','nbake.in','swasthalearning.com','benusnaturals.com','gharnic.com'] as $root){if($h===$root||str_ends_with($h,'.'.$root))return true;}return false;
}
function cseo_site_host(string $s):string{
 if(str_starts_with($s,'sc-domain:'))return strtolower(substr($s,10));
 if(!str_starts_with($s,'https://')&&!str_starts_with($s,'http://'))return '';
 return strtolower((string)parse_url($s,PHP_URL_HOST));
}
function cseo_sites(string $token):array{
 $r=cseo_request('https://www.googleapis.com/webmasters/v3/sites',null,$token);$out=[];
 foreach($r['siteEntry']??[] as $v){$s=$v['siteUrl']??null;$p=$v['permissionLevel']??null;if(is_string($s)&&strlen($s)<=512&&cseo_allowed_host(cseo_site_host($s))&&in_array($p,['siteOwner','siteFullUser','siteRestrictedUser'],true))$out[$s]=$p;}ksort($out);return $out;
}
function cseo_hosts(string $site):array{
 if($site!=='sc-domain:crownstun.com')return [];
 return ['crownstun.com','www.crownstun.com','orders.crownstun.com','website.crownstun.com','marketing.crownstun.com','microgreens.crownstun.com','candle.crownstun.com','skillsincubator.crownstun.com'];
}
function cseo_dates(int $days):array{
 if(!in_array($days,[7,14,28,90],true))throw new DomainException('Invalid comparison period.');
 // Search Console uses Pacific Time; omit the latest three days.
 $end=(new DateTimeImmutable('today',new DateTimeZone('America/Los_Angeles')))->modify('-3 days');$start=$end->modify('-'.($days-1).' days');$prevEnd=$start->modify('-1 day');$prevStart=$prevEnd->modify('-'.($days-1).' days');
 return [$start->format('Y-m-d'),$end->format('Y-m-d'),$prevStart->format('Y-m-d'),$prevEnd->format('Y-m-d')];
}
function cseo_query(string $token,string $site,string $from,string $to,array $dims=[],string $host=''):array{
 $q=['startDate'=>$from,'endDate'=>$to,'type'=>'web','dataState'=>'final','dimensions'=>$dims,'rowLimit'=>$dims?250:1];
 if($host!==''){if(!in_array($host,cseo_hosts($site),true))throw new DomainException('Invalid division filter.');$q['dimensionFilterGroups']=[['filters'=>[['dimension'=>'page','operator'=>'includingRegex','expression'=>'^https?://'.str_replace('.','\\.',$host).'(/|$)']]]];}
 $r=cseo_request('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query',json_encode($q,JSON_THROW_ON_ERROR),$token);return is_array($r['rows']??null)?$r['rows']:[];
}
function cseo_metric(array $r):array{
 $i=max(0,(int)($r['impressions']??0));$c=max(0,(int)($r['clicks']??0));return ['clicks'=>$c,'impressions'=>$i,'ctr'=>$i?100*$c/$i:null,'position'=>$i&&is_numeric($r['position']??null)?(float)$r['position']:null];
}
function cseo_report(string $token,string $site,string $host,int $days):array{
 [$a,$b,$c,$d]=cseo_dates($days);
 $current=cseo_query($token,$site,$a,$b,[],$host);$prior=cseo_query($token,$site,$c,$d,[],$host);
 $keywords=cseo_query($token,$site,$a,$b,['query'],$host);$pages=cseo_query($token,$site,$a,$b,['page'],$host);
 return ['site'=>$site,'host'=>$host,'days'=>$days,'from'=>$a,'to'=>$b,'prior_from'=>$c,'prior_to'=>$d,'current'=>$current?cseo_metric($current[0]):null,'prior'=>$prior?cseo_metric($prior[0]):null,'keywords'=>$keywords,'pages'=>$pages,'fetched_at'=>gmdate('Y-m-d H:i:s').' UTC'];
}
