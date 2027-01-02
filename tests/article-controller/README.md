# Article controller suite

Checks over HTTP for `\App\Http\Controller\ArticleController`: the status, the format and the content of what every action answers. The requests go to an app with the real `App` and the real Registries, which has the routes, the templates and the texts of this app.

```
php tests/article-controller/database.php
```

Expected: `8 passed, 0 failed`

The suite needs `vendor/` from `composer install`, with citomni/testing, and a MySQL/MariaDB server. It connects as `citomni_test` to `127.0.0.1:3306` over TCP, with the password from `CITOMNI_TEST_PASSWORD`; when it is not set, no password is sent. The [README of citomni/testing](https://github.com/citomni/testing#the-user-of-the-test-databases) says how to create the user. Without the package, the server or the user, the suite fails; nothing is skipped.

## How it works

[`TestApp`](https://github.com/citomni/testing#testapp) makes an app of citomni/infrastructure and citomni/demo-provider and serves it with PHP's built-in web server. The suite gives it copies of the files that `APP_FILES` lists, so a route, a template or a text that no longer fits the Controller fails a check. The cfg comes from the suite and from the baselines of the Registries, never from `config/`. A `TestApp` runs in dev, where the app routes its draft list and its publish action.

Each run creates a database of its own, `citomni_test_demo_app_article_controller_<random>`, and drops only that one. It has the schema of the app and that of citomni/demo-provider, whose notices the layout shows on every page. Every check starts with the same two articles: 7 is published, and 8 is a draft with enough words to be published. The app is in Europe/Copenhagen, where the article was published on the day after the one that it has in UTC, so a page that does not convert its time has the wrong date.

Every request also checks that the app has logged no error, PHP warnings included.

## Checks

| Check | Covers |
|---|---|
| The front page and /articles.json list the published articles, and no draft | `index()` and `indexJson()`: 200; a page with the escaped title, a link and the local date; the JSON document, whose time is in UTC and says so |
| A published article answers 200 as a page, as JSON and as plain text | `show()`: escaped title and body, reading time, local date. `showJson()`: the whole document. `showText()`: title, blank line and body, `noindex` |
| An id without a published article answers 404 in the format of its path: a page, a problem document or plain text | `show()`, `showJson()` and `showText()` with a draft, a missing article, 0, a leading zero and two numbers above `PHP_INT_MAX`; title, status and detail of the problem document; the translated text |
| The publish form of the draft list publishes the draft and leads back to the list with a 303, and the list says so | `drafts()` and `publish()`: the form with its CSRF token, the redirect, the stored status, the message |
| The JSON of an article gives the moment at which it was published | `publish()` and `showJson()`: `NOW()` of the database session, and the `Z` |
| A post to publish answers 404 to an id that is no positive int, and publishes nothing | `publish()` with the ids above and the token of the page, among them the id of the draft with a leading zero |
| A post with a token that the app has not given out leads back to the list with a 303 and an error, and publishes nothing | The CSRF check |
| A post to publish an article that does not exist, or one that is published, leads back to the list with a 303 and a message | How `not_found` and `refused` of `PublishArticle` are shown |

Which drafts may be published, and what publishing stores, is covered by the [articles suite](../articles/README.md).

`php tests/run.php` runs every suite in the app.
