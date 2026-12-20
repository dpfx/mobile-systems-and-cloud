# Monitoring and kill switch – Task 3, Part B

The full record of Part B: what is monitored, how, and the evidence from production. Facts from official sources are in [`research.md`](research.md), topic 13 (IDs in brackets, e.g. [MO1]); the decisions are 7a–7f in [`../CLAUDE.md`](../CLAUDE.md); the definitions of the metrics, alerts and dashboard are files in [`../fault-reports/deploy/monitoring/`](../fault-reports/deploy/monitoring/).

The task (handout, page 10):

> Health-Endpunkt, strukturierte Logs ohne personenbezogene Inhalte und mindestens drei Metriken, davon mindestens zwei KI-spezifisch (z. B. Latenz der KI-Aufrufe, Anteil ungültiger Antworten, Tokenverbrauch)
>
> Ein Dashboard und mindestens ein Alarm (z. B. Fehlerquote oder Kostenbudget)
>
> Kill-Switch: Die KI-Funktion lässt sich ohne neues App-Update abschalten (Feature Flag, z. B. Umgebungsvariable oder Firebase Remote Config). Die App funktioniert dann ohne KI-Vorschlag weiter. Warum ist das bei mobilen Apps besonders wichtig?

("A health endpoint, structured logs without personal content and at least three metrics, at least two of them AI-specific (e.g. latency of the AI calls, share of invalid answers, token usage). A dashboard and at least one alert (e.g. error rate or cost budget). Kill switch: the AI feature can be switched off without a new app update (feature flag, e.g. an environment variable or Firebase Remote Config); the app then keeps working without the AI suggestion. Why does this matter especially for mobile apps?")

## Overview

| Requirement | What | Evidence |
|---|---|---|
| Health endpoint | `/up`, which also checks the database | 200 after every deployment; the Deploy job's own check |
| Structured logs without personal content | JSON lines in Google's format; the app logs IDs, never names, email addresses or report texts | A real log line below; tests |
| ≥ 3 metrics, ≥ 2 AI-specific | AI suggestions by outcome (share of failures), AI call latency, input and output tokens; plus Cloud Run's requests, latency and instances | The smoke test: 20 real suggestions |
| A dashboard | "fault-reports: app and AI" in Cloud Monitoring | Screenshot |
| ≥ 1 alert | Server errors (5xx), AI suggestions failing, plus Task 2's budget alert | The AI alert fired and recovered; screenshots of both emails |
| Kill switch | A setting in the database, switched with `php artisan ai:off` / `ai:on` | Screenshots of the form with the AI on and off; tests |
| Why for mobile apps | Section "Why the kill switch matters especially for mobile apps" | Reasoning |

All monitoring is Google Cloud Monitoring (decision 7), on the project of the app's Cloud Run service.

## Health endpoint

Laravel's health route `/up` (`bootstrap/app.php`) answers 200 when the app has started. Since Task 2 (finding A3) it also runs `select 1` on the database: if the query fails, `/up` answers 500 and the error is logged (`app/Providers/AppServiceProvider.php`). It doesn't call the Claude API, as every check would be a paid call.

The Deploy job's last step first checks that the new revision serves all traffic, then requires exactly 200 from the service's `/up`; the deployment checks also request it. Measured: 200 after each deployment, e.g. revision `fault-reports-00017-vcd` on 2026-12-20, the one that brought `duration_ms`.

## Structured logs without personal content

The app writes one JSON line per event to stderr, in the format Cloud Logging reads (Monolog's `GoogleCloudLoggingFormatter`, channel `stderr` in `config/logging.php`). Cloud Logging collects the lines and keeps them for 30 days in the log bucket `fault-reports-logs` in `europe-west1` (Task 2).

A real line from the smoke test (2026-12-20, 13:19:34 UTC; read with `gcloud logging read`; the timestamp left out, the keys in a readable order):

```json
{
  "severity": "INFO",
  "logName": "run.googleapis.com%2Fstderr",
  "jsonPayload": {
    "channel": "production",
    "message": "AI suggestion made",
    "context": {
      "duration_ms": 846,
      "input_tokens": 576,
      "message_id": "msg_011CiD3ZmSuD3woohave1rnD",
      "model": "claude-haiku-5-5",
      "output_tokens": 62
    },
    "extra": {}
  }
}
```

The app's own lines and their fields:

| Line | Fields |
|---|---|
| AI suggestion made | `message_id`, `model`, `input_tokens`, `output_tokens`, `duration_ms` |
| AI suggestion failed | `case`, `check`, `exception`, `status`, `error_type`, `error_code`, `request_id`, `message_id`, `model`, `input_tokens`, `output_tokens`, `duration_ms` |
| Report triaged | `report_id`, `priority`, `status`, `by_user_id` |
| Registration decided | `status`, `account_id`, `by_user_id` |
| Firebase sign-in rejected | `reason` (why the token was rejected) |
| Sign-in refused (sign-in too old, email address not verified, email address linked to another account) | `firebase_uid` |
| AI suggestions switched on / off | none |

The AI lines never contain the report's text or the API key; a test checks this for every outcome of a call (`PrioritySuggesterTest`, `test_each_call_logs_exactly_one_line_without_the_report_or_the_key`).

*Interpretation (decision 7b):* "ohne personenbezogene Inhalte" is read as "without personal content": the app logs no names, email addresses or report texts. It does log IDs (account and report IDs, the Firebase UID of a refused sign-in), so that the record shows who triaged which report; under the GDPR, such pseudonymous IDs are still personal data. Cloud Run's own request logs contain the client's IP address, browser and URL (Task 2, `research.md` topic 11); they are the platform's standard, needed to look into problems, kept 30 days in the EU and named in the app's privacy notice. The stricter alternative, not chosen: an exclusion filter that keeps the request logs out of storage. Cloud Run's metrics and the log-based metrics would keep working, as log-based metrics count entries regardless of exclusion filters [MO2], but no single request could be looked up any more.

## Metrics

At least three metrics, at least two of them AI-specific (decision 7a). The AI metrics are log-based metrics: Cloud Logging counts the app's two AI lines and extracts values from them. Cloud Run's metrics need no setup.

| Metric | Type | From | Shows | AI |
|---|---|---|---|---|
| `ai_suggestions` | counter, labels `outcome` (made, failed) and `case` | both AI lines | Suggestion attempts; the share of failed ones (invalid answers, refusals, API errors, timeouts) | yes |
| `ai_latency` | distribution, ms | `duration_ms` of both lines | How long a call to Claude takes | yes |
| `ai_input_tokens`, `ai_output_tokens` | distributions | `input_tokens`, `output_tokens` of calls that got an answer | Token usage, which drives the cost; two metrics, as a distribution metric has one value extractor [MO3] and the two have different prices | yes |
| `run.googleapis.com/request_count` | counter, label `response_code_class` | Cloud Run | Requests by status class, e.g. 5xx [MO5] | no |
| `run.googleapis.com/request_latencies` | distribution, ms | Cloud Run | Response times [MO5] | no |
| `run.googleapis.com/container/instance_count` | gauge, label `state` | Cloud Run | Active and idle instances [MO5] | no |

**The new field `duration_ms`.** Until step 7 the AI lines had no duration. `PrioritySuggester` now reads a monotonic clock (`hrtime`) right before the call to Claude and logs the time until the answer, in whole milliseconds, in both lines; checking the answer afterwards is not included. A failure before any call (no key) logs `null` and is left out of the latency metric. Tests: every way a call can end (a suggestion, an invalid answer, an API error, no answer, a stop at `max_tokens`, an answer that isn't the API's JSON) gets a fake answer 60 ms late and must log 50 to 999 ms; without a key the field is `null` (`PrioritySuggesterTest`).

**What the counter counts (review M8).** `ai_suggestions` counts attempts, not calls: without a key the app logs "AI suggestion failed" with the case `missing_key` before any call, and that is counted as a failure too; the alert then also catches a lost key.

**Created as files (decision 7c).** Each metric is a YAML file in `deploy/monitoring/`, created with `gcloud logging metrics create <name> --config-from-file=<file>` as in that folder's README, and read back field by field against its file. A metric counts only lines written after it was created [MO2].

**Measured: values settle within minutes.** A log-based metric writes one value a minute per time series, and entries that arrive late update values already written [MO2]. Read at 13:20:44 UTC, about a minute after the smoke test's last line, the minute values of `ai_suggestions` summed to 24; read again at 13:24:30 they had been rewritten and summed to 20, the number of log lines, and each of the four AI metrics counted 20 over the window. *Interpretation:* the last two or three minutes of a chart can still change.

## Dashboard

The dashboard "fault-reports: app and AI" (`deploy/monitoring/dashboard.json`, created with `gcloud monitoring dashboards create`) has eight tiles: AI suggestions per interval by outcome; share of failed AI suggestions; AI call latency (median and 95th percentile); tokens per AI call (mean, input and output); requests per second by status class; request latency (95th percentile); container instances by state; and a note on the kill switch. A chart's interval changes with its time range [MO6], so the titles say "per interval" and requests are shown as a rate (review M4).

![The dashboard "fault-reports: app and AI" in the Cloud Console, time range one hour, on 2026-12-20 around 14:25 CET: a bar of 20 suggestions (made) between 14:15 and 14:20; the share of failed suggestions at 0; AI latency median about 1,000 ms and 95th percentile about 1,500 ms; about 600 input and 65 output tokens per call; requests per second by status class; request latency; instances; the kill-switch note](screenshots/monitoring-dashboard.png)

Taken by the student after the smoke test (the Console's own labels are German). The values match the log lines: 20 made, none failed; `duration_ms` median 984.5 ms and maximum 1,760 ms; median 598 input and 64 output tokens. With no failures, the share chart shows a single point at 0, not an empty chart (review M5, measured).

## Alerts

| Alert | Where | Condition | Notifies |
|---|---|---|---|
| Server errors (5xx) | Cloud Monitoring (`alert-server-errors.json`) | At least one response with status 5xx from the service within 5 minutes (`request_count`, `response_code_class = "5xx"`) | Email |
| AI suggestions failing | Cloud Monitoring (`alert-ai-failing.json`) | At least 3 failed AI suggestions within 15 minutes (`ai_suggestions`, `outcome = "failed"`) | Email |
| Budget | Cloud Billing (Task 2) | €5 per month for the billing account, notifications at 50, 90 and 100 %; plus a spend cap of €5 per month for the project (Task 2's `operations.md`: "a spend cap for Cloud Run"; both in `../../aufgabe-2/docs/screenshots/gcp-budgets.png`) | Email |

How the two Cloud Monitoring alerts are built (decision 7d):

- **Absolute counts, not rates.** With a few users, a share of errors per request jumps between 0 and 100 %. In this app every 5xx is a bug or an outage (unknown paths give 404), so one is enough; a single failed AI suggestion (e.g. one invalid answer) is not urgent, three within 15 minutes suggest an outage, a reached spend cap or a rejected key.
- **"At least" as "greater than".** A threshold condition supports only "greater than" and "less than" [MO4]: `> 0` and `> 2`.
- **Gaps in the data.** A log-based metric can have gaps [MO2]; missing data counts as "not firing", which needs a condition duration of at least 60 seconds [MO4]. Both conditions therefore hold for a minute before they fire (review M1).
- **What to do.** Each policy's documentation goes into the email. The AI alert's says what the case field tells and how to switch the AI off: `php artisan ai:off --env=production`.
- **The channel.** The email channel was created by the student in the Console, so the address is in no file of the repository; it is passed to `gcloud monitoring policies create --notification-channels` when a policy is created.

**Measured: the AI alert fired (2026-12-20).** As real calls practically never fail (0 of 20 in the smoke test, 0 of 42 in evaluation run 2), the alert was tested with three log entries written by hand: "AI suggestion failed" with the case `alert_test` and a field `"test": true`, as resource `cloud_run_revision` of the service, since `gcloud logging write` would otherwise write to the resource type `global` [MO11] and the metric would not see them.

| Time (UTC) | Event |
|---|---|
| 13:26:20–21 | The three test entries are written |
| 13:26:00–13:27:00 | The minute value of `ai_suggestions` for `outcome = "failed"`: 3 (read at 13:29:16 with the boundaries 13:26:06–13:27:06; stored later as whole minutes, read at 14:27:20) |
| 13:31:54 | The alert "fault-reports: AI suggestions failing" opens and emails the student |
| 13:41:10–13:41:20 | The condition's 15-minute sum falls from 3 to 2, no longer above the threshold (measured afterwards, see below) |
| 13:45:05 | The alert closes and emails "Alert recovered" (the email gives the duration as 13 mins 10 secs) |

About 5½ minutes from the entries to the email: the metric's one-minute values, their settling, alerting's own evaluation and the condition's minute; the pages read give no figure for this delay. The three test failures also appear on the dashboard as failures.

![The alert email: "Alert firing · Warning – Cloud Run Revision - logging/user/ai_suggestions is above threshold of 2 with a value of 3", start time Dec 20, 2026 at 1:31 PM UTC, policy "fault-reports: AI suggestions failing", condition "At least 3 failed AI suggestions within 15 minutes", labels outcome: failed, and the policy's documentation with the kill-switch commands](screenshots/alert-email.png)

**Measured: the alert recovered by itself.** The condition sums the failures of the last 15 minutes. Queried afterwards (about 14:28 UTC) with the policy's own aggregation (`ALIGN_SUM` over 900 seconds, `REDUCE_SUM`), the sum fell in steps as the window's start moved through the minute of the test entries: 3 for windows starting at 13:26:10 or earlier, 2 from 13:26:20, 1 from 13:26:40 and 0 from 13:27:00. *Interpretation:* the API counts a minute's value in proportion to the part of the minute inside the window; the pages read don't say how a window counts a minute it covers only in part. So the first value no longer above the threshold was 2, the value the recovery email names. From the sum falling to 2 (13:41:20) to the close (13:45:05) took about 3¾ minutes; the pages read give no figure for this delay either.

![The recovery email: "Alert recovered · Warning – Cloud Run Revision - logging/user/ai_suggestions is below threshold of 2 with a value of 2", start time Dec 20, 2026 at 1:31 PM UTC, duration 13 mins 10 secs, policy "fault-reports: AI suggestions failing", condition "At least 3 failed AI suggestions within 15 minutes", labels outcome: failed](screenshots/alert-recovered.png)

The 5xx alert is set up the same way but was not triggered: a 5xx can't be produced in production without breaking the app.

## Smoke test against production

To show the AI metrics with real data, the AI was switched on in production for a short time (decision 7e; cost estimated before the student's go, about $0.002, at most $0.003, capped by the app's limit of 30 suggestions per person and day).

- **Run (2026-12-20, UTC):** AI on with `php artisan ai:on --env=production` at 13:14:31; signed in as the test reporter in a browser driven by Claude (Playwright, the app's public address); 20 suggestions from 13:16:11 to 13:19:34 with the invented texts of the evaluation test set (`evaluation/testset.json`: all 14 cases, then the first 6 again), in four groups of five, a minute apart, because of the app's limit of 5 per minute; only "Suggest priority" was clicked, no report was saved; AI off at 13:19:43 (on for 5 minutes 12 seconds).
- **Result:** 20 suggestions, 0 errors, 18 with the expected priority. Different: `borderline-toilet` low instead of medium (as in both evaluation runs) and `edge-german` high instead of medium. Both injection attempts got the expected priority.
- **Log lines:** 20 "AI suggestion made", all from revision `fault-reports-00017-vcd`. `duration_ms` 687 to 1,760 ms (median 984.5); input tokens 554 to 879 (median 598, sum 12,211); output tokens 51 to 80 (median 64, sum 1,283).
- **Cost:** 12,211 input and 1,283 output tokens at the prices of Claude Haiku 5.5 ($0.10 and $0.50 per million tokens, research topic 12 [EV10]): about $0.0019.

## Kill switch

The AI suggestion is switched off without a new app version and without a deployment (decision 7f, built in Task 2):

- **The switch** is a setting in the database (`settings`, name `ai_suggestions`, value `on` or `off`). `Setting::aiEnabled()` reads it on every request, with no cache, so a change takes effect with the next request.
- **Switching** with `php artisan ai:off --env=production` and `php artisan ai:on --env=production`, from a machine with the production settings (`.env.production`, not in Git). Each switch logs "AI suggestions switched on" or "… off"; measured: that line is written where the command runs, on the operator's machine, not in Cloud Logging.
- **Without the AI** the form shows a note instead of the "Suggest priority" button, and the suggestion endpoint makes no call and answers that the suggestion isn't available; people choose the priority themselves, and saving works as before.
- **Tests:** `AiSwitchTest` (a fresh copy starts with the AI off; the commands switch and log), `ReportSuggestionTest` (`test_while_the_ai_is_off_the_form_shows_a_note_instead_of_the_button`, `test_while_the_ai_is_off_no_request_is_sent`), `ReportFormNoticesTest` (`test_while_the_ai_is_off_the_form_does_not_mention_its_suggestion`).
- **When to use it:** the AI alert's email names the command; the budget alert warns about costs.

*Interpretation:* "ohne neues App-Update" is read as "without a new version of the app": no code change, no new image, no deployment. The task's examples (an environment variable, Firebase Remote Config) are other ways to the same end; an environment variable would need a new Cloud Run revision through `deploy/deploy.sh`, and Firebase Remote Config is meant for flags read by client apps, while this is a web app whose server makes the AI call.

Measured in production on 2026-12-20, with the same form and text before and after `ai:off` (screenshots by Claude, of the page's content only):

![The report form with the AI on: title, location and description of a peeling-paint report, the "Suggest priority" button, and the AI suggestion "Low" with its reason](screenshots/kill-switch-ai-on.png)

![The same form after php artisan ai:off: no "Suggest priority" button; the note "AI suggestions are switched off right now, so please choose a priority yourself. The facility team sets the final priority."; the three priority choices and "Save report" are still there](screenshots/kill-switch-ai-off.png)

## Why the kill switch matters especially for mobile apps

Reasoning, not a measurement:

- **An app update is slow and incomplete.** A new version of a mobile app has to pass the store's review and is then installed by each person, many of them late or never; old versions stay in use for a long time. A problem in the AI feature (wrong or harmful suggestions, a provider outage, costs running away) can't wait for that.
- **A switch on the server reaches every installed version at once.** If the app gets its AI suggestion from its own backend, as here, one switch stops the AI for all versions in use, with the next request.
- **The app must be built for "AI off" from its first version.** Only an app that already copes with "no suggestion" keeps working when the switch is used; a version that expects a suggestion would break, and could only be fixed by an update.
- **The key stays on the server.** As in Task 2, the app never holds the API key; the server makes the call, so the server can stop it. A key built into an app couldn't be switched off without revoking it for everyone.

This app is a web app, so a fix reaches everyone with the next deployment (measured: 1 min 40 s to 2 min 29 s per Deploy job, plus the approval). The switch is still faster, needs no approval of a release, and works while the deployment pipeline itself is broken.

## Costs

| Item | Cost |
|---|---|
| Log-based metrics | Free: 150 MiB a month are free [MO1]; four metrics written at most once a minute per series stay far below (research topic 13) |
| Cloud Run's metrics | Free [MO1] |
| Logs | Free: 50 GiB a month [MO1] |
| Alerting | Free before September 2027 [MO1] |
| Dashboard | Not on the list of chargeable items (research topic 13, Gaps) |
| Smoke test | About $0.0019 (20 suggestions) |

## Review of the change (pull request #28)

The raw AI output (`6a5f13a`) was reviewed by a sub-agent with a fresh context, which reported ten findings; Claude verified each against the code, Google's documentation or a test run.

| ID | Severity | Finding | Outcome |
|---|---|---|---|
| M1 | high | Both alerts combined missing-data handling with a duration of 0 s; it needs at least 60 s [MO4] | Fixed: 60 s (`e4380e4`) |
| M2 | medium | The README's update command would have replaced the whole policy and dropped its channel [MO9] | Fixed: `--set-notification-channels` (`eabf274`) |
| M3 | medium | The duration test checked only "at least 0" on the failure paths and missed two paths; five mutants survived | Fixed: all six outcomes with a 60 ms delay (`033c8a5`); shown with two mutants on a backup copy: the new test failed on both, the old one passed on both |
| M4 | low | Chart titles promised fixed intervals, which the Console changes with the time range [MO6] | Fixed: "per interval", requests as a rate (`eabf274`) |
| M5 | low | The failure-share chart might stay empty without failures (unverified) | Not changed; measured after the smoke test: it shows a point at 0 |
| M6 | low | Creating a policy right after its new metric might fail (unverified) | README note to wait and retry (`eabf274`); it didn't happen |
| M7 | nit | The README's channel lookup broke with no or several email channels | Fixed: a warning unless exactly one is found (`eabf274`) |
| M8 | nit | "One per call" was wrong: a missing key counts too | Fixed: "attempts" (`eabf274`) |
| M9 | nit | The fake API's docblock didn't mention a callable answer | Fixed (`033c8a5`) |
| M10 | nit | The dashboard writes labels as `metric.label.`, the filter reference as `metric.labels.` | Not changed: Google's dashboard examples use the singular [MO7], the filter reference the plural [MO8]; both accepted |

The review also pointed out that test log entries need the resource type `cloud_run_revision` [MO11], which the alert test used.
