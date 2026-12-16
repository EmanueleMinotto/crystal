--TEST--
Queue: jobs are pushed, processed, retried and failed
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $mf('database')::setPdo(new PDO('sqlite::memory:'));

    $queue = $mf('queue');
    $queue->configure(['tries' => 2, 'backoff' => 0]);

    $queue->handle('greet', function ($payload, $job) {
        echo 'Hello '.$payload['name'].' ('.$job['name'].', attempt '.$job['attempts'].")\n";
    });

    $attempts = 0;
    $queue->handle('flaky', function () use (&$attempts) {
        if (++$attempts < 2) {
            throw new RuntimeException('Not yet');
        }

        echo "flaky done\n";
    });
    $queue->handle('broken', function () {
        throw new DomainException('Always');
    });

    $first = $queue->push('greet', ['name' => 'Alice']);
    $queue->push('greet', ['name' => 'Bob']);
    $queue->push('later', [], 3600);
    $queue->push('greet', ['name' => 'Other queue'], 0, 'mail');

    var_dump(strlen($first) > 10);
    var_dump($queue->size());

    // the oldest first, the delayed job and the other queue are left alone
    var_dump($queue->work());
    var_dump($queue->size());
    var_dump($queue->size('mail'));

    var_dump($queue->work('default', 1));

    // a failure is retried, then the job is deleted
    $queue->push('flaky');
    var_dump($queue->work());
    var_dump($queue->size());
    var_dump($queue->work());
    var_dump($queue->size());

    // the last attempt fails: the job is kept as failed
    $queue->push('broken');
    $queue->push('missing');
    var_dump($queue->work());
    var_dump($queue->work());

    $failed = $queue->failed();
    var_dump(count($failed));
    echo $failed[0]['error'], "\n";
    echo $failed[1]['error'], "\n";

    // retry puts it back, with no attempts
    var_dump($queue->retry($failed[0]['id']));
    var_dump($queue->retry($failed[0]['id']));
    var_dump($queue->retry('missing'));
    var_dump(count($queue->failed()));

    $queue->forget($failed[0]['id']);
    var_dump($queue->size());
});

?>
--EXPECT--
bool(true)
int(3)
Hello Alice (greet, attempt 1)
Hello Bob (greet, attempt 1)
int(2)
int(1)
int(1)
int(0)
flaky done
int(2)
int(1)
int(0)
int(1)
int(3)
int(0)
int(2)
DomainException: Always
LogicException: The job "missing" has no handler, register it with queue->handle().
bool(true)
bool(false)
bool(false)
int(1)
int(1)
