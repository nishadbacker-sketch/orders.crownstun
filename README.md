# Crownstun Orders

PHP 8.1+ (PDO MySQL, mbstring), existing MySQL order database, HTTPS.

Before first Git deployment: make a private backup of the current site and MySQL database. Copy the working Hostinger public_html/config.php to the parent directory of public_html, naming it crownstun-orders-config.php. That file must be outside the website document root and readable only by the hosting account/PHP process. The application checks that private file first and falls back to the existing public_html/config.php if needed. Never commit the live configuration, customer exports or database backups. The public fallback is protected by .htaccess but should be removed after testing the private configuration. No database schema changes are required for existing installations.

Deploy the main branch through the PHP/HTML website's Advanced > Git menu, root public_html. Do not deploy over the trading website. Verify admin login and save a test order before accepting real customer requests. Rotate any exposed credentials, delete diagnostic files, and ensure sensitive configuration URLs are blocked.

## Live domain availability

Use GoDaddy Developer Portal to create a Personal Access Token with only `domains.domain:read` permission. Add `godaddy_api_token` to the private `crownstun-orders-config.php` PHP array on Hostinger (or set the server environment variable `GODADDY_PAT`). Never commit or share the token. PHP cURL and outbound HTTPS are required. Checks use GoDaddy v3 accuracy mode; the estimated INR eligibility budget is below Rs 1500 for a one-year standard domain, with an 18% tax allowance, 2% payment/FX allowance, and Rs 50 fee allowance. Final registrar availability and checkout price must still be confirmed. Only verified eligible selections are accepted; leaving the domain blank permits an enquiry for manual confirmation. No automated purchases are performed.
