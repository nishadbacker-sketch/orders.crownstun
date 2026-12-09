<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/bootstrap.php';
$action=$argv[1]??'';
$path=dirname(__DIR__).'/crownstun-cv-config.php';
if($action==='--install'){
 foreach(explode(';',file_get_contents(__DIR__.'/cv-schema.sql')) as $statement){if(trim($statement)!=='')db()->exec($statement);}
 $q=db()->query("SHOW COLUMNS FROM cv_orders LIKE 'last_checked_at'");if(!$q->fetch())db()->exec('ALTER TABLE cv_orders ADD last_checked_at DATETIME NULL');
 if(!is_file($path)){$template="<?php\nreturn [\n 'accounts_enabled'=>false,\n 'ai_enabled'=>false,\n 'api_key'=>'',\n 'model'=>'gpt-4.1-mini',\n 'ai_provider'=>'gemini',\n 'gemini_api_key'=>'',\n 'sales_enabled'=>false,\n 'auto_verify'=>false,\n 'receipt_mail_enabled'=>false,\n 'pdf_import_enabled'=>false,\n 'pdf_sandbox_command'=>'',\n];\n";$old=umask(0077);try{$f=fopen($path,'x');if(!$f)throw new RuntimeException('Cannot create private configuration');fwrite($f,$template);fclose($f);}finally{umask($old);}}
 echo "CV Mate tables installed. Existing private configuration was preserved. No services activated by installer.\n";
}elseif($action==='--check'){
 $ok=true;foreach(['cv_accounts','cv_orders','cv_profiles','cv_email_auth','cv_receipt_mail'] as $table){try{db()->query('SELECT 1 FROM '.$table.' LIMIT 1');echo $table.": OK\n";}catch(Throwable $e){echo $table.": missing/unavailable\n";$ok=false;}}
 try{$c=is_file($path)?require $path:[];echo "Private configuration: ".(is_array($c)&&is_file($path)?'present':'missing')."\n";foreach(['accounts_enabled','ai_enabled','sales_enabled','auto_verify','receipt_mail_enabled','pdf_import_enabled'] as $k)echo $k.': '.(($c[$k]??false)===true?'ON':'OFF')."\n";echo "AI provider: Gemini (operator-generated guides)\n";echo "Gemini key: ".(($c['ai_provider']??'')==='gemini'&&strlen((string)($c['gemini_api_key']??''))>=20?'configured (not tested)':'missing')."\n";}catch(Throwable $e){echo "Private configuration invalid\n";$ok=false;}
 echo "PHP cURL: ".(function_exists('curl_init')?'available':'missing')."\n";exit($ok?0:1);
}else{echo "Usage: php cv-install.php --install | --check\n";exit(1);}
