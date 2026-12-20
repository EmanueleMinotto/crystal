--TEST--
Query builder: joins, groups, aggregates, chunks, soft deletes and relations
--SKIPIF--
<?php

if (!extension_loaded('pdo_sqlite')) {
    die('Skip: pdo_sqlite is required');
}

?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, profile_id INTEGER, deleted_at TEXT)');
    $pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, user_id INTEGER, title TEXT, views INTEGER, deleted_at TEXT)');
    $pdo->exec('CREATE TABLE profiles (id INTEGER PRIMARY KEY, bio TEXT)');
    $pdo->exec("INSERT INTO users (id, name, profile_id) VALUES (1, 'Alice', 1), (2, 'Bob', NULL), (3, 'Carol', 9)");
    $pdo->exec("INSERT INTO profiles (id, bio) VALUES (1, 'Hello')");
    $pdo->exec("INSERT INTO posts (id, user_id, title, views) VALUES (1, 1, 'A1', 10), (2, 1, 'A2', 30), (3, 2, 'B1', 5)");

    $database = $mf('database');
    $database::setPdo($pdo);

    $show = function ($value) {
        echo json_encode($value), "\n";
    };

    // joins
    $show($database->table('users')->join('posts', 'users.id', '=', 'posts.user_id')
        ->select(['users.name', 'posts.title'])->orderBy('posts.id')->get());
    $show($database->table('users')->leftJoin('posts', 'users.id', '=', 'posts.user_id')
        ->where('posts.id', null)->pluck('users.name'));
    $show($database->table('users')->join('posts', 'users.id', '=', 'posts.user_id')->count());

    // groups
    $show($database->table('posts')->select(['user_id'])->groupBy('user_id')->having('user_id', '>', 0)->orderBy('user_id')->get());
    $show($database->table('posts')->select(['user_id'])->groupBy('user_id')->havingRaw('SUM(views) > CAST(? AS INTEGER)', [10])->pluck('user_id'));

    // aggregates
    $show([
        $database->table('posts')->sum('views'),
        $database->table('posts')->avg('views'),
        $database->table('posts')->min('views'),
        $database->table('posts')->max('views'),
        $database->table('posts')->where('id', 99)->sum('views'),
        $database->table('posts')->where('id', 99)->count(),
        $database->table('posts')->min('title'),
    ]);

    // chunks
    $database->table('posts')->orderBy('id')->chunk(2, function ($rows, $page) {
        echo $page, ': ', implode(',', array_column($rows, 'id')), "\n";
    });
    var_dump($database->table('posts')->orderBy('id')->chunk(1, function () {
        return false;
    }));

    // joins can't update
    try {
        $database->table('users')->join('posts', 'users.id', '=', 'posts.user_id')->where('users.id', 1)->delete();
    } catch (LogicException $e) {
        echo $e->getMessage(), "\n";
    }

    try {
        $database->table('users')->join('posts', 'users.id', 'OR 1=1 --', 'posts.user_id');
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }

    // soft deletes
    $users = function () use ($database) {
        return $database->table('users')->softDeletes();
    };
    $show($users()->where('id', 2)->delete());
    $show($users()->pluck('name'));
    $show($users()->onlyTrashed()->pluck('name'));
    $show($users()->withTrashed()->count());
    $show($database->table('users')->count());
    $show($users()->where('id', 2)->restore());
    $show($users()->pluck('name'));
    $users()->where('id', 3)->delete();
    $show($users()->where('id', 3)->forceDelete());
    $show($users()->withTrashed()->pluck('name'));
    $show($users()->join('posts', 'users.id', '=', 'posts.user_id')->count());

    try {
        $database->table('users')->where('id', 1)->restore();
    } catch (LogicException $e) {
        echo $e->getMessage(), "\n";
    }

    // relations: one query for each, whatever the rows; Carol has no posts and a missing profile
    $pdo->exec("INSERT INTO users (id, name, profile_id) VALUES (3, 'Carol', 9)");

    $show($database->table('users')->orderBy('id')
        ->hasMany('posts', 'posts', 'user_id', 'id', function ($query) {
            $query->orderBy('id', 'desc');
        })
        ->hasOne('first_post', 'posts', 'user_id')
        ->belongsTo('profile', 'profiles', 'profile_id')
        ->get());
    $show($database->table('posts')->where('id', 3)->belongsTo('author', 'users', 'user_id')->first());
    $show($database->table('users')->where('id', 1)->hasMany('posts', 'posts', 'user_id')->value('name'));
    $show($database->table('users')->where('id', 1)->hasMany('posts', 'posts', 'user_id')->pluck('id'));
    $show($database->table('users')->where('id', 99)->hasMany('posts', 'posts', 'user_id')->get());

    // nested
    $show($database->table('users')->where('id', 1)->hasMany('posts', 'posts', 'user_id', 'id', function ($posts) {
        $posts->belongsTo('author', 'users', 'user_id')->where('views', '>', 10);
    })->first());

    // having with two arguments, and the invalid arguments
    $show($database->table('posts')->select(['user_id'])->groupBy('user_id')->having('user_id', 2)->pluck('user_id'));

    foreach ([
        function () use ($database) {
            $database->table('posts')->having('user_id', 'DROP', 1);
        },
        function () use ($database) {
            $database->table('posts')->chunk(0, 'strlen');
        },
        function () use ($database) {
            $database->table('posts')->hasMany('x', 'posts', 'user_id', 'id', 'not a function');
        },
    ] as $invalid) {
        try {
            $invalid();
        } catch (InvalidArgumentException $e) {
            echo get_class($e), "\n";
        }
    }

    // the last group is complete: another one is read, and it's empty
    $groups = 0;
    var_dump($database->table('posts')->orderBy('id')->chunk(3, function () use (&$groups) {
        ++$groups;
    }), $groups);

});

?>
--EXPECT--
[{"name":"Alice","title":"A1"},{"name":"Alice","title":"A2"},{"name":"Bob","title":"B1"}]
["Carol"]
3
[{"user_id":"1"},{"user_id":"2"}]
["1"]
[45,15,5,30,null,0,"A1"]
1: 1,2
2: 3
bool(false)
Updating or deleting rows of a query with joins isn't supported.
Invalid operator for the join: OR 1=1 --
1
["Alice","Carol"]
["Bob"]
3
3
1
["Alice","Bob","Carol"]
1
["Alice","Bob"]
3
Enable the soft deletes with softDeletes() first.
[{"id":"1","name":"Alice","profile_id":"1","deleted_at":null,"posts":[{"id":"2","user_id":"1","title":"A2","views":"30","deleted_at":null},{"id":"1","user_id":"1","title":"A1","views":"10","deleted_at":null}],"first_post":{"id":"1","user_id":"1","title":"A1","views":"10","deleted_at":null},"profile":{"id":"1","bio":"Hello"}},{"id":"2","name":"Bob","profile_id":null,"deleted_at":null,"posts":[{"id":"3","user_id":"2","title":"B1","views":"5","deleted_at":null}],"first_post":{"id":"3","user_id":"2","title":"B1","views":"5","deleted_at":null},"profile":null},{"id":"3","name":"Carol","profile_id":"9","deleted_at":null,"posts":[],"first_post":null,"profile":null}]
{"id":"3","user_id":"2","title":"B1","views":"5","deleted_at":null,"author":{"id":"2","name":"Bob","profile_id":null,"deleted_at":null}}
"Alice"
["1"]
[]
{"id":"1","name":"Alice","profile_id":"1","deleted_at":null,"posts":[{"id":"2","user_id":"1","title":"A2","views":"30","deleted_at":null,"author":{"id":"1","name":"Alice","profile_id":"1","deleted_at":null}}]}
["2"]
InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
bool(true)
int(1)
