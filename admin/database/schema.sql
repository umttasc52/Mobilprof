-- MobilProf admin database schema
-- phpMyAdmin > SQL bölümünden bir kez çalıştırın.

CREATE TABLE IF NOT EXISTS admin_users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_name VARCHAR(160) NOT NULL,
  slug VARCHAR(160) NOT NULL,
  page_type ENUM('privacy','terms') NOT NULL,
  email VARCHAR(254) NOT NULL,
  body LONGTEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pages_type_slug (page_type, slug),
  KEY idx_pages_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 
CREATE TABLE IF NOT EXISTS apps (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_name VARCHAR(160) NOT NULL,
  slug VARCHAR(160) NOT NULL,
  package_name VARCHAR(255) NOT NULL,
  version_name VARCHAR(50) NOT NULL DEFAULT '1.0.0',
  version_code BIGINT UNSIGNED NOT NULL DEFAULT 1,
  icon_path VARCHAR(500) NULL,
  email VARCHAR(254) NOT NULL,
  play_store_url VARCHAR(500) NULL,
  admob_app_id VARCHAR(100) NULL,
  admob_banner_id VARCHAR(150) NULL,
  admob_interstitial_id VARCHAR(150) NULL,
  admob_rewarded_id VARCHAR(150) NULL,
  admob_native_id VARCHAR(150) NULL,
  admob_app_open_id VARCHAR(150) NULL,
  billing_product_id VARCHAR(100) NULL,
  billing_enabled TINYINT(1) NOT NULL DEFAULT 0,
  billing_product_name VARCHAR(120) NULL,
  billing_price_label VARCHAR(80) NULL,
  billing_offline_enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_apps_slug (slug),
  UNIQUE KEY uq_apps_package (package_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- API request telemetry stores response status codes, not client IP addresses.
CREATE TABLE IF NOT EXISTS api_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_slug VARCHAR(160) NOT NULL,
  endpoint VARCHAR(40) NOT NULL,
  http_status SMALLINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_api_created (created_at),
  KEY idx_api_slug (app_slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS api_error_rate_limits (
  app_slug VARCHAR(160) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  window_started_at DATETIME NOT NULL,
  request_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (app_slug, ip_hash),
  KEY idx_api_error_rate_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_errors (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 app_slug VARCHAR(160) NOT NULL,
 level VARCHAR(12) NOT NULL DEFAULT 'error',
 message VARCHAR(4000) NOT NULL,
 stack TEXT NULL,
 source VARCHAR(100) NULL,
 app_version VARCHAR(50) NULL,
 device VARCHAR(180) NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_app_errors_slug_created (app_slug, created_at),
 KEY idx_app_errors_read (app_slug, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

 
-- Database-backed admin login throttling (shared across PHP sessions).
CREATE TABLE IF NOT EXISTS admin_login_attempts (
  ip_hash CHAR(64) NOT NULL,
  username_hash CHAR(64) NOT NULL,
  window_started_at DATETIME NOT NULL,
  attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (ip_hash, username_hash),
  KEY idx_admin_login_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Verified lifetime entitlements. Raw Google purchase tokens are never stored.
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


-- Independent limits prevent telemetry traffic from consuming billing quota.
CREATE TABLE IF NOT EXISTS api_rate_limits (
  app_slug VARCHAR(160) NOT NULL,
  endpoint VARCHAR(32) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  window_started_at DATETIME NOT NULL,
  request_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (app_slug, endpoint, ip_hash),
  KEY idx_api_rate_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Reusable per-app purchase products and API credentials.
CREATE TABLE IF NOT EXISTS app_billing_products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_slug VARCHAR(160) NOT NULL,
  product_id VARCHAR(100) NOT NULL,
  product_name VARCHAR(120) NOT NULL,
  product_type ENUM('inapp','subscription','consumable') NOT NULL DEFAULT 'inapp',
  entitlement_key VARCHAR(100) NOT NULL,
  price_label VARCHAR(80) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  offline_enabled TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_app_billing_product (app_slug, product_id),
  KEY idx_app_billing_products_active (app_slug, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_api_credentials (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_slug VARCHAR(160) NOT NULL,
  public_key CHAR(64) NOT NULL,
  key_prefix CHAR(12) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_app_api_public_key (public_key),
  KEY idx_app_api_credentials_slug (app_slug, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Purchase type metadata used by the reusable multi-product verifier.
SET @schema_name = DATABASE();
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN product_type VARCHAR(24) NOT NULL DEFAULT ''inapp''','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='product_type');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN entitlement_key VARCHAR(100) NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='entitlement_key');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN expires_at DATETIME NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='expires_at');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN consumed_at DATETIME NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='consumed_at');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
