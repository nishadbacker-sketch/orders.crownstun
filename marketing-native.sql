-- Additive private report preview and native episode state
CREATE TABLE IF NOT EXISTS marketing_native_previews (
 client_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 report_date DATE NOT NULL,
 report_kind ENUM('daily','final') NOT NULL,
 observed_state ENUM('active','stopped','unknown') NOT NULL,
 digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 html_body MEDIUMTEXT NOT NULL,
 plain_body MEDIUMTEXT NOT NULL,
 pdf LONGBLOB NOT NULL,
 metrics_json TEXT NULL,
 generated_at DATETIME NOT NULL,
 FOREIGN KEY (client_id) REFERENCES marketing_clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS marketing_native_episode (
 client_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 episode_open TINYINT(1) NOT NULL DEFAULT 0,
 last_report_id BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL,
 FOREIGN KEY (client_id) REFERENCES marketing_clients(id) ON DELETE RESTRICT,
 FOREIGN KEY (last_report_id) REFERENCES marketing_reports(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
