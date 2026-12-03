<?php
declare(strict_types=1);
function valid_offer_domain(string $domain): bool {
 return (bool)preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(com|in|org)$/D',$domain);
}
function domain_token(): string {return trim((string)(getenv('GODADDY_PAT')?: (config()['godaddy_api_token']??'')));}
function domain_http(string $url,array $headers=[],?array $body=null): array {
 if(!function_exists('curl_init'))throw new RuntimeException('cURL unavailable');
 $ch=curl_init($url);
 $opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>12,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>array_merge(['Accept: application/json'],$headers)];
 if($body!==null){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=json_encode($body,JSON_THROW_ON_ERROR);}
 curl_setopt_array($ch,$opts);$raw=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if($raw===false||$code!==200)throw new RuntimeException('External service unavailable');
 $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if(!is_array($data))throw new RuntimeException('Invalid service response');
 return $data;
}
function domain_inr(int $minor,string $currency): float {
 if($currency==='INR')return $minor/100;
 if($currency!=='USD')throw new RuntimeException('Unsupported currency');
 static $fx=null;
 if($fx===null){$r=domain_http('https://api.frankfurter.dev/v2/rate/USD/INR');$v=$r['rate']??null;$date=strtotime((string)($r['date']??''));if(!is_numeric($v)||$v<=0||!$date||$date<time()-7*86400||$date>time()+86400)throw new RuntimeException('Exchange rate unavailable');$fx=(float)$v;}
 return $minor/100*$fx;
}
function domain_lookup(string $domain,bool $alternatives=false): array {
 if(!valid_offer_domain($domain))throw new InvalidArgumentException('Invalid domain');
 $token=domain_token();
 if($token===''||preg_match('/[\r\n]/',$token))throw new RuntimeException('GoDaddy not configured');
 [$label,$ext]=explode('.',$domain,2);$names=[$domain];
 if($alternatives){foreach(['com','in','org'] as $t){foreach([$label,'get'.$label,$label.'online',$label.'india'] as $stem){$candidate=$stem.'.'.$t;if(valid_offer_domain($candidate))$names[]=$candidate;}}}
 $names=array_values(array_unique($names));
 $response=domain_http('https://api.godaddy.com/v3/domains/check-availability',['Authorization: Bearer '.$token,'Content-Type: application/json'],['domains'=>$names,'optimizeFor'=>'ACCURACY']);
 if(!is_array($response['items']??null))throw new RuntimeException('Invalid GoDaddy response');
 $result=[];
 foreach($response['items'] as $item){
 if(!is_array($item))continue;$d=strtolower((string)($item['domain']??''));if(!in_array($d,$names,true))continue;
 $row=['domain'=>$d,'status'=>'unknown','price_inr'=>null];
 if(($item['available']??null)===false){$row['status']='unavailable';}
 elseif(($item['available']??null)===true){
 if(($item['inventory']??'')!=='REGISTRY'||($item['premium']??false)===true||($item['isPremium']??false)===true){$row['status']='premium';}
 else {
 $row['status']='price_unverified';
 foreach(($item['prices']??[]) as $p){
 if(($p['term']??'')!=='YEAR'||($p['period']??null)!==1)continue;
 if(!empty($p['fees'])){$row['status']='premium';break;}
 $price=$p['price']??[];$v=$price['value']??null;if(!is_int($v)||$v<0)continue;
 try{$base=domain_inr($v,(string)($price['currencyCode']??''));}catch(Throwable $e){continue;}
 // Estimate includes 18% tax allowance, 2% payment/FX buffer and Rs 50 fee buffer.
 $estimated=ceil(($base*1.18*1.02+50)*100)/100;
 $row['price_inr']=$estimated;$row['status']=$estimated<1500?'available':'over_budget';break;
 }
 }}
 $result[$d]=$row;
 }
 if(!isset($result[$domain]))throw new RuntimeException('Domain status missing');
 return $result;
}
