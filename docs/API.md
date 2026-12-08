# API contract
Base: `http://localhost:8080/api`. Except login, send `Authorization: Bearer <token>` and `Accept: application/json`; JSON writes use `Content-Type: application/json`.

| Method / path | Input / behavior |
|---|---|
| POST /auth/login | employee_id, password; token and user with role/project IDs |
| GET /auth/me | Authenticated profile |
| GET /ftr/inspections | week (ISO), project code, pagination; data/meta |
| GET /ftr/inspections/{id} | Inspection reference; checklist, remarks, derived result |
| POST /ftr/inspections/{id}/draft | Diagnostic draft, not acceptance |
| POST /ftr/inspections/{id}/triage | Draft, validation checks, suggestionId, trace, usage; accepted=false |
| POST /ftr/inspections/{id}/ncr | suggestionId recommended; QC only; 201 on acceptance |
| POST /ftr/reports | week, project (code or all); Idempotency-Key header required; 202 new / 200 existing |
| GET /ftr/reports | Authorized history; page/per_page; QC own, QA authorized scope |
| GET /ftr/reports/{jobId} | status, attempts, progress, downloadUrl when done |
| POST /ftr/reports/{jobId}/retry | QA only, authorized failed job; 202 |
| GET /ftr/ai-usage | week (UTC execution ISO week); authorized usage |

Errors include 401 authentication, 403 authorization, 404 missing resource, 422 invalid input, 409 conflicting idempotency key or invalid/duplicate NCR (`TRIAGE_NOT_VALID`, `NCR_EXISTS`). Rate limits apply. Error response shapes are not fully uniform. Report statuses: queued, running, done, failed. A signed URL is generated for completed jobs on retrieval; it is not a permanent public link.
