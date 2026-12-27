--TEST--
Database: strict conditions, pluck() and value() leave the query alone, count() of groups
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $database = $mf('database');
    $database::setPdo(new PDO('sqlite::memory:'));
    $database->query('CREATE TABLE posts (id INTEGER PRIMARY KEY, author TEXT)');

    foreach (['a', 'a', 'a', 'b', 'c'] as $author) {
        $database->create('posts', ['author' => $author]);
    }

    $query = $database->table('posts')->where('id', 1);
    $query->pluck('author');
    $query->value('author');
    echo json_encode($query->get()), "\n";

    echo $database->table('posts')->groupBy('author')->count(), "\n";
    echo $database->table('posts')->groupBy('author')->havingRaw('COUNT(*) > 1')->count(), "\n";
    var_export($database->table('posts')->groupBy('author')->having('author', 'z')->exists());
    echo "\n";

    $database::strictWhere();

    try {
        $database->delete('posts', ['1=1 OR ?' => 1]);
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }

    $database->delete('posts', ['author' => 'b']);
    $database->delete('posts', 1);
    echo $database->table('posts')->count(), "\n";
});

?>
--EXPECT--
[{"id":"1","author":"a"}]
3
1
false
The keys of the conditions must be column names.
3
