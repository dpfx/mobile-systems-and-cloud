# Measurements of the test suites

Results of the experiment (Task 3, Part C, decisions 8.7 and 8.8), measured on 2026-12-25 with the files of commit `380643f`. The analysis follows in `docs/experiment.md`.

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

## Files

Per suite (`suite-a/`, `suite-b/`, `reference/`): `phpunit.txt` (PHPUnit's output), `tests.txt` (every test with its result and number of assertions, from the JUnit log), `coverage.txt`, `infection-summary.txt` (counts) and `infection-survivors.txt` (every undetected mutant as a diff). The only change to the logs: absolute paths are shortened to paths in the app folder.

## Commands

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
