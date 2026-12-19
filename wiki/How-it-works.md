Crystal is one file that returns one object: `$mf = require 'crystal.php'`.
This page shows what happens inside, from the source files to a response, so that the other pages of the wiki (and the code of `crystal.php`) are easier to follow.

## From `src/` to a single file

`crystal.php` is never edited by hand: it's built from the `src` directory by `composer build`.

![src/main.php, the autoloader and polyfills and the services are pasted by build.php into crystal.php, which minify.php shrinks into crystal.min.php](https://raw.githubusercontent.com/wiki/EmanueleMinotto/crystal/images/internals-build.svg)

-   `src/main.php` is the template: the anonymous class with the routing code, and three placeholders (`### AUTOLOADER ###`, `### POLYFILLS ###`, `### SERVICES ###`)
-   `src/build.php` replaces the placeholders with the content of `src/autoloader.php`, `src/polyfills/*.php` and `src/services/*.php` (sorted by name, so the output doesn't depend on the filesystem)
-   `src/minify.php` produces `crystal.min.php`: no comments or whitespace, and the local variables of the functions renamed to the shortest names (parameters and variables shared with closures keep their names)
-   every service is a separate file in `src/services`, so adding one means adding a file and running the build

The tests run against `crystal.php`, so run `composer check` (build and tests) before committing.

## Life of a request

A crystal application doesn't have a front controller loop: `index.php` defines routes, and the routes are answered when the script ends.

![The route is compiled and matched while index.php runs, then dispatch, argument injection, the callback and the response run as shutdown functions](https://raw.githubusercontent.com/wiki/EmanueleMinotto/crystal/images/internals-request.svg)

**1. While `index.php` runs.** `$mf->get($regex, $callback)` (and `post()`, `put()`, ...) calls `$mf()` with the method:

-   `{id}` and `{id:[0-9]+}` placeholders are compiled to named subpatterns by the `router` service
-   the regular expression is matched **immediately** against the path of the URL (with the directory of `index.php` as base path), and the request method is checked
-   a route matching only the path is remembered: it makes the response a `405` instead of a `404`
-   a route matching both reads the parameters of the callback with reflection (names, types, defaults) and queues `dispatch` with `register_shutdown_function()`

Routes that don't match cost a regular expression and nothing else.

**2. When the script ends.** PHP runs the queued functions in the order they were registered:

-   `dispatch` buffers the output, exposes the route values through the `request` service and calls the callback with the completed arguments
-   the arguments are the values of the URL (a non-numeric value for an `int` or `float` parameter is a `404` when the [[Errors]] service is enabled); the parameters that aren't in the URL receive the service with the same name (`$database`, `$request`) or, for classes, an instance made by the container (see [[Dependency Injection]])
-   the callback can print, or return an array or a `JsonSerializable` object (sent as JSON), or a response (see [[Request Response]]); the first response sent wins and the next routes are skipped
-   when the callback throws, the output is dropped and the [[Errors]] service (if enabled) renders the error response, otherwise the exception is thrown as it is
-   a last function, `finalize`, answers the requests that matched nothing: a `404`/`405` from the errors service, or the preflight of [[CORS]] for `OPTIONS` requests

### Priorities and first match

The queue is what makes priorities cheap. A route with `$priority > 0` is not matched when it's defined: it registers a shutdown function that registers itself again with `$priority - 1`, until the priority is `0`. Lower numbers are matched first, and `finalize` waits until no route is still pending. See [[Routing]].

By default every matching route is invoked until one sends a response; the first match mode of the router stops at the first invoked route.

### Middleware

A middleware is not a stage of the lifecycle: `$mf('middleware')->wrap($callback, ...$middlewares)` returns a callable object that replaces the callback in the route. When `dispatch` calls it, the middlewares run as nested functions, the first one outermost, and `$next()` runs the next one or the callback. It also exposes the wrapped callback, so the router can still read its parameters. See [[Middleware]].

### From the command line

When `$_SERVER['REQUEST_URI']` is empty the same object is used by scripts: the callback given to `$mf()` is queued as a shutdown function too, and receives the arguments of the command (see [[CLI Usage]]).

## Services live in one array

Everything that isn't routing is a service, and all the services live in a single array, `$deps`, shared by reference.

![$mf('name') goes through the container to the $deps array, which holds the 27 built-in services and the ones defined by the application; route callbacks get their parameters from the same array](https://raw.githubusercontent.com/wiki/EmanueleMinotto/crystal/images/internals-deps.svg)

-   each file of `src/services` assigns an anonymous class to `$deps['name']` when `crystal.php` is required, and the classes that need other services receive `$deps` by reference: they look for a service when they use it, not when they are created
-   `$mf('name')` returns the service: callables are factories and are invoked, objects are returned as they are (with the `container` service, which implements `get()`, `set()`, `has()`, `share()`, `alias()` and `make()`)
-   `$mf('name', $value)` defines a service or a setting, replacing the built-in one with the same name: the services are replaceable because nobody keeps a reference to them, they're always looked up in the array
-   `share()` wraps a factory so it runs once, and `make()` builds a class resolving the type of its constructor parameters from the container (and stores the instance under the name of the class)

```php
<?php

$mf = require __DIR__.'/crystal.php';

// replaces the built-in mailer: every service looks the name up when it needs it
$mf('mailer', function () {
    return new MyMailer();
});

// the same array answers $mf('mailer') and the parameters of the routes
$mf->post('/contact', function ($mailer) {
    $mailer->send('hello@example.com', 'Hi', 'Message');
});
```

## What to expect

These choices explain the behavior you can observe:

-   there are no files to load and no boot phase: requiring `crystal.php` only defines the services, and the routes are answered when the script ends
-   the code written after the last route runs **before** the callbacks, and `exit` doesn't prevent them: shutdown functions still run
-   the output of each callback is buffered, so a callback can set the status and the headers after it printed something

Related pages: [[Routing]], [[Dependency Injection]], [[Middleware]], [[Errors]], [[Autoloader]].
