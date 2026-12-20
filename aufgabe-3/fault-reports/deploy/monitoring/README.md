# Monitoring (Task 3, Part B)

The monitoring of the production app in Google Cloud Monitoring, as files: four log-based metrics for the AI, two alert policies and a dashboard. They are created and changed with `gcloud`, like the deployment (`../deploy.sh`), by someone with the Owner role on the project; nothing here runs automatically. Cloud Run's own metrics (requests, latency, instances) need no setup.

| File | What it is |
|---|---|
| `metric-ai-suggestions.yaml` | Counter `ai_suggestions`: one per suggestion attempt (a call to Claude, or a failure before it such as a missing key), by outcome (made or failed) and case |
| `metric-ai-latency.yaml` | Distribution `ai_latency`: the duration of each call in milliseconds |
| `metric-ai-input-tokens.yaml`, `metric-ai-output-tokens.yaml` | Distributions `ai_input_tokens`, `ai_output_tokens`: the tokens of each call that got an answer |
| `alert-server-errors.json` | Alert: at least one response with status 5xx within 5 minutes |
| `alert-ai-failing.json` | Alert: at least 3 failed AI suggestions within 15 minutes |
| `dashboard.json` | Dashboard "fault-reports: app and AI": the AI metrics, Cloud Run's metrics and a note on the kill switch |

Both alerts fire once their condition has held for a minute. The AI metrics read the app's log lines "AI suggestion made" and "AI suggestion failed" (`app/Services/PrioritySuggester.php`); a metric counts only log lines written after it was created.

## Create

From `aufgabe-3/fault-reports`:

```bash
PROJECT=free-fault-report-app

gcloud logging metrics create ai_suggestions --project="$PROJECT" --config-from-file=deploy/monitoring/metric-ai-suggestions.yaml
gcloud logging metrics create ai_latency --project="$PROJECT" --config-from-file=deploy/monitoring/metric-ai-latency.yaml
gcloud logging metrics create ai_input_tokens --project="$PROJECT" --config-from-file=deploy/monitoring/metric-ai-input-tokens.yaml
gcloud logging metrics create ai_output_tokens --project="$PROJECT" --config-from-file=deploy/monitoring/metric-ai-output-tokens.yaml

# A new metric can take a minute to become known to Cloud Monitoring: if a
# policy below fails because its metric is unknown, wait a minute and run that
# command again.

# The email channel is created in the Console (Monitoring > Alerting > Edit
# notification channels), so the address is not in this repository. Its name
# (listing channels is only in gcloud's beta track):
CHANNEL=$(gcloud beta monitoring channels list --project="$PROJECT" --filter='type="email"' --format='value(name)')
# Exactly one email channel is expected; if this prints a warning, stop here.
[ "$(printf '%s\n' "$CHANNEL" | grep -c .)" -eq 1 ] || echo "Expected exactly one email channel, found: ${CHANNEL:-none}" >&2

gcloud monitoring policies create --project="$PROJECT" --policy-from-file=deploy/monitoring/alert-server-errors.json --notification-channels="$CHANNEL"
gcloud monitoring policies create --project="$PROJECT" --policy-from-file=deploy/monitoring/alert-ai-failing.json --notification-channels="$CHANNEL"

gcloud monitoring dashboards create --project="$PROJECT" --config-from-file=deploy/monitoring/dashboard.json
```

## Change

A metric: `gcloud logging metrics update <name> --config-from-file=<file>`.

A policy: `gcloud monitoring policies update <policy name> --policy-from-file=<file> --set-notification-channels="$CHANNEL"` (`CHANNEL` as above). Without `--set-notification-channels`, the update replaces the whole policy with the file, which names no channel, so the alert would no longer email anyone (review M2).

The dashboard: `gcloud monitoring dashboards update <dashboard name> --config-from-file=<file>`; the update needs the dashboard's current `etag` in the file.

The policy and dashboard names come from `gcloud monitoring policies list` and `gcloud monitoring dashboards list`.

## Kill switch

The AI suggestion is switched off without an app update with `php artisan ai:off --env=production`, and on again with `php artisan ai:on --env=production` (`app/Console/Commands/`), on a machine with the production settings (`.env.production`, which is not in Git). The switch is a setting in the database that the app reads on every request, so it takes effect with the next request; without the AI, the form shows a note instead of the button and people choose the priority themselves.
