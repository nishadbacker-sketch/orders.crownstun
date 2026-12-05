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
