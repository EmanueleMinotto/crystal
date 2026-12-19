Crystal can send [CORS](https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS) headers, so JavaScript on other origins can call your API.
It's off by default: enable it at the top of `index.php`, before any output:

```php
$mf = require __DIR__.'/crystal.php';

$mf('cors')->enable([
    'origins' => ['https://app.example.com'],
    'paths' => '/api/.*',
]);

$mf->get('/api/users', function () {
    return ['users' => []];
});
```

JavaScript on `https://app.example.com` can now call the API:

```js
const response = await fetch('https://api.example.com/api/users');
const data = await response.json();
```

Requests from an allowed origin get the headers on every response of the matching paths, [[Errors]] responses included, so the client reads the error instead of a generic CORS failure.
Other origins get no CORS headers, and the browser blocks them.

## Options

| Option | Default | Description |
| --- | --- | --- |
| `origins` | `[]` | allowed origins, like `https://example.com`, `https://*.example.com` (any subdomain) or `*` (any origin) |
| `methods` | `[]` | allowed methods of preflight requests; the requested one when empty |
| `headers` | `[]` | allowed request headers of preflight requests; the requested ones when empty |
| `expose` | `[]` | response headers readable by the client, like `X-Total-Count` |
| `credentials` | `false` | allow cookies and the `Authorization` header |
| `max_age` | `0` | seconds the browser can cache the preflight response, `0` to not send it |
| `paths` | `.*` | regular expression of the paths, relative to the base path like routes |

Unknown options throw `InvalidArgumentException`, so typos don't go unnoticed.

### Common configurations

```php
// a public API, readable from any website
$mf('cors')->enable([
    'origins' => ['*'],
    'paths' => '/api/.*',
]);

// a single page application on another domain, using cookies and the Authorization header
$mf('cors')->enable([
    'origins' => ['https://app.example.com', 'https://*.preview.example.com'],
    'credentials' => true,
    'expose' => ['Link', 'X-RateLimit-Remaining'],
    'max_age' => 3600,
    'paths' => '/api/.*',
]);
```

With `credentials` browsers reject `*`, so the request's origin is sent instead. `Vary: Origin` is added when the response depends on the origin.

## Preflight requests

Browsers send an `OPTIONS` request before "non-simple" requests (like JSON `POST` or requests with `Authorization`).
You don't define `OPTIONS` routes: with CORS enabled, when routes match the path but not `OPTIONS`, the router answers `204` with `Allow` and the CORS headers.
Without CORS, `OPTIONS` is handled like any other method. Routes matching `OPTIONS` run as usual, and an unmatched path is a 404 (see [[Errors]]).

## Inspecting the headers

```php
$cors = $mf('cors');

$cors->isEnabled();
$cors->isPreflight(); // OPTIONS request with the Origin and Access-Control-Request-Method headers
$cors->headers();     // headers of the current request, name => value
```
