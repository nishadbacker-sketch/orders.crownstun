<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function crown_offer_expired(?DateTimeImmutable $now=null):bool{
 $now=$now??new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'));
 return $now>=new DateTimeImmutable('2027-01-01 00:00:00',new DateTimeZone('Asia/Kolkata'));
}
function crown_offer_state(PDO $d):array{
 // Existing public bookings at the approved campaign prices count conservatively.
 // Unpaid reservations remain held until safe gateway cancellation/reconciliation is implemented.
 $q=$d->query("SELECT COUNT(*) held,COALESCE(SUM(CASE WHEN EXISTS(SELECT 1 FROM agency_payu_links l WHERE l.booking_id=b.id AND l.purpose='advance' AND l.mode='live' AND l.state='verified') AND COALESCE((SELECT SUM(p.amount_paise) FROM agency_payments p WHERE p.booking_id=b.id),0)>=b.advance_paise THEN 1 ELSE 0 END),0) confirmed FROM agency_bookings b JOIN agency_public_consents c ON c.booking_id=b.id WHERE (b.service='Basic website package' AND b.total_paise=499900) OR (b.service='Growth website package' AND b.total_paise=999900) OR (b.service='Professional website package' AND b.total_paise=1499900) OR (b.service='Premium website package' AND b.total_paise=1999900)");
 $r=$q->fetch();$held=(int)$r['held'];$confirmed=(int)$r['confirmed'];
 return ['known'=>true,'held'=>$held,'confirmed'=>$confirmed,'remaining'=>max(0,50-$held),'open'=>!crown_offer_expired()&&$held<50];
}
function crown_offer_snapshot():array{
 try{$d=db();if(!$d->query("SELECT campaign_key FROM agency_offer_campaign WHERE campaign_key='year-end-2026'")->fetchColumn())throw new RuntimeException('Campaign migration missing');return crown_offer_state($d);}
 catch(Throwable $e){return ['known'=>false,'held'=>null,'confirmed'=>null,'remaining'=>null,'open'=>false];}
}
function crown_offer_lock(PDO $d):void{
 if(!$d->query("SELECT campaign_key FROM agency_offer_campaign WHERE campaign_key='year-end-2026' FOR UPDATE")->fetchColumn())throw new DomainException('Offer booking temporarily unavailable.');
}
