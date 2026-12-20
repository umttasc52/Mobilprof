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
- `MOBILPROF_SETUP_KEY` set to a long, random secret before creating the first admin account. Enter the same value once in the initial setup screen; after an admin exists, the setup route is no longer available.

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

The verifier reads `purchaseStateContext.purchaseState`, validates the exact product line item and package, acknowledges non-consumable purchases, and stores only a SHA-256 token hash. Known cancelled tokens are marked revoked when checked again. Purchase/restore and telemetry have separate serialized rate limits. An authenticated Pub/Sub receiver is available at `https://mobilprof.store/rtdn.php`. It handles one-time purchase/cancellation notifications and `VoidedPurchaseNotification` refund/revocation events. Configure Pub/Sub push OIDC authentication and the documented audience/service-account environment variables. Enable one-time product events and voided purchases in Play Console.

## Test checklist
- Add Play Console license testers and install from an internal testing track.
- Confirm package name and product ID exactly match.
- Complete a test purchase and verify its admin record.
- Restore after reinstall.
- Confirm another app cannot reuse the token.
- Recheck a cancelled test purchase and confirm it is not counted as active.
- Test offline access only after the Android client has securely persisted the verified entitlement.

## Revocation limitation
RTDN now revokes matching server-side entitlements for voided one-time purchases. Add a scheduled Voided Purchases API reconciliation job as a secondary recovery path for missed notifications. Offline devices cannot receive immediate remote revocation; the Android client must periodically reconnect and refresh entitlement status. Test full refunds, partial quantity refunds (if ever supported), canceled pending purchases, duplicate Pub/Sub delivery, and restore after revocation before production release.
