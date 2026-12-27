-- Remove the unused wallet account system.
-- Safe to run repeatedly on existing installations.
DELETE FROM api_rate_limits WHERE endpoint = 'wallets';
DROP TABLE IF EXISTS app_wallet_accounts;
