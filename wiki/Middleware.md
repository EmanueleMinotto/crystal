A middleware runs code before and after a route callback, or returns another response instead of calling it.
It receives the [[request|Request Response]] and the next handler, and returns a response:

```php
$securityHeaders = function ($request, callable $next) {
    $response = $next(); // invokes the callback

    return $response
        ->setHeader('X-Frame-Options', 'DENY')
        ->setHeader('X-Content-Type-Options', 'nosniff');
};

$mf->get('/', $mf('middleware')->wrap(function () {
    echo 'Home';
}, $securityHeaders));
```

## Using middlewares

`$mf('middleware')->wrap($callback, ...$middlewares)` returns the wrapped callback; the first middleware is the outermost.
Route parameters and injected services keep working, and middlewares read the parameters with `$request->param('id')`.

```php
$mf->get('/posts/{id:[0-9]+}', $mf('middleware')->wrap(function (int $id, $database) {
    return $database->read('posts', $id);
}, $maintenance, $securityHeaders));
```

To share middlewares between routes, use a group (see [[Routing]]):

```php
$mf('router')->group('/admin', function ($route) {
    $route->get('', $dashboard);
    $route->get('/users', $listUsers);
}, [$securityHeaders, $mf('auth')->middleware('admin')]);
```

## Examples

Returning a response without calling `$next()` stops the request:

```php
$maintenance = function ($request, callable $next) use ($mf) {
    if (is_file(__DIR__.'/maintenance.flag')) {
        return $mf('response')->setStatus(503)->setHeader('Retry-After', '600')->setBody('Back soon!');
    }

    return $next();
};
```

A middleware can pass a value to the callback with a request attribute:

```php
$currentTeam = function ($request, callable $next) use ($mf) {
    $team = $mf('database')->read('teams', ['slug' => $request->param('team')]);

    if (is_null($team)) {
        $mf('errors')->abort(404, 'Team not found');
    }

    $request->setAttribute('team', $team);

    return $next();
};

$mf->get('/teams/{team}/members', $mf('middleware')->wrap(function ($request, $database) {
    return $database->select('members', '*', ['team_id' => $request->attribute('team')['id']]);
}, $currentTeam));
```

## Built-in middlewares

```php
$mf('auth')->middleware();            // 401 for guests
$mf('auth')->middleware('post:edit'); // 403 when the gate denies
$mf('csrf')->middleware();            // 403 for invalid CSRF tokens
$mf('limiter')->middleware(60, 60);   // 429 after 60 requests per minute for each IP address
```

See [[Authentication]], [[CSRF]] and [[Rate Limiting]].

## HTTP middlewares

The `http` service has eight middlewares:

`index.php`:

```php
<?php

$mf = require __DIR__.'/crystal.php';

$mf('errors')->enable();

$http = $mf('http');

$mf->get('/', $mf('middleware')->wrap(function () {
    echo 'Home';
}, $http->maintenance(__DIR__.'/maintenance.flag'), $http->compress(), $http->cache(300)));
```

The order matters: put `maintenance()` first, so the others don't run during the maintenance.

### `maintenance($flag, $retryAfter = 600, $allow = [])`

Answers `503` with a `Retry-After` header while the file `$flag` exists: `touch maintenance.flag` starts the maintenance, `rm maintenance.flag` ends it.
The addresses in `$allow` still see the application.
The page is the one of the [[Errors]] service, so `setRenderer()` can show your own.

### `compress($minSize = 1024, $level = 6)`

Compresses the body with gzip when the client accepts it, and adds `Content-Encoding` and `Vary`.
It skips small bodies, responses already encoded or without a body, and types that don't compress (only text, JSON, JavaScript, XML and SVG are compressed).
It needs the `zlib` extension, and most webservers compress by themselves: enable it in one place only.

### `security($options = [])`

Adds the headers that make browsers safer; `false` disables one, and the headers already set by the callback are kept.

| Option | Default | Header |
| --- | --- | --- |
| `nosniff` | `true` | `X-Content-Type-Options: nosniff` |
| `referrer` | `strict-origin-when-cross-origin` | `Referrer-Policy` |
| `frame` | `SAMEORIGIN` | `X-Frame-Options` (`DENY` or `SAMEORIGIN`) |
| `hsts` | `15552000` | `Strict-Transport-Security` in seconds, on HTTPS only; `subdomains` and `preload` add the matching flags |
| `csp` | `false` | `Content-Security-Policy`, an array of directives or a string; `csp_report_only` sends the report-only header |
| `permissions` | `false` | `Permissions-Policy`, like `['camera' => [], 'geolocation' => ['self']]` |
| `coop`, `corp` | `false` | `Cross-Origin-Opener-Policy`, `Cross-Origin-Resource-Policy` |
| `fetch_metadata` | `false` | `403` for cross-site requests that aren't navigations |

The `{nonce}` source of a policy becomes a new `'nonce-...'` value for every request, also available as `$request->attribute('csp_nonce')`:

```php
$policy = $http->security([
    'csp' => ['default-src' => ["'self'"], 'script-src' => ["'self'", '{nonce}'], 'object-src' => ["'none'"]],
    'hsts' => 31536000,
    'subdomains' => true,
]);

$mf->get('/', $mf('middleware')->wrap(function ($request) {
    echo '<script nonce="', htmlspecialchars($request->attribute('csp_nonce')), '">console.log("hi")</script>';
}, $policy));
```

Use a group to apply it to every route.
The [[Errors]] pages don't get these headers (exceptions are handled outside the middlewares): send them from the webserver too if you need them.
Start with `csp_report_only` to see what a policy would block.

### `idempotent($ttl = 86400, $options = [])`

Makes requests that create things safe to retry, like a payment sent twice after a timeout (IETF draft [Idempotency-Key](https://datatracker.ietf.org/doc/draft-ietf-httpapi-idempotency-key-header/)).
The first request with an `Idempotency-Key` runs the callback and its response is stored for `$ttl` seconds; the repeated ones get the stored response (with `Idempotent-Replayed: true`).

```php
$mf->post('/orders', $mf('middleware')->wrap(function ($request, $database, $response) {
    $id = $database->create('orders', $request->validate(['product' => ['required', 'string']]));

    return $response->created(['id' => $id], '/orders/'.$id);
}, $http->idempotent()));
```

```bash
curl -X POST localhost:8080/orders -H 'Idempotency-Key: 8e03978e-40d5-43e8-bc93-6894a57f9324' -d '{"product":"book"}'
```

-   only `POST` and `PATCH` are checked (`methods` option); without the header the request runs normally, unless `required` is true (`400`)
-   the same key with another body answers `422`, and `409` while the first request is still running (`lock` option, 60 seconds)
-   the key includes the method and the path; set `scope` (a function receiving the request, like returning the user id) so clients can't receive each other's responses
-   `5xx` responses and exceptions aren't stored, so the client can retry; only status, headers and body are stored, not cookies or files
-   it uses the [[Cache]], which must be shared between requests (not `array`), and has no locks: two simultaneous requests with the same key could both run

### `tracing()`

Identifies every request to follow it in the logs: `$request->id()` (see [[Request Response]]) is sent in the `X-Request-Id` header, and `request_id` and the W3C Trace Context `trace_id` are added to the context of the [[Logger]].

```php
$mf('logger')->setImplementation(function ($level, $message, $context) {
    error_log(sprintf('[%s] %s %s', $level, $message, json_encode($context)));
});

$mf->get('/', $mf('middleware')->wrap(function ($logger) {
    $logger->info('Home viewed'); // context: request_id and trace_id
}, $http->tracing()));
```

### `deprecated($options = [])`

Announces that a route, or a group like an old API version, will be removed:

```php
$mf('router')->group('/api/v1', function ($route) {
    $route->get('/users', $listUsers);
}, [$http->deprecated([
    'since' => '2026-06-01',
    'sunset' => '2027-06-01',
    'link' => 'https://example.com/docs/migrate-to-v2',
    'successor' => 'https://example.com/api/v2',
])]);
```

The responses get `Deprecation` ([RFC 9745](https://www.rfc-editor.org/rfc/rfc9745)), `Sunset` ([RFC 8594](https://www.rfc-editor.org/rfc/rfc8594)) and a `Link` header with the `deprecation`, `successor-version` and `sunset` relations.

-   dates are timestamps, `DateTimeInterface` objects or strings; an invalid one throws `InvalidArgumentException`, and `since` defaults to now
-   `sunset`, `link` and `successor` are optional
-   with `'gone' => true` the route answers `410 Gone` after the sunset date

### `webhook($secret, $options = [])`

Accepts only webhooks signed with the secret shared with the sender, otherwise it answers `401` without calling the callback.
The default scheme is [Standard Webhooks](https://www.standardwebhooks.com/): the `webhook-id`, `webhook-timestamp` and `webhook-signature` headers, with the signature being the Base64 HMAC-SHA256 of `id.timestamp.body`.

```php
$secret = getenv('WEBHOOK_SECRET'); // whsec_..., see $http->webhookSecret()

$mf->post('/webhooks/orders', $mf('middleware')->wrap(function ($request, $response) {
    $id = $request->attribute('webhook_id'); // process each event once

    return $response->noContent();
}, $http->webhook($secret)));
```

-   the timestamp must be within 5 minutes of the server time (`tolerance` option); inside that time an intercepted request could be replayed, so process each `webhook_id` once, like the [webhook cookbook](Cookbook-Webhook)
-   `webhook-signature` can hold several signatures, to rotate the secret
-   the secret is Base64, with or without `whsec_`; `$http->webhookSecret()` generates one, and an invalid secret throws `InvalidArgumentException`
-   `$http->signWebhook($secret, $body)` returns the headers to send, for tests or to send webhooks (options `id` and `timestamp`)

Services that sign the body with HMAC in a header use the `hmac` scheme, with the options `header`, `prefix`, `algorithm` and `encoding` (`hex` or `base64`):

```php
// GitHub: X-Hub-Signature-256: sha256=<hex>
$http->webhook($secret, ['scheme' => 'hmac', 'header' => 'X-Hub-Signature-256']);

// the signature of the body only, in Base64
$http->webhook($secret, ['scheme' => 'hmac', 'header' => 'X-Signature', 'prefix' => '', 'encoding' => 'base64']);
```

The signature covers the raw body: don't change it before the middleware.

### `cache($seconds = 0, $public = true, $etag = true)`

Sets `Cache-Control` and the entity tag of successful `GET` and `HEAD` responses:

```php
$http->cache(300);          // Cache-Control: public, max-age=300
$http->cache(60, false);    // Cache-Control: private, max-age=60 (pages of a logged in user)
$http->cache();             // Cache-Control: public, no-cache: ask the server every time
```

-   the hash of the body is the entity tag, so a client that already has the response gets a `304` (see `setEtag()` in [[Request Response]])
-   other methods and statuses are left alone, and so are a `Cache-Control` or an entity tag set by the callback
-   shared caches (proxies, CDNs) store `public` responses: never use it for pages that depend on the user

## The response of `$next()`

`$next()` always returns a response: when the callback uses `echo`, its output becomes the body, so middlewares can change it.

If the middlewares return the response of `$next()` and the callback didn't return one, the next matching routes are still invoked.
If a middleware returns another response (like `$maintenance`), that's the response of the route and the next ones aren't invoked (see [[Request Response]]).
