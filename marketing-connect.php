<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';define('CROWN_MARKETING_SUITE',true);require __DIR__.'/marketing-suite-core.php';require __DIR__.'/marketing-meta-core.php';
function ms_cli_hidden(string $prompt):string{
 if(in_array('--stdin',$_SERVER['argv']??[],true)){
  $line=fgets(STDIN,8192);
  if($line===false)throw new DomainException('No token supplied on stdin.');
  return trim($line);
 }
 if(!function_exists('stream_isatty')||!stream_isatty(STDIN)||!function_exists('exec'))throw new DomainException('Run interactively in the Hostinger SSH terminal.');
 fwrite(STDOUT,$prompt);
 $code=1;exec('stty -echo',$unused,$code);if($code!==0)throw new DomainException('Cannot securely hide input.');
 try{$line=fgets(STDIN,8192);if($line===false)throw new DomainException('Input cancelled.');return trim($line);}
 finally{exec('stty echo');fwrite(STDOUT,"\n");}
}
function ms_private_write(string $path,array $cfg):void{
 $old=umask(0077);$tmp=$path.'.'.bin2hex(random_bytes(12)).'.tmp';
 try{
  $f=fopen($tmp,'x');if(!$f)throw new RuntimeException('Private file creation failed.');
  $v="<?php\nreturn ".var_export($cfg,true).";\n";
  try{if(fwrite($f,$v)!==strlen($v)||!fflush($f))throw new RuntimeException('Private file write failed.');}finally{fclose($f);}
  if(!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('Private file update failed.');
 }finally{umask($old);if(is_file($tmp))@unlink($tmp);}
}
try{
 $action=$argv[1]??'--list';$d=db();
 if($action==='--list'){
  $q=$d->query("SELECT a.id,a.client_id,a.external_id,a.label,a.sync_state,a.sync_requested,a.last_sync_at FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.provider='meta' AND c.archived=0 ORDER BY a.id");
  foreach($q->fetchAll() as $a)echo 'Reference '.$a['external_id'].' | Client '.$a['client_id'].' | '.$a['label'].' | '.$a['sync_state'].' | last success '.($a['last_sync_at']??'never')."\n";
  echo "No access tokens displayed.\n";exit;
 }
 if(!in_array($action,['--connect','--disconnect'],true))throw new DomainException('Usage: php marketing-connect.php --list | --connect ACCOUNT_ID API_VERSION | --disconnect ACCOUNT_ID');
 $account=preg_replace('/^act_/','',(string)($argv[2]??''));
 if(!preg_match('/^[0-9]{5,32}$/D',$account))throw new DomainException('Enter the registered Meta account ID.');
 $q=$d->prepare("SELECT a.* FROM marketing_accounts a JOIN marketing_clients c ON c.id=a.client_id WHERE a.provider='meta' AND a.external_id=? AND c.archived=0");$q->execute([$account]);$a=$q->fetch();if(!$a)throw new DomainException('Register this account under its correct client in Platform integrations first.');
 $path=dirname(__DIR__).'/crownstun-marketing-platforms.php';
 $dir=dirname($path);if(!is_writable($dir)||is_link($path))throw new RuntimeException('Private directory unavailable.');
 if((int)$d->query("SELECT GET_LOCK('crownstun_meta_sync_v1',10)")->fetchColumn()!==1)throw new DomainException('Sync is running. Try the command again after it completes.');
 try{
  $cfg=is_file($path)?require $path:['enabled'=>false,'meta_version'=>'','meta_accounts'=>[]];
  if(!is_array($cfg)||!is_array($cfg['meta_accounts']??null))throw new RuntimeException('Invalid existing private configuration.');
  if($action==='--disconnect'){
   ms_account_toggle($d,(int)$a['client_id'],(int)$a['id'],false);
   unset($cfg['meta_accounts'][$account]);if(!$cfg['meta_accounts'])$cfg['enabled']=false;
   ms_private_write($path,$cfg);echo "Local sync disabled and token binding removed. Revoke the grant in Meta separately if needed. Historical records retained.\n";exit;
  }
  $version=(string)($argv[3]??'');if(!preg_match('/^v[0-9]{1,2}\.0$/D',$version))throw new DomainException('Provide the supported API version from your Meta developer app.');
  if($cfg['meta_accounts']&&($cfg['meta_version']??'')!==$version)throw new DomainException('Existing accounts use a different API version. Review them before changing the shared version.');
  echo 'Connecting '.$a['label'].' (account '.$account.', client '.$a['client_id'].").\n";
  echo "Use only a token with authorized ads_read / reporting access for this account. Do not paste it into chat or a command argument.\n";
  $stage='Token input';
  $token=ms_cli_hidden('Meta read-only access token (hidden): ');
  if(strlen($token)<20||strlen($token)>4096||preg_match('/\s/',$token))throw new DomainException('Invalid token format.');
  $get=static fn(string $p,array $params):array=>ms_meta_get($version,$p,$params,$token);
  $stage='Account identity';
  $base='act_'.$account;$meta=$get($base,['fields'=>'account_id,currency,timezone_name']);
  if((string)($meta['account_id']??'')!==$account)throw new DomainException('Account identity verification failed.');
  echo "Account identity: PASS\n";$stage='Campaign read';
  $check=$get($base.'/campaigns',['fields'=>'id','limit'=>1]);if(!isset($check['data'])||!is_array($check['data']))throw new DomainException('Campaign read access not verified.');
  echo "Campaign read: PASS\n";$stage='Insights read';
  $check=$get($base.'/insights',['level'=>'account','fields'=>'date_start,date_stop,impressions','date_preset'=>'last_7d','time_increment'=>1,'limit'=>1]);if(!isset($check['data'])||!is_array($check['data']))throw new DomainException('Insights read access not verified.');
  echo "Insights read: PASS\n";$stage='Private configuration save';
  $cfg['meta_version']=$version;$cfg['meta_accounts'][$account]=['client_id'=>(int)$a['client_id'],'token'=>$token];$cfg['enabled']=true;
  ms_private_write($path,$cfg);$stage='Database activation';ms_account_toggle($d,(int)$a['client_id'],(int)$a['id'],true);
  echo "Account identity, campaign and insights read requests succeeded. Token stored privately. Run php marketing-sync.php for full discovery. No advertisements changed.\n";
 }finally{$d->query("SELECT RELEASE_LOCK('crownstun_meta_sync_v1')");}
}catch(Throwable $e){fwrite(STDERR,($e instanceof DomainException?$e->getMessage():('Connection failed at '.($stage??'server setup').'. '.($e instanceof MsMetaRequestException?$e->getMessage(): 'Review server configuration and PHP extensions.').' No token printed.'))."\n");exit(1);}
