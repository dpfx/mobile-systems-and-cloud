# Part B – Monitoring and kill switch

Condensed from [`docs/monitoring.md`][b-full], the full record of Part B. Facts from official sources are in [`research.md`][b-research], topic 13 (IDs in brackets, e.g. [MO1]); the decisions are 7a–7f in [`aufgabe-3/CLAUDE.md`][b-decisions]; the definitions of the metrics, alerts and dashboard are files in [`fault-reports/deploy/monitoring/`][b-monitoring-files].

## Overview

| Requirement | What | Evidence |
|---|---|---|
| Health endpoint | `/up`, which also checks the database | 200 after every deployment; the Deploy job's own check |
| Structured logs without personal content | JSON lines in Google's format; the app logs IDs, never names, email addresses or report texts | A real log line below; tests |
| ≥ 3 metrics, ≥ 2 AI-specific | AI suggestions by outcome (share of failures), AI call latency, input and output tokens; plus Cloud Run's requests, latency and instances | The smoke test: 20 real suggestions |
| A dashboard | "fault-reports: app and AI" in Cloud Monitoring | Screenshot |
| ≥ 1 alert | Server errors (5xx), AI suggestions failing, plus Task 2's budget alert | The AI alert fired and recovered; screenshot of the email |
| Kill switch | A setting in the database, switched with `php artisan ai:off` / `ai:on` | Screenshots of the form with the AI on and off; tests |
| Why for mobile apps | Section "Why the kill switch matters especially for mobile apps" | Reasoning |

All monitoring is Google Cloud Monitoring (decision 7), on the project of the app's Cloud Run service.

## Health endpoint

Laravel's health route `/up` answers 200 when the app has started. Since Task 2 (finding A3) it also runs `select 1` on the database: if the query fails, `/up` answers 500 and the error is logged. It doesn't call the Claude API, as every check would be a paid call. The Deploy job's last step requires exactly 200 from the service's `/up`; measured: 200 after each deployment.

## Structured logs without personal content

The app writes one JSON line per event to stderr, in the format Cloud Logging reads (Monolog's `GoogleCloudLoggingFormatter`). Cloud Logging keeps the lines for 30 days in the log bucket `fault-reports-logs` in `europe-west1` (Task 2). A real line from the smoke test (2026-12-20, 13:19:34 UTC; read with `gcloud logging read`; the timestamp left out, the keys in a readable order):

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

::: logfields
| Line | Fields |
|---|---|
| AI suggestion made | `message_id`, `model`, `input_tokens`, `output_tokens`, `duration_ms` |
| AI suggestion failed | `case`, `check`, `exception`, `status`, `error_type`, `error_code`, `request_id`, `message_id`, `model`, `input_tokens`, `output_tokens`, `duration_ms` |
| Report triaged | `report_id`, `priority`, `status`, `by_user_id` |
| Registration decided | `status`, `account_id`, `by_user_id` |
| Firebase sign-in rejected | `reason` (why the token was rejected) |
| Sign-in refused (sign-in too old, email address not verified, email address linked to another account) | `firebase_uid` |
| AI suggestions switched on / off | none |
:::

The AI lines never contain the report's text or the API key; a test checks this for every outcome of a call (`PrioritySuggesterTest`).

*Interpretation (decision 7b):* "ohne personenbezogene Inhalte" is read as "without personal content": the app logs no names, email addresses or report texts. It does log IDs, so that the record shows who triaged which report; under the GDPR, such pseudonymous IDs are still personal data. Cloud Run's own request logs contain the client's IP address, browser and URL; they are the platform's standard, needed to look into problems, kept 30 days in the EU and named in the app's privacy notice. The stricter alternative, not chosen: an exclusion filter that keeps the request logs out of storage.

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

- **The new field `duration_ms`:** `PrioritySuggester` reads a monotonic clock (`hrtime`) right before the call to Claude and logs the time until the answer, in whole milliseconds, in both lines. Tests: every way a call can end gets a fake answer 60 ms late and must log 50 to 999 ms.
- **Created as files (decision 7c):** each metric is a YAML file in `deploy/monitoring/`, created with `gcloud logging metrics create` and read back field by field against its file.
- **Measured: values settle within minutes.** Read about a minute after the smoke test's last line, the minute values of `ai_suggestions` summed to 24; read again at 13:24:30 they had been rewritten and summed to 20, the number of log lines.

## Dashboard

The dashboard "fault-reports: app and AI" (`deploy/monitoring/dashboard.json`) has eight tiles: AI suggestions per interval by outcome; share of failed AI suggestions; AI call latency (median and 95th percentile); tokens per AI call (mean, input and output); requests per second by status class; request latency (95th percentile); container instances by state; and a note on the kill switch.

![Dashboard: "fault-reports: app and AI" in the Cloud Console, time range one hour, on 2026-12-20 around 14:25 CET, after the smoke test (the Console's own labels are German)](../docs/screenshots/monitoring-dashboard.png)

The values match the log lines: 20 made, none failed; `duration_ms` median 984.5 ms and maximum 1,760 ms; median 598 input and 64 output tokens.

## Alerts

| Alert | Where | Condition | Notifies |
|---|---|---|---|
| Server errors (5xx) | Cloud Monitoring (`alert-server-errors.json`) | At least one response with status 5xx from the service within 5 minutes (`request_count`, `response_code_class = "5xx"`) | Email |
| AI suggestions failing | Cloud Monitoring (`alert-ai-failing.json`) | At least 3 failed AI suggestions within 15 minutes (`ai_suggestions`, `outcome = "failed"`) | Email |
| Budget | Cloud Billing (Task 2) | €5 per month for the billing account, notifications at 50, 90 and 100 %; plus a spend cap of €5 per month for the project | Email |

- **Absolute counts, not rates** (decision 7d). With a few users, a share of errors per request jumps between 0 and 100 %. In this app every 5xx is a bug or an outage (unknown paths give 404), so one is enough; three failed AI suggestions within 15 minutes suggest an outage, a reached spend cap or a rejected key.
- **Gaps in the data.** A log-based metric can have gaps [MO2]; missing data counts as "not firing", which needs a condition duration of at least 60 seconds [MO4] (review M1).
- **What to do.** Each policy's documentation goes into the email; the AI alert's says how to switch the AI off: `php artisan ai:off --env=production`.

**Measured: the AI alert fired (2026-12-20).** As real calls practically never fail (0 of 20 in the smoke test, 0 of 42 in evaluation run 2), the alert was tested with three log entries written by hand: "AI suggestion failed" with the case `alert_test` and a field `"test": true`, as resource `cloud_run_revision` of the service.

| Time (UTC) | Event |
|---|---|
| 13:26:20–21 | The three test entries are written |
| 13:26:00–13:27:00 | The minute value of `ai_suggestions` for `outcome = "failed"`: 3 |
| 13:31:54 | The alert "fault-reports: AI suggestions failing" opens and emails the student |
| 13:45:05 | The alert closes and emails "Alert recovered" (the email gives the duration as 13 mins 10 secs) |

![Alert: the email "Alert firing · Warning – Cloud Run Revision - logging/user/ai_suggestions is above threshold of 2 with a value of 3", with the policy, the condition, the label outcome: failed, and the policy's documentation with the kill-switch commands](../docs/screenshots/alert-email.png)

About 5½ minutes from the entries to the email. The 5xx alert is set up the same way but was not triggered: a 5xx can't be produced in production without breaking the app.

## Kill switch

The AI suggestion is switched off without a new app version and without a deployment (decision 7f, built in Task 2):

- **The switch** is a setting in the database (`settings`, name `ai_suggestions`, value `on` or `off`). `Setting::aiEnabled()` reads it on every request, with no cache, so a change takes effect with the next request.
- **Switching** with `php artisan ai:off --env=production` and `php artisan ai:on --env=production`, from a machine with the production settings (`.env.production`, not in Git).
- **Without the AI** the form shows a note instead of the "Suggest priority" button, and the suggestion endpoint makes no call and answers that the suggestion isn't available; people choose the priority themselves, and saving works as before.
- **Tests:** `AiSwitchTest` (a fresh copy starts with the AI off; the commands switch and log), `ReportSuggestionTest` (while the AI is off, the form shows a note instead of the button and no request is sent), `ReportFormNoticesTest`.
- **When to use it:** the AI alert's email names the command; the budget alert warns about costs.

*Interpretation:* "ohne neues App-Update" is read as "without a new version of the app": no code change, no new image, no deployment. The task's examples (an environment variable, Firebase Remote Config) are other ways to the same end; an environment variable would need a new Cloud Run revision through `deploy/deploy.sh`, and Firebase Remote Config is meant for flags read by client apps, while this is a web app whose server makes the AI call.

Measured in production on 2026-12-20, with the same form and text before and after `ai:off` (screenshots by Claude, of the page's content only):

::: shots
![AI on: the "Suggest priority" button and the AI suggestion "Low" with its reason](../docs/screenshots/kill-switch-ai-on.png)

![AI off, after `php artisan ai:off`: no button; the note "AI suggestions are switched off right now, so please choose a priority yourself."; the priority choices and "Save report" are still there](../docs/screenshots/kill-switch-ai-off.png)
:::

## Why the kill switch matters especially for mobile apps

Reasoning, not a measurement:

- **An app update is slow and incomplete.** A new version of a mobile app has to pass the store's review and is then installed by each person, many of them late or never; old versions stay in use for a long time. A problem in the AI feature (wrong or harmful suggestions, a provider outage, costs running away) can't wait for that.
- **A switch on the server reaches every installed version at once.** If the app gets its AI suggestion from its own backend, as here, one switch stops the AI for all versions in use, with the next request.
- **The app must be built for "AI off" from its first version.** Only an app that already copes with "no suggestion" keeps working when the switch is used; a version that expects a suggestion would break, and could only be fixed by an update.
- **The key stays on the server.** As in Task 2, the app never holds the API key; the server makes the call, so the server can stop it. A key built into an app couldn't be switched off without revoking it for everyone.

This app is a web app, so a fix reaches everyone with the next deployment (measured: 1 min 40 s to 2 min 29 s per Deploy job, plus the approval). The switch is still faster, needs no approval of a release, and works while the deployment pipeline itself is broken.

## More in the full record

- **[Smoke test against production][b-full-smoke]** (decision 7e): the AI was on for 5 minutes 12 seconds on 2026-12-20; 20 suggestions with the invented texts of the evaluation test set, 0 errors, 18 with the expected priority; about $0.0019.
- **[Costs][b-full-costs]:** the log-based metrics, Cloud Run's metrics and the logs are free within Google's free allowances; alerting is free before September 2027 [MO1].
- **[Review of the change][b-full-review]** (pull request #28): the raw AI output was reviewed by a sub-agent with a fresh context, which reported ten findings; the one rated high, M1: both alerts combined missing-data handling with a duration of 0 s, which needs at least 60 s; fixed.
- The alert's recovery in detail, with the recovery email.

[b-full]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/monitoring.md
[b-full-smoke]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/monitoring.md#smoke-test-against-production
[b-full-costs]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/monitoring.md#costs
[b-full-review]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/monitoring.md#review-of-the-change-pull-request-28
[b-research]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/research.md
[b-decisions]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/CLAUDE.md
[b-monitoring-files]: https://github.com/dpfx/mobile-systems-and-cloud/tree/aufgabe-3-submission/aufgabe-3/fault-reports/deploy/monitoring
