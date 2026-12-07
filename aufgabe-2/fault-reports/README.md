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
Cloud Run with a Neon Postgres database; the deployment is not set up yet.

## Requirements

- PHP 8.3 or newer with the `pdo_pgsql` extension, and Composer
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
that runs is PHP 8.3 with Apache (`php:8.3-apache-trixie`), with PHP's production settings plus `expose_php` off, the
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

## Where things are

| File | What it does |
| --- | --- |
| `Dockerfile`, `.dockerignore` | The container image for Cloud Run, and what stays out of it |
| `docker/start.sh`, `docker/php/production.ini` | What the container runs at start; PHP settings on top of PHP's production file |
| `routes/web.php` | The routes: sign-in, registration, password reset, sign-out, account status; for approved accounts the report pages, the facility team's priority and status, and the registrations list |
| `resources/js/login.js` | Sign-in, registration and password reset with Firebase in the browser; sends only the ID token to the server |
| `resources/views/components/firebase-form.blade.php` | The form these three pages share, with Firebase's public web config |
| `app/Http/Controllers/Auth/LoginController.php` | Sign-in with a Firebase ID token, sign-out |
| `app/Services/FirebaseTokenVerifier.php` | Checks Firebase ID tokens (Firebase's checklist for servers without an Admin SDK) |
| `app/Http/Middleware/EnsureUserIsApproved.php` | Sends pending and rejected accounts to the status page |
| `app/Policies/FaultReportPolicy.php`, `app/Providers/AppServiceProvider.php` | Who may open which report, and who may set its final priority and status |
| `app/Http/Controllers/RegistrationController.php`, `app/Policies/UserPolicy.php` | The facility team's list of registrations waiting for approval |
| `app/Enums/` | The allowed values for roles, account status, priorities and report status |
| `app/Console/Commands/` | The admin commands `user:role`, `user:status`, `ai:on` and `ai:off` |
| `app/Http/Controllers/FaultReportController.php` | List, form, suggestion, saving, detail, and the facility team's priority and status |
| `app/Services/PrioritySuggester.php` | The call to Claude and the check of its answer |
| `config/limits.php`, `app/Providers/AppServiceProvider.php` | The rate limits for the suggestion, saving and sign-in |
| `resources/views/privacy.blade.php`, `config/privacy.php` | The privacy notice at `/privacy` and its settings |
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
   checks the answer again: exactly these two fields, a known priority, and a reason of 1 to 300 characters.
   A different answer, a refusal or a cut-off answer counts as no suggestion; nothing is repaired.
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
  (case, HTTP status, error type and code, request ID, tokens), never the report text or the key; every
  successful call logs its token usage. The log is written to stderr as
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
- The privacy notice is at `/privacy`, linked in the footer of every page that uses the app's layout (the error
  pages have none); its facts come from `docs/research.md` (topics 2 and 11). Who is responsible, how to reach
  them and the date by which data are deleted come from `PRIVACY_CONTROLLER`, `PRIVACY_CONTACT` and
  `PRIVACY_DELETE_BY`: set them where the app is deployed (empty values show "Not configured"; values with spaces
  need quotes in `.env`). The page says that no data protection officer has been appointed, which assumes a
  private person runs the app. The registration page and the "Suggest priority" text say where the data go.
- Database error messages show the SQL without its values (`mask_bindings_in_exception_messages` in
  `config/database.php`), so report text and email addresses don't reach the log that way; Postgres's own message
  can still quote a row.
- Not included yet: emails about decisions (the status page shows them), editing or deleting reports, filters.
