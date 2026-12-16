<?php
declare(strict_types=1);
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function fin_text($v,int $max,bool $required=true):string{if(!is_string($v)||!mb_check_encoding($v,'UTF-8'))throw new DomainException('Invalid text.');$v=trim($v);if(($required&&$v==='')||mb_strlen($v)>$max||str_contains($v,"\0"))throw new DomainException('Check field length and required fields.');return $v;}
function fin_paise($v):int{if(!is_string($v)||!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D',$v))throw new DomainException('Invalid INR amount.');$p=explode('.',$v);return (int)$p[0]*100+(int)str_pad($p[1]??'',2,'0');}
