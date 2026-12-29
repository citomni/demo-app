# tests/

Standalone PHP test suites, as defined by the CitOmni testing guide ([`contribute/testing-guide.md`](https://github.com/citomni/docs/blob/main/contribute/testing-guide.md) in citomni/docs). No PHPUnit and no test framework: each suite is a PHP script that runs in its own process.

## Layout

- `tests/run.php` runs every suite: first all `tests/*/run.php`, then all `tests/*/database.php`, each group in alphabetical order, then the suites of the installed packages, as [Package suites](#package-suites) describes. A new suite needs no registration. The file hands over to the [runner of citomni/testing](https://github.com/citomni/testing#runner), which the app has in `require-dev`, and fails without it. citomni/kernel ships it as app scaffold, and citomni/installer writes it like the app's other package-managed files, so the app does not commit it. In prod, it is a stub that runs no suite.
- `tests/vendors.php`: optional, the vendors whose packages the runner covers, as [Package suites](#package-suites) describes. Not a suite.
- `tests/<suite>/run.php`: isolated checks, without a database.
- `tests/<suite>/database.php`: checks against a real MySQL or MariaDB server. A suite folder may hold both entry points.
- `tests/<suite>/README.md`: the commands, the expected totals and what the suite covers.
- Helpers of one suite, such as a worker process, sit in its folder. The runner starts only `run.php` and `database.php`.
- `tests/autoload.php` and `tests/Support/cases.php`: the class loading and the case runner that every suite requires. Not suites.
- `tests/bootstrap.php`: both of them and a double of the kernel's `App`, for the suites `articles`, `contact` and `words`, which are from before `TestApp`. Not a suite.
- `tests/Support/`: classes the suites share, PSR-4 under `App\Tests\Support\`. Not a suite.

## Run

```
php tests/run.php
composer test
php tests/run.php app
php tests/run.php citomni/demo-provider
php tests/words/run.php
```

The last line of every suite, and of the runner, holds the totals: `N passed, M failed`, with `, K skipped` when something was skipped, and from the runner also when nothing was. The exit code is 1 when a check fails. The runner also fails when no check ran.

## Package suites

After its own suites, the runner runs those of each installed package of the listed vendors, in alphabetical order, each suite under a `== <vendor>/<package> <suite>/<script>` heading. The listed vendor is `citomni`, unless `tests/vendors.php` returns its own list. An app that installs packages of another vendor whose suites follow the testing guide, such as its own, returns every vendor from that file, `citomni` included, as in `return ['acme', 'citomni'];`. citomni/installer writes `tests/run.php`, so the app keeps its list in a file of its own.

- Every suite gets `CITOMNI_TEST_VENDOR` with the app's `vendor/`, so a package's suites load the other packages from the app, at the versions the app installs. PHP resolves the app's link to a package from a path repository, so the package's suites learn the app's `vendor/` only from the variable.
- A package's suite that loads a package the app does not install skips itself, as [citomni/demo-provider](https://github.com/citomni/demo-provider/blob/main/tests/README.md#other-packages) describes. A skip is no failure; a failed check is.
- A package installed without suites, such as from a dist archive where `tests/` is `export-ignore`, is listed under `== packages without suites`. A package from a path repository keeps its `tests/`.
- Arguments choose what runs: `app` for the app's own suites, `<vendor>/<package>` for a package. A named package that is not installed, or has no suites, fails the run.
- `tests/vendors.php` is read only when the runner gets no arguments, so a named package runs whatever its vendor. A file that returns anything but a list of non-empty strings fails the run.

## Writing a suite

- The script starts with the CLI guard and an error handler that throws `\ErrorException`. A database suite also calls `\mysqli_report(\MYSQLI_REPORT_ERROR | \MYSQLI_REPORT_STRICT)`. Then it requires `\dirname(__DIR__) . '/autoload.php'` and `\dirname(__DIR__) . '/Support/cases.php'`.
- One `test('<name>', function (): void { ... })` per case, with `check()` and `throws()` inside, and `done()` as the last statement. A case name says what must hold, so the `PASS` line reads as a fact.
- Code under test runs unchanged, on the real classes of citomni/kernel: `App`, `Cfg`, `Arr`, `Mode` and the base classes. Never copy or replace one. A double drifts from the kernel, and a suite then passes for code that fails in the app.
- The real `App` comes from [`TestApp`](https://github.com/citomni/testing#testapp) of citomni/testing. The suite gives it the Registries of its providers, the cfg that differs from their baselines, and copies of the files of the app that it uses, as [`article-controller/database.php`](article-controller/database.php) does.
- The suites `articles`, `contact` and `words` are from before `TestApp`. They require `tests/bootstrap.php`, whose double of `App`, `tests/Support/Kernel/App.php`, holds exactly the cfg and the services that a case gives it. Give no new suite a double of `App`.
- Suites never load Composer's autoloader. `tests/autoload.php` loads `App\` from `src/`, `App\Tests\` from `tests/`, and the classes of the citomni packages that it lists from `vendor/`. A package that is missing there fails the suite, so run `composer install` first.
- Never boot the app itself: use none of its `config/` files, its provider list or its environment layers.
- The one exception: an app file whose content is itself under test, such as the route table or a security policy, may be read. The suite uses only the part it tests and never prints it.
- A helper that merges cfg uses the kernel's `Arr::mergeAssocLastWins()`, as `TestDatabase::app()` does. `array_replace_recursive()` merges lists by index, where the kernel replaces them.
- `skip()` reports a check that did not run. The testing guide says [when a check is skipped](https://github.com/citomni/docs/blob/main/contribute/testing-guide.md#when-a-check-is-skipped); anything else that is missing fails the suite.
- Declare no named class in a suite script: it breaks PSR-4 for `App\Tests\`, and Composer warns about it on every install. Use an anonymous class, or a class of its own in `tests/Support/`.

## What to test where

- Utils: isolated, called directly.
- Policies, and argument guards that must fail before persistence: isolated, with an app that has no database, so any access to one fails the case. When a layer below rejects the same input with the same exception, also check where it was thrown, or the case passes without the guard it is about.
- Time: pass the current time to a Policy and choose it in the case. Code that reads the clock itself gets times relative to now, and a timezone with daylight saving, so the conversions are exercised.
- Repositories and Operations: database suites with the real Db service, because the SQL and the schema are the contract.
- Controllers: over HTTP, in a web server that `TestApp` starts, with the status, the format and the content of each answer, as `article-controller/database.php` does.
- A race: deterministically, with a competing write at a known point, as the state_changed check in `articles/database.php` does. Real multi-process races are optional checks, run only with `CITOMNI_TEST_PARALLEL=1` and reported as `SKIP` otherwise.

## Database suites

- Connection: `127.0.0.1:3306` over TCP. The password comes only from `CITOMNI_TEST_PASSWORD`; unset means no password. Nothing of the connection comes from the app's configuration. Use a local development server; the suites create and drop databases.
- Each run uses one database of its own. [`TestDatabase`](https://github.com/citomni/testing#testdatabase) of citomni/testing creates `citomni_test_<name>_<random>` as `citomni_test`, a [user](https://github.com/citomni/testing#the-user-of-the-test-databases) whose rights end at such databases, and drops it when the suite ends. The suite imports `sql/citomni_demo-app.sql`, the current schema, and gives the database to its `TestApp`.
- The suites `articles` and `contact` are from before that class and connect as `root` with the same password. `\App\Tests\Support\TestDatabase::create()` creates `citomni_demo_app_<suite>_test_<random>`; the suite selects it, imports the schema, and calls `TestDatabase::drop()` in `finally`, which drops only a database that `create()` named.
- Its `app()` returns an app double with the real Db service on that database. Its db node is the `db` node of `\CitOmni\Infrastructure\Boot\Registry::CFG_COMMON` with the case's cfg and then the test server's settings merged on top, as an app's config overrides it. The password reaches it through an in-memory secrets double.
- Never put the password on a command line, in a file or in output. Worker processes inherit it through the environment.
- When the server is down, the suite fails; nothing is skipped.

## Rules

- A regression test must fail against the code without the fix it protects. Show that before you rely on it.
- Keep the expected totals in each suite README up to date, also those with `CITOMNI_TEST_PARALLEL=1`.
- The code conventions apply to tests: the license header, tabs, K&R braces, English comments.

## Examples

- [`article-controller/database.php`](article-controller/database.php): a Controller over HTTP, on the real `App` with a database: the status, the format and the content of every answer.
- [`words/run.php`](words/run.php): a Util, isolated.
- [`articles/run.php`](articles/run.php): a Policy and argument guards, isolated.
- [`articles/database.php`](articles/database.php): a Repository and an Operation on the real schema, the deterministic race and the optional multi-process check with [`articles/worker.php`](articles/worker.php).
- [`contact/run.php`](contact/run.php) and [`contact/database.php`](contact/database.php): a Util, a Repository guard, an Operation with a service double ([`Support/BruteForceDouble.php`](Support/BruteForceDouble.php)), and the column sizes behind the Util's limits.
