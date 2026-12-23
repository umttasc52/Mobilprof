-- Provision per-app API credentials for admin-managed key generation.
-- Safe to run repeatedly. Back up the database before applying.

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
