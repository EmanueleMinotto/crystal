--TEST--
Scheduler: cron expressions, due tasks and failures
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    date_default_timezone_set('UTC');

    $scheduler = $mf('scheduler');
    $log = function ($name) {
        return function () use ($name) {
            echo "run $name\n";
        };
    };

    $scheduler->add('every-minute', '* * * * *', $log('every-minute'));
    $scheduler->add('quarter', '*/15 * * * *', $log('quarter'));
    $scheduler->add('range', '0-10/5 9-17 * * 1-5', $log('range'));
    $scheduler->add('list', '30 8 1,15 * *', $log('list'));
    $scheduler->add('sunday', '0 0 * * 7', $log('sunday'));
    $scheduler->add('either', '0 12 13 * 5', $log('either'));
    $scheduler->add('hourly', '@hourly', $log('hourly'));
    $scheduler->add('start', '5/20 * * * *', $log('start'));

    // Wednesday 2026-12-16 09:05, Sunday 2026-12-20 00:00, Friday 2026-02-13 12:00, Friday 2026-12-18 12:00
    foreach (['2026-12-16 09:05', '2026-12-20 00:00', '2026-02-13 12:00', '2026-12-18 12:00', '2026-12-01 08:30'] as $time) {
        echo $time, ': ', implode(', ', $scheduler->due(strtotime($time.' UTC'))), "\n";
    }

    foreach (['* * *', '60 * * * *', '* 24 * * *', '* * 0 * *', '*/0 * * * *', '5-1 * * * *', 'a * * * *', '* * * 13 *'] as $expression) {
        try {
            $scheduler->add('invalid', $expression, $log('invalid'));
        } catch (InvalidArgumentException $e) {
            echo $e->getMessage(), "\n";
        }
    }

    try {
        $scheduler->add('hourly', '* * * * *', $log('hourly'));
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }
});

?>
--EXPECT--
2026-12-16 09:05: every-minute, range, start
2026-12-20 00:00: every-minute, quarter, sunday, hourly
2026-02-13 12:00: every-minute, quarter, range, either, hourly
2026-12-18 12:00: every-minute, quarter, range, either, hourly
2026-12-01 08:30: every-minute, quarter, list
The cron expression "* * *" must have 5 fields.
The cron field "60" isn't valid.
The cron field "24" isn't valid.
The cron field "0" isn't valid.
The cron field "*/0" isn't valid.
The cron field "5-1" isn't valid.
The cron field "a" isn't valid.
The cron field "13" isn't valid.
Task "hourly" already registered.
