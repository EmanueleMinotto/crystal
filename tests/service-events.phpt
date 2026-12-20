--TEST--
Events dispatched by the services
--FILE--
<?php

$mf = require_once(__DIR__.'/../crystal.php');

$mf(function () use ($mf) {
    $mf('database')::setPdo(new PDO('sqlite::memory:'));

    $listener = $mf('listener');

    foreach (['database:created', 'database:updated', 'database:deleted', 'queue:pushed', 'queue:processing', 'queue:processed', 'queue:failed', 'scheduler:ran', 'scheduler:failed', 'error:reported', 'migrations:migrated', 'migrations:rolledback'] as $name) {
        $listener->on($name, function ($event) use ($name) {
            echo $name.' '.($event->table ?? $event->job['name'] ?? $event->task ?? $event->version ?? '')."\n";

            return $event;
        });
    }

    $db = $mf('database');
    $db->query('CREATE TABLE t (id INTEGER PRIMARY KEY, n TEXT)');
    $db->create('t', ['n' => 'a']);
    $db->update('t', ['n' => 'b'], 1);
    $db->delete('t', 1);

    $queue = $mf('queue');
    $queue->configure(['tries' => 1]);
    $queue->handle('ok', function () {});
    $queue->handle('ko', function () { throw new RuntimeException('x'); });
    $queue->push('ok');
    $queue->push('ko');
    $queue->work();

    $scheduler = $mf('scheduler');
    $scheduler->add('good', '* * * * *', function () {});
    $scheduler->add('bad', '* * * * *', function () { throw new RuntimeException('x'); });
    $scheduler->run();

    $mf('migrations')->add('v1', function () {}, function () {});
    $mf('migrations')->migrate();
    $mf('migrations')->rollback();
});

?>
--EXPECT--
database:created t
database:updated t
database:deleted t
database:created crystal_jobs
queue:pushed 
database:created crystal_jobs
queue:pushed 
queue:processing ok
queue:processed ok
queue:processing ko
queue:failed ko
error:reported 
scheduler:ran good
scheduler:failed bad
error:reported 
database:created crystal_migrations
migrations:migrated v1
database:deleted crystal_migrations
migrations:rolledback v1
