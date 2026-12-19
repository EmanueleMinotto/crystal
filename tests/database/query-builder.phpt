--TEST--
Query builder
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
    $pdo->exec('CREATE TABLE "order" (id INTEGER PRIMARY KEY, name TEXT, age INTEGER, group_id INTEGER, deleted TEXT)');
    $pdo->exec("INSERT INTO \"order\" (id, name, age, group_id, deleted) VALUES
        (1, 'Alice', 30, 1, NULL), (2, 'Bob', 17, 1, NULL), (3, 'Carol', 45, 2, '2026-01-01'), (4, 'Dave', 22, 3, NULL)");

    $database = $mf('database');
    $database::setPdo($pdo);

    $show = function ($value) {
        echo json_encode($value), "\n";
    };

    // reserved words are quoted
    $show($database->table('order')->count());
    $show($database->table('order')->where('age', '>=', 18)->orderBy('name', 'desc')->get());
    $show($database->table('order')->select(['id', 'name'])->where('group_id', 1)->where('age', '<', 18)->get());
    $show($database->table('order')->where('group_id', [1, 3])->pluck('name'));
    $show($database->table('order')->where('group_id', '!=', [1, 3])->pluck('name'));
    $show($database->table('order')->where('deleted', null)->pluck('id'));
    $show($database->table('order')->where('deleted', '!=', null)->pluck('id'));
    $show($database->table('order')->where('name', 'LIKE', 'A%')->first());
    $show($database->table('order')->where('name', 'nobody')->first());
    $show($database->table('order')->where('id', 3)->value('name'));
    $show($database->table('order')->orderBy('age')->limit(2)->offset(1)->pluck('name'));
    $show($database->table('order')->where('group_id', [])->get());
    $show($database->table('order')->where('group_id', '!=', [])->count());
    $show($database->table('order')->whereRaw('age > ? AND age < ?', [20, 40])->pluck('name'));
    $show([$database->table('order')->where('age', '>', 40)->exists(), $database->table('order')->where('age', '>', 99)->exists()]);
    $show($database->table('order')->where('name', 'Alice')->limit(5)->first()['id']);

    // the values are parameters
    $show($database->table('order')->where('name', "x' OR '1'='1")->count());

    // update and delete
    $show($database->table('order')->where('group_id', 1)->update(['age' => 99, 'deleted' => 'yes']));
    $show($database->table('order')->where('age', 99)->pluck('name'));
    $show($database->table('order')->where('id', 4)->delete());
    $show($database->table('order')->count());

    // invalid usage
    $invalid = [
        function ($d) { return $d->table('order; DROP TABLE x'); },
        function ($d) { return $d->table('order')->where('name); --', 'x'); },
        function ($d) { return $d->table('order')->where('name', 'OR 1=1 --', 'x'); },
        function ($d) { return $d->table('order')->where('name', '>', ['a']); },
        function ($d) { return $d->table('order')->where('name', '=', new stdClass()); },
        function ($d) { return $d->table('order')->orderBy('name', 'asc; DROP TABLE x'); },
        function ($d) { return $d->table('order')->orderBy('name)'); },
        function ($d) { return $d->table('order')->select('name, (SELECT 1)'); },
        function ($d) { return $d->table('order')->offset(3)->get(); },
        function ($d) { return $d->table('order')->update(['age' => 1]); },
        function ($d) { return $d->table('order')->delete(); },
        function ($d) { return $d->table('order')->where('id', 1)->update([]); },
        function ($d) { return $d->table('order')->where('id', 1)->update(['age = 1, name' => 'x']); },
    ];

    foreach ($invalid as $callback) {
        try {
            $callback($database);
            echo "no error\n";
        } catch (InvalidArgumentException $e) {
            echo 'invalid argument', "\n";
        } catch (LogicException $e) {
            echo 'logic', "\n";
        }
    }

    $show($database->table('order')->count());
});

?>
--EXPECT--
4
[{"id":"4","name":"Dave","age":"22","group_id":"3","deleted":null},{"id":"3","name":"Carol","age":"45","group_id":"2","deleted":"2026-01-01"},{"id":"1","name":"Alice","age":"30","group_id":"1","deleted":null}]
[{"id":"2","name":"Bob"}]
["Alice","Bob","Dave"]
["Carol"]
["1","2","4"]
["3"]
{"id":"1","name":"Alice","age":"30","group_id":"1","deleted":null}
null
"Carol"
["Dave","Alice"]
[]
4
["Alice","Dave"]
[true,false]
"1"
0
2
["Alice","Bob"]
1
3
invalid argument
invalid argument
invalid argument
invalid argument
invalid argument
invalid argument
invalid argument
invalid argument
logic
logic
logic
invalid argument
invalid argument
3
