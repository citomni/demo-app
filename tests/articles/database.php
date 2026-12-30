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

use App\Operation\PublishArticle;
use App\Repository\ArticleRepository;
use App\Tests\Support\InterruptedDb;
use CitOmni\Infrastructure\Boot\Registry;
use CitOmni\Testing\HttpServer;
use CitOmni\Testing\TempDir;
use CitOmni\Testing\TestApp;
use CitOmni\Testing\TestDatabase;

/*
 * Database suite for the article example against a real MySQL/MariaDB server:
 * the SQL of ArticleRepository on the schema in sql/citomni_demo-app.sql, and
 * PublishArticle end to end, through the real Db service of citomni/infrastructure.
 *
 * The run creates one database, citomni_test_demo_app_articles_{random}, imports
 * sql/citomni_demo-app.sql into it and drops only that database. Every case starts from
 * an empty demo_articles table.
 *
 * Usage:
 *   php tests/articles/database.php
 *
 * Notes:
 * - Needs vendor/ from "composer install", with citomni/testing.
 * - Needs the test database server and its user citomni_test, which the README of
 *   citomni/testing describes. Workers inherit the environment, the password included.
 * - The multi-process check runs only with CITOMNI_TEST_PARALLEL=1. It starts
 *   tests/articles/worker.php several times at once. Their ready signals, start
 *   gate and output are files in the temporary directory of the suite; every wait has a
 *   deadline.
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


/** Word minimum in the cases' cfg; small, so the fixtures stay readable. */
const MIN_WORDS = 5;

/** Number of worker processes in the multi-process check. */
const RACE_WORKERS = 4;


// -- 1. The app ----------------------------------------------------------------

$directory = TempDir::create('demo_app_articles');

$database = TestDatabase::create('demo_app_articles');
$database->import((string)\file_get_contents(\dirname(__DIR__, 2) . '/sql/citomni_demo-app.sql'));
$db = $database->connection;

$testApp = new TestApp($directory . '/app', [Registry::class], [
	'articles' => ['min_words_to_publish' => MIN_WORDS],
], database: $database);


// -- 2. Helpers ----------------------------------------------------------------

/**
 * Empty demo_articles and restart its ids at 1.
 *
 * Lets a case start from a known state, whatever the cases before it left behind.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @return void
 */
function emptyTable(\mysqli $db): void {
	$db->query('TRUNCATE TABLE demo_articles');
}


/**
 * Read one row of demo_articles past the code under test.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @param  int  $id  Article id.
 * @return array<string,mixed>|null  Row, or null when it does not exist.
 */
function row(\mysqli $db, int $id): ?array {
	return $db->execute_query('SELECT id, title, body, status, created_at, published_at FROM demo_articles WHERE id = ?', [$id])->fetch_assoc();
}


/**
 * Build a body of the given number of words.
 *
 * @param  int  $words
 * @return string
 */
function body(int $words): string {
	return \trim(\str_repeat('word ', $words));
}


/**
 * Start worker number $n.
 *
 * The worker writes its stdout and stderr to files in the directory of the race, so that a
 * failure message can show what it wrote.
 *
 * @param  string  $dir  Directory of the race.
 * @param  int  $n  Worker number.
 * @param  string  $root  Root of the app that the worker runs.
 * @param  int  $articleId  Article the worker publishes.
 * @return resource  Process handle from proc_open().
 * @throws \RuntimeException  When the process cannot start.
 */
function startWorker(string $dir, int $n, string $root, int $articleId) {
	// No environment is passed, so the worker inherits CITOMNI_TEST_PASSWORD.
	$proc = \proc_open(
		[...HttpServer::phpCommand(), __DIR__ . '/worker.php', $root, (string)$articleId, "{$dir}/ready{$n}", "{$dir}/go"],
		[
			0 => ['pipe', 'r'],
			1 => ['file', "{$dir}/out{$n}", 'w'],
			2 => ['file', "{$dir}/err{$n}", 'w'],
		],
		$pipes
	);
	if (!\is_resource($proc)) {
		throw new \RuntimeException('Cannot start worker.php');
	}
	\fclose($pipes[0]);

	return $proc;
}


/**
 * Wait until every file exists, or until the time is up.
 *
 * @param  list<string>  $files  Paths.
 * @param  float  $seconds  Longest wait.
 * @return bool  True when every file exists.
 */
function waitForFiles(array $files, float $seconds): bool {
	$deadline = \microtime(true) + $seconds;

	do {
		\clearstatcache();
		if (\array_filter($files, static fn(string $file): bool => !\is_file($file)) === []) {
			return true;
		}
		\usleep(5_000);
	} while (\microtime(true) < $deadline);

	return false;
}


/**
 * Wait for a worker to exit, and stop it when the deadline passes.
 *
 * A worker that hangs must not hang the suite.
 *
 * @param  resource  $proc  Process handle from startWorker().
 * @param  float  $deadline  microtime(true) value after which the worker is stopped.
 * @return int  Exit code, or -1 when the worker had to be stopped.
 */
function waitForExit($proc, float $deadline): int {
	while (($status = \proc_get_status($proc))['running']) {
		if (\microtime(true) > $deadline) {
			\proc_terminate($proc);
			\proc_close($proc);

			return -1;
		}
		\usleep(5_000);
	}
	\proc_close($proc);

	return $status['exitcode'];
}


/**
 * Read what worker number $n wrote, for a failure message.
 *
 * @param  string  $dir  Directory of the race.
 * @param  int  $n  Worker number.
 * @return string  Its stdout and stderr.
 */
function workerOutput(string $dir, int $n): string {
	$read = static fn(string $file): string => \is_file($file) ? \trim((string)\file_get_contents($file)) : '';

	return "worker {$n}: stdout [" . $read("{$dir}/out{$n}") . '], stderr [' . $read("{$dir}/err{$n}") . ']';
}


// -- 3. ArticleRepository ------------------------------------------------------

test('insertDraft() stores a trimmed draft and returns its id', function () use ($db, $testApp): void {
	emptyTable($db);

	$id = (new ArticleRepository($testApp->app()))->insertDraft("  Hello CitOmni \n", 'First body.');
	$row = row($db, $id);

	check($id === 1, 'Expected id 1, got ' . $id);
	check($row['title'] === 'Hello CitOmni', 'Title was not trimmed: ' . $row['title']);
	check($row['body'] === 'First body.', 'Body changed: ' . $row['body']);
	check($row['status'] === 'draft', 'Status is ' . $row['status']);
	check($row['created_at'] !== null && $row['published_at'] === null, 'Unexpected timestamps');
});

test('insertDraft() stores a title of exactly 200 characters intact', function () use ($db, $testApp): void {
	emptyTable($db);

	$title = \str_repeat('é', 200);
	$id = (new ArticleRepository($testApp->app()))->insertDraft($title, '');

	check(row($db, $id)['title'] === $title, 'The stored title differs from the 200-character title');
});

test('findById() returns the article with cast values, or null', function () use ($db, $testApp): void {
	emptyTable($db);
	$articles = new ArticleRepository($testApp->app());

	$id = $articles->insertDraft('Title', 'Body');
	$article = $articles->findById($id);

	check(\array_keys($article) === ['id', 'title', 'body', 'status', 'created_at', 'published_at'], 'Unexpected keys: ' . \implode(', ', \array_keys($article)));
	check($article['id'] === $id && $article['title'] === 'Title' && $article['body'] === 'Body' && $article['status'] === 'draft', 'Unexpected values');
	check(\is_string($article['created_at']) && $article['published_at'] === null, 'Unexpected timestamps');
	check($articles->findById($id + 1) === null, 'A missing id returned a row');
});

test('findPublishedById() returns a published article with cast values, and null for a draft or a missing id', function () use ($db, $testApp): void {
	emptyTable($db);
	$db->query(
		"INSERT INTO demo_articles (id, title, body, status, published_at) VALUES
		 (1, 'Published', 'Body', 'published', '2026-01-01 10:00:00'),
		 (2, 'Draft', 'Body', 'draft', NULL)"
	);
	$articles = new ArticleRepository($testApp->app());

	check($articles->findPublishedById(1) === ['id' => 1, 'title' => 'Published', 'body' => 'Body', 'published_at' => '2026-01-01 10:00:00'], 'Unexpected row shape or values');
	check($articles->findPublishedById(2) === null, 'A draft was returned');
	check($articles->findPublishedById(3) === null, 'A missing id returned a row');
});

test('listPublished() returns only published articles, newest first, within the limit', function () use ($db, $testApp): void {
	emptyTable($db);
	$db->query(
		"INSERT INTO demo_articles (id, title, body, status, published_at) VALUES
		 (1, 'Oldest', 'x', 'published', '2026-01-01 10:00:00'),
		 (2, 'Draft', 'x', 'draft', NULL),
		 (3, 'Newest', 'x', 'published', '2026-01-03 10:00:00'),
		 (4, 'Same time, lower id', 'x', 'published', '2026-01-02 10:00:00'),
		 (5, 'Same time, higher id', 'x', 'published', '2026-01-02 10:00:00')"
	);
	$articles = new ArticleRepository($testApp->app());

	$all = $articles->listPublished(10);
	check(\array_column($all, 'id') === [3, 5, 4, 1], 'Unexpected order: ' . \implode(', ', \array_column($all, 'id')));
	check($all[0] === ['id' => 3, 'title' => 'Newest', 'published_at' => '2026-01-03 10:00:00'], 'Unexpected row shape or values');
	check(\array_column($articles->listPublished(2), 'id') === [3, 5], 'The limit was not applied');
});

test('listDrafts() returns only drafts, newest first, within the limit', function () use ($db, $testApp): void {
	emptyTable($db);
	$db->query(
		"INSERT INTO demo_articles (id, title, body, status, created_at, published_at) VALUES
		 (1, 'Oldest draft', 'a', 'draft', '2026-01-01 10:00:00', NULL),
		 (2, 'Published', 'b', 'published', '2026-01-05 10:00:00', '2026-01-05 11:00:00'),
		 (3, 'Newest draft', 'c', 'draft', '2026-01-03 10:00:00', NULL),
		 (4, 'Middle draft', 'd', 'draft', '2026-01-02 10:00:00', NULL)"
	);
	$articles = new ArticleRepository($testApp->app());

	check(\array_column($articles->listDrafts(10), 'id') === [3, 4, 1], 'Unexpected order');
	check($articles->listDrafts(1) === [['id' => 3, 'title' => 'Newest draft', 'body' => 'c', 'status' => 'draft']], 'Unexpected row shape, values or limit');
});

test('markPublished() publishes a draft once and stamps published_at', function () use ($db, $testApp): void {
	emptyTable($db);
	$articles = new ArticleRepository($testApp->app());
	$id = $articles->insertDraft('Title', body(MIN_WORDS));

	check($articles->markPublished($id) === true, 'The first call did not publish');
	$published = row($db, $id);
	check($published['status'] === 'published' && $published['published_at'] !== null, 'The row was not published');

	// An old stamp makes a second write visible: NOW() differs from it, whereas
	// a write within the same second would leave the row unchanged.
	$db->execute_query("UPDATE demo_articles SET published_at = '2026-01-01 00:00:00' WHERE id = ?", [$id]);
	check($articles->markPublished($id) === false, 'The second call published again');
	check(row($db, $id)['published_at'] === '2026-01-01 00:00:00', 'The second call changed published_at');
	check($articles->markPublished($id + 1) === false, 'A missing id was published');
});

test('The schema refuses a status that is not exactly draft or published, and a published row without published_at', function () use ($db): void {
	emptyTable($db);

	// MySQL and MariaDB both name the violated constraint in the message. The collation of the
	// column ignores trailing spaces in comparisons, so only a check that compares bytes refuses
	// them. Every row has published_at, so only the status check can refuse it.
	foreach (['archived', 'draft ', 'published  ', ' draft', 'Draft', "draft\t", ''] as $status) {
		$e = throws(\mysqli_sql_exception::class, fn() => $db->execute_query("INSERT INTO demo_articles (title, body, status, published_at) VALUES ('Title', 'Body', ?, '2026-01-01 10:00:00')", [$status]));
		check(\str_contains($e->getMessage(), 'chk_demo_articles_status'), \json_encode($status) . ': unexpected error: ' . $e->getMessage());
	}

	$db->query("INSERT INTO demo_articles (title, body) VALUES ('Title', 'Body')");
	$e = throws(\mysqli_sql_exception::class, fn() => $db->query("UPDATE demo_articles SET status = 'published' WHERE id = 1"));
	check(\str_contains($e->getMessage(), 'chk_demo_articles_published_at'), 'Unexpected error: ' . $e->getMessage());

	$db->query("UPDATE demo_articles SET status = 'published', published_at = '2026-01-01 10:00:00' WHERE id = 1");
	check(row($db, 1)['status'] === 'published', 'The exact value was not stored as given');
});


// -- 4. PublishArticle ---------------------------------------------------------

test('PublishArticle publishes a draft that PublishingPolicy allows', function () use ($db, $testApp): void {
	emptyTable($db);
	$app = $testApp->app();
	$id = (new ArticleRepository($app))->insertDraft('Title', body(MIN_WORDS));

	$result = (new PublishArticle($app))->execute($id);

	check($result === ['status' => 'published', 'article_id' => $id, 'reasons' => []], 'Unexpected result: ' . \json_encode($result));
	check(row($db, $id)['status'] === 'published', 'The row was not published');
});

test('PublishArticle returns not_found for a missing article', function () use ($db, $testApp): void {
	emptyTable($db);

	$result = (new PublishArticle($testApp->app()))->execute(42);

	check($result === ['status' => 'not_found', 'article_id' => 42, 'reasons' => []], 'Unexpected result: ' . \json_encode($result));
});

test('PublishArticle refuses with the reasons of PublishingPolicy and changes nothing', function () use ($db, $testApp): void {
	emptyTable($db);
	$app = $testApp->app();
	$articles = new ArticleRepository($app);

	$short = $articles->insertDraft('Short', body(MIN_WORDS - 1));
	$result = (new PublishArticle($app))->execute($short);
	check($result === ['status' => 'refused', 'article_id' => $short, 'reasons' => ['body_too_short']], 'Unexpected result: ' . \json_encode($result));
	check(row($db, $short)['status'] === 'draft', 'A refused draft was published');

	$published = $articles->insertDraft('Published', body(MIN_WORDS));
	$articles->markPublished($published);
	$before = row($db, $published);
	$result = (new PublishArticle($app))->execute($published);
	check($result === ['status' => 'refused', 'article_id' => $published, 'reasons' => ['not_draft']], 'Unexpected result: ' . \json_encode($result));
	check(row($db, $published) === $before, 'Refusing a published article changed it');
});

test('PublishArticle reports state_changed when the article is published between its read and its write', function () use ($db, $testApp): void {
	emptyTable($db);
	$app = $testApp->app(services: ['db' => InterruptedDb::class]);
	$id = (new ArticleRepository($app))->insertDraft('Title', body(MIN_WORDS));
	$competitorPublishedAt = '2026-01-01 12:00:00';

	// Right before the UPDATE of the Operation, a competing writer publishes the same article on
	// another connection: PublishingPolicy has approved a draft that is no longer one.
	$app->db->beforeWrite = static fn() => $db->execute_query("UPDATE demo_articles SET status = 'published', published_at = ? WHERE id = ?", [$competitorPublishedAt, $id]);

	$result = (new PublishArticle($app))->execute($id);

	check($result === ['status' => 'refused', 'article_id' => $id, 'reasons' => ['state_changed']], 'Unexpected result: ' . \json_encode($result));
	check(row($db, $id)['published_at'] === $competitorPublishedAt, 'The Operation overwrote the competing publish');
});


// -- 5. Optional multi-process check -------------------------------------------

$raceName = 'Concurrent PublishArticle calls publish a draft exactly once';

if (\getenv('CITOMNI_TEST_PARALLEL') !== '1') {
	skip($raceName, 'set CITOMNI_TEST_PARALLEL=1 to run multi-process checks');
} else {
	test($raceName, function () use ($db, $testApp, $directory): void {
		emptyTable($db);
		$id = (new ArticleRepository($testApp->app()))->insertDraft('Race', body(MIN_WORDS));

		$dir = $directory . '/race';
		\mkdir($dir);
		$procs = [];
		try {
			for ($n = 0; $n < RACE_WORKERS; $n++) {
				$procs[$n] = startWorker($dir, $n, $testApp->root, $id);
			}

			// Open the start gate only when every worker is connected and ready.
			$ready = waitForFiles(\array_map(static fn(int $n): string => "{$dir}/ready{$n}", \array_keys($procs)), 10.0);
			\touch("{$dir}/go");

			$exits = [];
			$deadline = \microtime(true) + 20.0;
			foreach ($procs as $n => $proc) {
				$exits[$n] = waitForExit($proc, $deadline);
				unset($procs[$n]);
			}

			$report = \implode('; ', \array_map(static fn(int $n): string => workerOutput($dir, $n), \array_keys($exits)));
			check($ready, 'Not every worker was ready within 10 seconds. ' . $report);
			check($exits === \array_fill(0, RACE_WORKERS, 0), 'Exit codes ' . \implode(', ', $exits) . '. ' . $report);

			$published = 0;
			foreach (\array_keys($exits) as $n) {
				$result = \json_decode((string)\file_get_contents("{$dir}/out{$n}"), true, 512, \JSON_THROW_ON_ERROR);
				if ($result['status'] === 'published') {
					++$published;
					continue;
				}
				// A loser either read the article after the winner's commit (not_draft)
				// or waited for the winner's row lock (state_changed).
				check($result['status'] === 'refused' && \in_array($result['reasons'], [['not_draft'], ['state_changed']], true), 'Unexpected result. ' . workerOutput($dir, $n));
			}

			check($published === 1, $published . ' workers published the article. ' . $report);
			check(row($db, $id)['status'] === 'published', 'The article is not published');
		} finally {
			// Only workers that an exception left behind are still listed.
			foreach ($procs as $proc) {
				\proc_terminate($proc);
				\proc_close($proc);
			}
		}
	});
}

done();
