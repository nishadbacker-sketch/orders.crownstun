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
