# AI errors – Task 3

Chronological record of the errors the AI (Claude Code with Claude Opus 5.5; on 2026-12-25 from 11:58 to 13:44 UTC with Claude Opus 5.6, `environment.md`) made in this task, with how they were noticed and how they were corrected. Listed are errors that produced a wrong result or forced a step to be redone; command slips fixed in the next attempt are not listed. Times are local German time (CET, UTC+1). This is the raw material for the one-page AI log (`ai-log.md`), in particular its question where the AI made errors and how they were noticed.

Categories: **Build** (build configuration, dependencies, CI), **Code** (app code), **Knowledge** (outdated or wrong facts), **Reasoning** (flawed argument or justification), **Tooling** (commands and scripts the AI runs), **Workflow** (acting against how the user wants to work).

A separate section at the end lists errors from Task 2 that Task 3's pipeline found.

## 1 · 2026-12-13 · Reasoning · Gave a wrong cause for 14 PHPStan findings

- **What the AI did:** on 2026-12-12, while planning the fixes for PHPStan's 41 level-8 findings, it stated that Larastan ignores the models' enum casts (`UserRole`, `UserStatus`, `Priority`, `ReportStatus`) and types the enum columns from the migrations instead. As the fix it planned `@property` annotations on `User` and `FaultReport`. It presented this plan to the student and wrote it into its local working notes.
- **How it was noticed:** on 2026-12-13, before implementing, the AI read Larastan's source and documentation: "By default, Larastan only relies on the return type of the `casts()` method to infer cast definitions." Our models declare that return type as `array<string, string>` (the PHPDoc of Laravel's skeleton), which hides the casts. A run with Larastan's option `parseModelCastsMethod: true` in a scratch configuration reduced the 14 findings to 0.
- **Impact:** no code was written on the wrong cause; the plan was redone, and the student chose between the documented option and the annotations.
- **Correction:** `parseModelCastsMethod: true` in `phpstan.neon` (decision 3d, `d8a7c26`); the working notes were corrected.

## 2 · 2026-12-13 · Reasoning · Claimed the existing tests would prove a signature change

- **What the AI did:** to fix PHPStan's `User|null` findings, it changed six controller actions to receive the signed-in user as `#[CurrentUser] User $user` (decision 3e) and told the student that the existing tests would prove that behaviour didn't change.
- **How it was noticed:** in the test run before staging, 247 of 248 tests passed. The race-condition test in `RegistrationTest` (review R2 of Task 2) calls `approve()` directly with a request object, because two clicks at the same moment can't be simulated with two HTTP requests in a row; after the signature change it failed with a `TypeError`.
- **Impact:** one more test file to change and a separate go for it; no change in behaviour.
- **Correction:** the test passes the facility user directly (`d8a7c26`); what it checks stays the same. Before changing a signature, the AI now searches the tests for direct calls of the method.

## 3 · 2026-12-13 · Build · The CI's Composer audit checked nothing

- **What the AI did:** in the CI workflow (`1abc889`, 2026-12-12 21:50), the job "Dependency audit" ran `composer audit --no-interaction` without installing the packages and without `--locked`. Composer then audits the installed packages, of which there are none in that job: Composer 2.9.7 prints "No packages - skipping audit." and exits with 0, so the job checks nothing; Composer 2.11, which `setup-php` installs by default, stops with an error, so the job would fail on every run. The AI's local replay of the CI jobs ran the command in the working copy, where the packages are installed, so it passed; the commit message of `98f1bf0` says "All CI jobs green locally".
- **How it was noticed:** the fresh-context review sub-agent of step 3 reported it as finding R1 before the first push. The AI verified it from Composer's source (version 2.11.4: "No installed packages found. Please run "composer install" before running "audit" or pass "--locked" to audit the lock file.") and with runs on copies that hold only the lock files: with `--locked`, the lock file of `1abc889` gives "Found 13 security vulnerability advisories affecting 3 packages."
- **Impact:** none on GitHub, as the branch hadn't been pushed yet; the local replay results for this job were wrong.
- **Correction:** `composer audit --locked --no-interaction` (`434ed00`, 2026-12-13 14:00). Local replays of the audit now run on a copy that holds only the manifest and lock files. On GitHub (pull request #1), the job ran with Composer 2.11.4 and printed "No security vulnerability advisories found."

## 4 · 2026-12-13 18:00 · Workflow · Switched on Dependabot security updates without checking which folders they would cover

- **What the AI did:** with the student's go, it switched on Dependabot alerts and security updates for the repository. It had not checked first which dependency files in the repository would get alerts. Security updates are not limited to the folders listed in `dependabot.yml`, and the repository also holds Task 2's submitted, frozen folders.
- **How it was noticed:** when reading the settings back, the AI found 6 alerts, all in `aufgabe-2/fault-reports` and `aufgabe-2/prototype`; within about a minute Dependabot had opened three security-update pull requests (#6, #7, #8, 18:01–18:02) that change those folders. They passed all checks, because CI tests only Task 3's app.
- **Impact:** three pull requests against the frozen Task 2 submission were open for about 11 minutes; none was merged, and Task 2's folders are unchanged.
- **Correction:** with the student's decisions, the 6 alerts were dismissed with the reason "not used" (`not_used`) and the assessment as comment, and the three pull requests were closed with a comment (18:12). How to keep Dependabot away from Task 2's folders for good is queued. Before switching on a setting that acts on the whole repository, the AI now checks what it will act on.

## 5 · 2026-12-19 · Reasoning · Recommended a non-standard trigger for the deployment

- **What the AI did:** for the question where the deployment runs (step 5), it recommended a separate workflow started by `workflow_run` over a deploy job in `ci.yml`, arguing that a deployment waiting for approval would hold CI's concurrency group and delay CI on `main`.
- **How it was noticed:** the student asked "is A an industry standard?". GitHub's own deployment guides (Google Kubernetes Engine, Amazon ECS, PHP on Azure App Service) deploy from the workflow that runs on a push to `main`, and the drawback disappears with a concurrency group per commit for pushes and a group of its own for the deployment (research topic 10).
- **Impact:** the decision was presented again; nothing had been built yet.
- **Correction:** decision 5c. The student set the rule to follow the industry standard and to deviate only where it clashes with the project's own rules; the AI now checks official examples before recommending.

## 6 · 2026-12-19 · Knowledge · Predicted the wrong URL in the deployment log

- **What the AI did:** before writing the Deploy job, it measured that the service's `status.url` is the hash-based URL and concluded, without checking the command's output, that `gcloud run deploy` would print that URL as "Service URL" in the public log. As the URL was on the private list, the student released it (decision 5g).
- **How it was noticed:** the log of the first deployment (run 50515186552) shows the project-number URL as "Service URL".
- **Impact:** a value was released from the private list without need. It is a public address of the public app, so nothing was exposed that mattered.
- **Correction:** recorded in 5g and research topic 10. Claims about what a tool will print are now checked against its documentation or a real run before they lead to a decision.

## 7 · 2026-12-19 · Reasoning · Described a Dependabot pull request from its description alone

- **What the AI did:** in its plan for Dependabot's pull requests #20, #21 and #23, it described #21 as "small minor or patch updates", taken from the pull request's description, which names four updates (`anthropic-ai/sdk`, `firebase/php-jwt`, `laravel/framework`, `laravel/pint`). It had not compared the lock files.
- **How it was noticed:** the AI noticed it itself when it checked the updated branch, before the merge. The lock changed 26 packages, 16 of them by a major version (Symfony 7.4 to 8.2), added 1 and removed 2. Laravel 13 allows Symfony `^7.4 || ^8.0` and `composer.json` doesn't pin Symfony, so Composer resolved the other dependencies anew. The group rule (decision 3g, minor and patch updates only) concerns the four named updates.
- **Impact:** one more decision for the student, who chose to merge it as is. Nothing was merged on the wrong description. #21 was merged (`cbbcf0a`) and deployed after the checks, and an evaluation run passed on it.
- **Correction:** before describing a Dependabot pull request, the AI now compares the lock files, not only the description.

## 8 · 2026-12-20 · Knowledge · Gave the app's own rules a wrong origin

- **What the AI did:** in `CLAUDE.md` (`eb96b1f`, 2026-12-12) it called the app's three own rules for checking a token "decided before the code": an email address is required, `email_verified` counts only if exactly `true`, and 60 seconds of clock leeway. There is no record of such a decision. Two of the rules came with Task 2's raw AI code (`2006730`), the third with a review fix (`d3f68c5`). When correcting this, the AI first named the wrong commit for the third rule (`d6d443a`), because it relied on that commit's message instead of its changes.
- **How it was noticed:** the AI looked up each rule's origin in the Git history while preparing the experiment's specification. It found the wrong commit the same day, when it read the changes themselves.
- **Impact:** a wrong statement in a committed file for 13 days. Suite B's specification names the right origins, so the experiment wasn't affected.
- **Correction:** `CLAUDE.md` was corrected (`011c8c6`). The AI now takes the origin of a rule from a commit's changes, not from its message.

## 9 · 2026-12-25 · Code · Both AI-generated test suites failed to load

- **What the AI did:** both AI sessions of the experiment (Part C) wrote a private static helper `json()` into their test class. Laravel's base test class has a public method of the same name, so PHP stops while loading the file. The setup note, drafted by the AI of the main session, contributed: it told both sessions to extend that base class, but they could neither read it nor run their tests.
- **How it was noticed:** in the first test run, after both suites had been committed unchanged (`bd2db78`, `c468abb`): "Cannot make non static method Illuminate\Foundation\Testing\TestCase::json() static".
- **Impact:** as delivered, no test of either suite ran.
- **Correction:** the helper was renamed in both suites in a commit of its own (`380643f`), without changing any test's logic. The results name both states (decision 8.9).

## 10 · 2026-12-25 · Reasoning · Recommended the better test suite by its score

- **What the AI did:** it recommended Suite A as the better suite because it was ahead in line coverage, branch coverage and mutation score (91.67 % against 75.00 %). It knew that part of this lead comes from tests for exact message texts, but treated that as a point for the analysis, not for the choice. Its commit message for Suite A's improvement (`1b3324a`) also says "in every measure", which is wrong: Suite B has more tests (80 against 74).
- **How it was noticed:** the student asked whether Suite B isn't the better suite, because it doesn't test for texts that can always change. The AI noticed the wrong commit message itself while checking its drafts of the analysis.
- **Impact:** Suite A had already been improved as the better suite. The choice was revised, Suite B was improved as well, and the analysis was rewritten.
- **Correction:** decision 8.10. The documents give the right comparison; the commit message stays as it is. The AI no longer recommends by a score alone.

## Errors from Task 2 found in Task 3

### T2 · found 2026-12-13 · Code · The report form answered 500 for a text field sent as an array

- **What the AI did (Task 2):** the prototype's form, raw AI output (`fdde36c`, 2026-11-29), printed the old input with `{{ old('title') }}`, and the final app took it over (`93904f1`). The review fix `d8cf129` (2026-12-06) added `(string) $request->old('title')` (and the same for location and description) in `FaultReportController::create()`. A request that sends a text field as an array (`title[]=x`) fails validation, Laravel keeps the array as old input, and the form opened by the redirect answered 500: "Array to string conversion" in the controller; with only the controller fixed, the view failed with "htmlspecialchars(): Argument #1 ($string) must be of type string, array given". Normal browsers never send this; a crafted request does. Task 2's reviews didn't find it.
- **How it was noticed:** PHPStan at level 8 in Task 3's new pipeline (`cast.string`, three findings), then a test that failed with the 500 for both "Save" and "Suggest".
- **Impact:** while Task 2's app ran in production, until Task 3's app was deployed on 2026-12-19 (revision `fault-reports-00008-pn7`, created 15:33; decision 3p), each such request was a server error; only the sender's own session was affected and no data was exposed.
- **Correction (Task 3):** `create()` keeps only text values of the old input and passes them to the form (`98f1bf0`), with the test `ReportInputTest::test_texts_sent_as_arrays_are_refused_and_the_form_still_opens`, which fails with the 500 against the code before the fix. Task 2's folders stay as submitted.
