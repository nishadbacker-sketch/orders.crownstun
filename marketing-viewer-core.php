<?php
declare(strict_types=1);
if(!defined('CROWN_MARKETING_VIEWER')){http_response_code(403);exit;}
function mv_username(mixed $v):string{
 if(!is_string($v)||!preg_match('/^[a-z0-9][a-z0-9._-]{2,99}$/D',strtolower(trim($v))))throw new DomainException('Invalid viewer username.');
 return strtolower(trim($v));
}
function mv_grant(PDO $d,int $client,string $username,string $password):int{
 $username=mv_username($username);if(strlen($password)<20||strlen($password)>72)throw new DomainException('Use a strong random password.');
 $hash=password_hash($password,PASSWORD_DEFAULT);
 $d->beginTransaction();
 try{
  $q=$d->prepare('SELECT id FROM marketing_clients WHERE id=? AND archived=0 FOR UPDATE');$q->execute([$client]);if(!$q->fetchColumn())throw new DomainException('Client not found.');
  $q=$d->prepare('INSERT INTO marketing_viewers(client_id,username,password_hash) VALUES(?,?,?)');$q->execute([$client,$username,$hash]);$id=(int)$d->lastInsertId();
  $d->prepare("INSERT INTO marketing_audit(client_id,event_type) VALUES(?,'viewer_granted')")->execute([$client]);$d->commit();return $id;
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
function mv_auth(PDO $d,string $username,string $password):?array{
 try{$username=mv_username($username);}catch(DomainException $e){$username='invalid!';}
 $q=$d->prepare('SELECT v.*,c.name AS client_name FROM marketing_viewers v JOIN marketing_clients c ON c.id=v.client_id WHERE v.username=? AND v.active=1 AND c.archived=0');$q->execute([$username]);$v=$q->fetch();
 // Use a comparable bcrypt check even when the username does not exist.
 $hash=$v['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
 if(strlen($password)>72||!password_verify($password,$hash)||!$v)return null;
 return $v;
}
function mv_session(PDO $d,int $viewer,int $version):?array{
 $q=$d->prepare('SELECT v.id,v.client_id,v.session_version,c.name AS client_name FROM marketing_viewers v JOIN marketing_clients c ON c.id=v.client_id WHERE v.id=? AND v.session_version=? AND v.active=1 AND c.archived=0');$q->execute([$viewer,$version]);return $q->fetch()?:null;
}
function mv_report(PDO $d,int $client,int $report):?array{
 $q=$d->prepare('SELECT id,report_date,pdf,plain_body FROM marketing_reports WHERE id=? AND client_id=?');$q->execute([$report,$client]);return $q->fetch()?:null;
}
function mv_disable(PDO $d,string $username):void{
 $d->beginTransaction();
 try{
  $q=$d->prepare('SELECT id,client_id FROM marketing_viewers WHERE username=? FOR UPDATE');$q->execute([mv_username($username)]);$v=$q->fetch();if(!$v)throw new DomainException('Viewer not found.');
  $d->prepare('UPDATE marketing_viewers SET active=0,session_version=session_version+1 WHERE id=?')->execute([$v['id']]);$d->prepare("INSERT INTO marketing_audit(client_id,event_type) VALUES(?,'viewer_revoked')")->execute([$v['client_id']]);$d->commit();
 }catch(Throwable $e){if($d->inTransaction())$d->rollBack();throw $e;}
}
