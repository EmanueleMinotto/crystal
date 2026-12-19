Middlewares run code before and after a route callback, or return a different response instead of invoking it.
A middleware receives the [[request|Request Response]] and the next handler, and returns a response:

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

`$mf('middleware')->wrap($callback, ...$middlewares)` returns the wrapped callback, the first middleware is the outermost:

```php
$middleware = $mf('middleware');

$mf->get('/posts/{id:[0-9]+}', $middleware->wrap(function (int $id, $database) {
    return $database->read('posts', $id);
}, $maintenance, $securityHeaders));
```

Route parameters and injected services keep working, and route parameters are available in middlewares with `$request->param('id')`.
Wrapped callbacks can be wrapped again.

To share middlewares between routes, use a group (see [[Routing]]):

```php
$mf('router')->group('/admin', function ($route) {
    $route->get('', $dashboard);
    $route->get('/users', $listUsers);
}, [$securityHeaders, $mf('auth')->middleware('admin')]);
```

## Examples

### Maintenance mode

Returning a response without calling `$next()` stops the request: the callback isn't invoked.

```php
$maintenance = function ($request, callable $next) use ($mf) {
    if (is_file(__DIR__.'/maintenance.flag')) {
        return $mf('response')->setStatus(503)->setHeader('Retry-After', '600')->setBody('Back soon!');
    }

    return $next();
};
```

### Response time

```php
$timing = function ($request, callable $next) {
    $start = microtime(true);
    $response = $next();

    return $response->setHeader('Server-Timing', sprintf('app;dur=%.1f', (microtime(true) - $start) * 1000));
};
```

### Sharing values with the callback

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
    $team = $request->attribute('team');

    return $database->select('members', '*', ['team_id' => $team['id']]);
}, $currentTeam));
```

## Built-in middlewares

```php
$mf('auth')->middleware();            // 401 for guests
$mf('auth')->middleware('post:edit'); // 403 when the gate denies, the gate receives the user and the request
$mf('csrf')->middleware();            // 403 for invalid CSRF tokens
$mf('limiter')->middleware(60, 60);   // 429 after 60 requests per minute for each IP address

$mf->post('/posts/{id:[0-9]+}', $mf('middleware')->wrap(
    $update,
    $mf('csrf')->middleware(),
    $mf('auth')->middleware('post:edit')
));
```

See [[Authentication]], [[CSRF]] and [[Rate Limiting]].

## HTTP middlewares

The `http` service has eight middlewares for the HTTP side of an application:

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

### `maintenance($flag, $retryAfter = 600, $allow = [])`

Answers `503 Service Unavailable` with a `Retry-After` header while the file `$flag` exists, without invoking the callback.
Create the file to enter the maintenance mode and delete it to leave it (`touch maintenance.flag`, `rm maintenance.flag`).
The addresses in `$allow` still see the application, so you can check it before reopening.
The response is the one of the [[Errors]] service, so a custom renderer (`setRenderer()`) can show your own maintenance page.

### `compress($minSize = 1024, $level = 6)`

Compresses the body with gzip when the client accepts it (`Accept-Encoding`, `gzip;q=0` doesn't).
It adds `Content-Encoding: gzip` and `Vary: Accept-Encoding`, and leaves alone:

-   the bodies smaller than `$minSize` bytes
-   the responses already encoded, or without a body (`204`, `304`)
-   the types that don't compress: only `text/*`, JSON, JavaScript, XML and SVG (and `+json`/`+xml` types) are compressed, images and archives already are

It needs the `zlib` extension: without it nothing is compressed.
Many webservers compress the responses by themselves (`mod_deflate`, nginx `gzip on`): enable it in one place only.

### `security($options = [])`

Adds the headers that make browsers safer, without touching the body:

```php
$mf->get('/', $mf('middleware')->wrap($callback, $http->security()));
```

| Option | Default | Header |
| --- | --- | --- |
| `nosniff` | `true` | `X-Content-Type-Options: nosniff` |
| `referrer` | `strict-origin-when-cross-origin` | `Referrer-Policy` |
| `frame` | `SAMEORIGIN` | `X-Frame-Options` (`DENY` or `SAMEORIGIN`) |
| `hsts` | `15552000` | `Strict-Transport-Security` in seconds, sent on HTTPS only (RFC 6797); `subdomains` and `preload` add `includeSubDomains` and `preload` |
| `csp` | `false` | `Content-Security-Policy`, an array of directives or a string; `csp_report_only` sends `Content-Security-Policy-Report-Only` |
| `permissions` | `false` | `Permissions-Policy`, like `['camera' => [], 'geolocation' => ['self']]` |
| `coop`, `corp` | `false` | `Cross-Origin-Opener-Policy`, `Cross-Origin-Resource-Policy` |
| `fetch_metadata` | `false` | answers `403` to cross-site requests that aren't navigations (`Sec-Fetch-*` headers) |

`false` disables a header, and the headers already set by the callback are kept.
The `{nonce}` source of a policy becomes a new `'nonce-...'` value for every request, also available as `$request->attribute('csp_nonce')` for the inline scripts of the page:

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

Use a group (see [[Routing]]) to apply it to every route.
Exceptions are handled outside the middlewares, so the [[Errors]] pages don't get these headers: send them from the webserver too if you need them there.
Start with a `csp_report_only` policy to see what it would block before enforcing it.

### `idempotent($ttl = 86400, $options = [])`

Makes the requests that create things safe to retry, like a payment or an order that the client sends twice after a timeout (IETF draft [The Idempotency-Key HTTP Header Field](https://datatracker.ietf.org/doc/draft-ietf-httpapi-idempotency-key-header/)).
The client sends a unique `Idempotency-Key` header: the first request runs the callback and its response is stored for `$ttl` seconds, the repeated ones receive the stored response (with `Idempotent-Replayed: true`) and the callback isn't invoked again.

```php
$mf->post('/orders', $mf('middleware')->wrap(function ($request, $database, $response) {
    $id = $database->create('orders', $request->validate(['product' => ['required', 'string']]));

    return $response->created(['id' => $id], '/orders/'.$id);
}, $http->idempotent()));
```

```bash
curl -X POST localhost:8080/orders -H 'Idempotency-Key: 8e03978e-40d5-43e8-bc93-6894a57f9324' -d '{"product":"book"}'
```

-   only `POST` and `PATCH` are checked (`methods` option), the others are idempotent already; requests without the header run normally, unless the `required` option is true (`400`)
-   the same key with another body or query string is answered with `422`, and with `409` while the first request is still running (`lock` option, 60 seconds)
-   the method and the path are part of the key; set the `scope` option, a function receiving the request and returning who owns the key (like the user id), so clients can't receive the responses of the others
-   responses with a `5xx` status and exceptions aren't stored, so the client can retry; every other status is
-   only the status, headers and body are stored: cookies and files aren't
-   the responses are stored with the [[Cache]], which must be shared between requests (not the `array` driver), and keys are checked without locks: two simultaneous requests with the same key could both run

### `tracing()`

Identifies every request, to follow it in the logs of all the servers involved: the identifier of the request (`$request->id()`, see [[Request Response]]) is sent in the `X-Request-Id` header of the response, unless the callback set it, and `request_id` and the `trace_id` of the W3C Trace Context (`traceparent` header) are added to the shared context of the [[Logger]].

```php
$mf('logger')->setImplementation(function ($level, $message, $context) {
    error_log(sprintf('[%s] %s %s', $level, $message, json_encode($context)));
});

$mf->get('/', $mf('middleware')->wrap(function ($logger) {
    $logger->info('Home viewed'); // context: request_id and trace_id
}, $http->tracing()));
```

### `deprecated($options = [])`

Announces that a route, or a group of routes like an old version of an API, is deprecated and will be removed, so the clients and the monitoring tools can warn their developers:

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

The responses have the `Deprecation: @1780272000` header ([RFC 9745](https://www.rfc-editor.org/rfc/rfc9745), the Unix time it was deprecated), `Sunset: Tue, 01 Jun 2027 00:00:00 GMT` ([RFC 8594](https://www.rfc-editor.org/rfc/rfc8594)) and a `Link` header with the `deprecation`, `successor-version` and `sunset` relations; the links of the callback are kept.

-   dates are timestamps, `DateTimeInterface` objects or strings (`strtotime()`): an invalid one throws an `InvalidArgumentException`, and `since` is now when missing
-   `sunset`, `link` and `successor` are optional
-   with `'gone' => true` the route answers `410 Gone` (without invoking the callback) after the sunset date

### `webhook($secret, $options = [])`

Accepts only the webhooks signed with the secret shared with the sender: the answer is `401` and the callback isn't invoked when the signature is missing or wrong.
The default scheme is [Standard Webhooks](https://www.standardwebhooks.com/), used by many services: the request has the `webhook-id`, `webhook-timestamp` and `webhook-signature` headers, and the signature is the Base64 HMAC-SHA256 of `id.timestamp.body` made with the secret.

```php
$secret = getenv('WEBHOOK_SECRET'); // whsec_..., see $http->webhookSecret()

$mf->post('/webhooks/orders', $mf('middleware')->wrap(function ($request, $response) {
    $id = $request->attribute('webhook_id'); // the identifier of the event, to process each one once

    return $response->noContent();
}, $http->webhook($secret)));
```

-   the timestamp must be within 5 minutes of the time of the server (`tolerance` option), so a request that was intercepted can't be sent again later; an attacker could still send it again inside that time, so process each `webhook_id` once, like the [webhook cookbook](Cookbook-Webhook) does with the events
-   `webhook-signature` can have more signatures separated by spaces (`v1,...`), while the secret is rotated
-   the secret is Base64, with or without the `whsec_` prefix; `$http->webhookSecret()` generates a new one and the middleware throws an `InvalidArgumentException` when it isn't Base64
-   `$http->signWebhook($secret, $body)` returns the three headers of a webhook to send, for the tests of the endpoints or for crystal applications sending webhooks (the options are `id` and `timestamp`)

Other services sign the body with HMAC in a header: the `hmac` scheme verifies them, with the options `header`, `prefix`, `algorithm` and `encoding` (`hex` or `base64`):

```php
// GitHub: X-Hub-Signature-256: sha256=<hex>
$http->webhook($secret, ['scheme' => 'hmac', 'header' => 'X-Hub-Signature-256']);

// the signature of the body only, in Base64
$http->webhook($secret, ['scheme' => 'hmac', 'header' => 'X-Signature', 'prefix' => '', 'encoding' => 'base64']);
```

The signature is made with the raw body, so don't change it before the middleware (it's read with `$request->body()`).

### `cache($seconds = 0, $public = true, $etag = true)`

Sets `Cache-Control` and the entity tag of the successful `GET` and `HEAD` responses:

```php
$http->cache(300);          // Cache-Control: public, max-age=300
$http->cache(60, false);    // Cache-Control: private, max-age=60 (pages of a logged in user)
$http->cache();             // Cache-Control: public, no-cache: ask the server every time
```

-   with `$etag` (the default) the hash of the body is the entity tag, so a client that already has the response receives a `304` without body, see `setEtag()` in [[Request Response]]
-   the other methods and statuses, and the responses where the callback already set a `Cache-Control` header, are left as they are; an entity tag set by the callback (`setEtag()`) is kept
-   shared caches (proxies, CDNs) can store `public` responses, never use it for pages that depend on the user

The order is the one of the arguments: put `maintenance()` first, so the other middlewares don't run during the maintenance.

## The response of `$next()`

`$next()` always returns a response: when the callback uses `echo` instead of returning a response, its output becomes the body of a response, so middlewares can change it.

When the callback doesn't return a response and the middlewares return the one of `$next()`, the next matching routes are still invoked, like for callbacks without middlewares.
When a middleware returns another response (like `$maintenance` above), it's the response of the route: the next matching routes aren't invoked (see [[Request Response]]).
