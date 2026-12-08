# CV Mate release and activation

CV Mate shares the Crownstun Orders document root, database, PayU and SMTP. No separate merchant or hosting account is required by the code. The commercial feature flags default to OFF.

## Deploy and install
1. Back up the existing MySQL database and website. Redeploy main in the existing Hostinger Git integration.
2. In the deployed public_html directory run `php cv-install.php --install`, then `php cv-install.php --check`. Only additive CV tables/columns are installed; existing private config is preserved.
3. Confirm cv.crownstun.com maps to this same root and has SSL. Test all existing Crownstun services after deploying the shared .htaccess.
4. Edit the private crownstun-cv-config.php above public_html (never commit keys). Add the independently billed OpenAI API key and supported model; test in a restricted environment. Verify existing Zoho SMTP can deliver account codes. Do not activate public accounts until email deliverability, password recovery and rate limiting have been tested.
5. Merchant approval, tax treatment and service terms must be reviewed before enabling sales_enabled. Keep live sales disabled until checkout, exact invoice/amount matching, credit allocation, duplicate verification, failure recovery and refunds/disputes have been tested. This implementation uses free resume/PDF/DOCX editing and paid AI credits, not paid-only downloads. Package prices and quantities require commercial approval.
6. Once approved, enable the independent flags and set Hostinger CLI cron to run cv-reconcile.php every five minutes. Receipt email uses the existing SMTP and a deduplication register; ambiguous deliveries require manual review. Payment acknowledgements are not GST invoices. Expired/unresolved invoices require operator review; do not create replacements without reconciliation.
7. PDF extraction stays OFF until a private sandbox wrapper is installed and tested (no network, no access to secrets, resource caps). Text and Word imports are local. Scanned PDFs need OCR not provided here.
8. Central workspace /cv-admin.php and /finance.php display CV revenue based on verified receipts, not settled cash or profit. Public resume profiles are opt-in, revocable and noindex; no guarantee against copying. Partner package is a bulk credit pack, not multi-user partner administration.

## Release checks
- PHP syntax: run `php -l` on cv-api.php, cv-ai.php, cv-admin.php, cv-install.php, cv-profile.php, cv-pdf-import.php, cv-reconcile.php, finance.php, workspace.php and public-robots.php.
- Test 24 templates, preview, print, DOCX round-trip, mobile, AI draft and voice support.
- Test sign-up, verification code expiry and one-time use, password recovery and revocation, purchase, duplicate checks, reconciliation, receipt and finance reporting.
- Confirm denied public access to CV schema, CLI, private config, admin and other service routes on CV alias.
- Verify payment gateway service eligibility, actual tax and refund policy, privacy notice and account deletion process. Confirm Google Search Console and analytics independently. Do not claim production readiness solely from commits.
