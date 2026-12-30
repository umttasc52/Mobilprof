# SuperFreeAPI

OpenAI-compatible API gateway that routes requests to configured AI providers.

## Features
- `GET /health` public health check
- `GET /v1/models` model discovery, including the `auto` route
- `POST /v1/chat/completions` OpenAI-compatible chat endpoint
- Explicit model routing and automatic ordered fallback with `model: "auto"`
- Temporary cooldown after rate-limit and upstream server errors
- Provider request/failure counters
- Persistent client API keys stored as SHA-256 hashes in PostgreSQL
- Admin endpoints to create, list, and revoke client API keys
- Provider credentials are read from environment variables and never returned by the API

## Requirements
- Node.js 20+
- PostgreSQL 14+

## Setup
1. Create a PostgreSQL database.
2. Apply the schema: `psql "$DATABASE_URL" -f db/schema.sql`.
3. Copy `.env.example` to `.env`.
4. Set `DATABASE_URL`, `SUPERFREEAPI_ADMIN_KEY`, and provider credentials.
5. Run `npm install`, then `npm run dev`.

For production, set `NODE_ENV=production`, configure PostgreSQL and a strong admin key. Never expose the admin key in a client application.

## Admin API
All admin routes require `Authorization: Bearer YOUR_ADMIN_KEY`.

- `POST /admin/api-keys` with JSON body `{"label":"my-app"}` creates a key. The plaintext key is returned once.
- `GET /admin/api-keys` lists active keys without exposing their secrets.
- `DELETE /admin/api-keys/:id` revokes a key immediately.

Client requests use `Authorization: Bearer YOUR_CLIENT_KEY`.

## Gateway
- `GET /v1/models`
- `GET /v1/providers/status`
- `POST /v1/chat/completions`

Use `model: "auto"` to try configured providers in order. A provider returning HTTP 429 or 5xx is temporarily cooled down and the gateway tries the next route. Explicit model requests use that model's configured provider only. OpenRouter model IDs can be sent as `provider/model`.

## Limitations
- Provider quotas and free-tier availability are controlled by upstream providers; this gateway does not bypass them.
- Provider usage counters and cooldowns are currently in memory and reset on restart.
- Streaming and end-user registration/login are not implemented yet.
- API keys are persistent; only their hashes are stored. The admin API key is an environment secret.


## Shared hosting (PHP + MySQL)

If your hosting does not support Node.js/PostgreSQL, use the PHP edition in [`php/`](php/). It requires PHP 8.1+, MySQL/MariaDB, PDO MySQL and cURL. Follow [`php/README.md`](php/README.md). The original Node.js edition remains available.
