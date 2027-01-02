# Migrations suite

Checks for the migration of the app that changes rows: [`sql/migrations/20270102_01_times_in_utc.sql`](../../sql/migrations/20270102_01_times_in_utc.sql), which gives the times of the stored articles and contact messages in UTC. The migration that only changes the structure has no case.

```
php tests/migrations/database.php
```

Expected: `3 passed, 0 failed`

The suite needs `vendor/` from `composer install`, with citomni/testing, and a MySQL/MariaDB server. It connects as `citomni_test` to `127.0.0.1:3306` over TCP, with the password from `CITOMNI_TEST_PASSWORD`, as described in [`tests/README.md`](../README.md#database-suites). Without the package, the server or the user, the suite fails; nothing is skipped. It loads no class of the app.

Each run creates its own `citomni_test_demo_app_migrations_<random>` database, imports `sql/citomni_demo-app.sql` and drops only that database when it ends. Every check starts from empty tables and without the table `citomni_migrations`.

## How it works

Each run of the migration has a connection of its own, which the suite closes afterwards. The server stops at the first statement that fails, and rolls the transaction back when the connection ends. That is how a command-line client runs the file when it gets it on its standard input.

The first check compares with what PHP makes of the same local time, because the app showed the stored times through PHP. It gives the three columns three different times: A column that is converted by the time of its neighbor would otherwise go unnoticed.

The run that fails finds no table for the messages, after it has converted the articles.

## Checks

| Check | Covers |
|---|---|
| The conversion to UTC reads every local time as PHP does, on both sides of each change of the clocks | The three columns, from 1996 to 2045: the seconds before and after each change, the hour that comes twice, the hour that is skipped, and null |
| A second run of the conversion fails on the record and changes nothing | Error 1062, and the rows as the first run left them |
| A run of the conversion that stops between the two tables leaves both and the record as they were, and the next one converts | One transaction has the record and the rows of both tables |

`php tests/run.php` runs every suite in the app.
