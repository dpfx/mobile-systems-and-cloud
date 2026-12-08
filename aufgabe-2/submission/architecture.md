# Part B – Architecture decision

Three variants for connecting the AI service, compared on the task's seven criteria. Each cell is rated relative to the other two variants: **+** good, **o** medium, **−** poor. Source IDs (D6, L7, …) refer to [`docs/research.md`][research], which gives the official source with quote, URL and date for each fact; findings from Part A are cited as "finding A1" etc. Statements without a source are marked as interpretation or estimate. Full version, with one section per criterion and the environments (local, tests, production): [`docs/architecture.md`][full-architecture].

## Variants and assumptions

- **V1 – the app calls the AI service directly.** The browser app holds a Claude API key and calls the Claude API itself.
- **V2 – own backend.** The browser app calls our own backend (the Laravel prototype, reworked), which holds the key and calls the Claude API. It runs as a container on a PaaS or CaaS in an EU region.
- **V3 – Backend-as-a-Service with managed AI.** Firebase AI Logic with App Check, Firebase Authentication and Cloud Firestore; the app calls Gemini through Firebase's proxy.

Assumptions: the app is browser-based, which the lecturer allowed. V1 and V2 use the Claude API, the prototype's provider (`claude-haiku-5-5`). V3 uses Gemini, because Firebase AI Logic offers only Gemini models (L11), and reaches it through the Agent Platform: the free tier of the Gemini Developer API must not be used for apps serving users in the EEA (T1), and only the Agent Platform allows an EU location (L3, X2); this needs the Blaze plan (L11). In every variant the reports are stored in a database that can be placed in an EU region (e.g. F4); the variants differ in how the AI service is reached and where it processes the text.

## Comparison

::: comparison
| Criterion | V1 – app calls the AI directly | V2 – own backend | V3 – BaaS (Firebase AI Logic) |
|---|---|---|---|
| API key protection | **−** The app needs the key, and "Anyone who uses a webpage can read an API key in that page's code" (D6). The API accepts browser calls only with the header `anthropic-dangerous-direct-browser-access: true` (D6). | **+** The key stays in the backend's secret store; the app only talks to the backend. Anthropic recommends this: "Typically, your web front end calls your back end, which holds the key and calls the Claude API." (D6) | **+** No Gemini key in the app; Firebase's backend is a proxy where App Check verifies that requests come from the real app (L6, L11). App Check has been enforced for Firebase AI Logic in all projects since 2026-11-02 (L6). |
| Cost control | **−** Whoever reads the key can send any request at our expense, with any model and any length (interpretation of D6). What remains are spend and rate limits for the whole organisation or a workspace; when one is reached, the requests of all users fail (D7). | **+** The backend enforces input length, answer length (`max_tokens`) and a rate limit per person before a paid call is made. Anthropic offers no limit per end user (D7: not stated), so only an own backend can set one; the workspace spend limit (D7) stays as a backstop. | **o** Default 100 requests per minute per user, adjustable only for the whole project; what identifies a user is not stated (L7). Google's spend cap pauses the Gemini API when the budget is used up (G3). Prompt, schema and settings stay on the server only with server prompt templates, in Preview (L9). |
| Privacy (place of processing) | **−** The fault text goes to Anthropic: inference "global" (any available geography) or "us", storage only in the US (D1); kept up to 30 days, up to 2 years if flagged (D2, D3). Covered by the data processing addendum with Standard Contractual Clauses (D4, D5); no training on customer content (D4). | **−** Same provider and same places as V1 (D1). The backend could switch to a provider with EU processing without changing the app, but with Claude the rating is the same as V1. | **+** On the Agent Platform the multi-region `eu` is meant to keep "machine learning processing of Customer Data … within a specific jurisdictional boundary", with the caveat "Endpoints don't guarantee data residency or in-region ML processing" (X2). No training without permission (X1). |
| Vendor lock-in | **o** The provider's API is called from the client: a change needs only a redeploy, but every provider must accept calls straight from the browser; Anthropic does so only with the "dangerous" header (D6). OpenAI-compatible interfaces help only partly: Anthropic's is "primarily intended to test and compare model capabilities" (C1). | **+** The provider code sits in one class of the backend and the key in its configuration; a change doesn't touch the app. For Claude the native API is the robust choice (C1), so a switch means a second small adapter, not just a new URL (interpretation). The backend runs as a container on any PaaS or CaaS (interpretation). | **−** Firebase AI Logic offers only Gemini (L11). The app depends on Firebase's SDK, App Check, Firebase Authentication and Cloud Firestore; leaving Gemini means leaving Firebase AI Logic and moving the AI call into an own backend ([`research.md`][research] topic 5, observations). |
| Latency (estimate) | **+** Shortest path: browser to AI service. | **o** One more hop: browser, backend, AI service. On some platforms also a cold start: Render's free web services spin down after 15 minutes without traffic and take "about one minute" to start (R1); Cloud Run can scale to zero (G4). With a running instance the extra hop is small against the model's answer time (estimate; not confirmed later: one suggestion request in production took 6.35 s on the server, against a median of 1.67 s per call from the developer's machine in Part D; the difference was not analysed). | **o** One more hop through Firebase's proxy (L6); no cold start of own code (interpretation). |
| Development effort | **o** Moving the call into the browser's JavaScript is a small change, but it undoes the prototype's server-side call, and storage and login still need a backend. | **+** The prototype already calls Claude from its server; Part C reworks it (login, rate limit, validation, cloud database) instead of starting again. | **−** A rebuild: Firebase's SDK in the frontend, Gemini instead of Claude, Cloud Firestore and Firebase Authentication instead of the Laravel database and sessions, plus security rules. Checking the AI answer before it reaches the app needs own server code (Cloud Functions, only on Blaze, F2), which moves V3 towards V2 ([`research.md`][research] topic 3, observations). |
| Scalability | **+** No own server in the AI path. The limit is the provider's rate limit, set at the organisation level per model class (D7). | **+** Container platforms add instances under load; Cloud Run also scales to zero when idle (G4). The backend must not keep state on its own disk (finding A1). The same provider limits as in V1 apply (D7). | **+** Firebase and Google operate the whole path; the Agent Platform uses a "dynamic shared quota (DSQ) that everyone using that model in that region shares" (L11), plus the per-user limit (L7). |
:::

## Knock-out check

Part C's minimum requirements apply whichever variant is chosen, so three of them decide whether a variant can be implemented as the task demands.

| Part C requirement | V1 | V2 | V3 |
|---|---|---|---|
| "Kein API-Schlüssel des KI-Dienstes in der App" | **Fails**: the app holds the key (D6) | Met | Met (L11) |
| "serverseitige Validierung (erlaubte Werte, Längen)" of the AI answer | **Fails**: nothing runs between the AI service and the app | Met: the backend checks the answer before saving or showing it | Partly: the answer reaches the app unchecked (L10: a server-side check is not stated); security rules can check the values and lengths the app stores (F6, F7), but not whether they came from the model |
| "Rate Limit pro Person" | **Fails**: Anthropic has no limit per end user (D7), and limits in the app don't bind someone who has the key | Met | Partly: a per-"user" limit, adjustable only for the whole project; what identifies a user is not stated (L7) |

**Result.** V1 fails all three and is excluded. V2 meets all three. V3 meets one fully and two partly; meeting them fully needs own server code, i.e. parts of V2. The choice between V2 and V3 rests on the seven criteria.

## Decision: V2, own backend

The Laravel prototype is reworked. It keeps the Claude API key on the server and calls the Claude API (`claude-haiku-5-5`); the browser app talks only to the backend.

- **Knock-out check:** V2 is the only variant that meets all three Part C requirements without extra components. V1 fails all three; V3 meets two only partly.
- **Criteria:** V2 is rated + five times, o once and − once; V3 + three times, o twice and − twice. V2 is ahead of V3 on cost control (limits per person on the server; Anthropic has none per end user, D7), vendor lock-in (the provider sits in one backend class) and development effort (rework instead of rebuild). V3 is ahead only on privacy.
- **Accepted weakness:** Claude processes the text in the US or "global" (D1). Measures, detailed in Part E: the AI receives only the fault's title, location and description, no name or email (already so in the prototype, `PrioritySuggester.php:55-56`); the free text can still contain personal data (finding D1). The processing is covered by the data processing addendum with Standard Contractual Clauses (D4, D5), and the app gets a privacy notice (finding D2). Because the provider sits in one backend class, a later switch to a provider with EU processing doesn't change the app. The chosen login service, Firebase Authentication, also processes data only in the US (F9): the reporters' email addresses go there too.

## Stack for V2

| Component | Choice | Region | Reason |
|---|---|---|---|
| Backend | Google Cloud Run: the Laravel app as a container | `europe-west1` (Belgium), Tier 1 (G6, G11) | Container platform as in the task's V2 example; free tier (G1); a spend cap pauses the service (G3); scales to zero (G4, G5) |
| Database | Neon Postgres, free plan | AWS Frankfurt, `aws-eu-central-1` (N4) | Official Laravel guide (N4); permanent free plan without a card, no pausing (N1); keeps Laravel's Eloquent, migrations, sessions and the database cache that the rate limiter per person needs. The connection uses `sslmode=verify-full`, so the app checks Neon's certificate (PG1, N22) |
| Authentication | Firebase Authentication, free Spark plan, in its own Firebase project | US only (F9) | The task's example, with a console listing the users. Login runs in the browser with Firebase's SDK; Laravel verifies the ID token with a JWT library (F8), because there is no PHP Admin SDK (source K1). Roles (reporter, facility team) are kept in Neon, keyed by the Firebase user ID. Anyone can register; the email address must be verified by Firebase before the first sign-in, a new account stays pending until the facility team approves it, and only the operator grants the facility-team role |
| AI service | Claude API, `claude-haiku-5-5` | Inference "global" or "us", storage US (D1) | Decision above |
| Secrets | Claude API key, Neon connection string, Laravel's `APP_KEY`: in Google Secret Manager, passed to the service as environment variables with pinned versions (G14) | `europe-west1` | Never in the repo or the image (finding A4); free up to 6 versions (G15) |
| Logs | Cloud Logging: Cloud Run's request logs and the app's own log lines, in the project's own log bucket, kept 30 days | `europe-west1`; Google's default buckets are `global` (G33) | Logs with IP addresses stay in the EU (G34). The first 50 GiB per month are free (G92); a request entry is about 1.2 KB (measured). The budget alert covers the whole billing account and so Logging too; the spend cap doesn't (G3) |

Before the first deployment: a Google Cloud billing account with a budget alert and the spend cap for Cloud Run (course rule; G2, G3); whether a spend cap works on a Free Trial billing account isn't stated (G3). Firebase stays in a separate project, because a billing account would move it to the Blaze plan (F2).

## Region of data storage

- **Neon, AWS Frankfurt (EU):** reports, users and roles, sessions, rate-limit counters (N4); encrypted at rest with AES-256 (N10).
- **Cloud Logging, `europe-west1` (Belgium):** Cloud Run's request logs (time, IP address, browser, URL, referring page, status) and the app's own log lines (account IDs), kept 30 days. Google's `_Required` bucket, `global`, holds only audit logs of admin actions in the cloud project (G33, G90).
- **Firebase Authentication, US:** user accounts with email addresses (F9).
- **Anthropic, US:** title, location and description of a fault, kept up to 30 days, up to 2 years if flagged (D1, D2, D3).
- **Cloud Run:** processes requests in `europe-west1` (Belgium) and stores nothing itself (in-memory filesystem, G23); the secrets come from Secret Manager in the same region (G14).

::: drawing
## Architecture drawing

![Architecture of V2: components, data flows, trust boundaries and regions. Drawn with draw.io; source: `docs/architecture.drawio`](../docs/architecture.png)
:::

[research]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/research.md
[full-architecture]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/architecture.md
