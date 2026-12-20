# MobilProf App API

Public policy endpoints are read-only. App creation and editing remain protected by the admin login.

## Endpoints

- GET https://mobilprof.store/api/v1/apps/{slug}
- GET https://mobilprof.store/api/v1/apps/{slug}/privacy
- GET https://mobilprof.store/api/v1/apps/{slug}/terms
- POST https://mobilprof.store/api/v1/apps/{slug}/errors (up to 60 reports per source IP per app per minute)
- GET https://mobilprof.store/privacy/{slug} (rendered policy)
- GET https://mobilprof.store/terms/{slug} (rendered terms)

## Android navigation

Open the hosted page in the browser:

    val url = "https://mobilprof.store/privacy/ornek-uygulama"
    startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))

Or load the JSON policy endpoint and render the data.body value in your own screen:

    GET https://mobilprof.store/api/v1/apps/ornek-uygulama/privacy

The app detail endpoint returns package name, version, icon URL and both policy URLs. No API key is required for public read-only policy data. Never put an admin credential in an Android application.

## Error report protection

The public error-report endpoint validates the registered package name and applies a per-app, per-source-IP rolling limit of 60 reports per minute. The server stores only a SHA-256 hash of the source IP in `api_error_rate_limits`, not the raw address. Requests over the limit receive HTTP 429 with `error: rate_limited` and `retry_after: 60`. The package name is an app identifier, not a secret or authentication token.
