-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Anamakine: localhost:3306
-- Üretim Zamanı: 22 Ara 2026, 18:33:35
-- Sunucu sürümü: 10.11.20-MariaDB
-- PHP Sürümü: 8.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `sev1d0store_mobilprof`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `admin_login_attempts`
--

CREATE TABLE `admin_login_attempts` (
  `ip_hash` char(64) NOT NULL,
  `username_hash` char(64) NOT NULL,
  `window_started_at` datetime NOT NULL,
  `attempt_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `admin_users`
--

CREATE TABLE `admin_users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password_hash`, `created_at`) VALUES
(1, 'umttasc', '$2y$10$veTeiiueP67P4IuxlowTrev2yak05O.0KjDxxYXzaibG6db1nfZq2', '2026-12-19 21:00:37');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `api_error_rate_limits`
--

CREATE TABLE `api_error_rate_limits` (
  `app_slug` varchar(160) NOT NULL,
  `ip_hash` char(64) NOT NULL,
  `window_started_at` datetime NOT NULL,
  `request_count` smallint(5) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `api_error_rate_limits`
--

INSERT INTO `api_error_rate_limits` (`app_slug`, `ip_hash`, `window_started_at`, `request_count`) VALUES
('skystack', '64347e33a888bffc93db3d0cea51984b9ff069e0ced5156f0ded7e25d22cfa7d', '2026-12-20 19:36:02', 13),
('skystack', 'cccc149f801e9dbe1f1788fbadbbe4e374b17b4f5b4fb80c08a18e031ff0d3a7', '2026-12-20 19:12:46', 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `api_rate_limits`
--

CREATE TABLE `api_rate_limits` (
  `app_slug` varchar(160) NOT NULL,
  `endpoint` varchar(32) NOT NULL,
  `ip_hash` char(64) NOT NULL,
  `window_started_at` datetime NOT NULL,
  `request_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `api_rate_limits`
--

INSERT INTO `api_rate_limits` (`app_slug`, `endpoint`, `ip_hash`, `window_started_at`, `request_count`) VALUES
('skystack', 'errors', '19aeb7831f8c12bd1a9d0794f7dad0adc569bb0951c00748761b480a82caaead', '2026-12-22 01:40:14', 1),
('skystack', 'errors', '25aeaf702f5470b07ee65a99175ef0f8c2d6c51cc1532deea324e0f737624445', '2026-12-22 02:34:07', 5),
('skystack', 'errors', '3e8f199dda60f7a89de99e17bd89ba56c9a674a3c39efed75258afc593f1a53e', '2026-12-22 15:35:05', 3),
('skystack', 'errors', '52277132c3fe7528b1b7648ad16158968bc71dabdb17e8f6c8e5b3249435286f', '2026-12-22 15:34:33', 3),
('skystack', 'errors', '64347e33a888bffc93db3d0cea51984b9ff069e0ced5156f0ded7e25d22cfa7d', '2026-12-21 18:08:16', 1),
('skystack', 'errors', '65b3a4fe48b5201384053ea2f2618db60a5c6421e8b66c887b7f8b33583b1306', '2026-12-22 02:34:38', 1),
('skystack', 'errors', '7b01723c9d155798ec8fe8ff0e66c077dfe10ee84e79f04ceaf611d673523b74', '2026-12-22 15:34:29', 1),
('skystack', 'errors', '7fcad2c6fdaf2a3059b18e5ba62a1c27c6315f802701fd22423d972b3cbd1daa', '2026-12-22 01:38:28', 1),
('skystack', 'errors', '8f6afb79eea67f15d6a4ca39884cfe51f3afff96d914f5f24f408f64b52118d9', '2026-12-22 01:42:04', 2),
('skystack', 'errors', '921a9a96c6a453165dcb103df60a054744d54c39aa3c3270049e8831c2978af1', '2026-12-22 02:34:08', 1),
('skystack', 'errors', 'b3425a6dc6065d0e4cbc3201ab5bd79dd7f887a39c527d949a0fe60307e6f4fd', '2026-12-22 01:43:42', 1),
('skystack', 'errors', 'b434b3defcac0fe627b811685282142d063432b4bb896cbdb20aac2f4583d7cb', '2026-12-22 15:33:45', 3),
('skystack', 'errors', 'c805eb7b3f0634e96563f42144826ff7216cf0634842e589c08e54d3e9ac0493', '2026-12-22 02:12:27', 1),
('skystack', 'errors', 'ceac65f0a8ea4c1910c009355d4e40fba941f7307c15a58e62eb7cfc3f2930d2', '2026-12-22 15:35:04', 2),
('skystack', 'errors', 'd9959250ee4da7aa3c489803810c02e0c9fd276ee56aa6025acb89d789add4b5', '2026-12-22 01:43:11', 1),
('skystack', 'errors', 'f0273eb3e17d633aba6c77b33288eba575d50511c47b6b378f75d42f5d3c4bb7', '2026-12-22 01:40:45', 1),
('skystack', 'purchase', '64347e33a888bffc93db3d0cea51984b9ff069e0ced5156f0ded7e25d22cfa7d', '2026-12-22 16:14:00', 1),
('skystack', 'purchase', 'c805eb7b3f0634e96563f42144826ff7216cf0634842e589c08e54d3e9ac0493', '2026-12-22 02:08:16', 1),
('skystack', 'restore', '64347e33a888bffc93db3d0cea51984b9ff069e0ced5156f0ded7e25d22cfa7d', '2026-12-22 17:40:23', 3),
('skystack', 'restore', 'c805eb7b3f0634e96563f42144826ff7216cf0634842e589c08e54d3e9ac0493', '2026-12-22 18:08:38', 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `api_requests`
--

CREATE TABLE `api_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_slug` varchar(160) NOT NULL,
  `endpoint` varchar(40) NOT NULL,
  `http_status` smallint(5) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `api_requests`
--

INSERT INTO `api_requests` (`id`, `app_slug`, `endpoint`, `http_status`, `created_at`) VALUES
(1, 'skystack', 'app', 200, '2026-12-20 02:51:21'),
(2, 'skystack', 'app', 200, '2026-12-20 02:58:17'),
(3, 'skystack', 'app', 200, '2026-12-20 03:04:38'),
(4, 'skystack', 'app', 200, '2026-12-20 14:24:40'),
(5, 'skystack', 'privacy', 404, '2026-12-20 14:24:59'),
(6, 'skystack', 'privacy', 404, '2026-12-20 14:25:01'),
(7, 'skystack', 'privacy', 404, '2026-12-20 14:25:01'),
(8, 'skystack', 'terms', 200, '2026-12-20 14:25:16'),
(9, 'skystack', 'terms', 200, '2026-12-20 14:25:17'),
(10, 'skystack', 'terms', 200, '2026-12-20 14:25:18'),
(11, 'skystack', 'terms', 200, '2026-12-20 14:25:18'),
(12, 'skystack', 'privacy', 200, '2026-12-20 14:29:03'),
(13, 'skystack', 'app', 200, '2026-12-20 14:46:05'),
(14, 'skystack', 'app', 200, '2026-12-20 14:46:32'),
(15, 'skystack', 'app', 200, '2026-12-20 14:48:16'),
(16, 'skystack', 'app', 200, '2026-12-20 14:50:13'),
(17, 'skystack', 'app', 200, '2026-12-20 14:52:39'),
(18, 'skystack', 'app', 200, '2026-12-20 14:56:29'),
(19, 'skystack', 'app', 200, '2026-12-20 14:59:31'),
(20, 'skystack', 'app', 200, '2026-12-20 15:05:14'),
(21, 'skystack', 'app', 200, '2026-12-20 15:05:37');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `apps`
--

CREATE TABLE `apps` (
  `id` bigint(20) UNSIGNED NOT NULL,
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
  `billing_product_id` varchar(100) DEFAULT NULL,
  `billing_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `billing_product_name` varchar(120) DEFAULT NULL,
  `billing_price_label` varchar(80) DEFAULT NULL,
  `billing_offline_enabled` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `apps`
--

INSERT INTO `apps` (`id`, `app_name`, `slug`, `package_name`, `version_name`, `version_code`, `icon_path`, `email`, `created_at`, `updated_at`, `play_store_url`, `admob_app_id`, `admob_banner_id`, `admob_interstitial_id`, `admob_rewarded_id`, `admob_native_id`, `admob_app_open_id`, `billing_product_id`, `billing_enabled`, `billing_product_name`, `billing_price_label`, `billing_offline_enabled`) VALUES
(1, 'SkyStack', 'skystack', 'com.app.skytack', '1.0.0', 1, NULL, 'support@mobilprof.store', '2026-12-20 01:05:43', '2026-12-21 21:27:16', NULL, 'ca-app-pub-2680848791349501~6193862544', 'ca-app-pub-2680848791349501/6488268059', 'ca-app-pub-2680848791349501/2325982561', NULL, NULL, NULL, NULL, 1, NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `app_api_credentials`
--

CREATE TABLE `app_api_credentials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_slug` varchar(160) NOT NULL,
  `public_key` char(64) NOT NULL,
  `key_prefix` char(12) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `revoked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `app_billing_products`
--

CREATE TABLE `app_billing_products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_slug` varchar(160) NOT NULL,
  `product_id` varchar(100) NOT NULL,
  `product_name` varchar(120) NOT NULL,
  `product_type` enum('inapp','subscription','consumable') NOT NULL DEFAULT 'inapp',
  `entitlement_key` varchar(100) NOT NULL,
  `price_label` varchar(80) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `offline_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `app_billing_products`
--

INSERT INTO `app_billing_products` (`id`, `app_slug`, `product_id`, `product_name`, `product_type`, `entitlement_key`, `price_label`, `is_active`, `offline_enabled`, `created_at`, `updated_at`) VALUES
(2, 'skystack', 'skystack_no_ads', 'Remove Ads', 'inapp', 'no_ads', NULL, 1, 1, '2026-12-21 21:30:38', '2026-12-21 21:30:38');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `app_errors`
--

CREATE TABLE `app_errors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_slug` varchar(160) NOT NULL,
  `level` varchar(12) NOT NULL DEFAULT 'error',
  `message` varchar(4000) NOT NULL,
  `stack` text DEFAULT NULL,
  `source` varchar(100) DEFAULT NULL,
  `app_version` varchar(50) DEFAULT NULL,
  `device` varchar(180) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `app_purchases`
--

CREATE TABLE `app_purchases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_slug` varchar(160) NOT NULL,
  `package_name` varchar(255) NOT NULL,
  `product_id` varchar(100) NOT NULL,
  `purchase_token_hash` char(64) NOT NULL,
  `order_id` varchar(255) DEFAULT NULL,
  `purchase_time_ms` bigint(20) UNSIGNED DEFAULT NULL,
  `purchase_state` varchar(32) NOT NULL DEFAULT 'PURCHASED',
  `acknowledgement_state` varchar(48) DEFAULT NULL,
  `last_checked_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `verified_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `product_type` varchar(24) NOT NULL DEFAULT 'inapp',
  `entitlement_key` varchar(100) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `consumed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `app_purchases`
--

INSERT INTO `app_purchases` (`id`, `app_slug`, `package_name`, `product_id`, `purchase_token_hash`, `order_id`, `purchase_time_ms`, `purchase_state`, `acknowledgement_state`, `last_checked_at`, `revoked_at`, `verified_at`, `product_type`, `entitlement_key`, `expires_at`, `consumed_at`) VALUES
(1, 'skystack', 'com.app.skytack', 'skystack_no_ads', 'd3f6879383fb4cd57ba52b493aeed6790a1c45c6173ebc892b894d268f39d46b', 'GPA.3312-0151-8654-55253', 1797894485000, 'PURCHASED', 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED', '2026-12-22 16:01:22', NULL, '2026-12-22 13:01:22', 'inapp', 'no_ads', NULL, NULL),
(50, 'skystack', 'com.app.skytack', 'skystack_no_ads', 'cba7a37b83d598159c4185f90e543e5a997a4eee5773ebeac6d118df5214ca5f', 'GPA.3313-7918-8680-54732', 1797945236000, 'PURCHASED', 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED', '2026-12-22 18:08:38', NULL, '2026-12-22 15:08:38', 'inapp', 'no_ads', NULL, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `app_purchase_events`
--

CREATE TABLE `app_purchase_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_slug` varchar(160) NOT NULL,
  `message_id` varchar(255) NOT NULL,
  `event_type` varchar(64) NOT NULL,
  `purchase_token_hash` char(64) DEFAULT NULL,
  `payload_hash` char(64) NOT NULL,
  `processed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `pages`
--

CREATE TABLE `pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_name` varchar(160) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `page_type` enum('privacy','terms') NOT NULL,
  `email` varchar(254) NOT NULL,
  `body` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `pages`
--

INSERT INTO `pages` (`id`, `app_name`, `slug`, `page_type`, `email`, `body`, `created_at`, `updated_at`) VALUES
(2, 'SkyStack', 'skystack', 'terms', 'support@mobilprof.store', 'Test', '2026-12-20 03:01:23', '2026-12-20 14:28:48'),
(3, 'SkyStack', 'skystack', 'privacy', 'support@mobilprof.store', 'Tests', '2026-12-20 14:28:48', '2026-12-20 14:28:48');

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `admin_login_attempts`
--
ALTER TABLE `admin_login_attempts`
  ADD PRIMARY KEY (`ip_hash`,`username_hash`),
  ADD KEY `idx_admin_login_window` (`window_started_at`);

--
-- Tablo için indeksler `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admin_username` (`username`);

--
-- Tablo için indeksler `api_error_rate_limits`
--
ALTER TABLE `api_error_rate_limits`
  ADD PRIMARY KEY (`app_slug`,`ip_hash`),
  ADD KEY `idx_api_error_rate_window` (`window_started_at`);

--
-- Tablo için indeksler `api_rate_limits`
--
ALTER TABLE `api_rate_limits`
  ADD PRIMARY KEY (`app_slug`,`endpoint`,`ip_hash`),
  ADD KEY `idx_api_rate_window` (`window_started_at`);

--
-- Tablo için indeksler `api_requests`
--
ALTER TABLE `api_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_api_created` (`created_at`),
  ADD KEY `idx_api_slug` (`app_slug`);

--
-- Tablo için indeksler `apps`
--
ALTER TABLE `apps`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_apps_slug` (`slug`),
  ADD UNIQUE KEY `uq_apps_package` (`package_name`);

--
-- Tablo için indeksler `app_api_credentials`
--
ALTER TABLE `app_api_credentials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_app_api_public_key` (`public_key`),
  ADD KEY `idx_app_api_credentials_slug` (`app_slug`,`is_active`);

--
-- Tablo için indeksler `app_billing_products`
--
ALTER TABLE `app_billing_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_app_billing_product` (`app_slug`,`product_id`),
  ADD KEY `idx_app_billing_products_active` (`app_slug`,`is_active`);

--
-- Tablo için indeksler `app_errors`
--
ALTER TABLE `app_errors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_app_errors_slug_created` (`app_slug`,`created_at`),
  ADD KEY `idx_app_errors_read` (`app_slug`,`is_read`);

--
-- Tablo için indeksler `app_purchases`
--
ALTER TABLE `app_purchases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_purchase_token_hash` (`purchase_token_hash`),
  ADD KEY `idx_app_purchases_slug` (`app_slug`,`verified_at`);

--
-- Tablo için indeksler `app_purchase_events`
--
ALTER TABLE `app_purchase_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_purchase_event_message` (`message_id`),
  ADD KEY `idx_purchase_events_app` (`app_slug`,`processed_at`);

--
-- Tablo için indeksler `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pages_type_slug` (`page_type`,`slug`),
  ADD KEY `idx_pages_updated` (`updated_at`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `api_requests`
--
ALTER TABLE `api_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Tablo için AUTO_INCREMENT değeri `apps`
--
ALTER TABLE `apps`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `app_api_credentials`
--
ALTER TABLE `app_api_credentials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `app_billing_products`
--
ALTER TABLE `app_billing_products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `app_errors`
--
ALTER TABLE `app_errors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=254;

--
-- Tablo için AUTO_INCREMENT değeri `app_purchases`
--
ALTER TABLE `app_purchases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=119;

--
-- Tablo için AUTO_INCREMENT değeri `app_purchase_events`
--
ALTER TABLE `app_purchase_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `pages`
--
ALTER TABLE `pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
