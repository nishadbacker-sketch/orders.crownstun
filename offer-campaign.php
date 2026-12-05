<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
// Shared campaign, using existing booking/receipt records. No new table required.
function crown_offer_active():bool{return true;}
function crown_offer_expired(?DateTimeImmutable $now=null):bool{
 $now=$now??new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'));
 return $now>=new DateTimeImmutable('2027-01-01 00:00:00',new DateTimeZone('Asia/Kolkata'));
}
function crown_offer_state(PDO $d):array{
 $testFilter="";try{$d->query("SELECT booking_id FROM agency_test_bookings LIMIT 0");$testFilter=" AND NOT EXISTS (SELECT 1 FROM agency_test_bookings t WHERE t.booking_id=b.id)";}catch(PDOException $e){if($e->getCode()!=="42S02")throw $e;}
 $q=$d->query("SELECT COUNT(*) held,COALESCE(SUM(CASE WHEN a.paid>=b.advance_paise AND b.advance_paise>0 THEN 1 ELSE 0 END),0) confirmed FROM agency_bookings b LEFT JOIN agency_public_consents c ON c.booking_id=b.id LEFT JOIN (SELECT booking_id,SUM(amount_paise) paid FROM agency_payments GROUP BY booking_id) a ON a.booking_id=b.id WHERE ((b.service='Basic website package' AND b.total_paise=499900) OR (b.service='Growth website package' AND b.total_paise=999900) OR (b.service='Professional website package' AND b.total_paise=1499900) OR (b.service='Premium website package' AND b.total_paise=1999900)) AND (c.booking_id IS NOT NULL OR (a.paid>=b.advance_paise AND b.advance_paise>0))".$testFilter);
 $r=$q->fetch();$held=(int)$r['held'];$confirmed=(int)$r['confirmed'];
 return ['known'=>true,'held'=>$held,'confirmed'=>$confirmed,'remaining'=>max(0,50-$held),'open'=>crown_offer_active()&&!crown_offer_expired()&&$held<50];
}
function crown_offer_snapshot():array{
 try{return crown_offer_state(db());}
 catch(Throwable $e){return ['known'=>false,'held'=>null,'confirmed'=>null,'remaining'=>null,'open'=>crown_offer_active()&&!crown_offer_expired()];}
}
function crown_offer_lock(PDO $d):void{
 if((int)$d->query("SELECT GET_LOCK('crownstun_year_end_2026',5)")->fetchColumn()!==1)throw new DomainException('Booking temporarily busy. Please try again.');
}
function crown_offer_unlock(PDO $d):void{
 $d->query("SELECT RELEASE_LOCK('crownstun_year_end_2026')");
}
