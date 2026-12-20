--TEST--
The login throttle uses the address of the client behind the trusted proxies
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $mf('cache')::setDriver('array');

    $auth = $mf('auth');
    $auth->setProvider(function () {
        return null;
    }, function () {
        return null;
    });
    $auth->throttle(1, 60);
    $mf('request')->setTrustedProxies(['10.0.0.0/8']);

    // two clients behind the same proxy
    $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.1';
    $auth->attempt('alice@example.com', 'wrong');
    var_dump($auth->lockedFor('alice@example.com') > 0);

    $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.2';
    var_dump($auth->lockedFor('alice@example.com'));
});

?>
--EXPECT--
bool(true)
int(0)
