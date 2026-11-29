# Gigly

A freelance marketplace (Upwork/Fiverr-style) built with Laravel and MySQL.

> **Status:** planning. No application code exists yet, so there is nothing to install or run. The features below describe what is planned.

## Planned features

- **Accounts:** client, freelancer and admin roles, email verification, 2FA, optional passkeys, profiles and KYC
- **Jobs:** posting, drafts, search and filters, saved jobs, invitations
- **Bidding:** one bid per job, connects, shortlisting and acceptance
- **Contracts:** milestones, deliverables, approvals and automatic release
- **Wallet:** double-entry ledger, escrow, platform fees, refunds, payouts, reconciliation
- **Payments:** Stripe (test mode) behind a gateway interface, with a fake gateway for local development
- **Messaging:** real-time chat and notifications
- **Trust:** two-way reviews and dispute resolution
- **Admin:** moderation, KYC, disputes, payouts, fees, revenue, audit log, feature flags
- **API:** versioned REST API with OpenAPI docs and outgoing webhooks

## Planned stack

| Area | Technology |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+ |
| Data | MySQL 8, Redis |
| Frontend | Blade, Livewire, Alpine.js, Tailwind CSS v4 |
| Services | Horizon, Reverb, Scout + Meilisearch, Sanctum |
| Quality | Pest, Larastan (level 8+), Pint, GitHub Actions |
| Local environment | Docker Compose, MinIO, Mailpit |

## Roadmap

- [ ] Architecture plan
- [ ] Phase 0: Docker, CI, tooling, project skeleton
- [ ] Phase 1: Auth, roles, profiles
- [ ] Phase 2: Jobs and search
- [ ] Phase 3: Wallet and ledger
- [ ] Phase 4: Bidding, contracts, milestones
- [ ] Phase 5: Payments and webhooks
- [ ] Phase 6: Messaging and notifications
- [ ] Phase 7: Reviews and disputes
- [ ] Phase 8: Admin panel
- [ ] Phase 9: REST API, docs, outgoing webhooks
- [ ] Phase 10: UI polish, load tests, security review, documentation

Setup instructions, demo credentials, architecture, testing, API documentation and screenshots will be added as the corresponding parts are built.
