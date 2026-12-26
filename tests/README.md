# tests/

Standalone PHP test suites, as defined by the CitOmni testing guide ([`contribute/testing-guide.md`](https://github.com/citomni/docs/blob/main/contribute/testing-guide.md) in citomni/docs). No PHPUnit and no test framework: each suite is a PHP script that runs in its own process.

## Layout

- `tests/run.php` runs every suite: first all `tests/*/run.php`, then all `tests/*/database.php`, each group in alphabetical order, then the suites of the installed packages, as [Package suites](#package-suites) describes. A new suite needs no registration. The file hands over to the [runner of citomni/testing](https://github.com/citomni/testing#runner), which the app installs with `composer require --dev citomni/testing`, and fails without it. citomni/kernel ships it as app scaffold, and citomni/installer writes it like the app's other package-managed files, so the app does not commit it. In prod, it is a stub that runs no suite.
- `tests/vendors.php`: optional, the vendors whose packages the runner covers, as [Package suites](#package-suites) describes. Not a suite.
- `tests/<suite>/run.php`: isolated checks, without a database.
- `tests/<suite>/database.php`: checks against a real MySQL or MariaDB server. A suite folder may hold both entry points.
- `tests/<suite>/README.md`: the commands, the expected totals and what the suite covers.
- Helpers of one suite, such as a worker process, sit in its folder. The runner starts only `run.php` and `database.php`.
- `tests/bootstrap.php`: the autoloader, the double of the kernel's `App` and the case runner that every suite requires. Not a suite.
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

- The script starts with the CLI guard and an error handler that throws `\ErrorException`. A database suite also calls `\mysqli_report(\MYSQLI_REPORT_ERROR | \MYSQLI_REPORT_STRICT)`. Then it requires `\dirname(__DIR__) . '/bootstrap.php'`.
- One `test('<name>', function (): void { ... })` per case, with `check()` and `throws()` inside, and `done()` as the last statement. A case name says what must hold, so the `PASS` line reads as a fact.
- Code under test runs unchanged, on the real classes of citomni/kernel: `Cfg`, `Arr`, `Mode` and the base classes. Never copy or replace one. A double drifts from the kernel, and a suite then passes for code that fails in the app.
- Only `App` has a double, because it needs a config directory and the Registry of a mode package. The double, `tests/Support/Kernel/App.php`, holds the cfg and the services that a case gives it. When code under test needs more of `App`, extend the double.
- Suites never load Composer's autoloader. The bootstrap loads `App\` from `src/`, `App\Tests\` from `tests/`, and `CitOmni\Kernel\` and `CitOmni\Infrastructure\` from `vendor/`. A package that is missing there fails the suite, so run `composer install` first.
- Never boot the app: use none of its `config/` files, its provider list or its environment layers. Build the app double with exactly the cfg a case reads.
- The one exception: an app file whose content is itself under test, such as the route table or a security policy, may be read. The suite uses only the part it tests and never prints it.
- A helper that merges cfg uses the kernel's `Arr::mergeAssocLastWins()`, as `TestDatabase::app()` does. `array_replace_recursive()` merges lists by index, where the kernel replaces them.
- `skip()` reports a check that did not run. The testing guide says [when a check is skipped](https://github.com/citomni/docs/blob/main/contribute/testing-guide.md#when-a-check-is-skipped); anything else that is missing fails the suite.
- Declare no named class in a suite script: it breaks PSR-4 for `App\Tests\`, and Composer warns about it on every install. Use an anonymous class, or a class of its own in `tests/Support/`.

## What to test where

- Utils: isolated, called directly.
- Policies, and argument guards that must fail before persistence: isolated, with an app double that has no `db` service, so any database access fails the case. When a layer below rejects the same input with the same exception, also check where it was thrown, or the case passes without the guard it is about.
- Time: pass the current time to a Policy and choose it in the case. Code that reads the clock itself gets times relative to now, and a timezone with daylight saving, so the conversions are exercised.
- Repositories and Operations: database suites with the real Db service, because the SQL and the schema are the contract.
- A race: deterministically, with a competing write at a known point, as the state_changed check in `articles/database.php` does. Real multi-process races are optional checks, run only with `CITOMNI_TEST_PARALLEL=1` and reported as `SKIP` otherwise.

## Database suites

- Connection: `root` on `127.0.0.1:3306` over TCP. The password comes only from `CITOMNI_TEST_PASSWORD`; unset means no password. Nothing of the connection comes from the app's configuration. Use a local development server; the suites create and drop databases.
- Each run uses one database of its own. `\App\Tests\Support\TestDatabase::create()` creates `citomni_demo_app_<suite>_test_<random>`; the suite selects it, imports `sql/citomni_demo-app.sql`, the current schema, and calls `TestDatabase::drop()` in `finally`, which drops only a database that `create()` named.
- `TestDatabase::app()` returns an app double with the real Db service on that database. Its db node is the `db` node of `\CitOmni\Infrastructure\Boot\Registry::CFG_COMMON` with the case's cfg and then the test server's settings merged on top, as an app's config overrides it. The password reaches it through an in-memory secrets double.
- Never put the password on a command line, in a file or in output. Worker processes inherit it through the environment.
- When the server is down, the suite fails; nothing is skipped.

## Rules

- A regression test must fail against the code without the fix it protects. Show that before you rely on it.
- Keep the expected totals in each suite README up to date, also those with `CITOMNI_TEST_PARALLEL=1`.
- The code conventions apply to tests: the license header, tabs, K&R braces, English comments.

## Examples

- [`words/run.php`](words/run.php): a Util, isolated.
- [`articles/run.php`](articles/run.php): a Policy and argument guards, isolated.
- [`articles/database.php`](articles/database.php): a Repository and an Operation on the real schema, the deterministic race and the optional multi-process check with [`articles/worker.php`](articles/worker.php).
- [`contact/run.php`](contact/run.php) and [`contact/database.php`](contact/database.php): a Util, a Repository guard, an Operation with a service double ([`Support/BruteForceDouble.php`](Support/BruteForceDouble.php)), and the column sizes behind the Util's limits.
