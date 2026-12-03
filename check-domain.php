<?php
require __DIR__.'/bootstrap.php';
require __DIR__.'/domain-service.php';
start_session();
header('Content-Type: application/json; charset=utf-8');
function domain_response(int $code,array $data): never {http_response_code($code);echo json_encode($data);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')domain_response(405,['error'=>'POST required']);
if(!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN']??''))domain_response(403,['error'=>'Refresh the page and try again.']);
$x=json_decode(file_get_contents('php://input',false,null,0,2048),true);
$d=$x['domain']??null;
if(!is_string($d)||!valid_offer_domain($d))domain_response(400,['error'=>'Enter a valid .com, .in or .org domain.']);
try{
 if(!rate('domain-check',30))domain_response(429,['error'=>'Too many searches. Try again later.']);
 $rows=domain_lookup($d,true);
 $suggestions=[];
 foreach($rows as $name=>$status){if($name!==$d&&$status==='available')$suggestions[]=$name;}
 if($rows[$d]!=='available'&&count($suggestions)<3){
   [$label,$tld]=explode('.',$d,2);
   foreach(['com','in','org'] as $ext){if($ext===$tld)continue;$candidate=$label.'.'.$ext;if(in_array($candidate,$suggestions,true))continue;
   try{$extra=domain_lookup($candidate);if($extra[$candidate]==='available')$suggestions[]=$candidate;}catch(Throwable $e){break;}
   }
 }
 domain_response(200,['domain'=>$d,'status'=>$rows[$d],'suggestions'=>array_slice(array_values(array_unique($suggestions)),0,6)]);
}catch(Throwable $e){domain_response(503,['error'=>'Live domain verification is temporarily unavailable. Please try again later.']);}
