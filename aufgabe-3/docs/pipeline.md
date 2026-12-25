# Pipeline – Task 3, Part A

The full record of Part A: the pipeline and its steps, the branching strategy, secrets and permissions, the deployment with manual approval, the evaluation run, the evidence that the pipeline blocks the Task 2 prototype, and what the security advisories and the reviews changed. Facts from official sources are in [`research.md`](research.md) (IDs in brackets, e.g. [BR1]); the decisions are in [`../CLAUDE.md`](../CLAUDE.md); the workflows are [`ci.yml`](../../.github/workflows/ci.yml) and [`evaluation.yml`](../../.github/workflows/evaluation.yml). GitHub deletes workflow runs with their checks and logs after 90 days [BR4], so the numbers that only GitHub held were exported on 2026-12-25 into [`evidence/`](evidence/): [`deployments.txt`](evidence/deployments.txt) (every deployment and evaluation run), [`branch-lifetimes.txt`](evidence/branch-lifetimes.txt) (every pull request) and [`main-ci-run.txt`](evidence/main-ci-run.txt) (a successful run on `main`), each built by script and checked value by value against a fresh answer of GitHub's API.

The task (handout, page 10):

> Richten Sie für Ihr Backend eine Pipeline ein (z. B. GitHub Actions oder GitLab CI/CD) mit mindestens diesen Schritten:
> 1. Linting und Formatierung
> 2. Unit-Tests mit Coverage-Schwelle (z. B. 80 %); der KI-Dienst wird in den Tests durch einen Mock ersetzt
> 3. Sicherheitsprüfungen: statische Codeanalyse (z. B. Bandit, Semgrep oder CodeQL), Secret-Scanning (z. B. gitleaks) und Prüfung der Abhängigkeiten auf bekannte Schwachstellen (z. B. pip-audit, npm audit, Dependabot)
> 4. Build eines Container-Images und Ablage in einer Registry
> 5. Deployment in eine Cloud-Umgebung Ihrer Wahl (PaaS, CaaS oder FaaS) mit manueller Freigabe für die Produktion (Continuous Delivery). Hinweis: Pflicht-Reviewer für Environments gibt es bei GitHub Free und Pro nur in öffentlichen Repositories; in einem privaten Repository starten Sie den Produktions-Job stattdessen von Hand (workflow_dispatch, nur auf main)
> 6. Evaluationslauf: Ihr Testset aus Aufgabe 2 als automatisierter Regressionstest gegen das echte Modell, manuell auslösbar oder zeitgesteuert
>
> Secrets liegen ausschließlich im Secret-Store der Plattform.
>
> Arbeiten Sie mit Feature-Branches und Pull Requests. Der Hauptbranch ist geschützt, ein Merge ist nur mit erfolgreicher Pipeline möglich. Wählen Sie Git Flow oder Trunk-based Development und begründen Sie die Wahl.

("Set up a pipeline for your backend (e.g. GitHub Actions or GitLab CI/CD) with at least these steps: 1. linting and formatting; 2. unit tests with a coverage threshold (e.g. 80 %), the AI service replaced by a mock in the tests; 3. security checks: static code analysis (e.g. Bandit, Semgrep or CodeQL), secret scanning (e.g. gitleaks) and a check of the dependencies for known vulnerabilities (e.g. pip-audit, npm audit, Dependabot); 4. build of a container image, stored in a registry; 5. deployment to a cloud environment of your choice (PaaS, CaaS or FaaS) with manual approval for production (Continuous Delivery). Note: required reviewers for environments exist on GitHub Free and Pro only in public repositories; in a private repository, start the production job by hand instead (workflow_dispatch, only on main); 6. evaluation run: your test set from Task 2 as an automated regression test against the real model, started by hand or on a schedule. Secrets are kept only in the platform's secret store. Work with feature branches and pull requests. The main branch is protected; a merge is only possible with a successful pipeline. Choose Git Flow or trunk-based development and justify the choice.")

## Overview

![The pipeline: a short-lived branch and Dependabot's updates go into pull requests; the workflow CI runs 7 checks; the ruleset on main lets the student merge only when all pass; the merge commit runs the checks again and the job Deploy, which waits for the student's approval, signs in to Google Cloud without a key and deploys the image to Cloud Run; the workflow Evaluation, started by hand and approved, sends the Task 2 test set to the Claude API](pipeline.png)

Source of the diagram: [`pipeline.drawio`](pipeline.drawio) (draw.io).

| Requirement (page 10) | How | Section |
|---|---|---|
| A pipeline with steps 1–6 | GitHub Actions: the workflow CI (7 check jobs and the job Deploy) and the workflow Evaluation | Steps and tools |
| Secrets only in the platform's secret store | The app's secrets in Google Secret Manager (Task 2); the Claude key of the evaluation run as a secret of the GitHub environment "evaluation"; the deployment needs no secret (Workload Identity Federation) | Secrets and permissions |
| Feature branches and pull requests; `main` protected; a merge only with a successful pipeline | Ruleset "Protect main": pull requests only, the 7 checks required | Branching strategy; Evidence |
| Git Flow or trunk-based development, chosen and justified | Trunk-based development in the form of GitHub flow (decision 2) | Branching strategy |
| Evidence: the prototype's pull request blocked; table of findings | Pull request #26 | Evidence |

The tools in the task are examples ("z. B."), several of them for Python (Bandit, pip-audit); the backend is PHP, so PHP tools were chosen (interpretation, `../CLAUDE.md`; research topics 3 and 5).

Screenshots of a successful run and of a deployment: `screenshots/cd-run.png` and `screenshots/cd-deployment.png` (section "Deployment with manual approval"); the blocked pull request: `screenshots/prototype-pr-blocked.png` (section "Evidence").

## Steps and tools

Every check job runs on every pull request into `main` and on every push to `main` that changes the app (tests aside) or `ci.yml` (decision 5h); each one is a required check of the ruleset. The results are those of run 51793416582, the merge of pull request #31 on 2026-12-25 ([`evidence/main-ci-run.txt`](evidence/main-ci-run.txt)); the durations are the median over the 12 runs that deployed ([`evidence/deployments.txt`](evidence/deployments.txt), section 4).

| Step (page 10) | Job | Tool and setting | Fails when | Result in run 51793416582 | Duration |
|---|---|---|---|---|---|
| 1 Linting and formatting | Lint | Pint `--test` with Laravel's preset (PHP code); ESLint with its recommended rules (JavaScript) | Pint would change a file; ESLint reports an error | Pint: 89 files pass; ESLint: no output | 28 s |
| 2 Unit tests with a coverage threshold, the AI replaced by a mock | Tests | PHPUnit on Postgres, as in production, with PCOV: `php artisan test --coverage --min=95`; then Vitest for the browser scripts. Claude is faked: `phpunit.xml` empties the API key, and every test that needs an answer fakes it (`tests/Concerns/FakesClaude.php`) | a test fails; line coverage under 95 % (decision 3a) | 355 tests passed (1,397 assertions), coverage 98.0 %; Vitest: 28 passed | 51 s |
| 3 Static code analysis | Security analysis | Semgrep Community Edition 1.188.0 with the ruleset `p/php` and `--error`; results also go to GitHub's code scanning | any finding | 23 rules on 76 files: 0 findings | 30 s |
| 3 (an addition) | Static analysis | PHPStan with Larastan at level 8; every finding fixed, no baseline (decision 3b) | any error | no error | 18 s |
| 3 Secret scanning | Secret scanning | gitleaks 8.30.1 over the whole Git history, with `--redact`; six false alarms listed by fingerprint in `.gitleaksignore` (decision 8.13). Besides: GitHub's secret scanning with push protection (repository setting) | a secret found | 226 commits scanned, no leaks | 10.5 s |
| 3 Dependency audit | Dependency audit | `composer audit --locked` and `npm audit` on the lock files. Besides: Dependabot's alerts, security updates and weekly version updates (`.github/dependabot.yml`) | any known advisory | none | 13 s |
| 4 Image built and stored in a registry | Container image; Deploy | `docker build` from the app's `Dockerfile` (base images by digest, decision 3f) on every run; on `main`, Deploy builds again and pushes `app:<commit>` to Artifact Registry (`europe-west1-docker.pkg.dev/free-fault-report-app/fault-reports/app`) | the build fails | built | 41 s |
| 5 Deployment with manual approval | Deploy | Environment "production", Cloud Run; section "Deployment with manual approval" | the approval is rejected; the guard stops it; the migrations fail; the new revision doesn't serve all traffic or `/up` isn't 200 | 12 deployments, all succeeded | 2 min 17.5 s |
| 6 Evaluation run | Evaluate (workflow Evaluation) | `php artisan ai:evaluate --yes --runs=3 --strict --min-expected=36`, started by hand; section "Evaluation run" | below the thresholds of decision 5i | 2 runs, both passed | 1 min 01 s and 38 s |

Notes:

- **Interpretations** (`../CLAUDE.md`): "unit tests" are the whole PHPUnit suite, most of it Laravel feature tests with Claude faked; formatting is checked for the PHP code with Pint, the JavaScript is linted with ESLint but its formatting isn't checked (decision 6).
- **Why PHPStan as well:** not required by the task, but it found a real defect in Task 2's AI-written code, a report form that answered 500 for a text field sent as an array (entry T2 in [`ai-errors.md`](ai-errors.md)).
- **Same versions everywhere:** PHP 8.5 locally, in CI and in the image (decision 3l); Node 26.
- **Limits per job:** every job stops after 15 minutes (step 3 review R7); see "Secrets and permissions" for the token permissions and the pins.

## Branching strategy

### The choice: trunk-based development, as GitHub flow (decision 2)

The repository has one long-lived branch, `main`. Every change (code, docs, dependency updates) is made on a short-lived branch and comes back through a pull request; nobody pushes to `main`. This is GitHub flow: a branch for each set of unrelated changes, a pull request with its checks, the merge, then the branch is done [BR2]. DORA (a program run by Google Cloud) describes trunk-based development as branches that "typically last no more than a few hours" before they are merged into trunk [BR1]. In its pure form developers push directly into trunk [BR1]; the task asks for feature branches and pull requests, so the repository uses the pull-request form. That GitHub flow is this form of trunk-based development is an interpretation; no page read says it (research topic 15, Gaps).

### Why

1. **One version, continuously delivered.** The backend is a web app with one production environment; every merge that changes the app is offered for deployment (step 5): 12 deployments between 2026-12-19 and 2026-12-25 ([`evidence/deployments.txt`](evidence/deployments.txt)). Git Flow's extra branches serve releases: `develop` integrates features, a release branch is forked off it once it "has acquired enough features for a release", and hotfix branches "quickly patch production releases" [BR3]. Here nothing is released as a version and only one version runs. DORA: "In cases where releases happen multiple times a day, release branches are not required at all" [BR1].
2. **Continuous integration needs it.** DORA: "Trunk-based development is a required practice for continuous integration." [BR1]. Atlassian calls Gitflow "a legacy Git workflow" that "can be challenging to use with CI/CD" [BR3]. With Git Flow, a change would reach `main`, and so the deployment, only through a later release branch: a second merge for every change, and a release to prepare that nobody needs here (interpretation).
3. **One developer.** Long-lived integration branches exist to bring several people's work together. Here one student works with Claude, plus Dependabot's updates (assessment).
4. **The task's rules map onto it.** Feature branches, pull requests, a protected main branch and a merge only with a successful pipeline are GitHub flow with branch protection; DORA itself suggests protecting branches on GitHub "to only allow pull request merges when all tests have passed" [BR1].

Rejected: Git Flow (above); trunk-based development with direct pushes to `main` (the task requires pull requests, and the ruleset forbids it).

### How the repository enforces it

The ruleset "Protect main" (ID 29414449, decisions 3h–3k), as GitHub returns it (read on 2026-12-25 with `gh api repos/dpfx/mobile-systems-and-cloud/rulesets/29414449`):

```json
{
  "name": "Protect main",
  "target": "branch",
  "enforcement": "active",
  "bypass_actors": [],
  "current_user_can_bypass": "never",
  "conditions": { "ref_name": { "include": ["~DEFAULT_BRANCH"], "exclude": [] } },
  "rules": [
    { "type": "deletion" },
    { "type": "non_fast_forward" },
    {
      "type": "pull_request",
      "parameters": {
        "allowed_merge_methods": ["merge"],
        "dismiss_stale_reviews_on_push": false,
        "require_code_owner_review": false,
        "require_extra_approval_for_unattributed_changes": true,
        "require_last_push_approval": false,
        "required_approving_review_count": 0,
        "required_review_thread_resolution": false,
        "required_reviewers": []
      }
    },
    {
      "type": "required_status_checks",
      "parameters": {
        "do_not_enforce_on_create": false,
        "required_status_checks": [
          { "context": "Lint", "integration_id": 15368 },
          { "context": "Static analysis", "integration_id": 15368 },
          { "context": "Tests", "integration_id": 15368 },
          { "context": "Security analysis", "integration_id": 15368 },
          { "context": "Secret scanning", "integration_id": 15368 },
          { "context": "Dependency audit", "integration_id": 15368 },
          { "context": "Container image", "integration_id": 15368 }
        ],
        "strict_required_status_checks_policy": true
      }
    }
  ]
}
```

| Rule | Effect |
|---|---|
| `deletion`, `non_fast_forward` | `main` can't be deleted or force-pushed |
| `pull_request` | every change goes through a pull request; no approving review required (one developer; the reviews are recorded as separate fix commits instead); merge commits only (decision 3i) |
| `required_status_checks`, strict | the 7 check jobs must pass, reported by GitHub Actions (app 15368), on a branch that is up to date with `main` (decision 3j) |
| `bypass_actors: []` | nobody can bypass the ruleset, the owner included (decision 3h) |

Two fields in the answer were not in the request of 2026-12-13 and come from GitHub: `require_extra_approval_for_unattributed_changes` asks for one more approval when Copilot opens a pull request that isn't attributed to a person, and "has no effect if the ruleset requires zero approvals"; `required_reviewers` per file is "not available on user-owned repositories" [BR9].

The repository allows only merge commits (`allow_squash_merge: false`, `allow_rebase_merge: false`, read on 2026-12-25), so the raw AI output and each review fix stay visible as separate commits (`../../CLAUDE.md`, "Git workflow"). The roles (decision 3): Claude creates local branches, stages files, opens pull requests and watches their checks; the student commits, pushes and merges. The blocked pull request #26 shows the rules at work (section "Evidence").

### How short the branches were (measured)

From [`evidence/branch-lifetimes.txt`](evidence/branch-lifetimes.txt) (all 31 pull requests, 2026-12-25). A branch's start is its first commit or the opening of its pull request, whichever is earlier.

- **Merged: 26.** 25 of them were merged within 24 hours of their start; the median is 0.6 hours. The student's 19 pull requests: median 0.3 hours. Dependabot's 7: median 1.4 hours, the longest 18.3 hours (#22, PHPUnit 13, held until Part C had tested it, decisions 3m and 8.2).
- **The exception: #31 (Part C), 118.2 hours.** Its first commit, the experiment's inputs, was made on 2026-12-20; the other 14 commits followed on 2026-12-25 within 1 hour 34 minutes, and the merge the same day. Merging the inputs on their own on 2026-12-20 would have been possible (docs and a test configuration that CI doesn't use, decision 8.3): a deviation from DORA's "Merge branches to trunk at least once a day." [BR1].
- **Closed without merging: 5.** #3 (PHPUnit 13.5.2, held for Part C, decision 3m; after 151.6 hours Dependabot replaced it with #22), #6–#8 (Dependabot's security updates on Task 2's frozen folders, closed after 0.2 hours, decision 3n) and #26 (the evidence, 0.2 hours).
- **Open at the same time: at most 5** (2026-12-19, 21:14 UTC: Dependabot's #20–#23, opened within one minute, and the docs pull request #24), above DORA's "three or fewer active branches" [BR1]; Dependabot's four were merged one by one, the last after 18.3 hours.
- **What the numbers don't show:** drafts stay uncommitted until the student has reviewed them, so the work before a branch's first commit isn't counted.

## Secrets and permissions

| Secret | Kept in | Who gets it |
|---|---|---|
| The app's secrets: Claude API key, database connection string, `APP_KEY` | Google Secret Manager (Task 2) | the Cloud Run service and the job `migrate`, each through its own runtime account with access only to the secrets it uses (research topic 9) |
| The Claude key of the evaluation run | a secret of the GitHub environment "evaluation"; a separate workspace with its own spend limit, an expiring key (decision 5a) | only the job Evaluate, after the student's approval, and only in its step "Run the test set" |
| Credentials for the deployment | none: Workload Identity Federation | the job Deploy, after the student's approval |

Measured on 2026-12-25 (names only): the repository has no Actions secrets, the environment "production" none, the environment "evaluation" exactly `ANTHROPIC_API_KEY`.

**Workload Identity Federation (decisions 4, 4a–4f; research topics 2 and 9).** The job Deploy exchanges GitHub's OIDC token for a short-lived token of the service account `github-deploy`; no key exists (measured on 2026-12-25: 0 user-managed keys). The identity provider accepts the token only for this repository (by its ID), `refs/heads/main` and the environment `production` (decision 4c), so only the approved job Deploy gets Google credentials, and no job of a pull request does. `github-deploy` has five roles, each on a single resource: Artifact Registry Writer on the image repository, Cloud Run Developer on the service and on the job `migrate`, Service Account User on their two runtime accounts; no project-wide role (decision 4d). It can push to the registry and change, run and delete the job and the service, which includes deploying any image under their two runtime accounts and so reaching their secrets; it can't change IAM policies or act as any other account (step 5 review F4, comment in `ci.yml`). Developer instead of Admin: the job deploys only the image, and the configuration (environment variables, secrets, scaling) carries over and is changed only with `deploy/deploy.sh`, with the student's go (decision 4b). The pool lives in the app's own project, not in a dedicated one as Google recommends (decision 4a). The project ID and number are in the workflow in plain text, as in Google's examples: they aren't credentials (decision 4f).

**GitHub environments (decision 4e).** "production" and "evaluation" each have the student as required reviewer, self-review prevention off (the only reviewer starts the runs), no administrator bypass and deployments from `main` only:

![GitHub's list of environments: evaluation and production, each with 2 protection rules](screenshots/github-environments.png)

**The workflows themselves.**

- The `GITHUB_TOKEN` may only read the repository; `id-token: write` is granted only to Deploy, `security-events: write` only to Security analysis (for the SARIF upload).
- Every checkout uses `persist-credentials: false`; no workflow uses `pull_request_target`; no job that runs for a pull request gets a secret.
- Actions are pinned to full commit SHAs, Docker images to digests (decision 6). The case for it: in March 2026, attackers published a malicious Trivy release and force-pushed 76 of 77 tags of `aquasecurity/trivy-action` to code that steals CI secrets; Trivy images referenced by digest were not affected, and Aqua's advice includes pinning actions to full commit SHAs [TV4] (research topic 8, decision 3r). Dependabot keeps the pinned actions and the `Dockerfile`'s base images current (decisions 3f, 3g); the images used in the workflow (Postgres, Semgrep, gitleaks) are updated by hand (step 3 review R3).

## Deployment with manual approval

### How it works

The job Deploy is part of `ci.yml`, as in GitHub's own deployment guides (decision 5c [CD10–CD12]). It runs only for a push to `main`, only after the 7 checks have passed, and only after the student has approved it in the environment "production" (a required reviewer [CD6, CD7]). One job does everything after one approval (decision 5d), with Google's actions `auth` and `setup-gcloud` and plain `gcloud` commands, as in `deploy/deploy.sh` (decision 5e):

1. **Guard:** it deploys only if the app (tests aside) and `ci.yml` are the same as in the newest commit on `main`; otherwise an older run could deploy after a newer one (step 5 review F2, refined in 5h).
2. **Sign-in** without a key (above).
3. **Build and push** the image `app:<commit>`; from here on the job uses the image's digest, as a tag can move and a rebuild gives a new digest (review F5).
4. **Migrations** first, as the Cloud Run job `migrate` with the new image; the service is deployed only if they succeeded.
5. **Deploy** the service with the same image; the configuration carries over (decision 4b).
6. **Check** that the new revision serves 100 % of the traffic and that `/up` answers exactly 200 (review F3).

A running deployment is never cancelled (concurrency group `production`). Since decision 5h, a push to `main` starts the workflow only if it changes the app (tests aside) or `ci.yml`: the 4 merges since then that changed nothing in these paths started no run at all (section 2 of the evidence).

### The record (measured)

All 12 deployments by the pipeline ([`evidence/deployments.txt`](evidence/deployments.txt), section 1):

| Revision | Pull request | Commit | Approved (UTC) | Job Deploy |
|---|---|---|---|---|
| `fault-reports-00009-5tf` | #15 the job Deploy | `52d6136` | 2026-12-19 17:09 | 2 min 29 s |
| `fault-reports-00010-tmb` | #16 docs (before 5h) | `34ebc31` | 2026-12-19 17:26 | 2 min 08 s |
| `fault-reports-00011-chn` | #17 decision 5h | `5b7e8b6` | 2026-12-19 19:52 | 2 min 26 s |
| `fault-reports-00012-5c4` | #19 the workflow Evaluation | `eaa4184` | 2026-12-19 20:52 | 2 min 18 s |
| `fault-reports-00013-ghp` | #20 Dependabot: GitHub Actions | `514c99b` | 2026-12-19 21:55 | 2 min 22 s |
| `fault-reports-00014-kvn` | #21 Dependabot: Composer packages | `cbbcf0a` | 2026-12-19 22:05 | 2 min 20 s |
| `fault-reports-00015-dsf` | #23 Dependabot: npm packages | `e0d82f6` | 2026-12-20 10:34 | 2 min 02 s |
| `fault-reports-00016-xn6` | #25 Dependabot: GitHub Actions | `1b7a195` | 2026-12-20 12:06 | 1 min 40 s |
| `fault-reports-00017-vcd` | #28 monitoring (Part B) | `8ae56c1` | 2026-12-20 13:04 | 2 min 17 s |
| `fault-reports-00018-g5m` | #22 Dependabot: PHPUnit 13 | `682eb48` | 2026-12-20 15:10 | 2 min 20 s |
| `fault-reports-00019-vph` | #30 security fix `league/commonmark` | `c3e482e` | 2026-12-25 13:18 | 2 min 03 s |
| `fault-reports-00020-pcf` | #31 Part C | `3a7f0c6` | 2026-12-25 13:38 | 2 min 02 s |

- Each was approved by the student (GitHub's review history: `approved`, `dpfx`, `production`); the job started 1 to 3 seconds after the approval (the deployment's status "queued", research topic 15, Gaps) and succeeded; its log ends with "The new revision serves all traffic and /up answered with 200."
- The approvals came 21 seconds to 1 minute 54 seconds after the job began to wait, except once: #23's deployment waited overnight, 12 hours 16 minutes.
- #31 deployed although Part C changed no code of the app: in the app folder it changed the tests and `phpunit.xml`, which lies outside `tests/` and so passes the filter of decision 5h, although `.dockerignore` keeps it out of the image.
- Before the pipeline could deploy, production was deployed by hand twice on 2026-12-19, both with the unchanged `deploy/deploy.sh` from `main` (decision 3p): `fault-reports-00007-bkx`, Task 2's app rebuilt with PHP 8.3.38, and `fault-reports-00008-pn7`, Task 3's app (research topic 6). Cloud Run names `github-deploy` as the creator of revisions 00009 to 00020 and another account for 00001 to 00008 (section 3 of the evidence).
- Beyond the job's own check, Claude compared the service's and the job's configuration before and after each deployment (environment values as hashes, never printed): each time only the image and Cloud Run's bookkeeping fields had changed. This is recorded in the session notes only, not committed.

The first deployment by the pipeline (run 50515186552, 2026-12-19); the guard was changed later (decision 5h), the jobs are the same:

![Run #34 of the workflow CI on main for the merge of pull request #15: the 7 checks passed, then Deploy (2 min 29 s); status Success](screenshots/cd-run.png)

![The deployment history of the environment production: the merge of pull request #15, deployed by dpfx via CI #34, active](screenshots/cd-deployment.png)

### Rollback

- **Normal:** a revert pull request. The guard deploys only the newest version on `main` (decision 5d).
- **Emergency:** `gcloud run services update-traffic fault-reports --region=europe-west1 --to-revisions=<revision>=100`. Cloud Run keeps that split for later deployments [CD5, CD14], so they would get no traffic until `--to-latest` restores it; in that state the job Deploy fails instead of passing (review F3).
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
| Same priority in all runs | 13 of 14 cases | 14 of 14 cases |
| Tokens, input / output | 25,902 / 2,826 | 25,902 / 2,812 |
| Cost at list prices [EV10] | $0.0040 | $0.0040 |
| Job | 1 min 01 s | 38 s |

Sources: the committed results [`evaluation/2026-12-19T2058Z/`](evaluation/2026-12-19T2058Z/) and [`evaluation/2026-12-19T2213Z/`](evaluation/2026-12-19T2213Z/) (`summary.md`; tokens summed from `results.jsonl`); start, approval and job from [`evidence/deployments.txt`](evidence/deployments.txt), section 5. Run 2's three misses are one case, `borderline-toilet`, "low" instead of "medium" in all three runs; Task 2 had missed it in all three too.

![The top of evaluation run 1: started by hand by dpfx on main (eaa4184), workflow_dispatch, status Success, one artifact](screenshots/evaluation-run.png)

![The job summary of evaluation run 1: the measures and the four checks, all passed](screenshots/evaluation-summary.png)

## Evidence: the Task 2 prototype through the pipeline

The task (handout, page 10): "Nachweis: Öffnen Sie einen Pull Request, der den Code des Prototyps aus Aufgabe 2 einspielt, und zeigen Sie, dass die Pipeline ihn blockiert. Welche Befunde aus Aufgabe 2, Teil A erkennt die Pipeline automatisch, welche nicht? Erstellen Sie dazu eine Tabelle (Befund, erkannt ja/nein, Werkzeug)." ("Evidence: open a pull request that brings in the code of the Task 2 prototype, and show that the pipeline blocks it. Which findings from Task 2, Part A does the pipeline catch automatically, and which not? Make a table for it (finding, caught yes/no, tool).")

### The pull request

[Pull request #26](https://github.com/dpfx/mobile-systems-and-cloud/pull/26), branch `evidence/prototype-pr`, opened on 2026-12-20 and closed without merging once the evidence was recorded (decision 6c).

What it contains (decision 6a): every check except Secret scanning runs in `aufgabe-3/fault-reports/` (`defaults.run.working-directory` in `ci.yml`), so the prototype has to go into that folder to be checked. Two commits:

1. `663b584`: every tracked file of `aufgabe-2/prototype/` copied unchanged, the state Task 2 reviewed (`fdde36c`, plus `.env.example` from `6ccd6c3`). Task 3's files in the folder are removed, its 261 tests included: they test classes and database columns the prototype doesn't have, so most of them would fail for that reason rather than on particular findings (an assessment; not run).
2. `b20a395`: only what the checks need to run, as the prototype has no static analysis, no JavaScript linting and no Dockerfile. The tool configurations come unchanged from `main` (`phpstan.neon`, `eslint.config.js`, `vitest.config.js`, `Dockerfile`, `.dockerignore`, `docker/start.sh`, `docker/php/production.ini`); the tools are added as dev dependencies with the versions Task 3 locks (Larastan 3.16.0 with PHPStan 2.4.0; ESLint 10.17.0, `@eslint/js` 10.0.1, globals 17.15.0, Vitest 5.1.2, jsdom 31.3.0), plus the script `test`. A script compared the lock files before and after: all 116 Composer packages and 139 npm entries that the prototype locks kept their version, source and checksum; 3 and 122 were added. npm also renamed the lock from `fault-report-prototype` to `fault-reports`, the folder's name, as the prototype's `package.json` has no name.

So every check judges the prototype's own code, tests and locked packages. Rejected (decision 6a): the prototype exactly (ESLint, PHPStan and the image build would have failed only because their tooling is missing, and so said nothing about the code) and the prototype's code on Task 3's dependencies (that would have hidden the prototype's 40 advisories). The branch was built in a separate Git worktree, so the local files Git ignores in the main working copy (the `.env` files and the deployment settings) could neither be touched nor committed by mistake; the prototype's `.gitignore` doesn't list `deploy/production.env.yaml`.

### The run: blocked by three required checks

[CI run 50618228345](https://github.com/dpfx/mobile-systems-and-cloud/actions/runs/50618228345), 2026-12-20, 11:18 UTC. Excerpts of the job logs, which GitHub keeps for 90 days (the repository's setting, the maximum): [`evidence/pr26-ci-run.txt`](evidence/pr26-ci-run.txt). Since 1 October 2026 GitHub deletes the run itself and its check results after the same 90 days, not only the logs [BR4]; the excerpts and the screenshot below keep the record.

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

![The merge box of pull request #26: 3 failing required checks (Dependency audit, Static analysis, Tests), 1 skipped, 5 successful; the "Merge pull request" button is disabled](screenshots/prototype-pr-blocked.png)

### Which Task 2 findings the pipeline catches

Interpretation (not stated in the task): a finding counts as caught if a check of the pipeline fails because of it, on this pull request, without anyone doing anything. Tool "–" means that no check of the pipeline looks at it. The findings are the 20 of Task 2's findings list ([`findings.md`](../../aufgabe-2/docs/findings.md), A.1) and, in a second table, the 7 that only the AI review found (A.3) and that Task 2 listed under "Findings from Part A" too ([`implementation.md`](../../aufgabe-2/docs/implementation.md)) (decision 6b).

**Task 2's findings list (A.1):**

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

**Found only by the AI review (A.3):**

| Finding | Caught | Tool | Why |
|---|---|---|---|
| AI-A2 Answer checked only with `isset()` | no | – | PHPStan reported nothing at `PrioritySuggester.php` line 107; whether the priority is one of the allowed values is logic, not a type |
| AI-A7 A stop at `max_tokens` isn't checked | no | – | Logic; PHPStan's error at line 102 is in the same code but is about types (below) |
| AI-S6 Operator messages shown to users | no | – | Message texts; no check reads them |
| AI-S7 AI fields mass-assignable | no | – | The `#[Fillable]` list with `ai_priority` and `ai_reason` is valid code; no check flagged it |
| AI-C7 No trusted-proxy configuration | no | – | Missing configuration whose effect depends on the hosting |
| AI-A8 The prototype's agent instructions | no | – | `CLAUDE.md` and `AGENTS.md` are Markdown files; no check reads them, and they passed every check of the pull request |
| AI-C4 Lasting API errors shown as temporary; nobody alerted | no | – | Message texts and error handling |

**What else blocked the pull request:**

| Check | Result | Tool |
|---|---|---|
| Static analysis | 7 errors, all about missing or imprecise types, none a defect: 5 controller methods without a return type (`FaultReportController.php` lines 16, 26, 43, 77, 105); `PrioritySuggester::suggest()` returns `array` without saying what it contains (line 42); `$block->text` read on the SDK's union of content-block classes (line 102). At run time line 102 reads `text` only after `$block->type === 'text'`, so only a text block gets there; PHPStan doesn't narrow the union by that check | PHPStan 2.4.0 with Larastan 3.16.0, level 8 |
| Dependency audit | 40 known advisories in 9 of the prototype's locked packages (laravel/framework 10, symfony/http-foundation 8, symfony/http-kernel 6, symfony/mime 5, guzzlehttp/guzzle 3, symfony/routing 3, nesbot/carbon 2, symfony/mailer 2, symfony/error-handler 1); 8 high, 26 medium, 6 low. All 40 were reported between 2026-12-01 and 2026-12-17 (Composer's "Reported at"), after Task 2's review on 2026-11-29, so that review could not have listed them. Task 3's app has fixed versions: its audit was clean on 2026-12-20 | `composer audit --locked` |

### What the evidence shows

- The pipeline blocks the prototype, but mostly for reasons that are not on Task 2's lists. Of the 27 findings it catches one, Q1, and only indirectly: the coverage threshold notices that tests are missing.
- The checks see properties of the code: formatting, types, executed lines, known vulnerabilities in packages, secrets in the history. Task 2's findings are about what the code doesn't do (no login, no limit, no timeout), about settings in `.env.example`, about the model's behaviour and about the law. Finding those took a person's review. Many of Task 2's fixes are guarded by tests written for them afterwards (Task 2's `implementation.md` names them in its "Evidence" column); such tests catch a finding coming back only because the review found it first.
- Passing checks are no proof of quality: Semgrep found nothing, although S1 and S2 are security findings.
- The pipeline also misses a real defect that is on neither list: entry T2 in [`ai-errors.md`](ai-errors.md) (a text field sent as an array makes the report form answer 500). It comes from the prototype's form, which prints the old input with `{{ old('title') }}` (`create.blade.php`, line 10). PHPStan found it in Task 2's app, where a later fix in the controller put the value through a `(string)` cast. In the prototype the faulty line is only in the Blade template, which PHPStan doesn't analyse (an assessment from the code; the prototype was not run).
- The dependency audit catches what no one-off review can: all 40 advisories appeared after Task 2's review. As it runs on every pull request, it blocks any pull request whose lock file has a known advisory as soon as the advisory is in the database, as it did with Task 3's own pull request #9 (run 50472529285, 2026-12-19).

## Security advisories the pipeline caught

The dependency audit runs on every pull request, so an advisory published after the code was written blocks the next pull request, whatever it changes.

- **2026-12-19, Symfony and Guzzle.** 26 advisories published on 2026-12-16/17 against the locked versions made the job Dependency audit fail on pull request #9 (run 50472529285) before GitHub showed any Dependabot alert for them (research topic 6). Pull request #10 took the smallest fixed releases on the same lines, Symfony 7.4.27 and Guzzle 8.8.1 (decision 3o); a plain `composer update` would have moved Symfony to 8.2. One advisory (`FileBag`) likely applied to Task 2's app in production, so Task 3's app was deployed by hand (revision `fault-reports-00008-pn7`, decision 3p). The PHP releases of 17 December fixed two critical bugs in PHP's Apache module, which production uses: Task 2's app was rebuilt with PHP 8.3.38 (`fault-reports-00007-bkx`), and pull request #9 pinned Task 3's image to PHP 8.5.14 (research topic 6).
- **2026-12-25, `league/commonmark`.** GHSA-3jp3-hwvj-8g9p (medium) blocked every pull request. The app's own code doesn't render Markdown (assessment in commit `ad6a4d1`); the package was still updated, to 2.11.4, in pull request #30 (decision 3s) and deployed as `fault-reports-00019-vph`.
- **Task 2's frozen folders.** Dependabot's security updates also covered `aufgabe-2/` (AI error 4) and opened #6–#8 there; they were closed and the alerts dismissed as not used (decision 3n); since 2026-12-19, four auto-triage rules dismiss such alerts (decision 3q, research topic 7).
- **Version updates.** Dependabot's 7 merged pull requests (#2, #4, #20–#23, #25) went through the same checks; #21 also moved Symfony from 7.4 to 8.2 with Composer's normal resolution, which Claude first missed by reading only the pull request's description (AI error 7).

## What the reviews changed

Each of the four pipeline changes below was written by Claude and committed unchanged as "raw AI output"; a sub-agent with a fresh context reviewed it, Claude checked each finding, and every fix is a commit of its own that names its finding (`../../CLAUDE.md`, "Git workflow"). The student decided where a finding offered a choice. Severities as the reviewer gave them; the monitoring review (M1–M10) is in [`monitoring.md`](monitoring.md).

**Step 3, the CI workflow** (raw output `1abc889`, pull request #1):

| Finding | Change | Commit |
|---|---|---|
| R1 high: `composer audit` without `--locked` audited the missing `vendor/` in CI, so it checked nothing (AI error 3) | `--locked` | `434ed00` |
| R2 medium: the `Dockerfile`'s base images not pinned | pinned to digests, updated by Dependabot (decision 3f) | `a48157d` |
| R3 low: Dependabot doesn't update the images used in the workflow | comment; updated by hand | `f20ae13` |
| R4 low: Dependabot's groups would bundle major updates | groups take minor and patch updates only (decision 3g) | `a48157d` |
| R5 nit: the form of the concurrency group | changed | `f20ae13` |
| R6: job names | short, stable names, as they are the required checks | `f20ae13` |
| R7: no time limits | 15 minutes per job | `f20ae13` |
| R8: the step's decisions not recorded | table "Step 3" in `../CLAUDE.md` | `d4bffd4` |
| R9: Semgrep loads its registry rules at run time | accepted | – |

**Step 5, the job Deploy** (raw output `85f53be`, pull request #15):

| Finding | Change | Commit |
|---|---|---|
| F1 medium: a comment said waiting deployments queue up; GitHub keeps only one waiting job | comment corrected | `37b71f2` |
| F2 medium: runs on `main` start in parallel in no guaranteed order, so an older commit could deploy after a newer one, also by re-running an old run | the guard | `37b71f2` |
| F3 medium: after a rollback with `--to-revisions`, a new deployment gets no traffic, yet `/up` would answer from the old revision and the job would pass | check that the new revision serves 100 %; `/up` exactly 200 | `36c7383` |
| F4 low: a comment understated what `github-deploy` can do | reworded | `c6156bf` |
| F5 low: the image is rebuilt after the approval and its tag can move | deployed by digest | `99cb54c` |
| F6 low: the migrations run before the new code is deployed | documented (Known limits); a line in the pull-request checklist asks for migrations in the parallel-change way (decision 5j) | – |
| F7–F12 nits: the project set explicitly in `auth`; comments (the Cloud SDK version isn't pinned, the concurrency groups, the required checks, the build, ambiguous references) | changed | `c6156bf` |

**Decision 5h, deploying only app changes** (raw output `ec50806`, pull request #17):

| Finding | Change | Commit |
|---|---|---|
| G1 low: `git diff` reads paths relative to the current folder; if they match nothing, the guard passes without comparing anything | the step runs from the repository's root and stops if its paths don't exist | `12b7040` |
| G2 low: the guard's message could point to the wrong run | reworded | `12b7040` |
| G3 low (existed before): of several waiting deployments, GitHub keeps the one queued last, not the newest commit; the newer run's Deploy may then have to be re-run | accepted; comment and message say so | – |
| G4: no Semgrep analysis for a docs-only commit on `main` | observed on pull request #19, the first after a docs-only merge: "Semgrep OSS" passed with "No new alerts in code changed by this pull request", without a warning about the base (research topic 11, Gaps) | – |
| G5 nits: comments | corrected | `7940cc9` |
| G6 nit: decision 5d says "newest commit" | 5h "refines 5c and 5d" | – |
| G7: the filter was broader than the image | the student chose to leave `tests/` out of the filter and the guard | `832e5f4` |
| G8 nit: the guard's working folder | set explicitly | `12b7040` |

**Pipeline step 6, the evaluation run** (raw output `bc5902f`, pull request #19):

| Finding | Change | Commit |
|---|---|---|
| E1 low: `--min-expected` given without a value read as "not given", which silently turned the threshold off | refused without a value | `332eadb` |
| E2 low: the threshold 36 assumes 14 cases × 3 runs | `--runs=3` in the workflow; a test fails if the number of cases changes | `6441798` |
| E3 low: no test with refused or unanswered runs in the checks; two mutants survived | new test, which kills both | `aeb590b` |
| E4 low: `gh pr create --body-file` bypasses the pull-request template | process: pull-request texts start from the template's checklist | – |
| E5: the message when no injection case is selected | reworded | `aeb590b` |
| E6 nit: the checklist didn't name the model and the test set | the student chose to name both | `6441798` |
| E7, E9, E10 nits: comments, the artifact's name per attempt, a message without results | changed | `6441798` |
| E8 nit: the plan's wording | named the active checks | `332eadb` |
| E11: the decision not recorded | row 5i in `../CLAUDE.md` | – |

## Known limits

- **No scan of the container image** (decision 3r): the task doesn't require one; Trivy would first need its signatures verified (research topic 8).
- **The Cloud SDK isn't pinned:** `setup-gcloud` installs Google's latest release at run time (`ci.yml`, header).
- **Fonts at build time:** `vite build` downloads the font from Bunny Fonts, as in Laravel's skeleton (decision 5f). A timeout of that service fails the build; it happened once, in the job Tests of pull request #11 (run 50501652429: a connection timeout to the font service in `npm run build`; job log, which GitHub deletes in March 2027), and re-running the failed job passed.
- **Rebuilds differ:** building the same commit again gives a new image digest (revisions `00009-5tf` and `00010-tmb`, research topic 11), so the image built by Container image on a pull request is not the one deployed; Deploy builds again after the approval and deploys that image by its digest (decision 5d).
- **Migrations before the code** (review F6, decision 5j): the job `migrate` runs before the new revision. If the deployment fails after it, the new schema stays with the old code; during the switch, requests in flight may still reach the previous revision, and a rollback of traffic sends them there at once [MG2]. So the code before and after a migration must both work with it. DORA's way is the parallel change pattern: new tables or columns are added next to the old ones, which are removed only later, so the application can be rolled back without rolling back the database [MG1]. The pull-request checklist asks for this for every added or changed migration; Task 3 has added none so far (research topic 16). Not done: DORA's advice to test every schema change against production-like data [MG1]; CI's tests start from an empty database. A job that times out leaves its execution running.
- **The queue** (review G3): a waiting deployment can be replaced by an older one queued later, which the guard then stops; the newer run's Deploy must be re-run, which GitHub allows for 30 days [PF7].
- **Code scanning after docs-only merges** (review G4): `main`'s newest commit then has no Semgrep analysis; the ruleset has no code-scanning rule, so this can't block a merge.
- **The approval is the developer's own:** the only reviewer approves runs started by their own merges (self-review prevention off, decision 4e); the approval is a deliberate release step, not a second person's review.
- **The evaluation run isn't automatic:** it relies on the checklist and on the student starting it (decision 5b); it ran twice.
