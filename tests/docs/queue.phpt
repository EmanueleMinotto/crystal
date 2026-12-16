--TEST--
Wiki: the website and the worker of the Queue page
--SKIPIF--
<?php if (!extension_loaded('pdo_sqlite')) die('skip pdo_sqlite is required'); ?>
--FILE--
<?php

require __DIR__.'/helpers.php';

$app = docs_app('Queue');

echo docs_cli($app, 'bin/worker.php');

$response = docs_request($app, 'POST', '/signup', ['post' => ['email' => 'alice@example.com']]);
echo $response['status'], ' ', $response['body'], "\n";

$response = docs_request($app, 'POST', '/signup', ['post' => ['email' => 'nope']]);
echo $response['status'], "\n";

echo docs_cli($app, 'bin/worker.php');
echo docs_cli($app, 'bin/worker.php');

?>
--EXPECT--
Processed jobs: 0
201 {"queued":true}
422
Welcome email to alice@example.com (attempt 1)
Processed jobs: 1
Processed jobs: 0
