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

use App\Operation\SendContactMessage;
use App\Repository\ContactMessageRepository;
use App\Tests\Support\BruteForceDouble;
use App\Util\ContactMessage;
use CitOmni\Infrastructure\Boot\Registry;
use CitOmni\Testing\TempDir;
use CitOmni\Testing\TestApp;
use CitOmni\Testing\TestDatabase;

/*
 * Database suite for the contact form against a real MySQL/MariaDB server: the SQL
 * of ContactMessageRepository on the schema in sql/citomni_demo-app.sql, through
 * the real Db service of citomni/infrastructure, a message that SendContactMessage
 * stores, and the column sizes behind ContactMessage::MAX_LENGTHS.
 *
 * The run creates one database, citomni_test_demo_app_contact_{random}, imports
 * sql/citomni_demo-app.sql into it and drops only that database. Every case starts from
 * an empty demo_contact_messages table.
 *
 * Usage:
 *   php tests/contact/database.php
 *
 * Notes:
 * - Needs vendor/ from "composer install", with citomni/testing.
 * - Needs the test database server and its user citomni_test, which the README of
 *   citomni/testing describes.
 * - The bruteForce service is App\Tests\Support\BruteForceDouble, so the run needs no
 *   counter table.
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


// -- 1. The app ----------------------------------------------------------------

$database = TestDatabase::create('demo_app_contact');
$database->import((string)\file_get_contents(\dirname(__DIR__, 2) . '/sql/citomni_demo-app.sql'));
$db = $database->connection;

$testApp = new TestApp(TempDir::create('demo_app_contact') . '/app', [Registry::class], services: [
	'bruteForce' => BruteForceDouble::class,
], database: $database);


// -- 2. Helpers ----------------------------------------------------------------

/**
 * Empty demo_contact_messages and restart its ids at 1.
 *
 * Lets a case start from a known state, whatever the cases before it left behind.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @return void
 */
function emptyTable(\mysqli $db): void {
	$db->query('TRUNCATE TABLE demo_contact_messages');
}


/**
 * Read one row of demo_contact_messages past the code under test.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @param  int  $id  Message id.
 * @return array<string,mixed>|null  Row, or null when it does not exist.
 */
function row(\mysqli $db, int $id): ?array {
	return $db->execute_query('SELECT id, name, email, message, created_at FROM demo_contact_messages WHERE id = ?', [$id])->fetch_assoc();
}


// -- 3. ContactMessageRepository -----------------------------------------------

test('insert() stores the trimmed message and returns its id', function () use ($db, $testApp): void {
	emptyTable($db);

	$id = (new ContactMessageRepository($testApp->app()))->insert("  Ada \n", ' ada@example.com ', "\n Hello CitOmni. \n");
	$row = row($db, $id);

	check($id === 1, 'Expected id 1, got ' . $id);
	check($row['name'] === 'Ada' && $row['email'] === 'ada@example.com' && $row['message'] === 'Hello CitOmni.', 'Unexpected values: ' . \json_encode($row));
	check($row['created_at'] !== null, 'created_at is not set');
});

test('insert() stores values at every limit intact', function () use ($db, $testApp): void {
	emptyTable($db);

	$name = \str_repeat('é', ContactMessage::MAX_LENGTHS['name']);
	$email = \str_repeat('a', 64) . '@' . \str_repeat('b', 63) . '.' . \str_repeat('c', 63) . '.' . \str_repeat('d', 61);
	$message = \str_repeat('é', ContactMessage::MAX_LENGTHS['message']);

	$row = row($db, (new ContactMessageRepository($testApp->app()))->insert($name, $email, $message));

	check(\strlen($email) === ContactMessage::MAX_LENGTHS['email'], 'The fixture address has ' . \strlen($email) . ' characters');
	check($row['name'] === $name && $row['email'] === $email && $row['message'] === $message, 'A stored value differs from the value at the limit');
});


// -- 4. SendContactMessage -----------------------------------------------------

test('SendContactMessage::execute() stores the trimmed message and counts it for the e-mail address and the IP', function () use ($db, $testApp): void {
	emptyTable($db);

	$app = $testApp->app();

	$result = (new SendContactMessage($app))->execute("  Ada \n", ' ada@example.com ', "\n Hello CitOmni. \n", '203.0.113.7');
	check($result === ['status' => 'sent', 'message_id' => 1, 'retry_after_seconds' => 0, 'problems' => []], 'Unexpected result: ' . \json_encode($result));

	$row = row($db, 1);
	check($row['name'] === 'Ada' && $row['email'] === 'ada@example.com' && $row['message'] === 'Hello CitOmni.', 'Unexpected values: ' . \json_encode($row));
	check($app->bruteForce->recordCalls === [['context' => 'contact', 'identifier' => 'ada@example.com', 'ip' => '203.0.113.7']], 'Unexpected record() calls: ' . \json_encode($app->bruteForce->recordCalls));
});


// -- 5. Schema -----------------------------------------------------------------

test('The schema refuses a name or e-mail address one character above ContactMessage::MAX_LENGTHS', function () use ($db): void {
	emptyTable($db);

	// Strict mode, the default of MySQL 8 and MariaDB 10.6, refuses a value that does not fit.
	foreach (['name', 'email'] as $column) {
		$values = ['name' => 'Ada', 'email' => 'ada@example.com'];
		$values[$column] = \str_repeat('é', ContactMessage::MAX_LENGTHS[$column] + 1);

		$e = throws(\mysqli_sql_exception::class, fn() => $db->execute_query(
			"INSERT INTO demo_contact_messages (name, email, message) VALUES (?, ?, 'Hello')",
			[$values['name'], $values['email']]
		));
		check(\str_contains($e->getMessage(), "'" . $column . "'"), 'Unexpected error: ' . $e->getMessage());
	}
});

done();
