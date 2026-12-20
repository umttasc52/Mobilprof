-- MobilProf lifetime purchase management migration
-- Run once in phpMyAdmin > SQL. Take a database backup first.

ALTER TABLE apps
  ADD COLUMN billing_enabled TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN billing_product_name VARCHAR(120) NULL,
  ADD COLUMN billing_price_label VARCHAR(80) NULL,
  ADD COLUMN billing_offline_enabled TINYINT(1) NOT NULL DEFAULT 1;

ALTER TABLE app_purchases
  ADD COLUMN purchase_state VARCHAR(32) NOT NULL DEFAULT 'PURCHASED',
  ADD COLUMN acknowledgement_state VARCHAR(48) NULL,
  ADD COLUMN last_checked_at DATETIME NULL,
  ADD COLUMN revoked_at DATETIME NULL;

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
