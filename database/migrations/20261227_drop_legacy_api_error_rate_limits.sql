-- Remove the legacy API error rate-limit table replaced by api_rate_limits.
-- Safe to run repeatedly on existing installations.
DROP TABLE IF EXISTS api_error_rate_limits;
