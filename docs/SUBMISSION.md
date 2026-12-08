# Submission checklist
1. Clean up benchmark only, restart final stack, verify existing records and PDF. Rerun automated tests on a disposable demo dataset after final changes.
2. Review README, design, acceptance and AI disclosure. Keep live Claude limitation explicit. Ask recruiter whether a key or mock evaluation is acceptable.
3. Inspect `git status`, `git ls-files`, `git diff --cached --name-only`. Remove tracked local secrets, generated PDFs, dependencies, backup directories and stray files. Earlier source archive contained a phase2-backup directory and an unexpected file named `tructure#...exit`; inspect before removing. If real secrets were committed, rotate them and clean history before sharing. Do not blindly delete working source.
4. Commit documentation and final fixes. Preserve meaningful Git history. Push to private repository and grant reviewer access. Confirm reviewer can clone.
5. Create clean ZIP from reviewed commit: `git archive --format=zip --output=E:/Projects/c360-submission.zip HEAD`. Inspect archive; tracked secrets would still be included. Do not include .git, .env.final, vendor, node_modules, .venv, or benchmark PDFs unless specifically requested.
6. Send repository link, setup command, demo credentials, test summary and Claude limitation. ZIP is supplementary. Keep evidence privately or share sanitized copies on request.
7. Walkthrough: SQL result authority, project scoping, injection scenario, validator, human approval, report idempotency, benchmark, startup recovery and limitations.
