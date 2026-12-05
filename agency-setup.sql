-- Back up the existing database first. Existing website_orders and request_limits must already exist.
-- Non-destructive CREATE TABLE IF NOT EXISTS; preserves historical booking agreements.
CREATE TABLE IF NOT EXISTS website_domain_renewals (domain VARCHAR(253) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL PRIMARY KEY, expiry_date DATE NULL, registrar VARCHAR(120) NOT NULL DEFAULT '', updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Confirmed dates supplied by owner; preserve any existing manually edited rows.
INSERT IGNORE INTO website_domain_renewals (domain,expiry_date,registrar) VALUES
('crownstun.com','2027-10-31','BigRock.in'),
('gharnic.com','2027-11-06','BigRock.in'),
('benusnaturals.com','2027-11-26','BigRock.in');

-- Fill previously blank registrar values without changing existing expiry dates.
UPDATE website_domain_renewals SET registrar='BigRock.in' WHERE domain IN ('crownstun.com','gharnic.com','benusnaturals.com') AND registrar='';

-- Hostinger registration confirmed by owner; preserve existing manually edited records.
INSERT IGNORE INTO website_domain_renewals (domain,expiry_date,registrar) VALUES ('swasthalearning.com','2027-11-23','Hostinger');
UPDATE website_domain_renewals SET registrar='Hostinger' WHERE domain='swasthalearning.com' AND registrar='';
UPDATE website_domain_renewals SET expiry_date='2027-11-23' WHERE domain='swasthalearning.com' AND expiry_date IS NULL;

-- Wix renewal date supplied by owner; preserve existing manually edited records.
INSERT IGNORE INTO website_domain_renewals (domain,expiry_date,registrar) VALUES ('nbake.in','2029-08-30','Wix');
UPDATE website_domain_renewals SET registrar='Wix' WHERE domain='nbake.in' AND registrar='';
UPDATE website_domain_renewals SET expiry_date='2029-08-30' WHERE domain='nbake.in' AND expiry_date IS NULL;

-- GoDaddy cancellation date supplied by owner; provisional reminder, verify actual expiry with registrar.
INSERT IGNORE INTO website_domain_renewals (domain,expiry_date,registrar) VALUES ('shopexme.com','2029-08-13','GoDaddy');
UPDATE website_domain_renewals SET registrar='GoDaddy' WHERE domain='shopexme.com' AND registrar='';
UPDATE website_domain_renewals SET expiry_date='2029-08-13' WHERE domain='shopexme.com' AND expiry_date IS NULL;

CREATE TABLE IF NOT EXISTS agency_hosting_snapshots (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, disk_total_gb DECIMAL(15,3) NULL, disk_used_gb DECIMAL(15,3) NULL, site_limit BIGINT UNSIGNED NULL, site_used BIGINT UNSIGNED NULL, inode_limit BIGINT UNSIGNED NULL, inode_used BIGINT UNSIGNED NULL, db_used_mb DECIMAL(15,3) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS agency_customers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, business VARCHAR(160) NOT NULL, phone VARCHAR(24) NOT NULL, email VARCHAR(254) NOT NULL DEFAULT '', location VARCHAR(160) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS agency_bookings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, reference VARCHAR(40) NOT NULL UNIQUE, customer_id BIGINT UNSIGNED NOT NULL, enquiry_ref VARCHAR(40) NULL UNIQUE, service VARCHAR(160) NOT NULL, domain VARCHAR(253) NOT NULL DEFAULT '', requirements TEXT NOT NULL, total_paise BIGINT UNSIGNED NOT NULL, advance_paise BIGINT UNSIGNED NOT NULL, stage VARCHAR(40) NOT NULL DEFAULT 'Awaiting advance', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(customer_id) REFERENCES agency_customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS agency_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, booking_id BIGINT UNSIGNED NOT NULL, receipt VARCHAR(40) NOT NULL UNIQUE, amount_paise BIGINT UNSIGNED NOT NULL, method VARCHAR(30) NOT NULL, payment_ref VARCHAR(160) NOT NULL, paid_on DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY payment_once(booking_id,payment_ref), FOREIGN KEY(booking_id) REFERENCES agency_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS agency_services (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(160) NOT NULL UNIQUE, price_paise BIGINT UNSIGNED NULL, active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO agency_services(name,price_paise) VALUES ('Basic website package',499900),('Additional website pages',NULL),('Ecommerce website',NULL),('Custom web application',NULL),('Domain registration',NULL),('Hosting',NULL),('Google Search Console',NULL),('Google Analytics',NULL),('SEO',NULL),('Annual maintenance',NULL);

CREATE TABLE IF NOT EXISTS agency_payu_links (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 purpose ENUM('advance','balance') NOT NULL,
 invoice_no VARCHAR(25) NOT NULL UNIQUE,
 mode ENUM('test','live') NOT NULL,
 amount_paise BIGINT UNSIGNED NOT NULL,
 link_url VARCHAR(1000) NULL,
 state ENUM('reserved','open','verified','review') NOT NULL DEFAULT 'reserved',
 txn_id VARCHAR(160) NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 verified_at DATETIME NULL,
 UNIQUE KEY one_link_per_purpose(booking_id,purpose),
 FOREIGN KEY (booking_id) REFERENCES agency_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS agency_payu_poll (
 link_id BIGINT UNSIGNED PRIMARY KEY,
 checked_at DATETIME NOT NULL,
 result VARCHAR(24) NOT NULL,
 FOREIGN KEY(link_id) REFERENCES agency_payu_links(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS agency_mail_outbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 event_key VARCHAR(100) NOT NULL UNIQUE,
 kind ENUM('payment_link','receipt') NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 link_id BIGINT UNSIGNED NULL,
 recipient VARCHAR(254) NOT NULL,
 payload TEXT NOT NULL,
 status ENUM('pending','sending','accepted','review','obsolete') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 attempted_at DATETIME NULL,
 accepted_at DATETIME NULL,
 FOREIGN KEY(booking_id) REFERENCES agency_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS agency_project_expenses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 booking_id BIGINT UNSIGNED NOT NULL,
 category VARCHAR(40) NOT NULL,
 amount_paise BIGINT UNSIGNED NOT NULL,
 expense_ref VARCHAR(160) NOT NULL,
 note VARCHAR(300) NOT NULL DEFAULT '',
 expense_date DATE NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY one_expense(booking_id,expense_ref),
 FOREIGN KEY(booking_id) REFERENCES agency_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS agency_public_consents (
 booking_id BIGINT UNSIGNED PRIMARY KEY,
 terms_version VARCHAR(40) NOT NULL,
 consent_at DATETIME NOT NULL,
 FOREIGN KEY(booking_id) REFERENCES agency_bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Import once after database backup. All changes are additive.
CREATE TABLE IF NOT EXISTS agency_offer_campaign (
 campaign_key VARCHAR(40) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO agency_offer_campaign(campaign_key) VALUES ('year-end-2026');
