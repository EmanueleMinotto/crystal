Crystal is one file that returns one object: `$mf = require 'crystal.php'`.
This page shows what happens inside, from the source files to a response, to make the other pages (and `crystal.php`) easier to follow.

## From `src/` to a single file

`crystal.php` isn't edited by hand: `composer build` builds it from the `src` directory.

![src/main.php, the autoloader and polyfills and the services are pasted by build.php into crystal.php, which minify.php shrinks into crystal.min.php](images/internals-build.svg)

-   `src/main.php` is the template: the anonymous class with the routing code, and three placeholders (`### AUTOLOADER ###`, `### POLYFILLS ###`, `### SERVICES ###`)
-   `src/build.php` replaces them with `src/autoloader.php`, `src/polyfills/*.php` and `src/services/*.php` (sorted by name)
-   `src/minify.php` produces `crystal.min.php`: no comments or whitespace, and shorter local variable names
-   every service is a file in `src/services`: to add one, add a file and run the build

Tests run against `crystal.php`, so run `composer check` (build and tests) before committing.

## Life of a request

There is no front controller loop: `index.php` defines routes, and the routes are answered when the script ends.

![The route is compiled and matched while index.php runs, then dispatch, argument injection, the callback and the response run as shutdown functions](images/internals-request.svg)

**1. While `index.php` runs.** `$mf->get($regex, $callback)` (and `post()`, `put()`, ...) calls `$mf()` with the method:

-   `{id}` and `{id:[0-9]+}` placeholders become named subpatterns in the `router` service
-   the expression is matched **immediately** against the URL path (relative to the directory of `index.php`), and the method is checked
-   a route that matches only the path is remembered: it turns a `404` into a `405`
-   a route that matches both reads the callback parameters with reflection and queues `dispatch` with `register_shutdown_function()`

Routes that don't match cost one regular expression.

**2. When the script ends.** PHP runs the queued functions in order:

-   `dispatch` buffers the output, exposes the route values through the `request` service and calls the callback with its arguments
-   arguments are the URL values (a non-numeric value for an `int` or `float` is a `404` when [[Errors]] is enabled); the others get the service with the same name or, for classes, an instance from the container (see [[Dependency Injection]])
-   the callback can print, or return an array or `JsonSerializable` (sent as JSON) or a response (see [[Request Response]]); the first response sent wins and the next routes are skipped
-   when the callback throws, the output is dropped and [[Errors]] (if enabled) renders the error, otherwise the exception propagates
-   `finalize` is queued with the first route, so it runs first: it acts only when nothing matched, answering `404`/`405` or the [[CORS]] preflight for `OPTIONS`

### Priorities and first match

The queue makes priorities cheap. A route with `$priority > 0` isn't matched when defined: it registers a shutdown function that registers itself again with `$priority - 1`, until the priority is `0`. Lower numbers match first, and `finalize` waits until no route is pending. See [[Routing]].

By default every matching route is invoked until one sends a response; `firstMatch()` stops at the first invoked route.

### Middleware

Middleware isn't a stage: `$mf('middleware')->wrap($callback, ...$middlewares)` returns a callable object that replaces the callback in the route. When `dispatch` calls it, the middlewares run as nested functions, the first outermost, and `$next()` runs the next one or the callback. It exposes the wrapped callback, so the router can still read its parameters. See [[Middleware]].

### From the command line

When `$_SERVER['REQUEST_URI']` is empty the callback given to `$mf()` is queued as a shutdown function too, and receives the command arguments (see [[CLI Usage]]).

## Services live in one array

Everything that isn't routing is a service, and all services live in one array, `$deps`, shared by reference.

![$mf('name') goes through the container to the $deps array, which holds the built-in services and the ones defined by the application; route callbacks get their parameters from the same array](images/internals-deps.svg)

-   each file of `src/services` assigns an object (or a factory returning one) to `$deps['name']`, and classes that need other services receive `$deps` by reference: they look services up when they use them, not when they're created
-   `$mf('name')` returns the service: callables are factories and are invoked, objects are returned as they are (the `container` service implements `get()`, `set()`, `has()`, `share()`, `alias()` and `make()`)
-   `$mf('name', $value)` defines a service or a setting, replacing a built-in one with the same name: nobody keeps a reference to services, so replacing works
-   `share()` wraps a factory so it runs once, and `make()` builds a class resolving its constructor types from the container (and stores the instance under the class name)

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

-   there is no boot phase: requiring `crystal.php` only defines the services, and routes are answered when the script ends
-   code after the last route runs **before** the callbacks, and `exit` doesn't prevent them: shutdown functions still run
-   each callback's output is buffered, so it can set status and headers after printing

Related: [[Routing]], [[Dependency Injection]], [[Middleware]], [[Errors]], [[Autoloader]].
