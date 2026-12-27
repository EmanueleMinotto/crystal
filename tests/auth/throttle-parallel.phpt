--TEST--
Auth: parallel login attempts can't pass the throttle
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $mf('cache')::setDriver('array');
    $auth = $mf('auth');
    $calls = 0;

    // every lookup starts another attempt before the password of the first one is verified
    $auth->setProvider(function () {
    }, function () use ($auth, &$calls) {
        if (++$calls < 10) {
            $auth->attempt('a@example.com', 'wrong');
        }
    });
    $auth->throttle(3, 60);
    $auth->attempt('a@example.com', 'wrong');

    echo $calls, "\n";
});

?>
--EXPECT--
3
