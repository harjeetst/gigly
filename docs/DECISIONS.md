# Decisions and trade-offs

| # | Decision | Why | Trade-off |
| - | --- | --- | --- |
| 1 | Product name is Gigly (the brief also says "GigHub"). | Owner's stated project name. | — |
| 2 | PHP 8.4 in Docker and CI (`composer.json` still allows ^8.3). | Matches the development machine. | 8.3 is not exercised in CI. |
| 3 | The job posting model is `JobPost` (`job_posts`). | `jobs` is Laravel's queue table and `Job` collides with queue terminology. The API path is still `/jobs`. | Slight naming mismatch. |
| 4 | MinIO from `cgr.dev/chainguard/minio`; bucket created by `gigly:storage-init`. | MinIO stopped publishing official Docker images. | Third-party build. |
| 5 | Docker images bake the code in (no bind mount) and keep dev dependencies. | Reliable, fast `docker compose up` on macOS; demo seeding needs Faker. | Rebuild after code changes; image is not production-slim. |
| 6 | `APP_KEY` is generated on first boot into a volume. | No secret committed to the repository. | Removing the volume invalidates encrypted data (the database should be removed with it). |
