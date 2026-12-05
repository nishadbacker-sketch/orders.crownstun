<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';define('CROWNSTUN_ADMIN_CONTROLLER',true);
require __DIR__.'/mail-auth.php';require __DIR__.'/payu-auth.php';require __DIR__.'/payu-links.php';require __DIR__.'/agency-documents.php';require __DIR__.'/agency-mail.php';
try{crown_outbox_run();}catch(Throwable $e){fwrite(STDERR,"Email worker unavailable. Review configuration.\n");exit(1);}
