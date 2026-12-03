# Crownstun Orders

PHP 8.1+ (PDO MySQL, mbstring), existing MySQL order database, HTTPS.

Before first Git deployment: make a private backup of the current site and MySQL database. Copy the working Hostinger public_html/config.php to the parent directory of public_html, naming it crownstun-orders-config.php. That file must be outside the website document root and readable only by the hosting account/PHP process. The application checks that private file first and falls back to the existing public_html/config.php if needed. Never commit the live configuration, customer exports or database backups. The public fallback is protected by .htaccess but should be removed after testing the private configuration. No database schema changes are required for existing installations.

Deploy the main branch through the PHP/HTML website's Advanced > Git menu, root public_html. Do not deploy over the trading website. Verify admin login and save a test order before accepting real customer requests. Rotate any exposed credentials, delete diagnostic files, and ensure sensitive configuration URLs are blocked.
