# Chatbot backend

Laravel app for a storefront chatbot. The public endpoint is unauthenticated. Product identity comes from the page URL as a handle, and the app never fetches that URL.

This tree currently has the URL parser and the public chat guards. It does not call a model yet. The reply is a fixed sentence so the limits can be tested before an agent is connected.

## Requirements

- PHP 8.3 or newer (developed on 8.4)
- Composer

## Setup

From `backend/`:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

On macOS or Linux, use `cp .env.example .env` instead of `copy`.

`.env` holds the application key and stays out of git. `.env.example` has empty secrets and fail-closed chat settings.

## Public chat

`POST /api/public/chat`

JSON body:

| Field | Required | Rules |
| --- | --- | --- |
| `session_id` | yes | 16–64 characters: letters, digits, `_`, `-` |
| `message` | yes | 1–2000 characters. Null bytes and other control characters are rejected. Newlines are allowed. |
| `page_url` | no | HTTPS URL on an allowlisted storefront host. See below. |
| `product_name` | no | Up to 120 characters. `<`, `>`, and control characters are rejected. |

Example:

```json
{
  "session_id": "session-id-000001",
  "message": "Which size should I order?",
  "page_url": "https://shop.example.com/products/cool-hat",
  "product_name": "Cool Hat"
}
```

A successful response is `{"message":"Thanks. I can help with products on this store."}`. The body does not echo the visitor message, the product name, or the page URL. Query strings and fragments on `page_url` are discarded during parsing.

Other responses use a generic `message` and do not include the URL, parser reason codes, or exception text:

| Status | When |
| --- | --- |
| 503 | Kill switch is off. Body: `The assistant is unavailable.` |
| 429 | IP limit, session limit, or daily cost cap. Body: `Too many requests.` |
| 413 | Body larger than `PUBLIC_CHAT_MAX_BODY_BYTES`, or `Content-Length` claims it is. |
| 422 | The JSON failed validation. |
| 415 | The request is not JSON. |
| 500 | An unexpected error. |

Send `Content-Type: application/json`. Browsers must call from an origin listed in `PUBLIC_CHAT_ALLOWED_ORIGINS`.

## Storefront URL

`STOREFRONT_ALLOWED_HOSTS` is a comma-separated list of hostnames. The match is exact. `www.shop.example.com` is not `shop.example.com`.

A URL is accepted only when all of these hold:

- Scheme is `https`, with no userinfo and no explicit port.
- Host is a public DNS name on the allowlist. IP addresses, `localhost`, `.local`, `.internal`, and metadata hostnames are rejected even if they are listed.
- Path contains `/products/{handle}`, optionally after locale or collection segments. The handle is lowercase letters, digits, and hyphens, at most 255 characters.

`https://shop.example.com/collections/summer/products/Cool-Hat?q=ignore` becomes host `shop.example.com` and handle `cool-hat`.

An empty allowlist rejects every URL. The parser does not perform HTTP, DNS, or file access.

## Controls

Defaults in `.env.example` leave the bot off and the daily cap at zero. A copied example cannot serve traffic until you change both.

| Variable | Default | Effect |
| --- | --- | --- |
| `PUBLIC_CHAT_ENABLED` | `false` | Master switch. Only the boolean `true` turns the bot on. |
| `PUBLIC_CHAT_DAILY_COST_CAP` | `0` | UTC daily budget in abstract units. `0` rejects every request. |
| `PUBLIC_CHAT_PER_REQUEST_COST_CEILING` | `1` | Units reserved before a reply is generated. |
| `PUBLIC_CHAT_MAX_OUTPUT_TOKENS` | `256` | Reply is cut at 4 characters per token. `0` returns an empty reply. |
| `PUBLIC_CHAT_RATE_LIMIT_PER_MINUTE_IP` | `20` | Per socket address. `X-Forwarded-For` is not trusted. |
| `PUBLIC_CHAT_RATE_LIMIT_PER_MINUTE_SESSION` | `30` | Per `session_id`. |
| `PUBLIC_CHAT_MAX_BODY_BYTES` | `8192` | Maximum request body. |
| `PUBLIC_CHAT_MAX_MESSAGE_CHARS` | `2000` | Maximum `message` length. |
| `PUBLIC_CHAT_ALLOWED_ORIGINS` | empty | Comma-separated `https://host` values. `*`, paths, ports, and `http` are dropped. Credentials are not allowed. |
| `STOREFRONT_ALLOWED_HOSTS` | empty | Hosts whose product URLs may be parsed. |

Responses on `/api/public/*` set `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`, and `Cache-Control: no-store, private`. HTTPS responses also set HSTS.

Turn the bot off in an emergency by setting `PUBLIC_CHAT_ENABLED=false` and reloading config (`php artisan config:clear` if config is cached).

## Tests

```bash
php artisan test
```

Pest covers URL rejection, CORS, the kill switch, both rate limits, body size, the output cap, the daily cap, and generic errors. `phpunit.xml` enables the bot and raises the cap so the suite can reach the handler. Those values are for tests only.

## Not in this tree yet

- The model-backed public agent and Shopify product lookup
- The authenticated portal agent
- The Nuxt widget
- Black-box suites and the separate security runner
- CI, PHPStan, and Semgrep

Do not point this app at production, or at Shopify, until those pieces and a real allowlist are in place. Use staging hosts and fake customer data.
