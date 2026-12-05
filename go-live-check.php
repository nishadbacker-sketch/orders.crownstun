<?php
// Read-only production preflight. CLI only; never prints credentials, customer records or tokens.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require __DIR__.'/payu-auth.php';
require __DIR__.'/mail-auth.php';
require __DIR__.'/agency-documents.php';
require_once __DIR__.'/offer-campaign.php';
require_once __DIR__.'/public-booking.php';
$failed=0;
function check(string $label,callable $fn):void{
 global $failed;
 try{$ok=$fn()===true;}catch(Throwable $e){$ok=false;}
 echo ($ok?'PASS':'CHECK').' | '.$label.PHP_EOL;
 if(!$ok)$failed++;
}
check('PHP 8.1+ and required extensions',fn()=>PHP_VERSION_ID>=80100&&extension_loaded('pdo_mysql')&&extension_loaded('mbstring')&&extension_loaded('curl')&&extension_loaded('openssl'));
check('Private database configuration outside public_html',fn()=>is_readable(dirname(__DIR__).'/crownstun-orders-config.php'));
foreach(['website_orders','request_limits','agency_customers','agency_bookings','agency_payments','agency_payu_links','agency_payu_poll','agency_mail_outbox','agency_public_consents','agency_project_expenses'] as $table){
 check('Database table '.$table,fn()=>db()->query('SELECT 1 FROM '.$table.' LIMIT 0')!==false);
}
check('Shared campaign capacity readable',fn()=>crown_offer_snapshot()['known']===true);
check('PayU private configuration',fn()=>is_array(crown_payu_config()));
check('Zoho private configuration',fn()=>is_array(crown_mail_config()));
check('PDF receipt and quotation generation with synthetic data only',function(){
 $sample=['reference'=>'TEST-NOT-A-BOOKING','receipt'=>'TEST-NOT-A-RECEIPT','name'=>'Test Customer','business'=>'Test Business','service'=>'Basic website package','total_paise'=>499900,'advance_paise'=>250000,'paid'=>250000,'amount_paise'=>250000,'method'=>'TEST ONLY','payment_ref'=>'TEST ONLY','paid_on'=>'2026-12-05','created_at'=>'2026-12-05'];
 foreach(['receipt','quotation'] as $type){if(!str_starts_with(crown_document_pdf($sample,$type),'%PDF-'))return false;}
 return true;
});
if(in_array('--connections',$argv,true)){
 check('PayU OAuth permissions (no payment or link creation)',function(){return is_array(crown_payu_token(crown_payu_config()));});
 check('Zoho SMTP authentication (no email sent)',function(){crown_smtp_authenticate(crown_mail_config(),false);return true;});
}else echo "SKIP | External authentication checks; rerun with --connections to check OAuth and SMTP.\n";
check('PayU live environment',fn()=>crown_payu_config()['mode']==='live');
foreach(['enabled','public_booking','auto_verify','terms_approved'] as $flag)check('PayU flag '.$flag,fn()=>(crown_payu_config()[$flag]??false)===true);
check('Current terms version',fn()=>(crown_payu_config()['terms_version']??'')==='2026-12-05-v2');
check('Automatic email enabled',fn()=>(crown_mail_config()['enabled']??false)===true);
check('Public checkout locally enabled',fn()=>agency_public_enabled()&&crown_offer_snapshot()['known']&&crown_offer_snapshot()['open']);
echo "CHECK | Confirm worker schedules, delivery inbox, approved charges/refund terms and end-to-end test payments separately.\n";
echo $failed." local checks require attention. No payments, messages, bookings or configuration changes made.\n";
exit($failed?1:0);
