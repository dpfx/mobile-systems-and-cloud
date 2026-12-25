# Measurements of the test suites

Results of the experiment (Task 3, Part C, decisions 8.7 and 8.8), measured on 2026-12-25 with the files of commit `380643f`. The analysis is in [`docs/experiment.md`](../../experiment.md).

| | Suite A (source code only) | Suite B (specification only) | Reference (Task 2's tests) |
|---|---|---|---|
| As delivered | doesn't load, 0 tests run | doesn't load, 0 tests run | runs |
| Tests (test methods) | 74 (17) | 80 (35) | 25 (15) |
| Tests failing against the delivered code | 0 | 0 | 0 |
| Line coverage | 100.00 % (39/39) | 97.43 % (38/39) | 100.00 % (39/39) |
| Branch coverage | 100.00 % (53/53) | 96.22 % (51/53) | 98.11 % (52/53) |
| Mutants killed / survived / not covered (of 84) | 77 / 7 / 0 | 63 / 20 / 1 | 64 / 20 / 0 |
| Mutation score (MSI) | 91.67 % | 75.00 % | 76.19 % |
| Mutation Code Coverage | 100.00 % | 98.81 % | 100.00 % |
| Covered Code MSI | 91.67 % | 75.90 % | 76.19 % |

- "As delivered" is the raw output of the AI sessions (commits `bd2db78` and `c468abb`): both suites define a helper `json()` that clashes with Laravel's base test class (`as-delivered.txt`). All other rows were measured after that helper was renamed (commit `380643f`); no test's logic was changed.
- Tests are counted as PHPUnit does, one per data set. Coverage and mutants concern `app/Services/FirebaseTokenVerifier.php` only. No mutant ended in a timeout or an error.

## Suite B improved: the better suite

The task asks to improve the better suite until every surviving mutant is killed by an extra test or justified as irrelevant to the domain. By the numbers that was Suite A, and it was improved first (next section). After the measurements in `rule-faults/` the student chose Suite B instead: it notices the same 18 rule faults, and none of its tests fails when only message texts change, against 52 of Suite A's. The reasons are in [`docs/experiment.md`](../../experiment.md).

Four test methods (seven test cases) were added; no existing test was changed. The new tests passed in 20 of 20 repeated runs. They check behaviour and avoid exact texts and numbers that nothing requires.

| | Suite B | Suite B improved |
|---|---|---|
| Tests (test methods) | 80 (35) | 87 (39) |
| Line / branch coverage | 97.43 % / 96.22 % | 100.00 % / 100.00 % |
| Mutants killed / survived / not covered (of 84) | 63 / 20 / 1 | 70 / 14 / 0 |
| Mutation score (MSI) | 75.00 % | 83.33 % |
| Tests failing if only message texts change | 0 | 0 |

| Undetected mutants of Suite B (line in the class) | Number | Now | By which test, or why they may survive |
|---|---|---|---|
| 86, 89: `iat` or `auth_time` `>=` instead of `>` | 2 | killed | `test_accepts_a_time_exactly_60_seconds_in_the_future` (the specification says "up to 60 seconds in the future") |
| 112: only the first certificate from the cache is used | 1 | killed | `test_accepts_a_token_signed_with_another_listed_key_when_the_certificates_come_from_the_cache` |
| 132, 133, 134: the check of a malformed answer from Google is missing or weaker | 4 | killed | `test_throws_a_runtime_exception_for_a_malformed_certificate_list_and_recovers` |
| 69, 126: message texts | 9 | justified | The texts go only to the log, and no requirement fixes them. In one of the nine the `throw` in line 69 is missing; the next check then rejects the token anyway, only with another text. |
| 119: download timeout of 4 or 6 seconds instead of 5 | 2 | justified | A sign-in must not hang when Google doesn't answer, but nothing requires exactly 5 seconds. |
| 149: 299 or 301 seconds instead of 300 without `max-age` | 2 | justified | Nothing requires exactly 5 minutes. The behaviour is tested instead: `test_reuses_the_certificates_for_a_while_if_the_answer_has_no_max_age`. |
| 149: the conversion `(int)` of `max-age` removed | 1 | justified | The method returns `int`, so PHP converts the text to the same number. Only a `max-age` larger than PHP's largest integer would behave differently. |

## Suite A improved

The first choice: Suite A is ahead in line coverage, branch coverage and mutation score, so it was improved first. The choice was revised later (see above); the work stays documented. Three test methods (four test cases) were added; no existing test was changed. The new tests passed in 20 of 20 repeated runs.

| | Suite A | Suite A improved |
|---|---|---|
| Tests (test methods) | 74 (17) | 78 (20) |
| Line / branch coverage | 100.00 % / 100.00 % | 100.00 % / 100.00 % |
| Mutants killed / survived / not covered (of 84) | 77 / 7 / 0 | 81 / 3 / 0 |
| Mutation score (MSI) | 91.67 % | 96.43 % |

| Survivor of Suite A (line in the class) | Now | By which test, or why it may survive |
|---|---|---|
| 140: right after a download only the first certificate is returned | killed | `test_accepts_a_token_signed_with_the_second_published_key_right_after_the_download`. A real gap: the existing test for several keys checked the second one only when the certificates came from the cache. |
| 86: `iat` `>=` instead of `>` | killed | `test_accepts_a_time_exactly_60_seconds_in_the_future`, data set `iat` |
| 89: `auth_time` `>=` instead of `>` | killed | the same test, data set `auth_time` |
| 149: 301 instead of 300 seconds without `max-age` | killed | `test_downloads_the_certificates_again_after_exactly_5_minutes_without_max_age` |
| 119: download timeout of 4 seconds instead of 5 | justified | Irrelevant to the domain: a sign-in must not hang when Google doesn't answer. No requirement asks for exactly 5 seconds. A test for the exact number would only repeat it. |
| 119: download timeout of 6 seconds instead of 5 | justified | As above. |
| 149: the conversion `(int)` of `max-age` removed | justified | The method returns `int`, so PHP converts the text to the same number. Only a `max-age` larger than PHP's largest integer (about 9.2 · 10^18 seconds) would behave differently. |

## Files

Per suite (`suite-a/`, `suite-b/`, `reference/`, `suite-a-improved/`, `suite-b-improved/`): `phpunit.txt` (PHPUnit's output), `tests.txt` (every test with its result and number of assertions, from the JUnit log), `coverage.txt`, `infection-summary.txt` (counts) and `infection-survivors.txt` (every undetected mutant as a diff). The only change to the logs: absolute paths are shortened to paths in the app folder. `rule-faults/`: two extra measurements for the analysis, with faulty versions of the class.

## Commands

The repository now holds the improved suites. To repeat the measurement of the original ones, check out commit `380643f` first.

PHP 8.5.13, PHPUnit 13.5.4, Xdebug 3.5.3, PCOV, Infection 0.35.16 (the PHAR from its GitHub release, signature checked). Run in `aufgabe-3/fault-reports/`, with `S` = `SuiteA`, `SuiteB` or `Reference` and `OUT` = a folder for the logs (absolute path):

```bash
# Tests
php vendor/bin/phpunit -c tests/Experiment/phpunit.xml --testsuite "$S" --colors=never --log-junit "$OUT/junit.xml"

# Line and branch coverage (Xdebug instead of PCOV)
XDEBUG_MODE=coverage php -d zend_extension=xdebug.so -d pcov.enabled=0 vendor/bin/phpunit \
  -c tests/Experiment/phpunit.xml --testsuite "$S" --colors=never --path-coverage --coverage-text="$OUT/coverage.txt"

# Mutation score
cat > "$OUT/infection.json5" <<JSON
{
  "source": {"directories": ["$PWD/app"]},
  "timeout": 10, "threads": 4, "tmpDir": "$OUT/tmp",
  "logs": {"text": "$OUT/infection.log", "summary": "$OUT/summary.log", "json": "$OUT/infection-log.json"},
  "mutators": {"@default": true},
  "testFramework": "phpunit", "testFrameworkExtraArgs": "--testsuite=$S",
  "phpUnit": {"configDir": "$PWD/tests/Experiment", "customPath": "$PWD/vendor/bin/phpunit"}
}
JSON
php infection.phar --configuration="$OUT/infection.json5" --with-uncovered --no-interaction \
  "$PWD/app/Services/FirebaseTokenVerifier.php"
```
