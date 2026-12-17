The `queue` service runs slow work in the background: sending an email, resizing an image, calling a webhook.
The request adds a job and answers at once, a worker (a [[command line script|CLI Usage]]) processes the jobs later.
The jobs are stored with the [[Database]] service, so there's nothing to install.

## Pushing jobs

A job has a name and a payload: an array that must be encodable as JSON, so no objects, closures or resources.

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
The delay is in seconds, and a queue is just a name: use more queues to work on the urgent jobs first.

```php
$queue->push('report', ['month' => '2026-12'], 3600);        // in an hour
$queue->push('welcome-email', ['to' => '...'], 0, 'emails'); // another queue
```

The table (`crystal_jobs`) is created the first time the queue is used.

## Handling jobs

The handlers are registered with the name of the job, they receive the payload and the job (`id`, `queue`, `name` and `attempts`).
Register them in a file required by both the website and the worker, like `bootstrap.php`:

`bootstrap.php`:

```php
<?php

$mf('database')::setPdo(new PDO('sqlite:'.__DIR__.'/app.sqlite'));

$mf('queue')->handle('welcome-email', function (array $payload, array $job) {
    // send the email here, with the mailer service
    echo 'Welcome email to '.$payload['to'].' (attempt '.$job['attempts'].')'.PHP_EOL;
});
```

A handler that returns is done and the job is deleted, a handler that throws fails.

## The worker

`work($queue = 'default', $max = 0, $seconds = 0)` processes the jobs that are ready, the oldest first, and returns how many it took.
It stops when there are no more jobs, after `$max` jobs or when `$seconds` have passed, whichever comes first (`0` means no limit).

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

Run it every minute with cron (or from the [[Scheduler]], to keep a single entry in the crontab):

```
* * * * * php /var/www/app/bin/worker.php
```

On hostings without cron, run it from a route protected by a secret and called by an external service that visits it every minute.

## Failures and retries

When a handler throws, the job is tried again after `backoff × attempts` seconds, until `tries` attempts have been made.
Then it's kept as failed, with the error: `failed()` lists the failed jobs, `retry($id)` puts one back in its queue with no attempts made and `forget($id)` deletes a job.
A job with no handler fails at once, so the typo in its name shows up in `failed()`.

```php
foreach ($queue->failed() as $job) {
    echo $job['id'].' '.$job['job_name'].': '.$job['error'].PHP_EOL;
}

$queue->retry($id);
```

Exceptions are reported by the [[Errors]] service too, so they end up in the [[Logger]].
`size($queue = 'default')` is the number of jobs not failed, delayed ones included.

## Options

```php
$mf('queue')->configure([
    'table' => 'jobs',      // table of the jobs, default crystal_jobs
    'tries' => 5,           // attempts before a job fails, default 3
    'backoff' => 120,       // seconds multiplied by the attempts, default 60
    'retry_after' => 600,   // seconds after which a job that was taken and never finished is processed again, default 300
]);
```

Unknown options throw an `InvalidArgumentException`.

## Details

-   a job is taken by one worker only, so more workers can run at the same time
-   a job runs **at least once**: when a worker dies in the middle of a job it runs again after `retry_after` seconds, so make handlers safe to repeat and set `retry_after` higher than the slowest job
-   `retry_after` doesn't stop a handler: the limit of the execution time of PHP does (see `set_time_limit()`)
-   the payload is given back as an array, so the objects of the payload become arrays
-   `queue` works with SQLite, MySQL and PostgreSQL (the `payload` is `LONGTEXT` on MySQL)
