Routes connect a path to a callback. The webserver sends every request to `index.php` (see [[Webserver Configuration]]), and crystal invokes the callbacks of the routes that match.

```php
<?php

$mf = require __DIR__.'/crystal.php';

$mf->get('/', function () {
    echo 'Hello World!';
});

$mf->get('/hello/{name}', function ($name) {
    echo 'Hello '.$name.'!';
});

// GET /hello/Bob
// Hello Bob!
```

## Request methods

```php
$mf->get('/posts', $list);
$mf->post('/posts', $create);
$mf->put('/posts/{id}', $replace);
$mf->patch('/posts/{id}', $update);
$mf->delete('/posts/{id}', $remove);
```

`$mf($path, $callback, $methods)` takes a regular expression of methods, `GET` by default:

```php
$mf('/search', $search, 'GET|POST');
$mf('/webhook', $receive, '.*'); // any method
```

The callback can be any [callable](https://www.php.net/manual/en/language.types.callable.php):

```php
$mf->get('/', function () { /* ... */ });
$mf->get('/', 'function_name');
$mf->get('/', [$object, 'method']);
$mf->get('/', 'Class::staticMethod');
$mf->get('/', $object); // with an __invoke method
```

## Route parameters

`{name}` matches a path segment, `{name:pattern}` uses its own regular expression.
Parameters are passed to the callback by name:

```php
$mf->get('/users/{id:[0-9]+}/posts/{slug}', function ($slug, $id) {
    echo "Post $slug of the user $id";
});

// GET /users/42/posts/hello-world
// Post hello-world of the user 42
```

Values are strings, and typed parameters get them converted by PHP:

```php
$mf->get('/users/{id:[0-9]+}', function (int $id) {
    var_dump($id); // int(42)
});
```

Optional parts are regular expressions, and the parameter gets its default when the part is missing:

```php
$mf->get('/blog(?:/page/{page:[0-9]+})?', function (int $page = 1) {
    echo 'Page '.$page;
});

// GET /blog         → Page 1
// GET /blog/page/3  → Page 3
```

## Returning a response

A callback can print the page, return an array (a JSON response) or return a [[response|Request Response]]:

```php
$mf->get('/', function () {
    echo '<h1>Home</h1>';
});

$mf->get('/api/users/{id:[0-9]+}', function (int $id) {
    return ['id' => $id, 'name' => 'Alice'];
});

$mf->get('/old', function ($response) {
    return $response->redirect('/new', 301);
});
```

Other returned values, like strings, are ignored: use `echo`.

## Services as parameters

Parameters without a value from the path get the service with the same name (`$request`, `$response`, `$database`).
Parameters typed with a class get an instance made by the [[Dependency Injection]] container:

```php
$mf->post('/posts/{id:[0-9]+}/comments', function (int $id, $request, $database) {
    $data = $request->validate(['text' => ['required', 'string']]);

    $database->create('comments', ['post_id' => $id, 'text' => $data['text']]);

    return ['saved' => true];
});

$mf->get('/posts', function (PostRepository $posts) {
    return $posts->latest();
});
```

`use ($mf)` still works, but isn't needed.

-   only objects are injected: services, factories without arguments (like `response`, new each time) and objects set with `$mf('name', $object)`, not settings
-   values from the path are never replaced: parameters without a value or a service get `null` or their default

## Not found pages

With the [[Errors]] handling enabled, requests that match no route get a 404 page, or a 405 when only the method doesn't match:

```php
$mf('errors')->enable();

$mf->get('/', function () {
    echo 'Home';
});

// GET /missing → 404 Not Found
// POST /       → 405 Method Not Allowed
```

## Named routes and URLs

Name a route with the fourth argument of the shortcuts (the fifth of `$mf()`), and generate its URL with the `router` service:

```php
$mf->get('/posts/{id:[0-9]+}', $show, 0, 'posts.show');

$router = $mf('router');

$router->url('posts.show', ['id' => 42]);              // "/posts/42"
$router->url('posts.show', ['id' => 42, 'page' => 2]); // "/posts/42?page=2"
$router->has('posts.show');                            // true
```

On PHP 8 named arguments skip the priority:

```php
// PHP 8.0+
$mf->get('/posts/{id:[0-9]+}', $show, name: 'posts.show');
```

-   the base path of the application (the directory of `index.php`) is added, and unused parameters go in the query string
-   values are URL encoded and must match their pattern, otherwise `InvalidArgumentException`
-   defining a name twice throws `InvalidArgumentException`
-   `url()` works for routes made of literal characters, escaped characters (like `\.`) and parameters; other expressions (`.*`, alternatives, optional parts) can be named but `url()` throws `LogicException`

## Groups

A group shares a path prefix, a name prefix and [[Middleware]]:

```php
$mf('router')->group('/admin', function ($route) {
    $route->get('/users', $listUsers, 0, 'users');      // "/admin/users", named "admin.users"
    $route->post('/users/{id:[0-9]+}', $updateUser);

    // nested groups: prefixes are concatenated
    $route->group('/reports', function ($route) {
        $route->get('/daily', $daily, 0, 'daily');       // "/admin/reports/daily", named "admin.reports.daily"
    }, [], 'reports.');
}, [$mf('auth')->middleware('admin')], 'admin.');
```

`$route` has the methods of `$mf` (`get`, `post`, `put`, `patch`, `delete`, `group` and `$route($path, $callback, $methods, $priority, $name)`), and the middlewares of the outer groups run first.

## Multiple matching routes

Routes are regular expressions and, unlike most frameworks, **every matching route is invoked**, in the order they're defined:

```php
$mf->get('/hello/world', function () {
    echo 'Hello ';
});

$mf->get('/hello(.*)', function () {
    echo 'World!';
});

// GET /hello/world
// Hello World!
```

A callback that returns a response (or an array) stops the next ones (see [[Request Response]]), and so does [`exit()`](https://www.php.net/manual/en/function.exit.php).

### Only the first route

`firstMatch()` invokes only the first matching route (by priority, then definition order), like most frameworks:

```php
$mf('router')->firstMatch();

$mf->get('/users/new', function () {
    echo 'New user form';
});

$mf->get('/users/{id}', function ($id) {
    echo 'User '.$id;
});

// GET /users/new → New user form (without firstMatch(): New user formUser new)
```

### HEAD requests

A route of `GET` requests doesn't answer `HEAD` requests (used by many monitors), `matchHead()` makes it do so, PHP doesn't send the body:

```php
$mf('router')->matchHead();
```

### Priorities

The priority (third argument of the shortcuts, fourth of `$mf()`) changes the order: `0` (default) runs first, then `1`, `2`, and so on.

```php
$mf->get('/', function () { echo 'A'; }, 1);
$mf->get('/', function () { echo 'B'; }, 0);

// Output: BA
```

## Events

With the [[Event Listener]], a matching route dispatches `router:matched` (`method`, `path`, `regex`), and a request without a route `router:notfound` (`method`, `path`, `allowed`: the methods of the routes matching the path, not empty for a 405) at the end of the request, also when [[Errors]] are disabled.

See the [[Event Listener]] for how to listen to them.

## Details

### Regular expressions

The path is a regular expression matched against the whole requested path, without the query string.
Placeholders are shorter [named subpatterns](https://www.php.net/manual/en/regexp.reference.subpatterns.php): these routes are the same.

```php
$mf->get('/users/{id:[0-9]+}/posts/{slug}', $callback);
$mf->get('/users/(?P<id>[0-9]+)/posts/(?P<slug>[^/]+)', $callback);
```

Quantifiers (`[0-9]{2}`) and escaped braces (`\{`) aren't placeholders.
Unnamed subpatterns are passed in order, as the first parameters.

### Parameter conversion

When PHP can't convert a value to the parameter type:

-   an empty value (like an unmatched optional part) gets the default, or `null` if the parameter accepts it
-   any other value (like `abc` for `int $id`) is a 404 when the [[Errors]] handling is enabled

### The `router:not-found` pattern

Without the [[Errors]] handling, `$mf('router:not-found')` is a regular expression for the paths not matched by the routes defined **before** it:

```php
$mf->get('/', function () {
    echo 'Home';
});

$mf($mf('router:not-found'), function () {
    http_response_code(404);
    echo 'Page not found';
}, '.*');
```

With the [[Errors]] handling enabled, a route using it replaces the automatic 404.
