-- One wallet account per Bitcoin address per app.
-- Run once on the MobilProf production database.
CREATE TABLE IF NOT EXISTS app_wallet_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  app_slug VARCHAR(160) NOT NULL,
  address VARCHAR(90) NOT NULL,
  address_hash CHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_app_wallet_address (app_slug, address_hash),
  KEY idx_app_wallet_created (app_slug, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
