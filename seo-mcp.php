<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
if(strtolower((string)($_SERVER['HTTP_HOST']??''))!=='orders.crownstun.com'){http_response_code(403);exit;}
define('CROWN_SEO_ADMIN',true);define('CROWN_SEO_MCP',true);require __DIR__.'/marketing-seo-core.php';require __DIR__.'/seo-mcp-auth.php';
function sm_tool(string $name,string $title,string $desc,array $props,array $required=[]):array{
 return ['name'=>$name,'title'=>$title,'description'=>$desc,'inputSchema'=>['type'=>'object','properties'=>(object)$props,'required'=>$required,'additionalProperties'=>false],'annotations'=>['readOnlyHint'=>true,'destructiveHint'=>false,'openWorldHint'=>true,'idempotentHint'=>true],'securitySchemes'=>[['type'=>'oauth2','scopes'=>[SM_SCOPE]]],'_meta'=>['securitySchemes'=>[['type'=>'oauth2','scopes'=>[SM_SCOPE]]]]];
}
function sm_tools():array{
 $site=['type'=>'string','description'=>'Exact property identifier returned by list_properties, for example sc-domain:nbake.in.'];
 return [
 sm_tool('list_properties','List Search Console properties','List approved Crownstun website properties accessible through the connected Google account.',[]),
 sm_tool('search_performance','Search Console performance','Read final Google Search Analytics metrics, top queries and pages, with previous-period comparison. Up to 250 rows per dimension.', ['property'=>$site,'days'=>['type'=>'integer','enum'=>[7,14,28,90],'default'=>28],'host'=>['type'=>'string','description'=>'Optional exact Crownstun subdomain filter for the sc-domain:crownstun.com property.']],['property']),
 sm_tool('inspect_url','Inspect Google indexing status','Read the Google index status for a URL within an authorised property. Does not request indexing or run a live test.', ['property'=>$site,'url'=>['type'=>'string','description'=>'Full HTTP(S) URL within the property.']],['property','url']),
 sm_tool('list_sitemaps','List Google sitemaps','Read sitemap submission and processing status, errors and warnings for an authorised property. No modifications.', ['property'=>$site],['property'])
 ];
}
function sm_call(string $name,array $args):array{
 $token=cseo_oauth_refresh();$sites=cseo_sites($token);
 if($name==='list_properties')return ['properties'=>$sites,'source'=>'Google Search Console','read_only'=>true];
 $site=sm_str($args,'property',512);if(!isset($sites[$site]))throw new DomainException('Property not authorised. Call list_properties first.');
 if($name==='search_performance'){
  $days=$args['days']??28;if(!is_int($days)||!in_array($days,[7,14,28,90],true))throw new DomainException('Invalid days.');
  $host=sm_str($args,'host',255);if($host!==''&&!in_array($host,cseo_hosts($site),true))throw new DomainException('Invalid host filter.');
  return cseo_report($token,$site,$host,$days);
 }
 if($name==='list_sitemaps')return cseo_request('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/sitemaps',null,$token);
 if($name==='inspect_url'){
  $url=sm_str($args,'url',2048);$p=parse_url($url);
  if(!is_array($p)||!in_array($p['scheme']??'',['http','https'],true)||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment']))throw new DomainException('Invalid URL.');
  $host=strtolower($p['host']);$root=cseo_site_host($site);
  if(str_starts_with($site,'sc-domain:')){if($host!==$root&&!str_ends_with($host,'.'.$root))throw new DomainException('URL outside selected property.');}
  elseif(!str_starts_with($url,$site))throw new DomainException('URL outside selected URL-prefix property.');
  return cseo_request('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect',json_encode(['inspectionUrl'=>$url,'siteUrl'=>$site,'languageCode'=>'en-US'],JSON_THROW_ON_ERROR),$token);
 }
 throw new DomainException('Unknown tool.');
}
function sm_rpc():never{
 sm_check_bearer();$method=$_SERVER['REQUEST_METHOD']??'';
 if($method!=='POST'){header('Allow: POST');http_response_code(405);exit;}
 $origin=$_SERVER['HTTP_ORIGIN']??'';if($origin!==''&&$origin!=='https://chatgpt.com'&&$origin!==SM_ISS)sm_error('invalid_origin',403);
 $q=sm_read_json();$id=$q['id']??null;$method=sm_str($q,'method',100);
 if(($q['jsonrpc']??null)!=='2.0'||$method==='')sm_json(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>-32600,'message'=>'Invalid request']]);
 if(!array_key_exists('id',$q)){http_response_code(202);exit;}
 $params=is_array($q['params']??null)?$q['params']:[];
 if($method==='initialize'){$requested=sm_str($params,'protocolVersion',20);$version=in_array($requested,['2024-11-05','2025-03-26','2025-06-18','2025-11-25'],true)?$requested:'2025-11-25';$result=['protocolVersion'=>$version,'capabilities'=>['tools'=>(object)[]],'serverInfo'=>['name'=>'crownstun-search-console','version'=>'1.0.0']];}
 elseif($method==='ping')$result=(object)[];
 elseif($method==='tools/list')$result=['tools'=>sm_tools()];
 elseif($method==='tools/call'){
  try{$name=sm_str($params,'name',100);if(!in_array($name,array_column(sm_tools(),'name'),true))throw new DomainException('Unknown tool.');$args=is_array($params['arguments']??null)?$params['arguments']:[];$data=sm_call($name,$args);$result=['content'=>[['type'=>'text','text'=>json_encode($data,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)]],'structuredContent'=>$data];}
  catch(DomainException $e){$result=['isError'=>true,'content'=>[['type'=>'text','text'=>$e->getMessage()]]];}catch(Throwable $e){$result=['isError'=>true,'content'=>[['type'=>'text','text'=>'Search Console request failed. Check the connection.']]];}
 }else sm_json(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>-32601,'message'=>'Method not found']]);
 sm_json(['jsonrpc'=>'2.0','id'=>$id,'result'=>$result]);
}
try{
 $path=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
 if(in_array($path,['/.well-known/oauth-protected-resource','/.well-known/oauth-protected-resource/seo-mcp.php','/.well-known/oauth-authorization-server'],true))sm_metadata($path);
 if($path==='/seo-mcp-register')sm_register();
 if($path==='/seo-mcp-authorize')sm_authorize();
 if($path==='/seo-mcp-token')sm_token();
 if($path==='/seo-mcp.php')sm_rpc();
 sm_error('not_found',404);
}catch(DomainException $e){sm_json(['error'=>'connection_unavailable','error_description'=>$e->getMessage()],503);}catch(Throwable $e){sm_error('server_error',500);}
