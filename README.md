# Gigly

A freelance marketplace (Upwork/Fiverr-style): jobs, bidding, milestone contracts, escrow on a double-entry ledger, real-time chat, disputes, an admin panel and a REST API. Laravel 13, PHP 8.4, MySQL 8, Redis, Livewire 4, Tailwind 4.

![Landing page](docs/screenshots/landing.png)

## Quick start

Requires Docker with Compose.

```bash
docker compose up -d --build
```

The first start migrates, seeds demo data and builds the search index. Then open **http://localhost:8088**.

| Service | URL |
| --- | --- |
| Site | http://localhost:8088 |
| API docs (OpenAPI) | http://localhost:8088/docs/api |
| Mailpit (outgoing email) | http://localhost:8025 |
| MinIO console | http://localhost:9001 (`gigly` / `gigly-local-secret`) |
| Horizon, Pulse | `/horizon`, `/pulse` (sign in as admin) |
| Health check | http://localhost:8088/health |

Ports are configurable: `HTTP_PORT`, `REVERB_PUBLIC_PORT` (8081), `FORWARD_DB_PORT` (33061), `FORWARD_REDIS_PORT` (63790). Start over with `docker compose down -v`.

The compose file is for local use: it has default passwords and runs with `APP_ENV=local`.

## Demo accounts

Password for all: **`Password123!`**

| Role | Email |
| --- | --- |
| Admin | `admin@gigly.test` |
| Client | `client@gigly.test` |
| Freelancer | `freelancer@gigly.test` |

### Things to try
1. As the client, post a job; as the freelancer, bid on it; accept the bid.
2. Fund the milestone. If the wallet is short you are sent to the fake checkout.
3. Submit work as the freelancer (attach a file), then approve it, or open a dispute and resolve it as admin.
4. Open the same chat in two browsers.
5. Watch the ledger on `/wallet`, then run the reconciliation from `/admin`.

## Screenshots

| Job search | Contract workspace |
| --- | --- |
| ![Jobs](docs/screenshots/jobs.png) | ![Contract](docs/screenshots/contract-workspace.png) |
| **Wallet** | **Admin** |
| ![Wallet](docs/screenshots/wallet.png) | ![Admin](docs/screenshots/admin.png) |
| **Client dashboard** | **Mobile, dark mode** |
| ![Dashboard](docs/screenshots/dashboard-client.png) | <img src="docs/screenshots/mobile-dark.png" width="240" alt="Mobile dashboard in dark mode"> |

## Architecture

A modular monolith: domain code in `app/Domain/*` (Actions, Models, Enums, Events, Policies), thin HTTP and Livewire layers.

- **Money:** integer minor units; every movement is a balanced, immutable ledger transaction posted by one service, under row locks, with idempotency keys.
- **Events:** transactional outbox, idempotent consumers.
- **Workflows:** sagas for milestone funding and card refunds; state machines for jobs, bids, contracts, milestones, disputes, payouts.
- **Concurrency:** bid acceptance is protected by a Redis lock, a row lock and a unique index.

Details: [architecture](docs/ARCHITECTURE.md) · [decisions](docs/DECISIONS.md) · [security review](docs/SECURITY.md) · [performance](docs/PERFORMANCE.md) · [**known gaps**](docs/KNOWN_GAPS.md)

## Developing on the host

Needs PHP 8.4 (`pcntl`, `pdo_mysql`, `redis`), Composer and Node 22. The services still run in Docker.

```bash
docker compose up -d mysql redis meilisearch mailpit
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed && php artisan gigly:search-sync
php artisan serve            # plus: php artisan horizon, reverb:start --port=8081, schedule:work
```

## Testing

Tests use the `gigly_test` database and Redis from Docker.

```bash
vendor/bin/pest                                   # unit, feature, concurrency
vendor/bin/phpstan analyse --memory-limit=1G      # Larastan level 8
vendor/bin/pint --test
```

Concurrency tests fork real processes against MySQL. Line coverage on 2026-11-29: Wallet 98.0%, Contracts 93.1%, Bidding 94.5%, Payments 83.1%, overall 80.7%. Load tests: see [performance](docs/PERFORMANCE.md).

## API

`/api/v1`, JSON:API resources, Sanctum tokens with abilities, cursor pagination, RFC 7807 errors, rate limits per plan. Interactive docs at `/docs/api`; a snapshot is in [docs/openapi.json](docs/openapi.json).

```bash
TOKEN=$(curl -s http://localhost:8088/api/v1/tokens -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"freelancer@gigly.test","password":"Password123!","device_name":"cli","abilities":["jobs:read","wallet:read"]}' | sed 's/.*"token":"\([^"]*\)".*/\1/')
curl -g "http://localhost:8088/api/v1/jobs?page[size]=3&sort=budget_high" -H "Authorization: Bearer $TOKEN"
```

Every other POST needs an `Idempotency-Key` header. Money is in minor units.

Outgoing webhooks are signed `X-Gigly-Signature: t=<unix>,v1=<hex>`, where `v1 = HMAC-SHA256("<t>.<raw body>", secret)`.

## Operations

| Command | Purpose | Schedule |
| --- | --- | --- |
| `gigly:auto-release` | Release unreviewed milestones | every 10 min |
| `gigly:reconcile [--repair]` | Prove the ledger | nightly |
| `gigly:close-stale-jobs` | Close old or expired jobs | nightly |
| `gigly:publish-reviews` | Publish one-sided reviews after the window | daily |
| `gigly:search-sync` | Rebuild the search index | manual |
| `gigly:make-admin {email}` | Grant admin | manual |

**Stripe test mode:** set `PAYMENT_GATEWAY=stripe`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` and point a webhook at `/webhooks/stripe` (events: `checkout.session.*`, `refund.*`). Not yet verified against Stripe.
