<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function crown_packages():array{
 return [
  'basic'=>['name'=>'Basic website package','label'=>'Basic','price'=>4999,'limit'=>10,'scope'=>'Single-page website','description'=>'For organisations, professionals and small MSME catalogues.'],
  'growth'=>['name'=>'Growth website package','label'=>'Growth','price'=>9999,'limit'=>20,'scope'=>'Expanded product catalogue','description'=>'For growing MSMEs with a wider range of products.'],
  'premium'=>['name'=>'Premium website package','label'=>'Premium','price'=>19999,'limit'=>50,'scope'=>'Larger product catalogue','description'=>'For MSMEs with extensive product ranges.']
 ];
}
function crown_package_by_price(int $price):?array{
 foreach(crown_packages() as $key=>$p)if($p['price']===$price)return ['key'=>$key]+$p;
 return null;
}
function crown_package_advance(int $price):int{return intdiv($price+1,2);}
function crown_package_selection(array $x):array{
 $key=$x['package']??'basic';$all=crown_packages();
 if(!is_string($key)||!isset($all[$key]))throw new DomainException('Choose a valid website package.');
 $p=$all[$key];$count=$x['product_count']??0;
 if(!is_int($count)&&!(is_string($count)&&preg_match('/^\d{1,3}$/D',$count)))throw new DomainException('Enter a whole number of products.');
 $count=(int)$count;if($count<0||$count>$p['limit'])throw new DomainException('Product count exceeds the selected package limit. Choose a larger package or contact support for a custom quotation.');
 $video=$x['video']??false;$animation=$x['animation']??false;$custom=$x['custom_quote']??false;
 foreach([$video,$animation,$custom] as $flag)if(!is_bool($flag))throw new DomainException('Invalid customisation selection.');
 $storage=$x['storage_mb']??'';if(!is_string($storage)||($storage!==''&&!preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D',$storage)))throw new DomainException('Enter estimated storage in MB or leave it blank.');
 if($storage!==''&&(float)$storage<=0)throw new DomainException('Estimated storage must be positive.');
 $custom=$custom||$video||$animation||$storage!=='';
 return ['key'=>$key,'name'=>$p['name'],'price'=>$p['price'],'count'=>$count,'limit'=>$p['limit'],'video'=>$video,'animation'=>$animation,'custom'=>$custom,'storage_mb'=>$storage];
}
function crown_package_notes(array $p,string $notes):string{
 return 'Package: '.$p['name']."\nProducts: ".$p['count'].' / '.$p['limit']."\nVideo: ".($p['video']?'Requested (custom quote)':'Not requested')."\nAnimation: ".($p['animation']?'Requested (custom quote)':'Not requested')."\nEstimated additional media storage (MB): ".($p['storage_mb']!==''?$p['storage_mb']:'Not yet measured')."\nCustom quotation required: ".($p['custom']?'Yes':'No').($notes!==''?"\n\nCustomer notes:\n".$notes:'');
}
