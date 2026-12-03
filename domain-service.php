<?php
declare(strict_types=1);
function valid_offer_domain(string $domain): bool {
 return (bool)preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(com|in|org)$/D',$domain);
}
function domain_lookup(string $domain,bool $alternatives=false): array {
 if(!valid_offer_domain($domain)) throw new InvalidArgumentException('Invalid domain');
 $token=trim((string)(getenv('HOSTINGER_API_TOKEN')?: (config()['hostinger_api_token']??'')));
 if($token===''||!function_exists('curl_init')) throw new RuntimeException('Domain service not configured');
 [$name,$tld]=explode('.',$domain,2);
 $payload=['domain'=>$name,'tlds'=>$alternatives?[$tld]:[$tld],'with_alternatives'=>$alternatives];
 $ch=curl_init('https://developers.hostinger.com/api/domains/v1/availability');
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Content-Type: application/json','Accept: application/json'],CURLOPT_POSTFIELDS=>json_encode($payload)]);
 $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if($body===false||$status!==200) throw new RuntimeException('Domain service unavailable');
 $items=json_decode($body,true,512,JSON_THROW_ON_ERROR);
 if(isset($items['data']))$items=$items['data'];
 if(!is_array($items)||!array_is_list($items))throw new RuntimeException('Unexpected domain response');
 $result=[];
 foreach($items as $item){
 if(!is_array($item)||!is_string($item['domain']??null))continue;
 $d=strtolower($item['domain']);if(!valid_offer_domain($d))continue;
 $a=$item['is_available']??$item['isAvailable']??null;
 $p=$item['is_premium']??$item['isPremium']??null;
 $restriction=$item['restriction']??null;
 $result[$d]=($a===false)?'unavailable':(($a===true&&$p===false&&($restriction===null||$restriction===''))?'available':(($p===true||!empty($restriction))?'not_eligible':'unknown'));
 }
 if(!isset($result[$domain]))throw new RuntimeException('Domain status missing');
 return $result;
}
