<?php
declare(strict_types=1);
// Gemini is used only by the operator CLI to create generic, reusable guides.
// Public requests never contact an AI provider or transmit personal information.
$roles=['Accounting','Nursing','Engineering','Software development','Teaching','Sales','Hospitality','Electrician','Driver','Administration','Logistics','Healthcare support','Fresher'];
$tasks=['summary','experience','cover','interview','translate','tailor'];
$private=dirname(__DIR__);
$cache=$private.'/crownstun-cv-guides.json';
function cvguides(string $file):array {
    $raw=is_file($file)?file_get_contents($file):false;
    $data=is_string($raw)?json_decode($raw,true):null;
    return is_array($data)?$data:[];
}
if(PHP_SAPI==='cli'){
    $action=$argv[1]??'';
    if($action==='--check'){
        $g=cvguides($cache);
        echo 'Cached Gemini guides: '.count(array_intersect(array_keys($g),$roles)).'/'.count($roles).PHP_EOL;
        exit;
    }
    if(!in_array($action,['--generate','--generate-all'],true)){
        echo "Usage: php cv-ai.php --generate 'Accounting' | --generate-all | --check\n";exit(1);
    }
    $selected=$action==='--generate-all'?$roles:[$argv[2]??'Accounting'];
    foreach($selected as $role)if(!in_array($role,$roles,true)){echo "Unknown profession\n";exit(1);}
    $c=require $private.'/crownstun-cv-config.php';
    $key=$c['gemini_api_key']??'';
    if(($c['ai_provider']??'')!=='gemini'||($c['ai_enabled']??false)!==true||!is_string($key)||strlen($key)<20||preg_match('/[\r\n]/',$key)){echo "Gemini configuration missing or disabled\n";exit(1);}
    $model='gemini-3.1-flash-lite';
    if(!function_exists('curl_init')){echo "PHP cURL unavailable\n";exit(1);}
    $lock=fopen($cache.'.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){echo "Another guide generation is running\n";exit(1);}
    chmod($cache.'.lock',0600);
    $g=cvguides($cache);
    foreach($selected as $role){
        if($action==='--generate-all'&&isset($g[$role])){echo $role.": already cached\n";continue;}
        $prompt='Create a generic professional CV writing guide for the broad occupation category '.$role.'. This is not a real person. Return a JSON object with exactly six string fields: summary (three fill-in-the-blank summary examples), experience (four fill-in-the-blank bullet patterns), cover (one fill-in-the-blank letter), interview (eight practice questions), translate (three generic examples of plain-to-professional English), tailor (job alignment checklist). Use square-bracket placeholders for every personal fact, employer, qualification, metric and accomplishment; never imply a user has any skill. No real people, no confidential information, no markdown fences. Plain text in each field, max 1000 characters per field.';
        $payload=['contents'=>[['parts'=>[['text'=>$prompt]]]],'generationConfig'=>['responseMimeType'=>'application/json','maxOutputTokens'=>3000]];
        $ch=curl_init('https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_HTTPHEADER=>['x-goog-api-key: '.$key,'Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>55,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        echo $role.': HTTP '.$status.PHP_EOL;
        if($status!==200||!is_string($body)){echo "Generation stopped. Existing cached guides and local templates remain available.\n";exit(1);}
        $response=json_decode($body,true);$candidate=$response['candidates'][0]??[];$out='';
        if(($candidate['finishReason']??'')!=='STOP'){echo "Incomplete or blocked response\n";exit(1);}
        foreach($candidate['content']['parts']??[] as $part)if(empty($part['thought'])&&is_string($part['text']??null))$out.=$part['text'];
        $guide=json_decode($out,true);$clean=[];
        foreach($tasks as $task){
            if(!is_string($guide[$task]??null)||trim($guide[$task])===''||strlen($guide[$task])>8000){echo "Invalid guide format; no cache change\n";exit(1);}
            $clean[$task]=$guide[$task];
        }
        $g[$role]=$clean;
        $encoded=json_encode($g,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        $tmp=tempnam($private,'cv-guide-');
        if($tmp===false||!chmod($tmp,0600)||file_put_contents($tmp,$encoded)!==strlen($encoded)||!rename($tmp,$cache)){if(is_string($tmp))@unlink($tmp);echo "Cache write failed\n";exit(1);}
        echo $role.": guide saved\n";
    }
    flock($lock,LOCK_UN);fclose($lock);exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function reply(int $status,array $data):never{http_response_code($status);echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')reply(405,['error'=>'POST required']);
if(($_SERVER['HTTP_ORIGIN']??'')!=='https://cv.crownstun.com'||($_SERVER['HTTP_HOST']??'')!=='cv.crownstun.com')reply(403,['error'=>'Origin denied']);
if(!str_starts_with(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json'))reply(415,['error'=>'JSON required']);
if((int)($_SERVER['CONTENT_LENGTH']??0)>1024)reply(413,['error'=>'Only generic guide selections accepted']);
$raw=file_get_contents('php://input',false,null,0,1025);
if(!is_string($raw)||strlen($raw)>1024)reply(413,['error'=>'Only generic guide selections accepted']);
$d=json_decode($raw,true);
if(!is_array($d)||array_diff(array_keys($d),['task','profession']))reply(400,['error'=>'Only generic guide selections accepted']);
$task=$d['task']??'';$role=$d['profession']??'';
if(!in_array($task,$tasks,true)||!in_array($role,$roles,true))reply(400,['error'=>'Unknown guide']);
$g=cvguides($cache);
$guide=$g[$role][$task]??null;
if(!is_string($guide)||trim($guide)==='')reply(404,['error'=>'Guide not cached; local templates remain available']);
reply(200,['text'=>$guide,'source'=>'Gemini-generated generic writing guide','credit_used'=>false]);
