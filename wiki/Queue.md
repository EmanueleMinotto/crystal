The `queue` service runs slow work in the background: sending an email, resizing an image, calling a webhook.
The request adds a job and answers at once; a worker (a [[command line script|CLI Usage]]) processes jobs later.
Jobs live in the [[Database]], so there's nothing to install.

## Pushing jobs

A job has a name and a payload: an array encodable as JSON (no objects, closures or resources).

`index.php`:

```php
<?php

$mf = require __DIR__.'/crystal.php';

require __DIR__.'/bootstrap.php';

$mf('errors')->enable();

$mf->post('/signup', function ($request, $response, $queue) {
    $email = $request->validate(['email' => ['required', 'email']])['email'];

    // ... create the user, then send the email later
    $queue->push('welcome-email', ['to' => $email]);

    return $response->created(['queued' => true]);
});
```

`push($job, $payload = [], $delay = 0, $queue = 'default')` returns the id of the job.
The delay is in seconds, and a queue is just a name: use several to work on urgent jobs first.

```php
$queue->push('report', ['month' => '2026-12'], 3600);        // in an hour
$queue->push('welcome-email', ['to' => '...'], 0, 'emails'); // another queue
```

The `crystal_jobs` table is created on first use.

`pushUnique()` has the same arguments and adds the job only if the same one (name, payload and queue) is already waiting, so a double click or a repeated webhook queue it once. It returns the id of the existing job when there is one; once the job is done a new one can be added, while a failed one blocks it until `retry()` or `forget()`.
`pushMany($jobs, $queue = 'default')` adds many jobs, all or none: each is `[$job, $payload, $delay]` (payload and delay are optional) and the ids come back in the same order.

```php
$queue->pushUnique('rebuild-index', ['site' => 12]);

$ids = $queue->pushMany([
    ['welcome-email', ['to' => 'a@example.com']],
    ['welcome-email', ['to' => 'b@example.com'], 600],
], 'emails');
```

## Handling jobs

A handler is registered by job name and receives the payload and the job (`id`, `queue`, `name`, `attempts`).
Register them in a file required by both the website and the worker:

`bootstrap.php`:

```php
<?php

$mf('database')::setPdo(new PDO('sqlite:'.__DIR__.'/app.sqlite'));

$mf('queue')->handle('welcome-email', function (array $payload, array $job) {
    // send the email here, with the mailer service
    echo 'Welcome email to '.$payload['to'].' (attempt '.$job['attempts'].')'.PHP_EOL;
});
```

When a handler returns, the job is deleted; when it throws, the job fails.

## The worker

`work($queue = 'default', $max = 0, $seconds = 0)` processes ready jobs, oldest first, and returns how many it took.
It stops when there are no more jobs, after `$max` jobs or after `$seconds` (`0` means no limit).

`bin/worker.php`:

```php
<?php

$mf = require __DIR__.'/../crystal.php';

require __DIR__.'/../bootstrap.php';

$mf(function () use ($mf) {
    $count = $mf('queue')->work('default', 100, 50);

    echo 'Processed jobs: '.$count.PHP_EOL;
});
```

Run it every minute with cron (or from the [[Scheduler]], for a single crontab entry):

```
* * * * * php /var/www/app/bin/worker.php
```

### Priorities

`work()` takes a list of queues too: a job of the first one is always taken before the jobs of the next ones.

```php
$queue->work(['urgent', 'default', 'reports'], 0, 50);
```

## Failures and retries

When a handler throws, the job is retried after `backoff × attempts` seconds, until `tries` attempts. Then it stays failed, with its error.
`failed()` lists failed jobs, `retry($id)` puts one back with no attempts made, and `forget($id)` deletes one.
A job with no handler fails at once, so a typo in its name shows up in `failed()`.

```php
foreach ($queue->failed() as $job) {
    echo $job['id'].' '.$job['job_name'].': '.$job['error'].PHP_EOL;
}

$queue->retry($id);
```

A job can have its own `tries` and `backoff`, given to `handle()`: they replace the options of the queue for this job.
`backoff` can be a list with the seconds of each attempt, the last one is used for the next attempts.

```php
$queue->handle('webhook', $handler, ['tries' => 6, 'backoff' => [10, 60, 300, 3600]]);
```

Exceptions are reported by [[Errors]] too, so they reach the [[Logger]].
`size($queue = 'default')` counts jobs not failed, delayed ones included.

## Options

```php
$mf('queue')->configure([
    'table' => 'jobs',      // table of the jobs, default crystal_jobs
    'tries' => 5,           // attempts before a job fails, default 3
    'backoff' => 120,       // seconds multiplied by the attempts, or a list [10, 60, 300], default 60
    'retry_after' => 600,   // seconds before a job taken and never finished runs again, default 300
]);
```

Unknown options throw `InvalidArgumentException`.

## Events

With the [[Event Listener]], the queue dispatches `queue:pushed` (`id`, `job`, `queue`, `payload`), `queue:processing` and `queue:processed` (`job`, with `id`, `queue`, `name` and `attempts`, and `payload`) and `queue:failed` (`job`, `payload`, `exception`, `final`: no more retries).

```php
$mf('listener')->on('queue:failed', function ($event) use ($mf) {
    if ($event->final) {
        $mf('logger')->critical('Job {name} failed', ['name' => $event->job['name']]);
    }

    return $event;
});
```

See the [[Event Listener]] for how to listen to them.

## Details

-   one worker takes each job, so several workers can run together
-   a job runs **at least once**: if a worker dies mid-job it runs again after `retry_after`, so make handlers safe to repeat and set `retry_after` above the slowest job
-   a job whose worker died (fatal error, time limit) on its last attempt is marked as failed after `retry_after` seconds, with the error `The worker stopped before the job finished.`
-   `retry_after` doesn't stop a handler: PHP's execution time limit does (`set_time_limit()`)
-   the payload comes back as an array, so objects become arrays
-   it works with SQLite, MySQL and PostgreSQL
