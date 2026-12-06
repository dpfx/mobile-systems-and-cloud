# Fault Reports

A Laravel app for reporting faults in campus buildings, such as broken lights, heating, Wi-Fi or doors.
The reporter fills in a form and clicks **Suggest priority**. Claude (`claude-haiku-5-5`) suggests high,
medium or low with a one-sentence reason. The reporter keeps that priority or picks another one, then saves.

This is the reworked version of the prototype in `../prototype/` (Task 2, Part C). It is built to run on Google
Cloud Run with a Neon Postgres database; the deployment is not set up yet.

## Requirements

- PHP 8.3 or newer with the `pdo_pgsql` extension, and Composer
- Node.js 20.19+ or 22.12+, and npm
- Docker with Docker Compose (for the local Postgres database)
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

Start Postgres, install the packages and create the tables:

```bash
docker compose up -d   # Postgres 18 on 127.0.0.1:5432, plus an empty test database
composer install
npm ci && npm run build
php artisan key:generate
php artisan migrate
php artisan db:seed    # optional: adds six invented sample reports
```

Start the server on port 8001, so the prototype can keep port 8000:

```bash
php artisan serve --port=8001
```

Open <http://localhost:8001>. To check the phone layout, use your browser's device toolbar (F12, then the phone icon).

Run `npm run build` again after changing views or CSS. The Vite dev server (`npm run dev`) doesn't work here: the
Content Security Policy only allows scripts and styles from the app itself, plus inline styles that carry the
random value (nonce) the app sets for each request.

Run the tests (they need the Postgres container and never call the Claude API):

```bash
php artisan test
```

To start over with an empty database plus the sample reports: `php artisan migrate:fresh --seed`.

## Where things are

| File | What it does |
| --- | --- |
| `routes/web.php` | The five routes: list, form, suggest, save, detail |
| `app/Http/Controllers/FaultReportController.php` | Handles those routes |
| `app/Services/PrioritySuggester.php` | The call to Claude |
| `app/Models/FaultReport.php` | The report model and the list of allowed priorities |
| `database/migrations/…_create_fault_reports_table.php` | The database table |
| `database/seeders/FaultReportSeeder.php` | Invented sample data |
| `resources/views/reports/` | The list, form and detail pages |
| `resources/views/components/` | The page layout and the coloured priority badge |

### How "Suggest priority" works

1. The button sends the form to `POST /reports/suggest`. No JavaScript is involved.
2. The server checks title, location and description, then sends only these three fields to Claude. The
   reporter's name and email are not sent.
3. Claude must answer with JSON in a fixed shape (`priority`: high/medium/low, `reason`: text).
4. The server keeps the answer in the session and redirects back to the form. The suggested priority is
   pre-selected there.
5. When the report is saved, the suggestion is taken from the session and stored with it. The browser
   can't change what is stored as the AI suggestion.

## Good to know

- Every click on "Suggest priority" is one paid API request. If `ANTHROPIC_API_KEY` is empty, the app shows
  a message and sends nothing.
- If Claude fails, the user sees a short message, and the details go to the log. The log is written to
  stderr as JSON (one line per entry), which Cloud Run passes to Cloud Logging; locally it appears in the
  terminal running `php artisan serve`.
- `/up` is the health check: status 200 when the app runs and the database answers, otherwise 500.
- Dates are shown in UTC (`timezone` in `config/app.php`).
- Not included yet: login, editing or deleting reports, pagination.
