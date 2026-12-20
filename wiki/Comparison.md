How crystal compares with other PHP frameworks and microframeworks.
Versions and requirements are the ones published on Packagist in October 2026.

## At a glance

| | Crystal | Slim 4 | Flight 3 | Fat-Free 3.9 | Leaf 5 | Laravel 13 | Symfony 8 | Mezzio 3 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Type | microframework | microframework | microframework | microframework | microframework | full-stack | full-stack | middleware framework |
| Minimum PHP | 7.0 | 7.4 | 7.4 | 7.2 | 8.2 | 8.3 | 8.4 | 8.2 |
| Installation | copy one file | Composer | Composer | Composer or download | Composer | Composer | Composer | Composer |
| Runtime dependencies | none | 7 packages + a PSR-7 implementation | none | none | modular `leafs/*` packages | 41 packages | many components | 10 packages |
| PSR-7 / PSR-15 | no (own request/response) | yes | no | no | no | no (own, bridges available) | no (own, bridges available) | yes |
| Ecosystem | small | medium | small | small | small | very large | very large | medium |

Crystal is the only one in the list that runs on PHP 7.0 and is distributed as a single file (`crystal.php`, about 500 KB) with nothing else to install.

## Features

| | Crystal | Slim 4 | Flight 3 | Fat-Free 3.9 | Laravel 13 | Symfony 8 |
| --- | --- | --- | --- | --- | --- | --- |
| Routing | regular expressions, named routes, groups | FastRoute patterns | patterns | patterns | patterns | patterns, attributes |
| Middlewares | per callback and per group | PSR-15 | yes | hooks | yes | event listeners |
| Dependency injection | PSR-11-like container with autowiring | PSR-11 (bring your own) | simple container | hive | full container | full container |
| Templates | plain PHP with layouts and sections | add-on (Twig, PHP-View) | plain PHP views | own template engine | Blade | Twig |
| Database | PDO CRUD helpers, transactions, migrations | none | PDO wrapper | SQL mappers (lightweight ORM) | Eloquent ORM, migrations | Doctrine (bundle), migrations |
| Authentication | sessions, gates, remember-me, API tokens, throttling | none | none | basic (Auth class) | starter kits, Sanctum | Security component |
| CSRF | yes | add-on | none | yes (Session) | yes | yes |
| Validation | array rules | none | none | partial | yes | Validator component |
| Cache | APCu, array, file, database, Memcached, Redis, chains | none | none | yes | yes | Cache component |
| Mail | `mail()` and SMTP | none | none | SMTP | yes | Mailer component |
| Translations | files, placeholders, plurals | none | none | yes (dictionaries) | yes | Translation component |
| Logger | PSR-3-like (syslog or custom) | PSR-3 (bring your own) | none | yes | yes (Monolog) | yes (Monolog) |
| Error pages and 404 | yes, with 405 (opt-in) | yes | yes | yes | yes | yes |
| Queues, scheduler | database queue and cron scheduler | no | no | no | yes | yes (Messenger, Scheduler) |
| CLI | callbacks in CLI mode | no | Runway (add-on) | yes | Artisan | Console |

Core packages only: Composer can add most missing features to the microframeworks.

## Compared with...

-   **Laravel and Symfony**: full-stack frameworks with an ORM, queues, scheduling, a CLI, starter kits and a huge ecosystem. They need Composer, PHP 8.3+ / 8.4+ and install thousands of files in `vendor/`. Choose them for growing applications, teams, long-term projects and background jobs. Choose crystal when you can't use Composer and a CLI, or the hosting is limited, see [[When to use crystal]].
-   **Laminas MVC and Mezzio**: Laminas MVC is in security-only maintenance until the end of PHP 8.4 security support (31 December 2028), and Laminas recommends Mezzio for new projects. Mezzio is a PSR-15 middleware framework: pick it when PSR-7/PSR-15 interoperability matters, which crystal doesn't provide.
-   **Lumen**: Laravel no longer recommends it for new projects. Crystal covers the same "small API or site" case without dependencies.
-   **Slim**: the closest in scope, with strict PSR-7, PSR-11 and PSR-15 support, so any PSR middleware or container works. It provides only routing and middlewares: the rest comes from Composer packages. Crystal includes database, authentication, sessions, CSRF, validation, cache, mail, templates and migrations, without PSR interoperability.
-   **Flight and Fat-Free**: both have no dependencies and work without Composer. Fat-Free has more data tools (SQL mappers, a template engine), Flight focuses on routing. Crystal is a single file, supports older PHP and includes authentication, CSRF and validation.
-   **Leaf**: a modern modular microframework that needs PHP 8.2 and Composer, with features as separate packages.

## Crystal limitations

-   **No PSR-7/PSR-15**: PSR middlewares and request handlers can't be used directly.
-   **No ORM**: the database helpers are CRUD and a query builder over PDO (joins, groups, soft deletes, relations loaded without N+1), with no models, events or migrations from classes.
-   **Basic queues and scheduler**: the [[Queue]] stores jobs in the database and the [[Scheduler]] runs from cron, with no long-running workers, batches of dependent jobs or dashboards (priorities, unique jobs and per-job retries are supported).
-   **Regular expression routing**: routes match one by one and callbacks run in shutdown functions, which allows multiple matching routes (see [[Routing]]).
-   **Buffered output**: streaming large responses isn't supported (see [[Request Response]]).
-   **Small ecosystem**: no plugins, few examples outside this wiki.
-   **Not on Packagist**: you install it by copying `crystal.php`.
-   **No published benchmarks**: in most small applications the bottleneck is the database, not the framework.
