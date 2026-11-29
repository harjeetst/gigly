# Performance notes

## Environment of these results
MacBook (8 cores, 8 GB), Colima VM with 4 CPUs and 4 GB, the whole stack in Docker (PHP-FPM, 12 workers max), demo data (220 jobs, 655 bids), k6 on the host. They show the stack behaves under light concurrency. **They are not capacity figures**: load generator and server shared one laptop, runs lasted 30 s, and the data set is small.

## Running them
```bash
docker compose up -d
docker compose exec -T app php artisan gigly:loadtest-setup --users=50 | tail -1 > loadtest/data.json
cd loadtest && k6 run browse-jobs.js && k6 run place-bid.js && k6 run wallet-transfer.js
```
`data.json` holds live tokens and is git-ignored. Setup refuses to run in production.

## Results (20 virtual users, 30 s, 2026-11-29)

| Script | Requests | Rate | Median | p95 | Failed |
| --- | --- | --- | --- | --- | --- |
| browse-jobs (API + web page) | 1,092 | 35/s | 38 ms | 286 ms (API 449, web 263) | 0 |
| place-bid | 580 | 19/s | 39 ms | 95 ms | 0 |
| wallet-transfer (payout + retry, 10 shared wallets) | 1,120 | 37/s | 38 ms | 85 ms | 0 |

Request rates are bounded by the 1 s think time, not by the server. Every retried payout returned the original record, and `gigly:reconcile` reported no discrepancies afterwards.

## Index verification (`EXPLAIN`)

| Query | Index used |
| --- | --- |
| Browse newest | `job_posts (status, published_at, id)`, backward scan |
| Browse by category | `job_posts (status, category_id, published_at)` |
| Browse by budget | `job_posts (status, budget_max_minor, id)` |
| Bids on a job | `bids (job_post_id, freelancer_id)` unique |
| Wallet statement | `ledger_entries (ledger_account_id, id)` |
| Ledger account lock | `ledger_accounts (owner_key, type, currency)`, `const` |
| Auto-release scan | `milestones (status, auto_release_at)`, covering range |
| Outbox relay | `outbox_messages (published_at, id)` range |

- "My bids" originally needed a filesort; `bids (freelancer_id, id)` was added.
- "My contracts" (`client_id = ? OR freelancer_id = ?`) scans the table at demo size (30 rows). Both columns are indexed for an index merge, which has **not** been verified at volume.

## Known limits
- Platform fee and clearing accounts are single rows per currency, so every release and top-up serialises on them. Split them into several sub-accounts if posting throughput becomes the bottleneck.
- Relevance-sorted search pages by offset; other sorts use keyset cursors.
- Octane is installed but the application has not been run or load-tested under it.
