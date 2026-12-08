<?php
declare(strict_types=1);
// CLI-only read-only Search Console diagnostics. Never outputs tokens or keys.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('CROWN_SEO_ADMIN',true);
require __DIR__.'/marketing-seo-core.php';
try {
 echo "Authentication method: ".cseo_oauth_mode()."\n";
 if(is_file(CSEO_OAUTH_CLIENT)){
  cseo_oauth_client();echo "OAuth client configuration: valid\n";
  if(!is_file(CSEO_OAUTH_TOKEN)){echo "Offline token: not authorised. Complete the Google consent flow in the browser.\n";exit(2);}
 }
 if(($argv[1]??null)==='--check-config'){echo "Credential configuration check complete (no secrets displayed).\n";exit;}
 $token=cseo_token();
 echo "Google OAuth authentication: successful\n";
 $sites=cseo_sites($token);
 if(!$sites){echo "Google authentication succeeded, but no approved Search Console properties were returned.\n";exit(2);}
 echo "Direct Google API: connected\n";
 foreach($sites as $site=>$permission)echo $site." | ".$permission."\n";
 if(isset($argv[1])){
  $site=$argv[1];
  if(!isset($sites[$site]))throw new DomainException('Property not authorised. Use an exact property identifier from the list.');
  $days=isset($argv[2])?(int)$argv[2]:28;
  $host=$argv[3]??'';
  if($host!==''&&!in_array($host,cseo_hosts($site),true))throw new DomainException('Invalid division filter.');
  $report=cseo_report($token,$site,$host,$days);
  echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)."\n";
 }
}catch(DomainException $e){fwrite(STDERR,"Connection check: ".$e->getMessage()."\n");exit(1);}
catch(Throwable $e){fwrite(STDERR,"Connection check failed; inspect server configuration.\n");exit(1);}
