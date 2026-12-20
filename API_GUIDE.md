# MobilProf App API

Public policy endpoints are read-only. App creation and editing remain protected by the admin login. An app's slug is permanent after creation; changing its display name does not change existing API URLs.

## Endpoints

- GET https://mobilprof.store/api/v1/apps/{slug}
- GET https://mobilprof.store/api/v1/apps/{slug}/privacy
- GET https://mobilprof.store/api/v1/apps/{slug}/terms
- GET https://mobilprof.store/api/v1/apps/{slug}/products (active purchase products registered for that app)
- POST https://mobilprof.store/api/v1/apps/{slug}/errors (up to 60 reports per source IP, app and endpoint per minute)
- GET https://mobilprof.store/privacy/{slug} (rendered policy)
- GET https://mobilprof.store/terms/{slug} (rendered terms)

## Android navigation

Open the hosted page in the browser:

    val url = "https://mobilprof.store/privacy/ornek-uygulama"
    startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))

Or load the JSON policy endpoint and render the data.body value in your own screen:

    GET https://mobilprof.store/api/v1/apps/ornek-uygulama/privacy

The app detail endpoint returns package name, version, `icon_url` (or `null` when no icon is set), and both policy URLs. `admob.app_id` is a build-time Android SDK value and changing it in this panel does not update an already-built APK; ad-unit IDs can be fetched remotely. No API key is required for public read-only policy data. Never put an admin credential in an Android application.

## Error report protection

The public error-report endpoint validates the registered package name and applies a serialized per-app, per-endpoint, per-source-IP rolling limit of 60 reports per minute. Purchase and restore each have independent limits of 20 requests per minute. All counters are isolated by endpoint, app and source IP. The server stores only a SHA-256 hash of the source IP in `api_rate_limits`, not the raw address. Requests over the limit receive HTTP 429 with `error: rate_limited` and `retry_after: 60`. The package name is public app metadata, not a secret or authentication token; this endpoint is abuse-throttled, not cryptographically authenticated. A distributed attacker can still submit reports from multiple source IPs. Do not send passwords, access tokens, personal data, or other secrets in error messages or stack traces.


## Database maintenance

Run `admin/database/schema.sql` when setting up a new database. Existing installations also create the admin login throttling table automatically when the login endpoint is used. Error-report and API rate-limit tables must exist before API traffic; they are included in the schema and migration and are never created during API requests.


## Reusable purchase catalog foundation

Purchase products are stored per application in `app_billing_products`. Each record has a Google Play product ID, product type (`inapp`, `subscription`, or `consumable`), an entitlement key, optional display price text, active status, and offline-access flag. The catalog endpoint returns only active products:

```http
GET /api/v1/apps/{slug}/products
```

The product catalog is intentionally separate for every app: two applications can use the same MobilProf backend while keeping their product IDs and entitlements isolated. This endpoint is a catalog/configuration step, not proof of purchase. Purchase verification and entitlement lifecycle handling must be implemented per product type before subscription or consumable products are enabled in production. The existing `purchase` endpoint currently verifies the legacy one-time non-consumable product only.


## Multi-app purchase integration

Each app is isolated by its permanent app slug and Android package name. Product IDs and entitlement keys are stored per app in `app_billing_products`; two or more apps can share this API without sharing purchase products or entitlements.

### Product catalog

```http
GET /api/v1/apps/{slug}/products
```

Returns active products with `product_id`, `product_type`, `entitlement_key`, `price_label`, and `offline_enabled`. Product types are:
- `inapp`: non-consumable one-time purchase.
- `subscription`: auto-renewing subscription.
- `consumable`: a consumable one-time product. The server consumes it after successful verification.

### Verify or restore a purchase

```http
POST /api/v1/apps/{slug}/purchase
Content-Type: application/json

{
  "package_name": "com.example.app",
  "product_id": "premium_monthly",
  "purchase_token": "GOOGLE_PLAY_PURCHASE_TOKEN"
}
```

The server looks up the product type and entitlement from the app's own catalog; the client cannot submit its own entitlement. The response includes `verified`, `product_id`, `product_type`, `entitlement_key`, `expires_at`, and `offline_enabled`. Use the same endpoint with a previously obtained purchase token to restore and re-check an entitlement. Keep purchase tokens private and never log them.

Subscriptions are checked against Google Play Subscriptions v2 state and expiry. Non-consumable products are checked against Google Play product purchase state. Consumables are checked and then consumed by the server. The legacy request without `product_id` remains supported for the original lifetime product.

### Integration sequence for a new Android app

1. Create the app in the MobilProf admin panel and save its exact Android package name.
2. Open **Satın alma ürünleri** for that app and add each Play Console product ID, product type, and entitlement key.
3. Enable purchase verification after the product catalog and Google Play service-account access are configured.
4. In Android, connect Google Play Billing, query the product catalog from the MobilProf `/products` endpoint, and launch the matching Play Billing product flow.
5. After Google Play returns a purchase token, send the package name, product ID, and token to `/purchase`. Grant features only after a successful server response.
6. On app start and restore-purchases, re-check non-consumable and subscription tokens with the server. Cache only the last verified entitlement for offline use and refresh it when connectivity returns.
7. Configure Play Console Real-time Developer Notifications to push to `https://mobilprof.store/rtdn.php` with authenticated Pub/Sub OIDC. Keep the Google service-account JSON and Pub/Sub audience/email environment variables on the server only.

### Operational boundaries

The product catalog and verification endpoints are shared infrastructure, but the Android client still needs its own Google Play Billing integration. The MobilProf API does not automatically add Billing Library dependencies or purchase UI to a generated Android project. Subscriptions need RTDN configured to receive renewal/cancellation/expiry changes. Offline entitlements cannot be revoked on a disconnected device until it reconnects. Do not ship production purchase flows until the migration is applied, Play Console products exist, service-account permissions are tested, and RTDN delivery has been verified.


For an existing database, apply migrations in order: `admin/database/migrations/20261221_reusable_multi_app_billing.sql`, then `admin/database/migrations/20261222_multi_product_entitlements.sql`. Back up the database first. New installations should use the updated `admin/database/schema.sql`.
