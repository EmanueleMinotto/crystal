The `database` service runs queries and CRUD operations over a [PDO](https://www.php.net/manual/en/book.pdo.php) connection.
Set the connection once, at the top of `index.php`:

```php
$mf = require __DIR__.'/crystal.php';

// SQLite
$mf('database')::setPdo(new PDO('sqlite:'.__DIR__.'/app.sqlite'));

// MySQL or MariaDB
$mf('database')::setPdo(new PDO('mysql:host=localhost;dbname=app;charset=utf8mb4', 'user', 'password'));

// PostgreSQL
$mf('database')::setPdo(new PDO('pgsql:host=localhost;dbname=app', 'user', 'password'));
```

Routes receive the service as `$database`:

```php
$mf->get('/api/posts/{id:[0-9]+}', function (int $id, $database) {
    return $database->read('posts', $id);
});
```

Errors are thrown as `PDOException`, and values are read as strings (`"42"`).

## Create, read, update and delete

```php
$database = $mf('database');

$id = $database->create('posts', ['title' => 'Hello', 'status' => 'draft']); // 1, the new id

$database->read('posts', $id);
// ['id' => '1', 'title' => 'Hello', 'status' => 'draft'], or null when it doesn't exist

$database->update('posts', ['status' => 'published'], $id);

$database->delete('posts', $id);
```

`read`, `update` and `delete` find rows by `id`, by another column (third argument of `read`, fourth of `update`) or by conditions:

```php
$database->read('users', 'alice@example.com', 'email');
$database->read('users', ['email' => 'alice@example.com']);

$database->update('posts', ['status' => 'archived'], ['status' => 'draft']);
$database->delete('posts', [1, 2, 3]);                           // id IN (1, 2, 3)
$database->delete('sessions', ['updated_at < ?' => time() - 86400]);
```

## Selecting rows

`select($table, $fields, $where, $order, $limit)` returns a list of rows:

```php
$database->select('posts');                                       // every row and column
$database->select('posts', 'title');                              // one column
$database->select('posts', ['id', 'title']);                      // some columns

$database->select('posts', '*', ['status' => 'published']);       // WHERE status = 'published'
$database->select('posts', '*', [], 'id DESC');                   // ORDER BY id DESC
$database->select('posts', '*', [], 'id DESC', 10);               // LIMIT 10
$database->select('posts', '*', [], 'id DESC', '10 OFFSET 20');   // LIMIT 10 OFFSET 20
```

`$fields`, `$order` and `$limit` are SQL: never pass them request values as they are. `$database::strictSelect()` makes `select()` throw `InvalidArgumentException` for anything that isn't column names (`*` included), `ORDER BY` terms (`title DESC, id`) or a number (`10`, `10 OFFSET 20`), so a request can choose among them safely, `strictSelect(false)` turns it off. The values of `$where` are parameters, but its keys that aren't column names are SQL: don't pass an array received from the request as `$where` (use `['id' => $value]`), or turn on `$database::strictWhere()`, which makes every method receiving conditions throw `InvalidArgumentException` for such keys (SQL conditions are still available with `table()->whereRaw()`).

On PHP 8, named arguments skip the defaults:

```php
// PHP 8.0+
$database->select('posts', order: 'id DESC', limit: 10);
$database->select('posts', where: ['status' => 'published']);
```

To split rows in pages, see [[Pagination]].

### Conditions

`select`, `read`, `update` and `delete` accept:

| Condition | SQL |
| --- | --- |
| `42` | `id = 42` |
| `[1, 2, 3]` | `id IN (1, 2, 3)`, an empty list matches nothing |
| `['status' => 'published']` | `status = 'published'` |
| `['status' => 'published', 'author_id' => 7]` | `status = 'published' AND author_id = 7` |
| `['views > ?' => 100]` | `(views > 100)` |
| `['status = ? OR status = ?' => ['draft', 'review']]` | `(status = 'draft' OR status = 'review')` |
| `['title LIKE ?' => '%php%', 'views > ?' => 100]` | `(title LIKE '%php%') AND (views > 100)` |
| `['status' => 'published', 'views > ?' => 100]` | `status = 'published' AND (views > 100)` |
| `['email = :email' => ['email' => 'alice@example.com']]` | `(email = 'alice@example.com')` |

Values are always query parameters, so they're safe.
A call can use positional (`?`) or named (`:email`) placeholders, not both (`InvalidArgumentException`).

## Query builder

`table($name)` builds a query with chained methods:

```php
$adults = $database->table('users')
    ->where('active', 1)
    ->where('age', '>=', 18)
    ->orderBy('name')
    ->limit(10)
    ->offset(20)
    ->get();
```

| Method | Description |
| --- | --- |
| `where($column, $value)` / `where($column, $operator, $value)` | conditions joined by `AND`; operators are `=`, `!=`, `<>`, `<`, `<=`, `>`, `>=`, `LIKE`, `NOT LIKE` |
| `whereRaw($sql, $params)` | an SQL condition with `?` placeholders, like `'views > ? AND views < ?'` |
| `select($columns)` / `orderBy($column, $direction)` / `limit($n)` / `offset($n)` | the offset needs a limit |
| `get()` / `first()` | the rows, the first row (`null` if none) |
| `value($column)` / `pluck($column)` | a value of the first row, a list of values |
| `count()` / `exists()` | number of rows (of groups with `groupBy()`), whether there are some |
| `update($values)` / `delete()` | change or remove the rows, returning how many |
| `join($table, $first, $operator, $second)` / `leftJoin(...)` | join a table, see [Joins and groups](#joins-and-groups) |
| `groupBy($columns)` / `having($column, $operator, $value)` / `havingRaw($sql, $params)` | group the rows and filter the groups |
| `sum($column)` / `avg($column)` / `min($column)` / `max($column)` | aggregates: a number (a string for dates and text), `null` when there are no rows |
| `chunk($size, $callback)` | the rows in groups, see [Big tables](#big-tables) |
| `softDeletes($column)` | `delete()` marks the rows instead of removing them, see [Soft deletes](#soft-deletes) |
| `hasMany()` / `hasOne()` / `belongsTo()` | load related rows with one query each, see [Relations](#relations) |

An array is `IN` (`NOT IN` with `!=`), and `null` is `IS NULL` (`IS NOT NULL` with `!=`):

```php
$database->table('posts')->where('status', ['draft', 'review'])->where('deleted_at', null)->count();
```

-   values are query parameters; table and column names are quoted and must be plain (letters, numbers, underscores, dots), otherwise (like a bad `orderBy()` direction or operator) `InvalidArgumentException`
-   `update()` and `delete()` need a condition, otherwise `LogicException`: use `whereRaw('1 = 1')` to change every row on purpose
-   conditions are joined by `AND` only: use `whereRaw()` for `OR` and for comparing columns
-   `LIMIT`/`OFFSET` syntax, so not SQL Server

### Joins and groups

Columns of joined tables are named with the table, and selected explicitly (the rows are arrays: two columns with the same name would overwrite each other).
Only comparison operators are accepted in a join, the names are quoted like everywhere else.

```php
$rows = $database->table('users')
    ->join('posts', 'users.id', '=', 'posts.user_id')
    ->select(['users.name', 'posts.title'])
    ->where('posts.views', '>', 100)
    ->orderBy('posts.id')
    ->get();

$noPosts = $database->table('users')
    ->leftJoin('posts', 'users.id', '=', 'posts.user_id')
    ->where('posts.id', null)
    ->pluck('users.name');

// authors with more than 10 views in total
$database->table('posts')
    ->select(['user_id'])
    ->groupBy('user_id')
    ->havingRaw('SUM(views) > ?', [10])
    ->pluck('user_id');

$database->table('posts')->sum('views');              // 45
$database->table('posts')->where('user_id', 1)->avg('views');
```

`having()` takes a column name; use `havingRaw()` for aggregates. With `groupBy()`, `count()` is the number of groups, while `sum()`, `avg()`, `min()` and `max()` return the value of the first group only: select the aggregates of every group with `query()`. `update()` and `delete()` with a join throw `LogicException`.

### Big tables

`chunk()` reads `$size` rows at a time, so memory stays low. Sort by a unique column, otherwise the groups aren't stable. The callback receives the rows and the number of the group; returning `false` stops (`chunk()` then returns `false`).

```php
$database->table('users')->where('newsletter', 1)->orderBy('id')->chunk(500, function ($users, $page) {
    foreach ($users as $user) {
        // ...
    }
});
```

The groups are read with `LIMIT`/`OFFSET`: rows that stop matching the conditions while you process them make the next group skip some.

### Soft deletes

`softDeletes($column = 'deleted_at')` is opt-in and per query: the column (a nullable `DATETIME` or `TIMESTAMP` you create yourself) holds the time of the deletion.

```php
$users = function () use ($database) {
    return $database->table('users')->softDeletes();
};

$users()->where('id', 7)->delete();      // sets deleted_at, the row stays
$users()->get();                         // without the deleted rows
$users()->onlyTrashed()->get();          // only the deleted rows
$users()->withTrashed()->count();        // all of them
$users()->where('id', 7)->restore();     // deleted_at = NULL
$users()->where('id', 7)->forceDelete(); // removes the row for real
```

A query builder is changed by each call (`where()`, `onlyTrashed()`...), so a function returning a new one for each query avoids carrying conditions over to the next.
Without `softDeletes()` nothing changes: `delete()` removes the rows.

### Relations

`hasMany()`, `hasOne()` and `belongsTo()` load the related rows of `get()` and `first()` into a field, with **one query for each relation** whatever the number of rows (no N+1):

```php
$users = $database->table('users')
    ->hasMany('posts', 'posts', 'user_id')           // $user['posts']: list of rows
    ->hasOne('latest', 'posts', 'user_id', 'id', function ($query) {
        $query->orderBy('id', 'desc');                // the related query can be changed
    })
    ->belongsTo('team', 'teams', 'team_id')          // $user['team']: a row or null
    ->get();
```

| Method | Related rows |
| --- | --- |
| `hasMany($name, $table, $foreignKey, $localKey = 'id', $callback = null)` | rows of `$table` whose `$foreignKey` equals the `$localKey` of the row, a list (empty if none) |
| `hasOne(...)` | the same, the first row or `null` |
| `belongsTo($name, $table, $foreignKey, $ownerKey = 'id', $callback = null)` | the row of `$table` whose `$ownerKey` equals the `$foreignKey` of the row, or `null` |

-   the callback receives the query of the related rows: filter, sort, or add their own relations (`$posts->hasMany('comments', ...)`); it must keep the key column selected
-   the key of the row must be in the selected columns; rows without it get an empty list or `null`
-   `value()`, `pluck()`, `count()` and the other aggregates don't load relations
-   `hasOne()` takes the first related row in the order of the query (add an `orderBy()` in the callback to choose which)

## Upsert

`upsert($table, $values, $uniqueBy, $update = null)` creates a row, or updates the existing one with the same values in the `$uniqueBy` columns (they need a unique index). It uses `ON CONFLICT` (SQLite, PostgreSQL) or `ON DUPLICATE KEY UPDATE` (MySQL, MariaDB).

```php
$database->upsert('counters', ['name' => 'visits', 'total' => 1], ['name']);          // updates every other column
$database->upsert('counters', ['name' => 'visits', 'total' => 1], ['name'], ['total']); // only total
$database->upsert('counters', ['name' => 'visits', 'total' => 1], ['name'], []);       // existing rows are left as they are
```

## Custom queries

`query($sql, $params)` runs any query and returns the rows, useful for joins and aggregations:

```php
$database->query(
    'SELECT posts.title, users.name FROM posts JOIN users ON users.id = posts.author_id WHERE posts.status = ?',
    ['published']
);

$database->query('SELECT status, COUNT(*) AS total FROM posts GROUP BY status');
// [['status' => 'draft', 'total' => '1'], ['status' => 'published', 'total' => '2']]

$database->query('CREATE TABLE IF NOT EXISTS tags (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
```

Named parameters work too: `query('SELECT * FROM users WHERE email = :email', ['email' => $email])`.
To version schema changes, see [[Migrations]].

## Transactions

`transactional()` applies all the changes of the callback, or none if it throws:

```php
$mf->post('/api/orders', function ($request, $database) {
    $order = $request->validate(['product_id' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'min' => 1]]);

    return $database->transactional(function () use ($database, $order) {
        $id = $database->create('orders', $order);
        $database->query('UPDATE products SET stock = stock - ? WHERE id = ?', [$order['quantity'], $order['product_id']]);

        return ['id' => $id]; // the result of transactional()
    });
});
```

Nested calls are part of the outer transaction, which applies or discards everything.

The same step by step:

```php
$database->beginTransaction();

try {
    $database->create('orders', $order);
    $database->query('UPDATE products SET stock = stock - 1 WHERE id = ?', [$order['product_id']]);

    $database->commit();
} catch (Throwable $exception) {
    $database->rollBack();

    throw $exception;
}

$database->inTransaction(); // false
```

## Supported databases

MySQL, MariaDB, PostgreSQL and SQLite are tested. On SQL Server `read` and the limit of `select` don't work, since it has no `LIMIT`.

Table and column names are quoted with the syntax of the database (backticks for MySQL, MariaDB and SQLite, brackets for SQL Server, double quotes for the others), so reserved words like `order` or `group` work as names.
Custom SQL (conditions, ordering, `query`) isn't changed: use `quoteIdentifier` there when needed.

```php
$database->quoteIdentifier('order');       // `order` on MySQL, "order" on PostgreSQL
$database->quoteIdentifier('app.users');   // `app`.`users` on MySQL
```

`driver()` returns the PDO driver name (`mysql`, `sqlite`, ...), to write SQL for a specific database.

## Events

With the [[Event Listener]], `create()` dispatches `database:created` (`table`, `values`, `id`), `update()` `database:updated` (`table`, `values`, `where`, `params`) and `delete()` `database:deleted` (`table`, `where`, `params`).

The query builder doesn't dispatch them, and the tables of the [[Queue]] and of the [[Migrations]] do.

See the [[Event Listener]] for how to listen to them.

## Details

-   `setPdo()` sets the `ERRMODE_EXCEPTION` and `ATTR_STRINGIFY_FETCHES` attributes of the connection
-   the connection is shared with [[Migrations]], [[Pagination]], and the `useDatabase()` and `rememberWithDatabase()` of [[Authentication]]
