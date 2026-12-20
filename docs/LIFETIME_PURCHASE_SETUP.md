# MobilProf Lifetime Purchase Setup

## Database
1. Back up the database.
2. Run `admin/database/migrations/20261220_lifetime_purchase_management.sql` once. The migration is idempotent and can be rerun.
3. Confirm the billing columns, `app_purchases`, `app_purchase_events`, and `api_rate_limits` exist.
4. New installations should use the complete `admin/database/schema.sql`.

The migration creates the purchase table when absent and adds each missing billing/lifecycle column only when needed.

## Hosting requirements
- PHP 8.1+.
- cURL, OpenSSL, PDO MySQL, JSON, Fileinfo; mbstring is recommended for UTF-8-safe telemetry truncation.
- HTTPS.
- `GOOGLE_PLAY_SERVICE_ACCOUNT_JSON` set in the hosting environment.

Never commit service-account credentials or put them in Android assets. Grant the service account access to the relevant Play Console developer account and purchase permissions.

## Per-app configuration
In MobilProf > Uygulamalar > Düzenle > Satın alma yönetimi:
- Enable purchases only after the Play Console one-time product exists.
- Enter the exact product ID and a display name.
- The price label is informational; Android must show the localized price from Google Play Billing.
- Enable offline access only when the Android client securely stores and validates its entitlement.

## API
- `GET /api/v1/apps/{slug}`: app configuration.
- `POST /api/v1/apps/{slug}/purchase`: verify a new purchase; sales must be enabled.
- `POST /api/v1/apps/{slug}/restore`: reverify an existing purchase even when new sales are disabled.
- `POST /api/v1/apps/{slug}/errors`: submit error telemetry.

The verifier reads `purchaseStateContext.purchaseState`, validates the exact product line item and package, acknowledges non-consumable purchases, and stores only a SHA-256 token hash. Known cancelled tokens are marked revoked when checked again. Purchase/restore and telemetry have separate serialized rate limits. An authenticated Pub/Sub receiver is available at `https://mobilprof.store/rtdn.php` for one-time product lifecycle notifications.

## Test checklist
- Add Play Console license testers and install from an internal testing track.
- Confirm package name and product ID exactly match.
- Complete a test purchase and verify its admin record.
- Restore after reinstall.
- Confirm another app cannot reuse the token.
- Recheck a cancelled test purchase and confirm it is not counted as active.
- Test offline access only after the Android client has securely persisted the verified entitlement.

## Revocation limitation
This version does not yet process Google Play RTDN or the Voided Purchases API automatically. Refund/revocation is reflected when a token is rechecked through restore/verification. An offline device cannot receive immediate remote revocation. Do not promise real-time refund synchronization until an authenticated Pub/Sub RTDN receiver and/or scheduled voided-purchase reconciliation is implemented.
