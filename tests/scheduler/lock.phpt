--TEST--
Scheduler: a task with a lock isn't run again while it's running
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    date_default_timezone_set('UTC');
    $mf('cache')::setDriver('array');

    $time = strtotime('2026-12-16 09:05 UTC');
    $scheduler = $mf('scheduler');

    $scheduler->add('slow', '* * * * *', function () use ($scheduler, $time) {
        echo "slow starts\n";

        // the next cron run starts while this one is going
        var_dump(array_keys($scheduler->run($time)));
    }, 60);

    $scheduler->add('free', '* * * * *', function () {
        echo "free\n";
    });

    var_dump(array_keys($scheduler->run($time)));

    // the lock is released at the end
    var_dump(array_key_exists('slow', $scheduler->run($time)));
});

?>
--EXPECT--
slow starts
free
array(1) {
  [0]=>
  string(4) "free"
}
free
array(2) {
  [0]=>
  string(4) "slow"
  [1]=>
  string(4) "free"
}
slow starts
free
array(1) {
  [0]=>
  string(4) "free"
}
free
bool(true)
