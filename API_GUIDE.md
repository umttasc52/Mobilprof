# MobilProf App API

Public policy endpoints are read-only. App creation and editing remain protected by the admin login.

## Endpoints

- GET https://mobilprof.store/api/v1/apps/{slug}
- GET https://mobilprof.store/api/v1/apps/{slug}/privacy
- GET https://mobilprof.store/api/v1/apps/{slug}/terms
- GET https://mobilprof.store/privacy/{slug} (rendered policy)
- GET https://mobilprof.store/terms/{slug} (rendered terms)

## Android navigation

Open the hosted page in the browser:

    val url = "https://mobilprof.store/privacy/ornek-uygulama"
    startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))

Or load the JSON policy endpoint and render the data.body value in your own screen:

    GET https://mobilprof.store/api/v1/apps/ornek-uygulama/privacy

The app detail endpoint returns package name, version, icon URL and both policy URLs. No API key is required for public read-only policy data. Never put an admin credential in an Android application.
