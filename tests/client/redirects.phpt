--TEST--
HTTP client: the redirects followed one by one by the public_only option
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $client = $mf('client');
    $follow = new ReflectionMethod($client, 'followRedirect');
    if (PHP_VERSION_ID < 80100) {
        $follow->setAccessible(true);
    }

    $response = function ($status, $location = null) {
        return new class ($status, $location) {
            private $status;
            private $location;

            public function __construct($status, $location)
            {
                $this->status = $status;
                $this->location = $location;
            }

            public function status()
            {
                return $this->status;
            }

            public function header($name)
            {
                return $this->location;
            }
        };
    };

    $lines = ['Authorization: Bearer x', 'X-Custom: 1'];
    $step = function ($status, $location, $method = 'POST', $last = false) use ($follow, $client, $response, $lines) {
        return $follow->invoke($client, $response($status, $location), 'http://example.com/a/b', $method, 'body', $lines, $last);
    };
    $show = function ($step) {
        return is_null($step) ? 'none' : implode(' | ', [$step[0], $step[1], var_export($step[2], true), implode(',', $step[3])]);
    };

    // not followed: no redirect, no Location, not modified, redirects over
    echo $show($step(200, null)), "\n";
    echo $show($step(302, null)), "\n";
    echo $show($step(304, '/x')), "\n";
    echo $show($step(302, '/x', 'POST', true)), "\n";

    // the same host keeps the credentials, a POST becomes a GET
    echo $show($step(302, '/x')), "\n";
    echo $show($step(303, 'x', 'PUT')), "\n";

    // 307 and 308 keep the method and the body, a GET stays a GET
    echo $show($step(307, '/x')), "\n";
    echo $show($step(308, '/x')), "\n";
    echo $show($step(301, '/x', 'GET')), "\n";

    // another host doesn't get the credentials
    echo $show($step(302, 'https://other.test/x')), "\n";

    // other schemes are refused
    try {
        $step(302, 'ftp://other.test/x');
    } catch (RuntimeException $e) {
        echo $e->getMessage(), "\n";
    }
});

?>
--EXPECT--
none
none
none
none
http://example.com/x | GET | '' | Authorization: Bearer x,X-Custom: 1
http://example.com/a/x | GET | '' | Authorization: Bearer x,X-Custom: 1
http://example.com/x | POST | 'body' | Authorization: Bearer x,X-Custom: 1
http://example.com/x | POST | 'body' | Authorization: Bearer x,X-Custom: 1
http://example.com/x | GET | 'body' | Authorization: Bearer x,X-Custom: 1
https://other.test/x | GET | '' | X-Custom: 1
Request failed: redirect to an URL that isn't http or https.
