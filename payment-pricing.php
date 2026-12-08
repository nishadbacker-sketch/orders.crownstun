<?php
declare(strict_types=1);
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
// All prices are server-owned integers in paise. Never use a browser-supplied amount as a price.
const CROWN_FUSION_WORKSHOP_UNIT_PAISE=100000;
const CROWN_FUSION_WORKSHOP_TEST_PAISE=1000;
function crown_price_total(int $unitPaise,int $quantity=1):int{
 if($unitPaise<=0||$unitPaise>9999999900||$quantity<1||$quantity>100000||$unitPaise>intdiv(9999999900,$quantity))throw new DomainException('Invalid payment price or quantity.');
 return $unitPaise*$quantity;
}
function crown_price_half_advance(int $totalPaise):int{
 if($totalPaise<=0||$totalPaise>9999999900||$totalPaise%100!==0)throw new DomainException('Invalid package price.');
 return intdiv(intdiv($totalPaise,100)+1,2)*100;
}
function crown_price_due(int $totalPaise,int $advancePaise,int $paidPaise,string $purpose):int{
 if($totalPaise<=0||$advancePaise<0||$advancePaise>$totalPaise||$paidPaise<0||$paidPaise>$totalPaise||!in_array($purpose,['advance','balance','full'],true))throw new DomainException('Invalid agreed payment amounts.');
 return max(0,($purpose==='advance'?$advancePaise:$totalPaise)-$paidPaise);
}
function crown_payu_fixed_fields(int $amountPaise):array{
 if($amountPaise<=0||$amountPaise>9999999900||$amountPaise%100!==0)throw new DomainException('Invalid whole-INR checkout amount.');
 return ['subAmount'=>intdiv($amountPaise,100),'currency'=>'INR','tax'=>0,'shippingCharge'=>0,'discount'=>0,'adjustment'=>0,'maxPaymentsAllowed'=>1,'isAmountFilledByCustomer'=>false,'isPartialPaymentAllowed'=>false];
}
