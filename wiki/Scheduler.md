The `scheduler` service runs recurring tasks, like cleaning old sessions every night or processing the [[Queue]] every minute.
The server needs **one** cron entry; the tasks live in your code, versioned with the application.

## Defining the tasks

`add($name, $expression, $callback)` registers a task, and `run()` runs those due in the current minute.

`bin/schedule.php`:

```php
<?php

$mf = require __DIR__.'/../crystal.php';

$mf('database')::setPdo(new PDO('sqlite:'.__DIR__.'/../app.sqlite'));

$scheduler = $mf('scheduler');

$scheduler->add('cleanup', '30 3 * * *', function () use ($mf) {
    $mf('database')->delete('sessions', ['updated_at < ?' => time() - 7 * 86400]);
});

$scheduler->add('queue', '* * * * *', function () use ($mf) {
    $mf('queue')->work('default', 100, 50);
});

$scheduler->add('report', '@weekly', function () use ($mf) {
    $mf('logger')->info('Weekly report');
});

$mf(function () use ($scheduler) {
    foreach ($scheduler->run() as $name => $result) {
        echo $name.': '.(is_null($result) ? 'done' : 'failed').PHP_EOL;
    }
});
```

Then have cron start the script every minute:

```
* * * * * php /var/www/app/bin/schedule.php
```

## Cron expressions

Five fields: minute, hour, day of the month, month and day of the week.

| Field | Values |
| --- | --- |
| minute | `0`-`59` |
| hour | `0`-`23` |
| day of the month | `1`-`31` |
| month | `1`-`12` |
| day of the week | `0`-`7`, both `0` and `7` are Sunday |

Each field is:

-   `*`: every value
-   a number, like `5`
-   a range, like `9-17`
-   a list, like `1,15` (the items can be ranges or steps too, like `0-10,30`)
-   a step, like `*/15` (every 15), `0-30/10` (0, 10, 20 and 30) or `5/20` (from 5, every 20)

Examples: `*/5 * * * *` every five minutes, `0 9-17 * * 1-5` at the start of every working hour, `0 0 1,15 * *` on the 1st and the 15th.
As in cron, when both day of the month and day of the week are set (`0 12 13 * 5`), the task runs when **either** matches.

The aliases are `@hourly` (`0 * * * *`), `@daily` (`0 0 * * *`), `@weekly` (`0 0 * * 0`), `@monthly` (`0 0 1 * *`) and `@yearly` (`0 0 1 1 *`).
An invalid expression or a name already used throws `InvalidArgumentException` when the task is added.

## Failures

An exception doesn't stop the other tasks: [[Errors]] reports it (so it's logged) and `run()` returns it.
`run()` returns the tasks it ran, by name: `null` when the task ended, the exception when it threw.

```php
foreach ($scheduler->run() as $name => $exception) {
    if (!is_null($exception)) {
        fwrite(STDERR, $name.': '.$exception->getMessage().PHP_EOL);
    }
}
```

## Events

With the [[Event Listener]], the scheduler dispatches `scheduler:ran` (`task`) after a task and `scheduler:failed` (`task`, `exception`) when it throws.

See the [[Event Listener]] for how to listen to them.

## Details

-   times use PHP's default timezone (`date_default_timezone_set()`), not the server's like cron
-   `due($time = null)` lists the tasks due in the minute of a timestamp without running them, and `run($time = null)` runs them: pass a time to test the schedule
-   tasks run one after the other in one process: keep them short, and use the [[Queue]] for slow work
-   cron can start a script while the previous run is still going: for tasks that can't overlap, pass the seconds of a lock as fourth argument, `add('report', '* * * * *', $callback, 600)`. The task keeps a lock in the [[Cache]] while it runs (released when it ends, or after those seconds if the process dies) and a run starting meanwhile skips it: it isn't in the results. Use a cache driver shared by the processes, not `array`, and a lock longer than the task. With a cache driver that counts without losing counts (see `canIncrement()` in [[Cache]]) the lock is atomic, two runs in the same second can't both start; with the others the check and the lock aren't, and they can
-   a skipped minute (server down) isn't run later
