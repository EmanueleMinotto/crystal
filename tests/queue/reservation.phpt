--TEST--
Queue: a worker that lost the reservation doesn't delete or fail the job of another one
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $mf('database')::setPdo(new PDO('sqlite::memory:'));

    $queue = $mf('queue');
    $queue->configure(['tries' => 3, 'backoff' => 0]);

    // while the handler runs, another worker takes the job (after `retry_after`)
    $steal = function ($id) use ($mf) {
        $mf('database')->query('UPDATE crystal_jobs SET reservation = ? WHERE id = ?', ['other', $id]);
    };

    $queue->handle('slow', function ($payload, $job) use ($steal) {
        $steal($job['id']);
    });
    $queue->handle('slow-failing', function ($payload, $job) use ($steal) {
        $steal($job['id']);

        throw new RuntimeException('Late');
    });

    $queue->push('slow');
    $queue->work();
    var_dump($queue->size());

    $queue->push('slow-failing');
    $queue->work();
    $rows = $mf('database')->query('SELECT job_name, reservation, error FROM crystal_jobs ORDER BY job_name');
    var_dump(count($rows));
    echo $rows[0]['job_name'], ' ', $rows[0]['reservation'], "\n";
    echo $rows[1]['job_name'], ' ', $rows[1]['reservation'], ' ', var_export($rows[1]['error'], true), "\n";
});

?>
--EXPECT--
int(1)
int(2)
slow other
slow-failing other NULL
