-- Remove Google Play billing, purchase verification and entitlement storage.
-- Back up the database before applying this migration.
DELETE FROM api_rate_limits WHERE endpoint IN ('purchase', 'restore');

DROP TABLE IF EXISTS app_purchase_events;
DROP TABLE IF EXISTS app_purchases;
DROP TABLE IF EXISTS app_billing_products;

ALTER TABLE apps
  DROP COLUMN billing_product_id,
  DROP COLUMN billing_enabled,
  DROP COLUMN billing_product_name,
  DROP COLUMN billing_price_label,
  DROP COLUMN billing_offline_enabled;
