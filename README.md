# C360 FTR Inspection Assistant
Candidate: Praveen Kumar Mandula. Technical assignment demo, not a production deployment.

## Start on Windows
Prerequisites: Docker Desktop Linux containers, Compose, x86-64, sufficient disk and RAM (at least 4 GB allocated to Docker, preferably 6 GB). From repository root run `powershell -ExecutionPolicy Bypass -File .\start-final.ps1`. It generates local secrets once and runs Compose. Subsequent startup: `docker compose --env-file .env.final -f compose.final.yml up -d --build`. Open http://localhost:8080. QC001 or QA001 / demo123. Fresh isolated SQL/Redis/blob volumes; no existing development data imported. Stop with `docker compose --env-file .env.final -f compose.final.yml down` (no -v). Do not expose demo accounts publicly. On another OS create .env.final from template with independent random 32-byte base64 secrets (APP_KEY prefixed base64:, DB_PASSWORD with uppercase/lowercase/digit/symbol), then use Compose command.

## Architecture
Browser -> Nginx -> Apache/PHP Laravel -> SQL Server. Laravel -> FastAPI -> Claude (or explicit mock). Laravel -> Redis -> PHP worker -> Azurite -> browser signed URL. Laravel owns authorization, deterministic result, validation and human NCR acceptance. SQL uniqueness and Redis locks protect idempotency. Reports read batches of 100 and stream pages to disk. Signed URLs expire after 15 minutes; local HTTP only. See docs/DESIGN.md.

## Verify
Run `docker compose --env-file .env.final -f compose.final.yml ps -a`; init should exit 0. Run `docker compose --env-file .env.final -f compose.final.yml exec api php artisan test --filter='FtrAuthTest|FtrInspectionTest|NcrValidatorTest|Phase9Test'` on isolated demo data only, with no interactive traffic. Check phpunit.xml database settings first. Run `docker compose --env-file .env.final -f compose.final.yml exec ai python -m pytest -v`. Run `powershell -ExecutionPolicy Bypass -File .\tests\concurrent-reports.ps1 -BaseUrl http://localhost:8080/api`. Check UI all seven scenarios, QA report history, PDF contents and usage week. Apache supports concurrent requests; simultaneous clients alone do not prove overlapping execution. See docs/ACCEPTANCE.md.

## Claude
Default is deterministic mock, not real AI. To use Claude, set AI_PROVIDER=claude, ANTHROPIC_API_KEY and CLAUDE_MODEL (a model enabled for your account) in ignored .env.final; recreate ai with Compose up -d. API charges may apply. Never commit credentials. Mock fixtures intentionally reproduce invalid outputs. Live model outputs may differ; validator remains authoritative. No live Claude evidence yet.

## Limits
Demo credentials, SA and trusted local SQL certificate are local-only. Production needs TLS, managed secrets, least-privilege DB user, durable queue dispatch/outbox, operational monitoring, load tests and a real identity provider. Kubernetes example is optional and not deployed. No claim of production readiness. See docs/AI-ASSISTANCE.md.
