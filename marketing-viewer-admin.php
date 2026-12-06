<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';define('CROWN_MARKETING_VIEWER',true);require __DIR__.'/marketing-viewer-core.php';
try{
 $action=$argv[1]??'--list';$d=db();
 if($action==='--list'){
  foreach($d->query('SELECT v.username,c.name,v.active FROM marketing_viewers v JOIN marketing_clients c ON c.id=v.client_id ORDER BY c.name,v.username')->fetchAll() as $v)echo $v['username'].' | '.$v['name'].' | '.($v['active']?'enabled':'revoked')."\n";exit;
 }
 if($action==='--grant'){
  if(!preg_match('/^[1-9][0-9]{0,17}$/D',$argv[2]??''))throw new DomainException('Provide registered client ID and a unique username.');
  $username=mv_username($argv[3]??'');$password=bin2hex(random_bytes(18));mv_grant($d,(int)$argv[2],$username,$password);
  echo "Viewer granted for the specified client. Share securely with the authorized viewer only.\nUsername: ".$username."\nOne-time display of generated password: ".$password."\nLogin: https://orders.crownstun.com/marketing-client.php\n";exit;
 }
 if($action==='--revoke'){mv_disable($d,mv_username($argv[2]??''));echo "Viewer and existing sessions revoked.\n";exit;}
 throw new DomainException('Use --list, --grant CLIENT_ID USERNAME, or --revoke USERNAME.');
}catch(Throwable $e){fwrite(STDERR,($e instanceof DomainException?$e->getMessage():'Viewer setup failed. Check migration or duplicate username.')."\n");exit(1);}
