-- Import once after database backup. All changes are additive.
CREATE TABLE IF NOT EXISTS agency_offer_campaign (
 campaign_key VARCHAR(40) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO agency_offer_campaign(campaign_key) VALUES ('year-end-2026');
