# composer.json

The `composer.json` of an app says which packages the app runs with, and which releases of them it accepts. A new app gets the file from [citomni/app-skeleton](https://github.com/citomni/app-skeleton). The `composer.json` of a provider package follows [citomni/demo-provider](https://github.com/citomni/demo-provider/blob/main/composer.json.guide.md) instead.

## Identity and autoloading

- `name` is `<organization>/<repository>`, `type` is `project`, and `license` matches `LICENSE`. An app that is not open source has `proprietary`.
- PSR-4 autoloading of `App\` from `src/`, and in `autoload-dev` of `App\Tests\` from `tests/`.

## Packages

- `require` holds PHP, the extensions that the app's own code uses, and the packages that the app needs, directly or through another required package: citomni/http, citomni/cli or both for its modes, every package whose Registry `config/providers.php` lists, and the libraries that its own code calls.
- citomni/installer is in `require` and not in `require-dev`, because it also writes the scaffold of a production checkout, where `composer install --no-dev` leaves `require-dev` out.
- `require-dev` holds what only development needs. citomni/testing is always there, because `tests/run.php` hands over to its runner.
- A constraint has a caret on the lowest release that has what the app uses, such as `^1.0.6.3`. `composer require` writes only the line of releases, such as `^1.0`, so correct it.
- `suggest` names no package that the app requires. The skeleton suggests citomni/http, citomni/cli and citomni/infrastructure, so remove the entry when you add the package.

## Settings and scripts

- `config` has `optimize-autoloader` and `sort-packages` set to `true`, and `classmap-authoritative` to `false`, which is the value for development. In a checkout for stage or prod, citomni/installer changes `classmap-authoritative` to `true`. Do not commit that change.
- `scripts` has the `citomni:*` scripts that [Composer scripts](https://github.com/citomni/installer#composer-scripts) in citomni/installer lists, and `test`, which runs `tests/run.php`. None of the `citomni:*` scripts that write files is wired into a Composer event, such as `post-update-cmd`.

## Releases and working copies

- `minimum-stability` is `stable` and `prefer-stable` is `true`, so Composer installs only releases, unless a constraint of the app admits something else.
- An app that is developed against working copies of its packages has them as path repositories in `repositories`. A path repository does not in itself call for another `minimum-stability`: What counts is the version of the working copy. A branch gives a development version, such as `dev-main`, unless `composer.json` of the package or `options.versions` of the repository states a version.
- `@dev` in a constraint, such as `^1.0@dev`, admits a development version of that one package. It works only in the `composer.json` of the app; Composer ignores it in that of a package.
- `minimum-stability` is `dev` only when the app gets a development version of a package that it does not require itself, such as citomni/authenticate through citomni/admin. `prefer-stable` stays `true`.
- With path repositories, `composer.lock` holds the paths of the working copies. `composer install` then fails on a machine that does not have them there.

## composer.lock

Commit `composer.lock`, so that every checkout installs the same versions, and commit it together with the change to `composer.json` that it follows.

`composer validate` ends with an error whenever the two do not match. `composer install` does not replace that check. It fails when the lock file lacks a package that `composer.json` requires, or has it in a version that the constraint does not allow. When the lock file is out of date but still meets every requirement, such as after a constraint was widened, it only warns, and installs the locked versions.

## Example

[`composer.json`](composer.json) of this app, which runs in both modes and installs releases only.
