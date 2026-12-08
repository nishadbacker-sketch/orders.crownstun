<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
function pdfreply(int $s,array $v):never{http_response_code($s);echo json_encode($v,JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['HTTP_HOST']??'')!=='cv.crownstun.com'||($_SERVER['HTTP_ORIGIN']??'')!=='https://cv.crownstun.com'||($_SERVER['REQUEST_METHOD']??'')!=='POST')pdfreply(403,['error'=>'Request denied']);
try{$p=dirname(__DIR__).'/crownstun-cv-config.php';$c=is_file($p)?require $p:[];if(($c['pdf_import_enabled']??false)!==true)pdfreply(503,['error'=>'PDF import not activated. Paste the text instead.']);
if(($_POST['consent']??'')!=='yes')pdfreply(400,['error'=>'PDF processing consent required']);
ini_set('session.use_strict_mode','1');session_name('CVMATEAI');session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax','path'=>'/']);session_start();$uid=(int)($_SESSION['cv_account_id']??0);$version=(int)($_SESSION['cv_auth_version']??0);session_write_close();
$q=db()->prepare('SELECT 1 FROM cv_email_auth WHERE account_id=? AND auth_version=? AND verified_at IS NOT NULL');$q->execute([$uid,$version]);if(!$q->fetchColumn())pdfreply(401,['error'=>'Sign in first']);
if(!rate('cv-pdf',10))pdfreply(429,['error'=>'PDF import limit reached']);
$f=$_FILES['pdf']??null;if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name'])||($f['size']??0)>2000000||($f['size']??0)<5)pdfreply(400,['error'=>'Choose a PDF under 2 MB']);
$path=$f['tmp_name'];if(file_get_contents($path,false,null,0,5)!=='%PDF-')pdfreply(400,['error'=>'Invalid PDF']);
$wrapper=$c['pdf_sandbox_command']??'';if(!is_string($wrapper)||!str_starts_with($wrapper,dirname(__DIR__).'/')||!is_file($wrapper)||!is_executable($wrapper)||!function_exists('proc_open'))pdfreply(503,['error'=>'Isolated PDF extraction is unavailable']);
/* The private operator-installed wrapper must sandbox the parser: no network, limited CPU/RAM, no access to application secrets. It receives a temporary PDF path and writes plain text to stdout. */
$proc=proc_open([$wrapper,$path],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,['PATH'=>'/usr/bin:/bin']);if(!is_resource($proc))pdfreply(503,['error'=>'PDF processor unavailable']);fclose($pipes[0]);stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);$out='';$until=microtime(true)+12;$ok=false;
try{while(microtime(true)<$until){$out.=stream_get_contents($pipes[1],65536);stream_get_contents($pipes[2],65536);if(strlen($out)>65536)break;$status=proc_get_status($proc);if(!$status['running']){$out.=stream_get_contents($pipes[1],65536);$ok=$status['exitcode']===0&&strlen($out)<=65536;break;}usleep(20000);}}finally{if(!$ok)proc_terminate($proc,9);fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);@unlink($path);}
if(!$ok||trim($out)==='')pdfreply(422,['error'=>'No readable PDF text. Scanned PDFs may require OCR; paste text instead.']);pdfreply(200,['text'=>mb_substr($out,0,10000,'UTF-8')]);
}catch(Throwable $e){pdfreply(503,['error'=>'PDF extraction unavailable']);}
