--TEST--
HTTP middlewares: cache
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $run = function ($method, $middleware, $setup = null) use ($mf) {
        $_SERVER['REQUEST_METHOD'] = $method;

        $response = $middleware($mf('request'), function () use ($mf, $setup) {
            $response = $mf('response')->setBody('Hello');

            return is_null($setup) ? $response : $setup($response);
        });

        return ($response->header('Cache-Control') ?: '-').' etag='.var_export(!is_null($response->etag()), true);
    };

    $http = $mf('http');

    echo $run('GET', $http->cache(300)), "\n";
    echo $run('HEAD', $http->cache(60, false)), "\n";
    echo $run('GET', $http->cache()), "\n";
    echo $run('GET', $http->cache(300, true, false)), "\n";

    // only the successful GET and HEAD responses
    echo $run('POST', $http->cache(300)), "\n";
    echo $run('GET', $http->cache(300), function ($response) {
        return $response->setStatus(404);
    }), "\n";
    echo $run('GET', $http->cache(300), function ($response) {
        return $response->setStatus(302);
    }), "\n";

    // the callback decides
    echo $run('GET', $http->cache(300), function ($response) {
        return $response->setHeader('Cache-Control', 'no-store');
    }), "\n";
    echo $run('GET', $http->cache(300), function ($response) {
        return $response->setEtag('v1');
    }), "\n";

    // a matching If-None-Match header: the response is not modified
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $response = $http->cache(300)($mf('request'), function () use ($mf) {
        return $mf('response')->setBody('Hello');
    });
    $_SERVER['HTTP_IF_NONE_MATCH'] = $response->etag();
    var_dump($response->isNotModified());
});

?>
--EXPECT--
public, max-age=300 etag=true
private, max-age=60 etag=true
public, no-cache etag=true
public, max-age=300 etag=false
- etag=false
- etag=false
- etag=false
no-store etag=false
public, max-age=300 etag=true
bool(true)
