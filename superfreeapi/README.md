# SuperFreeAPI

OpenAI-compatible API gateway that routes requests to configured AI providers.

## Current features
- `GET /health` health check
- `GET /v1/models` model discovery, including the `auto` route
- `POST /v1/chat/completions` OpenAI-compatible chat endpoint
- Explicit model routing and automatic ordered fallback with `model: "auto"`
- Temporary cooldown after rate-limit and upstream server errors
- Basic in-memory provider request/failure counters
- Optional bearer-key authentication; required in production
- Provider credentials are read from environment variables and are never returned by the API

## Requirements
- Node.js 20+

## Setup
1. Copy `.env.example` to `.env` and add provider credentials.
2. Run `npm install`.
3. Run `npm run dev`.

For production, set `NODE_ENV=production` and configure one or more strong, comma-separated `SUPERFREEAPI_API_KEYS`.

## Endpoints
- `GET /health` (public)
- `GET /v1/models`
- `GET /v1/providers/status`
- `POST /v1/chat/completions`

Send `Authorization: Bearer YOUR_SUPERFREEAPI_KEY` when client-key authentication is enabled.

Use `model: "auto"` to try configured providers in their configured order. A provider returning HTTP 429 or 5xx is temporarily cooled down and the gateway tries the next route. Explicit model requests use that model's configured provider only. OpenRouter model IDs can be sent as `provider/model`.

## Limitations
- Provider quotas and free-tier availability are controlled by upstream providers; this gateway does not bypass them.
- Usage counters and cooldowns are in memory and reset when the process restarts.
- Streaming is not implemented yet.
- Client keys are configured through environment variables; self-service key creation and persistent usage accounting are planned.
