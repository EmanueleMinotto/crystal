--TEST--
Failed logins: a counter the driver kept after the end of its window starts again
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $cache = $mf('cache');
    $cache::setDriver('array');

    $auth = $mf('auth');
    $auth->setProvider(function () {
        return null;
    }, function () {
        return null;
    });
    $auth->throttle(2, 60);

    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $base = 'crystal_auth_throttle.'.sha1('alice@example.com|127.0.0.1');

    // locked by the previous window, which ended a second ago
    $cache->set($base.'.count', 9, 60);
    $cache->set($base.'.reset', time() - 1, 60);
    var_dump($cache->get($base.'.count'));

    $auth->attempt('alice@example.com', 'wrong');
    var_dump($cache->get($base.'.count'), $auth->lockedFor('alice@example.com'));

    $auth->attempt('alice@example.com', 'wrong');
    var_dump($auth->lockedFor('alice@example.com') > 55);
});

?>
--EXPECT--
int(9)
int(1)
int(0)
bool(true)
