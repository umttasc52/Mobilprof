-- Custom key/value information per app or game.
-- Published through /app/{slug}, /app/{slug}.json and /api/v1/apps/{slug}.
-- Safe to run repeatedly on existing installations.
CREATE TABLE IF NOT EXISTS app_info (
  app_slug VARCHAR(160) NOT NULL,
  info_key VARCHAR(64) NOT NULL,
  info_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (app_slug, info_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
