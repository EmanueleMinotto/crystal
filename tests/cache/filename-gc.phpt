--TEST--
Cache: the gc of the filename driver reads only the beginning of the files
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $dir = sys_get_temp_dir().'/crystal-gc-'.uniqid();
    mkdir($dir);

    $cache = $mf('cache');
    $cache::setDriver('filename', $dir, ['gc' => 1]);

    // a big value with a short life, one without expiration and one with a long life
    $cache->set('short', str_repeat('x', 100000), 1);
    $cache->set('forever', 'a');
    $cache->set('long', 'b', 3600);

    // the files written before this version had the value first
    file_put_contents($dir.'/'.basename(glob($dir.'/*.cache')[0]).'.old.cache', serialize(['value' => 1, 'expires' => time() - 10]));

    sleep(2);
    $cache->set('trigger', 1);

    echo count(glob($dir.'/*.cache')), "\n";
    var_dump($cache->get('short'), $cache->get('forever'), $cache->get('long'), $cache->get('trigger'));

    foreach (array_diff(scandir($dir), ['.', '..']) as $file) {
        unlink($dir.'/'.$file);
    }

    rmdir($dir);
});

?>
--EXPECT--
3
NULL
string(1) "a"
string(1) "b"
int(1)
