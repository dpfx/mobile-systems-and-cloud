# Part C – Experiment: are AI-generated tests any good?

Condensed from [`docs/experiment.md`][c-full], the full record of Part C. Facts from official sources are in [`research.md`][c-research] (IDs in brackets, e.g. [PT8]). Statements marked *Interpretation* are our reading of the results, not a measurement.

## Result in short

1. **Neither AI suite ran as delivered.** Both defined a helper method whose name clashes with Laravel's base test class. Renaming that helper was enough.
2. **Neither suite found a bug.** After the repair, no test of either suite fails against the delivered code.
3. **Suite A (source code only) has the higher mutation score, 91.67 % against 75.00 %.** Of the 15 mutants only Suite A detects, 14 change details the specification doesn't mention.
4. **At the level of whole rules both suites are equally good:** each notices all 18 faulty versions of the class that break one rule of the specification.
5. **Suite A depends much more on the code's wording:** if only the texts of the error messages change, 52 of its 74 tests fail, and none of Suite B's.
6. **We consider Suite B the better suite, although its score is lower,** and improved it: from 63 to 70 detected mutants of 84 (83.33 %). The remaining 14 are justified.

## Setup

**The class under test** is `FirebaseTokenVerifier` (decision 8a), which checks the Firebase ID token after a sign-in. A mistake there would let someone in with a forged or expired token. It is small (39 executable lines) and has an official specification that doesn't depend on our code: Firebase's checklist for verifying ID tokens.

| | Suite A | Suite B |
|---|---|---|
| Knows | the source code of the class and the two classes it uses | the specification: Firebase's checklist, the public interface, the app's own rules |
| Input | three PHP files and [`setup-note.md`][c-setup-note] | [`specification.md`][c-specification] and the same setup note |
| Prompt and run | [`suite-a-prompt.md`][c-prompt-a], [`runs/suite-a.md`][c-run-a] | [`suite-b-prompt.md`][c-prompt-b], the same apart from the input and the suite's name; [`runs/suite-b.md`][c-run-b] |

- **Same conditions:** two new headless Claude Code sessions with the same model (Opus 5.5), version and command. They could only read and write files: no shell, no web access, no other tools.
- **Isolation:** the record of each run lists every file it touched. Suite B read only its two input files. A test beforehand showed that such a session is refused when it reads a file outside its folder.
- **Order:** inputs, raw output, formatting, repair and measurements are separate commits, so the raw state of both suites is in the history (`bd2db78`, `c468abb`).
- **Reference:** Task 2's 15 existing test methods for the class are measured with the same settings. They are not part of the comparison, as they were written with both the code and the checklist in view and improved in a review.

## Results

Measured with PHPUnit 13.5.4, Xdebug 3.5.3 and Infection 0.35.16. Commands, logs and all undetected mutants: [`results/README.md`][c-results].

| | Suite A (source code) | Suite B (specification) | Reference (Task 2) |
|---|---|---|---|
| As delivered | doesn't load | doesn't load | runs |
| Tests (test methods) | 74 (17) | 80 (35) | 25 (15) |
| Tests failing against the delivered code | 0 | 0 | 0 |
| Line coverage | 100.00 % | 97.43 % | 100.00 % |
| Branch coverage | 100.00 % | 96.22 % | 98.11 % |
| Mutation score (MSI) | 91.67 % | 75.00 % | 76.19 % |
| Rule faults noticed (of 18) | 18 | 18 | 16 |
| Tests failing if only message texts change | 52 | 0 | 0 |

The last two rows are extra measurements, described in [`results/rule-faults/`][c-rule-faults]: 18 faulty versions of the class, each breaking one rule of the specification, and one version in which only the error messages are worded differently. The list of faults was fixed before the first run, and all of them are reported.

**As delivered, nothing ran.** Both sessions wrote a private static helper `json()`. Laravel's base test class has a public method of the same name, so PHP stops while loading the file ([`as-delivered.txt`][c-as-delivered]). Our setup contributed to this: the setup note told both sessions to use that base class, but they could neither read it nor run their tests. The repair renamed the helper in both suites (`380643f`) and changed no test. All rows except the first describe the repaired suites.

## Analysis

### Does either suite find bugs in the delivered code?

No. All 74 and all 80 tests pass, so there was nothing to fix in the class.

*Interpretation:* the two results don't mean the same. Suite A was derived from the code, so it describes what the code does. If the code had a mistake, a test written from it would probably expect that mistake. Suite B didn't know the code. That its 80 tests pass is evidence that the class follows Firebase's checklist and the app's rules. The class had also been reviewed in Task 2 and had 15 test methods, so few bugs were to be expected.

### Why do the suites differ?

They differ in what they could know:

- **15 mutants are detected only by Suite A.** 14 of them change things the specification leaves out on purpose: the texts of error messages, the check of a malformed answer from Google, and the 5 minutes for which the certificates are kept if Google names no time. Suite B couldn't know these. The 15th is a real gap of Suite B: with several certificates in the cache, only the first one is used, and no test notices.
- **One mutant is detected only by Suite B:** right after the download, only the first certificate is used. Suite A tested its second key only when the certificates came from the cache.
- **Suite B covers less** for the same reason: the one line it misses is the error for a malformed answer from Google, and one of the branches it misses is the 5-minute rule.
- **Suite A checks exact message texts.** That kills the mutants that change a text, but it also makes 52 of its 74 tests fail when someone only rewords the messages.

*Interpretation:* Suite A's lead in the mutation score mostly shows that it knew the code, not that it protects the sign-in better. For the rules that matter both suites are equally good. After a rewording, Suite A raises 52 false alarms.

### What do coverage and mutation score say, and what not?

**Coverage** says which code was executed while the tests ran [PT8]. So it shows what is certainly *not* tested, like the line Suite B misses. It doesn't say whether a test would notice a mistake:

- The reference covers every line, yet 20 of 84 mutants survive it.
- Suite A covers every line and every branch, yet it wouldn't have noticed a mistake that lets only the first certificate work right after a download.

**The mutation score** says how many small changes to the code make a test fail. It measures whether the tests check something, which coverage can't. But:

- **It counts every mutant the same.** A changed message text weighs as much as a missing check of the signature.
- **It knows only small changes at certain places.** Infection generated no mutant for the constant with the 60 seconds of clock leeway. The reference has a slightly higher score than Suite B (76.19 % against 75.00 %), but it doesn't notice when the leeway is missing or ten minutes long. Suite B does.
- **It says nothing about missing requirements or wrong expectations.** Mutants are made from the code as it is. If the code and its tests share a misunderstanding, the score stays high.
- **A higher score isn't automatically better.** Tests for exact message texts or for a timeout of exactly 5 seconds raise it, but tie the suite to details nobody asked for. After both suites were improved, the more fragile one still has the higher score (96.43 % against 83.33 %).

*Interpretation:* both numbers are useful for finding gaps, less so as a grade. The list of surviving mutants was worth more than the percentage: in both suites it led to a case where a second key wasn't tested.

### Are AI-generated tests any good?

*Interpretation, for this one class:* yes, with a check by a person. Both suites test the security rules thoroughly, including forgeries such as an unsigned token or one signed with the public certificate as the secret. But neither ran without a repair, and Suite A contains many checks a reviewer might not want to keep. For new code we would generate tests from the specification, because only those can contradict the code, and then use the surviving mutants to look for gaps.

## The better suite and its improvement

### Which suite is the better one?

The task leaves the yardstick open. We first chose Suite A by the numbers: it is ahead in line coverage, branch coverage and mutation score. The student then questioned the choice, because Suite A tests for texts that can change at any time, and changed it to **Suite B**:

- **It protects the rules just as well.** Both suites notice all 18 rule faults.
- **It fails only for a reason.** After a rewording of the messages, 52 of Suite A's 74 tests fail and none of Suite B's. The texts go only to the log; users see other, fixed messages. A suite that raises false alarms gets ignored or adapted without a closer look (*interpretation*).
- **It can contradict the code,** because it was written without knowing it.

What Suite A did better was to test behaviour the specification doesn't mention, such as a malformed answer from Google. New tests for Suite B close these gaps. (Suite A had been improved first, to 81 of 84 detected mutants, 96.43 %, commit `1b3324a`; that work stays documented in the full record.)

### Suite B improved

Four test methods (seven test cases) were added, and no existing test was changed. They check behaviour and avoid exact texts and numbers that nothing requires.

| | Before | After |
|---|---|---|
| Tests (test methods) | 80 (35) | 87 (39) |
| Line / branch coverage | 97.43 % / 96.22 % | 100.00 % / 100.00 % |
| Mutants detected (of 84) | 63 | 70 |
| Mutation score (MSI) | 75.00 % | 83.33 % |

| Undetected mutants | Number | Decision |
|---|---|---|
| Only the first certificate from the cache is used | 1 | Killed by a new test. The class is correct here, but the suite wouldn't have noticed if it weren't; sign-ins would then fail for tokens signed with another of Google's keys. |
| `iat` or `auth_time` exactly 60 seconds in the future | 2 | Killed by a new test |
| The check of a malformed answer from Google is missing or weaker | 4 | Killed by a new test: the sign-in fails with the right kind of error, and the next one works again |
| Message texts | 9 | Irrelevant to the domain: they go only to the log, and no requirement fixes them |
| Download timeout of 4 or 6 seconds instead of 5 | 2 | Irrelevant: a sign-in must not hang, but nothing requires exactly 5 seconds |
| 299 or 301 seconds instead of 300 without `max-age` | 2 | Irrelevant: nothing requires exactly 5 minutes. That the certificates are kept for a while and then downloaded again has a test now. |
| Conversion of `max-age` to a number removed | 1 | Irrelevant: the method returns a whole number, so PHP converts it anyway |

Every surviving mutant is therefore killed or justified, as the task asks. The improved suite now also runs in CI, next to Task 2's tests of the class (decision 8.12). Those miss the two faults in the 60 seconds of leeway, so CI would not have noticed them before.

## Limits

- **One run per suite.** Another run with the same prompt would give other tests; two runs say nothing about how often errors like the helper's name occur.
- **One small class.** The results don't have to hold for code with a database, a user interface or a vague specification.
- **The same model everywhere.** Claude Opus 5.5 also wrote the class in Task 2. If the model misunderstands something, it may do so in the class and in the tests.
- **The sessions couldn't run their tests.** That kept the conditions equal, but it isn't how AI tools are normally used.
- **The specification was drafted by the AI of the main session,** which knew the code. The student checked it for leaks, and every rule names its origin.
- **The rule faults were also chosen by the AI,** from the specification. A different list could give different numbers.
- **The choice of the better suite was made after the results were known,** and Suite B's advantage in fragility rests on one kind of change, the wording of messages.

[c-full]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment.md
[c-research]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/research.md
[c-setup-note]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/setup-note.md
[c-specification]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/specification.md
[c-prompt-a]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/suite-a-prompt.md
[c-prompt-b]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/suite-b-prompt.md
[c-run-a]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/runs/suite-a.md
[c-run-b]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/runs/suite-b.md
[c-results]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/results/README.md
[c-rule-faults]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/results/rule-faults/README.md
[c-as-delivered]: https://github.com/dpfx/mobile-systems-and-cloud/blob/aufgabe-3-submission/aufgabe-3/docs/experiment/results/as-delivered.txt
