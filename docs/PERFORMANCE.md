# Performance benchmark record
**Date:** 8 December 2026 | Local Windows Docker Desktop | Synthetic week 2027-W02

| Metric | Observed |
|---|---:|
| Result | PASS |
| Rows | 5,000 |
| Authorized projects | 40 |
| Progress | 100% |
| Attempts | 1 |
| Submission to observed completion | 6.68 s |
| Worker execution | 3.068 s |
| PHP peak allocator memory | 34 MiB |
| PDF size | 761,668 bytes |

Method: `tests/performance-report.ps1` starts isolated c360-benchmark, seeds 5,000 synthetic inspections, checks API count and user scope, submits all-project report, polls until done, downloads signed PDF, checks PDF header, total and 5,000 distinct PERF references, and matches worker metrics by job ID. The stopwatch stops before download; startup and seeding are excluded. Worker time includes generation and upload. Peak memory is `memory_get_peak_usage(true)` after reset where supported, not process RSS or container memory. Approximate worker throughput 1,630 rows/s. The PDF check is structural/text-based, not a visual review of every page.

Reported console evidence (candidate-provided):
```
Seeded 5000 synthetic inspections across 40 projects, week 2027-W02
running 1%
running 72%
done 100%
Status         : PASS
Rows           : 5000
Projects       : 40
Attempts       : 1
ElapsedSeconds : 6.68
WorkerSeconds  : 3.068
PhpPeakMiB     : 34
PdfBytes       : 761668
```

One successful local run does not establish a latency distribution, production SLA, multi-worker throughput or crash resilience. Repeat with representative production data and monitor SQL, Redis, container RSS, queue wait and storage latency. Preserve original console output and PDF separately if available; neither raw PDF nor full console transcript is bundled here.
