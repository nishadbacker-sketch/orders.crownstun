<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/bootstrap.php';
if(($argv[1]??'')!=='--install'){echo "Usage: php cv-install.php --install\n";exit(1);}
foreach(explode(';',file_get_contents(__DIR__.'/cv-schema.sql')) as $statement){if(trim($statement)!=='')db()->exec($statement);}
echo "CV Mate tables installed. No payments or AI activated.\n";
