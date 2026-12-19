--TEST--
Middleware limiting the requests: the standard RateLimit headers
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/users';
$_SERVER['SCRIPT_NAME'] = '/';
$_SERVER['REMOTE_ADDR'] = '203.0.113.1';

$mf('cache')::setDriver('array');

$middleware = $mf('middleware');
$limiter = $mf('limiter');

$show = function ($response) {
    foreach (['X-RateLimit-Limit', 'X-RateLimit-Remaining', 'RateLimit-Policy', 'RateLimit', 'Retry-After'] as $name) {
        $value = $response->header($name);
        echo $name, '=', is_null($value) ? '-' : $value, ' ';
    }
    echo $response->status(), "\n";
};

$route = function ($key, $options) use ($mf, $middleware, $limiter) {
    return $middleware->wrap(function () use ($mf) {
        return $mf('response')->setBody('ok');
    }, $limiter->middleware(2, 60, function () use ($key) {
        return $key;
    }, $options));
};

// the legacy headers are the default
$legacy = $route('legacy', []);
$show($legacy());

// the standard ones only
$standard = $route('standard', ['headers' => ['standard']]);
$show($standard());
$show($standard());
$show($standard());

// both, with the name of the policy
$both = $route('both', ['headers' => ['LEGACY', 'standard'], 'name' => 'api "v1"']);
$show($both());
$show($both());
$show($both());

// no headers
$show($route('none', ['headers' => []])());

?>
--EXPECTF--
X-RateLimit-Limit=2 X-RateLimit-Remaining=1 RateLimit-Policy=- RateLimit=- Retry-After=- 200
X-RateLimit-Limit=- X-RateLimit-Remaining=- RateLimit-Policy="default";q=2;w=60 RateLimit="default";a=1;w=%d Retry-After=- 200
X-RateLimit-Limit=- X-RateLimit-Remaining=- RateLimit-Policy="default";q=2;w=60 RateLimit="default";a=0;w=%d Retry-After=- 200
X-RateLimit-Limit=- X-RateLimit-Remaining=- RateLimit-Policy="default";q=2;w=60 RateLimit="default";a=0;w=%d Retry-After=%d 429
X-RateLimit-Limit=2 X-RateLimit-Remaining=1 RateLimit-Policy="api \"v1\"";q=2;w=60 RateLimit="api \"v1\"";a=1;w=%d Retry-After=- 200
X-RateLimit-Limit=2 X-RateLimit-Remaining=0 RateLimit-Policy="api \"v1\"";q=2;w=60 RateLimit="api \"v1\"";a=0;w=%d Retry-After=- 200
X-RateLimit-Limit=2 X-RateLimit-Remaining=0 RateLimit-Policy="api \"v1\"";q=2;w=60 RateLimit="api \"v1\"";a=0;w=%d Retry-After=%d 429
X-RateLimit-Limit=- X-RateLimit-Remaining=- RateLimit-Policy=- RateLimit=- Retry-After=- 200
