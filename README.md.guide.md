# README.md

The README in the root of an app is the manual of the app: what the app does and for whom, and how it is installed, used, configured, operated and tested. One text serves three readers: the developer who sets the app up on a new machine, the developer who changes or operates it after years without it, and the AI session that knows nothing about the app but this file.

[Documentation](https://github.com/citomni/docs/blob/main/contribute/CONVENTIONS.md#documentation) in the CitOmni conventions has the rules for every technical document, those for code examples, links and typography included. This guide adds the rules for the root README of an app. The README of a test suite follows [`tests/README.md`](tests/README.md), and that of a provider package [its own guide](https://github.com/citomni/demo-provider/blob/main/README.md.guide.md) in citomni/demo-provider.

## The standard

Write at the level of a PhD in computer science. The level lies in the method and in the exactness of the language: A reader with that training meets no undefined term, no claim without a ground, and no conclusion that does not follow. It does not lie in the vocabulary. Where a plain word is as exact as a learned one, use the plain word.

### Claims

- **Ground every statement.** Its ground is the source, a test, a run of the example, or a published standard cited by its identifier, such as RFC 9110. Consult the ground for the statement at hand; memory is not one. What only the people who operate the app know, such as the schedule on a server, is asked for and never guessed. Leave out what you could not check, and say so in the delivery.
- **Write what an observation could refute.** No observation contradicts "robust", "user-friendly" or "designed for auditability". Name the mechanism behind the word, such as "a booked entry is never updated; a correction is an entry of its own", or give a measurement with its workload and environment, as [Measuring changes](https://github.com/citomni/docs/blob/main/contribute/CONVENTIONS.md#measuring-changes) requires. A measurement speaks for the case that was measured. A conclusion beyond it needs the mechanism as its ground, and further measurements where the mechanism could give way, such as where a query optimizer chooses another plan.
- **Quantify exactly.** "Never", "always", "every" and "only" speak of all cases. Use them where the code or the schema enforces the statement, and name the exception where there is one.
- **Say whether a list is complete.** "Such as" marks a selection; a list without it is read as complete. "Typically", "usually" and "where relevant" hide a condition: State the condition.
- **Keep four kinds of statement apart**, because the reader acts differently on each:
    - A precondition is what the user, the operator or a calling system must ensure. Say what happens when it does not hold.
    - A guarantee is what the app ensures in return. Say how far it reaches: which failures, concurrent requests and interruptions it covers.
    - A limitation is what the app does not do, although a reader could expect it.
    - A rationale is why something is so. Give it where a reader would expect another solution, and say what speaks against that solution.
- **Describe failure as carefully as success.** For each failure that a user or an operator can meet, say how it shows and what it leaves changed.
- **Express cost in what it depends on**, such as queries per page or minutes per thousand rows of an import, and name the input that it grows with.

### Terms

- Define the terms of the app's domain in What this app is, before another section uses them. A definition decides every case: "A message is stored when it is valid" leaves open what a valid message is; a definition of the fields and their limits does not.
- Use one term for one concept, and use it every time. A synonym makes the reader look for a difference that is not there.
- The README is in English, also when the app is not. When the app shows a term in another language, its definition gives both words, because the reader meets the other one on the pages, in the texts and from the users.
- Use the terms of the framework, such as provider, service, cfg and route, as citomni/docs does, and do not define them again. Write an identifier as the code does, in backticks.

### Time

- Describe the app at the commit that the README belongs to, in the present tense. "Currently", "now" and "new" say nothing beyond that, and become false without a diff.
- Leave out what changes without a commit, such as whether prod runs and in which version, the number of users, or who is on duty this month. No diff ever corrects it.
- An example works on every date, because a reader copies it years later. Use a relative time, such as `new \DateTimeImmutable('+1 day')`, where a fixed date would one day lie in the past. Sample output may show the date of its run.
- No plans and no history. A missing capability is a limitation, stated without a promise. A migration is described at the top of its file.
- Repeat no version that `composer.json` states. What it cannot state stays: the version of a database server, and the release on which something was observed or measured.

### Language

- What the app does stands in the indicative: "rejects", not "should reject". "Must" states a requirement on the reader, "may" a permission and "can" a possibility. "Should" marks a recommendation and comes with its reason.
- Name who acts: "The operator imports the schema", not "the schema is imported", unless it makes no difference who does.
- Join a claim to its reason or its consequence, with words such as "because", "so" and "unless", and let a paragraph develop one thought. A row of paragraphs of one sentence each is a row of assertions, and leaves their connection to the reader.
- Prose carries reasoning, a list parallel items, a numbered list an order, and a table items with the same attributes.
- Leave out words that carry no information, such as "simply", "just", "naturally" and "of course", and all praise of the app.
- Humor is welcome when it is dry, nerdy and intelligent. It is short and accurate, and never obscures a contract, a failure case or a security warning. The test: Delete the remark, and no fact is lost.

## Where a fact belongs

Every fact has one home, as the [CitOmni Documentation Contract](https://github.com/citomni/docs/blob/main/contribute/documentation-contract.md) requires. The README has the facts about using and running the app; of a fact with another home, it says what the reader needs and links there.

| Fact | Home |
|---|---|
| The contract of a class, method or constant | Its PHPDoc |
| The meaning, unit and accepted values of a cfg key of the app | The comment in the file in `config/` that sets it |
| The controller, methods and template of a route, and the class of a command | The route files and command files in `config/` |
| Required versions of PHP, extensions and packages | `composer.json` |
| What each file in `config/` is for, and the order in which they merge | `config/CONFIGURATION.md`, which citomni/kernel gives every app |
| What a suite covers, and its expected totals | `tests/<suite>/README.md` |
| A long treatment of one subject, or the record of a decision about the app | `docs/` and `docs/decisions/` of the app |
| How the files of an app are written | This guide tree |
| The behavior of a package or a tool, such as the scaffold commands of citomni/installer | The README of that package or tool |
| A concept or a contract that spans packages | citomni/docs |

The same holds within the README. One section has the fact, and a section that needs it links there. The introduction is the exception: It summarizes what later sections establish.

The value of a secret has no home in Git at all. The README names the key, such as `db.password`, and the file that holds it. A value that a later commit removes stays in the history, and anyone with a clone can read it there.

## Structure

The sections come in this order, with these headings. A section with a condition is there exactly when the condition holds, so its absence tells the reader something too. The headings that the README of a package has as well mean the same in both.

| Section | Present | Holds |
|---|---|---|
| Title and introduction | Always | `# <Name>`: the domain of a website, such as `# example.com`, and otherwise the name in words; one sentence on what the app does and for whom; one to three paragraphs on the problem, the approach and the boundary. A customer who operates the app is named here, and so is its public address. No badges and no table of contents. |
| What this app is | Always | The model: the terms with their definitions, the kinds of users, and how the parts work together, as far as a reader needs it. |
| What this app provides | Always | Every feature, with its entry points: pages, endpoints, commands and jobs. Also who can reach them, and in which environments when not in all. A route or command that a package brings and the app leaves unchanged is covered by a link to the README of that package. |
| What this app owns | Always | The decisions, the invariants and the data for which the app is the one authority, so that no other code makes or changes them. |
| What this app does not own | Always | The responsibilities that a reader could look for here, each with its owner: a package, another system, or the people who operate the app. What nobody would look for here is left out. |
| Relationship to CitOmni packages | Always | The mode packages and every package whose Registry `config/providers.php` enables: what the app uses it for, and what the app changes in it through cfg, services, routes, commands or templates. |
| Requirements | Always | PHP, extensions and packages, "in the versions that `composer.json` requires", and what `composer.json` cannot state, such as the database server, the web server, a library that an extension is built with, and accounts at other systems. |
| Installation | Always | Every step from a fresh clone to an app that works on a development machine: Composer, the scaffold, the database with the schemas of the app and of its packages, the secrets, the directories that PHP writes to, and the web server. |
| Quick start | Always | The shortest complete path from there to a result that the reader can observe, with the expected output. |
| Sections of the app's own | When a subject needs one | One subject each, such as a feature, an integration or a theme, with a heading that names it. A concept comes before its use, and the use before its details. |
| HTTP API | When the app has endpoints for programs, and not only for its own pages | The endpoints, how a caller authenticates, the shapes of requests and answers, and the statuses as far as a caller handles them. |
| Configuration | When the app has cfg of its own, or an environment needs a value of its own | The values that an operator or a developer has reason to change, the effect, and what an invalid value causes; what differs between the environments; the keys of the secrets and their files. |
| Deployment | When the app is made to run on a server, whether or not it runs on one | The environments with their addresses; the first deployment; an update, with the backup, the order of migrations and code, and the way back; and how the operator sees that the result works. |
| Operation | When something must run, or be looked after, beside the requests | The scheduled commands and the workers, with their intervals and what happens when one does not run; where failures are logged; what is backed up; what is deleted, and when. |
| Errors and exceptions | When a client or an operator must tell failures apart | Each failure, how it shows, and what it leaves changed. |
| Security | When the app handles untrusted input, secrets, personal data or access | The trust boundary: who can reach what, what the app validates, escapes or authorizes, which personal data it stores and for how long, and what the operator must do. |
| Performance | When the app has a cost that its operator can influence | The mechanisms, the measurements, and how the operator lowers the cost. |
| Limitations | When a reader could expect more than the app does | Each limitation with its consequence, and the way around it when there is one. |
| Troubleshooting | When a symptom points away from its cause | A table of symptom, cause and remedy. |
| Testing | Always | The command, what the suites need, and a link to `tests/README.md` where the app has one. An app without suites of its own says so, because `composer test` then checks nothing of the app. |
| Internal structure | When the folders alone do not tell a developer where a responsibility lies | What each part is responsible for. No file tree, which every new file makes false. |
| Coding & Documentation Conventions, License, Trademarks, Author | Always | The text of the [pattern](#pattern). |

- A section that is always there can be one sentence. A website that is made of packages owns little, and the sentence that says so tells the reader where to look instead.
- An app has no Highlights as a package can have, because nobody picks an app from a list. What this app provides has the features.
- `---` separates the sections of the second level. Subsections use the third level.
- Deployment is a procedure for a person, and no script for every situation. It has the order of the steps, what must hold before each one, and the commands that are the app's own. How a database is backed up or a web server is reloaded, the operator knows.
- An update can lose data. So Deployment says that the commit and the order of its migrations are settled before anything changes, that a complete backup comes before the first migration, and how to go back.
- When a tool that the readers have too deploys the app, Deployment names it and keeps only what the app alone knows, such as the addresses and the check.
- A heading is an address: Other repositories link to it. Search them for links before you rename one.
- A link to a document in `docs/` stands in the section whose subject the document deepens.

## Before delivery

1. Carry out Installation and Quick start in a fresh clone, with an empty database, and compare the output with the README. Carry out Deployment too, the update included. A server is not needed for that: A clone in another directory is enough, with the address of the environment in the `hosts` file and a certificate that you have signed yourself. Run every other command and example. A checkout that is in use hides a missing step, because Git ignores what the steps create: `vendor/`, the scaffold and the secrets. So does a web server that runs as your own user, because it can write wherever you can.
2. Compare What this app provides with the route files, the command files and cfg `jobrunner.handlers`, the files of each environment included, and Relationship to CitOmni packages with `config/providers.php`, all in both directions.
3. Follow every link, its anchor included.
4. Search the text for "should", "currently", "now", "new", "yet", "will", "future", "typically", "usually", "simply" and "just". Each hit has a reason, or it goes.
5. Ask of every statement which observation would refute it, and whether you have made that observation.
6. Say in the delivery what you did not run or could not check.

## Example

[`README.md`](README.md) of this app. Two parts of it are there because this repository is a guide tree, and no other app has them: the section The guide tree, and the tables of files in the sections on the features.

## Pattern

Placeholder names; replace them with the real ones, and leave out the sections whose condition does not hold. The pattern has the sections that are always there, and Deployment.

````markdown
# example.com

<What the app does and for whom, in one sentence.>

<The problem, the approach and the boundary.>

---

## What this app is

<The terms with their definitions, the kinds of users, and the model.>

---

## What this app provides

| Feature | Entry points | For |
|---|---|---|
| <...> | `/orders.html`, `order:export` | <...> |

[`config/citomni_http_routes.php`](config/citomni_http_routes.php) and [`config/citomni_cli_commands.php`](config/citomni_cli_commands.php) declare <...>.

---

## What this app owns

- **<A decision, an invariant or data, by name>.** <Its extent, and the class or table that has it.>

---

## What this app does not own

- **<A responsibility that a reader could look for here, by name>.** <Its owner, by name.>

---

## Relationship to CitOmni packages

| Package | Used for | Changed by the app |
|---|---|---|
| citomni/http | <...> | <...> |

---

## Requirements

- PHP, its extensions and the packages, in the versions that `composer.json` requires
- <The database server and the web server, with the versions and the modules that the app needs.>

---

## Installation

1. Install the packages and the scaffold for development:

   ```bash
   composer install
   composer citomni:install -- --environment=dev
   ```

2. <The database, the schemas and the secret `db.password`.>

3. <The directories that PHP writes to, and the web server.>

---

## Quick start

<One complete example, and its output.>

---

## Deployment

| Environment | Address |
|---|---|
| `stage` | `https://stage.example.com` |
| `prod` | `https://www.example.com` |

### First deployment

<What differs from Installation, in the order of the steps.>

### Update

<What is settled first, the steps in order, and how to go back.>

### Check

<The requests that show that the deployment works, and their answers.>

---

## Testing

```bash
composer test
```

<What the suites need, such as a database server.>

---

## Coding & Documentation Conventions

The app follows the [CitOmni Coding & Documentation Conventions](https://github.com/citomni/docs/blob/main/contribute/CONVENTIONS.md) and the guide tree in [citomni/demo-app](https://github.com/citomni/demo-app).

---

## License

**example.com** is open source under the **MIT License**. See [LICENSE](LICENSE) and [NOTICE](NOTICE).

---

## Trademarks

"CitOmni" and the CitOmni logo are trademarks of **Lars Grove Mortensen**. [TRADEMARKS.md](TRADEMARKS.md) names the policy for their use.

---

## Author

Developed by <the author, by name>. Copyright (c) <the year, in digits>-present <the rights holder, by name>.

---

<The closing line, when the Composer name starts with citomni/: CitOmni - low overhead, high performance, ready for anything.>
````

- GitHub leaves out a text that it can read as an HTML tag, such as `<Its owner.>`. Each text in angle brackets in the pattern has a character that no tag has at that place, such as a comma after a word, so one that you have forgotten shows on the page.
- The rights holder and the year are those of `LICENSE`.
- Every app whose Composer name starts with `citomni/` has the closing line, whatever its license. No other app has it.
- A proprietary app has this text under License instead:

  ```markdown
  **example.com** is proprietary software of **<the rights holder, by name>**. All rights reserved. Use is subject to the terms in [LICENSE](LICENSE) and [NOTICE](NOTICE).
  ```

- When somebody else owns the content of the app, such as the texts and images of a customer's website, License says who owns what.
