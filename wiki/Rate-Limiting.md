The `limiter` service limits how often something can happen in a period, like API requests, using the [[Cache]].
Hits are counted in fixed windows: a window starts with the first hit, and the counter restarts from zero when it ends.

```php
// the cache must be shared between requests, the array driver isn't
$mf('cache')::setDriver('filename', __DIR__.'/cache');
```

## Limiting routes

`$mf('limiter')->middleware($max, $seconds, $key)` is a [[Middleware]] allowing `$max` requests every `$seconds` (60 per minute by default):

```php
$limiter = $mf('limiter');

// 10 searches per minute
$mf->get('/api/search', $mf('middleware')->wrap(function ($request) {
    return ['results' => [], 'query' => $request->query('q')];
}, $limiter->middleware(10, 60)));

// all the routes of a group
$mf('router')->group('/api', function ($route) {
    $route->get('/users', $listUsers);
    $route->get('/posts', $listPosts);
}, [$limiter->middleware(60, 60)]);
```

Responses have `X-RateLimit-Limit` and `X-RateLimit-Remaining` headers.
The fourth argument has options: `headers` is a list of formats, `legacy` (those above, the default) and `standard`, and `name` identifies the policy in the standard headers (`default`).

```php
$limiter->middleware(100, 60, null, ['headers' => ['legacy', 'standard'], 'name' => 'api']);
```

The `standard` headers follow the IETF draft [RateLimit header fields for HTTP](https://datatracker.ietf.org/doc/draft-ietf-httpapi-ratelimit-headers/), not an RFC yet and changed between revisions, like `RateLimit-Policy: "api";q=100;w=60` and `RateLimit: "api";a=99;w=42`. Keep `legacy` too until your clients are ready.
At the limit the route isn't invoked and a 429 with `Retry-After` is returned, rendered by [[Errors]] (JSON when the client asks, customizable with `setRenderer()`).

Requests are counted per IP address (see `$request->ip()` in [[Request Response]]): behind a proxy or Cloudflare, set the trusted proxies or every client shares one counter.
The third argument receives the request and returns the counter key, for example to limit each [[Authentication]] user:

```php
$limiter->middleware(1000, 3600, function ($request) use ($mf) {
    $auth = $mf('auth');

    return $auth->check() ? 'user:' . $auth->id() : 'ip:' . $request->ip();
});
```

**Routes with the same key share a counter**, so a group's limit applies to all its routes together. Give a route its own limit with a key prefix:

```php
$limiter->middleware(5, 60, function ($request) {
    return 'login:' . $request->ip();
});
```

## Counting hits

Use the counters directly to limit an action instead of a route:

```php
$mf->post('/newsletter', function ($request, $limiter, $errors) {
    $email = $request->input('email', '');

    // 3 subscriptions per day for each email address
    if (!$limiter->attempt('newsletter:'.$email, 3, 86400)) {
        $seconds = $limiter->availableIn('newsletter:'.$email);

        $errors->abort(429, "Retry in $seconds seconds", ['Retry-After' => (string) $seconds]);
    }

    // subscribe...
});
```

```php
$limiter->hit($key, $seconds);         // count a hit, returns the hits of the window
$limiter->hits($key);                  // hits of the current window
$limiter->tooManyAttempts($key, $max);
$limiter->remaining($key, $max);       // hits still allowed
$limiter->availableIn($key);           // seconds before the window ends
$limiter->clear($key);                 // reset the counter
```

`attempt()` counts a hit only when the limit isn't reached yet.

## Limits

With the APCu, array, filesystem, Memcached and Redis [[Cache]] drivers hits are counted with an atomic increment, so concurrent requests lose none. With the database and chain drivers and custom ones counters have no locks, so many concurrent requests can exceed the limit slightly.
For failed logins, use the throttling of [[Authentication]].
