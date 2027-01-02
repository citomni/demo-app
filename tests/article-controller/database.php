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

use CitOmni\Testing\TempDir;
use CitOmni\Testing\TestApp;
use CitOmni\Testing\TestDatabase;

/*
 * Database suite for ArticleController over HTTP: the status, the format and the content of its
 * answers. The requests go to an app with the real App, the real Registries, and the routes, the
 * templates and the texts of this app.
 *
 * The run creates one database, citomni_test_demo_app_article_controller_{random}, imports the
 * schema of the app and that of citomni/demo-provider, whose notices are on every page, and drops
 * only that database.
 *
 * Usage:
 *   php tests/article-controller/database.php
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


/** Files of the app that the suite uses, relative to the app root. The app under test gets copies. */
const APP_FILES = [
	'config/citomni_http_routes.php',
	'config/citomni_http_routes.dev.php',
	'language/en/articles.php',
	'language/en/contact.php',
	'templates/public/article.html',
	'templates/public/articles.html',
	'templates/public/drafts.html',
	'templates/public/layout.html',
];

/** Ids that a route takes and that are no positive int. Cast to int, the first two are 7 and 8. */
const NO_POSITIVE_INTS = ['07', '08', '0', '9223372036854775808', '99999999999999999999'];


// -- 1. The app ----------------------------------------------------------------

$root = \dirname(__DIR__, 2);
$directory = TempDir::create('demo_app_article_controller');

foreach (APP_FILES as $file) {
	$copy = $directory . '/files/' . $file;

	if (!\is_dir(\dirname($copy))) {
		\mkdir(\dirname($copy), 0700, true);
	}

	\copy($root . '/' . $file, $copy);
}

$database = TestDatabase::create('demo_app_article_controller');
$database->import((string)\file_get_contents($root . '/sql/citomni_demo-app.sql'));
$database->import((string)\file_get_contents($root . '/vendor/citomni/demo-provider/sql/citomni_demo-provider.sql'));

$app = new TestApp($directory . '/app', [
	\CitOmni\Infrastructure\Boot\Registry::class,
	\CitOmni\DemoProvider\Boot\Registry::class,
], [
	'locale'   => ['language' => 'en', 'timezone' => 'Europe/Copenhagen'],
	'articles' => ['min_words_to_publish' => 3, 'words_per_minute' => 200],
], database: $database, files: $directory . '/files');
$server = $app->serve(\dirname(__DIR__) . '/autoload.php');


// -- 2. Helpers ----------------------------------------------------------------

/**
 * Give a case its articles: 7 is published, on 4 May in UTC and on 5 May in the timezone of the app,
 * and 8 is a draft that has enough words to be published.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @return void
 */
function articles(\mysqli $db): void {
	$db->query('DELETE FROM demo_articles');
	$db->query("INSERT INTO demo_articles (id, title, body, status, published_at) VALUES
		(7, 'Fish & chips', 'Crisp <b>batter</b>.\nSalt and vinegar.', 'published', '2026-05-04 23:30:00'),
		(8, 'Mushy peas', 'Not finished yet.', 'draft', NULL)");
}


/**
 * Read the stored status of the draft.
 *
 * @param  \mysqli  $db  Connection to the test database.
 * @return string
 */
function draftStatus(\mysqli $db): string {
	return $db->query('SELECT status FROM demo_articles WHERE id = 8')->fetch_column();
}


/**
 * Read the publish form of the draft list as the request that a browser makes of it.
 *
 * @param  array{status:int,headers:array<string,string>,body:string}  $list  Answer with the draft list.
 * @param  string  $origin  Origin of the app.
 * @return array{path:string,headers:array<string,string>,body:string}
 * @throws \App\Tests\Support\CheckFailed  When the list has no publish form.
 */
function publishForm(array $list, string $origin): array {
	check(\preg_match('~<form method="post" action="' . \preg_quote($origin, '~') . '([^"]+)">\s*<input type="hidden" name="_csrf" value="([^"]+)">~', $list['body'], $form) === 1, 'The draft list has no publish form');

	return [
		'path'    => $form[1],
		'headers' => [
			'Cookie'       => \explode(';', $list['headers']['set-cookie'], 2)[0],
			'Content-Type' => 'application/x-www-form-urlencoded',
			'Origin'       => $origin,
		],
		'body'    => \http_build_query(['_csrf' => \html_entity_decode($form[2])]),
	];
}


// Sends a request, and fails the case unless the answer has the status and the media type and the
// app has logged no error.
$ask = static function (string $method, string $path, int $status, string $type, array $headers = [], string $body = '') use ($app, $server): array {
	$answer = $server->request($method, $path, $headers, $body);
	$errors = $app->errors();
	check($errors === [], $method . ' ' . $path . ' logged ' . \implode(' | ', $errors));

	$got = $answer['status'] . ' ' . ($answer['headers']['content-type'] ?? 'without a type');
	check($got === $status . ' ' . $type . '; charset=UTF-8', $method . ' ' . $path . ' was answered with ' . $got);

	return $answer;
};


// -- 3. Reading ----------------------------------------------------------------

test('The front page and /articles.json list the published articles, and no draft', function () use ($ask, $database): void {
	articles($database->connection);

	$page = $ask('GET', '/', 200, 'text/html')['body'];
	check(\str_contains($page, '/article/7.html">Fish &amp; chips</a>') && !\str_contains($page, 'Mushy peas'), 'The front page lacks the article, or shows the draft');
	check(\str_contains($page, 'datetime="2026-05-04 23:30:00Z">5 May 2026</time>'), 'The front page lacks the local date');

	$list = $ask('GET', '/articles.json', 200, 'application/json')['body'];
	check(\json_decode($list, true) === ['ok' => true, 'result' => [['id' => 7, 'title' => 'Fish & chips', 'published_at' => '2026-05-04T23:30:00Z']]], '/articles.json: ' . $list);
});

test('A published article answers 200 as a page, as JSON and as plain text', function () use ($ask, $database): void {
	articles($database->connection);

	$page = $ask('GET', '/article/7.html', 200, 'text/html')['body'];
	check(\str_contains($page, '<h1>Fish &amp; chips</h1>') && \str_contains($page, 'Crisp &lt;b&gt;batter&lt;/b&gt;.') && \str_contains($page, '1 min read'), 'The page lacks the escaped title, the escaped body or the reading time');
	check(\str_contains($page, 'datetime="2026-05-04 23:30:00Z">5 May 2026</time>'), 'The page lacks the local date');

	$json = $ask('GET', '/article/7.json', 200, 'application/json')['body'];
	check(\json_decode($json, true) === ['ok' => true, 'result' => ['id' => 7, 'title' => 'Fish & chips', 'body' => "Crisp <b>batter</b>.\nSalt and vinegar.", 'published_at' => '2026-05-04T23:30:00Z']], 'The JSON: ' . $json);

	$text = $ask('GET', '/article/7.txt', 200, 'text/plain');
	check($text['body'] === "Fish & chips\n\nCrisp <b>batter</b>.\nSalt and vinegar.\n", 'The text: ' . $text['body']);
	check(\str_contains($text['headers']['x-robots-tag'] ?? '', 'noindex'), 'The text may be indexed');
});

test('An id without a published article answers 404 in the format of its path: a page, a problem document or plain text', function () use ($ask, $database): void {
	articles($database->connection);

	// The draft, an article that does not exist, and the ids that are none.
	foreach (['8', '99', ...NO_POSITIVE_INTS] as $id) {
		$ask('GET', '/article/' . $id . '.html', 404, 'text/html');

		$json = $ask('GET', '/article/' . $id . '.json', 404, 'application/problem+json')['body'];
		$problem = \json_decode($json, true);
		check([$problem['title'], $problem['status'], $problem['detail']] === ['Not Found', 404, 'No published article has this id.'], 'The problem document of ' . $id . ': ' . $json);

		$text = $ask('GET', '/article/' . $id . '.txt', 404, 'text/plain')['body'];
		check($text === 'The article does not exist.', 'The text of ' . $id . ': ' . $text);
	}
});


// -- 4. Publishing -------------------------------------------------------------

test('The publish form of the draft list publishes the draft and leads back to the list with a 303, and the list says so', function () use ($ask, $database, $server): void {
	articles($database->connection);
	$form = publishForm($ask('GET', '/drafts.html', 200, 'text/html'), $server->origin);

	$answer = $ask('POST', $form['path'], 303, 'text/html', $form['headers'], $form['body']);
	check($answer['headers']['location'] === $server->origin . '/drafts.html', 'It leads to ' . $answer['headers']['location']);
	check(draftStatus($database->connection) === 'published', 'The draft is not published');

	$list = $ask('GET', '/drafts.html', 200, 'text/html', $form['headers'])['body'];
	check(\str_contains($list, '<p class="flash flash-success">The article was published.</p>') && !\str_contains($list, 'Mushy peas'), 'The list does not say so, or still has the draft');
});

test('The JSON of an article gives the moment at which it was published', function () use ($ask, $database, $server): void {
	articles($database->connection);
	$form = publishForm($ask('GET', '/drafts.html', 200, 'text/html'), $server->origin);
	$ask('POST', $form['path'], 303, 'text/html', $form['headers'], $form['body']);

	$publishedAt = \json_decode($ask('GET', '/article/8.json', 200, 'application/json')['body'], true)['result']['published_at'];
	check(\str_ends_with($publishedAt, 'Z') && \abs(\time() - \strtotime($publishedAt)) <= 5, 'Published at ' . \gmdate('c') . ', and the JSON says ' . $publishedAt);
});

test('A post to publish answers 404 to an id that is no positive int, and publishes nothing', function () use ($ask, $database, $server): void {
	articles($database->connection);
	$form = publishForm($ask('GET', '/drafts.html', 200, 'text/html'), $server->origin);

	// With the token of the page, so that nothing but the id is wrong.
	foreach (NO_POSITIVE_INTS as $id) {
		$ask('POST', '/article/' . $id . '/publish', 404, 'text/html', $form['headers'], $form['body']);
	}

	check(draftStatus($database->connection) === 'draft', 'The draft is published');
});

test('A post with a token that the app has not given out leads back to the list with a 303 and an error, and publishes nothing', function () use ($ask, $database, $server): void {
	articles($database->connection);
	$form = publishForm($ask('GET', '/drafts.html', 200, 'text/html'), $server->origin);

	$answer = $ask('POST', $form['path'], 303, 'text/html', $form['headers'], '_csrf=forged');
	check($answer['headers']['location'] === $server->origin . '/drafts.html', 'It leads to ' . $answer['headers']['location']);
	check(draftStatus($database->connection) === 'draft', 'The draft is published');

	$list = $ask('GET', '/drafts.html', 200, 'text/html', $form['headers'])['body'];
	check(\str_contains($list, '<p class="flash flash-error">The form expired. Try again.</p>'), 'The list does not show the error');
});

test('A post to publish an article that does not exist, or one that is published, leads back to the list with a 303 and a message', function () use ($ask, $database, $server): void {
	articles($database->connection);
	$form = publishForm($ask('GET', '/drafts.html', 200, 'text/html'), $server->origin);

	foreach (['99' => '<p class="flash flash-error">The article does not exist.</p>', '7' => '<p class="flash flash-warning">The article was not published.</p>'] as $id => $message) {
		$answer = $ask('POST', '/article/' . $id . '/publish', 303, 'text/html', $form['headers'], $form['body']);
		check($answer['headers']['location'] === $server->origin . '/drafts.html', $id . ' leads to ' . $answer['headers']['location']);

		$list = $ask('GET', '/drafts.html', 200, 'text/html', $form['headers'])['body'];
		check(\str_contains($list, $message), 'The list does not show the message for ' . $id);
	}
});

done();
