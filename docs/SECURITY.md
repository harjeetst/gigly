# Security review (OWASP Top 10, 2021)

A self-review by the author, not an independent audit or penetration test.

| Risk | Controls | Remaining |
| --- | --- | --- |
| A01 Access control | Policies on jobs, bids, contracts, conversations, disputes; Livewire ids are `#[Locked]` and re-authorised on each action; nested ids are scoped to their parent; admin components re-check the role on every request; signed, authorised file downloads | Sequential ids are visible in URLs |
| A02 Cryptography | Bcrypt passwords; 2FA secret, recovery codes, KYC numbers, payout destinations and webhook secrets encrypted | No key rotation procedure |
| A03 Injection | Eloquent bindings; Meilisearch filters built from integers and allow-lists; `LIKE` escaping; Blade escaping | — |
| A04 Insecure design | Double-entry ledger, idempotency, row locks, state machines, blind reviews, admins cannot judge their own disputes | Connects and reviews can still be gamed with multiple accounts |
| A05 Misconfiguration | Security headers and CSP; Horizon and Pulse admin-only in every environment; fake gateway refuses to boot in production; demo seeding skipped in production | CSP allows `unsafe-inline`/`unsafe-eval` (Alpine). Compose uses local default passwords: change them before exposing it |
| A06 Vulnerable components | `composer audit` and `npm audit`: no known advisories on 2026-11-29 | Not enforced in CI |
| A07 Authentication | Rate limits per IP and per account, TOTP 2FA with replay protection, session regeneration, other sessions and API tokens revoked on password change, no account enumeration on reset | 2FA is optional, including for admins; no passkeys |
| A08 Integrity | Webhook signatures verified; ledger immutable by trigger; unknown outbox event classes refused | — |
| A09 Logging | JSON logs with request ids, append-only audit log, Sentry hook | Audit log immutability is enforced in the model only; no alert routing configured |
| A10 SSRF | Webhook URLs must be HTTPS and resolve to public addresses; connection pinned to the vetted IP; redirects disabled | IPv4 only |

Also: CSRF on all web forms (webhook path excluded, authenticated by signature); uploads validated by type and size, stored under random names, scanned before download. **The scanner is a stub** (see KNOWN_GAPS).
