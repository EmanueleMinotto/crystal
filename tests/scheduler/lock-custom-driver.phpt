--TEST--
Scheduler: the lock with a cache driver that can't increment
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    date_default_timezone_set('UTC');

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

        public function has($key)
        {
            return isset($this->store[$key]);
        }

        public function clear()
        {
            $this->store = [];

            return true;
        }
    });

    var_dump($mf('cache')->canIncrement());

    $time = strtotime('2026-12-16 09:05 UTC');
    $scheduler = $mf('scheduler');
    $scheduler->add('slow', '* * * * *', function () use ($scheduler, $time) {
        echo "slow starts\n";

        // the next cron run starts while this one is going
        var_dump(array_keys($scheduler->run($time)));
    }, 60);

    var_dump(array_keys($scheduler->run($time)));
});

?>
--EXPECT--
bool(false)
slow starts
array(0) {
}
array(1) {
  [0]=>
  string(4) "slow"
}
