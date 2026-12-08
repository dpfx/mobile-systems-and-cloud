# Part E – Operation, costs and law

Part E answers the task's questions on costs, privacy and the EU AI Act (PDF page 9), plus storage in the browser and the legal notice. Source IDs (D1, E13, …) refer to [`docs/research.md`][e-research] (topic 14 was read on 2026-12-08). Statements marked *interpretation* are the student's reading of the sources, not something a source says about this app. Full record, including the student's decisions of 2026-12-08: [`docs/operations.md`][e-full].

## Costs

### Token usage of one request

The app records the `usage` field of every answer: input and output tokens are saved with the report and written to the log line "AI suggestion made".

| Measurement | Input tokens | Output tokens | Source |
|---|---|---|---|
| One suggestion in production, 2026-12-07 ("Water dripping from the ceiling"; the same report again on 2026-12-08 for screenshot 2 of Part C, with the same counts) | **613** | **66** | [`research.md`][e-research] topic 12, "Real AI calls" |
| Part D, 42 calls (min / median / max) | 554 / 598 / 879 | 53 / 64.5 / 96 | [`evaluation.md`][e-evaluation]; run [`2026-12-08T172722Z`][e-run] |

The output tokens include Claude's thinking (D13).

### Monthly cost

Prices: Claude Haiku 5.5, prompts up to 100,000 tokens: $0.10 per million input tokens and $0.50 per million output tokens (D12, read 2026-12-08). Assumptions: 50 users × 20 requests = 1,000 requests a day, 30 days.

| Case | Per request | Requests per month | Per month |
|---|---|---|---|
| Production request (613 / 66) | $0.0000943 | 30,000 | $2.83 |
| Part D median (598 / 64.5) | $0.0000921 | 30,000 | **$2.76** |
| Worst case (879 input, the longest test case, plus the whole output limit of 1,024 tokens) | $0.000600 | 30,000 | $18.00 |
| At the app's cap, median | $0.0000921 | 9,000 | $0.83 |
| At the app's cap, worst case | $0.000600 | 9,000 | $5.40 |

Assumption: 30 days a month. The worst case is not reached in practice: the longest answer in Part D used 96 of the 1,024 output tokens. But it is not a hard upper bound: the form allows a little more text than the longest test case, and text in other scripts or with emoji needs more tokens per character (estimate).

**The PDF's example exceeds the app's own limits:** 30 suggestions a day per person (enough for 20), but only 300 a day for all people together (`config/limits.php`), an upper bound for the AI's daily cost. Of the 1,000 requests a day, 700 would be refused; serving the example needs `ai_suggestions_per_day_total` raised to at least 1,000.

### Cloud costs

| Service | Free amount (Src) | Use at 50 users × 20 requests (estimate) |
|---|---|---|
| Cloud Run | 2 million requests and 180,000 vCPU-seconds per month (G1, G11) | Up to about 870,000 requests with the page views and their files; at 6.35 s per suggestion request (one production sample) at most about 190,500 vCPU-seconds: about 10,500 over the free amount, about $0.25 a month (G11); about 57,000 at the app's cap |
| Cloud Logging | First 50 GiB per project and month (G92) | Up to about 870,000 entries ≈ 1.1 GB: 5 requests and 3 page views per suggestion, each page view loading up to 8 files (measured); entries average 1,233 bytes (measured) |
| Artifact Registry | 0.5 GB storage (G18) | 224.0 MB after the Part E deploy |
| Secret Manager | 6 secret versions (G15) | 4, measured |
| Neon (database) | 100 CU-hours per project and month (N2) | Not measured; the compute scales to zero after 5 minutes without use |
| Firebase Authentication | "No-cost up to 50K MAUs" (listed under Identity Platform, F1) | 50 users |

*Interpretation:* at this load the cloud costs nothing or a few cents (Cloud Run's CPU, above); Neon's compute hours are the other value to watch.

### Cost risk of a key in the app

Our app keeps the key on the server; the browser never receives it. The prototype in the PDF had it in the app (variant V1 of Part B):

- **Anyone can take it:** "Anyone who uses a webpage can read a credential in that page’s code." (D6)
- **It works for everything,** any model, any input and output length: "Much like a credit card number, if someone obtains and uses your API key, they incur charges on your behalf." (D17)
- **Only the account's limits stop it:** rate limits per organisation and model class, a monthly spend cap per tier (Start $500, Build $1,000, Scale $200,000, none on Custom) or the organisation's own lower spend limit (D7); with prepaid credits, usage stops when the credits run out (D19).

**Example (Start tier, the lowest tier with published limits; not our account):** Claude Opus 5.5 allows 2,000,000 input and 400,000 output tokens per minute at Start (D7), at $4 and $20 per million (D12): 2 × $4 + 0.4 × $20 = **$16 a minute** (about $960 an hour); one minute costs as much as about 174,000 of our suggestions. The Start cap of $500 is used up after about 31 minutes, sooner with several model classes at once (each has its own limits); ramp limits may slow the start (D7, no numbers given). Then the API pauses until the next month (D7), so the app's real users lose the AI suggestion too.

**The chosen design (V2)** passes every suggestion through the app's limits (5 a minute and 30 a day per person, 300 a day for everyone, only for approved accounts; input at most 1,200 characters; `max_tokens` 1,024). This keeps the AI cost at about $5.40 a month in the worst case above (not a hard upper bound), however the browser is used.

## Privacy

### Which personal data reach Anthropic

Only when someone clicks "Suggest priority" does the app send the report's **title, location and description** (between `<report>` tags) to the Claude API (`PrioritySuggester::reportText()`). Not sent: the person's name, e-mail address, Firebase user ID, IP address or anything else about the account; the request comes from the server, so Anthropic sees the server's address. *Interpretation:* the three fields are free text and can contain personal data, e.g. a name ("Prof. X's office is cold"), a room that identifies one person, or a phone number. The app can't prevent that; it asks for invented data only (this is a course project) and tells people what is sent.

### Where they are processed

| Fact | Src |
|---|---|
| Inference "global" by default: "Inference may run in any available geography"; the only other value is "us" (1.1× the price). The app sets no `inference_geo`, so it uses "global" | D1, code |
| Data at rest: "Currently, `"us"` is the only available workspace geo." No EU option on any page read | D1 |
| Retention: deleted "within 30 days" (privacy center) or "not retained by default" (docs), a contradiction no page resolves; up to 2 years if flagged by the safety systems | D2, D3 |
| No training: "Retained data is never used for model training without your express permission." | D3 |
| Contract: the data processing addendum is part of the Commercial Terms; the customer is the controller, Anthropic the processor; transfers under the EU Standard Contractual Clauses (Modules Two and Three, Irish law); customers in the EEA contract with Anthropic Ireland | D4, D5 |

### Measures

::: evidence
| Measure | What | Where |
|---|---|---|
| Data minimisation | Only the three report fields, never account data | `PrioritySuggester::suggest()` takes only title, location and description; the controller passes only these three fields. Test (the message is only the report):<br>`the_report_is_sent_between_tags_that_its_text_cannot_close` |
| Only on request | No click, no transfer; the form works without the AI | Report form |
| Information before the transfer | The form says "Let the AI suggest a priority … The AI's suggestion can be wrong"; the privacy notice names Anthropic, the data sent, the USA and the legal basis | `create.blade.php`, `/privacy` |
| No report text in the AI's log lines | IDs and token counts, or the name of the failed check; database errors without the SQL's values, though the database's own message can still quote a row | `PrioritySuggester`; review R1 of Part D |
| Logs in the EU | Bucket in Belgium, 30 days | Part C; topic 12 |
| Rate limits and the AI switch | Limited transfers; the AI can be turned off without a deploy | Part C |
| A person decides | The facility team sets the final priority (no decision based solely on automated processing, Art. 22 GDPR) | Part C |
| Invented data only | As long as this is a course project | Notice on `/privacy` |
:::

**Open (finding D1):** a transfer impact assessment for the transfer to Anthropic (USA or "any geography") has not been made; whether Anthropic uses the EU–US Data Privacy Framework is not stated (D5), and its subprocessor list could not be read. For real use on a campus, the university's data protection officer would have to assess this before the AI is switched on. Restricting inference to "us" (D1) would not bring the processing to the EU.

### Storage in the browser (§ 25 TDDDG)

Not asked by the PDF, but part of the privacy notice: storing or reading information on the user's device (cookies and web storage, DE4) needs consent unless it is "unbedingt erforderlich" (strictly necessary) for a service the user explicitly requested (§ 25(2) No. 2 TDDDG, DE1).

| Storage (measured on the live app) | Assessment (*interpretation*) | Done |
|---|---|---|
| `XSRF-TOKEN` cookie on every page | Not needed: Laravel sets it for JavaScript clients, and this app has none | **Removed** ([`d9af874`][e-raw]); the CSRF check is unchanged (measured locally: without the hidden token or from another site, 419), and signing in on the live app works |
| Session cookie on every page | Necessary once someone signs in, and on the sign-in page (DE4); not on a mere page view (DE5) | **Open:** avoiding it would need custom session handling. Named in the privacy notice |
| IndexedDB<br>`firebase-heartbeat-database` (dates and SDK versions, no account data; sent to Google with the next sign-in, registration or reset request) | Telemetry of a third party, not needed for signing in; not covered by the exemption (DE4) | **Open:** no documented way to switch it off was researched. Named in the privacy notice ([`d9af874`][e-raw], [`627757d`][e-fix], [`a8fa9b2`][e-f2]) |

## EU AI Act

### Roles and scope

*Interpretation:* the app is an AI system: it "infers, from the input it receives, how to generate outputs such as … recommendations" (Art. 3(1), E13) and uses a general-purpose AI model (Claude) through its API. The student, who puts it into service under their own name, is its **provider** (Art. 3(3)); a university using it would be its **deployer** (Art. 3(4)); Anthropic has its own obligations as the provider of the general-purpose model (E1). The exclusion for research and development (Art. 2(8)) ends when a system is put into service; this assessment treats the app as if it were used on a real campus, as the PDF asks.

### Risk class

*Interpretation:* **not high-risk; minimal risk with transparency obligations.**

- **Not prohibited:** none of the practices of Art. 5 (E1) applies. **Not high-risk under Annex I:** the app is not a safety component of a product covered by EU product legislation (Art. 6(1), E13).
- **Not high-risk under Annex III point 2** (safety components in critical infrastructure, including "the supply of water, gas, heating or electricity", E13): systems "solely used for non-safety related aspects of … service efficiency, automation" are no safety components (Art. 6(1a)), but systems "the failure or malfunctioning of which would endanger health and safety" are (Art. 6(1b), E13). Ranking fault reports for the facility team serves service efficiency. *Interpretation:* a wrong suggestion doesn't endanger anyone by itself, because people stay in charge of safety: the form tells people with a dangerous fault to "get to safety and call 112", and the facility team reads every report and sets the final priority. The Commission's draft guidelines (not adopted, E18, E22) point the same way: "AI systems used for trouble tickets management" … "should not be considered to have a direct safety function" (an example for critical digital infrastructure, E17).
- **The other Annex III areas** (points 1 and 3–8, E13) don't fit a campus fault report form.
- **A remaining risk the class doesn't capture:** a wrong "low" for a dangerous fault. Part D measured it (no high case got low), and a person stays in charge.

### Obligations and how the app meets them

| Obligation | Applies since | What the app does |
|---|---|---|
| **Art. 50(1):** people who "interact directly" with an AI system must be told so, "unless this is obvious" (E13). The guidelines count "a one-time exchange (e.g. single prompt followed with a single reply)" (E16) | 2 August 2026 | Before the first click the form says "Let the AI suggest a priority, then keep it or choose another one. The AI's suggestion can be wrong"; since [`d9af874`][e-raw] the suggestion box is headed "AI suggestion" (*interpretation:* this meets the "clear and distinguishable" information "at the latest at the time of the first interaction", Art. 50(5), E13) |
| **Art. 50(2):** providers of systems "generating synthetic … text content" mark the outputs "in a machine-readable format and detectable as artificially generated" (E13). The guidelines exclude "single words … data labels" and JSON (E16) | 2 August 2026 | *Interpretation:* the priority is a single word, the reason a one-sentence text; whether such a reason counts as "synthetic … text" is not stated. Since [`d9af874`][e-raw] the reason carries<br>`data-ai-generated="true"`<br>on the form and on the report page: a simple marking, not claimed to be "effective, interoperable, robust and reliable" (not researched) |
| **Art. 4:** providers and deployers "take measures to support the development of AI literacy" (E13) | 2 February 2025 (E20) | The notices that the suggestion can be wrong; the facility team's final decision. For real use, the facility team would need a short briefing (open); the Part D results are a basis for it |
| Art. 50(4): deployers disclosing AI text "published with the purpose of informing the public" | — | Not applicable: the reasons are not published |
| High-risk obligations (Annex III) | 2 December 2027 (E13) | Not applicable (above) |

Art. 111(4)'s transition for Art. 50(2) (to 2 December 2026) covers only systems placed on the market before 2 August 2026; this app went live in December 2026 (E13).

## Legal notice

Finding D2 of Part A also asked for a legal notice ("Impressum"):

- **§ 5 DDG** applies to "geschäftsmäßige, in der Regel gegen Entgelt angebotene digitale Dienste" (DE8). *Interpretation:* the app is free and non-commercial, so § 5 DDG most likely doesn't apply.
- **§ 18(1) Medienstaatsvertrag** asks providers of online offers "die nicht ausschließlich persönlichen oder familiären Zwecken dienen" for name and address (DE14), also without payment (DE19). The state media authorities' guide includes offers for "eine Teilöffentlichkeit (bspw. eine bestimmte Community)" without commercial aims (DE16). *Interpretation:* the app is publicly reachable and meant for a campus community, so § 18(1) most likely applies; student projects are not mentioned in any source.

**Done ([`d9af874`][e-raw], [`627757d`][e-fix]):** a page "Legal notice (Impressum)" at `/legal-notice` shows the provider details from `PRIVACY_CONTROLLER`, the same setting as the privacy notice; every page links to it in its footer, the error pages included, also before signing in. The guide reads "Name und Anschrift" as the full surname, at least one first name written out, and an address where legal documents can be served (DE16); for this course project, the student kept the details set for the privacy notice (decision of 2026-12-08).

[e-full]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/operations.md
[e-research]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/research.md
[e-evaluation]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-2-submission/aufgabe-2/docs/evaluation.md
[e-run]: https://github.com/dpfx/mobile-systems-and-cloud/tree/aufgabe-2-submission/aufgabe-2/docs/evaluation/2026-12-08T172722Z
[e-raw]: https://github.com/dpfx/mobile-systems-and-cloud/commit/d9af874
[e-fix]: https://github.com/dpfx/mobile-systems-and-cloud/commit/627757d
[e-f2]: https://github.com/dpfx/mobile-systems-and-cloud/commit/a8fa9b2
