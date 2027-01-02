<?php
declare(strict_types=1);
/*
 * This file is part of the CitOmni framework.
 * Low overhead, high performance, ready for anything.
 *
 * For more information, visit https://github.com/citomni
 *
 * Copyright (c) 2012-present Lars Grove Mortensen
 * SPDX-License-Identifier: MIT
 *
 * For full copyright, trademark, and license information,
 * please see the LICENSE file distributed with this source code.
 */

namespace App\Tests;

use CitOmni\Testing\TestDatabase;

/*
 * Database suite for the migration that changes rows, 20270102_01_times_in_utc.sql: What it makes of
 * the times of articles and contact messages, a second run, and a run that fails.
 *
 * The run creates one database, citomni_test_demo_app_migrations_{random}, imports
 * sql/citomni_demo-app.sql into it and drops only that database. Every case starts from empty tables
 * and no record of migrations.
 *
 * Usage:
 *   php tests/migrations/database.php
 *
 * Notes:
 * - Needs vendor/ from "composer install", with citomni/testing.
 * - Needs the test database server and its user citomni_test, which the README of citomni/testing
 *   describes.
 */

if (\PHP_SAPI !== 'cli') {
	throw new \RuntimeException('CLI only.');
}

\mysqli_report(\MYSQLI_REPORT_ERROR | \MYSQLI_REPORT_STRICT);

\set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline): bool {
	// Respects @, as the error handler of an app does.
	if ((\error_reporting() & $errno) === 0) {
		return false;
	}

	throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
});

require \dirname(__DIR__) . '/autoload.php';
require \dirname(__DIR__) . '/Support/cases.php';


/** Timezone whose local times the migration converts. */
const ZONE = 'Europe/Copenhagen';

/** Path of the migration in the app, as it stands in the record. */
const MIGRATION = 'sql/migrations/20270102_01_times_in_utc.sql';


// -- 1. Test database ----------------------------------------------------------

$database = TestDatabase::create('demo_app_migrations');
$database->import((string)\file_get_contents(\dirname(__DIR__, 2) . '/sql/citomni_demo-app.sql'));
$db = $database->connection;


// -- 2. Helpers ----------------------------------------------------------------

/**
 * Run the migration as a client does that stops at the first error and ends its session.
 *
 * @param  string  $database  Name of the test database.
 * @return int  Error number of the statement that failed, or 0.
 */
function migrate(string $database): int {
	$session = TestDatabase::connect($database);

	try {
		$session->multi_query((string)\file_get_contents(\dirname(__DIR__, 2) . '/' . MIGRATION));

		while ($session->more_results()) {
			$session->next_result();
		}

		return 0;
	} catch (\mysqli_sql_exception $e) {
		return $e->getCode();
	} finally {
		$session->close();
	}
}


/**
 * Take the articles, the messages and the record of migrations away.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @return void
 */
function emptyTables(\mysqli $db): void {
	$db->query('TRUNCATE TABLE demo_articles');
	$db->query('TRUNCATE TABLE demo_contact_messages');
	$db->query('DROP TABLE IF EXISTS citomni_migrations');
}


/**
 * Insert an article and a message with their times as they are given.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @param  string  $createdAt  Time of the article, 'Y-m-d H:i:s'.
 * @param  string|null  $publishedAt  Same form, or null for a draft.
 * @param  string  $sentAt  Time of the message, same form.
 * @return void
 */
function fixture(\mysqli $db, string $createdAt, ?string $publishedAt, string $sentAt): void {
	$db->execute_query("INSERT INTO demo_articles (title, body, status, created_at, published_at) VALUES ('Title', 'Body', ?, ?, ?)", [$publishedAt === null ? 'draft' : 'published', $createdAt, $publishedAt]);
	$db->execute_query("INSERT INTO demo_contact_messages (name, email, message, created_at) VALUES ('Ada', 'ada@example.com', 'Hello', ?)", [$sentAt]);
}


/**
 * Read the times of every article, each with that of the message from the same call of fixture().
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @return list<array{string,string|null,string}>  created_at and published_at of the article, and created_at of the message.
 */
function times(\mysqli $db): array {
	return $db->query('SELECT a.created_at, a.published_at, m.created_at FROM demo_articles a JOIN demo_contact_messages m ON m.id = a.id ORDER BY a.id')->fetch_all();
}


/**
 * Count the rows of the record that name the migration.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @return int
 */
function recorded(\mysqli $db): int {
	return (int)$db->execute_query("SELECT COUNT(*) FROM citomni_migrations WHERE package = 'citomni/demo-app' AND file = ? AND method = 'executed'", [MIGRATION])->fetch_column();
}


// -- 3. Cases ------------------------------------------------------------------

test('The conversion to UTC reads every local time as PHP does, on both sides of each change of the clocks', function () use ($database, $db): void {
	emptyTables($db);

	$locals = [];

	foreach (\range(1996, 2045) as $year) {
		$spring = \date('Y-m-d', \strtotime('last sunday of march ' . $year));
		$autumn = \date('Y-m-d', \strtotime('last sunday of october ' . $year));
		\array_push($locals, $year . '-01-01 00:00:00', $spring . ' 01:59:59', $spring . ' 02:30:00', $spring . ' 03:00:00', $year . '-07-01 12:00:00', $autumn . ' 01:59:59', $autumn . ' 02:00:00', $autumn . ' 02:59:59', $autumn . ' 03:00:00');
	}

	// Each column of a row gets another time, so a column that is converted by the time of its neighbor is wrong.
	$rows = [];
	$last = \count($locals) - 1;

	foreach ($locals as $i => $local) {
		$rows[] = [$local, $locals[$i + 1] ?? null, $locals[$last - $i]];
	}

	$db->begin_transaction();

	foreach ($rows as $row) {
		fixture($db, ...$row);
	}

	$db->commit();

	$utc = static fn(?string $local): ?string => $local === null ? null : \gmdate('Y-m-d H:i:s', (new \DateTimeImmutable($local, new \DateTimeZone(ZONE)))->getTimestamp());

	check(migrate($database->name) === 0 && recorded($db) === 1, 'The migration failed or is not on record');

	foreach (times($db) as $i => $got) {
		$expected = \array_map($utc, $rows[$i]);
		check($got === $expected, \json_encode($rows[$i]) . ' became ' . \json_encode($got) . ' and not ' . \json_encode($expected));
	}
});

test('A second run of the conversion fails on the record and changes nothing', function () use ($database, $db): void {
	emptyTables($db);
	fixture($db, '2026-07-01 08:00:00', '2026-12-24 08:00:00', '2026-06-20 09:00:00');

	check(migrate($database->name) === 0, 'The first run failed');

	$error = migrate($database->name);

	check($error === 1062, 'The second run ended with error ' . $error);
	check(times($db) === [['2026-07-01 06:00:00', '2026-12-24 07:00:00', '2026-06-20 07:00:00']], 'The times are ' . \json_encode(times($db)));
});

test('A run of the conversion that stops between the two tables leaves both and the record as they were, and the next one converts', function () use ($database, $db): void {
	emptyTables($db);
	fixture($db, '2026-07-01 08:00:00', null, '2026-06-20 09:00:00');

	$times = times($db);
	$db->query('RENAME TABLE demo_contact_messages TO demo_contact_messages_away');

	try {
		$error = migrate($database->name);
	} finally {
		$db->query('RENAME TABLE demo_contact_messages_away TO demo_contact_messages');
	}

	check($error === 1146, 'The run ended with error ' . $error);
	check(times($db) === $times && recorded($db) === 0, 'The run left ' . \json_encode(times($db)) . ' and ' . recorded($db) . ' in the record');
	check(migrate($database->name) === 0 && recorded($db) === 1, 'The next run failed or is not on record');
	check(times($db) === [['2026-07-01 06:00:00', null, '2026-06-20 07:00:00']], 'The next run left ' . \json_encode(times($db)));
});

done();
