# composer.json

The `composer.json` of an app says which packages the app runs with, and which releases of them it accepts. A new app gets the file from [citomni/app-skeleton](https://github.com/citomni/app-skeleton). The `composer.json` of a provider package follows [citomni/demo-provider](https://github.com/citomni/demo-provider/blob/main/composer.json.guide.md) instead.

## Identity and autoloading

- `name` is `<organization>/<repository>`, `type` is `project`, and `license` matches `LICENSE`. An app that is not open source has `proprietary`.
- PSR-4 autoloading of `App\` from `src/`, and in `autoload-dev` of `App\Tests\` from `tests/`.

## Packages

- `require` holds PHP, the extensions that the app's own code uses, and the packages that the app needs, directly or through another required package: citomni/http, citomni/cli or both for its modes, every package whose Registry `config/providers.php` lists, and the libraries that its own code calls.
- citomni/installer is in `require` and not in `require-dev`, because it also writes the scaffold of a production checkout, where `composer install --no-dev` leaves `require-dev` out.
- `require-dev` holds what only development needs. citomni/testing is always there, because `tests/run.php` hands over to its runner.
- The constraint of a package depends on how the app gets the package, as [Releases and working copies](#releases-and-working-copies) says.
- Nothing installs an app as a dependency, so `suggest` is there only when an optional feature of the app needs something that the app does not require, such as an extension.

## Settings and scripts

- `config` has `optimize-autoloader` and `sort-packages` set to `true`, and `classmap-authoritative` to `false`, which is the value for development. In a checkout for stage or prod, citomni/installer changes `classmap-authoritative` to `true`. Do not commit that change.
- `scripts` has the `citomni:*` scripts that [Composer scripts](https://github.com/citomni/installer#composer-scripts) in citomni/installer lists, and `test`, which runs `tests/run.php`. None of the `citomni:*` scripts that write files is wired into a Composer event, such as `post-update-cmd`.

## Releases and working copies

An app gets each of its packages in one of two ways:

- As a release, which Composer downloads. This app gets all its packages this way, and so does every app whose developers do not work on the packages too.
- As a working copy: a checkout of the package on the same machine, which Composer finds through a path repository. The app is linked to it, so a change in the package works in the app at once. The apps that CitOmni's own developers create with the CitOmni DevKit get the CitOmni packages this way.

| | All packages are releases, as in this app | Some packages are working copies, as in an app from the DevKit |
|---|---|---|
| Constraint of a release | A caret on the lowest release that has what the app uses, such as `^1.0.6.3` | The same |
| Constraint of a working copy | Does not occur | As `composer require` writes it, such as `^1.0@dev`; `^1.0` and `dev-main` do the same |
| `repositories` | No path repository | A path repository for each directory with working copies, with `options.symlink` set to `true` |
| `minimum-stability` | `stable` | `dev` |
| `prefer-stable` | `true` | `true` |

- **Constraint of a release:** `composer require` writes only the line of releases, such as `^1.0`, so correct it.
- **Constraint of a working copy:** The number after the caret makes no difference within the line of releases. A working copy on `main` has the version `dev-main`, and the branch alias in the `composer.json` of the package makes it count as `1.0.x-dev`, so `^1.0` and `^1.0.6.3` give the same working copy.
- **`repositories`:** The path repository says where Composer finds the package, and `symlink` says how the app gets it. `true` links to the directory, on Windows through a junction, and is what makes a change work in the app at once. `false` copies the package, so a change reaches the app only when Composer installs the package again. Without the option, Composer links if it can and copies otherwise. A Build of the DevKit has `false`, because it must contain its packages. The constraints work the same way with both.
- **`minimum-stability`:** `dev` is a deliberate choice for an app with working copies. A path repository does not call for it by itself; the development versions do, because `stable` refuses them. `@dev` in a constraint admits one package, and only in the `composer.json` of the app. With `stable`, an app would therefore have to require every working copy itself, also one that only comes with another package, as citomni/authenticate does with citomni/admin.
- **`prefer-stable`:** It is a preference and no guarantee, which is the price of `dev`. Composer solves the constraints of all packages together, and may then choose a beta of a package from another vendor, also when a release meets the app's own constraint, and even when releases alone would have solved it. With `stable`, it takes releases or stops.
- **A provider package is no app.** Others install it, and the packages that it requires, as releases, so its constraints count, also when its author only has working copies. An app with working copies never shows that such a constraint is too low. The [guide in citomni/demo-provider](https://github.com/citomni/demo-provider/blob/main/composer.json.guide.md) has the rule, without an exception, and the reason.

## composer.lock

Commit `composer.lock`, so that every clone of the app installs the same releases, and commit it together with the change to `composer.json` that it follows. It does not pin a working copy: It names a path and a commit, but Composer installs what is at the path at that time, whatever the commit, and fails on a machine that has nothing there.

`composer validate` ends with an error whenever the two do not match. `composer install` does not replace that check. It fails when the lock file lacks a package that `composer.json` requires, or has it in a version that the constraint does not allow. When the lock file is out of date but still meets every requirement, such as after a constraint was widened, it only warns, and installs the locked versions.

## Example

[`composer.json`](composer.json) of this app, which runs in both modes and installs releases only. citomni/kernel is in `require`, although the other CitOmni packages require it as well: The app's own code uses `Moment`, and no constraint of another package promises a release that has it.
