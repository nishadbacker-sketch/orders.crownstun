<?php
// Pure unit checks: no database connection, credentials, emails or payment requests.
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require dirname(__DIR__).'/agency-actions.php';
require dirname(__DIR__).'/payu-links.php';
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
check(agency_half_advance(499900)===250000,'Whole-INR standard advance');
check(agency_half_advance(500000)===250000,'Even rupee advance');
check(agency_half_advance(999900)===500000,'Odd rupee advance');
check(agency_half_advance(499950)===249975,'Fractional manual amount');
check(agency_payu_paise('2499.00')===249900,'Exact paise conversion');
check(agency_payu_paise('0.001')===null,'Reject fraction of paise');
check(agency_payu_paise('NaN')===null,'Reject invalid amount');
check(agency_payu_url('https://pp72.pmny.in/test'),'Valid hosted payment link');
check(!agency_payu_url('https://pmny.in.evil.example/test'),'Reject lookalike domain');
check(!agency_payu_url('http://pmny.in/test'),'Reject plaintext link');
check(!agency_payu_url('https://evil.example@pmny.in/test'),'Reject URL credentials');
agency_payu_match(['invoiceNumber'=>'CS123','totalAmount'=>2500,'isPartialPaymentAllowed'=>false],['invoice_no'=>'CS123','amount_paise'=>250000]);
$rejected=false;try{agency_payu_match(['invoiceNumber'=>'CS123','totalAmount'=>2499,'isPartialPaymentAllowed'=>false],['invoice_no'=>'CS123','amount_paise'=>250000]);}catch(DomainException $e){$rejected=true;}check($rejected,'Reject mismatched amount');
echo "Pure payment checks passed.\n";
