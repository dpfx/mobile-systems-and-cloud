# Aufgabe 2 – Cloud und KI-Dienst

Task description: `../aufgabe-2.pdf`, pages 8–9 ("Vom Vibe-Coding-Prototyp zur sicheren Cloud-Architektur"). The PDF is the whole course handout (revision of 2026-11-17): pages 1–5 are the general rules for all tasks, pages 6–7 repeat Task 1 unchanged. Due date: 30.11.2026 (task text, page 9; confirmed on 2026-11-23). The 24.11.2026 in the schedule on page 5 doesn't apply.

Progress is tracked in `TODO.md`; update it when a step is done.

## Goal
Connect a cloud LLM securely to a mobile application (browser-based is fine; the lecturer said so orally several times). The PDF also allows a local setup for the AI service (page 8: "Alternativ können Sie auch ein lokales Setup für den KI-Dienst verwenden"; page 4: "lokale Modelle mit Ollama"). Starting point: a prototype that the student builds by vibe coding; it works but isn't production-ready (PDF page 8: "Ausgangspunkt ist ein Prototyp, der per Vibe-Coding entstanden ist"). Nothing is provided: on 2026-11-23 the lecturer confirmed that students build a prototype of any software, connect it to an AI service and evaluate it. The domain is free; the PDF's examples in Parts C and D (fault reports, "Meldungen", "Störungsbeschreibungen", for which the AI suggests a priority) are one option. Implementation (Part C) as a new development or by reworking the prototype. Task 3 builds on the backend from this task.

**Decisions (2026-11-29):**
- Domain: fault reports for buildings and facilities (e.g. on a campus: lighting, heating, Wi-Fi); the AI suggests a priority (high, medium, low).
- Framework: Laravel for the prototype and the final app (the user's choice); reworking the prototype into the final app is the planned path.
- The prototype calls the AI from the Laravel server.

## Rules for this task
- **The prototype is generated outside this repo:** a separate Claude Code session in a separate project builds it from the student's prompt. It is copied unchanged into `aufgabe-2/prototype/` (without `vendor/`, `node_modules/` or `.env`); the first commit is "raw AI output: prototype".
- **Part A.1 is done without AI** (PDF: "Führen Sie das Review zunächst ohne KI durch"). The student reviews the prototype alone. Until the student's findings list is committed, Claude in this repo doesn't read, summarise or comment on the prototype's code and gives no hints about its weaknesses. Help with running it locally only if the student asks, without comments on what it shows.
- **Part A.3:** Claude's AI review of the same code is saved unchanged (raw output) before it is compared with the student's list, so the comparison is traceable.
- **Part B before Part C:** the architecture follows from comparing at least three variants ("mindestens drei Varianten": V1, V2, V3) on the seven criteria of the PDF; that comparison decides the variant, not a preference fixed beforehand. The framework is Laravel (the user's choice). The products the PDF names are examples ("z. B."), e.g. Firebase AI Logic for V3.
- **The prototype in the PDF:** Part B ("V1: Die App ruft den KI-Dienst direkt auf (wie im Prototyp)") and Part E ("wenn der Schlüssel wie im Prototyp in der App steht") describe the authors' prototype; they are not requirements for ours. Our prototype calls the AI from the Laravel server; V1 remains a variant in Part B, and Part E's question on the key in the app is answered for V1.
- **Secrets:** API keys only in environment variables, `.env` (gitignored) or the platform's secret store; never in client code, the repo, logs, screenshots or prompts.
- **LLM: the user's Claude API** (a paid service under the cost rule in `../CLAUDE.md`: a spend limit or cost alert on the key before the first call). The model is the user's choice. Tokens are handled carefully: small `max_tokens`, no unneeded calls, the rate limit per person; no API call by Claude without the user's explicit go. The key lives only in the backend's secret store or `.env`.
- **Costs:** free offers first for everything (hosting, database, authentication, LLM). A paid service only after a budget limit or cost alert is set, plus a spend cap where available (PDF page 4: "Wenn Sie eine Kreditkarte hinterlegen, richten Sie ein Budget-Limit bzw. eine Kostenwarnung ein").
- **Personal data:** test data is invented; no real third-party data in prompts or test sets.
- **Task 3 builds on this backend** (PDF page 5): keep it deployable, testable and reproducible from the repo. Task 3 adds a CI pipeline and a "Kill-Switch für KI-Funktionen", so keep the AI feature easy to switch off.

## Documentation (`docs/`, English)
Same pattern as Task 1: `docs/` is the full record; the PDF is built from condensed versions in `submission/` (reuse `../aufgabe-1/submission/build.sh` and its stylesheet).

| File | PDF section |
|---|---|
| `research.md` | None directly – facts from official sources (quote, URL, date read) that `architecture.md` and `operations.md` cite |
| `findings.md` | Part A – findings list (location, problem, impact, severity, measure), two findings proven on the running prototype, comparison with the AI review |
| `architecture.md` | Part B – V1/V2/V3 compared on the seven criteria, decision, architecture drawing (components, data flows, trust boundaries, data region) |
| `implementation.md` | Part C – how each minimum requirement is met, with evidence (not named in the PDF's hand-in list; keep it short, screenshots may suffice) |
| `evaluation.md` | Part D – test set, results of three runs per case, what the validation catches and what not |
| `operations.md` | Part E – token usage and monthly cost, cost risk of the key in the app, privacy, EU AI Act |
| `environment.md` | Development environment (platform, cloud services, model) |
| `ai-errors.md` | Chronological record of AI errors, same threshold as Task 1. **Add an entry as soon as an AI error is found.** Raw material for `ai-log.md` |
| `ai-log.md` | AI log (template on page 4 of the PDF), max. one page; required by the general rules even though the Task 2 hand-in list doesn't name it |
| `screenshots/` | App: entry form, AI suggestion, list; cloud console: database, authentication |
