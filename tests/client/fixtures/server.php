<?php

// Router script of the built-in web server: describes the request it receives.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ('/redirect' === $path) {
    header('Location: /echo?redirected=1', true, 302);

    return;
}

if ('/elsewhere' === $path) {
    // the same server with another host name
    header('Location: http://localhost:'.$_SERVER['SERVER_PORT'].'/echo', true, 302);

    return;
}

if ('/loop' === $path) {
    header('Location: /loop', true, 302);

    return;
}

if ('/status' === $path) {
    http_response_code((int) $_GET['code']);
    echo 'status';

    return;
}

if ('/big' === $path) {
    echo str_repeat('x', 5000);

    return;
}

if ('/flaky' === $path) {
    // fails twice, then works
    $file = sys_get_temp_dir().'/crystal-client-flaky-'.getmypid().'-'.preg_replace('/\W/', '', $_GET['id'] ?? '');
    $count = (int) @file_get_contents($file) + 1;
    file_put_contents($file, $count);
    http_response_code($count < 3 ? 503 : 200);
    echo $count;

    return;
}

header('Content-Type: application/json');
header('X-Test: yes');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? null,
    'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
    'custom' => $_SERVER['HTTP_X_CUSTOM'] ?? null,
    'body' => file_get_contents('php://input'),
]);
