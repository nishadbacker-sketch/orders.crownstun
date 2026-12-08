<?php
declare(strict_types=1);
if(!defined('CROWN_SEO_ADMIN')){http_response_code(403);exit;}
const CSEO_SITEMAP_PROPERTY='sc-domain:crownstun.com';
function cseo_sitemap_targets():array{
 return ['https://www.crownstun.com/sitemap.xml','https://orders.crownstun.com/sitemap.xml','https://website.crownstun.com/sitemap.xml','https://marketing.crownstun.com/sitemap.xml','https://microgreens.crownstun.com/sitemap.xml','https://candle.crownstun.com/sitemap.xml','https://skillsincubator.crownstun.com/sitemap.xml'];
}
function cseo_sitemap_endpoint(?string $url=null):string{
 $base='https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode(CSEO_SITEMAP_PROPERTY).'/sitemaps';
 if($url===null)return $base;
 if(!in_array($url,cseo_sitemap_targets(),true))throw new DomainException('Sitemap is not in the approved Crownstun list.');
 return $base.'/'.rawurlencode($url);
}
function cseo_sitemap_xml_ok(string $raw,string $url):bool{
 if(!in_array($url,cseo_sitemap_targets(),true)||$raw===''||strlen($raw)>524288||stripos($raw,'<!DOCTYPE')!==false||!function_exists('simplexml_load_string'))return false;
 $xml=@simplexml_load_string($raw,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
 if($xml===false||$xml->getName()!=='urlset'||($xml->getDocNamespaces()['']??'')!=='http://www.sitemaps.org/schemas/sitemap/0.9')return false;
 $xml->registerXPathNamespace('s','http://www.sitemaps.org/schemas/sitemap/0.9');
 $locs=$xml->xpath('/s:urlset/s:url/s:loc');if(!$locs)return false;
 $host=parse_url($url,PHP_URL_HOST);
 foreach($locs as $loc){$p=parse_url(trim((string)$loc));if(!is_array($p)||($p['scheme']??'')!=='https'||($p['host']??'')!==$host||isset($p['user'],$p['pass'])||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['fragment']))return false;}
 return true;
}
function cseo_sitemap_public_ok(string $url):bool{
 if(!in_array($url,cseo_sitemap_targets(),true)||!function_exists('curl_init'))return false;
 $raw='';$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_WRITEFUNCTION=>function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>524288)return 0;$raw.=$chunk;return strlen($chunk);}]);
 $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
 return $ok!==false&&$status===200&&cseo_sitemap_xml_ok($raw,$url);
}
function cseo_sitemap_submit_one(string $token,string $url):int{
 $ch=curl_init(cseo_sitemap_endpoint($url));curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>'PUT',CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json','Content-Length: 0'],CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);$raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return is_string($raw)?$code:0;
}
function cseo_sitemap_batch():array{
 $token=cseo_write_refresh();
 if((cseo_sites($token)[CSEO_SITEMAP_PROPERTY]??null)!=='siteOwner')throw new DomainException('Crownstun Domain owner access required.');
 $before=cseo_request(cseo_sitemap_endpoint(),null,$token);$existing=array_column($before['sitemap']??[],'path');
 $out=[];$start=microtime(true);
 foreach(cseo_sitemap_targets() as $url){
  if(in_array($url,$existing,true)){$out[$url]='Already submitted';continue;}
  if(microtime(true)-$start>12){$out[$url]='Deferred: retry batch to continue';continue;}
  if(!cseo_sitemap_public_ok($url)){$out[$url]='Skipped: public sitemap could not be validated';continue;}
  $code=cseo_sitemap_submit_one($token,$url);$out[$url]=$code>=200&&$code<300?'Accepted by API; check Google processing':'Submission failed (HTTP '.$code.')';
 }
 return $out;
}
