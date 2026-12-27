# Task 3 – progress

Deliverables from `../aufgabe-3.pdf` (pages 10–11) and the general rules (pages 4–5). Tick a box when the step is done and committed.

## Setup
- [x] Research from official sources (GitHub, Google Cloud, PHP tooling, Anthropic keys): `docs/research.md` (2026-12-12, four parallel sub-agents, 586 quote fragments checked by script)
- [x] Decisions, one at a time (2026-12-12): where Task 3's code lives; branching strategy; who pushes branches and opens pull requests; how CI signs in to Google Cloud; the Claude key and trigger for the evaluation run; the tools; the monitoring stack; Part C's code unit, specification and Suite B's author (table in `CLAUDE.md`)

## Part A – CI/CD pipeline (`docs/pipeline.md`)
- [x] Pipeline (e.g. GitHub Actions) with at least these steps:
  - [x] 1. Linting and formatting: job "Lint" (Pint, ESLint) in `.github/workflows/ci.yml` (PR #1, 2026-12-13)
  - [x] 2. Unit tests with a coverage threshold (e.g. 80 %); the AI service replaced by a mock: job "Tests" (PHPUnit with PCOV, `--min=95`, Claude faked; Vitest) (PR #1)
  - [x] 3. Security checks: static code analysis, secret scanning, dependency audit for known vulnerabilities: jobs "Static analysis" (PHPStan level 8), "Security analysis" (Semgrep), "Secret scanning" (gitleaks), "Dependency audit" (`composer audit --locked`, `npm audit`) (PR #1); GitHub secret scanning with push protection, Dependabot alerts and security updates (2026-12-13)
  - [x] 4. Container image built and stored in a registry: job "Container image" builds it on every pull request; job "Deploy" pushes `app:<sha>` to Artifact Registry on `main` (PR #15, 2026-12-19)
  - [x] 5. Deployment to a cloud environment (PaaS, CaaS or FaaS) with manual approval for production (Continuous Delivery): job "Deploy" in the environment "production" (the student's approval) to Cloud Run; first deployment 2026-12-19 (run 50515186552, revision `fault-reports-00009-5tf`)
  - [x] 6. Evaluation run: the Task 2 test set as an automated regression test against the real model, started by hand or on a schedule: workflow "Evaluation" (`.github/workflows/evaluation.yml`), started by hand in the environment "evaluation" (the student's approval); fails below the thresholds of decision 5i (PR #19, 2026-12-19); first run 50538824480: all checks passed, 41 of 42 runs with the expected priority, $0.0040
- [x] Secrets only in the platform's secret store: the deployment needs none, as it signs in with Workload Identity Federation; the app's secrets are in Google Secret Manager; the evaluation key is a secret of the environment "evaluation" (2026-12-19), the repository has no secrets
- [x] Feature branches and pull requests; the main branch protected, a merge only with a green pipeline: ruleset "Protect main" (2026-12-13; pull request, the 7 CI jobs as required checks, up to date with `main`, merge commits only, no bypass)
- [x] Git Flow or trunk-based development, chosen and justified: trunk-based development in the form of GitHub flow (decision 2); the justification, the ruleset as GitHub returns it and the measured branch lifetimes in `docs/pipeline.md` ("Branching strategy"), sources in `docs/research.md`, topic 15
- [x] Evidence: a pull request that brings in the code of the Task 2 prototype, blocked by the pipeline: pull request #26 (decision 6a; 2026-12-20, run 50618228345: Static analysis, Tests and Dependency audit failed; closed without merging, 6c); `docs/pipeline.md`, screenshot `docs/screenshots/prototype-pr-blocked.png`, log excerpts `docs/evidence/pr26-ci-run.txt`
- [x] Table: which Task 2 Part A findings the pipeline catches automatically and which not (finding, caught yes/no, tool): `docs/pipeline.md` (decision 6b): of the 20 findings only Q1 (Tests, coverage threshold), of the AI review's 7 none; plus what else blocked the pull request

## Part B – Monitoring and kill switch (`docs/monitoring.md`)
- [x] Health endpoint: `/up` with a database check (Task 2); 200 after every deployment and in the Deploy job's own check
- [x] Structured logs without personal content: JSON lines in Google's format, IDs only, no names, email addresses or report texts; interpretation in `docs/monitoring.md` (decision 7b)
- [x] At least three metrics, at least two of them AI-specific (e.g. AI-call latency, share of invalid answers, token usage): log-based `ai_suggestions` (outcome, case), `ai_latency` (new field `duration_ms`, PR #28), `ai_input_tokens`, `ai_output_tokens`, plus Cloud Run's request count, latency and instances (decision 7a); real data from the smoke test of 2026-12-20 (20 suggestions, ≈ $0.0019)
- [x] A dashboard: "fault-reports: app and AI" (`fault-reports/deploy/monitoring/dashboard.json`), screenshot `docs/screenshots/monitoring-dashboard.png`
- [x] At least one alert (e.g. error rate or cost budget): 5xx responses and failing AI suggestions by email (decision 7d), plus Task 2's budget alert; the AI alert fired in a test on 2026-12-20, screenshot `docs/screenshots/alert-email.png`
- [x] Kill switch: the AI feature can be turned off without a new app update (feature flag); the app works on without the AI suggestion: the database flag with `php artisan ai:off` / `ai:on` (Task 2, decision 7f); screenshots `docs/screenshots/kill-switch-ai-on.png`, `kill-switch-ai-off.png`
- [x] Why this matters especially for mobile apps: `docs/monitoring.md`

## Part C – Experiment: are AI-generated tests any good? (`docs/experiment.md`)
- [x] Suite A: unit tests generated by an AI that knows only the source code: `fault-reports/tests/Experiment/SuiteA/` (raw `bd2db78`), run sheet `docs/experiment/runs/suite-a.md`
- [x] Suite B: tests generated by an AI in a new session that knows only the specification, or written by the student: `fault-reports/tests/Experiment/SuiteB/` (raw `c468abb`), run sheet `docs/experiment/runs/suite-b.md`, specification `docs/experiment/specification.md`
- [x] Measured for both suites: number of tests, line and branch coverage, mutation score, number of tests that fail against the delivered code: `docs/experiment/results/README.md` (MSI: Suite A 91.67 %, Suite B 75.00 %; no failing test after a helper was renamed so that both suites load)
- [x] Analysis: does either suite find bugs in the delivered code? Why do the suites differ? What do coverage and mutation score say, and what not?: `docs/experiment.md`
- [x] Bugs found are fixed; the better suite is improved until every surviving mutant is killed by an extra test or justified as irrelevant to the domain: no bugs found; Suite B improved (MSI 83.33 %, 14 survivors justified; decisions 8.10, 8.11)

## AI log (`docs/ai-log.md`, max. one page)
- [x] Template table (page 4 of the PDF) and answers: where the AI saved time; where it made errors and how they were noticed (source: `docs/ai-errors.md`): `docs/ai-log.md`

## Submission
- [x] Link to the Git repository (including the pipeline configuration) or zipped source code: on the PDF's title page, `aufgabe-3/` and `.github/` on the tag `aufgabe-3-submission` (set by the student before the upload)
- [x] PDF: pipeline overview as a diagram, screenshots (successful run, blocked pull request, deployment, dashboard and alert), justification of the branching strategy, table of findings and tools, description of the kill switch, results and analysis of the experiment: `submission/documentation.pdf` (24 pages), built by `submission/build.sh` from condensed copies of the docs in `submission/`; the AI log unchanged from `docs/`
- [x] Cloud and development environment info: `docs/environment.md`
- [x] Title page with name and matriculation number; file name `aufgabe_3_<surname>.pdf`: the hand-in copy, built by `submission/build.sh` from the gitignored `title.local.yaml` (2026-12-27)
- [x] Upload to Ilias: by the student on 2026-12-27; the submitted state is the tag `aufgabe-3-submission` (`5f7db3f`)
