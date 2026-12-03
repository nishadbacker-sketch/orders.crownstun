<?php
require __DIR__.'/bootstrap.php';require __DIR__.'/domain-service.php';start_session();
header('Content-Type: application/json; charset=utf-8');
function domain_response(int $code,array $data): never {http_response_code($code);echo json_encode($data);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')domain_response(405,['error'=>'POST required']);
if(!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN']??''))domain_response(403,['error'=>'Refresh the page and try again.']);
$x=json_decode(file_get_contents('php://input',false,null,0,2048),true);$d=$x['domain']??null;
if(!is_string($d)||!valid_offer_domain($d))domain_response(400,['error'=>'Enter a valid .com, .in or .org domain.']);
try{
 if(!rate('domain-check',30))domain_response(429,['error'=>'Too many searches. Try again later.']);
 if(domain_token()==='')domain_response(503,['error'=>'Live checking is not configured yet. Contact Crownstun to confirm availability.']);
 session_write_close();
 $rows=domain_lookup($d,true);
 $suggestions=array_values(array_filter($rows,fn($r)=>$r['domain']!==$d&&$r['status']==='available'));
 usort($suggestions,fn($a,$b)=>$a['price_inr']<=>$b['price_inr']);
 domain_response(200,$rows[$d]+['suggestions'=>array_slice($suggestions,0,6)]);
}catch(Throwable $e){domain_response(503,['error'=>'Live GoDaddy verification is temporarily unavailable. Try again or leave the domain blank for a manual enquiry.']);}
