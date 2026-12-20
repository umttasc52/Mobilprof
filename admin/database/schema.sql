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
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_apps_slug (slug),
  UNIQUE KEY uq_apps_package (package_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-app runtime settings exposed by the read-only app API.
CREATE TABLE IF NOT EXISTS app_settings (
  app_id BIGINT UNSIGNED NOT NULL,
  latest_version_name VARCHAR(50) NOT NULL DEFAULT '',
  latest_version_code BIGINT UNSIGNED NOT NULL DEFAULT 1,
  minimum_version_code BIGINT UNSIGNED NOT NULL DEFAULT 1,
  update_url VARCHAR(1000) NULL,
  force_update TINYINT(1) NOT NULL DEFAULT 0,
  admob_app_id VARCHAR(120) NULL,
  admob_banner_id VARCHAR(160) NULL,
  admob_interstitial_id VARCHAR(160) NULL,
  admob_rewarded_id VARCHAR(160) NULL,
  support_email VARCHAR(254) NULL,
  fcm_project_id VARCHAR(180) NULL,
  notification_topic VARCHAR(180) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (app_id),
  CONSTRAINT fk_app_settings_app FOREIGN KEY (app_id) REFERENCES apps(id) ON DELETE CASCADE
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
