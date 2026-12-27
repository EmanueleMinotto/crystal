Route callbacks can receive the request as `$request` and return a `$response`:

```php
$mf->post('/api/users', function ($request, $response) {
    $name = $request->input('name');

    return $response->json(['hello' => $name], 201);
});
```

Both are optional: callbacks using `echo`, `header()` and the superglobals keep working.
Outside the parameters they are `$mf('request')` and `$mf('response')`.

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
    $request->file('avatar');         // as in $_FILES, see Upload
    $request->ip();                   // REMOTE_ADDR, proxy headers aren't trusted
    $request->isSecure();             // HTTPS
    $request->isJson();               // JSON Content-Type
    $request->accepts(['json', 'html']); // content negotiation, see below
});
```

### Typed values

Values of the query string and of the body (the body wins) can be read with a type: the default is used when they're missing or invalid, like an array sent as `?email[]=...`.

```php
$request->string('email');            // "" when missing
$request->integer('page', 1);         // 1 when missing or not an integer
$request->boolean('newsletter');      // "1", "true", "on" and "yes" are true
$request->has('coupon');              // true when sent, even if empty
$request->only(['name', 'email']);    // the values sent of these fields
```

### Behind a proxy

Behind a load balancer or Cloudflare, `REMOTE_ADDR` is the address of the proxy.
Trust the `X-Forwarded-For` header of your proxies, so `ip()` returns the client (the [[Rate Limiting]] and the throttling of [[Authentication]] use it too):

```php
$mf('request')->setTrustedProxies(['10.0.0.0/8', '192.168.1.10']);
```

The header is ignored for requests that don't come from a trusted proxy, so clients can't fake their address.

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

`accepts($types)` picks the representation from the `Accept` header (RFC 9110), and `language($languages)` the language from `Accept-Language`.
Both return one of your values, so the first one wins when the client has no preference:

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

-   `accepts()` understands q-values, `text/*` and `*/*`; it returns `null` when nothing is acceptable (answer `406`)
-   the types can be `json`, `html`, `xml`, `text` and `csv` instead of media types
-   the chosen language can be given to the [[Translator]] with `setLocale()`
-   `language()` matches `it` with `it-IT` and the other way round, `q=0` excludes a language, and the second argument is the fallback (the first language by default)
-   `$response->vary('Accept', 'Accept-Language')` tells the caches that the response depends on those headers

### Request identifiers and tracing

-   `$request->id()` is the `X-Request-Id` header when the client sends a valid one (up to 128 letters, digits and `._~:@/+=-`), a random one otherwise
-   `$request->trace()` reads the `traceparent` header of the [W3C Trace Context](https://www.w3.org/TR/trace-context/): `version`, `trace_id`, `parent_id`, `flags` and `sampled`, or `null`
-   `$request->traceparent()` is the header to send to other servers, with a new span

```php
$mf->get('/report', function ($request, $client) {
    $response = $client->get('https://api.example.com/data', [
        'headers' => ['traceparent' => $request->traceparent(), 'X-Request-Id' => $request->id()],
    ]);

    return $response->json();
});
```

The `tracing()` middleware does the rest, see [[Middleware]].

### Cookies

`cookie($name, $value, $options)` takes the options of `setcookie()` and two more, for safer cookies (RFC 6265bis):

```php
// "__Host-sid": HTTPS only, for the whole host, not settable by subdomains
$response->cookie('sid', $id, ['prefix' => 'host']);
$request->cookie('__Host-sid'); // the name includes the prefix

// "__Secure-theme": HTTPS only
$response->cookie('theme', 'dark', ['prefix' => 'secure']);

// a CHIPS cookie, stored separately for each top-level site (like an embedded widget)
$response->cookie('widget', 'on', ['partitioned' => true]);
```

-   `prefix` is `host` or `secure`: the name gets `__Host-` or `__Secure-` and the options browsers require are set; forget the cookie with the same options, `forgetCookie('sid', ['prefix' => 'host'])`
-   `partitioned` adds `Partitioned`, with `secure` and `samesite=None` unless you set others; an invalid name, path or domain throws `InvalidArgumentException`
-   `cookieHeader($name)` returns the `Set-Cookie` header of a cookie
-   the session cookie can have a prefix too: `ini_set('session.name', '__Host-sid')` before using the [[Session]]

### Attributes

Attributes pass values from a [[Middleware]] to the callback:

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

`$response` (or `$mf('response')`) is a new response each time, and its methods can be chained:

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

Everything is sent at the end, so status, headers and cookies can be changed at any time.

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
| `header($name)` / `setHeader($name, $value)` / `removeHeader($name)` / `headers()` / `vary(...$names)` | names are case insensitive; `vary()` adds request headers to `Vary` |
| `cookie($name, $value, $options)` / `forgetCookie($name)` / `cookies()` / `cookieHeader($name)` | options of [setcookie](https://www.php.net/manual/en/function.setcookie.php); by default `httponly`, `samesite=Lax`, `secure` on HTTPS, path `/` |
| `body()` / `setBody($body)` / `write($content)` | |
| `json($data, $status, $flags)` | JSON body and `Content-Type`; `$flags` of [json_encode](https://www.php.net/manual/en/function.json-encode.php) (the `json_flags` setting when `null`) |
| `created($data, $location)` | 201 with `Location`, JSON body when `$data` isn't `null` |
| `accepted($data)` | 202, JSON body when `$data` isn't `null` |
| `noContent()` | 204 without body |
| `setEtag($etag, $weak)` / `etag()` / `setLastModified($time)` / `lastModified()` / `isNotModified()` / `isPreconditionFailed()` | conditional requests, see below |
| `file($path, $type)` / `download($path, $name, $type)` | send a file inline or as an attachment |
| `acceptRanges($accept)` / `range()` | partial downloads (`Range` requests) |
| `redirect($url, $status = 302)` | `Location` header |
| `send()` | sends everything, used by the router |

### Returning arrays

Arrays and [`JsonSerializable`](https://www.php.net/manual/en/class.jsonserializable.php) objects returned by a callback are JSON responses, which [[Middleware]] can change.
Other values (like strings) are ignored.

```php
$mf->get('/api/users', function () {
    return ['users' => ['Alice', 'Bob']]; // {"users":["Alice","Bob"]}
});
```

### JSON flags

The `json_flags` setting holds the default `json_encode()` flags of every JSON response, including errors and [[Pagination]] (`0` when not set):

```php
$mf('json_flags', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$mf('response')->json(['name' => 'Zoë']);                // {"name":"Zoë"}
$mf('response')->json(['name' => 'Zoë'], 200, JSON_PRETTY_PRINT); // flags of a single response
```

## Conditional requests

`setEtag($etag)` sets the `ETag` header: when the client sends a matching `If-None-Match`, the response becomes a 304 without body.
Without argument the tag is the hash of the body.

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

-   only GET and HEAD requests with a 2xx response become a 304
-   `If-None-Match` lists and `*` work, and weak tags (`setEtag($etag, true)`) are compared without the `W/` prefix
-   `etag()` returns the header value, `null` when not set

`setLastModified($time)` sets `Last-Modified` from a timestamp, a date string or a `DateTimeInterface` (without argument, the modification time of the file set by `file()`), and `lastModified()` returns the timestamp.
A client sending `If-Modified-Since` gets a 304 when nothing changed after that date, and `isNotModified()` checks it too (`If-None-Match` always wins).

```php
$mf->get('/news/{id:[0-9]+}', function (int $id, $database, $response) {
    $news = $database->read('news', $id);
    $response->setLastModified($news['updated_at']);

    return $response->isNotModified() ? $response : $response->json($news);
});
```

### Preconditions on updates

`If-Match` and `If-Unmodified-Since` prevent lost updates: the client sends the tag it read, and the update must fail if the resource changed meanwhile.
Set the tag or the time of the **current** resource and ask `isPreconditionFailed()` before changing anything:

```php
$mf->put('/api/posts/{id:[0-9]+}', function (int $id, $request, $database, $response, $errors) {
    $post = $database->read('posts', $id);
    $response->setEtag($post['version']);

    if ($response->isPreconditionFailed()) {
        $errors->abort(412, 'The post was changed by someone else');
    }

    $changes = $request->validate(['title' => ['required', 'string']]);
    $database->update('posts', $changes + ['version' => $post['version'] + 1], $id);

    return $response->json($database->read('posts', $id));
});
```

-   `If-Match` compares strongly: weak and missing tags never match, `*` always passes
-   `If-Unmodified-Since` is checked only without `If-Match`
-   `If-None-Match` fails when it matches on methods that change the resource: `If-None-Match: *` fails whenever a tag is set, so set it only for existing resources
-   invalid dates are ignored, and nothing is checked unless a tag or a time is set

## Files and downloads

`file($path)` sends a file the browser can show, `download($path, $name)` makes it save the file (`$name` defaults to the file name).
`send()` streams the file, which isn't loaded in memory.

```php
$mf->get('/invoices/{id:[0-9]+}.pdf', function (int $id, $response) {
    return $response->download(__DIR__."/storage/invoices/$id.pdf", "invoice-$id.pdf");
});
```

-   `Content-Type` is detected with the `fileinfo` extension unless you pass `$type` or set the header; `Content-Length` is set
-   `setEtag()` without argument uses path, size and modification time
-   an unreadable file throws `InvalidArgumentException`: check it first, and validate any path built from user input
-   `setBody()`, `write()` and `json()` replace the file

### Partial downloads

`acceptRanges()` lets clients download a file in parts (RFC 9110 §14): resumable downloads, and audio and video that can be sought.

```php
$mf->get('/videos/{id:[0-9]+}.mp4', function (int $id, $response) {
    return $response->file(__DIR__."/storage/videos/$id.mp4")->setLastModified()->acceptRanges();
});
```

-   a request with one range (`bytes=0-1023`, `bytes=1024-`, `bytes=-500`) gets a `206` with `Content-Range` and only those bytes
-   a range outside the file gets a `416`
-   the whole file is sent for multiple ranges, other units, invalid ranges, or when `If-Range` isn't the current tag or modification time (set one with `setEtag()` or `setLastModified()`)
-   `range()` returns `[first, last]`, `null` for the whole file, `false` when not satisfiable

## Multiple routes

When more routes match, their callbacks run by priority (see [[Routing]]):

-   the output is buffered until the end of the script, so a response can still set status and headers
-   **the first returned response is sent and the next callbacks aren't invoked**
-   the output of a callback that returns a response goes before its body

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

Since the output is buffered, streaming large responses isn't supported.

## Details

-   any object with a `send()` method can be returned as a response
-   `$request->setBody($body)` replaces the raw body, e.g. in tests

### Malformed JSON

When the `Content-Type` is JSON but the body can't be decoded, `isMalformedJson()` is `true` (empty bodies aren't malformed), `validate()` throws an exception with status 400, and so does `input()` when the [[Errors]] handling is enabled (it returns `[]` otherwise).
The client receives:

```json
{"error":{"status":400,"title":"Bad Request","message":"Malformed JSON body: Syntax error."}}
```
