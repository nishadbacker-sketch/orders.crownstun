<?php
declare(strict_types=1);
/** Central transactional notification rule catalogue. No credentials or network calls. */
/** Dedicated sender designation only; gateway must be separately authenticated. */
function cw_notification_sender():array{
 return ['number'=>'971586960088','display'=>'+971 58 696 0088','support'=>'+91 90720 75455','gateway_connected'=>false,'automatic_delivery'=>false];
}
function cw_notification_catalog():array{
 return [
 'website'=>['Website & CRM','/admin.php#orders',[
 ['enquiry','Website enquiry received','New enquiry saved','New enquiry','We received your website enquiry {reference}. Our team will review your requirements.','source'],
 ['quotation','Quotation ready','Quotation approved and issued','Approved quotation','Your quotation {reference} is ready. Please review it through your secure customer channel.','source'],
 ['booking','Project booking confirmed','Commercial booking confirmed','Confirmed booking','Your project booking {reference} has been confirmed. Our team will contact you about the next steps.','source'],
 ['advance','Advance payment requested','Approved advance request issued','Active payment request','An advance payment is requested for booking {reference}. Please use the verified payment channel provided by Crownstun.','source'],
 ['payment','Payment receipt','Payment independently verified','Verified receipt','Payment for booking {reference} has been recorded. Please access your receipt through the secure customer channel.','source'],
 ['requirements','Client information required','Approved project requirements request','Outstanding requirements','We need additional information to proceed with project {reference}. Please contact our team.','source'],
 ['milestone','Project progress update','Approved milestone status changes','Approved milestone','There is an update on your project {reference}. Please contact your project coordinator for details.','source'],
 ['balance','Outstanding balance reminder','Verified outstanding balance and approved reminder date','Reconciled balance','A balance remains on booking {reference}. Please review the statement with our team.','source'],
 ['delivery','Website delivery','Delivery explicitly approved','Approved delivery','Your website project {reference} is ready for handover. Our team will provide secure access details separately.','source'],
 ['support','Service request update','Support case status approved','Support record','There is an update on service request {reference}. Please contact our support team.','gap']]],
 'training'=>['Training & Events','/fusion-fresh-microgreens/admin.php?tab=overview',[
 ['registration','Booking received','Registration saved, pending payment','Booking record; not proof of payment','We received your workshop booking {reference}. Your seat is confirmed only after payment verification.','source'],
 ['receipt','Payment receipt','Verified commercial payment','Verified payment and receipt reference','Payment for workshop booking {reference} has been verified. Your receipt reference is recorded in the booking system.','manual'],
 ['seat','Seat confirmation','Verified commercial seat allocation','Verified seat inventory','Your workshop booking {reference} is confirmed. Please check your allocated seat details with Crownstun.','manual'],
 ['reminder24','24-hour event reminder','24 hours before approved start','Confirmed booking; approved event schedule','Your workshop booking {reference} is confirmed. The event starts tomorrow. Please check the latest venue and time details.','manual'],
 ['reminderday','Event-day reminder','Approved event-day reminder time','Confirmed booking; approved event schedule','Your workshop for booking {reference} is today. Please check your confirmed event schedule.','manual'],
 ['change','Event change or cancellation','Approved schedule change or cancellation','Approved change; affected participants','There is an important update to workshop booking {reference}. Please contact our team for the revised arrangements.','gap'],
 ['attendance','Attendance confirmation','Attendee check-in verified','Checked-in participant','Attendance for workshop booking {reference} has been recorded.','source'],
 ['feedback','Thank you & feedback','After event completion and attendance verification','Attendance and approved feedback request','Thank you for participating in workshop {reference}. We welcome your feedback.','source'],
 ['certificate','Participation certificate','Certificate issued and approved','Approved certificate register and secure access','Your participation certificate for workshop {reference} is ready. Please use the secure certificate access provided by Crownstun.','gap']]],
 'marketing'=>['Digital Marketing','/marketing-suite.php',[
 ['onboard','Client onboarding','Client agreement and onboarding approved','Approved client contact and agreement','Your marketing service request {reference} is ready for onboarding.','source'],
 ['creative','Creative approval requested','Creative ready for review','Approved review request','A creative item for project {reference} is ready for your review.','source'],
 ['campaign','Campaign status update','Approved campaign milestone','Verified campaign state','There is a campaign update for project {reference}. Please review it with our team.','source'],
 ['budget','Budget or recharge reminder','Approved funding request','Verified funding requirement','A funding update for marketing project {reference} requires your review.','source'],
 ['report','Performance report ready','Report approved for client delivery','Approved client report','Your marketing report {reference} is ready. Please access it through the secure client channel.','source'],
 ['invoice','Marketing billing reminder','Approved invoice and verified due date','Verified billing record','A billing update for service {reference} is available. Please review it with our accounts team.','source'],
 ['renew','Service renewal reminder','Approved contract renewal date','Verified service renewal date','Your marketing service {reference} is approaching its renewal date. Please contact our team.','gap']]],
 'renewals'=>['Domains, hosting & maintenance','/admin.php#renewals',[
 ['domain','Domain renewal reminder','60, 30, 15 and 7 days before expiry; overdue review','Verified expiry and domain owner/contact mapping','Domain renewal {reference} requires attention. Please confirm the renewal arrangements with Crownstun.','source'],
 ['hosting','Hosting renewal reminder','Verified contract renewal date','Verified hosting contract and contact mapping','Hosting renewal {reference} requires attention. Please contact our team.','gap'],
 ['maintenance','Maintenance reminder','Approved maintenance window','Approved service and affected customers','Maintenance is planned for service {reference}. Please contact our team for the approved schedule.','gap'],
 ['incident','Service interruption or restoration','Incident verified and communication approved','Verified incident and affected customers','There is a service update for {reference}. Please contact our team for details.','gap']]],
 'cv'=>['CV Mate','/cv-admin.php',[
 ['order','CV order received','Order saved','Verified order/contact mapping','Your CV Mate order {reference} has been received.','source'],
 ['receipt','CV payment receipt','Verified commercial payment','Verified receipt and customer contact mapping','Payment for CV Mate order {reference} has been verified.','source'],
 ['credits','Credits purchased','Verified credit balance transaction','Verified credit ledger and customer contact','Your CV Mate credit purchase {reference} has been processed.','gap'],
 ['ready','CV document ready','Document generation completed and approved','Secure document access','Your CV Mate document for {reference} is ready. Please sign in to access it.','gap']]],
 'roselle'=>['Roselle Candle Atelier','https://candle.crownstun.com/',[
 ['enquiry','Workshop enquiry','Enquiry received and contact verified','Enquiry register and consent','We received your Roselle workshop enquiry {reference}. Our team will share the confirmed details.','gap'],
 ['registration','Workshop registration and payment','Separate booking and verified payment','Separate course registration, pricing and checkout','Your Roselle booking {reference} is confirmed. Please check the approved workshop details.','gap'],
 ['reminder','Workshop reminder','Approved session schedule','Separate confirmed booking and schedule','Your Roselle workshop {reference} is approaching. Please check the confirmed schedule.','gap'],
 ['completion','Feedback or certificate','Verified attendance and approval','Attendance and certificate source','Thank you for participating in Roselle workshop {reference}.','gap']]],
 'skills'=>['Skills Incubator','https://skillsincubator.crownstun.com/',[
 ['enquiry','Programme enquiry','Enquiry and contact verified','Programme enquiry register','We received your Skills Incubator enquiry {reference}.','gap'],
 ['enrolment','Programme enrolment','Confirmed enrolment','Learner register and consent','Your programme enrolment {reference} is confirmed.','gap'],
 ['session','Session reminder','Approved schedule','Learner register and session timetable','Your programme session {reference} is approaching. Please check the approved timetable.','gap'],
 ['completion','Programme completion','Verified completion and approval','Learner progress and certificate register','Your programme completion update for {reference} is available.','gap']]],
 'finance'=>['Finance & internal operations','/finance.php',[
 ['receipt','Receipt reconciliation alert','Recorded transaction requires reconciliation','Verified finance record and authorized staff contact','Finance record {reference} requires review. Please sign in to the management workspace.','source'],
 ['settlement','Settlement review','Manual settlement reconciliation required','Recorded settlement and authorized staff contact','Settlement record {reference} requires review.','source'],
 ['expense','Expense approval reminder','Expense record requires approval','Approved expense workflow and authorized staff contact','Expense record {reference} requires review.','source'],
 ['failure','Notification failure alert','Gateway reports failure or ambiguous outcome','Authenticated gateway result and authorized staff contact','Notification {reference} requires review. Do not resend until the previous outcome is confirmed.','gap']]]
 ];
}
function cw_notification_preview(array $rule,string $reference='DEMO-0001'):string{
 return "Hello,\n\n".str_replace('{reference}',$reference,$rule[4])."\n\nCrownstun Strategy Group\nWhatsApp support: +91 90720 75455\nReply STOP to opt out of WhatsApp updates.";
}
