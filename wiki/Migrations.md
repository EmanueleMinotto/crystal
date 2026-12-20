The `migrations` service versions schema changes, so every copy of the application (your computer, the server) updates the same way, using the [[Database]] connection.

## Migration files

A migration is a file in a directory: its name (without `.php`) is the version, and it returns the `up` callback or an array with `up` and `down`, which receive the [[Database]] service.

```
migrations/
├── 20260101000000_create_posts.php
└── 20260102000000_create_comments.php
```

`migrations/20260101000000_create_posts.php`:

```php
<?php

return [
    'up' => function ($db) {
        $db->query('CREATE TABLE posts (id INTEGER PRIMARY KEY, title TEXT NOT NULL)');
    },
    'down' => function ($db) {
        $db->query('DROP TABLE posts');
    },
];
```

`migrations/20260102000000_create_comments.php`:

```php
<?php

return [
    'up' => function ($db) {
        $db->query('CREATE TABLE comments (id INTEGER PRIMARY KEY, post_id INTEGER NOT NULL, text TEXT NOT NULL)');
    },
    'down' => function ($db) {
        $db->query('DROP TABLE comments');
    },
];
```

A file can return only `up`, and then can't be reverted:

```php
<?php

return function ($db) {
    $db->create('posts', ['title' => 'Welcome!']);
};
```

Versions are sorted in [natural order](https://www.php.net/manual/en/function.strnatcmp.php): timestamps keep the order across parallel branches.

## Applying the migrations

### From the command line

A [[CLI Usage]] script applies, reverts and lists migrations.

`bin/migrate.php`:

```php
<?php

$mf = require __DIR__.'/../crystal.php';

$mf('database')::setPdo(new PDO('sqlite:'.__DIR__.'/../app.sqlite'));

// Usage: php bin/migrate.php [migrate|rollback|status]
$mf(function ($command = 'migrate') use ($mf) {
    $migrations = $mf('migrations');
    $migrations->load(__DIR__.'/../migrations');

    if ('status' === $command) {
        echo 'Applied: '.implode(', ', $migrations->applied()).PHP_EOL;
        echo 'Pending: '.implode(', ', $migrations->pending()).PHP_EOL;

        return;
    }

    $versions = 'rollback' === $command ? $migrations->rollback() : $migrations->migrate();

    echo implode(PHP_EOL, $versions).PHP_EOL;
});
```

```bash
$ php bin/migrate.php
20260101000000_create_posts
20260102000000_create_comments

$ php bin/migrate.php rollback
20260102000000_create_comments
```

### From a protected route

Without a command line (see [[When to use crystal]]), use a route for administrators and remove it afterwards:

```php
$mf->get('/admin/migrate', $mf('middleware')->wrap(function ($migrations) {
    $migrations->load(__DIR__.'/migrations');

    return ['applied' => $migrations->migrate()];
}, $mf('auth')->middleware('admin')));
```

## Methods

```php
$migrations = $mf('migrations');

$migrations->migrate();                              // apply the pending migrations, returns their versions
$migrations->migrate('20260101000000_create_posts'); // apply them up to a version (included)

$migrations->rollback();                             // revert the latest applied migration
$migrations->rollback(3);                            // revert the latest 3

$migrations->applied();                              // applied versions
$migrations->pending();                              // pending versions
```

Reverting a migration without `down`, or one no longer registered, throws `RuntimeException`.

### Migrations without files

```php
$migrations->add('20260101000000_create_users', function ($db) {
    $db->query('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE)');
}, function ($db) {
    $db->query('DROP TABLE users');
});
```

### The versions table

Applied versions are stored in the `crystal_migrations` table, created automatically on first use:

```php
$migrations->setTable('my_migrations');
```

## Failures

Each migration runs in a [transaction](Database#transactions): if it throws, the changes are reverted, the migration isn't marked as applied and the exception stops the next ones.

MySQL and some other databases [implicitly commit](https://dev.mysql.com/doc/refman/8.0/en/implicit-commit.html) on statements like `CREATE TABLE`, so changes before a failure can't be reverted: prefer one schema change per migration.

## Events

With the [[Event Listener]], the service dispatches `migrations:migrated` and `migrations:rolledback` (`version`) after each migration. Their rows in the tracking table dispatch the `database:*` events too.

See the [[Event Listener]] for how to listen to them.
