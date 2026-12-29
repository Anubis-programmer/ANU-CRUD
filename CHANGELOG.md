# Changelog

## 4.1.0 - 2026-12-29

### Added

- `CSRF_PROTECTION` setting: refuses the `POST`, `PUT`, `PATCH` and `DELETE` requests that a browser sends from another origin, with `403` and the `origin_not_allowed` code. The origins in `CORS_ALLOWED_ORIGINS` are let through. It is on in the starter `config.php`, but off if the setting is missing. To turn it on in an existing application, add `define('CSRF_PROTECTION', true);` to your `config.php`.
- `CORS_ALLOW_CREDENTIALS` setting: lets the origins in `CORS_ALLOWED_ORIGINS` send cookies, so session login works from another subdomain. It is off by default, and turning it on also turns on the CSRF protection.

## 4.0.0 - 2026-12-29

### Breaking changes

- The framework is now a Composer package, `anubis-programmer/anu-crud`, and its files are not copied into the application any more. The README describes the installation, the update and the move from a copied version. (CRUD-30)
- The classes are in the `AnuCrud` namespace. Add `use AnuCrud\Request;` and `use AnuCrud\Router;` to the files that use them. (CRUD-30)
- The classes are loaded by `vendor/autoload.php`. `Request.php` no longer includes `RequestInterface.php`, and the starter `app.php` no longer defines `CORE_PATH`. (CRUD-30)
- The settings moved from `core/config.php` to `config.php` in the project folder. (CRUD-30)

### Fixed

- A space (`%20`) in the path no longer returns `403` under Apache. Update the `app/` rule in your own `.htaccess`: `RewriteRule ^app/ app.php [L]`. The `q` query parameter is not set any more, the framework never used it. (CRUD-29)

## 3.0.0 - 2026-12-29

### Breaking changes

- **Security:** the web root is now the `public/` folder, which contains only `.htaccess`, `app.php` and `index.php`. Before, the web server could also serve the git history, the configuration, `data/` and `vendor/`. (CRUD-28) To upgrade:
  - Move your `.htaccess`, `app.php`, `index.php` and the files that the browser loads directly (CSS, JavaScript, images) into `public/`. Do not leave a copy in the project folder.
  - Point the `DocumentRoot` of your virtual host to `public/`. Until you do this, the project files stay reachable.
  - In `app.php`, use `define('BASE_PATH', dirname(__DIR__) . '/');`.
  - Check the relative file paths in your code, because they can now start from `public/`. Use `BASE_PATH` or `DATA_PATH` instead.
  - Files in `data/` no longer have a URL. If the browser needs them, send them from a handler.

## 2.0.0 - 2026-12-29

### Breaking changes

- The router no longer handles the request in its destructor. Add `$router->run();` to the last line of your `app.php`, otherwise every response is empty. `run()` replaces the public `resolve()` method. (CRUD-09)
- Server values are no longer copied into properties of `Request`. Read them with `getServerValue()` and the original `$_SERVER` key: `$request->remoteAddr` becomes `$request->getServerValue('REMOTE_ADDR')`. The `requestMethod`, `requestUri`, `requestUriSchema` and `serverProtocol` properties are still available. (CRUD-01)
- URL params and URL query params are now percent-decoded. Remove any `urldecode()` or `rawurldecode()` call from your handlers, otherwise the values are decoded twice. Decoded values can contain any character (such as `<`, `"` or `/`), so escape them before using them in HTML, and validate them before using them in file paths. (CRUD-03)
- The `404` response now has a JSON body in the common error format, it was empty before. (CRUD-06)
- The output of a handler is buffered until the handler returns. A handler that streams its response must call `ob_end_flush()` first. (CRUD-06)
- A `POST` or `PUT` request whose body is not a JSON object or array now returns `400`, and the handler does not run. This includes forms and files sent with `PUT`, because PHP only parses forms for `POST`. Their content was silently dropped from `getBody()` before. A missing body is still valid. (CRUD-05)
- `RequestInterface` has a new method, `hasValidBody()`. (CRUD-05)
- A request to a known route with a method that is not registered for it now returns `405` with an `Allow` header, it was `404` before. (CRUD-07)
- No `Access-Control-Allow-Origin: *` header is sent any more. If another domain calls your API from a browser, add its origin to `CORS_ALLOWED_ORIGINS` in `core/config.php`. (CRUD-14)
- `RequestInterface` has a new method, `getServerValue()`. (CRUD-14)
- HTTP method names are case-sensitive now, as in the HTTP standard: a `put` request no longer reaches a `PUT` route. Such a request skipped the body check before. (CRUD-21)
- URL params, URL query params and `$request->requestUri` are now raw values, they are no longer HTML-escaped (`O'Neil` arrived as `O&#039;Neil` before). Escape them with `htmlspecialchars()` where you print HTML, and use prepared statements for SQL. Values saved to a database by an earlier version can contain escaped text. (CRUD-26)
- `index.php` replaces `index.html` as the entry point of the UI. Rename your `index.html` to `index.php`, delete the old file, and update your `.htaccess`. If your HTML contains `<?` (such as `<?xml`), check that PHP does not run it. (CRUD-27)
- A `POST` form that has fields but no `data` field now returns `400`, the fields were silently lost before. This includes a JSON body sent without the `Content-Type: application/json` header. A handler that read such fields from `$_POST` must get them in the `data` field.
- Registering an unsupported method (such as `$router->gte()`) now throws a `BadMethodCallException`. It changed the status of other responses to `405` before.
- The `/app/` prefix is case-sensitive in `.htaccess`. Remove the `NC` flag from your own copy too.

### Added

- `HEAD` requests run the `GET` handler and get a response without a body. `Allow` lists `HEAD` where `GET` is registered.
- `PATCH` support: `$router->patch()`. The request body works the same way as for `PUT`. (CRUD-25)
- `$router->before()`: a hook that runs before every handler and can stop the request. The matched route is available as `$request->matchedRoute`. (CRUD-21)
- `CORS_ALLOWED_ORIGINS` setting: the list of origins that can read the responses. (CRUD-14)
- `OPTIONS` requests to a known route are answered with `204` and an `Allow` header, including the CORS preflight headers for allowed origins. The `Allow` header of a `405` response lists `OPTIONS` too. (CRUD-14)

### Fixed

- `Request` and `Router` no longer create dynamic properties, which are deprecated since PHP 8.2. (CRUD-01)
- `RequestInterface` now declares `getUrlQueryParams()` instead of `getUrlQuery()`. The mismatch caused a fatal error when `Request` was loaded.
- A `/` or a second `?` in the query string no longer changes the route or cuts the parameter value. (CRUD-02)
- A query parameter without a value (`?aktiv`) no longer raises a warning, its value is an empty string. Parameters without a name are ignored. (CRUD-04)
- An uncaught exception or PHP `Error` in a handler now returns `500` in the common error format, without internal details. The details are written to the PHP error log. (CRUD-06)
- `BASE_URI` (`app`) is removed only from the start of the path, so `/app/forms/app` reaches `/forms/:forms` with `forms = "app"`. (CRUD-08)
- **Security:** a handler no longer runs after `exit`. An access check in `app.php` that ended with `exit` did not stop the request before. (CRUD-09)
- An uncaught exception in `app.php` after `new Router(...)` now returns `500` in the common error format, without internal details. It returned `200` before.
