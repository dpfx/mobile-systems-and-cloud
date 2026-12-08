# Operation, costs and law – Task 2, Part E

Part E asks (PDF page 9, translated):

- **Costs:** determine the token usage of one request (the `usage` field of the API's answer) and estimate the monthly costs for e.g. 50 users with 20 requests each per day, from the provider's current price list. Which cost risk arises when the key sits in the app, as in the prototype?
- **Privacy:** which personal data reach the AI provider, where are they processed, and which measures are taken?
- **EU AI Act:** which risk class does the system fall into, and which obligations follow?

Facts come from `research.md` (source IDs in brackets; topic 14 was read on 2026-12-08), measurements from the app and the Part D runs. Statements marked *interpretation* are the student's reading of the sources, not something a source says about this app.

**Decisions (the student, 2026-12-08),** cited in the code as "Part E, decision …":

| Decision | Content |
|---|---|
| (a) Storage in the browser | Remove the unused `XSRF-TOKEN` cookie and name Firebase's browser storage in the privacy notice; leave the session cookie on every page and Firebase's heartbeat as documented open points |
| (b) AI transparency | Label the suggestion "AI suggestion" and mark the reason in the page as AI-generated (`data-ai-generated="true"`), without claiming that this meets a technical standard |
| (c2) Legal notice | Add a legal notice page under § 18(1) MStV that shows the provider details already set for the privacy notice |
| Example load | Keep the app's cap of 300 suggestions a day; compute the PDF's example and the cost at the cap |
| Key-in-app example | Use the Start tier, the lowest tier with published limits, as the example |

## Summary

| Question | Answer |
|---|---|
| Tokens per request | One suggestion in production: **613 input and 66 output tokens** (2026-12-07). Part D, 42 calls: median 598 / 64.5, range 554–879 / 53–96 |
| Monthly cost, 50 users × 20 requests a day | **About $2.76** at the Part D median (30,000 requests, Claude Haiku 5.5 at $0.10 / $0.50 per million tokens); about $18 in a worst case like the longest test case with every answer using the whole output limit (not a hard upper bound, see below). The app's own cap (300 suggestions a day for everyone) would refuse 700 of the 1,000 daily requests; at the cap: about $0.83, about $5.40 in that worst case |
| Cloud costs | Within the free tiers and the Free Trial, except possibly Cloud Run's CPU: at most about $0.25 a month (estimate) |
| Key in the app | Anyone can read it and run any model on the owner's bill. Example, Start tier (the lowest tier with published limits): up to about **$16 a minute** with one model, so the tier's monthly cap of $500 is gone in about half an hour |
| Personal data to Anthropic | Only when someone clicks "Suggest priority": title, location and description. Free text can name people; no name, e-mail address or account data |
| Where processed | Anthropic, "global" (any geography; no EU option), stored in the US; under the Commercial Terms with a data processing addendum and EU Standard Contractual Clauses |
| Measures | Only these three fields, only on request; notices on the form and the privacy page; no report text in the AI's log lines; logs in the EU; rate limits; AI switch; final priority by a person. Open: a transfer impact assessment |
| EU AI Act | *Interpretation:* not high-risk; transparency duties (Art. 50) and AI literacy (Art. 4) apply. Measures: the notice before the first click, the label "AI suggestion", a machine-readable marking of the reason |
| Also checked | § 25 TDDDG (storage in the browser): the unused `XSRF-TOKEN` cookie was removed; two points stay open. Legal notice: § 5 DDG most likely not, § 18(1) MStV most likely yes (*interpretation*); a legal notice page was added |

## Costs

### Token usage of one request

The app records the `usage` field of every answer: input and output tokens are saved with the report (finding K4) and written to the log line "AI suggestion made" (`PrioritySuggester`).

| Measurement | Input tokens | Output tokens | Source |
|---|---|---|---|
| One suggestion in production, 2026-12-07 ("Water dripping from the ceiling"; the same report again on 2026-12-08 for screenshot 2, with the same counts) | 613 | 66 | `research.md` topic 12, "Real AI calls"; screenshot `screenshots/app-2-ai-suggestion.png` (the call of 2026-12-08) |
| Part D, 42 calls (min / median / max) | 554 / 598 / 879 | 53 / 64.5 / 96 | `evaluation.md`; `evaluation/2026-12-08T172722Z/` |

About 550 of the input tokens are the system prompt, the schema and the tags (the shortest report, "Light" / "Room 3" / "Not working.", used 554); the rest is the report. The output tokens include Claude's thinking ("Tokens Claude uses while thinking (billed as output tokens)", D13). The app uses no prompt caching, so no cache prices apply.

### Monthly cost

Prices: Claude Haiku 5.5, prompts up to 100,000 tokens: $0.10 per million input tokens and $0.50 per million output tokens (D12, read 2026-12-08). Cost of one request = input tokens × $0.10 / 1,000,000 + output tokens × $0.50 / 1,000,000.

| Case | Per request | Requests per month | Per month |
|---|---|---|---|
| Production request (613 / 66) | $0.0000943 | 30,000 | $2.83 |
| Part D median (598 / 64.5) | $0.0000921 | 30,000 | **$2.76** |
| Worst case (879 input, the longest test case, plus the whole output limit of 1,024 tokens) | $0.000600 | 30,000 | $18.00 |
| At the app's cap, median | $0.0000921 | 9,000 | $0.83 |
| At the app's cap, worst case | $0.000600 | 9,000 | $5.40 |

Assumptions: 50 users × 20 requests = 1,000 requests a day, 30 days. The worst case is not reached in practice: the longest answer in Part D used 96 of the 1,024 output tokens. The form allows up to 1,200 characters (title and location 100, description 1,000), a little more than the longest test case (965 characters of description), so the input can be larger than 879 tokens, and text in other scripts or with emoji needs more tokens per character: the worst case is not a hard upper bound (estimate).

**The PDF's example exceeds the app's own limits.** The app allows 30 suggestions a day per person (enough for 20) but only 300 a day for all people together (`config/limits.php`, Part C step 4), an upper bound for the AI's daily cost. 1,000 requests a day would mean 700 refused ones ("AI suggestions are not available right now"). To serve the example, `ai_suggestions_per_day_total` would have to be raised to at least 1,000; the cost then follows the table above (about $2.76 a month). Moving this cap into an environment variable, so that it can change without a new image, is a candidate for Task 3.

### Cloud costs

| Service | Free amount | Use at 50 users × 20 requests (estimate) | Src |
|---|---|---|---|
| Cloud Run | 2 million requests, 180,000 vCPU-seconds and 360,000 GB-seconds per month | Requests: up to about 870,000 with the page views and their files (see Cloud Logging), below 2 million. CPU: at the one production measurement of 6.35 s per suggestion request (one sample, topic 12) and the default of 1 vCPU (topic 12), 30,000 suggestions take at most about 190,500 vCPU-seconds if each request is billed on its own, about 10,500 over the free amount: about $0.25 a month at $0.000024 per vCPU-second; at the app's cap (9,000 suggestions) about 57,000 | G1, G11 |
| Cloud Logging | First 50 GiB per project and month | Request log entries average 1,233 bytes (measured). Assuming one suggestion goes form, suggestion and its redirect, saving and its redirect, list (5 requests and 3 page views), and each page view loads up to 8 files (CSS, JavaScript, 6 font files; measured, topic 14), 30,000 suggestions mean up to about 870,000 entries ≈ 1.1 GB | G92, topic 12 |
| Artifact Registry | 0.5 GB storage | 224.0 MB (4 versions) after the Part E deploy; the cleanup policy deletes older versions | G18, topic 12 |
| Secret Manager | 6 secret versions | 4 (measured: APP_KEY 1, DB_URL 2, ANTHROPIC_API_KEY 1, all enabled) | G15, topic 14 |
| Neon (database) | 100 CU-hours per project and month, 1 GB storage | Not measured: the compute scales to zero after 5 minutes without use, so the hours depend on how the day's requests spread | N2 |
| Firebase Authentication (Spark) | "No-cost up to 50K MAUs" (listed under Identity Platform) | 50 users | F1 |

The project runs on a Free Trial billing account with a budget alert and a spend cap for Cloud Run; whether Google enforces the cap on a Free Trial account isn't stated (`implementation.md`). *Interpretation:* at this load the cloud costs nothing or a few cents (Cloud Run's CPU, above); Neon's compute hours are the other value to watch.

### Cost risk of a key in the app

Our app keeps the key on the server (Secret Manager in production); the browser never receives it (Part C). The PDF's prototype had it in the app, which is variant V1 of Part B.

- **Anyone can take it.** "Anyone who uses a webpage can read a credential in that page’s code." (D6) Anthropic: "Keep keys out of source control, client-side code, and prompts." (D15) For calls from a browser, Anthropic requires the header `anthropic-dangerous-direct-browser-access: true` (D6).
- **It works for everything.** With the key, anyone can call any model with any input and output length, not just our short suggestion: "Much like a credit card number, if someone obtains and uses your API key, they incur charges on your behalf." (D17)
- **Only the account's limits stop it.** Rate limits per organisation and model class, and a monthly spend cap per tier: Start $500, Build $1,000, Scale $200,000, none on Custom (D7). An organisation can set a lower spend limit of its own (D7); with prepaid credits, usage stops when the credits run out (D19). Keys found in public GitHub repositories are deactivated automatically (D17), but a key in a website or app is not on GitHub.

**Example (Start tier, the lowest tier with published limits; not our account):** Claude Opus 5.5 allows 2,000,000 input and 400,000 output tokens per minute at Start (D7), at $4 and $20 per million (D12): 2 × $4 + 0.4 × $20 = **$16 a minute**, about $960 an hour. The Start cap of $500 is used up after about 31 minutes; each model class has its own limits, so several classes at once go faster. Ramp limits cap how fast usage on a model can grow (D7), which can slow the start; the page gives no numbers. One minute of such abuse costs as much as about 174,000 of our suggestions ($16 / $0.0000921). After the cap is reached, the API pauses until the next month (D7), so the app's real users lose the AI suggestion too.

**What the chosen design does instead (V2):** the key stays on the server; every suggestion goes through the app's checks and limits (5 a minute and 30 a day per person, 300 a day for everyone, only for approved accounts; input at most 1,200 characters; `max_tokens` 1,024). The app therefore keeps the AI cost at about $5.40 a month in the worst case of the table above (not a hard upper bound, see there), however the browser is used. Anthropic offers App Attest for apps without a key inside, but only for iOS and macOS (D6).

## Privacy

### Which personal data reach Anthropic

Only when someone clicks "Suggest priority", the app sends **title, location and description** of the report, between `<report>` tags, to the Claude API (`PrioritySuggester::reportText()`). Not sent: the person's name, e-mail address, Firebase user ID, IP address or anything else about the account. The request comes from the server, so Anthropic sees the server's address, not the person's.

*Interpretation:* the three fields are free text. They can contain personal data, e.g. a name ("Prof. X's office is cold"), a room that identifies one person, or a phone number. The app can't prevent that; it asks for invented data only (the notice on the privacy page, since this is a course project) and tells people what is sent (below).

### Where they are processed

| Fact | Src |
|---|---|
| Inference "global" by default: "Inference may run in any available geography"; the only other value is "us" (1.1× the price). The app sets no `inference_geo`, so it uses "global" | D1, code |
| Data at rest: "Currently, `"us"` is the only available workspace geo." No EU option on any page read | D1 |
| Retention: the privacy center says inputs and outputs are deleted "within 30 days"; the docs say "not retained by default" (contradiction, not resolved by any page); up to 2 years if flagged by the safety systems; Claude Haiku 5.5 is not a "Covered Model" with required retention | D2, D3 |
| With structured outputs: "Your prompts and Claude’s outputs are not stored. Only the JSON schema is cached, for up to 24 hours since last use." This describes what the structured-outputs feature itself stores (D3 lists it among the features eligible for zero data retention); the standard retention of inputs and outputs is the row above | D3 |
| No training: "Retained data is never used for model training without your express permission." | D3 |
| Contract: the data processing addendum is part of the Commercial Terms; the customer is the controller, Anthropic the processor; transfers under the EU Standard Contractual Clauses (Modules Two and Three, Irish law); customers in the EEA contract with Anthropic Ireland | D4, D5 |

The other services, for completeness (details in the privacy notice and `research.md` topics 11 and 12): Firebase Authentication (the account; Google, in the USA), Neon (the database; Frankfurt), Cloud Run and Cloud Logging (the app and its logs; Belgium).

### Measures

| Measure | Where |
|---|---|
| Data minimisation: only the three report fields, never account data | `PrioritySuggester::suggest()` takes only title, location and description, and the controller passes only these three validated fields (`FaultReportController`); `PrioritySuggester::reportText()` builds the message from them (test `the_report_is_sent_between_tags_that_its_text_cannot_close`: the message is only the report between its tags) |
| Optional and on request only: no click, no transfer | Report form; the form works without the AI |
| Information before the transfer: the form says "Let the AI suggest a priority … The AI's suggestion can be wrong"; the privacy notice names Anthropic, the data sent, the USA and the legal basis | `create.blade.php`, `/privacy` (Part C step 5b) |
| No report text in the AI's log lines: a successful suggestion logs IDs and token counts, a failed one the name of the failed check, never the answer's text (which can repeat the report). Database error messages are logged without the SQL's values, but the database's own message can still quote a row (README) | `PrioritySuggester`; review R1 of Part D |
| The app's logs in the EU (bucket in Belgium, 30 days) | Part C step 6b, topic 12 |
| Rate limits and the AI switch: limited transfers, and the AI can be turned off without a deploy | Part C steps 3 and 4 |
| A person decides: the AI only suggests; the facility team sets the final priority (no decision based solely on automated processing, Art. 22 GDPR) | Part C step 2c |
| Invented data only, as long as this is a course project | Notice on `/privacy` |

**Open (finding D1):** a transfer impact assessment for the transfer to Anthropic (USA or "any geography") has not been made, and whether Anthropic uses the EU–US Data Privacy Framework is not stated (D5); Anthropic's subprocessor list could not be read (topic 14, gaps). For real use on a campus, the university's data protection officer would have to assess this before the AI is switched on. Restricting inference to "us" (D1) would not bring the processing to the EU.

### Storage in the browser (§ 25 TDDDG)

Not asked by the PDF, but part of the privacy notice: storing or reading information on the user's device needs consent unless it is "unbedingt erforderlich" (strictly necessary) for a service the user explicitly requested (§ 25(2) No. 2 TDDDG, DE1). The guidance is technology-neutral (cookies and web storage, DE4) and strict: a session cookie on a mere page view is "grundsätzlich nicht notwendig" (DE5); log-in areas are requested only when used (DE4); necessary storage needs no consent, but users must be informed (DE6).

| Storage (measured on the live app, topic 14) | Assessment (*interpretation*) | Done |
|---|---|---|
| `XSRF-TOKEN` cookie on every page | Not needed: Laravel sets it for JavaScript clients, and this app has none (its forms send the token as a hidden field) | **Removed** (`d9af874`): an own subclass of `PreventRequestForgery` with `$addHttpCookie = false`. The CSRF check is unchanged (measured locally: a post with the hidden token passes the check, without it: 419, from another site: 419), and signing in on the live app works (topic 14, measurements) |
| Session cookie (2 hours, `httponly`) on every page | Necessary once someone signs in, and on the sign-in page, where it protects the form that hands the sign-in to the server ("Mechanismen, die das LoginSystem vor Missbrauch schützen", DE4). Not necessary on a mere visit to e.g. `/privacy`, `/register` or the password-reset page, which send no form to the server (DE5) | **Open.** Laravel starts a session on every web page; avoiding it would need custom session handling. Named in the privacy notice: "The app sets it on every page, also before you sign in." |
| IndexedDB `firebase-heartbeat-database` (dates and SDK versions, no account data; measured on `/login`; the registration and password-reset pages load the same code). Firebase's code adds at most one entry a day (up to 30), sends the unsent entries to Google in the `X-Firebase-Client` header with the next sign-in, registration or reset request and then deletes them; the database and the date of the last sending stay (topic 14, installed SDK) | Telemetry of a third party, not needed for signing in; the exemption doesn't cover third-party storage the user didn't ask for (DE4) | **Open.** No documented way to switch it off was researched; replacing the Firebase SDK would be a larger change. Named in the privacy notice, including what Firebase sends to Google (`d9af874`, `627757d`, `a8fa9b2`) |

## EU AI Act

### Roles and scope

*Interpretation:* the app is an AI system: it "infers, from the input it receives, how to generate outputs such as … recommendations" (Art. 3(1), E13) and uses a general-purpose AI model (Claude) through its API. The student, who builds it and puts it into service under their own name, is its **provider** (Art. 3(3)); a university using it would be its **deployer** (Art. 3(4)). Anthropic, as the provider of the general-purpose model, has its own obligations (topic 4, E1).

*Interpretation:* the exclusion for research and development (Art. 2(8)) ends when a system is put into service, and "Testing in real world conditions shall not be covered by that exclusion." (E13) The live app is a course project with test accounts; this assessment treats it as if it were used on a real campus, which is what the PDF asks.

### Risk class

*Interpretation:* **not high-risk; minimal risk with transparency obligations.**

- **Not prohibited:** none of the practices of Art. 5 (manipulation, social scoring, biometric categorisation and the others listed in topic 4, E1) applies to suggesting a priority for a fault report.
- **Not high-risk under Annex I:** the app is not a safety component of a product covered by EU product legislation (Art. 6(1), E13).
- **Not high-risk under Annex III point 2** ("Critical infrastructure: AI systems intended to be used as safety components in the management and operation of critical digital infrastructure, road traffic, or in the supply of water, gas, heating or electricity.", E13):
  - A safety component must have the intended purpose "to prevent or mitigate risks to health and safety" (Art. 3(14) as amended, E13). Systems "solely used for non-safety related aspects of … service efficiency, automation" are no safety components (Art. 6(1a), E13). Ranking fault reports for the facility team serves service efficiency. Art. 6(1b) adds: "Notwithstanding paragraph 1a, AI systems the failure or malfunctioning of which would endanger health and safety shall qualify as safety components." (E13) *Interpretation:* a wrong suggestion doesn't endanger anyone by itself, because people stay in charge of safety: the form tells people with a dangerous fault to "get to safety and call 112" (Part C step 5a) and says it is not an emergency channel, and the facility team reads every report and sets the final priority.
  - The Commission's draft guidelines (not adopted, E18, E22) point the same way: "AI systems used for trouble tickets management" … "should not be considered to have a direct safety function" (an example for critical digital infrastructure); systems that are "merely supportive, informational, organisational" are excluded; an AI system is a safety component in critical infrastructure "only if used by an entity identified as a critical entity by a Member State under the CER Directive"; heating "includes the provision of district heating or district cooling" (E17).
  - The other Annex III areas (biometrics, education and vocational training, employment, essential services, law enforcement, migration, justice and democracy) don't fit a campus fault report form (Annex III points 1 and 3–8, E13).
- **A remaining risk the class doesn't capture:** a wrong "low" for a dangerous fault. Part D measured it (no high case got low; `evaluation.md`), and the app keeps a person in charge (final priority by the facility team, emergency notice on the form).

### Obligations and how the app meets them

| Obligation | Applies since | What the app does |
|---|---|---|
| **Art. 50(1):** people who "interact directly" with an AI system must be told so, "unless this is obvious" (E13). The guidelines count "a one-time exchange (e.g. single prompt followed with a single reply)" and name an "AI hotline for incidents, fraud or other reporting" (E16) | 2 August 2026 | Before the first click the form says "Let the AI suggest a priority, then keep it or choose another one. The AI's suggestion can be wrong"; since `d9af874` the suggestion box is headed "AI suggestion" (*interpretation:* this meets the "clear and distinguishable" information "at the latest at the time of the first interaction", Art. 50(5), E13) |
| **Art. 50(2):** providers of systems "generating synthetic … text content" mark the outputs "in a machine-readable format and detectable as artificially generated" (E13). The guidelines exclude "single words … data labels" and JSON (E16) | 2 August 2026 (Art. 111(4)'s transition for Art. 50(2) (to 2 December 2026) covers only systems placed on the market before 2 August 2026; this app went live in December 2026 (E13)) | *Interpretation:* the priority is a single word, the reason a one-sentence text; whether a short reason shown inside the app counts as "synthetic … text" is not stated (topic 14, gaps). Since `d9af874` the reason carries `data-ai-generated="true"` in the page on the form and on the report page. This is a simple marking; how text should be marked to be "effective, interoperable, robust and reliable" was not researched, so it is not claimed to meet that standard |
| **Art. 4:** providers and deployers "take measures to support the development of AI literacy of their staff and other persons dealing with the operation and use of AI systems on their behalf" (E13) | 2 February 2025 (E20) | In the app: the notices that the suggestion can be wrong, and the facility team's final decision. For real use, the facility team would need a short briefing on what the suggestion is and isn't (open); the Part D results (`evaluation.md`) are a basis for it |
| Art. 50(4) (deployers disclosing AI text "published with the purpose of informing the public") | — | Not applicable: the reasons are not published |
| High-risk obligations (Annex III) | 2 December 2027 (E13) | Not applicable (above) |

## Legal notice

Finding D2 of Part A also asked for a legal notice ("Impressum"). Two rules could require one:

- **§ 5 DDG** applies to "geschäftsmäßige, in der Regel gegen Entgelt angebotene digitale Dienste" (DE8). The government drafts explain "Entgelt" as requiring "eine wirtschaftliche Gegenleistung" and exclude offers "ohne den Hintergrund einer Wirtschaftstätigkeit" (DE12). *Interpretation:* the app is free and non-commercial, so § 5 DDG most likely doesn't apply.
- **§ 18(1) Medienstaatsvertrag** applies to providers of online offers "die nicht ausschließlich persönlichen oder familiären Zwecken dienen" and requires their name and address, "leicht erkennbar, unmittelbar erreichbar und ständig verfügbar" (DE14). Unlike a digital service under the DDG, a "Telemedium" does not have to be offered for payment (DE19). The state media authorities' guide: offers addressed to the public or "eine Teilöffentlichkeit (bspw. eine bestimmte Community)" need a "simple" legal notice even without commercial aims; the only exception is purely personal or family offers; the notice should in principle be reachable within two clicks and must not be only in areas for signed-in users (DE16). In Baden-Württemberg the LFK supervises it (DE17); a missing notice can be fined up to 50,000 euros (DE15), though providers are usually asked to fix it first (DE17). *Interpretation:* the app is publicly reachable and meant for a campus community, so § 18(1) most likely applies; student projects are not mentioned in any source.

**Done (`d9af874`, `627757d`):** a page "Legal notice (Impressum)" at `/legal-notice` shows the provider details from `PRIVACY_CONTROLLER`, the same setting as the privacy notice, and every page links to it in its footer, the error pages included, also before signing in. The page shows the details as they are set where the app is deployed. § 18(1) asks for "Name und Anschrift" (DE14); the state media authorities' guide reads this as the full surname, at least one first name written out, and an address where legal documents can be served (DE16). For this course project, the student kept the details set for the privacy notice (decision of 2026-12-08).
