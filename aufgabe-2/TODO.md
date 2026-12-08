# Task 2 – progress

Deliverables from `../aufgabe-2.pdf` (pages 8–9) and the general rules (pages 4–5). Tick a box when the step is done and committed.

## Open questions (for the lecturer)
- [x] Where is the vibe-coded prototype? **Not provided**: the student builds a prototype of any software, connects it to an AI service and evaluates it (lecturer, 2026-11-23)
- [x] Is the domain fixed to fault reports? **No**, "any software" (lecturer, 2026-11-23)
- [x] Which due date applies? **30.11.2026** (task text, page 9; confirmed 2026-11-23)
- [ ] Where is the `firebase_example` from the lab ("aus dem Praktikum")? **Not answered** before the submission; not used (the app uses Firebase Authentication directly, Part C)
- [ ] **Not answered** before the submission (the findings list has 20 findings in all five categories). Part A.1: the two values missing in the PDF ("mindestens … Befunden aus den … (Sicherheit, …)"): the minimum number of findings, and presumably the number of categories; must every category have findings?
- [ ] Optional: is a backend stack other than the lab's (Laravel) fine? The lecturer's "any software" suggests yes. **Not asked**; Laravel was used

## Setup
- [x] Domain chosen (2026-11-29): fault reports for buildings and facilities; the AI suggests a priority (high, medium, low). It offers what Parts C and D and the screenshots expect: an entry form, an AI suggestion with an expected value that a test set can check, and a list in which each person sees only their own entries
- [x] Prototype decisions (2026-11-29): Laravel; the AI is called from the Laravel server; a separate Claude Code session in a separate project generates it from the student's prompt
- [x] Prompt for the prototype written (drafted with Claude, agreed by the student 2026-11-29): `docs/prototype-prompt.md`; generating session runs Claude Opus 5.5, the app uses `claude-haiku-5-5`
- [x] Prototype generated (Claude Opus 5.5, separate project), copied unchanged into `aufgabe-2/prototype/` (without `vendor/`, `node_modules/`, `.env`) and committed as "raw AI output: prototype" (`fdde36c`; `.env.example` added in `6ccd6c3`)
- [x] `firebase_example` in the repo (if used): not used
- [x] Prototype running locally (2026-11-29, for A.2): with its own defaults from `.env.example`, invented seed data, `php artisan serve` on 127.0.0.1:8000, no API key
- [x] Claude API: a spend limit or cost alert for the key before the first call (PDF page 4): spend limit set by the student, confirmed on 2026-12-06 before the first call; the key is only in the local `.env` (gitignored)
- [x] Model chosen (student, 2026-11-29): `claude-haiku-5-5`; prices at the time of writing (not yet verified on the official pricing page, Part E): Claude Haiku 5.5 $0.10 / $0.50, Claude Opus 5.5 $4 / $20 per million input / output tokens

## Part A – Review of the prototype (`docs/findings.md`)
- [x] A.1 Findings list **without AI** (student): `docs/findings.md` (`c746c8f`), 20 findings: security, architecture and cloud operation, AI-specific risks, privacy and law, quality; per finding: location, problem, impact, severity (high/medium/low), measure. Checklists named in the PDF's "Hilfe" (not AI): OWASP Top 10 for LLM Applications, OWASP Mobile Top 10
- [x] A.2 Two findings proven on the locally running prototype (e.g. curl, browser dev tools): S1 and S3, `docs/findings.md` section A.2; full outputs in `docs/evidence/`, screenshots in `docs/screenshots/` (curl and headless Chrome via the Playwright MCP server)
- [x] A.3 AI review of the same code (raw output saved: `docs/ai-review-raw.md`, `d57e625`), compared (`findings.md`, `214a06f`): what the AI found in addition, what it missed, which of its findings are wrong or exaggerated

## Part B – Architecture decision (`docs/architecture.md`)
- [x] At least three variants compared ("mindestens drei"): V1 (app calls the AI directly), V2 (own backend: container on PaaS/CaaS or functions on FaaS), V3 (BaaS with managed AI; Firebase AI Logic is the PDF's example). Criteria: API key protection, cost control, privacy (place of processing), vendor lock-in, latency, development effort, scalability. For vendor lock-in, note the PDF's hint on OpenAI-compatible interfaces. Done with V1–V3 only (student's choice; no local-model column), scale + / o / −, knock-out criteria from Part C; facts in `research.md` topics 1–3, 5, 6
- [x] Decision with justification: **V2**, the reworked Laravel backend with the Claude API
- [x] Concrete stack for V2: Google Cloud Run (`europe-west1`, Belgium; set in Part C, Frankfurt as the alternative), Neon Postgres (Frankfurt), Firebase Authentication (US only); facts in `research.md` topics 7 and 8
- [x] Architecture drawing (draw.io or ArchiMate): components, data flows, trust boundaries, region of data storage: `docs/architecture.drawio`, exported to `docs/architecture.png` (draw.io desktop)

## Part C – Implementation
- [x] Decided: new development or rework of the prototype (the PDF allows both): **rework**; the final app lives in `aufgabe-2/fault-reports/`, a copy of the prototype, which stays unchanged in `aufgabe-2/prototype/` for Part A's references
- [x] Authentication; each person sees only their own reports: Firebase Authentication (email and password, verified email, password reset), ID token checked on the server, new accounts approved by the facility team, policies per report; steps 2a and 2b with their reviews (`2006730` to `6b07d81`). Runs locally; the cloud deployment follows in step 6
- [x] No API key of the AI service in the app: the key stays on the server (`.env` locally, Secret Manager in production, step 6); the browser never receives it, and the tests run without a key (step 3, `516203b` to `d8cf129`)
- [x] Structured AI answer (JSON), validated on the server (allowed values, lengths); defined behaviour on invalid answer, timeout and outage of the AI service: step 3 (`516203b` to `d8cf129`), with tests against a faked API and a real check on 2026-12-06 (2 calls, one of them a prompt-injection attempt)
- [x] Storage in a cloud database: Neon Postgres (Frankfurt, free plan), live since step 6b (`24d1e1a` to `d95496f`); the app uses the pooled host, the migrations job the direct host, both with `sslmode=verify-full` since step 6c (`bf84e03`, `a0fd3db`); local development and tests use Postgres in Docker (step 1, `72c2436`)
- [x] Cost protection: limited input length, rate limit per person, limited answer length: step 4 (`17703a9` to `0ef27e3`): title and location 100, description 1,000 characters (line breaks counted once), no control characters, one rule set for suggestion and saving; AI suggestion 5/min and 30/day per person, 300/day for everyone; saving 10/hour per person; sign-in 20/min per IP; only approved accounts are counted. Answer length from step 3 (`max_tokens` 1024, reason at most 300 characters)
- [x] Versioning with Git: public GitHub repository; every step committed, the AI's output first ("raw AI output: …"), then each review fix naming its finding; the deployed image is tagged with its commit; secrets are git-ignored. The tag `aufgabe-2-submission` will mark the submitted state (step 6c, decision 4A)
- [x] Findings from Part A fixed, as far as they concern the architecture (A1–A5; A3 partly: no alerts on the logs yet): A1 Postgres (step 1, `72c2436`), Neon in production (step 6b); A2 timeouts (step 3, `516203b`); A3 logs for the cloud (step 1, `72c2436`), EU log bucket (step 6b); A4 Secret Manager (step 6b, `24d1e1a`); A5 pagination (step 5a, `3094473`), model and client from the configuration (step 3, `516203b`). Open with reasons, outside the architecture: K3 (a keyword rule would hide the model's weaknesses in Part D), D3 (retention needs a scheduler); D1 partly (Part E: the transfer impact assessment is open); the legal notice was added in Part E

## Part D – Quality of the AI answers (`docs/evaluation.md`)
- [x] Test set: ≥ 10 fault descriptions with expected priority, including ≥ 3 edge cases (e.g. unintelligible, very long, other language) and 2 prompt-injection attempts: `fault-reports/evaluation/testset.json`, 14 invented cases (6 clear, 2 borderline, 4 edge cases, 2 injections), approved by the student (`3931cdb`, `3d97f16`)
- [x] Each case run three times; documented: share of valid JSON answers, agreement with the expected priority, consistency across runs, behaviour on the edge cases: full run 2026-12-08 (42 calls, after a 3-call pilot): 42/42 valid, 38/42 expected priority, 13/14 cases consistent, both injections failed; `docs/evaluation.md`, result files in `docs/evaluation/`
- [x] Which weaknesses of the model the validation catches, which not: `docs/evaluation.md` ("What the validation catches, and what it doesn't"); official facts in `research.md` topic 13
- [x] Evaluation automated with a script (a "Tipp" in the PDF, but Task 3 reuses it): `php artisan ai:evaluate` (`3931cdb`, review fixes `e161443`, `364640d`; test set `3d97f16`)

## Part E – Operation, costs and law (`docs/operations.md`)
- [x] Token usage of one request (`usage` field) and monthly cost estimate (e.g. 50 users × 20 requests per day) from the provider's current price list: `docs/operations.md`, 613/66 tokens in production, about $2.76 a month for the example (the app's cap of 300 a day would refuse 700 of its 1,000 daily requests)
- [x] Cost risk of the key in the app (as in the prototype): `docs/operations.md`, Start tier example: up to about $16 a minute, the tier's cap gone in about half an hour
- [x] Privacy: which personal data reaches the AI provider, where it is processed, which measures: `docs/operations.md`; also § 25 TDDDG (the `XSRF-TOKEN` cookie removed, `d9af874`) and the legal notice (§ 18(1) MStV, `d9af874`, `627757d`)
- [x] EU AI Act: risk class and resulting obligations: `docs/operations.md` (interpretation: not high-risk; Art. 50 label and marking, `d9af874`; Art. 4)

## AI log (`docs/ai-log.md`, max. one page)
- [x] Template table (page 4 of the PDF) and answers: where the AI saved time; where it made errors and how they were noticed (source: `docs/ai-errors.md`): `docs/ai-log.md`, reviewed by the student on 2026-12-08

## Submission
- [x] Source code (client and backend, without keys) as a link to the Git repo (public, so the lecturer can read it) or as a ZIP without build folders, `node_modules` or virtual environments: the link to the public repo on the title page, pinned to the tag `aufgabe-2-submission` (page 9 allows a link instead of a ZIP)
- [x] PDF: findings list, evidence and comparison with the AI review, architecture comparison and drawing, screenshots (app: entry form, AI suggestion, list; cloud console: database, authentication), evaluation, Part E, AI log: `submission/` (condensed from `docs/`; `build.sh`, pandoc + WeasyPrint), fact-checked (`446a790`), spell check (aspell)
- [x] Links in the PDF pinned to the tag `aufgabe-2-submission`
- [x] Tag `aufgabe-2-submission` created and pushed (by the student), on `0042a9d`; all 44 links in the PDF answer 200
- [x] Environment info (platform, cloud services, model): on the title page (`submission/environment.md`)
- [x] Title page with name and matriculation number (student: `submission/title.local.yaml`, then `build.sh`); file name `aufgabe_2_<surname>.pdf` (set by `build.sh`)
- [x] Upload to Ilias (by the student, 2026-12-08)
