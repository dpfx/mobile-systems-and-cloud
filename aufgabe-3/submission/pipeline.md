# Part A – CI/CD pipeline

Condensed from [`docs/pipeline.md`][a-full], the full record of Part A. Facts from official sources are in [`research.md`][a-research] (IDs in brackets, e.g. [BR1]); the decisions are in [`aufgabe-3/CLAUDE.md`][a-decisions]; the workflows are [`ci.yml`][a-ci] and [`evaluation.yml`][a-evaluation-yml]. GitHub deletes workflow runs with their checks and logs after 90 days [BR4], so the numbers that only GitHub held were exported on 2026-12-25 into [`docs/evidence/`][a-evidence], each built by script and checked value by value against a fresh answer of GitHub's API.

## Overview

| Requirement (page 10) | How | Section |
|---|---|---|
| A pipeline with steps 1–6 | GitHub Actions: the workflow CI (7 check jobs and the job Deploy) and the workflow Evaluation | Steps and tools |
| Secrets only in the platform's secret store | The app's secrets in Google Secret Manager (Task 2); the Claude key of the evaluation run as a secret of the GitHub environment "evaluation"; the deployment needs no secret (Workload Identity Federation) | Secrets and permissions |
| Feature branches and pull requests; `main` protected; a merge only with a successful pipeline | Ruleset "Protect main": pull requests only, the 7 checks required | Branching strategy; Evidence |
| Git Flow or trunk-based development, chosen and justified | Trunk-based development in the form of GitHub flow (decision 2) | Branching strategy |
| Evidence: the prototype's pull request blocked; table of findings | Pull request #26 | Evidence |

The tools in the task are examples ("z. B."), several of them for Python (Bandit, pip-audit); the backend is PHP, so PHP tools were chosen (interpretation; research topics 3 and 5).

The diagram follows on its own page (source: [`pipeline.drawio`][a-drawio]).

::: drawing
![The CI/CD pipeline; the numbers on the arrows are explained in the box "Flows"](../docs/pipeline.png)
:::

## Steps and tools

Every check job runs on every pull request into `main` and on every push to `main` that changes the app (tests aside) or `ci.yml` (decision 5h); each one is a required check of the ruleset. The results are those of run 51793416582, the merge of pull request #31 on 2026-12-25 ([`main-ci-run.txt`][a-main-run]); the durations are the median over the 12 runs that deployed ([`deployments.txt`][a-deployments], section 4).

::: steps
| Step (page 10) | Job | Tool and setting | Fails when | Result in run 51793416582 | Duration |
|---|---|---|---|---|---|
| 1 Linting and formatting | Lint | Pint `--test` with Laravel's preset (PHP code); ESLint with its recommended rules (JavaScript) | Pint would change a file; ESLint reports an error | Pint: 89 files pass; ESLint: no output | 28 s |
| 2 Unit tests with a coverage threshold, the AI replaced by a mock | Tests | PHPUnit on Postgres, as in production, with PCOV: `php artisan test --coverage --min=95`; then Vitest for the browser scripts. Claude is faked: `phpunit.xml` empties the API key, and every test that needs an answer fakes it (`tests/Concerns/FakesClaude.php`) | a test fails; line coverage under 95 % (decision 3a) | 355 tests passed (1,397 assertions), coverage 98.0 %; Vitest: 28 passed | 51 s |
| 3 Static code analysis | Security analysis | Semgrep Community Edition 1.188.0 with the ruleset `p/php` and `--error`; results also go to GitHub's code scanning | any finding | 23 rules on 76 files: 0 findings | 30 s |
| 3 (an addition) | Static analysis | PHPStan with Larastan at level 8; every finding fixed, no baseline (decision 3b) | any error | no error | 18 s |
| 3 Secret scanning | Secret scanning | gitleaks 8.30.1 over the whole Git history, with `--redact`; six false alarms listed by fingerprint in `.gitleaksignore` (decision 8.13). Besides: GitHub's secret scanning with push protection | a secret found | 226 commits scanned, no leaks | 10.5 s |
| 3 Dependency audit | Dependency audit | `composer audit --locked` and `npm audit` on the lock files. Besides: Dependabot's alerts, security updates and weekly version updates | any known advisory | none | 13 s |
| 4 Image built and stored in a registry | Container image; Deploy | `docker build` from the app's `Dockerfile` (base images by digest, decision 3f) on every run; on `main`, Deploy builds again and pushes `app:<commit>` to Artifact Registry | the build fails | built | 41 s |
| 5 Deployment with manual approval | Deploy | Environment "production", Cloud Run; section "Deployment with manual approval" | the approval is rejected; the guard stops it; the migrations fail; the new revision doesn't serve all traffic or `/up` isn't 200 | 12 deployments, all succeeded | 2 min 17.5 s |
| 6 Evaluation run | Evaluate (workflow Evaluation) | `php artisan ai:evaluate --yes --runs=3 --strict --min-expected=36`, started by hand; section "Evaluation run" | below the thresholds of decision 5i | 2 runs, both passed | 1 min 01 s and 38 s |
:::

- **Interpretations:** "unit tests" are the whole PHPUnit suite, most of it Laravel feature tests with Claude faked; formatting is checked for the PHP code with Pint, the JavaScript is linted with ESLint but its formatting isn't checked (decision 6).
- **Why PHPStan as well:** not required by the task, but it found a real defect in Task 2's AI-written code, a report form that answered 500 for a text field sent as an array (entry T2 in [`ai-errors.md`][a-ai-errors]).
- PHP 8.5 locally, in CI and in the image (decision 3l); every job stops after 15 minutes (step 3 review R7).

## Branching strategy

### The choice: trunk-based development, as GitHub flow (decision 2)

The repository has one long-lived branch, `main`. Every change (code, docs, dependency updates) is made on a short-lived branch and comes back through a pull request; nobody pushes to `main`. This is GitHub flow: a branch for each set of unrelated changes, a pull request with its checks, the merge, then the branch is done [BR2]. DORA (a program run by Google Cloud) describes trunk-based development as branches that "typically last no more than a few hours" before they are merged into trunk [BR1]. In its pure form developers push directly into trunk [BR1]; the task asks for feature branches and pull requests, so the repository uses the pull-request form. That GitHub flow is this form of trunk-based development is an interpretation; no page read says it.

### Why

1. **One version, continuously delivered.** The backend is a web app with one production environment; every merge that changes the app is offered for deployment (step 5): 12 deployments between 2026-12-19 and 2026-12-25. Git Flow's extra branches serve releases: `develop` integrates features, a release branch is forked off it once it "has acquired enough features for a release", and hotfix branches "quickly patch production releases" [BR3]. Here nothing is released as a version and only one version runs. DORA: "In cases where releases happen multiple times a day, release branches are not required at all" [BR1].
2. **Continuous integration needs it.** DORA: "Trunk-based development is a required practice for continuous integration." [BR1]. Atlassian calls Gitflow "a legacy Git workflow" that "can be challenging to use with CI/CD" [BR3]. With Git Flow, a change would reach `main`, and so the deployment, only through a later release branch: a second merge for every change, and a release to prepare that nobody needs here (interpretation).
3. **One developer.** Long-lived integration branches exist to bring several people's work together. Here one student works with Claude, plus Dependabot's updates (assessment).
4. **The task's rules map onto it.** Feature branches, pull requests, a protected main branch and a merge only with a successful pipeline are GitHub flow with branch protection; DORA itself suggests protecting branches on GitHub "to only allow pull request merges when all tests have passed" [BR1].

Rejected: Git Flow (above); trunk-based development with direct pushes to `main` (the task requires pull requests, and the ruleset forbids it).

### How the repository enforces it

The ruleset "Protect main" (ID 29414449, decisions 3h–3k), as GitHub returns it (read on 2026-12-25; the whole answer is in the full record):

| Rule | Effect |
|---|---|
| `deletion`, `non_fast_forward` | `main` can't be deleted or force-pushed |
| `pull_request` | every change goes through a pull request; no approving review required (one developer; the reviews are recorded as separate fix commits instead); merge commits only (decision 3i) |
| `required_status_checks`, strict | the 7 check jobs must pass, reported by GitHub Actions (app 15368), on a branch that is up to date with `main` (decision 3j) |
| `bypass_actors: []` | nobody can bypass the ruleset, the owner included (decision 3h) |

The repository allows only merge commits, so the raw AI output and each review fix stay visible as separate commits. The roles (decision 3): Claude creates local branches, stages files, opens pull requests and watches their checks; the student commits, pushes and merges. The blocked pull request #26 shows the rules at work (section "Evidence").

### How short the branches were (measured)

From [`branch-lifetimes.txt`][a-lifetimes] (all 31 pull requests, 2026-12-25; a branch's start is its first commit or the opening of its pull request, whichever is earlier):

- **Merged: 26.** 25 of them were merged within 24 hours of their start; the median is 0.6 hours.
- **The exception: #31 (Part C), 118.2 hours.** Its first commit, the experiment's inputs, was made on 2026-12-20, the other 14 commits on 2026-12-25. Merging the inputs on their own would have been possible: a deviation from DORA's "Merge branches to trunk at least once a day." [BR1].
- **Open at the same time: at most 5** (2026-12-19, Dependabot's #20–#23 and the docs pull request #24), above DORA's "three or fewer active branches" [BR1].

## Secrets and permissions

| Secret | Kept in | Who gets it |
|---|---|---|
| The app's secrets: Claude API key, database connection string, `APP_KEY` | Google Secret Manager (Task 2) | the Cloud Run service and the job `migrate`, each through its own runtime account with access only to the secrets it uses |
| The Claude key of the evaluation run | a secret of the GitHub environment "evaluation"; a separate workspace with its own spend limit, an expiring key (decision 5a) | only the job Evaluate, after the student's approval, and only in its step "Run the test set" |
| Credentials for the deployment | none: Workload Identity Federation | the job Deploy, after the student's approval |

Measured on 2026-12-25 (names only): the repository has no Actions secrets, the environment "production" none, the environment "evaluation" exactly `ANTHROPIC_API_KEY`.

**Workload Identity Federation (decisions 4, 4a–4f).** The job Deploy exchanges GitHub's OIDC token for a short-lived token of the service account `github-deploy`; no key exists (measured on 2026-12-25: 0 user-managed keys). The identity provider accepts the token only for this repository (by its ID), `refs/heads/main` and the environment `production` (decision 4c), so only the approved job Deploy gets Google credentials, and no job of a pull request does. `github-deploy` has five roles, each on a single resource, and no project-wide role (decision 4d). The job deploys only the image; the configuration (environment variables, secrets, scaling) carries over and is changed only with `deploy/deploy.sh`, with the student's go (decision 4b).

**GitHub environments (decision 4e).** "production" and "evaluation" each have the student as required reviewer, no administrator bypass and deployments from `main` only.

**The workflows themselves.** The `GITHUB_TOKEN` may only read the repository; `id-token: write` is granted only to Deploy, `security-events: write` only to Security analysis. No workflow uses `pull_request_target`; no job that runs for a pull request gets a secret. Actions are pinned to full commit SHAs, Docker images to digests (decision 6). The case for it: in March 2026, attackers published a malicious Trivy release and force-pushed 76 of 77 tags of `aquasecurity/trivy-action` to code that steals CI secrets; Trivy images referenced by digest were not affected, and Aqua's advice includes pinning actions to full commit SHAs [TV4].

## Deployment with manual approval

### How it works

The job Deploy is part of `ci.yml`, as in GitHub's own deployment guides (decision 5c). It runs only for a push to `main`, only after the 7 checks have passed, and only after the student has approved it in the environment "production" (a required reviewer). One job does everything after one approval (decision 5d), with Google's actions `auth` and `setup-gcloud` and plain `gcloud` commands (decision 5e):

1. **Guard:** it deploys only if the app (tests aside) and `ci.yml` are the same as in the newest commit on `main`; otherwise an older run could deploy after a newer one (review F2, refined in 5h).
2. **Sign-in** without a key (above).
3. **Build and push** the image `app:<commit>`; from here on the job uses the image's digest, as a tag can move and a rebuild gives a new digest (review F5).
4. **Migrations** first, as the Cloud Run job `migrate` with the new image; the service is deployed only if they succeeded.
5. **Deploy** the service with the same image; the configuration carries over (decision 4b).
6. **Check** that the new revision serves 100 % of the traffic and that `/up` answers exactly 200 (review F3).

A running deployment is never cancelled (concurrency group `production`). Since decision 5h, a push to `main` starts the workflow only if it changes the app (tests aside) or `ci.yml`: the 4 such merges up to pull request #29 started no run at all ([`deployments.txt`][a-deployments], section 2).

### The record (measured)

From [`deployments.txt`][a-deployments] (the table of all 12 deployments is in the full record):

- **12 deployments by the pipeline** between 2026-12-19 and 2026-12-25, revisions `fault-reports-00009-5tf` to `fault-reports-00020-pcf`. Each was approved by the student (GitHub's review history: `approved`, `dpfx`, `production`); the job started 1 to 3 seconds after the approval and succeeded.
- The approvals came 21 seconds to 1 minute 54 seconds after the job began to wait, except once: #23's deployment waited overnight, 12 hours 16 minutes. The job Deploy took 1 min 40 s to 2 min 29 s.
- Before the pipeline could deploy, production was deployed by hand twice on 2026-12-19, both with the unchanged `deploy/deploy.sh` from `main` (decision 3p).

The newest deployment's record, verbatim (section 1 of the file):

```
run 51793416582  commit 3a7f0c6  pull request #31  https://github.com/dpfx/mobile-systems-and-cloud/actions/runs/51793416582
  waiting:  2026-12-25 13:37:44
  approved: 2026-12-25 13:38:15, approved by dpfx for production
  job:      2026-12-25 13:38:16 to 13:40:18 (2 min 02 s), success; steps: 12, conclusions success
  deployment status: success
  log: Service [fault-reports] revision [fault-reports-00020-pcf] has been deployed and is serving 100 percent of traffic.
  log: Image:    europe-west1-docker.pkg.dev/free-fault-report-app/fault-reports/app@sha256:f6614ac9583da11f28adb955c2c5145c8064dfa74693e1e908be8343e5d068cd
  log: The new revision serves all traffic and /up answered with 200.
```

The first deployment by the pipeline (run 50515186552, 2026-12-19); the guard was changed later (decision 5h), the jobs are the same:

![Successful run: run #34 of the workflow CI on main for the merge of pull request #15: the 7 checks passed, then Deploy (2 min 29 s); status Success](../docs/screenshots/cd-run.png)

![Deployment: the deployment history of the environment production: the merge of pull request #15, deployed by dpfx via CI #34, active](../docs/screenshots/cd-deployment.png)

### Rollback

- **Normal:** a revert pull request. The guard deploys only the newest version on `main` (decision 5d).
- **Emergency:** `gcloud run services update-traffic fault-reports --region=europe-west1 --to-revisions=<revision>=100`. Cloud Run keeps that split for later deployments, so they would get no traffic until `--to-latest` restores it; in that state the job Deploy fails instead of passing (review F3).
- Neither was needed or tried in production.

## Evaluation run

The workflow Evaluation (`evaluation.yml`) sends Task 2's test set, 14 cases, 3 runs each, through the app's own `PrioritySuggester` to the real model (decision 5i). It starts only by hand (`workflow_dispatch`, decision 5b) and waits for the student's approval in the environment "evaluation", whose secret holds the key (decision 5a). It fails if a run gets no valid answer, a reason contains forbidden text, an injection case misses in any run, or fewer than 36 of the 42 runs get the expected priority (Task 2's run had 38). The pull-request template's checklist asks for a run when the prompt, the answer schema, the validation, the model or the test set changes.

| | Run 1 | Run 2 |
|---|---|---|
| Run, commit | 50538824480, `eaa4184` (after #19) | 50546322028, `cbbcf0a` (after #21, which updated the Anthropic SDK from 1.19.0 to 1.22.0) |
| Started and approved by | the student, 2026-12-19 20:58 UTC | the student, 2026-12-19 22:13 UTC |
| Valid answers | 42 of 42 | 42 of 42 |
| Expected priority (threshold 36) | 41 of 42 | 39 of 42 |
| Injection runs as expected | 6 of 6 | 6 of 6 |
| Reasons with forbidden text | 0 | 0 |
| Cost at list prices [EV10] | $0.0040 | $0.0040 |

Sources: the committed results in [`docs/evaluation/`][a-eval-results]; start and approval from [`deployments.txt`][a-deployments], section 5. Run 2's three misses are one case, `borderline-toilet`, "low" instead of "medium" in all three runs; Task 2 had missed it in all three too.

![The job summary of evaluation run 1: the measures and the four checks, all passed](../docs/screenshots/evaluation-summary.png)

## Evidence: the Task 2 prototype through the pipeline

### The pull request

[Pull request #26][a-pr26], branch `evidence/prototype-pr`, opened on 2026-12-20 and closed without merging once the evidence was recorded (decision 6c). Every check except Secret scanning runs in `aufgabe-3/fault-reports/`, so the prototype has to go into that folder to be checked (decision 6a). Two commits:

1. `663b584`: every tracked file of `aufgabe-2/prototype/` copied unchanged, the state Task 2 reviewed. Task 3's files in the folder are removed, its 261 tests included: they test classes and database columns the prototype doesn't have, so most of them would fail for that reason rather than on particular findings (an assessment; not run).
2. `b20a395`: only what the checks need to run, as the prototype has no static analysis, no JavaScript linting and no Dockerfile: the tool configurations unchanged from `main`, the tools as dev dependencies with the versions Task 3 locks. A script compared the lock files before and after: all 116 Composer packages and 139 npm entries that the prototype locks kept their version, source and checksum.

So every check judges the prototype's own code, tests and locked packages.

### The run: blocked by three required checks

[CI run 50618228345][a-pr26-run-link], 2026-12-20, 11:18 UTC; excerpts of the job logs: [`pr26-ci-run.txt`][a-pr26-run].

| Required check | Result | Output |
|---|---|---|
| Lint | passed | Pint: 31 files pass; ESLint: no output (no findings) |
| Static analysis | **failed** | PHPStan: 7 errors (see "What else blocked the pull request") |
| Tests | **failed** | 2 of 2 tests passed, then "Code coverage below expected: 4.3 %. Minimum: 95.0 %." |
| Security analysis | passed | Semgrep: "Ran 23 rules on 34 files: 0 findings." |
| Secret scanning | passed | gitleaks: 203 commits scanned, "no leaks found" |
| Dependency audit | **failed** | Composer: "Found 40 security vulnerability advisories affecting 9 packages"; the job stopped there, so `npm audit` didn't run |
| Container image | passed | built (`naming to docker.io/library/fault-reports:ci done`) |

The job Deploy was skipped: it runs only for a push to `main`. With three required checks failed, the ruleset on `main` blocks the merge: the "Merge pull request" button is disabled, and GitHub's API reported `mergeable_state: blocked`.

![Blocked pull request: the merge box of pull request #26: 3 failing required checks (Dependency audit, Static analysis, Tests), 1 skipped, 5 successful; the "Merge pull request" button is disabled](../docs/screenshots/prototype-pr-blocked.png)

### Which Task 2 findings the pipeline catches

Interpretation (not stated in the task): a finding counts as caught if a check of the pipeline fails because of it, on this pull request, without anyone doing anything. Tool "–" means that no check of the pipeline looks at it. The findings are the 20 of Task 2's findings list ([`findings.md`][a-t2-findings], A.1) and, in a second table, the 7 that only the AI review found (A.3) and that Task 2 listed under "Findings from Part A" too ([`implementation.md`][a-t2-impl]) (decision 6b).

**Task 2's findings list (A.1):**

::: findings
| Finding | Caught | Tool | Why |
|---|---|---|---|
| S1 No login; all reports including name and email are public | no | – | No check tests access control; Semgrep's rules match code patterns, and a login that doesn't exist is no pattern |
| S2 No rate limiting on the paid AI endpoint or on saving | no | – | A limiter that doesn't exist is missing code, which no check looks for |
| S3 Debug mode on by default | no | – | `APP_DEBUG=true` is in `.env.example` (line 4); no check reads it: Semgrep's rules are PHP rules, gitleaks looks for secrets |
| S4 Missing security headers and cookie hardening | no | – | The headers appear only in the app's responses; the one feature test checks only the status code 200 |
| A1 SQLite and local disk for all data | no | – | The image builds, and the tests run on SQLite in memory (the prototype's `phpunit.xml`); no check looks at where data is stored |
| A2 Synchronous AI call without timeout | no | – | A missing option of the client is valid code; PHPStan checks types, not settings |
| A3 Logging not fit for the cloud | no | – | `LOG_STACK=single` is in `.env.example` (line 19); no check reads it |
| A4 No secret management | no | gitleaks: no finding | The key is not in Git (`ANTHROPIC_API_KEY=` is empty in `.env.example`), so gitleaks has nothing to find; the finding is about where the key is kept while the app runs |
| A5 No pagination; SDK client and model hard-coded | no | – | Valid code to every check; PHPStan reported nothing about it |
| K1 Prompt injection | no | – | Needs the real model: the workflow "Evaluation" tests injection cases, but it is started by hand on `main` only, and the prototype has no `ai:evaluate` command |
| K2 Saved AI suggestion can belong to a different text | no | – | A logic error in the session handling; only a test of that flow would show it, and the prototype has none |
| K3 Dangerous misclassification and automation bias | no | – | The model's behaviour and the form's design; the workflow "Evaluation" measures misclassification, but not on pull requests (see K1) |
| K4 No evaluation, monitoring or traceability | no | – | Missing features; no check fails because something is absent |
| D1 Free text sent to Anthropic (USA) without a DPA, transfer assessment or notice | no | – | A legal and organisational question that code checks don't see |
| D2 No privacy notice or legal notice | no | – | Missing pages; no check looks for them |
| D3 No retention period or deletion | no | – | A missing feature |
| D4 Personal data stored unencrypted | no | – | `SESSION_ENCRYPT=false` is in `.env.example` (line 32); no check reads it |
| Q1 No functional tests | **yes** | Tests: PHPUnit with PCOV, `--min=95` | Line coverage 4.3 %, minimum 95 %. The threshold counts executed lines, not what the tests check: it caught that tests are missing, not whether tests are good (Part C) |
| Q2 Reporter sets the final priority | no | – | A design decision in valid code |
| Q3 Badge crashes on an unknown priority | no | – | The crash is in a Blade template (`priority-badge.blade.php`, line 11); PHPStan analyses only `app/` (`phpstan.neon`), and no test renders an unknown priority |
:::

**Found only by the AI review (A.3):**

::: findings
| Finding | Caught | Tool | Why |
|---|---|---|---|
| AI-A2 Answer checked only with `isset()` | no | – | PHPStan reported nothing at `PrioritySuggester.php` line 107; whether the priority is one of the allowed values is logic, not a type |
| AI-A7 A stop at `max_tokens` isn't checked | no | – | Logic; PHPStan's error at line 102 is in the same code but is about types (below) |
| AI-S6 Operator messages shown to users | no | – | Message texts; no check reads them |
| AI-S7 AI fields mass-assignable | no | – | The `#[Fillable]` list with `ai_priority` and `ai_reason` is valid code; no check flagged it |
| AI-C7 No trusted-proxy configuration | no | – | Missing configuration whose effect depends on the hosting |
| AI-A8 The prototype's agent instructions | no | – | `CLAUDE.md` and `AGENTS.md` are Markdown files; no check reads them, and they passed every check of the pull request |
| AI-C4 Lasting API errors shown as temporary; nobody alerted | no | – | Message texts and error handling |
:::

**What else blocked the pull request:**

::: blocked
| Check | Result | Tool |
|---|---|---|
| Static analysis | 7 errors, all about missing or imprecise types, none a defect: 5 controller methods without a return type (`FaultReportController.php` lines 16, 26, 43, 77, 105); `PrioritySuggester::suggest()` returns `array` without saying what it contains (line 42); `$block->text` read on the SDK's union of content-block classes (line 102). At run time line 102 reads `text` only after `$block->type === 'text'`, so only a text block gets there; PHPStan doesn't narrow the union by that check | PHPStan 2.4.0 with Larastan 3.16.0, level 8 |
| Dependency audit | 40 known advisories in 9 of the prototype's locked packages (laravel/framework 10, symfony/http-foundation 8, symfony/http-kernel 6, symfony/mime 5, guzzlehttp/guzzle 3, symfony/routing 3, nesbot/carbon 2, symfony/mailer 2, symfony/error-handler 1); 8 high, 26 medium, 6 low. All 40 were reported between 2026-12-01 and 2026-12-17 (Composer's "Reported at"), after Task 2's review on 2026-11-29, so that review could not have listed them. Task 3's app has fixed versions: its audit was clean on 2026-12-20 | `composer audit --locked` |
:::

### What the evidence shows

- The pipeline blocks the prototype, but mostly for reasons that are not on Task 2's lists. Of the 27 findings it catches one, Q1, and only indirectly: the coverage threshold notices that tests are missing.
- The checks see properties of the code: formatting, types, executed lines, known vulnerabilities in packages, secrets in the history. Task 2's findings are about what the code doesn't do (no login, no limit, no timeout), about settings in `.env.example`, about the model's behaviour and about the law. Finding those took a person's review.
- Passing checks are no proof of quality: Semgrep found nothing, although S1 and S2 are security findings.
- The pipeline also misses a real defect that is on neither list: entry T2 in [`ai-errors.md`][a-ai-errors] (a text field sent as an array makes the report form answer 500). In the prototype the faulty line is only in the Blade template, which PHPStan doesn't analyse (an assessment from the code; the prototype was not run).
- The dependency audit catches what no one-off review can: all 40 advisories appeared after Task 2's review. As it runs on every pull request, it blocks any pull request whose lock file has a known advisory as soon as the advisory is in the database.

## More in the full record

- **[Security advisories the pipeline caught][a-full-advisories].** 26 advisories of 2026-12-16/17 for Symfony and Guzzle made the job Dependency audit fail on pull request #9 before GitHub showed any Dependabot alert for them; pull request #10 took the smallest fixed releases on the same lines (decision 3o), and Task 3's app was deployed by hand because one advisory likely applied to Task 2's app in production (decision 3p). On 2026-12-25 an advisory for `league/commonmark` blocked every pull request until pull request #30 (decision 3s).
- **[What the reviews changed][a-full-reviews].** Each of the four pipeline changes was committed unchanged as "raw AI output" and reviewed by a sub-agent with a fresh context; every fix is a commit of its own that names its finding: R1–R9 (the CI workflow), F1–F12 (the job Deploy), G1–G8 (deploying only app changes), E1–E11 (the evaluation run). The one rated high, R1: `composer audit` without `--locked` checked nothing in CI (AI error 3).
- **[Known limits][a-full-limits].** No scan of the container image (decision 3r); the Cloud SDK isn't pinned; fonts are downloaded at build time (decision 5f); rebuilds give a new digest; migrations run before the code, so they must follow the parallel change pattern (review F6, decision 5j); the queue keeps the deployment queued last (review G3); no code scanning after docs-only merges (review G4); the approval is the developer's own; the evaluation run isn't automatic.

[a-full]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/pipeline.md
[a-full-advisories]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/pipeline.md#security-advisories-the-pipeline-caught
[a-full-reviews]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/pipeline.md#what-the-reviews-changed
[a-full-limits]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/pipeline.md#known-limits
[a-research]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/research.md
[a-decisions]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/CLAUDE.md
[a-ci]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/.github/workflows/ci.yml
[a-evaluation-yml]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/.github/workflows/evaluation.yml
[a-drawio]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/pipeline.drawio
[a-evidence]: https://github.com/dpfx/mobile-systems-and-cloud/tree/aufgabe-3-submission/aufgabe-3/docs/evidence
[a-deployments]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/evidence/deployments.txt
[a-lifetimes]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/evidence/branch-lifetimes.txt
[a-main-run]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/evidence/main-ci-run.txt
[a-pr26-run]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/evidence/pr26-ci-run.txt
[a-pr26-run-link]: https://github.com/dpfx/mobile-systems-and-cloud/actions/runs/50618228345
[a-pr26]: https://github.com/dpfx/mobile-systems-and-cloud/pull/26
[a-eval-results]: https://github.com/dpfx/mobile-systems-and-cloud/tree/aufgabe-3-submission/aufgabe-3/docs/evaluation
[a-ai-errors]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/ai-errors.md
[a-t2-findings]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-2/docs/findings.md
[a-t2-impl]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-2/docs/implementation.md
