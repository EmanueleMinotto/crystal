Route callbacks can receive the request as the `$request` parameter and return a new `$response`:

```php
$mf->post('/api/users', function ($request, $response) {
    $name = $request->input('name');

    return $response->json(['hello' => $name], 201);
});
```

Both are optional: callbacks using `echo`, `header()` and the superglobals keep working.
Outside the parameters, they're available as `$mf('request')` and `$mf('response')`.

## Request

The request reads the superglobals when its methods are called, so it always sees their current values.

```php
// POST /users/42?page=2
$mf->post('/users/{id}', function ($request) {
    $request->method();               // "POST"
    $request->path();                 // "/users/42", without the query string
    $request->param('id');            // "42", parameters of the route
    $request->params();               // ['id' => '42']

    $request->query('page', 1);       // "2", from $_GET, 1 when missing
    $request->input('name');          // from $_POST, or from the JSON body
    $request->input();                // every value of the body
    $request->json();                 // decoded JSON body
    $request->body();                 // raw body
    $request->header('Accept');       // header names are case insensitive
    $request->cookie('theme');
    $request->file('avatar');         // as described in $_FILES, see [[Upload]]
    $request->ip();                   // REMOTE_ADDR, proxies headers aren't trusted
    $request->isSecure();             // HTTPS
    $request->isJson();               // JSON Content-Type
    $request->accepts(['json', 'html']); // content negotiation, see below
});
```

### Typed values

Values of the query string and of the body (the body takes precedence) can be read with their type: the default value is used when they're missing or invalid, like an array sent as `?email[]=...`.

```php
$request->string('email');            // "" when missing
$request->integer('page', 1);         // 1 when missing or not an integer
$request->boolean('newsletter');      // "1", "true", "on" and "yes" are true
$request->has('coupon');              // true when sent, even if empty
$request->only(['name', 'email']);    // the values sent of these fields
```

### Behind a proxy

Behind a load balancer, a reverse proxy or Cloudflare, `REMOTE_ADDR` is the address of the proxy.
Trust the `X-Forwarded-For` header of your proxies, so `ip()` returns the address of the client (used by the [[Rate Limiting]] and the throttling of the [[Authentication]] too):

```php
$mf('request')->setTrustedProxies(['10.0.0.0/8', '192.168.1.10']);
```

Only the addresses sent by the trusted proxies are used: the header is ignored for the other requests, so clients can't fake their address.

### Validating the input

`validate()` returns the valid values of the query string and of the body, or stops the request with a 422 response (see [[Validation]]):

```php
$mf->post('/api/users', function ($request) {
    $user = $request->validate([
        'email' => ['required', 'email'],
        'name' => ['required', 'string', 'max' => 100],
    ]);

    // ...
});
```

### Content negotiation

`accepts($types)` chooses the representation to send by the `Accept` header (RFC 9110), and `language($languages)` the language by `Accept-Language`.
Both return one of the values you pass, in the case you wrote it, so the first one is the preferred one when the client has no preference:

```php
$mf->get('/posts/{id:[0-9]+}', function (int $id, $request, $response, $database) {
    $post = $database->read('posts', $id);
    $response->vary('Accept', 'Accept-Language');

    $lang = $request->language(['en', 'it', 'pt-BR']); // "en" when none is acceptable

    switch ($request->accepts(['json', 'html'])) {
        case 'json':
            return $response->json($post);
        case 'html':
            return $response->write('<h1>'.htmlspecialchars($post['title']).'</h1>');
        default:
            return $response->setStatus(406)->write('Not Acceptable');
    }
});
```

-   `accepts()` understands q-values (`application/json;q=0.9`), `text/*` and any-type ranges: the most specific range decides the preference of each type and the first available type wins a tie; it returns `null` when none is acceptable (answer with a `406`)
-   the types can be `json`, `html`, `xml`, `text` and `csv` instead of the media types
-   without the header every type is acceptable, so the first one is returned
-   `language()` matches `it` with `it-IT` and the other way round (the client asking for `pt-BR` gets `pt` when it's the only Portuguese available), `q=0` excludes a language, and the second argument is the language returned when none is acceptable (the first one by default)
-   the caches must know that the response depends on those headers: `$response->vary('Accept', 'Accept-Language')` adds them to the `Vary` header, without repeating names

### Request identifiers and tracing

`$request->id()` identifies the request: the `X-Request-Id` header when the client or the proxy sends a valid one (up to 128 letters, digits and `._~:@/+=-`), a new random one otherwise, always the same during the request.
`$request->trace()` reads the `traceparent` header of the [W3C Trace Context](https://www.w3.org/TR/trace-context/): an array with `version`, `trace_id`, `parent_id`, `flags` and `sampled`, or `null` when it's missing or invalid.
`$request->traceparent()` is the header to send to the other servers, with the trace of the request (or a new one) and a new span:

```php
$mf->get('/report', function ($request, $client) {
    $response = $client->get('https://api.example.com/data', [
        'headers' => ['traceparent' => $request->traceparent(), 'X-Request-Id' => $request->id()],
    ]);

    return $response->json();
});
```

The `tracing()` middleware of the `http` service sends the identifier back in the `X-Request-Id` header and adds `request_id` and `trace_id` to the shared context of the [[Logger]], see [[Middleware]].

### Cookies

`cookie($name, $value, $options)` accepts the options of `setcookie()` and two more, to make the cookies safer (RFC 6265bis):

```php
// "__Host-sid": the browsers accept it only over HTTPS, for the whole host, set by this host and not by its subdomains
$response->cookie('sid', $id, ['prefix' => 'host']);
$request->cookie('__Host-sid'); // the name is the one with the prefix

// "__Secure-theme": only over HTTPS
$response->cookie('theme', 'dark', ['prefix' => 'secure']);

// a CHIPS cookie, stored by the browser separately for each top-level site (an embedded widget, for example)
$response->cookie('widget', 'on', ['partitioned' => true]);
```

-   `prefix` is `host` or `secure`: the name gets the `__Host-` or `__Secure-` prefix and the options the browsers require are set (`secure`, and for `host` the path `/` and no domain); forget the cookie with the same options, `forgetCookie('sid', ['prefix' => 'host'])`
-   `partitioned` adds the `Partitioned` attribute: the cookie is `secure` and `samesite=None` unless you set another one, and it's sent with its own `Set-Cookie` header because `setcookie()` supports it only from PHP 8.5; the name, the path and the domain must be valid, otherwise an `InvalidArgumentException` is thrown
-   `cookieHeader($name)` returns the `Set-Cookie` header of a cookie
-   the session cookie can have a prefix too, set the name before using the session: `ini_set('session.name', '__Host-sid')` (see [[Session]])

### Attributes

Attributes share values between [[Middleware]] and callbacks:

```php
$locale = function ($request, callable $next) {
    $request->setAttribute('locale', $request->header('Accept-Language') === 'it' ? 'it' : 'en');

    return $next();
};

$mf->get('/', $mf('middleware')->wrap(function ($request) {
    echo 'Locale: '.$request->attribute('locale');
}, $locale));
```

## Response

`$response` (or `$mf('response')`) is a new response each time, its methods can be chained:

```php
// JSON
$mf->get('/api/users', function ($response) {
    return $response->json(['users' => []]);
});

// redirect
$mf->get('/old', function ($response) {
    return $response->redirect('/new', 301);
});

// status, headers, cookies and body
$mf->get('/hello', function ($response) {
    return $response
        ->setStatus(200)
        ->setHeader('X-Custom', 'value')
        ->cookie('theme', 'dark', ['expires' => time() + 3600])
        ->setBody('Hello')
        ->write(' World!');
});

// a file download
$mf->get('/report.csv', function ($response) {
    return $response
        ->setHeader('Content-Type', 'text/csv')
        ->setHeader('Content-Disposition', 'attachment; filename="report.csv"')
        ->setBody("name,total\nAlice,42\n");
});
```

Status, headers and cookies are sent only at the end, so they can be changed at any time.

### Created, accepted and empty responses

```php
$mf->post('/api/users', function ($response) {
    $id = 42; // the id of the new user

    return $response->created(['id' => $id], '/api/users/'.$id); // 201 with the Location header
});

$mf->post('/api/exports', function ($response) {
    return $response->accepted(['status' => 'queued']);           // 202
});

$mf->delete('/api/users/{id}', function ($id, $response) {
    return $response->noContent();                                // 204
});
```

### Methods

| Method | Description |
| --- | --- |
| `status()` / `setStatus($code)` | status code, 200 by default |
| `header($name)` / `setHeader($name, $value)` / `removeHeader($name)` / `headers()` / `vary(...$names)` | names are case insensitive, `vary()` adds request headers to `Vary` |
| `cookie($name, $value, $options)` / `forgetCookie($name)` / `cookies()` / `cookieHeader($name)` | options of [setcookie](https://www.php.net/manual/en/function.setcookie.php), by default `httponly`, `samesite=Lax`, `secure` on HTTPS, path `/`; more options in [Cookies](#cookies) |
| `body()` / `setBody($body)` / `write($content)` | |
| `json($data, $status, $flags)` | JSON body with the `Content-Type` header, `$flags` of [json_encode](https://www.php.net/manual/en/function.json-encode.php) (the `json_flags` setting when `null`) |
| `created($data, $location)` | 201 with the `Location` header, JSON body when `$data` isn't `null` |
| `accepted($data)` | 202, JSON body when `$data` isn't `null` |
| `noContent()` | 204 without body |
| `setEtag($etag, $weak)` / `etag()` / `setLastModified($time)` / `lastModified()` / `isNotModified()` / `isPreconditionFailed()` | entity tag, modification time, 304 and 412 responses, see below |
| `file($path, $type)` / `download($path, $name, $type)` | send a file inline or as an attachment, see below |
| `acceptRanges($accept)` / `range()` | partial downloads of files (`Range` requests), see below |
| `redirect($url, $status = 302)` | `Location` header |
| `send()` | sends status, headers, cookies and body, used by the router |

## Returning arrays

Arrays and [`JsonSerializable`](https://www.php.net/manual/en/class.jsonserializable.php) objects returned by a callback are JSON responses, like the ones of `$response->json()`:

```php
$mf->get('/api/users', function () {
    return ['users' => ['Alice', 'Bob']];
});

// {"users":["Alice","Bob"]}
```

Like the other responses, they're sent by the router and they can be changed by [[Middleware]].
Other values (like strings) are ignored.

### JSON flags

The `json_flags` setting contains the default flags of `json_encode()` for every JSON response, error responses and [[Pagination]] included (`0` when not set):

```php
$mf('json_flags', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$mf('response')->json(['name' => 'Zoë']);                // {"name":"Zoë"}
$mf('response')->json(['name' => 'Zoë'], 200, JSON_PRETTY_PRINT); // flags of a single response
```

## Conditional requests: entity tags, modification times, 304 and 412

`setEtag($etag)` sets the `ETag` header: when the client sends a matching `If-None-Match` header, the response is sent as a 304 without body.
Without argument, the tag is the hash of the body when it's sent.

```php
$mf->get('/api/posts/{id:[0-9]+}', function (int $id, $database, $response) {
    $post = $database->read('posts', $id);
    $response->setEtag($post['updated_at']);

    // the body isn't needed when the client already has it
    if ($response->isNotModified()) {
        return $response;
    }

    return $response->json($post);
});
```

-   only GET and HEAD requests with a 2xx response are answered with a 304
-   `If-None-Match` lists and `*` are supported, tags are compared ignoring the `W/` prefix of weak tags (`setEtag($etag, true)`)
-   `etag()` returns the header value (with quotes), `null` when not set

`setLastModified($time)` sets the `Last-Modified` header (RFC 9110) with a timestamp, a date string or a `DateTimeInterface`, and `lastModified()` returns the timestamp.
Without argument it uses the modification time of the file set by `file()`.
Clients that send `If-Modified-Since` and no `If-None-Match` receive a 304 when the resource wasn't modified after that date, `isNotModified()` checks it too (a `If-None-Match` header always wins).

```php
$mf->get('/news/{id:[0-9]+}', function (int $id, $database, $response) {
    $news = $database->read('news', $id);
    $response->setLastModified($news['updated_at']);

    return $response->isNotModified() ? $response : $response->json($news);
});
```

### Preconditions on updates

`If-Match` and `If-Unmodified-Since` make an update safe against lost updates (optimistic concurrency): the client sends the tag it read, and the update must fail when the resource changed meanwhile.
Set the entity tag or the modification time of the **current** resource and ask `isPreconditionFailed()` before changing anything:

```php
$mf->put('/api/posts/{id:[0-9]+}', function (int $id, $request, $database, $response, $errors) {
    $post = $database->read('posts', $id);
    $response->setEtag($post['version']);

    if ($response->isPreconditionFailed()) {
        $errors->abort(412, 'The post was changed by someone else');
    }

    $database->update('posts', $id, $request->input() + ['version' => $post['version'] + 1]);

    return $response->json($database->read('posts', $id));
});
```

-   `If-Match` uses the strong comparison: weak tags (`setEtag($etag, true)`) and a missing tag never match, `*` always passes
-   `If-Unmodified-Since` is checked when there's no `If-Match`
-   on the methods that change the resource, `If-None-Match` fails when it matches: `If-None-Match: *` fails whenever an entity tag is set, so set it only for resources that exist and the clients can create only new ones
-   invalid dates are ignored, and nothing is checked unless the entity tag or the modification time is set

## Files and downloads

`file($path)` sends a file the browser can show, `download($path, $name)` makes the browser save it (`$name` is the name of the file by default).
The file is streamed by `send()`, it isn't loaded in memory.

```php
$mf->get('/invoices/{id:[0-9]+}.pdf', function (int $id, $response) {
    return $response->download(__DIR__."/storage/invoices/$id.pdf", "invoice-$id.pdf");
});
```

-   `Content-Type` is detected from the content (`fileinfo` extension) unless `$type` is given or the header is already set, `Content-Length` is set
-   `setEtag()` works with files: without argument the tag depends on path, size and modification time
-   `file()` and `download()` throw an `InvalidArgumentException` when the file isn't readable: check it first, and don't build the path from user input without validating it
-   `setBody()`, `write()` and `json()` replace the file
-   `Range` requests are supported on demand, see below

### Partial downloads

`acceptRanges()` lets the clients download a file in parts (RFC 9110 §14): downloads that can be resumed, and audio and video that can be sought.

```php
$mf->get('/videos/{id:[0-9]+}.mp4', function (int $id, $response) {
    return $response->file(__DIR__."/storage/videos/$id.mp4")->setLastModified()->acceptRanges();
});
```

-   it sends `Accept-Ranges: bytes`; a request with a single range (`Range: bytes=0-1023`, `bytes=1024-`, `bytes=-500`) receives a `206` with the `Content-Range` header and only those bytes, read from the file in chunks
-   a range outside of the file receives a `416` with `Content-Range: bytes */size`
-   the whole file is sent when the request has more ranges, another unit or an invalid range, or when its `If-Range` header isn't the current entity tag (strong comparison) or modification time (use `setEtag()` or `setLastModified()`, without them `If-Range` requests receive the whole file)
-   HEAD requests, other statuses and the `304` responses are left as they are
-   `range()` returns the requested bytes (`[first, last]`), `null` for the whole file, `false` when not satisfiable

## Multiple routes

When more routes match, their callbacks are invoked by priority (see [[Routing]]):

-   the output of the callbacks is buffered until the end of the script, so a response can still set its status and headers
-   **the first returned response is sent and the next callbacks aren't invoked**
-   the output of a callback returning a response is prepended to the response body

```php
$mf->get('/hello', function () {
    echo 'Logged';
}, 0);

$mf->get('/hello', function ($response) {
    return $response->setBody('Hello!');
}, 1);

$mf->get('/hello(.*)', function () {
    echo 'never invoked';
}, 2);

// Output: LoggedHello!
```

Since the output is buffered, streaming large responses from a route isn't supported.

## Details

-   any object with a `send()` method can be returned as a response
-   `$request->setBody($body)` replaces the raw body, e.g. in tests

### Malformed JSON

When the `Content-Type` is JSON but the body can't be decoded, `isMalformedJson()` is `true` (empty bodies aren't malformed) and:

-   `validate()` throws an exception with status code 400
-   `input()` throws it too when the [[Errors]] handling is enabled, it returns an empty array otherwise

With the [[Errors]] handling enabled, the client receives a 400 response:

```json
{"error":{"status":400,"title":"Bad Request","message":"Malformed JSON body: Syntax error."}}
```
