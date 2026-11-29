# Decisions and trade-offs

| # | Decision | Why | Trade-off |
| - | --- | --- | --- |
| 1 | Product name is Gigly (the brief also says "GigHub"). | Owner's stated project name. | — |
| 2 | PHP 8.4 in Docker and CI (`composer.json` still allows ^8.3). | Matches the development machine. | 8.3 is not exercised in CI. |
| 3 | The job posting model is `JobPost` (`job_posts`). | `jobs` is Laravel's queue table and `Job` collides with queue terminology. The API path is still `/jobs`. | Slight naming mismatch. |
| 4 | MinIO from `cgr.dev/chainguard/minio`; bucket created by `gigly:storage-init`. | MinIO stopped publishing official Docker images. | Third-party build. |
| 5 | Docker images bake the code in (no bind mount) and keep dev dependencies. | Reliable, fast `docker compose up` on macOS; demo seeding needs Faker. | Rebuild after code changes; image is not production-slim. |
| 6 | `APP_KEY` is generated on first boot into a volume. | No secret committed to the repository. | Removing the volume invalidates encrypted data (the database should be removed with it). |
| 7 | Signed integer ledger amounts; positive is credit. Cached balances live on `ledger_accounts`. | One column, sums to zero, easy to prove. | Differs from separate debit/credit columns. |
| 8 | `owner_key` string identifies the account owner. | A nullable user id cannot enforce uniqueness for system accounts. | Redundant with `wallet_id`. |
| 9 | Idempotency by unique key plus a fingerprint of the entries. | Replays are free; reuse with different amounts is rejected. | — |
| 10 | Accounts are provisioned before the posting transaction. | A concurrency test showed first-time creation under locks failing. | Empty accounts may remain after a failed post. |
| 11 | Platform fee is taken from the freelancer, rounded down, and snapshotted on the contract. | No lost cents; agreed terms never change. | Rounding favours the freelancer by under one cent. |
| 12 | Withdrawals reserve funds into `payout_pending` at request time. | Money under review cannot be spent. | — |
| 13 | Payments and bidding/contracts were built together (phases 4–5). | The funding saga needs the gateway. | One combined commit. |
| 14 | One conversation per job and freelancer, continuing into the contract. | Context is not split. | No separate thread per milestone. |
| 15 | Downloads use app-signed URLs and stream through the app after a policy check. | Authorization on every download; no public object storage. | App servers carry file traffic (not S3 presigned URLs). |
| 16 | Livewire temporary uploads stay on local disk. | With S3 as default the browser would need to reach MinIO directly. | Multi-server setups need shared temporary storage. |
| 17 | Sorted search uses keyset cursors; relevance uses offset cursors. Database fallback if Meilisearch fails. | Relevance has no stable sort key. | Deep relevance pages can shift. |
| 18 | Withdrawing a bid returns no connects and blocks rebidding. | "One bid per job" and anti-abuse. | Less forgiving. |
| 19 | The freelancer may cancel and refund escrow; the client may cancel only when escrow is empty. | Protects the side that has done work. | Clients must dispute instead. |
| 20 | Domain events go through a transactional outbox; consumers deduplicate. | No lost or phantom events. | At-least-once, slight delay. |
| 21 | Refunds from outside the app that exceed the wallet balance are dead-lettered. | Never drive a wallet negative silently. | Needs a human. |
| 22 | Web port 8088 (not 8080) and MySQL 33061. | Both defaults collided with services on the development machine. | Non-standard ports. |
| 23 | Controllers and Livewire call domain actions; no repository layer. | Eloquent is the persistence abstraction. | Domain depends on Eloquent. |
| 24 | The assistant stopped committing after phase 7. | Owner's instruction: they handle git. | Phases 8–10 are uncommitted. |
| 25 | Compose reads app behaviour settings only from `DOCKER_*` variables, and `config/app.php` falls back to the key file in the storage volume. | Host `.env` values (debug mode, key) leaked into containers, and `exec` commands had no key. | A second set of variable names; config reads a file. |
