# Gigly — Architecture

## 1. Overview

A modular monolith on Laravel 13. One deployable, one database, strict internal modules.

```
HTTP (controllers, Livewire, API)  ──►  Domain Actions  ──►  Models / DB (MySQL)
                                             │
                                             ├─► Outbox (same DB transaction)
                                             │        └─► relay ─► events ─► queued listeners
                                             └─► Gateways (Payment, KYC, VirusScanner)  ← interfaces
Redis: cache, queues (Horizon), locks, rate limits    Meilisearch: job search    Reverb: websockets
```

## 2. Module boundaries (`app/Domain/*`)

| Module | Owns | May depend on |
| --- | --- | --- |
| Shared | Money, state machine trait, outbox, idempotency, audit, files, settings | — |
| Identity | users, roles, profiles, 2FA, KYC | Shared |
| Jobs | job posts, categories, skills, search, saved jobs, invitations | Shared, Identity |
| Wallet | wallets, ledger accounts/transactions/entries, payouts, reconciliation | Shared, Identity |
| Payments | gateway interface, payments, webhooks | Shared, Wallet |
| Bidding | bids, connects | Shared, Identity, Jobs |
| Contracts | contracts, milestones, submissions, sagas | Shared, Bidding, Jobs, Wallet, Payments |
| Messaging | conversations, messages | Shared, Identity |
| Notifications | notifications, preferences, event subscribers | all (listens to events) |
| Reviews | reviews, reputation | Shared, Contracts |
| Disputes | disputes, evidence, resolution | Shared, Contracts, Wallet |
| Webhooks | outgoing client webhooks | Shared (listens to events) |

The "may depend on" column is the intent; it is a convention checked in review, not enforced by a tool. In practice `Bidding\AcceptBid` calls `Contracts\CreateContract`, the Contracts saga defines `TopUpRequester` for Payments to implement, and Wallet defines `PayoutSender` and `ExternalTotals` for the same reason.

Rules: only the Wallet module writes ledger tables (through `Ledger::post`). Controllers and Livewire components authorize, validate and call one Action. Cross-module side effects go through domain events.

Layout inside a module: `Models/ Actions/ Data/ Enums/ Events/ Policies/ Jobs/`.

## 3. Data model

```mermaid
erDiagram
  users ||--o| freelancer_profiles : has
  users ||--o| client_profiles : has
  users ||--|| wallets : has
  users ||--o{ kyc_verifications : submits
  freelancer_profiles ||--o{ portfolio_items : has
  freelancer_profiles ||--o{ work_experiences : has
  users }o--o{ skills : "freelancer skills"
  categories ||--o{ job_posts : groups
  users ||--o{ job_posts : posts
  job_posts }o--o{ skills : requires
  job_posts ||--o{ bids : receives
  users ||--o{ bids : submits
  job_posts ||--o| contracts : "results in"
  bids ||--o| contracts : accepted
  contracts ||--o{ milestones : has
  milestones ||--o{ milestone_submissions : has
  milestones ||--o{ disputes : "may raise"
  contracts ||--o{ reviews : has
  wallets ||--o{ ledger_accounts : owns
  ledger_transactions ||--|{ ledger_entries : contains
  ledger_accounts ||--o{ ledger_entries : records
  wallets ||--o{ payout_requests : requests
  users ||--o{ payments : makes
  conversations ||--o{ messages : contains
  users ||--o{ webhook_endpoints : registers
  webhook_endpoints ||--o{ webhook_deliveries : logs
```

Supporting tables: `files` (polymorphic attachments), `outbox_messages`, `processed_events`, `idempotency_keys`, `sagas`, `gateway_events`, `gateway_dead_letters`, `audit_logs`, `settings`, `connect_transactions`, `notification_preferences`.

## 4. Ledger design

**Sign convention:** `amount` is a signed integer in minor units. Positive is a credit (raises the account's balance), negative is a debit. Every transaction sums to zero per currency.

| Account type | Owner | May go negative | Meaning |
| --- | --- | --- | --- |
| `available` | user | no | spendable / withdrawable |
| `escrow` | client | no | held against funded milestones |
| `payout_pending` | user | no | withdrawal awaiting admin approval |
| `platform_fees` | system | no | platform revenue |
| `gateway_clearing` | system | **yes** | mirror of money held at the gateway (its negation) |

Accounts are unique per (owner, type, currency). `ledger_accounts.balance` is a cache written only by `Ledger::post`, in the same transaction as the entries, and verified by reconciliation. `ledger_entries` and `ledger_transactions` are append-only (model guards and MySQL triggers).

**Posting algorithm:** open transaction → lock affected accounts `FOR UPDATE` in id order (deadlock avoidance) → return the existing transaction if the idempotency key was already used → reject if a protected account would go negative → insert transaction and entries → update cached balances.

### Example entries (USD, 10% fee)

| Flow | Entries |
| --- | --- |
| Top-up $1,000 | gateway_clearing −100000 · client.available +100000 |
| Fund milestone $500 | client.available −50000 · client.escrow +50000 |
| Release | client.escrow −50000 · freelancer.available +45000 · platform_fees +5000 |
| Refund escrow | client.escrow −50000 · client.available +50000 |
| Refund to card | client.available −x · gateway_clearing +x |
| Withdrawal requested | user.available −x · user.payout_pending +x |
| Withdrawal approved | user.payout_pending −x · gateway_clearing +x |
| Withdrawal rejected | user.payout_pending −x · user.available +x |
| Dispute split 60/40 | client.escrow −50000 · freelancer.available +27000 · platform_fees +3000 · client.available +20000 |

Fees are deducted from the freelancer's share, computed in basis points and rounded down.

**Reconciliation** proves: (1) each transaction sums to zero; (2) each cached balance equals the sum of its entries; (3) all balances per currency sum to zero; (4) `gateway_clearing` equals −(succeeded payments − refunds − paid payouts).

## 5. State machines

```mermaid
stateDiagram-v2
  [*] --> pending_funding
  pending_funding --> active: first milestone funded
  active --> in_review: work submitted
  in_review --> active: revision requested / approved with work left
  active --> completed: all milestones settled
  in_review --> completed: last milestone approved
  active --> disputed
  in_review --> disputed
  disputed --> active
  disputed --> in_review: other work awaiting review
  disputed --> completed
  disputed --> cancelled
  pending_funding --> cancelled
  active --> cancelled: nothing held in escrow
```

```mermaid
stateDiagram-v2
  [*] --> pending
  pending --> funded: escrow hold
  pending --> cancelled
  funded --> submitted
  submitted --> revision_requested
  revision_requested --> submitted
  submitted --> released: approval or auto-release
  funded --> refunded
  funded --> disputed
  submitted --> disputed
  revision_requested --> disputed
  disputed --> released
  disputed --> refunded
  disputed --> split
```

## 6. Consistency and concurrency

- **Bid acceptance:** Redis lock per job → DB transaction → `SELECT … FOR UPDATE` on the job → `contracts.job_post_id` unique as the final backstop.
- **Job editing:** optimistic locking with `lock_version`.
- **Events:** transactional outbox; a unique relay job publishes with `FOR UPDATE SKIP LOCKED`; delivery is at-least-once, listeners deduplicate via `processed_events`.
- **Sagas:** milestone funding (top up if short → hold escrow → activate) and card refund (release escrow → refund at gateway → mark; compensates by leaving the money in the wallet).
- **Idempotency:** unique keys on ledger transactions and gateway events; `Idempotency-Key` header on API POSTs.

## 7. Caching

Redis, tagged. Categories, skills and landing statistics use `Cache::flexible` (stale-while-revalidate with a refresh lock) for stampede protection and are invalidated explicitly by model events. Money is never cached.

## 8. API surface (v1, `/api/v1`)

| Method and path | Ability |
| --- | --- |
| POST `/tokens`, DELETE `/tokens/current` | — |
| GET `/me` | — |
| GET `/jobs`, GET `/jobs/{id}` | `jobs:read` |
| POST `/jobs`, PATCH `/jobs/{id}`, POST `/jobs/{id}/publish` | `jobs:write` |
| GET `/jobs/{id}/bids`, GET `/bids` | `bids:read` |
| POST `/jobs/{id}/bids`, DELETE `/bids/{id}`, POST `/bids/{id}/accept` | `bids:write` |
| GET `/contracts`, GET `/contracts/{id}` | `contracts:read` |
| POST `/milestones/{id}/fund|submit|approve` | `contracts:write` |
| GET `/wallet`, GET `/wallet/transactions` | `wallet:read` |
| POST `/wallet/top-ups`, POST `/wallet/payouts` | `wallet:write` |
| GET/POST `/conversations/{id}/messages` | `messages:read` / `messages:write` |
| GET/POST/DELETE `/webhook-endpoints`, GET `/webhook-endpoints/{id}/deliveries` | `webhooks:manage` |

JSON:API resources, cursor pagination, RFC 7807 errors, per-plan rate limits. Gateway webhooks: `POST /webhooks/{gateway}`.

## 9. Phase plan

0. Docker, CI, tooling, skeleton · 1. Auth, roles, profiles · 2. Jobs and search · 3. Wallet and ledger · 4. Bidding, contracts, milestones · 5. Payments and webhooks · 6. Messaging and notifications · 7. Reviews and disputes · 8. Admin · 9. API and outgoing webhooks · 10. UI polish, load tests, security review, README

Each phase ends with migrations, tests, Pint, Larastan and a commit.
