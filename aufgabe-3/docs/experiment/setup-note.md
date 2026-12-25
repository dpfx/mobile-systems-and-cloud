# Test setup

The same note for every test suite of the experiment.

- The class under test is part of a Laravel 13 application (laravel/framework 13.48) on PHP 8.5. The application has PHPUnit 13.5.4 and firebase/php-jwt 7.3.1 installed; the PHP extensions `openssl` and `json` are available.
- Write PHPUnit test classes that extend `Tests\TestCase`. That is the application's base class for tests; it extends Laravel's `Illuminate\Foundation\Testing\TestCase`, so the application is booted for every test and Laravel's helpers and facades work, for example `config()`, `Cache` and `Http::fake()`.
- Use the namespace and the folder given in your task. File names end in `Test.php`, one test class per file.
- In the test environment the cache store is an in-memory array, which starts empty in every test. No database is needed.
- The tests must not reach the network: there is no network access when they run.
- You can't run the tests in this session.
