# SuperFreeAPI

OpenAI-compatible API gateway that routes requests to configured AI providers.

## MVP scope
- One OpenAI-compatible endpoint: `POST /v1/chat/completions`
- Model discovery: `GET /v1/models`
- Provider credentials stored only in environment variables
- Explicit model-to-provider routing

## Requirements
- Node.js 20+

## Setup
1. Copy `.env.example` to `.env` and add provider credentials.
2. Run `npm install`.
3. Run `npm run dev`.

The initial version is a foundation. Provider availability, rate limits, and free-tier quotas are controlled by each upstream provider; this project does not bypass them.

## API
`GET /health`

`GET /v1/models`

`POST /v1/chat/completions` with an OpenAI-compatible request body.

For the MVP, configure providers and model IDs in `src/config/providers.ts`.
