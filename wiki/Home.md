Crystal is a PHP (7.0+) microframework in a single file, without dependencies: copy `crystal.php` next to your `index.php` and start writing routes.

```php
<?php

$mf = require __DIR__.'/crystal.php';

$mf->get('/', function () {
    echo 'Hello World!';
});

$mf->get('/api/users/{id:[0-9]+}', function (int $id, $database) {
    return $database->read('users', $id); // arrays are JSON responses
});
```

`$mf` defines the routes (`$mf->get()`, `$mf->post()`, ...) and returns the services (`$mf('database')`, `$mf('auth')`, ...), which the callbacks can also receive as parameters.

The [website](https://emanueleminotto.github.io/crystal/) is a short introduction to crystal, this wiki is the complete reference.

## Where to start

-   [[Getting Started]]: from an empty directory to a small application with a JSON API, a database and an HTML page
-   [[Cookbook]]: complete applications to copy, like a JSON API, a website with login and a contact form
-   [[Routing]]: paths, parameters, methods, groups and named routes
-   [[How it works]]: how crystal is built and how a request is handled, with diagrams

## Features

| Area | Pages |
| --- | --- |
| Routing and HTTP | [[Routing]] (regular expressions, placeholders, groups, named routes), [[Request Response]] (JSON, `201`/`204` helpers, file downloads, conditional requests, byte ranges, content negotiation, request IDs, cookie prefixes), [[Middleware]] (maintenance, gzip, HTTP cache, security headers, idempotent requests, tracing, deprecated routes, signed webhooks), [[Errors]] (error pages, 404, 405, Problem Details), [[CORS]], [[CLI Usage]], [[Queue]] (background jobs with retries, priorities and unique jobs), [[Scheduler]] (cron expressions), [[Upload]] (safe file uploads), [[Client]] (requests to other servers), [[Site Files]] (health check, `security.txt`, `robots.txt`, sitemap) |
| Services | [[Dependency Injection]] (PSR-11-like container with autowiring) and settings, [[Configuration]] (`.env` files), [[Event Listener]], [[Logger]] (PSR-3-like), [[Identifiers]] (UUID v4/v7, ULID), [[Translator]] (translations, plurals), [[Autoloader]] (PSR-0) |
| Data | [[Database]] (PDO CRUD helpers, query builder with joins, relations and soft deletes, upsert, transactions), [[Migrations]], [[Pagination]] (with the `Link` header), [[Validation]] (nested fields, `unique`, `exists`, file, date, UUID and ULID rules), [[Cache]] (APCu, array, filesystem, database, Memcached, Redis, chains) |
| Pages and emails | [[Template Engine]] (plain PHP, layouts and sections), [[Mailer]] (`mail()` or SMTP) |
| Security | [[Session]] (hardened cookies), [[Authentication]] (password hashing, gates, throttling, remember-me, API tokens, TOTP two-factor codes), [[CSRF]], [[Rate Limiting]] (with the standard `RateLimit` headers) |

## Choosing crystal

-   [[When to use crystal]]: good and bad fits, and how to use it on InfinityFree and other free or limited hostings
-   [[Comparison]] with Slim, Flight, Fat-Free, Leaf, Laravel, Symfony and Laminas/Mezzio
-   [[Webserver Configuration]] for Apache, nginx, IIS, lighttpd and the PHP built-in webserver
