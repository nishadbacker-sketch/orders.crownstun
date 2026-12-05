<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
// Owner-managed campaign: change true to false and deploy when the offer ends.
// Track the first 50 confirmed MSME bookings across all packages manually.
// No database migration, countdown or automatic slot enforcement is required.
function crown_offer_active():bool{return true;}
function crown_offer_snapshot():array{return ['open'=>crown_offer_active()];}
