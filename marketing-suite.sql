-- Additive migration. Back up MySQL first.
CREATE TABLE IF NOT EXISTS marketing_workspace_records (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL,
 module VARCHAR(32) NOT NULL,
 title VARCHAR(180) NOT NULL,
 status VARCHAR(40) NOT NULL,
 event_date DATE NULL,
 amount DECIMAL(15,2) NULL,
 details_json TEXT NOT NULL,
 archived TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY mwr_client_module (client_id,module,archived,id),
 FOREIGN KEY (client_id) REFERENCES marketing_clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS marketing_accounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL,
 provider VARCHAR(32) NOT NULL,
 external_id VARCHAR(128) NOT NULL,
 label VARCHAR(160) NOT NULL,
 sync_requested TINYINT(1) NOT NULL DEFAULT 0,
 sync_state ENUM('unverified','connected','error','disabled') NOT NULL DEFAULT 'unverified',
 last_sync_at DATETIME NULL,
 currency CHAR(3) NULL,
 account_timezone VARCHAR(64) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY mkt_provider_account (provider,external_id),
 KEY mkt_accounts_client (client_id,id),
 FOREIGN KEY (client_id) REFERENCES marketing_clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS marketing_provider_objects (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 account_id BIGINT UNSIGNED NOT NULL,
 object_type ENUM('campaign','adset','ad') NOT NULL,
 external_id VARCHAR(64) NOT NULL,
 name VARCHAR(255) NOT NULL,
 parent_id VARCHAR(64) NULL,
 configured_status VARCHAR(40) NULL,
 effective_status VARCHAR(40) NULL,
 attributes_json TEXT NOT NULL,
 first_seen_at DATETIME NOT NULL,
 last_seen_at DATETIME NOT NULL,
 UNIQUE KEY mpo_identity (account_id,object_type,external_id),
 KEY mpo_account_seen (account_id,object_type,last_seen_at),
 FOREIGN KEY (account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS marketing_account_insights (
 account_id BIGINT UNSIGNED NOT NULL,
 period_date DATE NOT NULL,
 spend DECIMAL(18,4) NULL,
 impressions BIGINT UNSIGNED NULL,
 reach BIGINT UNSIGNED NULL,
 clicks BIGINT UNSIGNED NULL,
 fetched_at DATETIME NOT NULL,
 PRIMARY KEY (account_id,period_date),
 FOREIGN KEY (account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS marketing_sync_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 account_id BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(40) NOT NULL,
 object_type VARCHAR(20) NULL,
 external_id VARCHAR(64) NULL,
 detail VARCHAR(180) NULL,
 created_at DATETIME NOT NULL,
 KEY mse_account (account_id,id),
 FOREIGN KEY (account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- V6 additive schema (existing accounts and reports are retained).
CREATE TABLE IF NOT EXISTS marketing_detail_snapshots (
 account_id BIGINT UNSIGNED NOT NULL,
 dataset VARCHAR(32) NOT NULL,
 period_start DATE NOT NULL,
 period_end DATE NOT NULL,
 payload MEDIUMTEXT NOT NULL,
 fetched_at DATETIME NOT NULL,
 PRIMARY KEY(account_id,dataset,period_start,period_end),
 FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS marketing_detail_health (
 account_id BIGINT UNSIGNED NOT NULL,
 dataset VARCHAR(32) NOT NULL,
 state VARCHAR(20) NOT NULL,
 detail VARCHAR(180) NOT NULL,
 attempted_at DATETIME NOT NULL,
 PRIMARY KEY(account_id,dataset),
 FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS marketing_messaging_insights (
 account_id BIGINT UNSIGNED NOT NULL,
 period_date DATE NOT NULL,
 messaging_conversations DECIMAL(18,4) NULL,
 messaging_cost DECIMAL(18,4) NULL,
 whatsapp_conversations DECIMAL(18,4) NULL,
 whatsapp_cost DECIMAL(18,4) NULL,
 fetched_at DATETIME NOT NULL,
 PRIMARY KEY(account_id,period_date),
 FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Separate admin-imported observations, never a substitute for a live credential grant.
CREATE TABLE IF NOT EXISTS marketing_connector_imports (
 account_id BIGINT UNSIGNED NOT NULL,
 report_day DATE NOT NULL,
 payload MEDIUMTEXT NOT NULL,
 imported_at DATETIME NOT NULL,
 PRIMARY KEY(account_id,report_day),
 FOREIGN KEY(account_id) REFERENCES marketing_accounts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
