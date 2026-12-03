<?php
declare(strict_types=1);
function valid_offer_domain(string $domain): bool {
 return (bool)preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(com|in|org)$/D',$domain);
}
function domain_json(string $url): array {
 if(!function_exists('curl_init'))throw new RuntimeException('cURL unavailable');
 $ch=curl_init($url);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Accept: application/json']]);
 $body=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if($body===false||$code!==200)throw new RuntimeException('Lookup service unavailable');
 $data=json_decode($body,true,512,JSON_THROW_ON_ERROR);
 if(!is_array($data))throw new RuntimeException('Invalid lookup response');
 return $data;
}
function domain_usd_to_inr(float $usd): float {
 static $fx=null;
 if($fx===null){
 $r=domain_json('https://api.frankfurter.dev/v1/latest?base=USD&symbols=INR');
 $v=$r['rates']['INR']??null;$date=strtotime((string)($r['date']??''));
 if(!is_numeric($v)||$v<=0||!$date||$date<time()-7*86400||$date>time()+86400)throw new RuntimeException('Exchange rate unavailable');
 $fx=(float)$v;
 }
 return $usd*$fx;
}
function domain_single(string $domain): array {
 $row=['domain'=>$domain,'status'=>'unknown','price_inr'=>null];
 $data=domain_json('https://api.digmyname.com/functions/v1/public-api/check?domain='.rawurlencode($domain));
 if(strtolower((string)($data['domain']??''))!==$domain)return $row;
 if(($data['confidence']??'')!=='high')return $row;
 if(($data['available']??null)===false){$row['status']='unavailable';return $row;}
 if(($data['available']??null)!==true)return $row;
 if(($data['premium']??null)===true){$row['status']='premium';return $row;}
 $row['status']='price_unverified';
 if(($data['premium']??null)!==false)return $row;
 // Prefer GoDaddy's listed registration price to preserve the user's registrar preference.
 $price=null;
 foreach(($data['all_registrars']??[]) as $p){
 if(!is_array($p))continue;
 if(strtolower(trim((string)($p['name']??$p['registrar']??'')))==='godaddy'&&is_numeric($p['price_usd']??null)&&$p['price_usd']>0){$price=(float)$p['price_usd'];break;}
 }
 $cheapest=$data['cheapest']??[];
 if($price===null&&is_array($cheapest)&&strtolower(trim((string)($cheapest['registrar']??'')))==='godaddy'&&is_numeric($cheapest['price_usd']??null)&&$cheapest['price_usd']>0)$price=(float)$cheapest['price_usd'];
 if($price===null)return $row;
 try{$estimated=ceil((domain_usd_to_inr($price)*1.18*1.02+50)*100)/100;}catch(Throwable $e){return $row;}
 $row['price_inr']=$estimated;$row['status']=$estimated<1500?'available':'over_budget';
 return $row;
}
function domain_lookup(string $domain,bool $alternatives=false): array {
 if(!valid_offer_domain($domain))throw new InvalidArgumentException('Invalid domain');
 $result=[$domain=>domain_single($domain)];
 if($alternatives&&$result[$domain]['status']!=='available'){
 [$label,$ext]=explode('.',$domain,2);
 foreach(['com','in','org'] as $t){
 if($t===$ext)continue;$candidate=$label.'.'.$t;
 try{$result[$candidate]=domain_single($candidate);}catch(Throwable $e){continue;}
 }
 }
 return $result;
}
