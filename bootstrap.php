<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
function config(): array {
 static $c;
 if ($c !== null) return $c;
 $private = dirname(__DIR__).'/crownstun-orders-config.php';
 $path = is_file($private) ? $private : __DIR__.'/config.php';
 if (!is_file($path)) throw new RuntimeException('Not configured');
 $value = require $path;
 if (!is_array($value)) throw new RuntimeException('Invalid configuration');
 return $c = $value;
}
function start_session(): void {
 if(session_status()===PHP_SESSION_ACTIVE) return;
 ini_set('session.use_strict_mode','1');
 session_name('CROWNSTUN_WEBSITE_ORDER');
 session_set_cookie_params(['lifetime'=>0,'path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
 session_start();
}
function csrf(): string {return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));}
function verify_csrf(string $token): bool {return hash_equals(csrf(),$token);}
function db(): PDO {static $pdo; if($pdo) return $pdo; $c=config(); if(!$c['db_name'] || !$c['db_user'] || !$c['db_password'] || strlen($c['rate_secret'])<32) throw new RuntimeException('Not configured'); return $pdo=new PDO('mysql:host='.$c['db_host'].';dbname='.$c['db_name'].';charset=utf8mb4',$c['db_user'],$c['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
function h($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function rate(string $action,int $limit): bool {
 $key=hash_hmac('sha256',$action.'|'.($_SERVER['REMOTE_ADDR']??'unknown').'|'.gmdate('Y-m-d-H'),config()['rate_secret']);
 $d=db(); $d->prepare('INSERT INTO request_limits (rate_key,hits,created_at) VALUES (?,1,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE hits=hits+1')->execute([$key]);
 $q=$d->prepare('SELECT hits FROM request_limits WHERE rate_key=?');$q->execute([$key]);
 return (int)$q->fetchColumn()<=$limit;
}
