# Pipeline – Task 3, Part A

The full record of Part A. So far it holds the evidence that the pipeline blocks the Task 2 prototype; the pipeline overview, the steps and tools, the branching strategy and the deployment follow.

## Evidence: the Task 2 prototype through the pipeline

The task (handout, page 10): "Nachweis: Öffnen Sie einen Pull Request, der den Code des Prototyps aus Aufgabe 2 einspielt, und zeigen Sie, dass die Pipeline ihn blockiert. Welche Befunde aus Aufgabe 2, Teil A erkennt die Pipeline automatisch, welche nicht? Erstellen Sie dazu eine Tabelle (Befund, erkannt ja/nein, Werkzeug)." ("Evidence: open a pull request that brings in the code of the Task 2 prototype, and show that the pipeline blocks it. Which findings from Task 2, Part A does the pipeline catch automatically, and which not? Make a table for it (finding, caught yes/no, tool).")

### The pull request

[Pull request #26](https://github.com/dpfx/mobile-systems-and-cloud/pull/26), branch `evidence/prototype-pr`, opened on 2026-12-20 and closed without merging once the evidence was recorded (decision 6c).

What it contains (decision 6a): every check except Secret scanning runs in `aufgabe-3/fault-reports/` (`defaults.run.working-directory` in `ci.yml`), so the prototype has to go into that folder to be checked. Two commits:

1. `663b584`: every tracked file of `aufgabe-2/prototype/` copied unchanged, the state Task 2 reviewed (`fdde36c`, plus `.env.example` from `6ccd6c3`). Task 3's files in the folder are removed, its 261 tests included: they test classes and database columns the prototype doesn't have, so most of them would fail for that reason rather than on particular findings (an assessment; not run).
2. `b20a395`: only what the checks need to run, as the prototype has no static analysis, no JavaScript linting and no Dockerfile. The tool configurations come unchanged from `main` (`phpstan.neon`, `eslint.config.js`, `vitest.config.js`, `Dockerfile`, `.dockerignore`, `docker/start.sh`, `docker/php/production.ini`); the tools are added as dev dependencies with the versions Task 3 locks (Larastan 3.16.0 with PHPStan 2.4.0; ESLint 10.17.0, `@eslint/js` 10.0.1, globals 17.15.0, Vitest 5.1.2, jsdom 31.3.0), plus the script `test`. A script compared the lock files before and after: all 116 Composer packages and 139 npm entries that the prototype locks kept their version, source and checksum; 3 and 122 were added. npm also renamed the lock from `fault-report-prototype` to `fault-reports`, the folder's name, as the prototype's `package.json` has no name.

So every check judges the prototype's own code, tests and locked packages. Rejected (decision 6a): the prototype exactly (ESLint, PHPStan and the image build would have failed only because their tooling is missing, and so said nothing about the code) and the prototype's code on Task 3's dependencies (that would have hidden the prototype's 40 advisories). The branch was built in a separate Git worktree, so the local files Git ignores in the main working copy (the `.env` files and the deployment settings) could neither be touched nor committed by mistake; the prototype's `.gitignore` doesn't list `deploy/production.env.yaml`.

### The run: blocked by three required checks

[CI run 50618228345](https://github.com/dpfx/mobile-systems-and-cloud/actions/runs/50618228345), 2026-12-20, 11:18 UTC. Excerpts of the job logs, which GitHub keeps for 90 days (the repository's setting, the maximum): [`evidence/pr26-ci-run.txt`](evidence/pr26-ci-run.txt).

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
