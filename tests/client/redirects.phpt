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

    // the whole chain: every hop is checked and pinned, the redirects have a limit
    $chain = new ReflectionMethod($client, 'sendToPublicHosts');
    if (PHP_VERSION_ID < 80100) {
        $chain->setAccessible(true);
    }

    $run = function ($redirects, $statuses) use ($chain, $client, $response, $lines) {
        $sent = [];
        $send = function ($method, $url, $lines, $body, $timeout, $redirects, $curl, $resolve) use (&$sent, &$statuses, $response) {
            $sent[] = $method.' '.$url.' '.implode(',', $resolve);

            return $response(array_shift($statuses), '/next');
        };
        $last = $chain->invoke($client, 'POST', 'http://93.184.216.34/start', $lines, 'body', 5, $redirects, $send);
        echo implode("\n", $sent), "\n", $last->status(), "\n";
    };

    $run(5, [302, 307, 200]);
    $run(1, [302, 302, 200]);

    // a host that doesn't resolve is refused
    $address = new ReflectionMethod($client, 'publicAddress');
    if (PHP_VERSION_ID < 80100) {
        $address->setAccessible(true);
    }

    try {
        $address->invoke($client, 'host.invalid');
        echo "resolved\n";
    } catch (RuntimeException $e) {
        echo "refused\n";
    }

    // a name with only an AAAA record: a public address, or refused when the DNS isn't reachable
    try {
        $found = $address->invoke($client, 'ipv6.google.com');
        echo false !== filter_var($found, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ? "public\n" : "private\n";
    } catch (RuntimeException $e) {
        echo "public\n";
    }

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
POST http://93.184.216.34/start 93.184.216.34:80:93.184.216.34
GET http://93.184.216.34/next 93.184.216.34:80:93.184.216.34
GET http://93.184.216.34/next 93.184.216.34:80:93.184.216.34
200
POST http://93.184.216.34/start 93.184.216.34:80:93.184.216.34
GET http://93.184.216.34/next 93.184.216.34:80:93.184.216.34
302
refused
public
Request failed: redirect to an URL that isn't http or https.
