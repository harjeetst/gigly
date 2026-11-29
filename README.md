# Gigly

A freelance marketplace (Upwork/Fiverr-style): jobs, bidding, milestone contracts, escrow on a double-entry ledger, real-time chat, disputes, an admin panel and a REST API. Laravel 13, PHP 8.4, MySQL 8, Redis, Livewire 4, Tailwind 4.

![Landing page](docs/screenshots/landing.png)

## Contents

[Features](#features) · [Tools and packages](#tools-and-packages) · [Start the project](#start-the-project) · [Stop the project](#stop-the-project) · [Everyday commands](#everyday-commands) · [Demo accounts](#demo-accounts) · [Database access](#database-access) · [Developing on the host](#developing-on-the-host) · [Troubleshooting](#troubleshooting) · [Testing](#testing) · [API](#api) · [Operations](#operations)

## Features

| Area | What you can do |
| --- | --- |
| Accounts | Register as client, freelancer or both; email verification; password reset; optional two-factor (authenticator app) with recovery codes; identity verification reviewed by an admin |
| Profiles | Freelancer: headline, rate, skills, portfolio, work history, availability, reviews. Client: company details and verification badge |
| Jobs | Draft, publish, pause, close, cancel; attachments; search with filters and sorting; saved jobs; invitations |
| Bidding | One bid per job with optional milestones; "connects" spent per bid and returned if the job is cancelled; shortlist, reject, accept |
| Contracts | Milestones: fund into escrow, submit work with files, request revision, approve; automatic release after client inactivity |
| Wallet | Top up, escrow, platform fee, refunds, withdrawals with admin approval; transaction history, six-month chart, CSV export; several currencies |
| Messaging | Live chat per job and contract with attachments, read receipts, typing and online indicators |
| Notifications | In-app and email, with per-event preferences |
| Reviews and disputes | Two-way blind reviews, job success score; disputes with evidence and admin decision (release, refund or split) |
| Admin | Users, identity review, job moderation, disputes, payouts, fee settings, revenue, dead-lettered webhooks, audit log, feature flags |
| Developers | REST API with tokens and OpenAPI docs; signed outgoing webhooks with retries and a delivery log |

What is missing or simulated is listed in [known gaps](docs/KNOWN_GAPS.md).

## Tools and packages

### Application (PHP)

| Package | What it does here |
| --- | --- |
| `laravel/framework` 13 | The application framework: routing, Eloquent, queues, scheduler, notifications, policies |
| `livewire/livewire` 4 | Interactive pages written in PHP and Blade; includes Alpine.js for small browser behaviour |
| `laravel/sanctum` | API tokens with abilities (`jobs:read`, `wallet:write`, ...) |
| `laravel/horizon` | Runs and monitors the Redis queues. Dashboard at `/horizon` |
| `laravel/reverb` | WebSocket server for chat and live notifications |
| `laravel/scout` + `meilisearch/meilisearch-php` | Job search through Meilisearch |
| `laravel/pennant` | Feature flags: `milestone-proposals` and `client-webhooks`, switched in the admin panel |
| `laravel/pulse` | Performance dashboard at `/pulse` |
| `laravel/telescope` | Request and query debugger. Local only and off by default |
| `laravel/octane` | Installed but **not used**: the app runs on PHP-FPM |
| `laravel/tinker` | Interactive PHP console |
| `spatie/laravel-permission` | The client, freelancer and admin roles |
| `stripe/stripe-php` | Stripe gateway (a fake gateway is the default) |
| `league/flysystem-aws-s3-v3` | File storage on S3 or MinIO |
| `pragmarx/google2fa` + `bacon/bacon-qr-code` | Two-factor codes and the QR code |
| `dedoc/scramble` | Generates the OpenAPI documentation at `/docs/api` |
| `sentry/sentry-laravel` | Error reporting; inactive until `SENTRY_LARAVEL_DSN` is set |

### Front end

| Tool | What it does here |
| --- | --- |
| Tailwind CSS 4 | Styling and the design tokens, including dark mode (`resources/css/app.css`) |
| Vite + `laravel-vite-plugin` | Builds CSS and JavaScript; downloads the Inter font at build time |
| `laravel-echo` + `pusher-js` | Browser side of the WebSocket connection (`resources/js/app.js`) |

### Quality and testing

| Tool | What it does here |
| --- | --- |
| Pest 5 (`pest-plugin-laravel`) | Unit, feature and multi-process concurrency tests |
| Larastan (PHPStan level 8) | Static analysis |
| Laravel Pint | Code formatting |
| Faker, Mockery, Collision | Demo and test data, test doubles, readable test errors |
| k6 | Load tests in `loadtest/` |
| GitHub Actions | CI workflow in `.github/workflows/ci.yml` (not run yet) |

Playwright and axe were used once for browser and accessibility checks. They are not part of the repository.

### Services (Docker Compose)

| Service | Role | Host port |
| --- | --- | --- |
| `nginx` | Web server | 8088 |
| `app` | PHP-FPM; migrates and seeds on start | none |
| `horizon` | Queue workers | none |
| `reverb` | WebSockets | 8081 |
| `scheduler` | Runs scheduled tasks | none |
| `mysql` (8.4) | Database | 33061 |
| `redis` (8) | Cache, sessions, queues, locks, rate limits | 63790 |
| `meilisearch` (1.15) | Search index | 7700 |
| `minio` | S3-compatible file storage | 9001 (console) |
| `mailpit` | Catches outgoing email | 8025 |

### Design patterns and where to find them

| Pattern | Location |
| --- | --- |
| Modules with Actions, Enums, Events, Policies | `app/Domain/*` |
| Double-entry ledger | `app/Domain/Wallet/Services/Ledger.php` |
| Transactional outbox | `app/Domain/Shared/Services/Outbox.php`, `Shared/Jobs/RelayOutbox.php` |
| Sagas | `Contracts/Sagas/MilestoneFundingSaga.php`, `Payments/Sagas/RefundSaga.php` |
| State machines | `*Status` enums with `Shared/Concerns/TransitionsState.php` |
| Gateway interface | `Payments/Contracts/PaymentGateway.php` |
| API idempotency | `app/Http/Middleware/Idempotent.php` |

## Start the project

### 1. Install Docker (first time only)

Docker Desktop works. On macOS without it, use Colima:

```bash
brew install colima docker docker-compose docker-buildx
```

Then make sure `~/.docker/config.json` contains this, so `docker compose` is found:

```json
{ "cliPluginsExtraDirs": ["/opt/homebrew/lib/docker/cli-plugins"] }
```

### 2. Start Docker

```bash
colima start --cpu 4 --memory 4 --disk 30    # Colima only; Docker Desktop: just open it
```

The size options matter when the virtual machine is first created. Later, `colima start` is enough.

### 3. Start Gigly

From the project folder:

```bash
docker compose up -d --build
```

The first run takes several minutes (images are downloaded and built). It then creates the database, loads demo data and builds the search index.

### 4. Check it is ready

```bash
docker compose ps                       # app should be "healthy"
curl http://localhost:8088/health       # {"status":"ok",...}
```

Open **http://localhost:8088**.

| Page | URL |
| --- | --- |
| Site | http://localhost:8088 |
| API documentation | http://localhost:8088/docs/api |
| Outgoing email (Mailpit) | http://localhost:8025 |
| File storage (MinIO) | http://localhost:9001 (`gigly` / `gigly-local-secret`) |
| Queues and performance | `/horizon`, `/pulse` (sign in as admin first) |

### Settings and `.env`

No `.env` file is needed. The containers run with `APP_DEBUG=false` and the Content-Security-Policy header on.

A `.env` file (used when [developing on the host](#developing-on-the-host)) does **not** change how the containers behave. To change a container setting, use its `DOCKER_` name, on the command line or in `.env`:

| Variable | Default |
| --- | --- |
| `DOCKER_APP_ENV` | `local` |
| `DOCKER_APP_DEBUG` | `false` |
| `DOCKER_APP_KEY` | generated on first start and kept in a Docker volume |
| `DOCKER_PAYMENT_GATEWAY` | `fake` |
| `DOCKER_STRIPE_SECRET`, `DOCKER_STRIPE_WEBHOOK_SECRET` | empty |
| `DOCKER_SENTRY_LARAVEL_DSN` | empty |
| `DOCKER_TELESCOPE_ENABLED` | `false` (if enabled, `/telescope` is open without login) |

```bash
DOCKER_APP_DEBUG=true docker compose up -d    # show detailed errors
```

Service credentials and ports (`DB_PASSWORD`, `MEILISEARCH_KEY`, `HTTP_PORT`, ...) are still read by name, because the host and the containers must agree on them.

Changing the app key makes previously encrypted data unreadable. Reset with `docker compose down -v`.

The compose file is for local use only: it has default passwords.

## Stop the project

| Command | Effect | Data |
| --- | --- | --- |
| `docker compose stop` | Stops the containers | kept |
| `docker compose down` | Stops and removes the containers | kept |
| `docker compose down -v` | Removes containers **and volumes** | **deleted**: database, files, search index |
| `colima stop` | Stops the virtual machine and frees its memory | kept |

To start again: `colima start` (Colima only), then `docker compose up -d`.

## Everyday commands

```bash
docker compose ps                              # status
docker compose logs -f app horizon             # follow logs
docker compose restart horizon                 # restart one service
docker compose up -d --build                   # apply code changes (code is baked into the image)
docker compose down -v && docker compose up -d # reset to fresh demo data (deletes everything)
```

Run artisan commands inside the container:

```bash
docker compose exec app php artisan tinker
docker compose exec app php artisan gigly:reconcile
```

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

## Database access

| Setting | Value |
| --- | --- |
| Host | `127.0.0.1` (not `localhost`, which would reach a locally installed MySQL) |
| Port | `33061` |
| Database | `gigly` (tests use `gigly_test`) |
| User / password | `gigly` / `gigly-local` |
| Root password | `root-local` |

```bash
docker compose exec mysql mysql -ugigly -pgigly-local gigly
```

`ledger_entries` and `ledger_transactions` reject updates and deletes by design.

## Developing on the host

Run PHP on your machine for instant code changes, with only the services in Docker. Needs PHP 8.4 (`pcntl`, `pdo_mysql`, `redis`), Composer and Node 22.

```bash
docker compose down                       # the full stack uses the same Reverb port
docker compose up -d mysql redis meilisearch mailpit
composer install && npm install && npm run build
if [ ! -f .env ]; then cp .env.example .env && php artisan key:generate; fi
php artisan migrate:fresh --seed          # wipes the gigly database, which Docker mode also uses
php artisan gigly:search-sync
```

Host mode uses the key in `.env`; the containers use their own. Data encrypted by one (payout destinations, identity documents, two-factor secrets) cannot be read by the other. Either set `DOCKER_APP_KEY` to your `APP_KEY`, or reset with `docker compose down -v` when switching back.

Then run each in its own terminal:

```bash
php artisan serve                # http://localhost:8000
php artisan horizon              # queues: notifications, webhooks, file scans
php artisan schedule:work        # scheduled tasks
php artisan reverb:start --port=8081
npm run dev                      # rebuild assets on change
```

Stop each with `Ctrl+C`, then `docker compose stop`.

With the example settings, email goes to the log, files to local disk, and live chat is off. To turn live chat on, set `BROADCAST_CONNECTION=reverb` in `.env`. To use Telescope at `/telescope`, set `TELESCOPE_ENABLED=true`; it is open without login in the local environment.

## Troubleshooting

| Problem | What to do |
| --- | --- |
| `Cannot connect to the Docker daemon` | Start it: `colima start`, or open Docker Desktop |
| Port already in use, or another site's 404 page | Choose other ports: `HTTP_PORT=8090 docker compose up -d`. Also `REVERB_PUBLIC_PORT`, `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT`, `FORWARD_MEILI_PORT`, `FORWARD_MAILPIT_PORT`, `FORWARD_MINIO_CONSOLE_PORT` |
| `app` never becomes healthy | `docker compose logs app` |
| Search returns nothing | `docker compose exec app php artisan gigly:search-sync` |
| Code change has no effect | `docker compose up -d --build` |
| Emails, notifications or file scans not happening | `docker compose logs horizon` |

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

**Stripe test mode:** set `PAYMENT_GATEWAY=stripe`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` (in Docker, prefix each with `DOCKER_`) and point a webhook at `/webhooks/stripe` (events: `checkout.session.*`, `refund.*`). Not yet verified against Stripe.
