-- MobilProf lifetime billing and API rate-limit migration.
-- Safe to run repeatedly. Back up the database before applying.

CREATE TABLE IF NOT EXISTS admin_login_attempts (
  ip_hash CHAR(64) NOT NULL,
  username_hash CHAR(64) NOT NULL,
  window_started_at DATETIME NOT NULL,
  attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (ip_hash, username_hash),
  KEY idx_admin_login_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_purchases (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_slug VARCHAR(160) NOT NULL,
  package_name VARCHAR(255) NOT NULL,
  product_id VARCHAR(100) NOT NULL,
  purchase_token_hash CHAR(64) NOT NULL,
  order_id VARCHAR(255) NULL,
  purchase_time_ms BIGINT UNSIGNED NULL,
  purchase_state VARCHAR(32) NOT NULL DEFAULT 'PURCHASED',
  acknowledgement_state VARCHAR(48) NULL,
  last_checked_at DATETIME NULL,
  revoked_at DATETIME NULL,
  verified_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_token_hash (purchase_token_hash),
  KEY idx_app_purchases_slug (app_slug, verified_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @schema_name = DATABASE();
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE apps ADD COLUMN billing_product_id VARCHAR(100) NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='apps' AND COLUMN_NAME='billing_product_id');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE apps ADD COLUMN billing_enabled TINYINT(1) NOT NULL DEFAULT 0','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='apps' AND COLUMN_NAME='billing_enabled');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE apps ADD COLUMN billing_product_name VARCHAR(120) NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='apps' AND COLUMN_NAME='billing_product_name');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE apps ADD COLUMN billing_price_label VARCHAR(80) NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='apps' AND COLUMN_NAME='billing_price_label');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE apps ADD COLUMN billing_offline_enabled TINYINT(1) NOT NULL DEFAULT 1','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='apps' AND COLUMN_NAME='billing_offline_enabled');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;

SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN purchase_state VARCHAR(32) NOT NULL DEFAULT ''PURCHASED''','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='purchase_state');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN acknowledgement_state VARCHAR(48) NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='acknowledgement_state');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN last_checked_at DATETIME NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='last_checked_at');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN revoked_at DATETIME NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='revoked_at');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;

CREATE TABLE IF NOT EXISTS app_purchase_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_slug VARCHAR(160) NOT NULL,
  message_id VARCHAR(255) NOT NULL,
  event_type VARCHAR(64) NOT NULL,
  purchase_token_hash CHAR(64) NULL,
  payload_hash CHAR(64) NOT NULL,
  processed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_event_message (message_id),
  KEY idx_purchase_events_app (app_slug, processed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_rate_limits (
  app_slug VARCHAR(160) NOT NULL,
  endpoint VARCHAR(32) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  window_started_at DATETIME NOT NULL,
  request_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (app_slug, endpoint, ip_hash),
  KEY idx_api_rate_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
