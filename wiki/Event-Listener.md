The `listener` service ([PSR-14](https://www.php-fig.org/psr/psr-14/)-based) decouples parts of an application: one dispatches an event, the others react.

```php
class UserRegistered
{
    public $user;

    public function __construct(array $user) { $this->user = $user; }
}

// the reactions, defined once (e.g. in index.php)
$mf('listener')->on(UserRegistered::class, function ($event) use ($mf) {
    $mf('mailer')->send([
        'to' => $event->user['email'],
        'subject' => 'Welcome!',
        'text' => 'Hello '.$event->user['name'],
    ]);

    return $event;
});

$mf('listener')->on(UserRegistered::class, function ($event) use ($mf) {
    $mf('logger')->info('New user {email}', ['email' => $event->user['email']]);

    return $event;
});

// the route doesn't need to know them
$mf->post('/register', function ($request, $database, $listener) {
    $user = $request->validate(['name' => ['required'], 'email' => ['required', 'email']]);
    $user['id'] = $database->create('users', $user);

    $listener->dispatch(new UserRegistered($user));

    return $user;
});
```

**Listeners must return the event**: it's what the next listener receives, and the result of `dispatch()`.

## Listeners

Listeners receive the event, its name and the listener service, and run in the order they were added.

```php
$listener = $mf('listener');

$listener->on('order:paid', function ($event, $name, $dispatcher) {
    // $name is "order:paid"
    return $event;
});

$listener->off('order:paid'); // removes all the listeners of the event
```

`$listener->listening('order:paid')` tells whether an event has listeners, to skip the work of building it.

`$mf('listener')` is always the same instance, so add listeners in one place and dispatch from another.

## Changing the event

Listeners can change the event, for example to collect values from other parts:

```php
class MenuBuild
{
    public $items = [];

    public function getEventName() { return 'menu:build'; }
}

$mf('listener')->on('menu:build', function ($event) {
    $event->items[] = ['url' => '/blog', 'label' => 'Blog'];

    return $event;
});

$items = $mf('listener')->dispatch(new MenuBuild())->items; // [['url' => '/blog', 'label' => 'Blog']]
```

## Names of the events

The name of an event is:

1.  the result of its `getCrystalEventName()` method, when it exists
2.  the result of its `getEventName()` method, when it exists
3.  the class name, for other objects (`UserRegistered::class` above)
4.  the event itself, when it isn't an object

## Events without objects

```php
$mf('listener')->on('cache:cleared', function ($event) {
    echo 'The cache was cleared';

    return $event;
});

$mf('listener')->dispatch('cache:cleared');
```

## Built-in events

Events are dispatched only when a listener is registered, without listeners nothing changes. Besides the ones dispatched by [[Authentication]], the built-in events have a name and public properties (`$event->name`, and the ones listed here):

| Event | Properties |
| --- | --- |
| `auth:login`, `auth:logout`, `auth:failed`, `auth:lockout` | `user`, `identifier` |
| `database:created` | `table`, `values`, `id` |
| `database:updated` | `table`, `values`, `where`, `params` |
| `database:deleted` | `table`, `where`, `params` |
| `queue:pushed` | `id`, `job`, `queue`, `payload` |
| `queue:processing`, `queue:processed` | `job` (`id`, `queue`, `name`, `attempts`), `payload` |
| `queue:failed` | `job`, `payload`, `exception`, `final` (no more retries) |
| `mailer:sent` | `message`, `sent` |
| `migrations:migrated`, `migrations:rolledback` | `version` |
| `scheduler:ran` | `task` |
| `scheduler:failed` | `task`, `exception` |
| `upload:stored` | `file` |
| `error:reported` | `exception` |
| `cache:hit`, `cache:miss` | `key` |
| `cache:written` | `key`, `ttl`, `success` |
| `cache:deleted` | `key` |
| `cache:cleared` | `namespace` |
| `router:matched` | `method`, `path`, `regex` |
| `router:notfound` | `method`, `path`, `allowed` (methods of the routes matching the path, not empty for a 405) |

`database:*` are dispatched by `create()`, `update()` and `delete()` (the query builder isn't included), also for the tables of the queue and of the migrations. `cache:*` keys include the namespace (`users:42`) and are dispatched also for the cache used by the rate limiter, the scheduler locks and the login throttle; `cache:hit` and `cache:miss` are checked only while a listener is registered. `router:notfound` is dispatched at the end of the request, also when the [[Errors]] service is disabled. Your own events can use the same shape with `$listener->emit('order:paid', ['order' => $order])`.
