CREATE TABLE IF NOT EXISTS website_domain_renewals (domain VARCHAR(253) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL PRIMARY KEY, expiry_date DATE NULL, registrar VARCHAR(120) NOT NULL DEFAULT '', updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Confirmed dates supplied by owner; preserve any existing manually edited rows.
INSERT IGNORE INTO website_domain_renewals (domain,expiry_date,registrar) VALUES
('crownstun.com','2027-10-31','BigRock.in'),
('gharnic.com','2027-11-06','BigRock.in'),
('benusnaturals.com','2027-11-26','BigRock.in');

-- Fill previously blank registrar values without changing existing expiry dates.
UPDATE website_domain_renewals SET registrar='BigRock.in' WHERE domain IN ('crownstun.com','gharnic.com','benusnaturals.com') AND registrar='';
