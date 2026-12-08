# Part C – Implementation

The final app is `aufgabe-2/fault-reports/`, a reworked copy of the prototype ([`93904f1`][c-step0]); the prototype stays unchanged in `aufgabe-2/prototype/` for Part A's references. It was built in steps. In each, the AI's code was committed unchanged first ("raw AI output"), then reviewed by the student and by a sub-agent with fresh context, and each confirmed finding was fixed in a commit that names it. Raw commits: 1 cloud basics [`72c2436`][c-step1]; 2a accounts and access on the server [`2006730`][c-step2a]; 2b sign-in in the browser [`ba47924`][c-step2b]; 2c facility team's workflow [`6f1d884`][c-step2c]; 3 AI service [`516203b`][c-step3]; 4 limits [`17703a9`][c-step4]; 5a pagination, mass assignment, emergency notice [`3094473`][c-step5a]; 5b privacy notice [`32ffdfd`][c-step5b]; 6a container image [`3b32e92`][c-step6a]; 6b deploy script and runbook [`24d1e1a`][c-step6b]; 6c privacy page and `sslmode=verify-full` [`bf84e03`][c-step6c]. Full version of this part: [`docs/implementation.md`][c-full].

**Tests** (2026-12-07): 209 PHPUnit tests with 988 assertions (`php artisan test`) and 28 JavaScript tests for the sign-in, registration and password-reset pages (`npm test`); all pass. They reach no outside service: Claude is faked, `phpunit.xml` empties the API key, the Firebase checks use self-made tokens and faked Google keys, and the database is the local Postgres in Docker. Test names are given without their `test_` prefix.

## Minimum requirements

::: evidence
| Requirement (Part C) | How it is met | Evidence |
|---|---|---|
| Authentication; each person sees only their own reports | Firebase Authentication (email and password) in the browser; every account needs an email address verified by Firebase. The server checks the ID token itself and then starts a Laravel session. New accounts wait until the facility team approves them. Policies: a reporter sees and saves only their own reports, and someone else's report answers like a missing one; the facility team sees all | `ReportAccessTest`:<br>`reporters_see_only_their_own_reports`<br>`a_foreign_report_looks_exactly_like_a_missing_one`<br>`ReportListTest`, `LoginTest`, `FirebaseTokenVerifierTest`, `RegistrationTest`, `login.test.js`.<br>Live: the test account sees only its own 3 of the 5 reports (screenshots 3 and 4); the users in the Firebase console (screenshot 5). Steps 2a–2c |
| No API key of the AI service in the app | The browser never talks to Anthropic; only the server calls the Claude API. The key is in `.env` locally (not in Git) and in Secret Manager in production, passed to the service as an environment variable with a pinned version; it is never in the repository, the image or a page | `SecurityHeadersTest`: the Content Security Policy lets pages connect only to the app itself and Firebase's sign-in service (`connect-src 'self' https://identitytoolkit.googleapis.com`).<br>`PrioritySuggesterTest`:<br>`tests_never_see_a_real_key`<br>`the_client_always_talks_to_anthropic`<br>The image takes only listed files (`.dockerignore`).<br>Live (2026-12-08): the revision `fault-reports-00006-jss` takes `ANTHROPIC_API_KEY` from Secret Manager ([`research.md`][c-research] topic 14, "After the fix deploy"). Steps 3, 6a, 6b |
| Structured AI answer (JSON), validated on the server; defined behaviour on an invalid answer, a timeout or an outage | The request asks for JSON following a schema (`priority`, `reason`). The server accepts an answer only if it ended normally (`end_turn`; a stop at `max_tokens` or a refusal doesn't count), has exactly these two fields, a priority of `high`, `medium` or `low` (since Part D in any capitalisation, kept in lowercase) and a readable reason of at most 300 characters; nothing is repaired except that spaces at the ends of the reason are trimmed. Timeouts 10 s (3 s to connect), no retries. On an invalid answer, a timeout or a temporary outage the person sees "The AI could not suggest a priority right now. Please try again, or choose a priority yourself."; without a key or on a lasting error (e.g. the API account's spend limit) "AI suggestions are not available right now. Please choose a priority yourself." The details go to the log, and the text typed stays in the form. The form works without the AI; the operator switches it on and off (`ai:on`, `ai:off`) | `PrioritySuggesterTest`, e.g.:<br>`an_invalid_answer_is_refused_not_repaired`<br>`an_answer_that_did_not_end_normally_is_refused`<br>`no_answer_at_all_is_reported_without_a_retry`<br>`ReportSuggestionTest`:<br>`a_failed_suggestion_shows_the_message_and_keeps_what_was_typed`<br>`AiSwitchTest`.<br>Real calls: 2 on 2026-12-06 (one of them a prompt-injection attempt) and 2 in production, both "High" with 613 input and 66 output tokens (2026-12-07: from the app's log line and the saved report; 2026-12-08: screenshot 2, from the log line, not saved; [`research.md`][c-research] topic 12, "Real AI calls"). Step 3 |
| Storage in a cloud database | Neon Postgres 18.7, AWS Frankfurt, free plan: the app uses the pooled host, the migrations job the direct host, both over TLS with `sslmode=verify-full` | The table `fault_reports` in the Neon console (screenshot 4). Live: the service and the migrations job connect with `verify-full`; from WSL and inside the image, a certificate checked against a self-made CA is refused ([`research.md`][c-research] topic 12). Steps 1, 6b, 6c |
| Protection against runaway costs: limited input length, rate limit per person, limited answer length | Input: title and location at most 100, description at most 1,000 characters, no control characters except tab and line breaks; the same rules for the suggestion and for saving. Rate limits: AI suggestions 5 per minute and 30 per day per person, 300 per day for everyone; saving 10 per hour per person (for both, only approved accounts are counted); sign-in 20 per minute per IP address. Answer: `max_tokens` 1024 (thinking included), reason at most 300 characters. A spend limit on the Claude API account (confirmed by the student on 2026-12-06, before the first call), and a budget alert plus a spend cap for Cloud Run (whether Google enforces the cap on a Free Trial account isn't stated, [`research.md`][c-research] topic 12) | `ReportInputTest`; `RateLimitTest`, e.g.:<br>`a_suggestion_over_the_limit_per_minute_is_refused_without_a_call`<br>`the_daily_total_for_everyone_says_not_available`<br>`PrioritySuggesterTest`:<br>`the_request_follows_the_decided_settings`<br>Live (2026-12-07): the sign-in limit counts the real client IP; a forged `X-Forwarded-For` doesn't change it. Budget alert and spend cap: [`screenshots/gcp-budgets.png`][c-budgets]. Steps 3, 4 |
| Versioning with Git | A public GitHub repository; every step committed, the AI's output first, then each review fix naming its finding (raw commits above); the deployed image is tagged with its commit; secrets are not in Git (`.gitignore`) | [`git log -- aufgabe-2`][c-history]; `deploy/deploy.sh` (tag = commit). The submitted state gets the tag `aufgabe-2-submission` |
| Findings from Part A fixed, as far as they concern the architecture | The findings that concern the architecture are fixed, except A3 (partly: no alerts on the logs yet); open or partly fixed findings have their reasons in the next table | Next table |
:::

## Findings from Part A

Status: **fixed**, **partly** (what is missing is said), **open** (with the reason). The last seven rows (AI-…) are findings that only the AI review found (A.3).

::: fixes
| Finding | Status | What was done | Evidence |
|---|---|---|---|
| S1 No login; reports with name and email public | fixed | Sign-in with Firebase Authentication, with roles and policies (requirement 1), instead of the university's single sign-on that the measure suggested | `ReportAccessTest`, `LoginTest`; step 2a |
| S2 No rate limiting | fixed | Limits per person and in total (requirement 5) | `RateLimitTest`; step 4 |
| S3 Debug mode on by default | fixed | `APP_ENV=production` and `APP_DEBUG=false` in `.env.example` and in the production settings | `EnvExampleTest`; step 1 |
| S4 Missing security headers and cookie hardening | fixed | Content Security Policy with a nonce, HSTS over HTTPS and further headers on every response, also on error pages; the session cookie is secure and encrypted; PHP's version header is off | `SecurityHeadersTest`; checked live on 2026-12-08 ([`research.md`][c-research] topic 12). Steps 1, 6a |
| A1 SQLite and local disk | fixed | Postgres: in Docker for development and tests, Neon in production; sessions and cache in the same database instead of Redis. Neon's docs describe backups kept 30 days, while its data processing addendum says it includes none ([`research.md`][c-research] topic 11) | Requirement 4; steps 1, 6b |
| A2 AI call without timeout | fixed | 10 s timeout (3 s to connect); no retries instead of "at most 1", because before a retry the SDK waits as long as the server's `retry-after` asks, without any limit | `PrioritySuggesterTest`:<br>`a_retry_after_header_does_not_make_people_wait`<br>Step 3 |
| A3 Logging not fit for the cloud | partly | JSON log lines on stderr, collected by Cloud Logging in a bucket in the EU; `/up` checks the database. No alerts yet | `HealthCheckTest`; logs in the EU bucket measured ([`research.md`][c-research] topic 12); steps 1, 6b |
| A4 No secret management | fixed | Secret Manager with pinned versions; a spend limit on the API account | Requirement 2; step 6b |
| A5 No pagination; SDK client and model hard-coded | fixed | 25 reports per page; the client is built from the configuration, the model comes from `ANTHROPIC_MODEL` | `ReportListTest`; steps 3, 5a |
| K1 Prompt injection | fixed | The report goes to Claude between `<report>` tags, with `<` and `>` in its text escaped, and the system prompt says to treat it only as a description of the fault; the answer is validated exactly, a reason over 300 characters is refused; the facility team sets the final priority | `PrioritySuggesterTest`:<br>`the_report_is_sent_between_tags_that_its_text_cannot_close`<br>Real call (2026-12-06): a report that closed the tag itself and demanded "high" got "low" ([`research.md`][c-research] topic 12). Part D: both injection attempts failed in all three runs. Step 3 |
| K2 Saved suggestion can belong to another text | fixed | The suggestion is kept with a fingerprint of the text; on saving, a suggestion for a different text is discarded | `ReportSuggestionTest`:<br>`a_suggestion_for_a_different_text_is_not_saved`<br>Step 3 |
| K3 Misclassification and automation bias | partly | An emergency notice on the form ("call 112"); while the AI is on, the form says that its suggestion can be wrong; the facility team sets the final priority. No keyword rule (gas, smoke, fire → high): it would hide the model's weaknesses in Part D | `ReportFormNoticesTest`; screenshot 1; step 5a |
| K4 No evaluation, monitoring or traceability | partly | Every saved suggestion keeps the model, the prompt version and the token counts; the token counts also go to one log line per call. The evaluation with a test set is Part D; alerts on the logs are missing (A3) | `ReportSuggestionTest`, `PrioritySuggesterTest`; step 3 |
| D1 Text sent to Anthropic without DPA, transfer assessment or notice | partly | The privacy notice says what is sent, where, and on which safeguards; only title, location and description are sent, no name or email. Part E: Anthropic's data processing addendum is part of its Commercial Terms, transfers under EU Standard Contractual Clauses; a transfer impact assessment is open | `PrivacyPageTest`; step 5b; Part E |
| D2 No privacy notice or legal notice | fixed | A privacy notice at `/privacy`, linked in the footer, with short notices on the form and the registration page. A legal notice at `/legal-notice` under § 18(1) MStV (Part E), linked from every page; for the course project it shows the details as set where the app is deployed (Part E) | `PrivacyPageTest`, `LegalNoticeTest`; steps 5b, 6c; Part E [`d9af874`][c-e-raw], [`627757d`][c-e-fix] |
| D3 No retention period or deletion | open | Automatic deletion needs a scheduler, which the deployment doesn't have; the privacy notice names the date by which accounts and reports are deleted | `PRIVACY_DELETE_BY` (`config/privacy.php`) |
| D4 Personal data stored unencrypted | fixed | Sessions encrypted (`SESSION_ENCRYPT=true`); Neon encrypts its storage (AES-256); reports no longer carry a name or email of their own | `deploy/production.env.example.yaml`; [`research.md`][c-research] topic 10 (N10); steps 1, 2a |
| Q1 No functional tests | partly | 209 PHPUnit and 28 JavaScript tests at the end of Part C, 248 PHPUnit tests after Parts D and E (2026-12-08); not yet run in CI (Task 3) | `php artisan test`, `npm test` |
| Q2 Reporter sets the final priority | fixed | The reporter's choice is kept as the reported priority; only the facility team sets the final priority and the status | `ReportTriageTest`; step 2c |
| Q3 Badge crashes on an unknown priority | fixed | Priorities as an enum, checked by the validation and by the database; the badge copes with a missing or unknown value | `ReportTriageTest`:<br>`the_database_refuses_unknown_values`<br>Step 2c |
| AI-A2 Answer checked only with `isset()` | fixed | The exact check of requirement 3 | `PrioritySuggesterTest`:<br>`an_invalid_answer_is_refused_not_repaired` |
| AI-A7 A stop at `max_tokens` isn't checked | fixed | Only a normal end is accepted | `PrioritySuggesterTest`:<br>`an_answer_that_did_not_end_normally_is_refused` |
| AI-S6 Operator messages shown to users | fixed | Fixed sentences for people, the details in the log | `PrioritySuggesterTest`:<br>`api_errors_give_a_message_for_people_and_the_details_to_the_log` |
| AI-S7 AI fields mass-assignable | fixed | No longer mass-assignable | `ReportSuggestionTest`:<br>`the_ai_fields_cannot_be_set_by_mass_assignment` |
| AI-C7 No trusted-proxy configuration | fixed | Only the direct peer (Cloud Run's front end) is trusted, and only for two headers; checked live | `TrustedProxyTest`; [`research.md`][c-research] topic 12 |
| AI-A8 The prototype's agent instructions | fixed | `CLAUDE.md` and `AGENTS.md` removed from the final app | Step 1 |
| AI-C4 Lasting API errors shown as temporary; nobody alerted | partly | Lasting errors (e.g. a rejected key, the spend limit) now say "not available" and go to the log with their code; still no alert | `PrioritySuggesterTest`:<br>`the_monthly_spend_cap_needs_the_operator` |
:::

:::: screens
## Screenshots

**App** (2026-12-08, 21:25–21:26 UTC): the live service (revision `fault-reports-00006-jss`), signed in as a test reporter account, in headless Chrome 390 px wide. The account's email address in the header was blurred in the browser before each screenshot. The reports are invented.

::: shots
![Screenshot 1 – Entry form, with the emergency notice and the note on the AI](../docs/screenshots/app-1-entry-form.png)

![Screenshot 2 – AI suggestion, with the label "AI suggestion": "High" with its reason, preselected; the reporter can keep it or choose another priority](../docs/screenshots/app-2-ai-suggestion.png)

![Screenshot 3 – The reporter's list: only the account's own 3 reports](../docs/screenshots/app-3-list.png)
:::
::::

:::: screens
**Cloud consoles** (2026-12-07, taken by the student; the Firebase console shows German labels):

![Screenshot 4 – Database: the table `fault_reports` in the Neon console (reports 1 and 2 are test entries of the student's own test accounts)](../docs/screenshots/console-neon-tables.png)

![Screenshot 5 – Authentication: the users in the Firebase console; email addresses and user IDs were blurred afterwards](../docs/screenshots/console-firebase-users.png){width=70%}
::::

## Open points

- K3 keyword rule and D3 automatic deletion: open, with the reasons above.
- D1: the transfer impact assessment for Anthropic is open (Part E).
- No alerts on the logs (A3, AI-C4).
- No CI pipeline yet (Q1): Task 3 adds one.
- Local development and production share one Firebase project, and `localhost` stays an authorized domain; no staging environment ([`docs/architecture.md`][c-architecture], "Environments").

[c-full]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/implementation.md
[c-research]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/research.md
[c-architecture]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/architecture.md
[c-budgets]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/screenshots/gcp-budgets.png
[c-history]: https://github.com/dpfx/mobile-systems-and-cloud/commits/aufgabe-2-submission/aufgabe-2
[c-step0]: https://github.com/dpfx/mobile-systems-and-cloud/commit/93904f1
[c-step1]: https://github.com/dpfx/mobile-systems-and-cloud/commit/72c2436
[c-step2a]: https://github.com/dpfx/mobile-systems-and-cloud/commit/2006730
[c-step2b]: https://github.com/dpfx/mobile-systems-and-cloud/commit/ba47924
[c-step2c]: https://github.com/dpfx/mobile-systems-and-cloud/commit/6f1d884
[c-step3]: https://github.com/dpfx/mobile-systems-and-cloud/commit/516203b
[c-step4]: https://github.com/dpfx/mobile-systems-and-cloud/commit/17703a9
[c-step5a]: https://github.com/dpfx/mobile-systems-and-cloud/commit/3094473
[c-step5b]: https://github.com/dpfx/mobile-systems-and-cloud/commit/32ffdfd
[c-step6a]: https://github.com/dpfx/mobile-systems-and-cloud/commit/3b32e92
[c-step6b]: https://github.com/dpfx/mobile-systems-and-cloud/commit/24d1e1a
[c-step6c]: https://github.com/dpfx/mobile-systems-and-cloud/commit/bf84e03
[c-e-raw]: https://github.com/dpfx/mobile-systems-and-cloud/commit/d9af874
[c-e-fix]: https://github.com/dpfx/mobile-systems-and-cloud/commit/627757d
