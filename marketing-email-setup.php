<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
try{
 $cmd=$argv[1]??'--check';if(!in_array($cmd,['--check','--enable','--disable'],true))throw new DomainException('Use --check, --enable or --disable.');
 $root=dirname(__DIR__);$path=$root.'/crownstun-report-relay-config.php';
 if(!is_file($path)||!is_readable($path)||is_link($path))throw new DomainException('Existing private relay config required.');
 $cfg=require $path;
 if(!is_array($cfg)||($cfg['enabled']??false)!==true||!is_string($cfg['key']??null)||!preg_match('/^[a-f0-9]{64}$/D',$cfg['key']))throw new DomainException('Existing relay must be enabled and configured.');
 $ready=true;
 foreach(['crownstun-logo.jpg','swastha-logo.jpg'] as $name){
  $p=$root.'/crownstun-report-brand/'.$name;
  $ok=is_file($p)&&is_readable($p)&&!is_link($p)&&filesize($p)<=100000;
  if($ok){$info=@getimagesize($p);$ok=$info&&$info['mime']==='image/jpeg';}
  echo $name.': '.($ok?'PASS':'MISSING OR INVALID')."\n";$ready=$ready&&$ok;
 }
 if($cmd==='--enable'&&!$ready)throw new DomainException('Provision exact approved logo files first.');
 if($cmd!=='--check'){
  $cfg['email_only_enabled']=$cmd==='--enable';
  $tmp=$path.'.'.bin2hex(random_bytes(8)).'.tmp';$old=umask(0077);
  try{
   $v="<?php\nreturn ".var_export($cfg,true).";\n";
   if(file_put_contents($tmp,$v,LOCK_EX)!==strlen($v)||!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('Config write failed.');
  }finally{umask($old);if(is_file($tmp))@unlink($tmp);}
 }
 echo 'Email-only format: '.(($cfg['email_only_enabled']??false)===true?'enabled':'disabled')."\n";
 echo "PDF delivery remains supported. No message sent. Existing recipients and relay key preserved.\n";
 if(!$ready&&$cmd!=='--disable')exit(1);
}catch(Throwable $e){fwrite(STDERR,($e instanceof DomainException?$e->getMessage():'Email-only configuration requires review.')."\n");exit(1);}
