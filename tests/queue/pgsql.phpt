--TEST--
Queue with PostgreSQL
--SKIPIF--
<?php
if (!extension_loaded('pdo_pgsql')) {
    die('Skip: pdo_pgsql is required');
}
if (!getenv('CRYSTAL_PGSQL_DSN')) {
    die('Skip: CRYSTAL_PGSQL_DSN environment variable is not set');
}
?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $pdo = new PDO(getenv('CRYSTAL_PGSQL_DSN'), getenv('CRYSTAL_PGSQL_USER') ?: null, getenv('CRYSTAL_PGSQL_PASS') ?: null);
    $pdo->exec('DROP TABLE IF EXISTS crystal_jobs');

    $mf('database')::setPdo($pdo);

    $queue = $mf('queue');
    $queue->configure(['tries' => 2, 'backoff' => 0]);
    $queue->handle('greet', function ($payload) {
        echo 'Hello '.$payload['name']."\n";
    });
    $queue->handle('broken', function () {
        throw new RuntimeException('Always');
    });

    $queue->push('greet', ['name' => 'Alice']);
    $queue->push('broken');
    $queue->push('greet', ['name' => 'Bob'], 3600);

    $before = $queue->size();
    $taken = $queue->work();

    echo $before, ' ', $taken, ' ', $queue->size(), "\n";

    $failed = $queue->failed();
    echo count($failed), ' ', $failed[0]['error'], "\n";
    var_dump($queue->retry($failed[0]['id']));
    var_dump($queue->size());

    $pdo->exec('DROP TABLE crystal_jobs');
});

?>
--EXPECT--
Hello Alice
3 3 1
1 RuntimeException: Always
bool(true)
int(2)
