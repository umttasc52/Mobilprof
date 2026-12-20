# MobilProf Lifetime Purchase Setup

This repository implements per-application, one-time Google Play purchase configuration and server verification.

## 1. Database migration

1. Back up the production database.
2. Open phpMyAdmin and select the MobilProf database.
3. Run `admin/database/migrations/20261220_lifetime_purchase_management.sql` once.
4. Confirm the new `apps` billing columns and `app_purchases` lifecycle columns exist.

The migration assumes the earlier purchase foundation has already created `apps.billing_product_id` and `app_purchases`.

## 2. Hosting requirements

The PHP host must provide:
- PHP 8.1+ (union types and `never` are used by the API).
- cURL, OpenSSL, PDO MySQL and JSON extensions.
- HTTPS.
- Environment variable `GOOGLE_PLAY_SERVICE_ACCOUNT_JSON` containing the service-account JSON.

Never upload the service-account JSON into the repository or Android assets. Grant the service account access to the relevant Play Console developer account and the permissions required to view order and purchase data.

## 3. Configure each app

In MobilProf > Uygulamalar > Düzenle > Satın alma yönetimi:
- Enable the purchase system.
- Enter a unique product ID for that app.
- Set a product display name.
- Optional price label is admin-only information. The Android app must display the localized price returned by Google Play Billing.
- Enable offline access only if the app supports a locally stored entitlement.

Create the same one-time product ID in that app's Google Play Console. Product IDs are scoped to the app/package.

## 4. API

- `GET /api/v1/apps/{slug}`: returns per-app billing settings.
- `POST /api/v1/apps/{slug}/purchase`: verifies a newly completed purchase. New sales must be enabled.
- `POST /api/v1/apps/{slug}/restore`: re-verifies an existing purchase. Restore remains available if new sales are disabled.

The backend uses the Google Play Developer API `purchases.productsv2.getproductpurchasev2` endpoint and acknowledges pending non-consumable purchases after successful verification. Raw purchase tokens are not stored; only SHA-256 hashes are stored.

## 5. Release and test checklist

- Add license testers in Play Console.
- Publish an internal testing build and install it from the Play Store testing opt-in link.
- Confirm the app's package name and product ID exactly match Play Console.
- Enable billing in MobilProf for that app.
- Complete a test purchase and confirm a row appears in MobilProf > Satın Almalar.
- Test restore after reinstalling the app.
- Test the app offline after a successful verified purchase.
- Verify a second app cannot reuse the first app's purchase token.

## 6. Operational limitation

Google Play RTDN / Voided Purchases synchronization is not enabled by this initial migration. Refund and revocation events therefore need a separate webhook/periodic reconciliation integration before relying on automatic revocation of offline entitlements. Offline access already granted to a device cannot be remotely revoked while that device remains offline; the app must synchronize when it reconnects.
