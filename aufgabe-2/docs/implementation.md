# Implementation – Task 2, Part C

The final app is `aufgabe-2/fault-reports/`, a reworked copy of the prototype (step 0, `93904f1`); the prototype stays unchanged in `aufgabe-2/prototype/` for Part A's references. It was built in steps. Each step went: plan and the student's go → the AI's code committed unchanged ("raw AI output") → the student's review and a review by a sub-agent with fresh context → each confirmed finding fixed in a commit that names it.

| Step | Content (findings) | Raw commit |
|---|---|---|
| 1 | Cloud basics (S3, S4, A1, A3, D4, AI-A8, AI-C7) | `72c2436` |
| 2a | Accounts and access on the server (S1) | `2006730` |
| 2b | Sign-in in the browser, verified email for every account | `ba47924` |
| 2c | Facility team's workflow (Q2, Q3) | `6f1d884` |
| 3 | AI service (A2, K1, K2, K4, AI-A2, AI-A7, AI-S6) | `516203b` |
| 4 | Limits (S2) | `17703a9` |
| 5a | Pagination, mass assignment, emergency notice (A5, AI-S7, K3) | `3094473` |
| 5b | Privacy notice (D2) | `32ffdfd` |
| 6a | Container image | `3b32e92` |
| 6b | Deploy script and runbook (A1, A4 in production) | `24d1e1a` |
| 6c | Privacy page (logs in the EU), `sslmode=verify-full` | `bf84e03` |

Tests (2026-12-07): 209 PHPUnit tests with 988 assertions (`php artisan test`): 158 feature test methods, some run with several data sets (208 cases), plus Laravel's example unit test. And 28 JavaScript tests for the sign-in, registration and password-reset pages (`npm test`). All pass. They reach no outside service: Claude is faked, `phpunit.xml` empties the API key, and the Firebase checks use self-made tokens and faked Google keys; the database is the local Postgres in Docker. Test names below are given without their `test_` prefix.

## Minimum requirements

| Requirement (PDF, Part C) | How it is met | Evidence |
|---|---|---|
| Authentication; each person sees only their own reports | Firebase Authentication (email and password) in the browser; every account needs an email address verified by Firebase, and there is a password reset. The server checks the ID token itself (Google's keys, issuer, audience, expiry; a sign-in at most 5 minutes old) and then starts a Laravel session. New accounts wait until the facility team approves them. Policies: a reporter sees and saves only their own reports, and someone else's report answers like a missing one; the facility team sees all | `ReportAccessTest` (`reporters_see_only_their_own_reports`, `a_foreign_report_looks_exactly_like_a_missing_one`, `a_report_is_saved_for_the_signed_in_account_only`), `ReportListTest` (`a_reporter_sees_only_their_own_reports_on_every_page`), `LoginTest` (15), `FirebaseTokenVerifierTest` (15), `RegistrationTest` (14), `login.test.js`. Live: the test account sees only its own 3 of the 5 reports (screenshots 3 and 4); the users in the Firebase console (screenshot 5). Steps 2a–2c |
| No API key of the AI service in the app | The browser never talks to Anthropic; only the server calls the Claude API. The key is in `.env` locally (not in Git) and in Secret Manager in production, passed to the service as an environment variable with a pinned version; it is never in the repository, the image or a page | `SecurityHeadersTest` (`pages_send_the_security_headers`: the Content Security Policy lets pages connect only to the app itself and Firebase's sign-in service, `connect-src 'self' https://identitytoolkit.googleapis.com`); `PrioritySuggesterTest` (`tests_never_see_a_real_key`, `without_a_key_no_request_is_sent`, `the_client_always_talks_to_anthropic`); the image takes only listed files (`.dockerignore`, step 6a, review R3). Live: the revision `fault-reports-00003-r9t` takes `ANTHROPIC_API_KEY` from Secret Manager (checked 2026-12-08, `research.md` topic 12). Steps 3, 6a, 6b |
| Structured AI answer (JSON), validated on the server; defined behaviour on an invalid answer, a timeout or an outage | The request asks for JSON following a schema (`priority`, `reason`). The server accepts an answer only if it ended normally (`end_turn`; a stop at `max_tokens` or a refusal doesn't count), has exactly these two fields, a priority of `high`, `medium` or `low` (since Part D in any capitalisation, kept in lowercase; `evaluation.md`) and a readable reason of at most 300 characters; nothing else is repaired (only spaces at the ends of the reason are trimmed). Timeouts 10 s (3 s to connect), no retries. On an invalid answer, a timeout or a temporary outage the person sees "The AI could not suggest a priority right now. Please try again, or choose a priority yourself."; without a key or on a lasting error (e.g. the API account's spend limit) "AI suggestions are not available right now. Please choose a priority yourself." The details go to the log, and the text typed stays in the form. The form works without the AI; the operator switches it on and off (`ai:on`, `ai:off`) | `PrioritySuggesterTest` (18, e.g. `an_invalid_answer_is_refused_not_repaired`, `an_answer_that_did_not_end_normally_is_refused`, `no_answer_at_all_is_reported_without_a_retry`, `api_errors_give_a_message_for_people_and_the_details_to_the_log`), `ReportSuggestionTest` (`a_failed_suggestion_shows_the_message_and_keeps_what_was_typed`), `AiSwitchTest`. Real calls: 2 on 2026-12-06 (step 3, one of them a prompt-injection attempt) and 1 on 2026-12-07 in production (screenshot 2: "High"; 613 input and 66 output tokens, from the app's log line and the saved report); `research.md` topic 12, "Real AI calls". Step 3 |
| Storage in a cloud database | Neon Postgres 18.7, AWS Frankfurt, free plan: the app uses the pooled host, the migrations job the direct host, both over TLS with `sslmode=verify-full` | The reports table in the Neon console (screenshot 4). Live: the migrations job and the service connect with `verify-full`; from WSL and inside the image, a certificate checked against a self-made CA is refused (`research.md` topic 12, "Checks on the deployed service"). Steps 1, 6b, 6c |
| Protection against runaway costs: limited input length, rate limit per person, limited answer length | Input: title and location at most 100, description at most 1,000 characters (a line break counts once), no control characters except tab and line breaks; the same rules for the suggestion and for saving, and the same lengths in the form. Rate limits: AI suggestions 5 per minute and 30 per day per person, 300 per day for everyone; saving 10 per hour per person (for both, only approved accounts are counted); sign-in 20 per minute per IP address. Answer: `max_tokens` 1024 (thinking included), reason at most 300 characters. A spend limit on the Claude API account (confirmed by the student on 2026-12-06, before the first call; `TODO.md`), and a budget alert plus a spend cap for Cloud Run (set up; whether Google enforces the cap on a Free Trial account isn't stated, `research.md` topic 12) | `ReportInputTest` (6), `RateLimitTest` (10, e.g. `a_suggestion_over_the_limit_per_minute_is_refused_without_a_call`, `the_daily_total_for_everyone_says_not_available`, `pending_and_rejected_accounts_do_not_use_up_the_daily_total`), `PrioritySuggesterTest` (`the_request_follows_the_decided_settings`, `a_reason_of_exactly_the_maximum_length_is_accepted`). Live: the client IP the sign-in limit counts by is the real one, a forged `X-Forwarded-For` doesn't change it (2026-12-07); budget alert and spend cap: `screenshots/gcp-budgets.png`. Steps 3, 4 |
| Versioning with Git | A public GitHub repository; every step committed, the AI's output first, then each review fix naming its finding (table above); the deployed image is tagged with its commit; secrets are not in Git (`.gitignore`) | `git log -- aufgabe-2`; `deploy/deploy.sh` (tag = commit). The submitted state gets the tag `aufgabe-2-submission` |
| Findings from Part A fixed, as far as they concern the architecture | The findings that concern the architecture are fixed, except A3 (partly: no alerts on the logs yet); the findings left open or partly fixed have their reasons in the next section | Table below |

## Findings from Part A

Status: **fixed**, **partly** (what is missing is said), **open** (with the reason), **Part E** (handled in `operations.md`).

| Finding | Status | What was done | Evidence |
|---|---|---|---|
| S1 No login; reports with name and email public | fixed | Sign-in with Firebase Authentication, the PDF's example (Part B), with roles and policies (requirement 1), instead of the university's single sign-on that the measure suggested | `ReportAccessTest`, `LoginTest`; step 2a |
| S2 No rate limiting | fixed | Limits per person and in total (requirement 5) | `RateLimitTest`; step 4 |
| S3 Debug mode on by default | fixed | `APP_ENV=production` and `APP_DEBUG=false` in `.env.example` and in the production settings; development overrides them in its own `.env` | `EnvExampleTest`; `deploy/production.env.example.yaml`; step 1 |
| S4 Missing security headers and cookie hardening | fixed | Content Security Policy with a nonce, HSTS over HTTPS and further headers on every response, also on error pages; the session cookie is secure and encrypted; PHP's version header is off | `SecurityHeadersTest` (5). Live (2026-12-08, `research.md` topic 12): HSTS, CSP, `nosniff`, `X-Frame-Options`, no `X-Powered-By`; both cookies `secure`, the session cookie also `httponly` (since Part E, `d9af874`, only the session cookie is set: Laravel's unused `XSRF-TOKEN` is switched off, `operations.md`); `/.env` and `/server-status` answer 404. Steps 1, 6a |
| A1 SQLite and local disk | fixed | Postgres: in Docker for development and tests, Neon in production. Sessions and cache in the same database instead of Redis (one service fewer, free); Neon's docs describe backups kept 30 days, while its data processing addendum says it includes none (`research.md` topic 11, contradiction 3) | Requirement 4; steps 1, 6b |
| A2 AI call without timeout | fixed | 10 s timeout (3 s to connect); no retries instead of "at most 1": before a retry the SDK waits as long as the server's `retry-after` asks, without any limit, while the person waits (`config/services.php`); the person can click again, and the limits count failed tries | `PrioritySuggesterTest` (`the_client_uses_the_timeouts_and_retries_from_the_config`, `a_retry_after_header_does_not_make_people_wait`); step 3 |
| A3 Logging not fit for the cloud | partly | JSON log lines on stderr in Google's format, collected by Cloud Logging in a bucket in the EU; `/up` checks the database. No alerts yet | `HealthCheckTest`; `.env.example` (`LOG_CHANNEL=stderr`); `research.md` topic 12 (logs in the EU bucket, measured); steps 1, 6b |
| A4 No secret management | fixed | Secret Manager with pinned versions; a spend limit on the API account (confirmed 2026-12-06, `TODO.md`) | Requirement 2; step 6b |
| A5 No pagination; SDK client and model hard-coded | fixed | 25 reports per page; the client is built from the configuration, the model comes from `ANTHROPIC_MODEL` | `ReportListTest` (6); `config/services.php`; steps 3, 5a |
| K1 Prompt injection | fixed | The report goes to Claude between `<report>` tags, with `<` and `>` in its text escaped, and the system prompt says to treat it only as a description of the fault; the answer is validated exactly, and a reason over 300 characters is refused; the facility team sets the final priority (Q2). In the real check (2026-12-06), a report that closed the tag itself and demanded "high" with a phone number as the reason got "low" | `PrioritySuggesterTest` (`the_report_is_sent_between_tags_that_its_text_cannot_close`); `research.md` topic 12, "Real AI calls"; `evaluation.md` (Part D: both injection attempts failed in all three runs); step 3 |
| K2 Saved suggestion can belong to another text | fixed | The suggestion is kept with a fingerprint of the text; on saving, a suggestion for a different text is discarded | `ReportSuggestionTest` (`a_suggestion_for_a_different_text_is_not_saved`); step 3 |
| K3 Misclassification and automation bias | partly | An emergency notice on the form ("call 112"); while the AI is on, the form says that its suggestion can be wrong; the facility team sets the final priority. No keyword rule (gas, smoke, fire → high): it would hide the model's weaknesses in Part D | `ReportFormNoticesTest` (3); screenshot 1; step 5a |
| K4 No evaluation, monitoring or traceability | partly | Every saved suggestion keeps the model, the prompt version and the token counts; the facility team sees model and prompt version on the report, and the token counts are stored and written to one log line per call. The evaluation with a test set is in `evaluation.md` (Part D); alerts on the logs are still missing (A3) | `ReportSuggestionTest` (`a_suggestion_is_shown_and_saved_with_model_prompt_version_and_tokens`), `PrioritySuggesterTest` (`each_call_logs_exactly_one_line_without_the_report_or_the_key`); step 3 |
| D1 Text sent to Anthropic without DPA, transfer assessment or notice | partly | The privacy notice says what is sent, where, and on which safeguards; only title, location and description are sent, no name or email. Part E: Anthropic's data processing addendum is part of its Commercial Terms, transfers under EU Standard Contractual Clauses (`research.md` topic 14); a transfer impact assessment is open | `/privacy`; `PrivacyPageTest`; step 5b; `operations.md` |
| D2 No privacy notice or legal notice | fixed (for the course project: the legal notice shows the details as set where the app is deployed, `operations.md`) | A privacy notice at `/privacy`, linked in the footer of the app's pages, with short notices on the form and the registration page; who is responsible and the deletion date come from the deployment's settings. A legal notice at `/legal-notice` under § 18(1) MStV (Part E, `d9af874`, `627757d`), linked from every page, the error pages included | `PrivacyPageTest` (11), `LegalNoticeTest` (5); steps 5b, 6c; `operations.md` |
| D3 No retention period or deletion | open | Automatic deletion needs a scheduler, which the deployment doesn't have; the privacy notice names the date by which accounts and reports are deleted | `PRIVACY_DELETE_BY` (`config/privacy.php`) |
| D4 Personal data stored unencrypted | fixed | Sessions encrypted (`SESSION_ENCRYPT=true`); Neon encrypts its storage (AES-256, N10); reports no longer carry a name or email of their own | `deploy/production.env.example.yaml`; `research.md` topic 10 (N10); steps 1, 2a |
| Q1 No functional tests | partly | 209 PHPUnit and 28 JavaScript tests at the end of Part C, 248 PHPUnit tests after Parts D and E (2026-12-08); not yet run in CI (Task 3) | `php artisan test`, `npm test` |
| Q2 Reporter sets the final priority | fixed | The reporter's choice is kept as the reported priority; only the facility team sets the final priority and the status | `ReportTriageTest` (12); step 2c |
| Q3 Badge crashes on an unknown priority | fixed | Priorities as an enum, checked by the validation and by the database; the badge copes with a missing or unknown value | `ReportTriageTest` (`the_database_refuses_unknown_values`, `the_priority_badge_copes_with_a_missing_or_unknown_value`); step 2c |

Findings that only the AI review found (A.3), fixed or partly fixed:

| Finding | What was done | Evidence |
|---|---|---|
| AI-A2 Answer checked only with `isset()` | The exact check of requirement 3 | `PrioritySuggesterTest` (`an_invalid_answer_is_refused_not_repaired`) |
| AI-A7 A stop at `max_tokens` isn't checked | Only a normal end is accepted | `PrioritySuggesterTest` (`an_answer_that_did_not_end_normally_is_refused`) |
| AI-S6 Operator messages shown to users | Fixed sentences for people, the details in the log | `PrioritySuggesterTest` (`api_errors_give_a_message_for_people_and_the_details_to_the_log`) |
| AI-S7 AI fields mass-assignable | No longer mass-assignable | `ReportSuggestionTest` (`the_ai_fields_cannot_be_set_by_mass_assignment`) |
| AI-C7 No trusted-proxy configuration | Only the direct peer (Cloud Run's front end) is trusted, and only for two headers; checked live in step 6c | `TrustedProxyTest`; `research.md` topic 12 |
| AI-A8 The prototype's agent instructions | `CLAUDE.md` and `AGENTS.md` were removed from the final app | Step 1 (`72c2436`) |
| AI-C4 Lasting API errors shown as temporary; nobody alerted | Partly: lasting errors (e.g. a rejected key, the spend limit) now say "not available" and go to the log with their code; still no alert | `PrioritySuggesterTest` (`api_errors_give_a_message_for_people_and_the_details_to_the_log`, `the_monthly_spend_cap_needs_the_operator`) |

## Screenshots

**App** (2026-12-08, 21:25–21:26 UTC): the live service (revision `fault-reports-00006-jss`), signed in as a test reporter account, in headless Chrome 390 px wide. The account's email address in the header was blurred in the browser before each screenshot. The reports are invented.

1. Entry form, with the emergency notice and the note on the AI: ![Entry form](screenshots/app-1-entry-form.png)
2. AI suggestion, with the label "AI suggestion": "High" with its reason, preselected; the reporter can keep it or choose another priority: ![AI suggestion](screenshots/app-2-ai-suggestion.png)
3. The reporter's list: only the account's own 3 reports: ![List](screenshots/app-3-list.png)

**Cloud consoles** (2026-12-07, taken by the student; the Firebase console shows German labels):

4. Database: the table `fault_reports` in the Neon console (reports 1 and 2 are test entries of the student's own test accounts): ![Neon table](screenshots/console-neon-tables.png)
5. Authentication: the users in the Firebase console; email addresses and user IDs were blurred afterwards: ![Firebase users](screenshots/console-firebase-users.png)

## Open points

- K3 keyword rule and D3 automatic deletion: open, with the reasons above.
- D1: the transfer impact assessment for Anthropic is open (`operations.md`).
- No alerts on the logs (A3, AI-C4): open.
- No CI pipeline yet (Q1): Task 3 adds one.
- Local development and production share one Firebase project, and `localhost` stays an authorized domain; no staging environment (`architecture.md`, "Environments").
