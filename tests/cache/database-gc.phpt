--TEST--
Cache: the database driver removes the expired rows with the gc option
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $pdo = new PDO('sqlite::memory:');
    $cache = $mf('cache');
    $cache::setDriver('database', $pdo, ['gc' => 1]);
    $pdo->exec("INSERT INTO crystal_cache VALUES ('old', 's:1:\"a\";', 1)");
    $cache->set('forever', 1);
    $cache->set('new', 1, 60);

    echo implode(' ', $pdo->query('SELECT cache_key FROM crystal_cache ORDER BY cache_key')->fetchAll(PDO::FETCH_COLUMN)), "\n";
});

?>
--EXPECT--
forever new
