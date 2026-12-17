# PediaCare Phase 2 individual implementation note

| Document control | Value |
|---|---|
| Author and student ID | Pending individual completion and review |
| Version and date | 0.1 draft, 17 December 2026 |
| Scope | Native PHP implementation on phase2-implementation |
| Inputs | Existing repository and supplied IM1–IM6 rubric |
| Missing inputs | Original Phase 1 objectives, assessor feedback and evidence links |
| Related records | [Traceability](traceability.md), [AI review](ai-log.md), [changelog](../CHANGELOG.md) |

## 1. Scope and decisions

The Phase 1 description refers to Laravel. The implementation I am assessing uses PHP files as entry points. Parent, doctor and admin pages include shared functions, check the session and call PDO. The appointment screens use API endpoints for doctors and available times. Apache serves the HTML, JavaScript and CSS from the same application path. There is no Laravel bootstrap, Artisan command or framework dependency manifest in this checkout.

I retained the native application because the assessment concerns quality controls on an existing system. A framework migration would replace routing, session handling and database access at the same time as introducing tests. A regression would then be difficult to attribute to either the migration or the environment. The deviation needs recording against the original Phase 1 section once it is available.

The supplied schema defines eight tables and seeds demonstration data. MySQL remains the application database. PostgreSQL stores SonarQube information separately. The Compose file gives each database its own persistent volume. Uploads and SonarQube data, extensions and logs also have separate volumes. The existing schema and installation wizard have been left unchanged.

The container keeps the /pediatric-clinic/ path because Apache rules and browser code refer to it. The first build stage compiles PDO MySQL. The runtime stage enables it, uses Apache on port 8080 and selects www-data. The image contains application files and excludes the installer and SQL dump. A writable upload directory is created during the build. Its effective permissions still need checking with the volume mounted.

The original localhost reset URL would omit the container port. It now uses SITE_URL, which also controls upload URLs. Environment overrides preserve the original local defaults. The chatbot can read an optional key from its environment. I left that key unset for validation. No external chatbot request or patient data was needed.

## 2. Verification and problems encountered

The initial suite targets behavior that can run without a database. The role matrix checks each supported session identity against all three roles. The flash test checks escaping and one-time consumption. Other tests cover status labels and fallback, whitespace handling, HTML encoding, immediate upload rejection, token shape and password verification. These tests do not demonstrate authorization on every page, successful uploads or transaction safety.

The installed XAMPP configuration referenced extensions on another drive. PHP 8.4.10 was available separately. Supplying mbstring only on the parent command line allowed the first five tests to run but left two isolated session tests unable to start. A local ini inherited through PHPRC fixed the child configuration. PHPUnit 11.5.58 then reported seven tests and 29 assertions passing. All 39 PHP files passed syntax checks. Compose configuration validation succeeded offline. Image builds and service startup remain untested because storage is constrained.

Review identified two questions for later integration testing. First, the availability helper excludes cancelled appointments while the unique database key covers doctor, date and time regardless of status. A cancelled row could leave a displayed slot unavailable at insertion. Second, the chat helpers reference chatbot_messages, which the supplied SQL does not create. The helpers catch exceptions, so a visible chatbot response alone would not prove history persistence. These are source observations. Reproduction requires a separately authorized disposable environment.

The expanded suite separates registration and appointment validation from database calls. It checks password confirmation, urgent booking reasons, the past-date cutoff and whether only full slots fit before closing. The updated local run passed 24 tests with 75 assertions and lint passed for all 42 PHP files. No coverage driver was loaded locally.

## 3. CI and comparison with objectives

The workflow builds the image, checks its runtime identity and PHP extension, lints PHP, runs PHPUnit with Xdebug and archives JUnit and Clover XML. The scanner waits for the server decision. A failed gate or timeout should fail the required job. The image scan runs independently so findings can still be collected if the gate fails. The dependency review job runs on PRs. The repository owner must activate protection and collect evidence that a failed job actually prevents merging.

The preview project keeps assessment runs separate from main. It receives whole snapshots and shares history across preview runs. Its new-code window can include other changes. For the demonstration, record a baseline and both analysis IDs for the same PR. Record the period and exclusions alongside the results to make the comparison reproducible.

| Measure | Provisional gate | Actual Phase 1 target | Observed SonarQube value | Conclusion |
|---|---|---|---|---|
| New-code coverage | ≥80% | Awaiting source | Unmeasured | Pending |
| New-code duplication | ≤3% | Awaiting source | Unmeasured | Pending |
| New reliability rating | A | Awaiting source | Unmeasured | Pending |

Passing helper tests alone cannot establish application coverage. The coverage scope includes database-backed pages and setup code. After the first scan, verify imported paths, record each measured value, calculate gaps in percentage points where applicable and link corrective issues. Preserve any failed measurement alongside the corrected run.

## 4. Change control and feedback

| Version | Change | Basis and feedback link | Review |
|---|---|---|---|
| 0.1 | Documented native PHP deviation and added reproducible checks | Supplied rubric and [PHP source](../includes/helpers.php). Laravel reference reported by student | Draft |
| Pending | Record each actual assessor comment and affected section | Insert Phase 1 page or comment permalink, exact objective and date | Link resulting diff, reviewer and evidence |

No assessor comment was supplied. The second row is reserved for actual feedback. Complete the comparison, author details and [evidence links](traceability.md) before submission.
