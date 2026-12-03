<?php
require __DIR__.'/bootstrap.php'; require __DIR__.'/domain-service.php'; start_session(); header('Content-Type: application/json; charset=utf-8');
function respond(int $code,array $data): never {http_response_code($code);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST') respond(405,['error'=>'POST required']);
if(!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN']??'')) respond(403,['error'=>'Session expired. Refresh the page and try again.']);
if((int)($_SERVER['CONTENT_LENGTH']??0)>16000) respond(413,['error'=>'Request too large']);
$x=json_decode(file_get_contents('php://input',false,null,0,16001),true);
if(!is_array($x)) respond(400,['error'=>'Invalid request']);
function field(array $x,string $k,int $n,bool $required=false): string { $v=$x[$k]??''; if(!is_string($v)) respond(400,['error'=>'Invalid '.$k]);$v=trim($v);if(strlen($v)>$n*4||mb_strlen($v,'UTF-8')>$n||($required&&$v===''))respond(400,['error'=>'Check '.$k]);return $v; }
$owner=field($x,'owner',120,true);$business=field($x,'business',160,true);$phone=field($x,'phone',24,true);$email=field($x,'email',254);$location=field($x,'location',160);$category=field($x,'category',60,true);$domain=field($x,'domain',100);$notes=field($x,'notes',2000);$id=field($x,'request_id',36,true);
if(($x['consent']??false)!==true||!empty($x['fax'])||!preg_match('/^[a-f0-9-]{36}$/iD',$id)||!preg_match('/^[+0-9 ()-]{7,24}$/D',$phone)||strlen(preg_replace('/\D/','',$phone))<7||strlen(preg_replace('/\D/','',$phone))>15||($email&&!filter_var($email,FILTER_VALIDATE_EMAIL))||($domain&&!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.[a-z]{2,10}$/D',$domain))||!in_array($category,['Retail / Shop','Startup / Tech','Service / Consultant','Food / Cafe','Healthcare / Clinic','Other'],true))respond(400,['error'=>'Check your details and privacy consent.']);
if($domain!==''&&!valid_offer_domain($domain))respond(400,['error'=>'Select a .com, .in or .org domain, or leave it blank for a manual enquiry.']);
try { $d=db(); if(!rate('order',20))respond(429,['error'=>'Too many requests. Try again later.']);
 $existing=$d->prepare('SELECT reference,preferred_domain FROM website_orders WHERE request_id=?');$existing->execute([$id]);$previous=$existing->fetch();if($previous){if($previous['preferred_domain']!==$domain)respond(409,['error'=>'Please refresh and submit a new request.']);respond(200,['reference'=>$previous['reference']]);}
 if($domain!==''){
 try{$verified=domain_lookup($domain)[$domain];}catch(Throwable $e){respond(503,['error'=>'Live domain verification is unavailable. Retry or leave the domain blank for a manual enquiry.']);}
 if($verified['status']!=='available')respond(409,['error'=>'Choose an available standard domain within the offer budget, or leave it blank for a manual enquiry.']);
 } $reference='CS-'.strtoupper(bin2hex(random_bytes(8))); $q=$d->prepare('INSERT INTO website_orders (request_id,reference,owner_name,business_name,phone,email,business_location,category,preferred_domain,notes,consent_at) VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE request_id=request_id');$q->execute([$id,$reference,$owner,$business,$phone,$email,$location,$category,$domain,$notes]); $q=$d->prepare('SELECT reference FROM website_orders WHERE request_id=?');$q->execute([$id]);$ref=$q->fetchColumn();if(!$ref) throw new RuntimeException('Insert not confirmed');respond(200,['reference'=>$ref]); } catch(Throwable $e){error_log('Crownstun order storage failed: '.get_class($e));respond(503,['error'=>'Unable to save your request right now. Please retry.']);}
