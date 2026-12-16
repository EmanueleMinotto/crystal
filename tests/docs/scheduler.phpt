--TEST--
Wiki: the schedule script of the Scheduler page
--SKIPIF--
<?php if (!extension_loaded('pdo_sqlite')) die('skip pdo_sqlite is required'); ?>
--FILE--
<?php

require __DIR__.'/helpers.php';

$app = docs_app('Scheduler');

// the queue task runs every minute, the other ones depend on the time
var_dump(false !== strpos(docs_cli($app, 'bin/schedule.php'), "queue: done\n"));

?>
--EXPECT--
bool(true)
