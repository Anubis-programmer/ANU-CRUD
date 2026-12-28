# Changelog

## Unreleased

### Breaking changes

- Server values are no longer copied into properties of `Request`. Read them with `getServerValue()` and the original `$_SERVER` key: `$request->remoteAddr` becomes `$request->getServerValue('REMOTE_ADDR')`. The `requestMethod`, `requestUri`, `requestUriSchema` and `serverProtocol` properties are still available. (CRUD-01)

### Fixed

- `Request` and `Router` no longer create dynamic properties, which are deprecated since PHP 8.2. (CRUD-01)
- `RequestInterface` now declares `getUrlQueryParams()` instead of `getUrlQuery()`. The mismatch caused a fatal error when `Request` was loaded.
- A `/` or a second `?` in the query string no longer changes the route or cuts the parameter value. (CRUD-02)
