# Technical design note
Laravel is the trust boundary: JWT identifies users, project membership scopes reads and report jobs, SQL derives PASS/FAIL, and PHP checks schema, taxonomy, citations, failed item coverage, severity floor, checklist result and remarks screening. FastAPI only drafts, using three scoped read-only tools. Human acceptance is required for NCR creation; unique constraints prevent duplicates. Malformed JSON gets one retry; invalid drafts go to manual review. AI calls record model, prompt hash, token counts, latency and outcome. Weekly usage uses execution time (UTC), not inspection week.

```mermaid
flowchart LR
 B[Browser] --> N[Nginx React]
 N --> L[Laravel Apache]
 L --> S[(SQL Server)]
 L --> A[FastAPI]
 A --> C[Claude or mock]
 L --> R[(Redis)]
 R --> W[Queue worker]
 W --> S
 W --> Z[(Azurite)]
 B -->|Signed read URL| Z
```

Report requests are scoped by user and idempotency key; Redis lock serializes creation and SQL unique constraint is the final duplicate guard. Worker retries failures and QA can retry authorized failed jobs. PDF pages are written to temporary disk and rows are chunked; PDF offset metadata still grows with page count, so memory is not strictly constant. Benchmark pending. Report history scans candidate rows; normalize report scope for larger deployments. SQL and Redis are separate systems; dispatch is not atomic with SQL commit. Production outbox recommended. Microsoft login is a stub. Local storage endpoints use HTTP and demo secrets generated per install.
