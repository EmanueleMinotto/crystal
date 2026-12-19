--TEST--
HTTP middlewares: idempotent requests
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf('cache')::setDriver('array');
$mf('errors')->enable();

$http = $mf('http');
$calls = 0;

$request = function ($method, $key, $body = '', $path = '/orders') use ($mf) {
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $path;
    $_SERVER['SCRIPT_NAME'] = '/';
    unset($_SERVER['HTTP_IDEMPOTENCY_KEY']);

    if (!is_null($key)) {
        $_SERVER['HTTP_IDEMPOTENCY_KEY'] = $key;
    }

    $mf('request')->setBody($body);
};

$run = function ($middleware, $callback = null) use ($mf, &$calls) {
    $response = $middleware($mf('request'), function () use ($mf, &$calls, $callback) {
        ++$calls;

        return is_null($callback)
            ? $mf('response')->setStatus(201)->setHeader('Location', '/orders/'.$calls)->setBody('order '.$calls)
            : $callback($mf('response'));
    });

    return sprintf('%d [%s] %s %s calls=%d', $response->status(), $response->body(), $response->header('Location') ?: '-', $response->header('Idempotent-Replayed') ?: '-', $calls);
};

$middleware = $http->idempotent();

// the first request runs, the repeated one receives the stored response
$request('POST', 'key-1', '{"a":1}');
echo $run($middleware), "\n";
echo $run($middleware), "\n";
echo $run($middleware), "\n";

// another key runs again
$request('POST', 'key-2', '{"a":1}');
echo $run($middleware), "\n";

// the same key for another body or query: 422, the path is part of the key
$request('POST', 'key-1', '{"a":2}');
echo explode(' ', $run($middleware))[0], ' ';
$request('POST', 'key-1', '{"a":1}', '/other');
echo explode(' ', $run($middleware))[0], ' ';
$_GET = ['dry' => '1'];
$request('POST', 'key-1', '{"a":1}');
$_GET = ['dry' => '1'];
echo explode(' ', $run($middleware))[0], "\n";
$_GET = [];

// the methods that aren't checked, requests without key, invalid keys
$request('GET', 'key-3');
echo $run($middleware), "\n";
echo $run($middleware), "\n";
$request('POST', null);
echo $run($middleware), "\n";
$request('POST', str_repeat('k', 256));
echo explode(' ', $run($middleware))[0], ' ';
$request('POST', "bad\x01key");
echo explode(' ', $run($middleware))[0], ' ';
$request('POST', '   ');
echo explode(' ', $run($middleware))[0], "\n";

// the header can be required, the methods chosen
$request('POST', null);
echo explode(' ', $run($http->idempotent(60, ['required' => true])))[0], ' ';
$request('PUT', 'key-4');
echo $run($http->idempotent(60, ['methods' => ['put']])), "\n";
echo $run($http->idempotent(60, ['methods' => ['put']])), "\n";

// server errors aren't stored, client errors are
$request('POST', 'key-5');
echo $run($middleware, function ($response) { return $response->setStatus(503)->setBody('down'); }), "\n";
echo $run($middleware, function ($response) { return $response->setStatus(201)->setBody('up'); }), "\n";
$request('POST', 'key-6');
echo $run($middleware, function ($response) { return $response->setStatus(400)->setBody('bad'); }), "\n";
echo $run($middleware, function ($response) { return $response->setStatus(201)->setBody('up'); }), "\n";

// exceptions release the key
$request('POST', 'key-7');
try {
    $run($middleware, function () { throw new RuntimeException('boom'); });
} catch (RuntimeException $e) {
    echo $e->getMessage(), ' ';
}
echo $run($middleware, function ($response) { return $response->setBody('retried'); }), "\n";

// scopes: every user has their own keys
$byUser = $http->idempotent(60, ['scope' => function ($request) {
    return $request->header('X-User');
}]);
$request('POST', 'key-8');
$_SERVER['HTTP_X_USER'] = '1';
echo $run($byUser), "\n";
$_SERVER['HTTP_X_USER'] = '2';
echo $run($byUser), "\n";
$_SERVER['HTTP_X_USER'] = '1';
echo $run($byUser), "\n";

// a request still running: 409
$request('POST', 'key-9');
$fingerprint = sha1(http_build_query([])."\0".'');
$mf('cache')->set('crystal_idempotency.'.sha1("\0key-9\0POST\0/orders"), ['fingerprint' => $fingerprint], 60);
echo explode(' ', $run($middleware))[0], "\n";

?>
--EXPECT--
201 [order 1] /orders/1 - calls=1
201 [order 1] /orders/1 true calls=1
201 [order 1] /orders/1 true calls=1
201 [order 2] /orders/2 - calls=2
422 201 422
201 [order 4] /orders/4 - calls=4
201 [order 5] /orders/5 - calls=5
201 [order 6] /orders/6 - calls=6
400 400 201
400 201 [order 8] /orders/8 - calls=8
201 [order 8] /orders/8 true calls=8
503 [down] - - calls=9
201 [up] - - calls=10
400 [bad] - - calls=11
400 [bad] - true calls=11
boom 200 [retried] - - calls=13
201 [order 14] /orders/14 - calls=14
201 [order 15] /orders/15 - calls=15
201 [order 14] /orders/14 true calls=15
409
