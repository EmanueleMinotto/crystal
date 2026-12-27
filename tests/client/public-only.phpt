--TEST--
HTTP client: the public_only option refuses private and reserved addresses
--SKIPIF--
<?php

if (!function_exists('curl_init')) {
    die('Skip: the curl extension is required');
}

?>
--FILE--
<?php

$mf = require_once(__DIR__.'/../../crystal.php');

$mf(function () use ($mf) {
    $client = $mf('client');

    // nothing is sent: the hosts are refused before the connection
    foreach (['http://127.0.0.1:1/', 'http://10.1.2.3/', 'http://192.168.0.1/', 'http://169.254.169.254/latest/meta-data', 'http://[::1]/', 'http://localhost:1/', 'http://100.100.100.200/'] as $url) {
        try {
            $client->get($url, ['public_only' => true]);
            echo "sent: $url\n";
        } catch (RuntimeException $e) {
            echo $e->getMessage(), "\n";
        }
    }

    // a public address is connected to (a documentation address, nothing answers): only the failure is checked
    try {
        $client->get('http://192.0.2.1/', ['public_only' => true, 'timeout' => 1]);
        echo "answered\n";
    } catch (RuntimeException $e) {
        echo 'failed: ', 0 === strpos($e->getMessage(), 'Request failed: ') ? 'request' : $e->getMessage(), "\n";
    }

    // public addresses are accepted
    $address = new ReflectionMethod($client, 'publicAddress');
    if (PHP_VERSION_ID < 80100) {
        $address->setAccessible(true);
    }

    echo $address->invoke($client, '93.184.216.34'), "\n";
    echo $address->invoke($client, '2606:4700:4700::1111'), "\n";

    // redirects are resolved like browsers do
    $location = new ReflectionMethod($client, 'location');
    if (PHP_VERSION_ID < 80100) {
        $location->setAccessible(true);
    }

    foreach (['https://other.test/x', '//other.test/x', '/x?a=1', 'x', '../x'] as $target) {
        echo $location->invoke($client, 'http://example.com:8080/a/b/c?z=1', $target), "\n";
    }
});

?>
--EXPECT--
Request failed: the host 127.0.0.1 is a private or reserved address.
Request failed: the host 10.1.2.3 is a private or reserved address.
Request failed: the host 192.168.0.1 is a private or reserved address.
Request failed: the host 169.254.169.254 is a private or reserved address.
Request failed: the host ::1 is a private or reserved address.
Request failed: the host localhost is a private or reserved address.
Request failed: the host 100.100.100.200 is a private or reserved address.
failed: request
93.184.216.34
2606:4700:4700::1111
https://other.test/x
http://other.test/x
http://example.com:8080/x?a=1
http://example.com:8080/a/b/x
http://example.com:8080/a/b/../x
