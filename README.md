# Crownstun Orders

PHP 8.1+ (PDO MySQL, mbstring), existing MySQL order database, HTTPS.

Before first Git deployment: make a private backup of the current site and MySQL database. Copy the working Hostinger public_html/config.php to the parent directory of public_html, naming it crownstun-orders-config.php. That file must be outside the website document root and readable only by the hosting account/PHP process. The application checks that private file first and falls back to the existing public_html/config.php if needed. Never commit the live configuration, customer exports or database backups. The public fallback is protected by .htaccess but should be removed after testing the private configuration. No database schema changes are required for existing installations.

Deploy the main branch through the PHP/HTML website's Advanced > Git menu, root public_html. Do not deploy over the trading website. Verify admin login and save a test order before accepting real customer requests. Rotate any exposed credentials, delete diagnostic files, and ensure sensitive configuration URLs are blocked.

## Live domain availability

Uses the free DigMyName public HTTPS API. PHP cURL and outbound HTTPS are needed for optional lookups. Results and price estimates are provisional. Customers can submit any syntactically valid supported preferred domain (.com, .in or .org) without an availability or price check, or leave it blank. Submission does not reserve, purchase or confirm eligibility for a domain. After successful database storage, the application shows the domain availability and premium charge notice. Crownstun confirms availability, standard-domain budget eligibility and any premium charges before registration. No automated purchases. Free service rate limits apply. Attribution is in the footer.

## Renewal register
Back up the existing database, then import domain-renewals.sql once using phpMyAdmin. No existing tables are modified. The renewal register shows an unavailable storage message until migration is applied. Record confirmed registrar expiry dates. Reminders display on dashboard access only.

## Hosting and storage
The supplied hosting invoice is recorded as a single reference subscription. Back up the existing database and import hosting-storage.sql once to enable manual resource snapshots. No live Hostinger API access has been configured. Do not store account credentials or subscription identifiers in source code. Actual resource quotas and website-to-plan assignment must be confirmed from hPanel.

## Internal agency bookings
Back up MySQL and apply agency-orders.sql once. Existing public enquiries remain unchanged; administrator may explicitly convert an enquiry or create a manual booking. ₹2,000 advance is credited against agreed total. Verify receipts manually; no payment gateway, refunds, customer portal or automatic purchases. Test duplicate receipt reference, payment caps, advance and launch gates before use. Service master is editable reference pricing; agreed totals are entered manually. Receipt IDs are stored, printable PDFs pending.

## PayU authentication test
Keep crownstun-payu-config.php one directory above public_html with rotated credentials, mode live or test, merchant_id as a string, and enabled false. Do not commit secrets. After deploying, sign in to admin.php#payu and use Test PayU Connection. Requires PHP cURL and outbound HTTPS. This obtains a short-lived OAuth token only and discards it; no payment links, charges, webhook processing or automatic token caching are enabled. No database migration is required for this authentication test.

## Zoho SMTP authentication test
Store crownstun-mail-config.php above public_html. Use smtp.zoho.in or smtppro.zoho.in according to the actual Zoho plan, SSL port 465, support@crownstun.com, app password and enabled false. After deployment, use admin.php#mail. Requires PHP OpenSSL, outbound TCP 465 and SMTP permission on the Zoho plan. Test authenticates using certificate-verified TLS but does not send email. No database migration needed. Automated mail, PDF receipts, retry queue and delivery verification remain pending.

The email connection page also offers an explicit self-addressed delivery test, restricted to support@crownstun.com. SMTP acceptance must be confirmed in the mailbox. Automatic customer email remains disabled.

## PayU booking payment links (staged)
Apply agency-orders.sql then agency-payu.sql after backup. Keep enabled=false until tested with separate PayU test credentials and merchant ID. Admin creates advance and approved balance links. One invoice per booking/purpose, reserved before API call; uncertain creation is recovered via lookup only. Verification checks exact link amount, collected gross amount and unique successful transaction. Test payments never credit real balances. Pending links block manual payments/order changes. No automated link replacement, cancellation, refund, webhook, public checkout, or receipt email yet; use PayU dashboard for exceptions and keep collection disabled until these controls are tested. Do not switch modes for existing links. See official PayU Create a Payment Link, Get Single Payment Link, Get Transaction Details API.

### Scheduled PayU verification
Reimport agency-payu.sql (CREATE TABLE IF NOT EXISTS only) to add the poll record table. Schedule PHP CLI to run the full path to public_html/payu-reconcile.php every five minutes in Hostinger. No web-accessible cron endpoint. Keep both enabled and auto_verify false until gateway testing. After activation, the worker processes up to five pending links per run, reuses OAuth within the process, checks each link against PayU, records only live verified payments, and logs review status without secrets. Review unresolved links manually; a worker is not a webhook. Cron installation and runtime testing are required.

### Advance policy update
New bookings explicitly store 50% of the agreed total in integer paise (rounding half a paise up); ₹4,999 splits into ₹2,499.50 and ₹2,499.50. Existing records and links are not migrated or repriced. An unpaid new-policy booking edited before any unresolved link retains the 50% calculation; after payment the agreed advance stays fixed and the balance follows the revised agreed total. The historical fixed ₹2,000 policy above is superseded for new bookings. Public form remains enquiry-only; automatic checkout, receipt delivery, cron activation and tests remain outstanding.

## Public booking staged
The public option appears only when enabled=true, public_booking=true, terms_approved=true, mode=live and booking/link tables exist. Do not set these flags until testing and approval of booking-terms.php (remove draft wording after approval). No separate Google Pay integration. PayU's create API documents whole INR; new whole-INR orders round 50% up to the next rupee (standard INR 2500 + 2499); existing agreements are preserved. Fractional-rupee links are blocked pending provider confirmation. Existing enquiry remains available. Same-browser status page reads verified database receipts, never trusts a redirect. No customer login. Public booking uses submitted data and invoice idempotency. Live end-to-end test, cron setup and approved refund terms required.

## Documents and email outbox
Reimport agency-payu.sql before enabling payments. It creates agency_mail_outbox. Keep the exact approved Crownstun_Strategy_Group_Letterhead_Final_A4.pdf in the private parent of public_html. Create private crownstun-pdf directory, copy composer-pdf.json there as composer.json, install with Composer, and inspect a generated quotation for alignment before activation. FPDI overlays original PDF (no logo recreation). Receipts are snapshotted atomically with verified PayU payments, never generated from changed historical totals. Final statement is not a GST tax invoice; tax registration and approved invoice numbering required before tax invoices. Schedule PHP CLI mail-outbox.php every five minutes, only after verifying template and enabling mail. Outbox records SMTP acceptance, not customer delivery; sending/review rows require human review (no automatic resend after ambiguous SMTP acceptance). Links are emailed once, receipts only after verification. Manual historical receipts without immutable snapshot are not generated. No new customer emails until mail enabled. Refunds/cancellation and expired-link replacement need separate review.

### Expenses and automated balance requests
Reimport agency-payu.sql to add agency_project_expenses. Record actual domain, hosting allocation, gateway and development costs on each booking; contribution is not net profit. For automatic balance requests, add auto_balance=false to private PayU configuration until approved for activation. The reconciliation CLI creates balance links only after Ready for launch (customer approval), verified advance, outstanding whole-INR amount and no unresolved or previous balance link. Manual verified payments now snapshot receipts when the outbox migration exists. Public checkout is still gated and refunds are handled manually.

## Consolidated go-live setup
After backing up the existing database, import agency-setup.sql once (includes domain, hosting, booking, PayU, mail outbox, expenses and public consent tables; no DROP/ALTER). Use admin.php#readiness to check prerequisites. New online bookings record terms version and time. Public checkout requires mail enabled, original letterhead and PDF dependencies present, live PayU enabled, public_booking, auto_verify and terms_approved true; leave all off until separate sandbox tests and explicit terms approval. The draft cancellation wording is displayed until the terms flag is approved. Run PHP CLI cron for payu-reconcile.php and mail-outbox.php. Verify the receipt preview against the approved PDF. Public checkout must not go live before external gateway tests and deployment verification. The consolidated file replaces the need to import individual migrations separately.

### Automated code checks
GitHub Actions lints PHP and runs pure unit checks without secrets, network payments, or customer emails. These checks do not exercise MySQL transactions, PDF layout, SMTP delivery or real PayU responses. Run integration tests separately before enabling collection.

### Corporate PDF layout
All quotation, receipt and final payment statement PDFs use the unchanged private approved A4 letterhead. The body uses separate customer/reference columns, service/payment details, INR totals and settlement summary. Receipt data still comes from the immutable outbox snapshot. Quotation uses agreed advance and total, not current receipts; previously recorded amounts are not modified. Final statement is not a GST tax invoice. Long fields and nonreconciling amounts fail closed rather than printing clipped or misleading documents. Regenerate a test quotation and receipt after deployment and visually review both before mail activation.
