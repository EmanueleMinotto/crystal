The `scheduler` service runs recurring tasks, like cleaning the old sessions every night or processing the [[Queue]] every minute.
The server only needs **one** cron entry, the tasks are defined in your code, so they're versioned with the application.

## Defining the tasks

`add($name, $expression, $callback)` registers a task, `run()` runs the ones due in the current minute.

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

Then ask cron to start the script every minute:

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
Like cron does, when both the day of the month and the day of the week are set (like `0 12 13 * 5`) the task runs when **either** matches.

The aliases are `@hourly` (`0 * * * *`), `@daily` (`0 0 * * *`), `@weekly` (`0 0 * * 0`), `@monthly` (`0 0 1 * *`) and `@yearly` (`0 0 1 1 *`).
An invalid expression, or a name already used, throws an `InvalidArgumentException` when the task is added.

## Failures

An exception in a task doesn't stop the other ones: it's reported by the [[Errors]] service (so it's logged) and `run()` returns it.
`run()` returns the tasks it ran: the name is the key, the value is `null` when the task ended and the exception when it threw.

```php
foreach ($scheduler->run() as $name => $exception) {
    if (!is_null($exception)) {
        fwrite(STDERR, $name.': '.$exception->getMessage().PHP_EOL);
    }
}
```

## Details

-   times are in the default timezone of PHP: set it with `date_default_timezone_set()` (cron uses the timezone of the server instead)
-   `due($time = null)` returns the names of the tasks due in the minute of a timestamp without running them, `run($time = null)` runs them: pass a time to test the schedule
-   the tasks run one after the other in the same process, so a slow task delays the next ones: keep them short and use the [[Queue]] for the slow work
-   cron may start a script while the previous run is still going: don't schedule a task that can't run twice at the same time, or use the [[Rate Limiting]] `attempt()` as a lock
-   a minute skipped (server down) isn't run later
