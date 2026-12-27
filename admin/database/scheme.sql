-- MobilProf veritabanı şeması (yalnızca şema, veri içermez).
-- Yeni kurulum: mariadb -u KULLANICI -p VERITABANI < admin/database/scheme.sql
-- Mevcut kurulumlar için admin/database/migrations/ altındaki dosyaları uygulayın.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE TABLE `admin_login_attempts` (
  `ip_hash` char(64) NOT NULL,
  `username_hash` char(64) NOT NULL,
  `window_started_at` datetime NOT NULL,
  `attempt_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`ip_hash`,`username_hash`),
  KEY `idx_admin_login_window` (`window_started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_rate_limits` (
  `app_slug` varchar(160) NOT NULL,
  `endpoint` varchar(32) NOT NULL,
  `ip_hash` char(64) NOT NULL,
  `window_started_at` datetime NOT NULL,
  `request_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`app_slug`,`endpoint`,`ip_hash`),
  KEY `idx_api_rate_window` (`window_started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_requests` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_slug` varchar(160) NOT NULL,
  `endpoint` varchar(40) NOT NULL,
  `http_status` smallint(5) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_api_created` (`created_at`),
  KEY `idx_api_slug` (`app_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `apps` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_name` varchar(160) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `package_name` varchar(255) NOT NULL,
  `version_name` varchar(50) NOT NULL DEFAULT '1.0.0',
  `version_code` bigint(20) UNSIGNED NOT NULL DEFAULT 1,
  `icon_path` varchar(500) DEFAULT NULL,
  `email` varchar(254) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `play_store_url` varchar(500) DEFAULT NULL,
  `admob_app_id` varchar(100) DEFAULT NULL,
  `admob_banner_id` varchar(150) DEFAULT NULL,
  `admob_interstitial_id` varchar(150) DEFAULT NULL,
  `admob_rewarded_id` varchar(150) DEFAULT NULL,
  `admob_native_id` varchar(150) DEFAULT NULL,
  `admob_app_open_id` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_apps_slug` (`slug`),
  UNIQUE KEY `uq_apps_package` (`package_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `app_api_credentials` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_slug` varchar(160) NOT NULL,
  `public_key` char(64) NOT NULL,
  `key_prefix` char(12) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_api_public_key` (`public_key`),
  KEY `idx_app_api_credentials_slug` (`app_slug`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One app-scoped record per Bitcoin address. Ownership proof is handled by a separate wallet-signature flow.
CREATE TABLE `app_wallet_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_slug` varchar(160) NOT NULL,
  `address` varchar(90) NOT NULL,
  `address_hash` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_wallet_address` (`app_slug`,`address_hash`),
  KEY `idx_app_wallet_created` (`app_slug`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `app_errors` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_slug` varchar(160) NOT NULL,
  `level` varchar(12) NOT NULL DEFAULT 'error',
  `message` varchar(4000) NOT NULL,
  `stack` text DEFAULT NULL,
  `source` varchar(100) DEFAULT NULL,
  `app_version` varchar(50) DEFAULT NULL,
  `device` varchar(180) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_app_errors_slug_created` (`app_slug`,`created_at`),
  KEY `idx_app_errors_read` (`app_slug`,`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pages` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_name` varchar(160) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `page_type` enum('privacy','terms') NOT NULL,
  `email` varchar(254) NOT NULL,
  `body` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_type_slug` (`page_type`,`slug`),
  KEY `idx_pages_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
