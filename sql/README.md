# sql/

Database schema files for MySQL and MariaDB. Repositories own every query that runs against these tables; this folder holds only the definitions.

## Layout

- `sql/<prefix>.sql`: the complete schema, executable on an empty database. Packages name it after themselves, like `citomni_jobrunner.sql`, and the app imports their schemas into its own database next to its own, from `vendor/<vendor>/<package>/sql/`.
- `sql/migrations/YYYYMMDD_NN_<name>.sql`: one step of a change to an existing database, which changes either the structure or rows, as [Structure or rows](#structure-or-rows) says. The files are applied in name order.

## Changing a schema

- SQL for an existing database is always a migration file, also before the first release, because the development database has the tables already. The migration, the complete schema file with the same change and the code that needs it are one commit and one patch. SQL is never delivered beside the patch, as a loose file or as text. Only the first version of a schema has no migration.
- The complete schema file is a dump of the development database. Write a change to it in the form of the dump, so that the next dump gives the same text.
- The comment at the top of a migration says which databases need it, what it requires of the stored rows, which values it changes or loses, and how it relates to the deployment of the code: before it, after it or in any order, and with requests and workers paused when that is needed.
- Never edit a committed migration, because a database may have run it; a mistake gets a migration of its own. The file stays as long as a database may lack it.

### Structure or rows

- A migration changes either the structure or rows, never both. MariaDB and MySQL commit a change of the structure at once, so a file with both can stop halfway, and then it cannot be run again and has to be finished by hand. A change that needs both gets a file for each step, such as a column that may be `NULL`, then its values, then `NOT NULL`. A migration that changes rows leaves the complete schema file as it is.
- All changes of rows in a file are in one transaction, so a run that stops on the way changes none of them, and the file can be run again.
- The tables show whether a column is there, but not whether rows were changed. So a migration that changes rows puts itself on record, in the same transaction. A second run then fails at the record with error 1062, before it changes anything:

```sql
CREATE TABLE IF NOT EXISTS citomni_migrations (
	package varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	file varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
	method varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	git_sha char(40) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
	recorded_at datetime NOT NULL,
	PRIMARY KEY (package, file)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO citomni_migrations (package, file, method, recorded_at)
VALUES ('acme/shop', 'sql/migrations/20270102_01_prices.sql', 'executed', UTC_TIMESTAMP());

UPDATE acme_prices SET amount = amount * 100;

COMMIT;
```

- Copy the table as it stands. `package` is the `name` in the `composer.json` of the repository that has the migration, also when that is an app, and `file` its path there. The table is the record of the database and not of an app or a package: Whichever migration needs it first makes it, and no schema file has it. It is the one change of the structure that stands beside rows, because it can be run again.
- The record keeps a file from running twice, but it does not know what the rows hold before the first run. Where a value does not show which form it has, such as a `datetime` without its zone, a row that the new code has written already is changed as well, without an error. So the comment at the top says what every row must hold, and the file runs after the last write of the old code and before the first of the new.
- By hand, run such a file with a client that stops at the first error and ends its session, so that the server rolls the transaction back. `mariadb` and `mysql` do that when they get the file on their standard input. With `--force` or the command `source`, they can go on to the `COMMIT`: A second run then changes the rows again, and a run that failed is on record without its changes. In a program that keeps its session open after an error, run `ROLLBACK` before anything else.
- Such a client runs in the zone of the server and not in UTC. So a migration takes the present moment from `UTC_TIMESTAMP()`, never from `NOW()`, and its `INSERT` names a column with `DEFAULT current_timestamp()` as well.
- An `UPDATE` also sets a column with `ON UPDATE current_timestamp()`. Name that column in the `SET`, with the value that it is to have, such as `updated_at = updated_at`.

## Rules

- InnoDB and `utf8mb4`, with `utf8mb4_unicode_ci` for text.
- Machine values compare byte by byte, apart from trailing spaces: Hex hashes, tokens and UUIDs are `CHARACTER SET ascii COLLATE ascii_bin`, like `jobrun_jobs.worker_token_hash`, and `ascii_bin` is a PAD SPACE collation, so `'abc '` equals `'abc'` in a comparison. JSON is `longtext` with `utf8mb4_bin` and a `json_valid()` check, like `jobrun_jobs.payload_json`.
- A status or other code is preferably text: `varchar` in `ascii_bin`, with a check constraint that compares the bytes with the cases of a string-backed enum, `CHECK (CAST(status AS BINARY) IN ('draft', 'published'))`, like `demo_articles.status` and `ArticleStatus`. The stored value then means the same in SQL, dumps and logs as in code. Without the `CAST`, a value with a trailing space passes the check; a MariaDB dump writes the expression as `cast(status as char charset binary)`, which MySQL reads too. A numeric code is allowed, as `tinyint unsigned` with a check constraint and an int-backed enum, for example for a flag that never gets a third state or to match an existing schema. Either way, a code is compared with named cases, never with a range such as `status > 0`.
- snake_case names. Every table carries the package or app prefix (`jobrun_jobs`, `auth_password_history`); this app uses `demo_`.
- `bigint unsigned` surrogate ids when a surrogate key fits; natural keys are allowed.
- Name every index, unique key, foreign key and check constraint explicitly, with its kind and table first: `uq_jobrun_jobs_job_uuid`, `fk_auth_audit_identity`, `ix_jobrun_jobs_status_created`, `chk_jobrun_jobs_claim_mode`.
- The type and the name of a column say which kind of time it holds. A `datetime` is a moment in UTC, such as `created_at`, also when a person types it, such as the time at which an article is to appear. A `datetime` whose name ends in `_local`, such as `start_local` of a concert, is a local time as it was typed, which nothing converts: The concert begins at 19:00 whatever the rules for daylight saving time become. A `date` is a day. [ADR 0007](https://github.com/citomni/docs/blob/main/decisions/0007-moments-in-utc.md) has the reasons, and why no column is a `timestamp`.
- A table whose rows are entities or events carries `created_at datetime NOT NULL DEFAULT current_timestamp()`, also when no code reads it yet, because the moment a row was created cannot be recovered later.
- Design only the requested schema. Constraints, foreign keys, unique keys, indexes, other timestamps and lifecycle fields only when the requirements justify them. No invented tables, columns, audit fields, soft deletion or denormalization.
- Existing schemas are compatibility context, not templates to copy. Match their conventions where compatibility matters.
- No seed data unless the task asks for it.
- When a material domain rule or relationship is unclear, stop and ask instead of guessing.

## Example

[`citomni_demo-app.sql`](citomni_demo-app.sql): the `demo_articles` table of the article example. One check constraint limits `status` to exactly the cases of `ArticleStatus`, another requires `published_at` on published rows, and the index serves the published list of `ArticleRepository`. The `demo_contact_messages` table of the contact form has no index beyond its key, because nothing reads it by another column.

[`migrations/20261020_01_articles_status_check.sql`](migrations/20261020_01_articles_status_check.sql) brings a database from release v1.0.0.0 to the byte comparison of the status check. [`migrations/20270102_01_times_in_utc.sql`](migrations/20270102_01_times_in_utc.sql) changes rows and puts itself on record: It gives the times of the stored articles and messages in UTC, and its comment says for which timezone. [`tests/migrations/`](../tests/migrations/README.md) runs it on rows from before it.
