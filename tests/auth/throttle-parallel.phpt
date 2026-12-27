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

    // other attempts counted between the check of the lock and the count of this one
    $mf('cache')::setDriver(new class () {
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

        public function has($key)
        {
            return false;
        }

        public function clear()
        {
            return true;
        }

        public function incrementAtomic($key, $ttl, $by)
        {
            return 4;
        }
    });
    var_dump($auth->attempt('a@example.com', 'wrong'));
    echo $calls, "\n";
});

?>
--EXPECT--
3
bool(false)
3
