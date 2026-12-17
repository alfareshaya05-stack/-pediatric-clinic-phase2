# Phase 2 traceability and gap register

Phase 1 objective IDs, wording and acceptance thresholds await the original document. These local IDs identify proposed mappings only. Links below show configuration or source, not successful external runs.

| ID and risk | Metric or acceptance | Setting and repository evidence | Outstanding evidence URL |
|---|---|---|---|
| IM1 Unreviewed change | ≥1 independent approval, zero bypasses | [Ownership](../.github/CODEOWNERS), [PR](../.github/pull_request_template.md), main rules in [guide](phase2.md) | Pending ruleset, approval and checks |
| IM1 Missing history | Conventional commits, first tagged revision | [Changelog](../CHANGELOG.md) | Pending commits and release |
| IM2 Environment drift | Successful multi-stage build, UID ≠ 0, persistent app and analysis data | [Dockerfile](../Dockerfile), [Compose](../compose.yaml) | Pending build, runtime UID, service health and restart |
| IM2 Image risk | Count high and critical findings | [Trivy report job](../.github/workflows/quality.yml) | Pending artifact and triage issues |
| IM3 Regression | New coverage ≥80% proposed | [Clover path](../sonar-project.properties), [source scope](../phpunit.xml) | Pending profile, baseline, import and measured % |
| IM3 Maintainability | New duplication ≤3% proposed | [Gate and 30-day definition](phase2.md) | Pending gate export, period and measured % |
| IM3 Reliability | New rating A proposed | [Profile setup](phase2.md) | Pending rule change, server rating and comparison |
| IM4 Silent failure | Nonzero job on failed gate | [Wait and timeout](../.github/workflows/quality.yml) | Pending failed and green runs |
| IM4 Dependencies | Weekly updates, review high severity and above | [Dependabot](../.github/dependabot.yml), [review](../.github/workflows/dependencies.yml) | Pending review and alerts settings |
| IM4 Lost defects | Two labels, owner and retest per defect | [Form](../.github/ISSUE_TEMPLATE/defect.yml) | Pending board and issue history |
| IM5 Incorrect role or output | Role matrix and helper assertions | [Sessions](../tests/SessionTest.php), [helpers](../tests/HelpersTest.php), [local record](ai-log.md) | Pending CI JUnit artifact |
| IM5 Booking conflict | No duplicate active slots, verify cancellation reuse separately | [Constraint](../database.sql), [availability](../includes/helpers.php) | Pending authorized disposable integration test |
| IM5 Enforcement | Same PR blocked then fixed and merged | [Demonstration procedure](phase2.md) | Pending red SHA/run, blocked UI, green SHA/run, approval, merge and main |
| IM6 Unsupported claims | Each change tied to feedback and verification | [Note](implementation.md), [AI log](ai-log.md) | Pending Phase 1 feedback permalink, author review and final comparison |
