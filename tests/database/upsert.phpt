--TEST--
Upsert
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
    $pdo->exec('CREATE TABLE counters (name TEXT PRIMARY KEY, total INTEGER, label TEXT)');

    $database = $mf('database');
    $database::setPdo($pdo);

    $show = function () use ($database) {
        echo json_encode($database->table('counters')->orderBy('name')->get()), "\n";
    };

    $database->upsert('counters', ['name' => 'visits', 'total' => 1, 'label' => 'a'], ['name']);
    $show();
    $database->upsert('counters', ['name' => 'visits', 'total' => 5, 'label' => 'b'], ['name']);
    $show();
    $database->upsert('counters', ['name' => 'visits', 'total' => 9, 'label' => 'c'], ['name'], ['total']);
    $show();
    $database->upsert('counters', ['name' => 'visits', 'total' => 0, 'label' => 'd'], ['name'], []);
    $database->upsert('counters', ['name' => 'clicks', 'total' => 2, 'label' => 'e'], ['name'], []);
    $show();

    try {
        $database->upsert('counters', [], ['name']);
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }
});

?>
--EXPECT--
[{"name":"visits","total":"1","label":"a"}]
[{"name":"visits","total":"5","label":"b"}]
[{"name":"visits","total":"9","label":"b"}]
[{"name":"clicks","total":"2","label":"e"},{"name":"visits","total":"9","label":"b"}]
Values and unique columns are required.
