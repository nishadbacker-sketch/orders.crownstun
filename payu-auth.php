<?php
// Server-side OAuth only. Never display, log or persist access tokens in the browser.
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function crown_payu_config():array{
 $path=dirname(__DIR__).'/crownstun-payu-config.php';
 if(!is_file($path)||!is_readable($path))throw new DomainException('Private PayU configuration not readable. Check the file above public_html.');
 try{$c=require $path;}catch(Throwable $e){throw new DomainException('Private PayU configuration could not be loaded. Check PHP syntax.');}
 if(!is_array($c)||!in_array($c['mode']??null,['live','test'],true))throw new DomainException('Set PayU mode to live or test.');
 foreach(['client_id','client_secret','merchant_id'] as $k){if(!is_string($c[$k]??null)||trim($c[$k])===''||str_starts_with($c[$k],'PASTE_'))throw new DomainException('Complete the private PayU configuration.');}
 return $c;
}
function crown_payu_token(array $c):array{
 if(!function_exists('curl_init'))throw new DomainException('PHP cURL is unavailable.');
 $url=$c['mode']==='live'?'https://accounts.payu.in/oauth/token':'https://uat-accounts.payu.in/oauth/token';
 $scopes='create_payment_links update_payment_links read_payment_links';
 $ch=curl_init($url);if(!$ch)throw new DomainException('Unable to initialize HTTPS connection.');
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['client_id'=>$c['client_id'],'client_secret'=>$c['client_secret'],'grant_type'=>'client_credentials','scope'=>$scopes],'','&',PHP_QUERY_RFC3986),CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded','Accept: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
 try{$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);}finally{curl_close($ch);}
 if($body===false||$status===0)throw new DomainException('Unable to reach PayU over HTTPS. Check hosting outbound connectivity.');
 if($status===401)throw new DomainException('PayU rejected authentication. Check mode and rotated credentials.');
 if($status!==200)throw new DomainException('PayU authentication failed (HTTP '.$status.'). Check API access and scopes.');
 $data=json_decode($body,true);
 if(!is_array($data)||!is_string($data['access_token']??null)||$data['access_token']===''||strtolower((string)($data['token_type']??''))!=='bearer'||!is_numeric($data['expires_in']??null)||(int)$data['expires_in']<=0)throw new DomainException('PayU returned an unexpected token response.');
 $granted=preg_split('/\s+/',trim((string)($data['scope']??'')));foreach(explode(' ',$scopes) as $scope){if(!in_array($scope,$granted,true))throw new DomainException('PayU did not grant all requested scopes. Confirm account permissions.');}
 return ['access_token'=>$data['access_token'],'expires_in'=>(int)$data['expires_in'],'expires_at'=>time()+(int)$data['expires_in'],'scope'=>$scopes];
}
function crown_payu_test():void{
 if(empty($_SESSION['admin']))throw new DomainException('Sign in required.');
 if(time()-(int)($_SESSION['payu_last_test']??0)<15)throw new DomainException('Please allow 15 seconds between authentication tests.');
 $_SESSION['payu_last_test']=time();
 $result=['ok'=>false,'at'=>gmdate('Y-m-d H:i:s').' UTC'];
 try{$c=crown_payu_config();$token=crown_payu_token($c);$result['ok']=true;$result['mode']=$c['mode'];$result['expires_in']=$token['expires_in'];$result['message']='OAuth authentication succeeded; all three scopes granted.';unset($token);}
 catch(Throwable $e){$result['message']=$e instanceof DomainException?$e->getMessage():'Authentication test unavailable. Check configuration.';}
 $_SESSION['payu_test_result']=$result;header('Location: admin.php#payu');exit;
}
