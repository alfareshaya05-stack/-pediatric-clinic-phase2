# Changelog

## Unreleased

### 17 December 2026 — Phase 2 implementation

Successfully pushed [76fa547](https://github.com/alfareshaya05-stack/-pediatric-clinic-phase2/commit/76fa5473d06ddf215c750d1ceed861344260accd) to `phase2-implementation` with the subject `feat: implement Phase 2 quality assurance setup`. The submission documentation was updated locally after that push.

- Added native PHP tests, an Apache and MySQL container setup, Community Build with PostgreSQL, CI checks and assessment records.
- Made connection settings, optional chatbot key and reset URL configurable while retaining XAMPP defaults.
- Left the original SQL and installation wizard unchanged.

### Verification and limitations

- Local PHP lint passed for 42 files. PHPUnit passed 24 tests with 75 assertions without a live database.
- Offline Compose validation passed. Docker Desktop failed to start after WSL2 shutdown, leaving local runtime verification incomplete.
- GitHub Actions passed the Docker build, PHP lint and PHPUnit step, and Trivy image report.
- SonarQube analysis failed because the scanner lacked `SONAR_HOST_URL` and `SONAR_TOKEN`. Metrics and the Quality Gate result are unavailable.
- Updated the [individual report](docs/implementation.md), [verification guide](docs/phase2.md) and [AI-use log](docs/ai-log.md) to separate verified results from pending evidence.

No release tag, approval or merge is recorded here. Add the release date, tag and merged PR when verified.
