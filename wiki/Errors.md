Crystal can handle errors: exceptions become error pages, PHP warnings become exceptions, and unmatched requests get a 404 (or 405) page.
It's off by default: enable it at the top of `index.php`:

```php
$mf = require __DIR__.'/crystal.php';

$mf('errors')->enable();      // production
$mf('errors')->enable(true);  // debug mode: shows exception details, never in production
```

With [[Configuration]]:

```php
$mf('errors')->enable((bool) $mf('config')->env('APP_DEBUG', false));
```

## Stopping a request with an error

`abort()` stops the request with an error response:

```php
$mf->get('/posts/{id:[0-9]+}', function (int $id, $database, $errors) {
    $post = $database->read('posts', $id);

    if (is_null($post)) {
        $errors->abort(404, 'Post not found');
    }

    return $post;
});

$mf('errors')->abort(403);
$mf('errors')->abort(429, 'Slow down', ['Retry-After' => '60']);
```

Any exception with `getStatusCode()` (and optionally `getHeaders()`), like Symfony's HTTP exceptions, works the same way.
Exceptions with `getErrors()`, like those of [[Validation]], list their errors in the response.

## Exceptions

When a route callback throws an exception:

-   the output is discarded, an error response is sent and the next callbacks don't run
-   exceptions with a 5xx status (any exception without one is a 500) are reported, by default to the [[Logger]]
-   the response is JSON when the client asks for it (`Accept` header or JSON body) or the path matches the `json` option, HTML otherwise

Exceptions thrown outside route callbacks are handled too.
Debug mode shows the exception class, message, file, line and stack trace; production shows only the status, plus the message of 4xx errors thrown with `abort()`:

```json
{"error":{"status":404,"title":"Not Found","message":"Post not found"}}
```

## Not found and method not allowed

No route matching sends a 404. Routes matching the path but not the method send a 405, with `Allow` when the methods are simple lists like `GET|POST`.

```php
$mf->get('/contact', $showForm);
$mf->post('/contact', $send);

// GET /missing  → 404 Not Found
// PUT /contact  → 405 Method Not Allowed, Allow: GET, POST
```

`HEAD` requests to a `GET` route are a 405 too, unless `$mf('router')->matchHead()` is called (see [[Routing]]).
With [[CORS]] enabled, `OPTIONS` requests get a 204 with `Allow`. Routes with a priority are matched before deciding.

## Custom error pages

The renderer returns a response, or `null` to use the default one:

```php
$mf('errors')->setRenderer(function ($status, $exception, $request) use ($mf) {
    if ($request->isJson() || 0 === strpos($request->path(), '/api/')) {
        return null; // the default JSON response
    }

    return $mf('response')
        ->setStatus($status)
        ->setBody($mf('template')->render(__DIR__.'/templates/error.html.php', ['status' => $status]));
});
```

If the renderer throws, the exception is reported and the default response is used.

## Reporting

The reporter replaces the [[Logger]] for 5xx exceptions:

```php
$mf('errors')->setReporter(function ($exception) {
    // send it to an error tracking service
    error_log((string) $exception);
});
```

## APIs

The second argument of `enable()` sets the options:

```php
$mf('errors')->enable(false, [
    'json' => '/api/.*',  // paths always answered in JSON
    'problem' => true,    // Problem Details (RFC 9457)
]);
```

| Option | Description |
| --- | --- |
| `json` | regular expression of the paths always answered in JSON, relative to the base path like routes (`.*` for all); the others are JSON when the client asks |
| `problem` | JSON responses are [Problem Details](https://www.rfc-editor.org/rfc/rfc9457), see below |

Unknown options throw `InvalidArgumentException`.

### Problem Details

With `problem`, JSON responses follow [RFC 9457](https://www.rfc-editor.org/rfc/rfc9457) as `application/problem+json`: the message is `detail`, and validation errors and debug details are extension members.

```json
{"type":"about:blank","title":"Unprocessable Content","status":422,"detail":"The given data is invalid.","errors":{"age":["The age field must be an integer."]}}
```

## PHP errors

Warnings and notices become `ErrorException`, handled like any exception. Errors silenced with `@`, excluded by `error_reporting`, and deprecations aren't converted. Fatal errors (like exhausted memory) can't be handled.

## Events

With the [[Event Listener]], `report()` dispatches `error:reported` (`exception`) before the exception is logged or passed to the reporter: it's the place for notifications of the exceptions of routes, jobs and tasks.

See the [[Event Listener]] for how to listen to them.

## Details

-   `isEnabled()` and `isDebug()` tell whether the handlers are installed and whether the details are shown, `hasSent()` whether an error response was already sent (the route callbacks aren't invoked after it)
-   a route using the `router:not-found` pattern (see [[Routing]]) replaces the automatic 404
-   the router's methods are public: `handle($exception)` returns an exception's response, `response($status, $exception)` and `notFound($methods)` render error responses, `send($response)` sends them even after the headers were sent
