The `cache` service stores values for a while, to avoid repeating slow operations like queries or API calls.
It's [PSR-16](https://www.php-fig.org/psr/psr-16/)-like (not a strict implementation) and supports many storage backends (drivers).

```php
$mf('cache')::setDriver('filename', __DIR__.'/cache');

$mf->get('/api/stats', function ($cache, $database) {
    $stats = $cache->get('stats');

    if (is_null($stats)) {
        $stats = $database->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status');
        $cache->set('stats', $stats, 300); // for 5 minutes
    }

    return $stats;
});
```

## Computing a value once

`remember($key, $ttl, $callback)` returns the cached value or, when missing, stores and returns the result of the callback:

```php
$mf->get('/api/stats', function ($cache, $database) {
    return $cache->remember('stats', 300, function () use ($database) {
        return $database->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status');
    });
});
```

`null` is cached too.

## Basic operations

```php
$cache = $mf('cache');

$cache->set('user_42', ['name' => 'Alice'], 600); // time-to-live in seconds, forever when null
$cache->get('user_42');                           // ['name' => 'Alice'], null when missing or expired
$cache->get('user_43', []);                       // [], the default value
$cache->has('user_42');                           // true
$cache->delete('user_42');
$cache->clear();                                  // every value

$cache->setMultiple(['a' => 1, 'b' => 2], 60);
$cache->getMultiple(['a', 'b']);                  // ['a' => 1, 'b' => 2]
$cache->deleteMultiple(['a', 'b']);
```

Keys match `/^[A-Za-z0-9_.-]+$/`; values can be any serializable PHP value.

### Removing outdated values

Delete the value when the data changes:

```php
$mf->post('/api/orders', function ($request, $database, $cache) {
    $id = $database->create('orders', $request->validate(['status' => ['required']]));
    $cache->delete('stats');

    return ['id' => $id];
});
```


### Counters

`increment($key, $ttl = null, $by = 1)` adds to a counter (a missing one starts from 0) and returns the new value. The time-to-live is set when the counter is created, the next increments don't move it, `$by` can be negative:

```php
$views = $cache->increment('views', 3600);
```

With the APCu, array, filesystem, Memcached and Redis drivers concurrent requests lose no counts (the filesystem one locks a file of the cache directory). The database and chain drivers and custom ones can't: `canIncrement()` says it and `increment()` returns `null` without counting. The [[Rate Limiting]] and the login throttling of [[Authentication]] use it when available.

## Choosing a Driver

Call `setDriver` once, at the top of `index.php`. APCu is the default. The driver is shared by every cache instance, namespaced ones included.

### APCu (default)

Needs the [APCu](https://www.php.net/manual/en/book.apcu.php) extension.

```php
$cache = $mf('cache');
$cache::setDriver('apcu');
```

### Array

In memory, for the current request only: useful in tests or as the first level of a [chain](#chain).

```php
$cache = $mf('cache');
$cache::setDriver('array');
```

Values are stored serialized, so changing an object after `set` doesn't change the cached value.

### Filesystem

One file per entry (`{key}.cache`) in a directory that must exist and be writable. The TTL is checked on read.

```php
$cache = $mf('cache');
$cache::setDriver('filename', '/path/to/cache/dir');
```

Expired files are removed when read. Keys never read again pile up: the `gc` option makes 1 write out of N scan the directory (`0`, the default, never does). The `database` driver accepts it too, deleting the expired rows.

```php
$cache::setDriver('filename', '/path/to/cache/dir', ['gc' => 100]);
```

### Allowed classes

The filename, database and redis drivers store serialized values, and by default any class can be read back: someone who can write into the cache (a Redis without a password, a shared database) could forge an object. If you cache few or no objects, restrict them with `allowed_classes` (`true` by default, `false` or a list of class names; chains pass it to their drivers):

```php
$cache::setDriver('redis', $redis, ['allowed_classes' => false]);
$cache::setDriver('filename', '/path/to/cache/dir', ['allowed_classes' => [App\Money::class]]);
```

Other classes are read as `__PHP_Incomplete_Class`.

The memcached driver isn't covered: the `memcached` extension unserializes the values itself, so `allowed_classes` has no effect there. Keep the server reachable only by your application (localhost or a private network, SASL authentication) and cache scalars and arrays.

### Database

A PDO connection (MySQL, MariaDB, PostgreSQL or SQLite); the `crystal_cache` table is created if missing.

```php
$pdo = new PDO('mysql:host=localhost;dbname=myapp', 'user', 'pass');
$cache = $mf('cache');
$cache::setDriver('database', $pdo);
```

```php
$pdo = new PDO('sqlite:/path/to/cache.db');
$cache = $mf('cache');
$cache::setDriver('database', $pdo);
```

### Memcached

Needs the [memcached](https://www.php.net/manual/en/book.memcached.php) extension and a configured `Memcached` instance.

```php
$memcached = new Memcached();
$memcached->addServer('127.0.0.1', 11211);

$cache = $mf('cache');
$cache::setDriver('memcached', $memcached);
```

`clear()` flushes every server of the instance.

### Redis

Needs the [redis](https://github.com/phpredis/phpredis) extension and a connected `Redis` instance.

```php
$redis = new Redis();
$redis->connect('127.0.0.1', 6379);

$cache = $mf('cache');
$cache::setDriver('redis', $redis);
```

`clear()` flushes the selected Redis database.

### Chain

Several drivers, from the fastest to the slowest. Each is a name, a `[name, config]` pair or a custom driver object, and chains can be nested.

```php
$cache = $mf('cache');
$cache::setDriver('chain', [
    'array',
    ['redis', $redis],
    ['database', $pdo],
]);
```

-   `get` returns the value from the first driver that has it and copies it in the previous drivers, with the remaining time-to-live
-   `set`, `delete` and `clear` act on every driver
-   `has` is true when any driver has the key

Each driver stores the expiration with the value, so don't read the drivers of a chain directly.

### Custom

Any object with `get`, `set`, `delete`, `has` and `clear`; a missing method throws `InvalidArgumentException` at configuration time.

```php
$myDriver = new class () {
    private $store = [];

    public function get($key, $default = null) { return $this->store[$key] ?? $default; }
    public function set($key, $value, $ttl = null) { $this->store[$key] = $value; return true; }
    public function delete($key) { unset($this->store[$key]); return true; }
    public function clear() { $this->store = []; return true; }
    public function has($key) { return isset($this->store[$key]); }
};

$cache = $mf('cache');
$cache::setDriver($myDriver);
```

To support `clear()` on [namespaces](#namespaces), add `clearPrefix($prefix)`, deleting every key that starts with `$prefix`.

## Namespaces

`withNamespace($namespace)` returns a cache with isolated keys on the same driver. Namespaces can be nested.

```php
$cache = $mf('cache');
$users = $cache->withNamespace('users');
$admins = $users->withNamespace('admins');

$cache->set('name', 'root');
$users->set('name', 'Alice');
$admins->set('name', 'Bob');

$users->get('name'); // Alice

// clears users and users > admins, root keys and other namespaces are kept
$users->clear();
```

Namespaces follow the key rules. Keys are prefixed with the namespaces separated by `:` (`users:admins:name`), a character keys can't contain, so they can't collide.

Every built-in driver supports `clear()` on a namespace. Memcached can't list keys, so it versions the namespace: clearing changes the version and the old keys become unreachable until memcached evicts them. Custom drivers need `clearPrefix`, otherwise `RuntimeException`.

## Events

With the [[Event Listener]], the cache dispatches `cache:hit` and `cache:miss` (`key`), `cache:written` (`key`, `ttl`, `success`), `cache:deleted` (`key`) and `cache:cleared` (`namespace`). Keys include the namespace (`users:42`).

The events are dispatched also for the keys used by [[Rate Limiting]], the [[Scheduler]] locks and the login throttle, and `increment()` has none. `cache:hit` and `cache:miss` are checked only while one of them has a listener.

See the [[Event Listener]] for how to listen to them.
