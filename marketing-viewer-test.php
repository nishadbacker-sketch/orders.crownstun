<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('MARKETING_TEST_DB')!=='marketing_test')exit(1);
define('CROWN_MARKETING_VIEWER',true);require __DIR__.'/marketing-viewer-core.php';
$d=new PDO('mysql:host=127.0.0.1;port=3306;dbname=marketing_test;charset=utf8mb4','marketing_test','synthetic-ci-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
foreach(explode(';',file_get_contents(__DIR__.'/marketing-viewers.sql')) as $sql)if(trim($sql)!=='')$d->exec($sql);
function verify_viewer(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo 'PASS '.$label."\n";}
$p=bin2hex(random_bytes(18));$id=mv_grant($d,1,'synthetic-viewer',$p);$v=mv_auth($d,'SYNTHETIC-VIEWER',$p);
verify_viewer($v!==null&&(int)$v['id']===$id&&(int)$v['client_id']===1,'hashed credential login and client binding');
verify_viewer($v['password_hash']!==$p&&mv_auth($d,'synthetic-viewer','wrong password')===null,'no plaintext passwords and invalid login rejected');
$r=(int)$d->query("SELECT id FROM marketing_reports WHERE client_id=1 LIMIT 1")->fetchColumn();
verify_viewer($r>0&&mv_report($d,1,$r)!==null&&mv_report($d,2,$r)===null,'report download scoped by client');
verify_viewer(mv_session($d,$id,(int)$v['session_version'])!==null,'valid viewer session');
mv_disable($d,'synthetic-viewer');
verify_viewer(mv_session($d,$id,(int)$v['session_version'])===null&&mv_auth($d,'synthetic-viewer',$p)===null,'revocation terminates existing session and login');
echo "No production client access granted.\n";
