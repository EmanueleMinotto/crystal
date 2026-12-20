--TEST--
Scheduler: a lock taken by another process skips the task
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    date_default_timezone_set('UTC');
    $mf('cache')::setDriver('array');

    $scheduler = $mf('scheduler');
    $scheduler->add('report', '* * * * *', function () {
        echo "report\n";
    }, 60);

    // the other process counted first
    var_dump($mf('cache')->increment('crystal_scheduler.'.sha1('report'), 60));
    var_dump(array_keys($scheduler->run(strtotime('2026-12-16 09:05 UTC'))));

    // its lock is released when it ends
    $mf('cache')->delete('crystal_scheduler.'.sha1('report'));
    var_dump(array_keys($scheduler->run(strtotime('2026-12-16 09:05 UTC'))));
});

?>
--EXPECT--
int(1)
array(0) {
}
report
array(1) {
  [0]=>
  string(6) "report"
}
