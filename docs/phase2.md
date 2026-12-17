# PediaCare Phase 2 validation guide

## Submission evidence · 17 December 2026

Read the [individual report](implementation.md) for IM1–IM6 and the [AI log](ai-log.md) for verification decisions. The implementation was pushed successfully to `phase2-implementation`. Both the local branch and `origin/phase2-implementation` resolve to [76fa547](https://github.com/alfareshaya05-stack/-pediatric-clinic-phase2/commit/76fa5473d06ddf215c750d1ceed861344260accd). The results below distinguish local checks from the project owner's account of the [Actions workflow](https://github.com/alfareshaya05-stack/-pediatric-clinic-phase2/actions/workflows/quality.yml). A run-specific link was unavailable.

| Check | Evidence and scope |
|---|---|
| Local lint and PHPUnit | All 42 PHP files passed lint. PHP 8.4.10 and PHPUnit 11.5.58 passed 24 tests with 75 assertions without a live database. |
| Local Docker | Offline Compose configuration passed. Docker Desktop failed to start after WSL2 shutdown. Local containers, database initialization and persistence remain unverified. |
| GitHub Actions | Docker build, PHP lint and PHPUnit step, and Trivy image report passed. Report generation alone establishes no finding count. |
| SonarQube | Analysis failed because the scanner lacked `SONAR_HOST_URL` and `SONAR_TOKEN`. No imported coverage, SonarQube metrics or Quality Gate decision were verified. |

The complete workflow failed at analysis. The remaining setup and demonstration instructions describe future verification. They do not certify a protected branch, approval, release or blocked merge.

## Local verification without Docker

Run in PowerShell at the repository root. This machine has an ignored PHPUnit 11.5.58 PHAR and a local ini enabling mbstring for subprocesses. On another machine install PHPUnit 11.5.58 and PHP 8.4 with mbstring and XML, then run `phpunit -c phpunit.xml`.

```powershell
git status -sb
git diff --check
$php = 'D:\php-8.4.10-Win32-vs17-x64\php.exe'
$env:PHPRC = "$PWD\vendor\local.ini"
git ls-files --cached --others --exclude-standard -- '*.php' | ForEach-Object { & $php -l $_; if ($LASTEXITCODE) { throw $_ } }
& $php vendor/phpunit.phar -c phpunit.xml
```

In a separate temporary PowerShell session, validate Compose without real credentials or a running engine. Close that session before running services.

```powershell
$env:DOCKER_CONFIG = "$PWD\vendor"
$env:MYSQL_PASSWORD = $env:MYSQL_ROOT_PASSWORD = $env:POSTGRES_PASSWORD = 'validation-only'
& "$env:LOCALAPPDATA\Programs\DockerDesktop\resources\cli-plugins\docker-compose.exe" config --quiet
```

With Xdebug installed and active in CLI PHP, use the following in a shell with that PHP configuration. The local minimal ini above does not load Xdebug.

```powershell
php --ri xdebug
$env:XDEBUG_MODE='coverage'
php vendor/phpunit.phar --coverage-clover coverage/clover.xml --log-junit coverage/junit.xml
```

## Local runtime checks after Docker Desktop recovery and database authorization

Docker Desktop must have room for the Linux images, build cache, scanner database and persistent services. Check the Linux VM's SonarQube host prerequisites including vm.max_map_count before launch. Keep local ports on loopback. Use synthetic records only. The image excludes setup.php, database.sql, tests and local configuration. The SQL mount is only for MySQL initialization.

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
docker compose config --quiet
docker compose build app
docker compose run --rm --no-deps app sh -ec 'id; test -w assets/uploads && apache2ctl -t && php --ri pdo_mysql'
trivy image --scanners vuln --severity HIGH,CRITICAL pediacare:phase2
docker volume ls --filter label=com.docker.compose.project=pediacare-phase2
```

Fill the three required password fields with distinct private values before validation. Leave the optional key blank for fallback mode. The scan command assumes Trivy CLI is installed. CI also scans an exported image and archives a report. Findings require triage, while a scanner execution error fails the job.

Only run the following after approving creation of isolated lab databases. Stop if any project volumes have unfamiliar ownership. Never point these services at XAMPP or mount existing data. The first MySQL start imports the supplied schema and fixtures into an empty volume. Existing volumes do not rerun initialization. Never run the installer against them or delete volumes to retry.

```powershell
docker compose up -d mysql app
docker compose ps
curl.exe -fsS -o NUL http://localhost:8080/pediatric-clinic/
docker compose up -d postgres sonarqube
docker compose ps
curl.exe -fsS http://localhost:9000/api/system/status
```

Wait for readiness, inspect the rendered page and each role's sign-in screen. Verify a database-backed read with synthetic fixtures before recording success. Check uploads remain writable and survive a restart. Use `docker compose stop` when finished. Preserve volumes.

## SonarQube Community Build

1. At localhost port 9000 complete initial admin setup and change the initial credential. Create local projects `pediacare` and `pediacare-preview`. Keep their main branch name aligned to main. Assign both the same profile and gate.
2. Under Quality Profiles copy the PHP Sonar way profile as **PediaCare PHP**. Review active rules for complexity and error handling. Activate an applicable inactive rule or customize a configurable threshold after checking the Phase 1 document. Record the rule key, old/new value, justification and profile export. Keep the default JS profile unless the objectives require changes.
3. Under Quality Gates create **PediaCare Phase 2**. Provisional new-code conditions fail on coverage below 80%, duplication above 3% or reliability rating worse than A. Reconcile these proposals with the actual Phase 1 objectives before assessment. Record small-change exemptions. Under project New Code select a 30-day window as a provisional policy and record the effective date. Capture assignments and definitions.
4. The scanner reads SONAR_TOKEN. The workflow supplies it from SONAR_PREVIEW_TOKEN on implementation pushes and PRs, and from SONAR_TOKEN on main. Issue separate project analysis tokens. Store them as Actions secrets SONAR_TOKEN and SONAR_PREVIEW_TOKEN. Set repository variable SONAR_HOST_URL to an approved HTTPS endpoint reachable by the runner. GitHub-hosted Ubuntu cannot reach your PC's localhost. Use an approved private network route or an isolated runner with access and adapt runs-on accordingly. Never expose the local service publicly for this exercise. Do not run untrusted PRs on a personal runner. Fork and Dependabot PRs may lack secrets and remain blocked.
5. Community workflow uses whole-project snapshots. Main pushes update the main project. PR merge snapshots and non-main dispatches share the preview project. This provides a required check without native PR decoration or a per-PR diff. Use one demonstration PR at a time. Seed both with the same baseline before evaluating changes, using a local SonarScanner CLI from a clean baseline copy with matching Clover paths and a securely injected token for each project.

```powershell
sonar-scanner -D"sonar.projectKey=pediacare" -D"sonar.qualitygate.wait=true"
sonar-scanner -D"sonar.projectKey=pediacare-preview" -D"sonar.qualitygate.wait=true"
```

Switch the project token between commands. Set SONAR_HOST_URL in that shell. Verify scanner logs show Clover import without unresolved paths, compare an executed helper line with the report, and save analysis IDs. A baseline may fail the gate. Do not represent a missing report as zero measured coverage.

## GitHub and evidence collection

Pushes to `phase2-implementation` also run verification against the shared preview project. An open PR to main can trigger a second run for its merge snapshot. Record the PR run and its SHA separately from the branch push. The workflow checks Clover for at least one executed statement before analysis.

- Confirm the inferred CODEOWNERS handle against repository permissions. Add a second eligible writer for independent owner review. Use conventional commits such as `test(helpers): cover role checks` and PR titles such as `ci: enforce the quality gate`. Check history before release.
- Enable Actions, dependency graph, Dependabot alerts and dependency review where supported by repository visibility and plan. Run a PR to register check names. Protect main with a ruleset requiring PRs, one independent approval, stale approval dismissal, current branches and required status checks **Build, PHPUnit and Quality Gate**, **Review dependencies** and **Trivy image report**. Disable bypasses and force pushes. Only require code owner review once an independent eligible owner is available. Save the active rules and PR checks.
- Create labels S1 critical, S2 major, S3 minor, S4 cosmetic and P0 immediate, P1 next, P2 planned, P3 backlog. Severity describes impact and priority describes urgency. Apply both manually from each defect form. Create a GitHub Project with Status columns Reported → Triaged → In progress → In review → Retest → Closed. Add issues, owner and linked PR. Failed retests return to In progress. Keep the issue open through retesting if using automatic closing keywords.
- Demonstrate a real failed gate on an unmerged PR. Use a real subsequent change that meets the gate’s new-code evaluation conditions. Slot arithmetic already has boundary tests in the baseline. Run the existing suite first. Confirm tests pass and the **server gate** fails specifically on uncovered lines before capturing the blocked merge, SHA, metric and run. Address the reported gap with relevant regression tests on the same PR. Keep gate settings fixed. Resolve all remaining failures, capture the passing gate and checks, obtain independent approval, merge and record the main run. An infrastructure failure does not demonstrate a failed gate.
- After approval, date the changelog in the release PR and create the first release from the verified merged SHA in GitHub Releases, for example v0.1.0 if unused. Save the release URL. No release has been created here.
- Replace pending entries in [traceability](traceability.md) with immutable run, issue, analysis and release links. Redact personal information, credentials and clinical data from all evidence.
