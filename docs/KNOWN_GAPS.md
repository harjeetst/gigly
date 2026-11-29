# Known gaps

Things that are missing, simulated or unverified.

## Not implemented
- **Passkeys** and **web push** (both optional in the brief).
- **Real payouts.** Stripe payouts need Connect onboarding. With the Stripe gateway an approved payout is only recorded (`manual_{id}`) and must be paid by bank transfer.
- **Hourly time tracking.** Hourly jobs are paid through the same milestones as fixed-price ones.
- **UI for API tokens and webhook endpoints.** Both are managed through the API.
- **API coverage** stops short of the web UI: no job pause/close/cancel, bid edit/shortlist/reject, revision requests, disputes, reviews or file uploads.
- **Admin management of categories and skills** (seeded only), and admin access to dispute-related chat messages.
- **Translations.** Strings go through `__()`, but only English exists and date formats are not localised.

## Simulated
- **Virus scanning** only recognises the EICAR test string. Bind a real scanner to `VirusScanner` before accepting uploads from the public.
- **KYC** uses a fake provider with manual admin review.
- **Fake payment gateway** is the default outside production.

## Not verified
- **Stripe** against the live test API: no keys were available. Signature verification and event mapping are unit tested with locally signed payloads.
- **GitHub Actions** workflow has not run (nothing was pushed).
- **Sentry** and the **database read replica** configuration.
- **Octane**: installed, never run.
- **Load**: light 30-second runs on a laptop only.
- **Accessibility**: an automated axe scan (WCAG 2 A/AA rules) of 17 pages in both themes reports no violations; no manual screen-reader or keyboard audit.

## Weaker than the brief
- **Reconciliation** compares the ledger with the gateway events and payouts recorded here, not with Stripe's balance API.
- **Mismatch alerting** is a critical log entry and an audit record; no email or chat notification is wired.
- **Skeleton loaders** are on job browsing only; **optimistic UI** on saving a job only.
- **Revenue dashboard** shows the default currency only.
- **Pulse** server metrics need `php artisan pulse:check`, which the compose file does not run.
- Outbox messages that fail 10 times stay in the table with their error and need manual attention.
- The Docker image includes development dependencies and is not hardened for production.
