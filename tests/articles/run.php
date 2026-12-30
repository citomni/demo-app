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
use App\Policy\PublishingPolicy;
use App\Repository\ArticleRepository;
use CitOmni\Testing\TempDir;
use CitOmni\Testing\TestApp;

/*
 * Isolated suite for the article example: the decisions of PublishingPolicy, and
 * the argument guards of ArticleRepository and PublishArticle.
 *
 * The app has no provider, so it has no db service. Code that reached the database
 * would throw "Unknown app component: app->db" instead of the expected exception, so
 * the guard cases also prove that invalid input never reaches persistence.
 *
 * Usage:
 *   php tests/articles/run.php
 *
 * Notes:
 * - Needs vendor/ from "composer install", with citomni/testing.
 */

if (\PHP_SAPI !== 'cli') {
	throw new \RuntimeException('CLI only.');
}

\set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline): bool {
	// Respects @, as the error handler of an app does.
	if ((\error_reporting() & $errno) === 0) {
		return false;
	}

	throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
});

require \dirname(__DIR__) . '/autoload.php';
require \dirname(__DIR__) . '/Support/cases.php';


/** Word minimum in the cfg of the suite. */
const MIN_WORDS = 5;

$testApp = new TestApp(TempDir::create('demo_app_articles') . '/app', [], [
	'articles' => ['min_words_to_publish' => MIN_WORDS],
]);


/**
 * Build the article fields that PublishingPolicy::refusalReasons() takes.
 *
 * @param  string  $status  Stored status.
 * @param  int  $words  Number of words in the body.
 * @return array{status:string,body:string}
 */
function article(string $status, int $words): array {
	return ['status' => $status, 'body' => \trim(\str_repeat('word ', $words))];
}


// -- 1. PublishingPolicy -------------------------------------------------------
// The reason codes are compared as strings on purpose: They are a public vocabulary,
// so renaming one is a breaking change.

test('PublishingPolicy allows a draft that reaches the word minimum', function () use ($testApp): void {
	$policy = new PublishingPolicy($testApp->app());

	check($policy->refusalReasons(article('draft', MIN_WORDS)) === [], 'A draft with exactly the minimum was refused');
	check($policy->refusalReasons(article('draft', MIN_WORDS + 1)) === [], 'A draft above the minimum was refused');
});

test('PublishingPolicy refuses a draft below the word minimum with body_too_short', function () use ($testApp): void {
	$policy = new PublishingPolicy($testApp->app());

	check($policy->refusalReasons(article('draft', MIN_WORDS - 1)) === ['body_too_short'], 'A draft one word short was not refused');
	check($policy->refusalReasons(article('draft', 0)) === ['body_too_short'], 'An empty draft was not refused');
});

test('PublishingPolicy refuses every status but draft with not_draft', function () use ($testApp): void {
	$policy = new PublishingPolicy($testApp->app());

	check($policy->refusalReasons(article('published', MIN_WORDS)) === ['not_draft'], 'A published article was not refused');
	check($policy->refusalReasons(article('archived', MIN_WORDS)) === ['not_draft'], 'An unknown status was not refused');
});

test('PublishingPolicy lists every reason, in check order', function () use ($testApp): void {
	$reasons = (new PublishingPolicy($testApp->app()))->refusalReasons(article('published', 1));

	check($reasons === ['not_draft', 'body_too_short'], 'Unexpected reasons: ' . \implode(', ', $reasons));
});

test('PublishingPolicy reads the word minimum from cfg articles.min_words_to_publish', function () use ($testApp): void {
	check((new PublishingPolicy($testApp->app(['articles' => ['min_words_to_publish' => 3]])))->refusalReasons(article('draft', 3)) === [], 'Minimum 3 refused 3 words');
	check((new PublishingPolicy($testApp->app(['articles' => ['min_words_to_publish' => 4]])))->refusalReasons(article('draft', 3)) === ['body_too_short'], 'Minimum 4 allowed 3 words');
});


// -- 2. Argument guards --------------------------------------------------------

test('ArticleRepository rejects ids and limits below 1 before it reaches the database', function () use ($testApp): void {
	$articles = new ArticleRepository($testApp->app());

	throws(\InvalidArgumentException::class, fn() => $articles->findById(0));
	throws(\InvalidArgumentException::class, fn() => $articles->findPublishedById(0));
	throws(\InvalidArgumentException::class, fn() => $articles->markPublished(-1));
	throws(\InvalidArgumentException::class, fn() => $articles->listPublished(0));
	throws(\InvalidArgumentException::class, fn() => $articles->listDrafts(0));
});

test('ArticleRepository rejects an empty or too long title before it reaches the database', function () use ($testApp): void {
	$articles = new ArticleRepository($testApp->app());

	throws(\InvalidArgumentException::class, fn() => $articles->insertDraft('', 'Body'));
	throws(\InvalidArgumentException::class, fn() => $articles->insertDraft(" \t ", 'Body'));

	// 201 two-byte characters: The limit counts characters, not bytes.
	throws(\InvalidArgumentException::class, fn() => $articles->insertDraft(\str_repeat('é', 201), 'Body'));
});

test('PublishArticle rejects an article id below 1 with its own guard', function () use ($testApp): void {
	$publish = new PublishArticle($testApp->app());

	foreach ([0, -1] as $articleId) {
		$e = throws(\InvalidArgumentException::class, fn() => $publish->execute($articleId));

		// ArticleRepository::findById() rejects the same id with the same exception,
		// so only the throw site shows that the Operation checked it first.
		check(\basename($e->getFile()) === 'PublishArticle.php', 'Thrown by ' . \basename($e->getFile()) . ', not by PublishArticle');
	}
});

done();
