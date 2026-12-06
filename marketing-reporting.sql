-- Additive migration. Import after marketing-management.sql, following a database backup.
CREATE TABLE IF NOT EXISTS marketing_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL,
 report_date DATE NOT NULL,
 report_kind ENUM('daily','final') NOT NULL DEFAULT 'daily',
 source ENUM('signed_worker','legacy_relay') NOT NULL,
 digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 subject VARCHAR(255) NOT NULL,
 plain_body MEDIUMTEXT NOT NULL,
 html_body MEDIUMTEXT NOT NULL,
 pdf LONGBLOB NOT NULL,
 metrics_json TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY marketing_report_day (client_id,report_date),
 FOREIGN KEY (client_id) REFERENCES marketing_clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS marketing_deliveries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 report_id BIGINT UNSIGNED NOT NULL,
 recipient_id BIGINT UNSIGNED NULL,
 email VARCHAR(254) NOT NULL,
 status ENUM('queued','sending','accepted','review','cancelled') NOT NULL DEFAULT 'queued',
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY marketing_report_recipient (report_id,email),
 KEY marketing_pending (status,id),
 FOREIGN KEY (report_id) REFERENCES marketing_reports(id) ON DELETE RESTRICT,
 FOREIGN KEY (recipient_id) REFERENCES marketing_recipients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
