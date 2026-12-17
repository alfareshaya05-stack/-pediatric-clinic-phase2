# Individual AI-use and validation log

Draft for student review, 17 December 2026. Codex assisted with repository inspection, configuration, test design and documentation. Results below reflect assistant-run checks. Personal verification and sign-off remain open.

| Suggestion | Decision | Verification or correction | Student review / evidence |
|---|---|---|---|
| Use a Laravel pipeline | Rejected as incompatible | PHP entry points, shared includes and PDO inspected. No Laravel manifest or Artisan entry point | Pending personal review |
| Use environment settings for DB host and site URL | Accepted | PHP CLI loaded config with mysql host and trailing-slash URL. Expected normalized URL and host matched, exit 0. No DB connection | Pending browser check |
| Run helper tests with mbstring on CLI | Changed | Five passed first. Isolated tests initially errored without inherited mbstring. Switched to ignored local ini and PHPRC | [Local steps](phase2.md) |
| Test existing roles, flash and helpers | Accepted | PHP 8.4.10, PHPUnit 11.5.58, 7 tests and 29 assertions passed. Syntax checks passed on 39 PHP files | Pending CI artifact |
| Extract existing registration, booking and slot checks for database-free testing | Accepted | Expanded suite passed locally with 24 tests and 75 assertions. All 42 PHP files passed lint. No database or Docker used | Pending personal review of [registration](../tests/RegistrationTest.php) and [appointments](../tests/AppointmentTest.php) |
| Verify implementation branch pushes and reject empty Clover results | Configured | Workflow YAML and inline PHP parsed. Local CLI lacks Xdebug and PCOV | Pending real CI report and SonarQube import |
| Use multi-stage Apache and four Compose services | Partially verified | Standalone Compose config --quiet returned 0 using temporary placeholders. No build, start or scan | Pending UID, service health, upload and scan evidence |
| Import Clover and wait for server gate | Pending runtime verification | GitHub YAML and PHPUnit XML parsed locally. No Xdebug report, Actions run or server analysis | Pending failed and passing links |
| Treat proposed targets as Phase 1 facts | Rejected | Original document unavailable. Targets explicitly provisional | Pending source and comparison |

## Additional entry template

| Date, student and tool | Prompt purpose and affected files | Suggested change | Accepted, changed or rejected and why | Personal command or inspection | Actual result, limitation and evidence URL |
|---|---|---|---|---|---|
| | | | | | |

Use a separate row per decision. Record failed attempts and any difference between assistant output and personal checks. Keep prompts and screenshots free of secrets and patient details.
