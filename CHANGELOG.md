# Changelog

## Unreleased

### Breaking changes

- Server values are no longer copied into properties of `Request`. Read them with `getServerValue()` and the original `$_SERVER` key: `$request->remoteAddr` becomes `$request->getServerValue('REMOTE_ADDR')`. The `requestMethod`, `requestUri`, `requestUriSchema` and `serverProtocol` properties are still available. (CRUD-01)
- URL params and URL query params are now percent-decoded. Remove any `urldecode()` or `rawurldecode()` call from your handlers, otherwise the values are decoded twice. Decoded values can contain any character (such as `<`, `"` or `/`), so escape them before using them in HTML, and validate them before using them in file paths. (CRUD-03)

### Fixed

- `Request` and `Router` no longer create dynamic properties, which are deprecated since PHP 8.2. (CRUD-01)
- `RequestInterface` now declares `getUrlQueryParams()` instead of `getUrlQuery()`. The mismatch caused a fatal error when `Request` was loaded.
- A `/` or a second `?` in the query string no longer changes the route or cuts the parameter value. (CRUD-02)
- A query parameter without a value (`?aktiv`) no longer raises a warning, its value is an empty string. Parameters without a name are ignored. (CRUD-04)
