--TEST--
HTTP client
--SKIPIF--
<?php

if (!function_exists('proc_open')) {
    die('Skip: proc_open is required');
}

?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    // a free port for the built-in web server
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);

    $process = proc_open(
        escapeshellarg(PHP_BINARY).' -S 127.0.0.1:'.$port.' '.escapeshellarg(__DIR__.'/fixtures/server.php'),
        [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes
    );

    // wait up to 10 seconds for the server, the probe connection is closed at once
    for ($i = 0; $i < 100; $i++) {
        if ($probe = @fsockopen('127.0.0.1', $port)) {
            fclose($probe);
            break;
        }

        usleep(100000);
    }

    $client = $mf('client');
    $base = 'http://127.0.0.1:'.$port;

    // the same requests with curl and with PHP streams
    foreach ([true, false] as $curl) {
        $o = function (array $options = []) use ($curl) {
            return $options + ['curl' => $curl];
        };

        $r = $client->get($base.'/echo', $o(['query' => ['a' => 1, 'b' => 'x y'], 'headers' => ['X-Custom' => 'hi'], 'bearer' => 'tok']));
        $data = $r->json();
        echo $r->status(), ' ', var_export($r->ok(), true), ' ', $r->header('X-TEST'), ' ', $data['method'], ' ', $data['uri'], ' ', $data['custom'], ' ', $data['authorization'], "\n";

        $data = $client->post($base.'/echo', $o(['json' => ['name' => 'Zoë']]))->json();
        echo $data['method'], ' ', $data['content_type'], ' ', $data['body'], "\n";

        $data = $client->put($base.'/echo?x=1', $o(['form' => ['a' => 'b c'], 'query' => ['y' => 2]]))->json();
        echo $data['method'], ' ', $data['uri'], ' ', $data['content_type'], ' ', $data['body'], "\n";

        echo $client->patch($base.'/echo', $o(['body' => 'raw']))->json()['body'], ' ', $client->delete($base.'/echo', $o())->json()['method'], "\n";
        echo strlen($client->request('HEAD', $base.'/echo', $o())->body()), "\n";

        // errors are responses, redirects are followed
        $r = $client->get($base.'/status?code=404', $o());
        echo $r->status(), ' ', var_export($r->ok(), true), ' ', $r->body(), "\n";
        echo $client->get($base.'/redirect', $o())->json()['uri'], "\n";
        echo $client->get($base.'/redirect', $o(['redirects' => 0]))->status(), "\n";

        // the credentials aren't sent to another host, endless redirects fail
        var_export($client->get($base.'/elsewhere', $o(['bearer' => 'tok']))->json()['authorization']);

        try {
            $client->get($base.'/loop', $o(['redirects' => 2]));
        } catch (RuntimeException $e) {
            echo ' ', get_class($e), "\n";
        }

        // retries
        echo $client->get($base.'/flaky?id='.var_export($curl, true), $o())->status(), ' ';
        echo $client->get($base.'/flaky?id='.var_export($curl, true), $o(['retries' => 2, 'retry_delay' => 1]))->status(), "\n";

        // the size of the response can be limited
        echo strlen($client->get($base.'/big', $o(['max_size' => 5000]))->body()), ' ';

        try {
            $client->get($base.'/big', $o(['max_size' => 4999]));
        } catch (RuntimeException $e) {
            echo $e->getMessage(), "\n";
        }

        // unreachable servers
        try {
            $client->get('http://127.0.0.1:1', $o(['timeout' => 2]));
        } catch (RuntimeException $e) {
            echo get_class($e), "\n";
        }
    }

    // invalid requests
    foreach ([
        ['GET', 'ftp://example.com'],
        ['GET', '/relative'],
        ['GET', $base, ['headers' => ["X-A" => "b\r\nX-B: c"]]],
        ['GET', $base, ['timeouts' => 3]],
        ['POST', $base, ['json' => NAN]],
    ] as $args) {
        try {
            $client->request(...$args);
        } catch (InvalidArgumentException $e) {
            echo get_class($e), "\n";
        }
    }

    array_map('unlink', glob(sys_get_temp_dir().'/crystal-client-flaky-*'));

    proc_terminate($process);
    proc_close($process);
});

?>
--EXPECT--
200 true yes GET /echo?a=1&b=x+y hi Bearer tok
POST application/json {"name":"Zo\u00eb"}
PUT /echo?x=1&y=2 application/x-www-form-urlencoded a=b+c
raw DELETE
0
404 false status
/echo?redirected=1
302
NULL RuntimeException
503 200
5000 Request failed: the response is larger than 4999 bytes.
RuntimeException
200 true yes GET /echo?a=1&b=x+y hi Bearer tok
POST application/json {"name":"Zo\u00eb"}
PUT /echo?x=1&y=2 application/x-www-form-urlencoded a=b+c
raw DELETE
0
404 false status
/echo?redirected=1
302
NULL RuntimeException
503 200
5000 Request failed: the response is larger than 4999 bytes.
RuntimeException
InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
InvalidArgumentException
