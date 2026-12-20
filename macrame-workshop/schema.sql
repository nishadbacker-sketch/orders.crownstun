CREATE TABLE IF NOT EXISTS mc_workshop_bookings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reference CHAR(27) NOT NULL UNIQUE,
 request_key CHAR(64) NOT NULL UNIQUE,
 name VARCHAR(120) NOT NULL,
 phone VARCHAR(10) NOT NULL,
 email VARCHAR(254) NOT NULL DEFAULT '',
 locality VARCHAR(120) NOT NULL,
 seats TINYINT UNSIGNED NOT NULL,
 amount_paise INT UNSIGNED NOT NULL,
 invoice CHAR(27) NOT NULL UNIQUE,
 state ENUM('reserved','open','paid','released') NOT NULL DEFAULT 'reserved',
 payment_url VARCHAR(1000) NULL,
 txn_id VARCHAR(140) NULL UNIQUE,
 receipt VARCHAR(40) NULL UNIQUE,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 verified_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS mc_workshop_seats (
 seat_no TINYINT UNSIGNED PRIMARY KEY,
 booking_id BIGINT UNSIGNED NULL,
 CONSTRAINT mc_seat_booking FOREIGN KEY(booking_id) REFERENCES mc_workshop_bookings(id)
) ENGINE=InnoDB;
INSERT IGNORE INTO mc_workshop_seats(seat_no) VALUES (1),(2),(3),(4),(5),(6),(7),(8),(9),(10),(11),(12),(13),(14),(15),(16),(17),(18),(19),(20);

CREATE TABLE IF NOT EXISTS mc_workshop_settings (
 id TINYINT UNSIGNED PRIMARY KEY,
 public_enabled TINYINT UNSIGNED NOT NULL DEFAULT 0,
 changed_at DATETIME NULL
) ENGINE=InnoDB;
INSERT IGNORE INTO mc_workshop_settings (id,public_enabled) VALUES (1,0);
