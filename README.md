# CitOmni Demo App

Runnable reference app for the CitOmni framework, and the guide tree with the binding rules for the files of an app.

`citomni/demo-app` serves two purposes. As a guide tree, it says how each kind of file in an app is written. As an app, it has articles and a contact form of its own, and takes site notices from a provider package. The features run from Controllers and Commands through an Operation and a Policy to Repositories, with templates, texts, a schema and tests, so that a rule can be read next to tested code that follows it.

A developer or an AI assistant who writes an app starts at [The guide tree](#the-guide-tree). A developer who wants to see an app run starts at [Installation](#installation) and needs none of the guides.

---

## The guide tree

Every folder that holds a kind of file has a guide with the rules for that kind of file in an app. The tree mirrors an app, so the path of the file you are about to write is also the path of its guide. The code under `src/` is written the way production code is written, and is meant to be copied. Where the features of this app have no file of a kind, the guide shows a pattern with placeholder names.

A new app starts from [citomni/app-skeleton](https://github.com/citomni/app-skeleton) and follows the guides here. Code that several apps install with Composer is a provider package and follows the guide tree in [citomni/demo-provider](https://github.com/citomni/demo-provider). This app installs that package and shows the side of the host app.

### Guides

| Writing | Read |
|---|---|
| Any PHP file in `src/` | [`src/README.md`](src/README.md), then the guide of its folder |
| Controller | [`src/Http/Controller/`](src/Http/Controller/README.md), with admin and member variants |
| CLI command | [`src/Cli/Command/`](src/Cli/Command/README.md), with a test command variant |
| Operation | [`src/Operation/`](src/Operation/README.md) |
| Repository | [`src/Repository/`](src/Repository/README.md) |
| Service | [`src/Service/`](src/Service/README.md) |
| Support, Policy, State | [`src/Support/`](src/Support/README.md), [`src/Policy/`](src/Policy/README.md), [`src/State/`](src/State/README.md) |
| Util, Enum, Exception | [`src/Util/`](src/Util/README.md), [`src/Enum/`](src/Enum/README.md), [`src/Exception/`](src/Exception/README.md) |
| Constant, Contract | [`src/Constant/`](src/Constant/README.md), [`src/Contract/`](src/Contract/README.md) |
| Job handler | [`src/JobRunner/`](src/JobRunner/README.md), with token/push and trusted/pull jobs |
| Findability provider | [`src/Findability/`](src/Findability/README.md) |
| Template | [`templates/`](templates/README.md) |
| Language file | [`language/`](language/README.md) |
| Database schema | [`sql/`](sql/README.md) |
| Test suite | [`tests/`](tests/README.md) |
| Config files | [`config/CONFIGURATION.md`](config/CONFIGURATION.md) |
| `composer.json` | [`composer.json.guide.md`](composer.json.guide.md) |
| `README.md` in the root | [`README.md.guide.md`](README.md.guide.md) |

The guide for config files is written in [citomni/kernel](https://github.com/citomni/kernel/blob/main/install/scaffold/config/CONFIGURATION.md.stub), which gives every app the same file through `citomni/installer`. Change the text there: `composer citomni:sync` brings it here once the kernel is updated. Other apps leave the file out of Git, but this one commits it, because it is a guide here.

### Looking up a guide

1. Take the path of the file you will write, relative to its repository root.
2. Read the `README.md` of every folder from the top folder down to the file's folder. For `src/Service/Mailer.php` that is `src/README.md` and `src/Service/README.md`. A folder without a README adds no rules.
3. Variants are separate files, linked from the folder README.
4. When a guide links example files of this app, read them too. They are the pattern for a new file of that kind.
5. The guide of a file in the root is named after the file, such as `composer.json.guide.md` for `composer.json`. This README is no guide for the files in the repository.
6. A file in a provider package follows [citomni/demo-provider](https://github.com/citomni/demo-provider) instead. Its tree differs where packages differ: Controllers in `src/Controller/`, Commands in `src/Command/`, and wiring in the Registry instead of `config/`.

### Precedence

- The guides are binding for all code you write or change, also in an existing file. [New code and existing code](src/README.md#new-code-and-existing-code) says how much of an existing file a change aligns.
- When a guide and the framework source disagree, the source shows what happens today. Report the conflict so one of them gets fixed.

### For AI assistants

Give the assistant read access to this repository and add this to its instructions:

```text
Before writing or changing a CitOmni file, read the README.md guides for its path in citomni/demo-app, from the top folder down to the file's folder, in one batch (for src/Service/Mailer.php: src/README.md and src/Service/README.md). Config files: config/CONFIGURATION.md. A file in the root: the guide named after it, such as composer.json.guide.md for composer.json. A file in a provider package follows citomni/demo-provider instead. A missing guide adds no rules. When a guide links example files, read them too. The guides are binding for all code you write or change, also in an existing file. Never assume an existing contract, such as an API, a service, a cfg key, a route, a table or the template syntax: read it from its source, and stop and ask when it cannot be read. Never continue a style that deviates from the guides because the file already has it: align the whole method, constant or block that you change, and the rest of the file too, unless that would drown the change. Before delivery, check every changed file against its guides again, and say what still deviates. Report a conflict between a guide and the source instead of silently picking one.
```

---

## What this app is

The pages are in Danish by default, so each term that they show has the Danish word beside it.

An **article** (*artikel*) consists of a title of 1 to 200 characters, a body of plain text, which can be empty, and a status, which is `draft` or `published`. An article with the status `draft` is a **draft** (*kladde*). To **publish** (*udgive*) an article is to change its status from `draft` to `published` and to store the moment, provided that none of the [publishing rules](#publishing-rules) refuses it. Visitors see published articles only. To them, a draft and an article that does not exist are the same.

A **contact message** (*besked*) is what a visitor sends from the contact form: a name, an e-mail address and a text, within the [limits of the fields](#fields). The app stores it, and sends no mail.

A **site notice** (*driftsbesked*) is a short message above the header of every page, as [citomni/demo-provider](https://github.com/citomni/demo-provider#what-this-package-is) defines it. A page is an HTML answer in the layout of this app, so an error page is none, and neither are the HTML answers of citomni/http.

The app has two kinds of users and no accounts. A **visitor** uses the pages. An **editor** writes and publishes, and is whoever can run the commands of the app or, in dev, reach its draft page; [Security](#security) says what follows from that. Programs read the articles and the notices through the [HTTP API](#http-api).

An article is published from the command line or from a page. Both ways go through the same Operation, so they refuse the same articles for the same reasons.

---

## What this app provides

| Feature | Entry points | For |
|---|---|---|
| Published articles | `/` and `/article/{id}.html` | Visitors |
| The same articles as data | `/articles.json`, `/article/{id}.json` and `/article/{id}.txt`; see [HTTP API](#http-api) | Programs |
| Drafts | `article:create` and `article:publish`; in dev also `/drafts.html` and `POST /article/{id}/publish` | Editors |
| Contact form | `/contact.html`, with `POST /contact.json` and `/captcha.png` behind it | Visitors |
| Current site notices | The top of every page, and `/notices.json` | Visitors and programs |
| Management of site notices | `notice:schedule`, `notice:expire` and `notice:list`; in dev also `/notices/manage.html` | Editors |
| A file from outside `public/` | `/download-example.pdf` | Visitors |

`{id}` is a positive integer without leading zeros. `/`, `/articles.json` and `/drafts.html` list the 20 newest articles of their kind.

[`config/citomni_http_routes.php`](config/citomni_http_routes.php), [`config/citomni_http_routes.dev.php`](config/citomni_http_routes.dev.php) and [`config/citomni_cli_commands.php`](config/citomni_cli_commands.php) declare what the app adds. The routes and commands of the notices are those of [citomni/demo-provider](https://github.com/citomni/demo-provider#what-this-package-provides). citomni/http adds [routes below `/_system/`](https://github.com/citomni/http#built-in-system-routes) and the page `/legal/website-license`, and citomni/cli the commands [`app:info`, `cache:warm` and `cache:clear`](https://github.com/citomni/cli#built-in-commands).

The texts of the pages exist in Danish and English, and the app shows the Danish ones unless its [configuration](#configuration) says otherwise. The output of the commands is in English.

---

## What this app owns

- **Whether an article may be published.** `PublishingPolicy` holds the rules and the codes of the reasons.
- **Publishing an article once.** One guarded `UPDATE` publishes an article only while it is a draft. Of several calls for the same draft, at most one publishes it, and the others are refused.
- **Which contact messages are stored.** `SendContactMessage` decides, by the field rules in `ContactMessage` and the rate limit in cfg `security.bruteforce.contact`.
- **The tables `demo_articles` and `demo_contact_messages`**, with their schema and their migrations.
- **The layout of the pages**, those of citomni/demo-provider included. `templates/public/layout.html` has it, together with the styles.

---

## What this app does not own

- **What a site notice is, and whether it may be scheduled.** Both belong to citomni/demo-provider.
- **Counting the messages of a sender.** The `bruteForce` service of citomni/infrastructure keeps the counters. The app sets the limits, and says when a message counts.
- **CSRF tokens, sessions and captcha challenges.** They belong to citomni/http, and the picture of a captcha to citomni/image.
- **The front controller, `bin/citomni`, `tests/run.php` and the `.htaccess` files.** citomni/http, citomni/cli and citomni/kernel own them, citomni/installer writes them, and Git ignores them.
- **Running the SQL files.** The app creates no table. Whoever installs or deploys it imports the schemas and applies the migrations.
- **Logins and roles.** Nothing here has them. An app that needs them gets them from citomni/authenticate.

---

## Relationship to CitOmni packages

`config/providers.php` enables the Registries of citomni/infrastructure, citomni/image and citomni/demo-provider. citomni/http and citomni/cli carry the two modes and need no entry there.

| Package | Used for | Changed by the app |
|---|---|---|
| citomni/http | Routing, templates, responses, sessions, CSRF tokens, flash messages and the captcha challenge | The route `/`, which shows the articles instead of the welcome page of the package, and the cfg of each environment in `config/citomni_http_cfg.{ENV}.php` |
| citomni/cli | The commands | Nothing |
| citomni/infrastructure | The database, the texts, the secrets and the rate limit | The context `contact` of the rate limit, which the package does not have |
| citomni/image | The picture of the captcha | Nothing |
| citomni/demo-provider | The site notices | A lower number of notices, the management page in dev, and the template of that page |
| citomni/installer | Writing the files that the packages own into the app | A list of files to leave out, in `config/citomni_installer.php` |
| citomni/testing, in development only | The test runner, the test app and the test database | Nothing |

---

## Requirements

- PHP, its extensions and the packages, in the versions that `composer.json` requires. The packages require extensions of their own, and `composer install` stops and names each one that is missing.
- `ext-gd` built with FreeType, which draws the characters of the captcha
- Composer
- MySQL 8.0.16+ or MariaDB 10.6+. Older releases of MySQL parse the check constraints of the schema and ignore them.
- A web server that runs PHP: Apache with `mod_rewrite`, for which the scaffold has the `.htaccess` files, or another one that sends every path that is not a file in `public/` to `public/index.php`. CitOmni does not support the built-in server of PHP (`php -S`).

---

## Installation

1. Get the app, install its packages, and write the scaffold for development:

   ```bash
   git clone https://github.com/citomni/demo-app.git
   cd demo-app
   composer install
   composer citomni:install -- --environment=dev
   ```

   The scaffold is what the packages own and Git ignores, such as `public/index.php`, `bin/citomni` and the empty files for the secrets. No file that Git has is changed.

2. Create the database and its user, as an administrator of the server:

   ```sql
   CREATE DATABASE citomni CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'citomni'@'localhost' IDENTIFIED BY 'choose-a-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON citomni.* TO 'citomni'@'localhost';
   ```

   These names are the `db` baseline of citomni/infrastructure, so the config of the app does not set them. Where the names or the host differ, set them as [Configuration](#configuration) says.

3. Import the schemas of the app, of the rate limit and of the site notices:

   ```bash
   mysql -u root -p citomni < sql/citomni_demo-app.sql
   mysql -u root -p citomni < vendor/citomni/infrastructure/sql/citomni_bruteforce.sql
   mysql -u root -p citomni < vendor/citomni/demo-provider/sql/citomni_demo-provider.sql
   ```

   A database that has the tables already takes the migrations that it lacks instead, from `sql/migrations/` and from the `sql/migrations/` folder of each package, each folder in name order.

4. Put the password of the database user in `var/secrets/app.secret.dev.php`, in place of the commented line for `db.password`:

   ```php
   'db.password' => 'choose-a-password',
   ```

5. Let the web server write to `var/cache/`, `var/logs/` and `var/state/`. Nothing is needed when it runs as your own user. When it runs as a user of its own, such as `www-data`, both of you need write access, also to the files that the other one creates. On Linux, access control lists give it:

   ```bash
   setfacl -R -m u:www-data:rwX,u:$USER:rwX,d:u:www-data:rwX,d:u:$USER:rwX var/cache var/logs var/state
   ```

6. Serve the app from `public/`, and nothing above it. For Apache, with `demo-app.test` for the name of the app and `/path/to` for the folder that holds it:

   ```apache
   <VirtualHost *:80>
       ServerName demo-app.test
       DocumentRoot /path/to/demo-app/public
       <Directory /path/to/demo-app/public>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

   The name must lead to the web server, such as through a line in the `hosts` file of your computer.

---

## Quick start

Create a draft, publish it, and schedule a site notice:

```bash
php bin/citomni article:create "Hello CitOmni" --body="CitOmni keeps every layer explicit. This article was created from the command line and stays a draft until the publish command or the draft page publishes it."
php bin/citomni article:publish 1
php bin/citomni notice:schedule "Planned maintenance tonight 22-23." --level=warning
```

```text
Draft 1 created.
Article 1 published.
Notice 1 scheduled.
```

`http://demo-app.test/` shows the article in its list, under the notice. `/articles.json` has the same list for programs:

```bash
curl http://demo-app.test/articles.json
```

```text
{"ok":true,"result":[{"id":1,"title":"Hello CitOmni","published_at":"2026-12-30 22:58:04"}]}
```

The notice stays until you end it:

```bash
php bin/citomni notice:expire 1
```

---

## The article example

### Publishing rules

An article is refused when at least one of these rules applies, and stays as it is. The refusal lists the first two in this order when both apply:

| Code | Applies when |
|---|---|
| `not_draft` | The article is not a draft |
| `body_too_short` | The body has fewer words than cfg `articles.min_words_to_publish`. A word is a run of characters without white space. |
| `state_changed` | The article was a draft when the rules were checked, but no longer when it was to be published, such as when another call came first |

An article that does not exist is no refusal: The result says `not_found`.

### Commands

| Command | Exit code 0 | Exit code 1 | Exit code 2 |
|---|---|---|---|
| `article:create <title> [--body=<text>]` | The draft is stored, and its id printed | The title is empty or longer than 200 characters after `\trim()` | Invalid usage |
| `article:publish <id>` | This run published the article | The article is refused or does not exist | Invalid usage, an id below 1 included |

An uncaught exception, such as that of a failed database connection, ends a command with exit code 1 as well. `article:publish` takes `--json`, which separates the two: A refusal writes one JSON document to stdout, and an exception writes none.

### The draft page

In dev, `/drafts.html` lists the drafts. A draft that the rules allow has a button that publishes it, and any other draft has the reasons in its place. The answer to the button is a redirect back to the list, which then shows a message, so a reload publishes nothing again.

### Missing articles

`/article/{id}.html`, `.json` and `.txt` answer 404 when no published article has the id. A draft gets the same answer as an article that does not exist, so an address reveals no draft.

The JSON and the text answer have the format of their path, whatever the client asks for. The page leaves its answer to the error handler of citomni/http, which sends an error page, or JSON to a client that [asks for it](#failures).

### Files

| Part | Files |
|---|---|
| HTTP | `src/Http/Controller/ArticleController.php`, routed in `config/citomni_http_routes.php` and `config/citomni_http_routes.dev.php` |
| CLI | `src/Cli/Command/CreateArticleCommand.php` and `PublishArticleCommand.php`, registered in `config/citomni_cli_commands.php` |
| Workflow | `src/Operation/PublishArticle.php`, `src/Policy/PublishingPolicy.php` |
| Persistence | `src/Repository/ArticleRepository.php`, `sql/citomni_demo-app.sql` |
| Values and helpers | `src/Enum/ArticleStatus.php`, `src/Util/Words.php` |
| Presentation | `templates/public/`, `language/da/articles.php`, `language/en/articles.php` |
| Config | `articles` in `config/citomni_cfg.php` |
| Tests | `tests/article-controller/`, `tests/articles/`, `tests/words/`, `tests/Support/InterruptedDb.php` |

`PublishArticle` loads the article through `ArticleRepository`, asks `PublishingPolicy` for the reasons to refuse, and publishes with the guarded `UPDATE`. The command and the draft page call it and turn its result into output of their own: a line of text or JSON with an exit code, or a flash message with a redirect. Creating a draft is one `INSERT` without a decision before it, so `CreateArticleCommand` calls the Repository directly, and no Operation stands in between.

---

## The contact form

### Fields

Each field must be valid UTF-8, and its length counts in characters after `\trim()`:

| Field | Accepted |
|---|---|
| `name` | 1 to 100 characters |
| `email` | 1 to 254 characters, in a form that `FILTER_VALIDATE_EMAIL` of PHP accepts |
| `message` | 1 to 5000 characters |

### Sending a message

A script on `/contact.html` posts the fields to `/contact.json` and shows the answer. The checks run in this order, and the first one that fails decides the answer. A refusal stores nothing and is a problem document (RFC 9457):

| Check | Answer when it fails |
|---|---|
| The CSRF token of the form | 403 |
| The rate limit of the e-mail address and of the IP address | 429, with `Retry-After` in seconds |
| The fields | 422, with a reason per refused field in `invalid_params` |
| The captcha | 422, with the captcha in `invalid_params`, and the next challenge in `captcha` |

A message that passes every check is stored, and the answer is 201. The captcha comes last because each answer uses up its challenge: A visitor with a typing error in the address does not have to read a second picture as well.

### Files

| Part | Files |
|---|---|
| HTTP | `src/Http/Controller/ContactController.php`, routed in `config/citomni_http_routes.php` together with the captcha image of citomni/http |
| Workflow | `src/Operation/SendContactMessage.php` |
| Rules | `src/Util/ContactMessage.php` |
| Persistence | `src/Repository/ContactMessageRepository.php`, `sql/citomni_demo-app.sql` |
| Presentation | `templates/public/contact.html`, `language/da/contact.php`, `language/en/contact.php` |
| Config | `security.bruteforce.contact` in `config/citomni_cfg.php`, citomni/image in `config/providers.php` |
| Tests | `tests/contact/`, `tests/Support/BruteForceDouble.php` |

`SendContactMessage` checks the rate limit and the fields, which hold for every way to send a message. `ContactController` adds the CSRF token and the captcha, which only a form has. It asks `preflight()` before the captcha and stores with `execute()` after it, and `execute()` checks everything again.

---

## Site notices from a provider package

The package owns the feature, and this app adapts it without code of its own:

| Part | Files |
|---|---|
| Install | `citomni/demo-provider` in `composer.json`, its Registry in `config/providers.php`, its schema from `vendor/citomni/demo-provider/sql/` |
| Notices on every page | `templates/public/layout.html` includes `partials/notices.html@citomni/demo-provider` and styles its classes |
| Cfg override | `demo_provider.notices.max_visible` in `config/citomni_cfg.php` |
| Management page | Enabled in dev by `demo_provider.notices.management_enabled` in `config/citomni_http_cfg.dev.php`; shown in this app's layout by the route override of `/notices/manage.html` in `config/citomni_http_routes.php` and `templates/public/notices.html` |

The package ships a baseline for every cfg key of its own that it reads, so the app sets only the keys that differ. Its routes merge with those of the app, so the route override names only the template, and the Controller of the package stays.

---

## HTTP API

Four addresses answer programs. They take `GET` and `HEAD` and need no login, and each request reads the database, so a change shows in the next answer:

| Address | Answer with status 200 | Status 404 |
|---|---|---|
| `/articles.json` | The 20 newest published articles, the newest first, each with `id`, `title` and `published_at` | - |
| `/article/{id}.json` | One published article, with `id`, `title`, `body` and `published_at` | A problem document (RFC 9457) |
| `/article/{id}.txt` | The title, an empty line and the body, as plain text | A sentence in the language of the app |
| `/notices.json` | The current site notices, as [citomni/demo-provider](https://github.com/citomni/demo-provider#reading-the-current-notices) describes them | - |

A JSON answer with status 200 has the data in `result`, as a list or as one object:

```json
{"ok":true,"result":[{"id":1,"title":"Hello CitOmni","published_at":"2026-12-30 22:58:04"}]}
```

`published_at` is a local time without an offset, by the clock of the database session. That is the time zone of cfg `locale.timezone`, unless cfg `db.timezone` names another one.

`/contact.json` is no part of the API. It takes only a message with the CSRF token and the captcha of a form that the same session has loaded.

### Failures

The 404 in the table is the answer to an id without a published article. The error handler of citomni/http answers an address without a route, such as `/article/abc.json`, with 404, a method that the address does not take with 405 and an exception, such as that of a failed database connection, with 500. It sends JSON to a request with `application/json` or a `+json` type in `Accept`, or with `X-Requested-With: XMLHttpRequest`, and an HTML page to any other. So a program sends `Accept: application/json`, and reads the status before the body.

The app sends no CORS headers, so a browser keeps the answers from a script on another website.

---

## Configuration

| Key | File in `config/` | Effect |
|---|---|---|
| `articles.min_words_to_publish` | `citomni_cfg.php` | The fewest words that a published article can have. With 0, an empty body passes. |
| `articles.words_per_minute` | `citomni_cfg.php` | The reading speed behind the reading time of an article. With a value below 1, the page of every published article answers 500. |
| `security.bruteforce.contact` | `citomni_cfg.php` | How many messages one sender can store within how many minutes, and how long a sender who reaches the limit waits. With a value below 1, sending a message answers 500. |
| `demo_provider.notices.max_visible` | `citomni_cfg.php` | How many notices a page shows. With a value below 1, every page answers 500. |
| `locale.language` and `locale.icu_locale` | `citomni_cfg.php` | The language of the texts and the form of the dates: `da` and `da_DK`, or `en` and `en_GB` |
| `db` | `citomni_cfg.{ENV}.php` | The host, the user and the name of the database, where they differ from the baseline of citomni/infrastructure |
| `http.base_url` | `citomni_http_cfg.stage.php` and `citomni_http_cfg.prod.php` | The address of the app. Dev takes it from the request. |

The comments in the files have the unit of each value, and [`config/CONFIGURATION.md`](config/CONFIGURATION.md) the order in which the files merge. `db` stands in the file of the environment, because each environment has a database of its own.

The app reads one secret, `db.password`, from `var/secrets/app.secret.{ENV}.php`. Its config also shows in comments where the mailer of citomni/infrastructure is set up, although the app sends no mail.

Only dev has the draft page and the management page of the notices, and only dev shows the details of an error in the answer. It also compiles a template at every request.

---

## Deployment

The config has two environments for a server:

| Environment | Address |
|---|---|
| `stage` | `https://stagedemo.citomni.com` |
| `prod` | `https://demo.citomni.com` |

The table says where an environment belongs, and not whether it runs there, because no commit records that. Both need HTTPS: The cookies are for HTTPS alone, and the `.htaccess` files redirect every request with another scheme or host to the address in the table. A web server that does not read these files needs redirects of its own. An app made from a copy of this one sets its own addresses in `config/citomni_installer.php`, from which the scaffold gets them, and in `http.base_url`.

The steps below are for prod, in a checkout on the server, which needs Git and Composer besides the [requirements](#requirements). For stage, write `stage` in place of `prod`.

### First deployment

[Installation](#installation) holds for a server too, with four differences:

- The packages for development stay out, and the scaffold is that of prod:

  ```bash
  composer install --no-dev
  composer citomni:install -- --environment=prod
  ```

- The password goes in `var/secrets/app.secret.prod.php`.
- The web server serves the app at the address in the table, over HTTPS and, for the redirect, over HTTP.
- Last, `php bin/citomni cache:warm` compiles the cfg, the routes and the services. A change in `config/` or in a package then has no effect until the command runs again.

### Update

Settle two things while the app still runs:

- **The commit.** Choose one that you have tried on another machine, and get it with `git fetch`. On the server, `git diff HEAD` must show nothing but the line `classmap-authoritative` in `composer.json`, which citomni/installer has set to `true`.
- **The migrations.** They are in `sql/migrations/` of the app and of each package. The database decides which ones it lacks, and not the file names: Each difference between its tables and the schema files of the app and its packages at that commit must be one that a migration settles. A migration that changes rows alone makes no such difference, so keep a note of those that have run. The comment at the top of a migration says what it requires, and whether it goes before or after the code.

When a difference has no migration, or the order is not clear, find out why before you update. Then take these steps, and stop at the first one that fails:

1. Set `enabled` to `true` in `var/flags/maintenance.php`, and wait until a page answers 503. PHP can take some seconds to see a changed file, and with `opcache.validate_timestamps=0` it sees none until PHP-FPM or the web server is reloaded. Requests that are under way go on, and so do commands, so wait for them too.
2. Back up the whole database to a file that does not exist yet, and go on only when the command has ended without an error.
3. Apply the migrations that go before the code. The server does not have the files yet, so take them from the other machine.
4. Switch to the commit, and bring the packages and the scaffold along:

   ```bash
   git restore composer.json
   git switch --detach <commit>
   composer install --no-dev
   composer citomni:sync
   composer citomni:environment -- prod
   ```

   The first command takes back the change in `composer.json`, which can stop the second one. The last command makes it again.
5. Apply the migrations that go after the code, run `php bin/citomni cache:warm`, and set `enabled` back to `false`.

To go back, take the same steps with the earlier commit, and restore the backup in place of the migrations. Restore it into an empty database, because an import into the present one keeps the tables that a migration has added. Once visitors are back, the backup lacks what they have written since.

### Check

| Look at | The deployment works when |
|---|---|
| `git rev-parse HEAD` on the server | it gives the commit that you chose |
| `/_system/health` | it answers 200, with `"environment":"prod"` |
| `/` | it answers 200, which takes the database, a compiled template and write access to `var/` |
| `/drafts.html` | it answers 404, because only dev has the page |
| `http://` in place of `https://` | it answers 301 to the address in the table, or 302 on stage |

---

## Operation

The app has no scheduled command and no worker. Three things need someone to look after them:

- **Contact messages.** Nothing announces one, so somebody reads the table `demo_contact_messages`, and deletes what is no longer needed; see [Security](#security).
- **Errors.** The files in `var/logs/` have one JSON record per line. Start with `http_err_exception.jsonl` and `cli_err_exception.jsonl`; [Logging and render policy](https://github.com/citomni/http#logging-and-render-policy) in citomni/http has the other files of the pages, and the size at which a file is replaced.
- **Backup.** The database and `var/secrets/` exist nowhere else. The code comes from Git, the packages from Composer and the scaffold from the packages, and the app rebuilds `var/cache/` by itself. The sessions in `var/state/` are lost with the server, which costs a visitor an open form.

---

## Errors and exceptions

| Failure | How it shows |
|---|---|
| A rule refuses an article or a message | A result, as the sections above describe, never an exception |
| The database cannot be reached, or refuses a statement | The exception of the `db` service: status 500, or exit code 1 |
| A value in cfg is below the least that its code accepts | An exception that names the value, where [Configuration](#configuration) says so |

The app catches none of these exceptions, so they reach the error handler of the mode. `var/logs/http_err_exception.jsonl` and `var/logs/cli_err_exception.jsonl` record them.

Every page shows the site notices, so a page that has no other use for the database, such as `/contact.html`, answers 500 without it too. `/download-example.pdf` needs no database and keeps working.

Publishing is one `UPDATE`, so a failure leaves an article either published or as it was. Sending a message is not one step: The message is stored first and counted against the rate limit after that. When the counting fails, the visitor gets a 500 although the message is stored, and can send it a second time. The other order would count messages that were never stored, and refuse visitors who had sent nothing.

---

## Security

- **An editor is not identified.** The commands ask for no login, and neither do the pages in dev. So whoever reaches an app in dev can publish a draft, and can put a text of any content above every page. Run dev only where every client that reaches the app may do that, such as on your own computer. In stage and prod, both pages and the actions behind them answer 404.
- **Text is escaped where it is rendered, and not before.** The templates escape titles, bodies and notices. The JSON and text endpoints deliver them as they were typed, so a program that shows them on a page inserts them as text and never as HTML.
- **Contact messages are personal data.** The name, the address and the text are stored as they were typed, apart from white space at the ends, and nothing deletes them. An operator who has to delete a message does so in the table `demo_contact_messages`. The rate limit stores hashes of the e-mail address and the IP address. The logs in `var/logs/` hold IP addresses too: The error handler of citomni/http records the address and the user agent of each request that it answers, such as one for a page that does not exist, and `security.jsonl` those of a form with a rejected CSRF token, the address only when it is a public one. A refusal that the app answers itself, such as a refused field, or a missing article in the HTTP API, is not logged.
- **The rate limit slows a sender down and proves nothing.** The IP address counts only when it is a public one. The check and the count are separate steps, so several messages at the same moment can exceed the limit.
- **Diagnostic routes are public.** citomni/http answers `/_system/ping`, `/_system/health`, `/_system/version`, `/_system/time` and `/_system/clientip` to every client in every environment. An app removes one with `'/_system/version' => null` in `config/citomni_http_routes.php`.

---

## Limitations

- **An article cannot be changed, withdrawn or deleted.** What is published stays published, typing errors included.
- **The lists end after 20 articles.** Older published articles keep their address, but no page links to them. An older draft can still be published by its id from the command line.
- **The app shows contact messages to nobody.** It has no page and no command for them; [Operation](#operation) says where they are.
- **The contact form needs JavaScript.** Without it, the browser shows the JSON answer instead of a page.
- **The counters of the rate limit are kept.** The app never calls `prune()` of the `bruteForce` service, so the table keeps a row for each e-mail address and each public IP address that a message came from.
- **The language is that of the app.** A visitor cannot choose another one, and articles exist in the language that they were written in.

---

## Troubleshooting

| Symptom | Cause and remedy |
|---|---|
| Every page answers 500, but `/articles.json` works | Look for the error in `var/logs/http_err_exception.jsonl`. When it is not there, the web server cannot write to `var/`: The app can neither compile a template nor log that it cannot, and only the log of PHP or of the web server has a trace of it. See step 5 of [Installation](#installation). When the error names the table `demoprov_notices`, import the schema of citomni/demo-provider. |
| `DbConnectException` with `No such file or directory` | PHP looks for the socket of the database server in another place than the server has it. Set `db.socket` to the path that `SELECT @@socket` returns, or `db.host` to `127.0.0.1`. |
| No message from the contact form gets through, and `/contact.json` answers 500 | `var/logs/http_err_exception.jsonl` has the cause. In an app that was just installed, it is the table `bruteforce_counters`: Import the schema of citomni/infrastructure. |
| `Could not open input file`, for `bin/citomni` or `tests/run.php` | The scaffold is missing, because Git does not have it. Run `composer citomni:install -- --environment=dev`. |
| The browser ends at `https://demo.citomni.com` instead of your own address | The scaffold still has the address of this app. Change `PROD_ROOT_URL` in `config/citomni_installer.php` and `http.base_url` in `config/citomni_http_cfg.prod.php`, and run `composer citomni:sync` and `php bin/citomni cache:warm`. |
| `/drafts.html` answers 404 | The scaffold is that of stage or prod. `composer citomni:status` names the environment, and `composer citomni:environment -- dev` changes it. |
| A change in `config/` has no effect | The app runs on compiled caches. Run `php bin/citomni cache:warm` again, or `cache:clear` on a development machine; [Cache operations](https://github.com/citomni/cli#cache-operations) in citomni/cli has the reason. |

---

## Testing

```bash
composer test
```

The suites need the packages from `composer install`, with those for development, and the scaffold. The database suites also need a local MySQL or MariaDB server with the user `citomni_test`, which [the README of citomni/testing](https://github.com/citomni/testing#the-user-of-the-test-databases) says how to create, and the password of that user in `CITOMNI_TEST_PASSWORD`. They connect to `127.0.0.1:3306`, and each creates and drops a database of its own. [`tests/README.md`](tests/README.md) has the rules, and says what is skipped.

After the suites of the app, the command runs those of its CitOmni packages. `php tests/run.php app` leaves these out, and `php tests/run.php citomni/demo-provider` runs those of one package alone. A package that Composer installed from a release came without its suites: `composer test` lists it as such, and a run that names it fails. A package from a path repository has them.

---

## Coding & Documentation Conventions

The app follows the [CitOmni Coding & Documentation Conventions](https://github.com/citomni/docs/blob/main/contribute/CONVENTIONS.md) and [its own guide tree](#the-guide-tree). A reference app that does not would be instructive too, but only once.

---

## License

**CitOmni Demo App** is open source under the **MIT License**. See [LICENSE](LICENSE) and [NOTICE](NOTICE).

---

## Trademarks

"CitOmni" and the CitOmni logo are trademarks of **Lars Grove Mortensen**. [TRADEMARKS.md](TRADEMARKS.md) names the policy for their use.

---

## Author

Developed by Lars Grove Mortensen. Copyright (c) 2026-present Lars Grove Mortensen.

---

CitOmni - low overhead, high performance, ready for anything.
