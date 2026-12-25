# Faulty versions of the class

Two extra measurements for the analysis (Task 3, Part C), made on 2026-12-25 with the suites as measured before (Suite A and B: commit `380643f`; Suite A improved: `1b3324a`; Suite B improved: the state of the commit that added this file). They answer two questions that coverage and mutation score leave open:

1. **Does a suite notice when a whole rule of the specification is broken?** 18 faulty versions of `FirebaseTokenVerifier`, each breaking one rule of `specification.md`. Claude wrote the list from the specification and fixed it before any of them was run; all 18 are reported.
2. **Does a suite fail although the behaviour is unchanged?** One version in which only the texts of the 12 error messages differ (`reworded.diff`).

Numbers of failing tests. 0 means that the suite doesn't notice the fault.

| Rule | Faulty version | Diff | Suite A (74 tests) | Suite B (80) | Reference (25) | Suite A improved (78) | Suite B improved (87) |
|---|---|---|---|---|---|---|---|
| Checklist: `alg` is RS256 | takes the algorithm from the token's header | `alg-from-token` | 2 | 3 | 1 | 2 | 3 |
| Checklist: `kid` names a published key | ignores `kid` and tries every published key | `kid-ignored` | 3 | 2 | 2 | 3 | 2 |
| Checklist: `exp` in the future | accepts expired tokens | `exp-unchecked` | 2 | 2 | 1 | 2 | 2 |
| Checklist: `iat` in the past | accepts any `iat` | `iat-unchecked` | 4 | 2 | 2 | 4 | 2 |
| Checklist: `aud` is the project ID | doesn't check `aud` | `aud-unchecked` | 4 | 6 | 1 | 4 | 6 |
| Checklist: `iss` is Google's issuer for the project | doesn't check `iss` | `iss-unchecked` | 5 | 9 | 1 | 5 | 9 |
| Checklist: `iss` is Google's issuer for the project | checks only how `iss` begins | `iss-prefix-only` | 2 | 3 | 1 | 2 | 3 |
| Checklist: `sub` is a non-empty string | accepts any or no `sub` | `sub-unchecked` | 3 | 4 | 1 | 3 | 4 |
| Checklist: `auth_time` in the past | accepts any `auth_time` | `auth-time-future` | 2 | 2 | 1 | 2 | 2 |
| Checklist: signed by Google's key | reads the token without checking the signature | `signature-unchecked` | 13 | 16 | 6 | 13 | 16 |
| Checklist: refresh the keys after `max-age` | keeps the certificates forever | `max-age-ignored` | 4 | 3 | 1 | 5 | 4 |
| App rule 1: 60 seconds of leeway | allows no clock difference | `leeway-none` | 4 | 3 | 0 | 6 | 5 |
| App rule 1: 60 seconds of leeway | allows 10 minutes | `leeway-10-minutes` | 4 | 3 | 0 | 4 | 3 |
| App rule 2: an email address is required | accepts tokens without one | `email-optional` | 3 | 6 | 1 | 3 | 6 |
| App rule 3: verified only if exactly `true` | accepts any truthy value | `email-verified-truthy` | 2 | 3 | 1 | 2 | 3 |
| App rule 3: an unverified email alone doesn't reject | rejects unverified emails | `unverified-rejected` | 5 | 6 | 1 | 5 | 6 |
| Errors: no project ID is a RuntimeException | throws InvalidFirebaseToken | `project-id-wrong-exception` | 2 | 1 | 1 | 2 | 1 |
| Errors: unavailable keys are a RuntimeException | throws InvalidFirebaseToken | `keys-wrong-exception` | 13 | 5 | 3 | 13 | 8 |
| **Faults noticed (of 18)** | | | **18** | **18** | **16** | **18** | **18** |
| (none) | only message texts reworded | `reworded` | 52 | 0 | 0 | 52 | 0 |
| (none) | the class unchanged (control) | | 0 | 0 | 0 | 0 | 0 |

In every faulty version the suites' test with an ordinary valid token still passes, so none of the versions is simply broken.

## Repeat it

In `aufgabe-3/fault-reports/`, with one of the diffs: `git apply ../docs/experiment/results/rule-faults/<name>.diff`, then `php vendor/bin/phpunit -c tests/Experiment/phpunit.xml --testsuite SuiteB` (or `SuiteA`, `Reference`; for the original suites check out `380643f` first), then undo it with `git checkout app/Services/FirebaseTokenVerifier.php`. (The measurement loaded the faulty versions from a folder outside the repository instead, so the app's file was never changed.)
