--TEST--
Cache filename and database drivers validate their configuration
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $cache = $mf('cache');

    foreach (array(array('filename', ''), array('filename', null), array('database', 'not a PDO')) as $case) {
        try {
            $cache::setDriver($case[0], $case[1]);
            echo "no exception\n";
        } catch (\InvalidArgumentException $e) {
            echo $e->getMessage(), "\n";
        }
    }

    try {
        $cache::setDriver('filename', __DIR__.'/does-not-exist');
        echo "no exception\n";
    } catch (\RuntimeException $e) {
        echo $e->getMessage() === 'Cache directory is not writable: '.__DIR__.'/does-not-exist' ? "ok\n" : "ko\n";
    }
});

?>
--EXPECT--
filename driver requires a directory path as second argument
filename driver requires a directory path as second argument
database driver requires a PDO instance as second argument
ok
