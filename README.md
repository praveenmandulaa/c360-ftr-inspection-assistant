# C360 FTR Inspection Assistant
**Candidate:** Praveen Kumar Mandula | Sobha Constructions technical assignment | December 2026

A local evaluation application for first-time-right inspections, AI-assisted non-conformance report (NCR) drafting, human approval and asynchronous weekly PDF reports. Laravel owns authorization and validation; AI cannot determine the inspection result or create an NCR directly.

## Quick start
Requirements: Windows PowerShell, Docker Desktop with Linux containers and Compose, x86-64, internet for initial image builds, approximately 4–5 GB Docker memory on an 8 GB host (close other applications), and adequate disk space. From repository root:

```powershell
powershell -ExecutionPolicy Bypass -File .\start-final.ps1
```
The script generates `.env.final` once with local secrets and builds/starts the stack. Open http://localhost:8080. Demo accounts: `QC001` (QC engineer) and `QA001` (QA manager), both password `demo123`. Microsoft login is a stub. Use only locally.

```powershell
docker compose --env-file .env.final -f compose.final.yml ps -a
docker compose --env-file .env.final -f compose.final.yml stop
docker compose --env-file .env.final -f compose.final.yml up -d
```
The init service should exit 0; the other seven services should run. Use `up -d --build` after source changes. Never use `down -v` for normal shutdown: it deletes data. SQL, Redis and blob volumes persist. The initialization script waits for the application database, migrates and runs demo seeders. Seeders are intended for demo use and re-grant demo users access to projects; do not use them in production.

On other operating systems copy `.env.final.example` to `.env.final`, fill unique random secrets (32-byte base64 values; APP_KEY has `base64:` prefix; SQL password must meet complexity requirements), then run the Compose build command. Do not commit the generated file. The tested startup command uses `compose.final.yml`, not the earlier infrastructure-only `docker-compose.yml`.

## Demonstration
Select inspection week 2026-W49. Triage INS-24-1031, inspect validation and trace, then accept the valid draft as QC. INS-24-1032 remains PASS and cannot raise an NCR. INS-24-1033 through 1037 demonstrate rejection/manual review (injection, category, citation, severity, malformed JSON). Generate an all-project report, poll progress and download the PDF. QA can see authorized report history and retry failed jobs. AI usage defaults to current UTC execution week, independent of inspection week. Mock calls consume no real tokens.

## Claude configuration
Default `AI_PROVIDER=mock` is deterministic and requires no external credentials. To enable the implemented Claude adapter, set `AI_PROVIDER=claude`, `ANTHROPIC_API_KEY` and `CLAUDE_MODEL` (model available to your account) in `.env.final`, then run `docker compose --env-file .env.final -f compose.final.yml up -d ai`. Charges may apply. Never share keys. Live Claude has not been verified because credentials were unavailable; mock tests do not prove live tool calling. See the acceptance record.

## Tests
Use a disposable demo environment, not valuable data; inspect `backend/phpunit.xml` before running tests. Do not run destructive migration commands. From root:

```powershell
docker compose --env-file .env.final -f compose.final.yml exec api php artisan test --filter="FtrAuthTest|FtrInspectionTest|NcrValidatorTest|Phase9Test"
docker compose --env-file .env.final -f compose.final.yml exec ai python -m pytest -v -p no:cacheprovider
powershell -ExecutionPolicy Bypass -File .\tests\concurrent-reports.ps1 -BaseUrl "http://localhost:8080/api"
```
Recorded: 13 PHP tests / 58 assertions, 9 Python tests, zero failures; one Python dependency warning. Concurrent clients returned 202 and 200 with the same job ID.

### Reproduce benchmark
```powershell
docker compose --env-file .env.final -f compose.final.yml stop
powershell -ExecutionPolicy Bypass -File .\tests\performance-report.ps1
# Save output and PDF before cleanup.
powershell -ExecutionPolicy Bypass -File .\tests\performance-report.ps1 -Cleanup
docker compose --env-file .env.final -f compose.final.yml up -d
```
Benchmark uses separate `c360-benchmark` volumes and port 8081; cleanup deletes only that environment. Do not run both stacks on a low-memory host. Recorded 5,000 rows / 40 projects, 6.68 s submission-to-observed-completion, 3.068 s worker, 34 MiB PHP peak allocator memory, 761,668-byte PDF, one attempt. See [benchmark](docs/PERFORMANCE.md).

## Documentation
- [Technical design](docs/DESIGN.md) and [architecture](docs/ARCHITECTURE.md)
- [API contract](docs/API.md)
- [Acceptance evidence](docs/ACCEPTANCE.md)
- [Performance benchmark](docs/PERFORMANCE.md)
- [AI assistance disclosure](docs/AI-ASSISTANCE.md)
- [Submission checklist](docs/SUBMISSION.md)

## Troubleshooting and limitations
If init fails, inspect `docker compose --env-file .env.final -f compose.final.yml logs --tail=100 init` and SQL Server logs. Do not delete volumes. AI root URL is not a health endpoint; use `/health` within the AI service. For zero AI usage, select execution week (UTC), not inspection week. Local HTTP, demo credentials, SA database access and trusted local SQL certificates are not production security. Kubernetes manifests are illustrative only. Live Claude, forced crash recovery, production load, and multi-worker stress tests remain unverified.
