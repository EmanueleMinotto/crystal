--TEST--
Queue: options, workers limits and invalid payloads
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $mf('database')::setPdo(new PDO('sqlite::memory:'));

    $queue = $mf('queue');

    try {
        $queue->configure(['unknown' => 1]);
    } catch (InvalidArgumentException $e) {
        echo $e->getMessage(), "\n";
    }

    $queue->configure(['table' => 'my_jobs', 'backoff' => 3600]);
    $queue->handle('fail', function () {
        throw new RuntimeException('No');
    });
    $queue->handle('ok', function () {
        echo "ok\n";
    });

    try {
        $queue->push('ok', ['bad' => "\xB1\x31"]);
    } catch (InvalidArgumentException $e) {
        echo substr($e->getMessage(), 0, 47), "\n";
    }

    // the table of the option is used, a failed job waits for the backoff
    $queue->push('fail');
    var_dump($queue->work());
    var_dump($queue->work());
    var_dump($queue->size());
    var_dump(count($mf('database')->select('my_jobs')));

    // the number of jobs is limited
    $queue->push('ok');
    $queue->push('ok');
    var_dump($queue->work('default', 1));
    var_dump($queue->work('default', 0, 5));
    var_dump($queue->work());

    // a job taken by a worker that never finished it is processed again after retry_after
    $queue->configure(['table' => 'my_jobs', 'retry_after' => 10, 'backoff' => 3600]);
    $id = $queue->push('ok');
    $mf('database')->query('UPDATE my_jobs SET reserved_at = ?, reservation = ?, attempts = 1 WHERE id = ?', [time(), 'x', $id]);
    var_dump($queue->work());
    $mf('database')->query('UPDATE my_jobs SET reserved_at = ?, reservation = ? WHERE id = ?', [time() - 11, 'x', $id]);

    // the job is processed again
    var_dump($queue->work());
});

?>
--EXPECT--
Unknown queue options: unknown.
The payload of the job can't be encoded as JSON
int(1)
int(0)
int(1)
int(1)
ok
int(1)
ok
int(1)
int(0)
int(0)
ok
int(1)
