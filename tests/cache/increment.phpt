--TEST--
Cache counters incremented without losing counts
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$dir = sys_get_temp_dir().'/crystal-increment-'.uniqid();
mkdir($dir);

$cache = $mf('cache');

foreach (['array', 'filename'] as $driver) {
    $cache::setDriver($driver, 'filename' === $driver ? $dir : null);

    echo $driver, ': ', var_export($cache->canIncrement(), true), "\n";

    // a missing counter starts from 0, the value can be read back
    var_dump($cache->increment('hits', 60), $cache->increment('hits', 60), $cache->increment('hits', 60, 5), $cache->get('hits'));

    // negative numbers subtract
    var_dump($cache->increment('hits', 60, -2));

    // the expiration is the one of the creation, the next increments don't move it
    $cache->increment('short', 2);
    sleep(1);
    $cache->increment('short', 2);
    sleep(2);
    var_dump($cache->get('short', 'expired'), $cache->increment('short', 2));

    // namespaces
    var_dump($cache->withNamespace('other')->increment('hits'), $cache->get('hits'));

    // a value that isn't a number starts again from 0
    $cache->set('text', 'abc');
    var_dump($cache->increment('text'));

    try {
        $cache->increment('not valid');
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }

    $cache->clear();
}

// drivers that can't: null, the caller counts by itself
$cache::setDriver(new class () {
    public function get($key, $default = null)
    {
        return $default;
    }

    public function set($key, $value, $ttl = null)
    {
        return true;
    }

    public function delete($key)
    {
        return true;
    }

    public function clear()
    {
        return true;
    }

    public function has($key)
    {
        return false;
    }
});
var_dump($cache->canIncrement(), $cache->increment('hits'));

foreach (array_diff(scandir($dir), ['.', '..']) as $file) {
    unlink($dir.'/'.$file);
}
rmdir($dir);

?>
--EXPECT--
array: true
int(1)
int(2)
int(7)
int(7)
int(5)
string(7) "expired"
int(1)
int(1)
int(5)
int(1)
Invalid key: not valid
filename: true
int(1)
int(2)
int(7)
int(7)
int(5)
string(7) "expired"
int(1)
int(1)
int(5)
int(1)
Invalid key: not valid
bool(false)
NULL
