--TEST--
Hits counted with a cache driver that can't increment
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf('cache')::setDriver(new class () {
    private $store = [];

    public function get($key, $default = null)
    {
        return $this->store[$key] ?? $default;
    }

    public function set($key, $value, $ttl = null)
    {
        $this->store[$key] = $value;

        return true;
    }

    public function delete($key)
    {
        unset($this->store[$key]);

        return true;
    }

    public function clear()
    {
        $this->store = [];

        return true;
    }

    public function has($key)
    {
        return isset($this->store[$key]);
    }
});

$limiter = $mf('limiter');

var_dump($limiter->attempt('a', 2, 60), $limiter->attempt('a', 2, 60), $limiter->attempt('a', 2, 60));
var_dump($limiter->hits('a'), $limiter->remaining('a', 2), $limiter->availableIn('a') > 55);
$limiter->clear('a');
var_dump($limiter->hits('a'));

?>
--EXPECT--
bool(true)
bool(true)
bool(false)
int(2)
int(0)
bool(true)
int(0)
