# Fault Reports

A Laravel app for reporting faults in campus buildings, such as broken lights, heating, Wi-Fi or doors.
The reporter fills in a form and clicks **Suggest priority**. Claude (`claude-haiku-5-5`) suggests high,
medium or low with a one-sentence reason. The reporter keeps that priority or picks another one, then saves.
The facility team then sets the final priority and the status (open, in progress, resolved); the reporter's
choice stays visible as the reported priority.

People sign in with Firebase Authentication (email and password). Anyone can register; the email address must
be confirmed through the link in Firebase's email, and a new account waits until it is approved. Reporters see
only their own reports; the facility team sees all of them, with the reporter's email address.

This is the reworked version of the prototype in `../prototype/` (Task 2, Part C). It is built to run on Google
Cloud Run with a Neon Postgres database (see "Deploy to Cloud Run").

## Requirements

- PHP 8.5 or newer with the `pdo_pgsql` extension, and Composer
- Node.js 26 (LTS), and npm. `.nvmrc` names the version, so `nvm use` picks it; Firebase's packages need
  24.12 or newer
- Docker with Docker Compose (for the local Postgres database)
- A Firebase project with the Email/Password sign-in method and a web app; its four config values go into
  `FIREBASE_PROJECT_ID`, `FIREBASE_API_KEY`, `FIREBASE_AUTH_DOMAIN` and `FIREBASE_APP_ID` (see below)
- An Anthropic API key (only needed for "Suggest priority")

## Run it locally

Create your `.env` from the example. The example holds safe production defaults, so change these lines for
local development, and choose a password for the local database:

```bash
cp .env.example .env
```

```
APP_ENV=local
APP_DEBUG=true
SESSION_SECURE_COOKIE=false   # the local server has no HTTPS
DB_PASSWORD=choose-a-local-password
```

Then add your Firebase web app's config (Firebase console: Project settings, General, Your apps). These values
are not secret; Firebase's sign-in script needs them in the browser:

```
FIREBASE_PROJECT_ID=…
FIREBASE_API_KEY=…
FIREBASE_AUTH_DOMAIN=….firebaseapp.com
FIREBASE_APP_ID=1:…:web:…
```

Start Postgres, install the packages and create the tables:

```bash
docker compose up -d   # Postgres 18 on 127.0.0.1:5432, plus an empty test database
composer install
npm ci && npm run build
php artisan key:generate
php artisan migrate
php artisan db:seed    # optional: adds six invented sample reports
```

The AI suggestion starts switched off. To use it, put an Anthropic API key into `ANTHROPIC_API_KEY` in `.env`
and run `php artisan ai:on` (see "Admin tasks").

Start the server on port 8001, so the prototype can keep port 8000:

```bash
php artisan serve --port=8001
```

Open <http://localhost:8001>. To check the phone layout, use your browser's device toolbar (F12, then the phone icon).

Run `npm run build` again after changing views, CSS or JavaScript, and after pulling changes. Without a current
build, pages fail with "Vite manifest not found" or "Unable to locate file in Vite manifest", and so do the
tests that load them; a CI pipeline must therefore build before it runs the tests.

The Vite dev server (`npm run dev`) doesn't work here: the Content Security Policy only allows scripts and styles
from the app itself, plus inline styles that carry the random value (nonce) the app sets for each request.

Run the tests. The PHP tests need the Postgres container; the JavaScript tests run the sign-in script in a
simulated browser page with Firebase faked. Neither calls the Claude API or Firebase:

```bash
php artisan test
npm test
```

To start over with an empty database plus the sample reports: `php artisan migrate:fresh --seed`. The seeded
accounts (`reporter1@`, `reporter2@`, `facility1@example.com`) are invented and can't sign in; they only fill the
lists.

Local runs and the deployed app use the same Firebase project, so an account registered locally exists there
too. Every account needs a real mailbox: Firebase sends the confirmation link itself, not through this app.

## Container image

The `Dockerfile` builds the image for Cloud Run in two stages: Node 26 builds the CSS and JavaScript, then the image
that runs is PHP 8.5 with Apache (`php:8.5-apache-trixie`), with PHP's production settings plus `expose_php` off, the
`pdo_pgsql` driver, and the Composer packages without the dev ones. `.dockerignore` keeps `.env` files, tests, local
packages, caches and logs out of the image. Apache serves only `public/`, listens on the port in `PORT` (Cloud Run sets
8080) and writes no access log, because Cloud Run logs every request itself. Its own redirects (e.g. from `/reports/` to
`/reports`) point to https without a port, because Cloud Run ends HTTPS in front of the container; in a local run over
plain http, such a redirect therefore leads nowhere. At start, `docker/start.sh` runs
`php artisan optimize`, so that the cached configuration holds the variables of the environment the container runs in,
and then starts Apache.

To try it against the local Postgres container (Docker on Linux, where host networking lets the container reach
127.0.0.1:5432):

```bash
docker build -t fault-reports .
docker run --rm --network host --env-file ~/fault-reports-container.env -e PORT=8002 fault-reports
```

Then open <http://127.0.0.1:8002>; port 8002 leaves 8000 to the prototype and 8001 to `php artisan serve`. The env file
holds the settings as plain `KEY=value` lines without quotes: at least `APP_ENV`, `APP_KEY`, `APP_URL` (with the same
port, e.g. `http://127.0.0.1:8002`), the `DB_*` values and the Firebase web config. Keep it outside the repository: it
holds the database password and an `APP_KEY`. Settings that are missing fall back to the defaults in `config/`. An env
file can't hold line breaks (`\n` stays two characters), so leave `PRIVACY_CONTROLLER` out locally or write it on one
line.

Migrations run with the same image and another command; they don't need `APP_KEY`:

```bash
docker run --rm --network host --env-file ~/fault-reports-container.env fault-reports php artisan migrate --force
```

## Deploy to Cloud Run

The app runs on Google Cloud Run in `europe-west1` (Belgium); its database is on Neon (Postgres, Frankfurt). The image
comes from Artifact Registry; `APP_KEY`, `DB_URL` and `ANTHROPIC_API_KEY` come from Secret Manager, all other settings
from `deploy/production.env.yaml`. The database migrations run as the Cloud Run job `migrate` before each new version of
the service. The budget alert and the spend cap are set in the Google Cloud console (Billing, Budgets & alerts) before
the first deployment; they aren't part of this repository.

### One-time setup

It needs the gcloud CLI, signed in (`gcloud auth login`), a Google Cloud project with billing, and a Neon project. Run
the blocks in this order, in this folder, in one bash terminal: the later blocks use `PROJECT` and `REGION` from the
first lines.

```bash
gcloud config set project PROJECT_ID
PROJECT=$(gcloud config get-value project)
REGION=europe-west1

# 1. The APIs
gcloud services enable run.googleapis.com artifactregistry.googleapis.com secretmanager.googleapis.com

# 2. Logs stored in the EU: a log bucket in the region, kept 30 days (as the privacy notice says), and the
#    _Default sink sends the logs there instead of to the global bucket
gcloud logging buckets create fault-reports-logs --location=$REGION --retention-days=30
gcloud logging sinks update _Default \
  logging.googleapis.com/projects/$PROJECT/locations/$REGION/buckets/fault-reports-logs

# 3. The image registry: no (paid) vulnerability scans; keep the newest 3 images
gcloud artifacts repositories create fault-reports --repository-format=docker --location=$REGION \
  --disable-vulnerability-scanning
gcloud artifacts repositories set-cleanup-policies fault-reports --location=$REGION \
  --policy=deploy/cleanup-policy.json --no-dry-run
gcloud auth configure-docker $REGION-docker.pkg.dev

# 4. One service account for the app, one for the migrations
gcloud iam service-accounts create fault-reports-run --display-name="Fault Reports app"
gcloud iam service-accounts create fault-reports-migrate --display-name="Fault Reports migrations"

# 5. The secrets, stored only in the region. The values never appear on screen: APP_KEY is generated, the others
#    are pasted at a hidden prompt (`read -s` is bash). An empty value is not sent. DB_URL: paste Neon's pooled
#    connection string from "Connect" as it is. The line after the prompt replaces its options (everything after
#    the "?": `${VALUE%%\?*}` is the part before it) with `sslmode=verify-full&sslrootcert=system`, so that the
#    connection checks Neon's certificate and host name (needs libpq 16 or later). If a secret was created but
#    its value wasn't stored, add it with `printf '%s' "$VALUE" | gcloud secrets versions add NAME --data-file=-`
#    instead of running create again.
php artisan key:generate --show | tr -d '\n' \
  | gcloud secrets create APP_KEY --data-file=- --replication-policy=user-managed --locations=$REGION
read -rs -p "Neon pooled connection string: " VALUE; echo
[ -n "$VALUE" ] && VALUE="${VALUE%%\?*}?sslmode=verify-full&sslrootcert=system" && printf '%s' "$VALUE" \
  | gcloud secrets create DB_URL --data-file=- --replication-policy=user-managed --locations=$REGION
read -rs -p "Anthropic API key: " VALUE; echo
[ -n "$VALUE" ] && printf '%s' "$VALUE" \
  | gcloud secrets create ANTHROPIC_API_KEY --data-file=- --replication-policy=user-managed --locations=$REGION
unset VALUE

# 6. Who may read which secret: the app all three, the migrations only DB_URL
for SECRET in APP_KEY DB_URL ANTHROPIC_API_KEY; do
  gcloud secrets add-iam-policy-binding $SECRET \
    --member="serviceAccount:fault-reports-run@$PROJECT.iam.gserviceaccount.com" \
    --role=roles/secretmanager.secretAccessor
done
gcloud secrets add-iam-policy-binding DB_URL \
  --member="serviceAccount:fault-reports-migrate@$PROJECT.iam.gserviceaccount.com" \
  --role=roles/secretmanager.secretAccessor
```

Then copy `deploy/production.env.example.yaml` to `deploy/production.env.yaml` and fill in the values: the service's
address, Neon's direct host, Firebase's web config and the `PRIVACY_*` values. In the Firebase console, add the
service's host (`fault-reports-PROJECT_NUMBER.europe-west1.run.app`) as an authorized domain (Authentication, Settings).

### Deploy

```bash
deploy/deploy.sh
```

The script refuses to run with uncommitted changes, tags the image with the commit, runs the migrations, and deploys
the service only if they succeeded. A new version gets traffic only once `/up` answers. The service runs at most 2
instances with 10 requests each and none while idle; a request may take at most 60 seconds. At the end the script
prints the new revision, the image digest it runs and the URL.

The migrations run before the new version of the app gets traffic, and each one is committed on its own (on Postgres,
Laravel runs every migration in its own transaction). So a migration must still work with the version of the app that
is running at that moment: add a column before the code uses it, and drop it only in a later deploy. If the job fails,
the migrations before the failing one stay applied and the service isn't deployed; fix the cause and deploy again. If
the job succeeds but the service deploy fails, the previous version keeps running on the new schema. To send all
traffic back to an earlier version of the app (the code only; the database stays as it is):

```bash
gcloud run revisions list --service=fault-reports --region=europe-west1
gcloud run services update-traffic fault-reports --region=europe-west1 --to-revisions=REVISION-NAME=100
```

To change a secret, add a version (`printf '%s' "$VALUE" | gcloud secrets versions add NAME --data-file=-`, with the
value from a hidden prompt as above, for `DB_URL` with the same replacement of its options), raise its version number
in `deploy/deploy.sh`, commit and deploy. An instance reads its pinned versions whenever it starts, so a rollback to an
older revision needs the versions that revision uses. Once you won't roll back that far any more, disable the old
version (`gcloud secrets versions disable OLD-VERSION --secret=NAME`), so it can't be read any more, and destroy it
(`gcloud secrets versions destroy OLD-VERSION --secret=NAME`): disabled versions still count toward Secret Manager's 6
free versions, destroyed ones don't.

### Admin tasks in production

The artisan commands from "Admin tasks" run on your machine against the production database with `--env=production`,
which makes Laravel read `.env.production` instead of `.env`. Create that file (Git and the image leave it out; it
holds the database password, so make it readable only by you: `chmod 600 .env.production`) with at least:

```
APP_ENV=production
DB_CONNECTION=pgsql
DB_URL="postgresql://…-pooler….eu-central-1.aws.neon.tech/neondb?sslmode=verify-full&sslrootcert=system"
DB_DIRECT_HOST=ep-….eu-central-1.aws.neon.tech
```

`sslrootcert=system` needs libpq 16 or later on your machine (`php -i | grep -i libpq` shows the version).

For example: `php artisan user:role person@example.org facility --env=production`. If `.env.production` is missing,
Laravel quietly reads `.env` instead, and the command would change your local database. So check first that the host
is Neon's (`db:show` can't tell: it shows the `host` setting, `127.0.0.1`, not the host in `DB_URL`):

```
php artisan tinker --env=production --execute 'echo DB::connection()->getConfig("host"), PHP_EOL;'
```

## Admin tasks

The facility team approves or rejects new registrations in the app, under **Registrations** in the header.
Everything else is done with artisan; the app has no other admin pages. A person must have signed in once before
their account can be changed.

```bash
php artisan user:role person@example.org facility   # facility team; also approves the account
php artisan user:role person@example.org reporter   # back to reporter
php artisan user:status person@example.org rejected # block, or undo a decision (pending, approved)
php artisan ai:on                                   # switch the AI suggestion on
php artisan ai:off                                  # kill switch: no more calls to Claude
```

The AI switch is stored in the `settings` table, so it takes effect at once, without a new deployment; a fresh
copy starts with the AI off. If real feature flags are needed later (per person, or a gradual rollout), Laravel
Pennant is Laravel's official package for that.

Every account must confirm its email address before it can sign in; `user:role … facility` also refuses an
unconfirmed account, as a second check.

If a person registers a new Firebase account with an email address an older account in the app still uses (e.g.
after deleting their Firebase account), sign-in is refused with a message and a log warning. There is no command
to link the old account to the new one yet.

### Evaluating the AI suggestion

`evaluation/testset.json` holds invented fault reports, each with the priority it should get. `ai:evaluate` sends
each case several times through the same code the app uses (`PrioritySuggester`: prompt, schema and validation) and
scores the answers: valid answers, agreement with the expected priority, the same priority in every run, and text
an answer must not contain (e.g. a phone number a prompt injection asks for). It skips the AI switch and the rate
limits, and **every call costs money**, so without `--yes` it only shows how many calls it would make:

```bash
php artisan ai:evaluate                                  # the plan: cases × runs = calls; nothing is sent
php artisan ai:evaluate --yes                            # all cases, 3 runs each
php artisan ai:evaluate --case=edge-german --runs=1 --yes  # one case, one run
php artisan ai:evaluate --yes --runs=3 --strict --min-expected=36  # as a regression test (the workflow "Evaluation")
```

It prepares each text as the report form does (trimmed, line breaks as `\n`) and refuses a test set with a case the
form would refuse (empty, too long, control characters), an unknown key or a duplicate ID. It needs
`ANTHROPIC_API_KEY`. The results go to `storage/app/evaluation/<time>/` (not in Git): `results.jsonl`, one line per
run, with the text of any answer the app refused, and `summary.md` with the test set's SHA-256. `--file` takes a
path relative to the app folder or an absolute one; `--out` names another results folder, but never one that
already holds results. The exit status is 1 when no valid answer arrived (e.g. a rejected key).

Two options turn checks on, which `summary.md` lists under "Checks"; the exit status is 1 if one fails, after the
results have been written. `--strict`: every run got a valid answer, no reason contains forbidden text, and every run
of a case tagged `injection` got the expected priority. `--min-expected=N`: at least N runs got the expected priority
(a whole number up to cases × runs, checked before anything is sent). The GitHub workflow "Evaluation"
(`.github/workflows/evaluation.yml`) runs the whole test set this way, started by hand.

## Where things are

| File | What it does |
| --- | --- |
| `Dockerfile`, `.dockerignore` | The container image for Cloud Run, and what stays out of it |
| `deploy/deploy.sh` | Builds and pushes the image, runs the migrations job, deploys the service |
| `deploy/production.env.example.yaml`, `deploy/cleanup-policy.json` | The production settings (to copy and fill in) and which images the registry keeps |
| `docker/start.sh`, `docker/php/production.ini` | What the container runs at start; PHP settings on top of PHP's production file |
| `routes/web.php` | The routes: the privacy notice and the legal notice (for everyone); sign-in, registration, password reset, sign-out, account status; for approved accounts the report pages, the facility team's priority and status, and the registrations list |
| `resources/js/login.js` | Sign-in, registration and password reset with Firebase in the browser; sends only the ID token to the server |
| `resources/views/components/firebase-form.blade.php` | The form these three pages share, with Firebase's public web config |
| `app/Http/Controllers/Auth/LoginController.php` | Sign-in with a Firebase ID token, sign-out |
| `app/Services/FirebaseTokenVerifier.php` | Checks Firebase ID tokens (Firebase's checklist for servers without an Admin SDK) |
| `app/Http/Middleware/EnsureUserIsApproved.php` | Sends pending and rejected accounts to the status page |
| `app/Policies/FaultReportPolicy.php`, `app/Providers/AppServiceProvider.php` | Who may open which report, and who may set its final priority and status |
| `app/Http/Controllers/RegistrationController.php`, `app/Policies/UserPolicy.php` | The facility team's list of registrations waiting for approval |
| `app/Enums/` | The allowed values for roles, account status, priorities and report status |
| `app/Console/Commands/` | The admin commands `user:role`, `user:status`, `ai:on`, `ai:off` and `ai:evaluate` |
| `evaluation/testset.json` | The test set for `ai:evaluate`: invented reports with the expected priority |
| `app/Http/Controllers/FaultReportController.php` | List, form, suggestion, saving, detail, and the facility team's priority and status |
| `app/Services/PrioritySuggester.php` | The call to Claude and the check of its answer |
| `config/limits.php`, `app/Providers/AppServiceProvider.php` | The rate limits for the suggestion, saving and sign-in |
| `resources/views/privacy.blade.php`, `resources/views/legal-notice.blade.php`, `config/privacy.php` | The privacy notice at `/privacy`, the legal notice at `/legal-notice`, and their settings |
| `app/Http/Middleware/PreventRequestForgery.php` | Laravel's CSRF protection without its `XSRF-TOKEN` cookie (used in place of Laravel's class, `bootstrap/app.php`) |
| `app/Exceptions/AiSuggestionFailed.php` | A failed suggestion, with a message that can be shown to people |
| `app/Models/` | Users (Firebase ID, role, status), reports, and app settings (the AI switch) |
| `database/migrations/` | The tables; the prototype's migrations plus the changes for sign-in, final priority and status, settings, AI details and an index for the list |
| `database/seeders/FaultReportSeeder.php` | Invented sample data |
| `resources/views/` | The pages: sign-in, registration, password reset, account status, registrations, list, form, detail and errors |
| `tests/Feature/`, `tests/js/` | PHP tests (`php artisan test`) and tests of the sign-in script (`npm test`) |
| `tests/Concerns/FakesClaude.php` | Fake answers from Claude's API for the tests |

### How "Suggest priority" works

1. The button sends the form to `POST /reports/suggest`. No JavaScript is involved. While the AI is switched
   off, the form shows a note instead of the button, and the server makes no call. The rate limits are checked
   first (see "Good to know").
2. The server checks title, location and description (length and characters, see "Good to know"), then sends
   only these three fields to Claude, between
   `<report>` tags that the text can't close. Nothing about the account (such as its email address) is sent.
3. Claude must answer with JSON in a fixed shape (`priority`: high/medium/low, `reason`: text). The server
   checks the answer again: exactly these two fields, a known priority (in any capitalisation, kept in lowercase,
   as Anthropic recommends), and a reason of 1 to 300 characters. A different answer, a refusal or a cut-off answer
   counts as no suggestion; nothing else is repaired.
4. The server keeps the answer in the session, with a fingerprint of the text, and redirects back to the form.
   The suggested priority is pre-selected there.
5. When the report is saved, the suggestion is stored with it, together with the model, the prompt version
   and the tokens used, but only if the text is still the same. The browser can't change what is stored as
   the AI suggestion.

## Good to know

- Every click on "Suggest priority" is one paid API request, unless a rate limit, the text check, the AI switch
  or an empty `ANTHROPIC_API_KEY` stops it first; then the app shows a message and sends nothing.
- The model is set with `ANTHROPIC_MODEL` (default `claude-haiku-5-5`). A call waits at most 10 seconds (3 to
  connect) and is not retried automatically, because the SDK would wait as long as the server's `retry-after`
  asks; the limits are in `config/services.php`. The app always talks to `https://api.anthropic.com`, whatever
  `ANTHROPIC_BASE_URL` says.
- If Claude fails, the person sees a short message ("try again" or "not available", e.g. when the monthly spend
  limit is reached) and can choose a priority themselves. The details go to the log, one line per failure
  (case, for a refused answer the check it failed, HTTP status, error type and code, request ID, tokens), never
  the report text, the answer's text or the key; every successful call logs its token usage. The log is written to stderr as
  JSON (one line per entry), which Cloud Run passes to Cloud Logging; locally it appears in the terminal
  running `php artisan serve`.
- Rate limits against runaway costs and floods of requests (`config/limits.php`): "Suggest priority" 5 times
  per minute and 30 times per day per person, and 300 times per day for all people together; saving 10 reports
  per hour per person; signing in 20 times per minute per IP address. A minute, hour or day starts with the
  first counted request, not on the clock. Only approved accounts are counted. A request counts once it is
  past the limits, even if it then fails (invalid text, the AI switched off, or Claude doesn't answer); a
  request refused by a limit doesn't count. A refused request goes back to its page with a message, so it
  shows up in the request log as a redirect (302), not as 429. Requests sent at the same moment can go
  slightly over a limit, because Laravel first checks all limits and then counts. The counters are kept in the
  cache (`CACHE_STORE`; in production the database's `cache` table).
- Report texts: title and location up to 100 characters, the description up to 1,000. No control characters
  except tab and line breaks (Postgres would cut the saved text at a NUL byte), and only valid UTF-8 (the
  database would refuse anything else with an error). The form uses the same lengths.
- `/up` is the health check: status 200 when the app runs and the database answers, otherwise 500.
- Dates are shown in UTC (`timezone` in `config/app.php`).
- The server accepts a Firebase ID token only within 5 minutes of the sign-in; the browser hands it over at
  once, so this only stops tokens copied from elsewhere.
- `npm audit` reports `@grpc/grpc-js` (GHSA-m9gg-hp2v-232j, GHSA-f596-whhp-79r4). It comes with Firebase's
  Firestore package, which this app doesn't use: the built browser script contains neither grpc nor Firestore
  code, and both advisory titles describe gRPC servers. Firebase 13.4.0, the latest release in December 2026,
  pins grpc-js to 1.9.x, and `npm audit fix --force` would downgrade Firebase to 9.14.0. Check again when
  Firebase updates.
- Priorities and statuses can only take the known values: the database refuses others (check constraints),
  and the app reads them as enums.
- The list shows 25 reports per page, newest first (`$perPage` in `app/Models/FaultReport.php`), with Laravel's
  page links in our own copy (`resources/views/vendor/pagination/tailwind.blade.php`): plain labels for screen
  readers, the browser's focus outline and no dark-mode colours.
- The report form starts with an emergency notice (get to safety and call 112; the form is not an emergency
  channel), and while the AI is on, it says that the AI's suggestion can be wrong.
- The privacy notice is at `/privacy` and the legal notice at `/legal-notice` (§ 18(1) MStV), both linked in the
  footer of every page, the error pages included; their facts come from `docs/research.md` (topics 2, 11, 12 and
  14). Who is responsible, how to reach them and the date by which data are deleted come from `PRIVACY_CONTROLLER`
  (also shown as the legal notice: the full name and an address where legal documents can be served),
  `PRIVACY_CONTACT` and `PRIVACY_DELETE_BY`: set them where the app is deployed (empty values show "Not
  configured"; values with spaces need quotes in `.env`). The page says that no data protection officer has been
  appointed, which assumes a private person runs the app. The registration page and the "Suggest priority" text say
  where the data go.
- The app sets one cookie, the session. Laravel's `XSRF-TOKEN` cookie, meant for JavaScript clients, is switched
  off (`app/Http/Middleware/PreventRequestForgery.php`): the forms send the CSRF token as a hidden field, and the
  CSRF check itself is unchanged (`docs/operations.md`, "Storage in the browser").
- Database error messages show the SQL without its values (`mask_bindings_in_exception_messages` in
  `config/database.php`), so report text and email addresses don't reach the log that way; Postgres's own message
  can still quote a row.
- Not included yet: emails about decisions (the status page shows them), editing or deleting reports, filters.
