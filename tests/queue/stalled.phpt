--TEST--
Queue: a job whose worker stopped is failed after the last attempt
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $mf('database')::setPdo(new PDO('sqlite::memory:'));

    $queue = $mf('queue');
    $queue->configure(['tries' => 2, 'retry_after' => 10]);
    $queue->handle('job', function () {
        echo "run\n";
    });

    $id = $queue->push('job');
    $database = $mf('database');

    // taken by workers that died: reserved long ago, with every attempt used
    $database->query('UPDATE crystal_jobs SET attempts = 2, reserved_at = ?, reservation = ? WHERE id = ?', [time() - 60, 'dead', $id]);
    var_dump($queue->work());
    var_dump($queue->size());
    echo $queue->failed()[0]['error'], "\n";

    // still running (recent reservation) or with attempts left: left alone
    $queue->retry($id);
    $database->query('UPDATE crystal_jobs SET attempts = 1, reserved_at = ?, reservation = ? WHERE id = ?', [time() - 60, 'dead', $id]);
    var_dump($queue->work());
});

?>
--EXPECT--
int(0)
int(0)
The worker stopped before the job finished.
run
int(1)
