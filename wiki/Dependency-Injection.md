A service is an object of the application, like a repository. Define it with a name and a factory: it's created when used.

```php
class PostRepository
{
    private $database;

    public function __construct($database) { $this->database = $database; }

    public function latest() { return $this->database->select('posts', '*', [], 'id DESC', 10); }
}

$mf('posts', function () use ($mf) {
    return new PostRepository($mf('database'));
});

// the route receives the service by the name of the parameter
$mf->get('/api/posts', function ($posts) {
    return $posts->latest();
});

// or anywhere with $mf()
$latest = $mf('posts')->latest();
```

The name must be a valid PHP variable name, like `posts`.

## Shared instances

A factory runs at every request, so it returns a new object each time. With `share()` it runs once and every call returns the same object:

```php
$mf('container')->share('posts', function () use ($mf) {
    return new PostRepository($mf('database'));
});

$mf('posts') === $mf('posts'); // true
```

Or pass an existing object:

```php
$mf('clock', new DateTimeImmutable());
```

## Settings

Values that aren't callable are settings, returned as they are.

```php
$mf('site_name', 'My blog');
$mf('per_page', 20);

$mf->get('/', function () use ($mf) {
    echo $mf('site_name'); // "My blog"
});
```

Settings aren't injected in route callbacks (only objects are): use `use ($mf)` or [[Configuration]].

## Factories with arguments

The `container` service ([PSR-11](https://www.php-fig.org/psr/psr-11/)-like) passes extra arguments to factories:

```php
$mf('greeter', function ($greeting = 'Hello') {
    return function ($name) use ($greeting) {
        return $greeting.' '.$name.'!';
    };
});

$container = $mf('container');

$container->has('greeter');                   // true
$container->has('missing');                   // false
$container->get('greeter');                   // same as $mf('greeter')
call_user_func($container->get('greeter', 'Ciao'), 'Alice'); // "Ciao Alice!"
```

The container holds the same values as `$mf()`, and `$container->set($name, $value)` is `$mf($name, $value)`.

## Autowiring

`make()` creates an object and the objects its constructor needs:

```php
class Mailer {}

class Newsletter
{
    private $mailer;

    public function __construct(Mailer $mailer) { $this->mailer = $mailer; }
}

$newsletter = $mf('container')->make(Newsletter::class);
```

Objects made by `make()` are stored under their class name, so the next calls return the same instance.
Route parameters typed with a class get the object made by `make()`, with no service defined:

```php
$mf->post('/newsletter', function (Newsletter $newsletter) {
    // ...
});
```

### Interfaces

A constructor that needs an interface needs an alias to the class to use:

```php
interface CacheInterface {}

class FileCache implements CacheInterface {}

class Report
{
    public function __construct(CacheInterface $cache) { /* ... */ }
}

$mf('container')->alias(CacheInterface::class, FileCache::class);

$report = $mf('container')->make(Report::class); // receives a FileCache
```

## Built-in services

| Service | Description |
| --- | --- |
| `auth` | users, login, gates and API tokens, see [[Authentication]] |
| `cache` | cache with many drivers, see [[Cache]] |
| `cli` | options and services of the command line scripts, see [[CLI Usage]] |
| `client` | HTTP requests to other servers, see [[Client]] |
| `config` | configuration and `.env` files, see [[Configuration]] |
| `container` | the container described above |
| `cors` | CORS headers, see [[CORS]] |
| `csrf` | CSRF tokens, see [[CSRF]] |
| `database` | PDO helpers, see [[Database]] |
| `errors` | error pages, see [[Errors]] |
| `http` | maintenance, compression, cache, security headers, idempotency, tracing, deprecation and webhook middlewares, see [[Middleware]] |
| `ids` | UUID and ULID identifiers, see [[Identifiers]] |
| `limiter` | rate limiting, see [[Rate Limiting]] |
| `listener` | events, see [[Event Listener]] |
| `logger` | logs, see [[Logger]] |
| `translator` | translations, plurals and placeholders, see [[Translator]] |
| `mailer` | emails, see [[Mailer]] |
| `middleware` | middlewares, see [[Middleware]] |
| `migrations` | database migrations, see [[Migrations]] |
| `paginator` | pages of database rows, see [[Pagination]] |
| `queue` | background jobs, see [[Queue]] |
| `request` | the current request, see [[Request Response]] |
| `response` | a **new** response each time, see [[Request Response]] |
| `router` | named routes and groups, see [[Routing]] |
| `scheduler` | recurring tasks, see [[Scheduler]] |
| `session` | session values, see [[Session]] |
| `site` | health check, `security.txt`, `robots.txt` and sitemap route callbacks, see [[Site Files]] |
| `template` | PHP templates, see [[Template Engine]] |
| `upload` | uploaded files, see [[Upload]] |
| `validator` | validation rules, see [[Validation]] |

Except `response`, each is created once. Replace them like any service:

```php
$mf('logger', new MyLogger());

$mf('logger'); // MyLogger instance, used by the other services too
```

## Details

-   a string naming a function is callable too: `$mf('format', 'date')` defines a factory invoking `date()`; use an array or an object to store it as a setting
-   factories with required arguments aren't injected in route callbacks
