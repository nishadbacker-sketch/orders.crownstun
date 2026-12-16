<?php
// Pure unit checks: no database connection, credentials, emails or payment requests.
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require dirname(__DIR__).'/agency-actions.php';
require dirname(__DIR__).'/payu-links.php';
require dirname(__DIR__).'/package-catalog.php';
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
foreach(crown_packages() as $key=>$plan){$sel=crown_package_selection(['package'=>$key,'product_count'=>$plan['limit']]);check($sel['price']===$plan['price'],'Catalog price');check(crown_package_advance($plan['price'])*100===agency_half_advance($plan['price']*100),'Package advance consistency');check(!$sel['custom'],'Base package eligible');$bad=false;try{crown_package_selection(['package'=>$key,'product_count'=>$plan['limit']+1]);}catch(DomainException $e){$bad=true;}check($bad,'Product limit enforced');}
check(crown_package_selection(['package'=>'basic','product_count'=>0,'video'=>true])['custom'],'Media requires quote');
check(crown_package_selection(['package'=>'growth','storage_mb'=>'250'])['custom'],'Storage requires quote');
check(crown_package_by_price(19999)['limit']===50,'Premium mapping');
echo "Pure payment and package checks passed.\n";

if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/finance-values.php';
require dirname(__DIR__).'/finance-ledger.php';
[$items,$value,$off]=book_items([
    ['name'=>'Service','value'=>'750','off'=>'562.50'],
    ['name'=>'Setup','value'=>'600','off'=>'600'],
    ['name'=>'','value'=>'','off'=>'']
]);
check(count($items)===2 && $items[1][3]===0 && $value-$off===18750,'Paise and free items');
foreach([['name'=>'A','value'=>'1','off'=>'2'],['name'=>'','value'=>'1'],['name'=>'B','value'=>'-2']] as $bad){
    try{book_items([$bad]);throw new RuntimeException('Invalid line accepted');}catch(DomainException $e){}
}
$row=['net_paise'=>18750,'paid'=>0,'overdue'=>0,'due'=>'2026-12-16'];
check(book_status($row,'2026-12-16')==='Unpaid','Due today');
$row['paid']=1;
check(book_status($row,'2026-12-16')==='Part paid','Part payment');
check(book_status($row,'2026-12-17')==='Overdue','Past due');
$row['paid']=18750;
check(book_status($row,'2026-12-17')==='Paid','Paid overrides overdue');
echo "Ledger checks passed.\n";
