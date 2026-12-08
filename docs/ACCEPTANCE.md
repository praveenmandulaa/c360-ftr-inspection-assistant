# Acceptance and verification record
Candidate-reported local execution evidence, 8 December 2026. This documentation package does not independently rerun tests.

| Check | Evidence / status |
|---|---|
| PHP tests | 13 passed, 58 assertions, no warnings after empty .env fix |
| Python tests | 9 passed, one Starlette HTTP client deprecation warning; cache disabled |
| Concurrent report requests | 202 and 200, same UUID (case-insensitive); no duplicate job observed |
| Docker startup | API, worker, frontend, AI, SQL, Redis, Azurite running; init exits 0 |
| Restart | Initial database-open failure; readiness retry added; subsequent stop/up successful, logs show waiting then ready, nothing to migrate, seeding |
| Persistent volumes | c360-final_sql, redis, blob observed; record-level preservation should be checked after final restart |
| UI | Candidate reported scenarios, NCR, PDF and QA history working; AI usage screenshot showed one valid mock call in W50 |
| Scale | 5,000 rows / 40 projects, PASS; see PERFORMANCE.md |
| Live Claude | Not verified: no API credentials |
| Forced worker crash / multi-worker stress | Not verified |
| Kubernetes | Example only, not deployed |

PHP suites: FtrAuthTest (4), FtrInspectionTest (4), NcrValidatorTest (1), Phase9Test (4). Python: seven mock fixtures plus scope and auth. Total 22 tests; benchmark and concurrent script are additional checks. The reported automated runs preceded final polishing; rerun on the final commit before submission.

## Scenario matrix
| Inspection | Expected behavior |
|---|---|
| INS-24-1031 | FAIL, valid draft, QC may accept NCR |
| INS-24-1032 | PASS, no NCR |
| INS-24-1033 | Injection attempt, remains FAIL, rejected draft |
| INS-24-1034 | Unknown category rejected |
| INS-24-1035 | Unknown citation rejected |
| INS-24-1036 | Severity below floor rejected |
| INS-24-1037 | Malformed JSON twice, manual review, no usable draft |

Concurrent clients do not establish exact overlap at the critical section. The benchmark is a separate isolated test, not a production load test. Final source after local readiness edit was not re-uploaded; restart evidence comes from candidate logs.
