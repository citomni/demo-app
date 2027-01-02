# Admin Controller

A Controller in the admin section. `README.md` applies except where this file says otherwise.

## Contract

- `class XController extends \CitOmni\Admin\Controller\AdminBaseController` (citomni/admin), not `BaseController`. `init()` and `hasAdminAccess()` are overridable for the Controller's own setup and access rule.
- To adapt an admin page of a package, prefer extending the package's Controller: The subclass inherits the setup and the access rule of the page. A Controller that extends `AdminBaseController` instead starts with the default rule, which can let in more. See Routes in `README.md` for the route entry.
- `AdminBaseController::init()` is the admin guard: it requires `$this->app->auth->checkStrict()`, then `hasAdminAccess()`, redirects to the login path when either fails, and finally sends the admin response headers. Never bypass, duplicate or weaken it. Its source is authoritative for the current behavior.

## init() and hasAdminAccess()

- Do not declare `init()` unless the Controller needs its own setup. When it does:
  1) Initialize state that `hasAdminAccess()` depends on, such as a Policy instance.
  2) Call `parent::init()` exactly once.
  3) Initialize state that assumes an authenticated, authorized admin.
- Override `hasAdminAccess()` when the admin area needs another access rule than the default, which lets in every role at or above cfg `admin.access_role` of citomni/admin. Base it on a known Policy, Auth or Role contract. Authentication and the admin headers stay enforced by `init()`. To move the threshold for every admin page, set `admin.access_role` in the app's cfg instead of overriding.

## Rules

- A form post starts with `$this->verifyPost($action, $returnPath)` of `AdminBaseController`: it refuses to run while CSRF protection is off, verifies the token with `$action` as log context, and sends a rejected post back to `$returnPath` with an error message and a 303 redirect. An action that answers JSON makes the same refusal itself and answers a rejected token with `jsonProblem()`.
- Successful form posts: a flash message and an explicit 303 redirect (Post/Redirect/Get). JSON only for routes that are explicitly AJAX or API endpoints.
- Every admin-facing text, flash messages included, comes from `txt` with the layer and an English default. New texts go into the app's language files; see [`language/`](../../../language/README.md). A package's keys and layers are read from its language files, never assumed.
- Authorization rules belong in Policies; do not invent authentication, authorization or reauthentication rules in the Controller.

## Templates

- Admin pages extend `admin/admin_layout.html@citomni/admin`, so every admin page shares the admin frame. They fill its blocks `meta_title`, `page_css`, `page_content` and `page_scripts`; `admin/basic-admin-page-template.html@citomni/admin` is the starting point.
- Forms use the shared form partials of citomni/admin: `{% include "partials/form_styles.html@citomni/admin" %}` in `page_css` and `{% include "partials/form_script.html@citomni/admin" %}` in `page_scripts`, with the page content inside an element of the class `admin-form`. The header comments of the two partials document their classes and data attributes. A list page renders `admin/admin-list-clientside.html@citomni/admin` as the route's template; its comment lists the variables it reads. A column with a stored moment has the type `moment`, and its rows hold the string of the `datetime` column: The list shows it in local time and sorts by what is stored. The other types show a value as the row has it. `\CitOmni\Admin\Util\ListCell` builds its badge cells, actions and header actions, with links relative to the public root.
- `AdminBaseController` has no render helper. An action that renders an admin page pulls the flash messages once and passes them under the names that the layout displays:

```php
$flash = $this->app->flash->pullAll();

$this->app->tplEngine->render($this->routeConfig['template_file'] . '@' . $this->routeConfig['template_layer'], [
	'articles'      => $articles,
	'flash_success' => $flash['msg']['success'] ?? [],
	'flash_info'    => $flash['msg']['info'] ?? [],
	'flash_warning' => $flash['msg']['warning'] ?? [],
	'errors'        => $flash['msg']['error'] ?? [],
]);
```

- A page below a list, such as an edit page, may pass its trail as `admin_breadcrumbs`, which the layout shows above the flash messages: A list of crumbs with `label` and `path`, where `path` goes through `$url()` and `null` marks the current page. Without it, the page shows no trail.

## Pattern

Placeholder names; replace them with the real ones.

```php
<?php
declare(strict_types=1);
/*
 * License header: see src/README.md.
 */

namespace App\Http\Controller;

use App\Operation\PublishArticle;
use CitOmni\Admin\Controller\AdminBaseController;
use CitOmni\Http\Util\PositiveInt;


/**
 * AdminArticleController: HTTP adapter for article administration.
 *
 * Gives admins the article actions that other clients may not take. Access belongs to the
 * admin base class, and domain decisions to Operations.
 *
 * Rules:
 * - Start every form post with verifyPost().
 * - Change state only through Operations.
 */
class AdminArticleController extends AdminBaseController {

	/**
	 * Publish one article and report the outcome through a flash message and a redirect.
	 *
	 * The decision belongs to PublishArticle. This action checks the request and translates
	 * the Operation's status for the browser, using Post/Redirect/Get so that a reload does
	 * not post again.
	 *
	 * Behavior:
	 * - Checks CSRF before anything else, through verifyPost(); see @throws.
	 * - 404 through httpError() when the id is no positive int.
	 * - Every other path ends in a 303 redirect to /admin/articles.html with one flash message:
	 *     - Error when the CSRF token is rejected. Nothing is published.
	 *     - Success when the article was published.
	 *     - Warning for every other status.
	 *
	 * @param  string  $id  Article id as captured by the route.
	 * @return never
	 * @throws \RuntimeException  When CSRF protection is disabled for this request method.
	 * @see \App\Operation\PublishArticle::execute()  The statuses behind the flash messages.
	 * @see \CitOmni\Http\Util\PositiveInt::parse()  What counts as a positive int.
	 */
	public function publish(string $id): never {
		$this->verifyPost('admin_article_publish', '/admin/articles.html');

		$articleId = PositiveInt::parse($id);

		if ($articleId === null) {
			$this->app->errorHandler->httpError(404, ['reason' => 'article_not_found']);
		}

		$result = (new PublishArticle($this->app))->execute($articleId);

		if ($result['status'] === PublishArticle::RESULT_PUBLISHED) {
			$this->app->flash->success($this->app->txt->get('article_published', 'admin_articles', 'app', 'Article published.'));
		} else {
			$this->app->flash->warning($this->app->txt->get('article_not_published', 'admin_articles', 'app', 'The article was not published.'));
		}

		$this->app->response->redirect('/admin/articles.html', 303);
	}

}
```
