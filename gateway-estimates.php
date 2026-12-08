<?php
declare(strict_types=1);
// Internal reporting convention only; never modifies gateway requests or customer charges.
const CROWN_GATEWAY_FEE_BPS=200;
const CROWN_GATEWAY_GST_BPS=1800;
function crown_gateway_estimate(int $grossPaise):array {
 if($grossPaise<0)throw new InvalidArgumentException('Gross collection must be nonnegative.');
 $fee=(int)round($grossPaise*CROWN_GATEWAY_FEE_BPS/10000);
 $gst=(int)round($fee*CROWN_GATEWAY_GST_BPS/10000);
 return ['fee'=>$fee,'gst'=>$gst,'deduction'=>$fee+$gst,'net'=>$grossPaise-$fee-$gst];
}
