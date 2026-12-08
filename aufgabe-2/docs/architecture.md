# Architecture – Task 2, Part B

Task (PDF page 8): compare at least three variants for connecting the AI service on seven criteria (API key protection, cost control, privacy with the place of processing, vendor lock-in, latency, development effort, scalability), justify the decision and draw the architecture.

**Method.** Each cell is rated relative to the other two variants: **+** good, **o** medium, **−** poor, with one sentence and a source. Source IDs (D6, L7, …) refer to [`research.md`](research.md): D Anthropic (topics 2 and 6), L, T, X Firebase AI Logic and Gemini (topic 3), F, G, R Firebase and hosting (topics 1 and 6), C OpenAI-compatible interfaces (topic 5). Statements without a source are marked as interpretation or estimate. Part C's minimum requirements apply whichever variant is chosen, so three of them serve as knock-out criteria (see the knock-out check); all cells are rated anyway.

## Variants

- **V1 – the app calls the AI service directly.** The browser app holds a Claude API key and calls the Claude API itself.
- **V2 – own backend.** The browser app calls our own backend (the Laravel prototype, reworked), which holds the key and calls the Claude API. It runs as a container on a PaaS or CaaS in an EU region; the platform is chosen after the decision.
- **V3 – Backend-as-a-Service with managed AI.** Firebase AI Logic with App Check, Firebase Authentication and Cloud Firestore; the app calls Gemini through Firebase's proxy.

Assumptions:

- The app is browser-based, which the lecturer allowed.
- V1 and V2 use the Claude API, the prototype's provider (`claude-haiku-5-5`). V3 uses Gemini, because Firebase AI Logic offers only Gemini models (L11).
- V3 uses Gemini through the Agent Platform: the free tier of the Gemini Developer API must not be used for apps serving users in the EEA (T1), and only the Agent Platform allows an EU location (L3, X2). This needs the Blaze plan (L11).
- In every variant the reports are stored in a database, which can be placed in an EU region (e.g. F4). The variants differ in how the AI service is reached and where it processes the text.

## Comparison

| Criterion | V1 – app calls the AI directly | V2 – own backend | V3 – BaaS (Firebase AI Logic) |
|---|---|---|---|
| API key protection | **−** key readable in the app | **+** key only on the server | **+** no key in the app; App Check |
| Cost control | **−** anyone with the key spends on our account | **+** limits per person on the server | **o** per-user limit only project-wide |
| Privacy (place of processing) | **−** Claude: US or global | **−** Claude: US or global | **+** Gemini: `eu` multi-region possible |
| Vendor lock-in | **o** provider called from the client | **+** provider in one backend class | **−** Gemini and Firebase only |
| Latency (estimate) | **+** direct | **o** extra hop; cold start depends on the platform | **o** extra hop through Firebase's proxy |
| Development effort | **o** small change, but undoes the prototype's design | **+** rework of the prototype | **−** rebuild on Firebase |
| Scalability | **+** no own server in the AI path | **+** autoscaling container platform | **+** fully managed |

### API key protection

- **V1 −** The app needs the key to call the API, and "Anyone who uses a webpage can read an API key in that page's code" (D6). The API accepts browser calls only with the header `anthropic-dangerous-direct-browser-access: true` (D6). Short-lived device tokens exist only for iOS and macOS apps (App Attest); for web apps not stated (D6).
- **V2 +** The key stays in the backend's secret store; the app only talks to the backend. This is the setup Anthropic recommends: "Typically, your web front end calls your back end, which holds the key and calls the Claude API." (D6)
- **V3 +** No Gemini key in the app; Firebase's backend is a proxy where App Check verifies that requests come from the real app (L6, L11). App Check has been enforced for Firebase AI Logic in all projects since 2026-11-02 (L6).

### Cost control

- **V1 −** Whoever reads the key can send any request at our expense, with any model and any length (interpretation of D6); limits in the app's code don't bind them. What remains are spend and rate limits for the whole organisation or a workspace (D7). When one is reached, the requests of all users fail (D7). Key expiry and IP allowlisting (D6) don't fit an app whose users call from changing IP addresses (interpretation).
- **V2 +** The backend enforces what Part C requires before a paid call is made: input length, answer length (`max_tokens`) and a rate limit per person. Anthropic offers no limit per end user (D7: not stated), so only an own backend can set one. The workspace spend limit (D7) stays as a backstop.
- **V3 o** The default limit is 100 requests per minute per user, adjustable only for the whole project; "there isn't a way to set the rate limit for a specific user", and what identifies a user is not stated (L7). Google's spend cap pauses the Gemini API when the budget is used up (G3). Prompt, schema and settings stay on the server only with server prompt templates, which are in Preview (L9).

### Privacy (place of processing)

- **V1 −** The fault text goes to Anthropic: inference "global" (any available geography) or "us", storage only in the US (D1); kept up to 30 days, up to 2 years if flagged (D2, D3). The transfer is covered by the data processing addendum with Standard Contractual Clauses (D4, D5); no training on customer content (D4).
- **V2 −** Same provider and same places as V1 (D1). The backend could switch to a provider with EU processing without changing the app (see vendor lock-in), but with Claude the rating is the same as V1.
- **V3 +** On the Agent Platform the multi-region `eu` is meant to keep "machine learning processing of Customer Data … within a specific jurisdictional boundary" (X2), with the caveat "Endpoints don't guarantee data residency or in-region ML processing" (X2). No training without permission (X1).

### Vendor lock-in

- **V1 o** The provider's API is called from the client. In a browser app a provider change needs only a redeploy, but every provider must accept calls straight from the browser; Anthropic does so only with the "dangerous" header (D6). OpenAI-compatible interfaces help only partly: Anthropic's is "primarily intended to test and compare model capabilities" (C1).
- **V2 +** The provider code sits in one class of the backend and the key in its configuration; a change doesn't touch the app. For Claude the native API is the robust choice (C1), so a switch means a second small adapter, not just a new URL (interpretation). The backend runs as a container on any PaaS or CaaS (interpretation).
- **V3 −** Firebase AI Logic offers only Gemini (L11). The app depends on Firebase's SDK, App Check, Firebase Authentication and Cloud Firestore; leaving Gemini means leaving Firebase AI Logic and moving the AI call into an own backend (`research.md` topic 5, observations).

### Latency (estimate)

- **V1 +** Shortest path: browser to AI service.
- **V2 o** One more hop: browser, backend, AI service. On some platforms also a cold start: Render's free web services spin down after 15 minutes without traffic and take "about one minute" to start (R1); Cloud Run can scale to zero (G4). With a running instance the extra hop is small against the model's answer time (estimate; to be checked with timings from the Part D runs).
- **V3 o** One more hop through Firebase's proxy (L6); no cold start of own code (interpretation).
- **Measured later** (after Part E; not part of the rating above): the extra hop was not measured on its own. Part D timed the Claude calls from the developer's machine, without the backend: median 1.67 s per call ([`evaluation.md`](evaluation.md)). In production, one suggestion request took 6.35 s on the server (2026-12-08, one sample, including the app's own work; [`research.md`](research.md) topic 12, "Real AI calls"). So the estimate above is not confirmed; the difference was not analysed.

### Development effort

Starting point: the Laravel prototype, which already calls Claude from its server.

- **V1 o** Moving the call into the browser's JavaScript is a small change, but it undoes the prototype's server-side call, and storage and login still need a backend.
- **V2 +** The prototype already has this shape; Part C reworks it (login, rate limit, validation, cloud database) instead of starting again.
- **V3 −** A rebuild: Firebase's SDK in the frontend, Gemini instead of Claude, Cloud Firestore and Firebase Authentication instead of the Laravel database and sessions, plus security rules. Checking the AI answer before it reaches the app needs own server code (Cloud Functions, only on Blaze, F2), which moves V3 towards V2 (`research.md` topic 3, observations).

### Scalability

- **V1 +** No own server in the AI path. The limit is the provider's rate limit, set at the organisation level per model class (D7).
- **V2 +** Container platforms add instances under load; Cloud Run also scales to zero when idle (G4). The backend must not keep state on its own disk (finding A1 in Part A). The same provider limits as in V1 apply (D7).
- **V3 +** Firebase and Google operate the whole path; the Agent Platform uses a "dynamic shared quota (DSQ) that everyone using that model in that region shares" (L11), plus the per-user limit (L7).

## Knock-out check

Three of Part C's minimum requirements decide whether a variant can be implemented as the task demands.

| Part C requirement | V1 | V2 | V3 |
|---|---|---|---|
| "Kein API-Schlüssel des KI-Dienstes in der App" | **Fails**: the app holds the key (D6) | Met | Met (L11) |
| "serverseitige Validierung (erlaubte Werte, Längen)" of the AI answer | **Fails**: nothing runs between the AI service and the app | Met: the backend checks the answer before saving or showing it | Partly: the answer reaches the app unchecked (L10: a server-side check is not stated); security rules can check the values and lengths the app stores (F6, F7), but not whether they came from the model |
| "Rate Limit pro Person" | **Fails**: Anthropic has no limit per end user (D7), and limits in the app don't bind someone who has the key | Met | Partly: a per-"user" limit, adjustable only for the whole project; what identifies a user is not stated (L7) |

**Result.** V1 fails all three and is excluded. V2 meets all three. V3 meets one fully and two partly; meeting them fully needs own server code, i.e. parts of V2. The choice between V2 and V3 rests on the seven criteria.

## Decision

**V2: own backend.** The Laravel prototype is reworked. It keeps the Claude API key on the server and calls the Claude API (`claude-haiku-5-5`); the browser app talks only to the backend.

- **Knock-out check:** V2 is the only variant that meets all three Part C requirements without extra components. V1 fails all three; V3 meets two only partly.
- **Criteria:** V2 is rated + five times, o once and − once; V3 + three times, o twice and − twice. V2 is ahead of V3 on cost control (limits per person on the server; Anthropic has none per end user, D7), vendor lock-in (the provider sits in one backend class) and development effort (rework instead of rebuild). V3 is ahead only on privacy.
- **Accepted weakness:** Claude processes the text in the US or "global" (D1). Measures, detailed in Part E: the AI receives only the fault's title, location and description, no name or email (already so in the prototype, `PrioritySuggester.php:55-56`); the free text can still contain personal data (finding D1). The processing is covered by the data processing addendum with Standard Contractual Clauses (D4, D5), and the app gets a privacy notice (finding D2). Because the provider sits in one backend class, a later switch to a provider with EU processing doesn't change the app. The chosen login service, Firebase Authentication, also processes data only in the US (F9): the reporters' email addresses go there too (see the stack below and Part E).

## Stack for V2

Facts in `research.md` topics 7 and 8.

| Component | Choice | Region | Reason |
|---|---|---|---|
| Backend | Google Cloud Run: the Laravel app as a container | `europe-west1` (Belgium), Tier 1 (G6, G11); Frankfurt `europe-west3`, next to Neon, is the alternative if Part D's timings show the distance matters | Container platform as in the PDF's V2 example; free tier (G1); a spend cap pauses the service (G3); scales to zero (G4, G5) |
| Database | Neon Postgres, free plan | AWS Frankfurt, `aws-eu-central-1` (N4) | Official Laravel guide (N4); permanent free plan without a card, no pausing (N1); keeps Laravel's Eloquent, migrations, sessions and the database cache that the rate limiter per person needs. The connection uses `sslmode=verify-full`, so the app checks Neon's certificate; `require` would encrypt without checking whom it talks to (PG1, N22; step 6c) |
| Authentication | Firebase Authentication, free Spark plan, in its own Firebase project | US only (F9) | The PDF's example ("z. B. Firebase Authentication"), with a console listing the users. Login runs in the browser with Firebase's SDK; Laravel verifies the ID token with a JWT library (F8), because there is no PHP Admin SDK (K1). Roles (reporter, facility team) are kept in Neon, keyed by the Firebase user ID. Anyone can register; the email address must be verified by Firebase before the first sign-in, a new account stays pending until the facility team approves it, and only the operator grants the facility-team role (artisan command) |
| AI service | Claude API, `claude-haiku-5-5` | Inference "global" or "us", storage US (D1) | Decision above |
| Secrets | Claude API key, Neon connection string, Laravel's `APP_KEY`: in Google Secret Manager, passed to the service as environment variables with pinned versions (G14) | `europe-west1` | Never in the repo or the image (finding A4); free up to 6 versions (G15) |
| Logs | Cloud Logging: Cloud Run's request logs and the app's own log lines, in the project's own log bucket, kept 30 days; no exclusion filter (step 6c) | `europe-west1`; Google's default buckets are `global` (G33) | Logs with IP addresses stay in the EU (G34). Cloud Run can't switch its request logs off; an exclusion filter could drop them, and dropped entries cost nothing (G26, G92, G93), but Google advises keeping logs that help with supportability (G95). The first 50 GiB per month are free (G92); a request entry is about 1.2 KB (measured). The budget alert covers the whole billing account and so Logging too (`screenshots/gcp-budgets.png`); the spend cap doesn't (G3) |

Before the first deployment: a Google Cloud billing account with a budget alert and the spend cap for Cloud Run (course rule; G2, G3); whether a spend cap works on a Free Trial billing account isn't stated (G3). Firebase stays in a separate project, because a billing account would move it to the Blaze plan (F2).

Alternatives not chosen:

- **Hosting:** Render (free, but "Do not use them for production applications", sleeps after 15 minutes and takes about a minute to wake, R1); stays the fallback if Cloud Run fails. Azure App Service F1 (not for production, 60 CPU minutes per day, A4). Laravel Cloud ($5 per month after the first month, LV1).
- **Database:** Supabase ("Free projects are paused after 1 week of inactivity", S1). Cloud Firestore (NoSQL: no Eloquent, migrations or cache store for Laravel, so the data layer and the rate limiter would have to be rewritten; interpretation).
- **Authentication:** Laravel's built-in login (data in the EU, but no auth console of its own). WorkOS AuthKit (data location not stated, WO1). Neon Auth (PHP support not stated, N5).


## Environments

Facts in `research.md` topic 10 ("Environments and staging").

| Environment | App | Database | Firebase Authentication | Settings and secrets |
|---|---|---|---|---|
| Local development | `php artisan serve` on the developer's machine | Postgres 18 in Docker, database `fault_reports` | The production project; `localhost` is an authorized domain there (`research.md` topic 9, contradiction 3); real accounts with real mailboxes | `.env` (not in Git) |
| Automated tests | `php artisan test` (PHPUnit) and `npm test` (Vitest) | Postgres in Docker, database `fault_reports_test`; each test rolls back its changes | None: PHPUnit checks self-made tokens against faked Google certificates or fakes the token check, Vitest fakes the SDK; `phpunit.xml` sets invented web config | `phpunit.xml` overrides `.env` |
| Production (step 6) | Cloud Run, `europe-west1`: the service `fault-reports` (0 to 2 instances) and the job `migrate` for the migrations, both from the same image in Artifact Registry (`europe-west1`); deployed with `deploy/deploy.sh` | Neon, Frankfurt: the pooled host for the app, the direct host for migrations, both with `sslmode=verify-full` | The one Firebase project; the service's `run.app` address is an authorized domain | Secret Manager in `europe-west1`, versions pinned (G14); the other settings from `deploy/production.env.yaml` (not in Git). Logs in a log bucket in `europe-west1`, 30 days |

There is no staging environment (decided for this project): one person develops it, it has no users yet, and changes are checked locally and by the tests. Sharing the Firebase project between local development and production is a simplification; Firebase itself recommends one project per environment (F26), and Google "strongly discourages the use of localhost in production projects" (F36). Here `localhost` stays authorized so that local development can sign in. How staging would be added, for example for Task 3's deployment pipeline:

- **Database:** a Neon branch of the production database, "a copy-on-write clone of your data" (N12). On the Free plan, a project has 10 branches, but all its computes share the project's 100 CU-hours (N1, N2), so a busy staging branch would use up production's allowance; a separate Neon project has its own (interpretation).
- **Authentication:** a second Firebase project, as Firebase recommends (F26); a Spark account can create "usually around 5-10" projects (F27).
- **App:** a second Cloud Run service (up to 1,000 per project and region, G27) or a Google Cloud project "that you use only for staging" (G28); the free tier is shared by all projects of one billing account (G11). A new release can also be deployed to production with `--no-traffic --tag` and tested at its own URL before it gets traffic (G28).
- **Settings:** own secrets and web config per environment; the code doesn't change, because all of it comes from environment variables.

## Architecture drawing

![Architecture of V2: components, data flows, trust boundaries and regions](architecture.png)

Source: [`architecture.drawio`](architecture.drawio), drawn with draw.io (desktop 32.8.0); the PNG is exported with `drawio --export --format png --scale 2 --border 10`.

Region of data storage:

- **Neon, AWS Frankfurt (EU):** reports, users and roles, sessions, rate-limit counters (N4); encrypted at rest with AES-256 (N10).
- **Cloud Logging, `europe-west1` (Belgium):** Cloud Run's request logs (time, IP address, browser, URL, referring page, status) and the app's own log lines (account IDs), kept 30 days (topic 12, step 6c). Google's `_Required` bucket, `global`, holds only audit logs of admin actions in the cloud project (G33, G90).
- **Firebase Authentication, US:** user accounts with email addresses (F9).
- **Anthropic, US:** title, location and description of a fault, kept up to 30 days, up to 2 years if flagged (D1, D2, D3).
- **Cloud Run:** processes requests in `europe-west1` (Belgium) and stores nothing itself (in-memory filesystem, G23); the secrets come from Secret Manager in the same region (G14).
