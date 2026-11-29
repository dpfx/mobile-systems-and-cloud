# Fault Reports (prototype)

A small Laravel app for reporting faults in campus buildings, such as broken lights, heating, Wi-Fi or doors.
The reporter fills in a form and clicks **Suggest priority**. Claude (`claude-haiku-5-5`) suggests high,
medium or low with a one-sentence reason. The reporter keeps that priority or picks another one, then saves.

## Requirements

- PHP 8.3 or newer with the `pdo_sqlite` extension, and Composer
- Node.js 20.19+ or 22.12+, and npm
- An Anthropic API key (only needed for "Suggest priority")

## Run it locally

```bash
composer run setup    # installs PHP and JS packages, creates .env and the SQLite database, builds the CSS
php artisan db:seed   # optional: adds six invented sample reports
```

Open `.env` and set your API key:

```
ANTHROPIC_API_KEY=your-key-here
```

Start the server:

```bash
php artisan serve
```

Open <http://localhost:8000>. To check the phone layout, use your browser's device toolbar (F12, then the phone icon).

If you change views or CSS, run `composer run dev` instead of `php artisan serve`. It also starts Vite, so
changes show up without rebuilding.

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
- If Claude fails, the user sees a short message, and the details are written to `storage/logs/laravel.log`.
- Dates are shown in UTC (`timezone` in `config/app.php`).
- Not included in this prototype: login, editing or deleting reports, pagination.
