--TEST--
Scheduler: the failure of a task doesn't stop the others
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    date_default_timezone_set('UTC');

    $reported = [];
    $mf('errors')->setReporter(function ($exception) use (&$reported) {
        $reported[] = $exception->getMessage();
    });

    $scheduler = $mf('scheduler');
    $scheduler->add('broken', '* * * * *', function () {
        throw new RuntimeException('Broken');
    });
    $scheduler->add('fine', '* * * * *', function () {
        echo "fine\n";
    });
    $scheduler->add('never', '0 0 1 1 *', function () {
        echo "never\n";
    });

    $results = $scheduler->run(strtotime('2026-12-16 09:05 UTC'));

    var_dump(array_keys($results));
    var_dump($results['fine']);
    echo get_class($results['broken']), "\n";
    var_dump($reported);
});

?>
--EXPECT--
fine
array(2) {
  [0]=>
  string(6) "broken"
  [1]=>
  string(4) "fine"
}
NULL
RuntimeException
array(1) {
  [0]=>
  string(6) "Broken"
}
