--TEST--
HTTP middlewares: maintenance
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $flag = sys_get_temp_dir().'/crystal-maintenance-'.uniqid();
    $next = function () use ($mf) {
        return $mf('response')->setBody('Home');
    };
    $_SERVER['REMOTE_ADDR'] = '10.0.0.1';

    $maintenance = $mf('http')->maintenance($flag, 120, ['10.0.0.2']);

    // the file doesn't exist: the application runs
    echo $maintenance($mf('request'), $next)->body(), "\n";

    touch($flag);
    $response = $maintenance($mf('request'), $next);
    echo $response->status(), ' ', $response->header('Retry-After'), ' ', (preg_match('#<h1>(.*?)</h1>#', $response->body(), $title) ? $title[1] : $response->body()), "\n";

    // the allowed addresses still see the application
    $_SERVER['REMOTE_ADDR'] = '10.0.0.2';
    echo $maintenance($mf('request'), $next)->body(), "\n";

    // with the errors service enabled the error page is the one of the application
    $_SERVER['REMOTE_ADDR'] = '10.0.0.1';
    $mf('errors')->setRenderer(function ($status) use ($mf) {
        return $mf('response')->setStatus($status)->setBody('Back soon!');
    });
    $response = $maintenance($mf('request'), $next);
    echo $response->status(), ' ', $response->body(), "\n";

    // without the errors service the response is a plain one
    $mf('errors', new stdClass());
    $response = $maintenance($mf('request'), $next);
    echo $response->status(), ' ', $response->body(), ' ', $response->header('Retry-After'), "\n";

    unlink($flag);
    echo $maintenance($mf('request'), $next)->body(), "\n";

    // the default time
    touch($flag);
    echo $mf('http')->maintenance($flag)($mf('request'), $next)->header('Retry-After'), "\n";
    unlink($flag);
});

?>
--EXPECT--
Home
503 120 503 Service Unavailable
Home
503 Back soon!
503 Service Unavailable 120
Home
600
