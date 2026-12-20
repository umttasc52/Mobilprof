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
