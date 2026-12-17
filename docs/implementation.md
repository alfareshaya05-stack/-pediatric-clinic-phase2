# PediaCare | Phase 2 individual implementation report

| Document control | Record |
|---|---|
| Project | Pediatric Clinic Appointment Management System |
| Version | 1.0 · 17 December 2026 · Individual submission |
| Repository account | @alfareshaya05-stack |
| Implementation baseline | [76fa547](https://github.com/alfareshaya05-stack/-pediatric-clinic-phase2/commit/76fa5473d06ddf215c750d1ceed861344260accd) on `phase2-implementation` |
| Evidence | [Validation guide](phase2.md) · [Traceability matrix](traceability.md) · [AI-use log](ai-log.md) · [Changelog](../CHANGELOG.md) |

**Outcome.** I pushed the Phase 2 implementation successfully. Locally, all 24 PHPUnit tests passed with 75 assertions, and all 42 PHP files passed lint. GitHub Actions passed the Docker build, lint and PHPUnit step, and Trivy image report. The workflow failed at SonarQube analysis because the scanner lacked its server URL and token. No Quality Gate decision or SonarQube metrics are available.

## IM1 — GitHub change control

I isolated Phase 2 work on `phase2-implementation`, keeping `main` as the pull request target. The local branch and its remote-tracking reference both point to `76fa547`, recorded as `feat: implement Phase 2 quality assurance setup`. This identifies the exact implementation assessed here. The current report revises the documentation after that push.

The repository includes [CODEOWNERS](../.github/CODEOWNERS), a [pull request checklist](../.github/pull_request_template.md), defect and change templates, and a changelog. The intended main-branch policy requires one independent approval and successful checks. Branch protection, required-check enforcement, approval and merge remain unverified. No first release tag was recorded.

## IM2 — Docker environment and architecture

Phase 1 described Laravel. The application actually uses native PHP entry points, shared session helpers, PDO, MySQL and browser-side JavaScript. I retained this design so the tests exercise the existing parent, doctor and administrator workflows. Migrating would change routing, authentication and data access simultaneously, making regressions harder to isolate.

The [multi-stage Dockerfile](../Dockerfile) compiles PDO MySQL and enables it in a PHP 8.4 Apache runtime. Apache runs as `www-data` on port 8080. The image preserves `/pediatric-clinic/` and excludes the installer and SQL dump. Environment settings preserve XAMPP defaults while allowing reset and upload URLs to include the container port.

[Compose](../compose.yaml) defines the application, MySQL 8.4, SonarQube Community Build and PostgreSQL 16 for SonarQube under Setup A. Separate volumes retain database data, uploads, SonarQube data, extensions and logs. The original eight-table schema and installer remain unchanged.

Offline Compose validation passed. **Docker Desktop failed to start after WSL2 shutdown**, so I could not verify the local runtime, mounted upload permissions, service connectivity or persistence. The successful Actions build provides image-build evidence only. The Trivy job produced its report successfully. The number of high or critical findings has not been established.

## IM3 — SonarQube analysis and Phase 1 comparison

The [scanner configuration](../sonar-project.properties) separates tests from application sources, excludes uploaded files and points to `coverage/clover.xml`. The workflow uses separate main and preview projects. Preview analyses share whole-project history, which limits comparisons between concurrent pull requests.

The scanner failed because `SONAR_HOST_URL` and `SONAR_TOKEN` were unconfigured. On the implementation branch, the workflow uses the repository secret `SONAR_PREVIEW_TOKEN` to populate the scanner’s `SONAR_TOKEN`. The runner needs a reachable server and the appropriate project token before analysis can complete.

| Measure | Proposed new-code criterion | Actual result |
|---|---|---|
| Coverage | At least 80% | Unavailable |
| Duplication | At most 3% | Unavailable |
| Reliability | Rating A | Unavailable |

The proposed custom PHP profile, gate and 30-day new-code window remain unverified on the server. The original Phase 1 targets and assessor comments were unavailable. The criteria above are planning assumptions. Neither compliance nor a numerical gap can be calculated until the original objectives and measured results are available.

## IM4 — CI pipeline and defect management

The [workflow](../.github/workflows/quality.yml) runs on pushes to both branches and pull requests targeting `main`. It builds the image, checks the runtime user and PHP extension, lints PHP, runs PHPUnit with Xdebug and checks Clover for executed statements. It also archives JUnit and Clover reports. The scanner waits up to 300 seconds for a gate decision and propagates a failure to CI. The independent Trivy job can finish even when analysis fails.

Dependabot checks Docker and GitHub Actions dependencies weekly. A separate PR workflow reviews dependencies. The [defect form](../.github/ISSUE_TEMPLATE/defect.yml) captures severity, priority, reproduction steps and impact. The planned GitHub Project moves defects from reporting through triage, development, review and retest to closure. Live labels, board transitions and dependency review execution remain unverified.

## IM5 — Verification and limitations

XAMPP referenced extensions on another drive. The initial isolated session tests could not load `mbstring`. Using PHP 8.4.10 with an ignored local configuration inherited through `PHPRC` resolved the problem. The initial seven tests passed with 29 assertions. Extracting registration checks, booking validation and slot calculations from database calls expanded the suite to 24 tests and 75 assertions under PHPUnit 11.5.58.

Tests cover session roles, password checks, escaping, rejected uploads, urgent booking reasons, past dates and slot boundaries. The suite used no live database. Successful lint and unit tests cannot establish database integrity, end-to-end booking behavior or a coverage percentage.

The [matrix](traceability.md) maps risks to checks and evidence still needed. The scanner configuration failure occurred before gate evaluation. Demonstrating IM5 still requires a PR blocked by a genuine failed gate, a corrective change, passing checks, independent approval and merge evidence.

## IM6 — AI disclosure, change history and Phase 3

I used Codex for repository inspection, test design, configuration, troubleshooting and drafting. The [AI log](ai-log.md) distinguishes accepted, revised and rejected suggestions. Local checks support the unit-test and lint results. GitHub Actions outcomes and the WSL2 incident were supplied by the project owner. No run-specific URL or assessor feedback was supplied for independent review.

Phase 3 can reuse the suite as a regression baseline and the CI reports to prioritize integration tests. Two source observations deserve follow-up. Cancelled appointments may still occupy a unique database slot, and the chat helpers reference `chatbot_messages`, absent from the supplied schema. Both require reproduction with disposable synthetic data.

| Version | Change and evidence |
|---|---|
| 0.1 | Recorded the native PHP deviation, proposed controls and initial local checks in the [implementation baseline](https://github.com/alfareshaya05-stack/-pediatric-clinic-phase2/commit/76fa5473d06ddf215c750d1ceed861344260accd). |
| 1.0 | Added the push record, CI outcomes, WSL2 limitation and remaining evidence gaps. Phase 1 feedback linkage remains open pending the original comments. |
