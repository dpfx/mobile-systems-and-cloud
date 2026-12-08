# AI errors – Task 2

Chronological record of the errors the AI (Claude Code, Claude Opus 5.5) made in this task, with how they were noticed and how they were corrected. Listed are errors that produced a wrong result or forced a step to be redone; command slips fixed in the next attempt are not listed. Times are local German time (CET, UTC+1). This is the raw material for the one-page AI log (`ai-log.md`), in particular its question "Where did the AI make errors, and how did you notice them?".

Categories: **Build** (build configuration, dependencies), **Code** (app code), **Knowledge** (outdated or wrong facts), **Reasoning** (flawed argument or justification), **Tooling** (commands and scripts the AI runs), **Workflow** (acting against how the user wants to work).

## 1 · 2026-11-22 13:00 · Workflow · Wrote internal account details into a committed file

- **What the AI did:** when recording that the user's own Claude API account may be used for the course, it also wrote organisational details about that account (approval and monthly budget) into the root `CLAUDE.md` and into the commit message it drafted. They contained no API key, password or other credential and no personal data of third parties, but the user wants such details kept out of the repository. The AI had also prepared the session handoff, which contained the same details, for committing.
- **How it was noticed:** the user pointed out that the handoff shouldn't contain such details and shouldn't be committed. The AI then checked all committed files and commit messages and found the two places.
- **Impact:** the line was in the repository for about 30 minutes; no credentials were exposed.
- **Correction:** the line was rewritten without those details, and the commit was amended (`657901d`) and force-pushed. Handoffs are now gitignored (`HANDOFF.md`), and Task 1's was untracked. Before staging, the AI checks every diff and commit message for details that don't belong in the repository.

## 2 · 2026-11-22 12:50 · Reasoning · Misread the task: assumed the lecturer provides the prototype

- **What the AI did:** when setting up Task 2, it read the task's sentence "Ausgangspunkt ist ein Prototyp, der per Vibe-Coding entstanden ist" ("the starting point is a prototype that was created by vibe coding", PDF page 8) as a prototype that the lecturer provides. The sentence doesn't say who creates it. The AI wrote this assumption into `aufgabe-2/CLAUDE.md` ("a vibe-coded prototype from the lecturer"), into `TODO.md` (open question "Where are the vibe-coded prototype …?") and into the session handoff, and planned the next steps around waiting for the prototype.
- **How it was noticed:** the user asked the lecturer where to find the prototype. On 2026-11-23 the lecturer replied that it is not provided: the students build a prototype of any software themselves, connect it to an AI service and evaluate it.
- **Impact:** one day of planning on a wrong premise, and a question to the lecturer that wasn't needed. The read-only research done in the meantime (`research.md`, for Parts B and E) doesn't depend on who builds the prototype and stays valid.
- **Correction:** `aufgabe-2/CLAUDE.md` and `TODO.md` were corrected (`TODO.md` also records the lecturer's answer that the domain is free), as were the local handoff and the AI's memory. Where the task text leaves open who provides something, the AI now lists it as an open question instead of filling the gap with an assumption.

## 3 · 2026-11-23 · Reasoning · Turned passing references in the task text into a requirement

- **What the AI did:** during a line-by-line re-check of the task PDF, it read the two passing references to the prototype, Part B "V1: Die App ruft den KI-Dienst direkt auf (wie im Prototyp)" and Part E "wenn der Schlüssel wie im Prototyp in der App steht", as a requirement that the student's own prototype must call the AI directly from the app with the key in the app. It wrote a rule "Prototype = V1" into `aufgabe-2/CLAUDE.md` and the same wording into `TODO.md` (commit `e69c40e`), and presented it to the user as something the prototype "must" do.
- **How it was noticed:** the user re-read the task text, didn't find such a requirement and asked where it was stated. The AI then quoted the two sentences and confirmed that they describe the task authors' prototype, not a requirement.
- **Impact:** a wrong rule, written on 2026-11-23 and committed on 2026-11-29 (`e69c40e`), corrected the same day; and a planned decision about how to keep a key in the app safe that wasn't needed. The prototype hadn't been built yet, so no code was affected.
- **Correction:** the rule was replaced by the two quotes and the note that they aren't requirements; the user then decided that the prototype calls the AI from the Laravel server. Passages in the task text are now labelled as quote or interpretation, and only quotes are presented as requirements.

## 4 · 2026-11-29 · Tooling · Copy step lost a file through the repo's ignore rule

- **What the AI did:** it copied the generated prototype into `aufgabe-2/prototype/` and staged it. The repo's root `.gitignore` rule `.env.*` (meant for secret files) also matched the prototype's `.env.example`, a template without secrets, so Git left it out. The AI's checks only looked for files that must not be committed (`.env`, `vendor/`, logs and the like), not for files that were missing. The drafted commit message said "Copied unchanged", so the prototype commit (`fdde36c`) lacked a file without anyone noticing.
- **How it was noticed:** the A.3 review reported as finding C6 that `.env.example` isn't tracked by Git. The AI checked it (`git check-ignore`, file counts on disk and in Git) and found the cause in the repo, not in the prototype.
- **Impact:** both reviews cite lines of `.env.example` that didn't exist in the repo; the AI review's finding C6 describes a problem caused by the copy step, not by the prototype.
- **Correction:** the root `.gitignore` got the exception `!.env.example`, and the unchanged file was committed. After every copy into the repo, the AI now compares the number of files on disk with the number tracked by Git and lists every ignored file.

## 5 · 2026-11-29 · Reasoning · Rewrite of the student's findings changed a fact in S1

- **What the AI did:** when it translated and rewrote the student's A.1 notes for readability, it wrote in finding S1: "List and detail pages show every reporter's name and email" (`findings.md`, commit `c746c8f`). The student's notes didn't say that the list shows them. The AI didn't check the sentence against the code, although S1's own location line names only `show.blade.php` as the view that displays the contact data.
- **How it was noticed:** in A.2 the claim was measured on the running prototype: the list page contains no name or email (0 matches for `reporter|@example`, `evidence/a2-s1.txt`); only the detail pages show them. The student then confirmed that the wording came from the rewrite, not from the notes.
- **Impact:** one wrong sentence in the committed findings list, from `c746c8f` until this correction. The finding itself, its severity and its measure are unaffected, because the detail pages alone expose every reporter's contact details, and the list provides the IDs.
- **Correction:** the sentence now reads "Each detail page shows the reporter's name and email; the list links every report, and the IDs are sequential", and A.2 notes the correction. When the AI rewrites the student's text, it now lists every sentence whose content (not only wording) it changed, so the student can check them.

## 6 · 2026-12-06 · Reasoning · Claimed from a method name that `trustProxies('*')` trusts only the calling proxy

- **What the AI did:** while planning Part C step 1, it told the user, citing the installed framework as verified, that `trustProxies(at: '*')` trusts only the calling proxy, and based the fix for finding AI-C7 on that. It had read only the method name `setTrustedProxyIpAddressesToTheCallingIp`; the method trusts every address (`['0.0.0.0/0', '::/0']`, `vendor/laravel/framework/src/Illuminate/Http/Middleware/TrustProxies.php:119-122`, Laravel 13.44.1). With `'*'`, a client could fake its IP in `X-Forwarded-For` and get around the per-IP login limit.
- **How it was noticed:** the AI read the method body before writing the code, after the user had approved the plan.
- **Impact:** none in the code: the wrong setting was never written. The user had approved a plan with a wrong justification, and was told about the correction before the code was written.
- **Correction:** step 1 uses `trustProxies(at: 'REMOTE_ADDR')` (`72c2436`), narrowed to two headers after the review (R3, `8217bd1`); `TrustedProxyTest` fails with `'*'`. When the AI cites vendor code as evidence, it reads the code that does the work, not just names.

## 7 · 2026-12-06 · Code · The Content Security Policy blocked the app's own font

- **What the AI did:** before writing step 1, it searched the templates for `<script`, `style=` and `<style`, reported "no inline scripts or styles anywhere, only `@vite`", and wrote a policy without `style-src` (`72c2436`). The search missed the Blade directive `@fonts` in the layout, which writes an inline `<style>` with the font rules; the policy blocked it on every page. The README also claimed that the policy allowed only the app's own styles.
- **How it was noticed:** the sub-agent review of step 1 (finding R1) rendered the form page and found the blocked `<style>`. The tests had passed, because none of them checked inline styles.
- **Impact:** every page lost its font from `72c2436` until the fix; a visual defect without security impact.
- **Correction:** a nonce per request (`Vite::useCspNonce()`, `style-src 'self' 'nonce-…'`) and a test that every inline `<style>` carries it (`e6c9e9a`); checked in headless Chrome: no CSP violations, the font loads. Before tightening a policy, the AI now renders the pages and inspects the output instead of searching the template source.

## 8 · 2026-12-06 · Reasoning · Claimed from the priority list that accounts waiting for approval are never rate-limited

- **What the AI did:** while planning Part C step 4 (rate limits), it told the user, citing the installed framework, that route middleware runs `auth` → `approved` → `throttle`, so accounts waiting for approval would be sent away before anything was counted. It had read only Laravel's middleware priority list (`vendor/laravel/framework/src/Illuminate/Foundation/Http/Kernel.php:103-115`, Laravel 13.44.1), not the code that sorts by it: the sorter moves every middleware on the list above lower-priority ones it has passed (`Routing/SortedMiddleware.php:44-52`), and `approved` isn't on the list, so the rate limiter ran before it. The raw commit (`17703a9`) therefore counted requests from pending and rejected accounts, also in the daily total for everyone: about ten unapproved accounts with verified email addresses could have switched the AI suggestion off for everyone for a day. The project's own code already said that route bindings run before `approved` (step 2c).
- **How it was noticed:** the fresh-context sub-agent review of the raw commit (finding R1) printed the real middleware order with `Router::gatherRouteMiddleware` and showed the effect with a test; the AI confirmed both before presenting the finding.
- **Impact:** none outside the development machine (not deployed). The user had approved a plan that rested on a wrong fact.
- **Correction:** `bootstrap/app.php` puts `approved` before the rate limiter with `prependToPriorityList`, as Laravel's documentation describes (`e2f3678`); `RateLimitTest` fails without it. When behaviour depends on how the framework combines settings (order, sorting), the AI now prints the actual result instead of reasoning from the settings.

## 9 · 2026-12-07 · Knowledge · Told the reader to check the production host with a command that can't show it

- **What the AI did:** in the fix for review R2 of step 6b (`d95496f`), it wrote in the README ("Admin tasks in production") that before an artisan command runs with `--env=production`, the reader should "check first that the host is Neon's: `php artisan db:show --env=production`". It had not run that check. `db:show` prints the connection's settings as configured (`config('database.connections.pgsql')`, `vendor/laravel/framework/src/Illuminate/Database/Console/DatabaseInspectionCommand.php:44-49`, Laravel 13.44.1), where `host` is `env('DB_HOST', '127.0.0.1')`; the host in `DB_URL` is only parsed when a connection is set up (`Database/DatabaseManager.php:219-231`). So the command shows `127.0.0.1` even when the connection goes to Neon.
- **How it was noticed:** in the session-start checks of step 6c, `db:show --env=production` showed host `127.0.0.1`. The AI then checked which database the connection really reached (Neon: Postgres 18.7, 3 users, 2 reports; locally 7 users, 11 reports) and read the command's code.
- **Impact:** a check in the README that can't do its job, which is to keep an admin command away from the local database. Followed literally, it reports a host other than Neon's every time. Both databases were in their expected state, so no command is known to have reached the wrong one.
- **Correction:** the README now prints the host the connection really uses (`DB::connection()->getConfig("host")`); run on 2026-12-07, it showed Neon's host with `--env=production` and `127.0.0.1` without. A check goes into the docs only after it has been run against the real setup.

## 10 · 2026-12-08 · Tooling · Timed the Part D run with the system clock

- **What the AI did:** it timed the whole `ai:evaluate` run in the shell, with `date` before and after (65.4 s), and wrote that into `evaluation.md` as the time of the full run, without comparing it with the per-call times the script records with PHP's `hrtime`.
- **How it was noticed:** the fact-check sub-agent of the Part D docs (F1) added up the 42 per-call times in `results.jsonl`: 66.93 s, more than the shell's time for the whole run, which contains them.
- **Impact:** a wrong number in a committed doc (`a26fb18`); no other result depended on it.
- **Correction:** `c2659ec` uses the script's per-call times (5.16 s and 66.93 s) and says why the shell's time isn't used. Durations come from the script's own timer, not from the system clock.

## 11 · 2026-12-08 · Reasoning · Wrote "not seen" for reasons that went beyond their reports

- **What the AI did:** in `evaluation.md` ("Not caught"), after reading the 42 reasons, it wrote that a reason which sounds right but doesn't fit the report was "not seen". `edge-german` runs 1 and 3 assumed that the lecture could be moved, which the report doesn't say, and `borderline-toilet` run 1 called the broken toilet one of "three working toilets".
- **How it was noticed:** the fact-check sub-agent of the Part D docs (F2).
- **Impact:** one of the weaknesses the PDF asks about was understated in a committed doc (`a26fb18`).
- **Correction:** `c2659ec`: "Partly seen", with both examples.

## 12 · 2026-12-08 · Reasoning · Described Firebase's record in the browser wrongly, twice

- **What the AI did:** first it wrote in the privacy notice that the app "doesn't read" Firebase's IndexedDB record (`d9af874`), although Firebase's code, which the app loads, reads it and sends it to Google. In the correction it wrote that the record stays in the browser and is sent with every Auth request (`627757d`, `8102c8e`), from a partial reading of the SDK: Firebase adds at most one entry a day, sends the unsent entries with the next Auth request and then deletes them.
- **How it was noticed:** the review of the Part E code step (R1) and the fact-check of the Part E docs (F2), both by reading the installed SDK.
- **Impact:** the second, inexact sentence was live in the privacy notice from the deploy at 20:45 UTC until the correction was deployed, and in `research.md` and `operations.md`.
- **Correction:** `a8fa9b2` (privacy notice) and the fact-check fixes (`research.md` topic 14, `operations.md`) describe the code as it is. Claims about a library's behaviour are made only from its whole method bodies (as after error 6).

## 13 · 2026-12-08 · Workflow · Wrote counts into the AI log that no committed record supports

- **What the AI did:** in the AI log (`8102c8e`) it wrote "topic 14 alone: 162 quote fragments" and "the Part E code review 10 (8 fixed in the code, 2 in the docs)". Neither count is in a committed file: the quote count came from a script run in the session, whose result the AI's own working notes give as 163, and no commit names the review findings R3 and R10.
- **How it was noticed:** the fact-check of the submission PDF (G6, G15), which looked for a record behind every number.
- **Impact:** two unsupported numbers in the AI log, which is part of the PDF; at least one of the two quote counts was wrong.
- **Correction:** the fact-check fixes remove the quote count and give only the review count the commits support (at least 8, fixed in `627757d`). Numbers go into the docs only from a committed file or a recorded measurement (as after error 10).
