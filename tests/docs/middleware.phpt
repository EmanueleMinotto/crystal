--TEST--
Wiki: the HTTP middlewares of the Middleware page
--FILE--
<?php

require __DIR__.'/helpers.php';

$app = docs_app('Middleware');

$response = docs_request($app, 'GET', '/');
echo $response['status'], ' ', $response['body'], "\n";

touch($app.'/maintenance.flag');

$response = docs_request($app, 'GET', '/');
echo $response['status'], ' ', 1 === preg_match('/<h1>503 Service Unavailable<\/h1>/', $response['body']) ? 'maintenance' : $response['body'], "\n";

unlink($app.'/maintenance.flag');

$response = docs_request($app, 'GET', '/');
echo $response['status'], ' ', $response['body'], "\n";

?>
--EXPECT--
200 Home
503 maintenance
200 Home
