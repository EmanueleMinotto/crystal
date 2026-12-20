--TEST--
Cache counters of the redis driver
--SKIPIF--
<?php
if (!extension_loaded('redis')) {
    die('Skip: redis extension is required');
}
if (!getenv('CRYSTAL_REDIS_HOST')) {
    die('Skip: CRYSTAL_REDIS_HOST environment variable is not set');
}
?>
--FILE--
<?php
$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $cache = $mf('cache');
    $redis = new Redis();
    $redis->connect(getenv('CRYSTAL_REDIS_HOST'), (int) (getenv('CRYSTAL_REDIS_PORT') ?: 6379));
    $cache::setDriver('redis', $redis);
    $cache->delete('counter');
    $cache->delete('short');

    var_dump($cache->canIncrement());
    var_dump($cache->increment('counter', 60), $cache->increment('counter', 60), $cache->increment('counter', 60, 5), $cache->get('counter'), $cache->increment('counter', 60, -2));

    // the expiration is the one of the creation
    $cache->increment('short', 2);
    sleep(1);
    $cache->increment('short', 2);
    sleep(2);
    var_dump($cache->get('short', 'expired'));

    // other values aren't changed
    $cache->set('plain', 'abc');
    var_dump($cache->get('plain'));

    $cache->delete('counter');
    $cache->delete('plain');
});

?>
--EXPECT--
bool(true)
int(1)
int(2)
int(7)
int(7)
int(5)
string(7) "expired"
string(3) "abc"
