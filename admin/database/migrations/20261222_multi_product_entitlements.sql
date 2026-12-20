-- Multi-product purchase verification and entitlement state.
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

SET @schema_name = DATABASE();
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN product_type VARCHAR(24) NOT NULL DEFAULT ''inapp''','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='product_type');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN entitlement_key VARCHAR(100) NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='entitlement_key');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN expires_at DATETIME NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='expires_at');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
SET @sql = (SELECT IF(COUNT(*)=0,'ALTER TABLE app_purchases ADD COLUMN consumed_at DATETIME NULL','SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='app_purchases' AND COLUMN_NAME='consumed_at');
PREPARE mobilprof_stmt FROM @sql; EXECUTE mobilprof_stmt; DEALLOCATE PREPARE mobilprof_stmt;
